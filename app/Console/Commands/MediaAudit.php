<?php

namespace App\Console\Commands;

use App\Services\ImageUploadService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MediaAudit extends Command
{
    protected $signature = 'media:audit
                            {--max-kb=200 : Ngưỡng dung lượng tối đa (KB) để đánh dấu ảnh cần nén}';

    protected $description = 'Kiểm tra tình trạng thư mục public/upload (số file dồn phẳng, ảnh > 200KB, slide chưa WebP, PNG nặng) trước khi chạy Cron Job';

    public function handle(ImageUploadService $imageService)
    {
        $maxKb = max(15, (int) $this->option('max-kb'));
        $maxBytes = $maxKb * 1024;
        $uploadRoot = $imageService->uploadRoot();

        $this->info('=== 1. KIỂM TRA MÔI TRƯỜNG XỬ LÝ ẢNH PHP ===');
        $hasGd = extension_loaded('gd');
        $hasWebp = function_exists('imagewebp');
        $this->line('PHP GD extension   : ' . ($hasGd ? 'OK (Đã bật)' : 'CHƯA BẬT (Cần bật extension=gd để nén/chuyển WebP)'));
        $this->line('GD WebP support    : ' . ($hasWebp ? 'OK (Hỗ trợ WebP)' : 'CHƯA HỖ TRỢ'));
        $this->line('Upload root        : ' . $uploadRoot);

        $this->info("\n=== 2. THỐNG KÊ THƯ MỤC TRONG public/upload/ ===");
        $rows = [];
        if (is_dir($uploadRoot)) {
            $dirs = glob($uploadRoot . '/*', GLOB_ONLYDIR) ?: [];
            sort($dirs);
            foreach ($dirs as $dir) {
                $folder = basename($dir);
                $flatFiles = 0;
                $shardedFiles = 0;
                $overMaxKb = 0;
                $heavyPng = 0;
                $totalBytes = 0;

                $it = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)
                );
                foreach ($it as $f) {
                    if (!$f->isFile()) {
                        continue;
                    }
                    $ext = strtolower($f->getExtension());
                    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', ''], true)) {
                        continue;
                    }
                    $relFromFolder = str_replace('\\', '/', substr($f->getPathname(), strlen($dir) + 1));
                    if (strpos($relFromFolder, '/') === false) {
                        $flatFiles++;
                    } else {
                        $shardedFiles++;
                    }
                    $sz = $f->getSize();
                    $totalBytes += $sz;
                    if ($sz > $maxBytes) {
                        $overMaxKb++;
                    }
                    if ($ext === 'png' && $sz > 60 * 1024) {
                        $heavyPng++;
                    }
                }

                $rows[] = [
                    $folder,
                    number_format($flatFiles),
                    number_format($shardedFiles),
                    number_format($overMaxKb),
                    number_format($heavyPng),
                    round($totalBytes / 1048576, 2) . ' MB',
                ];
            }
        }

        $this->table(
            ['Thư mục', 'Ảnh chưa tách (phẳng)', 'Ảnh đã tách (1..N)', "Ảnh > {$maxKb}KB", 'PNG > 60KB', 'Tổng dung lượng'],
            $rows
        );

        $this->info("\n=== 3. THỐNG KÊ BẢN GHI DB CẦN XỬ LÝ ===");
        $dbTargets = [
            ['color_pictures', 'url', 'Slide sản phẩm (-> WebP + <200KB)'],
            ['products', 'picture', 'Avatar sản phẩm (-> JPG + <200KB)'],
            ['category_pictures', 'url', 'Banner/Slide danh mục (-> JPG + <200KB)'],
            ['categories', 'image', 'Banner danh mục (-> JPG + <200KB)'],
            ['categories', 'image_cate', 'Ảnh danh mục (-> JPG + <200KB)'],
            ['categories', 'image_logo', 'Logo thương hiệu (Giữ PNG + <200KB)'],
            ['blogs', 'picture', 'Ảnh bài viết (-> JPG + <200KB)'],
            ['category_blogs', 'banner', 'Banner tin tức (-> JPG + <200KB)'],
            ['reviews', 'picture', 'Ảnh đánh giá (-> JPG + <200KB)'],
            ['branch_markets', 'image', 'Ảnh showroom (-> JPG + <200KB)'],
            ['settings', 'value', 'Banner/Slide cấu hình (-> JPG + <200KB)'],
        ];

        $dbRows = [];
        foreach ($dbTargets as $t) {
            list($table, $col, $desc) = $t;
            if (!Schema::hasTable($table) || !Schema::hasColumn($table, $col)) {
                continue;
            }
            $query = DB::table($table)->whereNotNull($col)->where($col, '!=', '');
            if ($table === 'settings') {
                $query->where(function ($q) use ($col) {
                    $q->where($col, 'like', '/upload/%')->orWhere($col, 'like', 'upload/%');
                });
            }
            $total = (clone $query)->count();
            $unsharded = 0;
            $nonWebpSlides = 0;

            (clone $query)->select($col)->orderBy('id')->chunk(2000, function ($chunk) use ($col, $table, $imageService, &$unsharded, &$nonWebpSlides) {
                foreach ($chunk as $r) {
                    $val = (string) $r->{$col};
                    if ($imageService->isProtectedPlaceholder($val) || preg_match('#^https?://#i', $val)) {
                        continue;
                    }
                    $rel = $imageService->normalizeRelativePath($val);
                    if ($rel === '') {
                        continue;
                    }
                    if (!$imageService->isShardedPath($rel) && substr_count($rel, '/') === 1) {
                        $unsharded++;
                    }
                    if ($table === 'color_pictures' && strtolower(pathinfo($rel, PATHINFO_EXTENSION)) !== 'webp') {
                        $nonWebpSlides++;
                    }
                }
            });

            $extra = $table === 'color_pictures' ? ('Chưa WebP: ' . number_format($nonWebpSlides)) : '—';
            $dbRows[] = ["{$table}.{$col}", $desc, number_format($total), number_format($unsharded), $extra];
        }

        $this->table(['Bảng.Cột', 'Loại ảnh', 'Tổng dòng', 'Chưa tách thư mục', 'Ghi chú'], $dbRows);
        $this->info("\nGợi ý chạy thử an toàn (Dry-Run) trên staging/production:");
        $this->line('  php artisan media:shard-folders --per-folder=500 --limit=500 --dry-run');
        $this->line('  php artisan media:optimize-images --scope=all --max-kb=200 --limit=100 --dry-run');

        return 0;
    }
}
