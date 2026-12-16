<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Đồng bộ điểm/số lượng đánh giá THẬT (đã duyệt, không phải đánh giá tự sinh)
 * vào products.point_review / products.count_review.
 * Các cột này dùng cho thẻ sản phẩm và JSON-LD nên chỉ chứa dữ liệu thật.
 */
class ReviewStatsService
{
    /** Điều kiện review "thật": đã duyệt, không tự sinh, là đánh giá gốc của khách. */
    private function genuineBase()
    {
        $q = DB::table('reviews as r')
            ->leftJoin('configs as cf', 'cf.id', '=', 'r.config_id')
            ->leftJoin('colors as c', 'c.id', '=', 'cf.color_id')
            ->where('r.active', 1)
            ->where('r.parent_id', 0)
            ->where('r.is_shop', 0)
            ->whereBetween('r.review', [1, 5]);

        if (Schema::hasColumn('reviews', 'is_auto')) {
            $q->where('r.is_auto', 0);
        }

        return $q;
    }

    /** Tính lại cho toàn bộ sản phẩm. Trả về số sản phẩm có đánh giá thật. */
    public function syncAll(): int
    {
        $rows = $this->genuineBase()
            ->selectRaw('COALESCE(NULLIF(r.product_id,0), c.product_id) as pid, COUNT(*) as cnt, ROUND(AVG(r.review),1) as avg_point')
            ->groupBy('pid')
            ->get();

        DB::table('products')
            ->where(function ($q) {
                $q->where('point_review', '<>', 0)->orWhere('count_review', '<>', 0)
                  ->orWhereNull('point_review')->orWhereNull('count_review');
            })
            ->update(['point_review' => 0, 'count_review' => 0]);

        $n = 0;
        foreach ($rows as $row) {
            if (!$row->pid) {
                continue;
            }
            DB::table('products')->where('id', $row->pid)->update([
                'point_review' => $row->avg_point,
                'count_review' => $row->cnt,
            ]);
            $n++;
        }

        return $n;
    }

    /** Tính lại cho 1 sản phẩm (gọi khi duyệt / xoá / sửa đánh giá). */
    public function syncProduct(int $productId): void
    {
        if ($productId <= 0) {
            return;
        }

        $row = $this->genuineBase()
            ->whereRaw('COALESCE(NULLIF(r.product_id,0), c.product_id) = ?', [$productId])
            ->selectRaw('COUNT(*) as cnt, ROUND(AVG(r.review),1) as avg_point')
            ->first();

        DB::table('products')->where('id', $productId)->update([
            'point_review' => $row && $row->cnt ? $row->avg_point : 0,
            'count_review' => $row ? (int) $row->cnt : 0,
        ]);
    }

    /** Xác định product_id của 1 review (qua product_id hoặc config_id). */
    public function productIdOfReview($review): int
    {
        if (!empty($review->product_id)) {
            return (int) $review->product_id;
        }
        if (!empty($review->config_id)) {
            return (int) DB::table('configs as cf')
                ->join('colors as c', 'c.id', '=', 'cf.color_id')
                ->where('cf.id', $review->config_id)
                ->value('c.product_id');
        }

        return 0;
    }
}