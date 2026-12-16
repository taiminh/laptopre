@php
    $stats = $stats ?? (isset($customer) ? $customer->orderStats() : []);
    $orderTotalCount = (int) ($stats['total'] ?? 0);
    $b2bTotalCount = isset($b2bCount) ? (int) $b2bCount : (isset($customer) ? $customer->b2bContactsCount() : 0);
    $voucherAvailableCount = isset($voucherCount)
        ? (int) $voucherCount
        : (isset($customer) ? app(\App\Services\VoucherService::class)->countHeaderBadge($customer) : 0);
@endphp

<!-- Mobile horizontal nav pills -->
<nav class="th-user-mob-nav" aria-label="{{ ui('header.my_account', 'Tài khoản') }}">
    <a href="{{ locale_url('/tai-khoan') }}" class="{{ ($active ?? '') === 'dashboard' ? 'is-active' : '' }}">
        <i class="fas fa-th-large"></i> {{ ui('account.account_overview', 'Tổng quan') }}
    </a>
    <a href="{{ locale_url('/tai-khoan/voucher') }}" class="{{ ($active ?? '') === 'vouchers' ? 'is-active' : '' }}">
        <i class="fas fa-ticket-alt"></i> {{ ui('account.my_vouchers', 'Kho Voucher') }}
        @if(($voucherAvailableCount ?? 0) > 0)
            <span class="th-nav-pill">{{ $voucherAvailableCount }}</span>
        @endif
    </a>
    <a href="{{ locale_url('/tai-khoan/lich-su-mua-hang') }}" class="{{ ($active ?? '') === 'orders' ? 'is-active' : '' }}">
        <i class="fas fa-box-open"></i> {{ ui('header.my_orders', 'Đơn hàng của tôi') }}
        @if($orderTotalCount > 0)
            <span class="th-nav-pill">{{ $orderTotalCount }}</span>
        @endif
    </a>
    <a href="{{ locale_url('/tai-khoan/lien-he-b2b') }}" class="{{ ($active ?? '') === 'b2b' ? 'is-active' : '' }}">
        <i class="fas fa-building"></i> {{ ui('account.b2b_history_nav', 'Liên hệ B2B') }}
        @if($b2bTotalCount > 0)
            <span class="th-nav-pill">{{ $b2bTotalCount }}</span>
        @endif
    </a>
    <a href="{{ locale_url('/tai-khoan/thay-doi-thong-tin') }}" class="{{ ($active ?? '') === 'edit' ? 'is-active' : '' }}">
        <i class="fas fa-user-cog"></i> {{ ui('account.edit_profile', 'Cập nhật thông tin') }}
    </a>
    <a href="{{ locale_url('/dang-xuat') }}" class="is-logout">
        <i class="fas fa-sign-out-alt"></i> {{ ui('header.logout', 'Đăng xuất') }}
    </a>
</nav>

<aside class="th-user-sidebar">
    <div class="th-user-card">
        <div class="th-user-avatar">
            @if(!empty($customer->avatar_url))
                <img src="{{ $customer->avatar_url }}" alt="{{ $customer->display_name }}" loading="lazy">
            @else
                <i class="fas fa-user"></i>
            @endif
        </div>
        <div class="th-user-info">
            <strong>{{ $customer->display_name }}</strong>
            <small>
                @if(strpos((string) $customer->phone_number, 'ZALO_') === 0)
                    Zalo ID Verified
                @else
                    {{ $customer->phone_number }}
                @endif
            </small>
            @if(!empty($customer->email))
                <small class="th-user-email-sub">{{ $customer->email }}</small>
            @endif
            <span class="th-user-badge">
                <i class="fas fa-award"></i> {{ ui('account.account_badge', 'Thành viên Thanh Hương') }}
            </span>
        </div>
    </div>

    <nav class="th-user-nav" aria-label="{{ ui('header.my_account', 'Tài khoản') }}">
        <a href="{{ locale_url('/tai-khoan') }}" class="{{ ($active ?? '') === 'dashboard' ? 'is-active' : '' }}">
            <i class="fas fa-th-large"></i> <span>{{ ui('account.account_overview', 'Tổng quan tài khoản') }}</span>
        </a>
        <a href="{{ locale_url('/tai-khoan/voucher') }}" class="{{ ($active ?? '') === 'vouchers' ? 'is-active' : '' }}">
            <i class="fas fa-ticket-alt"></i> <span>{{ ui('account.my_vouchers', 'Kho Voucher của tôi') }}</span>
            @if(($voucherAvailableCount ?? 0) > 0)
                <span class="th-nav-pill ml-auto">{{ $voucherAvailableCount }}</span>
            @endif
        </a>
        <a href="{{ locale_url('/tai-khoan/lich-su-mua-hang') }}" class="{{ ($active ?? '') === 'orders' ? 'is-active' : '' }}">
            <i class="fas fa-box-open"></i> <span>{{ ui('header.my_orders', 'Đơn hàng của tôi') }}</span>
            @if($orderTotalCount > 0)
                <span class="th-nav-pill ml-auto">{{ $orderTotalCount }}</span>
            @endif
        </a>
        <a href="{{ locale_url('/tai-khoan/lien-he-b2b') }}" class="{{ ($active ?? '') === 'b2b' ? 'is-active' : '' }}">
            <i class="fas fa-building"></i> <span>{{ ui('account.b2b_history_nav', 'Liên hệ Doanh nghiệp (B2B)') }}</span>
            @if($b2bTotalCount > 0)
                <span class="th-nav-pill ml-auto">{{ $b2bTotalCount }}</span>
            @endif
        </a>
        <a href="{{ locale_url('/tai-khoan/thay-doi-thong-tin') }}" class="{{ ($active ?? '') === 'edit' ? 'is-active' : '' }}">
            <i class="fas fa-user-edit"></i> <span>{{ ui('account.edit_profile', 'Cập nhật thông tin') }}</span>
        </a>
        <a href="{{ locale_url('/dang-xuat') }}" class="th-user-logout">
            <i class="fas fa-sign-out-alt"></i> <span>{{ ui('header.logout', 'Đăng xuất') }}</span>
        </a>
    </nav>
</aside>
