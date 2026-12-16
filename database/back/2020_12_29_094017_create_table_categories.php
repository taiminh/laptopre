<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTableCategories extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->char('name', 255);
            $table->char('slug', 255);
            $table->char('type')->default('header');
            $table->text('header_content')->nullable();
            $table->bigInteger('header_active')->default(0);
            $table->char('footer_content')->nullable();
            $table->bigInteger('footer_active')->default(0);
            $table->char('icon', 100)->nullable();
            $table->bigInteger('is_hot')->default(0);
            $table->bigInteger('parent_id')->default(0);
            $table->bigInteger('ordinarily')->default(0);
            $table->bigInteger('active')->default(0);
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
        Schema::dropIfExists('categories');
    }
}
