<?php

namespace App\Services;

use App\Model\Config;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing as XlDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font as XlFontStyle;
use Carbon\Carbon;

/**
 * Xuất file Excel "Bảng báo giá B2B" cho Thanh Hương Technology.
 *
 * - Cột B rộng chứa link sản phẩm (hyperlink tới App\Model\Config)
 * - Chi nhánh: căng giữa 2 cột, size 12
 * - Banner: Merge A1:H4, height 50pt, width tới mép phải cột H
 * - Tổng tiền row 28: label merge A:D, số tiền ở E
 * - $info['note'] hiển thị thành 1 dòng sản phẩm phụ (style y hệt tên SP, ko link)
 * - Email được trả lại trong Mục A
 */
class BaoGiaExporter
{
    /* ============== HẰNG SỐ CÔNG TY ============== */
    private const COMPANY_NAME    = 'CÔNG TY TNHH MTV THANH HƯƠNG TECHNOLOGY';
    private const TAX_CODE        = '0401944862';
    private const INVOICE_MAIL    = 'thanhhuongtechnology@meinvoice.vn';
    private const SALES_EMAIL     = 'sale.thanhhuong@laptopre.vn';
    private const WEBSITE         = 'https://LaptopRe.Vn';
    private const HOTLINES        = '0931.978.999 - 096.888.6363 - 096.993.6777 - 094.219.1368';
    private const BANK_NAME       = 'NGÂN HÀNG VIETINBANK';
    private const BANK_ACC        = '114600930999';
    private const BANK_OWNER      = 'Công ty TNHH MTV THANH HƯƠNG TECHNOLOGY';
    private const QUOTE_VALID_DAYS = 5;
    private const SHIPPING_CITIES = 'Hà Nội, Đà Nẵng, TP.HCM';

    /**
     * Route name để build link sản phẩm. Đổi nếu project dùng route name khác.
     * Mặc định: 'laptop.laptop.detail' (theo mô tả của bạn).
     */
    private const PRODUCT_ROUTE_NAME = 'laptop.laptop.detail';

    private const BRANCHES = [
        ['name' => 'Đà Nẵng', 'addr' => '143 Hàm Nghi | 24 Thái Thị Bôi | 28 Lê Trọng Tấn', 'phone' => '0236.388.9999', 'zalo' => '0931.978.999'],
        ['name' => 'Hà Nội',  'addr' => '22 - 178 Thái Hà - Đống Đa',                         'phone' => '0243.200.9999', 'zalo' => '096.993.6777'],
        ['name' => 'TP.HCM',  'addr' => 'Số 51, đường A4, Q. Tân Bình',                        'phone' => '0283.800.9999', 'zalo' => '034.567.4889'],
    ];

    private const BANNER_REL = 'templates/laptopre/assets/images/trang-chu/banner-export.jpg';

    private const COLOR_PRIMARY = '0F4C81';
    private const COLOR_TEXT    = '555555';
    private const COLOR_NOTE    = '333333';
    private const COLOR_TOTAL   = 'C00000';
    private const COLOR_SOFT    = 'EAF2FA';
    private const COLOR_BORDER  = '9DB8D2';

    /**
     * Width các cột — 8 cột, E và H được +2.
     * Tổng chars = 14 + 35 + 14 + 12 + 16 + 16 + 14 + 16 = 137.
     */
    private const COLUMN_WIDTHS        = [14, 35, 14, 12, 16, 16, 14, 16];
    private const BANNER_ROW_HEIGHT_PT = 35.0;
    private const PRODUCT_ROW_HEIGHT_PT = 56.0;

    private const FONT_MDW = [
        'Times New Roman' => 6.175,
        'Arial'           => 7.0,
        'Calibri'         => 7.0,
        'Verdana'         => 7.0,
    ];
    private const DEFAULT_MDW = 6.175;

    public static function fmt_money(int|string $v): string
    {
        return number_format((int) $v, 0, ',', '.') . ' VNĐ';
    }

    /**
     * Build link sản phẩm từ App\Model\Config.
     */
    private function buildProductLink(array $product): string
    {
        if (empty($product['id'])) {
            return '';
        }
        try {
            /** @var Config|null $config */
            $config = Config::with('color.product')->find((int) $product['id']);
        } catch (\Throwable $e) {
            return '';
        }
        if (!$config) {
            return '';
        }

        $type = '';
        try {
            $type = optional(optional($config->color)->product)->type ?? '';
        } catch (\Throwable $e) {
            $type = '';
        }
        return 'https://laptopre.vn/' . $type . '/' . $config->slug;
    }

    /**
     * @param array $info {
     *     @type string $gender
     *     @type string $name
     *     @type string $phone
     *     @type string $company
     *     @type string $masothue
     *     @type string $email
     *     @type string $note  ← hiển thị thành 1 dòng SP phụ
     * }
     * @param array<int, array{config_id:int, name:string, sku:string, qty:int, price:int}> $products
     */
    public function export(string $outputPath, array $info, array $products): void
    {
        $spreadsheet = new Spreadsheet();
        $ws = $spreadsheet->getActiveSheet();
        $ws->setTitle('BaoGia');

        foreach (self::COLUMN_WIDTHS as $i => $w) {
            $ws->getColumnDimension(Coordinate::stringFromColumnIndex($i + 1))->setWidth($w);
        }

        $this->embedBanner($ws, 'A1', 'H4');

        /* ---------- Tiêu đề ---------- */
        $ws->getRowDimension(5)->setRowHeight(32);
        $ws->mergeCells('A5:H5');
        $ws->setCellValue('A5', 'YÊU CẦU BÁO GIÁ B2B');
        $ws->getStyle('A5')->applyFromArray([
            'font'      => ['name' => 'Times New Roman', 'size' => 22, 'bold' => true, 'color' => ['rgb' => self::COLOR_PRIMARY]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $ws->getRowDimension(6)->setRowHeight(18);
        $ws->mergeCells('A6:H6');
        $ws->setCellValue('A6', 'Yêu cầu báo giá theo yêu cầu khách hàng doanh nghiệp');
        $ws->getStyle('A6')->applyFromArray([
            'font'      => ['name' => 'Times New Roman', 'size' => 12, 'italic' => true, 'color' => ['rgb' => self::COLOR_TEXT]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $today = Carbon::now('Asia/Ho_Chi_Minh');
        $ws->getRowDimension(7)->setRowHeight(18);
        $ws->mergeCells('A7:H7');
        $ws->setCellValue('A7', sprintf('Đà Nẵng, ngày %02d tháng %02d năm %d', $today->day, $today->month, $today->year));
        $ws->getStyle('A7')->applyFromArray([
            'font'      => ['name' => 'Times New Roman', 'size' => 11, 'italic' => true],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        /* ---------- A8: căn giữa + wrap ---------- */
        $ws->getRowDimension(8)->setRowHeight(50);
        $ws->mergeCells('A8:H8');
        $ws->setCellValue('A8',
            'Xin trân trọng cảm ơn Quý Công ty đã quan tâm đến sản phẩm, dịch vụ của '
            . self::COMPANY_NAME
            . '. Quý khách vui lòng sử dụng các phương thức liên hệ dưới đây để được báo giá riêng cho doanh nghiệp mình.'
        );
        $ws->getStyle('A8')->applyFromArray([
            'font'      => ['name' => 'Times New Roman', 'size' => 11],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);

        /* ---------- Mục A: thông tin khách hàng (CÓ 3 HÀNG — Email trở lại) ---------- */
        $cur = 9;
        $this->writeSectionHeader($ws, $cur, 'A. THÔNG TIN KHÁCH HÀNG');
        $cur++;
        $kh = trim(($info['gender'] ?? '') . ' ' . ($info['name'] ?? ''));
        $infoRows = [
            ['Khách hàng:', $kh !== '' ? $kh : 'Anh/Chị', 'SĐT:', $info['phone'] ?? ''],
            ['Công ty:',    $info['company']  ?? '',       'MST:', $info['masothue'] ?? ''],
            ['Email:',      $info['email']    ?? '',       'Ngày:', $today->format('d/m/Y')],
        ];
        foreach ($infoRows as $row) {
            $ws->getRowDimension($cur)->setRowHeight(22);
            $this->writeInfoQuadRow($ws, $cur, $row);
            $cur++;
        }
        $cur++;

        /* ---------- Mục B: chi nhánh + Zalo hyperlink (size 12, căn giữa) ---------- */
        $this->writeSectionHeader($ws, $cur, 'B. THÔNG TIN BỘ PHẬN KINH DOANH HỖ TRỢ');
        $cur++;
        $ws->setCellValue('A' . $cur, 'Liên hệ bộ phận bán hàng doanh nghiệp:');
        $ws->getStyle('A' . $cur)->applyFromArray([
            'font'      => ['name' => 'Times New Roman', 'size' => 11, 'bold' => true],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
        ]);
        $cur++;

        $ws->getRowDimension($cur)->setRowHeight(26);
        $ws->setCellValue('A' . $cur, 'Chi nhánh');
        $ws->mergeCells('A' . $cur . ':B' . $cur);
        $ws->setCellValue('C' . $cur, 'Địa chỉ');
        $ws->mergeCells('C' . $cur . ':F' . $cur);
        $ws->setCellValue('G' . $cur, 'Số điện thoại');
        $ws->setCellValue('H' . $cur, 'Zalo');
        $ws->getStyle('A' . $cur . ':H' . $cur)->applyFromArray([
            'font'      => ['name' => 'Times New Roman', 'size' => 12, 'bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_PRIMARY]],
            'borders'   => $this->borderArrAll(self::COLOR_BORDER),
        ]);
        $cur++;
        foreach (self::BRANCHES as $br) {
            $ws->getRowDimension($cur)->setRowHeight(26);

            /* Cột A — tên chi nhánh: size 12, CĂN GIỮA, không indent */
            $ws->setCellValue('A' . $cur, $br['name']);
            $ws->mergeCells('A' . $cur . ':B' . $cur);
            $ws->getStyle('A' . $cur)->applyFromArray([
                'font'      => ['name' => 'Times New Roman', 'size' => 12, 'bold' => true, 'color' => ['rgb' => self::COLOR_PRIMARY]],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical'   => Alignment::VERTICAL_CENTER,
                    'wrapText'   => true,
                ],
                'borders'   => $this->borderArrAll(self::COLOR_BORDER),
            ]);
            $ws->getStyle('B' . $cur)->applyFromArray([
                'borders' => $this->borderArrAll(self::COLOR_BORDER),
            ]);

            /* Cột C — địa chỉ, indent 1 */
            $ws->setCellValue('C' . $cur, $br['addr']);
            $ws->mergeCells('C' . $cur . ':F' . $cur);
            $ws->getStyle('C' . $cur)->applyFromArray([
                'font'      => ['name' => 'Times New Roman', 'size' => 10],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_LEFT,
                    'vertical'   => Alignment::VERTICAL_CENTER,
                    'wrapText'   => true,
                    'indent'     => 1,
                ],
                'borders'   => $this->borderArrAll(self::COLOR_BORDER),
            ]);
            foreach (['D', 'E', 'F'] as $cc) {
                $ws->getStyle($cc . $cur)->applyFromArray([
                    'borders' => $this->borderArrAll(self::COLOR_BORDER),
                ]);
            }

            /* Phone — hyperlink tel: */
            $phoneCell = 'G' . $cur;
            $ws->getCell($phoneCell)->setValueExplicit($br['phone'], DataType::TYPE_STRING);
            $ws->getCell($phoneCell)->getHyperlink()->setUrl('tel:' . preg_replace('/[^0-9+]/', '', $br['phone']));
            $ws->getCell($phoneCell)->getHyperlink()->setTooltip('Gọi ' . $br['name']);

            /* Zalo — hyperlink https://zalo.me/{số} */
            $zaloCell = 'H' . $cur;
            $zaloDigits = preg_replace('/[^0-9]/', '', $br['zalo']);
            $ws->getCell($zaloCell)->setValueExplicit($br['zalo'], DataType::TYPE_STRING);
            $ws->getCell($zaloCell)->getHyperlink()->setUrl('https://zalo.me/' . $zaloDigits);
            $ws->getCell($zaloCell)->getHyperlink()->setTooltip('Chat Zalo ' . $br['name']);

            $ws->getStyle('A' . $cur . ':H' . $cur)->applyFromArray([
                'font'    => ['name' => 'Times New Roman', 'size' => 10],
                'borders' => $this->borderArrAll(self::COLOR_BORDER),
            ]);
            $ws->getStyle($phoneCell)->applyFromArray([
                'font'      => ['name' => 'Times New Roman', 'size' => 10, 'color' => ['rgb' => self::COLOR_PRIMARY], 'underline' => XlFontStyle::UNDERLINE_SINGLE],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders'   => $this->borderArrAll(self::COLOR_BORDER),
            ]);
            $ws->getStyle($zaloCell)->applyFromArray([
                'font'      => ['name' => 'Times New Roman', 'size' => 10, 'color' => ['rgb' => self::COLOR_PRIMARY], 'underline' => XlFontStyle::UNDERLINE_SINGLE],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders'   => $this->borderArrAll(self::COLOR_BORDER),
            ]);
            $cur++;
        }
        $cur++;

        /* ---------- Mục C — Bảng sản phẩm (cột B rộng, có hyperlink) ---------- */
        $this->writeSectionHeader($ws, $cur, 'C. CHI TIẾT YÊU CẦU BÁO GIÁ');
        $cur++;
        $headersC = ['STT', 'Tên sản phẩm', 'Mã SP', 'SL', 'Đơn giá bán lẻ', 'Thành tiền(bán lẻ)', 'Giá B2B yêu cầu', 'Thành tiền (B2B)'];
        $ws->getRowDimension($cur)->setRowHeight(32);
        $headerCStyle = [
            'font'      => ['name' => 'Times New Roman', 'size' => 10, 'bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_PRIMARY]],
            'borders'   => $this->borderArrAll(self::COLOR_BORDER),
        ];
        foreach ($headersC as $i => $h) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $ws->setCellValue($col . $cur, $h);
            $ws->getStyle($col . $cur)->applyFromArray($headerCStyle);
        }
        $cur++;

        $firstDataRow = $cur;
        $hasProduct = false;

        /* XỬ LÝ NOTE: nếu không có sản phẩm nào → note là SP đầu tiên
           nếu có sản phẩm → note là SP cuối cùng */
        $noteText = trim((string) ($info['note'] ?? ''));
        $hasNote  = $noteText !== '';

        foreach ($products as $idx => $p) {
            $qty   = max(1, (int) ($p['qty'] ?? 1));
            $price = (int) ($p['price'] ?? 0);
            $hasProduct = true;

            $row = $cur;
            $ws->getRowDimension($row)->setRowHeight(self::PRODUCT_ROW_HEIGHT_PT);

            $ws->setCellValue('A' . $row, $idx + 1);

            /* Cột B: hyperlink tới App\Model\Config */
            $nameCell = 'B' . $row;
            $productName = $p['name'] ?? '';
            $ws->getCell($nameCell)->setValueExplicit($productName, DataType::TYPE_STRING);
            $productUrl = $this->buildProductLink($p);
            if ($productUrl !== '') {
                $ws->getCell($nameCell)->getHyperlink()->setUrl($productUrl);
                $ws->getCell($nameCell)->getHyperlink()->setTooltip('Xem chi tiết: ' . $productName);
            }

            $ws->setCellValue('C' . $row, $p['sku'] ?? '');
            $ws->setCellValue('D' . $row, $qty);
            $ws->setCellValue('E' . $row, $price);
            $ws->setCellValue('F' . $row, "=E{$row}*D{$row}");
            $ws->setCellValue('G' . $row, '');
            $ws->setCellValue('H' . $row, '');

            $ws->getStyle('A' . $row . ':H' . $row)->applyFromArray([
                'font'      => ['name' => 'Times New Roman', 'size' => 10],
                'borders'   => $this->borderArrAll(self::COLOR_BORDER),
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);

            $ws->getStyle($nameCell)->applyFromArray([
                'font'      => [
                    'name'      => 'Times New Roman',
                    'size'      => 10,
                    'color'     => ['rgb' => self::COLOR_PRIMARY],
                    'underline' => XlFontStyle::UNDERLINE_SINGLE,
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true, 'indent' => 1],
                'borders'   => $this->borderArrAll(self::COLOR_BORDER),
            ]);

            $ws->getStyle('E' . $row . ':F' . $row)->applyFromArray([
                'numberFormat' => ['formatCode' => '#,##0 "VNĐ"'],
            ]);
            $cur++;
        }

        /* Nếu có note:
           - Có sản phẩm  → dòng cuối (STT = count+1), style y hệt tên SP nhưng ko link
           - Không có SP   → dòng đầu tiên, style y hệt tên SP nhưng ko link */
        if ($hasNote) {
            $noteText = "Ghi chú của khách hàng:\r\n* {$noteText}.";
            if ($hasProduct) {
                $row = $cur;
                $ws->getRowDimension($row)->setRowHeight(self::PRODUCT_ROW_HEIGHT_PT);

                /* STT = count + 1 */
                $ws->setCellValue('A' . $row, count($products) + 1);
                $ws->getStyle('A' . $row)->applyFromArray([
                    'font'      => ['name' => 'Times New Roman', 'size' => 10, 'color' => ['rgb' => self::COLOR_PRIMARY]],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'borders'   => $this->borderArrAll(self::COLOR_BORDER),
                ]);

                /* Cột B — y hệt tên sản phẩm (cùng font, color PRIMARY, indent 1, wrap)
                   nhưng KHÔNG có underline + KHÔNG có hyperlink */
                $ws->getCell('B' . $row)->setValueExplicit($noteText, DataType::TYPE_STRING);
                $ws->getStyle('B' . $row)->applyFromArray([
                    'font'      => [
                        'name'  => 'Times New Roman',
                        'size'  => 10,
                        'color' => ['rgb' => self::COLOR_PRIMARY],
                    ],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true, 'indent' => 1],
                    'borders'   => $this->borderArrAll(self::COLOR_BORDER),
                ]);
                $ws->mergeCells('B' . $row . ':H' . $row);
                /* Border cho các ô merge C-H */
                $ws->getStyle('C' . $row . ':H' . $row)->applyFromArray([
                    'borders' => $this->borderArrAll(self::COLOR_BORDER),
                ]);
                $cur++;
            } else {
                /* Không có sản phẩm → note là dòng đầu tiên */
                $row = $cur;
                $ws->getRowDimension($row)->setRowHeight(self::PRODUCT_ROW_HEIGHT_PT);

                $ws->setCellValue('A' . $row, 1);
                $ws->getStyle('A' . $row)->applyFromArray([
                    'font'      => ['name' => 'Times New Roman', 'size' => 10, 'color' => ['rgb' => self::COLOR_PRIMARY]],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'borders'   => $this->borderArrAll(self::COLOR_BORDER),
                ]);

                $ws->getCell('B' . $row)->setValueExplicit($noteText, DataType::TYPE_STRING);
                $ws->getStyle('B' . $row)->applyFromArray([
                    'font'      => [
                        'name'  => 'Times New Roman',
                        'size'  => 10,
                        'color' => ['rgb' => self::COLOR_PRIMARY],
                    ],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true, 'indent' => 1],
                    'borders'   => $this->borderArrAll(self::COLOR_BORDER),
                ]);
                $ws->mergeCells('B' . $row . ':H' . $row);
                $ws->getStyle('C' . $row . ':H' . $row)->applyFromArray([
                    'borders' => $this->borderArrAll(self::COLOR_BORDER),
                ]);
                $firstDataRow = $row;
                $cur++;
            }
        }

        $lastDataRow = $cur - 1;

        if (!$hasProduct && !$hasNote) {
            $ws->getRowDimension($cur)->setRowHeight(28);
            foreach (range(1, 8) as $i) {
                $col = Coordinate::stringFromColumnIndex($i);
                $ws->getStyle($col . $cur)->applyFromArray([
                    'font'    => ['name' => 'Times New Roman', 'size' => 10],
                    'borders' => $this->borderArrAll(self::COLOR_BORDER),
                ]);
            }
            $firstDataRow = $cur;
            $lastDataRow = $cur;
            $cur++;
        }

        /* ---------- Tổng tiền (A28:D28 label, E28 số tiền) ---------- */
        $cur = 28;
        $ws->getRowDimension($cur)->setRowHeight(24);

        /* A28:D28 — nhãn "Tổng giá lẻ (Gồm VAT):" — center */
        $ws->setCellValue('A' . $cur, 'Tổng giá lẻ (Gồm VAT):');
        $ws->mergeCells('A' . $cur . ':D' . $cur);
        $ws->getStyle('A' . $cur . ':D' . $cur)->applyFromArray([
            'font'      => ['name' => 'Times New Roman', 'size' => 11, 'bold' => true, 'color' => ['rgb' => self::COLOR_PRIMARY]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_SOFT]],
            'borders'   => $this->borderArrAll(self::COLOR_BORDER),
        ]);

        /* E28 — ô số tiền lẻ — center */
        $ws->setCellValue('E' . $cur, "=SUM(F{$firstDataRow}:F{$lastDataRow})");
        $ws->getStyle('E' . $cur)->applyFromArray([
            'font'         => ['name' => 'Times New Roman', 'size' => 12, 'bold' => true, 'color' => ['rgb' => self::COLOR_TOTAL]],
            'alignment'    => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'numberFormat' => ['formatCode' => '#,##0 "VNĐ"'],
            'borders'      => $this->borderArrAll(self::COLOR_BORDER),
        ]);

        /* F28:G28 — nhãn "Tổng giá B2B (Gồm VAT):" — center */
        $ws->setCellValue('F' . $cur, 'Tổng giá B2B (Gồm VAT):');
        $ws->mergeCells('F' . $cur . ':G' . $cur);
        $ws->getStyle('F' . $cur . ':G' . $cur)->applyFromArray([
            'font'      => ['name' => 'Times New Roman', 'size' => 11, 'bold' => true, 'color' => ['rgb' => self::COLOR_PRIMARY]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_SOFT]],
            'borders'   => $this->borderArrAll(self::COLOR_BORDER),
        ]);

        /* H28 — ô số tiền B2B (để trống) — center */
        $ws->setCellValue('H' . $cur, '');
        $ws->getStyle('H' . $cur)->applyFromArray([
            'font'         => ['name' => 'Times New Roman', 'size' => 12, 'bold' => true, 'color' => ['rgb' => self::COLOR_TOTAL]],
            'alignment'    => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'numberFormat' => ['formatCode' => '#,##0 "VNĐ"'],
            'borders'      => $this->borderArrAll(self::COLOR_BORDER),
        ]);
        $cur++;

        /* ---------- Ghi chú ---------- */
        $cur++;
        $ws->mergeCells('A' . $cur . ':H' . $cur);
        $ws->setCellValue('A' . $cur, 'Ghi chú:');
        $ws->getStyle('A' . $cur)->applyFromArray([
            'font' => ['name' => 'Times New Roman', 'size' => 11, 'bold' => true, 'color' => ['rgb' => self::COLOR_TOTAL]],
        ]);
        $cur++;
        $notes = [
            '• Giá trên đã bao gồm thuế VAT (thuế 10% hoặc 8% tuỳ mặt hàng).',
            '• Miễn phí giao hàng trên toàn quốc.',
            '• Thời gian giao hàng: Tùy vào từng sản phẩm và thời gian đặt hàng. Vui lòng xác nhận thời gian đặt hàng trước khi tạo.',
            '• Thanh toán: 100% giá trị đơn hàng sau khi bàn giao hàng hóa.',
            '• STK thanh toán: ' . self::BANK_OWNER . ' | STK ' . self::BANK_ACC . ' ' . self::BANK_NAME,
            '• Bảo hành: Theo thời gian và tiêu chuẩn do Nhà sản xuất quy định.',
            '• Bảng chào giá có giá trị trong ngày.',
        ];
        foreach ($notes as $n) {
            $ws->getRowDimension($cur)->setRowHeight(20);
            $ws->mergeCells('A' . $cur . ':H' . $cur);
            $ws->setCellValue('A' . $cur, $n);
            $ws->getStyle('A' . $cur)->applyFromArray([
                'font'      => ['name' => 'Times New Roman', 'size' => 10, 'color' => ['rgb' => self::COLOR_NOTE]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true, 'indent' => 1],
            ]);
            $cur++;
        }
        $ws->getRowDimension($cur)->setRowHeight(42);
        $ws->mergeCells('A' . $cur . ':H' . $cur);
        $ws->setCellValue('A' . $cur,
            'Quý khách vui lòng liên hệ trực tiếp bộ phận kinh doanh phụ trách đơn hàng này để biết thêm chi tiết, hoặc gọi Hotline: '
            . self::HOTLINES
        );
        $ws->getStyle('A' . $cur)->applyFromArray([
            'font'      => ['name' => 'Times New Roman', 'size' => 10, 'bold' => true, 'color' => ['rgb' => self::COLOR_PRIMARY]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true, 'indent' => 1],
        ]);
        $cur++;

        /* ---------- Chữ ký ---------- */
        $cur += 1;
        $ws->getRowDimension($cur)->setRowHeight(22);
        $ws->setCellValue('A' . $cur, 'Người lập báo giá');
        $ws->mergeCells('A' . $cur . ':C' . $cur);
        $ws->getStyle('A' . $cur)->applyFromArray([
            'font'      => ['name' => 'Times New Roman', 'size' => 11, 'bold' => true, 'color' => ['rgb' => self::COLOR_PRIMARY]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $ws->setCellValue('E' . $cur, 'Xác nhận của Khách hàng');
        $ws->mergeCells('E' . $cur . ':H' . $cur);
        $ws->getStyle('E' . $cur)->applyFromArray([
            'font'      => ['name' => 'Times New Roman', 'size' => 11, 'bold' => true, 'color' => ['rgb' => self::COLOR_PRIMARY]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $cur++;
        $ws->setCellValue('A' . $cur, '(Ký, ghi rõ họ tên)');
        $ws->mergeCells('A' . $cur . ':C' . $cur);
        $ws->getStyle('A' . $cur)->applyFromArray([
            'font'      => ['name' => 'Times New Roman', 'size' => 10, 'color' => ['rgb' => self::COLOR_NOTE]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $ws->setCellValue('E' . $cur, '(Ký, đóng dấu, ghi rõ họ tên)');
        $ws->mergeCells('E' . $cur . ':H' . $cur);
        $ws->getStyle('E' . $cur)->applyFromArray([
            'font'      => ['name' => 'Times New Roman', 'size' => 10, 'color' => ['rgb' => self::COLOR_NOTE]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        /* ---------- Page setup ---------- */
        $ws->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $ws->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);
        $ws->getPageSetup()->setFitToWidth(1);
        $ws->getPageSetup()->setFitToHeight(0);
        if (method_exists($ws->getPageSetup(), 'setMargins')) {
            $ws->getPageSetup()->setMargins(1.5, 1.5, 1.5, 1.5);
        }
        $sv = $ws->getSheetView();
        if (method_exists($sv, 'setShowGridLines')) {
            $sv->setShowGridLines(false);
        } elseif (method_exists($sv, 'setShowGridlines')) {
            $sv->setShowGridlines(false);
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save($outputPath);
    }

    /* ============================================================
     *  BANNER: Merge A1:H4 + width tính tới mép phải cột H
     *
     *  - Height tổng 4 dòng = 50pt × 4 = 200pt ≈ 267px
     *  - Width giữ công thức cũ (đã verify chuẩn)
     *  - Ảnh tự fit theo aspect ratio, không vượt quá height row
     * ============================================================ */
    private function embedBanner(Worksheet $ws, string $topLeft, string $bottomRight): void
    {
        [$colStart, $rowStart] = Coordinate::coordinateFromString($topLeft);
        [$colEnd,   $rowEnd]   = Coordinate::coordinateFromString($bottomRight);

        $colStartIdx    = Coordinate::columnIndexFromString($colStart);
        $colEndIdx      = Coordinate::columnIndexFromString($colEnd);
        $colCount       = $colEndIdx - $colStartIdx + 1;
        $lastColWidth   = self::COLUMN_WIDTHS[$colEndIdx - 1];

        for ($r = $rowStart; $r <= $rowEnd; $r++) {
            $ws->getRowDimension($r)->setRowHeight(self::BANNER_ROW_HEIGHT_PT);
        }
        $ws->mergeCells($topLeft . ':' . $bottomRight);

        $bannerPath = public_path(self::BANNER_REL);
        if (!is_file($bannerPath)) {
            $ws->setCellValue($topLeft, self::COMPANY_NAME);
            $ws->getStyle($topLeft)->applyFromArray([
                'font'      => ['name' => 'Times New Roman', 'size' => 16, 'bold' => true, 'color' => ['rgb' => self::COLOR_PRIMARY]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders'   => $this->borderArrAll(self::COLOR_BORDER),
            ]);
            return;
        }

        [$origW, $origH] = $this->getImageSize($bannerPath);

        $mdw        = self::DEFAULT_MDW;
        $charsTotal = 0.0;
        for ($c = $colStartIdx; $c <= $colEndIdx; $c++) {
            $charsTotal += self::COLUMN_WIDTHS[$c - 1];
        }

        $imgWidthPx = $charsTotal * $mdw
                     + $lastColWidth * $mdw
                     + 5 + 5
                     + max(0, $colCount - 1) + 20;

        if ($origW > 0 && $origH > 0) {
            $imgHeightPx = $imgWidthPx * ($origH / $origW);
        } else {
            $imgHeightPx = $imgWidthPx * 0.2;
        }

        /* Tổng row height thực tế của 4 dòng (point × 1.3333 = pixel) */
        $maxHeightPx = self::BANNER_ROW_HEIGHT_PT * ($rowEnd - $rowStart + 1) * 1.3333;
        if ($imgHeightPx > $maxHeightPx) {
            $imgHeightPx = $maxHeightPx;
        }

        $img = new XlDrawing();
        $img->setName('Banner');
        $img->setDescription('Banner BaoGia');
        $img->setPath($bannerPath);
        $img->setWorksheet($ws);
        $img->setCoordinates($topLeft);
        $img->setWidth((int) round($imgWidthPx));
        $img->setHeight((int) round($imgHeightPx));
        if (method_exists($img, 'setResizeProportional')) {
            $img->setResizeProportional(false);
        }
    }

    private function getImageSize(string $path): array
    {
        if (!function_exists('getimagesize')) {
            return [0, 0];
        }
        $info = @getimagesize($path);
        if (!$info) {
            return [0, 0];
        }
        return [(int) $info[0], (int) $info[1]];
    }

    private function writeSectionHeader(Worksheet $ws, int $row, string $text): void
    {
        $ws->mergeCells('A' . $row . ':H' . $row);
        $ws->getRowDimension($row)->setRowHeight(22);
        $ws->setCellValue('A' . $row, $text);
        $ws->getStyle('A' . $row)->applyFromArray([
            'font'      => ['name' => 'Times New Roman', 'size' => 12, 'bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 2],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_PRIMARY]],
        ]);
    }

    private function writeInfoQuadRow(Worksheet $ws, int $row, array $rowData): void
    {
        [$l1, $v1, $l2, $v2] = $rowData;
        $ws->setCellValue('A' . $row, $l1);
        $ws->setCellValue('B' . $row, $v1);
        $ws->mergeCells('B' . $row . ':C' . $row);
        $ws->setCellValue('D' . $row, $l2);
        $ws->setCellValue('E' . $row, $v2);
        $ws->mergeCells('E' . $row . ':H' . $row);
        $ws->getStyle('A' . $row)->applyFromArray([
            'font'      => ['name' => 'Times New Roman', 'size' => 11, 'bold' => true, 'color' => ['rgb' => self::COLOR_PRIMARY]],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_SOFT]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
            'borders'   => $this->borderArrAll(self::COLOR_BORDER),
        ]);
        $ws->getStyle('B' . $row . ':C' . $row)->applyFromArray([
            'font'      => ['name' => 'Times New Roman', 'size' => 11],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders'   => $this->borderArrAll(self::COLOR_BORDER),
        ]);
        $ws->getStyle('D' . $row)->applyFromArray([
            'font'      => ['name' => 'Times New Roman', 'size' => 11, 'bold' => true, 'color' => ['rgb' => self::COLOR_PRIMARY]],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_SOFT]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
            'borders'   => $this->borderArrAll(self::COLOR_BORDER),
        ]);
        $ws->getStyle('E' . $row . ':H' . $row)->applyFromArray([
            'font'      => ['name' => 'Times New Roman', 'size' => 11],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders'   => $this->borderArrAll(self::COLOR_BORDER),
        ]);
    }

    private function borderArrAll(string $color): array
    {
        return [
            'top'    => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => $color]],
            'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => $color]],
            'left'   => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => $color]],
            'right'  => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => $color]],
        ];
    }
}