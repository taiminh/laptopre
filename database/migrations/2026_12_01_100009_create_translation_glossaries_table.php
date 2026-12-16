<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTranslationGlossariesTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('translation_glossaries')) {
            return;
        }

        Schema::create('translation_glossaries', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->bigIncrements('id');
            // 180 + 10 = 190 chars * 4B = 760B <= 767B
            $table->string('source_term', 180);
            $table->string('locale', 10)->default('en');
            $table->string('target_term', 191);
            $table->boolean('do_not_translate')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['source_term', 'locale'], 'trans_glossary_unique');
            $table->index(['locale', 'is_active'], 'trans_glossary_locale_active_idx');
        });
    }

    public function down()
    {
        Schema::dropIfExists('translation_glossaries');
    }
}
