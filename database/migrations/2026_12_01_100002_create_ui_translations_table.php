<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUiTranslationsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('ui_translations')) {
            return;
        }

        Schema::create('ui_translations', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->bigIncrements('id');
            // 50 + 120 + 10 = 180 chars * 4B (utf8mb4) = 720B <= 767B (tương thích mọi bản MySQL/MariaDB)
            $table->string('group', 50);
            $table->string('key', 120);
            $table->string('locale', 10);
            $table->text('value')->nullable();
            $table->boolean('is_ai_generated')->default(false);
            $table->boolean('is_locked')->default(false);
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique(['group', 'key', 'locale'], 'ui_trans_group_key_locale_unique');
            $table->index(['locale', 'group'], 'ui_trans_locale_group_idx');
        });
    }

    public function down()
    {
        Schema::dropIfExists('ui_translations');
    }
}
