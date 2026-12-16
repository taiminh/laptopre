@php
    $stats = $stats ?? ['total' => 0, 'unplaced' => 0, 'stocked' => 0, 'out_of_stock' => 0];
    $types = $types ?? ['laptop'];
    $showPageFilter = $showPageFilter ?? false;
    $showBoxFilter = $showBoxFilter ?? true;
    $showExport = $showExport ?? false;
    $canManage = auth()->user()->isAdminOrSuper() || ((int) auth()->user()->role === 2 && (int) auth()->user()->active === 1);
    $isPaginator = $items instanceof \Illuminate\Pagination\LengthAwarePaginator;
    $startOffset = $isPaginator ? (($items->currentPage() - 1) * $items->perPage()) : 0;
    $currentStockFilter = request()->get('stock_filter', '');
    $currentEnFilter = request()->get('en_filter', '');
    $currentPerPage = (int) request()->get('per_page', 20);
    $hasFilters = request()->filled('name') || request()->filled('active') || request()->filled('status')
        || request()->filled('slug_value') || request()->filled('box') || request()->filled('stock_filter')
        || request()->filled('en_filter');
@endphp

<style>
    /* =========================================================================
       Admin Product Index — Clean, Compact, Readable, Zero Legacy CSS Conflicts
       ========================================================================= */
    .pm-page {
        font-size: 14px;
        color: #1e293b;
    }
    .pm-page .page-header {
        margin-bottom: 12px;
    }
    .pm-card {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        background: #ffffff;
    }
    .pm-card-header {
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        padding: 14px 18px;
        border-radius: 12px 12px 0 0;
    }
    .pm-header-top {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 12px;
    }
    .pm-title-group {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 12px;
    }
    .pm-title-group h4 {
        font-size: 18px;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }
    .pm-stat-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }
    .pm-stat-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 11px;
        border-radius: 999px;
        font-size: 13px;
        font-weight: 600;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #334155;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .pm-stat-pill:hover {
        background: #eff6ff;
        border-color: #93c5fd;
        color: #1d4ed8;
        text-decoration: none;
    }
    .pm-stat-pill.is-active {
        background: #1d4ed8;
        border-color: #1d4ed8;
        color: #ffffff;
    }
    .pm-stat-pill.pill-stock {
        background: #ecfdf5;
        border-color: #a7f3d0;
        color: #047857;
    }
    .pm-stat-pill.pill-stock.is-active {
        background: #059669;
        border-color: #059669;
        color: #ffffff;
    }
    .pm-stat-pill.pill-unplaced {
        background: #fffbeb;
        border-color: #fcd34d;
        color: #b45309;
    }
    .pm-stat-pill.pill-unplaced.is-active {
        background: #d97706;
        border-color: #d97706;
        color: #ffffff;
    }
    .pm-header-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }
    .pm-btn-add {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 13px;
        font-size: 13.5px;
        font-weight: 600;
        border-radius: 7px;
    }

    /* ===== Filter Bar: Clean Single Horizontal Flex Row (No .form-control Material border bug) ===== */
    .pm-filter-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        padding: 9px 11px;
    }
    .pm-ctrl {
        height: 36px;
        padding: 0 10px;
        font-size: 13.5px;
        color: #0f172a;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        outline: none;
        transition: border-color 0.15s, box-shadow 0.15s;
    }
    .pm-ctrl:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }
    .pm-ctrl-search {
        flex: 1 1 210px;
        min-width: 180px;
    }
    .pm-ctrl-select {
        flex: 0 1 142px;
        min-width: 122px;
        max-width: 170px;
    }
    .pm-ctrl-perpage {
        flex: 0 0 124px;
    }
    .pm-filter-actions {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        flex: 0 0 auto;
    }
    .pm-filter-actions .btn {
        height: 36px;
        padding: 0 14px;
        font-size: 13.5px;
        font-weight: 600;
        border-radius: 7px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        white-space: nowrap;
    }

    /* Unplaced New Products Banner */
    .pm-unplaced-banner {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
        border: 1px solid #f59e0b;
        border-left: 4px solid #d97706;
        border-radius: 9px;
        padding: 10px 14px;
        margin-bottom: 10px;
        color: #78350f;
        font-size: 13.5px;
    }
    .pm-unplaced-banner strong { color: #92400e; }

    /* Compact Toolbar */
    .pm-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 10px;
    }
    .pm-drag-hint {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        font-size: 13px;
        color: #475569;
    }
    .pm-drag-hint i {
        color: #2563eb;
        font-size: 13px;
    }
    .pm-bulk-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        padding: 4px 10px;
        border-radius: 7px;
    }
    .pm-bulk-bar .btn {
        font-size: 13px;
        font-weight: 600;
        padding: 3px 10px;
        border-radius: 6px;
    }

    /* ===== Balanced Product Table ===== */
    .pm-table-wrap {
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        overflow-x: auto;
        background: #ffffff;
    }
    table.pm-table {
        width: 100%;
        min-width: 900px;
        table-layout: fixed;
        border-collapse: collapse;
        margin: 0;
        background: #ffffff;
    }
    table.pm-table thead th {
        background: #f1f5f9;
        color: #334155;
        font-size: 12.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.02em;
        padding: 9px 10px;
        border-bottom: 2px solid #cbd5e1;
        text-align: left;
        vertical-align: middle;
        white-space: nowrap;
    }
    table.pm-table thead th.is-center {
        text-align: center;
    }
    table.pm-table tbody td {
        padding: 10px 9px;
        vertical-align: top;
        border-top: 1px solid #e2e8f0;
        font-size: 14px;
        color: #1e293b;
        word-wrap: break-word;
    }
    table.pm-table tbody tr {
        background: #ffffff;
        transition: background-color 0.12s ease;
    }
    table.pm-table tbody tr:hover {
        background: #f8fafc;
    }
    table.pm-table tbody tr.pm-row-unplaced {
        background: #fffbeb;
        box-shadow: inset 4px 0 0 #f59e0b;
    }
    table.pm-table tbody tr.pm-row-unplaced:hover {
        background: #fef3c7;
    }
    table.pm-table tbody tr.pm-drag-ghost {
        opacity: 0.45;
        background: #dbeafe;
    }
    table.pm-table tbody tr.pm-drag-chosen {
        background: #eff6ff;
        box-shadow: 0 6px 18px rgba(37, 99, 235, 0.18);
    }

    /* Col 1: Drag + Rank + Checkbox */
    .pm-order-box {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 5px;
    }
    .pm-drag-handle {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        border-radius: 6px;
        background: #f1f5f9;
        color: #64748b;
        cursor: grab;
        border: 1px solid #cbd5e1;
        transition: all 0.15s ease;
        font-size: 13px;
    }
    .pm-drag-handle:hover {
        background: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
    }
    .pm-drag-handle:active { cursor: grabbing; }
    .pm-rank-badge {
        font-size: 12px;
        font-weight: 700;
        color: #475569;
        background: #e2e8f0;
        padding: 1px 6px;
        border-radius: 5px;
        line-height: 1.35;
    }
    .pm-rank-badge.is-new {
        background: #f59e0b;
        color: #ffffff;
    }
    .pm-checkbox {
        width: 16px;
        height: 16px;
        cursor: pointer;
        accent-color: #2563eb;
        margin: 0;
        flex-shrink: 0;
    }

    /* Col 2: Product Info */
    .pm-product-head {
        display: flex;
        align-items: flex-start;
        gap: 8px;
    }
    .pm-thumb {
        width: 44px;
        height: 44px;
        border-radius: 7px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        object-fit: contain;
        flex-shrink: 0;
        padding: 2px;
    }
    .pm-product-info {
        min-width: 0;
        flex: 1;
    }
    a.pm-product-name {
        display: block;
        font-size: 14.5px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.38;
        text-decoration: none;
        margin-bottom: 6px;
        word-break: break-word;
    }
    a.pm-product-name:hover {
        color: #1d4ed8;
        text-decoration: underline;
    }
    .pm-meta-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 5px;
    }
    .pm-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 7px;
        border-radius: 5px;
        font-size: 12px;
        font-weight: 600;
        line-height: 1.35;
        white-space: nowrap;
    }
    .pm-badge i { font-size: 11px; }
    .pm-badge-id { background: #f1f5f9; color: #475569; }
    .pm-badge-stock-ok { background: #dcfce7; color: #166534; }
    .pm-badge-stock-zero { background: #f1f5f9; color: #64748b; }
    .pm-badge-unplaced { background: #fef3c7; color: #b45309; border: 1px solid #fcd34d; }
    a.pm-badge-web {
        background: #eff6ff;
        color: #1d4ed8;
        text-decoration: none;
    }
    a.pm-badge-web:hover {
        background: #dbeafe;
        color: #1e40af;
        text-decoration: none;
    }
    .pm-unplaced-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        margin-top: 7px;
        padding-top: 7px;
        border-top: 1px dashed #f59e0b;
    }
    .pm-btn-smart {
        font-size: 12.5px;
        font-weight: 600;
        padding: 3px 9px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    /* Col 3: Status & Toggles */
    .pm-status-select {
        width: 100%;
        height: 32px;
        font-size: 13.5px;
        font-weight: 500;
        border-radius: 6px;
        border: 1px solid #cbd5e1;
        padding: 0 7px;
        background: #ffffff;
        color: #0f172a;
        margin-bottom: 6px;
    }
    .pm-toggle-stack {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .pm-toggle-line {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 4px 8px;
        font-size: 13px;
        white-space: nowrap;
    }
    .pm-toggle-line span.lbl {
        color: #64748b;
        font-weight: 500;
    }
    .pm-toggle-line a {
        font-weight: 700;
        font-size: 13px;
        text-decoration: none;
    }
    .pm-toggle-line a:hover { text-decoration: underline; }

    /* Col 4: Configs — Spacious 3-Price Row + Compact Inline 2-SKU Row */
    .pm-config-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 8px 10px;
        margin-bottom: 7px;
    }
    .pm-config-card:last-child { margin-bottom: 0; }
    .pm-config-card.is-inactive {
        opacity: 0.72;
        background: #f1f5f9;
    }
    .pm-config-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 7px;
    }
    .pm-config-title {
        display: flex;
        align-items: flex-start;
        gap: 7px;
        font-size: 13.5px;
        font-weight: 600;
        color: #0f172a;
        line-height: 1.35;
        cursor: pointer;
        margin: 0;
        min-width: 0;
        flex: 1;
    }
    .pm-config-title input { margin-top: 2px; }
    .pm-config-badges {
        display: flex;
        align-items: center;
        gap: 5px;
        flex-shrink: 0;
    }
    .pm-price-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
    }
    .pm-field {
        display: flex;
        flex-direction: column;
        gap: 2px;
        min-width: 0;
    }
    .pm-field-head {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 4px;
        font-size: 12px;
        font-weight: 600;
        color: #475569;
        white-space: nowrap;
    }
    .pm-price-preview {
        color: #dc2626;
        font-weight: 700;
        font-size: 12.5px;
        font-variant-numeric: tabular-nums;
    }
    .pm-inline-input {
        width: 100%;
        height: 31px;
        padding: 2px 8px;
        font-size: 13.5px;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        background: #ffffff;
        color: #0f172a;
        transition: border-color 0.15s, background-color 0.25s;
    }
    .pm-inline-input:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.14);
    }
    .pm-inline-input.is-saved {
        border-color: #10b981;
        background-color: #ecfdf5;
    }

    /* Compact 1-line SKU bar */
    .pm-sku-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 8px;
        margin-top: 6px;
    }
    .pm-sku-group {
        display: flex;
        align-items: stretch;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        background: #ffffff;
        overflow: hidden;
        height: 29px;
    }
    .pm-sku-group:focus-within {
        border-color: #2563eb;
        box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.12);
    }
    .pm-sku-prefix {
        display: inline-flex;
        align-items: center;
        padding: 0 8px;
        background: #f1f5f9;
        border-right: 1px solid #e2e8f0;
        font-size: 12px;
        font-weight: 600;
        color: #475569;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .pm-sku-group input {
        border: none;
        outline: none;
        width: 100%;
        min-width: 0;
        padding: 0 8px;
        font-size: 13px;
        font-weight: 500;
        color: #0f172a;
        background: transparent;
    }
    .pm-sku-group input.is-saved {
        background: #ecfdf5;
    }

    /* Col 5: Actions — Fits Comfortably Inside 122px With Zero Clipping */
    .pm-action-stack {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }
    .pm-act-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        height: 30px;
        padding: 0 6px;
        font-size: 13px;
        font-weight: 600;
        border-radius: 6px;
        width: 100%;
        text-decoration: none;
        border: 1px solid transparent;
        cursor: pointer;
        white-space: nowrap;
        box-sizing: border-box;
        transition: filter 0.12s ease, background 0.12s ease;
    }
    .pm-act-btn i { font-size: 12px; }
    .pm-act-btn:hover {
        filter: brightness(0.95);
        text-decoration: none;
    }
    .pm-act-edit { background: #0ea5e9; color: #ffffff; }
    .pm-act-edit:hover { color: #ffffff; }
    .pm-act-copy { background: #fef3c7; border-color: #fcd34d; color: #92400e; }
    .pm-act-copy:hover { color: #78350f; }
    .pm-act-del { background: #fee2e2; border-color: #fca5a5; color: #b91c1c; }
    .pm-act-del:hover { color: #991b1b; }
    .pm-act-pos { background: #f8fafc; border-color: #cbd5e1; color: #334155; }
    .pm-act-pos:hover { background: #eff6ff; border-color: #60a5fa; color: #1d4ed8; }
    .pm-act-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        gap: 4px;
    }
    .pm-act-row .pm-act-btn {
        padding: 0 3px;
        font-size: 12px;
        gap: 3px;
    }

    /* Floating Toast */
    #pmToast {
        position: fixed;
        bottom: 24px;
        right: 24px;
        z-index: 99999;
        min-width: 280px;
        max-width: 440px;
        padding: 12px 18px;
        border-radius: 10px;
        background: #0f172a;
        color: #ffffff;
        font-size: 14px;
        font-weight: 500;
        box-shadow: 0 10px 28px rgba(15, 23, 42, 0.28);
        display: none;
        align-items: center;
        gap: 10px;
    }
    #pmToast.show {
        display: flex;
        animation: pmFadeIn 0.2s ease;
    }
    #pmToast.is-success { background: #065f46; }
    #pmToast.is-error { background: #991b1b; }
    @keyframes pmFadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>

<div class="pcoded-main-container pm-page">
    <div class="pcoded-content">
        <!-- Breadcrumb -->
        <div class="page-header">
            <div class="page-block">
                <div class="row align-items-center">
                    <div class="col-md-12">
                        <ul class="breadcrumb mb-0">
                            <li class="breadcrumb-item">
                                <a href="{{ route('admin.index.index') }}"><i class="feather icon-home"></i></a>
                            </li>
                            <li class="breadcrumb-item">Quản lý sản phẩm</li>
                            <li class="breadcrumb-item">{{ $pageTitle }}</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-sm-12">
                <div class="card pm-card">
                    <div class="pm-card-header">
                        <div class="pm-header-top">
                            <div class="pm-title-group">
                                <h4>{{ $pageTitle }}</h4>
                                <div class="pm-stat-pills">
                                    <a href="{{ route($routeName) }}"
                                       class="pm-stat-pill {{ $currentStockFilter === '' && !$hasFilters ? 'is-active' : '' }}">
                                        <span>Tất cả ({{ number_format($stats['total']) }})</span>
                                    </a>
                                    <a href="{{ route($routeName, array_merge(request()->except('page'), ['stock_filter' => 'in_stock'])) }}"
                                       class="pm-stat-pill pill-stock {{ $currentStockFilter === 'in_stock' ? 'is-active' : '' }}">
                                        <i class="fas fa-cubes"></i>
                                        <span>Còn tồn kho ({{ number_format($stats['stocked']) }})</span>
                                    </a>
                                    <a href="{{ route($routeName, array_merge(request()->except('page'), ['stock_filter' => 'out_of_stock'])) }}"
                                       class="pm-stat-pill {{ $currentStockFilter === 'out_of_stock' ? 'is-active' : '' }}">
                                        <i class="fas fa-box-open"></i>
                                        <span>Tồn kho = 0 ({{ number_format($stats['out_of_stock']) }})</span>
                                    </a>
                                    <a href="{{ route($routeName, array_merge(request()->except('page'), ['en_filter' => 'has_en'])) }}"
                                       class="pm-stat-pill {{ $currentEnFilter === 'has_en' ? 'is-active' : '' }}"
                                       title="Lọc sản phẩm đã có bản Tiếng Anh">
                                        <i class="fas fa-globe"></i>
                                        <span>Có EN ({{ number_format($stats['en_count'] ?? 0) }})</span>
                                    </a>
                                    @if ($stats['unplaced'] > 0)
                                        <a href="{{ route($routeName, array_merge(request()->except('page'), ['stock_filter' => 'unplaced'])) }}"
                                           class="pm-stat-pill pill-unplaced {{ $currentStockFilter === 'unplaced' ? 'is-active' : '' }}">
                                            <i class="fas fa-star"></i>
                                            <span>Chưa xếp (<span id="pmUnplacedPillCount">{{ number_format($stats['unplaced']) }}</span>)</span>
                                        </a>
                                    @endif
                                </div>
                            </div>

                            <div class="pm-header-actions">
                                @if ($canManage)
                                    <button type="button"
                                            class="btn btn-outline-primary pm-btn-add"
                                            id="pmNormalizeBtn"
                                            title="Sắp xếp lại vị trí theo ưu tiên tồn kho cao (sl_inventory) và chuẩn hóa chỉ số gọn đẹp">
                                        <i class="fas fa-sort-amount-down"></i>
                                        <span>Ưu tiên tồn kho cao</span>
                                    </button>
                                    <a href="{{ route('admin.product.add') }}" class="btn btn-success pm-btn-add">
                                        <i class="fas fa-plus-circle"></i>
                                        <span>Thêm sản phẩm</span>
                                    </a>
                                @endif
                            </div>
                        </div>

                        <!-- Filter Form: Single Clean Horizontal Row -->
                        <form action="{{ route($routeName) }}" method="get" class="pm-filter-bar">
                            <input type="text" class="pm-ctrl pm-ctrl-search" name="name"
                                   placeholder="Tìm tên SP, mã SP, cấu hình, mã KOV..."
                                   value="{{ request()->get('name') }}">

                            <select class="pm-ctrl pm-ctrl-select" name="active">
                                <option value="">Hiển thị: Tất cả</option>
                                <option value="1" {{ request()->get('active') === '1' ? 'selected' : '' }}>Hoạt động</option>
                                <option value="0" {{ request()->get('active') === '0' ? 'selected' : '' }}>Tạm dừng</option>
                            </select>

                            <select class="pm-ctrl pm-ctrl-select" name="status">
                                <option value="">Hàng: Tất cả</option>
                                <option value="1" {{ request()->get('status') === '1' ? 'selected' : '' }}>Còn hàng</option>
                                <option value="2" {{ request()->get('status') === '2' ? 'selected' : '' }}>Hàng sắp về</option>
                                <option value="3" {{ request()->get('status') === '3' ? 'selected' : '' }}>Vui lòng liên hệ</option>
                                <option value="0" {{ request()->get('status') === '0' ? 'selected' : '' }}>Hết hàng</option>
                            </select>

                            <select class="pm-ctrl pm-ctrl-select" name="stock_filter">
                                <option value="">Kho: Tất cả</option>
                                <option value="in_stock" {{ $currentStockFilter === 'in_stock' ? 'selected' : '' }}>Còn tồn kho (&gt; 0)</option>
                                <option value="out_of_stock" {{ $currentStockFilter === 'out_of_stock' ? 'selected' : '' }}>Hết tồn kho (= 0)</option>
                                <option value="unplaced" {{ $currentStockFilter === 'unplaced' ? 'selected' : '' }}>Chưa xếp vị trí</option>
                            </select>

                            <select class="pm-ctrl pm-ctrl-select" name="en_filter">
                                <option value="">Tiếng Anh: Tất cả</option>
                                <option value="has_en" {{ $currentEnFilter === 'has_en' ? 'selected' : '' }}>Đã có EN</option>
                                <option value="missing_en" {{ $currentEnFilter === 'missing_en' ? 'selected' : '' }}>Chưa có EN</option>
                            </select>

                            @if ($showPageFilter)
                                <select class="pm-ctrl pm-ctrl-select" name="slug_value">
                                    <option value="">Trang sản phẩm</option>
                                    @foreach (App\Model\Parameter::where('parent_id', 32)->get() as $parameter)
                                        <option {{ request()->get('slug_value') == $parameter->slug_value ? 'selected' : '' }}
                                                value="{{ $parameter->slug_value }}">{{ $parameter->value }}</option>
                                        @if ($parameter->child->count())
                                            @foreach ($parameter->child as $child)
                                                <option {{ request()->get('slug_value') == $child->slug_value ? 'selected' : '' }}
                                                        value="{{ $child->slug_value }}">— {{ $child->value }}</option>
                                            @endforeach
                                        @endif
                                    @endforeach
                                </select>
                            @endif

                            @if ($showBoxFilter)
                                <select class="pm-ctrl pm-ctrl-select" name="box">
                                    <option value="">Loại sản phẩm</option>
                                    @foreach (App\Model\Parameter::where('parent_id', 1)->get() as $parameter)
                                        <option {{ request()->get('box') == $parameter->slug_value ? 'selected' : '' }}
                                                value="{{ $parameter->slug_value }}">{{ $parameter->value }}</option>
                                        @if ($parameter->child->count())
                                            @foreach ($parameter->child as $child)
                                                <option {{ request()->get('box') == $child->slug_value ? 'selected' : '' }}
                                                        value="{{ $child->slug_value }}">— {{ $child->value }}</option>
                                            @endforeach
                                        @endif
                                    @endforeach
                                </select>
                            @endif

                            <select class="pm-ctrl pm-ctrl-perpage" name="per_page" title="Số sản phẩm trên mỗi trang">
                                <option value="20" {{ $currentPerPage === 20 ? 'selected' : '' }}>20 / trang</option>
                                <option value="50" {{ $currentPerPage === 50 ? 'selected' : '' }}>50 / trang</option>
                                <option value="100" {{ $currentPerPage === 100 ? 'selected' : '' }}>100 / trang</option>
                            </select>

                            <div class="pm-filter-actions">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search"></i> Lọc
                                </button>
                                @if ($hasFilters || $currentPerPage !== 20)
                                    <a href="{{ route($routeName) }}" class="btn btn-outline-secondary" title="Xóa bộ lọc">
                                        <i class="fas fa-times"></i>
                                    </a>
                                @endif
                            </div>
                        </form>
                    </div>

                    <div class="card-body" style="padding: 12px 18px 18px;">
                        @include('errors.msg')
                        @include('errors.toast')

                        @if ($stats['unplaced'] > 0 && $canManage)
                            <div class="pm-unplaced-banner" id="pmUnplacedBanner">
                                <div>
                                    <i class="fas fa-exclamation-circle mr-1"></i>
                                    Hiện có <strong><span id="pmUnplacedBannerCount">{{ $stats['unplaced'] }}</span> sản phẩm mới chưa xếp vị trí</strong> ở trên cùng.
                                    Kéo thả vào vị trí mong muốn hoặc nhấn <strong>Xếp mặc định</strong> (tự đặt <strong>sau SP tồn kho &gt; 0 và trước SP tồn kho = 0</strong>).
                                </div>
                                <button type="button" class="btn btn-warning font-weight-bold" id="pmSmartPlaceAllBtn" style="white-space: nowrap; font-size: 13.5px;">
                                    <i class="fas fa-magic mr-1"></i> Xếp mặc định tất cả ({{ $stats['unplaced'] }})
                                </button>
                            </div>
                        @endif

                        <form action="{{ route('admin.ajax.activeProduct') }}" method="post" id="pmBulkForm">
                            @csrf
                            <div class="pm-toolbar">
                                <div class="pm-drag-hint">
                                    <i class="fas fa-grip-vertical"></i>
                                    <span>Kéo <strong>⋮⋮</strong> ở cột đầu để đổi vị trí (tự lưu). Giá hiển thị chuẩn phân tách dấu chấm (VD: <strong>31.000.000 đ</strong>) tránh nhập sai số 0.</span>
                                </div>

                                @if ($canManage)
                                    <div class="pm-bulk-bar d-none edit">
                                        <span class="font-weight-bold text-primary mr-1" id="pmSelectedCount">Đã chọn: 0</span>
                                        <button class="btn btn-outline-primary" type="submit" name="display" value="1">
                                            <i class="fas fa-eye"></i> Hiện
                                        </button>
                                        <button class="btn btn-outline-warning" type="submit" name="hide" value="1">
                                            <i class="fas fa-eye-slash"></i> Ẩn
                                        </button>
                                        @if ($showExport)
                                            <button class="btn btn-outline-success" type="submit" name="export" value="1">
                                                <i class="fas fa-file-excel"></i> Xuất Excel
                                            </button>
                                        @endif
                                        @if (auth()->user()->isAdminOrSuper())
                                            <button class="btn btn-outline-danger" type="submit" name="delete" value="1"
                                                    onclick="return confirm('Bạn có chắc muốn xóa các sản phẩm đã chọn?')">
                                                <i class="fas fa-trash-alt"></i> Xóa
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            <div class="pm-table-wrap">
                                <table class="pm-table" id="example">
                                    <colgroup>
                                        <col style="width: 58px;">
                                        <col style="width: 22%;">
                                        <col style="width: 158px;">
                                        <col style="width: auto;">
                                        <col style="width: 122px;">
                                    </colgroup>
                                    <thead>
                                        <tr>
                                            <th class="is-center">
                                                <div class="d-flex flex-column align-items-center" style="gap: 4px;">
                                                    <span>#</span>
                                                    <input class="pm-checkbox checkbox" type="checkbox" id="all" title="Chọn tất cả" />
                                                </div>
                                            </th>
                                            <th>Sản phẩm &amp; Tồn kho</th>
                                            <th>Trạng thái</th>
                                            <th>Cấu hình, Giá &amp; Mã SP</th>
                                            <th class="is-center">Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody id="pmSortableBody">
                                        @php
                                            $positionedCounter = $startOffset;
                                        @endphp
                                        @forelse ($items as $item)
                                            @php
                                                $isUnplaced = ((int) ($item->is_positioned ?? 1)) === 0;
                                                if (!$isUnplaced) {
                                                    $positionedCounter++;
                                                }
                                                $maxQty = (int) ($item->max_qty ?? 0);
                                                $sumQty = (int) ($item->sum_qty ?? 0);
                                                $displayStock = $sumQty > 0 ? $sumQty : $maxQty;
                                                $frontUrl = in_array($item->type, ['ram-laptop', 'ram-desktop', 'ssd', 'hang-thanh-ly'])
                                                    ? url('/hang-thanh-ly/' . $item->slug)
                                                    : url('/' . $item->type . '/' . $item->slug);
                                                $imgSrc = $item->resize_picture ?: $item->picture;
                                                $imgUrl = $imgSrc ? (strpos($imgSrc, 'http') === 0 ? $imgSrc : '/upload/' . ltrim($imgSrc, '/')) : null;
                                                $allConfigs = collect();
                                                foreach ($item->color as $c) {
                                                    foreach ($c->config as $cfg) {
                                                        $allConfigs->push($cfg);
                                                    }
                                                }
                                            @endphp
                                            <tr class="pm-row {{ $isUnplaced ? 'pm-row-unplaced' : '' }}"
                                                data-id="{{ $item->id }}"
                                                data-positioned="{{ $isUnplaced ? '0' : '1' }}"
                                                data-condition="{{ (int) $item->condition }}">
                                                <td>
                                                    <div class="pm-order-box">
                                                        @if ($canManage)
                                                            <span class="pm-drag-handle" title="Giữ và kéo để đổi vị trí">
                                                                <i class="fas fa-grip-vertical"></i>
                                                            </span>
                                                        @endif
                                                        <span class="pm-rank-badge {{ $isUnplaced ? 'is-new' : '' }}">
                                                            {{ $isUnplaced ? 'MỚI' : '#' . $positionedCounter }}
                                                        </span>
                                                        <input class="pm-checkbox checkbox medium-checkbox"
                                                               type="checkbox"
                                                               name="check[]"
                                                               value="{{ $item->id }}"
                                                               id="chk-{{ $item->id }}" />
                                                    </div>
                                                </td>

                                                <td>
                                                    <div class="pm-product-head">
                                                        @if ($imgUrl)
                                                            <img src="{{ $imgUrl }}" alt="{{ $item->name }}" class="pm-thumb" loading="lazy"
                                                                 onerror="this.remove()">
                                                        @endif
                                                        <div class="pm-product-info">
                                                            <a href="{{ $canManage ? route('admin.product.edit', $item->id) : $frontUrl }}"
                                                               class="pm-product-name">
                                                                {{ $item->name }}
                                                            </a>
                                                            <div class="pm-meta-row">
                                                                <span class="pm-badge pm-badge-id">ID: {{ $item->id }}</span>
                                                                @if ($maxQty > 0)
                                                                    <span class="pm-badge pm-badge-stock-ok" title="Tổng tồn kho sl_inventory đang bật">
                                                                        <i class="fas fa-cubes"></i> Kho: {{ number_format($displayStock) }}
                                                                    </span>
                                                                @else
                                                                    <span class="pm-badge pm-badge-stock-zero" title="Tồn kho sl_inventory = 0">
                                                                        Kho: 0
                                                                    </span>
                                                                @endif
                                                                @if ($isUnplaced)
                                                                    <span class="pm-badge pm-badge-unplaced">Chưa xếp</span>
                                                                @endif
                                                                @if (!empty($item->has_en))
                                                                    <a href="{{ $canManage ? route('admin.product.edit', $item->id) . '#enEdit' : $frontUrl }}"
                                                                       class="pm-badge" style="background:#eef2ff;color:#4338ca;text-decoration:none;"
                                                                       title="EN: {{ $item->en_name }}">
                                                                        <i class="fas fa-globe"></i> EN ✓
                                                                    </a>
                                                                @else
                                                                    <a href="{{ $canManage ? route('admin.product.edit', $item->id) . '#enEdit' : $frontUrl }}"
                                                                       class="pm-badge pm-badge-stock-zero" style="text-decoration:none;"
                                                                       title="Chưa có bản dịch Tiếng Anh — bấm để thêm">
                                                                        Chưa EN
                                                                    </a>
                                                                @endif
                                                                <a href="{{ $frontUrl }}" target="_blank" rel="noopener"
                                                                   class="pm-badge pm-badge-web" title="Xem ngoài trang web">
                                                                    <i class="fas fa-external-link-alt"></i> Web
                                                                </a>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    @if ($isUnplaced && $canManage)
                                                        <div class="pm-unplaced-actions">
                                                            <button type="button"
                                                                    class="btn btn-warning pm-btn-smart js-smart-place"
                                                                    data-id="{{ $item->id }}"
                                                                    title="Xếp ngay sau các SP còn tồn kho (> 0) và trước SP tồn kho = 0">
                                                                <i class="fas fa-magic"></i> Xếp mặc định
                                                            </button>
                                                            <button type="button"
                                                                    class="btn btn-outline-primary pm-btn-smart js-place-top"
                                                                    data-id="{{ $item->id }}"
                                                                    title="Đưa lên vị trí #1 đầu danh sách">
                                                                <i class="fas fa-arrow-up"></i> #1
                                                            </button>
                                                        </div>
                                                    @endif
                                                </td>

                                                <td>
                                                    <select class="pm-status-select"
                                                            id="status-{{ $item->id }}"
                                                            onchange="getStatus({{ $item->id }})"
                                                            {{ $canManage ? '' : 'disabled' }}>
                                                        <option value="1" {{ $item->status == 1 ? 'selected' : '' }}>Còn hàng</option>
                                                        <option value="2" {{ $item->status == 2 ? 'selected' : '' }}>Hàng sắp về</option>
                                                        <option value="3" {{ $item->status == 3 ? 'selected' : '' }}>Vui lòng gọi</option>
                                                        <option value="0" {{ $item->status == 0 ? 'selected' : '' }}>Hết hàng</option>
                                                    </select>

                                                    <div class="pm-toggle-stack">
                                                        <div class="pm-toggle-line">
                                                            <span class="lbl">Hiển thị:</span>
                                                            <span id="result-{{ $item->id }}">
                                                                @if ($item->active)
                                                                    <a href="javascript:void(0)" onclick="return getActive({{ $item->id }})" class="text-success">Kích hoạt</a>
                                                                @else
                                                                    <a href="javascript:void(0)" onclick="return getActive({{ $item->id }})" class="text-danger">Tạm dừng</a>
                                                                @endif
                                                            </span>
                                                        </div>
                                                        <div class="pm-toggle-line">
                                                            <span class="lbl">Sale:</span>
                                                            <span id="sale-{{ $item->id }}">
                                                                @if ($item->flash_sale)
                                                                    <a href="javascript:void(0)" onclick="return getSale({{ $item->id }})" class="text-success">Có</a>
                                                                @else
                                                                    <a href="javascript:void(0)" onclick="return getSale({{ $item->id }})" class="text-danger">Không</a>
                                                                @endif
                                                            </span>
                                                        </div>
                                                    </div>
                                                </td>

                                                <td>
                                                    @if ($allConfigs->count() > 0)
                                                        @foreach ($allConfigs as $config)
                                                            @php
                                                                $cfgStock = (int) ($config->sl_inventory ?? 0);
                                                                $cfgPrice = is_numeric($config->price) ? (int) $config->price : 0;
                                                                $cfgPromo = is_numeric($config->price_promotion) ? (int) $config->price_promotion : 0;
                                                                $cfgOnline = is_numeric($config->price_online) ? (int) $config->price_online : 0;
                                                                $fmtPrice = $cfgPrice > 0 ? number_format($cfgPrice, 0, ',', '.') : '';
                                                                $fmtPromo = $cfgPromo > 0 ? number_format($cfgPromo, 0, ',', '.') : '';
                                                                $fmtOnline = $cfgOnline > 0 ? number_format($cfgOnline, 0, ',', '.') : '';
                                                            @endphp
                                                            <div class="pm-config-card {{ $config->active ? '' : 'is-inactive' }}">
                                                                <div class="pm-config-top">
                                                                    <label class="pm-config-title">
                                                                        <input name="config[]"
                                                                               class="{{ $item->id }} pm-checkbox checkbox"
                                                                               value="{{ $config->id }}"
                                                                               type="checkbox"
                                                                               id="{{ $item->id }}-{{ $config->id }}" />
                                                                        <span>
                                                                            <span class="text-muted">#{{ $config->id }}:</span>
                                                                            {{ \Illuminate\Support\Str::limit($config->name, 140) }}
                                                                        </span>
                                                                    </label>
                                                                    <div class="pm-config-badges">
                                                                        @if ($cfgStock > 0)
                                                                            <span class="pm-badge pm-badge-stock-ok">Tồn: {{ number_format($cfgStock) }}</span>
                                                                        @else
                                                                            <span class="pm-badge pm-badge-stock-zero">Tồn: 0</span>
                                                                        @endif
                                                                        @if (!$config->active)
                                                                            <span class="pm-badge" style="background:#fee2e2;color:#b91c1c;">Tắt</span>
                                                                        @endif
                                                                    </div>
                                                                </div>

                                                                <!-- Row 1: 3 Prices (formatted 31.000.000 đ) -->
                                                                <div class="pm-price-grid">
                                                                    <div class="pm-field">
                                                                        <div class="pm-field-head">
                                                                            <span>Giá gốc</span>
                                                                            <span class="pm-price-preview" id="price-{{ $config->id }}">{{ number_format($cfgPrice, 0, ',', '.') }} đ</span>
                                                                        </div>
                                                                        <input type="text" inputmode="numeric"
                                                                               class="input js-price-input pm-inline-input"
                                                                               name="price"
                                                                               value="{{ $fmtPrice }}"
                                                                               data-orig="{{ $cfgPrice }}"
                                                                               id="{{ $config->id }}"
                                                                               placeholder="0"
                                                                               {{ $canManage ? '' : 'readonly' }}>
                                                                    </div>
                                                                    <div class="pm-field">
                                                                        <div class="pm-field-head">
                                                                            <span>Giá KM</span>
                                                                            <span class="pm-price-preview" id="price_promotion-{{ $config->id }}">{{ number_format($cfgPromo, 0, ',', '.') }} đ</span>
                                                                        </div>
                                                                        <input type="text" inputmode="numeric"
                                                                               class="input js-price-input pm-inline-input"
                                                                               name="price_promotion"
                                                                               value="{{ $fmtPromo }}"
                                                                               data-orig="{{ $cfgPromo }}"
                                                                               id="{{ $config->id }}"
                                                                               placeholder="0"
                                                                               {{ $canManage ? '' : 'readonly' }}>
                                                                    </div>
                                                                    <div class="pm-field">
                                                                        <div class="pm-field-head">
                                                                            <span>Giá online</span>
                                                                            <span class="pm-price-preview" id="price_online-{{ $config->id }}">{{ number_format($cfgOnline, 0, ',', '.') }} đ</span>
                                                                        </div>
                                                                        <input type="text" inputmode="numeric"
                                                                               class="input js-price-input pm-inline-input"
                                                                               name="price_online"
                                                                               value="{{ $fmtOnline }}"
                                                                               data-orig="{{ $cfgOnline }}"
                                                                               id="{{ $config->id }}"
                                                                               placeholder="0"
                                                                               {{ $canManage ? '' : 'readonly' }}>
                                                                    </div>
                                                                </div>

                                                                <!-- Row 2: Compact Inline SKU -->
                                                                <div class="pm-sku-grid">
                                                                    <div class="pm-sku-group">
                                                                        <span class="pm-sku-prefix">Mã SP</span>
                                                                        <input type="text" class="input" name="masanpham"
                                                                               value="{{ $config->masanpham }}"
                                                                               data-orig="{{ $config->masanpham }}"
                                                                               id="{{ $config->id }}"
                                                                               placeholder="Nhập mã SP..."
                                                                               {{ $canManage ? '' : 'readonly' }}>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    @else
                                                        <div class="text-center text-muted py-3" style="font-size: 13.5px;">
                                                            <i class="fas fa-info-circle mr-1"></i> Chưa có cấu hình
                                                        </div>
                                                    @endif
                                                </td>

                                                <td>
                                                    <div class="pm-action-stack">
                                                        @if ($canManage)
                                                            <a href="{{ route('admin.product.edit', $item->id) }}" class="pm-act-btn pm-act-edit">
                                                                <i class="feather icon-edit"></i> Sửa
                                                            </a>
                                                            <div class="pm-act-row">
                                                                <a onclick="return confirm('Copy sản phẩm này? Bản sao sẽ nằm ở khu vực Chưa xếp vị trí trên cùng.')"
                                                                   href="{{ route('admin.product.duplicate', $item->id) }}"
                                                                   class="pm-act-btn pm-act-copy"
                                                                   title="Copy sản phẩm">
                                                                    <i class="feather icon-copy"></i> Copy
                                                                </a>
                                                                @if (auth()->user()->isAdminOrSuper())
                                                                    <a onclick="return confirm('Bạn có muốn xóa sản phẩm này không?')"
                                                                       href="{{ route('admin.product.delete', $item->id) }}"
                                                                       class="pm-act-btn pm-act-del"
                                                                       title="Xóa sản phẩm">
                                                                        <i class="feather icon-trash-2"></i> Xoá
                                                                    </a>
                                                                @endif
                                                            </div>
                                                            @if (!$isUnplaced)
                                                                <div class="pm-act-row">
                                                                    <button type="button"
                                                                            class="pm-act-btn pm-act-pos js-place-top"
                                                                            data-id="{{ $item->id }}"
                                                                            title="Đưa lên đầu #1">
                                                                        <i class="fas fa-angle-double-up"></i> #1
                                                                    </button>
                                                                    <button type="button"
                                                                            class="pm-act-btn pm-act-pos js-smart-place"
                                                                            data-id="{{ $item->id }}"
                                                                            title="Xếp ngay sau nhóm tồn kho (&gt; 0) và trước nhóm tồn kho = 0">
                                                                        <i class="fas fa-magic"></i>
                                                                    </button>
                                                                </div>
                                                            @endif
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center py-5 text-muted" style="font-size: 15px;">
                                                    <i class="fas fa-box-open fa-2x mb-2 d-block"></i>
                                                    Không tìm thấy sản phẩm phù hợp.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            @if ($isPaginator)
                                <div class="d-flex flex-wrap align-items-center justify-content-between mt-3" style="gap: 10px;">
                                    <div class="text-muted" style="font-size: 13.5px;">
                                        Hiển thị <strong>{{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }}</strong>
                                        trong tổng số <strong>{{ number_format($items->total()) }}</strong> sản phẩm
                                    </div>
                                    <div>
                                        {{ $items->appends(request()->input())->links() }}
                                    </div>
                                </div>
                            @endif
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Floating Toast -->
<div id="pmToast" role="status" aria-live="polite">
    <i class="fas fa-check-circle" id="pmToastIcon"></i>
    <span id="pmToastMsg">Đã lưu thay đổi</span>
</div>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script>
(function() {
    var PM_TYPES = @json($types);
    var PM_CSRF = '{{ csrf_token() }}';
    var PM_START_OFFSET = {{ (int) $startOffset }};
    var PM_CAN_MANAGE = {{ $canManage ? 'true' : 'false' }};
    var toastTimer = null;

    function stripDigits(val) {
        return String(val || '').replace(/[^\d]/g, '');
    }

    function formatDots(digits) {
        if (!digits) return '';
        var clean = String(digits).replace(/^0+(?=\d)/, '');
        return clean.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function showPmToast(msg, type) {
        var el = document.getElementById('pmToast');
        var icon = document.getElementById('pmToastIcon');
        var text = document.getElementById('pmToastMsg');
        if (!el) return;
        el.className = 'show ' + (type === 'error' ? 'is-error' : 'is-success');
        icon.className = type === 'error' ? 'fas fa-exclamation-triangle' : 'fas fa-check-circle';
        text.textContent = msg || 'Đã lưu thay đổi!';
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function() {
            el.className = '';
        }, 3400);
    }

    function updateRankNumbers() {
        var rows = document.querySelectorAll('#pmSortableBody tr.pm-row');
        var rank = PM_START_OFFSET;
        rows.forEach(function(tr) {
            var isPositioned = tr.getAttribute('data-positioned') === '1';
            var badge = tr.querySelector('.pm-rank-badge');
            if (!badge) return;
            if (isPositioned) {
                rank++;
                badge.textContent = '#' + rank;
                badge.classList.remove('is-new');
                tr.classList.remove('pm-row-unplaced');
            } else {
                badge.textContent = 'MỚI';
                badge.classList.add('is-new');
                tr.classList.add('pm-row-unplaced');
            }
        });
    }

    function updateUnplacedBadges(remaining) {
        var pillCount = document.getElementById('pmUnplacedPillCount');
        var bannerCount = document.getElementById('pmUnplacedBannerCount');
        var banner = document.getElementById('pmUnplacedBanner');
        if (pillCount) pillCount.textContent = remaining;
        if (bannerCount) bannerCount.textContent = remaining;
        if (banner && remaining <= 0) {
            banner.style.display = 'none';
        }
    }

    function syncBulkBar() {
        var checkedNum = $('input[name="check[]"]:checked').length;
        var checkedCon = $('input[name="config[]"]:checked').length;
        var total = checkedNum + checkedCon;
        if (total > 0) {
            $('.edit').removeClass('d-none');
            $('#pmSelectedCount').text('Đã chọn: ' + total);
        } else {
            $('.edit').addClass('d-none');
        }
    }

    if (PM_CAN_MANAGE) {
        $('#all').on('change', function() {
            $('#pmSortableBody input[name="check[]"]').prop('checked', this.checked);
            syncBulkBar();
        });

        $(document).on('change', 'input[name="check[]"]', function() {
            var val = $(this).val();
            if (val) {
                $('input[name="config[]"].' + val).prop('checked', this.checked);
            }
            syncBulkBar();
        });

        $(document).on('change', 'input[name="config[]"]', function() {
            syncBulkBar();
        });

        // Live format price with dots (VD: 31.000.000) while typing to prevent missing zeros
        $(document).on('input', '.js-price-input', function() {
            var input = this;
            var selEnd = input.selectionEnd || 0;
            var digitsBefore = stripDigits(input.value.slice(0, selEnd)).length;
            var allDigits = stripDigits(input.value);
            var formatted = formatDots(allDigits);
            input.value = formatted;

            // Restore caret right after the same digit count
            var newPos = 0, seen = 0;
            while (newPos < formatted.length && seen < digitsBefore) {
                if (/\d/.test(formatted[newPos])) seen++;
                newPos++;
            }
            if (input.setSelectionRange) {
                input.setSelectionRange(newPos, newPos);
            }

            // Live preview update (VD: 31.000.000 đ)
            var previewEl = document.getElementById(input.name + '-' + input.id);
            if (previewEl) {
                previewEl.textContent = (formatted || '0') + ' đ';
            }
        });

        // Inline price & SKU save on blur (only when changed)
        $(document).on('blur', '.input', function() {
            var $input = $(this);
            var type = this.name;
            var id = this.id;
            if (!id || !type) return;

            var isPrice = $input.hasClass('js-price-input');
            var payloadVal = isPrice ? (stripDigits(this.value) || '0') : $.trim(this.value);
            var origVal = String($input.attr('data-orig') || '');
            if (payloadVal === origVal) return;

            if (isPrice) {
                var num = parseInt(payloadVal, 10) || 0;
                this.value = num > 0 ? formatDots(String(num)) : '';
            }

            $.ajax({
                url: "{{ route('admin.product.getPrice') }}",
                type: 'GET',
                cache: false,
                data: {
                    price: payloadVal,
                    id: id,
                    type: type
                },
                success: function(data) {
                    $input.attr('data-orig', payloadVal);
                    $input.addClass('is-saved');
                    setTimeout(function() { $input.removeClass('is-saved'); }, 1200);
                    if (isPrice) {
                        $('#' + type + '-' + id).text(data);
                        showPmToast('Đã cập nhật giá: ' + data, 'success');
                    } else {
                        showPmToast('Đã cập nhật mã sản phẩm!', 'success');
                    }
                },
                error: function() {
                    showPmToast('Có lỗi khi cập nhật cấu hình!', 'error');
                }
            });
        });

        // SortableJS Drag & Drop
        var tbody = document.getElementById('pmSortableBody');
        if (tbody && typeof Sortable !== 'undefined') {
            Sortable.create(tbody, {
                handle: '.pm-drag-handle',
                animation: 170,
                ghostClass: 'pm-drag-ghost',
                chosenClass: 'pm-drag-chosen',
                onEnd: function(evt) {
                    if (evt.oldIndex === evt.newIndex) return;
                    var movedRow = evt.item;
                    var movedId = parseInt(movedRow.getAttribute('data-id'), 10);
                    var orderedIds = [];
                    tbody.querySelectorAll('tr.pm-row').forEach(function(tr) {
                        var pid = parseInt(tr.getAttribute('data-id'), 10);
                        if (pid) orderedIds.push(pid);
                    });

                    $.ajax({
                        url: "{{ route('admin.product.reorder') }}",
                        type: 'POST',
                        data: {
                            _token: PM_CSRF,
                            ordered_ids: orderedIds,
                            moved_id: movedId,
                            types: PM_TYPES
                        },
                        success: function(res) {
                            if (res && res.success) {
                                movedRow.setAttribute('data-positioned', '1');
                                var unplacedActions = movedRow.querySelector('.pm-unplaced-actions');
                                if (unplacedActions) unplacedActions.remove();
                                var unplacedBadge = movedRow.querySelector('.pm-badge-unplaced');
                                if (unplacedBadge) unplacedBadge.remove();
                                updateRankNumbers();
                                if (typeof res.unplaced_remaining !== 'undefined') {
                                    updateUnplacedBadges(res.unplaced_remaining);
                                }
                                showPmToast(res.message || 'Đã cập nhật vị trí!', 'success');
                            } else {
                                showPmToast((res && res.message) || 'Không thể lưu vị trí', 'error');
                            }
                        },
                        error: function() {
                            showPmToast('Lỗi kết nối khi lưu vị trí kéo thả!', 'error');
                        }
                    });
                }
            });
        }

        // Smart default place (1 product)
        $(document).on('click', '.js-smart-place', function() {
            var $btn = $(this);
            var id = $btn.data('id');
            $btn.prop('disabled', true);
            $.ajax({
                url: "{{ route('admin.product.smartPlace') }}",
                type: 'POST',
                data: {
                    _token: PM_CSRF,
                    id: id,
                    types: PM_TYPES
                },
                success: function(res) {
                    if (res && res.success) {
                        showPmToast(res.message, 'success');
                        setTimeout(function() { window.location.reload(); }, 650);
                    } else {
                        $btn.prop('disabled', false);
                        showPmToast((res && res.message) || 'Không thể xếp vị trí', 'error');
                    }
                },
                error: function() {
                    $btn.prop('disabled', false);
                    showPmToast('Lỗi khi xếp vị trí mặc định!', 'error');
                }
            });
        });

        // Smart default place ALL unplaced products
        $('#pmSmartPlaceAllBtn').on('click', function() {
            if (!confirm('Xếp tất cả sản phẩm mới vào ngay sau nhóm còn tồn kho (> 0) và trước nhóm tồn kho = 0?')) return;
            var $btn = $(this);
            $btn.prop('disabled', true);
            $.ajax({
                url: "{{ route('admin.product.smartPlace') }}",
                type: 'POST',
                data: {
                    _token: PM_CSRF,
                    all_unplaced: 1,
                    types: PM_TYPES
                },
                success: function(res) {
                    if (res && res.success) {
                        showPmToast(res.message, 'success');
                        setTimeout(function() { window.location.reload(); }, 700);
                    } else {
                        $btn.prop('disabled', false);
                        showPmToast((res && res.message) || 'Có lỗi xảy ra', 'error');
                    }
                },
                error: function() {
                    $btn.prop('disabled', false);
                    showPmToast('Lỗi kết nối khi xếp hàng loạt!', 'error');
                }
            });
        });

        // Place at Top #1
        $(document).on('click', '.js-place-top', function() {
            var $btn = $(this);
            var id = $btn.data('id');
            $btn.prop('disabled', true);
            $.ajax({
                url: "{{ route('admin.product.placeTop') }}",
                type: 'POST',
                data: {
                    _token: PM_CSRF,
                    id: id,
                    types: PM_TYPES
                },
                success: function(res) {
                    if (res && res.success) {
                        showPmToast(res.message, 'success');
                        setTimeout(function() { window.location.reload(); }, 600);
                    } else {
                        $btn.prop('disabled', false);
                        showPmToast((res && res.message) || 'Có lỗi xảy ra', 'error');
                    }
                },
                error: function() {
                    $btn.prop('disabled', false);
                    showPmToast('Lỗi khi đưa sản phẩm lên đầu!', 'error');
                }
            });
        });

        // Normalize positions prioritizing high sl_inventory
        $('#pmNormalizeBtn').on('click', function() {
            if (!confirm('Sắp xếp lại vị trí toàn bộ sản phẩm đã xếp trong danh mục này theo thứ tự ưu tiên tồn kho cao (sl_inventory giảm dần, giữ nguyên thứ tự tương đối khi bằng tồn kho) và chuẩn hóa số đẹp?')) {
                return;
            }
            var $btn = $(this);
            $btn.prop('disabled', true);
            $.ajax({
                url: "{{ route('admin.product.normalizePositions') }}",
                type: 'POST',
                data: {
                    _token: PM_CSRF,
                    types: PM_TYPES,
                    mode: 'stock_priority'
                },
                success: function(res) {
                    if (res && res.success) {
                        showPmToast(res.message, 'success');
                        setTimeout(function() { window.location.reload(); }, 750);
                    } else {
                        $btn.prop('disabled', false);
                        showPmToast((res && res.message) || 'Có lỗi xảy ra', 'error');
                    }
                },
                error: function() {
                    $btn.prop('disabled', false);
                    showPmToast('Lỗi khi chuẩn hóa vị trí!', 'error');
                }
            });
        });
    }

    window.getActive = function(id) {
        if (!PM_CAN_MANAGE) return false;
        $.ajax({
            url: "{{ route('admin.product.active') }}",
            type: 'GET',
            cache: false,
            data: { id: id },
            success: function(data) {
                $('#result-' + id).html(data);
                showPmToast('Đã cập nhật trạng thái hiển thị!', 'success');
            },
            error: function() {
                showPmToast('Có lỗi khi đổi trạng thái!', 'error');
            }
        });
        return false;
    };

    window.getSale = function(id) {
        if (!PM_CAN_MANAGE) return false;
        $.ajax({
            url: "{{ route('admin.product.sale') }}",
            type: 'GET',
            cache: false,
            data: { id: id },
            success: function(data) {
                $('#sale-' + id).html(data);
                showPmToast('Đã cập nhật trạng thái Flash Sale!', 'success');
            },
            error: function() {
                showPmToast('Có lỗi khi cập nhật Flash Sale!', 'error');
            }
        });
        return false;
    };

    window.getStatus = function(id) {
        if (!PM_CAN_MANAGE) return false;
        var status = $('#status-' + id).val();
        $.ajax({
            url: "{{ route('admin.product.status') }}",
            type: 'GET',
            cache: false,
            data: { id: id, status: status },
            success: function() {
                showPmToast('Đã cập nhật tình trạng hàng!', 'success');
            },
            error: function() {
                showPmToast('Có lỗi khi cập nhật tình trạng!', 'error');
            }
        });
        return false;
    };
})();
</script>
