@if(isset($customer) && !$customer->hasRealPhone())
    @php
        $isEnPhoneAlert = (function_exists('current_locale') && current_locale() === 'en');
        $isOnEditPage = (($active ?? '') === 'edit');
    @endphp
    <div class="th-alert th-alert--danger-urgent" role="alert">
        <div class="th-alert-urgent-content">
            <i class="fas fa-exclamation-triangle"></i>
            <div>
                <strong>
                    {{ $isEnPhoneAlert
                        ? 'Action Required: Please add your phone number immediately!'
                        : 'Cảnh báo: Tài khoản của bạn chưa có số điện thoại!' }}
                </strong>
                <span>
                    {{ $isEnPhoneAlert
                        ? 'Please update your phone number right away so our team can confirm orders, deliver faster, and sync your order & B2B quote history.'
                        : 'Vui lòng cập nhật số điện thoại ngay để xác nhận đơn hàng, nhận thông báo giao hàng và tự động đồng bộ lịch sử mua hàng / báo giá B2B.' }}
                </span>
            </div>
        </div>
        @if(!$isOnEditPage)
            <a href="{{ locale_url('/tai-khoan/thay-doi-thong-tin') }}#phone-input" class="th-btn th-btn--danger th-btn--sm">
                <i class="fas fa-phone-alt"></i> {{ ui('account.link_phone_now', 'Cập nhật SĐT ngay') }}
            </a>
        @endif
    </div>
@endif
