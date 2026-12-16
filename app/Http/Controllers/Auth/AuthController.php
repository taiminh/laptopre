<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AdminAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    private function sanitizeAdminReturnUrl(?string $rawUrl, Request $request): ?string
    {
        $raw = trim((string) $rawUrl);
        if ($raw === '' || strpos($raw, '//') === 0) {
            return null;
        }
        if (preg_match('#^https?://#i', $raw)) {
            $parsed = @parse_url($raw);
            if (!is_array($parsed) || empty($parsed['host']) || strcasecmp($parsed['host'], $request->getHost()) !== 0) {
                return null;
            }
            $raw = ($parsed['path'] ?? '/') . (!empty($parsed['query']) ? ('?' . $parsed['query']) : '');
        }
        if (strpos($raw, '/') !== 0) {
            $raw = '/' . ltrim($raw, '/');
        }
        // Chỉ chấp nhận quay lại trang nội bộ hợp lệ (không quay lại chính /login hoặc /logout)
        if (preg_match('#^/(?:login|logout)(?:/|$|\?)#i', $raw)) {
            return null;
        }
        return $raw;
    }

    public function getLogin(Request $request)
    {
        if (Auth::check()) {
            return redirect()->intended(route('admin.index.index'));
        }

        if (!session()->has('url.intended')) {
            $candidate = $request->query('redirect') ?: url()->previous();
            $safe = $this->sanitizeAdminReturnUrl($candidate, $request);
            if ($safe !== null && strpos($safe, '/admin') === 0) {
                session()->put('url.intended', $safe);
            }
        }

        return view('auth.auth.login');
    }

    public function postLogin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            AdminAuditService::record([
                'user_id'         => null,
                'user_name'       => 'Khách đăng nhập',
                'user_email'      => trim((string) $request->input('name', '')),
                'user_role_label' => 'Chưa đăng nhập',
                'module'          => 'auth',
                'action'          => 'login_failed',
                'status'          => 'failed',
                'status_code'     => 422,
                'description'     => 'Đăng nhập thất bại: thiếu tên đăng nhập hoặc mật khẩu',
                'payload'         => ['email_attempt' => trim((string) $request->input('name', ''))],
            ], $request);
            return back()->withErrors($validator)->withInput();
        }

        $name = trim($request->name);
        $password = trim($request->password);

        if (Auth::attempt(['email' => $name, 'password' => $password])) {
            $user = Auth::user();
            AdminAuditService::record([
                'user'        => $user,
                'module'      => 'auth',
                'action'      => 'login_success',
                'status'      => 'success',
                'status_code' => 200,
                'target_type' => 'user',
                'target_id'   => (string) $user->id,
                'description' => "Đăng nhập thành công ({$user->name} - {$user->email})",
            ], $request);

            $request->session()->regenerate();
            return redirect()->intended(route('admin.index.index'));
        }

        AdminAuditService::record([
            'user_id'         => null,
            'user_name'       => 'Khách đăng nhập',
            'user_email'      => $name,
            'user_role_label' => 'Chưa đăng nhập',
            'module'          => 'auth',
            'action'          => 'login_failed',
            'status'          => 'failed',
            'status_code'     => 401,
            'description'     => "Đăng nhập sai tài khoản hoặc mật khẩu (tài khoản thử: {$name})",
            'payload'         => ['email_attempt' => $name],
        ], $request);

        return redirect()->route('auth.auth.login')->with('msg', 'Sai username hoặc password');
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            $user = Auth::user();
            AdminAuditService::record([
                'user'        => $user,
                'module'      => 'auth',
                'action'      => 'logout',
                'status'      => 'success',
                'status_code' => 200,
                'target_type' => 'user',
                'target_id'   => (string) $user->id,
                'description' => "Đăng xuất khỏi hệ thống ({$user->name})",
            ], $request);
        }

        Auth::logout();
        return redirect()->route('auth.auth.login');
    }
}
