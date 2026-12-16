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

class LaptopreExport implements FromCollection, WithHeadings, WithEvents
{
    private $arr;

    // Giữ lại hàm __construct phòng trường hợp bạn có truyền $arr từ Controller
    public function __construct($arr = [])
    {
        $this->arr = $arr;
    }

    /**
     * Lấy dữ liệu và xử lý logic
     */
    public function collection()
    {
        // Nhớ eager load 'parameter' để tránh lỗi N+1 Query làm chậm lúc xuất Excel
        $products = Product::where('type', 'may-ban')
            // ->whereHas('parameter', function($q) {
            //     $q->where('slug_value', 'like', 'laptop-moi%');
            // })
            ->with(['color.config', 'parameter'])
            ->orderByRaw('products.status = 1 DESC')
            // ->where('active', 1)
            ->get();

        $data = collect();

        foreach ($products as $product) {
            // 1. Lấy Hãng Sản Xuất từ bảng parameter
            $brandParam = $product->parameter->where('slug_name', 'hang-san-xuat')->whereNotNull('slug_value')->first();
            $brandName = $brandParam ? $brandParam->value : 'Chưa cập nhật';

            // 2. Map Tình trạng sản phẩm ra Text cho dễ đọc
            $statusText = 'Không xác định';
            switch ($product->status) {
                case 1: $statusText = 'Còn hàng'; break;
                case 0: $statusText = 'Hết hàng'; break;
                case 2: $statusText = 'Hàng sắp về'; break;
                case 3: $statusText = 'Vui lòng gọi'; break;
                case 4: $statusText = 'Tạm hết hàng'; break;
            }

            // 3. Lặp qua Màu và Cấu hình để tách thành từng dòng riêng biệt
            foreach ($product->color as $color) {
                foreach ($color->config as $config) {
                    
                    // Tạo link dựa trên config slug như bạn yêu cầu
                    // (Nếu route lỗi do thiếu tham số type, bạn sửa lại thành: route('laptop.laptop.detail', ['type' => $product->type, 'detail' => $config->slug]) nhé)
                    if($config->active != 1){
                        $statusText = 'Đã ẩn sản phẩm';
                    }
                    if($config->slug){
                        $link = route('laptop.laptop.detail', ['type' => $product->type, 'detail' => $config->slug]);
                    }else{
                        $link = '';
                    }
                    $data->push([
                        'brand'        => $brandName,
                        'product_name' => $product->name . ' - ' . $config->name, // Nối thêm tên cấu hình để dễ phân biệt
                        'masanpham'    => $product->masanpham,
                        'price_promo'  => $config->price_promotion,
                        'link'         => $link,
                        'status'       => $statusText,
                    ]);
                }
            }
        }

        return $data;
    }

    public function headings(): array
    {
        return [
            'Hãng Sản Xuất',
            'Tên Sản Phẩm',
            'Mã Sản Phẩm',
            'Giá Website',
            'Link Website',
            'Tình Trạng'
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $highestRow = $sheet->getHighestRow();
                $fullRange = 'A1:F' . $highestRow;

                // 1. Căn giữa toàn bộ bảng (trừ cột Tên SP và Link)
                $sheet->getStyle($fullRange)->getAlignment()
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Căn trái riêng cho cột Tên Sản Phẩm (B) và Link Website (E)
                $sheet->getStyle('B2:B' . $highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                $sheet->getStyle('E2:E' . $highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                // 2. Định dạng Header (Dòng 1)
                $sheet->getStyle('A1:F1')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '4472C4']
                    ]
                ]);

                // 3. Định dạng tiền tệ cho cột Giá (Cột D)
                $sheet->getStyle('D2:D' . $highestRow)->getNumberFormat()->setFormatCode('#,##0');

                // 4. Kẻ khung cho toàn bảng
                $sheet->getStyle($fullRange)->getBorders()->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN);

                // 5. Tự động giãn cột
                foreach (range('A', 'F') as $col) {
                    $sheet->getColumnDimension($col)->setAutoSize(true);
                }

                // 6. Cố định dòng tiêu đề
                $sheet->freezePane('A2');
            },
        ];
    }
}