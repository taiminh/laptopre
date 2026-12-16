<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PruneSessions extends Command
{
    protected $signature = 'session:prune
                            {--days= : Xóa session DB đã đăng nhập không hoạt động quá N ngày (mặc định SESSION_RETENTION_DAYS=3)}
                            {--guest-hours= : Xóa riêng session DB khách vãng lai (user_id IS NULL) quá H giờ (mặc định SESSION_GUEST_RETENTION_HOURS=6)}
                            {--file-minutes= : Xóa tệp session trong storage/framework/sessions không hoạt động quá M phút (mặc định SESSION_FILE_MAX_AGE_MINUTES=180)}
                            {--batch=2000 : Số bản ghi DB xóa mỗi lô để không gây khóa bảng trên production}
                            {--clean-files : Dọn thêm các tệp session cũ tồn đọng trong storage/framework/sessions/}
                            {--dry-run : Chỉ thống kê số lượng sẽ xóa, không xóa thật}';

    protected $description = 'Tự động dọn dẹp session quá hạn trong bảng sessions (và file cũ trong storage/framework/sessions) theo lô an toàn';

    public function handle()
    {
        $daysOpt = $this->option('days');
        $days = ($daysOpt !== null && $daysOpt !== '')
            ? max(1, (int) $daysOpt)
            : max(1, (int) config('session.retention_days', 3));

        $guestOpt = $this->option('guest-hours');
        $guestHours = ($guestOpt !== null && $guestOpt !== '')
            ? max(1, (int) $guestOpt)
            : max(1, (int) config('session.guest_retention_hours', 6));

        $fileOpt = $this->option('file-minutes');
        $fileMinutes = ($fileOpt !== null && $fileOpt !== '')
            ? max(60, (int) $fileOpt)
            : max(60, (int) config('session.file_max_age_minutes', 180));

        $batchSize  = max(100, (int) $this->option('batch'));
        $cleanFiles = (bool) $this->option('clean-files');
        $dryRun     = (bool) $this->option('dry-run');

        $now           = time();
        $authCutoffTs  = $now - ($days * 86400);
        $guestCutoffTs = max($authCutoffTs, $now - ($guestHours * 3600));
        $fileCutoffTs  = $now - ($fileMinutes * 60);

        $authCutoffDate  = date('Y-m-d H:i:s', $authCutoffTs);
        $guestCutoffDate = date('Y-m-d H:i:s', $guestCutoffTs);
        $fileCutoffDate  = date('Y-m-d H:i:s', $fileCutoffTs);
        $modeLabel       = $dryRun ? '[DRY-RUN - KHÔNG XÓA]' : '[THỰC THI]';

        $this->info("=== SESSION PRUNE {$modeLabel} | Auth >= {$days} ngày (< {$authCutoffDate}) | Guest >= {$guestHours} giờ (< {$guestCutoffDate}) ===");

        // 1. Dọn bảng database sessions theo từng lô nhỏ (không lock bảng InnoDB)
        $table = config('session.table', 'sessions');
        $connection = config('session.connection');
        $db = $connection ? DB::connection($connection) : DB::connection();

        $totalDbDeleted = 0;
        if (Schema::connection($connection)->hasTable($table)) {
            $hasUserId = Schema::connection($connection)->hasColumn($table, 'user_id');

            $expiredAllCount = (int) $db->table($table)
                ->where('last_activity', '<', $authCutoffTs)
                ->count();

            $expiredGuestCount = ($hasUserId && $guestCutoffTs > $authCutoffTs)
                ? (int) $db->table($table)
                    ->whereNull('user_id')
                    ->where('last_activity', '>=', $authCutoffTs)
                    ->where('last_activity', '<', $guestCutoffTs)
                    ->count()
                : 0;

            $totalTarget    = $expiredAllCount + $expiredGuestCount;
            $remainingTotal = (int) $db->table($table)->count() - $totalTarget;

            if ($dryRun) {
                $this->line(
                    "  [DB] Bảng `{$table}`: sẽ xóa " . number_format($totalTarget)
                    . " dòng (cũ > {$days}d: " . number_format($expiredAllCount)
                    . ", khách > {$guestHours}h: " . number_format($expiredGuestCount)
                    . "; còn lại ~" . number_format(max(0, $remainingTotal)) . " dòng)."
                );
            } else {
                $totalDbDeleted += $this->deleteBatch(
                    $db,
                    "DELETE FROM `{$table}` WHERE `last_activity` < ? ORDER BY `last_activity` ASC LIMIT {$batchSize}",
                    [$authCutoffTs],
                    $batchSize
                );

                if ($hasUserId && $guestCutoffTs > $authCutoffTs) {
                    $totalDbDeleted += $this->deleteBatch(
                        $db,
                        "DELETE FROM `{$table}` WHERE `user_id` IS NULL AND `last_activity` < ? ORDER BY `last_activity` ASC LIMIT {$batchSize}",
                        [$guestCutoffTs],
                        $batchSize
                    );
                }

                $this->line("  [DB] Đã xóa " . number_format($totalDbDeleted) . " session quá hạn khỏi bảng `{$table}`.");
            }
        } else {
            $this->warn("  [DB] Chưa có bảng `{$table}` (hãy chạy php artisan migrate).");
        }

        // 2. Dọn các file session quá hạn trong storage/framework/sessions
        $filesScanned = 0;
        $filesDeleted = 0;
        $filesBytes   = 0;
        if ($cleanFiles) {
            $sessionDir = config('session.files', storage_path('framework/sessions'));
            if (is_dir($sessionDir)) {
                $handle = @opendir($sessionDir);
                if ($handle !== false) {
                    while (($entry = readdir($handle)) !== false) {
                        if ($entry === '.' || $entry === '..' || $entry === '.gitignore') {
                            continue;
                        }
                        $full = $sessionDir . DIRECTORY_SEPARATOR . $entry;
                        if (!is_file($full)) {
                            continue;
                        }
                        $filesScanned++;
                        $mtime = @filemtime($full);
                        if ($mtime !== false && $mtime < $fileCutoffTs) {
                            $sz = (int) @filesize($full);
                            if ($dryRun || @unlink($full)) {
                                $filesDeleted++;
                                $filesBytes += $sz;
                            }
                        }
                    }
                    closedir($handle);
                }
                $mb = round($filesBytes / 1048576, 2);
                $verb = $dryRun ? 'sẽ xóa' : 'đã xóa';
                $this->line(
                    "  [FILES] Thư mục storage/framework/sessions (quá {$fileMinutes} phút, trước {$fileCutoffDate}): "
                    . "{$verb} " . number_format($filesDeleted) . " / " . number_format($filesScanned) . " tệp ({$mb} MB)."
                );
            }
        }

        $this->info('Hoàn tất dọn session!');
        return 0;
    }

    /**
     * Xóa theo lô nhỏ để tránh khóa bảng InnoDB trên production.
     *
     * @param  \Illuminate\Database\ConnectionInterface  $db
     * @param  string  $sql
     * @param  array  $bindings
     * @param  int  $batchSize
     * @return int
     */
    private function deleteBatch($db, $sql, array $bindings, $batchSize)
    {
        $total = 0;
        while (true) {
            $deleted = $db->affectingStatement($sql, $bindings);
            $total += $deleted;
            if ($deleted < $batchSize) {
                break;
            }
            // Nghỉ 50ms giữa các lô để tránh tăng đột biến I/O MySQL
            usleep(50000);
        }

        return $total;
    }
}
