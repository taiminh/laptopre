@extends('templates.laptop.master')

@section('header')
    {{-- ==================== SEO STANDARD 2026 ==================== --}}
    <title>Enterprise IT Solutions &amp; B2B Reseller Program - Thanh Huong Technology</title>
    <meta name="description" content="Thanh Huong Technology - Authorized B2B corporate computer supplier and distributor: Laptops, Desktops, Workstations, Servers, Monitors, Printers. 5-20% corporate savings, attractive wholesale rebates, 24/7 VIP on-site warranty.">
    <meta name="keywords" content="enterprise IT solutions, B2B computers, laptop distributor, B2B2C, B2B2B, SI, corporate IT hardware, wholesale laptops, laptopre">
    <meta name="robots" content="index, follow, max-image-preview:large">
    <meta name="author" content="Thanh Huong Technology">
    <link rel="canonical" href="{{ url()->current() }}">

    <meta property="og:title" content="Enterprise IT Solutions &amp; B2B Reseller Program - Thanh Huong Technology">
    <meta property="og:description" content="Comprehensive IT hardware solutions for enterprises, organizations, and B2B resellers.">
    <meta property="og:image" content="{{ url('/templates/laptopre/assets/images/trang-chu/27.jpg') }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="en_US">

    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "Organization",
        "name": "Thanh Huong Technology",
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
           UPGRADED STICKY MENU, PRODUCT PILLS & CONTACT CARDS STYLE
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

        /* --- Product Categories --- */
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

        /* --- About Us (Split Layout) --- */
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

        /* --- 4 Contact Cards UI --- */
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
            margin-bottom: -15px;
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
            width: 120px;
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
            max-width: 65%;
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
        .th-box-bottom-stripe {
            position: absolute;
            bottom: -2px;
            left: -2%;
            width: 100%;
            height: 20px;
            background: linear-gradient(90deg, #48a3f6, #38B6FF);
            border-radius: 50% 50% 0 0 / 100% 100% 0 0;
        }

        /* --- Centered Quote Form --- */
        .th-quote-form-centered {
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
            padding: 35px 20px;
        }
        /* =========================================================
           INFOBOX LAYOUT FOR BENEFITS
           ========================================================= */
        
        .th-value-col-wrapper {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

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
        
        .bg-blue-light { background: #eff6ff; color: #3b82f6; }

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
                <li><a href="/"><i class="fas fa-home"></i> Home</a></li>
                <li class="active">Enterprise &amp; B2B Solutions</li>
            </ol>
        </div>
    </nav>

    {{-- ==================== HERO BANNER ==================== --}}
    <section class="th-hero-banner" aria-label="Enterprise Solutions Banner">
        <img class="th-hero-img-desktop" alt="Enterprise IT Solutions and B2B Reseller Program"
             src="/templates/laptopre/assets/images/trang-chu/27.jpg">
        <img class="th-hero-img-mobile" alt="Enterprise IT Solutions and B2B Reseller Program"
             src="/templates/laptopre/assets/images/trang-chu/27.jpg">
    </section>

    {{-- ==================== GENERAL HEADING ==================== --}}
    <section class="th-tabs-wrapper pb-0">
        <div class="th-container">

            <div class="th-tabs-heading">
                <h1 class="th-tabs-title">PARTNER &amp; GROW WITH THANH HUONG TECHNOLOGY</h1>
                <p class="th-tabs-tagline">Relentless durability, uncompromising security – Elevate IT governance, multiply productivity, maximize cost savings.</p>
                <p class="th-tabs-lead">
                    Empowering every team member to work longer and smarter with commercial computing:
                    <strong>Durability, stability, security, seamless integration</strong>, and hardware deeply optimized for enterprise workflows.
                    <a href="javascript:void(0)" class="th-tabs-readmore" data-toggle="modal" data-target="#thModalArticle">
                        Read full article <i class="fas fa-arrow-right"></i>
                    </a>
                </p>
            </div>
        </div>
    </section>

    {{-- ==================== STICKY NAV SCROLL ==================== --}}
    <div class="th-sticky-nav-wrapper">
        <div class="th-container">
            <div class="th-sticky-nav-scroll">
                <a href="#quyen-loi" class="th-sticky-link active">Benefits</a>
                <a href="#tham-khao" class="th-sticky-link">Product Catalog</a>
                <a href="#ve-chung-toi" class="th-sticky-link">About Us</a>
                <a href="#doi-tac" class="th-sticky-link">Partners</a>
                <a href="#th-quote" class="th-sticky-link">Request a Quote</a>
            </div>
        </div>
    </div>

    {{-- ==================== MAIN CONTENT ==================== --}}
    <div class="th-container">

        {{-- ============ SECTION 1: BENEFITS ============ --}}
        <div id="quyen-loi">
            
            <ul class="nav nav-tabs th-b2b-tabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" id="tab-b2b1" data-toggle="tab" href="#pane-b2b1" role="tab" aria-controls="pane-b2b1" aria-selected="true">
                        <i class="fas fa-building"></i>
                        <span class="th-tab-label">Enterprises &amp; Organizations (End-User)</span>
                        <small>Corporate IT &amp; internal deployment</small>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="tab-b2b2" data-toggle="tab" href="#pane-b2b2" role="tab" aria-controls="pane-b2b2" aria-selected="false">
                        <i class="fas fa-handshake"></i>
                        <span class="th-tab-label">Resellers &amp; Dealers (Wholesale)</span>
                        <small>B2B2C · B2B2B · SI </small>
                    </a>
                </li>
            </ul>

            <div class="tab-content th-b2b-tab-content mb-5">

                {{-- ============ TAB 1 ============ --}}
                <div class="tab-pane fade show active" id="pane-b2b1" role="tabpanel" aria-labelledby="tab-b2b1">

                    <div>
                        <img loading="lazy" src="/templates/laptopre/assets/images/trang-chu/28.jpg" alt="Elevate Enterprise Productivity" class="img-fluid rounded">
                    </div>
                    <section class="th-value-grid mt-1">
                        {{-- Column 1: Financial --}}
                        <div class="th-value-col-wrapper">
                            
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-tags"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Exclusive B2B Pricing</h4>
                                    <p>Save <strong>5 - 20%</strong> immediately on hardware investments compared to listed retail prices.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-chart-pie"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Volume Discounts</h4>
                                    <p>Highly competitive tiered volume discounts based on cumulative annual procurement.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-calendar-check"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Flexible Credit Terms</h4>
                                    <p>Up to <strong>15 - 30 days</strong> net payment terms to optimize your corporate cash flow.</p>
                                    <a href="javascript:void(0)" class="th-infobox-link th-modal-trigger" data-modal="#thModalCongNoB2B">View eligibility <i class="fas fa-angle-right"></i></a>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-sync-alt"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Trade-In &amp; Upgrade Support</h4>
                                    <p>Top-value corporate trade-in subsidies when refreshing or upgrading your IT fleet.</p>
                                </div>
                            </div>
                        </div>

                        {{-- Column 2: VIP Support --}}
                        <div class="th-value-col-wrapper">
                            
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-user-shield"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Zero IT Burden</h4>
                                    <p>Dedicated VIP hotline with on-site warranty technicians dispatched directly to your office.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-laptop-medical"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Uninterrupted Operations</h4>
                                    <p>Immediate loaner devices of equivalent specs provided whenever primary units require servicing.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-box-open"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Free Turnkey Deployment</h4>
                                    <p>100% complimentary nationwide delivery, hardware installation, and initial system imaging.</p>
                                </div>
                            </div>
                        </div>

                        {{-- Column 3: Compliance --}}
                        <div class="th-value-col-wrapper">
                            
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-certificate"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Transparent Documentation</h4>
                                    <p>100% genuine products with full CO/CQ certificates and valid VAT e-Invoices for accounting.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-sliders-h"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Tailor-Made Configurations</h4>
                                    <p>Expert spec consultation and direct Configure-to-Order (CTO) factory procurement.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-shield-virus"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Secure Operations</h4>
                                    <p>Pre-installed genuine OS hardened for enterprise-grade security and long-term stability.</p>
                                </div>
                            </div>
                        </div>

                        {{-- Column 4: Privileges --}}
                        <div class="th-value-col-wrapper">
                            
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-gift"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Employee Perks Program</h4>
                                    <p>Exclusive discount vouchers granted to your company's staff for personal tech purchases.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-bolt"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Multiplied Productivity</h4>
                                    <p>True business-class hardware boosts real-world workflow processing speeds by 10 - 30%.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-handshake"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Long-Term Partnership</h4>
                                    <p>Beyond hardware supply, we partner with you to build sustainable, future-ready IT infrastructure.</p>
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- Part 2: Commercial Lineup --}}
                    <section class="th-commercial th-section-inner">
                        <div class="th-section-header th-section-header--inline text-center p-2">
                            <span class="th-section-eyebrow">Commercial Product Lineup</span>
                            <h2 class="th-section-title">Computers Engineered for Enterprises &amp; Organizations</h2>
                            <p class="th-section-subtitle">Certified to MIL-STD-810H military standards and Energy Star — delivering seamless performance, uncompromising security, streamlined IT management, and peak efficiency.</p>
                        </div>

                        <div class="th-commercial-grid">
                            <article class="th-commercial-card">
                                <div class="th-commercial-icon"><i class="fas fa-shield-halved"></i></div>
                                <h3>Extreme Durability</h3>
                                <p>MIL-STD-810H &amp; Energy Star certified — built for 24/7 uninterrupted operation.</p>
                            </article>
                            <article class="th-commercial-card">
                                <div class="th-commercial-icon"><i class="fas fa-eye"></i></div>
                                <h3>Employee Well-Being</h3>
                                <p>Eyesafe 2.0 &amp; TÜV Rheinland displays paired with whisper-quiet ISO 7779 acoustics.</p>
                            </article>
                            <article class="th-commercial-card">
                                <div class="th-commercial-icon"><i class="fas fa-lock"></i></div>
                                <h3>End-to-End Security</h3>
                                <p>TPM 2.0, FIPS 140-2 encryption, and Windows Hello biometrics safeguard corporate data.</p>
                            </article>
                            <article class="th-commercial-card">
                                <div class="th-commercial-icon"><i class="fas fa-gears"></i></div>
                                <h3>Effortless IT Management</h3>
                                <p>Intel vPro Enterprise &amp; ISV certifications enable seamless remote fleet administration.</p>
                            </article>
                            <article class="th-commercial-card">
                                <div class="th-commercial-icon"><i class="fas fa-plug"></i></div>
                                <h3>Comprehensive Connectivity</h3>
                                <p>Built-in RJ45 LAN, HDMI, and Thunderbolt ports — instant, dongle-free connectivity.</p>
                            </article>
                            <article class="th-commercial-card">
                                <div class="th-commercial-icon"><i class="fas fa-user-shield"></i></div>
                                <h3>Internal Access Control</h3>
                                <p>Windows 11 Pro, role-based BIOS permissions, and peripheral port locks prevent data leaks.</p>
                            </article>
                            <article class="th-commercial-card">
                                <div class="th-commercial-icon"><i class="fas fa-headset"></i></div>
                                <h3>Dedicated Support</h3>
                                <p>Next-business-day On-site Service warranty at your office with 24/7 technical assistance.</p>
                            </article>
                            <article class="th-commercial-card">
                                <div class="th-commercial-icon"><i class="fas fa-chart-line"></i></div>
                                <h3>Maximized ROI</h3>
                                <p>Modular chassis design allows effortless RAM/SSD upgrades and an extended lifecycle.</p>
                            </article>
                        </div>
                    </section>

                </div>{{-- /tab 1 --}}

                {{-- ============ TAB 2 ============ --}}
                <div class="tab-pane fade" id="pane-b2b2" role="tabpanel" aria-labelledby="tab-b2b2">

                    <div>
                        <img loading="lazy" src="/templates/laptopre/assets/images/trang-chu/dai-ly-en.jpg" alt="B2B Reseller and Wholesale Partner Program" class="img-fluid rounded">
                    </div>

                    <section class="th-value-grid mt-1">
                        {{-- Column 1: Profitability --}}
                        <div class="th-value-col-wrapper">
                            
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-percent"></i></div>
                                <div class="th-infobox-content">
                                    <h4>High Profit Margins</h4>
                                    <p>Rock-bottom wholesale pricing structured to maximize margins for dealers and resellers.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-piggy-bank"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Volume Rebates</h4>
                                    <p>Cashback rebate programs of up to <strong>1%</strong> based on total periodic purchase volume.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-hand-holding-usd"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Rapid Capital Turnover</h4>
                                    <p>Flexible <strong>15 - 30 days</strong> postpaid credit lines to accelerate your working capital.</p>
                                    <a href="javascript:void(0)" class="th-infobox-link th-modal-trigger" data-modal="#thModalCongNoDaiLy">View eligibility <i class="fas fa-angle-right"></i></a>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-shield-alt"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Price Protection Guarantee</h4>
                                    <p>Stock inventory with confidence, shielded against sudden market price drops or fluctuations.</p>
                                </div>
                            </div>
                        </div>

                        {{-- Column 2: Sales Enablement --}}
                        <div class="th-value-col-wrapper">
                            
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-user-tie"></i></div>
                                <div class="th-infobox-content">
                                    <h4>1-on-1 Account Manager</h4>
                                    <p>Dedicated specialists providing real-time stock checks and instant quotes to help you close deals fast.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-industry"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Project &amp; Tender Fulfillment</h4>
                                    <p>Direct factory ordering capabilities to fulfill large-scale corporate tenders and SI projects.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-folder-open"></i></div>
                                <div class="th-infobox-content">
                                    <h4>White-Label Digital Assets</h4>
                                    <p>Ready-to-use unwatermarked product photography and professional spec sheets for your sales team.</p>
                                </div>
                            </div>
                        </div>

                        {{-- Column 3: Operations --}}
                        <div class="th-value-col-wrapper">
                            
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-box-tissue"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Blind Dropshipping</h4>
                                    <p>Unbranded delivery straight to your end-customers with 100% supplier anonymity.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-exchange-alt"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Zero Dead-Stock Risk</h4>
                                    <p>Flexible SKU rotation, buy-back policies, and joint clearance support to keep capital moving.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-file-invoice"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Fast-Track Paperwork</h4>
                                    <p>100% VAT-compliant stock with rapid issuance of e-invoices, contracts, and import dossiers.</p>
                                </div>
                            </div>
                        </div>

                        {{-- Column 4: Technical --}}
                        <div class="th-value-col-wrapper">
                            
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-user-cog"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Reliable Technical Backing</h4>
                                    <p>Senior IT engineers ready to handle troubleshooting and warranty claims on behalf of resellers.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-clipboard-check"></i></div>
                                <div class="th-infobox-content">
                                    <h4>100% Factory-Accurate Specs</h4>
                                    <p>Strict quality control ensures exact OEM configurations, safeguarding your reputation with clients.</p>
                                </div>
                            </div>
                            <div class="th-infobox">
                                <div class="th-infobox-icon bg-blue-light"><i class="fas fa-user-secret"></i></div>
                                <div class="th-infobox-content">
                                    <h4>Strict Non-Circumvention</h4>
                                    <p>Ironclad partner ethics: we never contact, solicit, or poach your end-customer accounts.</p>
                                </div>
                            </div>
                        </div>
                    </section>

                </div>{{-- /tab 2 --}}

            </div>{{-- /tab-content --}}
        </div>

        {{-- ============ SECTION 2: PRODUCT CATALOG ============ --}}
        <section id="tham-khao" class="th-section border-top mt-2 pt-5">
            <div class="th-section-header text-center mb-2">
                <span class="th-section-eyebrow">Hardware Ecosystem</span>
                <h2 class="th-section-title">Explore Our Product Catalog</h2>
                <p class="th-section-subtitle">A complete portfolio of IT hardware and software tailored for professionals, enterprises, and large-scale projects.</p>
            </div>
            
            <div class="th-category-pills">
                <a href="/laptop" target="_blank" class="th-cat-pill"><i class="fas fa-laptop mr-2"></i> Laptops</a>
                <a href="/may-ban" target="_blank" class="th-cat-pill"><i class="fas fa-desktop mr-2"></i> Desktops &amp; Workstations</a>
                <a href="/phu-kien" target="_blank" class="th-cat-pill"><i class="fas fa-headphones mr-2"></i> Accessories</a>
                <a href="/phan-mem" target="_blank" class="th-cat-pill"><i class="fab fa-windows mr-2"></i> Software</a>
                <a href="/may-in" target="_blank" class="th-cat-pill"><i class="fas fa-print mr-2"></i> Printers</a>
                <a href="/man-hinh-may-tinh" target="_blank" class="th-cat-pill"><i class="fas fa-tv mr-2"></i> Monitors</a>
                <a href="/may-tinh-bang" target="_blank" class="th-cat-pill"><i class="fas fa-tablet-alt mr-2"></i> Tablets</a>
            </div>
        </section>

        {{-- ============ SECTION 3: ABOUT US & CONTACT ============ --}}
        <section id="ve-chung-toi" class="th-section border-top mt-5 pt-5">
            
            <!-- Short Introduction -->
            <div class="th-about-split">
                <div class="th-about-text">
                    <span class="th-section-eyebrow">About Us</span>
                    <h2 class="th-section-title">Thanh Huong Technology</h2>
                    <p>Driven by a relentless passion for durability and system stability, Thanh Huong Technology has remained steadfast in distributing specialized Commercial computing hardware. We take pride in delivering legendary, military-grade machines that keep your enterprise IT infrastructure running at peak performance.</p>
                    <p>As an authorized distributor for leading global technology brands, our greatest pride is the <strong>unwavering trust of our partners and clients</strong>. We don't just sell hardware — we deliver peace of mind through expert consultation, responsive after-sales service, and a deep understanding of enterprise operations.</p>
                </div>
                <div class="th-about-img">
                    <img loading="lazy" src="/templates/laptopre/assets/images/trang-chu/about.jpg" alt="About Thanh Huong Technology">
                </div>
            </div>

            <!-- 4 Contact Cards (Central 1 - Central 2 - North - South) -->
            <div class="th-section-header text-center mt-5 mb-4">
                <h2 class="th-section-title">CONTACT OUR B2B ENTERPRISE SALES OFFICES</h2>
            </div>

            <div class="th-contact-cards-grid">

                <!-- Central Region Branch 1 -->
                <div class="th-card-wrapper">
                    <div class="th-region-badge">Central Vietnam</div>
                    <div class="th-contact-box">
                        <div class="th-box-shape">
                            <img src="/templates/laptopre/assets/images/logo-thanh-huong-trang-new.png" alt="Thanh Huong" loading="lazy">
                        </div>
                        <h4 class="th-box-title">DA NANG B2B DIVISION 1</h4>
                        <ul class="th-box-info">
                            <li><i class="fas fa-map-marker-alt"></i> <div><strong>143 Ham Nghi St.</strong><br><span>Thanh Khe Dist., Da Nang City</span></div></li>
                            <li><i class="fas fa-phone-volume"></i> <div><a href="tel:0949121368" class="text-dark font-weight-bold" style="text-decoration:none;">0949 121 368</a></div></li>
                            <li><i class="fas fa-comment-dots"></i> <div><a href="https://zalo.me/0949121368" target="_blank" style="color: #0068ff; font-weight:bold; text-decoration:none;">Chat via Zalo</a></div></li>
                            <li><i class="fas fa-envelope"></i> <div><a href="mailto:sale@laptopre.vn" class="text-dark" style="text-decoration:none;">sale@laptopre.vn</a></div></li>
                        </ul>
                        <div class="th-box-bottom-stripe"></div>
                    </div>
                </div>

                <!-- Central Region Branch 2 -->
                <div class="th-card-wrapper">
                    <div class="th-region-badge">Central Vietnam</div>
                    <div class="th-contact-box">
                        <div class="th-box-shape">
                            <img src="/templates/laptopre/assets/images/logo-thanh-huong-trang-new.png" alt="Thanh Huong" loading="lazy">
                        </div>
                        <h4 class="th-box-title">DA NANG B2B DIVISION 2</h4>
                        <ul class="th-box-info">
                            <li><i class="fas fa-map-marker-alt"></i> <div><strong>24 Thai Thi Boi St.</strong><br><span>Thanh Khe Dist., Da Nang City</span></div></li>
                            <li><i class="fas fa-phone-volume"></i> <div><a href="tel:0968886363" class="text-dark font-weight-bold" style="text-decoration:none;">096 888 63 63</a></div></li>
                            <li><i class="fas fa-comment-dots"></i> <div><a href="https://zalo.me/0968886363" target="_blank" style="color: #0068ff; font-weight:bold; text-decoration:none;">Chat via Zalo</a></div></li>
                            <li><i class="fas fa-envelope"></i> <div><a href="mailto:sale@laptopre.vn" class="text-dark" style="text-decoration:none;">sale@laptopre.vn</a></div></li>
                        </ul>
                        <div class="th-box-bottom-stripe"></div>
                    </div>
                </div>

                <!-- Northern Region -->
                <div class="th-card-wrapper">
                    <div class="th-region-badge">Northern Vietnam</div>
                    <div class="th-contact-box">
                        <div class="th-box-shape">
                            <img src="/templates/laptopre/assets/images/logo-thanh-huong-trang-new.png" alt="Thanh Huong" loading="lazy">
                        </div>
                        <h4 class="th-box-title">HANOI B2B DIVISION</h4>
                        <ul class="th-box-info">
                            <li><i class="fas fa-map-marker-alt"></i> <div><strong>22 Alley 178 Thai Ha St.</strong><br><span>Dong Da Dist., Hanoi</span></div></li>
                            <li><i class="fas fa-phone-volume"></i> <div><a href="tel:0969936777" class="text-dark font-weight-bold" style="text-decoration:none;">096 9936 777</a></div></li>
                            <li><i class="fas fa-comment-dots"></i> <div><a href="https://zalo.me/0969936777" target="_blank" style="color: #0068ff; font-weight:bold; text-decoration:none;">Chat via Zalo</a></div></li>
                            <li><i class="fas fa-envelope"></i> <div><a href="mailto:sale@laptopre.vn" class="text-dark" style="text-decoration:none;">sale@laptopre.vn</a></div></li>
                        </ul>
                        <div class="th-box-bottom-stripe"></div>
                    </div>
                </div>

                <!-- Southern Region -->
                <div class="th-card-wrapper">
                    <div class="th-region-badge">Southern Vietnam</div>
                    <div class="th-contact-box">
                        <div class="th-box-shape">
                            <img src="/templates/laptopre/assets/images/logo-thanh-huong-trang-new.png" alt="Thanh Huong" loading="lazy">
                        </div>
                        <h4 class="th-box-title">HO CHI MINH CITY B2B DIVISION</h4>
                        <ul class="th-box-info">
                            <li><i class="fas fa-map-marker-alt"></i> <div><strong>51 A4 St.</strong><br><span>Bay Hien Ward, Tan Binh Dist., HCMC</span></div></li>
                            <li><i class="fas fa-phone-volume"></i> <div><a href="tel:0345674889" class="text-dark font-weight-bold" style="text-decoration:none;">0345 674 889</a></div></li>
                            <li><i class="fas fa-comment-dots"></i> <div><a href="https://zalo.me/0345674889" target="_blank" style="color: #0068ff; font-weight:bold; text-decoration:none;">Chat via Zalo</a></div></li>
                            <li><i class="fas fa-envelope"></i> <div><a href="mailto:sale@laptopre.vn" class="text-dark" style="text-decoration:none;">sale@laptopre.vn</a></div></li>
                        </ul>
                        <div class="th-box-bottom-stripe"></div>
                    </div>
                </div>
            </div>

        </section>

    </div>

    {{-- ==================== AUTHORIZED PARTNERS ==================== --}}
    <section id="doi-tac" class="th-section th-section--white mt-5 border-top">
        <div class="th-container th-text-center">
            <h2 class="th-section-title th-section-title--dark">Authorized Brand Partners</h2>
            <div class="th-brands-row th-brands-row--color">
                @foreach($brands ?? [] as $brand)
                    @php $abLogo = th_brand_chip_logo($brand, $brands ?? null); @endphp
                    <img loading="lazy" src="{{ $abLogo ?: ($brand->image_logo ? '/upload/' . $brand->image_logo : '') }}"
                         alt="{{ $brand->slug ?? 'Brand' }}"
                         class="th-brand-img"
                         title="{{ $brand->slug ?? '' }}">
                @endforeach
            </div>
        </div>
    </section>

    {{-- ==================== QUOTE FORM (Centered) ==================== --}}
    <section id="th-quote" class="th-quote-section border-top">
        <div class="th-container">
            <div class="th-quote-card">
                <div class="th-quote-form th-quote-form-centered">
                    <h3 class="th-quote-title text-center"><i class="fas fa-file-invoice-dollar"></i> Build Order &amp; Request a B2B Quote</h3>
                    <p class="th-quote-desc text-center">
                        Quickly select products for quotation — our project specialists will respond with our best B2B pricing within <strong>30 minutes</strong>.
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
                            <label><input type="radio" name="txtGender" value="Anh" {{ $sessionGenderVal === 'Anh' ? 'checked' : '' }}><span>Mr.</span></label>
                            <label><input type="radio" name="txtGender" value="Chị" {{ $sessionGenderVal === 'Chị' ? 'checked' : '' }}><span>Ms.</span></label>
                        </div>

                        <div class="th-grid-2">
                            <div class="form-group mb-0 input-icon-wrapper">
                                <input type="text" name="txtCustomerName" id="b2b-name" class="th-input" placeholder="Contact Full Name (*)" value="{{ $sessionName }}" required>
                            </div>
                            
                            <div style="position: relative;">
                                <!-- If logged in: Readonly and highlighted in green -->
                                <input type="tel" name="txtCustomerMobile" id="b2b-phone" class="th-input" placeholder="Zalo / Mobile Number (*)" value="{{ $sessionPhone }}" 
                                    {{ $isLoggedIn ? 'readonly' : '' }} 
                                    style="{{ $isLoggedIn ? 'background-color: #f0fdf4; color: #059669; font-weight: bold; border-color: #a7f3d0;' : '' }}" required>
                                
                                <!-- Change button: Show if logged in, hide otherwise -->
                                <button type="button" id="btn-change-phone" class="{{ $isLoggedIn ? '' : 'd-none' }}" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); background: #e2e8f0; border: none; color: #1b7ad8; font-weight: 600; font-size: 11px; padding: 4px 8px; border-radius: 4px; cursor: pointer; transition: 0.2s;">Change</button>
                            </div>
                        </div>

                        <div class="th-mb-3">
                            <input type="text"  name="txtCompanyName"     id="b2b-company" class="th-input" placeholder="Company / Organization / Reseller Name" value="{{ $sessionCompany }}">
                        </div>
                        <div class="th-mb-3">
                            <input type="text"  name="txtMasothue"        id="b2b-masothue" class="th-input" placeholder="Tax ID (MST)" value="{{ $sessionTaxCode }}">
                        </div>

                        <div class="th-mb-3">
                            <input type="email" name="txtCustomerEmail"   id="b2b-email"   class="th-input" placeholder="Email Address for Quotation" value="{{ $sessionEmail }}">
                        </div>

                        <div class="th-mb-3 th-product-search-wrap">
                            <label class="th-search-label">
                                <i class="fas fa-search"></i> Search Products to Quote
                            </label>

                            <div class="th-search-input-row">
                                <select id="b2b-product-type" class="th-input th-input-select">
                                    <option value="">All Categories</option>
                                    <option value="laptop">Laptops</option>
                                    <option value="may-ban">Desktops</option>
                                    <option value="man-hinh-may-tinh">Monitors</option>
                                    <option value="may-in">Printers</option>
                                </select>
                                <input type="text" id="b2b-product-search" class="th-input" placeholder="Enter product name or SKU..." autocomplete="off">
                                <button type="button" id="b2b-search-btn" class="th-btn-search">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>

                            <div id="b2b-search-result" class="th-search-dropdown" style="display:none;">
                                <div class="th-search-dropdown-header">
                                    <span id="b2b-search-count">0 results</span>
                                    <a href="javascript:void(0)" id="b2b-clear-search" class="th-search-clear">
                                        <i class="fas fa-times"></i> Clear
                                    </a>
                                </div>
                                <ul id="b2b-search-list" class="th-search-list"></ul>
                                <div id="b2b-search-empty" class="th-search-empty" style="display:none;">
                                    <i class="fas fa-box-open"></i> No matching products found.
                                </div>
                            </div>

                            <div class="th-selected-wrap">
                                <label class="th-selected-label">
                                    <i class="fas fa-shopping-cart"></i> Selected Products <span id="b2b-selected-count" class="th-selected-count">0</span>
                                </label>
                                <ul id="b2b-selected-list" class="th-selected-list"></ul>
                            </div>
                        </div>
                        <div class="th-mb-3">
                            <textarea           name="note"   id="b2b-note"   class="th-input" placeholder="Additional requirements or custom configurations (optional)"></textarea>
                        </div>

                        <button type="button" class="th-btn-submit" id="b2b-submit-btn">
                            <i class="fas fa-paper-plane"></i> SUBMIT QUOTE REQUEST
                        </button>

                        <p class="th-secure-note">
                            <i class="fas fa-shield-halved"></i> All submitted information is strictly confidential.
                        </p>
                    </form>
                </div>
            </div>
        </div>
    </section>

</div>

{{-- ==================== SYSTEM MODALS ==================== --}}

{{-- 1. ZALO AUTH MODAL FOR B2B FORM --}}
<div class="modal fade th-modal" id="b2bZaloAuthModal" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 16px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
            <div class="modal-header d-flex align-items-center justify-content-between" style="background: #fff; border-bottom: 1px solid #f0f0f0; padding: 15px 20px; border-radius: 16px 16px 0 0;">
                <h5 class="modal-title" id="b2bModalTitle" style="font-weight: 700; font-size: 16px; margin: 0; color: #111;">
                    @if(session()->has('current_customer_phone'))
                        <i class="fas fa-file-invoice-dollar text-primary mr-2"></i> Submit B2B Quote Request
                    @else
                        <i class="fas fa-shield-alt text-primary mr-2"></i> Phone Number Verification
                    @endif
                </h5>
                <button type="button" class="close" data-dismiss="modal" style="color: #333; opacity: 0.8; outline: none; padding: 0; margin: 0;">&times;</button>
            </div>
            
            <div class="modal-body p-3 text-center" style="background: #fff; border-radius: 0 0 16px 16px;">
                
                <!-- STEP 1: ENTER OTP -->
                <div id="b2b-step-otp">
                    <div class="mb-4">
                        <img loading="lazy" src="/templates/laptopre/assets/images/zalo.png" style="width: 50px; margin-bottom: 15px;" alt="Zalo">
                        <h5 style="font-weight: 700; color: #1b7ad8;">Enter Zalo Verification Code</h5>
                        <p style="color: #64748b; font-size: 13.5px;">A 6-digit OTP code has been sent via Zalo to <strong id="b2b_display_phone" style="color: #d70018;"></strong></p>
                    </div>
                    
                    <div class="form-group mb-4">
                        <input type="text" id="b2b_otp_input" class="form-control mx-auto" placeholder="Enter 6-digit OTP" maxlength="6" style="height: 50px; border-radius: 8px; font-size: 24px; font-weight: bold; text-align: center; letter-spacing: 4px; width: 100%;">
                    </div>
                    
                    <button type="button" id="btn-b2b-verify-otp" class="btn btn-block text-white" style="height: 48px; border-radius: 8px; font-weight: bold; font-size: 15px; background: #48a3f6; transition: 0.2s;">
                        VERIFY OTP CODE
                    </button>
                </div>

                <!-- STEP 2: REVIEW & CONFIRM QUOTE DETAILS -->
                <div id="b2b-step-confirm" style="display: none;">
                    <div class="mb-3">
                        <h5 style="font-weight: 700; color: #059669; margin-bottom: 5px;">Verification Successful!</h5>
                        <p style="color: #64748b; font-size: 13px;">Please review your details below before submitting the quote request.</p>
                    </div>
                    
                    <!-- Action buttons layout -->
                    <div class="th-b2b-actions-wrapper">
                        <!-- Row 1: Secondary buttons -->
                        <div class="th-b2b-actions-grid">
                            <button type="button" id="btn-b2b-download" class="th-btn-modern th-btn-outline">
                                <i class="fas fa-file-excel text-success"></i> Download Excel Quote
                            </button>
                            <button type="button" id="btn-b2b-copy" class="th-btn-modern th-btn-outline">
                                <i class="fas fa-copy text-info"></i> Copy Quote Details
                            </button>
                        </div>
                        
                        <!-- Row 2: Primary Submit Button -->
                        <button type="button" id="btn-b2b-final-submit" class="th-btn-modern th-btn-primary">
                            <i class="fas fa-paper-plane"></i> Confirm &amp; Send Quote Request
                        </button>
                        
                    </div>
                    
                    <!-- Review Box -->
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 15px; margin-bottom: 20px; text-align: left; font-size: 13.5px;">
                        
                        <h6 style="color: #1b7ad8; font-weight: 700; border-bottom: 1px solid #e2e8f0; padding-bottom: 8px; margin-bottom: 10px;">Contact Information</h6>
                        <div style="margin-bottom: 6px;"><strong>Contact:</strong> <span id="b2b-confirm-name"></span></div>
                        <div style="margin-bottom: 6px;"><strong>Phone:</strong> <span id="b2b-confirm-phone"></span> <i class="fas fa-check-circle text-success ml-1" title="Verified"></i></div>
                        <div style="margin-bottom: 6px;"><strong>Company:</strong> <span id="b2b-confirm-company"></span></div>
                        <div style="margin-bottom: 6px;"><strong>Tax ID:</strong> <span id="b2b-confirm-tax"></span></div>
                        <div style="margin-bottom: 6px;"><strong>Email:</strong> <span id="b2b-confirm-email"></span></div>
                        <div style="margin-bottom: 15px;"><strong>Notes:</strong> <span id="b2b-confirm-note" style="color: #d70018; font-style: italic;"></span></div>

                        <h6 style="color: #1b7ad8; font-weight: 700; border-bottom: 1px solid #e2e8f0; padding-bottom: 8px; margin-bottom: 10px;">Selected Products</h6>
                        <div id="b2b-confirm-products">
                            <!-- JS Renders Product List Here -->
                        </div>
                    </div>
                    <div class="th-b2b-actions-wrapper">
                        <!-- Row 3: Edit Button -->
                        <button type="button" id="btn-b2b-edit-info" class="th-btn-modern th-btn-text mt-2">
                            <i class="fas fa-edit"></i> Back to Edit Information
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
                    <i class="fas fa-lightbulb"></i> Elevating Enterprise Productivity
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body th-modal-body">
                <div class="th-modal-hero">
                    <img loading="lazy" src="/templates/laptopre/assets/images/trang-chu/27.jpg" alt="Elevating Enterprise Productivity" class="img-fluid">
                </div>

                <h2 class="th-modal-h2">When Every Working Minute of Your Team Counts</h2>
                <p>In today's competitive business landscape, every working minute of your staff represents a direct corporate investment. Yet are the tools they rely on genuinely helping them work longer and more effectively — or silently draining their daily output?</p>
                <p>We understand that for an enterprise, a computer is far more than a piece of hardware; it is a commitment to continuous operational uptime. That is why our dedicated <strong>commercial business computers</strong> are engineered to answer a critical question: <em>How can we empower every employee to work longer and more reliably while staying completely secure and comfortable?</em></p>

                <h3 class="th-modal-h3">The secret lies in deep optimization and stringent commercial standards</h3>
                <div class="th-modal-feature-grid">
                    <div class="th-modal-feature">
                        <i class="fas fa-shield-halved"></i>
                        <h4>Uncompromising Durability &amp; Stability</h4>
                        <p>Zero minor glitches and smooth performance under demanding conditions (backed by MIL-STD-810H and Energy Star certifications), eliminating costly downtime caused by hardware failures.</p>
                    </div>
                    <div class="th-modal-feature">
                        <i class="fas fa-eye"></i>
                        <h4>Engineered for Health &amp; Deep Focus</h4>
                        <p>Featuring Eyesafe Certified 2.0 and TÜV Rheinland Low Blue Light displays alongside ultra-quiet acoustics (ISO 7779/9296), allowing staff to stay focused longer without eye strain or distraction.</p>
                    </div>
                    <div class="th-modal-feature">
                        <i class="fas fa-lock"></i>
                        <h4>Enterprise-Grade Security, Total Peace of Mind</h4>
                        <p>Discrete TPM 2.0, FIPS 140-2 encryption, and hardware biometrics safeguard your company's critical data assets at the highest level.</p>
                    </div>
                    <div class="th-modal-feature">
                        <i class="fas fa-gears"></i>
                        <h4>Unified Fleet &amp; Effortless Management</h4>
                        <p>ISV Certified for seamless compatibility with specialized software and powered by Intel vPro® Enterprise for streamlined, remote IT fleet maintenance.</p>
                    </div>
                </div>

                <h3 class="th-modal-h3">Why do efficiency gains multiply as your organization scales?</h3>
                <p>The answer lies in the compounding productivity effect. Imagine an optimized commercial workstation saving a single employee <strong>1 productive hour per day</strong>. Across a 100-person organization, that translates to 100 extra productive hours every single day — a massive surge in collective output without adding headcount.</p>

                <div class="th-modal-quote">
                    <i class="fas fa-quote-left"></i>
                    <p>Don't just buy computers. Invest in a <strong>sustainable performance solution</strong> built for your enterprise's future.</p>
                </div>

                <div class="th-modal-three-cols">
                    <div class="th-modal-three-col">
                        <i class="fas fa-lock"></i>
                        <h5>Invest in Peace of Mind</h5>
                        <p>TPM 2.0 and vPro security protect leadership from data breaches while keeping IT administration effortless.</p>
                    </div>
                    <div class="th-modal-three-col">
                        <i class="fas fa-bolt"></i>
                        <h5>Invest in Output</h5>
                        <p>All-day eye comfort (Low Blue Light), whisper-quiet fans, and lag-free heavy workloads (ISV Certified).</p>
                    </div>
                    <div class="th-modal-three-col">
                        <i class="fas fa-shield-halved"></i>
                        <h5>Invest in Longevity</h5>
                        <p>Military-grade resilience lowers power consumption, repair overhead, and hardware replacement cycles.</p>
                    </div>
                </div>

                <p>Rooted in a deep passion for reliability and endurance, Thanh Huong Technology has focused exclusively on commercial-grade computing since day one. We stand behind <strong>legendary workhorses</strong> including Lenovo ThinkPad, Lenovo ThinkStation, Lenovo ThinkBook, HP EliteBook, HP ZBook Workstations, ASUS ExpertBook, ExpertCenter, Dell Latitude, and Dell Precision…</p>
                <div class="th-modal-hero">
                    <img loading="lazy" src="/templates/laptopre/assets/images/trang-chu/banner-thiet-bi-cntt.jpg" alt="Genuine IT Hardware at Thanh Huong" class="img-fluid">
                </div>
                <p>As a premier distributor and authorized partner of global leaders like Lenovo, ASUS, HP, and Dell, our greatest achievement is the <strong>unconditional trust of our clients</strong>. Organizations choose Thanh Huong not only for genuine products, but for our consultative expertise and deep understanding of real-world IT operations.</p>

                <div class="th-modal-cta">
                    <h4>Thanh Huong Technology — Delivering Peace of Mind &amp; Optimal IT Solutions</h4>
                    <button type="button" class="th-modal-cta-btn th-modal-scroll" data-scroll-target="#th-quote">
                        <i class="fas fa-paper-plane"></i> Get Consultation Now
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
                    <i class="fas fa-hand-holding-usd"></i> B2B Corporate Credit Terms
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p class="th-modal-lead">Enterprises meeting the following criteria qualify for a 15 - 30 day net credit line:</p>
                <div class="th-modal-requirement">
                    <div class="th-modal-req-num">1</div>
                    <div class="th-modal-req-body">
                        <h4>Transaction History</h4>
                        <p>Successfully completed and settled at least <strong>03 to 05 initial purchase orders</strong>.</p>
                    </div>
                </div>
                <div class="th-modal-requirement">
                    <div class="th-modal-req-num">2</div>
                    <div class="th-modal-req-body">
                        <h4>Legal Documentation</h4>
                        <p>Valid Business Registration Certificate with <strong>01+ year</strong> of active operation and a signed Master Supply Agreement.</p>
                    </div>
                </div>
                <div class="th-modal-requirement">
                    <div class="th-modal-req-num">3</div>
                    <div class="th-modal-req-body">
                        <h4>Credit Assessment &amp; Approval</h4>
                        <p>Credit limit and net payment duration are reviewed and formally approved in writing by our Finance Department.</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary th-modal-scroll" data-scroll-target="#th-quote">
                    <i class="fas fa-paper-plane"></i> Request Consultation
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
                    <i class="fas fa-handshake"></i> Reseller Credit Line Eligibility
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p class="th-modal-lead">Resellers meeting the following criteria qualify for a 15 - 30 day credit line for 100% cash flow flexibility:</p>
                <div class="th-modal-requirement">
                    <div class="th-modal-req-num">1</div>
                    <div class="th-modal-req-body">
                        <h4>Transaction History</h4>
                        <p>Successfully completed and settled at least <strong>03 to 05 initial wholesale orders</strong>.</p>
                    </div>
                </div>
                <div class="th-modal-requirement">
                    <div class="th-modal-req-num">2</div>
                    <div class="th-modal-req-body">
                        <h4>Legal Documentation</h4>
                        <p>Valid Business Registration Certificate with <strong>01+ year</strong> of active operation and a signed Master Dealer Agreement.</p>
                    </div>
                </div>
                <div class="th-modal-requirement">
                    <div class="th-modal-req-num">3</div>
                    <div class="th-modal-req-body">
                        <h4>Credit Assessment &amp; Approval</h4>
                        <p>Credit limit and net payment duration are reviewed and formally approved in writing by our Finance Department.</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary th-modal-scroll" data-scroll-target="#th-quote">
                    <i class="fas fa-handshake"></i> Register as a Reseller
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

    function formatGenderLabel(val) {
        if (val === 'Anh') return 'Mr.';
        if (val === 'Chị') return 'Ms.';
        return val || '';
    }

    /**
     * Normalize product data returned from server.
     * Server queries Configs table -> id is config_id.
     */
    function normalizeProduct(p){
        return Object.assign({}, p, {
            id : parseInt(p.id || p.config_id || 0, 10),
            config_id  : parseInt(p.config_id || p.id || 0, 10),
            product_id : parseInt(p.product_id || (p.color && p.color.product_id) || 0, 10)
        });
    }

    function renderDropdown(items){
        $list.empty();
        if(!items || !items.length){
            $empty.show();
            $count.text('0 results');
            return;
        }
        $empty.hide();
        $count.text(items.length + (items.length === 1 ? ' result' : ' results'));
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
                            <span class="th-search-price">${p.price ? p.price : 'Contact'}</span>
                        </p>
                    </div>
                    <button type="button" class="th-search-add ${isSel ? 'is-added' : ''}" aria-label="Add">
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
                    <button type="button" class="th-selected-remove" aria-label="Remove">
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
     * Get selected products payload with qty + config_id.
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
                $empty.show().html('<i class="fas fa-exclamation-triangle"></i> Connection error. Please try again.');
                $count.text('0 results');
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
    // ZALO OTP VERIFICATION & B2B QUOTE SUBMISSION FLOW
    // ========================================================================
    
    let loggedInPhone = "{{ session()->get('current_customer_phone', '') }}";
    let isPhoneVerified = (loggedInPhone !== "") ? true : false;

    function populateConfirmModal() {
        let genderRaw = $('input[name="txtGender"]:checked').val() || '';
        let genderLabel = formatGenderLabel(genderRaw);
        let name = $('#b2b-name').val() || '';
        
        $('#b2b-confirm-name').text((genderLabel ? genderLabel + ' ' : '') + name);
        $('#b2b-confirm-phone').text($('#b2b-phone').val());
        $('#b2b-confirm-company').text($('#b2b-company').val() || 'Not provided');
        $('#b2b-confirm-tax').text($('#b2b-masothue').val() || 'Not provided');
        $('#b2b-confirm-email').text($('#b2b-email').val() || 'Not provided');
        $('#b2b-confirm-note').text($('#b2b-note').val() || 'None');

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
                        <div style="font-size: 12px; color: #1b7ad8; white-space: nowrap;">Qty: <strong style="font-size: 14px;">${qty}</strong></div>
                    </div>`;
            });
        } else {
            prodHtml = '<div style="color: #64748b; font-style: italic;">No specific products selected (General consultation requested)</div>';
        }
        $('#b2b-confirm-products').html(prodHtml);
    }

    // 1. CLICK "SUBMIT QUOTE REQUEST" BELOW FORM
    $('#b2b-submit-btn').on('click', function(){
        const name  = $('#b2b-name').val().trim();
        const phone = $('#b2b-phone').val().trim();
        const token = $('input[name="_token"]').val();
        const email = $('#b2b-email').val().trim();

        if(!name){ alert('Please enter your Full Name!'); $('#b2b-name').focus(); return; }
        if(!phone || phone.length < 9){ alert('Please enter a valid Phone Number!'); $('#b2b-phone').focus(); return; }
        
        if (email !== '') {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                alert('Invalid Email format. Please check again!');
                $('#b2b-email').focus();
                return;
            }
        }

        if(selectedMap.size === 0){
            if(!confirm('You have not selected any products yet. Proceed with submitting a general quote request?')) return;
        }

        if (loggedInPhone !== "" && phone === loggedInPhone) {
            isPhoneVerified = true;
        }

        if (!isPhoneVerified) {
            const $btn = $(this);
            const orig = $btn.html();
            $btn.html('<i class="fas fa-spinner fa-spin"></i> VERIFYING...').prop('disabled', true);

            $.ajax({
                url: "{{ route('ajax.send_zalo_otp', [], false) }}", 
                type: 'POST',
                data: { phone: phone, name: name, _token: token, locale: 'en' },
                dataType: 'json',
                success: function(res) {
                    $btn.html(orig).prop('disabled', false);
                    if (res.success) {
                        $('#b2bModalTitle').html('<i class="fas fa-shield-alt text-primary mr-2"></i> Phone Number Verification');
                        $('#b2b-step-otp').show();
                        $('#b2b-step-confirm').hide();
                        $('#b2b_otp_input').val('');
                        $('#b2b_display_phone').text(phone);
                        $('#b2bZaloAuthModal').modal('show');
                    } else {
                        $('#b2bModalTitle').html('<i class="fas fa-file-invoice-dollar text-primary mr-2"></i> Submit B2B Quote Request');
                        alert(res.message || 'Unable to send Zalo OTP. Please double-check your phone number.');
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 429) {
                        alert('Too many requests. Please wait 1 minute and try again.');
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        alert(xhr.responseJSON.message);
                    } else {
                        alert('Network error, please try again later!');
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

    // 2. CLICK "VERIFY OTP CODE" IN MODAL
    $('#btn-b2b-verify-otp').on('click', function() {
        const phone = $('#b2b-phone').val().trim();
        const name = $('#b2b-name').val().trim();
        const otp = $('#b2b_otp_input').val().trim();
        const token = $('input[name="_token"]').val();

        if (otp.length < 6) {
            alert('Please enter all 6 digits of the OTP code.');
            $('#b2b_otp_input').focus();
            return;
        }

        const $btn = $(this);
        const orig = $btn.html();
        $btn.html('<i class="fas fa-spinner fa-spin"></i> VERIFYING...').prop('disabled', true);

        $.ajax({
            url: "{{ route('ajax.verify_zalo_otp', [], false) }}",
            type: 'POST',
            data: { phone: phone, name: name, otp: otp, _token: token, locale: 'en' },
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
                    $('#b2bModalTitle').html('<i class="fas fa-file-invoice-dollar text-primary mr-2"></i> Submit B2B Quote Request');
                    populateConfirmModal();
                    $('#b2b-step-otp').hide();
                    $('#b2b-step-confirm').fadeIn();

                } else {
                    alert(res.message || 'Invalid OTP code!');
                }
            },
            error: function(xhr) {
                if (xhr.status === 429) {
                    alert('Too many attempts. Please wait 1 minute and try again.');
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    alert(xhr.responseJSON.message);
                } else {
                    alert('Connection error, please try again!');
                }
                $btn.html(orig).prop('disabled', false);
            }
        });
    });

    // 3. CLICK "BACK TO EDIT INFORMATION" IN STEP 2 MODAL
    $('#btn-b2b-edit-info').on('click', function() {
        $('#b2bZaloAuthModal').modal('hide'); 
    });

    // 4. CLICK "CONFIRM & SEND QUOTE REQUEST" IN STEP 2 MODAL
    $('#btn-b2b-final-submit').on('click', function() {
        $('#b2bZaloAuthModal').modal('hide');
        executeSubmitB2BForm();
    });

    // ========================================================================
    // 5. "DOWNLOAD EXCEL QUOTE" BUTTON - server Excel export (with config_id)
    // ========================================================================
    $('#btn-b2b-download').on('click', function() {
        const $btn = $(this);
        const token = $('input[name="_token"]').val();

        const products = getSelectedPayload();

        if (products.length === 0) {
            if (!confirm('You have not selected any products. The Excel sheet will have an empty product list. Continue downloading?')) {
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
        $btn.html('<i class="fas fa-spinner fa-spin"></i><span>GENERATING...</span>').prop('disabled', true);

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
                const fname = 'Quote_' + info.phone.replace(/[^0-9]/g, '') + '_' + today.getFullYear() + pad(today.getMonth()+1) + pad(today.getDate()) + '.xlsx';
                a.download = fname;
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                window.URL.revokeObjectURL(url);

                $btn.html('<i class="fas fa-check-circle"></i><span>DOWNLOADED</span>')
                    .addClass('th-b2b-btn--success-flash');
                setTimeout(() => {
                    $btn.html(orig).removeClass('th-b2b-btn--success-flash').prop('disabled', false);
                }, 2200);
            },
            error: function(xhr) {
                $btn.html(orig).prop('disabled', false);
                let msg = 'Unable to download file. Please try again later.';
                if (xhr.status === 422 && xhr.responseText) {
                    try {
                        const r = JSON.parse(xhr.responseText);
                        if (r.message) msg = r.message;
                    } catch (e) {}
                } else if (xhr.responseText && xhr.responseText.indexOf('Vui lòng nhập') >= 0) {
                    msg = 'Please enter your Full Name and Phone Number before downloading.';
                }
                alert(msg);
            }
        });
    });

    // ========================================================================
    // 6. "COPY QUOTE DETAILS" BUTTON
    // ========================================================================
    function buildCopyText() {
        const genderRaw = $('input[name="txtGender"]:checked').val() || '';
        const gender = formatGenderLabel(genderRaw) || 'Mr./Ms.';
        const name = $('#b2b-name').val().trim();
        const phone = $('#b2b-phone').val().trim();
        const company = $('#b2b-company').val().trim();
        const masothue = $('#b2b-masothue').val().trim();
        const email = $('#b2b-email').val().trim();
        const note = $('#b2b-note').val().trim();

        const lines = [];
        lines.push(gender + ' ' + name);
        lines.push('Phone: ' + (phone ? phone.replace(/[^0-9]/g, '') : '0xxx'));
        if (company)  lines.push('Company: ' + company);
        if (masothue) lines.push('Tax ID: ' + masothue);
        if (email)    lines.push('Email: ' + email);
        if (note)     lines.push('Notes: ' + note);

        let totalRetail = 0;

        if (selectedMap.size > 0) {
            lines.push('');
            lines.push('Products Requested for B2B Quotation:');
            selectedMap.forEach(raw => {
                const p = normalizeProduct(raw);
                const qty = parseInt($('input[name="product_qty['+p.id+']"]').val() || 1, 10);
                let price = '';
                if (p.price && !isNaN(parseFloat(String(p.price).replace(/[^0-9]/g,'')))) {
                    const v = parseInt(String(p.price).replace(/[^0-9]/g,''), 10);
                    price = v.toLocaleString('vi-VN').replace(/,/g, '.') + ' VND';
                    totalRetail += v * qty;
                }
                lines.push('- ' + p.name + ' | Qty: ' + qty + (price ? ' | Retail Price: ' + price : '') + ' | Config ID: ' + (p.config_id || '—'));
            });
        } else {
            lines.push('');
            lines.push('Products Requested: (None selected - general consultation)');
        }

        lines.push('');
        const totalStr = totalRetail > 0
            ? totalRetail.toLocaleString('vi-VN').replace(/,/g, '.') + ' VND'
            : '0 VND';
        lines.push('Total Retail Reference (Incl. VAT): ' + totalStr);

        return lines.join('\n');
    }

    $('#btn-b2b-copy').on('click', function() {
        const $btn = $(this);
        const text = buildCopyText();

        function flashSuccess() {
            const orig = $btn.html();
            $btn.html('<i class="fas fa-check-circle"></i><span>COPIED</span>')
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
            try { document.execCommand('copy'); cb(); } catch (e) { alert('Unable to copy, please try again.'); }
            document.body.removeChild(ta);
        }
    });

    // 7. CLICK "CHANGE" PHONE NUMBER BELOW FORM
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

    // MAIN SUBMIT FUNCTION (SAVE DATA & SEND B2B EMAIL) — includes config_id
    function executeSubmitB2BForm() {
        const token = $('input[name="_token"]').val();
        const $btn = $('#b2b-submit-btn');
        const orig = $btn.html();
        
        $btn.html('<i class="fas fa-spinner fa-spin"></i> SENDING...').prop('disabled', true);

        const payload = {
            _token: token,
            locale: 'en',
            txtGender: $('input[name="txtGender"]:checked').val(),
            txtCustomerName: $('#b2b-name').val().trim(),
            txtCustomerMobile: $('#b2b-phone').val().trim(),
            txtCompanyName: $('#b2b-company').val().trim(),
            txtMasothue: $('#b2b-masothue').val().trim(),
            txtCustomerEmail: $('#b2b-email').val().trim(),
            note: $('#b2b-note').val().trim(),
            products: getSelectedPayload()
        };

        $.ajax({
            url: "{{ route('ajax.b2b.contact', [], false) }}",
            type: 'POST',
            data: payload,
            dataType: 'json',
            success: function(res){
                if(res.success){
                    alert('Quote request submitted successfully! Our B2B specialist will contact you shortly.');
                    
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
                    alert(res.message || 'Failed to submit quote request.'); 
                }
            },
            error: function(){ alert('Network error, please try again later!'); },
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
       MODAL OPEN/CLOSE HANDLERS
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
       CLOSE MODAL & SMOOTH SCROLL TO SECTION (SCROLLSPY)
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

    // Auto-highlight Sticky Menu on scroll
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