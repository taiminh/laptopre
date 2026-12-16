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
                <a class="unactive">{{ $category->tr('name') }}</a>
            </nav>

            
            <div class="top-dashboard-section mb-2">
                <div class="col-12 mb-3 p-0">
                    @include('laptop.layout.quick-category-nav')
                </div>


                @include('laptop.partials._category_banner_slot', [
                    'bannerPage'   => 'laptop_category',
                    'scopes'       => ['laptop_category'],
                    'categorySlug' => $category->slug ?? '',
                ])
            </div>
            <script>
                $(document).ready(function(){
                    if ($('.th-banner-slider').length > 0) {
                        $('.th-banner-slider').slick({
                            slidesToShow: 2,       // Hiển thị tối đa 2 banner trên PC
                            slidesToScroll: 1,     // Mỗi lần vuốt sẽ trượt 1 tấm
                            autoplay: true,        // Tự động chạy
                            autoplaySpeed: 4000,   // Dừng 4 giây mỗi nhịp
                            arrows: true,          // Hiển thị mũi tên 2 bên
                            dots: false,           // Ẩn dấu chấm tròn bên dưới cho gọn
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
                
                <div class="tgdd-filter-container border-box-radius p-3">
                    <div class="d-flex flex-wrap align-items-center gap-5px mb-md-2 tgdd-brands-row">
        
                        <button type="button" class="tgdd-chip btn-filter-modal" data-toggle="modal" data-target="#filterModal">
                            <i class="fas fa-filter mr-1"></i> {{ ui('common.filter', 'Lọc') }}
                        </button>
                        @php
                            $categoryParamSlugs = isset($category) ? $category->parameter->pluck('slug_value')->toArray() : [];
                            
                            // KIỂM TRA DANH MỤC CÓ PHẢI LÀ LAPTOP CŨ KHÔNG
                            $isLaptopCu = isset($category) && $category->parameter->where('slug_name', 'laptop')->where('slug_value', 'laptop-cu-re-hon-toi-70')->count() > 0;
                            $urlSuffix = $isLaptopCu ? '-cu' : '';
                        @endphp

                        @if(isset($brands) && $brands->count())
                        @foreach($brands as $brand)
                            @php
                                $expectedPath = isset($brand->type) && !str_starts_with($brand->slug_value, $brand->type . '-') 
                                    ? $brand->type . '-' . $brand->slug_value 
                                    : $brand->slug_value;

                                $href = '/' . $expectedPath; 
                                if (isset($urlSuffix)) {
                                    $href .= $urlSuffix;
                                }

                                $currentPath = preg_replace('#^en/#i', '', ltrim((string) request()->path(), '/')); 

                                $isActive = ($currentPath == $expectedPath) ? 'active' : '';
                            @endphp
                            
                            @if($isActive == 'active')
                                <input type="hidden" name="{{ $brand->slug_name }}" value="{{ $brand->slug_value }}">
                            @endif
                            
                            @php $bLogoUrl = th_brand_chip_logo($brand); @endphp
                            <a href="{{ locale_url($href) }}" 
                            class="tgdd-chip filter-brand-chip {{ $isActive }} text-decoration-none" 
                            data-value="{{ $brand->slug_value }}">
                                @if($bLogoUrl)
                                    <img src="{{ $bLogoUrl }}" alt="{{ $brand->tr('value') }}" decoding="async">
                                @else
                                    {{ $brand->tr('value') }}
                                @endif
                            </a>
                        @endforeach
                    @endif
                    </div>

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
                                    // CHỈ check theo DB của Category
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
                                                            // CHỈ đối chiếu với mảng Category Slugs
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
                                    'giftImage' => $activeConfig->gift_image ?? null,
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
            @php
                $catAllBanner = \App\Support\ResponsiveImageHelper::resolveCategoryBottomBanner($category);
            @endphp
            @if($catAllBanner !== '')
            @php $catAllBannerMob = \App\Support\ResponsiveImageHelper::resolveMobileAsset($catAllBanner); @endphp
            <div class="border-box-radius th-cat-bottom-banner mb-3" style="background:transparent !important;border:0 !important;overflow:hidden;">
                {!! \App\Support\ResponsiveImageHelper::renderBanner($catAllBanner, $catAllBannerMob, ['alt' => 'Banner ' . $category->tr('name'), 'lazy' => true, 'style' => 'width: 100%; display: block;']) !!}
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
            
            // ======== ĐOẠN CODE THÊM MỚI ========
            // Tắt viền xanh (has-value) và khép hộp (active) của div bọc ngoài
            const filterItem = document.getElementById('filter-' + groupName);
            if (filterItem) {
                filterItem.classList.remove('has-value', 'active');
            }
            // ====================================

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
            if (cb) cb.checked = true;
        }

        // Logic Phân trang (Load More) CÓ TÍCH HỢP BỘ LỌC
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
    <meta itemprop="image" content="/upload/{{ $category->image_cate }}" />
    <!-- Og Image -->
    <meta property="og:image:secure_url" content="/upload/{{ $category->image_cate }}" />
    <meta property="og:image:type" content="image/png" />
    <meta property="og:image:width" content="1200" />
    <meta property="og:image:height" content="627" />
    <meta property="og:image:alt" content="{{ $catSeoTitle }}" />
    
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
