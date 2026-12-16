<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'email',
        'description',
        'review',
        'picture',
        'active',
        'parent_id',
        'is_shop',
        'is_auto',
        'product_id',
        'config_id',
    ];

    public $timestamps = true;

    public function scopeApproved($query)
    {
        return $query->where('active', 1);
    }

    /** Chỉ đánh giá thật (không phải đánh giá tự sinh). */
    public function scopeGenuine($query)
    {
        return $query->where('is_auto', 0);
    }

    protected static function boot()
    {
        parent::boot();

        // Mỗi khi đánh giá được lưu/duyệt/xoá -> cập nhật lại điểm & số đánh giá thật của sản phẩm.
        $sync = function ($review) {
            try {
                $svc = new \App\Services\ReviewStatsService();
                $svc->syncProduct($svc->productIdOfReview($review));
            } catch (\Throwable $e) {
                \Log::warning('ReviewStats sync failed: ' . $e->getMessage());
            }
        };
        static::saved($sync);
        static::deleted($sync);
    }

    public function product()
    {
        return $this->belongsTo('App\Model\Product');
    }

    public function config()
    {
        return $this->belongsTo('App\Model\Config');
    }

    /**
     * Giải mã cột picture (hỗ trợ cả đường dẫn đơn cũ lẫn mảng JSON nhiều ảnh + video).
     *
     * @return array<int, array{path: string, url: string, is_video: bool}>
     */
    public function getMediaListAttribute()
    {
        $raw = trim((string) ($this->picture ?? ''));
        if ($raw === '' || $raw === 'review/no-image.png') {
            return [];
        }

        $paths = [];
        if ($raw[0] === '[') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $paths = $decoded;
            }
        } else {
            $paths = [$raw];
        }

        $videoExts = ['mp4', 'webm', 'mov', 'ogg'];
        $items = [];
        foreach ($paths as $p) {
            $p = ltrim(trim((string) $p), '/');
            if ($p === '' || $p === 'review/no-image.png') {
                continue;
            }
            $ext = strtolower(pathinfo($p, PATHINFO_EXTENSION));
            $items[] = [
                'path'     => $p,
                'url'      => '/upload/' . $p,
                'is_video' => in_array($ext, $videoExts, true),
            ];
        }

        return $items;
    }
}
