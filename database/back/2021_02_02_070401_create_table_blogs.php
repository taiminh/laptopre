<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTableBlogs extends Migration
{
	/**
	 * Run the migrations.
	 *
	 * @return void
	 */
	public function up()
	{
		Schema::create('blogs', function (Blueprint $table) {
			$table->bigIncrements('id');
			$table->char('title');
			$table->char('header')->nullable();
			$table->text('description')->nullable();
			$table->text('detail')->nullable();
			$table->char('picture')->default('blog/no-image-post.png');
			$table->integer('count')->default(0);
			$table->integer('active')->default(0);
			$table->bigInteger('category_id')->unsigned()->index();
			$table->foreign('category_id')->references('id')->on('category_blogs')->onDelete('cascade');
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
		Schema::dropIfExists('blogs');
	}
}
