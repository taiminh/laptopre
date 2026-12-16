<?php

namespace App\Support;

/**
 * Hỗ trợ hiển thị ảnh riêng cho Mobile (khi có) và tự động fallback về ảnh Desktop (khi chưa upload Mobile).
 * Áp dụng cho toàn bộ Banner / Slide (settings, category_pictures) và hình ảnh trong bài viết Policy.
 */
class ResponsiveImageHelper
{
    const MOBILE_MEDIA_QUERY = '(max-width: 767.98px)';

    /**
     * Chuẩn hóa key URL ảnh (bỏ domain nếu là link nội bộ, chuẩn hóa slash) để tra cứu map ổn định.
     *
     * @param  string|null  $url
     * @return string
     */
    public static function normalizeImgKey($url)
    {
        $u = str_replace('\\', '/', trim((string) $url));
        if ($u === '') {
            return '';
        }

        if (preg_match('#^https?://#i', $u)) {
            $parsed = @parse_url($u);
            if ($parsed && !empty($parsed['path'])) {
                $path = '/' . ltrim((string) $parsed['path'], '/');
                if (strpos($path, '/upload/') === 0 || strpos($path, '/templates/') === 0) {
                    return $path;
                }
            }
            return $u;
        }

        return '/' . ltrim($u, '/');
    }

    /**
     * Trích xuất danh sách URL ảnh duy nhất từ HTML bài viết (giữ nguyên thứ tự xuất hiện).
     *
     * @param  string|null  $html
     * @return array
     */
    public static function extractImageUrls($html)
    {
        $html = (string) $html;
        if (trim($html) === '') {
            return [];
        }

        $urls = [];
        $seen = [];

        if (preg_match_all('/<img\b[^>]*>/i', $html, $imgTags)) {
            foreach ($imgTags[0] as $tag) {
                $src = self::extractAttr($tag, 'src') ?: self::extractAttr($tag, 'data-src');
                if ($src === '') {
                    continue;
                }
                $key = self::normalizeImgKey($src);
                if (!isset($seen[$key])) {
                    $seen[$key] = true;
                    $urls[] = $src;
                }
            }
        }

        return $urls;
    }

    /**
     * Render thẻ banner (<picture> nếu có ảnh mobile riêng, fallback <img> thông thường nếu không có).
     *
     * @param  string|null  $desktopSrc
     * @param  string|null  $mobileSrc
     * @param  array        $opts
     * @return string
     */
    public static function renderBanner($desktopSrc, $mobileSrc = null, array $opts = [])
    {
        $desktop = trim((string) $desktopSrc);
        if ($desktop === '') {
            return '';
        }

        $mobile = trim((string) $mobileSrc);
        if ($mobile === '' || self::normalizeImgKey($mobile) === self::normalizeImgKey($desktop)) {
            $autoMobile = self::resolveMobileAsset($desktop);
            if ($autoMobile !== '' && self::normalizeImgKey($autoMobile) !== self::normalizeImgKey($desktop)) {
                $mobile = $autoMobile;
            }
        }
        $alt = htmlspecialchars((string) ($opts['alt'] ?? 'Banner'), ENT_QUOTES, 'UTF-8');
        $class = trim((string) ($opts['class'] ?? ''));
        $style = trim((string) ($opts['style'] ?? ''));
        $width = isset($opts['width']) && $opts['width'] !== '' ? ' width="' . htmlspecialchars((string) $opts['width'], ENT_QUOTES, 'UTF-8') . '"' : '';
        $height = isset($opts['height']) && $opts['height'] !== '' ? ' height="' . htmlspecialchars((string) $opts['height'], ENT_QUOTES, 'UTF-8') . '"' : '';
        $loading = !empty($opts['lazy']) ? 'loading="lazy"' : '';
        $decoding = isset($opts['decoding']) ? ' decoding="' . htmlspecialchars((string) $opts['decoding'], ENT_QUOTES, 'UTF-8') . '"' : '';

        $attrs = '';
        if ($class !== '') {
            $attrs .= ' class="' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '"';
        }
        if ($style !== '') {
            $attrs .= ' style="' . htmlspecialchars($style, ENT_QUOTES, 'UTF-8') . '"';
        }
        $attrs .= $width . $height;
        if ($loading !== '') {
            $attrs .= ' ' . $loading;
        }
        $attrs .= $decoding;

        $imgTag = '<img src="' . htmlspecialchars($desktop, ENT_QUOTES, 'UTF-8') . '" alt="' . $alt . '"' . $attrs . '>';

        if ($mobile !== '' && self::normalizeImgKey($mobile) !== self::normalizeImgKey($desktop)) {
            return '<picture class="th-responsive-picture" style="display:block;width:100%;margin:0;">'
                . '<source media="' . self::MOBILE_MEDIA_QUERY . '" srcset="' . htmlspecialchars($mobile, ENT_QUOTES, 'UTF-8') . '">'
                . $imgTag
                . '</picture>';
        }

        return $imgTag;
    }

    /**
     * Bọc các thẻ <img> trong nội dung Policy bằng <picture> nếu có ảnh mobile tương ứng
     * (từ map `mobile_images_map` của bài viết hoặc thuộc tính `data-mobile-src` trên thẻ img).
     * Nếu ảnh chưa có bản mobile riêng, giữ nguyên <img> Desktop bình thường.
     *
     * @param  string|null  $html
     * @param  array        $mobileImagesMap
     * @return string
     */
    public static function applyPolicyMobileImages($html, array $mobileImagesMap = [])
    {
        $html = (string) $html;
        if (trim($html) === '' || stripos($html, '<img') === false) {
            return $html;
        }

        // Chuẩn hóa map để tra cứu theo cả URL gốc lẫn đường dẫn chuẩn hóa
        $normalizedMap = [];
        foreach ($mobileImagesMap as $k => $v) {
            $val = trim((string) $v);
            if ($val === '') {
                continue;
            }
            $normalizedMap[trim((string) $k)] = $val;
            $normKey = self::normalizeImgKey($k);
            if ($normKey !== '') {
                $normalizedMap[$normKey] = $val;
            }
        }

        // Bỏ qua các thẻ <picture>...</picture> đã có sẵn để không bọc lồng nhau
        $protected = [];
        $work = preg_replace_callback('/<picture\b[^>]*>[\s\S]*?<\/picture>/i', function ($m) use (&$protected) {
            $token = '___TH_PICTURE_KEEP_' . count($protected) . '___';
            $protected[$token] = $m[0];
            return $token;
        }, $html);

        $work = preg_replace_callback('/<img\b[^>]*>/i', function ($m) use ($normalizedMap) {
            $imgTag = $m[0];
            $src = self::extractAttr($imgTag, 'src');
            if ($src === '') {
                return $imgTag;
            }

            $mobileSrc = self::extractAttr($imgTag, 'data-mobile-src');
            if ($mobileSrc === '') {
                $normSrc = self::normalizeImgKey($src);
                $mobileSrc = $normalizedMap[$src] ?? ($normalizedMap[$normSrc] ?? '');
            }

            if ($mobileSrc === '') {
                return $imgTag;
            }

            return '<picture class="th-policy-picture">'
                . '<source media="' . self::MOBILE_MEDIA_QUERY . '" srcset="' . htmlspecialchars($mobileSrc, ENT_QUOTES, 'UTF-8') . '">'
                . $imgTag
                . '</picture>';
        }, $work);

        if (!empty($protected)) {
            $work = strtr($work, $protected);
        }

        return $work;
    }

    /**
     * Trả về đường dẫn biến thể tiếng Anh (`-en.<ext>`) nếu tồn tại trên đĩa khi `$isEn = true`.
     *
     * @param  string|null  $path
     * @param  bool         $isEn
     * @return string
     */
    public static function resolveLocaleAsset($path, bool $isEn): string
    {
        $clean = str_replace('\\', '/', trim((string) $path));
        if ($clean === '' || !$isEn) {
            return $clean;
        }
        $noQuery = strtok($clean, '?');
        $query = strpos($clean, '?') !== false ? substr($clean, strpos($clean, '?')) : '';
        if (preg_match('#^(/.+?)(?:-en)?(\.[a-z0-9]{2,5})$#i', $noQuery, $m)) {
            $candidate = $m[1] . '-en' . $m[2];
            if (is_file(public_path(ltrim($candidate, '/')))) {
                return $candidate . $query;
            }
        }
        return $clean;
    }

    /**
     * Chọn banner đáy trang danh mục nét chuẩn >= 900px, thay thế các file cũ bị nén nhỏ (~360px),
     * đồng thời tự động chuyển sang phiên bản Tiếng Anh (-en) khi locale hiện tại là 'en'.
     *
     * @param  object|null  $category
     * @param  bool|null    $isEn
     * @return string
     */
    public static function resolveCategoryBottomBanner($category, ?bool $isEn = null): string
    {
        $en = $isEn ?? (function_exists('current_locale') ? (current_locale() === 'en') : (app()->getLocale() === 'en'));
        $defaultVi = '/templates/laptopre/assets/images/banners/category-bottom-default.jpg';
        $defaultEn = '/templates/laptopre/assets/images/banners/category-bottom-default-en.jpg';
        $defaultFallback = ($en && is_file(public_path(ltrim($defaultEn, '/')))) ? $defaultEn : $defaultVi;

        if (!$category) {
            return is_file(public_path(ltrim($defaultFallback, '/'))) ? $defaultFallback : '';
        }

        $rel = ltrim(str_replace('\\', '/', trim((string) ($category->image_logo ?? ''))), '/');
        $slug = strtolower((string) ($category->slug ?? ''));
        $type = strtolower((string) ($category->type ?? ''));
        $name = strtolower((string) ($category->name ?? ''));
        $haystack = $slug . ' ' . $name;

        $brandFallbacks = [
            'lenovo|thinkpad|thinkbook|ideapad|yoga|legion|loq'              => '/upload/category/logo-17764844031.png',
            'asus|zenbook|vivobook|rog|tuf|expertbook|proart|strix|zephyrus' => '/upload/category/logo-17769338941.png',
            'hp|pavilion|envy|elitebook|probook|spectre|omen|victus|zbook|omnibook' => '/upload/category/logo-17859016191.png',
            'msi|katana|sword|thin|cyborg|prestige|summit|raider|vector|titan|creator|venture|crosshair' => '/upload/category/logo-17118694461.png',
            'gigabyte|aorus|aero|eagle|a16'                                  => '/upload/category/logo-17941913781.png',
            'dell|latitude|precision|xps|inspiron|vostro|alienware'          => '/upload/category/logo-16879972031.png',
            'acer|nitro|predator|swift|aspire|travelmate|extensa'            => '/upload/category/logo-17118526791.png',
            'macbook|apple'                                                  => '/upload/category/logo-17121986241.png',
            'surface|microsoft'                                              => '/upload/category/logo-16879945351.png',
            'lg'                                                             => '/upload/category/logo-17109200031.png',
            'razer'                                                          => '/upload/category/logo-16903438011.png',
        ];

        $isPlaceholder = ($rel === '' || stripos($rel, 'no-image') !== false);
        // Tránh banner cũ "THIẾT BỊ VĂN PHÒNG - Màn hình" hiển thị nhầm ở trang Phụ kiện
        $isMismatchedLegacy = (($slug === 'phu-kien' || $type === 'phu-kien') && $rel === 'category/logo-16236601371.jpg');

        $viUrl = '';
        if (!$isPlaceholder && !$isMismatchedLegacy) {
            $abs = public_path('upload/' . $rel);
            if (is_file($abs) && @filesize($abs) >= 12000) {
                $sz = @getimagesize($abs);
                // Bắt buộc là banner ngang thực sự (rộng >= 900px và tỉ lệ ngang >= 2.2:1), cấm tuyệt đối ảnh vuông/icon phóng to
                if ($sz && isset($sz[0], $sz[1]) && (int) $sz[0] >= 900 && (int) $sz[1] > 0 && ((float) $sz[0] / (float) $sz[1]) >= 2.2) {
                    $viUrl = '/upload/' . $rel;
                }
            }
        }

        if ($viUrl === '') {
            foreach ($brandFallbacks as $pattern => $fallbackUrl) {
                if (preg_match('/\b(' . $pattern . ')\b/i', $haystack)) {
                    $candAbs = public_path(ltrim($fallbackUrl, '/'));
                    if (is_file($candAbs)) {
                        $viUrl = $fallbackUrl;
                        break;
                    }
                }
            }
        }

        if ($viUrl === '') {
            return is_file(public_path(ltrim($defaultFallback, '/'))) ? $defaultFallback : '';
        }

        if (!$en) {
            return $viUrl;
        }

        $directEn = self::resolveLocaleAsset($viUrl, true);
        if ($directEn !== $viUrl) {
            return $directEn;
        }

        if (preg_match('/(-cu\b|\bcũ\b)/i', $haystack)) {
            $cuEn = '/upload/category/logo-17147926251-en.png';
            if (is_file(public_path(ltrim($cuEn, '/')))) {
                return $cuEn;
            }
        }

        foreach ($brandFallbacks as $pattern => $fallbackUrl) {
            if (preg_match('/\b(' . $pattern . ')\b/i', $haystack)) {
                $fbEn = self::resolveLocaleAsset($fallbackUrl, true);
                if ($fbEn !== $fallbackUrl) {
                    return $fbEn;
                }
            }
        }

        return is_file(public_path(ltrim($defaultEn, '/'))) ? $defaultEn : '/upload/category/logo-17147926251-en.png';
    }

    /**
     * Chuyển đổi slide trang danh mục (category_pictures, setting, trang-chu) sang phiên bản Tiếng Anh
     * đồng bộ phong cách khi đang xem locale 'en', tránh hiển thị chữ Tiếng Việt.
     *
     * @param  string|null  $rawUrl
     * @param  object|null  $category
     * @param  bool         $isEn
     * @param  array        $usedSlides
     * @return string
     */
    public static function resolveCategorySlideUrl($rawUrl, $category = null, bool $isEn = false, array &$usedSlides = []): string
    {
        $clean = str_replace('\\', '/', trim((string) $rawUrl));
        if ($clean === '') {
            return '';
        }
        if (preg_match('#^https?://(?:www\.)?(?:laptopre\.vn|winshop\.vn)(/.*)?$#i', $clean, $m)) {
            $clean = !empty($m[1]) ? $m[1] : '/';
        }
        if (!$isEn) {
            return $clean;
        }

        $directEn = self::resolveLocaleAsset($clean, true);
        if ($directEn !== $clean) {
            $usedSlides[$directEn] = true;
            return $directEn;
        }

        $base = strtolower(basename((string) strtok($clean, '?')));
        $cs = '/templates/laptopre/assets/images/cat-slides-en/';
        $s50 = '/upload/setting/setting-1785905571-en.jpg';
        $s3m = '/upload/setting/setting-1786345305-en.png';

        static $whitelistEn = [
            'image-01777342010png' => true,
            'image-01776823386png' => true,
            'image-01776393497png' => true,
            'image-11776393497png' => true,
            'image-01776394473png' => true,
            'image-11776394473png' => true,
            'image-01776399137png' => true,
            'image-01776938010png' => true,
            'image-11776938010png' => true,
            'image-21776938010png' => true,
            'image-31776938010png' => true,
            'image-01776932345png' => true,
            'image-11776932345png' => true,
            'image-21776932345png' => true,
            'image-01776995082png' => true,
            'image-11776995082png' => true,
            'image-21776995082png' => true,
            'image-31776995082png' => true,
            'image-01777349500png' => true,
            'image-11777349500png' => true,
            'image-01776829319png' => true,
            'image-11776829319png' => true,
            'image-21776829319png' => true,
            'image-01776828560png' => true,
            'image-11776828560png' => true,
            'image-21776828560png' => true,
            'image-01776914276png' => true,
            'image-11776914276png' => true,
            'image-21776914276png' => true,
            'image-01776758184png' => true,
        ];
        if (isset($whitelistEn[$base]) && !isset($usedSlides[$clean])) {
            $usedSlides[$clean] = true;
            return $clean;
        }

        // Exact map of VI filenames -> localized EN assets (covers settings, 50%-off x71, Amplify x9, parents & child series)
        static $exactMap = null;
        if ($exactMap === null) {
            $exactMap = [
                'setting-1786345305.png' => $s3m,
                'setting-1786345318.png' => $s3m,
                'setting-1786345322.png' => $s3m,
                'setting-1785905571.jpg' => $s50,
                // Shared 71x + 12x 50% OFF campaign
                'image-11785839670jpg' => $s50, 'image-11785834742jpg' => $s50, 'image-11785837722jpg' => $s50,
                'image-01786345732jpg' => $s50, 'image-11785896988jpg' => $s50, 'image-11785836243jpg' => $s50,
                'image-11785896543jpg' => $s50, 'image-11785894609jpg' => $s50, 'image-11785896631jpg' => $s50,
                'image-11785893227jpg' => $s50, 'image-01786345559jpg' => $s50,
                'image-11785836916jpg' => $s50, 'image-11785837046jpg' => $s50, 'image-11785834735jpg' => $s50,
                'image-11785834910jpg' => $s50, 'image-11785896712jpg' => $s50, 'image-11785839328jpg' => $s50,
                'image-11785893331jpg' => $s50, 'image-11785893417jpg' => $s50, 'image-11785893442jpg' => $s50,
                'image-11785893635jpg' => $s50, 'image-11785834791jpg' => $s50, 'image-11785893257jpg' => $s50,
                'image-11785839794jpg' => $s50, 'image-11785839690jpg' => $s50, 'image-11785902315jpg' => $s50,
                'image-11785902243jpg' => $s50, 'image-11785902231jpg' => $s50, 'image-11785902210jpg' => $s50,
                'image-11785836411jpg' => $s50, 'image-11785837524jpg' => $s50, 'image-11785902218jpg' => $s50,
                'image-11785894730jpg' => $s50, 'image-11785894799jpg' => $s50, 'image-11785894809jpg' => $s50,
                'image-11785836334jpg' => $s50, 'image-11785836396jpg' => $s50, 'image-11785837839jpg' => $s50,
                'image-11785837766jpg' => $s50, 'image-11785902602jpg' => $s50, 'image-11785902273jpg' => $s50,
                'image-11785834713jpg' => $s50, 'image-11785835722jpg' => $s50, 'image-11785839695jpg' => $s50,
                'image-11785839711jpg' => $s50, 'image-11785839785jpg' => $s50, 'image-11785837776jpg' => $s50,
                'image-11785836749jpg' => $s50, 'image-11785836256jpg' => $s50, 'image-11785834843jpg' => $s50,
                'image-11785837040jpg' => $s50, 'image-11785837194jpg' => $s50, 'image-11785837176jpg' => $s50,
                'image-11785836852jpg' => $s50, 'image-11785835452jpg' => $s50, 'image-11785836146jpg' => $s50,
                'image-11785834783jpg' => $s50, 'image-11785837159jpg' => $s50, 'image-11785904056jpg' => $s50,
                'image-11785893832jpg' => $s50, 'image-11785893735jpg' => $s50, 'image-11785893780jpg' => $s50,
                'image-11785893889jpg' => $s50, 'image-11785894143jpg' => $s50, 'image-11785894079jpg' => $s50,
                'image-11785894236jpg' => $s50, 'image-11785894298jpg' => $s50, 'image-11785894369jpg' => $s50,
                'image-11785894431jpg' => $s50, 'image-11785837736jpg' => $s50, 'image-11785837824jpg' => $s50,
                'image-11785837813jpg' => $s50, 'image-11785895511jpg' => $s50, 'image-11785895403jpg' => $s50,
                'image-11785895538jpg' => $s50, 'image-11785894622jpg' => $s50, 'image-11785896651jpg' => $s50,
                'image-11785902285jpg' => $s50, 'image-11785896680jpg' => $s50, 'image-11785896663jpg' => $s50,
                'image-11785896724jpg' => $s50, 'image-11785896691jpg' => $s50,
                // Moi / Premium / Workstation local slides
                'image-01714884639png' => $cs . 'moi-legion-en.jpg',
                'image-11714884639png' => $cs . 'moi-acer-gaming-en.jpg',
                'image-11690533256png' => $cs . 'moi-wincare-2tr-en.jpg',
                'image-21690533256png' => $s50,
                'image-31690533256png' => $cs . 'moi-accessories-en.jpg',
                'image-01690606010jpg' => $cs . 'premium-bts-60-en.jpg',
                'image-11690606010png' => $cs . 'moi-wincare-2tr-en.jpg',
                'image-01687840454png' => $cs . 'workstation-power-en.jpg',
                // CU
                'image-01794990679jpg' => $cs . 'cu-guide-en.jpg',
                'image-01794991095jpg' => $cs . 'cu-warranty-en.jpg',
                'image-01794991428jpg' => $cs . 'cu-save70-en.jpg',
                // ASUS parent & series
                'image-01776651742png' => $cs . 'asus-expertbook-why-en.jpg',
                'image-01776652404png' => $cs . 'asus-expertbook-p1-en.jpg',
                'image-01776652433png' => $cs . 'asus-rog-maxed-en.jpg',
                'image-01776740020png' => $cs . 'asus-oled-no1-en.jpg',
                'image-01787815520jpg' => $cs . 'asus-expertbook-b2s-en.jpg',
                'image-01787815545jpg' => $cs . 'asus-expertbook-b2s-en.jpg',
                'image-01776742614png' => $cs . 'asus-expertbook-biz-en.jpg',
                'image-11776658266png' => $cs . 'asus-zenbook-oled-en.jpg',
                'image-01776658266png' => $cs . 'asus-oled-no1-en.jpg',
                'image-01776676919png' => $cs . 'asus-tuf-gaming-en.jpg',
                'image-01776736041png' => $cs . 'asus-zephyrus-en.jpg',
                'image-01776661176png' => $cs . 'asus-rog-strix-en.jpg',
                // Lenovo parent & series
                'image-01776392331png' => $cs . 'lenovo-legion-2026-en.jpg',
                'image-01776409508png' => $cs . 'lenovo-yoga-2026-en.jpg',
                'image-11776758184png' => $cs . 'lenovo-thinkpad-p-en.jpg',
                'image-11776485458png' => $cs . 'lenovo-thinkpad-e-en.jpg',
                'image-01776484624png' => $cs . 'lenovo-thinkbook-en.jpg',
                'image-01776420732png' => $cs . 'lenovo-ideapad-en.jpg',
                'image-01776488942png' => $cs . 'lenovo-loq-en.jpg',
                // Dell
                'image-01776918341png' => $cs . 'dell-alienware-sale-en.jpg',
                'image-01776919707png' => $cs . 'dell-2026-gen-en.jpg',
                'image-11776918341png' => $cs . 'dell-pro-max-en.jpg',
                'image-01776927624png' => $cs . 'dell-inspiron-2026-en.jpg',
                // HP (incl. Amplify x9 & BTS x6)
                'image-01776755463png' => $cs . 'hp-2026-en.jpg',
                'image-01776756000png' => $cs . 'hp-envy-x360-en.jpg',
                'image-01785902090jpg' => $cs . 'hp-amplify-partner-en.jpg',
                'image-21785902285jpg' => $cs . 'hp-amplify-partner-en.jpg',
                'image-21785902210jpg' => $cs . 'hp-amplify-partner-en.jpg',
                'image-21785902602jpg' => $cs . 'hp-amplify-partner-en.jpg',
                'image-21785902315jpg' => $cs . 'hp-amplify-partner-en.jpg',
                'image-21785904056jpg' => $cs . 'hp-amplify-partner-en.jpg',
                'image-21785902243jpg' => $cs . 'hp-amplify-partner-en.jpg',
                'image-21785902218jpg' => $cs . 'hp-amplify-partner-en.jpg',
                'image-21785902231jpg' => $cs . 'hp-amplify-partner-en.jpg',
                'image-21785902273jpg' => $cs . 'hp-amplify-partner-en.jpg',
                'image-11786090859jpg' => $cs . 'hp-bts-ai-en.jpg',
                'image-01786091146jpg' => $cs . 'hp-bts-ai-en.jpg',
                'image-01786090982jpg' => $cs . 'hp-bts-ai-en.jpg',
                'image-01786091077jpg' => $cs . 'hp-bts-ai-en.jpg',
                'image-11776755463png' => $cs . 'hp-omnibook-en.jpg',
                'image-11776756000png' => $cs . 'hp-spectre-en.jpg',
                'image-01786090859jpg' => $cs . 'hp-bts-office-en.jpg',
                'image-01785904553jpg' => $cs . 'hp-bts-ai-en.jpg',
                'image-01785904430jpg' => $cs . 'hp-bts-ai-en.jpg',
                'image-01785904355jpg' => $cs . 'hp-bts-ai-en.jpg',
                'image-01785904492jpg' => $cs . 'hp-bts-ai-en.jpg',
                'image-01776761004png' => $cs . 'hp-elitebook-2026-en.jpg',
                'image-11776759217png' => $cs . 'hp-probook-en.jpg',
                'image-01776762168png' => $cs . 'hp-omen-en.jpg',
                'image-01776762880png' => $cs . 'hp-victus-en.jpg',
                // Acer
                'image-21777342010png' => $cs . 'acer-peak-en.jpg',
                'image-31777342010png' => $cs . 'acer-swift-edge-en.jpg',
                'image-11777342010png' => $cs . 'acer-peak-en.jpg',
                'image-01777347901png' => $cs . 'acer-nitro-en.jpg',
                'image-01777346698png' => $cs . 'acer-swift-en.jpg',
                // MSI
                'image-01776823329png' => $cs . 'msi-prestige-en.jpg',
                'image-01787629357png' => $cs . 'msi-artisan-en.jpg',
                'image-11776823329png' => $cs . 'msi-rtx50-en.jpg',
                // GIGABYTE
                'image-01792727731png' => $cs . 'giga-breakthrough-en.jpg',
                'image-11792727731png' => $cs . 'giga-lead-en.jpg',
                'image-01794193387jpg' => $cs . 'giga-ai-deal-en.jpg',
                // LG gram
                'image-01777453950png' => $cs . 'lg-gram-ai-en.jpg',
                'image-11777453950png' => $cs . 'lg-gram-ultra-en.jpg',
                'image-21777453950png' => $cs . 'lg-gram-2in1-en.jpg',
                // MacBook
                'image-01777361247png' => $cs . 'macbook-pro-m5-en.jpg',
                'image-11777361247png' => $cs . 'macbook-air-m5-en.jpg',
                'image-21785894609jpg' => $cs . 'macbook-neo-en.jpg',
                // Surface
                'image-01777437590png' => $cs . 'surface-biz-en.jpg',
                'image-11777437590png' => $cs . 'surface-laptop-en.jpg',
                'image-21777437590png' => $cs . 'surface-pro-en.jpg',
            ];
        }

        if (isset($exactMap[$base])) {
            $mapped = $exactMap[$base];
            $usedSlides[$mapped] = true;
            return $mapped;
        }

        // Fallback for any long-tail sub-series image: assign a distinct EN slide for that brand/series
        $slug = strtolower((string) ($category->slug ?? ''));
        $decks = [
            'asus|zenbook|vivobook|rog|tuf|expertbook|proart|strix|zephyrus' => [
                $cs . 'asus-expertbook-why-en.jpg', $cs . 'asus-oled-no1-en.jpg', $cs . 'asus-rog-maxed-en.jpg',
                $cs . 'asus-zenbook-oled-en.jpg', $cs . 'asus-tuf-gaming-en.jpg', $cs . 'asus-expertbook-biz-en.jpg',
            ],
            'lenovo|thinkpad|thinkbook|ideapad|yoga|legion|loq' => [
                $cs . 'lenovo-yoga-2026-en.jpg', $cs . 'lenovo-legion-2026-en.jpg', $cs . 'lenovo-thinkbook-en.jpg',
                $cs . 'lenovo-ideapad-en.jpg', $cs . 'lenovo-thinkpad-e-en.jpg', $cs . 'lenovo-loq-en.jpg',
            ],
            'dell|latitude|precision|xps|inspiron|vostro|alienware' => [
                $cs . 'dell-2026-gen-en.jpg', $cs . 'dell-pro-max-en.jpg', $cs . 'dell-alienware-sale-en.jpg',
                $cs . 'dell-inspiron-2026-en.jpg',
            ],
            'hp|pavilion|envy|elitebook|probook|spectre|omen|victus|zbook|omnibook' => [
                $cs . 'hp-2026-en.jpg', $cs . 'hp-amplify-partner-en.jpg', $cs . 'hp-elitebook-2026-en.jpg',
                $cs . 'hp-probook-en.jpg', $cs . 'hp-omnibook-en.jpg', $cs . 'hp-envy-x360-en.jpg',
            ],
            'acer|nitro|predator|swift|aspire|travelmate|extensa' => [
                $cs . 'acer-swift-edge-en.jpg', $cs . 'acer-peak-en.jpg', $cs . 'acer-nitro-en.jpg', $cs . 'acer-swift-en.jpg',
            ],
            'msi|katana|sword|thin|cyborg|prestige|summit|raider|vector|titan|creator|venture|crosshair' => [
                $cs . 'msi-prestige-en.jpg', $cs . 'msi-rtx50-en.jpg', $cs . 'msi-artisan-en.jpg',
            ],
            'macbook|apple' => [
                $cs . 'macbook-air-m5-en.jpg', $cs . 'macbook-pro-m5-en.jpg', $cs . 'macbook-neo-en.jpg',
            ],
            'surface|microsoft' => [
                $cs . 'surface-pro-en.jpg', $cs . 'surface-laptop-en.jpg', $cs . 'surface-biz-en.jpg',
            ],
            'lg' => [
                $cs . 'lg-gram-ultra-en.jpg', $cs . 'lg-gram-2in1-en.jpg', $cs . 'lg-gram-ai-en.jpg',
            ],
            'gigabyte|aorus|aero|eagle|a16' => [
                $cs . 'giga-breakthrough-en.jpg', $cs . 'giga-lead-en.jpg', $cs . 'giga-ai-deal-en.jpg',
            ],
            '-cu' => [
                $cs . 'cu-save70-en.jpg', $cs . 'cu-warranty-en.jpg', $cs . 'cu-guide-en.jpg',
            ],
        ];

        if ($slug !== '') {
            if (substr($slug, -3) === '-cu' && !isset($usedSlides[$cs . 'cu-save70-en.jpg'])) {
                $pickCu = $cs . 'cu-save70-en.jpg';
                $usedSlides[$pickCu] = true;
                return $pickCu;
            }
            foreach ($decks as $pat => $pool) {
                if (preg_match('/(' . $pat . ')/i', $slug)) {
                    foreach ($pool as $cand) {
                        if (!isset($usedSlides[$cand]) && is_file(public_path(ltrim($cand, '/')))) {
                            $usedSlides[$cand] = true;
                            return $cand;
                        }
                    }
                }
            }
        }

        if (!isset($usedSlides[$s50])) {
            $usedSlides[$s50] = true;
            return $s50;
        }
        if (!isset($usedSlides[$s3m])) {
            $usedSlides[$s3m] = true;
            return $s3m;
        }
        return $clean;
    }

    /**
     * Trả về URL ảnh bản Mobile chuyên biệt (*-mob.ext hoặc *-mob-en.ext) nếu tồn tại trên ổ đĩa,
     * giúp Mobile tránh bị ép khung từ ảnh dọc hoặc ảnh siêu dẹt của Desktop.
     *
     * @param  string|null  $rawUrl
     * @param  bool|null    $isEn
     * @return string
     */
    public static function resolveMobileAsset($rawUrl, ?bool $isEn = null): string
    {
        $rawStr = trim((string) $rawUrl);
        if ($rawStr === '') {
            return '';
        }
        $qPos = strpos($rawStr, '?');
        $query = ($qPos !== false) ? substr($rawStr, $qPos) : '';
        $pathOnly = ($qPos !== false) ? substr($rawStr, 0, $qPos) : $rawStr;
        $clean = str_replace('\\', '/', $pathOnly);

        if (preg_match('#^https?://#i', $clean)) {
            $parsed = @parse_url($clean);
            if (!$parsed || empty($parsed['path'])) {
                return $rawStr;
            }
            $clean = '/' . ltrim((string) $parsed['path'], '/');
        }
        if ($clean === '' || $clean[0] !== '/') {
            return $rawStr;
        }

        if ($isEn === null) {
            $isEn = (function_exists('current_locale') && current_locale() === 'en');
        }

        $info = pathinfo($clean);
        $dir = rtrim((string) ($info['dirname'] ?? ''), '/');
        $name = (string) ($info['filename'] ?? '');
        $ext = (string) ($info['extension'] ?? '');
        if ($name === '' || $ext === '') {
            return $rawStr;
        }

        // Chuẩn hóa tên gốc nếu đã là -en để tránh -en-mob
        $baseNoEn = preg_replace('/-en$/i', '', $name);
        $baseClean = preg_replace('/-mob(?:-en)?$/i', '', $baseNoEn);

        // Aliases cho 3 banner Setting WinCare dùng chung 1 artwork mobile
        if (in_array($baseClean, ['setting-1786345318', 'setting-1786345322'], true)) {
            $baseClean = 'setting-1786345305';
        }

        $candidates = [];
        if ($isEn) {
            $candidates[] = ($dir === '' ? '' : $dir . '/') . $baseClean . '-mob-en.' . $ext;
        }
        $candidates[] = ($dir === '' ? '' : $dir . '/') . $baseClean . '-mob.' . $ext;

        foreach ($candidates as $cand) {
            $rel = ltrim($cand, '/');
            if ($rel !== '' && is_file(public_path($rel))) {
                return $cand . $query;
            }
        }

        return $rawStr;
    }

    private static function extractAttr($tag, $attr)
    {
        if (preg_match('/\b' . preg_quote($attr, '/') . '\s*=\s*"([^"]*)"/i', $tag, $m)) {
            return trim((string) $m[1]);
        }
        if (preg_match("/\b" . preg_quote($attr, '/') . "\s*=\s*'([^']*)'/i", $tag, $m)) {
            return trim((string) $m[1]);
        }
        return '';
    }
}
