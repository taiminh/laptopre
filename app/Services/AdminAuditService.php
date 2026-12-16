<?php

namespace App\Services;

use App\Model\AdminActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class AdminAuditService
{
    const DEFAULT_RETENTION_DAYS = 14;

    protected static $sensitiveKeys = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        '_token',
        '_method',
        'token',
        'secret',
        'api_key',
    ];

    /**
     * Ghi 1 dòng nhật ký thao tác Admin (luôn bọc try/catch để không bao giờ làm lỗi luồng chính)
     */
    public static function record(array $data, Request $request = null)
    {
        try {
            $user = $data['user'] ?? Auth::user();
            $req = $request ?: request();

            $payload = $data['payload'] ?? null;
            if (is_array($payload)) {
                $payload = self::sanitizePayload($payload);
                $payload = !empty($payload) ? json_encode($payload, JSON_UNESCAPED_UNICODE) : null;
            }
            if (is_string($payload) && mb_strlen($payload) > 1800) {
                $payload = mb_substr($payload, 0, 1800) . '...[truncated]';
            }

            AdminActivityLog::create([
                'user_id'         => $data['user_id'] ?? ($user ? $user->id : null),
                'user_name'       => mb_substr((string) ($data['user_name'] ?? ($user ? $user->name : 'Khách')), 0, 120),
                'user_email'      => mb_substr((string) ($data['user_email'] ?? ($user ? $user->email : '')), 0, 160),
                'user_role_label' => mb_substr((string) ($data['user_role_label'] ?? AdminActivityLog::roleLabelForUser($user)), 0, 60),
                'module'          => mb_substr((string) ($data['module'] ?? 'system'), 0, 60),
                'action'          => mb_substr((string) ($data['action'] ?? 'unknown'), 0, 100),
                'status'          => in_array(($data['status'] ?? 'success'), ['success', 'failed', 'denied'], true) ? $data['status'] : 'success',
                'status_code'     => (int) ($data['status_code'] ?? 200),
                'method'          => mb_substr(strtoupper((string) ($data['method'] ?? ($req ? $req->method() : 'GET'))), 0, 10),
                'route_name'      => mb_substr((string) ($data['route_name'] ?? ($req && $req->route() ? $req->route()->getName() : '')), 0, 120),
                'url'             => mb_substr((string) ($data['url'] ?? ($req ? $req->fullUrl() : '')), 0, 500),
                'target_type'     => isset($data['target_type']) ? mb_substr((string) $data['target_type'], 0, 60) : null,
                'target_id'       => isset($data['target_id']) ? mb_substr((string) $data['target_id'], 0, 60) : null,
                'description'     => mb_substr((string) ($data['description'] ?? ''), 0, 500),
                'payload'         => $payload,
                'ip_address'      => $req ? $req->ip() : null,
                'user_agent'      => $req ? mb_substr((string) $req->userAgent(), 0, 300) : null,
                'created_at'      => now(),
            ]);

            self::maybeAutoPrune();
        } catch (\Throwable $e) {
            Log::warning('[AdminAuditService] Failed to record audit log: ' . $e->getMessage());
        }
    }

    /**
     * Lọc bỏ mật khẩu, token và rút gọn các field HTML quá dài để DB nhẹ gọn
     */
    public static function sanitizePayload(array $input)
    {
        $clean = [];
        foreach ($input as $k => $v) {
            $kl = strtolower((string) $k);
            $isSensitive = false;
            foreach (self::$sensitiveKeys as $sk) {
                if ($kl === $sk || strpos($kl, 'password') !== false || strpos($kl, 'secret') !== false) {
                    $isSensitive = true;
                    break;
                }
            }
            if ($isSensitive) {
                continue;
            }
            if (is_object($v)) {
                $clean[$k] = '[File/Object]';
            } elseif (is_array($v)) {
                if (count($v) > 15) {
                    $clean[$k] = '[Array: ' . count($v) . ' items]';
                } else {
                    $clean[$k] = self::sanitizePayload($v);
                }
            } elseif (is_string($v)) {
                if (mb_strlen($v) > 220) {
                    $clean[$k] = mb_substr(strip_tags($v), 0, 120) . '... [' . mb_strlen($v) . ' chars]';
                } else {
                    $clean[$k] = $v;
                }
            } else {
                $clean[$k] = $v;
            }
        }
        return $clean;
    }

    /**
     * Xóa các bản ghi log cũ hơn $days ngày (mặc định 14 ngày)
     */
    public static function pruneOldLogs($days = self::DEFAULT_RETENTION_DAYS)
    {
        $days = max(1, (int) $days);
        $cutoff = now()->subDays($days);
        return (int) AdminActivityLog::where('created_at', '<', $cutoff)->delete();
    }

    /**
     * Tự động dọn log > 14 ngày mỗi 6 tiếng 1 lần (đảm bảo không phình DB ngay cả khi server chưa bật cron)
     */
    public static function maybeAutoPrune($days = self::DEFAULT_RETENTION_DAYS)
    {
        try {
            if (Cache::add('admin_activity_logs_auto_prune_v1', 1, 21600)) {
                self::pruneOldLogs($days);
            }
        } catch (\Throwable $e) {
            // Bỏ qua lỗi cache nếu chưa sẵn sàng
        }
    }

    /**
     * Chuyển route Admin thành module + mô tả tiếng Việt dễ đọc
     */
    public static function describeRequest(Request $request, $status = 'success')
    {
        $route = $request->route();
        $routeName = $route ? (string) $route->getName() : '';
        $parts = explode('.', $routeName);
        $module = $parts[1] ?? 'system';
        $actionKey = isset($parts[2]) ? implode('.', array_slice($parts, 2)) : strtolower($request->method());

        $targetId = null;
        if ($route) {
            foreach (['id', 'cid', 'pid'] as $param) {
                $val = $route->parameter($param);
                if ($val !== null && $val !== '') {
                    $targetId = (string) $val;
                    break;
                }
            }
        }
        if ($targetId === null && $request->filled('id')) {
            $targetId = (string) $request->input('id');
        }

        $labelMap = [
            'admin.product.add'                 => 'Thêm sản phẩm mới',
            'admin.product.edit'                => 'Cập nhật thông tin sản phẩm',
            'admin.product.editSeo'             => 'Cập nhật SEO sản phẩm',
            'admin.product.editEn'              => 'Cập nhật nội dung Tiếng Anh sản phẩm',
            'admin.product.translateEn'         => 'Dịch AI Tiếng Anh sản phẩm',
            'admin.product.delete'              => 'Xoá sản phẩm',
            'admin.product.duplicate'           => 'Copy / nhân bản sản phẩm',
            'admin.product.active'              => 'Bật/tắt hiển thị sản phẩm',
            'admin.product.sale'                => 'Bật/tắt Flash Sale sản phẩm',
            'admin.product.status'              => 'Đổi trạng thái hàng sản phẩm',
            'admin.product.getPrice'            => 'Sửa nhanh giá / mã cấu hình',
            'admin.product.reorder'             => 'Kéo thả sắp xếp vị trí sản phẩm',
            'admin.product.smartPlace'          => 'Xếp vị trí mặc định sản phẩm',
            'admin.product.placeTop'            => 'Đưa sản phẩm lên vị trí #1',
            'admin.product.normalizePositions'  => 'Chuẩn hóa vị trí theo tồn kho cao',
            'admin.ajax.activeProduct'          => 'Thao tác hàng loạt sản phẩm',
            'admin.config.add'                  => 'Thêm cấu hình sản phẩm',
            'admin.config.edit'                 => 'Cập nhật cấu hình sản phẩm',
            'admin.config.delete'               => 'Xoá cấu hình sản phẩm',
            'admin.blog.add'                    => 'Thêm bài viết tin tức',
            'admin.blog.edit'                   => 'Cập nhật bài viết tin tức (VI/EN)',
            'admin.blog.translate_ai'           => 'Dịch AI bài viết tin tức sang EN',
            'admin.blog.delete'                 => 'Xoá bài viết tin tức',
            'admin.blog.active'                 => 'Bật/tắt bài viết tin tức',
            'admin.policy.store'                => 'Thêm bài viết Chính sách / FAQ',
            'admin.policy.update'               => 'Cập nhật bài viết Chính sách / FAQ',
            'admin.policy.destroy'              => 'Xoá bài viết Chính sách / FAQ',
            'admin.policy.translate_ai'         => 'Dịch AI Chính sách / FAQ sang EN',
            'admin.banner.updateBanner'         => 'Cập nhật Banner / Slide (VI & EN)',
            'admin.banner.deleteEn'             => 'Xoá ảnh Banner Tiếng Anh',
            'admin.user.add'                    => 'Tạo tài khoản quản trị mới',
            'admin.user.edit'                   => 'Cập nhật tài khoản & phân quyền',
            'admin.user.delete'                 => 'Xoá tài khoản quản trị',
            'admin.order.set_status'            => 'Cập nhật trạng thái đơn hàng',
            'admin.order.delete'                => 'Xoá đơn hàng',
            'admin.order.destroy'               => 'Xoá đơn hàng',
            'admin.review.accept'               => 'Duyệt đánh giá khách hàng',
            'admin.review.active'               => 'Bật/tắt hiển thị đánh giá',
            'admin.review.delete'               => 'Xoá đánh giá',
            'admin.tool.price_sheet.execute'    => 'Cập nhật giá hàng loạt từ Google Sheet',
            'admin.tool.parameter.execute'      => 'Gắn bộ lọc Parameter hàng loạt',
            'admin.activity_log.prune'          => 'Dọn dẹp log thao tác cũ hơn 14 ngày',
            'admin.site_audit.scan_images'      => 'Quét dung lượng ảnh toàn website',
            'admin.site_audit.save_speed'       => 'Lưu kết quả đo tốc độ & SEO on-page',
            'admin.site_audit.run_now'          => 'Chạy kiểm tra SEO tổng & lưu lịch sử',
            'admin.site_audit.merchant_run'     => 'Kiểm tra lại file XML Google Merchant',
            'admin.site_audit.tool_apply'       => 'Áp dụng công cụ khắc phục SEO',
            'admin.site_audit.save_robots'      => 'Cập nhật robots.txt',
            'admin.site_audit.save_settings'    => 'Đổi cài đặt chuyển hướng SEO',
            'admin.site_audit.optimize_images'  => 'Chạy nén ảnh từ Admin',
        ];

        $desc = $labelMap[$routeName] ?? ($routeName !== '' ? ('Thao tác: ' . $routeName) : ($request->method() . ' ' . $request->path()));
        if ($targetId !== null && $targetId !== '') {
            $desc .= ' (#' . $targetId . ')';
        }
        if ($status === 'failed') {
            $desc .= ' — Thất bại / dữ liệu lỗi';
        } elseif ($status === 'denied') {
            $desc .= ' — Bị chặn do không đủ quyền';
        }

        return [
            'module'      => $module,
            'action'      => $actionKey,
            'target_type' => $module,
            'target_id'   => $targetId,
            'description' => $desc,
        ];
    }
}
