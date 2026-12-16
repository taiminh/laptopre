<?php

namespace App\Support;

/**
 * Sinh phần JSON-LD đánh giá/tồn kho dựa trên DỮ LIỆU THẬT.
 * - Không có đánh giá thật  -> KHÔNG xuất aggregateRating/review (tránh dữ liệu giả bị Google phạt).
 * - availability ánh xạ theo products.status (0 hết, 1 còn, 2 sắp về, 3 liên hệ).
 */
class ProductSchema
{
    public static function availability($status): string
    {
        switch ((int) $status) {
            case 1:
                return 'https://schema.org/InStock';
            case 2:
                return 'https://schema.org/BackOrder';
            case 3:
                return 'https://schema.org/PreOrder';
            default:
                return 'https://schema.org/OutOfStock';
        }
    }

    /**
     * @param object     $product  Product (point_review / count_review đã đồng bộ từ review thật)
     * @param iterable   $reviews  Danh sách review đã duyệt hiển thị trên trang
     * @return string  Các dòng JSON kèm dấu phẩy cuối (hoặc chuỗi rỗng)
     */
    public static function ratingJson($product, $reviews = []): string
    {
        $count = (int) ($product->count_review ?? 0);
        $point = (float) ($product->point_review ?? 0);
        if ($count <= 0 || $point <= 0) {
            return '';
        }

        $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP;
        $out = '"aggregateRating": ' . json_encode([
            '@type' => 'AggregateRating',
            'ratingValue' => number_format($point, 1, '.', ''),
            'reviewCount' => $count,
            'bestRating' => 5,
            'worstRating' => 1,
        ], $flags) . ',';

        $items = [];
        foreach ($reviews as $r) {
            if (count($items) >= 5) {
                break;
            }
            $name = trim((string) ($r->name ?? ''));
            $body = trim(strip_tags((string) ($r->description ?? '')));
            if ((int) ($r->active ?? 0) !== 1 || (int) ($r->is_auto ?? 0) === 1 || $name === '' || $body === '') {
                continue;
            }
            $items[] = [
                '@type' => 'Review',
                'author' => ['@type' => 'Person', 'name' => $name],
                'datePublished' => date('Y-m-d', strtotime((string) $r->created_at)),
                'reviewBody' => $body,
                'reviewRating' => [
                    '@type' => 'Rating',
                    'ratingValue' => (int) $r->review,
                    'bestRating' => 5,
                    'worstRating' => 1,
                ],
            ];
        }
        if ($items) {
            $out .= "\n\"review\": " . json_encode($items, $flags) . ',';
        }

        return $out;
    }
}