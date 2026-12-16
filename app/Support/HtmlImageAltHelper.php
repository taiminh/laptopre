<?php

namespace App\Support;

/**
 * Tự động bổ sung thuộc tính alt theo tên trang cho mọi thẻ <img> thiếu alt hoặc alt rỗng trong nội dung HTML.
 */
class HtmlImageAltHelper
{
    public static function ensureAlt($html, $pageTitle)
    {
        $html = (string) $html;
        if ($html === '' || stripos($html, '<img') === false) {
            return $html;
        }

        $cleanTitle = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $pageTitle), ENT_QUOTES, 'UTF-8')));
        if ($cleanTitle === '') {
            $cleanTitle = 'Thanh Hương Technology';
        }

        $matchesCount = 0;
        if (preg_match_all('/<img\b[^>]*>/i', $html, $allImgs)) {
            foreach ($allImgs[0] as $tag) {
                if (!preg_match('/\b(src|data-src)\s*=/i', $tag)) {
                    continue;
                }
                if (self::isMissingOrEmptyAlt($tag)) {
                    $matchesCount++;
                }
            }
        }

        if ($matchesCount === 0) {
            return $html;
        }

        $idx = 0;
        return preg_replace_callback('/<img\b([^>]*)>/i', function ($m) use ($cleanTitle, $matchesCount, &$idx) {
            $full = $m[0];
            $attrs = $m[1];
            if (!preg_match('/\b(src|data-src)\s*=/i', $full)) {
                return $full;
            }
            if (!self::isMissingOrEmptyAlt($full)) {
                return $full;
            }

            $idx++;
            $altValue = $matchesCount > 1 ? ($cleanTitle . ' - Hình ' . $idx) : $cleanTitle;
            $safeAlt = htmlspecialchars($altValue, ENT_QUOTES, 'UTF-8');

            if (preg_match('/\balt\s*=\s*(["\'])(.*?)\1/is', $attrs)) {
                $newAttrs = preg_replace('/\balt\s*=\s*(["\'])(.*?)\1/is', 'alt="' . $safeAlt . '"', $attrs, 1);
                return '<img' . $newAttrs . '>';
            }

            if (substr(rtrim($attrs), -1) === '/') {
                $trimmed = rtrim(substr(rtrim($attrs), 0, -1));
                return '<img' . $trimmed . ' alt="' . $safeAlt . '" />';
            }

            return '<img' . $attrs . ' alt="' . $safeAlt . '">';
        }, $html);
    }

    public static function countMissingAlt($html): int
    {
        $html = (string) $html;
        if ($html === '' || stripos($html, '<img') === false) {
            return 0;
        }

        $missing = 0;
        if (preg_match_all('/<img\b[^>]*>/i', $html, $allImgs)) {
            foreach ($allImgs[0] as $tag) {
                if (!preg_match('/\b(src|data-src)\s*=/i', $tag)) {
                    continue;
                }
                if (self::isMissingOrEmptyAlt($tag)) {
                    $missing++;
                }
            }
        }
        return $missing;
    }

    protected static function isMissingOrEmptyAlt($imgTag): bool
    {
        if (!preg_match('/\balt\s*=/i', $imgTag)) {
            return true;
        }
        if (preg_match('/\balt\s*=\s*(["\'])(.*?)\1/is', $imgTag, $am)) {
            return trim((string) $am[2]) === '';
        }
        return false;
    }
}
