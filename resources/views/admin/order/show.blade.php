@extends('templates.admin.master')
@section('content')

    <div class="pcoded-main-container">
        <div class="pcoded-content">
            <div class="page-header">
                <div class="page-block">
                    <div class="row align-items-center">
                        <div class="col-md-12">
                            <div class="page-header-title">
                                <h5 class="m-b-10">Chi tiết đơn hàng #{{ $order->id }}</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a></li>
                                <li class="breadcrumb-item"><a href="{{ route('admin.order.index') }}">Đơn hàng</a></li>
                                <li class="breadcrumb-item">#{{ $order->id }}</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                {{-- CỘT TRÁI: THÔNG TIN KHÁCH HÀNG & GIAO HÀNG[cite: 10] --}}
                <div class="col-lg-5">
                    <div class="card">
                        <div class="card-header">
                            <h5>Thông tin Đơn hàng & Khách hàng</h5>
                        </div>
                        <div class="card-body">
                            <table class="table table-sm table-borderless">
                                <tr><th width="140">Mã đơn hàng</th><td><strong>#{{ $order->id }}</strong></td></tr>
                                <tr><th>Ngày đặt</th><td>{{ $order->created_at->format('d/m/Y H:i') }}</td></tr>
                                <tr><th>Khách hàng</th><td><strong>{{ $order->customer->name ?? '—' }}</strong></td></tr>
                                <tr><th>Điện thoại</th><td><a class="text-primary" href="tel:{{ $order->customer->phone_number ?? '' }}">{{ $order->customer->phone_number ?? '—' }}</a></td></tr>
                                
                                <tr>
                                    <th>Trạng thái</th>
                                    <td>
                                        <span id="order-status-badge"
                                              class="badge badge-{{ $statuses[$order->status]['color'] }}"
                                              style="font-size:13px; padding:8px 12px;">
                                            <i class="fa {{ $statuses[$order->status]['icon'] }}"></i>
                                            {{ $statuses[$order->status]['label'] }}
                                        </span>
                                    </td>
                                </tr>

                                <tr><td colspan="2"><hr class="my-2"></td></tr>

                                <tr><th>Phương thức TT</th><td><span class="text-primary">{{ $order->payment_method }}</span></td></tr>
                                
                                <tr>
                                    <th>Hình thức nhận</th>
                                    <td>
                                        @if($order->delivery_type == 'giao-hang')
                                            <span class="badge badge-info">Giao hàng tận nơi</span>
                                            <br>
                                            @php
                                                // Kiểm tra nếu là chuỗi thì decode, nếu là mảng rồi thì dùng luôn
                                                $address = is_string($order->shipping_address) ? json_decode($order->shipping_address, true) : $order->shipping_address;
                                                if (!is_array($address)) $address = [];
                                            @endphp
                                            <small class="d-block mt-1">Đ/C: {{ $address['address'] ?? '—' }}</small>
                                        @else
                                            <span class="badge badge-secondary">Nhận tại siêu thị</span>
                                            <br>
                                            <small class="d-block mt-1">Cửa hàng: {{ $order->pickup_store_name }}</small>
                                        @endif
                                    </td>
                                </tr>

                                @if($order->note)
                                    <tr>
                                        <th>Ghi chú KH</th>
                                        <td><em class="text-danger">{{ $order->note }}</em></td>
                                    </tr>
                                @endif

                                @if($order->payment_bill)
                                    <tr>
                                        <th>Bill thanh toán</th>
                                        <td><a href="/upload/{{ $order->payment_bill }}" target="_blank" class="btn btn-sm btn-outline-primary text-primary"><i class="fa fa-image"></i> Xem Bill</a></td>
                                    </tr>
                                @endif
                            </table>

                            <hr>

                            <h6>Cập nhật trạng thái đơn</h6>
                            <div class="btn-group btn-group-justified" style="flex-wrap: wrap; gap: 5px;">
                                @foreach($statuses as $key => $st)
                                    <button type="button" 
                                       class="btn btn-sm btn-{{ $key == $order->status ? '' : 'outline-' }}{{$st['color'] }} {{ $key == $order->status ? 'active' : '' }} status-btn"
                                       onclick="setOrderStatus({{ $order->id }}, {{ $key }})">
                                        <i class="fa {{ $st['icon'] }}"></i> {{ $st['label'] }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                {{-- CỘT PHẢI: CHI TIẾT SẢN PHẨM[cite: 10] --}}
                <div class="col-lg-7">
                    <div class="card">
                        <div class="card-header">
                            <h5>Danh sách sản phẩm</h5>
                        </div>
                        <div class="card-body">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th width="40">STT</th>
                                        <th>Tên sản phẩm</th>
                                        <th width="80" class="text-center">SL</th>
                                        <th width="120" class="text-right">Đơn giá</th>
                                        <th width="120" class="text-right">Thành tiền</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($order->items as $i => $item)
                                        <tr>
                                            <td class="text-center">{{ $i + 1 }}</td>
                                            <td>
                                                <strong>{{ $item->product_name }}</strong>
                                                @if($item->promotion_detail)
                                                    <div class="text-success mt-1" style="font-size: 12px;"><i class="fa fa-gift"></i> {{ trim($item->promotion_detail, '"') }}</div>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <span class="badge badge-secondary" style="font-size: 13px; padding: 5px 10px;">{{ $item->qty }}</span>
                                            </td>
                                            <td class="text-right">{{ number_format($item->price, 0, ',', '.') }} đ</td>
                                            <td class="text-right font-weight-bold">{{ number_format($item->price * $item->qty, 0, ',', '.') }} đ</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="4" class="text-right">Tổng tiền hàng:</td>
                                        <td class="text-right"><strong>{{ number_format($order->total_amount, 0, ',', '.') }} đ</strong></td>
                                    </tr>
                                    <tr>
                                        <td colspan="4" class="text-right">Giảm giá:</td>
                                        <td class="text-right text-success"><strong>- {{ number_format($order->discount_amount, 0, ',', '.') }} đ</strong></td>
                                    </tr>
                                    <tr>
                                        <td colspan="4" class="text-right text-danger font-weight-bold" style="font-size: 16px;">TỔNG THANH TOÁN:</td>
                                        <td class="text-right text-danger font-weight-bold" style="font-size: 16px;">{{ number_format($order->final_amount, 0, ',', '.') }} đ</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <div class="card-footer text-right">
                            <a href="{{ route('admin.order.index') }}" class="btn btn-secondary">
                                <i class="fa fa-arrow-left"></i> Quay lại
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

<script>
    const ROUTE_SET_STATUS = "{{ route('admin.order.set_status') }}";
    const CSRF = "{{ csrf_token() }}";

    function setOrderStatus(id, status) {
        if (!confirm('Bạn muốn cập nhật trạng thái đơn hàng này?')) return;

        $.ajax({
            url: ROUTE_SET_STATUS,
            type: 'POST',
            data: { _token: CSRF, id: id, status: status },
            success: function(res) {
                if (!res.success) { 
                    alert(res.message); 
                    return; 
                }
                
                // Hiển thị thông báo góc màn hình
                // toastr.success(res.message);
                
                // ==========================================
                // 1. CẬP NHẬT BADGE TRẠNG THÁI (Giữ nguyên style)
                // ==========================================
                $('#order-status-badge')
                    .attr('class', 'badge badge-' + res.color) // Thay class màu mới (vd: badge-success)
                    .html('<i class="fa ' + res.icon + '"></i> ' + res.label); // Thay đổi icon và text

                // ==========================================
                // 2. CẬP NHẬT GIAO DIỆN CÁC NÚT BẤM (BUTTONS)
                // ==========================================
                // Reset tất cả các nút về dạng viền (outline) và bỏ active
                $('.status-btn').each(function() {
                    let currentClass = $(this).attr('class');
                    $(this).removeClass('active');
                    
                    // Regex biến đổi btn-primary thành btn-outline-primary
                    let newClass = currentClass.replace(/btn-(?!outline-)([a-z]+)/g, 'btn-outline-$1');
                    $(this).attr('class', newClass);
                });

                // Đổi nút vừa bấm thành dạng khối đặc (solid) và thêm active
                let clickedBtn = $(`button[onclick="setOrderStatus(${id}, ${status})"]`);
                let btnClass = clickedBtn.attr('class');
                clickedBtn.attr('class', btnClass.replace('btn-outline-', 'btn-')).addClass('active');

            },
            error: function() { alert('Lỗi kết nối đến máy chủ!'); }
        });
    }
</script>
@endsection
