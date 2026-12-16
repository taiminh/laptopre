# -*- coding: utf-8 -*-
"""
Tạo file báo giá mẫu (Word + Excel) cho Thanh Hương Technology.
- Vùng fix cứng: Logo, header công ty, thông tin ngân hàng, hotline, ghi chú, thời hạn.
- Vùng động:    Thông tin KH (A), thông tin KD (B), bảng sản phẩm.
"""

import os
from copy import deepcopy
from docx import Document
from docx.shared import Pt, Cm, RGBColor, Mm, Inches
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_ALIGN_VERTICAL, WD_TABLE_ALIGNMENT
from docx.oxml.ns import qn
from docx.oxml import OxmlElement

# ================== ĐƯỜNG DẪN ==================
BASE = '/sessions/hopeful-zealous-thompson/mnt/laptopre'
OUT_DIR = '/sessions/hopeful-zealous-thompson/mnt/outputs'
LOGO_PATH = f'{BASE}/public/templates/laptop/anh/logo-thanh-huong-xanh-new.png'
BANNER_PATH = f'{BASE}/public/templates/laptopre/assets/images/trang-chu/banner-export.jpg'
WORD_OUT = f'{OUT_DIR}/Mau_Bao_Gia_B2B_ThanhHuong.docx'
EXCEL_OUT = f'{OUT_DIR}/Mau_Bao_Gia_B2B_ThanhHuong.xlsx'

os.makedirs(OUT_DIR, exist_ok=True)

# ================== HẰNG SỐ ==================
COMPANY_NAME = 'CÔNG TY TNHH MTV THANH HƯƠNG TECHNOLOGY'
COMPANY_TAG  = 'THÀNH HƯƠNG TECHNOLOGY'
TAX_CODE     = '0401944862'
INVOICE_MAIL = 'thanhhuongtechnology@meinvoice.vn'
SALES_EMAIL  = 'sale.thanhhuong@laptopre.vn'
WEBSITE      = 'https://LaptopRe.Vn'
HOTLINES     = '0931.978.999 - 096.888.6363 - 096.993.6777 - 094.219.1368'
WINCARE_INFO = 'WINCARE.VN - Tầng 2, 143 Hàm Nghi, Đà Nẵng'
BANK_NAME    = 'NGÂN HÀNG VIETINBANK'
BANK_ACC     = '114600930999'
BANK_OWNER   = 'Công ty TNHH MTV THANH HƯƠNG TECHNOLOGY'
QUOTE_VALID_DAYS = 5
SHIPPING_CITIES  = 'Hà Nội, Đà Nẵng, TP.HCM'

BRANCHES = [
    {'name': 'Đà Nẵng', 'addr': '143 Hàm Nghi | 24 Thái Thị Bôi | 28 Lê Trọng Tấn', 'phone': '0236.388.9999', 'zalo': '0931.978.999'},
    {'name': 'Hà Nội',  'addr': '22 - 178 Thái Hà - Đống Đa',                         'phone': '0243.200.9999', 'zalo': '096.888.6363'},
    {'name': 'TP.HCM',  'addr': 'Số 51, đường A4, Q. Tân Bình',                        'phone': '0283.800.9999', 'zalo': '096.993.6777'},
]

# ================== HELPER ==================
def fmt_money(v):
    # Dùng "VNĐ" thay "₫" để hiển thị đẹp trên mọi font (đặc biệt là TNR)
    return f'{int(v):,}'.replace(',', '.') + ' VNĐ'

def set_cell_border(cell, **kwargs):
    """kwargs: top, left, bottom, right -> dict(sz, val, color)"""
    tc = cell._tc
    tcPr = tc.get_or_add_tcPr()
    tcBorders = tcPr.find(qn('w:tcBorders'))
    if tcBorders is None:
        tcBorders = OxmlElement('w:tcBorders')
        tcPr.append(tcBorders)
    for edge in ('top', 'left', 'bottom', 'right'):
        if edge in kwargs:
            spec = kwargs[edge]
            tag = qn(f'w:{edge}')
            el = tcBorders.find(tag)
            if el is None:
                el = OxmlElement(f'w:{edge}')
                tcBorders.append(el)
            el.set(qn('w:val'), spec.get('val', 'single'))
            el.set(qn('w:sz'),  str(spec.get('sz', 4)))
            el.set(qn('w:color'), spec.get('color', '000000'))

def shade_cell(cell, color):
    tcPr = cell._tc.get_or_add_tcPr()
    shd = OxmlElement('w:shd')
    shd.set(qn('w:val'), 'clear')
    shd.set(qn('w:color'), 'auto')
    shd.set(qn('w:fill'), color)
    tcPr.append(shd)

def set_table_borders(table, color='000000', sz=4):
    tbl = table._tbl
    tblPr = tbl.find(qn('w:tblPr'))
    tblBorders = OxmlElement('w:tblBorders')
    for edge in ('top', 'left', 'bottom', 'right', 'insideH', 'insideV'):
        el = OxmlElement(f'w:{edge}')
        el.set(qn('w:val'), 'single')
        el.set(qn('w:sz'),  str(sz))
        el.set(qn('w:space'), '0')
        el.set(qn('w:color'), color)
        tblBorders.append(el)
    tblPr.append(tblBorders)

def set_run_font(run, name='Times New Roman', size=12, bold=False, italic=False, color=None):
    run.font.name = name
    rPr = run._element.get_or_add_rPr()
    rFonts = rPr.find(qn('w:rFonts'))
    if rFonts is None:
        rFonts = OxmlElement('w:rFonts')
        rPr.append(rFonts)
    rFonts.set(qn('w:eastAsia'), name)
    rFonts.set(qn('w:ascii'),    name)
    rFonts.set(qn('w:hAnsi'),    name)
    run.font.size = Pt(size)
    run.bold   = bold
    run.italic = italic
    if color:
        run.font.color.rgb = RGBColor.from_string(color)

def add_paragraph_text(parent_cell_or_doc, text='', size=12, bold=False, italic=False,
                       align=None, color=None, font='Times New Roman'):
    """Thêm 1 paragraph vào container (cell hoặc doc body)."""
    p = parent_cell_or_doc.add_paragraph()
    if align is not None:
        p.alignment = align
    if text:
        run = p.add_run(text)
        set_run_font(run, name=font, size=size, bold=bold, italic=italic, color=color)
    return p

# ============================================================
#  PHẦN 1 — TẠO FILE WORD
# ============================================================
def tao_bao_gia_word():
    doc = Document()

    # Page setup
    for section in doc.sections:
        section.top_margin    = Cm(1.5)
        section.bottom_margin = Cm(1.5)
        section.left_margin   = Cm(2)
        section.right_margin  = Cm(2)

    # ----- HEADER: Logo + Tên công ty -----
    # ----- HEADER: Banner image (logo + địa chỉ 3 chi nhánh) -----
    # Banner trong 1 paragraph riêng, canh giữa, width vừa khổ A4
    banner_p = doc.add_paragraph()
    banner_p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    banner_p.paragraph_format.space_after = Pt(6)
    if os.path.exists(BANNER_PATH):
        banner_run = banner_p.add_run()
        banner_run.add_picture(BANNER_PATH, width=Cm(13))

    # Dòng thông tin công ty (in đậm) ngay sau banner
    info_p = doc.add_paragraph()
    info_p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    info_p.paragraph_format.space_after = Pt(2)
    r = info_p.add_run(f'{COMPANY_NAME}  |  MST: {TAX_CODE}')
    set_run_font(r, size=11, bold=True, color='0F4C81')

    info_p2 = doc.add_paragraph()
    info_p2.alignment = WD_ALIGN_PARAGRAPH.CENTER
    info_p2.paragraph_format.space_after = Pt(6)
    r = info_p2.add_run(f'Hotline: {HOTLINES}  |  Email: {SALES_EMAIL}  |  Website: {WEBSITE}')
    set_run_font(r, size=10, italic=True, color='555555')

    info_p3 = doc.add_paragraph()
    info_p3.alignment = WD_ALIGN_PARAGRAPH.CENTER
    info_p3.paragraph_format.space_after = Pt(6)
    r = info_p3.add_run(f'Bảo hành & Giải pháp: {WINCARE_INFO}')
    set_run_font(r, size=10, italic=True, color='555555')

    # Khoảng cách
    doc.add_paragraph()

    # ----- TIÊU ĐỀ -----
    title = doc.add_paragraph()
    title.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r = title.add_run('BẢNG BÁO GIÁ')
    set_run_font(r, size=22, bold=True, color='0F4C81')

    sub = doc.add_paragraph()
    sub.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r = sub.add_run('Yêu cầu báo giá theo yêu cầu khách hàng doanh nghiệp')
    set_run_font(r, size=12, italic=True, color='555555')

    # Ngày tạo
    from datetime import datetime
    today = datetime.now()
    date_p = doc.add_paragraph()
    date_p.alignment = WD_ALIGN_PARAGRAPH.RIGHT
    r = date_p.add_run(f'Đà Nẵng, ngày {today.day:02d} tháng {today.month:02d} năm {today.year}')
    set_run_font(r, size=11, italic=True)

    # ----- LỜI MỞ -----
    intro = doc.add_paragraph()
    r = intro.add_run(
        'Xin trân trọng cảm ơn Quý Công ty đã quan tâm đến sản phẩm, dịch vụ của '
    )
    set_run_font(r, size=11)
    r = intro.add_run(COMPANY_NAME)
    set_run_font(r, size=11, bold=True, color='0F4C81')
    r = intro.add_run(
        '. Quý khách vui lòng sử dụng các phương thức liên hệ dưới đây để được báo giá riêng cho doanh nghiệp mình.'
    )
    set_run_font(r, size=11)
    intro.paragraph_format.space_after = Pt(8)

    # ----- MỤC A: THÔNG TIN KHÁCH HÀNG -----
    a_head = doc.add_paragraph()
    r = a_head.add_run('A. THÔNG TIN KHÁCH HÀNG')
    set_run_font(r, size=13, bold=True, color='FFFFFF')
    a_head.paragraph_format.space_before = Pt(6)
    a_head.paragraph_format.space_after = Pt(0)

    # Tiêu đề A nền xanh (giả lập bằng border)
    pPr = a_head._element.get_or_add_pPr()
    shd = OxmlElement('w:shd')
    shd.set(qn('w:val'), 'clear')
    shd.set(qn('w:color'), 'auto')
    shd.set(qn('w:fill'), '0F4C81')
    pPr.append(shd)

    # Bảng A: 4 dòng (label + value + label + value)
    tbl_a = doc.add_table(rows=4, cols=4)
    tbl_a.autofit = False
    tbl_a.alignment = WD_TABLE_ALIGNMENT.CENTER
    widths_a = [Cm(3.5), Cm(5.8), Cm(2.5), Cm(5.2)]
    for i, w in enumerate(widths_a):
        tbl_a.columns[i].width = w

    rows_a = [
        ('Khách hàng:',          '',  'MST:',           ''),
        ('Địa chỉ:',             '',  'Email:',         ''),
        ('Người liên lạc:',      '',  'Điện thoại:',    ''),
        ('Bộ phận / Phòng ban:', '',  'Chức danh:',     ''),
    ]
    for ri, (l1, v1, l2, v2) in enumerate(rows_a):
        cells = tbl_a.rows[ri].cells
        # Label 1
        cells[0].width = widths_a[0]
        cells[0].text = ''
        add_paragraph_text(cells[0], l1, size=11, bold=True, color='0F4C81')
        shade_cell(cells[0], 'EAF2FA')
        # Value 1
        cells[1].width = widths_a[1]
        cells[1].text = ''
        add_paragraph_text(cells[1], v1, size=11)
        # Label 2
        cells[2].width = widths_a[2]
        cells[2].text = ''
        add_paragraph_text(cells[2], l2, size=11, bold=True, color='0F4C81')
        shade_cell(cells[2], 'EAF2FA')
        # Value 2
        cells[3].width = widths_a[3]
        cells[3].text = ''
        add_paragraph_text(cells[3], v2, size=11)

    set_table_borders(tbl_a, color='9DB8D2', sz=4)

    # ----- MỤC B: BỘ PHẬN KINH DOANH HỖ TRỢ -----
    doc.add_paragraph()
    b_head = doc.add_paragraph()
    r = b_head.add_run('B. THÔNG TIN BỘ PHẬN KINH DOANH HỖ TRỢ')
    set_run_font(r, size=13, bold=True, color='FFFFFF')
    pPr = b_head._element.get_or_add_pPr()
    shd = OxmlElement('w:shd')
    shd.set(qn('w:val'), 'clear')
    shd.set(qn('w:color'), 'auto')
    shd.set(qn('w:fill'), '0F4C81')
    pPr.append(shd)

    sub_b = doc.add_paragraph()
    sub_b.paragraph_format.space_after = Pt(2)
    r = sub_b.add_run('Liên hệ bộ phận bán hàng doanh nghiệp:')
    set_run_font(r, size=11, bold=True)

    # Bảng B: 4 cột (Chi nhánh, Địa chỉ, SĐT, Zalo) - header + data
    tbl_b = doc.add_table(rows=1 + len(BRANCHES), cols=4)
    tbl_b.autofit = False
    tbl_b.alignment = WD_TABLE_ALIGNMENT.CENTER
    widths_b = [Cm(4), Cm(7), Cm(3), Cm(3)]
    for i, w in enumerate(widths_b):
        tbl_b.columns[i].width = w

    headers_b = ['Chi nhánh', 'Địa chỉ', 'Số điện thoại', 'Zalo']
    for ci, h in enumerate(headers_b):
        c = tbl_b.rows[0].cells[ci]
        c.width = widths_b[ci]
        c.text = ''
        add_paragraph_text(c, h, size=11, bold=True, color='FFFFFF', align=WD_ALIGN_PARAGRAPH.CENTER)
        shade_cell(c, '0F4C81')
        c.vertical_alignment = WD_ALIGN_VERTICAL.CENTER

    for ri, br in enumerate(BRANCHES, start=1):
        vals = [br['name'], br['addr'], br['phone'], br['zalo']]
        for ci, v in enumerate(vals):
            c = tbl_b.rows[ri].cells[ci]
            c.width = widths_b[ci]
            c.text = ''
            add_paragraph_text(c, v, size=10, align=WD_ALIGN_PARAGRAPH.LEFT if ci < 2 else WD_ALIGN_PARAGRAPH.CENTER)
            c.vertical_alignment = WD_ALIGN_VERTICAL.CENTER

    set_table_borders(tbl_b, color='9DB8D2', sz=4)

    # ----- MỤC C: BẢNG BÁO GIÁ -----
    doc.add_paragraph()
    c_head = doc.add_paragraph()
    r = c_head.add_run('C. CHI TIẾT BẢNG BÁO GIÁ')
    set_run_font(r, size=13, bold=True, color='FFFFFF')
    pPr = c_head._element.get_or_add_pPr()
    shd = OxmlElement('w:shd')
    shd.set(qn('w:val'), 'clear')
    shd.set(qn('w:color'), 'auto')
    shd.set(qn('w:fill'), '0F4C81')
    pPr.append(shd)

    # Bảng sản phẩm
    headers = ['STT', 'Tên sản phẩm', 'Mã SP', 'SL',
               'Đơn giá bán lẻ', 'Thành tiền (lẻ)',
               'Giá B2B yêu cầu', 'Thành tiền (B2B)']
    # + 1 dòng mẫu
    sample_row = [
        '1',
        'Laptop Lenovo ThinkBook 14 G9 IRL 21UY008TVN\n(Core i5-13420H / 16GB / 512GB SSD / 14" WUXGA / Win 11)',
        '21UY008TVN',
        '1',
        fmt_money(7140000),
        fmt_money(7140000),
        '________________',
        '________________',
    ]
    # + 5 dòng trống cho NV điền tiếp
    empty_row = ['', '', '', '', '', '', '', '']

    tbl_c = doc.add_table(rows=2 + 5, cols=len(headers))
    tbl_c.autofit = False
    tbl_c.alignment = WD_TABLE_ALIGNMENT.CENTER
    widths_c = [Cm(0.8), Cm(5.5), Cm(2), Cm(0.8),
                Cm(2.5), Cm(2.5), Cm(2.5), Cm(2.5)]
    for i, w in enumerate(widths_c):
        tbl_c.columns[i].width = w

    # Header
    for ci, h in enumerate(headers):
        c = tbl_c.rows[0].cells[ci]
        c.width = widths_c[ci]
        c.text = ''
        # Tiêu đề đa dòng (dùng newline)
        lines = h.split('\n')
        first = True
        for line in lines:
            if first:
                p = c.paragraphs[0]
                first = False
            else:
                p = c.add_paragraph()
            p.alignment = WD_ALIGN_PARAGRAPH.CENTER
            r = p.add_run(line)
            set_run_font(r, size=10, bold=True, color='FFFFFF')
        shade_cell(c, '0F4C81')
        c.vertical_alignment = WD_ALIGN_VERTICAL.CENTER

    # Dòng mẫu
    for ci, v in enumerate(sample_row):
        c = tbl_c.rows[1].cells[ci]
        c.width = widths_c[ci]
        c.text = ''
        for j, line in enumerate(v.split('\n')):
            if j == 0:
                p = c.paragraphs[0]
            else:
                p = c.add_paragraph()
            align = WD_ALIGN_PARAGRAPH.LEFT if ci == 1 else WD_ALIGN_PARAGRAPH.CENTER
            p.alignment = align
            r = p.add_run(line)
            set_run_font(r, size=10, bold=(ci == 1))
        c.vertical_alignment = WD_ALIGN_VERTICAL.CENTER
        shade_cell(c, 'FFF8E0')

    # 5 dòng trống
    for ri in range(2, 7):
        for ci in range(len(headers)):
            c = tbl_c.rows[ri].cells[ci]
            c.width = widths_c[ci]
            c.text = ''
            add_paragraph_text(c, '', size=10)

    set_table_borders(tbl_c, color='000000', sz=6)

    # ----- TỔNG TIỀN -----
    # Bảng 2 dòng 4 cột: Tổng giá lẻ | value | Tổng B2B | value
    total_tbl = doc.add_table(rows=2, cols=4)
    total_tbl.autofit = False
    total_tbl.alignment = WD_TABLE_ALIGNMENT.CENTER
    widths_t = [Cm(5.5), Cm(3.5), Cm(4.5), Cm(3.5)]
    for i, w in enumerate(widths_t):
        total_tbl.columns[i].width = w

    # Dòng 1
    c = total_tbl.rows[0].cells[0]; c.text = ''
    add_paragraph_text(c, 'Tổng giá lẻ gồm VAT (VNĐ):', size=11, bold=True, align=WD_ALIGN_PARAGRAPH.RIGHT, color='0F4C81')
    shade_cell(c, 'EAF2FA')

    c = total_tbl.rows[0].cells[1]; c.text = ''
    add_paragraph_text(c, fmt_money(7140000), size=12, bold=True, align=WD_ALIGN_PARAGRAPH.RIGHT)
    c = total_tbl.rows[0].cells[2]; c.text = ''
    add_paragraph_text(c, 'Tổng giá B2B gồm VAT (VNĐ):', size=11, bold=True, align=WD_ALIGN_PARAGRAPH.RIGHT, color='0F4C81')
    shade_cell(c, 'EAF2FA')
    c = total_tbl.rows[0].cells[3]; c.text = ''
    add_paragraph_text(c, '________________', size=12, bold=True, align=WD_ALIGN_PARAGRAPH.RIGHT)

    # Dòng 2 (trống cho NV điền thêm)
    for ci in range(4):
        c = total_tbl.rows[1].cells[ci]; c.text = ''
        add_paragraph_text(c, '', size=11)
        c.height = Cm(0.7)

    set_table_borders(total_tbl, color='9DB8D2', sz=6)

    # ----- GHI CHÚ -----
    doc.add_paragraph()
    note_head = doc.add_paragraph()
    r = note_head.add_run('Ghi chú:')
    set_run_font(r, size=11, bold=True, color='C00000')
    note_head.paragraph_format.space_after = Pt(2)

    notes = [
        f'• Giá trên đã bao gồm thuế VAT (thuế 10% hoặc 8% tuỳ mặt hàng).',
        f'• Miễn phí giao hàng tại {SHIPPING_CITIES}.',
        '• Thời gian giao hàng: Tùy vào từng sản phẩm và thời gian đặt hàng. Vui lòng xác nhận thời gian đặt hàng trước khi tạo.',
        '• Thanh toán: 100% giá trị đơn hàng trong vòng .... ngày sau khi bàn giao hàng hóa.',
        f'• STK thanh toán: {BANK_OWNER} | STK {BANK_ACC} {BANK_NAME}',
        '• Bảo hành: Theo thời gian và tiêu chuẩn do Nhà sản xuất quy định.',
        f'• Bảng chào giá có giá trị trong vòng {QUOTE_VALID_DAYS} ngày kể từ ngày tạo.',
    ]
    for n in notes:
        p = doc.add_paragraph()
        r = p.add_run(n)
        set_run_font(r, size=10.5, color='333333')
        p.paragraph_format.space_after = Pt(2)
        p.paragraph_format.left_indent = Cm(0.5)

    note_p = doc.add_paragraph()
    note_p.paragraph_format.space_before = Pt(6)
    r = note_p.add_run(
        f'Quý khách vui lòng liên hệ trực tiếp bộ phận kinh doanh phụ trách đơn hàng này để biết thêm chi tiết, '
        f'hoặc gọi Hotline: {HOTLINES}'
    )
    set_run_font(r, size=10.5, italic=True, color='0F4C81')

    # ----- FOOTER: Chữ ký -----
    doc.add_paragraph()
    sig_tbl = doc.add_table(rows=2, cols=2)
    sig_tbl.autofit = False
    sig_tbl.alignment = WD_TABLE_ALIGNMENT.CENTER
    sig_tbl.columns[0].width = Cm(9)
    sig_tbl.columns[1].width = Cm(8)

    c = sig_tbl.rows[0].cells[0]; c.text = ''
    add_paragraph_text(c, 'Người lập báo giá', size=11, bold=True, align=WD_ALIGN_PARAGRAPH.CENTER, color='0F4C81')
    add_paragraph_text(c, '(Ký, ghi rõ họ tên)', size=10, italic=True, align=WD_ALIGN_PARAGRAPH.CENTER)

    c = sig_tbl.rows[0].cells[1]; c.text = ''
    add_paragraph_text(c, 'Xác nhận của Khách hàng', size=11, bold=True, align=WD_ALIGN_PARAGRAPH.CENTER, color='0F4C81')
    add_paragraph_text(c, '(Ký, đóng dấu, ghi rõ họ tên)', size=10, italic=True, align=WD_ALIGN_PARAGRAPH.CENTER)

    # Hàng 2: trống cho chữ ký
    for c in sig_tbl.rows[1].cells:
        c.text = ''
        # thêm chiều cao bằng empty paragraph
        for _ in range(3):
            p = c.add_paragraph()
            p.add_run('')
            set_run_font(p.runs[0], size=11)

    doc.save(WORD_OUT)
    print(f'✓ Word: {WORD_OUT}')


# ============================================================
#  PHẦN 2 — TẠO FILE EXCEL
# ============================================================
def tao_bao_gia_excel():
    from openpyxl import Workbook
    from openpyxl.styles import Font, PatternFill, Alignment, Border, Side
    from openpyxl.utils import get_column_letter
    from openpyxl.drawing.image import Image as XLImage
    from datetime import datetime

    wb = Workbook()
    ws = wb.active
    ws.title = 'BaoGia'

    # ----- Style -----
    FONT_BASE = Font(name='Times New Roman', size=11)
    FONT_TITLE = Font(name='Times New Roman', size=20, bold=True, color='0F4C81')
    FONT_SUB   = Font(name='Times New Roman', size=12, italic=True, color='555555')
    FONT_SECT  = Font(name='Times New Roman', size=12, bold=True, color='FFFFFF')
    FONT_LABEL = Font(name='Times New Roman', size=11, bold=True, color='0F4C81')
    FONT_VALUE = Font(name='Times New Roman', size=11)
    FONT_TBL_HEADER = Font(name='Times New Roman', size=10, bold=True, color='FFFFFF')
    FONT_TBL_BODY   = Font(name='Times New Roman', size=10)
    FONT_TOTAL      = Font(name='Times New Roman', size=12, bold=True, color='C00000')
    FONT_NOTE       = Font(name='Times New Roman', size=10, color='333333')
    FONT_NOTE_BOLD  = Font(name='Times New Roman', size=10, bold=True, color='0F4C81')

    FILL_PRIMARY  = PatternFill('solid', fgColor='0F4C81')
    FILL_SOFT     = PatternFill('solid', fgColor='EAF2FA')
    FILL_SAMPLE   = PatternFill('solid', fgColor='FFF8E0')
    FILL_BORDER   = PatternFill('solid', fgColor='D6E3F0')

    thin = Side(border_style='thin', color='9DB8D2')
    box_border = Border(top=thin, bottom=thin, left=thin, right=thin)

    ALIGN_LEFT   = Alignment(horizontal='left',   vertical='center', wrap_text=True)
    ALIGN_RIGHT  = Alignment(horizontal='right',  vertical='center', wrap_text=True)
    ALIGN_CENTER = Alignment(horizontal='center', vertical='center', wrap_text=True)

    # Column widths
    widths = [4, 36, 12, 4, 14, 14, 14, 14]
    for i, w in enumerate(widths, start=1):
        ws.column_dimensions[get_column_letter(i)].width = w

    # ----- Row 1: Banner image (logo + 3 chi nhánh) -----
    ws.row_dimensions[1].height = 22
    ws.row_dimensions[2].height = 22
    ws.row_dimensions[3].height = 22
    ws.row_dimensions[4].height = 22
    ws.merge_cells('A1:H4')

    if os.path.exists(BANNER_PATH):
        img = XLImage(BANNER_PATH)
        img.width = 620
        img.anchor = 'A1'
        ws.add_image(img)

    # ----- Row 5-6: Tiêu đề -----
    ws.row_dimensions[5].height = 32
    ws.merge_cells('A5:H5')
    ws['A5'] = 'BẢNG BÁO GIÁ'
    ws['A5'].font = Font(name='Times New Roman', size=22, bold=True, color='0F4C81')
    ws['A5'].alignment = ALIGN_CENTER

    ws.row_dimensions[6].height = 18
    ws.merge_cells('A6:H6')
    ws['A6'] = 'Yêu cầu báo giá theo yêu cầu khách hàng doanh nghiệp'
    ws['A6'].font = FONT_SUB
    ws['A6'].alignment = ALIGN_CENTER

    today = datetime.now()
    ws.row_dimensions[7].height = 18
    ws.merge_cells('A7:H7')
    ws['A7'] = f'Đà Nẵng, ngày {today.day:02d} tháng {today.month:02d} năm {today.year}'
    ws['A7'].font = FONT_SUB
    ws['A7'].alignment = ALIGN_RIGHT

    # ----- Lời mở -----
    ws.row_dimensions[8].height = 36
    ws.merge_cells('A8:H8')
    ws['A8'] = (f'Xin trân trọng cảm ơn Quý Công ty đã quan tâm đến sản phẩm, dịch vụ của '
                f'{COMPANY_NAME}. Quý khách vui lòng sử dụng các phương thức liên hệ dưới đây để được báo giá riêng cho doanh nghiệp mình.')
    ws['A8'].font = FONT_VALUE
    ws['A8'].alignment = ALIGN_LEFT

    # ----- MỤC A -----
    cur = 9
    ws.row_dimensions[cur].height = 22
    ws.merge_cells(f'A{cur}:H{cur}')
    ws[f'A{cur}'] = 'A. THÔNG TIN KHÁCH HÀNG'
    ws[f'A{cur}'].font = FONT_SECT
    ws[f'A{cur}'].alignment = ALIGN_LEFT
    ws[f'A{cur}'].fill = FILL_PRIMARY
    cur += 1

    # Bảng A: 4 dòng 4 cột (label, value, label, value)
    a_data = [
        ('Khách hàng:', '', 'MST:', ''),
        ('Địa chỉ:', '', 'Email:', ''),
        ('Người liên lạc:', '', 'Điện thoại:', ''),
        ('Bộ phận / Phòng ban:', '', 'Chức danh:', ''),
    ]
    for l1, v1, l2, v2 in a_data:
        ws.row_dimensions[cur].height = 22
        ws[f'A{cur}'] = l1; ws[f'A{cur}'].font = FONT_LABEL; ws[f'A{cur}'].fill = FILL_SOFT; ws[f'A{cur}'].alignment = ALIGN_LEFT
        ws[f'B{cur}'] = v1; ws[f'B{cur}'].font = FONT_VALUE; ws[f'B{cur}'].alignment = ALIGN_LEFT
        ws.merge_cells(f'B{cur}:C{cur}')
        ws[f'D{cur}'] = l2; ws[f'D{cur}'].font = FONT_LABEL; ws[f'D{cur}'].fill = FILL_SOFT; ws[f'D{cur}'].alignment = ALIGN_LEFT
        ws[f'E{cur}'] = v2; ws[f'E{cur}'].font = FONT_VALUE; ws[f'E{cur}'].alignment = ALIGN_LEFT
        ws.merge_cells(f'E{cur}:H{cur}')
        for col in 'ABCDEFGH':
            ws[f'{col}{cur}'].border = box_border
        cur += 1

    cur += 1

    # ----- MỤC B -----
    ws.row_dimensions[cur].height = 22
    ws.merge_cells(f'A{cur}:H{cur}')
    ws[f'A{cur}'] = 'B. THÔNG TIN BỘ PHẬN KINH DOANH HỖ TRỢ'
    ws[f'A{cur}'].font = FONT_SECT
    ws[f'A{cur}'].alignment = ALIGN_LEFT
    ws[f'A{cur}'].fill = FILL_PRIMARY
    cur += 1

    add_paragraph_text_safe = None  # placeholder
    sub = ws[f'A{cur}']
    sub.value = 'Liên hệ bộ phận bán hàng doanh nghiệp:'
    sub.font = FONT_LABEL
    sub.alignment = ALIGN_LEFT
    cur += 1

    # Header bảng B
    ws.row_dimensions[cur].height = 22
    headers_b = ['Chi nhánh', 'Địa chỉ', 'Số điện thoại', 'Zalo']
    ws[f'A{cur}'] = headers_b[0]
    ws.merge_cells(f'A{cur}:B{cur}')
    ws[f'C{cur}'] = headers_b[1]
    ws.merge_cells(f'C{cur}:F{cur}')
    ws[f'G{cur}'] = headers_b[2]
    ws[f'H{cur}'] = headers_b[3]
    for col in ['A', 'C', 'G', 'H']:
        c = ws[f'{col}{cur}']
        c.font = FONT_TBL_HEADER
        c.alignment = ALIGN_CENTER
        c.fill = FILL_PRIMARY
        c.border = box_border
    ws[f'B{cur}'].fill = FILL_PRIMARY
    ws[f'B{cur}'].border = box_border
    ws[f'D{cur}'].fill = FILL_PRIMARY
    ws[f'D{cur}'].border = box_border
    ws[f'E{cur}'].fill = FILL_PRIMARY
    ws[f'E{cur}'].border = box_border
    ws[f'F{cur}'].fill = FILL_PRIMARY
    ws[f'F{cur}'].border = box_border
    cur += 1

    for br in BRANCHES:
        ws.row_dimensions[cur].height = 22
        ws[f'A{cur}'] = br['name']
        ws.merge_cells(f'A{cur}:B{cur}')
        ws[f'C{cur}'] = br['addr']
        ws.merge_cells(f'C{cur}:F{cur}')
        ws[f'G{cur}'] = br['phone']
        ws[f'H{cur}'] = br['zalo']
        for col in ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H']:
            cell = ws[f'{col}{cur}']
            cell.font = FONT_VALUE
            cell.border = box_border
            cell.alignment = ALIGN_CENTER if col in ('G', 'H') or col in ('B', 'D', 'E', 'F') else ALIGN_LEFT
        ws[f'C{cur}'].alignment = ALIGN_LEFT
        cur += 1

    cur += 1

    # ----- MỤC C -----
    ws.row_dimensions[cur].height = 22
    ws.merge_cells(f'A{cur}:H{cur}')
    ws[f'A{cur}'] = 'C. CHI TIẾT BẢNG BÁO GIÁ'
    ws[f'A{cur}'].font = FONT_SECT
    ws[f'A{cur}'].alignment = ALIGN_LEFT
    ws[f'A{cur}'].fill = FILL_PRIMARY
    cur += 1

    # Header bảng C
    headers_c = [
        'STT', 'Tên sản phẩm', 'Mã SP', 'SL',
        'Đơn giá bán lẻ', 'Thành tiền (lẻ)',
        'Giá B2B yêu cầu', 'Thành tiền (B2B)'
    ]
    ws.row_dimensions[cur].height = 32
    for ci, h in enumerate(headers_c, start=1):
        col = get_column_letter(ci)
        c = ws[f'{col}{cur}']
        c.value = h
        c.font = FONT_TBL_HEADER
        c.alignment = ALIGN_CENTER
        c.fill = FILL_PRIMARY
        c.border = box_border
    cur += 1

    # Dòng mẫu
    sample = [
        1,
        'Laptop Lenovo ThinkBook 14 G9 IRL 21UY008TVN\n(Core i5-13420H / 16GB / 512GB SSD / 14" WUXGA / Win 11)',
        '21UY008TVN',
        1,
        7140000,
        '=E{r}*D{r}',
        None,
        None,
    ]
    ws.row_dimensions[cur].height = 42
    for ci, v in enumerate(sample, start=1):
        col = get_column_letter(ci)
        c = ws[f'{col}{cur}']
        if ci == 5: c.value = 7140000
        elif ci == 6:
            c.value = f'=E{cur}*D{cur}'
        else:
            c.value = v
        c.font = FONT_TBL_BODY
        c.border = box_border
        c.alignment = ALIGN_CENTER if ci != 2 else ALIGN_LEFT
        c.fill = FILL_SAMPLE
        if ci in (5, 6):
            c.number_format = '#,##0 ₫'
    cur += 1

    # 5 dòng trống
    for ri in range(5):
        ws.row_dimensions[cur].height = 24
        for ci in range(1, 9):
            col = get_column_letter(ci)
            c = ws[f'{col}{cur}']
            c.font = FONT_TBL_BODY
            c.border = box_border
            c.alignment = ALIGN_CENTER if ci != 2 else ALIGN_LEFT
        cur += 1

    # ----- TỔNG TIỀN -----
    cur += 1
    ws.row_dimensions[cur].height = 22
    ws[f'A{cur}'] = 'Tổng giá lẻ gồm VAT (VNĐ):'
    ws.merge_cells(f'A{cur}:E{cur}')
    ws[f'A{cur}'].font = FONT_LABEL
    ws[f'A{cur}'].fill = FILL_SOFT
    ws[f'A{cur}'].alignment = ALIGN_RIGHT
    ws[f'A{cur}'].border = box_border

    ws[f'F{cur}'] = '=SUM(F{start_row}:F{end_row})'.format(start_row=cur-7, end_row=cur-2)
    ws[f'F{cur}'].font = FONT_TOTAL
    ws[f'F{cur}'].alignment = ALIGN_RIGHT
    ws[f'F{cur}'].border = box_border
    ws[f'F{cur}'].number_format = '#,##0 ₫'

    ws[f'G{cur}'] = 'Tổng giá B2B gồm VAT (VNĐ):'
    ws[f'G{cur}'].font = FONT_LABEL
    ws[f'G{cur}'].fill = FILL_SOFT
    ws[f'G{cur}'].alignment = ALIGN_RIGHT
    ws[f'G{cur}'].border = box_border

    ws[f'H{cur}'] = ''
    ws[f'H{cur}'].font = FONT_TOTAL
    ws[f'H{cur}'].alignment = ALIGN_RIGHT
    ws[f'H{cur}'].border = box_border
    ws[f'H{cur}'].number_format = '#,##0 ₫'

    # ----- GHI CHÚ -----
    cur += 2
    ws.row_dimensions[cur].height = 18
    ws[f'A{cur}'] = 'Ghi chú:'
    ws[f'A{cur}'].font = Font(name='Times New Roman', size=11, bold=True, color='C00000')
    cur += 1

    notes = [
        f'• Giá trên đã bao gồm thuế VAT (thuế 10% hoặc 8% tuỳ mặt hàng).',
        f'• Miễn phí giao hàng tại {SHIPPING_CITIES}.',
        '• Thời gian giao hàng: Tùy vào từng sản phẩm và thời gian đặt hàng. Vui lòng xác nhận thời gian đặt hàng trước khi tạo.',
        '• Thanh toán: 100% giá trị đơn hàng trong vòng .... ngày sau khi bàn giao hàng hóa.',
        f'• STK thanh toán: {BANK_OWNER} | STK {BANK_ACC} {BANK_NAME}',
        '• Bảo hành: Theo thời gian và tiêu chuẩn do Nhà sản xuất quy định.',
        f'• Bảng chào giá có giá trị trong vòng {QUOTE_VALID_DAYS} ngày kể từ ngày tạo.',
    ]
    for n in notes:
        ws.row_dimensions[cur].height = 18
        ws.merge_cells(f'A{cur}:H{cur}')
        ws[f'A{cur}'] = n
        ws[f'A{cur}'].font = FONT_NOTE
        ws[f'A{cur}'].alignment = Alignment(horizontal='left', vertical='center', wrap_text=True, indent=1)
        cur += 1

    ws.row_dimensions[cur].height = 18
    ws.merge_cells(f'A{cur}:H{cur}')
    ws[f'A{cur}'] = (f'Quý khách vui lòng liên hệ trực tiếp bộ phận kinh doanh phụ trách đơn hàng này để biết thêm chi tiết, '
                    f'hoặc gọi Hotline: {HOTLINES}')
    ws[f'A{cur}'].font = FONT_NOTE_BOLD
    ws[f'A{cur}'].alignment = Alignment(horizontal='left', vertical='center', wrap_text=True, indent=1)

    # ----- Chữ ký -----
    cur += 2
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
    ws.page_setup.paperSize   = ws.PAPERSIZE_A4
    ws.page_setup.fitToWidth  = 1
    ws.page_setup.fitToHeight = 0
    ws.sheet_properties.pageSetUpPr.fitToPage = True
    ws.page_margins.left   = 1.5
    ws.page_margins.right  = 1.5
    ws.page_margins.top    = 1
    ws.page_margins.bottom = 1

    # Freeze panes
    ws.freeze_panes = 'A2'

    wb.save(EXCEL_OUT)
    print(f'✓ Excel: {EXCEL_OUT}')


# ============================================================
#  MAIN
# ============================================================
if __name__ == '__main__':
    print('Đang tạo báo giá Word + Excel...')
    tao_bao_gia_word()
    tao_bao_gia_excel()
    print('\nXONG.')
