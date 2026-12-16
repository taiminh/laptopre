@extends('templates.admin.master')
@section('content')
<div class="pcoded-main-container">
    <div class="pcoded-content">
        @if(session('msg'))
            <div class="alert alert-success alert-dismissible fade show mb-3" style="border-radius:10px;border:1px solid #abefc6;background:#ecfdf3;color:#027a48;" role="alert">
                <i class="feather icon-check-circle mr-1"></i> {{ session('msg') }}
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        @endif

        <div class="adm-page-hd">
            <div>
                <h1 class="adm-page-title">Quản lý Mã giảm giá &amp; Voucher</h1>
                <p class="adm-page-sub">Thiết lập mã khuyến mãi theo ngành hàng, giá trị đơn hàng tối thiểu và chương trình tặng quà tự động khi khách đăng nhập Zalo.</p>
            </div>
            <div class="d-flex align-items-center" style="gap: 8px;">
                <a href="{{ route('admin.voucher.create') }}" class="adm-btn is-primary">
                    <i class="feather icon-plus"></i> Tạo mã giảm giá mới
                </a>
            </div>
        </div>

        {{-- 4 KPI TỔNG QUAN --}}
        <div class="adm-kpi-row">
            <div class="adm-kpi-box">
                <div class="adm-kpi-hd">
                    <span class="adm-kpi-lbl">Tổng mã giảm giá</span>
                    <span class="adm-kpi-ico"><i class="fas fa-ticket-alt"></i></span>
                </div>
                <div class="adm-kpi-val">{{ number_format($kpi['total']) }}</div>
                <div class="adm-kpi-foot">
                    <span>Đang hoạt động: <strong style="color:#027a48;">{{ number_format($kpi['active']) }}</strong></span>
                </div>
            </div>
            <div class="adm-kpi-box">
                <div class="adm-kpi-hd">
                    <span class="adm-kpi-lbl">Đã cấp vào ví khách</span>
                    <span class="adm-kpi-ico"><i class="feather icon-users"></i></span>
                </div>
                <div class="adm-kpi-val">{{ number_format($kpi['wallet_granted']) }}</div>
                <div class="adm-kpi-foot"><span>Gồm Zalo Welcome &amp; mã tự lưu</span></div>
            </div>
            <div class="adm-kpi-box">
                <div class="adm-kpi-hd">
                    <span class="adm-kpi-lbl">Tổng lượt đã áp dụng</span>
                    <span class="adm-kpi-ico"><i class="feather icon-check-circle"></i></span>
                </div>
                <div class="adm-kpi-val">{{ number_format($kpi['total_usages']) }}</div>
                <div class="adm-kpi-foot"><span>Đơn hàng có sử dụng mã</span></div>
            </div>
            <div class="adm-kpi-box">
                <div class="adm-kpi-hd">
                    <span class="adm-kpi-lbl">Tổng giá trị đã giảm</span>
                    <span class="adm-kpi-ico"><i class="feather icon-trending-down"></i></span>
                </div>
                <div class="adm-kpi-val">{{ number_format($kpi['total_discount'], 0, ',', '.') }}₫</div>
                <div class="adm-kpi-foot"><span>Tổng tiền giảm qua Voucher</span></div>
            </div>
        </div>

        {{-- BỘ LỌC & BẢNG DANH SÁCH --}}
        <div class="adm-card">
            <div class="adm-card-hd">
                <h5><i class="fas fa-ticket-alt text-primary"></i> Danh sách chương trình Voucher</h5>
                <form method="GET" action="{{ route('admin.voucher.index') }}" class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                    <input type="text" name="q" value="{{ $q }}" class="adm-input" placeholder="Tìm mã hoặc tên..." style="width: 210px; height: 34px; font-size: 12.5px;">
                    <select name="trigger" class="adm-select" style="width: 195px; height: 34px; font-size: 12.5px;">
                        <option value="">Tất cả nguồn cấp phát</option>
                        @foreach($triggerLabels as $tk => $tl)
                            <option value="{{ $tk }}" {{ $trigger === $tk ? 'selected' : '' }}>{{ $tl }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="adm-select" style="width: 140px; height: 34px; font-size: 12.5px;">
                        <option value="">Tất cả trạng thái</option>
                        <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Đang bật</option>
                        <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Tạm dừng</option>
                    </select>
                    <button type="submit" class="adm-btn is-sm is-primary">Lọc</button>
                    @if($q !== '' || $trigger !== '' || $status !== '')
                        <a href="{{ route('admin.voucher.index') }}" class="adm-btn is-sm">Đặt lại</a>
                    @endif
                </form>
            </div>

            <div class="table-responsive">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th>Mã &amp; Chương trình</th>
                            <th>Mức giảm</th>
                            <th>Phạm vi ngành hàng</th>
                            <th class="text-right">Đơn tối thiểu</th>
                            <th>Cấp phát</th>
                            <th class="text-right">Đã dùng</th>
                            <th>Hiệu lực</th>
                            <th>Trạng thái</th>
                            <th class="text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($vouchers as $v)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center" style="gap: 8px;">
                                        <span style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12.5px;font-weight:700;color:#0159a0;background:#eff6ff;border:1px solid #bfdbfe;padding:2px 8px;border-radius:6px;">
                                            {{ strtoupper($v->code) }}
                                        </span>
                                        @if($v->is_public)
                                            <span class="adm-pill is-gray" title="Hiển thị đề xuất ở trang thanh toán">Công khai</span>
                                        @endif
                                    </div>
                                    <div style="font-weight:600;color:#101828;margin-top:4px;">{{ $v->name }}</div>
                                    @if($v->description)
                                        <div style="font-size:12px;color:#667085;max-width:300px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $v->description }}</div>
                                    @endif
                                </td>
                                <td>
                                    <strong style="color:#0159a0;font-size:13.5px;">{{ $v->discountBadgeText(false) }}</strong>
                                    @if($v->discount_type === 'percent' && $v->max_discount_amount > 0)
                                        <div style="font-size:11.5px;color:#667085;">Tối đa {{ number_format($v->max_discount_amount, 0, ',', '.') }}₫</div>
                                    @endif
                                </td>
                                <td>
                                    @if($v->apply_scope === 'all' || empty($v->applicable_types))
                                        <span class="adm-pill is-green">Tất cả ngành hàng</span>
                                    @else
                                        <div class="d-flex flex-wrap" style="gap: 4px; max-width: 220px;">
                                            @foreach((array) $v->applicable_types as $t)
                                                <span class="adm-pill is-blue">{{ $typeLabels[$t] ?? $t }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if($v->min_order_amount > 0)
                                        <strong>{{ number_format($v->min_order_amount, 0, ',', '.') }}₫</strong>
                                    @else
                                        <span style="color:#667085;">0₫</span>
                                    @endif
                                </td>
                                <td>
                                    @if($v->trigger_type === 'zalo_welcome')
                                        <span class="adm-pill is-blue"><i class="fas fa-gift"></i> Tặng khi ĐN Zalo</span>
                                    @elseif($v->trigger_type === 'campaign')
                                        <span class="adm-pill is-amber">Chiến dịch</span>
                                    @else
                                        <span class="adm-pill is-gray">Thủ công / Công khai</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    <strong>{{ number_format($v->used_count) }}</strong>
                                    <span style="color:#667085;">/ {{ $v->usage_limit ? number_format($v->usage_limit) : '∞' }}</span>
                                    <div style="font-size:11px;color:#667085;">{{ $v->per_user_limit > 0 ? ($v->per_user_limit . ' lượt/KH') : 'Không giới hạn/KH' }}</div>
                                </td>
                                <td style="white-space:nowrap;font-size:12px;">
                                    <div>Từ: {{ $v->starts_at ? $v->starts_at->format('d/m/Y') : 'Ngay lập tức' }}</div>
                                    <div style="color:#667085;">Đến: {{ $v->expires_at ? $v->expires_at->format('d/m/Y') : 'Không thời hạn' }}</div>
                                </td>
                                <td>
                                    @if($v->is_active && $v->isCurrentlyValidTime() && !$v->isExhausted())
                                        <span class="adm-pill is-green">Đang hoạt động</span>
                                    @elseif(!$v->is_active)
                                        <span class="adm-pill is-gray">Tạm dừng</span>
                                    @else
                                        <span class="adm-pill is-red">Hết hạn / Hết lượt</span>
                                    @endif
                                </td>
                                <td class="text-right" style="white-space:nowrap;">
                                    <div class="d-inline-flex align-items-center" style="gap: 5px;">
                                        <a href="{{ route('admin.voucher.usages', $v->id) }}" class="adm-btn is-sm" title="Xem lịch sử dùng">
                                            <i class="feather icon-list"></i>
                                        </a>
                                        <a href="{{ route('admin.voucher.edit', $v->id) }}" class="adm-btn is-sm">Sửa</a>
                                        <form method="POST" action="{{ route('admin.voucher.toggle', $v->id) }}" style="margin:0;">
                                            @csrf
                                            <button type="submit" class="adm-btn is-sm" title="{{ $v->is_active ? 'Tạm dừng' : 'Kích hoạt' }}">
                                                {{ $v->is_active ? 'Tắt' : 'Bật' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.voucher.delete', $v->id) }}" style="margin:0;" onsubmit="return confirm('Xóa mã giảm giá {{ $v->code }}?');">
                                            @csrf
                                            <button type="submit" class="adm-btn is-sm is-danger" title="Xóa">
                                                <i class="feather icon-trash-2"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-5" style="color:#667085;">
                                    Chưa có mã giảm giá nào. <a href="{{ route('admin.voucher.create') }}" style="color:#0159a0;font-weight:600;">Tạo mã đầu tiên ngay →</a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($vouchers->hasPages())
            <div class="adm-card-bd border-top d-flex justify-content-end">
                {{ $vouchers->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
