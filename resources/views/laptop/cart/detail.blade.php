@extends('templates.laptop.master')

@section('header')
    <title>{{ ui('cart.order_detail_title', 'Chi tiết đơn hàng') }} #{{ $order->id }} - Thanh Hương Technology</title>
    <link rel="stylesheet" href="/templates/laptopre/assets/css/base.css?v={{ filemtime(public_path('templates/laptopre/assets/css/base.css')) }}">
    <link rel="stylesheet" href="/templates/laptopre/assets/css/order-history.css?v={{ filemtime(public_path('templates/laptopre/assets/css/order-history.css')) }}">
    <style>
        .detail-box { background: #fff; padding: 20px; border-radius: 12px; border: 1px solid #eaecf0; height: 100%; }
        .detail-box h5 { font-size: 15px; font-weight: 700; color: #111; margin-bottom: 15px; text-transform: uppercase; border-bottom: 1px solid #f0f0f0; padding-bottom: 10px; }
        .detail-info p { margin-bottom: 8px; font-size: 14px; color: #444; display: flex; align-items: baseline; }
        .detail-info p i { width: 20px; color: #0159a0; }
        .detail-info p strong { color: #222; font-weight: 600; margin-left: 5px; }
    </style>
@stop

@section('content')

@php
    // Xử lý json địa chỉ
    $addressString = '';
    if ($order->delivery_type == 'giao-hang' && is_array($order->shipping_address)) {
        $addr = $order->shipping_address;
        $addressString = $addr['address'] ?? '';
        if (!empty($addr['ward_id'])) {
            $ward = App\Model\Ward::find($addr['ward_id']);
            if($ward) $addressString .= ', ' . $ward->name;
        }
        if (!empty($addr['district_id'])) {
            $district = App\Model\District::find($addr['district_id']);
            if($district) $addressString .= ', ' . $district->name;
        }
        if (!empty($addr['city_id'])) {
            $city = App\Model\City::find($addr['city_id']);
            if($city) $addressString .= ', ' . $city->name;
        }
    } else {
        $addressString = ui('cart.store_pickup', 'Nhận tại cửa hàng') . ': ' . $order->pickup_store_name;
    }
@endphp

<section class="th-history-wrap" style="padding-top: 30px;">
    <div class="container">
        <a href="{{ locale_url('/lich-su-mua-hang') }}" style="color: #0159a0; text-decoration: none; font-weight: 600; display: inline-block; margin-bottom: 20px;">
            <i class="fas fa-arrow-left mr-1"></i> {{ ui('cart.back_to_order_list', 'Quay lại danh sách đơn hàng') }}
        </a>
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="font-weight-bold" style="font-size: 24px;">{{ ui('cart.order_detail_title', 'Chi tiết đơn hàng') }} <span class="text-primary">#{{ $order->id }}</span></h2>
            
            @if($order->status == 0)
                <span class="status-badge new" style="font-size: 14px; padding: 8px 15px;">{{ ui('cart.status_prefix', 'Trạng thái:') }} {{ ui('cart.status_new', 'Mới đặt') }}</span>
            @elseif($order->status == 1)
                <span class="status-badge processing" style="font-size: 14px; padding: 8px 15px;">{{ ui('cart.status_prefix', 'Trạng thái:') }} {{ ui('cart.status_processing', 'Đang xử lý') }}</span>
            @elseif($order->status == 2)
                <span class="status-badge completed" style="font-size: 14px; padding: 8px 15px;">{{ ui('cart.status_prefix', 'Trạng thái:') }} {{ ui('cart.status_completed', 'Hoàn thành') }}</span>
            @else
                <span class="status-badge canceled" style="font-size: 14px; padding: 8px 15px;">{{ ui('cart.status_prefix', 'Trạng thái:') }} {{ ui('cart.status_canceled', 'Đã hủy') }}</span>
            @endif
        </div>
        
        <div class="row mb-4">
            <div class="col-md-6 mb-3 mb-md-0">
                <div class="detail-box">
                    <h5><i class="fas fa-map-marker-alt text-primary mr-2"></i> {{ ui('cart.shipping_info', 'Thông tin nhận hàng') }}</h5>
                    <div class="detail-info">
                        <p><i class="fas fa-user"></i> {{ ui('cart.recipient_label', 'Người nhận:') }} <strong>{{ $order->customer->name ?? session('current_customer_name') }}</strong></p>
                        <p><i class="fas fa-phone-alt"></i> {{ ui('cart.phone_label', 'Số điện thoại:') }} <strong>{{ $order->customer->phone_number ?? session('current_customer_phone') }}</strong></p>
                        <p><i class="fas fa-truck"></i> {{ ui('cart.delivery_type_label', 'Hình thức:') }} <strong>{{ $order->delivery_type == 'giao-hang' ? ui('cart.home_delivery', 'Giao hàng tận nơi') : ui('cart.store_pickup', 'Nhận tại cửa hàng') }}</strong></p>
                        <p style="align-items: flex-start;"><i class="fas fa-home" style="margin-top: 4px;"></i> <span>{{ ui('cart.address_label', 'Địa chỉ:') }} <strong>{{ trim($addressString, ', ') }}</strong></span></p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="detail-box">
                    <h5><i class="fas fa-credit-card text-primary mr-2"></i> {{ ui('cart.payment_info', 'Thông tin thanh toán') }}</h5>
                    <div class="detail-info">
                        <p><i class="fas fa-money-check-alt"></i> {{ ui('cart.method_label', 'Phương thức:') }} <strong>{{ $order->payment_method }}</strong></p>
                        <p><i class="fas fa-calendar-alt"></i> {{ ui('cart.order_date_label', 'Ngày đặt:') }} <strong>{{ $order->created_at->format('H:i - d/m/Y') }}</strong></p>
                        @if($order->note)
                            <p style="align-items: flex-start;"><i class="fas fa-comment-dots" style="margin-top: 4px;"></i> <span>{{ ui('cart.note_label', 'Ghi chú:') }} <strong style="color: #d70018;">{{ $order->note }}</strong></span></p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="th-order-card">
            <div class="th-order-header bg-white">
                <strong style="font-size: 16px;">{{ ui('cart.purchased_items', 'Sản phẩm đã mua') }}</strong>
            </div>

            <div class="th-order-body">
                @foreach($order->items as $item)
                    @php
                        $config = App\Model\Config::find($item->config_id);
                        $product = $config && $config->color ? $config->color->product : null;
                        $img = $product ? $product->picture : 'default.png';
                        $slug = $product ? $product->slug : '';
                        $type = $product ? $product->type : 'laptop';
                        $productUrl = $slug ? locale_url('/' . $type . '/' . $slug) : 'javascript:void(0)';
                    @endphp
                    <div class="th-order-item">
                        <a href="{{ $productUrl }}">
                            <img src="/upload/{{ $img }}" alt="{{ $item->product_name }}" class="th-order-img">
                        </a>
                        <div class="th-order-info">
                            <a href="{{ $productUrl }}" class="th-order-name" style="text-decoration: none;">
                                {{ $item->product_name }}
                                @if($item->is_combo) <span class="badge-combo">{{ ui('product.upsale_buy_with', 'Mua kèm') }}</span> @endif
                            </a>
                            <span class="th-order-qty">{{ ui('cart.quantity', 'Số lượng') }}: <strong>x{{ $item->qty }}</strong></span>
                            
                            @if($item->promotion_detail || $item->gift_detail)
                                <div style="margin-top: 5px; font-size: 12px;">
                                    @if($item->promotion_detail)
                                        <div style="color: #d70018;"><i class="fas fa-tag"></i> {{ ui('product.promo_short', 'KM') }}: {{ $item->promotion_detail }}</div>
                                    @endif
                                    @if($item->gift_detail && is_array($item->gift_detail))
                                        <div style="color: #28a745;"><i class="fas fa-gift"></i> {{ ui('product.gift_short', 'Quà') }}: {{ implode(', ', $item->gift_detail) }}</div>
                                    @endif
                                </div>
                            @endif
                        </div>
                        <div class="th-order-price" style="font-size: 16px;">
                            {{ number_format($item->price, 0, ',', '.') }}₫
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="th-order-footer" style="flex-direction: column; align-items: flex-end;">
                <div style="width: 300px;">
                    <div class="d-flex justify-content-between mb-2">
                        <span style="color: #666;">{{ ui('cart.subtotal_label', 'Tổng tạm tính:') }}</span>
                        <strong>{{ number_format($order->total_amount, 0, ',', '.') }}₫</strong>
                    </div>
                    @if($order->discount_amount > 0)
                        <div class="d-flex justify-content-between mb-2">
                            <span style="color: #666;">{{ ui('cart.promo_voucher_label', 'Khuyến mãi / Voucher:') }}</span>
                            <strong style="color: #d70018;">-{{ number_format($order->discount_amount, 0, ',', '.') }}₫</strong>
                        </div>
                    @endif
                    <div class="d-flex justify-content-between mt-3 pt-3" style="border-top: 1px dashed #ddd;">
                        <span style="color: #333; font-weight: 600; font-size: 16px;">{{ ui('cart.grand_total_label', 'Thành tiền:') }}</span>
                        <strong style="color: #d70018; font-size: 22px;">{{ number_format($order->final_amount, 0, ',', '.') }}₫</strong>
                    </div>
                </div>
            </div>
            
        </div>
    </div>
</section>

@stop