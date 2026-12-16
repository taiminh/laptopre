@extends('templates.admin.master')
@section('content')
<style>
    .tl-page { font-size: 14px; color: #1e293b; }
    .tl-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; margin-bottom: 16px; box-shadow: 0 2px 10px rgba(15,23,42,.04); }
    .tl-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; padding: 14px 20px; border-bottom: 1px solid #e2e8f0; }
    .tl-head h5 { margin: 0; font-size: 16px; font-weight: 700; color: #0f172a; }
    .tl-head p { margin: 3px 0 0; font-size: 12.5px; color: #64748b; }
    .tl-body { padding: 14px 20px 18px; }
    .tl-count { font-size: 22px; font-weight: 800; }
    .is-good { color: #059669; } .is-mid { color: #d97706; } .is-bad { color: #dc2626; }
    .tl-preview { display: none; margin-top: 12px; max-height: 420px; overflow-y: auto; border: 1px solid #e2e8f0; border-radius: 9px; }
    table.tl-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    table.tl-table th { position: sticky; top: 0; background: #f1f5f9; color: #334155; font-size: 12.5px; font-weight: 700; padding: 8px 10px; border-bottom: 2px solid #cbd5e1; text-align: left; z-index: 1; }
    table.tl-table td { padding: 8px 10px; border-top: 1px solid #e2e8f0; vertical-align: top; }
    .tl-before { color: #94a3b8; text-decoration: line-through; }
    .tl-after { color: #166534; font-weight: 600; }
    .tl-textarea { width: 100%; min-height: 230px; font-family: Consolas, monospace; font-size: 13px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 10px; }
    .tl-out { white-space: pre-wrap; font-family: Consolas, monospace; font-size: 12.5px; background: #0f172a; color: #e2e8f0; border-radius: 8px; padding: 10px 12px; max-height: 260px; overflow-y: auto; display: none; margin-top: 10px; }
    .tl-switch { display: flex; align-items: flex-start; gap: 10px; padding: 10px 0; border-bottom: 1px solid #f1f5f9; }
    .tl-switch input { width: 18px; height: 18px; margin-top: 2px; }
</style>

<div class="pcoded-main-container tl-page">
    <div class="pcoded-content">
        <div class="page-header">
            <div class="page-block">
                <ul class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.site_audit.index') }}">Kiểm tra SEO</a></li>
                    <li class="breadcrumb-item">Công cụ khắc phục</li>
                </ul>
            </div>
        </div>
        @include('errors.msg')
        @include('admin.site_audit._nav', ['tab' => 'tools'])

        <div class="alert alert-light border" style="font-size: 13px;">
            <i class="fas fa-shield-alt text-primary mr-1"></i>
            Mọi công cụ đều có <strong>Xem trước</strong> trước khi áp dụng, chỉ sửa các mục đang thiếu/lỗi (không ghi đè nội dung đã nhập tay) và <strong>tự sao lưu dữ liệu cũ</strong> vào <code>storage/app/seo-fix-backups</code>.
        </div>

        <!-- 1. Mô tả SEO sản phẩm -->
        <div class="tl-card">
            <div class="tl-head">
                <div>
                    <h5><i class="fas fa-align-left text-primary mr-1"></i> 1. Tạo Meta Description cho sản phẩm thiếu / quá ngắn</h5>
                    <p>Ghép tên + 4 dòng cấu hình chung + cam kết bán hàng thành mô tả 120–158 ký tự.</p>
                </div>
                <div class="d-flex align-items-center" style="gap: 10px;">
                    <span class="tl-count {{ $descCount ? 'is-bad' : 'is-good' }}">{{ number_format($descCount) }}</span>
                    <button class="btn btn-outline-primary btn-sm js-tl-preview" data-type="product_desc">Xem trước</button>
                    <button class="btn btn-success btn-sm js-tl-apply" data-type="product_desc" {{ $descCount ? '' : 'disabled' }}>Áp dụng tất cả</button>
                </div>
            </div>
            <div class="tl-body pt-0"><div class="tl-preview" id="pv-product_desc"></div></div>
        </div>

        <!-- 2. Title / Description danh mục -->
        <div class="tl-card">
            <div class="tl-head">
                <div>
                    <h5><i class="fas fa-folder-open text-primary mr-1"></i> 2. Bổ sung Title SEO / Description SEO cho danh mục đang thiếu</h5>
                    <p>Mẫu: "Laptop Dell Latitude chính hãng, giá tốt | Thanh Hương" + mô tả 150 ký tự. Chỉ điền ô đang trống.</p>
                </div>
                <div class="d-flex align-items-center" style="gap: 10px;">
                    <span class="tl-count {{ $catCount ? 'is-bad' : 'is-good' }}">{{ number_format($catCount) }}</span>
                    <button class="btn btn-outline-primary btn-sm js-tl-preview" data-type="category_seo">Xem trước</button>
                    <button class="btn btn-success btn-sm js-tl-apply" data-type="category_seo" {{ $catCount ? '' : 'disabled' }}>Áp dụng tất cả</button>
                </div>
            </div>
            <div class="tl-body pt-0"><div class="tl-preview" id="pv-category_seo"></div></div>
        </div>

        <!-- 3. Slug -->
        <div class="tl-card">
            <div class="tl-head">
                <div>
                    <h5><i class="fas fa-link text-primary mr-1"></i> 3. Chuẩn hoá đường dẫn sản phẩm (viết HOA / trùng slug)</h5>
                    <p>Chuyển về chữ thường a-z0-9-, slug trùng thêm hậu tố -ID. <strong>Tự tạo chuyển hướng 301</strong> từ URL cũ sang URL mới nên không mất thứ hạng.</p>
                </div>
                <div class="d-flex align-items-center" style="gap: 10px;">
                    <span class="tl-count {{ $slugCount ? 'is-bad' : 'is-good' }}">{{ number_format($slugCount) }}</span>
                    <button class="btn btn-outline-primary btn-sm js-tl-preview" data-type="slugs">Xem trước</button>
                    <button class="btn btn-success btn-sm js-tl-apply" data-type="slugs" {{ $slugCount ? '' : 'disabled' }}>Áp dụng tất cả</button>
                </div>
            </div>
            <div class="tl-body pt-0"><div class="tl-preview" id="pv-slugs"></div></div>
        </div>

        <!-- 3b. URL cấu hình (sitemap/URL sản phẩm) -->
        <div class="tl-card">
            <div class="tl-head">
                <div>
                    <h5><i class="fas fa-link text-primary mr-1"></i> 3b. URL sản phẩm trùng / quá dài (theo cấu hình)</h5>
                    <p>URL sản phẩm &amp; sitemap lấy từ slug của <strong>cấu hình</strong>. Công cụ chuyển về chữ thường, cắt URL dài &gt; {{ \App\Services\SeoFixService::CONFIG_SLUG_MAX }} ký tự về ≤ {{ \App\Services\SeoFixService::CONFIG_SLUG_TARGET }} ký tự, và thêm hậu tố duy nhất để không bao giờ trùng. Tự tạo <strong>301 (VI + EN)</strong> từ URL cũ.</p>
                    <div class="d-flex align-items-center mt-1" style="gap: 8px;">
                        <label class="mb-0 font-weight-bold" for="tlSlugMode" style="font-size: 13px;">Hậu tố:</label>
                        <select id="tlSlugMode" class="form-control" style="max-width: 360px; border: 1px solid #cbd5e1;">
                            <option value="id" selected>-ID cấu hình (duy nhất toàn site — khuyên dùng)</option>
                            <option value="stt">-STT cấu hình trong sản phẩm (1, 2, 3…)</option>
                        </select>
                    </div>
                </div>
                <div class="d-flex align-items-center" style="gap: 10px;">
                    <span class="tl-count {{ $cfgSlugCount ? 'is-bad' : 'is-good' }}">{{ number_format($cfgSlugCount) }}</span>
                    <button class="btn btn-outline-primary btn-sm js-tl-preview" data-type="config_slugs">Xem trước</button>
                    <button class="btn btn-success btn-sm js-tl-apply" data-type="config_slugs" {{ $cfgSlugCount ? '' : 'disabled' }}>Áp dụng tất cả</button>
                </div>
            </div>
            <div class="tl-body pt-0"><div class="tl-preview" id="pv-config_slugs"></div></div>
        </div>

        <!-- 3c. Đánh giá tự sinh -->
        <div class="tl-card">
            <div class="tl-head">
                <div>
                    <h5><i class="fas fa-star-half-alt text-primary mr-1"></i> 3c. Đánh giá tự sinh (không phải khách thật)</h5>
                    <p>Các đánh giá do hệ thống tự tạo (không SĐT, không email) đã được ẩn khỏi website &amp; dữ liệu có cấu trúc. Xoá chúng để điểm sao chỉ phản ánh khách thật. Dữ liệu được sao lưu trước khi xoá.</p>
                </div>
                <div class="d-flex align-items-center" style="gap: 10px;">
                    <span class="tl-count {{ $autoReviewCount ? 'is-bad' : 'is-good' }}">{{ number_format($autoReviewCount) }}</span>
                    <button class="btn btn-outline-primary btn-sm js-tl-preview" data-type="auto_reviews">Xem trước</button>
                    <button class="btn btn-danger btn-sm js-tl-apply" data-type="auto_reviews" {{ $autoReviewCount ? '' : 'disabled' }}>Xoá tất cả</button>
                </div>
            </div>
            <div class="tl-body pt-0"><div class="tl-preview" id="pv-auto_reviews"></div></div>
        </div>

        <div class="row">
            <!-- 4. Chuyển hướng -->
            <div class="col-lg-6">
                <div class="tl-card">
                    <div class="tl-head">
                        <div>
                            <h5><i class="fas fa-random text-primary mr-1"></i> 4. Chuyển hướng SEO</h5>
                            <p>Bảng "Chuyển hướng 301" hiện có {{ number_format($redirectCount) }} dòng — trước đây chỉ lưu trong Admin, chưa có tác dụng ngoài website.</p>
                        </div>
                        <a href="{{ route('admin.redirect.index') }}" class="btn btn-outline-secondary btn-sm">Quản lý chuyển hướng</a>
                    </div>
                    <div class="tl-body">
                        <form method="post" action="{{ route('admin.site_audit.save_settings') }}">
                            @csrf
                            <label class="tl-switch">
                                <input type="checkbox" name="apply_redirects" value="1" {{ !empty($settings['apply_redirects']) ? 'checked' : '' }}>
                                <span><strong>Áp dụng bảng Chuyển hướng 301 ra ngoài website</strong><br><small class="text-muted">URL cũ (from) tự chuyển 301 sang URL mới (to). Bắt buộc bật khi dùng công cụ chuẩn hoá slug.</small></span>
                            </label>
                            <label class="tl-switch">
                                <input type="checkbox" name="product_redirect_301" value="1" {{ !empty($settings['product_redirect_301']) ? 'checked' : '' }}>
                                <span><strong>Dùng 301 khi URL sản phẩm chuyển sang URL cấu hình</strong><br><small class="text-muted">Hiện tại /laptop/ten-san-pham → /laptop/ten-cau-hinh đang là 302 (tạm thời). 301 giúp Google dồn điểm SEO về 1 URL. Lưu ý: trình duyệt sẽ ghi nhớ 301, nếu sau này đổi cấu hình mặc định thì URL cấu hình cũ vẫn mở được bình thường.</small></span>
                            </label>
                            <button class="btn btn-primary btn-sm mt-2"><i class="fas fa-save mr-1"></i> Lưu cài đặt</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- 5. Robots -->
            <div class="col-lg-6">
                <div class="tl-card">
                    <div class="tl-head">
                        <div>
                            <h5><i class="fas fa-robot text-primary mr-1"></i> 5. robots.txt</h5>
                            <p>{{ stripos($robots, 'sitemap:') === false ? 'Đang thiếu dòng Sitemap và chưa chặn trang quản trị / giỏ hàng.' : 'Đã có khai báo Sitemap.' }}</p>
                        </div>
                        <button type="button" class="btn btn-outline-primary btn-sm" id="tlRobotsRec">Dùng mẫu khuyến nghị</button>
                    </div>
                    <div class="tl-body">
                        <form method="post" action="{{ route('admin.site_audit.save_robots') }}" onsubmit="return confirm('Lưu nội dung robots.txt mới? Bản cũ sẽ được sao lưu.');">
                            @csrf
                            <textarea name="content" class="tl-textarea" id="tlRobotsText">{{ $robots }}</textarea>
                            <button class="btn btn-primary btn-sm mt-2"><i class="fas fa-save mr-1"></i> Lưu robots.txt</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- 6. Nén ảnh -->
        <div class="tl-card">
            <div class="tl-head">
                <div>
                    <h5><i class="fas fa-compress-arrows-alt text-primary mr-1"></i> 6. Nén ảnh nặng (&gt; 200KB)</h5>
                    <p>Chạy lệnh có sẵn <code>media:optimize-images</code> theo từng lô nhỏ: slide → WebP, ảnh đại diện/banner → JPG &lt; 200KB, tự cập nhật đường dẫn trong DB. Nên chạy "Mô phỏng" trước.</p>
                </div>
            </div>
            <div class="tl-body">
                <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                    <select id="tlImgScope" class="form-control" style="max-width: 220px; border: 1px solid #cbd5e1;">
                        <option value="banners">Banner / Slide trang chủ</option>
                        <option value="avatars" selected>Ảnh đại diện sản phẩm</option>
                        <option value="slides">Ảnh gallery sản phẩm</option>
                        <option value="others">Ảnh khác (tin tức, danh mục)</option>
                    </select>
                    <select id="tlImgLimit" class="form-control" style="max-width: 140px; border: 1px solid #cbd5e1;">
                        <option value="10">10 ảnh/lần</option>
                        <option value="20" selected>20 ảnh/lần</option>
                        <option value="50">50 ảnh/lần</option>
                    </select>
                    <button class="btn btn-outline-primary btn-sm js-tl-img" data-dry="1"><i class="fas fa-vial mr-1"></i> Mô phỏng (không sửa file)</button>
                    <button class="btn btn-warning btn-sm js-tl-img" data-dry="0"><i class="fas fa-compress mr-1"></i> Nén thật</button>
                </div>
                <div class="tl-out" id="tlImgOut"></div>
                <div class="text-muted mt-2" style="font-size: 12.5px;">Tự động hoàn toàn: đặt <code>MEDIA_CRON_ENABLED=true</code> trong cấu hình server, cron sẽ nén 100 ảnh mỗi 5 phút. <a href="{{ route('admin.media_optimize.index') }}" class="ml-1 font-weight-bold">Xem lịch sử cron nén ảnh &rarr;</a></div>
            </div>
        </div>

        <!-- 7. Sao lưu -->
        @if (count($backups))
        <div class="tl-card">
            <div class="tl-head"><h5><i class="fas fa-history text-primary mr-1"></i> Các bản sao lưu trước khi sửa</h5></div>
            <div class="tl-body">
                <table class="tl-table">
                    <thead><tr><th>File</th><th style="width: 160px;">Thời gian</th><th style="width: 110px;">Dung lượng</th></tr></thead>
                    <tbody>
                        @foreach ($backups as $b)
                            <tr><td><code>storage/app/seo-fix-backups/{{ $b['name'] }}</code></td><td>{{ $b['time'] }}</td><td>{{ number_format($b['size'] / 1024, 1) }} KB</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
</div>

<script>
(function() {
    var CSRF = '{{ csrf_token() }}';
    var ROBOTS_REC = @json($robotsRec);
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function(c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

    $('.js-tl-preview').on('click', function() {
        var type = $(this).data('type'), $pv = $('#pv-' + type);
        if ($pv.is(':visible')) { $pv.slideUp(150); return; }
        $pv.html('<div class="p-3 text-muted"><i class="fas fa-spinner fa-spin"></i> Đang tạo bản xem trước...</div>').slideDown(150);
        $.get("{{ route('admin.site_audit.tool_preview') }}", { type: type, mode: $('#tlSlugMode').val() }, function(res) {
            if (!res || !res.success) { $pv.html('<div class="p-3 text-danger">Không tải được.</div>'); return; }
            if (!res.rows.length) { $pv.html('<div class="p-3 text-success font-weight-bold">Không còn mục nào cần sửa.</div>'); return; }
            var h = '<table class="tl-table"><thead><tr><th style="width:36px;"><input type="checkbox" class="js-tl-all" checked></th><th style="width:30%;">Đối tượng</th><th>Trước</th><th>Sau khi sửa</th><th style="width:70px;"></th></tr></thead><tbody>';
            res.rows.forEach(function(r) {
                h += '<tr><td><input type="checkbox" class="js-tl-id" value="' + r.id + '" checked></td><td><strong>#' + r.id + '</strong> ' + esc(r.title) + '</td><td class="tl-before">' + esc(r.before) + '</td><td class="tl-after">' + esc(r.after) + '</td><td><a href="' + esc(r.edit_url) + '" target="_blank" class="btn btn-outline-info btn-sm py-0 px-2">Sửa</a></td></tr>';
            });
            h += '</tbody></table><div class="p-2 border-top bg-light d-flex justify-content-between align-items-center"><small class="text-muted">Hiển thị tối đa 300 mục đầu.</small><button class="btn btn-success btn-sm js-tl-apply-selected" data-type="' + type + '">Áp dụng các mục đã chọn</button></div>';
            $pv.html(h);
        });
    });

    $(document).on('change', '.js-tl-all', function() { $(this).closest('table').find('.js-tl-id').prop('checked', this.checked); });

    function apply(type, ids, $btn) {
        var data = { _token: CSRF, type: type, mode: $('#tlSlugMode').val() };
        if (ids) data.ids = ids;
        $btn.prop('disabled', true);
        $.post("{{ route('admin.site_audit.tool_apply') }}", data, function(res) {
            alert((res && res.message) || 'Đã áp dụng');
            window.location.reload();
        }).fail(function(x) {
            $btn.prop('disabled', false);
            alert((x.responseJSON && x.responseJSON.message) || 'Có lỗi khi áp dụng');
        });
    }

    $('.js-tl-apply').on('click', function() {
        var type = $(this).data('type');
        if (!confirm('Áp dụng cho TẤT CẢ mục đang lỗi? Dữ liệu cũ sẽ được sao lưu.')) return;
        apply(type, null, $(this));
    });
    $(document).on('click', '.js-tl-apply-selected', function() {
        var type = $(this).data('type');
        var ids = $('#pv-' + type + ' .js-tl-id:checked').map(function() { return this.value; }).get();
        if (!ids.length) { alert('Chưa chọn mục nào'); return; }
        if (!confirm('Áp dụng cho ' + ids.length + ' mục đã chọn?')) return;
        apply(type, ids, $(this));
    });

    $('#tlRobotsRec').on('click', function() { $('#tlRobotsText').val(ROBOTS_REC); });

    $('.js-tl-img').on('click', function() {
        var dry = $(this).data('dry') == 1;
        if (!dry && !confirm('Nén thật sẽ thay đổi file ảnh và đường dẫn trong DB. Tiếp tục?')) return;
        var $b = $(this), $o = $('#tlImgOut');
        $('.js-tl-img').prop('disabled', true);
        $o.show().text('Đang chạy...');
        $.ajax({
            url: "{{ route('admin.site_audit.optimize_images') }}", type: 'POST', timeout: 600000,
            data: { _token: CSRF, scope: $('#tlImgScope').val(), limit: $('#tlImgLimit').val(), dry_run: dry ? 1 : 0 },
            success: function(res) { $o.text((res && res.output) || (res && res.message) || 'Xong'); },
            error: function(x) { $o.text((x.responseJSON && x.responseJSON.message) || 'Lỗi hoặc hết thời gian chờ.'); },
            complete: function() { $('.js-tl-img').prop('disabled', false); }
        });
    });
})();
</script>
@endsection
