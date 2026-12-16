<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Model\Config;

class AutoGenerateConfigContent extends Command
{
    protected $signature = 'content:generate-pc-config';
    protected $description = 'Dùng Gemini tạo bài viết SEO chi tiết cho Cấu hình PC, phân tích CPU, GPU, Main, chèn tối đa 5 ảnh';

    public function handle()
    {
        $this->info("🚀 Bắt đầu tạo Content SEO cho Cấu hình Máy Bàn (THPC)...");

        // 1. Truy vấn Config -> Color -> Product
        $configs = Config::with(['color.product', 'color.picture'])
            ->whereHas('color.product', function ($query) {
                $query->where('type', 'may-ban')
                      ->where('status', 1)
                      ->where('flash_sale', 1);
            })
            ->where(function ($query) {
                // Chỉ lấy những cấu hình chưa có nội dung
                $query->whereNull('description')
                      ->orWhere('description', '');
            })
            ->limit(5) // Chạy mỗi lần 5 cấu hình để tránh timeout
            ->get();

        if ($configs->isEmpty()) {
            $this->info('🎉 Không tìm thấy cấu hình máy bàn nào cần viết bài (hoặc đã viết xong hết)!');
            return 0;
        }

        foreach ($configs as $config) {
            $this->info("⏳ Đang xử lý cấu hình: " . $config->name);

            $name = $config->name;
            
            // Lấy thông số kỹ thuật (nếu có) để mớm cho AI viết chuẩn hơn
            $specs = strip_tags($config->short_param ?? $config->long_param ?? 'Cấu hình mạnh mẽ đáp ứng nhu cầu cao.');

            // =====================================================================
            // BƯỚC 1: XỬ LÝ LẤY TỐI ĐA 5 HÌNH ẢNH TỪ COLOR -> PICTURE
            // =====================================================================
            $pictures = $config->color->picture->take(5);
            $placeholders = [];
            $htmlBlocks = [];

            if ($pictures->count() > 0) {
                foreach ($pictures as $index => $pic) {
                    $imgIndex = $index + 1;
                    $placeholder = "[CHÈN_ẢNH_{$imgIndex}]";
                    $placeholders[] = $placeholder;

                    $imgSrc = "/upload/" . ltrim($pic->url, '/');
                    $altText = "Cận cảnh linh kiện " . $name . " - THPC";

                    $htmlBlocks[] = <<<HTML
                    <figure class="seo-img-box" style="text-align:center; margin: 25px 0;">
                        <img alt="{$altText}" src="{$imgSrc}" style="max-width:85%; border-radius:8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                        <figcaption style="font-style:italic; color:#666; margin-top:8px; font-size:14.5px;">Cận cảnh thiết kế và linh kiện của bộ PC {$name} tại THPC.</figcaption>
                    </figure>
HTML;
                }
            }

            // =====================================================================
            // BƯỚC 2: BUILD PROMPT & GỌI GEMINI
            // =====================================================================
            $prompt = $this->buildPrompt($name, $specs, $placeholders);
            $aiContent = $this->callGemini($prompt);

            if ($aiContent) {
                // BƯỚC 3: REPLACE CÁC PLACEHOLDER ẢNH VÀO BÀI VIẾT
                if (count($placeholders) > 0) {
                    $aiContent = str_replace($placeholders, $htmlBlocks, $aiContent);
                }

                // BẮT ĐẦU TRANSACTION ĐỂ ĐẢM BẢO DỮ LIỆU ĐỒNG BỘ
                DB::beginTransaction();
                try {
                    // Lưu nội dung vào Config
                    $config->description = $aiContent;
                    $config->update();

                    // Cập nhật Product sang active = 1
                    $product = $config->color->product;
                    if ($product) {
                        $product->update(['active' => 1, 'status' => 1]);
                    }

                    DB::commit();
                    $this->info("✅ Đã viết, chèn ảnh và Active sản phẩm cho: " . $name);
                } catch (\Exception $e) {
                    DB::rollBack();
                    $this->error("❌ Lỗi khi lưu vào Database: " . $e->getMessage());
                }

            } else {
                $this->error("❌ Lỗi khi tạo bài viết cho: " . $name);
            }
        }

        $this->info("🎯 Hoàn thành lứa chạy 5 cấu hình máy bàn!");
        return 0;
    }

    private function callGemini($prompt)
    {
        try {
            $apiKey = env('GEMINI_API_KEY');

            $res = Http::timeout(120)->post(
                "https://generativelanguage.googleapis.com/v1/models/gemini-3.5-flash:generateContent?key=" . $apiKey,
                [
                    "contents" => [
                        [
                            "parts" => [
                                ["text" => $prompt]
                            ]
                        ]
                    ],
                    "generationConfig" => [
                        "temperature" => 0.7, 
                    ]
                ]
            );

            if (!$res->successful()) {
                Log::error("Gemini API lỗi: " . $res->body());
                return null;
            }

            $output = @$res['candidates'][0]['content']['parts'][0]['text'] ?? null;

            if ($output) {
                // Dọn dẹp rác markdown
                $output = str_replace(["```html", "```"], "", $output);
                return trim($output);
            }

            return null;

        } catch (\Exception $e) {
            Log::error("Lỗi ngoại lệ khi gọi Gemini: " . $e->getMessage());
            return null;
        }
    }

    private function buildPrompt($name, $specs, $placeholders)
    {
        $placeholderString = implode("\n", $placeholders);
        $placeholderInstruction = "";

        if (count($placeholders) > 0) {
            $placeholderInstruction = <<<TEXT
            YÊU CẦU CHÈN ẢNH (RẤT QUAN TRỌNG):
            Bạn được cấp các mã placeholder sau đại diện cho hình ảnh linh kiện (Case, CPU, GPU, Mainboard...):
            {$placeholderString}
            Hãy LỒNG GHÉP TỰ NHIÊN các mã này vào bài viết, đặt chúng nằm giữa các đoạn văn (sau thẻ </p>) khi bạn đang phân tích về thiết kế Case, sức mạnh CPU, Card đồ họa (GPU), hoặc Mainboard. Không dùng thẻ <img>, chỉ in ra chính xác mã chữ đó.
TEXT;
        }

        return <<<PROMPT
        Bạn là một chuyên gia Build PC (PC Builder) và làm SEO với 10 năm kinh nghiệm. 

        NHIỆM VỤ: 
        Hãy viết một bài viết đánh giá chi tiết, chuẩn SEO về bộ cấu hình máy tính bàn: "{$name}".

        THÔNG TIN ĐẦU VÀO:
        - Tên bộ máy: {$name}
        - Thông số tham khảo: {$specs}
        - Thương hiệu: THPC (Viết tắt của Thanh Hương PC).
        - Khu vực mục tiêu: Toàn quốc
        - Hệ thống chi nhánh Laptopre.vn (Thanh Hương Technology): 
            Cửa hàng Đà Nẵng
            Số 24 Thái Thị Bôi - phường Thanh Khê
            096 888 63 63
            Số 143 Hàm Nghi - phường Thanh Khê
            0949 12 1368

            Cửa hàng TP. HCM
            Số 51, đường A4, phường Bảy Hiền
            0345 674 889

            Cửa hàng Hà Nội
            Số 22 ngõ 178 Thái Hà, phường Đống Đa
            096 9936 777

        YÊU CẦU NỘI DUNG VÀ CẤU TRÚC:
        1. Độ dài: Khoảng 800 - 1200 từ, hành văn sắc bén, phân tích như một dân chơi công nghệ chuyên nghiệp.
        2. Từ khóa: Chèn "{$name}" và "Thanh Hương PC" tự nhiên vào tiêu đề h2 và rải rác.
        3. Dàn ý bắt buộc:
           - Giới thiệu tổng quan sức mạnh bộ PC {$name}. Nó sinh ra để làm gì? (Gaming AAA, Thiết kế đồ họa 3D, Render, hay văn phòng cao cấp).
           - Đánh giá chi tiết sức mạnh linh kiện:
             + Bộ vi xử lý (CPU) và Bo mạch chủ (Mainboard).
             + Xử lý đồ họa (GPU) và khả năng chiến game / render.
             + Vỏ máy (Case) và Hệ thống tản nhiệt (Khí / Nước).
             + RAM và Ổ cứng lưu trữ.
           - Tại sao nên Build PC / Mua máy {$name} tại Thanh Hương? (Cam kết linh kiện chính hãng mới 100%, bảo hành tận nơi, đi dây cáp gọn gàng đẹp mắt).
           - Hệ thống cửa hàng:
                
        {$placeholderInstruction}

        QUY TẮC HIỂN THỊ HTML (BẮT BUỘC):
        - CHỈ xuất ra mã HTML bao gồm các thẻ: <h2>, <h3>, <h4>, <p>, <strong>, <ul>, <li>.
        - TUYỆT ĐỐI KHÔNG sử dụng thẻ <h1> (thẻ <h1> đã được đặt ngoài giao diện trang).
        - KHÔNG bọc nội dung trong thẻ markdown ```html.
PROMPT;
    }
}