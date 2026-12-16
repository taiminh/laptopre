@extends('templates.laptop.master')

@section('header')
    {{-- ==================== SEO CHUẨN 2026 ==================== --}}
    <title>Giải pháp Bán hàng Doanh nghiệp &amp; Đại lý B2B - Thanh Hương Technology</title>
    <meta name="description" content="Thanh Hương Technology - Đối tác cung cấp máy tính doanh nghiệp và đại lý B2B chính hãng: Laptop, PC, Workstation, Server, Màn hình, Máy in. Chính sách ưu đãi 5-20%, chiết khấu sỉ hấp dẫn, bảo hành VIP 24/7.">
    <meta name="keywords" content="bán hàng doanh nghiệp, máy tính B2B, đại lý laptop, B2B2C, B2B2B, SI, giải pháp IT doanh nghiệp, laptop sỉ, laptopre">
    <meta name="robots" content="index, follow, max-image-preview:large">
    <meta name="author" content="Thanh Hương Technology">
    <link rel="canonical" href="{{ url()->current() }}">

    <meta property="og:title" content="Giải pháp Bán hàng Doanh nghiệp &amp; Đại lý B2B - Thanh Hương Technology">
    <meta property="og:description" content="Giải pháp CNTT toàn diện cho doanh nghiệp và đại lý.">
    <meta property="og:image" content="{{ url('/templates/laptopre/assets/images/trang-chu/banner-chinh-sach-doanh-nghiep.jpg') }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="vi_VN">

    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "Organization",
        "name": "Thanh Hương Technology",
        "url": "{{ url('/') }}"
    }
    </script>

    <link href='https://fonts.googleapis.com/css?family=Inter:400,500,600,700,800&display=swap' rel='stylesheet'>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/about.css') }}">

    {{-- jQuery & Bootstrap JS đã được nạp sẵn ở layout (header/footer) — bỏ bản trùng để không chặn hiển thị --}}

    <style>
        /* =========================================================
           STYLE NÂNG CẤP MENU STICKY, SẢN PHẨM & CARD LIÊN HỆ
           ========================================================= */
        
        .th-check-icon {
            background: linear-gradient(135deg, #10B981, #059669);
            color: #fff;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            margin-top: 2px;
            flex-shrink: 0;
            box-shadow: 0 3px 6px rgba(16, 185, 129, 0.3);
        }

        /* --- Sticky Nav Scroll --- */
        .th-sticky-nav-wrapper {
            position: sticky;
            top: 138px; 
            z-index: 20;
            background: #fff;
            border-bottom: 1px solid #e5ebf1;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
            transition: top 0.3s;
        }
        #quyen-loi, #th-quote, #tham-khao, #ve-chung-toi, #doi-tac {
            scroll-margin-top: 145px;
        }
        @media (min-width: 768px) { .th-sticky-nav-wrapper { top: 118px; } }
        @media (min-width: 992px) { .th-sticky-nav-wrapper { top: 68px; } }

        .th-sticky-nav-scroll {
            display: flex;
            overflow-x: auto;
            white-space: nowrap;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
            gap: 25px;
        }
        .th-sticky-nav-scroll::-webkit-scrollbar { display: none; }

        .th-sticky-link {
            padding: 16px 0;
            color: #4b5563;
            font-weight: 700;
            font-size: 15px;
            text-transform: uppercase;
            text-decoration: none;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
        }
        .th-sticky-link:hover, .th-sticky-link.active {
            color: #1b7ad8;
            border-bottom-color: #1b7ad8;
            text-decoration: none;
        }

        /* --- Phần Tham khảo sản phẩm --- */
        .th-category-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            justify-content: center;
            margin-top: 20px;
        }
        .th-cat-pill {
            display: inline-flex;
            align-items: center;
            padding: 12px 24px;
            background: #fff;
            border: 1px solid #d1e6f5;
            border-radius: 30px;
            color: #1b7ad8;
            font-weight: 600;
            font-size: 14px;
            text-decoration: none;
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(72, 163, 246, 0.05);
        }
        .th-cat-pill:hover {
            background: #48a3f6;
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(72, 163, 246, 0.2);
            text-decoration: none;
        }

        /* --- Phần Về chúng tôi (Split Layout) --- */
        .th-about-split {
            display: grid;
            grid-template-columns: 1fr;
            gap: 30px;
            align-items: center;
            margin-bottom: 40px;
        }
        @media (min-width: 992px) {
            .th-about-split { grid-template-columns: 1fr 1fr; gap: 40px; }
        }
        .th-about-img img {
            width: 100%;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .th-about-text p {
            font-size: 14.5px;
            line-height: 1.65;
            color: #4b5563;
            text-align: justify;
        }

        /* --- 4 Card Liên hệ chuẩn UI (Mô phỏng hình ảnh CellphoneS sang tông Xanh) --- */
        .th-contact-cards-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 25px;
            margin-top: 20px;
        }
        @media (min-width: 768px) {
            .th-contact-cards-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (min-width: 1200px) {
            .th-contact-cards-grid { grid-template-columns: repeat(2, 1fr); gap: 20px;}
        }
        .th-card-wrapper {
            display: flex;
            flex-direction: column;
            align-items: center;
            height: 100%;
        }
        .th-region-badge {
            background: #E6F2FB;
            color: #1b7ad8;
            padding: 6px 20px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: -15px; /* Kéo thẻ đè lên khối ở dưới */
            z-index: 2;
            position: relative;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        .th-contact-box {
            background: #fff;
            border: 1px solid #e5ebf1;
            border-radius: 16px;
            width: 100%;
            padding: 30px 15px 20px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(0,0,0,0.04);
            transition: all 0.3s;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        .th-contact-box:hover {
            box-shadow: 0 12px 35px rgba(72, 163, 246, 0.1);
            transform: translateY(-3px);
            border-color: #48a3f6;
        }
        /* Mảng màu xanh vát góc trên cùng bên phải chứa Logo */
        .th-box-shape {
            position: absolute;
            top: -15px;
            right: 0px;
            width: 130px;
            height: 90px;
            background: linear-gradient(135deg, #48a3f6, #1e7ee0);
            border-radius: 0 0 0 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding-top: 15px;
            padding-left: 15px;
            box-shadow: -3px 3px 10px rgba(0,0,0,0.1);
        }
        .th-box-shape img {
            width: 120px; /* Logo to, rõ nét */
            object-fit: contain;
        }
        .th-box-title {
            font-size: 14.5px;
            font-weight: 800;
            color: #1E2A38;
            border-left: 4px solid #48a3f6;
            padding-left: 10px;
            margin-bottom: 10px;
            line-height: 1.4;
            max-width: 65%; /* Tránh đè lên phần logo chéo */
        }
        .th-box-info {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 12px;
            flex: 1;
        }
        .th-box-info li {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-size: 13.5px;
            color: #4b5563;
        }
        .th-box-info i {
            color: #1b7ad8;
            font-size: 15px;
            margin-top: 3px;
            width: 15px;
            text-align: center;
        }
        .th-box-info strong {
            color: #1E2A38;
            font-size: 14px;
        }
        .th-box-info span {
            color: #6B7280;
            font-size: 12px;
            line-height: 1.4;
            display: block;
        }
        /* Viền bo tròn dày dưới cùng của Card */
        .th-box-bottom-stripe {
            position: absolute;
            bottom: -2px;
            left: -2%;
            width: 100%;
            height: 20px;
            background: linear-gradient(90deg, #48a3f6, #38B6FF);
            border-radius: 50% 50% 0 0 / 100% 100% 0 0;
        }

        /* --- Tinh chỉnh Form Báo giá nằm giữa --- */
        .th-quote-form-centered {
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
            padding: 35px 20px;
        }
        /* =========================================================
           TƯ DUY LAYOUT MỚI: INFOBOX CHO TỪNG QUYỀN LỢI
           ========================================================= */
        
        .th-value-col-wrapper {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        /* Tiêu đề của từng cột */
        .th-col-header {
            font-size: 15px;
            font-weight: 800;
            text-transform: uppercase;
            color: #1e2a38;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 12px;
            border-bottom: 2px solid #e5ebf1;
        }
        .th-col-header.c-blue i { color: #3b82f6; }
        .th-col-header.c-orange i { color: #f59e0b; }
        .th-col-header.c-green i { color: #10b981; }
        .th-col-header.c-purple i { color: #8b5cf6; }

        /* Card nhỏ bọc từng quyền lợi */
        .th-infobox {
            background: #fff;
            border: 1px solid #edf2f7;
            border-radius: 14px;
            padding: 16px;
            display: grid;
            gap: 14px;
            align-items: center;
            transition: all 0.3s ease;
            box-shadow: 0 2px 6px rgba(0,0,0,0.02);
        }
        .th-infobox:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(72, 163, 246, 0.08);
            border-color: #d1e6f5;
        }
        
        /* Box chứa icon đặc tả */
        .th-infobox-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
            transition: all 0.3s ease;
        }
        .th-infobox:hover .th-infobox-icon {
            transform: scale(1.1) rotate(-5deg);
        }
        
        /* Hệ màu Pastel phân loại */
        .bg-blue-light { background: #eff6ff; color: #3b82f6; }

        /* Nội dung Infobox */
        .th-infobox-content {
            flex: 1;
        }
        .th-infobox-content h4 {
            font-size: 14.5px;
            font-weight: 700;
            color: #1e2a38;
            margin: 0 0 6px;
            line-height: 1.35;
        }
        .th-infobox-content p {
            font-size: 13px;
            color: #64748b;
            margin: 0;
            line-height: 1.5;
        }
        .th-infobox-link {
            display: inline-block;
            margin-top: 8px;
            font-size: 12px;
            font-weight: 600;
            color: #1b7ad8;
            text-decoration: none;
        }
        .th-infobox-link:hover {
            text-decoration: underline;
            color: #1b7ad8;
        }
        @media (min-width: 768px) {
            .th-value-col-wrapper {
                display: flex;
                flex-direction: column;
                gap: 16px;
            }
            .th-infobox{
                display: flex;
            }
        }
    </style>
@stop

@section('content')
<div class="th-b2b-wrapper">

    {{-- ==================== BREADCRUMB ==================== --}}
    <nav class="th-breadcrumb" aria-label="breadcrumb">
        <div class="th-container">
            <ol>
                <li><a href="/"><i class="fas fa-home"></i> Trang chủ</a></li>
                <li class="active">Giải pháp Doanh nghiệp &amp; Đại lý</li>
            </ol>
        </div>
    </nav>

    {{-- ==================== HERO BANNER ==================== --}}
    <section class="th-hero-banner" aria-label="Banner Giải pháp doanh nghiệp">
        <img class="th-hero-img-desktop" alt="Giải pháp máy tính doanh nghiệp và đại lý B2B"
             src="/templates/laptopre/assets/images/trang-chu/banner-chinh-sach-doanh-nghiep.jpg">
        <img class="th-hero-img-mobile" alt="Giải pháp máy tính doanh nghiệp và đại lý B2B"
             src="/templates/laptopre/assets/images/trang-chu/banner-chinh-sach-doanh-nghiep.jpg">
    </section>

    {{-- ==================== HEADING CHUNG ==================== --}}
    <section class="th-tabs-wrapper pb-0">
        <div class="th-container">

            <div class="th-tabs-heading">
                <h1 class="th-tabs-title">CÙNG THANH HƯƠNG TECHNOLOGY ĐỒNG HÀNH &amp; TĂNG TRƯỞNG</h1>
                <p class="th-tabs-tagline">Vận hành bền bỉ, bảo mật tuyệt đối – Nâng tầm quản trị, nhân bội hiệu suất, tiết kiệm tối đa.</p>
                <p class="th-tabs-lead">
                    Giúp mỗi nhân sự làm việc lâu hơn và hiệu quả hơn với máy tính:
                    <strong>Sự bền bỉ, ổn định, bảo mật, đồng bộ</strong> và thiết bị được tối ưu sâu cho công việc trong doanh nghiệp.
                    <a href="javascript:void(0)" class="th-tabs-readmore" data-toggle="modal" data-target="#thModalArticle">
                        Xem chi tiết bài viết <i class="fas fa-arrow-right"></i>
                    </a>
                </p>
            </div>
        </div>
    </section>

    {{-- ==================== STICKY NAV SCROLL ==================== --}}
    <div class="th-sticky-nav-wrapper">
        <div class="th-container">
            <div class="th-sticky-nav-scroll">
                <a href="#quyen-loi" class="th-sticky-link active">Quyền lợi</a>
                <a href="#th-quote" class="th-sticky-link">Yêu cầu báo giá</a>
                <a href="#tham-khao" class="th-sticky-link">Tham khảo sản phẩm</a>
                <a href="#ve-chung-toi" class="th-sticky-link">Về chúng tôi</a>
                <a href="#doi-tac" class="th-sticky-link">Đối tác</a>
            </div>
        </div>
    </div>

    {{-- ==================== NỘI DUNG CHÍNH ==================== --}}
    <div class="th-container">

        {{-- ============ SECTION 1: QUYỀN LỢI ============ --}}
        <div id="quyen-loi">
            
            <ul class="nav nav-tabs th-b2b-tabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" id="tab-b2b1" data-toggle="tab" href="#pane-b2b1" role="tab" aria-controls="pane-b2b1" aria-selected="true">
                        <i class="fas fa-building"></i>
                        <span class="th-tab-label">Doanh nghiệp &amp; Tổ chức (mua sử dụng)</span>
                        <small>Khách hàng cuối sử dụng thiết bị</small>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="tab-b2b2" data-toggle="tab" href="#pane-b2b2" role="tab" aria-controls="pane-b2b2" aria-selected="false">
                        <i class="fas fa-handshake"></i>
                        <span class="th-tab-label">Đại lý (mua bán lại)</span>
                        <small>B2B2C · B2B2B · SI </small>
                    </a>
                </li>
            </ul>

            <div class="tab-content th-b2b-tab-content mb-5">

                {{-- ============ TAB 1 ============ --}}
                <div class="tab-pane fade show active" id="pane-b2b1" role="tabpanel" aria-labelledby="tab-b2b1">

                    <div>
                        <img loading="lazy" src="/templates/laptopre/assets/images/trang-chu/doanh-nghiep-to-chuc.jpg" alt="Nâng tầm năng suất doanh nghiệp" class="img-fluid rounded">
                    </div>
                    <section class="th-value-grid mt-1">
                        {{-- Cột 1: Tài chính --}}
                        <div class="th-value-col-wrapper">
                            
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-tags"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Giá đặc quyền B2B</h4>
                                    <p>Tiết kiệm ngay <strong>5 - 20%</strong> chi phí đầu tư so với mức giá bán lẻ niêm yết.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-chart-pie"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Chiết khấu sản lượng</h4>
                                    <p>Mức chiết khấu Volume Discount lũy tiến cực kỳ hấp dẫn dựa trên doanh số năm.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-calendar-check"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Công nợ linh hoạt</h4>
                                    <p>Cấp hạn mức thanh toán trả sau <strong>15 - 30 ngày</strong> để chủ động dòng tiền.</p>
                                    <a href="javascript:void(0)" class="th-infobox-link th-modal-trigger" data-modal="#thModalCongNoB2B">Xem điều kiện <i class="fas fa-angle-right"></i></a>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-sync-alt"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Trợ giá nâng cấp</h4>
                                    <p>Chính sách thu cũ đổi mới (Trade-in) trợ giá tốt nhất khi tái đầu tư thiết bị.</p>
                                </div>
                            </div>
                        </div>

                        {{-- Cột 2: Hỗ trợ VIP --}}
                        <div class="th-value-col-wrapper">
                            
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-user-shield"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Trút bỏ gánh nặng IT</h4>
                                    <p>Hotline VIP riêng. Kỹ thuật viên bảo hành xử lý sự cố tận nơi (On-site).</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-laptop-medical"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Không đứt gãy tiến độ</h4>
                                    <p>Cung cấp ngay thiết bị thay thế tương đương khi máy chính phải đi sửa chữa.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-box-open"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Triển khai trọn gói 0đ</h4>
                                    <p>Miễn phí hoàn toàn cước giao hàng, lắp đặt và thiết lập hệ thống ban đầu.</p>
                                </div>
                            </div>
                        </div>

                        {{-- Cột 3: Pháp lý --}}
                        <div class="th-value-col-wrapper">
                            
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-certificate"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Minh bạch chứng từ</h4>
                                    <p>Hàng chính hãng 100%, đầy đủ CO/CQ, e-Invoice VAT hợp lệ cho kế toán.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-sliders-h"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Giải pháp đo ni đóng giày</h4>
                                    <p>Tư vấn cấu hình chuẩn xác, hỗ trợ đặt hàng đặc thù trực tiếp từ nhà máy.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-shield-virus"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Vận hành an toàn</h4>
                                    <p>Cài đặt sẵn hệ điều hành bản quyền, tối ưu hóa bảo mật và độ ổn định.</p>
                                </div>
                            </div>
                        </div>

                        {{-- Cột 4: Đặc quyền --}}
                        <div class="th-value-col-wrapper">
                            
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-gift"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Phúc lợi nhân viên</h4>
                                    <p>Tặng mã giảm giá đặc quyền cho cán bộ nhân viên mua sắm cá nhân.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-bolt"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Nhân bội hiệu suất</h4>
                                    <p>Thiết bị Business chuẩn giúp tăng 10-30% tốc độ xử lý công việc thực tế.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-handshake"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Đồng hành dài hạn</h4>
                                    <p>Không chỉ bán hàng, chúng tôi đồng hành tối ưu hóa hệ thống IT bền vững.</p>
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- Phần 2 Commercial --}}
                    <section class="th-commercial th-section-inner">
                        <div class="th-section-header th-section-header--inline text-center p-2">
                            <span class="th-section-eyebrow">Dòng sản phẩm Commercial</span>
                            <h2 class="th-section-title">Máy tính tối ưu cho doanh nghiệp &amp; tổ chức</h2>
                            <p class="th-section-subtitle">Đạt chuẩn quân đội MIL-STD-810H, Energy Star — vận hành trơn tru, bảo mật tuyệt đối, nâng tầm quản trị và tối ưu hiệu suất làm việc.</p>
                        </div>

                        <div class="th-commercial-grid">
                            <article class="th-commercial-card">
                                <div class="th-commercial-icon"><i class="fas fa-shield-halved"></i></div>
                                <h3>Bền bỉ tuyệt đối</h3>
                                <p>Chuẩn MIL-STD-810H, Energy Star — vận hành liên tục, không gián đoạn.</p>
                            </article>
                            <article class="th-commercial-card">
                                <div class="th-commercial-icon"><i class="fas fa-eye"></i></div>
                                <h3>Tối ưu sức khỏe nhân sự</h3>
                                <p>Màn hình Eyesafe 2.0, TÜV Rheinland, thiết kế tĩnh âm ISO 7779.</p>
                            </article>
                            <article class="th-commercial-card">
                                <div class="th-commercial-icon"><i class="fas fa-lock"></i></div>
                                <h3>Bảo mật toàn diện</h3>
                                <p>TPM 2.0, FIPS 140-2, Windows Hello sinh trắc học bảo vệ dữ liệu.</p>
                            </article>
                            <article class="th-commercial-card">
                                <div class="th-commercial-icon"><i class="fas fa-gears"></i></div>
                                <h3>Quản trị dễ dàng</h3>
                                <p>Intel vPro Enterprise, chứng nhận ISV — IT quản trị từ xa hiệu quả.</p>
                            </article>
                            <article class="th-commercial-card">
                                <div class="th-commercial-icon"><i class="fas fa-plug"></i></div>
                                <h3>Kết nối toàn diện</h3>
                                <p>LAN, HDMI, Thunderbolt tích hợp — kết nối tức thì, trơn tru.</p>
                            </article>
                            <article class="th-commercial-card">
                                <div class="th-commercial-icon"><i class="fas fa-user-shield"></i></div>
                                <h3>Kiểm soát nội bộ</h3>
                                <p>Windows 11 Pro, BIOS phân quyền, khóa ngoại vi chống thất thoát dữ liệu.</p>
                            </article>
                            <article class="th-commercial-card">
                                <div class="th-commercial-icon"><i class="fas fa-headset"></i></div>
                                <h3>Hỗ trợ chuyên trách</h3>
                                <p>Dịch vụ On-site Service bảo hành tận văn phòng, xử lý sự cố 24/7.</p>
                            </article>
                            <article class="th-commercial-card">
                                <div class="th-commercial-icon"><i class="fas fa-chart-line"></i></div>
                                <h3>Tối ưu ROI</h3>
                                <p>Thiết kế mô-đun nâng cấp RAM/SSD dễ dàng, vòng đời dài.</p>
                            </article>
                        </div>
                    </section>

                </div>{{-- /tab 1 --}}

                {{-- ============ TAB 2 ============ --}}
                <div class="tab-pane fade" id="pane-b2b2" role="tabpanel" aria-labelledby="tab-b2b2">

                    <div>
                        <img loading="lazy" src="/templates/laptopre/assets/images/trang-chu/dai-ly.jpg" alt="Nâng tầm năng suất doanh nghiệp" class="img-fluid rounded">
                    </div>

                    <section class="th-value-grid mt-1">
                        {{-- Cột 1: Lợi nhuận --}}
                        <div class="th-value-col-wrapper">
                            
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-percent"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Biên lợi nhuận hấp dẫn</h4>
                                    <p>Cung cấp mức giá sỉ chạm sàn, đảm bảo biên lợi nhuận tối đa cho Đại lý.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-piggy-bank"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Thưởng tích lũy (Rebate)</h4>
                                    <p>Chương trình hoàn tiền mặt lên đến <strong>1%</strong> dựa trên tổng doanh số nhập.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-hand-holding-usd"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Xoay vòng vốn nhanh</h4>
                                    <p>Cấp hạn mức thanh toán công nợ trả sau <strong>15 - 30 ngày</strong> linh hoạt.</p>
                                    <a href="javascript:void(0)" class="th-infobox-link th-modal-trigger" data-modal="#thModalCongNoDaiLy">Xem điều kiện <i class="fas fa-angle-right"></i></a>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-shield-alt"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Cam kết bảo vệ giá</h4>
                                    <p>An tâm ôm hàng, không lo biến động hay rớt giá của thị trường.</p>
                                </div>
                            </div>
                        </div>

                        {{-- Cột 2: Hỗ trợ Chốt Sale --}}
                        <div class="th-value-col-wrapper">
                            
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-user-tie"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Đồng hành 1:1</h4>
                                    <p>Chuyên viên túc trực check tồn kho, báo giá Real-time giúp đại lý chốt khách ngay.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-industry"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Bao thầu dự án</h4>
                                    <p>Năng lực đặt hàng trực tiếp từ nhà máy, đáp ứng mọi dự án số lượng khổng lồ.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-folder-open"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Kho tài liệu số</h4>
                                    <p>Cung cấp sẵn trọn bộ hình ảnh không logo, bảng thông số chuyên nghiệp.</p>
                                </div>
                            </div>
                        </div>

                        {{-- Cột 3: Vận hành --}}
                        <div class="th-value-col-wrapper">
                            
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-box-tissue"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Mô hình Dropshipping</h4>
                                    <p>Giao hàng giấu tên thẳng đến tay khách cuối. Bảo mật tuyệt đối nguồn nhập.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-exchange-alt"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Không lo đọng vốn</h4>
                                    <p>Cơ chế luân chuyển, thu hồi hoặc phối hợp đẩy bán tồn kho linh hoạt.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-file-invoice"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Pháp lý siêu tốc</h4>
                                    <p>100% hàng VAT. Xử lý xuất hóa đơn, hợp đồng và giấy tờ nhập khẩu kịp thời.</p>
                                </div>
                            </div>
                        </div>

                        {{-- Cột 4: Kỹ thuật --}}
                        <div class="th-value-col-wrapper">
                            
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-user-cog"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Hậu phương vững chắc</h4>
                                    <p>Đội IT trình độ cao sẵn sàng hỗ trợ xử lý sự cố, bảo hành thay cho Đại lý.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-clipboard-check"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Chuẩn thông số hãng</h4>
                                    <p>Cam kết cấu hình chuẩn xác 100%, bảo vệ uy tín của đại lý trước khách hàng.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-user-secret"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Quy tắc bảo mật</h4>
                                    <p>Tuyệt đối không can thiệp, không khai thác thông tin tệp khách hàng của đại lý.</p>
                                </div>
                            </div>
                        </div>
                    </section>

                </div>{{-- /tab 2 --}}

            </div>{{-- /tab-content --}}
        </div>

    {{-- ==================== FORM BÁO GIÁ (Căn giữa) ==================== --}}
    <section id="th-quote" class="th-quote-section border-top">
        <div class="th-container">
            <div class="th-quote-card">
                <div class="th-quote-form th-quote-form-centered">
                    <h3 class="th-quote-title text-center"><i class="fas fa-file-invoice-dollar"></i> Lên đơn & yêu cầu báo giá</h3>
                    <p class="th-quote-desc text-center">
                        Chọn nhanh sản phẩm cần báo giá — chuyên viên dự án phản hồi bảng báo giá tốt nhất trong vòng <strong>30 phút</strong>.
                    </p>

                    <form id="frmCompanyCustomer" method="POST" action="{{ route('ajax.b2b.contact', [], false) }}">
                        @csrf

                        @php
                            $b2bProfileCust = \App\Model\StoreCustomer::currentFromSession();
                            $rawSessPhone = (string) session()->get('current_customer_phone', '');
                            $hasRealB2bPhone = $b2bProfileCust
                                ? $b2bProfileCust->hasRealPhone()
                                : ($rawSessPhone !== '' && strpos($rawSessPhone, 'ZALO_') !== 0);
                            $isLoggedIn = $hasRealB2bPhone;
                            $sessionName = ($b2bProfileCust && !empty($b2bProfileCust->name))
                                ? $b2bProfileCust->name
                                : session()->get('current_customer_name', '');
                            $sessionPhone = $hasRealB2bPhone
                                ? ($b2bProfileCust ? $b2bProfileCust->phone_number : $rawSessPhone)
                                : '';
                            $sessionCompany = $b2bProfileCust ? (string) ($b2bProfileCust->company ?? '') : '';
                            $sessionTaxCode = $b2bProfileCust ? (string) ($b2bProfileCust->masothue ?? '') : '';
                            $sessionEmail = $b2bProfileCust ? (string) ($b2bProfileCust->email ?? '') : '';
                            $sessionGenderVal = ($b2bProfileCust && $b2bProfileCust->gender === 0) ? 'Chị' : 'Anh';
                        @endphp

                        <div class="th-gender-row justify-content-center">
                            <label><input type="radio" name="txtGender" value="Anh" {{ $sessionGenderVal === 'Anh' ? 'checked' : '' }}><span>Anh</span></label>
                            <label><input type="radio" name="txtGender" value="Chị" {{ $sessionGenderVal === 'Chị' ? 'checked' : '' }}><span>Chị</span></label>
                        </div>

                        <div class="th-grid-2">
                            <div class="form-group mb-0 input-icon-wrapper">
                                <input type="text" name="txtCustomerName" id="b2b-name" class="th-input" placeholder="Họ tên người liên hệ (*)" value="{{ $sessionName }}" required>
                            </div>
                            
                            <div style="position: relative;">
                                <!-- Nếu đã đăng nhập: Khóa Readonly và tô màu xanh lá -->
                                <input type="tel" name="txtCustomerMobile" id="b2b-phone" class="th-input" placeholder="Số điện thoại Zalo (*)" value="{{ $sessionPhone }}" 
                                    {{ $isLoggedIn ? 'readonly' : '' }} 
                                    style="{{ $isLoggedIn ? 'background-color: #f0fdf4; color: #059669; font-weight: bold; border-color: #a7f3d0;' : '' }}" required>
                                
                                <!-- Nút thay đổi: Hiện nếu đã đăng nhập, ẩn nếu chưa -->
                                <button type="button" id="btn-change-phone" class="{{ $isLoggedIn ? '' : 'd-none' }}" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); background: #e2e8f0; border: none; color: #1b7ad8; font-weight: 600; font-size: 11px; padding: 4px 8px; border-radius: 4px; cursor: pointer; transition: 0.2s;">Thay đổi</button>
                            </div>
                        </div>

                        <div class="th-mb-3">
                            <input type="text"  name="txtCompanyName"     id="b2b-company" class="th-input" placeholder="Tên công ty / đơn vị / đại lý" value="{{ $sessionCompany }}">
                        </div>
                        <div class="th-mb-3">
                            <input type="text"  name="txtMasothue"        id="b2b-masothue" class="th-input" placeholder="Mã số thuế" value="{{ $sessionTaxCode }}">
                        </div>

                        <div class="th-mb-3">
                            <input type="email" name="txtCustomerEmail"   id="b2b-email"   class="th-input" placeholder="Email nhận báo giá" value="{{ $sessionEmail }}">
                        </div>

                        <div class="th-mb-3 th-product-search-wrap">
                            <label class="th-search-label">
                                <i class="fas fa-search"></i> Tìm sản phẩm cần báo giá
                            </label>

                            <div class="th-search-input-row">
                                <select id="b2b-product-type" class="th-input th-input-select">
                                    <option value="">Tất cả danh mục</option>
                                    <option value="laptop">Laptop</option>
                                    <option value="may-ban">Máy bàn</option>
                                    <option value="man-hinh-may-tinh">Màn hình</option>
                                    <option value="may-in">Máy in</option>
                                </select>
                                <input type="text" id="b2b-product-search" class="th-input" placeholder="Nhập tên hoặc mã sản phẩm..." autocomplete="off">
                                <button type="button" id="b2b-search-btn" class="th-btn-search">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>

                            <div id="b2b-search-result" class="th-search-dropdown" style="display:none;">
                                <div class="th-search-dropdown-header">
                                    <span id="b2b-search-count">0 kết quả</span>
                                    <a href="javascript:void(0)" id="b2b-clear-search" class="th-search-clear">
                                        <i class="fas fa-times"></i> Xóa
                                    </a>
                                </div>
                                <ul id="b2b-search-list" class="th-search-list"></ul>
                                <div id="b2b-search-empty" class="th-search-empty" style="display:none;">
                                    <i class="fas fa-box-open"></i> Không tìm thấy sản phẩm phù hợp.
                                </div>
                            </div>

                            <div class="th-selected-wrap">
                                <label class="th-selected-label">
                                    <i class="fas fa-shopping-cart"></i> Sản phẩm đã chọn <span id="b2b-selected-count" class="th-selected-count">0</span>
                                </label>
                                <ul id="b2b-selected-list" class="th-selected-list"></ul>
                            </div>
                        </div>
                        <div class="th-mb-3">
                            <textarea           name="note"   id="b2b-note"   class="th-input" placeholder="Các yêu cầu khác (nếu có)"></textarea>
                        </div>

                        <button type="button" class="th-btn-submit" id="b2b-submit-btn">
                            <i class="fas fa-paper-plane"></i> GỬI YÊU CẦU CÂN ĐỐI GIÁ
                        </button>

                        <p class="th-secure-note">
                            <i class="fas fa-shield-halved"></i> Thông tin được cam kết bảo mật tuyệt đối.
                        </p>
                    </form>
                </div>
            </div>
        </div>
    </section>
        {{-- ============ SECTION 2: THAM KHẢO SẢN PHẨM ============ --}}
        <section id="tham-khao" class="th-section border-top mt-2 pt-5">
            <div class="th-section-header text-center mb-2">
                <span class="th-section-eyebrow">Hệ sinh thái thiết bị</span>
                <h2 class="th-section-title">Tham khảo sản phẩm</h2>
                <p class="th-section-subtitle">Đầy đủ các thiết bị công nghệ đáp ứng mọi nhu cầu cá nhân, doanh nghiệp và dự án.</p>
            </div>
            
            <div class="th-category-pills">
                <a href="/laptop" target="_blank" class="th-cat-pill"><i class="fas fa-laptop mr-2"></i> Laptop</a>
                <a href="/may-ban" target="_blank" class="th-cat-pill"><i class="fas fa-desktop mr-2"></i> Máy Bàn</a>
                <a href="/phu-kien" target="_blank" class="th-cat-pill"><i class="fas fa-headphones mr-2"></i> Phụ Kiện</a>
                <a href="/phan-mem" target="_blank" class="th-cat-pill"><i class="fab fa-windows mr-2"></i> Phần Mềm</a>
                <a href="/may-in" target="_blank" class="th-cat-pill"><i class="fas fa-print mr-2"></i> Máy In</a>
                <a href="/man-hinh-may-tinh" target="_blank" class="th-cat-pill"><i class="fas fa-tv mr-2"></i> Màn hình</a>
                <a href="/may-tinh-bang" target="_blank" class="th-cat-pill"><i class="fas fa-tablet-alt mr-2"></i> Máy tính bảng</a>
            </div>
        </section>

        {{-- ============ SECTION 3: VỀ CHÚNG TÔI & LIÊN HỆ ============ --}}
        <section id="ve-chung-toi" class="th-section border-top mt-5 pt-5">
            
            <!-- Giới thiệu ngắn -->
            <div class="th-about-split">
                <div class="th-about-text">
                    <span class="th-section-eyebrow">Về chúng tôi</span>
                    <h2 class="th-section-title">Thanh Hương Technology</h2>
                    <p>Khởi nguồn từ đam mê mãnh liệt với sự bền bỉ và ổn định, Thanh Hương Technology kiên định với con đường phân phối máy tính Commercial chuyên dụng. Chúng tôi tự hào mang đến các cỗ máy "huyền thoại" chuẩn quân sự, đảm bảo hệ thống IT của doanh nghiệp bạn hoạt động trơn tru nhất.</p>
                    <p>Với vị thế là đại lý phân phối chính thức của các nhãn hàng công nghệ lớn, điểm tự hào lớn nhất của Thanh Hương chính là <strong>sự tin tưởng tuyệt đối từ đối tác</strong>. Chúng tôi không chỉ bán thiết bị, mà trao gửi sự an tâm thông qua năng lực tư vấn chuyên nghiệp, hậu mãi chu đáo và thấu hiểu sâu sắc hệ thống vận hành.</p>
                </div>
                <div class="th-about-img">
                    <img loading="lazy" src="/templates/laptopre/assets/images/trang-chu/about.jpg" alt="Về Thanh Hương Technology">
                </div>
            </div>

            <!-- 4 Card Liên Hệ (Bắc - Trung 1 - Trung 2 - Nam) -->
            <div class="th-section-header text-center mt-5 mb-4">
                <h2 class="th-section-title">LIÊN HỆ PHÒNG BÁN HÀNG DOANH NGHIỆP B2B</h2>
            </div>

            <div class="th-contact-cards-grid">

                <!-- Miền Trung CS1 -->
                <div class="th-card-wrapper">
                    <div class="th-region-badge">Khu vực Miền Trung</div>
                    <div class="th-contact-box">
                        <div class="th-box-shape">
                            <img src="/templates/laptopre/assets/images/logo-thanh-huong-trang-new.png" alt="Thanh Hương" loading="lazy">
                        </div>
                        <h4 class="th-box-title">PHÒNG DOANH NGHIỆP ĐÀ NẴNG 1</h4>
                        <ul class="th-box-info">
                            <li><i class="fas fa-map-marker-alt"></i> <div><strong>143 Hàm Nghi</strong><br><span>Thanh Khê, TP. Đà Nẵng</span></div></li>
                            <li><i class="fas fa-phone-volume"></i> <div><a href="tel:0949121368" class="text-dark font-weight-bold" style="text-decoration:none;">0949 121 368</a></div></li>
                            <li><i class="fas fa-comment-dots"></i> <div><a href="https://zalo.me/0949121368" target="_blank" style="color: #0068ff; font-weight:bold; text-decoration:none;">Chat Zalo ngay</a></div></li>
                            <li><i class="fas fa-envelope"></i> <div><a href="mailto:sale@laptopre.vn" class="text-dark" style="text-decoration:none;">sale@laptopre.vn</a></div></li>
                        </ul>
                        <div class="th-box-bottom-stripe"></div>
                    </div>
                </div>

                <!-- Miền Trung CS2 -->
                <div class="th-card-wrapper">
                    <div class="th-region-badge">Khu vực Miền Trung</div>
                    <div class="th-contact-box">
                        <div class="th-box-shape">
                            <img src="/templates/laptopre/assets/images/logo-thanh-huong-trang-new.png" alt="Thanh Hương" loading="lazy">
                        </div>
                        <h4 class="th-box-title">PHÒNG DOANH NGHIỆP ĐÀ NẴNG 2</h4>
                        <ul class="th-box-info">
                            <li><i class="fas fa-map-marker-alt"></i> <div><strong>24 Thái Thị Bôi</strong><br><span>Thanh Khê, TP. Đà Nẵng</span></div></li>
                            <li><i class="fas fa-phone-volume"></i> <div><a href="tel:0968886363" class="text-dark font-weight-bold" style="text-decoration:none;">096 888 63 63</a></div></li>
                            <li><i class="fas fa-comment-dots"></i> <div><a href="https://zalo.me/0968886363" target="_blank" style="color: #0068ff; font-weight:bold; text-decoration:none;">Chat Zalo ngay</a></div></li>
                            <li><i class="fas fa-envelope"></i> <div><a href="mailto:sale@laptopre.vn" class="text-dark" style="text-decoration:none;">sale@laptopre.vn</a></div></li>
                        </ul>
                        <div class="th-box-bottom-stripe"></div>
                    </div>
                </div>

                <!-- Miền Bắc -->
                <div class="th-card-wrapper">
                    <div class="th-region-badge">Khu vực Miền Bắc</div>
                    <div class="th-contact-box">
                        <div class="th-box-shape">
                            <img src="/templates/laptopre/assets/images/logo-thanh-huong-trang-new.png" alt="Thanh Hương" loading="lazy">
                        </div>
                        <h4 class="th-box-title">PHÒNG DOANH NGHIỆP HÀ NỘI</h4>
                        <ul class="th-box-info">
                            <li><i class="fas fa-map-marker-alt"></i> <div><strong>22 ngõ 178 Thái Hà</strong><br><span>Đống Đa, Hà Nội</span></div></li>
                            <li><i class="fas fa-phone-volume"></i> <div><a href="tel:0969936777" class="text-dark font-weight-bold" style="text-decoration:none;">096 9936 777</a></div></li>
                            <li><i class="fas fa-comment-dots"></i> <div><a href="https://zalo.me/0969936777" target="_blank" style="color: #0068ff; font-weight:bold; text-decoration:none;">Chat Zalo ngay</a></div></li>
                            <li><i class="fas fa-envelope"></i> <div><a href="mailto:sale@laptopre.vn" class="text-dark" style="text-decoration:none;">sale@laptopre.vn</a></div></li>
                        </ul>
                        <div class="th-box-bottom-stripe"></div>
                    </div>
                </div>

                <!-- Miền Nam -->
                <div class="th-card-wrapper">
                    <div class="th-region-badge">Khu vực Miền Nam</div>
                    <div class="th-contact-box">
                        <div class="th-box-shape">
                            <img src="/templates/laptopre/assets/images/logo-thanh-huong-trang-new.png" alt="Thanh Hương" loading="lazy">
                        </div>
                        <h4 class="th-box-title">PHÒNG DOANH NGHIỆP TP.HCM</h4>
                        <ul class="th-box-info">
                            <li><i class="fas fa-map-marker-alt"></i> <div><strong>51 đường A4</strong><br><span>Bảy Hiền, Tân Bình, TP.HCM</span></div></li>
                            <li><i class="fas fa-phone-volume"></i> <div><a href="tel:0345674889" class="text-dark font-weight-bold" style="text-decoration:none;">0345 674 889</a></div></li>
                            <li><i class="fas fa-comment-dots"></i> <div><a href="https://zalo.me/0345674889" target="_blank" style="color: #0068ff; font-weight:bold; text-decoration:none;">Chat Zalo ngay</a></div></li>
                            <li><i class="fas fa-envelope"></i> <div><a href="mailto:sale@laptopre.vn" class="text-dark" style="text-decoration:none;">sale@laptopre.vn</a></div></li>
                        </ul>
                        <div class="th-box-bottom-stripe"></div>
                    </div>
                </div>
            </div>

        </section>

    </div>

    {{-- ==================== ĐỐI TÁC CUNG CẤP ==================== --}}
    <section id="doi-tac" class="th-section th-section--white mt-5 border-top">
        <div class="th-container th-text-center">
            <h2 class="th-section-title th-section-title--dark">Đối tác cung cấp chính hãng</h2>
            <div class="th-brands-row th-brands-row--color">
                @foreach($brands ?? [] as $brand)
                    @php $abLogo = th_brand_chip_logo($brand, $brands ?? null); @endphp
                    <img loading="lazy" src="{{ $abLogo ?: ($brand->image_logo ? '/upload/' . $brand->image_logo : '') }}"
                         alt="{{ $brand->slug ?? 'Thương hiệu' }}"
                         class="th-brand-img"
                         title="{{ $brand->slug ?? '' }}">
                @endforeach
            </div>
        </div>
    </section>


</div>

{{-- ==================== CÁC MODAL HỆ THỐNG ==================== --}}

{{-- 1. MODAL XÁC THỰC ZALO CHO FORM B2B --}}
<div class="modal fade th-modal" id="b2bZaloAuthModal" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 16px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
            <div class="modal-header d-flex align-items-center justify-content-between" style="background: #fff; border-bottom: 1px solid #f0f0f0; padding: 15px 20px; border-radius: 16px 16px 0 0;">
                <h5 class="modal-title" id="b2bModalTitle" style="font-weight: 700; font-size: 16px; margin: 0; color: #111;">
                    @if(session()->has('current_customer_phone'))
                        <i class="fas fa-file-invoice-dollar text-primary mr-2"></i> Gửi yêu cầu báo giá B2B
                    @else
                        <i class="fas fa-shield-alt text-primary mr-2"></i> Xác thực số điện thoại
                    @endif
                </h5>
                <button type="button" class="close" data-dismiss="modal" style="color: #333; opacity: 0.8; outline: none; padding: 0; margin: 0;">&times;</button>
            </div>
            
            <div class="modal-body p-3 text-center" style="background: #fff; border-radius: 0 0 16px 16px;">
                
                <!-- STEP 1: NHẬP MÃ OTP -->
                <div id="b2b-step-otp">
                    <div class="mb-4">
                        <img loading="lazy" src="/templates/laptopre/assets/images/zalo.png" style="width: 50px; margin-bottom: 15px;" alt="Zalo">
                        <h5 style="font-weight: 700; color: #1b7ad8;">Nhập mã xác nhận qua Zalo</h5>
                        <p style="color: #64748b; font-size: 13.5px;">Mã OTP gồm 6 chữ số đã được gửi qua Zalo đến số <strong id="b2b_display_phone" style="color: #d70018;"></strong></p>
                    </div>
                    
                    <div class="form-group mb-4">
                        <input type="text" id="b2b_otp_input" class="form-control mx-auto" placeholder="Quý khách vui lòng nhập mã OTP" maxlength="6" style="height: 50px; border-radius: 8px; font-size: 24px; font-weight: bold; text-align: center; letter-spacing: 4px; width: 100%;">
                    </div>
                    
                    <button type="button" id="btn-b2b-verify-otp" class="btn btn-block text-white" style="height: 48px; border-radius: 8px; font-weight: bold; font-size: 15px; background: #48a3f6; transition: 0.2s;">
                        XÁC NHẬN MÃ OTP
                    </button>
                </div>

                <!-- STEP 2: XÁC NHẬN THÔNG TIN BÁO GIÁ LẠI LẦN CUỐI -->
                <div id="b2b-step-confirm" style="display: none;">
                    <div class="mb-3">
                        <!-- <div style="width: 50px; height: 50px; background: #d1fae5; color: #059669; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px; margin: 0 auto 10px;">
                            <i class="fas fa-check"></i>
                        </div> -->
                        <h5 style="font-weight: 700; color: #059669; margin-bottom: 5px;">Xác thực thành công!</h5>
                        <p style="color: #64748b; font-size: 13px;">Vui lòng kiểm tra lại thông tin trước khi gửi yêu cầu báo giá.</p>
                    </div>
                    
                    <!-- Bố cục nút bấm mới -->
                    <div class="th-b2b-actions-wrapper">
                        <!-- Hàng 1: Nút phụ -->
                        <div class="th-b2b-actions-grid">
                            <button type="button" id="btn-b2b-download" class="th-btn-modern th-btn-outline">
                                <i class="fas fa-file-excel text-success"></i> Tải yêu cầu báo giá
                            </button>
                            <button type="button" id="btn-b2b-copy" class="th-btn-modern th-btn-outline">
                                <i class="fas fa-copy text-info"></i> Copy yêu cầu báo giá 
                            </button>
                        </div>
                        
                        <!-- Hàng 2: Nút Gửi Chính -->
                        <button type="button" id="btn-b2b-final-submit" class="th-btn-modern th-btn-primary">
                            <i class="fas fa-paper-plane"></i> Gửi Yêu Cầu Báo Giá
                        </button>
                        
                    </div>
                    
                    <!-- Khung Review (Đã bỏ Scroll) -->
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 15px; margin-bottom: 20px; text-align: left; font-size: 13.5px;">
                        
                        <h6 style="color: #1b7ad8; font-weight: 700; border-bottom: 1px solid #e2e8f0; padding-bottom: 8px; margin-bottom: 10px;">Thông tin liên hệ</h6>
                        <div style="margin-bottom: 6px;"><strong>Khách hàng:</strong> <span id="b2b-confirm-name"></span></div>
                        <div style="margin-bottom: 6px;"><strong>SĐT:</strong> <span id="b2b-confirm-phone"></span> <i class="fas fa-check-circle text-success ml-1" title="Đã xác thực"></i></div>
                        <div style="margin-bottom: 6px;"><strong>Công ty:</strong> <span id="b2b-confirm-company"></span></div>
                        <div style="margin-bottom: 6px;"><strong>MST:</strong> <span id="b2b-confirm-tax"></span></div>
                        <div style="margin-bottom: 6px;"><strong>Email:</strong> <span id="b2b-confirm-email"></span></div>
                        <div style="margin-bottom: 15px;"><strong>Ghi chú:</strong> <span id="b2b-confirm-note" style="color: #d70018; font-style: italic;"></span></div>

                        <h6 style="color: #1b7ad8; font-weight: 700; border-bottom: 1px solid #e2e8f0; padding-bottom: 8px; margin-bottom: 10px;">Danh sách sản phẩm</h6>
                        <div id="b2b-confirm-products">
                            <!-- JS Sẽ Render Danh Sách Sản Phẩm Vào Đây -->
                        </div>
                    </div>
                    <div class="th-b2b-actions-wrapper">
                        <!-- Hàng 3: Nút Sửa -->
                        <button type="button" id="btn-b2b-edit-info" class="th-btn-modern th-btn-text mt-2">
                            <i class="fas fa-edit"></i> Quay lại sửa thông tin
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade th-modal" id="thModalArticle" tabindex="-1" role="dialog" aria-labelledby="thModalArticleTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="thModalArticleTitle">
                    <i class="fas fa-lightbulb"></i> Nâng Tầm Năng Suất Doanh Nghiệp
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Đóng">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body th-modal-body">
                <div class="th-modal-hero">
                    <img loading="lazy" src="/templates/laptopre/assets/images/trang-chu/banner-chinh-sach-doanh-nghiep.jpg" alt="Nâng tầm năng suất doanh nghiệp" class="img-fluid">
                </div>

                <h2 class="th-modal-h2">Khi Mỗi Phút Làm Việc Của Nhân Sự Đều Quý Giá</h2>
                <p>Trong môi trường kinh doanh hiện đại, mỗi giây phút làm việc của nhân sự đều là một khoản đầu tư của doanh nghiệp. Nhưng liệu công cụ họ đang sử dụng có đang thực sự hỗ trợ họ làm việc lâu hơn, hiệu quả hơn, hay đang âm thầm làm giảm đi năng suất đó?</p>
                <p>Chúng tôi hiểu rằng, đối với một doanh nghiệp, một chiếc máy tính không chỉ là một thiết bị, mà là cam kết về hiệu suất hoạt động liên tục. Đó là lý do tại sao dòng máy tính <strong>business chuyên dụng</strong> của chúng tôi được thiết kế để giải quyết bài toán: <em>Làm sao giúp mỗi nhân sự làm việc lâu hơn, bền bỉ hơn mà vẫn an toàn và thoải mái nhất?</em></p>

                <h3 class="th-modal-h3">Bí quyết nằm ở sự tối ưu sâu và tích hợp các tiêu chuẩn thương mại khắt khe</h3>
                <div class="th-modal-feature-grid">
                    <div class="th-modal-feature">
                        <i class="fas fa-shield-halved"></i>
                        <h4>Bền Bỉ &amp; Ổn Định Tuyệt Đối</h4>
                        <p>Không lỗi vặt, hoạt động trơn tru dưới mọi điều kiện (với các chứng nhận như MIL-STD-810H và Energy Star), giúp nhân sự không bị gián đoạn công việc vì sự cố máy móc.</p>
                    </div>
                    <div class="th-modal-feature">
                        <i class="fas fa-eye"></i>
                        <h4>Tối Ưu Cho Sức Khỏe &amp; Sự Tập Trung</h4>
                        <p>Tích hợp màn hình Eyesafe Certified 2.0 và TÜV Rheinland Low Blue Light, cùng độ ồn thấp (ISO 7779/9296), nhân sự có thể ngồi lâu hơn với máy tính mà không bị mỏi mắt hay phân tâm.</p>
                    </div>
                    <div class="th-modal-feature">
                        <i class="fas fa-lock"></i>
                        <h4>Bảo Mật Toàn Diện, An Tâm Làm Việc</h4>
                        <p>Discrete TPM 2.0, FIPS 140-2 và các giải pháp sinh trắc học bảo vệ tài sản dữ liệu của doanh nghiệp ở mức cao nhất.</p>
                    </div>
                    <div class="th-modal-feature">
                        <i class="fas fa-gears"></i>
                        <h4>Đồng Bộ &amp; Quản Lý Dễ Dàng</h4>
                        <p>Được ISV Certified tương thích hoàn hảo với phần mềm chuyên dụng và vận hành hiệu quả với Intel vPro® Enterprise, giúp hệ thống thiết bị đồng bộ, dễ dàng bảo trì từ xa.</p>
                    </div>
                </div>

                <h3 class="th-modal-h3">Tại sao hiệu quả sẽ gấp bội nếu doanh nghiệp của bạn càng lớn?</h3>
                <p>Câu trả lời nằm ở bài toán nhân năng suất. Hãy tưởng tượng nếu một thiết bị tối ưu giúp một nhân sự tiết kiệm được <strong>1 tiếng làm việc hiệu quả mỗi ngày</strong>. Nếu công ty bạn có 100 nhân sự, đó là 100 tiếng làm việc thêm mỗi ngày – một con số khổng lồ cho hiệu quả hoạt động tập thể mà không cần tuyển thêm người.</p>

                <div class="th-modal-quote">
                    <i class="fas fa-quote-left"></i>
                    <p>Đừng chỉ mua máy tính. Hãy đầu tư vào một <strong>giải pháp hiệu suất bền vững</strong> cho tương lai doanh nghiệp.</p>
                </div>

                <div class="th-modal-three-cols">
                    <div class="th-modal-three-col">
                        <i class="fas fa-lock"></i>
                        <h5>Mua sự an tâm</h5>
                        <p>Bảo mật TPM 2.0 và vPro giúp sếp không lo mất dữ liệu, IT nhàn nhã bề mặt hệ thống.</p>
                    </div>
                    <div class="th-modal-three-col">
                        <i class="fas fa-bolt"></i>
                        <h5>Mua hiệu suất</h5>
                        <p>Nhân sự cày việc cả ngày không mỏi mắt (Low Blue Light), máy không ồn, chạy phần mềm nặng không lo giật lag (ISV Certified).</p>
                    </div>
                    <div class="th-modal-three-col">
                        <i class="fas fa-shield-halved"></i>
                        <h5>Mua độ bền</h5>
                        <p>Quăng quật không hỏng (chuẩn quân sự), tiết kiệm tiền điện và chi phí thay mới.</p>
                    </div>
                </div>

                <p>Khởi nguồn từ đam mê mãnh liệt với sự bền bỉ và ổn định, Thanh Hương Technology ngay từ khi thành lập đã kiên định với con đường phân phối máy tính Commercial chuyên dụng. Chúng tôi bị chinh phục bởi chất lượng vượt trội của các cỗ máy <strong>"huyền thoại"</strong> như Lenovo ThinkPad, Lenovo ThinkStation, Lenovo Thinkbook, HP EliteBook, HP ZBook, Workstation hay ASUS ExpertBook, ExpertCenter, Dell Latitude, Dell Precision…</p>
                <div class="th-modal-hero">
                    <img loading="lazy" src="/templates/laptopre/assets/images/trang-chu/banner-thiet-bi-cntt.jpg" alt="Thiết bị IT chính hãng tại Thanh Hương" class="img-fluid">
                </div>
                <p>Với vị thế là đơn vị phân phối hàng đầu thị trường, là đối tác và là đại lý chính thức của các nhãn hàng lớn như Lenovo, Asus, HP…, điểm tự hào lớn nhất của Thanh Hương chính là <strong>sự tin tưởng tuyệt đối từ khách hàng</strong>. Khách hàng chọn chúng tôi không chỉ vì sản phẩm, mà bởi năng lực tư vấn chuyên nghiệp, thấu hiểu sâu sắc hệ thống vận hành.</p>

                <div class="th-modal-cta">
                    <h4>Thanh Hương Technology — Trao gửi sự an tâm và giải pháp tối ưu</h4>
                    <button type="button" class="th-modal-cta-btn th-modal-scroll" data-scroll-target="#th-quote">
                        <i class="fas fa-paper-plane"></i> Nhận tư vấn ngay
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade th-modal" id="thModalCongNoB2B" tabindex="-1" role="dialog" aria-labelledby="thModalCongNoB2BTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="thModalCongNoB2BTitle">
                    <i class="fas fa-hand-holding-usd"></i> Điều kiện công nợ B2B
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Đóng">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p class="th-modal-lead">Doanh nghiệp cần đáp ứng các điều kiện sau để được cấp hạn mức công nợ 15 - 30 ngày:</p>
                <div class="th-modal-requirement">
                    <div class="th-modal-req-num">1</div>
                    <div class="th-modal-req-body">
                        <h4>Lịch sử giao dịch</h4>
                        <p>Đã hoàn tất thanh toán tối thiểu từ <strong>03 đến 05 đơn hàng đầu tiên</strong>.</p>
                    </div>
                </div>
                <div class="th-modal-requirement">
                    <div class="th-modal-req-num">2</div>
                    <div class="th-modal-req-body">
                        <h4>Hồ sơ pháp lý</h4>
                        <p>Giấy phép ĐKKD, hoạt động ổn định <strong>01 năm trở lên</strong>. Có ký kết Hợp đồng Nguyên tắc.</p>
                    </div>
                </div>
                <div class="th-modal-requirement">
                    <div class="th-modal-req-num">3</div>
                    <div class="th-modal-req-body">
                        <h4>Thẩm định &amp; Cấp hạn mức</h4>
                        <p>Hạn mức và thời gian công nợ được bộ phận Kế toán rà soát và phê duyệt bằng văn bản.</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-primary th-modal-scroll" data-scroll-target="#th-quote">
                    <i class="fas fa-paper-plane"></i> Yêu cầu tư vấn
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade th-modal" id="thModalCongNoDaiLy" tabindex="-1" role="dialog" aria-labelledby="thModalCongNoDaiLyTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="thModalCongNoDaiLyTitle">
                    <i class="fas fa-handshake"></i> Điều kiện công nợ Đại lý
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Đóng">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p class="th-modal-lead">Đại lý cần đáp ứng các điều kiện sau để được cấp hạn mức công nợ 15 - 30 ngày, chủ động dòng tiền 100%:</p>
                <div class="th-modal-requirement">
                    <div class="th-modal-req-num">1</div>
                    <div class="th-modal-req-body">
                        <h4>Lịch sử giao dịch</h4>
                        <p>Đã hoàn tất thanh toán tối thiểu từ <strong>03 đến 05 đơn hàng đầu tiên</strong>.</p>
                    </div>
                </div>
                <div class="th-modal-requirement">
                    <div class="th-modal-req-num">2</div>
                    <div class="th-modal-req-body">
                        <h4>Hồ sơ pháp lý</h4>
                        <p>Giấy phép ĐKKD, hoạt động ổn định <strong>01 năm trở lên</strong>. Có ký kết Hợp đồng Nguyên tắc.</p>
                    </div>
                </div>
                <div class="th-modal-requirement">
                    <div class="th-modal-req-num">3</div>
                    <div class="th-modal-req-body">
                        <h4>Thẩm định &amp; Cấp hạn mức</h4>
                        <p>Hạn mức và thời gian công nợ được bộ phận Kế toán rà soát và phê duyệt bằng văn bản.</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-primary th-modal-scroll" data-scroll-target="#th-quote">
                    <i class="fas fa-handshake"></i> Đăng ký làm đại lý
                </button>
            </div>
        </div>
    </div>
</div>
@stop

@section('footer')
<script>
jQuery(function($){
    const SEARCH_URL = "{{ route('ajax.b2b.search', [], false) }}";
    const SEARCH_MIN = 2;
    const DEBOUNCE_MS = 300;
    let debounceTimer;

    const $type     = $('#b2b-product-type');
    const $keyword  = $('#b2b-product-search');
    const $btn      = $('#b2b-search-btn');
    const $dropdown = $('#b2b-search-result');
    const $list     = $('#b2b-search-list');
    const $empty    = $('#b2b-search-empty');
    const $count    = $('#b2b-search-count');
    const $clear    = $('#b2b-clear-search');
    const $selList  = $('#b2b-selected-list');
    const $selCnt   = $('#b2b-selected-count');

    const selectedMap = new Map();

    function escapeHtml(s){
        return String(s||'').replace(/[&<>"']/g, c => (
            {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]
        ));
    }

    /**
     * Chuẩn hoá dữ liệu 1 sản phẩm trả về từ server.
     * Server đang query từ bảng Configs → id chính là config_id.
     * Đồng thời bổ sung product_id (lấy từ config->color->product).
     */
    function normalizeProduct(p){
        return Object.assign({}, p, {
            id : parseInt(p.id || p.config_id || 0, 10), // giữ tương thích ngược
            config_id  : parseInt(p.config_id || p.id || 0, 10), // ưu tiên config_id
            product_id : parseInt(p.product_id || (p.color && p.color.product_id) || 0, 10)
        });
    }

    function renderDropdown(items){
        $list.empty();
        if(!items || !items.length){
            $empty.show();
            $count.text('0 kết quả');
            return;
        }
        $empty.hide();
        $count.text(items.length + ' kết quả');
        items.forEach(raw => {
            const p  = normalizeProduct(raw);
            const isSel = selectedMap.has(p.id);
            const cfgId = p.config_id || '';
            const li = $(`
                <li class="th-search-item ${isSel ? 'is-selected' : ''}"
                    data-id="${p.id}"
                    data-config-id="${cfgId}"
                    data-product-id="${p.product_id || ''}">
                    <img loading="lazy" src="${p.image || '/templates/laptopre/assets/images/default-laptop.jpg'}" alt="${escapeHtml(p.name)}" class="th-search-img">
                    <div class="th-search-info">
                        <p class="th-search-name">${escapeHtml(p.name)}</p>
                        <p class="th-search-meta">
                            <span class="th-search-sku">${escapeHtml(p.sku || '')}</span>
                            <span class="th-search-price">${p.price ? p.price : 'Liên hệ'}</span>
                        </p>
                    </div>
                    <button type="button" class="th-search-add ${isSel ? 'is-added' : ''}" aria-label="Thêm">
                        <i class="fas ${isSel ? 'fa-check' : 'fa-plus'}"></i>
                    </button>
                </li>
            `);
            li.find('.th-search-add').on('click', function(e){
                e.stopPropagation();
                toggleSelect(p);
            });
            li.on('click', function(){ toggleSelect(p); });
            $list.append(li);
        });
    }

    function renderSelected(){
        $selList.empty();
        selectedMap.forEach(raw => {
            const p     = normalizeProduct(raw);
            const cfgId = p.config_id || '';
            const li = $(`
                <li class="th-selected-item" data-id="${p.id}" data-config-id="${cfgId}" data-product-id="${p.product_id || ''}">
                    <img src="${p.image || '/templates/laptopre/assets/images/default-laptop.jpg'}" alt="${escapeHtml(p.name)}" class="th-selected-img lazyloaded">
                    <div class="th-selected-info">
                        <p class="th-selected-name">${escapeHtml(p.name)}</p>
                        <input type="hidden" name="product_ids[]" value="${p.id}">
                        <input type="hidden" name="product_config_ids[]" value="${cfgId}">
                        <input type="hidden" name="product_product_ids[]" value="${p.product_id || ''}">
                        <div class="th-selected-qty">
                            <button type="button" class="th-qty-btn" data-act="minus">−</button>
                            <input type="number" name="product_qty[${p.id}]" value="1" min="1" max="999" class="th-qty-input">
                            <button type="button" class="th-qty-btn" data-act="plus">+</button>
                        </div>
                    </div>
                    <button type="button" class="th-selected-remove" aria-label="Xóa">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </li>
            `);
            li.find('.th-qty-btn').on('click', function(){
                const $inp = li.find('.th-qty-input');
                let v = parseInt($inp.val()||1,10);
                if($(this).data('act')==='plus') v++;
                else v = Math.max(1, v-1);
                $inp.val(v);
            });
            li.find('.th-selected-remove').on('click', function(){
                selectedMap.delete(p.id);
                renderSelected();
                refreshDropdownSelection();
            });
            $selList.append(li);
        });
        $selCnt.text(selectedMap.size);
    }

    function refreshDropdownSelection(){
        $list.find('.th-search-item').each(function(){
            const id = parseInt($(this).data('id'),10);
            if(selectedMap.has(id)) $(this).addClass('is-selected').find('.th-search-add').addClass('is-added').html('<i class="fas fa-check"></i>');
            else $(this).removeClass('is-selected').find('.th-search-add').removeClass('is-added').html('<i class="fas fa-plus"></i>');
        });
    }

    function toggleSelect(p){
        const np = normalizeProduct(p);
        if(selectedMap.has(np.id)) selectedMap.delete(np.id);
        else selectedMap.set(np.id, np);
        renderSelected();
        refreshDropdownSelection();
    }

    /**
     * Lấy danh sách sản phẩm kèm qty + config_id để gửi server.
     * Dùng chung cho cả 2 luồng: tải Excel và submit form.
     */
    function getSelectedPayload(){
        return Array.from(selectedMap.values()).map(raw => {
            const p = normalizeProduct(raw);
            return {
                id         : p.id,
                config_id  : p.config_id || null,
                product_id : p.product_id || null,
                qty        : parseInt($('input[name="product_qty['+p.id+']"]').val() || 1, 10)
            };
        });
    }

    function doSearch(){
        const kw = $keyword.val().trim();
        const type = $type.val();
        if(kw.length < SEARCH_MIN && !type){
            $dropdown.hide();
            return;
        }
        $.ajax({
            url: SEARCH_URL,
            type: 'GET',
            data: { keyword: kw, type: type, limit: 30 },
            dataType: 'json',
            beforeSend: function(){
                $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
            },
            success: function(res){ renderDropdown(res.data || []); $dropdown.show(); },
            error: function(){
                $list.empty();
                $empty.show().html('<i class="fas fa-exclamation-triangle"></i> Lỗi kết nối, vui lòng thử lại.');
                $count.text('0 kết quả');
                $dropdown.show();
            },
            complete: function(){
                $btn.prop('disabled', false).html('<i class="fas fa-search"></i>');
            }
        });
    }

    $keyword.on('input', function(){
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(doSearch, DEBOUNCE_MS);
    });
    $type.on('change', doSearch);
    $btn.on('click', doSearch);
    $clear.on('click', function(){
        $keyword.val('');
        $type.val('');
        $dropdown.hide();
        $keyword.focus();
    });

    $(document).on('click', function(e){
        if(!$(e.target).closest('.th-product-search-wrap').length){
            $dropdown.hide();
        }
    });

    // ========================================================================
    // LUỒNG XÁC THỰC ZALO OTP VÀ GỬI YÊU CẦU B2B
    // ========================================================================
    
    let loggedInPhone = "{{ session()->get('current_customer_phone', '') }}";
    let isPhoneVerified = (loggedInPhone !== "") ? true : false;

    function populateConfirmModal() {
        let gender = $('input[name="txtGender"]:checked').val() || '';
        let name = $('#b2b-name').val() || '';
        
        $('#b2b-confirm-name').text(gender + ' ' + name);
        $('#b2b-confirm-phone').text($('#b2b-phone').val());
        $('#b2b-confirm-company').text($('#b2b-company').val() || 'Không cung cấp');
        $('#b2b-confirm-tax').text($('#b2b-masothue').val() || 'Không cung cấp');
        $('#b2b-confirm-email').text($('#b2b-email').val() || 'Không cung cấp');
        $('#b2b-confirm-note').text($('#b2b-note').val() || 'Không có');

        let prodHtml = '';
        if (selectedMap.size > 0) {
            selectedMap.forEach(raw => {
                const p = normalizeProduct(raw);
                let qty = $('input[name="product_qty['+p.id+']"]').val() || 1;
                prodHtml += `
                    <div style="border-bottom: 1px dashed #e2e8f0; padding: 6px 0; display: flex; justify-content: space-between; align-items: center;">
                        <div style="font-weight: 600; color: #1e293b; font-size: 12.5px; padding-right: 10px;">
                            ${escapeHtml(p.name)}
                            ${p.config_id ? `<span style="font-size: 10px; color: #94a3b8; margin-left: 6px;">#${p.config_id}</span>` : ''}
                        </div>
                        <div style="font-size: 12px; color: #1b7ad8; white-space: nowrap;">SL: <strong style="font-size: 14px;">${qty}</strong></div>
                    </div>`;
            });
        } else {
            prodHtml = '<div style="color: #64748b; font-style: italic;">Chưa chọn sản phẩm cụ thể (Cần tư vấn chung)</div>';
        }
        $('#b2b-confirm-products').html(prodHtml);
    }

    // 1. KHI BẤM NÚT "GỬI YÊU CẦU BÁO GIÁ" DƯỚI FORM
    $('#b2b-submit-btn').on('click', function(){
        const name  = $('#b2b-name').val().trim();
        const phone = $('#b2b-phone').val().trim();
        const token = $('input[name="_token"]').val();
        const email = $('#b2b-email').val().trim();

        if(!name){ alert('Vui lòng nhập Họ và Tên!'); $('#b2b-name').focus(); return; }
        if(!phone || phone.length < 9){ alert('Vui lòng nhập Số điện thoại hợp lệ!'); $('#b2b-phone').focus(); return; }
        
        if (email !== '') {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                alert('Định dạng Email không hợp lệ. Vui lòng kiểm tra lại!');
                $('#b2b-email').focus();
                return;
            }
        }

        if(selectedMap.size === 0){
            if(!confirm('Bạn chưa chọn sản phẩm nào. Vẫn gửi yêu cầu báo giá?')) return;
        }

        if (loggedInPhone !== "" && phone === loggedInPhone) {
            isPhoneVerified = true;
        }

        if (!isPhoneVerified) {
            const $btn = $(this);
            const orig = $btn.html();
            $btn.html('<i class="fas fa-spinner fa-spin"></i> ĐANG KIỂM TRA...').prop('disabled', true);

            $.ajax({
                url: "{{ route('ajax.send_zalo_otp', [], false) }}", 
                type: 'POST',
                data: { phone: phone, name: name, _token: token },
                dataType: 'json',
                success: function(res) {
                    $btn.html(orig).prop('disabled', false);
                    if (res.success) {
                        $('#b2bModalTitle').html('<i class="fas fa-shield-alt text-primary mr-2"></i> Xác thực số điện thoại');
                        $('#b2b-step-otp').show();
                        $('#b2b-step-confirm').hide();
                        $('#b2b_otp_input').val('');
                        $('#b2b_display_phone').text(phone);
                        $('#b2bZaloAuthModal').modal('show');
                    } else {
                        $('#b2bModalTitle').html('<i class="fas fa-file-invoice-dollar text-primary mr-2"></i> Gửi yêu cầu báo giá B2B');
                        alert(res.message || 'Không thể gửi mã Zalo. Vui lòng kiểm tra lại Số điện thoại.');
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 429) {
                        alert('Bạn thao tác quá nhanh. Vui lòng chờ 1 phút rồi thử lại.');
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        alert(xhr.responseJSON.message);
                    } else {
                        alert('Lỗi kết nối mạng, vui lòng thử lại sau!');
                    }
                    $btn.html(orig).prop('disabled', false);
                }
            });
        } else {
            populateConfirmModal();
            $('#b2b-step-otp').hide();
            $('#b2b-step-confirm').show();
            $('#b2bZaloAuthModal').modal('show');
        }
    });

    // 2. KHI BẤM "XÁC NHẬN MÃ OTP" TRONG MODAL
    $('#btn-b2b-verify-otp').on('click', function() {
        const phone = $('#b2b-phone').val().trim();
        const name = $('#b2b-name').val().trim();
        const otp = $('#b2b_otp_input').val().trim();
        const token = $('input[name="_token"]').val();

        if (otp.length < 6) {
            alert('Vui lòng nhập đủ 6 số OTP.');
            $('#b2b_otp_input').focus();
            return;
        }

        const $btn = $(this);
        const orig = $btn.html();
        $btn.html('<i class="fas fa-spinner fa-spin"></i> ĐANG XÁC THỰC...').prop('disabled', true);

        $.ajax({
            url: "{{ route('ajax.verify_zalo_otp', [], false) }}",
            type: 'POST',
            data: { phone: phone, name: name, otp: otp, _token: token },
            dataType: 'json',
            success: function(res) {
                $btn.html(orig).prop('disabled', false);
                if (res.success) {
                    loggedInPhone = phone;
                    isPhoneVerified = true;
                    $('#b2b-phone').prop('readonly', true).css({
                        'background-color': '#f0fdf4',
                        'color': '#059669',
                        'font-weight': 'bold',
                        'border-color': '#a7f3d0'
                    });
                    $('#btn-change-phone').removeClass('d-none');
                    $('#b2bModalTitle').html('<i class="fas fa-file-invoice-dollar text-primary mr-2"></i> Gửi yêu cầu báo giá B2B');
                    populateConfirmModal();
                    $('#b2b-step-otp').hide();
                    $('#b2b-step-confirm').fadeIn();

                } else {
                    alert(res.message || 'Mã OTP không hợp lệ!');
                }
            },
            error: function(xhr) {
                if (xhr.status === 429) {
                    alert('Bạn đã thử quá nhiều lần. Vui lòng chờ 1 phút rồi thử lại.');
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    alert(xhr.responseJSON.message);
                } else {
                    alert('Lỗi kết nối, vui lòng thử lại!');
                }
                $btn.html(orig).prop('disabled', false);
            }
        });
    });

    // 3. KHI KHÁCH BẤM "SỬA THÔNG TIN" TRONG MODAL BƯỚC 2
    $('#btn-b2b-edit-info').on('click', function() {
        $('#b2bZaloAuthModal').modal('hide'); 
    });

    // 4. KHI KHÁCH BẤM "GỬI YÊU CẦU NGAY" TRONG MODAL BƯỚC 2
    $('#btn-b2b-final-submit').on('click', function() {
        $('#b2bZaloAuthModal').modal('hide');
        executeSubmitB2BForm();
    });

    // ========================================================================
    // 5. NÚT "TẢI FILE BÁO GIÁ" - gọi server xuất Excel (có config_id)
    // ========================================================================
    $('#btn-b2b-download').on('click', function() {
        const $btn = $(this);
        const token = $('input[name="_token"]').val();

        // Lấy danh sách sản phẩm đã chọn (kèm qty + config_id) — bắt buộc
        const products = getSelectedPayload();

        if (products.length === 0) {
            if (!confirm('Bạn chưa chọn sản phẩm nào. File Excel sẽ trống phần sản phẩm. Vẫn tải?')) {
                return;
            }
        }

        const info = {
            gender: $('input[name="txtGender"]:checked').val() || 'Anh/Chị',
            name: $('#b2b-name').val().trim(),
            phone: $('#b2b-phone').val().trim(),
            company: $('#b2b-company').val().trim(),
            masothue: $('#b2b-masothue').val().trim(),
            email: $('#b2b-email').val().trim(),
            note: $('#b2b-note').val().trim(),
        };

        const orig = $btn.html();
        $btn.html('<i class="fas fa-spinner fa-spin"></i><span>ĐANG TẠO FILE...</span>').prop('disabled', true);

        $.ajax({
            url: "{{ route('ajax.b2b.export_excel', [], false) }}",
            type: 'POST',
            data: {
                _token: token,
                info: info,
                products: products
            },
            xhrFields: { responseType: 'blob' },
            success: function(blob, textStatus, jqXHR) {
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                const today = new Date();
                const pad = n => n < 10 ? '0' + n : n;
                const fname = 'BaoGia_' + info.phone.replace(/[^0-9]/g, '') + '_' + today.getFullYear() + pad(today.getMonth()+1) + pad(today.getDate()) + '.xlsx';
                a.download = fname;
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                window.URL.revokeObjectURL(url);

                $btn.html('<i class="fas fa-check-circle"></i><span>ĐÃ TẢI FILE</span>')
                    .addClass('th-b2b-btn--success-flash');
                setTimeout(() => {
                    $btn.html(orig).removeClass('th-b2b-btn--success-flash').prop('disabled', false);
                }, 2200);
            },
            error: function(xhr) {
                $btn.html(orig).prop('disabled', false);
                let msg = 'Không thể tải file. Vui lòng thử lại sau.';
                if (xhr.status === 422 && xhr.responseText) {
                    try {
                        const r = JSON.parse(xhr.responseText);
                        if (r.message) msg = r.message;
                    } catch (e) {}
                } else if (xhr.responseText && xhr.responseText.indexOf('Vui lòng nhập') >= 0) {
                    msg = 'Vui lòng nhập đầy đủ Họ tên và Số điện thoại trước khi tải file.';
                }
                alert(msg);
            }
        });
    });

    // ========================================================================
    // 6. NÚT "COPY NỘI DUNG BÁO GIÁ" - copy text xuống dòng chuẩn
    // ========================================================================
    function buildCopyText() {
        const gender = $('input[name="txtGender"]:checked').val() || 'Anh/Chị';
        const name = $('#b2b-name').val().trim();
        const phone = $('#b2b-phone').val().trim();
        const company = $('#b2b-company').val().trim();
        const masothue = $('#b2b-masothue').val().trim();
        const email = $('#b2b-email').val().trim();
        const note = $('#b2b-note').val().trim();

        const lines = [];
        lines.push(gender + ' ' + name);
        lines.push('SĐT: ' + (phone ? phone.replace(/[^0-9]/g, '') : '0xxx'));
        if (company)  lines.push('Công ty: ' + company);
        if (masothue) lines.push('MST: ' + masothue);
        if (email)    lines.push('Email: ' + email);
        if (note)     lines.push('Ghi chú: ' + note);

        // Biến cộng dồn tổng tiền
        let totalRetail = 0;

        if (selectedMap.size > 0) {
            lines.push('');
            lines.push('Sản phẩm yêu cầu báo giá B2B:');
            selectedMap.forEach(raw => {
                const p = normalizeProduct(raw);
                const qty = parseInt($('input[name="product_qty['+p.id+']"]').val() || 1, 10);
                let price = '';
                if (p.price && !isNaN(parseFloat(String(p.price).replace(/[^0-9]/g,'')))) {
                    const v = parseInt(String(p.price).replace(/[^0-9]/g,''), 10);
                    price = v.toLocaleString('vi-VN').replace(/,/g, '.') + ' VNĐ';
                    // Cộng dồn vào tổng: đơn giá × SL
                    totalRetail += v * qty;
                }
                lines.push('- ' + p.name + ' | SL: ' + qty + (price ? ' | Giá lẻ: ' + price : '') + ' | Mã Cấu hình: ' + (p.config_id || '—'));
            });
        } else {
            lines.push('');
            lines.push('Sản phẩm báo giá: (Chưa chọn - cần tư vấn)');
        }

        // Dòng cuối: Tổng giá lẻ (Gồm VAT)
        lines.push('');
        const totalStr = totalRetail > 0
            ? totalRetail.toLocaleString('vi-VN').replace(/,/g, '.') + ' VNĐ'
            : '0 VNĐ';
        lines.push('Tổng giá lẻ (Gồm VAT): ' + totalStr);

        return lines.join('\n');
    }

    $('#btn-b2b-copy').on('click', function() {
        const $btn = $(this);
        const text = buildCopyText();

        function flashSuccess() {
            const orig = $btn.html();
            $btn.html('<i class="fas fa-check-circle"></i><span>ĐÃ COPY</span>')
                .addClass('th-b2b-btn--success-flash');
            setTimeout(() => {
                $btn.html(orig).removeClass('th-b2b-btn--success-flash');
            }, 2200);
        }

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(flashSuccess).catch(function() {
                fallbackCopy(text, flashSuccess);
            });
        } else {
            fallbackCopy(text, flashSuccess);
        }

        function fallbackCopy(t, cb) {
            const ta = document.createElement('textarea');
            ta.value = t;
            ta.style.position = 'fixed';
            ta.style.top = '-9999px';
            document.body.appendChild(ta);
            ta.focus();
            ta.select();
            try { document.execCommand('copy'); cb(); } catch (e) { alert('Không thể copy, vui lòng thử lại.'); }
            document.body.removeChild(ta);
        }
    });

    // 5. KHI KHÁCH BẤM NÚT "THAY ĐỔI" SĐT NẰM DƯỚI FORM
    $('#btn-change-phone').on('click', function() {
        isPhoneVerified = false;
        $('#b2b-phone').prop('readonly', false).css({
            'background-color': '#F9FBFD',
            'color': 'var(--th-text-dark)',
            'font-weight': 'normal',
            'border-color': '#ced4da'
        }).focus();
        $(this).addClass('d-none');
    });

    // HÀM CHÍNH (GỌI API LƯU DATA VÀ GỬI EMAIL B2B) — có config_id
    function executeSubmitB2BForm() {
        const token = $('input[name="_token"]').val();
        const $btn = $('#b2b-submit-btn');
        const orig = $btn.html();
        
        $btn.html('<i class="fas fa-spinner fa-spin"></i> ĐANG GỬI...').prop('disabled', true);

        const payload = {
            _token: token,
            txtGender: $('input[name="txtGender"]:checked').val(),
            txtCustomerName: $('#b2b-name').val().trim(),
            txtCustomerMobile: $('#b2b-phone').val().trim(),
            txtCompanyName: $('#b2b-company').val().trim(),
            txtMasothue: $('#b2b-masothue').val().trim(),
            txtCustomerEmail: $('#b2b-email').val().trim(),
            note: $('#b2b-note').val().trim(),
            // gửi mảng {id, config_id, product_id, qty}
            products: getSelectedPayload()
        };

        $.ajax({
            url: "{{ route('ajax.b2b.contact', [], false) }}",
            type: 'POST',
            data: payload,
            dataType: 'json',
            success: function(res){
                if(res.success){
                    alert('Gửi yêu cầu thành công! Chuyên viên B2B sẽ liên hệ với bạn trong ít phút.');
                    
                    $('#frmCompanyCustomer')[0].reset();
                    selectedMap.clear();
                    renderSelected();
                    $dropdown.hide();
                    
                    if (loggedInPhone === "") {
                        isPhoneVerified = false;
                        $('#b2b-phone').prop('readonly', false).css({
                            'background-color': '#F9FBFD', 
                            'color': 'var(--th-text-dark)', 
                            'font-weight': 'normal',
                            'border-color': '#ced4da'
                        });
                        $('#btn-change-phone').addClass('d-none');
                    } else {
                        $('#b2b-name').val(@json($sessionName));
                        $('#b2b-phone').val(loggedInPhone);
                        $('#b2b-company').val(@json($sessionCompany));
                        $('#b2b-masothue').val(@json($sessionTaxCode));
                        $('#b2b-email').val(@json($sessionEmail));
                    }

                } else { 
                    alert(res.message || 'Gửi yêu cầu thất bại.'); 
                }
            },
            error: function(){ alert('Lỗi kết nối mạng, vui lòng thử lại sau!'); },
            complete: function(){ $btn.html(orig).prop('disabled', false); }
        });
    }

    /* Tab switch */
    $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
        var target = $(e.target).attr('href');
        try { localStorage.setItem('th-b2b-active-tab', target); } catch(e){}
    });

    var saved = null;
    try { saved = localStorage.getItem('th-b2b-active-tab'); } catch(e){}
    if (saved && saved !== '#pane-b2b1') {
        try { $('a[href="' + saved + '"]').tab('show'); } catch(e){}
    }

    /* ========================================================================
       XỬ LÝ MỞ/ĐÓNG MODAL
       ======================================================================== */
    $(document).on('click', '.th-modal-trigger', function(e) {
        e.preventDefault();
        var targetModal = $(this).attr('data-modal');
        $(targetModal).modal('show');
    });

    $('.th-modal').on('shown.bs.modal', function(){
        $(this).find('.modal-body').scrollTop(0);
    });

    /* ========================================================================
       XỬ LÝ ĐÓNG MODAL VÀ CUỘN MƯỢT TỚI TỪNG MỤC (SCROLLSPY)
       ======================================================================== */
    $(document).on('click', '.th-modal-scroll', function(e) {
        e.preventDefault();
        var target = $(this).attr('data-scroll-target') || '#th-quote';
        var $modal = $(this).closest('.modal');

        if ($modal.length > 0) {
            $modal.modal('hide');
            $modal.on('hidden.bs.modal', function () {
                thSmoothScroll(target);
                $modal.off('hidden.bs.modal');
            });
        } else {
            thSmoothScroll(target);
        }
    });

    $('.th-sticky-link').on('click', function(e) {
        e.preventDefault();
        var target = $(this).attr('href');
        thSmoothScroll(target);
    });

    function thSmoothScroll(targetSelector) {
        var $target = $(targetSelector);
        if (!$target.length) return;

        var headerHeight = $('.th-sticky-nav-wrapper').outerHeight() || 60;
        if (window.innerWidth >= 992) headerHeight += 80;
        else if (window.innerWidth >= 768) headerHeight += 110; 
        else headerHeight += 30;

        var scrollToPosition = $target.offset().top - headerHeight;

        $('html, body').animate({ scrollTop: scrollToPosition }, 600, 'swing', function() {
            if(targetSelector === '#th-quote') {
                setTimeout(function() { $('#b2b-name').focus(); }, 100);
            }
        });
    }

    // Tự động Highlight thanh Sticky Menu khi cuộn
    $(window).on('scroll', function() {
        var scrollPos = $(document).scrollTop();
        var headerOffset = $('.th-sticky-nav-wrapper').outerHeight() + (window.innerWidth >= 992 ? 100 : 130);

        $('.th-sticky-link').each(function() {
            var currLink = $(this);
            var targetId = currLink.attr('href');
            
            if(targetId === '#quyen-loi') {
                var refElement = $(targetId);
                if (refElement.length && 
                    refElement.position().top - headerOffset - 200 <= scrollPos && 
                    refElement.position().top + refElement.height() > scrollPos) {
                    
                    $('.th-sticky-link').removeClass('active');
                    currLink.addClass('active');

                    var $nav = $('.th-sticky-nav-scroll');
                    var scrollLeftPos = currLink.position().left + $nav.scrollLeft() - ($nav.width() / 2) + (currLink.width() / 2);
                    $nav.stop().animate({scrollLeft: scrollLeftPos}, 150);
                }
            } else {
                var refElement = $(targetId);
                if (refElement.length && 
                    refElement.position().top - headerOffset <= scrollPos && 
                    refElement.position().top + refElement.height() > scrollPos) {
                    
                    $('.th-sticky-link').removeClass('active');
                    currLink.addClass('active');

                    var $nav = $('.th-sticky-nav-scroll');
                    var scrollLeftPos = currLink.position().left + $nav.scrollLeft() - ($nav.width() / 2) + (currLink.width() / 2);
                    $nav.stop().animate({scrollLeft: scrollLeftPos}, 150);
                }
            }
        });
    });

});
</script>
@endsection

@section('dynamic')
    <script>
        dataLayer.push({
            'event': 'view_b2b_page',
            'remarketing_data': { 'ecomm_pagetype': 'b2b' }
        });
    </script>
@endsection