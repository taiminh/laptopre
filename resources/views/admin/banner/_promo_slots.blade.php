@php
    $slotMap = $slotOptions ?? \App\Support\PromoBannerResolver::slotOptions();
    $scopeMap = $scopeOptions ?? \App\Support\PromoBannerResolver::scopeOptions();
    $presetList = $scopePresets ?? \App\Support\PromoBannerResolver::scopePresets();
    $bannersList = $promoBanners ?? collect();
    $tableReady = !empty($promoTableExists);
    $activeCount = $bannersList->where('is_active', true)->count();
    $shouldOpenCreate = (bool) old('title');

    $heroBannersList = $bannersList->where('slot_key', 'hero_main')->values();
    $otherBannersList = $bannersList->where('slot_key', '!=', 'hero_main')->values();
    $promoGroups = [
        [
            'key'   => 'hero_main',
            'title' => 'Banner Slide Chính Trang Chủ (Hero Carousel)',
            'desc'  => 'Kéo thả icon ⋮⋮ để đổi vị trí hiển thị ngoài trang chủ. Toàn bộ ảnh Banner được giữ nguyên 100% độ nét gốc (đã tắt nén tự động trong Cron & khi upload) và cảnh báo trực tiếp nếu dung lượng vượt 200 KB.',
            'items' => $heroBannersList,
            'empty' => 'Chưa có Hero Banner trang chủ nào. Nhấn "+ Thêm Banner mới" ở góc phải để thêm mới.',
        ],
    ];
    if ($otherBannersList->isNotEmpty()) {
        $promoGroups[] = [
            'key'   => 'other',
            'title' => 'Banner Đa Vị Trí Khác (Danh mục / Chi tiết / Build PC)',
            'desc'  => 'Kéo thả ⋮⋮ hoặc dùng nút ↑ / ↓ để sắp xếp thứ tự ưu tiên hiển thị.',
            'items' => $otherBannersList,
            'empty' => '',
        ];
    }
@endphp

<style>
    :root {
        --thb-primary: #2563eb;
        --thb-border: #e2e8f0;
        --thb-surface: #f8fafc;
        --thb-ink: #0f172a;
        --thb-muted: #64748b;
    }
    .pb-card {
        background: #ffffff;
        border: 1px solid var(--thb-border);
        border-radius: 12px;
        margin-bottom: 20px;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }
    .pb-card-head {
        background: linear-gradient(90deg, #eff6ff 0%, #f8fafc 100%);
        border-bottom: 1px solid var(--thb-border);
        padding: 14px 18px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .pb-card-title {
        margin: 0;
        font-size: 16px;
        font-weight: 700;
        color: var(--thb-ink);
    }
    .pb-sub {
        font-size: 13px;
        color: var(--thb-muted);
    }
    .pb-form-box {
        padding: 16px 18px;
        background: #fbfdff;
        border-bottom: 1px solid var(--thb-border);
    }
    .pb-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }
    .pb-grid-3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
    }
    .pb-grid-4 {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
    }
    .pb-scope-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 6px 12px;
        background: #ffffff;
        border: 1px solid var(--thb-border);
        border-radius: 8px;
        padding: 10px 12px;
        max-height: 220px;
        overflow-y: auto;
    }
    .pb-scope-item {
        display: flex;
        align-items: flex-start;
        gap: 6px;
        font-size: 12.5px;
        color: var(--thb-ink);
        margin: 0;
        cursor: pointer;
    }
    .pb-preset-row {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 8px;
    }
    .pb-preset-btn {
        font-size: 12px;
        padding: 3px 9px;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #1e293b;
        cursor: pointer;
    }
    .pb-preset-btn:hover {
        border-color: var(--thb-primary);
        color: var(--thb-primary);
        background: #eff6ff;
    }
    .pb-item {
        border: 1px solid var(--thb-border);
        border-radius: 10px;
        padding: 14px;
        margin-bottom: 12px;
        background: #ffffff;
        transition: transform 0.14s ease, box-shadow 0.14s ease, border-color 0.14s ease, background-color 0.14s ease;
    }
    .pb-item.is-inactive {
        opacity: 0.72;
        background: #f8fafc;
    }
    .pb-item.is-dragging {
        opacity: 0.55;
        border-color: var(--thb-primary);
        box-shadow: 0 10px 24px rgba(37, 99, 235, 0.18);
    }
    .pb-item.is-drag-over {
        border: 2px dashed var(--thb-primary);
        background: #eff6ff;
    }
    .pb-group-wrap {
        margin-bottom: 16px;
    }
    .pb-group-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 10px 14px;
        background: #f8fafc;
        border: 1px solid var(--thb-border);
        border-radius: 10px;
        margin-bottom: 12px;
    }
    .pb-drag-handle {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #475569;
        cursor: grab;
        user-select: none;
        flex-shrink: 0;
        transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }
    .pb-drag-handle:hover {
        background: #eff6ff;
        border-color: var(--thb-primary);
        color: var(--thb-primary);
    }
    .pb-drag-handle:active {
        cursor: grabbing;
    }
    .pb-sort-status {
        font-size: 12.5px;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 999px;
        display: none;
    }
    .pb-sort-status.is-saving {
        display: inline-flex;
        align-items: center;
        background: #fef3c7;
        color: #92400e;
    }
    .pb-sort-status.is-saved {
        display: inline-flex;
        align-items: center;
        background: #dcfce7;
        color: #166534;
    }
    .pb-sort-status.is-error {
        display: inline-flex;
        align-items: center;
        background: #fee2e2;
        color: #991b1b;
    }
    .pb-item-top {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
    }
    .pb-thumbs {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 10px;
    }
    .pb-thumb-box {
        background: var(--thb-surface);
        border: 1px solid var(--thb-border);
        border-radius: 8px;
        padding: 6px 8px;
        max-width: 240px;
    }
    .pb-thumb-box img {
        display: block;
        max-width: 220px;
        max-height: 76px;
        object-fit: contain;
        border-radius: 5px;
        background: #fff;
    }
    .pb-badges {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        align-items: center;
    }
    .pb-edit-panel {
        margin-top: 14px;
        padding-top: 14px;
        border-top: 1px dashed #cbd5e1;
    }
    .pb-label {
        display: block;
        font-size: 12.5px;
        font-weight: 700;
        color: #334155;
        margin-bottom: 4px;
    }
    @media (max-width: 992px) {
        .pb-grid-2, .pb-grid-3, .pb-grid-4, .pb-scope-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="pb-card">
    <div class="pb-card-head">
        <div>
            <h4 class="pb-card-title">
                <i class="fas fa-layer-group text-primary mr-1"></i>
                Banner Trang Chủ (Hero Slide) &amp; Slot Banner Động
            </h4>
            <div class="pb-sub mt-1">
                Kéo thả biểu tượng <strong>⋮⋮</strong> để sắp xếp vị trí hiển thị ngoài trang chủ. Ảnh Banner <strong>không bị nén tự động trong Cron hay lúc upload</strong> (giữ nguyên 100% chất lượng gốc) và sẽ hiện cảnh báo vàng nếu vượt <strong>200 KB</strong>.
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
            <span class="badge badge-primary" style="font-size: 12.5px; padding: 6px 10px;">
                {{ $activeCount }} / {{ $bannersList->count() }} banner đang bật
            </span>
            @if($tableReady)
                <button type="button" class="btn btn-primary btn-sm font-weight-bold" data-toggle="collapse" data-target="#promoCreateCollapse" aria-expanded="{{ $shouldOpenCreate ? 'true' : 'false' }}">
                    <i class="fas fa-plus mr-1"></i> Thêm Banner mới
                </button>
            @endif
        </div>
    </div>

    @if(!$tableReady)
        <div class="p-3">
            <div class="alert alert-warning mb-0">
                <strong>Bảng <code>promo_banners</code> chưa tồn tại trên Database.</strong>
                Vui lòng chạy <code>php artisan migrate</code> trên server để kích hoạt tính năng quản lý Banner Slot động.
            </div>
        </div>
    @else
        <div id="promoCreateCollapse" class="collapse {{ $shouldOpenCreate ? 'show' : '' }}">
            <form action="{{ route('admin.banner.promo.store') }}" method="post" enctype="multipart/form-data" class="pb-form-box js-pb-scope-container">
                @csrf
                <h6 class="font-weight-bold text-primary mb-3"><i class="fas fa-plus-circle mr-1"></i> Tạo Banner Slot mới</h6>

                <div class="pb-grid-3 mb-3">
                    <div>
                        <label class="pb-label">Tên banner (nội bộ &amp; Alt fallback) <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="bn-input" required value="{{ old('title') }}" placeholder="VD: Khai xuân Deal Laptop 2027">
                    </div>
                    <div>
                        <label class="pb-label">Vị trí Slot hiển thị <span class="text-danger">*</span></label>
                        <select name="slot_key" class="bn-input">
                            @foreach($slotMap as $sVal => $sLabel)
                                <option value="{{ $sVal }}" {{ old('slot_key', 'hero_main') === $sVal ? 'selected' : '' }}>{{ $sLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="pb-grid-2">
                        <div>
                            <label class="pb-label">Độ ưu tiên</label>
                            <input type="number" name="priority" class="bn-input" value="{{ old('priority', 100) }}" min="0" max="9999">
                        </div>
                        <div>
                            <label class="pb-label">Thứ tự vị trí</label>
                            <input type="number" name="sort_order" class="bn-input" value="{{ old('sort_order') }}" min="1" max="9999" placeholder="Tự động nối cuối">
                        </div>
                    </div>
                </div>

                <div class="pb-grid-2 mb-3">
                    <div class="bn-col">
                        <div class="bn-col-title"><span>🖥️ Ảnh Desktop (VI) <span class="text-danger">*</span></span></div>
                        <input type="file" name="image_desktop_file" accept="image/*" class="bn-file js-pb-preview-input" data-preview="#pb-create-desk-prev">
                        <img id="pb-create-desk-prev" src="" alt="" class="bn-preview" style="display:none;">
                        <input type="text" name="image_desktop_url" class="bn-input mt-2" value="{{ old('image_desktop_url') }}" placeholder="Hoặc dán đường dẫn ảnh có sẵn (/upload/... hoặc /templates/...)">
                    </div>
                    <div class="bn-col is-mobile">
                        <div class="bn-col-title text-success"><span>📱 Ảnh Mobile thay thế (Tùy chọn)</span></div>
                        <input type="file" name="image_mobile_file" accept="image/*" class="bn-file js-pb-preview-input" data-preview="#pb-create-mob-prev">
                        <img id="pb-create-mob-prev" src="" alt="" class="bn-preview" style="display:none;">
                        <input type="text" name="image_mobile_url" class="bn-input mt-2" value="{{ old('image_mobile_url') }}" placeholder="Bỏ trống sẽ tự dùng ảnh Desktop trên Mobile">
                    </div>
                </div>

                <div class="pb-grid-3 mb-3">
                    <div>
                        <label class="pb-label">Link khi bấm Banner (VI)</label>
                        <input type="text" name="link_url" class="bn-input" value="{{ old('link_url') }}" placeholder="/laptop-moi hoặc https://...">
                    </div>
                    <div>
                        <label class="pb-label">Alt Text SEO (VI)</label>
                        <input type="text" name="alt_text" class="bn-input" value="{{ old('alt_text') }}" placeholder="Mô tả ảnh chuẩn SEO">
                    </div>
                    <div>
                        <label class="pb-label">Nhãn tag góc banner (Tùy chọn)</label>
                        <input type="text" name="badge_text" class="bn-input" value="{{ old('badge_text') }}" placeholder="VD: Ưu đãi hot / Hot Deal">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="pb-label">Phạm vi trang &amp; danh mục áp dụng</label>
                    <div class="pb-preset-row">
                        @foreach($presetList as $pKey => $preset)
                            <button type="button" class="pb-preset-btn js-pb-preset" data-scopes='@json($preset["scopes"])'>{{ $preset['label'] }}</button>
                        @endforeach
                        <button type="button" class="pb-preset-btn text-danger js-pb-preset" data-scopes='[]'>Bỏ chọn tất cả</button>
                    </div>
                    <div class="pb-scope-grid">
                        @foreach($scopeMap as $scKey => $scLabel)
                            <label class="pb-scope-item">
                                <input type="checkbox" name="target_scopes[]" value="{{ $scKey }}" class="js-pb-scope-cb" {{ in_array($scKey, (array) old('target_scopes', ['home']), true) ? 'checked' : '' }}>
                                <span>{{ $scLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="pb-grid-4 mb-3">
                    <div>
                        <label class="pb-label">Slug danh mục cụ thể (Tùy chọn)</label>
                        <input type="text" name="category_slugs" class="bn-input" value="{{ old('category_slugs') }}" placeholder="VD: laptop-dell, may-ban-gaming">
                    </div>
                    <div>
                        <label class="pb-label">Kiểu hiển thị nếu nhiều banner</label>
                        <select name="layout_mode" class="bn-input">
                            <option value="auto" selected>Tự động (Slider 2 cột PC / 1 Mobile)</option>
                            <option value="slider">Luôn chạy Slider</option>
                            <option value="stack">Xếp dọc từng banner</option>
                        </select>
                    </div>
                    <div>
                        <label class="pb-label">Bắt đầu hiển thị (Tùy chọn)</label>
                        <input type="datetime-local" name="starts_at" class="bn-input" value="{{ old('starts_at') }}">
                    </div>
                    <div>
                        <label class="pb-label">Kết thúc hiển thị (Tùy chọn)</label>
                        <input type="datetime-local" name="ends_at" class="bn-input" value="{{ old('ends_at') }}">
                    </div>
                </div>

                <details class="bn-en-details mb-3">
                    <summary>🇬🇧 Tùy chọn bản Tiếng Anh (/en — Ảnh EN, Link EN, Alt EN)</summary>
                    <div class="pb-grid-2 mb-2 mt-2">
                        <div>
                            <label class="pb-label">Ảnh Desktop EN (Tùy chọn)</label>
                            <input type="file" name="image_en_file" accept="image/*" class="bn-file">
                            <input type="text" name="image_en_url" class="bn-input mt-1" value="{{ old('image_en_url') }}" placeholder="Bỏ trống để dùng ảnh VI">
                        </div>
                        <div>
                            <label class="pb-label">Ảnh Mobile EN (Tùy chọn)</label>
                            <input type="file" name="image_en_mobile_file" accept="image/*" class="bn-file">
                            <input type="text" name="image_en_mobile_url" class="bn-input mt-1" value="{{ old('image_en_mobile_url') }}" placeholder="Bỏ trống để fallback tự động">
                        </div>
                    </div>
                    <div class="pb-grid-3">
                        <div>
                            <label class="pb-label">Link EN</label>
                            <input type="text" name="link_url_en" class="bn-input" value="{{ old('link_url_en') }}" placeholder="/en/laptop-moi">
                        </div>
                        <div>
                            <label class="pb-label">Alt Text EN</label>
                            <input type="text" name="alt_text_en" class="bn-input" value="{{ old('alt_text_en') }}">
                        </div>
                        <div>
                            <label class="pb-label">Badge EN</label>
                            <input type="text" name="badge_text_en" class="bn-input" value="{{ old('badge_text_en') }}">
                        </div>
                    </div>
                </details>

                <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 12px;">
                    <div class="d-flex flex-wrap align-items-center" style="gap: 16px;">
                        <label class="mb-0" style="cursor:pointer;"><input type="checkbox" name="is_active" value="1" checked> <strong>Kích hoạt ngay</strong></label>
                        <label class="mb-0" style="cursor:pointer;"><input type="checkbox" name="open_new_tab" value="1"> Mở tab mới (_blank)</label>
                        <label class="mb-0" style="cursor:pointer;"><input type="checkbox" name="allow_close" value="1" checked> Hiện nút đóng (×) ở đầu trang</label>
                    </div>
                    <button type="submit" class="btn btn-primary font-weight-bold px-4">
                        <i class="fas fa-plus-circle mr-1"></i> Lưu Banner mới
                    </button>
                </div>
            </form>
        </div>

        <div class="p-3">
            @foreach($promoGroups as $pGroup)
                <div class="pb-group-wrap">
                    <div class="pb-group-bar">
                        <div>
                            <div class="font-weight-bold text-dark" style="font-size: 14.5px;">
                                <i class="fas {{ $pGroup['key'] === 'hero_main' ? 'fa-images text-primary' : 'fa-th-large text-info' }} mr-1"></i>
                                {{ $pGroup['title'] }}
                                <span class="badge badge-light border ml-1">{{ $pGroup['items']->count() }} ảnh</span>
                            </div>
                            <div class="text-muted" style="font-size: 12.5px;">{{ $pGroup['desc'] }}</div>
                        </div>
                        <span class="pb-sort-status js-pb-sort-status" data-group="{{ $pGroup['key'] }}"></span>
                    </div>

                    @if($pGroup['items']->isEmpty())
                        <div class="text-center text-muted py-4 border rounded" style="background:#f8fafc;">
                            <i class="fas fa-images fa-2x mb-2 text-primary"></i>
                            <p class="mb-0">{{ $pGroup['empty'] }}</p>
                        </div>
                    @else
                        <div class="js-pb-sortable"
                             data-slot-group="{{ $pGroup['key'] }}"
                             data-reorder-url="{{ route('admin.banner.promo.reorder') }}"
                             data-csrf="{{ csrf_token() }}">
                            @foreach($pGroup['items'] as $pbIdx => $pb)
                                @php
                                    $pbScopes = $pb->scopes;
                                    $now = \Carbon\Carbon::now();
                                    $scheduleBadgeClass = 'badge-success';
                                    $scheduleLabel = 'Đang hiển thị';
                                    if (!$pb->is_active) {
                                        $scheduleBadgeClass = 'badge-secondary';
                                        $scheduleLabel = 'Đang tạm tắt';
                                    } elseif ($pb->starts_at && $now->lt($pb->starts_at)) {
                                        $scheduleBadgeClass = 'badge-warning';
                                        $scheduleLabel = 'Chờ tới ' . $pb->starts_at->format('d/m H:i');
                                    } elseif ($pb->ends_at && $now->gt($pb->ends_at)) {
                                        $scheduleBadgeClass = 'badge-dark';
                                        $scheduleLabel = 'Đã hết hạn ' . $pb->ends_at->format('d/m H:i');
                                    }
                                @endphp
                                <div class="pb-item {{ $pb->is_active ? '' : 'is-inactive' }}" data-id="{{ $pb->id }}" draggable="false">
                                    <div class="pb-item-top">
                                        <div class="d-flex align-items-start" style="gap: 10px; min-width: 0; flex: 1;">
                                            <span class="pb-drag-handle js-pb-drag-handle" title="Nhấn giữ và kéo thả để đổi vị trí">
                                                <i class="fas fa-grip-vertical"></i>
                                            </span>
                                            <div style="min-width: 0; flex: 1;">
                                                <div class="pb-badges mb-1">
                                                    <span class="badge badge-dark js-pb-pos-badge" style="font-size:12px;">#{{ $pbIdx + 1 }}</span>
                                                    <span class="badge {{ $scheduleBadgeClass }}" style="font-size:12px;">{{ $scheduleLabel }}</span>
                                                    <span class="badge badge-info" style="font-size:12px;">{{ $slotMap[$pb->slot_key] ?? $pb->slot_key }}</span>
                                                    <span class="badge badge-light border text-muted" style="font-size:11.5px;">Thứ tự: {{ $pb->sort_order }}</span>
                                                    @if($pb->open_new_tab)
                                                        <span class="badge badge-light border">Tab mới</span>
                                                    @endif
                                                </div>
                                                <h6 class="font-weight-bold mb-1 text-dark">{{ $pb->title }} <small class="text-muted">(#{{ $pb->id }})</small></h6>
                                                <div class="pb-badges">
                                                    @foreach($pbScopes as $sc)
                                                        <span class="badge badge-light border text-dark">{{ $scopeMap[$sc] ?? $sc }}</span>
                                                    @endforeach
                                                    @if(!empty($pb->category_slugs))
                                                        <span class="badge badge-outline-primary border text-primary">Slugs: {{ $pb->category_slugs }}</span>
                                                    @endif
                                                </div>
                                                @if($pb->link_url)
                                                    <div class="small text-muted mt-1 text-truncate" style="max-width: 600px;">
                                                        <i class="fas fa-link mr-1"></i>{{ $pb->link_url }}
                                                    </div>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                                            <form action="{{ route('admin.banner.promo.move', $pb->id) }}" method="post" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="direction" value="up">
                                                <button type="submit" class="btn btn-outline-primary btn-sm" title="Đưa lên vị trí trước"><i class="fas fa-arrow-up"></i></button>
                                            </form>
                                            <form action="{{ route('admin.banner.promo.move', $pb->id) }}" method="post" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="direction" value="down">
                                                <button type="submit" class="btn btn-outline-secondary btn-sm" title="Đẩy xuống vị trí sau"><i class="fas fa-arrow-down"></i></button>
                                            </form>
                                            <form action="{{ route('admin.banner.promo.toggle', $pb->id) }}" method="post" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm {{ $pb->is_active ? 'btn-warning' : 'btn-success' }}">
                                                    {{ $pb->is_active ? 'Tạm ẩn' : 'Bật lại' }}
                                                </button>
                                            </form>
                                            <button type="button" class="btn btn-outline-info btn-sm" data-toggle="collapse" data-target="#promoEditPanel-{{ $pb->id }}">
                                                <i class="fas fa-edit mr-1"></i> Sửa
                                            </button>
                                            <a href="{{ route('admin.banner.promo.delete', $pb->id) }}" data-confirm="Xoá vĩnh viễn banner &quot;{{ $pb->title }}&quot;?" onclick="return confirm(this.getAttribute('data-confirm'))" class="btn btn-outline-danger btn-sm">
                                                <i class="fas fa-trash-alt"></i>
                                            </a>
                                        </div>
                                    </div>

                                    @php
                                        $deskSizeInfo = \App\Http\Controllers\Admin\BannerController::inspectLocalBannerSize($pb->image_desktop, 200);
                                        $mobSizeInfo  = $pb->image_mobile ? \App\Http\Controllers\Admin\BannerController::inspectLocalBannerSize($pb->image_mobile, 200) : null;
                                        $enSizeInfo   = $pb->image_en ? \App\Http\Controllers\Admin\BannerController::inspectLocalBannerSize($pb->image_en, 200) : null;
                                    @endphp
                                    <div class="pb-thumbs">
                                        <div class="pb-thumb-box" style="{{ !empty($deskSizeInfo['over']) ? 'border-color:#f59e0b;background:#fffbeb;' : '' }}">
                                            <div class="small font-weight-bold text-dark mb-1 d-flex align-items-center justify-content-between" style="gap:6px;">
                                                <span>🖥️ Desktop VI</span>
                                                @if(!empty($deskSizeInfo['exists']))
                                                    @if($deskSizeInfo['over'])
                                                        <span class="badge badge-warning text-dark" title="Banner vượt mức khuyến nghị 200KB"><i class="fas fa-exclamation-triangle"></i> {{ $deskSizeInfo['kb'] }} KB (&gt;200KB)</span>
                                                    @else
                                                        <span class="badge badge-light border text-success">{{ $deskSizeInfo['kb'] }} KB</span>
                                                    @endif
                                                @endif
                                            </div>
                                            <img src="{{ \App\Model\PromoBanner::normalizeMediaUrl($pb->image_desktop) }}" alt="{{ $pb->title }}">
                                        </div>
                                        @if($pb->image_mobile)
                                            <div class="pb-thumb-box" style="{{ !empty($mobSizeInfo['over']) ? 'border-color:#f59e0b;background:#fffbeb;' : '' }}">
                                                <div class="small font-weight-bold text-success mb-1 d-flex align-items-center justify-content-between" style="gap:6px;">
                                                    <span>📱 Mobile VI</span>
                                                    @if(!empty($mobSizeInfo['exists']))
                                                        @if($mobSizeInfo['over'])
                                                            <span class="badge badge-warning text-dark" title="Banner vượt mức khuyến nghị 200KB"><i class="fas fa-exclamation-triangle"></i> {{ $mobSizeInfo['kb'] }} KB (&gt;200KB)</span>
                                                        @else
                                                            <span class="badge badge-light border text-success">{{ $mobSizeInfo['kb'] }} KB</span>
                                                        @endif
                                                    @endif
                                                </div>
                                                <img src="{{ \App\Model\PromoBanner::normalizeMediaUrl($pb->image_mobile) }}" alt="{{ $pb->title }} Mobile">
                                            </div>
                                        @endif
                                        @if($pb->image_en)
                                            <div class="pb-thumb-box" style="{{ !empty($enSizeInfo['over']) ? 'border-color:#f59e0b;background:#fffbeb;' : '' }}">
                                                <div class="small font-weight-bold text-primary mb-1 d-flex align-items-center justify-content-between" style="gap:6px;">
                                                    <span>🇬🇧 Desktop EN</span>
                                                    @if(!empty($enSizeInfo['exists']))
                                                        @if($enSizeInfo['over'])
                                                            <span class="badge badge-warning text-dark" title="Banner vượt mức khuyến nghị 200KB"><i class="fas fa-exclamation-triangle"></i> {{ $enSizeInfo['kb'] }} KB (&gt;200KB)</span>
                                                        @else
                                                            <span class="badge badge-light border text-success">{{ $enSizeInfo['kb'] }} KB</span>
                                                        @endif
                                                    @endif
                                                </div>
                                                <img src="{{ \App\Model\PromoBanner::normalizeMediaUrl($pb->image_en) }}" alt="{{ $pb->title }} EN">
                                            </div>
                                        @endif
                                    </div>

                                    <div id="promoEditPanel-{{ $pb->id }}" class="collapse pb-edit-panel">
                                        <form action="{{ route('admin.banner.promo.update', $pb->id) }}" method="post" enctype="multipart/form-data" class="js-pb-scope-container">
                                            @csrf
                                            <div class="pb-grid-3 mb-2">
                                                <div>
                                                    <label class="pb-label">Tiêu đề Banner <span class="text-danger">*</span></label>
                                                    <input type="text" name="title" class="bn-input" required value="{{ $pb->title }}">
                                                </div>
                                                <div>
                                                    <label class="pb-label">Vị trí Slot</label>
                                                    <select name="slot_key" class="bn-input">
                                                        @foreach($slotMap as $sVal => $sLabel)
                                                            <option value="{{ $sVal }}" {{ $pb->slot_key === $sVal ? 'selected' : '' }}>{{ $sLabel }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="pb-grid-2">
                                                    <div>
                                                        <label class="pb-label">Độ ưu tiên</label>
                                                        <input type="number" name="priority" class="bn-input" value="{{ $pb->priority }}" min="0" max="9999">
                                                    </div>
                                                    <div>
                                                        <label class="pb-label">Thứ tự vị trí</label>
                                                        <input type="number" name="sort_order" class="bn-input" value="{{ $pb->sort_order }}" min="0" max="9999">
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="pb-grid-2 mb-2">
                                                <div class="bn-col">
                                                    <div class="bn-col-title"><span>🖥️ Thay ảnh Desktop (VI)</span></div>
                                                    <input type="file" name="image_desktop_file" accept="image/*" class="bn-file">
                                                    <input type="text" name="image_desktop_url" class="bn-input mt-1" value="{{ $pb->image_desktop }}" placeholder="Đường dẫn ảnh Desktop">
                                                </div>
                                                <div class="bn-col is-mobile">
                                                    <div class="bn-col-title text-success">
                                                        <span>📱 Ảnh Mobile (VI)</span>
                                                        @if($pb->image_mobile)
                                                            <a href="{{ route('admin.banner.promo.deleteImage', [$pb->id, 'image_mobile']) }}" onclick="return confirm('Xoá ảnh Mobile?')" class="btn btn-outline-danger btn-sm py-0 px-2">Xoá</a>
                                                        @endif
                                                    </div>
                                                    <input type="file" name="image_mobile_file" accept="image/*" class="bn-file">
                                                    <input type="text" name="image_mobile_url" class="bn-input mt-1" value="{{ $pb->image_mobile }}" placeholder="Bỏ trống nếu dùng ảnh Desktop">
                                                </div>
                                            </div>

                                            <div class="pb-grid-3 mb-2">
                                                <div>
                                                    <label class="pb-label">Link (VI)</label>
                                                    <input type="text" name="link_url" class="bn-input" value="{{ $pb->link_url }}">
                                                </div>
                                                <div>
                                                    <label class="pb-label">Alt Text (VI)</label>
                                                    <input type="text" name="alt_text" class="bn-input" value="{{ $pb->alt_text }}">
                                                </div>
                                                <div>
                                                    <label class="pb-label">Nhãn tag (VI)</label>
                                                    <input type="text" name="badge_text" class="bn-input" value="{{ $pb->badge_text }}">
                                                </div>
                                            </div>

                                            <div class="mb-2">
                                                <label class="pb-label">Phạm vi áp dụng</label>
                                                <div class="pb-preset-row">
                                                    @foreach($presetList as $preset)
                                                        <button type="button" class="pb-preset-btn js-pb-preset" data-scopes='@json($preset["scopes"])'>{{ $preset['label'] }}</button>
                                                    @endforeach
                                                    <button type="button" class="pb-preset-btn text-danger js-pb-preset" data-scopes='[]'>Bỏ chọn</button>
                                                </div>
                                                <div class="pb-scope-grid">
                                                    @foreach($scopeMap as $scKey => $scLabel)
                                                        <label class="pb-scope-item">
                                                            <input type="checkbox" name="target_scopes[]" value="{{ $scKey }}" class="js-pb-scope-cb" {{ in_array($scKey, $pbScopes, true) ? 'checked' : '' }}>
                                                            <span>{{ $scLabel }}</span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            </div>

                                            <div class="pb-grid-4 mb-2">
                                                <div>
                                                    <label class="pb-label">Slug danh mục cụ thể</label>
                                                    <input type="text" name="category_slugs" class="bn-input" value="{{ $pb->category_slugs }}">
                                                </div>
                                                <div>
                                                    <label class="pb-label">Kiểu hiển thị</label>
                                                    <select name="layout_mode" class="bn-input">
                                                        <option value="auto" {{ $pb->layout_mode === 'auto' ? 'selected' : '' }}>Tự động</option>
                                                        <option value="slider" {{ $pb->layout_mode === 'slider' ? 'selected' : '' }}>Slider</option>
                                                        <option value="stack" {{ $pb->layout_mode === 'stack' ? 'selected' : '' }}>Xếp dọc</option>
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="pb-label">Bắt đầu</label>
                                                    <input type="datetime-local" name="starts_at" class="bn-input" value="{{ $pb->starts_at ? $pb->starts_at->format('Y-m-d\TH:i') : '' }}">
                                                </div>
                                                <div>
                                                    <label class="pb-label">Kết thúc</label>
                                                    <input type="datetime-local" name="ends_at" class="bn-input" value="{{ $pb->ends_at ? $pb->ends_at->format('Y-m-d\TH:i') : '' }}">
                                                </div>
                                            </div>

                                            <details class="bn-en-details mb-2">
                                                <summary>🇬🇧 Chỉnh sửa bản Tiếng Anh (/en)</summary>
                                                <div class="pb-grid-2 mt-2 mb-2">
                                                    <div>
                                                        <label class="pb-label">Ảnh Desktop EN
                                                            @if($pb->image_en)
                                                                <a href="{{ route('admin.banner.promo.deleteImage', [$pb->id, 'image_en']) }}" class="text-danger ml-2">Xoá ảnh</a>
                                                            @endif
                                                        </label>
                                                        <input type="file" name="image_en_file" accept="image/*" class="bn-file">
                                                        <input type="text" name="image_en_url" class="bn-input mt-1" value="{{ $pb->image_en }}">
                                                    </div>
                                                    <div>
                                                        <label class="pb-label">Ảnh Mobile EN
                                                            @if($pb->image_en_mobile)
                                                                <a href="{{ route('admin.banner.promo.deleteImage', [$pb->id, 'image_en_mobile']) }}" class="text-danger ml-2">Xoá ảnh</a>
                                                            @endif
                                                        </label>
                                                        <input type="file" name="image_en_mobile_file" accept="image/*" class="bn-file">
                                                        <input type="text" name="image_en_mobile_url" class="bn-input mt-1" value="{{ $pb->image_en_mobile }}">
                                                    </div>
                                                </div>
                                                <div class="pb-grid-3">
                                                    <div>
                                                        <label class="pb-label">Link EN</label>
                                                        <input type="text" name="link_url_en" class="bn-input" value="{{ $pb->link_url_en }}">
                                                    </div>
                                                    <div>
                                                        <label class="pb-label">Alt EN</label>
                                                        <input type="text" name="alt_text_en" class="bn-input" value="{{ $pb->alt_text_en }}">
                                                    </div>
                                                    <div>
                                                        <label class="pb-label">Badge EN</label>
                                                        <input type="text" name="badge_text_en" class="bn-input" value="{{ $pb->badge_text_en }}">
                                                    </div>
                                                </div>
                                            </details>

                                            <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 10px;">
                                                <div class="d-flex flex-wrap align-items-center" style="gap: 16px;">
                                                    <label class="mb-0"><input type="checkbox" name="is_active" value="1" {{ $pb->is_active ? 'checked' : '' }}> Kích hoạt</label>
                                                    <label class="mb-0"><input type="checkbox" name="open_new_tab" value="1" {{ $pb->open_new_tab ? 'checked' : '' }}> Mở tab mới</label>
                                                    <label class="mb-0"><input type="checkbox" name="allow_close" value="1" {{ $pb->allow_close ? 'checked' : '' }}> Hiện nút đóng (×)</label>
                                                </div>
                                                <button type="submit" class="btn btn-success btn-sm font-weight-bold px-3">
                                                    <i class="fas fa-save mr-1"></i> Cập nhật Banner #{{ $pb->id }}
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>

<script>
(function () {
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.js-pb-preset');
        if (!btn) return;
        var container = btn.closest('.js-pb-scope-container');
        if (!container) return;
        var scopes = [];
        try { scopes = JSON.parse(btn.getAttribute('data-scopes') || '[]'); } catch (err) { scopes = []; }
        var cbs = container.querySelectorAll('.js-pb-scope-cb');
        for (var i = 0; i < cbs.length; i++) {
            cbs[i].checked = scopes.indexOf(cbs[i].value) !== -1;
        }
    });

    document.addEventListener('change', function (e) {
        var inp = e.target;
        if (!inp.classList || !inp.classList.contains('js-pb-preview-input')) return;
        var sel = inp.getAttribute('data-preview');
        var img = sel ? document.querySelector(sel) : null;
        if (!img || !inp.files || !inp.files[0]) return;
        var reader = new FileReader();
        reader.onload = function (ev) {
            img.src = ev.target.result;
            img.style.display = 'block';
        };
        reader.readAsDataURL(inp.files[0]);
    });

    // Drag & Drop sắp xếp vị trí Banner (HTML5 DnD kích hoạt qua tay cầm ⋮⋮)
    var sortLists = document.querySelectorAll('.js-pb-sortable');
    for (var sIdx = 0; sIdx < sortLists.length; sIdx++) {
        (function (listEl) {
            var draggedItem = null;
            var groupKey = listEl.getAttribute('data-slot-group') || '';
            var statusEl = document.querySelector('.js-pb-sort-status[data-group="' + groupKey + '"]');

            function setStatus(stateClass, text) {
                if (!statusEl) return;
                statusEl.className = 'pb-sort-status js-pb-sort-status ' + stateClass;
                statusEl.textContent = text;
            }

            function refreshBadges() {
                var cards = listEl.querySelectorAll(':scope > .pb-item');
                for (var i = 0; i < cards.length; i++) {
                    var badge = cards[i].querySelector('.js-pb-pos-badge');
                    if (badge) badge.textContent = '#' + (i + 1);
                }
            }

            function persistOrder() {
                var cards = listEl.querySelectorAll(':scope > .pb-item');
                var orderedIds = [];
                for (var i = 0; i < cards.length; i++) {
                    var idVal = parseInt(cards[i].getAttribute('data-id'), 10);
                    if (idVal > 0) orderedIds.push(idVal);
                }
                if (!orderedIds.length) return;

                setStatus('is-saving', 'Đang lưu vị trí...');
                fetch(listEl.getAttribute('data-reorder-url'), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': listEl.getAttribute('data-csrf') || '',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        ordered_ids: orderedIds,
                        slot_group: groupKey
                    })
                })
                .then(function (resp) { return resp.json(); })
                .then(function (data) {
                    if (data && data.ok) {
                        setStatus('is-saved', '✓ ' + (data.message || 'Đã lưu vị trí mới!'));
                        setTimeout(function () {
                            if (statusEl && statusEl.classList.contains('is-saved')) {
                                statusEl.className = 'pb-sort-status js-pb-sort-status';
                            }
                        }, 2600);
                    } else {
                        setStatus('is-error', (data && data.message) ? data.message : 'Lỗi lưu vị trí');
                    }
                })
                .catch(function () {
                    setStatus('is-error', 'Không kết nối được máy chủ khi lưu thứ tự');
                });
            }

            listEl.addEventListener('pointerdown', function (e) {
                var handle = e.target.closest('.js-pb-drag-handle');
                if (!handle) return;
                var card = handle.closest('.pb-item');
                if (card && card.parentElement === listEl) {
                    card.setAttribute('draggable', 'true');
                }
            });

            document.addEventListener('pointerup', function () {
                if (!draggedItem) {
                    var actives = listEl.querySelectorAll(':scope > .pb-item[draggable="true"]');
                    for (var i = 0; i < actives.length; i++) {
                        actives[i].setAttribute('draggable', 'false');
                    }
                }
            });

            listEl.addEventListener('dragstart', function (e) {
                var card = e.target.closest('.pb-item');
                if (!card || card.parentElement !== listEl || card.getAttribute('draggable') !== 'true') {
                    e.preventDefault();
                    return;
                }
                draggedItem = card;
                card.classList.add('is-dragging');
                if (e.dataTransfer) {
                    e.dataTransfer.effectAllowed = 'move';
                    e.dataTransfer.setData('text/plain', card.getAttribute('data-id') || '');
                }
            });

            listEl.addEventListener('dragover', function (e) {
                if (!draggedItem) return;
                e.preventDefault();
                if (e.dataTransfer) e.dataTransfer.dropEffect = 'move';
                var overCard = e.target.closest('.pb-item');
                var allCards = listEl.querySelectorAll(':scope > .pb-item');
                for (var i = 0; i < allCards.length; i++) {
                    allCards[i].classList.remove('is-drag-over');
                }
                if (!overCard || overCard === draggedItem || overCard.parentElement !== listEl) return;
                overCard.classList.add('is-drag-over');
                var rect = overCard.getBoundingClientRect();
                var insertAfter = (e.clientY - rect.top) > (rect.height / 2);
                if (insertAfter) {
                    listEl.insertBefore(draggedItem, overCard.nextSibling);
                } else {
                    listEl.insertBefore(draggedItem, overCard);
                }
                refreshBadges();
            });

            listEl.addEventListener('drop', function (e) {
                if (!draggedItem) return;
                e.preventDefault();
                refreshBadges();
                persistOrder();
            });

            listEl.addEventListener('dragend', function () {
                if (!draggedItem) return;
                draggedItem.classList.remove('is-dragging');
                draggedItem.setAttribute('draggable', 'false');
                var allCards = listEl.querySelectorAll(':scope > .pb-item');
                for (var i = 0; i < allCards.length; i++) {
                    allCards[i].classList.remove('is-drag-over');
                }
                draggedItem = null;
            });
        })(sortLists[sIdx]);
    }
})();
</script>
