@extends('templates.admin.master')
@section('content')
@php
    $isEdit = $voucher->exists;
    $selectedTypes = old('applicable_types', is_array($voucher->applicable_types) ? $voucher->applicable_types : []);
    $applyScope = old('apply_scope', $voucher->apply_scope ?: 'all');
    $discountType = old('discount_type', $voucher->discount_type ?: 'fixed');
    $triggerType = old('trigger_type', $voucher->trigger_type ?: 'manual');
@endphp
<style>
    .vform-lbl { display:block; font-size:12.5px; font-weight:600; color:#344054; margin-bottom:6px; }
    .vform-help { font-size:11.5px; color:#667085; margin-top:4px; }
    .vform-type-grid { display:flex; flex-wrap:wrap; gap:8px; margin-top:10px; }
    .vform-type-chip {
        display:inline-flex; align-items:center; gap:7px; padding:7px 12px;
        border-radius:9px; border:1px solid #d0d5dd; background:#ffffff;
        font-size:12.5px; font-weight:600; color:#344054; cursor:pointer; user-select:none;
        transition: all 0.14s ease;
    }
    .vform-type-chip input { margin:0; accent-color:#0159a0; }
    .vform-type-chip.is-checked {
        background:#eff6ff; border-color:#0159a0; color:#0159a0;
    }
    .vform-switch-row {
        display:flex; align-items:center; justify-content:space-between; gap:12px;
        padding:11px 0; border-bottom:1px solid #f2f4f7;
    }
    .vform-switch-row:last-child { border-bottom:0; padding-bottom:0; }
    .vform-preview-ticket {
        display:flex; border:1px solid #bfdbfe; border-radius:12px; overflow:hidden; background:#ffffff;
    }
    .vform-preview-stub {
        width:94px; flex-shrink:0; background:linear-gradient(135deg,#0159a0 0%,#3698f5 100%);
        color:#fff; padding:12px 8px; text-align:center; display:flex; flex-direction:column; justify-content:center;
    }
    .vform-preview-body { padding:11px 13px; flex:1; min-width:0; }
</style>

<div class="pcoded-main-container">
    <div class="pcoded-content">
        <div class="adm-page-hd">
            <div>
                <h1 class="adm-page-title">{{ $isEdit ? ('Chỉnh sửa mã ' . $voucher->code) : 'Tạo mã giảm giá mới' }}</h1>
                <p class="adm-page-sub">Cấu hình linh hoạt cho 1 ngành hàng, nhiều ngành hàng, giá trị đơn hàng tối thiểu hoặc tự động tặng khi đăng nhập Zalo.</p>
            </div>
            <a href="{{ route('admin.voucher.index') }}" class="adm-btn">
                <i class="feather icon-arrow-left"></i> Quay lại danh sách
            </a>
        </div>

        @if($errors->any())
            <div class="alert alert-danger mb-3" style="border-radius:10px;border:1px solid #fecdca;background:#fef3f2;color:#b42318;">
                <ul class="mb-0 pl-3">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ $isEdit ? route('admin.voucher.update', $voucher->id) : route('admin.voucher.store') }}">
            @csrf
            <div class="row">
                <div class="col-lg-8">
                    {{-- 1. THÔNG TIN CƠ BẢN --}}
                    <div class="adm-card">
                        <div class="adm-card-hd">
                            <h5><i class="fas fa-ticket-alt text-primary"></i> Thông tin mã giảm giá</h5>
                        </div>
                        <div class="adm-card-bd">
                            <div class="row">
                                <div class="col-md-5 mb-3">
                                    <label class="vform-lbl">Mã giảm giá (Code) <span class="text-danger">*</span></label>
                                    <div class="d-flex" style="gap:6px;">
                                        <input type="text" name="code" id="vfCode" class="adm-input" value="{{ old('code', $voucher->code) }}" placeholder="VD: ZALO100K" required style="text-transform:uppercase;font-family:monospace;font-weight:700;">
                                        <button type="button" class="adm-btn" onclick="genRandomVoucherCode()" title="Tạo mã ngẫu nhiên">Tạo mã</button>
                                    </div>
                                    <div class="vform-help">Chỉ chữ in hoa không dấu, số, dấu `-` hoặc `_`.</div>
                                </div>
                                <div class="col-md-7 mb-3">
                                    <label class="vform-lbl">Tên chương trình <span class="text-danger">*</span></label>
                                    <input type="text" name="name" id="vfName" class="adm-input" value="{{ old('name', $voucher->name) }}" placeholder="VD: Quà chào mừng Zalo — Giảm 100.000đ mua Laptop" required>
                                </div>
                                <div class="col-12">
                                    <label class="vform-lbl">Mô tả chi tiết hiển thị cho khách</label>
                                    <textarea name="description" rows="2" class="adm-textarea" placeholder="Mô tả ngắn gọn quyền lợi & điều kiện sử dụng...">{{ old('description', $voucher->description) }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 2. GIÁ TRỊ GIẢM & ĐIỀU KIỆN ĐƠN HÀNG --}}
                    <div class="adm-card">
                        <div class="adm-card-hd">
                            <h5><i class="feather icon-percent text-primary"></i> Mức giảm &amp; Điều kiện giá trị đơn hàng</h5>
                        </div>
                        <div class="adm-card-bd">
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="vform-lbl">Hình thức giảm</label>
                                    <select name="discount_type" id="vfDiscountType" class="adm-select">
                                        <option value="fixed" {{ $discountType === 'fixed' ? 'selected' : '' }}>Giảm tiền trực tiếp (VNĐ)</option>
                                        <option value="percent" {{ $discountType === 'percent' ? 'selected' : '' }}>Giảm theo phần trăm (%)</option>
                                    </select>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="vform-lbl">Mức giảm <span class="text-danger">*</span></label>
                                    <input type="number" name="discount_value" id="vfDiscountVal" class="adm-input" min="1" step="1" value="{{ old('discount_value', $voucher->discount_value ? (int)$voucher->discount_value : 100000) }}" required>
                                    <div class="vform-help" id="vfDiscountHint">Nhập số tiền VNĐ (VD: 100000 = 100K)</div>
                                </div>
                                <div class="col-md-4 mb-3" id="vfMaxDiscountWrap" style="{{ $discountType === 'percent' ? '' : 'display:none;' }}">
                                    <label class="vform-lbl">Giảm tối đa (VNĐ)</label>
                                    <input type="number" name="max_discount_amount" class="adm-input" min="0" step="1000" value="{{ old('max_discount_amount', $voucher->max_discount_amount ? (int)$voucher->max_discount_amount : '') }}" placeholder="VD: 500000">
                                    <div class="vform-help">Bỏ trống nếu không giới hạn mức giảm tối đa.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="vform-lbl">Giá trị đơn hàng tối thiểu (VNĐ)</label>
                                    <input type="number" name="min_order_amount" id="vfMinOrder" class="adm-input" min="0" step="10000" value="{{ old('min_order_amount', (int)($voucher->min_order_amount ?? 0)) }}">
                                    <div class="vform-help">Nếu đơn chưa đạt, trang Thanh toán tự hiện trạng thái deactive kèm gợi ý <em>"Cần mua thêm xxx₫ để sử dụng mã giảm giá"</em>.</div>
                                </div>
                                <div class="col-md-3">
                                    <label class="vform-lbl">Tổng lượt dùng tối đa</label>
                                    <input type="number" name="usage_limit" class="adm-input" min="1" value="{{ old('usage_limit', $voucher->usage_limit) }}" placeholder="Không giới hạn">
                                </div>
                                <div class="col-md-3">
                                    <label class="vform-lbl">Số lượt / 1 khách hàng</label>
                                    <input type="number" name="per_user_limit" class="adm-input" min="0" value="{{ old('per_user_limit', $voucher->per_user_limit ?? 1) }}">
                                    <div class="vform-help">0 = không giới hạn.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 3. PHẠM VI NGÀNH HÀNG ÁP DỤNG --}}
                    <div class="adm-card">
                        <div class="adm-card-hd">
                            <h5><i class="feather icon-layers text-primary"></i> Phạm vi Ngành hàng áp dụng</h5>
                        </div>
                        <div class="adm-card-bd">
                            <div class="d-flex flex-wrap" style="gap: 18px;">
                                <label class="d-inline-flex align-items-center" style="gap:7px;font-weight:600;cursor:pointer;">
                                    <input type="radio" name="apply_scope" value="all" {{ $applyScope === 'all' ? 'checked' : '' }} onchange="toggleScopeBox()">
                                    Áp dụng cho tất cả ngành hàng
                                </label>
                                <label class="d-inline-flex align-items-center" style="gap:7px;font-weight:600;cursor:pointer;">
                                    <input type="radio" name="apply_scope" value="types" {{ $applyScope === 'types' ? 'checked' : '' }} onchange="toggleScopeBox()">
                                    Chỉ áp dụng cho 1 hoặc nhiều ngành hàng đã chọn
                                </label>
                            </div>

                            <div id="vfScopeTypesBox" style="{{ $applyScope === 'types' ? '' : 'display:none;' }}">
                                <div class="vform-help mt-2">Chọn các ngành hàng được phép dùng mã. Nếu giỏ hàng không có sản phẩm thuộc nhóm này, hệ thống sẽ khóa mã và báo rõ <em>"Mã giảm giá chỉ áp dụng cho ngành hàng ..."</em>.</div>
                                <div class="vform-type-grid">
                                    @foreach($typeLabels as $tKey => $tLabel)
                                        @php $chk = in_array($tKey, (array) $selectedTypes, true); @endphp
                                        <label class="vform-type-chip {{ $chk ? 'is-checked' : '' }}">
                                            <input type="checkbox" name="applicable_types[]" value="{{ $tKey }}" {{ $chk ? 'checked' : '' }} onchange="this.parentElement.classList.toggle('is-checked', this.checked); updateVoucherPreview();">
                                            <span>{{ $tLabel }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- CỘT PHẢI: CƠ CHẾ CẤP PHÁT, THỜI HẠN & LIVE PREVIEW --}}
                <div class="col-lg-4">
                    <div class="adm-card">
                        <div class="adm-card-hd">
                            <h5><i class="feather icon-eye text-primary"></i> Xem trước tại trang Thanh toán</h5>
                        </div>
                        <div class="adm-card-bd">
                            <div class="vform-preview-ticket">
                                <div class="vform-preview-stub">
                                    <strong id="pvBadge" style="font-size:15px;font-weight:800;">Giảm 100K</strong>
                                    <span style="font-size:10.5px;opacity:0.9;margin-top:3px;">Voucher</span>
                                </div>
                                <div class="vform-preview-body">
                                    <span id="pvCode" style="font-family:monospace;font-size:11.5px;font-weight:800;color:#0159a0;background:#eff6ff;padding:1px 6px;border-radius:5px;">ZALO100K</span>
                                    <div id="pvName" style="font-size:12.5px;font-weight:700;color:#101828;margin-top:4px;">Quà chào mừng Zalo</div>
                                    <div id="pvCond" style="font-size:11.5px;color:#667085;margin-top:3px;">Tất cả ngành hàng · Đơn từ 0₫</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="adm-card">
                        <div class="adm-card-hd">
                            <h5><i class="feather icon-sliders text-primary"></i> Cơ chế cấp phát &amp; Hiệu lực</h5>
                        </div>
                        <div class="adm-card-bd">
                            <div class="mb-3">
                                <label class="vform-lbl">Nguồn cấp phát</label>
                                <select name="trigger_type" class="adm-select">
                                    @foreach($triggerLabels as $tk => $tl)
                                        <option value="{{ $tk }}" {{ $triggerType === $tk ? 'selected' : '' }}>{{ $tl }}</option>
                                    @endforeach
                                </select>
                                <div class="vform-help">Chọn <strong>Tự động tặng khi đăng nhập Zalo</strong> để tự cấp vào ví mỗi khách đăng nhập Zalo mới.</div>
                            </div>

                            <div class="mb-3">
                                <label class="vform-lbl">Ngày bắt đầu hiệu lực</label>
                                <input type="datetime-local" name="starts_at" class="adm-input" value="{{ old('starts_at', $voucher->starts_at ? $voucher->starts_at->format('Y-m-d\TH:i') : '') }}">
                            </div>
                            <div class="mb-3">
                                <label class="vform-lbl">Ngày hết hạn (bỏ trống = vô thời hạn)</label>
                                <input type="datetime-local" name="expires_at" class="adm-input" value="{{ old('expires_at', $voucher->expires_at ? $voucher->expires_at->format('Y-m-d\TH:i') : '') }}">
                            </div>

                            <div class="vform-switch-row">
                                <div>
                                    <div style="font-size:13px;font-weight:600;color:#101828;">Đề xuất công khai tại Checkout</div>
                                    <div style="font-size:11.5px;color:#667085;">Hiển thị cho mọi khách xem &amp; bấm Áp dụng</div>
                                </div>
                                <input type="checkbox" name="is_public" value="1" {{ old('is_public', $voucher->is_public) ? 'checked' : '' }} style="width:18px;height:18px;accent-color:#0159a0;">
                            </div>
                            <div class="vform-switch-row">
                                <div>
                                    <div style="font-size:13px;font-weight:600;color:#101828;">Yêu cầu đăng nhập tài khoản</div>
                                    <div style="font-size:11.5px;color:#667085;">Khách phải đăng nhập mới được dùng mã</div>
                                </div>
                                <input type="checkbox" name="require_login" value="1" {{ old('require_login', $voucher->require_login) ? 'checked' : '' }} style="width:18px;height:18px;accent-color:#0159a0;">
                            </div>
                            <div class="vform-switch-row">
                                <div>
                                    <div style="font-size:13px;font-weight:600;color:#101828;">Kích hoạt chương trình</div>
                                    <div style="font-size:11.5px;color:#667085;">Bật / tắt nhanh mã giảm giá này</div>
                                </div>
                                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $voucher->is_active ?? true) ? 'checked' : '' }} style="width:18px;height:18px;accent-color:#0159a0;">
                            </div>

                            <div class="mt-4 d-flex" style="gap: 8px;">
                                <button type="submit" class="adm-btn is-primary flex-fill" style="height:40px;">
                                    <i class="feather icon-save"></i> {{ $isEdit ? 'Lưu cập nhật' : 'Tạo mã giảm giá' }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function genRandomVoucherCode() {
    var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    var out = 'TH';
    for (var i = 0; i < 6; i++) out += chars.charAt(Math.floor(Math.random() * chars.length));
    document.getElementById('vfCode').value = out;
    updateVoucherPreview();
}
function toggleScopeBox() {
    var scope = document.querySelector('input[name="apply_scope"]:checked');
    var box = document.getElementById('vfScopeTypesBox');
    if (box && scope) box.style.display = scope.value === 'types' ? 'block' : 'none';
    updateVoucherPreview();
}
function updateVoucherPreview() {
    var code = (document.getElementById('vfCode').value || 'VOUCHER').toUpperCase();
    var name = document.getElementById('vfName').value || 'Tên chương trình ưu đãi';
    var dType = document.getElementById('vfDiscountType').value;
    var dVal = Number(document.getElementById('vfDiscountVal').value) || 0;
    var minOrd = Number(document.getElementById('vfMinOrder').value) || 0;

    document.getElementById('vfMaxDiscountWrap').style.display = dType === 'percent' ? '' : 'none';
    document.getElementById('vfDiscountHint').textContent = dType === 'percent' ? 'Nhập % giảm (VD: 5 = Giảm 5%)' : 'Nhập số tiền VNĐ (VD: 100000 = 100K)';

    var badge = dType === 'percent'
        ? ('Giảm ' + dVal + '%')
        : (dVal >= 1000 && dVal % 1000 === 0 ? ('Giảm ' + (dVal / 1000) + 'K') : ('Giảm ' + new Intl.NumberFormat('vi-VN').format(dVal) + '₫'));

    var scope = document.querySelector('input[name="apply_scope"]:checked');
    var scopeTxt = 'Tất cả ngành hàng';
    if (scope && scope.value === 'types') {
        var picked = [];
        document.querySelectorAll('#vfScopeTypesBox input[type="checkbox"]:checked').forEach(function(cb) {
            picked.push(cb.nextElementSibling ? cb.nextElementSibling.textContent.trim() : cb.value);
        });
        if (picked.length > 0) scopeTxt = picked.join(', ');
    }
    var minTxt = minOrd > 0 ? ('Đơn tối thiểu ' + new Intl.NumberFormat('vi-VN').format(minOrd) + '₫') : 'Mọi giá trị đơn';

    document.getElementById('pvCode').textContent = code;
    document.getElementById('pvName').textContent = name;
    document.getElementById('pvBadge').textContent = badge;
    document.getElementById('pvCond').textContent = scopeTxt + ' · ' + minTxt;
}
document.addEventListener('DOMContentLoaded', function() {
    ['vfCode','vfName','vfDiscountType','vfDiscountVal','vfMinOrder'].forEach(function(id) {
        var el = document.getElementById(id);
        if (el) el.addEventListener('input', updateVoucherPreview);
        if (el) el.addEventListener('change', updateVoucherPreview);
    });
    updateVoucherPreview();
});
</script>
@endsection
