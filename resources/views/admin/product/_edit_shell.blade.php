@php
    $mode = $mode ?? 'full';
    $typeMetaMap = [
        'laptop' => ['label' => 'Laptop', 'route' => 'admin.product.laptop'],
        'may-ban' => ['label' => 'Máy bàn (PC)', 'route' => 'admin.product.pc'],
        'man-hinh-may-tinh' => ['label' => 'Màn hình máy tính', 'route' => 'admin.product.screen'],
        'may-tinh-bang' => ['label' => 'Máy tính bảng', 'route' => 'admin.product.tablet'],
        'phu-kien' => ['label' => 'Phụ kiện', 'route' => 'admin.product.accessory'],
        'thiet-bi-van-phong' => ['label' => 'Thiết bị văn phòng', 'route' => 'admin.product.device'],
        'thiet-bi-mang' => ['label' => 'Thiết bị mạng', 'route' => 'admin.product.network'],
        'thiet-bi-luu-tru' => ['label' => 'Thiết bị lưu trữ', 'route' => 'admin.product.storage'],
        'linh-kien-laptop' => ['label' => 'Linh kiện Laptop', 'route' => 'admin.product.a-laptop'],
        'linh-kien-pc' => ['label' => 'Linh kiện PC', 'route' => 'admin.product.a-pc'],
        'phan-mem' => ['label' => 'Phần mềm bản quyền', 'route' => 'admin.product.phanmem'],
        'dong-ho-thong-minh' => ['label' => 'Đồng hồ thông minh', 'route' => 'admin.product.dongho'],
        'dien-thoai' => ['label' => 'Điện thoại', 'route' => 'admin.product.mobile'],
        'ram-laptop' => ['label' => 'RAM, SSD & Thanh lý', 'route' => 'admin.product.ramlaptop'],
        'ram-desktop' => ['label' => 'RAM, SSD & Thanh lý', 'route' => 'admin.product.ramlaptop'],
        'ssd' => ['label' => 'RAM, SSD & Thanh lý', 'route' => 'admin.product.ramlaptop'],
        'hang-thanh-ly' => ['label' => 'RAM, SSD & Thanh lý', 'route' => 'admin.product.ramlaptop'],
    ];
    $typeMeta = $typeMetaMap[$product->type] ?? ['label' => 'Sản phẩm', 'route' => 'admin.product.laptop'];
    $backUrl = route($typeMeta['route']);
    $frontUrl = in_array($product->type, ['ram-laptop', 'ram-desktop', 'ssd', 'hang-thanh-ly'])
        ? url('/hang-thanh-ly/' . $product->slug)
        : url('/' . $product->type . '/' . $product->slug);

    $imgSrc = $product->resize_picture ?: $product->picture;
    $imgUrl = $imgSrc ? (strpos($imgSrc, 'http') === 0 ? $imgSrc : '/upload/' . ltrim($imgSrc, '/')) : null;

    $totalConfigs = 0;
    $totalStock = 0;
    foreach ($product->color as $c) {
        foreach ($c->config as $cfg) {
            $totalConfigs++;
            if ($cfg->active && (int) ($cfg->sl_inventory ?? 0) > 0) {
                $totalStock += (int) $cfg->sl_inventory;
            }
        }
    }
    $reviewCount = $product->review ? $product->review->count() : 0;
    $isUnplaced = ((int) ($product->is_positioned ?? 1)) === 0;
    $enTrans = \App\Model\ProductTranslation::where('product_id', $product->id)->where('locale', 'en')->first();
    $hasEn = $enTrans && (trim((string) $enTrans->name) !== '' || trim((string) $enTrans->detail) !== '');

    $sections = $mode === 'accessory'
        ? [
            ['target' => '#collapseSEO', 'anchor' => '#seoEdit', 'icon' => 'fas fa-search', 'label' => 'SEO & Tên'],
            ['target' => '#collapseOne', 'anchor' => '#edit', 'icon' => 'fas fa-box-open', 'label' => 'Thông tin SP'],
            ['target' => '#collapseEN', 'anchor' => '#enEdit', 'icon' => 'fas fa-language', 'label' => 'Tiếng Anh (EN)' . ($hasEn ? ' ✓' : '')],
            ['target' => '#collapseTwo', 'anchor' => '#gift', 'icon' => 'fas fa-gift', 'label' => 'Khuyến mãi & Quà'],
            ['target' => '#collapseThree', 'anchor' => '#color', 'icon' => 'fas fa-palette', 'label' => 'Màu & Cấu hình (' . $totalConfigs . ')'],
            ['target' => '#collapseFour', 'anchor' => '#review', 'icon' => 'fas fa-star', 'label' => 'Đánh giá (' . $reviewCount . ')'],
        ]
        : [
            ['target' => '#collapseSEO', 'anchor' => '#seoEdit', 'icon' => 'fas fa-search', 'label' => 'SEO & Tên'],
            ['target' => '#collapseOne', 'anchor' => '#edit', 'icon' => 'fas fa-box-open', 'label' => 'Thông tin SP'],
            ['target' => '#collapseEN', 'anchor' => '#enEdit', 'icon' => 'fas fa-language', 'label' => 'Tiếng Anh (EN)' . ($hasEn ? ' ✓' : '')],
            ['target' => '#collapseTwo', 'anchor' => '#gift', 'icon' => 'fas fa-gift', 'label' => 'KM & Quà tặng'],
            ['target' => '#collapseParam', 'anchor' => '#param', 'icon' => 'fas fa-sliders-h', 'label' => 'Bộ lọc'],
            ['target' => '#collapseThree', 'anchor' => '#color', 'icon' => 'fas fa-palette', 'label' => 'Màu & Cấu hình (' . $totalConfigs . ')'],
            ['target' => '#collapseFour', 'anchor' => '#review', 'icon' => 'fas fa-star', 'label' => 'Đánh giá (' . $reviewCount . ')'],
            ['target' => '#collapseFive', 'anchor' => '#combo', 'icon' => 'fas fa-layer-group', 'label' => 'Combo mua kèm'],
            ['target' => '#collapseQA', 'anchor' => '#qa', 'icon' => 'fas fa-question-circle', 'label' => 'Hỏi đáp trên'],
            ['target' => '#collapseQAB', 'anchor' => '#question', 'icon' => 'fas fa-shield-alt', 'label' => 'Chính sách dưới'],
        ];
@endphp

<style>
    /* ===== Clean Non-Sticky Admin Product Edit UI (Readable Typography, Crisp Borders) ===== */
    .pe-page {
        font-size: 14.5px;
        color: #1e293b;
    }
    .pe-header-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        padding: 16px 20px 14px;
        margin-bottom: 16px;
    }
    .pe-header-top {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        margin-bottom: 12px;
    }
    .pe-product-summary {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
        flex: 1;
    }
    .pe-thumb {
        width: 58px;
        height: 58px;
        border-radius: 9px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        object-fit: contain;
        padding: 3px;
        flex-shrink: 0;
    }
    .pe-product-title {
        font-size: 19px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 6px 0;
        line-height: 1.3;
        word-break: break-word;
    }
    .pe-badges {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
    }
    .pe-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 13px;
        font-weight: 600;
    }
    .pe-badge-neutral { background: #f1f5f9; color: #334155; }
    .pe-badge-blue { background: #eff6ff; color: #1d4ed8; }
    .pe-badge-indigo { background: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe; }
    .pe-badge-green { background: #dcfce7; color: #166534; }
    .pe-badge-red { background: #fee2e2; color: #b91c1c; }
    .pe-badge-amber { background: #fef3c7; color: #b45309; border: 1px solid #fcd34d; }

    .pe-header-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }
    .pe-header-actions .btn {
        font-size: 13.5px;
        font-weight: 600;
        padding: 7px 13px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    /* Quick-Jump Pills */
    .pe-nav-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 7px;
        padding-top: 12px;
        border-top: 1px solid #e2e8f0;
    }
    .pe-jump-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 8px;
        font-size: 13.5px;
        font-weight: 600;
        color: #334155;
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .pe-jump-pill:hover {
        background: #eff6ff;
        border-color: #60a5fa;
        color: #1d4ed8;
    }
    .pe-jump-pill.is-active {
        background: #1d4ed8;
        border-color: #1d4ed8;
        color: #ffffff;
    }

    /* Full-width Clean Accordion Sections */
    .pe-page .card > .card-body.card-main {
        padding: 0;
        background-color: transparent;
    }
    .pe-page .card-main > .container-xl,
    .pe-page .card-main .container {
        max-width: 100%;
        width: 100%;
        padding-left: 0;
        padding-right: 0;
    }
    .pe-page #accordion {
        margin-bottom: 14px;
    }
    .pe-page #accordion > .card {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        overflow: hidden;
        margin-bottom: 0;
    }
    .pe-page #accordion > .card > .card-header {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 0;
    }
    .pe-page #accordion > .card > .card-header .btn-collapse {
        width: 100%;
        text-align: left;
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 14px 20px;
        font-size: 16px;
        font-weight: 700 !important;
        color: #0f172a;
        text-decoration: none;
        transition: background 0.15s ease;
    }
    .pe-page #accordion > .card > .card-header .btn-collapse:hover {
        background: #eff6ff;
        color: #1d4ed8;
    }
    .pe-page #accordion > .card > .card-header .btn-collapse i {
        color: #2563eb;
        font-size: 16px;
        width: 22px;
        text-align: center;
    }
    .pe-page #accordion > .card .card-body {
        padding: 20px 22px;
        font-size: 14.5px;
    }
    /* Fix stylenew.css table.table td a { color: #fff } inside Edit tables */
    .pe-page table.table td a:not(.btn) { color: #1d4ed8; }
    .pe-page table.table td a.text-success { color: #16a34a; }
    .pe-page table.table td a.text-danger { color: #dc2626; }
    .pe-page table.table td i { font-size: 14px; }

    /* Crisp 4-Side Borders on All Form Controls (Fixes Material bottom-only border look) */
    .pe-page label {
        font-size: 14px;
        font-weight: 600;
        color: #1e293b;
        margin-bottom: 6px;
    }
    .pe-page .form-control {
        font-size: 14.5px;
        min-height: 40px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #ffffff;
        color: #0f172a;
        padding: 8px 12px;
    }
    .pe-page textarea.form-control {
        min-height: 96px;
        line-height: 1.5;
    }
    .pe-page .form-control:focus {
        border-color: #2563eb;
        background: #ffffff;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }
    .pe-page .select2-container--default .select2-selection--single,
    .pe-page .select2-container--default .select2-selection--multiple {
        min-height: 40px;
        border: 1px solid #cbd5e1 !important;
        border-radius: 8px;
        font-size: 14px;
        padding: 4px 8px;
        background: #ffffff;
    }
    .pe-page .btn-primary,
    .pe-page .btn-success {
        font-size: 14.5px;
        font-weight: 600;
        padding: 9px 22px;
        border-radius: 8px;
    }
    .pe-page .table { font-size: 14px; }
    .pe-page .table thead th {
        background: #f1f5f9;
        font-size: 13.5px;
        font-weight: 700;
        color: #334155;
    }
    .pe-page .img_thongtinsp img {
        max-width: 240px;
        height: auto;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        margin-top: 10px;
        padding: 4px;
        background: #ffffff;
    }
    .pe-page .nav-tabs {
        padding: 12px 20px 0;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }
    .pe-page .tab-content {
        padding: 18px 20px;
    }

    /* Floating Back-To-Top button (tiny, unobtrusive) */
    #peBackTopBtn {
        position: fixed;
        right: 22px;
        bottom: 22px;
        z-index: 999;
        display: none;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        border-radius: 999px;
        background: #0f172a;
        color: #ffffff;
        border: none;
        font-size: 13px;
        font-weight: 600;
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.22);
        cursor: pointer;
    }
    #peBackTopBtn:hover { background: #1d4ed8; }
</style>

<!-- Static Clean Product Edit Header (No floating sticky box!) -->
<div class="pe-header-card" id="peTopAnchor">
    <div class="pe-header-top">
        <div class="pe-product-summary">
            @if ($imgUrl)
                <img src="{{ $imgUrl }}" alt="{{ $product->name }}" class="pe-thumb" onerror="this.remove()">
            @endif
            <div style="min-width: 0;">
                <h4 class="pe-product-title">{{ $product->name }}</h4>
                <div class="pe-badges">
                    <span class="pe-badge pe-badge-neutral">ID: #{{ $product->id }}</span>
                    <span class="pe-badge pe-badge-blue">{{ $typeMeta['label'] }}</span>
                    @if ($product->active)
                        <span class="pe-badge pe-badge-green"><i class="fas fa-check-circle"></i> Đang hoạt động</span>
                    @else
                        <span class="pe-badge pe-badge-red"><i class="fas fa-pause-circle"></i> Tạm dừng</span>
                    @endif
                    <span class="pe-badge {{ $totalStock > 0 ? 'pe-badge-green' : 'pe-badge-neutral' }}">
                        <i class="fas fa-cubes"></i> Tồn kho: {{ number_format($totalStock) }}
                    </span>
                    @if ($hasEn)
                        <span class="pe-badge pe-badge-indigo" id="peEnStatusBadge">
                            <i class="fas fa-globe"></i> Đã có Tiếng Anh (EN)
                        </span>
                    @else
                        <span class="pe-badge pe-badge-neutral" id="peEnStatusBadge">
                            <i class="fas fa-globe"></i> Chưa có Tiếng Anh
                        </span>
                    @endif
                    @if ($isUnplaced)
                        <span class="pe-badge pe-badge-amber" id="peUnplacedBadge">
                            <i class="fas fa-star"></i> Chưa xếp vị trí
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <div class="pe-header-actions">
            @if ($isUnplaced)
                <button type="button" class="btn btn-warning" id="peSmartPlaceBtn"
                        title="Xếp ngay sau SP còn tồn kho (> 0) và trước SP tồn kho = 0">
                    <i class="fas fa-magic"></i> Xếp vị trí mặc định
                </button>
            @endif
            <a href="{{ $frontUrl }}" target="_blank" rel="noopener" class="btn btn-outline-primary">
                <i class="fas fa-external-link-alt"></i> Xem ngoài web
            </a>
            <button type="button" class="btn btn-outline-secondary" id="peToggleAllBtn" data-expanded="0">
                <i class="fas fa-expand-arrows-alt"></i> <span>Mở tất cả</span>
            </button>
            <a href="{{ $backUrl }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Quay lại {{ $typeMeta['label'] }}
            </a>
        </div>
    </div>

    <!-- Quick Jump Section Pills -->
    <div class="pe-nav-pills" id="peNavPills">
        @foreach ($sections as $sec)
            <button type="button"
                    class="pe-jump-pill"
                    data-target="{{ $sec['target'] }}"
                    data-anchor="{{ $sec['anchor'] }}">
                <i class="{{ $sec['icon'] }}"></i>
                <span>{{ $sec['label'] }}</span>
            </button>
        @endforeach
    </div>
</div>

<button type="button" id="peBackTopBtn" title="Lên đầu trang & thanh mục lục">
    <i class="fas fa-arrow-up"></i> Mục lục
</button>

<script>
(function() {
    document.addEventListener('DOMContentLoaded', function() {
        var $ = window.jQuery;
        if (!$) return;

        // Ẩn gọn ảnh preview bị lỗi file local
        $('.pe-page .img_thongtinsp img').on('error', function() {
            $(this).closest('.img_thongtinsp').hide();
        });

        var $collapses = $('.pe-page .collapse[id^="collapse"]');
        var $pills = $('#peNavPills .pe-jump-pill');

        if (window.location.hash === '#enEdit' && $('#collapseEN').length) {
            $('#collapseEN').addClass('show');
            setTimeout(function() {
                $('html, body').animate({ scrollTop: Math.max(0, $('#collapseEN').closest('.card').offset().top - 24) }, 220);
            }, 120);
        } else if ($collapses.filter('.show').length === 0) {
            $('#collapseOne').addClass('show');
        }

        function syncActivePills() {
            $pills.each(function() {
                var target = $(this).data('target');
                $(this).toggleClass('is-active', $(target).hasClass('show'));
            });
        }
        syncActivePills();

        $collapses.on('shown.bs.collapse hidden.bs.collapse', syncActivePills);

        // Quick-jump pill click: mở mục & cuộn mượt tới đúng đầu card
        $pills.on('click', function() {
            var target = $(this).data('target');
            var anchor = $(this).data('anchor');
            var $targetEl = $(target);
            if ($targetEl.length) {
                $targetEl.collapse('show');
            }
            var $scrollEl = $targetEl.length ? $targetEl.closest('.card') : $(anchor);
            if ($scrollEl.length) {
                $('html, body').animate({
                    scrollTop: Math.max(0, $scrollEl.offset().top - 24)
                }, 260);
            }
            setTimeout(syncActivePills, 220);
        });

        // Nút nhỏ cuộn lên mục lục khi kéo trang xuống sâu
        var $topBtn = $('#peBackTopBtn');
        $(window).on('scroll', function() {
            if ($(this).scrollTop() > 360) {
                $topBtn.css('display', 'inline-flex');
            } else {
                $topBtn.hide();
            }
        });
        $topBtn.on('click', function() {
            $('html, body').animate({ scrollTop: Math.max(0, $('#peTopAnchor').offset().top - 20) }, 240);
        });

        // Mở tất cả / Thu gọn tất cả
        $('#peToggleAllBtn').on('click', function() {
            var $btn = $(this);
            var isExpanded = $btn.attr('data-expanded') === '1';
            if (isExpanded) {
                $collapses.collapse('hide');
                $btn.attr('data-expanded', '0').find('span').text('Mở tất cả');
                $btn.find('i').attr('class', 'fas fa-expand-arrows-alt');
            } else {
                $collapses.collapse('show');
                $btn.attr('data-expanded', '1').find('span').text('Thu gọn tất cả');
                $btn.find('i').attr('class', 'fas fa-compress-arrows-alt');
            }
        });

        // Tự động phân tách dấu chấm (VD: 31.000.000) khi gõ giá
        $(document).on('input', '.js-price-input', function() {
            var el = this;
            var digits = String(el.value || '').replace(/[^\d]/g, '').replace(/^0+(?=\d)/, '');
            el.value = digits ? digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
        });

        // Xếp vị trí mặc định trực tiếp từ trang Sửa sản phẩm
        $('#peSmartPlaceBtn').on('click', function() {
            var $btn = $(this);
            $btn.prop('disabled', true);
            $.ajax({
                url: "{{ route('admin.product.smartPlace') }}",
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    id: {{ (int) $product->id }},
                    types: @json([$product->type])
                },
                success: function(res) {
                    if (res && res.success) {
                        $btn.remove();
                        $('#peUnplacedBadge')
                            .removeClass('pe-badge-amber')
                            .addClass('pe-badge-green')
                            .html('<i class="fas fa-check"></i> Đã xếp vị trí #' + (res.rank || ''));
                        alert(res.message);
                    } else {
                        $btn.prop('disabled', false);
                        alert((res && res.message) || 'Không thể xếp vị trí');
                    }
                },
                error: function() {
                    $btn.prop('disabled', false);
                    alert('Lỗi kết nối khi xếp vị trí mặc định');
                }
            });
        });
    });
})();
</script>
