<?php

namespace App\Services;

use Illuminate\Support\Str;

class TiktokEventsService
{
    const ENDPOINT = 'https://business-api.tiktok.com/open_api/v1.3/event/track/';

    /**
     * Danh sách slug hãng đang có trong TikTok Catalog (đồng bộ với XML feed).
     * Khi thêm hãng mới vào file XML, chỉ cần bổ sung slug vào mảng này.
     */
    const CATALOG_BRANDS = [
        'lenovo',
        'dell',
        'asus',
        'hp',
        'msi',
        'gigabyte',
    ];

    /**
     * Kiểm tra sản phẩm có nằm trong TikTok Catalog (Laptop mới chính hãng - 6 hãng) hay không
     */
    public static function isCatalogLaptop($product)
    {
        if (!$product || stripos((string) ($product->type ?? ''), 'laptop') === false) {
            return false;
        }

        $params = $product->parameter ?? collect();

        $isNewOfficial = $params->contains(function ($p) {
            return ($p->slug_name ?? '') === 'laptop'
                && ($p->slug_value ?? '') === 'laptop-moi-chinh-hang';
        });

        if (!$isNewOfficial) {
            return false;
        }

        return $params->contains(function ($p) {
            return ($p->slug_name ?? '') === 'hang-san-xuat'
                && in_array(strtolower(trim((string) ($p->slug_value ?? ''))), self::CATALOG_BRANDS, true);
        });
    }

    /**
     * Chuẩn hóa mã content_id dùng chung cho cả XML Feed, Browser Pixel và Server Events API
     */
    public static function resolveContentId($config, $product = null)
    {
        if (!$config) {
            return '';
        }

        $rawSku = trim(explode(';', (string) ($config->masanpham ?? ''))[0]);
        $lowerSku = mb_strtolower($rawSku, 'UTF-8');
        $invalidPlaceholders = ['', 'none', 'null', '-', '0', 'đang cập nhật', 'dang cap nhat', 'updating'];

        if (!in_array($lowerSku, $invalidPlaceholders, true)) {
            $cleanSku = preg_replace('/\s+/', ' ', $rawSku);
            return Str::limit($cleanSku, 100, '');
        }

        $product = $product ?: ($config->color->product ?? null);
        if ($product && $product->parameter) {
            $brandParam = $product->parameter->firstWhere('slug_name', 'hang-san-xuat');
            if ($brandParam && !empty($brandParam->slug_value)) {
                $prefix = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $brandParam->slug_value));
                return Str::limit($prefix . '_' . $config->id, 100, '');
            }
        }

        return 'CFG_' . $config->id;
    }

    public static function resolveBrand($product, $default = 'Thanh Hương Technology')
    {
        if ($product && $product->parameter) {
            $brandParam = $product->parameter->firstWhere('slug_name', 'hang-san-xuat');
            if ($brandParam && !empty($brandParam->value)) {
                return trim($brandParam->value);
            }
        }
        return $default;
    }

    public static function track($eventName, $eventId, array $contents, $totalValue, array $userData = [], $description = null)
    {
        return self::trackBatch([
            [
                'event'       => $eventName,
                'event_id'    => $eventId,
                'contents'    => $contents,
                'value'       => $totalValue,
                'description' => $description,
            ]
        ], $userData);
    }

    public static function trackBatch(array $events, array $userData = [])
    {
        $pixelId = config('services.tiktok.pixel_id');
        $accessToken = config('services.tiktok.access_token');
        $testEventCode = config('services.tiktok.test_event_code');

        if (empty($pixelId) || empty($accessToken) || empty($events)) {
            return false;
        }

        // Chặn sớm các trình quét tự động (Bot / Crawler / Preview)
        $ua = (string) request()->userAgent();
        if ($ua === '' || preg_match('/bot|crawl|spider|slurp|facebookexternalhit|bytespider|lighthouse|headless|zalo|python|curl|wget|guzzle|axios|go-http|okhttp|scrapy/i', $ua)) {
            return false;
        }

        $userPayload = self::buildUserObject($userData);
        $hasUserSignal = !empty($userPayload['ttp'])
            || !empty($userPayload['ttclid'])
            || !empty($userPayload['phone'])
            || !empty($userPayload['email']);

        $pagePayload = array_filter([
            'url'      => url()->full(),
            'referrer' => (string) request()->headers->get('referer', ''),
        ], function ($v) {
            return $v !== null && $v !== '';
        });

        $now = time();
        $dataItems = [];

        foreach ($events as $ev) {
            $eventName = (string) $ev['event'];

            // Với ViewContent: Nếu chưa có cookie _ttp, ttclid hoặc SĐT (khách mới vào trang đầu hoặc tool quét giá giả lập Chrome),
            // để trình duyệt tự bắn nhằm tạo _ttp chuẩn, tránh bơm sự kiện Server rỗng làm tụt điểm EMQ.
            if ($eventName === 'ViewContent' && !$hasUserSignal) {
                continue;
            }

            $contents = array_values($ev['contents'] ?? []);
            $numItems = 0;
            foreach ($contents as $idx => $c) {
                $contents[$idx]['content_id'] = (string) ($c['content_id'] ?? '');
                $numItems += (int) ($c['quantity'] ?? 1);
            }

            $properties = [
                'currency'     => 'VND',
                'value'        => (int) round($ev['value'] ?? 0),
                'content_type' => 'product',
                'num_items'    => $numItems,
                'contents'     => $contents,
            ];

            if (count($contents) === 1 && !empty($contents[0]['content_id'])) {
                $properties['content_id'] = (string) $contents[0]['content_id'];
            }

            if (!empty($ev['description'])) {
                $properties['description'] = (string) $ev['description'];
            }

            $dataItems[] = [
                'event'      => $eventName,
                'event_time' => $now,
                'event_id'   => (string) $ev['event_id'],
                'user'       => (object) $userPayload,
                'page'       => (object) $pagePayload,
                'properties' => $properties,
            ];
        }

        if (empty($dataItems)) {
            return false;
        }

        $payload = [
            'event_source'    => 'web',
            'event_source_id' => (string) $pixelId,
            'data'            => $dataItems,
        ];

        if (!empty($testEventCode)) {
            $payload['test_event_code'] = (string) $testEventCode;
        }

        app()->terminating(function () use ($payload, $accessToken) {
            self::sendPostRequest($payload, $accessToken);
        });

        return true;
    }

    public static function normalizePhoneE164($phone)
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $phone);
        if ($digits === '' || strlen($digits) < 9) {
            return null;
        }
        if (strpos($digits, '0') === 0) {
            return '+84' . substr($digits, 1);
        }
        if (strpos($digits, '84') === 0) {
            return '+' . $digits;
        }
        return '+84' . $digits;
    }

    public static function hashSha256($value)
    {
        $clean = mb_strtolower(trim((string) $value), 'UTF-8');
        return $clean !== '' ? hash('sha256', $clean) : null;
    }

    protected static function buildUserObject(array $userData)
    {
        $user = [
            'ip'         => self::extractClientIp(),
            'user_agent' => (string) request()->userAgent(),
        ];

        if (!empty($_COOKIE['_ttp'])) {
            $user['ttp'] = trim($_COOKIE['_ttp']);
        }

        $ttclid = request()->query('ttclid') ?: ($_COOKIE['ttclid'] ?? session('tiktok_ttclid'));
        if (!empty($ttclid)) {
            $user['ttclid'] = trim($ttclid);
        }

        if (!empty($userData['phone'])) {
            $e164Phone = self::normalizePhoneE164($userData['phone']);
            if ($e164Phone) {
                $user['phone'] = self::hashSha256($e164Phone);
            }
        }

        if (!empty($userData['email'])) {
            $cleanEmail = mb_strtolower(trim((string) $userData['email']), 'UTF-8');
            if (filter_var($cleanEmail, FILTER_VALIDATE_EMAIL)) {
                $user['email'] = hash('sha256', $cleanEmail);
            }
        }

        if (!empty($userData['external_id'])) {
            $user['external_id'] = self::hashSha256((string) $userData['external_id']);
        }

        return array_filter($user, function ($v) {
            return $v !== null && $v !== '';
        });
    }

    protected static function extractClientIp()
    {
        if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
            return trim($_SERVER['HTTP_CF_CONNECTING_IP']);
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            return trim($ips[0]);
        }
        return request()->ip();
    }

    protected static function sendPostRequest(array $payload, $accessToken)
    {
        if (!function_exists('curl_init')) {
            return;
        }

        try {
            $ch = curl_init(self::ENDPOINT);
            $jsonBody = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $jsonBody,
                CURLOPT_HTTPHEADER     => [
                    'Access-Token: ' . $accessToken,
                    'Content-Type: application/json',
                ],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_TIMEOUT        => 3,
            ]);

            $response = curl_exec($ch);
            $curlErr = curl_error($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($curlErr) {
                \Log::warning('TikTok Events API cURL Error: ' . $curlErr);
                return;
            }

            $decoded = json_decode((string) $response, true);
            if ($httpCode !== 200 || (isset($decoded['code']) && (int) $decoded['code'] !== 0)) {
                \Log::warning('TikTok Events API Response Error', [
                    'http_code' => $httpCode,
                    'response'  => $decoded ?: $response,
                ]);
            }
        } catch (\Throwable $e) {
            \Log::warning('TikTok Events API Exception: ' . $e->getMessage());
        }
    }
}