<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBacklogColumnsToMediaOptimizeRuns extends Migration
{
    public function up()
    {
        if (Schema::hasTable('media_optimize_runs')) {
            Schema::table('media_optimize_runs', function (Blueprint $table) {
                if (!Schema::hasColumn('media_optimize_runs', 'candidates')) {
                    $table->unsignedInteger('candidates')->default(0)->after('skipped');
                }
                if (!Schema::hasColumn('media_optimize_runs', 'largest_bytes')) {
                    $table->unsignedBigInteger('largest_bytes')->default(0)->after('candidates');
                }
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('media_optimize_runs')) {
            Schema::table('media_optimize_runs', function (Blueprint $table) {
                if (Schema::hasColumn('media_optimize_runs', 'candidates')) {
                    $table->dropColumn('candidates');
                }
                if (Schema::hasColumn('media_optimize_runs', 'largest_bytes')) {
                    $table->dropColumn('largest_bytes');
                }
            });
        }
    }
}
