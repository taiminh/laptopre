<?php

namespace App\Support;

/**
 * Quét thẻ HTML trong file Blade an toàn với cú pháp Blade/PHP.
 * Regex "<img[^>]*>" bị cắt sai khi gặp "->" / "=>" / "{{ }}" bên trong thẻ,
 * nên dùng bộ đọc ký tự để tìm đúng vị trí kết thúc thẻ.
 */
class BladeHtmlScanner
{
    /**
     * Trả về danh sách thẻ: [['start' => int, 'end' => int (vị trí sau '>'), 'tag' => string, 'line' => int], ...]
     */
    public static function tags($source, $name)
    {
        $out = [];
        $len = strlen($source);
        $needle = '<' . strtolower($name);
        $pos = 0;
        $lower = strtolower($source);
        while (($start = strpos($lower, $needle, $pos)) !== false) {
            $after = $start + strlen($needle);
            $ch = $after < $len ? $source[$after] : '';
            if ($ch !== '' && !ctype_space($ch) && $ch !== '>' && $ch !== '/') {
                $pos = $after;
                continue;
            }
            $end = self::tagEnd($source, $after);
            if ($end === null) {
                break;
            }
            $out[] = [
                'start' => $start,
                'end'   => $end,
                'tag'   => substr($source, $start, $end - $start),
                'line'  => substr_count($source, "\n", 0, $start) + 1,
            ];
            $pos = $end;
        }
        return $out;
    }

    public static function tagEnd($s, $i)
    {
        $len = strlen($s);
        $quote = null;
        while ($i < $len) {
            if (substr($s, $i, 3) === '{!!') {
                $j = strpos($s, '!!}', $i + 3);
                if ($j === false) return null;
                $i = $j + 3;
                continue;
            }
            if (substr($s, $i, 2) === '{{') {
                $j = strpos($s, '}}', $i + 2);
                if ($j === false) return null;
                $i = $j + 2;
                continue;
            }
            if (substr($s, $i, 5) === '<?php') {
                $j = strpos($s, '?>', $i + 5);
                if ($j === false) return null;
                $i = $j + 2;
                continue;
            }
            $c = $s[$i];
            if ($quote !== null) {
                if ($c === $quote) $quote = null;
                $i++;
                continue;
            }
            if (($c === '"' || $c === "'") && preg_match('/=\s*$/', substr($s, max(0, $i - 6), $i - max(0, $i - 6)))) {
                $quote = $c;
                $i++;
                continue;
            }
            if ($c === '>') {
                $prev = $i > 0 ? $s[$i - 1] : '';
                if ($prev !== '-' && $prev !== '=') {
                    return $i + 1;
                }
            }
            $i++;
        }
        return null;
    }

    /** Thuộc tính có trong thẻ (bỏ qua nội dung {{ }}). */
    public static function hasAttr($tag, $attr)
    {
        $clean = preg_replace('/\{\{.*?\}\}|\{!!.*?!!\}/s', '', $tag);
        return (bool) preg_match('/[\s"\']' . preg_quote($attr, '/') . '\s*=/i', $clean);
    }

    /** Thẻ nằm trong chuỗi JS (vd: '<img src="' + x + '">') — bỏ qua khi chấm điểm. */
    public static function isJsString($tag)
    {
        return (bool) preg_match('/["\']\s*\+|\+\s*["\']|\$\{/', $tag);
    }
}
