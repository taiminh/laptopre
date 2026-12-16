<?php

namespace App\Support;

use App\Model\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class HomeDealsStore
{
    const SETTING_KEY = 'home_deals_config';

    /**
     * Cấu hình mặc định toàn diện theo nhịp TGDĐ (đồng bộ màu xanh/trắng Thanh Hương).
     */
    public static function defaults()
    {
        return [
            'deal_stage' => [
                'active'            => true,
                'header_banner'     => '/templates/laptopre/assets/images/banners/deal-stage-header.jpg',
                'title_vi'          => 'DEAL ĐẸP CÓ HẠN',
                'title_en'          => 'LIMITED HOT DEALS',
                'subtitle_vi'       => 'RẺ HƠN MỖI NGÀY · GIÁ SỐC ONLINE',
                'subtitle_en'       => 'BETTER DEALS EVERY DAY · ONLINE EXCLUSIVE',
                'per_tab_limit'     => 12,
                'tabs' => [
                    [
                        'key'         => 'flash-sale',
                        'label_vi'    => 'Flash Sale Giá Sốc',
                        'label_en'    => 'Flash Sale',
                        'url'         => '/khuyen-mai',
                        'product_ids' => [],
                        'auto_fill'   => true,
                    ],
                    [
                        'key'         => 'only-thanh-huong',
                        'label_vi'    => 'Chỉ có tại Thanh Hương',
                        'label_en'    => 'Only at Thanh Huong',
                        'url'         => '/laptop-moi',
                        'product_ids' => [],
                        'auto_fill'   => true,
                    ],
                    [
                        'key'         => 'online-only',
                        'label_vi'    => 'Rẻ hơn mỗi ngày',
                        'label_en'    => 'Online Only',
                        'url'         => '/khuyen-mai',
                        'product_ids' => [],
                        'auto_fill'   => true,
                    ],
                    [
                        'key'         => 'laptop-moi',
                        'label_vi'    => 'Laptop mới',
                        'label_en'    => 'New Laptops',
                        'url'         => '/laptop-moi',
                        'product_ids' => [],
                        'auto_fill'   => true,
                    ],
                    [
                        'key'         => 'may-ban',
                        'label_vi'    => 'PC - Máy bàn',
                        'label_en'    => 'Desktop PCs',
                        'url'         => '/may-ban',
                        'product_ids' => [],
                        'auto_fill'   => true,
                    ],
                    [
                        'key'         => 'man-hinh',
                        'label_vi'    => 'Màn hình',
                        'label_en'    => 'Monitors',
                        'url'         => '/man-hinh-may-tinh',
                        'product_ids' => [],
                        'auto_fill'   => true,
                    ],
                    [
                        'key'         => 'phu-kien',
                        'label_vi'    => 'Phụ kiện',
                        'label_en'    => 'Accessories',
                        'url'         => '/phu-kien',
                        'product_ids' => [],
                        'auto_fill'   => true,
                    ],
                ],
            ],
            'duo_banners' => [
                'active' => true,
                'items'  => [
                    [
                        'key'      => 'duo-1',
                        'title_vi' => 'Đặc quyền Chia sẻ rủi ro: Bảo vệ rơi vỡ · Vào nước · Cháy nổ (02 năm đầu)',
                        'title_en' => 'Device Risk Sharing: Drop, Liquid & Fire Support (First 2 Years)',
                        'url'      => '/cac-cau-hoi-thuong-gap/dac-quyen-chia-se-rui-ro-bao-ve-thiet-bi-khoi-su-co-roi-vo-vao-nuoc-chay-no',
                        'image'    => '/templates/laptopre/assets/images/banners/duo-1.jpg',
                        'active'   => true,
                    ],
                    [
                        'key'      => 'duo-2',
                        'title_vi' => 'Thu Cũ Đổi Mới — Lên đời thiết bị dễ dàng, trợ giá tới 5.000.000đ',
                        'title_en' => 'Trade-In & Upgrade Program — Transparent Valuation up to 5M',
                        'url'      => '/cac-cau-hoi-thuong-gap/doi-cu-lay-moi',
                        'image'    => '/templates/laptopre/assets/images/banners/duo-2.jpg',
                        'active'   => true,
                    ],
                    [
                        'key'      => 'duo-3',
                        'title_vi' => 'Đặc quyền Học sinh · Sinh viên & Giáo dục: Giảm 300K–600K + Quà tới 800K',
                        'title_en' => 'Student & Educator Privilege: Cash Off 300K–600K + Gifts up to 800K',
                        'url'      => '/cac-cau-hoi-thuong-gap/dac-quyen-tro-gia-danh-rieng-cho-hoc-sinh-sinh-vien-nganh-giao-duc',
                        'image'    => '/templates/laptopre/assets/images/banners/duo-3.jpg',
                        'active'   => true,
                    ],
                    [
                        'key'      => 'duo-4',
                        'title_vi' => 'Chính sách Trả góp 100% giá trị: Thẻ tín dụng 3–12T & HD Saison / FE / Mcredit',
                        'title_en' => 'Flexible 100% Installment: Credit Cards (3–12M) & Finance Partners',
                        'url'      => '/cac-cau-hoi-thuong-gap/tra-gop-100-gia-tri-san-pham-qua-to-chuc-tin-dung-hd-saison-fe-mcredit',
                        'image'    => '/templates/laptopre/assets/images/banners/duo-4.jpg',
                        'active'   => true,
                    ],
                ],
            ],
            'online_spotlight' => [
                'active'     => true,
                'heading_vi' => 'Chương trình khuyến mãi & Ưu đãi nổi bật',
                'heading_en' => 'Featured Promotions & Exclusive Offers',
                'items'      => [
                    [
                        'key'      => 'spot-sale-xmas',
                        'title_vi' => 'Đại Tiệc Sale Giáng Sinh – Giảm Đến 1.000.000đ',
                        'title_en' => 'Christmas Mega Sale – Save Up To 1,000,000 VND',
                        'url'      => '/cau-hoi-thuong-gap/dai-tiec-sale-giang-sinh-san-deal-hot-tiet-kiem-den-1000000d',
                        'image'    => '/templates/laptopre/assets/images/banners/spot-sale-xmas.webp',
                    ],
                    [
                        'key'      => 'spot-sale-1',
                        'title_vi' => 'Mua Laptop Gigabyte – Nhận Quà Đến 1.400.000đ',
                        'title_en' => 'Buy Gigabyte Laptops – Get Gifts Up To 1.4M VND',
                        'url'      => '/tin-tuc/mua-laptop-gigabyte-nhan-qua-den-1400000d-301',
                        'image'    => '/templates/laptopre/assets/images/banners/spot-sale-1.webp',
                    ],
                    [
                        'key'      => 'spot-sale-2',
                        'title_vi' => 'Đại Tiệc Sale Công Nghệ – Tiết Kiệm Đến 1.000.000đ',
                        'title_en' => 'Tech Mega Sale – Save Up To 1,000,000 VND',
                        'url'      => '/cau-hoi-thuong-gap/dai-tiec-sale-cong-nghe-san-deal-hot-tiet-kiem-den-1000000d',
                        'image'    => '/templates/laptopre/assets/images/banners/spot-sale-2.webp',
                    ],
                    [
                        'key'      => 'spot-sale-3',
                        'title_vi' => 'Lên Đời Laptop AI Chốt Năm – Quà Gigabyte Đến 2.000.000đ',
                        'title_en' => 'Upgrade AI Laptop Year-End – Gigabyte Gifts Up To 2M',
                        'url'      => '/tin-tuc/len-doi-laptop-ai-deal-hoi-chot-nam-nhan-qua-tang-gigabyte-tri-gia-den-2000000d-300',
                        'image'    => '/templates/laptopre/assets/images/banners/spot-sale-3.webp',
                    ],
                    [
                        'key'      => 'spot-sale-4',
                        'title_vi' => 'Khuyến Mãi Lenovo: Tab Xịn Quà Slay – Học Hăng Say',
                        'title_en' => 'Lenovo Promotion: Exclusive Gifts on Lenovo Tabs',
                        'url'      => '/tin-tuc/chuong-trinh-khuyen-mai-lenovo-tab-xin-qua-slay-hoc-hang-say-299',
                        'image'    => '/templates/laptopre/assets/images/banners/spot-sale-4.webp',
                    ],
                    [
                        'key'      => 'spot-sale-5',
                        'title_vi' => 'Mua PC AORUS Prime 3 – Tặng Màn Hình Gaming 2K 210Hz (4.69 Triệu)',
                        'title_en' => 'Buy AORUS Prime 3 PC – Free 2K 210Hz Gaming Monitor',
                        'url'      => '/tin-tuc/mua-pc-aorus-prime-3-nhan-ngay-man-hinh-gaming-2k-210hz-tri-gia-4690000-vnd-298',
                        'image'    => '/templates/laptopre/assets/images/banners/spot-sale-5.webp',
                    ],
                    [
                        'key'      => 'spot-sale-6',
                        'title_vi' => 'Đặt Trước MSI Prestige 14 Flip AI+ Van Gogh – Quà Độc Quyền',
                        'title_en' => 'Pre-order MSI Prestige 14 Flip AI+ – Exclusive Gift Bundle',
                        'url'      => '/tin-tuc/dat-truoc-msi-prestige-14-flip-ai-vincent-van-gogh-edition-nhan-tron-bo-qua-tang-doc-quyen-287',
                        'image'    => '/templates/laptopre/assets/images/banners/spot-sale-6.webp',
                    ],
                    [
                        'key'      => 'spot-sale-8',
                        'title_vi' => 'Đặc Quyền Nâng Cấp Bảo Hành Miễn Phí – An Tâm Gấp Bội',
                        'title_en' => 'Complimentary Warranty Upgrade – Extra Peace of Mind',
                        'url'      => '/cau-hoi-thuong-gap/chuong-trinh-khuyen-mai-bao-hanh-dac-quyen-an-tam-gap-boi-trai-nghiem-toi-da',
                        'image'    => '/templates/laptopre/assets/images/banners/spot-sale-8.webp',
                    ],
                    [
                        'key'      => 'spot-sale-9',
                        'title_vi' => 'Đồng Hành Rủi Ro Thiết Bị – Tặng Voucher 3.000.000đ',
                        'title_en' => 'Device Risk Protection – 3,000,000 VND Support Voucher',
                        'url'      => '/cau-hoi-thuong-gap/dac-quyen-chia-se-rui-ro-bao-ve-thiet-bi-khoi-su-co-roi-vo-vao-nuoc-chay-no',
                        'image'    => '/templates/laptopre/assets/images/banners/spot-sale-9.webp',
                    ],
                    [
                        'key'      => 'spot-sale-10',
                        'title_vi' => 'Đặc Quyền Học Sinh Sinh Viên & Giáo Dục – Giảm 600K + Quà 800K',
                        'title_en' => 'Student & Educator Privilege – 600K Off + 800K Gift',
                        'url'      => '/cau-hoi-thuong-gap/dac-quyen-tro-gia-danh-rieng-cho-hoc-sinh-sinh-vien-nganh-giao-duc',
                        'image'    => '/templates/laptopre/assets/images/banners/spot-sale-10.webp',
                    ],
                ],
            ],
            'campaign_strip' => [
                'active'       => true,
                'theme'        => 'christmas-2026',
                'eyebrow_vi'   => 'SALE GIÁNG SINH · 20/12 – 27/12/2026',
                'eyebrow_en'   => 'CHRISTMAS SALE · DEC 20 – 27, 2026',
                'heading_vi'   => 'Giáng Sinh Rộn Ràng – Deal Ngon Ngập Tràn',
                'heading_en'   => 'Merry Christmas – Mega Tech Deals',
                'poster_image' => '/templates/laptopre/assets/images/banners/poster-xmas-2026.jpg',
                'poster_url'   => '/khuyen-mai#fs-xmas-deals',
                'more_url'     => '/khuyen-mai#fs-xmas-deals',
                // 26 SP nhóm Giảm trực tiếp 1.000.000₫ (từ danh sách Giáng Sinh 2026)
                'group1_ids'   => [4140, 4869, 5226, 3822, 4777, 2009, 845, 660, 203, 232, 1137, 4021, 3714, 208, 5366, 6059, 4307, 127, 123, 968, 971, 674, 3362, 5029, 5032, 6125],
                // 62 SP nhóm Giảm 5% tối đa 500.000₫ (từ danh sách Giáng Sinh 2026)
                'group2_ids'   => [5273, 6156, 5566, 5567, 5565, 6154, 6230, 6225, 6222, 6217, 6221, 6223, 4867, 6785, 6786, 855, 2528, 6065, 2523, 6203, 853, 6048, 3533, 1762, 4019, 2102, 4338, 210, 3645, 4898, 4339, 4951, 4952, 4444, 6116, 6130, 3647, 3681, 2438, 3872, 6866, 5548, 6749, 6842, 4160, 5030, 4059, 5108, 5583, 5057, 5058, 6739, 4070, 5283, 6828, 6829, 6759, 4690, 5136, 6229, 6473, 3566],
                'product_ids'  => [4140, 4869, 5226, 3822, 4777, 4021, 3714, 5366, 6059, 4307, 5029, 5032, 5273, 6156, 5566, 6154, 6230, 4867, 6203, 4019, 4338, 3645, 4898, 4160, 5030, 5583, 4070, 4690, 5136, 6229],
            ],
        ];
    }

    /**
     * Đọc cấu hình đã lưu (hoặc fallback mặc định sạch sẽ).
     */
    public static function allRaw()
    {
        $def = self::defaults();
        $saved = null;
        try {
            if (Schema::hasTable('settings')) {
                $row = Setting::where('key', self::SETTING_KEY)->first();
                if ($row) {
                    $raw = method_exists($row, 'rawViValue') ? $row->rawViValue() : $row->value;
                    $decoded = json_decode((string) $raw, true);
                    if (is_array($decoded) && !empty($decoded)) {
                        $saved = $decoded;
                    }
                }
            }
        } catch (\Throwable $e) {
            $saved = null;
        }

        if ($saved === null) {
            return $def;
        }

        $out = $def;

        if (!empty($saved['deal_stage']) && is_array($saved['deal_stage'])) {
            $ds = $saved['deal_stage'];
            $out['deal_stage']['active'] = array_key_exists('active', $ds) ? (bool) $ds['active'] : true;
            $out['deal_stage']['header_banner'] = self::normalizeImg($ds['header_banner'] ?? '', $def['deal_stage']['header_banner']);
            $out['deal_stage']['title_vi'] = trim((string) ($ds['title_vi'] ?? $def['deal_stage']['title_vi'])) ?: $def['deal_stage']['title_vi'];
            $out['deal_stage']['title_en'] = trim((string) ($ds['title_en'] ?? $def['deal_stage']['title_en'])) ?: $def['deal_stage']['title_en'];
            $out['deal_stage']['subtitle_vi'] = trim((string) ($ds['subtitle_vi'] ?? $def['deal_stage']['subtitle_vi'])) ?: $def['deal_stage']['subtitle_vi'];
            $out['deal_stage']['subtitle_en'] = trim((string) ($ds['subtitle_en'] ?? $def['deal_stage']['subtitle_en'])) ?: $def['deal_stage']['subtitle_en'];
            $out['deal_stage']['per_tab_limit'] = max(6, min(24, (int) ($ds['per_tab_limit'] ?? 12)));

            if (!empty($ds['tabs']) && is_array($ds['tabs'])) {
                $savedKeys = [];
                foreach ($ds['tabs'] as $tab) {
                    if (is_array($tab) && !empty($tab['key'])) {
                        $savedKeys[] = trim((string) $tab['key']);
                    }
                }
                // Tự động nâng cấp nếu DB vẫn đang lưu bộ tab cũ (có laptop-cu / thiếu only-thanh-huong, online-only)
                $isLegacyDealTabs = in_array('laptop-cu', $savedKeys, true)
                    || in_array('laptop-nhap-khau', $savedKeys, true)
                    || !in_array('only-thanh-huong', $savedKeys, true)
                    || !in_array('online-only', $savedKeys, true);

                if ($isLegacyDealTabs) {
                    $out['deal_stage']['tabs'] = $def['deal_stage']['tabs'];
                } else {
                    $defTabMap = [];
                    foreach ($def['deal_stage']['tabs'] as $dt) {
                        $defTabMap[$dt['key']] = $dt;
                    }
                    $cleanTabs = [];
                    foreach ($ds['tabs'] as $idx => $tab) {
                        if (!is_array($tab)) {
                            continue;
                        }
                        $k = trim((string) ($tab['key'] ?? 'tab-' . ($idx + 1)));
                        $dTab = isset($defTabMap[$k]) ? $defTabMap[$k] : [
                            'key'         => $k,
                            'label_vi'    => 'Ưu đãi',
                            'label_en'    => 'Deals',
                            'url'         => '/khuyen-mai',
                            'product_ids' => [],
                            'auto_fill'   => true,
                        ];
                        $cleanTabs[] = [
                            'key'         => $k,
                            'label_vi'    => trim((string) ($tab['label_vi'] ?? $dTab['label_vi'])) ?: $dTab['label_vi'],
                            'label_en'    => trim((string) ($tab['label_en'] ?? $dTab['label_en'])) ?: $dTab['label_en'],
                            'url'         => self::normalizeUrl($tab['url'] ?? '', $dTab['url']),
                            'product_ids' => self::cleanIntIds($tab['product_ids'] ?? []),
                            'auto_fill'   => array_key_exists('auto_fill', $tab) ? (bool) $tab['auto_fill'] : true,
                        ];
                    }
                    if (!empty($cleanTabs)) {
                        $out['deal_stage']['tabs'] = $cleanTabs;
                    }
                }
            }
        }

        if (!empty($saved['duo_banners']) && is_array($saved['duo_banners'])) {
            $db = $saved['duo_banners'];
            $out['duo_banners']['active'] = array_key_exists('active', $db) ? (bool) $db['active'] : true;
            if (!empty($db['items']) && is_array($db['items'])) {
                $items = [];
                foreach ($db['items'] as $idx => $it) {
                    if (!is_array($it)) {
                        continue;
                    }
                    $defItem = $def['duo_banners']['items'][$idx] ?? $def['duo_banners']['items'][0];
                    $rawTitle = trim((string) ($it['title_vi'] ?? ''));
                    $isLegacySeed = (strpos($rawTitle, 'Laptop Mới & Nhập Khẩu chỉ từ 8.990.000') !== false
                        || strpos($rawTitle, 'Ưu đãi Học sinh Sinh viên giảm đến 1.300.000') !== false
                        || strpos($rawTitle, 'Laptop Nhập Khẩu Mỹ Âu') !== false
                        || strpos($rawTitle, 'Đại Tiệc Build PC Gaming & Đồ Họa Chỉ Từ') !== false);
                    $items[] = $isLegacySeed ? $defItem : [
                        'key'      => trim((string) ($it['key'] ?? ('duo-' . ($idx + 1)))),
                        'title_vi' => $rawTitle !== '' ? $rawTitle : $defItem['title_vi'],
                        'title_en' => trim((string) ($it['title_en'] ?? $defItem['title_en'])) ?: $defItem['title_en'],
                        'url'      => self::normalizeUrl($it['url'] ?? '', $defItem['url']),
                        'image'    => self::normalizeImg($it['image'] ?? '', $defItem['image']),
                        'active'   => array_key_exists('active', $it) ? (bool) $it['active'] : true,
                    ];
                }
                if (!empty($items)) {
                    $out['duo_banners']['items'] = $items;
                }
            }
        }

        if (!empty($saved['online_spotlight']) && is_array($saved['online_spotlight'])) {
            $os = $saved['online_spotlight'];
            $out['online_spotlight']['active'] = array_key_exists('active', $os) ? (bool) $os['active'] : true;
            $firstUrl = trim((string) ($os['items'][0]['url'] ?? ''));
            $firstImg = trim((string) ($os['items'][0]['image'] ?? ''));
            $isLegacyCategorySpot = ($firstUrl === '/laptop-van-phong' || $firstUrl === '/laptop-moi' || strpos($firstImg, 'spot-1.webp') !== false);
            if ($isLegacyCategorySpot) {
                $out['online_spotlight']['heading_vi'] = $def['online_spotlight']['heading_vi'];
                $out['online_spotlight']['heading_en'] = $def['online_spotlight']['heading_en'];
                $out['online_spotlight']['items'] = $def['online_spotlight']['items'];
            } else {
                $out['online_spotlight']['heading_vi'] = trim((string) ($os['heading_vi'] ?? $def['online_spotlight']['heading_vi'])) ?: $def['online_spotlight']['heading_vi'];
                $out['online_spotlight']['heading_en'] = trim((string) ($os['heading_en'] ?? $def['online_spotlight']['heading_en'])) ?: $def['online_spotlight']['heading_en'];
                if (!empty($os['items']) && is_array($os['items'])) {
                    $defByKey = [];
                    foreach ($def['online_spotlight']['items'] as $dIt) {
                        $defByKey[$dIt['key']] = $dIt;
                    }
                    $sItems = [];
                    $hasXmasSpot = false;
                    foreach ($os['items'] as $idx => $it) {
                        if (!is_array($it)) {
                            continue;
                        }
                        $itKey   = trim((string) ($it['key'] ?? ''));
                        $itTitle = trim((string) ($it['title_vi'] ?? ''));
                        $itUrl   = trim((string) ($it['url'] ?? ''));
                        $itImg   = trim((string) ($it['image'] ?? ''));
                        // Loại bỏ triệt để chương trình Back To School đã qua hạn
                        if (
                            $itKey === 'spot-sale-7'
                            || stripos($itTitle, 'back to school') !== false
                            || stripos($itUrl, 'back-to-school') !== false
                            || stripos($itImg, 'spot-sale-7') !== false
                        ) {
                            continue;
                        }
                        if ($itKey === 'spot-sale-xmas' || stripos($itUrl, 'sale-giang-sinh') !== false || stripos($itImg, 'spot-sale-xmas') !== false) {
                            $hasXmasSpot = true;
                        }
                        $defItem = ($itKey !== '' && isset($defByKey[$itKey]))
                            ? $defByKey[$itKey]
                            : ($def['online_spotlight']['items'][$idx] ?? $def['online_spotlight']['items'][0]);
                        $sItems[] = [
                            'key'      => $itKey !== '' ? $itKey : ('spot-sale-' . ($idx + 1)),
                            'title_vi' => $itTitle !== '' ? $itTitle : $defItem['title_vi'],
                            'title_en' => trim((string) ($it['title_en'] ?? $defItem['title_en'])) ?: $defItem['title_en'],
                            'url'      => self::normalizeUrl($itUrl, $defItem['url']),
                            'image'    => self::normalizeImg($itImg, $defItem['image']),
                        ];
                    }
                    if (!$hasXmasSpot) {
                        array_unshift($sItems, $def['online_spotlight']['items'][0]);
                    }
                    if (!empty($sItems)) {
                        $out['online_spotlight']['items'] = $sItems;
                    }
                }
            }
        }

        if (!empty($saved['campaign_strip']) && is_array($saved['campaign_strip'])) {
            $cs = $saved['campaign_strip'];
            $defCs = $def['campaign_strip'];
            $rawHeading = trim((string) ($cs['heading_vi'] ?? ''));
            $isOldHeading = (strpos($rawHeading, 'Giảm Thêm Tới 1.300.000') !== false
                || strpos($rawHeading, 'Tuần Lễ Laptop Nhập Khẩu') !== false);
            $out['campaign_strip'] = [
                'active'       => array_key_exists('active', $cs) ? (bool) $cs['active'] : true,
                'theme'        => $isOldHeading ? $defCs['theme'] : (trim((string) ($cs['theme'] ?? $defCs['theme'])) ?: $defCs['theme']),
                'eyebrow_vi'   => (!$isOldHeading && !empty($cs['eyebrow_vi'])) ? trim((string) $cs['eyebrow_vi']) : $defCs['eyebrow_vi'],
                'eyebrow_en'   => (!$isOldHeading && !empty($cs['eyebrow_en'])) ? trim((string) $cs['eyebrow_en']) : $defCs['eyebrow_en'],
                'heading_vi'   => ($rawHeading !== '' && !$isOldHeading) ? $rawHeading : $defCs['heading_vi'],
                'heading_en'   => (!empty($cs['heading_en']) && !$isOldHeading) ? trim((string) $cs['heading_en']) : $defCs['heading_en'],
                'poster_image' => $isOldHeading ? $defCs['poster_image'] : self::normalizeImg($cs['poster_image'] ?? '', $defCs['poster_image']),
                'poster_url'   => self::normalizeUrl($isOldHeading ? '' : ($cs['poster_url'] ?? ''), $defCs['poster_url']),
                'more_url'     => self::normalizeUrl($isOldHeading ? '' : ($cs['more_url'] ?? ''), $defCs['more_url']),
                'group1_ids'   => (!$isOldHeading && !empty($cs['group1_ids'])) ? self::cleanIntIds($cs['group1_ids']) : $defCs['group1_ids'],
                'group2_ids'   => (!$isOldHeading && !empty($cs['group2_ids'])) ? self::cleanIntIds($cs['group2_ids']) : $defCs['group2_ids'],
                'product_ids'  => (!$isOldHeading && !empty($cs['product_ids'])) ? self::cleanIntIds($cs['product_ids']) : $defCs['product_ids'],
            ];
            if (($out['campaign_strip']['theme'] ?? '') === 'christmas-2026') {
                if ($out['campaign_strip']['poster_url'] === '/khuyen-mai') {
                    $out['campaign_strip']['poster_url'] = '/khuyen-mai#fs-xmas-deals';
                }
                if ($out['campaign_strip']['more_url'] === '/khuyen-mai') {
                    $out['campaign_strip']['more_url'] = '/khuyen-mai#fs-xmas-deals';
                }
            }
        }

        return $out;
    }

    /**
     * Thu thập toàn bộ Product IDs Admin đã pick trên trang Deal Hot (để prefetch 1 query duy nhất).
     */
    public static function collectAllPickedIds(array $config)
    {
        $ids = [];
        foreach (($config['deal_stage']['tabs'] ?? []) as $t) {
            foreach (($t['product_ids'] ?? []) as $pid) {
                $ids[$pid] = true;
            }
        }
        foreach (($config['campaign_strip']['product_ids'] ?? []) as $pid) {
            $ids[$pid] = true;
        }
        foreach (($config['campaign_strip']['group1_ids'] ?? []) as $pid) {
            $ids[$pid] = true;
        }
        foreach (($config['campaign_strip']['group2_ids'] ?? []) as $pid) {
            $ids[$pid] = true;
        }
        return array_keys($ids);
    }

    public static function saveConfig(array $config)
    {
        $payload = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        Setting::updateOrCreate(
            ['key' => self::SETTING_KEY],
            [
                'value'    => $payload,
                'value_en' => null,
            ]
        );
        self::clearHomeCache();
    }

    public static function resetToDefaults()
    {
        Setting::where('key', self::SETTING_KEY)->delete();
        self::clearHomeCache();
    }

    public static function clearHomeCache()
    {
        foreach (['vi', 'en'] as $loc) {
            Cache::forget('home_page_sections_v6_' . $loc);
            Cache::forget('home_page_sections_v7_' . $loc);
            Cache::forget('home_page_sections_v8_' . $loc);
        }
    }

    public static function cleanIntIds($input)
    {
        if (is_string($input)) {
            $input = preg_split('/[\s,;]+/', $input);
        }
        if (!is_array($input)) {
            return [];
        }
        $seen = [];
        $out = [];
        foreach ($input as $v) {
            $id = (int) $v;
            if ($id > 0 && !isset($seen[$id])) {
                $seen[$id] = true;
                $out[] = $id;
            }
        }
        return $out;
    }

    public static function normalizeUrl($url, $fallback = '/')
    {
        $u = trim((string) $url);
        if ($u === '') {
            return $fallback;
        }
        if (preg_match('#^https?://(?:www\.)?(?:laptopre\.vn|winshop\.vn)(/.*)?$#i', $u, $m)) {
            return !empty($m[1]) ? $m[1] : '/';
        }
        if (preg_match('#^https?://#i', $u)) {
            return $u;
        }
        return '/' . ltrim($u, '/');
    }

    public static function normalizeImg($img, $fallback = '')
    {
        $i = trim((string) $img);
        if ($i === '') {
            return $fallback;
        }
        static $legacyMap = [
            '/templates/laptopre/assets/images/banners/deal-stage-header.svg' => '/templates/laptopre/assets/images/banners/deal-stage-header.jpg',
            '/templates/laptopre/assets/images/banners/duo-1.svg'             => '/templates/laptopre/assets/images/banners/duo-1.jpg',
            '/templates/laptopre/assets/images/banners/duo-2.svg'             => '/templates/laptopre/assets/images/banners/duo-2.jpg',
            '/templates/laptopre/assets/images/banners/duo-3.svg'             => '/templates/laptopre/assets/images/banners/duo-3.jpg',
            '/templates/laptopre/assets/images/banners/duo-4.svg'             => '/templates/laptopre/assets/images/banners/duo-4.jpg',
            '/templates/laptopre/assets/images/banners/spot-1.svg'            => '/templates/laptopre/assets/images/banners/spot-1.webp',
            '/templates/laptopre/assets/images/banners/spot-2.svg'            => '/templates/laptopre/assets/images/banners/spot-2.webp',
            '/templates/laptopre/assets/images/banners/spot-3.svg'            => '/templates/laptopre/assets/images/banners/spot-3.webp',
            '/templates/laptopre/assets/images/banners/spot-4.svg'            => '/templates/laptopre/assets/images/banners/spot-4.webp',
            '/templates/laptopre/assets/images/banners/spot-5.svg'            => '/templates/laptopre/assets/images/banners/spot-5.webp',
            '/templates/laptopre/assets/images/banners/spot-6.svg'            => '/templates/laptopre/assets/images/banners/spot-6.webp',
            '/templates/laptopre/assets/images/banners/spot-7.svg'            => '/templates/laptopre/assets/images/banners/spot-7.webp',
            '/templates/laptopre/assets/images/banners/spot-8.svg'            => '/templates/laptopre/assets/images/banners/spot-8.webp',
            '/templates/laptopre/assets/images/banners/poster-laptop-week.svg'=> '/templates/laptopre/assets/images/banners/poster-laptop-week.jpg',
        ];
        if (array_key_exists($i, $legacyMap)) {
            return $legacyMap[$i];
        }
        if (preg_match('#^https?://#i', $i) || strpos($i, '//') === 0) {
            return (strpos($i, '//') === 0) ? ('https:' . $i) : $i;
        }
        return '/' . ltrim($i, '/');
    }
}
