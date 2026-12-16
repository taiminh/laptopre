<?php

namespace App\Support;

/**
 * Chuẩn hoá nội dung HTML lưu trong CSDL:
 * - Tuyệt đối không cho phép thẻ <h1> nằm trong nội dung CSDL (vì <h1> chuẩn SEO được đặt ở ngoài giao diện Blade).
 * - Chuyển mọi <h1>...</h1> thành <h2>...</h2> bằng lệnh replace gọn nhẹ (0 tốn token AI),
 *   đồng thời bảo toàn nguyên vẹn class/style và CSS nội tuyến nếu bài viết cũ có định dạng riêng cho h1.
 */
class HtmlHeadingSanitizer
{
    /**
     * Chuyển toàn bộ thẻ <h1> trong chuỗi HTML thành <h2> (giữ nguyên thuộc tính & CSS).
     *
     * @param string|null $html
     * @return string|null
     */
    public static function stripH1($html)
    {
        if ($html === null || $html === '') {
            return $html;
        }
        $str = (string) $html;
        if (stripos($str, '<h1') === false && stripos($str, '</h1') === false) {
            return $str;
        }

        $hasInlineStyle = stripos($str, '<style') !== false;

        // Nếu bài viết (vd: Policy có <style> riêng) từng viết selector ".wrapper h1", mở rộng cho cả "h2.th-content-h2"
        if ($hasInlineStyle) {
            $str = preg_replace_callback('/(<style\b[^>]*>)([\s\S]*?)(<\/style>)/i', function ($m) {
                $css = preg_replace_callback('/([^{}@;]+)\{/', function ($selMatch) {
                    $rawSel = $selMatch[1];
                    if (!preg_match('/(^|[\s>+~,])h1($|[\s>+~,:.\[#])/i', $rawSel)) {
                        return $selMatch[0];
                    }
                    if (strpos($rawSel, 'th-content-h2') !== false) {
                        return $selMatch[0];
                    }
                    $parts = explode(',', $rawSel);
                    $out = [];
                    foreach ($parts as $p) {
                        $out[] = $p;
                        if (preg_match('/(^|[\s>+~])h1($|[\s>+~:#.\[])/i', $p)) {
                            $dup = preg_replace('/(^|[\s>+~])h1($|[\s>+~:#.\[])/i', '$1h2.th-content-h2$2', $p);
                            if (trim($dup) !== trim($p)) {
                                $out[] = $dup;
                            }
                        }
                    }
                    return implode(',', $out) . '{';
                }, $m[2]);
                return $m[1] . $css . $m[3];
            }, $str);
        }

        // Thay mở thẻ <h1 ...> -> <h2 ...>
        $str = preg_replace_callback('/<h1\b([^>]*)>/i', function ($m) use ($hasInlineStyle) {
            $attrs = $m[1];
            if ($hasInlineStyle) {
                if (preg_match('/\bclass\s*=\s*(["\'])(.*?)\1/i', $attrs, $cm)) {
                    if (strpos($cm[2], 'th-content-h2') === false) {
                        $newClass = trim($cm[2] . ' th-content-h2');
                        $attrs = preg_replace('/\bclass\s*=\s*(["\'])(.*?)\1/i', 'class=' . $cm[1] . $newClass . $cm[1], $attrs, 1);
                    }
                } else {
                    $attrs = ' class="th-content-h2"' . $attrs;
                }
            }
            return '<h2' . $attrs . '>';
        }, $str);

        // Thay đóng thẻ </h1> -> </h2>
        $str = preg_replace('/<\/h1\s*>/i', '</h2>', $str);

        return $str;
    }

    /**
     * Kiểm tra chuỗi có chứa thẻ <h1 hay không.
     */
    public static function hasH1($html)
    {
        return is_string($html) && (stripos($html, '<h1') !== false || stripos($html, '</h1') !== false);
    }
}
