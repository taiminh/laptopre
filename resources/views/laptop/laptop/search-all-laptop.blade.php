@extends('templates.laptop.master')
@section('content')
    @php
    $countConfig = 0;
    $content_type = 'laptop_moi';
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
            <nav class="breadcrumb">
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
                    $searchExtraSlides = [];
                    if ($setting_laptop) {
                        foreach ([1, 2, 3] as $hbIdx) {
                            $hbItem = $setting_laptop->child->where('key', 'header_banner_' . $hbIdx)->first();
                            if ($hbItem && trim((string) $hbItem->value) !== '') {
                                $searchExtraSlides[] = [
                                    'desktop' => $hbItem->value,
                                    'mobile'  => $hbItem->rawMobileValue(),
                                    'link'    => '',
                                    'alt'     => 'Banner ' . $hbIdx,
                                ];
                            }
                        }
                    }
                @endphp
                @include('laptop.partials._category_banner_slot', [
                    'bannerPage'        => 'laptop',
                    'scopes'            => ['laptop'],
                    'legacyExtraSlides' => $searchExtraSlides,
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
                                <a href="{{ locale_url('/laptop-' . $brand->slug) }}" class="tgdd-chip filter-brand-chip {{ $isActive }} text-decoration-none" data-value="{{ $brand->slug }}">
                                    @php $bLogoUrl = th_brand_chip_logo($brand, $brands); @endphp
                                    @if($bLogoUrl || $brand->image_logo)
                                        <img src="{{ $bLogoUrl ?: '/upload/' . $brand->image_logo }}" alt="{{ $brand->name }}" decoding="async">
                                    @else
                                        {{ $brand->name }}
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
                            
                            <label class="filter-need-chip {{ $isActive }}" style="cursor: pointer;">
                                <input type="radio" class="d-none" name="nhu-cau" value="{{ $need->slug_value }}" {{ $isActive ? 'checked' : '' }} 
                                    onclick="handleChipClick(this, 'nhu-cau', '{{ $need->value }}', 'filter-need-chip', null)"> 
                                <i class="{{ $iconClass }} mr-1"></i> {{ $need->tr('value') }}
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
                                                        {{ $param->tr('name') }}: {{ $matchedChild->tr('value') }}
                                                    @else
                                                        {{ $param->tr('name') }}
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
                                                            
                                                            <label class="radio-custom" {!! $isDisabled ? 'style="opacity: 0.6; cursor: not-allowed;"' : '' !!}>
                                                                <input type="radio" 
                                                                    name="{{ $param->slug_name }}" 
                                                                    value="{{ $child->slug_value }}"
                                                                    {{ $isChecked }}
                                                                    {{ $isDisabled }}
                                                                    onclick="handleModalFilterChange(this, '{{ $param->slug_name }}', '{{ $child->value }}', 'filter-{{ $param->slug_name }}');">
                                                                
                                                                @if($isLocked && $isChecked == 'checked')
                                                                    <input type="hidden" name="{{ $param->slug_name }}" value="{{ $child->slug_value }}">
                                                                @endif
                                                                
                                                                <span>{{ $child->tr('value') }}</span>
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
                <h1 class="th-cat-page-h1">{{ ui('product.all_laptops_heading', 'Laptop Chính Hãng & Nhập Khẩu Giá Tốt') }}</h1>
                @php $arr = "["; @endphp

                @if ($all_products->count() > 0)
                    <div class="product-grid" id="related-products">
                        @foreach ($all_products as $key => $product)
                            @if($key <= 9)
                                @php $arr .= "'$product->id',"; @endphp
                            @endif
                            @php
                                $firstColor = $product->color ? ($product->color->where('active', 1)->first() ?? $product->color->first()) : null;
                                $activeConfig = ($firstColor && $firstColor->config) ? ($firstColor->config->where('active', 1)->first() ?? $firstColor->config->first()) : null;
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
                        <h3 class="empty-title mb-2" style="font-size: 20px; font-weight: 700; color: #0159a0;">{{ ui('product.no_matching_title', 'Rất tiếc, không tìm thấy sản phẩm phù hợp!') }}</h3>
                        <p class="empty-desc text-muted mb-4" style="font-size: 15px;">{{ ui('product.no_matching_desc', 'Chúng tôi không tìm thấy thiết bị nào khớp với các tiêu chí lọc của bạn. Vui lòng thử lại.') }}</p>
                        
                        <button type="button" class="btn btn-outline-primary px-4 py-2 font-weight-bold" style="border-radius: 8px;" onclick="clearAllFilters()">
                            <i class="fas fa-undo-alt mr-2"></i> {{ ui('product.clear_all_filters', 'Xóa tất cả bộ lọc') }}
                        </button>
                    </div>
                @endif
            </div>

            <div class="category-seo-wrapper border-box-radius mb-3 shadow-sm bg-white p-3 p-md-4">
                <div class="seo-content-preview th-apple-prose" id="seo-source-content">
                    @if(function_exists('current_locale') && current_locale() === 'en')
                        <p>In today's fast-moving digital landscape, a dependable <strong>laptop</strong> is far more than a simple workstation — it empowers focused productivity, creative breakthroughs, and everyday mobility. Upgrading to a <strong>brand-new laptop</strong> gives you major leaps in speed, battery endurance, and hardware longevity. Whether you prefer <strong>official local warranty models</strong> or high-value <strong>US/EU/JP imported laptops</strong>, Thanh Huong Technology (LaptopRe.Vn) delivers verified quality and transparent pricing across all 4 nationwide showrooms.</p>
                        <h2>1. Official Local Laptops vs. Imported Factory-Sealed Laptops</h2>
                        <ul>
                            <li><strong>Official Genuine Laptops:</strong> Distributed through authorized channels in Vietnam with sealed manufacturer packaging and full direct service-center warranty coverage.</li>
                            <li><strong>Imported Brand-New Laptops:</strong> Factory-sealed imports from US, European, and Japanese markets offering higher hardware tiers per dollar, OLED displays, or exclusive business models.</li>
                        </ul>
                        <p style="text-align:center"><img loading="lazy" decoding="async" alt="Genuine New & Imported Laptops at Thanh Huong Technology" src="/storage/photos/1/bai-viet/2026/588503739_1335224995317789_6863829833725205423_n.jpg"></p>
                        <h2>2. Exclusive Privileges at Thanh Huong Technology</h2>
                        <ul>
                            <li><strong>100% Authentic &amp; Verified Hardware:</strong> Strict multi-point inspection with full VAT invoice availability for corporate clients.</li>
                            <li><strong>12–24 Month Warranty &amp; Easy Exchange:</strong> Dedicated warranty desk plus optional WinCare 1st-year accidental drop/spill protection voucher.</li>
                            <li><strong>Lifetime Free Maintenance:</strong> Complimentary software installation, dust cleaning, and thermal paste servicing.</li>
                            <li><strong>4 Showrooms Nationwide:</strong> 24 Thai Thi Boi &amp; 143 Ham Nghi (Da Nang), 22/178 Thai Ha (Hanoi), and 51 A4 Street, Ward Bay Hien (HCMC).</li>
                        </ul>
                    @else
                        <p>Trong kỷ nguyên công nghệ số, một chiếc <strong>laptop</strong> không chỉ là công cụ làm việc đơn thuần mà còn là "trợ lý" đắc lực giúp bạn định hình phong cách, bứt phá hiệu suất và tận hưởng không gian giải trí đỉnh cao. Việc nâng cấp lên các dòng <strong>laptop mới</strong> mang đến những đặc quyền vượt trội về tốc độ xử lý, tính năng hiện đại và độ bền bỉ dài lâu. Nếu bạn đang tìm kiếm một địa chỉ uy tín để sở hữu những chiếc <strong>laptop mới chính hãng</strong> hoặc <strong>laptop mới nhập khẩu</strong> chất lượng, bài viết này sẽ giúp bạn hiểu rõ giá trị của các dòng máy tính xách tay thế hệ mới, đồng thời giải mã lý do Thanh Hương Technology (Laptopre.vn) luôn là ưu tiên hàng đầu của người tiêu dùng trên toàn quốc.</p>
                        <h2>1. Giải Mã Sự Lựa Chọn: Laptop Mới Chính Hãng Hay Laptop Mới Nhập Khẩu?</h2>
                        <p>Khi quyết định đầu tư một chiếc <strong>laptop mới</strong> nguyên seal (vừa xuất xưởng từ các thương hiệu hàng đầu như Dell, HP, Asus, Lenovo, Apple, Acer, MSI...), người dùng thường đứng trước hai lựa chọn phổ biến. Tùy thuộc vào nhu cầu sử dụng và ngân sách, mỗi dòng sản phẩm sẽ mang lại những ưu điểm riêng biệt:</p>

                        <h3>Laptop Mới Chính Hãng: Đặc Quyền An Tâm Tuyệt Đối</h3>
                        <p><strong>Laptop mới chính hãng</strong> là những thiết bị được phân phối chính thức thông qua các đại lý ủy quyền tại thị trường Việt Nam. Điểm cộng lớn nhất của dòng máy này là sự an tâm tuyệt đối về nguồn gốc xuất xứ, bàn phím chuẩn ngôn ngữ khu vực và đặc biệt là được hưởng trọn vẹn chính sách bảo hành trực tiếp từ trung tâm bảo hành của hãng. Đây là lựa chọn hoàn hảo cho những ai ưu tiên sự an toàn, quy trình minh bạch và dịch vụ hậu mãi chuẩn mực.</p>

                        <h3>Laptop Mới Nhập Khẩu: Cấu Hình Vượt Trội, Tối Ưu Ngân Sách</h3>
                        <p>Song song đó, dòng <strong>laptop mới nhập khẩu</strong> (hàng xách tay nguyên seal từ các thị trường lớn và khắt khe như Mỹ, Châu Âu, Nhật Bản...) lại mang đến sức hút khó cưỡng về mặt kinh tế. Với cùng một mức chi phí, người dùng thường sở hữu được cấu hình phần cứng mạnh mẽ hơn, màn hình chất lượng cao hơn hoặc săn được những phiên bản màu sắc, model độc quyền chưa được bán chính thức trong nước. Nếu bạn am hiểu công nghệ và muốn tối ưu từng đồng ngân sách để đổi lấy hiệu năng tối đa, đây chính là "chân ái".</p>

                        <p style="text-align:center"><img loading="lazy" decoding="async" alt="Laptop mới chính hãng và laptop mới nhập khẩu tại Thanh Hương Technology" src="/storage/photos/1/bai-viet/2026/588503739_1335224995317789_6863829833725205423_n.jpg"></p>

                        <h2>2. Những Đột Phá Công Nghệ Trên Các Dòng Laptop Mới Thế Hệ Hiện Nay</h2>
                        <p>Sự ra đời của các thế hệ <strong>laptop</strong> mới luôn thiết lập những chuẩn mực cao hơn về trải nghiệm người dùng. Dưới đây là những đặc quyền vượt trội mà bạn sẽ nhận được khi "đập hộp" một thiết bị mới tinh:</p>

                        <ul>
                            <li><strong>Sức mạnh phần cứng bứt phá:</strong> Được trang bị vi xử lý (CPU) thế hệ mới nhất như Intel Core Ultra, Intel Gen 13/14 hoặc AMD Ryzen 7000/8000 series, kết hợp chuẩn RAM DDR5 tốc độ cao và ổ cứng SSD NVMe siêu tốc, giúp mọi tác vụ từ đa nhiệm văn phòng đến render đồ họa nặng đều mượt mà trong chớp mắt.</li>
                            <li><strong>Thiết kế thời thượng, cơ động:</strong> Các mẫu <strong>laptop mới</strong> ngày càng mỏng nhẹ, tối giản nhưng sang trọng với vật liệu nhôm nguyên khối hoặc hợp kim magie. Viền màn hình siêu mỏng giúp tối ưu không gian hiển thị mà không làm tăng kích thước máy.</li>
                            <li><strong>Trải nghiệm thị giác sắc nét:</strong> Sự phổ cập của tấm nền OLED, độ phân giải 2K/4K cùng tần số quét cao (120Hz - 240Hz) mang đến khung hình rực rỡ, sống động và bảo vệ mắt tốt hơn.</li>
                            <li><strong>Kết nối tốc độ cao và bảo mật sinh trắc học:</strong> Tích hợp các cổng kết nối đa năng như Thunderbolt 4, Wi-Fi 6E/7, Bluetooth 5.3. Kèm theo đó là bảo mật vân tay, nhận diện khuôn mặt (Windows Hello) và chip TPM 2.0 đảm bảo an toàn dữ liệu tuyệt đối.</li>
                            <li><strong>Thời lượng pin bền bỉ:</strong> Công nghệ tối ưu năng lượng mới giúp kéo dài thời gian sử dụng, kết hợp công nghệ sạc nhanh đáp ứng tốt một ngày dài làm việc năng động.</li>
                        </ul>

                        <p style="text-align:center"><img loading="lazy" decoding="async" alt="Trải nghiệm công nghệ đỉnh cao trên các dòng laptop mới" src="/storage/photos/1/LENOVO-THINKBOOK/14-g8-ahp-2026/7.png"></p>

                        <h2>3. Thanh Hương Technology (Laptopre.vn) – Điểm Đến Mua Laptop Mới Uy Tín Bậc Nhất</h2>
                        <p>Giữa hàng ngàn lựa chọn trên thị trường, việc tìm đúng nhà phân phối sẽ quyết định đến quyền lợi lâu dài của bạn. Tự hào là thương hiệu có bề dày uy tín hơn 10 năm phát triển, Thanh Hương Technology cam kết mang đến giá trị thực chất nhất cho khách hàng có nhu cầu mua sắm <strong>laptop</strong> trên toàn quốc.</p>

                        <ul>
                            <li><strong>100% Sản Phẩm Nguyên Bản:</strong> Chúng tôi chuyên phân phối đa dạng các dòng <strong>laptop mới chính hãng</strong> và <strong>laptop mới nhập khẩu</strong>. Mọi sản phẩm đến tay khách hàng đều đảm bảo nguyên seal 100%, nguồn gốc minh bạch và đầy đủ giấy tờ.</li>
                            <li><strong>Chính Sách Bảo Hành "Vàng":</strong> Quyền lợi của khách hàng là ưu tiên số một. Thanh Hương áp dụng chính sách bảo hành dài hạn (12 - 24 tháng) theo tiêu chuẩn hãng, đặc biệt hỗ trợ lỗi 1 đổi 1 trong thời gian đầu sử dụng để bạn hoàn toàn gạt bỏ lo âu về rủi ro kỹ thuật.</li>
                            <li><strong>Đặc Quyền Hậu Mãi Trọn Đời:</strong> Trở thành khách hàng của chúng tôi, bạn sẽ được miễn phí cài đặt phần mềm, hệ điều hành, vệ sinh máy và tra keo tản nhiệt định kỳ trọn đời. Đội ngũ kỹ thuật viên chuyên nghiệp luôn sẵn sàng hỗ trợ 24/7.</li>
                            <li><strong>Trả Góp 0% – Linh Hoạt Tài Chính:</strong> Sở hữu chiếc <strong>laptop mới</strong> trong mơ dễ dàng hơn bao giờ hết với chương trình trả góp 0% lãi suất qua thẻ tín dụng hoặc công ty tài chính, thủ tục xét duyệt siêu tốc chỉ 15 phút.</li>
                        </ul>

                        <h2>4. Hệ Thống Cửa Hàng Thanh Hương Technology Trên Toàn Quốc</h2>
                        <p>Với mong muốn mang đến trải nghiệm mua sắm trực tiếp và dịch vụ chăm sóc khách hàng thuận tiện nhất, Thanh Hương Technology đã phát triển hệ thống chi nhánh rộng khắp. Kính mời quý khách hàng đến tham quan, trải nghiệm sản phẩm và nhận tư vấn chuyên sâu tại:</p>

                        <ul>
                            <li><strong>Showroom 1:</strong> Số 24 Thái Thị Bôi, Phường Thanh Khê, TP. Đà Nẵng – Hotline: 096 888 63 63</li>
                            <li><strong>Showroom 2:</strong> Số 143 Hàm Nghi, Phường Thanh Khê, TP. Đà Nẵng – Hotline: 0949 12 1368</li>
                            <li><strong>Showroom 3:</strong> Số 22 ngõ 178 Thái Hà, Phường Đống Đa, TP. Hà Nội – Hotline: 096 9936 777</li>
                            <li><strong>Showroom 4:</strong> Số 51 đường A4, Phường Bảy Hiền, TP. Hồ Chí Minh – Hotline: 0345 674 889</li>
                        </ul>

                        <p style="text-align:center"><img loading="lazy" decoding="async" alt="Hệ thống cửa hàng Thanh Hương Technology chuyên cung cấp laptop mới" src="/storage/photos/1/HÌNH ẢNH CỬA HÀNG/penner/Thanh Toán/14.jpg"></p>

                        <h2>5. Tổng Kết</h2>
                        <p>Đầu tư vào một chiếc <strong>laptop mới chính hãng</strong> hay <strong>laptop mới nhập khẩu</strong> chính là đầu tư trực tiếp vào hiệu suất công việc, khả năng sáng tạo và sự phát triển cá nhân của bạn. Đừng để một thiết bị chậm chạp, lỗi thời làm rào cản bước tiến thành công. Hãy ghé thăm website Laptopre.vn hoặc đến trực tiếp các chi nhánh của Thanh Hương Technology ngay hôm nay để "rinh" về một chiếc <strong>laptop</strong> xứng tầm, đi kèm với những ưu đãi độc quyền hấp dẫn nhất thị trường!</p>
                    @endif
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
                        <div class="modal-body seo-full-content th-apple-prose p-3 p-md-4" id="seo-modal-body-content"></div>
                        <div class="modal-footer bg-light border-top-0 justify-content-center">
                            <button type="button" class="btn btn-outline-secondary px-4" style="border-radius: 20px;" data-dismiss="modal">{{ ui('common.close', 'Đóng lại') }}</button>
                        </div>
                    </div>
                </div>
            </div>
            
            @php
                $searchBottomBanner = \App\Support\ResponsiveImageHelper::resolveLocaleAsset('/templates/laptopre/assets/images/dell-banner.png', function_exists('current_locale') && current_locale() === 'en');
            @endphp
            <div class="border-box-radius mb-3">
                <img loading="lazy" src="{{ $searchBottomBanner }}" alt="Banner Laptop" style="width: 100%; border-radius: 10px; display: block;">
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
                                @php $bCardLogo = th_brand_chip_logo($brand); @endphp
                                <a href="{{ locale_url(route('laptop.laptop.category', $brand->slug, false)) }}" class="quick-category-item">
                                    <div class="quick-category-img">
                                        <img loading="lazy" src="{{ $bCardLogo ?: '/upload/' . $brand->image_logo }}" alt="{{ $brand->name }}">
                                    </div>
                                    <span class="quick-category-text">{{ $brand->name }}</span>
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
                                $visibleNhuCau = App\Model\Category::with('translations')->where('parent_id', 92)->get()->filter(function ($n) {
                                    return \App\Support\CategoryVisibility::hasProductsForUrl('/' . ltrim((string) $n->slug, '/'));
                                })->take(8);
                            @endphp
                            @foreach ($visibleNhuCau as $nhucau)
                                <a href="{{ locale_url('/' . ltrim($nhucau->slug, '/')) }}" class="quick-category-item">
                                    <div class="quick-category-img">
                                        <img loading="lazy" src="/upload/{{ $nhucau->image }}" alt="{{ $nhucau->tr('name') }}">
                                    </div>
                                    <span class="quick-category-text">{{ $nhucau->tr('name') }}</span>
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
                                $visibleNewLap = App\Model\Category::with('translations')->where('parent_id', 84)->get()->filter(function ($nl) {
                                    return \App\Support\CategoryVisibility::hasProductsForUrl('/' . ltrim((string) $nl->slug, '/'));
                                });
                            @endphp
                            @foreach ($visibleNewLap as $newlap)
                            <a href="{{ locale_url('/' . ltrim($newlap->slug, '/')) }}" class="quick-category-item">
                                <div class="quick-category-img">
                                    <img loading="lazy" src="/upload/{{ $newlap->image }}" alt="{{ $newlap->tr('name') }}">
                                </div>
                                <span class="quick-category-text">{{ $newlap->tr('name') }}</span>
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
                        let tagStyle = (key === 'sap-xep-theo' || key === 'sap-xep-gia') ? 'background:#e3f2fd; color:#0159a0; border-color:#90caf9;' : 'background:#fff; color:#333; padding:4px 10px; border-radius:4px; font-size:12px; border:1px solid #ddd; margin-right:5px; white-space: nowrap;';
                        let labelText = '';
                        if(key === 'sap-xep-theo') labelText = `<i class="fas fa-sort-amount-down mr-1"></i> ` + @json(ui('product.sort_label', 'Sắp xếp:')) + ` `;
                        if(key === 'sap-xep-gia') labelText = `<i class="fas fa-dollar-sign mr-1"></i> ` + @json(ui('product.price_colon', 'Giá:')) + ` `;
                        
                        let closeIconStyle = (key === 'sap-xep-theo' || key === 'sap-xep-gia') ? 'color:#0159a0;' : 'color:#dc3545;';
                        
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

            const $grid = $('#related-products');
            const $paginateContainer = $('#pagination-container');
            const $btnLoadMore = $('#btn-load-more');

            if (!append) {
                // TRƯỜNG HỢP 1: LỌC/SẮP XẾP MỚI
                $paginateContainer.hide(); 
                $grid.html('<div class="col-12 text-center py-5" style="grid-column: 1/-1;"><i class="fas fa-spinner fa-spin fa-2x" style="color: #0159a0;"></i><div class="mt-2 text-muted">{{ ui('common.loading', 'Đang tải...') }}</div></div>');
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
                    if (!$grid.hasClass('product-grid')) {
                        $grid.addClass('product-grid');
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
                        $paginateContainer.hide();
                        $btnLoadMore.html(@json(ui('common.view_more', 'Xem thêm'))).prop('disabled', false); // Reset ẩn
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
                        $paginateContainer.show(); 
                        $btnLoadMore
                            .html(`{{ ui('common.view_more', 'Xem thêm') }} <span id="remaining-count">${remaining}</span> {{ ui('product.products_unit', 'sản phẩm') }} <i class="fas fa-caret-down ml-2"></i>`)
                            .prop('disabled', false)
                            .attr('onclick', `fetchProducts(${res.next_page}, true)`); 
                    } else {
                        // Hết hàng -> Ẩn khung và Reset lại nút đề phòng bị show lại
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
        $seoTitle = $isEnLoc
            ? 'Genuine Brand-New & Sealed Imported Laptops | Thanh Huong Technology'
            : 'Mua Laptop Mới Chính Hãng, Nhập Khẩu Nguyên Seal | Laptop Thanh Hương';
        $seoDesc = $isEnLoc
            ? 'Thanh Huong Technology (LaptopRe.Vn) distributes brand-new genuine & sealed imported laptops from Dell, HP, ASUS, Lenovo, Acer, MSI, and Apple. 12-24 month warranty, 0% installment, and nationwide 4-branch support.'
            : 'Laptop Thanh Hương chuyên phân phối laptop mới chính hãng, laptop mới nhập khẩu nguyên seal từ Dell, HP, Asus, Lenovo, Apple. Giá cạnh tranh, trả góp 0%, bảo hành uy tín toàn quốc.';
        $seoBannerUrl = url('/templates/laptopre/assets/images/BannerHieuS.png');
    @endphp
    <title>{{ $seoTitle }}</title>
    <meta name="keywords" content="{{ $isEnLoc ? 'brand-new laptops, genuine laptops, imported sealed laptops, Thanh Huong Technology, LaptopRe.Vn' : 'laptop mới, laptop mới chính hãng, laptop mới nhập khẩu, mua laptop uy tín, Laptop Thanh Hương, laptopre.vn' }}" />
    <meta name="description" content="{{ $seoDesc }}"/>
    
    <!-- Open Graph / Facebook / Zalo -->
    <meta property="og:type" content="website" />
    <meta property="og:url" itemprop="url" content="{{ url()->current() }}" />
    <meta property="og:title" content="{{ $seoTitle }}" />
    <meta property="og:description" content="{{ $seoDesc }}" />
    <meta property="og:image" content="{{ $seoBannerUrl }}" />
    <meta property="og:image:secure_url" content="{{ $seoBannerUrl }}" />
    <meta property="og:image:type" content="image/png" />
    <meta property="og:image:width" content="1200" />
    <meta property="og:image:height" content="627" />
    <meta property="og:image:alt" content="{{ $seoTitle }}" />

    <!-- Schema.org / Microdata (Google+, Pinterest) -->
    <meta itemprop="name" content="{{ $seoTitle }}" />
    <meta itemprop="description" content="{{ $seoDesc }}" />
    <meta itemprop="image" content="{{ $seoBannerUrl }}" />
    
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
            "name": "Laptop",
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
