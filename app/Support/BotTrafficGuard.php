<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Bảo vệ website trước crawler/scraper từ Trung Quốc và bot headless làm nhiễu GA4.
 * Hoạt động độc lập ở tầng PHP/Laravel (không phụ thuộc Cloudflare hay extension GeoIP),
 * đồng thời tương thích tự động khi bật Cloudflare proxy (`CF-Connecting-IP`, `CF-IPCountry`).
 */
class BotTrafficGuard
{
    /** @var string|null */
    private static $v4Bin = null;

    /** @var string|null */
    private static $v6Bin = null;

    /**
     * Dải IPv4 chính thức của Cloudflare để chỉ tin cậy header CF-Connecting-IP / CF-IPCountry
     * khi kết nối TCP thực sự đi qua proxy Cloudflare (tránh hacker giả mạo header).
     */
    const CLOUDFLARE_IPV4_CIDRS = [
        '173.245.48.0/20',
        '103.21.244.0/22',
        '103.22.200.0/22',
        '103.31.4.0/22',
        '141.101.64.0/18',
        '108.162.192.0/18',
        '190.93.240.0/20',
        '188.114.96.0/20',
        '197.234.240.0/22',
        '198.41.128.0/17',
        '162.158.0.0/15',
        '104.16.0.0/13',
        '104.24.0.0/14',
        '172.64.0.0/13',
        '131.0.72.0/22',
    ];

    /**
     * Trả về kết quả đánh giá request hiện tại:
     * ['action' => 'allow'|'block'|'throttle', 'reason' => string, 'ip' => string, 'suppress_tracking' => bool].
     */
    public static function evaluate(Request $request)
    {
        if (!config('antibot.enabled', true)) {
            return ['action' => 'allow', 'reason' => 'disabled', 'ip' => '', 'suppress_tracking' => false];
        }

        $clientInfo = self::resolveClientIp($request);
        $ip = $clientInfo['ip'];
        $remoteAddr = $clientInfo['remote_addr'];
        $countryCode = $clientInfo['country'];

        if (self::isExemptRequest($request, $ip, $remoteAddr)) {
            return ['action' => 'allow', 'reason' => 'exempt', 'ip' => $ip, 'suppress_tracking' => false];
        }

        $ua = trim((string) $request->userAgent());
        $fromChina = self::isChinaOrigin($ip, $remoteAddr, $countryCode);
        $isGoodBot = self::isAllowedGoodBot($ua);

        // Chặn ngay truy cập từ Trung Quốc (IP APNIC CN hoặc header quốc gia CN).
        // Googlebot/Bingbot thật không crawl từ IP nội địa Trung Quốc, nên giả mạo UA từ IP CN vẫn bị chặn.
        if (config('antibot.block_china', true) && $fromChina) {
            self::recordBlockedHit('china_ip', $ip, $ua, $request);
            return ['action' => 'block', 'reason' => 'china_ip', 'ip' => $ip, 'suppress_tracking' => true];
        }

        // Cho phép các bot tìm kiếm / xem trước liên kết uy tín (ngoài lãnh thổ CN)
        if ($isGoodBot) {
            return ['action' => 'allow', 'reason' => 'verified_good_bot', 'ip' => $ip, 'suppress_tracking' => true];
        }

        // Chặn bot/crawler xấu hoặc công cụ scrape tự động qua User-Agent
        if (config('antibot.block_bad_ua', true) && self::isBadBotUserAgent($ua, $request)) {
            self::recordBlockedHit('bad_ua', $ip, $ua, $request);
            return ['action' => 'block', 'reason' => 'bad_ua', 'ip' => $ip, 'suppress_tracking' => true];
        }

        // Chặn request HTML GET giả danh trình duyệt Mozilla/5.0 nhưng thiếu header Accept-Language chuẩn
        if (config('antibot.strict_browser_headers', true) && self::hasMissingLanguageBotPattern($request, $ua)) {
            self::recordBlockedHit('missing_accept_lang', $ip, $ua, $request);
            return ['action' => 'block', 'reason' => 'missing_accept_lang', 'ip' => $ip, 'suppress_tracking' => true];
        }

        // Giới hạn tần suất crawl quá nhanh trên từng IP & lớp mạng /24 đối với trang HTML
        if (config('antibot.rate_limit_enabled', true) && self::isHtmlPageRequest($request)) {
            $limitReason = self::checkHtmlRateLimit($ip);
            if ($limitReason !== null) {
                self::recordBlockedHit($limitReason, $ip, $ua, $request);
                return ['action' => 'throttle', 'reason' => $limitReason, 'ip' => $ip, 'suppress_tracking' => true];
            }
        }

        // Nếu trình duyệt gửi Accept-Language thuần Trung Quốc (zh-CN / zh-Hans) khi đi Direct, vẫn không bắn GA4
        $acceptLang = strtolower((string) $request->header('Accept-Language', ''));
        $suppressTracking = preg_match('/^zh(?:-[a-z]{2,4})?\b/', $acceptLang) === 1;

        return [
            'action'            => 'allow',
            'reason'            => 'ok',
            'ip'                => $ip,
            'suppress_tracking' => $suppressTracking,
        ];
    }

    /**
     * Giải mã IP khách thật an toàn: ưu tiên REMOTE_ADDR, chỉ đọc CF-Connecting-IP / X-Forwarded-For
     * khi kết nối đi qua dải IP Cloudflare hoặc proxy nội bộ.
     */
    public static function resolveClientIp(Request $request)
    {
        $remoteAddr = trim((string) $request->server('REMOTE_ADDR', ''));
        $clientIp = $remoteAddr !== '' ? $remoteAddr : (string) $request->ip();
        $country = strtoupper(trim((string) $request->server('GEOIP_COUNTRY_CODE', $request->server('HTTP_GEOIP_COUNTRY_CODE', ''))));

        $behindCloudflare = $remoteAddr !== '' && self::isCloudflareProxyIp($remoteAddr);
        $behindPrivateProxy = $remoteAddr !== '' && self::isLocalOrPrivateIp($remoteAddr);

        if ($behindCloudflare) {
            $cfIp = trim((string) $request->server('HTTP_CF_CONNECTING_IP', ''));
            if (filter_var($cfIp, FILTER_VALIDATE_IP)) {
                $clientIp = $cfIp;
            }
            $cfCountry = strtoupper(trim((string) $request->server('HTTP_CF_IPCOUNTRY', '')));
            if ($cfCountry !== '' && $cfCountry !== 'XX') {
                $country = $cfCountry;
            }
        } elseif ($behindPrivateProxy) {
            $forwarded = (string) $request->header('CF-Connecting-IP', '');
            if ($forwarded !== '' && filter_var(trim($forwarded), FILTER_VALIDATE_IP)) {
                $clientIp = trim($forwarded);
            } else {
                $resolved = (string) $request->ip();
                if (filter_var($resolved, FILTER_VALIDATE_IP)) {
                    $clientIp = $resolved;
                }
            }
            $cfCountry = strtoupper(trim((string) $request->server('HTTP_CF_IPCOUNTRY', '')));
            if ($country === '' && $cfCountry !== '' && $cfCountry !== 'XX') {
                $country = $cfCountry;
            }
        }

        return [
            'ip'          => $clientIp,
            'remote_addr' => $remoteAddr,
            'country'     => $country,
        ];
    }

    /**
     * Kiểm tra IP có thuộc dải APNIC Trung Quốc (IPv4/IPv6) hoặc header quốc gia CN.
     */
    public static function isChinaOrigin($ip, $remoteAddr = '', $countryCode = '')
    {
        if (strtoupper((string) $countryCode) === 'CN') {
            return true;
        }
        if ($ip !== '' && self::isChinaIp($ip)) {
            return true;
        }
        if ($remoteAddr !== '' && $remoteAddr !== $ip && !self::isCloudflareProxyIp($remoteAddr) && !self::isLocalOrPrivateIp($remoteAddr)) {
            if (self::isChinaIp($remoteAddr)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Tìm kiếm nhị phân siêu nhanh trên tệp nhị phân dải IP CN (4+4 byte IPv4, 16+16 byte IPv6).
     */
    public static function isChinaIp($ip)
    {
        if (!is_string($ip) || $ip === '' || self::isLocalOrPrivateIp($ip)) {
            return false;
        }

        $packed = @inet_pton($ip);
        if ($packed === false) {
            return false;
        }

        $len = strlen($packed);
        if ($len === 4) {
            $bin = self::loadV4Binary();
            $recordSize = 8;
            $half = 4;
        } elseif ($len === 16) {
            $bin = self::loadV6Binary();
            $recordSize = 32;
            $half = 16;
        } else {
            return false;
        }

        $totalBytes = strlen($bin);
        if ($totalBytes < $recordSize) {
            return false;
        }

        $hi = (int) floor($totalBytes / $recordSize) - 1;
        $lo = 0;

        while ($lo <= $hi) {
            $mid = ($lo + $hi) >> 1;
            $offset = $mid * $recordSize;
            $start = substr($bin, $offset, $half);
            if (strcmp($packed, $start) < 0) {
                $hi = $mid - 1;
                continue;
            }
            $end = substr($bin, $offset + $half, $half);
            if (strcmp($packed, $end) > 0) {
                $lo = $mid + 1;
                continue;
            }
            return true;
        }

        return false;
    }

    /**
     * Đồng bộ tệp nhị phân IPv4/IPv6 CN từ nội dung APNIC delegated-apnic-latest.
     */
    public static function buildCnBinaryFromApnicText($rawContent, $v4OutPath, $v6OutPath)
    {
        $v4 = [];
        $v6 = [];

        $lines = preg_split("/\r\n|\n|\r/", (string) $rawContent);
        foreach ($lines as $line) {
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            $parts = explode('|', $line);
            if (count($parts) < 7 || $parts[0] !== 'apnic' || $parts[1] !== 'CN') {
                continue;
            }
            if (!in_array($parts[6], ['allocated', 'assigned'], true)) {
                continue;
            }

            if ($parts[2] === 'ipv4') {
                $startBin = @inet_pton($parts[3]);
                $count = (int) $parts[4];
                if ($startBin === false || strlen($startBin) !== 4 || $count <= 0) {
                    continue;
                }
                $bytes = array_values(unpack('C4', $startBin));
                $carry = $count - 1;
                for ($i = 3; $i >= 0 && $carry > 0; $i--) {
                    $sum = $bytes[$i] + ($carry & 0xFF);
                    $bytes[$i] = $sum & 0xFF;
                    $carry = ($carry >> 8) + ($sum >> 8);
                }
                if ($carry > 0) {
                    $endBin = "\xFF\xFF\xFF\xFF";
                } else {
                    $endBin = pack('C4', $bytes[0], $bytes[1], $bytes[2], $bytes[3]);
                }
                $v4[] = [$startBin, $endBin];
            } elseif ($parts[2] === 'ipv6') {
                $prefixLen = (int) $parts[4];
                $range = self::ipv6PrefixToBinaryRange($parts[3], $prefixLen);
                if ($range !== null) {
                    $v6[] = $range;
                }
            }
        }

        $mergedV4 = self::mergeBinaryIntervals($v4, 4);
        $mergedV6 = self::mergeBinaryIntervals($v6, 16);

        $v4Raw = '';
        foreach ($mergedV4 as $item) {
            $v4Raw .= $item[0] . $item[1];
        }
        $v6Raw = '';
        foreach ($mergedV6 as $item) {
            $v6Raw .= $item[0] . $item[1];
        }

        if ($v4Raw !== '') {
            @file_put_contents($v4OutPath, $v4Raw, LOCK_EX);
        }
        if ($v6Raw !== '') {
            @file_put_contents($v6OutPath, $v6Raw, LOCK_EX);
        }

        self::$v4Bin = null;
        self::$v6Bin = null;

        return [
            'v4_raw'    => count($v4),
            'v4_merged' => count($mergedV4),
            'v6_raw'    => count($v6),
            'v6_merged' => count($mergedV6),
            'v4_bytes'  => strlen($v4Raw),
            'v6_bytes'  => strlen($v6Raw),
        ];
    }

    private static function loadV4Binary()
    {
        if (self::$v4Bin !== null) {
            return self::$v4Bin;
        }
        $path = __DIR__ . DIRECTORY_SEPARATOR . 'cn_ipv4.bin';
        self::$v4Bin = is_file($path) ? (string) @file_get_contents($path) : '';
        return self::$v4Bin;
    }

    private static function loadV6Binary()
    {
        if (self::$v6Bin !== null) {
            return self::$v6Bin;
        }
        $path = __DIR__ . DIRECTORY_SEPARATOR . 'cn_ipv6.bin';
        self::$v6Bin = is_file($path) ? (string) @file_get_contents($path) : '';
        return self::$v6Bin;
    }

    private static function isExemptRequest(Request $request, $ip, $remoteAddr)
    {
        $serverAddr = (string) $request->server('SERVER_ADDR', '');
        if ($serverAddr !== '' && ($ip === $serverAddr || $remoteAddr === $serverAddr)) {
            return true;
        }

        if ($ip === '' || self::isLocalOrPrivateIp($ip)) {
            return true;
        }

        $whitelist = config('antibot.allow_ips', []);
        if (is_array($whitelist) && in_array($ip, $whitelist, true)) {
            return true;
        }

        $path = ltrim(strtolower((string) $request->getPathInfo()), '/');
        if (preg_match('#^(vnpay|api/|robots\.txt$|sitemap.*\.xml$|merchant.*\.xml$|review_merchant.*\.xml$|_health|up$)#', $path)) {
            return true;
        }

        return false;
    }

    private static function isAllowedGoodBot($ua)
    {
        if ($ua === '') {
            return false;
        }
        $pattern = (string) config('antibot.good_ua_regex', '');
        return $pattern !== '' && preg_match($pattern, $ua) === 1;
    }

    private static function isBadBotUserAgent($ua, Request $request)
    {
        if ($ua === '') {
            $path = ltrim(strtolower((string) $request->getPathInfo()), '/');
            if ($path === 'robots.txt' || preg_match('#\.xml$#', $path)) {
                return false;
            }
            return true;
        }
        $pattern = (string) config('antibot.bad_ua_regex', '');
        return $pattern !== '' && preg_match($pattern, $ua) === 1;
    }

    private static function hasMissingLanguageBotPattern(Request $request, $ua)
    {
        if (!self::isHtmlPageRequest($request)) {
            return false;
        }
        if (stripos($ua, 'Mozilla/') !== 0) {
            return false;
        }
        $acceptLang = trim((string) $request->header('Accept-Language', ''));
        $accept = strtolower(trim((string) $request->header('Accept', '')));

        // Trình duyệt thật luôn gửi Accept-Language; nhiều tool crawl/headless mặc định không có header này
        if ($acceptLang === '') {
            return true;
        }
        if ($accept !== '' && strpos($accept, 'text/html') === false && strpos($accept, '*/*') === false) {
            return true;
        }

        return false;
    }

    private static function isHtmlPageRequest(Request $request)
    {
        if (!in_array(strtoupper($request->getMethod()), ['GET', 'HEAD'], true)) {
            return false;
        }
        if ($request->ajax() || $request->expectsJson()) {
            return false;
        }
        $path = ltrim(strtolower((string) $request->getPathInfo()), '/');
        if (preg_match('#^(laptopre/|admin(/|$)|api(/|$)|_debugbar)#', $path)) {
            return false;
        }
        if (preg_match('#\.(xml|txt|json|css|js|png|jpe?g|webp|gif|svg|ico|woff2?|ttf|map)$#', $path)) {
            return false;
        }
        return true;
    }

    private static function checkHtmlRateLimit($ip)
    {
        if ($ip === '') {
            return null;
        }

        $perMinLimit = max(15, (int) config('antibot.rate_limit_per_min', 45));
        $perTenMinLimit = max(60, (int) config('antibot.rate_limit_per_10m', 160));
        $subnetMinLimit = max(40, (int) config('antibot.subnet_limit_per_min', 140));

        try {
            $nowMin = date('YmdHi');
            $tenMinBucket = (int) floor(time() / 600);
            $ipHash = sha1($ip);

            $minKey = 'antibot_rl_1m_' . $ipHash . '_' . $nowMin;
            $tenKey = 'antibot_rl_10m_' . $ipHash . '_' . $tenMinBucket;

            $hits1m = self::incrementBucket($minKey, 120);
            $hits10m = self::incrementBucket($tenKey, 700);

            if ($hits1m > $perMinLimit || $hits10m > $perTenMinLimit) {
                return 'rate_limit_ip';
            }

            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                $parts = explode('.', $ip);
                $subnet = $parts[0] . '.' . $parts[1] . '.' . $parts[2] . '.0';
                $subKey = 'antibot_rl_sub_' . sha1($subnet) . '_' . $nowMin;
                $subHits = self::incrementBucket($subKey, 120);
                if ($subHits > $subnetMinLimit) {
                    return 'rate_limit_subnet';
                }
            }
        } catch (\Throwable $e) {
            return null;
        }

        return null;
    }

    private static function incrementBucket($key, $ttlSeconds)
    {
        if (!Cache::has($key)) {
            Cache::put($key, 1, $ttlSeconds);
            return 1;
        }
        return (int) Cache::increment($key);
    }

    private static function recordBlockedHit($reason, $ip, $ua, Request $request)
    {
        try {
            $date = date('Y-m-d');
            $statKey = 'antibot_stats_' . $date;
            $stats = Cache::get($statKey, []);
            if (!is_array($stats)) {
                $stats = [];
            }
            $stats[$reason] = (int) ($stats[$reason] ?? 0) + 1;
            $stats['total'] = (int) ($stats['total'] ?? 0) + 1;
            Cache::put($statKey, $stats, 86400 * 3);

            // Chỉ ghi mẫu log nhẹ (1 lần mỗi 5 phút mỗi cặp IP+lý do) tránh phình dung lượng ổ cứng
            if (config('antibot.log_blocked', true)) {
                $logThrottleKey = 'antibot_log_' . sha1($reason . '|' . $ip);
                if (!Cache::has($logThrottleKey)) {
                    Cache::put($logThrottleKey, 1, 300);
                    Log::info('[AntiBot] Blocked request', [
                        'reason' => $reason,
                        'ip'     => $ip,
                        'path'   => $request->getRequestUri(),
                        'ua'     => substr($ua, 0, 180),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            // Không làm gián đoạn phản hồi HTTP nếu cache/log lỗi
        }
    }

    private static function isCloudflareProxyIp($ip)
    {
        $packed = @inet_pton($ip);
        if ($packed === false || strlen($packed) !== 4) {
            return false;
        }
        foreach (self::CLOUDFLARE_IPV4_CIDRS as $cidr) {
            if (self::ipv4InCidr($packed, $cidr)) {
                return true;
            }
        }
        return false;
    }

    private static function ipv4InCidr($packedIp, $cidr)
    {
        $parts = explode('/', $cidr);
        if (count($parts) !== 2) {
            return false;
        }
        $net = @inet_pton($parts[0]);
        $bits = (int) $parts[1];
        if ($net === false || strlen($net) !== 4 || $bits < 0 || $bits > 32) {
            return false;
        }
        $maskInt = $bits === 0 ? 0 : (~((1 << (32 - $bits)) - 1) & 0xFFFFFFFF);
        $maskBin = pack('N', $maskInt);
        return ($packedIp & $maskBin) === ($net & $maskBin);
    }

    private static function isLocalOrPrivateIp($ip)
    {
        if ($ip === '127.0.0.1' || $ip === '::1') {
            return true;
        }
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) === false;
    }

    private static function ipv6PrefixToBinaryRange($ip, $prefixLen)
    {
        $bin = @inet_pton($ip);
        if ($bin === false || strlen($bin) !== 16 || $prefixLen < 0 || $prefixLen > 128) {
            return null;
        }
        $start = '';
        $end = '';
        for ($byte = 0; $byte < 16; $byte++) {
            $ord = ord($bin[$byte]);
            $bitOffset = $byte * 8;
            if ($prefixLen >= $bitOffset + 8) {
                $start .= chr($ord);
                $end .= chr($ord);
            } elseif ($prefixLen <= $bitOffset) {
                $start .= "\x00";
                $end .= "\xFF";
            } else {
                $keep = $prefixLen - $bitOffset;
                $mask = (~((1 << (8 - $keep)) - 1)) & 0xFF;
                $start .= chr($ord & $mask);
                $end .= chr(($ord & $mask) | (~$mask & 0xFF));
            }
        }
        return [$start, $end];
    }

    private static function mergeBinaryIntervals(array $intervals, $byteLen)
    {
        if (empty($intervals)) {
            return [];
        }
        usort($intervals, function ($a, $b) {
            return strcmp($a[0], $b[0]);
        });

        $merged = [];
        foreach ($intervals as $curr) {
            if (empty($merged)) {
                $merged[] = $curr;
                continue;
            }
            $lastIdx = count($merged) - 1;
            $prevEndPlusOne = self::incrementBinary($merged[$lastIdx][1], $byteLen);
            if ($prevEndPlusOne === null || strcmp($curr[0], $prevEndPlusOne) <= 0) {
                if (strcmp($curr[1], $merged[$lastIdx][1]) > 0) {
                    $merged[$lastIdx][1] = $curr[1];
                }
            } else {
                $merged[] = $curr;
            }
        }
        return $merged;
    }

    private static function incrementBinary($bin, $len)
    {
        $bytes = $bin;
        for ($i = $len - 1; $i >= 0; $i--) {
            $v = ord($bytes[$i]);
            if ($v < 255) {
                $bytes[$i] = chr($v + 1);
                return $bytes;
            }
            $bytes[$i] = "\x00";
        }
        return null;
    }
}
