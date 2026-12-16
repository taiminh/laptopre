<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDescriptionToConfig extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('configs', function (Blueprint $table) {
            $table->bigInteger('price_online')->after('price_promotion')->nullable();
            $table->text('description')->after('price_online')->nullable();
            $table->text('short_param')->after('description')->nullable();
            $table->text('long_param')->after('short_param')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('configs', function (Blueprint $table) {
            $table->dropColumn('price_online');
            $table->dropColumn('description');
            $table->dropColumn('short_param');
            $table->dropColumn('long_param');
        });
    }
}
