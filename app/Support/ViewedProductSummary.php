<?php

namespace App\Support;

/**
 * Bản tóm tắt siêu nhẹ (~300 bytes) cho khối "Sản phẩm đã xem" trong session.
 * Thay cho việc serialize toàn bộ Eloquent Product + relation + bài viết HTML
 * (vốn gây phình 500KB–1.7MB/session -> tràn inode/disk và tràn RAM PHP).
 */
class ViewedProductSummary
{
    public $id;
    public $type;
    public $slug;
    public $name;
    public $name_en;
    public $picture;
    public $min_price;

    private static $enNameCache = [];

    public function __construct(
        int $id,
        string $type,
        string $slug,
        string $name,
        ?string $nameEn = null,
        string $picture = '',
        float $minPrice = 0
    ) {
        $this->id = $id;
        $this->type = $type;
        $this->slug = $slug;
        $this->name = $name;
        $this->name_en = $nameEn;
        $this->picture = $picture;
        $this->min_price = $minPrice;
    }

    /**
     * Tương thích với $product->tr('name') trên cả giao diện VI và EN.
     */
    public function tr($field = 'name')
    {
        if ($field === 'name' && function_exists('is_default_locale') && !is_default_locale()) {
            if (!empty($this->name_en)) {
                return $this->name_en;
            }

            if ($this->id > 0) {
                $id = (int) $this->id;
                $loc = function_exists('current_locale') ? current_locale() : 'en';
                $cacheKey = $loc . ':' . $id;
                if (!array_key_exists($cacheKey, self::$enNameCache)) {
                    $found = null;
                    try {
                        $found = \Illuminate\Support\Facades\DB::table('product_translations')
                            ->where('product_id', $id)
                            ->where('locale', $loc)
                            ->value('name');
                    } catch (\Throwable $e) {
                        $found = null;
                    }
                    self::$enNameCache[$cacheKey] = is_string($found) && trim($found) !== '' ? trim($found) : '';
                }
                if (self::$enNameCache[$cacheKey] !== '') {
                    $this->name_en = self::$enNameCache[$cacheKey];
                    return $this->name_en;
                }
            }
        }
        return (string) ($this->{$field} ?? $this->name);
    }

    /**
     * Chuyển Product (hoặc DTO/mảng cũ) sang bản tóm tắt gọn nhẹ.
     * Ưu tiên tính giá bán thực tế sau khi trừ mã giảm giá theo chuẩn MerchantPricing (good_price + Promotion + NoGift)
     * thay vì đọc cột cũ products.min_price thường bị lệch so với trang chi tiết.
     */
    public static function fromProduct($product, $activeConfig = null): ?self
    {
        if (!$product || $product instanceof \__PHP_Incomplete_Class) {
            return null;
        }
        if ($product instanceof self) {
            return $product->id > 0 && $product->slug !== '' ? $product : null;
        }

        $id = is_array($product) ? (int) ($product['id'] ?? 0) : (int) ($product->id ?? 0);
        $slug = is_array($product) ? trim((string) ($product['slug'] ?? '')) : trim((string) ($product->slug ?? ''));
        $type = is_array($product) ? trim((string) ($product['type'] ?? 'laptop')) : trim((string) ($product->type ?? 'laptop'));
        $name = is_array($product) ? (string) ($product['name'] ?? '') : (string) ($product->name ?? '');
        $picture = is_array($product) ? (string) ($product['picture'] ?? '') : (string) ($product->picture ?? '');
        $minPrice = is_array($product) ? (float) ($product['min_price'] ?? 0) : (float) ($product->min_price ?? 0);

        if ($id <= 0 || $slug === '') {
            return null;
        }

        $nameEn = is_array($product) ? ($product['name_en'] ?? null) : ($product->name_en ?? null);
        if ($nameEn === null && is_object($product) && method_exists($product, 'relationLoaded') && $product->relationLoaded('translations')) {
            $enRow = $product->translations->firstWhere('locale', 'en');
            $nameEn = $enRow ? $enRow->name : null;
        }

        $targetConfig = $activeConfig;
        if (!$targetConfig && is_object($product) && method_exists($product, 'relationLoaded') && $product->relationLoaded('color')) {
            $firstColor = $product->color->where('active', 1)->first() ?? $product->color->first();
            if ($firstColor && $firstColor->config) {
                $targetConfig = $firstColor->config->where('active', 1)->first() ?? $firstColor->config->first();
            }
        }

        if ($targetConfig && is_object($product)) {
            $pricing = MerchantPricing::calculate($targetConfig, $product);
            $effectivePrice = (float) ($pricing['effective'] ?? 0);
            if ($effectivePrice > 0) {
                $minPrice = $effectivePrice;
            } else {
                $fallbackCfgPrice = (float) (($targetConfig->price_promotion ?? 0) > 0 ? $targetConfig->price_promotion : ($targetConfig->price ?? 0));
                if ($fallbackCfgPrice > 0) {
                    $minPrice = $fallbackCfgPrice;
                }
            }
        }

        if ($activeConfig && !empty($activeConfig->slug)) {
            $slug = trim((string) $activeConfig->slug);
        }

        return new self($id, $type ?: 'laptop', $slug, $name, $nameEn, $picture, $minPrice);
    }

    /**
     * Chuẩn hóa danh sách view_products hiện có trong session (dọn bản nặng cũ nếu còn).
     */
    public static function normalizeList($rawList, int $limit = 4): array
    {
        if (!is_array($rawList) && !($rawList instanceof \Traversable)) {
            return [];
        }

        $clean = [];
        foreach ($rawList as $item) {
            $summary = self::fromProduct($item);
            if ($summary !== null) {
                $clean[$summary->id] = $summary;
            }
        }

        if (count($clean) > $limit) {
            $clean = array_slice($clean, -$limit, $limit, true);
        }

        return $clean;
    }

    /**
     * Đưa 1 sản phẩm vào danh sách đã xem trong session với kích thước giới hạn.
     */
    public static function pushToSession($product, string $sessionKey = 'view_products', int $limit = 4, $activeConfig = null): array
    {
        $summary = self::fromProduct($product, $activeConfig);
        $list = self::normalizeList(session()->get($sessionKey, []), $limit);

        if ($summary !== null) {
            unset($list[$summary->id]);
            $list[$summary->id] = $summary;
            if (count($list) > $limit) {
                $list = array_slice($list, -$limit, $limit, true);
            }
            session()->put($sessionKey, $list);
        }

        return $list;
    }
}
