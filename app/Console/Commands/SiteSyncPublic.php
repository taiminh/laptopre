<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class SiteSyncPublic extends Command
{
    protected $signature = 'site:sync-public';
    protected $description = 'Đồng bộ an toàn tài nguyên tĩnh (CSS/JS/robots.txt/favicon), tạo thư mục storage & nén CSS sau khi deploy gói không kèm public/';

    public function handle()
    {
        // 1. Đảm bảo cây thư mục storage & bootstrap/cache tồn tại khi deploy không kèm storage/
        $dirs = [
            storage_path('app/public'),
            storage_path('app/seo-fix-backups'),
            storage_path('framework/cache/data'),
            storage_path('framework/sessions'),
            storage_path('framework/testing'),
            storage_path('framework/views'),
            storage_path('logs'),
            base_path('bootstrap/cache'),
        ];
        foreach ($dirs as $d) {
            if (!is_dir($d)) {
                @mkdir($d, 0775, true);
            }
        }
        $this->info('✓ Đã kiểm tra cây thư mục storage/ và bootstrap/cache/.');

        // 2. Nếu trên hosting còn thư mục cũ public/templates/laptop/, tự copy sang assets mới (không động vào upload/)
        $legacyMappings = [
            public_path('templates/laptop/anh') => public_path('templates/laptopre/assets/images'),
            public_path('templates/laptop/css') => public_path('templates/laptopre/assets/css/legacy'),
            public_path('templates/laptop/js')  => public_path('templates/laptopre/assets/js'),
        ];
        $legacyCopied = 0;
        foreach ($legacyMappings as $srcDir => $dstDir) {
            if (!is_dir($srcDir)) continue;
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($srcDir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if (!$f->isFile()) continue;
                $ext = strtolower($f->getExtension());
                if ($ext === 'zip') continue;
                $rel = substr($f->getPathname(), strlen($srcDir));
                $target = $dstDir . $rel;
                if (!is_file($target)) {
                    if (!is_dir(dirname($target))) @mkdir(dirname($target), 0775, true);
                    if (@copy($f->getPathname(), $target)) $legacyCopied++;
                }
            }
        }
        if ($legacyCopied > 0) {
            $this->info("✓ Đã đồng bộ {$legacyCopied} file tài nguyên từ public/templates/laptop/ sang assets mới.");
        }

        // 3. Đồng bộ bản vá tài nguyên tĩnh từ resources/deploy_public/ sang public/ (có sao lưu bản cũ)
        $patchRoot = resource_path('deploy_public');
        $backupRoot = storage_path('app/public-sync-backups/' . date('Ymd_His'));
        $synced = 0;
        if (is_dir($patchRoot)) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($patchRoot, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if (!$f->isFile()) continue;
                $rel = ltrim(str_replace('\\', '/', substr($f->getPathname(), strlen($patchRoot))), '/');
                $dst = public_path($rel);
                if (is_file($dst) && md5_file($dst) === md5_file($f->getPathname())) {
                    continue;
                }
                if (is_file($dst)) {
                    $bk = $backupRoot . '/' . $rel;
                    if (!is_dir(dirname($bk))) @mkdir(dirname($bk), 0775, true);
                    @copy($dst, $bk);
                }
                if (!is_dir(dirname($dst))) @mkdir(dirname($dst), 0775, true);
                if (@copy($f->getPathname(), $dst)) {
                    $synced++;
                }
            }
        }
        $this->info("✓ Đã cập nhật {$synced} file tĩnh vào public/ (robots.txt, favicon.ico, CSS/JS).");

        // 4. Gỡ trang mặc định OnePanel public/index.htm nếu tồn tại
        $onePanel = public_path('index.htm');
        if (is_file($onePanel) && stripos((string) @file_get_contents($onePanel), 'OnePanel') !== false) {
            if (!is_dir($backupRoot)) @mkdir($backupRoot, 0775, true);
            @copy($onePanel, $backupRoot . '/index.htm');
            @unlink($onePanel);
            $this->info('✓ Đã dọn file mặc định public/index.htm của hosting (đã sao lưu).');
        }

        // 5. Tạo sẵn toàn bộ bản CSS nén (min_asset)
        $cssDir = public_path('templates/laptopre/assets/css');
        $minCount = 0;
        if (is_dir($cssDir) && function_exists('min_asset')) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($cssDir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if (!$f->isFile() || strtolower($f->getExtension()) !== 'css') continue;
                if (strpos($f->getFilename(), '.min.') !== false) continue;
                $rel = 'css' . str_replace('\\', '/', substr($f->getPathname(), strlen($cssDir)));
                min_asset($rel);
                $minCount++;
            }
        }
        $this->info("✓ Đã nén sẵn {$minCount} file CSS tại public/templates/laptopre/assets/min/css/.");

        return 0;
    }
}
