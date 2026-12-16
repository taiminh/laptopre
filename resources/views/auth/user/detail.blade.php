@extends('templates.laptop.master')

@section('header')
    <title>{{ ui('account.order_detail_breadcrumb', 'Chi tiết đơn hàng #:id', ['id' => $order->id]) }} - Thanh Hương Technology</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/user.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/order-history.css') }}">
@stop

@section('content')
@php
    $meta = $order->statusMeta();
    $step = (int) $meta['step'];
    $currencyUnit = ui('common.currency_unit', '₫');
    $customerName = $order->customer ? $order->customer->display_name : session('current_customer_name');
    $customerPhone = $order->customer ? $order->customer->phone_number : session('current_customer_phone');
    $resolvedAddress = $order->resolvedShippingAddress();
@endphp

<main class="th-user-wrapper">
    <div class="container">
        <nav class="breadcrumb mb-2" aria-label="breadcrumb">
            <a href="{{ locale_url('/') }}">{{ ui('common.home', 'Trang chủ') }}</a>
            <span class="separator">›</span>
            <a href="{{ locale_url('/tai-khoan') }}">{{ ui('header.my_account', 'Tài khoản của tôi') }}</a>
            <span class="separator">›</span>
            <a href="{{ locale_url('/tai-khoan/lich-su-mua-hang') }}">{{ ui('header.my_orders', 'Đơn hàng của tôi') }}</a>
            <span class="separator">›</span>
            <span class="unactive">#{{ $order->id }}</span>
        </nav>

        <div class="th-user-layout">
            @if(isset($customer))
                @include('auth.user._sidebar', ['customer' => $customer, 'stats' => $stats ?? [], 'active' => 'orders'])
            @endif

            <div class="th-user-main">
                @php
                    $isEnDetail = (function_exists('current_locale') && current_locale() === 'en');
                    $detailCancelUrl = $isEnDetail
                        ? route('localized.user.cancel_order', ['locale' => current_locale(), 'id' => $order->id])
                        : route('auth.user.cancel_order', ['id' => $order->id]);
                @endphp

                @if(session('success'))
                    <div class="th-alert th-alert--success no-print">
                        <i class="fas fa-check-circle"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif
                @if(session('error'))
                    <div class="th-alert th-alert--danger no-print">
                        <i class="fas fa-exclamation-triangle"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if(isset($customer))
                    @include('auth.user._missing_phone_alert', ['customer' => $customer, 'active' => 'orders'])
                @endif

                <div class="d-flex justify-content-between align-items-center flex-wrap mb-3 no-print" style="gap: 10px;">
                    <a href="{{ locale_url('/tai-khoan/lich-su-mua-hang') }}" class="th-btn th-btn--ghost th-btn--sm">
                        <i class="fas fa-arrow-left"></i> {{ ui('account.back_to_orders', 'Quay lại danh sách đơn hàng') }}
                    </a>
                    <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                        @if($order->canBeCanceledByCustomer())
                            <button type="button"
                                class="th-btn th-btn--danger-outline th-btn--sm js-open-cancel-order"
                                data-order-id="{{ $order->id }}"
                                data-cancel-url="{{ $detailCancelUrl }}">
                                <i class="fas fa-times-circle"></i> {{ $isEnDetail ? 'Cancel Order' : 'Hủy đơn hàng' }}
                            </button>
                        @endif
                        <button type="button" onclick="window.print()" class="th-btn th-btn--outline th-btn--sm">
                            <i class="fas fa-print"></i> {{ ui('account.print_order', 'In đơn hàng') }}
                        </button>
                    </div>
                </div>

                <!-- HEADER ĐƠN HÀNG + TIẾN TRÌNH -->
                <div class="th-order-card">
                    <div class="th-order-header">
                        <div>
                            <h1 class="m-0 font-weight-bold" style="font-size: 20px; color: #0f172a;">
                                {{ ui('account.order_detail_breadcrumb', 'Chi tiết đơn hàng #:id', ['id' => $order->id]) }}
                            </h1>
                            <span class="th-order-time ml-0 mt-1 d-inline-block">
                                <i class="far fa-clock"></i> {{ $order->created_at ? $order->created_at->format('H:i - d/m/Y') : '—' }}
                            </span>
                        </div>
                        <div>
                            <span class="status-badge {{ $meta['badge_class'] }}">
                                <i class="fas {{ $meta['icon'] }}"></i> {{ $meta['label'] }}
                            </span>
                        </div>
                    </div>

                    @if((int) $order->status === 4)
                        <div class="p-3">
                            <div class="th-alert th-alert--danger mb-0">
                                <i class="fas fa-times-circle"></i>
                                <div>
                                    <strong>{{ ui('account.canceled_banner_title', 'Đơn hàng đã hủy') }}</strong><br>
                                    <span>{{ ui('account.canceled_banner_desc', 'Đơn hàng này đã bị hủy. Liên hệ hotline 0968.886.363 nếu bạn cần hỗ trợ đặt lại.') }}</span>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="th-tracker">
                            <div class="th-tracker-step {{ $step >= 1 ? 'is-done' : '' }} {{ $step === 1 ? 'is-current' : '' }}">
                                <span class="th-tracker-dot"><i class="fas fa-receipt"></i></span>
                                <span class="th-tracker-label">{{ ui('account.step_1_new', 'Đặt hàng') }}</span>
                            </div>
                            <div class="th-tracker-step {{ $step >= 2 ? 'is-done' : '' }} {{ $step === 2 ? 'is-current' : '' }}">
                                <span class="th-tracker-dot"><i class="fas fa-check"></i></span>
                                <span class="th-tracker-label">{{ ui('account.step_2_confirmed', 'Đã xác nhận') }}</span>
                            </div>
                            <div class="th-tracker-step {{ $step >= 3 ? 'is-done' : '' }} {{ $step === 3 ? 'is-current' : '' }}">
                                <span class="th-tracker-dot"><i class="fas fa-shipping-fast"></i></span>
                                <span class="th-tracker-label">{{ ui('account.step_3_shipping', 'Đang giao hàng') }}</span>
                            </div>
                            <div class="th-tracker-step {{ $step >= 4 ? 'is-done is-current' : '' }}">
                                <span class="th-tracker-dot"><i class="fas fa-check-double"></i></span>
                                <span class="th-tracker-label">{{ ui('account.step_4_completed', 'Hoàn thành') }}</span>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- THÔNG TIN NHẬN HÀNG & THANH TOÁN -->
                <div class="th-detail-info-grid">
                    <div class="th-detail-box">
                        <h4><i class="fas fa-map-marker-alt"></i> {{ ui('account.delivery_address_info', 'Thông tin người nhận & Giao hàng') }}</h4>
                        <div class="th-detail-row">
                            <i class="fas fa-user"></i>
                            <span>{{ ui('cart.recipient_label', 'Người nhận:') }} <strong>{{ $customerName }}</strong></span>
                        </div>
                        <div class="th-detail-row">
                            <i class="fas fa-phone-alt"></i>
                            <span>{{ ui('cart.phone_label', 'Số điện thoại:') }} <strong>{{ $customerPhone }}</strong></span>
                        </div>
                        <div class="th-detail-row">
                            <i class="fas fa-truck"></i>
                            <span>{{ ui('cart.delivery_type_label', 'Hình thức:') }} <strong>{{ $order->deliveryLabel() }}</strong></span>
                        </div>
                        <div class="th-detail-row">
                            <i class="fas fa-home"></i>
                            <span>{{ ui('account.shipping_address_label', 'Địa chỉ giao nhận:') }} <strong>{{ $resolvedAddress }}</strong></span>
                        </div>
                        @if(!empty($order->invoice_company) || !empty($order->invoice_tax_code))
                            <div class="th-detail-row">
                                <i class="fas fa-file-invoice"></i>
                                <span>VAT: <strong>{{ $order->invoice_company }} ({{ $order->invoice_tax_code }})</strong></span>
                            </div>
                        @endif
                    </div>

                    <div class="th-detail-box">
                        <h4><i class="fas fa-credit-card"></i> {{ ui('account.payment_and_note', 'Thanh toán & Thời gian đặt') }}</h4>
                        <div class="th-detail-row">
                            <i class="fas fa-money-check-alt"></i>
                            <span>{{ ui('cart.method_label', 'Phương thức:') }} <strong>{{ $order->paymentLabel() }}</strong></span>
                        </div>
                        <div class="th-detail-row">
                            <i class="fas fa-calendar-alt"></i>
                            <span>{{ ui('cart.order_date_label', 'Ngày đặt:') }} <strong>{{ $order->created_at ? $order->created_at->format('H:i - d/m/Y') : '—' }}</strong></span>
                        </div>
                        @if(!empty($order->coupon_code))
                            <div class="th-detail-row">
                                <i class="fas fa-tag"></i>
                                <span>Voucher: <strong class="text-primary">{{ $order->coupon_code }}</strong></span>
                            </div>
                        @endif
                        @if(!empty($order->note))
                            <div class="th-detail-row">
                                <i class="fas fa-sticky-note"></i>
                                <span>{{ ui('cart.note_label', 'Ghi chú:') }} <em>{{ $order->note }}</em></span>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- DANH SÁCH SẢN PHẨM -->
                <div class="th-order-card">
                    <div class="th-order-header">
                        <span class="font-weight-bold" style="color: #0f172a;">
                            <i class="fas fa-laptop text-primary mr-2"></i>
                            {{ ui('cart.ordered_items', 'Sản phẩm đã đặt') }} ({{ $order->items->count() }})
                        </span>
                    </div>

                    <div class="th-order-body">
                        @php $orderHasLaptopOrPc = false; @endphp
                        @foreach($order->items as $item)
                            @php
                                $product = $item->resolvedProduct();
                                $img = ($product && $product->picture) ? '/upload/' . ltrim($product->picture, '/') : '/templates/laptopre/assets/images/logo-thanh-huong-xanh-new.webp';
                                $slug = $product ? $product->slug : '';
                                $type = ($product && $product->type) ? $product->type : 'laptop';
                                if (in_array($type, ['laptop', 'may-ban'], true)) {
                                    $orderHasLaptopOrPc = true;
                                }
                                $productUrl = $slug ? locale_url('/' . $type . '/' . $slug) : null;
                                $unitPrice = (float) $item->price;
                                $qty = max(1, (int) $item->qty);
                                $lineSubtotal = $unitPrice * $qty;
                            @endphp
                            <div class="th-order-item">
                                @if($productUrl)
                                    <a href="{{ $productUrl }}">
                                        <img src="{{ $img }}" alt="{{ $item->product_name }}" class="th-order-img" loading="lazy">
                                    </a>
                                @else
                                    <img src="{{ $img }}" alt="{{ $item->product_name }}" class="th-order-img" loading="lazy">
                                @endif

                                <div class="th-order-info">
                                    @if($productUrl)
                                        <a href="{{ $productUrl }}" class="th-order-name">
                                            {{ $item->product_name }}
                                            @if($item->is_combo) <span class="badge-combo">{{ ui('cart.combo_tag', 'Mua kèm') }}</span> @endif
                                        </a>
                                    @else
                                        <span class="th-order-name">
                                            {{ $item->product_name }}
                                            @if($item->is_combo) <span class="badge-combo">{{ ui('cart.combo_tag', 'Mua kèm') }}</span> @endif
                                        </span>
                                    @endif

                                    <div class="th-order-qty">
                                        {{ ui('cart.quantity', 'Số lượng') }}: <strong>x{{ $qty }}</strong>
                                        &nbsp;|&nbsp;
                                        {{ number_format($unitPrice, 0, ',', '.') }}{{ $currencyUnit }}
                                    </div>

                                    @if($productUrl)
                                        <div class="mt-2 no-print">
                                            <a href="{{ $productUrl }}#reviews" class="th-btn th-btn--outline th-btn--sm" style="font-size: 12px; padding: 4px 10px;">
                                                <i class="far fa-star"></i> {{ ui('account.review_product_cta', 'Đánh giá sản phẩm') }}
                                            </a>
                                        </div>
                                    @endif
                                </div>

                                <div class="th-order-price-col">
                                    <div class="th-order-price">
                                        {{ number_format($lineSubtotal, 0, ',', '.') }}{{ $currencyUnit }}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- TỔNG TIỀN -->
                <div class="th-summary-box">
                    <div class="th-summary-row">
                        <span>{{ ui('cart.subtotal', 'Tạm tính') }}</span>
                        <strong>{{ number_format((float) $order->total_amount, 0, ',', '.') }}{{ $currencyUnit }}</strong>
                    </div>
                    <div class="th-summary-row">
                        <span>{{ ui('cart.discount', 'Giảm giá') }}</span>
                        <strong class="text-success">-{{ number_format((float) $order->discount_amount, 0, ',', '.') }}{{ $currencyUnit }}</strong>
                    </div>
                    @php $orderFreeShip = $orderHasLaptopOrPc || ((float) $order->final_amount > 20000000); @endphp
                    <div class="th-summary-row">
                        <span>{{ ui('cart.shipping_fee_label', 'Phí vận chuyển') }}</span>
                        @if($orderFreeShip)
                            <strong class="text-success">{{ ui('account.delivery_fee_free', 'Miễn phí') }}</strong>
                        @else
                            <strong style="color:#b45309;">{{ ui('cart.shipping_fee_cod_carrier', 'Theo đơn vị vận chuyển (CPN)') }}</strong>
                        @endif
                    </div>
                    <div class="th-summary-row is-total">
                        <span>{{ ui('cart.total_payable', 'Cần thanh toán') }}</span>
                        <strong>{{ number_format((float) $order->final_amount, 0, ',', '.') }}{{ $currencyUnit }}</strong>
                    </div>
                </div>

                <!-- HỖ TRỢ ĐƠN HÀNG -->
                <div class="th-support-strip no-print">
                    <div>
                        <strong style="color: #0f172a; font-size: 14.5px;">
                            <i class="fas fa-headset text-primary mr-1"></i>
                            {{ ui('account.need_support_order', 'Cần hỗ trợ cho đơn hàng #:id?', ['id' => $order->id]) }}
                        </strong>
                    </div>
                    <div class="d-flex flex-wrap" style="gap: 8px;">
                        <a href="tel:0968886363" class="th-btn th-btn--outline th-btn--sm">
                            <i class="fas fa-phone-alt"></i> {{ ui('account.hotline_cta', 'Gọi Hotline 0968.886.363') }}
                        </a>
                        <a href="https://zalo.me/1414521354870825817" target="_blank" rel="nofollow noopener" class="th-btn th-btn--primary th-btn--sm">
                            <i class="fas fa-comment-dots"></i> {{ ui('account.chat_zalo_support', 'Chat Zalo hỗ trợ đơn này') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
@include('auth.user._cancel_order_modal')
@stop
