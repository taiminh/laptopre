@extends('templates.admin.master')
@section('content')
<div class="pcoded-main-container">
    <div class="pcoded-content">
        <div class="adm-page-hd">
            <div>
                <h1 class="adm-page-title">Lịch sử sử dụng mã {{ strtoupper($voucher->code) }}</h1>
                <p class="adm-page-sub">{{ $voucher->name }} · {{ $voucher->scopeLabelsText(false) }}</p>
            </div>
            <div class="d-flex" style="gap: 8px;">
                <a href="{{ route('admin.voucher.edit', $voucher->id) }}" class="adm-btn">Chỉnh sửa mã</a>
                <a href="{{ route('admin.voucher.index') }}" class="adm-btn"><i class="feather icon-arrow-left"></i> Danh sách Voucher</a>
            </div>
        </div>

        <div class="adm-kpi-row">
            <div class="adm-kpi-box">
                <div class="adm-kpi-hd"><span class="adm-kpi-lbl">Đã cấp vào ví khách</span></div>
                <div class="adm-kpi-val">{{ number_format($walletCount) }}</div>
                <div class="adm-kpi-foot"><span>Còn chưa dùng: <strong>{{ number_format($walletAvailable) }}</strong></span></div>
            </div>
            <div class="adm-kpi-box">
                <div class="adm-kpi-hd"><span class="adm-kpi-lbl">Lượt đã sử dụng</span></div>
                <div class="adm-kpi-val">{{ number_format($voucher->used_count) }}</div>
                <div class="adm-kpi-foot"><span>Giới hạn: <strong>{{ $voucher->usage_limit ?: 'Không giới hạn' }}</strong></span></div>
            </div>
            <div class="adm-kpi-box">
                <div class="adm-kpi-hd"><span class="adm-kpi-lbl">Tổng tiền đã giảm</span></div>
                <div class="adm-kpi-val">{{ number_format($totalDiscount, 0, ',', '.') }}₫</div>
                <div class="adm-kpi-foot"><span>Mức ưu đãi: <strong>{{ $voucher->discountBadgeText(false) }}</strong></span></div>
            </div>
            <div class="adm-kpi-box">
                <div class="adm-kpi-hd"><span class="adm-kpi-lbl">Điều kiện áp dụng</span></div>
                <div class="adm-kpi-val" style="font-size:16px;">{{ $voucher->min_order_amount > 0 ? (number_format($voucher->min_order_amount, 0, ',', '.') . '₫') : '0₫' }}</div>
                <div class="adm-kpi-foot"><span>{{ $voucher->scopeLabelsText(false) }}</span></div>
            </div>
        </div>

        <div class="adm-card">
            <div class="adm-card-hd">
                <h5><i class="feather icon-list text-primary"></i> Chi tiết đơn hàng áp dụng mã ({{ $usages->total() }})</h5>
            </div>
            <div class="table-responsive">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th>Thời gian</th>
                            <th>Đơn hàng</th>
                            <th>Khách hàng</th>
                            <th>Số điện thoại</th>
                            <th class="text-right">Giá trị đơn</th>
                            <th class="text-right">Tiền giảm Voucher</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($usages as $u)
                            <tr>
                                <td style="white-space:nowrap;">{{ $u->used_at ? $u->used_at->format('d/m/Y H:i') : '-' }}</td>
                                <td>
                                    @if($u->order_id)
                                        <a href="{{ route('admin.order.show', $u->order_id) }}" style="font-weight:700;color:#0159a0;">#{{ $u->order_id }}</a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>{{ $u->customer ? $u->customer->display_name : 'Khách lẻ' }}</td>
                                <td>{{ $u->phone_number ?: ($u->customer ? $u->customer->phone_number : '—') }}</td>
                                <td class="text-right">{{ number_format((float)$u->order_subtotal, 0, ',', '.') }}₫</td>
                                <td class="text-right"><strong style="color:#027a48;">-{{ number_format((float)$u->discount_amount, 0, ',', '.') }}₫</strong></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5" style="color:#667085;">Chưa có đơn hàng nào sử dụng mã giảm giá này.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($usages->hasPages())
            <div class="adm-card-bd border-top d-flex justify-content-end">{{ $usages->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
