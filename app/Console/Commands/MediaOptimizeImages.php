<?php

namespace App\Console\Commands;

use App\Services\ImageUploadService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MediaOptimizeImages extends Command
{
    protected $signature = 'media:optimize-images
                            {--scope=all : all|slides|avatars|banners|others|templates}
                            {--max-kb=250 : Dung lượng tối đa (KB) sau khi nén}
                            {--skip-under-kb=100 : Không nén hoặc ép đổi đuôi ảnh đã <= ngưỡng KB này để giữ nguyên độ nét}
                            {--limit=100 : Số lượng ảnh tối đa tối ưu trong 1 lượt chạy cron}
                            {--dry-run : Chạy mô phỏng thống kê dung lượng, không sửa file hay DB}
                            {--keep-old : Giữ lại tệp ảnh gốc cũ khi đổi định dạng (hữu ích khi kiểm thử staging)}
                            {--source=cli : Nguồn kích hoạt cron|admin|cli}
                            {--retry-failed : Thử lại cả ảnh đã lỗi trong 7 ngày}
                            {--order=size : size = ảnh nặng nhất trước (mặc định) | legacy = theo bảng/ID như cũ (gồm cả đổi định dạng ảnh nhỏ)}';

    protected $description = 'Cron Job tối ưu toàn bộ ảnh: giữ nguyên ảnh <= 100KB, chỉ chuyển WebP & nén ảnh nặng mà vẫn giữ độ nét và sao lưu gốc tự động';

    protected $runId = '';
    protected $source = 'cli';
    protected $logEnabled = false;
    protected $candidatesTotal = 0;
    protected $largestBytes = 0;
    protected $hasBacklogCols = null;

    /**
     * Cấu hình nghiệp vụ từng bảng ảnh
     */
    protected $targets = [
        // 1. Slide sản phẩm -> WebP <= 160KB
        ['table' => 'color_pictures',    'col' => 'url',           'scope' => 'slides',  'profile' => 'slide',  'has_prefix' => false],
        // 2. Avatar sản phẩm -> WebP <= 180KB (+ đồng bộ resize_picture & tạo thumbnail 700px <= 110KB)
        ['table' => 'products',          'col' => 'picture',       'scope' => 'avatars', 'profile' => 'avatar', 'has_prefix' => false],
        // 3. Banner & slide danh mục / trang chủ / chiến dịch -> WebP <= 160KB
        ['table' => 'category_pictures', 'col' => 'url',           'scope' => 'banners', 'profile' => 'banner', 'has_prefix' => false],
        ['table' => 'categories',        'col' => 'image',         'scope' => 'banners', 'profile' => 'banner', 'has_prefix' => false],
        ['table' => 'category_blogs',    'col' => 'banner',        'scope' => 'banners', 'profile' => 'banner', 'has_prefix' => false],
        ['table' => 'settings',          'col' => 'value',         'scope' => 'banners', 'profile' => 'banner', 'has_prefix' => true],
        ['table' => 'settings',          'col' => 'value_en',      'scope' => 'banners', 'profile' => 'banner', 'has_prefix' => true],
        ['table' => 'campaigns',         'col' => 'banner_pc',     'scope' => 'banners', 'profile' => 'banner', 'has_prefix' => false],
        ['table' => 'campaigns',         'col' => 'banner_mobile', 'scope' => 'banners', 'profile' => 'banner', 'has_prefix' => false],
        ['table' => 'banners',           'col' => 'first_banner1', 'scope' => 'banners', 'profile' => 'banner', 'has_prefix' => false],
        ['table' => 'banners',           'col' => 'first_banner2', 'scope' => 'banners', 'profile' => 'banner', 'has_prefix' => false],
        ['table' => 'banners',           'col' => 'first_banner3', 'scope' => 'banners', 'profile' => 'banner', 'has_prefix' => false],
        ['table' => 'banners',           'col' => 'first_banner4', 'scope' => 'banners', 'profile' => 'banner', 'has_prefix' => false],
        ['table' => 'banners',           'col' => 'second_banner1','scope' => 'banners', 'profile' => 'banner', 'has_prefix' => false],
        ['table' => 'banners',           'col' => 'second_banner2','scope' => 'banners', 'profile' => 'banner', 'has_prefix' => false],
        ['table' => 'banners',           'col' => 'second_banner3','scope' => 'banners', 'profile' => 'banner', 'has_prefix' => false],
        ['table' => 'banners',           'col' => 'third_banner1', 'scope' => 'banners', 'profile' => 'banner', 'has_prefix' => false],
        ['table' => 'banners',           'col' => 'third_banner2', 'scope' => 'banners', 'profile' => 'banner', 'has_prefix' => false],
        // 4. Ảnh khác & Logo hãng -> giữ nguyên ảnh <= 100KB, categories.image_logo dùng profile banner (1920px)
        ['table' => 'blogs',             'col' => 'picture',       'scope' => 'others',  'profile' => 'photo',  'has_prefix' => false],
        ['table' => 'categories',        'col' => 'image_cate',    'scope' => 'others',  'profile' => 'photo',  'has_prefix' => false],
        ['table' => 'branch_markets',    'col' => 'image',         'scope' => 'others',  'profile' => 'photo',  'has_prefix' => false],
        ['table' => 'reviews',           'col' => 'picture',       'scope' => 'others',  'profile' => 'photo',  'has_prefix' => false],
        ['table' => 'categories',        'col' => 'image_logo',    'scope' => 'banners', 'profile' => 'banner', 'has_prefix' => false],
        ['table' => 'warranty_brands',   'col' => 'logo_url',      'scope' => 'others',  'profile' => 'logo',   'has_prefix' => false],
        ['table' => 'parameters',        'col' => 'icon',          'scope' => 'others',  'profile' => 'logo',   'has_prefix' => false],
        ['table' => 'configs',           'col' => 'gift_image',    'scope' => 'others',  'profile' => 'logo',   'has_prefix' => false],
        ['table' => 'gifts',             'col' => 'icon',          'scope' => 'others',  'profile' => 'logo',   'has_prefix' => false],
        ['table' => 'promotions',        'col' => 'icon',          'scope' => 'others',  'profile' => 'logo',   'has_prefix' => false],
        ['table' => 'policies',          'col' => 'icon',          'scope' => 'others',  'profile' => 'logo',   'has_prefix' => false],
    ];

    protected $allSyncColumns = [
        ['table' => 'color_pictures',    'col' => 'url',            'has_prefix' => false],
        ['table' => 'products',          'col' => 'picture',        'has_prefix' => false],
        ['table' => 'products',          'col' => 'resize_picture', 'has_prefix' => false],
        ['table' => 'category_pictures', 'col' => 'url',            'has_prefix' => false],
        ['table' => 'categories',        'col' => 'image',          'has_prefix' => false],
        ['table' => 'categories',        'col' => 'image_cate',     'has_prefix' => false],
        ['table' => 'categories',        'col' => 'image_logo',     'has_prefix' => false],
        ['table' => 'blogs',             'col' => 'picture',        'has_prefix' => false],
        ['table' => 'category_blogs',    'col' => 'banner',         'has_prefix' => false],
        ['table' => 'reviews',           'col' => 'picture',        'has_prefix' => false],
        ['table' => 'branch_markets',    'col' => 'image',          'has_prefix' => false],
        ['table' => 'branch_markets',    'col' => 'icon',           'has_prefix' => false],
        ['table' => 'branches',          'col' => 'image',          'has_prefix' => false],
        ['table' => 'branches',          'col' => 'icon',           'has_prefix' => false],
        ['table' => 'campaigns',         'col' => 'banner_pc',      'has_prefix' => false],
        ['table' => 'campaigns',         'col' => 'banner_mobile',  'has_prefix' => false],
        ['table' => 'configs',           'col' => 'gift_image',     'has_prefix' => false],
        ['table' => 'warranty_brands',   'col' => 'logo_url',       'has_prefix' => false],
        ['table' => 'parameters',        'col' => 'icon',           'has_prefix' => false],
        ['table' => 'banners',           'col' => 'first_banner1',  'has_prefix' => false],
        ['table' => 'banners',           'col' => 'first_banner2',  'has_prefix' => false],
        ['table' => 'banners',           'col' => 'first_banner3',  'has_prefix' => false],
        ['table' => 'banners',           'col' => 'first_banner4',  'has_prefix' => false],
        ['table' => 'banners',           'col' => 'second_banner1', 'has_prefix' => false],
        ['table' => 'banners',           'col' => 'second_banner2', 'has_prefix' => false],
        ['table' => 'banners',           'col' => 'second_banner3', 'has_prefix' => false],
        ['table' => 'banners',           'col' => 'third_banner1',  'has_prefix' => false],
        ['table' => 'banners',           'col' => 'third_banner2',  'has_prefix' => false],
        ['table' => 'gifts',             'col' => 'icon',           'has_prefix' => false],
        ['table' => 'promotions',        'col' => 'icon',           'has_prefix' => false],
        ['table' => 'policies',          'col' => 'icon',           'has_prefix' => false],
        ['table' => 'settings',          'col' => 'value',          'has_prefix' => true],
        ['table' => 'settings',          'col' => 'value_en',       'has_prefix' => true],
    ];

    public function handle(ImageUploadService $imageService)
    {
        $startedAt   = now();
        $t0          = microtime(true);
        $scope       = strtolower(trim((string) $this->option('scope')));
        $maxKb       = max(50, (int) $this->option('max-kb'));
        $skipUnderKb = max(0, (int) $this->option('skip-under-kb'));
        $limit       = max(1, (int) $this->option('limit'));
        $dryRun      = (bool) $this->option('dry-run');
        $keepOld     = (bool) $this->option('keep-old');
        $retryFailed = (bool) $this->option('retry-failed');
        $rawOrder    = strtolower(trim((string) $this->option('order')));
        $order       = in_array($rawOrder, ['size', 'legacy'], true) ? $rawOrder : 'size';

        $rawSource    = strtolower(trim((string) $this->option('source')));
        $this->source = in_array($rawSource, ['cron', 'admin', 'cli'], true) ? $rawSource : 'cli';
        $this->runId  = date('YmdHis') . '-' . substr(md5(uniqid('', true)), 0, 6);
        $this->candidatesTotal = 0;
        $this->largestBytes    = 0;

        try {
            $this->logEnabled = Schema::hasTable('media_optimize_logs') && Schema::hasTable('media_optimize_runs');
        } catch (\Throwable $e) {
            $this->logEnabled = false;
        }

        if (!$dryRun && !$imageService->canProcessImages('jpg')) {
            $this->error('PHP GD extension chưa được bật trên máy chủ này. Không thể nén ảnh!');
            $this->line('Gợi ý: chạy kèm --dry-run để xem báo cáo, hoặc bật extension=gd (có WebP) trong php.ini.');
            return 1;
        }

        if ($this->logEnabled && $dryRun) {
            try {
                DB::table('media_optimize_logs')->where('status', 'dry')->delete();
            } catch (\Throwable $e) {
            }
        }

        $knownIssues = $this->loadKnownIssues();

        $uploadRoot = $imageService->uploadRoot();
        $modeLabel  = $dryRun ? '[DRY-RUN - KHÔNG GHI]' : '[THỰC THI]';
        $this->info("=== MEDIA OPTIMIZE IMAGES {$modeLabel} | scope={$scope} | order={$order} | max-kb={$maxKb}KB | limit={$limit} ===");
        $this->line('RUN_ID=' . $this->runId);

        if ($scope === 'banners') {
            $this->info('ĐÃ HỦY NÉN BANNER TRONG CRON: Toàn bộ ảnh Banner đầu trang/danh mục được giữ nguyên 100% độ nét gốc (chỉ cảnh báo > 200KB trong Admin -> Quản lý Banner).');
            return 0;
        }

        if ($scope === 'templates') {
            if ($this->source === 'cron') {
                $this->info('ĐÃ HỦY NÉN TEMPLATE/BANNER TRONG CRON để bảo toàn chất lượng gốc của toàn bộ banner.');
                return 0;
            }
            return $this->optimizeTemplatesScope($imageService, $maxKb, $limit, $dryRun, $retryFailed, $knownIssues, $startedAt, $t0);
        }

        $optimized        = 0;
        $alreadyOk        = 0;
        $missing          = 0;
        $failed           = 0;
        $skipped          = 0;
        $newMissingLogged = 0;
        $bytesBefore      = 0;
        $bytesAfter       = 0;
        $anyPathChanged   = false;
        $seenPaths        = [];
        $candidates       = [];
        $maxBytes         = $maxKb * 1024;
        $canWebp          = $dryRun || $imageService->canProcessImages('webp');

        // Pha A: Quét toàn bộ bảng ảnh để thu thập danh sách ứng viên (LOẠI TRỪ HOÀN TOÀN BANNER KHỎI CRON NÉN ẢNH)
        foreach ($this->targets as $spec) {
            if ($spec['scope'] === 'banners' || $spec['profile'] === 'banner') {
                continue;
            }
            if ($scope !== 'all' && $spec['scope'] !== $scope) {
                continue;
            }
            if (!Schema::hasTable($spec['table']) || !Schema::hasColumn($spec['table'], $spec['col'])) {
                continue;
            }

            $table   = $spec['table'];
            $col     = $spec['col'];
            $profile = $spec['profile'];
            $profileMaxKb    = $imageService->resolveMaxKb($profile, $maxKb);
            $profileMaxBytes = $profileMaxKb * 1024;

            $query = DB::table($table)
                ->select('id', $col)
                ->whereNotNull($col)
                ->where($col, '!=', '');

            if ($table === 'settings') {
                $query->where(function ($q) use ($col) {
                    $q->where($col, 'like', '/upload/%')->orWhere($col, 'like', 'upload/%');
                });
            }

            $query->orderBy('id', 'desc')->chunk(500, function ($rows) use (
                $table, $col, $profile, $profileMaxKb, $profileMaxBytes, $skipUnderKb, $canWebp, $imageService, $uploadRoot, $maxBytes, $order, $retryFailed,
                &$alreadyOk, &$missing, &$skipped, &$newMissingLogged, &$seenPaths, &$knownIssues, &$candidates
            ) {
                foreach ($rows as $row) {
                    $rawVal = trim((string) $row->{$col});
                    if ($rawVal === '' || preg_match('#^(https?://|data:|/templates/|templates/|/storage/|storage/)#i', $rawVal) || $imageService->isProtectedPlaceholder($rawVal)) {
                        continue;
                    }

                    $rel = $imageService->normalizeRelativePath($rawVal);
                    if ($rel === '' || isset($seenPaths[$rel])) {
                        continue;
                    }
                    $seenPaths[$rel] = true;

                    $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
                    if ($ext === 'jpeg') {
                        $ext = 'jpg';
                    }

                    // Bỏ qua file SVG
                    if ($ext === 'svg') {
                        $alreadyOk++;
                        continue;
                    }

                    $relHash = sha1($rel);
                    $srcAbs  = $uploadRoot . '/' . $rel;
                    if (!is_file($srcAbs)) {
                        $missing++;
                        if (!isset($knownIssues[$relHash])) {
                            $this->logItem([
                                'status'      => 'missing',
                                'table_name'  => $table,
                                'column_name' => $col,
                                'record_id'   => $row->id,
                                'profile'     => $profile,
                                'old_path'    => $rel,
                                'old_size'    => 0,
                                'new_size'    => 0,
                                'reason'      => 'file_not_found',
                            ]);
                            $knownIssues[$relHash] = 'missing';
                            $newMissingLogged++;
                        }
                        continue;
                    }

                    $needsWebp    = $canWebp && ($ext !== 'webp') && ($ext !== 'gif');
                    $missingThumb = ($profile === 'avatar') && !is_file($uploadRoot . '/resize/' . $rel);

                    // Chỉ bỏ qua 'stable' nếu tệp đã là WebP chuẩn; còn lại nếu vẫn là PNG/JPG thì vẫn chuyển sang WebP
                    $knownStatus = $knownIssues[$relHash] ?? null;
                    if (!$retryFailed) {
                        if ($knownStatus === 'failed') {
                            $skipped++;
                            continue;
                        }
                        if ($knownStatus === 'stable' && !$needsWebp && !$missingThumb) {
                            $skipped++;
                            continue;
                        }
                    }

                    $size = (int) @filesize($srcAbs);
                    $skipUnderBytes = $skipUnderKb * 1024;
                    $needsFormatForHeavyFile = $needsWebp && ($size > $skipUnderBytes);

                    if ($order === 'size' && $size <= $profileMaxBytes && !$needsFormatForHeavyFile && !$missingThumb) {
                        $alreadyOk++;
                        continue;
                    }
                    if ($size <= $skipUnderBytes && !$missingThumb) {
                        $alreadyOk++;
                        continue;
                    }

                    $candidates[] = [
                        'rel'            => $rel,
                        'abs'            => $srcAbs,
                        'size'           => $size,
                        'table'          => $table,
                        'col'            => $col,
                        'id'             => $row->id,
                        'profile'        => $profile,
                        'profile_max_kb' => $profileMaxKb,
                        'needs_webp'     => $needsWebp,
                        'missing_thumb'  => $missingThumb,
                        'hash'           => $relHash,
                    ];
                }
            });
        }

        if ($order === 'size') {
            usort($candidates, function ($a, $b) {
                return $b['size'] <=> $a['size'];
            });
            $this->candidatesTotal = count($candidates);
            $this->largestBytes    = $this->candidatesTotal > 0 ? $candidates[0]['size'] : 0;
        } else {
            $this->candidatesTotal = count($candidates);
            $maxFound = 0;
            foreach ($candidates as $c) {
                if ($c['size'] > $maxFound) {
                    $maxFound = $c['size'];
                }
            }
            $this->largestBytes = $maxFound;
        }

        $largestKb = round($this->largestBytes / 1024, 1);
        $this->info("Ứng viên cần tối ưu/chuyển WebP: {$this->candidatesTotal} | Lớn nhất: {$largestKb} KB");

        if ($order === 'size' && $this->candidatesTotal === 0) {
            $this->info("ĐÃ ỔN ĐỊNH: toàn bộ ảnh trong phạm vi {$scope} đã là WebP và đạt chuẩn dung lượng.");
            $this->recordRun($scope, $dryRun, [
                'optimized'  => 0,
                'already_ok' => $alreadyOk,
                'missing'    => $missing,
                'failed'     => 0,
                'skipped'    => $skipped,
            ], 0, 0, $startedAt, $t0, $newMissingLogged);

            $this->info(sprintf(
                "HOÀN TẤT TỐI ƯU %s: Đã tối ưu=0 | Đã chuẩn=%d | Thiếu file=%d | Lỗi=0 | Bỏ qua lỗi cũ=%d | Còn > ngưỡng=0 | Lớn nhất=0.0KB | Trước=0.00MB -> Sau=0.00MB (Tiết kiệm 0.00MB / 0.0%%)",
                $modeLabel,
                $alreadyOk,
                $missing,
                $skipped
            ));
            return 0;
        }

        // Pha B: Nén từng ảnh nặng nhất trước (giới hạn mỗi lượt)
        foreach ($candidates as $cand) {
            if ($optimized >= $limit) {
                break;
            }

            $rel          = $cand['rel'];
            $srcAbs       = $cand['abs'];
            $table        = $cand['table'];
            $col          = $cand['col'];
            $rowId        = $cand['id'];
            $profile      = $cand['profile'];
            $profileMaxKb = (int) ($cand['profile_max_kb'] ?? $maxKb);
            $relHash      = $cand['hash'];

            // Trường hợp ảnh gốc đã đạt chuẩn dung lượng nhưng avatar chưa có bản thumbnail 700px trong resize/
            if ($profile === 'avatar' && empty($cand['needs_webp']) && $cand['size'] <= ($profileMaxKb * 1024) && !empty($cand['missing_thumb'])) {
                if (!$dryRun) {
                    $imageService->createProductThumbnail($rel, 700, 110);
                }
                $this->logItem([
                    'status'      => $dryRun ? 'dry' : 'optimized',
                    'table_name'  => $table,
                    'column_name' => $col,
                    'record_id'   => $rowId,
                    'profile'     => $profile,
                    'old_path'    => $rel,
                    'new_path'    => $rel,
                    'old_size'    => $cand['size'],
                    'new_size'    => $cand['size'],
                    'reason'      => $dryRun ? 'dry_run_missing_thumb' : 'generated_thumbnail_700px',
                ]);
                $optimized++;
                continue;
            }

            $optProfile = ($table === 'settings') ? 'hero_banner' : $profile;
            $optMaxKb   = ($table === 'settings') ? max($profileMaxKb, 850) : $profileMaxKb;
            $optSkipKb  = ($table === 'settings') ? max($skipUnderKb, 650) : $skipUnderKb;

            $res = $imageService->optimizeFileOnDisk($srcAbs, [
                'profile'       => $optProfile,
                'max_kb'        => $optMaxKb,
                'skip_under_kb' => $optSkipKb,
                'dry_run'       => $dryRun,
                'delete_source' => false, // Xóa an toàn SAU khi cập nhật DB thành công (và đã sao lưu nguồn)
            ]);

            if (empty($res['ok'])) {
                $failed++;
                $this->logItem([
                    'status'      => 'failed',
                    'table_name'  => $table,
                    'column_name' => $col,
                    'record_id'   => $rowId,
                    'profile'     => $profile,
                    'old_path'    => $rel,
                    'old_size'    => (int) ($res['old_size'] ?? $cand['size']),
                    'new_size'    => 0,
                    'reason'      => (string) ($res['reason'] ?? 'unknown'),
                ]);
                $knownIssues[$relHash] = 'failed';
                continue;
            }

            if (empty($res['changed'])) {
                $reason = (string) ($res['reason'] ?? '');
                if ($reason === 'no_gain' || ($order === 'size' && $cand['size'] > $maxBytes)) {
                    $stableReason = ($reason === 'no_gain') ? 'no_gain' : 'already_optimized_above_target';
                    $this->logItem([
                        'status'      => 'stable',
                        'table_name'  => $table,
                        'column_name' => $col,
                        'record_id'   => $rowId,
                        'profile'     => $profile,
                        'old_path'    => $rel,
                        'old_size'    => $cand['size'],
                        'new_size'    => $cand['size'],
                        'reason'      => $stableReason,
                    ]);
                    $knownIssues[$relHash] = 'stable';
                }
                $alreadyOk++;
                continue;
            }

            $newAbs = $res['abs_path'];
            $newRel = ltrim(str_replace($uploadRoot, '', str_replace('\\', '/', $newAbs)), '/');

            $oldSize = (int) ($res['old_size'] ?? 0);
            $newSize = (int) ($res['new_size'] ?? 0);
            $bytesBefore += $oldSize;
            $bytesAfter  += $newSize;

            if ($dryRun) {
                if ($optimized < 20) {
                    $oldKb = round($oldSize / 1024, 1);
                    $this->line("  [DRY][{$profile}] {$table}#{$rowId}: {$rel} ({$oldKb}KB) -> {$newRel}");
                }
                $this->logItem([
                    'status'      => 'dry',
                    'table_name'  => $table,
                    'column_name' => $col,
                    'record_id'   => $rowId,
                    'profile'     => $profile,
                    'old_path'    => $rel,
                    'new_path'    => $newRel,
                    'old_size'    => $oldSize,
                    'new_size'    => $newSize,
                    'reason'      => (string) ($res['reason'] ?? 'dry_run_would_optimize'),
                ]);
                $optimized++;
                continue;
            }

            // Nếu đổi đuôi (vd .jpg -> .webp hoặc .png -> .jpg), đồng bộ toàn bộ bảng DB tham chiếu
            if ($newRel !== $rel) {
                try {
                    DB::transaction(function () use ($rel, $newRel) {
                        $this->replacePathAcrossAllTables($rel, $newRel);
                    });
                    $anyPathChanged = true;
                } catch (\Throwable $e) {
                    $this->error("  [ERR DB] {$rel} -> {$newRel}: " . $e->getMessage());
                    $failed++;
                    $this->logItem([
                        'status'      => 'failed',
                        'table_name'  => $table,
                        'column_name' => $col,
                        'record_id'   => $rowId,
                        'profile'     => $profile,
                        'old_path'    => $rel,
                        'new_path'    => $newRel,
                        'old_size'    => $oldSize,
                        'new_size'    => $newSize,
                        'reason'      => 'db_sync: ' . mb_substr($e->getMessage(), 0, 200),
                    ]);
                    $knownIssues[$relHash] = 'failed';
                    continue;
                }

                if (!$keepOld && is_file($srcAbs)) {
                    @unlink($srcAbs);
                }
            }

            // Nếu là avatar sản phẩm, tạo/cập nhật lại thumbnail 700px giữ nét trong public/upload/resize/
            if ($profile === 'avatar') {
                $imageService->createProductThumbnail($newRel, 700, 110);
                if (!$keepOld && $newRel !== $rel) {
                    $oldResize = $uploadRoot . '/resize/' . $rel;
                    if (is_file($oldResize)) {
                        @unlink($oldResize);
                    }
                }
            }

            $profileMaxBytes = $profileMaxKb * 1024;
            $finalStatus = ($newSize > $profileMaxBytes) ? 'stable' : 'optimized';
            $finalReason = ($finalStatus === 'stable')
                ? ('above_target_after_encode: ' . round($newSize / 1024, 1) . 'KB')
                : (string) ($res['reason'] ?? 'optimized');

            $this->logItem([
                'status'      => $finalStatus,
                'table_name'  => $table,
                'column_name' => $col,
                'record_id'   => $rowId,
                'profile'     => $profile,
                'old_path'    => $rel,
                'new_path'    => $newRel,
                'old_size'    => $oldSize,
                'new_size'    => $newSize,
                'reason'      => $finalReason,
            ]);

            $optimized++;
        }

        $savedBytes   = max(0, $bytesBefore - $bytesAfter);
        $savedPct     = $bytesBefore > 0 ? round(($savedBytes / $bytesBefore) * 100, 1) : 0;
        $remainingEst = ($order === 'size') ? max(0, $this->candidatesTotal - $optimized) : $this->candidatesTotal;

        if (!$dryRun && $anyPathChanged) {
            MediaRecoverBrokenImages::flushFrontendCaches();
            try {
                app(\App\Services\SiteAuditService::class)->pruneResolvedMissingImages();
                \App\Services\AdminBadgeService::clearCache();
            } catch (\Throwable $e) {
            }
        }

        $this->recordRun($scope, $dryRun, [
            'optimized'  => $optimized,
            'already_ok' => $alreadyOk,
            'missing'    => $missing,
            'failed'     => $failed,
            'skipped'    => $skipped,
        ], $bytesBefore, $bytesAfter, $startedAt, $t0, $newMissingLogged);

        $this->info(sprintf(
            "HOÀN TẤT TỐI ƯU %s: Đã tối ưu=%d | Đã chuẩn=%d | Thiếu file=%d | Lỗi=%d | Bỏ qua lỗi cũ=%d | Còn > ngưỡng=%d | Lớn nhất=%.1fKB | Trước=%.2fMB -> Sau=%.2fMB (Tiết kiệm %.2fMB / %.1f%%)",
            $modeLabel,
            $optimized,
            $alreadyOk,
            $missing,
            $failed,
            $skipped,
            $remainingEst,
            $largestKb,
            $bytesBefore / 1048576,
            $bytesAfter / 1048576,
            $savedBytes / 1048576,
            $savedPct
        ));

        return $failed > 0 ? 1 : 0;
    }

    /**
     * Tối ưu ảnh tĩnh trong public/templates/laptopre/assets/images/ giữ nguyên tên tệp & định dạng.
     */
    protected function optimizeTemplatesScope(
        ImageUploadService $imageService,
        int $maxKb,
        int $limit,
        bool $dryRun,
        bool $retryFailed = false,
        array $knownIssues = [],
        $startedAt = null,
        $t0 = null
    ) {
        $dir = public_path('templates/laptopre/assets/images');
        if (!is_dir($dir)) {
            $this->warn('Không tìm thấy thư mục: ' . $dir);
            return 0;
        }
        $tplMaxKb = max(250, $maxKb);
        $tplMaxBytes = $tplMaxKb * 1024;
        $optimized = 0;
        $alreadyOk = 0;
        $failed = 0;
        $skipped = 0;
        $bytesBefore = 0;
        $bytesAfter = 0;
        $publicRoot = str_replace('\\', '/', public_path()) . '/';
        $candidates = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $fileInfo) {
            if (!$fileInfo->isFile()) {
                continue;
            }
            $ext = strtolower($fileInfo->getExtension());
            if ($ext === 'jpeg') {
                $ext = 'jpg';
            }
            if (!in_array($ext, ['jpg', 'png', 'webp'], true)) {
                continue;
            }
            $abs = str_replace('\\', '/', $fileInfo->getPathname());
            $relPublic = str_replace($publicRoot, '', $abs);
            // Không bao giờ tự nén các thư mục chứa banner đầu trang / trang chủ / chiến dịch
            if (preg_match('#/(banners|trang-chu|bts|gigabyte|xmas|mob-menu)/#i', '/' . $relPublic)) {
                $alreadyOk++;
                continue;
            }
            $size = (int) $fileInfo->getSize();
            if ($size <= $tplMaxBytes) {
                $alreadyOk++;
                continue;
            }

            $relHash = sha1($relPublic);
            if (isset($knownIssues[$relHash]) && in_array($knownIssues[$relHash], ['failed', 'stable'], true) && !$retryFailed) {
                $skipped++;
                continue;
            }

            $candidates[] = [
                'abs'       => $abs,
                'relPublic' => $relPublic,
                'ext'       => $ext,
                'size'      => $size,
                'hash'      => $relHash,
            ];
        }

        usort($candidates, function ($a, $b) {
            return $b['size'] <=> $a['size'];
        });

        $this->candidatesTotal = count($candidates);
        $this->largestBytes    = $this->candidatesTotal > 0 ? $candidates[0]['size'] : 0;
        $largestKb = round($this->largestBytes / 1024, 1);
        $this->info("Ứng viên > {$tplMaxKb}KB: {$this->candidatesTotal} | Lớn nhất: {$largestKb} KB");

        foreach ($candidates as $cand) {
            if ($optimized >= $limit) {
                break;
            }
            $abs       = $cand['abs'];
            $relPublic = $cand['relPublic'];
            $ext       = $cand['ext'];
            $size      = $cand['size'];

            $res = $imageService->optimizeFileOnDisk($abs, [
                'profile'       => 'banner',
                'max_kb'        => $tplMaxKb,
                'dry_run'       => $dryRun,
                'force_ext'     => $ext,
                'target_dir'    => dirname($abs),
                'target_stem'   => pathinfo($abs, PATHINFO_FILENAME),
                'delete_source' => false,
            ]);
            if (empty($res['ok'])) {
                $failed++;
                $this->logItem([
                    'status'     => 'failed',
                    'table_name' => 'templates',
                    'profile'    => 'banner',
                    'old_path'   => $relPublic,
                    'old_size'   => $size,
                    'new_size'   => 0,
                    'reason'     => (string) ($res['reason'] ?? 'unknown'),
                ]);
                continue;
            }
            if (empty($res['changed'])) {
                $reason = (string) ($res['reason'] ?? '');
                if ($reason === 'no_gain' || $size > $tplMaxBytes) {
                    $this->logItem([
                        'status'     => 'stable',
                        'table_name' => 'templates',
                        'profile'    => 'banner',
                        'old_path'   => $relPublic,
                        'old_size'   => $size,
                        'new_size'   => $size,
                        'reason'     => ($reason === 'no_gain') ? 'no_gain' : 'already_optimized_above_target',
                    ]);
                }
                $alreadyOk++;
                continue;
            }
            $oldSize = (int) ($res['old_size'] ?? $size);
            $newSize = (int) ($res['new_size'] ?? $size);
            $bytesBefore += $oldSize;
            $bytesAfter  += $newSize;
            if ($dryRun && $optimized < 20) {
                $this->line(sprintf('  [DRY][tpl] %s (%.1fKB)', $relPublic, $size / 1024));
            }
            $finalStatus = $dryRun ? 'dry' : ($newSize > $tplMaxBytes ? 'stable' : 'optimized');
            $finalReason = $dryRun
                ? (string) ($res['reason'] ?? 'dry_run_would_optimize')
                : ($finalStatus === 'stable'
                    ? ('above_target_after_encode: ' . round($newSize / 1024, 1) . 'KB')
                    : (string) ($res['reason'] ?? 'optimized'));

            $this->logItem([
                'status'     => $finalStatus,
                'table_name' => 'templates',
                'profile'    => 'banner',
                'old_path'   => $relPublic,
                'new_path'   => $relPublic,
                'old_size'   => $oldSize,
                'new_size'   => $newSize,
                'reason'     => $finalReason,
            ]);
            $optimized++;
        }

        $this->recordRun('templates', $dryRun, [
            'optimized'  => $optimized,
            'already_ok' => $alreadyOk,
            'missing'    => 0,
            'failed'     => $failed,
            'skipped'    => $skipped,
        ], $bytesBefore, $bytesAfter, $startedAt ?: now(), $t0 ?: microtime(true), 0);

        $savedPct = $bytesBefore > 0 ? round((max(0, $bytesBefore - $bytesAfter) / $bytesBefore) * 100, 1) : 0;
        $this->info(sprintf('TEMPLATE IMAGES: tối ưu=%d | chuẩn=%d | lỗi=%d | bỏ qua lỗi cũ=%d | còn > ngưỡng=%d | tiết kiệm %.1f%%', $optimized, $alreadyOk, $failed, $skipped, max(0, $this->candidatesTotal - $optimized), $savedPct));
        return $failed > 0 ? 1 : 0;
    }

    /**
     * Nạp danh sách hash ảnh lỗi/thiếu file (7 ngày) hoặc ổn định không nén thêm được (30 ngày).
     */
    protected function loadKnownIssues(): array
    {
        if (!$this->logEnabled) {
            return [];
        }
        try {
            $rows = DB::table('media_optimize_logs')
                ->select('old_path_hash', 'new_path', 'status', 'created_at')
                ->where('created_at', '>=', now()->subDays(30))
                ->whereIn('status', ['failed', 'missing', 'optimized', 'stable'])
                ->orderBy('id', 'asc')
                ->get();

            $cutoff7d = now()->subDays(7)->timestamp;
            $latest = [];
            foreach ($rows as $r) {
                $ts = $r->created_at ? strtotime((string) $r->created_at) : 0;
                if (in_array($r->status, ['failed', 'missing'], true) && $ts < $cutoff7d) {
                    continue;
                }
                $latest[$r->old_path_hash] = $r->status;
                if ($r->status === 'stable' && !empty($r->new_path)) {
                    $latest[sha1((string) $r->new_path)] = 'stable';
                }
            }
            return array_filter($latest, function ($st) {
                return in_array($st, ['failed', 'missing', 'stable'], true);
            });
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Ghi nhận nhật ký chi tiết cho từng ảnh được xử lý.
     */
    protected function logItem(array $data): void
    {
        if (!$this->logEnabled) {
            return;
        }
        try {
            $oldPath = (string) ($data['old_path'] ?? '');
            DB::table('media_optimize_logs')->insert([
                'run_id'        => $this->runId,
                'source'        => $this->source,
                'status'        => (string) ($data['status'] ?? 'optimized'),
                'table_name'    => $data['table_name'] ?? null,
                'column_name'   => $data['column_name'] ?? null,
                'record_id'     => $data['record_id'] ?? null,
                'profile'       => $data['profile'] ?? null,
                'old_path'      => mb_substr($oldPath, 0, 500),
                'old_path_hash' => sha1($oldPath),
                'new_path'      => isset($data['new_path']) ? mb_substr((string) $data['new_path'], 0, 500) : null,
                'old_size'      => (int) ($data['old_size'] ?? 0),
                'new_size'      => (int) ($data['new_size'] ?? 0),
                'reason'        => isset($data['reason']) ? mb_substr((string) $data['reason'], 0, 255) : null,
                'created_at'    => now(),
            ]);
        } catch (\Throwable $e) {
            // Không làm gián đoạn cron nén ảnh nếu lỗi ghi log
        }
    }

    /**
     * Lưu lịch sử lượt chạy và tự động dọn log quá hạn.
     */
    protected function recordRun($scope, $dryRun, array $counts, $bytesBefore, $bytesAfter, $startedAt, $t0, $newMissingLogged = 0): void
    {
        if (!$this->logEnabled) {
            return;
        }
        try {
            $shouldRecord = ($this->source !== 'cron')
                || (($counts['optimized'] ?? 0) + ($counts['failed'] ?? 0) > 0)
                || ($newMissingLogged > 0);

            if (!$shouldRecord && $this->source === 'cron') {
                $lastCron = DB::table('media_optimize_runs')
                    ->where('source', 'cron')
                    ->orderBy('id', 'desc')
                    ->value('created_at');
                if (!$lastCron || strtotime((string) $lastCron) < time() - 3600) {
                    $shouldRecord = true;
                }
            }

            if ($shouldRecord) {
                if ($this->hasBacklogCols === null) {
                    $this->hasBacklogCols = Schema::hasColumn('media_optimize_runs', 'candidates')
                        && Schema::hasColumn('media_optimize_runs', 'largest_bytes');
                }
                $row = [
                    'run_id'       => $this->runId,
                    'source'       => $this->source,
                    'scope'        => mb_substr((string) $scope, 0, 20),
                    'dry_run'      => $dryRun ? 1 : 0,
                    'optimized'    => (int) ($counts['optimized'] ?? 0),
                    'already_ok'   => (int) ($counts['already_ok'] ?? 0),
                    'missing'      => (int) ($counts['missing'] ?? 0),
                    'failed'       => (int) ($counts['failed'] ?? 0),
                    'skipped'      => (int) ($counts['skipped'] ?? 0),
                    'bytes_before' => (int) $bytesBefore,
                    'bytes_after'  => (int) $bytesAfter,
                    'duration_ms'  => (int) round((microtime(true) - $t0) * 1000),
                    'started_at'   => $startedAt,
                    'created_at'   => now(),
                ];
                if ($this->hasBacklogCols) {
                    $row['candidates']    = $this->candidatesTotal;
                    $row['largest_bytes'] = $this->largestBytes;
                }
                DB::table('media_optimize_runs')->insert($row);
            }

            DB::table('media_optimize_logs')
                ->where('status', '!=', 'dry')
                ->where('created_at', '<', now()->subDays(90))
                ->delete();

            DB::table('media_optimize_runs')
                ->where('created_at', '<', now()->subDays(60))
                ->delete();
        } catch (\Throwable $e) {
        }
    }

    protected function replacePathAcrossAllTables($oldRel, $newRel)
    {
        foreach ($this->allSyncColumns as $spec) {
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
