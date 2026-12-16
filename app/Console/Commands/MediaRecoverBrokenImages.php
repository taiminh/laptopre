<?php

namespace App\Console\Commands;

use App\Services\ImageUploadService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MediaRecoverBrokenImages extends Command
{
    protected $signature = 'media:recover-broken-images
                            {--fix : Cập nhật DB sang tệp ảnh thay thế hợp lệ tìm được trên ổ đĩa}
                            {--clear-cache : Xóa toàn bộ cache trang chủ, danh mục và menu sau khi chạy}';

    protected $description = 'Quét toàn bộ bảng DB để phát hiện đường dẫn ảnh 404 và tự động khôi phục từ file đổi đuôi, resize/ hoặc bản ghi trùng khóa';

    protected $targets = [
        ['table' => 'products',          'col' => 'picture',        'has_prefix' => false],
        ['table' => 'products',          'col' => 'resize_picture', 'has_prefix' => false, 'base_sub' => 'resize/'],
        ['table' => 'color_pictures',    'col' => 'url',            'has_prefix' => false],
        ['table' => 'category_pictures', 'col' => 'url',            'has_prefix' => false],
        ['table' => 'categories',        'col' => 'image',          'has_prefix' => false],
        ['table' => 'categories',        'col' => 'image_cate',     'has_prefix' => false],
        ['table' => 'categories',        'col' => 'image_logo',     'has_prefix' => false],
        ['table' => 'blogs',             'col' => 'picture',        'has_prefix' => false],
        ['table' => 'category_blogs',    'col' => 'banner',         'has_prefix' => false],
        ['table' => 'gifts',             'col' => 'icon',           'has_prefix' => false],
        ['table' => 'promotions',        'col' => 'icon',           'has_prefix' => false],
        ['table' => 'policies',          'col' => 'icon',           'has_prefix' => false],
        ['table' => 'branch_markets',    'col' => 'image',          'has_prefix' => false],
        ['table' => 'branch_markets',    'col' => 'icon',           'has_prefix' => false],
        ['table' => 'branches',          'col' => 'image',          'has_prefix' => false],
        ['table' => 'branches',          'col' => 'icon',           'has_prefix' => false],
        ['table' => 'campaigns',         'col' => 'banner_pc',      'has_prefix' => false],
        ['table' => 'campaigns',         'col' => 'banner_mobile',  'has_prefix' => false],
        ['table' => 'configs',           'col' => 'gift_image',     'has_prefix' => false],
        ['table' => 'reviews',           'col' => 'picture',        'has_prefix' => false],
        ['table' => 'parameters',        'col' => 'icon',           'has_prefix' => false],
        ['table' => 'warranty_brands',   'col' => 'logo_url',       'has_prefix' => false],
        ['table' => 'banners',           'col' => 'first_banner1',  'has_prefix' => false],
        ['table' => 'banners',           'col' => 'first_banner2',  'has_prefix' => false],
        ['table' => 'banners',           'col' => 'first_banner3',  'has_prefix' => false],
        ['table' => 'banners',           'col' => 'first_banner4',  'has_prefix' => false],
        ['table' => 'banners',           'col' => 'second_banner1', 'has_prefix' => false],
        ['table' => 'banners',           'col' => 'second_banner2', 'has_prefix' => false],
        ['table' => 'banners',           'col' => 'second_banner3', 'has_prefix' => false],
        ['table' => 'banners',           'col' => 'third_banner1',  'has_prefix' => false],
        ['table' => 'banners',           'col' => 'third_banner2',  'has_prefix' => false],
        ['table' => 'settings',          'col' => 'value',          'has_prefix' => true],
        ['table' => 'settings',          'col' => 'value_en',       'has_prefix' => true],
    ];

    protected $folderIndex = [];

    public function handle(ImageUploadService $imageService)
    {
        $doFix      = (bool) $this->option('fix');
        $clearCache = (bool) $this->option('clear-cache');
        $uploadRoot = $imageService->uploadRoot();

        $this->info('=== MEDIA RECOVER BROKEN IMAGES ' . ($doFix ? '[CHẾ ĐỘ GHI DB]' : '[KIỂM TRA - DRY RUN]') . ' ===');

        $okCount = 0;
        $recovered = 0;
        $dupSettingsFixed = 0;
        $stillMissing = 0;
        $hasLogsTable = Schema::hasTable('media_optimize_logs');

        // Thu thập bản ghi settings còn sống theo key để phục hồi key trùng bị chết ảnh (vd: header_banner_2)
        $liveSettingsByKey = [];
        if (Schema::hasTable('settings')) {
            foreach (DB::table('settings')->select('id', 'key', 'value')->orderBy('id', 'desc')->get() as $st) {
                $val = trim((string) $st->value);
                if ($val === '' || (strpos($val, '/upload/') !== 0 && strpos($val, 'upload/') !== 0)) {
                    continue;
                }
                $rel = $imageService->normalizeRelativePath($val);
                if ($rel !== '' && is_file($uploadRoot . '/' . $rel) && !isset($liveSettingsByKey[$st->key])) {
                    $liveSettingsByKey[$st->key] = '/upload/' . $rel;
                }
            }
        }

        foreach ($this->targets as $spec) {
            $table   = $spec['table'];
            $col     = $spec['col'];
            $isPrefixed = $spec['has_prefix'];
            $baseSub = $spec['base_sub'] ?? '';

            if (!Schema::hasTable($table) || !Schema::hasColumn($table, $col)) {
                continue;
            }

            $selectCols = ($table === 'settings') ? ['id', 'key', $col] : ['id', $col];
            $query = DB::table($table)->select($selectCols)->whereNotNull($col)->where($col, '!=', '');
            if ($table === 'settings') {
                $query->where(function ($q) use ($col) {
                    $q->where($col, 'like', '/upload/%')->orWhere($col, 'like', 'upload/%');
                });
            }

            $rows = $query->orderBy('id', 'asc')->get();
            foreach ($rows as $row) {
                $raw = trim((string) $row->{$col});
                if (
                    $raw === ''
                    || preg_match('#^(https?:)?//#i', $raw)
                    || strpos($raw, '/templates/') === 0
                    || strpos($raw, 'templates/') === 0
                    || strpos($raw, '/storage/') === 0
                    || strpos($raw, 'storage/') === 0
                    || strpos($raw, '<') === 0
                    || strpos($raw, 'fa-') !== false
                ) {
                    continue;
                }

                $rel = $imageService->normalizeRelativePath($raw);
                if ($rel === '') {
                    continue;
                }

                // Đối với cột lưu đường dẫn tương đối bên trong upload/resize/ (vd: products.resize_picture)
                $diskSubRel = $baseSub . $rel;
                if (is_file($uploadRoot . '/' . $diskSubRel)) {
                    $okCount++;
                    continue;
                }

                // Thử tìm ảnh thay thế (trong cùng gốc baseSub)
                $newRel = $this->findRecoveryRelativePath($rel, $uploadRoot, $hasLogsTable, $baseSub);

                if ($newRel !== null && is_file($uploadRoot . '/' . $baseSub . $newRel)) {
                    $dbVal = $isPrefixed ? ('/upload/' . $newRel) : $newRel;
                    $this->line(sprintf('[KHÔI PHỤC] %s#%d (%s): %s => %s', $table, $row->id, $col, $rel, $dbVal));
                    if ($doFix) {
                        DB::table($table)->where('id', $row->id)->update([$col => $dbVal]);
                    }
                    $recovered++;
                    continue;
                }

                // Nếu là bảng settings bị trùng key mà bản ghi khác cùng key có file sống
                if ($table === 'settings' && $col === 'value' && isset($liveSettingsByKey[$row->key])) {
                    $liveVal = $liveSettingsByKey[$row->key];
                    $this->line(sprintf('[SETTINGS TRÙNG KEY] settings#%d [%s]: %s => %s', $row->id, $row->key, $raw, $liveVal));
                    if ($doFix) {
                        DB::table('settings')->where('id', $row->id)->update([$col => $liveVal]);
                    }
                    $dupSettingsFixed++;
                    continue;
                }

                $stillMissing++;
                if ($stillMissing <= 40) {
                    $this->warn(sprintf('[THIẾU FILE] %s#%d (%s): %s', $table, $row->id, $col, $raw));
                }
            }
        }

        if (($doFix && ($recovered > 0 || $dupSettingsFixed > 0)) || $clearCache) {
            self::flushFrontendCaches();
            $this->info('Đã làm mới cache giao diện người dùng (trang chủ, menu, thương hiệu, upsale).');
        }

        $this->info(sprintf(
            'TỔNG KẾT: Hợp lệ=%d | Khôi phục đường dẫn=%d | Settings trùng key=%d | Còn thiếu trên đĩa=%d',
            $okCount,
            $recovered,
            $dupSettingsFixed,
            $stillMissing
        ));

        return 0;
    }

    protected function findRecoveryRelativePath($rel, $uploadRoot, $hasLogsTable, $baseSub = '')
    {
        $searchRoot = rtrim($uploadRoot . '/' . $baseSub, '/');
        $dir = dirname($rel);
        $base = basename($rel);
        $dirPrefix = ($dir !== '.' && $dir !== '') ? ($dir . '/') : '';

        // 1. Chuẩn hóa tên file thiếu dấu chấm hoặc đổi đuôi cùng stem
        $stem = preg_replace('/\.(jpe?g|png|webp|gif|svg|ico)$/i', '', $base);
        if ($stem === $base) {
            $stem = preg_replace('/(jpe?g|png|webp|gif)$/i', '', $base);
        }

        if ($stem !== '') {
            foreach (['webp', 'jpg', 'jpeg', 'png', 'gif'] as $ext) {
                $cand = $dirPrefix . $stem . '.' . $ext;
                if (is_file($searchRoot . '/' . $cand)) {
                    return $cand;
                }
            }
        }

        // 2. Quét trong các thư mục đánh số sharded ({folder}/{1..N}/...) hoặc thư mục gốc
        if ($match = $this->findInFolderIndex($searchRoot, $rel)) {
            return $match;
        }

        // 3. Tra bảng media_optimize_logs
        if ($hasLogsTable && $baseSub === '') {
            try {
                $logged = DB::table('media_optimize_logs')
                    ->where('old_path_hash', sha1($rel))
                    ->whereNotNull('new_path')
                    ->where('new_path', '!=', '')
                    ->whereIn('status', ['optimized', 'stable'])
                    ->orderBy('id', 'desc')
                    ->value('new_path');
                if ($logged) {
                    $loggedRel = ltrim((string) $logged, '/');
                    if (is_file($uploadRoot . '/' . $loggedRel)) {
                        return $loggedRel;
                    }
                    if ($match = $this->findInFolderIndex($uploadRoot, $loggedRel)) {
                        return $match;
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        // 4. Kiểm tra bản sao trong upload/resize/ (chỉ phục hồi nếu bản resize đủ nét >= 15KB để tránh thay ảnh chính bằng thumbnail nhỏ)
        if ($baseSub === '' && strpos($rel, 'resize/') !== 0) {
            $resizeExact = 'resize/' . $rel;
            if (is_file($uploadRoot . '/' . $resizeExact) && (int) @filesize($uploadRoot . '/' . $resizeExact) >= 15360) {
                return $resizeExact;
            }
            if ($stem !== '') {
                foreach (['webp', 'jpg', 'jpeg', 'png'] as $ext) {
                    $cand = 'resize/' . $dirPrefix . $stem . '.' . $ext;
                    if (is_file($uploadRoot . '/' . $cand) && (int) @filesize($uploadRoot . '/' . $cand) >= 15360) {
                        return $cand;
                    }
                }
            }
            if ($match = $this->findInFolderIndex($uploadRoot . '/resize', $rel)) {
                if ((int) @filesize($uploadRoot . '/resize/' . $match) >= 15360) {
                    return 'resize/' . $match;
                }
            }
        }

        return null;
    }

    protected function findInFolderIndex($searchRoot, $rel)
    {
        $parts = explode('/', ltrim((string) $rel, '/'));
        $baseFolder = $parts[0] ?? '';
        $fileName = end($parts);
        if ($baseFolder === '' || !$fileName) {
            return null;
        }

        $index = $this->buildFolderIndex($searchRoot, $baseFolder);
        $fileLower = strtolower($fileName);
        if (isset($index['by_name'][$fileLower])) {
            return $index['by_name'][$fileLower];
        }

        $stem = preg_replace('/\.(jpe?g|png|webp|gif|svg|ico)$/i', '', $fileName);
        if ($stem === $fileName) {
            $stem = preg_replace('/(jpe?g|png|webp|gif)$/i', '', $fileName);
        }
        $stemLower = strtolower((string) $stem);
        if ($stemLower !== '' && isset($index['by_stem'][$stemLower])) {
            return $index['by_stem'][$stemLower];
        }

        return null;
    }

    protected function buildFolderIndex($searchRoot, $baseFolder)
    {
        $searchRoot = rtrim(str_replace('\\', '/', $searchRoot), '/');
        $cacheKey = $searchRoot . '::' . $baseFolder;
        if (isset($this->folderIndex[$cacheKey])) {
            return $this->folderIndex[$cacheKey];
        }

        $byName = [];
        $byStem = [];
        $stemScore = [];
        $dirAbs = $searchRoot . '/' . $baseFolder;

        if (is_dir($dirAbs)) {
            $prioMap = ['webp' => 6, 'jpg' => 5, 'jpeg' => 4, 'png' => 3, 'gif' => 2];

            $registerFile = function ($relPath, $fn) use (&$byName, &$byStem, &$stemScore, $prioMap) {
                $fnLower = strtolower($fn);
                if (!isset($byName[$fnLower])) {
                    $byName[$fnLower] = $relPath;
                }
                $ext = strtolower(pathinfo($fn, PATHINFO_EXTENSION));
                $stem = preg_replace('/\.(jpe?g|png|webp|gif|svg|ico)$/i', '', $fn);
                if ($stem === $fn) {
                    $stem = preg_replace('/(jpe?g|png|webp|gif)$/i', '', $fn);
                }
                $stemLower = strtolower((string) $stem);
                if ($stemLower === '') {
                    return;
                }
                $score = $prioMap[$ext] ?? ($ext !== '' ? 1 : 0);
                if (!isset($stemScore[$stemLower]) || $score > $stemScore[$stemLower]) {
                    $stemScore[$stemLower] = $score;
                    $byStem[$stemLower] = $relPath;
                }
            };

            // Quét thư mục phẳng gốc
            $entries = @scandir($dirAbs) ?: [];
            $buckets = [];
            foreach ($entries as $entry) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }
                $full = $dirAbs . '/' . $entry;
                if (is_file($full)) {
                    $registerFile($baseFolder . '/' . $entry, $entry);
                } elseif (is_dir($full) && ctype_digit($entry)) {
                    $buckets[] = $entry;
                }
            }

            // Quét các thư mục con đánh số 1..N (mới nhất trước)
            rsort($buckets, SORT_NUMERIC);
            foreach ($buckets as $b) {
                $bDir = $dirAbs . '/' . $b;
                $bEntries = @scandir($bDir) ?: [];
                foreach ($bEntries as $be) {
                    if ($be === '.' || $be === '..') {
                        continue;
                    }
                    if (is_file($bDir . '/' . $be)) {
                        $registerFile($baseFolder . '/' . $b . '/' . $be, $be);
                    }
                }
            }
        }

        return $this->folderIndex[$cacheKey] = ['by_name' => $byName, 'by_stem' => $byStem];
    }

    public static function flushFrontendCaches(): void
    {
        $keys = [
            'home_page_sections_v2_vi',
            'home_page_sections_v2_en',
            'home_page_sections_v3_vi',
            'home_page_sections_v3_en',
            'home_page_sections_v4_vi',
            'home_page_sections_v4_en',
            'home_page_sections_v8_vi',
            'home_page_sections_v8_en',
            'mob_drawer_panes_v3_vi',
            'mob_drawer_panes_v3_en',
            'mobile_cat_sample_thumbs_v1',
            'i18n:brand_logo_registry_v1',
            'active_upsales_with_config',
            'all_branch_markets_vi',
            'all_branch_markets_en',
            'branch_markets_vi',
            'branch_markets_en',
            'laptop_brands_vi',
            'laptop_brands_en',
            'i18n:vi:header_menus',
            'i18n:en:header_menus',
            'i18n:vi:header_menus_v3',
            'i18n:en:header_menus_v3',
            'setting_header_v1',
            'setting_header_banner_2_live_v1',
        ];
        foreach ($keys as $k) {
            try {
                Cache::forget($k);
            } catch (\Throwable $e) {
            }
        }
        try {
            if (class_exists(\App\Support\CategoryVisibility::class)) {
                \App\Support\CategoryVisibility::flushCache();
            }
        } catch (\Throwable $e) {
        }
    }
}
