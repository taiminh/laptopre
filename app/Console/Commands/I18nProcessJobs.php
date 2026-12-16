<?php

namespace App\Console\Commands;

use App\Model\BlogTranslation;
use App\Model\CategoryTranslation;
use App\Model\ConfigTranslation;
use App\Model\EntityTranslation;
use App\Model\ProductTranslation;
use App\Model\TranslationJob;
use App\Services\AiTranslationService;
use App\Support\HtmlHeadingSanitizer;
use App\Support\SpecHtmlTranslator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class I18nProcessJobs extends Command
{
    protected $signature = 'i18n:process-jobs
                            {--locale=en : Ngôn ngữ cần xử lý}
                            {--limit=15 : Số job xử lý trong 1 lượt cron}
                            {--tier= : Chỉ chạy tier 1 (nhanh) hoặc tier 2 (HTML dài)}';

    protected $description = 'Cron worker xử lý hàng đợi translation_jobs bằng Gemini AI (có atomic lock, batching, hậu kiểm HTML & retry)';

    public function handle(AiTranslationService $ai)
    {
        $startedAt = microtime(true);
        $locale = (string) $this->option('locale');
        $limit  = max(1, min(100, (int) $this->option('limit')));
        $tier   = $this->option('tier');

        $diag = $ai->diagnostics();
        if (empty($diag['has_api_key'])) {
            $errMsg = "[i18n:process-jobs] DỪNG: Thiếu GEMINI_API_KEY (model={$diag['model']}). Hãy kiểm tra .env và chạy: php artisan config:clear && php artisan config:cache";
            $this->error($errMsg);
            AiTranslationService::logI18n('error', $errMsg);
            return 1;
        }

        // 1. Tự động giải phóng các job bị treo > 15 phút (do restart server/timeout)
        $released = TranslationJob::where('status', 'processing')
            ->where('locked_at', '<', now()->subMinutes(15))
            ->update(['status' => 'pending', 'locked_at' => null]);

        if ($released > 0) {
            AiTranslationService::logI18n('warning', "[i18n:process-jobs] Đã giải phóng {$released} job bị treo processing > 15 phút.");
        }

        // Bỏ qua toàn bộ job 'color' cũ (bảng colors dịch trực tiếp bằng ColorTranslator, không chạy AI cron)
        TranslationJob::where('entity_type', 'color')
            ->whereIn('status', ['pending', 'processing', 'failed'])
            ->update([
                'status'       => 'skipped',
                'last_error'   => null,
                'locked_at'    => null,
                'completed_at' => now(),
            ]);

        // 2. Lấy danh sách job ưu tiên Tier 1 (ngắn) trước, sau đó theo priority & ID
        $query = TranslationJob::where('locale', $locale)
            ->where('entity_type', '!=', 'color')
            ->where('status', 'pending')
            ->orderBy('tier', 'asc')
            ->orderBy('priority', 'asc')
            ->orderBy('id', 'asc')
            ->limit($limit);

        if ($tier !== null && $tier !== '') {
            $query->where('tier', (int) $tier);
        }

        $jobs = $query->get();
        if ($jobs->isEmpty()) {
            $msg = "[i18n:process-jobs] [{$locale}] Không còn job pending (model={$diag['model']}).";
            $this->info($msg);
            AiTranslationService::logI18n('info', $msg);
            return 0;
        }

        // Khóa nguyên tử (Atomic lock) các job sắp chạy
        $jobIds = $jobs->pluck('id')->toArray();
        TranslationJob::whereIn('id', $jobIds)->update([
            'status'    => 'processing',
            'locked_at' => now(),
        ]);

        $doneCount = 0;
        $failCount = 0;

        foreach ($jobs as $job) {
            $ok = $this->processSingleJob($job, $ai);
            if ($ok) {
                $doneCount++;
            } else {
                $failCount++;
            }
            // Nghỉ nhẹ 300ms tránh chạm rate limit
            usleep(300000);
        }

        // Xóa cache menu nếu có dịch category
        if ($jobs->contains('entity_type', 'category')) {
            Cache::forget('i18n:' . $locale . ':header_menus');
            Cache::forget('i18n:header_categories:' . $locale);
            Cache::forget('i18n:all_brands:' . $locale);
        }

        $elapsed = round(microtime(true) - $startedAt, 2);
        $remainPending = TranslationJob::where('locale', $locale)->where('status', 'pending')->count();
        $totalFailed   = TranslationJob::where('locale', $locale)->where('status', 'failed')->count();

        $summary = "[i18n:process-jobs] Hoàn tất [{$locale}] ({$elapsed}s, model={$diag['model']}): "
            . "Thành công {$doneCount}, Lỗi {$failCount} | Còn lại pending={$remainPending}, failed={$totalFailed}.";

        $this->info($summary);
        AiTranslationService::logI18n($failCount > 0 && $doneCount === 0 ? 'error' : 'info', $summary);

        return ($failCount > 0 && $doneCount === 0) ? 1 : 0;
    }

    private function processSingleJob(TranslationJob $job, AiTranslationService $ai)
    {
        try {
            if ($job->entity_type === 'product') {
                return $this->processDedicatedJob($job, 'products', ProductTranslation::class, 'product_id', ['name', 'header', 'keyword', 'description', 'promo', 'event', 'config_public_1', 'config_public_2', 'config_public_3', 'config_public_4', 'config_public_5'], ['detail', 'p_title1', 'p_description1', 'p_title2', 'p_description2', 'p_title3', 'p_description3', 'p_title4', 'p_description4'], 'name', $ai);
            }
            if ($job->entity_type === 'config') {
                return $this->processDedicatedJob($job, 'configs', ConfigTranslation::class, 'config_id', ['name', 'description', 'status_description', 'short_param'], ['long_param', 'beauty_param', 'noibat_param', 'content'], 'name', $ai);
            }
            if ($job->entity_type === 'category') {
                return $this->processDedicatedJob($job, 'categories', CategoryTranslation::class, 'category_id', ['name', 'title_seo', 'description_seo', 'header_seo', 'title_section_1'], ['header_content', 'content', 'footer_content'], 'name', $ai);
            }
            if ($job->entity_type === 'blog') {
                return $this->processDedicatedJob($job, 'blogs', BlogTranslation::class, 'blog_id', ['title', 'header', 'description'], ['detail'], 'title', $ai);
            }

            // Shared entity tables
            $sharedConfig = [
                'parameter'     => ['table' => 'parameters',     'fields' => ['name', 'value']],
                'promotion'     => ['table' => 'promotions',     'fields' => ['name', 'description', 'text_active']],
                'gift'          => ['table' => 'gifts',          'fields' => ['name', 'description']],
                'no_gift'       => ['table' => 'no_gifts',       'fields' => ['title', 'description']],
                'branch_market' => ['table' => 'branch_markets', 'fields' => ['name', 'address', 'content', 'activity']],
                'policy'        => ['table' => 'policies',       'fields' => ['question', 'summary', 'answer']],
            ];

            if (!isset($sharedConfig[$job->entity_type])) {
                $job->update(['status' => 'skipped', 'completed_at' => now()]);
                return true;
            }

            return $this->processSharedJob($job, $sharedConfig[$job->entity_type]['table'], $sharedConfig[$job->entity_type]['fields'], $ai);
        } catch (\Throwable $e) {
            $this->markFailed($job, $e->getMessage());
            return false;
        }
    }

    private function processDedicatedJob(TranslationJob $job, $sourceTable, $transModelClass, $fkCol, array $fastFields, array $heavyFields, $slugSourceField, AiTranslationService $ai)
    {
        $source = DB::table($sourceTable)->where('id', $job->entity_id)->first();
        if (!$source) {
            $job->update(['status' => 'skipped', 'completed_at' => now()]);
            return true;
        }

        $existing = $transModelClass::where($fkCol, $job->entity_id)->where('locale', $job->locale)->first();
        if ($existing && $existing->is_locked) {
            $job->update(['status' => 'skipped', 'completed_at' => now()]);
            return true;
        }

        $tokens = 0;
        $updateData = ['translated_at' => now()];

        if ((int) $job->tier === 1) {
            $payload = [];
            foreach ($fastFields as $f) {
                $val = trim((string) ($source->{$f} ?? ''));
                if ($val !== '') {
                    $payload[$f] = $val;
                }
            }
            if (!empty($payload)) {
                $res = $ai->translateJsonMap($payload, $job->locale, "Entity: {$job->entity_type} short fields");
                if (!$res['success']) {
                    $this->markFailed($job, $res['error']);
                    return false;
                }
                $tokens += $res['tokens'];
                foreach ($res['data'] as $k => $v) {
                    if (in_array($k, $fastFields, true) && is_string($v)) {
                        $updateData[$k] = $v;
                    }
                }
                // Tự sinh slug ngôn ngữ đích gọn gàng (hoặc giữ slug gốc)
                if (!empty($updateData[$slugSourceField])) {
                    $updateData['slug'] = Str::slug($updateData[$slugSourceField]) ?: ($source->slug ?? null);
                } elseif (!empty($source->slug)) {
                    $updateData['slug'] = $source->slug;
                }
            }
            $updateData['source_hash'] = $job->source_hash;
        } else {
            // Tier 2: Dịch HTML nặng từng trường với hậu kiểm bảo toàn CSS/ảnh (tối ưu siêu tiết kiệm token cho configs)
            $configProductType = null;
            $hasConfigBeauty = false;
            if ($job->entity_type === 'config') {
                $hasConfigBeauty = trim((string) ($source->beauty_param ?? '')) !== '';
                $configProductType = DB::table('configs as cfg')
                    ->join('colors as col', 'col.id', '=', 'cfg.color_id')
                    ->join('products as p', 'p.id', '=', 'col.product_id')
                    ->where('cfg.id', $job->entity_id)
                    ->value('p.type');
            }

            foreach ($heavyFields as $hf) {
                if ($job->entity_type === 'config' && $hf === 'long_param' && $hasConfigBeauty && $configProductType !== 'phan-mem') {
                    // Laptop/PC/Màn hình dùng beauty_param ngoài giao diện -> bỏ qua long_param để tiết kiệm >50% token
                    continue;
                }

                $raw = trim((string) ($source->{$hf} ?? ''));
                if ($raw === '') {
                    continue;
                }

                $isHtml = ($raw !== strip_tags($raw));
                if ($job->entity_type === 'config' && $job->locale === 'en' && in_array($hf, ['noibat_param', 'beauty_param', 'long_param'], true) && $isHtml) {
                    $remaining = SpecHtmlTranslator::extractRemainingVietnameseSegments($raw, 'en');
                    if (empty($remaining)) {
                        $updateData[$hf] = SpecHtmlTranslator::translateHtmlLocal($raw, 'en');
                        continue;
                    }
                    if (count($remaining) <= 80) {
                        $segPayload = [];
                        foreach ($remaining as $idx => $seg) {
                            $segPayload['p' . $idx] = $seg;
                        }
                        $res = $ai->translateJsonMap($segPayload, 'en', 'Laptop/PC/Monitor technical specification values');
                        if (!$res['success']) {
                            $this->markFailed($job, "Field {$hf}: " . $res['error']);
                            return false;
                        }
                        $tokens += (int) ($res['tokens'] ?? 0);
                        $segMap = [];
                        foreach ($remaining as $idx => $seg) {
                            $k = 'p' . $idx;
                            if (isset($res['data'][$k]) && is_string($res['data'][$k]) && trim($res['data'][$k]) !== '') {
                                $segMap[$seg] = trim($res['data'][$k]);
                            }
                        }
                        $updateData[$hf] = SpecHtmlTranslator::translateHtmlWithMap($raw, $segMap, 'en');
                        continue;
                    }
                }

                if ($isHtml) {
                    $res = $ai->translateHtml($raw, $job->locale, (string) ($source->{$slugSourceField} ?? ''));
                    if (!$res['success']) {
                        $this->markFailed($job, "Field {$hf}: " . $res['error']);
                        return false;
                    }
                    $tokens += $res['tokens'];
                    $updateData[$hf] = $res['html'];
                } else {
                    $res = $ai->translateJsonMap([$hf => $raw], $job->locale, "Entity: {$job->entity_type} detail text");
                    if (!$res['success']) {
                        $this->markFailed($job, "Field {$hf}: " . $res['error']);
                        return false;
                    }
                    $tokens += $res['tokens'];
                    $updateData[$hf] = (string) ($res['data'][$hf] ?? $raw);
                }
            }
            if ($job->entity_type === 'config') {
                $updateData['heavy_source_hash'] = $job->source_hash;
            }
        }

        $transModelClass::updateOrCreate(
            [$fkCol => $job->entity_id, 'locale' => $job->locale],
            $updateData
        );

        $job->update([
            'status'       => 'done',
            'tokens_used'  => $tokens,
            'last_error'   => null,
            'completed_at' => now(),
        ]);

        return true;
    }

    private function processSharedJob(TranslationJob $job, $sourceTable, array $fields, AiTranslationService $ai)
    {
        $source = DB::table($sourceTable)->where('id', $job->entity_id)->first();
        if (!$source) {
            $job->update(['status' => 'skipped', 'completed_at' => now()]);
            return true;
        }

        $shortPayload = [];
        $htmlFields = [];
        foreach ($fields as $f) {
            $v = trim((string) ($source->{$f} ?? ''));
            if ($v === '') {
                continue;
            }
            if ($v !== strip_tags($v) && mb_strlen($v) > 300) {
                $htmlFields[$f] = $v;
            } else {
                $shortPayload[$f] = $v;
            }
        }

        $tokens = 0;
        $translatedMap = [];

        if (!empty($shortPayload)) {
            $res = $ai->translateJsonMap($shortPayload, $job->locale, "Entity: {$job->entity_type}");
            if (!$res['success']) {
                $this->markFailed($job, $res['error']);
                return false;
            }
            $tokens += $res['tokens'];
            $translatedMap = array_merge($translatedMap, $res['data']);
        }

        foreach ($htmlFields as $f => $html) {
            $res = $ai->translateHtml($html, $job->locale, $job->entity_type . ' #' . $job->entity_id);
            if (!$res['success']) {
                $this->markFailed($job, "Field {$f}: " . $res['error']);
                return false;
            }
            $tokens += $res['tokens'];
            $translatedMap[$f] = $res['html'];
        }

        foreach ($translatedMap as $field => $val) {
            if (!is_string($val)) {
                continue;
            }
            if (HtmlHeadingSanitizer::hasH1($val)) {
                $val = HtmlHeadingSanitizer::stripH1($val);
                $translatedMap[$field] = $val;
            }
            $existing = EntityTranslation::where('entity_type', $job->entity_type)
                ->where('entity_id', $job->entity_id)
                ->where('locale', $job->locale)
                ->where('field', $field)
                ->first();
            if ($existing && $existing->is_locked) {
                continue;
            }
            EntityTranslation::updateOrCreate(
                [
                    'entity_type' => $job->entity_type,
                    'entity_id'   => $job->entity_id,
                    'locale'      => $job->locale,
                    'field'       => $field,
                ],
                [
                    'value'         => $val,
                    'source_hash'   => $job->source_hash,
                    'translated_at' => now(),
                ]
            );
        }

        // Đồng bộ Policy cũ & mới về cùng 1 chuẩn chung (cả entity_translations + slug + các cột *_en trên bảng policies)
        if ($job->entity_type === 'policy') {
            $enSlug = !empty($translatedMap['question'])
                ? (Str::slug($translatedMap['question']) ?: ($source->slug ?? null))
                : ($source->slug_en ?? $source->slug ?? null);
            if ($enSlug) {
                EntityTranslation::updateOrCreate(
                    ['entity_type' => 'policy', 'entity_id' => $job->entity_id, 'locale' => $job->locale, 'field' => 'slug'],
                    ['value' => $enSlug, 'source_hash' => $job->source_hash, 'translated_at' => now()]
                );
            }
            if ($job->locale === 'en' && Schema::hasColumn('policies', 'answer_en')) {
                $policyUpdate = ['updated_at' => now()];
                if (!empty($translatedMap['question']) && Schema::hasColumn('policies', 'question_en')) {
                    $policyUpdate['question_en'] = $translatedMap['question'];
                }
                if ($enSlug && Schema::hasColumn('policies', 'slug_en')) {
                    $policyUpdate['slug_en'] = $enSlug;
                }
                if (isset($translatedMap['summary']) && Schema::hasColumn('policies', 'summary_en')) {
                    $policyUpdate['summary_en'] = $translatedMap['summary'];
                }
                if (isset($translatedMap['answer'])) {
                    $policyUpdate['answer_en'] = $translatedMap['answer'];
                }
                if (Schema::hasColumn('policies', 'is_en') && ($source->type ?? '') === 'active') {
                    $policyUpdate['is_en'] = 1;
                }
                DB::table('policies')->where('id', $job->entity_id)->update($policyUpdate);
            }
        }

        $job->update([
            'status'       => 'done',
            'tokens_used'  => $tokens,
            'last_error'   => null,
            'completed_at' => now(),
        ]);

        return true;
    }

    private function markFailed(TranslationJob $job, $errorMessage)
    {
        $attempts = $job->attempts + 1;
        $status = $attempts >= $job->max_attempts ? 'failed' : 'pending';
        $shortErr = mb_substr((string) $errorMessage, 0, 1000);
        $job->update([
            'status'     => $status,
            'attempts'   => $attempts,
            'last_error' => $shortErr,
            'locked_at'  => null,
        ]);

        AiTranslationService::logI18n('warning', "[i18n:process-jobs] Job #{$job->id} ({$job->entity_type}:{$job->entity_id} tier={$job->tier}) lần {$attempts}/{$job->max_attempts} -> {$status} | {$shortErr}");
    }
}
