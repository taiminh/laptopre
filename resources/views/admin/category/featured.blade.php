@extends('templates.admin.master')
@section('content')
<style>
    .fc-page { background: #f8fafc; min-height: 100vh; padding-bottom: 48px; }
    .fc-header-card {
        background: #fff; border: 1px solid #e2e8f0; border-radius: 12px;
        padding: 18px 22px; margin-bottom: 18px;
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;
    }
    .fc-grid {
        display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px;
    }
    .fc-card {
        background: #fff; border: 1px solid #e2e8f0; border-radius: 12px;
        padding: 16px 18px; display: flex; flex-direction: column; gap: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }
    .fc-card-head {
        display: flex; align-items: center; justify-content: space-between; gap: 10px;
        padding-bottom: 10px; border-bottom: 1px solid #f1f5f9;
    }
    .fc-preview-row {
        display: flex; align-items: center; gap: 14px;
    }
    .fc-preview-box {
        width: 82px; height: 68px; border-radius: 12px;
        background: #f8fafc; border: 1px solid #cbd5e1;
        display: flex; align-items: center; justify-content: center;
        flex-shrink: 0; overflow: hidden; padding: 6px;
    }
    .fc-preview-box img {
        max-width: 100%; max-height: 100%; object-fit: contain;
    }
    .fc-field-label {
        font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px; display: block;
    }
    .fc-input {
        width: 100%; height: 36px; padding: 0 10px; font-size: 13.5px;
        border: 1px solid #cbd5e1; border-radius: 7px; color: #0f172a; background: #fff;
    }
    .fc-input:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.14); }
    .fc-pair { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .fc-save-bar {
        position: sticky; bottom: 14px; z-index: 20; margin-top: 20px;
        background: rgba(255, 255, 255, 0.96); backdrop-filter: blur(8px);
        border: 1px solid #cbd5e1; border-radius: 12px; padding: 12px 18px;
        display: flex; align-items: center; justify-content: space-between; gap: 12px;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
    }
    @media (max-width: 991px) {
        .fc-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 575px) {
        .fc-pair { grid-template-columns: 1fr; }
    }
</style>

<div class="pcoded-main-container fc-page">
    <div class="pcoded-content">
        <div class="page-header">
            <div class="page-block">
                <div class="row align-items-center">
                    <div class="col-md-12">
                        <ul class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a></li>
                            <li class="breadcrumb-item"><a href="{{ route('admin.category.index') }}">Danh mục &amp; Bộ lọc</a></li>
                            <li class="breadcrumb-item">Danh mục nổi bật Trang chủ (10 cột)</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        @include('errors.msg')

        <div class="fc-header-card">
            <div>
                <h4 class="mb-1 font-weight-bold text-dark">Danh mục nổi bật Trang chủ (1 hàng × 10 cột)</h4>
                <div class="text-muted" style="font-size: 13.5px;">
                    Chỉnh sửa trực tiếp tên Tiếng Việt / Tiếng Anh, đường dẫn đích, thứ tự sắp xếp và hình ảnh/icon (tải lên PNG/JPG/WebP/SVG hoặc dán URL ảnh bên thứ 3).
                </div>
            </div>
            <div class="d-flex align-items-center" style="gap: 8px;">
                <a href="{{ url('/') }}" target="_blank" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-external-link-alt mr-1"></i> Xem Trang chủ
                </a>
                <form action="{{ route('admin.featured_categories.reset') }}" method="post" onsubmit="return confirm('Khôi phục toàn bộ 10 danh mục nổi bật và icon mặc định?');" style="margin: 0;">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-undo mr-1"></i> Khôi phục mặc định
                    </button>
                </form>
            </div>
        </div>

        <form action="{{ route('admin.featured_categories.save') }}" method="post" enctype="multipart/form-data">
            @csrf
            <div class="fc-grid">
                @foreach($items as $idx => $item)
                @php
                    $defImg = $defaultImageMap[$item['key']] ?? '/templates/laptopre/assets/images/featured-real/laptop-moi.webp';
                @endphp
                <div class="fc-card">
                    <div class="fc-card-head">
                        <div class="d-flex align-items-center" style="gap: 8px;">
                            <span class="badge badge-primary">#{{ $idx + 1 }}</span>
                            <strong class="text-dark" style="font-size: 14px;">{{ $item['title_vi'] }}</strong>
                            <code class="text-muted" style="font-size: 11px;">{{ $item['key'] }}</code>
                        </div>
                        <div class="d-flex align-items-center" style="gap: 10px;">
                            <div style="width: 72px;">
                                <input type="number" min="1" max="99" name="items[{{ $idx }}][sort_order]"
                                    value="{{ (int) ($item['sort_order'] ?? ($idx + 1)) }}"
                                    class="fc-input text-center" title="Thứ tự hiển thị" style="height: 30px;">
                            </div>
                            <label class="mb-0 d-inline-flex align-items-center" style="gap: 5px; font-size: 13px; cursor: pointer;">
                                <input type="checkbox" name="items[{{ $idx }}][active]" value="1" {{ !empty($item['active']) ? 'checked' : '' }}>
                                <span>Hiển thị</span>
                            </label>
                        </div>
                    </div>

                    <input type="hidden" name="items[{{ $idx }}][key]" value="{{ $item['key'] }}">

                    <div class="fc-pair">
                        <div>
                            <label class="fc-field-label">Tên Tiếng Việt</label>
                            <input type="text" name="items[{{ $idx }}][title_vi]" value="{{ $item['title_vi'] }}" class="fc-input" required>
                        </div>
                        <div>
                            <label class="fc-field-label">Tên Tiếng Anh (EN)</label>
                            <input type="text" name="items[{{ $idx }}][title_en]" value="{{ $item['title_en'] }}" class="fc-input">
                        </div>
                    </div>

                    <div>
                        <label class="fc-field-label">Đường dẫn khi bấm vào (URL)</label>
                        <input type="text" name="items[{{ $idx }}][url]" value="{{ $item['url'] }}" class="fc-input" placeholder="/laptop-moi">
                    </div>

                    <div class="fc-preview-row">
                        <div class="fc-preview-box">
                            <img src="{{ $item['image'] }}" alt="{{ $item['title_vi'] }}" data-fc-preview="{{ $idx }}">
                        </div>
                        <div style="flex: 1; min-width: 0;">
                            <label class="fc-field-label">URL ảnh / Icon (hỗ trợ link nội bộ hoặc link ngoài https://...)</label>
                            <input type="text" name="items[{{ $idx }}][image]" value="{{ $item['image'] }}" class="fc-input fc-img-url-input" data-idx="{{ $idx }}" placeholder="/templates/laptopre/assets/images/featured-real/laptop-moi.webp">
                            <div class="d-flex align-items-center justify-content-between mt-2" style="gap: 8px; flex-wrap: wrap;">
                                <input type="file" name="item_files[{{ $idx }}]" accept=".svg,.png,.jpg,.jpeg,.webp,.gif,image/*" class="fc-file-input" data-idx="{{ $idx }}" style="font-size: 12px; max-width: 220px;">
                                <button type="button" class="btn btn-light btn-sm border fc-btn-default-icon" data-idx="{{ $idx }}" data-default-img="{{ $defImg }}" style="font-size: 11.5px;">
                                    Dùng icon mặc định
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>

            <div class="fc-save-bar">
                <div class="text-muted" style="font-size: 13px;">
                    Sau khi lưu, Trang chủ sẽ tự xóa cache và cập nhật tức thì trên cả Desktop &amp; Mobile.
                </div>
                <button type="submit" class="btn btn-primary px-4 font-weight-bold">
                    <i class="fas fa-save mr-1"></i> Lưu 10 Danh mục nổi bật
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.fc-img-url-input').forEach(function (inp) {
        inp.addEventListener('input', function () {
            var idx = this.getAttribute('data-idx');
            var img = document.querySelector('[data-fc-preview="' + idx + '"]');
            if (img && this.value.trim()) {
                img.src = this.value.trim();
            }
        });
    });

    document.querySelectorAll('.fc-file-input').forEach(function (fileInp) {
        fileInp.addEventListener('change', function () {
            var idx = this.getAttribute('data-idx');
            var img = document.querySelector('[data-fc-preview="' + idx + '"]');
            if (this.files && this.files[0] && img) {
                var reader = new FileReader();
                reader.onload = function (e) { img.src = e.target.result; };
                reader.readAsDataURL(this.files[0]);
            }
        });
    });

    document.querySelectorAll('.fc-btn-default-icon').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var idx = this.getAttribute('data-idx');
            var defImg = this.getAttribute('data-default-img');
            var urlInp = document.querySelector('.fc-img-url-input[data-idx="' + idx + '"]');
            var preview = document.querySelector('[data-fc-preview="' + idx + '"]');
            var fileInp = document.querySelector('.fc-file-input[data-idx="' + idx + '"]');
            if (urlInp) urlInp.value = defImg;
            if (preview) preview.src = defImg;
            if (fileInp) fileInp.value = '';
        });
    });
});
</script>
@endsection
