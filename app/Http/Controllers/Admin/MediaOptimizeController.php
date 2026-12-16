<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ImageUploadService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MediaOptimizeController extends Controller
{
    public function index(Request $request, ImageUploadService $img)
    {
        $maxKb = max(150, (int) (config('services.media.max_kb') ?: 250));
        $tableReady = Schema::hasTable('media_optimize_logs') && Schema::hasTable('media_optimize_runs');

        $diag = [
            'cron_enabled'  => (bool) config('services.media.cron_enabled'),
            'max_kb'        => $maxKb,
            'max_files'     => (int) (config('services.media.max_files') ?: 500),
            'gd_jpg'        => $img->canProcessImages('jpg'),
            'gd_webp'       => $img->canProcessImages('webp'),
            'config_cached' => app()->configurationIsCached(),
            'heartbeat'     => $this->readCronHeartbeat(),
            'media_log'     => $this->tailLogFile(storage_path('logs/media-cron.log'), 80),
            'table_ready'   => $tableReady,
        ];

        $stats = [
            'total_optimized' => 0,
            'saved_bytes'     => 0,
            'failed_7d'       => 0,
            'missing_7d'      => 0,
            'stable_total'    => 0,
            'dry_pending'     => 0,
            'backlog'         => null,
            'largest_kb'      => null,
            'last_run'        => null,
            'last_cron_run'   => null,
            'last_cron_age'   => null,
        ];
        $runs   = collect();
        $logs   = collect();
        $tables = [];

        $status = (string) $request->query('status', '');
        if (!in_array($status, ['optimized', 'failed', 'missing', 'stable', 'dry'], true)) {
            $status = '';
        }
        $table = trim((string) $request->query('table', ''));
        $q     = trim((string) $request->query('q', ''));

        if ($tableReady) {
            $stats['total_optimized'] = DB::table('media_optimize_logs')->where('status', 'optimized')->count();
            $stats['saved_bytes']     = (int) DB::table('media_optimize_logs')
                ->where('status', 'optimized')
                ->sum(DB::raw('CASE WHEN old_size > new_size THEN old_size - new_size ELSE 0 END'));
            $stats['stable_total']    = DB::table('media_optimize_logs')->where('status', 'stable')->count();

            $issueRows = DB::table('media_optimize_logs')
                ->select('old_path_hash', 'status')
                ->where('created_at', '>=', now()->subDays(7))
                ->whereIn('status', ['failed', 'missing', 'optimized'])
                ->orderBy('id', 'asc')
                ->get();
            $latestByHash = [];
            foreach ($issueRows as $ir) {
                $latestByHash[$ir->old_path_hash] = $ir->status;
            }
            $countsByIssue = array_count_values($latestByHash);
            $stats['failed_7d']  = (int) ($countsByIssue['failed'] ?? 0);
            $stats['missing_7d'] = (int) ($countsByIssue['missing'] ?? 0);

            $stats['dry_pending']   = DB::table('media_optimize_logs')->where('status', 'dry')->count();
            $stats['last_run']      = DB::table('media_optimize_runs')->orderBy('id', 'desc')->first();
            $stats['backlog']       = isset($stats['last_run']->candidates) ? (int) $stats['last_run']->candidates : null;
            $stats['largest_kb']    = isset($stats['last_run']->largest_bytes) ? round(((int) $stats['last_run']->largest_bytes) / 1024, 1) : null;
            $stats['last_cron_run'] = DB::table('media_optimize_runs')->where('source', 'cron')->orderBy('id', 'desc')->first();
            if ($stats['last_cron_run'] && !empty($stats['last_cron_run']->created_at)) {
                try {
                    $stats['last_cron_age'] = (int) Carbon::parse($stats['last_cron_run']->created_at)->diffInMinutes(now());
                } catch (\Throwable $e) {
                    $stats['last_cron_age'] = null;
                }
            }

            $runs = DB::table('media_optimize_runs')->orderBy('id', 'desc')->limit(20)->get();

            $tables = DB::table('media_optimize_logs')
                ->whereNotNull('table_name')
                ->distinct()
                ->orderBy('table_name')
                ->pluck('table_name')
                ->all();

            if (!in_array($table, $tables, true)) {
                $table = '';
            }

            $query = DB::table('media_optimize_logs');
            if ($status !== '') {
                $query->where('status', $status);
            }
            if ($table !== '') {
                $query->where('table_name', $table);
            }
            if ($q !== '') {
                $query->where(function ($sub) use ($q) {
                    $sub->where('old_path', 'like', '%' . $q . '%')
                        ->orWhere('new_path', 'like', '%' . $q . '%');
                });
            }

            if ($status === 'dry') {
                $query->orderBy('old_size', 'desc')->orderBy('id', 'desc');
            } else {
                $query->orderBy('id', 'desc');
            }
            $logs = $query->paginate(50)->appends($request->query());
        }

        $filters = compact('status', 'table', 'q');

        return view('admin.media_optimize.index', compact(
            'diag',
            'stats',
            'runs',
            'logs',
            'tables',
            'filters',
            'tableReady'
        ));
    }

    public function run(Request $request)
    {
        @set_time_limit(600);
        $allowedScopes = ['all', 'slides', 'avatars', 'banners', 'others', 'templates'];
        $scope  = in_array($request->input('scope'), $allowedScopes, true) ? $request->input('scope') : 'avatars';
        $dryRun = $request->boolean('dry_run');
        $maxLim = $dryRun ? 300 : 50;
        $limit  = min($maxLim, max(1, (int) $request->input('limit', 20)));
        $maxKb  = max(150, (int) (config('services.media.max_kb') ?: 250));

        $params = [
            '--scope'         => $scope,
            '--limit'         => $limit,
            '--max-kb'        => $maxKb,
            '--skip-under-kb' => 100,
            '--source'        => 'admin',
        ];
        if ($dryRun) {
            $params['--dry-run'] = true;
        }

        try {
            $exitCode = Artisan::call('media:optimize-images', $params);
            $output   = mb_substr(trim(Artisan::output()), -1500);
            if (!$dryRun) {
                app(\App\Services\SiteAuditService::class)->pruneResolvedMissingImages();
                \App\Services\AdminBadgeService::clearCache();
            }
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Lỗi chạy nén ảnh: ' . $e->getMessage());
        }

        return redirect()->back()->with(
            $exitCode === 0 ? 'success' : 'error',
            $output !== '' ? $output : 'Đã chạy xong tác vụ nén ảnh!'
        );
    }

    public function retryFailed()
    {
        @set_time_limit(600);
        $maxKb = max(150, (int) (config('services.media.max_kb') ?: 250));

        try {
            $exitCode = Artisan::call('media:optimize-images', [
                '--scope'         => 'all',
                '--limit'         => 50,
                '--max-kb'        => $maxKb,
                '--skip-under-kb' => 100,
                '--retry-failed'  => true,
                '--source'        => 'admin',
            ]);
            $output = mb_substr(trim(Artisan::output()), -1500);
            app(\App\Services\SiteAuditService::class)->pruneResolvedMissingImages();
            \App\Services\AdminBadgeService::clearCache();
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Lỗi chạy lại ảnh lỗi: ' . $e->getMessage());
        }

        return redirect()->back()->with(
            $exitCode === 0 ? 'success' : 'error',
            $output !== '' ? $output : 'Đã chạy lại các ảnh lỗi!'
        );
    }

    public function clearLog()
    {
        $path = storage_path('logs/media-cron.log');
        if (is_file($path)) {
            @file_put_contents($path, '', LOCK_EX);
        }
        return redirect()->back()->with('success', 'Đã xóa trắng nội dung file log media-cron.log.');
    }

    public function recoverBroken()
    {
        @set_time_limit(600);
        try {
            $exitCode = Artisan::call('media:recover-broken-images', [
                '--fix'         => true,
                '--clear-cache' => true,
            ]);
            $output = mb_substr(trim(Artisan::output()), -2000);
            app(\App\Services\SiteAuditService::class)->pruneResolvedMissingImages();
            \App\Services\AdminBadgeService::clearCache();
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Lỗi khôi phục ảnh: ' . $e->getMessage());
        }

        return redirect()->back()->with(
            $exitCode === 0 ? 'success' : 'error',
            $output !== '' ? $output : 'Đã hoàn tất khôi phục đường dẫn ảnh lỗi và xóa cache!'
        );
    }

    private function readCronHeartbeat()
    {
        $path = storage_path('logs/cron-heartbeat.json');
        if (!is_file($path)) {
            return null;
        }
        $raw  = @file_get_contents($path);
        $data = $raw ? json_decode($raw, true) : null;
        if (!is_array($data) || empty($data['last_tick_at'])) {
            return null;
        }
        try {
            $ts         = Carbon::parse($data['last_tick_at']);
            $ageMinutes = (int) $ts->diffInMinutes(now());
        } catch (\Throwable $e) {
            $ageMinutes = 9999;
        }
        $data['age_minutes'] = $ageMinutes;
        $data['is_alive']    = $ageMinutes <= 5;
        return $data;
    }

    private function tailLogFile($path, $maxLines = 80)
    {
        if (!is_file($path)) {
            return [
                'exists'     => false,
                'size_kb'    => 0,
                'updated_at' => null,
                'content'    => '',
            ];
        }

        clearstatcache(true, $path);
        $size     = (int) @filesize($path);
        $mtime    = @filemtime($path);
        $maxBytes = 65536;
        $fp       = @fopen($path, 'rb');
        $raw      = '';
        if ($fp !== false) {
            if ($size > $maxBytes) {
                @fseek($fp, -$maxBytes, SEEK_END);
                @fgets($fp);
            }
            $raw = (string) @stream_get_contents($fp);
            @fclose($fp);
        }

        $lines = preg_split('/\r\n|\r|\n/', trim($raw));
        if (is_array($lines) && count($lines) > $maxLines) {
            $lines = array_slice($lines, -$maxLines);
        }

        return [
            'exists'     => true,
            'size_kb'    => round($size / 1024, 1),
            'updated_at' => $mtime ? date('Y-m-d H:i:s', $mtime) : null,
            'content'    => implode("\n", is_array($lines) ? $lines : []),
        ];
    }
}
