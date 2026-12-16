<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Model\Language;
use App\Model\TranslationGlossary;
use App\Model\TranslationJob;
use App\Model\UiTranslation;
use App\Services\AiTranslationService;
use App\Services\LanguageService;
use App\Services\UiTranslationCompiler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class TranslationController extends Controller
{
    /* =====================================================================
       1. QUẢN LÝ CÂU CHỮ NGOÀI VIEW BLADE (/admin/translations/ui)
       ===================================================================== */
    public function uiIndex(Request $request)
    {
        $languages = LanguageService::all();
        $defaultLocale = LanguageService::defaultCode();
        $targetLocale = (string) $request->query('locale', 'en');
        if ($targetLocale === $defaultLocale) {
            $firstOther = $languages->first(function ($l) use ($defaultLocale) {
                return $l->code !== $defaultLocale;
            });
            $targetLocale = $firstOther ? $firstOther->code : 'en';
        }

        $groupFilter  = trim((string) $request->query('group', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $keyword      = trim((string) $request->query('keyword', ''));

        // Lấy danh sách tất cả các nhóm key
        $groups = UiTranslation::select('group')->distinct()->orderBy('group')->pluck('group');

        // Lấy danh sách key gốc (locale mặc định)
        $baseQuery = UiTranslation::where('locale', $defaultLocale);
        if ($groupFilter !== '') {
            $baseQuery->where('group', $groupFilter);
        }
        $baseRows = $baseQuery->orderBy('group')->orderBy('key')->get();

        // Map bản dịch của ngôn ngữ đích
        $targetRows = UiTranslation::where('locale', $targetLocale)
            ->when($groupFilter !== '', function ($q) use ($groupFilter) {
                $q->where('group', $groupFilter);
            })
            ->get()
            ->keyBy(function ($item) {
                return $item->group . '.' . $item->key;
            });

        $items = [];
        $stats = ['total' => 0, 'translated' => 0, 'missing' => 0, 'locked' => 0];

        foreach ($baseRows as $row) {
            $fullKey = $row->group . '.' . $row->key;
            $target = $targetRows->get($fullKey);
            $targetVal = $target ? (string) $target->value : '';
            $isTranslated = trim($targetVal) !== '';
            $isLocked = $target ? (bool) $target->is_locked : false;
            $isAi = $target ? (bool) $target->is_ai_generated : false;

            $stats['total']++;
            if ($isTranslated) {
                $stats['translated']++;
            } else {
                $stats['missing']++;
            }
            if ($isLocked) {
                $stats['locked']++;
            }

            // Lọc theo trạng thái
            if ($statusFilter === 'missing' && $isTranslated) {
                continue;
            }
            if ($statusFilter === 'translated' && !$isTranslated) {
                continue;
            }
            if ($statusFilter === 'ai' && !$isAi) {
                continue;
            }
            if ($statusFilter === 'locked' && !$isLocked) {
                continue;
            }

            // Lọc theo từ khóa (khớp key, bản VI hoặc bản dịch)
            if ($keyword !== '') {
                $haystack = mb_strtolower($fullKey . ' ' . $row->value . ' ' . $targetVal);
                if (mb_strpos($haystack, mb_strtolower($keyword)) === false) {
                    continue;
                }
            }

            $items[] = (object) [
                'group'           => $row->group,
                'key'             => $row->key,
                'vi_value'        => (string) $row->value,
                'target_value'    => $targetVal,
                'is_translated'   => $isTranslated,
                'is_ai_generated' => $isAi,
                'is_locked'       => $isLocked,
                'updated_at'      => $target ? $target->updated_at : null,
            ];
        }

        return view('admin.translation.ui', compact(
            'languages', 'defaultLocale', 'targetLocale', 'groups',
            'groupFilter', 'statusFilter', 'keyword', 'items', 'stats'
        ));
    }

    /**
     * AJAX: Lưu nhanh 1 dòng dịch UI và tự động biên dịch ra file PHP tĩnh (OPcache)
     */
    public function uiSave(Request $request, UiTranslationCompiler $compiler)
    {
        $request->validate([
            'group'  => 'required|string|max:64',
            'key'    => 'required|string|max:120',
            'locale' => 'required|string|max:10',
            'value'  => 'nullable|string',
        ]);

        $group  = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $request->input('group'));
        $key    = preg_replace('/[^a-zA-Z0-9_.-]/', '', (string) $request->input('key'));
        $locale = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $request->input('locale'));
        $value  = (string) $request->input('value', '');

        $row = UiTranslation::updateOrCreate(
            ['group' => $group, 'key' => $key, 'locale' => $locale],
            [
                'value'           => $value,
                'is_ai_generated' => false,
                'is_locked'       => $request->has('is_locked') ? (bool) $request->input('is_locked') : true,
                'updated_by'      => Auth::id(),
            ]
        );

        // Nếu sửa cả bản VI
        if ($request->filled('vi_value') && $locale !== LanguageService::defaultCode()) {
            UiTranslation::updateOrCreate(
                ['group' => $group, 'key' => $key, 'locale' => LanguageService::defaultCode()],
                ['value' => (string) $request->input('vi_value'), 'updated_by' => Auth::id()]
            );
            $compiler->compile(LanguageService::defaultCode(), $group);
        }

        // Biên dịch ngay ra file resources/lang/{locale}/{group}.php (atomic write)
        $compiler->compile($locale, $group);

        return response()->json([
            'success' => true,
            'message' => "Đã lưu & xuất bản {$group}.{$key} ({$locale}) thành công!",
            'row'     => $row,
        ]);
    }

    /**
     * Thêm mới 1 cặp key câu chữ từ Admin
     */
    public function uiStore(Request $request, UiTranslationCompiler $compiler)
    {
        $request->validate([
            'group'        => 'required|string|max:64',
            'key'          => 'required|string|max:120',
            'vi_value'     => 'required|string',
            'target_locale'=> 'required|string|max:10',
            'target_value' => 'nullable|string',
        ]);

        $group        = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $request->input('group'));
        $key          = preg_replace('/[^a-zA-Z0-9_.-]/', '', (string) $request->input('key'));
        $targetLocale = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $request->input('target_locale'));
        $defaultLoc   = LanguageService::defaultCode();

        UiTranslation::updateOrCreate(
            ['group' => $group, 'key' => $key, 'locale' => $defaultLoc],
            ['value' => $request->input('vi_value'), 'updated_by' => Auth::id()]
        );

        if ($request->filled('target_value')) {
            UiTranslation::updateOrCreate(
                ['group' => $group, 'key' => $key, 'locale' => $targetLocale],
                [
                    'value'           => $request->input('target_value'),
                    'is_ai_generated' => false,
                    'is_locked'       => true,
                    'updated_by'      => Auth::id(),
                ]
            );
        }

        $compiler->compile(null, $group);

        return redirect()->back()->with('success', "Đã thêm key {$group}.{$key} và xuất bản ra file lang!");
    }

    /**
     * Xuất bản thủ công toàn bộ UI translations ra resources/lang/{locale}/*.php
     */
    public function uiCompile(UiTranslationCompiler $compiler)
    {
        $res = $compiler->compile();
        return redirect()->back()->with('success', 'Đã biên dịch & xuất bản ' . $res['count'] . ' file ngôn ngữ PHP tĩnh (OPcache)! ');
    }

    /**
     * Quét toàn bộ file Blade để nạp các key ui()/__() mới vào bảng quản trị
     */
    public function uiScan()
    {
        Artisan::call('i18n:scan-blade');
        $out = trim(Artisan::output());
        return redirect()->back()->with('success', $out ?: 'Đã quét xong các tệp Blade!');
    }

    /**
     * Dùng AI dịch tự động các key UI còn thiếu cho 1 ngôn ngữ
     */
    public function uiAiTranslate(Request $request, AiTranslationService $ai, UiTranslationCompiler $compiler)
    {
        $targetLocale = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $request->input('locale', 'en'));
        $groupFilter  = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $request->input('group', ''));
        $defaultLoc   = LanguageService::defaultCode();

        $baseQuery = UiTranslation::where('locale', $defaultLoc);
        if ($groupFilter !== '') {
            $baseQuery->where('group', $groupFilter);
        }
        $baseRows = $baseQuery->get();

        $existingKeys = UiTranslation::where('locale', $targetLocale)
            ->whereNotNull('value')
            ->where('value', '!=', '')
            ->get()
            ->map(function ($r) {
                return $r->group . '.' . $r->key;
            })
            ->flip();

        $toTranslate = [];
        foreach ($baseRows as $r) {
            $fk = $r->group . '.' . $r->key;
            if (!$existingKeys->has($fk) && trim((string) $r->value) !== '') {
                $toTranslate[$fk] = (string) $r->value;
            }
            if (count($toTranslate) >= 60) {
                break; // Tối đa 60 key/lượt bấm để phản hồi nhanh
            }
        }

        if (empty($toTranslate)) {
            return response()->json(['success' => true, 'translated' => 0, 'message' => 'Tất cả câu chữ đã được dịch đầy đủ!']);
        }

        $res = $ai->translateJsonMap($toTranslate, $targetLocale, 'Website storefront UI labels, buttons, menus');
        if (!$res['success']) {
            return response()->json(['success' => false, 'message' => 'Lỗi AI: ' . $res['error']], 500);
        }

        $saved = 0;
        foreach ($res['data'] as $fk => $val) {
            if (!is_string($val) || trim($val) === '' || strpos($fk, '.') === false) {
                continue;
            }
            [$grp, $k] = explode('.', $fk, 2);
            $existing = UiTranslation::where('group', $grp)->where('key', $k)->where('locale', $targetLocale)->first();
            if ($existing && $existing->is_locked) {
                continue;
            }
            UiTranslation::updateOrCreate(
                ['group' => $grp, 'key' => $k, 'locale' => $targetLocale],
                [
                    'value'           => $val,
                    'is_ai_generated' => true,
                    'is_locked'       => false,
                    'updated_by'      => Auth::id(),
                ]
            );
            $saved++;
        }

        $compiler->compile($targetLocale);

        return response()->json([
            'success'    => true,
            'translated' => $saved,
            'message'    => "AI đã dịch & xuất bản {$saved} câu chữ sang {$targetLocale}!",
        ]);
    }

    /**
     * Xuất toàn bộ câu chữ UI ra Excel (.xlsx) cho Marketing/Content biên tập hàng loạt
     */
    public function uiExportExcel(Request $request)
    {
        $targetLocale = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $request->query('locale', 'en'));
        $defaultLoc   = LanguageService::defaultCode();

        $baseRows = UiTranslation::where('locale', $defaultLoc)->orderBy('group')->orderBy('key')->get();
        $targetMap = UiTranslation::where('locale', $targetLocale)->get()->keyBy(function ($r) {
            return $r->group . '.' . $r->key;
        });

        $spreadsheet = new Spreadsheet();
        $ws = $spreadsheet->getActiveSheet();
        $ws->setTitle('UI_' . strtoupper($targetLocale));
        $ws->fromArray(['Group', 'Key', 'Vietnamese (VI)', 'Translation (' . strtoupper($targetLocale) . ')'], null, 'A1');

        $rowIdx = 2;
        foreach ($baseRows as $r) {
            $t = $targetMap->get($r->group . '.' . $r->key);
            $ws->setCellValueExplicit('A' . $rowIdx, $r->group, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $ws->setCellValueExplicit('B' . $rowIdx, $r->key, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $ws->setCellValueExplicit('C' . $rowIdx, (string) $r->value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $ws->setCellValueExplicit('D' . $rowIdx, $t ? (string) $t->value : '', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $rowIdx++;
        }

        $fileName = 'ui_translations_' . $targetLocale . '_' . date('Ymd_His') . '.xlsx';
        $tmpPath = storage_path('app/' . $fileName);
        (new Xlsx($spreadsheet))->save($tmpPath);

        return response()->download($tmpPath, $fileName)->deleteFileAfterSend(true);
    }

    /**
     * Nhập lại file Excel (.xlsx) đã biên tập vào ui_translations & xuất bản ngay
     */
    public function uiImportExcel(Request $request, UiTranslationCompiler $compiler)
    {
        $request->validate([
            'locale'     => 'required|string|max:10',
            'excel_file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        $targetLocale = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $request->input('locale'));
        $spreadsheet = IOFactory::load($request->file('excel_file')->getPathname());
        $rows = $spreadsheet->getActiveSheet()->toArray();

        $updated = 0;
        DB::beginTransaction();
        try {
            foreach ($rows as $idx => $cols) {
                if ($idx === 0) {
                    continue; // Bỏ qua header
                }
                $group = preg_replace('/[^a-zA-Z0-9_-]/', '', trim((string) ($cols[0] ?? '')));
                $key   = preg_replace('/[^a-zA-Z0-9_.-]/', '', trim((string) ($cols[1] ?? '')));
                $val   = trim((string) ($cols[3] ?? ''));
                if ($group === '' || $key === '' || $val === '') {
                    continue;
                }
                UiTranslation::updateOrCreate(
                    ['group' => $group, 'key' => $key, 'locale' => $targetLocale],
                    [
                        'value'           => $val,
                        'is_ai_generated' => false,
                        'is_locked'       => true,
                        'updated_by'      => Auth::id(),
                    ]
                );
                $updated++;
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Lỗi nhập Excel: ' . $e->getMessage());
        }

        $compiler->compile($targetLocale);
        return redirect()->back()->with('success', "Đã nhập & xuất bản {$updated} dòng dịch ({$targetLocale}) từ Excel!");
    }

    /* =====================================================================
       2. GIÁM SÁT TIẾN ĐỘ DỊCH DB & CRON JOB (/admin/translations/monitor)
       ===================================================================== */
    public function monitor(Request $request, AiTranslationService $ai)
    {
        $languages = LanguageService::all();
        $defaultLocale = LanguageService::defaultCode();
        $targetLocale = (string) $request->query('locale', 'en');

        $coverage = [
            ['label' => 'Danh mục (categories)',       'entity' => 'category', 'total' => DB::table('categories')->count(), 'done' => DB::table('category_translations')->where('locale', $targetLocale)->count()],
            ['label' => 'Sản phẩm (products active)',  'entity' => 'product',  'total' => DB::table('products')->where('active', 1)->count(), 'done' => DB::table('product_translations')->where('locale', $targetLocale)->count()],
            ['label' => 'Cấu hình (configs active)',   'entity' => 'config',   'total' => DB::table('configs')->where('active', 1)->count(), 'done' => DB::table('config_translations')->where('locale', $targetLocale)->count()],
            ['label' => 'Tin tức (blogs active)',      'entity' => 'blog',     'total' => DB::table('blogs')->where('active', 1)->count(), 'done' => DB::table('blog_translations')->where('locale', $targetLocale)->count()],
            ['label' => 'Bộ lọc (parameters)',         'entity' => 'parameter','total' => DB::table('parameters')->count(), 'done' => DB::table('entity_translations')->where('entity_type', 'parameter')->where('locale', $targetLocale)->distinct()->count('entity_id')],
            ['label' => 'Chính sách (policies)',       'entity' => 'policy',   'total' => DB::table('policies')->count(), 'done' => DB::table('entity_translations')->where('entity_type', 'policy')->where('locale', $targetLocale)->distinct()->count('entity_id')],
            ['label' => 'Khuyến mãi (promotions)',     'entity' => 'promotion','total' => DB::table('promotions')->count(), 'done' => DB::table('entity_translations')->where('entity_type', 'promotion')->where('locale', $targetLocale)->distinct()->count('entity_id')],
            ['label' => 'Quà tặng (gifts)',            'entity' => 'gift',     'total' => DB::table('gifts')->count(), 'done' => DB::table('entity_translations')->where('entity_type', 'gift')->where('locale', $targetLocale)->distinct()->count('entity_id')],
            ['label' => 'Đổi quà lấy giảm giá (no_gifts)', 'entity' => 'no_gift', 'total' => DB::table('no_gifts')->count(), 'done' => DB::table('entity_translations')->where('entity_type', 'no_gift')->where('locale', $targetLocale)->distinct()->count('entity_id')],
            ['label' => 'Chi nhánh (branch_markets)',  'entity' => 'branch_market', 'total' => DB::table('branch_markets')->count(), 'done' => DB::table('entity_translations')->where('entity_type', 'branch_market')->where('locale', $targetLocale)->distinct()->count('entity_id')],
        ];

        $jobStats = [
            'pending'    => TranslationJob::where('locale', $targetLocale)->where('entity_type', '!=', 'color')->where('status', 'pending')->count(),
            'processing' => TranslationJob::where('locale', $targetLocale)->where('entity_type', '!=', 'color')->where('status', 'processing')->count(),
            'done'       => TranslationJob::where('locale', $targetLocale)->where('entity_type', '!=', 'color')->where('status', 'done')->count(),
            'failed'     => TranslationJob::where('locale', $targetLocale)->where('entity_type', '!=', 'color')->where('status', 'failed')->count(),
            'tokens'     => (int) TranslationJob::where('locale', $targetLocale)->where('entity_type', '!=', 'color')->sum('tokens_used'),
        ];

        $failedJobs = TranslationJob::where('locale', $targetLocale)
            ->where('entity_type', '!=', 'color')
            ->where('status', 'failed')
            ->orderBy('updated_at', 'desc')
            ->limit(30)
            ->get();

        $aiDiag = $ai->diagnostics();
        $targetLangObj = $languages->firstWhere('code', $targetLocale);
        $heartbeat = $this->readCronHeartbeat();

        $diagnostics = [
            'has_api_key'    => (bool) ($aiDiag['has_api_key'] ?? false),
            'model'          => (string) ($aiDiag['model'] ?? 'gemini-2.5-flash'),
            'config_cached'  => app()->configurationIsCached(),
            'auto_translate' => (bool) ($targetLangObj ? $targetLangObj->auto_translate : false),
            'heartbeat'      => $heartbeat,
            'i18n_log'       => $this->tailLogFile(storage_path('logs/i18n-cron.log'), 80),
            'scheduler_log'  => $this->tailLogFile(storage_path('logs/cron-scheduler.log'), 60),
        ];

        return view('admin.translation.monitor', compact(
            'languages', 'defaultLocale', 'targetLocale', 'coverage', 'jobStats', 'failedJobs', 'diagnostics'
        ));
    }

    public function enqueueJobs(Request $request)
    {
        $locale = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $request->input('locale', 'en'));
        $entity = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $request->input('entity', ''));

        $params = ['--locale' => $locale];
        if ($entity !== '') {
            $params['--entity'] = $entity;
        }
        Artisan::call('i18n:enqueue-changes', $params);
        return redirect()->back()->with('success', trim(Artisan::output()) ?: 'Đã quét & đưa dữ liệu cần dịch vào hàng đợi!');
    }

    public function runBatch(Request $request)
    {
        $locale = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $request->input('locale', 'en'));
        $limit  = max(1, min(20, (int) $request->input('limit', 5)));

        $exitCode = Artisan::call('i18n:process-jobs', ['--locale' => $locale, '--limit' => $limit]);
        $output = trim(Artisan::output()) ?: 'Đã chạy xong 1 lô dịch AI!';
        return redirect()->back()->with($exitCode === 0 ? 'success' : 'error', $output);
    }

    public function retryFailed(Request $request)
    {
        $locale = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $request->input('locale', 'en'));
        $count = TranslationJob::where('locale', $locale)
            ->where('entity_type', '!=', 'color')
            ->where('status', 'failed')
            ->update(['status' => 'pending', 'attempts' => 0, 'last_error' => null, 'locked_at' => null]);

        AiTranslationService::logI18n('info', "[admin] Đưa {$count} job lỗi [{$locale}] quay lại hàng đợi pending.");
        return redirect()->back()->with('success', "Đã đưa {$count} job lỗi quay lại hàng đợi chờ dịch!");
    }

    public function migrateLegacyPolicies()
    {
        Artisan::call('i18n:migrate-legacy-policies');
        return redirect()->back()->with('success', trim(Artisan::output()) ?: 'Đã đồng bộ dữ liệu Policies EN cũ!');
    }

    public function clearMonitorLogs()
    {
        foreach (['i18n-cron.log', 'cron-scheduler.log'] as $fileName) {
            $path = storage_path('logs/' . $fileName);
            if (is_file($path)) {
                @file_put_contents($path, '', LOCK_EX);
            }
        }
        return redirect()->back()->with('success', 'Đã xóa trắng nội dung file log i18n-cron.log và cron-scheduler.log.');
    }

    private function readCronHeartbeat()
    {
        $path = storage_path('logs/cron-heartbeat.json');
        if (!is_file($path)) {
            return null;
        }
        $raw = @file_get_contents($path);
        $data = $raw ? json_decode($raw, true) : null;
        if (!is_array($data) || empty($data['last_tick_at'])) {
            return null;
        }
        try {
            $ts = \Carbon\Carbon::parse($data['last_tick_at']);
            $ageMinutes = (int) $ts->diffInMinutes(now());
        } catch (\Throwable $e) {
            $ageMinutes = 9999;
        }
        $data['age_minutes'] = $ageMinutes;
        $data['is_alive'] = $ageMinutes <= 5;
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
        $size = (int) @filesize($path);
        $mtime = @filemtime($path);
        $maxBytes = 65536;
        $fp = @fopen($path, 'rb');
        $raw = '';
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

    /* =====================================================================
       3. QUẢN LÝ NGÔN NGỮ (/admin/translations/languages)
       ===================================================================== */
    public function languages()
    {
        $languages = Language::orderBy('sort_order')->orderBy('id')->get();
        return view('admin.translation.languages', compact('languages'));
    }

    public function storeLanguage(Request $request)
    {
        $request->validate([
            'code'        => 'required|string|max:10|regex:/^[a-z]{2,5}(-[a-z]{2,4})?$/i|unique:languages,code',
            'name'        => 'required|string|max:100',
            'native_name' => 'required|string|max:100',
            'hreflang'    => 'nullable|string|max:20',
            'flag_icon'   => 'nullable|string|max:50',
        ]);

        Language::create([
            'code'           => strtolower(trim($request->code)),
            'name'           => trim($request->name),
            'native_name'    => trim($request->native_name),
            'hreflang'       => trim($request->hreflang ?: strtolower($request->code)),
            'flag_icon'      => trim($request->flag_icon ?: strtolower($request->code)),
            'is_default'     => false,
            'is_active'      => (bool) $request->input('is_active', false),
            'auto_translate' => (bool) $request->input('auto_translate', true),
            'sort_order'     => (int) $request->input('sort_order', 10),
        ]);

        LanguageService::clearCache();
        return redirect()->back()->with('success', 'Đã thêm ngôn ngữ mới! Bạn có thể bắt đầu chạy dịch UI & Cron DB cho ngôn ngữ này ngay.');
    }

    public function toggleLanguage($id)
    {
        $lang = Language::findOrFail($id);
        if ($lang->is_default) {
            return redirect()->back()->with('error', 'Không thể tắt ngôn ngữ mặc định!');
        }
        $lang->is_active = !$lang->is_active;
        $lang->save();
        LanguageService::clearCache();

        return redirect()->back()->with('success', 'Đã cập nhật trạng thái ngôn ngữ ' . $lang->name);
    }

    /* =====================================================================
       4. QUẢN LÝ TỪ ĐIỂN THUẬT NGỮ AI (/admin/translations/glossary)
       ===================================================================== */
    public function glossary(Request $request)
    {
        $languages = LanguageService::all();
        $targetLocale = (string) $request->query('locale', 'en');
        $terms = TranslationGlossary::where('locale', $targetLocale)
            ->orderBy('do_not_translate', 'desc')
            ->orderBy('source_term')
            ->get();

        return view('admin.translation.glossary', compact('languages', 'targetLocale', 'terms'));
    }

    public function storeGlossary(Request $request)
    {
        $request->validate([
            'source_term' => 'required|string|max:191',
            'locale'      => 'required|string|max:10',
            'target_term' => 'required|string|max:191',
        ]);

        $locale = strtolower(trim($request->locale));
        TranslationGlossary::updateOrCreate(
            ['source_term' => trim($request->source_term), 'locale' => $locale],
            [
                'target_term'      => trim($request->target_term),
                'do_not_translate' => (bool) $request->input('do_not_translate', false),
                'is_active'        => true,
            ]
        );

        Cache::forget('i18n:glossary:' . $locale);
        return redirect()->back()->with('success', 'Đã lưu quy tắc thuật ngữ cho AI!');
    }

    public function deleteGlossary($id)
    {
        $term = TranslationGlossary::findOrFail($id);
        $locale = $term->locale;
        $term->delete();
        Cache::forget('i18n:glossary:' . $locale);
        return redirect()->back()->with('success', 'Đã xóa thuật ngữ!');
    }

    /* =====================================================================
       5. BIÊN TẬP BẢN DỊCH DỮ LIỆU DB (/admin/translations/content)
       ===================================================================== */
    protected function contentEntityConfig()
    {
        return [
            'product' => [
                'label'  => 'Sản phẩm (products)',
                'table'  => 'products',
                'trTable'=> 'product_translations',
                'fk'     => 'product_id',
                'fields' => ['name' => 'Tên sản phẩm', 'header' => 'SEO Title (header)', 'description' => 'Mô tả ngắn / SEO'],
                'search' => ['name', 'slug', 'masanpham'],
            ],
            'category' => [
                'label'  => 'Danh mục (categories)',
                'table'  => 'categories',
                'trTable'=> 'category_translations',
                'fk'     => 'category_id',
                'fields' => ['name' => 'Tên danh mục', 'title_seo' => 'SEO Title', 'description_seo' => 'SEO Description'],
                'search' => ['name', 'slug'],
            ],
            'blog' => [
                'label'  => 'Bài viết Tin tức (blogs)',
                'table'  => 'blogs',
                'trTable'=> 'blog_translations',
                'fk'     => 'blog_id',
                'fields' => ['title' => 'Tiêu đề bài viết', 'header' => 'SEO Title (header)', 'description' => 'Mô tả ngắn'],
                'search' => ['title', 'slug'],
            ],
            'config' => [
                'label'  => 'Cấu hình sản phẩm (configs)',
                'table'  => 'configs',
                'trTable'=> 'config_translations',
                'fk'     => 'config_id',
                'fields' => ['name' => 'Tên cấu hình', 'description' => 'Mô tả cấu hình', 'status_description' => 'Mô tả trạng thái', 'short_param' => 'Thông số ngắn'],
                'search' => ['name', 'masanpham'],
            ],
        ];
    }

    public function contentIndex(Request $request)
    {
        $languages = LanguageService::all();
        $defaultLocale = LanguageService::defaultCode();
        $targetLocale = (string) $request->query('locale', 'en');
        if ($targetLocale === $defaultLocale) {
            $targetLocale = 'en';
        }

        $entities = $this->contentEntityConfig();
        $entity = (string) $request->query('entity', 'product');
        if (!isset($entities[$entity])) {
            $entity = 'product';
        }
        $cfg = $entities[$entity];
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');

        $query = DB::table($cfg['table'] . ' as src')
            ->leftJoin($cfg['trTable'] . ' as tr', function ($join) use ($cfg, $targetLocale) {
                $join->on('tr.' . $cfg['fk'], '=', 'src.id')
                     ->where('tr.locale', '=', $targetLocale);
            });

        $selects = ['src.id as src_id', 'tr.id as tr_id', 'tr.is_locked', 'tr.needs_review', 'tr.translated_at', 'tr.updated_at as tr_updated_at'];
        foreach (array_keys($cfg['fields']) as $f) {
            $selects[] = 'src.' . $f . ' as src_' . $f;
            $selects[] = 'tr.' . $f . ' as tr_' . $f;
        }
        $query->select($selects);

        if ($q !== '') {
            $query->where(function ($sub) use ($cfg, $q) {
                if (is_numeric($q)) {
                    $sub->orWhere('src.id', (int) $q);
                }
                foreach ($cfg['search'] as $col) {
                    $sub->orWhere('src.' . $col, 'like', '%' . $q . '%');
                }
            });
        }

        $firstField = array_keys($cfg['fields'])[0];
        if ($status === 'untranslated') {
            $query->where(function ($sub) use ($firstField) {
                $sub->whereNull('tr.' . $firstField)->orWhere('tr.' . $firstField, '');
            });
        } elseif ($status === 'translated') {
            $query->whereNotNull('tr.' . $firstField)->where('tr.' . $firstField, '!=', '');
        } elseif ($status === 'locked') {
            $query->where('tr.is_locked', 1);
        }

        $rows = $query->orderBy('src.id', 'desc')->paginate(20)->appends($request->query());

        return view('admin.translation.content', compact(
            'languages', 'targetLocale', 'entities', 'entity', 'cfg', 'q', 'status', 'rows'
        ));
    }

    public function contentSave(Request $request)
    {
        $entities = $this->contentEntityConfig();
        $entity = (string) $request->input('entity');
        $locale = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $request->input('locale', 'en'));
        $entityId = (int) $request->input('entity_id');

        if (!isset($entities[$entity]) || $entityId <= 0) {
            return response()->json(['ok' => false, 'message' => 'Dữ liệu không hợp lệ'], 422);
        }

        $cfg = $entities[$entity];
        $fieldsInput = (array) $request->input('fields', []);
        $isLocked = (bool) $request->input('is_locked', true);

        $src = DB::table($cfg['table'])->where('id', $entityId)->first();
        if (!$src) {
            return response()->json(['ok' => false, 'message' => 'Không tìm thấy bản ghi gốc'], 404);
        }

        $payload = [
            'is_locked'     => $isLocked ? 1 : 0,
            'needs_review'  => 0,
            'translated_at' => now(),
            'updated_at'    => now(),
        ];

        $hashParts = [];
        foreach (array_keys($cfg['fields']) as $f) {
            if (array_key_exists($f, $fieldsInput)) {
                $payload[$f] = (string) $fieldsInput[$f];
            }
            $hashParts[$f] = (string) ($src->{$f} ?? '');
        }
        $payload['source_hash'] = hash('sha256', json_encode($hashParts, JSON_UNESCAPED_UNICODE));

        $existing = DB::table($cfg['trTable'])
            ->where($cfg['fk'], $entityId)
            ->where('locale', $locale)
            ->first();

        if (!$existing || empty($existing->slug)) {
            $slugSource = trim((string) ($payload['name'] ?? ($payload['title'] ?? '')));
            if ($slugSource !== '') {
                $payload['slug'] = \Illuminate\Support\Str::slug($slugSource);
            } elseif (!empty($src->slug)) {
                $payload['slug'] = (string) $src->slug;
            }
        }

        if ($existing) {
            DB::table($cfg['trTable'])->where('id', $existing->id)->update($payload);
        } else {
            $payload[$cfg['fk']] = $entityId;
            $payload['locale'] = $locale;
            $payload['created_at'] = now();
            DB::table($cfg['trTable'])->insert($payload);
        }

        // Xóa cache menu/header nếu sửa danh mục
        if ($entity === 'category') {
            Cache::forget('i18n:header_categories:' . $locale);
            Cache::forget('i18n:all_brands:' . $locale);
            Cache::forget('i18n:' . $locale . ':header_menus');
        }

        return response()->json(['ok' => true, 'message' => 'Đã lưu & khóa bản dịch!']);
    }

    public function contentAiTranslate(Request $request, AiTranslationService $ai)
    {
        $entities = $this->contentEntityConfig();
        $entity = (string) $request->input('entity');
        $locale = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $request->input('locale', 'en'));
        $entityId = (int) $request->input('entity_id');

        if (!isset($entities[$entity]) || $entityId <= 0) {
            return response()->json(['ok' => false, 'message' => 'Dữ liệu không hợp lệ'], 422);
        }

        $cfg = $entities[$entity];
        $src = DB::table($cfg['table'])->where('id', $entityId)->first();
        if (!$src) {
            return response()->json(['ok' => false, 'message' => 'Không tìm thấy bản ghi gốc'], 404);
        }

        $toTranslate = [];
        foreach (array_keys($cfg['fields']) as $f) {
            $val = trim((string) ($src->{$f} ?? ''));
            if ($val !== '') {
                $toTranslate[$f] = $val;
            }
        }

        if (empty($toTranslate)) {
            return response()->json(['ok' => false, 'message' => 'Bản ghi gốc chưa có nội dung để dịch']);
        }

        try {
            $res = $ai->translateJsonMap($toTranslate, $locale, 'LaptopRe database entity: ' . $entity);
            if (empty($res['success'])) {
                return response()->json(['ok' => false, 'message' => $res['error'] ?? 'AI dịch thất bại'], 500);
            }
            return response()->json(['ok' => true, 'fields' => $res['data'] ?? []]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
