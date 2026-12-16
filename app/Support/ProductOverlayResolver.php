<?php

namespace App\Support;

use App\Model\ProductPromoOverlay;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProductOverlayResolver
{
    const CACHE_KEY = 'product_promo_overlays_active_v1';
    const CACHE_TTL = 300;

    /** @var bool|null */
    private static $tableExistsCache = null;

    /** @var array|null */
    private static $memEntries = null;

    /**
     * Kiểm tra bảng đã được tạo trong DB hay chưa (tránh lỗi 500 nếu deploy code trước SQL).
     *
     * @return bool
     */
    public static function tablesReady()
    {
        if (self::$tableExistsCache !== null) {
            return self::$tableExistsCache;
        }

        try {
            self::$tableExistsCache = Schema::hasTable('product_promo_overlays');
        } catch (\Throwable $e) {
            self::$tableExistsCache = false;
        }

        return self::$tableExistsCache;
    }

    /**
     * Đếm số chương trình đang bật cho badge menu Admin.
     *
     * @return int
     */
    public static function activeCount()
    {
        if (!self::tablesReady()) {
            return 0;
        }

        try {
            return (int) ProductPromoOverlay::where('is_active', 1)->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Nạp danh sách chương trình đang hoạt động vào RAM + Cache.
     *
     * @return array
     */
    public static function activeEntries()
    {
        if (self::$memEntries !== null) {
            return self::$memEntries;
        }

        if (!self::tablesReady()) {
            self::$memEntries = [];
            return [];
        }

        $rows = Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function () {
            return ProductPromoOverlay::where('is_active', 1)
                ->orderBy('priority', 'desc')
                ->orderBy('id', 'desc')
                ->get()
                ->all();
        });

        $now = Carbon::now('Asia/Ho_Chi_Minh');
        $entries = [];
        foreach ($rows as $overlay) {
            if (!$overlay instanceof ProductPromoOverlay) {
                continue;
            }
            if (!$overlay->isCurrentlyRunning($now)) {
                continue;
            }
            $codes = $overlay->parsedCodes();
            if (empty($codes)) {
                continue;
            }
            $entries[] = [
                'overlay' => $overlay,
                'codes'   => $codes,
            ];
        }

        self::$memEntries = $entries;

        return $entries;
    }

    /**
     * Tìm chương trình Frame / Badge khớp với sản phẩm & cấu hình hiện tại.
     * Ưu tiên khớp $config->masanpham trước để tránh nhầm với products.masanpham cũ (SP nhân bản).
     *
     * @param  mixed  $product
     * @param  mixed  $config
     * @return ProductPromoOverlay|null
     */
    public static function match($product = null, $config = null)
    {
        $entries = self::activeEntries();
        if (empty($entries)) {
            return null;
        }

        $primaryCode = strtoupper(trim((string) (is_object($config) ? ($config->masanpham ?? '') : '')));

        // Vòng 1: Ưu tiên khớp chính xác trên mã SKU cấu hình (configs.masanpham)
        if ($primaryCode !== '') {
            foreach ($entries as $entry) {
                foreach ($entry['codes'] as $code) {
                    if (strpos($primaryCode, $code) !== false) {
                        return $entry['overlay'];
                    }
                }
            }
        }

        // Vòng 2: Fallback khớp trên tên sản phẩm, slug cấu hình, slug sản phẩm
        $secondaryParts = [];
        if (is_object($product)) {
            if (!empty($product->name)) {
                $secondaryParts[] = (string) $product->name;
            }
            if (!empty($product->slug)) {
                $secondaryParts[] = (string) $product->slug;
            }
            if ($primaryCode === '' && !empty($product->masanpham)) {
                $secondaryParts[] = (string) $product->masanpham;
            }
        }
        if (is_object($config)) {
            if (!empty($config->slug)) {
                $secondaryParts[] = (string) $config->slug;
            }
            if (!empty($config->name)) {
                $secondaryParts[] = (string) $config->name;
            }
        }

        $secondary = strtoupper(implode(' ', $secondaryParts));
        if ($secondary === '') {
            return null;
        }

        foreach ($entries as $entry) {
            foreach ($entry['codes'] as $code) {
                if (strpos($secondary, $code) !== false) {
                    return $entry['overlay'];
                }
            }
        }

        return null;
    }

    /**
     * Kiểm tra danh sách mã SKU admin nhập khớp với bao nhiêu cấu hình/sản phẩm trên DB.
     *
     * @param  array  $codes
     * @return array
     */
    public static function previewCodesMatch(array $codes)
    {
        $results = [];
        foreach ($codes as $code) {
            $code = strtoupper(trim((string) $code));
            if ($code === '') {
                continue;
            }

            $rows = DB::table('configs')
                ->join('colors', 'colors.id', '=', 'configs.color_id')
                ->join('products', 'products.id', '=', 'colors.product_id')
                ->where('configs.active', 1)
                ->where('products.active', 1)
                ->where(function ($q) use ($code) {
                    $q->where('configs.masanpham', 'like', '%' . $code . '%')
                        ->orWhere('products.name', 'like', '%' . $code . '%')
                        ->orWhere('configs.slug', 'like', '%' . strtolower($code) . '%');
                })
                ->select(
                    'products.id as product_id',
                    'products.name as product_name',
                    'products.type as product_type',
                    'configs.masanpham as sku',
                    'configs.slug as config_slug'
                )
                ->limit(5)
                ->get();

            $matches = [];
            foreach ($rows as $r) {
                $matches[] = [
                    'product_id'   => (int) $r->product_id,
                    'product_name' => (string) $r->product_name,
                    'sku'          => (string) ($r->sku ?? ''),
                    'url'          => '/' . ($r->product_type ?: 'laptop') . '/' . $r->config_slug,
                ];
            }

            $results[] = [
                'code'    => $code,
                'matched' => count($matches) > 0,
                'count'   => count($matches),
                'items'   => $matches,
            ];
        }

        return $results;
    }

    /**
     * Xóa cache ngay khi Admin thêm / sửa / bật-tắt / xóa chương trình.
     *
     * @return void
     */
    public static function flushCache()
    {
        self::$memEntries = null;
        Cache::forget(self::CACHE_KEY);

        foreach (['vi', 'en'] as $loc) {
            Cache::forget('home_page_sections_v8_' . $loc);
            Cache::forget('home_page_sections_v9_' . $loc);
        }
    }
}
