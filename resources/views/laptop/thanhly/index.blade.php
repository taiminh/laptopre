@extends('templates.laptop.master')
@section('content')
    <div class="nav-menu-background2"></div>
    <main class="main-content">
        <div class="container">
            <nav class="breadcrumb" aria-label="breadcrumb">
                <a href="{{ locale_url('/') }}">{{ ui('common.home', 'Trang chủ') }}</a>
                <span class="separator">›</span>
                <a class="unactive">{{ ui('header.clearance', 'Hàng thanh lý') }}</a>
            </nav>

            
            <div class="top-dashboard-section mb-2">

                @include('laptop.partials._category_banner_slot', [
                    'bannerPage' => 'clearance',
                    'scopes'     => ['clearance'],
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
                    'gpu'                => 'fas fa-hdd',
                    'o-cung'             => 'fas fa-bolt',
                    'dong-may'           => 'fas fa-layer-group',
                ];

                $lockedValues = [];
                if (isset($type_laptop)) $lockedValues[] = $type_laptop;
            @endphp
            
            <div class="filter-criteria-wrapper">
                <div id="active-filters-area" class="filter-row active-row" style="display: none;">
                    <div class="filter-label text-primary">{{ ui('product.selected_filters', 'Đang chọn:') }}</div>
                    <div class="filter-items-container align-items-center">
                        <div id="filter-tags" class="d-inline-flex flex-wrap" style="gap: 8px;"></div>
                        <button type="button" class="btn btn-sm text-danger p-0 ml-2 font-weight-bold" onclick="clearAllFilters()" style="font-size: 13px;"><u>{{ ui('product.clear_all', 'Xóa tất cả') }}</u></button>
                    </div>
                </div>

                <div class="filter-row">
                    <div class="filter-label">Khoảng giá đồng hồ:</div>
                    <div class="filter-items-container">
                        <div class="filter-item-box filter-item" id="filter-muc-gia">
                            <div class="radio-grid-box inline-radio-price">
                                
                                <label class="">
                                    <input type="radio" class="d-none" name="muc-gia" value="duoi-500-nghin"
                                        onclick="handleModalFilterChange(this, 'muc-gia', 'Dưới 500.000đ', 'filter-muc-gia'); applyAndViewResults();">
                                    <span>Dưới 500k</span>
                                </label>

                                <label class="">
                                    <input type="radio" class="d-none" name="muc-gia" value="tu-500-1-trieu"
                                        onclick="handleModalFilterChange(this, 'muc-gia', '500đ - 1 Triệu', 'filter-muc-gia'); applyAndViewResults();">
                                    <span>500k - 1 Triệu</span>
                                </label>

                                <label class="">
                                    <input type="radio" class="d-none" name="muc-gia" value="tu-1-3-trieu"
                                        onclick="handleModalFilterChange(this, 'muc-gia', '1 - 3 Triệu', 'filter-muc-gia'); applyAndViewResults();">
                                    <span>1 - 3 Triệu</span>
                                </label>

                                <label class="">
                                    <input type="radio" class="d-none" name="muc-gia" value="tu-3-5-trieu"
                                        onclick="handleModalFilterChange(this, 'muc-gia', '3 - 5 Triệu', 'filter-muc-gia'); applyAndViewResults();">
                                    <span>3 - 5 Triệu</span>
                                </label>

                                <label class="">
                                    <input type="radio" class="d-none" name="muc-gia" value="tu-5-10-trieu"
                                        onclick="handleModalFilterChange(this, 'muc-gia', '5 - 10 Triệu', 'filter-muc-gia'); applyAndViewResults();">
                                    <span>5 - 10 Triệu</span>
                                </label>

                                <label class="">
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
            </form>

            <div class="category-products-wrapper bg-white border-box-radius mb-3 p-md-4 shadow-sm">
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
            <div class="category-seo-wrapper border-box-radius mb-3 shadow-sm bg-white p-3 p-md-4">
                <div class="seo-content-preview th-apple-prose" id="seo-source-content">
                    <h2>Xả Kho Thanh Lý RAM, SSD Laptop &amp; PC – Hàng Chính Hãng Mới &amp; Cũ Giá Cực Sốc</h2>
                    
                    <p>Máy tính chậm chạp, khởi động lâu, mở nhiều tab Chrome là treo đơ máy? Đã đến lúc bạn cần nâng cấp hệ thống! <strong>Thanh Hương Technology</strong> hiện đang triển khai đợt thanh lý cực lớn các dòng RAM và ổ cứng SSD với mức giá "sập sàn", đáp ứng mọi nhu cầu từ làm việc văn phòng, học tập cho đến thiết kế đồ họa và chơi game nặng.</p>

                    <figure class="seo-image-figure">
                        <figcaption><i class="fas fa-microchip" aria-hidden="true"></i> Nâng cấp RAM và SSD giúp máy tính tăng tốc vượt trội</figcaption>
                    </figure>

                    <h2>1. Đa Dạng Chuẩn Loại – Có Sẵn Hàng Mới 100% &amp; Hàng Tháo Máy</h2>
                    <p>Dù bạn đang dùng laptop đời cũ hay PC thế hệ mới nhất, kho linh kiện của chúng tôi đều có sẵn các mã tương thích tuyệt đối:</p>
                    <ul>
                        <li><strong>Bộ nhớ RAM:</strong> Đầy đủ các chuẩn <em>DDR3, DDR3L, DDR4, và DDR5</em> dùng cho cả Laptop (SODIMM) và PC (UDIMM). Dung lượng sẵn có từ 4GB, 8GB, 16GB đến 32GB với tốc độ bus đa dạng (1600MHz, 2400MHz, 2666MHz, 3200MHz, 4800MHz...).</li>
                        <li><strong>Ổ cứng SSD:</strong> Từ chuẩn 2.5 inch SATA III quốc dân dễ dàng nâng cấp cho máy cũ, cho đến các dòng M.2 SATA, M.2 NVMe PCIe Gen 3x4, Gen 4x4 siêu tốc. Dung lượng xả kho cực kỳ phong phú: 120GB, 128GB, 256GB, 512GB lên tới 1TB.</li>
                    </ul>

                    <h2>2. Tại Sao Nên Mua RAM, SSD Thanh Lý Tại Thanh Hương?</h2>
                    <ul>
                        <li><strong>Chất lượng tuyệt đối:</strong> Hàng mới (New Box) bảo hành chính hãng lên đến 36 tháng. Hàng cũ (Like New, tháo máy) đều là sản phẩm từ các thương hiệu lớn như <em>Samsung, Kingston, Crucial, WD, Micron, Hynix...</em> Sức khỏe ổ cứng (Health) luôn được test kỹ thuật, đảm bảo mức Excellent (Good 100%).</li>
                        <li><strong>Giá siêu tiết kiệm:</strong> Mua linh kiện thanh lý, hàng bóc máy giúp bạn tiết kiệm từ <strong>30% - 50% chi phí</strong> so với mua mới, trong khi hiệu năng cải thiện hệ thống là tương đương.</li>
                        <li><strong>Bao test, 1 đổi 1 nhanh chóng:</strong> Chế độ bảo hành lỗi 1 đổi 1 minh bạch, uy tín giúp bạn hoàn toàn yên tâm sử dụng dài lâu.</li>
                        <li><strong>Hỗ trợ lắp đặt MIỄN PHÍ:</strong> Khi mua trực tiếp tại cửa hàng, kỹ thuật viên sẽ hỗ trợ kiểm tra độ tương thích, lắp ráp và hỗ trợ cài đặt hệ điều hành (nếu nâng cấp SSD) hoàn toàn miễn phí.</li>
                    </ul>

                    <h2>3. Dấu Hiệu Cảnh Báo Bạn Cần Nâng Cấp Ngay</h2>
                    <p>Đừng để phần cứng cũ kỹ làm giảm hiệu suất công việc của bạn. Hãy nâng cấp ngay nếu máy tính có các triệu chứng sau:</p>
                    <ul>
                        <li>Khởi động Windows mất hơn 1 phút, load ứng dụng rất chậm (Triệu chứng của ổ cứng HDD cũ -> Cần lên SSD).</li>
                        <li>Thường xuyên bị đơ máy, văng ứng dụng, báo lỗi "Out of memory" khi mở nhiều file Excel hoặc nhiều tab trình duyệt (Thiếu RAM -> Cần cắm thêm RAM).</li>
                        <li>Máy chạy giật lag khi dùng các phần mềm đồ họa như Photoshop, Premiere hay khi chơi game.</li>
                    </ul>
                    <p>Hãy liên hệ ngay với bộ phận CSKH hoặc ghé trực tiếp showroom của Thanh Hương Technology để rinh về những thanh RAM, ổ cứng SSD chất lượng với mức giá xả kho rẻ nhất thị trường ngay hôm nay!</p>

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
                                <i class="fas fa-book-open mr-2"></i> Thông tin chi tiết: Linh Kiện RAM, SSD Thanh Lý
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
        'productType'   => 'hang-thanh-ly',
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
@endsection
@section('header')
    <title>Thanh lý RAM, SSD Laptop & PC giá rẻ, bảo hành uy tín | Thanh Hương Technology</title>
    <meta name="keywords" content="thanh lý ram, thanh lý ssd, ram laptop cũ giá rẻ, ổ cứng ssd thanh lý, ram bóc máy, nâng cấp ram ssd, Thanh Hương Technology" />
    <meta name="news_keywords" content="thanh lý ram, thanh lý ssd, ram laptop cũ giá rẻ, ổ cứng ssd thanh lý, ram bóc máy, nâng cấp ram ssd, Thanh Hương Technology" />
    <meta name="description" content="Chuyên xả kho, thanh lý RAM và ổ cứng SSD cho Laptop, PC giá cực sốc. Hàng chính hãng, chuẩn tháo máy, sức khỏe tốt, bảo hành lỗi 1 đổi 1, hỗ trợ lắp đặt miễn phí tại Thanh Hương Technology."/>
    
    <meta property="og:title" content="Thanh lý RAM, SSD Laptop & PC giá cực sốc, bao test lắp đặt" />
    <meta property="og:description" content="Chuyên xả kho, thanh lý RAM và ổ cứng SSD cho Laptop, PC giá cực sốc. Hàng chính hãng, chuẩn tháo máy, sức khỏe tốt, bảo hành lỗi 1 đổi 1, hỗ trợ lắp đặt miễn phí." />
    <!-- Bạn nhớ đổi đường dẫn ảnh dưới đây thành link ảnh thực tế trên server của bạn -->
    <meta property="og:image" content="{{ url('/upload/images/thanh-ly-ram-ssd.jpg') }}" />
    <meta property="og:url" itemprop="url" content="{{ url()->current() }}">
    <meta property="og:type" content="website" />
    
    <meta itemprop="name" content="Thanh Hương Technology" />
    <meta itemprop="description" content="Chuyên xả kho, thanh lý RAM và ổ cứng SSD cho Laptop, PC giá cực sốc. Hàng chính hãng, chuẩn tháo máy, sức khỏe tốt, bảo hành lỗi 1 đổi 1, hỗ trợ lắp đặt miễn phí tại Thanh Hương Technology." />
    <meta itemprop="image" content="{{ url('/upload/images/thanh-ly-ram-ssd.jpg') }}" />
    
    <!-- Og Image -->
    <meta property="og:image:secure_url" content="{{ url('/upload/images/thanh-ly-ram-ssd.jpg') }}" />
    <meta property="og:image:type" content="image/jpeg" />
    <meta property="og:image:width" content="1200" />
    <meta property="og:image:height" content="627" />   
    <meta property="og:image:alt" content="Thanh lý RAM, SSD Laptop & PC giá rẻ, bảo hành uy tín | Thanh Hương Technology" />
    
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
      "name": "Ram, SSD thanh lý",
      "item": "{{ url()->current() }}"
    }
  ]
}
</script>

    
@endsection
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
