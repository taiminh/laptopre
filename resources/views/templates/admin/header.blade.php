<!DOCTYPE html>
<html lang="vi">
<head>
    <title>Quản trị — Thanh Hương Technology</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="Content-Type" content="text/html;charset=UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="/templates/admin/dist/assets/images/favicon.ico" type="image/x-icon">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Feather icons + Bootstrap 4.5 + DataTables + Select2 (giữ tương thích 100% các trang con) -->
    <link rel="stylesheet" href="/templates/admin/dist/assets/css/feather-icons.css?v={{ @filemtime(public_path('templates/admin/dist/assets/css/feather-icons.css')) ?: 1 }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.2/css/all.min.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.datatables.net/1.10.24/css/dataTables.bootstrap4.min.css" rel="stylesheet" />
    <link href="https://cdn.datatables.net/responsive/2.2.7/css/responsive.bootstrap4.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-beta.1/dist/css/select2.min.css" rel="stylesheet" />

    <!-- Design System Trắng Tối Giản Mới -->
    <link rel="stylesheet" href="/templates/admin/dist/assets/css/admin-clean.css?v={{ @filemtime(public_path('templates/admin/dist/assets/css/admin-clean.css')) ?: 1 }}">

    <script src="https://code.jquery.com/jquery-3.5.1.js"></script>
</head>

<body>
    @php
        $authUser = auth()->user();
        $role = $authUser ? (int) $authUser->role : -1;
        $isSuper = ($role === 0);
        $isAdmin = ($role === 0 || $role === 3);
        $roleLabels = [
            0 => 'Super Admin',
            1 => 'Quản lý đơn hàng',
            2 => 'Quản lý sản phẩm',
            3 => 'Admin Vận hành',
        ];

        $isSalesOpen = request()->is('admin/order*')
            || request()->is('admin/store-customer*')
            || request()->is('admin/b2b-contact*')
            || request()->is('admin/review*');
        $isReviewsOpen = request()->is('admin/review*');

        $isProdGroupOpen = request()->is('admin/product*')
            || request()->is('admin/config*')
            || request()->is('admin/category*')
            || request()->is('admin/featured-categories*')
            || request()->is('admin/parameter*');
        $isProdComputersOpen = request()->is('admin/product/laptop*')
            || request()->is('admin/product/pc*')
            || request()->is('admin/product/screen*')
            || request()->is('admin/product/tablet*');
        $isProdPartsOpen = request()->is('admin/product/a-laptop*')
            || request()->is('admin/product/a-pc*')
            || request()->is('admin/product/storage*')
            || request()->is('admin/product/ramlaptop*');
        $isProdOtherOpen = request()->is('admin/product/accessory*')
            || request()->is('admin/product/device*')
            || request()->is('admin/product/network*')
            || request()->is('admin/product/phanmem*')
            || request()->is('admin/product/dongho*')
            || request()->is('admin/product/mobile*');
        $isProdCatalogOpen = request()->is('admin/category*') || request()->is('admin/featured-categories*') || request()->is('admin/parameter*');

        $isMarketingOpen = request()->is('admin/vouchers*')
            || request()->is('admin/product-overlays*')
            || request()->is('admin/home-deals*')
            || request()->is('admin/campaign*')
            || request()->is('admin/upsale*')
            || request()->is('admin/promotion*')
            || request()->is('admin/gift*')
            || request()->is('admin/banner*');

        $isContentOpen = request()->is('admin/blog*')
            || request()->is('admin/categoryblog*')
            || request()->is('admin/policy*')
            || request()->is('admin/metadata*')
            || request()->is('admin/setting*');
        $isBlogSubOpen = request()->is('admin/blog*') || request()->is('admin/categoryblog*');

        $isI18nOpen = request()->is('admin/translations*');

        $isSystemOpen = request()->is('admin/branch*')
            || request()->is('admin/telephone*')
            || request()->is('admin/user*')
            || request()->is('admin/activity-logs*')
            || request()->is('admin/site-audit*')
            || request()->is('admin/media-optimize*')
            || request()->is('admin/tool*');

        $sbBadges = app(\App\Services\AdminBadgeService::class)->counts();
        $activeVoucherCount = \App\Services\VoucherService::tablesReady()
            ? \App\Model\Voucher::where('is_active', 1)->count()
            : 0;
        $activeOverlayCount = \App\Support\ProductOverlayResolver::activeCount();
        $fmtBadge = function ($n) {
            $n = (int) $n;
            if ($n <= 0) return '';
            return $n > 999 ? '999+' : (string) $n;
        };
    @endphp

    <!-- SIDEBAR TRẮNG TỐI GIẢN -->
    <aside class="adm-sidebar" id="admSidebar">
        <div class="adm-sb-brand">
            <a href="{{ route('admin.index.index') }}" class="adm-sb-logo">
                <span class="adm-sb-logo-mark">TH</span>
                <span class="adm-sb-logo-txt">
                    <strong>Thanh Hương</strong>
                    <span>Admin Workspace</span>
                </span>
            </a>
            <button type="button" class="adm-icon-btn d-lg-none" id="admMobCloseSb" aria-label="Đóng menu">
                <i class="feather icon-x"></i>
            </button>
        </div>

        <div class="adm-sb-search">
            <i class="feather icon-search"></i>
            <input type="text" id="thSidebarSearch" placeholder="Tìm nhanh menu..." autocomplete="off">
        </div>

        <div class="adm-sb-scroll">
            <ul class="adm-sb-tree" id="thSidebarTree">

                {{-- 1. DASHBOARD --}}
                <li class="adm-sb-item">
                    <a href="{{ route('admin.index.index') }}" class="adm-sb-link {{ request()->is('admin') ? 'is-active' : '' }}">
                        <i class="feather icon-bar-chart-2 adm-sb-ico"></i>
                        <span class="adm-sb-label">Dashboard</span>
                    </a>
                </li>

                {{-- 2. BÁN HÀNG & KHÁCH HÀNG --}}
                @if($isAdmin || $role === 1)
                <li class="adm-sb-item th-sb-has-sub {{ $isSalesOpen ? 'is-open' : '' }}">
                    <a href="javascript:void(0)" class="adm-sb-link th-sb-toggle {{ $isSalesOpen ? 'is-active' : '' }}">
                        <i class="feather icon-shopping-cart adm-sb-ico"></i>
                        <span class="adm-sb-label">Bán hàng &amp; Khách hàng</span>
                        @if($sbBadges['sales_total'] > 0)<span class="adm-sb-badge">{{ $fmtBadge($sbBadges['sales_total']) }}</span>@endif
                        <i class="feather icon-chevron-right adm-sb-caret"></i>
                    </a>
                    <ul class="adm-sb-sub">
                        <li class="adm-sb-item">
                            <a href="{{ route('admin.order.index') }}" class="adm-sb-link {{ request()->is('admin/order*') ? 'is-active' : '' }}">
                                <span class="adm-sb-dot"></span><span class="adm-sb-label">Quản lý đơn hàng</span>
                                @if($sbBadges['orders_new'] > 0)<span class="adm-sb-badge">{{ $fmtBadge($sbBadges['orders_new']) }}</span>@endif
                            </a>
                        </li>
                        @if($isAdmin)
                        <li class="adm-sb-item">
                            <a href="{{ route('admin.store_customer.index') }}" class="adm-sb-link {{ request()->is('admin/store-customer*') ? 'is-active' : '' }}">
                                <span class="adm-sb-dot"></span><span class="adm-sb-label">Quản lý khách hàng</span>
                            </a>
                        </li>
                        <li class="adm-sb-item">
                            <a href="{{ route('admin.b2b_contact.index') }}" class="adm-sb-link {{ request()->is('admin/b2b-contact*') ? 'is-active' : '' }}">
                                <span class="adm-sb-dot"></span><span class="adm-sb-label">Liên hệ B2B</span>
                                @if($sbBadges['b2b_new'] > 0)<span class="adm-sb-badge">{{ $fmtBadge($sbBadges['b2b_new']) }}</span>@endif
                            </a>
                        </li>
                        <li class="adm-sb-item th-sb-has-sub {{ $isReviewsOpen ? 'is-open' : '' }}">
                            <a href="javascript:void(0)" class="adm-sb-link th-sb-toggle {{ $isReviewsOpen ? 'is-active' : '' }}">
                                <span class="adm-sb-dot"></span><span class="adm-sb-label">Đánh giá &amp; Bình luận</span>
                                @if($sbBadges['reviews_pending'] > 0)<span class="adm-sb-badge is-warn">{{ $fmtBadge($sbBadges['reviews_pending']) }}</span>@endif
                                <i class="feather icon-chevron-right adm-sb-caret"></i>
                            </a>
                            <ul class="adm-sb-sub">
                                <li class="adm-sb-item"><a href="{{ route('admin.review.index') }}" class="adm-sb-link {{ request()->is('admin/review') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Chờ duyệt</span>@if($sbBadges['reviews_pending'] > 0)<span class="adm-sb-badge is-warn">{{ $fmtBadge($sbBadges['reviews_pending']) }}</span>@endif</a></li>
                                <li class="adm-sb-item"><a href="{{ route('admin.review.active') }}" class="adm-sb-link {{ request()->is('admin/review/active') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Đã duyệt</span></a></li>
                            </ul>
                        </li>
                        @endif
                    </ul>
                </li>
                @endif

                {{-- 3. SẢN PHẨM & DANH MỤC --}}
                @if($isAdmin || $role === 2)
                <li class="adm-sb-item th-sb-has-sub {{ $isProdGroupOpen ? 'is-open' : '' }}">
                    <a href="javascript:void(0)" class="adm-sb-link th-sb-toggle {{ $isProdGroupOpen ? 'is-active' : '' }}">
                        <i class="feather icon-box adm-sb-ico"></i>
                        <span class="adm-sb-label">Sản phẩm &amp; Danh mục</span>
                        <i class="feather icon-chevron-right adm-sb-caret"></i>
                    </a>
                    <ul class="adm-sb-sub">
                        @if(!$isAdmin)
                            <li class="adm-sb-item"><a href="{{ route('admin.product.laptop') }}" class="adm-sb-link {{ request()->is('admin/product/laptop*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Quản lý Laptop</span></a></li>
                            @foreach($authUser->brand->where('type', 1) as $brand)
                            <li class="adm-sb-item"><a href="{{ route('admin.product.' . $brand->slug) }}" class="adm-sb-link {{ request()->is('admin/product/' . $brand->slug . '*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">{{ $brand->name }}</span></a></li>
                            @endforeach
                            <li class="adm-sb-item"><a href="{{ route('admin.product.screen') }}" class="adm-sb-link {{ request()->is('admin/product/screen*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Màn hình</span></a></li>
                            <li class="adm-sb-item"><a href="{{ route('admin.product.phanmem') }}" class="adm-sb-link {{ request()->is('admin/product/phanmem*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Phần mềm</span></a></li>
                        @else
                            <li class="adm-sb-item th-sb-has-sub {{ $isProdComputersOpen ? 'is-open' : '' }}">
                                <a href="javascript:void(0)" class="adm-sb-link th-sb-toggle {{ $isProdComputersOpen ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Máy tính &amp; Màn hình</span><i class="feather icon-chevron-right adm-sb-caret"></i></a>
                                <ul class="adm-sb-sub">
                                    <li class="adm-sb-item"><a href="{{ route('admin.product.laptop') }}" class="adm-sb-link {{ request()->is('admin/product/laptop*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Laptop</span></a></li>
                                    <li class="adm-sb-item"><a href="{{ route('admin.product.pc') }}" class="adm-sb-link {{ request()->is('admin/product/pc*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">PC Máy bàn</span></a></li>
                                    <li class="adm-sb-item"><a href="{{ route('admin.product.screen') }}" class="adm-sb-link {{ request()->is('admin/product/screen*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Màn hình</span></a></li>
                                    <li class="adm-sb-item"><a href="{{ route('admin.product.tablet') }}" class="adm-sb-link {{ request()->is('admin/product/tablet*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Máy tính bảng</span></a></li>
                                </ul>
                            </li>
                            <li class="adm-sb-item th-sb-has-sub {{ $isProdPartsOpen ? 'is-open' : '' }}">
                                <a href="javascript:void(0)" class="adm-sb-link th-sb-toggle {{ $isProdPartsOpen ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Linh kiện &amp; Lưu trữ</span><i class="feather icon-chevron-right adm-sb-caret"></i></a>
                                <ul class="adm-sb-sub">
                                    <li class="adm-sb-item"><a href="{{ route('admin.product.a-laptop') }}" class="adm-sb-link {{ request()->is('admin/product/a-laptop*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Linh kiện Laptop</span></a></li>
                                    <li class="adm-sb-item"><a href="{{ route('admin.product.a-pc') }}" class="adm-sb-link {{ request()->is('admin/product/a-pc*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Linh kiện PC</span></a></li>
                                    <li class="adm-sb-item"><a href="{{ route('admin.product.storage') }}" class="adm-sb-link {{ request()->is('admin/product/storage*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Thiết bị lưu trữ</span></a></li>
                                    <li class="adm-sb-item"><a href="{{ route('admin.product.ramlaptop') }}" class="adm-sb-link {{ request()->is('admin/product/ramlaptop*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">RAM, SSD thanh lý</span></a></li>
                                </ul>
                            </li>
                            <li class="adm-sb-item th-sb-has-sub {{ $isProdOtherOpen ? 'is-open' : '' }}">
                                <a href="javascript:void(0)" class="adm-sb-link th-sb-toggle {{ $isProdOtherOpen ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Phụ kiện &amp; Thiết bị</span><i class="feather icon-chevron-right adm-sb-caret"></i></a>
                                <ul class="adm-sb-sub">
                                    <li class="adm-sb-item"><a href="{{ route('admin.product.accessory') }}" class="adm-sb-link {{ request()->is('admin/product/accessory*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Phụ kiện</span></a></li>
                                    <li class="adm-sb-item"><a href="{{ route('admin.product.device') }}" class="adm-sb-link {{ request()->is('admin/product/device*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Thiết bị văn phòng</span></a></li>
                                    <li class="adm-sb-item"><a href="{{ route('admin.product.network') }}" class="adm-sb-link {{ request()->is('admin/product/network*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Thiết bị mạng</span></a></li>
                                    <li class="adm-sb-item"><a href="{{ route('admin.product.phanmem') }}" class="adm-sb-link {{ request()->is('admin/product/phanmem*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Phần mềm</span></a></li>
                                    <li class="adm-sb-item"><a href="{{ route('admin.product.dongho') }}" class="adm-sb-link {{ request()->is('admin/product/dongho*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Đồng hồ</span></a></li>
                                    <li class="adm-sb-item"><a href="{{ route('admin.product.mobile') }}" class="adm-sb-link {{ request()->is('admin/product/mobile*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Điện thoại</span></a></li>
                                </ul>
                            </li>
                            <li class="adm-sb-item th-sb-has-sub {{ $isProdCatalogOpen ? 'is-open' : '' }}">
                                <a href="javascript:void(0)" class="adm-sb-link th-sb-toggle {{ $isProdCatalogOpen ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Danh mục &amp; Bộ lọc</span><i class="feather icon-chevron-right adm-sb-caret"></i></a>
                                <ul class="adm-sb-sub">
                                    <li class="adm-sb-item"><a href="{{ route('admin.category.index') }}" class="adm-sb-link {{ (!request()->is('admin/category/page') && request()->is('admin/category*')) ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Danh mục sản phẩm</span></a></li>
                                    <li class="adm-sb-item"><a href="{{ route('admin.featured_categories.index') }}" class="adm-sb-link {{ request()->is('admin/featured-categories*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Danh mục nổi bật</span></a></li>
                                    <li class="adm-sb-item"><a href="{{ route('admin.parameter.index') }}" class="adm-sb-link {{ request()->is('admin/parameter*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Bộ lọc thông số</span></a></li>
                                    <li class="adm-sb-item"><a href="{{ route('admin.category.page') }}" class="adm-sb-link {{ request()->is('admin/category/page') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Quản lý trang</span></a></li>
                                </ul>
                            </li>
                        @endif
                    </ul>
                </li>
                @endif

                {{-- 4. KHUYẾN MÃI & MARKETING (CÓ MỤC MÃ GIẢM GIÁ / VOUCHER MỚI) --}}
                @if($isAdmin)
                <li class="adm-sb-item th-sb-has-sub {{ $isMarketingOpen ? 'is-open' : '' }}">
                    <a href="javascript:void(0)" class="adm-sb-link th-sb-toggle {{ $isMarketingOpen ? 'is-active' : '' }}">
                        <i class="feather icon-zap adm-sb-ico"></i>
                        <span class="adm-sb-label">Khuyến mãi &amp; Marketing</span>
                        <i class="feather icon-chevron-right adm-sb-caret"></i>
                    </a>
                    <ul class="adm-sb-sub">
                        <li class="adm-sb-item">
                            <a href="{{ route('admin.voucher.index') }}" class="adm-sb-link {{ request()->is('admin/vouchers*') ? 'is-active' : '' }}">
                                <span class="adm-sb-dot"></span><span class="adm-sb-label">Mã giảm giá / Voucher</span>
                                @if($activeVoucherCount > 0)<span class="adm-sb-badge is-info">{{ $activeVoucherCount }}</span>@endif
                            </a>
                        </li>
                        <li class="adm-sb-item">
                            <a href="{{ route('admin.product_overlay.index') }}" class="adm-sb-link {{ request()->is('admin/product-overlays*') ? 'is-active' : '' }}">
                                <span class="adm-sb-dot"></span><span class="adm-sb-label">Frame &amp; Badge Sản phẩm</span>
                                @if($activeOverlayCount > 0)<span class="adm-sb-badge is-info">{{ $activeOverlayCount }}</span>@endif
                            </a>
                        </li>
                        <li class="adm-sb-item"><a href="{{ route('admin.home_deals.index') }}" class="adm-sb-link {{ request()->is('admin/home-deals*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Deal Hot &amp; Banner Trang chủ</span></a></li>
                        <li class="adm-sb-item"><a href="{{ route('admin.campaign.index') }}" class="adm-sb-link {{ request()->is('admin/campaign*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Chiến dịch Flash Sale</span></a></li>
                        <li class="adm-sb-item"><a href="{{ route('admin.upsale.index') }}" class="adm-sb-link {{ request()->is('admin/upsale*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Sản phẩm mua kèm (Upsale)</span></a></li>
                        <li class="adm-sb-item"><a href="{{ route('admin.promotion.index') }}" class="adm-sb-link {{ request()->is('admin/promotion*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Chương trình khuyến mãi</span></a></li>
                        <li class="adm-sb-item"><a href="{{ route('admin.gift.index') }}" class="adm-sb-link {{ request()->is('admin/gift*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Quản lý quà tặng</span></a></li>
                        <li class="adm-sb-item"><a href="{{ route('admin.banner.index') }}" class="adm-sb-link {{ request()->is('admin/banner*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Quản lý Banner</span></a></li>
                    </ul>
                </li>
                @endif

                {{-- 5. NỘI DUNG & SEO --}}
                @if($isAdmin || $role === 2)
                <li class="adm-sb-item th-sb-has-sub {{ $isContentOpen ? 'is-open' : '' }}">
                    <a href="javascript:void(0)" class="adm-sb-link th-sb-toggle {{ $isContentOpen ? 'is-active' : '' }}">
                        <i class="feather icon-file-text adm-sb-ico"></i>
                        <span class="adm-sb-label">Nội dung &amp; SEO</span>
                        <i class="feather icon-chevron-right adm-sb-caret"></i>
                    </a>
                    <ul class="adm-sb-sub">
                        @if($isAdmin)
                        <li class="adm-sb-item th-sb-has-sub {{ $isBlogSubOpen ? 'is-open' : '' }}">
                            <a href="javascript:void(0)" class="adm-sb-link th-sb-toggle {{ $isBlogSubOpen ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Tin tức / Blog</span><i class="feather icon-chevron-right adm-sb-caret"></i></a>
                            <ul class="adm-sb-sub">
                                <li class="adm-sb-item"><a href="{{ route('admin.blog.index') }}" class="adm-sb-link {{ request()->is('admin/blog*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Danh sách bài viết</span></a></li>
                                <li class="adm-sb-item"><a href="{{ route('admin.categoryblog.index') }}" class="adm-sb-link {{ request()->is('admin/categoryblog*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Danh mục bài viết</span></a></li>
                            </ul>
                        </li>
                        <li class="adm-sb-item"><a href="{{ route('admin.policy.index') }}" class="adm-sb-link {{ request()->is('admin/policy*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Câu hỏi &amp; Chính sách</span></a></li>
                        @if($isSuper)
                        <li class="adm-sb-item"><a href="{{ route('admin.metadata.index') }}" class="adm-sb-link {{ request()->is('admin/metadata*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">SEO trang chính</span></a></li>
                        <li class="adm-sb-item"><a href="{{ route('admin.setting.index') }}" class="adm-sb-link {{ request()->is('admin/setting*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Text &amp; Cấu hình hiển thị</span></a></li>
                        @endif
                        @else
                        <li class="adm-sb-item"><a href="{{ route('admin.blog.index') }}" class="adm-sb-link {{ request()->is('admin/blog*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Quản lý bài viết</span></a></li>
                        @endif
                    </ul>
                </li>
                @endif

                {{-- 6. ĐA NGÔN NGỮ (i18n) --}}
                @if($isSuper)
                <li class="adm-sb-item th-sb-has-sub {{ $isI18nOpen ? 'is-open' : '' }}">
                    <a href="javascript:void(0)" class="adm-sb-link th-sb-toggle {{ $isI18nOpen ? 'is-active' : '' }}">
                        <i class="feather icon-globe adm-sb-ico"></i>
                        <span class="adm-sb-label">Đa ngôn ngữ (i18n)</span>
                        @if($sbBadges['i18n_pending'] > 0)<span class="adm-sb-badge is-info">{{ $fmtBadge($sbBadges['i18n_pending']) }}</span>@endif
                        <i class="feather icon-chevron-right adm-sb-caret"></i>
                    </a>
                    <ul class="adm-sb-sub">
                        <li class="adm-sb-item"><a href="{{ route('admin.translation.ui') }}" class="adm-sb-link {{ request()->is('admin/translations/ui*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Dịch giao diện (UI)</span></a></li>
                        <li class="adm-sb-item"><a href="{{ route('admin.translation.content') }}" class="adm-sb-link {{ request()->is('admin/translations/content*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Dịch nội dung DB</span></a></li>
                        <li class="adm-sb-item"><a href="{{ route('admin.translation.monitor') }}" class="adm-sb-link {{ request()->is('admin/translations/monitor*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Cron Job đồng bộ dịch</span>@if($sbBadges['i18n_pending'] > 0)<span class="adm-sb-badge is-info">{{ $fmtBadge($sbBadges['i18n_pending']) }}</span>@endif</a></li>
                        <li class="adm-sb-item"><a href="{{ route('admin.translation.languages') }}" class="adm-sb-link {{ request()->is('admin/translations/languages*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Danh sách ngôn ngữ</span></a></li>
                        <li class="adm-sb-item"><a href="{{ route('admin.translation.glossary') }}" class="adm-sb-link {{ request()->is('admin/translations/glossary*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Từ điển thuật ngữ</span></a></li>
                    </ul>
                </li>
                @endif

                {{-- 7. HỆ THỐNG & CỬA HÀNG --}}
                @if($isAdmin)
                <li class="adm-sb-item th-sb-has-sub {{ $isSystemOpen ? 'is-open' : '' }}">
                    <a href="javascript:void(0)" class="adm-sb-link th-sb-toggle {{ $isSystemOpen ? 'is-active' : '' }}">
                        <i class="feather icon-settings adm-sb-ico"></i>
                        <span class="adm-sb-label">Hệ thống &amp; Cửa hàng</span>
                        @if($isSuper && $sbBadges['system_total'] > 0)<span class="adm-sb-badge is-warn">{{ $fmtBadge($sbBadges['system_total']) }}</span>@endif
                        <i class="feather icon-chevron-right adm-sb-caret"></i>
                    </a>
                    <ul class="adm-sb-sub">
                        <li class="adm-sb-item"><a href="{{ route('admin.branch.index') }}" class="adm-sb-link {{ request()->is('admin/branch*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Chi nhánh cửa hàng</span></a></li>
                        <li class="adm-sb-item"><a href="{{ route('admin.telephone.index') }}" class="adm-sb-link {{ request()->is('admin/telephone*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Quản lý số điện thoại</span></a></li>
                        <li class="adm-sb-item"><a href="{{ route('admin.tool.index') }}" class="adm-sb-link {{ request()->is('admin/tool*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Công cụ quản trị (Tool)</span></a></li>
                        @if($isSuper)
                        <li class="adm-sb-item"><a href="{{ route('admin.user.index') }}" class="adm-sb-link {{ request()->is('admin/user*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Nhân viên &amp; Quyền</span></a></li>
                        <li class="adm-sb-item"><a href="{{ route('admin.activity_log.index') }}" class="adm-sb-link {{ request()->is('admin/activity-logs*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Nhật ký thao tác (14 ngày)</span></a></li>
                        <li class="adm-sb-item"><a href="{{ route('admin.site_audit.index') }}" class="adm-sb-link {{ request()->is('admin/site-audit*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Kiểm tra SEO &amp; Ảnh</span>@if($sbBadges['site_audit_issues'] > 0)<span class="adm-sb-badge is-warn">{{ $fmtBadge($sbBadges['site_audit_issues']) }}</span>@endif</a></li>
                        <li class="adm-sb-item"><a href="{{ route('admin.media_optimize.index') }}" class="adm-sb-link {{ request()->is('admin/media-optimize*') ? 'is-active' : '' }}"><span class="adm-sb-dot"></span><span class="adm-sb-label">Cron nén ảnh</span>@if($sbBadges['media_issues'] > 0)<span class="adm-sb-badge">{{ $fmtBadge($sbBadges['media_issues']) }}</span>@endif</a></li>
                        @endif
                    </ul>
                </li>
                @endif
            </ul>

            <div class="adm-sb-empty" id="thSidebarEmpty">Không tìm thấy mục phù hợp</div>
        </div>
    </aside>
    <div class="adm-sb-backdrop" id="admSbBackdrop"></div>

    <!-- TOPBAR TRẮNG TỐI GIẢN -->
    <header class="adm-topbar">
        <div class="adm-topbar-left">
            <button type="button" class="adm-icon-btn" id="admToggleSidebar" title="Thu gọn / Mở rộng menu" aria-label="Toggle sidebar">
                <i class="feather icon-sidebar"></i>
            </button>
            <div class="adm-breadcrumb-chip">
                <span class="adm-dot-live"></span>
                <span>Thanh Hương Technology</span>
            </div>
        </div>

        <div class="adm-topbar-right">
            @if($isAdmin)
            <a href="{{ route('admin.voucher.index') }}" class="adm-top-quick-link d-none d-md-inline-flex">
                <i class="fas fa-ticket-alt"></i>
                <span>Voucher</span>
            </a>
            @endif
            <a href="{{ url('/') }}" target="_blank" rel="noopener" class="adm-top-quick-link d-none d-sm-inline-flex">
                <i class="feather icon-external-link"></i>
                <span>Xem website</span>
            </a>

            <div class="dropdown">
                <a href="#" class="adm-user-trigger dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <img src="/templates/admin/dist/assets/images/user/avatar-2.jpg" alt="" class="adm-user-avatar">
                    <span class="d-none d-sm-inline">{{ $authUser->name ?? 'Admin' }}</span>
                </a>
                <div class="dropdown-menu dropdown-menu-right adm-dropdown-menu">
                    <div class="px-3 py-2 border-bottom mb-1">
                        <div style="font-size:13px;font-weight:700;color:#101828;">{{ $authUser->name ?? 'Admin' }}</div>
                        <div style="font-size:11.5px;color:#667085;">{{ $roleLabels[$role] ?? 'Quản trị viên' }}</div>
                    </div>
                    <a href="{{ route('admin.index.profile') }}" class="dropdown-item">
                        <i class="feather icon-user"></i> Hồ sơ &amp; Đổi mật khẩu
                    </a>
                    @if($isSuper)
                    <a href="{{ route('admin.activity_log.index') }}" class="dropdown-item">
                        <i class="feather icon-activity"></i> Nhật ký thao tác
                    </a>
                    @endif
                    <div class="dropdown-divider my-1"></div>
                    <a href="{{ route('auth.auth.logout') }}" class="dropdown-item text-danger">
                        <i class="feather icon-log-out"></i> Đăng xuất
                    </a>
                </div>
            </div>
        </div>
    </header>

    <script>
    (function() {
        document.addEventListener('DOMContentLoaded', function() {
            var toggleBtn = document.getElementById('admToggleSidebar');
            var backdrop = document.getElementById('admSbBackdrop');
            var mobClose = document.getElementById('admMobCloseSb');

            function closeMobSb() {
                document.body.classList.remove('adm-sb-mobile-open');
                if (backdrop) backdrop.classList.remove('is-show');
            }
            if (toggleBtn) {
                toggleBtn.addEventListener('click', function() {
                    if (window.innerWidth < 992) {
                        var isOpen = document.body.classList.toggle('adm-sb-mobile-open');
                        if (backdrop) backdrop.classList.toggle('is-show', isOpen);
                    } else {
                        document.body.classList.toggle('adm-sb-collapsed');
                    }
                });
            }
            if (backdrop) backdrop.addEventListener('click', closeMobSb);
            if (mobClose) mobClose.addEventListener('click', closeMobSb);

            var tree = document.getElementById('thSidebarTree');
            if (!tree) return;

            tree.addEventListener('click', function(e) {
                var toggle = e.target.closest('.th-sb-toggle');
                if (!toggle) return;
                e.preventDefault();
                var item = toggle.parentElement;
                var wasOpen = item.classList.contains('is-open');
                var parentList = item.parentElement;
                if (parentList) {
                    Array.prototype.forEach.call(parentList.children, function(sib) {
                        if (sib !== item && sib.classList.contains('th-sb-has-sub')) {
                            sib.classList.remove('is-open');
                        }
                    });
                }
                item.classList.toggle('is-open', !wasOpen);
            });

            var searchInput = document.getElementById('thSidebarSearch');
            var emptyNote = document.getElementById('thSidebarEmpty');
            if (searchInput) {
                function norm(s) {
                    return (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');
                }
                searchInput.addEventListener('input', function() {
                    var q = norm(this.value.trim());
                    var allItems = tree.querySelectorAll('.adm-sb-item');
                    if (q === '') {
                        allItems.forEach(function(li) {
                            li.style.display = '';
                            if (li.classList.contains('th-sb-has-sub')) {
                                li.classList.toggle('is-open', !!li.querySelector('.adm-sb-link.is-active'));
                            }
                        });
                        if (emptyNote) emptyNote.style.display = 'none';
                        return;
                    }
                    allItems.forEach(function(li) {
                        li.style.display = 'none';
                        li.classList.remove('is-open');
                    });
                    var matched = 0;
                    allItems.forEach(function(li) {
                        var link = li.querySelector(':scope > .adm-sb-link');
                        if (!link) return;
                        if (norm(link.textContent).indexOf(q) !== -1) {
                            matched++;
                            li.style.display = '';
                            li.querySelectorAll('.adm-sb-item').forEach(function(c) { c.style.display = ''; });
                            if (li.classList.contains('th-sb-has-sub')) li.classList.add('is-open');
                            var p = li.parentElement;
                            while (p && p !== tree) {
                                if (p.classList.contains('adm-sb-item')) {
                                    p.style.display = '';
                                    p.classList.add('is-open');
                                }
                                p = p.parentElement;
                            }
                        }
                    });
                    if (emptyNote) emptyNote.style.display = matched === 0 ? 'block' : 'none';
                });
            }
        });
    })();
    </script>
