@extends('templates.laptop.master')

@section('meta_robots')
    <meta name="robots" content="noindex, nofollow">
@stop

@section('header')
    <title>{{ ui('cart.checkout_title', 'Thanh toán - Thanh Hương Technology') }}</title>
    <meta name="description" content="{{ ui('cart.checkout_meta_desc', 'Giỏ hàng và thanh toán đơn hàng trực tuyến tại Thanh Hương Technology - LaptopRe.Vn.') }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/checkout.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.2/css/all.min.css">

    @if(config('services.tiktok.pixel_id'))
    <script>
        (function() {
            var m = window.location.search.match(/[?&]ttclid=([^&]+)/);
            if (m && m[1]) {
                document.cookie = "ttclid=" + encodeURIComponent(m[1]) + "; path=/; max-age=2592000; SameSite=Lax";
            }
        })();
        if (!window.TiktokAnalyticsObject) {
            !function (w, d, t) {
                w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie","holdConsent","revokeConsent","grantConsent"],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e},ttq.load=function(e,n){var r="https://analytics.tiktok.com/i18n/pixel/events.js",o=n&&n.partner;ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=r,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};n=document.createElement("script");n.type="text/javascript",n.async=!0,n.src=r+"?sdkid="+e+"&lib="+t;e=document.getElementsByTagName("script")[0];e.parentNode.insertBefore(n,e)};
                ttq.load('{{ config("services.tiktok.pixel_id") }}');
                ttq.page();
            }(window, document, 'ttq');
        }
    </script>
    @endif
@stop

@section('content')
@php
    $arr = "[";
    $tiktokCartItems = [];
    $shouldFireInitiateCheckout = false;
    $icEventId = '';
@endphp

@if (Cart::count() > 0)
<div class="th-checkout-page">
    <div class="container">
        
        <form class="th-checkout-form" action="{{ route('order.create') }}" method="post" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="b2s_discount" id="b2s_discount_input" value="0">
            <input type="hidden" name="b2s_sbd" id="b2s_sbd_input" value="{{ @$b2sSbd }}">
            <input type="hidden" name="b2s_diem" id="b2s_diem_input" value="{{ @$b2sDiem }}">
            
            @foreach (Cart::content() as $keyitem => $item)
                @if($keyitem <= 9)
                    @php $arr .= "'$item->id',"; @endphp
                @endif
                <input type="hidden" value="{{ $item->options['config'] ?? '' }}" name="list_config[]">
                <input type="hidden" value="{{ $item->qty }}" name="list_qty[]">
                <input type="hidden" value="{{ $item->options['promotion_id'] ?? 0 }}" name="list_promotion[]">
                <input type="hidden" value="{{ $item->options['no_gift_value'] ?? '' }}" name="list_no_gift[]">
                <input type="hidden" value="{{ (isset($item->options['is_combo']) && $item->options['is_combo']) ? 1 : 0 }}" name="list_is_combo[]">
            @endforeach

            <div class="th-checkout-grid">
                <div class="th-col-left">
                    
                    <div class="th-card">
                        <div class="th-card-header">
                            <h2>{{ ui('cart.your_cart', 'Giỏ hàng của bạn') }}</h2>
                            <a href="{{ locale_url('/') }}" class="th-buy-more">{{ ui('cart.continue_shopping', 'Mua thêm sản phẩm khác') }}</a>
                        </div>
                        
                        <div class="th-cart-list">
                            @php
                                $totalDiscountAmount = 0;
                                $totalBefore = 0;
                                $hasLaptopOrPc = false;
                                $b2sSbd = '';
                                $b2sDiem = '';

                                $groupedCart = [];
                                $currentMainKey = null;

                                foreach (Cart::content() as $rowId => $item) {
                                    // Lấy thông tin HSSV từ cart item đầu tiên
                                    if (empty($b2sSbd) && !empty($item->options['b2s_sbd'])) {
                                        $b2sSbd = $item->options['b2s_sbd'];
                                        $b2sDiem = $item->options['b2s_diem'] ?? '';
                                    }

                                    if (!isset($item->options['is_combo']) || $item->options['is_combo'] == false) {
                                        $currentMainKey = $rowId;
                                        $groupedCart[$currentMainKey] = [
                                            'main' => $item,
                                            'combos' => []
                                        ];
                                    } else {
                                        if ($currentMainKey) {
                                            $groupedCart[$currentMainKey]['combos'][] = $item;
                                        } else {
                                            $groupedCart['orphan_' . $rowId] = ['main' => null, 'combos' => [$item]];
                                        }
                                    }
                                }
                            @endphp

                            @foreach ($groupedCart as $group)
                                <div class="th-cart-group" style="background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; margin-bottom: 15px; padding: 15px;">
                                    
                                    @if ($group['main'])
                                        @php
                                            $item = $group['main'];
                                            
                                            $config = App\Model\Config::find($item->options['config']);
                                            $product = $config ? $config->color->product : null;
                                            $type = $product ? $product->type : 'laptop';
                                            if (in_array($type, ['laptop', 'may-ban'], true)) {
                                                $hasLaptopOrPc = true;
                                            }
                                            
                                            $colorCollection = $item->options['color'] ?? null;
                                            $colorModel = ($colorCollection instanceof \Illuminate\Support\Collection) ? $colorCollection->first() : $colorCollection;
                                            $colorCode = $colorModel ? $colorModel->code : '#ccc';
                                            $colorName = ($colorModel && trim((string) $colorModel->name) !== '')
                                                ? $colorModel->tr('name')
                                                : \App\Support\ColorTranslator::translate('Mặc định', current_locale());
                                            
                                            $priceOrigin = $item->options['price_origin'] ?? 0;
                                            $discountAmt = $item->options['discount_amount'] ?? 0;
                                            $finalPrice = $item->options['price_base'] ?? 0;
                                            
                                            $totalDiscountAmount += ($item->options->discount_amount ?? 0) * $item->qty;
                                            $totalBefore += ($item->options['price_base'] ?? 0) * $item->qty;

                                            if (\App\Services\TiktokEventsService::isCatalogLaptop($product)) {
                                                $tiktokCartItems[] = [
                                                    'content_id'       => \App\Services\TiktokEventsService::resolveContentId($config, $product),
                                                    'content_type'     => 'product',
                                                    'content_name'     => trim($item->name . ($config ? ' (' . $config->name . ')' : '')),
                                                    'content_category' => $type,
                                                    'brand'            => \App\Services\TiktokEventsService::resolveBrand($product),
                                                    'price'            => (int) round($finalPrice),
                                                    'quantity'         => (int) $item->qty,
                                                ];
                                            }
                                        @endphp
                                        
                                        @php
                                            $promoCount = ($product && $product->promotion) ? $product->promotion->count() : 0;
                                            $giftCount = ($product && $product->gift) ? $product->gift->count() : 0;
                                            $submittedPromoId = $item->options['promotion_id'] ?? '';
                                        @endphp
                                        <div class="th-cart-item" style="border: none; padding: 0; margin: 0;" 
                                            data-promo-count="{{ $promoCount }}" 
                                            data-gift-count="{{ $giftCount }}" 
                                            data-promo-id="{{ $submittedPromoId }}">
                                            <div class="item-img">
                                                <img loading="lazy" src="/upload/{{ $item->options['image'] ?? 'default.png' }}" alt="{{ $item->name }}">
                                            </div>
                                            
                                            <div class="item-info" style="flex: 1; padding: 0 15px;">
                                                <a href="{{ url($type . '/' . ($item->options['slug'] ?? '')) }}" class="item-name" style="font-size: 15px; font-weight: 600; color: #333; display: block; margin-bottom: 5px;">
                                                    {{ $item->name }} ({{ $config ? $config->name : '' }})
                                                </a>
                                                
                                                <div class="item-meta" style="margin-bottom: 8px;">
                                                    <span class="color-dot" style="background: {{ $colorCode }}; display: inline-block; width: 12px; height: 12px; border-radius: 50%; margin-right: 5px; border: 1px solid #ddd;"></span>
                                                    <span class="color-name" style="font-size: 13px; color: #666;">{{ $colorName }}</span>
                                                </div>
                                                
                                                <div class="item-price-wrap" style="display: flex; align-items: baseline; gap: 10px;">
                                                    <span class="" id="price-current-{{ $item->rowId }}" style="font-size: 16px; font-weight: bold; color: #d70018;">{{ number_format($finalPrice, 0, ',', '.') }}₫</span>
                                                    @if($priceOrigin > $finalPrice)
                                                        <span class="price-old" style="font-size: 13px; color: #999; text-decoration: line-through;">{{ number_format($priceOrigin, 0, ',', '.') }}₫</span>
                                                    @endif
                                                </div>
                                            </div>
                                            
                                            <div class="item-actions" style="display: flex; flex-direction: column; align-items: flex-end; justify-content: space-between;">
                                                <div class="qty-control-wrapper" data-rowid="{{ $item->rowId }}" data-type="{{ $type }}" style="text-align: center; margin-bottom: 10px;">
                                                    <div class="qty-control">
                                                        <button type="button" class="btn-qty minus" onclick="changeQty('{{ $item->rowId }}', -1, '{{ $type }}')">-</button>
                                                        <!-- Đổi type="number" thành type="text" để chứa chữ "năm" -->
                                                        <input type="text" class="input-qty" id="qty-{{ $item->rowId }}" value="{{ $item->qty }}" readonly style="width: 55px; text-align: center; font-weight: 600;">
                                                        <button type="button" class="btn-qty plus" onclick="changeQty('{{ $item->rowId }}', 1, '{{ $type }}')">+</button>
                                                    </div>
                                                    <div class="qty-label" id="qty-label-{{ $item->rowId }}" style="font-size: 11px; color: #666; margin-top: 4px;">{{ ui('cart.quantity', 'Số lượng') }}</div>
                                                </div>
                                                <a href="javascript:void(0)" class="btn-trash" onclick="confirmRemove('{{ $item->rowId }}')" style="color: #dc3545; font-size: 13px; text-decoration: none;">
                                                    <i class="fas fa-trash-alt mr-1"></i> {{ ui('common.delete', 'Xóa') }}
                                                </a>
                                            </div>
                                        </div>
                                    @endif

                                    @if (count($group['combos']) > 0)
                                        <div class="combo-list-wrapper">
                                            <h6 style="font-size: 13px; font-weight: 600; color: #1b7ad8; margin-bottom: 10px;">
                                                <i class="fas fa-boxes mr-1"></i> {{ ui('cart.combo_items', 'Sản phẩm mua kèm:') }}
                                            </h6>
                                            
                                            <div style="display: flex; flex-direction: column; gap: 8px;">
                                                @foreach($group['combos'] as $comboItem)
                                                    @php
                                                        $comboBasePrice = max(0, (float) ($comboItem->options['price_base'] ?? $comboItem->price ?? 0));
                                                        $comboDiscountAmt = max(0, (float) ($comboItem->options['discount_amount'] ?? 0));
                                                        $totalBefore += $comboBasePrice * $comboItem->qty;
                                                        $totalDiscountAmount += min($comboDiscountAmt, $comboBasePrice) * $comboItem->qty;
                                                        $mainQty = $group['main'] ? $group['main']->qty : $comboItem->qty; 
                                                        $isMaxReached = ($comboItem->qty >= $mainQty);

                                                        // Gom dữ liệu phụ kiện mua kèm cho TikTok Pixel & Events API
                                                        $comboConfig = !empty($comboItem->options['config']) ? App\Model\Config::find($comboItem->options['config']) : null;
                                                        $comboProduct = ($comboConfig && $comboConfig->color) ? $comboConfig->color->product : null;
                                                        $comboType = $comboItem->options['product_type'] ?? ($comboProduct ? $comboProduct->type : 'phu-kien');
                                                        if (in_array($comboType, ['laptop', 'may-ban'], true)) {
                                                            $hasLaptopOrPc = true;
                                                        }
                                                        $comboSlug = $comboItem->options['slug'] ?? ($comboConfig && $comboConfig->slug ? $comboConfig->slug : ($comboProduct ? $comboProduct->slug : ''));
                                                        $comboUrl = function_exists('locale_url')
                                                            ? locale_url('/' . ltrim($comboType . '/' . $comboSlug, '/'))
                                                            : url($comboType . '/' . $comboSlug);
                                                        $comboOriginDisplay = max((float) ($comboItem->options['price_origin'] ?? 0), $comboBasePrice);
                                                        $tiktokCartItems[] = [
                                                            'content_id'       => \App\Services\TiktokEventsService::resolveContentId($comboConfig, $comboItem->id),
                                                            'content_type'     => 'product',
                                                            'content_name'     => trim(str_replace(' (Mua kèm)', '', $comboItem->name)),
                                                            'content_category' => $comboType,
                                                            'brand'            => \App\Services\TiktokEventsService::resolveBrand($comboProduct),
                                                            'price'            => (int) round($comboItem->price ?? 0),
                                                            'quantity'         => (int) $comboItem->qty,
                                                        ];
                                                    @endphp
                                                    
                                                    <div class="th-upsell-item" style="display: flex; align-items: center; padding: 10px 12px; background: #f8fafc; border: 1px solid #e5ebf1; border-radius: 8px;">
                                                        <img loading="lazy" src="/upload/{{ $comboItem->options['image'] ?? 'default.png' }}" alt="{{ $comboItem->name }}" style="width: 48px; height: 48px; object-fit: contain; padding: 4px; margin-right: 12px; background: #fff; border-radius: 6px; border: 1px solid #e5ebf1; flex-shrink: 0;">
                                                        
                                                        <div class="upsell-info" style="flex: 1;">
                                                            <a href="{{ $comboUrl }}" class="upsell-name" style="font-size: 13px; font-weight: 500; display: block; color: #333; text-decoration: none; margin-bottom: 3px;">
                                                                {{ str_replace(' (Mua kèm)', '', $comboItem->name) }}
                                                            </a>
                                                            
                                                            <div class="upsell-price" style="display: flex; align-items: baseline; flex-wrap: wrap; gap: 6px 8px;">
                                                                <span class="new" style="color: #d70018; font-weight: bold; font-size: 13px;">{{ number_format($comboItem->price, 0, ',', '.') }}₫</span>
                                                                @if($comboOriginDisplay > $comboItem->price)
                                                                    <span class="old" style="color: #999; text-decoration: line-through; font-size: 11px;">{{ number_format($comboOriginDisplay, 0, ',', '.') }}₫</span>
                                                                @endif
                                                                @if($comboDiscountAmt > 0)
                                                                    <span style="background: #fee2e2; color: #dc2626; font-size: 10.5px; font-weight: 700; padding: 1px 6px; border-radius: 4px;">-{{ number_format($comboDiscountAmt, 0, ',', '.') }}₫</span>
                                                                @endif
                                                            </div>
                                                        </div>
                                                        
                                                        <div class="upsell-actions" style="display: flex; align-items: center; gap: 15px;">
                                                            <div class="qty-control" style="transform: scale(0.8); transform-origin: center;">
                                                                <button type="button" class="btn-qty minus" onclick="changeQty('{{ $comboItem->rowId }}', -1)">-</button>
                                                                <input type="number" class="input-qty" id="qty-{{ $comboItem->rowId }}" value="{{ $comboItem->qty }}" readonly>
                                                                <button type="button" class="btn-qty plus" 
                                                                    onclick="changeQty('{{ $comboItem->rowId }}', 1)" 
                                                                    {{ $isMaxReached ? 'disabled' : '' }} 
                                                                    title="{{ $isMaxReached ? 'Số lượng phụ kiện ưu đãi không được vượt quá số máy chính' : '' }}">
                                                                    +
                                                                </button>
                                                            </div>
                                                            <a href="javascript:void(0)" onclick="confirmRemove('{{ $comboItem->rowId }}')" style="color: #dc3545; font-size: 13px;"><i class="fas fa-trash-alt"></i></a>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="th-card">
                        <h3 class="th-card-title">{{ ui('cart.customer_info', 'Thông tin người đặt hàng') }}</h3>
                        
                        @php
                            $profileCust = isset($currentCustomer) ? $currentCustomer : \App\Model\StoreCustomer::currentFromSession();
                            $sessionName = session()->get('current_customer_name', '');
                            $rawSessionPhone = (string) session()->get('current_customer_phone', '');
                            $hasProfileRealPhone = $profileCust ? $profileCust->hasRealPhone() : ($rawSessionPhone !== '' && strpos($rawSessionPhone, 'ZALO_') !== 0);
                            $isLoggedIn = $hasProfileRealPhone;
                            $prefillName = $profileCust && !empty($profileCust->name) ? $profileCust->name : $sessionName;
                            $prefillPhone = $hasProfileRealPhone
                                ? ($profileCust ? $profileCust->phone_number : $rawSessionPhone)
                                : '';
                            $prefillEmail = $profileCust ? (string) ($profileCust->email ?? '') : '';
                            $prefillAddressParts = [];
                            if ($profileCust && !empty($profileCust->address)) {
                                $prefillAddressParts[] = trim((string) $profileCust->address);
                            }
                            if ($profileCust && !empty($profileCust->ward)) {
                                $w = trim((string) $profileCust->ward);
                                $baseAddr = $prefillAddressParts[0] ?? '';
                                if ($baseAddr === '' || stripos($baseAddr, $w) === false) {
                                    $prefillAddressParts[] = $w;
                                }
                            }
                            $prefillStreetAddress = implode(', ', $prefillAddressParts);
                            $cartSelectedCityId = isset($selectedCityId) ? (int) $selectedCityId : (int) old('city_id', 0);
                            $cartSelectedDistrictId = isset($selectedDistrictId) ? (int) $selectedDistrictId : (int) old('district_id', 0);
                            $cartPrefillDistricts = isset($prefillDistricts) ? $prefillDistricts : collect();
                        @endphp

                        <div class="th-form-grid">
                            <div class="form-group full-width">
                                <input type="text" name="name" class="th-input" placeholder="{{ ui('cart.full_name_required', 'Họ và tên (*)') }}" value="{{ old('name', $prefillName) }}" required>
                                @error('name')<div class="th-error-msg"><i class="fas fa-exclamation-circle"></i>{{ $message }}</div>@enderror
                            </div>
                            
                            <div class="form-group" style="position: relative;">
                                <input type="text" name="phone_number" id="checkout-phone" class="th-input" placeholder="{{ ui('cart.phone_required', 'Số điện thoại (*)') }}" 
                                       value="{{ old('phone_number', $prefillPhone) }}" 
                                       {{ $isLoggedIn ? 'readonly' : '' }} 
                                       style="{{ $isLoggedIn ? 'background-color: #f0fdf4; color: #059669; font-weight: bold; border-color: #a7f3d0; padding-right: 80px;' : '' }}" required>
                                
                                <!-- Nút thay đổi SĐT -->
                                <button type="button" id="btn-change-checkout-phone" class="{{ $isLoggedIn ? '' : 'd-none' }}" 
                                        style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); background: #e2e8f0; border: none; color: #1b7ad8; font-weight: 600; font-size: 11px; padding: 5px 10px; border-radius: 4px; cursor: pointer; transition: 0.2s;">
                                    {{ ui('cart.change_phone', 'Thay đổi') }}
                                </button>
                                
                                @error('phone_number')<div class="th-error-msg"><i class="fas fa-exclamation-circle"></i>{{ $message }}</div>@enderror
                            </div>
                            
                            <div class="form-group">
                                <input type="email" name="email" class="th-input" placeholder="{{ ui('cart.email_optional', 'Email (Không bắt buộc)') }}" value="{{ old('email', $prefillEmail) }}">
                            </div>
                        </div>
                    </div>

                    <div class="th-card">
                        <h3 class="th-card-title">{{ ui('cart.delivery_method', 'Hình thức nhận hàng') }}</h3>
                        <div class="th-delivery-methods">
                            <label class="th-radio-label">
                                <input type="radio" name="delivery_type" value="giao-hang" {{ old('delivery_type', 'giao-hang') == 'giao-hang' ? 'checked' : '' }} onclick="toggleDelivery('giao-hang')">
                                <span>{{ ui('cart.home_delivery', 'Giao hàng tận nơi') }}</span>
                            </label>
                            <label class="th-radio-label">
                                <input type="radio" name="delivery_type" value="sieu-thi" {{ old('delivery_type') == 'sieu-thi' ? 'checked' : '' }} onclick="toggleDelivery('sieu-thi')">
                                <span>{{ ui('cart.store_pickup', 'Nhận tại cửa hàng') }}</span>
                            </label>
                        </div>
                        
                        <div id="delivery-address-form" class="th-form-grid mt-3" style="display: {{ old('delivery_type', 'giao-hang') == 'giao-hang' ? 'grid' : 'none' }};">
                            <div class="form-group">
                                <select name="city_id" class="th-input" onchange="getDistrict(this)">
                                    <option value="0" {{ $cartSelectedCityId === 0 ? 'selected' : '' }} disabled>{{ ui('cart.select_city', 'Chọn Tỉnh/Thành phố') }}</option>
                                    @foreach ($listCity as $city)
                                        <option value="{{ $city->id }}" {{ $cartSelectedCityId === (int) $city->id ? 'selected' : '' }}>{{ $city->name }}</option>
                                    @endforeach
                                </select>
                                @error('city_id')<div class="th-error-msg"><i class="fas fa-exclamation-circle"></i> {{ $message }}</div>@enderror
                            </div>
                            <div class="form-group">
                                <select name="district_id" id="list_district" class="th-input" onchange="getWard(this)">
                                    <option value="0" {{ ($cartPrefillDistricts->isEmpty() || $cartSelectedDistrictId === 0) ? 'selected' : '' }} disabled>{{ ui('cart.select_district', 'Chọn Quận/Huyện') }}</option>
                                    @foreach ($cartPrefillDistricts as $dist)
                                        <option value="{{ $dist->id }}" {{ $cartSelectedDistrictId === (int) $dist->id ? 'selected' : '' }}>{{ $dist->name }}</option>
                                    @endforeach
                                </select>
                                @error('district_id')<div class="th-error-msg"><i class="fas fa-exclamation-circle"></i> {{ $message }}</div>@enderror
                            </div>
                            <div class="form-group full-width">
                                <input type="text" name="address" class="th-input" placeholder="{{ ui('cart.address_placeholder', 'Số nhà, tên đường') }}" value="{{ old('address', $prefillStreetAddress) }}">
                                @error('address')<div class="th-error-msg"><i class="fas fa-exclamation-circle"></i> {{ $message }}</div>@enderror
                            </div>
                            <div class="form-group full-width">
                                <input type="text" name="note" class="th-input" placeholder="{{ ui('cart.note_placeholder', 'Ghi chú (VD: Gọi trước khi giao, giao giờ hành chính...)') }}" value="{{ old('note') }}">
                            </div>
                        </div>

                        <div id="store-pickup-form" class="mt-3" style="display: {{ old('delivery_type') == 'sieu-thi' ? 'block' : 'none' }};">
                            <p style="font-size: 14px; font-weight: 600; color: #333; margin-bottom: 10px;">{{ ui('cart.select_branch', 'Chọn siêu thị nhận hàng:') }}</p>
                            <div class="th-store-list">
                                @php $listBranchMarket = App\Model\BranchMarket::all(); @endphp
                                @foreach($listBranchMarket as $key => $branchMarket)
                                    <label class="th-store-item">
                                        <input type="radio" name="branch_id" value="{{ $branchMarket->id }}" {{ (old('branch_id') == $branchMarket->id || (empty(old('branch_id')) && $key == 0)) ? 'checked' : '' }}>
                                        <div class="store-info">
                                            <strong>{{ $branchMarket->tr('name') }}</strong>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                            @error('branch_id')<div class="th-error-msg mt-2"><i class="fas fa-exclamation-circle"></i> {{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="th-card">
                        <h3 class="th-card-title mb-3">{{ ui('cart.payment_method', 'Phương thức thanh toán') }}</h3>
                        
                        <label class="th-radio-label" style="margin-bottom: 12px; display: block; cursor: pointer;">
                            <input type="radio" name="payment" value="Thanh toán khi giao hàng(COD)" checked onclick="toggleBankDetails()">
                            <span>{{ ui('cart.cod_option', 'Thanh toán khi nhận hàng (COD) - Cọc trước 200k') }}</span>
                        </label>

                        <label class="th-radio-label" style="display: block; cursor: pointer;">
                            <input type="radio" name="payment" value="Chuyển khoản ngân hàng" onclick="toggleBankDetails()">
                            <span>{{ ui('cart.bank_transfer_option', 'Chuyển khoản qua ngân hàng (Thanh toán 100%)') }}</span>
                        </label>

                        <div style="margin-top: 12px; padding: 10px 12px; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; font-size: 13px; color: #1e40af; line-height: 1.5;">
                            <i class="fas fa-truck mr-1"></i> {{ ui('cart.shipping_policy_note', 'Miễn phí vận chuyển cho Laptop, PC và các đơn hàng có giá trị trên 20.000.000đ. Các đơn hàng còn lại, phí ship COD sẽ tùy thuộc vào đơn vị vận chuyển (chuyển phát nhanh).') }}
                        </div>

                        <div id="bank-details-info" style="display: none; margin-top: 15px; padding: 15px; background: #f4fdf8; border: 1px solid #c3e6cb; border-radius: 8px;">
                            <h5 style="font-size: 14px; font-weight: 600; color: #28a745; margin-bottom: 12px;">
                                <i class="fas fa-university mr-1"></i> {{ ui('cart.bank_transfer_info', 'Thông tin chuyển khoản') }} <span id="payment-note" style="color: #d70018;">{{ ui('cart.bank_note_cod', '(Cọc trước 200.000đ)') }}</span>
                            </h5>
                            
                            <ul style="list-style: none; padding-left: 0; margin-bottom: 0; font-size: 14px; color: #333;">
                                <li style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px dashed #dee2e6; padding-bottom: 8px; margin-bottom: 8px;">
                                    <div><strong>{{ ui('cart.bank_label', 'Ngân hàng:') }}</strong> <span id="ck-bank">Vietinbank (Chi nhánh Đà Nẵng)</span></div>
                                </li>
                                <li style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px dashed #dee2e6; padding-bottom: 8px; margin-bottom: 8px;">
                                    <div><strong>{{ ui('cart.bank_account_holder', 'Chủ tài khoản:') }}</strong> <span id="ck-name">CÔNG TY TNHH MTV THANH HƯƠNG TECHNOLOGY </span></div>
                                </li>
                                <li style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px dashed #dee2e6; padding-bottom: 8px; margin-bottom: 8px;">
                                    <div><strong>{{ ui('cart.bank_account_number', 'Số tài khoản:') }}</strong> <span id="ck-number" style="color: #d70018; font-weight: bold; font-size: 16px; letter-spacing: 1px;">114600930999 </span></div>
                                    <button type="button" class="btn-copy-info" onclick="copyToClipboard('ck-number', this)" title="Copy"><i class="far fa-copy"></i></button>
                                </li>
                                <li style="display: flex; justify-content: space-between; align-items: center;">
                                    <div>
                                        <strong>{{ ui('cart.bank_transfer_content', 'Nội dung CK:') }}</strong> 
                                        <span id="ck-content" style="background: #e2e3e5; padding: 3px 8px; border-radius: 4px; font-family: monospace; font-weight: bold; color: #383d41;">Thanh toan don hang laptopre</span>
                                    </div>
                                    <button type="button" class="btn-copy-info" onclick="copyToClipboard('ck-content', this)" title="Copy"><i class="far fa-copy"></i></button>
                                </li>
                            </ul>

                            <div style="margin-top: 15px; border-top: 1px solid #c3e6cb; padding-top: 15px;">
                                <label style="font-weight: 600; font-size: 13px; display: block; margin-bottom: 8px;">{{ ui('cart.bill_upload_label', 'Tải lên ảnh chụp màn hình giao dịch:') }}</label>
                                <input type="file" name="payment_bill" id="payment_bill" accept="image/*" class="form-control-file">
                                <small style="color: #666; font-style: italic;">{{ ui('cart.bill_upload_hint', '(Vui lòng đính kèm ảnh để chúng tôi xác nhận đơn hàng nhanh hơn)') }}</small>
                            </div>
                            
                            <div style="font-size: 12px; color: #856404; background: #fff3cd; padding: 8px; border-radius: 4px; margin-top: 10px; border: 1px solid #ffeeba;">
                                <i class="fas fa-info-circle"></i> {{ ui('cart.bill_keep_note', 'Vui lòng giữ lại hình ảnh chụp màn hình giao dịch để đối chiếu khi cần thiết.') }}
                            </div>
                        </div>
                    </div>

                    <script>
                    function toggleBankDetails() {
                        const bankInfo = document.getElementById('bank-details-info');
                        const paymentNote = document.getElementById('payment-note');
                        const checkedRadio = document.querySelector('input[name="payment"]:checked');
                        const ckContent = document.getElementById('ck-content');
                        if (!bankInfo || !checkedRadio) return;

                        const paymentMethod = checkedRadio.value;
                        bankInfo.style.display = 'block';

                        if (paymentMethod === 'Chuyển khoản ngân hàng') {
                            if (paymentNote) paymentNote.innerText = @json(ui('cart.bank_note_full', '(Thanh toán 100%)'));
                            if (ckContent) ckContent.innerText = 'Thanh toan full ' + '{{ $config->masanpham ?? "thanh huong" }}';
                        } else {
                            if (paymentNote) paymentNote.innerText = @json(ui('cart.bank_note_cod', '(Cọc trước 200.000đ)'));
                            if (ckContent) ckContent.innerText = 'Coc 200k ' + '{{ $config->masanpham ?? "thanh huong" }}';
                        }
                    }
                    document.addEventListener('DOMContentLoaded', function() {
                        toggleBankDetails();
                    });
                    </script>

                    <div class="th-card">
                        <div class="th-invoice-header">
                            <h3 class="th-card-title m-0">{{ ui('cart.vat_invoice', 'Xuất hóa đơn điện tử') }}</h3>
                            <label class="theme-switch">
                                <input type="checkbox" id="invoiceToggle">
                                <span class="slider round"></span>
                            </label>
                        </div>
                        <div id="invoice-form" class="th-form-grid mt-3" style="display: none;">
                            <input type="text" name="tax_code" class="th-input full-width" placeholder="{{ ui('cart.tax_code_placeholder', 'Mã số thuế') }}" value="{{ old('tax_code', $profileCust ? ($profileCust->masothue ?? '') : '') }}">
                            <input type="text" name="company_name" class="th-input full-width" placeholder="{{ ui('cart.company_name_placeholder', 'Tên công ty/cá nhân') }}" value="{{ old('company_name', $profileCust ? ($profileCust->company ?? '') : '') }}">
                            <input type="text" name="company_address" class="th-input full-width" placeholder="{{ ui('cart.company_address_placeholder', 'Địa chỉ công ty/cá nhân') }}" value="{{ old('company_address', $profileCust ? $profileCust->fullAddressString() : '') }}">
                            <input type="text" name="maquanhe" class="th-input full-width" placeholder="{{ ui('cart.budget_code_placeholder', 'Mã quan hệ ngân sách') }}" value="{{ old('maquanhe') }}">
                        </div>
                    </div>
                </div>

                <div class="th-col-right">
                    <div class="th-sidebar-wrap">
                        @php 
                            $hasPromo = false; 
                            $hasGift = false;
                            $hasNoGiftOption = false;
                            $hasBuildPcGift = false; // Thêm biến kiểm tra quà tặng PC Lắp Ráp

                            // Vòng lặp tiền trạm để kiểm tra tổng thể xem giỏ hàng có Khuyến mãi hay Quà tặng không
                            foreach(Cart::content() as $item) {
                                if($item->options->is_combo == false) {
                                    $config = App\Model\Config::find($item->options['config']);
                                    $product = $config ? $config->color->product : null;
                                    $promoId = $item->options['promotion_id'] ?? 0;
                                    
                                    // Kiểm tra Khuyến mãi
                                    if($product && $promoId > 0 && $product->promotion && $product->promotion->where('id', $promoId)->first()) {
                                        $hasPromo = true;
                                    }
                                    
                                    // Kiểm tra Quà tặng thường
                                    $noGiftVal = $item->options['no_gift_value'] ?? null;
                                    if(empty($noGiftVal) && $product && $product->gift && $product->gift->count() > 0) {
                                        $hasGift = true;
                                    }
                                    if($noGiftVal) {
                                        $hasNoGiftOption = true;
                                    }

                                    // Kiểm tra Quà tặng PC Lắp Ráp
                                    if($product && $product->parameter->where('slug_value', 'pc-lap-rap')->first()) {
                                        $hasBuildPcGift = true;
                                    }
                                } else {
                                    // Kiểm tra giảm giá mua kèm combo
                                    if(isset($item->options['discount_amount']) && $item->options['discount_amount'] > 0) {
                                        $hasPromo = true;
                                    }
                                }
                            }
                        @endphp

                        <!-- KHỐI KHUYẾN MÃI (Sẽ ẩn nếu không có promo nào) -->
                        <div class="th-card" id="th-promo-card" style="{{ !$hasPromo ? 'display: none;' : '' }}">
                            <h4 class="th-sidebar-title">Ưu đãi / Khuyến mãi áp dụng:</h4>
                            <ul class="th-promo-selected" id="th-promo-list-ul">
                                @foreach(Cart::content() as $item)
                                    @if($item->options->is_combo == false)
                                        @php
                                            $config = App\Model\Config::find($item->options['config']);
                                            $product = $config ? $config->color->product : null;
                                            $promoId = $item->options['promotion_id'] ?? 0;
                                        @endphp
                                        
                                        @if($product && $promoId > 0 && $product->promotion)
                                            @php 
                                                $selectedPromo = ($product && $product->promotion)
                                                ? $product->promotion->where('id', $promoId)->first()
                                                : null;

                                            if (!$selectedPromo && $promoId > 0 && $config) {
                                                $candidatePromo = \App\Model\Promotion::where('id', $promoId)
                                                    ->where('upsale', 0)
                                                    ->whereNotNull('product_arr')
                                                    ->where('product_arr', '!=', '')
                                                    ->first();

                                                if ($candidatePromo) {
                                                    $allowedConfigIds = array_map('intval', array_filter(explode(',', str_replace([';', ' '], [',', ''], (string) $candidatePromo->product_arr))));
                                                    if (in_array((int) $config->id, $allowedConfigIds, true)) {
                                                        $selectedPromo = $candidatePromo;
                                                    }
                                                }
                                            }
                                            @endphp
                                            @if($selectedPromo)
                                                <li class="mb-2">
                                                    <i class="fas fa-check-circle text-success"></i> 
                                                    <div>
                                                        {{ method_exists($selectedPromo, 'tr') ? $selectedPromo->tr('name') : $selectedPromo->name }} 
                                                        @if($item->qty > 1) <strong style="color:#d70018;">(x{{ $item->qty }})</strong> @endif
                                                        <span style="font-size: 11px; color: #888; display: block; margin-top: 2px;">({{ ui('cart.applied_to', 'Áp dụng:') }} {{ $item->name }})</span>
                                                    </div>
                                                </li>
                                            @endif
                                        @endif
                                    @else
                                        @if(isset($item->options['discount_amount']) && $item->options['discount_amount'] > 0)
                                            <li class="mb-2" style="background: #f4fdf8; padding: 8px; border-radius: 6px; border: 1px solid #fce7e9;">
                                                <i class="fas fa-tags text-danger"></i> 
                                                <div>
                                                    {{ ui('cart.combo_discount_label', 'Ưu đãi mua kèm:') }} <strong style="color: #d70018;">{{ ui('cart.direct_discount', 'Giảm trực tiếp') }} {{ number_format($item->options['discount_amount'], 0, ',', '.') }}₫</strong>
                                                    @if($item->qty > 1) <strong style="color:#d70018;">(x{{ $item->qty }})</strong> @endif
                                                    <span style="font-size: 11px; color: #888; display: block; margin-top: 2px;">({{ ui('cart.applied_to', 'Áp dụng:') }} {{ str_replace(' (Mua kèm)', '', $item->name) }})</span>
                                                </div>
                                            </li>
                                        @endif
                                    @endif
                                @endforeach
                            </ul>
                        </div>
                        
                        <!-- KHỐI QUÀ TẶNG (Sẽ ẩn nếu không có quà tặng & không có tuỳ chọn trừ tiền đổi quà) -->
                        <div class="th-card" id="th-gift-card" style="{{ (!$hasGift && !$hasNoGiftOption && !$hasBuildPcGift) ? 'display: none;' : '' }}">
                            <h4 class="th-sidebar-title mb-2">{{ ui('cart.free_gifts_title', 'Quà tặng kèm (Miễn phí)') }}</h4>
                            
                            <div class="th-gift-grid mb-2 {{ (!$hasGift && !$hasBuildPcGift) ? 'd-none' : '' }}">
                                @foreach(Cart::content() as $item)
                                    @if($item->options->is_combo == false)
                                        @php
                                            $config = App\Model\Config::find($item->options['config']);
                                            $product = $config ? $config->color->product : null;
                                            $noGiftVal = $item->options['no_gift_value'] ?? null;

                                            // =========================================================
                                            // 1. LOGIC TỰ ĐỘNG THÊM QUÀ CHO PC LẮP RÁP 
                                            // =========================================================
                                            $is_pc_lap_rap = $product ? $product->parameter->where('slug_value', 'pc-lap-rap')->first() : null;
                                            $gift_pc_lap_rap = null;

                                            if ($is_pc_lap_rap) {
                                                $mocQuaTang = [
                                                    5000000 => 'Combo chuột văn phòng + lót chuột cỡ lớn, HOẶC thẻ diệt virus Kaspersky/ESET 1 năm',
                                                    10000000 => 'Bàn phím bán cơ Gaming/chuột Gaming LED RGB, HOẶC nâng cấp SSD 128GB lên 256GB',
                                                    20000000 => 'Combo bàn phím cơ Gaming Entry-level, HOẶC RAM 8GB DDR4/SSD NVMe 512GB',
                                                    30000000 => 'Tai nghe Gaming 7.1/chuột Gaming quốc dân, HOẶC nâng cấp RAM 16GB/SSD 512GB NVMe',
                                                    40000000 => 'Bàn phím cơ trung cấp gõ êm, HOẶC Key Windows 11 Home chính hãng',
                                                    50000000 => 'Màn hình 19-21.5", máy in đơn năng, HOẶC RAM 16GB/SSD 1TB Gen 4',
                                                    60000000 => 'Màn hình Gaming 22-24" (75/100Hz), HOẶC Windows 11 Pro + Office 365',
                                                    80000000 => 'Màn hình 24-27" 144/165Hz, máy in đa năng, HOẶC Gear Hi-End/RAM 32GB',
                                                    200000000 => 'Màn hình đồ hoạ 2K/4K, ghế công thái học cao cấp, HOẶC máy in màu đa năng',
                                                    300000000 => 'Trọn bộ màn hình Ultrawide 34" 2K 144Hz + combo Gear cao cấp nhất',
                                                    500000000 => 'Hệ thống màn hình Samsung Odyssey G9/OLED 49", HOẶC hệ thống NAS Synology',
                                                ];

                                                $giaHienTai = $config ? ($config->price_promotion ?: $config->price) : 0;
                                                foreach ($mocQuaTang as $moc => $qua) {
                                                    if ($giaHienTai >= $moc) {
                                                        $gift_pc_lap_rap = $qua;
                                                    }
                                                }
                                            }
                                        @endphp
                                        
                                        <!-- Hiển thị khối Quà tặng PC Lắp ráp (nếu có) -->
                                        @if($gift_pc_lap_rap)
                                            <div style="grid-column: 1 / -1; font-size: 13px; font-weight: 700; color: #d70018; margin-top: 5px; margin-bottom: 5px; text-transform: uppercase;">
                                                <i class="fas fa-crown"></i> Đặc quyền Build PC: <span style="color: #1b7ad8; text-transform: none; font-weight: 600;">{{ $item->name }}</span>
                                            </div>
                                            <div class="gift-item mb-3" style="background: #fff5f5; border: 1px solid #fce7e9; border-radius: 6px; padding: 10px; display: block; grid-column: 1 / -1;">
                                                <div style="display: flex; align-items: flex-start; gap: 8px;">
                                                    <i class="fas fa-gift" style="color: #d70018; margin-top: 3px;"></i>
                                                    <span style="font-weight: 600; color: #333; line-height: 1.4;">
                                                        {{ $gift_pc_lap_rap }} 
                                                        @if($item->qty > 1) <strong style="color:#d70018;">(x{{ $item->qty }})</strong> @endif
                                                    </span>
                                                </div>
                                            </div>
                                        @endif

                                        <!-- =========================================================
                                             2. LOGIC HIỂN THỊ QUÀ TẶNG BÌNH THƯỜNG
                                             ========================================================= -->
                                        @if(empty($noGiftVal) && $product && $product->gift && $product->gift->count() > 0)
                                            <div style="grid-column: 1 / -1; font-size: 13px; font-weight: 600; color: #555; margin-bottom: 5px;">
                                                Tặng kèm: <span style="color: #1b7ad8;">{{ $item->name }}</span>
                                            </div>
                                            
                                            @foreach($product->gift as $gift)
                                                @php $giftName = method_exists($gift, 'tr') ? $gift->tr('name') : $gift->name; @endphp
                                                <div class="gift-item mb-2">
                                                    <img loading="lazy" src="/upload/{{ $gift->icon ?? 'default.png' }}" alt="{{ $giftName }}">
                                                    <span>
                                                        {{ $giftName }} 
                                                        @if($item->qty > 1) <strong style="color:#d70018;">(x{{ $item->qty }})</strong> @endif
                                                    </span>
                                                </div>
                                            @endforeach
                                        @endif

                                    @endif
                                @endforeach
                            </div>

                            @foreach(Cart::content() as $item)
                                @php
                                    $noGiftId = $item->options['no_gift_value'] ?? null;
                                    $noGiftTitle = $item->options['no_gift_title'] ?? null;
                                    $noGiftModel = $noGiftId ? \App\Model\NoGift::withTranslation()->find($noGiftId) : null;
                                    $resolvedNoGiftTitle = $noGiftModel ? $noGiftModel->tr('title') : ($noGiftTitle ?? ui('product.choose_1_gift', 'Đổi quà tặng lấy ưu đãi'));
                                @endphp
                                
                                @if($noGiftId && $item->options->is_combo == false)
                                    <ul class="th-promo-selected mt-2 mb-2" style="border-top: 1px dashed #eee; padding-top: 10px;">
                                        <li>
                                            <i class="fas fa-gift text-success"></i> 
                                            <div>
                                                <strong>{{ $resolvedNoGiftTitle }}</strong> 
                                                @if($item->qty > 1) <strong style="color:#d70018;">(x{{ $item->qty }})</strong> @endif
                                                <span style="font-size: 11px; color: #888; display: block; margin-top: 2px;">({{ ui('cart.applied_to', 'Áp dụng:') }} {{ $item->name }})</span>
                                            </div>
                                        </li>
                                    </ul>
                                @endif
                            @endforeach
                        </div>

                        <!-- KHỐI THANH TOÁN (MÃ GIẢM GIÁ CHỈ DÀNH CHO THÀNH VIÊN THANH HƯƠNG / TỔNG TIỀN) -->
                        @php
                            $isEnCheckout = function_exists('current_locale') && current_locale() === 'en';
                            $isThMemberCheckout = (\App\Model\StoreCustomer::currentFromSession() !== null);
                            $vSuggestions = ($isThMemberCheckout && isset($voucherData['vouchers'])) ? $voucherData['vouchers'] : [];
                            $vZaloCta = (!$isThMemberCheckout && isset($voucherData['zalo_welcome_cta'])) ? $voucherData['zalo_welcome_cta'] : null;
                            $initVoucherCode = $isThMemberCheckout ? old('voucher_code', $appliedVoucherCode ?? '') : '';
                            $initVoucherDiscount = $isThMemberCheckout ? (int) ($appliedVoucherDiscount ?? 0) : 0;
                        @endphp
                        <div class="th-card th-order-summary">
                            <h4 class="th-sidebar-title">{{ ui('cart.voucher_title', $isThMemberCheckout ? 'Mã giảm giá Thành viên' : 'Đặc quyền Thành viên Thanh Hương') }}</h4>
                            <div class="th-voucher-wrapper">
                                @if($isThMemberCheckout)
                                <div class="th-voucher-input-group">
                                    <i class="fas fa-ticket-alt voucher-icon"></i>
                                    <input type="text" value="{{ $initVoucherCode }}" id="voucher_code" name="voucher_code" class="th-input voucher-input" placeholder="{{ ui('cart.voucher_placeholder', 'Nhập mã giảm giá thành viên...') }}" autocomplete="off">
                                    <button type="button" class="btn-apply-voucher" id="btn-apply-voucher" onclick="applyVoucher()">{{ ui('common.apply', 'Áp dụng') }}</button>
                                </div>
                                <div id="voucher-msg" class="voucher-msg {{ $initVoucherDiscount > 0 ? 'success' : '' }}" style="{{ $initVoucherDiscount > 0 ? 'display:block;' : 'display:none;' }}">
                                    @if($initVoucherDiscount > 0)
                                        {{ $isEnCheckout ? ('Applied ' . $initVoucherCode . ': -' . number_format($initVoucherDiscount, 0, ',', '.') . '₫') : ('Đã áp dụng mã ' . $initVoucherCode . ': giảm ngay ' . number_format($initVoucherDiscount, 0, ',', '.') . '₫!') }}
                                    @endif
                                </div>
                                @else
                                <input type="hidden" value="" id="voucher_code" name="voucher_code">
                                <div id="voucher-msg" class="voucher-msg" style="display:none;"></div>
                                {{-- Chỉ thông báo đăng nhập thành viên Thanh Hương sẽ được tặng Voucher 100K (không hiển thị mã voucher cho khách chưa đăng nhập) --}}
                                <div class="th-chk-zalo-cta">
                                    <div class="th-chk-zalo-left">
                                        <span class="th-chk-zalo-ico"><i class="fas fa-gift"></i></span>
                                        <div>
                                            <strong>{{ $isEnCheckout ? 'Thanh Huong Member Gift · Get 100,000₫ Laptop Voucher' : 'Đăng nhập Thành viên · Tặng ngay Voucher 100.000₫' }}</strong>
                                            <span>{{ $isEnCheckout ? 'Sign in with Zalo to receive a 100,000₫ Laptop Voucher exclusively for Thanh Huong members.' : 'Đăng nhập thành viên Thanh Hương (1 chạm qua Zalo) để nhận ngay Voucher giảm 100.000₫ khi mua Laptop.' }}</span>
                                        </div>
                                    </div>
                                    <button type="button" class="th-chk-zalo-btn js-th-voucher-trigger" data-logged-in="0" data-next="cart">
                                        {{ $isEnCheckout ? 'Sign in & Claim' : 'Đăng nhập nhận 100K' }}
                                    </button>
                                </div>
                                @endif

                                {{-- Danh sách mã giảm giá đề xuất (CHỈ HIỂN THỊ CHO THÀNH VIÊN THANH HƯƠNG ĐÃ ĐĂNG NHẬP) --}}
                                @if($isThMemberCheckout && !empty($vSuggestions))
                                <div class="th-chk-vlist" id="thCheckoutVoucherList">
                                    <div class="th-chk-vlist-hd">
                                        <span><i class="fas fa-tags mr-1"></i>{{ $isEnCheckout ? 'Suggested Vouchers' : 'Mã giảm giá dành cho đơn hàng' }}</span>
                                        <small>{{ count($vSuggestions) }} {{ $isEnCheckout ? 'available' : 'mã' }}</small>
                                    </div>
                                    @foreach($vSuggestions as $vs)
                                        @php
                                            $isSelected = ($initVoucherCode !== '' && strtoupper($initVoucherCode) === strtoupper($vs['code']) && $initVoucherDiscount > 0);
                                            $isEligible = !empty($vs['eligible']);
                                        @endphp
                                        <div class="th-chk-vcard {{ $isEligible ? 'is-eligible' : 'is-deactive' }} {{ $isSelected ? 'is-applied' : '' }}" data-vcode="{{ $vs['code'] }}">
                                            <div class="th-chk-vbadge">
                                                <strong>{{ $vs['discount_badge'] }}</strong>
                                                <span>{{ !empty($vs['is_wallet']) ? ($isEnCheckout ? 'My Wallet' : 'Ví của bạn') : ($isEnCheckout ? 'Offer' : 'Ưu đãi') }}</span>
                                            </div>
                                            <div class="th-chk-vinfo">
                                                <div class="th-chk-vtop">
                                                    <span class="th-chk-vcode">{{ $vs['code'] }}</span>
                                                    <span class="th-chk-vscope">{{ $vs['scope_text'] }}</span>
                                                </div>
                                                <div class="th-chk-vname">{{ $vs['name'] }}</div>
                                                @if($isEligible)
                                                    <div class="th-chk-vreason is-ok"><i class="fas fa-check-circle"></i> {{ $vs['reason'] }}</div>
                                                @else
                                                    <div class="th-chk-vreason is-warn"><i class="fas fa-info-circle"></i> {{ $vs['reason'] }}</div>
                                                @endif
                                            </div>
                                            <div class="th-chk-vact">
                                                @if($isEligible)
                                                    <button type="button"
                                                            class="th-chk-vbtn js-chk-apply-vbtn {{ $isSelected ? 'is-remove' : '' }}"
                                                            data-code="{{ $vs['code'] }}"
                                                            onclick="{{ $isSelected ? 'removeVoucher()' : "selectSuggestedVoucher('" . $vs['code'] . "')" }}">
                                                        {{ $isSelected ? ($isEnCheckout ? 'Remove' : 'Bỏ chọn') : ($isEnCheckout ? 'Apply' : 'Áp dụng') }}
                                                    </button>
                                                @else
                                                    <button type="button" class="th-chk-vbtn is-disabled" disabled aria-disabled="true">
                                                        {{ $isEnCheckout ? 'Not eligible' : 'Chưa đủ ĐK' }}
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                @endif
                            </div>

                            <style>
                                .th-chk-zalo-cta {
                                    display: flex; align-items: center; justify-content: space-between; gap: 10px;
                                    margin-top: 10px; padding: 10px 12px; border-radius: 10px;
                                    background: linear-gradient(135deg, #eff6ff 0%, #e0f2fe 100%);
                                    border: 1px solid #bae6fd;
                                }
                                .th-chk-zalo-left { display: flex; align-items: center; gap: 10px; min-width: 0; }
                                .th-chk-zalo-ico {
                                    width: 34px; height: 34px; border-radius: 9px; flex-shrink: 0;
                                    background: #0068ff; color: #ffffff !important;
                                    display: inline-flex !important; align-items: center !important; justify-content: center !important;
                                    font-size: 15px; line-height: 1; margin: 0 !important;
                                }
                                .th-chk-zalo-ico i {
                                    color: #ffffff !important; font-size: 15px; line-height: 1; margin: 0 !important; position: static !important;
                                }
                                .th-chk-zalo-left > div { min-width: 0; }
                                .th-chk-zalo-left > div > strong { display: block; font-size: 12.5px; color: #0159a0; font-weight: 700; line-height: 1.3; }
                                .th-chk-zalo-left > div > span { display: block; font-size: 11.5px; color: #475569; line-height: 1.3; margin-top: 2px; }
                                .th-chk-zalo-btn {
                                    flex-shrink: 0; height: 32px; padding: 0 12px; border-radius: 8px; border: 0;
                                    background: #0068ff; color: #ffffff !important; font-size: 12px; font-weight: 700; cursor: pointer; white-space: nowrap;
                                    display: inline-flex; align-items: center; justify-content: center;
                                }
                                .th-chk-zalo-btn:hover { background: #0052cc; color: #ffffff !important; }
                                .th-chk-vlist { margin-top: 12px; display: flex; flex-direction: column; gap: 8px; }
                                .th-chk-vlist-hd {
                                    display: flex; align-items: center; justify-content: space-between;
                                    font-size: 12px; font-weight: 700; color: #475569;
                                }
                                .th-chk-vlist-hd small { font-weight: 600; color: #64748b; }
                                .th-chk-vcard {
                                    display: flex; align-items: stretch; gap: 10px;
                                    border: 1px solid #dbe7f5; border-radius: 10px; background: #ffffff;
                                    overflow: hidden; transition: border-color 0.15s ease, box-shadow 0.15s ease;
                                }
                                .th-chk-vcard.is-eligible:hover { border-color: #3698f5; box-shadow: 0 4px 12px rgba(54, 152, 245, 0.12); }
                                .th-chk-vcard.is-applied { border-color: #0159a0; background: #f0f7ff; }
                                .th-chk-vcard.is-deactive {
                                    background: #f8fafc; border-color: #e2e8f0; border-style: dashed;
                                    opacity: 0.78;
                                }
                                .th-chk-vbadge {
                                    width: 76px; flex-shrink: 0; padding: 8px 6px;
                                    background: linear-gradient(135deg, #0159a0 0%, #3698f5 100%);
                                    color: #ffffff !important; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center;
                                }
                                .th-chk-vcard.is-deactive .th-chk-vbadge { background: #64748b; color: #ffffff !important; }
                                .th-chk-vbadge strong { font-size: 12.5px; font-weight: 800; line-height: 1.2; color: #ffffff !important; }
                                .th-chk-vbadge span { font-size: 10px; opacity: 0.92; margin-top: 2px; color: #ffffff !important; }
                                .th-chk-vinfo { flex: 1; min-width: 0; padding: 8px 0; }
                                .th-chk-vtop { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
                                .th-chk-vcode {
                                    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
                                    font-size: 11.5px; font-weight: 800; color: #0159a0;
                                    background: #eff6ff; padding: 1px 6px; border-radius: 5px;
                                }
                                .th-chk-vcard.is-deactive .th-chk-vcode { color: #64748b; background: #e2e8f0; }
                                .th-chk-vscope { font-size: 11px; color: #64748b; font-weight: 600; }
                                .th-chk-vname { font-size: 12px; font-weight: 600; color: #0f172a; margin-top: 3px; line-height: 1.3; }
                                .th-chk-vcard.is-deactive .th-chk-vname { color: #475569; }
                                .th-chk-vreason { font-size: 11.5px; margin-top: 4px; line-height: 1.35; }
                                .th-chk-vreason.is-ok { color: #059669; font-weight: 600; }
                                .th-chk-vreason.is-warn { color: #b45309; font-weight: 500; }
                                .th-chk-vact { display: flex; align-items: center; padding-right: 10px; flex-shrink: 0; }
                                .th-chk-vbtn {
                                    height: 29px; padding: 0 10px; border-radius: 7px; border: 1px solid #0159a0;
                                    background: #0159a0; color: #ffffff !important; font-size: 11.5px; font-weight: 700;
                                    cursor: pointer; white-space: nowrap;
                                }
                                .th-chk-vbtn:hover { background: #01467f; border-color: #01467f; color: #ffffff !important; }
                                .th-chk-vbtn.is-remove { background: #ffffff; color: #dc2626 !important; border-color: #fca5a5; }
                                .th-chk-vbtn.is-remove:hover { background: #fef2f2; color: #b91c1c !important; }
                                .th-chk-vbtn.is-disabled {
                                    background: #e2e8f0; border-color: #cbd5e1; color: #475569 !important; cursor: not-allowed;
                                }
                            </style>
                            
                            @php
                                $finalTotal = $totalBefore - $totalDiscountAmount;
                                $isFreeShipping = $hasLaptopOrPc || ($finalTotal > 20000000);

                                // Gửi sự kiện Server InitiateCheckout (chỉ bắn mới khi giỏ hàng thay đổi để tránh lặp khi F5)
                                $tiktokCartHash = md5(json_encode($tiktokCartItems) . '_' . $finalTotal);
                                if (config('services.tiktok.pixel_id') && !empty($tiktokCartItems) && session('tt_ic_hash') !== $tiktokCartHash) {
                                    $shouldFireInitiateCheckout = true;
                                    $icEventId = 'ic_' . substr($tiktokCartHash, 0, 12) . '_' . time();
                                    session(['tt_ic_hash' => $tiktokCartHash]);

                                    \App\Services\TiktokEventsService::track(
                                        'InitiateCheckout',
                                        $icEventId,
                                        $tiktokCartItems,
                                        $finalTotal,
                                        [
                                            'phone'       => $sessionPhone ?? '',
                                            'external_id' => $sessionPhone ?? '',
                                        ],
                                        'Checkout Cart'
                                    );
                                }
                            @endphp

                            <div class="summary-divider"></div>

                            <h4 class="th-sidebar-title mt-3">{{ ui('cart.order_summary', 'Thông tin đơn hàng') }}</h4>
                            <div class="summary-row">
                                <span>{{ ui('cart.subtotal', 'Tạm tính') }}</span>
                                <span class="fw-bold">{{ number_format($totalBefore, 0, ',', '.') }}₫</span>
                            </div>

                            <div class="summary-row text-success">
                                <span>{{ ui('cart.discount_total', 'Đã giảm thêm') }}</span>
                                <span>-{{ number_format($totalDiscountAmount, 0, ',', '.') }}₫</span>
                            </div>

                            <div class="summary-row b2s-hssv-row" id="b2s-hssv-discount-row" style="display: none;">
                                <span><i class="fas fa-graduation-cap" style="color: #059669;"></i> {{ ui('cart.hssv_discount_label', (function_exists('current_locale') && current_locale() === 'en') ? 'Student & Educator Subsidy' : 'Trợ giá HSSV') }}</span>
                                <span id="b2s-hssv-amount" style="color: #d63384;">-0₫</span>
                            </div>
                            <div class="summary-row text-success">
                                <span>Voucher</span>
                                <span id="display-voucher-discount">{{ $initVoucherDiscount > 0 ? ('-' . number_format($initVoucherDiscount, 0, ',', '.') . '₫') : '0₫' }}</span>
                            </div>

                            <div class="summary-row">
                                <span>{{ ui('cart.shipping_fee_label', 'Phí vận chuyển') }}</span>
                                @if($isFreeShipping)
                                    <span id="display-shipping-fee" class="text-success font-weight-bold">{{ ui('cart.shipping_fee_free', 'Miễn phí (Laptop, PC / đơn > 20 triệu)') }}</span>
                                @else
                                    <span id="display-shipping-fee" style="color:#b45309; font-weight:600;">{{ ui('cart.shipping_fee_cod_carrier', 'Theo đơn vị vận chuyển (CPN)') }}</span>
                                @endif
                            </div>
                            
                            <div class="summary-divider"></div>
                            
                            <div class="summary-row final">
                                <span>{{ ui('cart.total_payable', 'Cần thanh toán') }}</span>
                                <span class="total-red" id="total-card-final" data-total="{{ $finalTotal }}" data-has-laptop-pc="{{ $hasLaptopOrPc ? '1' : '0' }}">{{ number_format(max(0, $finalTotal - $initVoucherDiscount), 0, ',', '.') }}₫</span>
                            </div>

                            <div class="summary-note">
                                <div><i class="fas fa-info-circle"></i> {{ ui('cart.order_confirm_note', 'Nhân viên bán hàng sẽ liên hệ lại để xác nhận đơn hàng trước khi gửi hàng.') }}</div>
                                <div class="mt-1"><i class="fas fa-shipping-fast"></i> {{ ui('cart.shipping_policy_note', 'Miễn phí vận chuyển cho Laptop, PC và các đơn hàng có giá trị trên 20.000.000đ. Các đơn hàng còn lại, phí ship COD sẽ tùy thuộc vào đơn vị vận chuyển (chuyển phát nhanh).') }}</div>
                            </div>
                            
                            <label class="th-checkbox-label mt-3 mb-3">
                                <input type="checkbox" name="agree_terms" required checked>
                                <span>{{ ui('footer.general_terms', 'Điều khoản dịch vụ') }} &amp; {{ ui('footer.privacy_policy', 'Chính sách bảo mật') }} — Thanh Hương Technology.</span>
                            </label>

                            <button type="submit" class="btn-submit-order">
                                {{ mb_strtoupper(ui('cart.place_order', 'Đặt hàng ngay')) }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>

    </div>
</div>

<div class="modal fade" id="deleteConfirmModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 400px;">
        <div class="modal-content" style="border-radius: 10px; border: none;">
            <div class="modal-header" style="border-bottom: none">
                <h5 class="modal-title" style="font-weight: bold; color: #333;"><i class="fas fa-exclamation-triangle text-warning mr-2"></i> {{ ui('cart.confirm_delete_title', 'Xác nhận xóa') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" style="color: #555; font-size: 15px;">
                {{ ui('cart.confirm_delete_desc', 'Bạn có chắc chắn muốn bỏ sản phẩm này khỏi giỏ hàng không?') }}
            </div>
            <div class="modal-footer" style="border-top: none; justify-content: center; gap: 10px;">
                <button type="button" class="btn btn-secondary" data-dismiss="modal" style="border-radius: 6px; padding: 8px 20px;">{{ ui('common.cancel', 'Hủy bỏ') }}</button>
                <button type="button" class="btn btn-danger" onclick="executeRemove()" style="border-radius: 6px; padding: 8px 20px;">{{ ui('cart.confirm_delete_btn', 'Đồng ý xóa') }}</button>
            </div>
        </div>
    </div>
</div>

@else
<section class="th-empty-cart" aria-labelledby="emptyCartTitle">
    <div class="th-empty-cart__inner">
        <div class="th-empty-cart__art">
            <img src="/templates/laptopre/assets/images/empty-cart.png"
                 alt="Giỏ hàng trống"
                 width="96" height="96"
                 loading="lazy">
        </div>

        <span class="th-empty-cart__eyebrow">Thanh Hương Technology</span>
        <h1 id="emptyCartTitle" class="th-empty-cart__title">
            {{ ui('cart.empty_cart', 'Giỏ hàng của bạn đang trống!') }}
        </h1>
        <p class="th-empty-cart__desc">
            {{ ui('cart.empty_cart_desc', 'Hãy chọn thêm sản phẩm để tiếp tục mua sắm tại Thanh Hương Technology.') }}
        </p>

        <div class="th-empty-cart__actions">
            <a href="{{ locale_url('/') }}" class="th-empty-cart__btn th-empty-cart__btn--primary">
                <i class="fas fa-shopping-bag" aria-hidden="true"></i>
                {{ ui('cart.continue_shopping', 'Mua thêm sản phẩm khác') }}
            </a>
            <a href="tel:0968886363"
               class="th-empty-cart__btn th-empty-cart__btn--ghost">
                <i class="fas fa-phone-alt" aria-hidden="true"></i>
                096 888 63 63
            </a>
        </div>

        <div class="th-empty-cart__suggest">
            <p class="th-empty-cart__suggest-label">{{ ui('common.view_all', 'Xem tất cả') }}:</p>
            <ul class="th-empty-cart__suggest-list">
                <li><a href="{{ locale_url('/laptop') }}">Laptop</a></li>
                <li><a href="{{ locale_url('/may-ban') }}">{{ ui('home.desktop_pc', 'PC lắp ráp') }}</a></li>
                <li><a href="{{ locale_url('/phu-kien') }}">{{ ui('header.accessories', 'Phụ kiện') }}</a></li>
                <li><a href="{{ locale_url('/man-hinh-may-tinh') }}">{{ ui('header.monitors', 'Màn hình') }}</a></li>
            </ul>
        </div>
    </div>
</section>
@endif
@stop

@section('footer')
{{-- base.js đã nạp ở header (tránh chạy 2 lần gây gắn sự kiện trùng) --}}
<script src="/templates/laptopre/assets/js/b2s-checkout.js" defer></script>

<script>
    window.tiktokCheckoutItems = @json($tiktokCartItems ?? []);

    function formatVietnamPhoneE164(rawPhone) {
        if (!rawPhone) return '';
        var digits = String(rawPhone).replace(/[^0-9]/g, '');
        if (digits.length < 9) return '';
        if (digits.indexOf('0') === 0) return '+84' + digits.substring(1);
        if (digits.indexOf('84') === 0) return '+' + digits;
        return '+84' + digits;
    }

    // =========================================================
    // XỬ LÝ CHUYỂN SỐ LƯỢNG THÀNH "SỐ NĂM" & ĐỒNG BỘ AUTO-SYNC
    // =========================================================
    document.addEventListener('DOMContentLoaded', function() {
        let savedYears = sessionStorage.getItem('software_selected_years');
        
        $('.qty-control-wrapper').each(function() {
            let type = $(this).data('type');
            let rowId = $(this).data('rowid');
            let input = $('#qty-' + rowId);
            let currentQty = parseInt(input.val().replace(/[^0-9]/g, ''));
            
            if (type === 'phan-mem' && savedYears) {
                // Đổi hiển thị thành Số năm (Giao diện UI)
                $('#qty-label-' + rowId).text('Thời hạn (Năm)').css({'color': '#1b7ad8', 'font-weight': 'bold'});
                input.val(currentQty + ' năm');
                
                // Thêm chữ "/ năm" vào Đơn Giá để khách hiểu (Giao diện UI)
                if ($('#price-current-' + rowId).length) {
                    $('#price-current-' + rowId).append('<span style="font-size: 13px; font-weight: 500; color: #666;"> / năm</span>');
                }

                // FIX LỖI: Tự động AJAX cập nhật qty = savedYears ở lần load đầu tiên nếu backend chỉ bắt qty = 1
                if (currentQty === 1 && parseInt(savedYears) > 1 && !sessionStorage.getItem('synced_' + rowId)) {
                    sessionStorage.setItem('synced_' + rowId, '1'); // Đánh dấu đã sync để không bị lặp
                    updateCartAjax(rowId, parseInt(savedYears));
                }
            } else {
                input.val(currentQty);
            }
        });
    });

    function changeQty(rowId, change, type = '') {
        let input = document.getElementById('qty-' + rowId);
        let currentVal = parseInt(input.value.replace(/[^0-9]/g, ''));
        let newVal = currentVal + change;
        
        if (newVal < 1) {
            confirmRemove(rowId);
        } else {
            // Lưu lại session nếu là phần mềm và có tồn tại localStorage
            if (type === 'phan-mem' && sessionStorage.getItem('software_selected_years')) {
                sessionStorage.setItem('software_selected_years', newVal);
            }
            updateCartAjax(rowId, newVal);
        }
    }

    function toggleDelivery(type) {
        if(type === 'giao-hang') {
            $('#store-pickup-form').slideUp(200, function() {
                $('#delivery-address-form').slideDown(200);
            });
            // Giao hàng tận nơi: bắt buộc nhập đầy đủ Tỉnh/Thành, Quận/Huyện, Địa chỉ
            $('select[name="city_id"]').prop('required', true);
            $('select[name="district_id"]').prop('required', true);
            $('input[name="address"]').prop('required', true);
        } else {
            $('#delivery-address-form').slideUp(200, function() {
                $('#store-pickup-form').slideDown(200);
            });
            // Nhận tại cửa hàng: không bắt buộc các trường địa chỉ giao hàng
            $('select[name="city_id"]').prop('required', false);
            $('select[name="district_id"]').prop('required', false);
            $('input[name="address"]').prop('required', false);
        }
    }

    // Thiết lập trạng thái required đúng ngay khi tải trang (dựa theo lựa chọn hiện tại)
    document.addEventListener('DOMContentLoaded', function() {
        const checkedDelivery = document.querySelector('input[name="delivery_type"]:checked');
        toggleDelivery(checkedDelivery ? checkedDelivery.value : 'giao-hang');
    });
    
    let currentRowIdToRemove = null;

    function confirmRemove(rowId) {
        currentRowIdToRemove = rowId;
        $('#deleteConfirmModal').modal('show');
    }

    function executeRemove() {
        if (currentRowIdToRemove) {
            $('#deleteConfirmModal').modal('hide');
            updateCartAjax(currentRowIdToRemove, 0); 
        }
    }

    function updateCartAjax(rowId, qty) {
        $.ajax({
            url: "{{ route('laptop.cart.update') }}", 
            type: 'POST',
            data: { _token: '{{ csrf_token() }}', qty: qty, rowId: rowId },
            success: function(res) {
                if(res.success) {
                    location.reload(); 
                } else {
                    alert(res.message);
                    location.reload(); 
                }
            },
            error: function(xhr) {
                if(xhr.responseJSON && xhr.responseJSON.message) {
                    alert(xhr.responseJSON.message);
                } else {
                    alert("Có lỗi xảy ra khi cập nhật số lượng.");
                }
                location.reload();
            }
        });
    }

    function getDistrict(selectElement) {
        $.ajax({
            url: "{{ route('installment.getdistrict') }}",
            type: 'GET',
            data: { idCity: selectElement.value },
            success: function(data) { $('#list_district').html(data); }
        });
    }

    function getWard(selectElement) {
        $.ajax({
            url: "{{ route('installment.getWard') }}",
            type: 'GET',
            data: { idDistrict: selectElement.value },
            success: function(data) { 
                if(data) $('#list_ward').html(data); 
            }
        });
    }

    let currentVoucherDiscount = {{ (int) ($appliedVoucherDiscount ?? 0) }}; // Biến toàn cục để lưu tiền Voucher đang dùng
    let currentAppliedVoucherCode = @json(strtoupper((string) ($appliedVoucherCode ?? '')));

    function syncVoucherCardButtons(activeCode) {
        var upper = (activeCode || '').toUpperCase();
        var isEn = @json(function_exists('current_locale') && current_locale() === 'en');
        $('#thCheckoutVoucherList .th-chk-vcard.is-eligible').each(function() {
            var $card = $(this);
            var code = ($card.attr('data-vcode') || '').toUpperCase();
            var $btn = $card.find('.js-chk-apply-vbtn');
            if (upper !== '' && code === upper) {
                $card.addClass('is-applied');
                $btn.addClass('is-remove').text(isEn ? 'Remove' : 'Bỏ chọn').attr('onclick', 'removeVoucher()');
            } else {
                $card.removeClass('is-applied');
                $btn.removeClass('is-remove').text(isEn ? 'Apply' : 'Áp dụng').attr('onclick', "selectSuggestedVoucher('" + code + "')");
            }
        });
    }

    function selectSuggestedVoucher(code) {
        $('#voucher_code').val(code);
        applyVoucher();
    }

    function removeVoucher() {
        $.ajax({
            url: '/remove-voucher',
            type: 'POST',
            data: { _token: $('meta[name="csrf-token"]').attr('content') || $('input[name="_token"]').val() },
            complete: function() {
                currentVoucherDiscount = 0;
                currentAppliedVoucherCode = '';
                $('#voucher_code').val('');
                $('#voucher-msg').hide().removeClass('success error').text('');
                $('#display-voucher-discount').text('0₫');
                syncVoucherCardButtons('');
                updateCheckoutTotal();
            }
        });
    }

    function applyVoucher() {
        let voucherCode = $('#voucher_code').val().trim().toUpperCase();
        let btn = $('#btn-apply-voucher');
        let msgBox = $('#voucher-msg');

        if (voucherCode === '') {
            msgBox.removeClass('success').addClass('error').text('Vui lòng nhập mã giảm giá').slideDown();
            return;
        }

        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

        // Lấy tổng tiền gốc (Chưa trừ voucher) từ data-total do PHP đã tính và render
        let baseTotal = parseInt($('#total-card-final').attr('data-total')) || 0;

        $.ajax({
            url: '/check-voucher', 
            type: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content') || $('input[name="_token"]').val(),
                code: voucherCode,
                total: baseTotal,
                phone: $('input[name="phone_number"]').val() || '',
                locale: @json(function_exists('current_locale') ? current_locale() : 'vi')
            },
            success: function(res) {
                btn.prop('disabled', false).text(@json(ui('common.apply', 'Áp dụng')));
                
                if (res.success) {
                    msgBox.removeClass('error').addClass('success').text(res.message || 'Áp dụng mã giảm giá thành công!').slideDown();
                    
                    let discountVal = res.discount || res.amount || (res.data ? res.data.discount : 0) || 0;
                    currentVoucherDiscount = parseInt(discountVal);
                    currentAppliedVoucherCode = (res.code || voucherCode).toUpperCase();
                    $('#voucher_code').val(currentAppliedVoucherCode);
                    
                    $('#display-voucher-discount').text('-' + new Intl.NumberFormat('vi-VN').format(currentVoucherDiscount) + '₫');
                    syncVoucherCardButtons(currentAppliedVoucherCode);
                    updateCheckoutTotal();
                } else {
                    msgBox.removeClass('success').addClass('error').text(res.message || 'Mã giảm giá không hợp lệ').slideDown();
                    
                    currentVoucherDiscount = 0;
                    currentAppliedVoucherCode = '';
                    $('#display-voucher-discount').text('0₫');
                    syncVoucherCardButtons('');
                    updateCheckoutTotal();
                    if (res.require_login && typeof window.thOpenVoucherAuthModal === 'function') {
                        window.thOpenVoucherAuthModal('cart');
                    }
                }
            },
            error: function() {
                btn.prop('disabled', false).text(@json(ui('common.apply', 'Áp dụng')));
                msgBox.removeClass('success').addClass('error').text('Có lỗi xảy ra, vui lòng thử lại').slideDown();
                
                currentVoucherDiscount = 0;
                currentAppliedVoucherCode = '';
                $('#display-voucher-discount').text('0₫');
                syncVoucherCardButtons('');
                updateCheckoutTotal();
            }
        });
    }

    // HÀM ĐỒNG BỘ TỔNG TIỀN (Kết hợp cả Voucher + Script B2S nếu có)
    function updateCheckoutTotal() {
        // Lấy tiền tổng ban đầu do PHP xuất ra
        let $totalEl = $('#total-card-final');
        let baseTotal = parseInt($totalEl.attr('data-total')) || 0;
        let hasLaptopOrPc = $totalEl.attr('data-has-laptop-pc') === '1';
        
        // Lấy thêm số tiền HSSV (đang ẩn) do b2s-checkout.js tính
        let b2sDiscount = parseInt($('#b2s_discount_input').val()) || 0;

        // Trừ đi voucher và HSSV
        let finalPrice = baseTotal - currentVoucherDiscount - b2sDiscount;
        if (finalPrice < 0) finalPrice = 0;

        // Đẩy giá trị cuối cùng ra màn hình
        $totalEl.text(new Intl.NumberFormat('vi-VN').format(finalPrice) + '₫');

        // Cập nhật trạng thái phí vận chuyển
        let $shipEl = $('#display-shipping-fee');
        if ($shipEl.length) {
            let isFree = hasLaptopOrPc || finalPrice > 20000000;
            if (isFree) {
                $shipEl.attr('class', 'text-success font-weight-bold').removeAttr('style')
                    .text(@json(ui('cart.shipping_fee_free', 'Miễn phí (Laptop, PC / đơn > 20 triệu)')));
            } else {
                $shipEl.removeClass('text-success font-weight-bold').css({ color: '#b45309', fontWeight: '600' })
                    .text(@json(ui('cart.shipping_fee_cod_carrier', 'Theo đơn vị vận chuyển (CPN)')));
            }
        }
    }
    
    const invoiceToggleEl = document.getElementById('invoiceToggle');
    if (invoiceToggleEl) {
        invoiceToggleEl.addEventListener('change', function() {
            if(this.checked) {
                $('#invoice-form').slideDown();
            } else {
                $('#invoice-form').slideUp();
            }
        });
    }

    // Hàm xử lý Copy Text
    function copyToClipboard(elementId, btn) {
        // Lấy nội dung text cần copy
        let textToCopy = document.getElementById(elementId).innerText;
        
        // Tạo 1 thẻ input ẩn để thực hiện lệnh copy (Tương thích mọi trình duyệt)
        let tempInput = document.createElement("textarea");
        tempInput.value = textToCopy;
        document.body.appendChild(tempInput);
        tempInput.select();
        document.execCommand("copy");
        document.body.removeChild(tempInput);
        
        // Đổi icon thành dấu tích xanh báo thành công
        let originalHTML = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check text-success"></i>';
        
        // Trả lại icon copy cũ sau 1.5 giây
        setTimeout(function() {
            btn.innerHTML = originalHTML;
        }, 1500);
    }
    
    document.addEventListener('DOMContentLoaded', function() {
        const btnChangePhone = document.getElementById('btn-change-checkout-phone');
        const phoneInput = document.getElementById('checkout-phone');
        
        if (btnChangePhone && phoneInput) {
            btnChangePhone.addEventListener('click', function() {
                // Gỡ thuộc tính khóa
                phoneInput.removeAttribute('readonly');
                
                // Trả về CSS mặc định của form nhập liệu
                phoneInput.style.backgroundColor = '#fff';
                phoneInput.style.color = '#333';
                phoneInput.style.fontWeight = 'normal';
                phoneInput.style.borderColor = '#e0e0e0';
                phoneInput.style.paddingRight = '14px'; 
                
                // Xóa số cũ và trỏ chuột vào để khách nhập mới
                phoneInput.value = '';
                phoneInput.focus();
                
                // Ẩn nút thay đổi đi
                this.classList.add('d-none');
            });
        }
    });

    // ========================================================================
    // KIỂM TRA TRƯỚC KHI GỬI ĐƠN HÀNG
    // ========================================================================
    function validateCheckoutDeliveryAddress() {
        const deliveryType = $('input[name="delivery_type"]:checked').val();

        if (deliveryType === 'giao-hang') {
            const cityId = $('select[name="city_id"]').val();
            const districtId = $('select[name="district_id"]').val();
            const address = $('input[name="address"]').val().trim();

            if (!cityId || cityId === '0') {
                alert('Vui lòng chọn Tỉnh/Thành phố để giao hàng.');
                $('select[name="city_id"]').focus();
                return false;
            }
            if (!districtId || districtId === '0') {
                alert('Vui lòng chọn Quận/Huyện để giao hàng.');
                $('select[name="district_id"]').focus();
                return false;
            }
            if (!address) {
                alert('Vui lòng nhập địa chỉ nhận hàng (Số nhà, tên đường).');
                $('input[name="address"]').focus();
                return false;
            }
        } else {
            if ($('input[name="branch_id"]:checked').length === 0) {
                alert('Vui lòng chọn siêu thị nhận hàng.');
                return false;
            }
        }
        return true;
    }

    document.addEventListener('DOMContentLoaded', function() {
    const $checkoutForm = $('.th-checkout-form');

    $checkoutForm.on('submit', function(e) {
        // 1. Kiểm tra phần địa chỉ giao hàng / siêu thị
        if (!validateCheckoutDeliveryAddress()) {
            e.preventDefault();
            return false;
        }

        if (!this.checkValidity()) {
            return true; 
        }

        // 2. Định danh thông tin khách và bắn AddPaymentInfo về TikTok Pixel trước khi gửi form
        try {
            if (typeof ttq !== 'undefined') {
                const phoneVal = formatVietnamPhoneE164($('#checkout-phone').val());
                const emailVal = ($('input[name="email"]').val() || '').trim().toLowerCase();
                const identifyObj = {};
                if (phoneVal) identifyObj.phone_number = phoneVal;
                if (emailVal && emailVal.indexOf('@') > 0) identifyObj.email = emailVal;
                if (Object.keys(identifyObj).length > 0) {
                    ttq.identify(identifyObj);
                }

                const baseTotal = parseInt($('#total-card-final').attr('data-total')) || 0;
                const b2sDiscount = parseInt($('#b2s_discount_input').val()) || 0;
                const liveTotal = Math.max(0, baseTotal - currentVoucherDiscount - b2sDiscount);

                ttq.track('AddPaymentInfo', {
                    contents: window.tiktokCheckoutItems || [],
                    content_type: 'product',
                    value: liveTotal,
                    currency: 'VND'
                });
            }
        } catch (err) {}

        const $btnSubmit = $(this).find('.btn-submit-order');
        $btnSubmit.prop('disabled', true);
        $btnSubmit.html('<i class="fas fa-spinner fa-spin"></i> ĐANG ĐẶT HÀNG...');
    });
    });

</script>
@if (Cart::count() > 0)
<script>
    window.dataLayer = window.dataLayer || [];
    dataLayer.push({
        'event': 'Event_Checkout',
        'remarketing_data': {      
           'ecomm_prodid': {!! rtrim($arr, ", ") !!}],
           'ecomm_totalvalue': '{{ str_replace('.', '', Cart::total()) }}'
        }
    });
</script>
@endif
@if($shouldFireInitiateCheckout && !empty($icEventId))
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
                    @if(!empty($sessionPhone))
                    var p = formatVietnamPhoneE164(@json($sessionPhone));
                    if (p && typeof tracker.identify === 'function') tracker.identify({ phone_number: p });
                    @endif
                    tracker.track('InitiateCheckout', {
                        contents: window.tiktokCheckoutItems || [],
                        content_type: 'product',
                        value: {{ (int) round($finalTotal ?? 0) }},
                        currency: 'VND'
                    }, { event_id: '{{ $icEventId }}' });
                } catch (e) {}
            } else if (attempts >= 25) {
                clearInterval(timer);
            }
        }, 200);
    })();
</script>
@endif
@endsection