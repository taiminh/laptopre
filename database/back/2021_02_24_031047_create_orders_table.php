<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateOrdersTable extends Migration
{
	/**
	 * Run the migrations.
	 *
	 * @return void
	 */
	public function up()
	{
		Schema::create('orders', function (Blueprint $table) {
			$table->id();
			$table->char('gender');
			$table->char('name', 255);
			$table->char('phone_number', 255);
			$table->char('note', 255)->nullable();

			$table->bigInteger('city_id')->unsigned()->index();
			$table->foreign('city_id')->references('id')->on('cities')->onDelete('cascade');

			$table->bigInteger('district_id')->unsigned()->index();
			$table->foreign('district_id')->references('id')->on('districts')->onDelete('cascade');

			$table->bigInteger('ward_id')->unsigned()->index()->nullable();
			$table->foreign('ward_id')->references('id')->on('wards')->onDelete('cascade');

			$table->char('address', 255);

			$table->bigInteger('branch_market_id')->unsigned()->index()->nullable();;
			$table->foreign('branch_market_id')->references('id')->on('branch_markets')->onDelete('cascade');

			// $table->bigInteger('config_id')->unsigned()->index();
			// $table->foreign('config_id')->references('id')->on('configs')->onDelete('cascade');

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
		Schema::dropIfExists('orders');
	}
}
