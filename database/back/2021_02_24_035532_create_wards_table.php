<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateWardsTable extends Migration
{
	/**
	 * Run the migrations.
	 *
	 * @return void
	 */
	public function up()
	{
		Schema::create('wards', function (Blueprint $table) {
			$table->id();
			$table->char('name');
			$table->char('prefix');
			$table->bigInteger('city_id')->unsigned()->index();
			$table->foreign('city_id')->references('id')->on('cities')->onDelete('cascade');
			$table->bigInteger('district_id')->unsigned()->index();
			$table->foreign('district_id')->references('id')->on('districts')->onDelete('cascade');
			$table->timestamp('created_at')->default(DB::raw('CURRENT_TIMESTAMP'));
			$table->timestamp('updated_at')->default(DB::raw('CURRENT_TIMESTAMP on update CURRENT_TIMESTAMP'));
		});
	}

	/**
	 * Reverse the migrations.
	 *
	 * @return void
	 */
	public function down()
	{
		Schema::dropIfExists('wards');
	}
}
