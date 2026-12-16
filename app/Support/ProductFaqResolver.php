<?php

namespace App\Support;

use App\Model\Policy;
use App\Model\WarrantyBrand;
use App\Model\WarrantyCenter;
use Illuminate\Support\Facades\Cache;

/**
 * ProductFaqResolver
 *
 * Hệ thống chọn lọc Câu hỏi thường gặp (#qa) động thông minh cho trang Chi tiết sản phẩm.
 * Luôn trả về từ 3 đến 4 câu hỏi (< 5 câu), không trùng lặp, hỗ trợ đa ngôn ngữ VI/EN:
 *  - Tiêu chí 1: Chính sách đổi trả đúng theo phân loại sản phẩm
 *      + Laptop: tự động phân biệt theo parameter (Laptop mới chính hãng / Laptop mới nhập khẩu / Laptop cũ)
 *      + Các ngành hàng khác (PC, Màn hình, Linh kiện, Phụ kiện, TB Văn phòng, Phần mềm...): lấy đúng chính sách đổi trả tương ứng
 *  - Tiêu chí 2: Chính sách & Trung tâm bảo hành theo đúng Hãng sản xuất (từ bảng policies + warranty_brands/warranty_centers)
 *  - Tiêu chí 3: 1 câu hỏi chuyên biệt phù hợp nhất với đặc thù dòng sản phẩm (Bảo hành Laptop cũ, Khui hộp Apple, Giao hàng & đồng kiểm PC/Màn hình, Hỗ trợ lắp đặt nâng cấp Linh kiện...)
 *  - Bắt buộc luôn có: Hướng dẫn & Chính sách thanh toán
 *
 * Tương thích hoàn toàn PHP 7.2+ / Laravel 7.x.
 */
class ProductFaqResolver
{
    /**
     * Bản đồ nhận diện thương hiệu từ slug/tên sản phẩm & parameter.
     *
     * @var array
     */
    protected static $brandDefinitions = [
        'apple' => [
            'display'       => 'Apple',
            'warranty_slug' => 'apple',
            'param_slugs'   => ['macbook', 'apple', 'apple-ipad', 'iphone'],
            'keywords'      => ['macbook', 'apple', 'imac', 'mac mini', 'ipad', 'airpods'],
        ],
        'dell' => [
            'display'       => 'Dell',
            'warranty_slug' => 'dell',
            'param_slugs'   => ['dell', 'sac-dell', 'man-hinh-dell'],
            'keywords'      => ['dell', 'inspiron', 'latitude', 'vostro', 'alienware', 'optiplex', 'precision'],
        ],
        'asus' => [
            'display'       => 'ASUS',
            'warranty_slug' => 'asus',
            'param_slugs'   => ['asus', 'sac-asus', 'man-hinh-asus'],
            'keywords'      => ['asus', 'zenbook', 'vivobook', 'expertbook', 'proart', 'rog ', 'tuf '],
        ],
        'lenovo' => [
            'display'       => 'Lenovo',
            'warranty_slug' => 'lenovo',
            'param_slugs'   => ['lenovo', 'man-hinh-lenovo', 'sac-lenovo'],
            'keywords'      => ['lenovo', 'thinkpad', 'ideapad', 'legion', 'thinkbook', 'thinkcentre', 'thinkvision', 'yoga ', 'loq '],
        ],
        'hp' => [
            'display'       => 'HP',
            'warranty_slug' => 'hp',
            'param_slugs'   => ['hp', 'sac-hp', 'may-in-hp'],
            'keywords'      => ['hp ', 'pavilion', 'elitebook', 'probook', 'victus', 'omen', 'spectre', 'envy', 'prodesk', 'elitedesk', 'zbook', 'laserjet'],
        ],
        'acer' => [
            'display'       => 'Acer',
            'warranty_slug' => 'acer',
            'param_slugs'   => ['acer', 'sac-acer'],
            'keywords'      => ['acer', 'aspire', 'predator', 'nitro ', 'swift ', 'travelmate'],
        ],
        'msi' => [
            'display'       => 'MSI',
            'warranty_slug' => 'msi',
            'param_slugs'   => ['msi', 'sac-msi'],
            'keywords'      => ['msi', 'katana', 'cyborg', 'stealth', 'raider', 'prestige'],
        ],
        'gigabyte' => [
            'display'       => 'GIGABYTE',
            'warranty_slug' => null,
            'param_slugs'   => ['gigabyte', 'nguon-gigabyte'],
            'keywords'      => ['gigabyte', 'aorus'],
        ],
        'lg' => [
            'display'       => 'LG',
            'warranty_slug' => 'lg',
            'param_slugs'   => ['lg-gram', 'lg', 'man-hinh-lg'],
            'keywords'      => ['lg ', 'lg-', 'lg gram', 'ultragear'],
        ],
        'microsoft' => [
            'display'       => 'Microsoft Surface',
            'warranty_slug' => 'microsoft',
            'param_slugs'   => ['microsoft-surface', 'microsoft', 'surface'],
            'keywords'      => ['surface', 'microsoft'],
        ],
        'samsung' => [
            'display'       => 'Samsung',
            'warranty_slug' => 'samsung',
            'param_slugs'   => ['samsung', 'man-hinh-samsung'],
            'keywords'      => ['samsung', 'galaxy', 'odyssey'],
        ],
        'viewsonic' => [
            'display'       => 'ViewSonic',
            'warranty_slug' => null,
            'param_slugs'   => ['viewsonic', 'man-hinh-viewsonic'],
            'keywords'      => ['viewsonic'],
        ],
        'aoc' => [
            'display'       => 'AOC',
            'warranty_slug' => null,
            'param_slugs'   => ['aoc', 'man-hinh-aoc'],
            'keywords'      => ['aoc '],
        ],
        'philips' => [
            'display'       => 'Philips',
            'warranty_slug' => null,
            'param_slugs'   => ['philips', 'man-hinh-philips'],
            'keywords'      => ['philips'],
        ],
        'xiaomi' => [
            'display'       => 'Xiaomi',
            'warranty_slug' => null,
            'param_slugs'   => ['xiaomi'],
            'keywords'      => ['xiaomi', 'redmi'],
        ],
    ];

    /**
     * Giải quyết danh sách 3 - 4 câu hỏi thường gặp tối ưu nhất cho sản phẩm.
     *
     * @param mixed       $product
     * @param mixed       $config
     * @param string|null $locale
     * @return array<int, array{key:string, question:string, answer_html:string, policy_url:string}>
     */
    public static function resolve($product, $config = null, $locale = null)
    {
        if (!$product) {
            return [];
        }

        $loc = $locale ?: (function_exists('current_locale') ? current_locale() : (app()->getLocale() ?: 'vi'));
        $loc = ($loc === 'en') ? 'en' : 'vi';
        $prodId = (int) ($product->id ?? 0);
        $cfgId = (int) ($config->id ?? 0);

        $cacheKey = 'product_smart_faqs_v3_' . $prodId . '_' . $cfgId . '_' . $loc;

        return Cache::remember($cacheKey, 1800, function () use ($product, $config, $loc) {
            return static::buildFaqList($product, $config, $loc);
        });
    }

    /**
     * Xây dựng danh sách FAQ (tối thiểu 3 câu, tối đa 4 câu < 5).
     *
     * @param mixed  $product
     * @param mixed  $config
     * @param string $loc
     * @return array
     */
    protected static function buildFaqList($product, $config, $loc)
    {
        $isEn = ($loc === 'en');
        $type = trim((string) ($product->type ?? 'laptop'));
        $productTitle = static::extractProductTitle($product);
        $paramSlugs = static::collectParameterSlugs($product);
        $brandInfo = static::detectBrand($product, $config, $paramSlugs);
        $laptopSegment = static::detectLaptopSegment($product, $config, $paramSlugs);

        $items = [];
        $usedKeys = [];

        $addFaq = function ($item) use (&$items, &$usedKeys) {
            if (!$item || empty($item['question']) || empty($item['answer_html'])) {
                return;
            }
            $k = (string) ($item['key'] ?? md5($item['question']));
            if (isset($usedKeys[$k])) {
                return;
            }
            $usedKeys[$k] = true;
            $items[] = $item;
        };

        if ($type === 'laptop') {
            // 1. TIÊU CHÍ 1 (LAPTOP): Chính sách đổi trả theo đúng phân loại Parameter (Mới chính hãng / Mới nhập khẩu / Cũ)
            $addFaq(static::resolveLaptopReturnFaq($laptopSegment, $productTitle, $loc));

            // 2. TIÊU CHÍ 2 (LAPTOP): Chính sách bảo hành theo đúng Hãng sản xuất
            $addFaq(static::resolveBrandWarrantyFaq($brandInfo, $type, $laptopSegment, $productTitle, $loc));

            // 3. TIÊU CHÍ 3 (BỔ SUNG HỢP LÝ THEO ĐẶC THÙ MÁY):
            if ($laptopSegment === 'cu') {
                // Laptop cũ -> Gói bảo hành Laptop cũ tại Thanh Hương
                $addFaq(static::buildPolicyFaqBySlug(
                    'Cac-goi-bao-hanh-va-chinh-sach-bao-hanh-laptop-cu',
                    $isEn ? 'Pre-Owned Laptop Warranty Packages at Thanh Huong' : 'Chính sách & Các gói bảo hành Laptop cũ tại Thanh Hương',
                    $productTitle,
                    $loc,
                    true
                ));
            } elseif ($brandInfo && $brandInfo['key'] === 'apple') {
                // MacBook -> Chính sách khui (mở) hộp sản phẩm Apple
                $addFaq(static::buildPolicyFaqBySlug(
                    'chinh-sach-khui-mo-hop-san-pham-apple',
                    $isEn ? 'Apple Factory-Sealed Unboxing Policy' : 'Chính sách khui (mở) hộp sản phẩm Apple chính hãng',
                    $productTitle,
                    $loc,
                    true
                ));
            } else {
                // Laptop mới / mới nhập khẩu -> Chính sách giao hàng miễn phí & đồng kiểm toàn quốc
                $addFaq(static::buildPolicyFaqBySlug(
                    'chinh-sach-giao-hang',
                    $isEn ? 'Nationwide Delivery & Order Inspection Policy' : 'Chính sách giao hàng miễn phí & Đồng kiểm toàn quốc',
                    $productTitle,
                    $loc,
                    true
                ));
            }
        } elseif ($type === 'phan-mem') {
            // PHẦN MỀM BẢN QUYỀN
            $addFaq(static::buildSoftwareActivationFaq($loc));
            $addFaq(static::buildPolicyFaqBySlug(
                'chinh-sach-hang-chinh-hang',
                $isEn ? '100% Genuine Software License Warranty' : 'Cam kết & Chính sách bảo hành bản quyền chính hãng 100%',
                $productTitle,
                $loc,
                true
            ));
            $addFaq(static::buildPolicyFaqBySlug(
                'huong-dan-mua-hang',
                $isEn ? 'Online Ordering & Remote Setup Guide' : 'Hướng dẫn đặt mua & Hỗ trợ cài đặt từ xa',
                $productTitle,
                $loc,
                true
            ));
        } else {
            // CÁC DÒNG SẢN PHẨM KHÁC: Máy bàn (PC), Màn hình, Linh kiện, Phụ kiện, Thiết bị văn phòng, Thiết bị mạng, Máy tính bảng...
            // 1. Chính sách đổi trả theo đúng nhóm ngành hàng
            $addFaq(static::resolveCatalogReturnFaq($type, $laptopSegment, $productTitle, $loc));

            // 2. Chính sách bảo hành theo Hãng hoặc theo Ngành hàng (PC lắp ráp / Màn hình / Linh kiện...)
            $addFaq(static::resolveBrandWarrantyFaq($brandInfo, $type, $laptopSegment, $productTitle, $loc));

            // 3. Đề xuất thông minh theo đặc thù từng dòng sản phẩm
            if (in_array($type, ['linh-kien-pc', 'linh-kien-laptop', 'ram-laptop'], true)) {
                $addFaq(static::buildPolicyFaqBySlug(
                    'dich-vu-nang-cap-doi-may',
                    $isEn ? 'Component Installation & Upgrade Support at Thanh Huong' : 'Dịch vụ hỗ trợ lắp đặt, nâng cấp linh kiện & Đổi máy',
                    $productTitle,
                    $loc,
                    true
                ));
            } elseif ($type === 'may-tinh-bang' && $brandInfo && $brandInfo['key'] === 'apple') {
                $addFaq(static::buildPolicyFaqBySlug(
                    'chinh-sach-khui-mo-hop-san-pham-apple',
                    $isEn ? 'Apple Product Unboxing Policy' : 'Chính sách khui (mở) hộp sản phẩm Apple chính hãng',
                    $productTitle,
                    $loc,
                    true
                ));
            } elseif ($type === 'may-ban') {
                $addFaq(static::buildPolicyFaqBySlug(
                    'chinh-sach-giao-hang',
                    $isEn ? 'Free Safe PC Shipping & On-Site Inspection Policy' : 'Chính sách vận chuyển an toàn & Đồng kiểm Máy tính bàn (PC) tận nơi',
                    $productTitle,
                    $loc,
                    true
                ));
            } elseif ($type === 'man-hinh-may-tinh') {
                $addFaq(static::buildPolicyFaqBySlug(
                    'chinh-sach-giao-hang',
                    $isEn ? 'Monitor Delivery & Panel Inspection Upon Receipt' : 'Chính sách vận chuyển & Đồng kiểm ngoại quan màn hình khi nhận hàng',
                    $productTitle,
                    $loc,
                    true
                ));
            } else {
                $addFaq(static::buildPolicyFaqBySlug(
                    'chinh-sach-giao-hang',
                    $isEn ? 'Nationwide Delivery & COD Inspection Policy' : 'Chính sách giao hàng tận nơi & Kiểm tra sản phẩm khi nhận',
                    $productTitle,
                    $loc,
                    true
                ));
            }
        }

        // BẢO ĐẢM TỐI THIỂU 2 TIÊU CHÍ TRƯỚC KHI GHÉP HƯỚNG DẪN THANH TOÁN
        if (count($items) < 2) {
            $addFaq(static::buildPolicyFaqBySlug(
                'chinh-sach-giao-hang',
                $isEn ? 'Delivery & Inspection Policy' : 'Chính sách giao hàng & Kiểm tra sản phẩm',
                $productTitle,
                $loc,
                true
            ));
        }
        if (count($items) < 2) {
            $addFaq(static::buildPolicyFaqBySlug(
                'chinh-sach-hang-chinh-hang',
                $isEn ? '100% Authentic Product Guarantee' : 'Cam kết sản phẩm chính hãng tại Thanh Hương',
                $productTitle,
                $loc,
                true
            ));
        }

        // Giữ tối đa 3 tiêu chí phía trước để khi cộng câu Hướng dẫn thanh toán luôn < 5 câu (tổng = 3 hoặc 4 câu)
        if (count($items) > 3) {
            $items = array_slice($items, 0, 3);
        }

        // 4. LUÔN LUÔN LẤY (BẮT BUỘC): Hướng dẫn thanh toán
        $paymentItem = static::resolvePaymentFaq($productTitle, $loc);
        if ($paymentItem) {
            $items[] = $paymentItem;
        }

        return array_values($items);
    }

    /**
     * Phân loại Laptop theo parameter: 'cu' | 'moi_nhap_khau' | 'moi_chinh_hang'.
     * Lưu ý kiểm tra 'laptop-moi-nhap-khau' TRƯỚC 'laptop-moi' vì SP nhập khẩu gắn cả 2 parameter.
     */
    protected static function detectLaptopSegment($product, $config, array $paramSlugs)
    {
        if (
            in_array('laptop-cu-re-hon-toi-70', $paramSlugs, true)
            || in_array('laptop-cu', $paramSlugs, true)
        ) {
            return 'cu';
        }

        if (in_array('laptop-moi-nhap-khau', $paramSlugs, true)) {
            return 'moi_nhap_khau';
        }

        if (in_array('laptop-moi-chinh-hang', $paramSlugs, true)) {
            return 'moi_chinh_hang';
        }

        $haystack = mb_strtolower(
            trim((string) ($product->name ?? '') . ' ' . (string) ($product->slug ?? '') . ' ' . (string) ($config->short_param ?? '') . ' ' . (string) ($config->name ?? '')),
            'UTF-8'
        );

        if (
            strpos($haystack, 'like new') !== false
            || strpos($haystack, 'like-new') !== false
            || strpos($haystack, 'laptop cũ') !== false
            || strpos($haystack, 'laptop-cu') !== false
            || strpos($haystack, 'máy cũ') !== false
        ) {
            return 'cu';
        }

        if (strpos($haystack, 'nhập khẩu') !== false || strpos($haystack, 'nhap-khau') !== false) {
            return 'moi_nhap_khau';
        }

        return 'moi_chinh_hang';
    }

    /**
     * Tiêu chí 1 cho riêng Laptop: Chính sách đổi trả theo 3 nhóm (Mới - Cũ - Mới nhập khẩu).
     */
    protected static function resolveLaptopReturnFaq($segment, $productTitle, $loc)
    {
        $isEn = ($loc === 'en');

        if ($segment === 'cu') {
            return static::buildPolicyFaqBySlug(
                'chinh-sach-doi-tra-laptop-cu',
                $isEn ? 'Pre-Owned Laptop Exchange & Return Policy' : 'Chính sách đổi trả sản phẩm Laptop cũ',
                $productTitle,
                $loc,
                true
            );
        }

        if ($segment === 'moi_nhap_khau') {
            return static::buildPolicyFaqBySlug(
                'laptop-moi-nhap-khau',
                $isEn ? 'Return & Warranty Policy for Brand-New Imported Laptops' : 'Chính sách đổi trả & bảo hành Laptop mới nhập khẩu',
                $productTitle,
                $loc,
                true
            );
        }

        $item = static::buildPolicyFaqBySlug(
            'chinh-sach-doi-tra-bao-hanh-ap-dung-laptop-moi-100-chinh-hang',
            $isEn ? 'Return & Warranty Policy for Brand-New Genuine Laptops' : 'Chính sách đổi trả & bảo hành Laptop mới chính hãng',
            $productTitle,
            $loc,
            true
        );

        if (!$item) {
            $item = static::buildPolicyFaqBySlug(
                'chinh-sach-doi-tra-doi-voi-laptop-moi',
                $isEn ? 'Return Policy for Brand-New Laptops' : 'Chính sách đổi trả sản phẩm Laptop mới',
                $productTitle,
                $loc,
                false
            );
        }

        return $item;
    }

    /**
     * Chính sách đổi trả cho các ngành hàng khác (Máy bàn, Màn hình, Linh kiện, Phụ kiện, TB Văn phòng...).
     */
    protected static function resolveCatalogReturnFaq($type, $segment, $productTitle, $loc)
    {
        $isEn = ($loc === 'en');

        if ($segment === 'cu') {
            return static::buildPolicyFaqBySlug(
                'chinh-sach-doi-tra-laptop-cu',
                $isEn ? 'Pre-Owned Product Exchange & Return Policy' : 'Chính sách đổi trả sản phẩm đã qua sử dụng',
                $productTitle,
                $loc,
                true
            );
        }

        $titleMapVi = [
            'may-ban'            => 'Chính sách đổi trả & bảo hành Máy tính để bàn (PC)',
            'man-hinh-may-tinh'  => 'Chính sách đổi trả & bảo hành Màn hình máy tính chính hãng',
            'linh-kien-pc'       => 'Chính sách đổi trả & bảo hành Linh kiện PC chính hãng',
            'linh-kien-laptop'   => 'Chính sách đổi trả & bảo hành Linh kiện Laptop',
            'ram-laptop'         => 'Chính sách đổi trả & bảo hành RAM / Linh kiện nâng cấp',
            'phu-kien'           => 'Chính sách đổi trả & bảo hành Phụ kiện công nghệ',
            'thiet-bi-van-phong' => 'Chính sách đổi trả & bảo hành Máy in & Thiết bị văn phòng',
            'thiet-bi-mang'      => 'Chính sách đổi trả & bảo hành Thiết bị mạng chính hãng',
            'may-tinh-bang'      => 'Chính sách đổi trả & bảo hành Máy tính bảng chính hãng',
        ];
        $titleMapEn = [
            'may-ban'            => 'Return & Warranty Policy for Desktop PCs',
            'man-hinh-may-tinh'  => 'Return & Warranty Policy for Genuine Monitors',
            'linh-kien-pc'       => 'Return & Warranty Policy for PC Components',
            'linh-kien-laptop'   => 'Return & Warranty Policy for Laptop Replacement Parts',
            'ram-laptop'         => 'Return & Warranty Policy for Memory & Upgrade Parts',
            'phu-kien'           => 'Return & Warranty Policy for Tech Accessories',
            'thiet-bi-van-phong' => 'Return & Warranty Policy for Printers & Office Equipment',
            'thiet-bi-mang'      => 'Return & Warranty Policy for Networking Equipment',
            'may-tinh-bang'      => 'Return & Warranty Policy for Genuine Tablets',
        ];

        $customTitle = $isEn
            ? ($titleMapEn[$type] ?? 'Return & Warranty Policy for Brand-New Genuine Products')
            : ($titleMapVi[$type] ?? 'Chính sách đổi trả & bảo hành sản phẩm mới chính hãng');

        return static::buildPolicyFaqBySlug(
            'chinh-sach-doi-tra-bao-hanh-ap-dung-laptop-moi-100-chinh-hang',
            $customTitle,
            $productTitle,
            $loc,
            true
        );
    }

    /**
     * Tiêu chí 2: Chính sách bảo hành theo Hãng (dựa vào tên hãng lấy đúng phần bảo hành của hãng trong Policy / WarrantyBrand).
     */
    protected static function resolveBrandWarrantyFaq($brandInfo, $type, $laptopSegment, $productTitle, $loc)
    {
        $isEn = ($loc === 'en');
        $brandKey = $brandInfo['key'] ?? '';
        $brandDisplay = $brandInfo['display'] ?? '';

        // 1. Ưu tiên bài viết chính sách bảo hành chuyên biệt theo Hãng + Ngành hàng trong bảng policies
        if ($type === 'man-hinh-may-tinh') {
            $monitorPolicyByBrand = [
                'asus'      => 'chinh-sach-bao-hanh-man-hinh-asus-bao-hanh-tan-noi',
                'viewsonic' => 'bao-hanh-man-hinh-chinh-hang-viewsonic-36-thang-tai-viet-nam',
                'aoc'       => 'chinh-sach-bao-hanh-man-hinh-aoc',
                'philips'   => 'trung-tam-bao-hanh-man-hinh-philips-tai-viet-nam-huong-dan-tra-cuu-va-bao-hanh-chinh-hang',
            ];
            if ($brandKey !== '' && isset($monitorPolicyByBrand[$brandKey])) {
                $monFaq = static::buildPolicyFaqBySlug(
                    $monitorPolicyByBrand[$brandKey],
                    $isEn ? ('Official ' . $brandDisplay . ' Monitor Warranty Policy') : ('Chính sách bảo hành màn hình chính hãng ' . $brandDisplay),
                    $productTitle,
                    $loc,
                    false
                );
                if ($monFaq) {
                    if (!empty($brandInfo['warranty_slug'])) {
                        $monFaq['policy_url'] = static::formatPolicyUrl('/cau-hoi-thuong-gap/huong-dan-va-tra-cuu-bao-hanh/' . $brandInfo['warranty_slug'], $loc);
                    }
                    return $monFaq;
                }
            }
        }

        if ($brandKey === 'gigabyte') {
            $gigaSlug = ($type === 'laptop')
                ? 'chinh-sach-bao-hanh-laptop-gigabyte-chinh-hang-tai-viet-nam'
                : 'trung-tam-bao-hanh-chinh-hang-gigabyte-tai-viet-nam';
            $gigaFaq = static::buildPolicyFaqBySlug(
                $gigaSlug,
                $isEn ? 'Official GIGABYTE Warranty Policy in Vietnam' : 'Chính sách & Trung tâm bảo hành chính hãng GIGABYTE tại Việt Nam',
                $productTitle,
                $loc,
                false
            );
            if ($gigaFaq) {
                return $gigaFaq;
            }
        }

        if ($brandKey === 'viewsonic') {
            $vsFaq = static::buildPolicyFaqBySlug(
                'bao-hanh-man-hinh-chinh-hang-viewsonic-36-thang-tai-viet-nam',
                $isEn ? 'Official ViewSonic Warranty Policy in Vietnam' : 'Chính sách bảo hành chính hãng ViewSonic tại Việt Nam',
                $productTitle,
                $loc,
                false
            );
            if ($vsFaq) {
                return $vsFaq;
            }
        }

        if ($brandKey === 'aoc') {
            $aocFaq = static::buildPolicyFaqBySlug(
                'chinh-sach-bao-hanh-man-hinh-aoc',
                $isEn ? 'Official AOC Warranty Policy in Vietnam' : 'Chính sách bảo hành chính hãng AOC tại Việt Nam',
                $productTitle,
                $loc,
                false
            );
            if ($aocFaq) {
                return $aocFaq;
            }
        }

        if ($brandKey === 'philips') {
            $phFaq = static::buildPolicyFaqBySlug(
                'trung-tam-bao-hanh-man-hinh-philips-tai-viet-nam-huong-dan-tra-cuu-va-bao-hanh-chinh-hang',
                $isEn ? 'Official Philips Warranty Policy & Service Centers' : 'Chính sách & Trung tâm bảo hành chính hãng Philips tại Việt Nam',
                $productTitle,
                $loc,
                false
            );
            if ($phFaq) {
                return $phFaq;
            }
        }

        if ($brandKey === 'xiaomi') {
            $xmFaq = static::buildPolicyFaqBySlug(
                'bao-hanh-12-thang-chinh-hang-xiaomi-viet-nam',
                $isEn ? 'Official Xiaomi Warranty Policy in Vietnam' : 'Chính sách & Trung tâm bảo hành chính hãng Xiaomi tại Việt Nam',
                $productTitle,
                $loc,
                false
            );
            if ($xmFaq) {
                return $xmFaq;
            }
        }

        // 2. Lấy dữ liệu bảo hành theo Hãng từ hệ thống Policy Bảo hành hãng (WarrantyBrand + WarrantyCenter: /cau-hoi-thuong-gap/huong-dan-va-tra-cuu-bao-hanh/{brand})
        if (!empty($brandInfo['warranty_slug'])) {
            $wb = WarrantyBrand::where('slug', $brandInfo['warranty_slug'])->first();
            if ($wb) {
                return static::buildWarrantyBrandFaq($wb, $brandKey, $brandDisplay ?: $wb->name, $type, $loc);
            }
        }

        // 3. Nếu là Lenovo nhưng chưa khớp WarrantyBrand thì fallback bài Lenovo Premier Support
        if ($brandKey === 'lenovo') {
            $lenovoFaq = static::buildPolicyFaqBySlug(
                'trung-tam-bao-hanh-lenovo-tai-viet-nam',
                $isEn ? 'Official Lenovo Warranty & Premier Support in Vietnam' : 'Chính sách & Trung tâm bảo hành chính hãng Lenovo tại Việt Nam',
                $productTitle,
                $loc,
                false
            );
            if ($lenovoFaq) {
                return $lenovoFaq;
            }
        }

        // 4. Fallback thông minh khi sản phẩm không gắn hãng cụ thể (VD: PC lắp ráp Thanh Hương, Phụ kiện chung, Máy in hãng khác...)
        if ($type === 'may-ban') {
            return static::buildCustomPcWarrantyFaq($brandDisplay, $loc);
        }

        if ($type === 'laptop' && $laptopSegment === 'cu') {
            return static::buildPolicyFaqBySlug(
                'Cac-goi-bao-hanh-va-chinh-sach-bao-hanh-laptop-cu',
                $isEn ? 'Pre-Owned Laptop Warranty Policy at Thanh Huong' : 'Chính sách bảo hành Laptop cũ tại Thanh Hương Technology',
                $productTitle,
                $loc,
                true
            );
        }

        $genericTitle = $brandDisplay !== ''
            ? ($isEn ? ('Official ' . $brandDisplay . ' Warranty & Support at Thanh Huong') : ('Chính sách bảo hành ' . $brandDisplay . ' & Tiếp nhận tại Thanh Hương'))
            : ($isEn ? 'Product Warranty & Service Reception at Thanh Huong' : 'Chính sách bảo hành sản phẩm mới & Tiếp nhận tại Thanh Hương');

        $fallbackWarranty = static::buildPolicyFaqBySlug('bao-hanh-san-pham-moi', $genericTitle, $productTitle, $loc, false);
        if ($fallbackWarranty) {
            $fallbackWarranty['policy_url'] = static::formatPolicyUrl('/cau-hoi-thuong-gap/huong-dan-va-tra-cuu-bao-hanh', $loc);
            return $fallbackWarranty;
        }

        return static::buildPolicyFaqBySlug('huong-dan-va-tra-cuu-bao-hanh', $genericTitle, $productTitle, $loc, true);
    }

    /**
     * Dựng nội dung chuẩn xác cho Chính sách bảo hành theo Hãng từ bảng warranty_brands + warranty_centers
     * (đồng bộ 100% với /cau-hoi-thuong-gap/huong-dan-va-tra-cuu-bao-hanh/{brand}).
     */
    protected static function buildWarrantyBrandFaq($wb, $brandKey, $brandName, $type, $loc)
    {
        $isEn = ($loc === 'en');
        $totalCenters = WarrantyCenter::where('warranty_brand_id', $wb->id)->count();

        // Phân bổ đều các điểm bảo hành tiêu biểu tại 3 miền (Đà Nẵng, Hà Nội, TP.HCM, Cần Thơ) thay vì dồn 1 tỉnh
        $allBrandCenters = WarrantyCenter::where('warranty_brand_id', $wb->id)
            ->orderBy('id', 'asc')
            ->get();

        $pickedCenters = [];
        $pickedIds = [];
        $regionBuckets = [
            'Đà Nẵng'     => 2,
            'Hà Nội'      => 2,
            'Hồ Chí Minh' => 2,
            'Cần Thơ'     => 1,
        ];
        foreach ($regionBuckets as $cityKw => $maxPerCity) {
            $taken = 0;
            foreach ($allBrandCenters as $cRow) {
                if (count($pickedCenters) >= 6 || $taken >= $maxPerCity) {
                    break;
                }
                if (isset($pickedIds[$cRow->id])) {
                    continue;
                }
                if (mb_stripos((string) $cRow->city, $cityKw, 0, 'UTF-8') !== false) {
                    $pickedCenters[] = $cRow;
                    $pickedIds[$cRow->id] = true;
                    $taken++;
                }
            }
        }
        foreach ($allBrandCenters as $cRow) {
            if (count($pickedCenters) >= 6) {
                break;
            }
            if (!isset($pickedIds[$cRow->id])) {
                $pickedCenters[] = $cRow;
                $pickedIds[$cRow->id] = true;
            }
        }
        $priorityCenters = collect($pickedCenters);

        $brandPageUrl = static::formatPolicyUrl('/cau-hoi-thuong-gap/huong-dan-va-tra-cuu-bao-hanh/' . $wb->slug, $loc);
        $safeBrand = e($brandName);

        // Ghi chú đặc quyền bảo hành riêng của từng hãng nổi bật
        $extraBrandHighlight = '';
        if ($brandKey === 'dell') {
            $extraBrandHighlight = $isEn
                ? '<p><strong>Dell Official Support Highlight:</strong> Toll-free 24/7 Dell Vietnam warranty hotline <strong>1800 545 455</strong> (supports Dell In-Home / ProSupport service on eligible models in Hanoi, Da Nang, and Ho Chi Minh City).</p>'
                : '<p><strong>Đặc quyền bảo hành Dell Việt Nam:</strong> Hỗ trợ tổng đài bảo hành miễn phí 24/7 của Dell <strong>1800 545 455</strong> (áp dụng dịch vụ Bảo hành tận nơi In-Home / ProSupport cho các dòng máy đủ điều kiện tại Hà Nội, Đà Nẵng, TP. Hồ Chí Minh).</p>';
        } elseif ($brandKey === 'lenovo') {
            $extraBrandHighlight = $isEn
                ? '<p><strong>Lenovo Official Support Highlight:</strong> Genuine Lenovo products enjoy fast warranty diagnostics, genuine parts replacement, and <strong>Lenovo Premier Support / Premium Care</strong> on eligible series.</p>'
                : '<p><strong>Đặc quyền bảo hành Lenovo Việt Nam:</strong> Sản phẩm Lenovo chính hãng được hỗ trợ chẩn đoán nhanh, linh kiện chính hãng và gói dịch vụ cao cấp <strong>Lenovo Premier Support / Premium Care</strong> trên các dòng máy áp dụng.</p>';
        } elseif ($brandKey === 'lg' && $type === 'laptop') {
            $extraBrandHighlight = $isEn
                ? '<p><strong>LG Gram Official Support:</strong> Genuine LG Gram laptops are supported across LG authorized service centers nationwide and LG Vietnam customer care hotline <strong>1800 1503</strong>.</p>'
                : '<p><strong>Đặc quyền bảo hành LG Gram:</strong> Laptop LG Gram chính hãng được tiếp nhận tại hệ thống Trung tâm bảo hành LG toàn quốc và tổng đài miễn phí <strong>1800 1503</strong>.</p>';
        } elseif ($brandKey === 'asus') {
            $extraBrandHighlight = $isEn
                ? '<p><strong>ASUS Official Support:</strong> Supported at authorized ASUS service points nationwide and ASUS Vietnam hotline <strong>1800 6588</strong>.</p>'
                : '<p><strong>Hỗ trợ chính hãng ASUS Việt Nam:</strong> Tiếp nhận bảo hành tại mạng lưới TTBH ủy quyền ASUS trên toàn quốc và tổng đài miễn phí <strong>1800 6588</strong>.</p>';
        }

        $officialDocHtml = '';
        if (!empty($wb->policy_url)) {
            $safePolicyUrl = e($wb->policy_url);
            $officialDocHtml = $isEn
                ? '<p>Official manufacturer warranty terms: <a href="' . $safePolicyUrl . '" target="_blank" rel="nofollow noopener">' . $safeBrand . ' Official Warranty Policy</a>.</p>'
                : '<p>Văn bản quy định từ hãng: <a href="' . $safePolicyUrl . '" target="_blank" rel="nofollow noopener">Xem chi tiết quy định bảo hành chính hãng ' . $safeBrand . '</a>.</p>';
        }

        $centersHtml = '';
        if ($priorityCenters->count() > 0) {
            $rowsHtml = '';
            foreach ($priorityCenters as $c) {
                $city = e(trim((string) $c->city));
                $addr = e(trim((string) $c->address));
                $phone = trim((string) $c->phone);
                $phoneHtml = $phone !== ''
                    ? (' <span style="color:#0159a0;font-weight:600;">(' . ($isEn ? 'Tel: ' : 'ĐT: ') . e($phone) . ')</span>')
                    : '';
                $rowsHtml .= '<li><strong>' . ($city !== '' ? ($city . ': ') : '') . '</strong>' . $addr . $phoneHtml . '</li>';
            }

            $headingCenters = $isEn
                ? ('<h4>1. Authorized ' . $safeBrand . ' Service Centers in Vietnam (' . $totalCenters . ' locations)</h4>')
                : ('<h4>1. Trung tâm bảo hành ủy quyền chính hãng ' . $safeBrand . ' (' . $totalCenters . ' điểm trên toàn quốc)</h4>');

            $centersHtml = $headingCenters . '<ul>' . $rowsHtml . '</ul>';
        }

        if ($isEn) {
            $thReceptionHtml = '<h4>' . ($centersHtml !== '' ? '2' : '1') . '. Free Warranty Reception & Support at Thanh Huong Technology</h4>'
                . '<p>Customers may bring products directly to any authorized <strong>' . $safeBrand . '</strong> service center above, OR drop them off free of charge at any <strong>Thanh Huong Technology</strong> branch for full representation, temporary loaner laptop support, and urgent data backup (Warranty Hotline: <strong>096 888 63 63</strong>):</p>'
                . '<ul>'
                . '<li><strong>Da Nang:</strong> 143 Ham Nghi (0949.12.1368) &amp; 24 Thai Thi Boi, Thanh Khe (096.888.63.63)</li>'
                . '<li><strong>Hanoi:</strong> No. 22 Alley 178 Thai Ha, Dong Da (096.993.6777)</li>'
                . '<li><strong>Ho Chi Minh City:</strong> No. 51 A4 Street, Bay Hien (0345.674.889)</li>'
                . '</ul>';
        } else {
            $thReceptionHtml = '<h4>' . ($centersHtml !== '' ? '2' : '1') . '. Gửi tiếp nhận & hỗ trợ bảo hành miễn phí qua Thanh Hương Technology</h4>'
                . '<p>Quý khách có thể mang máy trực tiếp tới Trung tâm bảo hành ủy quyền <strong>' . $safeBrand . '</strong> ở trên, hoặc gửi tại 4 chi nhánh <strong>Thanh Hương Technology</strong> để được đại diện làm việc với hãng, hỗ trợ mượn máy dùng tạm và sao lưu dữ liệu (Tổng đài bảo hành: <strong>096 888 63 63</strong>):</p>'
                . '<ul>'
                . '<li><strong>Đà Nẵng:</strong> 143 Hàm Nghi (0949.12.1368) &amp; 24 Thái Thị Bôi, Q. Thanh Khê (096.888.63.63)</li>'
                . '<li><strong>Hà Nội:</strong> Số 22 Ngõ 178 Thái Hà, Q. Đống Đa (096.993.6777)</li>'
                . '<li><strong>TP. Hồ Chí Minh:</strong> Số 51 Đường A4, P. Bảy Hiền (0345.674.889)</li>'
                . '</ul>';
        }

        $rawHtml = '<div class="th-faq-brand-warranty">'
            . '<p>'
            . ($isEn
                ? ('Genuine <strong>' . $safeBrand . '</strong> products distributed by Thanh Huong Technology are covered by official manufacturer warranty standards across Vietnam with transparent, fast turnaround.')
                : ('Sản phẩm <strong>' . $safeBrand . '</strong> phân phối tại Thanh Hương Technology được hưởng đầy đủ chế độ bảo hành theo tiêu chuẩn nhà sản xuất trên toàn quốc với quy trình tiếp nhận nhanh chóng, minh bạch.'))
            . '</p>'
            . $extraBrandHighlight
            . $officialDocHtml
            . $centersHtml
            . $thReceptionHtml
            . '</div>';

        $question = $isEn
            ? ('Official ' . $brandName . ' Warranty Policy & Service Centers')
            : ('Chính sách & Trung tâm bảo hành chính hãng ' . $brandName);

        return [
            'key'         => 'warranty_brand_' . $wb->slug,
            'question'    => $question,
            'answer_html' => AppleProseNormalizer::render($rawHtml, $question),
            'policy_url'  => $brandPageUrl,
            'link_label'  => $isEn
                ? ('View all ' . $totalCenters . ' ' . $brandName . ' service centers & lookup warranty')
                : ('Xem toàn bộ ' . $totalCenters . ' điểm bảo hành ' . $brandName . ' & Tra cứu bảo hành'),
        ];
    }

    /**
     * Chính sách bảo hành tối ưu cho Máy bàn / PC lắp ráp / Workstation khi không thuộc 1 hãng OEM đơn lẻ.
     */
    protected static function buildCustomPcWarrantyFaq($brandDisplay, $loc)
    {
        $isEn = ($loc === 'en');
        $title = $isEn
            ? 'Desktop PC & Workstation Component Warranty Policy'
            : 'Chính sách bảo hành Máy tính để bàn (PC) & Hỗ trợ kỹ thuật';

        if ($isEn) {
            $html = '<div>'
                . '<p>All Desktop PCs, Gaming PCs, and Workstations at <strong>Thanh Huong Technology</strong> are built from 100% genuine components with full manufacturer warranty:</p>'
                . '<ul>'
                . '<li><strong>Per-component official warranty (12 to 36 months):</strong> CPU, Mainboard, RAM, SSD, VGA, and PSU carry individual official distributor warranties up to 36 months.</li>'
                . '<li><strong>1-for-1 first-month replacement:</strong> Immediate replacement for any hardware defect caused by the manufacturer during the first 30 days.</li>'
                . '<li><strong>Lifetime software &amp; cleaning support:</strong> Free diagnostics, OS/driver troubleshooting, and thermal maintenance at our Hanoi, Da Nang, and Ho Chi Minh City showrooms (Hotline: <strong>096 888 63 63</strong>).</li>'
                . '</ul>'
                . '</div>';
        } else {
            $html = '<div>'
                . '<p>Toàn bộ Máy tính để bàn (PC lắp ráp, PC Gaming, Đồ họa &amp; Workstation' . ($brandDisplay ? (' ' . e($brandDisplay)) : '') . ') tại <strong>Thanh Hương Technology</strong> cam kết 100% linh kiện chính hãng, bảo hành minh bạch:</p>'
                . '<ul>'
                . '<li><strong>Bảo hành chính hãng theo từng linh kiện (12 – 36 tháng):</strong> CPU, Mainboard, RAM, SSD, Card đồ họa (VGA), Nguồn (PSU)... được bảo hành chính hãng theo đúng thời hạn tiêu chuẩn của nhà sản xuất lên tới 36 tháng.</li>'
                . '<li><strong>Lỗi 1 đổi 1 trong tháng đầu:</strong> Đổi mới ngay linh kiện gặp lỗi kỹ thuật từ nhà sản xuất trong 30 ngày đầu sử dụng.</li>'
                . '<li><strong>Hỗ trợ kỹ thuật &amp; hậu mãi trọn đời:</strong> Miễn phí kiểm tra phần cứng, hỗ trợ cài đặt Windows/phần mềm từ xa và tiếp nhận bảo hành nhanh tại 4 chi nhánh Hà Nội, Đà Nẵng, TP.HCM (Tổng đài bảo hành: <strong>096 888 63 63</strong>).</li>'
                . '</ul>'
                . '</div>';
        }

        return [
            'key'         => 'custom_pc_warranty',
            'question'    => $title,
            'answer_html' => AppleProseNormalizer::render($html, $title),
            'policy_url'  => static::formatPolicyUrl('/cau-hoi-thuong-gap/huong-dan-va-tra-cuu-bao-hanh', $loc),
            'link_label'  => $isEn ? 'View Warranty Guide & Lookup' : 'Xem hướng dẫn & tra cứu bảo hành chi tiết',
        ];
    }

    /**
     * Câu hỏi chuyên biệt cho Phần mềm bản quyền.
     */
    protected static function buildSoftwareActivationFaq($loc)
    {
        $isEn = ($loc === 'en');
        $title = $isEn
            ? 'License Key Delivery & Remote Activation Guide'
            : 'Hướng dẫn nhận Key bản quyền & Kích hoạt phần mềm';

        $html = $isEn
            ? '<p>Your official license key is delivered directly to your registered Email / Zalo right after payment confirmation, accompanied by official download links and step-by-step activation instructions. Our technical team also provides free remote activation assistance via UltraViewer / TeamViewer (8:00 – 20:00 daily).</p>'
            : '<p>Mã Key bản quyền chính hãng sẽ được gửi trực tiếp qua Email / Zalo đăng ký của Quý khách ngay sau khi xác nhận thanh toán, kèm đường dẫn tải bộ cài gốc từ hãng và hướng dẫn kích hoạt chi tiết. Đội ngũ kỹ thuật Thanh Hương luôn sẵn sàng hỗ trợ cài đặt và kích hoạt miễn phí từ xa qua UltraViewer / TeamViewer (8:00 – 20:00 hàng ngày).</p>';

        return [
            'key'         => 'software_activation_guide',
            'question'    => $title,
            'answer_html' => AppleProseNormalizer::render($html, $title),
            'policy_url'  => '',
        ];
    }

    /**
     * Luôn luôn lấy (Bắt buộc): Hướng dẫn & Chính sách thanh toán (từ Policy slug = chinh-sach-thanh-toan).
     */
    protected static function resolvePaymentFaq($productTitle, $loc)
    {
        $isEn = ($loc === 'en');
        $title = $isEn ? 'Payment Guide & Payment Methods' : 'Hướng dẫn thanh toán';

        $fromDb = static::buildPolicyFaqBySlug('chinh-sach-thanh-toan', $title, $productTitle, $loc, true);
        if ($fromDb) {
            return $fromDb;
        }

        $fallbackHtml = $isEn
            ? '<h4>I. In-Store Payment</h4><p>Pay by cash, instant QR/bank transfer, ATM/Visa/MasterCard POS terminal, or 0% installment at any Thanh Huong Technology showroom.</p><h4>II. Cash on Delivery (COD) &amp; Online Payment</h4><p>Pay upon delivery after inspecting your order, or pay online via bank transfer / QR code / installment.</p>'
            : '<h4>I. Thanh toán trực tiếp tại cửa hàng</h4><p>Hỗ trợ tiền mặt, chuyển khoản QR ngân hàng, quẹt thẻ ATM/Visa/MasterCard qua POS và trả góp 0% tại hệ thống showroom Thanh Hương Technology.</p><h4>II. Thanh toán khi nhận hàng (COD) &amp; Trực tuyến</h4><p>Quý khách được kiểm tra sản phẩm trước khi thanh toán tiền mặt hoặc chuyển khoản cho nhân viên giao hàng, hoặc thanh toán trực tuyến qua QR / thẻ ngân hàng.</p>';

        return [
            'key'         => 'policy_chinh-sach-thanh-toan',
            'question'    => $title,
            'answer_html' => AppleProseNormalizer::render($fallbackHtml, $title),
            'policy_url'  => static::formatPolicyUrl('/cau-hoi-thuong-gap/chinh-sach-thanh-toan', $loc),
        ];
    }

    /**
     * Tải bài viết Policy theo slug, dọn sạch CSS toàn cục rủi ro (body/html/:root) và chuẩn hoá qua AppleProseNormalizer.
     */
    protected static function buildPolicyFaqBySlug($slug, $overrideQuestion, $productTitle, $loc, $includePublicLink = true)
    {
        $isEn = ($loc === 'en');
        $query = Policy::query();
        if ($isEn) {
            $query->withTranslation('en');
        }
        $policy = $query->where('slug', $slug)->first();
        if (!$policy) {
            return null;
        }

        $rawAnswer = method_exists($policy, 'tr') ? $policy->tr('answer', $loc) : $policy->answer;
        if ($isEn && !empty($policy->answer_en) && $rawAnswer === $policy->answer) {
            $rawAnswer = $policy->answer_en;
        }
        $rawAnswer = static::sanitizeEmbeddedPolicyCss((string) $rawAnswer);
        if (trim(strip_tags($rawAnswer)) === '') {
            return null;
        }

        $dbQuestion = method_exists($policy, 'tr') ? $policy->tr('question', $loc) : $policy->question;
        if ($isEn && !empty($policy->question_en) && $dbQuestion === $policy->question) {
            $dbQuestion = $policy->question_en;
        }
        $finalQuestion = $overrideQuestion ?: strip_tags(trim((string) $dbQuestion));

        $policyUrl = '';
        if ($includePublicLink && (string) ($policy->type ?? '') === 'active') {
            $targetSlug = ($isEn && !empty($policy->slug_en)) ? $policy->slug_en : $policy->slug;
            if (!empty($targetSlug)) {
                $policyUrl = static::formatPolicyUrl('/cau-hoi-thuong-gap/' . $targetSlug, $loc);
            }
        }

        return [
            'key'         => 'policy_' . $policy->id,
            'question'    => $finalQuestion,
            'answer_html' => AppleProseNormalizer::render($rawAnswer, $productTitle ?: $finalQuestion),
            'policy_url'  => $policyUrl,
            'link_label'  => $isEn ? 'Read full policy article' : 'Xem toàn bộ bài viết chính sách',
        ];
    }

    /**
     * Ngăn các thẻ <style> nhúng trong bài viết Policy ghi đè :root, html, body hoặc .footer của trang Chi tiết.
     */
    protected static function sanitizeEmbeddedPolicyCss($html)
    {
        if (stripos($html, '<style') === false) {
            return $html;
        }

        return (string) preg_replace_callback('/<style\b[^>]*>(.*?)<\/style>/is', function ($m) {
            $css = (string) $m[1];
            $css = preg_replace('/(?<=^|\}|\s)(:root|html|body|\.footer)\s*\{[^}]*\}/i', '', $css);
            $css = str_replace('--th-', '--th-pol-', $css);
            return '<style>' . $css . '</style>';
        }, $html);
    }

    /**
     * Thu thập toàn bộ slug_value từ $product->parameter.
     */
    protected static function collectParameterSlugs($product)
    {
        $slugs = [];
        if (isset($product->parameter) && is_iterable($product->parameter)) {
            foreach ($product->parameter as $p) {
                $sv = trim(mb_strtolower((string) ($p->slug_value ?? ''), 'UTF-8'));
                if ($sv !== '') {
                    $slugs[] = $sv;
                }
            }
        }
        return array_values(array_unique($slugs));
    }

    /**
     * Nhận diện hãng sản xuất từ parameter hang-san-xuat, các parameter con hoặc tên/slug sản phẩm.
     *
     * @return array|null
     */
    protected static function detectBrand($product, $config, array $paramSlugs)
    {
        $type = trim((string) ($product->type ?? ''));

        // PC lắp ráp / Workstation tự build gồm nhiều hãng linh kiện khác nhau -> dùng chính sách bảo hành theo từng linh kiện PC
        if ($type === 'may-ban' && in_array('pc-lap-rap', $paramSlugs, true)) {
            return null;
        }

        $explicitBrandSlug = '';
        $explicitBrandValue = '';

        if (isset($product->parameter) && is_iterable($product->parameter)) {
            foreach ($product->parameter as $p) {
                if (($p->slug_name ?? '') === 'hang-san-xuat' && !empty($p->slug_value)) {
                    $explicitBrandSlug = mb_strtolower(trim((string) $p->slug_value), 'UTF-8');
                    $explicitBrandValue = trim((string) ($p->value ?? ''));
                    break;
                }
            }
        }

        // 1. Khớp trực tiếp theo slug parameter hãng sản xuất
        if ($explicitBrandSlug !== '') {
            foreach (static::$brandDefinitions as $key => $def) {
                if ($explicitBrandSlug === $key || in_array($explicitBrandSlug, $def['param_slugs'], true)) {
                    return [
                        'key'           => $key,
                        'display'       => $def['display'],
                        'warranty_slug' => $def['warranty_slug'],
                    ];
                }
            }
        }

        // 2. Khớp theo các parameter phụ (VD: man-hinh-lenovo, sac-dell, nguon-gigabyte...)
        foreach (static::$brandDefinitions as $key => $def) {
            foreach ($def['param_slugs'] as $ps) {
                if (in_array($ps, $paramSlugs, true)) {
                    return [
                        'key'           => $key,
                        'display'       => $def['display'],
                        'warranty_slug' => $def['warranty_slug'],
                    ];
                }
            }
        }

        // 3. Khớp từ khóa trên Tên / Slug sản phẩm (quan trọng cho Màn hình, Linh kiện, Máy bàn, Phụ kiện)
        $haystack = ' ' . mb_strtolower(
            trim((string) ($product->name ?? '') . ' ' . str_replace('-', ' ', (string) ($product->slug ?? '')) . ' ' . (string) ($config->name ?? '')),
            'UTF-8'
        ) . ' ';

        foreach (static::$brandDefinitions as $key => $def) {
            foreach ($def['keywords'] as $kw) {
                if (strpos($haystack, $kw) !== false) {
                    return [
                        'key'           => $key,
                        'display'       => $def['display'],
                        'warranty_slug' => $def['warranty_slug'],
                    ];
                }
            }
        }

        // 4. Nếu sản phẩm có parameter hang-san-xuat lạ chưa nằm trong bảng tĩnh (VD: Canon, Brother, Kingston...)
        if ($explicitBrandValue !== '') {
            $wb = WarrantyBrand::where('slug', $explicitBrandSlug)->first();
            return [
                'key'           => $explicitBrandSlug,
                'display'       => $explicitBrandValue,
                'warranty_slug' => $wb ? $wb->slug : null,
            ];
        }

        return null;
    }

    protected static function extractProductTitle($product)
    {
        if (method_exists($product, 'tr')) {
            return trim((string) $product->tr('name'));
        }
        return trim((string) ($product->name ?? ''));
    }

    protected static function formatPolicyUrl($relativePath, $loc = 'vi')
    {
        $path = '/' . ltrim((string) $relativePath, '/');
        if ($loc === 'en') {
            return (strpos($path, '/en/') === 0) ? $path : ('/en' . $path);
        }
        return $path;
    }
}
