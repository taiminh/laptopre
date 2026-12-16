@extends('templates.laptop.master')
@php
    $heroPromoBanners = \App\Support\PromoBannerResolver::forSlot('hero_main', [
        'page'   => 'home',
        'scopes' => ['home'],
    ]);
    $isTrueDedicatedMobileAsset = function (string $mobUrl, string $deskUrl): bool {
        if ($mobUrl === '' || \App\Support\ResponsiveImageHelper::normalizeImgKey($mobUrl) === \App\Support\ResponsiveImageHelper::normalizeImgKey($deskUrl)) {
            return false;
        }
        $rel = ltrim((string) strtok($mobUrl, '?'), '/');
        if ($rel !== '' && !preg_match('#^https?://#i', $rel)) {
            return (bool) \Illuminate\Support\Facades\Cache::remember('hero_mob_ratio_v1_' . md5($rel), 3600, function () use ($rel) {
                $abs = public_path($rel);
                if (is_file($abs)) {
                    $sz = @getimagesize($abs);
                    if ($sz && !empty($sz[0]) && !empty($sz[1])) {
                        // Ảnh Mobile riêng chuẩn 1080x540 (2:1); nếu upload ảnh ngang tỉ lệ Desktop (> 2.28:1 như 1220x468) thì coi là ảnh Desktop
                        return ((float) $sz[0] / (float) $sz[1]) <= 2.28;
                    }
                }
                return true;
            });
        }
        return true;
    };

    $validHeroPromos = [];
    $promoDedicatedMobCount = 0;
    foreach ($heroPromoBanners as $__hpb) {
        $__d = trim((string) $__hpb->resolveDesktopImage());
        if ($__d === '') {
            continue;
        }
        $__m = trim((string) $__hpb->resolveMobileImage());
        $__hasOwnMob = $isTrueDedicatedMobileAsset($__m, $__d);
        if ($__hasOwnMob) {
            $promoDedicatedMobCount++;
        }
        $validHeroPromos[] = ['model' => $__hpb, 'desktop' => $__d, 'mobile' => $__hasOwnMob ? $__m : ''];
    }

    $validLegacySlides = [];
    $legacyDedicatedMobCount = 0;
    if (count($validHeroPromos) === 0 && isset($first_slide) && $first_slide->isNotEmpty()) {
        foreach (range(0, 8) as $__lIdx) {
            $__sItem = $first_slide->where('key', 'like', 'first_slide' . $__lIdx)->first();
            $__d = $__sItem ? trim((string) $__sItem->value) : '';
            if ($__d === '') {
                continue;
            }
            $__m = $__sItem ? trim((string) $__sItem->rawMobileValue()) : '';
            $__hasOwnMob = $isTrueDedicatedMobileAsset($__m, $__d);
            if ($__hasOwnMob) {
                $legacyDedicatedMobCount++;
            }
            $__lItem = $first_slide->where('key', 'like', 'first_link' . $__lIdx)->first();
            $validLegacySlides[] = [
                'desktop' => $__d,
                'mobile'  => $__hasOwnMob ? $__m : '',
                'href'    => $__lItem ? $__lItem->value : '',
                'alt'     => 'Featured promotion slide ' . ($__lIdx + 1),
            ];
        }
    }

    // Chỉ bật khung kích thước Mobile riêng khi ĐỦ 100% slide đều đã được upload ảnh Mobile riêng;
    // ngược lại dùng chung bộ ảnh Desktop full-size nguyên tỉ lệ (không cắt chữ hai bên, không bóp méo).
    if (count($validHeroPromos) > 0) {
        $useDedicatedMobileHero = ($promoDedicatedMobCount === count($validHeroPromos));
        $preloadDesktopUrl = $validHeroPromos[0]['desktop'];
        $preloadMobileUrl  = $useDedicatedMobileHero ? $validHeroPromos[0]['mobile'] : $validHeroPromos[0]['desktop'];
    } elseif (count($validLegacySlides) > 0) {
        $useDedicatedMobileHero = ($legacyDedicatedMobCount === count($validLegacySlides));
        $preloadDesktopUrl = $validLegacySlides[0]['desktop'];
        $preloadMobileUrl  = $useDedicatedMobileHero ? $validLegacySlides[0]['mobile'] : $validLegacySlides[0]['desktop'];
    } else {
        $useDedicatedMobileHero = false;
        $preloadDesktopUrl = '';
        $preloadMobileUrl  = '';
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

@stop

@section('content')
    <!-- Banerr -->
    <h1 class="sr-only">{{ ui('home.seo_h1', 'Thanh Hương Technology - Laptop, PC, Màn Hình & Phụ Kiện Chính Hãng Giá Tốt') }}</h1>
    @php
        $homeIsEn = (function_exists('current_locale') && current_locale() === 'en');
        $featuredCategoriesList = isset($featured_categories) && is_array($featured_categories) ? $featured_categories : [];
        $desktopHeroSlides = [];
        $mobileHeroSlides = [];
        if (count($validHeroPromos) > 0) {
            foreach ($validHeroPromos as $vhp) {
                $hpb = $vhp['model'];
                $imgD = $vhp['desktop'];
                $imgM = $useDedicatedMobileHero ? $vhp['mobile'] : $imgD;
                $desktopHeroSlides[] = [
                    'src'     => $imgD,
                    'srcset'  => $useDedicatedMobileHero ? ($imgM . ' 760w, ' . $imgD . ' 1220w') : '',
                    'href'    => $hpb->resolveLink(),
                    'alt'     => $hpb->resolveAlt(),
                    'new_tab' => (bool) $hpb->open_new_tab,
                ];
                $mobileHeroSlides[] = [
                    'src'     => $imgM,
                    'srcset'  => '',
                    'href'    => $hpb->resolveLink(),
                    'alt'     => $hpb->resolveAlt(),
                    'new_tab' => (bool) $hpb->open_new_tab,
                ];
            }
        } elseif (count($validLegacySlides) > 0) {
            foreach ($validLegacySlides as $vls) {
                $imgD = $vls['desktop'];
                $imgM = $useDedicatedMobileHero ? $vls['mobile'] : $imgD;
                $desktopHeroSlides[] = [
                    'src'     => $imgD,
                    'srcset'  => $useDedicatedMobileHero ? ($imgM . ' 760w, ' . $imgD . ' 1220w') : '',
                    'href'    => $vls['href'],
                    'alt'     => $vls['alt'],
                    'new_tab' => false,
                ];
                $mobileHeroSlides[] = [
                    'src'     => $imgM,
                    'srcset'  => '',
                    'href'    => $vls['href'],
                    'alt'     => $vls['alt'],
                    'new_tab' => false,
                ];
            }
        }

        $trustItems = [];
        $normalizeTrustIcon = function ($rawIcon, $title, $fallbackIcon) {
            $raw = trim((string) $rawIcon);
            $tLower = mb_strtolower((string) $title, 'UTF-8');
            if (strpos($tLower, 'trả góp') !== false || strpos($tLower, 'installment') !== false) {
                return 'fas fa-percentage';
            }
            if (strpos($tLower, 'thanh toán') !== false || strpos($tLower, 'payment') !== false) {
                return 'fas fa-credit-card';
            }
            if (strpos($tLower, 'liên hệ') !== false || strpos($tLower, 'contact') !== false || strpos($tLower, 'tư vấn') !== false) {
                return 'fas fa-headset';
            }
            if (strpos($tLower, 'bảo hành') !== false || strpos($tLower, 'warranty') !== false) {
                return 'fas fa-shield-alt';
            }
            if (strpos($tLower, 'đổi') !== false || strpos($tLower, 'thu cũ') !== false || strpos($tLower, 'trade') !== false) {
                return 'fas fa-sync-alt';
            }
            if (strpos($tLower, 'giao hàng') !== false || strpos($tLower, 'vận chuyển') !== false || strpos($tLower, 'ship') !== false) {
                return 'fas fa-shipping-fast';
            }
            if ($raw !== '' && strpos($raw, 'fa-') !== false) {
                if (preg_match('/^(fas|far|fab|fal)\s+fa-/', $raw)) {
                    return $raw;
                }
                if (strpos($raw, 'fa ') === 0) {
                    return 'fas ' . trim(substr($raw, 3));
                }
                if (strpos($raw, 'fa-') === 0) {
                    return 'fas ' . $raw;
                }
            }
            return $fallbackIcon;
        };
        $formatTrustHtml = function ($title) {
            $safe = e((string) $title);
            $patterns = [
                '/(Đà Nẵng\s*·\s*HN\s*·\s*HCM|Học sinh\s*-\s*Sinh viên|Trả Góp|thanh toán|Doanh nghiệp\s*\(VAT\)|VAT|ĐN\s*·\s*HN\s*·\s*HCM|Education\s*&amp;\s*B2B|Corporate Quote|\d+\s*(?:Chi nhánh|Branches|tháng|năm|giờ|%|\+\+))/ui',
            ];
            return preg_replace($patterns[0], '<strong class="th-ts-hl">$1</strong>', $safe);
        };
        $trustTones = ['blue', 'amber', 'cyan', 'emerald', 'indigo', 'coral'];
        $trustItems[] = [
            'type' => 'link', 'id' => 'branches',
            'title' => $homeIsEn ? '4 Branches: ĐN · HN · HCM' : 'Hệ thống 4 Chi nhánh: Đà Nẵng · HN · HCM',
            'url' => locale_url('/cau-hoi-thuong-gap/chi-nhanh-cac-cua-hang-thanh-huong'),
            'icon' => 'fas fa-map-marker-alt',
            'tone' => 'blue',
        ];
        if (isset($b2sPolicy) && $b2sPolicy) {
            $b2sTitle = $homeIsEn ? ($b2sPolicy->question_en ?: 'Education & B2B Deals') : 'Ưu đãi Học sinh - Sinh viên';
            $trustItems[] = [
                'type' => 'policy', 'id' => $b2sPolicy->id, 'title' => $b2sTitle,
                'url' => locale_url('/cac-cau-hoi-thuong-gap/' . ($homeIsEn && $b2sPolicy->slug_en ? $b2sPolicy->slug_en : $b2sPolicy->slug)),
                'icon' => 'fas fa-graduation-cap',
                'tone' => 'amber',
            ];
        }
        $trustIcons = ['fas fa-headset', 'fas fa-percentage', 'fas fa-credit-card', 'fas fa-shield-alt', 'fas fa-sync-alt'];
        $tIdx = 0;
        foreach (($listQuestion ?? collect())->merge($extraHomePolicies ?? collect()) as $polItem) {
            if (count($trustItems) >= 5) break;
            if (isset($b2sPolicy) && $b2sPolicy && (int) $polItem->id === (int) $b2sPolicy->id) continue;
            $pTitle = $homeIsEn ? ($polItem->question_en ?: $polItem->tr('question')) : $polItem->tr('question');
            $pSlug = ($homeIsEn && !empty($polItem->slug_en)) ? $polItem->slug_en : $polItem->slug;
            $trustItems[] = [
                'type' => 'policy', 'id' => $polItem->id, 'title' => $pTitle,
                'url' => !empty($polItem->link) ? $polItem->link : locale_url('/cac-cau-hoi-thuong-gap/' . $pSlug),
                'icon' => $normalizeTrustIcon($polItem->font_awesome ?? '', $pTitle, $trustIcons[$tIdx % count($trustIcons)]),
                'tone' => $trustTones[(count($trustItems)) % count($trustTones)],
            ];
            $tIdx++;
        }
        $trustItems[] = [
            'type' => 'b2b', 'id' => 'b2b',
            'title' => $homeIsEn ? 'B2B Corporate Quote (VAT)' : 'Báo giá Doanh nghiệp (VAT)',
            'url' => locale_url('/ban-hang-doanh-nghiep'),
            'icon' => 'fas fa-building',
            'tone' => 'indigo',
        ];
    @endphp

    {{-- 1. HERO BANNER FULL-WIDTH (DESKTOP) --}}
    <section class="container th-hero-desktop baner-header d-none d-lg-block" aria-label="{{ ui('home.hero_banners', 'Banner nổi bật') }}">
        @if(count($desktopHeroSlides) > 0)
        <div id="carouselExampleIndicators" class="carousel slide th-hero-carousel" data-ride="carousel" data-interval="3600">
            @if(count($desktopHeroSlides) > 1)
            <ol class="carousel-indicators th-hero-dots">
                @foreach($desktopHeroSlides as $dotIdx => $unused)
                <li data-target="#carouselExampleIndicators" data-slide-to="{{ $dotIdx }}" class="{{ $dotIdx === 0 ? 'active' : '' }}"></li>
                @endforeach
            </ol>
            @endif
            <div class="carousel-inner">
                @foreach($desktopHeroSlides as $slideIdx => $heroSlide)
                <div class="carousel-item {{ $slideIdx === 0 ? 'active' : '' }}">
                    <a href="{{ trim((string) $heroSlide['href']) !== '' ? $heroSlide['href'] : 'javascript:void(0)' }}"
                       class="banner-link"
                       @if($heroSlide['new_tab']) target="_blank" rel="noopener noreferrer" @endif>
                        @if($slideIdx === 0)
                            <img src="{{ $heroSlide['src'] }}"
                                 @if(!empty($heroSlide['srcset'])) srcset="{{ $heroSlide['srcset'] }}" sizes="(max-width: 991.98px) 100vw, 1280px" @endif
                                 class="d-block w-100 th-hero-img" alt="{{ $heroSlide['alt'] }}" width="1220" height="468"
                                 fetchpriority="high" decoding="sync">
                        @else
                            <img class="d-block w-100 th-hero-img lazyload" data-src="{{ $heroSlide['src'] }}" width="1220" height="468"
                                 loading="lazy" decoding="async" alt="{{ $heroSlide['alt'] }}">
                        @endif
                    </a>
                </div>
                @endforeach
            </div>
            @if(count($desktopHeroSlides) > 1)
            <a class="carousel-control-prev" href="#carouselExampleIndicators" role="button" data-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="sr-only">Previous</span>
            </a>
            <a class="carousel-control-next" href="#carouselExampleIndicators" role="button" data-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="sr-only">Next</span>
            </a>
            @endif
        </div>
        @endif
    </section>

    {{-- 1B. HERO BANNER (MOBILE & TABLET) --}}
    @php
        $mobHeroW = $useDedicatedMobileHero ? 1080 : 1220;
        $mobHeroH = $useDedicatedMobileHero ? 540 : 468;
    @endphp
    <section class="container banner-mobile {{ $useDedicatedMobileHero ? 'is-dedicated-mobile' : 'is-shared-desktop' }} d-block d-lg-none" aria-label="{{ ui('home.hero_banners', 'Banner nổi bật') }}">
        @if(count($mobileHeroSlides) > 0)
        <div class="banner">
            <div id="carouselExampleIndicators1" class="carousel slide" data-ride="carousel" data-interval="3600">
                @if(count($mobileHeroSlides) > 1)
                <ol class="carousel-indicators th-hero-dots">
                    @foreach($mobileHeroSlides as $mDotIdx => $unused)
                    <li data-target="#carouselExampleIndicators1" data-slide-to="{{ $mDotIdx }}" class="{{ $mDotIdx === 0 ? 'active' : '' }}"></li>
                    @endforeach
                </ol>
                @endif
                <div class="carousel-inner">
                    @foreach($mobileHeroSlides as $mIdx => $mSlide)
                    <div class="carousel-item {{ $mIdx === 0 ? 'active' : '' }}">
                        <a href="{{ trim((string) $mSlide['href']) !== '' ? $mSlide['href'] : 'javascript:void(0)' }}"
                           @if($mSlide['new_tab']) target="_blank" rel="noopener noreferrer" @endif>
                            @if($mIdx === 0)
                                <img src="{{ $mSlide['src'] }}"
                                     @if(!empty($mSlide['srcset'])) srcset="{{ $mSlide['srcset'] }}" sizes="100vw" @endif
                                     class="d-block w-100" alt="{{ $mSlide['alt'] }}" width="{{ $mobHeroW }}" height="{{ $mobHeroH }}" fetchpriority="high" decoding="sync">
                            @else
                                <img class="d-block w-100 lazyload" data-src="{{ $mSlide['src'] }}" width="{{ $mobHeroW }}" height="{{ $mobHeroH }}"
                                     loading="lazy" decoding="async" alt="{{ $mSlide['alt'] }}">
                            @endif
                        </a>
                    </div>
                    @endforeach
                </div>
                @if(count($mobileHeroSlides) > 1)
                <a class="carousel-control-prev" href="#carouselExampleIndicators1" role="button" data-slide="prev">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                    <span class="sr-only">Previous</span>
                </a>
                <a class="carousel-control-next" href="#carouselExampleIndicators1" role="button" data-slide="next">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                    <span class="sr-only">Next</span>
                </a>
                @endif
            </div>
        </div>
        @endif
    </section>

    {{-- DẢI TIỆN ÍCH / CHÍNH SÁCH TỰ CHẠY (MARQUEE CHUẨN TGDĐ + APPLE HIG) --}}
    @if(!empty($trustItems))
    <div class="container th-trust-strip-wrap p-0 mb-2">
        <div class="th-trust-strip" role="region" aria-label="{{ ui('common.policy', 'Chính sách & Tiện ích') }}">
            <div class="th-trust-marquee-track">
                @foreach([0, 1] as $loopCopy)
                <div class="th-trust-marquee-group" @if($loopCopy === 1) aria-hidden="true" @endif>
                    @foreach($trustItems as $tItem)
                    <a href="{{ $tItem['url'] }}"
                       class="th-trust-pill {{ $tItem['type'] !== 'link' ? 'js-home-policy-item' : '' }}"
                       @if($loopCopy === 1) tabindex="-1" @endif
                       @if($tItem['type'] === 'b2b')
                       data-modal-type="b2b"
                       @elseif($tItem['type'] === 'policy')
                       data-policy-id="{{ $tItem['id'] }}"
                       @endif
                       data-title="{{ $tItem['title'] }}"
                       data-detail-url="{{ $tItem['url'] }}">
                        <span class="th-trust-ico th-trust-ico--{{ $tItem['tone'] ?? 'blue' }}" aria-hidden="true">
                            <i class="{{ $tItem['icon'] }}"></i>
                        </span>
                        <span class="th-trust-text">{!! $formatTrustHtml($tItem['title']) !!}</span>
                    </a>
                    <span class="th-trust-sep" aria-hidden="true">&bull;</span>
                    @endforeach
                </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    

    <div class="th-home-tgdd">
    @php
        $promoTabsList = isset($promo_tabs) && is_array($promo_tabs) ? $promo_tabs : [];
        $dealsStage = $home_deals['deal_stage'] ?? ['active' => true, 'header_banner' => ($homeIsEn ? '/templates/laptopre/assets/images/banners/deal-stage-header-en.jpg' : '/templates/laptopre/assets/images/banners/deal-stage-header.jpg'), 'title' => 'DEAL ĐẸP CÓ HẠN', 'subtitle' => 'RẺ HƠN MỖI NGÀY'];
        $duoBanners = $home_deals['duo_banners'] ?? ['active' => false, 'items' => []];
        $spotSection = $home_deals['online_spotlight'] ?? ['active' => false, 'heading' => '', 'items' => []];
        $campStrip = $home_deals['campaign_strip'] ?? ['active' => false, 'items' => collect()];
    @endphp

    {{-- 3. KHỐI DEAL STAGE TGDĐ ADAPTED BLUE SIGNATURE (DEAL ĐẸP CÓ HẠN · 6 SP/HÀNG + PICK TRONG ADMIN) --}}
    @if(!empty($dealsStage['active']) && !empty($promoTabsList))
    <section class="container th-deal-stage border-box-radius mb-3 p-0" aria-labelledby="th-promo-heading">
        <div id="homepage-deal" class="th-deal-stage-shell">
            <h2 id="th-promo-heading" class="sr-only">{{ $dealsStage['title'] ?? 'Deal Đẹp Có Hạn' }}</h2>

            <div class="th-deal-stage-banner">
                @if(!empty($dealsStage['header_banner']))
                    @if(strpos((string) $dealsStage['header_banner'], 'deal-stage-header') !== false)
                    <picture>
                        <source media="(max-width: 767.98px)" srcset="/templates/laptopre/assets/images/banners/deal-stage-header-mob{{ $homeIsEn ? '-en' : '' }}.jpg?v=20">
                        <img src="{{ $dealsStage['header_banner'] }}?v=20" alt="{{ $dealsStage['title'] ?? 'Deal Đẹp Có Hạn' }}" width="1200" height="132" loading="eager" decoding="async">
                    </picture>
                    @else
                        <img src="{{ $dealsStage['header_banner'] }}" alt="{{ $dealsStage['title'] ?? 'Deal Đẹp Có Hạn' }}" width="1200" height="132" loading="eager" decoding="async">
                    @endif
                @else
                    <div class="th-deal-stage-banner-fb">
                        <strong>{{ $dealsStage['title'] ?? ($homeIsEn ? 'Limited hot deals' : 'Deal đẹp có hạn') }}</strong>
                        <span>{{ $dealsStage['subtitle'] ?? ($homeIsEn ? 'Better deals every day' : 'Rẻ hơn mỗi ngày') }}</span>
                    </div>
                @endif
            </div>

            <div class="th-deal-stage-tabs" role="tablist" aria-label="{{ ui('home.online_deals', 'Khuyến mãi online') }}" data-tabs-group="promo">
                @php
                    $stickerMap = [
                        0 => '/templates/laptopre/assets/images/banners/tab-flash-sale' . ($homeIsEn ? '-en' : '') . '.webp?v=4',
                        1 => '/templates/laptopre/assets/images/banners/tab-only-th' . ($homeIsEn ? '-en' : '') . '.webp?v=4',
                        2 => '/templates/laptopre/assets/images/banners/tab-online-only' . ($homeIsEn ? '-en' : '') . '.webp?v=4',
                    ];
                    $dealTabIconMap = [
                        'laptop-moi' => 'fas fa-laptop',
                        'may-ban'    => 'fas fa-desktop',
                        'man-hinh'   => 'fas fa-tv',
                        'phu-kien'   => 'fas fa-headphones-alt',
                    ];
                @endphp
                @foreach($promoTabsList as $ptIdx => $ptab)
                @php
                    $stickerSrc = $stickerMap[$ptIdx] ?? null;
                    $tabIconCls = $dealTabIconMap[$ptab['key'] ?? ''] ?? ($ptIdx === 0 ? 'fas fa-bolt' : 'fas fa-tag');
                @endphp
                <button type="button"
                        role="tab"
                        id="promo-tab-{{ $ptab['key'] }}"
                        class="th-stage-tab {{ $ptIdx === 0 ? 'is-active' : '' }} {{ $stickerSrc ? 'has-sticker' : 'is-cat-pill' }}"
                        aria-selected="{{ $ptIdx === 0 ? 'true' : 'false' }}"
                        aria-controls="promo-panel-{{ $ptab['key'] }}"
                        data-tab-target="promo-panel-{{ $ptab['key'] }}"
                        data-more-url="{{ $ptab['url'] }}"
                        data-tab-label="{{ $ptab['label'] }}">
                    @if($stickerSrc)
                        <img class="th-stage-sticker" src="{{ $stickerSrc }}" alt="" aria-hidden="true" width="144" height="44" loading="eager" decoding="async">
                        <span class="sr-only">{{ $ptab['label'] }}</span>
                    @else
                        <span class="th-stage-tab-ico" aria-hidden="true"><i class="{{ $tabIconCls }}"></i></span>
                        <span>{{ $ptab['label'] }}</span>
                    @endif
                </button>
                @endforeach
            </div>

            @foreach($promoTabsList as $ptIdx => $ptab)
            <div id="promo-panel-{{ $ptab['key'] }}"
                 class="th-deal-panel {{ $ptIdx === 0 ? 'is-active' : '' }}"
                 role="tabpanel"
                 aria-labelledby="promo-tab-{{ $ptab['key'] }}"
                 @if($ptIdx !== 0) hidden @endif>
                @if($ptab['key'] === 'flash-sale' && !empty($flash_sale_schedule))
                @php $fsSched = $flash_sale_schedule; @endphp
                <div class="th-fs-bar" id="thFlashSaleBar" data-end-ts="{{ (int) ($fsSched['end_ts'] ?? 0) }}" data-server-ts="{{ (int) ($fsSched['server_ts'] ?? time()) }}">
                    <div class="th-fs-bar-top">
                        <div class="th-fs-countdown-wrap">
                            <span class="th-fs-live-badge"><i class="fas fa-bolt" aria-hidden="true"></i> {{ $homeIsEn ? 'FLASH SALE' : 'FLASH SALE' }}</span>
                            <span class="th-fs-cd-label">{{ $homeIsEn ? 'Ends in' : 'Kết thúc sau' }}</span>
                            <div class="th-fs-cd-digits" aria-live="off" aria-label="{{ $homeIsEn ? 'Flash sale countdown' : 'Đếm ngược Flash Sale' }}">
                                <span class="th-fs-digit" id="thFsH">00</span>
                                <span class="th-fs-colon">:</span>
                                <span class="th-fs-digit" id="thFsM">00</span>
                                <span class="th-fs-colon">:</span>
                                <span class="th-fs-digit" id="thFsS">00</span>
                            </div>
                        </div>
                        <div class="th-fs-slots" role="list" aria-label="{{ $homeIsEn ? 'Flash sale time windows' : 'Khung giờ Flash Sale trong ngày' }}">
                            @foreach(($fsSched['slots'] ?? []) as $slot)
                            <div class="th-fs-slot is-{{ $slot['status'] }}" role="listitem">
                                <span class="th-fs-slot-time">{{ $slot['time'] }}</span>
                                <span class="th-fs-slot-st">{{ $slot['state_lb'] }}</span>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="th-fs-rule">
                        <i class="fas fa-shield-alt" aria-hidden="true"></i>
                        <span>{{ $fsSched['rule_text'] ?? '' }}</span>
                    </div>
                </div>
                @endif
                <div class="product-grid th-grid-6col">
                    @foreach (($ptab['items'] ?? collect()) as $product)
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
                            'isFlashSale' => ($ptab['key'] === 'flash-sale'),
                            'tgddCompact' => true,
                        ])
                    @endif
                    @endforeach
                </div>
            </div>
            @endforeach

            <div class="th-stage-more-wrap">
                <a id="thPromoViewAllBottom" href="{{ $promoTabsList[0]['url'] }}" class="th-stage-more-btn">
                    <span>{{ ui('common.view_all', $homeIsEn ? 'View all' : 'Xem tất cả') }}</span>
                    <i class="fas fa-chevron-right" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </section>
    @endif

    {{-- 4. CHƯƠNG TRÌNH KHUYẾN MÃI & ƯU ĐÃI NỔI BẬT (ĐỔI VỊ TRÍ VỚI DẢI 2 BANNER ĐÔI) --}}
    @if(!empty($spotSection['active']) && !empty($spotSection['items']))
    <section class="container th-spotlight-section border-box-radius mb-3 p-0" aria-labelledby="th-spot-heading">
        <div class="th-spotlight-inner">
            <div class="th-sec-top mb-3">
                <h2 id="th-spot-heading" class="category-block-title text-primary">{{ $spotSection['heading'] }}</h2>
            </div>
            <div class="th-spotlight-track-wrap">
                <div class="th-spotlight-grid" id="thSpotTrack">
                    @foreach($spotSection['items'] as $spItem)
                    <a href="{{ locale_url($spItem['url']) }}" class="th-spotlight-card">
                        <span class="th-spotlight-imgwrap">
                            <img src="{{ $spItem['image'] }}?v=11" alt="{{ $homeIsEn ? $spItem['title_en'] : $spItem['title_vi'] }}" width="150" height="150" loading="lazy" decoding="async">
                        </span>
                        <span class="th-spotlight-lbl sr-only">{{ $homeIsEn ? $spItem['title_en'] : $spItem['title_vi'] }}</span>
                    </a>
                    @endforeach
                </div>
                @if(count($spotSection['items']) > 8)
                <button type="button" class="th-slide-nav th-slide-prev th-spot-nav" data-slide-track="thSpotTrack" data-dir="-1" aria-label="{{ ui('common.previous', 'Trước') }}"><i class="fas fa-chevron-left"></i></button>
                <button type="button" class="th-slide-nav th-slide-next th-spot-nav" data-slide-track="thSpotTrack" data-dir="1" aria-label="{{ ui('common.next', 'Tiếp') }}"><i class="fas fa-chevron-right"></i></button>
                @endif
            </div>
        </div>
    </section>
    @endif

    {{-- 5. CHIẾN DỊCH SALE GIÁNG SINH 2026 --}}
    @if(!empty($campStrip['active']) && !empty($campStrip['items']) && $campStrip['items']->count() > 0)
    @php
        $__campFull = trim((string) ($campStrip['heading'] ?? ''));
        $__campParts = preg_split('/\s*\|\s*/', $__campFull, 2);
        $__campTitle = trim($__campParts[0] ?? $__campFull);
        $__campPerksRaw = trim($__campParts[1] ?? '');
        $__campPerks = $__campPerksRaw !== '' ? array_values(array_filter(array_map('trim', preg_split('/\s*\+\s*/', $__campPerksRaw)))) : [];
        $__isXmasTheme = (($campStrip['theme'] ?? 'christmas-2026') === 'christmas-2026');
        $__campEyebrow = $campStrip['eyebrow'] ?? ($homeIsEn ? 'CHRISTMAS SALE · DEC 20 – 27, 2026' : 'SALE GIÁNG SINH · 20/12 – 27/12/2026');
        $__hasXmasGroups = $campStrip['items']->contains(function ($it) { return !empty($it->xmas_group); });
    @endphp
    <section class="container th-campaign-poster-block {{ $__isXmasTheme ? 'is-xmas-theme' : '' }} border-box-radius mb-3 p-0" @if($__isXmasTheme) data-lazy-bg="1" @endif aria-labelledby="th-camp-strip-heading">
        <div class="th-camp-inner">
            <div class="th-sec-top th-camp-top">
                <div class="th-camp-headline-wrap">
                    <div class="th-camp-title-row">
                        <span class="th-camp-eyebrow">
                            <i class="fas {{ $__isXmasTheme ? 'fa-snowflake' : 'fa-bolt' }}" aria-hidden="true"></i> {{ $__campEyebrow }}
                        </span>
                        @if($__isXmasTheme)
                        <button type="button" class="th-xmas-rules-btn" data-toggle="modal" data-target="#thHomeXmasRulesModal" aria-haspopup="dialog">
                            <i class="fas fa-book-open" aria-hidden="true"></i>
                            <span>{{ $homeIsEn ? 'Program Rules' : 'Thể lệ' }}</span>
                        </button>
                        @endif
                        <h2 id="th-camp-strip-heading" class="th-camp-title">{{ $__campTitle }}</h2>
                    </div>
                    @if(!empty($__campPerks) && !$__hasXmasGroups)
                        <div class="th-camp-perks" aria-label="{{ $homeIsEn ? 'Customer benefits' : 'Ưu đãi nổi bật' }}">
                            @foreach($__campPerks as $__pIdx => $__perk)
                                <span class="th-camp-perk {{ $__pIdx === 0 ? 'is-discount' : ($__pIdx === 1 ? 'is-gift' : 'is-extra') }}">
                                    <i class="fas {{ $__pIdx === 0 ? 'fa-tag' : ($__pIdx === 1 ? 'fa-percent' : 'fa-desktop') }}" aria-hidden="true"></i>
                                    <span>{{ $__perk }}</span>
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>
                @php
                    $__campMoreHref = $campStrip['more_url'] ?? locale_url('/khuyen-mai#fs-xmas-deals');
                    if ($__isXmasTheme && strpos((string) $__campMoreHref, '/khuyen-mai') !== false && strpos((string) $__campMoreHref, '#') === false) {
                        $__campMoreHref .= '#fs-xmas-deals';
                    }
                    $__campPosterHref = $campStrip['poster_url'] ?? $__campMoreHref;
                    if ($__isXmasTheme && strpos((string) $__campPosterHref, '/khuyen-mai') !== false && strpos((string) $__campPosterHref, '#') === false) {
                        $__campPosterHref .= '#fs-xmas-deals';
                    }
                @endphp
                <a href="{{ $__campMoreHref }}" class="th-sec-more-link th-camp-more">{{ ui('common.view_all', $homeIsEn ? 'View all' : 'Xem tất cả') }} <i class="fas fa-angle-right ml-1"></i></a>
            </div>
            @if($__hasXmasGroups)
            <div class="th-xmas-filter-bar" id="thXmasFilterTabs" role="tablist" aria-label="{{ $homeIsEn ? 'Christmas deal tiers' : 'Nhóm ưu đãi Giáng Sinh' }}">
                <button type="button" class="th-xmas-tab is-active" data-xmas-filter="all" role="tab" aria-selected="true">
                    <i class="fas fa-star" aria-hidden="true"></i> <span>{{ $homeIsEn ? 'All' : 'Tất cả' }}</span>
                </button>
                <button type="button" class="th-xmas-tab" data-xmas-filter="g1" role="tab" aria-selected="false">
                    <i class="fas fa-fire" aria-hidden="true"></i> <span>{{ $homeIsEn ? '1,000,000₫ Off' : 'Giảm 1.000.000₫' }}</span>
                </button>
                <button type="button" class="th-xmas-tab" data-xmas-filter="g2" role="tab" aria-selected="false">
                    <i class="fas fa-gift" aria-hidden="true"></i> <span>{{ $homeIsEn ? '5% · Max 500K' : 'Giảm 5% · 500K' }}</span>
                </button>
            </div>
            @endif
            <div class="th-camp-body">
                @php
                    $campDeskPoster = $campStrip['poster_image'] . '?v=6';
                    $campMobPoster  = \App\Support\ResponsiveImageHelper::resolveMobileAsset($campStrip['poster_image'], $homeIsEn) . '?v=6';
                @endphp
                <a href="{{ $__campPosterHref }}" class="th-camp-poster">
                    {!! \App\Support\ResponsiveImageHelper::renderBanner($campDeskPoster, $campMobPoster, [
                        'alt' => $__campTitle,
                        'width' => 544,
                        'height' => 680,
                        'lazy' => true,
                        'decoding' => 'async',
                    ]) !!}
                </a>
                <div class="th-camp-slider-wrap">
                    <div class="th-camp-track" id="thCampTrack">
                        @foreach($campStrip['items'] as $cProd)
                        @php
                            $firstColor = optional($cProd->color)->first();
                            $activeCfg = $firstColor ? $firstColor->config->where('active', 1)->first() : null;
                            $countConfig = $firstColor ? $firstColor->config->where('active', 1)->count() : 0;
                            $cXmasGroup = (string) ($cProd->xmas_group ?? '');
                        @endphp
                        @if ($activeCfg)
                            @include('layout.product-card', [
                                'product' => $cProd,
                                'cardColor' => $firstColor,
                                'activeConfig' => $activeCfg,
                                'countConfig' => $countConfig,
                                'tgddCompact' => true,
                                'xmasGroup' => $cXmasGroup,
                                'dataAttrsHtml' => $cXmasGroup !== '' ? ('data-xmas-group="' . $cXmasGroup . '"') : '',
                            ])
                        @endif
                        @endforeach
                    </div>
                    <button type="button" class="th-slide-nav th-slide-prev" data-slide-track="thCampTrack" data-dir="-1" aria-label="Previous deals"><i class="fas fa-chevron-left"></i></button>
                    <button type="button" class="th-slide-nav th-slide-next" data-slide-track="thCampTrack" data-dir="1" aria-label="Next deals"><i class="fas fa-chevron-right"></i></button>
                </div>
            </div>
        </div>
    </section>
    @endif

    {{-- 6. DẢI 2 BANNER ĐÔI KHUYẾN MÃI ĐỒNG BỘ (ĐỔI VỊ TRÍ VỚI CHƯƠNG TRÌNH KHUYẾN MÃI & ƯU ĐÃI NỔI BẬT) --}}
    @if(!empty($duoBanners['active']) && !empty($duoBanners['items']))
    <section class="container th-duo-section mb-3 p-0" aria-label="{{ ui('home.promo_banners', 'Chương trình ưu đãi nổi bật') }}">
        <div class="th-duo-viewport">
            <div class="th-duo-track" id="thDuoTrack">
                @foreach($duoBanners['items'] as $duoItem)
                @php
                    $duoDeskImg = $duoItem['image'] . '?v=10';
                    $duoMobImg  = \App\Support\ResponsiveImageHelper::resolveMobileAsset($duoItem['image'], $homeIsEn) . '?v=10';
                @endphp
                <a href="{{ locale_url($duoItem['url']) }}" class="th-duo-card">
                    {!! \App\Support\ResponsiveImageHelper::renderBanner($duoDeskImg, $duoMobImg, [
                        'alt' => $homeIsEn ? $duoItem['title_en'] : $duoItem['title_vi'],
                        'width' => 620,
                        'height' => 168,
                        'lazy' => true,
                        'decoding' => 'async',
                    ]) !!}
                </a>
                @endforeach
            </div>
            @if(count($duoBanners['items']) > 2)
            <button type="button" class="th-slide-nav th-slide-prev" data-slide-track="thDuoTrack" data-dir="-1" aria-label="Previous banners"><i class="fas fa-chevron-left"></i></button>
            <button type="button" class="th-slide-nav th-slide-next" data-slide-track="thDuoTrack" data-dir="1" aria-label="Next banners"><i class="fas fa-chevron-right"></i></button>
            @endif
        </div>
    </section>
    @endif

    {{-- 7. GỢI Ý CHO BẠN (TINH GỌN · CHỈ HIỂN THỊ NHÃN GỢI Ý THÔNG MINH) --}}
    @php
        $recommendedProducts = (isset($recommended_products) && $recommended_products->isNotEmpty())
            ? $recommended_products
            : ($laptop_news ?? collect())->take(18);
        $recSmartBadge = $homeIsEn ? 'Smart Picks for You' : 'Gợi ý thông minh cho bạn';
    @endphp
    @if($recommendedProducts->isNotEmpty())
    <section id="thIndustryShowcase" class="container th-tgdd-showcase border-box-radius mb-3 p-0 category-block-wrapper" aria-labelledby="th-ind-heading">
        <div class="th-tgdd-showcase-hd th-tgdd-showcase-hd--simple">
            <div class="th-sec-top">
                <div class="deal-intro th-rec-title-group">
                    <h2 id="th-ind-heading" class="category-block-title text-primary">{{ ui('home.browse_by_category', $homeIsEn ? 'Recommended for you' : 'Gợi ý cho bạn') }}</h2>
                    <span class="th-rec-context-pill is-personal" id="thRecBadge">{{ $recSmartBadge }}</span>
                </div>
                <a id="thIndViewAll" href="{{ locale_url('/laptop-moi') }}" class="th-sec-more-link">{{ ui('common.view_all', $homeIsEn ? 'View all' : 'Xem tất cả') }} <i class="fas fa-angle-right ml-1"></i></a>
            </div>
        </div>

        <div class="product-grid th-grid-6col pt-3 pb-2" id="thRecGrid">
            @foreach($recommendedProducts as $indProd)
            @php
                $firstColor = optional($indProd->color)->first();
                $activeCfg = $firstColor ? $firstColor->config->where('active', 1)->first() : null;
                $countConfig = $firstColor ? $firstColor->config->where('active', 1)->count() : 0;
            @endphp
            @if ($activeCfg)
                @include('layout.product-card', [
                    'product' => $indProd,
                    'cardColor' => $firstColor,
                    'activeConfig' => $activeCfg,
                    'countConfig' => $countConfig,
                    'tgddCompact' => true,
                ])
            @endif
            @endforeach
        </div>

        <div class="th-tgdd-more-wrap">
            <a id="thIndViewAllBottom" href="{{ locale_url('/laptop-moi') }}" class="th-tgdd-more-btn">
                <span>{{ $homeIsEn ? 'View all new laptops' : 'Xem tất cả Laptop mới' }}</span>
                <i class="fas fa-chevron-right" aria-hidden="true"></i>
            </a>
        </div>
    </section>
    @endif

        <div class="container blog-section border-box-radius mb-3 p-0 category-block-wrapper">
            <div class="row m-0 p-3">
                <div class="col-lg-8 col-md-12 p-0-sm mb-4 mb-lg-0 pr-lg-4">
                    <div class="th-sec-top pb-2 mb-3 border-bottom">
                        <h2 class="category-block-title text-primary">{{ ui('home.laptop_tips', 'Kinh nghiệm về laptop') }}</h2>
                        <a href="{{ locale_url('/tin-tuc') }}" class="th-sec-more-link">{{ ui('common.view_all', $homeIsEn ? 'View all' : 'Xem tất cả') }} <i class="fas fa-angle-right ml-1"></i></a>
                    </div>
                    
                    @php
                        $expLeftExtra = ($newPostExpHot ?? collect())->slice(5, 2);
                        $expRightList = ($newPostExpHot ?? collect())->slice(0, 5);
                    @endphp
                    <div class="row">
                        @if($newPostExp)
                        <div class="col-md-7 mb-3 mb-md-0">
                            <a href="{{ locale_url(route('laptop.blog.detail', [$newPostExp->slug, $newPostExp->id], false)) }}" class="blog-card-large">
                                <div class="blog-thumb">
                                    <img loading="lazy" decoding="async" width="400" height="225" src="/upload/{{ $newPostExp->picture }}" alt="{{ $newPostExp->tr('title') }}">
                                </div>
                                <div class="blog-content pt-2">
                                    <span class="blog-date"><i class="far fa-calendar-alt mr-1"></i>{{ date('d-m-Y', strtotime($newPostExp->created_at)) }}</span>
                                    <h3 class="blog-title line-clamp-2">{{ $newPostExp->tr('title') }}</h3>
                                </div>
                            </a>
                            @if($expLeftExtra->isNotEmpty())
                            <div class="blog-left-followup mt-3 pt-3 border-top">
                                @foreach($expLeftExtra as $exItem)
                                <a href="{{ locale_url(route('laptop.blog.detail', [$exItem->slug, $exItem->id], false)) }}" class="blog-list-item">
                                    <div class="blog-thumb-small">
                                        <img loading="lazy" decoding="async" width="120" height="75" src="/upload/{{ $exItem->picture }}" alt="{{ $exItem->tr('title') }}">
                                    </div>
                                    <div class="blog-info">
                                        <span class="blog-date d-block text-muted mb-1" style="font-size:11px;"><i class="far fa-calendar-alt mr-1"></i>{{ date('d-m-Y', strtotime($exItem->created_at)) }}</span>
                                        <h4 class="blog-title line-clamp-2">{{ $exItem->tr('title') }}</h4>
                                    </div>
                                </a>
                                @endforeach
                            </div>
                            @endif
                        </div>
                        @endif
                        
                        <div class="col-md-{{ $newPostExp ? '5' : '12' }}">
                            <div class="blog-list-vertical">
                                @foreach ($expRightList as $newPostExpHotItem)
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
                    <div class="th-sec-top pb-2 mb-3 border-bottom">
                        <h2 class="category-block-title text-primary">{{ ui('home.latest_news', 'Tin tức mới') }}</h2>
                    </div>
                        @if($newPost)
                        <a href="{{ locale_url(route('laptop.blog.detail', [$newPost->slug, $newPost->id], false)) }}" class="blog-card-medium mb-3 d-block">
                            <div class="blog-thumb">
                                <img loading="lazy" decoding="async" width="400" height="240" src="/upload/{{ $newPost->picture }}" alt="{{ $newPost->tr('title') }}">
                            </div>
                            <div class="blog-content pt-2">
                                <h4 class="blog-title line-clamp-2">{{ $newPost->tr('title') }}</h4>
                            </div>
                        </a>
                        @endif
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
    </div><!-- /.th-home-tgdd -->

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

@php
    $__homeXmasPolicy = null;
    try {
        $__homeXmasPolicy = \Illuminate\Support\Facades\Cache::remember('xmas_policy_modal_row_v1', 3600, function () {
            return \App\Model\Policy::where('slug', 'dai-tiec-sale-giang-sinh-san-deal-hot-tiet-kiem-den-1000000d')->first();
        });
    } catch (\Throwable $__e) {
        $__homeXmasPolicy = null;
    }
    $__homeXmasModalTitle = ($homeIsEn && !empty($__homeXmasPolicy->question_en))
        ? $__homeXmasPolicy->question_en
        : (!empty($__homeXmasPolicy->question)
            ? $__homeXmasPolicy->question
            : ($homeIsEn ? 'Christmas Mega Sale Rules & Privileges (Dec 20 – 27)' : 'Thể lệ Chương trình Đại Tiệc Sale Giáng Sinh (20/12 – 27/12)'));
    $__homeXmasModalHtml = ($homeIsEn && !empty($__homeXmasPolicy->answer_en))
        ? $__homeXmasPolicy->answer_en
        : (!empty($__homeXmasPolicy->answer) ? $__homeXmasPolicy->answer : '');
@endphp
<div class="modal fade fs-rules-modal" id="thHomeXmasRulesModal" tabindex="-1" role="dialog" aria-labelledby="thHomeXmasRulesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header fs-rules-modal-hd">
                <div class="fs-rules-hd-title">
                    <span class="fs-rules-hd-ico" aria-hidden="true"><i class="fas fa-snowflake"></i></span>
                    <h5 class="modal-title" id="thHomeXmasRulesModalLabel">{{ $__homeXmasModalTitle }}</h5>
                </div>
                <button type="button" class="close fs-rules-close" data-dismiss="modal" aria-label="{{ $homeIsEn ? 'Close' : 'Đóng' }}">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body fs-rules-modal-body">
                @if(trim((string) $__homeXmasModalHtml) !== '')
                    <div class="fs-rules-rich-content">{!! $__homeXmasModalHtml !!}</div>
                @else
                    <div class="fs-rules-summary-cards">
                        <div class="fs-rule-box">
                            <strong><i class="far fa-calendar-alt"></i> {{ $homeIsEn ? 'Campaign Period' : '1. Thời gian & Phạm vi áp dụng' }}</strong>
                            <p>{{ $homeIsEn ? 'Valid from December 20 to December 27 across all Thanh Huong Technology showrooms and online orders at laptopre.vn.' : 'Áp dụng từ ngày 20/12 đến hết ngày 27/12 trên toàn hệ thống showroom Thanh Hương Technology và đặt hàng online.' }}</p>
                        </div>
                        <div class="fs-rule-box">
                            <strong><i class="fas fa-fire"></i> {{ $homeIsEn ? 'Tier 1 — Direct 1,000,000₫ Discount' : '2. Nhóm Ưu đãi 1 — Giảm trực tiếp 1.000.000₫' }}</strong>
                            <p>{{ $homeIsEn ? 'Direct 1,000,000₫ instant price deduction on designated flagship & gaming Laptop models tagged "1,000,000₫ Off" in the Christmas showcase.' : 'Trừ thẳng 1.000.000₫ trực tiếp vào giá bán cho danh sách các mẫu Laptop cao cấp & Gaming gắn nhãn "Giảm 1.000.000₫" trong kệ Sale Giáng Sinh.' }}</p>
                        </div>
                        <div class="fs-rule-box">
                            <strong><i class="fas fa-gift"></i> {{ $homeIsEn ? 'Tier 2 — 5% Off (Up to 500,000₫)' : '3. Nhóm Ưu đãi 2 — Giảm 5% (Tối đa 500.000₫)' }}</strong>
                            <p>{{ $homeIsEn ? '5% instant discount (up to 500,000₫) on eligible new Laptops, Desktop PCs & Monitors tagged "5% · Max 500K", plus full genuine gift bundle.' : 'Giảm thêm 5% tối đa 500.000₫ cho các sản phẩm Laptop Mới, PC & Màn hình gắn nhãn "Giảm 5% · 500K", vẫn giữ nguyên bộ quà tặng chính hãng đi kèm.' }}</p>
                        </div>
                        <div class="fs-rule-box">
                            <strong><i class="fas fa-shield-alt"></i> {{ $homeIsEn ? 'General Terms' : '4. Quyền lợi đi kèm' }}</strong>
                            <p>{{ $homeIsEn ? '100% brand-new genuine products with full VAT invoice, 0% installment support, and 2H express delivery.' : 'Sản phẩm chính hãng mới 100%, đầy đủ hóa đơn VAT, hỗ trợ trả góp 0% lãi suất và giao nhanh 2H tận nơi.' }}</p>
                        </div>
                    </div>
                @endif
            </div>
            <div class="modal-footer fs-rules-modal-ft">
                <button type="button" class="fs-rules-cta-btn" data-dismiss="modal">
                    <i class="fas fa-bolt" aria-hidden="true"></i>
                    <span>{{ $homeIsEn ? 'Continue Shopping Deals' : 'Đóng & Tiếp tục săn Deal' }}</span>
                </button>
            </div>
        </div>
    </div>
</div>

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
            // 1. Bind interactive Policy / B2B Trust Pills (.th-trust-strip)
            var trustStrip = document.querySelector('.th-trust-strip');
            if (trustStrip) {
                trustStrip.addEventListener('click', function(e) {
                    var item = e.target.closest ? e.target.closest('.js-home-policy-item') : null;
                    if (!item) return;
                    if (e.ctrlKey || e.metaKey || e.shiftKey || e.button === 1) return;
                    e.preventDefault();
                    var opts = {
                        title: item.getAttribute('data-title') || '',
                        detailUrl: item.getAttribute('data-detail-url') || item.getAttribute('href') || '',
                        detailLabel: item.getAttribute('data-detail-label') || ''
                    };
                    if (item.getAttribute('data-modal-type') === 'b2b') {
                        window.openHomeB2bModal(opts);
                        return;
                    }
                    var pid = item.getAttribute('data-policy-id');
                    if (pid) {
                        window.getPolicy(pid, opts);
                    }
                });
            }

            // 2. Live Mobile Horizontal Scroll Progress Pill for Category Tree (#thFeaturedTrack)
            var featTrack = document.getElementById('thFeaturedTrack');
            var featBar = document.getElementById('thFeaturedProgressBar');
            if (featTrack && featBar) {
                function updateFeatProgress() {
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
                }
                featTrack.addEventListener('scroll', updateFeatProgress, { passive: true });
                window.addEventListener('resize', updateFeatProgress, { passive: true });
                updateFeatProgress();
            }

            // 3. Accessible Tablists for "Khuyen mai online" & "San pham theo nganh hang"
            function initTabGroup(tablistSelector, viewAllId, bottomBtnId, bottomLabelId) {
                var tablist = document.querySelector(tablistSelector);
                if (!tablist) return;
                var tabs = Array.prototype.slice.call(tablist.querySelectorAll('[role="tab"]'));
                var viewAllEl = viewAllId ? document.getElementById(viewAllId) : null;
                var bottomBtnEl = bottomBtnId ? document.getElementById(bottomBtnId) : null;
                var bottomLabelEl = bottomLabelId ? document.getElementById(bottomLabelId) : null;

                function activateTab(tabBtn) {
                    var moreUrl = tabBtn.getAttribute('data-more-url');
                    var labelText = tabBtn.getAttribute('data-tab-label') || tabBtn.textContent.trim();
                    tabs.forEach(function(btn) {
                        var isSelected = (btn === tabBtn);
                        btn.classList.toggle('is-active', isSelected);
                        btn.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                        btn.setAttribute('tabindex', isSelected ? '0' : '-1');
                        var pId = btn.getAttribute('data-tab-target');
                        var panelEl = pId ? document.getElementById(pId) : null;
                        if (panelEl) {
                            panelEl.classList.toggle('is-active', isSelected);
                            if (isSelected) {
                                panelEl.removeAttribute('hidden');
                            } else {
                                panelEl.setAttribute('hidden', 'hidden');
                            }
                        }
                    });
                    if (viewAllEl && moreUrl) {
                        viewAllEl.setAttribute('href', moreUrl);
                    }
                    if (bottomBtnEl && moreUrl) {
                        bottomBtnEl.setAttribute('href', moreUrl);
                    }
                    if (bottomLabelEl && labelText) {
                        bottomLabelEl.textContent = labelText;
                    }
                    if (typeof window.thCenterHorizontalActivePill === 'function') {
                        window.thCenterHorizontalActivePill(tablist, tabBtn, false);
                    } else if (tablist.scrollWidth > tablist.clientWidth + 2) {
                        var gRect = tablist.getBoundingClientRect();
                        var bRect = tabBtn.getBoundingClientRect();
                        var nextLeft = tablist.scrollLeft + (bRect.left - gRect.left) - (tablist.clientWidth / 2) + (bRect.width / 2);
                        tablist.scrollTo({ left: Math.max(0, Math.round(nextLeft)), behavior: 'smooth' });
                    }
                }

                var initActiveBtn = tablist.querySelector('.is-active');
                if (initActiveBtn && typeof window.thCenterHorizontalActivePill === 'function') {
                    window.thCenterHorizontalActivePill(tablist, initActiveBtn, true);
                }

                tabs.forEach(function(btn, idx) {
                    btn.setAttribute('tabindex', btn.classList.contains('is-active') ? '0' : '-1');
                    btn.addEventListener('click', function() {
                        activateTab(btn);
                    });
                    btn.addEventListener('keydown', function(ev) {
                        if (ev.key === 'ArrowRight' || ev.key === 'ArrowLeft') {
                            ev.preventDefault();
                            var nextIdx = ev.key === 'ArrowRight'
                                ? (idx + 1) % tabs.length
                                : (idx - 1 + tabs.length) % tabs.length;
                            tabs[nextIdx].focus();
                            activateTab(tabs[nextIdx]);
                        }
                    });
                });
            }

            initTabGroup('[data-tabs-group="promo"]', null, 'thPromoViewAllBottom', null);
            initTabGroup('[data-tabs-group="ind"]', 'thIndViewAll', 'thIndViewAllBottom', 'thIndViewAllLabel');

            // 4. Prev / Next horizontal sliders for Duo Banners (#thDuoTrack) & Campaign Poster Products (#thCampTrack)
            document.querySelectorAll('.th-slide-nav[data-slide-track]').forEach(function(navBtn) {
                navBtn.addEventListener('click', function() {
                    var trackId = navBtn.getAttribute('data-slide-track');
                    var dir = parseInt(navBtn.getAttribute('data-dir') || '1', 10);
                    var track = trackId ? document.getElementById(trackId) : null;
                    if (!track) return;
                    var step = Math.max(260, Math.round(track.clientWidth * 0.85));
                    track.scrollBy({ left: dir * step, behavior: 'smooth' });
                });
            });

            // 5. Live Countdown Timer chuẩn TGDĐ cho Flash Sale (#thFlashSaleBar)
            var fsBar = document.getElementById('thFlashSaleBar');
            if (fsBar) {
                var endTs = parseInt(fsBar.getAttribute('data-end-ts') || '0', 10);
                var srvTs = parseInt(fsBar.getAttribute('data-server-ts') || '0', 10);
                var clockOffset = srvTs > 0 ? (srvTs - Math.floor(Date.now() / 1000)) : 0;
                var elH = document.getElementById('thFsH');
                var elM = document.getElementById('thFsM');
                var elS = document.getElementById('thFsS');
                function pad2(n) { return n < 10 ? ('0' + n) : String(n); }
                function tickFs() {
                    var nowSec = Math.floor(Date.now() / 1000) + clockOffset;
                    var diff = endTs - nowSec;
                    if (diff <= 0) {
                        // Tự xoay vòng sang khung kế tiếp (4h mặc định) nếu khách đang mở trang qua giờ đổi ca
                        endTs = nowSec + 4 * 3600;
                        diff = endTs - nowSec;
                    }
                    var h = Math.floor(diff / 3600);
                    var m = Math.floor((diff % 3600) / 60);
                    var s = diff % 60;
                    if (elH) elH.textContent = pad2(h);
                    if (elM) elM.textContent = pad2(m);
                    if (elS) elS.textContent = pad2(s);
                }
                tickFs();
                setInterval(tickFs, 1000);
            }

            // 6. Sub-tabs lọc nhanh sản phẩm Giáng Sinh (#thXmasFilterTabs)
            var xmasTabsWrap = document.getElementById('thXmasFilterTabs');
            var xmasTrack = document.getElementById('thCampTrack');
            if (xmasTabsWrap && xmasTrack) {
                var xTabs = Array.prototype.slice.call(xmasTabsWrap.querySelectorAll('.th-xmas-tab'));
                xTabs.forEach(function (tab) {
                    tab.addEventListener('click', function () {
                        var grp = tab.getAttribute('data-xmas-filter') || 'all';
                        xTabs.forEach(function (b) {
                            var active = (b === tab);
                            b.classList.toggle('is-active', active);
                            b.setAttribute('aria-selected', active ? 'true' : 'false');
                        });
                        if (typeof window.thCenterHorizontalActivePill === 'function') {
                            window.thCenterHorizontalActivePill(xmasTabsWrap, tab, false);
                        } else if (xmasTabsWrap.scrollWidth > xmasTabsWrap.clientWidth + 2) {
                            var xRect = xmasTabsWrap.getBoundingClientRect();
                            var tRect = tab.getBoundingClientRect();
                            var xLeft = xmasTabsWrap.scrollLeft + (tRect.left - xRect.left) - (xmasTabsWrap.clientWidth / 2) + (tRect.width / 2);
                            xmasTabsWrap.scrollTo({ left: Math.max(0, Math.round(xLeft)), behavior: 'smooth' });
                        }
                        xmasTrack.querySelectorAll('.product-card').forEach(function (card) {
                            var cg = card.getAttribute('data-xmas-group') || '';
                            card.style.display = (grp === 'all' || cg === grp) ? '' : 'none';
                        });
                        xmasTrack.scrollTo({ left: 0, behavior: 'smooth' });
                    });
                });
            }

            // 6B. Instant Modal Controller for #thHomeXmasRulesModal (Bootstrap 4 + standalone fallback)
            var homeXmasModal = document.getElementById('thHomeXmasRulesModal');
            if (homeXmasModal) {
                var homeFbBackdrop = null;
                function closeHomeXmasModal() {
                    homeXmasModal.classList.remove('show');
                    homeXmasModal.style.display = 'none';
                    homeXmasModal.setAttribute('aria-hidden', 'true');
                    document.body.classList.remove('modal-open');
                    if (homeFbBackdrop && homeFbBackdrop.parentNode) {
                        homeFbBackdrop.parentNode.removeChild(homeFbBackdrop);
                    }
                    homeFbBackdrop = null;
                }
                function openHomeXmasModal() {
                    if (window.jQuery && window.jQuery.fn && typeof window.jQuery.fn.modal === 'function') {
                        window.jQuery(homeXmasModal).modal('show');
                        return;
                    }
                    if (!homeFbBackdrop) {
                        homeFbBackdrop = document.createElement('div');
                        homeFbBackdrop.className = 'modal-backdrop fade show';
                        homeFbBackdrop.addEventListener('click', closeHomeXmasModal);
                        document.body.appendChild(homeFbBackdrop);
                    }
                    homeXmasModal.style.display = 'block';
                    homeXmasModal.removeAttribute('aria-hidden');
                    document.body.classList.add('modal-open');
                    setTimeout(function () { homeXmasModal.classList.add('show'); }, 10);
                }
                document.querySelectorAll('[data-target="#thHomeXmasRulesModal"]').forEach(function (btn) {
                    btn.addEventListener('click', function (e) {
                        if (!(window.jQuery && window.jQuery.fn && typeof window.jQuery.fn.modal === 'function')) {
                            e.preventDefault();
                            openHomeXmasModal();
                        }
                    });
                });
                homeXmasModal.querySelectorAll('[data-dismiss="modal"]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        if (!(window.jQuery && window.jQuery.fn && typeof window.jQuery.fn.modal === 'function')) {
                            closeHomeXmasModal();
                        }
                    });
                });
                homeXmasModal.addEventListener('click', function (e) {
                    if (e.target === homeXmasModal && !(window.jQuery && window.jQuery.fn && typeof window.jQuery.fn.modal === 'function')) {
                        closeHomeXmasModal();
                    }
                });
            }

            // 6C. Progressive Lazy CSS Background Loader (550px ahead of scroll, zero compression loss)
            var lazyBgs = Array.prototype.slice.call(document.querySelectorAll('[data-lazy-bg="1"]'));
            if (lazyBgs.length) {
                if ('IntersectionObserver' in window) {
                    var bgObs = new IntersectionObserver(function (entries) {
                        entries.forEach(function (en) {
                            if (en.isIntersecting) {
                                en.target.classList.add('is-bg-loaded');
                                bgObs.unobserve(en.target);
                            }
                        });
                    }, { rootMargin: '550px 0px' });
                    lazyBgs.forEach(function (el) { bgObs.observe(el); });
                } else {
                    lazyBgs.forEach(function (el) { el.classList.add('is-bg-loaded'); });
                }
            }

            // 7. Hydrate Master Personalized Recommendations cho "Gợi ý cho bạn" (#thRecGrid — luôn trỏ Xem tất cả về /laptop-moi)
            var recGrid = document.getElementById('thRecGrid');
            var recBadge = document.getElementById('thRecBadge');

            if (recGrid && window.THRecProfile && typeof window.THRecProfile.getQuery === 'function') {
                var qObj = window.THRecProfile.getQuery();
                if (qObj) {
                    var qs = Object.keys(qObj)
                        .filter(function (k) {
                            if (k === 'has_dgpu') return qObj[k] === 0 || qObj[k] === 1;
                            return qObj[k] !== '' && qObj[k] !== 0;
                        })
                        .map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(qObj[k]); })
                        .join('&');
                    if (qs) {
                        fetch("{{ locale_url('/api/home-recommendations') }}?" + qs, { credentials: 'same-origin' })
                            .then(function (r) { return r.ok ? r.json() : null; })
                            .then(function (res) {
                                if (!res || !res.ok || !res.html || !res.is_personalized) return;
                                recGrid.innerHTML = res.html;
                                if (recBadge) {
                                    recBadge.classList.add('is-personal');
                                }
                            })
                            .catch(function () {});
                    }
                }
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