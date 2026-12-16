@extends('templates.laptop.master')
@section('content')
    @php
        $parent = $category->parent_id ? \Illuminate\Support\Facades\Cache::remember('cat_parent_' . $category->parent_id . '_' . current_locale(), 3600, function () use ($category) {
            return App\Model\Category::withTranslation()->find($category->parent_id);
        }) : null;
        $bts = \Illuminate\Support\Facades\Cache::remember('campaign_bts', 300, function () {
            return App\Model\Campaign::where('slug', 'back-to-school')->first();
        });
        $brandParamIdsByValue = \Illuminate\Support\Facades\Cache::remember('param_ids_by_value_v1', 3600, function () {
            return App\Model\Parameter::whereNotNull('value')->pluck('id', 'value')->all();
        });
        $ecommProdIds = [];
        $seoItemList = [];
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
                <a class="unactive">{{ $category->tr('name') }}</a>
            </nav>

            <div class="top-dashboard-section mb-2">
                <div class="col-12 mb-3 p-0">
                    @include('laptop.layout.quick-category-nav')
                </div>

                @php
                    $catExtraSlides = [];
                    $hb2Row = \App\Model\Setting::where('key', 'header_banner_2')->orderBy('id', 'desc')->first();
                    $hb2Src = '';
                    $hb2Mobile = '';
                    if ($hb2Row) {
                        $cleanDesk = ltrim(str_replace('\\', '/', trim((string) $hb2Row->value)), '/');
                        if ($cleanDesk !== '' && is_file(public_path($cleanDesk))) {
                            $hb2Src = '/' . $cleanDesk;
                        }
                        $cleanMob = ltrim(str_replace('\\', '/', trim((string) $hb2Row->rawMobileValue())), '/');
                        if ($cleanMob !== '' && is_file(public_path($cleanMob))) {
                            $hb2Mobile = '/' . $cleanMob;
                        }
                    }
                    if ($hb2Src === '' && is_file(public_path('upload/setting/setting-1786345305.png'))) {
                        $hb2Src = '/upload/setting/setting-1786345305.png';
                    }
                    if ($hb2Src !== '') {
                        $catExtraSlides[] = ['desktop' => $hb2Src, 'mobile' => $hb2Mobile ?: null, 'link' => '/cau-hoi-thuong-gap/dac-quyen-chia-se-rui-ro-bao-ve-thiet-bi-khoi-su-co-roi-vo-vao-nuoc-chay-no', 'alt' => 'Banner đặc quyền Thanh Hương'];
                    }
                    $catExtraSlides[] = ['desktop' => '/templates/laptopre/assets/images/trang-chu/meo-nhan-may-khong-cho.jpg', 'link' => '/cau-hoi-thuong-gap/bi-quyet-toi-uu-thoi-gian-trai-nghiem-mua-sam-0-phut-cho-doi', 'alt' => 'Mẹo nhận máy không chờ'];
                    $catExtraSlides[] = ['desktop' => '/templates/laptopre/assets/images/trang-chu/doi-cu-lay-moi.jpg', 'link' => '/cau-hoi-thuong-gap/doi-cu-lay-moi', 'alt' => 'Đổi cũ lấy mới'];
                    $catExtraSlides[] = ['desktop' => '/templates/laptopre/assets/images/trang-chu/tra-gop.jpg', 'link' => '/cau-hoi-thuong-gap/tra-gop-100-gia-tri-san-pham-qua-to-chuc-tin-dung-hd-saison-fe-mcredit', 'alt' => 'Trả góp'];
                    $catExtraSlides[] = ['desktop' => '/templates/laptopre/assets/images/trang-chu/huong-dan-mua-hang.jpg', 'link' => '/cau-hoi-thuong-gap/huong-dan-mua-hang', 'alt' => 'Hướng dẫn mua hàng'];
                @endphp
                @include('laptop.partials._category_banner_slot', [
                    'bannerPage'        => 'laptop_category',
                    'scopes'            => ['laptop_category'],
                    'categorySlug'      => $category->slug ?? '',
                    'legacyExtraSlides' => $catExtraSlides,
                ])
            </div>

            <script>
                $(document).ready(function(){
                    if ($('.th-banner-slider').length > 0) {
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
                    let $section = $('#' + sectionId);
                    $section.slideUp(300, function() {
                        console.log('Đã ẩn khối: ' + sectionId);
                    });
                }
            </script>

            @php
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
                
            <form method="get" id="filter-form" style="display: contents;">
                <div class="tgdd-filter-container border-box-radius p-2">
                    <div class="d-flex flex-wrap align-items-center gap-5px mb-md-2 tgdd-brands-row">
        
                        <button type="button" class="tgdd-chip btn-filter-modal" data-toggle="modal" data-target="#filterModal">
                            <i class="fas fa-filter mr-1"></i> {{ ui('common.filter', 'Lọc') }}
                        </button>
                        @php
                            $categoryParamSlugs = isset($category) ? $category->parameter->pluck('slug_value')->toArray() : [];
                            $isLaptopCu = isset($category) && $category->parameter->where('slug_name', 'laptop')->where('slug_value', 'laptop-cu-re-hon-toi-70')->count() > 0;
                            $urlSuffix = $isLaptopCu ? '-cu' : '';
                            $currentPath = request()->path(); 
                            $visibleBrands = ($brands && $brands->count()) ? $brands->filter(function ($b) use ($urlSuffix, $currentPath) {
                                $target = str_contains($currentPath, 'laptop') ? '/laptop-' . $b->slug . $urlSuffix : '/' . $b->slug;
                                return \App\Support\CategoryVisibility::hasProductsForUrl($target);
                            }) : collect();
                        @endphp

                        @if($visibleBrands->count())
                            @foreach($visibleBrands as $brand)
                                @php
                                    $isActive = '';
                                    if (in_array($brand->slug, $categoryParamSlugs)) {
                                        $isActive = 'active';
                                    }
                                    if (isset($category) && isset($category->type)) {
                                        $cleanBrandSlug = str_replace($category->type . '-', '', $brand->slug);
                                        if ($cleanBrandSlug == $category->slug || $category->slug == $brand->slug || str_contains($category->slug, $brand->slug)) {
                                            $isActive = 'active';
                                        }
                                    }
                                    if (str_contains(request()->path(), $brand->slug)) {
                                        $isActive = 'active';
                                    }

                                    $paraBrandId = $brandParamIdsByValue[$brand->name] ?? null;
                                    $dongMayParams = ($paraBrandId && isset($category)) ? $category->parameter->where('slug_name', 'dong-may')->where('parent_id', $paraBrandId) : collect();
                                @endphp
                                
                                @if($isActive == 'active')
                                    <input type="hidden" name="hang-san-xuat" value="{{ $brand->slug }}">
                                    @if($dongMayParams->count() > 0)
                                        @foreach($dongMayParams as $dm)
                                            <input type="hidden" name="dong-may" value="{{ $dm->slug_value }}">
                                        @endforeach
                                    @endif
                                @endif
                                
                                @php $bLogoUrl = th_brand_chip_logo($brand, $brands); @endphp
                                <a href="{{ locale_url(str_contains($currentPath, 'laptop') ? '/laptop-'.$brand->slug.$urlSuffix : '/'.$brand->slug) }}" 
                                class="tgdd-chip filter-brand-chip {{ $isActive }} text-decoration-none" 
                                data-value="{{ $brand->slug }}">
                                    @if($bLogoUrl && $category->type == 'laptop')
                                        <img src="{{ $bLogoUrl }}" alt="{{ $brand->tr('name') }}" decoding="async">
                                    @else
                                        {{ $brand->tr('name') }}
                                    @endif
                                </a>
                            @endforeach
                        @endif

                        @if($category->type === 'laptop' || str_contains(strtolower((string)$category->name), 'laptop'))
                        <a href="{{ locale_url('/laptop-gaming' . $urlSuffix) }}" class="tgdd-chip filter-brand-chip th-chip-gaming text-decoration-none" title="Laptop Gaming">
                            <img src="/templates/laptopre/assets/images/brand-logos/laptop-gaming.png" alt="Laptop Gaming" decoding="async">
                        </a>
                        @endif
                    </div>

                    @if(!empty(trim(strip_tags((string) ($category->list_laptop_html ?? ''), '<a>'))))
                    <div class="chon-laptop-theo-nhu-cau chon-laptop-theo-nhu-cau-7 mb-2">
                        {!! $category->list_laptop_html !!}
                    </div>
                    @endif

                        @if($needs && $needs->child->count())
                        <div class="d-flex flex-wrap align-items-center gap-5px mb-2 tgdd-needs-row drag-scroll">
                            <span class="tgdd-sort-title d-none d-md-inline-block font-weight-bold mr-2 text-muted" style="font-size: 14px;">{{ ui('product.needs_label', 'Nhu cầu:') }}</span>
                            
                            @php 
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
                            
                            @foreach($needs->child as $need)
                                @php 
                                    $isPreSelected = in_array($need->slug_value, $categoryParamSlugs);
                                    $isChecked = $isPreSelected ? 'checked' : '';
                                    $isActive = $isPreSelected ? 'active' : ''; 
                                    $iconClass = $needIcons[$need->slug_value] ?? 'fas fa-laptop';
                                @endphp
                                
                                @php $needLabel = th_param_label($need->tr('value'), $need->slug_value); @endphp
                                <label class="filter-need-chip {{ $isActive }}" style="cursor: pointer;">
                                    <input type="radio" class="d-none" name="nhu-cau" value="{{ $need->slug_value }}" {{ $isChecked }} 
                                        onclick="handleChipClick(this, 'nhu-cau', '{{ addslashes($needLabel) }}', 'filter-need-chip', null)"> 
                                    <i class="{{ $iconClass }} mr-1"></i> {{ $needLabel }}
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
                                    <input type="radio" class="d-none" name="sap-xep-gia" value="gia-thap" 
                                        onclick="handleChipClick(this, 'sap-xep-gia', 'Giá thấp đến cao', null, 'popup-gia'); closeAllPopups();"> {{ ui('product.sort_price_asc', 'Giá thấp đến cao') }}
                                </label>
                                <label class="filter-sort-popup-chip">
                                    <input type="radio" class="d-none" name="sap-xep-gia" value="gia-cao" 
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
                                    @php
                                        $categoryParamSlugs = $category->parameter->pluck('slug_value')->toArray();
                                    @endphp
                                    @foreach ($parameters as $param)
                                        @if ($param->display && $param->child->count() && $param->slug_name != 'hang-san-xuat' && $param->slug_name != 'nhu-cau')
                                            @php
                                            $hasActiveChild = false;
                                            foreach($param->child as $c) {
                                                if(in_array($c->slug_value, $categoryParamSlugs)) {
                                                    $hasActiveChild = true;
                                                    break;
                                                }
                                            }
                                            $filterItemClass = $hasActiveChild ? 'filter-item has-value' : 'filter-item';
                                            @endphp

                                            <div class="{{ $filterItemClass }}" id="filter-{{ $param->slug_name }}">
                                                <button type="button" class="btn-filter" onclick="toggleFilter('filter-{{ $param->slug_name }}')">
                                                    <i class="{{ $filterIcons[$param->slug_name] ?? 'fas fa-filter' }}"></i> 
                                                    {{ th_param_label($param->tr('name'), $param->slug_name) }}
                                                    <i class="fas fa-caret-down"></i>
                                                </button>
                                                
                                                <div class="filter-dropdown">
                                                    <div class="radio-group-grid">
                                                        @foreach ($param->child as $child)
                                                            @php
                                                                $isPreSelected = in_array($child->slug_value, $categoryParamSlugs);
                                                                $isChecked = $isPreSelected ? 'checked' : '';
                                                            @endphp
                                                            
                                                            @php $childLabel = th_param_label($child->tr('value'), $child->slug_value); @endphp
                                                            <label class="radio-custom {{ $isChecked ? 'active' : '' }}">
                                                                <input type="radio" 
                                                                    name="{{ $param->slug_name }}" 
                                                                    value="{{ $child->slug_value }}"
                                                                    {{ $isChecked }}
                                                                    onclick="handleModalFilterChange(this, '{{ $param->slug_name }}', '{{ addslashes($childLabel) }}', 'filter-{{ $param->slug_name }}');">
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

            <!-- DANH SÁCH 12 SẢN PHẨM HIỂN THỊ TRƯỚC KHI JS CHẠY (CHUẨN FORMAT & ĐẦY ĐỦ TRỢ GIÁ) -->
            <div class="category-products-wrapper bg-white border-box-radius mb-3 p-md-4 shadow-sm">
                <h1 class="th-cat-page-h1">{{ isset($category) && $category ? (method_exists($category, 'tr') ? $category->tr('name') : $category->name) : '' }}</h1>
                @if ($all_products && $all_products->count() > 0)
                    <div class="product-grid" id="related-products">
                        @foreach ($all_products as $key => $product)
                            @php
                                if ($key <= 9) {
                                    $ecommProdIds[] = (string) $product->id;
                                }
                                $firstColor = $product->color ? ($product->color->where('active', 1)->first() ?? $product->color->first()) : null;
                                $activeConfig = ($firstColor && $firstColor->config) ? $firstColor->config->where('active', 1)->first() : null;
                            @endphp

                            @if ($activeConfig)
                                @php
                                    $price = $activeConfig->price;
                                    $pro_price = $activeConfig->price_promotion;
                                    $gift_image = $activeConfig->gift_image ?? null;
                                    $productUrl = locale_url(route('laptop.laptop.detail', [$product->type, $activeConfig->slug], false));

                                    $seoItemList[] = [
                                        '@type'    => 'ListItem',
                                        'position' => count($seoItemList) + 1,
                                        'url'      => $productUrl,
                                        'name'     => $product->name,
                                        'image'    => url('/upload/' . $product->picture)
                                    ];
                                @endphp
                                @include('layout.product-card', [
                                    'product' => $product,
                                    'cardColor' => $firstColor,
                                    'activeConfig' => $activeConfig,
                                    'cardUrl' => $productUrl,
                                    'cardImage' => $product->picture,
                                    'giftImage' => $gift_image,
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
                            <a href="{{ url()->current() }}?page=2" rel="next" class="sr-only">Xem trang 2 {{ $category->name }}</a>
                        @endif
                    </div>

                @else
                    <div class="empty-state-container text-center py-5">
                        <img loading="lazy" src="{{ asset('templates/laptopre/assets/images/noti-search.png') }}" alt="Không tìm thấy sản phẩm" class="mb-4 mx-auto d-block" style="max-width: 130px; opacity: 0.85;">
                        <h3 class="empty-title mb-2" style="font-size: 20px; font-weight: 700; color: #1b7ad8;">{{ ui('product.no_matching_title', 'Rất tiếc, không tìm thấy sản phẩm phù hợp!') }}</h3>
                        <p class="empty-desc text-muted mb-4" style="font-size: 15px;">{{ ui('product.no_matching_desc', 'Chúng tôi không tìm thấy thiết bị nào khớp với các tiêu chí lọc của bạn. Vui lòng thử lại.') }}</p>
                        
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
                $catBottomBanner = \App\Support\ResponsiveImageHelper::resolveCategoryBottomBanner($category);
                $catBannerHref = $category->link_image_logo ? locale_url($category->link_image_logo) : '';
            @endphp
            @if($catBottomBanner !== '')
            @php $catBottomBannerMob = \App\Support\ResponsiveImageHelper::resolveMobileAsset($catBottomBanner); @endphp
            <div class="border-box-radius th-cat-bottom-banner mb-3" style="background:transparent !important;border:0 !important;overflow:hidden;">
                @if($catBannerHref !== '')
                    <a href="{{ $catBannerHref }}">{!! \App\Support\ResponsiveImageHelper::renderBanner($catBottomBanner, $catBottomBannerMob, ['alt' => 'Banner ' . $catTitle, 'lazy' => true, 'style' => 'width: 100%; display: block;']) !!}</a>
                @else
                    {!! \App\Support\ResponsiveImageHelper::renderBanner($catBottomBanner, $catBottomBannerMob, ['alt' => 'Banner ' . $catTitle, 'lazy' => true, 'style' => 'width: 100%; display: block;']) !!}
                @endif
            </div>
            @endif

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

            document.addEventListener('click', function(event) {
                if (!event.target.closest('.tgdd-dropdown-wrapper')) {
                    closeAllPopups();
                }
                if (!event.target.closest('.filter-item')) {
                    document.querySelectorAll('.filter-item').forEach(item => item.classList.remove('active'));
                }
            });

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

            $('#seoContentModal').on('show.bs.modal', function () {
                const $modalBody = $('#seo-modal-body-content');
                if ($modalBody.is(':empty')) {
                    const $clone = $('#seo-source-content').clone();
                    $clone.find('h1, .seo-fade-overlay').remove();
                    $modalBody.html($clone.html());
                }
            });
        });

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

        function handleChipClick(input, groupName, textValue, groupClass, popupId) {
            const label = input.closest('label');
            const isAlreadyActive = label.classList.contains('active');

            if (isAlreadyActive) {
                input.checked = false; 
                label.classList.remove('active');
                removeFilter(groupName); 
                if (popupId) resetPopupLabel(popupId);
                fetchProducts(1, false);
            } else {
                if (groupClass) {
                    document.querySelectorAll('.' + groupClass).forEach(el => el.classList.remove('active'));
                }
                if (popupId) {
                    document.getElementById(popupId).querySelectorAll('label').forEach(el => el.classList.remove('active'));
                }

                if (groupName === 'sap-xep-theo') {
                    removeFilter('sap-xep-gia');
                } else if (groupName === 'sap-xep-gia') {
                    removeFilter('sap-xep-theo');
                }

                input.checked = true;
                label.classList.add('active');
                applyFilter(groupName, textValue); 

                if (popupId === 'popup-gia') {
                    document.getElementById('label-gia').innerHTML = textValue + ' <i class="fas fa-caret-down ml-1"></i>';
                    document.getElementById('label-gia').classList.add('active');
                }
                fetchProducts(1, false);
            }
        }

        function updateActiveFilterTags() {
            let html = '';
            let hasFilter = false;

            $('#filterModal input[type="radio"]:checked:not(:disabled)').each(function() {
                let name = $(this).attr('name');
                let text = $(this).siblings('span').text();
                
                hasFilter = true;
                html += `<span class="badge badge-primary p-2 d-inline-flex align-items-center" style="font-size: 13px; font-weight: normal;">
                            ${text} 
                            <i class="fas fa-times ml-2" style="cursor:pointer;" onclick="clearFilter('${name}', 'filter-${name}')"></i>
                        </span>`;
            });

            if (hasFilter) {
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
            if (!currentItem) return;
            const isActive = currentItem.classList.contains('active');
            document.querySelectorAll('.filter-item').forEach(item => item.classList.remove('active'));
            if (!isActive) currentItem.classList.add('active');
        }

        function removeFilter(groupName) {
            const radioInputs = document.querySelectorAll(`input[name="${groupName}"]`);
            
            let isLocked = false;
            radioInputs.forEach(r => { if (r.checked && r.disabled) isLocked = true; });
            if (isLocked) return;

            delete selectedFilters[groupName];
            
            radioInputs.forEach(radio => {
                if (!radio.disabled) {
                    radio.checked = false;
                    const label = radio.closest('label');
                    if (label) label.classList.remove('active');
                }
            });
            
            const filterItem = document.getElementById('filter-' + groupName);
            if (filterItem) {
                filterItem.classList.remove('has-value', 'active');
            }

            if (groupName === 'sap-xep-gia') resetPopupLabel('popup-gia');

            renderActiveFilters(); 
        }

        function closeDropdown(elementId) {
            const filterBox = document.getElementById(elementId);
            if (filterBox) {
                filterBox.classList.remove('active');
            }
        }

        function applyAndViewResults() {
            $('#filterModal').modal('hide');
            updateActiveFilterTags();
            renderActiveFilters();

            if (typeof fetchProducts === 'function') {
                fetchProducts(1, false);
            }
        }

        function handleModalFilterChange(inputElement, groupName, textValue, elementId) {
            if (selectedFilters[groupName] === textValue) {
                inputElement.checked = false; 
                delete selectedFilters[groupName]; 
                const filterItem = document.getElementById(elementId);
                if (filterItem) {
                    filterItem.classList.remove('has-value');
                }
                $(inputElement).closest('label').removeClass('active');
            } else {
                $(`input[name="${groupName}"]`).closest('label').removeClass('active');
                inputElement.checked = true;
                $(inputElement).closest('label').addClass('active');
                selectedFilters[groupName] = textValue; 
                
                const filterItem = document.getElementById(elementId);
                if (filterItem) {
                    filterItem.classList.add('has-value');
                    filterItem.classList.remove('active'); 
                }
            }

            updateActiveFilterTags();
            renderActiveFilters();
        }

        function clearFilter(paramName, elementId) {
            $(`input[name="${paramName}"]`).prop('checked', false).closest('label').removeClass('active');
            delete selectedFilters[paramName]; 
            
            if (elementId) {
                $(`#${elementId}`).removeClass('has-value active');
            } else {
                $(`#filter-${paramName}`).removeClass('has-value active');
            }

            updateActiveFilterTags();
            renderActiveFilters();
            if (typeof fetchProducts === 'function') {
                fetchProducts(1, false);
            }
        }

        function clearAllFilters() {
            $('#filterModal input[type="radio"]:not(:disabled)').each(function() {
                $(this).prop('checked', false).closest('label').removeClass('active');
                delete selectedFilters[$(this).attr('name')];
            });
            
            $('#filterModal .filter-item').removeClass('has-value active');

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
                        if (key === 'sap-xep-theo') labelText = `<i class="fas fa-sort-amount-down mr-1"></i> Sắp xếp: `;
                        if (key === 'sap-xep-gia') labelText = `<i class="fas fa-dollar-sign mr-1"></i> Giá: `;
                        
                        let closeIconStyle = (key === 'sap-xep-theo' || key === 'sap-xep-gia') ? 'color:#1b7ad8;' : 'color:#dc3545;';
                        
                        tagHTML = `<span class="tag" style="${tagStyle}">
                                    ${labelText}${selectedFilters[key]} <i class="fas fa-times ml-2" onclick="removeFilter('${key}'); fetchProducts(1, false); event.stopPropagation();" style="cursor:pointer; ${closeIconStyle}"></i>
                                </span>`;
                    }
                    tagsContainer.insertAdjacentHTML('beforeend', tagHTML);
                });
            }
        }

        $(document).ready(function() {
            const $bannerContainer = $('.category-banner');
            if ($bannerContainer.length && $bannerContainer.children().length > 1) {
                $bannerContainer.slick({
                    slidesToShow: 1, slidesToScroll: 1, autoplay: true,
                    autoplaySpeed: 4000, arrows: false, dots: true, adaptiveHeight: true
                });
            }

            const $slider = $('#bestseller-slider');
            if ($slider.length > 0) {
                const itemCount = $slider.children('.slide-wrapper').length;

                function initSmartSlider() {
                    const isMobileOrIpad = window.innerWidth <= 1024;
                    const limit = isMobileOrIpad ? 2 : 4;

                    if (itemCount > limit) {
                        if (!$slider.hasClass('slick-initialized')) {
                            $slider.slick({
                                slidesToShow: 4, slidesToScroll: 1, infinite: false,
                                prevArrow: '<button type="button" class="slick-prev"><i class="fas fa-chevron-left"></i></button>',
                                nextArrow: '<button type="button" class="slick-next"><i class="fas fa-chevron-right"></i></button>',
                                responsive: [
                                    { breakpoint: 1025, settings: { slidesToShow: 2, slidesToScroll: 1, arrows: false, swipeToSlide: true } }
                                ]
                            });
                        }
                    } else {
                        if ($slider.hasClass('slick-initialized')) $slider.slick('unslick');
                    }
                }

                initSmartSlider();
                $(window).on('resize', initSmartSlider);
            }
        });

        function checkedRadio(id) {
            var cb = document.getElementById(id);
            if (cb) cb.checked = true;
        }

        let currentPaginateAjax = null;

        function fetchProducts(page = 1, append = false) {
            if (currentPaginateAjax !== null) {
                currentPaginateAjax.abort();
            }

            let formData = $('#filter-form').serializeArray();
            formData.push({name: 'page', value: page});

            const $grid = $('#related-products');
            const $paginateContainer = $('#pagination-container');
            const $btnLoadMore = $('#btn-load-more');

            if (!append) {
                $paginateContainer.hide(); 
                $grid.html('<div class="col-12 text-center py-5" style="grid-column: 1/-1;"><i class="fas fa-spinner fa-spin fa-2x" style="color: #1b7ad8;"></i><div class="mt-2 text-muted">{{ ui('common.loading', 'Đang tải...') }}</div></div>');
            } else {
                $btnLoadMore.html('<i class="fas fa-spinner fa-spin"></i> {{ ui('common.loading', 'Đang tải...') }}').prop('disabled', true);
            }

            currentPaginateAjax = $.ajax({
                url: "{{ locale_url(route('laptop.ajax.new_laptop_paginate', [], false)) }}",
                type: 'GET',
                data: $.param(formData),
                dataType: 'json',
                success: function(res) {
                    currentPaginateAjax = null;
                    if (!$grid.hasClass('product-grid')) {
                        $grid.addClass('product-grid');
                    }

                    if (!res.html || res.html.trim() === '') {
                        if (!append) {
                            $grid.html(`
                                <div class="col-12 text-center py-5" style="grid-column: 1/-1;">
                                    <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">{{ ui('product.no_matching_short', 'Không tìm thấy sản phẩm nào phù hợp với tiêu chí lọc.') }}</p>
                                </div>
                            `);
                        }
                        $paginateContainer.hide();
                        $btnLoadMore.html(@json(ui('common.view_more', 'Xem thêm'))).prop('disabled', false);
                        return;
                    }

                    if (!append) {
                        $grid.html(res.html); 
                    } else {
                        $grid.append(res.html); 
                    }

                    let remaining = parseInt(res.remaining, 10) || 0; 
                    let nextPage = parseInt(res.next_page, 10) || (page + 1);
                    
                    if (remaining > 0) {
                        $paginateContainer.show(); 
                        $btnLoadMore
                            .html(`{{ ui('common.view_more', 'Xem thêm') }} <span id="remaining-count">${remaining}</span> {{ ui('product.products_unit', 'sản phẩm') }} <i class="fas fa-caret-down ml-2"></i>`)
                            .prop('disabled', false)
                            .attr('onclick', `fetchProducts(${nextPage}, true)`); 
                    } else {
                        $paginateContainer.hide(); 
                        $btnLoadMore.html(@json(ui('common.view_more', 'Xem thêm'))).prop('disabled', false).removeAttr('onclick'); 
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
    </script>
@stop

@section('header')
    @php
        $catSeoName = $category->tr('name') ?: $category->name;
        $catSeoTitle = $category->tr('title_seo') ?: $catSeoName;
        $catSeoDesc = $category->tr('description_seo') ?: $category->description_seo;
        $homeLabel = ui('common.home', 'Trang chủ');
        $parentSeoName = $parent ? ($parent->tr('name') ?: $parent->name) : '';
    @endphp
    <title>{{ $catSeoTitle }}</title>
    <meta name="keywords" content="{{ $catSeoName }}" />
    <meta name="news_keywords" content="{{ $catSeoName }}" />
    <meta name="description" content="{{ $catSeoDesc }}"/>
    <meta property="og:title" content="{{ $catSeoTitle }}" />
    <meta property="og:description" content="{{ $catSeoDesc }}" />
    <meta property="og:image" content="{{ url('/upload/' . $category->image_cate) }}" />
    <meta property="og:url" itemprop="url" content="{{ url()->current() }}">
    <meta property="og:type" content="website" />
    <meta itemprop="name" content="Thanh Hương Technology" />
    <meta itemprop="description" content="{{ $catSeoDesc }}" />
    <meta itemprop="image" content="{{ url('/upload/' . $category->image_cate) }}" />
    <!-- Og Image -->
    <meta property="og:image:secure_url" content="{{ url('/upload/' . $category->image_cate) }}" />
    <meta property="og:image:type" content="image/png" />
    <meta property="og:image:width" content="1200" />
    <meta property="og:image:height" content="627" />
    <meta property="og:image:alt" content="{{ $catSeoTitle }}" />
    {{-- Canonical đã được sinh thống nhất trong templates/laptop/header.blade.php --}}
    @if(isset($count_products) && $count_products > 20)
    <link rel="next" href="{{ url()->current() }}?page=2" />
    @endif
    
    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/category.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/slide.css') }}">

    <style>
        /* Chống b2s.js chèn đúp thẻ trợ giá khi HTML đã được render sẵn từ Server */
        .product-details .b2s-hssv-tag ~ .b2s-hssv-tag,
        .product-price .b2s-hssv-price ~ .b2s-hssv-price {
            display: none !important;
        }
    </style>

    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "BreadcrumbList",
      "itemListElement": [
        {
          "@type": "ListItem",
          "position": 1,
          "name": @json($homeLabel),
          "item": "{{ locale_url('/') }}"
        }
        @if($parent)
        ,{
          "@type": "ListItem",
          "position": 2,
          "name": @json($parentSeoName),
          "item": "{{ locale_url('/' . ltrim($parent->slug, '/')) }}"
        },
        {
          "@type": "ListItem",
          "position": 3,
          "name": @json($catSeoName),
          "item": "{{ url()->current() }}"
        }
        @else
        ,{
          "@type": "ListItem",
          "position": 2,
          "name": @json($catSeoName),
          "item": "{{ url()->current() }}"
        }
        @endif
      ]
    }
    </script>

    @if(!empty($seoItemList))
    <script type="application/ld+json">
    {!! json_encode([
        '@context'        => 'https://schema.org',
        '@type'           => 'ItemList',
        'name'            => $catSeoTitle,
        'numberOfItems'   => count($seoItemList),
        'itemListElement' => $seoItemList
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>
    @endif
@stop

@section('dynamic')
    <script>
        window.dataLayer = window.dataLayer || [];
        dataLayer.push({
            'event': 'view_search',
            'remarketing_data': {      
               'ecomm_prodid': {!! json_encode($ecommProdIds) !!},
               'ecomm_pagetype': 'searchresults'
            }
       });
    </script>
@endsection