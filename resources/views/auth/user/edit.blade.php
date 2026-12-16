@extends('templates.laptop.master')

@section('meta_robots')
    <meta name="robots" content="noindex, nofollow">
@stop

@section('header')
    <title>{{ ui('account.edit_profile_title', 'Cập nhật thông tin tài khoản - Thanh Hương Technology') }}</title>
    <meta name="description" content="{{ ui('account.edit_profile_meta_desc', 'Cập nhật thông tin cá nhân, số điện thoại nhận hàng và thông tin xuất hóa đơn VAT tại Thanh Hương Technology.') }}">
    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/user.css') }}">
@stop

@section('content')
<main class="th-user-wrapper">
    <div class="container">
        <nav class="breadcrumb mb-2" aria-label="breadcrumb">
            <a href="{{ locale_url('/') }}">{{ ui('common.home', 'Trang chủ') }}</a>
            <span class="separator">›</span>
            <a href="{{ locale_url('/tai-khoan') }}">{{ ui('header.my_account', 'Tài khoản của tôi') }}</a>
            <span class="separator">›</span>
            <span class="unactive">{{ ui('account.edit_profile', 'Cập nhật thông tin') }}</span>
        </nav>

        <div class="th-user-header">
            <h1 class="th-user-h1">{{ ui('account.edit_profile', 'Cập nhật thông tin tài khoản') }}</h1>
            <p class="th-user-sub">{{ ui('account.edit_profile_intro', 'Quản lý thông tin cá nhân, số điện thoại nhận hàng và thông tin doanh nghiệp (VAT).') }}</p>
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

        @include('auth.user._missing_phone_alert', ['customer' => $customer, 'active' => 'edit'])

        <div class="th-user-layout">
            @include('auth.user._sidebar', ['customer' => $customer, 'stats' => $stats ?? [], 'active' => 'edit'])

            <div class="th-user-main">
                <!-- FORM CẬP NHẬT HỒ SƠ -->
                <div class="th-panel">
                    <div class="th-panel-header">
                        <h3><i class="fas fa-user-cog"></i> {{ ui('account.overview_info_title', 'Thông tin cá nhân & Doanh nghiệp') }}</h3>
                    </div>
                    <div class="th-panel-body">
                        <form action="{{ locale_url('/tai-khoan/cap-nhat-thong-tin') }}" method="POST" class="th-form">
                            @csrf

                            <div class="th-form-section">
                                <i class="fas fa-user"></i> {{ ui('account.personal_info', 'Thông tin cá nhân') }}
                            </div>

                            <div class="th-form-grid">
                                <div class="th-form-group">
                                    <label>{{ ui('account.full_name_label', 'Họ và tên') }} <span class="required">*</span></label>
                                    <input type="text" name="name" value="{{ old('name', $customer->name) }}" required>
                                    @error('name') <small class="th-form-error">{{ $message }}</small> @enderror
                                </div>

                                <div class="th-form-group">
                                    <label for="phone-input">{{ ui('cart.phone_number', 'Số điện thoại') }} @if(!$customer->hasRealPhone()) <span class="required">*</span> @endif</label>
                                    @if($customer->hasRealPhone())
                                        <input type="text" id="phone-input" value="{{ $customer->phone_number }}" disabled>
                                        <small class="th-form-hint">{{ ui('account.phone_locked_note', 'Số điện thoại định danh của tài khoản.') }}</small>
                                    @else
                                        <input type="tel" id="phone-input" name="phone_number" value="{{ old('phone_number') }}" placeholder="{{ ui('cart.phone_example', 'Ví dụ: 0912345678') }}" inputmode="tel" maxlength="15" class="th-input-urgent">
                                        @error('phone_number') <small class="th-form-error">{{ $message }}</small> @enderror
                                        <small class="th-form-hint text-danger font-weight-bold">{{ ui('account.phone_link_hint', 'Bổ sung SĐT đặt hàng ngay để đồng bộ toàn bộ đơn hàng và liên hệ B2B của bạn.') }}</small>
                                    @endif
                                </div>

                                <div class="th-form-group">
                                    <label>{{ ui('account.email_label', 'Email') }}</label>
                                    <input type="email" name="email" value="{{ old('email', $customer->email) }}" placeholder="{{ ui('account.email_placeholder', 'email@domain.com') }}">
                                    @error('email') <small class="th-form-error">{{ $message }}</small> @enderror
                                </div>

                                <div class="th-form-group">
                                    <label>{{ ui('account.gender_label', 'Giới tính') }}</label>
                                    <div class="th-radio-row">
                                        <label>
                                            <input type="radio" name="gender" value="1" {{ old('gender', $customer->gender) === 1 ? 'checked' : '' }}>
                                            {{ ui('account.gender_male', 'Nam') }}
                                        </label>
                                        <label>
                                            <input type="radio" name="gender" value="0" {{ old('gender', $customer->gender) === 0 ? 'checked' : '' }}>
                                            {{ ui('account.gender_female', 'Nữ') }}
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="th-form-section">
                                <i class="fas fa-building"></i> {{ ui('account.corporate_profile', 'Thông tin doanh nghiệp (B2B / Hóa đơn VAT)') }}
                            </div>

                            <div class="th-form-grid">
                                <div class="th-form-group">
                                    <label>{{ ui('account.company_name_label', 'Tên công ty / Tổ chức') }}</label>
                                    <input type="text" name="company" value="{{ old('company', $customer->company) }}" placeholder="{{ ui('account.company_name_placeholder', 'VD: Công ty TNHH ABC') }}">
                                </div>

                                <div class="th-form-group">
                                    <label>{{ ui('account.tax_id_label', 'Mã số thuế') }}</label>
                                    <input type="text" name="masothue" value="{{ old('masothue', $customer->masothue) }}" placeholder="{{ ui('account.tax_id_placeholder', 'VD: 0401234567') }}">
                                </div>

                                <div class="th-form-group th-form-full">
                                    <label>{{ ui('account.position_label', 'Chức vụ / Phòng ban') }}</label>
                                    <input type="text" name="position" value="{{ old('position', $customer->position) }}" placeholder="{{ ui('account.position_placeholder', 'VD: Trưởng phòng mua hàng') }}">
                                </div>
                            </div>

                            <div class="th-form-section">
                                <i class="fas fa-map-marker-alt"></i> {{ ui('cart.delivery_address', 'Địa chỉ nhận hàng') }}
                            </div>

                            <div class="th-form-grid">
                                <div class="th-form-group th-form-full">
                                    <label>{{ ui('cart.address_label', 'Địa chỉ cụ thể') }}</label>
                                    <input type="text" name="address" value="{{ old('address', $customer->address) }}" placeholder="{{ ui('account.address_placeholder', 'Số nhà, tên đường...') }}">
                                </div>

                                <div class="th-form-group">
                                    <label>{{ ui('account.city_label', 'Tỉnh / Thành phố') }}</label>
                                    <input type="text" name="city" value="{{ old('city', $customer->city) }}" placeholder="{{ ui('account.city_placeholder', 'VD: Đà Nẵng / TP.HCM') }}">
                                </div>

                                <div class="th-form-group">
                                    <label>{{ ui('account.district_label', 'Quận / Huyện') }}</label>
                                    <input type="text" name="district" value="{{ old('district', $customer->district) }}" placeholder="{{ ui('account.district_placeholder', 'VD: Quận Hải Châu') }}">
                                </div>

                                <div class="th-form-group th-form-full">
                                    <label>{{ ui('account.ward_label', 'Phường / Xã') }}</label>
                                    <input type="text" name="ward" value="{{ old('ward', $customer->ward) }}" placeholder="{{ ui('account.ward_placeholder', 'VD: Phường Thạch Thang') }}">
                                </div>
                            </div>

                            <div class="th-form-actions">
                                <button type="submit" class="th-btn th-btn--primary">
                                    <i class="fas fa-save"></i> {{ ui('account.save_changes', 'Lưu thay đổi') }}
                                </button>
                                <a href="{{ locale_url('/tai-khoan') }}" class="th-btn th-btn--ghost">
                                    {{ ui('common.cancel', 'Hủy bỏ') }}
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
@if(!$customer->hasRealPhone())
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (window.location.hash === '#phone-input' || {{ session('missing_phone_alert') ? 'true' : 'false' }}) {
        var phoneEl = document.getElementById('phone-input');
        if (phoneEl && !phoneEl.disabled) {
            setTimeout(function() {
                phoneEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                phoneEl.focus();
            }, 120);
        }
    }
});
</script>
@endif
@stop
