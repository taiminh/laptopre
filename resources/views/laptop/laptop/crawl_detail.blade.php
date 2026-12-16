<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chi tiết giá & chi nhánh: {{ $data['masanpham'] }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

    <style>
        body {
            background-color: #f5f7fb;
            font-family: -apple-system, BlinkMacSystemFont, "SF Pro Text", "SF Pro Display", Roboto, "Inter", "Segoe UI", Arial, sans-serif;
            color: #1d1d1f;
            font-size: 13.5px;
            -webkit-font-smoothing: antialiased;
        }

        .mono-num, .price-tag {
            font-variant-numeric: tabular-nums;
            letter-spacing: -0.01em;
        }

        .main-container {
            max-width: 1680px;
            margin: 0 auto;
            padding: 18px 16px 28px;
        }

        .box-panel {
            background: #ffffff;
            border-radius: 14px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
            padding: 18px 20px;
            border: 1px solid #e2e8f0;
            margin-bottom: 16px;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 16px;
        }

        @media (max-width: 768px) {
            .summary-grid { grid-template-columns: 1fr; }
        }

        .summary-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px 16px;
        }

        .summary-card.is-th {
            background: #f0f7ff;
            border-color: #bfdbfe;
        }

        .table thead th {
            background-color: #1e293b;
            color: #f8fafc;
            font-size: 12.5px;
            font-weight: 600;
            padding: 11px 10px;
            border-bottom: none;
            white-space: nowrap;
        }

        .table td {
            vertical-align: top;
            font-size: 13.5px;
            padding: 12px 10px;
        }

        .price-tag {
            text-decoration: none;
            display: inline-block;
            font-size: 15.5px;
            font-weight: 700;
        }

        .price-tag:hover { opacity: 0.82; }

        .col-hidden { display: none !important; }
    </style>
</head>

<body>
    @php
        $thPrice = (int) ($data['thanhhuong']['price'] ?? 0);
        $thUrl = $data['thanhhuong']['url'] ?? '#';

        $bestInStock = null;
        $inStockDealers = 0;
        $activeDealers = 0;

        foreach ($domains as $dKey => $dName) {
            if (empty($data[$dKey])) continue;
            $activeDealers++;
            $domIn = false;
            foreach ($data[$dKey] as $it) {
                $ln = mb_strtolower(trim((string) ($it->note ?? '')), 'UTF-8');
                $isOut = (strpos($ln, 'hết hàng') !== false || strpos($ln, 'ngừng kinh doanh') !== false || strpos($ln, 'đăng ký tư vấn') !== false || $ln === 'liên hệ');
                $isIn = !$isOut && (strpos($ln, 'còn hàng') !== false || strpos($ln, 'sẵn hàng') !== false || strpos($ln, 'có hàng') !== false);
                if ($isIn) $domIn = true;
                if ($isIn && $it->price >= 10000000 && ($bestInStock === null || $it->price < $bestInStock['price'])) {
                    $bestInStock = ['price' => (int) $it->price, 'domain' => $dName, 'link' => $it->link];
                }
            }
            if ($domIn) $inStockDealers++;
        }
    @endphp

    <div class="main-container">
        <!-- HEADER ĐIỀU HƯỚNG -->
        <div class="d-flex flex-wrap justify-content-between align-items-start mb-3 gap-2">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <span class="badge bg-primary fs-6 px-3 py-1 mono-num">{{ $data['masanpham'] }}</span>
                    @if(!empty($data['sl_inventory']) && $data['sl_inventory'] > 0)
                    <span class="badge rounded-pill" style="background:#dcfce7; color:#15803d; border:1px solid #bbf7d0; font-size:13px;">Kho Thanh Hương: {{ $data['sl_inventory'] }}</span>
                    @else
                    <span class="badge rounded-pill bg-secondary" style="font-size:13px;">Kho Thanh Hương: 0</span>
                    @endif
                </div>
                <h1 class="h5 fw-bold text-dark mb-0 mt-2">{{ $data['name'] }}</h1>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.crawl.compare') }}" class="btn btn-outline-secondary btn-sm fw-semibold px-3 py-2">
                    <i class="fa-solid fa-arrow-left me-1"></i> Quay lại bảng so sánh
                </a>
                @if($thPrice > 0 && $thUrl != '#')
                <a href="{{ $thUrl }}" target="_blank" class="btn btn-primary btn-sm fw-semibold px-3 py-2">
                    Xem trên Thanh Hương ({{ number_format($thPrice, 0, ',', '.') }}đ)
                    <i class="fa-solid fa-up-right-from-square ms-1"></i>
                </a>
                @endif
            </div>
        </div>

        <!-- 3 THẺ TÓM TẮT NHANH -->
        <div class="summary-grid">
            <div class="summary-card is-th">
                <div class="small fw-semibold text-primary">Giá bán Thanh Hương (đã trừ mã giảm giá)</div>
                <div class="fs-4 fw-bold mono-num mt-1">{{ $thPrice > 0 ? number_format($thPrice, 0, ',', '.') . 'đ' : 'Chưa có giá' }}</div>
                @php
                    $thBasePrice = (int) ($data['thanhhuong']['base_price'] ?? $thPrice);
                    $thDiscount  = (int) ($data['thanhhuong']['discount'] ?? 0);
                @endphp
                @if($thDiscount > 0 && $thBasePrice > $thPrice)
                    <div class="small text-muted">Niêm yết: <s>{{ number_format($thBasePrice, 0, ',', '.') }}đ</s> • <span class="text-primary fw-semibold">Đã trừ -{{ number_format($thDiscount, 0, ',', '.') }}đ mã/quà</span></div>
                @else
                    <div class="small text-muted">Cột chuẩn làm mốc so sánh toàn thị trường</div>
                @endif
            </div>
            <div class="summary-card">
                <div class="small fw-semibold text-secondary">Đối thủ còn hàng rẻ nhất</div>
                @if($bestInStock)
                    @php $gap = $thPrice > 0 ? ($bestInStock['price'] - $thPrice) : 0; @endphp
                    <div class="fs-4 fw-bold mono-num mt-1 {{ $gap < 0 ? 'text-danger' : 'text-success' }}">
                        {{ number_format($bestInStock['price'], 0, ',', '.') }}đ
                        <span class="fs-6 fw-semibold text-dark">({{ $bestInStock['domain'] }})</span>
                    </div>
                    <div class="small {{ $gap < 0 ? 'text-danger fw-semibold' : 'text-success fw-semibold' }}">
                        @if($gap < 0)
                            Đang rẻ hơn Thanh Hương {{ number_format(abs($gap), 0, ',', '.') }}đ
                        @elseif($gap > 0)
                            Cao hơn Thanh Hương {{ number_format($gap, 0, ',', '.') }}đ
                        @else
                            Bằng giá Thanh Hương
                        @endif
                    </div>
                @else
                    <div class="fs-5 fw-semibold text-muted mt-1">Chưa có đối thủ báo còn hàng</div>
                    <div class="small text-muted">Các đại lý khác đang hết hàng hoặc liên hệ</div>
                @endif
            </div>
            <div class="summary-card">
                <div class="small fw-semibold text-secondary">Độ phủ thị trường</div>
                <div class="fs-4 fw-bold mono-num mt-1 text-success">{{ $inStockDealers }} / {{ $activeDealers }} <span class="fs-6 fw-normal text-muted">đại lý còn hàng</span></div>
                <div class="small text-muted">Theo dõi trên tổng số {{ count($domains) }} đại lý cấu hình</div>
            </div>
        </div>

        <!-- CẢNH BÁO DỮ LIỆU (NẾU CÓ) -->
        {!! $warningsHtml ?? '' !!}

        <!-- KHỐI 1: BIỂU ĐỒ BIẾN ĐỘNG GIÁ -->
        <div class="box-panel">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <div>
                    <h2 class="h6 fw-bold mb-0 text-primary">
                        <i class="fa-solid fa-chart-line me-2"></i>Biểu đồ biến động giá giữa các đại lý
                    </h2>
                    <small class="text-muted">Bấm vào tên đại lý ở chú thích phía trên để ẩn hoặc hiện từng đường giá</small>
                </div>
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-outline-primary active" id="btn-stepline" onclick="setCurve('stepline')">Bậc thang</button>
                    <button type="button" class="btn btn-outline-primary" id="btn-smooth" onclick="setCurve('smooth')">Đường cong</button>
                    <button type="button" class="btn btn-outline-primary" id="btn-straight" onclick="setCurve('straight')">Đường thẳng</button>
                </div>
            </div>

            @if(count($chartSeries) > 0)
            <div id="price-history-chart" style="min-height: 410px;"></div>
            @else
            <div class="text-center text-muted py-5">
                <i class="fa-solid fa-chart-area fs-1 mb-2 d-block opacity-50"></i>
                Chưa có dữ liệu lịch sử giá hợp lệ để vẽ biểu đồ cho mã này.
            </div>
            @endif
        </div>

        <!-- KHỐI 2: BẢNG ĐỐI CHIẾU & DANH SÁCH CHI NHÁNH CÒN HÀNG -->
        <div class="box-panel">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <h2 class="h6 fw-bold mb-0 text-dark">
                    <i class="fa-solid fa-location-dot me-2 text-success"></i>Đối chiếu chi tiết giá, chi nhánh còn hàng & lịch sử
                </h2>
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" id="toggle-hide-empty" checked onchange="toggleEmptyDealers(this.checked)">
                    <label class="form-check-label small fw-semibold text-secondary" for="toggle-hide-empty">Ẩn đại lý chưa có dữ liệu</label>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover mb-0" id="detail-compare-table">
                    <thead>
                        <tr>
                            <th class="text-center" style="background: linear-gradient(135deg, #1b7ad8, #0159a0); color: #fff; min-width: 145px;">Thanh Hương</th>
                            @foreach($domains as $domainKey => $domainName)
                            <th class="text-center {{ empty($data[$domainKey]) ? 'js-empty-col col-hidden' : '' }}" style="min-width: 205px;">{{ $domainName }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="text-center align-middle" style="background-color: #f0f7ff; border-right: 2px solid #93c5fd;">
                                @if($thPrice > 0)
                                <a href="{{ $thUrl }}" target="_blank" class="price-tag text-primary" title="Xem trên Thanh Hương">
                                    {{ number_format($thPrice, 0, ',', '.') }}đ
                                </a>
                                @else
                                <span class="text-muted">-</span>
                                @endif
                            </td>

                            @foreach($domains as $domainKey => $domainName)
                            @if(count($data[$domainKey]) > 0)
                            <td class="text-center">
                                @foreach($data[$domainKey] as $index => $item)
                                @php
                                    $borderBottom = ($index < count($data[$domainKey]) - 1) ? 'border-bottom: 1px dashed #cbd5e1; padding-bottom: 10px; margin-bottom: 10px;' : '';
                                    $isUnder10m = ($item->price > 0 && $item->price < 10000000);
                                    $wrapperStyle = $borderBottom;
                                    if ($isUnder10m) {
                                        $wrapperStyle .= ' background-color: #dc3545; color: #fff; padding: 8px; border-radius: 8px;';
                                    }
                                @endphp
                                <div style="{{ $wrapperStyle }}">
                                    @if($item->price > 0)
                                    @php
                                        $pColor = 'text-dark';
                                        if ($minPrice > 0 && $maxPrice > 0 && $minPrice != $maxPrice) {
                                            if ($item->price == $minPrice) $pColor = 'text-success';
                                            elseif ($item->price == $maxPrice) $pColor = 'text-danger';
                                        }
                                        if ($isUnder10m) $pColor = 'text-white';
                                    @endphp
                                    <a href="{{ $item->link }}" target="_blank" class="price-tag {{ $pColor }} d-block mb-1" title="{{ $item->name }}">
                                        {{ number_format($item->price, 0, ',', '.') }}đ
                                    </a>
                                    @else
                                    <a href="{{ $item->link }}" target="_blank" class="price-tag {{ $isUnder10m ? 'text-white' : 'text-secondary' }} d-block mb-1" title="{{ $item->name }}">Liên hệ</a>
                                    @endif

                                    <div class="text-start mb-1" style="white-space: normal; font-size: 12px; line-height: 1.38; color: {{ $isUnder10m ? '#f8fafc' : '#475569' }};">
                                        {{ $item->name }}
                                    </div>

                                    @if(!empty($item->note))
                                    @php
                                        $rawNote = trim((string) $item->note);
                                        $lowerNote = mb_strtolower($rawNote, 'UTF-8');
                                        $isOutStock = (strpos($lowerNote, 'hết hàng') !== false || strpos($lowerNote, 'ngừng kinh doanh') !== false || strpos($lowerNote, 'đăng ký tư vấn') !== false || strpos($lowerNote, 'chặn bot') !== false || $lowerNote === 'liên hệ');
                                        $isInStock = !$isOutStock && (strpos($lowerNote, 'còn hàng') !== false || strpos($lowerNote, 'sẵn hàng') !== false || strpos($lowerNote, 'có hàng') !== false);
                                        $noteBranches = [];
                                        if (preg_match('/Chi nhánh\s*:\s*(.+)$/iu', $rawNote, $bm)) {
                                            $noteBranches = array_values(array_filter(array_map('trim', preg_split('/\s*[;|]\s*/', $bm[1]))));
                                        } elseif (preg_match('/Sẵn hàng tại\s*:\s*(.+)$/iu', $rawNote, $bm)) {
                                            $noteBranches = array_values(array_filter(array_map('trim', explode(',', $bm[1]))));
                                        }
                                    @endphp
                                    <div class="mt-2">
                                        @if($isInStock)
                                            <span style="font-size: 11.5px; font-weight: 600; padding: 2px 8px; border-radius: 999px; display: inline-flex; align-items: center; {{ $isUnder10m ? 'background: rgba(255,255,255,0.2); color: #fff;' : 'background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0;' }}">
                                                <i class="fa-solid fa-circle-check me-1"></i>Còn hàng
                                            </span>
                                        @elseif($isOutStock)
                                            <span style="font-size: 11.5px; font-weight: 600; padding: 2px 8px; border-radius: 999px; display: inline-flex; align-items: center; {{ $isUnder10m ? 'background: rgba(0,0,0,0.25); color: #ffe4e6;' : 'background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca;' }}">
                                                <i class="fa-solid fa-circle-xmark me-1"></i>{{ explode('|', $rawNote)[0] }}
                                            </span>
                                        @else
                                            <span style="font-size: 11.5px; font-weight: 600; padding: 2px 8px; border-radius: 999px; display: inline-flex; align-items: center; {{ $isUnder10m ? 'background: rgba(255,255,255,0.18); color: #fff;' : 'background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;' }}">
                                                {{ $rawNote }}
                                            </span>
                                        @endif

                                        @if(!empty($noteBranches))
                                            <div class="mt-2 text-start" style="font-size: 11.5px; background: {{ $isUnder10m ? 'rgba(255,255,255,0.12)' : '#f0fdf4' }}; border: 1px solid {{ $isUnder10m ? 'rgba(255,255,255,0.25)' : '#bbf7d0' }}; border-radius: 8px; padding: 7px 9px;">
                                                <div style="font-weight: 700; color: {{ $isUnder10m ? '#fff' : '#166534' }}; margin-bottom: 3px;">
                                                    <i class="fa-solid fa-location-dot me-1"></i>Chi nhánh còn hàng ({{ count($noteBranches) }}):
                                                </div>
                                                @foreach($noteBranches as $nb)
                                                    <div style="color: {{ $isUnder10m ? '#f8fafc' : '#334155' }}; line-height: 1.45;">• {{ $nb }}</div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                    @endif

                                    @if(!empty($item->old_price))
                                    @php
                                        $history = is_string($item->old_price) ? json_decode($item->old_price, true) : $item->old_price;
                                    @endphp
                                    @if(is_array($history) && count($history) > 0)
                                        <div class="mt-2 pt-2 text-start" style="border-top: 1px dashed rgba(0,0,0,0.1);">
                                            <div style="font-size: 11px; color: {{ $isUnder10m ? '#fff' : '#64748b' }}; font-weight: 700; margin-bottom: 3px;">
                                                Lịch sử giá ({{ count($history) }} mốc):
                                            </div>
                                            @foreach(array_reverse($history) as $h)
                                                @if(!empty($h['date']) && isset($h['price']))
                                                <div class="mono-num" style="font-size: 11.5px; color: {{ $isUnder10m ? 'rgba(255,255,255,0.88)' : '#475569' }}; line-height: 1.5;">
                                                    <i class="fa-solid fa-clock-rotate-left" style="font-size: 9px; margin-right: 4px;"></i>
                                                    {{ date('d/m/y', strtotime($h['date'])) }}: <strong>{{ number_format((int) $h['price'], 0, ',', '.') }}đ</strong>
                                                </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    @endif
                                    @endif
                                </div>
                                @endforeach
                            </td>
                            @else
                            <td class="text-muted text-center align-middle js-empty-col col-hidden" style="background: #fafbfd;">-</td>
                            @endif
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function toggleEmptyDealers(hide) {
            document.querySelectorAll('#detail-compare-table .js-empty-col').forEach(function(el) {
                el.classList.toggle('col-hidden', !!hide);
            });
        }
    </script>

    @if(count($chartSeries) > 0)
    <script>
        var chartLabels = {!! json_encode($chartLabels, JSON_UNESCAPED_UNICODE) !!};
        var rawSeries   = {!! json_encode($chartSeries, JSON_UNESCAPED_UNICODE) !!};
        var thPrice     = {{ (float) $data['thanhhuong']['price'] }};

        var strokeWidths = rawSeries.map(function(s) { return s.is_th ? 4 : 3; });
        var dashArrays   = rawSeries.map(function(s) { return s.is_th ? 6 : 0; });
        var colors       = rawSeries.map(function(s) { return s.color; });

        var options = {
            series: rawSeries.map(function(s) { return { name: s.name, data: s.data }; }),
            chart: { height: 410, type: 'line', fontFamily: 'inherit', toolbar: { show: true }, zoom: { enabled: true } },
            colors: colors,
            stroke: { width: strokeWidths, curve: 'stepline', dashArray: dashArrays },
            markers: { size: 5, hover: { size: 7 } },
            xaxis: { categories: chartLabels, labels: { style: { fontWeight: 600, colors: '#334155' } } },
            yaxis: {
                labels: {
                    formatter: function(val) {
                        if (val === null || val === undefined) return '-';
                        return val.toLocaleString('vi-VN') + 'đ';
                    }
                }
            },
            tooltip: {
                shared: true,
                intersect: false,
                y: {
                    formatter: function(val) {
                        if (val === null || val === undefined) return 'Chưa có dữ liệu';
                        var text = val.toLocaleString('vi-VN') + 'đ';
                        if (thPrice > 0 && val !== thPrice) {
                            var diff = val - thPrice;
                            var sign = diff > 0 ? '+' : '';
                            text += ' (' + sign + diff.toLocaleString('vi-VN') + 'đ so với TH)';
                        }
                        return text;
                    }
                }
            },
            legend: { position: 'top', horizontalAlign: 'left', fontSize: '12.5px', fontWeight: 600 },
            grid: { borderColor: '#e2e8f0', strokeDashArray: 4 }
        };

        var chart = new ApexCharts(document.querySelector("#price-history-chart"), options);
        chart.render();

        function setCurve(curveType) {
            chart.updateOptions({ stroke: { curve: curveType, width: strokeWidths, dashArray: dashArrays } });
            document.getElementById('btn-stepline').classList.toggle('active', curveType === 'stepline');
            document.getElementById('btn-smooth').classList.toggle('active', curveType === 'smooth');
            document.getElementById('btn-straight').classList.toggle('active', curveType === 'straight');
        }
    </script>
    @endif
</body>

</html>
