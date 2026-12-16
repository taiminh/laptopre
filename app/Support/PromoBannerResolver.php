<?php

namespace App\Support;

use App\Model\PromoBanner;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class PromoBannerResolver
{
    const CACHE_KEY = 'promo_banners_active_v1';
    const CACHE_TTL = 300;

    /**
     * Slot placement options for Admin UI & View resolution.
     *
     * @return array
     */
    public static function slotOptions()
    {
        return [
            'all'            => 'Tất cả vị trí (Hero + Danh mục + Chi tiết + Build PC)',
            'hero_main'      => 'Slide chính Trang chủ (Hero 1220 × 468 px)',
            'category_top'   => 'Slider Banner đầu trang Ngành hàng / Danh mục (2 cột PC, 1 cột Mobile)',
            'detail_sidebar' => 'Cột phải trang Chi tiết Sản phẩm (trên nút chọn màu / cấu hình)',
            'buildpc_promo'  => 'Banner trang Khuyến mãi / Đại tiệc Build PC',
        ];
    }

    /**
     * Target page & category scope options shown in Admin multi-select.
     *
     * @return array
     */
    public static function scopeOptions()
    {
        return [
            'all'                   => 'Toàn bộ website (Áp dụng tất cả trang)',
            'home'                  => 'Trang chủ (Home)',
            'laptop'                => 'Trang Laptop tổng / Laptop mới / Cũ',
            'laptop_category'       => 'Tất cả Danh mục con Laptop (/laptop-*)',
            'pc'                    => 'Trang PC Máy bàn (/may-ban)',
            'pc_category'           => 'Tất cả Danh mục con PC (/may-ban-*)',
            'monitor'               => 'Trang Màn hình (/man-hinh-may-tinh)',
            'monitor_category'      => 'Danh mục con Màn hình (/man-hinh-may-tinh-*)',
            'accessory'             => 'Trang Phụ kiện (/phu-kien)',
            'accessory_category'    => 'Danh mục con Phụ kiện (/phu-kien-*)',
            'tablet'                => 'Trang Máy tính bảng (/may-tinh-bang)',
            'tablet_category'       => 'Danh mục con Máy tính bảng (/may-tinh-bang-*)',
            'office'                => 'Trang Thiết bị văn phòng & Máy in (/thiet-bi-van-phong)',
            'office_category'       => 'Danh mục con Thiết bị VP (/thiet-bi-van-phong-*)',
            'network'               => 'Trang Thiết bị mạng (/thiet-bi-mang)',
            'network_category'      => 'Danh mục con Thiết bị mạng (/thiet-bi-mang-*)',
            'storage'               => 'Trang Thiết bị lưu trữ (/thiet-bi-luu-tru)',
            'storage_category'      => 'Danh mục con Lưu trữ (/thiet-bi-luu-tru-*)',
            'pc_parts'              => 'Trang Linh kiện PC (/linh-kien-pc)',
            'pc_parts_category'     => 'Danh mục con Linh kiện PC (/linh-kien-pc-*)',
            'laptop_parts'          => 'Trang Linh kiện Laptop (/linh-kien-laptop)',
            'laptop_parts_category' => 'Danh mục con Linh kiện Laptop (/linh-kien-laptop-*)',
            'software'              => 'Trang Phần mềm (/phan-mem)',
            'software_category'     => 'Danh mục con Phần mềm (/phan-mem-*)',
            'smartwatch'            => 'Trang Đồng hồ thông minh (/dong-ho-thong-minh)',
            'smartwatch_category'   => 'Danh mục con Đồng hồ (/dong-ho-thong-minh-*)',
            'clearance'             => 'Trang Hàng thanh lý (/hang-thanh-ly)',
            'clearance_category'    => 'Danh mục con Hàng thanh lý (/hang-thanh-ly-*)',
            'detail'                => 'Tất cả trang Chi tiết Sản phẩm',
            'buildpc'               => 'Trang Đại tiệc Build PC',
        ];
    }

    /**
     * Quick scope presets to speed up Admin selection.
     *
     * @return array
     */
    public static function scopePresets()
    {
        return [
            'all'          => ['label' => 'Áp dụng hết website', 'scopes' => ['all']],
            'home'         => ['label' => 'Chỉ Trang chủ', 'scopes' => ['home']],
            'laptop_all'   => ['label' => 'Trang Laptop + Danh mục Laptop', 'scopes' => ['laptop', 'laptop_category']],
            'pc_all'       => ['label' => 'Trang PC + Danh mục PC', 'scopes' => ['pc', 'pc_category']],
            'monitor_all'  => ['label' => 'Màn hình + Danh mục Màn hình', 'scopes' => ['monitor', 'monitor_category']],
            'parts_all'    => ['label' => 'Linh kiện PC & Laptop', 'scopes' => ['pc_parts', 'pc_parts_category', 'laptop_parts', 'laptop_parts_category']],
            'accessory_all'=> ['label' => 'Phụ kiện + Danh mục Phụ kiện', 'scopes' => ['accessory', 'accessory_category']],
            'detail_all'   => ['label' => 'Trang Chi tiết Sản phẩm', 'scopes' => ['detail']],
        ];
    }

    /**
     * Map product/page slug or type to canonical scope group.
     *
     * @param  string|null  $typeOrSlug
     * @return string
     */
    public static function scopeGroupFromType($typeOrSlug)
    {
        $t = strtolower(trim((string) $typeOrSlug));
        $map = [
            'laptop'            => 'laptop',
            'laptop-moi'        => 'laptop',
            'laptop-cu'         => 'laptop',
            'may-ban'           => 'pc',
            'man-hinh-may-tinh' => 'monitor',
            'phu-kien'          => 'accessory',
            'may-tinh-bang'     => 'tablet',
            'thiet-bi-van-phong'=> 'office',
            'thiet-bi-mang'     => 'network',
            'thiet-bi-luu-tru'  => 'storage',
            'linh-kien-pc'      => 'pc_parts',
            'linh-kien-laptop'  => 'laptop_parts',
            'phan-mem'          => 'software',
            'dong-ho-thong-minh'=> 'smartwatch',
            'hang-thanh-ly'     => 'clearance',
        ];

        return $map[$t] ?? 'laptop';
    }

    /**
     * Clear promo banner cache and frontend page caches safely.
     *
     * @return void
     */
    public static function flushCache()
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (\Throwable $e) {
        }

        try {
            if (class_exists('\App\Console\Commands\MediaRecoverBrokenImages')) {
                \App\Console\Commands\MediaRecoverBrokenImages::flushFrontendCaches();
            }
        } catch (\Throwable $e) {
        }
    }

    /**
     * Load all active banners from DB with migration-safe fallback.
     *
     * @return \Illuminate\Support\Collection
     */
    public static function allActive()
    {
        try {
            return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function () {
                if (!Schema::hasTable('promo_banners')) {
                    return collect();
                }

                return PromoBanner::where('is_active', 1)
                    ->orderBy('priority', 'desc')
                    ->orderBy('sort_order', 'asc')
                    ->orderBy('id', 'desc')
                    ->get();
            });
        } catch (\Throwable $e) {
            return collect();
        }
    }

    /**
     * Resolve matching promo banners for a given frontend slot and page context.
     *
     * @param  string  $slotKey
     * @param  array   $context  Keys: scopes (array), group (string), page (string), category_slug (string)
     * @return \Illuminate\Support\Collection
     */
    public static function forSlot($slotKey, array $context = [])
    {
        $all = self::allActive();
        if ($all->isEmpty()) {
            return new Collection();
        }

        $now = Carbon::now();
        $candidateScopes = ['all'];

        if (!empty($context['scopes']) && is_array($context['scopes'])) {
            foreach ($context['scopes'] as $s) {
                $s = trim((string) $s);
                if ($s !== '') {
                    $candidateScopes[] = $s;
                }
            }
        }

        if (!empty($context['page'])) {
            $candidateScopes[] = trim((string) $context['page']);
        }

        if (!empty($context['include_group']) && !empty($context['group'])) {
            $candidateScopes[] = trim((string) $context['group']);
        }

        $candidateScopes = array_values(array_unique(array_filter($candidateScopes)));
        $categorySlug = strtolower(trim((string) ($context['category_slug'] ?? ''), "/ \t\n\r\0\x0B"));

        return $all->filter(function (PromoBanner $banner) use ($slotKey, $candidateScopes, $categorySlug, $now) {
            if (!$banner->isWithinSchedule($now)) {
                return false;
            }

            if ($banner->slot_key !== 'all' && $banner->slot_key !== $slotKey) {
                return false;
            }

            if (trim((string) $banner->resolveDesktopImage()) === '') {
                return false;
            }

            $scopes = $banner->scopes;
            $slugs = $banner->parsed_slugs;

            if ($categorySlug !== '' && !empty($slugs) && in_array($categorySlug, $slugs, true)) {
                return true;
            }

            if (empty($scopes)) {
                return false;
            }

            return count(array_intersect($scopes, $candidateScopes)) > 0;
        })->values();
    }
}
