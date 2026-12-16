<?php

namespace App\Http\Middleware;

use App\Services\AdminAuditService;
use Closure;
use Illuminate\Support\Facades\Auth;

class EnsureAdminRole
{
    /**
     * Kiểm soát phân quyền thống nhất cho toàn bộ hệ thống Admin:
     * - super  (mặc định): chỉ Super Admin (role == 0) - cấu hình kỹ thuật/code/SEO/user
     * - admin  : Super Admin (role == 0) HOẶC Admin vận hành non-code (role == 3)
     * - editor : Super Admin / Admin (0, 3) HOẶC Biên tập / Đăng bài (role == 2 && active == 1)
     * - price  : Super Admin / Admin (0, 3) HOẶC Biên tập & Sửa giá (role == 2)
     * - sales  : Super Admin / Admin (0, 3) HOẶC Nhân viên bán hàng / Xem đơn (role == 1)
     *
     * Mọi truy cập bị từ chối đều được ghi log status = 'denied' vào admin_activity_logs.
     */
    public function handle($request, Closure $next, $level = 'super')
    {
        if (!Auth::check()) {
            if ($request->expectsJson() || $request->ajax() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Vui lòng đăng nhập tài khoản quản trị.',
                ], 401);
            }
            return redirect()->route('auth.auth.login');
        }

        $user = Auth::user();
        $role = (int) $user->role;
        $active = (int) ($user->active ?? 0);

        $allowed = false;
        switch ($level) {
            case 'super':
                $allowed = ($role === 0);
                break;
            case 'admin':
                $allowed = ($role === 0 || $role === 3);
                break;
            case 'editor':
                $allowed = ($role === 0 || $role === 3) || ($role === 2 && $active === 1);
                break;
            case 'price':
                $allowed = ($role === 0 || $role === 3 || $role === 2);
                break;
            case 'sales':
                $allowed = ($role === 0 || $role === 3 || $role === 1);
                break;
            default:
                $allowed = ($role === 0);
                break;
        }

        if (!$allowed) {
            $meta = AdminAuditService::describeRequest($request, 'denied');
            AdminAuditService::record([
                'module'      => $meta['module'],
                'action'      => 'access_denied',
                'status'      => 'denied',
                'status_code' => 403,
                'target_type' => $meta['target_type'],
                'target_id'   => $meta['target_id'],
                'description' => $meta['description'] . " [Yêu cầu quyền: {$level}]",
                'payload'     => $request->except(['_token', 'password', 'password_confirmation']),
            ], $request);
            $request->attributes->set('_audit_logged', true);

            if ($request->expectsJson() || $request->ajax() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tài khoản của bạn không có quyền thực hiện thao tác này.',
                ], 403);
            }

            return redirect()->route('admin.index.index')
                ->with('error', 'Tài khoản của bạn không có quyền truy cập hoặc thực hiện chức năng này.');
        }

        return $next($request);
    }
}
