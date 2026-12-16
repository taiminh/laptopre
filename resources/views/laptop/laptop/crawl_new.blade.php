<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Laptop mới đối thủ (Chưa có trên web) • Thanh Hương Technology</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" defer></script>

    <style>
        :root {
            --cn-bg: #f5f7fb;
            --cn-surface: #ffffff;
            --cn-border: #e2e8f0;
            --cn-ink: #1d1d1f;
            --cn-muted: #64748b;
            --cn-blue: #1b7ad8;
            --cn-blue-deep: #0159a0;
        }

        body {
            background: var(--cn-bg);
            font-family: -apple-system, BlinkMacSystemFont, "SF Pro Text", Roboto, "Inter", "Segoe UI", Arial, sans-serif;
            color: var(--cn-ink);
            font-size: 13.5px;
            -webkit-font-smoothing: antialiased;
        }

        .mono-num {
            font-variant-numeric: tabular-nums;
            letter-spacing: -0.01em;
        }

        .app-shell {
            max-width: 1760px;
            margin: 0 auto;
            padding: 14px 16px 28px;
        }

        .topbar-brand {
            background: linear-gradient(90deg, #48a3f6 0%, #1b7ad8 55%, #0159a0 100%);
            color: #fff;
            border-radius: 14px;
            padding: 14px 20px;
            box-shadow: 0 8px 24px -8px rgba(1, 89, 160, 0.32);
            margin-bottom: 14px;
        }

        .topbar-title { font-size: 19px; font-weight: 700; margin: 0; }
        .topbar-sub { font-size: 12.5px; color: rgba(255, 255, 255, 0.9); }
        .topbar-btn {
            border-radius: 9px;
            font-size: 12.5px;
            font-weight: 600;
            padding: 7px 12px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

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
            background: var(--cn-surface);
            border: 1px solid var(--cn-border);
            border-radius: 12px;
            padding: 12px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            text-decoration: none;
            color: inherit;
            transition: all 0.16s ease;
        }
        .kpi-card:hover {
            border-color: #93c5fd;
            box-shadow: 0 6px 16px -6px rgba(27, 122, 216, 0.18);
            transform: translateY(-1px);
            color: inherit;
        }
        .kpi-card.is-active {
            border-color: var(--cn-blue);
            box-shadow: 0 0 0 2px rgba(27, 122, 216, 0.16);
        }
        .kpi-label { font-size: 12px; font-weight: 600; color: var(--cn-muted); }
        .kpi-value { font-size: 24px; font-weight: 700; line-height: 1.2; margin: 2px 0; }
        .kpi-hint { font-size: 11.5px; color: var(--cn-muted); }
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

        .workspace-card {
            background: var(--cn-surface);
            border: 1px solid var(--cn-border);
            border-radius: 14px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }

        .filter-bar {
            padding: 12px 16px;
            background: #f8fafc;
            border-bottom: 1px solid var(--cn-border);
        }

        .brand-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            padding: 10px 16px;
            background: #ffffff;
            border-bottom: 1px solid var(--cn-border);
        }
        .brand-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            background: #f1f5f9;
            color: #334155;
            border: 1px solid #e2e8f0;
            transition: all 0.14s ease;
        }
        .brand-pill:hover { background: #e0f2fe; color: #0369a1; border-color: #bae6fd; }
        .brand-pill.active { background: #1b7ad8; color: #fff; border-color: #1b7ad8; }
        .brand-pill .cnt {
            font-size: 11px;
            opacity: 0.85;
            background: rgba(15, 23, 42, 0.08);
            padding: 0 6px;
            border-radius: 99px;
        }
        .brand-pill.active .cnt { background: rgba(255, 255, 255, 0.22); }

        .nl-table { margin-bottom: 0; }
        .nl-table thead th {
            background: #f8fafc;
            color: #475569;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.02em;
            border-bottom: 1px solid var(--cn-border);
            white-space: nowrap;
            padding: 10px 12px;
        }
        .nl-table tbody td {
            vertical-align: middle;
            padding: 11px 12px;
            border-bottom: 1px solid #eef2f7;
        }
        .nl-table tbody tr:hover { background: #f8fbff; }
        .nl-table tbody tr.is-out-stock { opacity: 0.68; background: #fafafa; }
        .nl-table tbody tr.is-out-stock:hover { opacity: 1; background: #f8fafc; }

        .prod-thumb {
            width: 58px;
            height: 48px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            object-fit: contain;
            background: #fff;
            padding: 2px;
            flex-shrink: 0;
        }
        .prod-thumb-placeholder {
            width: 58px;
            height: 48px;
            border-radius: 8px;
            border: 1px dashed #cbd5e1;
            background: #f8fafc;
            color: #94a3b8;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }

        .sku-chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            border-radius: 6px;
            padding: 2px 8px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }
        .sku-chip:hover { background: #dbeafe; }

        .dealer-badge {
            display: inline-block;
            color: #fff;
            font-size: 11.5px;
            font-weight: 700;
            padding: 3px 9px;
            border-radius: 6px;
            white-space: nowrap;
        }

        .spec-chip {
            display: inline-block;
            background: #f1f5f9;
            color: #334155;
            border-radius: 5px;
            padding: 2px 7px;
            font-size: 11.5px;
            margin: 2px 3px 0 0;
        }

        .price-val { font-size: 15px; font-weight: 700; color: #dc2626; }
        .stock-ok {
            display: inline-block;
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
            border-radius: 6px;
            padding: 2px 7px;
            font-size: 11.5px;
            font-weight: 600;
        }
        .stock-out {
            display: inline-block;
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            border-radius: 6px;
            padding: 2px 7px;
            font-size: 11.5px;
            font-weight: 600;
        }
        .stock-wait {
            display: inline-block;
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 2px 7px;
            font-size: 11.5px;
            font-weight: 600;
        }

        #toast-box {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #0f172a;
            color: #fff;
            padding: 11px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            z-index: 10000;
            display: none;
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.25);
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

<body>
    <div id="toast-box"><i class="fa-solid fa-circle-check text-success me-2"></i><span id="toast-text">OK</span></div>

    <!-- XÁC THỰC NỘI BỘ DÙNG CHUNG VỚI /crawl-compare -->
    <div id="login-overlay"
        style="position: fixed; inset: 0; background: rgba(15, 23, 42, 0.82); backdrop-filter: blur(8px); z-index: 9999; display: flex; align-items: center; justify-content: center;">
        <div class="login-card">
            <div class="mb-3">
                <div class="bg-primary text-white d-inline-flex justify-content-center align-items-center rounded-circle shadow-sm"
                    style="width: 58px; height: 58px;">
                    <i class="fa-solid fa-laptop-medical fs-4"></i>
                </div>
            </div>
            <h5 class="fw-bold mb-1">Laptop mới chưa có trên web</h5>
            <p class="text-muted small mb-4">Nhập mật khẩu nội bộ để truy cập khu vực quản lý sản phẩm phát hiện từ Sitemap</p>
            <div class="input-group mb-3">
                <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-solid fa-lock"></i></span>
                <input type="password" id="auth-pass" class="form-control border-start-0 ps-0" placeholder="Mật khẩu truy cập...">
            </div>
            <button class="btn btn-primary w-100 py-2 fw-semibold rounded-3" onclick="checkAuth()">Truy cập hệ thống</button>
        </div>
    </div>

    <div id="main-app-content" style="display: none;">
        <div class="app-shell">
            <!-- TOPBAR -->
            <div class="topbar-brand d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; background: rgba(255,255,255,0.18);">
                        <i class="fa-solid fa-wand-magic-sparkles text-warning fs-5"></i>
                    </div>
                    <div>
                        <h1 class="topbar-title">Laptop mới đối thủ (Chưa có trên Thanh Hương)</h1>
                        <div class="topbar-sub">Quét trực tiếp từ sitemap.xml • Chỉ lọc Laptop Mới có thương hiệu trong slug • Tự động chuyển sang So sánh giá ngay khi tạo SP</div>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button" id="btn-reconcile" class="btn btn-warning text-dark topbar-btn shadow-sm" onclick="runReconcileNow()">
                        <i class="fa-solid fa-arrows-rotate"></i> Đồng bộ SP vừa tạo → Chuyển bảng
                    </button>
                    <a href="{{ route('admin.crawl.compare') }}" class="btn btn-light text-primary topbar-btn shadow-sm">
                        <i class="fa-solid fa-table-columns"></i> Bảng So sánh giá (Đã có)
                    </a>
                    @if(\Illuminate\Support\Facades\Route::has('admin.product.add'))
                    <a href="{{ route('admin.product.add') }}" target="_blank" class="btn btn-outline-light topbar-btn">
                        <i class="fa-solid fa-plus"></i> Tạo SP mới
                    </a>
                    @endif
                    <a href="{{ route('admin.index.index') }}" class="btn btn-outline-light topbar-btn">
                        <i class="fa-solid fa-gauge-high"></i> Admin
                    </a>
                </div>
            </div>

            @if(!$tableReady)
                <div class="alert alert-warning rounded-4 shadow-sm p-4">
                    <h5 class="fw-bold mb-2"><i class="fa-solid fa-database me-2"></i>Chưa khởi tạo bảng <code>crawl_new_laptops</code></h5>
                    <p class="mb-2">Vui lòng chạy lệnh migration sau trên server để tạo bảng quản lý Laptop mới chưa có trên CSDL:</p>
                    <pre class="bg-dark text-light p-3 rounded-3 mb-0">php artisan migrate --path=database/migrations/2026_12_12_150000_create_crawl_new_laptops_table.php</pre>
                </div>
            @else
                <!-- 4 KPI CARDS (CLICK ĐỂ LỌC TRẠNG THÁI) -->
                <div class="kpi-grid">
                    <a href="{{ route('admin.crawl.new_laptops', array_merge(request()->except('page'), ['status' => 'crawled'])) }}"
                       class="kpi-card {{ $filters['status'] === 'crawled' ? 'is-active' : '' }}">
                        <div>
                            <div class="kpi-label">Đã cào chi tiết (Chờ tạo SP)</div>
                            <div class="kpi-value text-primary mono-num">{{ number_format($stats['crawled']) }}</div>
                            <div class="kpi-hint">
                                <span class="text-success fw-semibold"><i class="fa-solid fa-check-circle me-1"></i>{{ number_format($stats['in_stock']) }} còn hàng</span>
                                <span class="mx-1">•</span>
                                <span class="text-danger">{{ number_format($stats['out_stock'] ?? 0) }} hết hàng</span>
                            </div>
                        </div>
                        <div class="kpi-icon" style="background: #eff6ff; color: #1b7ad8;"><i class="fa-solid fa-laptop"></i></div>
                    </a>

                    <a href="{{ route('admin.crawl.new_laptops', array_merge(request()->except('page'), ['status' => 'pending'])) }}"
                       class="kpi-card {{ $filters['status'] === 'pending' ? 'is-active' : '' }}">
                        <div>
                            <div class="kpi-label">Chờ cào chi tiết (Từ Sitemap)</div>
                            <div class="kpi-value text-warning mono-num">{{ number_format($stats['pending']) }}</div>
                            <div class="kpi-hint">Cron: <code>crawl:sitemap --stage=detail</code></div>
                        </div>
                        <div class="kpi-icon" style="background: #fef9c3; color: #ca8a04;"><i class="fa-solid fa-clock"></i></div>
                    </a>

                    <a href="{{ route('admin.crawl.new_laptops', array_merge(request()->except('page'), ['status' => 'promoted'])) }}"
                       class="kpi-card {{ $filters['status'] === 'promoted' ? 'is-active' : '' }}">
                        <div>
                            <div class="kpi-label">Đã tự động chuyển sang So sánh giá</div>
                            <div class="kpi-value text-success mono-num">{{ number_format($stats['promoted']) }}</div>
                            <div class="kpi-hint">Đã khớp mã SP & nằm trong <code>crawl_products</code></div>
                        </div>
                        <div class="kpi-icon" style="background: #dcfce7; color: #16a34a;"><i class="fa-solid fa-circle-check"></i></div>
                    </a>

                    <a href="{{ route('admin.crawl.new_laptops', array_merge(request()->except('page'), ['status' => 'ignored'])) }}"
                       class="kpi-card {{ $filters['status'] === 'ignored' ? 'is-active' : '' }}">
                        <div>
                            <div class="kpi-label">Đã ẩn / Tự loại (Cũ, lỗi, bỏ qua)</div>
                            <div class="kpi-value text-secondary mono-num">{{ number_format($stats['ignored']) }}</div>
                            <div class="kpi-hint">Có thể khôi phục bất kỳ lúc nào</div>
                        </div>
                        <div class="kpi-icon" style="background: #f1f5f9; color: #64748b;"><i class="fa-solid fa-eye-slash"></i></div>
                    </a>
                </div>

                <!-- KHỐI QUẢN LÝ CHÍNH -->
                <div class="workspace-card">
                    <!-- BỘ LỌC -->
                    <form method="GET" action="{{ route('admin.crawl.new_laptops') }}" class="filter-bar">
                        <input type="hidden" name="status" value="{{ $filters['status'] }}">
                        <div class="row g-2 align-items-center">
                            <div class="col-md-4 col-lg-3">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                                    <input type="text" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Tìm tên máy, mã SKU, slug...">
                                </div>
                            </div>
                            <div class="col-6 col-md-2">
                                <select name="domain" class="form-select form-select-sm" onchange="this.form.submit()">
                                    <option value="">-- Tất cả đại lý --</option>
                                    @foreach($domains as $dKey => $dName)
                                        <option value="{{ $dKey }}" {{ $filters['domain'] === $dKey ? 'selected' : '' }}>
                                            {{ $dName }} ({{ $domainCounts[$dKey] ?? 0 }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-2">
                                <select name="brand" class="form-select form-select-sm" onchange="this.form.submit()">
                                    <option value="">-- Tất cả hãng --</option>
                                    @foreach($brandCounts as $bKey => $bCnt)
                                        <option value="{{ $bKey }}" {{ $filters['brand'] === $bKey ? 'selected' : '' }}>
                                            {{ strtoupper($bKey) }} ({{ $bCnt }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-2">
                                <select name="stock" class="form-select form-select-sm" onchange="this.form.submit()">
                                    <option value="all" {{ $filters['stock'] === 'all' ? 'selected' : '' }}>Tất cả (Còn hàng ở trên)</option>
                                    <option value="in_stock" {{ $filters['stock'] === 'in_stock' ? 'selected' : '' }}>Chỉ đối thủ CÒN HÀNG ({{ $stats['in_stock'] }})</option>
                                    <option value="out_stock" {{ $filters['stock'] === 'out_stock' ? 'selected' : '' }}>Chỉ HẾT HÀNG / Liên hệ ({{ $stats['out_stock'] ?? 0 }})</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-2">
                                <select name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                                    <option value="newest" {{ $filters['sort'] === 'newest' ? 'selected' : '' }}>Còn hàng trước • Mới nhất</option>
                                    <option value="price_asc" {{ $filters['sort'] === 'price_asc' ? 'selected' : '' }}>Còn hàng trước • Giá tăng dần</option>
                                    <option value="price_desc" {{ $filters['sort'] === 'price_desc' ? 'selected' : '' }}>Còn hàng trước • Giá giảm dần</option>
                                    @if($filters['status'] === 'promoted')
                                        <option value="promoted_recent" {{ $filters['sort'] === 'promoted_recent' ? 'selected' : '' }}>Mới chuyển bảng</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-md-1 d-flex gap-1">
                                <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">Lọc</button>
                                @if($filters['q'] !== '' || $filters['brand'] !== '' || $filters['domain'] !== '' || $filters['stock'] !== 'all')
                                    <a href="{{ route('admin.crawl.new_laptops', ['status' => $filters['status']]) }}" class="btn btn-outline-secondary btn-sm" title="Xóa bộ lọc"><i class="fa-solid fa-xmark"></i></a>
                                @endif
                            </div>
                        </div>
                    </form>

                    <!-- DẢI CHIP HÃNG NHANH -->
                    @if(!empty($brandCounts))
                        <div class="brand-pills">
                            <a href="{{ route('admin.crawl.new_laptops', array_merge(request()->except('page', 'brand'), ['status' => $filters['status']])) }}"
                               class="brand-pill {{ $filters['brand'] === '' ? 'active' : '' }}">
                                Tất cả hãng
                            </a>
                            @foreach($brandCounts as $bKey => $bCnt)
                                <a href="{{ route('admin.crawl.new_laptops', array_merge(request()->except('page'), ['brand' => $bKey])) }}"
                                   class="brand-pill {{ $filters['brand'] === $bKey ? 'active' : '' }}">
                                    {{ strtoupper($bKey) }} <span class="cnt">{{ $bCnt }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endif

                    <!-- BẢNG DỮ LIỆU -->
                    <div class="table-responsive">
                        <table class="table nl-table">
                            <thead>
                                <tr>
                                    <th style="width: 38%;">Sản phẩm Laptop Mới & Cấu hình nhanh</th>
                                    <th style="width: 14%;">Mã SKU & Hãng</th>
                                    <th style="width: 13%;">Đại lý</th>
                                    <th style="width: 18%;">Giá & Tồn kho đối thủ</th>
                                    <th style="width: 17%;" class="text-end">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($items as $item)
                                    @php
                                        $dName = $domains[$item->domain] ?? $item->domain;
                                        $dColor = $domainColors[$item->domain] ?? '#334155';
                                        $specParts = !empty($item->specs_summary) ? array_filter(array_map('trim', explode('|', $item->specs_summary))) : [];
                                        $inStockColVal = property_exists($item, 'in_stock') ? (int) $item->in_stock : -1;
                                        $isInStock = ($inStockColVal === 1) || stripos((string) $item->note, 'Còn hàng') !== false;
                                        $isOutStock = !$isInStock && (($inStockColVal === 0) || stripos((string) $item->note, 'Hết hàng') !== false);
                                    @endphp
                                    <tr id="nl-row-{{ $item->id }}" class="{{ $isOutStock ? 'is-out-stock' : '' }}">
                                        <td>
                                            <div class="d-flex align-items-start gap-3">
                                                @if(!empty($item->image))
                                                    <img src="{{ $item->image }}" alt="" class="prod-thumb" loading="lazy" onerror="this.style.display='none'">
                                                @else
                                                    <div class="prod-thumb-placeholder"><i class="fa-solid fa-laptop"></i></div>
                                                @endif
                                                <div style="min-width: 0;">
                                                    <a href="{{ $item->link }}" target="_blank" rel="noopener" class="fw-semibold text-decoration-none text-dark d-block mb-1" style="line-height: 1.35;">
                                                        {{ $item->name ?: $item->slug }}
                                                        <i class="fa-solid fa-arrow-up-right-from-square ms-1 text-primary" style="font-size: 11px;"></i>
                                                    </a>
                                                    @if(!empty($specParts))
                                                        <div class="mb-1">
                                                            @foreach($specParts as $sp)
                                                                <span class="spec-chip">{{ $sp }}</span>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                    <div class="text-muted" style="font-size: 11.5px;">
                                                        @if(!empty($item->lastmod))
                                                            <i class="fa-regular fa-calendar me-1"></i>Sitemap: {{ date('d/m/Y', strtotime($item->lastmod)) }}
                                                        @endif
                                                        @if(!empty($item->crawled_at))
                                                            <span class="ms-2"><i class="fa-solid fa-clock-rotate-left me-1"></i>Cào: {{ date('d/m H:i', strtotime($item->crawled_at)) }}</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </td>

                                        <td>
                                            @if(!empty($item->detected_sku))
                                                <div class="mb-1">
                                                    <span class="sku-chip mono-num" onclick="copyText('{{ addslashes($item->detected_sku) }}')" title="Bấm để sao chép SKU">
                                                        <i class="fa-regular fa-copy"></i> {{ $item->detected_sku }}
                                                    </span>
                                                </div>
                                            @else
                                                <div class="text-muted small mb-1">Chưa bóc được SKU</div>
                                            @endif
                                            @if(!empty($item->brand))
                                                <span class="badge bg-light text-dark border text-uppercase">{{ $item->brand }}</span>
                                            @endif
                                            @if($item->status === 'promoted' && !empty($item->matched_masanpham))
                                                <div class="mt-1">
                                                    <a href="{{ route('admin.crawl.detail', ['msp' => $item->matched_masanpham]) }}" class="badge bg-success text-decoration-none">
                                                        <i class="fa-solid fa-link me-1"></i>Đã ghép: {{ $item->matched_masanpham }}
                                                    </a>
                                                </div>
                                            @endif
                                        </td>

                                        <td>
                                            <span class="dealer-badge" style="background: {{ $dColor }};">{{ $dName }}</span>
                                            <div class="text-muted mt-1" style="font-size: 11px;">
                                                @if($item->status === 'pending')
                                                    <span class="text-warning fw-semibold">• Chờ cào chi tiết</span>
                                                @elseif($item->status === 'crawled')
                                                    <span class="text-primary fw-semibold">• Sẵn sàng tạo SP</span>
                                                @elseif($item->status === 'promoted')
                                                    <span class="text-success fw-semibold">• Đã sang So sánh</span>
                                                @else
                                                    <span class="text-secondary">• Đã ẩn / loại</span>
                                                @endif
                                            </div>
                                        </td>

                                        <td>
                                            @if((int) $item->price > 0)
                                                <div class="price-val mono-num mb-1">{{ number_format($item->price, 0, ',', '.') }} đ</div>
                                            @else
                                                <div class="text-muted fw-semibold mb-1">{{ $item->status === 'pending' ? 'Chưa cào giá' : 'Liên hệ' }}</div>
                                            @endif

                                            @if($isInStock)
                                                <span class="stock-ok"><i class="fa-solid fa-check me-1"></i>Còn hàng</span>
                                            @elseif($isOutStock)
                                                <span class="stock-out"><i class="fa-solid fa-xmark me-1"></i>Hết hàng</span>
                                            @elseif(!empty($item->note))
                                                <span class="stock-wait">{{ \Illuminate\Support\Str::limit($item->note, 42) }}</span>
                                            @endif

                                            @if(!empty($item->note) && stripos($item->note, 'Chi nhánh:') !== false)
                                                <div class="text-muted mt-1" style="font-size: 11.5px; line-height: 1.35;">
                                                    {{ \Illuminate\Support\Str::limit(trim(substr($item->note, stripos($item->note, 'Chi nhánh:'))), 95) }}
                                                </div>
                                            @endif
                                        </td>

                                        <td class="text-end">
                                            <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                                @if($item->status !== 'promoted')
                                                    @if(\Illuminate\Support\Facades\Route::has('admin.product.add'))
                                                        <a href="{{ route('admin.product.add') }}" target="_blank" class="btn btn-sm btn-primary fw-semibold" title="Mở trang tạo SP Admin (tạo xong bấm Đồng bộ để tự chuyển bảng)">
                                                            <i class="fa-solid fa-plus"></i> Tạo SP
                                                        </a>
                                                    @endif
                                                    <button type="button" class="btn btn-sm btn-outline-success fw-semibold"
                                                            onclick="promoteManual({{ $item->id }}, '{{ addslashes($item->detected_sku ?: '') }}')"
                                                            title="Đã có mã SP này trên web? Nhập mã để chuyển ngay sang bảng So sánh giá">
                                                        <i class="fa-solid fa-arrow-right-arrow-left"></i> Ghép mã
                                                    </button>
                                                @else
                                                    <a href="{{ route('admin.crawl.detail', ['msp' => $item->matched_masanpham]) }}" class="btn btn-sm btn-success fw-semibold">
                                                        <i class="fa-solid fa-chart-line"></i> Xem biểu đồ
                                                    </a>
                                                @endif

                                                @if($item->status === 'ignored')
                                                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="doItemAction({{ $item->id }}, 'restore')" title="Khôi phục">
                                                        <i class="fa-solid fa-rotate-left"></i>
                                                    </button>
                                                @elseif($item->status !== 'promoted')
                                                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="doItemAction({{ $item->id }}, 'ignore')" title="Ẩn / Không kinh doanh mẫu này">
                                                        <i class="fa-solid fa-eye-slash"></i>
                                                    </button>
                                                @endif

                                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="if(confirm('Xóa vĩnh viễn dòng này khỏi danh sách?')) doItemAction({{ $item->id }}, 'delete')" title="Xóa">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-5 text-muted">
                                            <i class="fa-solid fa-box-open fs-2 mb-2 d-block opacity-50"></i>
                                            Chưa có dữ liệu ở bộ lọc hiện tại.<br>
                                            <small>Chạy <code>php artisan crawl:sitemap --stage=sitemap</code> để quét sitemap 14 đại lý, rồi <code>php artisan crawl:sitemap --stage=detail --limit=20</code> để cào chi tiết.</small>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($items instanceof \Illuminate\Pagination\LengthAwarePaginator && $items->hasPages())
                        <div class="p-3 border-top bg-light d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div class="text-muted small">
                                Hiển thị <strong>{{ $items->firstItem() }}–{{ $items->lastItem() }}</strong> / <strong>{{ number_format($items->total()) }}</strong> sản phẩm
                            </div>
                            <div>
                                {{ $items->links() }}
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <script>
        const AUTH_KEY = 'is_crawl_auth';
        const ACTION_URL = '{{ route("admin.crawl.new_laptops_action") }}';
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        function checkAuth() {
            const val = document.getElementById('auth-pass').value;
            if (val === 'thanhhuong123' || val === '123456') {
                sessionStorage.setItem(AUTH_KEY, 'true');
                showMainApp();
            } else {
                alert('Sai mật khẩu nội bộ!');
            }
        }

        function showMainApp() {
            document.getElementById('login-overlay').style.display = 'none';
            document.getElementById('main-app-content').style.display = 'block';
        }

        document.addEventListener('DOMContentLoaded', function () {
            if (sessionStorage.getItem(AUTH_KEY) === 'true') {
                showMainApp();
            }
            const passInput = document.getElementById('auth-pass');
            if (passInput) {
                passInput.addEventListener('keypress', function (e) {
                    if (e.key === 'Enter') checkAuth();
                });
            }
        });

        function showToast(msg) {
            const box = document.getElementById('toast-box');
            document.getElementById('toast-text').textContent = msg;
            box.style.display = 'block';
            clearTimeout(window.__toastTimer);
            window.__toastTimer = setTimeout(() => { box.style.display = 'none'; }, 3500);
        }

        function copyText(txt) {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(txt).then(() => showToast('Đã sao chép SKU: ' + txt));
            } else {
                const ta = document.createElement('textarea');
                ta.value = txt;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                showToast('Đã sao chép SKU: ' + txt);
            }
        }

        function runReconcileNow() {
            const btn = document.getElementById('btn-reconcile');
            const origHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang đối soát...';

            $.ajax({
                url: ACTION_URL,
                type: 'POST',
                data: { _token: CSRF_TOKEN, action: 'reconcile' },
                success: function (res) {
                    showToast(res.message || 'Đã đối soát xong!');
                    if (res.promoted && res.promoted > 0) {
                        setTimeout(() => location.reload(), 1200);
                    }
                },
                error: function (xhr) {
                    alert((xhr.responseJSON && xhr.responseJSON.message) || 'Lỗi khi đối soát!');
                },
                complete: function () {
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                }
            });
        }

        function doItemAction(id, action) {
            $.ajax({
                url: ACTION_URL,
                type: 'POST',
                data: { _token: CSRF_TOKEN, id: id, action: action },
                success: function (res) {
                    showToast(res.message || 'Thành công!');
                    const row = document.getElementById('nl-row-' + id);
                    if (row) {
                        row.style.opacity = '0.3';
                        setTimeout(() => row.remove(), 300);
                    }
                },
                error: function (xhr) {
                    alert((xhr.responseJSON && xhr.responseJSON.message) || 'Thao tác thất bại!');
                }
            });
        }

        function promoteManual(id, defaultSku) {
            const msp = prompt('Nhập chính xác Mã SP (masanpham) đã tạo trong bảng configs của Thanh Hương để ghép & chuyển sang So sánh giá:', defaultSku || '');
            if (msp === null || msp.trim() === '') return;

            $.ajax({
                url: ACTION_URL,
                type: 'POST',
                data: { _token: CSRF_TOKEN, id: id, action: 'promote_manual', masanpham: msp.trim() },
                success: function (res) {
                    showToast(res.message || 'Đã chuyển sang bảng So sánh giá!');
                    const row = document.getElementById('nl-row-' + id);
                    if (row) {
                        row.style.background = '#dcfce7';
                        setTimeout(() => row.remove(), 600);
                    }
                },
                error: function (xhr) {
                    alert((xhr.responseJSON && xhr.responseJSON.message) || 'Không ghép được mã!');
                }
            });
        }
    </script>
</body>

</html>
