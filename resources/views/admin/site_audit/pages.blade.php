@extends('templates.admin.master')
@section('content')
@php
    $typeLabels = ['home' => 'Trang chủ', 'category' => 'Danh mục', 'product' => 'Sản phẩm', 'blog' => 'Tin tức', 'policy' => 'Chính sách', 'static' => 'Trang tĩnh'];
    $sevLabel = ['critical' => 'Nghiêm trọng', 'warning' => 'Cần sửa', 'info' => 'Khuyến nghị'];
    $scoreCls = function ($s) { return $s >= 80 ? 'is-good' : ($s >= 50 ? 'is-mid' : 'is-bad'); };
@endphp
<style>
    .sp-page { font-size: 14px; color: #1e293b; }
    .sp-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; margin-bottom: 16px; box-shadow: 0 2px 10px rgba(15,23,42,.04); }
    .sp-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; padding: 14px 20px; border-bottom: 1px solid #e2e8f0; }
    .sp-head h5 { margin: 0; font-size: 16.5px; font-weight: 700; color: #0f172a; }
    .sp-body { padding: 14px 20px 18px; }
    .sp-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; }
    .sp-stat { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px 13px; }
    .sp-stat-lbl { font-size: 12.5px; color: #64748b; font-weight: 600; }
    .sp-stat-val { font-size: 20px; font-weight: 800; color: #0f172a; }
    .is-good { color: #059669; } .is-mid { color: #d97706; } .is-bad { color: #dc2626; }
    .sp-filter { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 9px; padding: 9px 11px; margin-bottom: 12px; }
    .sp-ctrl { height: 36px; padding: 0 10px; font-size: 13.5px; background: #fff; border: 1px solid #cbd5e1; border-radius: 7px; color: #0f172a; }
    .sp-row { border: 1px solid #e2e8f0; border-radius: 10px; margin-bottom: 8px; background: #fff; }
    .sp-row.is-bad-row { border-left: 4px solid #ef4444; }
    .sp-row.is-mid-row { border-left: 4px solid #f59e0b; }
    .sp-row.is-good-row { border-left: 4px solid #10b981; }
    .sp-row-top { display: grid; grid-template-columns: 64px minmax(0, 1fr) 110px 100px 100px 160px; gap: 10px; align-items: center; padding: 10px 12px; cursor: pointer; }
    .sp-score { font-size: 22px; font-weight: 800; text-align: center; line-height: 1; }
    .sp-score small { display: block; font-size: 11px; color: #94a3b8; font-weight: 600; margin-top: 2px; }
    .sp-url { font-weight: 700; color: #0f172a; word-break: break-all; font-size: 13.5px; }
    .sp-meta { font-size: 12px; color: #64748b; margin-top: 2px; }
    .sp-pill { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 6px; font-size: 12px; font-weight: 700; white-space: nowrap; }
    .pill-crit { background: #fee2e2; color: #b91c1c; } .pill-warn { background: #fef3c7; color: #b45309; } .pill-info { background: #e0f2fe; color: #0369a1; } .pill-ok { background: #dcfce7; color: #166534; }
    .sp-issues { display: none; border-top: 1px dashed #e2e8f0; padding: 10px 14px 12px 86px; }
    .sp-row.open .sp-issues { display: block; }
    .sp-issue { display: grid; grid-template-columns: 100px minmax(0, 1fr); gap: 10px; padding: 7px 0; border-bottom: 1px solid #f1f5f9; }
    .sp-issue:last-child { border-bottom: none; }
    .sp-issue-detail { font-weight: 600; color: #0f172a; font-size: 13.5px; }
    .sp-issue-fix { font-size: 12.5px; color: #475569; margin-top: 2px; }
    .sp-issue-fix b { color: #1d4ed8; }
    table.sp-table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
    table.sp-table th { background: #f1f5f9; color: #334155; font-size: 12.5px; font-weight: 700; padding: 9px 10px; border-bottom: 2px solid #cbd5e1; text-align: left; }
    table.sp-table td { padding: 9px 10px; border-top: 1px solid #e2e8f0; vertical-align: top; }
    #spCrawlLog { max-height: 180px; overflow-y: auto; font-family: Consolas, monospace; font-size: 12.5px; background: #0f172a; color: #e2e8f0; border-radius: 8px; padding: 10px 12px; display: none; }
    @media (max-width: 1100px) {
        .sp-row-top { grid-template-columns: 56px minmax(0, 1fr) 90px; }
        .sp-row-top .sp-hide-sm { display: none; }
        .sp-issues { padding-left: 14px; }
    }
</style>

<div class="pcoded-main-container sp-page">
    <div class="pcoded-content">
        <div class="page-header">
            <div class="page-block">
                <ul class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.site_audit.index') }}">Kiểm tra SEO</a></li>
                    <li class="breadcrumb-item">Từng trang</li>
                </ul>
            </div>
        </div>
        @include('errors.msg')
        @include('admin.site_audit._nav', ['tab' => 'pages'])

        <!-- QUÉT ĐỊNH KỲ -->
        <div class="sp-card">
            <div class="sp-head">
                <div>
                    <h5><i class="fas fa-spider text-primary mr-1"></i> Quét SEO on-page từng trang (theo sitemap)</h5>
                    <div class="text-muted" style="font-size: 12.5px;">
                        Tự động quét 150 trang mỗi đêm lúc 02:30 (ưu tiên trang quan trọng → trang chưa quét → trang quét lâu nhất).
                        Lần quét gần nhất: <strong>{{ $stats['last_checked'] ? \Carbon\Carbon::parse($stats['last_checked'])->format('d/m/Y H:i') : 'chưa có' }}</strong>
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                    <select class="sp-ctrl" id="spCrawlSize">
                        <option value="10">10 trang</option>
                        <option value="30" selected>30 trang</option>
                        <option value="60">60 trang</option>
                        <option value="120">120 trang</option>
                    </select>
                    <button type="button" class="btn btn-primary btn-sm font-weight-bold" id="spCrawlBtn"><i class="fas fa-play mr-1"></i> Quét ngay từ trình duyệt</button>
                    <a href="{{ route('admin.site_audit.pages_export', ['max_score' => 50]) }}" class="btn btn-outline-success btn-sm font-weight-bold"><i class="fas fa-file-csv mr-1"></i> CSV trang &lt; 50 điểm</a>
                </div>
            </div>
            <div class="sp-body">
                <div class="sp-stats mb-3">
                    <div class="sp-stat"><div class="sp-stat-lbl">Đã quét / URL trong sitemap</div><div class="sp-stat-val" style="font-size: 17px;">{{ number_format($stats['total']) }} / {{ number_format($stats['sitemap_total']) }}</div></div>
                    <div class="sp-stat"><div class="sp-stat-lbl">Điểm trung bình</div><div class="sp-stat-val {{ $scoreCls($stats['avg_score']) }}">{{ $stats['avg_score'] }}</div></div>
                    <div class="sp-stat"><div class="sp-stat-lbl">Trang SEO kém (&lt; 50)</div><div class="sp-stat-val is-bad">{{ number_format($stats['bad']) }}</div></div>
                    <div class="sp-stat"><div class="sp-stat-lbl">Trang có lỗi nghiêm trọng</div><div class="sp-stat-val is-bad">{{ number_format($stats['with_critical']) }}</div></div>
                    <div class="sp-stat"><div class="sp-stat-lbl">TTFB trung bình</div><div class="sp-stat-val {{ $stats['avg_ttfb'] > 1500 ? 'is-bad' : ($stats['avg_ttfb'] > 800 ? 'is-mid' : 'is-good') }}">{{ number_format($stats['avg_ttfb'] / 1000, 2, ',', '.') }}s</div></div>
                    <div class="sp-stat"><div class="sp-stat-lbl">HTML trung bình</div><div class="sp-stat-val {{ $stats['avg_kb'] > 500 ? 'is-bad' : ($stats['avg_kb'] > 150 ? 'is-mid' : 'is-good') }}">{{ number_format($stats['avg_kb']) }} KB</div></div>
                </div>
                <div id="spCrawlLog"></div>
                <div class="text-muted" style="font-size: 12.5px;">
                    Lệnh chạy tay trên server: <code>php artisan site:audit-pages --limit=300</code> (local: thêm <code>--base=http://127.0.0.1:8000</code>).
                </div>
            </div>
        </div>

        <!-- LỖI PHỔ BIẾN & PHƯƠNG ÁN KHẮC PHỤC -->
        @if (count($breakdown))
        <div class="sp-card">
            <div class="sp-head"><h5><i class="fas fa-clipboard-list text-primary mr-1"></i> Lỗi phổ biến trên toàn website &amp; phương án khắc phục</h5></div>
            <div class="sp-body">
                <div class="table-responsive">
                    <table class="sp-table">
                        <thead><tr><th style="width: 110px;">Mức độ</th><th style="width: 220px;">Lỗi</th><th style="width: 120px;">Số trang</th><th>Cách khắc phục</th><th style="width: 110px;"></th></tr></thead>
                        <tbody>
                            @foreach ($breakdown as $b)
                                <tr>
                                    <td><span class="sp-pill {{ $b['severity'] === 'critical' ? 'pill-crit' : ($b['severity'] === 'warning' ? 'pill-warn' : 'pill-info') }}">{{ $sevLabel[$b['severity']] }}</span></td>
                                    <td class="font-weight-bold text-dark">{{ $b['label'] }}</td>
                                    <td>
                                        <strong>{{ number_format($b['pages']) }}</strong>
                                        <div class="text-muted" style="font-size: 11.5px;">
                                            @foreach ($b['types'] as $t => $n){{ $typeLabels[$t] ?? $t }}: {{ $n }}@if (!$loop->last), @endif @endforeach
                                        </div>
                                    </td>
                                    <td style="font-size: 13px;">{{ $b['fix'] }}</td>
                                    <td><a href="{{ route('admin.site_audit.pages', ['issue' => $b['code']]) }}" class="btn btn-outline-primary btn-sm">Xem trang</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif

        <!-- DANH SÁCH TRANG -->
        <div class="sp-card">
            <div class="sp-head">
                <h5><i class="fas fa-list-ol text-primary mr-1"></i> Danh sách trang (bấm vào dòng để xem lỗi &amp; cách sửa)</h5>
                <span class="text-muted" style="font-size: 12.5px;">{{ number_format($pages->total()) }} trang</span>
            </div>
            <div class="sp-body">
                <form method="get" action="{{ route('admin.site_audit.pages') }}" class="sp-filter">
                    <input type="text" name="q" class="sp-ctrl" style="flex: 1 1 220px;" placeholder="Tìm URL, tiêu đề..." value="{{ request('q') }}">
                    <select name="band" class="sp-ctrl">
                        <option value="">Điểm: Tất cả</option>
                        <option value="critical" {{ request('band') === 'critical' ? 'selected' : '' }}>Có lỗi nghiêm trọng</option>
                        <option value="bad" {{ request('band') === 'bad' ? 'selected' : '' }}>Kém (&lt; 50)</option>
                        <option value="mid" {{ request('band') === 'mid' ? 'selected' : '' }}>Trung bình (50–79)</option>
                        <option value="good" {{ request('band') === 'good' ? 'selected' : '' }}>Tốt (≥ 80)</option>
                    </select>
                    <select name="type" class="sp-ctrl">
                        <option value="">Loại trang: Tất cả</option>
                        @foreach ($typeLabels as $tk => $tl)
                            <option value="{{ $tk }}" {{ request('type') === $tk ? 'selected' : '' }}>{{ $tl }}</option>
                        @endforeach
                    </select>
                    <select name="issue" class="sp-ctrl">
                        <option value="">Lỗi: Tất cả</option>
                        @foreach ($breakdown as $b)
                            <option value="{{ $b['code'] }}" {{ request('issue') === $b['code'] ? 'selected' : '' }}>{{ $b['label'] }} ({{ $b['pages'] }})</option>
                        @endforeach
                    </select>
                    <select name="sort" class="sp-ctrl">
                        <option value="worst" {{ request('sort', 'worst') === 'worst' ? 'selected' : '' }}>Sắp xếp: Tệ nhất trước</option>
                        <option value="slow" {{ request('sort') === 'slow' ? 'selected' : '' }}>Chậm nhất</option>
                        <option value="heavy" {{ request('sort') === 'heavy' ? 'selected' : '' }}>Nặng nhất</option>
                        <option value="recent" {{ request('sort') === 'recent' ? 'selected' : '' }}>Mới quét</option>
                    </select>
                    <button class="btn btn-primary btn-sm" style="height: 36px;"><i class="fas fa-filter mr-1"></i> Lọc</button>
                    @if (request()->except('page'))
                        <a href="{{ route('admin.site_audit.pages') }}" class="btn btn-outline-secondary btn-sm" style="height: 36px; line-height: 26px;">Xoá lọc</a>
                    @endif
                </form>

                @forelse ($pages as $p)
                    @php
                        $rowCls = $p->score >= 80 ? 'is-good-row' : ($p->score >= 50 ? 'is-mid-row' : 'is-bad-row');
                        $nCrit = 0; $nWarn = 0; $nInfo = 0;
                        foreach ($p->issues_arr as $i) { if ($i['severity'] === 'critical') $nCrit++; elseif ($i['severity'] === 'warning') $nWarn++; else $nInfo++; }
                    @endphp
                    <div class="sp-row {{ $rowCls }}">
                        <div class="sp-row-top js-sp-toggle">
                            <div class="sp-score {{ $scoreCls($p->score) }}">{{ $p->score }}<small>điểm</small></div>
                            <div style="min-width: 0;">
                                <div class="sp-url">{{ $p->label ?: $p->title }}</div>
                                <div class="sp-meta">
                                    <span class="badge badge-light border">{{ $typeLabels[$p->page_type] ?? $p->page_type }}</span>
                                    <a href="{{ $p->url }}" target="_blank" rel="noopener" class="text-muted" onclick="event.stopPropagation();">{{ preg_replace('#^https?://[^/]+#', '', $p->url) ?: '/' }}</a>
                                    · quét {{ $p->checked_at ? \Carbon\Carbon::parse($p->checked_at)->diffForHumans() : '' }}
                                </div>
                            </div>
                            <div>
                                @if ($nCrit)<span class="sp-pill pill-crit">{{ $nCrit }} nặng</span>@endif
                                @if ($nWarn)<span class="sp-pill pill-warn">{{ $nWarn }} sửa</span>@endif
                                @if (!$nCrit && !$nWarn)<span class="sp-pill pill-ok">Ổn</span>@endif
                            </div>
                            <div class="sp-hide-sm"><span class="sp-pill {{ $p->ttfb_ms > 1500 ? 'pill-crit' : ($p->ttfb_ms > 800 ? 'pill-warn' : 'pill-ok') }}">{{ number_format($p->ttfb_ms / 1000, 2, ',', '.') }}s</span></div>
                            <div class="sp-hide-sm"><span class="sp-pill {{ $p->html_kb > 500 ? 'pill-crit' : ($p->html_kb > 150 ? 'pill-warn' : 'pill-ok') }}">{{ number_format($p->html_kb) }} KB</span></div>
                            <div class="sp-hide-sm text-right">
                                @if ($p->edit_url)
                                    <a href="{{ $p->edit_url }}" target="_blank" class="btn btn-info btn-sm" onclick="event.stopPropagation();"><i class="feather icon-edit"></i> Sửa</a>
                                @endif
                                <button type="button" class="btn btn-outline-secondary btn-sm js-sp-recheck" data-path="{{ preg_replace('#^https?://[^/]+#', '', $p->url) ?: '/' }}" data-label="{{ $p->label }}" title="Quét lại trang này"><i class="fas fa-redo"></i></button>
                            </div>
                        </div>
                        <div class="sp-issues">
                            @if (!count($p->issues_arr))
                                <div class="text-success font-weight-bold"><i class="fas fa-check-circle mr-1"></i> Không phát hiện vấn đề.</div>
                            @endif
                            @foreach ($p->issues_arr as $i)
                                <div class="sp-issue">
                                    <div><span class="sp-pill {{ $i['severity'] === 'critical' ? 'pill-crit' : ($i['severity'] === 'warning' ? 'pill-warn' : 'pill-info') }}">{{ $sevLabel[$i['severity']] }}</span></div>
                                    <div>
                                        <div class="sp-issue-detail">{{ $i['label'] }} — {{ $i['detail'] }}</div>
                                        <div class="sp-issue-fix"><b>Cách sửa:</b> {{ $i['fix'] }}</div>
                                    </div>
                                </div>
                            @endforeach
                            <div class="mt-2 text-muted" style="font-size: 12px;">
                                Title: <strong>{{ $p->title ?: '—' }}</strong> ({{ $p->title_len }} ký tự) · Description: {{ $p->desc_len }} ký tự · H1: {{ $p->h1_count }} · Ảnh: {{ $p->img_count }} ({{ $p->img_no_alt }} thiếu alt) · HTTP {{ $p->status_code }}
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-5">
                        Chưa có dữ liệu. Bấm <strong>"Quét ngay từ trình duyệt"</strong> hoặc chờ cron 02:30 tự quét.
                    </div>
                @endforelse

                <div class="mt-3">{{ $pages->links() }}</div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    var CSRF = '{{ csrf_token() }}';
    $(document).on('click', '.js-sp-toggle', function() { $(this).closest('.sp-row').toggleClass('open'); });

    function metricsFromHtml(html) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var q = function(s) { return doc.querySelector(s); };
        var m = {};
        var t = doc.querySelectorAll('title');
        m.title = t.length ? (t[0].textContent || '').trim() : ''; m.title_count = t.length;
        var d = doc.querySelectorAll('meta[name="description" i], meta[name="description"]');
        m.desc = d.length ? (d[0].getAttribute('content') || '').trim() : ''; m.desc_count = doc.querySelectorAll('meta[name="description"]').length;
        var c = q('link[rel="canonical"]'); m.canonical = c ? (c.getAttribute('href') || '') : '';
        var r = q('meta[name="robots"]'); m.robots = r ? (r.getAttribute('content') || '') : '';
        m.h1_count = doc.querySelectorAll('h1').length;
        var imgs = doc.querySelectorAll('img'); m.img_count = imgs.length; m.img_no_alt = 0; m.img_no_lazy = 0;
        imgs.forEach(function(im, i) {
            if (!(im.getAttribute('alt') || '').trim()) m.img_no_alt++;
            var lazy = im.getAttribute('loading') === 'lazy' || im.hasAttribute('data-src') || /lazy/.test(im.className || '');
            if (!lazy && i > 3) m.img_no_lazy++;
        });
        m.sync_head_js = 0;
        doc.querySelectorAll('head script[src]').forEach(function(s) { if (!s.hasAttribute('defer') && !s.hasAttribute('async')) m.sync_head_js++; });
        m.css_links = doc.querySelectorAll('link[rel="stylesheet"]').length;
        m.inline_css_bytes = 0; doc.querySelectorAll('style').forEach(function(s) { m.inline_css_bytes += (s.textContent || '').length; });
        var og = q('meta[property="og:image"]'); m.og_image = og ? (og.getAttribute('content') || '') : '';
        m.hreflang_count = doc.querySelectorAll('link[rel="alternate"][hreflang]').length;
        m.jsonld_count = doc.querySelectorAll('script[type="application/ld+json"]').length;
        m.links_count = doc.querySelectorAll('a[href]').length;
        if (doc.body) {
            doc.body.querySelectorAll('script,style,noscript').forEach(function(n) { n.remove(); });
            m.text_len = (doc.body.textContent || '').replace(/\s+/g, ' ').trim().length;
        }
        return m;
    }

    async function crawlOne(path, label) {
        var url = window.location.origin + path;
        var t0 = performance.now();
        var m = {};
        try {
            var resp = await fetch(url, { cache: 'no-store', credentials: 'omit', redirect: 'follow' });
            var ttfb = (performance.now() - t0) / 1000;
            var html = await resp.text();
            m = metricsFromHtml(html);
            m.status = resp.status; m.ttfb = ttfb; m.bytes = new Blob([html]).size;
            m.redirected = resp.redirected ? 1 : 0; m.final_url = resp.url;
        } catch (e) {
            m = { status: 0, ttfb: 0, bytes: 0 };
        }
        var res = await $.post("{{ route('admin.site_audit.crawl_save') }}", { _token: CSRF, url: url, label: label || '', metrics: m });
        return res;
    }

    function log(line) { var $l = $('#spCrawlLog').show(); $l.append($('<div>').text(line)); $l.scrollTop($l[0].scrollHeight); }

    $('#spCrawlBtn').on('click', async function() {
        var $b = $(this), total = parseInt($('#spCrawlSize').val(), 10), done = 0;
        $b.prop('disabled', true);
        $('#spCrawlLog').empty();
        while (done < total) {
            var batch = await $.get("{{ route('admin.site_audit.crawl_batch') }}", { limit: Math.min(10, total - done) });
            if (!batch || !batch.items || !batch.items.length) break;
            for (var i = 0; i < batch.items.length; i++) {
                var it = batch.items[i];
                $b.html('<i class="fas fa-spinner fa-spin mr-1"></i> Đang quét ' + (done + 1) + '/' + total);
                try {
                    var r = await crawlOne(it.path, it.label);
                    log('[' + String(r.score).padStart(3, ' ') + ' điểm] ' + it.path + (r.critical ? '  — ' + r.critical + ' lỗi nặng' : ''));
                } catch (e) { log('[lỗi] ' + it.path); }
                done++;
            }
        }
        $b.html('<i class="fas fa-check mr-1"></i> Xong ' + done + ' trang — tải lại...');
        setTimeout(function() { window.location.reload(); }, 900);
    });

    $(document).on('click', '.js-sp-recheck', async function(e) {
        e.stopPropagation();
        var $b = $(this);
        $b.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
        try { await crawlOne($b.data('path'), $b.data('label')); } catch (er) {}
        window.location.reload();
    });
})();
</script>
@endsection
