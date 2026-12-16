<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSearchActivityLogsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('search_activity_logs')) {
            Schema::create('search_activity_logs', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('event_type', 24);
                $table->string('term', 160);
                $table->string('label', 160)->nullable();
                $table->string('url', 255)->nullable();
                $table->unsignedBigInteger('target_id')->nullable();
                $table->string('category_slug', 120)->nullable();
                $table->timestamp('created_at')->nullable();

                $table->index(['event_type', 'created_at'], 'idx_sal_type_date');
                $table->index(['target_id', 'event_type', 'created_at'], 'idx_sal_target_type_date');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('search_activity_logs');
    }
}
