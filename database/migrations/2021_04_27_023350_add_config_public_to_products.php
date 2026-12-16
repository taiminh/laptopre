<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddConfigPublicToProducts extends Migration
{
	/**
	 * Run the migrations.
	 *
	 * @return void
	 */
	public function up()
	{
		Schema::table('products', function (Blueprint $table) {
			$table->string('config_public_1')->after('flash_sale')->nullable();
			$table->string('config_public_2')->after('config_public_1')->nullable();
			$table->string('config_public_3')->after('config_public_2')->nullable();
			$table->string('config_public_4')->after('config_public_3')->nullable();
			$table->string('config_public_5')->after('config_public_4')->nullable();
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
