<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Model\AdminActivityLog;
use App\Services\AdminAuditService;
use App\User;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        // Đảm bảo luôn tự dọn log > 14 ngày định kỳ
        AdminAuditService::maybeAutoPrune(AdminAuditService::DEFAULT_RETENTION_DAYS);

        $cutoff = now()->subDays(AdminAuditService::DEFAULT_RETENTION_DAYS);

        $baseQuery = AdminActivityLog::where('created_at', '>=', $cutoff);

        // Thống kê nhanh 14 ngày gần nhất
        $statsRow = (clone $baseQuery)->selectRaw("
            COUNT(*) as total,
            SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_cnt,
            SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_cnt,
            SUM(CASE WHEN status = 'denied' THEN 1 ELSE 0 END) as denied_cnt,
            SUM(CASE WHEN action = 'login_failed' THEN 1 ELSE 0 END) as login_failed_cnt,
            SUM(CASE WHEN action = 'login_success' THEN 1 ELSE 0 END) as login_success_cnt
        ")->first();

        $query = clone $baseQuery;

        if ($request->filled('user_id')) {
            if ($request->user_id === 'guest') {
                $query->whereNull('user_id');
            } else {
                $query->where('user_id', (int) $request->user_id);
            }
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('module')) {
            $query->where('module', $request->module);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }
        if ($request->filled('keyword')) {
            $kw = trim($request->keyword);
            $query->where(function ($q) use ($kw) {
                $q->where('description', 'like', '%' . $kw . '%')
                  ->orWhere('user_name', 'like', '%' . $kw . '%')
                  ->orWhere('user_email', 'like', '%' . $kw . '%')
                  ->orWhere('action', 'like', '%' . $kw . '%')
                  ->orWhere('route_name', 'like', '%' . $kw . '%')
                  ->orWhere('ip_address', 'like', '%' . $kw . '%')
                  ->orWhere('payload', 'like', '%' . $kw . '%');
            });
        }

        $logs = $query->orderBy('id', 'desc')->paginate(40);
        $users = User::orderBy('role', 'asc')->orderBy('name', 'asc')->get();
        $modules = AdminActivityLog::select('module')->distinct()->orderBy('module')->pluck('module');
        $olderCount = AdminActivityLog::where('created_at', '<', $cutoff)->count();

        $stats = [
            'total'         => (int) ($statsRow->total ?? 0),
            'success'       => (int) ($statsRow->success_cnt ?? 0),
            'failed'        => (int) ($statsRow->failed_cnt ?? 0),
            'denied'        => (int) ($statsRow->denied_cnt ?? 0),
            'login_failed'  => (int) ($statsRow->login_failed_cnt ?? 0),
            'login_success' => (int) ($statsRow->login_success_cnt ?? 0),
        ];

        return view('admin.activity_log.index', compact('logs', 'users', 'modules', 'stats', 'olderCount'));
    }

    public function prune(Request $request)
    {
        $days = (int) $request->input('days', AdminAuditService::DEFAULT_RETENTION_DAYS);
        if ($days < 1 || $days > 90) {
            $days = AdminAuditService::DEFAULT_RETENTION_DAYS;
        }
        $deleted = AdminAuditService::pruneOldLogs($days);

        return redirect()->route('admin.activity_log.index')
            ->with('success', "Đã dọn sạch {$deleted} dòng nhật ký cũ hơn {$days} ngày.");
    }
}
