<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEntityTranslationsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('entity_translations')) {
            return;
        }

        Schema::create('entity_translations', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->bigIncrements('id');
            $table->string('entity_type', 50);
            $table->unsignedBigInteger('entity_id');
            $table->string('locale', 10);
            $table->string('field', 50);
            $table->longText('value')->nullable();
            $table->string('source_hash', 64)->nullable();
            $table->boolean('is_locked')->default(false);
            $table->boolean('needs_review')->default(false);
            $table->timestamp('translated_at')->nullable();
            $table->timestamps();

            $table->unique(['entity_type', 'entity_id', 'locale', 'field'], 'ent_trans_unique');
            $table->index(['entity_type', 'locale'], 'ent_trans_type_locale_idx');
            $table->index(['entity_type', 'entity_id', 'locale'], 'ent_trans_lookup_idx');
        });
    }

    public function down()
    {
        Schema::dropIfExists('entity_translations');
    }
}
