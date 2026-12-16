<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTableBanners extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->char('first_banner1', 255)->nullable();
            $table->char('first_banner2', 255)->nullable();
            $table->char('first_banner3', 255)->nullable();
            $table->char('first_banner4', 255)->nullable();
            $table->char('second_banner1', 255)->nullable();
            $table->char('second_banner2', 255)->nullable();
            $table->char('second_banner3', 255)->nullable();
            $table->char('third_banner1', 255)->nullable();
            $table->char('third_banner2', 255)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('banners');
    }
}
