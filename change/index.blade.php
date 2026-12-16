@extends('templates.laptop.master')
@php
    $heroPromoBanners = \App\Support\PromoBannerResolver::forSlot('hero_main', [
        'page'   => 'home',
        'scopes' => ['home'],
    ]);
    $firstHeroPromo = $heroPromoBanners->first();
    $preloadDesktopUrl = $firstHeroPromo ? $firstHeroPromo->resolveDesktopImage() : '';
    $preloadMobileUrl = $firstHeroPromo ? ($firstHeroPromo->resolveMobileImage() ?: $preloadDesktopUrl) : '';

    $desktopHeroSlides = [];
    foreach ($heroPromoBanners as $hpb) {
        $imgD = $hpb->resolveDesktopImage();
        if ($imgD === '') continue;
        $desktopHeroSlides[] = [
            'src'     => $imgD,
            'href'    => $hpb->resolveLink() ?: '#',
            'alt'     => $hpb->resolveAlt(),
            'new_tab' => (bool) $hpb->open_new_tab,
        ];
    }

    $mobileHeroSlides = [];
    foreach ($heroPromoBanners as $hpb) {
        $dedicatedMob = $hpb->resolveMobileImage();
        $mobImg = $dedicatedMob ?: $hpb->resolveDesktopImage();
        if ($mobImg === '') continue;
        $mobileHeroSlides[] = [
            'src'             => $mobImg,
            'has_mobile_img'  => ($dedicatedMob !== ''),
            'href'            => $hpb->resolveLink() ?: '#',
            'alt'             => $hpb->resolveAlt(),
            'new_tab'         => (bool) $hpb->open_new_tab,
        ];
    }
@endphp
@if($preloadMobileUrl !== '' || $preloadDesktopUrl !== '')
@push('preload')
@if($preloadMobileUrl !== '')
    <link rel="preload" as="image"
          href="{{ $preloadMobileUrl }}"
          media="(max-width: 991.98px)"
          fetchpriority="high">
@endif
@if($preloadDesktopUrl !== '')
    <link rel="preload" as="image"
          href="{{ $preloadDesktopUrl }}"
          media="(min-width: 992px)"
          fetchpriority="high">
@endif
@endpush
@endif
@section('header')
@php
    $homeMetaHtml = (isset($header) && $header) ? $header->value : ((isset($banner) && $banner) ? ($banner->header_index ?? '') : '');
    // Loại bỏ thẻ canonical cũ trong DB để tránh trùng lặp với thẻ canonical động theo ngôn ngữ trong header.blade.php
    $homeMetaHtml = preg_replace('/<link\b[^>]*rel=["\']canonical["\'][^>]*>/i', '', (string) $homeMetaHtml);
@endphp
{!! $homeMetaHtml !!}
    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/trangchu.css') }}">
    <style>
        /* Căn bằng phẳng 100% mép trên & mép dưới giữa Menu trái và khối Banner phải trên mọi màn Desktop */
        @media (min-width: 992px) {
            .container.baner-header {
                margin-bottom: 14px;
            }
            .container.baner-header > .row {
                display: flex;
                align-items: stretch;
            }
            .container.baner-header > .row > .col-sm-3 {
                display: flex;
                flex-direction: column;
            }
            .container.baner-header > .row > .col-sm-3 > div {
                flex: 1 1 auto;
                display: flex;
                flex-direction: column;
                height: 100%;
            }
            .container.baner-header .menu {
                flex: 1 1 auto;
                height: 100%;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
                margin-bottom: 0 !important;
                padding-top: 6px;
                padding-bottom: 6px;
            }
            .container.baner-header .menu > li {
                flex: 1 1 0;
                display: flex;
                align-items: center;
            }
            .container.baner-header .menu > li > a {
                width: 100%;
                height: 100%;
                display: flex;
                align-items: center;
                padding-top: 4px !important;
                padding-bottom: 4px !important;
            }
            /* Giữ đúng tỉ lệ chuẩn 805:310 (1220:468) trên Desktop, không ép cứng height:310px gây cắt viền */
            .banber-header22 #carouselExampleIndicators .carousel-item a {
                display: block !important;
                width: 100% !important;
                height: auto !important;
                aspect-ratio: 805 / 310;
                overflow: hidden;
            }
            .banber-header22 #carouselExampleIndicators .carousel-item img {
                width: 100% !important;
                height: 100% !important;
                object-fit: cover;
                object-position: center;
                display: block;
            }
            /* 3 banner nhỏ bên dưới giữ gọn tỉ lệ 16:9 (~152px), khớp đẹp với đáy Menu bên trái */
            .banber-header22 .row.pt-2 .banner a {
                display: block !important;
                width: 100% !important;
                height: auto !important;
                aspect-ratio: 16 / 9;
                overflow: hidden;
            }
            .banber-header22 .row.pt-2 .banner img {
                width: 100% !important;
                height: 100% !important;
                object-fit: cover;
                object-position: center;
                display: block;
            }
        }
        /* Mobile: tự khớp tỉ lệ ảnh mobile (2:1) hoặc giữ nguyên tỉ lệ desktop (805:310) nếu chưa up ảnh mobile riêng */
        #carouselExampleIndicators1 .carousel-item a.th-mob-ratio-desk {
            aspect-ratio: 805 / 310 !important;
        }
        #carouselExampleIndicators1 .carousel-item a.th-mob-ratio-mob {
            aspect-ratio: 2 / 1 !important;
        }
        #carouselExampleIndicators1 .carousel-item img {
            width: 100% !important;
            height: 100% !important;
            aspect-ratio: auto !important;
            object-fit: cover;
            object-position: center;
            display: block;
        }
        /* Khung (frame.png) chương trình khuyến mãi Gigabyte AI ngoài danh sách sản phẩm */
        .product-card.th-giga-promo-card {
            border-color: #93c5fd !important;
        }
        .product-card.th-giga-promo-card .product-image-wrapper {
            position: relative !important;
            overflow: hidden !important;
            padding-top: 8px !important;
            padding-bottom: 48px !important;
        }
        .product-card.th-giga-promo-card.flash-sale-card .product-image-wrapper {
            padding-top: 24px !important;
        }
        .product-card.th-giga-promo-card .product-image-wrapper .product-badges {
            display: none !important;
        }
        .product-card.th-giga-promo-card .product-image-wrapper .product-card-img {
            position: relative;
            z-index: 1;
            max-height: 100% !important;
            object-fit: contain !important;
        }
        .product-card.th-giga-promo-card .product-image-wrapper::after {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('/templates/laptopre/assets/images/gigabyte/frame.png') no-repeat center bottom / 100% auto;
            pointer-events: none;
            z-index: 2;
        }
        @media (max-width: 767.98px) {
            .product-card.th-giga-promo-card .product-image-wrapper {
                padding-bottom: 36px !important;
            }
        }
    </style>

@stop

@section('content')
    <!-- Banerr -->
    <h1 class="sr-only">{{ ui('home.seo_h1', 'Thanh Hương Technology - Laptop, PC, Màn Hình & Phụ Kiện Chính Hãng Giá Tốt') }}</h1>
<div class="container baner-header">
        <div class="row">
            <div class="col-sm-3 pr-0">
                <div>
                    <ul class="menu">
                        @foreach ($side_categories as $category)
                            <li><a href="{{ locale_url($category->slug) }}">{!! $category->icon !!}{{ $category->tr('name') }} @if($category->is_hot)<img alt="Hot" loading="lazy" src="/templates/laptopre/assets/images/hot.gif" width="32" height="16" class="ml-2">@endif</a>

                                @if ($category->child->count() > 0)
                                    <div class="megadrop">
                                        <div class="row">
                                            @foreach ($category->child as $children)
                                                <div class="col-sm-3 menu-sub">
                                                    <h5>{{ $children->tr('name') }} @if ($children->is_hot)<span class="sap-khai-truong">HOT
                                                        </span>@endif
                                                    </h5>
                                                    @if ($children->child->count() > 0)
                                                        @if (isset($category->is_hot) && $category->is_hot)
                                                            <div class="menu-hot-wrapper">
                                                                @foreach ($children->child as $child)
                                                                    <a href="{{ locale_url('/' . $child->slug) }}" class="hot-item">
                                                                        @php
                                                                            $hotImgUrl = th_normalize_brand_img_url($child->image_cate ?? '');
                                                                            if ($hotImgUrl === null) {
                                                                                $hotVis = th_mobile_tile_visual($child, $category, $all_brands ?? null);
                                                                                $hotImgUrl = ($hotVis['type'] === 'img' && !empty($hotVis['src'])) ? $hotVis['src'] : '/templates/laptopre/assets/images/default-laptop.jpg';
                                                                            }
                                                                        @endphp
                                                                        <div class="hot-img">
                                                                            <img src="{{ $hotImgUrl }}" onerror="this.onerror=null;this.src='/templates/laptopre/assets/images/default-laptop.jpg';" alt="{{ $child->tr('name') }}" loading="lazy" decoding="async" width="100" height="100">
                                                                        </div>
                                                                        <span class="hot-text">{{ $child->tr('name') }}</span>
                                                                    </a>
                                                                @endforeach
                                                            </div>
                                                        @else
                                                            <ul class="menu-con">
                                                                @foreach ($children->child as $child)
                                                                    <li>
                                                                        <a href="{{ locale_url('/' . $child->slug) }}">{{ $child->tr('name') }}</a>
                                                                    </li>
                                                                @endforeach
                                                            </ul>
                                                        @endif
                                                    @endif
                                                </div>
                                            @endforeach

                                        </div>
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <div class="col-sm-9 banber-header banber-header22">
                <div id="carouselExampleIndicators" class="carousel slide" data-ride="carousel" data-interval="4000">
                    <div class="carousel-inner">
                        @foreach ($desktopHeroSlides as $hIdx => $hSlide)
                        <div class="carousel-item {{ $hIdx === 0 ? 'active' : '' }}">
                            <a href="{{ $hSlide['href'] }}" class="banner-link" @if(!empty($hSlide['new_tab'])) target="_blank" rel="noopener" @endif>
                                <img src="{{ $hSlide['src'] }}"
                                     class="d-block w-100"
                                     alt="{{ $hSlide['alt'] }}"
                                     width="805"
                                     height="310"
                                     @if($hIdx === 0) fetchpriority="high" decoding="sync" @else loading="lazy" decoding="async" @endif>
                            </a>
                        </div>
                        @endforeach
                    </div>
                    <a class="carousel-control-prev" href="#carouselExampleIndicators" role="button" data-slide="prev">
                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        <span class="sr-only">Previous</span>
                    </a>
                    <a class="carousel-control-next" href="#carouselExampleIndicators" role="button" data-slide="next">
                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        <span class="sr-only">Next</span>
                    </a>
                </div>
                <div class="row pt-2">
                    @foreach ([1 => 'First slide', 2 => 'Second slide', 3 => 'Third slide'] as $sIdx => $sAlt)
                        @php
                            $sImg = $second_slide->where('key', 'like', 'second_slide' . $sIdx)->first();
                            $sLnk = $second_slide->where('key', 'like', 'second_link' . $sIdx)->first();
                        @endphp
                        @if($sImg)
                        <div class="col-sm-4 banber-header">
                            <div class="banner">
                                <a href="{{ $sLnk ? $sLnk->value : '' }}">
                                {!! \App\Support\ResponsiveImageHelper::renderBanner($sImg->value, $sImg->rawMobileValue(), [
                                    'alt' => $sAlt,
                                    'class' => 'd-block',
                                    'width' => 292,
                                    'height' => 160,
                                    'style' => 'width:100%;height:160px;object-fit:cover;object-position:center;display:block;',
                                    'lazy' => true,
                                    'decoding' => 'async',
                                ]) !!}
                                </a>
                            </div>
                        </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </div>
    <div class="container banner-mobile">
        <div class="row p-0">
            <div class="col-sm-12 p-0">
                <div class="banner">
                    <div id="carouselExampleIndicators1" class="carousel slide" data-ride="carousel" data-interval="4000">
                        <div class="carousel-inner">
                            @foreach ($mobileHeroSlides as $mIdx => $mSlide)
                            <div class="carousel-item {{ $mIdx === 0 ? 'active' : '' }}">
                                <a href="{{ $mSlide['href'] }}"
                                   class="{{ !empty($mSlide['has_mobile_img']) ? 'th-mob-ratio-mob' : 'th-mob-ratio-desk' }}"
                                   @if(!empty($mSlide['new_tab'])) target="_blank" rel="noopener" @endif
                                   style="display:block;width:100%;overflow:hidden;">
                                    <img src="{{ $mSlide['src'] }}"
                                         class="d-block w-100"
                                         alt="{{ $mSlide['alt'] }}"
                                         @if($mIdx === 0) fetchpriority="high" decoding="sync" @else loading="lazy" decoding="async" @endif>
                                </a>
                            </div>
                            @endforeach
                        </div>
                        <a class="carousel-control-prev" href="#carouselExampleIndicators1" role="button" data-slide="prev">
                            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                            <span class="sr-only">Previous</span>
                        </a>
                        <a class="carousel-control-next" href="#carouselExampleIndicators1" role="button" data-slide="next">
                            <span class="carousel-control-next-icon" aria-hidden="true"></span>
                            <span class="sr-only">Next</span>
                        </a>
                    </div>

                </div>

            </div>
        </div>
    </div>
    @php
        $homeIsEn = (function_exists('current_locale') && current_locale() === 'en');
        $featuredCategoriesList = isset($featured_categories) && is_array($featured_categories) ? $featured_categories : [];
        $gigabytePromoSkus = [
            '9LJR2VNF83SH',
            '9LJR2VNF93SH',
            '9MJR2VNF93SH',
            '3THK3VN893SH',
            '3THK3VN894SH',
            '3VHK3VN893SH',
            'EVHS3VN893SH',
            '1VH93MY894AH',
            '1VH93VNC64AH',
            '1VH93VNC94AH',
            '1VH93VNC94DH',
            '4WHN3VNC93AH',
            '6XJM4VNE64SH',
        ];
        $isGigabytePromoCard = function ($prod, $cfg = null) use ($gigabytePromoSkus) {
            $primary = strtoupper((string) ($cfg->masanpham ?? ''));
            $secondary = strtoupper((string) ($prod->name ?? '') . ' ' . (string) ($cfg->slug ?? ''));
            foreach ($gigabytePromoSkus as $sku) {
                if (($primary !== '' && strpos($primary, $sku) !== false) || strpos($secondary, $sku) !== false) {
                    return true;
                }
            }
            return false;
        };
    @endphp
    @if (!empty($featuredCategoriesList))
    <section class="container th-featured-section border-box-radius mb-3 p-0" aria-labelledby="th-featured-heading">
        <div class="th-featured-header">
            <h2 id="th-featured-heading" class="th-featured-heading">{{ ui('home.featured_categories', $homeIsEn ? 'Featured Categories' : 'Danh mục nổi bật') }}</h2>
            <a href="{{ locale_url('/laptop-moi') }}" class="th-featured-all-link">
                <span>{{ ui('common.view_all', $homeIsEn ? 'View all' : 'Xem tất cả') }}</span>
                <i class="fas fa-chevron-right" aria-hidden="true"></i>
            </a>
        </div>
        <div class="th-featured-grid" id="thFeaturedTrack">
            @foreach ($featuredCategoriesList as $fc)
            <a href="{{ $fc['url'] }}" class="th-featured-item">
                <span class="th-featured-thumb">
                    <img src="{{ $fc['image'] }}" onerror="this.onerror=null;this.src='/templates/laptopre/assets/images/default-laptop.jpg';" alt="{{ $fc['title'] }}" width="76" height="64" loading="lazy" decoding="async">
                </span>
                <span class="th-featured-label">{{ $fc['title'] }}</span>
            </a>
            @endforeach
        </div>
        <div class="th-featured-progress d-md-none" aria-hidden="true">
            <span class="th-featured-progress-track">
                <span class="th-featured-progress-bar" id="thFeaturedProgressBar"></span>
            </span>
        </div>
    </section>
    @endif
    <div class="container giaosochomnay border-box-radius mb-3">
        <div class="row">
            <div class="col-md-12 p-0-sm">
                <div id="homepage-deal" class="group-deal-2 border-box-radius">
                    
                    <div class="deal-header-wrapper">
                        <div class="deal-intro">
                            <span class="deal-bolt-badge" aria-hidden="true">
                                <i class="fas fa-bolt flash-icon"></i>
                            </span>
                            <h2>{{ ui('home.flash_sale', 'GIÁ SỐC HÔM NAY') }}</h2>
                            <span class="deal-live-tag">{{ ui('home.flash_sale_tag', 'Ưu đãi online') }}</span>
                        </div>
                        
                        <div class="deal-categories">
                            <a href="{{ locale_url('/laptop-moi') }}" class="deal-cat-item">{{ ui('home.cat_laptop_new', 'Laptop mới') }}</a>
                            <a href="{{ locale_url('/laptop-cu') }}" class="deal-cat-item">{{ ui('home.cat_laptop_used', 'Laptop cũ') }}</a>
                            <a href="{{ locale_url('/may-ban') }}" class="deal-cat-item">{{ ui('home.cat_pc', 'PC (Máy bàn)') }}</a>
                            <a href="{{ locale_url('/man-hinh-may-tinh') }}" class="deal-cat-item">{{ ui('home.cat_monitors', 'Màn hình') }}</a>
                            <a href="{{ locale_url('/may-tinh-bang') }}" class="deal-cat-item">{{ ui('home.cat_tablets', 'Tablet') }}</a>
                            <a href="{{ locale_url('/dien-thoai') }}" class="deal-cat-item">{{ ui('home.cat_phones', 'Điện thoại') }}</a>
                            <a href="{{ locale_url('/linh-kien-pc') }}" class="deal-cat-item">{{ ui('home.cat_pc_components', 'Linh kiện PC') }}</a>
                            <a href="{{ locale_url('/phu-kien') }}" class="deal-cat-item">{{ ui('home.cat_accessories', 'Phụ kiện') }}</a>
                            <a href="{{ locale_url('/thiet-bi-van-phong-may-in') }}" class="deal-cat-item">{{ ui('home.cat_printers', 'Máy in') }}</a>
                        </div>
                    </div>
                    <div class="product-grid pt-3 pb-3">
                        @foreach ($pro_prices as $product)
                        @php
                            $firstColor = optional($product->color)->first();
                            $activeCfg = $firstColor ? $firstColor->config->where('active', 1)->first() : null;
                            $countConfig = $firstColor ? $firstColor->config->where('active', 1)->count() : 0;
                        @endphp
                        @if ($activeCfg)
                            @include('layout.product-card', [
                                'product' => $product,
                                'cardColor' => $firstColor,
                                'activeConfig' => $activeCfg,
                                'countConfig' => $countConfig,
                                'isFlashSale' => true,
                                'extraClasses' => $isGigabytePromoCard($product, $activeCfg) ? 'th-giga-promo-card' : '',
                            ])
                        @endif
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container laptop-hang border-box-radius mb-3 p-0">
        <div class="category-block-header pt-3 pb-2">
            <div class="row pb-3">
                <div class="col-sm-12 px-0">
                    <div id="carouselExampleControls" class="carousel slide" data-ride="carousel">
                        <div class="carousel-inner">
                            <div class="carousel-item active">
                                <div class="category-top-banner">
                                    <a href="{{ locale_url('/laptop-moi') }}"><img loading="lazy" decoding="async" width="1200" height="300" style="width: 100%; height: auto; display: block;" class="d-block" src="/templates/laptopre/assets/images/trang-chu/3.webp" alt="Laptop mới giá tốt"></a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="flex-header-top">
                <h2 class="category-block-title text-primary">{{ ui('home.new_laptops', 'Laptop mới giá tốt') }}</h2>
                
                <div class="brand-logos-scroll">
                    @foreach (($home_laptop_brands_new ?? collect()) as $brand)
                    <a href="/laptop-{{$brand->slug}}" class="brand-item"><img loading="lazy" decoding="async" width="90" height="28" src="/upload/{{ $brand->image_logo }}" alt="{{$brand->name}}"></a>
                    @endforeach
                </div>
            </div>

            <div class="price-filter-scroll mt-2">
                <span class="price-filter-label">{{ ui('home.price_range', 'Khoảng giá:') }}</span>
                <div class="price-tags">
                    @foreach (($home_price_ranges ?? collect()) as $children)
                        <a href="{{ $children->slug . '&laptop=laptop-moi' }}" class="price-tag">{{ $children->tr('name') }}</a>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-12 p-0-sm">
                <div class="product-grid pb-3">
                    @foreach ($laptop_news as $laptop)
                    @php
                        $firstColor = optional($laptop->color)->first();
                        $activeCfg = $firstColor ? $firstColor->config->where('active', 1)->first() : null;
                        $countConfig = $firstColor ? $firstColor->config->count() : 0;
                    @endphp
                    @if ($activeCfg)
                        @include('layout.product-card', [
                            'product' => $laptop,
                            'cardColor' => $firstColor,
                            'activeConfig' => $activeCfg,
                            'countConfig' => $countConfig,
                            'extraClasses' => $isGigabytePromoCard($laptop, $activeCfg) ? 'th-giga-promo-card' : '',
                        ])
                    @endif
                    @endforeach
                </div>
                <div class="view-more-container mt-2 mb-4 text-center">
                    <a href="{{ locale_url('/laptop-moi') }}" class="btn-view-more">{{ ui('common.view_all', 'Xem tất cả') }} <b>{{ ui('home.new_laptops', 'Laptop mới giá tốt') }}</b> <i class="fas fa-angle-right ml-1"></i></a>
                </div>
            </div>
        </div>
    </div>

    <div class="container laptop-hang border-box-radius mb-3 p-0">
        <div class="category-block-header pt-3 pb-2">
            <div class="row pb-3">
                <div class="col-sm-12 px-0">
                    <div id="carouselExampleControls" class="carousel slide" data-ride="carousel">
                        <div class="carousel-inner">
                            <div class="carousel-item active">
                                <div class="category-top-banner">
                                    <a href="{{ locale_url('/laptop-cu') }}"><img loading="lazy" decoding="async" width="1200" height="300" style="width: 100%; height: auto; display: block;" class="d-block" src="/templates/laptopre/assets/images/trang-chu/4.webp" alt="Laptop cũ giá tốt"></a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="flex-header-top">
                <h2 class="category-block-title text-primary">{{ ui('home.used_laptops', 'Laptop cũ giá tốt') }}</h2>
                
                <div class="brand-logos-scroll">
                    @foreach (($home_laptop_brands_old ?? collect()) as $brand)
                    <a href="/laptop-{{$brand->slug}}-cu" class="brand-item"><img loading="lazy" decoding="async" width="90" height="28" src="/upload/{{ $brand->image_logo }}" alt="{{$brand->name}}"></a>
                    @endforeach
                </div>
            </div>

            <div class="price-filter-scroll mt-2">
                <span class="price-filter-label">{{ ui('home.price_range', 'Khoảng giá:') }}</span>
                <div class="price-tags">
                    @foreach (($home_price_ranges ?? collect()) as $children)
                        <a href="{{ $children->slug . '&laptop=laptop-cu-re-hon-toi-70' }}" class="price-tag">{{ $children->tr('name') }}</a>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-12 p-0-sm">
                <div class="product-grid pb-3">
                    @foreach ($laptop_olds as $laptop)
                    @php
                        $firstColor = optional($laptop->color)->first();
                        $activeCfg = $firstColor ? $firstColor->config->where('active', 1)->first() : null;
                        $countConfig = $firstColor ? $firstColor->config->count() : 0;
                    @endphp
                    @if ($activeCfg)
                        @include('layout.product-card', [
                            'product' => $laptop,
                            'cardColor' => $firstColor,
                            'activeConfig' => $activeCfg,
                            'countConfig' => $countConfig,
                            'extraClasses' => $isGigabytePromoCard($laptop, $activeCfg) ? 'th-giga-promo-card' : '',
                        ])
                    @endif
                    @endforeach
                </div>
                <div class="view-more-container mt-2 mb-4 text-center">
                    <a href="{{ locale_url('/laptop-cu') }}" class="btn-view-more">{{ ui('common.view_all', 'Xem tất cả') }} <b>{{ ui('home.used_laptops', 'Laptop cũ giá tốt') }}</b> <i class="fas fa-angle-right ml-1"></i></a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="container laptop-hang border-box-radius mb-3 p-0 category-block-wrapper">
        <div class="category-block-header pt-3 pb-2">
            <div class="row pb-3">
                <div class="col-sm-12 px-0">
                    <div id="carouselExampleControls" class="carousel slide" data-ride="carousel">
                        <div class="carousel-inner">
                            <div class="carousel-item active">
                                <div class="category-top-banner">
                                    <a href="{{ locale_url('/may-ban-pc-dong-bo') }}"><img loading="lazy" decoding="async" width="1200" height="300" style="width: 100%; height: auto; display: block;" class="d-block" src="/templates/laptopre/assets/images/trang-chu/5.webp" alt="Máy tính đồng bộ"></a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="flex-header-top">
                <h2 class="category-block-title text-primary">{{ ui('home.desktop_pc', 'Máy tính đồng bộ') }}</h2>
                
                <div class="child-categories-scroll">
                    @php
                        $pcs = \Illuminate\Support\Facades\Cache::remember('home_pc_chips_' . current_locale(), 3600, function () {
                            return App\Model\Parameter::withTranslation()->where('parent_id', 440)->get();
                        });
                    @endphp
                    @if(count($pcs))
                        @foreach($pcs as $pc)
                            <a href="/may-ban?{{$pc->slug_name}}={{ $pc->slug_value }}" class="child-cat-item">{{ $pc->value }}</a>
                        @endforeach
                    @endif
                </div>
            </div>

        </div>
        <div class="row">
            <div class="col-md-12 p-0-sm">
                <div class="product-grid pb-3">
                @foreach($maybans as $key_mayban => $mayban)
                    @php
                        $firstColor = optional($mayban->color)->first();
                        $activeCfg = $firstColor ? $firstColor->config->where('active', 1)->first() : null;
                        $countConfig = $firstColor ? $firstColor->config->where('active', 1)->count() : 0;
                    @endphp
                    @if ($activeCfg)
                        @include('layout.product-card', [
                            'product' => $mayban,
                            'cardColor' => $firstColor,
                            'activeConfig' => $activeCfg,
                            'countConfig' => $countConfig,
                        ])
                    @endif
                @endforeach
                </div>
                <div class="view-more-container mt-2 mb-4 text-center">
                    <a href="{{ locale_url('/may-ban-pc-dong-bo') }}" class="btn-view-more">{{ ui('common.view_all', 'Xem tất cả') }} <b>{{ ui('home.desktop_pc', 'Máy tính đồng bộ') }}</b> <i class="fas fa-angle-right ml-1"></i></a>
                </div>
            </div>
        </div>
    </div>
    <div class="container laptop-hang border-box-radius mb-3 p-0 category-block-wrapper">
        <div class="category-block-header pt-3 pb-2">
            <div class="row pb-3">
                <div class="col-sm-12 px-0">
                    <div id="carouselExampleControls" class="carousel slide" data-ride="carousel">
                        <div class="carousel-inner">
                            <div class="carousel-item active">
                                <div class="category-top-banner">
                                    <a href="{{ locale_url('/man-hinh-may-tinh') }}"><img loading="lazy" decoding="async" width="1200" height="300" style="width: 100%; height: auto; display: block;" class="d-block" src="/templates/laptopre/assets/images/trang-chu/6.webp" alt="Màn hình máy tính"></a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="flex-header-top">
                <h2 class="category-block-title text-primary">{{ ui('home.monitors', 'Màn hình máy tính') }}</h2>
                
                <div class="child-categories-scroll">
                    @php
                        $screens = \Illuminate\Support\Facades\Cache::remember('home_screen_chips_' . current_locale(), 3600, function () {
                            return App\Model\Parameter::withTranslation()->where('parent_id', 641)->orderBy('position', 'asc')->get();
                        });
                    @endphp
                    @if(count($screens))
                        @foreach($screens as $screen)
                            <a href="/man-hinh-may-tinh-{{ str_replace('man-hinh-', '', $screen->slug_value) }}" class="child-cat-item">
                            @if($screen->icon && $screen->icon != 'category/no-image.png')
                                <img loading="lazy" decoding="async" width="70" height="20" src="/upload/{{ $screen->icon }}" alt="{{ $screen->value }}" style="max-height: 20px; width: auto; object-fit: contain;">
                            @else
                                {{ $screen->value }}
                            @endif
                            </a>
                        @endforeach
                    @endif
                </div>
            </div>

        </div>
        <div class="row">
            <div class="col-md-12 p-0-sm">
                <div class="product-grid pb-3">
                @foreach($manhinhs as $key_manhinh => $manhinh)
                    @php
                        $firstColor = optional($manhinh->color)->first();
                        $activeCfg = $firstColor ? $firstColor->config->where('active', 1)->first() : null;
                        $countConfig = $firstColor ? $firstColor->config->where('active', 1)->count() : 0;
                    @endphp
                    @if ($activeCfg)
                        @include('layout.product-card', [
                            'product' => $manhinh,
                            'cardColor' => $firstColor,
                            'activeConfig' => $activeCfg,
                            'countConfig' => $countConfig,
                        ])
                    @endif
                @endforeach
                </div>
                <div class="view-more-container mt-2 mb-4 text-center">
                    <a href="{{ locale_url('/man-hinh-may-tinh') }}" class="btn-view-more">{{ ui('common.view_all', 'Xem tất cả') }} <b>{{ ui('home.monitors', 'Màn hình máy tính') }}</b> <i class="fas fa-angle-right ml-1"></i></a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="container laptop-hang border-box-radius mb-3 p-0 category-block-wrapper">
        <div class="category-block-header pt-3 pb-2">
            <div class="row pb-3">
                <div class="col-sm-12 px-0">
                    <div id="carouselExampleControls" class="carousel slide" data-ride="carousel">
                        <div class="carousel-inner">
                            <div class="carousel-item active">
                                <div class="category-top-banner">
                                    <a href="{{ locale_url('/linh-kien-pc') }}"><img loading="lazy" decoding="async" width="1200" height="300" style="width: 100%; height: auto; display: block;" class="d-block" src="/templates/laptopre/assets/images/trang-chu/8.webp" alt="Linh kiện PC"></a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="flex-header-top">
                <h2 class="category-block-title text-primary">{{ ui('home.pc_components', 'Linh kiện PC') }}</h2>
                
                <div class="child-categories-scroll">
                    @if(isset($a_pc_types) && count($a_pc_types))
                        @foreach($a_pc_types as $apc_type)
                            <a href="{{$apc_type->slug}}" class="child-cat-item">{{ $apc_type->tr('name') }}</a>
                        @endforeach
                    @endif
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-12 p-0-sm">
                <div class="product-grid pt-2 pb-3">
                    @foreach($apcs as $key_apc => $apc)
                        @php
                            $firstColor = optional($apc->color)->first();
                            $activeCfg = $firstColor ? $firstColor->config->where('active', 1)->first() : null;
                            $countConfig = $firstColor ? $firstColor->config->where('active', 1)->count() : 0;
                        @endphp
                        @if ($activeCfg)
                            @include('layout.product-card', [
                                'product' => $apc,
                                'cardColor' => $firstColor,
                                'activeConfig' => $activeCfg,
                                'countConfig' => $countConfig,
                            ])
                        @endif
                    @endforeach
                </div>
                <div class="view-more-container mt-2 mb-4 text-center">
                    <a href="{{ locale_url('/linh-kien-pc') }}" class="btn-view-more">{{ ui('common.view_all', 'Xem tất cả') }} <b>{{ ui('home.pc_components', 'Linh kiện PC') }}</b> <i class="fas fa-angle-right ml-1"></i></a>
                </div>
                
            </div>
        </div>
    </div>

        <div class="container laptop-hang border-box-radius mb-3 p-0 category-block-wrapper">

            <div class="category-block-header pt-3 pb-2">
                <div class="flex-header-top">
                    <h2 class="category-block-title text-primary">{{ ui('home.laptop_parts', 'Linh kiện laptop') }}</h2>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12 p-0-sm">
                    <div class="product-grid pt-2 pb-3">
                    @foreach($alaptops as $key_adevice => $alaptop)
                        @php
                            $firstColor = optional($alaptop->color)->first();
                            $activeCfg = $firstColor ? $firstColor->config->where('active', 1)->first() : null;
                            $countConfig = $firstColor ? $firstColor->config->where('active', 1)->count() : 0;
                        @endphp
                        @if ($activeCfg)
                            @include('layout.product-card', [
                                'product' => $alaptop,
                                'cardColor' => $firstColor,
                                'activeConfig' => $activeCfg,
                                'countConfig' => $countConfig,
                            ])
                        @endif
                    @endforeach
                    </div>
                    <div class="view-more-container mt-2 mb-4 text-center">
                        <a href="{{ locale_url('/linh-kien-laptop') }}" class="btn-view-more">{{ ui('common.view_all', 'Xem tất cả') }} <b>{{ ui('home.laptop_parts', 'Linh kiện laptop') }}</b> <i class="fas fa-angle-right ml-1"></i></a>
                    </div>
                    
                </div>
            </div>
        </div>


        <div class="container border-box-radius mb-3 p-0 category-block-wrapper">
            <div class="category-block-header pt-3 pb-2 px-3">
                <div class="flex-header-top">
                    <h2 class="category-block-title text-primary">{{ ui('home.other_categories', 'Danh mục sản phẩm khác') }}</h2>
                </div>
            </div>
            <div class="other-categories-grid">   
                @foreach ($request_categories as $category)
                <a href="{{ locale_url($category->slug) }}" class="other-cat-item">
                    <div class="img-wrapper"><img loading="lazy" decoding="async" width="80" height="80" src="/upload/{{ $category->image }}" alt="{{ $category->tr('name') }}"></div>
                    <span>{{ $category->tr('name') }}</span>
                </a>
                @endforeach

            </div>
        </div>

        <div class="container blog-section border-box-radius mb-3 p-0 category-block-wrapper">
            <div class="row m-0 p-3">
                <div class="col-lg-8 col-md-12 p-0-sm mb-4 mb-lg-0 pr-lg-4">
                    <div class="pb-2 mb-3 border-bottom">
                        <h2 class="category-block-title text-primary">{{ ui('home.laptop_tips', 'Kinh nghiệm về laptop') }}</h2>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-7 mb-3 mb-md-0">
                            <a href="{{ locale_url(route('laptop.blog.detail', [$newPostExp->slug, $newPostExp->id], false)) }}" class="blog-card-large">
                                <div class="blog-thumb">
                                    <img loading="lazy" decoding="async" width="400" height="240" src="/upload/{{ $newPostExp->picture }}" alt="{{ $newPostExp->tr('title') }}">
                                </div>
                                <div class="blog-content pt-3">
                                    <span class="blog-date"><i class="far fa-calendar-alt mr-1"></i>{{ date('d-m-Y', strtotime($newPostExp->created_at)) }}</span>
                                    <h3 class="blog-title line-clamp-3">{{ $newPostExp->tr('title') }}</h3>
                                </div>
                            </a>
                        </div>
                        
                        <div class="col-md-5">
                            <div class="blog-list-vertical">
                                @foreach ($newPostExpHot as $newPostExpHotItem)
                                <a href="{{ locale_url(route('laptop.blog.detail', [$newPostExpHotItem->slug, $newPostExpHotItem->id], false)) }}" class="blog-list-item">
                                    <div class="blog-thumb-small">
                                        <img loading="lazy" decoding="async" width="120" height="80" src="/upload/{{ $newPostExpHotItem->picture }}" alt="{{ $newPostExpHotItem->tr('title') }}">
                                    </div>
                                    <div class="blog-info">
                                        <h4 class="blog-title line-clamp-2">{{ $newPostExpHotItem->tr('title') }}</h4>
                                    </div>
                                </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-12 p-0-sm pl-lg-4 blog-right-column">
                    <div class="pb-2 mb-3 border-bottom">
                        <h2 class="category-block-title text-primary">{{ ui('home.latest_news', 'Tin tức mới') }}</h2>
                    </div>
                        <a href="{{ locale_url(route('laptop.blog.detail', [$newPost->slug, $newPost->id], false)) }}" class="blog-card-medium mb-3 d-block">
                            <div class="blog-thumb">
                                <img loading="lazy" decoding="async" width="400" height="240" src="/upload/{{ $newPost->picture }}" alt="{{ $newPost->tr('title') }}">
                            </div>
                            <div class="blog-content pt-2">
                                <h4 class="blog-title line-clamp-2">{{ $newPost->tr('title') }}</h4>
                            </div>
                        </a>
                        <div class="blog-list-vertical">
                            @foreach ($listPostHot as $listPostHotItem)
                            <a href="{{ locale_url(route('laptop.blog.detail', [$listPostHotItem->slug, $listPostHotItem->id], false)) }}" class="blog-list-item">
                                <div class="blog-thumb-small">
                                    <img loading="lazy" decoding="async" width="120" height="80" src="/upload/{{ $listPostHotItem->picture }}" alt="{{ $listPostHotItem->tr('title') }}">
                                </div>
                                <div class="blog-info">
                                    <h4 class="blog-title line-clamp-2">{{ $listPostHotItem->tr('title') }}</h4>
                                </div>
                            </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

    <!-- Modal Chính sách Trang chủ -->
<div class="modal fade th-policy-modal" id="view-policy" tabindex="-1" role="dialog" aria-labelledby="policy-title" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="policy-title"></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ ui('common.close', 'Đóng') }}">
                    <span aria-hidden="true">&times;<span class="close-css">{{ ui('common.close', 'Đóng') }}</span></span>
                </button>
            </div>
            <div class="modal-body" id="policy-content"></div>
            <div class="modal-footer">
                <a href="#" id="policy-detail-link" class="btn btn-primary btn-sm d-none" target="_blank" rel="noopener">
                    <span>{{ ui('common.view_details', 'Xem trang chi tiết') }}</span> <i class="fas fa-arrow-right ml-1"></i>
                </a>
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">{{ ui('common.close', 'Đóng') }}</button>
            </div>
        </div>
    </div>
</div>

<template id="th-b2b-policy-template">
@if(app()->getLocale() === 'en')
    <div class="anw-body th-b2b-modal-body">
        <p class="th-b2b-lead"><strong>Thanh Huong Technology (laptopre.vn)</strong> provides dedicated B2B procurement solutions for enterprises, schools, government agencies, and project contractors nationwide.</p>
        <div class="th-b2b-grid">
            <div class="th-b2b-card">
                <h6><i class="fas fa-file-invoice-dollar"></i> Full VAT Invoice &amp; Transparent Quotation</h6>
                <p>100% genuine products with full 10% VAT e-invoices, CO/CQ certificates upon request, and fast project quotation export within 15 minutes.</p>
            </div>
            <div class="th-b2b-card">
                <h6><i class="fas fa-percentage"></i> Volume &amp; Project Discounts</h6>
                <p>Tiered preferential pricing for bulk orders (from 3+ units), long-term framework contracts, and dedicated account management.</p>
            </div>
            <div class="th-b2b-card">
                <h6><i class="fas fa-handshake"></i> Flexible Payment &amp; Credit Terms</h6>
                <p>Supports bank transfer, public-sector treasury contracts, and deferred payment terms (credit limit) for verified corporate partners.</p>
            </div>
            <div class="th-b2b-card">
                <h6><i class="fas fa-tools"></i> Onsite Demo &amp; Priority Warranty</h6>
                <p>Free software setup, asset tagging, onsite demo/evaluation units, loaner devices during warranty handling, and nationwide door-to-door delivery.</p>
            </div>
        </div>
        <div class="th-b2b-contact-box">
            <strong>Direct B2B Contact:</strong> Hotline <a href="tel:0968886363">096 888 63 63</a> / <a href="tel:0949121368">0949 121 368</a> &bull; Email: <a href="mailto:sale@laptopre.vn">sale@laptopre.vn</a>
        </div>
    </div>
@else
    <div class="anw-body th-b2b-modal-body">
        <p class="th-b2b-lead"><strong>Thanh Hương Technology (laptopre.vn)</strong> cung cấp giải pháp mua sắm thiết bị CNTT chuyên biệt dành cho Doanh nghiệp, Trường học, Cơ quan nhà nước và Dự án trên toàn quốc.</p>
        <div class="th-b2b-grid">
            <div class="th-b2b-card">
                <h6><i class="fas fa-file-invoice-dollar"></i> Xuất hóa đơn VAT &amp; Báo giá chuẩn dự án</h6>
                <p>Cam kết 100% hàng chính hãng, xuất đầy đủ hóa đơn đỏ VAT, cung cấp hồ sơ năng lực, CO/CQ (khi dự án yêu cầu) và gửi báo giá nhanh chóng.</p>
            </div>
            <div class="th-b2b-card">
                <h6><i class="fas fa-percentage"></i> Chiết khấu cao theo số lượng</h6>
                <p>Chính sách giá sỉ ưu đãi ngay từ đơn hàng 3 máy trở lên, chiết khấu sâu cho lô máy văn phòng, phòng lab, IT doanh nghiệp và hợp đồng khung dài hạn.</p>
            </div>
            <div class="th-b2b-card">
                <h6><i class="fas fa-handshake"></i> Thanh toán &amp; Công nợ linh hoạt</h6>
                <p>Hỗ trợ chuyển khoản doanh nghiệp, hợp đồng trọn gói, nghiệm thu bàn giao trước — thanh toán sau (công nợ) với đối tác doanh nghiệp lâu năm.</p>
            </div>
            <div class="th-b2b-card">
                <h6><i class="fas fa-tools"></i> Demo tận nơi &amp; Bảo hành ưu tiên</h6>
                <p>Hỗ trợ mượn máy demo trải nghiệm trước khi chốt đơn, cài đặt sẵn phần mềm theo yêu cầu, giao hàng miễn phí và bảo hành ưu tiên cho doanh nghiệp.</p>
            </div>
        </div>
        <div class="th-b2b-contact-box">
            <strong>Liên hệ Phòng Dự Án &amp; Doanh Nghiệp (B2B):</strong> Hotline <a href="tel:0968886363">096 888 63 63</a> / <a href="tel:0949121368">0949 121 368</a> &bull; Email: <a href="mailto:sale@laptopre.vn">sale@laptopre.vn</a>
        </div>
    </div>
@endif
</template>

@if($lbanner->popup_active == 1)
<div id="myModal-pop-up" class="modal fade">
      <div class="modal-dialog modal-dialog-pop-up modal-dialog-centered">
        <div class="modal-content-pop-up modal-content">
          <div class="modal-dialog-pop-up-btn">
            <button type="button" class="close" data-dismiss="modal">
              <div id="popupContactClose" href="javascript:;">
                <a style="cursor: pointer; font-size: 45px; color: red">[x]</a>
              </div>
            </button>
          </div>
          <div class="modal-body-pop-up">
            <p id="contactArea">
              <a href="{{ $lbanner->popup_index }}" target="_blank"
                ><img loading="lazy"
                  src="/upload/{{ $banner->popup_index }}"
                  width="1"
                  height="1"
                  alt="banner popup"
                  class="loading"
                  data-was-processed="true"
              /></a>
            </p>
          </div>
        </div>
      </div>
    </div>
     <script>
      $(document).ready(function () {
        setTimeout(function () {
          $("#myModal-pop-up").modal("show");
        }, 1000);
      });
    </script>

@endif
<script>
    (function() {
        var policyBaseUrl = @json(locale_url('/cac-cau-hoi-thuong-gap'));
        var defaultLoadingHtml = '<div class="th-lazy-loading-box"><i class="fas fa-spinner fa-spin"></i> ' + @json(ui('common.loading', 'Đang tải...')) + '</div>';
        var defaultErrorHtml = '<div class="th-lazy-loading-box text-danger">' + @json(ui('common.error_try_again', 'Có lỗi xảy ra, vui lòng thử lại sau!')) + '</div>';
        var defaultDetailText = @json(ui('common.view_details', 'Xem trang chi tiết'));
        var policyCache = window.__thPolicyCache = window.__thPolicyCache || {};
        var activePolicyXhr = null;

        function setPolicyDetailLink(url, label) {
            var linkEl = document.getElementById('policy-detail-link');
            if (!linkEl) return;
            if (url && url !== '#' && url !== 'javascript:void(0)') {
                linkEl.href = url;
                var span = linkEl.querySelector('span');
                if (span) span.textContent = label || defaultDetailText;
                linkEl.classList.remove('d-none');
            } else {
                linkEl.href = '#';
                linkEl.classList.add('d-none');
            }
        }

        function openPolicyModalShell(title, bodyHtml, detailUrl, detailLabel) {
            var titleEl = document.getElementById('policy-title');
            var bodyEl = document.getElementById('policy-content');
            if (titleEl) titleEl.textContent = title || '';
            if (bodyEl) {
                bodyEl.innerHTML = bodyHtml || '';
                bodyEl.scrollTop = 0;
            }
            setPolicyDetailLink(detailUrl, detailLabel);
            if (window.jQuery && window.jQuery.fn && window.jQuery.fn.modal) {
                window.jQuery('#view-policy').modal('show');
            }
        }

        window.openHomeB2bModal = function(opts) {
            opts = opts || {};
            var tpl = document.getElementById('th-b2b-policy-template');
            var html = tpl ? tpl.innerHTML : '';
            openPolicyModalShell(
                opts.title || @json(ui('home.b2b_modal_title', 'Chính sách Bán hàng Doanh nghiệp (B2B) - Thanh Hương Technology')),
                html,
                opts.detailUrl || @json(locale_url('/ban-hang-doanh-nghiep')),
                opts.detailLabel || @json(ui('home.go_to_b2b', 'Đi tới trang Bán hàng Doanh nghiệp'))
            );
            return false;
        };

        window.getPolicy = function(id, opts) {
            opts = opts || {};
            if (!id) return false;
            var cacheKey = String(id);
            if (policyCache[cacheKey]) {
                var cached = policyCache[cacheKey];
                openPolicyModalShell(
                    opts.title || cached[0],
                    cached[1],
                    opts.detailUrl || cached[2] || '',
                    opts.detailLabel || ''
                );
                return false;
            }

            if (activePolicyXhr && typeof activePolicyXhr.abort === 'function') {
                try { activePolicyXhr.abort(); } catch (e) {}
            }

            openPolicyModalShell(opts.title || @json(ui('common.policy', 'Chính sách')), defaultLoadingHtml, opts.detailUrl || '', opts.detailLabel || '');

            activePolicyXhr = $.ajax({
                url: policyBaseUrl.replace(/\/+$/, '') + '/' + encodeURIComponent(id),
                method: 'GET',
                dataType: 'json',
                success: function(data) {
                    if (Array.isArray(data) && (data[0] || data[1])) {
                        policyCache[cacheKey] = data;
                        var finalTitle = (data[0] && String(data[0]).trim() !== '') ? data[0] : (opts.title || '');
                        var finalUrl = opts.detailUrl || data[2] || '';
                        var titleEl = document.getElementById('policy-title');
                        var bodyEl = document.getElementById('policy-content');
                        if (titleEl && finalTitle) titleEl.textContent = finalTitle;
                        if (bodyEl) {
                            bodyEl.innerHTML = data[1] || '';
                            bodyEl.scrollTop = 0;
                        }
                        setPolicyDetailLink(finalUrl, opts.detailLabel || '');
                    } else {
                        var bodyElEmpty = document.getElementById('policy-content');
                        if (bodyElEmpty) bodyElEmpty.innerHTML = defaultErrorHtml;
                    }
                },
                error: function(xhr, status) {
                    if (status === 'abort') return;
                    var bodyElErr = document.getElementById('policy-content');
                    if (bodyElErr) bodyElErr.innerHTML = defaultErrorHtml;
                }
            });
            return false;
        };

        document.addEventListener('DOMContentLoaded', function() {
            const wrapper = document.querySelector('.icon-sanpham .col-sm-12');
            const slider = document.querySelector('.icon-sanpham .col-sm-12 > div');

            if (!slider || !wrapper) return;

            let dragSuppressClick = false;

            const prevBtn = document.createElement('button');
            prevBtn.type = 'button';
            prevBtn.className = 'icon-nav-btn icon-nav-prev';
            prevBtn.setAttribute('aria-label', 'Previous');
            prevBtn.innerHTML = '<i class="fas fa-chevron-left"></i>';

            const nextBtn = document.createElement('button');
            nextBtn.type = 'button';
            nextBtn.className = 'icon-nav-btn icon-nav-next';
            nextBtn.setAttribute('aria-label', 'Next');
            nextBtn.innerHTML = '<i class="fas fa-chevron-right"></i>';

            wrapper.appendChild(prevBtn);
            wrapper.appendChild(nextBtn);

            function toggleNavButtons() {
                const maxScrollLeft = slider.scrollWidth - slider.clientWidth;

                if (maxScrollLeft <= 4) {
                    prevBtn.classList.add('is-hidden');
                    nextBtn.classList.add('is-hidden');
                    return;
                }

                if (slider.scrollLeft <= 2) {
                    prevBtn.classList.add('is-hidden');
                } else {
                    prevBtn.classList.remove('is-hidden');
                }

                if (slider.scrollLeft >= maxScrollLeft - 5) {
                    nextBtn.classList.add('is-hidden');
                } else {
                    nextBtn.classList.remove('is-hidden');
                }
            }

            prevBtn.addEventListener('click', () => {
                slider.scrollBy({ left: -(slider.clientWidth * 0.7 || 240), behavior: 'smooth' });
            });

            nextBtn.addEventListener('click', () => {
                slider.scrollBy({ left: (slider.clientWidth * 0.7 || 240), behavior: 'smooth' });
            });

            slider.addEventListener('scroll', toggleNavButtons, { passive: true });
            window.addEventListener('resize', toggleNavButtons, { passive: true });
            window.requestAnimationFrame(toggleNavButtons);

            let isDown = false;
            let startX = 0;
            let scrollLeft = 0;
            let isDragging = false;

            slider.addEventListener('mousedown', (e) => {
                isDown = true;
                isDragging = false;
                dragSuppressClick = false;
                slider.classList.add('is-dragging');
                startX = e.pageX - slider.offsetLeft;
                scrollLeft = slider.scrollLeft;
            });

            slider.addEventListener('mouseleave', () => {
                isDown = false;
                slider.classList.remove('is-dragging');
            });

            slider.addEventListener('mouseup', () => {
                isDown = false;
                slider.classList.remove('is-dragging');
                if (isDragging) {
                    dragSuppressClick = true;
                    setTimeout(function() { dragSuppressClick = false; }, 80);
                }
                isDragging = false;
            });

            slider.addEventListener('mousemove', (e) => {
                if (!isDown) return;
                const x = e.pageX - slider.offsetLeft;
                const walk = (x - startX);
                if (Math.abs(walk) > 4) {
                    isDragging = true;
                }
                if (isDragging) {
                    slider.scrollLeft = scrollLeft - (walk * 1.5);
                }
            });

            slider.addEventListener('click', (e) => {
                const item = e.target.closest ? e.target.closest('.js-home-policy-item') : null;
                if (!item) return;

                if (dragSuppressClick || isDragging) {
                    e.preventDefault();
                    e.stopPropagation();
                    return;
                }

                // Cho phép Ctrl/Cmd/Shift + click hoặc chuột giữa mở tab mới như link bình thường
                if (e.ctrlKey || e.metaKey || e.shiftKey || e.button === 1) {
                    return;
                }

                e.preventDefault();
                const opts = {
                    title: item.getAttribute('data-title') || '',
                    detailUrl: item.getAttribute('data-detail-url') || item.getAttribute('href') || '',
                    detailLabel: item.getAttribute('data-detail-label') || ''
                };
                if (item.getAttribute('data-modal-type') === 'b2b') {
                    window.openHomeB2bModal(opts);
                    return;
                }
                const pid = item.getAttribute('data-policy-id');
                if (pid) {
                    window.getPolicy(pid, opts);
                }
            });
        });

        document.addEventListener('DOMContentLoaded', function() {
            var featTrack = document.getElementById('thFeaturedTrack');
            var featBar = document.getElementById('thFeaturedProgressBar');
            if (featTrack && featBar) {
                var updateFeatProgress = function() {
                    var maxScroll = featTrack.scrollWidth - featTrack.clientWidth;
                    if (maxScroll <= 4) {
                        featBar.style.width = '100%';
                        featBar.style.transform = 'translateX(0)';
                        return;
                    }
                    var ratio = Math.max(0, Math.min(1, featTrack.scrollLeft / maxScroll));
                    var thumbWidthPct = Math.max(36, Math.round((featTrack.clientWidth / featTrack.scrollWidth) * 100));
                    var travelPct = 100 - thumbWidthPct;
                    featBar.style.width = thumbWidthPct + '%';
                    featBar.style.transform = 'translateX(' + (ratio * (travelPct / (thumbWidthPct / 100))).toFixed(1) + '%)';
                };
                featTrack.addEventListener('scroll', updateFeatProgress, { passive: true });
                window.addEventListener('resize', updateFeatProgress, { passive: true });
                updateFeatProgress();
            }
        });
    })();
</script>
@stop
@section('dynamic')
    <script>
     dataLayer.push({
        'event': 'view_home',
        'remarketing_data': {      
           'ecomm_pagetype': 'home'
        }
       });
    </script>
@endsection
