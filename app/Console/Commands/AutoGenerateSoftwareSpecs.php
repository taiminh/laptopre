<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Model\Config;

class AutoGenerateSoftwareSpecs extends Command
{
    protected $signature = 'content:generate-software-specs';
    protected $description = 'Dùng Gemini tạo HTML table thông số kỹ thuật cho các sản phẩm Phần Mềm (type = phan-mem) bị thiếu long_param';

    public function handle()
    {
        $this->info("🚀 Bắt đầu tạo bảng thông số kỹ thuật cho Phần Mềm...");

        // 1. Truy vấn Config -> Color -> Product
        // Điều kiện: product.type = 'phan-mem', config.long_param là null hoặc rỗng
        $configs = Config::with(['color.product'])
            ->whereHas('color.product', function ($query) {
                $query->where('type', 'phan-mem');
            })
            ->where(function ($query) {
                $query->whereNull('long_param')
                      ->orWhere('long_param', '');
            })
            ->limit(5) // Xử lý mỗi lần 5 sản phẩm để tránh quá tải API
            ->get();

        if ($configs->isEmpty()) {
            $this->info('🎉 Không tìm thấy cấu hình Phần Mềm nào cần tạo thông số (hoặc đã tạo xong hết)!');
            return 0;
        }

        foreach ($configs as $config) {
            $productName = $config->color->product->name ?? $config->name;
            $this->info("⏳ Đang xử lý phần mềm: " . $productName);

            // =====================================================================
            // BƯỚC 2: BUILD PROMPT & GỌI GEMINI
            // =====================================================================
            $prompt = $this->buildPrompt($productName);
            $aiContent = $this->callGemini($prompt);

            if ($aiContent) {
                DB::beginTransaction();
                try {
                    // Lưu table html vào long_param và short_param
                    $config->long_param = $aiContent;
                    $config->short_param = $aiContent; // Update cả short_param để hiển thị đồng bộ nếu cần
                    $config->update();

                    // Update trạng thái active cho Product (tùy chọn, giống file cũ)
                    $product = $config->color->product;
                    if ($product) {
                        $product->update(['active' => 1, 'status' => 1]);
                    }

                    DB::commit();
                    $this->info("✅ Đã tạo bảng thông số thành công cho: " . $productName);
                } catch (\Exception $e) {
                    DB::rollBack();
                    $this->error("❌ Lỗi khi lưu Database cho: " . $productName . " - " . $e->getMessage());
                }
            } else {
                $this->error("❌ Lỗi khi gọi Gemini cho: " . $productName);
            }
        }

        $this->info("🎯 Hoàn thành lứa chạy tạo bảng thông số phần mềm!");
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
                        "temperature" => 0.4, // Để nhiệt độ thấp để AI bám sát fact và cấu trúc table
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

    private function buildPrompt($productName)
    {
        return <<<PROMPT
Bạn là một chuyên gia về phần mềm bản quyền (Windows, Office, Antivirus, Adobe, v.v.).

NHIỆM VỤ: 
Dựa vào tên phần mềm "{$productName}", hãy tự động suy luận các thông số kỹ thuật chuẩn xác nhất và tạo ra một bảng HTML 2 cột (Cột 1 là tên thông số, Cột 2 là nội dung). 

YÊU CẦU NỘI DUNG DỰ KIẾN:
Bảng nên bao gồm các thông tin (nếu áp dụng được cho phần mềm này):
- Ngôn ngữ (Ví dụ: Nhiều ngôn ngữ)
- Tương thích hệ điều hành (Windows, MacOS, Android, iOS...)
- Phiên bản
- Hình thức cấp phép (Ví dụ: Key điện tử, Hộp Box, Kích hoạt tài khoản)
- Số lượng thiết bị cài đặt
- Thời hạn bản quyền (Ví dụ: 12 tháng, Vĩnh viễn)
- Ứng dụng được cài đặt / Tính năng chính
- Dùng cho khách hàng (Cá nhân, Doanh nghiệp)
- Mô tả khác (Yêu cầu cấu hình tối thiểu hoặc ghi chú quan trọng)
Bạn có thể tự do thêm các trường thông số khác nếu thấy cần thiết để làm nổi bật tính năng của phần mềm.

QUY TẮC HIỂN THỊ HTML (BẮT BUỘC):
- CHỈ xuất ra ĐÚNG 1 mã HTML <table> cơ bản.
- Cấu trúc bắt buộc là: <table><tbody><tr><td><span>...</span></td><td><span>...</span></td></tr>...</tbody></table>.
- KHÔNG sử dụng các thuộc tính style, class, width, border bên trong các thẻ HTML.
- KHÔNG bọc nội dung trong thẻ markdown ```html.
- KHÔNG giải thích, KHÔNG viết thêm bất kỳ câu dẫn dắt nào trước hay sau table.
PROMPT;
    }
}