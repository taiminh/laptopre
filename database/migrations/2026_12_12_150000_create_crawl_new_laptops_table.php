<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCrawlNewLaptopsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('crawl_new_laptops')) {
            return;
        }

        Schema::create('crawl_new_laptops', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('domain', 64)->index();
            $table->string('link', 500);
            $table->char('link_hash', 32)->unique();
            $table->string('slug', 300)->nullable();
            $table->string('brand', 50)->nullable()->index();
            $table->string('detected_sku', 120)->nullable()->index();
            $table->string('name', 500)->nullable();
            $table->bigInteger('price')->default(0)->index();
            $table->tinyInteger('in_stock')->default(-1)->index(); // 1=Còn hàng, 0=Hết hàng, -1=Chưa rõ/Chưa cào
            $table->string('image', 500)->nullable();
            $table->text('specs_summary')->nullable();
            $table->text('note')->nullable();
            $table->dateTime('lastmod')->nullable()->index();
            $table->string('status', 20)->default('pending')->index(); // pending, crawled, promoted, ignored
            $table->unsignedBigInteger('matched_config_id')->nullable()->index();
            $table->string('matched_masanpham', 120)->nullable();
            $table->timestamp('crawled_at')->nullable();
            $table->timestamp('promoted_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'domain'], 'idx_cnl_status_domain');
            $table->index(['status', 'brand'], 'idx_cnl_status_brand');
            $table->index(['status', 'lastmod'], 'idx_cnl_status_lastmod');
        });
    }

    public function down()
    {
        Schema::dropIfExists('crawl_new_laptops');
    }
}
