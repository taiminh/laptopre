<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Model\Config;
use Google_Client;
use Google_Service_Sheets;
use Google_Service_Sheets_ValueRange;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;

class UpdateWebFromSheet extends Command
{
    protected $signature = 'sheet:update-web';
    protected $description = 'Đẩy Giá lên Web -> Gộp C và M..V -> Cập nhật Web -> Không đè mã xuống sheet -> Báo cáo Email';

    public function handle()
    {
        $this->info("🚀 Bắt đầu đồng bộ: Gộp mã C, M, N, O... và Cập nhật web...");

        $spreadsheetId = '1Ev3hvgH-k5uP5gso5QxM6nGX47nGAZZ1axAEgM_rwts'; 
        $sheetNames = ['laptop', 'laptopnhapkhau', 'mayban', 'spconlai', 'laptopcu'];

        try {
            $client = new Google_Client();
            $client->setApplicationName('Update Laptopre Web From Sheet');
            $client->setScopes([\Google\Service\Sheets::SPREADSHEETS]);
            $client->setAuthConfig(storage_path('app/google-credentials.json')); 

            $service = new Google_Service_Sheets($client);

            $totalUpdated = 0;
            $historyDetails = [];

            foreach ($sheetNames as $sheetName) {
                $this->info("⏳ Đang xử lý Tab: {$sheetName}...");
                
                // Đọc từ B đến V để bao phủ C (index 1) và M->V (index 11->20)
                $readRange = $sheetName . '!B2:V';
                
                try {
                    $response = $service->spreadsheets_values->get($spreadsheetId, $readRange);
                    $values = $response->getValues();
                } catch (\Exception $e) {
                    $historyDetails[] = "❌ {$sheetName}: Lỗi không tìm thấy tab.";
                    continue;
                }

                if (empty($values)) {
                    $historyDetails[] = "☑️ {$sheetName}: Khớp 100% (Sheet trống).";
                    continue;
                }

                $sheetUpdatedCount = 0;
                
                $colD_Updates = []; // Giá Web update lại
                $colG_Updates = []; // Giá cũ
                $colJ_Updates = []; // Ngày update
                $colL_Updates = []; // Status update

                foreach ($values as $row) {
                    $configId    = $row[0] ?? null;   // Cột B (Index 0)
                    $maSanPham   = trim($row[1] ?? ''); // Cột C (Index 1)
                    $oldPriceD   = trim($row[2] ?? ''); // Cột D
                    $existingG   = trim($row[5] ?? ''); // Cột G
                    $newPriceRaw = trim($row[6] ?? ''); // Cột H (Giá mới cần up)
                    $existingJ   = trim($row[8] ?? ''); // Cột J
                    $existingL   = trim($row[10] ?? ''); // Cột L
                    
                    // Lấy tất cả mã phụ từ cột M đến V (Index 11 đến 20)
                    $extraRaw = [];
                    for ($i = 11; $i <= 20; $i++) {
                        if (isset($row[$i]) && trim($row[$i]) !== '') {
                            $extraRaw[] = trim($row[$i]);
                        }
                    }

                    if (!$configId || !is_numeric($configId)) {
                        $this->pushToArrays($colD_Updates, $colG_Updates, $colJ_Updates, $colL_Updates, 
                            $oldPriceD, $existingG, $existingJ, $existingL);
                        continue;
                    }

                    $config = Config::find($configId);

                    if ($config) {
                        $priceChanged = false;
                        $codeChanged = false;

                        // ==========================================
                        // 1. GỘP C VÀ M->V, LÀM SẠCH VÀ LƯU VÀO DB
                        // ==========================================
                        $rawCodes = $maSanPham . ';' . implode(';', $extraRaw);
                        $codesArray = explode(';', $rawCodes);
                        $cleanCodes = [];
                        
                        foreach ($codesArray as $c) {
                            $c = trim($c);
                            if ($c !== '' && !in_array($c, $cleanCodes)) {
                                $cleanCodes[] = $c;
                            }
                        }
                        
                        $mergedCode = implode(';', $cleanCodes);

                        if ($config->masanpham !== $mergedCode) {
                            $config->masanpham = $mergedCode;
                            $codeChanged = true;
                        }

                        // ==========================================
                        // 2. XỬ LÝ ĐỔI GIÁ (CỘT H VÀ D)
                        // ==========================================
                        $oldPriceInt = (int) preg_replace('/[^0-9]/', '', $oldPriceD);
                        $newPriceInt = (int) preg_replace('/[^0-9]/', '', $newPriceRaw);
                        $chenhLechGiam = $oldPriceInt - $newPriceInt;

                        $priceConditionMet = ($newPriceInt > 0 && ($newPriceInt > $oldPriceInt || $chenhLechGiam < 1000000));

                        if ($priceConditionMet && $config->price_promotion != $newPriceInt) {
                            $config->price_promotion = $newPriceInt;
                            if ($config->price_promotion > $config->price) {
                                $config->price = $config->price_promotion + 2000000;
                            }
                            $priceChanged = true;
                        }

                        // ==========================================
                        // 3. XUẤT LOG (KHÔNG ĐẨY MÃ LẠI SHEET NỮA)
                        // ==========================================
                        $outG = $existingG;
                        $outJ = $existingJ;
                        $outL = $existingL;

                        if ($priceChanged || $codeChanged) {
                            $config->save();
                            $sheetUpdatedCount++;

                            $currentTime = Carbon::now('Asia/Ho_Chi_Minh')->format('d/m/Y H:i:s');

                            if ($priceChanged) {
                                $outG = $oldPriceD; 
                                $outJ = $currentTime;
                                $outL = '✅ Đã update Giá' . ($codeChanged ? ' & Gộp Mã SP' : '');
                            } else {
                                $outJ = $currentTime;
                                $outL = '✅ Đã Gộp Mã SP vào Web';
                            }
                        } else {
                            if (!$priceConditionMet && $newPriceInt > 0) {
                                $outL = '⏭️ Bỏ qua Giá (Giảm quá 1 triệu)';
                            }
                        }

                        $currentPrice = $config->price_promotion > 0 ? $config->price_promotion : $config->price;
                        $outD = $currentPrice > 0 ? "'" . number_format($currentPrice, 0, '.', ',') : 'Liên hệ';

                    } else {
                        // SP bị xóa trên Web
                        $outD = $oldPriceD;
                        $outG = $existingG;
                        $outJ = $existingJ;
                        $outL = '❌ ID Không tồn tại/Đã xóa';
                    }

                    // PUSH VÀO MẢNG ĐỂ CẬP NHẬT (CHỈ UPDATE D, G, J, L)
                    $this->pushToArrays($colD_Updates, $colG_Updates, $colJ_Updates, $colL_Updates, 
                        $outD, $outG, $outJ, $outL);
                }

                // GHI LOG VÀ GIÁ LÊN SHEET (Tuyệt đối không đè vào C, M, N, O...)
                $this->updateSheetColumn($service, $spreadsheetId, $sheetName, 'D', $colD_Updates); 
                $this->updateSheetColumn($service, $spreadsheetId, $sheetName, 'G', $colG_Updates); 
                $this->updateSheetColumn($service, $spreadsheetId, $sheetName, 'J', $colJ_Updates); 
                $this->updateSheetColumn($service, $spreadsheetId, $sheetName, 'L', $colL_Updates); 

                // LÀM SẠCH CỘT H VÀ GẮN LẠI CÔNG THỨC VÀO H3
                $clearRangeH = $sheetName . '!H3:H';
                $clearBody = new \Google_Service_Sheets_ClearValuesRequest();
                $service->spreadsheets_values->clear($spreadsheetId, $clearRangeH, $clearBody);

                $formulaStr = '=ARRAYFORMULA(IF(C3:C=""; ""; LET(ma_tim_kiem; TO_TEXT(C3:C); bang_du_lieu; IMPORTRANGE("11tc0fOqftxys20trjMFvdz3jhGvG10DdCfdafFQ1Zrs"; "Full Mã!C3:G"); ket_qua; IFERROR(VLOOKUP(ma_tim_kiem; bang_du_lieu; 5; 0); ""); IF(ket_qua=""; ""; ket_qua))))';
                $formulaBody = new Google_Service_Sheets_ValueRange(['values' => [[$formulaStr]]]);
                $service->spreadsheets_values->update($spreadsheetId, $sheetName . '!H3', $formulaBody, ['valueInputOption' => 'USER_ENTERED']);

                $totalUpdated += $sheetUpdatedCount;
                if ($sheetUpdatedCount > 0) {
                    $historyDetails[] = "✅ {$sheetName}: Cập nhật Web & Gộp mã {$sheetUpdatedCount} SP.";
                } else {
                    $historyDetails[] = "☑️ {$sheetName}: Khớp 100% (Không có thay đổi).";
                }
                
                $this->info("✅ Xong tab: {$sheetName} (Gộp mã C+M->V thành công)");
            }

            // GHI LỊCH SỬ TỔNG HỢP
            $ngayGioVN = Carbon::now('Asia/Ho_Chi_Minh')->format('d/m/Y H:i:s');
            $noiDungLog = "Tổng cộng đã update lên Web {$totalUpdated} SP.\nChi tiết:\n" . implode("\n", $historyDetails);
            $thaoTac = "Gộp C & M->V lưu Web -> Ghi đè D, G, J, L -> Điền công thức H3";

            $logData = [[$ngayGioVN, $noiDungLog, $thaoTac]];
            $logBody = new Google_Service_Sheets_ValueRange(['values' => $logData]);
            $service->spreadsheets_values->append($spreadsheetId, 'lichsu!A:C', $logBody, ['valueInputOption' => 'USER_ENTERED']);

            // GỬI EMAIL
            $this->info("📧 Đang tiến hành gửi báo cáo THÀNH CÔNG qua Email...");
            $emailTo = 'taiembkdn@gmail.com';
            $subject = "[Cron 6h] THÀNH CÔNG: Đồng Bộ Sheet Lên Web - " . Carbon::now('Asia/Ho_Chi_Minh')->format('d/m/Y');
            
            $htmlContent = "
                <div style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; border: 1px solid #ddd; padding: 20px; border-radius: 8px;'>
                    <h2 style='color: #2e6c80; text-align: center; border-bottom: 2px solid #2e6c80; padding-bottom: 10px;'>Báo Cáo Đồng Bộ Dữ Liệu</h2>
                    <p><strong>Thời gian chạy:</strong> {$ngayGioVN}</p>
                    <p><strong>Thao tác:</strong> {$thaoTac}</p>
                    <p><strong>Tổng số Sản phẩm đã Update:</strong> <span style='color: #d9534f; font-weight: bold; font-size: 16px;'>{$totalUpdated} SP</span></p>
                    <hr style='border: 0; border-top: 1px solid #eee; margin: 20px 0;'>
                    <h3 style='color: #333;'>Chi tiết thực thi từng Tab:</h3>
                    <pre style='background: #f8f9fa; padding: 15px; border-radius: 6px; font-size: 14px; white-space: pre-wrap; word-wrap: break-word; color: #555; border-left: 4px solid #2e6c80;'>{$noiDungLog}</pre>
                </div>
            ";

            Mail::html($htmlContent, function ($message) use ($emailTo, $subject) {
                $message->to($emailTo)->subject($subject);
            });

            $this->info("🎉 HOÀN TẤT ĐẨY DỮ LIỆU TỪ SHEET LÊN WEB VÀ GỬI EMAIL!");

        } catch (\Exception $e) {
            $errorMsg = $e->getMessage();
            
            $this->error("❌ Lỗi hệ thống: " . $errorMsg);

            try {
                $emailTo = 'taiembkdn@gmail.com';
                $subject = "🚨 [CRON LỖI] Đồng Bộ Sheet Lên Web - " . Carbon::now('Asia/Ho_Chi_Minh')->format('d/m/Y');
                
                $htmlErrorContent = "
                    <div style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; border: 1px solid #ffcccc; padding: 20px; border-radius: 8px; background-color: #fff9f9;'>
                        <h2 style='color: #d9534f; text-align: center; border-bottom: 2px solid #d9534f; padding-bottom: 10px;'>CẢNH BÁO LỖI CRONJOB</h2>
                        <p><strong>Nội dung lỗi:</strong> <span style='color: red;'>{$errorMsg}</span></p>
                    </div>
                ";

                Mail::html($htmlErrorContent, function ($message) use ($emailTo, $subject) {
                    $message->to($emailTo)->subject($subject);
                });
            } catch (\Exception $mailEx) {}
        }

        return 0;
    }

    private function pushToArrays(&$colD, &$colG, &$colJ, &$colL, $d, $g, $j, $l) {
        $colD[] = [$d];
        $colG[] = [$g];
        $colJ[] = [$j];
        $colL[] = [$l];
    }

    private function updateSheetColumn($service, $spreadsheetId, $sheetName, $colLetter, $dataArray) {
        if (count($dataArray) == 0) return;
        $range = $sheetName . '!' . $colLetter . '2:' . $colLetter . (count($dataArray) + 1);
        $body = new Google_Service_Sheets_ValueRange(['values' => $dataArray]);
        $service->spreadsheets_values->update($spreadsheetId, $range, $body, ['valueInputOption' => 'USER_ENTERED']);
    }
}