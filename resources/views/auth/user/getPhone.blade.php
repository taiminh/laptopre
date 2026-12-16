@extends('templates.laptop.master')

@section('meta_robots')
    <meta name="robots" content="noindex, nofollow">
@stop

@section('header')
    <title>{{ ui('header.order_history', 'Tra cứu đơn hàng') }} - Thanh Hương Technology</title>
    <meta name="description" content="{{ ui('cart.order_history_meta_desc', 'Tra cứu lịch sử đơn hàng và bảo hành điện tử theo tài khoản hoặc số điện thoại tại Thanh Hương Technology.') }}">
    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/user.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/order-history.css') }}">
@stop

@section('content')

@if(session()->has('current_customer_id') && isset($customer))
<main class="th-user-wrapper">
    <div class="container">
        <nav class="breadcrumb mb-2" aria-label="breadcrumb">
            <a href="{{ locale_url('/') }}">{{ ui('common.home', 'Trang chủ') }}</a>
            <span class="separator">›</span>
            <a href="{{ locale_url('/tai-khoan') }}">{{ ui('header.my_account', 'Tài khoản của tôi') }}</a>
            <span class="separator">›</span>
            <span class="unactive">{{ ui('header.my_orders', 'Đơn hàng của tôi') }}</span>
        </nav>

        <div class="th-user-header">
            <h1 class="th-user-h1">{{ ui('header.my_orders', 'Đơn hàng của tôi') }}</h1>
            <p class="th-user-sub">{{ ui('cart.orders_of', 'Đơn hàng của:') }} <strong>{{ $customer->display_name }}</strong> ({{ $stats['total'] ?? $orders->count() }})</p>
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

        @if($customer)
            @include('auth.user._missing_phone_alert', ['customer' => $customer, 'active' => 'orders'])
        @endif

        <div class="th-user-layout">
            @include('auth.user._sidebar', ['customer' => $customer, 'stats' => $stats ?? [], 'active' => 'orders'])

            <div class="th-user-main">
                @if(isset($orders) && $orders->count() > 0)
                    @php
                        $cAll = $orders->count();
                        $cNew = $orders->where('status', 0)->count();
                        $cProc = $orders->whereIn('status', [1, 2])->count();
                        $cDone = $orders->where('status', 3)->count();
                        $cCanc = $orders->where('status', 4)->count();
                    @endphp

                    <!-- Thanh lọc trạng thái & tìm kiếm -->
                    <div class="th-filter-toolbar">
                        <div class="th-filter-pills" id="orderFilterTabs">
                            <button type="button" class="th-filter-pill is-active" data-filter="all">
                                {{ ui('account.all_orders', 'Tất cả đơn') }} <span>{{ $cAll }}</span>
                            </button>
                            <button type="button" class="th-filter-pill" data-filter="new">
                                {{ ui('account.filter_new', 'Mới đặt') }} <span>{{ $cNew }}</span>
                            </button>
                            <button type="button" class="th-filter-pill" data-filter="processing">
                                {{ ui('account.filter_processing', 'Đang xử lý') }} <span>{{ $cProc }}</span>
                            </button>
                            <button type="button" class="th-filter-pill" data-filter="completed">
                                {{ ui('account.filter_completed', 'Hoàn thành') }} <span>{{ $cDone }}</span>
                            </button>
                            <button type="button" class="th-filter-pill" data-filter="canceled">
                                {{ ui('account.filter_canceled', 'Đã hủy') }} <span>{{ $cCanc }}</span>
                            </button>
                        </div>

                        <div class="th-order-search-wrap">
                            <i class="fas fa-search"></i>
                            <input type="text" id="orderSearchInput" class="th-order-search-input" placeholder="{{ ui('account.order_search_placeholder', 'Tìm theo #mã đơn hoặc tên sản phẩm...') }}">
                        </div>
                    </div>

                    <div id="orderCardList">
                        @foreach($orders as $order)
                            @php
                                $meta = $order->statusMeta();
                                $filterGroup = $order->status == 0 ? 'new' : (in_array((int)$order->status, [1, 2], true) ? 'processing' : ($order->status == 3 ? 'completed' : 'canceled'));
                                $searchNames = $order->items->pluck('product_name')->implode(' ');
                            @endphp
                            <div class="th-order-card js-order-card" data-status-group="{{ $filterGroup }}" data-search="{{ mb_strtolower('#' . $order->id . ' ' . $order->id . ' ' . $searchNames, 'UTF-8') }}">
                                <div class="th-order-header">
                                    <div>
                                        <span class="th-order-id">{{ ui('cart.order_code', 'Đơn hàng') }} #{{ $order->id }}</span>
                                        <span class="th-order-time"><i class="far fa-clock"></i> {{ $order->created_at ? $order->created_at->format('d/m/Y H:i') : '—' }}</span>
                                    </div>
                                    <div>
                                        <span class="status-badge {{ $meta['badge_class'] }}">
                                            <i class="fas {{ $meta['icon'] }}"></i> {{ $meta['label'] }}
                                        </span>
                                    </div>
                                </div>

                                @if((int) $order->status !== 4)
                                    @php $step = (int) $meta['step']; @endphp
                                    <div class="th-tracker">
                                        <div class="th-tracker-step {{ $step >= 1 ? 'is-done' : '' }} {{ $step === 1 ? 'is-current' : '' }}">
                                            <span class="th-tracker-dot"><i class="fas fa-receipt"></i></span>
                                            <span class="th-tracker-label">{{ ui('account.step_1_new', 'Đặt hàng') }}</span>
                                        </div>
                                        <div class="th-tracker-step {{ $step >= 2 ? 'is-done' : '' }} {{ $step === 2 ? 'is-current' : '' }}">
                                            <span class="th-tracker-dot"><i class="fas fa-check"></i></span>
                                            <span class="th-tracker-label">{{ ui('account.step_2_confirmed', 'Đã xác nhận') }}</span>
                                        </div>
                                        <div class="th-tracker-step {{ $step >= 3 ? 'is-done' : '' }} {{ $step === 3 ? 'is-current' : '' }}">
                                            <span class="th-tracker-dot"><i class="fas fa-shipping-fast"></i></span>
                                            <span class="th-tracker-label">{{ ui('account.step_3_shipping', 'Đang giao hàng') }}</span>
                                        </div>
                                        <div class="th-tracker-step {{ $step >= 4 ? 'is-done is-current' : '' }}">
                                            <span class="th-tracker-dot"><i class="fas fa-check-double"></i></span>
                                            <span class="th-tracker-label">{{ ui('account.step_4_completed', 'Hoàn thành') }}</span>
                                        </div>
                                    </div>
                                @endif

                                <div class="th-order-body">
                                    @foreach($order->items as $item)
                                        @php
                                            $product = $item->resolvedProduct();
                                            $img = ($product && $product->picture) ? '/upload/' . ltrim($product->picture, '/') : '/templates/laptopre/assets/images/logo-thanh-huong-xanh-new.webp';
                                            $slug = $product ? $product->slug : '';
                                            $type = ($product && $product->type) ? $product->type : 'laptop';
                                            $productUrl = $slug ? locale_url('/' . $type . '/' . $slug) : null;
                                            $lineTotal = ((float) $item->price) * max(1, (int) $item->qty);
                                        @endphp
                                        <div class="th-order-item">
                                            @if($productUrl)
                                                <a href="{{ $productUrl }}">
                                                    <img src="{{ $img }}" alt="{{ $item->product_name }}" class="th-order-img" loading="lazy">
                                                </a>
                                            @else
                                                <img src="{{ $img }}" alt="{{ $item->product_name }}" class="th-order-img" loading="lazy">
                                            @endif

                                            <div class="th-order-info">
                                                @if($productUrl)
                                                    <a href="{{ $productUrl }}" class="th-order-name">
                                                        {{ $item->product_name }}
                                                        @if($item->is_combo) <span class="badge-combo">{{ ui('cart.combo_tag', 'Mua kèm') }}</span> @endif
                                                    </a>
                                                @else
                                                    <span class="th-order-name">
                                                        {{ $item->product_name }}
                                                        @if($item->is_combo) <span class="badge-combo">{{ ui('cart.combo_tag', 'Mua kèm') }}</span> @endif
                                                    </span>
                                                @endif
                                                <span class="th-order-qty">{{ ui('cart.quantity', 'Số lượng') }}: x{{ $item->qty }}</span>
                                            </div>
                                            <div class="th-order-price-col">
                                                <div class="th-order-price">{{ number_format($lineTotal, 0, ',', '.') }}{{ ui('common.currency_unit', '₫') }}</div>
                                                @if((int)$item->qty > 1)
                                                    <div class="th-order-unit-price">{{ number_format((float)$item->price, 0, ',', '.') }}{{ ui('common.currency_unit', '₫') }} / 1</div>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="th-order-footer">
                                    @php
                                        $isEnHistory = (function_exists('current_locale') && current_locale() === 'en');
                                        $cancelOrderUrl = $isEnHistory
                                            ? route('localized.user.cancel_order', ['locale' => current_locale(), 'id' => $order->id])
                                            : route('auth.user.cancel_order', ['id' => $order->id]);
                                    @endphp
                                    <div class="th-order-actions">
                                        <a href="{{ locale_url('/tai-khoan/chi-tiet-don-hang/' . $order->id) }}" class="th-btn th-btn--primary th-btn--sm">
                                            <i class="fas fa-eye"></i> {{ ui('common.view_details', 'Xem chi tiết') }}
                                        </a>
                                        @if($order->canBeCanceledByCustomer())
                                            <button type="button"
                                                class="th-btn th-btn--danger-outline th-btn--sm js-open-cancel-order"
                                                data-order-id="{{ $order->id }}"
                                                data-cancel-url="{{ $cancelOrderUrl }}">
                                                <i class="fas fa-times-circle"></i> {{ $isEnHistory ? 'Cancel Order' : 'Hủy đơn' }}
                                            </button>
                                        @endif
                                        <a href="https://zalo.me/1414521354870825817" target="_blank" rel="nofollow noopener" class="th-btn th-btn--outline th-btn--sm">
                                            <i class="fas fa-headset"></i> {{ ui('cart.hotline_support', 'Hỗ trợ') }}
                                        </a>
                                    </div>

                                    <div class="th-order-totals">
                                        @if($order->discount_amount > 0)
                                            <span class="th-order-discount">{{ ui('cart.discount_label', 'Giảm giá:') }} -{{ number_format((float) $order->discount_amount, 0, ',', '.') }}{{ ui('common.currency_unit', '₫') }}</span>
                                        @endif
                                        <div class="th-order-total-label">
                                            {{ ui('cart.grand_total_label', 'Thành tiền:') }} <span class="th-order-total-price">{{ number_format((float) $order->final_amount, 0, ',', '.') }}{{ ui('common.currency_unit', '₫') }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div id="orderFilterEmpty" class="th-empty-order" style="display: none;">
                        <i class="fas fa-search fa-3x text-muted mb-3"></i>
                        <h4>{{ ui('common.no_results', 'Không tìm thấy kết quả phù hợp.') }}</h4>
                        <p>{{ ui('account.empty_filter_desc', 'Không có đơn hàng nào khớp với bộ lọc hiện tại.') }}</p>
                    </div>
                @else
                    <div class="th-empty-order">
                        <img src="/templates/laptopre/assets/images/empty-cart.png" alt="Empty" loading="lazy">
                        <h4>{{ ui('account.empty_orders_title', 'Bạn chưa có đơn hàng nào') }}</h4>
                        <p>{{ ui('account.empty_orders_desc', 'Hãy khám phá hàng trăm mẫu laptop, PC chính hãng tại Thanh Hương Technology ngay hôm nay!') }}</p>
                        <a href="{{ locale_url('/') }}" class="th-btn th-btn--primary">{{ ui('cart.continue_shopping', 'Tiếp tục mua sắm') }}</a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</main>
@else
<main class="th-history-wrap">
    <div class="container">
        <div class="th-guest-portal">
            <nav class="breadcrumb mb-2" aria-label="breadcrumb">
                <a href="{{ locale_url('/') }}">{{ ui('common.home', 'Trang chủ') }}</a>
                <span class="separator">›</span>
                <span class="unactive">{{ ui('header.order_history', 'Tra cứu đơn hàng') }}</span>
            </nav>

            <div class="th-guest-hero">
                <span class="th-guest-badge">{{ ui('account.guest_portal_badge', 'HỆ THỐNG TRA CỨU ĐƠN HÀNG') }}</span>
                <h1 class="th-guest-title">{{ ui('account.guest_portal_title', 'Tra cứu đơn hàng & Đăng nhập thành viên') }}</h1>
                <p class="th-guest-sub">{{ ui('account.guest_portal_desc', 'Kiểm tra trạng thái đơn hàng theo thời gian thực hoặc đăng nhập Zalo để quản lý toàn bộ đơn đã mua.') }}</p>
            </div>

            @if(session('error'))
                <div class="th-alert th-alert--danger">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif
            @if(session('success'))
                <div class="th-alert th-alert--success">
                    <i class="fas fa-check-circle"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <div class="th-portal-card">
                <div class="th-portal-tabs" id="portalTabs" role="tablist">
                    <button type="button" class="th-portal-tab is-active" data-portal-tab="quick" role="tab" aria-selected="true">
                        <i class="fas fa-search"></i> {{ ui('account.quick_track_tab', 'Tra cứu nhanh 1 đơn') }}
                    </button>
                    <button type="button" class="th-portal-tab" data-portal-tab="otp" role="tab" aria-selected="false">
                        <i class="fas fa-comment-dots"></i> {{ ui('account.zalo_login_tab', 'Đăng nhập Zalo') }}
                    </button>
                </div>

                <div class="th-portal-body">
                    <div id="portalAlert" class="th-auth-feedback" style="display: none;" role="alert"></div>

                    <!-- TAB 1: TRA CỨU NHANH BẰNG MÃ ĐƠN + SĐT -->
                    <div id="panel-quick-track">
                        <p class="th-portal-desc">{{ ui('account.guest_quick_desc', 'Nhập mã đơn hàng (ví dụ: 1024) và số điện thoại đặt hàng để kiểm tra tiến độ giao hàng ngay.') }}</p>

                        <form id="quickTrackForm" novalidate>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="th-portal-field">
                                        <label for="qt_order_id">{{ ui('account.order_id_label', 'Mã đơn hàng') }} <span class="text-danger">*</span></label>
                                        <div class="th-portal-input-wrap">
                                            <i class="fas fa-hashtag"></i>
                                            <input type="text" id="qt_order_id" class="th-input-custom" placeholder="{{ ui('account.order_id_placeholder', 'Ví dụ: 1258 hoặc #1258') }}" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="th-portal-field">
                                        <label for="qt_phone">{{ ui('cart.phone_number', 'Số điện thoại') }} <span class="text-danger">*</span></label>
                                        <div class="th-portal-input-wrap">
                                            <i class="fas fa-phone-alt"></i>
                                            <input type="tel" id="qt_phone" class="th-input-custom" placeholder="{{ ui('cart.phone_example', 'Ví dụ: 0912345678') }}" inputmode="tel" maxlength="15" required>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" id="btn-quick-track" class="btn-submit-history">
                                <i class="fas fa-search"></i> {{ ui('account.quick_track_btn', 'Kiểm tra đơn hàng') }}
                            </button>
                        </form>

                        <!-- KẾT QUẢ TRA CỨU NHANH -->
                        <div id="quickTrackResult" class="mt-4" style="display: none;"></div>
                    </div>

                    <!-- TAB 2: ĐĂNG NHẬP 1 CHẠM BẰNG ZALO OAUTH v4 (KHÔNG CẦN OTP) -->
                    <div id="panel-portal-otp" style="display: none;">
                        <p class="th-portal-desc">{{ ui('account.guest_login_zalo_hint', 'Đăng nhập nhanh chỉ với 1 chạm bằng tài khoản Zalo chính chủ (không cần mật khẩu hay mã xác thực OTP) để quản lý toàn bộ lịch sử đơn hàng & bảo hành.') }}</p>

                        <a href="{{ route('redirectToZalo', ['locale' => current_locale(), 'next' => 'orders']) }}" id="btn-portal-zalo-oauth" class="btn-submit-history is-zalo" style="text-decoration: none; color: #ffffff;">
                            <i class="fas fa-comment-dots"></i> {{ ui('header.auth_continue_zalo', 'Tiếp tục bằng Zalo') }}
                        </a>
                    </div>
                </div>
            </div>

            <div class="th-feature-grid">
                <div class="th-feature-box">
                    <div class="th-feature-ico"><i class="fas fa-shipping-fast"></i></div>
                    <div>
                        <strong>{{ ui('account.feature_card_1_title', 'Theo dõi tiến trình minh bạch') }}</strong>
                        <p>{{ ui('account.feature_card_1_desc', 'Xem tiến độ xác nhận, giao hàng và hóa đơn điện tử theo thời gian thực.') }}</p>
                    </div>
                </div>
                <div class="th-feature-box">
                    <div class="th-feature-ico"><i class="fas fa-shield-alt"></i></div>
                    <div>
                        <strong>{{ ui('account.feature_card_2_title', 'Đăng nhập Zalo chính chủ 1 chạm') }}</strong>
                        <p>{{ ui('account.feature_card_2_desc', 'Xác thực OAuth v4 an toàn qua tài khoản Zalo không cần OTP hoặc tra cứu nhanh theo Mã đơn.') }}</p>
                    </div>
                </div>
                <div class="th-feature-box">
                    <div class="th-feature-ico"><i class="fas fa-headset"></i></div>
                    <div>
                        <strong>{{ ui('account.feature_card_3_title', 'Hỗ trợ VIP & B2B nhanh chóng') }}</strong>
                        <p>{{ ui('account.feature_card_3_desc', 'Lưu thông tin doanh nghiệp VAT, địa chỉ giao hàng và hỗ trợ kỹ thuật nhanh.') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
@endif

@stop

@section('footer')
<script>
(function() {
    var locale = @json(current_locale());
    function getCsrf() {
        var m = document.querySelector('meta[name="csrf-token"]');
        return (m && m.getAttribute('content')) || @json(csrf_token());
    }

    function postFormJson(url, payload, onDone, onFail) {
        var fd = new URLSearchParams();
        fd.append('_token', getCsrf());
        Object.keys(payload || {}).forEach(function(k) {
            fd.append(k, payload[k] == null ? '' : String(payload[k]));
        });
        fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                'X-CSRF-TOKEN': getCsrf(),
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: fd.toString()
        }).then(function(resp) {
            return resp.text().then(function(txt) {
                var data = {};
                try { data = JSON.parse(txt); } catch (e) {}
                if (!resp.ok) {
                    onFail(resp.status, data);
                } else {
                    onDone(data);
                }
            });
        }).catch(function() {
            onFail(0, {});
        });
    }

    // === 1. LOGGED-IN ORDER FILTERS & SEARCH ===
    var cards = document.querySelectorAll('.js-order-card');
    var activeFilter = 'all';
    var searchInput = document.getElementById('orderSearchInput');
    var emptyNotice = document.getElementById('orderFilterEmpty');

    function applyOrderFilters() {
        if (!cards.length) return;
        var q = searchInput ? searchInput.value.trim().toLowerCase() : '';
        var visible = 0;
        cards.forEach(function(card) {
            var group = card.getAttribute('data-status-group') || '';
            var hay = card.getAttribute('data-search') || '';
            var matchStatus = (activeFilter === 'all' || group === activeFilter);
            var matchSearch = (!q || hay.indexOf(q) !== -1);
            var show = matchStatus && matchSearch;
            card.style.display = show ? '' : 'none';
            if (show) visible++;
        });
        if (emptyNotice) {
            emptyNotice.style.display = visible === 0 ? 'block' : 'none';
        }
    }

    document.querySelectorAll('#orderFilterTabs .th-filter-pill').forEach(function(pill) {
        pill.addEventListener('click', function() {
            document.querySelectorAll('#orderFilterTabs .th-filter-pill').forEach(function(p) {
                p.classList.remove('is-active');
            });
            this.classList.add('is-active');
            activeFilter = this.getAttribute('data-filter') || 'all';
            applyOrderFilters();
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', applyOrderFilters);
    }

    // === 2. GUEST PORTAL (QUICK TRACK & ZALO OTP) ===
    var portalAlert = document.getElementById('portalAlert');
    function showPortalAlert(msg, type) {
        if (!portalAlert) return;
        var icon = type === 'success' ? 'fa-check-circle' : (type === 'warning' ? 'fa-exclamation-triangle' : 'fa-exclamation-circle');
        portalAlert.className = 'th-auth-feedback is-' + (type || 'error');
        portalAlert.innerHTML = '<i class="fas ' + icon + '"></i><span></span>';
        portalAlert.querySelector('span').textContent = msg;
        portalAlert.style.display = 'flex';
    }
    function clearPortalAlert() {
        if (portalAlert) {
            portalAlert.style.display = 'none';
            portalAlert.innerHTML = '';
        }
    }

    function switchPortalTab(tab, prefillPhone) {
        clearPortalAlert();
        document.querySelectorAll('#portalTabs .th-portal-tab').forEach(function(btn) {
            var match = btn.getAttribute('data-portal-tab') === tab;
            btn.classList.toggle('is-active', match);
            btn.setAttribute('aria-selected', match ? 'true' : 'false');
        });
        var pQuick = document.getElementById('panel-quick-track');
        var pOtp = document.getElementById('panel-portal-otp');
        if (pQuick && pOtp) {
            pQuick.style.display = tab === 'quick' ? 'block' : 'none';
            pOtp.style.display = tab === 'otp' ? 'block' : 'none';
        }
        if (prefillPhone && document.getElementById('portal_phone')) {
            document.getElementById('portal_phone').value = prefillPhone;
        }
    }

    document.querySelectorAll('#portalTabs .th-portal-tab').forEach(function(btn) {
        btn.addEventListener('click', function() {
            switchPortalTab(this.getAttribute('data-portal-tab'));
        });
    });

    var I18N = {
        quickChecking: @json(ui('account.quick_track_checking', 'Đang tra cứu...')),
        quickResultTitle: @json(ui('account.quick_track_result_title', 'Kết quả tra cứu đơn hàng')),
        orderLabel: @json(ui('cart.order_code', 'Đơn hàng')),
        recipientLabel: @json(ui('cart.recipient_label', 'Người nhận:')),
        phoneLabel: @json(ui('cart.phone_label', 'Số điện thoại:')),
        deliveryLabel: @json(ui('cart.delivery_type_label', 'Hình thức:')),
        addressLabel: @json(ui('account.shipping_address_label', 'Địa chỉ giao nhận:')),
        paymentLabel: @json(ui('cart.method_label', 'Phương thức:')),
        discountLabel: @json(ui('cart.discount_label', 'Giảm giá:')),
        totalLabel: @json(ui('cart.grand_total_label', 'Thành tiền:')),
        maskedNote: @json(ui('account.masked_security_note_zalo', 'Để bảo vệ thông tin cá nhân, một phần tên và địa chỉ được ẩn. Vui lòng đăng nhập Zalo để xem đầy đủ.')),
        loginFullCta: @json(ui('account.login_full_history_zalo_cta', 'Đăng nhập Zalo để xem chi tiết đầy đủ')),
        canceledTitle: @json(ui('account.canceled_banner_title', 'Đơn hàng đã hủy')),
        step1: @json(ui('account.step_1_new', 'Đặt hàng')),
        step2: @json(ui('account.step_2_confirmed', 'Đã xác nhận')),
        step3: @json(ui('account.step_3_shipping', 'Đang giao hàng')),
        step4: @json(ui('account.step_4_completed', 'Hoàn thành')),
        invalidQuick: @json(current_locale() === 'en' ? 'Please enter both Order ID and phone number.' : 'Vui lòng nhập đầy đủ Mã đơn hàng và Số điện thoại.'),
        invalidPhone: @json(ui('header.auth_invalid_phone', 'Vui lòng nhập đúng số điện thoại')),
        invalidOtp: @json(ui('header.auth_invalid_otp', 'Vui lòng nhập đủ 6 số OTP')),
        sending: @json(ui('header.auth_sending', 'Đang gửi...')),
        verifying: @json(ui('header.auth_verifying', 'Đang xác thực...')),
        errorGeneric: @json(ui('common.error_try_again', 'Có lỗi xảy ra, vui lòng thử lại sau!')),
        tooMany: @json(current_locale() === 'en' ? 'Too many requests. Please wait a moment and try again.' : 'Bạn thao tác quá nhanh, vui lòng thử lại sau ít phút.'),
        sessionExpired: @json(current_locale() === 'en' ? 'Your session expired. Please refresh the page and try again.' : 'Phiên làm việc hết hạn. Vui lòng tải lại trang và thử lại.'),
        resendLabel: @json(ui('account.resend_otp', 'Gửi lại mã OTP')),
        resendWaitTpl: @json(ui('account.resend_otp_wait', 'Gửi lại sau :s giây')),
        qtyPrefix: @json(ui('cart.quantity', 'Số lượng'))
    };

    function escapeHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    var quickForm = document.getElementById('quickTrackForm');
    if (quickForm) {
        quickForm.addEventListener('submit', function(e) {
            e.preventDefault();
            var orderId = (document.getElementById('qt_order_id').value || '').trim();
            var phone = (document.getElementById('qt_phone').value || '').trim();
            var btn = document.getElementById('btn-quick-track');
            var origHtml = btn.innerHTML;
            var resBox = document.getElementById('quickTrackResult');

            if (!orderId.replace(/\D/g, '') || phone.replace(/\D/g, '').length < 9) {
                showPortalAlert(I18N.invalidQuick, 'error');
                return;
            }
            clearPortalAlert();
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ' + I18N.quickChecking;

            postFormJson('{{ route("ajax.track_order_quick") }}', { order_id: orderId, phone: phone, locale: locale }, function(res) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
                if (!res.success || !res.order) {
                    resBox.style.display = 'none';
                    resBox.innerHTML = '';
                    showPortalAlert(res.message || I18N.errorGeneric, 'error');
                    return;
                }
                var o = res.order;
                var step = parseInt(o.status_meta.step, 10) || 1;
                var trackerHtml = '';
                if (o.status === 4) {
                    trackerHtml = '<div class="th-alert th-alert--danger m-3 mb-0"><i class="fas fa-times-circle"></i><span>' + escapeHtml(I18N.canceledTitle) + '</span></div>';
                } else {
                    var steps = [
                        { n: 1, icon: 'fa-receipt', label: I18N.step1 },
                        { n: 2, icon: 'fa-check', label: I18N.step2 },
                        { n: 3, icon: 'fa-shipping-fast', label: I18N.step3 },
                        { n: 4, icon: 'fa-check-double', label: I18N.step4 }
                    ];
                    trackerHtml = '<div class="th-tracker">';
                    steps.forEach(function(st) {
                        var cls = 'th-tracker-step';
                        if (step >= st.n) cls += ' is-done';
                        if (step === st.n) cls += ' is-current';
                        trackerHtml += '<div class="' + cls + '"><span class="th-tracker-dot"><i class="fas ' + st.icon + '"></i></span><span class="th-tracker-label">' + escapeHtml(st.label) + '</span></div>';
                    });
                    trackerHtml += '</div>';
                }

                var itemsHtml = '';
                (o.items || []).forEach(function(it) {
                    var nameTag = it.product_url
                        ? '<a href="' + escapeHtml(it.product_url) + '" class="th-order-name">' + escapeHtml(it.product_name) + '</a>'
                        : '<span class="th-order-name">' + escapeHtml(it.product_name) + '</span>';
                    itemsHtml += '<div class="th-order-item">' +
                        '<img src="' + escapeHtml(it.image_url) + '" alt="' + escapeHtml(it.product_name) + '" class="th-order-img">' +
                        '<div class="th-order-info">' + nameTag + '<span class="th-order-qty">' + escapeHtml(I18N.qtyPrefix) + ': x' + it.qty + '</span></div>' +
                        '<div class="th-order-price-col"><div class="th-order-price">' + escapeHtml(it.line_total) + '</div></div>' +
                    '</div>';
                });

                resBox.innerHTML = '' +
                    '<div class="th-order-card">' +
                        '<div class="th-order-header">' +
                            '<div><span class="th-order-id">' + escapeHtml(I18N.orderLabel) + ' #' + o.id + '</span><span class="th-order-time"><i class="far fa-clock"></i> ' + escapeHtml(o.created_at_fmt) + '</span></div>' +
                            '<div><span class="status-badge ' + escapeHtml(o.status_meta.badge_class) + '"><i class="fas ' + escapeHtml(o.status_meta.icon) + '"></i> ' + escapeHtml(o.status_meta.label) + '</span></div>' +
                        '</div>' +
                        trackerHtml +
                        '<div class="p-3 border-bottom" style="background:#f8fafc;">' +
                            '<div class="row">' +
                                '<div class="col-md-6 mb-2 mb-md-0">' +
                                    '<div class="th-detail-row"><i class="fas fa-user"></i><span>' + escapeHtml(I18N.recipientLabel) + ' <strong>' + escapeHtml(o.masked_name) + '</strong></span></div>' +
                                    '<div class="th-detail-row"><i class="fas fa-phone-alt"></i><span>' + escapeHtml(I18N.phoneLabel) + ' <strong>' + escapeHtml(o.masked_phone) + '</strong></span></div>' +
                                '</div>' +
                                '<div class="col-md-6">' +
                                    '<div class="th-detail-row"><i class="fas fa-truck"></i><span>' + escapeHtml(I18N.deliveryLabel) + ' <strong>' + escapeHtml(o.delivery_label) + '</strong></span></div>' +
                                    '<div class="th-detail-row"><i class="fas fa-map-marker-alt"></i><span>' + escapeHtml(I18N.addressLabel) + ' <strong>' + escapeHtml(o.masked_address) + '</strong></span></div>' +
                                    '<div class="th-detail-row"><i class="fas fa-credit-card"></i><span>' + escapeHtml(I18N.paymentLabel) + ' <strong>' + escapeHtml(o.payment_label) + '</strong></span></div>' +
                                '</div>' +
                            '</div>' +
                        '</div>' +
                        '<div class="th-order-body">' + itemsHtml + '</div>' +
                        '<div class="th-order-footer">' +
                            '<button type="button" class="th-btn th-btn--outline th-btn--sm" id="btn-qt-upgrade-otp"><i class="fas fa-shield-alt"></i> ' + escapeHtml(I18N.loginFullCta) + '</button>' +
                            '<div class="th-order-totals">' +
                                '<div class="th-order-total-label">' + escapeHtml(I18N.totalLabel) + '<span class="th-order-total-price">' + escapeHtml(o.final_fmt) + '</span></div>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                    '<p class="small text-muted mb-0"><i class="fas fa-lock mr-1"></i> ' + escapeHtml(I18N.maskedNote) + '</p>';
                resBox.style.display = 'block';

                var upBtn = document.getElementById('btn-qt-upgrade-otp');
                if (upBtn) {
                    upBtn.addEventListener('click', function() {
                        switchPortalTab('otp', phone);
                    });
                }
            }, function(status) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
                if (status === 429) showPortalAlert(I18N.tooMany, 'error');
                else if (status === 419) showPortalAlert(I18N.sessionExpired, 'error');
                else showPortalAlert(I18N.errorGeneric, 'error');
            });
        });
    }

    // Portal 1-click Zalo OAuth feedback
    var portalZaloBtn = document.getElementById('btn-portal-zalo-oauth');
    if (portalZaloBtn) {
        portalZaloBtn.addEventListener('click', function() {
            if (this.getAttribute('data-loading') === '1') return;
            this.setAttribute('data-loading', '1');
            this.style.pointerEvents = 'none';
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ' + (locale === 'en' ? 'Connecting to Zalo...' : 'Đang chuyển tới Zalo...');
        });
    }
})();
</script>
@include('auth.user._cancel_order_modal')
@stop
