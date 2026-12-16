
<div class="container mt-4 mb-5" style="min-height: 60vh;">
    <div class="card shadow-sm border-0" style="border-radius: 12px; overflow: hidden;">
        <div class="card-header text-white" style="background: linear-gradient(135deg, #0159a0, #003d73);">
            <h4 class="mb-0 py-2"><i class="fas fa-clipboard-check mr-2"></i> Báo cáo Đồng bộ Giá ASUS (3 Danh mục)</h4>
        </div>
        <div class="card-body p-4">
            
            <!-- NÚT QUAY LẠI -->
            <div class="mb-4">
                <a href="{{ url()->previous() }}" class="btn btn-outline-secondary btn-sm" style="border-radius: 6px; font-weight: 600;">
                    <i class="fas fa-arrow-left mr-1"></i> Trở về trang Upload
                </a>
            </div>

            <!-- VÒNG LẶP RENDER 3 BÁO CÁO -->
            @foreach($reports as $sheetName => $data)
                @php
                    $countUpdated = count($data['updated']);
                    $countFailed = count($data['notFound']);
                    $total = $countUpdated + $countFailed;
                @endphp

                <!-- Chỉ hiển thị nếu có data trong Sheet -->
                @if($total > 0)
                <div class="mb-5" style="border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px; background: #fafafa;">
                    <h3 style="color: #0159a0; font-weight: 800; text-transform: uppercase; margin-bottom: 15px; border-bottom: 2px solid #cbd5e1; padding-bottom: 10px;">
                        <i class="fas fa-layer-group"></i> DANH MỤC: {{ $sheetName }}
                    </h3>

                    <div class="row text-center mb-4">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 15px;">
                                <h2 style="font-weight: 800; color: #166534; font-size: 32px; margin: 0;">{{ $countUpdated }}</h2>
                                <p style="color: #15803d; margin: 0; font-weight: 600; font-size: 13px;">CẬP NHẬT THÀNH CÔNG</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 15px;">
                                <h2 style="font-weight: 800; color: #991b1b; font-size: 32px; margin: 0;">{{ $countFailed }}</h2>
                                <p style="color: #b91c1c; margin: 0; font-weight: 600; font-size: 13px;">LỖI HOẶC BỎ QUA</p>
                            </div>
                        </div>
                    </div>

                    <!-- BẢNG THÀNH CÔNG -->
                    @if($countUpdated > 0)
                    <h6 style="color: #166534; font-weight: 700; margin-bottom: 10px;"><i class="fas fa-check-circle"></i> Sản phẩm đã cập nhật giá:</h6>
                    <div class="table-responsive mb-4">
                        <table class="table table-bordered table-hover text-center table-sm" style="font-size: 13.5px; background: #fff;">
                            <thead style="background: #e2e8f0; color: #334155;">
                                <tr>
                                    <th style="width: 5%">STT</th>
                                    <th style="width: 15%">Mã SKU</th>
                                    <th class="text-left" style="width: 40%">Tên Cấu Hình</th>
                                    <th style="width: 20%">Giá Niêm Yết (Sau Update)</th>
                                    <th style="width: 20%">Giá Bán (Sau Update)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($data['updated'] as $key => $item)
                                <tr>
                                    <td class="align-middle">{{ $key + 1 }}</td>
                                    <td class="align-middle font-weight-bold" style="color: #0159a0;">{{ $item['sku'] }}</td>
                                    <td class="align-middle text-left">{{ $item['name'] }}</td>
                                    <td class="align-middle">
                                        @if($item['new_price'] > $item['old_price'])
                                            <span style="color: #94a3b8; text-decoration: line-through;">{{ number_format($item['old_price']) }}đ</span> <i class="fas fa-arrow-right mx-1" style="color: #cbd5e1; font-size: 11px;"></i>
                                        @endif
                                        <span style="color: #334155; font-weight: 700;">{{ number_format($item['new_price']) }}đ</span>
                                    </td>
                                    <td class="align-middle">
                                        @if($item['new_price_promo'] != $item['old_price_promo'])
                                            <span style="color: #94a3b8; text-decoration: line-through;">{{ number_format($item['old_price_promo']) }}đ</span> <i class="fas fa-arrow-right mx-1" style="color: #cbd5e1; font-size: 11px;"></i>
                                        @endif
                                        <span style="color: #d70018; font-weight: 700;">{{ number_format($item['new_price_promo']) }}đ</span>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif

                    <!-- BẢNG LỖI -->
                    @if($countFailed > 0)
                    <h6 style="color: #991b1b; font-weight: 700; margin-bottom: 10px;"><i class="fas fa-times-circle"></i> Sản phẩm không xử lý được:</h6>
                    <div class="table-responsive">
                        <table class="table table-bordered text-center table-sm" style="font-size: 13.5px; background: #fff;">
                            <thead style="background: #fecaca; color: #991b1b;">
                                <tr>
                                    <th style="width: 10%">STT</th>
                                    <th style="width: 30%">Mã SKU</th>
                                    <th class="text-left" style="width: 60%">Lý Do</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($data['notFound'] as $key => $item)
                                <tr>
                                    <td class="align-middle">{{ $key + 1 }}</td>
                                    <td class="align-middle font-weight-bold" style="color: #d70018;">{{ $item['sku'] }}</td>
                                    <td class="align-middle text-left text-danger">{{ $item['reason'] }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif

                </div>
                @endif
            @endforeach

        </div>
    </div>
</div>