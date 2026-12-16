<?php

namespace App\Exports;

use App\Model\Product;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;

class LaptopExport implements FromCollection, WithHeadings, WithEvents
{
    private $mergeCells = [];

    /**
     * Lấy dữ liệu và xử lý logic
     */
    public function collection()
    {
        $products = Product::whereHas('parameter', function ($q) {
            $q->where('slug_value', 'like', 'laptop-moi-chinh-hang');
        })->with(['color.config'])->get();

        $data = collect();
        $currentRow = 2;

        foreach ($products as $product) {
            $productStartRow = $currentRow;
            $totalProductConfigs = 0;

            // --- LOGIC TRÍCH XUẤT MÃ HIỆU (MODEL CODE) ---
            $fullName = trim($product->name);
            
            // 1. Loại bỏ phần sau dấu gạch đứng "|" (nếu có)
            $cleanName = explode('|', $fullName)[0];
            $cleanName = trim($cleanName);

            // 2. Loại bỏ đuôi (Intel) hoặc (AMD) ở cuối
            $cleanName = preg_replace('/\s*\((Intel|AMD)\)\s*$/i', '', $cleanName);

            // 3. Tách từ cuối cùng để làm mã hiệu
            $lastSpacePos = strrpos($cleanName, ' ');
            $code = '';

            if ($lastSpacePos !== false) {
                $extractedCode = trim(substr($cleanName, $lastSpacePos + 1), '()');

                // 4. Blacklist lọc mã hiệu không hợp lệ
                $blacklist = ['hãng', 'blue', 'red', 'silver', 'grey', 'black', 'white', 'intel', 'amd', 'mới', 'chính', '2021', '2022', '2023', '2024', '2025'];
                
                if (strlen($extractedCode) >= 5 
                    && !in_array(mb_strtolower($extractedCode), $blacklist)
                    && !is_numeric($extractedCode)) 
                {
                    $code = $extractedCode;
                }
            }
            // ---------------------------------------------

            foreach ($product->color as $color) {
                $colorStartRow = $currentRow;
                $configs = $color->config;
                $configCount = $configs->count() ?: 1;

                foreach ($configs as $config) {
                    $data->push([
                        'name'           => $fullName,
                        'model_code'     => $code,
                        'min_price'      => $product->min_price,
                        'max_price'      => $product->max_price,
                        'product_active' => $product->active == 1 ? 'Bật' : 'Tắt',
                        'color_name'     => $color->name ?? $color->code,
                        'color_active'   => $color->active == 1 ? 'Bật' : 'Tắt',
                        'config_name'    => $config->name,
                        'price'          => $config->price,
                        'price_promo'    => $config->price_promotion,
                        'config_active'  => $config->active == 1 ? 'Bật' : 'Tắt',
                    ]);
                    $currentRow++;
                    $totalProductConfigs++;
                }

                // Ghi nhận vị trí Merge cho Màu sắc (Cột F và G)
                if ($configCount > 1) {
                    $endColorRow = $colorStartRow + $configCount - 1;
                    $this->mergeCells[] = "F{$colorStartRow}:F{$endColorRow}";
                    $this->mergeCells[] = "G{$colorStartRow}:G{$endColorRow}";
                }
            }

            // Ghi nhận vị trí Merge cho Sản phẩm (Cột A đến E)
            if ($totalProductConfigs > 1) {
                $endProductRow = $productStartRow + $totalProductConfigs - 1;
                foreach (range('A', 'E') as $col) {
                    $this->mergeCells[] = "{$col}{$productStartRow}:{$col}{$endProductRow}";
                }
            }
        }

        return $data;
    }

    public function headings(): array
    {
        return [
            'Tên Sản Phẩm',
            'Mã Hiệu (Model)',
            'Giá Min',
            'Giá Max',
            'Trạng Thái SP',
            'Màu Sắc',
            'TT Màu',
            'Cấu Hình',
            'Giá Gốc',
            'Giá KM',
            'TT Config'
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // 1. Thực hiện Merge các ô đã tính toán
                foreach ($this->mergeCells as $cellRange) {
                    $sheet->mergeCells($cellRange);
                }

                $highestRow = $sheet->getHighestRow();
                $fullRange = 'A1:K' . $highestRow;

                // 2. Căn giữa nội dung (Quan trọng khi Merge)
                $sheet->getStyle($fullRange)->getAlignment()
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // 3. Định dạng Header (Dòng 1)
                $sheet->getStyle('A1:K1')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '4472C4']
                    ]
                ]);

                // 4. Kẻ khung cho toàn bảng
                $sheet->getStyle($fullRange)->getBorders()->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN);

                // 5. Tự động giãn cột
                foreach (range('A', 'K') as $col) {
                    $sheet->getColumnDimension($col)->setAutoSize(true);
                }

                // Cố định dòng tiêu đề để cuộn chuột không bị trôi
                $sheet->freezePane('A2');
            },
        ];
    }
}