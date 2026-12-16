<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OptimizeSessionsTableForDatabaseDriver extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->string('id', 180)->primary();
                $table->unsignedBigInteger('user_id')->nullable()->index('sessions_user_id_index');
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index('sessions_last_activity_index');
            });
            return;
        }

        DB::statement('ALTER TABLE `sessions` ENGINE=InnoDB');

        if (Schema::hasColumn('sessions', 'payload')) {
            DB::statement('ALTER TABLE `sessions` MODIFY `payload` LONGTEXT NOT NULL');
        }

        $existingIndexes = collect(DB::select('SHOW INDEX FROM `sessions`'))
            ->pluck('Key_name')
            ->unique()
            ->all();

        if (Schema::hasColumn('sessions', 'last_activity') && !in_array('sessions_last_activity_index', $existingIndexes, true)) {
            DB::statement('ALTER TABLE `sessions` ADD INDEX `sessions_last_activity_index` (`last_activity`)');
        }

        if (Schema::hasColumn('sessions', 'user_id') && !in_array('sessions_user_id_index', $existingIndexes, true)) {
            DB::statement('ALTER TABLE `sessions` ADD INDEX `sessions_user_id_index` (`user_id`)');
        }
    }

    public function down()
    {
        // Không xóa bảng sessions hay hạ cấp engine khi rollback để tránh mất phiên đăng nhập
    }
}
