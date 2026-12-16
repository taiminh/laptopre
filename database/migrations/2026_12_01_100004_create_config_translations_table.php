<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateConfigTranslationsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('config_translations')) {
            return;
        }

        Schema::create('config_translations', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->bigIncrements('id');
            $table->unsignedBigInteger('config_id');
            $table->string('locale', 10);
            $table->string('name', 255)->nullable();
            $table->string('slug', 255)->nullable();
            $table->text('description')->nullable();
            $table->text('status_description')->nullable();
            $table->text('short_param')->nullable();
            $table->longText('long_param')->nullable();
            $table->longText('beauty_param')->nullable();
            $table->longText('noibat_param')->nullable();
            $table->longText('content')->nullable();
            $table->string('source_hash', 64)->nullable();
            $table->string('heavy_source_hash', 64)->nullable();
            $table->boolean('is_locked')->default(false);
            $table->boolean('needs_review')->default(false);
            $table->timestamp('translated_at')->nullable();
            $table->timestamps();

            $table->unique(['config_id', 'locale'], 'cfg_trans_cid_locale_unique');
        });

        DB::statement('ALTER TABLE `config_translations` ADD INDEX `cfg_trans_locale_slug_idx` (`locale`, `slug`(170))');
    }

    public function down()
    {
        Schema::dropIfExists('config_translations');
    }
}
