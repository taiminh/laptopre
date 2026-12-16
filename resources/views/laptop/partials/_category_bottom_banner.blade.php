@php
    $__botCat = $category ?? ($accessory ?? null);
    $__botBanner = \App\Support\ResponsiveImageHelper::resolveCategoryBottomBanner($__botCat);
    $__botHrefRaw = ($__botCat && !empty($__botCat->link_image_logo)) ? trim((string) $__botCat->link_image_logo) : '';
    $__botHref = $__botHrefRaw !== '' ? (function_exists('locale_url') ? locale_url($__botHrefRaw) : $__botHrefRaw) : '';
    $__botAlt = 'Banner ' . (($__botCat && !empty($__botCat->name)) ? (method_exists($__botCat, 'tr') ? $__botCat->tr('name') : $__botCat->name) : 'Thanh Hương Technology');
@endphp
@if($__botBanner !== '')
    @php $__botBannerMob = \App\Support\ResponsiveImageHelper::resolveMobileAsset($__botBanner); @endphp
    <div class="border-box-radius th-cat-bottom-banner mb-3" style="background:transparent !important;border:0 !important;overflow:hidden;">
        @if($__botHref !== '')
            <a href="{{ $__botHref }}">{!! \App\Support\ResponsiveImageHelper::renderBanner($__botBanner, $__botBannerMob, ['alt' => $__botAlt, 'lazy' => true, 'style' => 'width: 100%; height: auto; border-radius: 10px; display: block;']) !!}</a>
        @else
            {!! \App\Support\ResponsiveImageHelper::renderBanner($__botBanner, $__botBannerMob, ['alt' => $__botAlt, 'lazy' => true, 'style' => 'width: 100%; height: auto; border-radius: 10px; display: block;']) !!}
        @endif
    </div>
@endif
