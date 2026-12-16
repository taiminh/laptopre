<!DOCTYPE html>
<html lang="{{ function_exists('current_locale') ? current_locale() : 'vi' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="index, follow, max-snippet:50, max-image-preview:large">
    <link rel="canonical" href="{{ url()->current() }}" />
    @foreach(active_languages() as $seoLang)
    <link rel="alternate" hreflang="{{ $seoLang->hreflang ?: $seoLang->code }}" href="{{ switch_locale_url($seoLang->code) }}" />
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ switch_locale_url(default_locale()) }}" />
    <title>Phần mềm Bản quyền Chính hãng cho Doanh nghiệp & Cá nhân | Thanh Hương Technology</title>
    <meta name="keywords"
        content="phần mềm bản quyền, windows bản quyền, office 365, kaspersky, phần mềm doanh nghiệp, Thanh Hương Technology">
    <meta name="description"
        content="Chuyên tư vấn, cung cấp phần mềm bản quyền chính hãng cho cá nhân và doanh nghiệp. Tối ưu chi phí, cài đặt tận nơi, hỗ trợ kỹ thuật trọn đời tại Thanh Hương Technology.">

    <link rel="shortcut icon" href="/templates/laptopre/assets/images/shortcut-icon.png" type="image/x-icon">

    <!-- CSS TỪ HỆ THỐNG GỐC -->
    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.6.0/slick.min.css">

    {{-- jQuery chuyển xuống cuối trang (trước footer) để không chặn hiển thị --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.6.0/slick.min.js" defer></script>

    <style>:root{--th-primary:#48a3f6;--th-primary-dark:#1769aa;--th-primary-deep:#0b3b63;--th-navy:#0f2740;--th-text-dark:#172b3f;--th-text-sub:#66788a;--th-border:#dfe7ef;--th-bg-gray:#f5f8fb;--th-danger:#dc3545;--th-accent:#f59e0b;--shadow-sm:0 4px 14px rgba(15,39,64,.06);--shadow-md:0 14px 36px rgba(15,39,64,.10)}html{behavior:smooth;scroll-behavior:auto}.scroll-section{scroll-margin-top:130px}body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;background:#fff;color:var(--th-text-dark);margin:0;padding:0;line-height:1.6;-webkit-font-smoothing:antialiased;text-rendering:optimizeLegibility}*{box-sizing:border-box}a{text-decoration:none !important;transition:all .2s ease}ul{list-style:none;padding:0;margin:0}img{max-width:100%;height:auto;display:block}.th-sw-container{max-width:1140px !important;margin:0 auto;padding:0 15px}.th-sw-topbar{background:var(--th-navy);color:#dbe7f1;font-size:13px;padding:8px 0;border-bottom:1px solid rgba(255,255,255,.06)}.th-sw-topbar .th-sw-container{display:flex;justify-content:space-between;align-items:center}.th-sw-header{background:#48a3f6;position:sticky;top:0;z-index:1050;box-shadow:0 3px 14px rgba(23,105,170,.16);height:auto}.th-sw-header .th-sw-container{padding:12px 15px;display:flex;align-items:center;justify-content:space-between;gap:20px}.th-sw-logo img{max-height:40px;object-fit:contain}.th-sw-search{flex-grow:1;max-width:500px;position:relative}.th-sw-search input{width:100%;padding:10px 45px 10px 20px;border-radius:30px;border:1px solid rgba(255,255,255,.36);background:rgba(255,255,255,.16);color:#fff;outline:none;font-size:14px;transition:.3s}.th-sw-search input:focus{background:#fff;color:var(--th-navy)}.th-sw-search input::placeholder{color:rgba(255,255,255,.84)}.th-sw-search input:focus::placeholder{color:#8a99a8}.th-sw-search button{position:absolute;right:5px;top:50%;transform:translateY(-50%);background:#fff;color:#1769aa;border:none;width:32px;height:32px;border-radius:50%;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:.3s}.th-sw-search button:hover{background:#edf6fd;color:#0b3b63}.th-sw-actions{display:flex;align-items:center;gap:25px}.th-sw-action-item{display:flex;flex-direction:column;align-items:center;color:#fff;font-size:12px;font-weight:600;opacity:.96}.th-sw-action-item i{font-size:18px;margin-bottom:2px}.th-sw-action-item:hover{color:#fff;opacity:1;transform:translateY(-1px)}.th-sw-hotline{display:flex;align-items:center;gap:10px;color:#fff;border-left:1px solid rgba(255,255,255,.25);padding-left:20px}.th-sw-hotline i{font-size:22px;color:#fff}.th-sw-hotline div{display:flex;flex-direction:column;line-height:1.2;font-size:12px;opacity:.92}.th-sw-hotline strong{font-size:15px;font-weight:800;opacity:1}.th-sw-nav-wrapper{background:#fff;border-bottom:1px solid #e4ebf2;position:sticky;top:65px;z-index:1040;transition:box-shadow .2s}.th-sw-nav-wrapper.shadow-active{box-shadow:0 6px 18px rgba(15,39,64,.08)}.th-sw-nav{display:flex;gap:28px;padding:11px 15px;overflow-x:auto;white-space:nowrap;scrollbar-width:none;justify-content:center}.th-sw-nav::-webkit-scrollbar{display:none}.th-sw-nav a{color:#536779;font-weight:600;font-size:14px;padding:7px 11px;border-radius:7px;display:flex;align-items:center;gap:6px}.th-sw-nav a i{color:#8294a5;font-size:13px}.th-sw-nav a:hover,.th-sw-nav a.active{background:#eef7ff;color:#1769aa;font-weight:700}.th-sw-nav a.active i{color:#48a3f6}.th-sw-nav a.btn-nav-contact{background:#1769aa;color:#fff;font-weight:700;padding:7px 16px;border-radius:7px;box-shadow:0 4px 12px rgba(23,105,170,.20)}.th-sw-nav a.btn-nav-contact i{color:#fff}.th-sw-nav a.btn-nav-contact:hover{background:#0b3b63;color:#fff;transform:translateY(-1px)}#software-landing-page{--lp-primary:#48a3f6;--lp-primary-dark:#1769aa;--lp-primary-deep:#0b3b63;--lp-dark-text:#172b3f;--lp-muted-text:#66788a;--lp-accent:#f59e0b;--lp-bg-gray:#f5f8fb;--lp-bg-blue-tint:#f2f8fd;--lp-border:#dfe7ef;--lp-radius:14px;--lp-radius-sm:9px;--lp-shadow-sm:0 4px 14px rgba(15,39,64,.05);--lp-shadow-md:0 16px 38px rgba(15,39,64,.10);background:#fff;color:var(--lp-dark-text);font-family:"Segoe UI",Roboto,Helvetica,Arial,sans-serif;margin-bottom:10px}.lp-container{max-width:1200px;margin:0 auto;padding:0 20px}.lp-section{padding:76px 0}.lp-bg-light{background:#f5f8fb}.lp-title{font-size:31px;font-weight:800;color:var(--lp-primary-deep);text-align:center;margin:0 0 13px;letter-spacing:-.5px}.lp-subtitle{font-size:16px;color:var(--lp-muted-text);text-align:center;max-width:800px;margin:0 auto 42px;line-height:1.7}.lp-hero{background:radial-gradient(circle at 88% 18%,rgba(72,163,246,.18),transparent 30%),linear-gradient(135deg,#0b3b63 0%,#124f7e 48%,#1769aa 100%);padding:78px 0;color:#fff;position:relative;overflow:hidden}.lp-hero::before{content:"";position:absolute;width:460px;height:460px;right:-180px;bottom:-260px;border:1px solid rgba(255,255,255,.12);border-radius:50%;box-shadow:0 0 0 70px rgba(255,255,255,.025),0 0 0 140px rgba(255,255,255,.02)}.lp-hero::after{content:"";position:absolute;inset:0;pointer-events:none;background:linear-gradient(120deg,transparent 0%,rgba(255,255,255,.035) 50%,transparent 100%)}.lp-hero-inner{display:flex;align-items:center;justify-content:space-between;gap:62px;position:relative;z-index:1}.lp-hero-content{flex:1}.lp-hero-content h1{font-size:39px;font-weight:800;line-height:1.24;margin:0 0 20px;text-transform:uppercase;letter-spacing:-1px}.lp-hero-content h1 span{color:#8fd0ff}.lp-hero-content p{font-size:16.5px;opacity:.9;margin-bottom:32px;line-height:1.75;font-weight:400;max-width:700px}.lp-hero-logos{flex:0 0 420px;background:rgba(255,255,255,.97);padding:20px;border-radius:var(--lp-radius);display:grid;grid-template-columns:1fr 1fr;gap:12px;box-shadow:0 22px 50px rgba(3,25,43,.24);border:1px solid rgba(255,255,255,.7)}.lp-hero-logo-item{display:flex;align-items:center;justify-content:center;gap:10px;padding:22px 15px;border:1px solid #e2eaf1;border-radius:10px;background:#fff;transition:all .25s ease}.lp-hero-logo-item:hover{box-shadow:0 8px 20px rgba(15,39,64,.08);border-color:#a9d8fa;transform:translateY(-2px)}.lp-hero-logo-item i{font-size:26px}.lp-hero-logo-item span{font-weight:700;color:var(--lp-dark-text);font-size:14px}.lp-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;background:#fff;color:#0b3b63;padding:13px 24px;border-radius:8px;font-weight:700;font-size:14px;border:none;cursor:pointer;transition:all .25s;text-transform:uppercase}.lp-btn:hover{background:#f1f8fd;color:#0b3b63;transform:translateY(-2px);box-shadow:0 8px 18px rgba(0,0,0,.14)}.lp-btn-outline{background:transparent;border:1px solid rgba(255,255,255,.65);color:#fff}.lp-btn-outline:hover{background:#fff;color:#0b3b63}.lp-info-bar{background:#fff;border-bottom:1px solid var(--lp-border);padding:18px 0;box-shadow:0 2px 8px rgba(15,39,64,.035)}.lp-info-grid{display:flex;justify-content:center;gap:46px;flex-wrap:wrap}.lp-info-item{display:flex;align-items:center;gap:9px;color:#3e5367;font-weight:600;font-size:14px}.lp-info-item i{color:var(--lp-primary-dark);font-size:18px}.lp-grid-4{display:grid;grid-template-columns:repeat(4,1fr);gap:20px}.lp-grid-3{display:grid;grid-template-columns:repeat(3,1fr);gap:24px}.lp-card{background:#fff;border:1px solid var(--lp-border);border-radius:var(--lp-radius);padding:30px 26px;transition:all .25s;display:flex;flex-direction:column;height:100%;box-shadow:0 2px 5px rgba(15,39,64,.015)}.lp-card:hover{border-color:#acd7f7;box-shadow:var(--lp-shadow-md);transform:translateY(-4px)}.lp-card-icon{width:52px;height:52px;background:#eef7ff;color:var(--lp-primary-dark);border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:22px;margin-bottom:20px;transition:.25s}.lp-card:hover .lp-card-icon{background:var(--lp-primary-dark);color:#fff}.lp-card h3{font-size:17px;font-weight:750;color:var(--lp-dark-text);margin:0 0 11px;line-height:1.45}.lp-card p{font-size:14px;color:var(--lp-muted-text);margin:0;line-height:1.7}.lp-risk-section{background:#fff8f7;border-top:1px solid #f2d8d5;border-bottom:1px solid #f2d8d5}.lp-risk-card{background:#fff;border:1px solid #ead8d6;border-top:3px solid #c74b43;border-radius:var(--lp-radius);padding:30px 25px;transition:all .25s;height:100%}.lp-risk-card:hover{box-shadow:0 14px 30px rgba(132,55,49,.09);transform:translateY(-4px);border-color:#e5bbb7}.lp-risk-icon{width:52px;height:52px;background:#fff0ef;color:#b33d35;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:21px;margin-bottom:20px}.lp-risk-card h3{font-size:17px;font-weight:750;color:#78332e;margin:0 0 11px;line-height:1.45}.lp-risk-card p{color:#66737e !important}.lp-solution-card{background:#fff;border:1px solid var(--lp-border);border-radius:var(--lp-radius);overflow:hidden;transition:all .25s}.lp-solution-card:hover{box-shadow:var(--lp-shadow-md);border-color:#acd7f7;transform:translateY(-3px)}.lp-solution-header{background:#f4f8fb;color:var(--lp-primary-deep);padding:17px 18px;text-align:center;font-weight:750;font-size:15px;text-transform:uppercase;border-bottom:1px solid var(--lp-border)}.lp-solution-body{padding:25px}.lp-list-check li{position:relative;padding-left:25px;font-size:14px;color:var(--lp-dark-text);margin-bottom:14px;font-weight:500}.lp-list-check li:last-child{margin-bottom:0}.lp-list-check li::before{content:"00c";font-family:"Font Awesome 5 Free";font-weight:900;position:absolute;left:0;top:2px;color:#179b72;font-size:13px}.lp-care-box{background:#fff;border:1px solid var(--lp-border);border-radius:var(--lp-radius);padding:32px 20px;text-align:center;position:relative;transition:all .25s}.lp-care-box:hover{box-shadow:var(--lp-shadow-md);border-color:#acd7f7;transform:translateY(-3px)}.lp-care-num{width:42px;height:42px;background:#eef7ff;color:var(--lp-primary-dark);border:1px solid #d3eafa;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-weight:800;font-size:17px;margin-bottom:18px}.lp-care-box h4{font-size:16px;font-weight:750;color:var(--lp-dark-text);margin:0 0 10px}.lp-care-box p{font-size:14px;color:var(--lp-muted-text);margin:0;line-height:1.65}.lp-contact-banner{background:radial-gradient(circle at 15% 80%,rgba(72,163,246,.12),transparent 30%),linear-gradient(135deg,#0b3b63 0%,#1769aa 100%);padding:68px 0}.lp-contact-layout{display:grid;grid-template-columns:5fr 7fr;gap:54px;align-items:center}.lp-contact-text{color:#fff}.lp-contact-text h2{font-size:32px;font-weight:800;margin-bottom:18px;line-height:1.3}.lp-contact-text p{font-size:16px;opacity:.88;margin-bottom:24px;line-height:1.7}.lp-form-box{background:#fff;padding:34px;border-radius:var(--lp-radius);box-shadow:0 20px 48px rgba(3,25,43,.20);border:1px solid rgba(255,255,255,.55)}.lp-input-group{margin-bottom:18px}.lp-input-group label{display:block;font-size:13px;font-weight:700;color:#34495b;margin-bottom:7px}.lp-input{width:100%;background:#f8fafc;border:1px solid #dce5ed;border-radius:8px;padding:12px 14px;font-size:14px;outline:none;transition:all .2s;font-family:inherit;color:#172b3f}.lp-input:hover{border-color:#b9cad9}.lp-input:focus{background:#fff;border-color:#48a3f6;box-shadow:0 0 0 3px rgba(72,163,246,.13)}.lp-btn-submit{width:100%;background:#1769aa;color:#fff;font-weight:800;font-size:15px;padding:14px;border-radius:8px;border:none;cursor:pointer;transition:.25s;text-transform:uppercase;margin-top:10px}.lp-btn-submit:hover{background:#0b3b63;transform:translateY(-2px);box-shadow:0 8px 18px rgba(11,59,99,.20)}.lp-faq-container{max-width:800px;margin:0 auto}.lp-faq-item{border-bottom:1px solid var(--lp-border)}.lp-faq-item:last-child{border-bottom:none}.lp-faq-q{font-size:16px;font-weight:700;color:var(--lp-dark-text);padding:20px 0;cursor:pointer;display:flex;justify-content:space-between;align-items:center;gap:20px;transition:.2s}.lp-faq-q:hover,.lp-faq-q.active{color:var(--lp-primary-dark)}.lp-faq-q i{font-size:13px;color:#8293a3;transition:transform .3s}.lp-faq-q.active i{transform:rotate(180deg);color:var(--lp-primary-dark)}.lp-faq-a{display:none;padding-bottom:20px;font-size:15px;color:var(--lp-muted-text);line-height:1.7}@media (max-width:992px){.th-sw-header .th-sw-container{flex-wrap:wrap}.th-sw-search{order:3;max-width:100%;margin-top:10px}.lp-hero-inner{flex-direction:column;text-align:center}.lp-hero-content p{margin-left:auto;margin-right:auto}.lp-contact-layout{grid-template-columns:1fr}.lp-contact-text{text-align:center}.lp-hero-logos{flex:auto;width:100%;max-width:500px;margin:0 auto}.lp-grid-4,.lp-grid-3{grid-template-columns:repeat(2,1fr)}}@media (max-width:768px){.th-sw-hotline,.th-sw-action-item span{display:none}.th-sw-nav{justify-content:flex-start;padding-left:15px;gap:12px}.th-sw-nav-wrapper{top:58px}.lp-section{padding:58px 0}.lp-container{padding:0 16px}.lp-grid-4,.lp-grid-3{grid-template-columns:1fr}.lp-hero{padding:58px 0}.lp-hero-content h1{font-size:28px}.lp-hero-content p{font-size:15px}.lp-hero-logos{grid-template-columns:1fr 1fr;padding:14px}.lp-hero-logo-item{padding:18px 10px}.lp-title{font-size:25px}.lp-subtitle{font-size:15px;margin-bottom:32px}.lp-info-grid{gap:15px;flex-direction:column;align-items:flex-start;padding-left:10px}.lp-contact-banner{padding:54px 0}.lp-form-box{padding:24px 18px}}@media (max-width:576px){.lp-hero-logos{grid-template-columns:1fr}.lp-hero-content>div[style*="display: flex"]{justify-content:center}.lp-hero-content h1{font-size:25px}}</style>
</head>

<body>

    <!-- =======================================================
         BẮT ĐẦU HEADER GỐC CỦA THANH HƯƠNG (GIỮ NGUYÊN)
         ======================================================= -->
    <div class="th-sw-topbar d-none d-md-block">
        <div class="th-sw-container">
            <div><strong style="color: white;">Thanh Hương License Center</strong> – Tư vấn phần mềm chính hãng cho cá
                nhân và doanh nghiệp</div>
            <div>Hotline: <strong style="color: white;">0968.886.363</strong></div>
        </div>
    </div>

    <header class="th-sw-header">
        <div class="th-sw-container">
            <button class="th-menu-toggle d-lg-none" style="background:none; border:none; color:white; font-size:24px; outline:none;"><i class="fas fa-bars"></i></button>

            <a href="/" class="th-sw-logo">
                <img loading="lazy" src="/templates/laptopre/assets/images/logo-thanh-huong-trang-new.png" alt="Thanh Hương Technology">
            </a>

            <div class="th-sw-search d-none d-lg-block">
                <form action="https://laptopre.vn/tim-kiem">
                    <input type="text" name="title" placeholder="Bạn cần tìm phần mềm, máy tính gì?">
                    <button type="submit"><i class="fas fa-search"></i></button>
                </form>
            </div>

            <div class="th-sw-actions">
                <a href="javascript:void(0)" class="th-sw-action-item" data-toggle="modal" data-target="#zaloAuthModal">
                    <i class="fas fa-user-circle"></i>
                    <span class="d-none d-md-block">Đăng nhập</span>
                </a>

                <div class="th-sw-hotline d-none d-xl-flex">
                    <i class="fas fa-headset"></i>
                    <div>
                        <span>Hotline tư vấn</span>
                        <strong><a href="tel:0968886363" style="color:white;">0968886363</a></strong>
                    </div>
                </div>

                <a href="https://laptopre.vn/gio-hang" class="th-sw-action-item" style="position: relative;">
                    <i class="fas fa-shopping-cart"></i>
                    <span style="position: absolute; top: -4px; right: 5px; background: var(--th-danger); color: white; border-radius: 50%; padding: 2px 5px; font-size: 10px;">0</span>
                    <span class="d-none d-md-block">Giỏ hàng</span>
                </a>
            </div>
        </div>
    </header>

    <div class="th-sw-nav-wrapper" id="stickyNav">
        <nav class="th-sw-nav">
            <a href="#tieuchuan" class="nav-link"><i class="fas fa-shield-alt"></i> Vì sao bản quyền?</a>
            <a href="#ruiro" class="nav-link"><i class="fas fa-exclamation-triangle"></i> Rủi ro phần mềm lậu</a>
            <a href="#doituong" class="nav-link"><i class="fas fa-users"></i> Chọn bản quyền</a>
            <a href="#danhmuc" class="nav-link"><i class="fas fa-layer-group"></i> Giải pháp doanh nghiệp</a>
            <a href="#quytrinh" class="nav-link"><i class="fas fa-sync"></i> License Care</a>
            <a href="#tuvan" class="btn-scroll nav-link btn-nav-contact"><i class="fas fa-paper-plane"></i> Nhận báo
                giá</a>
        </nav>
    </div>

    <!-- =======================================================
         VÙNG LANDING PAGE MỚI
         ======================================================= -->
    <div id="software-landing-page">

        <!-- 1. HERO SECTION -->
        <section class="lp-hero">
            <div class="lp-container">
                <div class="lp-hero-inner">
                    <div class="lp-hero-content">
                        <h1>PHẦN MỀM BẢN QUYỀN<br><span>CHO CÁ NHÂN VÀ DOANH NGHIỆP</span></h1>
                        <p>Bảo vệ toàn diện dữ liệu, tối ưu chi phí vận hành, tôn trọng luật sở hữu trí tuệ với hệ sinh
                            thái phần mềm chuẩn pháp lý được cung cấp trực tiếp từ các đối tác hàng đầu thế giới.</p>
                        <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                            <button class="lp-btn lp-btn-scroll" data-target="Doanh nghiệp">
                                <i class="fas fa-building"></i> NHẬN BÁO GIÁ DOANH NGHIỆP
                            </button>
                            <a href="#danhmuc" class="lp-btn lp-btn-outline">
                                XEM CÁC GIẢI PHÁP
                            </a>
                        </div>
                    </div>

                    <!-- 4 Logos Box (Giữ nguyên toàn bộ URL hình ảnh / icon gốc) -->
                    <div class="lp-hero-logos">
                        <div class="lp-hero-logo-item">
                            <i class="fab fa-windows" style="color: #0078d4;"></i>
                            <span>Microsoft</span>
                        </div>
                        <div class="lp-hero-logo-item">
                            <i class="fas fa-shield-virus" style="color: #00a88e;"></i>
                            <span>Kaspersky</span>
                        </div>
                        <div class="lp-hero-logo-item">
                            <i class="fas fa-palette" style="color: #ef4444;"></i>
                            <span>Adobe</span>
                        </div>
                        <div class="lp-hero-logo-item">
                            <i class="fas fa-drafting-compass" style="color: #1e293b;"></i>
                            <span>Autodesk</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- INFO BAR -->
        <div class="lp-info-bar">
            <div class="lp-container lp-info-grid">
                <div class="lp-info-item"><i class="fas fa-file-invoice-dollar"></i> Xuất hóa đơn VAT 100%</div>
                <div class="lp-info-item"><i class="fas fa-bolt"></i> Giao mã kích hoạt (Key) trong 5 phút</div>
                <div class="lp-info-item"><i class="fas fa-headset"></i> Hỗ trợ kỹ thuật Online 24/7</div>
                <div class="lp-info-item"><i class="fas fa-map-marker-alt"></i> Triển khai tận nơi toàn quốc</div>
            </div>
        </div>

        <!-- VÌ SAO NÊN SỬ DỤNG PHẦN MỀM BẢN QUYỀN? -->
        <section id="tieuchuan" class="lp-section">
            <div class="lp-container">
                <h2 class="lp-title">VÌ SAO NÊN SỬ DỤNG PHẦN MỀM BẢN QUYỀN?</h2>
                <p class="lp-subtitle">Loại bỏ rủi ro bảo mật, đáp ứng tiêu chuẩn pháp luật và nâng cao uy tín cho doanh
                    nghiệp của bạn.</p>

                <div class="lp-grid-3">
                    <div class="lp-card">
                        <div class="lp-card-icon"><i class="fas fa-shield-alt"></i></div>
                        <h3>Bảo Mật Tối Đa & An Toàn Dữ Liệu</h3>
                        <p>Không còn nỗi lo từ virus, ransomware hay mã độc mã hóa dữ liệu ẩn chứa trong các bản crack
                            tải từ internet. Bảo vệ tài sản số tuyệt đối.</p>
                    </div>
                    <div class="lp-card">
                        <div class="lp-card-icon"><i class="fas fa-balance-scale"></i></div>
                        <h3>Tuân Thủ Pháp Luật & Thuế</h3>
                        <p>Cung cấp đầy đủ giấy chứng nhận (CO/CQ), xuất hóa đơn VAT điện tử hợp pháp. Tránh hoàn toàn
                            rủi ro bị thanh tra sở hữu trí tuệ.</p>
                    </div>
                    <div class="lp-card">
                        <div class="lp-card-icon"><i class="fas fa-sync-alt"></i></div>
                        <h3>Hiệu Suất Cao & Cập Nhật Liên Tục</h3>
                        <p>Nhận các bản vá lỗi bảo mật, tính năng mới nhất từ chính hãng giúp phần mềm và thiết bị luôn
                            vận hành ở trạng thái mượt mà nhất.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- SECTION: RỦI RO CỦA VIỆC DÙNG PHẦN MỀM LẬU (Tone cảnh báo cực mạnh) -->
        <section id="ruiro" class="lp-section lp-risk-section">
            <div class="lp-container">
                <h2 class="lp-title" style="color: #991b1b;">RỦI RO KHÔN LƯỜNG KHI DÙNG PHẦN MỀM LẬU (CRACK)</h2>
                <p class="lp-subtitle" style="color: #b91c1c; font-weight: 500;">Tiết kiệm trước mắt nhưng ẩn chứa những
                    hiểm họa phá hủy toàn bộ dữ liệu và hệ thống kinh doanh.</p>

                <div class="lp-grid-3">
                    <div class="lp-risk-card">
                        <div class="lp-risk-icon"><i class="fas fa-user-secret"></i></div>
                        <h3>Mã Độc & Đánh Cắp Dữ Liệu</h3>
                        <p style="color: #475569;">Các file crack, keygen luôn chứa trojan hoặc spyware ngầm ghi nhận
                            thông tin tài khoản ngân hàng, đánh cắp cơ sở dữ liệu khách hàng nhằm mục đích tống tiền.
                        </p>
                    </div>
                    <div class="lp-risk-card">
                        <div class="lp-risk-icon"><i class="fas fa-gavel"></i></div>
                        <h3>Phạt Tiền & Truy Cứu Pháp Lý</h3>
                        <p style="color: #475569;">Vi phạm luật sở hữu trí tuệ phần mềm có thể dẫn đến mức phạt hành
                            chính cực kỳ lớn, cơ quan chức năng tịch thu máy móc hoặc truy cứu trách nhiệm hình sự.</p>
                    </div>
                    <div class="lp-risk-card">
                        <div class="lp-risk-icon"><i class="fas fa-laptop-code"></i></div>
                        <h3>Hệ Thống Đột Ngột Sập Đổ</h3>
                        <p style="color: #475569;">Phần mềm crack thường bị vô hiệu hóa bất ngờ khi Windows cập nhật,
                            gây gián đoạn toàn bộ tiến độ công việc, gây thất thoát sổ sách kế toán và doanh thu.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- HƯỚNG DẪN CHỌN MUA BẢN QUYỀN (Giải thích rõ ràng) -->
        <section id="doituong" class="lp-section lp-bg-light">
            <div class="lp-container">
                <h2 class="lp-title">HƯỚNG DẪN CHỌN BẢN QUYỀN PHÙ HỢP</h2>
                <p class="lp-subtitle">Bảng hướng dẫn giúp bạn định vị chính xác gói cấp phép cần thiết, tránh lãng phí
                    ngân sách.</p>

                <div class="lp-grid-4">
                    <div class="lp-card">
                        <div class="lp-card-icon"><i class="fas fa-user-graduate"></i></div>
                        <h3>Cá Nhân / Sinh Viên</h3>
                        <div style="font-size: 14px; margin-top: 10px;">
                            <strong style="color: var(--lp-primary-dark);">Nên chọn khi:</strong><br>
                            <span style="color: var(--lp-muted-text);">Bạn là người dùng đơn lẻ, cần công cụ soạn thảo cơ bản phục vụ học tập và làm việc cá nhân.</span>
                            <br><br>
                            <strong style="color: #10b981;">Khuyên dùng:</strong><br>
                            <span style="color: var(--lp-dark-text); font-weight: 500;">Microsoft 365 Personal (gói thuê bao) hoặc Office Home & Student cài cho 1 máy.</span>
                        </div>
                    </div>

                    <div class="lp-card">
                        <div class="lp-card-icon"><i class="fas fa-store"></i></div>
                        <h3>Hộ Kinh Doanh (SME)</h3>
                        <div style="font-size: 14px; margin-top: 10px;">
                            <strong style="color: var(--lp-primary-dark);">Nên chọn khi:</strong><br>
                            <span style="color: var(--lp-muted-text);">Bạn quản lý siêu thị, cửa hàng nhỏ, có máy tính cố định chuyên dùng cho thu ngân hoặc kế toán.</span>
                            <br><br>
                            <strong style="color: #10b981;">Khuyên dùng:</strong><br>
                            <span style="color: var(--lp-dark-text); font-weight: 500;">Mua đứt vĩnh viễn Office LTSC hoặc máy bộ kèm Windows 11 Pro OEM để tối ưu chi phí cố định.</span>
                        </div>
                    </div>

                    <div class="lp-card">
                        <div class="lp-card-icon"><i class="fas fa-building"></i></div>
                        <h3>Doanh Nghiệp Lớn</h3>
                        <div style="font-size: 14px; margin-top: 10px;">
                            <strong style="color: var(--lp-primary-dark);">Nên chọn khi:</strong><br>
                            <span style="color: var(--lp-muted-text);">Quy mô trên 20+ nhân sự, cần đồng bộ đám mây, quản trị tập trung, cấp phát và thu hồi quyền sử dụng linh hoạt.</span>
                            <br><br>
                            <strong style="color: #10b981;">Khuyên dùng:</strong><br>
                            <span style="color: var(--lp-dark-text); font-weight: 500;">Các gói Microsoft 365 Business (Basic/Standard) hoặc hình thức Cấp phép số lượng lớn (Volume Licensing).</span>
                        </div>
                    </div>

                    <div class="lp-card">
                        <div class="lp-card-icon"><i class="fas fa-university"></i></div>
                        <h3>Dự Án / Cơ Quan</h3>
                        <div style="font-size: 14px; margin-top: 10px;">
                            <strong style="color: var(--lp-primary-dark);">Nên chọn khi:</strong><br>
                            <span style="color: var(--lp-muted-text);">Có yêu cầu khắt khe về hồ sơ pháp lý, chứng nhận nhà phân phối, chuẩn quy trình báo giá và đấu thầu nhà nước.</span>
                            <br><br>
                            <strong style="color: #10b981;">Khuyên dùng:</strong><br>
                            <span style="color: var(--lp-dark-text); font-weight: 500;">Bản quyền Enterprise, Windows Server Datacenter đi kèm đầy đủ chứng từ CO/CQ nhập khẩu.</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- GIẢI PHÁP PHẦN MỀM -->
        <section id="danhmuc" class="lp-section">
            <div class="lp-container">
                <h2 class="lp-title">HỆ SINH THÁI GIẢI PHÁP PHẦN MỀM DOANH NGHIỆP</h2>
                <p class="lp-subtitle">Đầy đủ các công cụ từ hệ điều hành, vận hành, bảo mật cho đến các phần mềm quản
                    lý chuyên sâu.</p>

                <div class="lp-grid-3">
                    <div class="lp-solution-card">
                        <div class="lp-solution-header">Hệ Điều Hành & Văn Phòng</div>
                        <div class="lp-solution-body">
                            <ul class="lp-list-check">
                                <li>Windows 11 Pro / Windows Server</li>
                                <li>Microsoft 365 Business Standard</li>
                                <li>Office Home & Business 2021</li>
                                <li>Office LTSC Professional Plus</li>
                            </ul>
                        </div>
                    </div>
                    <div class="lp-solution-card">
                        <div class="lp-solution-header">Quản Lý & Vận Hành Doanh Nghiệp</div>
                        <div class="lp-solution-body">
                            <ul class="lp-list-check">
                                <li><strong>Zalo Business</strong> (Gói nâng cao chăm sóc khách hàng)</li>
                                <li>Phần mềm kế toán Misa / KiotViet</li>
                                <li>Hệ thống quản trị nhân sự & CRM</li>
                                <li>Giải pháp hóa đơn điện tử & Chữ ký số</li>
                            </ul>
                        </div>
                    </div>
                    <div class="lp-solution-card">
                        <div class="lp-solution-header">Bảo Mật & Thiết Kế Chuyên Sâu</div>
                        <div class="lp-solution-body">
                            <ul class="lp-list-check">
                                <li>Kaspersky Endpoint Security (Doanh nghiệp)</li>
                                <li>Adobe Creative Cloud (Photoshop, AI...)</li>
                                <li>AutoCAD LT / Full 3D bản quyền</li>
                                <li>CorelDRAW Graphics Suite</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- LICENSE CARE (Hỗ trợ như thế nào) -->
        <section id="quytrinh" class="lp-section lp-bg-light">
            <div class="lp-container">
                <h2 class="lp-title">LICENSE CARE - HỖ TRỢ NHƯ THẾ NÀO?</h2>
                <p class="lp-subtitle">Quy trình chuyên nghiệp - Đồng hành trọn vòng đời sản phẩm.</p>

                <div class="lp-grid-4">
                    <div class="lp-care-box">
                        <div class="lp-care-num">1</div>
                        <h4>Khảo Sát & Tư Vấn</h4>
                        <p>Đánh giá hệ thống hiện tại, đề xuất đúng phần mềm, đúng phiên bản để không lãng phí ngân
                            sách.</p>
                    </div>
                    <div class="lp-care-box">
                        <div class="lp-care-num">2</div>
                        <h4>Báo Giá & Hợp Đồng</h4>
                        <p>Gửi báo giá cạnh tranh, linh hoạt công nợ cho B2B. Cung cấp đầy đủ giấy tờ hợp pháp lệ.</p>
                    </div>
                    <div class="lp-care-box">
                        <div class="lp-care-num">3</div>
                        <h4>Triển Khai Cài Đặt</h4>
                        <p>Remote Online toàn quốc hoặc triển khai kỹ thuật tận nơi tại các thành phố lớn.</p>
                    </div>
                    <div class="lp-care-box">
                        <div class="lp-care-num">4</div>
                        <h4>Hỗ Trợ Trọn Đời</h4>
                        <p>Bảo hành kích hoạt, khắc phục sự cố phần mềm 24/7 trong suốt quá trình sử dụng.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- CONTACT FORM BANNER -->
        <section id="tuvan" class="lp-contact-banner scroll-section">
            <div class="lp-container">
                <div class="lp-contact-layout">
                    <div class="lp-contact-text">
                        <h2>Bạn cần tư vấn mua phần mềm bản quyền?</h2>
                        <p>Hãy để lại thông tin, chuyên viên cấp phép của Thanh Hương License Center sẽ liên hệ ngay lập
                            tức để tư vấn giải pháp tối ưu và gửi báo giá chiết khấu tốt nhất dành riêng cho bạn.</p>

                        <div
                            style="display: inline-flex; align-items: center; gap: 15px; background: rgba(255,255,255,0.15); padding: 15px 25px; border-radius: var(--lp-radius-sm); border: 1px solid rgba(255,255,255,0.3); margin-top: 20px;">
                            <i class="fas fa-phone-alt" style="font-size: 24px; color: var(--lp-accent);"></i>
                            <div>
                                <div
                                    style="font-size: 13px; text-transform: uppercase; font-weight: 600; opacity: 0.9;">
                                    Hotline Chuyên Viên Dự Án</div>
                                <div style="font-size: 22px; font-weight: 800;">0968.886.363</div>
                            </div>
                        </div>
                    </div>

                    <div class="lp-form-box">
                        <form id="softwareContactForm" method="POST">
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                                <div class="lp-input-group">
                                    <label>Họ tên / Doanh nghiệp *</label>
                                    <input type="text" name="name" class="lp-input" placeholder="Nhập tên đầy đủ" required>
                                </div>
                                <div class="lp-input-group">
                                    <label>Số điện thoại *</label>
                                    <input type="tel" name="phone" class="lp-input" placeholder="Nhập SĐT liên hệ" required>
                                </div>
                            </div>

                            <div class="lp-input-group">
                                <label>Nhóm khách hàng</label>
                                <select name="customer_group" id="target_group" class="lp-input">
                                    <option value="Cá nhân">Cá nhân / Gia đình</option>
                                    <option value="Hộ kinh doanh">Hộ kinh doanh (SME)</option>
                                    <option value="Doanh nghiệp">Doanh nghiệp lớn</option>
                                    <option value="Cơ quan / tổ chức">Dự án / Cơ quan nhà nước</option>
                                </select>
                            </div>

                            <div class="lp-input-group">
                                <label>Sản phẩm hoặc nhu cầu chi tiết</label>
                                <textarea name="note" class="lp-input" rows="3" placeholder="Ví dụ: Báo giá Zalo Business, Windows 11 Pro và hóa đơn VAT..."></textarea>
                            </div>

                            <div id="formMessage"
                                style="display:none; padding: 12px; border-radius: var(--lp-radius-sm); margin-bottom: 15px; font-size: 14px; font-weight: 600; text-align: center;">
                            </div>

                            <button type="submit" id="btnSubmitSw" class="lp-btn-submit">
                                GỬI YÊU CẦU BÁO GIÁ
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </section>

        <!-- FAQ SECTION -->
        <section class="lp-section">
            <div class="lp-container lp-faq-container">
                <h2 class="lp-title">GIẢI ĐÁP THẮC MẮC CHỌN PHẦN MỀM BẢN QUYỀN</h2>
                <div style="margin-top: 40px;">
                    <div class="lp-faq-item">
                        <div class="lp-faq-q">Phần mềm có xuất hóa đơn VAT đầy đủ
                            không?<i class="fas fa-chevron-down"></i></div>
                        <div class="lp-faq-a">Chắc chắn có. Mọi sản phẩm bản quyền từ Thanh Hương Technology đều được
                            xuất hóa đơn giá trị gia tăng (VAT) điện tử hợp pháp, giúp doanh nghiệp chứng minh sở hữu
                            trí tuệ hợp lệ khi có thanh tra kiểm tra.</div>
                    </div>
                    <div class="lp-faq-item">
                        <div class="lp-faq-q">Zalo Business và các phần mềm quản lý doanh nghiệp mua thế
                            nào?<i class="fas fa-chevron-down"></i></div>
                        <div class="lp-faq-a">Chúng tôi cung cấp mã kích hoạt trực tiếp từ nhà phát hành cho các gói
                            Zalo Business, phần mềm kế toán và quản trị với đầy đủ hợp đồng cung cấp dịch vụ, hỗ trợ cấu
                            hình tài khoản doanh nghiệp tối ưu nhất.</div>
                    </div>
                    <div class="lp-faq-item">
                        <div class="lp-faq-q">Thanh Hương có hỗ trợ cài đặt tận nơi
                            không?<i class="fas fa-chevron-down"></i></div>
                        <div class="lp-faq-a">Đối với các gói dự án doanh nghiệp tại Đà Nẵng, Hà Nội, TP.HCM, kỹ thuật
                            viên sẽ trực tiếp đến tận trụ sở để triển khai hệ thống. Với các khu vực khác, chúng tôi hỗ
                            trợ cài đặt từ xa qua UltraViewer / TeamViewer 100% miễn phí, vô cùng nhanh chóng.</div>
                    </div>
                    <div class="lp-faq-item">
                        <div class="lp-faq-q">Mua key giá siêu rẻ trên mạng có an toàn
                            không?<i class="fas fa-chevron-down"></i></div>
                        <div class="lp-faq-a"><strong>Tuyệt đối KHÔNG.</strong> Đó thường là Key Volume (key rò rỉ của
                            doanh nghiệp khác) hoặc Key tạo bằng tool lậu. Microsoft và các hãng sẽ quét định kỳ, khi
                            phát hiện bất thường thiết bị của bạn sẽ bị khóa bản quyền vĩnh viễn không báo trước, đồng
                            thời có nguy cơ mất an toàn dữ liệu nội bộ.</div>
                    </div>
                </div>
            </div>
        </section>

    </div> <!-- ĐÓNG VÙNG CÁCH LY CSS -->

    <!-- =======================================================
         KẾT NỐI FOOTER CỦA HỆ THỐNG GỐC (GIỮ NGUYÊN)
         ======================================================= -->
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    @include('templates.laptop.footer')

    <!-- ==========================================
         JAVASCRIPT XỬ LÝ GIAO DIỆN & AJAX
         ========================================== -->
    <script>
        $(document).ready(function() {
            
            // 1. SMART STICKY NAV & SCROLLSPY
            const navWrapper = document.getElementById('stickyNav');
            const sections = document.querySelectorAll('.scroll-section, .lp-section');
            const navLinks = document.querySelectorAll('.nav-link:not(.btn-nav-contact)');
            
            window.addEventListener('scroll', () => {
                let current = '';
                if (window.scrollY > 60) navWrapper.classList.add('shadow-active');
                else navWrapper.classList.remove('shadow-active');
                
                sections.forEach(section => {
                    if (scrollY >= (section.offsetTop - 150)) {
                        current = section.getAttribute('id');
                    }
                });
                
                navLinks.forEach(link => {
                    link.classList.remove('active');
                    if (link.getAttribute('href').includes(current) && current !== '' && current !== null) link.classList.add('active');
                });
            });

            // 2. NÚT SCROLL MƯỢT VÀ TỰ ĐIỀN FORM
            $('.lp-btn-scroll').click(function(e) {
                e.preventDefault();
                const scale = $(this).attr('data-target');
                
                if(scale) {
                    $('#target_group').val(scale); 
                }
                
                const target = document.getElementById('tuvan');
                const offset = 80; 
                const topPos = target.getBoundingClientRect().top + window.pageYOffset - offset;
                
                window.scrollTo({ top: topPos, behavior: 'smooth' }); 
                
                setTimeout(() => { 
                    $('input[name="name"]').focus({preventScroll:true}); 
                }, 600);
            });

            // 3. FAQ MƯỢT MÀ
            $('.lp-faq-q').click(function() {
                $('.lp-faq-q').not(this).removeClass('active').next('.lp-faq-a').slideUp(300);
                $(this).toggleClass('active').next('.lp-faq-a').slideToggle(300);
            });

            // 4. AJAX FORM TƯ VẤN BẢN QUYỀN
            $('#softwareContactForm').on('submit', function(e) {
                e.preventDefault();
                let btn = $('#btnSubmitSw');
                let msg = $('#formMessage');
                let oText = btn.html();
                
                btn.prop('disabled', true).css({'opacity': '0.7', 'cursor': 'not-allowed'}).html('<i class="fas fa-spinner fa-spin"></i> ĐANG GỬI...');
                msg.hide();

                $.ajax({
                    url: '{{ route("laptop.index.softwarepage") }}',
                    type: 'POST',
                    data: $(this).serialize(),
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    success: function(res) {
                        if(res.status === 'success') {
                            msg.css({'background-color': '#dcfce7', 'color': '#166534', 'border': '1px solid #bbf7d0'})
                               .html('<i class="fas fa-check-circle"></i> ' + res.msg).fadeIn();
                            $('#softwareContactForm')[0].reset();
                        } else {
                            msg.css({'background-color': '#fee2e2', 'color': '#991b1b', 'border': '1px solid #fecaca'})
                               .html('<i class="fas fa-exclamation-triangle"></i> ' + res.msg).fadeIn();
                        }
                    },
                    error: function() {
                        msg.css({'background-color': '#fee2e2', 'color': '#991b1b', 'border': '1px solid #fecaca'})
                           .html('<i class="fas fa-wifi"></i> Lỗi kết nối. Vui lòng thử lại sau!').fadeIn();
                    },
                    complete: function() {
                        btn.prop('disabled', false).css({'opacity': '1', 'cursor': 'pointer'}).html(oText);
                        setTimeout(() => { msg.fadeOut(); }, 6000);
                    }
                });
            });

            // Cuộn cho Menu Sticky
            $('.nav-link').click(function(e) {
                let target = $(this).attr('href');
                if (target && target.startsWith('#')) {
                    e.preventDefault();
                    let $targetElement = $(target);
                    if ($targetElement.length) {
                        let offset = 130; 
                        let topPos = $targetElement.offset().top - offset;
                        window.scrollTo({ top: topPos, behavior: 'smooth' });
                    }
                }
            });
        });
    </script>
</body>

</html>