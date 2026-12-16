@extends('templates.laptop.master')
@section('content')
    @php
    $countConfig = 0;
    @endphp
@if($content_type == 'laptop_moi')
@php
    $name_page = ui('product.laptop_new_page', 'Laptop mới');
@endphp
@elseif($content_type == 'laptop_moi_chinh_hang')
@php
    $name_page = ui('product.laptop_new_official', 'Laptop mới chính hãng');
@endphp
@else
@php
    $name_page = ui('product.laptop_new_imported', 'Laptop mới nhập khẩu');
@endphp
@endif
    <div class="nav-menu-background2"></div>
    <main class="main-content">
        <div class="container">
            <nav class="breadcrumb" aria-label="breadcrumb">
                <a href="{{ locale_url('/') }}">{{ ui('common.home', 'Trang chủ') }}</a>
                <span class="separator">›</span>
                <a class="unactive">{{ $name_page }}</a>
            </nav>

            
            <div class="top-dashboard-section mb-2">
                <div class="col-12 mb-3 p-0">
                    @include('laptop.layout.quick-category-nav')
                </div>
                @php
                    $setting_laptop = App\Model\Setting::where('key', $content_type)->first();
                    $laptopExtraSlides = [];
                    if ($setting_laptop) {
                        foreach ([1, 2, 3] as $hbIdx) {
                            $hbItem = $setting_laptop->child->where('key', 'header_banner_' . $hbIdx)->first();
                            if ($hbItem && trim((string) $hbItem->value) !== '') {
                                $laptopExtraSlides[] = [
                                    'desktop' => $hbItem->value,
                                    'mobile'  => $hbItem->rawMobileValue(),
                                    'link'    => '',
                                    'alt'     => 'Banner ' . $hbIdx,
                                ];
                            }
                        }
                    }
                    if (is_file(public_path('upload/setting/setting-1786345305.png'))) {
                        $laptopExtraSlides[] = ['desktop' => '/upload/setting/setting-1786345305.png', 'link' => '/cau-hoi-thuong-gap/dac-quyen-chia-se-rui-ro-bao-ve-thiet-bi-khoi-su-co-roi-vo-vao-nuoc-chay-no', 'alt' => 'Banner đặc quyền Thanh Hương'];
                    }
                    $laptopExtraSlides[] = ['desktop' => '/templates/laptopre/assets/images/trang-chu/meo-nhan-may-khong-cho.jpg', 'link' => '/cau-hoi-thuong-gap/bi-quyet-toi-uu-thoi-gian-trai-nghiem-mua-sam-0-phut-cho-doi', 'alt' => 'Mẹo nhận máy không chờ'];
                    $laptopExtraSlides[] = ['desktop' => '/templates/laptopre/assets/images/trang-chu/doi-cu-lay-moi.jpg', 'link' => '/cau-hoi-thuong-gap/doi-cu-lay-moi', 'alt' => 'Đổi cũ lấy mới'];
                    $laptopExtraSlides[] = ['desktop' => '/templates/laptopre/assets/images/trang-chu/tra-gop.jpg', 'link' => '/cau-hoi-thuong-gap/tra-gop-100-gia-tri-san-pham-qua-to-chuc-tin-dung-hd-saison-fe-mcredit', 'alt' => 'Trả góp'];
                    $laptopExtraSlides[] = ['desktop' => '/templates/laptopre/assets/images/trang-chu/huong-dan-mua-hang.jpg', 'link' => '/cau-hoi-thuong-gap/huong-dan-mua-hang', 'alt' => 'Hướng dẫn mua hàng'];
                @endphp
                @include('laptop.partials._category_banner_slot', [
                    'bannerPage'        => 'laptop',
                    'scopes'            => ['laptop'],
                    'legacyExtraSlides' => $laptopExtraSlides,
                ])
            </div>
            <script>
                $(document).ready(function(){
                    if ($('.th-banner-slider').length > 0 && $.fn.slick && !$('.th-banner-slider').hasClass('slick-initialized')) {
                        $('.th-banner-slider').slick({
                            slidesToShow: 2,
                            slidesToScroll: 1,
                            autoplay: true,
                            autoplaySpeed: 4000,
                            arrows: true,
                            dots: false,
                            responsive: [
                                {
                                    breakpoint: 768,
                                    settings: {
                                        slidesToShow: 1,
                                        arrows: false,
                                        dots: true
                                    }
                                }
                            ]
                        });
                    }
                });
                function hideDashboardSection(sectionId) {
                    let targetId = sectionId || 'promo-banner-section';
                    $('#' + targetId).slideUp(300);
                }
            </script>

            @php
                $brands = App\Model\Category::where('parent_id', 7)
                    ->whereNotIn('slug', ['lg', 'samsung'])
                    ->orderBy('ordinarily', 'asc')
                    ->orderBy('id', 'asc')
                    ->get()
                    ->filter(function ($b) {
                        return \App\Support\CategoryVisibility::hasProductsForUrl('/laptop-' . $b->slug);
                    })->values();
                $needs = $parameters->where('slug_name', 'nhu-cau')->first();
                $filterIcons = [
                    'muc-gia'            => 'fas fa-money-bill-wave',
                    'man-hinh'           => 'fas fa-desktop',
                    'cpu'                => 'fas fa-microchip',
                    'ram'                => 'fas fa-memory',
                    'card-do-hoa'        => 'fas fa-video',
                    'o-cung'             => 'fas fa-hdd',
                    'tinh-nang-dac-biet' => 'fas fa-bolt',
                    'dong-may'           => 'fas fa-layer-group',
                ];

                $lockedValues = [];
                if (isset($type_laptop)) $lockedValues[] = $type_laptop;
            @endphp

            @php
                // 1. Mảng Map Icon FontAwesome cho từng Nhu Cầu
                $needIcons = [
                    'sinh-vien' => 'fas fa-user-graduate',
                    'content-writer' => 'fas fa-pen-nib',
                    'lap-trinh-vien' => 'fas fa-code',
                    'ke-toan' => 'fas fa-calculator',
                    'may-ao' => 'fas fa-server',
                    'van-phong' => 'fas fa-briefcase',
                    'ban-hang' => 'fas fa-store',
                    'do-hoa-thiet-ke' => 'fas fa-palette',
                    'live-stream' => 'fas fa-video',
                    'hoc-sinh' => 'fas fa-shopping-bag',
                    'doanh-nhan' => 'fas fa-user-tie',
                    'doanh-nghiep' => 'fas fa-building',
                    'startup-business' => 'fas fa-rocket',
                    'bien-tap-video' => 'fas fa-film',
                    'nha-quan-tri-mang' => 'fas fa-network-wired',
                    'dien-dien-tu-dong' => 'fas fa-microchip',
                    'laptop-choi-game' => 'fas fa-gamepad',
                ];
            @endphp

            <form method="get" id="filter-form" style="display: contents;">
                <div class="tgdd-filter-container border-box-radius p-2">
                    
                    <div class="d-flex flex-wrap align-items-center gap-5px mb-2 tgdd-brands-row">
                        <button type="button" class="tgdd-chip btn-filter-modal" data-toggle="modal" data-target="#filterModal">
                            <i class="fas fa-filter mr-1"></i> {{ ui('common.filter', 'Lọc') }}
                        </button>

                        @if($brands && $brands->count())
                            @foreach($brands as $brand)
                                @php $isActive = request()->get('hang-san-xuat') == $brand->slug ? 'active' : ''; @endphp
                                @php $bLogoUrl = th_brand_chip_logo($brand, $brands); @endphp
                                <a href="{{ locale_url('/laptop-' . $brand->slug) }}" class="tgdd-chip filter-brand-chip {{ $isActive }} text-decoration-none" data-value="{{ $brand->slug }}">
                                    @if($bLogoUrl)
                                        <img src="{{ $bLogoUrl }}" alt="{{ $brand->tr('name') }}" decoding="async">
                                    @else
                                        {{ $brand->tr('name') }}
                                    @endif
                                </a>
                            @endforeach
                        @endif

                        <a href="{{ locale_url('/laptop-gaming') }}" class="tgdd-chip filter-brand-chip th-chip-gaming text-decoration-none" title="Laptop Gaming">
                            <img src="/templates/laptopre/assets/images/brand-logos/laptop-gaming.png" alt="Laptop Gaming" decoding="async">
                        </a>
                        
                        <!-- <a href="/laptop-ai" class="tgdd-chip text-decoration-none" style="color: #333; font-weight: 500;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" class="mr-1" style="margin-bottom: 2px;">
                                <path d="M12 0C11.8385 5.86903 7.39343 10.6382 1.5 11.5L1.5 12.5C7.39343 13.3618 11.8385 18.131 12 24C12.1615 18.131 16.6066 13.3618 22.5 12.5L22.5 11.5C16.6066 10.6382 12.1615 5.86903 12 0Z" fill="url(#gemini-gradient)"/>
                                <defs>
                                    <linearGradient id="gemini-gradient" x1="12" y1="0" x2="12" y2="24" gradientUnits="userSpaceOnUse">
                                        <stop stop-color="#4285F4"/>
                                        <stop offset="0.5" stop-color="#9B72CB"/>
                                        <stop offset="1" stop-color="#D96570"/>
                                    </linearGradient>
                                </defs>
                            </svg>
                            Laptop AI
                        </a> -->
                    </div>

                    @if($needs && $needs->child->count())
                    <div class="d-flex flex-wrap align-items-center gap-5px mb-2 tgdd-needs-row">
                        <span class="tgdd-sort-title d-none d-md-inline-block font-weight-bold mr-2 text-muted" style="font-size: 14px;">{{ ui('product.needs_label', 'Nhu cầu:') }}</span>
                        
                        @php $currentNeed = request()->get('nhu-cau'); @endphp
                        
                        @foreach($needs->child as $need)
                            @php 
                                $isActive = $currentNeed == $need->slug_value ? 'active' : ''; 
                                // Tìm icon tương ứng, nếu không có thì set icon mặc định (fa-laptop)
                                $iconClass = $needIcons[$need->slug_value] ?? 'fas fa-laptop';
                            @endphp
                            
                            @php $needLabel = th_param_label($need->tr('value'), $need->slug_value); @endphp
                            <label class="filter-need-chip {{ $isActive }}" style="cursor: pointer;">
                                <input type="radio" class="d-none" name="nhu-cau" value="{{ $need->slug_value }}" {{ $isActive ? 'checked' : '' }} 
                                    onclick="handleChipClick(this, 'nhu-cau', '{{ addslashes($needLabel) }}', 'filter-need-chip', null)"> 
                                <i class="{{ $iconClass }} mr-1"></i> {{ $needLabel }}
                            </label>
                        @endforeach
                    </div>
                    @endif

                    <div class="tgdd-sort-row">
                        <span class="tgdd-sort-title d-none d-md-inline-block">{{ ui('product.sort_by', 'Sắp xếp theo') }}:</span>
                        
                        @php $currentSort = request()->get('sap-xep-theo'); @endphp
                        
                        <label class="tgdd-sort-btn filter-sort-chip {{ $currentSort == 'noi-bat' ? 'active' : '' }}">
                            <input type="radio" class="d-none" name="sap-xep-theo" value="noi-bat" {{ $currentSort == 'noi-bat' ? 'checked' : '' }} 
                                onclick="handleChipClick(this, 'sap-xep-theo', 'noi-bat', 'filter-sort-chip', null)"> {{ ui('product.sort_featured', 'Nổi bật') }}
                        </label>
                        <i class="ellipse"></i>
                        <label class="tgdd-sort-btn filter-sort-chip {{ $currentSort == 'ban-chay' ? 'active' : '' }}">
                            <input type="radio" class="d-none" name="sap-xep-theo" value="ban-chay" {{ $currentSort == 'ban-chay' ? 'checked' : '' }} 
                                onclick="handleChipClick(this, 'sap-xep-theo', 'ban-chay', 'filter-sort-chip', null)"> {{ ui('product.sort_bestseller', 'Bán chạy') }}
                        </label>
                        <i class="ellipse"></i>
                        <label class="tgdd-sort-btn filter-sort-chip {{ $currentSort == 'giam-gia' ? 'active' : '' }}">
                            <input type="radio" class="d-none" name="sap-xep-theo" value="giam-gia" {{ $currentSort == 'giam-gia' ? 'checked' : '' }} 
                                onclick="handleChipClick(this, 'sap-xep-theo', 'flash_sale', 'filter-sort-chip', null)"> {{ ui('product.sort_discount', 'Giảm giá') }}
                        </label>
                        <i class="ellipse"></i>
                        <label class="tgdd-sort-btn filter-sort-chip {{ $currentSort == 'moi' ? 'active' : '' }}">
                            <input type="radio" class="d-none" name="sap-xep-theo" value="moi" {{ $currentSort == 'moi' ? 'checked' : '' }} 
                                onclick="handleChipClick(this, 'sap-xep-theo', 'moi', 'filter-sort-chip', null)"> {{ ui('product.sort_newest', 'Mới nhất') }}
                        </label>
                        <i class="ellipse"></i>
                        <div class="tgdd-dropdown-wrapper" onclick="togglePopup(event, 'popup-gia')">
                            @php 
                                $currentSortPrice = request()->get('sap-xep-gia'); 
                                $labelGiaText = ui('product.sort_price', 'Giá');
                                if ($currentSortPrice == 'gia-thap') $labelGiaText = ui('product.sort_price_asc', 'Giá thấp đến cao');
                                if ($currentSortPrice == 'gia-cao') $labelGiaText = ui('product.sort_price_desc', 'Giá cao đến thấp');
                            @endphp
                            
                            <span id="label-gia" class="tgdd-sort-text {{ in_array($currentSortPrice, ['gia-thap', 'gia-cao']) ? 'active' : '' }}">
                                {{ $labelGiaText }} <i class="fas fa-caret-down ml-1"></i>
                            </span>
                            
                            <div id="popup-gia" class="simple-popup">
                                <label class="filter-sort-popup-chip {{ $currentSortPrice == 'gia-thap' ? 'active' : '' }}">
                                    <input type="radio" class="d-none" name="sap-xep-gia" value="gia-thap" {{ $currentSortPrice == 'gia-thap' ? 'checked' : '' }} 
                                        onclick="handleChipClick(this, 'sap-xep-gia', 'Giá thấp đến cao', null, 'popup-gia'); closeAllPopups();"> {{ ui('product.sort_price_asc', 'Giá thấp đến cao') }}
                                </label>
                                
                                <label class="filter-sort-popup-chip {{ $currentSortPrice == 'gia-cao' ? 'active' : '' }}">
                                    <input type="radio" class="d-none" name="sap-xep-gia" value="gia-cao" {{ $currentSortPrice == 'gia-cao' ? 'checked' : '' }} 
                                        onclick="handleChipClick(this, 'sap-xep-gia', 'Giá cao xuống thấp', null, 'popup-gia'); closeAllPopups();"> {{ ui('product.sort_price_desc', 'Giá cao đến thấp') }}
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal fade" id="filterModal" tabindex="-1" role="dialog" aria-hidden="true">
                    <div class="modal-dialog custom-modal-wide modal-dialog-centered" role="document">
                        <div class="modal-content">
                            <div class="modal-header bg-light">
                                <h5 class="modal-title font-weight-bold text-primary">{{ ui('product.filter_modal_title', 'Tất cả bộ lọc') }}</h5>
                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                            
                            <div class="modal-body p-4 no-overflow">
                                
                                <div id="active-filters-area" class="active-filters mb-4 pb-3" style="display: none; border-bottom: 2px dashed #eee;">
                                    <span class="font-weight-bold mr-2 text-primary" style="font-size: 14px;">{{ ui('product.filtering_label', 'Đang lọc:') }}</span>
                                    <div id="filter-tags" class="filter-tags d-inline-flex flex-wrap" style="gap: 8px;"></div>
                                    <button type="button" class="btn btn-sm text-danger p-0 ml-2" onclick="clearAllFilters()" style="font-size: 13px;"><u>{{ ui('product.clear_all', 'Xóa tất cả') }}</u></button>
                                </div>

                                <div class="filter-list">
                                    @foreach ($parameters as $param)
                                        @if ($param->display && $param->child->count() && $param->slug_name != 'hang-san-xuat' && $param->slug_name != 'nhu-cau')
                                            @php
                                                $iconClass = $filterIcons[$param->slug_name] ?? 'fas fa-filter';

                                                // KIỂM TRA LOCK
                                                $matchedChild = null;
                                                foreach ($param->child as $c) {
                                                    if (in_array($c->slug_value, $lockedValues)) {
                                                        $matchedChild = $c;
                                                        break;
                                                    }
                                                }
                                                
                                                $isLocked = $matchedChild ? true : false;
                                                $isActiveOnUrl = request()->has($param->slug_name);
                                                $filterItemClass = ($isLocked || $isActiveOnUrl) ? 'filter-item has-value' : 'filter-item';
                                            @endphp
                                            
                                            <div class="{{ $filterItemClass }}" id="filter-{{ $param->slug_name }}">
                                                <button type="button" class="btn-filter" onclick="toggleFilter('filter-{{ $param->slug_name }}')">
                                                    <i class="{{ $iconClass }}"></i> 
                                                    @if($isLocked)
                                                        {{ th_param_label($param->tr('name'), $param->slug_name) }}: {{ th_param_label($matchedChild->tr('value'), $matchedChild->slug_value) }}
                                                    @else
                                                        {{ th_param_label($param->tr('name'), $param->slug_name) }}
                                                    @endif
                                                    <i class="fas fa-caret-down"></i>
                                                </button>
                                                
                                                <div class="filter-dropdown">
                                                    <div class="radio-group-grid">
                                                        @foreach ($param->child as $child)
                                                            @php
                                                                $isChecked = '';
                                                                $isDisabled = '';
                                                                if ($isLocked) {
                                                                    if (in_array($child->slug_value, $lockedValues)) $isChecked = 'checked';
                                                                    $isDisabled = 'disabled';
                                                                } else {
                                                                    if (request()->get($param->slug_name) == $child->slug_value) $isChecked = 'checked';
                                                                }
                                                            @endphp
                                                            
                                                            @php $childLabel = th_param_label($child->tr('value'), $child->slug_value); @endphp
                                                            <label class="radio-custom" {!! $isDisabled ? 'style="opacity: 0.6; cursor: not-allowed;"' : '' !!}>
                                                                <input type="radio" 
                                                                    name="{{ $param->slug_name }}" 
                                                                    value="{{ $child->slug_value }}"
                                                                    {{ $isChecked }}
                                                                    {{ $isDisabled }}
                                                                    onclick="handleModalFilterChange(this, '{{ $param->slug_name }}', '{{ addslashes($childLabel) }}', 'filter-{{ $param->slug_name }}');">
                                                                
                                                                @if($isLocked && $isChecked == 'checked')
                                                                    <input type="hidden" name="{{ $param->slug_name }}" value="{{ $child->slug_value }}">
                                                                @endif
                                                                
                                                                <span>{{ $childLabel }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </div>
                               
                                            </div>
                                        @endif
                                    @endforeach
                                    <div class="filter-action">
                                        <button type="button" class="btn-cancel" data-dismiss="modal">{{ ui('common.close', 'Đóng') }}</button>

                                        <button type="button" class="btn-apply" onclick="applyAndViewResults()">{{ ui('product.view_results', 'Xem kết quả') }}</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>



            <div class="category-products-wrapper bg-white border-box-radius mb-3 p-md-4 shadow-sm">
                <h1 class="th-cat-page-h1">{{ isset($category) && $category ? (method_exists($category, 'tr') ? $category->tr('name') : $category->name) : '' }}</h1>
                @php $arr = "["; @endphp

                @if ($all_products->count() > 0)
                    <div class="product-grid" id="related-products">
                        @foreach ($all_products as $key => $product)
                            @if($key <= 9)
                                @php $arr .= "'$product->id',"; @endphp
                            @endif
                            @php
                                $firstColor = $product->color ? ($product->color->where('active', 1)->first() ?? $product->color->first()) : null;
                                $activeConfig = ($firstColor && $firstColor->config) ? $firstColor->config->where('active', 1)->first() : null;
                            @endphp
                            @if ($activeConfig)
                                @include('layout.product-card', [
                                    'product' => $product,
                                    'cardColor' => $firstColor,
                                    'activeConfig' => $activeConfig,
                                    'cardImage' => $product->picture,
                                    'showInStock' => true,
                                ])
                            @endif
                        @endforeach
                    </div>

                    <div class="view-more-container mt-4 pt-3 justify-content-center" id="pagination-container">
                        @php 
                            $pageSize = isset($limit) && (int) $limit > 0 ? (int) $limit : 20;
                            $loadedNow = isset($all_products) ? $all_products->count() : $pageSize;
                            $remaining = max(0, (int) ($count_products ?? 0) - max($pageSize, $loadedNow)); 
                        @endphp
                        
                        @if($remaining > 0)
                            <button type="button" class="btn-load-more" id="btn-load-more" onclick="fetchProducts(2, true)">
                                {{ ui('common.view_more', 'Xem thêm') }} <span id="remaining-count">{{ $remaining }}</span> {{ ui('common.products', 'sản phẩm') }} <i class="fas fa-caret-down ml-2"></i>
                            </button>
                        @endif
                    </div>

                @else
                    <div class="empty-state-container text-center py-5">
                        <img loading="lazy" src="{{ asset('templates/laptopre/assets/images/noti-search.png') }}" alt="Không tìm thấy sản phẩm" class="mb-4 mx-auto d-block" style="max-width: 130px; opacity: 0.85;">
                        <h3 class="empty-title mb-2" style="font-size: 20px; font-weight: 700; color: #1b7ad8;">{{ ui('product.no_matching_title', 'Rất tiếc, không tìm thấy sản phẩm phù hợp!') }}</h3>
                        <p class="empty-desc text-muted mb-4" style="font-size: 15px;">Chúng tôi không tìm thấy thiết bị nào khớp với các tiêu chí lọc của bạn. Vui lòng thử lại.</p>
                        
                        <button type="button" class="btn btn-outline-primary px-4 py-2 font-weight-bold" style="border-radius: 8px;" onclick="clearAllFilters()">
                            <i class="fas fa-undo-alt mr-2"></i> {{ ui('product.clear_all_filters', 'Xóa tất cả bộ lọc') }}
                        </button>
                    </div>
                @endif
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
                                <i class="fas fa-book-open mr-2"></i> {{ ui('product.detailed_intro', 'Giới thiệu chi tiết:') }} {{ $catTitle }}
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
            @php
                $indexBottomBanner = \App\Support\ResponsiveImageHelper::resolveLocaleAsset('/templates/laptopre/assets/images/dell-banner.png', current_locale() === 'en');
            @endphp
            <div class="border-box-radius mb-3">
                <img loading="lazy" src="{{ $indexBottomBanner }}" alt="Banner Laptop {{ $catTitle }}" style="width: 100%; border-radius: 10px; display: block;">
            </div>

            <div class="category-navigation-wrapper bg-white border-box-radius mb-3 p-3 p-md-4 shadow-sm">
    
                <div class="quick-nav-block mb-4 pb-3" style="border-bottom: 1px dashed #eaecf0;">
                    <h2 class="category-heading-new mb-3">{{ ui('product.laptop_by_brand', 'Laptop theo thương hiệu') }}</h2>
                    <div class="quick-category-container p-0">
                        <div class="quick-category-list">
                            @php
                                $visibleLapBrands = App\Model\Category::where('parent_id', 7)
                                    ->whereNotIn('slug', ['lg', 'samsung'])
                                    ->orderBy('ordinarily', 'asc')
                                    ->orderBy('id', 'asc')
                                    ->get()
                                    ->filter(function ($b) {
                                        return \App\Support\CategoryVisibility::hasProductsForUrl('/laptop-' . $b->slug);
                                    });
                            @endphp
                            @foreach ($visibleLapBrands as $brand)
                                @php $bCardLogo = th_brand_chip_logo($brand, $brands); @endphp
                                <a href="{{ locale_url('/laptop-' . ltrim($brand->slug, '/')) }}" class="quick-category-item">
                                    <div class="quick-category-img">
                                        <img loading="lazy" src="{{ $bCardLogo ?: '/upload/' . $brand->image_logo }}" alt="{{ $brand->tr('name') }}">
                                    </div>
                                    <span class="quick-category-text">{{ $brand->tr('name') }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="quick-nav-block mb-4 pb-3" style="border-bottom: 1px dashed #eaecf0;">
                    <h2 class="category-heading-new mb-3">{{ ui('product.laptop_by_need', 'Laptop theo nhu cầu') }}</h2>
                    <div class="quick-category-container p-0">
                        <div class="quick-category-list">
                            @php
                                $visibleNhuCau = App\Model\Category::where('parent_id', 92)->get()->filter(function ($n) {
                                    return \App\Support\CategoryVisibility::hasProductsForUrl('/' . ltrim((string) $n->slug, '/'));
                                })->take(8);
                            @endphp
                            @foreach ($visibleNhuCau as $nhucau)
                                <a href="/{{ $nhucau->slug }}" class="quick-category-item">
                                    <div class="quick-category-img">
                                        <img loading="lazy" src="/upload/{{ $nhucau->image }}" alt="{{ $nhucau->name }}">
                                    </div>
                                    <span class="quick-category-text">{{ $nhucau->name }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="quick-nav-block">
                    <h2 class="category-heading-new mb-3">{{ ui('product.featured_series', 'Các dòng máy nổi bật') }}</h2>
                    <div class="quick-category-container p-0">
                        <div class="quick-category-list">
                            @php
                                $visibleNewLap = App\Model\Category::where('parent_id', 84)->get()->filter(function ($nl) {
                                    return \App\Support\CategoryVisibility::hasProductsForUrl('/' . ltrim((string) $nl->slug, '/'));
                                });
                            @endphp
                            @foreach ($visibleNewLap as $newlap)
                            <a href="/{{ $newlap->slug }}" class="quick-category-item">
                                <div class="quick-category-img">
                                    <img loading="lazy" src="/upload/{{ $newlap->image }}" alt="{{ $newlap->name }}">
                                </div>
                                <span class="quick-category-text">{{ $newlap->name }}</span>
                            </a>
                            @endforeach
                        </div>
                    </div>
                </div>

            </div>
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
    
    <script type="text/javascript">
        let selectedFilters = {};

        document.addEventListener('DOMContentLoaded', function() {
            
            // --- A. Xử lý Sticky Header ---
            const stickyFilter = document.querySelector('.tgdd-filter-container');
            const mobileHeader = document.querySelector('.nav-menumobiletablet') || document.querySelector('.nav-top') || document.querySelector('header');

            function initStickyFilter() {
                if (stickyFilter) {
                    let parent = stickyFilter.parentElement;
                    while (parent && parent !== document.body && parent !== document.documentElement) {
                        const style = window.getComputedStyle(parent);
                        if (style.overflow === 'hidden' || style.overflowX === 'hidden' || style.overflowY === 'hidden') {
                            parent.style.setProperty('overflow', 'visible', 'important');
                            parent.style.setProperty('overflow-x', 'visible', 'important');
                            parent.style.setProperty('overflow-y', 'visible', 'important');
                        }
                        parent = parent.parentElement;
                    }

                    if (mobileHeader) {
                        const headerHeight = mobileHeader.getBoundingClientRect().height;
                        stickyFilter.style.setProperty('top', headerHeight + 'px', 'important');
                    } else {
                        stickyFilter.style.setProperty('top', '60px', 'important');
                    }
                }
            }
            
            initStickyFilter();
            window.addEventListener('resize', initStickyFilter);
            setTimeout(initStickyFilter, 500); 

            // --- B. Đóng Dropdown / Popup khi click ra ngoài ---
            document.addEventListener('click', function(event) {
                if (!event.target.closest('.tgdd-dropdown-wrapper')) {
                    closeAllPopups();
                }
                if (!event.target.closest('.filter-item')) {
                    document.querySelectorAll('.filter-item').forEach(item => item.classList.remove('active'));
                }
            });

            // --- C. Khởi tạo dữ liệu từ Form ---
            document.querySelectorAll('#filter-form input[type="radio"]').forEach(function(radio) {
                if (radio.checked && radio.value !== '' && radio.value !== 'tat-ca') {
                    const groupName = radio.getAttribute('name');
                    const parentLabel = radio.closest('label');
                    const textValue = parentLabel ? parentLabel.textContent.trim() : radio.value;
                    
                    selectedFilters[groupName] = textValue;
                    
                    const popup = radio.closest('.simple-popup');
                    if (popup && popup.id === 'popup-gia') {
                        document.getElementById('label-gia').innerHTML = textValue + ' <i class="fas fa-caret-down ml-1"></i>';
                        document.getElementById('label-gia').classList.add('active');
                    }
                }
            });

            renderActiveFilters();
        });


        // =====================================================================
        // XỬ LÝ GIAO DIỆN (UI) POPUP & CHIP
        // =====================================================================
        function togglePopup(event, popupId) {
            event.stopPropagation();
            const popup = document.getElementById(popupId);
            const isShowing = popup.classList.contains('show');
            closeAllPopups(); 
            if (!isShowing) popup.classList.add('show');
        }

        function closeAllPopups() {
            document.querySelectorAll('.simple-popup').forEach(p => p.classList.remove('show'));
        }

        function resetPopupLabel(popupId) {
            if (popupId === 'popup-gia') {
                const labelGia = document.getElementById('label-gia');
                if (labelGia) {
                    labelGia.innerHTML = @json(ui('product.price_label', 'Giá')) + ' <i class="fas fa-caret-down ml-1"></i>';
                    labelGia.classList.remove('active');
                }
            } 
        }

        // TỔNG TRẠM: Xử lý click chọn/hủy chọn vào các Chip
        function handleChipClick(input, groupName, textValue, groupClass, popupId) {
            const label = input.closest('label');
            const isAlreadyActive = label.classList.contains('active');

            if (isAlreadyActive) {
                // Lần 2: Hủy chọn
                setTimeout(() => {
                    input.checked = false; 
                    label.classList.remove('active');
                    removeFilter(groupName); 
                    if (popupId) resetPopupLabel(popupId);
                }, 10); 
                
            } else {
                // Lần 1: Chọn mới
                if (groupClass) {
                    document.querySelectorAll('.' + groupClass).forEach(el => el.classList.remove('active'));
                }
                if (popupId) {
                    document.getElementById(popupId).querySelectorAll('label').forEach(el => el.classList.remove('active'));
                }

                label.classList.add('active');
                applyFilter(groupName, textValue); 

                // Cập nhật lại UI nếu là Giá, nhưng KHÔNG đá thằng Sắp Xếp ra nữa
                if (popupId === 'popup-gia') {
                    document.getElementById('label-gia').innerHTML = textValue + ' <i class="fas fa-caret-down ml-1"></i>';
                    document.getElementById('label-gia').classList.add('active');
                }
            }
            fetchProducts(1, false);
        }

        function updateActiveFilterTags() {
            let html = '';
            let hasFilter = false;

            // Quét tất cả các radio đang được check trong modal (bỏ qua mấy thằng bị khóa - disabled)
            $('#filterModal input[type="radio"]:checked:not(:disabled)').each(function() {
                let name = $(this).attr('name');
                let val = $(this).val();
                let text = $(this).siblings('span').text(); // Lấy cái tên hiển thị
                
                hasFilter = true;
                // Tạo cục Tag màu xanh có nút X
                html += `<span class="badge badge-primary p-2 d-inline-flex align-items-center" style="font-size: 13px; font-weight: normal;">
                            ${text} 
                            <i class="fas fa-times ml-2" style="cursor:pointer;" onclick="clearFilter('${name}', 'filter-${name}')"></i>
                        </span>`;
            });

            // Ẩn/Hiện cái khu vực Đang lọc
            if(hasFilter) {
                $('#filter-tags').html(html);
                $('#active-filters-area').show();
            } else {
                $('#filter-tags').html('');
                $('#active-filters-area').hide();
            }
        }

        function applyFilter(groupName, value) {
            selectedFilters[groupName] = value;
            renderActiveFilters(); 
        }

        function toggleFilter(filterId) {
            const currentItem = document.getElementById(filterId);
            if(!currentItem) return;
            const isActive = currentItem.classList.contains('active');
            document.querySelectorAll('.filter-item').forEach(item => item.classList.remove('active'));
            if (!isActive) currentItem.classList.add('active');
        }

        function removeFilter(groupName) {
            const radioInputs = document.querySelectorAll(`input[name="${groupName}"]`);
            
            let isLocked = false;
            radioInputs.forEach(r => { if(r.checked && r.disabled) isLocked = true; });
            if (isLocked) return;

            delete selectedFilters[groupName];
            
            radioInputs.forEach(radio => {
                if(!radio.disabled) {
                    radio.checked = false;
                    const label = radio.closest('label');
                    if(label) label.classList.remove('active');
                }
            });
            
            // Nếu xóa lọc Giá thì trả UI Giá về mặc định
            if (groupName === 'sap-xep-gia') resetPopupLabel('popup-gia');

            renderActiveFilters(); 
        }

        // Hàm đóng 1 cái dropdown cụ thể khi bấm "Bỏ chọn"
        function closeDropdown(elementId) {
            // Tùy vào css của ní, thường là bỏ class active hoặc hide nó đi
            $(`#${elementId} .filter-dropdown`).hide(); 
            $(`#${elementId}`).removeClass('is-open'); 
        }
        // =========================================================
        // 1. Hàm xử lý khi bấm nút "Xem kết quả"
        // =========================================================
        function applyAndViewResults() {
            // Tắt modal to
            $('#filterModal').modal('hide');
            
            // Đảm bảo UI tag hiển thị đúng dữ liệu đã chọn
            updateActiveFilterTags();
            renderActiveFilters();

            // Gọi API render list sản phẩm (Giả định fetchProducts tự đọc object selectedFilters ở global)
            if (typeof fetchProducts === 'function') {
                fetchProducts(1, false);
            } else {
                console.error('Hàm fetchProducts chưa được định nghĩa!');
            }
        }

        // =========================================================
        // 2. Hàm xử lý nút "Đóng" (Chỉ đóng dropdown con)
        // =========================================================
        function closeDropdown(elementId) {
            const filterBox = document.getElementById(elementId);
            if (filterBox) {
                filterBox.classList.remove('active'); // Gỡ class active để ẩn dropdown
            }
        }
        function handleModalFilterChange(inputElement, groupName, textValue, elementId) {
            
            // KIỂM TRA: Xem người dùng đang bấm chọn mới hay bấm hủy cái đang chọn?
            if (selectedFilters[groupName] === textValue) {
                
                // --- TRƯỜNG HỢP 1: BẤM LẦN 2 -> HỦY CHỌN (DEACTIVATE) ---
                
                // 1. Ép thẻ radio bỏ dấu tick
                inputElement.checked = false; 
                
                // 2. Xóa khỏi mảng dữ liệu lọc
                delete selectedFilters[groupName]; 
                
                // 3. Tắt viền xanh của nút Filter (gỡ class has-value)
                const filterItem = document.getElementById(elementId);
                if (filterItem) {
                    filterItem.classList.remove('has-value');
                }

            } else {
                
                // --- TRƯỜNG HỢP 2: BẤM LẦN 1 -> CHỌN MỚI (ACTIVATE) ---
                
                // 1. (Radio mặc định tự tick, nhưng gán luôn cho chắc ăn)
                inputElement.checked = true;
                
                // 2. Lưu vào mảng dữ liệu lọc
                selectedFilters[groupName] = textValue; 
                
                // 3. Bật viền xanh và KHÉP Dropdown lại cho gọn
                const filterItem = document.getElementById(elementId);
                if (filterItem) {
                    filterItem.classList.add('has-value');
                    filterItem.classList.remove('active'); 
                }
            }

            // CUỐI CÙNG: Đồng bộ lại thẻ Tag màu xanh bên ngoài UI (Cả lúc thêm và lúc hủy)
            updateActiveFilterTags();
            renderActiveFilters();
        }

        // =====================================================================
        // CẬP NHẬT LẠI HÀM CLEAR FILTER ĐỂ ĐỒNG BỘ 100%
        // =====================================================================
        function clearFilter(paramName, elementId) {
            // 1. Bỏ check cái radio
            $(`input[name="${paramName}"]`).prop('checked', false);
            
            // 2. Xóa data khỏi mảng (BẢN CŨ CỦA BẠN ĐANG THIẾU DÒNG NÀY)
            delete selectedFilters[paramName]; 
            
            // 3. Gỡ CSS viền xanh và đóng dropdown luôn
            if (elementId) {
                $(`#${elementId}`).removeClass('has-value active');
            } else {
                $(`#filter-${paramName}`).removeClass('has-value active');
            }

            // 4. Cập nhật lại HTML và bắn AJAX
            updateActiveFilterTags();
            renderActiveFilters();
            if (typeof fetchProducts === 'function') {
                fetchProducts(1, false);
            }
        }

        function clearAllFilters() {
            // 1. Quét bỏ check và xóa toàn bộ data đang lưu
            $('#filterModal input[type="radio"]:not(:disabled)').each(function() {
                $(this).prop('checked', false);
                delete selectedFilters[$(this).attr('name')];
            });
            
            // 2. Reset toàn bộ thẻ về trạng thái gốc
            $('#filterModal .filter-item').removeClass('has-value active');

            // 3. Giao diện & Load lại data gốc
            updateActiveFilterTags();
            renderActiveFilters();
            if (typeof fetchProducts === 'function') {
                fetchProducts(1, false);
            }
        }

        function closeAllFilters() {
            $('#filterModal').modal('hide');
        }

        $(document).ready(function() {
            updateActiveFilterTags();
        });

        // Hàm xuất thẻ Tags (Khu vực Đang Lọc)
        function renderActiveFilters() {
            const area = document.getElementById('active-filters-area');
            const tagsContainer = document.getElementById('filter-tags');
            
            if (!area || !tagsContainer) return;
            tagsContainer.innerHTML = ''; 
            
            const keys = Object.keys(selectedFilters);
            
            if (keys.length === 0) {
                area.style.display = 'none';
            } else {
                area.style.display = 'flex';
                
                keys.forEach(key => {
                    const radioInput = document.querySelector(`input[name="${key}"]:checked`);
                    let isLocked = (radioInput && radioInput.disabled);

                    let tagHTML = '';
                    if (isLocked) {
                        tagHTML = `<span class="tag" style="background:#f8f9fa; color:#6c757d; border-color:#dee2e6; cursor:default; padding:4px 10px; border-radius:4px; font-size:12px; border:1px solid #ddd; margin-right:5px; white-space: nowrap;">
                                    ${selectedFilters[key]} <i class="fas fa-lock ml-2" style="font-size:11px;"></i>
                                </span>`;
                    } else {
                        let tagStyle = (key === 'sap-xep-theo' || key === 'sap-xep-gia') ? 'background:#e3f2fd; color:#1b7ad8; border-color:#90caf9;' : 'background:#fff; color:#333; padding:4px 10px; border-radius:4px; font-size:12px; border:1px solid #ddd; margin-right:5px; white-space: nowrap;';
                        let labelText = '';
                        if(key === 'sap-xep-theo') labelText = `<i class="fas fa-sort-amount-down mr-1"></i> ` + @json(ui('product.sort_label', 'Sắp xếp:')) + ` `;
                        if(key === 'sap-xep-gia') labelText = `<i class="fas fa-dollar-sign mr-1"></i> ` + @json(ui('product.price_colon', 'Giá:')) + ` `;
                        
                        let closeIconStyle = (key === 'sap-xep-theo' || key === 'sap-xep-gia') ? 'color:#1b7ad8;' : 'color:#dc3545;';
                        
                        tagHTML = `<span class="tag" style="${tagStyle}">
                                    ${labelText}${selectedFilters[key]} <i class="fas fa-times ml-2" onclick="removeFilter('${key}'); event.stopPropagation();" style="cursor:pointer; ${closeIconStyle}"></i>
                                </span>`;
                    }
                    tagsContainer.insertAdjacentHTML('beforeend', tagHTML);
                });
            }
        }

        // KHỞI TẠO SLIDER & BANNER
        $(document).ready(function() {
            const $bannerContainer =$('.category-banner');
            if ($bannerContainer.length && $bannerContainer.children().length > 1) {$bannerContainer.slick({
                    slidesToShow: 1, slidesToScroll: 1, autoplay: true,
                    autoplaySpeed: 4000, arrows: false, dots: true, adaptiveHeight: true
                });
            }

            const $slider =$('#bestseller-slider');
            if ($slider.length > 0) {
                const itemCount = $slider.children('.slide-wrapper').length;

                function initSmartSlider() {
                    const isMobileOrIpad = window.innerWidth <= 1024;
                    const limit = isMobileOrIpad ? 2 : 4;

                    if (itemCount > limit) {
                        if (!$slider.hasClass('slick-initialized')) {$slider.slick({
                                slidesToShow: 4, slidesToScroll: 1, infinite: false,
                                prevArrow: '<button type="button" class="slick-prev"><i class="fas fa-chevron-left"></i></button>',
                                nextArrow: '<button type="button" class="slick-next"><i class="fas fa-chevron-right"></i></button>',
                                responsive: [
                                    { breakpoint: 1025, settings: { slidesToShow: 2, slidesToScroll: 1, arrows: false, swipeToSlide: true } }
                                ]
                            });
                        }
                    } else {
                        if ($slider.hasClass('slick-initialized'))$slider.slick('unslick');
                    }
                }

                initSmartSlider();
                $(window).on('resize', initSmartSlider);
            }
        });
    </script>
    <script type="text/javascript">
        function checkedRadio(id) {
            var cb = document.getElementById(id);
            cb.checked = true;

        }
        let currentPaginateAjax = null;
        function fetchProducts(page = 1, append = false) {
            if (currentPaginateAjax !== null) {
                currentPaginateAjax.abort();
            }
            let formData = $('#filter-form').serializeArray();
            formData.push({name: 'page', value: page});

            const $grid =$('#related-products');
            const $paginateContainer =$('#pagination-container');
            const $btnLoadMore =$('#btn-load-more');

            if (!append) {
                // TRƯỜNG HỢP 1: LỌC/SẮP XẾP MỚI
                $paginateContainer.hide();$grid.html('<div class="col-12 text-center py-5" style="grid-column: 1/-1;"><i class="fas fa-spinner fa-spin fa-2x" style="color: #1b7ad8;"></i><div class="mt-2 text-muted">{{ ui('common.loading', 'Đang tải...') }}</div></div>');
            } else {
                // TRƯỜNG HỢP 2: BẤM XEM THÊM
                $btnLoadMore.html('<i class="fas fa-spinner fa-spin"></i> {{ ui('common.loading', 'Đang tải...') }}').prop('disabled', true);
            }

            currentPaginateAjax = $.ajax({
                url: "{{ locale_url(route('laptop.ajax.new_laptop_paginate', [], false)) }}",
                type: 'GET',
                data: $.param(formData),
                dataType: 'json', // QUAN TRỌNG: Ép jQuery phải đọc kết quả dưới dạng JSON
                success: function(res) {
                    currentPaginateAjax = null;
                    // Đảm bảo class grid
                    if (!$grid.hasClass('product-grid')) {$grid.addClass('product-grid');
                    }

                    // 1. KIỂM TRA TRƯỜNG HỢP KHÔNG CÓ SẢN PHẨM NÀO
                    if (!res.html || res.html.trim() === '') {
                        if (!append) {
                            $grid.html(`
                                <div class="col-12 text-center py-5" style="grid-column: 1/-1;">
                                    <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">{{ ui('product.no_matching_short', 'Không tìm thấy sản phẩm nào phù hợp với tiêu chí lọc.') }}</p>
                                </div>
                            `);
                        }
                        $paginateContainer.hide();$btnLoadMore.html(@json(ui('common.view_more', 'Xem thêm'))).prop('disabled', false); // Reset ẩn
                        return; // Dừng hàm tại đây
                    }

                    // 2. ĐỔ DỮ LIỆU HTML
                    if (!append) {
                        $grid.html(res.html); 
                    } else {
                        $grid.append(res.html); 
                    }

                    // 3. XỬ LÝ NÚT XEM THÊM (An toàn với parseInt)
                    let remaining = parseInt(res.remaining) || 0; 
                    
                    if (remaining > 0) {
                        // Vẫn còn hàng -> Hiện và cập nhật nút
                        $paginateContainer.show();$btnLoadMore
                            .html(`{{ ui('common.view_more', 'Xem thêm') }} <span id="remaining-count">${remaining}</span> {{ ui('product.products_unit', 'sản phẩm') }} <i class="fas fa-caret-down ml-2"></i>`)
                            .prop('disabled', false)
                            .attr('onclick', `fetchProducts(${res.next_page}, true)`); 
                    } else {
                        // Hết hàng -> Ẩn khung và Reset lại nút đề phòng bị show lại
                        $paginateContainer.hide();$btnLoadMore.html(@json(ui('common.view_more', 'Xem thêm'))).prop('disabled', false).removeAttr('onclick'); 
                    }
                },
                error: function(xhr, status, error) {
                    if (status === 'abort') return;
                    currentPaginateAjax = null;
                    console.error("Lỗi AJAX fetchProducts:", error);
                    
                    if (append) {
                        $btnLoadMore.html(@json(ui('common.error_retry', 'Lỗi! Thử lại'))).prop('disabled', false);
                    } else {
                        $grid.html('<div class="col-12 text-center text-danger py-5" style="grid-column: 1/-1;">{{ ui('common.server_error', 'Lỗi kết nối máy chủ. Vui lòng thử lại sau.') }}</div>');
                        $paginateContainer.hide();
                    }
                }
            });
        }
        

        $(document).ready(function () {
            $('#seoContentModal').on('show.bs.modal', function () {
                var $modalBody = $('#seo-modal-body-content');
                if ($modalBody.length && $modalBody.is(':empty')) {
                    var $src = $('#seo-source-content');
                    if ($src.length) {
                        var $clone = $src.clone();
                        $clone.find('h1, .seo-fade-overlay').remove();
                        $modalBody.html($clone.html());
                    }
                }
            });
        });
    </script>
@stop
@section('header')
    @php
        $isEnLoc = function_exists('current_locale') && current_locale() === 'en';
        $normMeta = function ($html) {
            if (!is_string($html) || $html === '') return '';
            return preg_replace(
                '/(<meta[^>]+(?:property|itemprop)\s*=\s*["\'](?:og:image(?::secure_url)?|image)["\'][^>]+content\s*=\s*["\'])\/([^"\']+["\'])/i',
                '$1' . url('/') . '/$2',
                $html
            );
        };
        $rawSeoTitle = method_exists($category, 'tr') ? ($category->tr('title_seo') ?: ($category->title_seo ?? '')) : ($category->title_seo ?? '');
        $rawSeoDesc  = method_exists($category, 'tr') ? ($category->tr('description_seo') ?: ($category->description_seo ?? '')) : ($category->description_seo ?? '');
        $seoLooksVi  = (bool) preg_match('/[àáạảãâầấậẩẫăằắặẳẵèéẹẻẽêềếệểễìíịỉĩòóọỏõôồốộổỗơờớợởỡùúụủũưừứựửữỳýỵỷỹđ]/iu', strip_tags($rawSeoTitle));
    @endphp
    @if($isEnLoc && ($seoLooksVi || trim($rawSeoTitle) === ''))
        @php
            $enTitleTxt = 'Brand-New Laptops — Sealed Official & US/JP Imports | Thanh Huong Technology';
            $enDescTxt  = 'Shop brand-new genuine & imported laptops at Thanh Huong Technology (LaptopRe.Vn). 12-24 month warranty, 0% installment, and nationwide 4-branch support.';
        @endphp
        <title>{{ $enTitleTxt }}</title>
        <meta name="description" content="{{ $enDescTxt }}" />
        <meta property="og:title" content="{{ $enTitleTxt }}" />
        <meta property="og:description" content="{{ $enDescTxt }}" />
        <meta property="og:url" itemprop="url" content="{{ url()->current() }}" />
        <meta property="og:type" content="website" />
    @elseif(strpos($rawSeoTitle, '<') !== false)
        {!! $normMeta($rawSeoTitle) !!}
        {!! $normMeta($rawSeoDesc) !!}
    @else
        <title>{{ $rawSeoTitle ?: ui('product.new_laptops', 'Laptop mới') }}</title>
        @if($rawSeoDesc !== '')
            <meta name="description" content="{{ $rawSeoDesc }}" />
        @endif
    @endif
    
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
            "name": @json(ui('common.home', 'Trang chủ')),
            "item": "{{ locale_url('/') }}"
            }
            ,{
            "@type": "ListItem",
            "position": 2,
            "name": @json(ui('product.new_laptops', 'Laptop mới')),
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