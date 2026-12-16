@php
    $productType = $productType ?? 'laptop';
    $typeScope = \App\Support\PromoBannerResolver::scopeGroupFromType($productType);
    $detailBanners = \App\Support\PromoBannerResolver::forSlot('detail_sidebar', [
        'scopes'        => ['detail', $typeScope],
        'category_slug' => $categorySlug ?? '',
    ]);
    $detailCarouselId = 'detailPromoBannerCarousel';
@endphp

@if($detailBanners->count() === 1)
    @php
        $pb = $detailBanners->first();
        $pbLink = $pb->resolveLink();
    @endphp
    <div class="bts-banner-link mt-2 mb-3 text-center">
        @if($pbLink !== '')
            <a href="{{ $pbLink }}" @if($pb->open_new_tab) target="_blank" rel="noopener noreferrer" @endif>
                {!! \App\Support\ResponsiveImageHelper::renderBanner($pb->resolveDesktopImage(), $pb->resolveMobileImage(), [
                    'alt'   => $pb->resolveAlt(),
                    'lazy'  => true,
                    'style' => 'width:100%;border-radius:8px;box-shadow:0 4px 10px rgba(0,0,0,0.08);border:1px solid #e0e0e0;display:block;',
                ]) !!}
            </a>
        @else
            {!! \App\Support\ResponsiveImageHelper::renderBanner($pb->resolveDesktopImage(), $pb->resolveMobileImage(), [
                'alt'   => $pb->resolveAlt(),
                'lazy'  => true,
                'style' => 'width:100%;border-radius:8px;box-shadow:0 4px 10px rgba(0,0,0,0.08);border:1px solid #e0e0e0;display:block;',
            ]) !!}
        @endif
    </div>
@elseif($detailBanners->count() > 1)
    <div class="bts-banner-link mt-2 mb-3 text-center">
        <div id="{{ $detailCarouselId }}" class="carousel slide" data-ride="carousel" data-interval="4000" style="border-radius:8px;overflow:hidden;box-shadow:0 4px 10px rgba(0,0,0,0.08);border:1px solid #e0e0e0;">
            <div class="carousel-inner">
                @foreach($detailBanners as $idx => $pb)
                    @php $pbLink = $pb->resolveLink(); @endphp
                    <div class="carousel-item {{ $idx === 0 ? 'active' : '' }}">
                        @if($pbLink !== '')
                            <a href="{{ $pbLink }}" @if($pb->open_new_tab) target="_blank" rel="noopener noreferrer" @endif style="display:block;">
                                {!! \App\Support\ResponsiveImageHelper::renderBanner($pb->resolveDesktopImage(), $pb->resolveMobileImage(), [
                                    'alt'   => $pb->resolveAlt(),
                                    'lazy'  => $idx > 0,
                                    'style' => 'width:100%;height:auto;display:block;',
                                ]) !!}
                            </a>
                        @else
                            {!! \App\Support\ResponsiveImageHelper::renderBanner($pb->resolveDesktopImage(), $pb->resolveMobileImage(), [
                                'alt'   => $pb->resolveAlt(),
                                'lazy'  => $idx > 0,
                                'style' => 'width:100%;height:auto;display:block;',
                            ]) !!}
                        @endif
                    </div>
                @endforeach
            </div>
            <a class="carousel-control-prev" href="#{{ $detailCarouselId }}" role="button" data-slide="prev" style="width:32px;">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="sr-only">Previous</span>
            </a>
            <a class="carousel-control-next" href="#{{ $detailCarouselId }}" role="button" data-slide="next" style="width:32px;">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="sr-only">Next</span>
            </a>
        </div>
    </div>
@endif
