<?php

namespace App\Http\Middleware;

use App\Services\AdminAuditService;
use Closure;
use Illuminate\Support\Facades\Auth;

class AdminAuditMiddleware
{
    /**
     * Tự động ghi nhật ký mọi thao tác thay đổi dữ liệu trong Admin
     * (gồm trạng thái thành công / thất bại / bị từ chối quyền).
     */
    public function handle($request, Closure $next)
    {
        $response = $next($request);

        try {
            if (!Auth::check() || $request->attributes->get('_audit_logged')) {
                return $response;
            }

            $routeName = $request->route() ? (string) $request->route()->getName() : '';
            if (strpos($routeName, 'admin.activity_log.index') === 0) {
                return $response;
            }

            $method = strtoupper($request->method());
            $isMutatingMethod = in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true);
            $isStateChangingGet = ($method === 'GET') && (bool) preg_match(
                '/(delete|destroy|active|sale|status|getPrice|position|duplicate|accept|activeConfig|deletePicture|deleteEn|deletePromotion|deleteGift|deleteCombo|deleteQuestion)/i',
                $routeName . ' ' . $request->path()
            );

            if (!$isMutatingMethod && !$isStateChangingGet) {
                return $response;
            }

            $statusCode = method_exists($response, 'getStatusCode') ? (int) $response->getStatusCode() : 200;
            $status = 'success';

            if ($statusCode === 403) {
                $status = 'denied';
            } elseif ($statusCode >= 400) {
                $status = 'failed';
            } else {
                // Kiểm tra JSON response {success: false} hoặc Laravel session validation errors / flash error
                if (method_exists($response, 'getContent')) {
                    $content = (string) $response->getContent();
                    if (strpos($content, '"success":false') !== false) {
                        $status = 'failed';
                    }
                }
                if ($request->hasSession()) {
                    $session = $request->session();
                    $errors = $session->get('errors');
                    if (($errors && method_exists($errors, 'any') && $errors->any()) || $session->has('error')) {
                        $status = 'failed';
                    }
                }
            }

            $meta = AdminAuditService::describeRequest($request, $status);

            AdminAuditService::record([
                'module'      => $meta['module'],
                'action'      => $meta['action'],
                'status'      => $status,
                'status_code' => $statusCode,
                'target_type' => $meta['target_type'],
                'target_id'   => $meta['target_id'],
                'description' => $meta['description'],
                'payload'     => $request->all(),
            ], $request);
        } catch (\Throwable $e) {
            // Không ảnh hưởng luồng xử lý chính
        }

        return $response;
    }
}
