<?php

namespace App\Support;

/**
 * AppleProseNormalizer
 *
 * Chuẩn hoá nội dung HTML bài viết (Sản phẩm, Chính sách, Tin tức, Danh mục SEO, Cấu hình)
 * về một chuẩn Apple HIG thống nhất — 0 tốn token AI, 100% deterministic & idempotent,
 * tương thích hoàn toàn PHP 7.2.5+ / Laravel 7.x.
 *
 * Bảo toàn có chọn lọc:
 * - Giữ nguyên khối <style> tùy chỉnh (chính sách có thẻ layout đặc thù)
 * - Giữ nguyên cấu trúc widget/component (.specs-grid, .accordion, .th-*, .btn, SVG, icon FA)
 * - Giữ nguyên bảng dải banner ảnh khuyến mãi trên trang danh mục (bảng không có <th>, toàn ảnh)
 * - Gỡ sạch rác copy từ Word/CKEditor (Calibri/Arial, 9px/12pt, text-align:justify, <font>,
 *   <o:p>, MsoNormal, dir="ltr", width cố định > 260px, &nbsp; dư thừa, //storage/ URL kép)
 * - Bọc bảng dữ liệu trong .th-apple-table-wrap và iframe video trong .th-apple-embed
 * - Chuyển H1 -> H2 (HtmlHeadingSanitizer) và tự điền Alt ảnh thiếu (HtmlImageAltHelper)
 */
class AppleProseNormalizer
{
    /**
     * Cac class widget / layout tuỳ chỉnh cần giữ nguyên cấu trúc và inline layout.
     *
     * @var array
     */
    protected static $protectedClassTokens = [
        'th-',
        'specs-grid',
        'spec-block',
        'spec-row',
        'accordion',
        'b2b',
        'b2s',
        'dtp-',
        'faq-',
        'service-',
        'btn',
        'badge',
        'alert',
        'promo',
        'card',
        'banner',
        'seo-image-figure',
        'th-apple-',
        'slider',
        'swiper',
    ];

    /**
     * Tag văn bản thông thường sẽ được chuẩn hoá inline style rác Word/CKEditor.
     *
     * @var array
     */
    protected static $proseTags = [
        'p'          => true,
        'span'       => true,
        'li'         => true,
        'ul'         => true,
        'ol'         => true,
        'h1'         => true,
        'h2'         => true,
        'h3'         => true,
        'h4'         => true,
        'h5'         => true,
        'h6'         => true,
        'strong'     => true,
        'b'          => true,
        'em'         => true,
        'i'          => true,
        'u'          => true,
        's'          => true,
        'small'      => true,
        'blockquote' => true,
        'figcaption' => true,
        'figure'     => true,
        'div'        => true,
        'table'      => true,
        'thead'      => true,
        'tbody'      => true,
        'tfoot'      => true,
        'tr'         => true,
        'td'         => true,
        'th'         => true,
        'a'          => true,
        'img'        => true,
        'iframe'     => true,
    ];

    /**
     * Render bài viết ra giao diện Frontend theo chuẩn Apple HIG thống nhất.
     *
     * @param string|null $html
     * @param string|null $pageTitle
     * @param array       $options
     * @return string
     */
    public static function render($html, $pageTitle = null, array $options = [])
    {
        if ($html === null) {
            return '';
        }

        $html = (string) $html;
        if (trim($html) === '') {
            return '';
        }

        $opts = array_merge([
            'strip_h1'                => true,
            'ensure_alt'              => true,
            'wrap_tables'             => true,
            'wrap_embeds'             => true,
            'lazy_media'              => true,
            'expand_image_shortcodes' => true,
            'localize_links'          => true,
        ], $options);

        if (!empty($opts['expand_image_shortcodes']) && strpos($html, '[CHÈN_ẢNH:') !== false) {
            $html = self::expandImageShortcodes($html);
        }

        $html = self::normalize($html, $pageTitle, $opts);

        if (!empty($opts['localize_links']) && function_exists('localize_html_links')) {
            $html = localize_html_links($html);
        }

        return $html;
    }

    /**
     * Chuẩn hoá cấu trúc & inline style HTML để lưu DB (hoặc dùng trong migrate / save hook).
     * Idempotent: chạy nhiều lần trên cùng HTML cho kết quả giống hệt nhau.
     *
     * @param string|null $html
     * @param string|null $pageTitle
     * @param array       $options
     * @return string|null
     */
    public static function normalize($html, $pageTitle = null, array $options = [])
    {
        if ($html === null) {
            return null;
        }

        $original = (string) $html;
        $trimmed = trim($original);
        if ($trimmed === '') {
            return '';
        }

        // Nếu chỉ là text thuần không chứa thẻ HTML hay mã markdown fenced
        if (strpos($trimmed, '<') === false && strpos($trimmed, '```') === false) {
            return $original;
        }

        $opts = array_merge([
            'strip_h1'           => true,
            'ensure_alt'         => true,
            'wrap_tables'        => true,
            'wrap_embeds'        => true,
            'lazy_media'         => true,
            'strip_styles'       => false,
            'clean_double_lists' => true,
        ], $options);

        $work = $trimmed;

        // 1. Gỡ markdown fence ```html ... ``` & vỏ <html><head><body>
        $work = self::unwrapAiShell($work, !empty($opts['strip_styles']));

        // 1b. Khi strip_styles = true (bài thô 1 cột có CSS conflict), gỡ toàn bộ thẻ <style>
        if (!empty($opts['strip_styles'])) {
            $work = preg_replace('/<style\b[^>]*>[\s\S]*?<\/style>\s*/i', '', $work);
        }

        $hasEmbeddedStyle = (stripos($work, '<style') !== false);

        // 2. Bảo toàn tạm thời khối <style> (nếu giữ) và <script> và <svg> để không chạm vào bên trong
        $preserved = [];
        $work = preg_replace_callback('/<(style|script|svg)\b[^>]*>[\s\S]*?<\/\1>/i', function ($m) use (&$preserved) {
            $token = '___TH_APPLE_PRESERVE_' . count($preserved) . '___';
            $preserved[$token] = $m[0];
            return $token;
        }, $work);

        // 3. Gỡ comment Word/MS Office rác & XML namespace tags (<o:p>, <w:...>, <m:...>)
        $work = preg_replace('/<!--\[if[\s\S]*?<!\[endif\]-->/i', '', $work);
        $work = preg_replace('/<!--\s*(?:Start|End)Fragment\s*-->/i', '', $work);
        $work = preg_replace('/<\/?(?:o|w|m|v|st1):[^>]*>/i', '', $work);

        // 4. Gỡ thẻ <font> cũ (giữ nguyên chữ bên trong)
        $work = preg_replace('/<\/?font\b[^>]*>/i', '', $work);

        // 5. Chẩn hoá đường dẫn nội bộ bị double-slash (//storage/ hoặc https://laptopre.vn//storage/)
        $work = preg_replace('/(https?:\/\/(?:www\.)?laptopre\.vn)\/{2,}/i', '$1/', $work);
        $work = preg_replace('/(\b(?:src|href)\s*=\s*["\'])\/\/+(storage|upload|templates)\//i', '$1/$2/', $work);

        // 6. H1 -> H2 nếu có thẻ <h1> trong nội dung bài viết (SEO + Apple hierarchy)
        if (!empty($opts['strip_h1'])) {
            $work = HtmlHeadingSanitizer::stripH1($work);
        }

        // 7. Làm sạch attribute rác (dir="ltr", class Mso*, HTML border/cellpadding/align cũ) và inline style Word/CKEditor
        $work = self::cleanTagAttributesAndInlineStyles($work, !$hasEmbeddedStyle, !empty($opts['strip_styles']));

        // 8. Gỡ <span > rỗng thuộc tính (tối đa 4 lớp lồng từ Google Docs/Word)
        for ($pass = 0; $pass < 4; $pass++) {
            $next = preg_replace('/<span>([\s\S]*?)<\/span>/i', '$1', $work);
            if ($next === null || $next === $work) {
                break;
            }
            $work = $next;
        }

        // 9. Gỡ <p> bọc đơn độc bên trong <li> (Word paste: <li><p>...</p></li> -> <li>...</li>)
        $work = preg_replace('/(<li\b[^>]*>)\s*<p(?:\s[^>]*)?>([\s\S]*?)<\/p>\s*(<\/li>)/i', '$1$2$3', $work);

        // 9b. Dọn lỗi dấu đầu dòng kép trong <ul><li> (• ✓, • ○, • -, hoặc <li> thừa • text)
        if (!empty($opts['clean_double_lists'])) {
            $work = self::cleanDoubleListBullets($work);
        }

        // 10. Loại bỏ các đoạn <p>&nbsp;</p> hoặc <p><br></p> rỗng tạo khoảng trắng thừa
        $work = preg_replace('/<p(?:\s[^>]*)?>\s*(?:&nbsp;|\x{00A0}|<br\s*\/?>|\s)*<\/p>/iu', '', $work);

        // 11. Chuẩn hoá lazy loading & async decoding cho ảnh bài viết
        if (!empty($opts['lazy_media'])) {
            $work = self::ensureLazyMedia($work);
        }

        // 12. Tự điền alt còn thiếu từ tiêu đề bài viết/sản phẩm
        if (!empty($opts['ensure_alt']) && $pageTitle !== null && trim((string) $pageTitle) !== '') {
            $work = HtmlImageAltHelper::ensureAlt($work, (string) $pageTitle);
        }

        // 13. Bọc video iframe (YouTube/Vimeo...) trong .th-apple-embed responsive 16:9
        if (!empty($opts['wrap_embeds'])) {
            $work = self::wrapResponsiveEmbeds($work);
        }

        // 14. Bọc bảng dữ liệu trong .th-apple-table-wrap để cuộn ngang mượt trên mobile
        // (Tự bỏ qua bảng con lồng nhau và bảng dải banner ảnh trong .desc-content)
        if (!empty($opts['wrap_tables'])) {
            $work = self::wrapResponsiveTables($work);
        }

        // 15. Thu gọn nhiều dòng trống liên tiếp ngoài HTML tags
        $work = preg_replace("/\r\n|\r/", "\n", $work);
        $work = preg_replace("/\n{3,}/", "\n\n", $work);

        // 16. Khôi phục khối <style>, <script>, <svg> đã bảo toàn
        if (!empty($preserved)) {
            $work = strtr($work, $preserved);
        }

        return trim($work);
    }

    /**
     * Kiểm tra nhanh một chuỗi HTML có thay đổi khi chuẩn hoá hay không.
     *
     * @param string|null $html
     * @param string|null $pageTitle
     * @return bool
     */
    public static function needsNormalization($html, $pageTitle = null)
    {
        if ($html === null || trim((string) $html) === '') {
            return false;
        }
        $normalized = self::normalize($html, $pageTitle);
        return $normalized !== (string) $html;
    }

    /**
     * Gỡ ```html wrapper hoặc thẻ vỏ <html><head><body>, giữ nguyên <style>.
     *
     * @param string $html
     * @return string
     */
    protected static function unwrapAiShell($html, $stripStyles = false)
    {
        $html = preg_replace('/^```(?:html|HTML)?\s*/i', '', $html);
        $html = preg_replace('/\s*```$/', '', $html);
        $html = trim($html);

        if (stripos($html, '<body') !== false && preg_match('/<body[^>]*>([\s\S]*?)<\/body>/i', $html, $bodyMatch)) {
            $bodyInner = trim($bodyMatch[1]);
            $styles = '';
            if (!$stripStyles) {
                $beforeBody = substr($html, 0, stripos($html, '<body'));
                if (preg_match_all('/<style\b[^>]*>[\s\S]*?<\/style>/i', $beforeBody, $styleMatches)) {
                    $styles = implode("\n", $styleMatches[0]) . "\n";
                }
            }
            $html = $styles . $bodyInner;
        }

        return trim($html);
    }

    /**
     * Làm sạch attribute và inline style trên các thẻ HTML văn bản.
     *
     * @param string $html
     * @param bool   $stripListStyles
     * @param bool   $stripHeadingBars
     * @return string
     */
    protected static function cleanTagAttributesAndInlineStyles($html, $stripListStyles = false, $stripHeadingBars = false)
    {
        return preg_replace_callback('/<([a-zA-Z][a-zA-Z0-9]*)\b([^>]*)>/s', function ($m) use ($stripListStyles, $stripHeadingBars) {
            $rawTag = $m[1];
            $tag = strtolower($rawTag);
            $attrStr = $m[2];

            // Không xử lý thẻ tự đóng hoặc thẻ không nằm trong whitelist văn bản
            if (!isset(self::$proseTags[$tag])) {
                return $m[0];
            }

            $isSelfClosing = false;
            if (substr(rtrim($attrStr), -1) === '/') {
                $isSelfClosing = true;
                $attrStr = substr(rtrim($attrStr), 0, -1);
            }

            if (trim($attrStr) === '') {
                return '<' . $rawTag . ($isSelfClosing ? ' /' : '') . '>';
            }

            $attrs = self::parseAttributes($attrStr);
            $classVal = isset($attrs['class']['value']) ? $attrs['class']['value'] : '';
            $isProtected = self::hasProtectedClass($classVal);

            // Làm sạch class Mso* từ Word
            if (isset($attrs['class'])) {
                $classes = preg_split('/\s+/', trim($attrs['class']['value']));
                $keptClasses = [];
                foreach ($classes as $cls) {
                    if ($cls === '' || stripos($cls, 'Mso') === 0 || stripos($cls, 'Apple-interchange') === 0) {
                        continue;
                    }
                    $keptClasses[] = $cls;
                }
                if (empty($keptClasses)) {
                    unset($attrs['class']);
                } else {
                    $attrs['class']['value'] = implode(' ', $keptClasses);
                }
            }

            // Gỡ dir="ltr" / dir="auto" dư thừa của Google Docs/Word
            if (isset($attrs['dir']) && in_array(strtolower(trim($attrs['dir']['value'])), ['ltr', 'auto'], true)) {
                unset($attrs['dir']);
            }

            // Gỡ HTML align="justify" / bgcolor / border / cellpadding / cellspacing cũ trên thẻ không bảo vệ
            if (!$isProtected) {
                if (isset($attrs['align']) && strtolower(trim($attrs['align']['value'])) === 'justify') {
                    unset($attrs['align']);
                }
                if ($tag === 'table') {
                    unset($attrs['border'], $attrs['cellpadding'], $attrs['cellspacing'], $attrs['bgcolor'], $attrs['width'], $attrs['height']);
                }
                if ($tag === 'td' || $tag === 'th' || $tag === 'tr') {
                    unset($attrs['bgcolor'], $attrs['height']);
                }
                if ($tag === 'p' || $tag === 'div' || $tag === 'h1' || $tag === 'h2' || $tag === 'h3' || $tag === 'h4') {
                    unset($attrs['bgcolor'], $attrs['data-mce-style']);
                }
            }
            unset($attrs['data-mce-style'], $attrs['data-start'], $attrs['data-end']);

            // Xử lý inline style="..."
            if (isset($attrs['style'])) {
                $cleanedStyle = self::cleanCssDeclarations($tag, $attrs['style']['value'], $isProtected, $stripListStyles, $stripHeadingBars);
                if ($cleanedStyle === '') {
                    unset($attrs['style']);
                } else {
                    $attrs['style']['value'] = $cleanedStyle;
                }
            }

            // Tái tạo chuỗi attribute sạch
            $built = '';
            foreach ($attrs as $name => $info) {
                if ($info['has_value']) {
                    $quote = $info['quote'] ?: '"';
                    $val = $info['value'];
                    if ($quote === '"') {
                        $val = str_replace('"', '&quot;', $val);
                    }
                    $built .= ' ' . $info['raw_name'] . '=' . $quote . $val . $quote;
                } else {
                    $built .= ' ' . $info['raw_name'];
                }
            }

            return '<' . $rawTag . $built . ($isSelfClosing ? ' /' : '') . '>';
        }, $html);
    }

    /**
     * Parse chuỗi attribute thành mảng giữ nguyên thứ tự và tên gốc.
     *
     * @param string $attrStr
     * @return array
     */
    protected static function parseAttributes($attrStr)
    {
        $attrs = [];
        $pattern = '/([a-zA-Z_:][-a-zA-Z0-9_:.]*)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+)))?/';
        if (preg_match_all($pattern, $attrStr, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $rawName = $match[1];
                $key = strtolower($rawName);
                $hasValue = isset($match[2]) || isset($match[3]) || isset($match[4]);
                $quote = '"';
                $value = '';
                if (isset($match[2]) && $match[2] !== '') {
                    $value = $match[2];
                    $quote = '"';
                } elseif (isset($match[3]) && $match[3] !== '') {
                    $value = $match[3];
                    $quote = "'";
                } elseif (isset($match[4]) && $match[4] !== '') {
                    $value = $match[4];
                    $quote = '"';
                } elseif (preg_match('/' . preg_quote($rawName, '/') . '\s*=\s*([\'"])/i', $attrStr, $qm)) {
                    $quote = $qm[1];
                } else {
                    $hasValue = (bool) preg_match('/\b' . preg_quote($rawName, '/') . '\s*=/i', $attrStr);
                }

                $attrs[$key] = [
                    'raw_name'  => $rawName,
                    'has_value' => $hasValue,
                    'quote'     => $quote,
                    'value'     => $value,
                ];
            }
        }
        return $attrs;
    }

    /**
     * Kiểm tra class có thuộc các component thiết kế tuỳ chỉnh hay không.
     *
     * @param string $classVal
     * @return bool
     */
    protected static function hasProtectedClass($classVal)
    {
        if (trim($classVal) === '') {
            return false;
        }
        $lower = strtolower($classVal);
        foreach (self::$protectedClassTokens as $token) {
            if (strpos($lower, $token) !== false) {
                return true;
            }
        }
        return false;
    }

    /**
     * Lọc và chuẩn hoá danh sách khai báo CSS trong inline style="...".
     *
     * @param string $tag
     * @param string $styleStr
     * @param bool   $isProtected
     * @return string
     */
    protected static function cleanCssDeclarations($tag, $styleStr, $isProtected, $stripListStyles = false, $stripHeadingBars = false)
    {
        $declarations = self::splitCssDeclarations($styleStr);
        if (empty($declarations)) {
            return '';
        }

        $isHeadingTag = in_array($tag, ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true);

        // Nếu phần tử mang CSS layout hiện đại (grid/flex/gradient badge/box) thì coi như UI component
        $isUiWidget = $isProtected;
        if (!$isUiWidget && !($stripHeadingBars && $isHeadingTag)) {
            foreach ($declarations as $decl) {
                $p = $decl['prop'];
                $v = strtolower($decl['val']);
                if (
                    ($p === 'display' && (strpos($v, 'flex') !== false || strpos($v, 'grid') !== false)) ||
                    ($p === 'background' && strpos($v, 'gradient') !== false) ||
                    ($p === 'background-image' && strpos($v, 'gradient') !== false)
                ) {
                    $isUiWidget = true;
                    break;
                }
            }
        }

        $kept = [];
        foreach ($declarations as $decl) {
            $prop = $decl['prop'];
            $val = $decl['val'];
            $valLower = strtolower(trim($val));

            if ($prop === '' || $val === '') {
                continue;
            }

            // Luôn gỡ thuộc tính Word mso-* và tiền tố lỗi thời
            if (strpos($prop, 'mso-') === 0 || $prop === '-webkit-text-stroke' || $prop === 'orphans' || $prop === 'widows') {
                continue;
            }

            // Không giữ font-family cục bộ (Calibri, Arial, Times New Roman, Helvetica, Tahoma, Verdana)
            if ($prop === 'font-family') {
                if (!$isUiWidget || preg_match('/calibri|cambria|times\s*new\s*roman|arial|helvetica|tahoma|verdana|segoe\s*ui|comic\s*sans/i', $valLower)) {
                    continue;
                }
            }

            // Gỡ justify khỏi mọi văn bản để tránh "river of white" theo chuẩn Apple typography
            if ($prop === 'text-align' && strpos($valLower, 'justify') !== false) {
                continue;
            }

            // Khi dọn bài thô 1 cột (stripHeadingBars = true): gỡ nền gradient/thanh bar màu ở heading để không đụng chữ Apple HIG
            if ($stripHeadingBars && $isHeadingTag && in_array($prop, ['background', 'background-color', 'background-image', 'border-radius', 'box-shadow', 'border-left', 'border', 'color'], true)) {
                continue;
            }

            if ($isUiWidget) {
                $kept[$prop] = $val;
                continue;
            }

            // Với thẻ văn bản chuẩn: dọn sạch size, line-height, màu chữ đen mặc định, nền trắng, kích thước cứng quá lớn
            if (in_array($prop, ['font-size', 'line-height', 'letter-spacing', 'word-spacing', 'font-variant-numeric', 'font-variant-east-asian', 'font-variant-alternates', 'font-kerning', 'font-optical-sizing', 'font-feature-settings', 'font-variation-settings'], true)) {
                continue;
            }

            if ($prop === 'text-indent') {
                continue;
            }

            if ($stripListStyles && in_array($tag, ['ul', 'ol', 'li'], true) && in_array($prop, ['list-style', 'list-style-type', 'list-style-position', 'list-style-image'], true)) {
                continue;
            }

            if ($prop === 'color' && self::isNeutralBodyInk($valLower)) {
                continue;
            }

            if (($prop === 'background-color' || $prop === 'background') && self::isWhiteOrTransparentBg($valLower)) {
                continue;
            }

            if ($prop === 'width' && self::isOversizedFixedWidth($tag, $valLower)) {
                continue;
            }

            if ($prop === 'height') {
                if (in_array($tag, ['p', 'span', 'table', 'tr', 'td', 'th', 'div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true)) {
                    continue;
                }
                if ($tag === 'img' && (strpos($valLower, '%') !== false || (preg_match('/^([\d.]+)\s*px$/', $valLower, $hm) && (float) $hm[1] >= 120) || preg_match('/[\d.]+\s*(?:pt|cm|mm|in)\b/', $valLower))) {
                    continue;
                }
            }

            // Gỡ margin/padding cứng trên heading & đoạn văn Word để CSS Apple HIG kiểm soát nhịp dọc
            if (in_array($tag, ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'ul', 'ol', 'li'], true)) {
                if (in_array($prop, ['margin', 'margin-top', 'margin-bottom', 'margin-left', 'margin-right', 'padding', 'padding-top', 'padding-bottom', 'padding-left', 'padding-right'], true)) {
                    continue;
                }
            }

            // Xoá border thô mặc định từ Word trên table/td/th (CSS .th-apple-prose xử lý hairline Apple)
            if (in_array($tag, ['table', 'td', 'th', 'tr'], true) && in_array($prop, ['border', 'border-color', 'border-style', 'border-collapse', 'padding'], true)) {
                continue;
            }

            $kept[$prop] = $val;
        }

        if (empty($kept)) {
            return '';
        }

        $out = [];
        foreach ($kept as $prop => $val) {
            $out[] = $prop . ': ' . $val;
        }
        return implode('; ', $out);
    }

    /**
     * Tách chuỗi CSS thành danh sách [prop, val] mà không cắt nhầm dấu `;` trong quotes hoặc url().
     *
     * @param string $styleStr
     * @return array
     */
    protected static function splitCssDeclarations($styleStr)
    {
        $result = [];
        $len = strlen($styleStr);
        $buf = '';
        $inQuote = null;
        $parenDepth = 0;

        for ($i = 0; $i < $len; $i++) {
            $ch = $styleStr[$i];
            if ($inQuote !== null) {
                $buf .= $ch;
                if ($ch === $inQuote && ($i === 0 || $styleStr[$i - 1] !== '\\')) {
                    $inQuote = null;
                }
                continue;
            }

            if ($ch === '"' || $ch === "'") {
                $inQuote = $ch;
                $buf .= $ch;
                continue;
            }

            if ($ch === '(') {
                $parenDepth++;
                $buf .= $ch;
                continue;
            }

            if ($ch === ')' && $parenDepth > 0) {
                $parenDepth--;
                $buf .= $ch;
                continue;
            }

            if ($ch === ';' && $parenDepth === 0) {
                self::pushCssDeclaration($result, $buf);
                $buf = '';
                continue;
            }

            $buf .= $ch;
        }

        if (trim($buf) !== '') {
            self::pushCssDeclaration($result, $buf);
        }

        return $result;
    }

    protected static function pushCssDeclaration(array &$result, $rawDecl)
    {
        $pos = strpos($rawDecl, ':');
        if ($pos === false) {
            return;
        }
        $prop = strtolower(trim(substr($rawDecl, 0, $pos)));
        $val = trim(substr($rawDecl, $pos + 1));
        if ($prop !== '' && $val !== '') {
            $result[] = ['prop' => $prop, 'val' => $val];
        }
    }

    protected static function isNeutralBodyInk($valLower)
    {
        $valLower = str_replace(['!important', ' '], '', $valLower);
        $neutralHex = [
            'black', 'windowtext', 'inherit', 'initial', 'currentcolor',
            '#000', '#000000', '#111', '#111111', '#1d1d1f', '#222', '#222222',
            '#2b2b2b', '#333', '#333333', '#374151', '#444', '#444444',
            '#4b5563', '#555', '#555555', '#666', '#666666', '#1f2937',
        ];
        if (in_array($valLower, $neutralHex, true)) {
            return true;
        }
        if (preg_match('/^rgba?\((\d+),(\d+),(\d+)(?:,[0-9.]+)?\)$/', $valLower, $m)) {
            $r = (int) $m[1];
            $g = (int) $m[2];
            $b = (int) $m[3];
            if (max($r, $g, $b) <= 105 && abs($r - $g) <= 18 && abs($g - $b) <= 18) {
                return true;
            }
        }
        return false;
    }

    protected static function isWhiteOrTransparentBg($valLower)
    {
        $valLower = str_replace(['!important', ' '], '', $valLower);
        if (in_array($valLower, ['transparent', 'none', 'white', '#fff', '#ffffff', 'inherit', 'initial', 'window'], true)) {
            return true;
        }
        if (preg_match('/^rgba?\((\d+),(\d+),(\d+)(?:,[0-9.]+)?\)$/', $valLower, $m)) {
            if ((int) $m[1] >= 245 && (int) $m[2] >= 245 && (int) $m[3] >= 245) {
                return true;
            }
        }
        return false;
    }

    protected static function isOversizedFixedWidth($tag, $valLower)
    {
        // Giữ width phần trăm (%) hoặc auto trên mọi thẻ
        if (strpos($valLower, '%') !== false || $valLower === 'auto' || $valLower === 'max-content') {
            return false;
        }
        // Gỡ pt/cm/mm/in của Word trên mọi container/bảng/ảnh
        if (preg_match('/[\d.]+\s*(?:pt|cm|mm|in)\b/', $valLower)) {
            return true;
        }
        if (preg_match('/^([\d.]+)\s*px$/', $valLower, $m)) {
            $px = (float) $m[1];
            if ($tag === 'iframe') {
                return true;
            }
            if ($tag === 'td' || $tag === 'th') {
                return $px >= 160;
            }
            return $px >= 260;
        }
        return false;
    }

    /**
     * Đảm bảo ảnh có loading="lazy" và decoding="async".
     *
     * @param string $html
     * @return string
     */
    protected static function ensureLazyMedia($html)
    {
        return preg_replace_callback('/<img\b([^>]*)>/i', function ($m) {
            $attrs = $m[1];
            $selfClose = '';
            if (substr(rtrim($attrs), -1) === '/') {
                $selfClose = ' /';
                $attrs = substr(rtrim($attrs), 0, -1);
            }
            if (!preg_match('/\bloading\s*=/i', $attrs)) {
                $attrs .= ' loading="lazy"';
            }
            if (!preg_match('/\bdecoding\s*=/i', $attrs)) {
                $attrs .= ' decoding="async"';
            }
            return '<img' . $attrs . $selfClose . '>';
        }, $html);
    }

    /**
     * Bọc <iframe ...> nhúng video/bản đồ trong .th-apple-embed 16:9 responsive.
     *
     * @param string $html
     * @return string
     */
    protected static function wrapResponsiveEmbeds($html)
    {
        if (stripos($html, '<iframe') === false) {
            return $html;
        }

        // Bỏ qua các iframe đã nằm trong wrapper responsive
        $pattern = '/(<div\b[^>]*\bclass\s*=\s*["\'][^"\']*\b(?:th-apple-embed|embed-responsive|video-wrapper|ratio)\b[^"\']*["\'][^>]*>\s*<iframe\b[^>]*>[\s\S]*?<\/iframe>\s*<\/div>)|(<iframe\b[^>]*>[\s\S]*?<\/iframe>)/i';

        return preg_replace_callback($pattern, function ($m) {
            if (!empty($m[1])) {
                return $m[1];
            }
            $iframe = $m[2];
            if (!preg_match('/(?:youtube\.com|youtu\.be|vimeo\.com|tiktok\.com|facebook\.com|google\.com\/maps)/i', $iframe)) {
                return $iframe;
            }
            // Gỡ height/width cứng trên iframe để tỷ lệ 16:9 trong CSS xử lý đồng nhất trên mobile/PC
            $iframe = preg_replace('/\s+(?:width|height)\s*=\s*["\'][^"\']*["\']/i', '', $iframe);
            if (!preg_match('/\bloading\s*=/i', $iframe)) {
                $iframe = preg_replace('/^<iframe\b/i', '<iframe loading="lazy"', $iframe);
            }
            return '<div class="th-apple-embed">' . $iframe . '</div>';
        }, $html);
    }

    /**
     * Bọc các bảng dữ liệu cấp ngoài cùng trong .th-apple-table-wrap bằng bộ tách cân bằng thẻ <table>.
     * Bảo toàn dải banner ảnh trong danh mục (bảng không có <th>, chủ yếu chứa <a><img></a>).
     *
     * @param string $html
     * @return string
     */
    protected static function wrapResponsiveTables($html)
    {
        if (stripos($html, '<table') === false) {
            return $html;
        }

        $len = strlen($html);
        $offset = 0;
        $out = '';

        while ($offset < $len) {
            $pos = stripos($html, '<table', $offset);
            if ($pos === false) {
                $out .= substr($html, $offset);
                break;
            }

            // Đảm bảo khớp đúng thẻ <table (không khớp <tablex...)
            $nextChar = ($pos + 6 < $len) ? $html[$pos + 6] : '';
            if ($nextChar !== '' && !ctype_space($nextChar) && $nextChar !== '>') {
                $out .= substr($html, $offset, $pos + 6 - $offset);
                $offset = $pos + 6;
                continue;
            }

            $out .= substr($html, $offset, $pos - $offset);

            // Tìm vị trí đóng </table> tương ứng (hỗ trợ bảng lồng nhau)
            $depth = 0;
            $scan = $pos;
            $endPos = false;

            while ($scan < $len) {
                $nextOpen = stripos($html, '<table', $scan);
                $nextClose = stripos($html, '</table>', $scan);

                if ($nextClose === false) {
                    break;
                }

                if ($nextOpen !== false && $nextOpen < $nextClose) {
                    $chAfter = ($nextOpen + 6 < $len) ? $html[$nextOpen + 6] : '';
                    if ($chAfter === '' || ctype_space($chAfter) || $chAfter === '>') {
                        $depth++;
                    }
                    $scan = $nextOpen + 6;
                } else {
                    $depth--;
                    $scan = $nextClose + 8;
                    if ($depth <= 0) {
                        $endPos = $scan;
                        break;
                    }
                }
            }

            if ($endPos === false) {
                $out .= substr($html, $pos);
                break;
            }

            $tableHtml = substr($html, $pos, $endPos - $pos);
            $alreadyWrapped = (bool) preg_match('/<div\b[^>]*\bclass\s*=\s*["\'][^"\']*\b(?:th-apple-table-wrap|table-responsive)\b[^"\']*["\'][^>]*>\s*$/i', $out);

            if (!$alreadyWrapped && !self::isPromoImageStripTable($tableHtml)) {
                $out .= '<div class="th-apple-table-wrap">' . $tableHtml . '</div>';
            } else {
                $out .= $tableHtml;
            }

            $offset = $endPos;
        }

        return $out;
    }

    /**
     * Nhận diện bảng TinyMCE dạng lưới ảnh banner danh mục (không có <th>, các ô chỉ chứa <img>).
     *
     * @param string $tableHtml
     * @return bool
     */
    protected static function isPromoImageStripTable($tableHtml)
    {
        if (stripos($tableHtml, '<th') !== false || stripos($tableHtml, '<thead') !== false) {
            return false;
        }

        $imgCount = preg_match_all('/<img\b/i', $tableHtml, $dummy1);
        $tdCount = preg_match_all('/<td\b/i', $tableHtml, $dummy2);
        if ($imgCount < 2 || $tdCount < 2) {
            return false;
        }

        $plainText = trim(html_entity_decode(strip_tags($tableHtml), ENT_QUOTES, 'UTF-8'));
        $plainText = preg_replace('/\s+/u', ' ', $plainText);

        // Nếu phần lớn là ảnh banner và text thực tế rất ngắn -> bảng ảnh quảng cáo
        return mb_strlen($plainText, 'UTF-8') < ($imgCount * 35);
    }

    /**
     * Mở rộng thẻ [CHÈN_ẢNH: ...] thành figure chú thích chuẩn Apple HIG (không dùng ảnh placeholder 404).
     *
     * @param string $html
     * @return string
     */
    protected static function expandImageShortcodes($html)
    {
        return preg_replace_callback('/\[CHÈN_ẢNH:\s*(.*?)\]/u', function ($m) {
            $caption = e(trim($m[1]));
            if ($caption === '') {
                return '';
            }
            return '<figure class="seo-image-figure">'
                . '<figcaption><i class="fas fa-camera" aria-hidden="true"></i> ' . $caption . '</figcaption>'
                . '</figure>';
        }, $html);
    }

    /**
     * Dọn lỗi dấu đầu dòng kép trong <ul><li> (Word/editor chèn thêm ký tự • ● ○ ▪ - – ✓ ngay đầu <li>).
     * Xử lý chính xác cả danh sách lồng nhau nhiều cấp bằng cách bảo toàn thẻ <ol> trước khi làm sạch <li> trong <ul>.
     *
     * @param string $html
     * @return string
     */
    protected static function cleanDoubleListBullets($html)
    {
        if (stripos($html, '<li') === false || stripos($html, '<ul') === false) {
            return $html;
        }

        // Tạm ẩn các danh sách đánh số <ol>...</ol> từ trong ra ngoài để không đụng tới <li> của <ol>
        $preservedOl = [];
        for ($pass = 0; $pass < 5; $pass++) {
            $next = preg_replace_callback('/<ol\b[^>]*>(?:(?!<ol\b)[\s\S])*?<\/ol>/i', function ($m) use (&$preservedOl) {
                $tok = '___TH_OL_PRESERVE_' . count($preservedOl) . '___';
                $preservedOl[$tok] = $m[0];
                return $tok;
            }, $html);
            if ($next === null || $next === $html) {
                break;
            }
            $html = $next;
        }

        // Làm sạch từng thẻ <li> còn lại thuộc <ul> (kể cả sau nested </ul>)
        $html = preg_replace_callback('/(<li\b[^>]*>)(\s*(?:<(?:span|strong|b|em)\b[^>]*>\s*)*)(?:&bull;|&#8226;|&#9675;|&#9679;|[\x{2022}\x{25CF}\x{25CB}\x{25E6}\x{25AA}\x{25AB}\x{2023}\x{2043}\x{27A4}\x{27A2}]|[-\x{2013}\x{2014}]\s+)(?:\s|&nbsp;|\x{00A0})*/iu', function ($lm) {
            return $lm[1] . $lm[2];
        }, $html);

        // Chuyển dấu check Unicode thuần đầu <li> (✓ ✔ ✅ ☑) thành <i class="fas fa-check-circle"></i> để CSS :has() ẩn bullet tròn gốc -> hết lỗi "• ✓"
        $html = preg_replace_callback('/(<li\b[^>]*>)(\s*)[\x{2713}\x{2714}\x{2611}\x{2705}]+(?:\s|&nbsp;|\x{00A0})*/iu', function ($cm) {
            return $cm[1] . $cm[2] . '<i class="fas fa-check-circle" aria-hidden="true"></i> ';
        }, $html);

        // Gỡ wrapper không thuộc tính bị rỗng sau khi bỏ ký tự bullet
        $html = preg_replace('/<(span|strong|b|em)>\s*<\/\1>/i', '', $html);

        if (!empty($preservedOl)) {
            $html = strtr($html, $preservedOl);
        }

        return $html;
    }
}
