<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Tự động dịch tên màu sắc sản phẩm (chạy trực tiếp bằng từ điển nội bộ, 0 token AI, 0 cron job).
 */
class ColorTranslator
{
    /** @var array */
    private static $dbCache = [];

    /**
     * Dịch tên màu sang locale đích (hiện hỗ trợ 'en').
     *
     * @param  string|null  $name
     * @param  string|null  $locale
     * @return string|null
     */
    public static function translate($name, $locale = 'en')
    {
        if ($name === null) {
            return null;
        }

        $trimmed = trim((string) $name);
        if ($trimmed === '') {
            return $name;
        }

        $loc = $locale ?: (app()->getLocale() ?: 'vi');
        if ($loc !== 'en') {
            return $name;
        }

        $dict = self::enDictionary();
        $lower = mb_strtolower($trimmed, 'UTF-8');

        if (isset($dict[$lower])) {
            return $dict[$lower];
        }

        // Fallback: bỏ tiền tố "màu " (vd "Màu Xám", "Màu Đỏ Đô"...)
        if (mb_substr($lower, 0, 4, 'UTF-8') === 'màu ') {
            $stripped = trim(mb_substr($lower, 4, null, 'UTF-8'));
            if (isset($dict[$stripped])) {
                return $dict[$stripped];
            }
        }

        // Fallback: nếu tên màu đã là ASCII tiếng Anh chuẩn thì giữ/chuẩn hóa nhẹ, không cần dịch AI
        if (preg_match('/^[\x20-\x7E]+$/', $trimmed)) {
            $clean = $trimmed;
            if (substr($clean, -1) === ')' && strpos($clean, '(') === false) {
                $clean = rtrim($clean, ')');
            }
            if ($clean === strtoupper($clean) || $clean === strtolower($clean)) {
                return ucwords(strtolower($clean));
            }
            return $clean;
        }

        // Fallback DB theo tên màu trùng (nếu màu lạ đã từng được dịch trước đó cho 1 dòng cùng tên)
        $cacheKey = $loc . '|' . $lower;
        if (!array_key_exists($cacheKey, self::$dbCache)) {
            try {
                $row = DB::table('entity_translations as et')
                    ->join('colors as c', 'c.id', '=', 'et.entity_id')
                    ->where('et.entity_type', 'color')
                    ->where('et.locale', $loc)
                    ->where('et.field', 'name')
                    ->whereRaw('LOWER(TRIM(c.name)) = ?', [$lower])
                    ->whereNotNull('et.value')
                    ->where('et.value', '<>', '')
                    ->orderByDesc('et.is_locked')
                    ->first(['et.value']);

                self::$dbCache[$cacheKey] = $row ? (string) $row->value : null;
            } catch (\Throwable $e) {
                self::$dbCache[$cacheKey] = null;
            }
        }

        if (self::$dbCache[$cacheKey] !== null && self::$dbCache[$cacheKey] !== '') {
            return self::$dbCache[$cacheKey];
        }

        return $trimmed;
    }

    /**
     * Từ điển tên màu VI -> EN chuẩn Laptop/PC.
     *
     * @return array
     */
    private static function enDictionary()
    {
        return [
            'đen'                 => 'Black',
            'màu đen'             => 'Black',
            'đe'                  => 'Black',
            'đen nhám'            => 'Matte Black',
            'đen không gian'      => 'Space Black',
            'đen tinh tú'         => 'Star Black',
            'bạc'                 => 'Silver',
            'màu bạc'             => 'Silver',
            'sliver'              => 'Silver',
            'silver)'             => 'Silver',
            'xám'                 => 'Gray',
            'xán'                 => 'Gray',
            'xám không gian'      => 'Space Gray',
            'trắng'               => 'White',
            'trắng ngọc'          => 'Pearl White',
            'đen xám'             => 'Dark Gray',
            'xám đen'             => 'Dark Gray',
            'vàng'                => 'Gold',
            'vàng đồng'           => 'Bronze Gold',
            'vàng hồng'           => 'Rose Gold',
            'xanh'                => 'Blue',
            'xanh dương'          => 'Blue',
            'xanh đen'            => 'Dark Blue',
            'xanh lam trầm'       => 'Quiet Blue',
            'xanh lá'             => 'Green',
            'xanh lá cây'         => 'Green',
            'xanh ngọc'           => 'Turquoise',
            'xanh rêu'            => 'Moss Green',
            'đỏ'                  => 'Red',
            'đỏ đô'               => 'Burgundy',
            'xám bạc'             => 'Silver Gray',
            'bạc xám'             => 'Silver Gray',
            'trắng bạc'           => 'Silver White',
            'bạc đen'             => 'Black Silver',
            'đen bạc'             => 'Black Silver',
            'xám xanh'            => 'Blue Gray',
            'xanh xám'            => 'Gray Blue',
            'xanh tím'            => 'Blue Purple',
            'hồng'                => 'Pink',
            'tím'                 => 'Purple',
            'tím bạc'             => 'Purple Silver',
            'tím nhạt'            => 'Light Purple',
            'nâu'                 => 'Brown',
            'nau'                 => 'Brown',
            'cam'                 => 'Orange',
            'kem'                 => 'Cream',
            'be'                  => 'Beige',
            'mặc định'            => 'Default',
            'mã đỏ'               => 'Red Code',
            'mã xanh'             => 'Blue Code',
            'mã vàng'             => 'Yellow Code',
            'mã mới'              => 'New Code',
            'petinum'             => 'Platinum',
            'patinum'             => 'Platinum',
            'grey'                => 'Gray',
            'gray'                => 'Gray',
            'black'               => 'Black',
            'silver'              => 'Silver',
            'white'               => 'White',
            'gold'                => 'Gold',
            'blue'                => 'Blue',
            'dark gray'           => 'Dark Gray',
            'dark green'          => 'Dark Green',
            'star black'          => 'Star Black',
            'quiet blue'          => 'Quiet Blue',
            'burgundy'            => 'Burgundy',
            'platinum'            => 'Platinum',
            'storm grey'          => 'Storm Grey',
            'space gray'          => 'Space Gray',
            'sky'                 => 'Sky',
            'premium gray'        => 'Premium Gray',
            'titan gray'          => 'Titan Gray',
            'aluminum titan grey' => 'Aluminum Titan Grey',
            'lunar gray'          => 'Lunar Gray',
            'light gray'          => 'Light Gray',
            'mist blue'           => 'Mist Blue',
            'aqua celadon'        => 'Aqua Celadon',
            'starlight'           => 'Starlight',
            'platinum silver'     => 'Platinum Silver',
            'midnight'            => 'Midnight',
            'slate grey'          => 'Slate Grey',
            'star blue'           => 'Star Blue',
            'pebble green'        => 'Pebble Green',
            'celestial blue'      => 'Celestial Blue',
            'titanium'            => 'Titanium',
            'mint'                => 'Mint',
            'peach'               => 'Peach',
            'rose gold'           => 'Rose Gold',
            'cobalt blue'         => 'Cobalt Blue',
            'pastel blue'         => 'Pastel Blue',
            'ice blue'            => 'Ice Blue',
            'star grey'           => 'Star Grey',
            'glacier'             => 'Glacier',
            'mystic bronze'       => 'Mystic Bronze',
            'indigo blue'         => 'Indigo Blue',
            'cloud grey'          => 'Cloud Grey',
            'aluminum'            => 'Aluminum',
            'shadow black'        => 'Shadow Black',
            'eclipse gray'        => 'Eclipse Gray',
            'green'               => 'Green',
            'abyss blue'          => 'Abyss Blue',
            'almond'              => 'Almond',
            'performance blue'    => 'Performance Blue',
        ];
    }
}
