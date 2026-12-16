<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddInfoToBranchMarketsTable extends Migration
{
	/**
	 * Run the migrations.
	 *
	 * @return void
	 */
	public function up()
	{
		Schema::table('branch_markets', function (Blueprint $table) {
			$table->string('icon');
			$table->string('image');
			$table->string('content');
			$table->text('map');
			$table->string('address');
			$table->string('activity');
			$table->string('telesale');
		});
	}

	/**
	 * Reverse the migrations.
	 *
	 * @return void
	 */
	public function down()
	{
		Schema::table('branch_markets', function (Blueprint $table) {
			//
		});
	}
}
