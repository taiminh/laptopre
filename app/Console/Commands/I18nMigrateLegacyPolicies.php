<?php

namespace App\Console\Commands;

use App\Model\EntityTranslation;
use App\Support\HtmlHeadingSanitizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class I18nMigrateLegacyPolicies extends Command
{
    protected $signature = 'i18n:migrate-legacy-policies';
    protected $description = 'Đồng bộ dữ liệu tiếng Anh có sẵn (*_en) từ bảng policies & category_policies sang entity_translations';

    public function handle()
    {
        $copied = 0;

        if (Schema::hasTable('policies') && Schema::hasColumn('policies', 'question_en')) {
            $policies = DB::table('policies')->get();
            foreach ($policies as $p) {
                $srcPayload = [
                    'question' => trim((string) ($p->question ?? '')),
                    'summary'  => trim((string) ($p->summary ?? '')),
                    'answer'   => HtmlHeadingSanitizer::stripH1(trim((string) ($p->answer ?? ''))),
                ];
                $unifiedHash = hash('sha256', json_encode($srcPayload, JSON_UNESCAPED_UNICODE));

                $map = [
                    'question' => $p->question_en ?? null,
                    'slug'     => $p->slug_en ?? null,
                    'summary'  => $p->summary_en ?? null,
                    'answer'   => isset($p->answer_en) ? HtmlHeadingSanitizer::stripH1($p->answer_en) : null,
                ];
                foreach ($map as $field => $val) {
                    if ($val === null || trim((string) $val) === '') {
                        continue;
                    }
                    EntityTranslation::updateOrCreate(
                        [
                            'entity_type' => 'policy',
                            'entity_id'   => $p->id,
                            'locale'      => 'en',
                            'field'       => $field,
                        ],
                        [
                            'value'         => $val,
                            'source_hash'   => $unifiedHash,
                            'is_locked'     => false,
                            'translated_at' => now(),
                        ]
                    );
                    $copied++;
                }
            }
        }

        if (Schema::hasTable('category_policies') && Schema::hasColumn('category_policies', 'name_en')) {
            $cats = DB::table('category_policies')->get();
            foreach ($cats as $c) {
                $map = [
                    'name' => $c->name_en ?? null,
                    'slug' => $c->slug_en ?? null,
                    'link' => $c->link_en ?? null,
                ];
                foreach ($map as $field => $val) {
                    if ($val === null || trim((string) $val) === '') {
                        continue;
                    }
                    EntityTranslation::updateOrCreate(
                        [
                            'entity_type' => 'category_policy',
                            'entity_id'   => $c->id,
                            'locale'      => 'en',
                            'field'       => $field,
                        ],
                        [
                            'value'         => $val,
                            'source_hash'   => hash('sha256', (string) ($c->{$field} ?? '')),
                            'is_locked'     => true,
                            'translated_at' => now(),
                        ]
                    );
                    $copied++;
                }
            }
        }

        $this->info("Đã đồng bộ {$copied} trường dữ liệu EN từ policies & category_policies sang entity_translations.");
        return 0;
    }
}
