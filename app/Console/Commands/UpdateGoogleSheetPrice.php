<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
// Nếu bạn sử dụng Eloquent Model thì uncomment dòng dưới
// use App\Model\Config;

class UpdateGoogleSheetPrice extends Command
{
    // Lệnh để chạy cron: php artisan sheet:update-price
    protected $signature = 'sheet:update-price';
    protected $description = 'Cập nhật giá promotion và price từ Google Sheets (BNB và CNB)';

    public function handle()
    {
        $this->info("🚀 Bắt đầu quá trình quét và cập nhật giá từ Google Sheets...");

        $sheetId = '16qL7PTnnEEx4ydC_aGcw5W6al8ixaucvWWHoUqs9620';
        $sheetsToProcess = ['BNB', 'CNB'];

        // Tên bảng trong Database (Bạn lưu ý thay đổi tên bảng này nếu cần, hoặc dùng Model Config)
        $tableName = 'configs'; 

        foreach ($sheetsToProcess as $sheetName) {
            $this->info("--------------------------------------------------");
            $this->info("🔍 Đang tải dữ liệu Sheet: [{$sheetName}]...");

            // Sử dụng Endpoint Export CSV của Google Sheet (Hoạt động hoàn hảo với file share Public)
            $csvUrl = "https://docs.google.com/spreadsheets/d/{$sheetId}/export?format=csv&sheet={$sheetName}";
            
            try {
                $response = Http::withOptions(['verify' => false])->timeout(30)->get($csvUrl);

                if (!$response->successful()) {
                    $this->error(" ❌ Không thể truy cập được dữ liệu từ Sheet {$sheetName}. Vui lòng kiểm tra lại quyền chia sẻ file!");
                    continue;
                }

                // Parse CSV text thành mảng
                $csvData = $response->body();
                $rows = array_map('str_getcsv', explode("\n", $csvData));

                // Khởi tạo biến lưu trạng thái báo cáo
                $report = [
                    'not_found' => [],
                    'found_one' => [],
                    'found_many' => []
                ];

                // Bắt đầu từ hàng 15 (Index trong mảng bắt đầu từ 0 -> Hàng 15 là index 14)
                $startIndex = 14; 

                for ($i = $startIndex; $i < count($rows); $i++) {
                    $row = $rows[$i];
                    
                    // Bỏ qua nếu mảng không đủ số lượng cột (để tránh lỗi undefined offset)
                    if (count($row) < 5) continue;

                    // Cột B (Mã sản phẩm) - Index 1
                    $maSanPham = trim($row[1]); 
                    // Cột E (Giá xuất) - Index 4
                    $giaXuatText = trim($row[4]); 

                    // Nếu cột mã sản phẩm rỗng (dòng trống) thì bỏ qua
                    if (empty($maSanPham)) continue;

                    // Parse Giá xuất: Loại bỏ dấu phẩy và ký tự lạ (VD: 23,300,000 -> 23300000)
                    $giaXuat = (int) preg_replace('/[^\d]/', '', $giaXuatText);
                    
                    // Nếu giá xuất = 0 (trường hợp chứa dấu '-' hoặc trống) thì bỏ qua
                    if ($giaXuat <= 0) continue; 

                    // Query CSDL (Dùng Query Builder để tối ưu)
                    // Hoặc bạn có thể dùng Model: Config::where('masanpham', $maSanPham)->get();
                    $records = DB::table($tableName)->where('masanpham', $maSanPham)->get();

                    if ($records->count() === 0) {
                        // Không tìm thấy mã nào
                        $report['not_found'][] = $maSanPham;
                    } elseif ($records->count() > 1) {
                        // Tìm thấy từ 2 mã trở lên
                        $report['found_many'][] = $maSanPham;
                    } else {
                        // Tìm thấy đúng 1 mã -> Tiến hành tính toán và Update
                        $item = $records->first();

                        $pricePromotionNew = $giaXuat + 1900000;
                        $currentPrice = $item->price ?? 0;

                        $updateData = [
                            'price_promotion' => $pricePromotionNew
                        ];

                        // Kiểm tra price < price_promotion thì update price = price_promotion * 110%
                        if ($currentPrice < $pricePromotionNew) {
                            $updateData['price'] = $pricePromotionNew * 1.1; // Nhân 110%
                        }

                        // Thực thi cập nhật DB
                        DB::table($tableName)->where('id', $item->id)->update($updateData);

                        $report['found_one'][] = $maSanPham;
                    }
                }

                // ---------------- BÁO CÁO KẾT QUẢ CHO TỪNG SHEET ----------------
                $this->info("📊 BÁO CÁO TRẠNG THÁI SHEET [{$sheetName}]:");
                
                $this->line("  ✅ 1. THẤY 1 (Đã Update thành công): " . count($report['found_one']) . " sản phẩm.");
                
                // Hiển thị danh sách không thấy (hiển thị tối đa 20 mã cho đỡ dài log)
                $notFoundCount = count($report['not_found']);
                $this->error("  ❌ 2. KHÔNG THẤY: {$notFoundCount} sản phẩm.");
                if ($notFoundCount > 0) {
                    $this->line("       Mã không thấy: " . implode(', ', array_slice($report['not_found'], 0, 20)) . ($notFoundCount > 20 ? '...' : ''));
                }

                // Hiển thị danh sách trùng nhiều mã
                $foundManyCount = count($report['found_many']);
                $this->warn("  ⚠️ 3. THẤY NHIỀU (Đã bỏ qua): {$foundManyCount} sản phẩm.");
                if ($foundManyCount > 0) {
                    $this->line("       Mã trùng lặp: " . implode(', ', array_slice($report['found_many'], 0, 20)) . ($foundManyCount > 20 ? '...' : ''));
                }

            } catch (\Exception $e) {
                $this->error("  [X] Đã xảy ra lỗi khi xử lý Sheet {$sheetName}: " . $e->getMessage());
            }
        }

        $this->info("==================================================");
        $this->info("🎉 HOÀN TẤT KIỂM TRA VÀ CẬP NHẬT!");
        
        return 0;
    }
}