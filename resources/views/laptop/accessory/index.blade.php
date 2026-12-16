@extends('templates.laptop.master')
@section('content')
    @php
        $parent = App\Model\Category::where('slug', $category->type)->first();
    @endphp
    <div class="nav-menu-background2"></div>
    <main class="main-content">
        <div class="container">
            <nav class="breadcrumb" aria-label="breadcrumb">
                <a href="{{ locale_url('/') }}">{{ ui('common.home', 'Trang chủ') }}</a>
                <span class="separator">›</span>
                <a class="unactive">{{ ui('header.accessories', 'Phụ kiện') }}</a>
            </nav>

            <div class="top-dashboard-section mb-2">
                <div class="col-12 mb-3 p-0">
                    @include('laptop.layout.quick-category-nav')
                </div>
                @include('laptop.partials._category_banner_slot', [
                    'bannerPage'          => 'accessory',
                    'scopes'              => ['accessory'],
                    'includeBannerScript' => true,
                ])
            </div>

            @if(isset($brands) && $brands->count() > 0)
            <div class="accessory-cat-wrapper">
                <h3 class="accessory-cat-title"><i class="fas fa-headphones-alt"></i> {{ ui('pages.accessory_categories', 'Danh mục Phụ kiện') }}</h3>
                <div class="accessory-cat-list">
                    @foreach($brands as $brand)
                        @php
                            $expectedPath = isset($brand->type) && !str_starts_with($brand->slug_value, $brand->type . '-')
                                ? $brand->type . '-' . $brand->slug_value
                                : $brand->slug_value;

                            $href = '/' . $expectedPath;
                            if (isset($urlSuffix)) {
                                $href .= $urlSuffix;
                            }
                            $currPathClean = trim(preg_replace('#^en/#i', '', request()->path()), '/');
                            $isActive = ($currPathClean === $expectedPath) ? 'active' : '';
                        @endphp

                        <a href="{{ locale_url($href) }}" class="accessory-cat-item {{ $isActive }}" data-value="{{ $brand->slug_value }}">
                            <div class="accessory-cat-icon" style="height: 30px; display: flex; align-items: center; justify-content: center; margin-bottom: 8px;">
                                @if($brand->icon && $brand->icon != 'category/no-image.png')
                                    @if(str_contains($brand->icon, 'fa-'))
                                        <i class="{{ $brand->icon }}" style="font-size: 24px;"></i>
                                    @else
                                        <img loading="lazy" src="/upload/{{ $brand->icon }}" alt="{{ $brand->value }}" style="max-height: 28px; width: auto; object-fit: contain;">
                                    @endif
                                @else
                                    <i class="fas fa-plug" style="font-size: 22px;"></i>
                                @endif
                            </div>
                            <span class="accessory-cat-name">{{ method_exists($brand, 'tr') ? $brand->tr('value') : $brand->value }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
            @endif
            <div class="filter-criteria-wrapper">
                <div id="active-filters-area" class="filter-row active-row" style="display: none;">
                    <div class="filter-label text-primary">{{ ui('product.selected_filters', 'Đang chọn:') }}</div>
                    <div class="filter-items-container align-items-center">
                        <div id="filter-tags" class="d-inline-flex flex-wrap" style="gap: 8px;"></div>
                        <button type="button" class="btn btn-sm text-danger p-0 ml-2 font-weight-bold" onclick="clearAllFilters()" style="font-size: 13px;"><u>{{ ui('product.clear_all', 'Xóa tất cả') }}</u></button>
                    </div>
                </div>

                <div class="filter-row">
                    <div class="filter-label">{{ ui('product.price_range', 'Khoảng giá:') }}</div>
                    <div class="filter-items-container">
                        <div class="filter-item-box filter-item" id="filter-muc-gia">
                            <div class="radio-grid-box inline-radio-price">
                                <label class="">
                                    <input type="radio" class="d-none" name="muc-gia" value="duoi-500k" 
                                        onclick="handleModalFilterChange(this, 'muc-gia', 'Dưới 500.000đ', 'filter-muc-gia'); applyAndViewResults();">
                                    <span>Dưới 500.000đ</span>
                                </label>
                                <label class="">
                                    <input type="radio" class="d-none" name="muc-gia" value="tu-500k-1tr" 
                                        onclick="handleModalFilterChange(this, 'muc-gia', 'Từ 500k - 1 triệu', 'filter-muc-gia'); applyAndViewResults();">
                                    <span>Từ 500k - 1 triệu</span>
                                </label>
                                <label class="">
                                    <input type="radio" class="d-none" name="muc-gia" value="tu-1-2-trieu" 
                                        onclick="handleModalFilterChange(this, 'muc-gia', 'Từ 1 - 2 triệu', 'filter-muc-gia'); applyAndViewResults();">
                                    <span>Từ 1 - 2 triệu</span>
                                </label>
                                <label class="">
                                    <input type="radio" class="d-none" name="muc-gia" value="tu-2-5-trieu" 
                                        onclick="handleModalFilterChange(this, 'muc-gia', 'Từ 2 - 5 triệu', 'filter-muc-gia'); applyAndViewResults();">
                                    <span>Từ 2 - 5 triệu</span>
                                </label>
                                <label class="">
                                    <input type="radio" class="d-none" name="muc-gia" value="tren-5-trieu" 
                                        onclick="handleModalFilterChange(this, 'muc-gia', 'Trên 5 triệu', 'filter-muc-gia'); applyAndViewResults();">
                                    <span>Trên 5 triệu</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <form method="get" id="filter-form" style="display: contents;">
                
                <div class="tgdd-filter-container border-box-radius p-2">
                    @php
                        $accessoryBrands = \App\Model\Parameter::where('type', 'phu-kien')
                            ->where('slug_name', 'hang-san-xuat')
                            ->with('child')
                            ->first();
                        $accBrandCountMap = isset($optionCounts['hang-san-xuat']) && is_array($optionCounts['hang-san-xuat'])
                            ? $optionCounts['hang-san-xuat']
                            : null;
                        $visibleAccBrandChips = ($accessoryBrands && $accessoryBrands->child)
                            ? $accessoryBrands->child->filter(function ($b) use ($accBrandCountMap) {
                                if ($accBrandCountMap === null) {
                                    return true;
                                }
                                return ((int) ($accBrandCountMap[$b->slug_value] ?? 0)) > 0;
                            })
                            : collect();
                    @endphp
                    @if($visibleAccBrandChips->count() > 0)
                    <div class="d-flex flex-wrap align-items-center gap-5px mb-md-2 tgdd-brands-row">
                        @foreach($visibleAccBrandChips as $brand)
                            <label class="tgdd-chip filter-brand-chip mb-0" style="cursor: pointer;" title="{{ $brand->value }}">
                                <input type="radio" class="d-none" name="hang-san-xuat" value="{{ $brand->slug_value }}"
                                    onclick="handleChipClick(this, 'hang-san-xuat', '{{ $brand->value }}', 'filter-brand-chip', null)">
                                @php $accLogoUrl = (!$brand->icon || !str_contains($brand->icon, 'fa-')) ? th_brand_chip_logo($brand) : null; @endphp
                                @if($accLogoUrl || ($brand->icon && $brand->icon != 'category/no-image.png'))
                                    @if($brand->icon && str_contains($brand->icon, 'fa-'))
                                        <i class="{{ $brand->icon }}" style="font-size: 16px; color: #555;"></i> <span class="ml-1">{{ $brand->value }}</span>
                                    @else
                                        <img decoding="async" src="{{ $accLogoUrl ?: '/upload/' . $brand->icon }}" alt="{{ $brand->value }}">
                                    @endif
                                @else
                                    <span class="font-weight-bold" style="font-size: 12.5px;">{{ $brand->value }}</span>
                                @endif
                            </label>
                        @endforeach
                    </div>
                    @endif

                    
                    <div class="tgdd-sort-row">
                        <span class="tgdd-sort-title d-none d-md-inline-block">{{ ui('product.sort_by', 'Sắp xếp theo') }}:</span>
                        
                        @php $currentSort = ''; @endphp
                        
                        <label class="tgdd-sort-btn filter-sort-chip">
                            <input type="radio" class="d-none" name="sap-xep-theo" value="noi-bat" 
                                onclick="handleChipClick(this, 'sap-xep-theo', 'Nổi bật', 'filter-sort-chip', null)"> {{ ui('product.sort_featured', 'Nổi bật') }}
                        </label>
                        <i class="ellipse"></i>
                        <label class="tgdd-sort-btn filter-sort-chip {{ $currentSort == 'ban-chay' ? 'active' : '' }}">
                            <input type="radio" class="d-none" name="sap-xep-theo" value="ban-chay" {{ $currentSort == 'ban-chay' ? 'checked' : '' }} 
                                onclick="handleChipClick(this, 'sap-xep-theo', 'Bán chạy', 'filter-sort-chip', null)"> {{ ui('product.sort_bestseller', 'Bán chạy') }}
                        </label>
                        <i class="ellipse"></i>
                        <label class="tgdd-sort-btn filter-sort-chip {{ $currentSort == 'giam-gia' ? 'active' : '' }}">
                            <input type="radio" class="d-none" name="sap-xep-theo" value="giam-gia" {{ $currentSort == 'giam-gia' ? 'checked' : '' }} 
                                onclick="handleChipClick(this, 'sap-xep-theo', 'Giảm giá', 'filter-sort-chip', null)"> {{ ui('product.sort_discount', 'Giảm giá') }}
                        </label>
                        <i class="ellipse"></i>
                        <label class="tgdd-sort-btn filter-sort-chip {{ $currentSort == 'moi' ? 'active' : '' }}">
                            <input type="radio" class="d-none" name="sap-xep-theo" value="moi" {{ $currentSort == 'moi' ? 'checked' : '' }} 
                                onclick="handleChipClick(this, 'sap-xep-theo', 'Mới', 'filter-sort-chip', null)"> {{ ui('product.sort_newest', 'Mới nhất') }}
                        </label>
                        <i class="ellipse"></i>

                        <div class="tgdd-dropdown-wrapper" onclick="togglePopup(event, 'popup-gia')">
                            <span id="label-gia" class="tgdd-sort-text">{{ ui('product.sort_price', 'Giá') }} <i class="fas fa-caret-down ml-1"></i></span>
                            <div id="popup-gia" class="simple-popup">
                                <label class="filter-sort-popup-chip">
                                    <input type="radio" class="d-none" name="sap-xep-theo" value="gia-thap" 
                                        onclick="handleChipClick(this, 'sap-xep-theo', 'Giá thấp đến cao', null, 'popup-gia'); closeAllPopups();"> {{ ui('product.sort_price_asc', 'Giá thấp đến cao') }}
                                </label>
                                <label class="filter-sort-popup-chip">
                                    <input type="radio" class="d-none" name="sap-xep-theo" value="gia-cao" 
                                        onclick="handleChipClick(this, 'sap-xep-theo', 'Giá cao xuống thấp', null, 'popup-gia'); closeAllPopups();"> {{ ui('product.sort_price_desc', 'Giá cao đến thấp') }}
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            <div class="category-products-wrapper bg-white border-box-radius mb-3 p-md-4 shadow-sm">
                <h1 class="th-cat-page-h1">{{ isset($category) && $category ? (method_exists($category, 'tr') ? $category->tr('name') : $category->name) : '' }}</h1>
                @php 
                    $arr = "["; 
                @endphp

                <div class="product-grid" id="related-products">
                    @foreach ($all_products as $key => $product)
                        @if($key <= 9)
                            @php $arr .= "'$product->id',"; @endphp
                        @endif
                        @include('laptop.mayban._card', ['product' => $product])
                    @endforeach
                </div>

                @php $remCount = isset($remaining_products) ? (int)$remaining_products : max(0, (int)($count_products ?? 0) - 20); @endphp
                <div class="view-more-container mt-4 pt-3 justify-content-center" id="pagination-container" style="{{ $remCount > 0 ? 'display:flex;' : 'display:none;' }}">
                    <button type="button" class="btn-load-more" id="btn-load-more" onclick="loadMore()">
                        {{ ui('common.view_more', 'Xem thêm') }} <span id="remaining-count">{{ $remCount }}</span> {{ ui('product.products_unit', 'sản phẩm') }} <i class="fas fa-caret-down ml-2"></i>
                    </button>
                </div>

                <div id="empty-state-container" class="empty-state-container text-center py-5" style="{{ $all_products->count() === 0 ? 'display:block;' : 'display:none;' }}">
                    <img loading="lazy" src="{{ asset('templates/laptopre/assets/images/noti-search.png') }}" alt="Không tìm thấy sản phẩm" class="mb-4 mx-auto d-block" style="max-width: 130px; opacity: 0.85;">
                    <h3 class="empty-title mb-2" style="font-size: 20px; font-weight: 700; color: #0159a0;">{{ ui('product.no_matching_title', 'Rất tiếc, không tìm thấy sản phẩm phù hợp!') }}</h3>
                    <p class="empty-desc text-muted mb-4" style="font-size: 15px;">Chúng tôi không tìm thấy thiết bị nào khớp với các tiêu chí lọc của bạn. Vui lòng thử lại.</p>
                    <button type="button" class="btn btn-outline-primary px-4 py-2 font-weight-bold" style="border-radius: 8px;" onclick="clearAllFilters()">
                        <i class="fas fa-undo-alt mr-2"></i> {{ ui('product.clear_all_filters', 'Xóa tất cả bộ lọc') }}
                    </button>
                </div>
            </div>
            @php
                $rawContent = $category ? (method_exists($category, 'tr') ? ($category->tr('content') ?: $category->tr('header_content')) : ($category->content ?? $category->header_content)) : '';
                $catTitle = $category ? (method_exists($category, 'tr') ? $category->tr('name') : $category->name) : '';
                $processedContent = \App\Support\AppleProseNormalizer::render($rawContent, $catTitle);
            @endphp

            @if(!empty($processedContent))
            <div class="category-seo-wrapper border-box-radius mb-3 shadow-sm bg-white p-3 p-md-4">
                <div class="seo-content-preview th-apple-prose" id="seo-source-content">
                    {!! $processedContent !!}
                    <div class="seo-fade-overlay"></div>
                </div>
                
                <div class="text-center mt-2 position-relative" style="z-index: 2;">
                    <button type="button" class="btn-read-more-seo" data-toggle="modal" data-target="#seoContentModal">
                        {{ ui('product.read_more_article', 'Xem thêm bài viết') }} <i class="fas fa-angle-down ml-1"></i>
                    </button>
                </div>
            </div>

            <div class="modal fade" id="seoContentModal" tabindex="-1" role="dialog" aria-labelledby="seoContentModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-scrollable custom-modal-wide" role="document">
                    <div class="modal-content">
                        <div class="modal-header bg-light">
                            <h5 class="modal-title font-weight-bold" id="seoContentModalLabel" style="color: #0159a0;">
                                <i class="fas fa-book-open mr-2"></i> {{ ui('product.detailed_intro', 'Giới thiệu chi tiết:') }} {{ $category->name }}
                            </h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body seo-full-content th-apple-prose p-3 p-md-4" id="seo-modal-body-content"></div>
                        <div class="modal-footer bg-light border-top-0 justify-content-center">
                            <button type="button" class="btn btn-outline-secondary px-4" style="border-radius: 20px;" data-dismiss="modal">{{ ui('common.close', 'Đóng lại') }}</button>
                        </div>
                    </div>
                </div>
            </div>
            @endif
            @include('laptop.partials._category_bottom_banner')

            <div class="features-section border-box-radius">
                    <div class="features-grid">
                        <div class="feature-item">
                            <div class="feature-icon">
                                <img loading="lazy" src="/templates/laptopre/assets/images/thuonghieu.png" alt="Icon">
                            </div>
                            <div class="feature-text">
                                <p class="feature-title">{{ ui('product.trust_brand_title', 'Thương hiệu đảm bảo') }}</p>
                                <p class="feature-desc">{{ ui('product.trust_brand_desc', 'Nhập khẩu, bảo hành chính hãng') }}</p>
                            </div>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon">
                                <img loading="lazy" src="/templates/laptopre/assets/images/doi-tra.png" alt="Icon">
                            </div>
                            <div class="feature-text">
                                <p class="feature-title">{{ ui('product.trust_return_title', 'Đổi trả dễ dàng') }}</p>
                                <p class="feature-desc">{{ ui('product.trust_return_desc', 'Theo chính sách đổi trả tại Thanh Hương') }}</p>
                            </div>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon">
                                <img loading="lazy" src="/templates/laptopre/assets/images/giao-hang.png" alt="Icon">
                            </div>
                            <div class="feature-text">
                                <p class="feature-title">{{ ui('product.trust_shipping_title', 'Giao hàng miễn phí') }}</p>
                                <p class="feature-desc">{{ ui('product.trust_shipping_desc', 'Trên toàn quốc') }}</p>
                            </div>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon">
                                <img loading="lazy" src="/templates/laptopre/assets/images/chat-luong.png" alt="Icon">
                            </div>
                            <div class="feature-text">
                                <p class="feature-title">{{ ui('product.trust_quality_title', 'Sản phẩm chất lượng') }}</p>
                                <p class="feature-desc">{{ ui('product.trust_quality_desc', 'Đảm bảo tương thích và độ bền cao') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
        </div>
    </main>
@php
    $listingConfig = [
        'ajaxUrl'       => locale_url(route('laptop.page.listing_filter', [], false)),
        'productType'   => 'phu-kien',
        'categorySlug'  => '',
        'page'          => max(1, (int) request('page', 1)),
        'initialCounts' => $optionCounts ?? [],
        'loadingText'   => ui('common.loading', 'Đang tải...'),
        'viewMoreText'  => ui('common.view_more', 'Xem thêm'),
        'unitText'      => ui('product.products_unit', 'sản phẩm'),
    ];
@endphp
<script>
window.__PC_LISTING__ = {!! json_encode($listingConfig, JSON_UNESCAPED_UNICODE) !!};
</script>
@include('laptop.mayban._filter_script')
@stop
@section('header')
    <title>{{ $category->title_seo }}</title>
    <meta name="keywords" content="{{ $category->name }}" />
    <meta name="news_keywords" content="{{ $category->name }}" />
    <meta name="description" content="{{ $category->description_seo }}"/>
    <meta property="og:title" content="{{ $category->title_seo }}" />
    <meta property="og:description" content="{{ $category->description_seo }}" />
    <meta property="og:image" content= "{{ url('/upload/' . $category->image_cate) }}" />
    <meta property="og:url" itemprop="url" content="{{ url()->current() }}">
    <meta property="og:type" content="website" />
    <meta itemprop="name" content="Thanh Hương Technology" />
    <meta itemprop="description" content="{{ $category->description_seo }}" />
    <meta itemprop="image" content= "{{ url('/upload/' . $category->image_cate) }}" />
    <!-- Og Image -->
    <meta property="og:image:secure_url" content="{{ url('/upload/' . $category->image_cate) }}" />
    <meta property="og:image:type" content="image/png" />
    <meta property="og:image:width" content="1200" />
    <meta property="og:image:height" content="627" />
    <meta property="og:image:alt" content="{{ $category->title_seo }}" />
    
    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/category.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/slide.css') }}">
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "BreadcrumbList",
  "itemListElement": [
    {
      "@type": "ListItem",
      "position": 1,
      "name": "Trang chủ",
      "item": "{{ url('/') }}"
    }
    ,{
      "@type": "ListItem",
      "position": 2,
      "name": "{{ $category->name }}",
      "item": "{{ url()->current() }}"
    }
  ]
}
</script>
    
@stop
@section('dynamic')
    <script>
        dataLayer.push({
            'event': 'view_search',
            'remarketing_data': {      
               'ecomm_prodid': {!! rtrim($arr, ", ") !!}],
               'ecomm_pagetype': 'searchresults'
            }
       });
    </script>
@endsection
