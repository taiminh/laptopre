@extends('templates.laptop.master')
@push('preload')
    <link rel="preload" as="image"
          href="/templates/laptopre/assets/images/banners/fs-hero-mobile.jpg?v=18"
          media="(max-width: 767.98px)"
          fetchpriority="high">
    <link rel="preload" as="image"
          href="/templates/laptopre/assets/images/banners/fs-hero-desktop.jpg?v=17"
          media="(min-width: 768px)"
          fetchpriority="high">
@endpush

@section('header')
    <title>{{ $isEn ? 'Flash Sale Hot Deals Up To 50%++ - Thanh Huong Technology' : 'Flash Sale Giá Sốc · Săn Deal Giờ Vàng Giảm Đến 50%++ - Thanh Hương Technology' }}</title>
    <meta name="description" content="{{ $isEn ? 'Shop daily Flash Sale golden-hour tech deals on Laptops, Desktop PCs, Monitors & Accessories with official warranty at Thanh Huong Technology.' : 'Chuyên trang Săn Flash Sale Giờ Vàng mỗi ngày tại Thanh Hương Technology: Laptop Mới, PC Máy bàn, Màn hình & Phụ kiện giảm sâu đến 50%++, giữ suất online 2H, giao nhanh.' }}" />

    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/trangchu.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/flashsale.css') }}">
@endsection

@section('content')
@php
    $brandDisplayNames = [
        'asus'              => 'ASUS',
        'lenovo'            => 'Lenovo',
        'dell'              => 'Dell',
        'hp'                => 'HP',
        'acer'              => 'Acer',
        'msi'               => 'MSI',
        'gigabyte'          => 'Gigabyte',
        'macbook'           => 'MacBook',
        'microsoft-surface' => 'Surface',
        'lg-gram'           => 'LG Gram',
    ];
    $brandLogoBySlug = [];
    foreach (($brands ?? collect()) as $bRow) {
        $bs = strtolower(trim((string) ($bRow->slug ?? '')));
        if ($bs === '' || strpos($bs, 'gaming') !== false) {
            continue;
        }
        $resolvedLogo = function_exists('th_brand_chip_logo')
            ? th_brand_chip_logo($bRow, $brands)
            : ('/upload/' . ltrim((string) ($bRow->image_logo ?? ''), '/'));
        if (!empty($resolvedLogo)) {
            $brandLogoBySlug[$bs] = $resolvedLogo;
        }
    }
    $activeBrandKeys = array_values(array_filter(array_keys($presentBrandSlugs ?? []), function ($k) {
        return strpos((string) $k, 'gaming') === false;
    }));
    $brandPriority = ['asus', 'lenovo', 'dell', 'hp', 'msi', 'acer', 'gigabyte', 'macbook'];
    usort($activeBrandKeys, function ($a, $b) use ($brandPriority) {
        $pa = array_search($a, $brandPriority, true);
        $pb = array_search($b, $brandPriority, true);
        $pa = ($pa === false) ? 99 : $pa;
        $pb = ($pb === false) ? 99 : $pb;
        return $pa <=> $pb;
    });
@endphp

<div class="fs-page-wrap th-home-tgdd">
    <h1 class="sr-only">{{ $isEn ? 'Flash Sale Hot Deals - Thanh Huong Technology' : 'Flash Sale Giá Sốc - Thanh Hương Technology' }}</h1>

    {{-- 1. FULL-BLEED TGDĐ-STYLE #48A3F6 -> #F4F7FB 3D HERO BANNER + LIVE ZOOM-IN/OUT FLOATING BADGES --}}
    <section class="fs-hero-bleed" aria-label="Flash Sale Hero">
        <div class="fs-hero-bleed-media">
            <picture>
                <source media="(max-width: 767.98px)" srcset="/templates/laptopre/assets/images/banners/fs-hero-mobile.jpg?v=18" width="1138" height="484">
                <img src="/templates/laptopre/assets/images/banners/fs-hero-desktop.jpg?v=17"
                     alt="{{ $isEn ? 'Thanh Huong Technology Flash Sale Hot Deals up to 50% off' : 'Flash Sale Giá Sốc - Săn Deal Giờ Vàng Giảm Đến 50%++ - Thanh Hương Technology' }}"
                     width="1350" height="300" fetchpriority="high" decoding="sync">
            </picture>
            <div class="fs-hero-live-overlay" aria-hidden="true">
                <div class="fs-hero-live-inner">
                    <span class="fs-hero-float-pill is-timer-pill">
                        <span class="fs-hfp-ico"><i class="fas fa-stopwatch"></i></span>
                        <span>{{ $isEn ? 'GOLDEN HOUR LIVE' : 'GIỜ VÀNG ĐANG MỞ' }}</span>
                    </span>
                    <span class="fs-hero-float-pill is-deal-pill">
                        <span class="fs-hfp-ico"><i class="fas fa-gift"></i></span>
                        <span>{{ $isEn ? 'GIFT BUNDLE 1.4M₫' : 'QUÀ TẶNG ĐẾN 1.4TR' }}</span>
                    </span>
                </div>
            </div>
        </div>
    </section>

    <div class="container fs-main-container">
        {{-- 1B. DẢI 3 VÉ VOUCHER: VÀNG PHA TRẮNG (VOUCHER) · ĐỎ PHA TUYẾT TRẮNG (GIÁNG SINH) · XANH LAM PHA TRẮNG (THU CŨ & HSSV) --}}
        <section class="fs-voucher-strip" aria-label="{{ $isEn ? 'Featured Vouchers & Privileges' : 'Vé Voucher & Đặc Quyền Săn Sale' }}">
            <div class="fs-vt-card is-member">
                <svg class="fs-vt-deco" viewBox="0 0 360 130" fill="none" aria-hidden="true">
                    <circle cx="315" cy="22" r="46" fill="#FFFFFF" fill-opacity="0.16"/>
                    <circle cx="268" cy="18" r="14" fill="#FFFFFF" fill-opacity="0.18"/>
                    <path d="M0 108 C95 88, 200 126, 360 86 L360 130 L0 130 Z" fill="#FFFFFF" fill-opacity="0.20"/>
                    <path d="M242 26 L245 34 L253 37 L245 40 L242 48 L239 40 L231 37 L239 34 Z" fill="#FFFFFF" fill-opacity="0.55"/>
                    <path d="M332 66 L334 71 L339 73 L334 75 L332 80 L330 75 L325 73 L330 71 Z" fill="#FFFFFF" fill-opacity="0.50"/>
                </svg>
                <div class="fs-vt-body">
                    <span class="fs-vt-kicker"><i class="fas fa-ticket-alt" aria-hidden="true"></i> {{ $isEn ? 'Member Voucher' : 'Voucher Thành Viên' }}</span>
                    <strong class="fs-vt-val">100.000₫</strong>
                    <span class="fs-vt-cond">{{ $isEn ? 'For Laptop orders · 1-tap Zalo sign-in' : 'Mua Laptop từ 5 triệu · Đăng nhập Zalo tặng ngay' }}</span>
                </div>
                <div class="fs-vt-stub">
                    <button type="button" class="fs-vt-cta js-th-voucher-trigger">{{ $isEn ? 'Claim Now' : 'Nhận ngay' }}</button>
                </div>
            </div>

            <div class="fs-vt-card is-xmas">
                <svg class="fs-vt-deco" viewBox="0 0 360 130" fill="none" aria-hidden="true">
                    <path d="M0 104 C80 86, 175 124, 275 98 C312 88, 338 94, 360 84 L360 130 L0 130 Z" fill="#FFFFFF" fill-opacity="0.22"/>
                    <line x1="292" y1="0" x2="292" y2="24" stroke="#FFFFFF" stroke-opacity="0.55" stroke-width="1.5"/>
                    <circle cx="292" cy="33" r="10" fill="#FFFFFF" fill-opacity="0.28" stroke="#FFFFFF" stroke-opacity="0.65" stroke-width="1.4"/>
                    <line x1="326" y1="0" x2="326" y2="16" stroke="#FFFFFF" stroke-opacity="0.50" stroke-width="1.5"/>
                    <circle cx="326" cy="23" r="7.5" fill="#FFFFFF" fill-opacity="0.24" stroke="#FFFFFF" stroke-opacity="0.60" stroke-width="1.3"/>
                    <g stroke="#FFFFFF" stroke-opacity="0.48" stroke-width="1.6" stroke-linecap="round">
                        <line x1="248" y1="18" x2="248" y2="34"/><line x1="240" y1="26" x2="256" y2="26"/>
                        <line x1="242.5" y1="20.5" x2="253.5" y2="31.5"/><line x1="253.5" y1="20.5" x2="242.5" y2="31.5"/>
                    </g>
                    <circle cx="222" cy="44" r="2.5" fill="#FFFFFF" fill-opacity="0.55"/>
                    <circle cx="342" cy="56" r="3" fill="#FFFFFF" fill-opacity="0.45"/>
                </svg>
                <div class="fs-vt-body">
                    <span class="fs-vt-kicker"><i class="fas fa-snowflake" aria-hidden="true"></i> {{ $isEn ? 'Christmas Mega Deal' : 'Sale Giáng Sinh' }}</span>
                    <strong class="fs-vt-val">-1.000.000₫</strong>
                    <span class="fs-vt-cond">{{ $isEn ? 'Direct discount + Full Laptop gift bundle' : 'Trừ thẳng giá máy + Tặng trọn bộ quà Laptop' }}</span>
                </div>
                <div class="fs-vt-stub">
                    <a href="#fs-xmas-deals" class="fs-vt-cta js-fs-jump">{{ $isEn ? 'Shop Deals' : 'Săn ngay' }}</a>
                </div>
            </div>

            <div class="fs-vt-card is-hssv">
                <svg class="fs-vt-deco" viewBox="0 0 360 130" fill="none" aria-hidden="true">
                    <circle cx="322" cy="24" r="44" fill="#FFFFFF" fill-opacity="0.15"/>
                    <circle cx="272" cy="28" r="18" fill="#FFFFFF" fill-opacity="0.14"/>
                    <path d="M0 106 C105 90, 215 124, 360 88 L360 130 L0 130 Z" fill="#FFFFFF" fill-opacity="0.20"/>
                    <path d="M248 22 L251 29 L258 32 L251 35 L248 42 L245 35 L238 32 L245 29 Z" fill="#FFFFFF" fill-opacity="0.52"/>
                </svg>
                <div class="fs-vt-body">
                    <span class="fs-vt-kicker"><i class="fas fa-graduation-cap" aria-hidden="true"></i> {{ $isEn ? 'Trade-In & Student' : 'Thu Cũ & HSSV' }}</span>
                    <strong class="fs-vt-val">{{ $isEn ? 'Up to 5M₫' : 'Trợ Giá 5 Triệu' }}</strong>
                    <span class="fs-vt-cond">{{ $isEn ? 'Extra 600K Student off · 0% Installment' : 'Giảm thêm HSSV 600K · Trả góp 0% duyệt nhanh' }}</span>
                </div>
                <div class="fs-vt-stub">
                    <a href="{{ locale_url('/cau-hoi-thuong-gap/dac-quyen-tro-gia-danh-rieng-cho-hoc-sinh-sinh-vien-nganh-giao-duc') }}" class="fs-vt-cta">{{ $isEn ? 'Details' : 'Xem ngay' }}</a>
                </div>
            </div>
        </section>

        {{-- 2. THANH ĐIỀU HƯỚNG KỆ SALE STICKY TINH TẾ (FROSTED CAPSULE DOCK) --}}
        <div class="fs-sticky-nav-wrap" id="fsStickyNavWrap">
            <nav class="fs-sticky-nav" id="fsStickyNav" aria-label="{{ $isEn ? 'Flash sale sections' : 'Điều hướng nhanh các kệ Flash Sale' }}">
                <a href="#fs-golden-hour" class="fs-nav-pill is-tone-golden is-active">
                    <i class="fas fa-bolt fs-nav-i" aria-hidden="true"></i>
                    <span class="fs-nav-lbl">{{ $isEn ? 'Golden Hour' : 'Giờ Vàng Giá Sốc' }}</span>
                </a>

                <a href="#fs-laptop-hot" class="fs-nav-pill is-tone-laptop">
                    <i class="fas fa-laptop fs-nav-i" aria-hidden="true"></i>
                    <span class="fs-nav-lbl">{{ $isEn ? 'Laptop Sale Hot' : 'Laptop Sale Hot' }}</span>
                </a>

                <a href="#fs-pc-monitor" class="fs-nav-pill is-tone-pcmon">
                    <i class="fas fa-desktop fs-nav-i" aria-hidden="true"></i>
                    <span class="fs-nav-lbl">{{ $isEn ? 'PC & Monitors' : 'PC & Màn Hình' }}</span>
                </a>

                <a href="#fs-accessory" class="fs-nav-pill is-tone-acc">
                    <i class="fas fa-headphones-alt fs-nav-i" aria-hidden="true"></i>
                    <span class="fs-nav-lbl">{{ $isEn ? 'Accessories' : 'Phụ Kiện Giá Sốc' }}</span>
                </a>

                @if(isset($xmasDeals) && $xmasDeals->isNotEmpty())
                <a href="#fs-xmas-deals" class="fs-nav-pill is-xmas-pill">
                    <span class="fs-xmas-art-wrap" aria-hidden="true">
                        <svg class="fs-xmas-tree-svg" viewBox="0 0 28 28" width="18" height="18">
                            <polygon points="14,1.5 15.6,4.8 19.2,5.2 16.5,7.6 17.3,11 14,9.2 10.7,11 11.5,7.6 8.8,5.2 12.4,4.8" fill="#FACC15"/>
                            <polygon points="14,5.5 21,14 7,14" fill="#16A34A"/>
                            <polygon points="14,10 23,19.5 5,19.5" fill="#15803D"/>
                            <polygon points="14,14.5 24.8,24.2 3.2,24.2" fill="#166534"/>
                            <rect x="12" y="24" width="4" height="3.2" rx="0.8" fill="#92400E"/>
                            <circle cx="12" cy="13.2" r="1.4" fill="#EF4444"/>
                            <circle cx="17" cy="17.5" r="1.5" fill="#FDE047"/>
                            <circle cx="10" cy="21.5" r="1.5" fill="#F43F5E"/>
                            <circle cx="18.5" cy="22.2" r="1.3" fill="#38BDF8"/>
                        </svg>
                        <span class="fs-xmas-bell-ico"><i class="fas fa-bell"></i></span>
                    </span>
                    <span class="fs-nav-lbl">{{ $isEn ? 'Christmas Sale' : 'Sale Giáng Sinh' }}</span>
                </a>
                @endif
            </nav>
        </div>

        {{-- 3. STAGE 1: GIỜ VÀNG GIÁ SỐC (3D PODIUM CAPSULE TGDĐ + SÂN KHẤU ĐỎ SUNBURST RỰC RỠ) --}}
        @if(isset($goldenHourDeals) && $goldenHourDeals->isNotEmpty())
        <section id="fs-golden-hour" class="fs-tgdd-stage is-golden-stage" aria-labelledby="fs-golden-heading">
            <h2 id="fs-golden-heading" class="sr-only">{{ $isEn ? 'Golden Hour Flash Sale' : 'Giờ Vàng Giá Sốc' }}</h2>
            <div class="fs-podium-header">
                <picture>
                    <source media="(max-width: 767.98px)" srcset="/templates/laptopre/assets/images/banners/fs-stage-golden-mob.jpg?v=17" width="1344" height="280">
                    <img src="/templates/laptopre/assets/images/banners/fs-stage-golden.jpg?v=16"
                         alt="{{ $isEn ? 'Golden Hour Hot Deals up to 50% off' : 'Giờ Vàng Giá Sốc - Giảm Đến 50%++' }}"
                         width="1220" height="226" loading="eager" decoding="async">
                </picture>
            </div>
            <div class="fs-stage-body is-golden">
                <div class="fs-grid-5col fs-golden-grid">
                    @foreach($goldenHourDeals as $prod)
                    @php
                        $fc  = optional($prod->color)->first();
                        $cfg = $fc ? $fc->config->where('active', 1)->first() : null;
                        $cnt = $fc ? $fc->config->where('active', 1)->count() : 0;
                    @endphp
                    @if($cfg)
                        @include('layout.product-card', [
                            'product'      => $prod,
                            'cardColor'    => $fc,
                            'activeConfig' => $cfg,
                            'countConfig'  => $cnt,
                            'isFlashSale'  => true,
                            'tgddCompact'  => true,
                        ])
                    @endif
                    @endforeach
                </div>
            </div>
        </section>
        @endif

        {{-- 4. STAGE 2: LAPTOP SALE HOT (3D PODIUM CAPSULE TGDĐ + SÂN KHẤU VÀNG HOÀNG KIM) --}}
        @if(isset($laptopSaleItems) && $laptopSaleItems->isNotEmpty())
        <section id="fs-laptop-hot" class="fs-tgdd-stage is-laptop-stage" aria-labelledby="fs-laptop-heading">
            <h2 id="fs-laptop-heading" class="sr-only">Laptop Sale Hot</h2>
            <div class="fs-podium-header">
                <picture>
                    <source media="(max-width: 767.98px)" srcset="/templates/laptopre/assets/images/banners/fs-stage-laptop-mob.jpg?v=17" width="1344" height="280">
                    <img src="/templates/laptopre/assets/images/banners/fs-stage-laptop.jpg?v=16"
                         alt="Laptop Sale Hot - Giảm Đến 35%"
                         width="1220" height="226" loading="lazy" decoding="async">
                </picture>
            </div>
            <div class="fs-stage-body is-laptop" data-lazy-bg="1">
                <div class="fs-capsule-bar" data-fs-filter-bar="laptop" role="tablist" aria-label="{{ $isEn ? 'Filter laptops by brand' : 'Lọc Laptop theo thương hiệu' }}">
                    <button type="button" class="fs-capsule-pill is-active" data-fs-val="all" role="tab" aria-selected="true">
                        <span class="fs-pct-ico" aria-hidden="true">%</span>
                        <span>{{ $isEn ? 'Featured' : 'Nổi Bật' }}</span>
                    </button>
                    @foreach($activeBrandKeys as $bKey)
                    @php
                        $bLogo = $brandLogoBySlug[$bKey] ?? '';
                        $bName = $brandDisplayNames[$bKey] ?? strtoupper($bKey);
                    @endphp
                    <button type="button" class="fs-capsule-pill {{ $bLogo !== '' ? 'is-brand-logo' : '' }}" data-fs-val="{{ $bKey }}" role="tab" aria-selected="false" title="Laptop {{ $bName }}">
                        @if($bLogo !== '')
                            <img src="{{ $bLogo }}" alt="{{ $bName }}" width="82" height="23" loading="lazy" decoding="async">
                        @else
                            <span>{{ $bName }}</span>
                        @endif
                    </button>
                    @endforeach
                </div>

                <div class="fs-grid-5col" data-fs-grid="laptop" data-fs-page-size="10">
                    @foreach($laptopSaleItems as $lIdx => $prod)
                    @php
                        $fc  = optional($prod->color)->first();
                        $cfg = $fc ? $fc->config->where('active', 1)->first() : null;
                        $cnt = $fc ? $fc->config->where('active', 1)->count() : 0;
                        $bSlug = (string) ($prod->fs_brand_slug ?? 'other');
                    @endphp
                    @if($cfg)
                        @include('layout.product-card', [
                            'product'       => $prod,
                            'cardColor'     => $fc,
                            'activeConfig'  => $cfg,
                            'countConfig'   => $cnt,
                            'isFlashSale'   => true,
                            'tgddCompact'   => true,
                            'extraClasses'  => ($lIdx >= 10 ? 'is-fs-prehide' : ''),
                            'dataAttrsHtml' => 'data-fs-key="' . e($bSlug) . '"',
                        ])
                    @endif
                    @endforeach
                </div>

                <div class="fs-stage-more">
                    <button type="button" class="fs-stage-more-btn js-fs-loadmore" data-fs-target="laptop" data-fallback-url="{{ locale_url('/laptop-moi') }}" data-cat-label="{{ $isEn ? 'Laptops' : 'Laptop Sale Hot' }}">
                        <span class="js-fs-more-txt">{{ $isEn ? 'View more Laptops' : 'Xem thêm Laptop Sale Hot' }}</span>
                        <i class="fas fa-chevron-down" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </section>
        @endif

        {{-- 5. STAGE 3: PC & MÀN HÌNH GIÁ HỜI (3D PODIUM CAPSULE TGDĐ + SÂN KHẤU XANH SAPPHIRE SÁNG LÓA) --}}
        @if(isset($pcMonitorItems) && $pcMonitorItems->isNotEmpty())
        <section id="fs-pc-monitor" class="fs-tgdd-stage is-pcmon-stage" aria-labelledby="fs-pc-heading">
            <h2 id="fs-pc-heading" class="sr-only">PC &amp; Màn hình giá hời</h2>
            <div class="fs-podium-header">
                <picture>
                    <source media="(max-width: 767.98px)" srcset="/templates/laptopre/assets/images/banners/fs-stage-pc-monitor-mob.jpg?v=17" width="1067" height="222">
                    <img src="/templates/laptopre/assets/images/banners/fs-stage-pc-monitor.jpg?v=16"
                         alt="PC & Màn hình giá hời giảm đến 45%"
                         width="1220" height="226" loading="lazy" decoding="async">
                </picture>
            </div>
            <div class="fs-stage-body is-pc-monitor" data-lazy-bg="1">
                <div class="fs-capsule-bar" data-fs-filter-bar="pcmon" role="tablist">
                    <button type="button" class="fs-capsule-pill is-active" data-fs-val="all" role="tab" aria-selected="true">
                        <span class="fs-pct-ico" aria-hidden="true">%</span>
                        <span>{{ $isEn ? 'Featured' : 'Nổi Bật' }}</span>
                    </button>
                    <button type="button" class="fs-capsule-pill" data-fs-val="man-hinh-may-tinh" role="tab" aria-selected="false">
                        <i class="fas fa-tv" aria-hidden="true"></i>
                        <span>{{ $isEn ? 'Monitors' : 'Màn hình máy tính' }}</span>
                    </button>
                    <button type="button" class="fs-capsule-pill" data-fs-val="may-ban" role="tab" aria-selected="false">
                        <i class="fas fa-desktop" aria-hidden="true"></i>
                        <span>{{ $isEn ? 'Desktop PCs' : 'PC - Máy bàn' }}</span>
                    </button>
                </div>

                <div class="fs-grid-5col" data-fs-grid="pcmon" data-fs-page-size="10">
                    @foreach($pcMonitorItems as $pmIdx => $prod)
                    @php
                        $fc  = optional($prod->color)->first();
                        $cfg = $fc ? $fc->config->where('active', 1)->first() : null;
                        $cnt = $fc ? $fc->config->where('active', 1)->count() : 0;
                        $st  = (string) ($prod->fs_sub_type ?? 'may-ban');
                    @endphp
                    @if($cfg)
                        @include('layout.product-card', [
                            'product'       => $prod,
                            'cardColor'     => $fc,
                            'activeConfig'  => $cfg,
                            'countConfig'   => $cnt,
                            'isFlashSale'   => true,
                            'tgddCompact'   => true,
                            'extraClasses'  => ($pmIdx >= 10 ? 'is-fs-prehide' : ''),
                            'dataAttrsHtml' => 'data-fs-key="' . e($st) . '"',
                        ])
                    @endif
                    @endforeach
                </div>

                <div class="fs-stage-more">
                    <button type="button" class="fs-stage-more-btn js-fs-loadmore" data-fs-target="pcmon" data-fallback-url="{{ locale_url('/man-hinh-may-tinh') }}" data-cat-label="{{ $isEn ? 'PCs & Monitors' : 'PC & Màn Hình' }}">
                        <span class="js-fs-more-txt">{{ $isEn ? 'View more PCs & Monitors' : 'Xem thêm PC & Màn Hình' }}</span>
                        <i class="fas fa-chevron-down" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </section>
        @endif

        {{-- 6. STAGE 4: PHỤ KIỆN GIÁ SỐC (3D PODIUM CAPSULE TGDĐ + SÂN KHẤU HỒNG TÍM BERRY NỔI BẬT) --}}
        @if(isset($accessoryItems) && $accessoryItems->isNotEmpty())
        <section id="fs-accessory" class="fs-tgdd-stage is-acc-stage" aria-labelledby="fs-acc-heading">
            <h2 id="fs-acc-heading" class="sr-only">Phụ kiện giá sốc</h2>
            <div class="fs-podium-header">
                <picture>
                    <source media="(max-width: 767.98px)" srcset="/templates/laptopre/assets/images/banners/fs-stage-accessory-mob.jpg?v=17" width="1067" height="222">
                    <img src="/templates/laptopre/assets/images/banners/fs-stage-accessory.jpg?v=16"
                         alt="Phụ kiện giá sốc giảm đến 50%"
                         width="1220" height="226" loading="lazy" decoding="async">
                </picture>
            </div>
            <div class="fs-stage-body is-accessory" data-lazy-bg="1">
                <div class="fs-capsule-bar" data-fs-filter-bar="acc" role="tablist">
                    <button type="button" class="fs-capsule-pill is-active" data-fs-val="all" role="tab" aria-selected="true">
                        <span class="fs-pct-ico" aria-hidden="true">%</span>
                        <span>{{ $isEn ? 'Featured' : 'Nổi Bật' }}</span>
                    </button>
                    <button type="button" class="fs-capsule-pill" data-fs-val="phu-kien" role="tab" aria-selected="false">
                        <i class="fas fa-headphones-alt" aria-hidden="true"></i>
                        <span>{{ $isEn ? 'Accessories' : 'Phụ kiện' }}</span>
                    </button>
                    <button type="button" class="fs-capsule-pill" data-fs-val="linh-kien" role="tab" aria-selected="false">
                        <i class="fas fa-microchip" aria-hidden="true"></i>
                        <span>{{ $isEn ? 'PC & Laptop Parts' : 'Linh kiện PC / Laptop' }}</span>
                    </button>
                    <button type="button" class="fs-capsule-pill" data-fs-val="van-phong" role="tab" aria-selected="false">
                        <i class="fas fa-print" aria-hidden="true"></i>
                        <span>{{ $isEn ? 'Office Gear' : 'Thiết bị văn phòng' }}</span>
                    </button>
                </div>

                <div class="fs-grid-5col" data-fs-grid="acc" data-fs-page-size="10">
                    @foreach($accessoryItems as $acIdx => $prod)
                    @php
                        $fc  = optional($prod->color)->first();
                        $cfg = $fc ? $fc->config->where('active', 1)->first() : null;
                        $cnt = $fc ? $fc->config->where('active', 1)->count() : 0;
                        $st  = (string) ($prod->fs_sub_type ?? 'phu-kien');
                    @endphp
                    @if($cfg)
                        @include('layout.product-card', [
                            'product'       => $prod,
                            'cardColor'     => $fc,
                            'activeConfig'  => $cfg,
                            'countConfig'   => $cnt,
                            'isFlashSale'   => true,
                            'tgddCompact'   => true,
                            'extraClasses'  => ($acIdx >= 10 ? 'is-fs-prehide' : ''),
                            'dataAttrsHtml' => 'data-fs-key="' . e($st) . '"',
                        ])
                    @endif
                    @endforeach
                </div>

                <div class="fs-stage-more">
                    <button type="button" class="fs-stage-more-btn js-fs-loadmore" data-fs-target="acc" data-fallback-url="{{ locale_url('/phu-kien') }}" data-cat-label="{{ $isEn ? 'Accessories' : 'Phụ Kiện & Linh Kiện' }}">
                        <span class="js-fs-more-txt">{{ $isEn ? 'View more Accessories' : 'Xem thêm Phụ Kiện Giá Sốc' }}</span>
                        <i class="fas fa-chevron-down" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </section>
        @endif

        {{-- 7. STAGE 5: DEAL GIÁNG SINH 2026 (ĐỎ NHUNG SANG TRỌNG BÊN NGOÀI · KHAY TRẮNG TINH KHÔI BÊN TRONG) --}}
        @if(isset($xmasDeals) && $xmasDeals->isNotEmpty())
        <section id="fs-xmas-deals" class="fs-xmas-stage" data-lazy-bg="1" aria-labelledby="fs-xmas-heading">
            <div class="fs-xmas-hd">
                <div class="fs-xmas-hd-main">
                    <div class="fs-xmas-meta-row">
                        <span class="fs-xmas-eyebrow"><i class="fas fa-snowflake" aria-hidden="true"></i><span>{{ $isEn ? 'XMAS SALE · DEC 20–27' : 'SALE GIÁNG SINH · 20/12 – 27/12' }}</span></span>
                        <button type="button" class="fs-xmas-article-link" data-toggle="modal" data-target="#fsXmasRulesModal" aria-haspopup="dialog">
                            <i class="fas fa-book-open" aria-hidden="true"></i>
                            <span>{{ $isEn ? 'Program Rules' : 'Thể lệ' }}</span>
                        </button>
                    </div>
                    <h2 id="fs-xmas-heading" class="fs-xmas-title">{{ $isEn ? 'Merry Christmas – Mega Tech Deals' : 'Giáng Sinh Rộn Ràng – Deal Ngon Ngập Tràn' }}</h2>
                </div>
                <div class="th-xmas-filter-bar p-0" data-fs-filter-bar="xmas" role="tablist">
                    <button type="button" class="th-xmas-tab is-active" data-fs-val="all" role="tab" aria-selected="true">
                        <i class="fas fa-star" aria-hidden="true"></i>
                        <span>{{ $isEn ? 'All' : 'Tất cả' }}</span>
                    </button>
                    <button type="button" class="th-xmas-tab" data-fs-val="g1" role="tab" aria-selected="false">
                        <i class="fas fa-fire" aria-hidden="true"></i>
                        <span>{{ $isEn ? '1,000,000₫ Off' : 'Giảm 1.000.000₫' }}</span>
                    </button>
                    <button type="button" class="th-xmas-tab" data-fs-val="g2" role="tab" aria-selected="false">
                        <i class="fas fa-gift" aria-hidden="true"></i>
                        <span>{{ $isEn ? '5% · Max 500K' : 'Giảm 5% · 500K' }}</span>
                    </button>
                </div>
            </div>

            <div class="fs-xmas-inner-tray">
                <div class="fs-grid-5col" data-fs-grid="xmas" data-fs-page-size="10">
                    @foreach($xmasDeals as $xIdx => $prod)
                    @php
                        $fc  = optional($prod->color)->first();
                        $cfg = $fc ? $fc->config->where('active', 1)->first() : null;
                        $cnt = $fc ? $fc->config->where('active', 1)->count() : 0;
                        $xg  = (string) ($prod->xmas_group ?? 'g1');
                    @endphp
                    @if($cfg)
                        @include('layout.product-card', [
                            'product'       => $prod,
                            'cardColor'     => $fc,
                            'activeConfig'  => $cfg,
                            'countConfig'   => $cnt,
                            'tgddCompact'   => true,
                            'xmasGroup'     => $xg,
                            'extraClasses'  => ($xIdx >= 10 ? 'is-fs-prehide' : ''),
                            'dataAttrsHtml' => 'data-fs-key="' . e($xg) . '"',
                        ])
                    @endif
                    @endforeach
                </div>

                <div class="fs-stage-more">
                    <button type="button" class="fs-stage-more-btn is-xmas-more js-fs-loadmore" data-fs-target="xmas" data-no-viewall="1" data-cat-label="{{ $isEn ? 'Christmas Deals' : 'Deal Giáng Sinh' }}">
                        <span class="js-fs-more-txt">{{ $isEn ? 'View more Christmas Deals' : 'Xem thêm Deal Giáng Sinh' }}</span>
                        <i class="fas fa-chevron-down" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </section>
        @endif

        {{-- 8. DẢI CAM KẾT MUA SẮM THANH HƯƠNG --}}
        <section class="fs-trust-grid" aria-label="{{ $isEn ? 'Customer guarantees' : 'Cam kết mua sắm Flash Sale' }}">
            <div class="fs-trust-item">
                <span class="fs-trust-ico"><i class="fas fa-award" aria-hidden="true"></i></span>
                <div>
                    <h6>{{ $isEn ? '100% Genuine Products' : '100% Chính Hãng · VAT Đầy Đủ' }}</h6>
                    <p>{{ $isEn ? 'Full manufacturer seal & official invoice' : 'Nguyên seal, đủ chứng từ & bảo hành hãng' }}</p>
                </div>
            </div>
            <div class="fs-trust-item">
                <span class="fs-trust-ico"><i class="fas fa-shipping-fast" aria-hidden="true"></i></span>
                <div>
                    <h6>{{ $isEn ? '2H Fast Delivery' : 'Giao Nhanh 2H · Miễn Phí Ship' }}</h6>
                    <p>{{ $isEn ? 'Free delivery nationwide for Laptops & PCs' : 'Freeship toàn quốc cho Laptop, PC & đơn > 20Tr' }}</p>
                </div>
            </div>
            <div class="fs-trust-item">
                <span class="fs-trust-ico"><i class="fas fa-credit-card" aria-hidden="true"></i></span>
                <div>
                    <h6>{{ $isEn ? '0% Installment' : 'Trả Góp 0% Linh Hoạt' }}</h6>
                    <p>{{ $isEn ? 'Credit card & fast finance approval' : 'Hỗ trợ thẻ tín dụng & HD Saison / FE / Mcredit' }}</p>
                </div>
            </div>
            <div class="fs-trust-item">
                <span class="fs-trust-ico"><i class="fas fa-sync-alt" aria-hidden="true"></i></span>
                <div>
                    <h6>{{ $isEn ? 'Trade-In & Upgrade' : 'Thu Cũ Đổi Mới Trợ Giá Cao' }}</h6>
                    <p>{{ $isEn ? 'Transparent valuation & risk-sharing care' : 'Định giá minh bạch · Bảo vệ rơi vỡ WinCare' }}</p>
                </div>
            </div>
        </section>
    </div>
</div>

{{-- MODAL THỂ LỆ CHƯƠNG TRÌNH SALE GIÁNG SINH (MỞ TẠI CHỖ KHÔNG RỜI TRANG SĂN SALE) --}}
@php
    $xmasModalTitle = ($isEn && !empty($xmasPolicy->question_en))
        ? $xmasPolicy->question_en
        : (!empty($xmasPolicy->question)
            ? $xmasPolicy->question
            : ($isEn ? 'Christmas Mega Sale Rules & Privileges (Dec 20 – 27)' : 'Thể lệ Chương trình Đại Tiệc Sale Giáng Sinh (20/12 – 27/12)'));
    $xmasModalHtml = ($isEn && !empty($xmasPolicy->answer_en))
        ? $xmasPolicy->answer_en
        : (!empty($xmasPolicy->answer) ? $xmasPolicy->answer : '');
@endphp
<div class="modal fade fs-rules-modal" id="fsXmasRulesModal" tabindex="-1" role="dialog" aria-labelledby="fsXmasRulesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header fs-rules-modal-hd">
                <div class="fs-rules-hd-title">
                    <span class="fs-rules-hd-ico" aria-hidden="true"><i class="fas fa-snowflake"></i></span>
                    <h5 class="modal-title" id="fsXmasRulesModalLabel">{{ $xmasModalTitle }}</h5>
                </div>
                <button type="button" class="close fs-rules-close" data-dismiss="modal" aria-label="{{ $isEn ? 'Close' : 'Đóng' }}">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body fs-rules-modal-body">
                @if(trim((string) $xmasModalHtml) !== '')
                    <div class="fs-rules-rich-content">{!! $xmasModalHtml !!}</div>
                @else
                    <div class="fs-rules-summary-cards">
                        <div class="fs-rule-box">
                            <strong><i class="far fa-calendar-alt"></i> {{ $isEn ? 'Campaign Period' : '1. Thời gian & Phạm vi áp dụng' }}</strong>
                            <p>{{ $isEn ? 'Valid from December 20 to December 27 across all Thanh Huong Technology showrooms and online orders at laptopre.vn.' : 'Áp dụng từ ngày 20/12 đến hết ngày 27/12 trên toàn hệ thống showroom Thanh Hương Technology và đặt hàng online.' }}</p>
                        </div>
                        <div class="fs-rule-box">
                            <strong><i class="fas fa-fire"></i> {{ $isEn ? 'Tier 1 — Direct 1,000,000₫ Discount' : '2. Nhóm Ưu đãi 1 — Giảm trực tiếp 1.000.000₫' }}</strong>
                            <p>{{ $isEn ? 'Direct 1,000,000₫ instant price deduction on designated flagship & gaming Laptop models tagged "1,000,000₫ Off" in the Christmas showcase.' : 'Trừ thẳng 1.000.000₫ trực tiếp vào giá bán cho danh sách các mẫu Laptop cao cấp & Gaming gắn nhãn "Giảm 1.000.000₫" trong kệ Sale Giáng Sinh.' }}</p>
                        </div>
                        <div class="fs-rule-box">
                            <strong><i class="fas fa-gift"></i> {{ $isEn ? 'Tier 2 — 5% Off (Up to 500,000₫)' : '3. Nhóm Ưu đãi 2 — Giảm 5% (Tối đa 500.000₫)' }}</strong>
                            <p>{{ $isEn ? '5% instant discount (up to 500,000₫) on eligible new Laptops, Desktop PCs & Monitors tagged "5% · Max 500K", plus full genuine gift bundle.' : 'Giảm thêm 5% tối đa 500.000₫ cho các sản phẩm Laptop Mới, PC & Màn hình gắn nhãn "Giảm 5% · 500K", vẫn giữ nguyên bộ quà tặng chính hãng đi kèm.' }}</p>
                        </div>
                        <div class="fs-rule-box">
                            <strong><i class="fas fa-shield-alt"></i> {{ $isEn ? 'General Terms' : '4. Quyền lợi đi kèm' }}</strong>
                            <p>{{ $isEn ? '100% brand-new genuine products with full VAT invoice, 0% installment support, and 2H express delivery.' : 'Sản phẩm chính hãng mới 100%, đầy đủ hóa đơn VAT, hỗ trợ trả góp 0% lãi suất và giao nhanh 2H tận nơi.' }}</p>
                        </div>
                    </div>
                @endif
            </div>
            <div class="modal-footer fs-rules-modal-ft">
                <button type="button" class="fs-rules-cta-btn" data-dismiss="modal">
                    <i class="fas fa-bolt" aria-hidden="true"></i>
                    <span>{{ $isEn ? 'Continue Shopping Deals' : 'Đóng & Tiếp tục săn Deal' }}</span>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    document.addEventListener('DOMContentLoaded', function () {
        var isEn = document.documentElement.lang === 'en';

        // 1. TGDĐ-Style Interactive Capsule Filter + Responsive Symmetrical Pagination (10 Mobile/Desktop · 9 iPad 3x3)
        var stageState = {};
        function getResponsivePageSize() {
            var vw = window.innerWidth || document.documentElement.clientWidth || 1200;
            return (vw >= 768 && vw < 1200) ? 9 : 10;
        }
        function renderStage(groupName) {
            var st = stageState[groupName];
            if (!st) return;
            var matched = [];
            st.cards.forEach(function (card) {
                var key = card.getAttribute('data-fs-key') || '';
                var ok = (st.val === 'all') || (key === st.val);
                if (ok) matched.push(card);
                card.classList.remove('is-fs-prehide');
                card.style.display = 'none';
            });
            matched.forEach(function (card, idx) {
                if (idx < st.limit) card.style.display = '';
            });

            if (st.moreBtn) {
                var remain = matched.length - st.limit;
                var txtEl = st.moreBtn.querySelector('.js-fs-more-txt');
                var icoEl = st.moreBtn.querySelector('i');
                var moreWrap = st.moreBtn.parentElement;
                if (remain > 0) {
                    if (moreWrap) moreWrap.style.display = '';
                    st.moreBtn.style.display = '';
                    st.moreBtn.setAttribute('data-mode', 'expand');
                    if (txtEl) {
                        txtEl.textContent = isEn
                            ? ('View ' + remain + ' more ' + st.label)
                            : ('Xem thêm ' + remain + ' ' + st.label);
                    }
                    if (icoEl) icoEl.className = 'fas fa-chevron-down';
                } else if (st.noViewAll) {
                    if (moreWrap) moreWrap.style.display = 'none';
                    st.moreBtn.style.display = 'none';
                } else {
                    if (moreWrap) moreWrap.style.display = '';
                    st.moreBtn.style.display = '';
                    st.moreBtn.setAttribute('data-mode', 'navigate');
                    if (txtEl) {
                        txtEl.textContent = isEn
                            ? ('View all ' + st.label)
                            : ('Xem tất cả ' + st.label);
                    }
                    if (icoEl) icoEl.className = 'fas fa-chevron-right';
                }
            }
        }

        document.querySelectorAll('[data-fs-grid]').forEach(function (grid) {
            var name = grid.getAttribute('data-fs-grid');
            var size = getResponsivePageSize();
            var moreBtn = document.querySelector('.js-fs-loadmore[data-fs-target="' + name + '"]');
            stageState[name] = {
                grid: grid,
                cards: Array.prototype.slice.call(grid.querySelectorAll('.product-card')),
                pageSize: size,
                pagesShown: 1,
                limit: size,
                val: 'all',
                moreBtn: moreBtn,
                noViewAll: moreBtn ? (moreBtn.getAttribute('data-no-viewall') === '1') : false,
                label: moreBtn ? (moreBtn.getAttribute('data-cat-label') || 'sản phẩm') : 'sản phẩm',
                url: moreBtn ? (moreBtn.getAttribute('data-fallback-url') || '/laptop-moi') : '/laptop-moi'
            };
            renderStage(name);
        });

        window.addEventListener('resize', function () {
            var nextSize = getResponsivePageSize();
            Object.keys(stageState).forEach(function (name) {
                var st = stageState[name];
                if (st && st.pageSize !== nextSize) {
                    st.pageSize = nextSize;
                    st.limit = Math.max(1, st.pagesShown || 1) * nextSize;
                    renderStage(name);
                }
            });
        });

        document.querySelectorAll('[data-fs-filter-bar]').forEach(function (bar) {
            var name = bar.getAttribute('data-fs-filter-bar');
            var btns = Array.prototype.slice.call(bar.querySelectorAll('[data-fs-val]'));
            btns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var val = btn.getAttribute('data-fs-val') || 'all';
                    btns.forEach(function (b) {
                        var active = (b === btn);
                        b.classList.toggle('is-active', active);
                        b.setAttribute('aria-selected', active ? 'true' : 'false');
                    });
                    centerPillInContainer(bar, btn, false);
                    if (stageState[name]) {
                        stageState[name].val = val;
                        stageState[name].pagesShown = 1;
                        stageState[name].pageSize = getResponsivePageSize();
                        stageState[name].limit = stageState[name].pageSize;
                        renderStage(name);
                    }
                });
            });
        });

        document.querySelectorAll('.js-fs-loadmore').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var name = btn.getAttribute('data-fs-target');
                var st = stageState[name];
                if (!st) return;
                if (btn.getAttribute('data-mode') === 'expand') {
                    st.pagesShown = (st.pagesShown || 1) + 1;
                    st.limit = st.pagesShown * st.pageSize;
                    renderStage(name);
                } else {
                    window.location.href = st.url;
                }
            });
        });

        // 1B. Progressive Lazy CSS Stage Backdrops (550px ahead of viewport + preloaded on anchor jump)
        var fsLazyBgs = Array.prototype.slice.call(document.querySelectorAll('[data-lazy-bg="1"]'));
        if (fsLazyBgs.length) {
            if ('IntersectionObserver' in window) {
                var fsBgObs = new IntersectionObserver(function (entries) {
                    entries.forEach(function (en) {
                        if (en.isIntersecting) {
                            en.target.classList.add('is-bg-loaded');
                            fsBgObs.unobserve(en.target);
                        }
                    });
                }, { rootMargin: '550px 0px' });
                fsLazyBgs.forEach(function (el) { fsBgObs.observe(el); });
            } else {
                fsLazyBgs.forEach(function (el) { el.classList.add('is-bg-loaded'); });
            }
        }

        // 3. Sticky Anchor Nav with Accurate Desktop + Mobile Header Offset (Zero Overlap!) + Scroll-Spy
        var prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        function syncStickyBarOffsets() {
            var activeHdrH = 0;
            var deskHdr = document.getElementById('thDesktopHeader');
            var mobChrome = document.getElementById('thMobFixedChrome');
            if (window.innerWidth >= 992 && deskHdr) {
                var dh = deskHdr.getBoundingClientRect().height;
                if (dh > 30) {
                    // When page scrolls > 10px, .th-header.is-scrolled reduces .th-header-main vertical padding by 6px
                    var scrolledDh = deskHdr.classList.contains('is-scrolled') ? dh : Math.max(88, dh - 6);
                    document.documentElement.style.setProperty('--fs-desk-hdr-h', Math.round(scrolledDh) + 'px');
                    activeHdrH = scrolledDh;
                }
            } else if (mobChrome) {
                var mh = mobChrome.getBoundingClientRect().height;
                if (mh > 20) {
                    document.documentElement.style.setProperty('--th-mob-hdr-h', Math.round(mh) + 'px');
                    activeHdrH = mh;
                }
            }
            var stickyWrap = document.getElementById('fsStickyNavWrap') || document.querySelector('.fs-sticky-nav-wrap');
            var stickyEl = document.getElementById('fsStickyNav');
            var navBarH = stickyWrap ? stickyWrap.getBoundingClientRect().height : (stickyEl ? stickyEl.getBoundingClientRect().height : 56);
            var safeTotal = Math.round(activeHdrH + navBarH + 16);
            document.documentElement.style.setProperty('--fs-scroll-offset', safeTotal + 'px');
            return safeTotal;
        }
        syncStickyBarOffsets();
        window.addEventListener('resize', syncStickyBarOffsets, { passive: true });
        window.addEventListener('load', syncStickyBarOffsets, { passive: true });
        window.addEventListener('scroll', function () {
            var wrap = document.getElementById('fsStickyNavWrap');
            if (!wrap) return;
            var deskHdr = document.getElementById('thDesktopHeader');
            var hdrBottom = (window.innerWidth >= 992 && deskHdr)
                ? deskHdr.getBoundingClientRect().bottom
                : (parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--th-mob-hdr-h')) || 84);
            var isPinned = wrap.getBoundingClientRect().top <= (hdrBottom + 10);
            wrap.classList.toggle('is-pinned', isPinned);
        }, { passive: true });

        function centerPillInContainer(container, pill, instant) {
            if (!container || !pill) return;
            if (typeof window.thCenterHorizontalActivePill === 'function') {
                window.thCenterHorizontalActivePill(container, pill, instant);
                return;
            }
            var cw = container.clientWidth;
            var maxScroll = container.scrollWidth - cw;
            if (cw <= 0 || maxScroll <= 2) return;
            var cRect = container.getBoundingClientRect();
            var pRect = pill.getBoundingClientRect();
            var desiredLeft = container.scrollLeft + (pRect.left - cRect.left) - (cw / 2) + (pRect.width / 2);
            var targetLeft = Math.max(0, Math.min(maxScroll, Math.round(desiredLeft)));
            if (Math.abs(container.scrollLeft - targetLeft) <= 2) return;
            container.scrollTo({
                left: targetLeft,
                behavior: (instant || prefersReducedMotion) ? 'auto' : 'smooth'
            });
        }

        function centerActiveNavPill(pill, instant) {
            var stickyEl = document.getElementById('fsStickyNav');
            centerPillInContainer(stickyEl, pill, instant);
        }

        var programmaticScrollUntil = 0;
        function smoothScrollToSection(targetEl, highlightLink) {
            if (!targetEl) return;
            targetEl.classList.add('is-bg-loaded');
            var childBg = targetEl.querySelector('[data-lazy-bg="1"]');
            if (childBg) childBg.classList.add('is-bg-loaded');
            var navH = syncStickyBarOffsets();
            var y = Math.max(0, Math.round(targetEl.getBoundingClientRect().top + window.pageYOffset - navH));
            programmaticScrollUntil = Date.now() + (prefersReducedMotion ? 120 : 750);
            if (highlightLink) {
                navLinks.forEach(function (lnk) { lnk.classList.toggle('is-active', lnk === highlightLink); });
                centerActiveNavPill(highlightLink);
            }
            window.scrollTo({
                top: y,
                behavior: prefersReducedMotion ? 'auto' : 'smooth'
            });
        }

        var navLinks = Array.prototype.slice.call(document.querySelectorAll('#fsStickyNav .fs-nav-pill'));
        var sectionMap = [];
        navLinks.forEach(function (a) {
            var id = a.getAttribute('href');
            if (id && id.charAt(0) === '#') {
                var sec = document.querySelector(id);
                if (sec) sectionMap.push({ link: a, sec: sec, hash: id });
            }
            a.addEventListener('click', function (ev) {
                var targetId = a.getAttribute('href');
                if (!targetId || targetId.charAt(0) !== '#') return;
                var target = document.querySelector(targetId);
                if (!target) return;
                ev.preventDefault();
                if (history.replaceState) {
                    history.replaceState(null, '', targetId);
                }
                smoothScrollToSection(target, a);
            });
        });

        document.querySelectorAll('.js-fs-jump').forEach(function (btn) {
            btn.addEventListener('click', function (ev) {
                var targetId = btn.getAttribute('href');
                if (!targetId || targetId.charAt(0) !== '#') return;
                var target = document.querySelector(targetId);
                if (!target) return;
                ev.preventDefault();
                var matchedNav = null;
                sectionMap.forEach(function (item) {
                    if (item.hash === targetId) matchedNav = item.link;
                });
                smoothScrollToSection(target, matchedNav);
            });
        });

        // Smooth glide when arriving from Homepage with #fs-xmas-deals (or any #fs-* hash)
        if (window.location.hash && window.location.hash.length > 1) {
            var initHash = window.location.hash;
            if (initHash === '#giang-sinh' || initHash === '#sale-giang-sinh') {
                initHash = '#fs-xmas-deals';
            }
            var hashTarget = document.querySelector(initHash);
            if (hashTarget) {
                var matchedNav = null;
                sectionMap.forEach(function (item) {
                    if (item.hash === initHash) matchedNav = item.link;
                });
                if (!prefersReducedMotion) {
                    window.scrollTo(0, 0);
                }
                setTimeout(function () {
                    smoothScrollToSection(hashTarget, matchedNav);
                }, 90);
                window.addEventListener('load', function () {
                    setTimeout(function () {
                        smoothScrollToSection(hashTarget, matchedNav);
                    }, 120);
                });
            }
        }

        if ('IntersectionObserver' in window && sectionMap.length > 0) {
            var obs = new IntersectionObserver(function (entries) {
                if (Date.now() < programmaticScrollUntil) return;
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        sectionMap.forEach(function (item) {
                            var isMatch = (item.sec === entry.target);
                            item.link.classList.toggle('is-active', isMatch);
                            if (isMatch) centerActiveNavPill(item.link);
                        });
                    }
                });
            }, { rootMargin: '-18% 0px -68% 0px', threshold: 0.01 });
            sectionMap.forEach(function (item) { obs.observe(item.sec); });
        }

        // Instant Modal Controller for #fsXmasRulesModal (works with Bootstrap 4 OR standalone before deferred CDN loads)
        var rulesModal = document.getElementById('fsXmasRulesModal');
        if (rulesModal) {
            var fbBackdrop = null;
            function closeFallbackRulesModal() {
                rulesModal.classList.remove('show');
                rulesModal.style.display = 'none';
                rulesModal.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('modal-open');
                if (fbBackdrop && fbBackdrop.parentNode) {
                    fbBackdrop.parentNode.removeChild(fbBackdrop);
                }
                fbBackdrop = null;
            }
            function openFallbackRulesModal() {
                if (window.jQuery && window.jQuery.fn && typeof window.jQuery.fn.modal === 'function') {
                    window.jQuery(rulesModal).modal('show');
                    return;
                }
                if (!fbBackdrop) {
                    fbBackdrop = document.createElement('div');
                    fbBackdrop.className = 'modal-backdrop fade show';
                    fbBackdrop.addEventListener('click', closeFallbackRulesModal);
                    document.body.appendChild(fbBackdrop);
                }
                rulesModal.style.display = 'block';
                rulesModal.removeAttribute('aria-hidden');
                document.body.classList.add('modal-open');
                setTimeout(function () { rulesModal.classList.add('show'); }, 10);
            }
            document.querySelectorAll('[data-target="#fsXmasRulesModal"]').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    if (!(window.jQuery && window.jQuery.fn && typeof window.jQuery.fn.modal === 'function')) {
                        e.preventDefault();
                        openFallbackRulesModal();
                    }
                });
            });
            rulesModal.querySelectorAll('[data-dismiss="modal"]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (!(window.jQuery && window.jQuery.fn && typeof window.jQuery.fn.modal === 'function')) {
                        closeFallbackRulesModal();
                    }
                });
            });
            rulesModal.addEventListener('click', function (e) {
                if (e.target === rulesModal && !(window.jQuery && window.jQuery.fn && typeof window.jQuery.fn.modal === 'function')) {
                    closeFallbackRulesModal();
                }
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && rulesModal.classList.contains('show') && !(window.jQuery && window.jQuery.fn && typeof window.jQuery.fn.modal === 'function')) {
                    closeFallbackRulesModal();
                }
            });
        }
    });
})();
</script>
@endsection
