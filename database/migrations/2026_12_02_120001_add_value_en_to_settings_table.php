<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddValueEnToSettingsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('settings', 'value_en')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->text('value_en')->nullable()->after('value');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('settings', 'value_en')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->dropColumn('value_en');
            });
        }
    }
}
