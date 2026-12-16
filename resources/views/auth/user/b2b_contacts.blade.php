@extends('templates.laptop.master')

@section('meta_robots')
    <meta name="robots" content="noindex, nofollow">
@stop

@php
    $isEnB2b = (function_exists('current_locale') && current_locale() === 'en');
@endphp

@section('header')
    <title>{{ $isEnB2b ? 'B2B Contact History - Thanh Huong Technology' : 'Lịch sử liên hệ Doanh nghiệp (B2B) - Thanh Hương Technology' }}</title>
    <meta name="description" content="{{ $isEnB2b ? 'Track and update your B2B corporate quote requests within 24 hours.' : 'Theo dõi và chỉnh sửa thông tin yêu cầu báo giá Doanh nghiệp (B2B) trong vòng 24 giờ.' }}">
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
            <span class="unactive">{{ $isEnB2b ? 'B2B Contact History' : 'Lịch sử liên hệ B2B' }}</span>
        </nav>

        <div class="th-user-header">
            <h1 class="th-user-h1">{{ $isEnB2b ? 'B2B Quote & Contact History' : 'Lịch sử liên hệ Doanh nghiệp (B2B)' }}</h1>
            <p class="th-user-sub">
                {{ $isEnB2b
                    ? 'View your submitted B2B inquiries and edit details within 24 hours of submission (updates automatically resend notification emails).'
                    : 'Quản lý các yêu cầu báo giá qua form Doanh nghiệp (B2B). Bạn có thể chỉnh sửa lại thông tin trong vòng 24 giờ kể từ lúc gửi — hệ thống sẽ tự động gửi lại email cập nhật.' }}
            </p>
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

        @if($errors->any())
            <div class="th-alert th-alert--danger">
                <i class="fas fa-exclamation-circle"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        @include('auth.user._missing_phone_alert', ['customer' => $customer, 'active' => 'b2b'])

        <div class="th-user-layout">
            @include('auth.user._sidebar', ['customer' => $customer, 'stats' => $stats ?? [], 'b2bCount' => $b2bCount ?? $contacts->count(), 'active' => 'b2b'])

            <div class="th-user-main">
                <div class="th-panel">
                    <div class="th-panel-header">
                        <h3><i class="fas fa-building"></i> {{ $isEnB2b ? 'Submitted B2B Requests' : 'Danh sách yêu cầu báo giá B2B' }} ({{ $contacts->count() }})</h3>
                        <a href="{{ locale_url('/ban-hang-doanh-nghiep') }}" class="th-btn th-btn--primary th-btn--sm">
                            <i class="fas fa-plus"></i> {{ $isEnB2b ? 'New B2B Request' : 'Tạo yêu cầu B2B mới' }}
                        </a>
                    </div>
                    <div class="th-panel-body">
                        @if($contacts->count() > 0)
                            <div class="th-b2b-list">
                                @foreach($contacts as $contact)
                                    @php
                                        $meta = $contact->statusMeta($isEnB2b);
                                        $products = $contact->parsed_products;
                                        $canEdit = $contact->canBeEditedByCustomer();
                                        $deadlineTxt = $contact->editDeadlineText($isEnB2b);
                                        $updateUrl = $isEnB2b
                                            ? route('localized.user.b2b_update', ['locale' => current_locale(), 'id' => $contact->id])
                                            : route('auth.user.b2b_update', ['id' => $contact->id]);
                                    @endphp
                                    <div class="th-b2b-card-item">
                                        <div class="th-b2b-card-top">
                                            <div class="th-b2b-card-id-wrap">
                                                <strong class="th-text-sky">#B2B-{{ $contact->id }}</strong>
                                                <span class="th-tag {{ $meta['tag_class'] }}">{{ $meta['label'] }}</span>
                                                @if($canEdit)
                                                    <span class="th-b2b-edit-pill"><i class="far fa-hourglass"></i> {{ $deadlineTxt }}</span>
                                                @else
                                                    <span class="th-b2b-expired-pill"><i class="fas fa-lock"></i> {{ $isEnB2b ? 'Edit window closed (>24h)' : 'Đã khóa sửa (>24 giờ)' }}</span>
                                                @endif
                                            </div>
                                            <span class="th-b2b-card-time">
                                                <i class="far fa-clock"></i>
                                                {{ $contact->created_at ? $contact->created_at->format('d/m/Y H:i') : '—' }}
                                                @if($contact->updated_at && $contact->created_at && $contact->updated_at->gt($contact->created_at->copy()->addSeconds(5)))
                                                    <em>({{ $isEnB2b ? 'Updated' : 'Cập nhật' }}: {{ $contact->updated_at->format('d/m/Y H:i') }})</em>
                                                @endif
                                            </span>
                                        </div>

                                        <div class="th-b2b-card-info">
                                            <div>
                                                <span class="th-info-label">{{ $isEnB2b ? 'Contact Person' : 'Người liên hệ' }}</span>
                                                <span class="th-info-value">{{ trim(($contact->gender ? $contact->gender . ' ' : '') . $contact->name) }} — {{ $contact->phone }}</span>
                                            </div>
                                            <div>
                                                <span class="th-info-label">{{ $isEnB2b ? 'Email' : 'Email nhận báo giá' }}</span>
                                                <span class="th-info-value">{{ $contact->email ?: ($isEnB2b ? 'Not provided' : 'Chưa cung cấp') }}</span>
                                            </div>
                                            <div>
                                                <span class="th-info-label">{{ $isEnB2b ? 'Company' : 'Công ty / Tổ chức' }}</span>
                                                <span class="th-info-value">{{ $contact->company ?: ($isEnB2b ? 'Not provided' : 'Chưa cung cấp') }}</span>
                                            </div>
                                            <div>
                                                <span class="th-info-label">{{ $isEnB2b ? 'Tax ID (MST)' : 'Mã số thuế' }}</span>
                                                <span class="th-info-value">{{ $contact->masothue ?: ($isEnB2b ? 'Not provided' : 'Chưa cung cấp') }}</span>
                                            </div>
                                        </div>

                                        @if(!empty($contact->note))
                                            <div class="th-b2b-card-note">
                                                <strong><i class="far fa-comment-dots"></i> {{ $isEnB2b ? 'Note:' : 'Ghi chú:' }}</strong>
                                                <span>{{ $contact->note }}</span>
                                            </div>
                                        @endif

                                        <div class="th-b2b-products-wrap">
                                            <div class="th-b2b-products-title">
                                                <i class="fas fa-laptop"></i> {{ $isEnB2b ? 'Products Requested' : 'Sản phẩm cần báo giá' }} ({{ count($products) }})
                                            </div>
                                            @if(count($products) > 0)
                                                <ul class="th-b2b-products-list">
                                                    @foreach($products as $prod)
                                                        <li>
                                                            <span class="th-b2b-prod-name">
                                                                @if(!empty($prod['url']))
                                                                    <a href="{{ $prod['url'] }}" target="_blank">{{ $prod['name'] ?? ('#' . ($prod['id'] ?? '')) }}</a>
                                                                @else
                                                                    {{ $prod['name'] ?? ('#' . ($prod['id'] ?? '')) }}
                                                                @endif
                                                            </span>
                                                            <span class="th-b2b-prod-qty">x{{ (int) ($prod['qty'] ?? 1) }}</span>
                                                            @if(!empty($prod['price']))
                                                                <span class="th-b2b-prod-price">{{ $prod['price'] }}</span>
                                                            @endif
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            @else
                                                <p class="th-b2b-prod-empty mb-0">
                                                    {{ $isEnB2b ? 'General B2B consultation inquiry (no specific SKU attached).' : 'Yêu cầu tư vấn chung (chưa gắn sản phẩm cụ thể).' }}
                                                </p>
                                            @endif
                                        </div>

                                        <div class="th-b2b-card-actions">
                                            @if($canEdit)
                                                <button type="button"
                                                    class="th-btn th-btn--primary th-btn--sm js-edit-b2b-btn"
                                                    data-id="{{ $contact->id }}"
                                                    data-action="{{ $updateUrl }}"
                                                    data-gender="{{ $contact->gender ?: 'Anh' }}"
                                                    data-name="{{ $contact->name }}"
                                                    data-phone="{{ $contact->phone }}"
                                                    data-company="{{ $contact->company ?? '' }}"
                                                    data-masothue="{{ $contact->masothue ?? '' }}"
                                                    data-email="{{ $contact->email ?? '' }}"
                                                    data-note="{{ $contact->note ?? '' }}"
                                                    data-products='@json($products)'>
                                                    <i class="fas fa-edit"></i> {{ $isEnB2b ? 'Edit & Resend Email' : 'Chỉnh sửa thông tin' }}
                                                </button>
                                            @else
                                                <span class="th-b2b-locked-hint">
                                                    <i class="fas fa-info-circle"></i>
                                                    {{ $isEnB2b ? 'Editing is available within 24 hours after submission.' : 'Chỉ hỗ trợ tự chỉnh sửa trong vòng 24 giờ sau khi gửi.' }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="th-empty">
                                <i class="fas fa-file-invoice-dollar"></i>
                                <h4>{{ $isEnB2b ? 'No B2B inquiries yet' : 'Bạn chưa gửi yêu cầu báo giá B2B nào' }}</h4>
                                <p>{{ $isEnB2b ? 'Browse laptops or submit your B2B project list to receive corporate pricing within 30 minutes.' : 'Mọi yêu cầu báo giá qua form Doanh nghiệp B2B khi đang đăng nhập hoặc trùng SĐT sẽ tự động hiển thị tại đây.' }}</p>
                                <a href="{{ locale_url('/ban-hang-doanh-nghiep') }}" class="th-btn th-btn--primary">
                                    {{ $isEnB2b ? 'Go to B2B Quote Page' : 'Đến trang Bán hàng Doanh nghiệp' }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Modal chỉnh sửa B2B trong vòng 24 giờ -->
<div class="modal fade th-cancel-modal" id="thEditB2bModal" tabindex="-1" role="dialog" aria-labelledby="thEditB2bModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <form id="thEditB2bForm" method="POST" action="">
                @csrf
                <div class="modal-header th-b2b-edit-modal-header">
                    <div class="th-cancel-modal-title-wrap">
                        <span class="th-b2b-edit-modal-icon" aria-hidden="true">
                            <i class="fas fa-edit"></i>
                        </span>
                        <div>
                            <h5 class="modal-title th-cancel-modal-title" id="thEditB2bModalTitle">
                                {{ $isEnB2b ? 'Update B2B Inquiry' : 'Chỉnh sửa yêu cầu báo giá B2B' }} #<span id="thEditB2bCode"></span>
                            </h5>
                            <p class="th-cancel-modal-sub">
                                {{ $isEnB2b
                                    ? 'Saving changes will automatically resend the updated notification email to Sales & your email.'
                                    : 'Sau khi lưu, hệ thống sẽ gửi lại email với tiêu đề "CẬP NHẬT THÔNG TIN" tới bộ phận Sales và email của bạn.' }}
                            </p>
                        </div>
                    </div>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body th-cancel-modal-body">
                    <div class="th-form-grid">
                        <div class="th-form-group th-form-full">
                            <label>{{ ui('cart.salutation', 'Danh xưng') }}</label>
                            <div class="th-radio-row">
                                <label><input type="radio" name="gender" value="Anh"> {{ ui('cart.mr', 'Anh') }}</label>
                                <label><input type="radio" name="gender" value="Chị"> {{ ui('cart.ms', 'Chị') }}</label>
                            </div>
                        </div>

                        <div class="th-form-group">
                            <label>{{ ui('account.full_name_label', 'Họ và tên') }} <span class="required">*</span></label>
                            <input type="text" name="name" id="editB2bName" required maxlength="255" value="{{ old('name') }}">
                        </div>

                        <div class="th-form-group">
                            <label>{{ ui('cart.phone_number', 'Số điện thoại') }} <span class="required">*</span></label>
                            <input type="tel" name="phone" id="editB2bPhone" required maxlength="20" value="{{ old('phone') }}">
                        </div>

                        <div class="th-form-group">
                            <label>{{ ui('account.company_name_label', 'Tên công ty / Tổ chức') }}</label>
                            <input type="text" name="company" id="editB2bCompany" maxlength="255" value="{{ old('company') }}">
                        </div>

                        <div class="th-form-group">
                            <label>{{ ui('account.tax_id_label', 'Mã số thuế') }}</label>
                            <input type="text" name="masothue" id="editB2bTax" maxlength="50" value="{{ old('masothue') }}">
                        </div>

                        <div class="th-form-group th-form-full">
                            <label>{{ ui('account.email_label', 'Email nhận báo giá') }}</label>
                            <input type="email" name="email" id="editB2bEmail" maxlength="255" value="{{ old('email') }}">
                        </div>

                        <div class="th-form-group th-form-full">
                            <label>{{ $isEnB2b ? 'Additional Note / Requirements' : 'Ghi chú / Yêu cầu chi tiết' }}</label>
                            <textarea name="note" id="editB2bNote" class="form-control th-cancel-textarea" rows="3" maxlength="2000">{{ old('note') }}</textarea>
                        </div>
                    </div>

                    <div id="editB2bProductsWrap" class="mt-2" style="display:none;">
                        <label class="th-cancel-label">{{ $isEnB2b ? 'Adjust Product Quantities' : 'Điều chỉnh số lượng sản phẩm' }}</label>
                        <div id="editB2bProductsBody" class="th-b2b-modal-products"></div>
                    </div>
                </div>

                <div class="modal-footer th-cancel-modal-footer">
                    <button type="button" class="th-btn th-btn--ghost th-btn--sm" data-dismiss="modal">
                        {{ ui('common.cancel', 'Hủy bỏ') }}
                    </button>
                    <button type="submit" id="thEditB2bSubmitBtn" class="th-btn th-btn--primary th-btn--sm">
                        <i class="fas fa-paper-plane"></i>
                        <span>{{ $isEnB2b ? 'Save & Resend Email' : 'Lưu & Gửi lại Email cập nhật' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var modalForm = document.getElementById('thEditB2bForm');
    var codeEl = document.getElementById('thEditB2bCode');
    var nameEl = document.getElementById('editB2bName');
    var phoneEl = document.getElementById('editB2bPhone');
    var companyEl = document.getElementById('editB2bCompany');
    var taxEl = document.getElementById('editB2bTax');
    var emailEl = document.getElementById('editB2bEmail');
    var noteEl = document.getElementById('editB2bNote');
    var prodWrap = document.getElementById('editB2bProductsWrap');
    var prodBody = document.getElementById('editB2bProductsBody');

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, function(ch) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
        });
    }

    function openB2bEditModal(btn) {
        if (!btn || !modalForm) return;
        modalForm.setAttribute('action', btn.getAttribute('data-action') || '');
        if (codeEl) codeEl.textContent = btn.getAttribute('data-id') || '';

        var genderVal = btn.getAttribute('data-gender') || 'Anh';
        var radios = modalForm.querySelectorAll('input[name="gender"]');
        radios.forEach(function(r) {
            r.checked = (r.value === genderVal) || (genderVal !== 'Chị' && r.value === 'Anh');
        });

        if (nameEl) nameEl.value = btn.getAttribute('data-name') || '';
        if (phoneEl) phoneEl.value = btn.getAttribute('data-phone') || '';
        if (companyEl) companyEl.value = btn.getAttribute('data-company') || '';
        if (taxEl) taxEl.value = btn.getAttribute('data-masothue') || '';
        if (emailEl) emailEl.value = btn.getAttribute('data-email') || '';
        if (noteEl) noteEl.value = btn.getAttribute('data-note') || '';

        var products = [];
        try {
            products = JSON.parse(btn.getAttribute('data-products') || '[]');
        } catch (err) {
            products = [];
        }

        if (prodWrap && prodBody) {
            if (Array.isArray(products) && products.length > 0) {
                var html = '';
                products.forEach(function(p, idx) {
                    var qty = Math.max(1, parseInt(p.qty || 1, 10) || 1);
                    html += '<div class="th-b2b-modal-prod-row">'
                        + '<span class="th-b2b-modal-prod-name">' + escapeHtml(p.name || ('#' + (p.id || ''))) + '</span>'
                        + '<input type="number" min="1" max="9999" name="product_qtys[' + idx + ']" value="' + qty + '" class="th-b2b-modal-qty">'
                        + '</div>';
                });
                prodBody.innerHTML = html;
                prodWrap.style.display = 'block';
            } else {
                prodBody.innerHTML = '';
                prodWrap.style.display = 'none';
            }
        }

        if (window.jQuery && window.jQuery.fn && typeof window.jQuery.fn.modal === 'function') {
            window.jQuery('#thEditB2bModal').modal('show');
        }
    }

    document.addEventListener('click', function(e) {
        var btn = e.target.closest ? e.target.closest('.js-edit-b2b-btn') : null;
        if (!btn) return;
        e.preventDefault();
        openB2bEditModal(btn);
    });

    if (modalForm) {
        modalForm.addEventListener('submit', function() {
            var subBtn = document.getElementById('thEditB2bSubmitBtn');
            if (subBtn) {
                subBtn.disabled = true;
                subBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>{{ $isEnB2b ? "Sending..." : "Đang lưu & gửi email..." }}</span>';
            }
        });
    }
});
</script>
@stop
