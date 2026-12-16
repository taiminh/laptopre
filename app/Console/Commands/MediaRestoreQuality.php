<?php

namespace App\Console\Commands;

use App\Services\ImageUploadService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MediaRestoreQuality extends Command
{
    protected $signature = 'media:restore-quality
                            {--dry-run : Chỉ quét, thống kê và xuất báo cáo, không sửa file hay DB}
                            {--fix-categories : Khôi phục banner/logo danh mục bị nén nhỏ từ bản gốc/backup trên đĩa}
                            {--regen-thumbs : Tái tạo thumbnail sản phẩm trong upload/resize/ đạt chuẩn 750px (~50-110KB) từ picture gốc}
                            {--backup-missing : Sao lưu tiếp các ảnh gốc hiện có trên đĩa nhưng chưa có trong storage/app/media-backups/}
                            {--backup-scope=all : Phạm vi khi chạy --backup-missing (all|categories|products)}
                            {--export-bundle : Gom toàn bộ ảnh gốc category hiện có vào storage/app/media-restore-bundle/upload/ để đẩy lên host}
                            {--all : Chạy cả --fix-categories và --regen-thumbs}
                            {--min-thumb-kb=50 : Ngưỡng KB coi thumbnail resize/ bị nhỏ cần tái tạo (mặc định 50KB)}
                            {--limit=150 : Giới hạn số ảnh xử lý mỗi lượt để tránh timeout / mất kết nối MySQL (0 = không giới hạn)}
                            {--after-id=0 : Chỉ xử lý các bản ghi có id > giá trị này để chạy nối tiếp}
                            {--report : Lưu báo cáo chi tiết ra storage/app/media-restore-report.md và .json}
                            {--clear-cache : Xóa cache giao diện người dùng sau khi chạy}';

    protected $description = 'Khôi phục ảnh banner/logo danh mục, tái tạo thumbnail chất lượng cao & chạy tiếp backup theo lô an toàn chống timeout';

    /** @var array */
    protected $stemIndex = [];

    public function handle(ImageUploadService $imageService)
    {
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');

        $dryRun        = (bool) $this->option('dry-run');
        $runAll        = (bool) $this->option('all');
        $fixCategories = $runAll || (bool) $this->option('fix-categories');
        $regenThumbs   = $runAll || (bool) $this->option('regen-thumbs');
        $backupMissing = (bool) $this->option('backup-missing');
        $backupScope   = strtolower(trim((string) $this->option('backup-scope')));
        if (!in_array($backupScope, ['all', 'categories', 'products'], true)) {
            $backupScope = 'all';
        }
        $exportBundle  = (bool) $this->option('export-bundle');
        $writeReport   = (bool) $this->option('report') || ($fixCategories && !$backupMissing);
        $clearCache    = (bool) $this->option('clear-cache');
        $minThumbKb    = max(10, (int) $this->option('min-thumb-kb'));
        $limit         = max(0, (int) $this->option('limit'));
        $afterId       = max(0, (int) $this->option('after-id'));

        // Mặc định khi chạy không truyền flag hành động: chỉ audit (dry-run report)
        if (!$fixCategories && !$regenThumbs && !$exportBundle && !$backupMissing) {
            $fixCategories = true;
            $regenThumbs   = true;
            $dryRun        = true;
            $writeReport   = true;
        }

        $uploadRoot = $imageService->uploadRoot();
        $modeLabel  = $dryRun ? '[DRY-RUN / AUDIT]' : '[THỰC THI]';
        $this->info("=== MEDIA RESTORE QUALITY {$modeLabel} | limit=" . ($limit > 0 ? $limit : 'ALL') . ($afterId > 0 ? " | after-id={$afterId}" : '') . ' ===');

        $report = [
            'generated_at'  => now()->toDateTimeString(),
            'dry_run'       => $dryRun,
            'categories'    => [
                'checked'            => 0,
                'already_crisp'      => 0,
                'restored'           => 0,
                'missing_on_disk'    => 0,
                'degraded_no_backup' => 0,
                'restored_items'     => [],
                'missing_items'      => [],
                'degraded_items'     => [],
            ],
            'thumbnails'    => [
                'checked'           => 0,
                'already_crisp'     => 0,
                'regenerated'       => 0,
                'remaining'         => 0,
                'last_processed_id' => 0,
                'skipped_small_src' => 0,
                'missing_src'       => 0,
                'failed'            => 0,
            ],
            'backups'       => [
                'scope'          => $backupScope,
                'checked'        => 0,
                'already_backed' => 0,
                'newly_backed'   => 0,
                'remaining'      => 0,
                'skipped_small'  => 0,
                'missing_file'   => 0,
                'last_record_id' => 0,
            ],
            'bundle_exported' => 0,
        ];

        if ($fixCategories || $exportBundle) {
            $this->buildStemIndex($uploadRoot);
        }

        if ($fixCategories) {
            $this->processCategoriesAndBanners($imageService, $uploadRoot, $dryRun, $report['categories']);
        }

        if ($regenThumbs) {
            $this->processProductThumbnails($imageService, $uploadRoot, $minThumbKb, $limit, $afterId, $dryRun, $report['thumbnails']);
        }

        if ($backupMissing) {
            $backupLimit = ($limit > 0) ? $limit : 300;
            $this->processBackupMissing($imageService, $uploadRoot, $backupScope, $backupLimit, $afterId, $dryRun, $report['backups']);
        }

        if ($exportBundle && !$dryRun) {
            $report['bundle_exported'] = $this->exportRecoverableCategoryBundle($imageService, $uploadRoot);
        }

        if (!$dryRun && ($clearCache || $report['categories']['restored'] > 0 || $report['thumbnails']['regenerated'] > 0)) {
            $this->ensureDbConnected(true);
            MediaRecoverBrokenImages::flushFrontendCaches();
            $this->info('Đã xóa cache trang chủ / danh mục / menu.');
        }

        if ($writeReport) {
            $this->writeAuditReports($report);
        }

        $c = $report['categories'];
        $t = $report['thumbnails'];
        $b = $report['backups'];
        if ($fixCategories) {
            $this->info(sprintf(
                'DANH MỤC/BANNER: kiểm tra=%d | đạt nét=%d | khôi phục=%d | thiếu file local=%d | bị nén chưa có gốc=%d',
                $c['checked'],
                $c['already_crisp'],
                $c['restored'],
                $c['missing_on_disk'],
                $c['degraded_no_backup']
            ));
        }
        if ($regenThumbs) {
            $this->info(sprintf(
                'THUMBNAIL SP (resize/): kiểm tra=%d | đạt nét=%d | tái tạo=%d | còn lại cần chạy tiếp=%d | nguồn gốc nhỏ=%d | thiếu nguồn=%d | lỗi=%d',
                $t['checked'],
                $t['already_crisp'],
                $t['regenerated'],
                $t['remaining'],
                $t['skipped_small_src'],
                $t['missing_src'],
                $t['failed']
            ));
            if ($t['remaining'] > 0) {
                $this->warn("Còn {$t['remaining']} ảnh thumbnail chưa xử lý. Chạy tiếp: php artisan media:restore-quality --regen-thumbs --limit=" . ($limit > 0 ? $limit : 150) . ' --clear-cache');
            }
        }
        if ($backupMissing) {
            $this->info(sprintf(
                'BACKUP ẢNH (%s): kiểm tra=%d | đã backup sẵn=%d | mới sao lưu thêm=%d | còn lại chưa backup=%d | bỏ qua ảnh nhỏ/mất=%d',
                $b['scope'],
                $b['checked'],
                $b['already_backed'],
                $b['newly_backed'],
                $b['remaining'],
                $b['skipped_small'] + $b['missing_file']
            ));
            if ($b['remaining'] > 0) {
                $this->warn("Còn {$b['remaining']} ảnh chưa có backup trong storage/app/media-backups/. Chạy lại đúng lệnh trên để chạy tiếp!");
            }
        }
        if ($report['bundle_exported'] > 0) {
            $this->info('Đã xuất gói ảnh gốc khôi phục: ' . $report['bundle_exported'] . ' tệp vào storage/app/media-restore-bundle/upload/');
        }

        return ($t['failed'] > 0) ? 1 : 0;
    }

    /**
     * Lập chỉ mục các ảnh gốc trong public/upload/category/ và storage/app/media-backups/ theo stem tên tệp.
     */
    protected function buildStemIndex($uploadRoot)
    {
        $this->stemIndex = [];
        $roots = [
            'backup' => rtrim(str_replace('\\', '/', storage_path('app/media-backups')), '/'),
            'upload' => $uploadRoot . '/category',
        ];

        foreach ($roots as $sourceType => $dir) {
            if (!is_dir($dir)) {
                continue;
            }
            $it = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($it as $file) {
                if (!$file->isFile()) {
                    continue;
                }
                $ext = strtolower($file->getExtension());
                if (!in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
                    continue;
                }
                $abs  = str_replace('\\', '/', $file->getPathname());
                $stem = strtolower(pathinfo($abs, PATHINFO_FILENAME));
                $size = (int) $file->getSize();
                $rel  = ($sourceType === 'upload')
                    ? ltrim(substr($abs, strlen($uploadRoot)), '/')
                    : ltrim(substr($abs, strlen($roots['backup'])), '/');

                $this->stemIndex[$stem][] = [
                    'source' => $sourceType,
                    'abs'    => $abs,
                    'rel'    => $rel,
                    'ext'    => $ext,
                    'size'   => $size,
                ];
            }
        }
    }

    /**
     * Tìm bản ảnh có độ phân giải và chất lượng cao nhất cho một đường dẫn (đọc kích thước pixel lazy).
     */
    protected function findBestSourceCandidate($rel)
    {
        $stem = strtolower(pathinfo((string) $rel, PATHINFO_FILENAME));
        if ($stem === '' || empty($this->stemIndex[$stem])) {
            return null;
        }
        $enriched = [];
        foreach ($this->stemIndex[$stem] as $cand) {
            $gi = @getimagesize($cand['abs']);
            $w  = ($gi && !empty($gi[0])) ? (int) $gi[0] : 0;
            $h  = ($gi && !empty($gi[1])) ? (int) $gi[1] : 0;
            $cand['width']  = $w;
            $cand['height'] = $h;
            $cand['area']   = $w * $h;
            $enriched[]     = $cand;
        }
        usort($enriched, function ($a, $b) {
            if ($a['area'] !== $b['area']) {
                return $b['area'] <=> $a['area'];
            }
            $aNonWebp = ($a['ext'] !== 'webp') ? 1 : 0;
            $bNonWebp = ($b['ext'] !== 'webp') ? 1 : 0;
            if ($aNonWebp !== $bNonWebp) {
                return $bNonWebp <=> $aNonWebp;
            }
            return $b['size'] <=> $a['size'];
        });
        return $enriched[0];
    }

    /**
     * Quét & khôi phục các banner/logo danh mục bị nén dưới chuẩn (< 25KB hoặc bề rộng <= 420px đối với banner ngang).
     */
    protected function processCategoriesAndBanners(ImageUploadService $imageService, $uploadRoot, $dryRun, array &$stats)
    {
        $catCols = [
            ['table' => 'categories',        'col' => 'image_logo'],
            ['table' => 'categories',        'col' => 'image'],
            ['table' => 'categories',        'col' => 'image_cate'],
            ['table' => 'category_pictures', 'col' => 'url'],
        ];

        foreach ($catCols as $spec) {
            $table = $spec['table'];
            $col   = $spec['col'];
            if (!Schema::hasTable($table) || !Schema::hasColumn($table, $col)) {
                continue;
            }

            $selectCols = ($table === 'categories')
                ? ['id', 'parent_id', 'type', 'name', 'slug', $col]
                : ['id', 'category_id', $col];

            $rows = DB::table($table)->select($selectCols)
                ->whereNotNull($col)->where($col, '!=', '')
                ->orderBy('id', 'asc')
                ->get();

            foreach ($rows as $row) {
                $raw = trim((string) $row->{$col});
                if ($raw === '' || strpos($raw, 'http') === 0 || $imageService->isProtectedPlaceholder($raw)) {
                    continue;
                }

                $rel = $imageService->normalizeRelativePath($raw);
                if ($rel === '' || strtolower(pathinfo($rel, PATHINFO_EXTENSION)) === 'svg') {
                    continue;
                }

                $stats['checked']++;
                $curAbs  = $uploadRoot . '/' . $rel;
                $exists  = is_file($curAbs);
                $curSize = $exists ? (int) @filesize($curAbs) : 0;

                // Ảnh >= 50KB được coi là đủ nét, không cần getimagesize tốn I/O
                if ($exists && $curSize >= 51200) {
                    $stats['already_crisp']++;
                    continue;
                }

                $gi   = $exists ? @getimagesize($curAbs) : false;
                $curW = ($gi && !empty($gi[0])) ? (int) $gi[0] : 0;
                $curH = ($gi && !empty($gi[1])) ? (int) $gi[1] : 0;

                // Xác định banner ngang/logo bị nén vỡ (< 5KB hoặc bị bóp về <= 420px ngang hoặc < 15KB banner)
                $isWideCrushed = ($exists && $curW > 0 && $curW <= 420 && $curH > 0 && ($curW / max(1, $curH)) >= 2.2);
                $isTinyBanner  = ($exists && $curSize < 15360 && ($col === 'image_logo' || ($col === 'image' && $curW > $curH * 1.8)));
                $isDegraded    = $exists && ($isWideCrushed || $isTinyBanner || ($curSize < 5120 && $col === 'image_logo'));

                if ($exists && !$isDegraded) {
                    $stats['already_crisp']++;
                    continue;
                }

                $best = $this->findBestSourceCandidate($rel);
                $meta = $this->buildCategoryMeta($table, $col, $row, $rel, $curSize, $curW, $curH);

                if ($best && ($best['width'] > max($curW + 40, (int) round($curW * 1.2)) || $best['size'] > max(15360, (int) round($curSize * 1.4)))) {
                    if ($dryRun) {
                        $stats['restored']++;
                        $stats['restored_items'][] = $meta + [
                            'source_rel'  => $best['rel'],
                            'source_size' => $best['size'],
                            'source_dim'  => "{$best['width']}x{$best['height']}",
                        ];
                        continue;
                    }

                    $restoredRel = $this->restoreFromBestCandidate($imageService, $uploadRoot, $table, $col, $row->id, $rel, $curAbs, $best);
                    if ($restoredRel !== null) {
                        $stats['restored']++;
                        $stats['restored_items'][] = $meta + [
                            'restored_rel' => $restoredRel,
                            'source_size'  => $best['size'],
                            'source_dim'   => "{$best['width']}x{$best['height']}",
                        ];
                        $this->line(sprintf('  [KHÔI PHỤC] %s#%d.%s: %s (%dB %dx%d) => %s (%dB %dx%d)', $table, $row->id, $col, $rel, $curSize, $curW, $curH, $restoredRel, $best['size'], $best['width'], $best['height']));
                        if ($stats['restored'] % 25 === 0) {
                            $this->ensureDbConnected(true);
                        }
                        continue;
                    }
                }

                if (!$exists) {
                    $stats['missing_on_disk']++;
                    $stats['missing_items'][] = $meta;
                } else {
                    $stats['degraded_no_backup']++;
                    $stats['degraded_items'][] = $meta;
                }
            }
        }
    }

    /**
     * Phục hồi file từ nguồn nét hơn và đồng bộ lại cả bản WebP cũ (nếu có) lẫn đường dẫn DB.
     */
    protected function restoreFromBestCandidate(ImageUploadService $imageService, $uploadRoot, $table, $col, $rowId, $curRel, $curAbs, array $best)
    {
        $targetRel = $best['rel'];
        $targetAbs = $uploadRoot . '/' . $targetRel;

        // Nếu best nằm trong media-backups -> chép ra public/upload/
        if ($best['source'] === 'backup') {
            $dir = dirname($targetAbs);
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            if (!@copy($best['abs'], $targetAbs)) {
                return null;
            }
        }

        // Nếu bản gốc > 300KB và khác định dạng WebP, tạo thêm bản WebP sắc nét đủ kích thước gốc (<= 250KB) nếu cần, hoặc giữ nguyên PNG <= 350KB
        $finalRel = $targetRel;
        if ($best['size'] > 358400 && $best['ext'] !== 'webp' && $imageService->canProcessImages('webp')) {
            $opt = $imageService->optimizeFileOnDisk($targetAbs, [
                'profile'       => 'banner',
                'max_kb'        => 250,
                'skip_under_kb' => 100,
                'min_quality'   => 82,
                'delete_source' => false,
                'backup_source' => true,
            ]);
            if (!empty($opt['ok']) && !empty($opt['abs_path']) && is_file($opt['abs_path'])) {
                $finalRel = ltrim(str_replace($uploadRoot, '', str_replace('\\', '/', $opt['abs_path'])), '/');
            }
        }

        // Nếu DB đang trỏ vào 1 đường dẫn khác bị nén (vd category/6/logo-xxx.webp), nâng cấp luôn file WebP đó từ nguồn sắc nét để cache cũ không bị mờ
        if ($curRel !== $finalRel && is_file($curAbs) && strtolower(pathinfo($curRel, PATHINFO_EXTENSION)) === 'webp') {
            $imageService->optimizeFileOnDisk($best['abs'], [
                'profile'       => 'banner',
                'force_ext'     => 'webp',
                'max_kb'        => 250,
                'skip_under_kb' => 0,
                'min_quality'   => 84,
                'target_dir'    => dirname($curAbs),
                'target_stem'   => pathinfo($curAbs, PATHINFO_FILENAME),
                'delete_source' => false,
                'backup_source' => false,
            ]);
        }

        if ($finalRel !== $curRel) {
            $this->safeDbUpdate($table, $rowId, [$col => $finalRel]);
        }

        return $finalRel;
    }

    /**
     * Tái tạo các thumbnail sản phẩm trong public/upload/resize/ đạt kích thước 750px (<= 110KB) từ ảnh gốc picture.
     * Hỗ trợ chạy theo lô --limit & --after-id + tự reconnect MySQL chống lỗi "2006 Server has gone away".
     */
    protected function processProductThumbnails(ImageUploadService $imageService, $uploadRoot, $minThumbKb, $limit, $afterId, $dryRun, array &$stats)
    {
        if (!Schema::hasTable('products')) {
            return;
        }

        $minThumbBytes = $minThumbKb * 1024;
        $processed = 0;

        // Chia 2 pha (laptop trước, nhóm khác sau) + chunkById để giữ MySQL nhẹ và an toàn bộ nhớ
        $phases = [
            ['label' => 'laptop', 'op' => '='],
            ['label' => 'other',  'op' => '!='],
        ];

        foreach ($phases as $phase) {
            $this->ensureDbConnected(true);
            $query = DB::table('products')
                ->select('id', 'type', 'active', 'picture', 'resize_picture')
                ->where('type', $phase['op'], 'laptop')
                ->whereNotNull('picture')
                ->where('picture', '!=', '');
            if ($afterId > 0) {
                $query->where('id', '>', $afterId);
            }

            $query->chunkById(250, function ($rows) use (
                $imageService, $uploadRoot, $minThumbBytes, $limit, $dryRun,
                &$stats, &$processed
            ) {
                foreach ($rows as $prod) {
                    $picRel = $imageService->normalizeRelativePath($prod->picture);
                    if ($picRel === '' || $imageService->isProtectedPlaceholder($picRel)) {
                        continue;
                    }
                    $ext = strtolower(pathinfo($picRel, PATHINFO_EXTENSION));
                    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                        continue;
                    }

                    $stats['checked']++;
                    $srcAbs = $uploadRoot . '/' . $picRel;
                    if (!is_file($srcAbs)) {
                        $stats['missing_src']++;
                        continue;
                    }

                    $srcSize = (int) @filesize($srcAbs);
                    if ($srcSize < 20480) {
                        $stats['skipped_small_src']++;
                        continue;
                    }

                    $dstAbs    = $uploadRoot . '/resize/' . $picRel;
                    $dstExists = is_file($dstAbs);
                    $dstSize   = $dstExists ? (int) @filesize($dstAbs) : 0;

                    $colResRel = $imageService->normalizeRelativePath($prod->resize_picture);
                    if (strpos($colResRel, 'resize/') === 0) {
                        $colResRel = substr($colResRel, 7);
                    }
                    $colResDiffAndSmall = ($colResRel !== '' && $colResRel !== $picRel)
                        && (!is_file($uploadRoot . '/resize/' . $colResRel) || (int) @filesize($uploadRoot . '/resize/' . $colResRel) < $minThumbBytes);

                    if ($dstExists && $dstSize >= $minThumbBytes) {
                        if (!$dryRun && $colResDiffAndSmall) {
                            $this->safeDbUpdate('products', $prod->id, ['resize_picture' => $picRel]);
                        }
                        $stats['already_crisp']++;
                        continue;
                    }

                    $needsRegen = !$dstExists || ($srcSize > $dstSize * 1.25);
                    if (!$needsRegen) {
                        $stats['already_crisp']++;
                        continue;
                    }

                    if ($limit > 0 && $processed >= $limit) {
                        $stats['remaining']++;
                        continue;
                    }

                    if ($dryRun) {
                        $stats['regenerated']++;
                        $processed++;
                        continue;
                    }

                    $ok = $imageService->createProductThumbnail($picRel, 750, 110);
                    if ($ok && is_file($dstAbs)) {
                        if ((string) $prod->resize_picture !== $picRel) {
                            $this->safeDbUpdate('products', $prod->id, ['resize_picture' => $picRel]);
                        }
                        $stats['regenerated']++;
                    } else {
                        $stats['failed']++;
                    }
                    $processed++;
                    $stats['last_processed_id'] = (int) $prod->id;

                    if ($processed % 25 === 0) {
                        $this->ensureDbConnected(true);
                        $this->line(sprintf('  ... Đã tái tạo %d ảnh (ID #%d)', $processed, (int) $prod->id));
                    }
                }
            }, 'id');
        }
    }

    /**
     * Chạy tiếp sao lưu các ảnh gốc hiện có trên đĩa nhưng chưa tồn tại trong storage/app/media-backups/.
     * Những ảnh đã có trong media-backups sẽ được bỏ qua ngay để tiếp tục mượt theo từng lô.
     */
    protected function processBackupMissing(ImageUploadService $imageService, $uploadRoot, $scope, $limit, $afterId, $dryRun, array &$stats)
    {
        $backupRoot = rtrim(str_replace('\\', '/', storage_path('app/media-backups')), '/');
        $seen = [];
        $processed = 0;

        $catTargets = [
            ['table' => 'categories',        'col' => 'image_logo'],
            ['table' => 'categories',        'col' => 'image'],
            ['table' => 'categories',        'col' => 'image_cate'],
            ['table' => 'category_pictures', 'col' => 'url'],
            ['table' => 'category_blogs',    'col' => 'banner'],
            ['table' => 'campaigns',         'col' => 'banner_pc'],
            ['table' => 'campaigns',         'col' => 'banner_mobile'],
            ['table' => 'banners',           'col' => 'first_banner1'],
            ['table' => 'banners',           'col' => 'first_banner2'],
            ['table' => 'banners',           'col' => 'first_banner3'],
            ['table' => 'banners',           'col' => 'first_banner4'],
            ['table' => 'banners',           'col' => 'second_banner1'],
            ['table' => 'banners',           'col' => 'second_banner2'],
            ['table' => 'banners',           'col' => 'second_banner3'],
        ];
        $prodTargets = [
            ['table' => 'products',          'col' => 'picture'],
            ['table' => 'color_pictures',    'col' => 'url'],
            ['table' => 'blogs',             'col' => 'picture'],
        ];

        $targets = [];
        if ($scope === 'all' || $scope === 'categories') {
            $targets = array_merge($targets, $catTargets);
        }
        if ($scope === 'all' || $scope === 'products') {
            $targets = array_merge($targets, $prodTargets);
        }

        foreach ($targets as $spec) {
            $t = $spec['table'];
            $c = $spec['col'];
            if (!Schema::hasTable($t) || !Schema::hasColumn($t, $c)) {
                continue;
            }
            $this->ensureDbConnected(true);
            $q = DB::table($t)->select('id', $c)->whereNotNull($c)->where($c, '!=', '');
            if ($afterId > 0) {
                $q->where('id', '>', $afterId);
            }
            $q->chunkById(300, function ($rows) use (
                $imageService, $uploadRoot, $backupRoot, $limit, $dryRun, $c,
                &$seen, &$stats, &$processed
            ) {
                foreach ($rows as $row) {
                    $raw = trim((string) $row->{$c});
                    if ($raw === '' || strpos($raw, 'http') === 0 || $imageService->isProtectedPlaceholder($raw)) {
                        continue;
                    }
                    $rel = $imageService->normalizeRelativePath($raw);
                    if ($rel === '' || isset($seen[$rel])) {
                        continue;
                    }
                    $seen[$rel] = true;
                    $stats['checked']++;

                    $srcAbs = $uploadRoot . '/' . $rel;
                    if (!is_file($srcAbs)) {
                        $stats['missing_file']++;
                        continue;
                    }

                    // Nếu đã tồn tại bản backup thì bỏ qua để nối tiếp lô mới
                    if (is_file($backupRoot . '/' . $rel)) {
                        $stats['already_backed']++;
                        continue;
                    }

                    // Không backup file rỗng hoặc file hỏng < 5KB
                    if ((int) @filesize($srcAbs) < 5120) {
                        $stats['skipped_small']++;
                        continue;
                    }

                    if ($limit > 0 && $processed >= $limit) {
                        $stats['remaining']++;
                        continue;
                    }

                    if (!$dryRun) {
                        $saved = $imageService->backupUploadFile($srcAbs);
                        if ($saved) {
                            $stats['newly_backed']++;
                        }
                    } else {
                        $stats['newly_backed']++;
                    }
                    $processed++;
                    $stats['last_record_id'] = (int) $row->id;
                }
            }, 'id');
        }
    }

    /**
     * Đảm bảo kết nối MySQL luôn sống sau các tác vụ xử lý ảnh nặng (tránh lỗi 2006 Server has gone away).
     */
    protected function ensureDbConnected($reconnect = false)
    {
        try {
            if ($reconnect) {
                DB::reconnect();
            } else {
                DB::connection()->getPdo();
            }
        } catch (\Throwable $e) {
            try {
                DB::reconnect();
            } catch (\Throwable $ignored) {
            }
        }
    }

    /**
     * Cập nhật DB an toàn với 1 lần tự reconnect + retry nếu MySQL đóng kết nối (2006 / Lost connection).
     */
    protected function safeDbUpdate($table, $id, array $data)
    {
        try {
            DB::table($table)->where('id', $id)->update($data);
        } catch (\Throwable $e) {
            $msg = strtolower($e->getMessage());
            if (strpos($msg, '2006') !== false || strpos($msg, 'gone away') !== false || strpos($msg, 'lost connection') !== false) {
                $this->ensureDbConnected(true);
                DB::table($table)->where('id', $id)->update($data);
                return;
            }
            throw $e;
        }
    }

    /**
     * Xuất toàn bộ ảnh gốc danh mục/logo đang có độ nét chuẩn trên đĩa ra storage/app/media-restore-bundle/upload/.
     */
    protected function exportRecoverableCategoryBundle(ImageUploadService $imageService, $uploadRoot)
    {
        $bundleUploadDir = rtrim(str_replace('\\', '/', storage_path('app/media-restore-bundle/upload')), '/');
        $seen = [];
        $copied = 0;

        $sources = [
            ['table' => 'categories',        'col' => 'image_logo'],
            ['table' => 'categories',        'col' => 'image'],
            ['table' => 'categories',        'col' => 'image_cate'],
            ['table' => 'category_pictures', 'col' => 'url'],
        ];

        foreach ($sources as $spec) {
            if (!Schema::hasTable($spec['table']) || !Schema::hasColumn($spec['table'], $spec['col'])) {
                continue;
            }
            $vals = DB::table($spec['table'])->whereNotNull($spec['col'])->where($spec['col'], '!=', '')->pluck($spec['col']);
            foreach ($vals as $raw) {
                $rel = $imageService->normalizeRelativePath($raw);
                if ($rel === '' || isset($seen[$rel]) || $imageService->isProtectedPlaceholder($rel)) {
                    continue;
                }
                $seen[$rel] = true;
                $src = $uploadRoot . '/' . $rel;
                if (!is_file($src)) {
                    continue;
                }
                $sz = (int) @filesize($src);
                $gi = @getimagesize($src);
                $w  = ($gi && !empty($gi[0])) ? (int) $gi[0] : 0;
                // Chỉ gom các ảnh chưa bị nén vỡ (>= 15KB hoặc kích thước đủ lớn >= 450px)
                if ($sz < 15360 && $w < 450) {
                    continue;
                }
                $dst = $bundleUploadDir . '/' . $rel;
                $dir = dirname($dst);
                if (!is_dir($dir)) {
                    @mkdir($dir, 0755, true);
                }
                if (@copy($src, $dst)) {
                    $copied++;
                }
            }
        }

        return $copied;
    }

    protected function buildCategoryMeta($table, $col, $row, $rel, $size, $w, $h)
    {
        $dim = ($w > 0 && $h > 0) ? "{$w}x{$h}" : 'N/A';
        return [
            'table'        => $table,
            'col'          => $col,
            'id'           => (int) $row->id,
            'type'         => isset($row->type) ? (string) $row->type : '',
            'parent_id'    => isset($row->parent_id) ? (int) $row->parent_id : 0,
            'name'         => isset($row->name) ? (string) $row->name : ('category#' . (isset($row->category_id) ? $row->category_id : $row->id)),
            'slug'         => isset($row->slug) ? (string) $row->slug : '',
            'current_path' => $rel,
            'current_size' => $size,
            'current_dim'  => $dim,
        ];
    }

    protected function writeAuditReports(array $report)
    {
        $jsonPath = storage_path('app/media-restore-report.json');
        @file_put_contents($jsonPath, json_encode($report, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        $lines = [
            '# Báo Cáo Kiểm Kê & Khôi Phục Chất Lượng Ảnh',
            '',
            '- Thời gian: ' . $report['generated_at'],
            '- Chế độ: ' . ($report['dry_run'] ? 'DRY-RUN / AUDIT' : 'ĐÃ THỰC THI'),
            '',
            '## 1. Danh mục & Banner (`categories`, `category_pictures`)',
            '- Đã kiểm tra: ' . $report['categories']['checked'],
            '- Đang sắc nét sẵn: ' . $report['categories']['already_crisp'],
            '- Đã / có thể khôi phục từ bản gốc: ' . $report['categories']['restored'],
            '- Không có file gốc trên đĩa local (upload trực tiếp lên production): ' . $report['categories']['missing_on_disk'],
            '- Bị nén nhỏ nhưng chưa tìm thấy bản backup local: ' . $report['categories']['degraded_no_backup'],
            '',
            '## 2. Thumbnail Sản Phẩm (`public/upload/resize/`)',
            '- Đã kiểm tra: ' . $report['thumbnails']['checked'],
            '- Đang sắc nét: ' . $report['thumbnails']['already_crisp'],
            '- Đã / cần tái tạo (>= 50–110KB / 700px): ' . $report['thumbnails']['regenerated'],
            '- Ảnh gốc bản thân đã nhỏ (< 20KB): ' . $report['thumbnails']['skipped_small_src'],
            '- Thiếu file `picture` gốc: ' . $report['thumbnails']['missing_src'],
            '',
        ];

        $missing = $report['categories']['missing_items'] ?? [];
        if (!empty($missing)) {
            $missingLaptopLogo = array_values(array_filter($missing, function ($m) {
                return ($m['table'] === 'categories' && $m['col'] === 'image_logo' && $m['type'] === 'laptop');
            }));
            $missingOtherCount = count($missing) - count($missingLaptopLogo);

            if (!empty($missingLaptopLogo)) {
                $lines[] = '## 3. Danh sách banner/logo Laptop (`categories.image_logo`) chưa có file gốc trên máy local (' . count($missingLaptopLogo) . ' mục)';
                $lines[] = '';
                $lines[] = '> Các ảnh này được upload trực tiếp lên server production sau bản đồng bộ local gần nhất. Nếu server production đã nén về `360x37` WebP và xóa file `.png` cũ, cần lấy lại từ backup hosting (`public_html/upload/category/`) hoặc upload lại banner gốc.';
                $lines[] = '';
                $lines[] = '| ID | Tên danh mục | Link trang | File gốc cần tìm/upload lại |';
                $lines[] = '|---:|---|---|---|';
                foreach ($missingLaptopLogo as $m) {
                    $lines[] = sprintf(
                        '| %d | %s | `/%s` | `%s` |',
                        $m['id'],
                        str_replace('|', '/', $m['name']),
                        $m['slug'] ?: '-',
                        $m['current_path']
                    );
                }
                $lines[] = '';
            }
            if ($missingOtherCount > 0) {
                $lines[] = '## 4. Ảnh lịch sử khác thiếu file trên đĩa local: ' . $missingOtherCount . ' bản ghi (chi tiết trong `storage/app/media-restore-report.json`)';
                $lines[] = '';
            }
        }

        @file_put_contents(storage_path('app/media-restore-report.md'), implode("\n", $lines));
    }
}
