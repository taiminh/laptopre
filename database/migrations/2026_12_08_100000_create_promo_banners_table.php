<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePromoBannersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('promo_banners')) {
            return;
        }

        Schema::create('promo_banners', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('title', 255);
            $table->string('alt_text', 255)->nullable();
            $table->string('alt_text_en', 255)->nullable();
            $table->string('badge_text', 80)->nullable();
            $table->string('badge_text_en', 80)->nullable();
            $table->string('image_desktop', 500);
            $table->string('image_mobile', 500)->nullable();
            $table->string('image_en', 500)->nullable();
            $table->string('image_en_mobile', 500)->nullable();
            $table->string('link_url', 500)->nullable();
            $table->string('link_url_en', 500)->nullable();
            $table->string('slot_key', 50)->default('category_top')->index();
            $table->text('target_scopes');
            $table->text('category_slugs')->nullable();
            $table->integer('priority')->default(100)->index();
            $table->integer('sort_order')->default(0);
            $table->string('layout_mode', 30)->default('auto');
            $table->boolean('open_new_tab')->default(false);
            $table->boolean('allow_close')->default(true);
            $table->boolean('is_active')->default(true)->index();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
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
        Schema::dropIfExists('promo_banners');
    }
}
