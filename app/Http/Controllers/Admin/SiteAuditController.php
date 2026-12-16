<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MerchantFeedAuditService;
use App\Services\PageSeoAnalyzer;
use App\Services\SeoFixService;
use App\Services\SiteAuditService;
use App\Services\SiteCrawlerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SiteAuditController extends Controller
{
    protected $audit;

    public function __construct(SiteAuditService $audit)
    {
        $this->audit = $audit;
    }

    /* =========================================================================
     * TAB 1: TỔNG QUAN
     * ========================================================================= */
    public function index()
    {
        $summary = $this->audit->summary();
        $speedUrls = $this->audit->speedTestUrls();
        $history = $this->audit->history(30);
        $deltas = $this->audit->deltas();
        $merchant = app(MerchantFeedAuditService::class)->load();
        $pageStats = app(SiteCrawlerService::class)->stats();
        return view('admin.site_audit.index', compact('summary', 'speedUrls', 'history', 'deltas', 'merchant', 'pageStats'));
    }

    public function items(Request $request)
    {
        $key = (string) $request->input('check', '');
        $defs = $this->audit->definitions();
        if (!isset($defs[$key])) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy mục kiểm tra'], 404);
        }
        $all = $this->audit->itemsFor($key);
        return response()->json(array_merge(
            [
                'success'          => true,
                'check'            => $key,
                'label'            => $defs[$key]['label'],
                'guide'            => $defs[$key]['guide'],
                'severity'         => $defs[$key]['severity'],
                'default_fix_type' => $key === 'img.product_avatar_missing' ? 'recover_missing_images' : null,
                'default_fix_btn'  => $key === 'img.product_avatar_missing' ? 'Khôi phục từ Nén ảnh (1 click)' : null,
                'media_url'        => strpos($key, 'img.') === 0 ? route('admin.media_optimize.index') : null,
            ],
            $this->paginateArray($all, $request)
        ));
    }

    public function export(Request $request)
    {
        $key = (string) $request->input('check', '');
        $defs = $this->audit->definitions();
        if (!isset($defs[$key])) {
            return redirect()->route('admin.site_audit.index')->with('error', 'Mục kiểm tra không hợp lệ.');
        }
        $items = $this->audit->itemsFor($key);
        return $this->csv('site-audit-' . str_replace('.', '-', $key), $defs[$key]['label'], $defs[$key]['guide'], $items);
    }

    public function scanImages()
    {
        $report = $this->audit->runImageScan();
        \App\Services\AdminBadgeService::clearCache();
        return response()->json([
            'success'    => true,
            'message'    => 'Đã quét ' . number_format($report['totals']['files'] ?? 0, 0, ',', '.') . ' ảnh trong ' . $report['duration'] . ' giây.',
            'scanned_at' => $report['scanned_at'],
        ]);
    }

    public function saveSpeed(Request $request)
    {
        $results = (array) $request->input('results', []);
        $data = $this->audit->saveSpeedReport($results, optional(Auth::user())->name ?: 'Admin');
        return response()->json(['success' => true, 'tested_at' => $data['tested_at']]);
    }

    /** Chạy kiểm tra tổng (Merchant + lưu snapshot lịch sử) ngay lập tức */
    public function runNow(Request $request)
    {
        @set_time_limit(900);
        $parts = [];
        if ($request->boolean('merchant', true)) {
            $m = app(MerchantFeedAuditService::class)->run();
            $parts[] = 'Merchant ' . $m['overall'] . '/100';
        }
        if ($request->boolean('images', false)) {
            $this->audit->runImageScan();
            $parts[] = 'đã quét ảnh';
        }
        $id = $this->audit->snapshot('admin');
        return response()->json(['success' => true, 'message' => 'Đã chạy kiểm tra & lưu lịch sử #' . $id . ' (' . implode(', ', $parts) . ').']);
    }

    /* =========================================================================
     * TAB 2: TỪNG TRANG (SEO ON-PAGE)
     * ========================================================================= */
    public function pages(Request $request)
    {
        $analyzer = app(PageSeoAnalyzer::class);
        $crawler = app(SiteCrawlerService::class);

        $q = DB::table('site_audit_pages');
        if ($request->filled('type')) $q->where('page_type', $request->type);
        if ($request->filled('band')) {
            if ($request->band === 'bad') $q->where('score', '<', 50);
            elseif ($request->band === 'mid') $q->whereBetween('score', [50, 79]);
            elseif ($request->band === 'good') $q->where('score', '>=', 80);
            elseif ($request->band === 'critical') $q->where('critical_count', '>', 0);
        }
        if ($request->filled('issue')) {
            $q->where('issues', 'like', '%"code":"' . str_replace(['%', '_', '"'], '', $request->issue) . '"%');
        }
        if ($request->filled('q')) {
            $kw = trim($request->q);
            $q->where(function ($s) use ($kw) {
                $s->where('url', 'like', '%' . $kw . '%')->orWhere('label', 'like', '%' . $kw . '%')->orWhere('title', 'like', '%' . $kw . '%');
            });
        }
        $sort = $request->input('sort', 'worst');
        if ($sort === 'slow') $q->orderBy('ttfb_ms', 'desc');
        elseif ($sort === 'heavy') $q->orderBy('html_kb', 'desc');
        elseif ($sort === 'recent') $q->orderBy('checked_at', 'desc');
        else $q->orderBy('critical_count', 'desc')->orderBy('score', 'asc');

        $pages = $q->paginate(30)->appends($request->query());
        foreach ($pages as $p) {
            $p->issues_arr = (array) json_decode((string) $p->issues, true);
            $p->edit_url = $analyzer->editUrl($p->entity_type, $p->entity_id);
            foreach ($p->issues_arr as &$i) {
                $i['label'] = $analyzer->labelFor($i['code']);
                $i['fix'] = $analyzer->fixFor($i['code'], $p->page_type);
            }
            unset($i);
        }

        $stats = $crawler->stats();
        $breakdown = $crawler->issueBreakdown();
        foreach ($breakdown as &$b) {
            $b['label'] = $analyzer->labelFor($b['code']);
            $b['fix'] = $analyzer->fixFor($b['code'], array_keys($b['types'], max($b['types']))[0] ?? '*');
        }
        unset($b);

        return view('admin.site_audit.pages', compact('pages', 'stats', 'breakdown'));
    }

    /** Lô URL tiếp theo cho trình duyệt Admin tự quét */
    public function crawlBatch(Request $request)
    {
        $limit = min(30, max(1, (int) $request->input('limit', 10)));
        $batch = app(SiteCrawlerService::class)->nextBatch($limit, $request->input('group') ?: null);
        return response()->json(['success' => true, 'items' => array_map(function ($r) {
            return ['path' => $r['path'], 'label' => $r['label']];
        }, $batch)]);
    }

    /** Nhận chỉ số do trình duyệt đo được cho 1 URL, chấm điểm & lưu */
    public function crawlSave(Request $request)
    {
        $url = (string) $request->input('url', '');
        if ($url === '') return response()->json(['success' => false], 422);
        $m = (array) $request->input('metrics', []);
        $metrics = [
            'status' => (int) ($m['status'] ?? 0), 'ttfb' => (float) ($m['ttfb'] ?? 0), 'bytes' => (int) ($m['bytes'] ?? 0),
            'redirected' => filter_var($m['redirected'] ?? false, FILTER_VALIDATE_BOOLEAN), 'final_url' => (string) ($m['final_url'] ?? ''),
            'title' => (string) ($m['title'] ?? ''), 'title_count' => (int) ($m['title_count'] ?? 0),
            'desc' => (string) ($m['desc'] ?? ''), 'desc_count' => (int) ($m['desc_count'] ?? 0),
            'canonical' => (string) ($m['canonical'] ?? ''), 'robots' => (string) ($m['robots'] ?? ''),
            'h1_count' => (int) ($m['h1_count'] ?? 0), 'img_count' => (int) ($m['img_count'] ?? 0),
            'img_no_alt' => (int) ($m['img_no_alt'] ?? 0), 'img_no_lazy' => (int) ($m['img_no_lazy'] ?? 0),
            'sync_head_js' => (int) ($m['sync_head_js'] ?? 0), 'css_links' => (int) ($m['css_links'] ?? 0),
            'inline_css_bytes' => (int) ($m['inline_css_bytes'] ?? 0), 'og_image' => (string) ($m['og_image'] ?? ''),
            'hreflang_count' => (int) ($m['hreflang_count'] ?? 0), 'jsonld_count' => (int) ($m['jsonld_count'] ?? 0),
            'links_count' => (int) ($m['links_count'] ?? 0), 'text_len' => (int) ($m['text_len'] ?? 0),
        ];
        $row = app(PageSeoAnalyzer::class)->storeResult($url, $request->input('label'), $metrics, 'admin');
        return response()->json(['success' => true, 'score' => $row['score'], 'critical' => $row['critical_count'], 'issues' => count($row['issues'])]);
    }

    public function pagesExport(Request $request)
    {
        $analyzer = app(PageSeoAnalyzer::class);
        $rows = DB::table('site_audit_pages')->where('score', '<', (int) $request->input('max_score', 50))->orderBy('score')->get();
        $items = [];
        foreach ($rows as $r) {
            $issues = (array) json_decode((string) $r->issues, true);
            $items[] = [
                'id' => $r->score . ' điểm',
                'title' => $r->url,
                'meta' => implode(' | ', array_map(function ($i) use ($analyzer, $r) {
                    return '[' . strtoupper($i['severity']) . '] ' . $i['detail'] . ' → ' . $analyzer->fixFor($i['code'], $r->page_type);
                }, $issues)),
                'edit_url' => $analyzer->editUrl($r->entity_type, $r->entity_id),
                'view_url' => $r->url,
            ];
        }
        return $this->csv('trang-khong-chuan-seo', 'Các trang dưới ' . (int) $request->input('max_score', 50) . ' điểm SEO', 'Mỗi dòng gồm lỗi và phương án khắc phục cụ thể.', $items);
    }

    /* =========================================================================
     * TAB 3: GOOGLE MERCHANT XML
     * ========================================================================= */
    public function merchant()
    {
        $svc = app(MerchantFeedAuditService::class);
        $report = $svc->load();
        $rules = $svc->rules();
        return view('admin.site_audit.merchant', compact('report', 'rules'));
    }

    public function merchantRun()
    {
        $r = app(MerchantFeedAuditService::class)->run();
        return response()->json(['success' => true, 'message' => 'Đã kiểm tra ' . count($r['feeds']) . ' feed trong ' . $r['duration'] . 's — điểm tổng ' . $r['overall'] . '/100.']);
    }

    public function merchantItems(Request $request)
    {
        $svc = app(MerchantFeedAuditService::class);
        $report = $svc->load();
        $feed = (string) $request->input('feed');
        $rule = (string) $request->input('rule');
        $rules = $svc->rules();
        $list = $report['feeds'][$feed]['lists'][$rule] ?? [];
        $items = array_map(function ($i) {
            return ['id' => $i['id'], 'title' => $i['title'], 'meta' => $i['detail'], 'edit_url' => $i['edit_url'], 'view_url' => $i['view_url']];
        }, $list);
        return response()->json(array_merge([
            'success' => true,
            'label' => ($report['feeds'][$feed]['file'] ?? $feed) . ' — ' . ($rules[$rule][1] ?? $rule),
            'guide' => $rules[$rule][2] ?? '',
            'severity' => $rules[$rule][0] ?? 'info',
        ], $this->paginateArray($items, $request)));
    }

    public function merchantExport(Request $request)
    {
        $svc = app(MerchantFeedAuditService::class);
        $report = $svc->load();
        $feed = (string) $request->input('feed');
        if (!isset($report['feeds'][$feed])) {
            return redirect()->route('admin.site_audit.merchant')->with('error', 'Feed không hợp lệ.');
        }
        $rules = $svc->rules();
        $items = [];
        foreach ($report['feeds'][$feed]['lists'] as $rule => $list) {
            foreach ($list as $i) {
                $items[] = [
                    'id' => $i['id'],
                    'title' => $i['title'],
                    'meta' => '[' . strtoupper($rules[$rule][0] ?? '') . '] ' . ($rules[$rule][1] ?? $rule) . ' — ' . $i['detail'] . ' → ' . ($rules[$rule][2] ?? ''),
                    'edit_url' => $i['edit_url'],
                    'view_url' => $i['view_url'],
                ];
            }
        }
        return $this->csv('merchant-' . $feed, 'Lỗi feed ' . $report['feeds'][$feed]['file'], 'Danh sách item lỗi và cách khắc phục', $items);
    }

    /* =========================================================================
     * TAB 4: CÔNG CỤ KHẮC PHỤC
     * ========================================================================= */
    public function tools()
    {
        $fix = app(SeoFixService::class);
        $data = [
            'descCount'     => count($fix->productDescCandidates(5000)),
            'catCount'      => count($fix->categoryCandidates(5000)),
            'slugCount'     => count($fix->slugCandidates()),
            'cfgSlugCount'  => count($fix->configSlugCandidates('id')),
            'autoReviewCount' => $fix->autoReviewCount(),
            'robots'        => $fix->robotsCurrent(),
            'robotsRec'     => $fix->robotsRecommended(),
            'settings'      => SeoFixService::settings(),
            'backups'       => $fix->backups(),
            'redirectCount' => $fix->redirectCount(),
        ];
        return view('admin.site_audit.tools', $data);
    }

    public function toolPreview(Request $request)
    {
        $fix = app(SeoFixService::class);
        $type = (string) $request->input('type');
        if ($type === 'product_desc') {
            $rows = array_map(function ($r) {
                return ['id' => $r['id'], 'title' => $r['name'], 'before' => $r['current'] ?: '(trống)', 'after' => $r['proposed'], 'edit_url' => $r['edit_url']];
            }, $fix->productDescCandidates(300));
        } elseif ($type === 'category_seo') {
            $rows = array_map(function ($r) {
                return ['id' => $r['id'], 'title' => $r['name'] . ' (/' . $r['slug'] . ')', 'before' => '', 'after' => trim(($r['title'] ? 'Title: ' . $r['title'] : '') . ($r['desc'] ? ' | Desc: ' . $r['desc'] : '')), 'edit_url' => $r['edit_url']];
            }, $fix->categoryCandidates(300));
        } elseif ($type === 'slugs') {
            $rows = array_map(function ($r) {
                return ['id' => $r['id'], 'title' => $r['name'] . ' — ' . $r['reason'], 'before' => '/' . $r['type'] . '/' . $r['old'], 'after' => '/' . $r['type'] . '/' . $r['new'] . '  (tự tạo 301 từ URL cũ)', 'edit_url' => $r['edit_url']];
            }, array_slice($fix->slugCandidates(), 0, 300));
        } elseif ($type === 'config_slugs') {
            $mode = $request->input('mode') === 'stt' ? 'stt' : 'id';
            $rows = array_map(function ($r) {
                return ['id' => $r['id'], 'title' => $r['name'] . ' — ' . $r['reason'], 'before' => '/' . $r['type'] . '/' . $r['old'], 'after' => '/' . $r['type'] . '/' . $r['new'] . '  (tự tạo 301)', 'edit_url' => $r['edit_url']];
            }, array_slice($fix->configSlugCandidates($mode), 0, 300));
        } elseif ($type === 'auto_reviews') {
            $rows = $fix->autoReviewRows(300)->map(function ($r) {
                return ['id' => $r->id, 'title' => $r->name . ' (' . $r->review . '★) — ' . ($r->config_name ?: 'không rõ sản phẩm'), 'before' => mb_substr((string) $r->description, 0, 140), 'after' => 'Xoá (đã sao lưu)', 'edit_url' => '#'];
            })->all();
        } else {
            return response()->json(['success' => false, 'message' => 'Công cụ không hợp lệ'], 422);
        }
        return response()->json(['success' => true, 'rows' => $rows]);
    }

    public function toolApply(Request $request)
    {
        $fix = app(SeoFixService::class);
        $type = (string) $request->input('type');
        $ids = $request->has('ids') ? (array) $request->input('ids') : null;
        $customMap = [];
        if ($ids && count($ids) === 1 && $request->has('custom_value')) {
            $customMap[$ids[0]] = (string) $request->input('custom_value');
            $customMap[(int) $ids[0]] = (string) $request->input('custom_value');
        }

        if ($type === 'product_desc') {
            $r = $fix->applyProductDesc($ids);
            $msg = 'Đã tạo mô tả SEO cho ' . $r['updated'] . ' sản phẩm.';
        } elseif ($type === 'category_seo') {
            $r = $fix->applyCategorySeo($ids);
            $msg = 'Đã bổ sung Title/Description cho ' . $r['updated'] . ' danh mục.';
        } elseif ($type === 'slugs') {
            $r = $fix->applySlugs($ids);
            $msg = 'Đã chuẩn hoá ' . $r['updated'] . ' slug, tạo ' . $r['redirects'] . ' chuyển hướng 301.';
        } elseif ($type === 'config_slugs') {
            $r = $fix->applyConfigSlugs($ids, $request->input('mode') === 'stt' ? 'stt' : 'id');
            $msg = 'Đã chuẩn hoá ' . $r['updated'] . ' URL cấu hình, tạo ' . $r['redirects'] . ' chuyển hướng 301 (VI + EN).';
        } elseif ($type === 'auto_reviews') {
            $r = $fix->applyDeleteAutoReviews($ids);
            $msg = 'Đã xoá ' . $r['deleted'] . ' đánh giá tự sinh và tính lại điểm đánh giá thật.';
        } elseif ($type === 'product_title') {
            $r = $fix->applyProductTitle($ids, $customMap);
            $msg = 'Đã rút gọn tiêu đề (<= 65 ký tự) cho ' . $r['updated'] . ' sản phẩm.';
        } elseif ($type === 'product_dup_name') {
            $r = $fix->applyProductDupName($ids, $customMap);
            $msg = 'Đã cập nhật tên phân biệt cho ' . $r['updated'] . ' sản phẩm trùng.';
        } elseif ($type === 'deactivate_product') {
            $r = $fix->deactivateProducts($ids ?: []);
            $msg = 'Đã tạm tắt ' . $r['updated'] . ' sản phẩm trùng tên.';
        } elseif ($type === 'blog_meta') {
            $r = $fix->applyBlogMeta($ids);
            $msg = 'Đã bổ sung Header SEO & Mô tả cho ' . $r['updated'] . ' bài viết.';
        } elseif ($type === 'blog_h1') {
            $r = $fix->applyBlogH1($ids);
            $msg = 'Đã chuyển thẻ H1 nội dung sang H2 cho ' . $r['updated'] . ' bài viết.';
        } elseif ($type === 'content_img_alt') {
            $r = $fix->applyContentImgAlt($ids, $customMap);
            $msg = 'Đã tự động điền thẻ alt theo tên trang cho ' . $r['updated'] . ' nội dung.';
        } elseif ($type === 'recover_product_image') {
            $r = $fix->recoverProductImages($ids);
            $msg = 'Đã đồng bộ lại đường dẫn ảnh tồn tại trên server cho ' . $r['updated'] . ' sản phẩm.';
        } elseif ($type === 'use_gallery_avatar') {
            $r = $fix->useGalleryAvatar($ids ?: []);
            $msg = 'Đã gán ảnh gallery làm ảnh đại diện cho ' . $r['updated'] . ' sản phẩm.';
        } elseif ($type === 'recover_missing_images') {
            @set_time_limit(600);
            Artisan::call('media:recover-broken-images', ['--fix' => true, '--clear-cache' => true]);
            $cmdOut = mb_substr(trim(Artisan::output()), -800);
            $r1 = $fix->recoverProductImages(null);
            $missingLeft = $this->audit->itemsFor('img.product_avatar_missing');
            $leftIds = array_map(function ($it) { return (int) ($it['id'] ?? 0); }, $missingLeft);
            $r2 = $leftIds ? $fix->useGalleryAvatar($leftIds) : ['updated' => 0];
            $msg = 'Đã liên kết công cụ Nén & Khôi phục ảnh: cập nhật ' . ($r1['updated'] + $r2['updated']) . ' ảnh đại diện và xóa khỏi danh sách mất.' . ($cmdOut !== '' ? ' (' . $cmdOut . ')' : '');
            $r = [];
        } else {
            return response()->json(['success' => false, 'message' => 'Công cụ không hợp lệ'], 422);
        }
        \App\Services\AdminBadgeService::clearCache();
        if (!empty($r['backup'])) $msg .= ' Đã sao lưu dữ liệu cũ: ' . $r['backup'];
        return response()->json(['success' => true, 'message' => $msg]);
    }

    public function saveRobots(Request $request)
    {
        $ok = app(SeoFixService::class)->saveRobots((string) $request->input('content', ''));
        return redirect()->route('admin.site_audit.tools')->with($ok ? 'success' : 'error', $ok ? 'Đã lưu robots.txt (bản cũ đã được sao lưu).' : 'Không ghi được public/robots.txt — kiểm tra quyền ghi file.');
    }

    public function saveSettings(Request $request)
    {
        SeoFixService::saveSettings([
            'product_redirect_301' => $request->boolean('product_redirect_301'),
            'apply_redirects'      => $request->boolean('apply_redirects'),
        ]);
        return redirect()->route('admin.site_audit.tools')->with('success', 'Đã lưu cài đặt chuyển hướng SEO.');
    }

    public function optimizeImages(Request $request)
    {
        @set_time_limit(600);
        $scope = in_array($request->input('scope'), ['all', 'slides', 'avatars', 'banners', 'others'], true) ? $request->input('scope') : 'avatars';
        $limit = min(50, max(1, (int) $request->input('limit', 20)));
        $params = ['--scope' => $scope, '--limit' => $limit, '--max-kb' => 200, '--source' => 'admin'];
        if ($request->boolean('dry_run')) $params['--dry-run'] = true;
        try {
            Artisan::call('media:optimize-images', $params);
            $out = trim(Artisan::output());
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Lỗi chạy nén ảnh: ' . $e->getMessage()], 500);
        }
        return response()->json(['success' => true, 'output' => mb_substr($out, -4000)]);
    }

    /* =========================================================================
     * TIỆN ÍCH
     * ========================================================================= */
    protected function paginateArray(array $all, Request $request)
    {
        $keyword = mb_strtolower(trim((string) $request->input('q', '')));
        if ($keyword !== '') {
            $all = array_values(array_filter($all, function ($i) use ($keyword) {
                return mb_strpos(mb_strtolower(($i['title'] ?? '') . ' ' . ($i['meta'] ?? '') . ' ' . ($i['id'] ?? '')), $keyword) !== false;
            }));
        }
        $perPage = 50;
        $page = max(1, (int) $request->input('page', 1));
        $total = count($all);
        return [
            'total' => $total,
            'page'  => $page,
            'pages' => max(1, (int) ceil($total / $perPage)),
            'items' => array_slice($all, ($page - 1) * $perPage, $perPage),
        ];
    }

    protected function csv($name, $label, $guide, array $items)
    {
        $filename = $name . '-' . date('Ymd-His') . '.csv';
        return response()->streamDownload(function () use ($items, $label, $guide) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Hạng mục: ' . $label]);
            fputcsv($out, ['Cách khắc phục: ' . $guide]);
            fputcsv($out, []);
            fputcsv($out, ['ID', 'Đối tượng', 'Chi tiết vấn đề', 'Link sửa trong Admin', 'Link xem ngoài web']);
            foreach ($items as $i) {
                fputcsv($out, [$i['id'] ?? '', $i['title'] ?? '', $i['meta'] ?? '', $i['edit_url'] ?? '', $i['view_url'] ?? '']);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
