<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSiteAuditHistoryTables extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('site_audit_snapshots')) {
            Schema::create('site_audit_snapshots', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->bigIncrements('id');
                $table->unsignedTinyInteger('overall')->default(0);
                $table->unsignedTinyInteger('seo')->default(0);
                $table->unsignedTinyInteger('image')->default(0);
                $table->unsignedTinyInteger('speed')->default(0);
                $table->unsignedTinyInteger('tech')->default(0);
                $table->unsignedTinyInteger('merchant')->nullable();
                $table->unsignedTinyInteger('pages')->nullable();
                $table->text('counts')->nullable();
                $table->string('source', 20)->default('cron');
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }

        if (!Schema::hasTable('site_audit_pages')) {
            Schema::create('site_audit_pages', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->bigIncrements('id');
                $table->string('url_hash', 40)->unique();
                $table->string('url', 700);
                $table->string('page_type', 30)->index();
                $table->string('entity_type', 30)->nullable();
                $table->unsignedBigInteger('entity_id')->nullable();
                $table->string('label', 255)->nullable();
                $table->unsignedSmallInteger('status_code')->default(0);
                $table->unsignedInteger('ttfb_ms')->default(0);
                $table->unsignedInteger('html_kb')->default(0);
                $table->string('title', 300)->nullable();
                $table->unsignedSmallInteger('title_len')->default(0);
                $table->unsignedSmallInteger('desc_len')->default(0);
                $table->unsignedSmallInteger('h1_count')->default(0);
                $table->unsignedSmallInteger('img_count')->default(0);
                $table->unsignedSmallInteger('img_no_alt')->default(0);
                $table->unsignedTinyInteger('score')->default(0)->index();
                $table->unsignedTinyInteger('critical_count')->default(0)->index();
                $table->text('issues')->nullable();
                $table->string('source', 20)->default('cron');
                $table->timestamp('checked_at')->nullable()->index();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('site_audit_pages');
        Schema::dropIfExists('site_audit_snapshots');
    }
}
