<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MigrateLegacyTemplateLaptopPaths extends Migration
{
    public function up()
    {
        $targets = [
            ['banners', 'header_index'],
            ['categories', 'description_seo'],
            ['categories', 'list_laptop_html'],
            ['meta_data', 'value'],
            ['policies', 'answer'],
        ];

        foreach ($targets as $target) {
            list($table, $col) = $target;
            if (!Schema::hasTable($table) || !Schema::hasColumn($table, $col)) {
                continue;
            }
            DB::statement(
                "UPDATE `{$table}` SET `{$col}` = REPLACE(REPLACE(REPLACE(`{$col}`, '/public/templates/laptop/anh/', '/templates/laptopre/assets/images/'), '/templates/laptop/anh/', '/templates/laptopre/assets/images/'), 'templates/laptop/anh/', 'templates/laptopre/assets/images/') WHERE `{$col}` LIKE '%templates/laptop/%'"
            );
        }
    }

    public function down()
    {
        // Non-destructive path migration; no rollback required.
    }
}
