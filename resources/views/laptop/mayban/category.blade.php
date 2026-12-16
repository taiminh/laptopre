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
                    'bannerPage'   => 'pc_category',
                    'scopes'       => ['pc_category'],
                    'categorySlug' => $category->slug ?? '',
                ])
            </div>
            <script>
                window.addEventListener('DOMContentLoaded', function(){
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
                    'gpu'                => 'fas fa-hdd',
                    'o-cung'            => 'fas fa-bolt',
                    'dong-may'           => 'fas fa-layer-group',
                ];

                $lockedValues = [];
                if (isset($type_laptop)) $lockedValues[] = $type_laptop;
            @endphp
            @if(isset($brands) && $brands->count() > 0)
            <div class="pc-cat-wrapper">
                <h3 class="pc-cat-title"><i class="fas fa-desktop"></i> {{ ui('product.pc_categories', 'Danh mục Máy Bàn') }}</h3>
                <div class="pc-cat-list">
                    
                    @foreach($brands as $brand)
                        @php
                        // 1. Logic tạo đường dẫn chuẩn
                        $expectedPath = isset($brand->type) && !str_starts_with($brand->slug_value, $brand->type . '-') 
                            ? $brand->type . '-' . $brand->slug_value 
                            : $brand->slug_value;

                        $href = '/' . $expectedPath; 
                        if (isset($urlSuffix)) {
                            $href .= $urlSuffix;
                        }

                        // 2. CHECK ACTIVE BẰNG STR_CONTAINS
                        // Kiểm tra xem đường dẫn hiện tại có chứa cái $expectedPath này không
                        $isActive = str_contains(request()->path(), $expectedPath) ? 'active' : '';

                        // 3. Xử lý Icon linh hoạt
                        $iconClass = 'fas fa-desktop'; 
                        $bName = mb_strtolower($brand->value, 'UTF-8');
                        
                        if (str_contains($bName, 'đồng bộ')) { $iconClass = 'fas fa-desktop'; }
                        elseif (str_contains($bName, 'lắp ráp')) { $iconClass = 'fas fa-microchip'; }
                        elseif (str_contains($bName, 'all in one') || str_contains($bName, 'aio')) { $iconClass = 'fas fa-tv'; }
                        elseif (str_contains($bName, 'workstation')) { $iconClass = 'fas fa-layer-group'; }
                        elseif (str_contains($bName, 'server') || str_contains($bName, 'máy chủ')) { $iconClass = 'fas fa-server'; }
                        elseif (str_contains($bName, 'mini pc') || str_contains($bName, 'nuc')) { $iconClass = 'fas fa-hdd'; }
                    @endphp
                        
                        @if($isActive == 'active')
                            <input type="hidden" name="{{ $brand->slug_name }}" value="{{ $brand->slug_value }}">
                        @endif
                        
                        <a href="{{ $href }}" class="pc-cat-item {{ $isActive }}" data-value="{{ $brand->slug_value }}">
                            <div class="pc-cat-icon">
                                @if($brand->icon && $brand->icon != 'category/no-image.png')
                                    <img loading="lazy" src="/upload/{{ $brand->icon }}" alt="{{ $brand->value }}">
                                @else
                                    <i class="{{ $iconClass }}"></i>
                                @endif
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
                        @foreach ($parameters as $param)
                            @if ($param->display && $param->child->count() && $param->slug_name == 'muc-gia')
                                <div class="filter-item-box filter-item" id="filter-{{ $param->slug_name }}">
                                    <div class="radio-grid-box inline-radio-price">
                                        @foreach ($param->child as $child)
                                            @php
                                                $isPreSelected = in_array($child->slug_value, $categoryParamSlugs ?? []);
                                                $isChecked = $isPreSelected ? 'checked' : '';
                                            @endphp
                                            <label class="{{ $isChecked ? 'active' : '' }}">
                                                <input type="radio" class="d-none" name="{{ $param->slug_name }}" value="{{ $child->slug_value }}" {{ $isChecked }}
                                                    onclick="handleModalFilterChange(this, '{{ $param->slug_name }}', '{{ $child->value }}', 'filter-{{ $param->slug_name }}'); applyAndViewResults();">
                                                <span>{{ $child->tr('value') }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>

                <div class="filter-row">
                    <div class="filter-label">{{ ui('product.filter_by_criteria', 'Chọn theo tiêu chí:') }}</div>
                    <div class="filter-items-container dropdown-container-flex">
                        @foreach ($parameters as $param)
                            @if ($param->display && $param->child->count() && $param->slug_name != 'hang-san-xuat' && $param->slug_name != 'nhu-cau' && $param->slug_name != 'muc-gia'
                             && $param->slug_name != 'pc-dong-bo' && $param->slug_name != 'pc-lap-rap' && $param->slug_name != 'pc-all-in-one' && $param->slug_name != 'mini-pc-nuc'
                              && $param->slug_name != 'pc-workstation' && $param->slug_name != 'may-chu-server' && $param->slug_name != 'may-tinh-ban')
                                @php
                                    $hasActiveChild = false;
                                    foreach($param->child as $c) {
                                        if(in_array($c->slug_value, $categoryParamSlugs ?? [])) { $hasActiveChild = true; break; }
                                    }
                                    $itemClass = $hasActiveChild ? 'filter-item-box has-value' : 'filter-item-box';
                                    
                                    // Lấy Icon từ mảng $filterIcons (Đã có sẵn ở trên file của bác)
                                    $iconHtml = isset($filterIcons[$param->slug_name]) ? '<i class="'.$filterIcons[$param->slug_name].' mr-1 text-muted"></i>' : '';
                                @endphp

                                <div class="{{ $itemClass }} filter-item" id="filter-{{ $param->slug_name }}">
                                    <button type="button" class="btn-filter-box" onclick="toggleFilter('filter-{{ $param->slug_name }}')">
                                        {!! $iconHtml !!} {{ $param->tr('name') }} <i class="fas fa-caret-down ml-1" style="font-size: 11px; color:#888;"></i>
                                    </button>
                                    
                                    <div class="filter-dropdown-box">
                                        <div class="radio-grid-box">
                                            @foreach ($param->child as $child)
                                                @php
                                                    $isPreSelected = in_array($child->slug_value, $categoryParamSlugs ?? []);
                                                    $isChecked = $isPreSelected ? 'checked' : '';
                                                @endphp
                                                <label class="{{ $isChecked ? 'active' : '' }}">
                                                    <input type="radio" class="d-none" name="{{ $param->slug_name }}" value="{{ $child->slug_value }}" {{ $isChecked }}
                                                        onclick="handleModalFilterChange(this, '{{ $param->slug_name }}', '{{ $child->value }}', 'filter-{{ $param->slug_name }}');">
                                                    <span>{{ $child->tr('value') }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                        <div class="text-center mt-3 pt-2 border-top">
                                            <button type="button" class="btn btn-sm btn-primary px-4" onclick="applyAndViewResults()">{{ ui('product.view_results', 'Xem kết quả') }}</button>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>

                @if(str_contains(request()->path(), 'pc-lap-rap'))
                    <div class="filter-row d-block">
                        <div class="filter-label mb-3">
                            Khả năng đáp ứng phần mềm:
                        </div>
                        
                        <div class="app-filter-grid">
                            @php
                                $appParameters = \Illuminate\Support\Facades\Cache::remember('pc_app_params_' . current_locale(), 3600, function () {
                                    return \App\Model\Parameter::withTranslation()
                                        ->where('type', 'may-ban-app')
                                        ->where('parent_id', 0)
                                        ->where('display', 1)
                                        ->with(['child' => function($q) {
                                            $q->orderBy('position', 'asc');
                                            if (function_exists('is_default_locale') && !is_default_locale()) {
                                                $q->withTranslation();
                                            }
                                        }])
                                        ->orderBy('position', 'asc')
                                        ->get();
                                });
                            @endphp
                            
                            @foreach($appParameters as $appParam)
                                @if($appParam->child->count())
                                    <div class="app-group-box" id="app-group-{{ $appParam->slug_name }}">
                                        <div class="app-group-title">
                                            @if($appParam->icon)
                                                <i class="{{ $appParam->icon }} text-muted" style="font-size: 13px;"></i>
                                            @endif
                                            {{ $appParam->name }}
                                        </div>
                                        
                                        <div class="app-icons-list">
                                            @foreach ($appParam->child as $child)
                                                <label class="app-icon-label" title="{{ $child->value }}" style="display: flex; flex-direction: column; align-items: center; margin-bottom: 0; cursor: pointer;">
                                                    <input type="checkbox" class="d-none app-checkbox" name="{{ $child->slug_value }}" value="{{ $child->slug_value }}" 
                                                        onclick="handleChipClick(this, '{{ $child->slug_value }}', '{{ $child->value }}', 'app-icon-label', null)">
                                                    
                                                    <div class="app-icon-img">
                                                        @if($child->icon)
                                                            <img loading="lazy" src="{{ $child->icon }}" alt="{{ $child->value }}">
                                                        @else
                                                            <span class="text-truncate text-muted" style="font-size: 10px; font-weight: bold;">{{ substr($child->value, 0, 3) }}</span>
                                                        @endif
                                                    </div>
                                                    </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
            @if(!str_contains(request()->path(), 'pc-lap-rap'))
            <form method="get" id="filter-form" style="display: contents;">
                
                <div class="tgdd-filter-container border-box-radius p-2">
                        <div class="d-flex flex-wrap align-items-center gap-5px mb-md-2 tgdd-brands-row">

                            <!-- ========================================== -->
                            <!-- 1. ĐOẠN CODE CŨ (ĐÃ BỊ ẨN / COMMENT)         -->
                            <!-- ========================================== -->
                            <!--
                            <label class="tgdd-chip filter-brand-chip mb-0" style="cursor: pointer;">
                                <input type="radio" class="d-none" name="hang-san-xuat" value="lenovo" onclick="handleChipClick(this, 'hang-san-xuat', 'Lenovo', 'filter-brand-chip', null)">
                                <img loading="lazy" src="/upload/category/image-1615282000.png" alt="Lenovo">
                            </label>
                            <label class="tgdd-chip filter-brand-chip mb-0" style="cursor: pointer;">
                                <input type="radio" class="d-none" name="hang-san-xuat" value="asus" onclick="handleChipClick(this, 'hang-san-xuat', 'Asus', 'filter-brand-chip', null)">
                                <img loading="lazy" src="/upload/category/image-1615282033.png" alt="Asus">
                            </label>
                            <label class="tgdd-chip filter-brand-chip mb-0" style="cursor: pointer;">
                                <input type="radio" class="d-none" name="hang-san-xuat" value="hp" onclick="handleChipClick(this, 'hang-san-xuat', 'HP', 'filter-brand-chip', null)">
                                <img loading="lazy" src="/upload/category/image-1615282059.png" alt="Hp">
                            </label>
                            <label class="tgdd-chip filter-brand-chip mb-0" style="cursor: pointer;">
                                <input type="radio" class="d-none" name="hang-san-xuat" value="dell" onclick="handleChipClick(this, 'hang-san-xuat', 'Dell', 'filter-brand-chip', null)">
                                <img loading="lazy" src="/upload/category/logo-16261398511.png" alt="Dell">
                            </label>
                            <label class="tgdd-chip filter-brand-chip mb-0" style="cursor: pointer;">
                                <input type="radio" class="d-none" name="hang-san-xuat" value="msi" onclick="handleChipClick(this, 'hang-san-xuat', 'MSI', 'filter-brand-chip', null)">
                                <img loading="lazy" src="/upload/category/image-1615282073.png" alt="Msi">
                            </label>
                            <label class="tgdd-chip filter-brand-chip mb-0" style="cursor: pointer;">
                                <input type="radio" class="d-none" name="hang-san-xuat" value="apple" onclick="handleChipClick(this, 'hang-san-xuat', 'Apple', 'filter-brand-chip', null)">
                                <img loading="lazy" src="/upload/logo/apple.png" alt="Apple">
                            </label>
                            <label class="tgdd-chip filter-brand-chip mb-0" style="cursor: pointer;">
                                <input type="radio" class="d-none" name="hang-san-xuat" value="gigabyte" onclick="handleChipClick(this, 'hang-san-xuat', 'Gigabyte', 'filter-brand-chip', null)">
                                <img loading="lazy" src="/upload/category/logo-17927278601.png" alt="Gigabyte">
                            </label>
                            -->


                            <!-- ========================================== -->
                            <!-- 2. ĐOẠN CODE MỚI THAY THẾ                   -->
                            <!-- ========================================== -->
                            @php $pcBrandLogos = th_brand_logo_registry(); @endphp
                            <div class="brand-filter-wrapper" style="display: flex; gap: 10px; flex-wrap: wrap;">
    
                                <!-- Lenovo -->
                                <label class="tgdd-chip filter-brand-chip mb-0" data-brand="lenovo" style="cursor: pointer;" onclick="redirectToBrand('-lenovo')">
                                    <input type="radio" class="d-none" name="hang-san-xuat" value="lenovo">
                                    <img decoding="async" src="{{ $pcBrandLogos['lenovo'] ?? '/upload/category/image-1615282000.png' }}" alt="Lenovo">
                                </label>

                                <!-- Asus -->
                                <label class="tgdd-chip filter-brand-chip mb-0" data-brand="asus" style="cursor: pointer;" onclick="redirectToBrand('-asus')">
                                    <input type="radio" class="d-none" name="hang-san-xuat" value="asus">
                                    <img decoding="async" src="{{ $pcBrandLogos['asus'] ?? '/upload/category/image-1615282033.png' }}" alt="Asus">
                                </label>

                                <!-- HP -->
                                <label class="tgdd-chip filter-brand-chip mb-0" data-brand="hp" style="cursor: pointer;" onclick="redirectToBrand('-hp')">
                                    <input type="radio" class="d-none" name="hang-san-xuat" value="hp">
                                    <img decoding="async" src="{{ $pcBrandLogos['hp'] ?? '/upload/category/image-1615282059.png' }}" alt="Hp">
                                </label>

                                <!-- Dell -->
                                <label class="tgdd-chip filter-brand-chip mb-0" data-brand="dell" style="cursor: pointer;" onclick="redirectToBrand('-dell')">
                                    <input type="radio" class="d-none" name="hang-san-xuat" value="dell">
                                    <img decoding="async" src="{{ $pcBrandLogos['dell'] ?? '/upload/category/logo-16261398511.png' }}" alt="Dell">
                                </label>

                                <!-- MSI -->
                                <label class="tgdd-chip filter-brand-chip mb-0" data-brand="msi" style="cursor: pointer;" onclick="redirectToBrand('-msi')">
                                    <input type="radio" class="d-none" name="hang-san-xuat" value="msi">
                                    <img decoding="async" src="{{ $pcBrandLogos['msi'] ?? '/upload/category/image-1615282073.png' }}" alt="Msi">
                                </label>

                                <!-- Apple -->
                                <label class="tgdd-chip filter-brand-chip mb-0" data-brand="apple" style="cursor: pointer;" onclick="redirectToBrand('-apple')">
                                    <input type="radio" class="d-none" name="hang-san-xuat" value="apple">
                                    <img decoding="async" src="{{ $pcBrandLogos['macbook'] ?? '/upload/logo/apple.png' }}" alt="Apple">
                                </label>

                                <!-- Gigabyte -->
                                <label class="tgdd-chip filter-brand-chip mb-0" data-brand="gigabyte" style="cursor: pointer;" onclick="redirectToBrand('-gigabyte')">
                                    <input type="radio" class="d-none" name="hang-san-xuat" value="gigabyte">
                                    <img decoding="async" src="{{ $pcBrandLogos['gigabyte'] ?? '/upload/category/logo-17927278601.png' }}" alt="Gigabyte">
                                </label>

                            </div>

                            <script>
                                const PC_BRANDS = ['lenovo', 'asus', 'hp', 'dell', 'msi', 'apple', 'gigabyte'];

                                function redirectToBrand(brandSuffix) {
                                    // Chuẩn hóa tên hãng (bỏ dấu '-' ở đầu nếu có, VD: '-gigabyte' -> 'gigabyte')
                                    let targetBrand = brandSuffix.replace(/^-+/, '').toLowerCase();
                                    let currentUrl = window.location.pathname.replace(/\/+$/, ''); // Bỏ dấu '/' dư ở cuối

                                    // Kiểm tra xem URL hiện tại đã chứa bất kỳ thương hiệu nào chưa
                                    let hasBrandInUrl = PC_BRANDS.some(function(brand) {
                                        let regex = new RegExp('(-|/)' + brand + '(-|$)', 'i');
                                        return regex.test(currentUrl);
                                    });

                                    // 1. Nếu đang ở trang đã có thương hiệu (VD: /may-ban-pc-hang-gigabyte-brix) hoặc trang gốc /may-ban
                                    // -> Chuyển về trang thương hiệu mặc định: /may-ban-pc-hang-{thuong-hieu}
                                    if (hasBrandInUrl || currentUrl === '/may-ban') {
                                        window.location.href = '/may-ban-pc-hang-' + targetBrand;
                                    } 
                                    // 2. Nếu đang ở trang cha chưa có thương hiệu (VD: /may-ban-pc-dong-bo, /may-ban-pc-all-in-one...)
                                    // -> Giữ nguyên trang cha và nối thêm -{thuong-hieu}
                                    else {
                                        window.location.href = currentUrl + '-' + targetBrand;
                                    }
                                }

                                // Tự động thêm class 'active' cho hãng đang được chọn trên URL
                                document.addEventListener('DOMContentLoaded', function() {
                                    let currentUrl = window.location.pathname.toLowerCase();
                                    PC_BRANDS.forEach(function(brand) {
                                        let regex = new RegExp('(-|/)' + brand + '(-|$)', 'i');
                                        if (regex.test(currentUrl)) {
                                            let chip = document.querySelector('.brand-filter-wrapper .filter-brand-chip[data-brand="' + brand + '"]');
                                            if (chip) {
                                                chip.classList.add('active');
                                                let radio = chip.querySelector('input[type="radio"]');
                                                if (radio) radio.checked = true;
                                            }
                                        }
                                    });
                                });
                            </script>

                        </div>
                        <!--
                        @php
                            $subBrandItems = collect();
                            $currentPath   = strtolower(($new_slug ?? '') . ' ' . request()->path());

                            // Lấy danh sách tất cả ID parameter của Category hiện tại (nếu có)
                            $cateParamIds = (isset($category) && !empty($category->parameter))
                                ? $category->parameter->pluck('id')->toArray()
                                : (!empty($child_parameter) ? [$child_parameter->id] : []);

                            // Xác định chính xác ID nhóm Cha (1196: Mini PC | 1218: PC đồng bộ | 1214: Hãng Gigabyte)
                            $targetParentId = null;

                            if (
                                str_contains($currentPath, 'mini') ||
                                count(array_intersect($cateParamIds, [1196, 1248])) > 0
                            ) {
                                $targetParentId = 1196; // Nhóm Mini PC Gigabyte
                            } elseif (
                                str_contains($currentPath, 'pc-dong-bo') ||
                                count(array_intersect($cateParamIds, [1218, 1249, 1250])) > 0
                            ) {
                                $targetParentId = 1218; // Nhóm PC đồng bộ Gigabyte
                            } elseif (
                                count(array_intersect($cateParamIds, [1214, 1245, 1246, 1247])) > 0
                            ) {
                                $targetParentId = 1214; // Nhóm Hãng sản xuất Gigabyte
                            } elseif (!empty($child_parameter)) {
                                // Dự phòng cho các hãng khác trong tương lai
                                if (!empty($child_parameter->child) && $child_parameter->child->count() > 0) {
                                    $subBrandItems = $child_parameter->child;
                                } elseif (!empty($child_parameter->parent) && !empty($child_parameter->parent->child)) {
                                    $subBrandItems = $child_parameter->parent->child;
                                }
                            }

                            // Lấy danh sách con của đúng nhóm Cha đang truy cập (đã cache)
                            if ($targetParentId && $subBrandItems->isEmpty()) {
                                $subBrandItems = \Illuminate\Support\Facades\Cache::remember('pc_sub_brands_' . $targetParentId . '_' . current_locale(), 3600, function () use ($targetParentId) {
                                    return \App\Model\Parameter::withTranslation()
                                        ->where('parent_id', $targetParentId)
                                        ->where('display', 1)
                                        ->orderBy('position', 'asc')
                                        ->get();
                                });
                            }

                            // Map ảnh cho cả 6 slug_value trong bảng parameters
                            $customChildImages = [
                                'gigabyte-ai-top'           => '/upload/category/image-17942113452.png',
                                'gigabyte-aorus'            => '/upload/category/image-17942113362.png',
                                'gigabyte-brix'             => '/upload/category/image-17942113132.png',
                                'mini-gigabyte-brix'        => '/upload/category/image-17942113132.png',
                                'pc-dong-bo-gigabyte-aorus' => '/upload/category/image-17942113362.png',
                                'pc-dong-bo-gigabyte-ai-top'=> '/upload/category/image-17942113452.png',
                            ];
                        @endphp

                        @if($subBrandItems->count() > 0)
                            <div class="d-flex flex-wrap mb-md-2 tgdd-brands-row mt-3" style="gap: 10px;">
                                @foreach($subBrandItems as $child)
                                    @php
                                        $childSlug = $child->slug_value ?? $child->slug ?? '';
                                        $childName = $child->value ?? $child->name ?? $childSlug;
                                        $imgSrc    = $customChildImages[$childSlug] ?? (!empty($child->image_cate) ? '/upload/' . $child->image_cate : '');

                                        $reqPath = request()->path();
                                        $isBrandActive = !empty($childSlug) && (
                                            (isset($new_slug) && ($new_slug == $childSlug || $new_slug == 'may-ban-' . $childSlug || \Illuminate\Support\Str::endsWith($new_slug, '-' . $childSlug))) ||
                                            $reqPath == 'may-ban-' . $childSlug ||
                                            in_array($child->id, $cateParamIds)
                                        );
                                    @endphp
                                    @if(!empty($childSlug))
                                        <a href="/may-ban-{{ $childSlug }}" class="tgdd-child filter-brand-chip {{ $isBrandActive ? 'brand-active' : '' }} mb-0 text-decoration-none">
                                            @if(!empty($imgSrc))
                                                <span class="tgdd-child-thumb">
                                                    <img loading="lazy" src="{{ $imgSrc }}" alt="{{ $childName }}">
                                                </span>
                                            @endif
                                            <span class="tgdd-child-name">{{ $childName }}</span>
                                        </a>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                        -->
                    @if($needs && $needs->child->count())
                        <div class="d-flex flex-wrap align-items-center gap-5px mb-2 tgdd-needs-row drag-scroll">
                            <span class="tgdd-sort-title d-none d-md-inline-block font-weight-bold mr-2 text-muted" style="font-size: 14px;">{{ ui('product.needs_label', 'Nhu cầu:') }}</span>
                            
                            @php
                                $categoryParamSlugs = isset($category) ? $category->parameter->pluck('slug_value')->toArray() : [];
                                $needIcons = [
                                    'sinh-vien' => 'fas fa-user-graduate',
                                    'content-writer' => 'fas fa-pen-nib',
                                    'lap-trinh' => 'fas fa-code',
                                    'ke-toan' => 'fas fa-calculator',
                                    'may-ao' => 'fas fa-server',
                                    'van-phong-hoc-tap' => 'fas fa-briefcase',
                                    'ban-hang' => 'fas fa-store',
                                    'thiet-ke-do-hoa' => 'fas fa-palette',
                                    'live-stream' => 'fas fa-video',
                                    'hoc-sinh' => 'fas fa-shopping-bag',
                                    'doanh-nhan' => 'fas fa-user-tie',
                                    'workstation' => 'fas fa-building',
                                    'may-chu-server' => 'fas fa-rocket',
                                    'bien-tap-video' => 'fas fa-film',
                                    'nha-quan-tri-mang' => 'fas fa-network-wired',
                                    'dien-dien-tu-dong' => 'fas fa-microchip',
                                    'choi-game' => 'fas fa-gamepad',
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
                                
                                <label class="filter-need-chip {{ $isActive }}" style="cursor: pointer;">
                                    <input type="radio" class="d-none" name="nhu-cau" value="{{ $need->slug_value }}" {{ $isChecked }} 
                                        onclick="handleChipClick(this, 'nhu-cau', '{{ $need->value }}', 'filter-need-chip', null)"> 
                                    <i class="{{ $iconClass }} mr-1"></i> {{ $need->tr('value') }}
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
            @endif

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
    $pcListingConfig = [
        'ajaxUrl'       => locale_url(route('laptop.page.pc_filter', [], false)),
        'categorySlug'  => $new_slug ?? '',
        'basePrefix'    => 'may-ban-',
        'page'          => max(1, (int) request('page', 1)),
        'initialCounts' => $optionCounts ?? [],
        'loadingText'   => ui('common.loading', 'Đang tải...'),
        'viewMoreText'  => ui('common.view_more', 'Xem thêm'),
        'unitText'      => ui('product.products_unit', 'sản phẩm'),
    ];
@endphp
<script>
window.__PC_LISTING__ = {!! json_encode($pcListingConfig, JSON_UNESCAPED_UNICODE) !!};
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
