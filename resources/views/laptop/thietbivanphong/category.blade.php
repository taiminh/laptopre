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
                @if($parent)
                <span class="separator">›</span>
                <a href="{{ locale_url('/' . $parent->slug) }}">{{ $parent->tr('name') }}</a>
                @endif
                <span class="separator">›</span>
                <a class="unactive">{{ method_exists($category, 'tr') ? $category->tr('name') : $category->name }}</a>
            </nav>

            <div class="top-dashboard-section mb-2">
                <div class="col-12 mb-3 p-0">
                    @include('laptop.layout.quick-category-nav')
                </div>

                @include('laptop.partials._category_banner_slot', [
                    'bannerPage'   => 'office_category',
                    'scopes'       => ['office_category'],
                    'categorySlug' => $category->slug ?? '',
                ])
            </div>
            <script>
                $(document).ready(function(){
                    if ($('.th-banner-slider').length > 0 && $.fn.slick) {
                        $('.th-banner-slider').slick({
                            slidesToShow: 2,
                            slidesToScroll: 1,
                            autoplay: true,
                            autoplaySpeed: 4000,
                            arrows: true,
                            dots: false,
                            responsive: [
                                { breakpoint: 768, settings: { slidesToShow: 1, arrows: false, dots: true } }
                            ]
                        });
                    }
                });
                function hideDashboardSection(sectionId) {
                    $('#' + sectionId).slideUp(300);
                }
            </script>

            @php
                $deviceIcons = [
                    'may-in'                          => 'fas fa-print',
                    'may-in-laser'                    => 'fas fa-print',
                    'may-in-phun'                     => 'fas fa-tint',
                    'may-in-hoa-don'                  => 'fas fa-receipt',
                    'may-in-tem-nhan-dau-doc-ma-vach' => 'fas fa-barcode',
                    'may-in-kim'                      => 'fas fa-file-invoice',
                    'may-scan'                        => 'fas fa-copy',
                    'may-photocopy'                   => 'fas fa-copy',
                    'vat-tu-thay-the-may-in'          => 'fas fa-tools',
                    'may-cham-cong'                   => 'fas fa-clock',
                    'thiet-bi-van-phong-khac'         => 'fas fa-video',
                ];
            @endphp

            @if(isset($brands) && $brands->count() > 0)
            <div class="pc-cat-wrapper">
                <h3 class="pc-cat-title"><i class="fas fa-print"></i> {{ ui('header.office_devices', 'Thiết bị văn phòng') }}</h3>
                <div class="pc-cat-list">
                    @foreach($brands as $brand)
                        @php
                            $slugBase = $brand->slug_value ?: $brand->slug_name;
                            $expectedPath = (isset($brand->type) && strpos($slugBase, $brand->type . '-') !== 0)
                                ? $brand->type . '-' . $slugBase
                                : $slugBase;
                            $href = locale_url('/' . $expectedPath);
                            $currentRel = trim((string) preg_replace('#^(en|vi)/#', '', ltrim(request()->path(), '/')), '/');
                            $isActive = ($currentRel === $expectedPath) ? 'active' : '';
                            $iconClass = $deviceIcons[$slugBase] ?? ($deviceIcons[$brand->slug_name] ?? 'fas fa-print');
                        @endphp
                        <a href="{{ $href }}" class="pc-cat-item {{ $isActive }}" data-value="{{ $slugBase }}">
                            <div class="pc-cat-icon">
                                <i class="{{ $iconClass }}"></i>
                            </div>
                            <span class="pc-cat-name">{{ method_exists($brand, 'tr') ? $brand->tr('value') : $brand->value }}</span>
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

                @include('laptop.layout._sub_param_filters')

                <div class="filter-row">
                    <div class="filter-label">{{ ui('product.price_range', 'Khoảng giá:') }}</div>
                    <div class="filter-items-container">
                        <div class="filter-item-box filter-item" id="filter-muc-gia">
                            <div class="radio-grid-box inline-radio-price">
                                <label>
                                    <input type="radio" class="d-none" name="muc-gia" value="duoi-500-nghin"
                                        onclick="handleModalFilterChange(this, 'muc-gia', 'Dưới 500.000đ', 'filter-muc-gia'); applyAndViewResults();">
                                    <span>Dưới 500k</span>
                                </label>
                                <label>
                                    <input type="radio" class="d-none" name="muc-gia" value="tu-500-1-trieu"
                                        onclick="handleModalFilterChange(this, 'muc-gia', '500k - 1 Triệu', 'filter-muc-gia'); applyAndViewResults();">
                                    <span>500k - 1 Triệu</span>
                                </label>
                                <label>
                                    <input type="radio" class="d-none" name="muc-gia" value="tu-1-3-trieu"
                                        onclick="handleModalFilterChange(this, 'muc-gia', '1 - 3 Triệu', 'filter-muc-gia'); applyAndViewResults();">
                                    <span>1 - 3 Triệu</span>
                                </label>
                                <label>
                                    <input type="radio" class="d-none" name="muc-gia" value="tu-3-5-trieu"
                                        onclick="handleModalFilterChange(this, 'muc-gia', '3 - 5 Triệu', 'filter-muc-gia'); applyAndViewResults();">
                                    <span>3 - 5 Triệu</span>
                                </label>
                                <label>
                                    <input type="radio" class="d-none" name="muc-gia" value="tu-5-10-trieu"
                                        onclick="handleModalFilterChange(this, 'muc-gia', '5 - 10 Triệu', 'filter-muc-gia'); applyAndViewResults();">
                                    <span>5 - 10 Triệu</span>
                                </label>
                                <label>
                                    <input type="radio" class="d-none" name="muc-gia" value="tren-10-trieu"
                                        onclick="handleModalFilterChange(this, 'muc-gia', 'Trên 10 Triệu', 'filter-muc-gia'); applyAndViewResults();">
                                    <span>Trên 10 Triệu</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <form method="get" id="filter-form" style="display: contents;">
                <div class="tgdd-filter-container border-box-radius p-2">
                    <div class="tgdd-sort-row">
                        <span class="tgdd-sort-title d-none d-md-inline-block">{{ ui('product.sort_by', 'Sắp xếp theo') }}:</span>
                        <label class="tgdd-sort-btn filter-sort-chip">
                            <input type="radio" class="d-none" name="sap-xep-theo" value="noi-bat"
                                onclick="handleChipClick(this, 'sap-xep-theo', 'Nổi bật', 'filter-sort-chip', null)"> {{ ui('product.sort_featured', 'Nổi bật') }}
                        </label>
                        <i class="ellipse"></i>
                        <label class="tgdd-sort-btn filter-sort-chip">
                            <input type="radio" class="d-none" name="sap-xep-theo" value="ban-chay"
                                onclick="handleChipClick(this, 'sap-xep-theo', 'Bán chạy', 'filter-sort-chip', null)"> {{ ui('product.sort_bestseller', 'Bán chạy') }}
                        </label>
                        <i class="ellipse"></i>
                        <label class="tgdd-sort-btn filter-sort-chip">
                            <input type="radio" class="d-none" name="sap-xep-theo" value="giam-gia"
                                onclick="handleChipClick(this, 'sap-xep-theo', 'Giảm giá', 'filter-sort-chip', null)"> {{ ui('product.sort_discount', 'Giảm giá') }}
                        </label>
                        <i class="ellipse"></i>
                        <label class="tgdd-sort-btn filter-sort-chip">
                            <input type="radio" class="d-none" name="sap-xep-theo" value="moi"
                                onclick="handleChipClick(this, 'sap-xep-theo', 'Mới', 'filter-sort-chip', null)"> {{ ui('product.sort_newest', 'Mới nhất') }}
                        </label>
                        <i class="ellipse"></i>
                        <div class="tgdd-dropdown-wrapper" onclick="togglePopup(event, 'popup-gia')">
                            <span id="label-gia" class="tgdd-sort-text">{{ ui('product.sort_price', 'Giá') }} <i class="fas fa-caret-down ml-1"></i></span>
                            <div id="popup-gia" class="simple-popup">
                                <label class="filter-sort-popup-chip">
                                    <input type="radio" class="d-none" name="sap-xep-gia" value="gia-thap"
                                        onclick="handleChipClick(this, 'sap-xep-theo', 'Giá thấp đến cao', null, 'popup-gia'); closeAllPopups();"> {{ ui('product.sort_price_asc', 'Giá thấp đến cao') }}
                                </label>
                                <label class="filter-sort-popup-chip">
                                    <input type="radio" class="d-none" name="sap-xep-gia" value="gia-cao"
                                        onclick="handleChipClick(this, 'sap-xep-theo', 'Giá cao xuống thấp', null, 'popup-gia'); closeAllPopups();"> {{ ui('product.sort_price_desc', 'Giá cao đến thấp') }}
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            <div class="category-products-wrapper bg-white border-box-radius mb-3 p-md-4 shadow-sm">
                <h1 class="th-cat-page-h1">{{ isset($category) && $category ? (method_exists($category, 'tr') ? $category->tr('name') : $category->name) : '' }}</h1>
                @php $arr = "["; @endphp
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
                    <h3 class="empty-title mb-2" style="font-size: 20px; font-weight: 700; color: #1b7ad8;">{{ ui('product.no_matching_title', 'Rất tiếc, không tìm thấy sản phẩm phù hợp!') }}</h3>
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
                            <h5 class="modal-title font-weight-bold" id="seoContentModalLabel" style="color: #1b7ad8;">
                                <i class="fas fa-book-open mr-2"></i> {{ ui('product.detailed_intro', 'Giới thiệu chi tiết:') }} {{ $category->name }}
                            </h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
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
                        <div class="feature-icon"><img loading="lazy" src="/templates/laptopre/assets/images/thuonghieu.png" alt="Icon"></div>
                        <div class="feature-text">
                            <p class="feature-title">{{ ui('product.trust_brand_title', 'Thương hiệu đảm bảo') }}</p>
                            <p class="feature-desc">{{ ui('product.trust_brand_desc', 'Nhập khẩu, bảo hành chính hãng') }}</p>
                        </div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon"><img loading="lazy" src="/templates/laptopre/assets/images/doi-tra.png" alt="Icon"></div>
                        <div class="feature-text">
                            <p class="feature-title">{{ ui('product.trust_return_title', 'Đổi trả dễ dàng') }}</p>
                            <p class="feature-desc">{{ ui('product.trust_return_desc', 'Theo chính sách đổi trả tại Thanh Hương') }}</p>
                        </div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon"><img loading="lazy" src="/templates/laptopre/assets/images/giao-hang.png" alt="Icon"></div>
                        <div class="feature-text">
                            <p class="feature-title">{{ ui('product.trust_shipping_title', 'Giao hàng miễn phí') }}</p>
                            <p class="feature-desc">{{ ui('product.trust_shipping_desc', 'Trên toàn quốc') }}</p>
                        </div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon"><img loading="lazy" src="/templates/laptopre/assets/images/chat-luong.png" alt="Icon"></div>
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
        'productType'   => 'thiet-bi-van-phong',
        'categorySlug'  => $new_slug ?? ($category->slug ?? ''),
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
    @php $seoTitle = ($category && !empty($category->title_seo)) ? $category->title_seo : ($category ? $category->name : 'Thiết bị văn phòng'); @endphp
    <title>{{ $seoTitle }}</title>
    <meta name="keywords" content="{{ $seoTitle }}" />
    <meta name="description" content="{{ $category->description_seo ?? '' }}"/>
    <meta property="og:title" content="{{ $seoTitle }}" />
    <meta property="og:description" content="{{ $category->description_seo ?? '' }}" />
    @if($category && !empty($category->image_cate))
    <meta property="og:image" content="{{ url('/upload/' . $category->image_cate) }}" />
    @endif
    <meta property="og:url" itemprop="url" content="{{ url()->current() }}">
    <meta property="og:type" content="website" />
    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/category.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/slide.css') }}">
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
