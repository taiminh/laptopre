<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateProductTranslationsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('product_translations')) {
            return;
        }

        Schema::create('product_translations', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->bigIncrements('id');
            $table->unsignedBigInteger('product_id');
            $table->string('locale', 10);
            $table->text('name')->nullable();
            $table->string('slug', 255)->nullable();
            $table->text('header')->nullable();
            $table->text('keyword')->nullable();
            $table->text('description')->nullable();
            $table->longText('detail')->nullable();
            $table->text('promo')->nullable();
            $table->text('event')->nullable();
            $table->text('p_title1')->nullable();
            $table->text('p_description1')->nullable();
            $table->text('p_title2')->nullable();
            $table->text('p_description2')->nullable();
            $table->text('p_title3')->nullable();
            $table->text('p_description3')->nullable();
            $table->text('p_title4')->nullable();
            $table->text('p_description4')->nullable();
            $table->string('config_public_1', 191)->nullable();
            $table->string('config_public_2', 191)->nullable();
            $table->string('config_public_3', 191)->nullable();
            $table->string('config_public_4', 191)->nullable();
            $table->string('config_public_5', 191)->nullable();
            $table->string('source_hash', 64)->nullable();
            $table->boolean('is_locked')->default(false);
            $table->boolean('needs_review')->default(false);
            $table->timestamp('translated_at')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'locale'], 'prod_trans_pid_locale_unique');
        });

        DB::statement('ALTER TABLE `product_translations` ADD INDEX `prod_trans_locale_slug_idx` (`locale`, `slug`(170))');
    }

    public function down()
    {
        Schema::dropIfExists('product_translations');
    }
}
