@php
    $slotKey = $slotKey ?? 'category_top';
    $bannerPage = $bannerPage ?? 'all';
    $categorySlug = $categorySlug ?? (isset($category) && $category ? ($category->slug ?? '') : '');
    $scopes = $scopes ?? [$bannerPage];
    $sectionId = $sectionId ?? 'promo-banner-section';

    $promoItems = \App\Support\PromoBannerResolver::forSlot($slotKey, [
        'page'          => $bannerPage,
        'scopes'        => $scopes,
        'category_slug' => $categorySlug,
    ]);

    $legacyPictures = $legacyPictures ?? (isset($category) && $category && isset($category->picture) ? $category->picture : collect());
    $legacyExtraSlides = $legacyExtraSlides ?? [];

    $slides = [];
    $isEnSlides = function_exists('current_locale') && current_locale() === 'en';
    $usedEnSlideUrls = [];

    // 1. Dynamic DB promo banners appear FIRST (ordered by priority DESC, sort_order ASC, id DESC)
    foreach ($promoItems as $pb) {
        $deskImg = $pb->resolveDesktopImage();
        if ($deskImg === '') {
            continue;
        }
        $mobImg = $pb->resolveMobileImage();
        $rawDesk = $deskImg;
        if ($isEnSlides) {
            $deskImg = \App\Support\ResponsiveImageHelper::resolveCategorySlideUrl($deskImg, $category ?? null, true, $usedEnSlideUrls);
            $mobImg = ($mobImg && $mobImg !== $rawDesk) ? \App\Support\ResponsiveImageHelper::resolveCategorySlideUrl($mobImg, $category ?? null, true) : null;
        } elseif ($mobImg && trim($mobImg) === trim($rawDesk)) {
            $mobImg = null;
        }
        $slides[] = [
            'desktop'   => $deskImg,
            'mobile'    => $mobImg,
            'link'      => $pb->resolveLink(),
            'alt'       => $pb->resolveAlt(),
            'badge'     => $pb->resolveBadge(),
            'new_tab'   => (bool) $pb->open_new_tab,
            'is_promo'  => true,
        ];
    }

    // 2. Category / legacy non-campaign slides appear cleanly after prioritized promo banners
    if ($legacyPictures && count($legacyPictures) > 0) {
        foreach ($legacyPictures as $kIdx => $picture) {
            if (empty($picture->url)) {
                continue;
            }
            $picLink = trim((string) ($picture->link ?? ''));
            $deskSrc = '/upload/' . ltrim(str_replace('\\', '/', $picture->url), '/');
            $mobSrc  = !empty($picture->url_mobile) ? '/upload/' . ltrim(str_replace('\\', '/', $picture->url_mobile), '/') : null;
            $rawDesk = $deskSrc;
            if ($isEnSlides) {
                $deskSrc = \App\Support\ResponsiveImageHelper::resolveCategorySlideUrl($deskSrc, $category ?? null, true, $usedEnSlideUrls);
                $mobSrc  = ($mobSrc && $mobSrc !== $rawDesk) ? \App\Support\ResponsiveImageHelper::resolveCategorySlideUrl($mobSrc, $category ?? null, true) : null;
            } elseif ($mobSrc && trim($mobSrc) === trim($rawDesk)) {
                $mobSrc = null;
            }
            $slides[] = [
                'desktop'   => $deskSrc,
                'mobile'    => $mobSrc,
                'link'      => $picLink !== '' && function_exists('locale_url') ? locale_url($picLink) : $picLink,
                'alt'       => 'Banner ' . ($kIdx + 1),
                'badge'     => '',
                'new_tab'   => false,
                'is_promo'  => false,
            ];
        }
    }

    foreach ($legacyExtraSlides as $ex) {
        if (empty($ex['desktop'])) {
            continue;
        }
        $exDesk = $ex['desktop'];
        $exMob  = $ex['mobile'] ?? null;
        $rawDesk = $exDesk;
        if ($isEnSlides) {
            $exDesk = \App\Support\ResponsiveImageHelper::resolveCategorySlideUrl($exDesk, $category ?? null, true, $usedEnSlideUrls);
            $exMob  = ($exMob && $exMob !== $rawDesk) ? \App\Support\ResponsiveImageHelper::resolveCategorySlideUrl($exMob, $category ?? null, true) : null;
        } elseif ($exMob && trim($exMob) === trim($rawDesk)) {
            $exMob = null;
        }
        $slides[] = [
            'desktop'   => $exDesk,
            'mobile'    => $exMob,
            'link'      => !empty($ex['link']) && function_exists('locale_url') ? locale_url($ex['link']) : ($ex['link'] ?? ''),
            'alt'       => $ex['alt'] ?? 'Banner',
            'badge'     => '',
            'new_tab'   => !empty($ex['new_tab']),
            'is_promo'  => false,
        ];
    }

    $totalSlides = count($slides);
    $allStack = $promoItems->count() > 0 && $promoItems->every(function ($p) {
        return $p->layout_mode === 'stack';
    }) && $totalSlides === $promoItems->count();
    $showCloseBtn = $promoItems->isEmpty() || $promoItems->contains(function ($p) {
        return (bool) $p->allow_close;
    });
@endphp

@if($totalSlides > 0)
<div class="th-banner-wrapper mt-3" id="{{ $sectionId }}">
    @if($showCloseBtn)
        <button type="button" class="btn-close-banner" onclick="hideDashboardSection('{{ $sectionId }}')" title="{{ ui('common.hide_banner', 'Ẩn quảng cáo') }}" aria-label="{{ ui('common.hide_banner', 'Ẩn quảng cáo') }}">
            <i class="fas fa-times"></i>
        </button>
    @endif

    @if($totalSlides === 1 || $allStack)
        <div class="th-banner-stack" style="display:flex;flex-direction:column;gap:12px;">
            @foreach($slides as $idx => $s)
                <div class="banner-slide-item p-0">
                    @php $hasLink = trim((string) $s['link']) !== ''; @endphp
                    <a href="{{ $hasLink ? $s['link'] : 'javascript:void(0)' }}"
                       @if($hasLink && $s['new_tab']) target="_blank" rel="noopener noreferrer" @endif
                       class="banner-link" style="position:relative;">
                        {!! \App\Support\ResponsiveImageHelper::renderBanner($s['desktop'], $s['mobile'], [
                            'alt'  => $s['alt'],
                            'lazy' => $idx > 0,
                        ]) !!}
                        @if(!empty($s['badge']))
                            <span style="position:absolute;top:10px;left:10px;background:rgba(15,23,42,0.72);color:#fff;font-size:11px;font-weight:700;padding:4px 10px;border-radius:999px;">{{ $s['badge'] }}</span>
                        @endif
                    </a>
                </div>
            @endforeach
        </div>
    @else
        <div class="th-banner-slider">
            @foreach($slides as $idx => $s)
                @php $hasLink = trim((string) $s['link']) !== ''; @endphp
                <div class="banner-slide-item">
                    <a href="{{ $hasLink ? $s['link'] : 'javascript:void(0)' }}"
                       @if($hasLink && $s['new_tab']) target="_blank" rel="noopener noreferrer" @endif
                       class="banner-link" style="position:relative;">
                        {!! \App\Support\ResponsiveImageHelper::renderBanner($s['desktop'], $s['mobile'], [
                            'alt'  => $s['alt'],
                            'lazy' => $idx > 1,
                        ]) !!}
                        @if(!empty($s['badge']))
                            <span style="position:absolute;top:10px;left:10px;background:rgba(15,23,42,0.72);color:#fff;font-size:11px;font-weight:700;padding:4px 10px;border-radius:999px;">{{ $s['badge'] }}</span>
                        @endif
                    </a>
                </div>
            @endforeach
        </div>
    @endif
</div>

@if(!empty($includeBannerScript))
<script>
    window.addEventListener('DOMContentLoaded', function () {
        if (window.jQuery && $('.th-banner-slider').length > 0 && $.fn.slick && !$('.th-banner-slider').hasClass('slick-initialized')) {
            $('.th-banner-slider').slick({
                slidesToShow: 2,
                slidesToScroll: 1,
                autoplay: true,
                autoplaySpeed: 4000,
                arrows: true,
                dots: false,
                responsive: [{
                    breakpoint: 768,
                    settings: { slidesToShow: 1, arrows: false, dots: true }
                }]
            });
        }
    });
    if (typeof window.hideDashboardSection !== 'function') {
        window.hideDashboardSection = function (sectionId) {
            var targetId = sectionId || '{{ $sectionId }}';
            if (window.jQuery) {
                $('#' + targetId).slideUp(300);
            } else {
                var el = document.getElementById(targetId);
                if (el) el.style.display = 'none';
            }
        };
    }
</script>
@endif
@endif
