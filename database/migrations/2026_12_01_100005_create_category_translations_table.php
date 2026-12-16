<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateCategoryTranslationsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('category_translations')) {
            return;
        }

        Schema::create('category_translations', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->bigIncrements('id');
            $table->unsignedBigInteger('category_id');
            $table->string('locale', 10);
            $table->string('name', 255)->nullable();
            $table->string('slug', 255)->nullable();
            $table->text('title_seo')->nullable();
            $table->text('description_seo')->nullable();
            $table->text('header_seo')->nullable();
            $table->longText('header_content')->nullable();
            $table->longText('content')->nullable();
            $table->text('footer_content')->nullable();
            $table->string('title_section_1', 255)->nullable();
            $table->longText('list_laptop_html')->nullable();
            $table->string('source_hash', 64)->nullable();
            $table->boolean('is_locked')->default(false);
            $table->boolean('needs_review')->default(false);
            $table->timestamp('translated_at')->nullable();
            $table->timestamps();

            $table->unique(['category_id', 'locale'], 'cat_trans_cid_locale_unique');
        });

        DB::statement('ALTER TABLE `category_translations` ADD INDEX `cat_trans_locale_slug_idx` (`locale`, `slug`(170))');
    }

    public function down()
    {
        Schema::dropIfExists('category_translations');
    }
}
