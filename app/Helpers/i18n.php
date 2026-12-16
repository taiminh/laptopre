<?php

use App\Services\LanguageService;
use Illuminate\Support\Facades\Lang;

if (!function_exists('current_locale')) {
    function current_locale()
    {
        return app()->getLocale() ?: LanguageService::defaultCode();
    }
}

if (!function_exists('default_locale')) {
    function default_locale()
    {
        return LanguageService::defaultCode();
    }
}

if (!function_exists('is_default_locale')) {
    function is_default_locale($locale = null)
    {
        $loc = $locale ?: current_locale();
        return $loc === default_locale();
    }
}

if (!function_exists('active_languages')) {
    function active_languages()
    {
        return LanguageService::active();
    }
}

if (!function_exists('ui')) {
    /**
     * Lấy chuỗi dịch UI ngoài Blade từ resources/lang/{locale}/*.php (OPcache, 0 DB query).
     * Tự động fallback về bản dịch tiếng Việt hoặc $fallback truyền vào nếu key chưa tồn tại.
     */
    function ui($key, $fallback = null, array $replace = [], $locale = null)
    {
        $loc = $locale ?: current_locale();
        if (Lang::has($key, $loc)) {
            $val = Lang::get($key, $replace, $loc);
            if (is_string($val) && $val !== '') {
                return $val;
            }
        }

        $defaultLoc = default_locale();
        if ($loc !== $defaultLoc && Lang::has($key, $defaultLoc)) {
            $val = Lang::get($key, $replace, $defaultLoc);
            if (is_string($val) && $val !== '') {
                return $val;
            }
        }

        return $fallback !== null ? $fallback : $key;
    }
}

if (!function_exists('is_localizable_path')) {
    /**
     * Kiểm tra đường dẫn nội bộ có nên gắn tiền tố /{locale} hay giữ nguyên (admin/api/static/cart/checkout/auth).
     */
    function is_localizable_path($cleanPath)
    {
        $cleanPath = ltrim((string) $cleanPath, '/');
        if ($cleanPath === '') {
            return true;
        }

        $qPos = strpos($cleanPath, '?');
        if ($qPos !== false) {
            $cleanPath = substr($cleanPath, 0, $qPos);
        }
        $hPos = strpos($cleanPath, '#');
        if ($hPos !== false) {
            $cleanPath = substr($cleanPath, 0, $hPos);
        }
        $cleanPath = ltrim($cleanPath, '/');
        if ($cleanPath === '') {
            return true;
        }

        $lower = strtolower($cleanPath);

        if (strpos($lower, 'crawl-') === 0) {
            return false;
        }

        $excludedPrefixes = [
            'admin', 'api', 'ajax', 'upload', 'storage', 'templates', 'public',
            'css', 'js', 'images', 'fonts', 'vendor', 'laravel-filemanager',
            'cart', 'order', 'order-success', 'login', 'logout', 'auth',
            'tracking', 'get-district', 'get-ward', 'b2b-corporate-sales',
            'laptopre/xoa-lich-su', 'vnpay', 'san-pham-da-xem',
        ];

        foreach ($excludedPrefixes as $prefix) {
            if ($lower === $prefix || strpos($lower, $prefix . '/') === 0) {
                return false;
            }
        }

        $ext = strtolower(pathinfo($lower, PATHINFO_EXTENSION));
        if ($ext !== '') {
            $staticExts = [
                'jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico', 'css', 'js',
                'pdf', 'xml', 'zip', 'rar', '7z', 'doc', 'docx', 'xls', 'xlsx',
                'ppt', 'pptx', 'mp4', 'webm', 'mp3', 'txt', 'json',
            ];
            if (in_array($ext, $staticExts, true)) {
                return false;
            }
        }

        return true;
    }
}

if (!function_exists('is_same_site_host')) {
    /**
     * Kiểm tra host tuyệt đối có thuộc cùng website hiện tại hay không.
     */
    function is_same_site_host($host)
    {
        $host = strtolower(trim((string) $host));
        if ($host === '') {
            return false;
        }

        $knownHosts = ['laptopre.vn', 'www.laptopre.vn', 'winshop.vn', 'www.winshop.vn'];

        if (function_exists('request') && request()) {
            $reqHost = strtolower((string) request()->getHost());
            if ($reqHost !== '' && !in_array($reqHost, $knownHosts, true)) {
                $knownHosts[] = $reqHost;
            }
        }

        $appUrlHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
        if ($appUrlHost !== '' && !in_array($appUrlHost, $knownHosts, true)) {
            $knownHosts[] = $appUrlHost;
        }

        return in_array($host, $knownHosts, true);
    }
}

if (!function_exists('locale_url')) {
    /**
     * Tạo URL có gắn tiền tố ngôn ngữ cho ngôn ngữ phụ (/en/...), giữ URL gốc cho tiếng Việt (/).
     * Hỗ trợ cả đường dẫn tương đối lẫn URL tuyệt đối cùng domain (route(), url(), link trong bài viết).
     */
    function locale_url($path = '/', $locale = null)
    {
        $loc = $locale ?: current_locale();
        $defaultLoc = default_locale();
        $raw = (string) $path;
        $trimmed = trim($raw);

        if ($trimmed === '') {
            $trimmed = '/';
        }

        if (strpos($trimmed, '#') === 0 || preg_match('#^(javascript|mailto|tel|sms|data):#i', $trimmed)) {
            return $raw;
        }

        $nonDefault = LanguageService::nonDefaultActiveCodes();

        if (preg_match('#^https?://#i', $trimmed)) {
            $parts = parse_url($trimmed);
            if (!is_array($parts) || empty($parts['host']) || !is_same_site_host($parts['host'])) {
                return $raw;
            }

            $cleanPath = ltrim((string) ($parts['path'] ?? ''), '/');
            foreach ($nonDefault as $code) {
                if ($cleanPath === $code) {
                    $cleanPath = '';
                    break;
                }
                if (strpos($cleanPath, $code . '/') === 0) {
                    $cleanPath = substr($cleanPath, strlen($code) + 1);
                    break;
                }
            }

            $query = isset($parts['query']) && $parts['query'] !== '' ? '?' . $parts['query'] : '';
            $frag = isset($parts['fragment']) && $parts['fragment'] !== '' ? '#' . $parts['fragment'] : '';
            $origin = strtolower($parts['scheme']) . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');

            if (!is_localizable_path($cleanPath)) {
                return $origin . '/' . $cleanPath . $query . $frag;
            }

            $localizedPath = ($loc === $defaultLoc)
                ? '/' . $cleanPath
                : '/' . $loc . ($cleanPath !== '' ? '/' . $cleanPath : '');

            return $origin . $localizedPath . $query . $frag;
        }

        $frag = '';
        $hashPos = strpos($trimmed, '#');
        if ($hashPos !== false) {
            $frag = substr($trimmed, $hashPos);
            $trimmed = substr($trimmed, 0, $hashPos);
        }

        $query = '';
        $qPos = strpos($trimmed, '?');
        if ($qPos !== false) {
            $query = substr($trimmed, $qPos);
            $trimmed = substr($trimmed, 0, $qPos);
        }

        $cleanPath = ltrim($trimmed, '/');

        // Xóa tiền tố ngôn ngữ cũ nếu $path đã có sẵn
        foreach ($nonDefault as $code) {
            if ($cleanPath === $code) {
                $cleanPath = '';
                break;
            }
            if (strpos($cleanPath, $code . '/') === 0) {
                $cleanPath = substr($cleanPath, strlen($code) + 1);
                break;
            }
        }

        if (!is_localizable_path($cleanPath)) {
            return url('/' . $cleanPath) . $query . $frag;
        }

        if ($loc === $defaultLoc) {
            return url('/' . $cleanPath) . $query . $frag;
        }

        return url('/' . $loc . ($cleanPath !== '' ? '/' . $cleanPath : '')) . $query . $frag;
    }
}

if (!function_exists('localize_html_links')) {
    /**
     * Tự động gắn tiền tố /{locale} cho các thẻ <a href="..."> nội bộ trong HTML (bài viết blog, policy, mô tả SP...)
     * mà vẫn giữ nguyên link ngoài, link tài nguyên tĩnh, link giỏ hàng/admin và nút chuyển ngôn ngữ.
     */
    function localize_html_links($html, $locale = null)
    {
        if (!is_string($html) || $html === '') {
            return $html;
        }

        $loc = $locale ?: current_locale();
        if (is_default_locale($loc)) {
            return $html;
        }

        $nonDefault = LanguageService::nonDefaultActiveCodes();

        $updated = preg_replace_callback('/<a\b([^>]*?)>/is', function ($m) use ($loc, $nonDefault) {
            $fullTag = $m[0];
            $attrs = $m[1];

            if (
                stripos($attrs, 'data-no-localize') !== false
                || stripos($attrs, 'hreflang=') !== false
                || stripos($attrs, 'th-lang-item') !== false
                || stripos($attrs, 'th-mob-drawer-lang') !== false
                || stripos($attrs, 'th-mob-lang-flag') !== false
            ) {
                return $fullTag;
            }

            if (!preg_match('/(\bhref\s*=\s*)(["\'])([^"\']*)\2/i', $attrs, $hm)) {
                return $fullTag;
            }

            $rawAttrVal = $hm[3];
            $rawHref = trim(html_entity_decode($rawAttrVal, ENT_QUOTES, 'UTF-8'));

            if (
                $rawHref === ''
                || strpos($rawHref, '#') === 0
                || strpos($rawHref, '//') === 0
                || preg_match('#^(javascript|mailto|tel|sms|data):#i', $rawHref)
            ) {
                return $fullTag;
            }

            $newHref = null;

            if (strpos($rawHref, '/') === 0) {
                $pathPart = $rawHref;
                $suffix = '';

                $qPos = strpos($pathPart, '?');
                $hPos = strpos($pathPart, '#');
                $cutPos = false;
                if ($qPos !== false && $hPos !== false) {
                    $cutPos = min($qPos, $hPos);
                } elseif ($qPos !== false) {
                    $cutPos = $qPos;
                } elseif ($hPos !== false) {
                    $cutPos = $hPos;
                }

                if ($cutPos !== false) {
                    $suffix = substr($pathPart, $cutPos);
                    $pathPart = substr($pathPart, 0, $cutPos);
                }

                $clean = ltrim($pathPart, '/');
                foreach ($nonDefault as $code) {
                    if ($clean === $code || strpos($clean, $code . '/') === 0) {
                        return $fullTag;
                    }
                }

                if (!is_localizable_path($clean)) {
                    return $fullTag;
                }

                $newHref = '/' . $loc . ($clean !== '' ? '/' . $clean : '') . $suffix;
            } elseif (preg_match('#^https?://#i', $rawHref)) {
                $parts = parse_url($rawHref);
                if (!is_array($parts) || empty($parts['host']) || !is_same_site_host($parts['host'])) {
                    return $fullTag;
                }

                $clean = ltrim((string) ($parts['path'] ?? ''), '/');
                foreach ($nonDefault as $code) {
                    if ($clean === $code || strpos($clean, $code . '/') === 0) {
                        return $fullTag;
                    }
                }

                if (!is_localizable_path($clean)) {
                    return $fullTag;
                }

                $query = isset($parts['query']) && $parts['query'] !== '' ? '?' . $parts['query'] : '';
                $frag = isset($parts['fragment']) && $parts['fragment'] !== '' ? '#' . $parts['fragment'] : '';
                $origin = strtolower($parts['scheme']) . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');

                $newHref = $origin . '/' . $loc . ($clean !== '' ? '/' . $clean : '') . $query . $frag;
            }

            if ($newHref === null) {
                return $fullTag;
            }

            $escapedHref = htmlspecialchars($newHref, ENT_QUOTES, 'UTF-8');
            $quote = $hm[2];
            $replacedAttrs = str_replace($hm[0], $hm[1] . $quote . $escapedHref . $quote, $attrs);

            return '<a' . $replacedAttrs . '>';
        }, $html);

        return is_string($updated) ? $updated : $html;
    }
}

if (!function_exists('switch_locale_url')) {
    /**
     * Sinh URL chuyển đổi ngôn ngữ giữ nguyên trang hiện tại + query string (phục vụ Language Switcher & hreflang).
     */
    function switch_locale_url($targetLocale)
    {
        $request = request();
        $path = ltrim($request->path(), '/');

        if ($path === '/') {
            $path = '';
        }

        // Bóc tiền tố ngôn ngữ hiện tại nếu có
        $nonDefault = LanguageService::nonDefaultActiveCodes();
        foreach ($nonDefault as $code) {
            if ($path === $code) {
                $path = '';
                break;
            }
            if (strpos($path, $code . '/') === 0) {
                $path = substr($path, strlen($code) + 1);
                break;
            }
        }

        // Hỗ trợ riêng cặp trang B2B cũ /b2b-corporate-sales <-> /ban-hang-doanh-nghiep
        if ($path === 'b2b-corporate-sales') {
            $path = 'ban-hang-doanh-nghiep';
        }

        $url = locale_url('/' . $path, $targetLocale);
        $query = $request->except(['lang']);
        if (!empty($query)) {
            $url .= '?' . http_build_query($query);
        }

        return $url;
    }
}

if (!function_exists('th_param_label')) {
    /**
     * Dịch nhanh tên nhóm thuộc tính & giá trị chip lọc ($param->tr('name'), $need->tr('value'), $child->tr('value'))
     * sang tiếng Anh khi entity_translations chưa có bản ghi cho bảng parameters.
     */
    function th_param_label($rawValue, $slugValue = null)
    {
        $val = trim((string) $rawValue);
        if ($val === '' || is_default_locale()) {
            return $rawValue;
        }

        $slug = strtolower(trim((string) $slugValue));
        static $bySlug = [
            'sinh-vien'             => 'Student',
            'may-ao'                => 'Virtual Machine',
            'van-phong'             => 'Office',
            'do-hoa-ky-thuat'       => 'Graphics & Engineering',
            'doanh-nghiep'          => 'Business',
            'choi-game'             => 'Gaming',
            'van-phong-hoc-tap'     => 'Office & Study',
            'thiet-ke-do-hoa'       => 'Graphic Design',
            'lap-trinh'             => 'Programming',
            'may-chu-server'        => 'Server',
            'nhu-cau'               => 'Use Case',
            'gia'                   => 'Price',
            'hang-san-xuat'         => 'Brand',
            'cpu'                   => 'Processor (CPU)',
            'vi-xu-ly'              => 'Processor (CPU)',
            'bo-xu-ly'              => 'Processor (CPU)',
            'o-cung'                => 'Storage (SSD)',
            'man-hinh'              => 'Display',
            'card-do-hoa'           => 'Graphics Card',
            'trong-luong'           => 'Weight',
            'tinh-trang'            => 'Condition',
            'tan-so-quet'           => 'Refresh Rate',
            'do-phan-giai'          => 'Resolution',
            'tinh-nang-dac-biet'    => 'Special Features',
            'tinh-nang-khac'        => 'Other Features',
            'cam-ung'               => 'Touchscreen',
            'pin'                   => 'Battery',
            'xuat-xu'               => 'Origin',
            'chat-lieu'             => 'Chassis Material',
            'he-dieu-hanh'          => 'OS',
            'laptop-cu-re-hon-toi-70'=> 'Pre-Owned Laptops',
            'moi-100'               => '100% Brand New',
            'cu-99'                 => '99% Pre-Owned',
        ];
        if ($slug !== '' && isset($bySlug[$slug])) {
            return $bySlug[$slug];
        }

        $lower = mb_strtolower($val, 'UTF-8');
        static $byText = [
            'sinh viên'             => 'Student',
            'máy ảo'                => 'Virtual Machine',
            'văn phòng'             => 'Office',
            'đồ họa - kỹ thuật'     => 'Graphics & Engineering',
            'đồ họa kỹ thuật'       => 'Graphics & Engineering',
            'doanh nghiệp'          => 'Business',
            'chơi game'             => 'Gaming',
            'văn phòng - học tập'   => 'Office & Study',
            'thiết kế - đồ họa'     => 'Graphic Design',
            'lập trình'             => 'Programming',
            'máy chủ server'        => 'Server',
            'nhu cầu'               => 'Use Case',
            'nhu cầu sử dụng'       => 'Use Case',
            'mức giá'               => 'Price',
            'giá'                   => 'Price',
            'khoảng giá'            => 'Price Range',
            'hãng sản xuất'         => 'Brand',
            'thương hiệu'           => 'Brand',
            'bộ xử lý'              => 'Processor (CPU)',
            'vi xử lý'              => 'Processor (CPU)',
            'ổ cứng'                => 'Storage (SSD)',
            'màn hình'              => 'Display',
            'kích thước màn hình'   => 'Screen Size',
            'độ phân giải'          => 'Resolution',
            'tần số quét'           => 'Refresh Rate',
            'card đồ họa'           => 'Graphics Card',
            'trọng lượng'           => 'Weight',
            'tình trạng'            => 'Condition',
            'tình trạng máy'        => 'Condition',
            'tính năng đặc biệt'    => 'Special Features',
            'tính năng khác'        => 'Other Features',
            'cảm ứng'               => 'Touchscreen',
            'không cảm ứng'         => 'Non-Touch',
            'có cảm ứng'            => 'Touchscreen',
            'xuất xứ'               => 'Origin',
            'chất liệu'             => 'Chassis Material',
            'hệ điều hành'          => 'OS',
            'màu sắc'               => 'Color',
            'cổng kết nối'          => 'Ports',
            'bảo hành'              => 'Warranty',
            'chính hãng'            => 'Official',
            'nhập khẩu'             => 'Imported',
            'mới 100%'              => '100% Brand New',
            'mới nguyên seal'       => 'Factory Sealed',
            'cũ 99%'                => '99% Pre-Owned',
            'likenew 99%'           => '99% Like-New',
        ];
        if (isset($byText[$lower])) {
            return $byText[$lower];
        }

        $translated = $val;
        $translated = preg_replace('/\bDưới\s+([0-9.,]+)\s*triệu\b/iu', 'Under $1M', $translated);
        $translated = preg_replace('/\bTrên\s+([0-9.,]+)\s*triệu\b/iu', 'Over $1M', $translated);
        $translated = preg_replace('/\bTừ\s+([0-9.,]+)\s*(?:-|đến)\s*([0-9.,]+)\s*triệu\b/iu', '$1M – $2M', $translated);
        $translated = preg_replace('/\b([0-9.,]+)\s*-\s*([0-9.,]+)\s*triệu\b/iu', '$1M – $2M', $translated);
        $translated = preg_replace('/\bNhẹ dưới\s+([0-9.,]+)\s*kg\b/iu', 'Under $1 kg', $translated);
        $translated = preg_replace('/\b([0-9.,]+)\s*-\s*([0-9.,]+)\s*kg\b/iu', '$1 – $2 kg', $translated);
        $translated = preg_replace('/\bCảm ứng\b/iu', 'Touchscreen', $translated);
        $translated = preg_replace('/\bVăn phòng\b/iu', 'Office', $translated);
        $translated = preg_replace('/\bĐồ họa\b/iu', 'Graphics', $translated);
        $translated = preg_replace('/\bMỏng nhẹ\b/iu', 'Thin & Light', $translated);
        $translated = preg_replace('/\bChính hãng\b/iu', 'Official', $translated);
        $translated = preg_replace('/\bNhập khẩu\b/iu', 'Imported', $translated);
        return $translated;
    }
}
