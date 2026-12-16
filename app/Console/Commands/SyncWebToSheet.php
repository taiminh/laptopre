<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Model\Config;
use App\Model\Color;
use App\Model\NoGift;
use App\Model\Product;
use App\Model\Promotion;
use App\Support\MerchantPricing;
use Google_Client;
use Google_Service_Sheets;
use Google_Service_Sheets_ValueRange;
use Carbon\Carbon;

class SyncWebToSheet extends Command
{
    protected $signature = 'sheet:sync-web';
    protected $description = 'Kéo Giá sau giảm (theo chuẩn good_price), Link từ Web về Sheet. KHÔNG đè mã sản phẩm (C, M->V). Tự động THÊM MỚI sản phẩm theo từng đợt (Chunk).';

    public function handle()
    {
        DB::disableQueryLog(); // Tắt log để chống đầy RAM

        $this->info("🚀 Bắt đầu Web -> Sheet: Đẩy giá, Không đè Mã, Thêm sản phẩm mới (Tối ưu kết nối DB)...");

        $spreadsheetId = '1Ev3hvgH-k5uP5gso5QxM6nGX47nGAZZ1axAEgM_rwts'; 
        $sheetNames = ['laptop', 'laptopnhapkhau', 'mayban', 'spconlai', 'laptopcu'];

        try {
            $client = new Google_Client();
            $client->setApplicationName('Sync Laptopre Web To Sheet');
            $client->setScopes([\Google\Service\Sheets::SPREADSHEETS]);
            $client->setAuthConfig(storage_path('app/google-credentials.json')); 

            $service = new Google_Service_Sheets($client);

            $totalUpdated = 0;
            $historyDetails = [];
            $allExistingIds = [];

            // Load 1 lần các Promotion gán riêng theo product_arr (upsale=0) và NoGift mặc định
            // để tính giá sau giảm đồng bộ 100% với Web (MerchantPricing / good_price)
            $targetedPromos = $this->loadTargetedPromotions();
            $noGiftAmount   = $this->loadDefaultNoGiftAmount();

            // =========================================================
            // PHASE 1: QUÉT VÀ CẬP NHẬT CÁC SP ĐÃ CÓ TRÊN SHEET
            // =========================================================
            foreach ($sheetNames as $sheetName) {
                $this->info("⏳ Đang xử lý Update Tab: {$sheetName}...");
                
                $readRange = $sheetName . '!B2:L'; 
                
                try {
                    $response = $service->spreadsheets_values->get($spreadsheetId, $readRange);
                    $values = $response->getValues();
                } catch (\Exception $e) {
                    $this->error("❌ Lỗi: Không tìm thấy tab '{$sheetName}'.");
                    continue;
                }

                if (empty($values)) continue;

                // TỐI ƯU CƠ SỞ DỮ LIỆU: Gom ID lại để Fetch 1 lần
                $sheetConfigIds = [];
                foreach ($values as $row) {
                    if (!empty($row[0]) && is_numeric($row[0])) {
                        $sheetConfigIds[] = $row[0];
                        $allExistingIds[] = $row[0];
                    }
                }

                $configsMap = collect();
                // Fetch từng cục 500 IDs một lần để chống nghẽn MySQL (eager load promotion & gift để tính giá sau giảm)
                foreach (array_chunk($sheetConfigIds, 500) as $chunkIds) {
                    $chunkData = Config::with(['color.product.promotion', 'color.product.gift'])
                        ->whereIn('id', $chunkIds)
                        ->get();
                    $configsMap = $configsMap->concat($chunkData);
                }
                $configsMap = $configsMap->keyBy('id'); // Tạo Map [ID => Config]

                $sheetUpdatedCount = 0;
                
                $colDEF_Updates = []; 
                $colG_Updates = [];   
                $colJ_Updates = [];   
                $colL_Updates = [];   

                foreach ($values as $row) {
                    $configId  = $row[0] ?? null;   
                    $oldPriceD = trim($row[2] ?? '');     
                    $existingG = trim($row[5] ?? '');     
                    $existingJ = trim($row[8] ?? '');     
                    $existingL = trim($row[10] ?? '');    

                    if (!$configId || !is_numeric($configId)) {
                        $this->pushToArrays($colDEF_Updates, $colG_Updates, $colJ_Updates, $colL_Updates, ["", "", ""], $existingG, $existingJ, $existingL);
                        continue;
                    }

                    // Lấy ra model đã Query từ Map O(1) siêu nhanh
                    $config = $configsMap->get($configId);

                    if ($config && $config->color && $config->color->product) {
                        $product = $config->color->product;

                        $configActive = isset($config->active) ? $config->active : 1;
                        $productActive = isset($product->active) ? $product->active : 1;
                        if ($configActive == 0 || $productActive == 0) {
                            $status = "Đã ẩn sản phẩm";
                        } else {
                            $statusMap = [1 => 'Còn hàng', 0 => 'Hết hàng', 2 => 'Hàng sắp về', 3 => 'Vui lòng gọi', 4 => 'Tạm hết hàng'];
                            $status = $statusMap[$product->status] ?? 'Không xác định';
                        }
                        
                        // -------------------------------------------------------------------
                        // XỬ LÝ LINK CHUNG CHO NHÓM SẢN PHẨM CÒN LẠI (RAM, SSD, THANH LÝ)
                        // -------------------------------------------------------------------
                        $linkType = $product->type;
                        $customTypes = ['ram-laptop', 'ram-desktop', 'ssd', 'hang-thanh-ly'];
                        if (in_array($product->type, $customTypes)) {
                            $linkType = 'hang-thanh-ly';
                        }
                        $link = url("/" . $linkType . "/" . $config->slug);
                        // -------------------------------------------------------------------

                        // Tính giá hiển thị thực tế trên Web theo chuẩn good_price:
                        // - good_price == 0: giữ full giá ($config->price_promotion ?: $config->price)
                        // - good_price == 1 hoặc null (chưa set): trừ 1 Promotion mặc định + 1 NoGift (nếu laptop có quà)
                        $pricing = MerchantPricing::calculate($config, $product, $targetedPromos, $noGiftAmount);
                        $dbPrice = $pricing['effective'];
                        $dbPriceFormatStr = $dbPrice > 0 ? number_format($dbPrice, 0, '.', ',') : 'Liên hệ';
                        $outD = $dbPrice > 0 ? "'" . $dbPriceFormatStr : 'Liên hệ';

                        $sheetPriceClean = trim(str_replace("'", "", $oldPriceD));
                        $isPriceChanged = ($sheetPriceClean !== $dbPriceFormatStr);

                        $outG = $existingG;
                        $outJ = $existingJ;
                        $outL = $existingL;

                        if ($isPriceChanged) {
                            $sheetUpdatedCount++;
                            $currentTime = Carbon::now('Asia/Ho_Chi_Minh')->format('d/m/Y H:i:s');
                            
                            $outG = $oldPriceD; 
                            $outJ = $currentTime;
                            $outL = '✅ Đã đồng bộ Giá từ Web';
                        }

                        $this->pushToArrays($colDEF_Updates, $colG_Updates, $colJ_Updates, $colL_Updates, [$outD, $link, $status], $outG, $outJ, $outL);

                    } else {
                        $this->pushToArrays($colDEF_Updates, $colG_Updates, $colJ_Updates, $colL_Updates, ["ID Lỗi/Đã xóa", "", ""], $existingG, $existingJ, "❌ ID Không tồn tại");
                    }
                }

                $this->updateSheetBlock($service, $spreadsheetId, $sheetName, 'D', 'F', $colDEF_Updates); 
                $this->updateSheetColumn($service, $spreadsheetId, $sheetName, 'G', $colG_Updates); 
                $this->updateSheetColumn($service, $spreadsheetId, $sheetName, 'J', $colJ_Updates); 
                $this->updateSheetColumn($service, $spreadsheetId, $sheetName, 'L', $colL_Updates); 

                $totalUpdated += $sheetUpdatedCount;
                if ($sheetUpdatedCount > 0) {
                    $historyDetails[] = "✅ {$sheetName}: Cập nhật giá {$sheetUpdatedCount} SP.";
                }
                
                // Refresh kết nối sau mỗi tab lớn
                DB::reconnect();
            }

            // =========================================================
            // PHASE 2: THÊM MỚI SẢN PHẨM BẰNG CHUNK
            // =========================================================
            $this->info("🔍 Đang quét sản phẩm mới trên Web theo từng đợt (Chunk)...");
            
            $appendData = [
                'laptop' => [], 'laptopnhapkhau' => [], 'mayban' => [], 'spconlai' => [], 'laptopcu' => []
            ];

            $existingIdsMap = array_flip($allExistingIds);
            $newItemsCount = 0;

            Config::with(['color.product.parameter', 'color.product.promotion', 'color.product.gift'])
                ->chunkById(500, function ($configsChunk) use (&$appendData, &$newItemsCount, $existingIdsMap, $targetedPromos, $noGiftAmount) {
                foreach ($configsChunk as $config) {
                    if (isset($existingIdsMap[$config->id])) continue;
                    if (!$config->color || !$config->color->product) continue;
                    
                    $product = $config->color->product;
                    $brandName = ''; 
                    
                    $targetSheet = 'spconlai';
                    if ($product->type == 'may-ban') {
                        $targetSheet = 'mayban';
                    } elseif ($product->type == 'laptop') {
                        $targetSheet = 'laptop'; 
                        foreach($product->parameter as $param) {
                            $val = strtolower($param->slug_value);
                            if (strpos($val, 'laptop-cu') !== false || strpos($val, 'cu') !== false) {
                                $targetSheet = 'laptopcu';
                                break;
                            } elseif (strpos($val, 'nhap-khau') !== false) {
                                $targetSheet = 'laptopnhapkhau';
                                break;
                            }
                        }
                    }

                    $codes = explode(';', $config->masanpham);
                    $pricing = MerchantPricing::calculate($config, $product, $targetedPromos, $noGiftAmount);
                    $dbPrice = $pricing['effective'];
                    $outD = $dbPrice > 0 ? "'" . number_format($dbPrice, 0, '.', ',') : 'Liên hệ';
                    
                    // -------------------------------------------------------------------
                    // XỬ LÝ LINK CHUNG KHI THÊM MỚI SP VÀO SHEET (ĐẶC BIỆT CHO 'spconlai')
                    // -------------------------------------------------------------------
                    $linkType = $product->type;
                    $customTypes = ['ram-laptop', 'ram-desktop', 'ssd', 'hang-thanh-ly'];
                    if (in_array($product->type, $customTypes)) {
                        $linkType = 'hang-thanh-ly';
                    }
                    $link = url("/" . $linkType . "/" . $config->slug);
                    // -------------------------------------------------------------------

                    $statusMap = [1 => 'Còn hàng', 0 => 'Hết hàng', 2 => 'Hàng sắp về', 3 => 'Vui lòng gọi', 4 => 'Tạm hết hàng'];
                    $status = $statusMap[$product->status] ?? 'Không xác định';

                    $newRow = [
                        $brandName,                 // A
                        $config->id,                // B
                        trim($codes[0] ?? ''),      // C
                        $outD,                      // D
                        $link,                      // E
                        $status,                    // F
                        '', '', '',                 // G, H, I
                        Carbon::now('Asia/Ho_Chi_Minh')->format('d/m/Y H:i:s'), // J
                        '',                         // K
                        '✅ Đã thêm mới từ Web'      // L
                    ];

                    for ($i = 1; $i <= 10; $i++) {
                        $newRow[] = trim($codes[$i] ?? '');
                    }

                    $appendData[$targetSheet][] = $newRow;
                    $newItemsCount++;
                }
            });

            if ($newItemsCount > 0) {
                $this->info("✨ Phát hiện {$newItemsCount} sản phẩm mới. Đang đẩy vào Sheet...");
                foreach ($appendData as $sName => $rowsToAppend) {
                    if (count($rowsToAppend) > 0) {
                        $body = new Google_Service_Sheets_ValueRange(['values' => $rowsToAppend]);
                        $service->spreadsheets_values->append($spreadsheetId, $sName . '!A:A', $body, [
                            'valueInputOption' => 'USER_ENTERED',
                            'insertDataOption' => 'INSERT_ROWS'
                        ]);
                        $historyDetails[] = "🌟 {$sName}: Thêm mới " . count($rowsToAppend) . " SP.";
                        $totalUpdated += count($rowsToAppend);
                    }
                }
            }

            // GHI LỊCH SỬ
            $ngayGioVN = Carbon::now('Asia/Ho_Chi_Minh')->format('d/m/Y H:i:s');
            $noiDungLog = "Tổng SP xử lý (Update + Thêm mới): {$totalUpdated}.\nChi tiết:\n" . implode("\n", $historyDetails);
            $thaoTac = "Web -> Sheet (Không đè mã M-V, tự động Thêm SP mới)";

            $logData = [[$ngayGioVN, $noiDungLog, $thaoTac]];
            $logBody = new Google_Service_Sheets_ValueRange(['values' => $logData]);
            $service->spreadsheets_values->append($spreadsheetId, 'lichsu!A:C', $logBody, ['valueInputOption' => 'USER_ENTERED']);

            $this->info("🎉 HOÀN TẤT ĐỒNG BỘ WEB -> SHEET!");

        } catch (\Exception $e) {
            $this->error("❌ Lỗi hệ thống: " . $e->getMessage());
        }

        return 0;
    }

    private function loadTargetedPromotions()
    {
        return Promotion::where('upsale', 0)
            ->whereNotNull('product_arr')
            ->where('product_arr', '!=', '')
            ->orderBy('id', 'asc')
            ->get()
            ->map(function ($p) {
                $cleanStr = str_replace([';', ' ', "\r", "\n"], [',', '', '', ''], (string) $p->product_arr);
                $ids = array_filter(array_map('intval', explode(',', $cleanStr)));
                $p->_config_id_map = array_flip($ids);
                return $p;
            });
    }

    private function loadDefaultNoGiftAmount(): int
    {
        $first = NoGift::orderBy('id', 'asc')->first();
        return $first ? max(0, (int) $first->price) : 0;
    }

    private function pushToArrays(&$colDEF, &$colG, &$colJ, &$colL, $defArray, $g, $j, $l) {
        $colDEF[] = $defArray;
        $colG[] = [$g];
        $colJ[] = [$j];
        $colL[] = [$l];
    }

    private function updateSheetBlock($service, $spreadsheetId, $sheetName, $colStart, $colEnd, $dataArray) {
        if (count($dataArray) == 0) return;
        $range = $sheetName . '!' . $colStart . '2:' . $colEnd . (count($dataArray) + 1);
        $body = new Google_Service_Sheets_ValueRange(['values' => $dataArray]);
        $service->spreadsheets_values->update($spreadsheetId, $range, $body, ['valueInputOption' => 'USER_ENTERED']);
    }

    private function updateSheetColumn($service, $spreadsheetId, $sheetName, $colLetter, $dataArray) {
        if (count($dataArray) == 0) return;
        $range = $sheetName . '!' . $colLetter . '2:' . $colLetter . (count($dataArray) + 1);
        $body = new Google_Service_Sheets_ValueRange(['values' => $dataArray]);
        $service->spreadsheets_values->update($spreadsheetId, $range, $body, ['valueInputOption' => 'USER_ENTERED']);
    }
}