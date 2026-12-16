<?php

namespace App\Support;

/**
 * Bộ dịch HTML thông số kỹ thuật (noibat_param, beauty_param, long_param)
 * sử dụng từ điển nội bộ PHP (0 token AI) + ghép bảng dịch gộp trùng cho các cụm chữ tự do còn sót.
 *
 * Bảo toàn 100% thẻ HTML, class, style, icon, SVG và dữ liệu số/SKU.
 */
class SpecHtmlTranslator
{
    /** @var array|null */
    private static $lowerLabelMap = null;

    /**
     * Kiểm tra chuỗi có chứa ký tự tiếng Việt có dấu hay không.
     *
     * @param  string|null  $text
     * @return bool
     */
    public static function hasVietnamese($text)
    {
        if ($text === null || $text === '') {
            return false;
        }

        $decoded = html_entity_decode((string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_match(
            '/[àáạảãâầấậẩẫăằắặẳẵèéẹẻẽêềếệểễìíịỉĩòóọỏõôồốộổỗơờớợởỡùúụủũưừứựửữỳýỵỷỹđ]/iu',
            $decoded
        ) === 1;
    }

    /**
     * Dịch HTML bằng từ điển nội bộ PHP (0 token AI).
     *
     * @param  string|null  $html
     * @param  string       $locale
     * @return string
     */
    public static function translateHtmlLocal($html, $locale = 'en')
    {
        return self::translateHtmlWithMap($html, [], $locale);
    }

    /**
     * Trích xuất danh sách các cụm text tiếng Việt duy nhất vẫn còn sót lại
     * sau khi đã chạy qua từ điển nội bộ.
     *
     * @param  string|null  $html
     * @param  string       $locale
     * @return array
     */
    public static function extractRemainingVietnameseSegments($html, $locale = 'en')
    {
        $raw = (string) ($html ?? '');
        if ($locale !== 'en' || trim($raw) === '') {
            return [];
        }

        $localTranslated = self::translateHtmlLocal($raw, $locale);
        $parts = preg_split('/(<[^>]+>)/u', $localTranslated, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (!is_array($parts)) {
            return [];
        }

        $unique = [];
        foreach ($parts as $part) {
            if ($part === '' || $part[0] === '<') {
                continue;
            }
            $core = self::normalizeTextSegment($part);
            if ($core === '' || !self::hasVietnamese($core)) {
                continue;
            }
            $unique[$core] = $core;
        }

        return array_values($unique);
    }

    /**
     * Dịch HTML kết hợp từ điển nội bộ + bảng map cụm từ [vi => en] (đã gộp trùng).
     *
     * @param  string|null  $html
     * @param  array        $phraseMap
     * @param  string       $locale
     * @return string
     */
    public static function translateHtmlWithMap($html, array $phraseMap = [], $locale = 'en')
    {
        $raw = (string) ($html ?? '');
        if ($locale !== 'en' || trim($raw) === '') {
            return $raw;
        }

        $parts = preg_split('/(<[^>]+>)/u', $raw, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (!is_array($parts)) {
            return $raw;
        }

        $out = '';
        foreach ($parts as $part) {
            if ($part === '' || $part[0] === '<') {
                $out .= $part;
                continue;
            }

            $out .= self::translateTextSegment($part, $phraseMap);
        }

        return $out;
    }

    /**
     * Tách khoảng trắng đầu/cuối (gồm cả &nbsp;) và dịch phần text cốt lõi ở giữa.
     *
     * @param  string  $segment
     * @param  array   $phraseMap
     * @return string
     */
    private static function translateTextSegment($segment, array $phraseMap)
    {
        if (trim($segment) === '') {
            return $segment;
        }

        // Giữ nguyên khoảng trắng & &nbsp; đầu/cuối
        if (!preg_match('/^((?:\s|&nbsp;|&#160;)*)(.*?)((?:\s|&nbsp;|&#160;)*)$/us', $segment, $m)) {
            return $segment;
        }

        $leading  = $m[1];
        $coreRaw  = $m[2];
        $trailing = $m[3];

        if ($coreRaw === '') {
            return $segment;
        }

        $decoded = trim(str_replace("\xC2\xA0", ' ', html_entity_decode($coreRaw, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        if ($decoded === '') {
            return $segment;
        }

        $translated = self::translateCorePhrase($decoded, $phraseMap);
        if ($translated === $decoded) {
            return $segment;
        }

        return $leading . htmlspecialchars($translated, ENT_NOQUOTES, 'UTF-8') . $trailing;
    }

    /**
     * Chuẩn hóa 1 đoạn text bên ngoài tag HTML để đối chiếu key trong phraseCache.
     *
     * @param  string  $segment
     * @return string
     */
    private static function normalizeTextSegment($segment)
    {
        $cleaned = str_replace(['&nbsp;', '&#160;', "\xC2\xA0"], ' ', $segment);
        $decoded = html_entity_decode($cleaned, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace('/\s+/u', ' ', $decoded));
    }

    /**
     * Dịch một đoạn text (ưu tiên map AI đã lưu -> từ điển nhãn cố định -> cụm từ thông dụng).
     *
     * @param  string  $text
     * @param  array   $phraseMap
     * @return string
     */
    private static function translateCorePhrase($text, array $phraseMap)
    {
        $normalized = trim(preg_replace('/\s+/u', ' ', $text));

        // 0. Kiểm tra trực tiếp trong bảng map gộp trùng nếu có
        if (isset($phraseMap[$normalized]) && trim((string) $phraseMap[$normalized]) !== '') {
            return (string) $phraseMap[$normalized];
        }

        // 1. Tra cứu exact label / heading (hỗ trợ có hoặc không có dấu ':' cuối)
        $hasColon = substr($normalized, -1) === ':';
        $baseKey = $hasColon ? rtrim(substr($normalized, 0, -1)) : $normalized;
        $labelMap = self::getLowerLabelMap();
        $lowerBase = mb_strtolower($baseKey, 'UTF-8');

        if (isset($labelMap[$lowerBase])) {
            return $labelMap[$lowerBase] . ($hasColon ? ':' : '');
        }

        // Xử lý riêng nhãn "Bảo hành <linh kiện>:" ở PC lắp ráp
        if (preg_match('/^B[aả]o h[aà]nh\s+(.+)$/iu', $baseKey, $wm)) {
            $partName = trim($wm[1]);
            $partLower = mb_strtolower($partName, 'UTF-8');
            if (isset($labelMap[$partLower])) {
                $partName = $labelMap[$partLower];
            }
            return $partName . ' Warranty' . ($hasColon ? ':' : '');
        }

        // 2. Nếu không chứa dấu tiếng Việt -> giữ nguyên thông số kỹ thuật chuẩn (Intel Core, RTX, SSD...)
        if (!self::hasVietnamese($normalized)) {
            return $text;
        }

        // 3. Áp dụng từ điển cụm từ & regex (sắp xếp dài -> ngắn)
        $afterLocal = self::applyPhraseAndRegexReplacements($normalized);

        // Kiểm tra lại với bảng map AI sau bước thay thế cục bộ
        if (isset($phraseMap[$afterLocal]) && trim((string) $phraseMap[$afterLocal]) !== '') {
            return (string) $phraseMap[$afterLocal];
        }

        return $afterLocal;
    }

    /**
     * Thay thế các cụm giá trị thông dụng bằng quy tắc từ điển & regex.
     *
     * @param  string  $text
     * @return string
     */
    private static function applyPhraseAndRegexReplacements($text)
    {
        $out = $text;

        foreach (self::enPhraseDictionary() as $vi => $en) {
            if (mb_stripos($out, $vi, 0, 'UTF-8') !== false) {
                $out = str_ireplace($vi, $en, $out);
            }
        }

        // Quy tắc số lượng kèm đơn vị tiếng Việt
        $patterns = [
            '/(\d+)\s*th[aá]ng/iu'             => '$1 months',
            '/(\d+)\s*n[aă]m/iu'               => '$1 years',
            '/(\d+)\s*nh[aâ]n/iu'              => '$1 cores',
            '/(\d+)\s*lu[oồ]ng/iu'             => '$1 threads',
            '/(\d+)\s*c[oổ]ng/iu'              => '$1 ports',
            '/(\d+)\s*t[oờ]/iu'                => '$1 sheets',
            '/(\d+)\s*trang/iu'                => '$1 pages',
            '/(\d+)\s*n[uú]t(\s*b[aấ]m)?/iu'   => '$1 buttons',
            '/(\d+)\s*m[aà]u/iu'               => '$1 colors',
            '/(?<![\p{L}\p{N}])C[oó](?![\p{L}\p{N}])/u'     => 'Yes',
            '/(?<![\p{L}\p{N}])Kh[oô]ng(?![\p{L}\p{N}])/u'  => 'No',
        ];

        foreach ($patterns as $regex => $replace) {
            $out = preg_replace($regex, $replace, $out);
        }

        return trim(preg_replace('/\s{2,}/u', ' ', $out));
    }

    /**
     * Cache bản đồ nhãn lower-case để tra cứu O(1).
     *
     * @return array
     */
    private static function getLowerLabelMap()
    {
        if (self::$lowerLabelMap !== null) {
            return self::$lowerLabelMap;
        }

        $map = [];
        foreach (self::enLabelDictionary() as $vi => $en) {
            $map[mb_strtolower(trim($vi), 'UTF-8')] = $en;
        }
        self::$lowerLabelMap = $map;

        return self::$lowerLabelMap;
    }

    /**
     * Từ điển toàn bộ tiêu đề mục & nhãn trường từ makeThongso.php và makeNoibat.php.
     *
     * @return array
     */
    private static function enLabelDictionary()
    {
        return [
            // === Section Accordion Headers ===
            'Bộ xử lý'                            => 'Processor (CPU)',
            'Bộ vi xử lý'                         => 'Processor (CPU)',
            'Đồ họa (GPU)'                        => 'Graphics (GPU)',
            'Đồ họa'                              => 'Graphics',
            'Card đồ họa'                         => 'Graphics Card',
            'Bộ nhớ RAM, Ổ cứng'                  => 'RAM & Storage',
            'Bộ nhớ RAM & Ổ cứng'                 => 'RAM & Storage',
            'Bộ nhớ RAM'                          => 'RAM Memory',
            'Ổ cứng'                              => 'Storage',
            'Màn hình'                            => 'Display',
            'Cổng kết nối & tính năng mở rộng'    => 'Ports & Connectivity',
            'Cổng kết nối & Tính năng mở rộng'    => 'Ports & Connectivity',
            'Kết nối và Tính năng'                => 'Connectivity & Features',
            'Cổng kết nối và Khả năng kết nối'    => 'Ports & Connectivity',
            'Kích thước - Khối lượng - Pin'       => 'Dimensions, Weight & Battery',
            'Kích thước - Trọng lượng'            => 'Dimensions & Weight',
            'Kích thước - Khối lượng'             => 'Dimensions & Weight',
            'Kích thước & Trọng lượng'            => 'Dimensions & Weight',
            'Kích thước - Khối lượng - Nguồn điện'=> 'Dimensions, Weight & Power',
            'Tình trạng bảo hành'                 => 'Warranty Status',
            'Thông tin chung'                     => 'General Information',
            'Thông tin chung & Tương thích'       => 'General Info & Compatibility',
            'Thông số quét'                       => 'Scan Specifications',
            'Thông số in'                         => 'Print Specifications',
            'Thông số kỹ thuật'                   => 'Technical Specifications',
            'Tính năng bổ sung'                   => 'Additional Features',
            'Hệ điều hành và Tương thích'         => 'OS & Compatibility',
            'Pin & Hệ điều hành'                  => 'Battery & OS',
            'Âm thanh & Camera'                   => 'Audio & Camera',
            'Thông số nổi bật'                    => 'Key Specifications',

            // === CPU / NPU ===
            'Công nghệ CPU'                       => 'CPU Technology',
            'Dòng CPU'                            => 'CPU Series',
            'Tên CPU'                             => 'CPU Model',
            'Số nhân'                             => 'Cores',
            'Số luồng'                            => 'Threads',
            'Tốc độ CPU'                          => 'CPU Clock Speed',
            'Tốc độ tối đa'                       => 'Max Turbo Speed',
            'Bộ nhớ đệm'                          => 'Cache',
            'NPU'                                 => 'NPU',
            'Hiệu năng AI (TOPS)'                 => 'AI Performance (TOPS)',

            // === GPU ===
            'Card màn hình'                       => 'Graphics Card',
            'Chip đồ họa'                         => 'GPU Chip',

            // === RAM & Storage ===
            'RAM'                                 => 'RAM',
            'Dung lượng RAM'                      => 'RAM Capacity',
            'Loại RAM'                            => 'RAM Type',
            'Tốc độ Bus RAM'                      => 'RAM Bus Speed',
            'Hỗ trợ RAM tối đa'                   => 'Max Supported RAM',
            'Số khe RAM'                          => 'RAM Slots',
            'Dung lượng ổ cứng'                   => 'Storage Capacity',
            'Khe mở rộng'                         => 'Expansion Slots',

            // === Display ===
            'Kích thước màn hình'                 => 'Screen Size',
            'Độ phân giải'                        => 'Resolution',
            'Tần số quét'                         => 'Refresh Rate',
            'Độ phủ màu'                          => 'Color Gamut',
            'Công nghệ màn hình'                  => 'Display Technology',
            'Công nghệ tấm nền'                   => 'Panel Type',
            'Tấm nền'                             => 'Panel',
            'Tỷ lệ khung hình'                    => 'Aspect Ratio',
            'Độ sáng'                             => 'Brightness',
            'Tốc độ phản hồi'                     => 'Response Time',
            'Khoảng cách điểm ảnh'                => 'Pixel Pitch',
            'Góc nhìn'                            => 'Viewing Angle',
            'Tỷ lệ tương phản'                    => 'Contrast Ratio',
            'Bề mặt màn hình'                     => 'Screen Surface',
            'Độ cong'                             => 'Curvature',
            'Cảm ứng'                             => 'Touchscreen',
            'Công nghệ đồng bộ'                   => 'Sync Technology',
            'Tính năng đặc biệt'                  => 'Special Features',

            // === Ports, Wireless, Battery, OS ===
            'Cổng giao tiếp'                      => 'Ports',
            'Cổng kết nối'                        => 'Connectivity Ports',
            'Kết nối không dây'                   => 'Wireless Connectivity',
            'Kết nối mạng'                        => 'Network Connectivity',
            'Kết nối'                             => 'Connectivity',
            'Bàn phím'                            => 'Keyboard',
            'Đèn bàn phím'                        => 'Keyboard Backlight',
            'Touchpad'                            => 'Touchpad',
            'Camera'                              => 'Camera',
            'Webcam'                              => 'Webcam',
            'Micro'                               => 'Microphone',
            'Loa'                                 => 'Speakers',
            'Âm thanh'                            => 'Audio',
            'Công nghệ âm thanh'                  => 'Audio Technology',
            'Bảo mật'                             => 'Security',
            'Thông tin Pin'                       => 'Battery',
            'Pin'                                 => 'Battery',
            'Dung lượng Pin'                      => 'Battery Capacity',
            'Bộ sạc'                              => 'Power Adapter',
            'Công suất sạc'                       => 'Charging Power',
            'Hệ điều hành'                        => 'Operating System',
            'Hỗ trợ hệ điều hành'                 => 'Supported OS',
            'Hệ điều hành tương thích'            => 'Compatible OS',
            'Tiện ích khác'                       => 'Other Features',
            'Chất liệu'                           => 'Material',
            'Chất liệu vỏ'                        => 'Chassis Material',
            'Thiết kế'                            => 'Design',

            // === Dimensions & Weight ===
            'Kích thước'                          => 'Dimensions',
            'Kích thước (WxDxH)'                  => 'Dimensions (W x D x H)',
            'Kích thước đóng gói (WxDxH)'         => 'Package Dimensions (W x D x H)',
            'Kích thước tối thiểu (W x D x H)'    => 'Minimum Dimensions (W x D x H)',
            'Kích thước tối đa (W x D x H)'       => 'Maximum Dimensions (W x D x H)',
            'Trọng lượng'                         => 'Weight',
            'Khối lượng'                          => 'Weight',
            'Cân nặng'                            => 'Weight',
            'Trọng lượng đóng gói'                => 'Package Weight',
            'Màu sắc'                             => 'Color',
            'Xuất xứ'                             => 'Origin',
            'Năm ra mắt'                          => 'Release Year',
            'Thời điểm ra mắt'                    => 'Launch Year',

            // === General Info / Office / Printer / Scanner / Accessory ===
            'Tên máy'                             => 'Product Name',
            'Tên sản phẩm'                        => 'Product Name',
            'Mã sản phẩm'                         => 'Product SKU',
            'Model'                               => 'Model',
            'Thương hiệu'                         => 'Brand',
            'Hãng sản xuất'                       => 'Manufacturer',
            'Tình trạng'                          => 'Condition',
            'Tình trạng sản phẩm'                 => 'Condition',
            'Bảo hành'                            => 'Warranty',
            'Thông tin bảo hành'                  => 'Warranty Info',
            'Thời gian bảo hành'                  => 'Warranty Period',
            'Tương thích'                         => 'Compatibility',
            'Thiết bị tương thích'                => 'Compatible Devices',
            'Loại máy'                            => 'Device Type',
            'Chức năng'                           => 'Functions',
            'Độ phân giải in'                     => 'Print Resolution',
            'Tốc độ in'                           => 'Print Speed',
            'Khổ giấy'                            => 'Paper Size',
            'Độ phân giải quét quang học'         => 'Optical Scan Resolution',
            'Độ phân giải phần cứng'              => 'Hardware Resolution',
            'Cài đặt độ phân giải đầu ra'        => 'Output Resolution Settings',
            'Độ sâu bit'                          => 'Bit Depth',
            'Tốc độ nạp tự động'                  => 'Auto Feed Speed',
            'Công suất khay nạp tự động'          => 'ADF Capacity',
            'Định dạng tập tin scan'              => 'Scan File Formats',
            'Loại giấy ảnh media'                 => 'Supported Media Types',
            'Kích thước chụp quét (ADF), tối đa'  => 'Max Scan Size (ADF)',
            'Kích thước chụp quét (ADF), tối thiểu'=> 'Min Scan Size (ADF)',
            'Nguồn sáng'                          => 'Light Source',
            'Cấp độ hình ảnh thang độ xám'        => 'Grayscale Levels',
            'Bảng điều khiển'                     => 'Control Panel',
            'Tùy chọn chụp quét (ADF)'            => 'ADF Scan Options',
            'Chu kỳ hoạt động hàng ngày'          => 'Daily Duty Cycle',
            'Bộ nhớ'                              => 'Memory',
            'Công suất'                           => 'Power Consumption',
            'Thông số năng lượng / Tính năng'     => 'Power & Key Features',
            'Độ phân giải (DPI)'                  => 'Resolution (DPI)',
            'Số nút bấm'                          => 'Buttons',
            'Khoảng cách kết nối'                 => 'Wireless Range',
            'Chiều dài dây'                       => 'Cable Length',
            'Chuẩn sạc'                           => 'Charging Standard',
            'Cổng đầu vào'                        => 'Input Port',
            'Cổng đầu ra'                         => 'Output Port',
            'Tốc độ đọc'                          => 'Read Speed',
            'Tốc độ ghi'                          => 'Write Speed',
            'Chuẩn giao tiếp'                     => 'Interface Standard',
            'Khả năng chống nước'                 => 'Water Resistance',
            'Số ngăn'                             => 'Compartments',
            'Vừa với laptop'                      => 'Fits Laptops Up To',

            // === PC Part Warranties ===
            'Vỏ Case'                             => 'PC Case',
            'Nguồn'                               => 'PSU',
            'Tản nhiệt'                           => 'Cooler',
            'Bo mạch chủ'                         => 'Motherboard',
            'Mainboard'                           => 'Motherboard',
        ];
    }

    /**
     * Từ điển cụm giá trị thông dụng VI -> EN (đã sắp xếp từ dài tới ngắn).
     *
     * @return array
     */
    private static function enPhraseDictionary()
    {
        return [
            'Mới 100% nguyên seal, chính hãng'    => '100% Brand New Sealed, Official',
            'Mới 100% chính hãng'                 => '100% Brand New Official',
            'Mới 100% nhập khẩu'                  => '100% Brand New Imported',
            'Mới 100% nguyên seal'                => '100% Brand New Sealed',
            'Hỗ trợ khe cắm HDD SATA'            => 'Supports SATA HDD slot',
            'Hỗ trợ khe cắm SSD'                  => 'Supports SSD slot',
            'Chống chói Anti Glare'               => 'Anti-Glare',
            'Chống chói Anti-Glare'               => 'Anti-Glare',
            'Chống chói Anti-glare'               => 'Anti-Glare',
            'Chống nhìn trộm'                     => 'Privacy Filter',
            'Không hỗ trợ nâng cấp'               => 'Not upgradeable',
            'Bảo hành chính hãng'                 => 'Official Warranty',
            'Bảo hành tại cửa hàng'               => 'Store Warranty',
            'Cảm biến vân tay'                    => 'Fingerprint Sensor',
            'Bảo mật vân tay'                     => 'Fingerprint Reader',
            'Nhận diện khuôn mặt'                 => 'Face Recognition',
            'Mở khóa khuôn mặt'                   => 'Face Unlock',
            'Đèn nền bàn phím'                    => 'Backlit Keyboard',
            'Đèn nền đơn sắc'                     => 'Single-color Backlight',
            'Đèn nền RGB'                         => 'RGB Backlight',
            'Màn hình cảm ứng'                    => 'Touchscreen',
            'Không cảm ứng'                       => 'Non-touch',
            'Card tích hợp'                       => 'Integrated GPU',
            'Card rời'                            => 'Dedicated GPU',
            'Đồ họa tích hợp'                     => 'Integrated Graphics',
            'Khi tải nặng'                        => 'Under heavy load',
            'khi tải nặng'                        => 'under heavy load',
            'Tối đa'                              => 'Max',
            'tối đa'                              => 'max',
            'Lên đến'                             => 'Up to',
            'lên đến'                             => 'up to',
            'Lên tới'                             => 'Up to',
            'lên tới'                             => 'up to',
            'Nguyên bản'                          => 'Original',
            'nguyên bản'                          => 'original',
            'nâng cấp thêm'                       => 'upgraded +',
            'Nâng cấp'                            => 'Upgraded',
            'nâng cấp'                            => 'upgraded',
            'Hỗ trợ khe cắm'                      => 'Supports slot',
            'hỗ trợ khe cắm'                      => 'supports slot',
            'Có thể nâng cấp'                     => 'Upgradeable',
            'cùng với'                            => 'with',
            'Không có sẵn'                        => 'Not included',
            'Không hỗ trợ'                        => 'Not supported',
            'không hỗ trợ'                        => 'not supported',
            'Không áp dụng'                       => 'N/A',
            'Không xác định'                      => 'N/A',
            'Đang cập nhật'                       => 'Updating',
            'Có hỗ trợ'                           => 'Supported',
            'có hỗ trợ'                           => 'supported',
            'Không có'                            => 'None',
            'không có'                            => 'none',
            'Jack tai nghe'                       => 'Audio Jack',
            'vĩnh viễn'                           => 'Lifetime',
            'chính hãng'                          => 'Official',
            'nhập khẩu'                           => 'Imported',
            'bản quyền'                           => 'Licensed',
            'Vỏ kim loại'                         => 'Metal chassis',
            'Vỏ nhôm nguyên khối'                 => 'Aluminum unibody chassis',
            'Vỏ nhôm'                             => 'Aluminum chassis',
            'Vỏ nhựa'                             => 'Plastic chassis',
            'Chống nước'                          => 'Water-resistant',
            'Chống sốc'                           => 'Shockproof',
            'Chống ồn chủ động'                   => 'Active Noise Cancellation',
            'Chống ồn'                            => 'Noise Cancellation',
            'Chống chói'                          => 'Anti-Glare',
            'Cảm ứng'                             => 'Touchscreen',
            'bên ngoài'                           => 'external',
            'bên trong'                           => 'internal',
            'trang/phút'                          => 'ppm',
            'hình/phút'                           => 'ipm',
            'Tiêu chuẩn'                          => 'Standard',
            'Tự động'                             => 'Auto',
            'Mới 100%'                            => '100% Brand New',
            'trên bo mạch'                        => 'onboard',
            'hàn chết'                            => 'soldered',
            'khe rời'                             => 'SO-DIMM slot',
            'khe trống'                           => 'free slot',
            'đọc thẻ nhớ'                         => 'card reader',
            'Đầu đọc thẻ'                         => 'Card reader',
            'khóa vân tay'                        => 'fingerprint reader',
            'bảo mật'                             => 'security',
            'sẵn sàng'                            => 'ready',
            'tự động tắt'                         => 'auto-off',
            'quét'                                => 'scanning',
            'ngủ'                                 => 'sleep',
            'tắt'                                 => 'off',
            'Hỗ trợ'                              => 'Supports',
            'hỗ trợ'                              => 'supports',
            'hoặc'                                => 'or',
            'và'                                  => 'and',
            'kèm'                                 => 'with',
            'tại chỗ'                             => 'on-site',
            'tận nơi'                             => 'on-site',
            'Màu Đen'                             => 'Black',
            'Màu Bạc'                             => 'Silver',
            'Màu Xám'                             => 'Gray',
            'Màu Trắng'                           => 'White',
            'Màu Xanh'                            => 'Blue',
            'Màu Hồng'                            => 'Pink',
            'Đen'                                 => 'Black',
            'Bạc'                                 => 'Silver',
            'Xám'                                 => 'Gray',
            'Trắng'                               => 'White',
        ];
    }
}
