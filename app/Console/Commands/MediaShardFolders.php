<?php

namespace App\Console\Commands;

use App\Services\ImageUploadService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MediaShardFolders extends Command
{
    protected $signature = 'media:shard-folders
                            {--table=all : all|color_pictures|products|categories|category_pictures|blogs|reviews|settings|others}
                            {--per-folder=500 : Số lượng tệp tối đa trong mỗi thư mục con (1, 2, ..., N)}
                            {--limit=300 : Số bản ghi tối đa xử lý trong 1 lượt chạy cron}
                            {--include-static : Cho phép tách cả thư mục category/setting/logo/icon vốn có thể được gọi tĩnh}
                            {--dry-run : Chạy mô phỏng không di chuyển tệp và không sửa DB}';

    protected $description = 'Tách các thư mục ảnh bị dồn nhiều tệp (vd: public/upload/picture/) thành các thư mục con đánh số 1, 2, ..., N và đồng bộ DB an toàn';

    /**
     * Danh sách toàn bộ các bảng/cột lưu đường dẫn ảnh dưới public/upload/
     * (dùng để đồng bộ nguyên tử nếu nhiều dòng cùng trỏ tới 1 tệp ảnh).
     */
    protected $allMediaColumns = [
        ['table' => 'color_pictures',    'col' => 'url',            'has_prefix' => false, 'group' => 'color_pictures'],
        ['table' => 'products',          'col' => 'picture',        'has_prefix' => false, 'group' => 'products'],
        ['table' => 'products',          'col' => 'resize_picture', 'has_prefix' => false, 'group' => 'products'],
        ['table' => 'category_pictures', 'col' => 'url',            'has_prefix' => false, 'group' => 'category_pictures'],
        ['table' => 'categories',        'col' => 'image',          'has_prefix' => false, 'group' => 'categories'],
        ['table' => 'categories',        'col' => 'image_cate',     'has_prefix' => false, 'group' => 'categories'],
        ['table' => 'categories',        'col' => 'image_logo',     'has_prefix' => false, 'group' => 'categories'],
        ['table' => 'blogs',             'col' => 'picture',        'has_prefix' => false, 'group' => 'blogs'],
        ['table' => 'category_blogs',    'col' => 'banner',         'has_prefix' => false, 'group' => 'others'],
        ['table' => 'reviews',           'col' => 'picture',        'has_prefix' => false, 'group' => 'reviews'],
        ['table' => 'branch_markets',    'col' => 'image',          'has_prefix' => false, 'group' => 'others'],
        ['table' => 'branch_markets',    'col' => 'icon',           'has_prefix' => false, 'group' => 'others'],
        ['table' => 'branches',          'col' => 'image',          'has_prefix' => false, 'group' => 'others'],
        ['table' => 'branches',          'col' => 'icon',           'has_prefix' => false, 'group' => 'others'],
        ['table' => 'campaigns',         'col' => 'banner_pc',      'has_prefix' => false, 'group' => 'others'],
        ['table' => 'campaigns',         'col' => 'banner_mobile',  'has_prefix' => false, 'group' => 'others'],
        ['table' => 'configs',           'col' => 'gift_image',     'has_prefix' => false, 'group' => 'others'],
        ['table' => 'warranty_brands',   'col' => 'logo_url',       'has_prefix' => false, 'group' => 'others'],
        ['table' => 'parameters',        'col' => 'icon',           'has_prefix' => false, 'group' => 'others'],
        ['table' => 'banners',           'col' => 'first_banner1',  'has_prefix' => false, 'group' => 'others'],
        ['table' => 'banners',           'col' => 'first_banner2',  'has_prefix' => false, 'group' => 'others'],
        ['table' => 'banners',           'col' => 'first_banner3',  'has_prefix' => false, 'group' => 'others'],
        ['table' => 'banners',           'col' => 'first_banner4',  'has_prefix' => false, 'group' => 'others'],
        ['table' => 'banners',           'col' => 'second_banner1', 'has_prefix' => false, 'group' => 'others'],
        ['table' => 'banners',           'col' => 'second_banner2', 'has_prefix' => false, 'group' => 'others'],
        ['table' => 'banners',           'col' => 'second_banner3', 'has_prefix' => false, 'group' => 'others'],
        ['table' => 'banners',           'col' => 'third_banner1',  'has_prefix' => false, 'group' => 'others'],
        ['table' => 'banners',           'col' => 'third_banner2',  'has_prefix' => false, 'group' => 'others'],
        ['table' => 'gifts',             'col' => 'icon',           'has_prefix' => false, 'group' => 'others'],
        ['table' => 'promotions',        'col' => 'icon',           'has_prefix' => false, 'group' => 'others'],
        ['table' => 'policies',          'col' => 'icon',           'has_prefix' => false, 'group' => 'others'],
        ['table' => 'settings',          'col' => 'value',          'has_prefix' => true,  'group' => 'settings'],
        ['table' => 'settings',          'col' => 'value_en',       'has_prefix' => true,  'group' => 'settings'],
    ];

    public function handle(ImageUploadService $imageService)
    {
        $tableFilter   = strtolower(trim((string) $this->option('table')));
        $perFolder     = max(10, (int) $this->option('per-folder'));
        $limit         = max(1, (int) $this->option('limit'));
        $includeStatic = (bool) $this->option('include-static');
        $dryRun        = (bool) $this->option('dry-run');

        $skipFolders = $includeStatic ? ['resize'] : ['category', 'setting', 'trangchu', 'logo', 'icon', 'resize'];

        $uploadRoot = $imageService->uploadRoot();
        $modeLabel  = $dryRun ? '[DRY-RUN - KHÔNG GHI]' : '[THỰC THI]';
        $this->info("=== MEDIA SHARD FOLDERS {$modeLabel} | per-folder={$perFolder} | limit={$limit} | table={$tableFilter} ===");

        $moved = 0;
        $missing = 0;
        $skipped = 0;
        $failed = 0;
        $processed = 0;

        // Bộ nhớ đệm thư mục đích trong phiên chạy (tránh scandir lặp lại khi dry-run hoặc batch lớn)
        $virtualBucketCounters = [];

        foreach ($this->allMediaColumns as $spec) {
            if ($processed >= $limit) {
                break;
            }
            if ($tableFilter !== 'all' && $spec['group'] !== $tableFilter && $spec['table'] !== $tableFilter) {
                continue;
            }
            if (!Schema::hasTable($spec['table']) || !Schema::hasColumn($spec['table'], $spec['col'])) {
                continue;
            }
            if ($spec['table'] === 'products' && $spec['col'] === 'resize_picture') {
                continue;
            }

            $table = $spec['table'];
            $col   = $spec['col'];

            $query = DB::table($table)
                ->select('id', $col)
                ->whereNotNull($col)
                ->where($col, '!=', '');

            if ($table === 'settings') {
                $query->where(function ($q) use ($col) {
                    $q->where($col, 'like', '/upload/%')->orWhere($col, 'like', 'upload/%');
                });
            }

            // Chỉ lấy các đường dẫn phẳng dạng "folder/file.ext" (chưa có thư mục con dạng số)
            $query->orderBy('id', 'asc')->chunk(500, function ($rows) use (
                $table, $col, $imageService, $uploadRoot, $perFolder, $limit, $dryRun, $skipFolders,
                &$moved, &$missing, &$skipped, &$failed, &$processed, &$virtualBucketCounters
            ) {
                foreach ($rows as $row) {
                    if ($processed >= $limit) {
                        return false;
                    }

                    $rawVal = trim((string) $row->{$col});
                    if ($rawVal === '' || preg_match('#^https?://#i', $rawVal) || $imageService->isProtectedPlaceholder($rawVal)) {
                        continue;
                    }

                    $rel = $imageService->normalizeRelativePath($rawVal);
                    // Chỉ xử lý đường dẫn phẳng 1 cấp: "picture/file.jpg" (đúng 1 dấu '/')
                    if ($rel === '' || $imageService->isShardedPath($rel) || substr_count($rel, '/') !== 1) {
                        continue;
                    }

                    list($baseFolder, $filename) = explode('/', $rel, 2);
                    if ($baseFolder === '' || $filename === '' || in_array(strtolower($baseFolder), $skipFolders, true)) {
                        $skipped++;
                        continue;
                    }

                    $srcAbs = $uploadRoot . '/' . $rel;
                    if (!is_file($srcAbs)) {
                        $missing++;
                        continue;
                    }

                    // Xác định bucket đích (1, 2, ..., N)
                    if (!isset($virtualBucketCounters[$baseFolder])) {
                        $shardDir = $imageService->resolveNextShardFolder($baseFolder, $perFolder, !$dryRun);
                        $bucketNum = (int) basename($shardDir);
                        $bucketCount = $imageService->countFilesInDir($uploadRoot . '/' . $shardDir);
                        $virtualBucketCounters[$baseFolder] = ['bucket' => $bucketNum, 'count' => $bucketCount];
                    }

                    if ($virtualBucketCounters[$baseFolder]['count'] >= $perFolder) {
                        $virtualBucketCounters[$baseFolder]['bucket']++;
                        $virtualBucketCounters[$baseFolder]['count'] = 0;
                    }

                    $bucket = $virtualBucketCounters[$baseFolder]['bucket'];
                    $newRel = $baseFolder . '/' . $bucket . '/' . $filename;
                    $dstAbs = $uploadRoot . '/' . $newRel;

                    if ($dryRun) {
                        if ($moved < 20) {
                            $this->line("  [DRY] {$table}#{$row->id}: {$rel} -> {$newRel}");
                        }
                        $virtualBucketCounters[$baseFolder]['count']++;
                        $moved++;
                        $processed++;
                        continue;
                    }

                    // Tạo thư mục con đích nếu chưa có
                    $dstDir = dirname($dstAbs);
                    if (!is_dir($dstDir) && !@mkdir($dstDir, 0755, true)) {
                        $this->error("  [ERR] Không tạo được thư mục: {$dstDir}");
                        $failed++;
                        continue;
                    }

                    // Nếu đích đã trùng tên tệp (hiếm gặp), thêm hậu tố tránh ghi đè
                    if (is_file($dstAbs)) {
                        $stem = pathinfo($filename, PATHINFO_FILENAME);
                        $ext  = pathinfo($filename, PATHINFO_EXTENSION);
                        $filename = $stem . '-' . $row->id . ($ext !== '' ? '.' . $ext : '');
                        $newRel = $baseFolder . '/' . $bucket . '/' . $filename;
                        $dstAbs = $uploadRoot . '/' . $newRel;
                    }

                    // 1. Di chuyển file chính trên ổ đĩa
                    if (!@rename($srcAbs, $dstAbs)) {
                        if (!@copy($srcAbs, $dstAbs) || !is_file($dstAbs)) {
                            $this->error("  [ERR] Di chuyển thất bại: {$rel}");
                            $failed++;
                            continue;
                        }
                        @unlink($srcAbs);
                    }

                    // 2. Đồng bộ di chuyển bản resize/ nếu có (vd: public/upload/resize/picture/abc.jpg)
                    $resizeSrc = $uploadRoot . '/resize/' . $rel;
                    if (is_file($resizeSrc)) {
                        $resizeDst = $uploadRoot . '/resize/' . $newRel;
                        $resizeDstDir = dirname($resizeDst);
                        if (!is_dir($resizeDstDir)) {
                            @mkdir($resizeDstDir, 0755, true);
                        }
                        if (!@rename($resizeSrc, $resizeDst)) {
                            if (@copy($resizeSrc, $resizeDst)) {
                                @unlink($resizeSrc);
                            }
                        }
                    }

                    // 3. Cập nhật đồng loạt TẤT CẢ các bảng/cột tham chiếu đường dẫn cũ trong Transaction
                    try {
                        DB::transaction(function () use ($rel, $newRel) {
                            $this->replacePathAcrossAllTables($rel, $newRel);
                        });
                    } catch (\Throwable $e) {
                        // Rollback file nếu cập nhật DB lỗi
                        @rename($dstAbs, $srcAbs);
                        $this->error("  [ERR DB] {$rel}: " . $e->getMessage());
                        $failed++;
                        continue;
                    }

                    $virtualBucketCounters[$baseFolder]['count']++;
                    $moved++;
                    $processed++;
                }
            });
        }

        if (!$dryRun && $moved > 0) {
            MediaRecoverBrokenImages::flushFrontendCaches();
        }

        $this->info("HOÀN TẤT SHARDING {$modeLabel}: Đã tách={$moved} | Thiếu file trên đĩa={$missing} | Bỏ qua={$skipped} | Lỗi={$failed}");
        return $failed > 0 ? 1 : 0;
    }

    /**
     * Đồng bộ đường dẫn mới trên mọi bảng/cột có thể dùng chung 1 tệp ảnh (tránh gãy link ảnh).
     */
    protected function replacePathAcrossAllTables($oldRel, $newRel)
    {
        foreach ($this->allMediaColumns as $spec) {
            $t = $spec['table'];
            $c = $spec['col'];
            if (!Schema::hasTable($t) || !Schema::hasColumn($t, $c)) {
                continue;
            }
            if ($spec['has_prefix']) {
                $newPrefixed = '/upload/' . $newRel;
                DB::table($t)->where($c, '/upload/' . $oldRel)->update([$c => $newPrefixed]);
                DB::table($t)->where($c, 'upload/' . $oldRel)->update([$c => $newPrefixed]);
                DB::table($t)->where($c, $oldRel)->update([$c => $newPrefixed]);
                DB::table($t)->where($c, '/' . $oldRel)->update([$c => $newPrefixed]);
            } else {
                DB::table($t)->where($c, $oldRel)->update([$c => $newRel]);
                DB::table($t)->where($c, '/' . $oldRel)->update([$c => $newRel]);
                DB::table($t)->where($c, 'upload/' . $oldRel)->update([$c => $newRel]);
                DB::table($t)->where($c, '/upload/' . $oldRel)->update([$c => $newRel]);
            }
        }
    }
}
