<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Báo cáo đồng bộ Màn Hình</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body class="bg-light pt-5">
    <div class="container">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">🚀 Kết quả đồng bộ thông số Màn hình</h4>
            </div>
            <div class="card-body">
                <div class="row text-center mb-4">
                    <div class="col-md-4">
                        <div class="p-3 border rounded bg-white">
                            <h2 class="text-info">{{ $totalProcessed }}</h2>
                            <p class="mb-0 text-muted">Tổng màn hình đã quét</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 border rounded bg-white">
                            <h2 class="text-success">{{ $countRes }}</h2>
                            <p class="mb-0 text-muted">Thành công (Độ phân giải)</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 border rounded bg-white">
                            <h2 class="text-success">{{ $countHz }}</h2>
                            <p class="mb-0 text-muted">Thành công (Tần số quét)</p>
                        </div>
                    </div>
                </div>

                <h5 class="border-bottom pb-2">📊 Bảng thống kê chi tiết biến Screen (Tần số quét, Độ phân giải)</h5>
                <table class="table table-bordered table-striped mt-3">
                    <thead class="thead-light">
                        <tr>
                            <th>Trạng thái Screen (Hz , Res)</th>
                            <th>Ý nghĩa</th>
                            <th>Số lượng sản phẩm</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="table-success">
                            <td><strong>1,1</strong></td>
                            <td>Hoàn hảo (Có đủ cả Độ phân giải & Tần số quét)</td>
                            <td><strong>{{ $stats['1,1'] ?? 0 }}</strong></td>
                        </tr>
                        <tr class="table-warning">
                            <td><strong>0,1</strong></td>
                            <td>Chỉ có Độ phân giải (Thiếu Tần số quét)</td>
                            <td><strong>{{ $stats['0,1'] ?? 0 }}</strong></td>
                        </tr>
                        <tr class="table-warning">
                            <td><strong>1,0</strong></td>
                            <td>Chỉ có Tần số quét (Thiếu Độ phân giải)</td>
                            <td><strong>{{ $stats['1,0'] ?? 0 }}</strong></td>
                        </tr>
                        <tr class="table-danger">
                            <td><strong>0,0</strong></td>
                            <td>Thất bại cả 2 (CẦN KIỂM TRA LẠI DỮ LIỆU)</td>
                            <td><strong>{{ $stats['0,0'] ?? 0 }}</strong></td>
                        </tr>
                    </tbody>
                </table>
                
                <div class="text-center mt-4">
                    <a href="/" class="btn btn-secondary">Quay về trang chủ</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>