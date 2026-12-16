<?php

namespace App\Services;

use App\Model\StoreCustomer;
use App\Model\ZaloToken;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

/**
 * Tích hợp Zalo OAuth v4 (PKCE):
 * - Đăng nhập người dùng: Social API v4 (User Access Token 1h + Refresh Token 30d + Graph /v2.0/me).
 * - Tiện ích Official Account: OA Access Token v4 (25h + Refresh Token 3 tháng dùng 1 lần),
 *   lưu trữ bền vững trong bảng `zalo_tokens` (không cần lưu ZALO_OA_ACCESS_TOKEN trong .env).
 */
class ZaloAuthService
{
    const OAUTH_AUTHORIZE_URL    = 'https://oauth.zaloapp.com/v4/permission';
    const OAUTH_USER_TOKEN_URL   = 'https://oauth.zaloapp.com/v4/access_token';
    const OAUTH_OA_AUTHORIZE_URL = 'https://oauth.zaloapp.com/v4/oa/permission';
    const OAUTH_OA_TOKEN_URL     = 'https://oauth.zaloapp.com/v4/oa/access_token';
    const GRAPH_ME_URL           = 'https://graph.zalo.me/v2.0/me';
    const OA_USER_DETAIL_URL     = 'https://openapi.zalo.me/v3.0/oa/user/detail';

    public function getAppId()
    {
        return trim((string) config('services.zalo.app_id'));
    }

    public function getAppSecret()
    {
        return trim((string) config('services.zalo.app_secret'));
    }

    public function isConfigured()
    {
        return $this->getAppId() !== '' && $this->getAppSecret() !== '';
    }

    /**
     * Sinh cặp PKCE chuẩn Zalo OAuth v4:
     * - code_verifier: 43 ký tự ngẫu nhiên có đủ chữ hoa, chữ thường, số [A-Za-z0-9]
     * - code_challenge: Base64URL(SHA-256(ASCII(code_verifier))) không padding '='
     */
    public function generatePkcePair()
    {
        $upper   = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $lower   = 'abcdefghijklmnopqrstuvwxyz';
        $digits  = '0123456789';
        $all     = $upper . $lower . $digits;
        $maxIdx  = strlen($all) - 1;

        $chars = [
            $upper[random_int(0, strlen($upper) - 1)],
            $lower[random_int(0, strlen($lower) - 1)],
            $digits[random_int(0, strlen($digits) - 1)],
        ];

        for ($i = 3; $i < 43; $i++) {
            $chars[] = $all[random_int(0, $maxIdx)];
        }

        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            $tmp = $chars[$i];
            $chars[$i] = $chars[$j];
            $chars[$j] = $tmp;
        }

        $verifier = implode('', $chars);
        $challenge = $this->computeCodeChallenge($verifier);

        return [
            'code_verifier'  => $verifier,
            'code_challenge' => $challenge,
        ];
    }

    public function computeCodeChallenge($verifier)
    {
        $hash = hash('sha256', (string) $verifier, true);
        return rtrim(strtr(base64_encode($hash), '+/', '-_'), '=');
    }

    /**
     * URL xin cấp quyền người dùng (User Access Token v4).
     */
    public function buildAuthorizeUrl($redirectUri, $state, $codeChallenge)
    {
        $query = http_build_query([
            'app_id'         => $this->getAppId(),
            'redirect_uri'   => $redirectUri,
            'code_challenge' => $codeChallenge,
            'state'          => $state,
        ], '', '&', PHP_QUERY_RFC3986);

        return self::OAUTH_AUTHORIZE_URL . '?' . $query;
    }

    /**
     * URL xin cấp quyền Official Account (dành cho Admin khi cần reset OA token mới từ đầu).
     */
    public function buildOaAuthorizeUrl($redirectUri, $state, $codeChallenge)
    {
        $query = http_build_query([
            'app_id'         => $this->getAppId(),
            'redirect_uri'   => $redirectUri,
            'code_challenge' => $codeChallenge,
            'state'          => $state,
        ], '', '&', PHP_QUERY_RFC3986);

        return self::OAUTH_OA_AUTHORIZE_URL . '?' . $query;
    }

    /**
     * Đổi authorization_code + code_verifier lấy User Access Token & Refresh Token (/v4/access_token).
     */
    public function exchangeCodeForUserToken($code, $codeVerifier)
    {
        return $this->postTokenEndpoint(self::OAUTH_USER_TOKEN_URL, [
            'app_id'        => $this->getAppId(),
            'code'          => $code,
            'grant_type'    => 'authorization_code',
            'code_verifier' => $codeVerifier,
        ]);
    }

    /**
     * Reset / làm mới User Access Token (hiệu lực 1h) từ User Refresh Token (tối đa 30 ngày).
     * Theo tài liệu User Access Token V4: POST https://oauth.zaloapp.com/v4/access_token
     */
    public function refreshUserToken($refreshToken)
    {
        $refreshToken = trim((string) $refreshToken);
        if (!$this->isConfigured() || $refreshToken === '') {
            return ['ok' => false, 'message' => 'Missing app configuration or user refresh_token.'];
        }

        $data = $this->postTokenEndpoint(self::OAUTH_USER_TOKEN_URL, [
            'app_id'        => $this->getAppId(),
            'grant_type'    => 'refresh_token',
            'refresh_token' => $refreshToken,
        ]);

        if (!empty($data['access_token'])) {
            $expiresIn = max(300, (int) ($data['expires_in'] ?? 3600));
            return [
                'ok'            => true,
                'access_token'  => (string) $data['access_token'],
                'refresh_token' => !empty($data['refresh_token']) ? (string) $data['refresh_token'] : $refreshToken,
                'expires_in'    => $expiresIn,
                'expires_at'    => now()->addSeconds($expiresIn),
            ];
        }

        return [
            'ok'      => false,
            'error'   => $data['error'] ?? null,
            'message' => $this->extractZaloError($data, 'Unable to refresh Zalo user access token.'),
            'raw'     => $data,
        ];
    }

    /**
     * Đảm bảo User Access Token của khách hàng còn hiệu lực (tự reset qua refresh_token khi hết hạn/sắp hết hạn).
     */
    public function resetCustomerUserToken(StoreCustomer $customer, $force = false)
    {
        $refreshToken = trim((string) ($customer->zalo_refresh_token ?? ''));
        if ($refreshToken === '' || !$this->isConfigured()) {
            return null;
        }

        if (
            !$force &&
            !empty($customer->zalo_access_token) &&
            $customer->zalo_token_expires_at &&
            $customer->zalo_token_expires_at->gt(now()->addMinutes(5))
        ) {
            return (string) $customer->zalo_access_token;
        }

        return $this->runWithLock('zalo_user_token_' . (int) $customer->id, 10, function () use ($customer, $force) {
            $fresh = StoreCustomer::find($customer->id);
            if (!$fresh) {
                return null;
            }
            if (
                !$force &&
                !empty($fresh->zalo_access_token) &&
                $fresh->zalo_token_expires_at &&
                $fresh->zalo_token_expires_at->gt(now()->addMinutes(5))
            ) {
                return (string) $fresh->zalo_access_token;
            }

            $res = $this->refreshUserToken((string) $fresh->zalo_refresh_token);
            if (!empty($res['ok']) && !empty($res['access_token'])) {
                $updates = StoreCustomer::filterExistingColumns([
                    'zalo_access_token'     => $res['access_token'],
                    'zalo_refresh_token'    => $res['refresh_token'],
                    'zalo_token_expires_at' => $res['expires_at'],
                ]);
                $fresh->fill($updates);
                $fresh->save();

                // Đồng bộ lại instance hiện tại trong request
                $customer->fill($updates);

                return (string) $res['access_token'];
            }

            \Log::info('Zalo user token refresh skipped/failed', [
                'customer_id' => $fresh->id,
                'message'     => $res['message'] ?? 'Unknown',
            ]);
            return null;
        });
    }

    /**
     * Đổi authorization_code + code_verifier lấy OA Access Token & Refresh Token (/v4/oa/access_token) và lưu DB.
     */
    public function exchangeCodeForOaToken($code, $codeVerifier)
    {
        $data = $this->postTokenEndpoint(self::OAUTH_OA_TOKEN_URL, [
            'app_id'        => $this->getAppId(),
            'code'          => $code,
            'grant_type'    => 'authorization_code',
            'code_verifier' => $codeVerifier,
        ]);

        if (!empty($data['access_token'])) {
            $this->persistOaTokenPayload($data);
            return [
                'ok'           => true,
                'access_token' => (string) $data['access_token'],
                'expires_in'   => (int) ($data['expires_in'] ?? 90000),
            ];
        }

        return [
            'ok'      => false,
            'error'   => $data['error'] ?? null,
            'message' => $this->extractZaloError($data, 'Unable to authorize Zalo OA token.'),
            'raw'     => $data,
        ];
    }

    /**
     * Lấy thông tin tên & ảnh đại diện từ Graph Social API: GET /v2.0/me?fields=id,name,picture.type(large)
     */
    public function fetchUserProfile($userAccessToken)
    {
        $response = Http::timeout(15)
            ->withHeaders([
                'access_token' => $userAccessToken,
            ])
            ->get(self::GRAPH_ME_URL, [
                'fields' => 'id,name,picture.type(large)',
            ]);

        $data = $response->json();
        if (!is_array($data)) {
            return [
                'ok'      => false,
                'message' => 'HTTP ' . $response->status() . ' invalid JSON from Zalo Graph API.',
            ];
        }

        if ((int) ($data['error'] ?? 0) !== 0 || empty($data['id'])) {
            return [
                'ok'      => false,
                'error'   => $data['error'] ?? -1,
                'message' => $this->extractZaloError($data, 'Unable to fetch Zalo profile.'),
            ];
        }

        return [
            'ok'     => true,
            'id'     => (string) $data['id'],
            'name'   => trim((string) ($data['name'] ?? '')),
            'avatar' => $data['picture']['data']['url'] ?? null,
        ];
    }

    /**
     * Kiểm tra hệ thống đã có nguồn token OA nào chưa (DB / Cache / ZALO_OA_REFRESH_TOKEN).
     */
    public function hasOaTokenSource()
    {
        if (!empty(Cache::get('zalo_oa_access_token')) || !empty(Cache::get('zalo_oa_refresh_token'))) {
            return true;
        }
        $row = $this->findOaTokenRow();
        if ($row && (!empty($row->access_token) || !empty($row->refresh_token))) {
            return true;
        }
        return trim((string) config('services.zalo.oa_refresh_token')) !== '';
    }

    /**
     * Lấy OA Access Token hợp lệ từ Cache -> DB `zalo_tokens` -> tự động reset/refresh bằng `refresh_token`.
     * Không phụ thuộc biến ZALO_OA_ACCESS_TOKEN tĩnh trong .env.
     */
    public function getOaAccessToken($forceRefresh = false, $respectCooldown = true)
    {
        if (!$forceRefresh) {
            $cached = Cache::get('zalo_oa_access_token');
            if (!empty($cached)) {
                return (string) $cached;
            }

            $row = $this->findOaTokenRow();
            if ($row && !empty($row->access_token)) {
                $stillValid = !$row->expires_at || $row->expires_at->gt(now()->addMinutes(5));
                if ($stillValid) {
                    $ttl = $row->expires_at
                        ? max(300, min(82800, now()->diffInSeconds($row->expires_at) - 300))
                        : 43200;
                    Cache::put('zalo_oa_access_token', (string) $row->access_token, $ttl);
                    if (!empty($row->refresh_token)) {
                        Cache::forever('zalo_oa_refresh_token', (string) $row->refresh_token);
                    }
                    return (string) $row->access_token;
                }
            }
        }

        $row = $this->findOaTokenRow();
        $expectedRefresh = $row && !empty($row->refresh_token) ? (string) $row->refresh_token : null;
        return $this->refreshOaToken(null, $expectedRefresh, !$respectCooldown);
    }

    /**
     * Nạp thủ công refresh_token mới từ Zalo API Explorer vào DB và reset ngay để lấy access_token mới (không cần sửa .env).
     */
    public function seedOaRefreshToken($refreshToken)
    {
        $refreshToken = trim((string) $refreshToken);
        if ($refreshToken === '') {
            return ['ok' => false, 'message' => 'Refresh token cannot be empty.'];
        }

        $this->saveOaTokenRecord([
            'access_token'  => null,
            'refresh_token' => $refreshToken,
            'expires_at'    => null,
            'last_error'    => null,
        ]);
        Cache::forget('zalo_oa_access_token');
        Cache::forever('zalo_oa_refresh_token', $refreshToken);

        $newAccess = $this->refreshOaToken($refreshToken, null, true);
        if ($newAccess) {
            $row = $this->findOaTokenRow();
            return [
                'ok'         => true,
                'expires_at' => $row && $row->expires_at ? $row->expires_at->toDateTimeString() : null,
            ];
        }

        $row = $this->findOaTokenRow();
        return [
            'ok'      => false,
            'message' => ($row && !empty($row->last_error)) ? $row->last_error : 'Unable to exchange refresh_token with Zalo OA.',
        ];
    }

    /**
     * Reset OA Access Token bằng refresh_token (mỗi refresh_token dùng 1 lần, có lock chống race condition & lưu DB bền vững).
     */
    public function refreshOaToken($overrideRefreshToken = null, $expectedCurrentRefreshToken = null, $bypassCooldown = false)
    {
        if (!$this->isConfigured()) {
            return null;
        }

        return $this->runWithLock('zalo_oa_token_refresh', 15, function () use ($overrideRefreshToken, $expectedCurrentRefreshToken, $bypassCooldown) {
            $row = $this->findOaTokenRow();

            // Nếu tiến trình khác vừa refresh xong trước khi request này vào lock -> tái sử dụng token mới ngay, tránh gọi lại refresh_token cũ
            if (
                $overrideRefreshToken === null &&
                $row &&
                !empty($row->access_token) &&
                $row->expires_at &&
                $row->expires_at->gt(now()->addMinutes(10)) &&
                $row->last_refreshed_at &&
                $row->last_refreshed_at->gt(now()->subSeconds(60)) &&
                ($expectedCurrentRefreshToken === null || $row->refresh_token !== $expectedCurrentRefreshToken)
            ) {
                return (string) $row->access_token;
            }

            $refreshToken = trim((string) (
                $overrideRefreshToken
                ?: ($row && !empty($row->refresh_token) ? $row->refresh_token : '')
                ?: Cache::get('zalo_oa_refresh_token')
                ?: config('services.zalo.oa_refresh_token')
            ));

            if ($refreshToken === '') {
                return null;
            }

            $badKey = 'zalo_oa_bad_refresh_' . sha1($this->getAppId() . '|' . $refreshToken);
            if (!$bypassCooldown && Cache::has($badKey)) {
                return null;
            }
            if ($bypassCooldown) {
                Cache::forget($badKey);
            }

            $data = $this->postTokenEndpoint(self::OAUTH_OA_TOKEN_URL, [
                'app_id'        => $this->getAppId(),
                'grant_type'    => 'refresh_token',
                'refresh_token' => $refreshToken,
            ]);

            if (!empty($data['access_token'])) {
                Cache::forget($badKey);
                if (empty($data['refresh_token'])) {
                    $data['refresh_token'] = $refreshToken;
                }
                $this->persistOaTokenPayload($data);
                return (string) $data['access_token'];
            }

            $errCode = (int) ($data['error'] ?? 0);
            $errMsg  = $this->extractZaloError($data, 'Zalo OA token refresh failed');
            if (in_array($errCode, [-14014, -14002, -14004, -14005, -14020], true)) {
                Cache::put($badKey, $errMsg, 3600);
            }
            $this->saveOaTokenRecord(['last_error' => $errMsg]);
            \Log::warning('Zalo OA token refresh failed: ' . $errMsg, is_array($data) ? $data : []);
            return null;
        });
    }

    /**
     * Chủ động reset OA access_token khi sắp hết hạn (dùng cho Cron Job 2 lần/ngày).
     */
    public function resetOaAccessTokenIfExpiring($bufferMinutes = 120)
    {
        $row = $this->findOaTokenRow();
        $hasTokenInDb = $row && !empty($row->access_token) && $row->expires_at;
        if ($hasTokenInDb && $row->expires_at->gt(now()->addMinutes(max(5, (int) $bufferMinutes)))) {
            return [
                'refreshed' => false,
                'reason'    => 'still_valid',
                'expires_at' => $row->expires_at->toDateTimeString(),
            ];
        }

        if (!$this->hasOaTokenSource()) {
            return ['refreshed' => false, 'reason' => 'not_configured'];
        }

        $expectedRefresh = $row && !empty($row->refresh_token) ? (string) $row->refresh_token : null;
        $token = $this->refreshOaToken(null, $expectedRefresh);
        $updated = $this->findOaTokenRow();

        return [
            'refreshed'  => !empty($token),
            'reason'     => !empty($token) ? 'reset_ok' : (($updated && $updated->last_error) ? $updated->last_error : 'refresh_failed'),
            'expires_at' => ($updated && $updated->expires_at) ? $updated->expires_at->toDateTimeString() : null,
        ];
    }

    /**
     * Trả về trạng thái cấu hình/hạn dùng OA token (che toàn bộ chuỗi bí mật).
     */
    public function getOaTokenStatus()
    {
        $row = $this->findOaTokenRow();
        $envRefresh = trim((string) config('services.zalo.oa_refresh_token')) !== '';

        return [
            'app_configured'    => $this->isConfigured(),
            'has_access_token'  => ($row && !empty($row->access_token)) || !empty(Cache::get('zalo_oa_access_token')),
            'has_refresh_token' => ($row && !empty($row->refresh_token)) || !empty(Cache::get('zalo_oa_refresh_token')) || $envRefresh,
            'refresh_source'    => ($row && !empty($row->refresh_token)) ? 'database' : (!empty(Cache::get('zalo_oa_refresh_token')) ? 'cache' : ($envRefresh ? 'env' : 'none')),
            'expires_at'        => ($row && $row->expires_at) ? $row->expires_at->toDateTimeString() : null,
            'is_expired'        => ($row && $row->expires_at) ? $row->expires_at->lte(now()) : null,
            'last_refreshed_at' => ($row && $row->last_refreshed_at) ? $row->last_refreshed_at->toDateTimeString() : null,
            'last_error'        => $row ? $row->last_error : null,
        ];
    }

    /**
     * Tra cứu thêm thông tin người dùng trên Zalo OA (/v3.0/oa/user/detail) nếu khách từng tương tác / chia sẻ SĐT với OA.
     * Hàm luôn an toàn non-fatal: nếu chưa cấu hình OA token hoặc khách chưa chia sẻ thì trả mảng rỗng.
     */
    public function fetchOaUserDetail($zaloUserId)
    {
        if (empty($zaloUserId) || !$this->hasOaTokenSource()) {
            return [];
        }

        $oaToken = $this->getOaAccessToken(false);
        if (!$oaToken) {
            return [];
        }

        $call = function ($token) use ($zaloUserId) {
            return Http::timeout(8)
                ->withHeaders(['access_token' => $token])
                ->get(self::OA_USER_DETAIL_URL, [
                    'data' => json_encode(['user_id' => (string) $zaloUserId]),
                ])
                ->json();
        };

        try {
            $res = $call($oaToken);
            if (is_array($res) && in_array((int) ($res['error'] ?? 0), [-216, -124], true)) {
                $newToken = $this->getOaAccessToken(true);
                if ($newToken) {
                    $res = $call($newToken);
                }
            }

            if (!is_array($res) || (int) ($res['error'] ?? -1) !== 0 || empty($res['data']) || !is_array($res['data'])) {
                return [];
            }

            $d = $res['data'];
            $shared = isset($d['shared_info']) && is_array($d['shared_info']) ? $d['shared_info'] : [];
            $rawPhone = trim((string) ($shared['phone'] ?? ''));
            $normPhone = $rawPhone !== '' ? StoreCustomer::normalizePhone($rawPhone) : '';
            if (strlen($normPhone) < 9 || strlen($normPhone) > 15) {
                $normPhone = '';
            }

            return [
                'display_name' => trim((string) ($shared['name'] ?? ($d['display_name'] ?? ''))),
                'avatar'       => $d['avatar'] ?? null,
                'phone'        => $normPhone,
                'address'      => trim((string) ($shared['address'] ?? '')),
                'city'         => trim((string) ($shared['city'] ?? '')),
                'district'     => trim((string) ($shared['district'] ?? '')),
            ];
        } catch (\Throwable $e) {
            \Log::info('Zalo OA user detail skipped: ' . $e->getMessage());
            return [];
        }
    }

    private function postTokenEndpoint($url, array $params)
    {
        $response = Http::timeout(15)
            ->asForm()
            ->withHeaders([
                'secret_key' => $this->getAppSecret(),
            ])
            ->post($url, $params);

        $data = $response->json();
        if (is_array($data)) {
            return $data;
        }

        return [
            'error'             => $response->status(),
            'error_description' => 'HTTP ' . $response->status() . ' non-JSON response from Zalo OAuth.',
        ];
    }

    private function extractZaloError($data, $defaultMsg)
    {
        if (!is_array($data)) {
            return $defaultMsg;
        }
        $code = isset($data['error']) ? (int) $data['error'] : 0;
        $parts = [];
        if (isset($data['error']) && $data['error'] !== 0 && $data['error'] !== '0') {
            $parts[] = '#' . $data['error'];
        }
        $text = trim((string) ($data['error_description'] ?? ($data['message'] ?? ($data['error_name'] ?? ($data['error_reason'] ?? '')))));
        if ($text !== '') {
            $parts[] = $text;
        }
        $msg = !empty($parts) ? implode(': ', $parts) : $defaultMsg;

        if ($code === -14002) {
            $msg .= ' (Kiểm tra lại ZALO_APP_ID trong .env khớp App ID ở Cài đặt chung — không phải OA ID — và chạy php artisan config:clear)';
        } elseif ($code === -14014) {
            $msg .= ' (OA Refresh Token không hợp lệ/đã dùng 1 lần, hoặc lấy nhầm User Access Token thay vì OA Access Token trên API Explorer)';
        }

        return $msg;
    }

    private function persistOaTokenPayload(array $data)
    {
        $expiresIn = max(300, (int) ($data['expires_in'] ?? 90000));
        $expiresAt = now()->addSeconds($expiresIn);
        $ttl       = max(300, min(82800, $expiresIn - 300));

        Cache::put('zalo_oa_access_token', (string) $data['access_token'], $ttl);
        if (!empty($data['refresh_token'])) {
            Cache::forever('zalo_oa_refresh_token', (string) $data['refresh_token']);
        }

        $record = [
            'access_token'      => (string) $data['access_token'],
            'expires_at'        => $expiresAt,
            'last_refreshed_at' => now(),
            'last_error'        => null,
        ];
        if (!empty($data['refresh_token'])) {
            $record['refresh_token']      = (string) $data['refresh_token'];
            $record['refresh_expires_at'] = now()->addDays(90);
        }

        $this->saveOaTokenRecord($record);
    }

    private function findOaTokenRow()
    {
        static $hasTable = false;
        if (!$hasTable) {
            try {
                $hasTable = Schema::hasTable('zalo_tokens');
            } catch (\Throwable $e) {
                return null;
            }
        }
        if (!$hasTable) {
            return null;
        }
        return ZaloToken::where('token_key', 'oa')->first();
    }

    private function saveOaTokenRecord(array $attributes)
    {
        try {
            if (!Schema::hasTable('zalo_tokens')) {
                return;
            }
            ZaloToken::updateOrCreate(['token_key' => 'oa'], $attributes);
        } catch (\Throwable $e) {
            \Log::warning('Unable to persist Zalo OA token record: ' . $e->getMessage());
        }
    }

    private function runWithLock($key, $seconds, callable $callback)
    {
        try {
            $store = Cache::getStore();
            if (method_exists($store, 'lock')) {
                return Cache::lock($key, $seconds)->block(5, $callback);
            }
        } catch (\Throwable $e) {
            \Log::info('Zalo cache lock fallback: ' . $e->getMessage());
        }
        return $callback();
    }
}
