@extends('templates.admin.master')
@section('content')
@php
    $sevLabel = ['critical' => 'Bị từ chối', 'warning' => 'Cảnh báo', 'info' => 'Gợi ý'];
    $scoreCls = function ($s) { return $s === null ? '' : ($s >= 80 ? 'is-good' : ($s >= 50 ? 'is-mid' : 'is-bad')); };
@endphp
<style>
    .mf-page { font-size: 14px; color: #1e293b; }
    .mf-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; margin-bottom: 16px; box-shadow: 0 2px 10px rgba(15,23,42,.04); }
    .mf-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; padding: 14px 20px; border-bottom: 1px solid #e2e8f0; }
    .mf-head h5 { margin: 0; font-size: 16.5px; font-weight: 700; color: #0f172a; }
    .mf-body { padding: 14px 20px 18px; }
    .is-good { color: #059669; } .is-mid { color: #d97706; } .is-bad { color: #dc2626; }
    .mf-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 10px; }
    .mf-feed { border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 14px; background: #f8fafc; cursor: pointer; text-decoration: none; color: inherit; display: block; }
    .mf-feed:hover { border-color: #93c5fd; text-decoration: none; color: inherit; }
    .mf-feed-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
    .mf-feed-file { font-weight: 800; color: #0f172a; font-size: 14px; word-break: break-all; }
    .mf-feed-label { font-size: 12px; color: #64748b; }
    .mf-feed-score { font-size: 26px; font-weight: 800; line-height: 1; }
    .mf-feed-nums { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 8px; font-size: 12px; }
    .mf-pill { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 6px; font-size: 12px; font-weight: 700; white-space: nowrap; }
    .pill-crit { background: #fee2e2; color: #b91c1c; } .pill-warn { background: #fef3c7; color: #b45309; } .pill-info { background: #e0f2fe; color: #0369a1; } .pill-ok { background: #dcfce7; color: #166534; } .pill-gray { background: #f1f5f9; color: #475569; }
    .mf-issue { border: 1px solid #e2e8f0; border-radius: 9px; padding: 9px 12px; margin-bottom: 7px; display: grid; grid-template-columns: 100px minmax(0, 1fr) 90px 170px; gap: 10px; align-items: center; }
    .mf-issue-title { font-weight: 700; color: #0f172a; font-size: 13.5px; }
    .mf-issue-fix { font-size: 12.5px; color: #475569; margin-top: 2px; }
    .mf-feed-alert { border-radius: 9px; padding: 9px 12px; margin-bottom: 7px; font-size: 13px; }
    .mf-feed-alert.critical { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
    .mf-feed-alert.warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; }
    .mf-feed-alert.info { background: #f0f9ff; border: 1px solid #bae6fd; color: #075985; }
    @media (max-width: 1100px) { .mf-issue { grid-template-columns: 90px minmax(0, 1fr); } }
</style>

<div class="pcoded-main-container mf-page">
    <div class="pcoded-content">
        <div class="page-header">
            <div class="page-block">
                <ul class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.site_audit.index') }}">Kiểm tra SEO</a></li>
                    <li class="breadcrumb-item">Google Merchant XML</li>
                </ul>
            </div>
        </div>
        @include('errors.msg')
        @include('admin.site_audit._nav', ['tab' => 'merchant'])

        <div class="mf-card">
            <div class="mf-head">
                <div>
                    <h5><i class="fab fa-google text-primary mr-1"></i> Đánh giá file XML Google Merchant / TikTok / Product Ratings</h5>
                    <div class="text-muted" style="font-size: 12.5px;">
                        Render đúng file Google tải về, kiểm tra từng item theo quy chuẩn Merchant Center và đối chiếu giá với website. Tự kiểm tra mỗi ngày lúc 05:00.
                        @if ($report)
                            Lần cuối: <strong>{{ \Carbon\Carbon::parse($report['checked_at'])->format('d/m/Y H:i') }}</strong> ({{ $report['duration'] }}s)
                        @endif
                    </div>
                </div>
                <div class="d-flex align-items-center" style="gap: 10px;">
                    @if ($report)
                        <span class="mf-feed-score {{ $scoreCls($report['overall']) }}">{{ $report['overall'] }}<small style="font-size: 13px; color: #94a3b8;">/100</small></span>
                    @endif
                    <button type="button" class="btn btn-primary btn-sm font-weight-bold" id="mfRunBtn"><i class="fas fa-play mr-1"></i> Kiểm tra lại ngay</button>
                </div>
            </div>
            <div class="mf-body">
                @if (!$report)
                    <div class="alert alert-info mb-0">Chưa có báo cáo. Bấm <strong>"Kiểm tra lại ngay"</strong> (khoảng 20–40 giây) hoặc chạy <code>php artisan merchant:audit</code>.</div>
                @else
                    <div class="mf-grid">
                        @foreach ($report['feeds'] as $fk => $f)
                            <a href="#feed-{{ $fk }}" class="mf-feed">
                                <div class="mf-feed-top">
                                    <div>
                                        <div class="mf-feed-file">{{ $f['file'] }}</div>
                                        <div class="mf-feed-label">{{ $f['label'] }}</div>
                                    </div>
                                    <div class="mf-feed-score {{ $scoreCls($f['score']) }}">{{ $f['score'] === null ? '—' : $f['score'] }}</div>
                                </div>
                                <div class="mf-feed-nums">
                                    <span class="mf-pill pill-gray">{{ number_format($f['items']) }} {{ $f['platform'] === 'reviews' ? 'đánh giá' : 'item' }}</span>
                                    @if ($f['items_critical'])<span class="mf-pill pill-crit">{{ number_format($f['items_critical']) }} lỗi nặng</span>@endif
                                    @if ($f['items_warning'])<span class="mf-pill pill-warn">{{ number_format($f['items_warning']) }} cảnh báo</span>@endif
                                    <span class="mf-pill pill-gray">{{ $f['gen_seconds'] }}s · {{ number_format($f['bytes'] / 1024) }}KB</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        @if ($report)
            @foreach ($report['feeds'] as $fk => $f)
                <div class="mf-card" id="feed-{{ $fk }}">
                    <div class="mf-head">
                        <div>
                            <h5>
                                {{ $f['file'] }}
                                <span class="mf-pill {{ $f['platform'] === 'google' ? 'pill-info' : ($f['platform'] === 'tiktok' ? 'pill-gray' : 'pill-warn') }} ml-1">{{ strtoupper($f['platform']) }}</span>
                            </h5>
                            <div class="text-muted" style="font-size: 12.5px;">{{ $f['label'] }} · <a href="{{ $f['url'] }}" target="_blank" rel="noopener">{{ $f['url'] }}</a></div>
                        </div>
                        <div class="d-flex align-items-center" style="gap: 8px;">
                            <span class="mf-feed-score {{ $scoreCls($f['score']) }}">{{ $f['score'] === null ? '—' : $f['score'] }}</span>
                            @if (!empty($f['lists']))
                                <a href="{{ route('admin.site_audit.merchant_export', ['feed' => $fk]) }}" class="btn btn-outline-success btn-sm"><i class="fas fa-file-csv mr-1"></i> CSV toàn bộ lỗi</a>
                            @endif
                        </div>
                    </div>
                    <div class="mf-body">
                        @foreach ($f['feed_issues'] as $fi)
                            <div class="mf-feed-alert {{ $fi[0] }}">
                                <strong>{{ $fi[0] === 'critical' ? 'Lỗi cấp feed' : ($fi[0] === 'warning' ? 'Cảnh báo' : 'Lưu ý') }}:</strong> {{ $fi[1] }}
                            </div>
                        @endforeach

                        @forelse ($f['rule_counts'] as $rule => $cnt)
                            @php $rd = $rules[$rule] ?? ['info', $rule, '']; @endphp
                            <div class="mf-issue">
                                <div><span class="mf-pill {{ $rd[0] === 'critical' ? 'pill-crit' : ($rd[0] === 'warning' ? 'pill-warn' : 'pill-info') }}">{{ $sevLabel[$rd[0]] }}</span></div>
                                <div>
                                    <div class="mf-issue-title">{{ $rd[1] }}</div>
                                    <div class="mf-issue-fix"><b class="text-primary">Cách sửa:</b> {{ $rd[2] }}</div>
                                </div>
                                <div class="text-right">
                                    <strong class="{{ $rd[0] === 'critical' ? 'is-bad' : ($rd[0] === 'warning' ? 'is-mid' : '') }}" style="font-size: 18px;">{{ number_format($cnt) }}</strong>
                                    <div class="text-muted" style="font-size: 11.5px;">/ {{ number_format($f['items']) }}</div>
                                </div>
                                <div class="text-right">
                                    <button type="button" class="btn btn-outline-primary btn-sm js-sa-list"
                                            data-url="{{ route('admin.site_audit.merchant_items', ['feed' => $fk, 'rule' => $rule]) }}"
                                            data-csv="{{ route('admin.site_audit.merchant_export', ['feed' => $fk]) }}">
                                        <i class="fas fa-list mr-1"></i> Xem item lỗi
                                    </button>
                                </div>
                            </div>
                        @empty
                            @if (empty($f['feed_issues']))
                                <div class="text-success font-weight-bold"><i class="fas fa-check-circle mr-1"></i> Không phát hiện lỗi.</div>
                            @endif
                        @endforelse
                    </div>
                </div>
            @endforeach
        @endif
    </div>
</div>

@include('admin.site_audit._list_modal')

<script>
$('#mfRunBtn').on('click', function() {
    var $b = $(this);
    $b.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Đang kiểm tra 8 feed...');
    $.ajax({
        url: "{{ route('admin.site_audit.merchant_run') }}", type: 'POST', timeout: 900000,
        data: { _token: '{{ csrf_token() }}' },
        success: function(res) { alert((res && res.message) || 'Đã xong'); window.location.reload(); },
        error: function() { $b.prop('disabled', false).html('<i class="fas fa-play mr-1"></i> Kiểm tra lại ngay'); alert('Bị gián đoạn — chạy lệnh php artisan merchant:audit trên server.'); }
    });
});
</script>
@endsection
