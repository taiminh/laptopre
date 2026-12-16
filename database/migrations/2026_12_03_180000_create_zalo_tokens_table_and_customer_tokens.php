<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateZaloTokensTableAndCustomerTokens extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('zalo_tokens')) {
            Schema::create('zalo_tokens', function (Blueprint $table) {
                $table->id();
                $table->string('token_key', 64)->unique();
                $table->text('access_token')->nullable();
                $table->text('refresh_token')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('refresh_expires_at')->nullable();
                $table->timestamp('last_refreshed_at')->nullable();
                $table->text('last_error')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('store_customers')) {
            Schema::table('store_customers', function (Blueprint $table) {
                if (!Schema::hasColumn('store_customers', 'zalo_access_token')) {
                    $table->text('zalo_access_token')->nullable();
                }
                if (!Schema::hasColumn('store_customers', 'zalo_refresh_token')) {
                    $table->text('zalo_refresh_token')->nullable();
                }
                if (!Schema::hasColumn('store_customers', 'zalo_token_expires_at')) {
                    $table->timestamp('zalo_token_expires_at')->nullable();
                }
            });
        }
    }

    public function down()
    {
    }
}
