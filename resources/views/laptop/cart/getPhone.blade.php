@extends('templates.laptop.master')

@section('meta_robots')
    <meta name="robots" content="noindex, nofollow">
@stop

@section('header')
    <title>{{ ui('header.order_history', 'Tra cứu đơn hàng') }} - Thanh Hương Technology</title>
    <meta name="description" content="{{ ui('cart.order_history_meta_desc', 'Tra cứu nhanh tình trạng và lịch sử đơn hàng đã mua tại Thanh Hương Technology.') }}">
    <link rel="stylesheet" href="/templates/laptopre/assets/css/base.css?v={{ filemtime(public_path('templates/laptopre/assets/css/base.css')) }}">
    <link rel="stylesheet" href="/templates/laptopre/assets/css/order-history.css?v={{ filemtime(public_path('templates/laptopre/assets/css/order-history.css')) }}">
@stop

@section('content')

@if(session()->has('current_customer_id'))
    <section class="th-history-wrap">
        <div class="container">
            <nav class="breadcrumb" aria-label="breadcrumb">
                <a href="{{ locale_url('/') }}">{{ ui('common.home', 'Trang chủ') }}</a>
                <span class="separator">›</span>
                <a class="unactive">{{ ui('header.order_history', 'Tra cứu đơn hàng') }}</a>
            </nav>

            <div class="justify-content-between mb-4 mt-2">
                <h2 class="font-weight-bold" style="font-size: 24px;">{{ ui('cart.orders_of', 'Đơn hàng của:') }} <span class="text-primary">{{ session()->get('current_customer_name') }}</span></h2>
            </div>
            
            <div class="row">
                <div class="col-12">
                    @if(isset($orders) && $orders->count() > 0)
                        @foreach($orders as $order)
                            <div class="th-order-card">
                                
                                <div class="th-order-header">
                                    <div>
                                        <span class="th-order-id">{{ ui('cart.order_code', 'Đơn hàng') }} #{{ $order->id }}</span>
                                        <span class="th-order-time"><i class="far fa-clock"></i> {{ $order->created_at->format('d/m/Y H:i') }}</span>
                                    </div>
                                    <div>
                                        @if($order->status == 0)
                                            <span class="status-badge new">{{ ui('cart.status_new', 'Mới đặt') }}</span>
                                        @elseif($order->status == 1)
                                            <span class="status-badge processing">{{ ui('cart.status_processing', 'Đang xử lý') }}</span>
                                        @elseif($order->status == 2)
                                            <span class="status-badge completed">{{ ui('cart.status_completed', 'Hoàn thành') }}</span>
                                        @else
                                            <span class="status-badge canceled">{{ ui('cart.status_canceled', 'Đã hủy') }}</span>
                                        @endif
                                    </div>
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
                                                <span class="th-order-qty">x{{ $item->qty }}</span>
                                            </div>
                                            <div class="th-order-price">
                                                {{ number_format($item->price, 0, ',', '.') }}₫
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="th-order-footer" style="justify-content: space-between;">
                                    <div>
                                        <a href="{{ locale_url(route('laptop.order.detail', $order->id, false)) }}" class="btn btn-outline-primary" style="padding: 6px 15px; border-radius: 6px; font-size: 14px; font-weight: 600;">{{ ui('common.view_details', 'Xem chi tiết') }}</a>
                                    </div>
                                    
                                    <div style="display: flex; align-items: center; gap: 20px;">
                                        @if($order->discount_amount > 0)
                                            <span class="th-order-discount">{{ ui('cart.discount_label', 'Giảm giá:') }} -{{ number_format($order->discount_amount, 0, ',', '.') }}₫</span>
                                        @endif
                                        <div class="th-order-total-label">
                                            {{ ui('cart.grand_total_label', 'Thành tiền:') }} <span class="th-order-total-price">{{ number_format($order->final_amount, 0, ',', '.') }}₫</span>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        @endforeach
                    @else
                        <div class="th-empty-order">
                            <img src="/templates/laptopre/assets/images/empty-cart.png" alt="Empty">
                            <h5>{{ ui('cart.no_orders_yet', 'Bạn chưa có đơn hàng nào trên hệ thống') }}</h5>
                            <a href="{{ locale_url('/') }}" class="btn btn-primary" style="border-radius: 8px;">{{ ui('cart.continue_shopping', 'Tiếp tục mua sắm') }}</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

@else
    <section class="th-history-wrap">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-5">
                    <div class="th-history-card">
                        
                        <div id="step-phone">
                            <img src="/templates/laptopre/assets/images/i1.png" class="th-history-icon" alt="{{ ui('header.order_history', 'Tra cứu đơn hàng') }}">
                            <h3 class="th-history-title">{{ ui('header.order_history', 'Tra cứu đơn hàng') }}</h3>
                            <p class="th-history-desc">{{ ui('cart.lookup_phone_desc', 'Nhập số điện thoại mua hàng để xem lịch sử.') }}</p>
                            
                            <form id="phoneForm">
                                @csrf
                                <input type="tel" name="phone" id="phone" class="th-input-custom" placeholder="{{ ui('cart.phone_example', 'Ví dụ: 0912345678') }}" autocomplete="off" maxlength="11" required>
                                <button type="submit" id="btn-phone-submit" class="btn-submit-history">
                                    {{ ui('common.continue', 'Tiếp tục') }} <i class="fas fa-arrow-right ml-2"></i>
                                </button>
                            </form>
                        </div>

                        <div id="step-otp" style="display: none;">
                            <i class="fas fa-shield-alt" style="font-size: 50px; color: #0159a0; margin-bottom: 20px;"></i>
                            <h3 class="th-history-title">{{ ui('cart.zalo_verify_title', 'Xác thực Zalo') }}</h3>
                            <p class="th-history-desc">{{ ui('header.auth_otp_sent_desc', 'Mã OTP đã được gửi đến Zalo số') }} <strong id="display-phone" style="color: #111;"></strong></p>
                            
                            <form id="otpForm">
                                <input type="text" id="otp_code" class="th-input-custom" placeholder="{{ ui('cart.enter_6_otp', 'Nhập 6 số OTP') }}" maxlength="6">
                                <button type="submit" class="btn-submit-history mb-3">{{ ui('common.confirm', 'Xác nhận') }}</button>
                                <a href="javascript:void(0)" onclick="$('#step-otp').hide(); $('#step-phone').fadeIn();" style="color: #0159a0; text-decoration: none; font-size: 14px;">{{ ui('header.auth_change_phone', 'Thay đổi số điện thoại') }}</a>
                            </form>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </section>
@endif

@stop

@section('footer')
<script>
    $(document).ready(function() {
        
        $('#phoneForm').submit(function(e){
            e.preventDefault();
            
            var phone = $("#phone").val();
            var btn = $("#btn-phone-submit");
            var originalText = btn.html();
            
            if(phone.length < 9) {
                alert(@json(ui('header.auth_invalid_phone', 'Vui lòng nhập đúng số điện thoại!')));
                return;
            }

            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> ' + @json(ui('common.processing', 'Đang xử lý...')));

            // LOGIC HIỆN TẠI (BYPASS OTP)
            $.ajax({
                url: '/bypass-login-history', 
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    phone: phone
                },
                success: function(res) {
                    if(res.success) {
                        window.location.reload();
                    } else {
                        alert(res.message);
                        btn.prop('disabled', false).html(originalText);
                    }
                },
                error: function() {
                    alert(@json(ui('common.error_try_again', 'Có lỗi xảy ra, vui lòng thử lại sau.')));
                    btn.prop('disabled', false).html(originalText);
                }
            });
        });
    });
</script>
@stop