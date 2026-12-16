<?php

namespace App\Support;

use App\Console\Commands\MediaRecoverBrokenImages;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * AppleDbProseSynchronizer
 *
 * Chuẩn hoá toàn bộ bài viết HTML trong cơ sở dữ liệu theo chuẩn Apple HIG thống nhất:
 * - Chạy theo từng lô nhỏ (chunkById) + tự động DB::reconnect() nếu gặp MySQL 2006 Gone Away
 * - Chỉ UPDATE những bản ghi thực sự thay đổi nội dung
 * - Đồng bộ lại source_hash / heavy_source_hash cho các bản ghi ĐÃ dịch tiếng Anh
 *   để cron i18n:enqueue-changes KHÔNG dịch lại (0 tốn token AI)
 * - Xoá cache giao diện & modal chính sách sau khi cập nhật
 */
class AppleDbProseSynchronizer
{
    /**
     * Chạy chuẩn hoá trên toàn bộ hoặc nhóm bảng chỉ định.
     *
     * @param array         $options  ['dry_run' => bool, 'only' => string|null, 'chunk' => int]
     * @param callable|null $logger   function (string $level, string $message)
     * @return array
     */
    public function run(array $options = [], $logger = null)
    {
        $dryRun = !empty($options['dry_run']);
        $only = !empty($options['only']) ? strtolower(trim((string) $options['only'])) : null;
        $chunkSize = !empty($options['chunk']) ? max(20, min(500, (int) $options['chunk'])) : 100;

        $targets = $this->getTargets();
        $stats = [
            'dry_run'       => $dryRun,
            'tables'        => [],
            'total_scanned' => 0,
            'total_changed' => 0,
            'hashes_synced' => 0,
        ];

        $changedByEntity = [];

        foreach ($targets as $key => $cfg) {
            if ($only !== null && $only !== 'all' && $only !== $key && $only !== $cfg['table']) {
                continue;
            }

            $table = $cfg['table'];
            if (!Schema::hasTable($table)) {
                continue;
            }

            $validCols = [];
            foreach ($cfg['columns'] as $col) {
                if (Schema::hasColumn($table, $col)) {
                    $validCols[] = $col;
                }
            }
            if (empty($validCols)) {
                continue;
            }

            $hasTitleCol = !empty($cfg['title_col']) && Schema::hasColumn($table, $cfg['title_col']);
            $selectCols = array_values(array_unique(array_merge(['id'], $validCols, $hasTitleCol ? [$cfg['title_col']] : [])));
            if (!empty($cfg['extra_select'])) {
                foreach ($cfg['extra_select'] as $ec) {
                    if (Schema::hasColumn($table, $ec) && !in_array($ec, $selectCols, true)) {
                        $selectCols[] = $ec;
                    }
                }
            }

            $scanned = 0;
            $changed = 0;
            $changedIds = [];
            $lastId = 0;

            while (true) {
                $rows = $this->withReconnect(function () use ($table, $selectCols, $cfg, $lastId, $chunkSize) {
                    $q = DB::table($table)->select($selectCols)->where('id', '>', $lastId)->orderBy('id', 'asc');
                    if (!empty($cfg['where']) && is_callable($cfg['where'])) {
                        $cfg['where']($q);
                    }
                    return $q->limit($chunkSize)->get();
                });

                if ($rows->isEmpty()) {
                    break;
                }

                foreach ($rows as $row) {
                    $lastId = (int) $row->id;
                    $scanned++;

                    $baseTitle = $hasTitleCol ? trim(strip_tags((string) ($row->{$cfg['title_col']} ?? ''))) : null;
                    $updates = [];

                    foreach ($validCols as $col) {
                        $val = $row->{$col};
                        if (!is_string($val) || trim($val) === '') {
                            continue;
                        }
                        if (strpos($val, '<') === false && strpos($val, '```') === false) {
                            continue;
                        }

                        $colTitle = ($col === 'answer_en' && !empty($row->question_en))
                            ? trim(strip_tags((string) $row->question_en))
                            : $baseTitle;

                        $normalized = AppleProseNormalizer::normalize($val, $colTitle);
                        if ($normalized !== null && $normalized !== $val) {
                            $updates[$col] = $normalized;
                        }
                    }

                    if (!empty($updates)) {
                        $changed++;
                        $changedIds[] = (int) $row->id;
                        if (!$dryRun) {
                            $this->withReconnect(function () use ($table, $row, $updates) {
                                DB::table($table)->where('id', $row->id)->update($updates);
                            });
                        }
                    }
                }
            }

            $stats['tables'][$key] = [
                'table'   => $table,
                'scanned' => $scanned,
                'changed' => $changed,
            ];
            $stats['total_scanned'] += $scanned;
            $stats['total_changed'] += $changed;

            if (!empty($changedIds)) {
                $changedByEntity[$key] = $changedIds;
            }

            if ($logger) {
                $modeTag = $dryRun ? '[DRY-RUN] ' : '';
                $logger('info', "{$modeTag}{$key} ({$table}): quét {$scanned}, chuẩn hoá {$changed} bản ghi.");
            }
        }

        if (!$dryRun && !empty($changedByEntity)) {
            $synced = $this->syncExistingTranslationHashes($changedByEntity);
            $stats['hashes_synced'] = $synced;
            if ($logger) {
                $logger('info', "Đã đồng bộ lại source_hash cho {$synced} bản ghi đã dịch (bảo toàn 0 token AI).");
            }
            $this->flushCaches();
        }

        return $stats;
    }

    /**
     * Cấu hình từng bảng bài viết / bản dịch cần chuẩn hoá.
     *
     * @return array
     */
    protected function getTargets()
    {
        return [
            'policies' => [
                'table'        => 'policies',
                'title_col'    => 'question',
                'extra_select' => ['question_en'],
                'columns'      => ['answer', 'answer_en'],
            ],
            'policy_entity_translations' => [
                'table'     => 'entity_translations',
                'title_col' => null,
                'columns'   => ['value'],
                'where'     => function ($q) {
                    $q->where('entity_type', 'policy')->where('field', 'answer');
                },
            ],
            'blogs' => [
                'table'     => 'blogs',
                'title_col' => 'title',
                'columns'   => ['detail', 'description'],
            ],
            'blog_translations' => [
                'table'     => 'blog_translations',
                'title_col' => 'title',
                'columns'   => ['detail', 'description'],
            ],
            'categories' => [
                'table'     => 'categories',
                'title_col' => 'name',
                'columns'   => ['header_content', 'content', 'footer_content'],
            ],
            'category_translations' => [
                'table'     => 'category_translations',
                'title_col' => 'name',
                'columns'   => ['header_content', 'content', 'footer_content'],
            ],
            'products' => [
                'table'     => 'products',
                'title_col' => 'name',
                'columns'   => ['detail', 'description', 'p_description1', 'p_description2', 'p_description3', 'p_description4'],
            ],
            'product_translations' => [
                'table'     => 'product_translations',
                'title_col' => 'name',
                'columns'   => ['detail', 'description', 'p_description1', 'p_description2', 'p_description3', 'p_description4'],
            ],
            'configs' => [
                'table'     => 'configs',
                'title_col' => 'name',
                'columns'   => ['description', 'status_description', 'long_param', 'content'],
            ],
            'config_translations' => [
                'table'     => 'config_translations',
                'title_col' => 'name',
                'columns'   => ['description', 'status_description', 'long_param', 'content'],
            ],
            'promotions' => [
                'table'     => 'promotions',
                'title_col' => 'name',
                'columns'   => ['description'],
            ],
            'promotion_entity_translations' => [
                'table'     => 'entity_translations',
                'title_col' => null,
                'columns'   => ['value'],
                'where'     => function ($q) {
                    $q->where('entity_type', 'promotion')->where('field', 'description');
                },
            ],
            'branch_markets' => [
                'table'     => 'branch_markets',
                'title_col' => 'name',
                'columns'   => ['content'],
            ],
            'branch_entity_translations' => [
                'table'     => 'entity_translations',
                'title_col' => null,
                'columns'   => ['value'],
                'where'     => function ($q) {
                    $q->where('entity_type', 'branch_market')->where('field', 'content');
                },
            ],
        ];
    }

    /**
     * Đồng bộ source_hash / heavy_source_hash khớp chính xác với thuật toán I18nEnqueueChanges
     * cho các bản ghi đã dịch xong để tránh cron re-enqueue làm tốn token AI.
     *
     * @param array $changedByEntity
     * @return int
     */
    public function syncExistingTranslationHashes(array $changedByEntity)
    {
        $synced = 0;

        if (!empty($changedByEntity['categories'])) {
            $synced += $this->refreshDedicated(
                'category',
                'categories',
                'category_translations',
                'category_id',
                ['name', 'title_seo', 'description_seo', 'header_seo', 'title_section_1'],
                ['header_content', 'content', 'footer_content'],
                $changedByEntity['categories'],
                false
            );
        }

        if (!empty($changedByEntity['products'])) {
            $synced += $this->refreshDedicated(
                'product',
                'products',
                'product_translations',
                'product_id',
                ['name', 'header', 'keyword', 'description', 'promo', 'event', 'config_public_1', 'config_public_2', 'config_public_3', 'config_public_4', 'config_public_5'],
                ['detail', 'p_title1', 'p_description1', 'p_title2', 'p_description2', 'p_title3', 'p_description3', 'p_title4', 'p_description4'],
                $changedByEntity['products'],
                false
            );
        }

        if (!empty($changedByEntity['configs'])) {
            $synced += $this->refreshDedicated(
                'config',
                'configs',
                'config_translations',
                'config_id',
                ['name', 'description', 'status_description', 'short_param'],
                ['long_param', 'beauty_param', 'noibat_param', 'content'],
                $changedByEntity['configs'],
                true
            );
        }

        if (!empty($changedByEntity['blogs'])) {
            $synced += $this->refreshDedicated(
                'blog',
                'blogs',
                'blog_translations',
                'blog_id',
                ['title', 'header', 'description'],
                ['detail'],
                $changedByEntity['blogs'],
                false
            );
        }

        if (!empty($changedByEntity['policies'])) {
            $synced += $this->refreshShared('policy', 'policies', ['question', 'summary', 'answer'], $changedByEntity['policies']);
        }

        if (!empty($changedByEntity['promotions'])) {
            $synced += $this->refreshShared('promotion', 'promotions', ['name', 'description', 'text_active'], $changedByEntity['promotions']);
        }

        if (!empty($changedByEntity['branch_markets'])) {
            $synced += $this->refreshShared('branch_market', 'branch_markets', ['name', 'address', 'content', 'activity'], $changedByEntity['branch_markets']);
        }

        return $synced;
    }

    protected function refreshDedicated($entity, $sourceTable, $transTable, $fkCol, array $fastFields, array $heavyFields, array $ids, $hasHeavyHashCol)
    {
        if (!Schema::hasTable($transTable)) {
            return 0;
        }

        $count = 0;
        $hasJobs = Schema::hasTable('translation_jobs');
        $selectCols = array_values(array_unique(array_merge(['id'], $fastFields, $heavyFields)));

        foreach (array_chunk($ids, 100) as $idChunk) {
            $rows = $this->withReconnect(function () use ($sourceTable, $selectCols, $idChunk) {
                return DB::table($sourceTable)->whereIn('id', $idChunk)->get($selectCols);
            });

            foreach ($rows as $row) {
                $fastPayload = [];
                foreach ($fastFields as $f) {
                    $fastPayload[$f] = (string) ($row->{$f} ?? '');
                }
                $fastHash = hash('sha256', $this->safeJsonEncode($fastPayload));

                $heavyPayload = [];
                foreach ($heavyFields as $hf) {
                    $heavyPayload[$hf] = trim((string) ($row->{$hf} ?? ''));
                }
                $heavyHash = hash('sha256', $this->safeJsonEncode($heavyPayload));

                $transUpdates = ['source_hash' => $fastHash];
                if ($hasHeavyHashCol && Schema::hasColumn($transTable, 'heavy_source_hash')) {
                    $transUpdates['heavy_source_hash'] = $heavyHash;
                }

                $updatedTrans = $this->withReconnect(function () use ($transTable, $fkCol, $row, $transUpdates) {
                    return DB::table($transTable)->where($fkCol, $row->id)->update($transUpdates);
                });

                if ($hasJobs) {
                    $this->withReconnect(function () use ($entity, $row, $fastHash, $heavyHash) {
                        DB::table('translation_jobs')
                            ->where('entity_type', $entity)
                            ->where('entity_id', $row->id)
                            ->where('tier', 1)
                            ->where('status', 'done')
                            ->update(['source_hash' => $fastHash]);

                        DB::table('translation_jobs')
                            ->where('entity_type', $entity)
                            ->where('entity_id', $row->id)
                            ->where('tier', 2)
                            ->where('status', 'done')
                            ->update(['source_hash' => $heavyHash]);
                    });
                }

                if ($updatedTrans > 0) {
                    $count++;
                }
            }
        }

        return $count;
    }

    protected function refreshShared($entity, $sourceTable, array $fields, array $ids)
    {
        if (!Schema::hasTable('entity_translations')) {
            return 0;
        }

        $count = 0;
        $hasJobs = Schema::hasTable('translation_jobs');
        $selectCols = array_values(array_unique(array_merge(['id'], $fields)));

        foreach (array_chunk($ids, 100) as $idChunk) {
            $rows = $this->withReconnect(function () use ($sourceTable, $selectCols, $idChunk) {
                return DB::table($sourceTable)->whereIn('id', $idChunk)->get($selectCols);
            });

            foreach ($rows as $row) {
                $payload = [];
                foreach ($fields as $f) {
                    $payload[$f] = trim((string) ($row->{$f} ?? ''));
                }
                $hash = hash('sha256', $this->safeJsonEncode($payload));

                $updated = $this->withReconnect(function () use ($entity, $row, $hash) {
                    return DB::table('entity_translations')
                        ->where('entity_type', $entity)
                        ->where('entity_id', $row->id)
                        ->update(['source_hash' => $hash]);
                });

                if ($hasJobs) {
                    $this->withReconnect(function () use ($entity, $row, $hash) {
                        DB::table('translation_jobs')
                            ->where('entity_type', $entity)
                            ->where('entity_id', $row->id)
                            ->where('status', 'done')
                            ->update(['source_hash' => $hash]);
                    });
                }

                if ($updated > 0) {
                    $count++;
                }
            }
        }

        return $count;
    }

    protected function safeJsonEncode(array $payload)
    {
        $flags = JSON_UNESCAPED_UNICODE | (defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0);
        $json = json_encode($payload, $flags);
        return $json !== false ? $json : serialize($payload);
    }

    protected function withReconnect(callable $callback)
    {
        try {
            return $callback();
        } catch (\Throwable $e) {
            $msg = strtolower($e->getMessage());
            if (
                strpos($msg, '2006') !== false ||
                strpos($msg, 'gone away') !== false ||
                strpos($msg, 'lost connection') !== false
            ) {
                try {
                    DB::reconnect();
                } catch (\Throwable $ignored) {
                }
                return $callback();
            }
            throw $e;
        }
    }

    /**
     * Xoá cache giao diện & cache modal chính sách sau khi đồng bộ DB.
     */
    public function flushCaches()
    {
        if (class_exists(MediaRecoverBrokenImages::class)) {
            MediaRecoverBrokenImages::flushFrontendCaches();
        }

        if (Schema::hasTable('policies')) {
            try {
                $ids = DB::table('policies')->pluck('id');
                foreach ($ids as $pid) {
                    foreach (['vi', 'en'] as $loc) {
                        Cache::forget('home_policy_modal_' . $pid . '_' . $loc);
                        Cache::forget('detail_policy_row_' . $pid . '_' . $loc);
                    }
                }
            } catch (\Throwable $e) {
            }
        }
    }
}
