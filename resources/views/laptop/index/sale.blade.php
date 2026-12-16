@extends('templates.laptop.master')

@section('header')
    <title>Siêu Sale Chính Hãng - Thanh Hương Technology</title>
    <meta name="description" content="Khuyến mãi Laptop chính hãng lớn nhất tại Thanh Hương Technology. Chớp deal ngay!"/>
    <meta property="og:url" itemprop="url" content="{{ url()->current() }}">
    <meta property="og:type" content="website" />
	<meta property="og:locale" content="vi_VN" />
	<meta property="og:type" content="article" />
    
    <link rel="stylesheet" href="/templates/laptopre/assets/css/base.css?v={{ filemtime(public_path('templates/laptopre/assets/css/base.css')) }}">
    <link href='https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap' rel='stylesheet'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.2/css/all.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>

    <style>
        /* ========================================================
           TRANG FLASH SALE - UI/UX CHUẨN MOBILE (PREFIX: fs-)
           Không xung đột với base.css
        ======================================================== */
        
        /* 1. NỀN & KHUNG CHỨA (Light Blue dịu mắt) */
        .fs-wrapper {
            background-color: #eef5fb; 
            min-height: 100vh;
            padding-bottom: 60px;
            font-family: 'Inter', sans-serif;
        }

        /* 2. BANNER THÔNG MINH (Tự đổi Mobile / PC) */
        .fs-hero-banner {
            width: 100%;
            display: block;
        }
        .fs-hero-banner img {
            width: 100%;
            height: auto;
            display: block;
            object-fit: cover;
        }

        /* 3. STICKY MENU (Trượt ngang mượt mà trên Mobile) */
        .fs-sticky-nav {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid #e2e8f0;
            position: sticky;
            top: 0; /* PC top 0 */
            z-index: 1000;
            box-shadow: 0 4px 10px rgba(0,0,0,0.03);
        }
        .fs-nav-container {
            display: flex;
            gap: 10px;
            padding: 12px 15px;
            overflow-x: auto;
            white-space: nowrap;
            scrollbar-width: none; /* Ẩn scrollbar Firefox */
            -webkit-overflow-scrolling: touch;
        }
        .fs-nav-container::-webkit-scrollbar { display: none; /* Ẩn scrollbar Chrome/Safari */ }
        
        .fs-nav-item {
            padding: 8px 16px;
            background: #f1f5f9;
            color: #475569;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none !important;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: 0.3s;
            border: 1px solid transparent;
        }
        .fs-nav-item i { color: #94a3b8; }
        .fs-nav-item:hover, .fs-nav-item.active {
            background: #0159a0;
            color: #fff !important;
            border-color: #0159a0;
            box-shadow: 0 4px 8px rgba(1, 89, 160, 0.3);
        }
        .fs-nav-item:hover i, .fs-nav-item.active i { color: #fff; }

        /* 4. TIÊU ĐỀ SECTION TĨNH MÀ GẤP GÁP */
        .fs-section { margin-top: 20px; }
        
        .fs-section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #fff;
            padding: 12px 15px;
            border-radius: 8px;
            margin: 0 10px 10px 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.02);
            border-left: 5px solid #d0021b;
        }
        .fs-section-title {
            font-size: 16px;
            font-weight: 800;
            color: #111;
            margin: 0;
            text-transform: uppercase;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .fs-section-title i { color: #d0021b; }
        
        /* Nút trạng thái tĩnh */
        .fs-status-tag {
            background: #fee2e2;
            color: #dc2626;
            font-size: 11px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .fs-status-tag i { font-size: 8px; animation: blink 1.5s infinite; }

        /* 5. GRID SẢN PHẨM RIÊNG BIỆT (Không dùng .product-grid của base.css) */
        .fs-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            padding: 0 10px;
        }

        /* 6. THẺ SẢN PHẨM FLASHSALE (Sạch, Bóng mượt, Độc lập) */
        .fs-card {
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            border: 1px solid #e2e8f0;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .fs-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 16px rgba(1, 89, 160, 0.1);
            border-color: #bae6fd;
        }

        /* Vùng Ảnh */
        .fs-card-img-wrap {
            position: relative;
            width: 100%;
            padding-top: 100%; /* Tỉ lệ 1:1 Vuông vức */
            background: #fff;
            display: block;
        }
        .fs-card-img-inner {
            position: absolute;
            top: 8px; left: 8px; right: 8px; bottom: 8px;
            background-size: contain;
            background-position: center;
            background-repeat: no-repeat;
            transition: transform 0.3s ease;
        }
        .fs-card:hover .fs-card-img-inner { transform: scale(1.05); }

        /* Badges gắn trên ảnh */
        .fs-badges {
            position: absolute;
            top: 8px; left: 8px;
            display: flex;
            flex-direction: column;
            gap: 4px;
            z-index: 2;
        }
        .fs-badge {
            font-size: 10px; font-weight: 700; color: #fff;
            padding: 3px 8px; border-radius: 4px;
            text-transform: uppercase; box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .fs-bg-red { background: linear-gradient(90deg, #ef4444, #dc2626); }
        .fs-bg-orange { background: #f59e0b; }

        /* Vùng Text Chi Tiết */
        .fs-card-body {
            padding: 10px;
            display: flex;
            flex-direction: column;
            flex: 1;
            border-top: 1px solid #f8fafc;
        }

        .fs-stock-pill {
            display: inline-flex; align-items: center; gap: 3px;
            background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0;
            border-radius: 4px; font-size: 10px; font-weight: 600;
            padding: 2px 6px; margin-bottom: 8px; width: fit-content;
        }

        .fs-card-title {
            font-size: 13px; font-weight: 600; color: #1e293b;
            line-height: 1.4; height: 36px; margin-bottom: 8px;
            overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;
        }
        .fs-card-title:hover { color: #0159a0; text-decoration: none; }

        /* Cấu hình rút gọn */
        .fs-specs { display: flex; flex-wrap: wrap; gap: 4px; margin-bottom: 8px; }
        .fs-spec-item {
            background: #f1f5f9; color: #475569; font-size: 10px;
            padding: 2px 5px; border-radius: 3px; font-weight: 500;
        }

        /* Giá tiền */
        .fs-price-wrap { margin-top: auto; display: flex; flex-direction: column; gap: 2px; }
        .fs-price-new { color: #dc2626; font-size: 16px; font-weight: 800; line-height: 1.1; }
        .fs-price-old { color: #94a3b8; font-size: 12px; text-decoration: line-through; font-weight: 500;}

        /* THANH TIẾN ĐỘ LỬA ĐỎ */
        .fs-progress-wrap { margin-top: 10px; position: relative; }
        .fs-progress-bg { width: 100%; height: 16px; background-color: #fee2e2; border-radius: 20px; overflow: hidden; }
        .fs-progress-fill { height: 100%; background: linear-gradient(90deg, #ef4444, #b91c1c); border-radius: 20px; position: relative;}
        .fs-progress-fill::after {
            content: ''; position: absolute; top: 0; left: 0; bottom: 0; right: 0;
            background-image: linear-gradient(-45deg, rgba(255,255,255,0.2) 25%, transparent 25%, transparent 50%, rgba(255,255,255,0.2) 50%, rgba(255,255,255,0.2) 75%, transparent 75%, transparent);
            background-size: 20px 20px; animation: moveStripes 1s linear infinite;
        }
        .fs-progress-text { position: absolute; top: 0; left: 0; width: 100%; text-align: center; font-size: 10px; font-weight: 700; color: #fff; line-height: 16px; z-index: 2;}

        /* Nút xem thêm */
        .fs-btn-more {
            display: flex; justify-content: center; align-items: center; gap: 8px;
            margin: 20px auto; padding: 10px 30px; width: fit-content;
            background: #fff; color: #0159a0; border: 1px solid #0159a0;
            border-radius: 30px; font-size: 14px; font-weight: 600;
            text-decoration: none !important; transition: 0.3s;
        }
        .fs-btn-more:hover { background: #0159a0; color: #fff; box-shadow: 0 4px 10px rgba(1, 89, 160, 0.2); }

        /* KEYFRAMES */
        @keyframes blink { 0%, 100% { opacity: 1; } 50% { opacity: 0; } }
        @keyframes moveStripes { 0% { background-position: 0 0; } 100% { background-position: 20px 0; } }

        /* ========================================================
           RESPONSIVE TỐI ƯU CỰC ĐẠI CHO MOBILE (90% Traffic)
        ======================================================== */
        @media (max-width: 1024px) {
            .fs-grid { grid-template-columns: repeat(3, 1fr); }
        }

        @media (max-width: 768px) {
            .fs-grid { 
                grid-template-columns: repeat(2, 1fr); /* Ép 2 cột trên điện thoại */
                gap: 10px; /* Thu hẹp khoảng cách cho đỡ chật */
                padding: 0 10px;
            }
            .fs-section-header { margin: 0 10px 10px 10px; padding: 10px 12px; flex-direction: column; align-items: flex-start; gap: 8px;}
            .fs-section-title { font-size: 14px; }
            .fs-status-tag { font-size: 10px; padding: 3px 8px; }
            
            /* Cân đối lại size thẻ trên ĐT */
            .fs-card-title { font-size: 12px; height: 34px; margin-bottom: 6px;}
            .fs-price-new { font-size: 15px; }
            .fs-price-old { font-size: 11px; }
            .fs-spec-item { font-size: 9px; padding: 2px 4px; }
            
            /* Xử lý Sticky Top khi có Header của base.css */
            /* Header base.css ĐT là 40px - 44px, đẩy Sticky menu xuống dưới nó */
            .fs-sticky-nav { top: 40px; } 
        }
        @media (max-width: 375px) {
            .fs-price-new { font-size: 14px; }
        }
    </style>
@stop

@section('content')
    <div class="fs-wrapper">
        
        <a href="#" class="fs-hero-banner">
            <picture>
                <source media="(max-width: 768px)" srcset="https://cdn-files.hacom.vn/hacom/cdn/web/01052026/FB.png">
                <img src="https://cdn-files.hacom.vn/hacom/cdn/web/01052026/KV-T5.26.png" alt="Siêu Sale Laptop Thanh Hương">
            </picture>
        </a>

        <div class="fs-sticky-nav" id="fs-sticky-nav">
            <div class="fs-nav-container container">
                <a href="#fs-deal-soc" class="fs-nav-item active"><i class="fas fa-bolt"></i> Chớp Deal</a>
                <a href="#fs-laptop-xps" class="fs-nav-item"><i class="fas fa-laptop"></i> Laptop XPS</a>
                <a href="#fs-van-phong" class="fs-nav-item"><i class="fas fa-briefcase"></i> Mỏng Nhẹ</a>
                <a href="#fs-gaming" class="fs-nav-item"><i class="fas fa-gamepad"></i> Gaming</a>
            </div>
        </div>

        <div class="container" style="padding: 0;">

            <div id="fs-deal-soc" class="fs-section scroll-spy-section">
                
                <div class="fs-section-header">
                    <h2 class="fs-section-title">
                        <i class="fas fa-fire"></i> CHỚP DEAL GIÁ SỐC
                    </h2>
                    <div class="fs-status-tag"><i class="fas fa-circle"></i> KẾT THÚC TRONG HÔM NAY</div>
                </div>

                <div class="fs-grid">
                    
                    <div class="fs-card">
                        <a href="#" class="fs-card-img-wrap">
                            <div class="fs-card-img-inner lazyloaded" style="background-image: url('/upload/picture/picture-1749632468.png');"></div>
                            <div class="fs-badges">
                                <span class="fs-badge fs-bg-red">HOT DEAL</span>                                        
                                <span class="fs-badge fs-bg-orange">-2.5Tr</span>
                            </div>
                        </a>
                        <div class="fs-card-body">
                            <span class="fs-stock-pill"><i class="fas fa-check-circle"></i> Còn hàng</span>
                            <a href="#" class="fs-card-title">Dell XPS 13 9350 71058714 Cao Cấp</a>
                            <div class="fs-specs">
                                <span class="fs-spec-item">Ultra 5</span>
                                <span class="fs-spec-item">16GB</span>
                                <span class="fs-spec-item">1TB</span>
                            </div>
                            <div class="fs-price-wrap">
                                <span class="fs-price-new">56.500.000₫</span>
                                <span class="fs-price-old">59.000.000₫</span>
                            </div>
                            <div class="fs-progress-wrap">
                                <div class="fs-progress-bg">
                                    <div class="fs-progress-fill" style="width: 85%;"></div>
                                </div>
                                <span class="fs-progress-text"><i class="fas fa-fire" style="color:#ffc107; margin-right:3px;"></i> Đã bán 12/15</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="fs-card">
                        <a href="#" class="fs-card-img-wrap">
                            <div class="fs-card-img-inner lazyloaded" style="background-image: url('/upload/picture/picture-1727399619.png');"></div>
                            <div class="fs-badges"><span class="fs-badge fs-bg-red">Snapdragon</span></div>
                        </a>
                        <div class="fs-card-body">
                            <span class="fs-stock-pill"><i class="fas fa-check-circle"></i> Còn hàng</span>
                            <a href="#" class="fs-card-title">Dell XPS 13 9345 (Snapdragon X Elite)</a>
                            <div class="fs-specs"><span class="fs-spec-item">X Elite</span><span class="fs-spec-item">32GB</span></div>
                            <div class="fs-price-wrap">
                                <span class="fs-price-new">29.500.000₫</span>
                                <span class="fs-price-old">32.000.000₫</span>
                            </div>
                            <div class="fs-progress-wrap">
                                <div class="fs-progress-bg"><div class="fs-progress-fill" style="width: 40%;"></div></div>
                                <span class="fs-progress-text"><i class="fas fa-fire" style="color:#ffc107; margin-right:3px;"></i> Đã bán 4/10</span>
                            </div>
                        </div>
                    </div>

                    <div class="fs-card">
                        <a href="#" class="fs-card-img-wrap">
                            <div class="fs-card-img-inner lazyloaded" style="background-image: url('/upload/picture/picture-1711013255.png');"></div>
                        </a>
                        <div class="fs-card-body">
                            <span class="fs-stock-pill"><i class="fas fa-check-circle"></i> Còn hàng</span>
                            <a href="#" class="fs-card-title">Dell XPS 14 9440 (2024)</a>
                            <div class="fs-specs"><span class="fs-spec-item">Ultra 7</span><span class="fs-spec-item">32GB</span></div>
                            <div class="fs-price-wrap">
                                <span class="fs-price-new">32.900.000₫</span>
                                <span class="fs-price-old">36.000.000₫</span>
                            </div>
                            <div class="fs-progress-wrap">
                                <div class="fs-progress-bg"><div class="fs-progress-fill" style="width: 90%;"></div></div>
                                <span class="fs-progress-text"><i class="fas fa-fire" style="color:#ffc107; margin-right:3px;"></i> Sắp cháy hàng</span>
                            </div>
                        </div>
                    </div>

                    <div class="fs-card">
                        <a href="#" class="fs-card-img-wrap">
                            <div class="fs-card-img-inner lazyloaded" style="background-image: url('/upload/picture/picture-1710755128.png');"></div>
                        </a>
                        <div class="fs-card-body">
                            <span class="fs-stock-pill"><i class="fas fa-check-circle"></i> Còn hàng</span>
                            <a href="#" class="fs-card-title">Dell XPS 16 9640 (2024) Độc Quyền</a>
                            <div class="fs-specs"><span class="fs-spec-item">Ultra 9</span><span class="fs-spec-item">RTX 4070</span></div>
                            <div class="fs-price-wrap">
                                <span class="fs-price-new">43.700.000₫</span>
                                <span class="fs-price-old">48.000.000₫</span>
                            </div>
                            <div class="fs-progress-wrap">
                                <div class="fs-progress-bg"><div class="fs-progress-fill" style="width: 15%;"></div></div>
                                <span class="fs-progress-text"><i class="fas fa-fire" style="color:#ffc107; margin-right:3px;"></i> Vừa mở bán</span>
                            </div>
                        </div>
                    </div>

                    </div>
            </div>

            <div id="fs-laptop-xps" class="fs-section scroll-spy-section">
                
                <div class="fs-section-header" style="border-left-color: #0159a0;">
                    <h2 class="fs-section-title" style="color: #0159a0;">
                        <i class="fas fa-laptop" style="color: #0159a0;"></i> LAPTOP XPS ĐỒNG GIÁ
                    </h2>
                </div>

                <div class="fs-grid">
                    
                    <div class="fs-card">
                        <a href="#" class="fs-card-img-wrap">
                            <div class="fs-card-img-inner lazyloaded" style="background-image: url('/upload/picture/picture-1706755571.png');"></div>
                            <div class="fs-badges"><span class="fs-badge fs-bg-orange">-5.7Tr</span></div>
                        </a>
                        <div class="fs-card-body">
                            <span class="fs-stock-pill"><i class="fas fa-check-circle"></i> Còn hàng</span>
                            <a href="#" class="fs-card-title">Dell XPS 13 9305 Like New</a>
                            <div class="fs-specs"><span class="fs-spec-item">i7-1165G7</span><span class="fs-spec-item">16GB</span></div>
                            <div class="fs-price-wrap">
                                <span class="fs-price-new">14.300.000₫</span>
                                <span class="fs-price-old">20.000.000₫</span>
                            </div>
                        </div>
                    </div>

                    <div class="fs-card">
                        <a href="#" class="fs-card-img-wrap">
                            <div class="fs-card-img-inner lazyloaded" style="background-image: url('/upload/picture/picture-1720424834.png');"></div>
                        </a>
                        <div class="fs-card-body">
                            <span class="fs-stock-pill"><i class="fas fa-check-circle"></i> Còn hàng</span>
                            <a href="#" class="fs-card-title">Dell XPS 15 9520 | Like New</a>
                            <div class="fs-specs"><span class="fs-spec-item">i7-12700H</span><span class="fs-spec-item">RTX 3050</span></div>
                            <div class="fs-price-wrap">
                                <span class="fs-price-new">25.090.000₫</span>
                                <span class="fs-price-old">30.000.000₫</span>
                            </div>
                        </div>
                    </div>

                    <div class="fs-card">
                        <a href="#" class="fs-card-img-wrap">
                            <div class="fs-card-img-inner lazyloaded" style="background-image: url('/upload/picture/picture-1770782218.png');"></div>
                        </a>
                        <div class="fs-card-body">
                            <span class="fs-stock-pill"><i class="fas fa-check-circle"></i> Còn hàng</span>
                            <a href="#" class="fs-card-title">Dell XPS 15 9530 | Like New</a>
                            <div class="fs-specs"><span class="fs-spec-item">i7-13620H</span><span class="fs-spec-item">16GB</span></div>
                            <div class="fs-price-wrap">
                                <span class="fs-price-new">21.500.000₫</span>
                                <span class="fs-price-old">25.000.000₫</span>
                            </div>
                        </div>
                    </div>

                    <div class="fs-card">
                        <a href="#" class="fs-card-img-wrap">
                            <div class="fs-card-img-inner lazyloaded" style="background-image: url('/upload/picture/picture-1684309453.png');"></div>
                        </a>
                        <div class="fs-card-body">
                            <span class="fs-stock-pill"><i class="fas fa-check-circle"></i> Còn hàng</span>
                            <a href="#" class="fs-card-title">Dell XPS 13 Plus 9320 (2023)</a>
                            <div class="fs-specs"><span class="fs-spec-item">i7 1360P</span><span class="fs-spec-item">32GB</span></div>
                            <div class="fs-price-wrap">
                                <span class="fs-price-new">37.000.000₫</span>
                                <span class="fs-price-old">50.000.000₫</span>
                            </div>
                        </div>
                    </div>

                </div>
                
                <a href="#" class="fs-btn-more">Xem thêm Laptop XPS <i class="fas fa-angle-down"></i></a>
            </div>

            </div>
    </div>
@stop

@section('footer')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // SCRIPT SCROLL SPY & STICKY NAV CLICK CHO MOBILE
            const navLinks = document.querySelectorAll('.fs-nav-item');
            const sections = document.querySelectorAll('.scroll-spy-section');
            const stickyNav = document.getElementById('fs-sticky-nav');
            
            navLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    let targetId = this.getAttribute('href');
                    let targetSection = document.querySelector(targetId);
                    
                    if (targetSection) {
                        // Tính toán bù trừ chiều cao của thanh menu Flash Sale và header của Mobile
                        let headerOffset = window.innerWidth <= 768 ? 90 : stickyNav.offsetHeight + 15;
                        let offsetTop = targetSection.getBoundingClientRect().top + window.scrollY - headerOffset;
                        
                        window.scrollTo({ top: offsetTop, behavior: 'smooth' });
                    }
                });
            });

            window.addEventListener('scroll', function() {
                let headerOffset = window.innerWidth <= 768 ? 100 : stickyNav.offsetHeight + 50;
                let currentScroll = window.scrollY + headerOffset; 
                
                sections.forEach(section => {
                    let sectionTop = section.offsetTop;
                    let sectionHeight = section.offsetHeight;
                    let sectionId = section.getAttribute('id');

                    if (currentScroll >= sectionTop && currentScroll < sectionTop + sectionHeight) {
                        navLinks.forEach(link => {
                            link.classList.remove('active');
                            if (link.getAttribute('href') === '#' + sectionId) {
                                link.classList.add('active');
                                
                                // Trượt ngang mượt mà tab đang chọn vào giữa màn hình ĐT
                                const navContainer = document.querySelector('.fs-nav-container');
                                const linkLeft = link.offsetLeft;
                                const linkWidth = link.clientWidth;
                                const containerWidth = navContainer.clientWidth;
                                const scrollPos = linkLeft - (containerWidth / 2) + (linkWidth / 2);
                                
                                navContainer.scrollTo({ left: scrollPos, behavior: 'smooth' });
                            }
                        });
                    }
                });
            });
        });
    </script>
@endsection

@section('dynamic')
    <script>
     dataLayer.push({
        'event': 'view_home',
        'remarketing_data': {      
           'ecomm_pagetype': 'flashsale'
        }
       });
    </script>
@endsection