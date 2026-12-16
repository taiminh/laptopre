<div class="table-responsive bg-white rounded shadow-sm border">
    <table class="table table-bordered table-installment-compare mb-0">
        <thead class="bg-light text-center">
            <tr>
                <th class="align-middle text-left" style="width: 30%; font-size: 15px; color: #333;">Thông số</th>
                <th class="align-middle" style="width: 35%;">
                    <img src="/templates/laptopre/assets/images/home-credit.png" style="max-height: 35px; object-fit: contain;" alt="Home Credit">
                </th>
                <th class="align-middle" style="width: 35%;">
                    <img src="/templates/laptopre/assets/images/fe-credit.png" style="max-height: 35px; object-fit: contain;" alt="FE Credit">
                </th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="font-weight-bold align-middle text-muted">Giá sản phẩm</td>
                <td colspan="2" class="text-center font-weight-bold text-dark align-middle" style="font-size: 16px;">
                    {{ number_format($config->price_promotion ?? $config->price, 0, ',', '.') }}₫
                </td>
            </tr>
            <tr>
                <td class="font-weight-bold align-middle text-muted">Trả trước (<span id="display-percent" class="text-dark">0</span>%)</td>
                <td class="text-center text-primary font-weight-bold align-middle" style="font-size: 16px;" id="prepay-home">0₫</td>
                <td class="text-center text-primary font-weight-bold align-middle" style="font-size: 16px;" id="prepay-fe">0₫</td>
            </tr>
            <tr>
                <td class="font-weight-bold align-middle text-muted">Số tiền cần vay</td>
                <td class="text-center align-middle font-weight-bold text-dark" id="loan-home">0₫</td>
                <td class="text-center align-middle font-weight-bold text-dark" id="loan-fe">0₫</td>
            </tr>
            <tr>
                <td class="font-weight-bold align-middle text-dark" style="font-size: 15px;">Góp mỗi tháng</td>
                <td class="text-center text-danger font-weight-bold align-middle" style="font-size: 18px;" id="pay-eachMonth">0₫</td>
                <td class="text-center text-danger font-weight-bold align-middle" style="font-size: 18px;" id="month-fe">0₫</td>
            </tr>
            <tr>
                <td class="font-weight-bold align-middle text-muted">Lãi suất (Tham khảo)</td>
                <td class="text-center align-middle text-success font-weight-bold">0% - 1.5%</td>
                <td class="text-center align-middle text-warning font-weight-bold">1.2% - 2.0%</td>
            </tr>
            <tr>
                <td class="font-weight-bold align-middle text-muted">Tổng tiền trả góp</td>
                <td class="text-center font-weight-bold align-middle" id="total-home">0₫</td>
                <td class="text-center font-weight-bold align-middle" id="total-fe">0₫</td>
            </tr>
            <tr>
                <td class="font-weight-bold align-middle text-muted">Chênh lệch với mua thẳng</td>
                <td class="text-center align-middle" id="installment-percentage">0₫</td>
                <td class="text-center align-middle" id="diff-fe">0₫</td>
            </tr>
            <tr class="bg-light">
                <td class="font-weight-bold align-middle text-muted">Giấy tờ cần có</td>
                <td class="text-center small align-middle text-dark">CMND/CCCD gắn chip</td>
                <td class="text-center small align-middle text-dark">CMND/CCCD + Bằng lái/Hộ khẩu</td>
            </tr>
        </tbody>
    </table>
</div>

<style>
    /* Làm đẹp thêm cho bảng so sánh */
    .table-installment-compare th, .table-installment-compare td {
        border-color: #eaeaea;
        padding: 12px 15px;
    }
    .table-installment-compare tr:hover {
        background-color: #fcfcfc;
    }
</style>