<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateBlogTranslationsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('blog_translations')) {
            return;
        }

        Schema::create('blog_translations', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->bigIncrements('id');
            $table->unsignedBigInteger('blog_id');
            $table->string('locale', 10);
            $table->string('title', 255)->nullable();
            $table->string('slug', 255)->nullable();
            $table->text('header')->nullable();
            $table->text('description')->nullable();
            $table->longText('detail')->nullable();
            $table->string('source_hash', 64)->nullable();
            $table->boolean('is_locked')->default(false);
            $table->boolean('needs_review')->default(false);
            $table->timestamp('translated_at')->nullable();
            $table->timestamps();

            $table->unique(['blog_id', 'locale'], 'blog_trans_bid_locale_unique');
        });

        DB::statement('ALTER TABLE `blog_translations` ADD INDEX `blog_trans_locale_slug_idx` (`locale`, `slug`(170))');
    }

    public function down()
    {
        Schema::dropIfExists('blog_translations');
    }
}
