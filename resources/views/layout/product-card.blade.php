@php
    $cardColor = $cardColor ?? ($product->color->where('active', 1)->first() ?? $product->color->first());
    $cardConfig = $activeConfig ?? ($cardColor ? ($cardColor->config->where('active', 1)->first() ?? $cardColor->config->first()) : null);

    $price = (float) ($cardPrice ?? ($product->calc_price ?? ($cardConfig->price ?? 0)));
    $proPrice = (float) ($cardProPrice ?? ($product->calc_price_promotion ?? ($cardConfig->price_promotion ?? 0)));
    if ($proPrice <= 0 && $price > 0) {
        $proPrice = $price;
    }
    if ($price < $proPrice) {
        $price = $proPrice;
    }

    $giftCnt = ($product->gift && method_exists($product->gift, 'count')) ? $product->gift->count() : 0;
    $promoCnt = ($product->promotion && method_exists($product->promotion, 'count')) ? $product->promotion->count() : 0;
    $cfgCnt = (int) ($countConfig ?? ($cardColor && $cardColor->config ? $cardColor->config->count() : 0));
    $eventText = method_exists($product, 'tr') ? trim((string) $product->tr('event')) : trim((string) ($product->event ?? ''));

    // Tính mức giảm & giá hiển thị đồng bộ 100% với trang chi tiết (MerchantPricing: good_price + Promotion thực tế + NoGift)
    // Không cộng/đè bằng cột cũ price_hssv gây lệch so với trang detail.
    $mpPricing = $cardConfig ? \App\Support\MerchantPricing::calculate($cardConfig, $product) : null;
    if ($mpPricing !== null && isset($mpPricing['promo_count'])) {
        $promoCnt = (int) $mpPricing['promo_count'];
    }
    $mpDiscount = (float) ($mpPricing['total_discount'] ?? 0);
    $b2sDiscountVal = isset($b2sDiscount) ? (float) $b2sDiscount : $mpDiscount;
    $allowHssv = !isset($showHssv) ? true : (bool) $showHssv;
    $showHssvTag = $allowHssv && $b2sDiscountVal > 0 && $proPrice > $b2sDiscountVal;
    $hssvFinal = $showHssvTag ? max(0, $proPrice - $b2sDiscountVal) : 0;
    $finalPrice = $showHssvTag ? $hssvFinal : $proPrice;

    // Mức giảm & % giảm tính trên chênh lệch thực tế từ giá gốc ($price) xuống giá bán cuối ($finalPrice)
    $discountAmount = max(0, $price - $finalPrice);
    $discountPercent = ($price > 0 && $discountAmount > 0) ? (int) round(($discountAmount / $price) * 100) : 0;
    $hasStrike = $proPrice > 0 && $price > $finalPrice;

    $prodType = $product->type ?: 'laptop';
    $fallbackCardImg = ($prodType === 'may-ban')
        ? '/templates/laptopre/assets/images/default-pc.jpg'
        : '/templates/laptopre/assets/images/default-laptop.jpg';
    $targetSlug = ($cardConfig && !empty($cardConfig->slug)) ? $cardConfig->slug : $product->slug;
    $detailUrl = $cardUrl ?? locale_url(route('laptop.laptop.detail', [$prodType, $targetSlug], false));
    $imgFile = ltrim((string) ($cardImage ?? ($product->resize_picture ?: $product->picture)), '/');
    if (strpos($imgFile, 'upload/') === 0) {
        $imgFile = substr($imgFile, 7);
    }
    if (strpos($imgFile, 'resize/') === 0) {
        $imgFile = substr($imgFile, 7);
    }
    $imgSrc = $fallbackCardImg;
    if ($imgFile !== '') {
        if (!isset($GLOBALS['__thResizeThumbCache'])) {
            $GLOBALS['__thResizeThumbCache'] = [];
        }
        if (!array_key_exists($imgFile, $GLOBALS['__thResizeThumbCache'])) {
            $resizeAbs = public_path('upload/resize/' . $imgFile);
            $origAbs = public_path('upload/' . $imgFile);
            $hasValidResize = is_file($resizeAbs) && (@filesize($resizeAbs) >= 12288 || !is_file($origAbs) || @filesize($origAbs) <= @filesize($resizeAbs));
            $GLOBALS['__thResizeThumbCache'][$imgFile] = $hasValidResize;
        }
        $imgSrc = $GLOBALS['__thResizeThumbCache'][$imgFile] ? ('/upload/resize/' . $imgFile) : ('/upload/' . $imgFile);
    }
    $giftImage = $giftImage ?? ($cardConfig->gift_image ?? null);
    $isTgddCard = !empty($tgddCompact);

    // Frame khuyến mãi động theo mã SKU cấu hình (quản lý trong Admin -> Frame & Badge Sản phẩm)
    $promoOverlay = \App\Support\ProductOverlayResolver::match($product, $cardConfig);
    $promoFrameUrl = $promoOverlay ? $promoOverlay->normalizedFrameUrl() : '';

    $prodTitle = method_exists($product, 'tr') ? $product->tr('name') : $product->name;
    $currencyUnit = ui('common.currency_unit', '₫');

    $specsList = [];
    $normTitle = mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $prodTitle)), 'UTF-8');
    $seenSpecs = [];
    for ($si = 1; $si <= 5; $si++) {
        $field = 'config_public_' . $si;
        $val = method_exists($product, 'tr') ? trim((string) $product->tr($field)) : trim((string) ($product->$field ?? ''));
        if ($val === '') {
            continue;
        }
        $normSpec = mb_strtolower(preg_replace('/\s+/u', ' ', $val), 'UTF-8');
        if ($normSpec === $normTitle || isset($seenSpecs[$normSpec])) {
            continue;
        }
        $seenSpecs[$normSpec] = true;
        $specsList[] = $val;
    }
@endphp

<div class="product-card {{ $extraClasses ?? '' }} {{ $promoFrameUrl !== '' ? 'th-promo-frame-card' : '' }} {{ !empty($isFlashSale) ? 'flash-sale-card' : '' }} {{ $isTgddCard ? 'th-tgdd-card' : '' }}"{!! !empty($dataAttrsHtml) ? ' ' . $dataAttrsHtml : '' !!}>
    @if(!empty($isFlashSale))
        <div class="hot-ribbon">Hot</div>
    @endif

    <a href="{{ $detailUrl }}" class="product-image-wrapper">
        @if($isTgddCard && $eventText !== '')
            <span class="th-tgdd-top-event" title="{{ $eventText }}">{{ \Illuminate\Support\Str::limit($eventText, 24) }}</span>
        @endif
        <img src="{{ $imgSrc }}" onerror="this.onerror=null;this.src='{{ $fallbackCardImg }}';" alt="{{ $prodTitle }}" class="product-card-img" width="260" height="200" loading="lazy" decoding="async">
        @if($promoFrameUrl !== '')
            <img src="{{ $promoFrameUrl }}" alt="" class="th-promo-frame-overlay" aria-hidden="true" loading="lazy" decoding="async">
        @elseif(!empty($giftImage))
            <img loading="lazy" decoding="async" width="42" height="42" src="{{ $giftImage }}" alt="{{ ui('common.gift', 'Quà tặng') }}" style="position: absolute; bottom: 6px; right: 6px; max-width: 42px; max-height: 42px; z-index: 2; pointer-events: none;">
        @endif
        @if(!$isTgddCard && $promoFrameUrl === '')
        <div class="product-badges">
            @if($eventText !== '')
                <span class="product-badge badge-danger">{{ $eventText }}</span>
            @endif
            <span class="product-badge badge-category">{{ ui('common.installment_0', 'Trả góp 0%') }}</span>
            @if($discountAmount > 0)
                <span class="product-badge badge-orange">{{ ui('product.discount_off', 'Giảm') }} {{ number_format($discountAmount, 0, ',', '.') }}{{ $currencyUnit }}</span>
            @endif
        </div>
        @endif
    </a>

    <div class="product-details">
        <div class="th-tgdd-tagrow">
            <span class="th-tgdd-chip is-installment">{{ ui('common.installment_0', 'Trả góp 0%') }}</span>
            @if($isTgddCard)
                @if($discountPercent > 0)
                    <span class="th-tgdd-chip is-discount">{{ ui('product.discount_off', 'Giảm') }} {{ $discountPercent }}%</span>
                @elseif($discountAmount > 0)
                    <span class="th-tgdd-chip is-discount">-{{ number_format(round($discountAmount / 1000)) }}K</span>
                @endif
            @endif
        </div>
        <h3 class="product-name">
            <a href="{{ $detailUrl }}">{{ $prodTitle }}</a>
        </h3>

        @if((int) ($product->status ?? 1) !== 1 || !empty($showInStock))
            <div class="th-pcard-stock">
                @if ((int) ($product->status ?? 1) === 1)
                    <span class="status-pill in-stock"><i class="fas fa-check-circle"></i> {{ ui('common.in_stock', 'Còn hàng') }}</span>
                @elseif ((int) $product->status === 0)
                    <span class="status-pill out-of-stock"><i class="fas fa-times-circle"></i> {{ ui('common.out_of_stock', 'Hết hàng') }}</span>
                @elseif ((int) $product->status === 2)
                    <span class="status-pill coming-soon"><i class="fas fa-truck"></i> {{ ui('product.coming_soon', 'Hàng sắp về') }}</span>
                @elseif ((int) $product->status === 3)
                    <span class="status-pill call-us"><i class="fas fa-phone-alt"></i> {{ ui('product.call_us', 'Vui lòng gọi') }}</span>
                @elseif ((int) $product->status === 4)
                    <span class="status-pill temp-out-of-stock"><i class="fas fa-hourglass-half"></i> {{ ui('product.temp_out_of_stock', 'Tạm hết hàng') }}</span>
                @endif
            </div>
        @endif

        @if(!empty($specsList))
            <div class="product-specs">
                @foreach(array_slice($specsList, 0, $isTgddCard ? 4 : 3) as $specVal)
                    <span class="spec-badge">{{ $specVal }}</span>
                @endforeach
            </div>
        @endif

        @if($giftCnt > 0 || $promoCnt > 0 || $cfgCnt > 1)
            <div class="product-promotions">
                @if($giftCnt > 0)
                    <div class="promo-badge"><i class="fas fa-gift"></i><span>{{ $giftCnt }} <span class="badge">{{ mb_strtolower(ui('common.gift', 'quà tặng'), 'UTF-8') }}</span></span></div>
                @endif
                @if($promoCnt > 0)
                    <div class="promo-badge"><i class="fas fa-bullhorn"></i><span>{{ $promoCnt }} <span class="badge">{{ mb_strtolower(ui('common.promotion', 'khuyến mãi'), 'UTF-8') }}</span></span></div>
                @endif
                @if($cfgCnt > 1)
                    <div class="promo-badge"><i class="fas fa-layer-group"></i><span>{{ $cfgCnt }} <span class="badge">{{ mb_strtolower(ui('common.configs_count', 'cấu hình'), 'UTF-8') }}</span></span></div>
                @endif
            </div>
        @endif

        {{-- Đã gỡ nhãn "Trợ giá xxx.xxxđ" toàn site theo yêu cầu, vẫn giữ nguyên giá sau trừ mã giảm giá ($finalPrice) --}}

        <div class="product-price th-tgdd-price">
            @if($proPrice > 0)
                <span class="th-pcard-final-price">{{ number_format($finalPrice, 0, ',', '.') }}{{ $currencyUnit }}</span>
                @if($hasStrike)
                    <span class="th-tgdd-oldrow">
                        <span class="price-current is-strike">{{ number_format($price, 0, ',', '.') }}{{ $currencyUnit }}</span>
                        @if($discountPercent > 0)<span class="th-tgdd-pct">-{{ $discountPercent }}%</span>@endif
                    </span>
                @endif
            @else
                <span class="price-current">{{ ui('common.contact_price', 'Liên hệ') }}</span>
            @endif
        </div>

        @if((int) ($product->count_review ?? 0) > 0)
            <div class="product-rating">
                <i class="fa fa-star"></i>
                <span>{{ number_format((float) ($product->point_review ?? 5), 1) }} ({{ (int) $product->count_review }})</span>
            </div>
        @endif

        @if(!empty($xmasGroup))
            <div class="th-xmas-card-pill {{ $xmasGroup === 'g1' ? 'is-g1' : 'is-g2' }}">
                @if($xmasGroup === 'g1')
                    <i class="fas fa-snowflake" aria-hidden="true"></i>
                    <span>{{ (function_exists('current_locale') && current_locale() === 'en') ? '1,000,000₫ Off' : 'Giảm 1.000.000₫' }}</span>
                @else
                    <i class="fas fa-gift" aria-hidden="true"></i>
                    <span>{{ (function_exists('current_locale') && current_locale() === 'en') ? '5% · Max 500K' : 'Giảm 5% · 500K' }}</span>
                @endif
            </div>
        @endif

        @if(!empty($isFlashSale))
            @php
                $fsInv = (int) ($cardConfig->sl_inventory ?? 0);
                $fsIsEn = (function_exists('current_locale') && current_locale() === 'en');
                if ($fsInv >= 1 && $fsInv <= 3) {
                    $fsTotal = $fsInv + 3;
                    $fsPct   = (int) round((($fsTotal - $fsInv) / $fsTotal) * 100);
                    $fsLabel = $fsIsEn ? "Almost gone · {$fsInv}/{$fsTotal} left" : "Sắp hết · Còn {$fsInv}/{$fsTotal} suất";
                    $fsUrgent = true;
                } elseif ($fsInv >= 4 && $fsInv <= 12) {
                    $fsTotal = $fsInv + 4;
                    $fsPct   = (int) round((($fsTotal - $fsInv) / $fsTotal) * 100);
                    $fsLabel = $fsIsEn ? "Only {$fsInv}/{$fsTotal} slots left" : "Còn {$fsInv}/{$fsTotal} suất";
                    $fsUrgent = false;
                } else {
                    $fsPct   = 32;
                    $fsLabel = $fsIsEn ? 'Just opened · Hot deal' : 'Vừa mở bán · Giá sốc';
                    $fsUrgent = false;
                }
            @endphp
            <div class="th-fs-stock-bar {{ $fsUrgent ? 'is-urgent' : '' }}" aria-label="{{ $fsLabel }}">
                <span class="th-fs-stock-fill" style="width: {{ max(24, min(88, $fsPct)) }}%;"></span>
                <span class="th-fs-stock-txt">
                    <i class="fas fa-fire" aria-hidden="true"></i> {{ $fsLabel }}
                </span>
            </div>
        @endif
    </div>
</div>
