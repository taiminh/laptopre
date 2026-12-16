@extends('templates.admin.master')
@section('content')
@php
    $deltaBadge = function ($val) {
        if ($val === null) return '';
        if ($val > 0) {
            return '<span class="adm-pill is-green"><i class="feather icon-trending-up"></i> +' . $val . '%</span>';
        } elseif ($val < 0) {
            return '<span class="adm-pill is-red"><i class="feather icon-trending-down"></i> ' . $val . '%</span>';
        }
        return '<span class="adm-pill is-gray">0%</span>';
    };

    $orderStatusMap = [
        0 => ['label' => 'Mới đặt',    'cls' => 'is-amber'],
        1 => ['label' => 'Đang xử lý', 'cls' => 'is-blue'],
        2 => ['label' => 'Hoàn thành', 'cls' => 'is-green'],
        3 => ['label' => 'Đã hủy',     'cls' => 'is-red'],
    ];

    $buildFilterUrl = function (array $overrides = []) use ($period, $filterType, $actionMode) {
        $params = array_merge([
            'range'       => $period['range'],
            'from'        => $period['fromStr'],
            'to'          => $period['toStr'],
            'type'        => $filterType,
            'action_mode' => $actionMode,
        ], $overrides);
        if (($params['range'] ?? '') !== 'custom') {
            unset($params['from'], $params['to']);
        }
        if (empty($params['type'])) unset($params['type']);
        if (($params['action_mode'] ?? 'all') === 'all') unset($params['action_mode']);
        return route('admin.index.index', $params);
    };

    $voucherQuickCount = \App\Services\VoucherService::tablesReady() ? \App\Model\Voucher::where('is_active', 1)->count() : 0;
    $voucherQuickUsed  = \App\Services\VoucherService::tablesReady() ? \App\Model\VoucherUsage::count() : 0;
@endphp

<style>
    .adm-seg-group {
        display: inline-flex;
        align-items: center;
        background: #f2f4f7;
        padding: 3px;
        border-radius: 10px;
        gap: 2px;
    }
    .adm-seg-btn {
        padding: 5px 12px;
        border-radius: 7px;
        font-size: 12.5px;
        font-weight: 600;
        color: #475467 !important;
        text-decoration: none !important;
        transition: all 0.14s ease;
        border: 0;
        background: transparent;
        cursor: pointer;
    }
    .adm-seg-btn:hover { color: #101828 !important; }
    .adm-seg-btn.is-active {
        background: #ffffff;
        color: #101828 !important;
        box-shadow: 0 1px 3px rgba(16, 24, 40, 0.10);
    }

    .adm-filter-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        padding: 14px 18px;
        background: #ffffff;
        border: 1px solid #eaecf0;
        border-radius: 14px;
        margin-bottom: 20px;
        box-shadow: 0 1px 2px rgba(16, 24, 40, 0.04);
    }
    .adm-filter-bar input[type="date"],
    .adm-filter-bar select {
        height: 34px;
        padding: 0 10px;
        border: 1px solid #d0d5dd;
        border-radius: 8px;
        font-size: 12.5px;
        color: #101828;
        background: #ffffff;
        outline: none;
    }
    .adm-filter-bar input[type="date"]:focus,
    .adm-filter-bar select:focus { border-color: #0159a0; }

    /* Action Center tối giản trên nền trắng */
    .adm-action-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 20px;
    }
    @media (max-width: 1024px) { .adm-action-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 575px)  { .adm-action-grid { grid-template-columns: 1fr; } }

    .adm-action-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 15px 18px;
        background: #ffffff;
        border: 1px solid #eaecf0;
        border-radius: 14px;
        text-decoration: none !important;
        transition: border-color 0.15s ease, box-shadow 0.15s ease, transform 0.14s ease;
    }
    .adm-action-card:hover {
        border-color: #d0d5dd;
        box-shadow: 0 6px 18px rgba(16, 24, 40, 0.06);
        transform: translateY(-1px);
    }
    .adm-action-meta { min-width: 0; }
    .adm-action-lbl {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 600;
        color: #667085;
    }
    .adm-action-dot { width: 7px; height: 7px; border-radius: 50%; flex-shrink: 0; }
    .adm-action-dot.is-red   { background: #ef4444; }
    .adm-action-dot.is-amber { background: #f59e0b; }
    .adm-action-dot.is-green { background: #10b981; }
    .adm-action-num {
        font-size: 24px;
        font-weight: 700;
        letter-spacing: -0.02em;
        color: #101828;
        margin-top: 4px;
        line-height: 1.15;
        font-variant-numeric: tabular-nums;
    }
    .adm-action-ico {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: #f9fafb;
        border: 1px solid #eaecf0;
        color: #344054;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        flex-shrink: 0;
    }

    .adm-prod-thumb {
        width: 38px;
        height: 38px;
        border-radius: 8px;
        object-fit: contain;
        border: 1px solid #eaecf0;
        background: #ffffff;
        flex-shrink: 0;
    }
    .adm-bar {
        width: 84px;
        height: 6px;
        border-radius: 99px;
        background: #eaecf0;
        overflow: hidden;
        display: inline-block;
        vertical-align: middle;
    }
    .adm-bar > span {
        display: block;
        height: 100%;
        border-radius: 99px;
        background: #0159a0;
    }
    .adm-health-box {
        padding: 16px 18px;
        border-radius: 12px;
        border: 1px solid #eaecf0;
        background: #fcfcfd;
        height: 100%;
    }
</style>

<div class="pcoded-main-container">
    <div class="pcoded-content">

        @if(session('msg'))
            <div class="alert alert-success alert-dismissible fade show mb-3" style="border-radius:10px;border:1px solid #abefc6;background:#ecfdf3;color:#027a48;" role="alert">
                <i class="feather icon-check-circle mr-1"></i> {{ session('msg') }}
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        @endif

        {{-- 1. PAGE HEADER & PRESET PERIODS --}}
        <div class="adm-page-hd">
            <div>
                <h1 class="adm-page-title">Tổng quan vận hành</h1>
                <p class="adm-page-sub">
                    Kỳ báo cáo: <strong style="color:#101828;">{{ $period['label'] }}</strong>
                    ({{ $period['start']->format('d/m/Y') }} – {{ $period['end']->format('d/m/Y') }})
                    @if($filterType)
                        · Ngành hàng: <strong style="color:#0159a0;">{{ $typeLabels[$filterType] ?? $filterType }}</strong>
                    @endif
                </p>
            </div>

            <div class="adm-seg-group">
                <a href="{{ $buildFilterUrl(['range' => 'today']) }}" class="adm-seg-btn {{ $period['range'] === 'today' ? 'is-active' : '' }}">Hôm nay</a>
                <a href="{{ $buildFilterUrl(['range' => '7d']) }}" class="adm-seg-btn {{ $period['range'] === '7d' ? 'is-active' : '' }}">7 ngày</a>
                <a href="{{ $buildFilterUrl(['range' => '30d']) }}" class="adm-seg-btn {{ $period['range'] === '30d' ? 'is-active' : '' }}">30 ngày</a>
                <a href="{{ $buildFilterUrl(['range' => '90d']) }}" class="adm-seg-btn {{ $period['range'] === '90d' ? 'is-active' : '' }}">90 ngày</a>
                <a href="{{ $buildFilterUrl(['range' => 'all']) }}" class="adm-seg-btn {{ $period['range'] === 'all' ? 'is-active' : '' }}">Tất cả</a>
            </div>
        </div>

        {{-- BỘ LỌC NGÀY, NGÀNH HÀNG & XUẤT EXCEL --}}
        <form method="GET" action="{{ route('admin.index.index') }}" class="adm-filter-bar">
            <input type="hidden" name="range" value="custom">
            <span style="font-size:12px;font-weight:600;color:#667085;">Từ ngày</span>
            <input type="date" name="from" value="{{ $period['fromStr'] }}">
            <span style="font-size:12px;font-weight:600;color:#667085;">Đến</span>
            <input type="date" name="to" value="{{ $period['toStr'] }}">

            <select name="type">
                <option value="">Tất cả ngành hàng</option>
                @foreach($typeBreakdown as $tb)
                    <option value="{{ $tb['type'] }}" {{ $filterType === $tb['type'] ? 'selected' : '' }}>
                        {{ $tb['label'] }} ({{ number_format($tb['total']) }})
                    </option>
                @endforeach
            </select>

            <button type="submit" class="adm-btn is-sm is-primary">
                <i class="feather icon-filter"></i> Áp dụng lọc
            </button>

            @if($filterType || $period['range'] !== '7d' || $actionMode !== 'all')
                <a href="{{ route('admin.index.index') }}" class="adm-btn is-sm">Đặt lại</a>
            @endif

            <a href="{{ route('admin.index.export_updated', ['range' => $period['range'], 'from' => $period['fromStr'], 'to' => $period['toStr'], 'type' => $filterType]) }}"
               class="adm-btn is-sm ml-auto">
                <i class="feather icon-download"></i> Xuất CSV cập nhật ({{ number_format((int) $prodSummary->updated_period) }})
            </a>
        </form>

        {{-- 2. ACTION CENTER: VIỆC CẦN XỬ LÝ NGAY --}}
        <div class="adm-action-grid">
            <a href="{{ route('admin.order.index') }}" class="adm-action-card">
                <div class="adm-action-meta">
                    <span class="adm-action-lbl">
                        <span class="adm-action-dot {{ (int)$orderSummary->pending_count > 0 ? 'is-red' : 'is-green' }}"></span>
                        Đơn hàng chờ xử lý
                    </span>
                    <div class="adm-action-num">{{ number_format((int) $orderSummary->pending_count) }}</div>
                </div>
                <span class="adm-action-ico"><i class="feather icon-shopping-cart"></i></span>
            </a>

            <a href="{{ route('admin.review.index') }}" class="adm-action-card">
                <div class="adm-action-meta">
                    <span class="adm-action-lbl">
                        <span class="adm-action-dot {{ $pendingReviews > 0 ? 'is-amber' : 'is-green' }}"></span>
                        Đánh giá chờ duyệt
                    </span>
                    <div class="adm-action-num">{{ number_format($pendingReviews) }}</div>
                </div>
                <span class="adm-action-ico"><i class="feather icon-message-square"></i></span>
            </a>

            <a href="{{ route('admin.b2b_contact.index') }}" class="adm-action-card">
                <div class="adm-action-meta">
                    <span class="adm-action-lbl">
                        <span class="adm-action-dot {{ $pendingB2b > 0 ? 'is-amber' : 'is-green' }}"></span>
                        Báo giá B2B mới
                    </span>
                    <div class="adm-action-num">{{ number_format($pendingB2b) }}</div>
                </div>
                <span class="adm-action-ico"><i class="feather icon-briefcase"></i></span>
            </a>

            <a href="{{ \Illuminate\Support\Facades\Route::has('admin.complaint.index') ? route('admin.complaint.index') : route('admin.voucher.index') }}" class="adm-action-card">
                <div class="adm-action-meta">
                    <span class="adm-action-lbl">
                        <span class="adm-action-dot {{ $pendingComplaints > 0 ? 'is-red' : 'is-green' }}"></span>
                        Khiếu nại / Liên hệ mới
                    </span>
                    <div class="adm-action-num">{{ number_format($pendingComplaints) }}</div>
                </div>
                <span class="adm-action-ico"><i class="feather icon-alert-circle"></i></span>
            </a>
        </div>

        {{-- 3. 6 THẺ KPI TỔNG QUAN (TRẮNG TỐI GIẢN) --}}
        <div class="adm-kpi-row is-3col">
            <div class="adm-kpi-box">
                <div>
                    <div class="adm-kpi-hd">
                        <span class="adm-kpi-lbl">Sản phẩm cập nhật trong kỳ</span>
                        <span class="adm-kpi-ico"><i class="feather icon-box"></i></span>
                    </div>
                    <div class="d-flex align-items-baseline flex-wrap" style="gap: 8px;">
                        <span class="adm-kpi-val">{{ number_format((int) $prodSummary->updated_period) }}</span>
                        {!! $deltaBadge($deltas['prod_updated']) !!}
                    </div>
                </div>
                <div class="adm-kpi-foot">
                    <span>Thêm mới: <strong>+{{ number_format((int) $prodSummary->created_period) }}</strong></span>
                    <span>Chỉnh sửa: <strong>{{ number_format((int) $prodSummary->edited_only_period) }}</strong></span>
                    <span>Đang bán: <strong>{{ number_format((int) $prodSummary->active_count) }}/{{ number_format((int) $prodSummary->total) }}</strong></span>
                </div>
            </div>

            <div class="adm-kpi-box">
                <div>
                    <div class="adm-kpi-hd">
                        <span class="adm-kpi-lbl">Cấu hình / Giá cập nhật</span>
                        <span class="adm-kpi-ico"><i class="feather icon-sliders"></i></span>
                    </div>
                    <div class="d-flex align-items-baseline flex-wrap" style="gap: 8px;">
                        <span class="adm-kpi-val">{{ number_format((int) $configSummary->updated_period) }}</span>
                        {!! $deltaBadge($deltas['cfg_updated']) !!}
                    </div>
                </div>
                <div class="adm-kpi-foot">
                    <span>Tạo mới: <strong>+{{ number_format((int) $configSummary->created_period) }}</strong></span>
                    <span>Đang bật: <strong>{{ number_format((int) $configSummary->active_count) }}/{{ number_format((int) $configSummary->total) }}</strong></span>
                </div>
            </div>

            <div class="adm-kpi-box">
                <div>
                    <div class="adm-kpi-hd">
                        <span class="adm-kpi-lbl">Tổng số lượng tồn kho</span>
                        <span class="adm-kpi-ico"><i class="feather icon-layers"></i></span>
                    </div>
                    <div class="d-flex align-items-baseline flex-wrap" style="gap: 8px;">
                        <span class="adm-kpi-val">{{ number_format((int) $configSummary->total_stock) }}</span>
                        <span style="font-size:12px;color:#667085;font-weight:600;">máy / SP</span>
                    </div>
                </div>
                <div class="adm-kpi-foot">
                    <span>Còn hàng: <strong style="color:#027a48;">{{ number_format((int) $configSummary->in_stock_configs) }}</strong></span>
                    <span>Hết hàng: <strong style="color:#b42318;">{{ number_format((int) $configSummary->out_of_stock_configs) }}</strong></span>
                </div>
            </div>

            <div class="adm-kpi-box">
                <div>
                    <div class="adm-kpi-hd">
                        <span class="adm-kpi-lbl">Doanh thu &amp; Đơn hàng trong kỳ</span>
                        <span class="adm-kpi-ico"><i class="feather icon-credit-card"></i></span>
                    </div>
                    <div class="d-flex align-items-baseline flex-wrap" style="gap: 8px;">
                        <span class="adm-kpi-val">{{ number_format((float) $orderSummary->revenue_period, 0, ',', '.') }}₫</span>
                        {!! $deltaBadge($deltas['revenue']) !!}
                    </div>
                </div>
                <div class="adm-kpi-foot">
                    <span>Đơn kỳ này: <strong>{{ number_format((int) $orderSummary->orders_period) }}</strong></span>
                    <span>Tổng đơn: <strong>{{ number_format((int) $orderSummary->total_all) }}</strong></span>
                    <span>KH mới: <strong>+{{ number_format((int) $customerStats->new_period) }}</strong></span>
                </div>
            </div>

            <div class="adm-kpi-box">
                <div>
                    <div class="adm-kpi-hd">
                        <span class="adm-kpi-lbl">Lượt truy cập &amp; Tương tác</span>
                        <span class="adm-kpi-ico"><i class="feather icon-activity"></i></span>
                    </div>
                    <div class="d-flex align-items-baseline flex-wrap" style="gap: 8px;">
                        <span class="adm-kpi-val">{{ number_format((int) $trackingPeriod->visitors) }}</span>
                        {!! $deltaBadge($deltas['visitors']) !!}
                    </div>
                </div>
                <div class="adm-kpi-foot">
                    <span>Click: <strong>{{ number_format((int) $trackingPeriod->total_clicks) }}</strong></span>
                    <span>FB: <strong>{{ number_format((int) $trackingPeriod->fb_clicks) }}</strong></span>
                    <span>Zalo: <strong>{{ number_format((int) $trackingPeriod->zalo_clicks) }}</strong></span>
                    <span>Chat: <strong>{{ number_format((int) $trackingPeriod->chat_clicks) }}</strong></span>
                </div>
            </div>

            <div class="adm-kpi-box">
                <div>
                    <div class="adm-kpi-hd">
                        <span class="adm-kpi-lbl">Nội dung, Đánh giá &amp; Voucher</span>
                        <span class="adm-kpi-ico"><i class="feather icon-file-text"></i></span>
                    </div>
                    <div class="d-flex align-items-baseline flex-wrap" style="gap: 8px;">
                        <span class="adm-kpi-val">{{ number_format((int) $blogStats->updated_period + (int) $policyStats->updated_period) }}</span>
                        <span style="font-size:12px;color:#667085;font-weight:600;">mục cập nhật</span>
                    </div>
                </div>
                <div class="adm-kpi-foot">
                    <span>Blog: <strong>{{ number_format((int) $blogStats->active_cnt) }}</strong></span>
                    <span>Đánh giá: <strong>{{ $avgReviewScore ?: '5.0' }}★</strong> ({{ $totalReviews }})</span>
                    <span><a href="{{ route('admin.voucher.index') }}" style="color:#0159a0;font-weight:600;">Voucher: {{ $voucherQuickCount }} bật ({{ $voucherQuickUsed }} dùng)</a></span>
                </div>
            </div>
        </div>

        {{-- 4. BIỂU ĐỒ THEO NGÀY --}}
        <div class="row">
            <div class="col-lg-7">
                <div class="adm-card">
                    <div class="adm-card-hd">
                        <h5><i class="feather icon-trending-up text-primary"></i> Biến động cập nhật Sản phẩm &amp; Cấu hình</h5>
                        <span style="font-size:12px;color:#667085;">30 ngày gần nhất trong kỳ</span>
                    </div>
                    <div class="adm-card-bd">
                        <div style="position: relative; height: 280px;">
                            <canvas id="thProductUpdateChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="adm-card">
                    <div class="adm-card-hd">
                        <h5><i class="feather icon-users text-primary"></i> Truy cập &amp; Click tư vấn theo ngày</h5>
                        <span style="font-size:12px;color:#667085;">Bảng trackings</span>
                    </div>
                    <div class="adm-card-bd">
                        <div style="position: relative; height: 280px;">
                            <canvas id="thTrafficChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 5. PHÂN TÍCH THEO NGÀNH HÀNG --}}
        <div class="adm-card">
            <div class="adm-card-hd">
                <h5><i class="feather icon-grid text-primary"></i> Phân tích Sản phẩm, Cập nhật &amp; Tồn kho theo Ngành hàng</h5>
                <span style="font-size:12px;color:#667085;">Nhấn tên ngành hàng để lọc nhanh</span>
            </div>
            <div class="table-responsive">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th>Ngành hàng</th>
                            <th class="text-right">Tổng SP</th>
                            <th class="text-right">Đang bán</th>
                            <th class="text-right">Đang ẩn</th>
                            <th class="text-right">Thêm mới</th>
                            <th class="text-right">Cập nhật SP</th>
                            <th class="text-right">Cập nhật CH</th>
                            <th class="text-right">Tồn kho</th>
                            <th class="text-right">Giá 0₫</th>
                            <th>Tỷ lệ cập nhật</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($typeBreakdown as $tb)
                        <tr style="{{ $filterType === $tb['type'] ? 'background:#eff6ff;' : '' }}">
                            <td>
                                <a href="{{ $buildFilterUrl(['type' => ($filterType === $tb['type'] ? '' : $tb['type'])]) }}" style="font-weight:700;color:#0159a0;text-decoration:none;">
                                    {{ $tb['label'] }}
                                </a>
                                <div style="font-size:11.5px;color:#98a2b3;">{{ $tb['type'] }}</div>
                            </td>
                            <td class="text-right" style="font-weight:700;color:#101828;">{{ number_format($tb['total']) }}</td>
                            <td class="text-right" style="font-weight:600;color:#027a48;">{{ number_format($tb['active_cnt']) }}</td>
                            <td class="text-right" style="color:#667085;">{{ number_format($tb['hidden_cnt']) }}</td>
                            <td class="text-right">
                                @if($tb['created_period'] > 0)<span class="adm-pill is-green">+{{ number_format($tb['created_period']) }}</span>@else<span style="color:#98a2b3;">0</span>@endif
                            </td>
                            <td class="text-right">
                                @if($tb['updated_period'] > 0)<span class="adm-pill is-blue">{{ number_format($tb['updated_period']) }}</span>@else<span style="color:#98a2b3;">0</span>@endif
                            </td>
                            <td class="text-right">
                                @if($tb['cfg_updated_period'] > 0)<span class="adm-pill is-gray">{{ number_format($tb['cfg_updated_period']) }}</span>@else<span style="color:#98a2b3;">0</span>@endif
                            </td>
                            <td class="text-right" style="font-weight:700;color:#101828;">{{ number_format($tb['stock_sum']) }}</td>
                            <td class="text-right">
                                @if($tb['zero_price'] > 0)<span class="adm-pill is-red">{{ number_format($tb['zero_price']) }}</span>@else<span style="color:#027a48;">0</span>@endif
                            </td>
                            <td style="white-space:nowrap;">
                                <span class="adm-bar"><span style="width: {{ min(100, $tb['update_pct']) }}%"></span></span>
                                <span style="font-size:12px;color:#667085;margin-left:6px;">{{ $tb['update_pct'] }}%</span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- 6. NHẬT KÝ CẬP NHẬT GẦN NHẤT --}}
        <div class="adm-card">
            <div class="adm-card-hd">
                <div class="d-flex align-items-center flex-wrap" style="gap: 12px;">
                    <h5><i class="feather icon-clock text-primary"></i> Nhật ký cập nhật gần nhất</h5>
                    <div class="adm-seg-group">
                        <button type="button" class="adm-seg-btn th-tab-pill is-active" data-target="#paneProducts">Sản phẩm ({{ $recentUpdatedProducts->count() }})</button>
                        <button type="button" class="adm-seg-btn th-tab-pill" data-target="#paneConfigs">Cấu hình ({{ $recentUpdatedConfigs->count() }})</button>
                    </div>
                </div>

                <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                    <div class="adm-seg-group">
                        <a href="{{ $buildFilterUrl(['action_mode' => 'all']) }}" class="adm-seg-btn {{ $actionMode === 'all' ? 'is-active' : '' }}">Tất cả</a>
                        <a href="{{ $buildFilterUrl(['action_mode' => 'created']) }}" class="adm-seg-btn {{ $actionMode === 'created' ? 'is-active' : '' }}">Thêm mới</a>
                        <a href="{{ $buildFilterUrl(['action_mode' => 'edited']) }}" class="adm-seg-btn {{ $actionMode === 'edited' ? 'is-active' : '' }}">Chỉnh sửa</a>
                    </div>
                    <input type="text" id="thLogQuickSearch" class="adm-input" placeholder="Tìm tên SP, SKU..." style="width:190px;height:33px;font-size:12.5px;">
                </div>
            </div>

            <div id="paneProducts" class="th-log-pane">
                <div class="table-responsive">
                    <table class="adm-table" id="thRecentProductsTable">
                        <thead>
                            <tr>
                                <th>Sản phẩm</th>
                                <th>Ngành hàng</th>
                                <th>Loại</th>
                                <th>Trạng thái</th>
                                <th class="text-right">Giá thấp nhất</th>
                                <th class="text-right">Cấu hình / Kho</th>
                                <th>Cập nhật lúc</th>
                                <th class="text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentUpdatedProducts as $rp)
                                @php
                                    $isNewItem = $rp->created_at && \Carbon\Carbon::parse($rp->created_at)->between($period['start'], $period['end']);
                                    $uTime = $rp->updated_at ? \Carbon\Carbon::parse($rp->updated_at) : null;
                                @endphp
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center" style="gap: 10px;">
                                            @if(!empty($rp->picture))
                                                <img src="/upload/{{ $rp->picture }}" alt="" class="adm-prod-thumb" loading="lazy">
                                            @endif
                                            <div style="min-width: 0;">
                                                <a href="{{ route('admin.product.edit', $rp->id) }}" style="font-weight:600;color:#101828;display:block;max-width:340px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="{{ $rp->name }}">
                                                    {{ $rp->name }}
                                                </a>
                                                <small style="color:#667085;">#{{ $rp->id }} @if($rp->sku) · {{ $rp->sku }} @endif</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="adm-pill is-gray">{{ $typeLabels[$rp->type] ?? $rp->type }}</span></td>
                                    <td><span class="adm-pill {{ $isNewItem ? 'is-green' : 'is-blue' }}">{{ $isNewItem ? 'Thêm mới' : 'Cập nhật' }}</span></td>
                                    <td><span class="adm-pill {{ (int)$rp->active === 1 ? 'is-green' : 'is-gray' }}">{{ (int)$rp->active === 1 ? 'Đang bán' : 'Đang ẩn' }}</span></td>
                                    <td class="text-right" style="font-weight:700;color:{{ (int)$rp->min_price <= 0 ? '#b42318' : '#101828' }};">
                                        {{ (int)$rp->min_price > 0 ? number_format((int)$rp->min_price, 0, ',', '.') . '₫' : '0₫' }}
                                    </td>
                                    <td class="text-right">
                                        <strong>{{ (int)$rp->config_count }}</strong> CH ·
                                        <span style="color:{{ (int)$rp->total_stock > 0 ? '#027a48' : '#98a2b3' }};font-weight:600;">{{ number_format((int)$rp->total_stock) }} kho</span>
                                    </td>
                                    <td style="white-space:nowrap;">
                                        @if($uTime)
                                            <div style="font-weight:600;color:#101828;">{{ $uTime->format('d/m/Y H:i') }}</div>
                                            <small style="color:#667085;">{{ $uTime->diffForHumans() }}</small>
                                        @endif
                                    </td>
                                    <td class="text-right">
                                        <a href="{{ route('admin.product.edit', $rp->id) }}" class="adm-btn is-sm">Sửa</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center py-4" style="color:#667085;">Không có sản phẩm cập nhật trong kỳ đã chọn.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="paneConfigs" class="th-log-pane" style="display: none;">
                <div class="table-responsive">
                    <table class="adm-table" id="thRecentConfigsTable">
                        <thead>
                            <tr>
                                <th>Cấu hình / Sản phẩm cha</th>
                                <th>Ngành hàng</th>
                                <th class="text-right">Giá niêm yết</th>
                                <th class="text-right">Giá KM</th>
                                <th class="text-right">Tồn kho</th>
                                <th>Trạng thái</th>
                                <th>Cập nhật lúc</th>
                                <th class="text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentUpdatedConfigs as $rc)
                                @php $cuTime = $rc->updated_at ? \Carbon\Carbon::parse($rc->updated_at) : null; @endphp
                                <tr>
                                    <td>
                                        <div style="font-weight:600;color:#101828;max-width:340px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="{{ $rc->config_name }}">{{ $rc->config_name }}</div>
                                        <small style="color:#667085;">SP: {{ \Illuminate\Support\Str::limit($rc->product_name, 55) }} @if($rc->masanpham) · {{ $rc->masanpham }} @endif</small>
                                    </td>
                                    <td><span class="adm-pill is-gray">{{ $typeLabels[$rc->product_type] ?? $rc->product_type }}</span></td>
                                    <td class="text-right" style="color:#667085;">{{ number_format((int)$rc->price, 0, ',', '.') }}₫</td>
                                    <td class="text-right" style="font-weight:700;color:#b42318;">{{ number_format((int)$rc->price_promotion, 0, ',', '.') }}₫</td>
                                    <td class="text-right"><span class="adm-pill {{ (int)$rc->sl_inventory > 0 ? 'is-green' : 'is-gray' }}">{{ number_format((int)$rc->sl_inventory) }}</span></td>
                                    <td><span class="adm-pill {{ (int)$rc->active === 1 ? 'is-green' : 'is-gray' }}">{{ (int)$rc->active === 1 ? 'Bật' : 'Ẩn' }}</span></td>
                                    <td style="white-space:nowrap;">
                                        @if($cuTime)
                                            <div style="font-weight:600;color:#101828;">{{ $cuTime->format('d/m/Y H:i') }}</div>
                                            <small style="color:#667085;">{{ $cuTime->diffForHumans() }}</small>
                                        @endif
                                    </td>
                                    <td class="text-right"><a href="{{ route('admin.product.edit', $rc->product_id) }}" class="adm-btn is-sm">Sửa SP</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center py-4" style="color:#667085;">Không có cấu hình cập nhật trong kỳ đã chọn.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- 7. CẢNH BÁO GIÁ 0Đ --}}
        <div class="adm-card" id="zeroPricePanel">
            <div class="adm-card-hd">
                <div class="d-flex align-items-center flex-wrap" style="gap: 12px;">
                    <h5><i class="feather icon-alert-triangle text-danger"></i> Cảnh báo Giá 0₫</h5>
                    <div class="adm-seg-group">
                        <button type="button" class="adm-seg-btn th-tab-pill th-zp-tab is-active" data-target="#paneZeroProducts">SP đang bán giá 0₫ ({{ number_format((int) $prodSummary->zero_price_active) }})</button>
                        <button type="button" class="adm-seg-btn th-tab-pill th-zp-tab" data-target="#paneZeroConfigs">CH chưa có giá ({{ number_format((int) $configSummary->zero_price_configs) }})</button>
                    </div>
                </div>
                <input type="text" id="thZeroQuickSearch" class="adm-input" placeholder="Lọc nhanh SP giá 0₫..." style="width:210px;height:33px;font-size:12.5px;">
            </div>

            <div id="paneZeroProducts" class="th-zp-pane">
                <div class="table-responsive" style="max-height: 350px; overflow-y: auto;">
                    <table class="adm-table" id="thZeroProductsTable">
                        <thead>
                            <tr>
                                <th>Sản phẩm đang bán</th>
                                <th>Ngành hàng</th>
                                <th class="text-right">Giá min</th>
                                <th class="text-right">Cấu hình / Giá CH</th>
                                <th>Cập nhật</th>
                                <th class="text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($zeroPriceProducts as $zp)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center" style="gap: 10px;">
                                            @if(!empty($zp->picture))<img src="/upload/{{ $zp->picture }}" alt="" class="adm-prod-thumb" loading="lazy">@endif
                                            <div style="min-width:0;">
                                                <a href="{{ route('admin.product.edit', $zp->id) }}" style="font-weight:600;color:#101828;display:block;max-width:340px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $zp->name }}</a>
                                                <small style="color:#667085;">#{{ $zp->id }} @if($zp->sku) · {{ $zp->sku }} @endif</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="adm-pill is-gray">{{ $typeLabels[$zp->type] ?? $zp->type }}</span></td>
                                    <td class="text-right"><span class="adm-pill is-red">0₫</span></td>
                                    <td class="text-right">
                                        <strong>{{ (int) $zp->config_count }}</strong> CH ·
                                        <span style="color:{{ (int) $zp->max_cfg_price > 0 ? '#0159a0' : '#b42318' }};font-weight:600;">
                                            {{ (int) $zp->max_cfg_price > 0 ? number_format((int) $zp->max_cfg_price, 0, ',', '.') . '₫' : 'Chưa có giá' }}
                                        </span>
                                    </td>
                                    <td style="white-space:nowrap;">{{ $zp->updated_at ? \Carbon\Carbon::parse($zp->updated_at)->format('d/m/Y H:i') : '-' }}</td>
                                    <td class="text-right"><a href="{{ route('admin.product.edit', $zp->id) }}" class="adm-btn is-sm is-danger">Sửa giá</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center py-4" style="color:#027a48;font-weight:600;"><i class="feather icon-check-circle mr-1"></i> Không có sản phẩm đang bán nào bị giá 0₫!</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="paneZeroConfigs" class="th-zp-pane" style="display: none;">
                <div class="table-responsive" style="max-height: 350px; overflow-y: auto;">
                    <table class="adm-table" id="thZeroConfigsTable">
                        <thead>
                            <tr>
                                <th>Cấu hình / SP cha</th>
                                <th>Ngành hàng</th>
                                <th>Trạng thái SP</th>
                                <th class="text-right">Tồn kho</th>
                                <th>Cập nhật</th>
                                <th class="text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($zeroPriceConfigs as $zc)
                                <tr>
                                    <td>
                                        <div style="font-weight:600;color:#101828;max-width:340px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $zc->config_name }}</div>
                                        <small style="color:#667085;">Config #{{ $zc->id }} · {{ \Illuminate\Support\Str::limit($zc->product_name, 55) }}</small>
                                    </td>
                                    <td><span class="adm-pill is-gray">{{ $typeLabels[$zc->product_type] ?? $zc->product_type }}</span></td>
                                    <td><span class="adm-pill {{ (int)$zc->product_active === 1 ? 'is-green' : 'is-gray' }}">{{ (int)$zc->product_active === 1 ? 'Đang bán' : 'Đang ẩn' }}</span></td>
                                    <td class="text-right" style="font-weight:700;">{{ number_format((int) $zc->sl_inventory) }}</td>
                                    <td style="white-space:nowrap;">{{ $zc->updated_at ? \Carbon\Carbon::parse($zc->updated_at)->format('d/m/Y H:i') : '-' }}</td>
                                    <td class="text-right"><a href="{{ route('admin.product.edit', $zc->product_id) }}" class="adm-btn is-sm is-danger">Sửa SP</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center py-4" style="color:#027a48;font-weight:600;"><i class="feather icon-check-circle mr-1"></i> Toàn bộ cấu hình đang bật đều đã có giá!</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- 8. SỨC KHỎE DỮ LIỆU & ĐA NGÔN NGỮ (13 BẢNG) --}}
        <div class="adm-card">
            <div class="adm-card-hd">
                <div>
                    <h5><i class="feather icon-globe text-primary"></i> Sức khỏe dữ liệu &amp; Tiến độ đa ngôn ngữ (EN)</h5>
                    <small style="color:#667085;">Theo dõi đồng bộ 13 bảng dữ liệu nội dung trên toàn CSDL</small>
                </div>
                @if(auth()->user() && auth()->user()->isSuperAdmin())
                <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                    @if(\Illuminate\Support\Facades\Route::has('admin.translation.content'))
                        <a href="{{ route('admin.translation.content') }}" class="adm-btn is-sm">Dịch nội dung DB</a>
                    @endif
                    @if(\Illuminate\Support\Facades\Route::has('admin.translation.monitor'))
                        <a href="{{ route('admin.translation.monitor') }}" class="adm-btn is-sm is-primary">Cron dịch ({{ number_format($cronJobStats['pending']) }} chờ)</a>
                    @endif
                </div>
                @endif
            </div>

            <div class="adm-card-bd pb-3">
                <div class="row">
                    <div class="col-lg-6 mb-3 mb-lg-0">
                        <div class="adm-health-box">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span style="font-size:13px;font-weight:700;color:#101828;">Tổng độ phủ Tiếng Anh</span>
                                <strong style="font-size:16px;color:#0159a0;">{{ $i18nGrandPct }}%</strong>
                            </div>
                            <div style="height:7px;background:#eaecf0;border-radius:99px;overflow:hidden;margin-bottom:10px;">
                                <div style="height:100%;width:{{ min(100, $i18nGrandPct) }}%;background:#0159a0;border-radius:99px;"></div>
                            </div>
                            <div class="d-flex flex-wrap justify-content-between" style="font-size:12px;color:#667085;gap:6px;">
                                <span>Đã dịch: <strong style="color:#027a48;">{{ number_format($i18nGrandDone) }}</strong>/{{ number_format($i18nGrandTotal) }}</span>
                                <span>Thiếu: <strong style="color:#b42318;">{{ number_format($i18nGrandMissing) }}</strong></span>
                                <span>Cron: <strong>{{ $cronJobStats['done'] }}</strong> xong · <strong>{{ $cronJobStats['pending'] }}</strong> chờ · <strong>{{ $cronJobStats['failed'] }}</strong> lỗi</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="adm-health-box">
                            <div style="font-size:13px;font-weight:700;color:#101828;margin-bottom:10px;">Cảnh báo nhanh kho &amp; hình ảnh (bấm để xem chi tiết)</div>
                            <div class="d-flex flex-wrap" style="gap: 8px;">
                                <button type="button" class="adm-btn is-sm th-audit-btn" data-key="missing_picture_products">
                                    SP thiếu ảnh: <strong>{{ number_format((int)$prodSummary->missing_picture_active) }}</strong>
                                </button>
                                <button type="button" class="adm-btn is-sm th-audit-btn" data-key="out_of_stock_configs">
                                    CH hết kho: <strong>{{ number_format((int)$configSummary->out_of_stock_configs) }}</strong>
                                </button>
                                <a href="#zeroPricePanel" class="adm-btn is-sm {{ (int)$prodSummary->zero_price_active > 0 ? 'is-danger' : '' }}">
                                    SP giá 0₫: <strong>{{ number_format((int)$prodSummary->zero_price_active) }}</strong>
                                </a>
                                <a href="#zeroPricePanel" class="adm-btn is-sm {{ (int)$configSummary->zero_price_configs > 0 ? 'is-danger' : '' }}" onclick="document.querySelector('[data-target=\'#paneZeroConfigs\']')?.click()">
                                    CH chưa có giá: <strong>{{ number_format((int)$configSummary->zero_price_configs) }}</strong>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th>Hạng mục nội dung</th>
                            <th>Bảng nguồn → đích</th>
                            <th class="text-right">Tổng</th>
                            <th class="text-right">Đã có EN</th>
                            <th class="text-right">Thiếu EN</th>
                            <th style="width:170px;">Tiến độ</th>
                            <th class="text-right">Kiểm tra</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($i18nMatrix as $row)
                        <tr>
                            <td>
                                <strong style="color:#101828;">{{ $row['label'] }}</strong>
                                @if(!empty($row['note']))<small class="d-block" style="color:#667085;">{{ $row['note'] }}</small>@endif
                            </td>
                            <td><code style="font-size:11.5px;color:#475467;background:#f2f4f7;padding:2px 6px;border-radius:5px;">{{ $row['table'] }}</code></td>
                            <td class="text-right" style="font-weight:700;">{{ number_format($row['total']) }}</td>
                            <td class="text-right" style="font-weight:600;color:#027a48;">{{ number_format($row['done']) }}</td>
                            <td class="text-right">
                                @if($row['missing'] > 0)<span class="adm-pill is-red">{{ number_format($row['missing']) }}</span>@else<span class="adm-pill is-green">Đủ 100%</span>@endif
                            </td>
                            <td>
                                <div class="d-flex align-items-center" style="gap: 8px;">
                                    <span class="adm-bar"><span style="width:{{ min(100, $row['pct']) }}%;background:{{ $row['pct'] >= 100 ? '#10b981' : ($row['pct'] > 0 ? '#0159a0' : '#ef4444') }};"></span></span>
                                    <small style="font-weight:700;color:#344054;">{{ $row['pct'] }}%</small>
                                </div>
                            </td>
                            <td class="text-right">
                                @if($row['missing'] > 0 || $row['audit_key'] === 'untranslated_policies_active')
                                    <button type="button" class="adm-btn is-sm th-audit-btn" data-key="{{ $row['audit_key'] }}">Xem thiếu</button>
                                @else
                                    <span style="color:#027a48;font-size:12px;font-weight:600;">✓ Đủ</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- 9. ĐƠN HÀNG GẦN NHẤT & TOP SẢN PHẨM --}}
        <div class="row">
            <div class="col-lg-6">
                <div class="adm-card">
                    <div class="adm-card-hd">
                        <h5><i class="feather icon-shopping-cart text-primary"></i> Đơn hàng gần nhất</h5>
                        <a href="{{ route('admin.order.index') }}" style="font-size:12.5px;font-weight:600;color:#0159a0;">Xem tất cả →</a>
                    </div>
                    <div class="table-responsive">
                        <table class="adm-table">
                            <tbody>
                                @forelse($recentOrders as $ord)
                                    @php $st = $orderStatusMap[(int)$ord->status] ?? ['label' => 'Khác', 'cls' => 'is-gray']; @endphp
                                    <tr>
                                        <td>
                                            <a href="{{ route('admin.order.show', $ord->id) }}" style="font-weight:700;color:#0159a0;">#{{ $ord->id }}</a>
                                            <div style="font-size:12px;color:#667085;">{{ $ord->customer_name ?: 'Khách lẻ' }} @if($ord->customer_phone) · {{ $ord->customer_phone }} @endif</div>
                                        </td>
                                        <td class="text-right">
                                            <div style="font-weight:700;color:#101828;">{{ number_format((int)$ord->final_amount, 0, ',', '.') }}₫</div>
                                            <small style="color:#667085;">{{ $ord->created_at ? \Carbon\Carbon::parse($ord->created_at)->format('d/m/Y H:i') : '' }}</small>
                                        </td>
                                        <td class="text-right"><span class="adm-pill {{ $st['cls'] }}">{{ $st['label'] }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center py-4" style="color:#667085;">Chưa có đơn hàng nào.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="adm-card">
                    <div class="adm-card-hd">
                        <h5><i class="feather icon-award text-primary"></i> Top sản phẩm đặt mua &amp; Chương trình</h5>
                        <a href="{{ route('admin.voucher.index') }}" style="font-size:12.5px;font-weight:600;color:#0159a0;">Quản lý Voucher →</a>
                    </div>
                    <div class="adm-card-bd pb-2">
                        <div class="d-flex flex-wrap" style="gap: 8px;">
                            <a href="{{ route('admin.voucher.index') }}" class="adm-pill is-blue" style="text-decoration:none;">Voucher bật: {{ $voucherQuickCount }}</a>
                            <a href="{{ route('admin.campaign.index') }}" class="adm-pill is-gray" style="text-decoration:none;">Chiến dịch: {{ $promoStats['campaigns_active'] }} ({{ $promoStats['campaign_items'] }} SP)</a>
                            <a href="{{ route('admin.upsale.index') }}" class="adm-pill is-green" style="text-decoration:none;">Upsale: {{ $promoStats['upsales_active'] }}</a>
                            <a href="{{ route('admin.blog.index') }}" class="adm-pill is-gray" style="text-decoration:none;">Blog: {{ number_format((int)$blogStats->active_cnt) }} bài</a>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="adm-table">
                            <thead>
                                <tr>
                                    <th>Sản phẩm đặt nhiều</th>
                                    <th class="text-right">SL</th>
                                    <th class="text-right">Doanh số</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($topOrderedProducts as $top)
                                    <tr>
                                        <td>
                                            @if(!empty($top->product_id))
                                                <a href="{{ route('admin.product.edit', $top->product_id) }}" style="font-weight:600;color:#101828;">{{ \Illuminate\Support\Str::limit($top->product_name, 52) }}</a>
                                            @else
                                                <strong>{{ \Illuminate\Support\Str::limit($top->product_name, 52) }}</strong>
                                            @endif
                                        </td>
                                        <td class="text-right"><span class="adm-pill is-blue">{{ (int)$top->total_qty }}</span></td>
                                        <td class="text-right" style="font-weight:700;color:#101828;">{{ number_format((int)$top->total_sales, 0, ',', '.') }}₫</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center py-4" style="color:#667085;">Chưa có dữ liệu đặt hàng.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- MODAL CHI TIẾT DANH SÁCH CHƯA DỊCH / CẢNH BÁO DỮ LIỆU --}}
<div class="modal fade" id="thAuditModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content" style="border-radius:14px;border:1px solid #eaecf0;">
            <div class="modal-header" style="background:#ffffff;border-bottom:1px solid #eaecf0;">
                <div>
                    <h5 class="modal-title font-weight-bold mb-0" style="font-size:15.5px;color:#101828;" id="thAuditModalTitle">Chi tiết danh sách</h5>
                    <small style="color:#667085;" id="thAuditModalSub"></small>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
            </div>
            <div class="modal-body p-0">
                <div class="p-3 border-bottom bg-white">
                    <input type="text" id="thAuditModalSearch" class="adm-input" style="height:34px;font-size:12.5px;" placeholder="Tìm nhanh trong danh sách này...">
                </div>
                <div id="thAuditModalBody" class="table-responsive" style="max-height: 60vh;">
                    <div class="text-center py-5" style="color:#667085;">Đang tải dữ liệu...</div>
                </div>
            </div>
            <div class="modal-footer py-2" style="background:#f9fafb;border-top:1px solid #eaecf0;">
                <button type="button" class="adm-btn is-sm" data-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function() {
    document.querySelectorAll('.th-tab-pill:not(.th-zp-tab)').forEach(function(btn) {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.th-tab-pill:not(.th-zp-tab)').forEach(function(b) { b.classList.remove('is-active'); });
            document.querySelectorAll('.th-log-pane').forEach(function(p) { p.style.display = 'none'; });
            this.classList.add('is-active');
            var target = document.querySelector(this.getAttribute('data-target'));
            if (target) target.style.display = 'block';
        });
    });

    document.querySelectorAll('.th-zp-tab').forEach(function(btn) {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.th-zp-tab').forEach(function(b) { b.classList.remove('is-active'); });
            document.querySelectorAll('.th-zp-pane').forEach(function(p) { p.style.display = 'none'; });
            this.classList.add('is-active');
            var target = document.querySelector(this.getAttribute('data-target'));
            if (target) target.style.display = 'block';
        });
    });

    var quickInput = document.getElementById('thLogQuickSearch');
    if (quickInput) {
        quickInput.addEventListener('input', function() {
            var q = (this.value || '').toLowerCase().trim();
            document.querySelectorAll('#thRecentProductsTable tbody tr, #thRecentConfigsTable tbody tr').forEach(function(tr) {
                tr.style.display = (q === '' || (tr.textContent || '').toLowerCase().indexOf(q) !== -1) ? '' : 'none';
            });
        });
    }
    var zeroInput = document.getElementById('thZeroQuickSearch');
    if (zeroInput) {
        zeroInput.addEventListener('input', function() {
            var q = (this.value || '').toLowerCase().trim();
            document.querySelectorAll('#thZeroProductsTable tbody tr, #thZeroConfigsTable tbody tr').forEach(function(tr) {
                tr.style.display = (q === '' || (tr.textContent || '').toLowerCase().indexOf(q) !== -1) ? '' : 'none';
            });
        });
    }

    var auditEndpoint = {!! json_encode(route('admin.index.audit_list')) !!};
    function escHtml(s) {
        return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    document.querySelectorAll('.th-audit-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var key = this.getAttribute('data-key');
            var titleEl = document.getElementById('thAuditModalTitle');
            var subEl = document.getElementById('thAuditModalSub');
            var bodyEl = document.getElementById('thAuditModalBody');
            var searchEl = document.getElementById('thAuditModalSearch');

            if (titleEl) titleEl.textContent = 'Đang tải danh sách...';
            if (subEl) subEl.textContent = '';
            if (searchEl) searchEl.value = '';
            if (bodyEl) bodyEl.innerHTML = '<div class="text-center py-5 text-muted">Đang truy vấn CSDL...</div>';
            $('#thAuditModal').modal('show');

            $.getJSON(auditEndpoint, { key: key })
                .done(function(res) {
                    if (!res || !res.success) {
                        bodyEl.innerHTML = '<div class="text-center py-4 text-danger">Không tải được dữ liệu.</div>';
                        return;
                    }
                    titleEl.textContent = res.title || 'Chi tiết danh sách';
                    subEl.textContent = 'Tổng cộng: ' + res.total + ' mục' + (res.total > res.shown ? ' (hiển thị ' + res.shown + ' mục mới nhất)' : '');

                    if (!res.items || res.items.length === 0) {
                        bodyEl.innerHTML = '<div class="text-center py-5 text-success font-weight-bold">Tuyệt vời! Không có mục nào còn thiếu.</div>';
                        return;
                    }

                    var rows = res.items.map(function(it) {
                        return '<tr>'
                            + '<td style="width:65px;color:#667085;">#' + escHtml(it.id) + '</td>'
                            + '<td><div style="font-weight:600;color:#101828;">' + escHtml(it.name) + '</div>'
                            + (it.meta ? '<small style="color:#667085;">' + escHtml(it.meta) + '</small>' : '') + '</td>'
                            + '<td style="white-space:nowrap;color:#667085;font-size:12px;">' + escHtml(it.time) + '</td>'
                            + '<td class="text-right" style="white-space:nowrap;"><a href="' + escHtml(it.url) + '" target="_blank" class="adm-btn is-sm">' + escHtml(it.btn || 'Mở') + '</a></td>'
                            + '</tr>';
                    }).join('');

                    bodyEl.innerHTML = '<table class="adm-table" id="thAuditModalTable"><thead><tr><th>ID</th><th>Nội dung</th><th>Cập nhật</th><th class="text-right">Thao tác</th></tr></thead><tbody>' + rows + '</tbody></table>';
                })
                .fail(function() {
                    bodyEl.innerHTML = '<div class="text-center py-4 text-danger">Có lỗi kết nối máy chủ.</div>';
                });
        });
    });

    var auditSearch = document.getElementById('thAuditModalSearch');
    if (auditSearch) {
        auditSearch.addEventListener('input', function() {
            var q = (this.value || '').toLowerCase().trim();
            document.querySelectorAll('#thAuditModalTable tbody tr').forEach(function(tr) {
                tr.style.display = (q === '' || (tr.textContent || '').toLowerCase().indexOf(q) !== -1) ? '' : 'none';
            });
        });
    }

    if (typeof Chart === 'undefined') return;

    var labels      = {!! json_encode($chartLabels) !!};
    var prodCreated = {!! json_encode($chartProdCreated) !!};
    var prodUpdated = {!! json_encode($chartProdUpdated) !!};
    var cfgUpdated  = {!! json_encode($chartCfgUpdated) !!};
    var visitors    = {!! json_encode($chartVisitors) !!};
    var fbClicks    = {!! json_encode($chartFbClicks) !!};
    var zaloClicks  = {!! json_encode($chartZaloClicks) !!};
    var chatClicks  = {!! json_encode($chartChatClicks) !!};

    var ctxProd = document.getElementById('thProductUpdateChart');
    if (ctxProd) {
        new Chart(ctxProd, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    { label: 'SP cập nhật', data: prodUpdated, backgroundColor: 'rgba(1, 89, 160, 0.80)', borderRadius: 6, order: 2 },
                    { label: 'SP thêm mới', data: prodCreated, backgroundColor: 'rgba(16, 185, 129, 0.80)', borderRadius: 6, order: 2 },
                    { label: 'Cấu hình cập nhật', data: cfgUpdated, type: 'line', borderColor: '#f59e0b', backgroundColor: 'rgba(245, 158, 11, 0.08)', borderWidth: 2, tension: 0.35, pointRadius: 2.5, order: 1 }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true, font: { size: 12 } } } },
                scales: { y: { beginAtZero: true, grid: { color: '#f2f4f7' }, border: { display: false } }, x: { grid: { display: false }, border: { display: false } } }
            }
        });
    }

    var ctxTraffic = document.getElementById('thTrafficChart');
    if (ctxTraffic) {
        new Chart(ctxTraffic, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    { label: 'Lượt truy cập', data: visitors, borderColor: '#0159a0', backgroundColor: 'rgba(1, 89, 160, 0.08)', fill: true, borderWidth: 2, tension: 0.35, pointRadius: 2, yAxisID: 'y' },
                    { label: 'Click FB', data: fbClicks, type: 'bar', backgroundColor: 'rgba(59, 130, 246, 0.70)', borderRadius: 4, yAxisID: 'y1' },
                    { label: 'Chat / Zalo', data: chatClicks.map(function(v, i) { return v + (zaloClicks[i] || 0); }), type: 'bar', backgroundColor: 'rgba(16, 185, 129, 0.70)', borderRadius: 4, yAxisID: 'y1' }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true, font: { size: 12 } } } },
                scales: {
                    y:  { type: 'linear', position: 'left', beginAtZero: true, grid: { color: '#f2f4f7' }, border: { display: false } },
                    y1: { type: 'linear', position: 'right', beginAtZero: true, grid: { drawOnChartArea: false }, border: { display: false } },
                    x:  { grid: { display: false }, border: { display: false } }
                }
            }
        });
    }
})();
</script>
@endsection
