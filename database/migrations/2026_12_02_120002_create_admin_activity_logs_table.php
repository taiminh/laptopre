<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAdminActivityLogsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('admin_activity_logs')) {
            Schema::create('admin_activity_logs', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->bigIncrements('id');
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('user_name', 120)->nullable();
                $table->string('user_email', 160)->nullable();
                $table->string('user_role_label', 60)->nullable();
                $table->string('module', 60)->index();
                $table->string('action', 100)->index();
                $table->string('status', 20)->default('success')->index();
                $table->unsignedSmallInteger('status_code')->default(200);
                $table->string('method', 10)->default('GET');
                $table->string('route_name', 120)->nullable();
                $table->string('url', 500)->nullable();
                $table->string('target_type', 60)->nullable();
                $table->string('target_id', 60)->nullable();
                $table->string('description', 500)->nullable();
                $table->text('payload')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 300)->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('admin_activity_logs');
    }
}
