<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Quản lý giá đối thủ • Thanh Hương Technology</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" defer></script>

    <style>
        :root {
            --ci-bg: #f5f7fb;
            --ci-surface: #ffffff;
            --ci-border: #e2e8f0;
            --ci-border-strong: #cbd5e1;
            --ci-ink: #1d1d1f;
            --ci-ink-2: #475569;
            --ci-muted: #64748b;
            --ci-blue: #1b7ad8;
            --ci-blue-deep: #0159a0;
            --ci-blue-soft: #eff6ff;
            --ci-col1: 280px;
            --ci-col2: 152px;
            --ci-col3: 162px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            background: var(--ci-bg);
            font-family: -apple-system, BlinkMacSystemFont, "SF Pro Text", "SF Pro Display", Roboto, "Inter", "Segoe UI", Arial, sans-serif;
            color: var(--ci-ink);
            font-size: 13.5px;
            -webkit-font-smoothing: antialiased;
        }

        .price-tag, .mono-num, .diff-pill, .msp-code {
            font-variant-numeric: tabular-nums;
            letter-spacing: -0.01em;
        }

        .app-shell {
            max-width: 1960px;
            margin: 0 auto;
            padding: 14px 16px 20px;
        }

        /* Header sạch, thương hiệu xanh/trắng Thanh Hương */
        .topbar-brand {
            background: linear-gradient(90deg, #48a3f6 0%, #1b7ad8 55%, #0159a0 100%);
            color: #ffffff;
            border-radius: 14px;
            padding: 14px 20px;
            box-shadow: 0 8px 24px -8px rgba(1, 89, 160, 0.32);
            margin-bottom: 14px;
        }

        .topbar-title {
            font-size: 19px;
            font-weight: 700;
            margin: 0;
            letter-spacing: -0.015em;
        }

        .topbar-sub {
            font-size: 12.5px;
            color: rgba(255, 255, 255, 0.88);
        }

        .topbar-btn {
            border-radius: 9px;
            font-size: 12.5px;
            font-weight: 600;
            padding: 7px 12px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        /* 4 KPI Cards gọn nhẹ, click lọc trực tiếp */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 14px;
        }

        @media (max-width: 992px) {
            .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        .kpi-card {
            background: var(--ci-surface);
            border: 1px solid var(--ci-border);
            border-radius: 12px;
            padding: 12px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: border-color 0.16s ease, box-shadow 0.16s ease, transform 0.16s ease;
        }

        .kpi-card.is-clickable { cursor: pointer; }
        .kpi-card.is-clickable:hover {
            border-color: #93c5fd;
            box-shadow: 0 6px 16px -6px rgba(27, 122, 216, 0.18);
            transform: translateY(-1px);
        }

        .kpi-label {
            font-size: 12px;
            font-weight: 600;
            color: var(--ci-muted);
        }

        .kpi-value {
            font-size: 24px;
            font-weight: 700;
            line-height: 1.2;
            margin: 2px 0;
        }

        .kpi-hint {
            font-size: 11.5px;
            color: var(--ci-muted);
        }

        .kpi-icon {
            width: 42px;
            height: 42px;
            border-radius: 11px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 17px;
            flex-shrink: 0;
        }

        /* Khối Workspace chính */
        .workspace-card {
            background: var(--ci-surface);
            border: 1px solid var(--ci-border);
            border-radius: 14px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }

        .toolbar-row {
            padding: 12px 16px;
            background: #ffffff;
            border-bottom: 1px solid var(--ci-border);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .toolbar-row--sub {
            background: #f8fafc;
            padding: 9px 16px;
        }

        .search-box {
            position: relative;
            width: 320px;
            max-width: 100%;
        }

        .search-box i.search-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 13px;
        }

        .search-box input {
            padding-left: 36px;
            padding-right: 32px;
            height: 38px;
            border-radius: 9px;
            border: 1px solid var(--ci-border-strong);
            background: #f8fafc;
            font-size: 13.5px;
        }

        .search-box input:focus {
            background: #ffffff;
            border-color: var(--ci-blue);
            box-shadow: 0 0 0 3px rgba(27, 122, 216, 0.14);
        }

        .btn-clear-input {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            border: 0;
            background: transparent;
            color: #94a3b8;
            display: none;
        }

        .ci-select {
            height: 38px;
            border-radius: 9px;
            border: 1px solid var(--ci-border-strong);
            background-color: #ffffff;
            font-size: 13px;
            font-weight: 500;
            color: var(--ci-ink);
            padding: 0 28px 0 10px;
        }

        .filter-pill-group {
            background: #eef2f6;
            padding: 3px;
            border-radius: 9px;
            display: inline-flex;
            align-items: center;
            gap: 3px;
            flex-wrap: wrap;
        }

        .filter-pill {
            border: 0;
            background: transparent;
            color: var(--ci-ink-2);
            font-weight: 600;
            font-size: 12px;
            padding: 5px 11px;
            border-radius: 7px;
            transition: background 0.14s ease, color 0.14s ease;
            white-space: nowrap;
        }

        .filter-pill.active {
            background: #ffffff;
            color: var(--ci-ink);
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08);
        }

        /* Bảng so sánh giá 3 cột sticky bên trái */
        .table-viewport {
            max-height: calc(100vh - 280px);
            min-height: 420px;
            overflow: auto;
            position: relative;
        }

        .table-modern {
            margin: 0;
            border-collapse: separate !important;
            border-spacing: 0;
            width: 100%;
        }

        .table-modern thead th {
            position: sticky;
            top: 0;
            background: #1e293b !important;
            color: #f8fafc;
            font-weight: 600;
            font-size: 12.5px;
            padding: 11px 10px;
            border-bottom: 2px solid #0f172a !important;
            border-right: 1px solid rgba(255, 255, 255, 0.08);
            z-index: 15;
            white-space: nowrap;
        }

        .table-modern tbody td {
            padding: 10px 9px;
            vertical-align: top;
            border-bottom: 1px solid var(--ci-border);
            border-right: 1px solid #f1f5f9;
            background: #ffffff;
            min-width: 168px;
        }

        .table-modern tbody tr:hover td {
            background-color: #f8fbff !important;
        }

        /* 3 cột Sticky trên màn hình rộng (>= 1100px) */
        @media (min-width: 1100px) {
            .table-modern thead th:nth-child(1),
            .table-modern tbody td:nth-child(1) {
                position: sticky;
                left: 0;
                width: var(--ci-col1);
                min-width: var(--ci-col1);
                max-width: var(--ci-col1);
                border-right: 1px solid #cbd5e1 !important;
            }
            .table-modern thead th:nth-child(1) { z-index: 26 !important; }
            .table-modern tbody td:nth-child(1) { z-index: 11; background: #ffffff !important; }

            .table-modern thead th:nth-child(2),
            .table-modern tbody td:nth-child(2) {
                position: sticky;
                left: var(--ci-col1);
                width: var(--ci-col2);
                min-width: var(--ci-col2);
                max-width: var(--ci-col2);
                border-right: 1px solid #bfdbfe !important;
            }
            .table-modern thead th:nth-child(2) { z-index: 26 !important; }
            .table-modern tbody td:nth-child(2) { z-index: 11; }

            .table-modern thead th:nth-child(3),
            .table-modern tbody td:nth-child(3) {
                position: sticky;
                left: calc(var(--ci-col1) + var(--ci-col2));
                width: var(--ci-col3);
                min-width: var(--ci-col3);
                max-width: var(--ci-col3);
                border-right: 2px solid #cbd5e1 !important;
                box-shadow: 6px 0 12px -6px rgba(15, 23, 42, 0.10);
            }
            .table-modern thead th:nth-child(3) { z-index: 26 !important; }
            .table-modern tbody td:nth-child(3) { z-index: 11; }
        }

        .table-modern thead th.col-th-hd {
            background: linear-gradient(135deg, #1b7ad8 0%, #0159a0 100%) !important;
            color: #ffffff !important;
        }
        .table-modern tbody td.col-th {
            background: #f0f7ff !important;
        }
        .table-modern tbody tr:hover td.col-th {
            background: #e5f1ff !important;
        }

        .table-modern thead th.col-best-hd {
            background: #0f766e !important;
            color: #ffffff !important;
        }
        .table-modern tbody td.col-market-best {
            background: #f8fafc !important;
        }

        .prod-title-clamp {
            font-size: 12.5px;
            line-height: 1.38;
            color: var(--ci-ink-2);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            white-space: normal;
        }

        .btn-chart-detail {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 9px;
            font-size: 11.5px;
            font-weight: 600;
            color: var(--ci-blue-deep);
            background: var(--ci-blue-soft);
            border: 1px solid #bfdbfe;
            border-radius: 7px;
            text-decoration: none;
            transition: background 0.14s ease, color 0.14s ease;
        }
        .btn-chart-detail:hover {
            background: var(--ci-blue);
            color: #ffffff;
            border-color: var(--ci-blue);
        }

        .price-tag {
            font-size: 14.5px;
            font-weight: 700;
            text-decoration: none;
            display: inline-block;
            padding: 1px 4px;
            border-radius: 5px;
        }
        .price-tag:hover { background: rgba(15, 23, 42, 0.05); }
        .th-main-price { font-size: 15.5px; }

        .th-status-chip {
            display: inline-flex;
            align-items: center;
            font-size: 11px;
            font-weight: 600;
            padding: 2px 7px;
            border-radius: 999px;
            margin-top: 4px;
        }
        .th-status-chip.is-alert { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
        .th-status-chip.is-best { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
        .th-status-chip.is-neutral { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }

        .mb-dealer-name {
            font-size: 11.5px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 2px;
        }
        .mini-stock-ok {
            font-size: 11px;
            font-weight: 600;
            color: #15803d;
        }
        .mini-stock-out {
            font-size: 11px;
            font-weight: 600;
            color: #94a3b8;
        }

        .diff-pill {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            font-size: 11px;
            font-weight: 700;
            padding: 1px 7px;
            border-radius: 6px;
            margin-top: 2px;
        }
        .diff-cheaper { background: #fee2e2; color: #dc2626; border: 1px solid #fecaca; }
        .diff-expensive { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
        .diff-equal { background: #f1f5f9; color: #64748b; }
        .diff-outstock { background: #f1f5f9; color: #94a3b8; border: 1px solid #e2e8f0; text-decoration: line-through; }

        /* Làm dịu các ô hết hàng khi bật "Ưu tiên đối thủ còn hàng" */
        body.dim-outstock .dealer-item-box.is-out-of-stock {
            opacity: 0.56;
        }
        body.dim-outstock .dealer-item-box.is-out-of-stock:hover {
            opacity: 1;
        }

        .crawl-updated-at {
            font-size: 10.5px;
            color: #94a3b8;
            margin-top: 4px;
        }

        .is-empty-cell {
            background: #fafbfd !important;
            color: #cbd5e1 !important;
        }

        /* Ẩn cột đại lý bằng class */
        .col-hidden { display: none !important; }

        /* Lịch sử giá gọn */
        .history-compact-wrap {
            margin-top: 5px;
            padding-top: 5px;
            border-top: 1px dashed #e2e8f0;
        }
        .latest-history-line {
            font-size: 11px;
            color: #64748b;
            display: block;
            margin-bottom: 3px;
        }
        .btn-history-pill {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #334155;
            font-size: 11px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 999px;
            cursor: pointer;
        }
        .btn-history-pill:hover { background: #1e293b; color: #fff; border-color: #1e293b; }

        body.history-mode-hidden .history-compact-wrap { display: none !important; }
        body.history-mode-expanded .history-extra-list { display: block !important; }
        body.history-mode-expanded .btn-history-pill { display: none !important; }

        /* Dropdown chọn cột đại lý */
        .col-picker-menu {
            min-width: 260px;
            padding: 10px 12px;
            border-radius: 12px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.14);
        }
        .col-picker-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 6px;
        }

        .loading-overlay { opacity: 0.45; pointer-events: none; }

        #copy-toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #0f172a;
            color: #fff;
            padding: 10px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            z-index: 10000;
            display: none;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.22);
        }

        .login-card {
            background: #fff;
            padding: 36px;
            border-radius: 18px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.18);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
    </style>
</head>

<body class="dim-outstock">

    <div id="copy-toast"><i class="fa-solid fa-circle-check text-success me-2"></i><span id="copy-toast-text">Đã sao chép!</span></div>

    <!-- MÀN HÌNH XÁC THỰC NỘI BỘ -->
    <div id="login-overlay"
        style="position: fixed; inset: 0; background: rgba(15, 23, 42, 0.82); backdrop-filter: blur(8px); z-index: 9999; display: flex; align-items: center; justify-content: center;">
        <div class="login-card">
            <div class="mb-3">
                <div class="bg-primary text-white d-inline-flex justify-content-center align-items-center rounded-circle shadow-sm"
                    style="width: 58px; height: 58px;">
                    <i class="fa-solid fa-chart-line fs-4"></i>
                </div>
            </div>
            <h5 class="fw-bold mb-1">Quản lý giá đối thủ</h5>
            <p class="text-muted small mb-4">Nhập mật khẩu nội bộ để truy cập bảng phân tích giá Thanh Hương</p>
            <div class="input-group mb-3">
                <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-solid fa-lock"></i></span>
                <input type="password" id="auth-pass" class="form-control border-start-0 ps-0" placeholder="Mật khẩu truy cập...">
            </div>
            <button class="btn btn-primary w-100 py-2 fw-semibold rounded-3" onclick="checkAuth()">Truy cập hệ thống</button>
        </div>
    </div>

    <!-- GIAO DIỆN CHÍNH -->
    <div id="main-app-content" style="display: none;">
        <div class="app-shell">

            <!-- TOPBAR -->
            <div class="topbar-brand d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; background: rgba(255,255,255,0.18);">
                        <i class="fa-solid fa-bolt text-warning fs-5"></i>
                    </div>
                    <div>
                        <h1 class="topbar-title">Trung tâm theo dõi giá & tồn kho đại lý</h1>
                        <div class="topbar-sub">Theo dõi {{ count($domains) }} đại lý • So sánh giá còn hàng thực tế & chi nhánh theo khu vực</div>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    @if(\Illuminate\Support\Facades\Route::has('admin.crawl.new_laptops'))
                    <a href="{{ route('admin.crawl.new_laptops') }}" class="btn btn-success topbar-btn shadow-sm">
                        <i class="fa-solid fa-wand-magic-sparkles"></i> Laptop mới chưa có
                    </a>
                    @endif
                    <button class="btn btn-light text-primary topbar-btn shadow-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#healthDrawer">
                        <i class="fa-solid fa-heart-pulse"></i> Sức khỏe {{ count($domains) }} đại lý
                    </button>
                    <button class="btn btn-warning text-dark topbar-btn shadow-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#warningDrawer">
                        <i class="fa-solid fa-triangle-exclamation"></i> Cảnh báo
                        <span class="badge bg-danger rounded-pill" id="kpi-warning-badge">0</span>
                    </button>
                    <button type="button" class="btn btn-outline-light topbar-btn" onclick="exportCurrentTableCsv()">
                        <i class="fa-solid fa-file-csv"></i> Xuất CSV
                    </button>
                    <a href="{{ route('admin.index.index') }}" class="btn btn-outline-light topbar-btn">
                        <i class="fa-solid fa-gauge-high"></i> Admin
                    </a>
                    <button type="button" onclick="logoutAuth()" class="btn btn-danger topbar-btn" title="Đăng xuất">
                        <i class="fa-solid fa-power-off"></i>
                    </button>
                </div>
            </div>

            <!-- 4 KPI TỔNG QUAN -->
            <div class="kpi-grid">
                <div class="kpi-card is-clickable" onclick="filterRows('all', document.getElementById('btn-filter-all'))">
                    <div>
                        <div class="kpi-label">Mã trên trang / Tổng cộng</div>
                        <div class="kpi-value mono-num"><span id="kpi-total-rows">0</span> <small class="text-muted fs-6 fw-normal">/ <span id="kpi-grand-total">{{ $paginator->total() }}</span></small></div>
                        <div class="kpi-hint">Bấm vào mã SP để sao chép nhanh</div>
                    </div>
                    <div class="kpi-icon" style="background: #eff6ff; color: #1b7ad8;"><i class="fa-solid fa-layer-group"></i></div>
                </div>

                <div class="kpi-card is-clickable" onclick="filterRows('losing', document.getElementById('btn-filter-lose'))">
                    <div>
                        <div class="kpi-label">Cần xem lại giá (Đối thủ còn hàng rẻ hơn)</div>
                        <div class="kpi-value text-danger mono-num" id="kpi-losing">0</div>
                        <div class="kpi-hint text-danger"><i class="fa-solid fa-arrow-trend-down me-1"></i>Chỉ tính đối thủ đang có hàng</div>
                    </div>
                    <div class="kpi-icon" style="background: #fee2e2; color: #dc2626;"><i class="fa-solid fa-fire"></i></div>
                </div>

                <div class="kpi-card is-clickable" onclick="filterRows('winning', document.getElementById('btn-filter-win'))">
                    <div>
                        <div class="kpi-label">Thanh Hương đang dẫn đầu</div>
                        <div class="kpi-value text-success mono-num" id="kpi-winning">0</div>
                        <div class="kpi-hint text-success"><i class="fa-solid fa-crown me-1"></i>Giá bằng hoặc tốt nhất thị trường</div>
                    </div>
                    <div class="kpi-icon" style="background: #dcfce7; color: #15803d;"><i class="fa-solid fa-trophy"></i></div>
                </div>

                <div class="kpi-card is-clickable" data-bs-toggle="offcanvas" data-bs-target="#warningDrawer">
                    <div>
                        <div class="kpi-label">Nghi vấn cào nhầm / Trùng lặp</div>
                        <div class="kpi-value text-warning mono-num" id="kpi-warnings">0</div>
                        <div class="kpi-hint">Bấm để xóa nhanh bản ghi lỗi</div>
                    </div>
                    <div class="kpi-icon" style="background: #fef3c7; color: #d97706;"><i class="fa-solid fa-shield-halved"></i></div>
                </div>
            </div>

            <!-- WORKSPACE BẢNG SO SÁNH -->
            <div class="workspace-card">
                <!-- Hàng lọc 1: Tìm kiếm + Bộ lọc Server -->
                <div class="toolbar-row">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="search-box">
                            <i class="fa-solid fa-magnifying-glass search-icon"></i>
                            <input type="text" id="live-search" class="form-control" value="{{ request('keyword') }}" placeholder="Tìm mã SKU hoặc tên laptop...">
                            <button type="button" class="btn-clear-input" id="btn-clear-search"><i class="fa-solid fa-circle-xmark"></i></button>
                        </div>

                        <select id="filter-th-stock" class="ci-select" title="Lọc theo tồn kho Thanh Hương">
                            <option value="all" {{ request('th_stock') === 'in_stock' ? '' : 'selected' }}>Kho TH: Tất cả</option>
                            <option value="in_stock" {{ request('th_stock') === 'in_stock' ? 'selected' : '' }}>Chỉ mã còn hàng TH</option>
                        </select>

                        <select id="filter-region" class="ci-select" title="Lọc mã có đối thủ còn hàng tại khu vực">
                            <option value="all" {{ request('region', 'all') === 'all' ? 'selected' : '' }}>Khu vực CN: Tất cả</option>
                            <option value="dn" {{ request('region') === 'dn' ? 'selected' : '' }}>Có hàng tại Đà Nẵng</option>
                            <option value="hn" {{ request('region') === 'hn' ? 'selected' : '' }}>Có hàng tại Hà Nội</option>
                            <option value="hcm" {{ request('region') === 'hcm' ? 'selected' : '' }}>Có hàng tại TP.HCM</option>
                        </select>

                        <select id="filter-dealer" class="ci-select" title="Chỉ xem mã có trên 1 đại lý cụ thể">
                            <option value="all">Đại lý: Tất cả ({{ count($domains) }})</option>
                            @foreach($domains as $dk => $dn)
                                <option value="{{ $dk }}" {{ request('dealer') === $dk ? 'selected' : '' }}>Có ở {{ $dn }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="form-check form-switch mb-0 me-1" title="Làm mờ các đại lý đã hết hàng và chỉ cảnh báo khi đối thủ CÒN HÀNG rẻ hơn">
                            <input class="form-check-input" type="checkbox" id="toggle-instock-only" checked>
                            <label class="form-check-label small fw-semibold text-secondary" for="toggle-instock-only">Chỉ tính đối thủ còn hàng</label>
                        </div>

                        <div class="dropdown">
                            <button class="btn btn-outline-secondary btn-sm dropdown-toggle fw-semibold" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                                <i class="fa-solid fa-table-columns me-1"></i>Cột đại lý
                            </button>
                            <div class="dropdown-menu dropdown-menu-end col-picker-menu">
                                <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                    <span class="fw-bold small">Chọn cột hiển thị</span>
                                    <div class="d-flex gap-1">
                                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" onclick="applyColumnPreset('all')">Tất cả</button>
                                        <span class="text-muted">·</span>
                                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" onclick="applyColumnPreset('nonempty')">Có data</button>
                                    </div>
                                </div>
                                <div class="col-picker-grid">
                                    @foreach($domains as $dk => $dn)
                                    <label class="form-check-label small d-flex align-items-center gap-1" style="cursor:pointer;">
                                        <input type="checkbox" class="form-check-input mt-0 js-col-checkbox" value="{{ $dk }}" checked>
                                        <span>{{ $dn }}</span>
                                    </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Hàng lọc 2: Lọc nhanh trạng thái giá + Nhóm cột + Lịch sử giá -->
                <div class="toolbar-row toolbar-row--sub">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="filter-pill-group">
                            <button type="button" class="filter-pill active" id="btn-filter-all" onclick="filterRows('all', this)">Tất cả</button>
                            <button type="button" class="filter-pill text-danger" id="btn-filter-lose" onclick="filterRows('losing', this)">
                                <i class="fa-solid fa-caret-down me-1"></i>Đối thủ rẻ hơn
                            </button>
                            <button type="button" class="filter-pill text-success" id="btn-filter-win" onclick="filterRows('winning', this)">
                                <i class="fa-solid fa-crown me-1"></i>TH tốt nhất
                            </button>
                        </div>

                        <div class="filter-pill-group">
                            <button type="button" class="filter-pill active js-preset-btn" data-preset="nonempty" onclick="applyColumnPreset('nonempty', this)">Chỉ nhà có data</button>
                            <button type="button" class="filter-pill js-preset-btn" data-preset="all" onclick="applyColumnPreset('all', this)">Đủ {{ count($domains) }} nhà</button>
                            <button type="button" class="filter-pill js-preset-btn" data-preset="old" onclick="applyColumnPreset('old', this)">7 nhà cũ</button>
                            <button type="button" class="filter-pill js-preset-btn" data-preset="new" onclick="applyColumnPreset('new', this)">7 nhà mới</button>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <span class="text-muted small fw-semibold"><i class="fa-solid fa-clock-rotate-left me-1"></i>Lịch sử giá:</span>
                        <div class="filter-pill-group">
                            <button type="button" class="filter-pill active" id="mode-compact" onclick="setHistoryMode('compact')">Gọn</button>
                            <button type="button" class="filter-pill" id="mode-hidden" onclick="setHistoryMode('hidden')">Ẩn</button>
                            <button type="button" class="filter-pill" id="mode-expanded" onclick="setHistoryMode('expanded')">Bung hết</button>
                        </div>
                    </div>
                </div>

                <!-- BẢNG DỮ LIỆU -->
                <div class="table-viewport" id="table-wrapper">
                    <table class="table-modern" id="compare-table">
                        <thead>
                            <tr>
                                <th class="sticky-col">Mã SP • Cấu hình</th>
                                <th class="text-center col-th-hd">Thanh Hương</th>
                                <th class="text-center col-best-hd">Tốt nhất thị trường</th>
                                @foreach($domains as $domainKey => $domainName)
                                <th class="text-center dealer-col" data-domain="{{ $domainKey }}">{{ $domainName }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody id="table-body">
                            {!! $rowsHtml !!}
                        </tbody>
                    </table>
                </div>

                <div class="p-3 bg-light border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="text-muted small">
                        <i class="fa-solid fa-lightbulb text-warning me-1"></i>
                        Mẹo: Xem nhanh cột <strong>Tốt nhất thị trường</strong> cạnh giá Thanh Hương mà không cần kéo ngang; bấm <strong>+N chi nhánh khác</strong> để xem chi tiết từng showroom.
                    </div>
                    <div class="pagination-wrapper" id="pagination-links">
                        {{ $paginator->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- NGĂN KÉO SỨC KHỎE 14 ĐẠI LÝ -->
    <div class="offcanvas offcanvas-end" tabindex="-1" id="healthDrawer" style="width: 780px; max-width: 96vw;">
        <div class="offcanvas-header text-white" style="background: linear-gradient(90deg, #1b7ad8, #0159a0);">
            <h5 class="offcanvas-title fw-bold"><i class="fa-solid fa-heart-pulse me-2"></i>Sức khỏe hệ thống {{ count($domains) }} đại lý</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body bg-light">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body p-3">
                    <div class="fw-bold small text-primary mb-2"><i class="fa-solid fa-terminal me-1"></i>Lệnh Cron vận hành khuyến nghị</div>
                    <div class="d-flex flex-column gap-2 small">
                        <div class="d-flex justify-content-between align-items-center bg-light rounded p-2 border">
                            <span><strong>1. Cào mã mới (ưu tiên còn kho TH):</strong> <code>php artisan crawl:dealers --mode=new --limit=2</code></span>
                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" onclick="copyText('php artisan crawl:dealers --mode=new --limit=2')">Copy</button>
                        </div>
                        <div class="d-flex justify-content-between align-items-center bg-light rounded p-2 border">
                            <span><strong>2. Cào bù 7 nhà mới cho mã đã có:</strong> <code>php artisan crawl:dealers --mode=backfill --limit=3</code></span>
                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" onclick="copyText('php artisan crawl:dealers --mode=backfill --limit=3')">Copy</button>
                        </div>
                        <div class="d-flex justify-content-between align-items-center bg-light rounded p-2 border">
                            <span><strong>3. Cập nhật lại giá & chi nhánh hằng ngày (Cron chính):</strong> <code>php artisan crawl:update --limit=12</code></span>
                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" onclick="copyText('php artisan crawl:update --limit=12')">Copy</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Đại lý</th>
                                <th class="text-center">Tổng link</th>
                                <th class="text-center">Có giá</th>
                                <th class="text-center">Còn hàng</th>
                                <th class="text-center">Có chi nhánh</th>
                                <th class="text-center">Cập nhật cuối</th>
                                <th class="text-center">Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach(($dealerHealth ?? []) as $dh)
                            @php
                                $pricePct = $dh['total'] > 0 ? round(($dh['has_price'] / $dh['total']) * 100) : 0;
                                $isBlockedKnown = in_array($dh['domain'], ['hacom.vn', 'phanquang.com.vn'], true);
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $dh['label'] }}</div>
                                    <div class="text-muted" style="font-size: 11px;">{{ $dh['domain'] }}</div>
                                </td>
                                <td class="text-center mono-num fw-bold">{{ number_format($dh['total']) }}</td>
                                <td class="text-center mono-num">{{ number_format($dh['has_price']) }} <small class="text-muted">({{ $pricePct }}%)</small></td>
                                <td class="text-center mono-num text-success fw-semibold">{{ number_format($dh['in_stock']) }}</td>
                                <td class="text-center mono-num text-primary fw-semibold">{{ number_format($dh['has_branches']) }}</td>
                                <td class="text-center small text-muted">{{ $dh['last_updated'] ? date('d/m/y H:i', strtotime($dh['last_updated'])) : 'Chưa chạy' }}</td>
                                <td class="text-center">
                                    @if($dh['total'] > 0 && $pricePct >= 40)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Ổn định</span>
                                    @elseif($dh['total'] > 0)
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Kiểm tra HTML</span>
                                    @elseif($isBlockedKnown)
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Chặn / Timeout</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary border">Chờ backfill</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- NGĂN KÉO CẢNH BÁO DỮ LIỆU -->
    <div class="offcanvas offcanvas-end" tabindex="-1" id="warningDrawer" style="width: 820px; max-width: 95vw;">
        <div class="offcanvas-header bg-danger text-white">
            <h5 class="offcanvas-title fw-bold"><i class="fa-solid fa-triangle-exclamation me-2"></i>Cảnh báo dữ liệu cần kiểm tra</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body bg-light" id="warnings-container">
            {!! $warningsHtml ?: '<div class="text-center text-muted py-5">Không có cảnh báo nào trên trang này.</div>' !!}
        </div>
    </div>

    <script>
        const OLD_DEALERS = ['mega.com.vn', 'thegioididong.com', 'fptshop.com.vn', 'anphatpc.com.vn', 'phucanh.vn', 'laptopworld.vn', 'ankhang.vn'];
        const NEW_DEALERS = ['laptop88.vn', 'ttcenter.com.vn', 'laptop365.vn', 'thinkpro.vn', 'gearvn.com', 'hacom.vn', 'phanquang.com.vn'];
        let currentRowFilter = 'all';
        let currentColPreset = localStorage.getItem('th_crawl_col_preset') || 'nonempty';

        document.addEventListener("DOMContentLoaded", function() {
            const authKey = 'th_crawl_auth_expiry';
            let savedExpiry = localStorage.getItem(authKey);
            if (savedExpiry && Date.now() < parseInt(savedExpiry)) {
                document.getElementById('login-overlay').style.display = 'none';
                document.getElementById('main-app-content').style.display = 'block';
            }

            document.getElementById('auth-pass').addEventListener('keypress', function(e) {
                if (e.key === 'Enter') checkAuth();
            });

            setHistoryMode(localStorage.getItem('th_history_mode') || 'compact');
            transformDashboardDOM();
            applyColumnPreset(currentColPreset);
        });

        function transformDashboardDOM() {
            compactPriceHistoryBlocks();
            recomputeKPIsAndFilter();
            updateWarningCount();
            if (currentColPreset === 'nonempty') {
                applyColumnPreset('nonempty');
            } else {
                syncColumnVisibilityFromCheckboxes();
            }
        }

        function compactPriceHistoryBlocks() {
            $('#table-body .history-raw-box').each(function() {
                const $box = $(this);
                if ($box.hasClass('js-compacted')) return;
                $box.addClass('js-compacted history-compact-wrap');

                const $divs = $box.children('div');
                if ($divs.length <= 1) return;

                $divs.first().hide();
                const $historyRows = $divs.not(':first');
                const count = $historyRows.length;
                $historyRows.first().addClass('latest-history-line');

                if (count > 1) {
                    const $extra = $historyRows.slice(1);
                    const $extraWrap = $('<div class="history-extra-list" style="display:none; margin-top:4px;"></div>');
                    $extra.wrapAll($extraWrap);
                    $box.append(`<button type="button" class="btn-history-pill mt-1" data-count="${count - 1}"><i class="fa-solid fa-clock-rotate-left me-1"></i>+${count - 1} mốc cũ</button>`);
                }
            });
        }

        function recomputeKPIsAndFilter() {
            const inStockOnly = $('#toggle-instock-only').is(':checked');
            $('body').toggleClass('dim-outstock', inStockOnly);

            let totalRows = 0, winCount = 0, loseCount = 0;

            $('#table-body tr[data-msp]').each(function() {
                const $row = $(this);
                totalRows++;
                const isLose = inStockOnly ? ($row.attr('data-losing-instock') === '1') : ($row.attr('data-losing-any') === '1');
                const isWin = inStockOnly ? ($row.attr('data-winning-instock') === '1') : ($row.attr('data-winning-any') === '1');

                if (isLose) loseCount++;
                if (isWin) winCount++;

                let visible = true;
                if (currentRowFilter === 'losing') visible = isLose;
                else if (currentRowFilter === 'winning') visible = isWin;
                $row.toggle(visible);
            });

            $('#kpi-total-rows').text(totalRows);
            $('#kpi-losing').text(loseCount);
            $('#kpi-winning').text(winCount);
        }

        function filterRows(type, btn) {
            currentRowFilter = type;
            $('#btn-filter-all, #btn-filter-lose, #btn-filter-win').removeClass('active');
            if (btn) $(btn).addClass('active');
            recomputeKPIsAndFilter();
        }

        $('#toggle-instock-only').on('change', function() {
            recomputeKPIsAndFilter();
        });

        function applyColumnPreset(preset, btn) {
            currentColPreset = preset;
            localStorage.setItem('th_crawl_col_preset', preset);
            $('.js-preset-btn').removeClass('active');
            if (btn) {
                $(btn).addClass('active');
            } else {
                $(`.js-preset-btn[data-preset="${preset}"]`).addClass('active');
            }

            const nonEmptySet = new Set();
            if (preset === 'nonempty') {
                $('#table-body td.dealer-col:not(.is-empty-cell)').each(function() {
                    nonEmptySet.add($(this).attr('data-domain'));
                });
            }

            $('.js-col-checkbox').each(function() {
                const dom = $(this).val();
                let show = true;
                if (preset === 'old') show = OLD_DEALERS.includes(dom);
                else if (preset === 'new') show = NEW_DEALERS.includes(dom);
                else if (preset === 'nonempty') show = nonEmptySet.size === 0 ? true : nonEmptySet.has(dom);
                $(this).prop('checked', show);
            });

            syncColumnVisibilityFromCheckboxes();
        }

        function syncColumnVisibilityFromCheckboxes() {
            $('.js-col-checkbox').each(function() {
                const dom = $(this).val();
                const show = $(this).is(':checked');
                $(`#compare-table [data-domain="${dom}"]`).toggleClass('col-hidden', !show);
            });
        }

        $(document).on('change', '.js-col-checkbox', function() {
            currentColPreset = 'custom';
            $('.js-preset-btn').removeClass('active');
            syncColumnVisibilityFromCheckboxes();
        });

        $(document).on('click', '.btn-history-pill', function(e) {
            e.preventDefault();
            const $btn = $(this);
            const $extra = $btn.siblings('.history-extra-list');
            const count = $btn.data('count');
            if ($extra.is(':visible')) {
                $extra.slideUp(150);
                $btn.html(`<i class="fa-solid fa-clock-rotate-left me-1"></i>+${count} mốc cũ`);
            } else {
                $extra.slideDown(150);
                $btn.html(`<i class="fa-solid fa-chevron-up me-1"></i>Thu gọn`);
            }
        });

        $(document).on('click', '.btn-branch-toggle', function(e) {
            e.preventDefault();
            const $btn = $(this);
            const $extra = $btn.siblings('.branch-extra-list');
            const more = $btn.data('more');
            if ($extra.is(':visible')) {
                $extra.slideUp(120);
                $btn.text('+' + more + ' chi nhánh khác');
            } else {
                $extra.slideDown(120);
                $btn.text('Thu gọn chi nhánh');
            }
        });

        function updateWarningCount() {
            const count = $('#warnings-container tbody tr').length;
            $('#kpi-warnings').text(count);
            $('#kpi-warning-badge').text(count);
        }

        function setHistoryMode(mode) {
            $('body').removeClass('history-mode-compact history-mode-hidden history-mode-expanded').addClass('history-mode-' + mode);
            localStorage.setItem('th_history_mode', mode);
            $('#mode-compact, #mode-hidden, #mode-expanded').removeClass('active');
            $('#mode-' + mode).addClass('active');
        }

        function copyText(text) {
            navigator.clipboard.writeText(text).then(function() {
                $('#copy-toast-text').text('Đã sao chép: ' + text);
                $('#copy-toast').fadeIn(140).delay(1400).fadeOut(280);
            });
        }

        $(document).on('click', '.msp-code', function() {
            copyText($(this).text().trim());
        });

        function exportCurrentTableCsv() {
            const rows = [];
            const headers = [];
            $('#compare-table thead th:not(.col-hidden)').each(function() {
                headers.push('"' + $(this).text().trim().replace(/"/g, '""') + '"');
            });
            rows.push(headers.join(','));

            $('#table-body tr:visible').each(function() {
                const cols = [];
                $(this).find('td:not(.col-hidden)').each(function() {
                    const txt = $(this).text().replace(/\s+/g, ' ').trim().replace(/"/g, '""');
                    cols.push('"' + txt + '"');
                });
                if (cols.length) rows.push(cols.join(','));
            });

            const blob = new Blob(['\uFEFF' + rows.join('\n')], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'so-sanh-gia-dai-ly-' + new Date().toISOString().slice(0, 10) + '.csv';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }

        function checkAuth() {
            const pass = document.getElementById('auth-pass').value;
            if (pass === 'thanhhuong') {
                localStorage.setItem('th_crawl_auth_expiry', Date.now() + (30 * 24 * 60 * 60 * 1000));
                document.getElementById('login-overlay').style.display = 'none';
                document.getElementById('main-app-content').style.display = 'block';
            } else {
                alert('Mật khẩu không chính xác!');
            }
        }

        function logoutAuth() {
            localStorage.removeItem('th_crawl_auth_expiry');
            location.reload();
        }

        let typingTimer;
        let currentAjax = null;

        $('#live-search').on('keyup input', function() {
            clearTimeout(typingTimer);
            const val = $(this).val();
            $('#btn-clear-search').toggle(val.length > 0);
            typingTimer = setTimeout(() => fetchCompareData(1), 320);
        });

        $('#btn-clear-search').on('click', function() {
            $('#live-search').val('').trigger('input').focus();
        });

        $('#filter-th-stock, #filter-region, #filter-dealer').on('change', function() {
            fetchCompareData(1);
        });

        $(document).on('click', '.pagination a', function(e) {
            e.preventDefault();
            const href = $(this).attr('href') || '';
            const m = href.match(/[?&]page=(\d+)/);
            fetchCompareData(m ? m[1] : 1);
        });

        function fetchCompareData(page) {
            if (currentAjax != null) currentAjax.abort();
            $('#table-wrapper').addClass('loading-overlay');

            currentAjax = $.ajax({
                url: "{{ route('admin.crawl.compare') }}?page=" + page,
                type: "GET",
                data: {
                    keyword: $('#live-search').val(),
                    th_stock: $('#filter-th-stock').val(),
                    region: $('#filter-region').val(),
                    dealer: $('#filter-dealer').val()
                },
                success: function(res) {
                    $('#table-wrapper').removeClass('loading-overlay');
                    $('#table-body').html(res.html);
                    $('#pagination-links').html(res.pagination);
                    if (res.total !== undefined) {
                        $('#kpi-grand-total').text(res.total);
                    }
                    if (res.warnings !== undefined) {
                        $('#warnings-container').html(res.warnings || '<div class="text-center text-muted py-5">Không có cảnh báo nào trên trang này.</div>');
                    }
                    $('#table-wrapper').scrollTop(0);
                    transformDashboardDOM();
                },
                error: function(e) {
                    if (e.statusText !== 'abort') $('#table-wrapper').removeClass('loading-overlay');
                }
            });
        }

        function deleteCrawlItem(id, name, price) {
            if (!confirm('Xóa vĩnh viễn bản ghi cào [' + name + '] giá ' + price + '?')) {
                return;
            }
            const btn = (window.event && window.event.target) ? $(window.event.target).closest('button') : null;
            $.ajax({
                url: "{{ route('admin.crawl.delete_item') }}",
                type: "POST",
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    id: id
                },
                success: function(res) {
                    if (res && res.success) {
                        if (btn && btn.length) {
                            btn.closest('tr').fadeOut(220, function() {
                                $(this).remove();
                                updateWarningCount();
                            });
                        }
                        $('#copy-toast-text').text('Đã xóa bản ghi lỗi khỏi CSDL!');
                        $('#copy-toast').fadeIn(140).delay(1400).fadeOut(280);
                    } else {
                        alert('Không xóa được bản ghi, vui lòng thử lại!');
                    }
                },
                error: function() {
                    alert('Lỗi kết nối khi xóa bản ghi!');
                }
            });
        }
    </script>
</body>

</html>
