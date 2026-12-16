<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\Model\Config;

class makeNoibat extends Command
{
    protected $signature = 'command:noibat';
    protected $description = 'Generate HTML specs using Gemini';

    public function handle()
    {
        $this->info("🚀 Start generating specs...");

        $products = Config::whereNull('noibat_param')
        ->whereHas('color.product', function ($q) {
            $q->whereIn('type', ['laptop', 'may-ban', 'man-hinh-may-tinh']);
        })->orderBy('id', 'desc')->limit(5)
        ->get();


        foreach ($products as $product) {
            $this->info("⏳ Processing: " . $product->name);

            $html = $this->genSpecs($product->color->product->type, $product->name, $product->long_param);

            if ($html) {
                $product->noibat_param = $html;
                $product->update();

                $this->info("✅ Done: " . $product->name);
            } else {
                $this->error("❌ Failed: " . $product->name);
            }
        }


        $this->info("🎯 Done all!");
        return 0;
    }

    private function genSpecs($type, $name, $tableHtml)
    {
        if($type == 'man-hinh-may-tinh'){
            $prompt = $this->buildPromptScreen($name, $tableHtml);
        }else{
            $prompt = $this->buildPrompt($name, $tableHtml);
        }

        $res = $this->callGemini($prompt);

        if (!$res) return null;

        // clean markdown nếu có
        $res = str_replace(["```html", "```"], "", $res);

        return trim($res);
    }

    private function callGemini($prompt)
    {
        try {
            $apiKey = env('GEMINI_API_KEY');

            $res = Http::timeout(60)->post(
                "https://generativelanguage.googleapis.com/v1/models/gemini-3.5-flash-lite:generateContent?key=" . $apiKey,
                [
                    "contents" => [
                        [
                            "parts" => [
                                ["text" => $prompt]
                            ]
                        ]
                    ]
                ]
            );

            if (!$res->successful()) {
                $this->error("Gemini API error: " . $res->body());
                return null;
            }

            return $res['candidates'][0]['content']['parts'][0]['text'] ?? null;

        } catch (\Exception $e) {
            $this->error("Exception: " . $e->getMessage());
            return null;
        }
    }

    private function buildPrompt($name, $tableHtml)
    {
        return <<<PROMPT
        Bạn là chuyên gia phân tích thông số phần cứng laptop và xuất code HTML UI/UX.

        NHIỆM VỤ:
        Đọc thông tin sản phẩm "{$name}" và bảng thông số kỹ thuật dưới đây, trích xuất thông tin thật NGẮN GỌN và điền vào Template HTML theo đúng cấu trúc.

        THÔNG TIN ĐẦU VÀO:
        Tên máy: {$name}
        Thông số thô:
        {$tableHtml}

        QUY TẮC RÚT GỌN DỮ LIỆU (BẮT BUỘC):
        1. CPU: Chỉ lấy tên mã chính ngắn gọn nhất (VD: "Ryzen 5-7530U", "Core i7-13620H"). Tuyệt đối không ghi dài dòng các thông số xung nhịp hay bộ nhớ đệm.
        2. RAM: Chỉ lấy mức dung lượng (VD: "8GB", "16GB", "32GB").
        3. Card đồ họa: Lấy tên card chính, bỏ các râu ria (VD: "AMD Radeon Graphics", "RTX 4060", "Intel Iris Xe").
        4. AI (NPU): tính được hiệu suất tối đa số TOPS (VD: "Max 13 TOPS", "Up to 50 TOPS"). 

        QUY TẮC HIỂN THỊ HTML:
        - CHỈ xuất ra mã HTML, TUYỆT ĐỐI KHÔNG bọc trong thẻ markdown ```html ... ```, KHÔNG có văn bản giải thích dư thừa.
        - Khối "AI": Nếu máy CÓ công nghệ AI (NPU / TOPS / Intel Ultra / Ryzen AI...) hoặc những máy có cấu hình mạnh từ vừa trở lên, hãy hiển thị khối <div class="spec-block"> dành cho AI. Nếu máy đời máy quá cũ thì hãy bỏ qua khối này.

        QUY TẮC QUAN TRỌNG (ANTI HALLUCINATION):
        1. TUYỆT ĐỐI KHÔNG tự suy đoán nếu không có dữ liệu rõ ràng.
        2. Nếu không chắc chắn: Hãy loại bỏ section <div class="spec-block"> chứa phần AI và tuyệt đối không được ghi: AI: Đang hỗ trợ, không áp dụng, chưa công bố....
        3. KHÔNG được tự tính hoặc bịa TOPS.

        TEMPLATE MẪU (Giữ nguyên 100% class và cấu trúc HTML):
        <div class="specs-grid">
            <div class="spec-block">
                <i class="fas fa-microchip spec-icon"></i>
                <div class="spec-info">
                    <span class="spec-label">CPU</span>
                    <span class="spec-value">[Giá trị CPU ngắn gọn]</span>
                </div>
            </div>
            
            <div class="spec-block">
                <i class="fas fa-memory spec-icon"></i>
                <div class="spec-info">
                    <span class="spec-label">RAM</span>
                    <span class="spec-value">[Giá trị RAM ngắn gọn]</span>
                </div>
            </div>
            
        <div class="spec-block">
            <i class="fas fa-desktop spec-icon"></i>
            <div class="spec-info">
                <span class="spec-label">Card đồ họa</span>
                <span class="spec-value">[Giá trị Card ngắn gọn]</span>
            </div>
        </div>

        <div class="spec-block">
            <img src="/templates/laptopre/assets/images/ai-technology.png" class="spec-icon">
            <div class="spec-info">
                <span class="spec-label">AI</span>
                <span class="spec-value">[Giá trị AI ngắn gọn]</span>
            </div>
        </div>
    </div>
PROMPT;
    }

    private function buildPromptScreen($name, $tableHtml)
    {
        return <<<PROMPT
        Bạn là chuyên gia phân tích thông số phần cứng màn hình máy tính và xuất code HTML UI/UX.

        NHIỆM VỤ:
        Đọc thông tin sản phẩm "{$name}" và bảng thông số kỹ thuật dưới đây, trích xuất thông tin thật NGẮN GỌN và điền vào Template HTML theo đúng cấu trúc.

        THÔNG TIN ĐẦU VÀO:
        Tên màn hình: {$name}
        Thông số thô:
        {$tableHtml}


        QUY TẮC RÚT GỌN DỮ LIỆU (BẮT BUỘC):
        1. Kích thước màn hình:: Chỉ lấy tên mã chính ngắn gọn nhất (VD: "27 inches"). Tuyệt đối không ghi dài dòng các thông số.
        2. Độ phân giải: Chỉ lấy mức dung lượng (VD: "FHD (1920x1080)", "4K (3840x2160)", "WQHD+ (3840x1600)", "...").
        3. Công nghệ tấm nền:: Lấy tên card chính, bỏ các râu ria (VD: "IPS", "OLED", "VA", "QLED", "...").

        QUY TẮC HIỂN THỊ HTML:
        - CHỈ xuất ra mã HTML, TUYỆT ĐỐI KHÔNG bọc trong thẻ markdown ```html ... ```, KHÔNG có văn bản giải thích dư thừa.

        QUY TẮC QUAN TRỌNG (ANTI HALLUCINATION):
        1. TUYỆT ĐỐI KHÔNG tự suy đoán nếu không có dữ liệu rõ ràng.
        2. Nếu không chắc chắn: Hãy trả về kết quả "Không xác định" + giá trị không xác đinh. Để dự vào những value có chứa từ Không xác định tôi sẽ kiểm tra. Nhưng đa phần 100% màn hình đều có đủ 3 thông số trên.

        TEMPLATE MẪU (Giữ nguyên 100% class và cấu trúc HTML):
        <div class="specs-grid">
            <div class="spec-block">
                <i class="fas fa-expand spec-icon"></i>
                <div class="spec-info">
                    <span class="spec-label">Kích thước màn hình</span>
                    <span class="spec-value">[Giá trị kích thước ngắn gọn]</span>
                </div>
            </div>
            
            <div class="spec-block">
                <i class="fas fa-tv spec-icon"></i>
                <div class="spec-info">
                    <span class="spec-label">Độ phân giải</span>
                    <span class="spec-value">[Độ phân giải ngắn gọn]</span>
                </div>
            </div>
            
            <div class="spec-block">
                <i class="fas fa-palette spec-icon"></i>
                <div class="spec-info">
                    <span class="spec-label">Công nghệ tấm nền</span>
                    <span class="spec-value">[Công nghệ tấm nền ngắn gọn]</span>
                </div>
            </div>

            <div class="spec-block">
                <i class="fas fa-sliders-h spec-icon"></i>
                <div class="spec-info">
                    <span class="spec-label"> Tần số quét:</span>
                    <span class="spec-value">[ Tần số quét ngắn gọn xxHz]</span>
                </div>
            </div>
    </div>
PROMPT;
    }
}