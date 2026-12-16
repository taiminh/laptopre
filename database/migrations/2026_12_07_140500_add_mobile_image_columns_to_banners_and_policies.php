<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMobileImageColumnsToBannersAndPolicies extends Migration
{
    public function up()
    {
        if (Schema::hasTable('settings') && !Schema::hasColumn('settings', 'value_mobile')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->text('value_mobile')->nullable()->after('value');
            });
        }

        if (Schema::hasTable('category_pictures') && !Schema::hasColumn('category_pictures', 'url_mobile')) {
            Schema::table('category_pictures', function (Blueprint $table) {
                $table->string('url_mobile', 255)->nullable()->after('url');
            });
        }

        if (Schema::hasTable('policies')) {
            Schema::table('policies', function (Blueprint $table) {
                if (!Schema::hasColumn('policies', 'image_mobile')) {
                    $table->string('image_mobile', 255)->nullable()->after('icon');
                }
                if (!Schema::hasColumn('policies', 'mobile_images_map')) {
                    $table->longText('mobile_images_map')->nullable()->after('icon');
                }
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('settings') && Schema::hasColumn('settings', 'value_mobile')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->dropColumn('value_mobile');
            });
        }

        if (Schema::hasTable('category_pictures') && Schema::hasColumn('category_pictures', 'url_mobile')) {
            Schema::table('category_pictures', function (Blueprint $table) {
                $table->dropColumn('url_mobile');
            });
        }

        if (Schema::hasTable('policies')) {
            Schema::table('policies', function (Blueprint $table) {
                if (Schema::hasColumn('policies', 'mobile_images_map')) {
                    $table->dropColumn('mobile_images_map');
                }
                if (Schema::hasColumn('policies', 'image_mobile')) {
                    $table->dropColumn('image_mobile');
                }
            });
        }
    }
}
