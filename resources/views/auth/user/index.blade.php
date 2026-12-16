@extends('templates.laptop.master')

@section('meta_robots')
    <meta name="robots" content="noindex, nofollow">
@stop

@section('header')
    <title>{{ ui('account.account_portal_title', 'Tài khoản của tôi - Thanh Hương Technology') }}</title>
    <meta name="description" content="{{ ui('account.account_portal_meta_desc', 'Quản lý hồ sơ thành viên, thông tin doanh nghiệp và theo dõi đơn hàng tại Thanh Hương Technology.') }}">
    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/user.css') }}">
@stop

@section('content')
<main class="th-user-wrapper">
    <div class="container">
        <nav class="breadcrumb mb-2" aria-label="breadcrumb">
            <a href="{{ locale_url('/') }}">{{ ui('common.home', 'Trang chủ') }}</a>
            <span class="separator">›</span>
            <span class="unactive">{{ ui('header.my_account', 'Tài khoản của tôi') }}</span>
        </nav>

        <div class="th-user-header">
            <h1 class="th-user-h1">{{ ui('account.hello_welcome', 'Xin chào, :name', ['name' => $customer->display_name]) }}</h1>
            <p class="th-user-sub">{{ ui('account.dashboard_intro_zalo', 'Quản lý thông tin tài khoản, doanh nghiệp (VAT) và theo dõi trạng thái đơn hàng của bạn.') }}</p>
        </div>

        @if(session('success'))
            <div class="th-alert th-alert--success">
                <i class="fas fa-check-circle"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="th-alert th-alert--danger">
                <i class="fas fa-exclamation-triangle"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @include('auth.user._missing_phone_alert', ['customer' => $customer, 'active' => 'dashboard'])

        <div class="th-user-layout">
            @include('auth.user._sidebar', ['customer' => $customer, 'stats' => $stats, 'active' => 'dashboard'])

            <div class="th-user-main">
                <!-- Thống kê nhanh -->
                <div class="th-stats-grid">
                    <div class="th-stat th-stat--sky">
                        <div class="th-stat-label">{{ ui('account.orders_total', 'Tổng đơn hàng') }}</div>
                        <div class="th-stat-value">{{ $stats['total'] ?? 0 }}</div>
                        <i class="fas fa-shopping-bag th-stat-icon"></i>
                    </div>
                    <div class="th-stat th-stat--orange">
                        <div class="th-stat-label">{{ ui('account.orders_processing', 'Đang xử lý') }}</div>
                        <div class="th-stat-value">{{ $stats['processing'] ?? 0 }}</div>
                        <i class="fas fa-clock th-stat-icon"></i>
                    </div>
                    <div class="th-stat th-stat--green">
                        <div class="th-stat-label">{{ ui('account.orders_completed', 'Hoàn thành') }}</div>
                        <div class="th-stat-value">{{ $stats['completed'] ?? 0 }}</div>
                        <i class="fas fa-check-circle th-stat-icon"></i>
                    </div>
                    <div class="th-stat th-stat--blue">
                        <div class="th-stat-label">{{ ui('account.orders_total_spent', 'Tổng chi tiêu') }}</div>
                        <div class="th-stat-value th-stat-value--sm">
                            {{ number_format((float) ($stats['total_spent'] ?? 0), 0, ',', '.') }}{{ ui('common.currency_unit', '₫') }}
                        </div>
                        <i class="fas fa-coins th-stat-icon"></i>
                    </div>
                </div>

                <!-- Thông tin tài khoản -->
                <div class="th-panel">
                    <div class="th-panel-header">
                        <h3><i class="fas fa-id-card"></i> {{ ui('account.overview_info_title', 'Thông tin cá nhân & Doanh nghiệp') }}</h3>
                        <a href="{{ locale_url('/tai-khoan/thay-doi-thong-tin') }}" class="th-btn th-btn--outline th-btn--sm">
                            <i class="fas fa-pen"></i> {{ ui('account.edit_profile', 'Cập nhật thông tin') }}
                        </a>
                    </div>
                    <div class="th-panel-body">
                        <div class="th-info-grid">
                            <div>
                                <span class="th-info-label">{{ ui('account.full_name_label', 'Họ và tên') }}</span>
                                <span class="th-info-value">{{ $customer->display_name }}</span>
                            </div>
                            <div>
                                <span class="th-info-label">{{ ui('cart.phone_number', 'Số điện thoại') }}</span>
                                <span class="th-info-value">
                                    @if($customer->hasRealPhone())
                                        {{ $customer->phone_number }}
                                    @else
                                        {{ ui('account.not_updated', 'Chưa cập nhật') }}
                                        <a href="{{ locale_url('/tai-khoan/thay-doi-thong-tin') }}" class="ml-1" style="font-size: 12px; font-weight: 600; color: #0159a0;">({{ ui('account.link_phone_now', 'Cập nhật ngay') }})</a>
                                    @endif
                                </span>
                            </div>
                            <div>
                                <span class="th-info-label">{{ ui('account.email_label', 'Email') }}</span>
                                <span class="th-info-value">{{ $customer->email ?: ui('account.not_updated', 'Chưa cập nhật') }}</span>
                            </div>
                            <div>
                                <span class="th-info-label">{{ ui('account.gender_label', 'Giới tính') }}</span>
                                <span class="th-info-value">
                                    @if($customer->gender === 1)
                                        {{ ui('account.gender_male', 'Nam') }}
                                    @elseif($customer->gender === 0)
                                        {{ ui('account.gender_female', 'Nữ') }}
                                    @else
                                        {{ ui('account.not_updated', 'Chưa cập nhật') }}
                                    @endif
                                </span>
                            </div>
                            @if(!empty($customer->company) || !empty($customer->masothue))
                                <div>
                                    <span class="th-info-label">{{ ui('account.company_name_label', 'Công ty') }}</span>
                                    <span class="th-info-value">{{ $customer->company ?: '—' }}</span>
                                </div>
                                <div>
                                    <span class="th-info-label">{{ ui('account.tax_id_label', 'Mã số thuế') }}</span>
                                    <span class="th-info-value">{{ $customer->masothue ?: '—' }}</span>
                                </div>
                            @endif
                            <div class="th-info-full">
                                <span class="th-info-label">{{ ui('account.shipping_address_label', 'Địa chỉ giao nhận') }}</span>
                                <span class="th-info-value">
                                    @php
                                        $fullAddress = collect([$customer->address, $customer->ward, $customer->district, $customer->city])
                                            ->filter()
                                            ->implode(', ');
                                    @endphp
                                    {{ $fullAddress ?: ui('account.no_address', 'Chưa cập nhật địa chỉ') }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Đơn hàng gần đây -->
                <div class="th-panel">
                    <div class="th-panel-header">
                        <h3><i class="fas fa-history"></i> {{ ui('account.recent_orders', 'Đơn hàng gần đây') }}</h3>
                        <a href="{{ locale_url('/tai-khoan/lich-su-mua-hang') }}" class="th-btn th-btn--outline th-btn--sm">
                            {{ ui('common.view_all', 'Xem tất cả') }} <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                    <div class="th-panel-body">
                        @if($latestOrders->count() > 0)
                            @php
                                $isEnAccount = (function_exists('current_locale') && current_locale() === 'en');
                                $thDateLabel = rtrim((string) ui('cart.order_date_label', 'Ngày đặt'), ": \t\n\r\0\x0B");
                                $thTotalLabel = rtrim((string) ui('cart.grand_total_label', 'Thành tiền'), ": \t\n\r\0\x0B");
                                $thStatusLabel = rtrim((string) ui('cart.status_prefix', 'Trạng thái'), ": \t\n\r\0\x0B");
                            @endphp
                            <!-- Desktop table -->
                            <div class="th-table-responsive d-none d-md-block">
                                <table class="th-table">
                                    <thead>
                                        <tr>
                                            <th class="th-col-id">{{ ui('account.order_id_label', 'Mã đơn') }}</th>
                                            <th class="th-col-date">{{ $thDateLabel }}</th>
                                            <th class="th-col-product">{{ ui('cart.ordered_items', 'Sản phẩm') }}</th>
                                            <th class="th-col-total">{{ $thTotalLabel }}</th>
                                            <th class="th-col-status">{{ $thStatusLabel }}</th>
                                            <th class="th-col-actions text-right">{{ $isEnAccount ? 'Actions' : 'Thao tác' }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($latestOrders as $order)
                                            @php
                                                $meta = $order->statusMeta();
                                                $firstItem = $order->items->first();
                                                $canCancel = $order->canBeCanceledByCustomer();
                                                $cancelUrl = $isEnAccount
                                                    ? route('localized.user.cancel_order', ['locale' => current_locale(), 'id' => $order->id])
                                                    : route('auth.user.cancel_order', ['id' => $order->id]);
                                            @endphp
                                            <tr>
                                                <td class="th-col-id"><strong class="th-text-sky">#{{ $order->id }}</strong></td>
                                                <td class="th-col-date">
                                                    @if($order->created_at)
                                                        <span class="th-date-main">{{ $order->created_at->format('d/m/Y') }}</span>
                                                        <span class="th-date-time">{{ $order->created_at->format('H:i') }}</span>
                                                    @else
                                                        —
                                                    @endif
                                                </td>
                                                <td class="th-col-product">
                                                    <div class="th-table-item-preview">
                                                        <span>{{ $firstItem ? \Illuminate\Support\Str::limit($firstItem->product_name, 42) : ui('account.items_count', ':count sản phẩm', ['count' => $order->items->count()]) }}</span>
                                                        @if($order->items->count() > 1)
                                                            <small>+{{ $order->items->count() - 1 }}</small>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td class="th-col-total"><strong>{{ number_format((float) $order->final_amount, 0, ',', '.') }}{{ ui('common.currency_unit', '₫') }}</strong></td>
                                                <td class="th-col-status">
                                                    <span class="th-tag {{ $meta['tag_class'] }}">{{ $meta['label'] }}</span>
                                                </td>
                                                <td class="th-col-actions text-right">
                                                    <div class="th-table-actions">
                                                        <a href="{{ locale_url('/tai-khoan/chi-tiet-don-hang/' . $order->id) }}" class="th-btn th-btn--outline th-btn--sm">
                                                            {{ ui('common.view_details', 'Chi tiết') }}
                                                        </a>
                                                        @if($canCancel)
                                                            <button type="button"
                                                                class="th-btn th-btn--danger-outline th-btn--sm js-open-cancel-order"
                                                                data-order-id="{{ $order->id }}"
                                                                data-cancel-url="{{ $cancelUrl }}">
                                                                {{ $isEnAccount ? 'Cancel' : 'Hủy đơn' }}
                                                            </button>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <!-- Mobile cards -->
                            <div class="th-mob-order-list d-md-none">
                                @foreach($latestOrders as $order)
                                    @php
                                        $meta = $order->statusMeta();
                                        $firstItem = $order->items->first();
                                        $canCancel = $order->canBeCanceledByCustomer();
                                        $cancelUrl = $isEnAccount
                                            ? route('localized.user.cancel_order', ['locale' => current_locale(), 'id' => $order->id])
                                            : route('auth.user.cancel_order', ['id' => $order->id]);
                                    @endphp
                                    <div class="th-mob-order-card">
                                        <div class="th-mob-order-top">
                                            <a href="{{ locale_url('/tai-khoan/chi-tiet-don-hang/' . $order->id) }}" class="th-text-sky font-weight-bold text-decoration-none">#{{ $order->id }}</a>
                                            <span class="th-tag {{ $meta['tag_class'] }}">{{ $meta['label'] }}</span>
                                        </div>
                                        <a href="{{ locale_url('/tai-khoan/chi-tiet-don-hang/' . $order->id) }}" class="th-mob-order-name d-block text-decoration-none">
                                            {{ $firstItem ? $firstItem->product_name : ui('account.items_count', ':count sản phẩm', ['count' => $order->items->count()]) }}
                                            @if($order->items->count() > 1)
                                                <small class="text-primary font-weight-bold">(+{{ $order->items->count() - 1 }})</small>
                                            @endif
                                        </a>
                                        <div class="th-mob-order-foot">
                                            <span><i class="far fa-clock"></i> {{ $order->created_at ? $order->created_at->format('d/m/Y H:i') : '' }}</span>
                                            <strong class="th-mob-order-price">{{ number_format((float) $order->final_amount, 0, ',', '.') }}{{ ui('common.currency_unit', '₫') }}</strong>
                                        </div>
                                        <div class="th-mob-order-actions">
                                            <a href="{{ locale_url('/tai-khoan/chi-tiet-don-hang/' . $order->id) }}" class="th-btn th-btn--outline th-btn--sm">
                                                {{ ui('common.view_details', 'Chi tiết') }}
                                            </a>
                                            @if($canCancel)
                                                <button type="button"
                                                    class="th-btn th-btn--danger-outline th-btn--sm js-open-cancel-order"
                                                    data-order-id="{{ $order->id }}"
                                                    data-cancel-url="{{ $cancelUrl }}">
                                                    <i class="fas fa-times-circle"></i> {{ $isEnAccount ? 'Cancel' : 'Hủy đơn' }}
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="th-empty">
                                <i class="fas fa-box-open"></i>
                                <h4>{{ ui('account.empty_orders_title', 'Bạn chưa có đơn hàng nào') }}</h4>
                                <p>{{ ui('account.empty_orders_desc', 'Hãy khám phá hàng trăm mẫu laptop, PC chính hãng tại Thanh Hương Technology!') }}</p>
                                <a href="{{ locale_url('/') }}" class="th-btn th-btn--primary">{{ ui('cart.continue_shopping', 'Tiếp tục mua sắm') }}</a>
                            </div>
                        @endif
                    </div>
                </div>

                @php
                    $b2bPreviewList = isset($latestB2bContacts) ? $latestB2bContacts : collect();
                    $isEnDashB2b = (function_exists('current_locale') && current_locale() === 'en');
                @endphp
                <div class="th-panel">
                    <div class="th-panel-header">
                        <h3><i class="fas fa-building"></i> {{ $isEnDashB2b ? 'Recent B2B Quote Requests' : 'Lịch sử liên hệ Doanh nghiệp (B2B)' }}</h3>
                        <a href="{{ locale_url('/tai-khoan/lien-he-b2b') }}" class="th-btn th-btn--outline th-btn--sm">
                            {{ ui('common.view_all', 'Quản lý & chỉnh sửa') }} <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                    <div class="th-panel-body">
                        @if($b2bPreviewList->count() > 0)
                            <div class="th-b2b-dash-list">
                                @foreach($b2bPreviewList as $b2bRow)
                                    @php
                                        $b2bMeta = $b2bRow->statusMeta($isEnDashB2b);
                                        $b2bProds = $b2bRow->parsed_products;
                                    @endphp
                                    <div class="th-b2b-dash-item">
                                        <div class="th-b2b-dash-main">
                                            <div class="th-b2b-dash-top">
                                                <strong class="th-text-sky">#B2B-{{ $b2bRow->id }}</strong>
                                                <span class="th-tag {{ $b2bMeta['tag_class'] }}">{{ $b2bMeta['label'] }}</span>
                                                @if($b2bRow->canBeEditedByCustomer())
                                                    <span class="th-b2b-edit-pill">{{ $b2bRow->editDeadlineText($isEnDashB2b) }}</span>
                                                @endif
                                            </div>
                                            <div class="th-b2b-dash-meta">
                                                <span><i class="far fa-clock"></i> {{ $b2bRow->created_at ? $b2bRow->created_at->format('d/m/Y H:i') : '' }}</span>
                                                @if(!empty($b2bRow->company))
                                                    <span><i class="far fa-building"></i> {{ $b2bRow->company }}</span>
                                                @endif
                                                <span><i class="fas fa-boxes"></i> {{ count($b2bProds) > 0 ? (count($b2bProds) . ($isEnDashB2b ? ' item(s)' : ' sản phẩm')) : ($isEnDashB2b ? 'General inquiry' : 'Tư vấn chung') }}</span>
                                            </div>
                                        </div>
                                        <a href="{{ locale_url('/tai-khoan/lien-he-b2b') }}" class="th-btn th-btn--outline th-btn--sm">
                                            {{ $b2bRow->canBeEditedByCustomer() ? ($isEnDashB2b ? 'View / Edit' : 'Xem / Sửa') : ($isEnDashB2b ? 'Details' : 'Xem chi tiết') }}
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
                                <p class="mb-0 text-muted" style="font-size: 13.5px;">
                                    {{ $isEnDashB2b
                                        ? 'You have no B2B quote requests yet. Submit a quote request anytime for dedicated corporate pricing.'
                                        : 'Bạn chưa có yêu cầu báo giá doanh nghiệp nào. Hệ thống lưu lại toàn bộ yêu cầu B2B để bạn theo dõi và chỉnh sửa trong 24 giờ.' }}
                                </p>
                                <a href="{{ locale_url('/ban-hang-doanh-nghiep') }}" class="th-btn th-btn--outline th-btn--sm">
                                    <i class="fas fa-paper-plane"></i> {{ $isEnDashB2b ? 'Request B2B Quote' : 'Gửi yêu cầu B2B' }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
@include('auth.user._cancel_order_modal')
@stop
