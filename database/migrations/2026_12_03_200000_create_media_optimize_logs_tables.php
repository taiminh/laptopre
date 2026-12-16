<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMediaOptimizeLogsTables extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('media_optimize_runs')) {
            Schema::create('media_optimize_runs', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->bigIncrements('id');
                $table->string('run_id', 32)->unique();
                $table->string('source', 10)->default('cli');
                $table->string('scope', 20)->default('all');
                $table->boolean('dry_run')->default(0);
                $table->unsignedInteger('optimized')->default(0);
                $table->unsignedInteger('already_ok')->default(0);
                $table->unsignedInteger('missing')->default(0);
                $table->unsignedInteger('failed')->default(0);
                $table->unsignedInteger('skipped')->default(0);
                $table->unsignedBigInteger('bytes_before')->default(0);
                $table->unsignedBigInteger('bytes_after')->default(0);
                $table->unsignedInteger('duration_ms')->default(0);
                $table->timestamp('started_at')->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }

        if (!Schema::hasTable('media_optimize_logs')) {
            Schema::create('media_optimize_logs', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->bigIncrements('id');
                $table->string('run_id', 32)->index();
                $table->string('source', 10)->default('cli');
                $table->string('status', 12)->index();
                $table->string('table_name', 40)->nullable();
                $table->string('column_name', 40)->nullable();
                $table->unsignedBigInteger('record_id')->nullable();
                $table->string('profile', 20)->nullable();
                $table->string('old_path', 500);
                $table->string('old_path_hash', 40)->index();
                $table->string('new_path', 500)->nullable();
                $table->unsignedBigInteger('old_size')->default(0);
                $table->unsignedBigInteger('new_size')->default(0);
                $table->string('reason', 255)->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('media_optimize_logs');
        Schema::dropIfExists('media_optimize_runs');
    }
}
