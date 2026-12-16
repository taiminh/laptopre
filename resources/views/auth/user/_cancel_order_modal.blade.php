@php
    $isEnCancelModal = (function_exists('current_locale') && current_locale() === 'en');
    $cancelPresets = $isEnCancelModal ? [
        'Changed mind / no longer needed',
        'Want to change product or configuration',
        'Want to update delivery address or phone number',
        'Found a better offer / promo code',
        'Other reason',
    ] : [
        'Đổi ý, chưa có nhu cầu mua lúc này',
        'Muốn đổi sang sản phẩm / cấu hình khác',
        'Muốn thay đổi địa chỉ hoặc SĐT nhận hàng',
        'Muốn áp dụng lại mã giảm giá / đặt đơn mới',
        'Lý do khác',
    ];
@endphp

<div class="modal fade th-cancel-modal" id="thCancelOrderModal" tabindex="-1" role="dialog" aria-labelledby="thCancelOrderModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form id="thCancelOrderForm" method="POST" action="">
                @csrf
                <input type="hidden" name="cancel_reason" id="thCancelReasonFinal" value="">

                <div class="modal-header th-cancel-modal-header">
                    <div class="th-cancel-modal-title-wrap">
                        <span class="th-cancel-modal-icon" aria-hidden="true">
                            <i class="fas fa-exclamation-triangle"></i>
                        </span>
                        <div>
                            <h5 class="modal-title th-cancel-modal-title" id="thCancelOrderModalTitle">
                                {{ $isEnCancelModal ? 'Cancel Order' : 'Xác nhận hủy đơn hàng' }} #<span id="thCancelOrderCode"></span>
                            </h5>
                            <p class="th-cancel-modal-sub">
                                {{ $isEnCancelModal ? 'Self-cancellation is available within 24 hours of placing your order.' : 'Áp dụng cho đơn hàng mới đặt hoặc vừa xác nhận trong vòng 24 giờ.' }}
                            </p>
                        </div>
                    </div>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body th-cancel-modal-body">
                    <div class="th-cancel-warn-note">
                        <i class="fas fa-info-circle"></i>
                        <span>
                            {{ $isEnCancelModal
                                ? 'Once canceled, this order cannot be restored. You can still place a new order anytime.'
                                : 'Sau khi hủy, đơn hàng sẽ chuyển sang trạng thái Đã hủy và không thể khôi phục. Bạn vẫn có thể đặt lại đơn mới bất kỳ lúc nào.' }}
                        </span>
                    </div>

                    <div class="form-group mb-3">
                        <label for="thCancelReasonPreset" class="th-cancel-label">
                            {{ $isEnCancelModal ? 'Reason for cancellation (optional)' : 'Lý do hủy đơn (không bắt buộc)' }}
                        </label>
                        <select id="thCancelReasonPreset" class="form-control th-cancel-select">
                            <option value="">{{ $isEnCancelModal ? '-- Select a reason --' : '-- Chọn lý do hủy --' }}</option>
                            @foreach($cancelPresets as $preset)
                                <option value="{{ $preset }}">{{ $preset }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group mb-0">
                        <label for="thCancelReasonCustom" class="th-cancel-label">
                            {{ $isEnCancelModal ? 'Additional note (optional)' : 'Ghi chú thêm (nếu có)' }}
                        </label>
                        <textarea id="thCancelReasonCustom" class="form-control th-cancel-textarea" rows="2" maxlength="255" placeholder="{{ $isEnCancelModal ? 'Enter details if needed...' : 'Nhập chi tiết thêm nếu cần...' }}"></textarea>
                    </div>
                </div>

                <div class="modal-footer th-cancel-modal-footer">
                    <button type="button" class="th-btn th-btn--ghost th-btn--sm" data-dismiss="modal">
                        {{ $isEnCancelModal ? 'Keep Order' : 'Giữ lại đơn' }}
                    </button>
                    <button type="submit" id="thCancelOrderSubmitBtn" class="th-btn th-btn--danger th-btn--sm">
                        <i class="fas fa-times-circle"></i>
                        <span>{{ $isEnCancelModal ? 'Confirm Cancel Order' : 'Xác nhận hủy đơn' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function() {
    if (window.__thCancelOrderBound) return;
    window.__thCancelOrderBound = true;

    var form = document.getElementById('thCancelOrderForm');
    var codeSpan = document.getElementById('thCancelOrderCode');
    var presetEl = document.getElementById('thCancelReasonPreset');
    var customEl = document.getElementById('thCancelReasonCustom');
    var finalEl = document.getElementById('thCancelReasonFinal');
    var submitBtn = document.getElementById('thCancelOrderSubmitBtn');
    var otherLabel = @json($isEnCancelModal ? 'Other reason' : 'Lý do khác');
    var submittingText = @json($isEnCancelModal ? 'Canceling...' : 'Đang hủy đơn...');

    document.addEventListener('click', function(e) {
        var btn = e.target.closest ? e.target.closest('.js-open-cancel-order') : null;
        if (!btn) return;
        e.preventDefault();

        var url = btn.getAttribute('data-cancel-url') || '';
        var orderId = btn.getAttribute('data-order-id') || '';
        if (!url || !form) return;

        form.setAttribute('action', url);
        if (codeSpan) codeSpan.textContent = orderId;
        if (presetEl) presetEl.value = '';
        if (customEl) customEl.value = '';
        if (finalEl) finalEl.value = '';
        if (submitBtn) submitBtn.disabled = false;

        if (window.jQuery && window.jQuery.fn && typeof window.jQuery.fn.modal === 'function') {
            window.jQuery('#thCancelOrderModal').modal('show');
        }
    });

    if (form) {
        form.addEventListener('submit', function() {
            var preset = presetEl ? (presetEl.value || '').trim() : '';
            var custom = customEl ? (customEl.value || '').trim() : '';
            var combined = '';
            if (preset && preset !== otherLabel && custom) {
                combined = preset + ' — ' + custom;
            } else if (custom) {
                combined = custom;
            } else if (preset && preset !== otherLabel) {
                combined = preset;
            } else if (preset) {
                combined = preset;
            }
            if (finalEl) finalEl.value = combined.slice(0, 255);
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>' + submittingText + '</span>';
            }
        });
    }
})();
</script>
