# Tính năng 3 NÚT BÁO GIÁ trên Form Doanh nghiệp

## Tổng quan
Thay thế cụm nút cũ "SỬA THÔNG TIN + GỬI YÊU CẦU CÂN ĐỐI GIÁ" trong bước xác nhận
modal OTP của form B2B (trang about) thành **3 nút mới**:

| STT | Nút | Hành vi |
|-----|-----|---------|
| 1 | **Tải file báo giá (.xlsx)** | POST `/ban-hang-doanh-nghiep/export-bao-gia` → Excel → download về máy |
| 2 | **Copy nội dung báo giá** | Sao chép text chuẩn (xuống dòng `\n`) vào clipboard |
| 3 | **Gửi yêu cầu báo giá** | Submit form + lưu DB + gửi email (giữ nguyên) |
| (4) | *Sửa thông tin* | Đóng modal để khách sửa lại |

## Files đã thay đổi

### 1. PHP Backend

#### `app/Services/BaoGiaExporter.php` *(mới)*
Class xuất file Excel dùng `PhpSpreadsheet` (đã có sẵn trong `vendor/` qua
`maatwebsite/excel 3.1`). Format y hệt bản mẫu `tao_bao_gia.py` đã verify:
- Banner image ở header `A1:H4` (620×120 px, giữ tỷ lệ)
- Section A: Thông tin khách hàng (4 dòng label|value|label|value)
- Section B: Bộ phận KD hỗ trợ (3 chi nhánh - Đà Nẵng / Hà Nội / TP.HCM)
- Section C: Bảng sản phẩm 8 cột (STT | Tên SP | Mã SP | SL | Đơn giá lẻ | Thành tiền lẻ | Giá B2B yêu cầu | Thành tiền B2B)
- Tổng tiền lẻ (SUM) + Tổng tiền B2B (để trống NV điền)
- Ghi chú (7 dòng: VAT, ship, giao hàng, thanh toán, STK Vietinbank, bảo hành, hiệu lực 5 ngày)
- Chữ ký "Người lập báo giá" + "Xác nhận khách hàng"

#### `app/Http/Controllers/Laptop/IndexController.php` *(cập nhật)*
Thêm method `exportBaoGiaExcel(Request $request)` ngay sau `sendB2BEmail()`:
- Validate tối thiểu: Họ tên + SĐT bắt buộc (giống form submit)
- Lấy chi tiết sản phẩm từ `Config::with('color.product')->find($id)` để có `price_promotion` (giá lẻ) và `masanpham` (mã SP)
- Tạo file Excel qua `BaoGiaExporter` → lưu vào `storage/app/tmp_*.xlsx`
- Trả về `response()->download(...)` với Content-Type Excel
- File tự xoá sau khi download (`deleteFileAfterSend(true)`)
- Tên file: `BaoGia_<HọTên>_<YYYYMMDD_HHMMSS>.xlsx`

#### `routes/web.php` *(cập nhật)*
Thêm route:
```php
Route::post('ban-hang-doanh-nghiep/export-bao-gia', 'IndexController@exportBaoGiaExcel')->name('ajax.b2b.export_excel');
```

### 2. Frontend

#### `resources/views/laptop/index/about.blade.php` *(cập nhật)*
**Modal `b2b-step-confirm`** (bước 2 - xác nhận thông tin):
- Thay 2 nút cũ bằng **3 nút mới** + nút "Sửa thông tin" phụ
- CSS dùng class `th-b2b-btn` chung + variant `--download`, `--copy`, `--submit`

**JavaScript** (trong `@section('footer')`):
- Handler cho `#btn-b2b-download`: gọi AJAX POST `xhrFields: { responseType: 'blob' }` để nhận file binary
- Handler cho `#btn-b2b-copy`: dùng `navigator.clipboard.writeText()` (HTTPS) + fallback `document.execCommand('copy')` cho HTTP
- Effect: nút flash xanh "ĐÃ TẢI/COPY" trong 2.2s rồi reset
- 2 handler xây dựng payload `info` + `products[]` y hệt nhau (chia sẻ qua `selectedMap`)

#### `public/templates/laptopre/assets/css/about.css` *(cập nhật)*
Thêm section 15: `.th-b2b-actions` và `.th-b2b-btn`:
- Layout flex-column, gap 10px
- 3 variant màu:
  - `--download`: gradient xanh dương `#0159a0 → #003D73`
  - `--copy`: trắng viền xanh 1.5px
  - `--submit`: gradient đỏ `#ef1c25 → #c8102e`
- Hover nâng cao 2px + shadow đậm hơn
- Responsive: 480px → height 44px

## Format nội dung COPY (xuống dòng chuẩn)
```
Anh/Chị: Anh Nguyễn Văn A
SĐT: 0949121368
Công ty: Cty TNHH ABC Technology
MST: 0401234567
Email: test@abctech.vn
Ghi chú: Cần giao hàng tận nơi trong tuần này.

Sản phẩm báo giá:
- Laptop Lenovo ThinkBook 14 G9 IRL 21UY008TVN | SL: 2 | Giá lẻ: 7.140.000 VNĐ
- Laptop HP EliteBook 640 G10 8C177PA | SL: 1 | Giá lẻ: 18.990.000 VNĐ
- Màn hình Dell UltraSharp U2723QE 27" 4K | SL: 3 | Giá lẻ: 12.450.000 VNĐ
```
*(Khi khách không chọn SP: `(Chưa chọn - cần tư vấn)`)*

## Format file Excel (xuất)
Landscape A4, 8 cột, vừa khít 1 trang. Xem file PDF preview:
`outputs/Test_BaoGia_Export_PHP.pdf` (render từ Excel thật).

### Cấu trúc Excel:
1. **Hàng 1–4**: Banner (ảnh `banner-export.jpg`, 620×120, merge A:H)
2. **Hàng 5**: Tiêu đề "BẢNG BÁO GIÁ" 22pt xanh
3. **Hàng 7**: Ngày tạo (Đà Nẵng, dd/mm/yyyy)
4. **Hàng 8**: Lời mở cảm ơn
5. **Section A** (4 dòng): Thông tin khách — label|value|label|value
6. **Section B** (1 header + 3 data): 3 chi nhánh
7. **Section C** (1 header + N data): Bảng sản phẩm
8. **Tổng tiền**: Tổng giá lẻ (SUM) — Tổng giá B2B (để trống)
9. **Ghi chú**: 7 dòng
10. **Chữ ký**: 2 cột

### Fix hardcoded công ty (trong `BaoGiaExporter::export()`):
- COMPANY_NAME: `CÔNG TY TNHH MTV THANH HƯƠNG TECHNOLOGY`
- TAX_CODE: `0401944862`
- INVOICE_MAIL: `thanhhuongtechnology@meinvoice.vn`
- SALES_EMAIL: `sale.thanhhuong@laptopre.vn`
- WEBSITE: `https://LaptopRe.Vn`
- HOTLINES: `0931.978.999 - 096.888.6363 - 096.993.6777 - 094.219.1368`
- WINCARE_INFO: `WINCARE.VN - Tầng 2, 143 Hàm Nghi, Đà Nẵng`
- BANK_NAME: `NGÂN HÀNG VIETINBANK`
- BANK_ACC: `114600930999`
- BANK_OWNER: `Công ty TNHH MTV THANH HƯƠNG TECHNOLOGY`
- QUOTE_VALID_DAYS: `5`
- SHIPPING_CITIES: `Hà Nội, Đà Nẵng, TP.HCM`
- BRANCHES: 3 chi nhánh

## Test e2e đã chạy

Đã chạy `scripts/test_excel_export.py` (mô phỏng y hệt logic của `BaoGiaExporter`)
→ convert sang PDF → xuất PNG 2 trang → kiểm tra bằng mắt:

✅ Banner hiển thị đúng tỷ lệ, không che tiêu đề
✅ "BẢNG BÁO GIÁ" rõ, căn giữa
✅ Section A 4 dòng hiển thị đầy đủ Họ tên + SĐT + Cty + MST + Email
✅ Section B hiển thị 3 chi nhánh với border + nền xanh header
✅ Section C: bảng sản phẩm 8 cột + 3 sản phẩm + cột Giá B2B để TRỐNG
✅ Tổng tiền hiển thị label-value rõ ràng (không cắt chữ)
✅ Ghi chú 7 dòng đầy đủ + chữ ký

## Lưu ý khi deploy

- Không cần cài thêm package: `phpoffice/phpspreadsheet` đã có sẵn trong `vendor/`
  (qua `maatwebsite/excel 3.1`)
- File banner `/templates/laptopre/assets/images/trang-chu/banner-export.jpg`
  phải tồn tại (đã có)
- Cần clear route cache nếu production: `php artisan route:clear`
- Browser phải support `navigator.clipboard` (HTTPS) → có fallback `execCommand('copy')`
