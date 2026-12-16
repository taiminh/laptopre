<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EnsureOauthProfileColumnsOnStoreCustomersTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('store_customers')) {
            return;
        }

        Schema::table('store_customers', function (Blueprint $table) {
            if (!Schema::hasColumn('store_customers', 'company')) {
                $table->string('company', 255)->nullable();
            }
            if (!Schema::hasColumn('store_customers', 'masothue')) {
                $table->string('masothue', 50)->nullable();
            }
            if (!Schema::hasColumn('store_customers', 'position')) {
                $table->string('position', 100)->nullable();
            }
            if (!Schema::hasColumn('store_customers', 'address')) {
                $table->string('address', 255)->nullable();
            }
            if (!Schema::hasColumn('store_customers', 'city')) {
                $table->string('city', 100)->nullable();
            }
            if (!Schema::hasColumn('store_customers', 'district')) {
                $table->string('district', 100)->nullable();
            }
            if (!Schema::hasColumn('store_customers', 'ward')) {
                $table->string('ward', 100)->nullable();
            }
            if (!Schema::hasColumn('store_customers', 'google_id')) {
                $table->string('google_id', 100)->nullable();
            }
            if (!Schema::hasColumn('store_customers', 'facebook_id')) {
                $table->string('facebook_id', 100)->nullable();
            }
            if (!Schema::hasColumn('store_customers', 'avatar_url')) {
                $table->string('avatar_url', 500)->nullable();
            }
            if (!Schema::hasColumn('store_customers', 'password')) {
                $table->string('password', 255)->nullable();
            }
            if (!Schema::hasColumn('store_customers', 'last_login_provider')) {
                $table->string('last_login_provider', 50)->nullable();
            }
            if (!Schema::hasColumn('store_customers', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable();
            }
        });
    }

    public function down()
    {
    }
}
