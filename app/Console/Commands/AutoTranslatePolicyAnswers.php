<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Model\Policy;

class AutoTranslatePolicyAnswers extends Command
{
    /**
     * Chạy mặc định 5 bài active mỗi lượt: php artisan content:translate-policy-answers
     * Hoặc truyền tham số tùy chọn:
     *   php artisan content:translate-policy-answers --limit=10
     *   php artisan content:translate-policy-answers --id=13 --force
     */
    protected $signature = 'content:translate-policy-answers
                            {--limit=5 : Số lượng bài xử lý mỗi lần chạy}
                            {--id= : Chỉ dịch 1 bài cụ thể theo ID}
                            {--all-types : Dịch cả các bài đang có type = hide}
                            {--force : Dịch đè lại kể cả khi đã có answer_en}';

    protected $description = 'Dùng Gemini dịch cột answer sang answer_en trong bảng policies, giữ nguyên 100% CSS style và thẻ hình ảnh';

    public function handle()
    {
        $limit = max(1, (int)$this->option('limit'));
        $specificId =$this->option('id');
        $includeHidden = (bool)$this->option('all-types');
        $force = (bool)$this->option('force');

        $this->info("🚀 Bắt đầu dịch nội dung answer -> answer_en cho bảng policies...");

        // 1. Truy vấn các bài Policy có answer Tiếng Việt nhưng chưa có answer_en
        $query = Policy::query()
            ->whereNotNull('answer')
            ->where('answer', '<>', '');

        if ($specificId) {
            $query->where('id', (int)$specificId);
        } else {
            if (!$includeHidden) {$query->where('type', 'active');
            }

            if (!$force) {$query->where(function ($q) {$q->whereNull('answer_en')
                      ->orWhere('answer_en', '');
                });
            }
        }

        $policies =$query->orderBy('position', 'asc')
            ->orderBy('id', 'asc')
            ->limit($specificId ? 1 : $limit)
            ->get();

        if ($policies->isEmpty()) {$this->info('🎉 Không còn bài viết nào cần dịch answer_en (hoặc đã dịch xong hết)!');
            return 0;
        }

        foreach ($policies as$policy) {
            $originalHtml = \App\Support\HtmlHeadingSanitizer::stripH1(trim($policy->answer ?? ''));

            if ($originalHtml === '') {$this->warn("⚠️ Bỏ qua ID #{$policy->id} vì answer rỗng.");
                continue;
            }

            $this->info("⏳ Đang dịch Policy ID #{$policy->id}: {$policy->question}");

            // BƯỚC 2: BUILD PROMPT & GỌI GEMINI
            $prompt = $this->buildPrompt($originalHtml, $policy->question);$translatedHtml = $this->callGemini($prompt);

            if ($translatedHtml) {
                // BƯỚC 3: HẬU KIỂM BẢO TOÀN 100% <style> VÀ <img> TỪ BẢN GỐC & KHÔNG CHO PHÉP <h1>
                $finalHtml = \App\Support\HtmlHeadingSanitizer::stripH1($this->enforceOriginalStylesAndImages($originalHtml,$translatedHtml));

                DB::beginTransaction();
                try {
                    // Chỉ update duy nhất cột answer_en (question_en & slug_en bạn tự cập nhật trong Admin)
                    DB::table($policy->getTable())
                        ->where('id', $policy->id)
                        ->update([
                            'answer_en'  => $finalHtml,
                            'updated_at' => now(),
                        ]);

                    DB::commit();
                    $this->info("✅ Đã dịch & lưu answer_en thành công cho ID #{$policy->id}: {$policy->question}");
                } catch (\Exception $e) {
                    DB::rollBack();
                    Log::error("Lỗi lưu answer_en cho Policy ID #{$policy->id}: " . $e->getMessage());$this->error("❌ Lỗi khi lưu Database cho ID #{$policy->id} - " . $e->getMessage());
                }
            } else {
                $this->error("❌ Lỗi khi gọi Gemini cho ID #{$policy->id}: {$policy->question}");
            }

            // Nghỉ nhẹ 1 giây giữa các request để tránh chạm rate-limit
            sleep(1);
        }

        $this->info("🎯 Hoàn thành lượt chạy dịch answer_en cho bảng policies!");
        return 0;
    }

    /**
     * Gọi Gemini API (tăng timeout và maxOutputTokens vì bài viết HTML chính sách thường khá dài)
     */
    private function callGemini($prompt)
    {
        try {
            $apiKey = config('services.gemini.api_key') ?: env('GEMINI_API_KEY');
            if (empty($apiKey)) {
                Log::error("Thiếu GEMINI_API_KEY trong file .env");
                $this->error("❌ Chưa cấu hình GEMINI_API_KEY trong .env");
                return null;
            }

            $res = Http::timeout(180)->post(
                "https://generativelanguage.googleapis.com/v1/models/gemini-3.5-flash-lite:generateContent?key=" . $apiKey,
                [
                    "contents" => [
                        [
                            "parts" => [
                                ["text" => $prompt]
                            ]
                        ]
                    ],
                    "generationConfig" => [
                        "temperature"     => 0.2,   // Nhiệt độ thấp để dịch sát nghĩa và tuyệt đối không chế thêm thẻ HTML
                        "maxOutputTokens" => 65536, // Đảm bảo HTML + CSS dài không bị cắt giữa chừng
                    ]
                ]
            );

            if (!$res->successful()) {
                Log::error("Gemini API lỗi khi dịch Policy: " . $res->body());
                return null;
            }

            $finishReason = @$res['candidates'][0]['finishReason'] ?? '';
            if ($finishReason === 'MAX_TOKENS') {
                Log::warning("Gemini trả về bị chạm MAX_TOKENS, bỏ qua để tránh lưu HTML cụt thẻ.");
                return null;
            }

            $output = @$res['candidates'][0]['content']['parts'][0]['text'] ?? null;

            if ($output) {
                // Dọn sạch dấu ```html ở đầu và ``` ở cuối (dùng regex neo đầu/cuối để không xóa nhầm nội dung trong bài)
                $output = trim($output);$output = preg_replace('/^```(?:html|HTML)?\s*/i', '', $output);
                $output = preg_replace('/\s*```$/', '',$output);
                return trim($output);
            }

            return null;

        } catch (\Exception $e) {
            Log::error("Lỗi ngoại lệ khi gọi Gemini dịch Policy: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Khóa bảo vệ bằng PHP:
     * 1. Nếu bản gốc có <style>...</style> mà AI lỡ bỏ sót hoặc sửa đổi -> khôi phục nguyên khối <style> gốc.
     * 2. Đảm bảo các thuộc tính src="..." của thẻ <img> khớp đúng với bản gốc theo thứ tự (không cho AI tự bịa link ảnh).
     */
    private function enforceOriginalStylesAndImages($originalHtml,$translatedHtml)
    {
        // 1. Bảo toàn tuyệt đối các thẻ <style>...</style> từ bản gốc
        if (preg_match_all('/<style\b[^>]*>[\s\S]*?<\/style>/i', $originalHtml,$origStyles)) {
            $originalStyleBlocks =$origStyles[0];

            if (preg_match_all('/<style\b[^>]*>[\s\S]*?<\/style>/i', $translatedHtml,$transStyles)) {
                // Nếu số lượng khối <style> khớp nhau -> thay thế từng khối bằng đúng CSS gốc 100%
                if (count($originalStyleBlocks) === count($transStyles[0])) {$idx = 0;
                    $translatedHtml = preg_replace_callback('/<style\b[^>]*>[\s\S]*?<\/style>/i', function () use ($originalStyleBlocks, &$idx) {
                        return $originalStyleBlocks[$idx++];
                    }, $translatedHtml);
                }
            } else {
                // Nếu AI lỡ tay xóa mất thẻ <style> -> ghép nguyên khối <style> gốc lên đầu
                $translatedHtml = implode("\n", $originalStyleBlocks) . "\n" . $translatedHtml;
            }
        }

        // 2. Bảo toàn 100% đường dẫn src của thẻ <img> từ bản gốc (tránh AI tự đổi URL ảnh)
        if (preg_match_all('/<img\b[^>]*\bsrc\s*=\s*(["\'])(.*?)\1[^>]*>/i', $originalHtml, $origImgs)) {$originalSrcList = $origImgs[2];$imgIndex = 0;

            $translatedHtml = preg_replace_callback(
                '/<img\b([^>]*?)\bsrc\s*=\s*(["\'])(.*?)\2([^>]*)>/i',
                function ($matches) use ($originalSrcList, &$imgIndex) {
                    if (isset($originalSrcList[$imgIndex])) {
                        $exactOrigSrc =$originalSrcList[$imgIndex];$imgIndex++;
                        return '<img' . $matches[1] . 'src=' . $matches[2] .$exactOrigSrc . $matches[2] .$matches[4] . '>';
                    }
                    return $matches[0]; },$translatedHtml
            );
        }

        return trim($translatedHtml);
    }

    /**
     * Prompt chuyên biệt chỉ dịch text hiển thị trong HTML sang Tiếng Anh
     */
    private function buildPrompt($vietnameseHtml,$contextQuestion = '')
    {
        return <<<PROMPT
Bạn là chuyên gia biên dịch nội dung Website Thương mại điện tử ngành Laptop & Thiết bị CNTT cho hệ thống Thanh Hương Technology (laptopre.vn).

NGỮ CẢNH TIÊU ĐỀ BÀI VIẾT (Chỉ để hiểu ngữ cảnh, KHÔNG xuất tiêu đề này vào kết quả):
"{$contextQuestion}"

NHIỆM VỤ:
Dịch toàn bộ phần văn bản tiếng Việt hiển thị cho người đọc bên trong mã HTML dưới đây sang tiếng Anh tự nhiên, chuyên nghiệp, rõ ràng dành cho khách nước ngoài (Expats / International Customers) tại Việt Nam.

QUY TẮC BẢO TOÀN HTML & CSS TUYỆT ĐỐI (BẮT BUỘC 100%):
1. GIỮ NGUYÊN 100% tất cả các thẻ HTML (`<div>`, `<section>`, `<p>`, `<h2>`, `<h3>`, `<h4>`, `<table>`, `<thead>`, `<tbody>`, `<tr>`, `<th>`, `<td>`, `<ul>`, `<li>`, `<a>`, `<span>`, `<strong>`, `<em>`, `<i>`, `<svg>`, v.v.) — TUYỆT ĐỐI KHÔNG xuất ra thẻ `<h1>` (nếu gặp tiêu đề lớn chỉ dùng `<h2>` hoặc `<h3>`, vì `<h1>` đã đặt bên ngoài giao diện).
2. GIỮ NGUYÊN 100% mọi thẻ `<style>...</style>`, mọi thuộc tính `style="..."`, `class="..."`, `id="..."`, `data-*`, màu sắc, bố cục, icon FontAwesome. KHÔNG ĐƯỢC xóa, gộp hay chỉnh sửa bất kỳ dòng CSS nào.
3. GIỮ NGUYÊN 100% tất cả thẻ `<img>` và đường dẫn `src` gốc của hình ảnh (chỉ được phép dịch thuộc tính `alt` hoặc `title` nếu có, tuyệt đối KHÔNG xóa thẻ `<img>` và KHÔNG thay đổi đường dẫn `src`).
4. GIỮ NGUYÊN các liên kết `href="..."`, số điện thoại hotline, email, tên thương hiệu riêng (`Thanh Hương Technology`, `Thanh Huong Technology`, `laptopre.vn`, `Wincare`, `Wincare.vn`, `Zalo`). Với địa chỉ cửa hàng, dịch tự nhiên các từ chỉ cấp hành chính (ví dụ: Ward, District, Da Nang City) nhưng giữ nguyên số nhà và tên đường để khách tra Google Maps chính xác.
5. Giải mã gọn gàng các HTML entities tiếng Việt (như `&aacute;`, `&agrave;`, `&ecirc;`, `&nbsp;`...) sang câu tiếng Anh chuẩn xác.
6. CHỈ xuất ra ĐÚNG khối mã HTML đã dịch. KHÔNG bọc trong dấu markdown ```html, KHÔNG giải thích, KHÔNG viết thêm bất kỳ lời dẫn nào ở đầu hoặc cuối.

MÃ HTML GỐC CẦN DỊCH:
{$vietnameseHtml}
PROMPT;
    }
}