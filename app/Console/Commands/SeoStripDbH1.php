<?php

namespace App\Console\Commands;

use App\Model\EntityTranslation;
use App\Support\HtmlHeadingSanitizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SeoStripDbH1 extends Command
{
    protected $signature = 'seo:strip-db-h1 {--enqueue : Đẩy ngay các bản ghi chưa có tiếng Anh vào hàng đợi cron dịch}';
    protected $description = 'Chuyển toàn bộ thẻ <h1> trong CSDL sang <h2> bằng lệnh replace (0 tốn token AI) & đồng bộ Policy cũ sang chuẩn mới';

    public function handle()
    {
        // 1. Nới cột policies.answer lên LONGTEXT tránh cắt bài dài
        if (Schema::hasTable('policies') && Schema::hasColumn('policies', 'answer')) {
            try {
                DB::statement('ALTER TABLE `policies` MODIFY `answer` LONGTEXT NULL');
            } catch (\Throwable $e) {
            }
        }

        // 2. Quét & replace <h1> -> <h2> trên toàn bộ các bảng nội dung gốc và bảng dịch
        $targets = [
            'products'              => ['detail', 'promo', 'description', 'p_description1', 'p_description2', 'p_description3', 'p_description4'],
            'product_translations'  => ['detail', 'promo', 'description', 'p_description1', 'p_description2', 'p_description3', 'p_description4'],
            'configs'               => ['description', 'status_description', 'short_param', 'long_param', 'beauty_param', 'noibat_param', 'content'],
            'config_translations'   => ['description', 'status_description', 'short_param', 'long_param', 'beauty_param', 'noibat_param', 'content'],
            'categories'            => ['header_content', 'content', 'footer_content', 'description_seo', 'list_laptop_html'],
            'category_translations' => ['header_content', 'content', 'footer_content', 'description_seo', 'list_laptop_html'],
            'blogs'                 => ['detail', 'description'],
            'blog_translations'     => ['detail', 'description'],
            'policies'              => ['answer', 'answer_en', 'summary', 'summary_en'],
            'gifts'                 => ['description'],
            'promotions'            => ['description'],
            'branch_markets'        => ['content'],
            'banners'               => ['header_index'],
            'meta_data'             => ['value'],
            'settings'              => ['value', 'value_en'],
            'entity_translations'   => ['value'],
        ];

        $totalRowsFixed = 0;
        $changedEntityIds = [];

        foreach ($targets as $table => $columns) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            $validCols = array_values(array_filter($columns, function ($col) use ($table) {
                return Schema::hasColumn($table, $col);
            }));
            if (empty($validCols)) {
                continue;
            }

            $query = DB::table($table)->select(array_merge(['id'], $validCols));
            $query->where(function ($q) use ($validCols) {
                foreach ($validCols as $col) {
                    $q->orWhere($col, 'like', '%<h1%')
                      ->orWhere($col, 'like', '%</h1%');
                }
            });

            $tableFixed = 0;
            $query->chunkById(200, function ($rows) use ($table, $validCols, &$tableFixed, &$totalRowsFixed, &$changedEntityIds) {
                foreach ($rows as $row) {
                    $updates = [];
                    foreach ($validCols as $col) {
                        $val = $row->{$col};
                        if (is_string($val) && HtmlHeadingSanitizer::hasH1($val)) {
                            $clean = HtmlHeadingSanitizer::stripH1($val);
                            if ($clean !== $val) {
                                $updates[$col] = $clean;
                            }
                        }
                    }
                    if (!empty($updates)) {
                        DB::table($table)->where('id', $row->id)->update($updates);
                        $tableFixed++;
                        $totalRowsFixed++;
                        $changedEntityIds[$table][] = (int) $row->id;
                    }
                }
            });

            if ($tableFixed > 0) {
                $this->info("✓ {$table}: đã chuẩn hoá {$tableFixed} bản ghi chứa <h1> → <h2>.");
            }
        }

        // 3. Đồng bộ lại mã băm source_hash cho các bản ghi ĐÃ có bản dịch tiếng Anh (tránh tốn token dịch lại chỉ vì đổi <h1> -> <h2>)
        $this->refreshExistingDedicatedHashes($changedEntityIds);

        // 4. Chuẩn hoá toàn bộ Policy cũ & mới về cùng format mới (đồng bộ 2 chiều policies.*_en <-> entity_translations)
        $syncedPolicies = $this->unifyAllPolicies();
        $this->info("✓ Đã đồng bộ {$syncedPolicies} bài Policy/Danh mục Policy theo chuẩn đa ngôn ngữ mới.");

        if ($this->option('enqueue')) {
            Artisan::call('i18n:enqueue-changes');
            $this->line(trim(Artisan::output()));
        }

        $this->info("Hoàn tất! Tổng số bản ghi CSDL đã loại bỏ <h1>: {$totalRowsFixed}.");
        return 0;
    }

    private function refreshExistingDedicatedHashes(array $changed)
    {
        // Categories đã dịch
        if (!empty($changed['categories']) && Schema::hasTable('category_translations')) {
            $heavyFields = ['header_content', 'content', 'footer_content'];
            foreach (DB::table('categories')->whereIn('id', $changed['categories'])->get() as $cat) {
                $hasTrans = DB::table('category_translations')->where('category_id', $cat->id)->exists();
                if (!$hasTrans) continue;
                $heavyPayload = [];
                foreach ($heavyFields as $hf) $heavyPayload[$hf] = trim((string) ($cat->{$hf} ?? ''));
                $newHeavyHash = hash('sha256', json_encode($heavyPayload, JSON_UNESCAPED_UNICODE));
                DB::table('translation_jobs')
                    ->where('entity_type', 'category')
                    ->where('entity_id', $cat->id)
                    ->where('tier', 2)
                    ->where('status', 'done')
                    ->update(['source_hash' => $newHeavyHash]);
            }
        }

        // Blogs đã dịch
        if (!empty($changed['blogs']) && Schema::hasTable('blog_translations')) {
            foreach (DB::table('blogs')->whereIn('id', $changed['blogs'])->get() as $blog) {
                $hasTrans = DB::table('blog_translations')->where('blog_id', $blog->id)->exists();
                if (!$hasTrans) continue;
                $newHeavyHash = hash('sha256', json_encode(['detail' => trim((string) ($blog->detail ?? ''))], JSON_UNESCAPED_UNICODE));
                DB::table('translation_jobs')
                    ->where('entity_type', 'blog')
                    ->where('entity_id', $blog->id)
                    ->where('tier', 2)
                    ->where('status', 'done')
                    ->update(['source_hash' => $newHeavyHash]);
            }
        }
    }

    private function unifyAllPolicies()
    {
        if (!Schema::hasTable('policies') || !Schema::hasTable('entity_translations')) {
            return 0;
        }

        $hasQuestionEn = Schema::hasColumn('policies', 'question_en');
        $hasSlugEn     = Schema::hasColumn('policies', 'slug_en');
        $hasSummaryEn  = Schema::hasColumn('policies', 'summary_en');
        $hasAnswerEn   = Schema::hasColumn('policies', 'answer_en');
        $hasIsEn       = Schema::hasColumn('policies', 'is_en');

        $etByPolicy = DB::table('entity_translations')
            ->where('entity_type', 'policy')
            ->where('locale', 'en')
            ->get()
            ->groupBy('entity_id');

        $count = 0;
        foreach (DB::table('policies')->orderBy('id')->get() as $p) {
            $viQuestion = trim((string) ($p->question ?? ''));
            $viSummary  = trim((string) ($p->summary ?? ''));
            $viAnswer   = trim((string) ($p->answer ?? ''));
            if ($viQuestion === '' && $viAnswer === '') {
                continue;
            }

            $srcHash = hash('sha256', json_encode([
                'question' => $viQuestion,
                'summary'  => $viSummary,
                'answer'   => $viAnswer,
            ], JSON_UNESCAPED_UNICODE));

            $etRows = isset($etByPolicy[$p->id]) ? $etByPolicy[$p->id]->keyBy('field') : collect();

            $enQuestion = $etRows->has('question') && trim((string) $etRows['question']->value) !== ''
                ? trim((string) $etRows['question']->value)
                : ($hasQuestionEn ? trim((string) ($p->question_en ?? '')) : '');

            $enAnswer = $etRows->has('answer') && trim((string) $etRows['answer']->value) !== ''
                ? HtmlHeadingSanitizer::stripH1(trim((string) $etRows['answer']->value))
                : ($hasAnswerEn ? HtmlHeadingSanitizer::stripH1(trim((string) ($p->answer_en ?? ''))) : '');

            $enSummary = $etRows->has('summary') && trim((string) $etRows['summary']->value) !== ''
                ? trim((string) $etRows['summary']->value)
                : ($hasSummaryEn ? trim((string) ($p->summary_en ?? '')) : '');

            $enSlug = $etRows->has('slug') && trim((string) $etRows['slug']->value) !== ''
                ? trim((string) $etRows['slug']->value)
                : ($hasSlugEn && trim((string) ($p->slug_en ?? '')) !== ''
                    ? trim((string) $p->slug_en)
                    : ($enQuestion !== '' ? Str::slug($enQuestion) : ''));

            // Nếu đã có bản dịch EN (từ policy cũ hoặc mới) -> đồng bộ cả 2 nơi + cập nhật source_hash để cron không dịch lại
            if ($enQuestion !== '' || $enAnswer !== '') {
                foreach (['question' => $enQuestion, 'slug' => $enSlug, 'summary' => $enSummary, 'answer' => $enAnswer] as $f => $v) {
                    if ($v === '') continue;
                    EntityTranslation::updateOrCreate(
                        ['entity_type' => 'policy', 'entity_id' => $p->id, 'locale' => 'en', 'field' => $f],
                        ['value' => $v, 'source_hash' => $srcHash, 'is_locked' => false, 'translated_at' => now()]
                    );
                }

                $colUpdates = [];
                if ($hasQuestionEn && $enQuestion !== '' && ($p->question_en ?? '') !== $enQuestion) $colUpdates['question_en'] = $enQuestion;
                if ($hasSlugEn && $enSlug !== '' && ($p->slug_en ?? '') !== $enSlug) $colUpdates['slug_en'] = $enSlug;
                if ($hasSummaryEn && $enSummary !== '' && ($p->summary_en ?? '') !== $enSummary) $colUpdates['summary_en'] = $enSummary;
                if ($hasAnswerEn && $enAnswer !== '' && ($p->answer_en ?? '') !== $enAnswer) $colUpdates['answer_en'] = $enAnswer;
                if ($hasIsEn && ($p->type ?? '') === 'active' && $enAnswer !== '' && (int) ($p->is_en ?? 0) !== 1) $colUpdates['is_en'] = 1;
                if (!empty($colUpdates)) {
                    DB::table('policies')->where('id', $p->id)->update($colUpdates);
                }
                $count++;
            }
        }

        // Đồng bộ danh mục chính sách (category_policies)
        if (Schema::hasTable('category_policies') && Schema::hasColumn('category_policies', 'name_en')) {
            foreach (DB::table('category_policies')->orderBy('id')->get() as $c) {
                $catHash = hash('sha256', json_encode(['name' => trim((string) ($c->name ?? ''))], JSON_UNESCAPED_UNICODE));
                foreach (['name' => $c->name_en ?? '', 'slug' => $c->slug_en ?? '', 'link' => $c->link_en ?? ''] as $f => $v) {
                    $v = trim((string) $v);
                    if ($v === '') continue;
                    EntityTranslation::updateOrCreate(
                        ['entity_type' => 'category_policy', 'entity_id' => $c->id, 'locale' => 'en', 'field' => $f],
                        ['value' => $v, 'source_hash' => $catHash, 'is_locked' => false, 'translated_at' => now()]
                    );
                }
            }
        }

        return $count;
    }
}
