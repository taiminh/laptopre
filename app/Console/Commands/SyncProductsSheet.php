<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Google_Client;
use Google_Service_Sheets;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Model\ParameterProduct;

class SyncProductsSheet extends Command
{
    protected $signature = 'sheet:sync-products {--ram-ssd : Chạy đồng bộ sheet Ram SSD} {--balo : Chạy đồng bộ sheet Túi balo} {--phu-kien : Chạy đồng bộ sheet Linh phụ kiện} {--pin-sac : Chạy đồng bộ sheet Pin Sạc Adapter} {--test : Chỉ chạy test dòng đầu tiên hợp lệ}';
    protected $description = 'Đồng bộ dữ liệu Sản phẩm từ Google Sheet về DB và báo cáo qua email';

    protected $spreadsheetId = '1qO5UoBWYl69sB1s2_PNne1b5nXxmd1HVUQ6wzlkvrBg';

    protected $reportStats = [
        'ram_ssd'       => ['inserted' => 0, 'updated' => 0, 'skipped' => 0],
        'balo'          => ['inserted' => 0, 'updated' => 0, 'skipped' => 0],
        'phu_kien'      => ['inserted' => 0, 'updated' => 0, 'skipped' => 0],
        'pin_sac'       => ['inserted' => 0, 'updated' => 0, 'skipped' => 0],
        'missing_links' => [] 
    ];

    public function handle()
    {
        $runRamSsd  = $this->option('ram-ssd');
        $runBalo    = $this->option('balo');
        $runPhuKien = $this->option('phu-kien');
        $runPinSac  = $this->option('pin-sac');
        $isTest     = $this->option('test');

        if (!$runRamSsd && !$runBalo && !$runPhuKien && !$runPinSac) {
            $this->error("❌ Vui lòng chọn ít nhất 1 tham số: --ram-ssd, --balo, --phu-kien hoặc --pin-sac");
            return 0;
        }

        $this->info("🚀 Bắt đầu quá trình đồng bộ dữ liệu...");
        if ($isTest) {
            $this->warn("🛠 CHẾ ĐỘ TEST ĐƯỢC BẬT: Chỉ chạy 1 dòng dữ liệu hợp lệ đầu tiên của mỗi sheet và in log chi tiết.");
        }

        $client = $this->getGoogleClient();
        if (!$client) return 0;

        $service = new Google_Service_Sheets($client);

        if ($runRamSsd) {
            $this->syncRamSsd($service, $isTest);
        }

        if ($runBalo) {
            $this->syncBalo($service, $isTest);
        }

        if ($runPhuKien) {
            $this->syncPhuKien($service, $isTest);
        }

        if ($runPinSac) {
            $this->syncPinSac($service, $isTest);
        }

        $this->sendReportEmail();

        $this->info("🎉 HOÀN TẤT ĐỒNG BỘ VÀ ĐÃ GỬI BÁO CÁO QUA EMAIL!");
        return 0;
    }

    private function getGoogleClient()
    {
        try {
            $client = new Google_Client();
            $client->setApplicationName('Update Products Sheet');
            $client->setScopes([\Google\Service\Sheets::SPREADSHEETS_READONLY]);
            $client->setAuthConfig(storage_path('app/google-credentials.json'));
            return $client;
        } catch (\Exception $e) {
            $this->error("❌ Lỗi cấu hình Google Client: " . $e->getMessage());
            return null;
        }
    }

    private function syncPinSac($service, $isTest)
    {
        $this->info("🔋 Đang xử lý Sheet: Pin Sạc Adapter...");
        $readRange = 'Pin Sạc Adapter!A3:L'; 

        try {
            $response = $service->spreadsheets_values->get($this->spreadsheetId, $readRange);
            $values = $response->getValues();

            if (empty($values)) {
                $this->error("❌ Sheet Pin Sạc Adapter trống.");
                return;
            }

            $position = 1;
            foreach ($values as $index => $row) {
                $realRowNumber = $index + 3; 
                $masanpham   = trim($row[0] ?? ''); 
                $name        = trim($row[4] ?? ''); 
                $linkWebsite = trim($row[9] ?? ''); 
                $priceRaw    = trim($row[10] ?? '0'); // Giá lấy ở Cột K

                $min_price = (int) preg_replace('/[^0-9]/', '', $priceRaw);

                if ($isTest) {
                    $this->line("🔍 Đang đọc Dòng {$realRowNumber}: Mã [{$masanpham}] - Giá [{$min_price}] - Link [{$linkWebsite}]");
                }

                if (empty($masanpham) || $min_price <= 0) {
                    if ($isTest && !empty($masanpham)) {
                        $this->warn("   -> Bỏ qua dòng {$realRowNumber} vì giá bằng 0 hoặc không hợp lệ.");
                    }
                    $this->reportStats['pin_sac']['skipped']++;
                    continue;
                }

                $productType = 'phu-kien'; // Set mặc định theo yêu cầu

                $linkLower = mb_strtolower($linkWebsite, 'UTF-8');
                $hasLink = (!empty($linkWebsite) && !Str::contains($linkLower, 'chưa có'));

                $existingProduct = DB::table('products')->where('masanpham', $masanpham)->first();

                if ($existingProduct && !$hasLink) {
                    $this->reportStats['missing_links'][] = "[PIN SẠC] Mã: {$masanpham} - Tên: " . $existingProduct->name;
                }

                $sl_inventory = (int) ($row[3] ?? 0);
                $colorName    = trim($row[5] ?? 'Mã Mới'); 
                $vitritonkho  = trim($row[7] ?? ''); 
                $slug         = Str::slug($name);
                $max_price    = (int) round($min_price * 1.2);
                $now          = Carbon::now();

                DB::beginTransaction();
                try {
                    if ($existingProduct) {
                        // CẬP NHẬT
                        $productUpdateData = [
                            'min_price'  => $min_price,
                            'max_price'  => $max_price,
                            'updated_at' => $now
                        ];
                        
                        if (!empty($vitritonkho)) {
                            $productUpdateData['vitritonkho'] = $vitritonkho;
                        }

                        DB::table('products')->where('id', $existingProduct->id)->update($productUpdateData);
                        $productId = $existingProduct->id;

                        // Cập nhật bảng Configs
                        $existingConfig = DB::table('configs')->where('masanpham', $masanpham)->first();
                        if ($existingConfig) {
                            $configUpdateData = [
                                'price'           => $max_price,
                                'price_promotion' => $min_price,
                                'updated_at'      => $now
                            ];
                            
                            if (isset($row[3]) && $row[3] !== '') {
                                $configUpdateData['sl_inventory'] = $sl_inventory;
                            }
                            
                            DB::table('configs')->where('id', $existingConfig->id)->update($configUpdateData);
                        }

                        $this->reportStats['pin_sac']['updated']++;
                        if ($isTest) $this->line("   -> 🔄 Đã cập nhật giá/tồn kho/vị trí Pin Sạc: {$masanpham}");
                    } else {
                        // TẠO MỚI
                        if ($hasLink) {
                            $this->reportStats['pin_sac']['skipped']++;
                            DB::rollBack();
                            if ($isTest) $this->warn("   -> ⏭️ Bỏ qua tạo mới vì sản phẩm đã có link trên sheet.");
                            continue;
                        }

                        $productInsertData = [
                            'masanpham'    => $masanpham,
                            'category_id'  => 1168,
                            'type'         => $productType,
                            'name'         => $name,
                            'header'       => $name,
                            'keyword'      => $name,
                            'slug'         => $slug,
                            'vitritonkho'  => $vitritonkho,
                            'min_price'    => $min_price,
                            'max_price'    => $max_price,
                            'telephone_id' => 6,
                            'condition'    => $position,
                            'point_review' => 0,
                            'count_review' => 0,
                            'active'       => 0,
                            'created_at'   => $now,
                            'updated_at'   => $now
                        ];

                        $productId = DB::table('products')->insertGetId($productInsertData);
                        $this->reportStats['pin_sac']['inserted']++;
                        if ($isTest) $this->line("   -> ✅ Tạo mới Pin Sạc: {$masanpham} (Type: {$productType})");

                        // TẠO PARAMETER CHO PIN SẠC (Id 753 giống hệt yêu cầu)
                        $exists = ParameterProduct::where('product_id', $productId)->where('parameter_id', 753)->first();
                        if (!$exists) {
                            $newParam = new ParameterProduct();
                            $newParam->product_id = $productId;
                            $newParam->parameter_id = 753;
                            $newParam->timestamps = false; 
                            $newParam->save();
                            if ($isTest) $this->line("   -> 🔧 Đã chèn Parameter 753");
                        }

                        // COLORS
                        $colorData = [
                            'name'       => $colorName,
                            'active'     => 1,
                            'updated_at' => $now
                        ];
                        $existingColor = DB::table('colors')->where('product_id', $productId)->first();
                        if ($existingColor) {
                            DB::table('colors')->where('id', $existingColor->id)->update($colorData);
                            $colorId = $existingColor->id;
                        } else {
                            $colorData['code']       = '#000000';
                            $colorData['product_id'] = $productId;
                            $colorData['created_at'] = $now;
                            $colorId = DB::table('colors')->insertGetId($colorData);
                        }

                        // CONFIGS
                        $configInsertData = [
                            'masanpham'       => $masanpham,
                            'name'            => $name,
                            'slug'            => $slug,
                            'price'           => $max_price,
                            'price_promotion' => $min_price,
                            'active'          => 0,
                            'inventory'       => 1,
                            'sl_inventory'    => $sl_inventory,
                            'color_id'        => $colorId,
                            'created_at'      => $now,
                            'updated_at'      => $now
                        ];
                        DB::table('configs')->insert($configInsertData);
                    }

                    DB::commit();

                    if ($isTest) {
                        $this->info("🛑 Pin Sạc: Kết thúc quá trình TEST (Đã chạy thành công dòng {$realRowNumber}).");
                        break;
                    }

                } catch (\Exception $e) {
                    DB::rollBack();
                    $this->error("❌ Lỗi Database tại dòng {$realRowNumber} ({$masanpham}): " . $e->getMessage());
                    Log::error("❌ Lỗi đồng bộ Pin Sạc {$masanpham}: " . $e->getMessage());
                    if ($isTest) break;
                }

                $position++;
            }
        } catch (\Exception $e) {
            $this->error("❌ Lỗi đọc Sheet Pin Sạc: " . $e->getMessage());
        }
    }

    private function syncPhuKien($service, $isTest)
    {
        $this->info("🔌 Đang xử lý Sheet: LINH PHỤ KIỆN...");
        $readRange = 'LINH PHỤ KIỆN!A3:L'; 

        try {
            $response = $service->spreadsheets_values->get($this->spreadsheetId, $readRange);
            $values = $response->getValues();

            if (empty($values)) {
                $this->error("❌ Sheet LINH PHỤ KIỆN trống.");
                return;
            }

            $position = 1;
            foreach ($values as $index => $row) {
                $realRowNumber = $index + 3; 
                $masanpham   = trim($row[0] ?? ''); 
                
                // Đọc tình trạng từ cột B (Index 1)
                $loaiHang    = trim($row[1] ?? ''); 
                $tinhTrang   = trim($row[2] ?? '');
                
                $name        = trim($row[4] ?? ''); 
                $linkWebsite = trim($row[9] ?? ''); 
                $priceRaw    = trim($row[10] ?? '0'); 

                $min_price = (int) preg_replace('/[^0-9]/', '', $priceRaw);

                if ($isTest) {
                    $this->line("🔍 Đang đọc Dòng {$realRowNumber}: Mã [{$masanpham}] - Giá [{$min_price}] - Tình trạng [{$loaiHang}] - Link [{$linkWebsite}]");
                }

                if (empty($masanpham) || $min_price <= 0) {
                    if ($isTest && !empty($masanpham)) {
                        $this->warn("   -> Bỏ qua dòng {$realRowNumber} vì giá bằng 0 hoặc không hợp lệ.");
                    }
                    $this->reportStats['phu_kien']['skipped']++;
                    continue;
                }

                // XỬ LÝ LOẠI HÀNG HÓA VÀ TYPE
                $productType = 'phu-kien'; // Mặc định cho Mới chính hãng, Mới nhập khẩu
                $isOldProduct = false;

                if ($tinhTrang == 'Cũ - dùng tốt' || $tinhTrang == 'Xác máy tính') {
                    $productType = 'hang-thanh-ly';
                    $isOldProduct = true;
                }

                $linkLower = mb_strtolower($linkWebsite, 'UTF-8');
                $hasLink = (!empty($linkWebsite) && !Str::contains($linkLower, 'chưa có'));

                $existingProduct = DB::table('products')->where('masanpham', $masanpham)->first();

                if ($existingProduct && !$hasLink) {
                    $this->reportStats['missing_links'][] = "[PHỤ KIỆN] Mã: {$masanpham} - Tên: " . $existingProduct->name;
                }

                $sl_inventory = (int) ($row[3] ?? 0);
                $colorName    = trim($row[5] ?? 'Mã Mới'); 
                $vitritonkho  = trim($row[7] ?? ''); 
                $slug         = Str::slug($name);
                $max_price    = (int) round($min_price * 1.2);
                $now          = Carbon::now();

                DB::beginTransaction();
                try {
                    if ($existingProduct) {
                        // BỔ SUNG CẬP NHẬT TYPE, GIÁ VÀ VỊ TRÍ, GIỮ NGUYÊN TÊN SẢN PHẨM
                        $productUpdateData = [
                            'type'       => $productType, // Thêm dòng này để update loại hàng lần 2
                            'min_price'  => $min_price,
                            'max_price'  => $max_price,
                            'updated_at' => $now
                        ];
                        
                        if (!empty($vitritonkho)) {
                            $productUpdateData['vitritonkho'] = $vitritonkho;
                        }

                        DB::table('products')->where('id', $existingProduct->id)->update($productUpdateData);
                        $productId = $existingProduct->id;

                        // Cập nhật bảng Configs
                        $existingConfig = DB::table('configs')->where('masanpham', $masanpham)->first();
                        if ($existingConfig) {
                            $configUpdateData = [
                                'price'           => $max_price,
                                'price_promotion' => $min_price,
                                'updated_at'      => $now
                            ];
                            
                            if (isset($row[3]) && $row[3] !== '') {
                                $configUpdateData['sl_inventory'] = $sl_inventory;
                            }
                            
                            DB::table('configs')->where('id', $existingConfig->id)->update($configUpdateData);
                        }

                        $this->reportStats['phu_kien']['updated']++;
                        if ($isTest) $this->line("   -> 🔄 Đã cập nhật giá/tồn kho/vị trí Phụ kiện: {$masanpham}");
                    } else {
                        // NẾU CHƯA TỒN TẠI THÌ TẠO MỚI
                        if ($hasLink) {
                            $this->reportStats['phu_kien']['skipped']++;
                            DB::rollBack();
                            if ($isTest) $this->warn("   -> ⏭️ Bỏ qua tạo mới vì sản phẩm đã có link trên sheet.");
                            continue;
                        }

                        $productInsertData = [
                            'masanpham'    => $masanpham,
                            'category_id'  => 1168,
                            'type'         => $productType, // Đã linh hoạt theo phân loại Cột B
                            'name'         => $name,
                            'header'       => $name,
                            'keyword'      => $name,
                            'slug'         => $slug,
                            'vitritonkho'  => $vitritonkho,
                            'min_price'    => $min_price,
                            'max_price'    => $max_price,
                            'telephone_id' => 6,
                            'condition'    => $position,
                            'point_review' => 0,
                            'count_review' => 0,
                            'active'       => 0,
                            'created_at'   => $now,
                            'updated_at'   => $now
                        ];

                        $productId = DB::table('products')->insertGetId($productInsertData);
                        $this->reportStats['phu_kien']['inserted']++;
                        if ($isTest) $this->line("   -> ✅ Tạo mới Phụ kiện: {$masanpham} (Type: {$productType})");

                        // TẠO PARAMETER CHO PHỤ KIỆN (Chỉ id 753) - Bỏ qua nếu là Cũ dùng tốt
                        if (!$isOldProduct) {
                            $exists = ParameterProduct::where('product_id', $productId)->where('parameter_id', 753)->first();
                            if (!$exists) {
                                $newParam = new ParameterProduct();
                                $newParam->product_id = $productId;
                                $newParam->parameter_id = 753;
                                $newParam->timestamps = false; 
                                $newParam->save();
                                if ($isTest) $this->line("   -> 🔧 Đã chèn Parameter 753");
                            }
                        } else {
                            if ($isTest) $this->line("   -> ⏭️ Bỏ qua tạo Parameter 753 vì là Hàng thanh lý");
                        }

                        // COLORS
                        $colorData = [
                            'name'       => $colorName,
                            'active'     => 1,
                            'updated_at' => $now
                        ];
                        $existingColor = DB::table('colors')->where('product_id', $productId)->first();
                        if ($existingColor) {
                            DB::table('colors')->where('id', $existingColor->id)->update($colorData);
                            $colorId = $existingColor->id;
                        } else {
                            $colorData['code']       = '#000000';
                            $colorData['product_id'] = $productId;
                            $colorData['created_at'] = $now;
                            $colorId = DB::table('colors')->insertGetId($colorData);
                        }

                        // CONFIGS
                        $configInsertData = [
                            'masanpham'       => $masanpham,
                            'name'            => $name,
                            'slug'            => $slug,
                            'price'           => $max_price,
                            'price_promotion' => $min_price,
                            'active'          => 0,
                            'inventory'       => 1,
                            'sl_inventory'    => $sl_inventory,
                            'color_id'        => $colorId,
                            'created_at'      => $now,
                            'updated_at'      => $now
                        ];
                        DB::table('configs')->insert($configInsertData);
                    }

                    DB::commit();

                    if ($isTest) {
                        $this->info("🛑 Phụ kiện: Kết thúc quá trình TEST (Đã chạy thành công dòng {$realRowNumber}).");
                        break;
                    }

                } catch (\Exception $e) {
                    DB::rollBack();
                    $this->error("❌ Lỗi Database tại dòng {$realRowNumber} ({$masanpham}): " . $e->getMessage());
                    Log::error("❌ Lỗi đồng bộ Phụ kiện {$masanpham}: " . $e->getMessage());
                    if ($isTest) break;
                }

                $position++;
            }
        } catch (\Exception $e) {
            $this->error("❌ Lỗi đọc Sheet LINH PHỤ KIỆN: " . $e->getMessage());
        }
    }

    private function syncBalo($service, $isTest)
    {
        $this->info("📦 Đang xử lý Sheet: Túi balo...");
        $readRange = 'Túi balo!A3:L'; 

        try {
            $response = $service->spreadsheets_values->get($this->spreadsheetId, $readRange);
            $values = $response->getValues();

            if (empty($values)) {
                $this->error("❌ Sheet Túi balo trống.");
                return;
            }

            $position = 1;
            foreach ($values as $index => $row) {
                $realRowNumber = $index + 3; 
                $masanpham   = trim($row[0] ?? ''); 
                $name        = trim($row[4] ?? ''); 
                $linkWebsite = trim($row[9] ?? ''); 
                $priceRaw    = trim($row[10] ?? '0'); 

                $min_price = (int) preg_replace('/[^0-9]/', '', $priceRaw);

                if ($isTest) {
                    $this->line("🔍 Đang đọc Dòng {$realRowNumber}: Mã [{$masanpham}] - Giá [{$min_price}] - Link [{$linkWebsite}]");
                }

                if (empty($masanpham) || $min_price <= 0) {
                    if ($isTest && !empty($masanpham)) {
                        $this->warn("   -> Bỏ qua dòng {$realRowNumber} vì giá bằng 0 hoặc không hợp lệ.");
                    }
                    $this->reportStats['balo']['skipped']++;
                    continue;
                }

                $linkLower = mb_strtolower($linkWebsite, 'UTF-8');
                $hasLink = (!empty($linkWebsite) && !Str::contains($linkLower, 'chưa có'));

                $existingProduct = DB::table('products')->where('masanpham', $masanpham)->first();

                if ($existingProduct && !$hasLink) {
                    $this->reportStats['missing_links'][] = "[BALO] Mã: {$masanpham} - Tên: " . $existingProduct->name;
                }

                $sl_inventory = (int) ($row[3] ?? 0);
                $colorName    = trim($row[5] ?? 'Mã Mới'); 
                $vitritonkho  = trim($row[7] ?? ''); 
                $slug         = Str::slug($name);
                $max_price    = (int) round($min_price * 1.2);
                $now          = Carbon::now();

                DB::beginTransaction();
                try {
                    if ($existingProduct) {
                        $productUpdateData = [
                            'min_price'  => $min_price,
                            'max_price'  => $max_price,
                            'updated_at' => $now
                        ];

                        DB::table('products')->where('id', $existingProduct->id)->update($productUpdateData);
                        $productId = $existingProduct->id;
                        $this->reportStats['balo']['updated']++;
                        if ($isTest) $this->line("   -> 🔄 Đã cập nhật lại giá Balo: {$masanpham}");
                    } else {
                        if ($hasLink) {
                            $this->reportStats['balo']['skipped']++;
                            DB::rollBack();
                            if ($isTest) $this->warn("   -> ⏭️ Bỏ qua tạo mới vì sản phẩm đã có link trên sheet.");
                            continue;
                        }

                        $productInsertData = [
                            'masanpham'    => $masanpham,
                            'category_id'  => 1168,
                            'type'         => 'phu-kien',
                            'name'         => $name,
                            'header'       => $name,
                            'keyword'      => $name,
                            'slug'         => $slug,
                            'vitritonkho'  => $vitritonkho,
                            'min_price'    => $min_price,
                            'max_price'    => $max_price,
                            'telephone_id' => 6,
                            'condition'    => $position,
                            'point_review' => 0,
                            'count_review' => 0,
                            'active'       => 0,
                            'created_at'   => $now,
                            'updated_at'   => $now
                        ];

                        $productId = DB::table('products')->insertGetId($productInsertData);
                        $this->reportStats['balo']['inserted']++;
                        if ($isTest) $this->line("   -> ✅ Tạo mới Balo: {$masanpham} (ID: {$productId})");
                    }

                    $params = [753, 758];
                    foreach ($params as $pId) {
                        $exists = ParameterProduct::where('product_id', $productId)->where('parameter_id', $pId)->first();
                        if (!$exists) {
                            $newParam = new ParameterProduct();
                            $newParam->product_id = $productId;
                            $newParam->parameter_id = $pId;
                            $newParam->timestamps = false; 
                            $newParam->save();
                            if ($isTest) $this->line("   -> 🔧 Đã chèn Parameter {$pId}");
                        }
                    }

                    $colorData = [
                        'name'       => $colorName,
                        'active'     => 1,
                        'updated_at' => $now
                    ];
                    $existingColor = DB::table('colors')->where('product_id', $productId)->first();
                    if ($existingColor) {
                        DB::table('colors')->where('id', $existingColor->id)->update($colorData);
                        $colorId = $existingColor->id;
                    } else {
                        $colorData['code']       = '#000000';
                        $colorData['product_id'] = $productId;
                        $colorData['created_at'] = $now;
                        $colorId = DB::table('colors')->insertGetId($colorData);
                    }

                    $existingConfig = DB::table('configs')->where('masanpham', $masanpham)->first();
                    if ($existingConfig) {
                        $configUpdateData = [
                            'price'           => $max_price,
                            'price_promotion' => $min_price,
                            'sl_inventory'    => $sl_inventory,
                            'updated_at'      => $now
                        ];
                        DB::table('configs')->where('id', $existingConfig->id)->update($configUpdateData);
                    } else {
                        $configInsertData = [
                            'masanpham'       => $masanpham,
                            'name'            => $name,
                            'slug'            => $slug,
                            'price'           => $max_price,
                            'price_promotion' => $min_price,
                            'active'          => 0,
                            'inventory'       => 1,
                            'sl_inventory'    => $sl_inventory,
                            'color_id'        => $colorId,
                            'created_at'      => $now,
                            'updated_at'      => $now
                        ];
                        DB::table('configs')->insert($configInsertData);
                    }

                    DB::commit();

                    if ($isTest) {
                        $this->info("🛑 Balo: Kết thúc quá trình TEST (Đã chạy thành công dòng {$realRowNumber}).");
                        break;
                    }

                } catch (\Exception $e) {
                    DB::rollBack();
                    $this->error("❌ Lỗi Database tại dòng {$realRowNumber} ({$masanpham}): " . $e->getMessage());
                    Log::error("❌ Lỗi đồng bộ Balo {$masanpham}: " . $e->getMessage());
                    if ($isTest) break;
                }

                $position++;
            }
        } catch (\Exception $e) {
            $this->error("❌ Lỗi đọc Sheet Túi balo: " . $e->getMessage());
        }
    }

    private function syncRamSsd($service, $isTest)
    {
        $this->info("💾 Đang xử lý Sheet: Ram SSD Laptop...");
        $readRange = 'Ram SSD Laptop!A3:K'; 

        try {
            $response = $service->spreadsheets_values->get($this->spreadsheetId, $readRange);
            $values = $response->getValues();

            if (empty($values)) {
                $this->error("❌ Sheet Ram SSD trống.");
                return;
            }

            $position = 1;
            foreach ($values as $index => $row) {
                $masanpham = trim($row[0] ?? '');
                $priceRaw  = trim($row[10] ?? '0');
                $min_price = (int) preg_replace('/[^0-9]/', '', $priceRaw);

                if (empty($masanpham) || $min_price <= 0) {
                    $this->reportStats['ram_ssd']['skipped']++;
                    continue; 
                }

                $typeRaw      = trim($row[1] ?? ''); 
                $type         = Str::slug($typeRaw);
                $param        = trim($row[2] ?? '');
                $sl_inventory = (int) ($row[3] ?? 0);
                $name         = trim($row[4] ?? '');
                $slug         = Str::slug($name);
                $vitritonkho  = trim($row[7] ?? '');
                $max_price    = (int) round($min_price * 1.2);
                $now          = Carbon::now();

                DB::beginTransaction();
                try {
                    $productData = [
                        'type'         => $type,
                        'param'        => $param,
                        'name'         => $name,
                        'header'       => $name,
                        'keyword'      => $name,
                        'slug'         => $slug,
                        'vitritonkho'  => $vitritonkho,
                        'min_price'    => $min_price,
                        'max_price'    => $max_price,
                        'telephone_id' => 6,
                        'condition'    => $position,
                        'updated_at'   => $now
                    ];

                    $existingProduct = DB::table('products')->where('masanpham', $masanpham)->first();

                    if ($existingProduct) {
                        DB::table('products')->where('id', $existingProduct->id)->update($productData);
                        $productId = $existingProduct->id;
                        $this->reportStats['ram_ssd']['updated']++;
                        if ($isTest) $this->line("   -> 🔄 Đã cập nhật Ram/SSD: {$masanpham}");
                    } else {
                        $productData['masanpham']    = $masanpham;
                        $productData['point_review'] = 0;
                        $productData['count_review'] = 0;
                        $productData['active']       = 0;
                        $productData['created_at']   = $now;

                        $productId = DB::table('products')->insertGetId($productData);
                        $this->reportStats['ram_ssd']['inserted']++;
                        if ($isTest) $this->line("   -> ✅ Tạo mới Ram/SSD: {$masanpham}");
                    }

                    $colorData = [
                        'name'       => 'Màu đen',
                        'active'     => 1,
                        'updated_at' => $now
                    ];
                    $existingColor = DB::table('colors')->where('product_id', $productId)->where('code', '#000000')->first();

                    if ($existingColor) {
                        DB::table('colors')->where('id', $existingColor->id)->update($colorData);
                        $colorId = $existingColor->id;
                    } else {
                        $colorData['code']       = '#000000';
                        $colorData['product_id'] = $productId;
                        $colorData['created_at'] = $now;
                        $colorId = DB::table('colors')->insertGetId($colorData);
                    }

                    $configData = [
                        'name'            => $name,
                        'slug'            => $slug,
                        'price'           => $max_price,
                        'price_promotion' => $min_price,
                        'active'          => 0,
                        'inventory'       => 1,
                        'sl_inventory'    => $sl_inventory,
                        'color_id'        => $colorId,
                        'updated_at'      => $now
                    ];
                    $existingConfig = DB::table('configs')->where('masanpham', $masanpham)->first();

                    if ($existingConfig) {
                        DB::table('configs')->where('id', $existingConfig->id)->update($configData);
                    } else {
                        $configData['masanpham']  = $masanpham;
                        $configData['created_at'] = $now;
                        DB::table('configs')->insert($configData);
                    }

                    DB::commit();

                    if ($isTest) {
                        $this->info("🛑 Ram SSD: Kết thúc quá trình TEST.");
                        break; 
                    }

                } catch (\Exception $e) {
                    DB::rollBack();
                    $this->error("❌ Lỗi Database tại dòng {$masanpham}: " . $e->getMessage());
                    if ($isTest) break;
                }

                $position++;
            }
        } catch (\Exception $e) {
            $this->error("❌ Lỗi đọc Sheet Ram SSD: " . $e->getMessage());
        }
    }

    private function sendReportEmail()
    {
        $subject = '[Laptopre.vn] Báo cáo Cronjob Đồng bộ Sản Phẩm từ Google Sheet';
        $time = now()->format('H:i:s d/m/Y');

        $body = "Hệ thống đã chạy Cronjob đồng bộ lúc {$time}.\n\n";

        $body .= "--- THỐNG KÊ SHEET RAM/SSD ---\n";
        $body .= "- Tạo mới: {$this->reportStats['ram_ssd']['inserted']} SP\n";
        $body .= "- Cập nhật: {$this->reportStats['ram_ssd']['updated']} SP\n";
        $body .= "- Bỏ qua (Trống/Lỗi): {$this->reportStats['ram_ssd']['skipped']} dòng\n\n";

        $body .= "--- THỐNG KÊ SHEET TÚI BALO ---\n";
        $body .= "- Tạo mới: {$this->reportStats['balo']['inserted']} SP\n";
        $body .= "- Cập nhật Giá/SL: {$this->reportStats['balo']['updated']} SP\n";
        $body .= "- Bỏ qua (Trống/Đã đưa lên Web): {$this->reportStats['balo']['skipped']} dòng\n\n";

        $body .= "--- THỐNG KÊ SHEET LINH PHỤ KIỆN ---\n";
        $body .= "- Tạo mới: {$this->reportStats['phu_kien']['inserted']} SP\n";
        $body .= "- Cập nhật (Giá/Tồn kho/Vị trí): {$this->reportStats['phu_kien']['updated']} SP\n";
        $body .= "- Bỏ qua (Trống/Đã đưa lên Web): {$this->reportStats['phu_kien']['skipped']} dòng\n\n";

        $body .= "--- THỐNG KÊ SHEET PIN SẠC ADAPTER ---\n";
        $body .= "- Tạo mới: {$this->reportStats['pin_sac']['inserted']} SP\n";
        $body .= "- Cập nhật (Giá/Tồn kho/Vị trí): {$this->reportStats['pin_sac']['updated']} SP\n";
        $body .= "- Bỏ qua (Trống/Đã đưa lên Web): {$this->reportStats['pin_sac']['skipped']} dòng\n\n";

        $body .= "--- ⚠️ CÁC SẢN PHẨM CẦN CHÚ Ý (Đã có trong DB nhưng Sheet chưa có link) ---\n";
        if (count($this->reportStats['missing_links']) > 0) {
            foreach ($this->reportStats['missing_links'] as $item) {
                $body .= "- {$item}\n";
            }
        } else {
            $body .= "Không có sản phẩm nào thuộc diện này.\n";
        }

        try {
            Mail::raw($body, function ($message) use ($subject) {
                $message->to('taiembkdn@gmail.com')->subject($subject);
            });
            $this->info("📧 Đã gửi email báo cáo thành công.");
        } catch (\Exception $e) {
            $this->error("❌ Lỗi gửi email: " . $e->getMessage());
        }
    }
}