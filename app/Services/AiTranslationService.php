<?php

namespace App\Services;

use App\Model\Language;
use App\Model\TranslationGlossary;
use App\Support\HtmlHeadingSanitizer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiTranslationService
{
    /**
     * Dịch một mảng JSON gồm nhiều trường/bản ghi ngắn (Pass 1 — Batching cực nhanh & tiết kiệm token).
     *
     * @param array  $payload      Mảng key => text tiếng Việt
     * @param string $targetLocale Mã ngôn ngữ đích (en, ja, ko, zh...)
     * @param string $contextNote  Ngữ cảnh (VD: "E-commerce laptop catalog UI", "Product titles & short specs")
     * @return array ['success' => bool, 'data' => array|null, 'tokens' => int, 'error' => string|null]
     */
    public function translateJsonMap(array $payload, $targetLocale = 'en', $contextNote = 'Laptop & IT hardware e-commerce')
    {
        if (empty($payload)) {
            return ['success' => true, 'data' => [], 'tokens' => 0, 'error' => null];
        }

        // Loại bỏ thẻ <h1> trước khi gửi sang AI để tiết kiệm token và chuẩn hóa SEO
        foreach ($payload as $k => $v) {
            if (is_string($v) && HtmlHeadingSanitizer::hasH1($v)) {
                $payload[$k] = HtmlHeadingSanitizer::stripH1($v);
            }
        }

        $langLabel = $this->resolveLanguageName($targetLocale);
        $glossaryRules = $this->buildGlossaryPromptSection($targetLocale);

        $inputJson = json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | (defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0)
        );
        if ($inputJson === false) {
            $err = 'Không thể mã hóa JSON input UTF-8: ' . json_last_error_msg();
            $this->logI18n('error', "[AiTranslationService] {$err}");
            return ['success' => false, 'data' => null, 'tokens' => 0, 'error' => $err];
        }

        $prompt = "You are a senior e-commerce localization specialist for Thanh Huong Technology (laptopre.vn).\n"
            . "Translate the JSON values below from Vietnamese into natural, concise, professional {$langLabel} ({$targetLocale}).\n"
            . "Context: {$contextNote}.\n\n"
            . "STRICT RULES:\n"
            . "1. Return ONLY a valid JSON object with the EXACT same keys as the input JSON. Do NOT wrap in markdown code fences.\n"
            . "2. Preserve all brand names, model numbers, CPU/GPU codes, SKUs, numbers, prices, URLs, and placeholders (like :name, :count, {id}).\n"
            . "3. If a value contains inline HTML tags, preserve HTML tags, classes, and attributes — EXCEPT NEVER output any <h1>...</h1> tags (page <h1> is rendered externally; use <h2> or <h3> instead).\n"
            . $glossaryRules
            . "\nINPUT JSON:\n"
            . $inputJson;

        $res = $this->callGemini($prompt, 8192);
        if (!$res['success']) {
            return ['success' => false, 'data' => null, 'tokens' => $res['tokens'], 'error' => $res['error']];
        }

        $clean = $this->stripCodeFences($res['text']);
        $decoded = json_decode($clean, true);
        if (!is_array($decoded)) {
            $err = 'Invalid JSON response from AI: ' . mb_substr($clean, 0, 200);
            $this->logI18n('warning', "[AiTranslationService] {$err}");
            return [
                'success' => false,
                'data'    => null,
                'tokens'  => $res['tokens'],
                'error'   => $err,
            ];
        }

        foreach ($decoded as $k => $v) {
            if (is_string($v) && HtmlHeadingSanitizer::hasH1($v)) {
                $decoded[$k] = HtmlHeadingSanitizer::stripH1($v);
            }
        }

        return ['success' => true, 'data' => $decoded, 'tokens' => $res['tokens'], 'error' => null];
    }

    /**
     * Dịch nội dung HTML dài (Pass 2: configs.content, long_param, beauty_param, blogs.detail, policies.answer)
     * với cơ chế hậu kiểm bảo toàn 100% <style>, <img>, class, bảng biểu, số liệu & mã SKU.
     */
    public function translateHtml($originalHtml, $targetLocale = 'en', $titleHint = '')
    {
        // Thay thế mọi thẻ <h1> -> <h2> bằng PHP trước khi gửi AI (đỡ tốn token & tránh trùng H1 ngoài giao diện)
        $originalHtml = HtmlHeadingSanitizer::stripH1(trim((string) $originalHtml));
        if ($originalHtml === '') {
            return ['success' => true, 'html' => '', 'tokens' => 0, 'error' => null];
        }

        $langLabel = $this->resolveLanguageName($targetLocale);
        $glossaryRules = $this->buildGlossaryPromptSection($targetLocale);

        $prompt = "You are a senior front-end localization specialist for Thanh Huong Technology (laptopre.vn).\n"
            . "Translate all human-readable Vietnamese text inside the HTML below into natural, accurate, professional {$langLabel} ({$targetLocale}).\n"
            . ($titleHint !== '' ? "Subject: {$titleHint}\n" : '')
            . "\nSTRICT RULES:\n"
            . "1. PRESERVE 100% of all <style>...</style> blocks, HTML tags, DOM hierarchy, CSS classes, inline styles, SVGs, icons, <table> layouts, <img> tags (keep exact src attributes), and <a> href URLs — EXCEPT NEVER output any <h1>...</h1> tags (the page <h1> is set externally outside DB content; use <h2> or <h3> for headings).\n"
            . "2. Keep brand names, laptop models, hardware specs (Intel Core, AMD Ryzen, RTX, SSD NVMe, RAM DDR5), SKUs, prices, phone numbers, bank accounts, emails, and street numbers accurate.\n"
            . "3. Output ONLY the raw translated HTML code. Do NOT wrap in ```html code fences and do NOT add explanations.\n"
            . $glossaryRules
            . "\nSOURCE VIETNAMESE HTML:\n"
            . $originalHtml;

        $res = $this->callGemini($prompt, 65536);
        if (!$res['success']) {
            return ['success' => false, 'html' => null, 'tokens' => $res['tokens'], 'error' => $res['error']];
        }

        $translated = $this->stripCodeFences($res['text']);
        if ($translated === '') {
            return ['success' => false, 'html' => null, 'tokens' => $res['tokens'], 'error' => 'Empty HTML returned by AI'];
        }

        $safeHtml = HtmlHeadingSanitizer::stripH1($this->enforceOriginalStylesAndImages($originalHtml, $translated));

        return ['success' => true, 'html' => $safeHtml, 'tokens' => $res['tokens'], 'error' => null];
    }

    /**
     * Hậu kiểm bảo toàn nguyên vẹn thẻ <style> và thuộc tính src của <img> từ bản gốc.
     */
    public function enforceOriginalStylesAndImages($originalHtml, $translatedHtml)
    {
        // 1. Khôi phục chính xác từng block <style> nếu AI lỡ chỉnh sửa
        preg_match_all('/<style\b[^>]*>[\s\S]*?<\/style>/i', $originalHtml, $origStyles);
        if (!empty($origStyles[0])) {
            $idx = 0;
            $translatedHtml = preg_replace_callback('/<style\b[^>]*>[\s\S]*?<\/style>/i', function ($m) use ($origStyles, &$idx) {
                $replacement = isset($origStyles[0][$idx]) ? $origStyles[0][$idx] : $m[0];
                $idx++;
                return $replacement;
            }, $translatedHtml);
        }

        // 2. Bảo đảm src của <img> theo đúng thứ tự bản gốc (nếu cùng số lượng thẻ img)
        preg_match_all('/<img\b[^>]*\bsrc=["\']([^"\']+)["\'][^>]*>/i', $originalHtml, $origImgs);
        preg_match_all('/<img\b[^>]*\bsrc=["\']([^"\']+)["\'][^>]*>/i', $translatedHtml, $transImgs);
        if (!empty($origImgs[1]) && count($origImgs[1]) === count($transImgs[1])) {
            $imgIdx = 0;
            $translatedHtml = preg_replace_callback('/(<img\b[^>]*\bsrc=)(["\'])([^"\']+)(["\'])/i', function ($m) use ($origImgs, &$imgIdx) {
                $origSrc = $origImgs[1][$imgIdx] ?? $m[3];
                $imgIdx++;
                return $m[1] . $m[2] . $origSrc . $m[4];
            }, $translatedHtml);
        }

        return $translatedHtml;
    }

    /**
     * Trả về trạng thái cấu hình Gemini (an toàn, tuyệt đối không lộ API key).
     *
     * @return array
     */
    public function diagnostics()
    {
        return [
            'has_api_key' => $this->resolveApiKey() !== '',
            'model'       => $this->resolveModel(),
        ];
    }

    private function resolveApiKey()
    {
        $cfgKey = config('services.gemini.api_key');
        if ($cfgKey !== null) {
            return trim((string) $cfgKey);
        }
        return trim((string) env('GEMINI_API_KEY', ''));
    }

    private function resolveModel()
    {
        $model = trim((string) (config('services.gemini.translate_model') ?: env('GEMINI_TRANSLATE_MODEL', 'gemini-2.5-flash')));
        return $model !== '' ? $model : 'gemini-2.5-flash';
    }

    private function callGemini($prompt, $maxOutputTokens = 8192)
    {
        $apiKey = $this->resolveApiKey();
        if ($apiKey === '') {
            $err = 'Thiếu GEMINI_API_KEY (kiểm tra .env hoặc chạy php artisan config:clear && php artisan config:cache)';
            $this->logI18n('error', '[AiTranslationService] ' . $err);
            return ['success' => false, 'text' => '', 'tokens' => 0, 'error' => $err];
        }

        $model = $this->resolveModel();
        $res = $this->postGeminiRequest($model, $apiKey, $prompt, $maxOutputTokens);

        // Nếu model cấu hình (vd gemini-3.5-flash từ .env cũ) không khả dụng -> fallback an toàn sang gemini-2.5-flash
        $fallbackModel = 'gemini-2.5-flash';
        if (!$res['success'] && $model !== $fallbackModel && $this->isModelUnavailableError((int) ($res['http_status'] ?? 0), (string) $res['error'])) {
            $this->logI18n('warning', "[AiTranslationService] Model [{$model}] không khả dụng ({$res['error']}), tự động chuyển sang [{$fallbackModel}].");
            $res = $this->postGeminiRequest($fallbackModel, $apiKey, $prompt, $maxOutputTokens);
        }

        return [
            'success' => $res['success'],
            'text'    => $res['text'],
            'tokens'  => $res['tokens'],
            'error'   => $res['error'],
        ];
    }

    private function postGeminiRequest($model, $apiKey, $prompt, $maxOutputTokens)
    {
        $endpoint = "https://generativelanguage.googleapis.com/v1/models/{$model}:generateContent?key={$apiKey}";

        try {
            $response = Http::timeout(180)->post($endpoint, [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'temperature'     => 0.2,
                    'maxOutputTokens' => $maxOutputTokens,
                ],
            ]);

            if (!$response->successful()) {
                $status = (int) $response->status();
                $body = $response->json();
                $msg = $body['error']['message'] ?? ('HTTP ' . $status);
                $fullErr = "[model={$model}, HTTP {$status}] {$msg}";
                $this->logI18n('error', '[AiTranslationService] Gemini error: ' . $fullErr);
                return [
                    'success'     => false,
                    'text'        => '',
                    'tokens'      => 0,
                    'error'       => $fullErr,
                    'http_status' => $status,
                ];
            }

            $json = $response->json();
            $finishReason = (string) ($json['candidates'][0]['finishReason'] ?? '');
            $tokens = (int) ($json['usageMetadata']['totalTokenCount'] ?? 0);

            if ($finishReason === 'MAX_TOKENS') {
                $err = "[model={$model}] Chạm giới hạn MAX_TOKENS (HTML quá dài)";
                $this->logI18n('warning', '[AiTranslationService] ' . $err);
                return ['success' => false, 'text' => '', 'tokens' => $tokens, 'error' => $err, 'http_status' => 200];
            }

            $text = (string) ($json['candidates'][0]['content']['parts'][0]['text'] ?? '');
            if (trim($text) === '') {
                $err = "[model={$model}] Gemini trả về nội dung rỗng (finishReason=" . ($finishReason ?: 'unknown') . ")";
                $this->logI18n('warning', '[AiTranslationService] ' . $err);
                return ['success' => false, 'text' => '', 'tokens' => $tokens, 'error' => $err, 'http_status' => 200];
            }

            return ['success' => true, 'text' => $text, 'tokens' => $tokens, 'error' => null, 'http_status' => 200];
        } catch (\Throwable $e) {
            $err = "[model={$model}] Exception: " . $e->getMessage();
            $this->logI18n('error', '[AiTranslationService] ' . $err);
            return ['success' => false, 'text' => '', 'tokens' => 0, 'error' => $err, 'http_status' => 0];
        }
    }

    private function isModelUnavailableError($httpStatus, $errorMessage)
    {
        if ($httpStatus === 404) {
            return true;
        }
        $lower = strtolower($errorMessage);
        return strpos($lower, 'not found') !== false || strpos($lower, 'not supported') !== false;
    }

    public static function logI18n($level, $message)
    {
        try {
            if (config('logging.channels.i18n')) {
                Log::channel('i18n')->{$level}($message);
                return;
            }
        } catch (\Throwable $e) {
            // fallback bên dưới
        }
        Log::{$level}($message);
    }

    private function buildGlossaryPromptSection($locale)
    {
        $terms = Cache::remember('i18n:glossary:' . $locale, 3600, function () use ($locale) {
            try {
                return TranslationGlossary::where('locale', $locale)
                    ->where('is_active', true)
                    ->get();
            } catch (\Throwable $e) {
                return collect();
            }
        });

        if ($terms->isEmpty()) {
            return '';
        }

        $lines = ["4. GLOSSARY / TERMINOLOGY RULES (must follow strictly):"];
        foreach ($terms as $t) {
            if ($t->do_not_translate) {
                $lines[] = "   - Keep \"{$t->source_term}\" untranslated as \"{$t->target_term}\"";
            } else {
                $lines[] = "   - Translate \"{$t->source_term}\" as \"{$t->target_term}\"";
            }
        }

        return implode("\n", $lines) . "\n";
    }

    private function resolveLanguageName($code)
    {
        $lang = LanguageService::all()->firstWhere('code', $code);
        return $lang ? $lang->name : strtoupper((string) $code);
    }

    private function stripCodeFences($text)
    {
        $text = trim((string) $text);
        $text = preg_replace('/^```(?:json|html|HTML|JSON)?\s*/i', '', $text);
        $text = preg_replace('/\s*```$/', '', $text);
        return trim($text);
    }
}
