<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DropMasanphamKovFromConfigsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('configs') && Schema::hasColumn('configs', 'masanpham_kov')) {
            Schema::table('configs', function (Blueprint $table) {
                $table->dropColumn('masanpham_kov');
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('configs') && !Schema::hasColumn('configs', 'masanpham_kov')) {
            Schema::table('configs', function (Blueprint $table) {
                $table->string('masanpham_kov', 255)->nullable()->after('masanpham');
            });
        }
    }
}
