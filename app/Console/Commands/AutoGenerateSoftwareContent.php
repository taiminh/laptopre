<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Model\Config;

class AutoGenerateSoftwareContent extends Command
{
    // Cú pháp để chạy command: php artisan content:generate-software
    protected $signature = 'content:generate-software';
    protected $description = 'Dùng Gemini tạo bài viết SEO cho Phần mềm bản quyền, phân tích tính năng, chèn 1 ảnh đại diện';

    public function handle()
    {
        $this->info("🚀 Bắt đầu tạo Content SEO cho Phần Mềm Bản Quyền...");

        // 1. Truy vấn Config -> Color -> Product
        $configs = Config::with(['color.product'])
            ->whereHas('color.product', function ($query) {
                $query->where('type', 'phan-mem');
            })
            ->where(function ($query) {
                // Chỉ lấy những cấu hình chưa có nội dung
                $query->whereNull('description')
                      ->orWhere('description', '');
            })
            ->limit(10) // Chạy mỗi lần 5 bài để tránh timeout API
            ->get();

        if ($configs->isEmpty()) {
            $this->info('🎉 Không tìm thấy phần mềm nào cần viết bài (hoặc đã viết xong hết)!');
            return 0;
        }

        foreach ($configs as $config) {
            $this->info("⏳ Đang xử lý phần mềm: " . $config->name);

            $name = $config->name;
            $product = $config->color->product ?? null;
            
            if (!$product) {
                $this->error("❌ Không tìm thấy Product liên kết cho: " . $name);
                continue;
            }

            // Lấy thông số (nếu có)
            $specs = strip_tags($config->short_param ?? $config->long_param ?? 'Phần mềm chính hãng, bản quyền trọn đời/hàng năm.');

            // =====================================================================
            // BƯỚC 1: XỬ LÝ HÌNH ẢNH ĐẠI DIỆN TỪ PRODUCT
            // =====================================================================
            $htmlImageBlock = "";
            $placeholder = "[CHÈN_ẢNH_PHẦN_MỀM]";

            if (!empty($product->picture)) {
                $imgSrc = "/upload/" . ltrim($product->picture, '/');
                $altText = "Bản quyền phần mềm " . $name . " chính hãng";

                $htmlImageBlock = <<<HTML
                <figure class="seo-img-box" style="text-align:center; margin: 25px 0;">
                    <img alt="{$altText}" src="{$imgSrc}" style="max-width:85%; border-radius:8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                    <figcaption style="font-style:italic; color:#666; margin-top:8px; font-size:14.5px;">Phần mềm {$name} chính hãng tại Thanh Hương Technology.</figcaption>
                </figure>
HTML;
            }

            // =====================================================================
            // BƯỚC 2: BUILD PROMPT & GỌI GEMINI
            // =====================================================================
            $prompt = $this->buildPrompt($name, $specs, $placeholder);
            $aiContent = $this->callGemini($prompt);

            if ($aiContent) {
                // BƯỚC 3: REPLACE CÁC PLACEHOLDER ẢNH VÀO BÀI VIẾT
                if ($htmlImageBlock !== "") {
                    $aiContent = str_replace($placeholder, $htmlImageBlock, $aiContent);
                } else {
                    $aiContent = str_replace($placeholder, "", $aiContent); // Xóa nếu không có ảnh
                }

                // BẮT ĐẦU TRANSACTION ĐỂ ĐẢM BẢO DỮ LIỆU ĐỒNG BỘ
                DB::beginTransaction();
                try {
                    // Lưu nội dung vào Config
                    $config->description = $aiContent;
                    $config->update();

                    // Cập nhật Product sang active = 1 và status = 1
                    $product->update([
                        'active' => 1, 
                        'status' => 1
                    ]);

                    DB::commit();
                    $this->info("✅ Đã viết bài, chèn ảnh và Active phần mềm: " . $name);
                } catch (\Exception $e) {
                    DB::rollBack();
                    $this->error("❌ Lỗi khi lưu vào Database: " . $e->getMessage());
                }

            } else {
                $this->error("❌ Lỗi khi tạo bài viết cho: " . $name);
            }
        }

        $this->info("🎯 Hoàn thành lứa chạy 5 bài viết phần mềm!");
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

    private function buildPrompt($name, $specs, $placeholder)
    {
        return <<<PROMPT
        Bạn là một chuyên gia IT và Chuyên viên tư vấn Giải pháp phần mềm (Software Consultant) với 10 năm kinh nghiệm làm SEO.

        NHIỆM VỤ: 
        Hãy viết một bài viết giới thiệu chi tiết, chuẩn SEO nhằm thuyết phục khách hàng mua bản quyền phần mềm: "{$name}".

        THÔNG TIN ĐẦU VÀO:
        - Tên phần mềm: {$name}
        - Thông tin tham khảo: {$specs}
        - Nhà phân phối: Thanh Hương Technology (Laptopre.vn)
        - Khu vực mục tiêu: Toàn quốc (Việt Nam)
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
        1. Độ dài: Khoảng 700 - 1000 từ, hành văn chuyên nghiệp, đánh trúng tâm lý người dùng muốn bảo vệ dữ liệu và tôn trọng bản quyền.
        2. Từ khóa: Chèn tự nhiên các từ khóa: "{$name} chính hãng", "mua bản quyền {$name}", "Thanh Hương Technology".
        3. Dàn ý bắt buộc:
           - Giới thiệu tổng quan: Phần mềm {$name} là gì? Nó giúp giải quyết vấn đề gì cho cá nhân/doanh nghiệp?
           - Tại sao nên sử dụng {$name} bản quyền thay vì crack/lậu? (Đánh mạnh vào bảo mật dữ liệu, an toàn trước Ransomware/Virus, được update tính năng mới nhất, hợp pháp cho doanh nghiệp).
           
           {$placeholder}
           
           - Phân tích các tính năng nổi bật và lợi ích cốt lõi của phần mềm này.
           - Mua phần mềm bản quyền tại Thanh Hương Technology bạn được gì? (Cam kết chính hãng 100%, xuất hóa đơn VAT đầy đủ, hỗ trợ cài đặt từ xa/trực tiếp, kích hoạt nhanh chóng).
           - Thông tin liên hệ và hệ thống cửa hàng.

        LƯU Ý CHÈN ẢNH:
        - Giữa bài viết (sau phần tại sao nên dùng bản quyền), hãy chèn CHÍNH XÁC đoạn mã này: {$placeholder} . Tuyệt đối không tự viết thẻ <img>.

        QUY TẮC HIỂN THỊ HTML (BẮT BUỘC):
        - CHỈ xuất ra mã HTML bao gồm các thẻ: <h2>, <h3>, <h4>, <p>, <strong>, <ul>, <li>.
        - TUYỆT ĐỐI KHÔNG sử dụng thẻ <h1> (thẻ <h1> đã được đặt ngoài giao diện trang).
        - KHÔNG bọc nội dung trong thẻ markdown ```html.
PROMPT;
    }
}