<?php

namespace App\Console\Commands;

use FilesystemIterator;
use Illuminate\Console\Command;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class StorageCleanup extends Command
{
    protected $signature = 'storage:cleanup
                            {--cache : Dọn các tệp file-cache đã hết hạn trong storage/framework/cache/data}
                            {--log-max-mb=20 : Cắt gọn storage/logs/laravel.log nếu vượt quá M MB}
                            {--log-keep-mb=5 : Giữ lại K MB cuối cùng khi cắt gọn laravel.log}
                            {--log-days=14 : Xóa tệp daily log (laravel-YYYY-MM-DD.log) cũ hơn N ngày}
                            {--dry-run : Chỉ thống kê số lượng và dung lượng sẽ dọn, không xóa/ghi thật}';

    protected $description = 'Dọn tệp file-cache hết hạn và cắt gọn / xoay vòng log quá dung lượng trong storage/';

    public function handle()
    {
        $cleanCache = (bool) $this->option('cache');
        $logMaxMb   = max(1, (int) $this->option('log-max-mb'));
        $logKeepMb  = max(1, min($logMaxMb, (int) $this->option('log-keep-mb')));
        $logDays    = max(1, (int) $this->option('log-days'));
        $dryRun     = (bool) $this->option('dry-run');

        $modeLabel = $dryRun ? '[DRY-RUN - KHÔNG XÓA]' : '[THỰC THI]';
        $this->info("=== STORAGE CLEANUP {$modeLabel} ===");

        $this->cleanupLogs($logMaxMb, $logKeepMb, $logDays, $dryRun);

        if ($cleanCache) {
            $this->cleanupExpiredFileCache($dryRun);
        }

        $this->info('Hoàn tất dọn dẹp storage!');
        return 0;
    }

    /**
     * Xóa tệp daily log cũ hơn N ngày và cắt gọn laravel.log nếu vượt ngưỡng dung lượng.
     *
     * @param  int  $logMaxMb
     * @param  int  $logKeepMb
     * @param  int  $logDays
     * @param  bool  $dryRun
     * @return void
     */
    private function cleanupLogs($logMaxMb, $logKeepMb, $logDays, $dryRun)
    {
        $logDir = storage_path('logs');
        if (!is_dir($logDir)) {
            return;
        }

        $cutoffTs     = time() - ($logDays * 86400);
        $dailyDeleted = 0;
        $dailyBytes   = 0;

        $handle = @opendir($logDir);
        if ($handle !== false) {
            while (($entry = readdir($handle)) !== false) {
                if (!preg_match('/^laravel-\d{4}-\d{2}-\d{2}\.log$/', $entry)) {
                    continue;
                }
                $full = $logDir . DIRECTORY_SEPARATOR . $entry;
                if (!is_file($full)) {
                    continue;
                }
                $mtime = @filemtime($full);
                if ($mtime !== false && $mtime < $cutoffTs) {
                    $sz = (int) @filesize($full);
                    if ($dryRun || @unlink($full)) {
                        $dailyDeleted++;
                        $dailyBytes += $sz;
                    }
                }
            }
            closedir($handle);
        }

        $dailyMb = round($dailyBytes / 1048576, 2);
        $verb    = $dryRun ? 'sẽ xóa' : 'đã xóa';
        $this->line("  [LOGS] Daily logs cũ > {$logDays} ngày: {$verb} " . number_format($dailyDeleted) . " tệp ({$dailyMb} MB).");

        $cronLogs = [
            'laravel.log',
            'i18n-cron.log',
            'cron-scheduler.log',
            'session-prune.log',
            'storage-cleanup.log',
            'site-audit-pages.log',
            'media-cron.log',
            'zalo-cron.log',
            'maintenance-cron.log',
        ];
        $maxBytes  = $logMaxMb * 1048576;
        $keepBytes = $logKeepMb * 1048576;

        foreach ($cronLogs as $logFileName) {
            $singleLog = $logDir . DIRECTORY_SEPARATOR . $logFileName;
            if (!is_file($singleLog)) {
                continue;
            }
            clearstatcache(true, $singleLog);
            $sizeBytes = (int) @filesize($singleLog);
            $sizeMb    = round($sizeBytes / 1048576, 2);

            if ($sizeBytes > $maxBytes) {
                if ($dryRun) {
                    $this->line("  [LOGS] {$logFileName} hiện {$sizeMb} MB (> {$logMaxMb} MB): sẽ cắt giữ {$logKeepMb} MB cuối.");
                } else {
                    $trimmed = $this->trimTailFile($singleLog, $keepBytes);
                    if ($trimmed) {
                        clearstatcache(true, $singleLog);
                        $afterMb = round(((int) @filesize($singleLog)) / 1048576, 2);
                        $this->line("  [LOGS] Đã cắt gọn {$logFileName} từ {$sizeMb} MB xuống {$afterMb} MB.");
                    } else {
                        $this->warn("  [LOGS] Không thể cắt gọn {$logFileName} (file đang bận hoặc thiếu quyền ghi).");
                    }
                }
            } elseif ($logFileName === 'laravel.log') {
                $this->line("  [LOGS] laravel.log hiện {$sizeMb} MB (trong ngưỡng <= {$logMaxMb} MB).");
            }
        }
    }

    /**
     * Giữ lại $keepBytes cuối cùng của file log lớn mà không nạp toàn bộ file vào RAM.
     *
     * @param  string  $path
     * @param  int  $keepBytes
     * @return bool
     */
    private function trimTailFile($path, $keepBytes)
    {
        $in = @fopen($path, 'rb');
        if ($in === false) {
            return false;
        }

        if (@fseek($in, -$keepBytes, SEEK_END) !== 0) {
            @rewind($in);
        } else {
            // Bỏ dòng đầu tiên bị cắt dở ở giữa
            @fgets($in);
        }

        $tmpPath = $path . '.trim.tmp';
        $out     = @fopen($tmpPath, 'wb');
        if ($out === false) {
            @fclose($in);
            return false;
        }

        @stream_copy_to_stream($in, $out);
        @fclose($in);
        @fclose($out);

        if (@rename($tmpPath, $path)) {
            return true;
        }

        // Dự phòng trên Windows nếu file log đang được tiến trình khác giữ handle mở
        $copyOk = @copy($tmpPath, $path);
        @unlink($tmpPath);
        return $copyOk;
    }

    /**
     * Quét storage/framework/cache/data để xóa chỉ các tệp cache đã hết hạn (không đụng cache còn hạn).
     *
     * @param  bool  $dryRun
     * @return void
     */
    private function cleanupExpiredFileCache($dryRun)
    {
        $cacheDir = config('cache.stores.file.path', storage_path('framework/cache/data'));
        if (!is_dir($cacheDir)) {
            return;
        }

        $now     = time();
        $scanned = 0;
        $deleted = 0;
        $bytes   = 0;
        $dirsRemoved = 0;

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($cacheDir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $item) {
            $path = $item->getPathname();

            if ($item->isDir()) {
                if (!$dryRun && $this->isDirEmpty($path)) {
                    if (@rmdir($path)) {
                        $dirsRemoved++;
                    }
                }
                continue;
            }

            if (!$item->isFile() || $item->getFilename() === '.gitignore') {
                continue;
            }

            $scanned++;
            $fp = @fopen($path, 'rb');
            if ($fp === false) {
                continue;
            }
            $header = @fread($fp, 10);
            @fclose($fp);

            // FileStore của Laravel luôn ghi 10 chữ số UNIX timestamp ở đầu file (forever = 9999999999)
            if ($header !== false && strlen($header) === 10 && ctype_digit($header)) {
                $expireAt = (int) $header;
                if ($now >= $expireAt) {
                    $sz = (int) $item->getSize();
                    if ($dryRun || @unlink($path)) {
                        $deleted++;
                        $bytes += $sz;
                    }
                }
            }
        }

        $mb   = round($bytes / 1048576, 2);
        $verb = $dryRun ? 'sẽ xóa' : 'đã xóa';
        $this->line(
            "  [CACHE] File-cache hết hạn: {$verb} " . number_format($deleted)
            . " / " . number_format($scanned) . " tệp ({$mb} MB"
            . (!$dryRun ? ", dọn {$dirsRemoved} thư mục rỗng" : '') . ")."
        );
    }

    /**
     * @param  string  $dir
     * @return bool
     */
    private function isDirEmpty($dir)
    {
        $handle = @opendir($dir);
        if ($handle === false) {
            return false;
        }
        while (($entry = readdir($handle)) !== false) {
            if ($entry !== '.' && $entry !== '..') {
                closedir($handle);
                return false;
            }
        }
        closedir($handle);
        return true;
    }
}
