<?php

namespace App\Console\Commands;

use App\Services\AiTranslationService;
use App\Support\HtmlHeadingSanitizer;
use App\Support\SpecHtmlTranslator;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class I18nTranslateConfigsSmart extends Command
{
    protected $signature = 'i18n:translate-configs-smart
                            {--locale=en : Ngôn ngữ đích (mặc định en)}
                            {--mode=hybrid : local (0 token) | hybrid (local + AI gộp trùng cho cụm còn sót)}
                            {--batch-size=60 : Số cụm text duy nhất gửi Gemini mỗi lượt}
                            {--max-ai-batches=50 : Giới hạn tối đa số batch AI mỗi lần chạy}
                            {--limit=0 : Giới hạn số cấu hình xử lý mỗi lượt (0 = tất cả)}
                            {--only-in-stock : Chỉ dịch cấu hình của sản phẩm đang Còn hàng (status=1)}
                            {--force : Dịch lại kể cả bản ghi đã có bản dịch (trừ is_locked=1)}
                            {--dry-run : Chỉ thống kê số cụm còn sót & ước tính token, không gọi AI và không ghi DB}';

    protected $description = 'Dịch thông số kỹ thuật Tier 2 (beauty_param, noibat_param, long_param) siêu tiết kiệm token bằng từ điển local + gộp trùng cụm text';

    public function handle(AiTranslationService $ai)
    {
        $startedAt    = microtime(true);
        $locale       = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $this->option('locale')) ?: 'en';
        $mode         = strtolower(trim((string) $this->option('mode')));
        $batchSize    = max(10, min(100, (int) $this->option('batch-size')));
        $maxAiBatches = max(0, (int) $this->option('max-ai-batches'));
        $limit        = max(0, (int) $this->option('limit'));
        $onlyInStock  = (bool) $this->option('only-in-stock');
        $force        = (bool) $this->option('force');
        $dryRun       = (bool) $this->option('dry-run');

        if (!in_array($mode, ['local', 'hybrid'], true)) {
            $this->error("Chế độ --mode={$mode} không hợp lệ. Chỉ nhận 'local' hoặc 'hybrid'.");
            return 1;
        }

        if ($locale !== 'en' && $mode === 'local') {
            $this->warn('Từ điển local hiện tối ưu cho locale=en; chuyển sang --mode=hybrid để dịch sang ' . $locale);
        }

        // 1. Nạp danh sách cấu hình active kèm loại SP
        $query = DB::table('configs as cfg')
            ->join('colors as col', 'col.id', '=', 'cfg.color_id')
            ->join('products as p', 'p.id', '=', 'col.product_id')
            ->where('cfg.active', 1)
            ->orderBy('cfg.id', 'desc')
            ->select([
                'cfg.id',
                'cfg.name',
                'cfg.noibat_param',
                'cfg.beauty_param',
                'cfg.long_param',
                'cfg.content',
                'p.type as product_type',
                'p.status as product_status',
            ]);

        if ($onlyInStock) {
            $query->where('p.status', 1);
        }
        if ($limit > 0) {
            $query->limit($limit);
        }

        $configs = $query->get();
        if ($configs->isEmpty()) {
            $this->info('Không tìm thấy cấu hình active nào phù hợp.');
            return 0;
        }

        $existingTrans = DB::table('config_translations')
            ->where('locale', $locale)
            ->get(['id', 'config_id', 'is_locked', 'noibat_param', 'beauty_param', 'long_param', 'content'])
            ->keyBy('config_id');

        $cachePath = storage_path("app/i18n_spec_phrase_cache_{$locale}.json");
        $phraseCache = $this->loadPhraseCache($cachePath);

        // 2. Xác định danh sách cần dịch
        $targets = [];
        $skippedLocked = 0;
        $skippedAlreadyDone = 0;

        foreach ($configs as $cfg) {
            $tr = $existingTrans->get($cfg->id);
            if ($tr && (int) $tr->is_locked === 1) {
                $skippedLocked++;
                continue;
            }

            $fieldsNeeded = $this->resolveTargetFieldsForConfig($cfg, $tr, $force);
            if (empty($fieldsNeeded)) {
                $skippedAlreadyDone++;
                continue;
            }

            $targets[] = [
                'cfg'      => $cfg,
                'existing' => $tr,
                'fields'   => $fieldsNeeded,
            ];
        }

        $totalTargets = count($targets);
        if ($totalTargets === 0) {
            $this->info('Tất cả cấu hình cần thiết đã được dịch đầy đủ!');
            return 0;
        }

        // Chỉ trích & thống kê cụm chữ còn sót khi chạy --dry-run hoặc --mode=hybrid
        // (mode=local chạy thẳng ghi DB trong vài giây, tránh tốn thời gian idle ngắt kết nối MySQL)
        $uncachedPhrases = [];
        $localOnlySolvedCount = 0;

        if ($dryRun || $mode === 'hybrid') {
            foreach ($targets as $item) {
                $hasUncached = false;
                foreach ($item['fields'] as $rawHtml) {
                    $remaining = SpecHtmlTranslator::extractRemainingVietnameseSegments($rawHtml, $locale);
                    foreach ($remaining as $seg) {
                        if (!isset($phraseCache[$seg]) || trim((string) $phraseCache[$seg]) === '') {
                            $uncachedPhrases[$seg] = $seg;
                            $hasUncached = true;
                        }
                    }
                }
                if (!$hasUncached) {
                    $localOnlySolvedCount++;
                }
            }
        }

        $uniqueNewCount = count($uncachedPhrases);
        $estTokens = $uniqueNewCount * 35;

        $this->info("=== THỐNG KÊ TỐI ƯU TIER 2 CONFIGS ({$locale}, mode={$mode}) ===");
        $this->line(' - Tổng cấu hình active quét: ' . $configs->count());
        $this->line(' - Đã có bản dịch / không có HTML: ' . $skippedAlreadyDone . ' (locked: ' . $skippedLocked . ')');
        $this->line(' - Cấu hình sẽ cập nhật: ' . $totalTargets);
        if ($dryRun || $mode === 'hybrid') {
            $this->line(' - Xong 100% không cần gọi AI (từ điển + cache cũ): ' . $localOnlySolvedCount);
            $this->line(' - Số cụm chữ tiếng Việt DUY NHẤT còn sót: ' . $uniqueNewCount);
            $this->line(' - Ước tính token AI cần dùng: ~' . number_format($estTokens) . ' tokens');
        }

        if ($dryRun) {
            $this->info('[DRY-RUN] Chưa gọi AI và chưa ghi DB.');
            return 0;
        }

        // 3. Nếu mode=hybrid & còn cụm chưa dịch -> gửi batch gộp trùng sang Gemini
        $totalTokensUsed = 0;
        $remainingBatches = 0;
        if ($mode === 'hybrid' && $uniqueNewCount > 0 && $maxAiBatches > 0) {
            $diag = $ai->diagnostics();
            if (empty($diag['has_api_key'])) {
                $this->error('Thiếu GEMINI_API_KEY để chạy mode=hybrid. Bạn có thể chạy --mode=local (0 token) trước.');
                return 1;
            }

            $chunks = array_chunk(array_values($uncachedPhrases), $batchSize);
            $totalChunks = count($chunks);
            $batchesToRun = min($totalChunks, $maxAiBatches);
            $remainingBatches = max(0, $totalChunks - $batchesToRun);
            $this->info("Bắt đầu gọi AI cho {$batchesToRun}/{$totalChunks} batch (mỗi batch {$batchSize} cụm duy nhất)...");

            for ($i = 0; $i < $batchesToRun; $i++) {
                $chunk = $chunks[$i];
                $payloadMap = [];
                foreach ($chunk as $idx => $phrase) {
                    $payloadMap['p' . $idx] = $phrase;
                }

                $res = $ai->translateJsonMap(
                    $payloadMap,
                    $locale,
                    'Laptop, PC, Monitor & IT hardware technical specification values (concise engineering English)'
                );

                if (!$res['success']) {
                    $this->warn("Batch " . ($i + 1) . " lỗi: " . $res['error'] . " — đã lưu cache các batch trước đó.");
                    break;
                }

                $totalTokensUsed += (int) ($res['tokens'] ?? 0);
                foreach ($chunk as $idx => $origPhrase) {
                    $k = 'p' . $idx;
                    if (isset($res['data'][$k]) && is_string($res['data'][$k]) && trim($res['data'][$k]) !== '') {
                        $phraseCache[$origPhrase] = trim($res['data'][$k]);
                    }
                }

                $this->savePhraseCache($cachePath, $phraseCache);
                $this->line('  + Batch ' . ($i + 1) . "/{$batchesToRun} OK (+{$res['tokens']} tokens)");
                usleep(300000);
            }
        }

        // 4. Kết nối lại MySQL sau khi quét/gọi AI để tránh lỗi 2006 Server has gone away
        $this->reconnectDb();

        $updatedCount = 0;
        $doneJobIds = [];
        $now = now();

        foreach ($targets as $item) {
            $cfg = $item['cfg'];
            $existing = $item['existing'];
            $updateData = [
                'translated_at' => $now,
                'updated_at'    => $now,
            ];

            foreach ($item['fields'] as $field => $rawHtml) {
                $translated = SpecHtmlTranslator::translateHtmlWithMap($rawHtml, $phraseCache, $locale);
                if (HtmlHeadingSanitizer::hasH1($translated)) {
                    $translated = HtmlHeadingSanitizer::stripH1($translated);
                }
                $updateData[$field] = $translated;
            }

            $heavyPayload = [
                'long_param'   => trim((string) ($cfg->long_param ?? '')),
                'beauty_param' => trim((string) ($cfg->beauty_param ?? '')),
                'noibat_param' => trim((string) ($cfg->noibat_param ?? '')),
                'content'      => trim((string) ($cfg->content ?? '')),
            ];
            $updateData['heavy_source_hash'] = hash('sha256', $this->safeJsonEncode($heavyPayload));

            $this->runWithDbReconnect(function () use ($cfg, $existing, $locale, $updateData, $now) {
                if ($existing && !empty($existing->id)) {
                    DB::table('config_translations')
                        ->where('id', $existing->id)
                        ->update($updateData);
                } else {
                    $insertRow = array_merge([
                        'config_id'  => $cfg->id,
                        'locale'     => $locale,
                        'created_at' => $now,
                    ], $updateData);
                    DB::table('config_translations')->updateOrInsert(
                        ['config_id' => $cfg->id, 'locale' => $locale],
                        $insertRow
                    );
                }
            });

            $updatedCount++;
            $doneJobIds[] = $cfg->id;

            if ($updatedCount % 500 === 0) {
                $this->line("  -> Đã lưu {$updatedCount}/{$totalTargets} cấu hình...");
            }
        }

        if (!empty($doneJobIds)) {
            $this->reconnectDb();
            foreach (array_chunk($doneJobIds, 500) as $idChunk) {
                $this->runWithDbReconnect(function () use ($locale, $idChunk, $now) {
                    DB::table('translation_jobs')
                        ->where('entity_type', 'config')
                        ->where('tier', 2)
                        ->where('locale', $locale)
                        ->whereIn('entity_id', $idChunk)
                        ->whereIn('status', ['pending', 'processing', 'failed'])
                        ->update([
                            'status'       => 'done',
                            'last_error'   => null,
                            'locked_at'    => null,
                            'completed_at' => $now,
                            'updated_at'   => $now,
                        ]);
                });
            }
        }

        $elapsed = round(microtime(true) - $startedAt, 2);
        $summary = "[i18n:translate-configs-smart] Hoàn tất [{$locale}] ({$elapsed}s, mode={$mode}): Đã cập nhật {$updatedCount} cấu hình | Tổng token AI: " . number_format($totalTokensUsed);
        $this->info($summary);

        if ($remainingBatches > 0) {
            $this->warn("Còn {$remainingBatches} batch cụm từ mới chưa dịch (vì --max-ai-batches={$maxAiBatches}). Chạy lại cùng lệnh + --force để dịch tiếp từ cache mà không tốn lại token cũ.");
        }

        AiTranslationService::logI18n('info', $summary);

        return 0;
    }

    /**
     * Kết nối lại DB an toàn để chống lỗi 2006 Server has gone away trên shared hosting.
     *
     * @return void
     */
    private function reconnectDb()
    {
        try {
            DB::disconnect();
            DB::reconnect();
        } catch (\Throwable $e) {
        }
    }

    /**
     * Thực thi thao tác DB với 1 lần tự reconnect + retry nếu gặp lỗi 2006 / 2013.
     *
     * @param  callable  $callback
     * @return mixed
     */
    private function runWithDbReconnect(callable $callback)
    {
        try {
            return $callback();
        } catch (QueryException $e) {
            $msg = strtolower($e->getMessage());
            if (strpos($msg, '2006') !== false || strpos($msg, 'gone away') !== false || strpos($msg, '2013') !== false || strpos($msg, 'lost connection') !== false) {
                $this->reconnectDb();
                return $callback();
            }
            throw $e;
        }
    }

    /**
     * Chỉ lấy những trường thực sự cần hiển thị và chưa được dịch cho 1 cấu hình.
     *
     * @param  object       $cfg
     * @param  object|null  $existingTr
     * @param  bool         $force
     * @return array
     */
    private function resolveTargetFieldsForConfig($cfg, $existingTr, $force)
    {
        $fields = [];
        $hasBeauty = trim((string) ($cfg->beauty_param ?? '')) !== '';
        $isSoftware = ((string) ($cfg->product_type ?? '')) === 'phan-mem';

        $candidates = ['noibat_param', 'beauty_param', 'content'];
        if ($isSoftware || !$hasBeauty) {
            $candidates[] = 'long_param';
        }

        foreach ($candidates as $f) {
            $raw = trim((string) ($cfg->{$f} ?? ''));
            if ($raw === '') {
                continue;
            }
            $alreadyTranslated = $existingTr && trim((string) ($existingTr->{$f} ?? '')) !== '';
            if (!$force && $alreadyTranslated) {
                continue;
            }
            $fields[$f] = $raw;
        }

        return $fields;
    }

    private function loadPhraseCache($path)
    {
        if (!is_file($path)) {
            return [];
        }
        $raw = @file_get_contents($path);
        $data = $raw ? json_decode($raw, true) : null;
        return is_array($data) ? $data : [];
    }

    private function savePhraseCache($path, array $cache)
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        ksort($cache);
        $json = json_encode($cache, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        if ($json !== false) {
            $tmp = $path . '.tmp.' . uniqid('', true);
            @file_put_contents($tmp, $json, LOCK_EX);
            @rename($tmp, $path);
        }
    }

    private function safeJsonEncode(array $payload)
    {
        $flags = JSON_UNESCAPED_UNICODE | (defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0);
        $json = json_encode($payload, $flags);
        return $json !== false ? $json : serialize($payload);
    }
}
