@extends('templates.admin.master')
@section('content')
@php
    $groups = [
        [
            'id' => 'first',
            'title' => '1. 9 Slide chính đầu trang (805 × 310 px)',
            'items' => $first_slides,
            'std_w' => 805,
            'std_h' => 310,
            'std_label' => 'Slide chính đầu trang',
        ],
        [
            'id' => 'second',
            'title' => '2. 3 Slide nhỏ cột 1 (292 × 181 px)',
            'items' => $second_slides,
            'std_w' => 292,
            'std_h' => 181,
            'std_label' => 'Slide nhỏ dưới banner chính',
        ],
        [
            'id' => 'third',
            'title' => '3. 3 Slide nhỏ cột 2 (292 × 181 px)',
            'items' => $third_slides,
            'std_w' => 292,
            'std_h' => 181,
            'std_label' => 'Slide nhỏ dưới banner chính',
        ],
        [
            'id' => 'fourth',
            'title' => '4. 3 Slide nhỏ cột 3 (292 × 181 px)',
            'items' => $fourth_slides,
            'std_w' => 292,
            'std_h' => 181,
            'std_label' => 'Slide nhỏ dưới banner chính',
        ],
        [
            'id' => 'header',
            'title' => '5. 2 Banner dưới slide chính (628 × 125 px)',
            'items' => $header_banners,
            'std_w' => 628,
            'std_h' => 125,
            'std_label' => 'Banner khuyến mãi ngang',
        ],
        [
            'id' => 'body',
            'title' => '6. Banner thân trang / Body (628 × 125 px)',
            'items' => $body_banners,
            'std_w' => 628,
            'std_h' => 125,
            'std_label' => 'Banner khuyến mãi ngang',
        ],
        [
            'id' => 'popup',
            'title' => '7. Banner Popup khuyến mãi (600 × 600 px)',
            'items' => $popups,
            'std_w' => 600,
            'std_h' => 600,
            'std_label' => 'Banner Popup khuyến mãi',
        ],
        [
            'id' => 'extra',
            'title' => '8. Banner trang danh mục & Flash Sale (1200 × 300 px)',
            'items' => $extra_banners ?? collect(),
            'std_w' => 1200,
            'std_h' => 300,
            'std_label' => 'Banner danh mục / Flash Sale',
        ],
    ];
@endphp

<style>
    .bn-page { font-size: 14px; color: #1e293b; }
    .bn-summary-card {
        background: #fff; border: 1px solid #e2e8f0; border-radius: 12px;
        padding: 16px 20px; margin-bottom: 16px;
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
    }
    .bn-group-card {
        border: 1px solid #e2e8f0; border-radius: 12px; background: #fff; margin-bottom: 18px; overflow: hidden;
    }
    .bn-group-head {
        background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 13px 18px;
        font-size: 15.5px; font-weight: 700; color: #0f172a;
        display: flex; align-items: center; justify-content: space-between;
    }
    .bn-slot {
        border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 14px; margin-bottom: 12px; background: #ffffff;
    }
    .bn-slot-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
        margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px dashed #e2e8f0;
    }
    .bn-slot-key { font-weight: 700; color: #0f172a; font-size: 14px; }
    .bn-pair { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
    .bn-col {
        background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 12px;
    }
    .bn-col.is-mobile { background: #ecfdf5; border-color: #a7f3d0; }
    .bn-en-details { margin-top: 10px; border: 1px dashed #cbd5e1; border-radius: 8px; background: #f8fafc; padding: 6px 12px; }
    .bn-en-details summary { cursor: pointer; font-size: 12.5px; font-weight: 700; color: #475569; list-style: none; user-select: none; padding: 3px 0; }
    .bn-en-details[open] summary { margin-bottom: 8px; border-bottom: 1px dashed #cbd5e1; padding-bottom: 6px; color: #1d4ed8; }
    .bn-col-title { font-size: 13px; font-weight: 700; margin-bottom: 8px; display: flex; align-items: center; justify-content: space-between; }
    .bn-preview {
        display: block; max-width: 100%; max-height: 125px; border-radius: 6px;
        border: 1px solid #cbd5e1; background: #fff; margin: 8px 0; object-fit: contain;
    }
    .bn-input {
        width: 100%; height: 36px; padding: 0 10px; font-size: 13.5px;
        border: 1px solid #cbd5e1; border-radius: 6px; background: #fff; color: #0f172a;
    }
    .bn-input:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.14); }
    .bn-file { font-size: 13px; width: 100%; }
    .bn-save-bar {
        background: #fff; border: 1px solid #cbd5e1; border-radius: 10px;
        padding: 12px 18px; display: flex; align-items: center; justify-content: space-between; gap: 12px;
    }
    @media (max-width: 900px) {
        .bn-pair { grid-template-columns: 1fr; }
    }
</style>

<div class="pcoded-main-container bn-page">
    <div class="pcoded-content">
        <div class="page-header">
            <div class="page-block">
                <div class="row align-items-center">
                    <div class="col-md-12">
                        <ul class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a></li>
                            <li class="breadcrumb-item">Quản lý Banner &amp; Slide (Desktop &amp; Mobile)</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        @include('errors.msg')

        @include('admin.banner._promo_slots')

        <form action="{{ route('admin.banner.updateBanner') }}" method="post" enctype="multipart/form-data">
            @csrf

            <div class="bn-summary-card">
                <div>
                    <h4 class="mb-1 font-weight-bold text-dark">Quản lý Banner &amp; Slide (Ưu tiên Desktop &amp; Mobile)</h4>
                    <div class="text-muted" style="font-size: 13.5px;">
                        Upload <strong>ảnh Mobile thay thế</strong> ngay cạnh ảnh Desktop. Nếu bỏ trống ảnh Mobile, trên điện thoại sẽ tự động hiển thị ảnh Desktop. (Bản Tiếng Anh tạm gác gọn ở mục thu gọn bên dưới mỗi slot).
                    </div>
                    <div class="mt-2 d-flex flex-wrap" style="gap: 8px;">
                        <span class="badge badge-success" style="font-size: 13px; padding: 5px 11px;">
                            <i class="fas fa-mobile-alt mr-1"></i> Banner đã có ảnh Mobile: {{ $mobileImageSlots ?? 0 }} / {{ $totalImageSlots ?? 0 }}
                        </span>
                        <span class="badge badge-light border text-dark" style="font-size: 13px; padding: 5px 11px;">
                            <i class="fas fa-globe mr-1"></i> Bản EN: {{ $enImageSlots ?? 0 }} / {{ $totalImageSlots ?? 0 }}
                        </span>
                    </div>
                </div>
                <button type="submit" class="btn btn-success font-weight-bold" style="padding: 9px 20px; font-size: 14.5px;">
                    <i class="fas fa-save mr-1"></i> Lưu tất cả Banner
                </button>
            </div>

            <div class="alert alert-info mb-3" style="font-size: 13.5px; border-radius: 10px;">
                <strong>Hướng dẫn định dạng Link đích:</strong>
                Nhập đường dẫn tương đối bắt đầu bằng <code>/</code> (VD: <code>/laptop-moi</code> hoặc <code>/en/laptop-moi</code> — không gắn cứng tên miền), hoặc mở modal chính sách: <code>onclick="return getPolicy(id)"</code>.
            </div>

            @foreach ($groups as $grp)
                @if ($grp['items']->count() > 0)
                    <div class="bn-group-card">
                        <div class="bn-group-head">
                            <span>{{ $grp['title'] }}</span>
                            <span class="badge badge-light border">{{ $grp['items']->count() }} mục</span>
                        </div>
                        <div class="p-3">
                            @foreach ($grp['items'] as $item)
                                @php
                                    $isImage = (str_contains($item->key, 'banner') || str_contains($item->key, 'slide')) && !str_contains($item->key, 'link');
                                    $viVal = $item->rawViValue();
                                    $mobileVal = $item->rawMobileValue();
                                    $enVal = $item->rawEnValue();
                                    $hasMobileVal = trim((string) $mobileVal) !== '';
                                    $hasEnVal = trim((string) $enVal) !== '';
                                @endphp
                                <div class="bn-slot">
                                    <div class="bn-slot-head">
                                        <span class="bn-slot-key">
                                            <i class="fas {{ $isImage ? 'fa-image text-primary' : 'fa-link text-secondary' }} mr-1"></i>
                                            {{ $item->key }} <small class="text-muted font-weight-normal">(#{{ $item->id }})</small>
                                        </span>
                                        <div class="d-flex flex-wrap" style="gap: 6px;">
                                            @if ($isImage)
                                                @if ($hasMobileVal)
                                                    <span class="badge badge-success" style="font-size: 12px; padding: 4px 9px;">📱 Đã có ảnh Mobile</span>
                                                @else
                                                    <span class="badge badge-light border text-muted" style="font-size: 12px; padding: 4px 9px;">Mobile đang dùng ảnh Desktop</span>
                                                @endif
                                            @endif
                                            @if ($hasEnVal)
                                                <span class="badge badge-outline-primary border text-primary" style="font-size: 12px; padding: 4px 9px;">EN ✓</span>
                                            @endif
                                        </div>
                                    </div>

                                    @if ($isImage)
                                        <div class="bn-pair">
                                            <!-- CỘT DESKTOP -->
                                            <div class="bn-col">
                                                <div class="bn-col-title">
                                                    <span>🖥️ Ảnh Desktop (Mặc định)</span>
                                                    @if ($viVal)
                                                        <a onclick="return confirm('Xoá ảnh Desktop của {{ $item->key }}?')"
                                                           href="{{ route('admin.campaign.deletePicture', $item->id) }}"
                                                           class="btn btn-outline-danger btn-sm py-0 px-2" style="font-size: 12px;">
                                                            Xoá ảnh Desktop
                                                        </a>
                                                    @endif
                                                </div>
                                                @php
                                                    $viSizeInfo = $viVal ? \App\Http\Controllers\Admin\BannerController::inspectLocalBannerSize($viVal, 200) : null;
                                                @endphp
                                                <input type="file" accept="image/*" class="bn-file" name="vi_file[{{ $item->id }}]"
                                                       data-std-w="{{ $grp['std_w'] }}" data-std-h="{{ $grp['std_h'] }}" data-std-label="{{ $grp['std_label'] }}">
                                                @if ($viVal)
                                                    <img src="{{ $viVal }}" alt="{{ $item->key }} Desktop" class="bn-preview" onerror="this.style.display='none'">
                                                    <div class="d-flex align-items-center justify-content-between" style="gap:6px;">
                                                        <div class="text-muted text-truncate" style="font-size: 12px;">{{ $viVal }}</div>
                                                        @if($viSizeInfo && $viSizeInfo['exists'])
                                                            @if($viSizeInfo['over'])
                                                                <span class="badge badge-warning text-dark flex-shrink-0"><i class="fas fa-exclamation-triangle"></i> {{ $viSizeInfo['kb'] }} KB (&gt;200KB)</span>
                                                            @else
                                                                <span class="badge badge-light border text-success flex-shrink-0">{{ $viSizeInfo['kb'] }} KB</span>
                                                            @endif
                                                        @endif
                                                    </div>
                                                @else
                                                    <div class="text-muted small mt-2">Chưa có ảnh Desktop</div>
                                                @endif
                                            </div>

                                            <!-- CỘT MOBILE THAY THẾ -->
                                            <div class="bn-col is-mobile">
                                                <div class="bn-col-title text-success">
                                                    <span>📱 Ảnh Mobile thay thế</span>
                                                    @if ($hasMobileVal)
                                                        <a onclick="return confirm('Xoá ảnh Mobile của {{ $item->key }}? (Trên điện thoại sẽ hiển thị lại ảnh Desktop)')"
                                                           href="{{ route('admin.banner.deleteMobile', $item->id) }}"
                                                           class="btn btn-outline-danger btn-sm py-0 px-2" style="font-size: 12px;">
                                                            Xoá ảnh Mobile
                                                        </a>
                                                    @endif
                                                </div>
                                                @php
                                                    $mobSizeInfo = $hasMobileVal ? \App\Http\Controllers\Admin\BannerController::inspectLocalBannerSize($mobileVal, 200) : null;
                                                @endphp
                                                <input type="file" accept="image/*" class="bn-file" name="mobile_file[{{ $item->id }}]">
                                                @if ($hasMobileVal)
                                                    <img src="{{ $mobileVal }}" alt="{{ $item->key }} Mobile" class="bn-preview" onerror="this.style.display='none'">
                                                    <div class="d-flex align-items-center justify-content-between" style="gap:6px;">
                                                        <div class="text-success text-truncate" style="font-size: 12px;">{{ $mobileVal }}</div>
                                                        @if($mobSizeInfo && $mobSizeInfo['exists'])
                                                            @if($mobSizeInfo['over'])
                                                                <span class="badge badge-warning text-dark flex-shrink-0"><i class="fas fa-exclamation-triangle"></i> {{ $mobSizeInfo['kb'] }} KB (&gt;200KB)</span>
                                                            @else
                                                                <span class="badge badge-light border text-success flex-shrink-0">{{ $mobSizeInfo['kb'] }} KB</span>
                                                            @endif
                                                        @endif
                                                    </div>
                                                @else
                                                    <div class="text-muted small mt-2">Chưa up ảnh Mobile — điện thoại đang dùng ảnh Desktop.</div>
                                                @endif
                                            </div>
                                        </div>

                                        <details class="bn-en-details">
                                            <summary>🇬🇧 Ảnh Tiếng Anh (EN — không ưu tiên, bấm để mở)</summary>
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="small text-muted">Chỉ dùng khi truy cập giao diện <code>/en</code></span>
                                                @if ($hasEnVal)
                                                    <a onclick="return confirm('Xoá ảnh EN của {{ $item->key }}?')"
                                                       href="{{ route('admin.banner.deleteEn', $item->id) }}"
                                                       class="btn btn-outline-danger btn-sm py-0 px-2" style="font-size: 12px;">
                                                        Xoá ảnh EN
                                                    </a>
                                                @endif
                                            </div>
                                            <input type="file" accept="image/*" class="bn-file" name="en_file[{{ $item->id }}]"
                                                   data-std-w="{{ $grp['std_w'] }}" data-std-h="{{ $grp['std_h'] }}" data-std-label="{{ $grp['std_label'] }}">
                                            @if ($hasEnVal)
                                                <img src="{{ $enVal }}" alt="{{ $item->key }} EN" class="bn-preview" onerror="this.style.display='none'">
                                                <div class="text-primary text-truncate" style="font-size: 12px;">{{ $enVal }}</div>
                                            @endif
                                        </details>
                                    @else
                                        <div class="bn-col">
                                            <div class="bn-col-title"><span>🔗 Link đích (Mặc định)</span></div>
                                            <input type="text" class="bn-input" name="vi_val[{{ $item->id }}]"
                                                   value="{{ $viVal }}" placeholder="Link đích banner/slide...">
                                        </div>
                                        <details class="bn-en-details">
                                            <summary>🇬🇧 Link Tiếng Anh (EN — tùy chọn, để trống sẽ dùng link mặc định)</summary>
                                            <input type="text" class="bn-input" name="en_val[{{ $item->id }}]"
                                                   value="{{ $enVal }}" placeholder="Link đích Tiếng Anh...">
                                        </details>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach

            <div class="bn-save-bar">
                <span class="text-muted" style="font-size: 13.5px;">Nhấn lưu sau khi chọn xong ảnh hoặc sửa link VI/EN. Ảnh Banner được giữ nguyên 100% chất lượng gốc (cảnh báo khi vượt 200 KB).</span>
                <button type="submit" class="btn btn-success font-weight-bold" style="padding: 9px 24px; font-size: 14.5px;">
                    <i class="fas fa-save mr-1"></i> Lưu tất cả Banner (VI &amp; EN)
                </button>
            </div>
        </form>
    </div>
</div>
<script>
/* Cảnh báo tức thì khi chọn file ảnh Banner có dung lượng vượt 200 KB (không tự nén làm giảm chất lượng) */
(function () {
    var WARN_LIMIT_KB = 200;
    document.addEventListener('change', function (e) {
        var inp = e.target;
        if (!inp || inp.tagName !== 'INPUT' || inp.type !== 'file') return;
        var existing = inp.parentNode ? inp.parentNode.querySelector('.js-bn-size-hint') : null;
        if (existing) existing.remove();
        if (!inp.files || !inp.files[0]) return;

        var file = inp.files[0];
        var kb = Math.round((file.size / 1024) * 10) / 10;
        var box = document.createElement('div');
        box.className = 'js-bn-size-hint mt-2 px-2 py-1 rounded';
        box.style.fontSize = '12.5px';
        box.style.lineHeight = '1.4';

        if (file.size > WARN_LIMIT_KB * 1024) {
            box.style.background = '#fffbeb';
            box.style.border = '1px solid #f59e0b';
            box.style.color = '#92400e';
            box.innerHTML = '<strong><i class="fas fa-exclamation-triangle mr-1"></i>Cảnh báo dung lượng: ' + kb + ' KB (&gt; ' + WARN_LIMIT_KB + ' KB)!</strong> '
                + 'Hệ thống sẽ giữ nguyên 100% độ nét gốc (không tự nén), nhưng bạn nên xuất ảnh &le; ' + WARN_LIMIT_KB + ' KB để trang đầu tải nhanh nhất.';
        } else {
            box.style.background = '#ecfdf5';
            box.style.border = '1px solid #a7f3d0';
            box.style.color = '#065f46';
            box.innerHTML = '<i class="fas fa-check-circle mr-1"></i>Dung lượng chuẩn: <strong>' + kb + ' KB</strong> (&le; ' + WARN_LIMIT_KB + ' KB khuyến nghị).';
        }

        if (inp.nextSibling) {
            inp.parentNode.insertBefore(box, inp.nextSibling);
        } else {
            inp.parentNode.appendChild(box);
        }
    });
})();
</script>
@endsection
