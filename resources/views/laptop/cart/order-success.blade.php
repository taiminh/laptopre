@extends('templates.laptop.master')

@section('content')
    @php
        $tiktokOrderItems = [];
        $productsArr = [];
    @endphp

    @if (session()->has('success_order_data'))
        @php
            $data = session('success_order_data');
            $order = $data['order'];
            $customer = $data['customer'];
            $list_items = $data['items'];
            $total_price = $data['total_price'];

            // Render địa chỉ từ mảng JSON (Bảng store_orders lưu JSON)
            $addressString = '';
            if ($order->delivery_type == 'giao-hang' && is_array($order->shipping_address)) {
                $addr = $order->shipping_address;
                $addressString = $addr['address'] ?? '';
                
                // Nối tên phường xã
                if (!empty($addr['ward_id'])) {
                    $ward = App\Model\Ward::find($addr['ward_id']);
                    if($ward) $addressString .= ', ' . $ward->name;
                }
                
                // Nối tên quận huyện
                if (!empty($addr['district_id'])) {
                    $district = App\Model\District::find($addr['district_id']);
                    if($district) $addressString .= ', ' . $district->name;
                }
                
                // Nối tên thành phố
                if (!empty($addr['city_id'])) {
                    $city = App\Model\City::find($addr['city_id']);
                    if($city) $addressString .= ', ' . $city->name;
                }
            } else {
                $addressString = ui('cart.pickup_at', 'Nhận tại:') . ' ' . $order->pickup_store_name;
            }
        @endphp

        <div class="th-success-page">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        
                        <div class="success-header-card">
                            <div class="success-icon-wrap">
                                <i class="fas fa-check"></i>
                            </div>
                            <h1 class="success-title">{{ ui('cart.order_success', 'Đặt hàng thành công!') }}</h1>
                            <p class="success-desc">{{ ui('cart.thank_you', 'Cảm ơn') }} <b>{{ $customer->name }}</b> {{ ui('cart.order_success_desc', 'đã tin tưởng và mua sắm tại Thanh Hương Technology. Trong vòng 15 phút, nhân viên của chúng tôi sẽ gọi điện hoặc gửi tin nhắn xác nhận đơn hàng cho quý khách.') }}</p>
                        </div>

                        <div class="th-card">
                            <h3 class="th-card-title"><i class="fas fa-clipboard-list" style="color:#1b7ad8; margin-right:5px;"></i> {{ ui('cart.order_summary', 'Thông tin đơn hàng') }} #{{ $order->id }}</h3>
                            <div class="info-grid">
                                <div class="info-item">
                                    <span class="info-label"><i class="fas fa-user"></i> {{ ui('cart.full_name', 'Người đặt hàng') }}</span>
                                    <span class="info-value">{{ $customer->name }}</span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label"><i class="fas fa-phone-alt"></i> {{ ui('cart.phone_number', 'Số điện thoại') }}</span>
                                    <span class="info-value">{{ $customer->phone_number }}</span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label"><i class="fas fa-envelope"></i> {{ ui('cart.email', 'Email') }}</span>
                                    <span class="info-value">{{ $customer->email ?? ui('cart.not_provided', 'Không cung cấp') }}</span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label"><i class="fas fa-map-marker-alt"></i> {{ ui('cart.delivery_address', 'Địa chỉ nhận hàng') }}</span>
                                    <span class="info-value">{{ trim($addressString, ', ') }}</span>
                                </div>
                                <div class="info-item" style="grid-column: 1 / -1;">
                                    <span class="info-label"><i class="fas fa-money-bill-wave"></i> {{ ui('cart.total_payable', 'Tổng tiền cần thanh toán') }}</span>
                                    <span class="info-value" style="color: #d0021b; font-size: 18px;">{{ $total_price }}₫</span>
                                </div>
                            </div>
                        </div>

                        <div class="th-card">
                            <h3 class="th-card-title"><i class="fas fa-box-open" style="color:#1b7ad8; margin-right:5px;"></i> {{ ui('cart.ordered_items', 'Sản phẩm đã đặt') }}</h3>
                            <div class="product-list">
                                @php $arr_ids = "["; @endphp
                                
                                @foreach($list_items as $key => $item)
                                    @php 
                                        if($key <= 9) { $arr_ids .= "'" . $item->product_id . "',"; }
                                        // Tận dụng kết quả query Config cho cả ảnh, Google Reviews và TikTok Events API
                                        $config = App\Model\Config::find($item->config_id);
                                        $productModel = ($config && $config->color) ? $config->color->product : null;
                                        $img = $productModel ? $productModel->picture : 'default.png';

                                        if ($config) {
                                            $masanpham = trim(explode(';', $config->masanpham ?? 'none')[0]);
                                            if ($masanpham !== '' && strtolower($masanpham) !== 'none') {
                                                $productsArr[] = ["gtin" => $masanpham];
                                            }
                                        }

                                        $rawItemPrice = $item->price ?? $item->unit_price ?? ($config ? ($config->price_promotion ?: $config->price) : 0);
                                        $itemUnitPrice = is_numeric($rawItemPrice)
                                            ? (int) round($rawItemPrice)
                                            : (int) preg_replace('/[^0-9]/', '', (string) $rawItemPrice);

                                        $tiktokOrderItems[] = [
                                            'content_id'       => \App\Services\TiktokEventsService::resolveContentId($config, $item->product_id),
                                            'content_type'     => 'product',
                                            'content_name'     => trim($item->product_name ?? ($config ? $config->name : 'Sản phẩm')),
                                            'content_category' => $item->is_combo ? 'phu-kien' : ($productModel ? $productModel->type : 'laptop'),
                                            'brand'            => \App\Services\TiktokEventsService::resolveBrand($productModel),
                                            'price'            => $itemUnitPrice,
                                            'quantity'         => (int) ($item->qty ?? 1),
                                        ];
                                    @endphp
                                    
                                    <div class="product-item">
                                        <img loading="lazy" src="/upload/{{ $img }}" alt="{{ $item->product_name }}" class="product-img">
                                        <div class="product-info">
                                            <a href="#" class="product-name">
                                                {{ $item->product_name }} 
                                                @if($item->is_combo) <span class="badge badge-info" style="font-size: 10px; background: #e3f2fd; color: #1b7ad8; padding: 2px 5px; border-radius: 3px;">{{ ui('cart.combo_tag', 'Mua kèm') }}</span> @endif
                                            </a>
                                            <div class="product-meta">
                                                <span>{{ ui('cart.quantity', 'Số lượng') }}: <b>{{ $item->qty }}</b></span>
                                            </div>
                                        </div>
                                        <div class="product-price">
                                            {{ number_format($itemUnitPrice, 0, ',', '.') }}₫
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="action-buttons">
                            <a href="{{ locale_url('/') }}" class="btn-home">{{ ui('cart.continue_shopping', 'Tiếp tục mua sắm') }}</a>
                            <a href="tel:0931978999" class="btn-hotline"><i class="fas fa-headset"></i> {{ ui('cart.hotline_support', 'Hotline Hỗ trợ') }}: 0931.978.999</a>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="container text-center" style="padding: 100px 0; background:#fff">
            <i class="fas fa-shopping-bag" style="font-size: 60px; color: #ccc; margin-bottom: 20px;"></i>
            <h1 class="h3">{{ ui('cart.order_not_found', 'Không tìm thấy dữ liệu đơn hàng') }}</h1>
            <p class="text-muted">{{ ui('cart.order_not_found_desc', 'Đơn hàng của bạn đã được xử lý hoặc phiên giao dịch đã hết hạn.') }}</p>
            <a href="{{ locale_url('/') }}" class="btn btn-primary mt-3 px-4 py-2" style="border-radius: 8px;">{{ ui('cart.return_home', 'Về trang chủ') }}</a>
        </div>
    @endif
@stop

@section('dynamic')
    @if (session()->has('success_order_data'))
    <script>
        dataLayer.push({
            'event': 'Event_Checkout',
            'remarketing_data': {      
               'ecomm_prodid': [{!! rtrim($arr_ids ?? '', ", ") !!}],
               'ecomm_totalvalue': {{ $order->final_amount ?? 0 }}
            }
        });
    </script>

    @php
        // Tính toán ngày giao hàng dự kiến (3 ngày kể từ lúc đặt)
        $estimatedDelivery = \Carbon\Carbon::now()->addDays(3)->format('Y-m-d');

        // Tính tổng giá trị đơn hàng chuẩn số nguyên VND cho TikTok
        $orderNumericValue = !empty($order->final_amount)
            ? (int) round($order->final_amount)
            : (int) preg_replace('/[^0-9]/', '', (string) ($total_price ?? 0));

        $placeOrderEventId = 'order_place_' . $order->id;
        $completePaymentEventId = 'order_pay_' . $order->id;
        $shouldFireTiktokOrder = false;

        // Khóa chống bắn trùng nếu khách tải lại trang Đặt hàng thành công
        $orderTrackSessionKey = 'tt_tracked_order_' . $order->id;
        if (config('services.tiktok.pixel_id') && !session()->has($orderTrackSessionKey)) {
            $shouldFireTiktokOrder = true;
            session()->put($orderTrackSessionKey, true);
            session()->forget('tt_ic_hash');

            \App\Services\TiktokEventsService::trackBatch([
                [
                    'event'       => 'PlaceAnOrder',
                    'event_id'    => $placeOrderEventId,
                    'contents'    => $tiktokOrderItems,
                    'value'       => $orderNumericValue,
                    'description' => 'Order #' . $order->id,
                ],
                [
                    'event'       => 'CompletePayment',
                    'event_id'    => $completePaymentEventId,
                    'contents'    => $tiktokOrderItems,
                    'value'       => $orderNumericValue,
                    'description' => 'Order #' . $order->id,
                ],
            ], [
                'phone'       => $customer->phone_number ?? '',
                'email'       => $customer->email ?? '',
                'external_id' => $customer->id ?? ($customer->phone_number ?? ''),
            ]);
        }

        // Băm SHA-256 sẵn trên PHP để truyền sang ttq.identify an toàn
        $hashedCustomerPhone = '';
        if (!empty($customer->phone_number)) {
            $normPhone = \App\Services\TiktokEventsService::normalizePhoneE164($customer->phone_number);
            $hashedCustomerPhone = $normPhone ? \App\Services\TiktokEventsService::hashSha256($normPhone) : '';
        }
        $hashedCustomerEmail = '';
        if (!empty($customer->email) && filter_var(trim($customer->email), FILTER_VALIDATE_EMAIL)) {
            $hashedCustomerEmail = \App\Services\TiktokEventsService::hashSha256($customer->email);
        }
        $hashedExternalId = \App\Services\TiktokEventsService::hashSha256((string) ($customer->id ?? ($customer->phone_number ?? '')));
    @endphp

    @if($shouldFireTiktokOrder)
    <script>
        (function() {
            var pixelId = '{{ config("services.tiktok.pixel_id") }}';
            var attempts = 0, bootstrapped = false;
            var timer = setInterval(function() {
                attempts++;
                if (attempts === 8 && typeof window.ttq === 'undefined' && !bootstrapped) {
                    bootstrapped = true;
                    !function (w, d, t) {
                        w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie","holdConsent","revokeConsent","grantConsent"],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e},ttq.load=function(e,n){var r="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=r,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};var s=d.createElement("script");s.type="text/javascript",s.async=!0,s.src=r+"?sdkid="+e+"&lib="+t;var f=d.getElementsByTagName("script")[0];f.parentNode.insertBefore(s,f)};
                        ttq.load(pixelId);
                        ttq.page();
                    }(window, document, 'ttq');
                }
                if (typeof window.ttq !== 'undefined' && typeof window.ttq.track === 'function') {
                    clearInterval(timer);
                    try {
                        var tracker = (window.ttq._i && window.ttq._i[pixelId] && typeof window.ttq.instance === 'function')
                            ? window.ttq.instance(pixelId)
                            : window.ttq;

                        tracker.identify({
                            @if($hashedCustomerPhone) phone_number: '{{ $hashedCustomerPhone }}', @endif
                            @if($hashedCustomerEmail) email: '{{ $hashedCustomerEmail }}', @endif
                            @if($hashedExternalId) external_id: '{{ $hashedExternalId }}' @endif
                        });

                        var tiktokOrderPayload = {
                            contents: @json($tiktokOrderItems),
                            content_type: 'product',
                            value: {{ $orderNumericValue }},
                            currency: 'VND',
                            description: 'Order #{{ $order->id }}'
                        };

                        tracker.track('PlaceAnOrder', tiktokOrderPayload, { event_id: '{{ $placeOrderEventId }}' });
                        tracker.track('CompletePayment', tiktokOrderPayload, { event_id: '{{ $completePaymentEventId }}' });
                    } catch (e) {}
                } else if (attempts >= 25) {
                    clearInterval(timer);
                }
            }, 200);
        })();
    </script>
    @endif

    {{-- Kích hoạt Google Customer Reviews Opt-in (Chỉ chạy khi có email hợp lệ) --}}
    @if(!empty($customer->email) && filter_var(trim($customer->email), FILTER_VALIDATE_EMAIL))
    <script src="https://apis.google.com/js/platform.js?onload=renderOptIn" async defer></script>
    <script>
      window.renderOptIn = function() {
        window.gapi.load('surveyoptin', function() {
          window.gapi.surveyoptin.render(
            {
              "merchant_id": 376980648,
              "order_id": "{{ $order->id }}",
              "email": "{{ trim($customer->email) }}", 
              "delivery_country": "VN",
              "estimated_delivery_date": "{{ $estimatedDelivery }}",
              "products": {!! json_encode($productsArr) !!}
            });
        });
      }
    </script>
    @endif

    @endif
@endsection

@section('meta_robots')
    <meta name="robots" content="noindex, nofollow">
@stop

@section('header')
    <title>{{ ui('cart.order_success_title', 'Đặt hàng thành công') }} - Thanh Hương Technology</title>
    <meta name="description" content="{{ ui('cart.order_success_meta_desc', 'Thông tin xác nhận đơn hàng đã đặt tại Thanh Hương Technology - LaptopRe.Vn.') }}">
    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
    
    @if(session()->has('success_order_data') && !empty(session('success_order_data')['order']))
    <script>
        gtag('event', 'conversion', {
            'send_to': 'AW-1005301592/3wOPCN2W6YAaENjert8D',
            'transaction_id': '{{ session("success_order_data")["order"]->id }}'
        });
    </script>
    @endif

    @if(config('services.tiktok.pixel_id'))
    <script>
        if (!window.TiktokAnalyticsObject) {
            !function (w, d, t) {
                w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie","holdConsent","revokeConsent","grantConsent"],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e},ttq.load=function(e,n){var r="https://analytics.tiktok.com/i18n/pixel/events.js",o=n&&n.partner;ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=r,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};n=document.createElement("script");n.type="text/javascript",n.async=!0,n.src=r+"?sdkid="+e+"&lib="+t;e=document.getElementsByTagName("script")[0];e.parentNode.insertBefore(n,e)};
                ttq.load('{{ config("services.tiktok.pixel_id") }}');
                ttq.page();
            }(window, document, 'ttq');
        }
    </script>
    @endif

    <style>
        /* =======================================================
           GIAO DIỆN TRANG ĐẶT HÀNG THÀNH CÔNG (MODERN UI 2026)
        ======================================================= */
        body { background-color: #f4f6f8; }
        .th-success-page { padding: 40px 0 80px; }
        
        .success-header-card {
            background: #fff;
            border-radius: 12px;
            padding: 40px 20px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.03);
            margin-bottom: 20px;
        }
        .success-icon-wrap {
            width: 80px; height: 80px;
            background: #d1fae5; color: #059669;
            border-radius: 50%; display: flex; justify-content: center; align-items: center;
            font-size: 40px; margin: 0 auto 20px;
            box-shadow: 0 0 0 10px rgba(209, 250, 229, 0.4);
        }
        .success-title { font-size: 24px; font-weight: 800; color: #111; margin-bottom: 10px; }
        .success-desc { font-size: 15px; color: #555; line-height: 1.5; max-width: 600px; margin: 0 auto; }
        .success-desc b { color: #1b7ad8; }

        .th-card {
            background: #fff; border-radius: 12px; padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.03); margin-bottom: 20px;
        }
        .th-card-title { font-size: 16px; font-weight: 700; color: #222; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px dashed #eaecf0; }
        
        /* Lưới thông tin 2 cột */
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .info-item { display: flex; flex-direction: column; gap: 4px; }
        .info-label { font-size: 13px; color: #888; display: flex; align-items: center; gap: 6px;}
        .info-value { font-size: 15px; font-weight: 600; color: #222; line-height: 1.4; }
        
        /* Bảng sản phẩm */
        .product-list { display: flex; flex-direction: column; gap: 15px; }
        .product-item { display: flex; align-items: center; gap: 15px; padding-bottom: 15px; border-bottom: 1px solid #f0f0f0; }
        .product-item:last-child { border-bottom: none; padding-bottom: 0; }
        .product-img { width: 70px; height: 70px; border-radius: 8px; border: 1px solid #eaecf0; padding: 5px; object-fit: contain; }
        .product-info { flex: 1; }
        .product-name { font-size: 14px; font-weight: 600; color: #333; margin-bottom: 5px; display: block; text-decoration: none; }
        .product-meta { font-size: 13px; color: #666; display: flex; gap: 10px; }
        .product-price { font-size: 15px; font-weight: 700; color: #d0021b; }

        /* Khối Ngân hàng */
        .bank-info-box { background: #f8fcff; border: 1px solid #cce5ff; border-radius: 8px; padding: 20px; margin-top: 10px; }
        .bank-notice { font-size: 14px; color: #1b7ad8; font-weight: 600; margin-bottom: 15px; text-align: center; }
        .bank-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; }
        .bank-item { background: #fff; border: 1px solid #eaecf0; padding: 15px; border-radius: 8px; text-align: center; }
        .bank-item img { height: 30px; margin-bottom: 10px; object-fit: contain;}
        .bank-item p { margin: 2px 0; font-size: 13px; color: #555; }
        .bank-item strong { color: #222; font-size: 14px; }
        .transfer-syntax { background: #fff3cd; color: #856404; padding: 10px; border-radius: 6px; text-align: center; font-weight: bold; margin-top: 15px; font-size: 14px; border: 1px dashed #ffeeba;}

        .action-buttons { display: flex; justify-content: center; gap: 15px; margin-top: 30px; }
        .btn-home { background: #fff; border: 1px solid #48a3f6; color: #1b7ad8; padding: 12px 30px; border-radius: 8px; font-weight: 600; text-decoration: none; transition: 0.2s; }
        .btn-home:hover { background: #f4fafe; }
        .btn-hotline { background: #48a3f6; color: #fff; padding: 12px 30px; border-radius: 8px; font-weight: 600; text-decoration: none; transition: 0.2s; display: flex; align-items: center; gap: 8px;}
        .btn-hotline:hover { background: #004a87; color: #fff; }

        @media (max-width: 768px) {
            .info-grid { grid-template-columns: 1fr; }
            .bank-grid { grid-template-columns: 1fr; }
            .action-buttons { flex-direction: column; }
            .btn-home, .btn-hotline { width: 100%; justify-content: center; }
        }
        @media (max-width: 576px) {
            .th-success-page {
                padding: 20px 0 48px;
            }
        }
    </style>
@stop