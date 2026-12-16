<?php

namespace App\Console\Commands;

use App\Model\TranslationJob;
use App\Services\AiTranslationService;
use App\Services\LanguageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class I18nEnqueueChanges extends Command
{
    protected $signature = 'i18n:enqueue-changes
                            {--locale= : Chỉ quét 1 locale cụ thể (mặc định quét tất cả ngôn ngữ bật auto_translate)}
                            {--entity= : Chỉ quét 1 loại dữ liệu (category,parameter,promotion,gift,no_gift,branch_market,policy,product,config,blog)}
                            {--include-inactive : Bao gồm cả sản phẩm/cấu hình/bài viết đang ẩn (active=0)}
                            {--retry-failed : Đặt lại các job từng bị lỗi (failed) để thử dịch lại}';

    protected $description = 'Quét dữ liệu mới hoặc đã chỉnh sửa tiếng Việt (qua source_hash) và đẩy vào hàng đợi translation_jobs';

    public function handle()
    {
        $startedAt = microtime(true);
        $specificLocale = $this->option('locale');
        $specificEntity = $this->option('entity');
        $includeInactive = (bool) $this->option('include-inactive');
        $retryFailed = (bool) $this->option('retry-failed');

        $defaultLocale = LanguageService::defaultCode();
        $targetLocales = $specificLocale
            ? [$specificLocale]
            : LanguageService::all()
                ->filter(function ($l) use ($defaultLocale) {
                    return $l->code !== $defaultLocale && $l->auto_translate;
                })
                ->pluck('code')
                ->toArray();

        if (empty($targetLocales)) {
            $msg = '[i18n:enqueue-changes] Không có ngôn ngữ nào bật auto_translate.';
            $this->info($msg);
            AiTranslationService::logI18n('info', $msg);
            return 0;
        }

        $entities = $specificEntity
            ? [$specificEntity]
            : ['category', 'parameter', 'promotion', 'gift', 'no_gift', 'branch_market', 'policy', 'product', 'config', 'blog'];

        $totalQueued = 0;
        $preservedFailed = 0;

        foreach ($targetLocales as $locale) {
            foreach ($entities as $entity) {
                $stats = $this->enqueueEntity($entity, $locale, $includeInactive, $retryFailed);
                $queued = (int) ($stats['queued'] ?? 0);
                $keptFailed = (int) ($stats['preserved_failed'] ?? 0);
                $totalQueued += $queued;
                $preservedFailed += $keptFailed;
                if ($queued > 0) {
                    $this->line(" [{$locale}] {$entity}: +{$queued} job");
                }
            }
        }

        $elapsed = round(microtime(true) - $startedAt, 2);
        $pendingTotal = TranslationJob::whereIn('locale', $targetLocales)->where('status', 'pending')->count();
        $failedTotal  = TranslationJob::whereIn('locale', $targetLocales)->where('status', 'failed')->count();
        $doneTotal    = TranslationJob::whereIn('locale', $targetLocales)->where('status', 'done')->count();

        $summary = "[i18n:enqueue-changes] Hoàn tất quét đồng bộ ({$elapsed}s, locales=" . implode(',', $targetLocales) . "): "
            . "+{$totalQueued} job mới/cập nhật, giữ nguyên {$preservedFailed} job lỗi | "
            . "Hàng đợi: pending={$pendingTotal}, done={$doneTotal}, failed={$failedTotal}.";

        $this->info($summary);
        AiTranslationService::logI18n('info', $summary);
        return 0;
    }

    private function enqueueEntity($entity, $locale, $includeInactive, $retryFailed)
    {
        switch ($entity) {
            case 'category':
                return $this->enqueueDedicated('category', 'categories', 'category_translations', 'category_id', ['name', 'title_seo', 'description_seo', 'header_seo', 'title_section_1'], ['header_content', 'content', 'footer_content'], $locale, 1, false, true, $retryFailed);
            case 'product':
                return $this->enqueueDedicated('product', 'products', 'product_translations', 'product_id', ['name', 'header', 'keyword', 'description', 'promo', 'event', 'config_public_1', 'config_public_2', 'config_public_3', 'config_public_4', 'config_public_5'], ['detail', 'p_title1', 'p_description1', 'p_title2', 'p_description2', 'p_title3', 'p_description3', 'p_title4', 'p_description4'], $locale, 2, !$includeInactive, false, $retryFailed);
            case 'config':
                return $this->enqueueDedicated('config', 'configs', 'config_translations', 'config_id', ['name', 'description', 'status_description', 'short_param'], ['long_param', 'beauty_param', 'noibat_param', 'content'], $locale, 2, !$includeInactive, false, $retryFailed);
            case 'blog':
                return $this->enqueueDedicated('blog', 'blogs', 'blog_translations', 'blog_id', ['title', 'header', 'description'], ['detail'], $locale, 3, !$includeInactive, false, $retryFailed);
            case 'parameter':
                return $this->enqueueShared('parameter', 'parameters', ['name', 'value'], $locale, 1, $retryFailed);
            case 'promotion':
                return $this->enqueueShared('promotion', 'promotions', ['name', 'description', 'text_active'], $locale, 1, $retryFailed);
            case 'gift':
                return $this->enqueueShared('gift', 'gifts', ['name', 'description'], $locale, 1, $retryFailed);
            case 'no_gift':
                return $this->enqueueShared('no_gift', 'no_gifts', ['title', 'description'], $locale, 1, $retryFailed);
            case 'branch_market':
                return $this->enqueueShared('branch_market', 'branch_markets', ['name', 'address', 'content', 'activity'], $locale, 1, $retryFailed);
            case 'policy':
                return $this->enqueueShared('policy', 'policies', ['question', 'summary', 'answer'], $locale, 3, $retryFailed);
            default:
                return ['queued' => 0, 'preserved_failed' => 0];
        }
    }

    private function enqueueDedicated($entity, $sourceTable, $transTable, $fkCol, array $fastFields, array $heavyFields, $locale, $basePriority, $onlyActive, $skipActiveCheck, $retryFailed)
    {
        $selectCols = array_unique(array_merge(['id'], $fastFields, $heavyFields));
        if (!$skipActiveCheck && $onlyActive) {
            $selectCols[] = 'active';
        }

        // Load trạng thái bản dịch hiện tại 1 lần (tránh N+1 query trên hàng nghìn dòng)
        $existingMap = DB::table($transTable)
            ->where('locale', $locale)
            ->get([$fkCol, 'source_hash', 'is_locked'])
            ->keyBy($fkCol);

        // Preload trạng thái job hiện tại để không bao giờ xóa mất last_error / failed khi cron chạy lại mỗi 15 phút
        $existingJobs = $this->loadExistingJobsMap($entity, $locale);

        $queued = 0;
        $preservedFailed = 0;
        $query = DB::table($sourceTable)->select($selectCols)->orderBy('id', 'desc');
        if (!$skipActiveCheck && $onlyActive) {
            $query->where('active', 1);
        }

        $query->chunk(500, function ($rows) use ($entity, $fastFields, $heavyFields, $locale, $basePriority, $existingMap, $existingJobs, $transTable, $fkCol, $retryFailed, &$queued, &$preservedFailed) {
            foreach ($rows as $row) {
                $fastPayload = [];
                foreach ($fastFields as $f) {
                    $fastPayload[$f] = (string) ($row->{$f} ?? '');
                }
                $fastHash = hash('sha256', $this->safeJsonEncode($fastPayload));

                $existing = $existingMap->get($row->id);
                if ($existing && $existing->is_locked) {
                    // Không ghi đè bản đã biên tập tay, chỉ đánh dấu needs_review nếu bản gốc thay đổi
                    if ($existing->source_hash !== $fastHash) {
                        DB::table($transTable)->where($fkCol, $row->id)->where('locale', $locale)->update(['needs_review' => 1]);
                    }
                    continue;
                }

                // Tier 1: Trường ngắn/SEO (chạy batch siêu nhanh)
                if (!$existing || $existing->source_hash !== $fastHash) {
                    $existingTier1Job = $existingJobs->get($row->id . ':1');
                    $decision = $this->evaluateJobEnqueue($existingTier1Job, $fastHash, $basePriority, $retryFailed, false);
                    if ($decision === 'enqueue') {
                        $this->upsertJob($entity, $row->id, $locale, 1, $basePriority, $fastHash);
                        $queued++;
                    } elseif ($decision === 'preserved_failed') {
                        $preservedFailed++;
                    }
                }

                // Tier 2: Nội dung HTML dài (chạy nền sau Tier 1)
                $hasHeavy = false;
                $heavyPayload = [];
                foreach ($heavyFields as $hf) {
                    $val = trim((string) ($row->{$hf} ?? ''));
                    $heavyPayload[$hf] = $val;
                    if ($val !== '') {
                        $hasHeavy = true;
                    }
                }
                if ($hasHeavy) {
                    $heavyHash = hash('sha256', $this->safeJsonEncode($heavyPayload));
                    $heavyPriority = min(4, $basePriority + 2);
                    $existingHeavyJob = $existingJobs->get($row->id . ':2');
                    $decision = $this->evaluateJobEnqueue($existingHeavyJob, $heavyHash, $heavyPriority, $retryFailed, true);
                    if ($decision === 'enqueue') {
                        $this->upsertJob($entity, $row->id, $locale, 2, $heavyPriority, $heavyHash);
                        $queued++;
                    } elseif ($decision === 'preserved_failed') {
                        $preservedFailed++;
                    }
                }
            }
        });

        return ['queued' => $queued, 'preserved_failed' => $preservedFailed];
    }

    private function enqueueShared($entity, $sourceTable, array $fields, $locale, $priority, $retryFailed)
    {
        $existingMap = DB::table('entity_translations')
            ->where('entity_type', $entity)
            ->where('locale', $locale)
            ->get(['entity_id', 'field', 'source_hash', 'is_locked'])
            ->groupBy('entity_id');

        $existingJobs = $this->loadExistingJobsMap($entity, $locale);

        $queued = 0;
        $preservedFailed = 0;
        $selectCols = array_unique(array_merge(['id'], $fields));

        DB::table($sourceTable)->select($selectCols)->orderBy('id', 'asc')->chunk(500, function ($rows) use ($entity, $fields, $locale, $priority, $existingMap, $existingJobs, $retryFailed, &$queued, &$preservedFailed) {
            foreach ($rows as $row) {
                $payload = [];
                $hasContent = false;
                foreach ($fields as $f) {
                    $v = trim((string) ($row->{$f} ?? ''));
                    $payload[$f] = $v;
                    if ($v !== '') {
                        $hasContent = true;
                    }
                }
                if (!$hasContent) {
                    continue;
                }

                $hash = hash('sha256', $this->safeJsonEncode($payload));
                $existingRows = $existingMap->get($row->id);

                if ($existingRows && $existingRows->contains('is_locked', 1)) {
                    continue;
                }

                $firstHash = $existingRows ? ($existingRows->first()->source_hash ?? null) : null;
                if (!$existingRows || $firstHash !== $hash) {
                    $existingJob = $existingJobs->get($row->id . ':1');
                    $decision = $this->evaluateJobEnqueue($existingJob, $hash, $priority, $retryFailed, false);
                    if ($decision === 'enqueue') {
                        $this->upsertJob($entity, $row->id, $locale, 1, $priority, $hash);
                        $queued++;
                    } elseif ($decision === 'preserved_failed') {
                        $preservedFailed++;
                    }
                }
            }
        });

        return ['queued' => $queued, 'preserved_failed' => $preservedFailed];
    }

    private function loadExistingJobsMap($entity, $locale)
    {
        return DB::table('translation_jobs')
            ->where('entity_type', $entity)
            ->where('locale', $locale)
            ->get(['id', 'entity_id', 'tier', 'status', 'source_hash', 'priority'])
            ->keyBy(function ($j) {
                return $j->entity_id . ':' . $j->tier;
            });
    }

    /**
     * Quyết định có cần đưa/đặt lại job vào hàng đợi hay giữ nguyên trạng thái hiện tại.
     *
     * @return string 'enqueue'|'preserved_failed'|'skip'
     */
    private function evaluateJobEnqueue($existingJob, $targetHash, $targetPriority, $retryFailed, $trustDoneWhenHashMatches)
    {
        if (!$existingJob) {
            return 'enqueue';
        }

        // Nếu dữ liệu nguồn tiếng Việt thực sự vừa sửa đổi -> phải dịch lại
        if ((string) $existingJob->source_hash !== (string) $targetHash) {
            return 'enqueue';
        }

        $status = (string) $existingJob->status;

        if ($status === 'failed') {
            return $retryFailed ? 'enqueue' : 'preserved_failed';
        }

        if (in_array($status, ['pending', 'processing', 'skipped'], true)) {
            if ($status === 'pending' && (int) $existingJob->priority !== (int) $targetPriority) {
                TranslationJob::where('id', $existingJob->id)->update(['priority' => (int) $targetPriority]);
            }
            return 'skip';
        }

        if ($status === 'done') {
            return $trustDoneWhenHashMatches ? 'skip' : 'enqueue';
        }

        return 'enqueue';
    }

    private function safeJsonEncode(array $payload)
    {
        $flags = JSON_UNESCAPED_UNICODE | (defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0);
        $json = json_encode($payload, $flags);
        return $json !== false ? $json : serialize($payload);
    }

    private function upsertJob($entity, $entityId, $locale, $tier, $priority, $sourceHash)
    {
        TranslationJob::updateOrCreate(
            [
                'entity_type' => $entity,
                'entity_id'   => $entityId,
                'locale'      => $locale,
                'tier'        => $tier,
            ],
            [
                'priority'    => $priority,
                'source_hash' => $sourceHash,
                'status'      => 'pending',
                'attempts'    => 0,
                'last_error'  => null,
                'locked_at'   => null,
            ]
        );
    }
}
