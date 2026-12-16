@extends('templates.laptop.master')
@section('content')

    <div class="nav-menu-background2"></div>
    <main class="main-content">
        <div class="container">
            <nav class="breadcrumb" aria-label="breadcrumb">
                <a href="{{ locale_url('/') }}">{{ ui('common.home', 'Trang chủ') }}</a>
                <span class="separator">›</span>
                <a href="/phu-kien">Phụ kiện</a>
                <span class="separator">›</span>
                <a class="unactive">{{ $category->name }}</a>
            </nav>

            
            <div class="top-dashboard-section mb-2">
                <div class="row custom-row-gap">
                    @if(str_contains($category->name, 'Laptop'))
                    <div class="col-lg-6 col-md-12">
                        <div class="th-dashboard-box border-box-radius" id="voucher-dashboard-section">
                            <div class="box-header">
                                <h3 class="box-title">Mã tặng bạn</h3>
                                <a href="javascript:void(0)" class="clear-history" onclick="hideDashboardSection('voucher-dashboard-section')" title="Ẩn phần này">
                                    <i class="fas fa-times"></i> Ẩn
                                </a>
                            </div>
                            <div class="th-voucher-list">
                                <div class="th-voucher-card">
                                    <div class="voucher-left">
                                        <img src="/templates/laptopre/assets/images/logo-thanh-huong.png" alt="icon" onerror="this.src='https://cdn-icons-png.flaticon.com/512/2091/2091665.png'">
                                    </div>
                                    <div class="voucher-right">
                                        <div class="voucher-info">
                                            <h4>GIẢM 300.000đ cho sinh viên</h4>
                                            <p>Ngày hội Voucher ưu đãi sập sàn</p>
                                        </div>
                                        <button class="btn-voucher saved">Đã lưu</button>
                                    </div>
                                </div>
                                <div class="th-voucher-card">
                                    <div class="voucher-left">
                                        <img src="/templates/laptopre/assets/images/logo-thanh-huong.png" alt="icon" onerror="this.src='https://cdn-icons-png.flaticon.com/512/2091/2091665.png'">
                                    </div>
                                    <div class="voucher-right">
                                        <div class="voucher-info">
                                            <h4>Hỗ trợ 300.000đ tiền lãi</h4>
                                            <p>Áp dụng sản phẩm mới</p>
                                        </div>
                                        <button class="btn-voucher saved">Đã lưu</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif
                    @if(session()->has('view_products') && count(session()->get('view_products')) > 0)
                    <div class="col-lg-6 col-md-12 mt-3 mt-lg-0">
                        <div class="viewed-products-section border-box-radius" id="daxem">
                            <div class="viewed-header-compact">
                                <h3 class="v-title">Sản phẩm đã xem</h3>
                                <a href="javascript:void(0)" class="v-clear-history" onclick="clearViewedHistory('all')">Xóa lịch sử</a>
                            </div>
                            
                            <div class="viewed-products-slider compact-slider">
                                @foreach(session()->get('view_products') as $product)
                                @continue(!is_object($product) || ($product instanceof \__PHP_Incomplete_Class) || empty($product->slug) || empty($product->type))
                                <div class="v-product-card-compact">
                                    <div class="v-card-inner">
                                        <a href="{{ route('laptop.laptop.detail', ['type' => $product->type, 'detail' => $product->slug]) }}" class="v-product-link-compact">
                                            <div class="v-product-img-compact">
                                                <img src="/upload/{{ $product->picture }}" alt="{{ $product->name }}">
                                            </div>
                                            <div class="v-product-info-compact">
                                                <h4 class="v-product-name-compact">{{ $product->name }}</h4>
                                                <div class="v-price-new-compact">{{ number_format($product->min_price, 0, ',', '.') }}đ</div>
                                            </div>
                                        </a>
                                        <button class="v-btn-remove" title="Xóa khỏi lịch sử" onclick="clearViewedHistory({{ $product->id }}, this)">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    @endif

                    <script>
                        function clearViewedHistory(id = 'all', btnElement = null) {
                            let $slider = $('.compact-slider');

                            // BƯỚC 1: XỬ LÝ GIAO DIỆN (UI) TRƯỚC CHO MƯỢT
                            if (id === 'all') {
                                $('#daxem').fadeOut(300);
                            } else {
                                if (btnElement) {
                                    // Xóa từng item khi đang dùng Slick Slider
                                    if ($slider.hasClass('slick-initialized')) {
                                        let totalSlides = $slider.slick('getSlick').slideCount;

                                        if (totalSlides <= 1) {
                                            $('#daxem').fadeOut(300); // Nếu chỉ còn 1 cái thì ẩn luôn cả khối
                                        } else {
                                            // Tìm index của slide chứa nút xóa và gọi hàm slickRemove
                                            let slideIndex = $(btnElement).closest('.slick-slide').attr('data-slick-index');
                                            $slider.slick('slickRemove', parseInt(slideIndex));
                                        }
                                    } else {
                                        // Xóa chay nếu slick chưa khởi tạo hoặc bị lỗi
                                        $(btnElement).closest('.v-product-card-compact').fadeOut(300, function() {
                                            $(this).remove();
                                        });
                                    }
                                }
                            }

                            // BƯỚC 2: GỬI AJAX NGẦM LÊN SERVER ĐỂ ĐỒNG BỘ SESSION
                            let requestData = {};
                            if (id !== 'all') {
                                requestData.id = id;
                            }

                            $.ajax({
                                url: '/laptopre/xoa-lich-su', // Đảm bảo đúng route của bác thiết lập bên Laravel
                                type: 'GET', 
                                data: requestData,
                                success: function (res) {
                                    console.log("Đồng bộ xóa lịch sử server thành công!");
                                },
                                error: function (err) {
                                    console.log("Có lỗi xảy ra trên server khi xóa lịch sử", err);
                                }
                            });
                        }

                        // Kích hoạt Slider cho Sản phẩm đã xem
                        document.addEventListener('DOMContentLoaded', function() {
                        if ($('.compact-slider').length > 0) {
                            // Đảm bảo chỉ gọi slick khi nó chưa được gọi
                            $('.compact-slider').not('.slick-initialized').slick({
                                slidesToShow: 2,       // Hiện đúng 2 sản phẩm
                                slidesToScroll: 1,     // Vuốt mỗi lần 1 cái
                                autoplay: false,       
                                arrows: true,          
                                dots: false,           
                                infinite: false,       // Hết sản phẩm thì tắt vòng lặp
                                // Bỏ thẻ <i> đi vì CSS đã tự động vẽ icon rồi
                                prevArrow: '<button type="button" class="slick-prev"></button>',
                                nextArrow: '<button type="button" class="slick-next"></button>',
                                responsive: [
                                    {
                                        breakpoint: 768,
                                        settings: {
                                            slidesToShow: 1.2, // Mobile cho lòi ra 1 khúc để khách biết vuốt
                                            arrows: false
                                        }
                                    }
                                ]
                            });
                        }
                        });
                    </script>
                </div>


                @include('laptop.partials._category_banner_slot', [
                    'bannerPage'   => 'accessory',
                    'scopes'       => ['accessory', 'accessory_category'],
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
                            <i class="fas fa-filter mr-1"></i> Lọc
                        </button>

                        @if($brands && $brands->count())
                            @foreach($brands as $brand)
                                @php $isActive = $category->slug == $brand->slug ? 'active' : ''; @endphp
                                
                                <a href="{{ '/phu-kien-'.$brand->slug }}" 
                                class="tgdd-chip filter-brand-chip {{ $isActive }} text-decoration-none" 
                                data-value="{{ $brand->slug }}">
                                
                                    @if($brand->image)
                                        <img src="/upload/{{ $brand->image }}" alt="{{ $brand->name }}">
                                        {{ $brand->name }}
                                    @else
                                        {{ $brand->name }}
                                    @endif
                                    
                                </a>
                            @endforeach
                        @endif

                        @if(str_contains($category->name, 'Laptop'))
                        <a href="{{ locale_url('/laptop-gaming') }}" class="tgdd-chip filter-brand-chip th-chip-gaming text-decoration-none" title="Laptop Gaming">
                            <img src="/templates/laptopre/assets/images/brand-logos/laptop-gaming.png" alt="Laptop Gaming" decoding="async">
                        </a>
                        
                        <a href="/laptop-ai" class="tgdd-chip text-decoration-none" style="color: #333; font-weight: 500;">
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
                        </a>
                        @endif
                    </div>

                    @if(!empty($category->list_laptop_html))
                        <div class="chon-laptop-theo-nhu-cau mb-2">{!! $category->list_laptop_html !!}</div>
                    @endif

                    <div class="tgdd-sort-row">
                        <span class="tgdd-sort-title d-none d-md-inline-block">Sắp xếp theo:</span>
                        
                        @php $currentSort = request()->get('sap-xep-theo'); @endphp
                        
                        <label class="tgdd-sort-btn filter-sort-chip {{ $currentSort == 'noi-bat' ? 'active' : '' }}">
                            <input type="radio" class="d-none" name="sap-xep-theo" value="noi-bat" {{ $currentSort == 'noi-bat' ? 'checked' : '' }} 
                                onclick="handleChipClick(this, 'sap-xep-theo', 'Nổi bật', 'filter-sort-chip', null)"> Nổi bật
                        </label>
                        <i class="ellipse"></i>
                        <label class="tgdd-sort-btn filter-sort-chip {{ $currentSort == 'ban-chay' ? 'active' : '' }}">
                            <input type="radio" class="d-none" name="sap-xep-theo" value="ban-chay" {{ $currentSort == 'ban-chay' ? 'checked' : '' }} 
                                onclick="handleChipClick(this, 'sap-xep-theo', 'Bán chạy', 'filter-sort-chip', null)"> Bán chạy
                        </label>
                        <i class="ellipse"></i>
                        <label class="tgdd-sort-btn filter-sort-chip {{ $currentSort == 'giam-gia' ? 'active' : '' }}">
                            <input type="radio" class="d-none" name="sap-xep-theo" value="giam-gia" {{ $currentSort == 'giam-gia' ? 'checked' : '' }} 
                                onclick="handleChipClick(this, 'sap-xep-theo', 'Giảm giá', 'filter-sort-chip', null)"> Giảm giá
                        </label>
                        <i class="ellipse"></i>
                        <label class="tgdd-sort-btn filter-sort-chip {{ $currentSort == 'moi' ? 'active' : '' }}">
                            <input type="radio" class="d-none" name="sap-xep-theo" value="moi" {{ $currentSort == 'moi' ? 'checked' : '' }} 
                                onclick="handleChipClick(this, 'sap-xep-theo', 'Mới', 'filter-sort-chip', null)"> Mới
                        </label>
                        <i class="ellipse"></i>

                        <div class="tgdd-dropdown-wrapper" onclick="togglePopup(event, 'popup-gia')">
                            <span id="label-gia" class="tgdd-sort-text {{ in_array($currentSort, ['gia-thap', 'gia-cao']) ? 'active' : '' }}">Giá <i class="fas fa-caret-down ml-1"></i></span>
                            <div id="popup-gia" class="simple-popup">

                                <label class="filter-sort-popup-chip {{ $currentSort == 'gia-thap' ? 'active' : '' }}">
                                    <input type="radio" class="d-none" name="sap-xep-theo" value="gia-thap" {{ $currentSort == 'gia-thap' ? 'checked' : '' }} 
                                        onclick="handleChipClick(this, 'sap-xep-theo', 'Giá thấp đến cao', null, 'popup-gia'); closeAllPopups();"> Giá thấp đến cao
                                </label>
                                <label class="filter-sort-popup-chip {{ $currentSort == 'gia-cao' ? 'active' : '' }}">
                                    <input type="radio" class="d-none" name="sap-xep-theo" value="gia-cao" {{ $currentSort == 'gia-cao' ? 'checked' : '' }} 
                                        onclick="handleChipClick(this, 'sap-xep-theo', 'Giá cao xuống thấp', null, 'popup-gia'); closeAllPopups();"> Giá cao xuống thấp
                                </label>
                            </div>
                        </div>

                        @if($needs && $needs->child->count())
                        <div class="tgdd-dropdown-wrapper" onclick="togglePopup(event, 'popup-nhu-cau')">
                            <span id="label-nhu-cau" class="tgdd-sort-text {{ request()->has('nhu-cau') ? 'active' : '' }}">Nhu cầu <i class="fas fa-caret-down ml-1"></i></span>
                            <div id="popup-nhu-cau" class="simple-popup">
                                @foreach($needs->child as $need)
                                    @php $isActive = request()->get('nhu-cau') == $need->slug_value ? 'active' : ''; @endphp
                                    <label class="filter-need-popup-chip {{ $isActive }}">
                                        <input type="radio" class="d-none" name="nhu-cau" value="{{ $need->slug_value }}" {{ $isActive ? 'checked' : '' }} 
                                            onclick="handleChipClick(this, 'nhu-cau', '{{ $need->value }}', null, 'popup-nhu-cau'); closeAllPopups();"> 
                                        {{ $need->value }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        @endif
                        
                    </div>
                </div>

                <div class="modal fade" id="filterModal" tabindex="-1" role="dialog" aria-hidden="true">
                    <div class="modal-dialog custom-modal-wide modal-dialog-centered" role="document">
                        <div class="modal-content">
                            <div class="modal-header bg-light">
                                <h5 class="modal-title font-weight-bold text-primary">Tất cả bộ lọc</h5>
                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                            
                            <div class="modal-body p-4 no-overflow">
                                
                                <div id="active-filters-area" class="active-filters mb-4 pb-3" style="display: none; border-bottom: 2px dashed #eee;">
                                    <span class="font-weight-bold mr-2 text-primary" style="font-size: 14px;">Đang lọc:</span>
                                    <div id="filter-tags" class="filter-tags d-inline-flex flex-wrap" style="gap: 8px;"></div>
                                    <button type="button" class="btn btn-sm text-danger p-0 ml-2" onclick="clearAllFilters()" style="font-size: 13px;"><u>Xóa tất cả</u></button>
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
                                                        {{ $param->name }}: {{ $matchedChild->value }}
                                                    @else
                                                        {{ $param->name }}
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
                                                                    onchange="applyFilter('{{ $param->slug_name }}', '{{ $child->value }}');">
                                                                
                                                                @if($isLocked && $isChecked == 'checked')
                                                                    <input type="hidden" name="{{ $param->slug_name }}" value="{{ $child->slug_value }}">
                                                                @endif
                                                                
                                                                <span>{{ $child->value }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                    
                                                    <div class="filter-action">
                                                        @if($isLocked)
                                                            <button type="button" class="btn-cancel" style="visibility: hidden;">Bỏ chọn</button>
                                                            <button type="button" class="btn-apply" onclick="closeAllFilters()">Đóng</button>
                                                        @else
                                                            <button type="button" class="btn-cancel" onclick="clearFilter('{{ $param->slug_name }}', 'filter-{{ $param->slug_name }}')">Bỏ chọn</button>
                                                            <button type="button" class="btn-apply" data-dismiss="modal" onclick="closeAllFilters()">Xem kết quả</button>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            <div class="category-products-wrapper bg-white border-box-radius mb-3 p-3 p-md-4 shadow-sm">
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

                    <div class="view-more-container mt-4 pt-3 d-flex justify-content-center" id="pagination-container">
                        @php 
                            $limit = 16; // Số sản phẩm load mỗi lần
                            $remaining = $count_products - $limit; 
                        @endphp
                        
                        @if($remaining > 0)
                            <button type="button" class="btn-load-more" id="btn-load-more" onclick="loadMore(2)">
                                Xem thêm <span id="remaining-count">{{ $remaining }}</span> sản phẩm <i class="fas fa-caret-down ml-2"></i>
                            </button>
                        @endif
                    </div>

                @else
                    <div class="empty-state-container text-center py-5">
                        <img src="{{ asset('templates/laptopre/assets/images/noti-search.png') }}" alt="Không tìm thấy sản phẩm" class="mb-4 mx-auto d-block" style="max-width: 130px; opacity: 0.85;">
                        <h3 class="empty-title mb-2" style="font-size: 20px; font-weight: 700; color: #0159a0;">{{ ui('product.no_matching_title', 'Rất tiếc, không tìm thấy sản phẩm phù hợp!') }}</h3>
                        <p class="empty-desc text-muted mb-4" style="font-size: 15px;">Chúng tôi không tìm thấy thiết bị nào khớp với các tiêu chí lọc của bạn. Vui lòng thử lại.</p>
                        
                        <button type="button" class="btn btn-outline-primary px-4 py-2 font-weight-bold" style="border-radius: 8px;" onclick="clearAllFilters()">
                            <i class="fas fa-undo-alt mr-2"></i> {{ ui('product.clear_all_filters', 'Xóa tất cả bộ lọc') }}
                        </button>
                    </div>
                @endif
            </div>
            @include('laptop.partials._category_bottom_banner')

            <div class="features-section border-box-radius">
                    <div class="features-grid">
                        <div class="feature-item">
                            <div class="feature-icon">
                                <img src="/templates/laptopre/assets/images/thuonghieu.png" alt="Icon">
                            </div>
                            <div class="feature-text">
                                <p class="feature-title">{{ ui('product.trust_brand_title', 'Thương hiệu đảm bảo') }}</p>
                                <p class="feature-desc">{{ ui('product.trust_brand_desc', 'Nhập khẩu, bảo hành chính hãng') }}</p>
                            </div>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon">
                                <img src="/templates/laptopre/assets/images/doi-tra.png" alt="Icon">
                            </div>
                            <div class="feature-text">
                                <p class="feature-title">{{ ui('product.trust_return_title', 'Đổi trả dễ dàng') }}</p>
                                <p class="feature-desc">{{ ui('product.trust_return_desc', 'Theo chính sách đổi trả tại Thanh Hương') }}</p>
                            </div>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon">
                                <img src="/templates/laptopre/assets/images/giao-hang.png" alt="Icon">
                            </div>
                            <div class="feature-text">
                                <p class="feature-title">{{ ui('product.trust_shipping_title', 'Giao hàng miễn phí') }}</p>
                                <p class="feature-desc">{{ ui('product.trust_shipping_desc', 'Trên toàn quốc') }}</p>
                            </div>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon">
                                <img src="/templates/laptopre/assets/images/chat-luong.png" alt="Icon">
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
            
            // --- A. Xử lý Sticky Header & Phá rào cản Overflow ---
            const stickyFilter = document.querySelector('.tgdd-filter-container');
            const mobileHeader = document.querySelector('.nav-menumobiletablet') || document.querySelector('.nav-top') || document.querySelector('header');

            function initStickyFilter() {
                if (stickyFilter) {
                    // Thuật toán phá ngục: Đi ngược lên các thẻ cha, gỡ bỏ overflow:hidden để Sticky hoạt động và Popup không bị cắt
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
            setTimeout(initStickyFilter, 500); // Chạy lại dự phòng khi load ảnh xong

            // --- B. Đóng Dropdown / Popup khi click ra ngoài ---
            document.addEventListener('click', function(event) {
                // Đóng popup trắng (Giá, Nhu cầu)
                if (!event.target.closest('.tgdd-dropdown-wrapper')) {
                    closeAllPopups();
                }
                // Đóng dropdown trong Modal cũ (nếu có click ra ngoài)
                if (!event.target.closest('.filter-item')) {
                    document.querySelectorAll('.filter-item').forEach(item => item.classList.remove('active'));
                }
            });

            // --- C. Khởi tạo dữ liệu từ Form (Bắt lại trạng thái trên URL) ---
            document.querySelectorAll('#filter-form input[type="radio"]').forEach(function(radio) {
                if (radio.checked && radio.value !== '' && radio.value !== 'tat-ca') {
                    const groupName = radio.getAttribute('name');
                    const parentLabel = radio.closest('label');
                    const textValue = parentLabel ? parentLabel.textContent.trim() : radio.value;
                    
                    // Đưa vào mảng dữ liệu ngầm
                    selectedFilters[groupName] = textValue;
                    
                    // Khôi phục Label cho Popup Trắng (Giá, Nhu Cầu)
                    const popup = radio.closest('.simple-popup');
                    if (popup) {
                        if (popup.id === 'popup-gia') {
                            document.getElementById('label-gia').innerHTML = textValue + ' <i class="fas fa-caret-down ml-1"></i>';
                            document.getElementById('label-gia').classList.add('active');
                        } else if (popup.id === 'popup-nhu-cau') {
                            document.getElementById('label-nhu-cau').innerHTML = 'Nhu cầu: ' + textValue + ' <i class="fas fa-caret-down ml-1"></i>';
                            document.getElementById('label-nhu-cau').classList.add('active');
                        }
                    }
                }
            });

            // In thẻ Tag ra màn hình lần đầu
            renderActiveFilters();
        });


        // =====================================================================
        // 3. XỬ LÝ GIAO DIỆN (UI) BÊN NGOÀI: POPUP & NÚT BẤM (TOGGLE)
        // =====================================================================
        
        // Đóng/Mở Popup trắng (Giá, Nhu cầu)
        function togglePopup(event, popupId) {
            event.stopPropagation();
            const popup = document.getElementById(popupId);
            const isShowing = popup.classList.contains('show');
            
            closeAllPopups(); // Đóng các popup khác
            
            if (!isShowing) {
                popup.classList.add('show');
            }
        }

        function closeAllPopups() {
            document.querySelectorAll('.simple-popup').forEach(p => p.classList.remove('show'));
        }

        // Reset lại chữ gốc của Popup khi bị hủy chọn
        function resetPopupLabel(popupId) {
            if (popupId === 'popup-gia') {
                const labelGia = document.getElementById('label-gia');
                if (labelGia) {
                    labelGia.innerHTML = @json(ui('product.price_label', 'Giá')) + ' <i class="fas fa-caret-down ml-1"></i>';
                    labelGia.classList.remove('active');
                }
            } else if (popupId === 'popup-nhu-cau') {
                const labelNhuCau = document.getElementById('label-nhu-cau');
                if (labelNhuCau) {
                    labelNhuCau.innerHTML = 'Nhu cầu <i class="fas fa-caret-down ml-1"></i>';
                    labelNhuCau.classList.remove('active');
                }
            }
        }

        // TỔNG TRẠM: Xử lý click chọn/hủy chọn vào các Chip bên ngoài (Hãng, Nổi bật, Giá...)
        function handleChipClick(input, groupName, textValue, groupClass, popupId) {
            const label = input.closest('label');
            const isAlreadyActive = label.classList.contains('active');

            if (isAlreadyActive) {
                // Tình huống 1: BẤM LẦN 2 ĐỂ HỦY (Deactive)
                setTimeout(() => {
                    input.checked = false; 
                    label.classList.remove('active');
                    removeFilter(groupName); // Xóa khỏi mảng và Render lại
                    if (popupId) resetPopupLabel(popupId);
                }, 10); // Dùng setTimeout để ép quyền của trình duyệt
                
            } else {
                // Tình huống 2: BẤM LẦN 1 ĐỂ CHỌN (Active)
                
                // Tắt active của các thằng cùng nhóm
                if (groupClass) {
                    document.querySelectorAll('.' + groupClass).forEach(el => el.classList.remove('active'));
                }
                if (popupId) {
                    document.getElementById(popupId).querySelectorAll('label').forEach(el => el.classList.remove('active'));
                }

                // Bật active cho chính nó
                label.classList.add('active');
                applyFilter(groupName, textValue); // Thêm vào mảng

                // Đổi chữ Popup
                if (popupId === 'popup-gia') {
                    document.getElementById('label-gia').innerHTML = textValue + ' <i class="fas fa-caret-down ml-1"></i>';
                    document.getElementById('label-gia').classList.add('active');
                    // Tắt các nút Nổi bật, Bán chạy
                    document.querySelectorAll('.filter-sort-chip').forEach(el => el.classList.remove('active'));
                    
                } else if (popupId === 'popup-nhu-cau') {
                    document.getElementById('label-nhu-cau').innerHTML = 'Nhu cầu: ' + textValue + ' <i class="fas fa-caret-down ml-1"></i>';
                    document.getElementById('label-nhu-cau').classList.add('active');
                }

                // Nếu click vô Nổi bật, Bán chạy... thì phải khôi phục lại chữ "Giá"
                if (groupName === 'sap-xep-theo' && popupId !== 'popup-gia') {
                    resetPopupLabel('popup-gia');
                    const popupGia = document.getElementById('popup-gia');
                    if(popupGia) popupGia.querySelectorAll('label').forEach(el => el.classList.remove('active'));
                }
            }
        }


        // =====================================================================
        // 4. LOGIC XỬ LÝ DỮ LIỆU & THẺ TAGS CHUNG
        // =====================================================================
        
        // Mở Dropdown cũ trong Modal (Nếu bác còn dùng)
        function toggleFilter(filterId) {
            const currentItem = document.getElementById(filterId);
            if(!currentItem) return;
            const isActive = currentItem.classList.contains('active');
            document.querySelectorAll('.filter-item').forEach(item => item.classList.remove('active'));
            if (!isActive) currentItem.classList.add('active');
        }

        // Thêm vào mảng dữ liệu ngầm
        function applyFilter(groupName, value) {
            selectedFilters[groupName] = value;
            renderActiveFilters(); 
        }

        // Xóa 1 tiêu chí bất kỳ
        function removeFilter(groupName) {
            const radioInputs = document.querySelectorAll(`input[name="${groupName}"]`);
            
            // Check xem có bị disabled (khóa cứng) không
            let isLocked = false;
            radioInputs.forEach(r => { if(r.checked && r.disabled) isLocked = true; });
            if (isLocked) return;

            delete selectedFilters[groupName];
            
            radioInputs.forEach(radio => {
                if(!radio.disabled) {
                    radio.checked = false;
                    // Tắt đèn xanh Label bọc ngoài
                    const label = radio.closest('label');
                    if(label) label.classList.remove('active');
                }
            });
            
            // Khôi phục chữ Popup bên ngoài
            if (groupName === 'sap-xep-theo') resetPopupLabel('popup-gia');
            if (groupName === 'nhu-cau') resetPopupLabel('popup-nhu-cau');

            renderActiveFilters(); 
        }

        function clearFilter(groupName, filterId) {
            removeFilter(groupName); 
            const filterEl = document.getElementById(filterId);
            if(filterEl) filterEl.classList.remove('active'); 
        }

        // Xóa tất cả tiêu chí
        function clearAllFilters() {
            document.querySelectorAll('#filter-form input[type="radio"]').forEach(radio => {
                if (!radio.disabled && radio.checked) {
                    radio.checked = false;
                    const groupName = radio.getAttribute('name');
                    delete selectedFilters[groupName]; 
                    
                    const label = radio.closest('label');
                    if(label) label.classList.remove('active');
                }
            });

            resetPopupLabel('popup-gia');
            resetPopupLabel('popup-nhu-cau');
            renderActiveFilters();
        }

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
                        let tagStyle = (key === 'sap-xep-theo') ? 'background:#e3f2fd; color:#0159a0; border-color:#90caf9;' : 'background:#fff; color:#333; padding:4px 10px; border-radius:4px; font-size:12px; border:1px solid #ddd; margin-right:5px; white-space: nowrap;';
                        let labelText = (key === 'sap-xep-theo') ? `<i class="fas fa-sort-amount-down mr-1"></i> Sắp xếp: ` : '';
                        let closeIconStyle = (key === 'sap-xep-theo') ? 'color:#0159a0;' : 'color:#dc3545;'; // Đỏ cho tag thường, xanh cho tag sắp xếp
                        
                        tagHTML = `<span class="tag" style="${tagStyle}">
                                    ${labelText}${selectedFilters[key]} <i class="fas fa-times ml-2" onclick="removeFilter('${key}'); event.stopPropagation();" style="cursor:pointer; ${closeIconStyle}"></i>
                                </span>`;
                    }
                    tagsContainer.insertAdjacentHTML('beforeend', tagHTML);
                });
            }
        }


        // =====================================================================
        // 5. SUBMIT CHUYỂN TRANG
        // =====================================================================
        function closeAllFilters() {
            // Đóng các popup đang mở
            closeAllPopups();
            document.querySelectorAll('.filter-item').forEach(item => item.classList.remove('active'));

            const form = document.getElementById('filter-form');
            if (!form) return;

            const formData = new FormData(form);
            const params = new URLSearchParams();

            for (const [key, value] of formData.entries()) {
                if (value && value !== 'tat-ca') { 
                    params.append(key, value);
                }
            }

            const queryString = params.toString();
            // Lấy đúng url hiện tại (VD: /laptop hoặc /laptop-cu) để build query
            const baseUrl = window.location.pathname; 
            
            window.location.href = baseUrl + (queryString ? '?' + queryString : '');
        }


        // =====================================================================
        // 6. KHỞI TẠO SLIDER & BANNER
        // =====================================================================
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
        // Tiện ích check ô radio thủ công
        function checkedRadio(id) {
            var cb = document.getElementById(id);
            if (cb) cb.checked = true;
        }

        // Logic Phân trang (Load More)
        function getPaginate(page, parameter, type) {
            let btnContainer = $('.view-more-container');
            let btn = btnContainer.find('.btn-load-more');
            let originalText = btn.html();

            // Hiệu ứng loading
            btn.html('<i class="fas fa-spinner fa-spin mr-2"></i> Đang tải sản phẩm...');
            btn.prop('disabled', true);

            $.ajax({
                url: "{{ route('laptop.ajax.category_laptop_paginate') }}",
                type: 'GET',
                cache: false,
                data: {
                    page: page,
                    parameter: parameter,
                    type: type
                },
                success: function(response) {
                    if (response.success) {
                        // Chèn sản phẩm mới vào danh sách
                        $('#related-products').append(response.html);

                        if (response.remaining > 0) {
                            let newBtn = $(`<button class="btn-load-more">Xem thêm ${response.remaining} sản phẩm <i class="fas fa-caret-down ml-2"></i></button>`);
                            
                            newBtn.on('click', function() {
                                getPaginate(response.next_page, parameter, type);
                            });

                            btnContainer.html(newBtn);
                        } else {
                            btnContainer.remove(); // Hết hàng thì xóa nút
                        }
                    }
                },
                error: function() {
                    console.log("Có lỗi kết nối máy chủ");
                    btn.html(originalText);
                    btn.prop('disabled', false);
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
    @endphp
    <title>{{ $catSeoTitle }}</title>
    <meta name="keywords" content="{{ $catSeoName }}" />
    <meta name="news_keywords" content="{{ $catSeoName }}" />
    <meta name="description" content="{{ $catSeoDesc }}"/>
    <meta property="og:title" content="{{ $catSeoTitle }}" />
    <meta property="og:description" content="{{ $catSeoDesc }}" />
    <meta property="og:image" content="/upload/{{ $category->image_cate }}" />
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
    
    <link rel="stylesheet" href="/templates/laptopre/assets/css/base.css?v={{ filemtime(public_path('templates/laptopre/assets/css/base.css')) }}">
    <link rel="stylesheet" href="/templates/laptopre/assets/css/category.css?v={{ filemtime(public_path('templates/laptopre/assets/css/category.css')) }}">
    <link rel="stylesheet" href="/templates/laptopre/assets/css/slide.css">

    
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
