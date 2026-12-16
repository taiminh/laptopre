@extends('templates.laptop.master')

@php
    $currentLang = (isset($lang) && $lang === 'en') ? 'en' : (app()->getLocale() === 'en' ? 'en' : 'vi');
    $isEn = ($currentLang === 'en');

    $getPolicyTitle = function ($p) use ($isEn) {
        if (!$p) return '';
        if (!is_default_locale() && method_exists($p, 'tr')) {
            $tr = $p->tr('question');
            if ($tr !== '' && $tr !== $p->question) return $tr;
        }
        return ($isEn && !empty($p->question_en)) ? $p->question_en : $p->question;
    };

    $getPolicyAnswer = function ($p) use ($isEn) {
        if (!$p) return '';
        if (!is_default_locale() && method_exists($p, 'tr')) {
            $tr = $p->tr('answer');
            if ($tr !== '' && $tr !== $p->answer) return $tr;
        }
        return ($isEn && !empty($p->answer_en)) ? $p->answer_en : $p->answer;
    };

    $isPolicyTranslated = function ($p) {
        if (!$p) return false;
        if (!empty(trim($p->answer_en ?? ''))) return true;
        if (method_exists($p, 'tr')) {
            $tr = $p->tr('answer');
            return $tr !== null && trim((string) $tr) !== '' && $tr !== $p->answer;
        }
        return false;
    };

    $getCatName = function ($c) use ($isEn) {
        if (!$c) return '';
        if ($isEn && method_exists($c, 'tr')) {
            $tr = $c->tr('name');
            if ($tr !== '' && $tr !== $c->name) return $tr;
        }
        return ($isEn && !empty($c->name_en)) ? $c->name_en : $c->name;
    };

    $getCatLink = function ($c) use ($isEn) {
        if (!$c) return null;
        if ($isEn) {
            return !empty($c->link_en) ? $c->link_en : null;
        }
        return !empty($c->link) ? $c->link : null;
    };

    $hasEnShowRoute = \Illuminate\Support\Facades\Route::has('en.faq.show');
    $hasEnIndexRoute = \Illuminate\Support\Facades\Route::has('en.faq.index');
    $hasViIndexRoute = \Illuminate\Support\Facades\Route::has('cau-hoi-thuong-gap.index');

    $makePolicyUrl = function ($p, $targetLang = null) use ($currentLang, $hasEnShowRoute) {
        if (!$p) return '#';
        $targetLang = $targetLang ?: $currentLang;

        if ($targetLang === 'vi' && !empty($p->link)) {
            return $p->link;
        }

        $viSlug = $p->slug;
        $enSlug = !empty($p->slug_en) ? $p->slug_en : (method_exists($p, 'tr') ? ($p->tr('slug', 'en') ?: $p->slug) : $p->slug);

        if ($targetLang === 'en') {
            if ($hasEnShowRoute) {
                return route('en.faq.show', $enSlug);
            }
            return route('cau-hoi-thuong-gap.show', $enSlug) . '?lang=en';
        }

        return route('cau-hoi-thuong-gap.show', $viSlug);
    };

    // URL chuyển đổi ngôn ngữ giữ nguyên đúng bài viết đang đọc
    if (!empty($slug) && isset($this_policy) && $this_policy) {
        $switchViUrl = $makePolicyUrl($this_policy, 'vi');
        $switchEnUrl = $makePolicyUrl($this_policy, 'en');
    } else {
        $switchViUrl = $hasViIndexRoute ? route('cau-hoi-thuong-gap.index') : url('/cau-hoi-thuong-gap');
        $switchEnUrl = $hasEnIndexRoute ? route('en.faq.index') : (url('/cau-hoi-thuong-gap') . '?lang=en');
    }

    $activeTitle = (isset($this_policy) && $this_policy) ? $getPolicyTitle($this_policy) : '';
    $defaultMetaTitle = $isEn
        ? 'Policies & Customer Guide - Thanh Huong Technology'
        : 'Chính sách và thông tin tại Thanh Hương Technology';
    $pageTitle = !empty($activeTitle)
        ? ($activeTitle . ' - Thanh Hương Technology')
        : $defaultMetaTitle;
    $metaDesc = !empty($activeTitle)
        ? ($activeTitle . ' - Thanh Hương Technology')
        : ($isEn
            ? 'Official warranty, return policy, payment guide, and laptop repair information at Thanh Huong Technology.'
            : 'Giải đáp mọi thắc mắc của Quý khách hàng về chính sách mua hàng, bảo hành, đổi trả tại Thanh Hương Technology.');
@endphp

@section('header')
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $metaDesc }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $metaDesc }}">
    <meta name="keywords" content="{{ $isEn ? 'Thanh Huong Technology, laptop Da Nang, laptop warranty Vietnam, Wincare laptop repair, buy laptop Vietnam' : 'Laptop rẻ, laptop Đà Nẵng, mua laptop, bảo hành laptop, chính sách đổi trả' }}" />
    <meta property="og:image" content="{{ url('/templates/laptopre/assets/images/BannerHieuS.png') }}" />
    <meta property="og:url" itemprop="url" content="{{ url()->current() }}">
    <meta property="og:type" content="website" />

    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/trangchu.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/policy.css') }}">
@stop

@section('content')
<style>
:root {
    --faq-primary: #0159A0;
    --faq-primary-dark: #003D73;
    --faq-primary-light: #E6F2FB;
    --faq-gold: #F5A623;
    --faq-success: #10B981;
    --faq-text-dark: #1E2A38;
    --faq-text-body: #4B5563;
    --faq-text-muted: #6B7280;
    --faq-bg-page: #F4F8FC;
    --faq-bg-white: #FFFFFF;
    --faq-border: #E5EBF1;
    --faq-border-card: #eaecf0;
    --faq-radius: 10px;
    --faq-radius-lg: 14px;
    --sidebar-width: 272px;
}
html, .footer { background: #f4f8fc; }

/* ====== MAIN LAYOUT (ĐỒNG BỘ TUYỆT ĐỐI VỚI HEADER & FOOTER) ====== */
.faq-section { background: var(--faq-bg-page); min-height: 85vh; padding: 14px 0 40px; margin-top: 0; }
.faq-wrapper { width: 100%; max-width: 100%; margin: 0 auto; padding: 0 12px; }
.faq-wrapper > nav.breadcrumb { padding-left: 0; padding-right: 0; background: transparent; border-bottom: none; }
@media (min-width: 768px) and (max-width: 991.98px) {
    .faq-wrapper { padding: 0 20px; }
}
@media (min-width: 992px) {
    .faq-wrapper { max-width: var(--th-container-max, 960px); padding: 0; }
}

/* ====== HEADER BANNER NHẸ NHÀNG, TINH TẾ ====== */
.faq-topbar-wrap {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    background: #ffffff;
    border: 1px solid var(--faq-border-card);
    border-radius: 12px;
    padding: 14px 18px;
    margin: 4px 0 16px;
    box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
}
.faq-page-header { text-align: left; flex: 1; min-width: 220px; }
.faq-page-header h1, .faq-page-header .faq-page-heading {
    font-size: 19px;
    font-weight: 800;
    color: var(--faq-primary);
    margin: 0 0 3px;
    line-height: 1.3;
    display: flex;
    align-items: center;
    gap: 9px;
}
@media (min-width: 768px) { .faq-page-header h1, .faq-page-header .faq-page-heading { font-size: 22px; } }
.faq-page-header h1 i, .faq-page-header .faq-page-heading i { color: var(--faq-gold); font-size: 20px; flex-shrink: 0; }
.faq-page-header p { font-size: 13px; color: var(--faq-text-muted); margin: 0; line-height: 1.45; }
@media (min-width: 768px) { .faq-page-header p { font-size: 13.5px; } }

.faq-mobile-menu-trigger {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 13px;
    border-radius: 9px;
    border: 1px solid #bfdbfe;
    background: #eff6ff;
    color: var(--faq-primary);
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    flex-shrink: 0;
    transition: background 0.15s ease;
}
.faq-mobile-menu-trigger:hover { background: #dbeafe; }
@media (min-width: 992px) {
    .faq-mobile-menu-trigger { display: none; }
}

.faq-fallback-notice {
    background: #fffbeb;
    border: 1px solid #fde68a;
    color: #92400e;
    border-radius: 8px;
    padding: 10px 14px;
    margin-bottom: 14px;
    font-size: 13px;
    display: flex;
    align-items: center;
    gap: 10px;
}
.faq-fallback-notice i {
    color: #d97706;
    font-size: 16px;
    flex-shrink: 0;
}

/* ====== MAIN CONTAINER ====== */
.faq-main { display: flex; gap: 16px; align-items: flex-start; }

/* ====== SIDEBAR ====== */
.faq-sidebar {
    background: var(--faq-bg-white);
    border: 1px solid var(--faq-border-card);
    border-radius: 8px;
    width: var(--sidebar-width);
    flex-shrink: 0;
    position: relative;
    transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

@media (max-width: 991px) {
    .faq-sidebar {
        position: fixed;
        top: 0;
        left: 0;
        width: 285px;
        height: 100vh;
        z-index: 9999;
        border-radius: 0;
        transform: translateX(-100%);
        transition: transform 0.3s ease;
        overflow-y: auto;
        overflow-x: hidden;
    }
    .faq-sidebar.is-open { transform: translateX(0); }
}

@media (min-width: 992px) {
    .faq-sidebar {
        position: sticky;
        top: 75px;
    }

    .faq-sidebar-body {
        max-height: calc(100vh - 200px);
        overflow-y: auto;
        overflow-x: hidden;
    }
    .faq-sidebar-body::-webkit-scrollbar { width: 4px; }
    .faq-sidebar-body::-webkit-scrollbar-thumb { background: var(--faq-border); border-radius: 2px; }

    .faq-sidebar.is-collapsed {
        width: 64px;
    }

    .faq-sidebar.is-collapsed .faq-sidebar-header h3,
    .faq-sidebar.is-collapsed .faq-category-btn span,
    .faq-sidebar.is-collapsed .faq-category-btn i.arrow {
        display: none;
    }

    .faq-sidebar.is-collapsed .faq-sidebar-header {
        justify-content: center;
        padding: 14px 0;
    }

    .faq-sidebar.is-collapsed .faq-category-btn {
        justify-content: center;
        padding: 14px 0;
        border-radius: 8px;
    }
    .faq-sidebar.is-collapsed .faq-category-btn i.cat-icon {
        width: auto;
        font-size: 20px;
        margin-right: 0;
    }

    .faq-sidebar.is-collapsed .faq-sidebar-body {
        padding: 10px 8px;
    }
    .faq-sidebar.is-collapsed .faq-category-card {
        border: none;
        margin-bottom: 4px;
    }

    .faq-sidebar.is-collapsed .faq-category-items {
        display: none !important;
    }

    @keyframes tooltipFadeIn {
        from { opacity: 0; transform: translateY(-50%) translateX(-5px); }
        to { opacity: 1; transform: translateY(-50%) translateX(0); }
    }
    .faq-sidebar.is-collapsed .faq-category-btn:hover::after {
        content: attr(data-title);
        position: absolute;
        left: calc(100% + 12px);
        top: 50%;
        background: var(--faq-text-dark);
        color: #fff;
        padding: 6px 12px;
        border-radius: 6px;
        font-size: 13px;
        white-space: nowrap;
        z-index: 9999;
        pointer-events: none;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        opacity: 0;
        animation: tooltipFadeIn 0.2s forwards 0.15s;
    }
    .faq-sidebar.is-collapsed .faq-category-btn:hover::before {
        content: '';
        position: absolute;
        left: 100%;
        top: 50%;
        border: 6px solid transparent;
        border-right-color: var(--faq-text-dark);
        margin-left: 0;
        z-index: 9999;
        pointer-events: none;
        opacity: 0;
        animation: tooltipFadeIn 0.2s forwards 0.15s;
    }
}

.faq-collapse-btn {
    position: absolute;
    top: 10px;
    right: -14px;
    width: 28px;
    height: 28px;
    background: #fff;
    border: 1px solid var(--faq-border-card);
    border-radius: 50%;
    color: var(--faq-primary);
    font-size: 12px;
    cursor: pointer;
    display: none;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
    z-index: 100;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}
.faq-collapse-btn:hover { background: var(--faq-primary-light); color: var(--faq-primary-dark); }
@media (min-width: 992px) { .faq-collapse-btn { display: flex; } }

.faq-sidebar-header {
    padding: 12px 16px;
    background: linear-gradient(135deg, var(--faq-primary) 0%, var(--faq-primary-dark) 100%);
    color: #fff;
    display: flex;
    align-items: center;
    gap: 10px;
    position: relative;
    border-radius: 8px 8px 0 0;
}
@media (max-width: 991px) { .faq-sidebar-header { display: none; } }
.faq-sidebar-header > i { font-size: 18px; color: var(--faq-gold); }
.faq-sidebar-header h3 {
    margin: 0; font-size: 15px; font-weight: 700; color: #fff; flex: 1;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}

.faq-sidebar-mobile-header {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 14px 16px;
    background: linear-gradient(135deg, var(--faq-primary) 0%, var(--faq-primary-dark) 100%);
    color: #fff;
}
@media (min-width: 992px) { .faq-sidebar-mobile-header { display: none !important; } }
.faq-sidebar-mobile-header > i { font-size: 18px; color: var(--faq-gold); }
.faq-sidebar-mobile-header h3 { margin: 0; font-size: 15px; font-weight: 700; color: #fff; flex: 1; }
.faq-sidebar-close {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    border: none;
    background: rgba(255,255,255,0.2);
    color: #fff;
    font-size: 16px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
}
.faq-sidebar-close:hover { background: rgba(255,255,255,0.3); }

.faq-sidebar-body { padding: 10px; }

.faq-category-card {
    border: 1px solid var(--faq-border-card);
    border-radius: 8px;
    margin-bottom: 8px;
    overflow: hidden;
}
.faq-category-card:last-child { margin-bottom: 0; }

.faq-category-btn {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    padding: 12px;
    background: #f8f9fa;
    border: none;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    color: #333;
    text-align: left;
    transition: all 0.2s;
    position: relative;
}
.faq-category-btn span {
    flex: 1; overflow: hidden; text-overflow: ellipsis;
}
.faq-category-btn:hover { background: #f0f7ff; color: var(--faq-primary); }
.faq-category-btn.active { background: #f0f7ff; color: var(--faq-primary); }
.faq-category-btn i.cat-icon { font-size: 16px; color: var(--faq-primary); width: 24px; text-align: center; }
.faq-category-btn i.arrow { font-size: 12px; color: #adb5bd; transition: transform 0.2s; }
.faq-category-btn.active i.arrow { transform: rotate(180deg); color: var(--faq-primary); }

.faq-category-items { display: none; padding: 5px 0; }
.faq-category-items.open { display: block; }

.faq-question-link {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 12px;
    border-radius: 6px;
    margin: 2px 6px;
    font-size: 13px;
    color: #555;
    text-decoration: none !important;
    transition: all 0.2s;
}
.faq-question-link:hover { background: #f4f6f8; color: var(--faq-primary); }
.faq-question-link i { font-size: 10px; color: #ccc; transition: color 0.2s; }
.faq-question-link:hover i { color: var(--faq-primary); }
.faq-question-link.active { background: var(--faq-primary); color: #fff !important; font-weight: 600; }
.faq-question-link.active i { color: #fff !important; }

/* Menu cấp con (Sub-category & Sub-policy) */
.faq-subcategory-btn {
    width: calc(100% - 12px);
    background: transparent;
    border: none;
    cursor: pointer;
    justify-content: space-between;
    outline: none;
    margin: 2px 6px;
}
.faq-subcategory-btn span { text-align: left; }
.faq-subcategory-btn .sub-arrow {
    font-size: 10px; transition: transform 0.3s ease; color: #94a3b8;
}
.faq-subcategory-btn.open .sub-arrow {
    transform: rotate(180deg); color: var(--faq-primary);
}
.faq-subcategory-btn.active-folder {
    background: #f0f7ff; color: var(--faq-primary); font-weight: 600;
}
.faq-subcategory-btn.active-folder .folder-icon { color: var(--faq-primary); }
.faq-subcategory-items {
    padding-left: 12px;
    border-left: 1px dashed #cbd5e1;
    margin-left: 18px;
    margin-right: 6px;
    margin-top: 2px;
    margin-bottom: 6px;
}
.faq-subcategory-items .sub-link {
    padding: 6px 10px; font-size: 12.5px; margin: 2px 0;
}

.faq-content { flex: 1; min-width: 0; }

.faq-content-card {
    background: var(--faq-bg-white);
    border-radius: 8px;
    border: 1px solid var(--faq-border-card);
    overflow: hidden;
}

.faq-content-header {
    padding: 14px 16px;
    border-bottom: 1px solid var(--faq-border);
    display: flex;
    align-items: center;
    gap: 12px;
    background: #f8fafc;
}
@media (min-width: 768px) { .faq-content-header { padding: 16px 20px; } }
.faq-content-header-icon {
    width: 38px;
    height: 38px;
    background: var(--faq-primary-light);
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--faq-primary);
    font-size: 17px;
    flex-shrink: 0;
}
@media (min-width: 768px) { .faq-content-header-icon { width: 42px; height: 42px; font-size: 18px; } }
.faq-content-header h1, .faq-content-header h2 {
    margin: 0;
    font-size: 16px;
    font-weight: 800;
    color: var(--faq-text-dark);
    flex: 1;
    line-height: 1.35;
}
@media (min-width: 768px) { .faq-content-header h1, .faq-content-header h2 { font-size: 22px; color: var(--faq-primary); } }

.faq-content-body { padding: 16px; }
@media (min-width: 768px) { .faq-content-body { padding: 20px; } }

.faq-empty { text-align: center; padding: 40px 16px; }
.faq-empty i { font-size: 42px; color: #e5ebf1; margin-bottom: 12px; }
.faq-empty h5 { font-size: 15px; font-weight: 700; color: var(--faq-text-body); margin: 0 0 6px; }
.faq-empty p { font-size: 13px; color: var(--faq-text-muted); margin: 0; }

.faq-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.5);
    z-index: 9998;
}
.faq-overlay.active { display: block; }

.faq-fab {
    display: flex;
    position: fixed;
    top: 150px;
    left: 12px;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: var(--faq-primary);
    color: #fff;
    border: none;
    font-size: 16px;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 12px rgba(1,89,160,0.4);
    cursor: pointer;
    z-index: 9997;
    transition: all 0.3s;
}
.faq-fab:hover { transform: scale(1.1); background: var(--faq-primary-dark); }
@media (min-width: 992px) { .faq-fab { display: none; } }

@keyframes fadeIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }
.faq-content-card { animation: fadeIn 0.3s ease; }
</style>

<div class="faq-section">
    <div class="faq-wrapper">
        <nav class="breadcrumb" aria-label="breadcrumb">
            <a href="{{ locale_url('/') }}">{{ ui('common.home', 'Trang chủ') }}</a>
            <span class="separator">›</span>
            @if(!empty($activeTitle))
                <a href="{{ locale_url('/cau-hoi-thuong-gap') }}">{{ $isEn ? 'Policies & FAQ' : 'Chính sách & Thông tin' }}</a>
                <span class="separator">›</span>
                <a class="unactive">{{ $activeTitle }}</a>
            @else
                <a class="unactive">{{ $isEn ? 'Policies & FAQ' : 'Chính sách & Thông tin' }}</a>
            @endif
        </nav>

        {{-- Topbar: Page Header + Nút mở danh mục trên Mobile/Tablet (đã bỏ nút chuyển ngôn ngữ trùng lặp) --}}
        <div class="faq-topbar-wrap">
            <div class="faq-page-header">
                <div class="faq-page-heading"><i class="fas fa-shield-alt"></i><span>{{ $isEn ? 'Policies & Customer Guide' : 'Chính sách & Thông tin' }}</span></div>
                <p>{{ $isEn ? 'Official shopping guide, warranty, return policy & repair services at Thanh Huong Technology' : 'Hướng dẫn mua hàng, bảo hành, đổi trả và dịch vụ tại Thanh Hương Technology' }}</p>
            </div>

            <button type="button" class="faq-mobile-menu-trigger" onclick="document.getElementById('faqFab')?.click()">
                <i class="fas fa-bars"></i>
                <span>{{ $isEn ? 'Categories' : 'Danh mục chính sách' }}</span>
            </button>
        </div>

        {{-- FAB (Mobile/iPad) --}}
        <button type="button" class="faq-fab" id="faqFab" aria-label="Menu">
            <i class="fas fa-bars"></i>
        </button>

        {{-- Overlay --}}
        <div class="faq-overlay" id="faqOverlay"></div>

        {{-- Main --}}
        <div class="faq-main">

            {{-- Sidebar --}}
            <aside class="faq-sidebar" id="faqSidebar">

                {{-- Nút Collapse gắn vào viền phải của Sidebar --}}
                <button type="button" class="faq-collapse-btn" id="faqCollapseBtn" title="{{ $isEn ? 'Toggle Categories' : 'Đóng/Mở Danh mục' }}">
                    <i class="fas fa-chevron-left" id="faqCollapseIcon"></i>
                </button>

                {{-- Mobile Header --}}
                <div class="faq-sidebar-mobile-header">
                    <i class="fas fa-list"></i>
                    <h3>{{ $isEn ? 'Categories' : 'Danh mục' }}</h3>
                    <button type="button" class="faq-sidebar-close" id="faqSidebarClose">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                {{-- Desktop Header --}}
                <div class="faq-sidebar-header">
                    <i class="fas fa-list"></i>
                    <h3>{{ $isEn ? 'Categories' : 'Danh mục' }}</h3>
                </div>

                {{-- BẮT ĐẦU KHỐI MENU SIDEBAR (Hỗ trợ cả bảng phẳng cũ & Cây danh mục mới) --}}
                <div class="faq-sidebar-body">
                    @php
                        $icons = ['home','shield-alt','wrench','question-circle','laptop','credit-card','truck','headset','box-open','gift','user','info-circle','life-ring','wallet','cog'];
                        $hasActivePolicy = isset($this_policy) && $this_policy;
                        $isFirstValidCategory = true;

                        // Kiểm tra xem 1 danh mục (hoặc bài viết bên trong nó) có chứa $this_policy không
                        $checkCatHasActivePolicy = function ($catObj) use ($hasActivePolicy, $this_policy) {
                            if (!$hasActivePolicy || !$catObj) return false;
                            if ((int) $this_policy->category_id === (int) $catObj->id) return true;

                            if (isset($catObj->policies) && $catObj->policies->count() > 0) {
                                foreach ($catObj->policies as $pol) {
                                    if ((int) $pol->id === (int) $this_policy->id) return true;
                                    if (isset($pol->child) && $pol->child->contains('id', $this_policy->id)) return true;
                                }
                            }
                            return false;
                        };
                    @endphp

                    @foreach ($categories as $index => $category)
                        @php
                            $catTitle = $getCatName($category);
                            $catDirectLink = $getCatLink($category);
                            $directPolicies = isset($category->policies) ? $category->policies : collect();
                            $subCategories = isset($category->childCategories) ? $category->childCategories : collect();
                            $hasChildrenContent = ($directPolicies->count() > 0 || $subCategories->count() > 0);
                        @endphp

                        {{-- TRƯỜNG HỢP 1: CẤP 1 LÀ LINK TRỰC TIẾP (không chứa danh mục con/bài viết con) --}}
                        @if (!empty($catDirectLink) && !$hasChildrenContent)
                            @php
                                $isActiveDirectLink = (url()->current() == url($catDirectLink) || request()->is(ltrim($catDirectLink, '/')));
                            @endphp
                            <div class="faq-category-card">
                                <a href="{{ $catDirectLink }}" class="faq-category-btn {{ $isActiveDirectLink ? 'active' : '' }}" data-title="{{ $catTitle }}" style="text-decoration: none;">
                                    <i class="fas fa-{{ $icons[$index % count($icons)] }} cat-icon"></i>
                                    <span>{{ $catTitle }}</span>
                                </a>
                            </div>

                        {{-- TRƯỜNG HỢP 2: CẤP 1 CHỨA BÀI VIẾT TRỰC TIẾP HOẶC DANH MỤC CON (CÂY DANH MỤC) --}}
                        @elseif ($hasChildrenContent)
                            @php
                                $isActiveCategory = false;
                                if ($hasActivePolicy) {
                                    $isActiveCategory = $checkCatHasActivePolicy($category);
                                    if (!$isActiveCategory && $subCategories->count() > 0) {
                                        foreach ($subCategories as $sc) {
                                            if ($checkCatHasActivePolicy($sc)) {
                                                $isActiveCategory = true;
                                                break;
                                            }
                                        }
                                    }
                                } else {
                                    $isActiveCategory = $isFirstValidCategory;
                                }
                                $isOpen = $isActiveCategory;
                            @endphp

                            <div class="faq-category-card">
                                <button type="button" class="faq-category-btn {{ $isActiveCategory ? 'active' : '' }}" data-cat="#faqCat{{ $category->id }}" data-title="{{ $catTitle }}">
                                    <i class="fas fa-{{ $icons[$index % count($icons)] }} cat-icon"></i>
                                    <span>{{ $catTitle }}</span>
                                    <i class="fas fa-chevron-down arrow"></i>
                                </button>

                                <div class="faq-category-items {{ $isOpen ? 'open' : '' }}" id="faqCat{{ $category->id }}">

                                    {{-- 2A. Các bài viết gắn trực tiếp vào Danh mục gốc --}}
                                    @foreach ($directPolicies as $policy)
                                        @if(isset($policy->child) && $policy->child->count() > 0)
                                            @php
                                                $isFolderOpen = $hasActivePolicy && (
                                                    (int) $this_policy->id === (int) $policy->id ||
                                                    $policy->child->contains('id', $this_policy->id)
                                                );
                                            @endphp
                                            <div class="faq-subcategory-wrapper">
                                                <button type="button" class="faq-question-link faq-subcategory-btn {{ $isFolderOpen ? 'open active-folder' : '' }}" data-subcat="#faqSubCat{{ $policy->id }}">
                                                    <div style="display: flex; align-items: center; gap: 8px; flex: 1;">
                                                        <i class="far fa-folder{{ $isFolderOpen ? '-open' : '' }} folder-icon"></i>
                                                        <span style="white-space: normal; line-height: 1.4;">{{ $getPolicyTitle($policy) }}</span>
                                                    </div>
                                                    <i class="fas fa-chevron-down sub-arrow"></i>
                                                </button>

                                                <div class="faq-subcategory-items" id="faqSubCat{{ $policy->id }}" style="display: {{ $isFolderOpen ? 'block' : 'none' }};">
                                                    @foreach ($policy->child as $childPolicy)
                                                        @php
                                                            $isActiveLevel3 = ($hasActivePolicy && (int) $this_policy->id === (int) $childPolicy->id);
                                                        @endphp
                                                        <a href="{{ $makePolicyUrl($childPolicy) }}" class="faq-question-link sub-link {{ $isActiveLevel3 ? 'active' : '' }}">
                                                            <i class="fas fa-angle-right"></i>
                                                            <span>{{ $getPolicyTitle($childPolicy) }}</span>
                                                        </a>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @else
                                            @php
                                                $isActiveLevel2 = $hasActivePolicy
                                                    ? ((int) $this_policy->id === (int) $policy->id)
                                                    : ($isFirstValidCategory && $loop->first);
                                            @endphp
                                            <a href="{{ $makePolicyUrl($policy) }}" class="faq-question-link {{ $isActiveLevel2 ? 'active' : '' }}">
                                                <i class="fas fa-angle-right"></i>
                                                <span>{{ $getPolicyTitle($policy) }}</span>
                                            </a>
                                        @endif
                                    @endforeach

                                    {{-- 2B. Các Danh mục con (Cấp 2 của Cây danh mục CategoryPolicy) --}}
                                    @foreach ($subCategories as $subCat)
                                        @php
                                            $subCatTitle = $getCatName($subCat);
                                            $subCatLink = $getCatLink($subCat);
                                            $subCatPolicies = isset($subCat->policies) ? $subCat->policies : collect();
                                        @endphp

                                        @if (!empty($subCatLink) && $subCatPolicies->count() === 0)
                                            @php
                                                $isActiveSubLink = (url()->current() == url($subCatLink) || request()->is(ltrim($subCatLink, '/')));
                                            @endphp
                                            <a href="{{ $subCatLink }}" class="faq-question-link {{ $isActiveSubLink ? 'active' : '' }}">
                                                <i class="fas fa-link"></i>
                                                <span>{{ $subCatTitle }}</span>
                                            </a>
                                        @elseif ($subCatPolicies->count() > 0)
                                            @php
                                                $isSubCatOpen = $checkCatHasActivePolicy($subCat);
                                            @endphp
                                            <div class="faq-subcategory-wrapper">
                                                <button type="button" class="faq-question-link faq-subcategory-btn {{ $isSubCatOpen ? 'open active-folder' : '' }}" data-subcat="#faqTreeSubCat{{ $subCat->id }}">
                                                    <div style="display: flex; align-items: center; gap: 8px; flex: 1;">
                                                        <i class="far fa-folder{{ $isSubCatOpen ? '-open' : '' }} folder-icon"></i>
                                                        <span style="white-space: normal; line-height: 1.4;">{{ $subCatTitle }}</span>
                                                    </div>
                                                    <i class="fas fa-chevron-down sub-arrow"></i>
                                                </button>

                                                <div class="faq-subcategory-items" id="faqTreeSubCat{{ $subCat->id }}" style="display: {{ $isSubCatOpen ? 'block' : 'none' }};">
                                                    @foreach ($subCatPolicies as $subPol)
                                                        @if(isset($subPol->child) && $subPol->child->count() > 0)
                                                            @php
                                                                $isNestedOpen = $hasActivePolicy && (
                                                                    (int) $this_policy->id === (int) $subPol->id ||
                                                                    $subPol->child->contains('id', $this_policy->id)
                                                                );
                                                            @endphp
                                                            <div class="faq-subcategory-wrapper">
                                                                <button type="button" class="faq-question-link faq-subcategory-btn sub-link {{ $isNestedOpen ? 'open active-folder' : '' }}" data-subcat="#faqSubCat{{ $subPol->id }}">
                                                                    <div style="display: flex; align-items: center; gap: 8px; flex: 1;">
                                                                        <i class="far fa-folder{{ $isNestedOpen ? '-open' : '' }} folder-icon"></i>
                                                                        <span style="white-space: normal; line-height: 1.4;">{{ $getPolicyTitle($subPol) }}</span>
                                                                    </div>
                                                                    <i class="fas fa-chevron-down sub-arrow"></i>
                                                                </button>
                                                                <div class="faq-subcategory-items" id="faqSubCat{{ $subPol->id }}" style="display: {{ $isNestedOpen ? 'block' : 'none' }};">
                                                                    @foreach ($subPol->child as $deepChild)
                                                                        @php
                                                                            $isDeepActive = ($hasActivePolicy && (int) $this_policy->id === (int) $deepChild->id);
                                                                        @endphp
                                                                        <a href="{{ $makePolicyUrl($deepChild) }}" class="faq-question-link sub-link {{ $isDeepActive ? 'active' : '' }}">
                                                                            <i class="fas fa-angle-right"></i>
                                                                            <span>{{ $getPolicyTitle($deepChild) }}</span>
                                                                        </a>
                                                                    @endforeach
                                                                </div>
                                                            </div>
                                                        @else
                                                            @php
                                                                $isActiveSubPol = ($hasActivePolicy && (int) $this_policy->id === (int) $subPol->id);
                                                            @endphp
                                                            <a href="{{ $makePolicyUrl($subPol) }}" class="faq-question-link sub-link {{ $isActiveSubPol ? 'active' : '' }}">
                                                                <i class="fas fa-angle-right"></i>
                                                                <span>{{ $getPolicyTitle($subPol) }}</span>
                                                            </a>
                                                        @endif
                                                    @endforeach
                                                </div>
                                            </div>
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
                {{-- KẾT THÚC KHỐI MENU SIDEBAR --}}
            </aside>

            {{-- Content --}}
            <div class="faq-content">
                <div class="faq-content-card">
                    @if(isset($this_policy) && $this_policy)
                        <div class="faq-content-header">
                            <div class="faq-content-header-icon"><i class="fas fa-file-alt"></i></div>
                            <h1>{{ $getPolicyTitle($this_policy) }}</h1>
                        </div>

                        <div class="faq-content-body article-content th-policy-article th-apple-prose">
                            @if($isEn && !$isPolicyTranslated($this_policy))
                                <div class="faq-fallback-notice">
                                    <i class="fas fa-info-circle"></i>
                                    <span>English translation for this article is being updated. Showing the original Vietnamese content below.</span>
                                </div>
                            @endif

                            @php
                                $policyBodyHtml = \App\Support\ResponsiveImageHelper::applyPolicyMobileImages(
                                    $getPolicyAnswer($this_policy),
                                    method_exists($this_policy, 'getMobileImagesMapArray') ? $this_policy->getMobileImagesMapArray() : []
                                );
                            @endphp
                            {!! \App\Support\AppleProseNormalizer::render($policyBodyHtml, $getPolicyTitle($this_policy)) !!}
                        </div>
                    @else
                        <div class="faq-content-header">
                            <div class="faq-content-header-icon"><i class="fas fa-hand-pointer"></i></div>
                            <h1>{{ $isEn ? 'Policies & Customer Guide' : 'Chính sách & Thông tin' }}</h1>
                        </div>
                        <div class="faq-content-body">
                            <div class="faq-empty">
                                <i class="fas fa-list-ul"></i>
                                <h5>{{ $isEn ? 'Please select a topic' : 'Vui lòng chọn câu hỏi' }}</h5>
                                <p>{{ $isEn ? 'Choose any topic from the left menu to read detailed information.' : 'Chọn một câu hỏi từ danh mục để xem câu trả lời chi tiết.' }}</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Brand Signature (Tự động chuyển ngữ VI / EN) --}}
        <div class="faq-service mt-4">
            <div class="faq-service-card" style="background: linear-gradient(135deg, var(--faq-primary) 0%, var(--faq-primary-dark) 100%); border: none; border-radius: 12px; box-shadow: 0 8px 24px rgba(1, 61, 115, 0.14); padding: 45px 20px; text-align: center; position: relative; overflow: hidden;">
                <i class="fas fa-shield-alt" style="position: absolute; top: -20px; right: -20px; font-size: 150px; color: rgba(255,255,255,0.03); transform: rotate(-15deg);"></i>
                <i class="fas fa-laptop-code" style="position: absolute; bottom: -20px; left: -20px; font-size: 120px; color: rgba(255,255,255,0.03); transform: rotate(15deg);"></i>

                <div style="position: relative; z-index: 1;">
                    <div style="width: 60px; height: 60px; background: rgba(255, 255, 255, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
                        <i class="fas fa-gem" style="font-size: 28px; color: var(--faq-gold);"></i>
                    </div>

                    <h3 style="color: #fff; font-size: 22px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 12px;">
                        Thanh Hương Technology
                    </h3>

                    @if($isEn)
                        <h4 style="color: var(--faq-gold); font-size: 16px; font-weight: 600; font-style: italic; margin-bottom: 20px;">
                            "Driven by a relentless passion for durability and reliability"
                        </h4>
                        <div style="width: 50px; height: 3px; background: var(--faq-gold); margin: 0 auto 20px; border-radius: 2px;"></div>
                        <p style="font-size: 14.5px; line-height: 1.7; color: #D1E6F5; max-width: 850px; margin: 0 auto;">
                            More than just a technology retailer, we are proud to be a trusted IT partner for individuals, expats, and businesses in Vietnam. By carefully selecting military-grade laptops optimized for performance and security, Thanh Huong Technology guarantees <strong>complete peace of mind</strong>. Guided by our motto <em>"Always by your side, dedicated to your success"</em>, we deliver authentic quality and dependable after-sales support.
                        </p>
                    @else
                        <h4 style="color: var(--faq-gold); font-size: 16px; font-weight: 600; font-style: italic; margin-bottom: 20px;">
                            "Khởi nguồn từ đam mê mãnh liệt với sự bền bỉ và ổn định"
                        </h4>
                        <div style="width: 50px; height: 3px; background: var(--faq-gold); margin: 0 auto 20px; border-radius: 2px;"></div>
                        <p style="font-size: 14.5px; line-height: 1.7; color: #D1E6F5; max-width: 850px; margin: 0 auto;">
                            Hơn cả một nhà phân phối thiết bị công nghệ, chúng tôi tự hào là đối tác cung cấp giải pháp CNTT toàn diện cho cá nhân và doanh nghiệp. Bằng việc khắt khe lựa chọn những dòng sản phẩm đạt chuẩn quân sự, tối ưu hóa hiệu suất và bảo mật, Thanh Hương cam kết mang đến sự <strong>an tâm tuyệt đối</strong>. Với phương châm <em>"Luôn sát cánh, hỗ trợ hết mình"</em>, chúng tôi không chỉ trao đi chất lượng chuẩn mực mà còn chắp cánh cho sự phát triển bền vững của bạn trong kỷ nguyên số.
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    var sidebar = document.getElementById('faqSidebar');
    var overlay = document.getElementById('faqOverlay');
    var fab = document.getElementById('faqFab');
    var closeBtn = document.getElementById('faqSidebarClose');
    var collapseBtn = document.getElementById('faqCollapseBtn');

    // Tự động cuộn Sidebar tới vị trí bài viết đang Active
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

    // Accordion - Cấp 1 Category buttons
    var categoryBtns = document.querySelectorAll('button.faq-category-btn');
    categoryBtns.forEach(function(btn) {
        btn.onclick = function() {
            if (sidebar.classList.contains('is-collapsed')) {
                sidebar.classList.remove('is-collapsed');
                var icon = document.getElementById('faqCollapseIcon');
                if (icon) icon.className = 'fas fa-chevron-left';
                try { localStorage.setItem('faq_sidebar_collapsed', '0'); } catch(e) {}
            }

            var targetId = this.getAttribute('data-cat');
            var target = document.querySelector(targetId);
            if (!target) return;

            var isOpen = target.classList.contains('open');

            document.querySelectorAll('.faq-category-items').forEach(function(item) {
                item.classList.remove('open');
            });
            document.querySelectorAll('button.faq-category-btn').forEach(function(b) {
                b.classList.remove('active');
            });

            if (!isOpen) {
                target.classList.add('open');
                this.classList.add('active');
            }
        };
    });

    // Folder Cấp 2 & Cấp 3 (Subcategory / Subpolicy)
    var subBtns = document.querySelectorAll('.faq-subcategory-btn');
    subBtns.forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var targetId = this.getAttribute('data-subcat');
            var target = document.querySelector(targetId);
            var folderIcon = this.querySelector('.folder-icon');

            if (target) {
                if (target.style.display === 'block') {
                    target.style.display = 'none';
                    this.classList.remove('open');
                    if (folderIcon) {
                        folderIcon.classList.remove('fa-folder-open');
                        folderIcon.classList.add('fa-folder');
                    }
                } else {
                    target.style.display = 'block';
                    this.classList.add('open');
                    if (folderIcon) {
                        folderIcon.classList.remove('fa-folder');
                        folderIcon.classList.add('fa-folder-open');
                    }
                }
            }
        });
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
