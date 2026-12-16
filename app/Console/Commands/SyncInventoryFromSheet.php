<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Model\Config;
use Google_Client;
use Google_Service_Sheets;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class SyncInventoryFromSheet extends Command
{
    protected $signature = 'sheet:sync-inventory';
    protected $description = 'Đồng bộ số lượng tồn kho từ Google Sheet về hệ thống Website và báo cáo qua Email';

    public function handle()
    {
        $this->info("🚀 Bắt đầu tiến trình đồng bộ số lượng tồn kho...");

        $recipientEmail = 'taiembkdn@gmail.com';
        $updatedProductsReport = [];
        $sheetCodes = [];

        // Định nghĩa các File Google Sheet và cấu hình từng Tab bên trong
        $spreadsheets = [
            [
                'id' => '1PPrQfjtOOaYNW2hPCNxRMiegTbcb5GCcz8XLut2TuEI',
                'name' => 'Sheet 1 (Laptop & PC)',
                'tabs' => [
                    'Asus LM'    => ['start_row' => 2, 'range' => 'A:J', 'col_sku' => 0, 'col_qty' => 3, 'col_upsale' => null],
                    'Lenovo LM'  => ['start_row' => 2, 'range' => 'A:J', 'col_sku' => 0, 'col_qty' => 3, 'col_upsale' => null],
                    'Hp LM'      => ['start_row' => 2, 'range' => 'A:J', 'col_sku' => 0, 'col_qty' => 3, 'col_upsale' => null],
                    'Màn Hình'   => ['start_row' => 2, 'range' => 'A:J', 'col_sku' => 0, 'col_qty' => 3, 'col_upsale' => null],
                    'PC Đồng Bộ' => ['start_row' => 2, 'range' => 'A:J', 'col_sku' => 0, 'col_qty' => 3, 'col_upsale' => null],
                ]
            ],
            [
                'id' => '1qxWm-Tj3-WwuPEodOJ8Va3zbjdeztg_G8nKKcL6pcmY',
                'name' => 'Sheet 2 (Phụ kiện & Màn hình mới)',
                'tabs' => [
                    // MÀN HÌNH: Cột A (0), Cột D (3), Cột AA (26)
                    'MÀN HÌNH'      => ['start_row' => 3, 'range' => 'A:AA', 'col_sku' => 0, 'col_qty' => 3, 'col_upsale' => 26], 
                    // Chuột: Cột A (0), Cột D (3), Cột X (23)
                    'Chuột'         => ['start_row' => 3, 'range' => 'A:X',  'col_sku' => 0, 'col_qty' => 3, 'col_upsale' => 23], 
                    // BALO: Chỉ cột A & D
                    'BALO'          => ['start_row' => 3, 'range' => 'A:D',  'col_sku' => 0, 'col_qty' => 3, 'col_upsale' => null],
                    // Mực & Máy In: Chỉ cột A & D
                    'Mực và Máy In' => ['start_row' => 3, 'range' => 'A:D',  'col_sku' => 0, 'col_qty' => 3, 'col_upsale' => null],
                ]
            ]
        ];

        DB::beginTransaction();

        try {
            // 1. Cấu hình Google Client kết nối API
            $client = new Google_Client();
            $client->setApplicationName('Sync Laptopre Inventory From Sheet');
            $client->setScopes([\Google_Service_Sheets::SPREADSHEETS_READONLY]);
            $client->setAuthConfig(storage_path('app/google-credentials.json')); 

            $service = new Google_Service_Sheets($client);
            
            // 2. VÒNG LẶP QUÉT QUA CÁC FILE GOOGLE SHEET
            foreach ($spreadsheets as $sheetData) {
                $spreadsheetId = $sheetData['id'];
                $this->info("======================================================");
                $this->info("🔍 Đang kết nối tới {$sheetData['name']} (ID: {$spreadsheetId})...");

                try {
                    $spreadsheetInfo = $service->spreadsheets->get($spreadsheetId);
                    $actualSheets = [];
                    foreach ($spreadsheetInfo->getSheets() as $sheet) {
                        $actualSheets[] = $sheet->getProperties()->getTitle();
                    }
                    $this->info("📑 Tab THỰC TẾ đang có: [" . implode("], [", $actualSheets) . "]");
                } catch (\Exception $e) {
                    $this->error("❌ Không thể truy cập file {$sheetData['name']}. Bỏ qua file này.");
                    $this->error("Chi tiết lỗi từ Google: " . $e->getMessage());
                    continue; 
                }

                // Vòng lặp đọc dữ liệu các Tab bên trong File đó
                foreach ($sheetData['tabs'] as $sheetName => $configMap) {
                    $this->info("⏳ Đang cào dữ liệu từ Tab: [{$sheetName}]...");
                    
                    $range = "'" . $sheetName . "'!" . $configMap['range']; 
                    
                    try {
                        $response = $service->spreadsheets_values->get($spreadsheetId, $range);
                        $values = $response->getValues();
                    } catch (\Exception $e) {
                        $this->warn("⚠️ Bỏ qua tab '[{$sheetName}]'. Lỗi chi tiết: " . $e->getMessage());
                        continue;
                    }

                    if (empty($values)) {
                        $this->warn("⚠️ Tab '[{$sheetName}]' không có dữ liệu.");
                        continue;
                    }

                    $startRowIndex = $configMap['start_row'] - 1; // Do mảng bắt đầu từ 0

                    for ($i = $startRowIndex; $i < count($values); $i++) {
                        $row = $values[$i];
                        
                        $maHang  = $row[$configMap['col_sku']] ?? null; 
                        $tonKho  = $row[$configMap['col_qty']] ?? 0;    

                        if (!$maHang || trim($maHang) === '') {
                            continue;
                        }

                        $cleanCode = trim($maHang);
                        $qty = (int) preg_replace('/[^\d-]/', '', $tonKho); 
                        $sheetCodes[] = $cleanCode; 

                        $config = Config::where('masanpham', $cleanCode)->first();

                        if ($config) {
                            // Cập nhật số lượng
                            $config->inventory = $qty > 0 ? 1 : 0;
                            $config->sl_inventory = $qty > 0 ? $qty : 0;

                            // Cập nhật % Upsale (NẾU CÓ)
                            $upsaleValue = null;
                            if ($configMap['col_upsale'] !== null) {
                                $upsaleText = $row[$configMap['col_upsale']] ?? '';
                                // Parse % (ví dụ "10%" hoặc "10" -> số 10)
                                $upsaleValue = (float) preg_replace('/[^\d.]/', '', $upsaleText);
                                $config->upsale = $upsaleValue;
                            }

                            $config->save();

                            $productSlug = $config->color->product->slug ?? '';
                            $productType = $config->color->product->type ?? 'laptop';
                            $webLink = $productSlug ? "https://laptopre.vn/{$productType}/{$productSlug}" : 'N/A';

                            $updatedProductsReport[] = [
                                'code' => $cleanCode,
                                'link' => $webLink,
                                'qty'  => $config->sl_inventory,
                                'upsale' => $upsaleValue !== null ? $upsaleValue . '%' : 'N/A'
                            ];
                        }
                    }
                }
            }

            // 3. XỬ LÝ NHỮNG SẢN PHẨM KHÔNG CÓ TRÊN SHEET VỀ 0 HẾT (CHỈ QUÉT LAPTOP NHƯ CŨ)
            $configsToReset = Config::whereNotIn('masanpham', $sheetCodes)
                ->whereHas('color.product', function($query) {
                    $query->where('type', 'laptop');
                })
                ->get();

            foreach ($configsToReset as $resetConfig) {
                if ($resetConfig->inventory != 0 || $resetConfig->sl_inventory != 0) {
                    $resetConfig->inventory = 0;
                    $resetConfig->sl_inventory = 0;
                    $resetConfig->save();

                    $productSlug = $resetConfig->color->product->slug ?? '';
                    $productType = $resetConfig->color->product->type ?? 'laptop';
                    $webLink = $productSlug ? "https://laptopre.vn/{$productType}/{$productSlug}" : 'N/A';

                    $updatedProductsReport[] = [
                        'code' => $resetConfig->masanpham ?? 'Không có mã',
                        'link' => $webLink,
                        'qty'  => 0,
                        'upsale' => 'N/A'
                    ];
                }
            }

            DB::commit();
            $this->info("✅ Đã cập nhật database thành công. Đang gửi email báo cáo...");

            $this->sendSuccessEmail($recipientEmail, $updatedProductsReport);
            $this->info("🎉 HOÀN TẤT ĐỒNG BỘ VÀ GỬI EMAIL THÀNH CÔNG!");

        } catch (\Exception $e) {
            DB::rollBack();
            
            $this->error("❌ Thất bại: " . $e->getMessage());
            Log::error("Lỗi đồng bộ kho: " . $e->getMessage());

            $this->sendErrorEmail($recipientEmail, $e->getMessage());
        }

        return 0;
    }

    private function sendSuccessEmail($to, $reportData)
    {
        $htmlTableRows = '';
        foreach ($reportData as $item) {
            $statusColor = $item['qty'] > 0 ? '#155724' : '#721c24';
            $statusBg = $item['qty'] > 0 ? '#d4edda' : '#f8d7da';
            $linkHtml = $item['link'] !== 'N/A' ? "<a href='{$item['link']}' target='_blank' style='color:#0159a0; font-weight:600;'>Xem sản phẩm</a>" : "<span style='color:#888;'>Chưa có link</span>";

            $htmlTableRows .= "
                <tr>
                    <td style='padding: 10px; border: 1px solid #dee2e6; text-align: center;'><strong>{$item['code']}</strong></td>
                    <td style='padding: 10px; border: 1px solid #dee2e6;'>{$linkHtml}</td>
                    <td style='padding: 10px; border: 1px solid #dee2e6; text-align: center; background-color: {$statusBg}; color: {$statusColor}; font-weight: bold;'>{$item['qty']}</td>
                    <td style='padding: 10px; border: 1px solid #dee2e6; text-align: center; color: #d70018; font-weight: 600;'>{$item['upsale']}</td>
                </tr>
            ";
        }

        $emailBody = "
            <div style='font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; color: #333;'>
                <h2 style='color: #28a745; border-bottom: 2px solid #28a745; padding-bottom: 10px;'>📊 BÁO CÁO ĐỒNG BỘ TỒN KHO 2 GOOGLE SHEETS</h2>
                <p>Hệ thống vừa thực hiện cập nhật kho tự động thành công vào lúc: <strong>" . date('d/m/Y H:i:s') . "</strong>.</p>
                <p>Dưới đây là chi tiết biến động số lượng tồn kho và % UpSale thực tế trên Website:</p>
                
                <table style='width: 100%; border-collapse: collapse; margin-top: 20px;'>
                    <thead>
                        <tr style='background-color: #f1f5f9;'>
                            <th style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: bold;'>Mã Sản Phẩm</th>
                            <th style='padding: 12px; border: 1px solid #dee2e6; text-align: left; font-weight: bold;'>Đường Dẫn Web</th>
                            <th style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: bold;'>Số Lượng Hiện Tại</th>
                            <th style='padding: 12px; border: 1px solid #dee2e6; text-align: center; font-weight: bold;'>UpSale (%)</th>
                        </tr>
                    </thead>
                    <tbody>
                        {$htmlTableRows}
                    </tbody>
                </table>
                <p style='margin-top: 20px; font-size: 13px; color: #666; font-style: italic;'>* Nhật ký được tạo lập tự động từ tiến trình Cronjob Laravel.</p>
            </div>
        ";

        Mail::send([], [], function ($message) use ($to, $emailBody) {
            $message->to($to)
                ->subject('🚨 [LaptopRe] Báo Cáo Kết Quả Đồng Bộ Tồn Kho ' . date('d/m/Y'))
                ->setBody($emailBody, 'text/html');
        });
    }

    private function sendErrorEmail($to, $errorMessage)
    {
        $emailBody = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #f5c6cb; border-radius: 8px; background-color: #f8d7da; color: #721c24;'>
                <h2 style='margin-top: 0; border-bottom: 1px solid #f5c6cb; padding-bottom: 10px;'>⚠️ CẢNH BÁO: ĐỒNG BỘ KHO THẤT BẠI</h2>
                <p>Tiến trình đồng bộ kho tự động ngày <strong>" . date('d/m/Y H:i:s') . "</strong> đã gặp lỗi nghiêm trọng.</p>
                <p><strong>Hệ thống đã tự động Rollback cơ sở dữ liệu về trạng thái an toàn cũ (Không có bất kỳ dữ liệu nào bị thay đổi).</strong></p>
                <div style='background-color: #fff; padding: 15px; border-left: 4px solid #dc3545; font-family: monospace; border-radius: 4px; margin-top: 15px;'>
                    <strong>Chi tiết lỗi Exception:</strong><br>{$errorMessage}
                </div>
                <p style='margin-top: 15px; font-size: 13px; color: #666;'>Vui lòng kiểm tra lại token Google API credentials hoặc cấu hình mạng trên Server.</p>
            </div>
        ";

        Mail::send([], [], function ($message) use ($to, $emailBody) {
            $message->to($to)
                ->subject('❌ [CẢNH BÁO LỖI] Tiến Trình Đồng Bộ Kho Thất Bại - ' . date('d/m/Y'))
                ->setBody($emailBody, 'text/html');
        });
    }
}