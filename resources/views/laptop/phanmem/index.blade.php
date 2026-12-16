@extends('templates.laptop.master')
@section('content')
    <div class="nav-menu-background2"></div>
    <main class="main-content">
        <div class="container">
            <nav class="breadcrumb" aria-label="breadcrumb">
                <a href="{{ locale_url('/') }}">{{ ui('common.home', 'Trang chủ') }}</a>
                <span class="separator">›</span>
                <a class="unactive">Phần mềm bản quyền</a>
            </nav>

            <!-- 1. BANNER -->
            <div class="top-dashboard-section mb-2">
                @include('laptop.partials._category_banner_slot', [
                    'bannerPage' => 'software',
                    'scopes'     => ['software'],
                ])
            </div>
            <script>
                $(document).ready(function(){
                    if ($('.th-banner-slider').length > 0) {
                        $('.th-banner-slider').slick({
                            slidesToShow: 2, slidesToScroll: 1, autoplay: true, autoplaySpeed: 4000, arrows: true, dots: false,
                            responsive: [{ breakpoint: 768, settings: { slidesToShow: 1, arrows: false, dots: true } }]
                        });
                    }
                });
                function hideDashboardSection(sectionId) { $('#' + sectionId).slideUp(300); }
            </script>

            <!-- ============================================================== -->
            <!-- 2. KHỐI ĐIỀU HƯỚNG ĐỐI TƯỢNG (HSSV & DOANH NGHIỆP) -->
            <!-- ============================================================== -->
            <style>
                .target-group-wrapper { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 30px; margin-top: 15px; }
                .tg-card { background: #fff; border: 1px solid #eaeaea; border-radius: 12px; padding: 24px; text-align: center; text-decoration: none !important; transition: all 0.3s ease; display: flex; flex-direction: column; align-items: center; justify-content: center; position: relative; overflow: hidden; }
                .tg-card::before { content: ""; position: absolute; top: 0; left: 0; width: 100%; height: 4px; background: #0159a0; opacity: 0; transition: 0.3s; }
                .tg-card:hover { border-color: #0159a0; box-shadow: 0 8px 24px rgba(1, 89, 160, 0.08); transform: translateY(-3px); }
                .tg-card:hover::before { opacity: 1; }
                .tg-icon { width: 64px; height: 64px; background: #f0f7ff; color: #0159a0; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 28px; margin-bottom: 16px; transition: 0.3s; }
                .tg-card:hover .tg-icon { background: #0159a0; color: #fff; }
                .tg-title { font-size: 18px; font-weight: 700; color: #333; margin-bottom: 8px; }
                .tg-desc { font-size: 14px; color: #666; margin-bottom: 0; }
                .tg-badge { position: absolute; top: 12px; right: 12px; background: #ffebee; color: #d32f2f; font-size: 11px; font-weight: bold; padding: 4px 8px; border-radius: 4px; }
            </style>
            <!--
            <div class="target-group-wrapper">
                <a href="/phan-mem-hoc-sinh-sinh-vien" class="tg-card">
                    <span class="tg-badge">Ưu đãi Mail Edu</span>
                    <div class="tg-icon"><i class="fas fa-user-graduate"></i></div>
                    <h3 class="tg-title">Khối Học Sinh - Sinh Viên</h3>
                    <p class="tg-desc">Tư vấn lộ trình phần mềm học tập, tối ưu chi phí, nhận đặc quyền miễn phí qua Email Edu.</p>
                </a>
                <a href="/phan-mem-doanh-nghiep" class="tg-card">
                    <div class="tg-icon" style="color: #2e7d32; background: #e8f5e9;"><i class="fas fa-building"></i></div>
                    <h3 class="tg-title">Khối Doanh Nghiệp (B2B)</h3>
                    <p class="tg-desc">Giải pháp cấp phép phần mềm (Licensing) cho tổ chức, công ty. Hỗ trợ VAT & Hợp đồng.</p>
                </a>
            </div>-->

            <!-- ============================================================== -->
            <!-- 3. GỘP CHUNG DANH MỤC (BẢN QUYỀN + MIỄN PHÍ) -->
            <!-- ============================================================== -->
            <style>
                .pc-cat-wrapper { margin-bottom: 30px; background: #fff; padding: 20px 24px; border-radius: 12px; border: 1px solid #eaeaea; }
                .pc-cat-title { font-size: 18px; font-weight: 700; color: #0159a0; margin-bottom: 20px; display: flex; align-items: center; gap: 8px; text-transform: uppercase; letter-spacing: 0.5px; }
                .pc-cat-list { display: flex; flex-wrap: nowrap; gap: 15px; overflow-x: auto; padding-bottom: 10px; -ms-overflow-style: none; scrollbar-width: none; }
                .pc-cat-list::-webkit-scrollbar { display: none; }
                
                .pc-cat-item { flex: 0 0 auto; display: flex; flex-direction: column; align-items: center; justify-content: flex-start; width: 130px; min-height: 125px; padding: 16px 10px; background: #fdfdfd; border: 1px solid #eee; border-radius: 10px; text-decoration: none !important; color: #444; transition: all 0.25s ease; text-align: center; position: relative; }
                .pc-cat-item img, .pc-cat-item .cat-icon { width: 45px; height: 45px; object-fit: contain; margin-bottom: 12px; transition: transform 0.3s ease; }
                .pc-cat-item .cat-icon { font-size: 40px; color: #10b981; display: flex; align-items: center; justify-content: center; }
                .pc-cat-item:hover { border-color: #0159a0; box-shadow: 0 4px 15px rgba(1, 89, 160, 0.1); background: #fff; }
                .pc-cat-item:hover img, .pc-cat-item:hover .cat-icon { transform: translateY(-3px); }
                .pc-cat-item.active { background-color: #f0f7ff; border-color: #0159a0; color: #0159a0; font-weight: 600; }
                .pc-cat-item .pc-cat-name { font-size: 13px; line-height: 1.4; font-weight: 600; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
                
                .section-divider { display: inline-block; width: 2px; background: #eaeaea; margin: 0 10px; border-radius: 2px; }
            </style>

            @if(isset($brands) && $brands->count() > 0)
            <div class="pc-cat-wrapper">
                <h3 class="pc-cat-title"><i class="fas fa-layer-group"></i> Phân loại Phần mềm</h3>
                <div class="pc-cat-list">
                    
                    <!-- Nhóm 1: Vòng lặp các danh mục đang có trong DB -->
                    @foreach($brands as $brand)
                        @php
                            $expectedPath = isset($brand->type) && !str_starts_with($brand->slug, $brand->type . '-') 
                                ? $brand->type . '-' . $brand->slug 
                                : $brand->slug;
                            $href = '/' . $expectedPath; 
                            if (isset($urlSuffix)) { $href .= $urlSuffix; }
                            $currentPath = request()->path(); 
                            $isActive = ($currentPath == $expectedPath) ? 'active' : '';
                        @endphp
                        
                        @if($isActive == 'active')
                            <input type="hidden" name="{{ $brand->slug_name }}" value="{{ $brand->slug_value }}">
                        @endif
                        
                        <a href="{{ $href }}" class="pc-cat-item {{ $isActive }}" data-value="{{ $brand->slug_value }}">
                            <img loading="lazy" src="/upload/{{ $brand->image_cate }}" alt="{{ $brand->name }}" />
                            <span class="pc-cat-name">{{ $brand->name }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- ============================================================== -->
            <!-- 4. KHU VỰC BỘ LỌC TÌM KIẾM CŨ (GIỮ NGUYÊN HOÀN TOÀN) -->
            <!-- ============================================================== -->
            <div class="filter-criteria-wrapper">
                <div id="active-filters-area" class="filter-row active-row" style="display: none;">
                    <div class="filter-label text-primary">{{ ui('product.selected_filters', 'Đang chọn:') }}</div>
                    <div class="filter-items-container align-items-center">
                        <div id="filter-tags" class="d-inline-flex flex-wrap" style="gap: 8px;"></div>
                        <button type="button" class="btn btn-sm text-danger p-0 ml-2 font-weight-bold" onclick="clearAllFilters()" style="font-size: 13px;"><u>{{ ui('product.clear_all', 'Xóa tất cả') }}</u></button>
                    </div>
                </div>

                <div class="filter-row">
                    <div class="filter-label">Khoảng giá phần mềm:</div>
                    <div class="filter-items-container">
                        <div class="filter-item-box filter-item" id="filter-muc-gia">
                            <div class="radio-grid-box inline-radio-price">
                                <label class=""><input type="radio" class="d-none" name="muc-gia" value="duoi-500-nghin" onclick="handleModalFilterChange(this, 'muc-gia', 'Dưới 500.000đ', 'filter-muc-gia'); applyAndViewResults();"><span>Dưới 500k</span></label>
                                <label class=""><input type="radio" class="d-none" name="muc-gia" value="tu-500-1-trieu" onclick="handleModalFilterChange(this, 'muc-gia', '500đ - 1 Triệu', 'filter-muc-gia'); applyAndViewResults();"><span>500k - 1 Triệu</span></label>
                                <label class=""><input type="radio" class="d-none" name="muc-gia" value="tu-1-3-trieu" onclick="handleModalFilterChange(this, 'muc-gia', '1 - 3 Triệu', 'filter-muc-gia'); applyAndViewResults();"><span>1 - 3 Triệu</span></label>
                                <label class=""><input type="radio" class="d-none" name="muc-gia" value="tu-3-5-trieu" onclick="handleModalFilterChange(this, 'muc-gia', '3 - 5 Triệu', 'filter-muc-gia'); applyAndViewResults();"><span>3 - 5 Triệu</span></label>
                                <label class=""><input type="radio" class="d-none" name="muc-gia" value="tu-5-10-trieu" onclick="handleModalFilterChange(this, 'muc-gia', '5 - 10 Triệu', 'filter-muc-gia'); applyAndViewResults();"><span>5 - 10 Triệu</span></label>
                                <label class=""><input type="radio" class="d-none" name="muc-gia" value="tren-10-trieu" onclick="handleModalFilterChange(this, 'muc-gia', 'Trên 10 Triệu', 'filter-muc-gia'); applyAndViewResults();"><span>Trên 10 Triệu</span></label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <form method="get" id="filter-form" style="display: contents;">
                <div class="tgdd-filter-container border-box-radius p-2">
                    <div class="tgdd-sort-row">
                        <span class="tgdd-sort-title d-none d-md-inline-block">{{ ui('product.sort_by', 'Sắp xếp theo') }}:</span>
                        
                        @php $currentSort = ''; @endphp
                        
                        <label class="tgdd-sort-btn filter-sort-chip">
                            <input type="radio" class="d-none" name="sap-xep-theo" value="noi-bat" onclick="handleChipClick(this, 'sap-xep-theo', 'Nổi bật', 'filter-sort-chip', null)"> {{ ui('product.sort_featured', 'Nổi bật') }}
                        </label>
                        <i class="ellipse"></i>
                        <label class="tgdd-sort-btn filter-sort-chip {{ $currentSort == 'ban-chay' ? 'active' : '' }}">
                            <input type="radio" class="d-none" name="sap-xep-theo" value="ban-chay" {{ $currentSort == 'ban-chay' ? 'checked' : '' }} onclick="handleChipClick(this, 'sap-xep-theo', 'Bán chạy', 'filter-sort-chip', null)"> {{ ui('product.sort_bestseller', 'Bán chạy') }}
                        </label>
                        <i class="ellipse"></i>
                        <label class="tgdd-sort-btn filter-sort-chip {{ $currentSort == 'giam-gia' ? 'active' : '' }}">
                            <input type="radio" class="d-none" name="sap-xep-theo" value="giam-gia" {{ $currentSort == 'giam-gia' ? 'checked' : '' }} onclick="handleChipClick(this, 'sap-xep-theo', 'Giảm giá', 'filter-sort-chip', null)"> {{ ui('product.sort_discount', 'Giảm giá') }}
                        </label>
                        <i class="ellipse"></i>
                        <label class="tgdd-sort-btn filter-sort-chip {{ $currentSort == 'moi' ? 'active' : '' }}">
                            <input type="radio" class="d-none" name="sap-xep-theo" value="moi" {{ $currentSort == 'moi' ? 'checked' : '' }} onclick="handleChipClick(this, 'sap-xep-theo', 'Mới', 'filter-sort-chip', null)"> {{ ui('product.sort_newest', 'Mới nhất') }}
                        </label>
                        <i class="ellipse"></i>

                        <div class="tgdd-dropdown-wrapper" onclick="togglePopup(event, 'popup-gia')">
                            <span id="label-gia" class="tgdd-sort-text">{{ ui('product.sort_price', 'Giá') }} <i class="fas fa-caret-down ml-1"></i></span>
                            <div id="popup-gia" class="simple-popup">
                                <label class="filter-sort-popup-chip">
                                    <input type="radio" class="d-none" name="sap-xep-gia" value="gia-thap" onclick="handleChipClick(this, 'sap-xep-theo', 'Giá thấp đến cao', null, 'popup-gia'); closeAllPopups();"> {{ ui('product.sort_price_asc', 'Giá thấp đến cao') }}
                                </label>
                                <label class="filter-sort-popup-chip">
                                    <input type="radio" class="d-none" name="sap-xep-gia" value="gia-cao" onclick="handleChipClick(this, 'sap-xep-theo', 'Giá cao xuống thấp', null, 'popup-gia'); closeAllPopups();"> {{ ui('product.sort_price_desc', 'Giá cao đến thấp') }}
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            <!-- ============================================================== -->
            <!-- 5. GRID HIỂN THỊ SẢN PHẨM CŨ (GIỮ NGUYÊN HOÀN TOÀN) -->
            <!-- ============================================================== -->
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
                    <h3 class="empty-title mb-2" style="font-size: 20px; font-weight: 700; color: #0159a0;">{{ ui('product.no_matching_title', 'Rất tiếc, không tìm thấy sản phẩm phù hợp!') }}</h3>
                    <p class="empty-desc text-muted mb-4" style="font-size: 15px;">Chúng tôi không tìm thấy thiết bị nào khớp với các tiêu chí lọc của bạn. Vui lòng thử lại.</p>
                    <button type="button" class="btn btn-outline-primary px-4 py-2 font-weight-bold" style="border-radius: 8px;" onclick="clearAllFilters()">
                        <i class="fas fa-undo-alt mr-2"></i> {{ ui('product.clear_all_filters', 'Xóa tất cả bộ lọc') }}
                    </button>
                </div>
            </div>

            <!-- SEO CONTENT BÊN DƯỚI -->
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
                        <div class="feature-icon"><img loading="lazy" src="/templates/laptopre/assets/images/thuonghieu.png" alt="Icon"></div>
                        <div class="feature-text"><p class="feature-title">{{ ui('product.trust_brand_title', 'Thương hiệu đảm bảo') }}</p><p class="feature-desc">{{ ui('product.trust_brand_desc', 'Nhập khẩu, bảo hành chính hãng') }}</p></div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon"><img loading="lazy" src="/templates/laptopre/assets/images/doi-tra.png" alt="Icon"></div>
                        <div class="feature-text"><p class="feature-title">{{ ui('product.trust_return_title', 'Đổi trả dễ dàng') }}</p><p class="feature-desc">{{ ui('product.trust_return_desc', 'Theo chính sách đổi trả tại Thanh Hương') }}</p></div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon"><img loading="lazy" src="/templates/laptopre/assets/images/giao-hang.png" alt="Icon"></div>
                        <div class="feature-text"><p class="feature-title">{{ ui('product.trust_shipping_title', 'Giao hàng miễn phí') }}</p><p class="feature-desc">{{ ui('product.trust_shipping_desc', 'Trên toàn quốc') }}</p></div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon"><img loading="lazy" src="/templates/laptopre/assets/images/chat-luong.png" alt="Icon"></div>
                        <div class="feature-text"><p class="feature-title">{{ ui('product.trust_quality_title', 'Sản phẩm chất lượng') }}</p><p class="feature-desc">{{ ui('product.trust_quality_desc', 'Đảm bảo tương thích và độ bền cao') }}</p></div>
                    </div>
                </div>
            </div>
        </div>
    </main>

<!-- JAVASCRIPT GỐC TỪ SOURCE CŨ 100% -->
@php
    $listingConfig = [
        'ajaxUrl'       => locale_url(route('laptop.page.listing_filter', [], false)),
        'productType'   => 'phan-mem',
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
    <meta name="keywords" content="{{ $category->title_seo }}" />
    <meta name="news_keywords" content="{{ $category->title_seo }}" />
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