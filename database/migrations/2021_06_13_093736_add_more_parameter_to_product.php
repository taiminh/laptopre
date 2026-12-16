<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMoreParameterToProduct extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->text('p_title1')->after('max_price')->nullable();
            $table->text('p_description1')->after('p_title1')->nullable();
            $table->text('p_title2')->after('p_description1')->nullable();
            $table->text('p_description2')->after('p_title2')->nullable();
            $table->text('p_title3')->after('p_description2')->nullable();
            $table->text('p_description3')->after('p_title3')->nullable();
            $table->text('p_title4')->after('p_description3')->nullable();
            $table->text('p_description4')->after('p_title4')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('products', function (Blueprint $table) {
            //
        });
    }
}
