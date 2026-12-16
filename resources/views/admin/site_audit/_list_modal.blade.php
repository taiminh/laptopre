<style>
    .sa-modal-item { display: grid; grid-template-columns: 64px minmax(0, 1fr) auto; gap: 10px; align-items: center; padding: 10px 6px; border-bottom: 1px solid #f1f5f9; }
    .sa-modal-item img { width: 56px; height: 42px; object-fit: contain; border: 1px solid #e2e8f0; border-radius: 6px; background: #f8fafc; }
    .sa-modal-title { font-weight: 600; color: #0f172a; font-size: 13.5px; word-break: break-word; }
    .sa-modal-meta { font-size: 12.5px; color: #64748b; word-break: break-word; margin-top: 2px; }
    .sa-modal-edit-row { display: flex; align-items: center; gap: 6px; margin-top: 6px; flex-wrap: wrap; }
    .sa-modal-edit-input { flex: 1; min-width: 220px; height: 30px; padding: 3px 9px; font-size: 12.5px; border: 1px solid #cbd5e1; border-radius: 6px; color: #0f172a; background: #f8fafc; }
    .sa-modal-edit-input:focus { outline: none; border-color: #2563eb; background: #ffffff; }
    .sa-modal-actions { display: flex; flex-wrap: wrap; gap: 5px; justify-content: flex-end; align-items: center; }
    .sa-modal-item.is-fixed { background: #ecfdf5; border-radius: 8px; padding-left: 8px; padding-right: 8px; }
</style>

<div class="modal fade" id="saListModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document" style="max-width: 1080px;">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title font-weight-bold" id="saListTitle">Danh sách</h5>
                    <div class="text-muted" style="font-size: 12.5px;" id="saListGuide"></div>
                </div>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body" style="padding-top: 10px;">
                <div class="d-flex flex-wrap align-items-center justify-content-between mb-2" style="gap: 8px;">
                    <input type="text" class="form-control" id="saListSearch" placeholder="Lọc theo tên, ID, chi tiết..." style="max-width: 320px; border: 1px solid #cbd5e1; border-radius: 8px;">
                    <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                        <span class="text-muted" style="font-size: 13px;" id="saListCount"></span>
                        <a href="#" class="btn btn-outline-info btn-sm font-weight-bold" id="saListMediaLink" style="display:none;" target="_blank">
                            <i class="fas fa-compress-arrows-alt mr-1"></i> Mở trang Nén &amp; Khôi phục ảnh
                        </a>
                        <button type="button" class="btn btn-success btn-sm font-weight-bold" id="saListFixAll" style="display:none;">
                            <i class="fas fa-magic mr-1"></i> <span>Sửa tất cả (1 click)</span>
                        </button>
                        <a href="#" class="btn btn-outline-success btn-sm" id="saListCsv"><i class="fas fa-file-csv mr-1"></i> Tải CSV</a>
                    </div>
                </div>
                <div id="saListBody" style="max-height: 62vh; overflow-y: auto;"></div>
                <div class="d-flex align-items-center justify-content-between mt-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="saListPrev">&laquo; Trước</button>
                    <span class="text-muted" style="font-size: 13px;" id="saListPage"></span>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="saListNext">Sau &raquo;</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    var st = { url: null, page: 1, pages: 1, q: '', fixType: null, fixBtnLabel: 'Sửa tất cả (1 click)', changed: false };
    var applyUrl = @json(route('admin.site_audit.tool_apply'));
    var csrf = @json(csrf_token());
    var timer = null;
    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function(c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function load() {
        $('#saListBody').html('<div class="text-center text-muted py-4"><i class="fas fa-spinner fa-spin"></i> Đang tải...</div>');
        var sep = st.url.indexOf('?') === -1 ? '?' : '&';
        $.get(st.url + sep + 'page=' + st.page + '&q=' + encodeURIComponent(st.q), function(res) {
            if (!res || !res.success) { $('#saListBody').html('<div class="text-danger py-3">Không tải được danh sách.</div>'); return; }
            st.pages = res.pages;
            st.fixType = res.default_fix_type || null;
            st.fixBtnLabel = res.default_fix_btn || 'Sửa tất cả (1 click)';
            $('#saListTitle').text(res.label || 'Danh sách');
            $('#saListGuide').text(res.guide || '');
            $('#saListCount').text((res.total || 0).toLocaleString('vi-VN') + ' mục');
            $('#saListPage').text('Trang ' + res.page + ' / ' + res.pages);
            $('#saListPrev').prop('disabled', res.page <= 1);
            $('#saListNext').prop('disabled', res.page >= res.pages);
            if (res.media_url) {
                $('#saListMediaLink').attr('href', res.media_url).show();
            } else {
                $('#saListMediaLink').hide();
            }
            if (!res.items.length) {
                $('#saListFixAll').hide();
                $('#saListBody').html('<div class="text-center text-success font-weight-bold py-4"><i class="fas fa-check-circle mr-1"></i> Không còn mục lỗi nào!</div>');
                return;
            }
            var html = '';
            res.items.forEach(function(it) {
                if (it.fix_type && !st.fixType) st.fixType = it.fix_type;
                var thumb = it.image ? '<img src="' + esc(it.image) + '" loading="lazy" onerror="this.style.visibility=\'hidden\'">' : '<span class="text-muted" style="font-size:12px;">' + (it.id ? '#' + esc(it.id) : '') + '</span>';
                var a = '';
                if (it.fix_type && it.fix_id) {
                    var btnText = it.editable ? 'Áp dụng đề xuất' : 'Sửa ngay';
                    a += '<button type="button" class="btn btn-success btn-sm py-1 px-2 js-sa-fix-one" data-type="' + esc(it.fix_type) + '" data-id="' + esc(it.fix_id) + '"><i class="fas fa-magic mr-1"></i> ' + btnText + '</button>';
                }
                if (it.alt_action && it.alt_action.type && it.alt_action.id) {
                    a += '<button type="button" class="btn btn-warning btn-sm py-1 px-2 js-sa-alt-action" data-type="' + esc(it.alt_action.type) + '" data-id="' + esc(it.alt_action.id) + '"><i class="fas fa-bolt mr-1"></i> ' + esc(it.alt_action.label || 'Tùy chọn') + '</button>';
                }
                if (it.edit_url) a += '<a href="' + esc(it.edit_url) + '" target="_blank" class="btn btn-info btn-sm py-1 px-2"><i class="feather icon-edit"></i> Sửa tay</a>';
                if (it.view_url) a += '<a href="' + esc(it.view_url) + '" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm py-1 px-2"><i class="fas fa-external-link-alt"></i></a>';

                var editRow = '';
                if (it.editable && it.proposed != null) {
                    editRow = '<div class="sa-modal-edit-row"><span class="badge badge-light border">Đề xuất:</span><input type="text" class="sa-modal-edit-input" value="' + esc(it.proposed) + '"></div>';
                }

                html += '<div class="sa-modal-item"><div>' + thumb + '</div><div><div class="sa-modal-title">' + (it.id ? '#' + esc(it.id) + ' · ' : '') + esc(it.title) + '</div><div class="sa-modal-meta">' + esc(it.meta) + '</div>' + editRow + '</div><div class="sa-modal-actions">' + a + '</div></div>';
            });
            $('#saListFixAll span').text(st.fixBtnLabel);
            $('#saListFixAll').toggle(!!st.fixType);
            $('#saListBody').html(html);
        }).fail(function() { $('#saListBody').html('<div class="text-danger py-3">Lỗi kết nối khi tải danh sách.</div>'); });
    }
    $(document).on('click', '.js-sa-list', function() {
        st.url = $(this).data('url'); st.page = 1; st.q = '';
        $('#saListSearch').val('');
        $('#saListCsv').attr('href', $(this).data('csv') || '#').toggle(!!$(this).data('csv'));
        $('#saListModal').modal('show');
        load();
    });
    $(document).on('click', '.js-sa-fix-one, .js-sa-alt-action', function() {
        var $btn = $(this), type = $btn.data('type'), id = $btn.data('id');
        var $row = $btn.closest('.sa-modal-item');
        var $input = $row.find('.sa-modal-edit-input');
        var payload = { _token: csrf, type: type, ids: [id] };
        if ($btn.hasClass('js-sa-fix-one') && $input.length) {
            payload.custom_value = $input.val();
        }
        if (type === 'deactivate_product' && !confirm('Xác nhận tạm tắt sản phẩm trùng tên #' + id + ' (đã tự sao lưu)?')) {
            return;
        }
        var origHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
        $.post(applyUrl, payload, function(res) {
            if (res && res.success) {
                st.changed = true;
                $row.addClass('is-fixed');
                $btn.removeClass('btn-success btn-warning').addClass('btn-outline-success').html('<i class="fas fa-check"></i> Đã xong');
            } else {
                alert((res && res.message) || 'Không thể sửa mục này.');
                $btn.prop('disabled', false).html(origHtml);
            }
        }).fail(function() {
            alert('Lỗi kết nối khi áp dụng sửa.');
            $btn.prop('disabled', false).html(origHtml);
        });
    });
    $('#saListFixAll').on('click', function() {
        if (!st.fixType) return;
        if (!confirm('Áp dụng "' + st.fixBtnLabel + '" cho toàn bộ danh sách (hệ thống tự sao lưu dữ liệu cũ trước khi sửa)?')) return;
        var $btn = $(this);
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Đang xử lý...');
        $.post(applyUrl, { _token: csrf, type: st.fixType }, function(res) {
            $btn.prop('disabled', false).html('<i class="fas fa-magic mr-1"></i> <span>' + esc(st.fixBtnLabel) + '</span>');
            if (res && res.success) {
                st.changed = true;
                alert(res.message || 'Đã sửa thành công!');
                st.page = 1;
                load();
            } else {
                alert((res && res.message) || 'Không thể xử lý.');
            }
        }).fail(function() {
            $btn.prop('disabled', false).html('<i class="fas fa-magic mr-1"></i> <span>' + esc(st.fixBtnLabel) + '</span>');
            alert('Lỗi kết nối khi xử lý hàng loạt.');
        });
    });
    $(document).on('click', '.js-sa-quick-fix-all', function() {
        var $btn = $(this), type = $btn.data('type'), label = $btn.data('label') || 'các mục đang lỗi';
        if (!confirm('Áp dụng sửa 1-click cho ' + label + '?\n(Dữ liệu cũ được tự động sao lưu trước khi cập nhật.)')) return;
        var orig = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Đang sửa...');
        $.post(applyUrl, { _token: csrf, type: type }, function(res) {
            if (res && res.success) {
                alert(res.message || 'Đã xử lý xong!');
                window.location.reload();
            } else {
                alert((res && res.message) || 'Không thể xử lý.');
                $btn.prop('disabled', false).html(orig);
            }
        }).fail(function() {
            alert('Lỗi kết nối máy chủ.');
            $btn.prop('disabled', false).html(orig);
        });
    });
    $('#saListModal').on('hidden.bs.modal', function() {
        if (st.changed) { window.location.reload(); }
    });
    $('#saListPrev').on('click', function() { if (st.page > 1) { st.page--; load(); } });
    $('#saListNext').on('click', function() { if (st.page < st.pages) { st.page++; load(); } });
    $('#saListSearch').on('input', function() {
        var v = this.value; clearTimeout(timer);
        timer = setTimeout(function() { st.q = v; st.page = 1; load(); }, 350);
    });
})();
</script>
