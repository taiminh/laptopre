<?php

namespace App\Http\Controllers\Laptop;

use App\Http\Controllers\Controller;
use App\Model\B2bContact;
use App\Model\StoreCustomer;
use App\Model\StoreOrder;
use App\Services\ZaloAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Socialite;
use Str;

class AuthController extends Controller
{
    private function resolveLocale(Request $request = null): string
    {
        if ($request) {
            $inputLoc = (string) $request->input('locale', '');
            if (in_array($inputLoc, ['vi', 'en'], true)) {
                return $inputLoc;
            }
        }
        $appLoc = app()->getLocale();
        if (in_array($appLoc, ['vi', 'en'], true) && (!$request || !$request->is('api/*'))) {
            return $appLoc;
        }
        return session('app_locale') === 'en' ? 'en' : 'vi';
    }

    private function t(string $vi, string $en, Request $request = null): string
    {
        return $this->resolveLocale($request) === 'en' ? $en : $vi;
    }

    private function populateCustomerSession(StoreCustomer $customer, ?string $avatar = null): void
    {
        session()->put('current_customer_id', $customer->id);
        session()->put('current_customer_name', $customer->display_name);
        if ($customer->hasRealPhone()) {
            session()->put('current_customer_phone', $customer->phone_number);
        } else {
            session()->forget('current_customer_phone');
        }
        if ($avatar) {
            session()->put('current_customer_avatar', $avatar);
        } elseif (!empty($customer->avatar_url)) {
            session()->put('current_customer_avatar', $customer->avatar_url);
        } else {
            session()->forget('current_customer_avatar');
        }
    }

    // =========================================================================
    // PHẦN 1: TIỆN ÍCH TOKEN ZALO OA, OTP ZNS (B2B) & ĐĂNG NHẬP MẬT KHẨU
    // =========================================================================

    private function formatPhoneForZalo($phone)
    {
        $phone = preg_replace('/[^0-9]/', '', (string) $phone);
        if (strpos($phone, '0') === 0) {
            $phone = '84' . substr($phone, 1);
        }
        return $phone;
    }

    public function refreshZaloOAToken()
    {
        $token = app(ZaloAuthService::class)->refreshOaToken();
        return $token ?: false;
    }

    public function sendZaloOtp(Request $request)
    {
        $rawPhone = preg_replace('/[^0-9+]/', '', (string) $request->input('phone', ''));
        $request->merge(['phone' => $rawPhone]);

        $zaloPhone = $this->formatPhoneForZalo($rawPhone);
        if (strlen($zaloPhone) < 10 || strlen($zaloPhone) > 15) {
            return response()->json([
                'success' => false,
                'message' => $this->t(
                    'Số điện thoại không hợp lệ. Vui lòng nhập đúng 10-11 chữ số.',
                    'Invalid phone number. Please enter a valid 10-11 digit number.',
                    $request
                ),
            ]);
        }

        $cacheKey = 'zalo_otp_' . $zaloPhone;
        $attemptKey = 'zalo_otp_attempts_' . $zaloPhone;
        $debounceKey = 'zalo_otp_debounce_' . $zaloPhone;
        $dailyLimitKey = 'zalo_otp_daily_' . $zaloPhone . '_' . now()->format('Y-m-d');

        // CHỐNG KHÁCH BẤM ĐÚP GỬI NHIỀU TIN NHẮN ZALO
        if (Cache::has($debounceKey)) {
            $expiresAt = (int) Cache::get($debounceKey, time() + 15);
            $wait = max(1, $expiresAt - time());
            return response()->json([
                'success'  => true,
                'cooldown' => $wait,
                'message'  => $this->t(
                    'Mã OTP đã được gửi qua Zalo. Vui lòng kiểm tra tin nhắn của bạn.',
                    'An OTP code was already sent via Zalo. Please check your messages.',
                    $request
                ),
            ]);
        }

        // GIỚI HẠN SỐ LẦN GỬI OTP: TỐI ĐA 5 LẦN / SỐ ĐIỆN THOẠI / NGÀY
        $dailyCount = (int) Cache::get($dailyLimitKey, 0);
        if ($dailyCount >= 5) {
            return response()->json([
                'success' => false,
                'message' => $this->t(
                    'Số điện thoại này đã yêu cầu mã OTP quá 5 lần trong hôm nay. Vui lòng thử lại vào ngày mai hoặc liên hệ hotline hỗ trợ.',
                    'This phone number has reached the daily limit of 5 OTP requests. Please try again tomorrow or contact our hotline.',
                    $request
                ),
            ]);
        }

        Cache::put($debounceKey, time() + 30, now()->addSeconds(30));

        // Dùng random_int() an toàn mật mã và reset bộ đếm nhập sai
        $otp = (string) random_int(100000, 999999);
        Cache::put($cacheKey, $otp, now()->addMinutes(5));
        Cache::forget($attemptKey);

        $accessToken = app(ZaloAuthService::class)->getOaAccessToken(false);
        if (empty($accessToken)) {
            $accessToken = app(ZaloAuthService::class)->getOaAccessToken(true, false);
        }

        if (empty($accessToken)) {
            Cache::forget($cacheKey);
            Cache::forget($debounceKey);
            return response()->json([
                'success' => false,
                'message' => $this->t(
                    'Hệ thống Zalo OA chưa sẵn sàng gửi OTP lúc này. Quý khách vui lòng liên hệ trực tiếp Zalo OA hoặc hotline 096 888 63 63 để được hỗ trợ ngay.',
                    'Zalo OA OTP service is temporarily unavailable. Please reach out via Zalo OA or call 096 888 63 63 for immediate assistance.',
                    $request
                ),
            ]);
        }

        $templateId = '567614';

        $callZaloApi = function ($token) use ($zaloPhone, $templateId, $otp) {
            return Http::withHeaders([
                'access_token' => (string) $token,
                'Content-Type' => 'application/json',
            ])->post('https://business.openapi.zalo.me/message/template', [
                'phone'         => $zaloPhone,
                'template_id'   => $templateId,
                'template_data' => [
                    'otp' => (string) $otp,
                ],
            ])->json();
        };

        $resData = $callZaloApi($accessToken);

        if (is_array($resData) && isset($resData['error']) && in_array((int) $resData['error'], [-216, -124], true)) {
            $newAccessToken = app(ZaloAuthService::class)->getOaAccessToken(true, false);
            if ($newAccessToken) {
                $resData = $callZaloApi($newAccessToken);
            }
        }

        if (!is_array($resData) || (isset($resData['error']) && (int) $resData['error'] !== 0)) {
            \Log::error('Zalo ZNS Error: ', is_array($resData) ? $resData : []);
            Cache::forget($cacheKey);
            Cache::forget($debounceKey);
            return response()->json([
                'success' => false,
                'message' => $this->t(
                    'Không gửi được mã OTP qua Zalo (' . ($resData['message'] ?? 'Lỗi kết nối') . '). Vui lòng kiểm tra SĐT có dùng Zalo hoặc liên hệ hotline.',
                    'Unable to send OTP via Zalo (' . ($resData['message'] ?? 'Connection error') . '). Please ensure this number uses Zalo or contact support.',
                    $request
                ),
            ]);
        }

        Cache::put($dailyLimitKey, $dailyCount + 1, now()->endOfDay());

        return response()->json([
            'success'         => true,
            'cooldown'        => 60,
            'daily_remaining' => max(0, 4 - $dailyCount),
            'message'         => $this->t(
                'Đã gửi mã xác nhận gồm 6 số qua Zalo.',
                'A 6-digit verification code has been sent via Zalo.',
                $request
            ),
        ]);
    }

    public function verifyZaloOtp(Request $request)
    {
        $request->validate([
            'phone' => ['required', 'string', 'min:9', 'max:20'],
            'otp'   => ['required', 'string'],
        ]);

        $zaloPhone = $this->formatPhoneForZalo($request->phone);
        $otpInput = preg_replace('/\D/', '', (string) $request->otp);

        $cacheKey = 'zalo_otp_' . $zaloPhone;
        $attemptKey = 'zalo_otp_attempts_' . $zaloPhone;
        $sessionId = $request->session()->getId();
        $successKey = 'zalo_otp_success_' . $zaloPhone . '_' . $sessionId;

        if (Cache::has($successKey) && session()->has('current_customer_id')) {
            return response()->json([
                'success' => true,
                'message' => $this->t('Xác thực thành công!', 'Verification successful!', $request),
            ]);
        }

        $cachedOtp = Cache::get($cacheKey);
        if (!$cachedOtp) {
            return response()->json([
                'success' => false,
                'expired' => true,
                'message' => $this->t(
                    'Mã OTP không tồn tại hoặc đã hết hạn sau 5 phút. Vui lòng yêu cầu gửi lại mã mới.',
                    'OTP code does not exist or has expired (5 minutes). Please request a new code.',
                    $request
                ),
            ]);
        }

        if ($otpInput === '' || !hash_equals((string) $cachedOtp, (string) $otpInput)) {
            $attempts = (int) Cache::get($attemptKey, 0) + 1;
            if ($attempts >= 5) {
                Cache::forget($cacheKey);
                Cache::forget($attemptKey);
                return response()->json([
                    'success' => false,
                    'expired' => true,
                    'message' => $this->t(
                        'Bạn đã nhập sai mã OTP quá 5 lần. Mã OTP đã bị hủy, vui lòng yêu cầu gửi lại mã mới.',
                        'Too many incorrect OTP attempts (5/5). This code has been invalidated; please request a new one.',
                        $request
                    ),
                ]);
            }
            Cache::put($attemptKey, $attempts, now()->addMinutes(5));
            $remaining = 5 - $attempts;
            return response()->json([
                'success'   => false,
                'remaining' => $remaining,
                'message'   => $this->t(
                    "Mã OTP không chính xác. Bạn còn {$remaining} lần thử.",
                    "Incorrect OTP code. You have {$remaining} attempt(s) remaining.",
                    $request
                ),
            ]);
        }

        Cache::forget($cacheKey);
        Cache::forget($attemptKey);

        $normalizedPhone = StoreCustomer::normalizePhone((string) $request->phone);
        $loggedId = (int) session()->get('current_customer_id', 0);
        $loggedCustomer = $loggedId > 0 ? StoreCustomer::find($loggedId) : null;
        $existingByPhone = StoreCustomer::findByPhoneFlexible((string) $request->phone);

        // Giữ nguyên tài khoản Zalo OAuth hiện tại khi khách xác thực SĐT (tránh tạo bản ghi rời làm mất liên kết Zalo)
        if ($loggedCustomer) {
            if ($existingByPhone && (int) $existingByPhone->id !== (int) $loggedCustomer->id) {
                $customer = $existingByPhone;
                if (empty($customer->zalo_id) && !empty($loggedCustomer->zalo_id)) {
                    $zaloIdToMove = $loggedCustomer->zalo_id;
                    $zaloAccess = $loggedCustomer->zalo_access_token;
                    $zaloRefresh = $loggedCustomer->zalo_refresh_token;
                    $zaloExpires = $loggedCustomer->zalo_token_expires_at;
                    $avatarToMove = $loggedCustomer->avatar_url;

                    // Giải phóng unique zalo_id trước khi gán sang hồ sơ đơn hàng chính
                    $loggedCustomer->zalo_id = null;
                    $loggedCustomer->save();

                    $customer->zalo_id = $zaloIdToMove;
                    $customer->avatar_url = $customer->avatar_url ?: $avatarToMove;
                    $customer->fill(StoreCustomer::filterExistingColumns([
                        'zalo_access_token'     => $customer->zalo_access_token ?: $zaloAccess,
                        'zalo_refresh_token'    => $customer->zalo_refresh_token ?: $zaloRefresh,
                        'zalo_token_expires_at' => $customer->zalo_token_expires_at ?: $zaloExpires,
                    ]));
                }
            } else {
                $customer = $loggedCustomer;
                $customer->phone_number = $normalizedPhone;
            }
        } else {
            $customer = $existingByPhone ?: new StoreCustomer();
            if (!$customer->exists) {
                $customer->phone_number = $normalizedPhone;
            }
        }

        $inputName = trim((string) $request->input('name', ''));
        if ($inputName !== '') {
            $customer->name = $inputName;
        } elseif (empty($customer->name)) {
            $customer->name = $this->t('Khách hàng ', 'Customer #', $request) . substr($normalizedPhone, -4);
        }

        $avatar = null;
        if (session()->has('pending_google_user')) {
            $googleData = session()->get('pending_google_user');
            $customer->email = $customer->email ?: ($googleData['email'] ?? null);
            $customer->google_id = $googleData['google_id'] ?? $customer->google_id;
            if ($inputName === '' && !empty($googleData['name'])) {
                $customer->name = $googleData['name'];
            }
            if (!empty($googleData['avatar'])) {
                $avatar = $googleData['avatar'];
                $customer->avatar_url = $avatar;
            }
            session()->forget('pending_google_user');
        }

        $extra = StoreCustomer::filterExistingColumns([
            'last_login_provider' => 'zalo_otp',
            'last_login_at'       => now(),
        ]);
        $customer->fill($extra);
        $customer->save();

        $request->session()->regenerate();
        $newSessionId = $request->session()->getId();
        Cache::put('zalo_otp_success_' . $zaloPhone . '_' . $newSessionId, true, now()->addSeconds(5));

        $this->populateCustomerSession($customer, $avatar);

        // Tự động cấp tặng Voucher chào mừng Zalo (VD: ZALO100K giảm 100K mua Laptop)
        $grantedVouchers = app(\App\Services\VoucherService::class)->grantZaloWelcomeVouchers($customer);
        $grantedPayload = null;
        if (!empty($grantedVouchers)) {
            $firstUv = $grantedVouchers[0];
            $grantedPayload = [
                'code'           => $firstUv->code,
                'name'           => $firstUv->voucher ? $firstUv->voucher->name : $firstUv->code,
                'discount_badge' => $firstUv->voucher ? $firstUv->voucher->discountBadgeText($this->resolveLocale($request) === 'en') : '100K',
                'scope_text'     => $firstUv->voucher ? $firstUv->voucher->scopeLabelsText($this->resolveLocale($request) === 'en') : 'Laptop',
            ];
            session()->flash('voucher_welcome_granted', $grantedPayload);
        }

        return response()->json([
            'success'         => true,
            'message'         => $grantedPayload
                ? $this->t(
                    'Đăng nhập thành công! Bạn được tặng mã ' . $grantedPayload['code'] . ' (' . $grantedPayload['discount_badge'] . ' mua Laptop).',
                    'Signed in! You received voucher ' . $grantedPayload['code'] . ' (' . $grantedPayload['discount_badge'] . ' for Laptops).',
                    $request
                )
                : $this->t('Đăng nhập thành công! Đang tải lại...', 'Signed in successfully! Redirecting...', $request),
            'granted_voucher' => $grantedPayload,
            'customer'        => [
                'name'  => $customer->display_name,
                'phone' => $customer->phone_number,
            ],
        ]);
    }

    /**
     * Đăng nhập khách hàng bằng Số điện thoại + Mật khẩu (dành cho tài khoản đã cài mật khẩu).
     */
    public function loginWithPassword(Request $request)
    {
        $rawPhone = preg_replace('/[^0-9+]/', '', (string) $request->input('phone', ''));
        $password = (string) $request->input('password', '');

        $normalized = StoreCustomer::normalizePhone($rawPhone);
        if (strlen($normalized) < 9 || strlen($normalized) > 15 || $password === '') {
            return response()->json([
                'success' => false,
                'message' => $this->t(
                    'Vui lòng nhập đầy đủ số điện thoại và mật khẩu.',
                    'Please enter both your phone number and password.',
                    $request
                ),
            ]);
        }

        $throttleKey = 'cust_pw_fail_' . sha1($normalized . '|' . $request->ip());
        $fails = (int) Cache::get($throttleKey, 0);
        if ($fails >= 5) {
            return response()->json([
                'success' => false,
                'message' => $this->t(
                    'Bạn đã nhập sai mật khẩu quá 5 lần. Vui lòng thử lại sau 5 phút hoặc đăng nhập nhanh bằng Zalo.',
                    'Too many failed sign-in attempts. Please wait 5 minutes or sign in using Zalo.',
                    $request
                ),
            ]);
        }

        $customer = StoreCustomer::findByPhoneFlexible($rawPhone);
        if (!$customer || empty($customer->password) || !Hash::check($password, $customer->password)) {
            Cache::put($throttleKey, $fails + 1, now()->addMinutes(5));
            return response()->json([
                'success' => false,
                'message' => $this->t(
                    'Số điện thoại hoặc mật khẩu chưa đúng (nếu bạn chưa cài mật khẩu, vui lòng chọn đăng nhập bằng Zalo).',
                    'Incorrect phone number or password (if you have not set a password yet, please sign in with Zalo).',
                    $request
                ),
            ]);
        }

        Cache::forget($throttleKey);
        $customer->fill(StoreCustomer::filterExistingColumns([
            'last_login_provider' => 'password',
            'last_login_at'       => now(),
        ]));
        $customer->save();

        $request->session()->regenerate();
        $this->populateCustomerSession($customer);

        return response()->json([
            'success' => true,
            'message' => $this->t('Đăng nhập thành công! Đang chuyển hướng...', 'Signed in successfully! Redirecting...', $request),
        ]);
    }

    // =========================================================================
    // PHẦN 2: ĐĂNG NHẬP BẰNG GOOGLE (YÊU CẦU OTP SĐT)
    // =========================================================================

    /**
     * Làm sạch URL quay lại sau khi đăng nhập (chỉ chấp nhận URL nội bộ cùng domain, tránh open-redirect và vòng lặp auth).
     */
    private function sanitizeCustomerReturnUrl(?string $rawUrl, Request $request): ?string
    {
        $raw = trim((string) $rawUrl);
        if ($raw === '') {
            return null;
        }

        if (strpos($raw, '//') === 0) {
            return null;
        }

        if (preg_match('#^https?://#i', $raw)) {
            $parsed = @parse_url($raw);
            if (!is_array($parsed) || empty($parsed['host'])) {
                return null;
            }
            if (strcasecmp($parsed['host'], $request->getHost()) !== 0) {
                return null;
            }
            $path = isset($parsed['path']) ? $parsed['path'] : '/';
            $query = isset($parsed['query']) && $parsed['query'] !== '' ? ('?' . $parsed['query']) : '';
            $raw = $path . $query;
        }

        if (strpos($raw, '/') !== 0) {
            $raw = '/' . ltrim($raw, '/');
        }

        // Bỏ qua các đường dẫn auth / api / admin
        if (preg_match('#^/(?:(?:en|vi)/)?(?:login|logout|dang-xuat|api|admin)(?:/|$|\?)#i', $raw)) {
            return null;
        }

        return $raw;
    }

    public function redirectToGoogle(Request $request)
    {
        $prev = (string) url()->previous();
        $returnUrl = $this->sanitizeCustomerReturnUrl($request->query('return_url') ?: $prev, $request);
        if ($returnUrl !== null) {
            session()->put('customer_auth_return_url', $returnUrl);
        }
        session()->put('oauth_locale', ($request->query('locale') === 'en' || strpos($prev, '/en') !== false) ? 'en' : 'vi');
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback(Request $request)
    {
        $oauthLoc = session()->pull('oauth_locale');
        $targetLoc = in_array($oauthLoc, ['vi', 'en'], true) ? $oauthLoc : $this->resolveLocale($request);

        try {
            $googleUser = Socialite::driver('google')->user();
            $customer = StoreCustomer::where('email', $googleUser->getEmail())->first();

            if ($customer && $customer->phone_number) {
                $customer->fill(StoreCustomer::filterExistingColumns([
                    'last_login_provider' => 'google',
                    'last_login_at'       => now(),
                ]));
                if ($googleUser->getAvatar()) {
                    $customer->avatar_url = $googleUser->getAvatar();
                }
                $customer->save();

                $request->session()->regenerate();
                $this->populateCustomerSession($customer, $googleUser->getAvatar());

                $returnUrl = $this->sanitizeCustomerReturnUrl((string) session()->pull('customer_auth_return_url', ''), $request);
                $targetUrl = $returnUrl ?: locale_url('/tai-khoan', $targetLoc);

                $redirect = redirect($targetUrl)->with(
                    'success',
                    $targetLoc === 'en' ? 'Signed in with Google successfully!' : 'Đăng nhập Google thành công!'
                );
                if (!$customer->hasRealPhone()) {
                    $redirect->with('missing_phone_alert', true);
                }
                return $redirect;
            }

            session()->put('pending_google_user', [
                'name'      => $googleUser->getName(),
                'email'     => $googleUser->getEmail(),
                'google_id' => $googleUser->getId(),
                'avatar'    => $googleUser->getAvatar(),
            ]);

            return redirect(locale_url('/', $targetLoc))->with('require_phone_verification', true);
        } catch (\Exception $e) {
            return redirect(locale_url('/', $targetLoc))->with(
                'error',
                ($targetLoc === 'en' ? 'Google authentication error: ' : 'Lỗi xác thực Google: ') . $e->getMessage()
            );
        }
    }

    // =========================================================================
    // PHẦN 3: ĐĂNG NHẬP ZALO OAUTH v4 (PKCE + GRAPH /v2.0/me + OA USER DETAIL)
    // =========================================================================

    private function resolveZaloRedirectUri(Request $request = null, string $routeName = 'handleZaloCallback'): string
    {
        if ($routeName === 'handleZaloCallback') {
            $configured = trim((string) config('services.zalo.redirect'));
            if ($configured !== '') {
                return $configured;
            }
        }

        $uri = route($routeName);
        $appUrl = trim((string) config('app.url'));
        if ($appUrl !== '' && stripos($appUrl, 'https://') === 0 && stripos($uri, 'http://') === 0) {
            $appHost = parse_url($appUrl, PHP_URL_HOST);
            $uriHost = parse_url($uri, PHP_URL_HOST);
            if ($appHost && $uriHost && strcasecmp($appHost, $uriHost) === 0) {
                $uri = 'https://' . substr($uri, 7);
            }
        }

        return $uri;
    }

    private function redirectNoStore(string $url)
    {
        return redirect($url)->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
    }

    public function redirectToZalo(Request $request)
    {
        $zalo = app(ZaloAuthService::class);
        $prev = (string) url()->previous();
        $locale = ($request->query('locale') === 'en' || strpos($prev, '/en/') !== false || substr($prev, -3) === '/en') ? 'en' : 'vi';

        if (!$zalo->isConfigured()) {
            return $this->redirectNoStore(locale_url('/', $locale))->with(
                'error',
                $locale === 'en'
                    ? 'Zalo sign-in is not configured on this server (missing ZALO_APP_ID / ZALO_APP_SECRET).'
                    : 'Đăng nhập Zalo chưa được cấu hình (thiếu ZALO_APP_ID hoặc ZALO_APP_SECRET).'
            );
        }

        $reqNext = (string) $request->query('next', '');
        $returnUrl = $this->sanitizeCustomerReturnUrl($request->query('return_url') ?: $prev, $request);

        if (in_array($reqNext, ['orders', 'vouchers', 'cart', 'account'], true)) {
            $next = $reqNext;
        } elseif (strpos((string) ($returnUrl ?: $prev), 'gio-hang') !== false) {
            $next = 'cart';
        } elseif (strpos((string) ($returnUrl ?: $prev), 'lich-su-mua-hang') !== false) {
            $next = 'orders';
        } else {
            $next = 'back';
        }

        $state = Str::random(40);
        $pkce  = $zalo->generatePkcePair();

        session()->put('oauth_locale', $locale);
        session()->put('zalo_auth_next', $next);
        if ($returnUrl !== null) {
            session()->put('customer_auth_return_url', $returnUrl);
        } else {
            session()->forget('customer_auth_return_url');
        }
        session()->put('zalo_auth_state', $state);
        session()->put('zalo_code_verifier', $pkce['code_verifier']);
        session()->save();

        $redirectUri  = $this->resolveZaloRedirectUri($request, 'handleZaloCallback');
        $authorizeUrl = $zalo->buildAuthorizeUrl($redirectUri, $state, $pkce['code_challenge']);

        return redirect()->away($authorizeUrl)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
    }

    public function handleZaloCallback(Request $request)
    {
        $zalo      = app(ZaloAuthService::class);
        $oauthLoc  = session()->pull('oauth_locale');
        $next      = (string) session()->pull('zalo_auth_next', 'account');
        $targetLoc = in_array($oauthLoc, ['vi', 'en'], true) ? $oauthLoc : $this->resolveLocale($request);

        $expectedState = (string) session()->pull('zalo_auth_state', '');
        $codeVerifier  = (string) session()->pull('zalo_code_verifier', '');
        $state         = (string) $request->query('state', '');
        $code          = trim((string) ($request->query('code') ?: $request->query('oauth_code', '')));

        $fallbackRedirect = $next === 'orders'
            ? locale_url('/lich-su-mua-hang', $targetLoc)
            : locale_url('/', $targetLoc);

        if ($request->filled('error') || $request->filled('error_reason')) {
            $errDesc = trim((string) ($request->query('error_description') ?: $request->query('error_reason') ?: $request->query('error')));
            return $this->redirectNoStore($fallbackRedirect)->with(
                'error',
                $targetLoc === 'en'
                    ? ('Zalo sign-in was canceled' . ($errDesc !== '' ? ': ' . $errDesc : '.'))
                    : ('Đăng nhập Zalo đã bị hủy' . ($errDesc !== '' ? ': ' . $errDesc : '.'))
            );
        }

        if ($expectedState === '' || $state === '' || !hash_equals($expectedState, $state) || $codeVerifier === '') {
            return $this->redirectNoStore($fallbackRedirect)->with(
                'error',
                $targetLoc === 'en'
                    ? 'Zalo sign-in session is invalid or expired. Please try again.'
                    : 'Phiên đăng nhập Zalo không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.'
            );
        }

        if ($code === '') {
            return $this->redirectNoStore($fallbackRedirect)->with(
                'error',
                $targetLoc === 'en' ? 'Authorization code not received from Zalo.' : 'Không nhận được mã ủy quyền từ Zalo.'
            );
        }

        try {
            $tokenData = $zalo->exchangeCodeForUserToken($code, $codeVerifier);
        } catch (\Throwable $e) {
            \Log::error('Zalo OAuth token exchange exception: ' . $e->getMessage());
            $tokenData = ['error_description' => $e->getMessage()];
        }

        if (empty($tokenData['access_token'])) {
            \Log::warning('Zalo OAuth token exchange failed', is_array($tokenData) ? $tokenData : []);
            $errCode = isset($tokenData['error']) && $tokenData['error'] !== 0 ? ('#' . $tokenData['error'] . ': ') : '';
            $zaloMsg = trim((string) ($tokenData['error_description'] ?? ($tokenData['message'] ?? ($tokenData['error_name'] ?? ($tokenData['error_reason'] ?? '')))));
            $detail = trim($errCode . $zaloMsg);
            return $this->redirectNoStore($fallbackRedirect)->with(
                'error',
                ($targetLoc === 'en' ? 'Zalo authentication failed.' : 'Xác thực Zalo thất bại.')
                . ($detail !== '' ? ' (' . $detail . ')' : '')
            );
        }

        try {
            $profile = $zalo->fetchUserProfile((string) $tokenData['access_token']);
        } catch (\Throwable $e) {
            \Log::error('Zalo Graph /me exception: ' . $e->getMessage());
            $profile = ['ok' => false, 'message' => $e->getMessage()];
        }

        if (empty($profile['ok']) || empty($profile['id'])) {
            \Log::warning('Zalo Graph /me failed', is_array($profile) ? $profile : []);
            $pDetail = trim((string) ($profile['message'] ?? ''));
            return $this->redirectNoStore($fallbackRedirect)->with(
                'error',
                ($targetLoc === 'en' ? 'Unable to retrieve profile from Zalo.' : 'Không lấy được thông tin tên và ảnh từ Zalo.')
                . ($pDetail !== '' ? ' (' . $pDetail . ')' : '')
            );
        }

        $zaloId = (string) $profile['id'];
        $name   = $profile['name'] !== '' ? $profile['name'] : ($targetLoc === 'en' ? 'Zalo User' : 'Người dùng Zalo');
        $avatar = $profile['avatar'] ?? null;

        // Chỉ tra cứu bổ sung OA (/v3.0/oa/user/detail) khi hệ thống có cấu hình OA token
        $oaInfo  = $zalo->hasOaTokenSource() ? $zalo->fetchOaUserDetail($zaloId) : [];
        $oaPhone = (string) ($oaInfo['phone'] ?? '');
        if (!$avatar && !empty($oaInfo['avatar'])) {
            $avatar = $oaInfo['avatar'];
        }

        $userAccessToken  = (string) $tokenData['access_token'];
        $userRefreshToken = !empty($tokenData['refresh_token']) ? (string) $tokenData['refresh_token'] : null;
        $userExpiresIn    = max(300, (int) ($tokenData['expires_in'] ?? 3600));
        $userExpiresAt    = now()->addSeconds($userExpiresIn);

        $customer = DB::transaction(function () use ($zaloId, $name, $avatar, $oaInfo, $oaPhone, $userAccessToken, $userRefreshToken, $userExpiresAt) {
            $dummyPhone = 'ZALO_' . $zaloId;

            $customer = StoreCustomer::where('zalo_id', $zaloId)->first();
            if (!$customer) {
                $customer = StoreCustomer::where('phone_number', $dummyPhone)->first();
            }

            $guestByPhone = $oaPhone !== '' ? StoreCustomer::findByPhoneFlexible($oaPhone) : null;

            if (!$customer && $guestByPhone) {
                $customer = $guestByPhone;
            }

            if (!$customer) {
                $customer = new StoreCustomer();
                $customer->phone_number = $oaPhone !== '' ? $oaPhone : $dummyPhone;
            } elseif (!$customer->hasRealPhone() && $oaPhone !== '') {
                if ($guestByPhone && $guestByPhone->id !== $customer->id) {
                    if (empty($guestByPhone->zalo_id) && empty($guestByPhone->google_id) && empty($guestByPhone->password)) {
                        StoreOrder::where('customer_id', $guestByPhone->id)->update(['customer_id' => $customer->id]);
                        if (Schema::hasTable('b2b_contacts')) {
                            B2bContact::where('customer_id', $guestByPhone->id)->update(['customer_id' => $customer->id]);
                        }
                        if (empty($customer->email) && !empty($guestByPhone->email)) {
                            $customer->email = $guestByPhone->email;
                        }
                        $guestByPhone->delete();
                        $customer->phone_number = $oaPhone;
                    }
                } elseif (!$guestByPhone) {
                    $customer->phone_number = $oaPhone;
                }
            }

            $updates = [
                'name'                  => $name,
                'zalo_id'               => $zaloId,
                'zalo_access_token'     => $userAccessToken,
                'zalo_token_expires_at' => $userExpiresAt,
                'last_login_provider'   => 'zalo_oauth',
                'last_login_at'         => now(),
            ];
            if ($userRefreshToken !== null) {
                $updates['zalo_refresh_token'] = $userRefreshToken;
            }
            if ($avatar) {
                $updates['avatar_url'] = $avatar;
            }
            if (empty($customer->address) && !empty($oaInfo['address'])) {
                $updates['address'] = $oaInfo['address'];
            }
            if (empty($customer->city) && !empty($oaInfo['city'])) {
                $updates['city'] = $oaInfo['city'];
            }
            if (empty($customer->district) && !empty($oaInfo['district'])) {
                $updates['district'] = $oaInfo['district'];
            }

            $customer->fill(StoreCustomer::filterExistingColumns($updates));
            $customer->save();

            return $customer;
        });

        $request->session()->regenerate();
        $this->populateCustomerSession($customer, $avatar);

        // Tự động cấp tặng Voucher chào mừng Zalo (VD: ZALO100K giảm 100K mua Laptop)
        $grantedVouchers = app(\App\Services\VoucherService::class)->grantZaloWelcomeVouchers($customer);
        $grantedPayload = null;
        if (!empty($grantedVouchers)) {
            $firstUv = $grantedVouchers[0];
            $grantedPayload = [
                'code'           => $firstUv->code,
                'name'           => $firstUv->voucher ? $firstUv->voucher->name : $firstUv->code,
                'discount_badge' => $firstUv->voucher ? $firstUv->voucher->discountBadgeText($targetLoc === 'en') : '100K',
                'scope_text'     => $firstUv->voucher ? $firstUv->voucher->scopeLabelsText($targetLoc === 'en') : 'Laptop',
            ];
        }

        $savedReturnUrl = $this->sanitizeCustomerReturnUrl((string) session()->pull('customer_auth_return_url', ''), $request);

        if ($next === 'orders') {
            $targetUrl = locale_url('/tai-khoan/lich-su-mua-hang', $targetLoc);
        } elseif ($next === 'cart') {
            $targetUrl = locale_url('/gio-hang', $targetLoc);
        } elseif ($savedReturnUrl !== null) {
            // Quay lại đúng trang khách đang đứng trước khi bấm Đăng nhập / Voucher
            $targetUrl = $savedReturnUrl;
        } elseif ($next === 'vouchers') {
            $targetUrl = locale_url('/tai-khoan/voucher', $targetLoc);
        } else {
            $targetUrl = locale_url('/tai-khoan', $targetLoc);
        }

        $successMsg = $grantedPayload
            ? ($targetLoc === 'en'
                ? ('Signed in with Zalo! Gift voucher ' . $grantedPayload['code'] . ' (' . $grantedPayload['discount_badge'] . ') has been added to your wallet.')
                : ('Đăng nhập Zalo thành công! Tặng bạn mã ' . $grantedPayload['code'] . ' (' . $grantedPayload['discount_badge'] . ' mua ' . $grantedPayload['scope_text'] . ') trong Kho Voucher.'))
            : ($targetLoc === 'en' ? 'Signed in with Zalo successfully!' : 'Đăng nhập bằng Zalo thành công!');

        $redirect = $this->redirectNoStore($targetUrl)->with('success', $successMsg);
        if ($grantedPayload) {
            $redirect->with('voucher_welcome_granted', $grantedPayload);
        }
        if (!$customer->hasRealPhone()) {
            $redirect->with('missing_phone_alert', true);
        }
        return $redirect;
    }

    /**
     * Admin Super-User: kết nối / cấp lại OA Access Token & Refresh Token qua OA OAuth v4 (PKCE).
     */
    public function redirectToZaloOa(Request $request)
    {
        $zalo = app(ZaloAuthService::class);
        if (!$zalo->isConfigured()) {
            return redirect()->route('admin.index.index')->with('error', 'Chưa cấu hình ZALO_APP_ID / ZALO_APP_SECRET.');
        }

        $state = Str::random(40);
        $pkce  = $zalo->generatePkcePair();

        session()->put('zalo_oa_auth_state', $state);
        session()->put('zalo_oa_code_verifier', $pkce['code_verifier']);
        session()->save();

        $redirectUri  = $this->resolveZaloRedirectUri($request, 'admin.zalo.oa_callback');
        $authorizeUrl = $zalo->buildOaAuthorizeUrl($redirectUri, $state, $pkce['code_challenge']);

        return redirect()->away($authorizeUrl)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
    }

    public function handleZaloOaCallback(Request $request)
    {
        $zalo          = app(ZaloAuthService::class);
        $expectedState = (string) session()->pull('zalo_oa_auth_state', '');
        $codeVerifier  = (string) session()->pull('zalo_oa_code_verifier', '');
        $state         = (string) $request->query('state', '');
        $code          = trim((string) ($request->query('code') ?: $request->query('oauth_code', '')));

        if ($expectedState === '' || $code === '' || $codeVerifier === '' || ($state !== '' && !hash_equals($expectedState, $state))) {
            return redirect()->route('admin.index.index')->with('error', 'Ủy quyền Zalo OA thất bại hoặc phiên OAuth không hợp lệ.');
        }

        try {
            $res = $zalo->exchangeCodeForOaToken($code, $codeVerifier);
        } catch (\Throwable $e) {
            return redirect()->route('admin.index.index')->with('error', 'Lỗi kết nối Zalo OA: ' . $e->getMessage());
        }

        if (!empty($res['ok'])) {
            return redirect()->route('admin.index.index')->with('success', 'Đã cấp mới OA Access Token & Refresh Token và lưu vào database!');
        }

        return redirect()->route('admin.index.index')->with('error', 'Không đổi được OA Token: ' . ($res['message'] ?? 'Unknown error'));
    }

    // =========================================================================
    // PHẦN 4: CÁC HÀM TIỆN ÍCH
    // =========================================================================

    public function logout(Request $request)
    {
        $prev = (string) url()->previous();
        $loc = ($this->resolveLocale($request) === 'en' || strpos($prev, '/en/') !== false || substr($prev, -3) === '/en')
            ? 'en'
            : 'vi';

        session()->forget([
            'current_customer_id',
            'current_customer_name',
            'current_customer_phone',
            'current_customer_avatar',
            'zalo_auth_state',
            'zalo_code_verifier',
            'zalo_auth_next',
            'pending_google_user',
        ]);

        $msg = $loc === 'en' ? 'You have signed out successfully.' : 'Bạn đã đăng xuất thành công.';
        if (strpos($prev, '/tai-khoan') !== false || $prev === '') {
            return redirect(locale_url('/', $loc))->with('success', $msg);
        }
        return redirect()->back()->with('success', $msg);
    }
}
