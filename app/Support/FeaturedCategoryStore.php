<?php

namespace App\Support;

use App\Model\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class FeaturedCategoryStore
{
    const SETTING_KEY = 'home_featured_categories';

    /**
     * 10 danh mục nổi bật mặc định (3 loại Laptop với 3 icon riêng + 7 ngành hàng).
     */
    public static function defaults()
    {
        return [
            [
                'key'        => 'laptop-moi',
                'title_vi'   => 'Laptop mới',
                'title_en'   => 'New Laptops',
                'url'        => '/laptop-moi',
                'image'      => '/templates/laptopre/assets/images/featured-real/laptop-moi.png',
                'sort_order' => 1,
                'active'     => true,
            ],
            [
                'key'        => 'laptop-moi-nhap-khau',
                'title_vi'   => 'Laptop mới nhập khẩu',
                'title_en'   => 'Imported Laptops',
                'url'        => '/laptop-moi-nhap-khau',
                'image'      => '/templates/laptopre/assets/images/featured-real/laptop-moi-nhap-khau.png',
                'sort_order' => 2,
                'active'     => true,
            ],
            [
                'key'        => 'laptop-cu',
                'title_vi'   => 'Laptop cũ',
                'title_en'   => 'Used Laptops',
                'url'        => '/laptop-cu',
                'image'      => '/templates/laptopre/assets/images/featured-real/laptop-cu.png',
                'sort_order' => 3,
                'active'     => true,
            ],
            [
                'key'        => 'may-ban',
                'title_vi'   => 'PC - Máy bàn',
                'title_en'   => 'Desktop PCs',
                'url'        => '/may-ban',
                'image'      => '/templates/laptopre/assets/images/featured-real/pc-may-ban.png',
                'sort_order' => 4,
                'active'     => true,
            ],
            [
                'key'        => 'man-hinh',
                'title_vi'   => 'Màn hình',
                'title_en'   => 'Monitors',
                'url'        => '/man-hinh-may-tinh',
                'image'      => '/templates/laptopre/assets/images/featured-real/man-hinh.png',
                'sort_order' => 5,
                'active'     => true,
            ],
            [
                'key'        => 'phu-kien',
                'title_vi'   => 'Phụ kiện',
                'title_en'   => 'Accessories',
                'url'        => '/phu-kien',
                'image'      => '/templates/laptopre/assets/images/featured-real/phu-kien.png',
                'sort_order' => 6,
                'active'     => true,
            ],
            [
                'key'        => 'linh-kien-pc',
                'title_vi'   => 'Linh kiện PC',
                'title_en'   => 'PC Parts',
                'url'        => '/linh-kien-pc',
                'image'      => '/templates/laptopre/assets/images/featured-real/linh-kien-pc.png',
                'sort_order' => 7,
                'active'     => true,
            ],
            [
                'key'        => 'linh-kien-laptop',
                'title_vi'   => 'Linh kiện Laptop',
                'title_en'   => 'Laptop Parts',
                'url'        => '/linh-kien-laptop',
                'image'      => '/templates/laptopre/assets/images/featured-real/linh-kien-laptop.png',
                'sort_order' => 8,
                'active'     => true,
            ],
            [
                'key'        => 'thiet-bi-van-phong',
                'title_vi'   => 'Thiết bị văn phòng',
                'title_en'   => 'Office & Printers',
                'url'        => '/thiet-bi-van-phong',
                'image'      => '/templates/laptopre/assets/images/featured-real/thiet-bi-van-phong.png',
                'sort_order' => 9,
                'active'     => true,
            ],
            [
                'key'        => 'thiet-bi-mang',
                'title_vi'   => 'Thiết bị mạng',
                'title_en'   => 'Networking',
                'url'        => '/thiet-bi-mang',
                'image'      => '/templates/laptopre/assets/images/featured-real/thiet-bi-mang.png',
                'sort_order' => 10,
                'active'     => true,
            ],
        ];
    }

    /**
     * Lấy cấu hình đầy đủ dùng cho màn hình Admin (luôn sắp theo sort_order).
     */
    public static function allRaw()
    {
        $defaults = self::defaults();
        $defaultMap = [];
        foreach ($defaults as $def) {
            $defaultMap[$def['key']] = $def;
        }

        $parsed = null;
        try {
            if (Schema::hasTable('settings')) {
                $row = Setting::where('key', self::SETTING_KEY)->first();
                if ($row) {
                    $raw = method_exists($row, 'rawViValue') ? $row->rawViValue() : $row->value;
                    $decoded = json_decode((string) $raw, true);
                    if (is_array($decoded) && !empty($decoded)) {
                        $parsed = $decoded;
                    }
                }
            }
        } catch (\Throwable $e) {
            $parsed = null;
        }

        if ($parsed === null) {
            return $defaults;
        }

        $items = [];
        foreach ($parsed as $idx => $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $key = trim((string) ($entry['key'] ?? ''));
            $def = ($key !== '' && isset($defaultMap[$key])) ? $defaultMap[$key] : [
                'key'        => $key !== '' ? $key : ('custom-' . ($idx + 1)),
                'title_vi'   => 'Danh mục',
                'title_en'   => 'Category',
                'url'        => '/',
                'image'      => '/templates/laptopre/assets/images/featured-real/laptop-moi.png',
                'sort_order' => $idx + 1,
                'active'     => true,
            ];

            $titleVi = trim((string) ($entry['title_vi'] ?? $def['title_vi']));
            $titleEn = trim((string) ($entry['title_en'] ?? $def['title_en']));
            $url = trim((string) ($entry['url'] ?? $def['url']));
            $img = trim((string) ($entry['image'] ?? ''));
            if ($img === '') {
                $img = $def['image'];
            }

            $items[] = [
                'key'        => $def['key'],
                'title_vi'   => $titleVi !== '' ? $titleVi : $def['title_vi'],
                'title_en'   => $titleEn !== '' ? $titleEn : ($titleVi !== '' ? $titleVi : $def['title_en']),
                'url'        => self::normalizeTargetUrl($url, $def['url']),
                'image'      => self::normalizeImageUrl($img, $def['image']),
                'sort_order' => isset($entry['sort_order']) ? max(1, (int) $entry['sort_order']) : ($idx + 1),
                'active'     => array_key_exists('active', $entry) ? (bool) $entry['active'] : true,
            ];
        }

        if (empty($items)) {
            return $defaults;
        }

        usort($items, function ($a, $b) {
            return ((int) $a['sort_order']) <=> ((int) $b['sort_order']);
        });

        return array_values($items);
    }

    /**
     * Dữ liệu hiển thị trên Trang chủ (giới hạn 10 mục đang bật).
     */
    public static function getForLocale($locale = 'vi')
    {
        $isEn = ($locale === 'en');
        $raw = self::allRaw();
        $out = [];

        foreach ($raw as $item) {
            if (empty($item['active'])) {
                continue;
            }
            $out[] = [
                'key'     => $item['key'],
                'title'   => $isEn ? ($item['title_en'] ?: $item['title_vi']) : $item['title_vi'],
                'url'     => function_exists('locale_url') ? locale_url($item['url']) : $item['url'],
                'raw_url' => $item['url'],
                'image'   => $item['image'],
            ];
            if (count($out) >= 10) {
                break;
            }
        }

        return $out;
    }

    /**
     * Lưu cấu hình JSON vào bảng settings và xóa cache Trang chủ.
     */
    public static function saveItems(array $items)
    {
        usort($items, function ($a, $b) {
            return ((int) ($a['sort_order'] ?? 0)) <=> ((int) ($b['sort_order'] ?? 0));
        });

        $payload = json_encode(array_values($items), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        Setting::updateOrCreate(
            ['key' => self::SETTING_KEY],
            [
                'value'    => $payload,
                'value_en' => null,
            ]
        );

        self::clearHomeCache();
    }

    /**
     * Khôi phục mặc định 10 danh mục nổi bật.
     */
    public static function resetToDefaults()
    {
        Setting::where('key', self::SETTING_KEY)->delete();
        self::clearHomeCache();
    }

    /**
     * Xóa cache Trang chủ VI/EN sau khi Admin cập nhật.
     */
    public static function clearHomeCache()
    {
        foreach (['vi', 'en'] as $loc) {
            Cache::forget('home_page_sections_v6_' . $loc);
            Cache::forget('home_page_sections_v7_' . $loc);
            Cache::forget('home_page_sections_v8_' . $loc);
            Cache::forget('home_featured_categories_' . $loc);
        }
    }

    public static function normalizeTargetUrl($url, $fallback = '/')
    {
        $u = trim((string) $url);
        if ($u === '') {
            return $fallback;
        }
        if (preg_match('#^https?://#i', $u)) {
            return $u;
        }
        return '/' . ltrim($u, '/');
    }

    public static function normalizeImageUrl($img, $fallback = '/templates/laptopre/assets/images/featured-real/laptop-moi.png')
    {
        $i = trim((string) $img);
        if ($i === '') {
            return $fallback;
        }
        static $legacySvgMap = [
            '/templates/laptopre/assets/images/featured/laptop-moi.svg'          => '/templates/laptopre/assets/images/featured-real/laptop-moi.png',
            '/templates/laptopre/assets/images/featured/laptop-nhap-khau.svg'    => '/templates/laptopre/assets/images/featured-real/laptop-moi-nhap-khau.png',
            '/templates/laptopre/assets/images/featured/laptop-cu.svg'           => '/templates/laptopre/assets/images/featured-real/laptop-cu.png',
            '/templates/laptopre/assets/images/featured/pc-may-ban.svg'          => '/templates/laptopre/assets/images/featured-real/pc-may-ban.png',
            '/templates/laptopre/assets/images/featured/man-hinh.svg'            => '/templates/laptopre/assets/images/featured-real/man-hinh.png',
            '/templates/laptopre/assets/images/featured/phu-kien.svg'            => '/templates/laptopre/assets/images/featured-real/phu-kien.png',
            '/templates/laptopre/assets/images/featured/linh-kien-pc.svg'        => '/templates/laptopre/assets/images/featured-real/linh-kien-pc.png',
            '/templates/laptopre/assets/images/featured/linh-kien-laptop.svg'    => '/templates/laptopre/assets/images/featured-real/linh-kien-laptop.png',
            '/templates/laptopre/assets/images/featured/thiet-bi-van-phong.svg'  => '/templates/laptopre/assets/images/featured-real/thiet-bi-van-phong.png',
            '/templates/laptopre/assets/images/featured/thiet-bi-mang.svg'       => '/templates/laptopre/assets/images/featured-real/thiet-bi-mang.png',
        ];
        if (isset($legacySvgMap[$i])) {
            return $legacySvgMap[$i];
        }
        if (preg_match('#^https?://#i', $i)) {
            return $i;
        }
        if (strpos($i, '//') === 0) {
            return 'https:' . $i;
        }
        return '/' . ltrim($i, '/');
    }
}
