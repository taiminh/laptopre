<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTranslationJobsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('translation_jobs')) {
            return;
        }

        Schema::create('translation_jobs', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->bigIncrements('id');
            $table->string('entity_type', 50);
            $table->unsignedBigInteger('entity_id');
            $table->string('locale', 10);
            $table->unsignedTinyInteger('tier')->default(1);
            $table->unsignedTinyInteger('priority')->default(3);
            $table->string('source_hash', 64)->nullable();
            $table->string('status', 20)->default('pending');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedTinyInteger('max_attempts')->default(3);
            $table->text('last_error')->nullable();
            $table->unsignedInteger('tokens_used')->default(0);
            $table->timestamp('locked_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['entity_type', 'entity_id', 'locale', 'tier'], 'trans_jobs_unique');
            $table->index(['status', 'locale', 'priority', 'id'], 'trans_jobs_queue_idx');
            $table->index(['status', 'locked_at'], 'trans_jobs_lock_idx');
        });
    }

    public function down()
    {
        Schema::dropIfExists('translation_jobs');
    }
}
