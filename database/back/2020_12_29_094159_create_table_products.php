<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTableProducts extends Migration
{
	/**
	 * Run the migrations.
	 *
	 * @return void
	 */
	public function up()
	{
		Schema::create('products', function (Blueprint $table) {
			$table->bigIncrements('id');
			$table->text('name');
			$table->text('slug');
			$table->text('header')->nullable();
			$table->text('keyword')->nullable();
			$table->text('description')->nullable();
			$table->text('detail')->nullable();
			$table->text('type')->nullable();
			$table->char('picture')->default('picture/no-image.png');
			$table->integer('active')->default(0);
			$table->integer('condition')->default(1);
			$table->integer('flash_sale')->default(0);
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
		Schema::dropIfExists('products');
	}
}
