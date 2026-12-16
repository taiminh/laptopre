@extends('templates.admin.master')
@section('content')

    <div class="pcoded-main-container">
        <div class="pcoded-content">
            <div class="page-header">
                <div class="page-block">
                    <div class="row align-items-center">
                        <div class="col-md-12">
                            <div class="page-header-title">
                                <h5 class="m-b-10">Chi tiết khách hàng</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a></li>
                                <li class="breadcrumb-item"><a href="{{ route('admin.store_customer.index') }}">Khách hàng</a></li>
                                <li class="breadcrumb-item">{{ $customer->name }}</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                {{-- THÔNG TIN KHÁCH HÀNG --}}
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header"><h5>Thông tin cá nhân</h5></div>
                        <div class="card-body">
                            <div class="text-center mb-3">
                                @if($customer->avatar_url)
                                    <img src="{{ $customer->avatar_url }}" style="width:90px;height:90px;border-radius:50%;object-fit:cover;border:3px solid #0159A0;">
                                @else
                                    <div style="width:90px;height:90px;border-radius:50%;background:#0159A0;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:36px;font-weight:bold;">
                                        {{ strtoupper(mb_substr($customer->name ?? 'K', 0, 1)) }}
                                    </div>
                                @endif
                                <h5 class="mt-2 mb-0">{{ $customer->name }}</h5>
                                <small class="text-muted">#{{ $customer->id }} • {{ strtoupper($customer->last_login_provider ?? 'N/A') }}</small>
                            </div>

                            <table class="table table-sm table-borderless mb-0">
                                <tr><th width="120">SĐT</th><td>{{ $customer->phone_number }}</td></tr>
                                <tr><th>Email</th><td>{{ $customer->email ?: '—' }}</td></tr>
                                <tr><th>Giới tính</th><td>{{ $customer->gender === 1 ? 'Nam' : ($customer->gender === 0 ? 'Nữ' : '—') }}</td></tr>
                                <tr><th>Công ty</th><td>{{ $customer->company ?: '—' }}</td></tr>
                                <tr><th>MST</th><td>{{ $customer->masothue ?: '—' }}</td></tr>
                                <tr><th>Địa chỉ</th><td>{{ $customer->address ?: '—' }}</td></tr>
                                <tr><th>Đăng nhập</th><td>
                                    {{ $customer->last_login_at ? $customer->last_login_at->format('d/m/Y H:i') : '—' }}
                                </td></tr>
                                <tr><th>Tạo lúc</th><td>{{ $customer->created_at->format('d/m/Y H:i') }}</td></tr>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- DANH SÁCH ĐƠN HÀNG --}}
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header">
                            <h5>Đơn hàng ({{ $customer->orders->count() }})</h5>
                        </div>
                        <div class="card-body">
                            @if($customer->orders->count() > 0)
                                <div class="table-responsive">
                                    <table class="table table-striped table-bordered table-hover">
                                        <thead>
                                            <tr>
                                                <th>Mã đơn</th>
                                                <th>Ngày đặt</th>
                                                <th>SL SP</th>
                                                <th>Thanh toán</th>
                                                <th>Trạng thái</th>
                                                <th>Thao tác</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($customer->orders as $order)
                                                @php $st = $statuses[$order->status] ?? ['label'=>'—','color'=>'secondary','icon'=>'fa-question']; @endphp
                                                <tr id="order-row-{{ $order->id }}">
                                                    <td><strong>#{{ $order->id }}</strong></td>
                                                    <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                                                    <td><span class="badge badge-secondary">{{ $order->items->count() }}</span></td>
                                                    <td>
                                                        {{ $order->payment_method }}<br>
                                                        <strong class="text-danger">{{ number_format($order->final_amount, 0, ',', '.') }}₫</strong>
                                                    </td>
                                                    <td>
                                                        <span id="order-status-badge-{{ $order->id }}"
                                                              class="badge badge-{{ $st['color'] }}"
                                                              style="font-size:12px; padding:6px 10px;">
                                                            <i class="fa {{ $st['icon'] }}"></i> {{ $st['label'] }}
                                                        </span>
                                                    </td>
                                                    <td width="220">
                                                        {{-- Dropdown đổi trạng thái --}}
                                                        <div class="btn-group">
                                                            <button type="button" class="btn btn-sm btn-{{ $st['color'] }} dropdown-toggle" data-toggle="dropdown">
                                                                <i class="fa {{ $st['icon'] }}"></i> {{ $st['label'] }}
                                                            </button>
                                                            <ul class="dropdown-menu">
                                                                @foreach($statuses as $sId => $sInfo)
                                                                    <li>
                                                                        <a href="javascript:void(0)"
                                                                           class="text-primary dropdown-item {{ $sId == $order->status ? 'active' : '' }}"
                                                                           onclick="updateOrderStatus({{ $order->id }}, {{ $sId }})">
                                                                            <i class="fa {{ $sInfo['icon'] }} text-{{ $sInfo['color'] }}"></i> {{ $sInfo['label'] }}
                                                                        </a>
                                                                    </li>
                                                                @endforeach
                                                            </ul>
                                                        </div>

                                                        <button class="btn btn-sm btn-outline-info" onclick="viewOrderDetail({{ $order->id }})">
                                                            <i class="feather icon-eye"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <p class="text-center text-muted">Khách hàng chưa có đơn hàng nào.</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL XEM CHI TIẾT ĐƠN --}}
    <div class="modal fade" id="orderDetailModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Chi tiết đơn hàng #<span id="od-id"></span></h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body" id="order-detail-body">
                    <div class="text-center py-4"><i class="fa fa-spinner fa-spin"></i> Đang tải...</div>
                </div>
            </div>
        </div>
    </div>

@endsection

@section('js')
<script>
    const STATUSES = @json($statuses);
    const ROUTE_UPDATE_STATUS = "{{ route('admin.store_customer.update_status') }}";
    const ROUTE_ORDER_DETAIL  = "{{ route('admin.store_customer.order_detail', 0) }}";
    const CSRF = "{{ csrf_token() }}";

    // ==========================================================
    // AJAX: ĐỔI TRẠNG THÁI ĐƠN HÀNG
    // ==========================================================
    function updateOrderStatus(orderId, newStatus) {
        if (!confirm(`Chuyển đơn hàng #${orderId} sang trạng thái "${STATUSES[newStatus].label}"?`)) {
            return;
        }

        $.ajax({
            url: ROUTE_UPDATE_STATUS,
            type: 'POST',
            data: {
                _token: CSRF,
                id: orderId,
                status: newStatus
            },
            success: function(res) {
                if (!res.success) {
                    alert(res.message || 'Có lỗi xảy ra');
                    return;
                }
                // Cập nhật badge trên table
                const badge = $('#order-status-badge-' + orderId);
                badge.removeClass().addClass('badge badge-' + res.color)
                      .attr('style', 'font-size:12px; padding:6px 10px;')
                      .html('<i class="fa ' + res.icon + '"></i> ' + res.label);

                // Cập nhật nút dropdown
                const btn = badge.closest('tr').find('.btn-group .btn');
                btn.removeClass().addClass('btn btn-sm btn-' + res.color + ' dropdown-toggle')
                   .html('<i class="fa ' + res.icon + '"></i> ' + res.label);

                // Cập nhật item active trong dropdown
                badge.closest('tr').find('.dropdown-menu .dropdown-item').removeClass('active');
                badge.closest('tr').find(`.dropdown-menu .dropdown-item:eq(${newStatus})`).addClass('active');

                // Toast nhỏ
                toastr.success(res.message);
            },
            error: function() {
                alert('Lỗi kết nối máy chủ');
            }
        });
    }

    // ==========================================================
    // AJAX: XEM CHI TIẾT ĐƠN
    // ==========================================================
    function viewOrderDetail(orderId) {
        $('#od-id').text(orderId);
        $('#order-detail-body').html('<div class="text-center py-4"><i class="fa fa-spinner fa-spin"></i> Đang tải...</div>');
        $('#orderDetailModal').modal('show');

        $.ajax({
            url: ROUTE_ORDER_DETAIL.replace('/0/', '/' + orderId + '/'),
            type: 'GET',
            success: function(res) {
                if (!res.success) {
                    $('#order-detail-body').html('<div class="text-danger">' + res.message + '</div>');
                    return;
                }
                const o = res.order;
                const money = n => new Intl.NumberFormat('vi-VN').format(n) + '₫';

                let html = `
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary"><i class="fa fa-user"></i> Khách hàng</h6>
                            <p><strong>${o.customer_name}</strong><br>
                               <i class="fa fa-phone"></i> ${o.customer_phone}<br>
                               <small class="text-muted">${o.created_at}</small></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-primary"><i class="fa fa-info-circle"></i> Trạng thái</h6>
                            <p><span class="badge badge-${o.status_color}" style="font-size:13px;padding:8px 12px;">${o.status_label}</span></p>
                            <h6 class="text-primary mt-3"><i class="fa fa-credit-card"></i> Thanh toán</h6>
                            <p>Phương thức: <strong>${o.payment_method}</strong><br>
                               ${o.delivery_type === 'giao-hang' ? '<i class="fa fa-truck"></i> Giao hàng tận nơi' : '<i class="fa fa-store"></i> Nhận tại: ' + (o.pickup_store || '—')}</p>
                        </div>
                    </div>

                    <h6 class="text-primary mt-3"><i class="fa fa-shopping-cart"></i> Sản phẩm (${res.items.length})</h6>
                    <table class="table table-sm table-bordered">
                        <thead><tr><th>Sản phẩm</th><th>SL</th><th class="text-right">Đơn giá</th><th class="text-right">Thành tiền</th></tr></thead>
                        <tbody>
                `;
                res.items.forEach(it => {
                    html += `
                        <tr>
                            <td>${it.name} ${it.is_combo ? '<span class="badge badge-warning">Mua kèm</span>' : ''}</td>
                            <td>${it.qty}</td>
                            <td class="text-right">${money(it.price)}</td>
                            <td class="text-right"><strong>${money(it.subtotal)}</strong></td>
                        </tr>
                    `;
                });
                html += `
                        </tbody>
                        <tfoot>
                            <tr><td colspan="3" class="text-right">Tổng tạm tính:</td><td class="text-right"><strong>${money(o.total_amount)}</strong></td></tr>
                            <tr><td colspan="3" class="text-right text-danger">Giảm giá:</td><td class="text-right text-danger"><strong>-${money(o.discount_amount)}</strong></td></tr>
                            <tr><td colspan="3" class="text-right">Thành tiền:</td><td class="text-right"><strong style="color:#0159A0;font-size:16px;">${money(o.final_amount)}</strong></td></tr>
                        </tfoot>
                    </table>
                `;

                if (o.note) {
                    html += `<p class="mt-2"><strong>Ghi chú:</strong> <span class="text-danger">${o.note}</span></p>`;
                }

                $('#order-detail-body').html(html);
            },
            error: function() {
                $('#order-detail-body').html('<div class="text-danger">Lỗi tải chi tiết đơn hàng</div>');
            }
        });
    }
</script>
@endsection
