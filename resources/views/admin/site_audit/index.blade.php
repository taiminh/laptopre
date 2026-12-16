@extends('templates.admin.master')
@section('content')
@php
    $checks = $summary['checks'];
    $groups = $summary['groups'];
    $overall = $summary['overall'];
    $tech = $summary['tech'];
    $imgReport = $summary['image_report'];
    $speedReport = $summary['speed_report'];

    $groupMeta = [
        'seo'   => ['title' => 'SEO nội dung', 'icon' => 'fas fa-search', 'desc' => 'Tiêu đề, mô tả, slug, H1, nội dung sản phẩm / danh mục / tin tức'],
        'image' => ['title' => 'Dung lượng hình ảnh', 'icon' => 'fas fa-images', 'desc' => 'Ảnh đại diện, gallery, banner, tin tức, danh mục, file mất'],
        'speed' => ['title' => 'Tốc độ & giao diện', 'icon' => 'fas fa-tachometer-alt', 'desc' => 'Alt ảnh, lazy-load, script chặn, CSS inline, H1, CSS/JS nặng'],
        'tech'  => ['title' => 'Kỹ thuật & server', 'icon' => 'fas fa-server', 'desc' => 'Debug, cache, OPcache, robots, sitemap, Gzip, HTTPS'],
    ];
    $scoreClass = function ($s) { return $s >= 85 ? 'is-good' : ($s >= 60 ? 'is-mid' : 'is-bad'); };
    $sevLabel = ['critical' => 'Nghiêm trọng', 'warning' => 'Cần sửa', 'info' => 'Khuyến nghị'];
    $fmtMb = function ($b) { return number_format($b / 1048576, 1, ',', '.') . ' MB'; };
@endphp

<style>
    .sa-page { font-size: 14px; color: #1e293b; }
    .sa-hero {
        display: grid; grid-template-columns: 230px 1fr; gap: 18px; align-items: stretch;
        background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px 20px; margin-bottom: 16px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    }
    .sa-ring-wrap { display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; border-right: 1px solid #e2e8f0; padding-right: 16px; }
    .sa-ring {
        width: 150px; height: 150px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
        background: conic-gradient(var(--sa-c) calc(var(--sa-v) * 1%), #e2e8f0 0);
    }
    .sa-ring-inner { width: 118px; height: 118px; border-radius: 50%; background: #fff; display: flex; flex-direction: column; align-items: center; justify-content: center; }
    .sa-ring-val { font-size: 38px; font-weight: 800; line-height: 1; color: #0f172a; }
    .sa-ring-lbl { font-size: 12px; color: #64748b; font-weight: 600; margin-top: 4px; }
    .sa-groups { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
    .sa-group {
        border: 1px solid #e2e8f0; border-radius: 12px; padding: 13px 14px; background: #f8fafc; text-decoration: none; color: inherit;
        display: flex; flex-direction: column; gap: 6px; transition: border-color .15s, box-shadow .15s;
    }
    .sa-group:hover { border-color: #93c5fd; box-shadow: 0 4px 14px rgba(37, 99, 235, .08); text-decoration: none; color: inherit; }
    .sa-group-top { display: flex; align-items: center; justify-content: space-between; }
    .sa-group-title { font-size: 14.5px; font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 7px; }
    .sa-group-title i { color: #2563eb; }
    .sa-group-score { font-size: 24px; font-weight: 800; }
    .sa-group-desc { font-size: 12.5px; color: #64748b; line-height: 1.4; }
    .sa-bar { height: 7px; border-radius: 99px; background: #e2e8f0; overflow: hidden; }
    .sa-bar > span { display: block; height: 100%; border-radius: 99px; }
    .is-good { color: #059669; } .is-mid { color: #d97706; } .is-bad { color: #dc2626; }
    .bg-good { background: #10b981; } .bg-mid { background: #f59e0b; } .bg-bad { background: #ef4444; }

    .sa-section { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; margin-bottom: 16px; box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04); }
    .sa-section-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
        padding: 14px 20px; border-bottom: 1px solid #e2e8f0;
    }
    .sa-section-head h5 { margin: 0; font-size: 16.5px; font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 8px; }
    .sa-section-head h5 i { color: #2563eb; }
    .sa-section-body { padding: 14px 20px 18px; }

    .sa-check {
        display: grid; grid-template-columns: 112px minmax(0, 1fr) 150px 190px; gap: 12px; align-items: center;
        padding: 11px 12px; border: 1px solid #e2e8f0; border-radius: 10px; margin-bottom: 8px; background: #fff;
    }
    .sa-check.is-ok { background: #f8fffb; border-color: #d1fae5; }
    .sa-sev { display: inline-flex; justify-content: center; padding: 3px 9px; border-radius: 6px; font-size: 12px; font-weight: 700; white-space: nowrap; }
    .sev-critical { background: #fee2e2; color: #b91c1c; }
    .sev-warning { background: #fef3c7; color: #b45309; }
    .sev-info { background: #e0f2fe; color: #0369a1; }
    .sev-ok { background: #dcfce7; color: #166534; }
    .sa-check-title { font-weight: 700; color: #0f172a; font-size: 14px; }
    .sa-check-guide { font-size: 12.5px; color: #64748b; margin-top: 3px; line-height: 1.45; }
    .sa-check-count { text-align: right; }
    .sa-check-count strong { font-size: 19px; font-weight: 800; display: block; line-height: 1.1; }
    .sa-check-count small { color: #64748b; font-size: 12px; }
    .sa-check-actions { display: flex; gap: 6px; justify-content: flex-end; }
    .sa-check-actions .btn { font-size: 12.5px; font-weight: 600; padding: 5px 10px; border-radius: 7px; white-space: nowrap; }

    .sa-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; margin-bottom: 14px; }
    .sa-stat { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px 13px; }
    .sa-stat-lbl { font-size: 12.5px; color: #64748b; font-weight: 600; }
    .sa-stat-val { font-size: 19px; font-weight: 800; color: #0f172a; }

    table.sa-table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
    table.sa-table th { background: #f1f5f9; color: #334155; font-size: 12.5px; font-weight: 700; padding: 9px 10px; border-bottom: 2px solid #cbd5e1; text-align: left; white-space: nowrap; }
    table.sa-table td { padding: 9px 10px; border-top: 1px solid #e2e8f0; vertical-align: top; }
    table.sa-table tr.row-fail td { background: #fef2f2; }
    table.sa-table tr.row-warn td { background: #fffbeb; }
    .sa-pill { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 6px; font-size: 12px; font-weight: 700; white-space: nowrap; }
    .pill-pass { background: #dcfce7; color: #166534; }
    .pill-warn { background: #fef3c7; color: #b45309; }
    .pill-fail { background: #fee2e2; color: #b91c1c; }

    .sa-speed-issues { margin: 6px 0 0; padding-left: 18px; font-size: 12.5px; color: #475569; }
    .sa-speed-issues li { margin-bottom: 2px; }
    .sa-modal-item { display: grid; grid-template-columns: 64px minmax(0, 1fr) auto; gap: 10px; align-items: center; padding: 9px 4px; border-bottom: 1px solid #f1f5f9; }
    .sa-modal-item img { width: 56px; height: 42px; object-fit: contain; border: 1px solid #e2e8f0; border-radius: 6px; background: #f8fafc; }
    .sa-modal-title { font-weight: 600; color: #0f172a; font-size: 13.5px; word-break: break-word; }
    .sa-modal-meta { font-size: 12.5px; color: #64748b; word-break: break-word; }

    @media (max-width: 1200px) {
        .sa-groups { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .sa-check { grid-template-columns: 100px minmax(0, 1fr); }
        .sa-check-count, .sa-check-actions { text-align: left; justify-content: flex-start; }
    }
    @media (max-width: 768px) {
        .sa-hero { grid-template-columns: 1fr; }
        .sa-ring-wrap { border-right: none; border-bottom: 1px solid #e2e8f0; padding: 0 0 14px; }
    }
</style>

<div class="pcoded-main-container sa-page">
    <div class="pcoded-content">
        <div class="page-header">
            <div class="page-block">
                <ul class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a></li>
                    <li class="breadcrumb-item">Hệ thống</li>
                    <li class="breadcrumb-item">Kiểm tra SEO, Tốc độ &amp; Hình ảnh</li>
                </ul>
            </div>
        </div>

        @include('errors.msg')
        @include('admin.site_audit._nav', ['tab' => 'overview'])

        <!-- HỆ THỐNG KIỂM TRA ĐỊNH KỲ & LỊCH SỬ -->
        @php
            $lastSnap = $history->last();
            $deltaLabels = [];
            foreach ($summary['checks'] as $ck => $cv) { $deltaLabels[$ck] = $cv['label']; }
        @endphp
        <div class="sa-section">
            <div class="sa-section-head">
                <h5><i class="fas fa-calendar-check"></i> Kiểm tra định kỳ &amp; xu hướng</h5>
                <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                    <span class="text-muted" style="font-size: 12.5px;">
                        Lần lưu gần nhất: <strong>{{ $lastSnap ? \Carbon\Carbon::parse($lastSnap->created_at)->format('d/m/Y H:i') : 'chưa có' }}</strong>
                    </span>
                    <button type="button" class="btn btn-primary btn-sm font-weight-bold" id="saRunNowBtn">
                        <i class="fas fa-play mr-1"></i> Chạy kiểm tra tổng &amp; lưu lịch sử
                    </button>
                </div>
            </div>
            <div class="sa-section-body">
                <div class="sa-stats">
                    <div class="sa-stat"><div class="sa-stat-lbl">Điểm website</div><div class="sa-stat-val {{ $scoreClass($overall) }}">{{ $overall }}/100</div></div>
                    <div class="sa-stat"><div class="sa-stat-lbl">Google Merchant XML</div><div class="sa-stat-val {{ $merchant ? $scoreClass($merchant['overall']) : '' }}">{{ $merchant ? $merchant['overall'] . '/100' : 'Chưa kiểm tra' }}</div></div>
                    <div class="sa-stat"><div class="sa-stat-lbl">Điểm TB từng trang</div><div class="sa-stat-val {{ $pageStats['total'] ? $scoreClass($pageStats['avg_score']) : '' }}">{{ $pageStats['total'] ? $pageStats['avg_score'] . '/100' : 'Chưa quét' }}</div></div>
                    <div class="sa-stat"><div class="sa-stat-lbl">Trang SEO kém (&lt; 50 điểm)</div><div class="sa-stat-val is-bad">{{ number_format($pageStats['bad']) }}</div></div>
                    <div class="sa-stat"><div class="sa-stat-lbl">Đã quét / tổng URL sitemap</div><div class="sa-stat-val" style="font-size: 16px;">{{ number_format($pageStats['total']) }} / {{ number_format($pageStats['sitemap_total']) }}</div></div>
                </div>

                <div class="row">
                    <div class="col-lg-7 mb-3">
                        @if ($history->count() >= 2)
                            <canvas id="saTrendChart" height="120"></canvas>
                        @else
                            <div class="alert alert-light border mb-0" style="font-size: 13px;">
                                Biểu đồ xu hướng sẽ hiện sau ít nhất 2 lần lưu lịch sử. Hệ thống tự lưu mỗi ngày lúc 05:30, hoặc bấm "Chạy kiểm tra tổng".
                            </div>
                        @endif
                    </div>
                    <div class="col-lg-5 mb-3">
                        <div class="font-weight-bold text-dark mb-2" style="font-size: 14px;">Lịch kiểm tra tự động (cron)</div>
                        <table class="sa-table">
                            <tbody>
                                <tr><td style="width: 70px;"><strong>02:30</strong></td><td>Quét SEO on-page &amp; tốc độ 150 trang/đêm theo sitemap <code>site:audit-pages</code></td></tr>
                                <tr><td><strong>04:10</strong></td><td>Quét dung lượng toàn bộ ảnh <code>site:audit-images</code></td></tr>
                                <tr><td><strong>05:00</strong></td><td>Kiểm tra 8 file XML Merchant / TikTok / Ratings <code>merchant:audit</code></td></tr>
                                <tr><td><strong>05:30</strong></td><td>Lưu điểm vào lịch sử &amp; so sánh hôm trước <code>site:audit-snapshot</code></td></tr>
                            </tbody>
                        </table>
                        @if (!empty($deltas))
                            <div class="font-weight-bold text-dark mt-3 mb-1" style="font-size: 13.5px;">Thay đổi so với lần trước</div>
                            <ul class="mb-0 pl-3" style="font-size: 12.5px;">
                                @foreach (array_slice($deltas, 0, 10, true) as $dk => $dv)
                                    <li class="{{ $dv > 0 ? 'is-bad' : 'is-good' }}">
                                        {{ $dv > 0 ? '▲ +' . $dv : '▼ ' . $dv }} — {{ $deltaLabels[$dk] ?? $dk }}
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- TỔNG QUAN -->
        <div class="sa-hero">
            <div class="sa-ring-wrap">
                @php $oc = $overall >= 85 ? '#10b981' : ($overall >= 60 ? '#f59e0b' : '#ef4444'); @endphp
                <div class="sa-ring" style="--sa-v: {{ $overall }}; --sa-c: {{ $oc }};">
                    <div class="sa-ring-inner">
                        <div class="sa-ring-val">{{ $overall }}</div>
                        <div class="sa-ring-lbl">/ 100 điểm</div>
                    </div>
                </div>
                <div class="mt-2 font-weight-bold {{ $scoreClass($overall) }}">
                    {{ $overall >= 85 ? 'Tốt' : ($overall >= 60 ? 'Cần cải thiện' : 'Nhiều vấn đề') }}
                </div>
                <div class="text-muted" style="font-size: 12px;">Sức khỏe website tổng thể</div>
            </div>
            <div>
                <div class="d-flex flex-wrap align-items-center justify-content-between mb-2" style="gap: 8px;">
                    <div>
                        <h4 class="mb-1 font-weight-bold text-dark">Đánh giá SEO, Tốc độ &amp; Dung lượng ảnh</h4>
                        <div class="text-muted" style="font-size: 13px;">Bấm vào từng mục để xem danh sách cụ thể những chỗ cần khắc phục, kèm link sửa trực tiếp.</div>
                    </div>
                    <a href="{{ route('admin.site_audit.index') }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-sync-alt mr-1"></i> Làm mới</a>
                </div>
                <div class="sa-groups">
                    @foreach ($groupMeta as $g => $gm)
                        @php $gs = $groups[$g]; $gc = $gs >= 85 ? 'good' : ($gs >= 60 ? 'mid' : 'bad'); @endphp
                        <a href="#sec-{{ $g }}" class="sa-group">
                            <div class="sa-group-top">
                                <span class="sa-group-title"><i class="{{ $gm['icon'] }}"></i> {{ $gm['title'] }}</span>
                                <span class="sa-group-score is-{{ $gc }}">{{ $gs }}</span>
                            </div>
                            <div class="sa-bar"><span class="bg-{{ $gc }}" style="width: {{ $gs }}%;"></span></div>
                            <div class="sa-group-desc">{{ $gm['desc'] }}</div>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- SECTIONS: SEO / IMAGE / SPEED -->
        @foreach (['seo', 'image', 'speed'] as $g)
            <div class="sa-section" id="sec-{{ $g }}">
                <div class="sa-section-head">
                    <h5><i class="{{ $groupMeta[$g]['icon'] }}"></i> {{ $groupMeta[$g]['title'] }}
                        <span class="badge {{ $groups[$g] >= 85 ? 'badge-success' : ($groups[$g] >= 60 ? 'badge-warning' : 'badge-danger') }} ml-1">{{ $groups[$g] }}/100</span>
                    </h5>
                    @if ($g === 'image')
                        <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                            <span class="text-muted" style="font-size: 12.5px;">
                                @if ($imgReport)
                                    Quét lần cuối: <strong>{{ \Carbon\Carbon::parse($imgReport['scanned_at'])->format('d/m/Y H:i') }}</strong> ({{ $imgReport['duration'] }}s)
                                @else
                                    Chưa quét lần nào
                                @endif
                            </span>
                            <button type="button" class="btn btn-primary btn-sm font-weight-bold" id="saScanImagesBtn">
                                <i class="fas fa-search mr-1"></i> {{ $imgReport ? 'Quét lại dung lượng ảnh' : 'Quét dung lượng ảnh ngay' }}
                            </button>
                            <a href="{{ route('admin.media_optimize.index') }}" class="btn btn-outline-info btn-sm font-weight-bold">
                                <i class="fas fa-compress-arrows-alt mr-1"></i> Trang Nén &amp; Khôi phục ảnh
                            </a>
                        </div>
                    @endif
                </div>
                <div class="sa-section-body">
                    @if ($g === 'image' && $imgReport)
                        @php $t = $imgReport['totals']; @endphp
                        <div class="sa-stats">
                            <div class="sa-stat"><div class="sa-stat-lbl">Tổng ảnh upload</div><div class="sa-stat-val">{{ number_format($t['files'], 0, ',', '.') }}</div></div>
                            <div class="sa-stat"><div class="sa-stat-lbl">Tổng dung lượng</div><div class="sa-stat-val">{{ $fmtMb($t['bytes']) }}</div></div>
                            <div class="sa-stat"><div class="sa-stat-lbl">Ảnh &gt; 200KB</div><div class="sa-stat-val is-mid">{{ number_format($t['over200'], 0, ',', '.') }}</div></div>
                            <div class="sa-stat"><div class="sa-stat-lbl">Ảnh &gt; 500KB</div><div class="sa-stat-val is-bad">{{ number_format($t['over500'], 0, ',', '.') }}</div></div>
                            <div class="sa-stat"><div class="sa-stat-lbl">Ảnh &gt; 1MB</div><div class="sa-stat-val is-bad">{{ number_format($t['over1m'], 0, ',', '.') }}</div></div>
                            <div class="sa-stat"><div class="sa-stat-lbl">JPG / PNG / WebP</div><div class="sa-stat-val" style="font-size: 15px;">{{ number_format($t['jpg'], 0, ',', '.') }} / {{ number_format($t['png'], 0, ',', '.') }} / {{ number_format($t['webp'], 0, ',', '.') }}</div></div>
                        </div>
                        <details class="mb-3">
                            <summary class="font-weight-bold text-primary" style="cursor: pointer;">Dung lượng theo thư mục upload</summary>
                            <div class="table-responsive mt-2">
                                <table class="sa-table">
                                    <thead><tr><th>Thư mục</th><th>Số ảnh</th><th>Dung lượng</th><th>Ảnh &gt; 200KB</th></tr></thead>
                                    <tbody>
                                        @foreach (array_slice($imgReport['folders'], 0, 15, true) as $folder => $f)
                                            <tr>
                                                <td><code>/upload/{{ $folder }}</code></td>
                                                <td>{{ number_format($f['files'], 0, ',', '.') }}</td>
                                                <td>{{ $fmtMb($f['bytes']) }}</td>
                                                <td class="{{ $f['over200'] > 0 ? 'is-mid font-weight-bold' : '' }}">{{ number_format($f['over200'], 0, ',', '.') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    @elseif ($g === 'image')
                        <div class="alert alert-info" style="font-size: 13.5px;">
                            Mục hình ảnh cần quét file trên ổ đĩa (khoảng 20–60 giây). Bấm <strong>"Quét dung lượng ảnh ngay"</strong> — hệ thống cũng tự quét lúc 04:10 mỗi ngày (lệnh <code>php artisan site:audit-images</code>).
                        </div>
                    @endif

                    @php
                        $quickFixMap = [
                            'seo.product_title_long'    => ['type' => 'product_title', 'btn' => 'Rút gọn tất cả (1 click)'],
                            'seo.product_dup_name'      => ['type' => 'product_dup_name', 'btn' => 'Đặt tên phân biệt (1 click)'],
                            'seo.product_bad_slug'      => ['type' => 'slugs', 'btn' => 'Chuẩn hoá tất cả (1 click)'],
                            'seo.config_long_url'       => ['type' => 'config_slugs', 'btn' => 'Rút gọn URL + 301 (1 click)'],
                            'seo.product_missing_desc'  => ['type' => 'product_desc', 'btn' => 'Tạo mô tả tự động (1 click)'],
                            'seo.category_missing_title'=> ['type' => 'category_seo', 'btn' => 'Điền tự động (1 click)'],
                            'seo.category_missing_desc' => ['type' => 'category_seo', 'btn' => 'Điền tự động (1 click)'],
                            'seo.blog_missing_meta'     => ['type' => 'blog_meta', 'btn' => 'Điền Header & Mô tả (1 click)'],
                            'seo.blog_h1_in_content'    => ['type' => 'blog_h1', 'btn' => 'Chuyển H1 → H2 (1 click)'],
                            'seo.content_img_no_alt'    => ['type' => 'content_img_alt', 'btn' => 'Điền alt theo tên trang (1 click)'],
                            'img.product_avatar_missing'=> ['type' => 'recover_missing_images', 'btn' => 'Khôi phục & Đồng bộ ảnh (1 click)'],
                        ];
                        $importantChecks = [];
                        $minorOrPassedChecks = [];
                        foreach ($checks as $key => $c) {
                            if ($c['group'] !== $g) continue;
                            $isOk = !$c['pending'] && $c['count'] === 0;
                            if ($c['pending'] || (!$isOk && $c['severity'] !== 'info')) {
                                $importantChecks[$key] = $c;
                            } else {
                                $minorOrPassedChecks[$key] = $c;
                            }
                        }
                    @endphp

                    @if (empty($importantChecks))
                        <div class="alert alert-success mb-2" style="font-size: 13.5px; border-radius: 10px;">
                            <i class="fas fa-check-circle mr-1"></i> <strong>Không có lỗi nghiêm trọng hay cần sửa nào trong nhóm này!</strong> Các hạng mục nhỏ/đã đạt chuẩn được thu gọn bên dưới.
                        </div>
                    @endif

                    @foreach ($importantChecks as $key => $c)
                        @php $ok = !$c['pending'] && $c['count'] === 0; @endphp
                        <div class="sa-check {{ $ok ? 'is-ok' : '' }}">
                            <div>
                                @if ($c['pending'])
                                    <span class="sa-sev sev-info">Chưa quét</span>
                                @else
                                    <span class="sa-sev sev-{{ $c['severity'] }}">{{ $sevLabel[$c['severity']] }}</span>
                                @endif
                            </div>
                            <div>
                                <div class="sa-check-title">{{ $c['label'] }}</div>
                                <div class="sa-check-guide">{{ $c['guide'] }}</div>
                            </div>
                            <div class="sa-check-count">
                                @if ($c['pending'])
                                    <small>—</small>
                                @else
                                    <strong class="{{ $c['severity'] === 'critical' ? 'is-bad' : 'is-mid' }}">{{ number_format($c['count'], 0, ',', '.') }}</strong>
                                    <small>/ {{ number_format($c['base'], 0, ',', '.') }} {{ $g === 'speed' ? 'mục' : 'đối tượng' }}</small>
                                @endif
                            </div>
                            <div class="sa-check-actions">
                                @if (!$c['pending'] && $c['count'] > 0)
                                    @if (isset($quickFixMap[$key]))
                                        <button type="button" class="btn btn-success js-sa-quick-fix-all"
                                                data-type="{{ $quickFixMap[$key]['type'] }}"
                                                data-label="{{ $c['count'] }} mục ({{ $c['label'] }})">
                                            <i class="fas fa-magic mr-1"></i> {{ $quickFixMap[$key]['btn'] }}
                                        </button>
                                    @endif
                                    <button type="button" class="btn btn-outline-primary js-sa-list"
                                            data-url="{{ route('admin.site_audit.items', ['check' => $key]) }}"
                                            data-csv="{{ route('admin.site_audit.export', ['check' => $key]) }}">
                                        <i class="fas fa-list mr-1"></i> Xem danh sách
                                    </button>
                                    <a href="{{ route('admin.site_audit.export', ['check' => $key]) }}" class="btn btn-outline-success" title="Tải CSV">
                                        <i class="fas fa-file-csv"></i> CSV
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach

                    @if (!empty($minorOrPassedChecks))
                        <details class="mt-2">
                            <summary class="text-muted font-weight-bold" style="cursor: pointer; font-size: 13px;">
                                Đã ẩn {{ count($minorOrPassedChecks) }} hạng mục đã xử lý / gợi ý nhỏ — bấm để xem
                            </summary>
                            <div class="mt-2">
                                @foreach ($minorOrPassedChecks as $key => $c)
                                    @php $ok = !$c['pending'] && $c['count'] === 0; @endphp
                                    <div class="sa-check {{ $ok ? 'is-ok' : '' }}">
                                        <div>
                                            @if ($ok)
                                                <span class="sa-sev sev-ok"><i class="fas fa-check mr-1"></i> Đạt</span>
                                            @else
                                                <span class="sa-sev sev-{{ $c['severity'] }}">{{ $sevLabel[$c['severity']] }}</span>
                                            @endif
                                        </div>
                                        <div>
                                            <div class="sa-check-title">{{ $c['label'] }}</div>
                                            <div class="sa-check-guide">{{ $c['guide'] }}</div>
                                        </div>
                                        <div class="sa-check-count">
                                            <strong class="{{ $ok ? 'is-good' : 'is-mid' }}">{{ number_format($c['count'], 0, ',', '.') }}</strong>
                                            <small>/ {{ number_format($c['base'], 0, ',', '.') }}</small>
                                        </div>
                                        <div class="sa-check-actions">
                                            @if ($c['count'] > 0)
                                                <button type="button" class="btn btn-outline-primary js-sa-list"
                                                        data-url="{{ route('admin.site_audit.items', ['check' => $key]) }}"
                                                        data-csv="{{ route('admin.site_audit.export', ['check' => $key]) }}">
                                                    <i class="fas fa-list mr-1"></i> Xem
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </details>
                    @endif
                </div>
            </div>
        @endforeach

        <!-- TECH -->
        <div class="sa-section" id="sec-tech">
            <div class="sa-section-head">
                <h5><i class="fas fa-server"></i> Kỹ thuật &amp; server
                    <span class="badge {{ $groups['tech'] >= 85 ? 'badge-success' : ($groups['tech'] >= 60 ? 'badge-warning' : 'badge-danger') }} ml-1">{{ $groups['tech'] }}/100</span>
                </h5>
                <span class="text-muted" style="font-size: 12.5px;">Môi trường hiện tại: <strong>{{ app()->environment() }}</strong></span>
            </div>
            <div class="sa-section-body">
                @php
                    $techIssues = array_values(array_filter($tech, function ($t) { return $t['status'] !== 'pass'; }));
                    $techPassed = array_values(array_filter($tech, function ($t) { return $t['status'] === 'pass'; }));
                @endphp
                @if (empty($techIssues))
                    <div class="alert alert-success mb-2" style="font-size: 13.5px; border-radius: 10px;">
                        <i class="fas fa-check-circle mr-1"></i> <strong>Tất cả {{ count($techPassed) }} hạng mục cấu hình kỹ thuật &amp; server đều đạt!</strong>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="sa-table">
                            <thead>
                                <tr><th style="width: 230px;">Hạng mục cần chú ý</th><th style="width: 105px;">Kết quả</th><th>Chi tiết</th><th style="width: 32%;">Cách khắc phục</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($techIssues as $t)
                                    <tr class="{{ $t['status'] === 'fail' ? 'row-fail' : 'row-warn' }}">
                                        <td class="font-weight-bold text-dark">{{ $t['label'] }}</td>
                                        <td>
                                            @if ($t['status'] === 'warn')
                                                <span class="sa-pill pill-warn"><i class="fas fa-exclamation"></i> Cảnh báo</span>
                                            @else
                                                <span class="sa-pill pill-fail"><i class="fas fa-times"></i> Lỗi</span>
                                            @endif
                                        </td>
                                        <td>{{ $t['detail'] }}</td>
                                        <td class="text-muted">{{ $t['fix'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                @if (!empty($techPassed))
                    <details class="mt-2">
                        <summary class="text-muted font-weight-bold" style="cursor: pointer; font-size: 13px;">
                            Xem {{ count($techPassed) }} hạng mục kỹ thuật đã đạt chuẩn
                        </summary>
                        <div class="table-responsive mt-2">
                            <table class="sa-table">
                                <tbody>
                                    @foreach ($techPassed as $t)
                                        <tr>
                                            <td style="width: 230px;" class="font-weight-bold text-dark">{{ $t['label'] }}</td>
                                            <td style="width: 105px;"><span class="sa-pill pill-pass"><i class="fas fa-check"></i> Đạt</span></td>
                                            <td>{{ $t['detail'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                @endif
            </div>
        </div>

        <!-- SPEED TEST -->
        <div class="sa-section" id="sec-speedtest">
            <div class="sa-section-head">
                <h5><i class="fas fa-stopwatch"></i> Đo tốc độ phản hồi &amp; SEO on-page từng trang</h5>
                <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                    <span class="text-muted" style="font-size: 12.5px;" id="saSpeedMeta">
                        @if ($speedReport)
                            Đo lần cuối: <strong>{{ \Carbon\Carbon::parse($speedReport['tested_at'])->format('d/m/Y H:i') }}</strong> bởi {{ $speedReport['tested_by'] }}
                        @else
                            Chưa đo lần nào
                        @endif
                    </span>
                    <button type="button" class="btn btn-primary btn-sm font-weight-bold" id="saSpeedRunBtn">
                        <i class="fas fa-play mr-1"></i> Đo ngay tất cả
                    </button>
                </div>
            </div>
            <div class="sa-section-body">
                <div class="alert alert-light border" style="font-size: 13px;">
                    Trình duyệt sẽ tải lần lượt từng trang (không dùng cache) để đo <strong>thời gian phản hồi máy chủ (TTFB)</strong>, <strong>dung lượng HTML</strong>
                    và kiểm tra <strong>title, meta description, canonical, H1, alt ảnh, lazy-load, script chặn, og:image, hreflang, schema</strong>.
                    Ngưỡng tốt: TTFB &lt; 0,8s · HTML &lt; 150KB. (Lưu ý: số đo trên máy local thường chậm hơn server thật.)
                </div>
                <div class="d-flex flex-wrap mb-3" style="gap: 8px;">
                    <input type="text" class="form-control" id="saCustomUrl" style="max-width: 520px; border: 1px solid #cbd5e1; border-radius: 8px;"
                           placeholder="Thêm URL cần đo (VD: {{ url('/laptop-dell') }})">
                    <button type="button" class="btn btn-outline-primary btn-sm font-weight-bold" id="saAddUrlBtn"><i class="fas fa-plus mr-1"></i> Thêm &amp; đo</button>
                </div>
                <div class="table-responsive">
                    <table class="sa-table" id="saSpeedTable">
                        <thead>
                            <tr>
                                <th>Trang</th>
                                <th style="width: 90px;">HTTP</th>
                                <th style="width: 110px;">TTFB</th>
                                <th style="width: 110px;">HTML</th>
                                <th style="width: 85px;">Điểm</th>
                                <th>Vấn đề phát hiện</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $savedMap = [];
                                if ($speedReport) {
                                    foreach ($speedReport['results'] as $r) { $savedMap[$r['url']] = $r; }
                                }
                            @endphp
                            @foreach ($speedUrls as $su)
                                @php $saved = $savedMap[$su['url']] ?? null; @endphp
                                <tr data-url="{{ $su['url'] }}" data-label="{{ $su['label'] }}">
                                    <td>
                                        <div class="font-weight-bold text-dark">{{ $su['label'] }}</div>
                                        <a href="{{ $su['url'] }}" target="_blank" rel="noopener" class="text-muted" style="font-size: 12px; word-break: break-all;">{{ $su['url'] }}</a>
                                    </td>
                                    <td class="js-status">{{ $saved ? $saved['status'] : '—' }}</td>
                                    <td class="js-ttfb">{!! $saved ? number_format($saved['ttfb'], 2, ',', '.') . 's' : '—' !!}</td>
                                    <td class="js-bytes">{!! $saved ? number_format($saved['bytes'] / 1024, 0, ',', '.') . ' KB' : '—' !!}</td>
                                    <td class="js-score">{!! $saved ? '<strong>' . $saved['score'] . '</strong>' : '—' !!}</td>
                                    <td class="js-issues">
                                        @if ($saved)
                                            @if (count($saved['issues']))
                                                <ul class="sa-speed-issues">@foreach ($saved['issues'] as $is)<li>{{ $is }}</li>@endforeach</ul>
                                            @else
                                                <span class="sa-pill pill-pass">Không phát hiện vấn đề</span>
                                            @endif
                                        @else
                                            <span class="text-muted">Chưa đo</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@include('admin.site_audit._list_modal')

<script>
(function() {
    var CSRF = '{{ csrf_token() }}';
    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function(c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    /* ---------------- QUÉT ẢNH ---------------- */
    $('#saScanImagesBtn').on('click', function() {
        var $b = $(this);
        $b.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Đang quét ảnh (20–60 giây)...');
        $.ajax({
            url: "{{ route('admin.site_audit.scan_images') }}",
            type: 'POST',
            data: { _token: CSRF },
            timeout: 900000,
            success: function(res) {
                alert((res && res.message) || 'Đã quét xong.');
                window.location.hash = 'sec-image';
                window.location.reload();
            },
            error: function() {
                $b.prop('disabled', false).html('<i class="fas fa-search mr-1"></i> Quét lại dung lượng ảnh');
                alert('Quét ảnh bị gián đoạn (có thể do quá thời gian chờ). Hãy chạy lệnh: php artisan site:audit-images');
            }
        });
    });

    /* ---------------- ĐO TỐC ĐỘ & SEO ON-PAGE ---------------- */
    function analyze(html, url) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var issues = [];
        var stats = {};

        var title = (doc.querySelector('title') || {}).textContent || '';
        title = title.trim();
        stats.title_len = title.length;
        if (!title) issues.push('Thiếu thẻ <title>');
        else if (title.length > 65) issues.push('Title dài ' + title.length + ' ký tự (> 65): "' + title.slice(0, 70) + '…"');
        else if (title.length < 15) issues.push('Title quá ngắn (' + title.length + ' ký tự)');

        var descEl = doc.querySelector('meta[name="description"]');
        var desc = descEl ? (descEl.getAttribute('content') || '').trim() : '';
        stats.desc_len = desc.length;
        if (!desc) issues.push('Thiếu meta description');
        else if (desc.length > 170) issues.push('Meta description dài ' + desc.length + ' ký tự (> 170)');
        else if (desc.length < 70) issues.push('Meta description ngắn ' + desc.length + ' ký tự (< 70)');

        if (doc.querySelectorAll('meta[name="description"]').length > 1) issues.push('Có ' + doc.querySelectorAll('meta[name="description"]').length + ' thẻ meta description (trùng)');
        if (doc.querySelectorAll('title').length > 1) issues.push('Có ' + doc.querySelectorAll('title').length + ' thẻ <title> (trùng)');

        var canonical = doc.querySelector('link[rel="canonical"]');
        if (!canonical) issues.push('Thiếu thẻ canonical');

        var robots = doc.querySelector('meta[name="robots"]');
        if (robots && /noindex/i.test(robots.getAttribute('content') || '')) issues.push('Trang đang đặt noindex (Google sẽ không index)');

        var h1 = doc.querySelectorAll('h1').length;
        stats.h1 = h1;
        if (h1 === 0) issues.push('Không có thẻ H1');
        else if (h1 > 1) issues.push('Có ' + h1 + ' thẻ H1 (nên chỉ 1)');

        var imgs = doc.querySelectorAll('img');
        var validImgs = 0, noAlt = 0, noLazy = 0;
        imgs.forEach(function(im, idx) {
            if (!im.getAttribute('src') && !im.hasAttribute('data-src')) return;
            validImgs++;
            if (!im.hasAttribute('alt')) noAlt++;
            var lazy = (im.getAttribute('loading') === 'lazy') || im.hasAttribute('data-src') || /lazy/.test(im.className || '') || im.hasAttribute('fetchpriority');
            if (!lazy && idx > 4) noLazy++;
        });
        stats.imgs = validImgs; stats.img_no_alt = noAlt; stats.img_no_lazy = noLazy;
        if (noAlt) issues.push(noAlt + '/' + validImgs + ' ảnh thiếu alt — đề xuất tự thêm theo tên trang: "' + (title ? title.slice(0, 60) : url) + '"');
        if (validImgs > 180) issues.push('Trang tải một lúc ' + validImgs + ' thẻ ảnh — nên phân trang');

        var syncHead = 0;
        doc.querySelectorAll('head script[src]').forEach(function(s) {
            if (/jquery/i.test(s.getAttribute('src') || '')) return;
            if (!s.hasAttribute('defer') && !s.hasAttribute('async')) syncHead++;
        });
        var cssLinks = doc.querySelectorAll('link[rel="stylesheet"]').length;
        stats.sync_head_js = syncHead; stats.css = cssLinks;
        if (syncHead) issues.push(syncHead + ' script trong <head> chặn hiển thị (thiếu defer/async)');

        var inlineCss = 0;
        doc.querySelectorAll('style').forEach(function(s) { inlineCss += (s.textContent || '').length; });
        stats.inline_css_kb = Math.round(inlineCss / 1024);

        var og = doc.querySelector('meta[property="og:image"]');
        if (og && !/^https?:\/\//i.test(og.getAttribute('content') || '')) issues.push('og:image không phải URL tuyệt đối');

        var links = doc.querySelectorAll('a[href]').length;
        stats.links = links;

        return { issues: issues, stats: stats };
    }

    function scoreOf(ttfb, kb, issueCount, status) {
        if (status >= 400 || status === 0) return 0;
        var s = 100;
        if (ttfb > 3) s -= 35; else if (ttfb > 1.5) s -= 22; else if (ttfb > 0.8) s -= 10;
        if (kb > 1000) s -= 30; else if (kb > 500) s -= 20; else if (kb > 150) s -= 10;
        s -= Math.min(35, issueCount * 4);
        return Math.max(0, Math.round(s));
    }

    function badgeTtfb(t) { var c = t > 1.5 ? 'pill-fail' : (t > 0.8 ? 'pill-warn' : 'pill-pass'); return '<span class="sa-pill ' + c + '">' + t.toFixed(2).replace('.', ',') + 's</span>'; }
    function badgeKb(kb) { var c = kb > 500 ? 'pill-fail' : (kb > 150 ? 'pill-warn' : 'pill-pass'); return '<span class="sa-pill ' + c + '">' + Math.round(kb).toLocaleString('vi-VN') + ' KB</span>'; }
    function badgeScore(s) { var c = s >= 85 ? 'is-good' : (s >= 60 ? 'is-mid' : 'is-bad'); return '<strong class="' + c + '" style="font-size:16px;">' + s + '</strong>'; }

    async function measure($row) {
        var url = $row.data('url');
        $row.find('.js-status').html('<i class="fas fa-spinner fa-spin text-primary"></i>');
        $row.find('.js-ttfb, .js-bytes, .js-score').text('…');
        $row.find('.js-issues').html('<span class="text-muted">Đang đo...</span>');
        var t0 = performance.now();
        try {
            var resp = await fetch(url, { cache: 'no-store', credentials: 'omit', redirect: 'follow' });
            var ttfb = (performance.now() - t0) / 1000;
            var text = await resp.text();
            var total = (performance.now() - t0) / 1000;
            var bytes = new Blob([text]).size;
            var a = analyze(text, url);
            if (resp.redirected) a.issues.unshift('Bị chuyển hướng tới: ' + resp.url);
            var kb = bytes / 1024;
            if (ttfb > 1.5) a.issues.unshift('Máy chủ phản hồi chậm (TTFB ' + ttfb.toFixed(2) + 's)');
            if (kb > 500) a.issues.unshift('HTML rất nặng ' + Math.round(kb) + 'KB — nên phân trang / tải AJAX');
            var score = scoreOf(ttfb, kb, a.issues.length, resp.status);

            $row.find('.js-status').html('<span class="sa-pill ' + (resp.ok ? 'pill-pass' : 'pill-fail') + '">' + resp.status + '</span>');
            $row.find('.js-ttfb').html(badgeTtfb(ttfb));
            $row.find('.js-bytes').html(badgeKb(kb));
            $row.find('.js-score').html(badgeScore(score));
            $row.find('.js-issues').html(a.issues.length
                ? '<ul class="sa-speed-issues">' + a.issues.map(function(i) { return '<li>' + esc(i) + '</li>'; }).join('') + '</ul>'
                : '<span class="sa-pill pill-pass">Không phát hiện vấn đề</span>');

            return { label: $row.data('label'), url: url, status: resp.status, ttfb: +ttfb.toFixed(3), total: +total.toFixed(3), bytes: bytes, score: score, issues: a.issues, stats: a.stats };
        } catch (e) {
            $row.find('.js-status').html('<span class="sa-pill pill-fail">Lỗi</span>');
            $row.find('.js-issues').html('<span class="text-danger">Không tải được trang: ' + esc(e.message) + '</span>');
            return { label: $row.data('label'), url: url, status: 0, ttfb: 0, total: 0, bytes: 0, score: 0, issues: ['Không tải được trang: ' + e.message], stats: {} };
        }
    }

    async function runAll() {
        var $btn = $('#saSpeedRunBtn');
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Đang đo...');
        var results = [];
        var rows = $('#saSpeedTable tbody tr').toArray();
        for (var i = 0; i < rows.length; i++) {
            results.push(await measure($(rows[i])));
        }
        $btn.prop('disabled', false).html('<i class="fas fa-play mr-1"></i> Đo ngay tất cả');
        $.post("{{ route('admin.site_audit.save_speed') }}", { _token: CSRF, results: results }, function(res) {
            if (res && res.success) $('#saSpeedMeta').html('Đo lần cuối: <strong>vừa xong</strong> (đã lưu)');
        });
    }

    $('#saSpeedRunBtn').on('click', runAll);

    $('#saAddUrlBtn').on('click', function() {
        var u = $.trim($('#saCustomUrl').val());
        if (!u) return;
        if (u.indexOf('http') !== 0) u = window.location.origin + (u.charAt(0) === '/' ? '' : '/') + u;
        if (u.indexOf(window.location.origin) !== 0) {
            alert('Chỉ đo được các trang cùng tên miền: ' + window.location.origin);
            return;
        }
        var $row = $('<tr>').attr('data-url', u).attr('data-label', 'URL tuỳ chọn').html(
            '<td><div class="font-weight-bold text-dark">URL tuỳ chọn</div><a href="' + esc(u) + '" target="_blank" class="text-muted" style="font-size:12px;word-break:break-all;">' + esc(u) + '</a></td>' +
            '<td class="js-status">—</td><td class="js-ttfb">—</td><td class="js-bytes">—</td><td class="js-score">—</td><td class="js-issues"></td>'
        );
        $('#saSpeedTable tbody').append($row);
        $('#saCustomUrl').val('');
        measure($row);
    });
})();
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@2.9.4/dist/Chart.min.js"></script>
<script>
(function() {
    $('#saRunNowBtn').on('click', function() {
        var $b = $(this);
        $b.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Đang kiểm tra (30–60 giây)...');
        $.ajax({
            url: "{{ route('admin.site_audit.run_now') }}", type: 'POST', timeout: 900000,
            data: { _token: '{{ csrf_token() }}', merchant: 1 },
            success: function(res) { alert((res && res.message) || 'Đã xong'); window.location.reload(); },
            error: function() { $b.prop('disabled', false).html('<i class="fas fa-play mr-1"></i> Chạy kiểm tra tổng & lưu lịch sử'); alert('Bị gián đoạn — có thể chạy lệnh: php artisan merchant:audit && php artisan site:audit-snapshot'); }
        });
    });

    var el = document.getElementById('saTrendChart');
    if (el && window.Chart) {
        var hist = @json($history);
        var labels = hist.map(function(h) { var d = new Date(h.created_at.replace(' ', 'T')); return ('0' + d.getDate()).slice(-2) + '/' + ('0' + (d.getMonth() + 1)).slice(-2); });
        var ds = function(key, label, color) {
            return { label: label, data: hist.map(function(h) { return h[key]; }), borderColor: color, backgroundColor: 'transparent', borderWidth: 2, pointRadius: 2, spanGaps: true };
        };
        new Chart(el, {
            type: 'line',
            data: { labels: labels, datasets: [
                ds('overall', 'Tổng', '#1d4ed8'), ds('seo', 'SEO', '#059669'), ds('image', 'Ảnh', '#d97706'),
                ds('speed', 'Tốc độ', '#dc2626'), ds('merchant', 'Merchant', '#7c3aed'), ds('pages', 'Từng trang', '#0891b2')
            ] },
            options: { responsive: true, legend: { position: 'bottom', labels: { boxWidth: 12 } }, scales: { yAxes: [{ ticks: { min: 0, max: 100 } }] } }
        });
    }
})();
</script>
@endsection
