@extends('templates.laptop.master')

@section('header')
    <title>{{ @$this_policy->question.' - Thanh Hương Technology' ?? 'Chính sách và thông tin tại Thanh Hương' }}</title>
    @if(isset($this_policy) && $this_policy)
        <meta name="description" content="{{ $this_policy->question }} - Thanh Hương Technology">
        <meta property="og:title" content="{{ $this_policy->question }} - Thanh Hương Technology">
        <meta property="og:description" content="{{ $this_policy->question }} - Thanh Hương Technology">
    @else
        <meta name="description" content="Chính sách và thông tin tại Thanh Hương - Hệ thống bán lẻ laptop và linh kiện chính hãng.">
        <meta property="og:title" content="Chính sách & Thông tin - Thanh Hương Technology">
        <meta property="og:description" content="Giải đáp mọi thắc mắc của Quý khách hàng về chính sách mua hàng, bảo hành, đổi trả.">
    @endif
    <meta name="keywords" content="Laptop rẻ, laptop Đà Nẵng, mua laptop, bảo hành laptop, chính sách đổi trả" />
    <meta property="og:image" content="{{ url('/templates/laptopre/assets/images/BannerHieuS.png') }}" />
    <meta property="og:url" itemprop="url" content="{{ url()->current() }}">
    <meta property="og:type" content="website" />

    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/trangchu.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/policy.css') }}">
@stop

@section('content')
<style>:root{--faq-primary:#0159A0;--faq-primary-dark:#003D73;--faq-primary-light:#E6F2FB;--faq-primary-soft:#D1E6F5;--faq-gold:#F5A623;--faq-success:#10B981;--faq-text-dark:#1E2A38;--faq-text-body:#4B5563;--faq-text-muted:#6B7280;--faq-bg-page:#F4F8FC;--faq-bg-white:#FFFFFF;--faq-border:#E5EBF1;--faq-border-card:#eaecf0;--faq-radius:10px;--faq-radius-lg:14px;--sidebar-width:260px;--th-transition:all 0.3s cubic-bezier(0.4,0,0.2,1);--th-shadow-sm:0 2px 8px rgba(1,89,160,0.06);--th-shadow-md:0 8px 24px rgba(1,89,160,0.08)}html,.footer{background:#f4f8fc}.faq-section{background:var(--faq-bg-page);min-height:85vh;padding:20px 0 40px;margin-top:0}.faq-wrapper{width:100%;max-width:100%;margin:0 auto;padding:0 12px}@media (min-width:768px) and (max-width:991.98px){.faq-wrapper{padding:0 20px}}@media (min-width:992px){.faq-wrapper{max-width:var(--th-container-max,960px);padding:0}}.faq-page-header{text-align:center;margin-bottom:16px}.faq-page-header h2{font-size:20px;font-weight:800;color:var(--faq-primary);margin:0 0 4px;line-height:1.3}@media (min-width:768px){.faq-page-header h2{font-size:24px}}.faq-page-header h2 i{color:var(--faq-gold);margin-right:8px}.faq-page-header p{font-size:13px;color:var(--faq-text-muted);margin:0}@media (min-width:768px){.faq-page-header p{font-size:14px}}.faq-main{display:flex;gap:16px;align-items:flex-start}.faq-sidebar{background:var(--faq-bg-white);border:1px solid var(--faq-border-card);border-radius:8px;width:var(--sidebar-width);flex-shrink:0;position:relative;transition:width 0.3s cubic-bezier(0.4,0,0.2,1)}@media (max-width:991px){.faq-sidebar{position:fixed;top:0;left:0;width:280px;height:100vh;z-index:9999;border-radius:0;transform:translateX(-100%);transition:transform 0.3s ease;overflow-y:auto;overflow-x:hidden}.faq-sidebar.is-open{transform:translateX(0)}}@media (min-width:992px){.faq-sidebar{position:sticky;top:75px}.faq-sidebar-body{max-height:calc(100vh - 200px);overflow-y:auto;overflow-x:hidden}.faq-sidebar-body::-webkit-scrollbar{width:4px}.faq-sidebar-body::-webkit-scrollbar-thumb{background:var(--faq-border);border-radius:2px}.faq-sidebar.is-collapsed{width:64px}.faq-sidebar.is-collapsed .faq-sidebar-header h3,.faq-sidebar.is-collapsed .faq-category-btn span,.faq-sidebar.is-collapsed .faq-category-btn i.arrow{display:none}.faq-sidebar.is-collapsed .faq-sidebar-header{justify-content:center;padding:14px 0}.faq-sidebar.is-collapsed .faq-category-btn{justify-content:center;padding:14px 0;border-radius:8px}.faq-sidebar.is-collapsed .faq-category-btn i.cat-icon{width:auto;font-size:20px;margin-right:0}.faq-sidebar.is-collapsed .faq-sidebar-body{padding:10px 8px}.faq-sidebar.is-collapsed .faq-category-card{border:none;margin-bottom:4px}.faq-sidebar.is-collapsed .faq-category-items{display:none !important}@keyframes tooltipFadeIn{from{opacity:0;transform:translateY(-50%) translateX(-5px)}to{opacity:1;transform:translateY(-50%) translateX(0)}}.faq-sidebar.is-collapsed .faq-category-btn:hover::after{content:attr(data-title);position:absolute;left:calc(100% + 12px);top:50%;background:var(--faq-text-dark);color:#fff;padding:6px 12px;border-radius:6px;font-size:13px;white-space:nowrap;z-index:9999;pointer-events:none;box-shadow:0 4px 12px rgba(0,0,0,0.15);opacity:0;animation:tooltipFadeIn 0.2s forwards 0.15s}.faq-sidebar.is-collapsed .faq-category-btn:hover::before{content:'';position:absolute;left:100%;top:50%;border:6px solid transparent;border-right-color:var(--faq-text-dark);margin-left:0;z-index:9999;pointer-events:none;opacity:0;animation:tooltipFadeIn 0.2s forwards 0.15s}}.faq-collapse-btn{position:absolute;top:10px;right:-14px;width:28px;height:28px;background:#fff;border:1px solid var(--faq-border-card);border-radius:50%;color:var(--faq-primary);font-size:12px;cursor:pointer;display:none;align-items:center;justify-content:center;transition:all 0.2s;z-index:100;box-shadow:0 2px 5px rgba(0,0,0,0.1)}.faq-collapse-btn:hover{background:var(--faq-primary-light);color:var(--faq-primary-dark)}@media (min-width:992px){.faq-collapse-btn{display:flex}}.faq-sidebar-header{padding:12px 16px;background:linear-gradient(135deg,var(--faq-primary) 0%,var(--faq-primary-dark) 100%);color:#fff;display:flex;align-items:center;gap:10px;position:relative;border-radius:8px 8px 0 0}@media (max-width:991px){.faq-sidebar-header{display:none}}.faq-sidebar-header>i{font-size:18px;color:var(--faq-gold)}.faq-sidebar-header h3{margin:0;font-size:15px;font-weight:700;color:#fff;flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.faq-sidebar-mobile-header{display:flex;align-items:center;gap:10px;padding:14px 16px;background:linear-gradient(135deg,var(--faq-primary) 0%,var(--faq-primary-dark) 100%);color:#fff}@media (min-width:992px){.faq-sidebar-mobile-header{display:none !important}}.faq-sidebar-mobile-header>i{font-size:18px;color:var(--faq-gold)}.faq-sidebar-mobile-header h3{margin:0;font-size:15px;font-weight:700;color:#fff;flex:1}.faq-sidebar-close{width:32px;height:32px;border-radius:50%;border:none;background:rgba(255,255,255,0.2);color:#fff;font-size:16px;cursor:pointer;display:flex;align-items:center;justify-content:center}.faq-sidebar-close:hover{background:rgba(255,255,255,0.3)}.faq-sidebar-body{padding:10px}.faq-category-card{border:1px solid var(--faq-border-card);border-radius:8px;margin-bottom:8px;overflow:hidden}.faq-category-card:last-child{margin-bottom:0}.faq-category-btn{display:flex;align-items:center;gap:10px;width:100%;padding:12px;background:#f8f9fa;border:none;cursor:pointer;font-size:14px;font-weight:600;color:#333;text-align:left;transition:all 0.2s;position:relative}.faq-category-btn span{flex:1;overflow:hidden;text-overflow:ellipsis}.faq-category-btn:hover{background:#f0f7ff;color:var(--faq-primary)}.faq-category-btn.active{background:#f0f7ff;color:var(--faq-primary)}.faq-category-btn i.cat-icon{font-size:16px;color:var(--faq-primary);width:24px}.faq-category-btn i.arrow{font-size:12px;color:#adb5bd;transition:transform 0.2s}.faq-category-btn.active i.arrow{transform:rotate(180deg);color:var(--faq-primary)}.faq-category-items{display:none;padding:5px 0}.faq-category-items.open{display:block}.faq-question-link{display:flex;align-items:center;gap:8px;padding:8px 12px;border-radius:6px;margin:2px 6px;font-size:13px;color:#555;text-decoration:none;transition:all 0.2s}.faq-question-link:hover{background:#f4f6f8;color:var(--faq-primary)}.faq-question-link i{font-size:10px;color:#ccc;transition:color 0.2s}.faq-question-link:hover i{color:var(--faq-primary)}.faq-question-link.active{background:var(--faq-primary);color:#fff;font-weight:600}.faq-question-link.active i{color:#fff}.faq-subcategory-btn{width:100%;background:transparent;border:none;cursor:pointer;justify-content:space-between;outline:none;margin-bottom:2px}.faq-subcategory-btn span{text-align:left}.faq-subcategory-btn .sub-arrow{font-size:10px;transition:transform 0.3s ease;color:#94a3b8}.faq-subcategory-btn.open .sub-arrow{transform:rotate(180deg);color:var(--faq-primary)}.faq-subcategory-btn.active-folder{background:#f8fafc;color:var(--faq-primary);font-weight:600}.faq-subcategory-btn.active-folder .folder-icon{color:var(--faq-primary)}.faq-subcategory-items{padding-left:15px;border-left:1px dashed #cbd5e1;margin-left:17px;margin-top:2px;margin-bottom:8px}.faq-subcategory-items .sub-link{padding:6px 12px;font-size:12.5px;margin:2px 0}.faq-content{flex:1;min-width:0}.faq-content-card{background:var(--faq-bg-white);border-radius:8px;border:1px solid var(--faq-border-card);overflow:hidden;animation:fadeIn 0.3s ease}.faq-content-header{padding:14px 16px;border-bottom:1px solid var(--faq-border);display:flex;align-items:center;gap:12px;background:#f8fafc}@media (min-width:768px){.faq-content-header{padding:16px 20px}}.faq-content-header-icon{width:38px;height:38px;background:var(--faq-primary-light);border-radius:8px;display:flex;align-items:center;justify-content:center;color:var(--faq-primary);font-size:17px}@media (min-width:768px){.faq-content-header-icon{width:42px;height:42px;font-size:18px}}.faq-content-header h2{margin:0;font-size:16px;font-weight:800;color:var(--faq-text-dark);flex:1}@media (min-width:768px){.faq-content-header h2{font-size:22px;color:var(--faq-primary)}}.faq-content-body{padding:16px}@media (min-width:768px){.faq-content-body{padding:20px}}.th-wr-header-detail{display:flex;flex-direction:column;align-items:center;text-align:center;gap:20px;background:#ffffff;border:1px solid #e2e8f0;border-radius:16px;padding:24px;margin-bottom:30px;box-shadow:0 4px 15px rgba(0,0,0,0.03)}@media (min-width:768px){.th-wr-header-detail{flex-direction:row;text-align:left;padding:30px;gap:30px}}.th-wr-logo-box{width:120px;height:120px;background:#f8fafc;border:1px solid #f1f5f9;border-radius:16px;display:flex;align-items:center;justify-content:center;padding:15px;flex-shrink:0;box-shadow:inset 0 2px 4px rgba(0,0,0,0.02)}.th-wr-logo-box img{max-width:100%;max-height:100%;object-fit:contain}.th-wr-info-box{flex:1;display:flex;flex-direction:column;gap:8px}.th-wr-info-box h1{font-size:24px;font-weight:800;color:#0f172a;margin:0;text-transform:uppercase;letter-spacing:-0.5px}.th-wr-info-box p{font-size:15px;color:#475569;margin:0}.th-wr-info-box strong{color:#0159a0;font-weight:700;font-size:18px}.th-wr-action{margin-top:10px}@media (min-width:768px){.th-wr-action{margin-top:12px}}.th-wr-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:10px 20px;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;text-decoration:none !important;transition:var(--th-transition)}.th-wr-btn-outline{background:var(--faq-bg-white);border:1px solid var(--faq-primary);color:var(--faq-primary)}.th-wr-btn-outline:hover{background:var(--faq-primary);color:var(--faq-bg-white);box-shadow:var(--th-shadow-md)}.th-wr-filter-box{background:var(--faq-bg-white);border:1px solid var(--faq-border);border-radius:12px;padding:20px;margin-bottom:30px;box-shadow:var(--th-shadow-sm)}.th-wr-filter-row{display:grid;grid-template-columns:1fr;gap:15px;align-items:end}@media (min-width:768px){.th-wr-filter-row{grid-template-columns:2fr 1fr auto}}.th-wr-form-group{display:flex;flex-direction:column;gap:8px}.th-wr-form-group label{font-size:13px;font-weight:700;color:var(--faq-text-dark);text-transform:uppercase}.th-wr-form-control{height:44px;border:1px solid #cbd5e1;border-radius:8px;padding:0 15px;font-size:14px;color:var(--faq-text-dark);outline:none;transition:0.2s;background:#f8fafc}.th-wr-form-control:focus{border-color:var(--faq-primary);background:var(--faq-bg-white);box-shadow:0 0 0 3px rgba(1,89,160,0.1)}.th-wr-chips{display:flex;flex-wrap:wrap;gap:10px;margin-top:15px}.th-wr-chip{padding:6px 14px;background:#f1f5f9;border:1px solid var(--faq-border);border-radius:20px;font-size:13px;color:var(--faq-text-body);cursor:pointer;transition:0.2s;font-weight:500}.th-wr-chip:hover{background:#e0f2fe;border-color:#7dd3fc;color:#0369a1}.th-wr-chip.active{background:var(--faq-primary);border-color:var(--faq-primary);color:var(--faq-bg-white)}.th-wr-center-list{display:flex;flex-direction:column;gap:16px;margin-bottom:20px}.th-wr-center-card{background:var(--faq-bg-white);border:1px solid var(--faq-border);border-radius:12px;padding:20px;transition:var(--th-transition);box-shadow:var(--th-shadow-sm);animation:thFadeIn 0.3s ease}.th-wr-center-card:hover{border-color:#93c5fd;box-shadow:var(--th-shadow-md);transform:translateY(-2px)}.th-wr-city-tag{display:inline-flex;align-items:center;gap:6px;background:var(--faq-primary-light);color:var(--faq-primary);font-size:12px;font-weight:700;padding:4px 10px;border-radius:6px;margin-bottom:12px;text-transform:uppercase}.th-wr-center-body{display:grid;grid-template-columns:1fr;gap:15px}@media (min-width:768px){.th-wr-center-body{grid-template-columns:2fr 1fr;gap:20px}}.th-wr-info-row{display:flex;align-items:flex-start;gap:10px;font-size:14px;color:var(--faq-text-dark);margin-bottom:10px;line-height:1.5}.th-wr-info-row i{margin-top:3px;font-size:14px;width:16px;text-align:center;color:var(--faq-primary)}.th-wr-meta-block{padding-top:15px;border-top:1px dashed var(--faq-border);font-size:13px;color:var(--faq-text-body)}@media (min-width:768px){.th-wr-meta-block{padding-top:0;border-top:none;border-left:1px dashed var(--faq-border);padding-left:20px}}.th-wr-meta-block strong{color:var(--faq-text-dark);display:block;margin-bottom:4px}@keyframes thFadeIn{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}.th-wr-header{text-align:center;margin-bottom:20px}.th-wr-header h2{font-size:22px;font-weight:800;color:#0f172a;text-transform:uppercase;margin:0}.th-wr-brand-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:12px;margin-bottom:40px}@media (min-width:576px){.th-wr-brand-grid{grid-template-columns:repeat(3,1fr)}}@media (min-width:768px){.th-wr-brand-grid{grid-template-columns:repeat(4,1fr);gap:16px}}@media (min-width:992px){.th-wr-brand-grid{grid-template-columns:repeat(6,1fr)}}.th-wr-brand-card{background:var(--faq-bg-white);border:1px solid var(--faq-border);border-radius:8px;padding:15px 10px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-decoration:none !important;transition:0.3s ease}.th-wr-brand-card:hover,.th-wr-brand-card.active{border-color:var(--faq-primary);box-shadow:0 4px 12px rgba(1,89,160,0.1);transform:translateY(-3px)}.th-wr-brand-card.active{background:var(--faq-primary-light)}.th-wr-brand-name{font-size:13px;font-weight:600;color:var(--faq-text-body);margin-top:10px}.th-wr-brand-card:hover .th-wr-brand-name,.th-wr-brand-card.active .th-wr-brand-name{color:var(--faq-primary)}.th-wr-brand-logo-fallback{display:none}.th-wr-lookup-section{background:var(--faq-bg-white);border:1px solid var(--faq-border);border-radius:12px;padding:30px 20px;text-align:center;margin-bottom:40px;box-shadow:0 4px 20px rgba(0,0,0,0.03)}.th-wr-lookup-title{font-size:20px;font-weight:800;color:var(--faq-text-dark);text-transform:uppercase;margin-bottom:20px}.th-wr-radio-group{display:flex;flex-wrap:wrap;justify-content:center;gap:20px;margin-bottom:20px}.th-wr-radio-label{font-size:14px;font-weight:500;color:var(--faq-text-dark);cursor:pointer;display:flex;align-items:center;gap:6px}.th-wr-lookup-form{display:flex;flex-wrap:wrap;justify-content:center;gap:10px;max-width:600px;margin:0 auto}.th-wr-lookup-input{flex:1;min-width:250px;height:46px;border:1px solid #cbd5e1;border-radius:23px;padding:0 20px;font-size:14px;outline:none;transition:0.2s;background:#f8fafc}.th-wr-lookup-input:focus{border-color:var(--faq-primary);background:var(--faq-bg-white);box-shadow:0 0 0 3px rgba(1,89,160,0.1)}.th-wr-lookup-btn{height:46px;padding:0 30px;background:var(--faq-primary);color:var(--faq-bg-white);border:none;border-radius:23px;font-weight:600;font-size:14px;cursor:pointer;transition:0.2s;text-transform:uppercase}.th-wr-lookup-btn:hover{background:var(--faq-primary-dark)}.th-wr-lookup-hotline{width:100%;margin-top:15px;font-size:14px;color:var(--faq-text-muted)}.th-wr-lookup-hotline strong{color:var(--faq-primary);font-size:16px}.faq-empty{text-align:center;padding:40px 16px}.faq-empty i{font-size:42px;color:#e5ebf1;margin-bottom:12px}.faq-empty h5{font-size:15px;font-weight:700;color:var(--faq-text-body);margin:0 0 6px}.faq-empty p{font-size:13px;color:var(--faq-text-muted);margin:0}.faq-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:9998}.faq-overlay.active{display:block}.faq-fab{display:flex;position:fixed;top:150px;left:12px;width:44px;height:44px;border-radius:50%;background:var(--faq-primary);color:#fff;border:none;font-size:16px;align-items:center;justify-content:center;box-shadow:0 2px 12px rgba(1,89,160,0.4);cursor:pointer;z-index:9997;transition:all 0.3s}.faq-fab:hover{transform:scale(1.1);background:var(--faq-primary-dark)}@media (min-width:992px){.faq-fab{display:none}}@keyframes fadeIn{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:translateY(0)}}</style>

<div class="faq-section">
    <div class="faq-wrapper">
        
        {{-- Header --}}
        <div class="faq-page-header">
            <h2><i class="fas fa-question-circle"></i>Chính sách & Thông tin</h2>
            <p>Giải đáp mọi thắc mắc của Quý khách hàng</p>
        </div>

        {{-- FAB (Mobile/iPad) --}}
        <button type="button" class="faq-fab" id="faqFab">
            <i class="fas fa-bars"></i>
        </button>

        {{-- Overlay --}}
        <div class="faq-overlay" id="faqOverlay"></div>

        {{-- Main --}}
        <div class="faq-main">

            {{-- Sidebar --}}
            <aside class="faq-sidebar" id="faqSidebar">
                
                {{-- NÚT COLLAPSE GẮN VÀO VIỀN PHẢI CỦA SIDEBAR --}}
                <button type="button" class="faq-collapse-btn" id="faqCollapseBtn" title="Đóng/Mở Danh mục">
                    <i class="fas fa-chevron-left" id="faqCollapseIcon"></i>
                </button>

                {{-- Mobile Header --}}
                <div class="faq-sidebar-mobile-header">
                    <i class="fas fa-list"></i>
                    <h3>Danh mục</h3>
                    <button type="button" class="faq-sidebar-close" id="faqSidebarClose">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                {{-- Desktop Header --}}
                <div class="faq-sidebar-header">
                    <i class="fas fa-list"></i>
                    <h3>Danh mục</h3>
                </div>

                {{-- Body --}}
                <div class="faq-sidebar-body">
                    
                    {{-- CSS Bổ sung cho Menu 3 cấp --}}
                    <style>.faq-subcategory-btn{width:100%;background:transparent;border:none;cursor:pointer;justify-content:space-between;outline:none;margin-bottom:2px}.faq-subcategory-btn span{text-align:left}.faq-subcategory-btn .sub-arrow{font-size:10px;transition:transform 0.3s ease;color:#94a3b8}.faq-subcategory-btn.open .sub-arrow{transform:rotate(180deg);color:var(--faq-primary)}.faq-subcategory-btn.active-folder{background:#f8fafc;color:var(--faq-primary);font-weight:600}.faq-subcategory-btn.active-folder .folder-icon{color:var(--faq-primary)}.faq-subcategory-items{padding-left:15px;border-left:1px dashed #cbd5e1;margin-left:17px;margin-top:2px;margin-bottom:8px}.faq-subcategory-items .sub-link{padding:6px 12px;font-size:12.5px;margin:2px 0}</style>

                    @php
                        $icons = ['home','question-circle','laptop','shield-alt','credit-card','truck','headset','box-open','wrench','gift','user','info-circle','life-ring','wallet','cog'];
                        
                        // Cờ đánh dấu hiện tại có đang xem bài viết chính sách nào không
                        $hasActivePolicy = isset($this_policy) && $this_policy;
                        $isFirstValidCategory = true;
                    @endphp
                    
                    @foreach ($categories as $index => $category)
                        
                        {{-- TRƯỜNG HỢP 1: CẤP 1 LÀ LINK TRỰC TIẾP --}}
                        @if (!empty($category->link))
                            @php
                                $isActiveDirectLink = false;
                                $currentUrl = url()->current();
                                
                                // Nếu URL hiện tại khớp chính xác, HOẶC cả 2 đều chứa đoạn 'huong-dan-va-tra-cuu-bao-hanh'
                                if ($currentUrl == url($category->link) || request()->is(ltrim($category->link, '/'))) {
                                    $isActiveDirectLink = true;
                                } elseif (strpos($currentUrl, 'huong-dan-va-tra-cuu-bao-hanh') !== false) {
                                    $isActiveDirectLink = true;
                                }
                            @endphp
                            
                            <div class="faq-category-card">
                                <a href="{{ $category->link }}" class="faq-category-btn {{ $isActiveDirectLink ? 'active' : '' }}" style="text-decoration: none;">
                                    <i class="fas fa-{{ $icons[$index % count($icons)] }} cat-icon"></i>
                                    <span>{{ $category->name }}</span>
                                </a>
                            </div>

                        {{-- TRƯỜNG HỢP 2: CẤP 1 CÓ CHỨA BÀI VIẾT (CẤP 2) --}}
                        @elseif (isset($category->policies) && $category->policies->count() > 0)
                            @php
                                if ($hasActivePolicy) {
                                    // Đang xem bài viết: Chỉ Active Category chứa bài đó
                                    $isActiveCategory = ($this_policy->category_id == $category->id);
                                    $isOpen = $isActiveCategory;
                                } else {
                                    // Không xem bài nào: Mở Category ĐẦU TIÊN
                                    $isActiveCategory = $isFirstValidCategory;
                                    $isOpen = $isFirstValidCategory;
                                }
                            @endphp
                            
                            <div class="faq-category-card">
                                <button type="button" class="faq-category-btn {{ $isActiveCategory ? 'active' : '' }}" data-cat="#faqCat{{ $category->id }}" data-title="{{ $category->name }}">
                                    <i class="fas fa-{{ $icons[$index % count($icons)] }} cat-icon"></i>
                                    <span>{{ $category->name }}</span>
                                    <i class="fas fa-chevron-down arrow"></i>
                                </button>
                                
                                <div class="faq-category-items {{ $isOpen ? 'open' : '' }}" id="faqCat{{ $category->id }}">
                                    @foreach ($category->policies as $policy)
                                        
                                        {{-- NẾU BÀI VIẾT CẤP 2 CÓ BÀI CON -> TẠO THƯ MỤC CHỨA CẤP 3 --}}
                                        @if(isset($policy->child) && $policy->child->count() > 0)
                                            @php
                                                // Kiểm tra xem bài viết con (Cấp 3) có đang được đọc không để mở bung thư mục Cấp 2 ra
                                                $isFolderOpen = false;
                                                if ($hasActivePolicy) {
                                                    if ($this_policy->id == $policy->id || $policy->child->contains('id', $this_policy->id)) {
                                                        $isFolderOpen = true;
                                                    }
                                                }
                                            @endphp

                                            <div class="faq-subcategory-wrapper">
                                                <!-- Nút Folder -->
                                                <button type="button" class="faq-question-link faq-subcategory-btn {{ $isFolderOpen ? 'open active-folder' : '' }}" data-subcat="#faqSubCat{{ $policy->id }}">
                                                    <div style="display: flex; align-items: center; gap: 8px; flex: 1;">
                                                        <i class="far fa-folder{{ $isFolderOpen ? '-open' : '' }} folder-icon"></i>
                                                        <span style="white-space: normal; line-height: 1.4;">{{ $policy->question }}</span>
                                                    </div>
                                                    <i class="fas fa-chevron-down sub-arrow"></i>
                                                </button>
                                                
                                                <!-- Các bài viết Cấp 3 bên trong -->
                                                <div class="faq-subcategory-items" id="faqSubCat{{ $policy->id }}" style="display: {{ $isFolderOpen ? 'block' : 'none' }};">
                                                    @foreach ($policy->child as $childPolicy)
                                                        @php
                                                            $isActiveLevel3 = ($hasActivePolicy && $this_policy->id == $childPolicy->id);
                                                            $childUrl = $childPolicy->link ?? route('cau-hoi-thuong-gap.show', $childPolicy->slug);
                                                        @endphp
                                                        <a href="{{ $childUrl }}" class="faq-question-link sub-link {{ $isActiveLevel3 ? 'active' : '' }}">
                                                            <i class="fas fa-angle-right"></i>
                                                            <span>{{ $childPolicy->question }}</span>
                                                        </a>
                                                    @endforeach
                                                </div>
                                            </div>

                                        {{-- NẾU CẤP 2 KHÔNG CÓ BÀI CON -> LÀ BÀI VIẾT BÌNH THƯỜNG --}}
                                        @else
                                            @php
                                                if ($hasActivePolicy) {
                                                    $isActiveLevel2 = ($this_policy->id == $policy->id);
                                                } else {
                                                    $isActiveLevel2 = ($isFirstValidCategory && $loop->first);
                                                }
                                                $url = $policy->link ?? route('cau-hoi-thuong-gap.show', $policy->slug);
                                            @endphp
                                            <a href="{{ $url }}" class="faq-question-link {{ $isActiveLevel2 ? 'active' : '' }}">
                                                <i class="fas fa-angle-right"></i>
                                                <span>{{ $policy->question }}</span>
                                            </a>
                                        @endif

                                    @endforeach
                                </div>
                            </div>
                            
                            @php
                                $isFirstValidCategory = false; 
                            @endphp
                        @endif
                    @endforeach
                </div>
                
                {{-- SCRIPT BỔ SUNG XỬ LÝ CLICK FOLDER CẤP 2 --}}
                <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const subBtns = document.querySelectorAll('.faq-subcategory-btn');
                    subBtns.forEach(function(btn) {
                        btn.addEventListener('click', function(e) {
                            e.preventDefault();
                            const targetId = this.getAttribute('data-subcat');
                            const target = document.querySelector(targetId);
                            const folderIcon = this.querySelector('.folder-icon');
                            
                            if (target) {
                                if (target.style.display === 'block') {
                                    // Đóng Folder
                                    target.style.display = 'none';
                                    this.classList.remove('open');
                                    if(folderIcon) {
                                        folderIcon.classList.remove('fa-folder-open');
                                        folderIcon.classList.add('fa-folder');
                                    }
                                } else {
                                    // Mở Folder
                                    target.style.display = 'block';
                                    this.classList.add('open');
                                    if(folderIcon) {
                                        folderIcon.classList.remove('fa-folder');
                                        folderIcon.classList.add('fa-folder-open');
                                    }
                                }
                            }
                        });
                    });
                });
                </script>
            </aside>

            {{-- Content --}}
            <div class="faq-content">

                <div class="faq-content-card">
                    <div class="faq-content-header">
                        <div class="faq-content-header-icon"><i class="fas fa-file-alt"></i></div>
                        <h2>Chính sách bảo hành {{ $this_brand->name }}</h2>
                    </div>
                    <div class="faq-content-body article-content th-policy-article th-apple-prose">
                        <div class="th-wr-header-detail">
                            <div class="th-wr-logo-box">
                                @php $bLogoMain = th_brand_chip_logo($this_brand) ?: $this_brand->logo_url; @endphp
                                @if($bLogoMain)
                                    <img loading="lazy" src="{{ $bLogoMain }}" alt="{{ $this_brand->name }}">
                                @else
                                    <span class="th-wr-brand-logo-fallback" style="width: 100%; height: 100%; font-size: 32px;">
                                        {{ \Illuminate\Support\Str::limit($this_brand->name, 2, '') }}
                                    </span>
                                @endif
                            </div>
                            
                            <!-- Khối Thông tin -->
                            <div class="th-wr-info-box">
                                <h1>Trung tâm bảo hành {{ $this_brand->name }}</h1>
                                <p>Tìm thấy <strong id="th-center-total">{{ $centers->total() }}</strong> điểm bảo hành trên toàn quốc.</p>
                                
                                @if($this_brand->policy_url)
                                    <div class="th-wr-action">
                                        <a href="{{ $this_brand->policy_url }}" target="_blank" rel="nofollow" class="th-wr-btn th-wr-btn-outline">
                                            <i class="fas fa-external-link-alt"></i> Xem chính sách bảo hành của hãng
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- BỘ LỌC TÌM KIẾM (IDs giữ nguyên cho JS) --}}
                        <div class="th-wr-filter-box">
                            <div class="th-wr-filter-row">
                                <div class="th-wr-form-group">
                                    <label for="filter-keyword">Tìm kiếm nhanh</label>
                                    <input type="text" id="filter-keyword" class="th-wr-form-control" placeholder="Nhập tên đường, địa chỉ..." autocomplete="off">
                                </div>
                                <div class="th-wr-form-group">
                                    <label for="filter-city">Tỉnh / Thành phố</label>
                                    <select id="filter-city" class="th-wr-form-control">
                                        <option value="">-- Tất cả khu vực --</option>
                                        @foreach($cities as $city)
                                            <option value="{{ $city }}">{{ $city }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="th-wr-form-group">
                                    <button type="button" id="filter-reset" class="th-wr-btn th-wr-btn-outline" style="width:100%;">
                                        <i class="fas fa-sync-alt"></i> Xóa bộ lọc
                                    </button>
                                </div>
                            </div>

                            @if($cities->count() > 0)
                                <div class="th-wr-chips" id="city-chips">
                                    <span class="th-wr-chip active" data-city="">Tất cả</span>
                                    @foreach($cities as $city)
                                        <span class="th-wr-chip" data-city="{{ $city }}">{{ $city }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        {{-- DANH SÁCH TRUNG TÂM & TEMPLATE JS --}}
                        @if($centers->count() > 0)
                            <div class="th-wr-center-list" id="center-list" data-page-size="5" data-current-page="1"></div>

                            <template id="center-item-template">
                                <div class="th-wr-center-card">
                                    <div class="th-wr-city-tag" data-field="city-wrap" style="display:none;">
                                        <i class="fas fa-map-marker-alt"></i> <span data-field="city"></span>
                                    </div>
                                    <div class="th-wr-center-body">
                                        <div>
                                            <div class="th-wr-info-row">
                                                <i class="fas fa-home"></i>
                                                <span><strong>Địa chỉ:</strong> <span data-field="address"></span></span>
                                            </div>
                                            <div class="th-wr-info-row" data-field="phone-wrap" style="display:none;">
                                                <i class="fas fa-phone-alt"></i>
                                                <span><strong>Điện thoại:</strong> <span data-field="phone" style="color:#0159a0; font-weight:600;"></span></span>
                                            </div>
                                        </div>
                                        <div class="th-wr-meta-block">
                                            <div style="margin-bottom:8px;" data-field="products-wrap" style="display:none;">
                                                <strong>Sản phẩm hỗ trợ:</strong>
                                                <span data-field="products"></span>
                                            </div>
                                            <div data-field="fax-wrap" style="display:none;">
                                                <strong>Fax:</strong>
                                                <span data-field="fax"></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <script id="centers-data" type="application/json">
                                {!! json_encode($allCenters->map(function($c) {
                                    return [
                                        'id'       => $c->id,
                                        'city'     => $c->city,
                                        'address'  => $c->address,
                                        'phone'    => $c->phone,
                                        'fax'      => $c->fax,
                                        'products' => $c->products,
                                    ];
                                })->values()) !!}
                            </script>

                            <div style="text-align: center; margin-bottom: 40px;">
                                <p style="color:#64748b; font-size:13px; margin-bottom:10px;">Đang hiển thị <strong id="shown-count" style="color:#0f172a;">0</strong> / <strong id="total-count">0</strong> trung tâm</p>
                                <button type="button" id="loadmore-btn" class="th-wr-btn th-wr-btn-outline" style="display:none;">
                                    Xem thêm 5 trung tâm <i class="fas fa-angle-down"></i>
                                </button>
                            </div>
                        @else
                            <div style="text-align:center; padding:50px 0; border:1px dashed #cbd5e1; border-radius:12px; margin-bottom:40px;">
                                <i class="fas fa-search-minus" style="font-size:30px; color:#94a3b8; margin-bottom:10px;"></i>
                                <h3 style="font-size:16px;">Không tìm thấy trung tâm bảo hành</h3>
                            </div>
                        @endif

                        <hr style="border-top: 1px dashed #cbd5e1; margin: 40px 0;">

                        {{-- LƯỚI HÃNG KHÁC (6 CỘT) --}}
                        <div class="th-wr-header" style="margin-bottom:20px;">
                            <h2 style="font-size: 22px; font-weight:800; color:#0f172a; text-transform:uppercase;">Tra cứu hãng khác</h2>
                        </div>
                        <div class="th-wr-brand-grid">
                            @foreach($allBrands as $other)
                                <a href="{{ route('laptop.index.brandPolicy', ['brand' => $other->slug, 'slug' => 'huong-dan-va-tra-cuu-bao-hanh']) }}" class="th-wr-brand-card {{ $other->id == $this_brand->id ? 'active' : '' }}">
                                    <div class="th-wr-brand-logo">
                                        @php $otherLogo = th_brand_chip_logo($other) ?: $other->logo_url; @endphp
                                        @if($otherLogo)
                                            <img src="{{ $otherLogo }}" alt="{{ $other->name }}" loading="lazy" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                            <span class="th-wr-brand-logo-fallback" style="display:none;">{{ \Illuminate\Support\Str::limit($other->name, 2, '') }}</span>
                                        @else
                                            <span class="th-wr-brand-logo-fallback">{{ \Illuminate\Support\Str::limit($other->name, 2, '') }}</span>
                                        @endif
                                    </div>
                                    <div class="th-wr-brand-name">{{ $other->name }}</div>
                                </a>
                            @endforeach
                        </div>

                        {{-- FORM TRA CỨU BẢO HÀNH CHUNG --}}
                        <div class="th-wr-lookup-section">
                            <h2 class="th-wr-lookup-title">Tra Cứu Thông Tin Bảo Hành</h2>
                            
                            <form action="#" method="GET">
                                <div class="th-wr-radio-group">
                                    <label class="th-wr-radio-label">
                                        <input type="radio" name="lookup_type" value="phone" checked> Tra theo số điện thoại
                                    </label>
                                    <label class="th-wr-radio-label">
                                        <input type="radio" name="lookup_type" value="imei"> Tra theo mã IMEI
                                    </label>
                                    <label class="th-wr-radio-label">
                                        <input type="radio" name="lookup_type" value="jobcard"> Tra theo mã jobcard
                                    </label>
                                </div>

                                <div class="th-wr-lookup-form">
                                    <input type="text" name="lookup_value" class="th-wr-lookup-input" placeholder="Mời nhập số điện thoại hoặc imei để tra cứu" required>
                                    <button type="submit" class="th-wr-lookup-btn">KIỂM TRA</button>
                                    <div class="th-wr-lookup-hotline">
                                        Tổng đài hỗ trợ bảo hành (8:00 - 21:00): <strong>096 888 63 63</strong>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

            </div>
        </div>
        
        {{-- Brand Signature --}}
        <div class="faq-service mt-4">
            <div class="faq-service-card" style="background: linear-gradient(135deg, var(--faq-primary) 0%, var(--faq-primary-dark) 100%); border: none; border-radius: 12px; box-shadow: 0 8px 24px rgba(1, 61, 115, 0.14); padding: 45px 20px; text-align: center; position: relative; overflow: hidden;">
                <!-- Họa tiết chìm trang trí -->
                <i class="fas fa-shield-alt" style="position: absolute; top: -20px; right: -20px; font-size: 150px; color: rgba(255,255,255,0.03); transform: rotate(-15deg);"></i>
                <i class="fas fa-laptop-code" style="position: absolute; bottom: -20px; left: -20px; font-size: 120px; color: rgba(255,255,255,0.03); transform: rotate(15deg);"></i>
                
                <div style="position: relative; z-index: 1;">
                    <div style="width: 60px; height: 60px; background: rgba(255, 255, 255, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
                        <i class="fas fa-gem" style="font-size: 28px; color: var(--faq-gold);"></i>
                    </div>
                    
                    <h3 style="color: #fff; font-size: 22px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 12px;">
                        Thanh Hương Technology
                    </h3>
                    
                    <h4 style="color: var(--faq-gold); font-size: 16px; font-weight: 600; font-style: italic; margin-bottom: 20px;">
                        "Khởi nguồn từ đam mê mãnh liệt với sự bền bỉ và ổn định"
                    </h4>
                    
                    <div style="width: 50px; height: 3px; background: var(--faq-gold); margin: 0 auto 20px; border-radius: 2px;"></div>
                    
                    <p style="font-size: 14.5px; line-height: 1.7; color: #D1E6F5; max-width: 850px; margin: 0 auto;">
                        Hơn cả một nhà phân phối thiết bị công nghệ, chúng tôi tự hào là đối tác cung cấp giải pháp CNTT toàn diện cho cá nhân và doanh nghiệp. Bằng việc khắt khe lựa chọn những dòng sản phẩm đạt chuẩn quân sự, tối ưu hóa hiệu suất và bảo mật, Thanh Hương cam kết mang đến sự <strong>an tâm tuyệt đối</strong>. Với phương châm <em>"Luôn sát cánh, hỗ trợ hết mình"</em>, chúng tôi không chỉ trao đi chất lượng chuẩn mực mà còn chắp cánh cho sự phát triển bền vững của bạn trong kỷ nguyên số.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    // Sidebar elements
    var sidebar = document.getElementById('faqSidebar');
    var overlay = document.getElementById('faqOverlay');
    var fab = document.getElementById('faqFab');
    var closeBtn = document.getElementById('faqSidebarClose');
    var collapseBtn = document.getElementById('faqCollapseBtn');

    // Tự động cuộn Sidebar tới vị trí bài viết đang được Active
    setTimeout(function() {
        var activeLink = document.querySelector('.faq-question-link.active');
        if (activeLink) {
            activeLink.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }, 100);

    // Mobile: Open sidebar
    if (fab) {
        fab.onclick = function() {
            sidebar.classList.add('is-open');
            overlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        };
    }

    // Mobile: Close sidebar
    if (closeBtn) {
        closeBtn.onclick = function() {
            sidebar.classList.remove('is-open');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        };
    }

    // Overlay click to close
    if (overlay) {
        overlay.onclick = function() {
            sidebar.classList.remove('is-open');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        };
    }

    // Desktop: Collapse sidebar
    if (collapseBtn) {
        collapseBtn.onclick = function() {
            sidebar.classList.toggle('is-collapsed');
            var icon = document.getElementById('faqCollapseIcon');
            if (sidebar.classList.contains('is-collapsed')) {
                icon.className = 'fas fa-chevron-right';
            } else {
                icon.className = 'fas fa-chevron-left';
            }
            try { localStorage.setItem('faq_sidebar_collapsed', sidebar.classList.contains('is-collapsed') ? '1' : '0'); } catch(e) {}
        };
    }

    // Khôi phục trạng thái thu gọn từ LocalStorage (Desktop)
    try {
        if (localStorage.getItem('faq_sidebar_collapsed') === '1' && window.innerWidth >= 992) {
            sidebar.classList.add('is-collapsed');
            if (collapseBtn) {
                document.getElementById('faqCollapseIcon').className = 'fas fa-chevron-right';
            }
        }
    } catch(e) {}

    // Accordion - Category buttons
    var categoryBtns = document.querySelectorAll('.faq-category-btn');
    categoryBtns.forEach(function(btn) {
        btn.onclick = function() {
            // Khi đang thu gọn mà click vào Icon -> Tự động mở rộng Sidebar ra
            if (sidebar.classList.contains('is-collapsed')) {
                sidebar.classList.remove('is-collapsed');
                var icon = document.getElementById('faqCollapseIcon');
                if (icon) icon.className = 'fas fa-chevron-left';
                try { localStorage.setItem('faq_sidebar_collapsed', '0'); } catch(e) {}
            }

            var targetId = this.getAttribute('data-cat');
            var target = document.querySelector(targetId);
            
            if (!target) return;
            
            // Toggle current
            var isOpen = target.classList.contains('open');
            
            // Close all
            document.querySelectorAll('.faq-category-items').forEach(function(item) {
                item.classList.remove('open');
            });
            document.querySelectorAll('.faq-category-btn').forEach(function(b) {
                b.classList.remove('active');
            });
            
            // Open clicked (if was closed)
            if (!isOpen) {
                target.classList.add('open');
                this.classList.add('active');
            }
        };
    });

    // ESC key
    document.onkeydown = function(e) {
        if (e.key === 'Escape') {
            sidebar.classList.remove('is-open');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        }
    };
})();
(function () {
    const PAGE_SIZE  = 5;
    const listEl     = document.getElementById('center-list');
    const totalEl    = document.getElementById('total-count');
    const shownEl    = document.getElementById('shown-count');
    const loadBtn    = document.getElementById('loadmore-btn');
    const dataEl     = document.getElementById('centers-data');
    const tpl        = document.getElementById('center-item-template');
    const keywordEl  = document.getElementById('filter-keyword');
    const citySel    = document.getElementById('filter-city');
    const chipsEl    = document.getElementById('city-chips');
    const resetBtn   = document.getElementById('filter-reset');

    if (!listEl || !dataEl || !tpl) return;

    const allCenters  = JSON.parse(dataEl.textContent);
    let filtered      = allCenters.slice();
    let currentPage   = 1;

    function normalize(s) {
        return (s || '').toString().toLowerCase()
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .trim();
    }

    function render() {
        listEl.innerHTML = '';
        const limit = currentPage * PAGE_SIZE;
        const slice = filtered.slice(0, limit);

        slice.forEach(function (c) {
            const node = tpl.content.cloneNode(true);
            const set = function (field, val) {
                const el = node.querySelector('[data-field="' + field + '"]');
                if (el) el.textContent = val;
            };
            const wrap = function (wrapField, val) {
                const w = node.querySelector('[data-field="' + wrapField + '"]');
                if (w && val) w.style.display = '';
            };

            if (c.city) { wrap('city-wrap', c.city); set('city', c.city); }
            set('address', c.address);
            wrap('phone-wrap', c.phone); set('phone', c.phone);
            wrap('products-wrap', c.products); set('products', c.products);
            wrap('fax-wrap', c.fax); set('fax', c.fax);

            listEl.appendChild(node);
        });

        shownEl.textContent = slice.length;
        totalEl.textContent = filtered.length;

        if (slice.length >= filtered.length) {
            loadBtn.style.display = 'none';
        } else {
            loadBtn.style.display = '';
        }
    }

    function applyFilter() {
        const kw    = normalize(keywordEl.value);
        const city  = citySel.value;

        filtered = allCenters.filter(function (c) {
            const matchCity = !city || (c.city && c.city === city);
            if (!matchCity) return false;
            if (!kw) return true;
            return normalize(c.address).indexOf(kw) !== -1
                || normalize(c.city).indexOf(kw) !== -1
                || normalize(c.phone).indexOf(kw) !== -1;
        });

        currentPage = 1;
        render();
    }

    loadBtn.addEventListener('click', function () { currentPage++; render(); });

    let kwTimer = null;
    keywordEl.addEventListener('input', function () {
        clearTimeout(kwTimer); kwTimer = setTimeout(applyFilter, 150);
    });

    citySel.addEventListener('change', function () {
        if (chipsEl) {
            chipsEl.querySelectorAll('.th-wr-chip').forEach(function (chip) {
                chip.classList.toggle('active', chip.getAttribute('data-city') === citySel.value);
            });
        }
        applyFilter();
    });

    if (chipsEl) {
        chipsEl.addEventListener('click', function (e) {
            const chip = e.target.closest('.th-wr-chip');
            if (!chip) return;
            citySel.value = chip.getAttribute('data-city') || '';
            chipsEl.querySelectorAll('.th-wr-chip').forEach(function (c) {
                c.classList.toggle('active', c === chip);
            });
            applyFilter();
        });
    }

    resetBtn.addEventListener('click', function () {
        keywordEl.value = ''; citySel.value = '';
        if (chipsEl) {
            chipsEl.querySelectorAll('.th-wr-chip').forEach(function (c, i) {
                c.classList.toggle('active', i === 0);
            });
        }
        applyFilter();
    });

    render();
})();
</script>
@stop

@section('footer')
<script>
document.addEventListener('DOMContentLoaded', function() {
    $(document).click(function() {
        var $item = $(".shopping-cart");
        if ($item.hasClass("active")) { $item.removeClass("active"); }
    });
    $('.shopping-cart').each(function() {
        var delay = $(this).index() * 50 + 'ms';
        $(this).css({ '-webkit-transition-delay': delay, '-moz-transition-delay': delay, '-o-transition-delay': delay, 'transition-delay': delay });
    });
    $('#cart, #addtocart').click(function(e) {
        e.stopPropagation();
        $(".shopping-cart").toggleClass("active");
    });
});
</script>
@endsection

@section('dynamic')
<script>
dataLayer.push({ 'event': 'view_home', 'remarketing_data': { 'ecomm_pagetype': 'home' } });
</script>
@stop