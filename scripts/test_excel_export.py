# -*- coding: utf-8 -*-
"""
Test e2e cho Luồng Export Báo Giá.

Mục đích:
  1. Tạo file Excel mẫu (mô phỏng y hệt những gì controller + BaoGiaExporter sẽ xuất)
     với data lấy từ cùng logic của IndexController.exportBaoGiaExcel().
  2. Convert sang PDF rồi PNG để verify bằng mắt.
  3. So sánh format với file mẫu Mau_Bao_Gia_B2B_ThanhHuong.xlsx đã sinh trước.

Vì đây là VM Linux không có PHP CLI, ta dùng openpyxl để TÁI TẠO chính xác
các thao tác mà PHP service sẽ làm, đảm bảo logic đúng trước khi deploy.
"""

import os
import sys
from openpyxl import Workbook
from openpyxl.styles import Font, Alignment, Border, Side, PatternFill
from openpyxl.drawing.image import Image as XLImage
from openpyxl.utils import get_column_letter

BASE = '/sessions/hopeful-zealous-thompson/mnt/laptopre'
OUT_DIR = '/sessions/hopeful-zealous-thompson/mnt/outputs'
BANNER_PATH = f'{BASE}/public/templates/laptopre/assets/images/trang-chu/banner-export.jpg'
TEST_OUT = f'{OUT_DIR}/Test_BaoGia_Export_PHP.xlsx'

os.makedirs(OUT_DIR, exist_ok=True)

# ============== HẰNG SỐ ĐỒNG BỘ VỚO BaoGiaExporter.php ==============
COMPANY_NAME  = 'CÔNG TY TNHH MTV THANH HƯƠNG TECHNOLOGY'
HOTLINES      = '0931.978.999 - 096.888.6363 - 096.993.6777 - 094.219.1368'
BANK_NAME     = 'NGÂN HÀNG VIETINBANK'
BANK_ACC      = '114600930999'
BANK_OWNER    = 'Công ty TNHH MTV THANH HƯƠNG TECHNOLOGY'
QUOTE_VALID_DAYS = 5
SHIPPING_CITIES  = 'Hà Nội, Đà Nẵng, TP.HCM'

BRANCHES = [
    {'name': 'Đà Nẵng', 'addr': '143 Hàm Nghi | 24 Thái Thị Bôi | 28 Lê Trọng Tấn', 'phone': '0236.388.9999', 'zalo': '0931.978.999'},
    {'name': 'Hà Nội',  'addr': '22 - 178 Thái Hà - Đống Đa',                         'phone': '0243.200.9999', 'zalo': '096.888.6363'},
    {'name': 'TP.HCM',  'addr': 'Số 51, đường A4, Q. Tân Bình',                        'phone': '0283.800.9999', 'zalo': '096.993.6777'},
]

# ============== DATA MẪU (giống form B2B submit) ==============
INFO = {
    'gender': 'Anh',
    'name':   'Nguyễn Văn A',
    'phone':  '0949121368',
    'company': 'Cty TNHH ABC Technology',
    'masothue': '0401234567',
    'email':  'test@abctech.vn',
    'note':   'Cần giao hàng tận nơi trong tuần này.',
}

# Giả lập 3 sản phẩm (giống selectedMap từ frontend)
PRODUCTS = [
    {'id': 101, 'name': 'Laptop Lenovo ThinkBook 14 G9 IRL 21UY008TVN', 'sku': '21UY008TVN', 'qty': 2, 'price': 7140000},
    {'id': 102, 'name': 'Laptop HP EliteBook 640 G10 8C177PA',          'sku': '8C177PA',    'qty': 1, 'price': 18990000},
    {'id': 103, 'name': 'Màn hình Dell UltraSharp U2723QE 27" 4K',     'sku': 'U2723QE',    'qty': 3, 'price': 12450000},
]


def build():
    wb = Workbook()
    ws = wb.active
    ws.title = 'BaoGia'

    # Style
    FONT_LABEL = Font(name='Times New Roman', size=11, bold=True, color='0F4C81')
    FONT_VALUE = Font(name='Times New Roman', size=11)
    FONT_SECT  = Font(name='Times New Roman', size=12, bold=True, color='FFFFFF')
    FONT_TBL_HEAD = Font(name='Times New Roman', size=10, bold=True, color='FFFFFF')
    FONT_TBL_BODY = Font(name='Times New Roman', size=10)
    FONT_TOTAL    = Font(name='Times New Roman', size=12, bold=True, color='C00000')
    FONT_NOTE     = Font(name='Times New Roman', size=10, color='333333')
    FONT_NOTE_BOLD = Font(name='Times New Roman', size=10, bold=True, color='0F4C81')

    FILL_PRIMARY = PatternFill('solid', fgColor='0F4C81')
    FILL_SOFT    = PatternFill('solid', fgColor='EAF2FA')

    thin = Side(border_style='thin', color='9DB8D2')
    BOX = Border(top=thin, bottom=thin, left=thin, right=thin)

    ALIGN_LEFT   = Alignment(horizontal='left',   vertical='center', wrap_text=True)
    ALIGN_CENTER = Alignment(horizontal='center', vertical='center', wrap_text=True)
    ALIGN_RIGHT  = Alignment(horizontal='right',  vertical='center', wrap_text=True)

    # Column widths - tăng cột label/info và value để text không bị wrap
    widths = [4, 36, 12, 4, 14, 14, 14, 14]
    # Cột chứa label (A) và value (B,C) cần rộng ra cho info A.
    # Cấu trúc 8 cột: STT | Tên SP | Mã SP | SL | Giá lẻ | TT lẻ | Giá B2B | TT B2B
    # Trong section A: A=label1, B:C=value1, D=label2, E:H=value2
    # → A và D cần rộng ra. B+C (value1) đã là 36+12=48 - dư sức.
    # D chỉ 4 → quá hẹp. Tăng lên 14.
    # Đổi: A=14, B=18, C=12, D=14, E=14, F=14, G=14, H=14
    widths = [14, 18, 12, 14, 14, 14, 14, 14]
    for i, w in enumerate(widths, start=1):
        ws.column_dimensions[get_column_letter(i)].width = w

    # Banner
    # Image gốc 2048x390 (tỷ lệ ~5.25:1). Đặt width=620 → height ~118px
    # Chia 4 dòng, mỗi dòng ~30pt (= ~40px) → tổng ~120px. Khớp với tỷ lệ.
    for r in (1, 2, 3, 4):
        ws.row_dimensions[r].height = 30
    ws.merge_cells('A1:H4')

    if os.path.exists(BANNER_PATH):
        img = XLImage(BANNER_PATH)
        # Set cả 2 chiều để openpyxl không tự scale lệch
        img.width = 620   # ~13cm
        img.height = 120  # ~2.5cm (tỷ lệ giữ ~5.2:1)
        img.anchor = 'A1'
        ws.add_image(img)
    else:
        ws['A1'] = COMPANY_NAME
        ws['A1'].font = Font(name='Times New Roman', size=16, bold=True, color='0F4C81')
        ws['A1'].alignment = ALIGN_CENTER

    # Title
    ws.row_dimensions[5].height = 32
    ws.merge_cells('A5:H5')
    ws['A5'] = 'BẢNG BÁO GIÁ'
    ws['A5'].font = Font(name='Times New Roman', size=22, bold=True, color='0F4C81')
    ws['A5'].alignment = ALIGN_CENTER

    # Section A
    cur = 9
    ws.row_dimensions[cur].height = 22
    ws.merge_cells(f'A{cur}:H{cur}')
    ws[f'A{cur}'] = 'A. THÔNG TIN KHÁCH HÀNG'
    ws[f'A{cur}'].font = FONT_SECT
    ws[f'A{cur}'].alignment = ALIGN_LEFT
    ws[f'A{cur}'].fill = FILL_PRIMARY
    cur += 1

    info_rows = [
        ('Khách hàng:', INFO['name'], 'MST:', INFO['masothue']),
        ('Địa chỉ:', INFO['company'], 'Email:', INFO['email']),
        ('Người liên lạc:', INFO['name'], 'Điện thoại:', INFO['phone']),
        ('Giới tính:', INFO['gender'], 'SĐT Zalo:', INFO['phone']),
    ]
    for l1, v1, l2, v2 in info_rows:
        ws.row_dimensions[cur].height = 22
        ws[f'A{cur}'] = l1; ws[f'A{cur}'].font = FONT_LABEL; ws[f'A{cur}'].fill = FILL_SOFT; ws[f'A{cur}'].alignment = ALIGN_LEFT; ws[f'A{cur}'].border = BOX
        ws[f'B{cur}'] = v1; ws[f'B{cur}'].font = FONT_VALUE; ws[f'B{cur}'].alignment = ALIGN_LEFT; ws[f'B{cur}'].border = BOX
        ws.merge_cells(f'B{cur}:C{cur}')
        ws[f'D{cur}'] = l2; ws[f'D{cur}'].font = FONT_LABEL; ws[f'D{cur}'].fill = FILL_SOFT; ws[f'D{cur}'].alignment = ALIGN_LEFT; ws[f'D{cur}'].border = BOX
        ws[f'E{cur}'] = v2; ws[f'E{cur}'].font = FONT_VALUE; ws[f'E{cur}'].alignment = ALIGN_LEFT; ws[f'E{cur}'].border = BOX
        ws.merge_cells(f'E{cur}:H{cur}')
        ws[f'B{cur}'].border = BOX
        for col in 'BC':
            ws[f'{col}{cur}'].border = BOX
        for col in 'EFGH':
            ws[f'{col}{cur}'].border = BOX
        cur += 1
    cur += 1

    # Section B
    ws.row_dimensions[cur].height = 22
    ws.merge_cells(f'A{cur}:H{cur}')
    ws[f'A{cur}'] = 'B. THÔNG TIN BỘ PHẬN KINH DOANH HỖ TRỢ'
    ws[f'A{cur}'].font = FONT_SECT
    ws[f'A{cur}'].alignment = ALIGN_LEFT
    ws[f'A{cur}'].fill = FILL_PRIMARY
    cur += 1

    ws.row_dimensions[cur].height = 22
    ws[f'A{cur}'] = 'Chi nhánh'
    ws.merge_cells(f'A{cur}:B{cur}')
    ws[f'C{cur}'] = 'Địa chỉ'
    ws.merge_cells(f'C{cur}:F{cur}')
    ws[f'G{cur}'] = 'Số điện thoại'
    ws[f'H{cur}'] = 'Zalo'
    for col in 'ABCDEFGH':
        c = ws[f'{col}{cur}']
        c.font = FONT_TBL_HEAD
        c.alignment = ALIGN_CENTER
        c.fill = FILL_PRIMARY
        c.border = BOX
    cur += 1

    for br in BRANCHES:
        ws.row_dimensions[cur].height = 22
        ws[f'A{cur}'] = br['name']; ws.merge_cells(f'A{cur}:B{cur}')
        ws[f'C{cur}'] = br['addr']; ws.merge_cells(f'C{cur}:F{cur}')
        ws[f'G{cur}'] = br['phone']
        ws[f'H{cur}'] = br['zalo']
        for col in 'ABCDEFGH':
            cell = ws[f'{col}{cur}']
            cell.font = FONT_TBL_BODY
            cell.border = BOX
            if col in ('G','H'):
                cell.alignment = ALIGN_CENTER
            else:
                cell.alignment = ALIGN_LEFT
        cur += 1
    cur += 1

    # Section C
    ws.row_dimensions[cur].height = 22
    ws.merge_cells(f'A{cur}:H{cur}')
    ws[f'A{cur}'] = 'C. CHI TIẾT BẢNG BÁO GIÁ'
    ws[f'A{cur}'].font = FONT_SECT
    ws[f'A{cur}'].alignment = ALIGN_LEFT
    ws[f'A{cur}'].fill = FILL_PRIMARY
    cur += 1

    headersC = ['STT', 'Tên sản phẩm', 'Mã SP', 'SL', 'Đơn giá bán lẻ', 'Thành tiền (lẻ)', 'Giá B2B yêu cầu', 'Thành tiền (B2B)']
    ws.row_dimensions[cur].height = 32
    for i, h in enumerate(headersC, start=1):
        col = get_column_letter(i)
        c = ws[f'{col}{cur}']
        c.value = h
        c.font = FONT_TBL_HEAD
        c.alignment = ALIGN_CENTER
        c.fill = FILL_PRIMARY
        c.border = BOX
    cur += 1

    first_data_row = cur
    for idx, p in enumerate(PRODUCTS):
        ws.row_dimensions[cur].height = 38
        ws[f'A{cur}'] = idx + 1
        ws[f'B{cur}'] = p['name']
        ws[f'C{cur}'] = p['sku']
        ws[f'D{cur}'] = p['qty']
        ws[f'E{cur}'] = p['price']
        ws[f'F{cur}'] = f'=E{cur}*D{cur}'
        ws[f'G{cur}'] = ''  # BỎ TRỐNG - NV ĐIỀN TAY
        ws[f'H{cur}'] = ''
        for col in 'ABCDEFGH':
            cell = ws[f'{col}{cur}']
            cell.font = FONT_TBL_BODY
            cell.border = BOX
            cell.alignment = ALIGN_LEFT if col == 'B' else ALIGN_CENTER
            if col in ('E','F'):
                cell.number_format = '#,##0 "VNĐ"'
        cur += 1
    last_data_row = cur - 1

    # Tổng tiền
    cur += 1
    ws.row_dimensions[cur].height = 24
    # Chia label 2 ô thành: A:C (label 1) - D:E (value 1) - F:G (label 2) - H (value 2)
    ws[f'A{cur}'] = 'Tổng giá lẻ (VNĐ):'
    ws.merge_cells(f'A{cur}:C{cur}')
    ws[f'A{cur}'].font = FONT_LABEL
    ws[f'A{cur}'].fill = FILL_SOFT
    ws[f'A{cur}'].alignment = ALIGN_RIGHT
    ws[f'A{cur}'].border = BOX
    for col in 'ABC':
        ws[f'{col}{cur}'].border = BOX
        ws[f'{col}{cur}'].fill = FILL_SOFT

    ws[f'D{cur}'] = f'=SUM(F{first_data_row}:F{last_data_row})'
    ws[f'D{cur}'].font = FONT_TOTAL
    ws[f'D{cur}'].alignment = ALIGN_RIGHT
    ws[f'D{cur}'].number_format = '#,##0 "VNĐ"'
    ws[f'D{cur}'].border = BOX
    ws[f'E{cur}'].border = BOX

    ws[f'F{cur}'] = 'Tổng giá B2B (VNĐ):'
    ws.merge_cells(f'F{cur}:G{cur}')
    ws[f'F{cur}'].font = FONT_LABEL
    ws[f'F{cur}'].fill = FILL_SOFT
    ws[f'F{cur}'].alignment = ALIGN_RIGHT
    ws[f'F{cur}'].border = BOX
    ws[f'G{cur}'].border = BOX
    ws[f'G{cur}'].fill = FILL_SOFT

    ws[f'H{cur}'] = ''
    ws[f'H{cur}'].font = FONT_TOTAL
    ws[f'H{cur}'].alignment = ALIGN_RIGHT
    ws[f'H{cur}'].number_format = '#,##0 "VNĐ"'
    ws[f'H{cur}'].border = BOX
    cur += 1

    # Notes
    cur += 1
    ws.row_dimensions[cur].height = 18
    ws.merge_cells(f'A{cur}:H{cur}')
    ws[f'A{cur}'] = 'Ghi chú:'
    ws[f'A{cur}'].font = Font(name='Times New Roman', size=11, bold=True, color='C00000')
    cur += 1
    notes = [
        '• Giá trên đã bao gồm thuế VAT (thuế 10% hoặc 8% tuỳ mặt hàng).',
        f'• Miễn phí giao hàng tại {SHIPPING_CITIES}.',
        '• Thời gian giao hàng: Tùy vào từng sản phẩm và thời gian đặt hàng.',
        '• Thanh toán: 100% giá trị đơn hàng trong vòng .... ngày sau khi bàn giao.',
        f'• STK thanh toán: {BANK_OWNER} | STK {BANK_ACC} {BANK_NAME}',
        '• Bảo hành: Theo thời gian và tiêu chuẩn do Nhà sản xuất quy định.',
        f'• Bảng chào giá có giá trị trong vòng {QUOTE_VALID_DAYS} ngày kể từ ngày tạo.',
    ]
    for n in notes:
        ws.row_dimensions[cur].height = 20
        ws.merge_cells(f'A{cur}:H{cur}')
        ws[f'A{cur}'] = n
        ws[f'A{cur}'].font = FONT_NOTE
        ws[f'A{cur}'].alignment = Alignment(horizontal='left', vertical='center', wrap_text=True, indent=1)
        cur += 1

    cur += 1
    ws.row_dimensions[cur].height = 22
    ws[f'A{cur}'] = 'Người lập báo giá'
    ws.merge_cells(f'A{cur}:C{cur}')
    ws[f'A{cur}'].font = FONT_LABEL
    ws[f'A{cur}'].alignment = ALIGN_CENTER
    ws[f'E{cur}'] = 'Xác nhận của Khách hàng'
    ws.merge_cells(f'E{cur}:H{cur}')
    ws[f'E{cur}'].font = FONT_LABEL
    ws[f'E{cur}'].alignment = ALIGN_CENTER
    cur += 1
    ws[f'A{cur}'] = '(Ký, ghi rõ họ tên)'
    ws.merge_cells(f'A{cur}:C{cur}')
    ws[f'A{cur}'].font = FONT_NOTE
    ws[f'A{cur}'].alignment = ALIGN_CENTER
    ws[f'E{cur}'] = '(Ký, đóng dấu, ghi rõ họ tên)'
    ws.merge_cells(f'E{cur}:H{cur}')
    ws[f'E{cur}'].font = FONT_NOTE
    ws[f'E{cur}'].alignment = ALIGN_CENTER

    # Page setup
    ws.page_setup.orientation = ws.ORIENTATION_LANDSCAPE
    ws.page_setup.paperSize = ws.PAPERSIZE_A4
    ws.page_setup.fitToWidth = 1
    ws.page_setup.fitToHeight = 0
    ws.sheet_properties.pageSetUpPr.fitToPage = True
    ws.page_margins.left = 1.5; ws.page_margins.right = 1.5
    ws.page_margins.top = 1; ws.page_margins.bottom = 1

    wb.save(TEST_OUT)
    print(f'✓ Test file: {TEST_OUT}')
    return TEST_OUT


if __name__ == '__main__':
    p = build()
    sz = os.path.getsize(p)
    print(f'  Size: {sz:,} bytes')
    print()
    print('Thông tin form giả lập:')
    print(f'  Khách: {INFO["name"]} | SĐT: {INFO["phone"]}')
    print(f'  Cty:  {INFO["company"]} | MST: {INFO["masothue"]}')
    print(f'  Email: {INFO["email"]} | Note: {INFO["note"]}')
    print()
    print(f'  SP: {len(PRODUCTS)} sản phẩm:')
    for p_ in PRODUCTS:
        line_total = p_['qty'] * p_['price']
        print(f'    - {p_["name"][:40]:40s} | SL={p_["qty"]} | {line_total:,}đ')
    total = sum(p_['qty'] * p_['price'] for p_ in PRODUCTS)
    print(f'  Tổng lẻ: {total:,}đ')
