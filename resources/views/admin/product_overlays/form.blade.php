@extends('templates.admin.master')
@section('content')
@php
    $isEdit = $overlay->exists;
    $frameVal = old('frame_image', $overlay->frame_image);
    $badgeVal = old('badge_image', $overlay->badge_image);
    $codesVal = old('product_codes', $overlay->product_codes);
    $hasPrivOpen = $isEdit ? $overlay->hasPrivilegeBox() : (old('privilege_title') || old('privilege_content'));
@endphp
<style>
    .ppo-lbl { display:block; font-size:12.5px; font-weight:600; color:#344054; margin-bottom:6px; }
    .ppo-help { font-size:11.5px; color:#667085; margin-top:4px; line-height:1.45; }
    .ppo-preview-stage {
        border: 1px solid #e4e7ec; border-radius: 12px; background: #f8fafc; padding: 14px;
    }
    .ppo-preview-card {
        width: 210px; margin: 0 auto; background: #ffffff; border: 1px solid #93c5fd;
        border-radius: 10px; overflow: hidden; box-shadow: 0 2px 8px rgba(16, 24, 40, 0.06);
    }
    .ppo-preview-card-img {
        position: relative; height: 170px; background: #ffffff;
        display: flex; align-items: center; justify-content: center; padding: 8px 8px 46px;
        overflow: hidden;
    }
    .ppo-preview-card-img .sample-laptop {
        max-width: 90%; max-height: 100%; object-fit: contain; position: relative; z-index: 1;
    }
    .ppo-preview-card-img .overlay-frame {
        position: absolute; left: 0; right: 0; bottom: 0; width: 100%; height: auto;
        max-height: 100%; object-fit: contain; object-position: center bottom;
        pointer-events: none; z-index: 2;
    }
    .ppo-preview-detail {
        position: relative; width: 100%; height: 210px; background: #ffffff;
        border: 1px solid #e4e7ec; border-radius: 10px; overflow: hidden;
        display: flex; align-items: center; justify-content: center;
    }
    .ppo-preview-detail .sample-laptop {
        max-width: 78%; max-height: 78%; object-fit: contain;
        transform: scale(0.88); transform-origin: 42% 58%;
    }
    .ppo-preview-detail .overlay-badge {
        position: absolute; top: 6px; right: 6px; width: 88px; height: 88px;
        object-fit: contain; pointer-events: none;
        filter: drop-shadow(0 3px 8px rgba(0, 0, 0, 0.18));
    }
    .ppo-check-list { display: flex; flex-direction: column; gap: 6px; margin-top: 10px; }
    .ppo-check-row {
        display: flex; align-items: flex-start; justify-content: space-between; gap: 10px;
        padding: 8px 10px; border-radius: 8px; border: 1px solid #e4e7ec; background: #ffffff; font-size: 12.5px;
    }
    .ppo-check-row.is-ok { border-color: #abefc6; background: #f6fef9; }
    .ppo-check-row.is-miss { border-color: #fecdca; background: #fffbfa; }
    .ppo-switch-row {
        display: flex; align-items: center; justify-content: space-between; gap: 12px;
        padding: 10px 0; border-bottom: 1px solid #f2f4f7;
    }
    .ppo-switch-row:last-child { border-bottom: 0; padding-bottom: 0; }
</style>

<div class="pcoded-main-container">
    <div class="pcoded-content">
        <div class="adm-page-hd">
            <div>
                <h1 class="adm-page-title">{{ $isEdit ? ('Chỉnh sửa: ' . $overlay->name) : 'Thêm Frame & Badge Khuyến mãi' }}</h1>
                <p class="adm-page-sub">Nhập sẵn đường dẫn ảnh Frame (ngoài Trang chủ &amp; Danh mục), ảnh Badge (trong Trang chi tiết) và danh sách mã sản phẩm áp dụng.</p>
            </div>
            <a href="{{ route('admin.product_overlay.index') }}" class="adm-btn">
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

        <form method="POST" action="{{ $isEdit ? route('admin.product_overlay.update', $overlay->id) : route('admin.product_overlay.store') }}">
            @csrf
            <div class="row">
                <div class="col-lg-8">
                    {{-- 1. THÔNG TIN CHƯƠNG TRÌNH & ĐƯỜNG DẪN ẢNH --}}
                    <div class="adm-card">
                        <div class="adm-card-hd">
                            <h5><i class="feather icon-image text-primary"></i> Thông tin &amp; Đường dẫn ảnh (không cần upload)</h5>
                        </div>
                        <div class="adm-card-bd">
                            <div class="mb-3">
                                <label class="ppo-lbl">Tên chương trình <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="adm-input" value="{{ old('name', $overlay->name) }}" placeholder="VD: GIGABYTE AI — Quà tặng trị giá 900.000₫" required>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="ppo-lbl">Đường dẫn ảnh Frame <span style="font-weight:500;color:#667085;">(Trang chủ &amp; Danh mục)</span></label>
                                    <input type="text" name="frame_image" id="ppoFrameInput" class="adm-input" value="{{ $frameVal }}" placeholder="/templates/laptopre/assets/images/gigabyte/frame.png">
                                    <div class="ppo-help">Dán đường dẫn tương đối bắt đầu bằng <code>/</code>. Hiển thị sát mép dưới ảnh trên thẻ sản phẩm ở Trang chủ, Danh mục, Tìm kiếm &amp; SP tương tự.</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="ppo-lbl">Đường dẫn ảnh Badge <span style="font-weight:500;color:#667085;">(Trang chi tiết SP)</span></label>
                                    <input type="text" name="badge_image" id="ppoBadgeInput" class="adm-input" value="{{ $badgeVal }}" placeholder="/templates/laptopre/assets/images/gigabyte/badge.png">
                                    <div class="ppo-help">Dán đường dẫn tương đối bắt đầu bằng <code>/</code>. Hiển thị gọn ở góc trên-phải gallery ảnh trong trang Chi tiết sản phẩm.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 2. DANH SÁCH MÃ SẢN PHẨM (SKU) --}}
                    <div class="adm-card">
                        <div class="adm-card-hd">
                            <h5><i class="feather icon-tag text-primary"></i> Danh sách mã sản phẩm áp dụng</h5>
                            <button type="button" id="ppoCheckCodesBtn" class="adm-btn is-sm">
                                <i class="feather icon-search"></i> Kiểm tra mã khớp trên web
                            </button>
                        </div>
                        <div class="adm-card-bd">
                            <label class="ppo-lbl">Nhập mã sản phẩm (SKU) <span class="text-danger">*</span></label>
                            <textarea name="product_codes" id="ppoCodesInput" rows="6" class="adm-textarea" required placeholder="Nhập mỗi dòng 1 mã hoặc cách nhau bằng dấu phẩy (,), ví dụ:&#10;9LJR2VNF83SH&#10;9LJR2VNF93SH&#10;9MJR2VNF93SH" style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:13px;">{{ $codesVal }}</textarea>
                            <div class="ppo-help">
                                Hệ thống tự chuẩn hóa chữ in hoa, loại trùng và ưu tiên khớp trên <code>configs.masanpham</code> trước, sau đó mới đối chiếu tên sản phẩm &amp; slug cấu hình.
                            </div>
                            <div id="ppoCheckResult" class="mt-2"></div>
                        </div>
                    </div>

                    {{-- 3. KHỐI ĐẶC QUYỀN TRONG TRANG CHI TIẾT (TÙY CHỌN) --}}
                    <div class="adm-card">
                        <div class="adm-card-hd" style="cursor:pointer;" onclick="togglePrivilegePanel()">
                            <h5><i class="fas fa-gift text-primary"></i> Hộp Đặc quyền / Quà tặng trong Trang chi tiết <span style="font-weight:400;font-size:12px;color:#667085;">(Tùy chọn — bỏ trống nếu chỉ gắn ảnh)</span></h5>
                            <span id="ppoPrivToggleTxt" style="font-size:12px;font-weight:600;color:#0159a0;">{{ $hasPrivOpen ? 'Thu gọn' : 'Mở cấu hình' }}</span>
                        </div>
                        <div class="adm-card-bd" id="ppoPrivBody" style="{{ $hasPrivOpen ? '' : 'display:none;' }}">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="ppo-lbl">Tiêu đề Đặc quyền (VI)</label>
                                    <input type="text" name="privilege_title" class="adm-input" value="{{ old('privilege_title', $overlay->privilege_title) }}" placeholder="VD: ĐẶC QUYỀN GIGABYTE — QUÀ TẶNG TRỊ GIÁ 900.000₫:">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="ppo-lbl">Tiêu đề Đặc quyền (EN — tùy chọn)</label>
                                    <input type="text" name="privilege_title_en" class="adm-input" value="{{ old('privilege_title_en', $overlay->privilege_title_en) }}" placeholder="VD: GIGABYTE EXCLUSIVE — FREE GIFTS WORTH 900,000 VND:">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="ppo-lbl">Danh sách quà tặng / quyền lợi (VI — mỗi dòng 1 ý)</label>
                                    <textarea name="privilege_content" rows="3" class="adm-textarea" placeholder="Voucher Got It 500.000₫.&#10;Đế tản nhiệt laptop.">{{ old('privilege_content', $overlay->privilege_content) }}</textarea>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="ppo-lbl">Danh sách quà tặng (EN — tùy chọn)</label>
                                    <textarea name="privilege_content_en" rows="3" class="adm-textarea" placeholder="500,000 VND Got It Voucher.&#10;Laptop cooling pad.">{{ old('privilege_content_en', $overlay->privilege_content_en) }}</textarea>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="ppo-lbl">Ghi chú thời gian / điều kiện (VI)</label>
                                    <input type="text" name="privilege_note" class="adm-input" value="{{ old('privilege_note', $overlay->privilege_note) }}" placeholder="VD: Áp dụng từ 10/12/2026 – 10/01/2027">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="ppo-lbl">Ghi chú (EN — tùy chọn)</label>
                                    <input type="text" name="privilege_note_en" class="adm-input" value="{{ old('privilege_note_en', $overlay->privilege_note_en) }}" placeholder="VD: Valid 10/12/2026 – 10/01/2027">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="ppo-lbl">Link đăng ký nhận quà (tùy chọn)</label>
                                    <input type="text" name="register_url" class="adm-input" value="{{ old('register_url', $overlay->register_url) }}" placeholder="https://gigabyte.vnpromotion.com/xmas">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="ppo-lbl">Link bài viết "(Xem chi tiết)" (tùy chọn)</label>
                                    <input type="text" name="detail_url" class="adm-input" value="{{ old('detail_url', $overlay->detail_url) }}" placeholder="/tin-tuc/mua-laptop-gigabyte-nhan-qua-den-1400000d-301">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- CỘT PHẢI: XEM TRƯỚC & THIẾT LẬP HIỂN THỊ --}}
                <div class="col-lg-4">
                    <div class="adm-card">
                        <div class="adm-card-hd">
                            <h5><i class="feather icon-eye text-primary"></i> Xem trước hiển thị</h5>
                        </div>
                        <div class="adm-card-bd">
                            <div class="ppo-preview-stage mb-3">
                                <div style="font-size:11.5px;font-weight:700;color:#475467;text-transform:uppercase;letter-spacing:.03em;margin-bottom:8px;">1. Ngoài Trang chủ &amp; Danh mục (Frame)</div>
                                <div class="ppo-preview-card">
                                    <div class="ppo-preview-card-img">
                                        <img src="/templates/laptopre/assets/images/default-laptop.jpg" alt="Mẫu" class="sample-laptop">
                                        <img id="ppoPreviewFrameImg" src="{{ $frameVal ? \App\Model\ProductPromoOverlay::normalizeAssetPath($frameVal) : '' }}" alt="Frame" class="overlay-frame" style="{{ $frameVal ? '' : 'display:none;' }}">
                                    </div>
                                    <div style="padding:8px 10px;border-top:1px solid #f2f4f7;">
                                        <div style="font-size:12px;font-weight:600;color:#101828;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Laptop Gaming Gigabyte AI</div>
                                        <div style="font-size:13px;font-weight:700;color:#d92d20;margin-top:2px;">25.990.000₫</div>
                                    </div>
                                </div>
                            </div>

                            <div class="ppo-preview-stage">
                                <div style="font-size:11.5px;font-weight:700;color:#475467;text-transform:uppercase;letter-spacing:.03em;margin-bottom:8px;">2. Trong Trang chi tiết (Badge)</div>
                                <div class="ppo-preview-detail">
                                    <img src="/templates/laptopre/assets/images/default-laptop.jpg" alt="Mẫu" class="sample-laptop">
                                    <img id="ppoPreviewBadgeImg" src="{{ $badgeVal ? \App\Model\ProductPromoOverlay::normalizeAssetPath($badgeVal) : '' }}" alt="Badge" class="overlay-badge" style="{{ $badgeVal ? '' : 'display:none;' }}">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="adm-card">
                        <div class="adm-card-hd">
                            <h5><i class="feather icon-clock text-primary"></i> Trạng thái &amp; Thời gian</h5>
                        </div>
                        <div class="adm-card-bd">
                            <div class="ppo-switch-row">
                                <div>
                                    <div style="font-weight:600;font-size:13px;color:#101828;">Kích hoạt hiển thị</div>
                                    <div style="font-size:11.5px;color:#667085;">Bật để áp dụng ngay ngoài website</div>
                                </div>
                                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $overlay->is_active ? 1 : 0) ? 'checked' : '' }} style="width:18px;height:18px;accent-color:#0159a0;cursor:pointer;">
                            </div>

                            <div class="mt-3 mb-3">
                                <label class="ppo-lbl">Độ ưu tiên</label>
                                <input type="number" name="priority" class="adm-input" min="0" max="9999" value="{{ old('priority', $overlay->priority ?? 10) }}">
                                <div class="ppo-help">Số lớn ưu tiên trước nếu 1 mã SKU nằm trong nhiều chương trình.</div>
                            </div>

                            <div class="mb-3">
                                <label class="ppo-lbl">Bắt đầu hiệu lực (tùy chọn)</label>
                                <input type="datetime-local" name="start_at" class="adm-input" value="{{ old('start_at', $overlay->start_at ? $overlay->start_at->format('Y-m-d\TH:i') : '') }}">
                            </div>

                            <div class="mb-3">
                                <label class="ppo-lbl">Kết thúc hiệu lực (tùy chọn)</label>
                                <input type="datetime-local" name="end_at" class="adm-input" value="{{ old('end_at', $overlay->end_at ? $overlay->end_at->format('Y-m-d\TH:i') : '') }}">
                                <div class="ppo-help">Để trống nếu muốn chạy liên tục cho đến khi tự tắt.</div>
                            </div>

                            <button type="submit" class="adm-btn is-primary w-100 justify-content-center" style="height:40px;font-size:13.5px;">
                                <i class="feather icon-check"></i> {{ $isEdit ? 'Lưu thay đổi' : 'Lưu & Áp dụng ngay' }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    function normalizePreviewPath(val) {
        var v = String(val || '').trim().replace(/\\/g, '/');
        if (!v) return '';
        v = v.replace(/^https?:\/\/(www\.)?(laptopre\.vn|winshop\.vn)/i, '');
        if (!/^https?:\/\//i.test(v) && v.charAt(0) !== '/') {
            v = '/' + v;
        }
        return v;
    }

    function bindImagePreview(inputId, imgId) {
        var input = document.getElementById(inputId);
        var img = document.getElementById(imgId);
        if (!input || !img) return;
        function sync() {
            var src = normalizePreviewPath(input.value);
            if (!src) {
                img.style.display = 'none';
                img.removeAttribute('src');
                return;
            }
            img.src = src;
            img.style.display = '';
        }
        input.addEventListener('input', sync);
        input.addEventListener('change', sync);
        img.addEventListener('error', function () {
            img.style.display = 'none';
        });
    }

    function togglePrivilegePanel() {
        var body = document.getElementById('ppoPrivBody');
        var txt = document.getElementById('ppoPrivToggleTxt');
        if (!body) return;
        var hidden = (body.style.display === 'none');
        body.style.display = hidden ? '' : 'none';
        if (txt) txt.textContent = hidden ? 'Thu gọn' : 'Mở cấu hình';
    }

    document.addEventListener('DOMContentLoaded', function () {
        bindImagePreview('ppoFrameInput', 'ppoPreviewFrameImg');
        bindImagePreview('ppoBadgeInput', 'ppoPreviewBadgeImg');

        var checkBtn = document.getElementById('ppoCheckCodesBtn');
        var codesInput = document.getElementById('ppoCodesInput');
        var resultBox = document.getElementById('ppoCheckResult');

        if (checkBtn && codesInput && resultBox) {
            checkBtn.addEventListener('click', function () {
                var raw = codesInput.value.trim();
                if (!raw) {
                    resultBox.innerHTML = '<div style="font-size:12.5px;color:#b42318;">Vui lòng nhập ít nhất 1 mã sản phẩm trước khi kiểm tra.</div>';
                    return;
                }
                checkBtn.disabled = true;
                resultBox.innerHTML = '<div style="font-size:12.5px;color:#475467;">Đang kiểm tra mã trong cơ sở dữ liệu...</div>';

                $.ajax({
                    url: "{{ route('admin.product_overlay.check_codes') }}",
                    method: 'POST',
                    data: {
                        _token: "{{ csrf_token() }}",
                        product_codes: raw
                    },
                    success: function (res) {
                        checkBtn.disabled = false;
                        if (!res || !res.ok) {
                            resultBox.innerHTML = '<div style="font-size:12.5px;color:#b42318;">' + ((res && res.message) ? res.message : 'Không thể kiểm tra.') + '</div>';
                            return;
                        }
                        var html = '<div style="font-size:12.5px;font-weight:600;color:#0159a0;margin-bottom:6px;">Kết quả: khớp ' + res.matched_codes + '/' + res.total_codes + ' mã đang bán trên web</div>';
                        html += '<div class="ppo-check-list">';
                        res.results.forEach(function (r) {
                            var cls = r.matched ? 'is-ok' : 'is-miss';
                            var badge = r.matched
                                ? '<span class="adm-pill is-success" style="font-size:11px;">Khớp ' + r.count + ' SP</span>'
                                : '<span class="adm-pill is-danger" style="font-size:11px;">Chưa thấy trên web</span>';
                            var names = '';
                            if (r.items && r.items.length) {
                                names = '<div style="font-size:11.5px;color:#475467;margin-top:3px;">' + r.items.map(function (it) {
                                    return '<a href="' + it.url + '" target="_blank" style="color:#0159a0;text-decoration:underline;">' + $('<div>').text(it.product_name).html() + '</a>' + (it.sku ? ' <code>' + $('<div>').text(it.sku).html() + '</code>' : '');
                                }).join('<br>') + '</div>';
                            }
                            html += '<div class="ppo-check-row ' + cls + '"><div><strong style="font-family:monospace;color:#101828;">' + $('<div>').text(r.code).html() + '</strong>' + names + '</div><div>' + badge + '</div></div>';
                        });
                        html += '</div>';
                        resultBox.innerHTML = html;
                    },
                    error: function () {
                        checkBtn.disabled = false;
                        resultBox.innerHTML = '<div style="font-size:12.5px;color:#b42318;">Lỗi kết nối máy chủ khi kiểm tra mã.</div>';
                    }
                });
            });
        }
    });
</script>
@endsection
