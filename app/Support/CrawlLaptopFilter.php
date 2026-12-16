<?php

namespace App\Support;

use App\Model\Config;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CrawlLaptopFilter
{
    private static $cachedNoGiftAmount = null;
    private static $cachedTargetedPromos = null;

    /**
     * Tính giá bán thực tế sau mã giảm giá của Thanh Hương (đồng bộ 100% chuẩn good_price trên Web & SyncWebToSheet):
     * - good_price == 0: giữ nguyên giá bán ($config->price_promotion ?: $config->price), không trừ mã.
     * - good_price == 1 hoặc null: trừ 1 mã Promotion mặc định (product_arr hoặc product->promotion) + 1 NoGift (nếu laptop có quà).
     * Tự chứa hoàn toàn (không phụ thuộc class ngoài, tương thích 100% PHP 7.2).
     *
     * @return array{base:int, effective:int, promo_discount:int, gift_discount:int, total_discount:int}
     */
    public static function calculateThanhHuongPrice($config, $product = null)
    {
        if (!$config) {
            return ['base' => 0, 'effective' => 0, 'promo_discount' => 0, 'gift_discount' => 0, 'total_discount' => 0];
        }

        if ($product === null && isset($config->color) && $config->color && isset($config->color->product)) {
            $product = $config->color->product;
        }

        $basePrice = (int) round((($config->price_promotion ?? 0) > 0) ? $config->price_promotion : ($config->price ?? 0));
        if ($basePrice <= 0) {
            return ['base' => 0, 'effective' => 0, 'promo_discount' => 0, 'gift_discount' => 0, 'total_discount' => 0];
        }

        if ((int) ($config->good_price ?? 1) === 0) {
            return ['base' => $basePrice, 'effective' => $basePrice, 'promo_discount' => 0, 'gift_discount' => 0, 'total_discount' => 0];
        }

        // Load 1 lần các Promotion gán riêng theo product_arr (upsale=0)
        if (self::$cachedTargetedPromos === null) {
            try {
                self::$cachedTargetedPromos = \App\Model\Promotion::where('upsale', 0)
                    ->whereNotNull('product_arr')
                    ->where('product_arr', '!=', '')
                    ->orderBy('id', 'asc')
                    ->get()
                    ->map(function ($p) {
                        $cleanStr = str_replace([';', ' ', "\r", "\n"], [',', '', '', ''], (string) $p->product_arr);
                        $ids = array_filter(array_map('intval', explode(',', $cleanStr)));
                        $p->_config_id_map = array_flip($ids);
                        return $p;
                    });
            } catch (\Throwable $e) {
                self::$cachedTargetedPromos = collect();
            }
        }

        // Load 1 lần mức giảm Không lấy quà mặc định (NoGift)
        if (self::$cachedNoGiftAmount === null) {
            try {
                $firstNoGift = \App\Model\NoGift::orderBy('id', 'asc')->first();
                self::$cachedNoGiftAmount = $firstNoGift ? max(0, (int) $firstNoGift->price) : 0;
            } catch (\Throwable $e) {
                self::$cachedNoGiftAmount = 0;
            }
        }

        $cid = (int) ($config->id ?? 0);
        $matchedTargeted = collect();
        if ($cid > 0) {
            foreach (self::$cachedTargetedPromos as $tp) {
                if (isset($tp->_config_id_map[$cid])) {
                    $matchedTargeted->push($tp);
                }
            }
        }

        $prodPromos = ($product && isset($product->promotion)) ? $product->promotion : collect();
        $mergedPromos = $matchedTargeted->concat($prodPromos)->unique('id')->values();

        $promoDiscount = 0;
        $firstPromo = $mergedPromos->first();
        if ($firstPromo) {
            $maxDiscount = (int) ($firstPromo->price ?? 0);
            $percent = (float) ($firstPromo->percent ?? 0);
            if ($percent > 0) {
                $calc = (int) round($basePrice * ($percent / 100));
                $promoDiscount = ($maxDiscount > 0 && $calc > $maxDiscount) ? $maxDiscount : $calc;
            } else {
                $promoDiscount = max(0, $maxDiscount);
            }
        }

        $giftDiscount = 0;
        if (
            $product &&
            ($product->type ?? '') === 'laptop' &&
            isset($product->gift) &&
            $product->gift->count() > 0 &&
            self::$cachedNoGiftAmount > 0
        ) {
            $giftDiscount = self::$cachedNoGiftAmount;
        }

        $totalDiscount = max(0, $promoDiscount + $giftDiscount);
        if ($totalDiscount <= 0 || $totalDiscount >= $basePrice) {
            return ['base' => $basePrice, 'effective' => $basePrice, 'promo_discount' => 0, 'gift_discount' => 0, 'total_discount' => 0];
        }

        return [
            'base'           => $basePrice,
            'effective'      => $basePrice - $totalDiscount,
            'promo_discount' => $promoDiscount,
            'gift_discount'  => $giftDiscount,
            'total_discount' => $totalDiscount,
        ];
    }
    /**
     * Bản đồ Thương hiệu LAPTOP chuẩn -> các từ khóa hãng/dòng laptop xuất hiện trong slug hoặc tên.
     * Lưu ý:
     * - KHÔNG đưa các từ quá chung như 'apple', 'lg', 'xiaomi', 'samsung' đứng một mình để tránh dính
     *   iPhone/iPad/Watch/iMac, Tivi/Màn hình LG, Tivi/Camera/Máy lọc không khí Xiaomi, Điện thoại Samsung.
     * - Chỉ khớp các thương hiệu & dòng máy thực sự là LAPTOP.
     */
    public static function brandAliases()
    {
        return [
            'apple'     => ['macbook', 'apple-macbook'],
            'asus'      => ['asus', 'vivobook', 'zenbook', 'expertbook', 'proart', 'rog-strix', 'rog-zephyrus', 'rog-flow', 'tuf-gaming', 'tuf-dash'],
            'lenovo'    => ['lenovo', 'thinkpad', 'thinkbook', 'ideapad', 'legion', 'loq', 'yoga-slim', 'yoga-pro', 'yoga-7', 'yoga-9', 'lenovo-v14', 'lenovo-v15'],
            'dell'      => ['dell', 'inspiron', 'vostro', 'latitude', 'precision', 'alienware', 'xps-13', 'xps-14', 'xps-15', 'xps-16'],
            'hp'        => ['hp', 'pavilion', 'probook', 'elitebook', 'zbook', 'victus', 'omen', 'omnibook', 'envy', 'spectre', 'dragonfly'],
            'acer'      => ['acer', 'aspire', 'swift', 'nitro', 'predator', 'helios', 'triton', 'travelmate', 'extensa'],
            'msi'       => ['msi', 'msii', 'cyborg', 'katana', 'modern-14', 'modern-15', 'prestige', 'stealth', 'raider', 'vector', 'titan', 'thin-15', 'thin-a15', 'thin-gf', 'bravo', 'sword', 'pulse', 'crosshair', 'venture', 'summit'],
            'gigabyte'  => ['gigabyte', 'aorus', 'aero-14', 'aero-15', 'aero-16', 'gaming-a16'],
            'lg'        => ['lg-gram', 'laptop-lg'],
            'microsoft' => ['surface-laptop', 'surface-pro', 'surface-book', 'surface-go', 'microsoft-surface'],
            'huawei'    => ['huawei-matebook', 'matebook'],
            'vaio'      => ['vaio'],
            'colorful'  => ['colorful-rimbook', 'colorful-epoch', 'colorful-evol', 'colorful-x15', 'laptop-colorful'],
            'razer'     => ['razer-blade'],
            'samsung'   => ['galaxy-book'],
        ];
    }

    /**
     * Nhận diện thương hiệu laptop từ slug hoặc tên sản phẩm (chỉ nhận path/text, không truyền domain).
     */
    public static function detectBrand($slugOrName)
    {
        $text = strtolower((string) $slugOrName);
        if ($text === '') {
            return '';
        }
        // Chuẩn hóa phân cách về dấu gạch ngang để khớp ranh giới token chính xác
        $norm = preg_replace('/[^a-z0-9]+/', '-', $text);
        $norm = '-' . trim($norm, '-') . '-';

        foreach (self::brandAliases() as $brand => $aliases) {
            foreach ($aliases as $alias) {
                if (strpos($norm, '-' . $alias . '-') !== false) {
                    return $brand;
                }
            }
        }

        return '';
    }

    /**
     * Chuẩn hóa URL sản phẩm (giữ lại ?skuId=... cho ThinkPro, cắt query rác cho các nhà khác).
     */
    public static function normalizeLink($domain, $link)
    {
        $link = trim((string) $link);
        if ($link === '') {
            return '';
        }
        if ($domain === 'thinkpro.vn' && preg_match('/^([^?]+)\?.*?(skuId=\d+)/i', $link, $m)) {
            return $m[1] . '?' . $m[2];
        }
        return explode('?', $link)[0];
    }

    /**
     * Trích xuất path/slug sạch từ URL (bỏ domain và đuôi .html/.htm).
     */
    public static function extractPathSlug($url)
    {
        $path = (string) parse_url((string) $url, PHP_URL_PATH);
        $path = trim(strtolower($path), '/');
        $path = preg_replace('/\.(html?|php|aspx)$/i', '', $path);
        return $path;
    }

    /**
     * Bộ lọc CHẶT: kiểm tra URL có đúng là LAPTOP MỚI (có thương hiệu trong slug, loại phụ kiện & máy cũ) không.
     *
     * @return array{ok:bool, slug:string, brand:string, reason:string}
     */
    public static function evaluateNewLaptopUrl($domain, $url)
    {
        $url = trim((string) $url);
        if ($url === '' || stripos($url, 'http') !== 0) {
            return ['ok' => false, 'slug' => '', 'brand' => '', 'reason' => 'invalid_url'];
        }

        // Bỏ link có query filter (trừ thinkpro ?skuId=)
        if (strpos($url, '?') !== false && !($domain === 'thinkpro.vn' && stripos($url, 'skuId=') !== false)) {
            return ['ok' => false, 'slug' => '', 'brand' => '', 'reason' => 'query_url'];
        }

        $rawPath = strtolower(trim((string) parse_url($url, PHP_URL_PATH), '/'));
        if ($rawPath === '') {
            return ['ok' => false, 'slug' => '', 'brand' => '', 'reason' => 'root_url'];
        }

        $slug = self::extractPathSlug($url);
        $slugNorm = '-' . preg_replace('/[^a-z0-9]+/', '-', $slug) . '-';

        // 1. Chặn tuyệt đối phụ kiện, linh kiện, dịch vụ, thiết bị điện tử khác & bài viết blog
        $nonLaptopTokens = [
            'balo', 'tui-xach', 'tui-chong-soc', 'tui-dung', 'cap-laptop', 'cap-chong-soc',
            'sac-laptop', 'sac-pin', 'bo-sac', 'cu-sac', 'adapter', 'pin-laptop', 'thay-pin',
            'ram-laptop', 'bo-nho-ram', 'o-cung', 'ssd-', 'hdd-', 'caddy-bay', 'khay-dat',
            'de-tan-nhiet', 'de-may-tinh', 'gia-do-laptop', 'gia-do', 'ban-di-chuot', 'lot-chuot',
            'chuot-khong-day', 'chuot-gaming', 'chuot-may-tinh', 'chuot-choi-game', 'ban-phim', 'tai-nghe',
            'man-hinh', 'may-tinh-de-ban', 'pc-gaming', 'pc-van-phong', 'pc-dong-bo', 'all-in-one',
            'mainboard', 'card-man-hinh', 'nguon-may-tinh', 'vo-case', 'may-in', 'may-chieu',
            'phan-mem', 'ban-quyen', 'microsoft-365', 'office-365', 'dock-dell', 'docking',
            'bo-chuyen-doi', 'cap-chuyen', 'day-cap', 'hub-chuyen', 'mieng-dan', 'dan-man-hinh',
            'op-lung', 'phu-kien', 'linh-kien', 'sua-chua', 'sua-macbook', 'sua-laptop',
            've-sinh-laptop', 'thay-man-hinh', 'thay-ban-phim', 'thay-vo', 'quat-tan-nhiet',
            'loa-laptop', 'loa-bluetooth', 'loa-di-dong', 'webcam', 'tv-box', 'ghe-gaming', 'ban-gaming',
            'may-tinh-bang', 'dien-thoai', 'dong-ho', 'goi-bao-hanh', 'bao-hanh-mo-rong', 'bo-ve-sinh',
            'ke-laptop', 'ke-tan-nhiet', 'tuidung', 'balo-tui', 'tui/',
            // Thiết bị điện tử/gia dụng/mạng (chặn tivi, camera, router, máy lọc không khí, điện thoại, tablet...)
            'tivi', 'smart-tv', 'smart-display', 'qled', 'camera', 'router', 'bo-phat-wifi', 'wifi-chuan',
            'may-loc-khong-khi', 'air-purifier', 'loi-loc', 'robot-hut-bui', 'may-hut-bui',
            'tu-lanh', 'may-giat', 'may-lanh', 'dieu-hoa', 'may-say', 'noi-com', 'quat-dien',
            'iphone', 'ipad', 'airpods', 'apple-watch', 'smartwatch', 'imac', 'mac-mini', 'mac-studio', 'mac-pro',
            'xiaomi', 'redmi-pad', 'xiaomi-pad', 'galaxy-tab', 'galaxy-s', 'galaxy-a', 'galaxy-z',
            'but-cam-ung', 'surface-pen', 'type-cover', 'ban-phim-surface', 'chuot-surface',
            'bo-nguon', 'tan-nhiet-nuoc', 'tan-nhiet-khi', 'bo-chia', 'usb-hub', 'the-nho', 'usb-flash',
        ];
        foreach ($nonLaptopTokens as $bad) {
            if (strpos($slug, $bad) !== false || strpos($slugNorm, '-' . trim($bad, '-/') . '-') !== false) {
                return ['ok' => false, 'slug' => $slug, 'brand' => '', 'reason' => 'non_laptop:' . $bad];
            }
        }
        // Chặn các prefix sản phẩm không phải laptop hoặc bài viết/danh mục
        $lastSeg = basename($slug);
        if (preg_match('/^(new-100-)?(ram|sac|pin|dock|hub|chuot|loa|pc|vga|cpu|ssd|hdd|man-hinh|ban-phim|tai-nghe|balo|tui|cap|de|gia-do|bo-chuyen|phan-mem|sua|thay|dich-vu|tin-tuc|lien-he|huong-dan|danh-gia|so-sanh|top-\d+|tivi|tv|camera|router|wifi|loi-loc|may-loc|may-in|may-chieu|iphone|ipad|imac|airpods|smartwatch|dong-ho|dien-thoai|tablet|ghe|ban|o-cam|quat|den)-/i', $lastSeg)) {
            return ['ok' => false, 'slug' => $slug, 'brand' => '', 'reason' => 'non_laptop_prefix'];
        }

        // Chặn tuyệt đối các slug bài viết blog/tin tức (nhiều nhất ở laptop365.vn & ttcenter.com.vn)
        if (preg_match('/(^|[-_])(ly-do|tai-sao|co-gi-an-tuong|tang-toc|sap-khien|tro-thanh|chinh-thuc-ra-mat|sap-ra-mat|co-nen|nen-mua|cach-chon|cach-kiem-tra|huong-dan|danh-gia|so-sanh|kinh-nghiem|thu-thuat|chuan-bai|sang-tao-o|lam-chinh-tri|soc-voi|lua-chon-khon-ngoan|nhe-nhat-the-gioi|duoi-\d+-trieu|tren-\d+-trieu|dia-chi-mua|uy-tin-tai|khuyen-mai|tra-gop|bao-hanh-tai)([-_]|$)/i', $slug)) {
            return ['ok' => false, 'slug' => $slug, 'brand' => '', 'reason' => 'blog_article_slug'];
        }

        // 2. Chặn tuyệt đối MÁY CŨ / LIKE NEW / 99% / TRƯNG BÀY / OUTLET / NEWREF (chỉ lấy LAPTOP MỚI)
        if (preg_match('/(^|[-_\/])(cu|cu-dep|laptop-cu|may-cu|macbook-cu|thinkpad-cu|da-qua-su-dung|da-su-dung|qua-su-dung|like-new|likenew|99|98|97|95|refurbished|refurb|newref|ref|outlet|trung-bay|hang-trung-bay|open-box|openbox|secondhand|2nd|cpo|used|thanh-ly|nhap-khau-cu|tray|nobox|no-box)([-_\/]|$)/i', $slug)) {
            return ['ok' => false, 'slug' => $slug, 'brand' => '', 'reason' => 'used_laptop'];
        }

        // 3. Kiểm tra cấu trúc đường dẫn chuẩn theo từng đại lý (đã verify thực tế từ 13 sitemap.xml)
        $pathMatched = false;
        if ($domain === 'fptshop.com.vn') {
            $pathMatched = (strpos($rawPath, 'may-tinh-xach-tay/') === 0 && substr_count($rawPath, '/') === 1);
        } elseif ($domain === 'thegioididong.com' || $domain === 'thinkpro.vn') {
            $pathMatched = (strpos($rawPath, 'laptop/') === 0 && substr_count($rawPath, '/') === 1);
        } elseif ($domain === 'gearvn.com') {
            $pathMatched = (strpos($rawPath, 'products/') === 0 && preg_match('/^products\/(laptop|may-tinh-xach-tay|macbook|microsoft-surface|surface-laptop|surface-pro)-/i', $rawPath));
        } elseif ($domain === 'laptop88.vn') {
            // CHẶT: sau new-100- BẮT BUỘC phải là laptop/macbook hoặc hãng/dòng laptop chuẩn (chặn sạch tivi, camera, router, máy lọc không khí!)
            $pathMatched = (
                strpos($rawPath, '/p') === false
                && preg_match('/^(new-100-)?(laptop|macbook|apple-macbook|lenovo|asus|dell|hp|acer|msi|gigabyte|lg-gram|surface-laptop|surface-pro|thinkpad|thinkbook|ideapad|legion|loq|vivobook|zenbook|expertbook|rog|tuf|nitro|predator|swift|aspire|victus|omen|probook|elitebook|pavilion|latitude|inspiron|vostro|xps|katana|cyborg|modern|prestige|stealth|raider|thin)-/i', $rawPath)
            );
        } elseif ($domain === 'ttcenter.com.vn') {
            // Phải bắt đầu bằng laptop/macbook/hãng laptop, không phải trang danh mục series, VÀ có cấu hình/SKU cụ thể
            $startsLaptop = (bool) preg_match('/^(laptop|macbook|asus|lenovo|dell|hp|acer|msi|gigabyte|lg-gram|surface-laptop|surface-pro|thinkpad|thinkbook|ideapad|legion|loq|vivobook|zenbook|rog|tuf|nitro|predator|victus|omen)-/i', $slug);
            $isCatOrSeries = (bool) preg_match('/(series|^(laptop|macbook)(-(moi|cu|gaming|van-phong|do-hoa|sinh-vien|asus|dell|hp|lenovo|acer|msi|lg|apple|surface|air|pro)(-m[1-5](-pro|-max)?)?)?)$/i', $slug);
            $hasRealConfigOrSku = (bool) preg_match('/((8|12|16|24|32|64)gb|(256|512)gb|1tb|2tb|rtx|gtx|core-i[3579]|core-[3579]|ultra-[579]|ryzen-[3579]|r[3579]-\d{4}|i[3579]-\d{4,5}|[a-z]{1,4}\d{3,4}[a-z0-9]{1,5}|[0-9]{2}[a-z]{2}[0-9]{4})/i', $slug);
            $pathMatched = ($startsLaptop && !$isCatOrSeries && strpos($rawPath, '/') === false && $hasRealConfigOrSku && strlen($slug) >= 18);
        } elseif ($domain === 'laptop365.vn') {
            // Phải kết thúc .htm, bắt đầu bằng laptop/macbook/hãng laptop, không phải bài tin/danh mục, VÀ có cấu hình/SKU thực
            $startsLaptop = (bool) preg_match('/^(laptop|macbook|asus|lenovo|dell|hp|acer|msi|gigabyte|lg-gram|surface-laptop|surface-pro|thinkpad|thinkbook|ideapad|legion|loq|vivobook|zenbook|expertbook|proart|rog|tuf|nitro|predator|swift|aspire|victus|omen|pavilion|probook|elitebook|latitude|inspiron|vostro|xps|alienware|precision|katana|cyborg|modern|prestige|razer-blade|samsung-galaxy-book)-/i', $slug);
            $isCatOrPost = (bool) preg_match('/^(laptop-(gaming|do-hoa|doanh-nhan|hoc-tap|van-phong|moi|cu|365|cao-cap|gia-re)|lien-he|tin-tuc|san-pham|tools)/i', $slug);
            $hasRealConfigOrSku = (bool) preg_match('/((8|12|16|24|32|64)gb|(256|512)gb|1tb|2tb|rtx|gtx|core-i[3579]|core-[3579]|ultra-[579]|ryzen-[3579]|r[3579]-\d{4}|i[3579]-\d{4,5}|[a-z]{1,3}\d{3,4}[a-z0-9]{1,5}-[a-z0-9]{3,8})/i', $slug);
            $pathMatched = (substr($rawPath, -4) === '.htm' && $startsLaptop && !$isCatOrPost && $hasRealConfigOrSku && strlen($slug) >= 20 && strlen($slug) <= 135);
        } else {
            // mega.com.vn, anphatpc.com.vn, phucanh.vn, laptopworld.vn, ankhang.vn, hacom.vn, phanquang.com.vn
            $pathMatched = (bool) preg_match('/^(laptop|may-tinh-xach-tay|macbook|apple-macbook|microsoft-surface|surface-laptop|surface-pro)-/i', $rawPath);
        }

        if (!$pathMatched) {
            return ['ok' => false, 'slug' => $slug, 'brand' => '', 'reason' => 'path_pattern_mismatch'];
        }

        // 4. Bắt buộc có THƯƠNG HIỆU trong slug
        $brand = self::detectBrand($slug);
        if ($brand === '') {
            return ['ok' => false, 'slug' => $slug, 'brand' => '', 'reason' => 'no_brand_in_slug'];
        }

        return ['ok' => true, 'slug' => $slug, 'brand' => $brand, 'reason' => 'ok'];
    }

    /**
     * Kiểm tra tên sản phẩm bóc từ trang chi tiết/tìm kiếm có phải LAPTOP MỚI không.
     */
    public static function isNewLaptopTitle($title)
    {
        $title = trim((string) $title);
        if ($title === '') {
            return true; // chưa có title thì dựa vào URL
        }
        // Loại máy cũ / trưng bày / outlet / newref
        if (preg_match('/\b(laptop\s*cũ|máy\s*cũ|hàng\s*cũ|cũ\s*đẹp|cũ\s*giá|like\s*new|likenew|99%|98%|97%|95%|đã\s*qua\s*sử\s*dụng|trưng\s*bày|open\s*box|refurbished|newref|outlet|cpo|thanh\s*lý|secondhand)\b/iu', $title)) {
            return false;
        }
        // Loại phụ kiện / linh kiện / tivi / camera / router / máy lọc không khí / điện thoại / tablet
        if (preg_match('/^\s*(balo|túi\s*chống\s*sốc|túi\s*xách|sạc\s*laptop|bộ\s*sạc|pin\s*laptop|ram\s*laptop|ổ\s*cứng|đế\s*tản\s*nhiệt|giá\s*đỡ|chuột|bàn\s*phím|tai\s*nghe|màn\s*hình|máy\s*in|phần\s*mềm|gói\s*bảo\s*hành|dock|cáp\s*chuyển|khay\s*đặt|caddy\s*bay|tivi|smart\s*tv|camera|router|lõi\s*lọc|máy\s*lọc|loa\s*bluetooth|điện\s*thoại|máy\s*tính\s*bảng|ipad|iphone|apple\s*watch|airpods|imac|mac\s*mini|ghế|bàn\s*gaming)\b/iu', $title)) {
            return false;
        }
        if (preg_match('/\b(tivi|google\s*tv|qled|camera\s*ip|máy\s*lọc\s*không\s*khí|air\s*purifier|lõi\s*lọc|router\s*wifi|loa\s*bluetooth|robot\s*hút\s*bụi|tủ\s*lạnh|máy\s*giặt)\b/iu', $title)) {
            return false;
        }
        return true;
    }

    /**
     * Phát hiện sản phẩm đời quá cũ/ngừng kinh doanh (chỉ dùng để lọc danh sách ĐỀ XUẤT tạo mới crawl_new_laptops,
     * KHÔNG dùng để bỏ qua khi khớp mã đã có sẵn trong configs của Thanh Hương).
     */
    public static function isLegacyDiscontinued($slug, $lastmod = null, $maxAgeMonths = 18)
    {
        if ($maxAgeMonths > 0 && !empty($lastmod)) {
            $ts = strtotime((string) $lastmod);
            if ($ts && $ts < strtotime("-{$maxAgeMonths} months")) {
                return true;
            }
        }

        $s = strtolower((string) $slug);
        // CPU/GPU hoặc năm phát hành đời quá cũ (2015..2022, Gen 6..11, MSI 9s/10s/11s, GTX 9xx/10xx/16xx, MX1xx..3xx, Ryzen 2xxx..4xxx, AnPhat _id cũ)
        if (preg_match('/(^|[-_])(201[5-9]|202[0-2]|gen-?(6|7|8|9|10|11)(?:th)?|i[3579]-[456789]\d{3}|i[3579]-10\d{2,3}|i[3579]-11\d{2,3}|(9|10|11)s[cdemr][a-z]{0,2}|gtx-?(9|10|16)\d{2}|mx[123]\d{2}|ryzen-[3579]-[234]\d{3}|r[3579]-[234]\d{3}|_id\d{4,5})([-_]|$)/i', $s)) {
            return true;
        }

        return false;
    }

    /**
     * Trích xuất mã SKU có khả năng cao nhất từ slug URL hoặc tên sản phẩm.
     */
    public static function extractSkuCandidate($slug, $title = '', $brand = '')
    {
        // 1. Ưu tiên mã nằm trong dấu ngoặc đơn ở cuối/giữa tên SP: VD "Laptop ASUS ... (P1403CVAY-516D4-50W)" hoặc "(83HD005JVN)"
        if ($title !== '' && preg_match_all('/\(([A-Z0-9][A-Z0-9\-\.\/]{4,24})\)/i', $title, $pm)) {
            foreach ($pm[1] as $cand) {
                $clean = strtoupper(trim($cand));
                if (self::isPlausibleSkuToken($clean)) {
                    return $clean;
                }
            }
        }

        $baseSlug = basename(self::extractPathSlug($slug));
        $baseSlug = preg_replace('/_id\d+$/i', '', $baseSlug);

        // 2. Các pattern SKU đặc trưng của từng hãng trong slug
        $patterns = [
            // Lenovo: 83HD005JVN, 21T9001YVA, 82AU004XVN
            '/\b((?:8[1234]|2[012])[a-z0-9]{8})\b/i',
            // ASUS: P1403CVAY-516D4-50W, X1404VA-EB2372W, FX607VJR-TU328W, B3405CAA-LY0763W, UX3405MA-PP151W
            '/\b([a-z]{1,3}\d{3,4}[a-z0-9]{1,5}-[a-z0-9]{4,8}(?:-[a-z0-9]{2,4})?)\b/i',
            // Acer: A715-59G-53RH, AL15-410P-R1W8, ANV15-52-74UM, AG15-72P-776J, AL14-53M-53E8, SFA14-I31-55NR, NH.Q8DSV.003
            '/\b((?:nx|nh)[\.\-][a-z0-9]{5}[\.\-]\d{3})\b/i',
            '/\b([a-z]{1,4}\d{2,3}-[a-z0-9]{2,4}-[a-z0-9]{4})\b/i',
            // MSI: A13VEK-2410VN, A2XWHG-010VN, C7M-221VN, 13VF-050VN
            '/\b([a-z0-9]{3,7}-\d{3,4}vn)\b/i',
            // HP: D9CP7AT, C40JJAT, DT1L0AT, D85ZNAT, 9T9K5PA, A19C8PA
            '/\b([a-z0-9]{5,7}(?:pa|at|av|ua))\b/i',
            // Dell: D15261-D15C5765W1, DC16250-71076092, PV14261-315-8512W, 71076092 (không nhận phần sau là intel/core/ultra/ryzen/amd/2025/2026)
            '/\b((?:dc|d|pv|db|l|p|i|v)\d{4,5}-(?!intel|core|ultra|ryzen|amd|plus|pro|touch|202[0-9]|i[3579]\b|r[3579]\b)[a-z0-9]{5,12})\b/i',
            '/\b(71\d{6}|70\d{6})\b/i',
            // Apple: MPHG3SA-A, MRX33SA-A, MXCR3SA-A, MC7X4SA-A
            '/\b(m[a-z0-9]{4}(?:sa|ll|zp)[-\/]?a?)\b/i',
        ];

        foreach ($patterns as $pat) {
            if (preg_match($pat, $baseSlug, $m)) {
                $cand = strtoupper($m[1]);
                if (self::isPlausibleSkuToken($cand)) {
                    return $cand;
                }
            }
        }

        // 3. Fallback: token cuối slug nếu vừa có chữ vừa có số, dài >= 6 ký tự và không phải spec/màu
        $parts = array_values(array_filter(explode('-', $baseSlug)));
        for ($i = count($parts) - 1; $i >= max(0, count($parts) - 3); $i--) {
            $tok = strtoupper($parts[$i]);
            if (strlen($tok) >= 6 && self::isPlausibleSkuToken($tok)) {
                return $tok;
            }
        }

        return '';
    }

    /**
     * Loại các token thông số/màu sắc không phải mã SKU (16GB, RTX4050, WIN11, I513420H...).
     */
    public static function isPlausibleSkuToken($token)
    {
        $t = strtoupper(trim((string) $token));
        $plain = preg_replace('/[^A-Z0-9]/', '', $t);
        if (strlen($plain) < 5 || strlen($plain) > 26) {
            return false;
        }
        // Phải có ít nhất 1 chữ số (mã laptop luôn chứa số)
        if (!preg_match('/\d/', $plain)) {
            return false;
        }
        // Loại token chỉ có thông số phần cứng phổ thông
        if (preg_match('/^(DDR[45]|LPDDR[45]X?|\d+GB|\d+TB|\d+HZ|\d+W|RTX\d{4}|GTX\d{4}|WIN1[01]|WINDOWS1[01]|CORE[3579]|ULTRA[579]|RYZEN[3579]|I[3579]\d{4,5}[A-Z]{0,2}|R[3579]\d{4}[A-Z]{0,2}|FHD\d*|QHD\d*|WUXGA|WQXGA|OLED\d*|IPS\d*|TOUCH|SILVER|BLACK|GREY|GRAY|WHITE|BLUE|PINK|GOLD|GREEN|202[0-9]|LT[A-Z]{2}\d{3,4})$/i', $plain)) {
            return false;
        }
        return true;
    }

    /**
     * Nạp toàn bộ danh sách configs Laptop hiện có của Thanh Hương vào chỉ mục RAM để khớp tốc độ cao.
     * Lưu ý: Nạp tất cả product type='laptop' (kể cả vừa mới tạo chưa chạy parameter:sync-smart)
     * để khi admin vừa tạo SP mới là tự động khớp & chuyển bảng ngay.
     */
    public static function loadExistingConfigIndex($onlyLaptopMoi = false)
    {
        $query = Config::with(['color.product.promotion', 'color.product.gift'])
            ->whereNotNull('masanpham')
            ->where('masanpham', '!=', '')
            ->whereRaw('CHAR_LENGTH(TRIM(masanpham)) >= 5')
            ->whereHas('color.product', function ($q) use ($onlyLaptopMoi) {
                $q->where('type', 'laptop');
                if ($onlyLaptopMoi) {
                    $q->whereHas('parameter', function ($sq) {
                        $sq->where('slug_value', 'laptop-moi');
                    });
                }
            });

        $configs = $query->orderBy('sl_inventory', 'desc')->orderBy('id', 'desc')->get();

        $byBrand = [];
        $byExactCleanSku = [];
        $all = [];

        foreach ($configs as $cfg) {
            $rawSku = trim((string) $cfg->masanpham);
            $stripped = trim(str_ireplace('(Intel)', '', $rawSku));
            $cleanSku = strtolower(preg_replace('/[^a-z0-9]/i', '', $stripped));
            // Chặn tuyệt đối các giá trị rác nhập nhầm vào cột masanpham (vd: '512GB', '16GB', '1TB', 'WIN11', 'CORE5'...)
            if (strlen($cleanSku) < 5 || !self::isPlausibleSkuToken($stripped)) {
                continue;
            }

            $prodName = ($cfg->color && $cfg->color->product) ? (string) $cfg->color->product->name : '';
            $brand = self::detectBrand($prodName . ' ' . (string) $cfg->name);

            $parts = preg_split('/[^a-z0-9]+/i', $stripped, -1, PREG_SPLIT_NO_EMPTY);
            $escaped = array_map(function ($p) {
                return preg_quote($p, '/');
            }, $parts);
            $regex = !empty($escaped)
                ? '/(?<![a-z0-9])' . implode('[\s\-_\.\/]*', $escaped) . '(?![a-z0-9])/i'
                : '';

            $prodObj = ($cfg->color && $cfg->color->product) ? $cfg->color->product : null;
            $thPricing = self::calculateThanhHuongPrice($cfg, $prodObj);

            $entry = [
                'id'           => (int) $cfg->id,
                'masanpham'    => $rawSku,
                'clean_sku'    => $cleanSku,
                'regex'        => $regex,
                'brand'        => $brand,
                'name'         => (string) $cfg->name,
                'sl_inventory' => (int) ($cfg->sl_inventory ?? 0),
                'base_price'   => $thPricing['effective'],
            ];

            $all[] = $entry;
            if (!isset($byExactCleanSku[$cleanSku])) {
                $byExactCleanSku[$cleanSku] = $entry;
            }
            $bucketKey = $brand !== '' ? $brand : '_unknown';
            $byBrand[$bucketKey][] = $entry;
        }

        return [
            'all'        => $all,
            'by_brand'   => $byBrand,
            'by_exact'   => $byExactCleanSku,
            'total'      => count($all),
        ];
    }

    /**
     * Khớp một URL/slug/tên/SKU đối thủ với danh sách configs hiện có của Thanh Hương.
     *
     * @return array|null Entry config khớp nhất (ưu tiên còn tồn kho & SKU dài nhất)
     */
    public static function matchConfig($slug, $title, $detectedSku, $brand, array $configIndex)
    {
        // 1. O(1) lookup theo detected_sku
        if ($detectedSku !== '') {
            $cleanDetected = strtolower(preg_replace('/[^a-z0-9]/i', '', $detectedSku));
            if ($cleanDetected !== '' && isset($configIndex['by_exact'][$cleanDetected])) {
                $hit = $configIndex['by_exact'][$cleanDetected];
                if ($brand === '' || $hit['brand'] === '' || $hit['brand'] === $brand) {
                    return $hit;
                }
            }
        }

        $haystack = trim((string) $slug . ' ' . (string) $title);
        $cleanHaystack = strtolower(preg_replace('/[^a-z0-9]/i', '', $haystack));
        if ($cleanHaystack === '') {
            return null;
        }

        // 2. Gom nhóm ứng viên theo brand (rất nhanh, giảm ~8x số phép so sánh)
        $candidates = [];
        if ($brand !== '' && !empty($configIndex['by_brand'][$brand])) {
            $candidates = $configIndex['by_brand'][$brand];
            if (!empty($configIndex['by_brand']['_unknown'])) {
                $candidates = array_merge($candidates, $configIndex['by_brand']['_unknown']);
            }
        } else {
            $candidates = $configIndex['all'];
        }

        $bestMatch = null;
        $bestScore = -1;

        foreach ($candidates as $cfg) {
            if (strpos($cleanHaystack, $cfg['clean_sku']) === false) {
                continue;
            }
            // Bắt buộc kiểm tra ranh giới ký tự để tránh mã ngắn khớp nhầm vào chuỗi dài hơn
            if ($cfg['regex'] !== '' && !preg_match($cfg['regex'], $haystack)) {
                continue;
            }
            // Điểm ưu tiên: độ dài SKU dài hơn (cụ thể hơn) + ưu tiên tồn kho > 0
            $score = strlen($cfg['clean_sku']) * 10 + ($cfg['sl_inventory'] > 0 ? 5 : 0);
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestMatch = $cfg;
            }
        }

        return $bestMatch;
    }

    /**
     * Đẩy 1 sản phẩm từ crawl_new_laptops (hoặc trực tiếp từ sitemap) vào bảng crawl_products đã tồn tại.
     */
    public static function upsertIntoCrawlProducts(array $configEntry, $domain, $link, $name, $price, $note, Carbon $now)
    {
        $cleanLink = self::normalizeLink($domain, $link);
        if ($cleanLink === '') {
            return 'skipped';
        }

        $price = (int) $price;
        $existing = DB::table('crawl_products')->where('link', $cleanLink)->first();

        if ($existing) {
            $updateData = [
                'config_id'    => $configEntry['id'],
                'masanpham'    => $configEntry['masanpham'],
                'domain'       => $domain,
                'crawl_status' => 1,
                'updated_at'   => $now,
            ];
            if ($name !== '') {
                $updateData['name'] = $name;
            }
            if ($price > 0) {
                $updateData['price'] = $price;
                $history = [];
                if (!empty($existing->old_price)) {
                    $decoded = is_string($existing->old_price) ? json_decode($existing->old_price, true) : $existing->old_price;
                    if (is_array($decoded)) {
                        $history = $decoded;
                    }
                }
                if (empty($history) && (int) $existing->price > 0) {
                    $history[] = [
                        'price' => (int) $existing->price,
                        'date'  => Carbon::parse($existing->created_at ?? $existing->updated_at ?? $now)->timezone('Asia/Ho_Chi_Minh')->format('Y-m-d H:i:s'),
                    ];
                }
                if ((int) $existing->price !== $price) {
                    $history[] = [
                        'price' => $price,
                        'date'  => $now->format('Y-m-d H:i:s'),
                    ];
                }
                if (!empty($history)) {
                    $updateData['old_price'] = json_encode($history, JSON_UNESCAPED_UNICODE);
                }
            }
            if ($note !== '') {
                $updateData['note'] = $note;
            }

            DB::table('crawl_products')->where('id', $existing->id)->update($updateData);
            return 'updated';
        }

        $initHistory = $price > 0
            ? json_encode([['price' => $price, 'date' => $now->format('Y-m-d H:i:s')]], JSON_UNESCAPED_UNICODE)
            : null;

        // Nếu mới chỉ tìm thấy link từ sitemap (chưa có giá), đặt updated_at về ngày hôm qua
        // để bước 2 (crawl:update) lập tức ưu tiên cào giá & tồn kho chi nhánh ở lượt chạy kế tiếp!
        $targetUpdatedAt = $price > 0 ? $now : $now->copy()->subDay();

        DB::table('crawl_products')->insert([
            'config_id'    => $configEntry['id'],
            'masanpham'    => $configEntry['masanpham'],
            'name'         => $name !== '' ? $name : self::humanizeSlug($link),
            'price'        => $price,
            'old_price'    => $initHistory,
            'link'         => $cleanLink,
            'domain'       => $domain,
            'note'         => $note !== '' ? $note : ($price > 0 ? '' : 'Chờ cập nhật giá từ sitemap'),
            'crawl_status' => 1,
            'created_at'   => $now,
            'updated_at'   => $targetUpdatedAt,
        ]);

        return 'inserted';
    }

    /**
     * TỰ ĐỘNG ĐỐI SOÁT & CHUYỂN BẢNG:
     * Quét toàn bộ dòng đang quản lý ở crawl_new_laptops (pending/crawled).
     * Dòng nào đã có masanpham tương ứng trong bảng configs -> tự động chuyển sang crawl_products
     * và cập nhật status = 'promoted' trên crawl_new_laptops.
     */
    public static function reconcileNewLaptops(array $configIndex = null, Carbon $now = null)
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('crawl_new_laptops')) {
            return ['checked' => 0, 'promoted' => 0];
        }

        $now = $now ?: Carbon::now('Asia/Ho_Chi_Minh');
        $configIndex = $configIndex ?: self::loadExistingConfigIndex(false);
        if ($configIndex['total'] === 0) {
            return ['checked' => 0, 'promoted' => 0];
        }

        $checked = 0;
        $promoted = 0;

        DB::table('crawl_new_laptops')
            ->whereIn('status', ['pending', 'crawled'])
            ->orderBy('id', 'asc')
            ->chunkById(500, function ($rows) use ($configIndex, $now, &$checked, &$promoted) {
                foreach ($rows as $row) {
                    $checked++;
                    $matched = self::matchConfig(
                        (string) $row->slug,
                        (string) $row->name,
                        (string) $row->detected_sku,
                        (string) $row->brand,
                        $configIndex
                    );
                    if (!$matched) {
                        continue;
                    }

                    // Kiểm tra an toàn lệch giá quá lớn nếu cả 2 đều đã có giá
                    $cPrice = (int) ($row->price ?? 0);
                    $basePrice = (int) ($matched['base_price'] ?? 0);
                    if ($cPrice > 0 && $cPrice < 5000000) {
                        continue;
                    }
                    if ($cPrice > 0 && $basePrice > 0 && abs($cPrice - $basePrice) > 20000000) {
                        continue;
                    }

                    self::upsertIntoCrawlProducts(
                        $matched,
                        (string) $row->domain,
                        (string) $row->link,
                        (string) ($row->name ?: self::humanizeSlug($row->link)),
                        $cPrice,
                        (string) ($row->note ?? ''),
                        $now
                    );

                    DB::table('crawl_new_laptops')->where('id', $row->id)->update([
                        'status'            => 'promoted',
                        'matched_config_id' => $matched['id'],
                        'matched_masanpham' => $matched['masanpham'],
                        'promoted_at'       => $now,
                        'updated_at'        => $now,
                    ]);
                    $promoted++;
                }
            });

        return ['checked' => $checked, 'promoted' => $promoted];
    }

    /**
     * Tạo tên tạm dễ đọc từ slug URL khi chưa cào trang chi tiết.
     */
    public static function humanizeSlug($urlOrSlug)
    {
        $slug = basename(self::extractPathSlug($urlOrSlug));
        $slug = preg_replace('/_id\d+$/i', '', $slug);
        $text = str_replace(['-', '_'], ' ', $slug);
        $text = preg_replace('/\s+/', ' ', trim($text));
        return ucwords($text);
    }
}
