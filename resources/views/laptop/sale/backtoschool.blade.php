@extends('templates.laptop.master')
@section('header')
    <title>Back to School - Lên Đời Tech Dễ Dàng Tại Thanh Hương</title>
    <meta name="description" content="Chương trình Back To School siêu giảm giá tại Thanh Hương Laptop. Ưu đãi khủng cho học sinh, sinh viên." />
    <meta property="og:title" content="Back to School - Lên Đời Tech Dễ Dàng Tại Thanh Hương" />
    <meta property="og:image" content="{{ url('/templates/laptopre/assets/images/bts/background-back-to-school.png') }}" />
    <meta property="og:url" itemprop="url" content="{{ url()->current() }}">
	<meta property="og:locale" content="vi_VN" />
	<meta property="og:type" content="website" />

    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="dns-prefetch" href="https://cdnjs.cloudflare.com">
    <link rel="dns-prefetch" href="https://maxcdn.bootstrapcdn.com">
    <link rel="dns-prefetch" href="https://ajax.googleapis.com">

    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    {{-- jQuery & Bootstrap JS đã nạp ở layout --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.2/css/all.min.css" media="print" onload="this.media='all'">

    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/backtoschool.css') }}">
    <style>
        .flash-sale-container { font-family: Arial, Helvetica, sans-serif; color: #333; line-height: 1.5; max-width: 1200px; margin: 0 auto; background-color: #fff; border-radius: 8px; }
        .fw-bold { font-weight: bold; }
        .img-responsive, .img-fluid { max-width: 100%; height: auto; border-radius: 8px; display: block; margin: 0 auto; }
        .text-highlight { color: #0056b3; }
        .fs-section { padding: 15px 0; border-bottom: 1px dashed #ddd; }
        .fs-section:last-child { border-bottom: none; }
        .fs-section-title { font-size: 22px; color: #004085; text-transform: uppercase; font-weight: bold; margin-bottom: 15px; border-bottom: 2px solid #004085; display: inline-block; padding-bottom: 5px; }
        .fs-block { margin-bottom: 15px; }
        .fs-block-title { font-size: 17px; color: #c0392b; font-weight: bold; margin-bottom: 10px; background-color: #fdf2f0; padding: 4px 8px; border-left: 4px solid #c0392b; }
        .fs-promo-subtitle { font-size: 15px; font-weight: bold; color: #333; margin-bottom: 5px; }
        .fs-list-item, .fs-promo-item, .fs-condition-item { position: relative; padding-left: 15px; margin-bottom: 6px; margin-top: 0; }
        .fs-list-item::before, .fs-promo-item::before, .fs-condition-item::before { content: "•"; position: absolute; left: 0; top: 0; color: #555; font-weight: bold; }
        .fs-promo-item { padding-top: 4px; padding-bottom: 4px; border-bottom: 1px solid #f5f5f5; }
        .fs-gift-item { position: relative; padding-left: 25px; margin-bottom: 8px; margin-top: 0; }
        .fs-gift-item::before { content: "🎁"; position: absolute; left: 0; top: 0; }
        .fs-conditions-wrapper { background-color: #f8f9fa; border-radius: 5px; border: 1px solid #e9ecef; padding: 10px 10px 10px 15px; }
        .fs-conditions-wrapper .fs-condition-item { margin-bottom: 8px; }
        .promo-highlight-box { background-color: #fff3cd; border: 1px solid #ffeeba; border-radius: 5px; color: #856404; font-size: 15px; text-align: center; padding: 8px; }
        .fs-note-box { background-color: #e2e3e5; border-left: 4px solid #6c757d; border-radius: 4px; padding: 10px; }
        .fs-example-box { background-color: #e8f4f8; padding: 15px; border-radius: 8px; border: 1px dashed #0056b3; }
        .fs-time-highlight { font-size: 16px; background-color: #ffe8a1; padding: 6px 12px; display: inline-block; border-radius: 5px; font-weight: bold; }
        .fs-doc-requirement { font-style: italic; color: #555; background: #f1f1f1; padding: 8px; border-radius: 4px; }
        .fs-table-responsive { overflow-x: auto; margin-bottom: 10px; }
        .fs-table { width: 100%; border-collapse: collapse; background-color: #fff; }
        .fs-table th { background-color: #0056b3; color: #fff; text-align: center; font-weight: bold;}
        .fs-table td, .fs-table th { padding: 8px 10px; border: 1px solid #dee2e6; }
        .fs-table tr:nth-child(even) { background-color: #f9f9f9; }
        .fs-table .fs-bg-highlight { background-color: #ffeeba; }
        .fs-table .fs-text-large { font-size: 1.1rem; }
        .fs-contact-box { border-radius: 8px; padding: 15px; }
        .fs-contact-title { color: #ffd700; margin-top: 0; margin-bottom: 12px; font-size: 18px;}
        .fs-contact-list { display: flex; flex-wrap: wrap; margin: 0; padding: 0; }
        .fs-contact-list p { margin-top: 0; margin-bottom: 8px; }
        .fs-phone { color: #ffd700; font-size: 1.1rem; }
        .fs-note-sm { font-size: 0.9em; color: #666; font-style: italic;}
        .modal-body h2{ margin: 0px; }
        .mh-spec-item-hz span{ margin-left: 5px; }
        .footer{ background: #f4faff; }
        .b2s-spinner { text-align: center; padding: 40px 0; width: 100%; grid-column: 1/-1;}
        @keyframes proFadeInUp {
            from { opacity: 0; transform: translateY(15px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .pro-anim-item {
            animation: proFadeInUp 0.45s cubic-bezier(0.25, 0.46, 0.45, 0.94) forwards !important;
        }
    </style>
@stop

@section('content')
<h1 class="sr-only">Back to School - Ưu đãi Laptop Sinh Viên Học Sinh Thanh Hương Technology</h1>

<div class="b2s-wrapper">

    <div class="b2s-hero-wrap">
        <div class="b2s-hero-bg"></div>
        <div class="b2s-hero-content">
            <img src="/templates/laptopre/assets/images/bts/banner-pc.jpg" class="b2s-hero-pc" alt="PC Banner" fetchpriority="high">
            <img src="/templates/laptopre/assets/images/bts/banner-mobile.jpg" class="b2s-hero-mb" alt="Mobile Banner" fetchpriority="high">
        </div>
    </div>

    <div class="container">
        <div class="b2s-score-check">
            <div class="b2s-score-banner">
                <picture>
                    <source media="(max-width: 768px)" srcset="/templates/laptopre/assets/images/bts/chuong-trinh-mobile.png">
                    <img src="/templates/laptopre/assets/images/bts/chuong-trinh.png" alt="Đổi điểm thi nhận voucher đến 3 triệu" class="b2s-score-banner-bg" loading="lazy">
                </picture>
                <button type="button" class="b2s-score-rules-link" data-toggle="modal" data-target="#b2sTermsModal"><i class="fas fa-file-alt"></i> Thể Lệ TSV</button>
                <button type="button" class="b2s-score-rules-link-hssv" data-toggle="modal" data-target="#hssvTermsModal"><i class="fas fa-file-alt"></i> Thể Lệ HSSV</button>
            </div>
            <div class="b2s-score-form">
                <div class="b2s-score-form-inner">
                    <label for="b2sSbdInput" class="b2s-score-form-label"><i class="fas fa-id-card mr-1"></i> Đổi điểm nhận ưu đãi lên đến 3 triệu đồng.</label>
                    <input type="text" id="b2sSbdInput" class="b2s-score-input" placeholder="Nhập số báo danh của bạn" inputmode="numeric" autocomplete="off">
                    <button type="button" id="b2sSbdBtn" class="b2s-score-submit"><i class="fas fa-gift mr-1"></i> Đổi Điểm Ngay</button>
                </div>
            </div>
        </div>

        <div class="b2s-urgency-bar">
            <div class="b2s-urgency-left">
                <i class="fas fa-bolt"></i>
                <div>
                    <strong style="font-size: 14px; color: #fff; text-transform: uppercase;">
                        Đã có <span style="color: #efb043; font-size: 18px; font-weight: 900;">3.140</span> bạn tham gia đổi điểm và <span style="color: #efb043; font-size: 18px; font-weight: 900;">22</span> bạn xuất sắc nhận voucher 3 triệu
                    </strong>
                    <span>Áp dụng đến hết 31.10.2026</span>
                </div>
            </div>
            <div class="b2s-countdown" id="b2sCountdown">
                <div class="b2s-countdown-item" data-unit="d">00</div><span class="b2s-countdown-sep">:</span>
                <div class="b2s-countdown-item" data-unit="h">00</div><span class="b2s-countdown-sep">:</span>
                <div class="b2s-countdown-item" data-unit="m">00</div><span class="b2s-countdown-sep">:</span>
                <div class="b2s-countdown-item" data-unit="s">00</div>
            </div>
            <span class="d-none" id="flashsale-endtime">2026-10-31 23:59:59</span>
        </div>

        <div class="b2s-trust-bar">
            <div class="b2s-trust-item"><i class="fas fa-gift"></i><span>Tặng Balo + Chuột + Lót chuột</span></div>
            <div class="b2s-trust-item"><i class="fas fa-credit-card"></i><span>Trả góp 0% lãi suất</span></div>
            <div class="b2s-trust-item"><i class="fas fa-shield-alt"></i><span>Bảo hành - Đổi trả chính hãng</span></div>
            <div class="b2s-trust-item"><i class="fas fa-shipping-fast"></i><span>Giao hàng toàn quốc</span></div>
        </div>

        <!-- KHỐI HƯỚNG DẪN ĐỔI ĐIỂM (GIAO DIỆN HIỆN ĐẠI) -->
        <div class="b2s-guide-section mt-4 mb-4">
            <!-- Nút gọi Magnific Popup -->
            <a href="/templates/laptopre/assets/images/bts/quy-trinh-b2s.jpg" class="b2s-guide-card b2s-popup-img" title="Hướng dẫn quy trình đổi điểm">
                
                <div class="guide-icon-wrap">
                    <i class="fas fa-gift"></i>
                </div>
                
                <div class="guide-content">
                    <h4 class="guide-title">Hướng dẫn quy trình đổi điểm</h4>
                    <p class="guide-desc">Bấm vào đây để xem chi tiết cách nhận trợ giá lên đến 3 triệu đồng</p>
                </div>
                
                <div class="guide-action">
                    <span>Xem chi tiết</span> <i class="fas fa-arrow-right"></i>
                </div>
                
                <!-- Hiệu ứng tia sáng lướt qua (CSS) -->
                <div class="shine-effect"></div>
            </a>
        </div>

        <!-- ======================= KHỐI VĂN PHÒNG ======================= -->
        <div class="b2s-promo-section theme-flashsale b2s-ajax-section" id="sec-vanphong" data-section="vanphong">
            <a class="b2s-promo-banner" target="_blank" href="/laptop?nhucau=van-phong">
                <picture>
                    <source media="(max-width: 768px)" srcset="/templates/laptopre/assets/images/bts/banner-1.jpg">
                    <img src="/templates/laptopre/assets/images/bts/banner-1.jpg" alt="Banner Laptop Văn Phòng" loading="lazy" decoding="async">
                </picture>
            </a>
            <div class="b2s-promo-body">
                <div class="b2s-inner-box">
                    <div class="b2s-deco-line"></div>
                    <div class="b2s-filter-group sale-brand-pills">
                        <span class="b2s-filter-label">Hãng:</span>
                        <button type="button" class="b2s-filter-btn sale-brand-pill active" data-brand="all">Tất cả</button>
                        @foreach($brand_laptop as $brand)
                            @php $b2sLogo = th_brand_chip_logo($brand, $brand_laptop); @endphp
                            <button type="button" class="b2s-filter-btn sale-brand-pill" data-brand="{{ \Illuminate\Support\Str::slug($brand->slug) }}">
                                <img loading="lazy" src="{{ $b2sLogo ?: ($brand->image_logo ? '/upload/' . $brand->image_logo : '') }}" alt="{{ $brand->slug }}">
                            </button>
                        @endforeach
                    </div>
                    <div class="b2s-filter-group mt-2 mb-3">
                        <span class="b2s-filter-label">Sắp xếp:</span>
                        <button type="button" class="b2s-filter-btn b2s-sort-btn" data-sort="price-asc"><i class="fas fa-sort-amount-up-alt"></i> Giá thấp đến cao</button>
                        <button type="button" class="b2s-filter-btn b2s-sort-btn" data-sort="price-desc"><i class="fas fa-sort-amount-down"></i> Giá cao xuống thấp</button>
                    </div>
                    <div class="b2s-product-grid js-grid-pure">
                        <!-- AJAX SẼ LOAD VÀO ĐÂY -->
                        <div class="b2s-spinner"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i><p class="mt-2 text-muted">Đang tải sản phẩm...</p></div>
                    </div>
                    <div class="b2s-view-all" style="display:none;">
                        <button type="button" class="b2s-view-all-btn">Xem Thêm Sản Phẩm <i class="fas fa-chevron-down ml-2"></i></button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ======================= KHỐI GAMING ======================= -->
        <div class="b2s-promo-section theme-pink b2s-ajax-section" id="sec-gaming" data-section="gaming">
            <a class="b2s-promo-banner" target="_blank" href="/laptop-gaming">
                <picture>
                    <source media="(max-width: 768px)" srcset="/templates/laptopre/assets/images/bts/banner-2.jpg">
                    <img src="/templates/laptopre/assets/images/bts/banner-2.jpg" alt="Banner Laptop Gaming" loading="lazy" decoding="async">
                </picture>
            </a>
            <div class="b2s-promo-body">
                <div class="b2s-inner-box">
                    <div class="b2s-deco-line"></div>
                    <div class="b2s-filter-group sale-brand-pills">
                        <span class="b2s-filter-label">Hãng:</span>
                        <button type="button" class="b2s-filter-btn sale-brand-pill active" data-brand="all">Tất cả</button>
                        @foreach($brand_laptop as $brand)
                            @php $b2sLogo = th_brand_chip_logo($brand, $brand_laptop); @endphp
                            <button type="button" class="b2s-filter-btn sale-brand-pill" data-brand="{{ \Illuminate\Support\Str::slug($brand->slug) }}"><img loading="lazy" src="{{ $b2sLogo ?: ($brand->image_logo ? '/upload/' . $brand->image_logo : '') }}" alt="{{ $brand->slug }}"></button>
                        @endforeach
                    </div>
                    <div class="b2s-filter-group mt-2 mb-3">
                        <span class="b2s-filter-label">Sắp xếp:</span>
                        <button type="button" class="b2s-filter-btn b2s-sort-btn" data-sort="price-asc"><i class="fas fa-sort-amount-up-alt"></i> Giá thấp đến cao</button>
                        <button type="button" class="b2s-filter-btn b2s-sort-btn" data-sort="price-desc"><i class="fas fa-sort-amount-down"></i> Giá cao xuống thấp</button>
                    </div>
                    <div class="b2s-product-grid js-grid-pure">
                        <div class="b2s-spinner"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i><p class="mt-2 text-muted">Đang tải sản phẩm...</p></div>
                    </div>
                    <div class="b2s-view-all" style="display:none;">
                        <button type="button" class="b2s-view-all-btn">Xem Thêm Sản Phẩm <i class="fas fa-chevron-down ml-2"></i></button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ======================= KHỐI AI ======================= -->
        <div class="b2s-promo-section theme-purple b2s-ajax-section" id="sec-ai" data-section="ai">
            <a class="b2s-promo-banner" target="_blank" href="/laptop-gaming">
                <picture>
                    <source media="(max-width: 768px)" srcset="/templates/laptopre/assets/images/bts/banner-3.jpg">
                    <img src="/templates/laptopre/assets/images/bts/banner-3.jpg" alt="Banner Laptop AI" loading="lazy" decoding="async">
                </picture>
            </a>
            <div class="b2s-promo-body">
                <div class="b2s-inner-box">
                    <div class="b2s-deco-line"></div>
                    <div class="b2s-filter-group sale-brand-pills">
                        <span class="b2s-filter-label">Hãng:</span>
                        <button type="button" class="b2s-filter-btn sale-brand-pill active" data-brand="all">Tất cả</button>
                        @foreach($brand_laptop as $brand)
                            @php $b2sLogo = th_brand_chip_logo($brand, $brand_laptop); @endphp
                            <button type="button" class="b2s-filter-btn sale-brand-pill" data-brand="{{ \Illuminate\Support\Str::slug($brand->slug) }}"><img loading="lazy" src="{{ $b2sLogo ?: ($brand->image_logo ? '/upload/' . $brand->image_logo : '') }}" alt="{{ $brand->slug }}"></button>
                        @endforeach
                    </div>
                    <div class="b2s-filter-group mt-2 mb-3">
                        <span class="b2s-filter-label">Sắp xếp:</span>
                        <button type="button" class="b2s-filter-btn b2s-sort-btn" data-sort="price-asc"><i class="fas fa-sort-amount-up-alt"></i> Giá thấp đến cao</button>
                        <button type="button" class="b2s-filter-btn b2s-sort-btn" data-sort="price-desc"><i class="fas fa-sort-amount-down"></i> Giá cao xuống thấp</button>
                    </div>
                    <div class="b2s-product-grid js-grid-pure">
                        <div class="b2s-spinner"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i><p class="mt-2 text-muted">Đang tải sản phẩm...</p></div>
                    </div>
                    <div class="b2s-view-all" style="display:none;">
                        <button type="button" class="b2s-view-all-btn">Xem Thêm Sản Phẩm <i class="fas fa-chevron-down ml-2"></i></button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ======================= KHỐI WORKSTATION ======================= -->
        <div class="b2s-promo-section theme-pink b2s-ajax-section" id="sec-workstation" data-section="workstation">
            <a class="b2s-promo-banner" target="_blank" href="/laptop-ai">
                <picture>
                    <source media="(max-width: 768px)" srcset="/templates/laptopre/assets/images/bts/banner-4.jpg">
                    <img src="/templates/laptopre/assets/images/bts/banner-4.jpg" alt="Banner Laptop Workstation" loading="lazy" decoding="async">
                </picture>
            </a>
            <div class="b2s-promo-body">
                <div class="b2s-inner-box">
                    <div class="b2s-deco-line"></div>
                    <div class="b2s-filter-group sale-brand-pills">
                        <span class="b2s-filter-label">Hãng:</span>
                        <button type="button" class="b2s-filter-btn sale-brand-pill active" data-brand="all">Tất cả</button>
                        @foreach($brand_laptop as $brand)
                            @php $b2sLogo = th_brand_chip_logo($brand, $brand_laptop); @endphp
                            <button type="button" class="b2s-filter-btn sale-brand-pill" data-brand="{{ \Illuminate\Support\Str::slug($brand->slug) }}"><img loading="lazy" src="{{ $b2sLogo ?: ($brand->image_logo ? '/upload/' . $brand->image_logo : '') }}" alt="{{ $brand->slug }}"></button>
                        @endforeach
                    </div>
                    <div class="b2s-filter-group mt-2 mb-3">
                        <span class="b2s-filter-label">Sắp xếp:</span>
                        <button type="button" class="b2s-filter-btn b2s-sort-btn" data-sort="price-asc"><i class="fas fa-sort-amount-up-alt"></i> Giá thấp đến cao</button>
                        <button type="button" class="b2s-filter-btn b2s-sort-btn" data-sort="price-desc"><i class="fas fa-sort-amount-down"></i> Giá cao xuống thấp</button>
                    </div>
                    <div class="b2s-product-grid js-grid-pure">
                        <div class="b2s-spinner"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i><p class="mt-2 text-muted">Đang tải sản phẩm...</p></div>
                    </div>
                    <div class="b2s-view-all" style="display:none;">
                        <button type="button" class="b2s-view-all-btn">Xem Thêm Sản Phẩm <i class="fas fa-chevron-down ml-2"></i></button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ======================= KHỐI CŨ ======================= -->
        <div class="b2s-promo-section theme-purple b2s-ajax-section" id="sec-laptop-cu" data-section="cu">
            <a class="b2s-promo-banner" target="_blank" href="/laptop-cu">
                <picture>
                    <source media="(max-width: 768px)" srcset="/templates/laptopre/assets/images/bts/banner-5.jpg">
                    <img src="/templates/laptopre/assets/images/bts/banner-5.jpg" alt="Banner Laptop Cũ" loading="lazy" decoding="async">
                </picture>
            </a>
            <div class="b2s-promo-body">
                <div class="b2s-inner-box">
                    <div class="b2s-deco-line"></div>
                    <div class="b2s-filter-group sale-brand-pills">
                        <span class="b2s-filter-label">Hãng:</span>
                        <button type="button" class="b2s-filter-btn sale-brand-pill active" data-brand="all">Tất cả</button>
                        @foreach($brand_laptop as $brand)
                            @php $b2sLogo = th_brand_chip_logo($brand, $brand_laptop); @endphp
                            <button type="button" class="b2s-filter-btn sale-brand-pill" data-brand="{{ \Illuminate\Support\Str::slug($brand->slug) }}"><img loading="lazy" src="{{ $b2sLogo ?: ($brand->image_logo ? '/upload/' . $brand->image_logo : '') }}" alt="{{ $brand->slug }}"></button>
                        @endforeach
                    </div>
                    <div class="b2s-filter-group mt-2 mb-3">
                        <span class="b2s-filter-label">Sắp xếp:</span>
                        <button type="button" class="b2s-filter-btn b2s-sort-btn" data-sort="price-asc"><i class="fas fa-sort-amount-up-alt"></i> Giá thấp đến cao</button>
                        <button type="button" class="b2s-filter-btn b2s-sort-btn" data-sort="price-desc"><i class="fas fa-sort-amount-down"></i> Giá cao xuống thấp</button>
                    </div>
                    <div class="b2s-product-grid js-grid-pure">
                        <div class="b2s-spinner"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i><p class="mt-2 text-muted">Đang tải sản phẩm...</p></div>
                    </div>
                    <div class="b2s-view-all" style="display:none;">
                        <button type="button" class="b2s-view-all-btn">Xem Thêm Sản Phẩm <i class="fas fa-chevron-down ml-2"></i></button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ======================= KHỐI ĐỒNG BỘ ======================= -->
        <div class="b2s-promo-section theme-pink b2s-ajax-section" id="sec-pc-dongbo" data-section="dongbo">
            <a class="b2s-promo-banner" target="_blank" href="/may-ban-pc-dong-bo">
                <picture>
                    <source media="(max-width: 768px)" srcset="/templates/laptopre/assets/images/bts/banner-7.jpg">
                    <img src="/templates/laptopre/assets/images/bts/banner-7.jpg" alt="Banner PC Đồng Bộ" loading="lazy" decoding="async">
                </picture>
            </a>
            <div class="b2s-promo-body">
                <div class="b2s-inner-box">
                    <div class="b2s-deco-line"></div>
                    <div class="b2s-filter-group mt-2 mb-3">
                        <span class="b2s-filter-label">Sắp xếp:</span>
                        <button type="button" class="b2s-filter-btn b2s-sort-btn" data-sort="price-asc"><i class="fas fa-sort-amount-up-alt"></i> Giá thấp đến cao</button>
                        <button type="button" class="b2s-filter-btn b2s-sort-btn" data-sort="price-desc"><i class="fas fa-sort-amount-down"></i> Giá cao xuống thấp</button>
                    </div>
                    <div class="b2s-product-grid js-grid-pure">
                        <div class="b2s-spinner"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i><p class="mt-2 text-muted">Đang tải sản phẩm...</p></div>
                    </div>
                    <div class="b2s-view-all" style="display:none;">
                        <button type="button" class="b2s-view-all-btn">Xem Thêm Sản Phẩm <i class="fas fa-chevron-down ml-2"></i></button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ======================= KHỐI LẮP RÁP ======================= -->
        <div class="b2s-promo-section theme-purple b2s-ajax-section" id="sec-pc-laprap" data-section="laprap">
            <a class="b2s-promo-banner" target="_blank" href="/may-ban-pc-lap-rap">
                <picture>
                    <source media="(max-width: 768px)" srcset="/templates/laptopre/assets/images/bts/banner-8.jpg">
                    <img src="/templates/laptopre/assets/images/bts/banner-8.jpg" alt="Banner PC Lắp Ráp" loading="lazy" decoding="async">
                </picture>
            </a>
            <div class="b2s-promo-body">
                <div class="b2s-inner-box">
                    <div class="b2s-deco-line"></div>
                    <div class="b2s-filter-group mt-2 mb-3">
                        <span class="b2s-filter-label">Sắp xếp:</span>
                        <button type="button" class="b2s-filter-btn b2s-sort-btn" data-sort="price-asc"><i class="fas fa-sort-amount-up-alt"></i> Giá thấp đến cao</button>
                        <button type="button" class="b2s-filter-btn b2s-sort-btn" data-sort="price-desc"><i class="fas fa-sort-amount-down"></i> Giá cao xuống thấp</button>
                    </div>
                    <div class="b2s-product-grid js-grid-pure">
                        <div class="b2s-spinner"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i><p class="mt-2 text-muted">Đang tải sản phẩm...</p></div>
                    </div>
                    <div class="b2s-view-all" style="display:none;">
                        <button type="button" class="b2s-view-all-btn">Xem Thêm Sản Phẩm <i class="fas fa-chevron-down ml-2"></i></button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ======================= KHỐI MÀN HÌNH ======================= -->
        <div class="b2s-promo-section theme-pink b2s-ajax-section" id="sec-screen" data-section="screen">
            <a class="b2s-promo-banner" target="_blank" href="/man-hinh-may-tinh">
                <picture>
                    <source media="(max-width: 768px)" srcset="/templates/laptopre/assets/images/bts/banner-6.jpg">
                    <img src="/templates/laptopre/assets/images/bts/banner-6.jpg" alt="Banner Màn Hình" loading="lazy" decoding="async">
                </picture>
            </a>
            <div class="b2s-promo-body">
                <div class="b2s-inner-box">
                    <div class="b2s-deco-line"></div>
                    <div class="b2s-filter-group mt-2 mb-3">
                        <span class="b2s-filter-label">Sắp xếp:</span>
                        <button type="button" class="b2s-filter-btn b2s-sort-btn" data-sort="price-asc"><i class="fas fa-sort-amount-up-alt"></i> Giá thấp đến cao</button>
                        <button type="button" class="b2s-filter-btn b2s-sort-btn" data-sort="price-desc"><i class="fas fa-sort-amount-down"></i> Giá cao xuống thấp</button>
                    </div>
                    <div class="b2s-product-grid js-grid-pure">
                        <div class="b2s-spinner"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i><p class="mt-2 text-muted">Đang tải sản phẩm...</p></div>
                    </div>
                    <div class="b2s-view-all" style="display:none;">
                        <button type="button" class="b2s-view-all-btn">Xem Thêm Sản Phẩm <i class="fas fa-chevron-down ml-2"></i></button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ======================= KHỐI PHẦN MỀM ======================= -->
        <div class="b2s-promo-section theme-purple b2s-ajax-section" id="sec-phanmem" data-section="phanmem">
            <a class="b2s-promo-banner" target="_blank" href="/phan-mem">
                <picture>
                    <source media="(max-width: 768px)" srcset="/templates/laptopre/assets/images/bts/banner-9.jpg">
                    <img src="/templates/laptopre/assets/images/bts/banner-9.jpg" alt="Banner Phần Mềm" loading="lazy" decoding="async">
                </picture>
            </a>
            <div class="b2s-promo-body">
                <div class="b2s-inner-box">
                    <div class="b2s-deco-line"></div>
                    <div class="b2s-filter-group mt-2 mb-3">
                        <span class="b2s-filter-label">Sắp xếp:</span>
                        <button type="button" class="b2s-filter-btn b2s-sort-btn" data-sort="price-asc"><i class="fas fa-sort-amount-up-alt"></i> Giá thấp đến cao</button>
                        <button type="button" class="b2s-filter-btn b2s-sort-btn" data-sort="price-desc"><i class="fas fa-sort-amount-down"></i> Giá cao xuống thấp</button>
                    </div>
                    <div class="b2s-product-grid js-grid-pure">
                        <div class="b2s-spinner"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i><p class="mt-2 text-muted">Đang tải sản phẩm...</p></div>
                    </div>
                    <div class="b2s-view-all" style="display:none;">
                        <button type="button" class="b2s-view-all-btn">Xem Thêm Sản Phẩm <i class="fas fa-chevron-down ml-2"></i></button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================== -->
        <div class="b2s-cta-buttons b2s-cta-buttons-bottom">
            <a href="tel:0968886363" class="b2s-cta-btn b2s-cta-call">
                <i class="fas fa-phone-alt"></i><span><strong>Còn Phân Vân? Gọi Ngay</strong><small>096.888.63.63 - Được tư vấn cấu hình phù hợp</small></span>
            </a>
            <a href="https://zalo.me/1414521354870825817" target="_blank" class="b2s-cta-btn b2s-cta-zalo">
                <i class="fas fa-comment-dots"></i><span><strong>Chat Zalo Nhận Ưu Đãi</strong><small>Nhân viên phản hồi trong 5 phút</small></span>
            </a>
        </div>

        <div class="b2s-article-box mb-3" id="sec-thele">
            <h3><i class="fas fa-bullhorn text-warning mr-2"></i> Thể Lệ Chương Trình Back To School</h3>
            <p>Chào đón năm học mới rực rỡ, Thanh Hương Technology tung ra hàng ngàn khuyến mãi sập sàn dành riêng cho HSSV. Xem ngay để không bỏ lỡ cơ hội rinh quà tặng hấp dẫn cùng voucher giảm giá trực tiếp vào đơn hàng!</p>
            <button type="button" class="btn-readmore-b2s" data-toggle="modal" data-target="#b2sTermsModal">Xem Chi Tiết Thể Lệ</button>
        </div>
        <div class="mb-3"><a href="/cau-hoi-thuong-gap/doi-cu-lay-moi" target="_blank"><img alt="Đổi cũ lấy mới" loading="lazy" src="/templates/laptopre/assets/images/bts/doi-cu-lay-moi.jpg" width="100%" /></a></div>
        <div class="mt-3"><a href="/cau-hoi-thuong-gap/chinh-sach-dac-quyen-cho-thanh-vien-vip-uu-dai-len-toi-1-300-000-vnd-va-tich-diem-thanh-vien-thanh-huong-technology" target="_blank"><img alt="Đồng hành rủi ro" loading="lazy" src="/templates/laptopre/assets/images/bts/dong-hanh-rui-ro.jpg" width="100%" /></a></div>
    </div>
</div>

@php
$policy = App\Model\Policy::findOrFail(58);
$policy_hssv = App\Model\Policy::findOrFail(85);
@endphp
<!-- Modals... -->
<div class="modal fade" id="b2sTermsModal" tabindex="-1" role="dialog" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-scrollable" role="document"><div class="modal-content" style="border-radius: 16px;background:none"><div class="modal-header bg-primary text-white" style="border-radius: 16px 16px 0 0;"><h5 class="modal-title font-weight-bold text-white"><i class="fas fa-file-alt mr-2"></i> Chi Tiết Khuyến Mãi B2S</h5><button type="button" class="close text-white" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div><div class="modal-body p-3 p-md-4 th-apple-prose" style="background:#fff">{!! \App\Support\AppleProseNormalizer::render(method_exists($policy, 'tr') ? $policy->tr('answer') : $policy->answer, method_exists($policy, 'tr') ? $policy->tr('question') : $policy->question) !!}</div><div class="modal-footer justify-content-center"><button type="button" class="btn btn-secondary px-5" data-dismiss="modal" style="border-radius: 30px;">Đóng</button></div></div></div></div>
<div class="modal fade" id="b2sNotFoundModal" tabindex="-1" role="dialog" aria-hidden="true"><div class="modal-dialog modal-dialog-centered" role="document"><div class="modal-content" style="border-radius: 16px;background:none"><div class="modal-body text-center py-4 px-4" style="background:#fff"><i class="fas fa-times-circle" style="font-size: 48px; color: #d70018;"></i><h5 class="font-weight-bold mt-3 mb-2">Không Tìm Thấy Số Báo Danh</h5><p class="text-muted mb-0">Số báo danh <strong id="b2sNotFoundSbd"></strong> chưa có trong hệ thống điểm thi. Vui lòng kiểm tra lại hoặc liên hệ Zalo để được hỗ trợ trực tiếp.</p><a href="https://zalo.me/1414521354870825817" target="_blank" class="btn btn-primary mt-3" style="border-radius: 30px; background: #0068ff; border-color: #0068ff;"><i class="fas fa-comment-dots mr-1"></i> Chat Zalo Hỗ Trợ</a></div><div class="modal-footer justify-content-center border-top-0 pt-0"><button type="button" class="btn btn-secondary px-5" data-dismiss="modal" style="border-radius: 30px;">Đóng Lại</button></div></div></div></div>
<div class="modal fade" id="hssvTermsModal" tabindex="-1" role="dialog" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-scrollable" role="document"><div class="modal-content" style="border-radius: 16px;background:none"><div class="modal-header bg-primary text-white" style="border-radius: 16px 16px 0 0;"><h5 class="modal-title font-weight-bold text-white"><i class="fas fa-file-alt mr-2"></i> {{ method_exists($policy_hssv, 'tr') ? $policy_hssv->tr('question') : $policy_hssv->question }}</h5><button type="button" class="close text-white" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div><div class="modal-body p-3 p-md-4 th-apple-prose" style="background:#fff">{!! \App\Support\AppleProseNormalizer::render(method_exists($policy_hssv, 'tr') ? $policy_hssv->tr('answer') : $policy_hssv->answer, method_exists($policy_hssv, 'tr') ? $policy_hssv->tr('question') : $policy_hssv->question) !!}</div><div class="modal-footer justify-content-center"><button type="button" class="btn btn-secondary px-5" data-dismiss="modal" style="border-radius: 30px;">Đóng</button></div></div></div></div>
<div class="modal fade" id="b2sSuccessModal" tabindex="-1" role="dialog" aria-hidden="true"><div class="modal-dialog modal-dialog-centered" role="document"><div class="modal-content" style="background:none"><div class="b2s-success-header"><div class="b2s-success-header-content"><i class="fas fa-check-circle"></i><h5>Kiểm Tra Thành Công!</h5></div></div><div class="modal-body" style="background:#fff"><div class="b2s-success-info"><div class="b2s-success-info-item"><div class="b2s-success-info-label">Số báo danh</div><div class="b2s-success-info-value sbd" id="b2sSuccessSbd"></div></div><div class="b2s-success-info-item"><div class="b2s-success-info-label">Điểm TB</div><div class="b2s-success-info-value score" id="b2sSuccessScore"></div></div></div><div class="b2s-success-discount"><div class="b2s-discount-inner"><div class="b2s-discount-label">Mức giảm của bạn</div><div class="b2s-discount-value"><div class="b2s-discount-percent" id="b2sDiscountPercent"></div><div class="b2s-discount-amount">tối đa <strong id="b2sDiscountAmount"></strong></div></div></div></div><div class="b2s-success-note" id="b2sSuccessNote" style="display: none;"></div></div><div class="modal-footer"><button type="button" class="btn-success-modal" data-dismiss="modal"><i class="fas fa-shopping-bag mr-1"></i> Mua Ngay</button><button type="button" class="btn-close-modal" data-dismiss="modal">Đóng</button></div></div></div></div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/lazysizes/5.3.2/lazysizes.min.js" async></script>

<script>
    /* ================================================================
       MODULE: ĐỔI ĐIỂM THI NHẬN VOUCHER (DÀNH RIÊNG CHO TRANG B2S)
       ================================================================ */
    (function () {
        'use strict';
        var CSV_URL = '/templates/laptopre/assets/diem-thi.csv';
        var CAC_MON_TINH_DIEM = ['Toán', 'Văn', 'Lý', 'Hóa', 'Sinh', 'Sử', 'Địa', 'GD Kinh tế - Pháp luật', 'Tin học', 'Công nghệ', 'Ngoại ngữ'];
        var LS_KEY_SBD = 'b2s_sbd';
        var LS_KEY_DIEM = 'b2s_diem_tb';
        var duLieuDiemThi = null;

        function log() { if (window.console && console.log) { var args = Array.prototype.slice.call(arguments); args.unshift('[B2S]'); console.log.apply(console, args); } }
        function logLoi() { if (window.console && console.error) { var args = Array.prototype.slice.call(arguments); args.unshift('[B2S][LỖI]'); console.error.apply(console, args); } }
        function boBOM(text) { if (text && text.charCodeAt(0) === 0xFEFF) { return text.slice(1); } return text; }
        
        function taiDuLieuDiemThi() {
            if (duLieuDiemThi) return Promise.resolve(duLieuDiemThi);
            return fetch(CSV_URL).then(function (res) { if (!res.ok) throw new Error('Không tải được file điểm thi (HTTP ' + res.status + ')'); return res.text(); })
                .then(function (text) {
                    text = boBOM(text || '');
                    if (!text.trim()) throw new Error('File CSV rỗng hoặc không đọc được nội dung');
                    var dong = text.trim().split(/\r?\n/);
                    if (dong.length < 2) throw new Error('File CSV không có dữ liệu');
                    var header = dong[0].split(',').map(function (h) { return h.trim(); });
                    duLieuDiemThi = dong.slice(1).filter(function (l) { return l.trim() !== ''; }).map(function (line) {
                        var cot = line.split(',');
                        var obj = {};
                        header.forEach(function (ten, i) { obj[ten] = (cot[i] || '').trim(); });
                        return obj;
                    });
                    return duLieuDiemThi;
                }).catch(function (err) { logLoi('Lỗi khi tải file CSV:', err); throw err; });
        }

        function chuanHoaSoBaoDanh(sbd) { return String(sbd || '').replace(/\D/g, ''); }

        function timThiSinh(rows, sbdNhap) {
            var soThuan = chuanHoaSoBaoDanh(sbdNhap);
            var soCoDem0 = soThuan.padStart(8, '0');
            var ketQua = null;
            for (var i = 0; i < rows.length; i++) {
                var row = rows[i];
                var sbdField = row.SBD || row.SOBAODANH || '';
                var rd = chuanHoaSoBaoDanh(sbdField);
                if (rd === soThuan || rd === soCoDem0) { ketQua = row; break; }
            }
            return ketQua;
        }

        function tinhDiemTrungBinh(row) {
            var tong = 0, dem = 0;
            CAC_MON_TINH_DIEM.forEach(function (mon) { var v = parseFloat(row[mon]); if (!isNaN(v)) { tong += v; dem++; } });
            return dem > 0 ? (tong / dem) : null;
        }

        function xepHangUuDai(diemTB) {
            if (diemTB < 5)  return { percent: 3,   cap: 500000,  label: 'Khởi đầu mới!' };
            if (diemTB < 6)  return { percent: 4,   cap: 600000,  label: 'Đang tiến bộ!' };
            if (diemTB < 7)  return { percent: 5,   cap: 700000,  label: 'Kết quả khá!' };
            if (diemTB < 8)  return { percent: 5.5, cap: 800000,  label: 'Xuất sắc!' };
            if (diemTB < 9)  return { percent: 6,   cap: 900000,  label: 'Rất xuất sắc!' };
            return { percent: 7, cap: 1000000, label: 'Xuất sắc vượt trội! 🌟', special: 'Hoặc giảm thẳng 3.000.000đ cho đơn hàng Laptop từ 30 triệu trở lên' };
        }

        function dinhDangTien(so) { return Math.round(so).toLocaleString('vi-VN') + 'đ'; }
        function parsePrice(text) { if (!text) return 0; var num = text.replace(/[^\d]/g, ''); return parseInt(num) || 0; }

        function apDungTagHSSV() {
            var diemDaLuu = localStorage.getItem(LS_KEY_DIEM);
            var sbdDaLuu = localStorage.getItem(LS_KEY_SBD);
            if (!diemDaLuu || isNaN(parseFloat(diemDaLuu))) return;

            var hang = xepHangUuDai(parseFloat(diemDaLuu));
            var soThe = document.querySelectorAll('.cdt-product, .product-card');

            soThe.forEach(function (the) {
                var basePriceStr = the.getAttribute('data-base-price');
                var gia = 0;
                
                if (basePriceStr) {
                    gia = parseFloat(basePriceStr);
                } else {
                    gia = parseFloat(the.getAttribute('data-price'));
                    if (isNaN(gia) || gia <= 0) {
                        var pCur = the.querySelector('.price-current, .price_flash_sale, .new-price');
                        if (pCur) gia = parsePrice(pCur.textContent);
                    }
                    if (isNaN(gia) || gia <= 0) return;
                    the.setAttribute('data-base-price', gia);
                }

                var giamGia = Math.min(gia * hang.percent / 100, hang.cap);
                if (giamGia <= 0) return;
                var giaSauGiam = gia - giamGia;

                var priceOriginal = the.querySelector('.price-original, .price-old, strike');
                if (priceOriginal) {
                    priceOriginal.classList.add('d-none');
                    priceOriginal.style.setProperty('display', 'none', 'important');
                }

                var priceCurrent = the.querySelector('.price-current, .price_flash_sale, .new-price');
                if (priceCurrent) {
                    priceCurrent.innerHTML = '<strong style="text-decoration: line-through; color: #888; font-size: 13px;">' + dinhDangTien(gia) + '</strong><span style="margin: 0 5px; color: #555;">→</span><strong class="text-success" style="font-size: 16px;">' + dinhDangTien(giaSauGiam) + '</strong>';
                }

                var elGiaContainer = the.querySelector('.product-price, .price-wrap, .cdt-product__info');
                if (!elGiaContainer && priceCurrent) elGiaContainer = priceCurrent.parentNode;
                
                if (elGiaContainer) {
                    var elTag = the.querySelector('.b2s-hssv-tag');
                    if (!elTag) {
                        elTag = document.createElement('div');
                        elTag.className = 'b2s-hssv-tag mt-2 mb-1';
                        elTag.style.cssText = 'display:inline-flex;align-items:center;gap:5px;padding:4px 8px;background:#ecfdf5;border:1px solid #6ee7b7;border-radius:6px;font-size:12px;font-weight:700;color:#065f46;width:fit-content;';
                        elGiaContainer.insertAdjacentElement('afterend', elTag);
                    }
                    elTag.innerHTML = '<i class="fas fa-graduation-cap"></i> SBD ' + sbdDaLuu + ' giảm thêm ' + dinhDangTien(giamGia);
                }
            });
        }
        window.b2sApDungTagHSSV = apDungTagHSSV;

        function hienThiKetQua(sbd, diemTB, hang, hienModal) {
            hienModal = hienModal || false;
            apDungTagHSSV();

            if (!hienModal) return;
            document.getElementById('b2sSuccessSbd').textContent = sbd;
            document.getElementById('b2sSuccessScore').textContent = diemTB.toFixed(2);
            document.getElementById('b2sDiscountPercent').textContent = hang.percent + '%';
            document.getElementById('b2sDiscountAmount').textContent = dinhDangTien(hang.cap);

            var noteEl = document.getElementById('b2sSuccessNote');
            if (hang.special) {
                noteEl.innerHTML = '<i class="fas fa-star mr-1"></i>' + hang.label + ' ' + hang.special;
                noteEl.style.display = 'block';
            } else if (hang.label) {
                noteEl.innerHTML = hang.label;
                noteEl.style.display = 'block';
            } else {
                noteEl.style.display = 'none';
            }
            if (window.jQuery) jQuery('#b2sSuccessModal').modal('show');
        }

        function moModalKhongTimThay(sbd) {
            var elSbd = document.getElementById('b2sNotFoundSbd');
            if (elSbd) elSbd.textContent = sbd;
            if (window.jQuery) { jQuery('#b2sNotFoundModal').modal('show'); } 
            else { alert('Không tìm thấy số báo danh ' + sbd + '. Vui lòng kiểm tra lại.'); }
        }

        function xuLyDoiDiem() {
            var inputEl = document.getElementById('b2sSbdInput');
            var btn = document.getElementById('b2sSbdBtn');

            if (!inputEl || !btn || !inputEl.value.trim()) { if (inputEl) inputEl.focus(); return; }

            var sbdNhap = inputEl.value.trim();
            var textGoc = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang kiểm tra...';

            taiDuLieuDiemThi()
                .then(function (rows) {
                    var thiSinh = timThiSinh(rows, sbdNhap);
                    if (!thiSinh) { moModalKhongTimThay(sbdNhap); return; }

                    var diemTB = tinhDiemTrungBinh(thiSinh);
                    if (diemTB === null) { moModalKhongTimThay(sbdNhap); return; }

                    var hang = xepHangUuDai(diemTB);
                    localStorage.setItem(LS_KEY_SBD, sbdNhap);
                    localStorage.setItem(LS_KEY_DIEM, diemTB.toFixed(2));
                    hienThiKetQua(sbdNhap, diemTB, hang, true);
                })
                .catch(function (err) { moModalKhongTimThay(sbdNhap); })
                .finally(function () { btn.disabled = false; btn.innerHTML = textGoc; });
        }

        document.addEventListener('DOMContentLoaded', function () {
            var btn = document.getElementById('b2sSbdBtn');
            var inputEl = document.getElementById('b2sSbdInput');

            if (btn) btn.addEventListener('click', xuLyDoiDiem);
            if (inputEl) {
                inputEl.addEventListener('keypress', function (e) {
                    if (e.key === 'Enter') { e.preventDefault(); xuLyDoiDiem(); }
                });
            }

            var sbdDaLuu = localStorage.getItem(LS_KEY_SBD);
            var diemDaLuu = localStorage.getItem(LS_KEY_DIEM);
            if (sbdDaLuu && diemDaLuu && !isNaN(parseFloat(diemDaLuu))) {
                if (inputEl) inputEl.value = sbdDaLuu;
                hienThiKetQua(sbdDaLuu, parseFloat(diemDaLuu), xepHangUuDai(parseFloat(diemDaLuu)), false);
            }

            var btnMuaNgay = document.querySelector('#b2sSuccessModal .btn-success-modal');
            if (btnMuaNgay) {
                btnMuaNgay.addEventListener('click', function() {
                    setTimeout(function() {
                        var firstSection = document.querySelector('.b2s-promo-section');
                        if (firstSection) {
                            var headerOffset = 80; 
                            var mobileHeader = document.querySelector('.nav-menumobiletablet') || document.querySelector('.nav-top');
                            if (mobileHeader && window.innerWidth <= 768) { headerOffset = mobileHeader.getBoundingClientRect().height; }
                            var sectionPos = firstSection.getBoundingClientRect().top + window.scrollY - headerOffset - 20;
                            window.scrollTo({ top: sectionPos, behavior: 'smooth' });
                        }
                    }, 300);
                });
            }
        });
    })();
</script>

<script>
    $(document).ready(function() {
        /* =========================================
           1. XỬ LÝ COUNTDOWN KHẨN CẤP
        ========================================= */
        var endTimeStr = $('#flashsale-endtime').text();
        if(endTimeStr) {
            var endTime = new Date(endTimeStr.trim().replace(/-/g, "/")).getTime();
            var countdownInterval = setInterval(function() {
                var now = new Date().getTime();
                var timeLeft = endTime - now;
                if (timeLeft < 0) { clearInterval(countdownInterval); return; }

                var days = Math.floor(timeLeft / (1000 * 60 * 60 * 24));
                var hours = Math.floor((timeLeft % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                var minutes = Math.floor((timeLeft % (1000 * 60 * 60)) / (1000 * 60));
                var seconds = Math.floor((timeLeft % (1000 * 60)) / 1000);

                $('.b2s-countdown-item[data-unit="d"]').text(days.toString().padStart(2, '0'));
                $('.b2s-countdown-item[data-unit="h"]').text(hours.toString().padStart(2, '0'));
                $('.b2s-countdown-item[data-unit="m"]').text(minutes.toString().padStart(2, '0'));
                $('.b2s-countdown-item[data-unit="s"]').text(seconds.toString().padStart(2, '0'));
            }, 1000);
        }

        var B2S_BANNER_OVERLAP = 15; 
        var B2S_BANNER_OVERLAP_MOBILE = 10; 
        function apDungOverlap() {
            var $form = $('.b2s-score-form');
            if ($form.length === 0) return;
            var windowWidth = $(window).width();
            if (windowWidth <= 768) {
                $form.css({ 'margin-top': '-' + B2S_BANNER_OVERLAP_MOBILE + 'px', 'margin-left': '0', 'position': 'relative', 'z-index': '1', 'border': '1px solid rgb(109 156 238)' });
            } else {
                $form.css({ 'margin-left': '-' + B2S_BANNER_OVERLAP + 'px', 'margin-top': '0', 'position': 'relative', 'z-index': '1' });
            }
        }
        $(window).on('load resize', apDungOverlap);
        $(function() { apDungOverlap(); });

        /* =========================================
           HÀM HELPER: HIỆU ỨNG "LƯỚT SÓNG" CHUYÊN NGHIỆP
        ========================================= */
        function animateStagger($elements) {
            // Tạm ẩn và gỡ class cũ
            $elements.css({'display': 'flex', 'opacity': '0'}).removeClass('pro-anim-item');
            
            // Đợi DOM cập nhật rồi gắn class animation với độ trễ (delay) cho từng card
            setTimeout(function() {
                $elements.each(function(index) {
                    var $el = $(this);
                    setTimeout(function() {
                        $el.addClass('pro-anim-item');
                    }, index * 40); // Các card xuất hiện cách nhau 40ms tạo cảm giác lướt sóng
                });
            }, 10);
        }

        /* =========================================
           2. TẢI NGẦM DỮ LIỆU TỪNG DANH MỤC (AJAX)
        ========================================= */
        $('.b2s-ajax-section').each(function() {
            var $section = $(this);
            var sectionName = $section.attr('data-section');
            var $grid = $section.find('.b2s-product-grid');

            $.ajax({
                url: window.location.href, 
                type: 'GET',
                data: { ajax_section: sectionName },
                success: function(res) {
                    $grid.find('.b2s-spinner').remove(); 
                    
                    if (res.html && res.html.trim() !== '') {
                        $grid.html(res.html); 
                        
                        $grid.find('.cdt-product, .product-card').each(function(i) {
                            $(this).attr('data-index', i).css('display', 'none');
                        });

                        $grid.data('hienThi', 4);
                        var $products = $grid.find('.cdt-product, .product-card');
                        
                        // Gọi hàm animation mượt mà thay vì dùng jQuery animate
                        animateStagger($products.slice(0, 4));

                        $section.find('.b2s-view-all').toggle($products.length > 4);
                        
                        hideEmptyBrandsInSection($section);
                        extractBrandFromProducts($section);

                        if (typeof window.b2sApDungTagHSSV === 'function') {
                            window.b2sApDungTagHSSV();
                        }
                    } else {
                        $section.hide();
                    }
                }
            });
        });

        /* =========================================
           3. BỘ LỌC HÃNG & SẮP XẾP SẢN PHẨM
        ========================================= */
        $('.b2s-promo-body').on('click', '.sale-brand-pill', function(e) {
            e.preventDefault();
            var $btn = $(this);
            var $filterGroup = $btn.closest('.b2s-filter-group');
            var filterValue = $btn.attr('data-brand');
            var $sectionBody = $btn.closest('.b2s-promo-body');

            if ($btn.hasClass('active') && filterValue !== 'all') {
                $btn.removeClass('active');
                $filterGroup.find('[data-brand="all"]').addClass('active');
            } else {
                $btn.siblings().removeClass('active');
                $btn.addClass('active');
            }

            locVaHienThiSanPham($sectionBody);
        });

        $('.b2s-promo-body').on('click', '.b2s-sort-btn', function(e) {
            e.preventDefault();
            var $btn = $(this);
            var $sectionBody = $btn.closest('.b2s-promo-body');

            if ($btn.hasClass('active')) {
                $btn.removeClass('active');
            } else {
                $btn.siblings('.b2s-sort-btn').removeClass('active');
                $btn.addClass('active');
            }

            locVaHienThiSanPham($sectionBody);
        });

        /* =========================================
           4. THUẬT TOÁN LỌC VÀ HIỂN THỊ
        ========================================= */
        function locVaHienThiSanPham($sectionBody) {
            var $grid = $sectionBody.find('.b2s-product-grid');
            var $products = $grid.find('.cdt-product, .product-card');
            var $filterGroup = $sectionBody.find('.sale-brand-pills');
            var $sortBtn = $sectionBody.find('.b2s-sort-btn.active');

            var currentBrandFilter = $filterGroup.find('.sale-brand-pill.active').attr('data-brand') || 'all';
            var sortType = $sortBtn.attr('data-sort') || '';

            var $matched = $products.filter(function() {
                var pBrand = $(this).attr('data-brand') || '';
                if (currentBrandFilter === 'all') return true;
                return pBrand === currentBrandFilter;
            });

            var matchedArray = $matched.toArray();

            if (sortType) {
                matchedArray.sort(function(a, b) {
                    function getPrice(el) {
                        var p = parseFloat($(el).attr('data-base-price')) || parseFloat($(el).attr('data-price')) || 0;
                        if (p === 0) {
                            var text = $(el).find('.price-current, .price_flash_sale, .new-price').text().replace(/[^\d]/g, '');
                            p = parseInt(text) || 0;
                            $(el).attr('data-price', p); 
                        }
                        return p;
                    }
                    var priceA = getPrice(a);
                    var priceB = getPrice(b);
                    if (sortType === 'price-asc') return priceA - priceB;
                    if (sortType === 'price-desc') return priceB - priceA;
                    return 0;
                });
            } else {
                matchedArray.sort(function(a, b) {
                    return parseInt($(a).attr('data-index')) - parseInt($(b).attr('data-index'));
                });
            }

            $matched = $(matchedArray);
            
            // Xóa animation cũ của tất cả sản phẩm
            $products.css('display', 'none').removeClass('pro-anim-item');
            $matched.each(function() { $grid.append(this); });

            var hienThi = $grid.data('hienThi') || 4;
            
            // Gọi hàm animation mượt mà cho các sản phẩm cần hiển thị
            animateStagger($matched.slice(0, hienThi));

            var $btnXemThem = $sectionBody.find('.b2s-view-all, .b2s-view-all-btn');
            $btnXemThem.toggle(hienThi < $matched.length);

            if (typeof window.b2sApDungTagHSSV === 'function') {
                window.b2sApDungTagHSSV();
            }
        }

        /* =========================================
           5. NÚT XEM THÊM (+8 Sản phẩm)
        ========================================= */
        $('.b2s-promo-body').on('click', '.b2s-view-all-btn', function(e) {
            e.preventDefault();
            var $btn = $(this);
            var $sectionBody = $btn.closest('.b2s-promo-body');
            var $grid = $sectionBody.find('.b2s-product-grid');
            var $filterGroup = $sectionBody.find('.sale-brand-pills');

            var currentBrandFilter = $filterGroup.find('.sale-brand-pill.active').attr('data-brand') || 'all';

            var $products = $grid.find('.cdt-product, .product-card');
            var $visible = $products.filter(function() {
                var pBrand = $(this).attr('data-brand') || '';
                if (currentBrandFilter === 'all') return true;
                return pBrand === currentBrandFilter;
            });

            var hienTai = $grid.data('hienThi') || 4;
            var moi = hienTai + 8;
            $grid.data('hienThi', moi);

            // Gọi hàm animation cho 8 sản phẩm mới load ra
            animateStagger($visible.slice(hienTai, moi));
            
            $btn.closest('.b2s-view-all').toggle(moi < $visible.length);
        });
    });

    /* =========================================
       EXTRACT BRAND AND HIDE EMPTY BRANDS
    ========================================= */
    function extractBrandFromProducts($context) {
        var products = $context[0].querySelectorAll('.cdt-product[data-brand=""], .product-card[data-brand=""]');
        var brandPatterns = ['asus', 'dell', 'hp', 'lenovo', 'acer', 'msi', 'apple', 'macbook', 'microsoft', 'surface', 'lg', 'samsung', 'gigabyte', 'razer', 'huawei', 'avita'];
        
        products.forEach(function(product) {
            var link = product.querySelector('a');
            if (link && link.href) {
                var href = link.href.toLowerCase();
                for (var i = 0; i < brandPatterns.length; i++) {
                    if (href.indexOf('/' + brandPatterns[i]) !== -1) {
                        product.setAttribute('data-brand', brandPatterns[i]);
                        break;
                    }
                }
            }
        });
    }

    function hideEmptyBrandsInSection($sectionBody) {
        var $filterGroup = $sectionBody.find('.sale-brand-pills');
        if ($filterGroup.length === 0) return;
        
        var $grid = $sectionBody.find('.b2s-product-grid');
        var $products = $grid.find('.cdt-product, .product-card');
        
        var brandsInSection = {};
        $products.each(function() {
            var brand = $(this).attr('data-brand') || '';
            if (brand) brandsInSection[brand] = true;
        });
        
        $filterGroup.find('.sale-brand-pill').each(function() {
            var $btn = $(this);
            var brandSlug = $btn.attr('data-brand');
            if (brandSlug === 'all') return;
            if (!brandsInSection[brandSlug]) {
                $btn.hide();
            }
        });
    }

</script>
@stop