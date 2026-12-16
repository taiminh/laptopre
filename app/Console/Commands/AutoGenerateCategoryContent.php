<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Model\Category;
use App\Model\Product;

class AutoGenerateCategoryContent extends Command
{
    protected $signature = 'content:generate-category';
    protected $description = 'Tự động dùng Gemini tạo bài viết SEO HTML cho 5 danh mục laptop, chèn ảnh động từ Database';

    public function handle()
    {
        $this->info("🚀 Bắt đầu tự động viết Content SEO bằng Gemini...");

        // 1. Lấy 5 danh mục laptop chưa có nội dung (hoặc rỗng)
        $categories = Category::with('picture')->where('type', 'may-ban')->where('page', 1)
            ->where(function ($query) {
                $query->whereNull('content')
                      ->orWhere('content', '');
            })
            ->limit(5)
            ->get();

        if ($categories->isEmpty()) {
            $this->info('🎉 Đã hoàn thành viết bài cho tất cả danh mục máy bàn, không còn trang nào trống!');
            return 0;
        }

        foreach ($categories as $category) {
            $this->info("⏳ Đang xử lý trang: " . $category->name);

            // =====================================================================
            // BƯỚC 1: CHUẨN BỊ 3 KHỐI HTML ẢNH TỪ DỮ LIỆU THẬT DƯỚI BACKEND
            // =====================================================================
            $name = $category->name;

            // ẢNH 1: Lấy ảnh đại diện của sản phẩm đầu tiên thuộc danh mục này
            // (Lọc theo tên danh mục, ví dụ: 'Dell', 'Asus'...)
            $brandKeyword = trim(str_replace(['PC', 'pc', 'Mới', 'mới'], '', $name));
            $firstProduct = Product::where('active', 1)
                ->where('type', 'like', '%may-ban%')
                ->where('name', 'like', '%' . $brandKeyword . '%')
                ->first();

            $img1_src = ($firstProduct && @$firstProduct->color->first()->picture->first()->url) 
                        ? "/upload/" . $firstProduct->color->first()->picture->first()->url
                        : "/templates/laptopre/assets/images/default-pc.jpg"; // Chỗ để ảnh dự phòng nếu ko có sản phẩm
            
            $img1_html = <<<HTML
            <figure class="seo-img-box" style="text-align:center; margin: 25px 0;">
                <img alt="{$name} hiệu năng mạnh mẽ" src="{$img1_src}" style="max-width:85%; border-radius:8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                <figcaption style="font-style:italic; color:#666; margin-top:8px; font-size:14.5px;">{$name} mang lại hiệu năng mạnh mẽ, đáp ứng xuất sắc mọi tác vụ.</figcaption>
            </figure>
HTML;

            // ẢNH 2: Lấy Random 1 ảnh từ bảng pictures của Category (Banner khuyến mãi)
            $img2_src = "/templates/laptopre/assets/images/banner-khuyen-mai-default.jpg"; // Ảnh dự phòng mặc định
            if ($category->picture && $category->picture->count() > 0) {
                // Lấy random 1 tấm ảnh
                $randomPic = $category->picture->random();
                if ($randomPic && $randomPic->url) {
                    $img2_src = "/upload/" . $randomPic->url;
                }
            }

            $img2_html = <<<HTML
            <figure class="seo-img-box" style="text-align:center; margin: 25px 0;">
                <img alt="Khuyến mãi {$name}" src="{$img2_src}" style="max-width:100%; border-radius:8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                <figcaption style="font-style:italic; color:#666; margin-top:8px; font-size:14.5px;">Tận hưởng các chương trình ưu đãi và khuyến mãi hấp dẫn khi mua {$name}.</figcaption>
            </figure>
HTML;

            $img3_html = <<<HTML
            <figure class="seo-img-box" style="text-align:center; margin: 25px 0;">
                <img alt="Đội ngũ tư vấn {$name}" src="https://laptopre.vn//storage/photos/1/bai-viet/2026/588503739_1335224995317789_6863829833725205423_n.jpg" style="max-width:85%; border-radius:8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                <figcaption style="font-style:italic; color:#666; margin-top:8px; font-size:14.5px;">Đội Ngũ tư vấn {$name} chính hãng chuyên nghiệp tại Thanh Hương Technology.</figcaption>
            </figure>
HTML;

            // =====================================================================
            // BƯỚC 2: BUILD PROMPT & GỌI GEMINI
            // =====================================================================
            $prompt = $this->buildPrompt($name);
            $aiContent = $this->callGemini($prompt);

            if ($aiContent) {
                // BƯỚC 3: REPLACE CÁC PLACEHOLDER CỦA AI BẰNG ĐOẠN HTML ẢNH THẬT ĐÃ TẠO Ở TRÊN
                $finalHtml = str_replace(
                    ['[CHÈN_ẢNH_1]', '[CHÈN_ẢNH_2]', '[CHÈN_ẢNH_3]'],
                    [$img1_html, $img2_html, $img3_html],
                    $aiContent
                );

                // Lưu vào Database (đảm bảo không có thẻ <h1> trong nội dung CSDL)
                $category->content = \App\Support\HtmlHeadingSanitizer::stripH1($finalHtml);
                $category->save();

                $this->info("✅ Đã viết và chèn ảnh xong: " . $category->name);
            } else {
                $this->error("❌ Lỗi khi tạo bài viết cho: " . $category->name);
            }
        }

        $this->info("🎯 Hoàn thành tiến trình chạy 5 danh mục!");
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

    private function buildPrompt($name)
    {
        return <<<PROMPT
        Bạn là một chuyên gia viết bài Content chuẩn SEO có 10 năm kinh nghiệm trong lĩnh vực công nghệ và bán lẻ máy tính bàn. 

        NHIỆM VỤ: 
        Hãy viết một bài viết chi tiết, chuẩn SEO giới thiệu về dòng sản phẩm máy tính bàn "{$name}" bằng ngôn ngữ HTML sạch.

        THÔNG TIN ĐẦU VÀO:
        - Tên trang: máy tính bàn {$name}
        - Khu vực mục tiêu: Đà Nẵng
        - Thương hiệu hệ thống: Laptopre.vn (Thanh Hương Technology)
        - Hệ thống chi nhánh: 
                Số 24 Thái Thị Bôi - phường Thanh Khê - thành phố Đà Nẵng - 096 888 63 63
                Số 143 Hàm Nghi - phường Thanh Khê - thành phố Đà Nẵng - 0949 12 1368
                Số 51, đường A4, phường Bảy Hiền - thành phố Hồ Chí Minh - 0345 674 889
                Số 22 ngõ 178 Thái Hà, phường Đống Đa - thành phố Hà Nội - 096 9936 777

        YÊU CẦU NỘI DUNG VÀ CẤU TRÚC:
        1. Độ dài: Khoảng 800 - 1200 từ, hành văn tự nhiên, cuốn hút, hướng đến người dùng (người mua hàng tại Đà Nẵng).
        2. Từ khóa: Phải chèn từ khóa "{$name}" và "{$name} tại Đà Nẵng" một cách khéo léo vào tiêu đề h2 đầu tiên và rải rác trong bài.
        3. Nội dung phải nêu bật được: 
           - Tổng quan về dòng sản phẩm máy tính bàn {$name} này là gì, phù hợp với ai.
           - Các ưu điểm nổi bật (hiệu năng, thiết kế).
           - Lý do nên chọn mua máy tính bàn {$name} tại Laptopre / Thanh Hương Đà Nẵng (uy tín, bảo hành, hậu mãi).

        YÊU CẦU CHÈN PLACEHOLDER ẢNH (RẤT QUAN TRỌNG):
        Trong quá trình viết bài, bạn phải chia đều bố cục và đặt CHÍNH XÁC 3 chuỗi ký tự dưới đây vào 3 vị trí xen kẽ giữa các đoạn văn (sau thẻ </p>):
        [CHÈN_ẢNH_1]
        [CHÈN_ẢNH_2]
        [CHÈN_ẢNH_3]
        Lưu ý: TUYỆT ĐỐI KHÔNG sử dụng thẻ <img>. Hệ thống của chúng tôi sẽ tự động quét các chuỗi ký tự trên và thay thế bằng ảnh thật. Bạn chỉ việc in ra đúng chuỗi văn bản đó.

        QUY TẮC HIỂN THỊ HTML (BẮT BUỘC):
        - CHỈ xuất ra mã HTML bao gồm các thẻ: <h2>, <h3>, <p>, <strong>, <ul>, <li>.
        - TUYỆT ĐỐI KHÔNG sử dụng thẻ <h1> (vì thẻ <h1> tiêu đề trang đã được đặt sẵn ở ngoài giao diện).
        - KHÔNG bọc nội dung trong thẻ markdown ```html.
        - Bắt đầu bài viết bằng một đoạn mở đầu <p> dẫn nhập tự nhiên, sau đó mới đến các mục <h2> và <h3>.
PROMPT;
    }
}