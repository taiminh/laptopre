@extends('templates.laptop.master')

@section('header')
    <title>{{ current_locale() === 'en' ? 'Installment Plan - ' . $product->tr('name') : 'Mua trả góp ' . $product->tr('name') }} - Thanh Hương Technology</title>
    <meta name="description" content="{{ current_locale() === 'en' ? 'Apply for fast online 0% installment plan for ' . $product->tr('name') . ' at Thanh Huong Technology.' : 'Đăng ký mua trả góp ' . $product->tr('name') . ' online, thủ tục đơn giản, duyệt hồ sơ nhanh chóng.' }}"/>

    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/checkout.css') }}">

    <style>
        /* CSS TÙY CHỈNH CHO TRANG TRẢ GÓP */
        .month-block { display: block; cursor: pointer; height: 100%; margin: 0; }
        .month-block input[type="radio"] { display: none; }
        
        .block-content {
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            padding: 12px 5px; border: 2px solid #eee; border-radius: 8px; transition: all 0.2s ease; background: #fff; height: 100%;
        }
        
        .block-content .number { font-size: 20px; font-weight: 800; color: #333; line-height: 1; }
        .block-content .text { font-size: 11px; color: #777; margin-top: 4px; text-transform: uppercase; font-weight: 600;}
        
        .month-block input[type="radio"]:checked + .block-content {
            border-color: #48a3f6; background-color: #f4faff; box-shadow: 0 4px 10px rgba(72, 163, 246, 0.1);
        }
        .month-block input[type="radio"]:checked + .block-content .number,
        .month-block input[type="radio"]:checked + .block-content .text { color: #1b7ad8; }

        .loading-wrapper { display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 200px; width: 100%; }
        .loading-wrapper .spinner-border { color: #1b7ad8; width: 2.5rem; height: 2.5rem; border-width: 0.25em;}
        .loading-wrapper .loading-text { margin-top: 15px; font-weight: 600; color: #1b7ad8; font-size: 14px; }

        .table-installment-compare th { background: #f8f9fa; font-size: 13px; text-transform: uppercase; color: #555; vertical-align: middle;}
        .table-installment-compare td { vertical-align: middle !important; padding: 12px 10px; border: 1px solid #eee; }
        
        .th-sidebar-title { font-size: 15px; font-weight: bold; color: #333; margin-bottom: 12px; border-bottom: 1px solid #eee; padding-bottom: 8px; }
        .th-promo-selected { list-style: none; padding: 0; margin: 0; }
        .th-promo-selected li { display: flex; gap: 10px; font-size: 13px; color: #444; margin-bottom: 10px; line-height: 1.4; }
    </style>
@stop

@section('content')
<h1 class="sr-only">{{ ui('cart.installment_h1', 'Đăng ký trả góp sản phẩm') . (isset($laptop) ? ' - ' . $laptop->tr('name') : '') }}</h1>

@php
    // 1. NHẬN DỮ LIỆU TỪ URL (DO HÀM JS TRANG SẢN PHẨM TRUYỀN SANG)
    $promoId = request()->promotion_id;
    $noGiftVal = request()->no_gift_value;
    $comboIds = request()->combo_id ?? [];
    
    // 2. TÍNH TOÁN GIÁ CHỐT ĐỂ LÀM CĂN CỨ TRẢ GÓP
    $originalPrice = $config->price_promotion ?? $config->price;
    $basePrice = $originalPrice;
    $totalDiscount = 0;

    // Trừ tiền nếu khách chọn đổi quà lấy tiền mặt
    if ($noGiftVal == '300000') {
        $basePrice -= 300000;
        $totalDiscount += 300000;
    }

    // Trừ tiền khuyến mãi nếu có
    if ($promoId > 0 && $product && $product->promotion) {
        $selectedPromo = $product->promotion->where('id', $promoId)->first();
        if ($selectedPromo) {
            $promoAmt = $selectedPromo->price ?? 0;
            $basePrice -= $promoAmt;
            $totalDiscount += $promoAmt;
        }
    }
    $basePrice = max(0, $basePrice);

    // 3. GIẢI MÃ SẢN PHẨM MUA KÈM (UPSALE) ĐỂ HIỂN THỊ TRÊN TRANG TRẢ GÓP
    $selectedUpsaleItems = [];
    if (!empty($comboIds) && is_array($comboIds)) {
        $cleanComboIds = array_values(array_unique(array_filter(array_map('intval', $comboIds))));
        if (!empty($cleanComboIds)) {
            $applicableUpsales = \App\Model\Upsale::getUpsalesForProduct($product, $config->id)->keyBy('config_id');
            $comboCfgs = \App\Model\Config::with('color.product')->whereIn('id', $cleanComboIds)->get()->keyBy('id');
            foreach ($cleanComboIds as $cId) {
                $cCfg = $comboCfgs->get($cId);
                if ($cCfg && $cCfg->color && $cCfg->color->product) {
                    $cProd = $cCfg->color->product;
                    $up = $applicableUpsales->get($cId);
                    $cOrigin = $up ? (int) $up->origin_price : (int) ($cCfg->price_promotion ?: ($cCfg->price ?: $cProd->min_price));
                    $cDeal = $up ? (int) $up->calculated_upsale_price : $cOrigin;
                    $selectedUpsaleItems[] = [
                        'name'   => $cCfg->tr('name') ?: $cProd->tr('name'),
                        'image'  => $cProd->picture ?? 'default.png',
                        'origin' => $cOrigin,
                        'deal'   => $cDeal,
                        'saved'  => max(0, $cOrigin - $cDeal),
                    ];
                }
            }
        }
    }
@endphp

<div class="th-checkout-page">
    <div class="container">
        
        <form class="th-checkout-form" action="{{ route('laptop.installment.add', $config->id) }}" method="post" id="installmentForm">
            @csrf
            
            <input type="hidden" name="payment" value="Mua Trả góp">
            <input type="hidden" name="promotion_id" value="{{ $promoId }}">
            <input type="hidden" name="no_gift_value" value="{{ $noGiftVal }}">
            @foreach($comboIds as $cId)
                <input type="hidden" name="combo_id[]" value="{{ $cId }}">
            @endforeach

            <div class="th-checkout-grid">
                
                <div class="th-col-left">
                    
                    <div class="th-card">
                        <div class="th-card-header">
                            <h2>{{ ui('cart.installment_product_title', 'Sản phẩm đăng ký trả góp') }}</h2>
                        </div>
                        <div class="th-cart-item" style="border: none; padding: 0; margin: 0;">
                            <div class="item-img" style="width: 100px; flex-shrink: 0; border: 1px solid #eee; border-radius: 8px; padding: 5px;">
                                <img loading="lazy" src="/upload/{{ $product->picture }}" alt="{{ $product->tr('name') }}" style="width: 100%;">
                            </div>
                            <div class="item-info" style="flex: 1; padding: 0 15px;">
                                <div class="item-name" style="font-size: 16px; font-weight: 600; color: #333; margin-bottom: 5px;">
                                    {{ $product->tr('name') }}
                                </div>
                                <div class="item-meta" style="margin-bottom: 8px;">
                                    <span style="font-size: 13px; color: #555;">{{ ui('product.configuration', 'Cấu hình') }}: <strong>{{ $config->tr('name') }}</strong></span><br>
                                    <span class="color-dot" style="background: {{ $config->color->code ?? '#ccc' }}; display: inline-block; width: 12px; height: 12px; border-radius: 50%; border: 1px solid #ddd; margin-top: 5px;"></span>
                                    <span style="font-size: 13px; color: #666;">{{ $config->color ? $config->color->tr('name') : '' }}</span>
                                </div>
                                <div class="item-price-wrap" style="display: flex; align-items: baseline; gap: 10px;">
                                    <span class="price-current" style="font-size: 18px; font-weight: bold; color: #d70018;">{{ number_format($basePrice, 0, ',', '.') }}₫</span>
                                    @if($totalDiscount > 0)
                                        <span class="price-old" style="font-size: 14px; color: #999; text-decoration: line-through;">{{ number_format($originalPrice, 0, ',', '.') }}₫</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        @if(!empty($selectedUpsaleItems))
                            <div style="margin-top: 14px; padding-top: 12px; border-top: 1px dashed #e2e8f0;">
                                <div style="font-size: 13px; font-weight: 700; color: #1b7ad8; margin-bottom: 8px;">
                                    <i class="fas fa-boxes mr-1"></i> {{ ui('cart.combo_items', 'Sản phẩm mua kèm ưu đãi:') }}
                                </div>
                                <div style="display: flex; flex-direction: column; gap: 8px;">
                                    @foreach($selectedUpsaleItems as $upItem)
                                        <div style="display: flex; align-items: center; gap: 10px; padding: 8px 10px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px;">
                                            <img loading="lazy" src="/upload/{{ $upItem['image'] }}" alt="{{ $upItem['name'] }}" style="width: 42px; height: 42px; object-fit: contain; background: #fff; border-radius: 4px; border: 1px solid #eee;">
                                            <div style="flex: 1; min-width: 0;">
                                                <div style="font-size: 13px; font-weight: 600; color: #1e293b;">{{ $upItem['name'] }}</div>
                                                <div style="display: flex; align-items: baseline; gap: 8px; margin-top: 2px;">
                                                    <span style="font-size: 13px; font-weight: 700; color: #d70018;">{{ number_format($upItem['deal'], 0, ',', '.') }}₫</span>
                                                    @if($upItem['origin'] > $upItem['deal'])
                                                        <span style="font-size: 11.5px; color: #94a3b8; text-decoration: line-through;">{{ number_format($upItem['origin'], 0, ',', '.') }}₫</span>
                                                    @endif
                                                    @if($upItem['saved'] > 0)
                                                        <span style="background: #fee2e2; color: #dc2626; font-size: 10.5px; font-weight: 700; padding: 1px 6px; border-radius: 4px;">-{{ number_format($upItem['saved'], 0, ',', '.') }}₫</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="th-card" style="position: relative; min-height: 350px;">
                        <div class="th-card-header">
                            <h2>{{ ui('cart.installment_choose_plan', 'Chọn gói trả góp tối ưu') }}</h2>
                        </div>

                        <div id="init-loader" class="loading-wrapper">
                            <div class="spinner-border" role="status"></div>
                            <div class="loading-text">{{ ui('cart.installment_init_loading', 'Đang khởi tạo các gói trả góp...') }}</div>
                        </div>

                        <div id="installment-entire-block" style="display: none;">
                            <p style="font-size: 14px; font-weight: 600; color: #333; margin-bottom: 10px;">{{ ui('cart.installment_choose_months', '1. Chọn số tháng trả góp:') }}</p>
                            <div class="row no-gutters mb-4" style="margin: 0 -5px;">
                                @foreach([4, 6, 9, 12] as $m)
                                <div class="col-3" style="padding: 0 5px;">
                                    <label class="month-block mb-0">
                                        <input type="radio" name="month" value="{{ $m }}" {{ $m == 6 ? 'checked' : '' }} onchange="updateInstallmentTable()">
                                        <div class="block-content">
                                            <span class="number">{{ $m }}</span>
                                            <span class="text">{{ ui('cart.installment_months_unit', 'tháng') }}</span>
                                        </div>
                                    </label>
                                </div>
                                @endforeach
                            </div>

                            <p style="font-size: 14px; font-weight: 600; color: #333; margin-bottom: 10px;">{{ ui('cart.installment_choose_prepay', '2. Chọn số tiền trả trước:') }}</p>
                            <select class="th-input mb-4" id="percent" name="prepay_percent" onchange="updateInstallmentTable()" style="font-weight: bold; color: #1b7ad8;">
                                @for ($i = 0; $i <= 70; $i += 10)
                                    <option value="{{ $i }}" {{ $i == 30 ? 'selected' : '' }}>{{ ui('cart.installment_prepay', 'Trả trước') }} {{ $i }}%</option>
                                @endfor
                            </select>

                            <div class="table-installment-container" style="position: relative;">
                                <div id="table-loader" style="display: none; position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(255,255,255,0.85); z-index: 5; border-radius: 8px;">
                                    <div class="d-flex flex-column justify-content-center align-items-center h-100">
                                        <div class="spinner-border spinner-border-sm text-primary" style="width: 1.5rem; height: 1.5rem;" role="status"></div>
                                        <div class="mt-2" style="font-size: 13px; color: #1b7ad8; font-weight: 600;">{{ ui('cart.installment_recalculating', 'Đang tính toán lại...') }}</div>
                                    </div>
                                </div>

                                <div id="installment-data-table" class="table-responsive" style="border: 1px solid #eee; border-radius: 8px;">
                                    <table class="table table-bordered table-installment-compare mb-0 text-center">
                                        <thead>
                                            <tr>
                                                <th class="text-left" style="vertical-align: middle;">{{ ui('cart.installment_params', 'Thông số') }}</th>
                                                <th style="vertical-align: middle; cursor: pointer;" onclick="document.getElementById('provider-home').checked = true;">
                                                    <div class="custom-control custom-radio d-inline-flex align-items-center">
                                                        <input type="radio" id="provider-home" name="finance_provider" value="Home Credit" class="custom-control-input" checked>
                                                        <label class="custom-control-label" for="provider-home" style="cursor: pointer;">
                                                            <img loading="lazy" src="/templates/laptopre/assets/images/home-credit.png" height="22" class="ml-1" alt="Home Credit">
                                                        </label>
                                                    </div>
                                                </th>
                                                <th style="vertical-align: middle; cursor: pointer;" onclick="document.getElementById('provider-fe').checked = true;">
                                                    <div class="custom-control custom-radio d-inline-flex align-items-center">
                                                        <input type="radio" id="provider-fe" name="finance_provider" value="FE Credit" class="custom-control-input">
                                                        <label class="custom-control-label" for="provider-fe" style="cursor: pointer;">
                                                            <img loading="lazy" src="/templates/laptopre/assets/images/fe-credit.png" height="22" class="ml-1" alt="FE Credit">
                                                        </label>
                                                    </div>
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td class="text-left text-muted small">{{ ui('cart.installment_prepay', 'Trả trước') }} (<span id="display-percent">30</span>%)</td>
                                                <td id="prepay-home" class="font-weight-bold text-primary">0₫</td>
                                                <td id="prepay-fe" class="font-weight-bold text-primary">0₫</td>
                                            </tr>
                                            <tr>
                                                <td class="text-left text-muted small">{{ ui('cart.installment_monthly', 'Góp mỗi tháng') }}</td>
                                                <td id="pay-eachMonth" class="font-weight-bold text-danger" style="font-size: 18px;">0₫</td>
                                                <td id="month-fe" class="font-weight-bold text-danger" style="font-size: 18px;">0₫</td>
                                            </tr>
                                            <tr>
                                                <td class="text-left text-muted small">{{ ui('cart.installment_loan_amount', 'Số tiền vay') }}</td>
                                                <td id="loan-home">0₫</td>
                                                <td id="loan-fe">0₫</td>
                                            </tr>
                                            <tr>
                                                <td class="text-left text-muted small">{{ ui('cart.installment_diff', 'Chênh lệch') }}</td>
                                                <td id="installment-percentage">0₫</td>
                                                <td id="diff-fe">0₫</td>
                                            </tr>
                                            <tr class="bg-light">
                                                <td class="text-left text-muted small">{{ ui('cart.installment_docs', 'Hồ sơ cần có') }}</td>
                                                <td class="small">ID Card</td>
                                                <td class="small">ID + Driver's License</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="th-card">
                        <div class="th-card-header">
                            <h2>{{ ui('cart.installment_user_info', 'Thông tin người duyệt hồ sơ') }}</h2>
                        </div>
                        <div class="th-delivery-methods mb-3">
                            <label class="th-radio-label" style="display: inline-flex; margin-right: 20px;">
                                <input type="radio" name="gender" value="Anh" checked><span>{{ ui('cart.gender_male', 'Anh') }}</span>
                            </label>
                            <label class="th-radio-label" style="display: inline-flex;">
                                <input type="radio" name="gender" value="Chị"><span>{{ ui('cart.gender_female', 'Chị') }}</span>
                            </label>
                        </div>
                        <div class="th-form-grid">
                            <div class="form-group full-width">
                                <input type="text" name="name" class="th-input" placeholder="{{ ui('cart.full_name_required', 'Họ và tên (*)') }}" value="{{ old('name') }}" required>
                            </div>
                            <div class="form-group">
                                <input type="tel" name="phone_number" class="th-input" placeholder="{{ ui('cart.phone_required', 'Số điện thoại (*)') }}" value="{{ old('phone_number') }}" required>
                            </div>
                            <div class="form-group">
                                <input type="email" name="email" class="th-input" placeholder="{{ ui('cart.email_optional', 'Email (Không bắt buộc)') }}" value="{{ old('email') }}">
                            </div>
                        </div>
                    </div>

                    <div class="th-card">
                        <div class="th-card-header">
                            <h2>{{ ui('cart.delivery_method', 'Hình thức nhận hàng') }}</h2>
                        </div>
                        <div class="th-delivery-methods">
                            <label class="th-radio-label">
                                <input type="radio" name="delivery_type" value="giao-hang" checked onclick="toggleDelivery('giao-hang')">
                                <span>{{ ui('cart.home_delivery', 'Giao hàng tận nơi') }}</span>
                            </label>
                            <label class="th-radio-label">
                                <input type="radio" name="delivery_type" value="sieu-thi" onclick="toggleDelivery('sieu-thi')">
                                <span>{{ ui('cart.store_pickup', 'Nhận tại cửa hàng') }}</span>
                            </label>
                        </div>
                        
                        <div id="delivery-address-form" class="th-form-grid mt-3">
                            <div class="form-group">
                                <select name="city_id" class="th-input" onchange="getDistrict(this)">
                                    <option value="0" selected disabled>{{ ui('cart.select_city', 'Chọn Tỉnh/Thành phố') }}</option>
                                    @foreach ($listCity as $city)
                                        <option value="{{ $city->id }}">{{ $city->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <select name="district_id" id="list_district" class="th-input" onchange="getWard(this)">
                                    <option value="0" selected disabled>{{ ui('cart.select_district', 'Chọn Quận/Huyện') }}</option>
                                </select>
                            </div>
                            <input type="text" name="address" class="th-input full-width" placeholder="{{ ui('cart.address_placeholder', 'Số nhà, tên đường') }}">
                        </div>

                        <div id="store-pickup-form" class="mt-3" style="display: none;">
                            <p style="font-size: 14px; font-weight: 600; margin-bottom: 10px;">{{ ui('cart.select_branch', 'Chọn siêu thị nhận hàng:') }}</p>
                            <div class="th-store-list">
                                @php $branches = App\Model\BranchMarket::all(); @endphp
                                @foreach($branches as $key => $branch)
                                    <label class="th-store-item">
                                        <input type="radio" name="branch_id" value="{{ $branch->id }}" {{ $key == 0 ? 'checked' : '' }}>
                                        <div class="store-info"><strong>{{ $branch->tr('name') }}</strong></div>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="th-card">
                        <div class="th-invoice-header">
                            <h3 class="th-card-title m-0">{{ ui('cart.vat_invoice', 'Xuất hóa đơn điện tử') }}</h3>
                            <label class="theme-switch">
                                <input type="checkbox" id="invoiceToggle">
                                <span class="slider round"></span>
                            </label>
                        </div>
                        <div id="invoice-form" class="th-form-grid mt-3" style="display: none;">
                            <input type="text" name="tax_code" class="th-input full-width" placeholder="{{ ui('cart.tax_code_placeholder', 'Mã số thuế') }}">
                            <input type="text" name="company_name" class="th-input full-width" placeholder="{{ ui('cart.company_name_placeholder', 'Tên công ty/cá nhân') }}">
                            <input type="text" name="company_address" class="th-input full-width" placeholder="{{ ui('cart.company_address_placeholder', 'Địa chỉ công ty/cá nhân') }}">
                            <input type="text" name="maquanhe" class="th-input full-width" placeholder="{{ ui('cart.budget_code_placeholder', 'Mã quan hệ ngân sách') }}">
                        </div>
                    </div>
                </div>

                <div class="th-col-right">
                    <div class="th-sidebar-wrap">
                        
                        <div class="th-card">
                            <h4 class="th-sidebar-title">Ưu đãi / Khuyến mãi áp dụng:</h4>
                            <ul class="th-promo-selected">
                                @php $hasPromo = false; @endphp
                                @if($promoId > 0 && $product->promotion)
                                    @php $promoObj = $product->promotion->where('id', $promoId)->first(); @endphp
                                    @if($promoObj)
                                        @php $hasPromo = true; @endphp
                                        <li><i class="fas fa-check-circle text-success mt-1"></i> <div>{{ $promoObj->name }}</div></li>
                                    @endif
                                @endif
                                
                                @if(count($comboIds) > 0)
                                    @php $hasPromo = true; @endphp
                                    @foreach($comboIds as $cId)
                                        @php $combo = App\Model\Product::find($cId); @endphp
                                        @if($combo)
                                            <li><i class="fas fa-boxes text-primary mt-1"></i> <div>Mua kèm: <strong>{{ $combo->name }}</strong> (Giá ưu đãi)</div></li>
                                        @endif
                                    @endforeach
                                @endif

                                @if(!$hasPromo)
                                    <li class="text-muted" style="font-style: italic;">Không có khuyến mãi nào được chọn.</li>
                                @endif
                            </ul>
                        </div>

                        <div class="th-card">
                            <h4 class="th-sidebar-title">Quà tặng kèm theo</h4>
                            <div class="th-gift-grid mb-3">
                                @if(empty($noGiftVal) && $product->gift->count() > 0)
                                    @foreach($product->gift as $gift)
                                        <div class="gift-item mb-2" style="display: flex; align-items: center; gap: 10px; font-size: 13px;">
                                            <img alt="{{ $gift->name ?? 'Quà tặng' }}" loading="lazy" src="/upload/{{ $gift->icon ?? 'default.png' }}" style="width: 25px;">
                                            <span>{{ $gift->name }}</span>
                                        </div>
                                    @endforeach
                                @elseif($noGiftVal)
                                    <div class="p-2 rounded" style="background: #fff4f4; border: 1px dashed #d70018;">
                                        <i class="fas fa-gift text-danger"></i> 
                                        <span class="small font-weight-bold ml-1">Đã đổi quà lấy: 
                                            {{ $noGiftVal == '300000' ? 'Trừ thẳng 300.000₫' : ($noGiftVal == 'phu_kien' ? 'Voucher Phụ kiện 20%' : 'Giảm 50% RAM/SSD') }}
                                        </span>
                                    </div>
                                @else
                                    <div class="text-muted small">Không có quà tặng hiện vật.</div>
                                @endif
                            </div>
                        </div>

                        <div class="th-card th-order-summary">
                            <div class="summary-note mb-3">
                                <i class="fas fa-info-circle"></i> Vui lòng mang CCCD gắn chip đến cửa hàng để hoàn tất hồ sơ.
                            </div>
                            
                            <label class="th-checkbox-label mb-3">
                                <input type="checkbox" name="agree_terms" required checked>
                                <span class="small">Tôi đồng ý với điều khoản dịch vụ của Thanh Hương Technology.</span>
                            </label>

                            <button type="submit" class="btn-submit-order" style="width: 100%;" onclick="this.disabled=true; this.innerHTML='<i class=\'fas fa-spinner fa-spin\'></i> ...'; this.form.submit();">
                                {{ mb_strtoupper(ui('cart.installment_submit', 'Đặt mua trả góp')) }}
                            </button>
                            <div class="text-center mt-2 small text-muted">* Nhân viên sẽ liên hệ tư vấn trong 15 phút.</div>
                        </div>

                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
@stop

@section('footer')
<script>
    let isFirstLoad = true;
    const basePrice = {{ $basePrice }}; // GIÁ ĐÃ TRỪ HẾT CÁC ƯU ĐÃI

    function toggleDelivery(type) {
        if(type === 'giao-hang') {
            $('#store-pickup-form').hide(); $('#delivery-address-form').fadeIn();
        } else {
            $('#delivery-address-form').hide(); $('#store-pickup-form').fadeIn();
        }
    }

    document.getElementById('invoiceToggle').addEventListener('change', function() {
        if(this.checked) $('#invoice-form').slideDown(); else $('#invoice-form').slideUp();
    });

    function updateInstallmentTable() {
        const month = $('input[name="month"]:checked').val();
        const percent = $('#percent').val();
        $('#display-percent').text(percent);

        if (!isFirstLoad) {
            $('#installment-data-table').css('opacity', '0.4');
            $('#table-loader').fadeIn(150);
        }

        $.ajax({
            url: "{{ route('laptop.installment.getInstallmentPercentage') }}",
            type: 'POST',
            data: { _token: '{{ csrf_token() }}', month: month, price: basePrice, percentagePrepay: percent },
            success: function(data) {
                setTimeout(function() {
                    $('#prepay-home, #prepay-fe').html(data[2] + '₫');
                    $('#pay-eachMonth, #month-fe').html(data[3] + '₫');
                    $('#total-home, #total-fe').html(data[0] + '₫');
                    $('#installment-percentage, #diff-fe').html(data[1] + '₫');
                    
                    const prepayVal = parseInt(data[2].replace(/\./g, ''));
                    const loan = (basePrice - prepayVal).toLocaleString('vi-VN');
                    $('#loan-home, #loan-fe').html(loan + '₫');

                    if (isFirstLoad) {
                        $('#init-loader').hide();
                        $('#installment-entire-block').fadeIn(400);
                        isFirstLoad = false;
                    } else {
                        $('#table-loader').hide();
                        $('#installment-data-table').css('opacity', '1');
                    }
                }, 300);
            }
        });
    }

    function getDistrict(el) { $.get("{{ route('installment.getdistrict') }}", { idCity: el.value }, function(d) { $('#list_district').html(d); }); }
    function getWard(el) { $.get("{{ route('installment.getWard') }}", { idDistrict: el.value }, function(d) { if(d) $('#list_ward').html(d); }); }

    $(document).ready(function() { updateInstallmentTable(); });
</script>
@stop