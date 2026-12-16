<?php

namespace App\Support;

use App\Model\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Master Personalized Recommendation Engine v3 cho khối "Gợi ý cho bạn" trên Trang chủ.
 *
 * Quy tắc nghiệp vụ cốt lõi:
 *  1. Lưới 6 cột chuẩn Desktop -> mặc định 18 sản phẩm (3 hàng x 6 cột Desktop, 6x3 Tablet, 9x2 Mobile).
 *     Nút "Xem tất cả >" và "Xem thêm sản phẩm" LUÔN LUÔN trỏ về /laptop-moi (không nút "Xem mặc định").
 *  2. Đa dạng kịch bản hành vi thực tế:
 *     - Khách hay xem trang Sale / Flash Sale (/khuyen-mai, deal giảm sâu): pha thêm nhóm Laptop Mới đang Sale đậm.
 *     - Khách xem lướt nhiều chủ đề (mỗi trang/chủ đề ~1-2 lần): lấy đều mỗi chủ đề vài mẫu (2-4 mẫu/chủ đề).
 *     - Khách ưu tiên mạnh 1 chủ đề (>= 3 lượt xem):
 *         + Tối đa 70% thuộc chủ đề ưu tiên đó, 30% còn lại thuộc trục bổ trợ / ngược lại:
 *           * Ví dụ ưu tiên Giá ~20 triệu -> 70% máy tầm giá ~20 triệu đa hãng + 30% máy thuộc hãng khách đã xem nhưng cấu hình/tầm giá nhỉnh hơn một chút (+0.5tr .. +8.5tr).
 *           * Ngược lại ưu tiên 1 Hãng (VD: Dell) -> 70% máy hãng đó (cả tầm giá đang xem & bản nâng cấp) + 30% máy hãng đối thủ ngang tầm giá & ngang cấu hình (ưu tiên rẻ hơn).
 *           * Ưu tiên Nhu cầu (Business/Gaming) hoặc Sale -> 70% đúng chủ đề + 30% mẫu bổ trợ đa năng cùng hãng/tầm giá.
 *     - Khách có xem thêm ngành hàng khác (Sạc/Phụ kiện/Linh kiện, PC - Máy bàn, Màn hình):
 *         + Bổ sung tỷ trọng nhỏ (tối đa 2-4 vị trí / 18 vị trí, luôn ưu tiên Laptop Mới chiếm đa số áp đảo >= 14/18).
 *         + Riêng PC & Màn hình ưu tiên khớp NGANG TẦM GIÁ và NGANG CẤU HÌNH với phân khúc khách đang xem.
 */
class HomeRecommendationEngine
{
    const PRICE_CEILING_DELTA = 2000000; // Trần chênh nhẹ +2.000.000₫ cho nhóm đúng tầm giá
    const DEFAULT_LIMIT       = 18;      // 3 hàng x 6 cột chuẩn Desktop

    /**
     * Map slug khoảng giá chuẩn -> [min, max, label_vi, label_en].
     */
    public static function priceRangeMap()
    {
        return [
            'duoi-5-trieu'   => [0, 5000000, 'Dưới 5 triệu', 'Under 5M'],
            'tu-5-7-trieu'   => [5000000, 7000000, '5 – 7 triệu', '5M – 7M'],
            'tu-5-10-trieu'  => [5000000, 10000000, '5 – 10 triệu', '5M – 10M'],
            'tu-7-10-trieu'  => [7000000, 10000000, '7 – 10 triệu', '7M – 10M'],
            'duoi-10-trieu'  => [0, 10000000, 'Dưới 10 triệu', 'Under 10M'],
            'tu-10-15-trieu' => [10000000, 15000000, '10 – 15 triệu', '10M – 15M'],
            'duoi-15-trieu'  => [0, 15000000, 'Dưới 15 triệu', 'Under 15M'],
            'tu-15-20-trieu' => [15000000, 20000000, '15 – 20 triệu', '15M – 20M'],
            'tu-20-25-trieu' => [20000000, 25000000, '20 – 25 triệu', '20M – 25M'],
            'tu-25-30-trieu' => [25000000, 30000000, '25 – 30 triệu', '25M – 30M'],
            'tren-20-trieu'  => [20000000, 150000000, 'Trên 20 triệu', 'Over 20M'],
            'tren-30-trieu'  => [30000000, 200000000, 'Trên 30 triệu', 'Over 30M'],
        ];
    }

    /**
     * Suy ra price_slug từ mức giá số (VNĐ).
     */
    public static function inferPriceSlug($price)
    {
        $p = (int) $price;
        if ($p <= 0) return '';
        if ($p < 10000000) return 'duoi-10-trieu';
        if ($p < 15000000) return 'tu-10-15-trieu';
        if ($p <= 20500000) return 'tu-15-20-trieu';
        if ($p <= 25500000) return 'tu-20-25-trieu';
        if ($p <= 30500000) return 'tu-25-30-trieu';
        return 'tren-30-trieu';
    }

    /**
     * Map nhóm nhu cầu chuẩn.
     */
    public static function needGroupConfig()
    {
        return [
            'business' => [
                'label_vi' => 'Doanh nhân / Business',
                'label_en' => 'Business Laptops',
                'params'   => ['doanh-nghiep'],
                'keywords' => ['thinkpad', 'latitude', 'elitebook', 'expertbook', 'probook', 'thinkbook', 'vostro', 'xps'],
            ],
            'gaming' => [
                'label_vi' => 'Laptop Gaming',
                'label_en' => 'Gaming Laptops',
                'params'   => ['laptop-gaming', 'choi-game'],
                'keywords' => ['rog', 'tuf', 'loq', 'legion', 'victus', 'omen', 'nitro', 'predator', 'cyborg', 'katana', 'gaming', 'rtx'],
            ],
            'student' => [
                'label_vi' => 'Học tập & Văn phòng',
                'label_en' => 'Student & Office',
                'params'   => ['sinh-vien', 'van-phong-hoc-tap', 'van-phong'],
                'keywords' => ['vivobook', 'ideapad', 'inspiron', 'aspire', 'modern', 'pavilion'],
            ],
            'creator' => [
                'label_vi' => 'Đồ họa · Workstation',
                'label_en' => 'Creator & Workstation',
                'params'   => ['do-hoa-ky-thuat', 'thiet-ke-do-hoa', 'workstation'],
                'keywords' => ['precision', 'zbook', 'thinkpad p', 'aero', 'proart', 'quadro', 'rtx a', 'oled'],
            ],
            'developer' => [
                'label_vi' => 'Lập trình · IT',
                'label_en' => 'Programming & Dev',
                'params'   => ['lap-trinh', 'may-ao', 'do-hoa-ky-thuat'],
                'keywords' => ['thinkpad', 'latitude', 'macbook', 'elitebook', 'ultra', 'ryzen'],
            ],
            'ai' => [
                'label_vi' => 'Laptop AI Mới',
                'label_en' => 'AI Laptops',
                'params'   => ['laptop-ai'],
                'keywords' => ['ultra', 'ryzen ai', 'copilot', 'omnibook'],
            ],
        ];
    }

    public static function detectCpuTier($text)
    {
        $t = strtolower((string) $text);
        if ($t === '') return '';
        if (preg_match('/\b(m1|m2|m3|m4)\b/i', $t)) return 'apple_m';
        if (preg_match('/(ultra\s*9|core\s*9|i9|ryzen\s*(ai\s*)?9|\br9\b)/i', $t)) return 'tier_9';
        if (preg_match('/(ultra\s*7|core\s*7|i7|ryzen\s*(ai\s*)?7|\br7\b)/i', $t)) return 'tier_7';
        if (preg_match('/(ultra\s*5|core\s*5|i5|ryzen\s*(ai\s*)?5|\br5\b)/i', $t)) return 'tier_5';
        if (preg_match('/(core\s*3|i3|ryzen\s*3|\br3\b)/i', $t)) return 'tier_3';
        return '';
    }

    public static function detectRamGb($text)
    {
        if (preg_match('/(?:ram\s*)?(8|12|16|24|32|64)\s*gb(?:\s*ddr|\s*lpddr)?/i', (string) $text, $m)) {
            return (int) $m[1];
        }
        return 0;
    }

    public static function detectSsdGb($text)
    {
        $t = strtolower((string) $text);
        if (preg_match('/(2\s*tb|2048\s*gb)/i', $t)) return 2048;
        if (preg_match('/(1\s*tb|1000\s*gb|1024\s*gb)/i', $t)) return 1024;
        if (preg_match('/512\s*gb/i', $t)) return 512;
        if (preg_match('/256\s*gb/i', $t)) return 256;
        return 0;
    }

    public static function detectDiscreteGpu($text)
    {
        return preg_match('/\b(rtx|gtx|quadro|rx\s*[567]\d{3}|geforce)\b/i', (string) $text) ? 1 : 0;
    }

    public static function canonicalNeedKey($slug)
    {
        $s = strtolower(trim((string) $slug));
        if ($s === '') return '';
        if (in_array($s, ['business', 'laptop-business', 'doanh-nghiep', 'doanh-nhan'], true)) return 'business';
        if (in_array($s, ['gaming', 'laptop-gaming', 'choi-game', 'laptop-choi-game'], true)) return 'gaming';
        if (in_array($s, ['student', 'sinh-vien', 'hoc-sinh', 'van-phong-hoc-tap', 'van-phong'], true)) return 'student';
        if (in_array($s, ['creator', 'workstation', 'laptop-workstation', 'do-hoa-ky-thuat', 'thiet-ke-do-hoa', 'do-hoa-thiet-ke', 'bien-tap-video'], true)) return 'creator';
        if (in_array($s, ['developer', 'lap-trinh', 'lap-trinh-vien', 'ky-thuat', 'may-ao'], true)) return 'developer';
        if (in_array($s, ['ai', 'laptop-ai'], true)) return 'ai';
        return '';
    }

    /**
     * Parse chuỗi đếm dạng "dell:4,asus:1" thành mảng ['dell' => 4, 'asus' => 1] đã sort giảm dần.
     */
    protected static function parseCountMap($raw, $keySanitizer = null, $maxItems = 5)
    {
        $out = [];
        if (is_array($raw)) {
            foreach ($raw as $k => $v) {
                if (is_int($k) && is_string($v) && strpos($v, ':') !== false) {
                    $parts = explode(':', $v, 2);
                    $k = $parts[0];
                    $v = (int) $parts[1];
                }
                $cleanK = $keySanitizer ? call_user_func($keySanitizer, (string) $k) : preg_replace('/[^a-z0-9\-]/', '', strtolower(trim((string) $k)));
                $cnt = max(1, (int) $v);
                if ($cleanK !== '') {
                    $out[$cleanK] = ($out[$cleanK] ?? 0) + $cnt;
                }
            }
        } elseif (is_string($raw) && trim($raw) !== '') {
            foreach (explode(',', $raw) as $pair) {
                $pair = trim($pair);
                if ($pair === '') continue;
                $parts = explode(':', $pair, 2);
                $k = $parts[0];
                $cnt = isset($parts[1]) ? max(1, (int) $parts[1]) : 1;
                $cleanK = $keySanitizer ? call_user_func($keySanitizer, $k) : preg_replace('/[^a-z0-9\-]/', '', strtolower(trim($k)));
                if ($cleanK !== '') {
                    $out[$cleanK] = ($out[$cleanK] ?? 0) + $cnt;
                }
            }
        }
        arsort($out);
        return array_slice($out, 0, $maxItems, true);
    }

    /**
     * Chuẩn hóa tín hiệu hành vi đa chủ đề từ request thành context chuẩn.
     */
    public static function normalizeContext(array $raw = [])
    {
        $brandCounts = self::parseCountMap($raw['brand_counts'] ?? [], null, 5);
        $brands = [];
        foreach ((array) ($raw['brands'] ?? []) as $b) {
            $slug = preg_replace('/[^a-z0-9\-]/', '', strtolower(trim((string) $b)));
            if ($slug !== '' && !in_array($slug, $brands, true)) {
                $brands[] = $slug;
                if (!isset($brandCounts[$slug])) {
                    $brandCounts[$slug] = 1;
                }
            }
        }
        foreach (array_keys($brandCounts) as $bk) {
            if (!in_array($bk, $brands, true)) {
                $brands[] = $bk;
            }
        }
        $brands = array_slice($brands, 0, 4);

        $needCounts = self::parseCountMap($raw['need_counts'] ?? [], [self::class, 'canonicalNeedKey'], 4);
        $needs = [];
        foreach ((array) ($raw['needs'] ?? []) as $n) {
            $k = self::canonicalNeedKey((string) $n);
            if ($k !== '' && !in_array($k, $needs, true)) {
                $needs[] = $k;
                if (!isset($needCounts[$k])) {
                    $needCounts[$k] = 1;
                }
            }
        }
        foreach (array_keys($needCounts) as $nk) {
            if (!in_array($nk, $needs, true)) {
                $needs[] = $nk;
            }
        }
        $needs = array_slice($needs, 0, 3);

        $priceMap = self::priceRangeMap();
        $priceCounts = self::parseCountMap($raw['price_counts'] ?? [], function ($s) use ($priceMap) {
            $k = preg_replace('/[^a-z0-9\-]/', '', strtolower(trim((string) $s)));
            return isset($priceMap[$k]) ? $k : '';
        }, 4);

        $priceSlug = strtolower(trim((string) ($raw['price_slug'] ?? '')));
        if (!isset($priceMap[$priceSlug])) {
            $priceSlug = !empty($priceCounts) ? (string) key($priceCounts) : '';
        } elseif (!isset($priceCounts[$priceSlug])) {
            $priceCounts[$priceSlug] = 1;
        }

        $priceMin    = (int) ($raw['price_min'] ?? 0);
        $priceMax    = (int) ($raw['price_max'] ?? 0);
        $targetPrice = (int) ($raw['target_price'] ?? 0);

        if ($priceSlug !== '' && isset($priceMap[$priceSlug])) {
            $priceMin = $priceMap[$priceSlug][0];
            $priceMax = $priceMap[$priceSlug][1];
            if ($targetPrice <= 0) {
                $targetPrice = ($priceMax >= 100000000)
                    ? max(25000000, $priceMin + 5000000)
                    : (int) round(($priceMin + $priceMax) / 2);
            }
        } elseif ($targetPrice > 0) {
            $priceMin = max(0, $targetPrice - 4000000);
            $priceMax = $targetPrice + self::PRICE_CEILING_DELTA;
            $inferred = self::inferPriceSlug($targetPrice);
            if ($inferred !== '' && empty($priceCounts)) {
                $priceCounts[$inferred] = 1;
                $priceSlug = $inferred;
            }
        }

        $saleViews = max(0, min(50, (int) ($raw['sale_views'] ?? 0)));

        // Tín hiệu các ngành hàng phụ (PC, Màn hình, Sạc / Phụ kiện / Linh kiện)
        $otherCats = self::parseCountMap($raw['other_cats'] ?? [], function ($s) {
            $k = strtolower(trim((string) $s));
            if (in_array($k, ['pc', 'may-ban'], true)) return 'pc';
            if (in_array($k, ['monitor', 'man-hinh', 'man-hinh-may-tinh'], true)) return 'monitor';
            if (in_array($k, ['acc', 'sac', 'phu-kien', 'linh-kien', 'linh-kien-laptop', 'linh-kien-pc'], true)) return 'acc';
            return '';
        }, 3);

        $pcPrice  = max(0, (int) ($raw['pc_price'] ?? 0));
        $monPrice = max(0, (int) ($raw['mon_price'] ?? 0));
        $accKw    = preg_replace('/[^a-z0-9\-]/', '', strtolower(trim((string) ($raw['acc_kw'] ?? ''))));
        if (!in_array($accKw, ['sac', 'chuot', 'ban-phim', 'tai-nghe', 'balo', 'ram', 'ssd', 'may-in'], true)) {
            $accKw = '';
        }

        $cpuTier = strtolower(trim((string) ($raw['cpu_tier'] ?? '')));
        if (!in_array($cpuTier, ['tier_3', 'tier_5', 'tier_7', 'tier_9', 'apple_m'], true)) {
            $cpuTier = '';
        }
        $ramGb = (int) ($raw['ram_gb'] ?? 0);
        if (!in_array($ramGb, [8, 12, 16, 24, 32, 64], true)) {
            $ramGb = 0;
        }
        $ssdGb = (int) ($raw['ssd_gb'] ?? 0);
        if (!in_array($ssdGb, [256, 512, 1024, 2048], true)) {
            $ssdGb = 0;
        }
        $hasDgpu = isset($raw['has_dgpu']) && $raw['has_dgpu'] !== '' ? (int) ((int) $raw['has_dgpu'] > 0) : -1;

        $viewedIds = [];
        foreach ((array) ($raw['viewed_ids'] ?? []) as $vid) {
            $id = (int) $vid;
            if ($id > 0 && !in_array($id, $viewedIds, true)) {
                $viewedIds[] = $id;
            }
        }
        $viewedIds = array_slice($viewedIds, 0, 18);

        $isPersonalized = !empty($brands)
            || !empty($needs)
            || $priceMax > 0
            || $saleViews > 0
            || !empty($otherCats)
            || $cpuTier !== ''
            || $ramGb > 0
            || !empty($viewedIds);

        return [
            'brands'          => $brands,
            'brand_counts'    => $brandCounts,
            'needs'           => $needs,
            'need_counts'     => $needCounts,
            'price_slug'      => $priceSlug,
            'price_counts'    => $priceCounts,
            'price_min'       => max(0, $priceMin),
            'price_max'       => max(0, $priceMax),
            'target_price'    => max(0, $targetPrice),
            'sale_views'      => $saleViews,
            'other_cats'      => $otherCats,
            'pc_price'        => $pcPrice,
            'mon_price'       => $monPrice,
            'acc_kw'          => $accKw,
            'cpu_tier'        => $cpuTier,
            'ram_gb'          => $ramGb,
            'ssd_gb'          => $ssdGb,
            'has_dgpu'        => $hasDgpu,
            'viewed_ids'      => $viewedIds,
            'is_personalized' => $isPersonalized,
        ];
    }

    /**
     * Xác định chiến lược phân bổ chủ đề:
     *  - 'dominant_price' / 'dominant_brand' / 'dominant_need' / 'dominant_sale': khi 1 chủ đề có >= 3 lượt xem & vượt trội -> 70% / 30%
     *  - 'multi_explore': khi khách xem lướt mỗi chủ đề 1-2 lần -> lấy đều mỗi loại vài mẫu
     *  - 'balanced': mặc định khi chỉ có 1 tín hiệu nhẹ
     */
    protected static function detectTopicStrategy(array $ctx)
    {
        $candidates = [];
        if (!empty($ctx['price_counts'])) {
            $topP = (string) key($ctx['price_counts']);
            $candidates[] = ['axis' => 'price', 'key' => $topP, 'count' => (int) current($ctx['price_counts'])];
        }
        if (!empty($ctx['brand_counts'])) {
            $topB = (string) key($ctx['brand_counts']);
            $candidates[] = ['axis' => 'brand', 'key' => $topB, 'count' => (int) current($ctx['brand_counts'])];
        }
        if (!empty($ctx['need_counts'])) {
            $topN = (string) key($ctx['need_counts']);
            $candidates[] = ['axis' => 'need', 'key' => $topN, 'count' => (int) current($ctx['need_counts'])];
        }
        if ($ctx['sale_views'] > 0) {
            $candidates[] = ['axis' => 'sale', 'key' => 'sale', 'count' => (int) $ctx['sale_views']];
        }

        if (empty($candidates)) {
            return ['mode' => 'cold_start', 'axis' => '', 'key' => '', 'count' => 0];
        }

        usort($candidates, function ($a, $b) {
            if ($b['count'] !== $a['count']) {
                return $b['count'] - $a['count'];
            }
            // Nếu ngang điểm ưu tiên trục Giá -> Hãng -> Nhu cầu -> Sale
            $prio = ['price' => 4, 'brand' => 3, 'need' => 2, 'sale' => 1];
            return ($prio[$b['axis']] ?? 0) - ($prio[$a['axis']] ?? 0);
        });

        $top = $candidates[0];
        $distinctTopics = count($ctx['brand_counts']) + count($ctx['price_counts']) + count($ctx['need_counts']) + ($ctx['sale_views'] > 0 ? 1 : 0);

        // Khách ưu tiên thật nhiều về 1 chủ đề (>= 3 lượt xem) -> Kích hoạt luật 70% / 30%
        if ($top['count'] >= 3) {
            return [
                'mode'  => 'dominant_' . $top['axis'],
                'axis'  => $top['axis'],
                'key'   => $top['key'],
                'count' => $top['count'],
            ];
        }

        // Khách xem mỗi trang ~1-2 lần trên nhiều chủ đề -> Lấy đều mỗi loại vài mẫu
        if ($distinctTopics >= 2 && $top['count'] <= 2) {
            return [
                'mode'  => 'multi_explore',
                'axis'  => $top['axis'],
                'key'   => $top['key'],
                'count' => $top['count'],
            ];
        }

        return [
            'mode'  => 'balanced_' . $top['axis'],
            'axis'  => $top['axis'],
            'key'   => $top['key'],
            'count' => $top['count'],
        ];
    }

    /**
     * Resolve danh sách Product IDs cho khối "Gợi ý cho bạn".
     */
    public static function resolveProductIds(array $rawContext = [], $limit = self::DEFAULT_LIMIT, $locale = 'vi')
    {
        $ctx = self::normalizeContext($rawContext);
        $limit = max(6, min(24, (int) $limit));
        if ($limit % 6 !== 0) {
            $limit = $limit >= 15 ? 18 : 12;
        }

        if (!$ctx['is_personalized']) {
            $cacheKey = 'home_master_rec_cold_v3_' . $limit . '_' . $locale;
            return Cache::remember($cacheKey, 600, function () use ($ctx, $limit, $locale) {
                return self::executeMasterQuery($ctx, $limit, $locale);
            });
        }

        return self::executeMasterQuery($ctx, $limit, $locale);
    }

    /**
     * Truy vấn phụ lấy tối đa 2-4 sản phẩm ngành hàng khác (PC, Màn hình, Sạc/Phụ kiện)
     * khi khách có lịch sử xem các ngành hàng đó.
     *  - PC & Màn hình: khớp NGANG TẦM GIÁ & NGANG CẤU HÌNH.
     *  - Sạc / Phụ kiện: khớp đúng nhóm từ khóa (sạc/adapter + hãng laptop đang xem, chuột, phím, balo, RAM/SSD...).
     */
    protected static function fetchSecondaryCategoryIds(array $ctx, $maxSecondarySlots = 4)
    {
        if (empty($ctx['other_cats']) || $maxSecondarySlots <= 0) {
            return [];
        }

        $catKeys = array_keys($ctx['other_cats']);
        $catCount = count($catKeys);
        $quotas = [];
        if ($catCount === 1) {
            $c0 = $catKeys[0];
            $quotas[$c0] = ($ctx['other_cats'][$c0] >= 3) ? min(3, $maxSecondarySlots) : min(2, $maxSecondarySlots);
        } elseif ($catCount === 2) {
            $quotas[$catKeys[0]] = 2;
            $quotas[$catKeys[1]] = min(2, max(1, $maxSecondarySlots - 2));
        } else {
            $quotas[$catKeys[0]] = 2;
            $quotas[$catKeys[1]] = 1;
            $quotas[$catKeys[2]] = 1;
        }

        $picked = [];
        $excludeIds = $ctx['viewed_ids'];

        foreach ($quotas as $catKey => $qLimit) {
            if ($qLimit <= 0) continue;

            if ($catKey === 'pc') {
                // PC - Máy bàn: ưu tiên ngang tầm giá & ngang cấu hình (CPU tier + RAM)
                $refPrice = $ctx['pc_price'] > 0
                    ? $ctx['pc_price']
                    : ($ctx['target_price'] > 0 ? $ctx['target_price'] : 14000000);
                $pLow  = max(3500000, $refPrice - 4500000);
                $pHigh = $refPrice + 3000000;

                $binds = [$pLow, $pHigh, max(2500000, $pLow - 3000000), $pHigh + 3000000];
                $specScore = '0';
                $specConcat = "LOWER(CONCAT_WS(' ', p.name, COALESCE(p.config_public_1,''), COALESCE(p.config_public_2,''), COALESCE(p.config_public_3,'')))";

                if ($ctx['cpu_tier'] === 'tier_7' || $ctx['cpu_tier'] === 'tier_9') {
                    $specScore .= " + CASE WHEN ({$specConcat} LIKE '%i7%' OR {$specConcat} LIKE '%core 7%' OR {$specConcat} LIKE '%ryzen 7%' OR {$specConcat} LIKE '%i9%') THEN 28 ELSE 0 END";
                } elseif ($ctx['cpu_tier'] === 'tier_5') {
                    $specScore .= " + CASE WHEN ({$specConcat} LIKE '%i5%' OR {$specConcat} LIKE '%core 5%' OR {$specConcat} LIKE '%ryzen 5%') THEN 28 ELSE 0 END";
                } elseif ($ctx['cpu_tier'] === 'tier_3') {
                    $specScore .= " + CASE WHEN ({$specConcat} LIKE '%i3%' OR {$specConcat} LIKE '%core 3%' OR {$specConcat} LIKE '%ryzen 3%') THEN 24 ELSE 0 END";
                }
                if ($ctx['ram_gb'] > 0) {
                    $specScore .= " + CASE WHEN {$specConcat} LIKE ? THEN 20 ELSE 0 END";
                    $binds[] = '%' . $ctx['ram_gb'] . 'gb%';
                }

                $notInSql = '';
                if (!empty($excludeIds)) {
                    $notInSql = 'AND p.id NOT IN (' . implode(',', array_map('intval', $excludeIds)) . ')';
                }
                $binds[] = $qLimit;

                $rows = DB::select("
                    SELECT p.id
                    FROM products p
                    INNER JOIN (
                        SELECT cl.product_id,
                               MIN(COALESCE(NULLIF(cf.price_promotion, 0), cf.price)) AS eff_price,
                               MAX(COALESCE(cf.sl_inventory, 0)) AS max_qty
                        FROM colors cl
                        INNER JOIN configs cf ON cf.color_id = cl.id
                        WHERE cl.active = 1 AND cf.active = 1 AND cf.price > 0
                        GROUP BY cl.product_id
                    ) agg ON agg.product_id = p.id
                    WHERE p.active = 1
                      AND CAST(p.status AS UNSIGNED) = 1
                      AND p.type = 'may-ban'
                      AND agg.eff_price > 2500000
                      {$notInSql}
                    ORDER BY (
                        CASE
                            WHEN agg.eff_price BETWEEN ? AND ? THEN 55
                            WHEN agg.eff_price BETWEEN ? AND ? THEN 25
                            ELSE -20
                        END
                        + CASE WHEN agg.max_qty > 0 THEN 25 ELSE 0 END
                        + {$specScore}
                    ) DESC, agg.max_qty DESC, agg.eff_price ASC
                    LIMIT ?
                ", $binds);

                foreach ($rows as $r) {
                    $picked[] = (int) $r->id;
                    $excludeIds[] = (int) $r->id;
                }
            } elseif ($catKey === 'monitor') {
                // Màn hình: khớp ngang tầm giá màn hình hoặc tự suy ra phân khúc tương đương từ cấu hình/giá Laptop
                $isGamingOrHighHz = in_array('gaming', $ctx['needs'], true) || $ctx['has_dgpu'] === 1;
                $isCreator        = in_array('creator', $ctx['needs'], true);

                if ($ctx['mon_price'] > 0) {
                    $mLow  = max(1200000, (int) round($ctx['mon_price'] * 0.72));
                    $mHigh = (int) round($ctx['mon_price'] * 1.28);
                } elseif ($ctx['target_price'] >= 25000000 || $isCreator) {
                    $mLow  = 4000000;
                    $mHigh = 14000000;
                } elseif ($ctx['target_price'] >= 15000000 || $isGamingOrHighHz) {
                    $mLow  = 2600000;
                    $mHigh = 7200000;
                } else {
                    $mLow  = 1700000;
                    $mHigh = 4200000;
                }

                $specConcat = "LOWER(CONCAT_WS(' ', p.name, COALESCE(p.config_public_1,''), COALESCE(p.config_public_2,''), COALESCE(p.config_public_3,'')))";
                $monSpecBoost = '0';
                if ($isGamingOrHighHz) {
                    $monSpecBoost = "CASE WHEN ({$specConcat} LIKE '%144hz%' OR {$specConcat} LIKE '%165hz%' OR {$specConcat} LIKE '%180hz%' OR {$specConcat} LIKE '%240hz%' OR {$specConcat} LIKE '%gaming%') THEN 32 ELSE 0 END";
                } elseif ($isCreator || $ctx['target_price'] >= 25000000) {
                    $monSpecBoost = "CASE WHEN ({$specConcat} LIKE '%2k%' OR {$specConcat} LIKE '%4k%' OR {$specConcat} LIKE '%qhd%' OR {$specConcat} LIKE '%27%' OR {$specConcat} LIKE '%ips%') THEN 30 ELSE 0 END";
                } else {
                    $monSpecBoost = "CASE WHEN ({$specConcat} LIKE '%100hz%' OR {$specConcat} LIKE '%24%' OR {$specConcat} LIKE '%27%' OR {$specConcat} LIKE '%ips%') THEN 26 ELSE 0 END";
                }

                $notInSql = !empty($excludeIds)
                    ? ('AND p.id NOT IN (' . implode(',', array_map('intval', $excludeIds)) . ')')
                    : '';

                $rows = DB::select("
                    SELECT p.id
                    FROM products p
                    INNER JOIN (
                        SELECT cl.product_id,
                               MIN(COALESCE(NULLIF(cf.price_promotion, 0), cf.price)) AS eff_price,
                               MAX(COALESCE(cf.sl_inventory, 0)) AS max_qty
                        FROM colors cl
                        INNER JOIN configs cf ON cf.color_id = cl.id
                        WHERE cl.active = 1 AND cf.active = 1 AND cf.price > 0
                        GROUP BY cl.product_id
                    ) agg ON agg.product_id = p.id
                    WHERE p.active = 1
                      AND CAST(p.status AS UNSIGNED) = 1
                      AND p.type = 'man-hinh-may-tinh'
                      AND agg.eff_price > 1000000
                      {$notInSql}
                    ORDER BY (
                        CASE
                            WHEN agg.eff_price BETWEEN ? AND ? THEN 55
                            WHEN agg.eff_price BETWEEN ? AND ? THEN 24
                            ELSE -15
                        END
                        + CASE WHEN agg.max_qty > 0 THEN 25 ELSE 0 END
                        + {$monSpecBoost}
                    ) DESC, agg.max_qty DESC, agg.eff_price ASC
                    LIMIT ?
                ", [$mLow, $mHigh, max(1000000, $mLow - 1200000), $mHigh + 2000000, $qLimit]);

                foreach ($rows as $r) {
                    $picked[] = (int) $r->id;
                    $excludeIds[] = (int) $r->id;
                }
            } elseif ($catKey === 'acc') {
                // Sạc / Phụ kiện / Linh kiện: ưu tiên đúng nhóm khách vừa xem (VD: sạc/xạc laptop đúng hãng đang xem)
                $binds = [];
                $kwBoost = '0';
                $kwMap = [
                    'sac'      => ['%sạc%', '%sac %', '%adapter%', '%type-c%'],
                    'chuot'    => ['%chuột%', '%mouse%'],
                    'ban-phim' => ['%bàn phím%', '%keyboard%'],
                    'tai-nghe' => ['%tai nghe%', '%headset%'],
                    'balo'     => ['%balo%', '%túi chống sốc%'],
                    'ram'      => ['%ram %', '%ddr4%', '%ddr5%'],
                    'ssd'      => ['%ssd%', '%nvme%'],
                    'may-in'   => ['%máy in%'],
                ];
                if ($ctx['acc_kw'] !== '' && isset($kwMap[$ctx['acc_kw']])) {
                    $likes = [];
                    foreach ($kwMap[$ctx['acc_kw']] as $pat) {
                        $likes[] = 'LOWER(p.name) LIKE ?';
                        $binds[] = $pat;
                    }
                    $kwBoost .= ' + CASE WHEN (' . implode(' OR ', $likes) . ') THEN 75 ELSE 0 END';
                }
                if ($ctx['acc_kw'] === 'sac' && !empty($ctx['brands'])) {
                    $kwBoost .= ' + CASE WHEN LOWER(p.name) LIKE ? THEN 28 ELSE 0 END';
                    $binds[] = '%' . $ctx['brands'][0] . '%';
                }

                $typesAllowed = ($ctx['acc_kw'] === 'may-in')
                    ? "'thiet-bi-van-phong', 'phu-kien'"
                    : "'phu-kien', 'linh-kien-laptop', 'linh-kien-pc'";

                $notInSql = !empty($excludeIds)
                    ? ('AND p.id NOT IN (' . implode(',', array_map('intval', $excludeIds)) . ')')
                    : '';
                $binds[] = $qLimit;

                $rows = DB::select("
                    SELECT p.id
                    FROM products p
                    INNER JOIN (
                        SELECT cl.product_id,
                               MIN(COALESCE(NULLIF(cf.price_promotion, 0), cf.price)) AS eff_price,
                               MAX(COALESCE(cf.sl_inventory, 0)) AS max_qty,
                               MAX(CASE WHEN cf.price > 0 AND cf.price_promotion > 0 AND cf.price > cf.price_promotion
                                   THEN ROUND((cf.price - cf.price_promotion) * 100.0 / cf.price) ELSE 0 END) AS disc_pct
                        FROM colors cl
                        INNER JOIN configs cf ON cf.color_id = cl.id
                        WHERE cl.active = 1 AND cf.active = 1 AND cf.price > 0
                        GROUP BY cl.product_id
                    ) agg ON agg.product_id = p.id
                    WHERE p.active = 1
                      AND CAST(p.status AS UNSIGNED) = 1
                      AND p.type IN ({$typesAllowed})
                      AND agg.eff_price > 80000
                      {$notInSql}
                    ORDER BY (
                        CASE WHEN agg.max_qty > 0 THEN 26 ELSE 0 END
                        + LEAST(20, agg.disc_pct)
                        + ({$kwBoost})
                    ) DESC, agg.max_qty DESC, p.id DESC
                    LIMIT ?
                ", $binds);

                foreach ($rows as $r) {
                    $picked[] = (int) $r->id;
                    $excludeIds[] = (int) $r->id;
                }
            }
        }

        return array_slice(array_values(array_unique($picked)), 0, $maxSecondarySlots);
    }

    /**
     * Chạy Master SQL cho Laptop Mới (ứng viên rộng 180 máy kèm đầy đủ thuộc tính giá, hãng, sale, nhu cầu, cấu hình),
     * sau đó điều phối chính xác theo kịch bản:
     *  - Cold Start (18 Laptop Mới đa hãng/tầm giá)
     *  - Multi-Topic Light Exploration (lấy mỗi chủ đề 2-4 máy)
     *  - 70% Chủ đề ưu tiên / 30% Chủ đề bổ trợ ngược lại (Giá <-> Hãng nhỉnh hơn / Đối thủ ngang cấu hình)
     *  - Pha trộn mượt Sale items & tối đa 2-4 sản phẩm PC/Màn hình/Sạc nếu khách có xem.
     */
    protected static function executeMasterQuery(array $ctx, $limit, $locale)
    {
        $strategy = self::detectTopicStrategy($ctx);

        // 1. Lấy nhóm sản phẩm ngành hàng phụ (tối đa 4 vị trí trên 18, đảm bảo Laptop Mới luôn chiếm >= 14/18)
        $maxSecondary = $limit >= 18 ? 4 : 2;
        $secondaryIds = self::fetchSecondaryCategoryIds($ctx, $maxSecondary);
        $laptopLimit  = max(6, $limit - count($secondaryIds));

        // 2. Truy vấn Pool rộng 180 Laptop Mới (kèm thông số cấu hình, hãng, % giảm giá, nhu cầu)
        $bindings = [];
        $scoreParts = [];
        $specConcat = "LOWER(CONCAT_WS(' ', p.name, COALESCE(p.config_public_1,''), COALESCE(p.config_public_2,''), COALESCE(p.config_public_3,''), COALESCE(p.config_public_4,'')))";

        // Điểm nền chất lượng & tồn kho (không phạt gắt giá ở tầng SQL pool để còn giữ ứng viên Step-Up +30% cho kịch bản 70/30!)
        if ($ctx['target_price'] > 0 && $ctx['price_slug'] === '') {
            $p = $ctx['target_price'];
            $scoreParts[] = "CASE
                WHEN agg.eff_price BETWEEN ? AND ? THEN 42
                WHEN agg.eff_price BETWEEN ? AND ? THEN 30
                WHEN agg.eff_price BETWEEN ? AND ? THEN 20
                ELSE 0
            END";
            $bindings[] = max(0, $p - 3500000);
            $bindings[] = $p + self::PRICE_CEILING_DELTA;
            $bindings[] = $p + self::PRICE_CEILING_DELTA + 1;
            $bindings[] = $p + 8500000;
            $bindings[] = max(0, $p - 7000000);
            $bindings[] = max(0, $p - 3500001);
        } elseif ($ctx['price_max'] > 0) {
            $pMin = $ctx['price_min'];
            $pMax = $ctx['price_max'];
            $scoreParts[] = "CASE
                WHEN agg.eff_price BETWEEN ? AND ? THEN 42
                WHEN agg.eff_price BETWEEN ? AND ? THEN 28
                WHEN agg.eff_price BETWEEN ? AND ? THEN 18
                ELSE 0
            END";
            $bindings[] = $pMin;
            $bindings[] = $pMax + self::PRICE_CEILING_DELTA;
            $bindings[] = $pMax + self::PRICE_CEILING_DELTA + 1;
            $bindings[] = $pMax + 9000000;
            $bindings[] = max(0, $pMin - 3500000);
            $bindings[] = max(0, $pMin - 1);
        }

        if ($ctx['cpu_tier'] !== '') {
            $cpuPatterns = [
                'tier_3'  => ['%core 3%', '%i3-%', '%i3 %', '%ryzen 3%', '%r3-%'],
                'tier_5'  => ['%ultra 5%', '%core 5%', '%i5-%', '%i5 %', '%ryzen 5%', '%ryzen ai 5%', '%r5-%', '%r5 %'],
                'tier_7'  => ['%ultra 7%', '%core 7%', '%i7-%', '%i7 %', '%ryzen 7%', '%ryzen ai 7%', '%r7-%', '%r7 %'],
                'tier_9'  => ['%ultra 9%', '%core 9%', '%i9-%', '%i9 %', '%ryzen 9%', '%ryzen ai 9%', '%r9-%'],
                'apple_m' => ['%m1%', '%m2%', '%m3%', '%m4%'],
            ];
            $pats = $cpuPatterns[$ctx['cpu_tier']] ?? [];
            if (!empty($pats)) {
                $likes = [];
                foreach ($pats as $pat) {
                    $likes[] = "{$specConcat} LIKE ?";
                    $bindings[] = $pat;
                }
                $scoreParts[] = 'CASE WHEN (' . implode(' OR ', $likes) . ') THEN 24 ELSE 0 END';
            }
        }

        if ($ctx['ram_gb'] > 0) {
            $scoreParts[] = "CASE WHEN ({$specConcat} LIKE ? OR {$specConcat} LIKE ?) THEN 20 ELSE 0 END";
            $bindings[] = '%' . $ctx['ram_gb'] . 'gb%';
            $bindings[] = '%ram ' . $ctx['ram_gb'] . '%';
        }

        if ($ctx['ssd_gb'] > 0) {
            if ($ctx['ssd_gb'] >= 1024) {
                $scoreParts[] = "CASE WHEN ({$specConcat} LIKE '%1tb%' OR {$specConcat} LIKE '%1 tb%' OR {$specConcat} LIKE '%2tb%') THEN 10 ELSE 0 END";
            } else {
                $scoreParts[] = "CASE WHEN {$specConcat} LIKE ? THEN 10 ELSE 0 END";
                $bindings[] = '%' . $ctx['ssd_gb'] . 'gb%';
            }
        }

        if ($ctx['has_dgpu'] === 1) {
            $scoreParts[] = "CASE WHEN ({$specConcat} LIKE '%rtx%' OR {$specConcat} LIKE '%gtx%' OR {$specConcat} LIKE '%quadro%') THEN 20 ELSE -6 END";
        } elseif ($ctx['has_dgpu'] === 0) {
            $scoreParts[] = "CASE WHEN ({$specConcat} NOT LIKE '%rtx%' AND {$specConcat} NOT LIKE '%gtx%') THEN 12 ELSE -4 END";
        }

        if (!empty($ctx['brands'])) {
            $phB = implode(',', array_fill(0, count($ctx['brands']), '?'));
            $scoreParts[] = "CASE WHEN EXISTS (
                SELECT 1 FROM parameter_product ppb
                INNER JOIN parameters pmb ON pmb.id = ppb.parameter_id
                WHERE ppb.product_id = p.id AND pmb.slug_name = 'hang-san-xuat' AND LOWER(pmb.slug_value) IN ({$phB})
            ) THEN 20 ELSE 0 END";
            foreach ($ctx['brands'] as $bs) {
                $bindings[] = $bs;
            }
        }

        $scoreParts[] = 'CASE WHEN agg.max_qty > 0 THEN 26 ELSE 0 END';
        $scoreParts[] = 'CASE WHEN CAST(p.status AS UNSIGNED) = 1 THEN 20 ELSE -30 END';
        $scoreParts[] = 'LEAST(22, ROUND(agg.max_discount_pct * 0.85))';
        $scoreParts[] = 'CASE WHEN p.flash_sale = 1 THEN 10 ELSE 0 END';
        $scoreParts[] = 'LEAST(10, ROUND(COALESCE(CAST(p.point_review AS DECIMAL(4,2)), 0) * 1.5))';

        if (!empty($ctx['viewed_ids'])) {
            $phV = implode(',', array_fill(0, count($ctx['viewed_ids']), '?'));
            $scoreParts[] = "CASE WHEN p.id IN ({$phV}) THEN -40 ELSE 0 END";
            foreach ($ctx['viewed_ids'] as $vid) {
                $bindings[] = $vid;
            }
        }

        $scoreSql = implode(" +\n            ", $scoreParts);
        $poolLimit = 180;
        $bindings[] = $poolLimit;

        $sql = "
            SELECT
                p.id,
                LOWER(p.name) AS lower_name,
                p.flash_sale,
                agg.eff_price,
                agg.max_qty,
                agg.max_discount_pct,
                (
                    SELECT LOWER(pm.slug_value)
                    FROM parameter_product pp
                    INNER JOIN parameters pm ON pm.id = pp.parameter_id
                    WHERE pp.product_id = p.id
                      AND pm.slug_name = 'hang-san-xuat'
                      AND pm.slug_value <> ''
                    LIMIT 1
                ) AS brand_slug,
                (
                    SELECT GROUP_CONCAT(DISTINCT LOWER(pm2.slug_value))
                    FROM parameter_product pp2
                    INNER JOIN parameters pm2 ON pm2.id = pp2.parameter_id
                    WHERE pp2.product_id = p.id
                      AND pm2.slug_name IN ('nhu-cau', 'dong-may')
                      AND pm2.slug_value <> ''
                ) AS need_slugs,
                ({$scoreSql}) AS base_score
            FROM products p
            INNER JOIN (
                SELECT
                    cl.product_id,
                    MIN(COALESCE(NULLIF(cf.price_promotion, 0), cf.price)) AS eff_price,
                    MAX(COALESCE(cf.sl_inventory, 0)) AS max_qty,
                    MAX(
                        CASE
                            WHEN cf.price > 0 AND cf.price_promotion > 0 AND cf.price > cf.price_promotion
                                THEN ROUND((cf.price - cf.price_promotion) * 100.0 / cf.price)
                            ELSE 0
                        END
                    ) AS max_discount_pct
                FROM colors cl
                INNER JOIN configs cf ON cf.color_id = cl.id
                WHERE cl.active = 1
                  AND cf.active = 1
                  AND cf.price > 0
                GROUP BY cl.product_id
            ) AS agg ON agg.product_id = p.id
            WHERE p.active = 1
              AND p.type = 'laptop'
              AND agg.eff_price > 3000000
              AND EXISTS (
                  SELECT 1 FROM parameter_product pp_new
                  INNER JOIN parameters pm_new ON pm_new.id = pp_new.parameter_id
                  WHERE pp_new.product_id = p.id
                    AND pm_new.slug_name = 'laptop'
                    AND LOWER(pm_new.slug_value) IN ('laptop-moi', 'laptop-moi-chinh-hang', 'laptop-moi-nhap-khau')
              )
              AND NOT EXISTS (
                  SELECT 1 FROM parameter_product pp_old
                  INNER JOIN parameters pm_old ON pm_old.id = pp_old.parameter_id
                  WHERE pp_old.product_id = p.id
                    AND pm_old.slug_name = 'laptop'
                    AND LOWER(pm_old.slug_value) = 'laptop-cu-re-hon-toi-70'
              )
              AND LOWER(p.name) NOT LIKE '%like new%'
              AND LOWER(p.name) NOT LIKE '%mới 99%'
              AND LOWER(p.name) NOT LIKE '%laptop cũ%'
            ORDER BY base_score DESC, agg.max_qty DESC, agg.eff_price ASC, p.id DESC
            LIMIT ?
        ";

        $rows = DB::select($sql, $bindings);

        // Helper kiểm tra 1 row có khớp nhu cầu / khoảng giá / sale hay không
        $needCfg = self::needGroupConfig();
        $priceMap = self::priceRangeMap();

        $matchesNeed = function ($r, $needKey) use ($needCfg) {
            if (!isset($needCfg[$needKey])) return false;
            $ns = ',' . strtolower((string) ($r->need_slugs ?? '')) . ',';
            foreach ($needCfg[$needKey]['params'] as $ps) {
                if (strpos($ns, ',' . $ps . ',') !== false) return true;
            }
            $ln = (string) ($r->lower_name ?? '');
            foreach ($needCfg[$needKey]['keywords'] as $kw) {
                if (strpos($ln, $kw) !== false) return true;
            }
            return false;
        };

        $matchesPriceRange = function ($r, $pMin, $pMax, $allowDelta = true) {
            $ep = (int) $r->eff_price;
            $low = $allowDelta ? max(0, $pMin - 2000000) : $pMin;
            $high = $allowDelta ? ($pMax + self::PRICE_CEILING_DELTA) : $pMax;
            return ($ep >= $low && $ep <= $high);
        };

        $isSaleRow = function ($r) {
            return ((int) ($r->flash_sale ?? 0) === 1) || ((float) ($r->max_discount_pct ?? 0) >= 13);
        };

        $selectedLaptops = [];
        $usedMap = [];
        foreach ($ctx['viewed_ids'] as $vid) {
            // Không chặn cứng nếu hết ứng viên, nhưng ưu tiên máy chưa xem trước
        }

        $addUnique = function ($pid) use (&$selectedLaptops, &$usedMap, $laptopLimit) {
            $pid = (int) $pid;
            if ($pid <= 0 || isset($usedMap[$pid]) || count($selectedLaptops) >= $laptopLimit) {
                return false;
            }
            $usedMap[$pid] = true;
            $selectedLaptops[] = $pid;
            return true;
        };

        // 3. NẾU KHÁCH CÓ XEM TRANG SALE (nhưng Sale không phải chủ đề dominant duy nhất): dành trước 3-4 suất Sale Hot
        $saleReserve = 0;
        if ($ctx['sale_views'] > 0 && $strategy['mode'] !== 'dominant_sale' && $strategy['mode'] !== 'multi_explore') {
            $saleReserve = min(4, max(2, (int) $ctx['sale_views'] + 1));
        }

        $effectiveLaptopQuota = max(4, $laptopLimit - $saleReserve);

        // =========================================================================
        // 4. ĐIỀU PHỐI THEO CHIẾN LƯỢC HÀNH VI
        // =========================================================================
        if ($strategy['mode'] === 'dominant_price') {
            // 70% đúng tầm giá khách xem nhiều nhất (đa hãng) + 30% thuộc hãng khách đã xem nhưng tầm giá/cấu hình nhỉnh hơn một chút
            $domQuota = (int) round($effectiveLaptopQuota * 0.70);
            $invQuota = $effectiveLaptopQuota - $domQuota;

            $pMin = $ctx['price_min'] > 0 ? $ctx['price_min'] : max(0, $ctx['target_price'] - 3500000);
            $pMax = $ctx['price_max'] > 0 ? $ctx['price_max'] : ($ctx['target_price'] + self::PRICE_CEILING_DELTA);
            $stepLow  = $pMax + 300000;
            $stepHigh = min(120000000, $pMax + 9500000);

            $domList = [];
            $brandCap = [];
            foreach ($rows as $r) {
                if (count($domList) >= $domQuota) break;
                if (in_array((int) $r->id, $ctx['viewed_ids'], true)) continue;
                if ($matchesPriceRange($r, $pMin, $pMax, false) || $matchesPriceRange($r, $pMin, $pMax, true)) {
                    $bs = trim((string) ($r->brand_slug ?: 'other'));
                    if (($brandCap[$bs] ?? 0) < 3) {
                        $domList[] = (int) $r->id;
                        $brandCap[$bs] = ($brandCap[$bs] ?? 0) + 1;
                    }
                }
            }

            // 30% còn lại: ưu tiên hãng khách đã xem (hoặc các hãng chủ lực) ở phân khúc giá nhỉnh hơn (+0.3tr .. +9.5tr)
            $prefBrands = $ctx['brands'];
            $invList = [];
            foreach ($rows as $r) {
                if (count($invList) >= $invQuota) break;
                $pid = (int) $r->id;
                if (in_array($pid, $domList, true) || in_array($pid, $ctx['viewed_ids'], true)) continue;
                $ep = (int) $r->eff_price;
                $bs = trim((string) ($r->brand_slug ?: 'other'));
                $brandOk = empty($prefBrands) || in_array($bs, $prefBrands, true);
                if ($brandOk && $ep >= $stepLow && $ep <= $stepHigh) {
                    $invList[] = $pid;
                }
            }
            // Nếu hãng khách xem chưa đủ máy nhỉnh giá, lấy tiếp máy hãng đó ở tầm giá khác hoặc máy nhỉnh giá bất kỳ hãng tốt
            if (count($invList) < $invQuota) {
                foreach ($rows as $r) {
                    if (count($invList) >= $invQuota) break;
                    $pid = (int) $r->id;
                    if (in_array($pid, $domList, true) || in_array($pid, $invList, true)) continue;
                    $ep = (int) $r->eff_price;
                    $bs = trim((string) ($r->brand_slug ?: 'other'));
                    if ((!empty($prefBrands) && in_array($bs, $prefBrands, true)) || ($ep >= $stepLow && $ep <= $stepHigh)) {
                        $invList[] = $pid;
                    }
                }
            }

            // Trộn xen kẽ nhịp 2-1 (70% / 30%)
            $id = 0; $ii = 0;
            while (($id < count($domList) || $ii < count($invList)) && count($selectedLaptops) < $effectiveLaptopQuota) {
                for ($k = 0; $k < 2 && $id < count($domList); $k++) {
                    $addUnique($domList[$id++]);
                }
                if ($ii < count($invList)) {
                    $addUnique($invList[$ii++]);
                }
            }
        } elseif ($strategy['mode'] === 'dominant_brand') {
            // 70% thuộc Hãng khách xem nhiều nhất + 30% thuộc các Hãng đối thủ cùng tầm giá / cấu hình tương đương (ưu tiên rẻ hơn)
            $domBrand = $strategy['key'];
            $domQuota = (int) round($effectiveLaptopQuota * 0.70);
            $invQuota = $effectiveLaptopQuota - $domQuota;

            $domList = [];
            foreach ($rows as $r) {
                if (count($domList) >= $domQuota) break;
                if (in_array((int) $r->id, $ctx['viewed_ids'], true)) continue;
                if (trim((string) $r->brand_slug) === $domBrand) {
                    $domList[] = (int) $r->id;
                }
            }

            $invList = [];
            $rivalCap = [];
            $pMin = $ctx['price_min'] > 0 ? $ctx['price_min'] : ($ctx['target_price'] > 0 ? max(0, $ctx['target_price'] - 4500000) : 0);
            $pMax = $ctx['price_max'] > 0 ? $ctx['price_max'] : ($ctx['target_price'] > 0 ? $ctx['target_price'] + self::PRICE_CEILING_DELTA : 0);

            foreach ($rows as $r) {
                if (count($invList) >= $invQuota) break;
                $pid = (int) $r->id;
                $bs = trim((string) ($r->brand_slug ?: 'other'));
                if ($bs === $domBrand || in_array($pid, $ctx['viewed_ids'], true)) continue;
                if ($pMax > 0 && !$matchesPriceRange($r, $pMin, $pMax, true)) continue;
                if (($rivalCap[$bs] ?? 0) < 2) {
                    $invList[] = $pid;
                    $rivalCap[$bs] = ($rivalCap[$bs] ?? 0) + 1;
                }
            }
            if (count($invList) < $invQuota) {
                foreach ($rows as $r) {
                    if (count($invList) >= $invQuota) break;
                    $pid = (int) $r->id;
                    $bs = trim((string) ($r->brand_slug ?: 'other'));
                    if ($bs === $domBrand || in_array($pid, $invList, true)) continue;
                    $invList[] = $pid;
                }
            }

            $id = 0; $ii = 0;
            while (($id < count($domList) || $ii < count($invList)) && count($selectedLaptops) < $effectiveLaptopQuota) {
                for ($k = 0; $k < 2 && $id < count($domList); $k++) {
                    $addUnique($domList[$id++]);
                }
                if ($ii < count($invList)) {
                    $addUnique($invList[$ii++]);
                }
            }
        } elseif ($strategy['mode'] === 'dominant_need' || $strategy['mode'] === 'dominant_sale') {
            // 70% theo Nhu cầu (Business/Gaming/Đồ họa) hoặc Sale đậm + 30% dòng máy bổ trợ linh hoạt cùng hãng/tầm giá
            $domQuota = (int) round($effectiveLaptopQuota * 0.70);
            $invQuota = $effectiveLaptopQuota - $domQuota;
            $isSaleDom = ($strategy['mode'] === 'dominant_sale');
            $domNeedKey = $strategy['key'];

            $salePoolRows = $rows;
            if ($isSaleDom) {
                usort($salePoolRows, function ($a, $b) {
                    $da = ((int) $a->flash_sale * 8) + (float) $a->max_discount_pct;
                    $db = ((int) $b->flash_sale * 8) + (float) $b->max_discount_pct;
                    return $db <=> $da;
                });
            }

            $domList = [];
            $bCap = [];
            foreach (($isSaleDom ? $salePoolRows : $rows) as $r) {
                if (count($domList) >= $domQuota) break;
                if (in_array((int) $r->id, $ctx['viewed_ids'], true)) continue;
                $ok = $isSaleDom ? $isSaleRow($r) : $matchesNeed($r, $domNeedKey);
                if ($ok) {
                    $bs = trim((string) ($r->brand_slug ?: 'other'));
                    if (($bCap[$bs] ?? 0) < 4) {
                        $domList[] = (int) $r->id;
                        $bCap[$bs] = ($bCap[$bs] ?? 0) + 1;
                    }
                }
            }

            $invList = [];
            foreach ($rows as $r) {
                if (count($invList) >= $invQuota) break;
                $pid = (int) $r->id;
                if (in_array($pid, $domList, true) || in_array($pid, $ctx['viewed_ids'], true)) continue;
                $isDomType = $isSaleDom ? $isSaleRow($r) : $matchesNeed($r, $domNeedKey);
                if (!$isDomType) {
                    $invList[] = $pid;
                }
            }

            $id = 0; $ii = 0;
            while (($id < count($domList) || $ii < count($invList)) && count($selectedLaptops) < $effectiveLaptopQuota) {
                for ($k = 0; $k < 2 && $id < count($domList); $k++) {
                    $addUnique($domList[$id++]);
                }
                if ($ii < count($invList)) {
                    $addUnique($invList[$ii++]);
                }
            }
        } elseif ($strategy['mode'] === 'multi_explore') {
            // Khách xem lướt mỗi trang ~1-2 lần trên nhiều chủ đề -> Lấy đều mỗi chủ đề vài con (round-robin)
            $buckets = [];
            foreach (array_keys($ctx['brand_counts']) as $bKey) {
                $list = [];
                foreach ($rows as $r) {
                    if (trim((string) $r->brand_slug) === $bKey && !in_array((int) $r->id, $ctx['viewed_ids'], true)) {
                        $list[] = (int) $r->id;
                    }
                }
                if (!empty($list)) $buckets[] = $list;
            }
            foreach (array_keys($ctx['price_counts']) as $pKey) {
                if (!isset($priceMap[$pKey])) continue;
                $list = [];
                foreach ($rows as $r) {
                    if ($matchesPriceRange($r, $priceMap[$pKey][0], $priceMap[$pKey][1], false) && !in_array((int) $r->id, $ctx['viewed_ids'], true)) {
                        $list[] = (int) $r->id;
                    }
                }
                if (!empty($list)) $buckets[] = $list;
            }
            foreach (array_keys($ctx['need_counts']) as $nKey) {
                $list = [];
                foreach ($rows as $r) {
                    if ($matchesNeed($r, $nKey) && !in_array((int) $r->id, $ctx['viewed_ids'], true)) {
                        $list[] = (int) $r->id;
                    }
                }
                if (!empty($list)) $buckets[] = $list;
            }
            if ($ctx['sale_views'] > 0) {
                $saleRows = $rows;
                usort($saleRows, function ($a, $b) {
                    return ((float) $b->max_discount_pct) <=> ((float) $a->max_discount_pct);
                });
                $list = [];
                foreach ($saleRows as $r) {
                    if ($isSaleRow($r) && !in_array((int) $r->id, $ctx['viewed_ids'], true)) {
                        $list[] = (int) $r->id;
                    }
                }
                if (!empty($list)) $buckets[] = $list;
            }

            if (!empty($buckets)) {
                $cursors = array_fill(0, count($buckets), 0);
                $progressed = true;
                while ($progressed && count($selectedLaptops) < $effectiveLaptopQuota) {
                    $progressed = false;
                    foreach ($buckets as $bIdx => $bItems) {
                        while ($cursors[$bIdx] < count($bItems)) {
                            $cand = $bItems[$cursors[$bIdx]++];
                            if (!isset($usedMap[$cand])) {
                                $addUnique($cand);
                                $progressed = true;
                                break;
                            }
                        }
                        if (count($selectedLaptops) >= $effectiveLaptopQuota) break;
                    }
                }
            }
        } elseif (!empty($ctx['brands'])) {
            // Có xem 1 hãng nhẹ (1-2 lần): 45% cùng hãng + 55% hãng đối thủ cạnh tranh cùng tầm giá
            $primaryBrand = $ctx['brands'][0];
            $sameQuota = (int) round($effectiveLaptopQuota * 0.45);
            $otherQuota = $effectiveLaptopQuota - $sameQuota;
            $groupA = [];
            $groupB = [];
            $rivalCap = [];

            foreach ($rows as $r) {
                $pid = (int) $r->id;
                if (in_array($pid, $ctx['viewed_ids'], true)) continue;
                $bs = trim((string) ($r->brand_slug ?: 'other'));
                if ($bs === $primaryBrand) {
                    if (count($groupA) < $sameQuota) $groupA[] = $pid;
                } else {
                    if (($rivalCap[$bs] ?? 0) < 3 && count($groupB) < $otherQuota) {
                        $groupB[] = $pid;
                        $rivalCap[$bs] = ($rivalCap[$bs] ?? 0) + 1;
                    }
                }
            }
            $ia = 0; $ib = 0;
            while (($ia < count($groupA) || $ib < count($groupB)) && count($selectedLaptops) < $effectiveLaptopQuota) {
                if ($ia < count($groupA)) $addUnique($groupA[$ia++]);
                if ($ib < count($groupB)) $addUnique($groupB[$ib++]);
            }
        }

        // 5. Bổ sung nhóm Sale Hot đã dành suất ($saleReserve) nếu khách có hay ghé trang Sale
        if ($saleReserve > 0 && count($selectedLaptops) < $laptopLimit) {
            $saleRows = $rows;
            usort($saleRows, function ($a, $b) {
                $da = ((int) $a->flash_sale * 10) + (float) $a->max_discount_pct;
                $db = ((int) $b->flash_sale * 10) + (float) $b->max_discount_pct;
                return $db <=> $da;
            });
            $addedSale = 0;
            foreach ($saleRows as $sr) {
                if ($addedSale >= $saleReserve || count($selectedLaptops) >= $laptopLimit) break;
                if ($isSaleRow($sr) && $addUnique((int) $sr->id)) {
                    $addedSale++;
                }
            }
        }

        // 6. Lấp đầy các suất Laptop Mới còn thiếu (rải đều đa hãng & phân khúc giá, không trùng lặp)
        if (count($selectedLaptops) < $laptopLimit) {
            $bCounts = [];
            $pBuckets = ['low' => 0, 'mid' => 0, 'high' => 0];
            $maxPerBrandCold = $ctx['is_personalized'] ? 4 : 3;
            $maxPerBucketCold = (int) ceil($laptopLimit / 2.4);

            foreach ($rows as $r) {
                if (count($selectedLaptops) >= $laptopLimit) break;
                $pid = (int) $r->id;
                if (isset($usedMap[$pid])) continue;
                $bs = trim((string) ($r->brand_slug ?: 'other'));
                $ep = (int) $r->eff_price;
                $bk = ($ep < 15000000) ? 'low' : (($ep <= 25000000) ? 'mid' : 'high');

                if (($bCounts[$bs] ?? 0) < $maxPerBrandCold && ($ctx['is_personalized'] || $pBuckets[$bk] < $maxPerBucketCold)) {
                    if ($addUnique($pid)) {
                        $bCounts[$bs] = ($bCounts[$bs] ?? 0) + 1;
                        $pBuckets[$bk]++;
                    }
                }
            }
            // Fallback tuyệt đối nếu vẫn thiếu
            foreach ($rows as $r) {
                if (count($selectedLaptops) >= $laptopLimit) break;
                $addUnique((int) $r->id);
            }
        }

        // 7. Ghép nhóm ngành hàng phụ (PC / Màn hình / Sạc) xen kẽ nhẹ nhàng từ hàng thứ 2 trở đi (Laptop Mới luôn dẫn đầu hàng 1!)
        $finalIds = [];
        if (empty($secondaryIds)) {
            $finalIds = $selectedLaptops;
        } else {
            $leadCount = min(6, count($selectedLaptops));
            for ($i = 0; $i < $leadCount; $i++) {
                $finalIds[] = $selectedLaptops[$i];
            }
            $remLaptops = array_slice($selectedLaptops, $leadCount);
            $li = 0;
            $si = 0;
            while ($li < count($remLaptops) || $si < count($secondaryIds)) {
                for ($k = 0; $k < 3 && $li < count($remLaptops); $k++) {
                    $finalIds[] = $remLaptops[$li++];
                }
                if ($si < count($secondaryIds)) {
                    $finalIds[] = $secondaryIds[$si++];
                }
            }
        }

        // Đảm bảo tổng số sản phẩm là bội số tròn hàng của 6 cột (18 hoặc 12)
        $finalIds = array_slice($finalIds, 0, $limit);
        if (count($finalIds) > 12 && count($finalIds) < 18) {
            $finalIds = array_slice($finalIds, 0, 12);
        }

        $meta = self::buildScenarioMeta($ctx, $strategy, !empty($secondaryIds), $locale);

        return [
            'ids'      => $finalIds,
            'context'  => $ctx,
            'scenario' => $meta['scenario'],
            'badge'    => $meta['badge'],
            'subtitle' => $meta['subtitle'],
            'cta_url'  => $meta['cta_url'],
        ];
    }

    /**
     * Dựng tiêu đề phụ động theo hành vi; nút "Xem tất cả" LUÔN LUÔN trỏ sang /laptop-moi.
     */
    protected static function buildScenarioMeta(array $ctx, array $strategy, $hasSecondary, $locale)
    {
        $isEn = ($locale === 'en');
        $alwaysNewLaptopUrl = function_exists('locale_url') ? locale_url('/laptop-moi') : '/laptop-moi';

        $brandNames = [
            'dell'              => 'Dell',
            'asus'              => 'ASUS',
            'lenovo'            => 'Lenovo',
            'hp'                => 'HP',
            'acer'              => 'Acer',
            'msi'               => 'MSI',
            'gigabyte'          => 'Gigabyte',
            'macbook'           => 'MacBook',
            'microsoft-surface' => 'Surface',
            'lg-gram'           => 'LG Gram',
        ];
        $needCfg  = self::needGroupConfig();
        $priceMap = self::priceRangeMap();

        if (!$ctx['is_personalized']) {
            return [
                'scenario' => 'cold_start',
                'badge'    => $isEn ? 'Smart Picks for You' : 'Gợi ý thông minh cho bạn',
                'subtitle' => '',
                'cta_url'  => $alwaysNewLaptopUrl,
            ];
        }

        $chips = [];
        $mode = $strategy['mode'] ?? '';

        if ($mode === 'dominant_price' && $ctx['price_slug'] !== '' && isset($priceMap[$ctx['price_slug']])) {
            $pLabel = $isEn ? $priceMap[$ctx['price_slug']][3] : $priceMap[$ctx['price_slug']][2];
            $chips[] = $isEn ? ("70% Budget {$pLabel} + 30% Step-up") : ("Ưu tiên tầm giá {$pLabel} & bản nâng cấp");
        } elseif ($mode === 'dominant_brand' && !empty($ctx['brands'])) {
            $b0 = $ctx['brands'][0];
            $bLb = $brandNames[$b0] ?? ucfirst($b0);
            $chips[] = $isEn ? ("70% {$bLb} + 30% Direct Rivals") : ("Ưu tiên {$bLb} & đối thủ ngang cấu hình");
        } elseif ($mode === 'multi_explore') {
            $chips[] = $isEn ? 'Curated mix from topics you explored' : 'Tổng hợp đa dạng theo các dòng máy bạn vừa xem';
        } elseif (!empty($ctx['brands'])) {
            $b0 = $ctx['brands'][0];
            $bLb = $brandNames[$b0] ?? ucfirst($b0);
            $chips[] = $isEn ? ("{$bLb} & comparable rivals") : ("{$bLb} & đối thủ cùng tầm giá");
        }

        if (!empty($ctx['needs'])) {
            $n0 = $ctx['needs'][0];
            if (isset($needCfg[$n0])) {
                $chips[] = $isEn ? $needCfg[$n0]['label_en'] : $needCfg[$n0]['label_vi'];
            }
        }

        if ($mode !== 'dominant_price') {
            if ($ctx['price_slug'] !== '' && isset($priceMap[$ctx['price_slug']])) {
                $chips[] = ($isEn ? 'Budget ' : 'Tầm giá ') . ($isEn ? $priceMap[$ctx['price_slug']][3] : $priceMap[$ctx['price_slug']][2]);
            } elseif ($ctx['target_price'] > 0) {
                $mVal = rtrim(rtrim(number_format($ctx['target_price'] / 1000000, 1), '0'), '.');
                $chips[] = $isEn ? ("Around {$mVal}M") : ("Quanh mức {$mVal} triệu");
            }
        }

        if ($ctx['sale_views'] > 0) {
            $chips[] = $isEn ? 'Hot Sale Picks' : 'Kèm Deal đang Sale đậm';
        }

        if ($hasSecondary) {
            $otherLabels = [];
            if (isset($ctx['other_cats']['pc'])) $otherLabels[] = 'PC';
            if (isset($ctx['other_cats']['monitor'])) $otherLabels[] = $isEn ? 'Monitors' : 'Màn hình';
            if (isset($ctx['other_cats']['acc'])) $otherLabels[] = $isEn ? 'Accessories' : 'Phụ kiện';
            if (!empty($otherLabels)) {
                $chips[] = ($isEn ? 'Plus matching ' : 'Kèm ') . implode(', ', $otherLabels);
            }
        }

        return [
            'scenario' => $mode ?: 'personalized',
            'badge'    => $isEn ? 'Smart Picks for You' : 'Gợi ý thông minh cho bạn',
            'subtitle' => '',
            'cta_url'  => $alwaysNewLaptopUrl,
        ];
    }

    /**
     * Trả về Collection Product đã eager-load đủ quan hệ card theo đúng thứ tự điểm Master SQL.
     */
    public static function fetchProducts(array $rawContext = [], $limit = self::DEFAULT_LIMIT, $locale = 'vi')
    {
        $resolved = self::resolveProductIds($rawContext, $limit, $locale);
        $ids = $resolved['ids'];
        if (empty($ids)) {
            return ['products' => collect(), 'meta' => $resolved];
        }

        $isDefault = ($locale === 'vi');
        $relations = [
            'color' => function ($q) {
                $q->where('active', 1)
                    ->select('id', 'product_id', 'code', 'name', 'active')
                    ->with(['config' => function ($qc) {
                        $qc->where('active', 1)
                            ->where('price', '>', 0)
                            ->select('id', 'color_id', 'name', 'slug', 'masanpham', 'price', 'price_promotion', 'price_hssv', 'active', 'sl_inventory', 'gift_image', 'good_price');
                    }]);
            },
            'gift' => function ($q) use ($isDefault) {
                if (!$isDefault && method_exists($q->getModel(), 'scopeWithTranslation')) {
                    $q->withTranslation();
                }
            },
            'promotion' => function ($q) use ($isDefault) {
                if (!$isDefault && method_exists($q->getModel(), 'scopeWithTranslation')) {
                    $q->withTranslation();
                }
            },
        ];

        $q = Product::with($relations)
            ->whereIn('id', $ids)
            ->where('active', 1)
            ->select(
                'id', 'name', 'slug', 'type', 'picture', 'resize_picture', 'active',
                'flash_sale', 'condition', 'event', 'promo', 'status', 'point_review',
                'count_review', 'min_price',
                'config_public_1', 'config_public_2', 'config_public_3', 'config_public_4', 'config_public_5'
            );

        if (!$isDefault && method_exists(Product::class, 'scopeWithTranslation')) {
            $q->withTranslation();
        }

        $byId = $q->get()->keyBy('id');
        $ordered = collect();
        foreach ($ids as $id) {
            if (isset($byId[$id])) {
                $ordered->push($byId[$id]);
            }
        }

        return [
            'products' => $ordered,
            'meta'     => $resolved,
        ];
    }
}
