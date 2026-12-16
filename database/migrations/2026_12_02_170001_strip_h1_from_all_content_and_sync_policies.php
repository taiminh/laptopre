<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

class StripH1FromAllContentAndSyncPolicies extends Migration
{
    public function up()
    {
        Artisan::call('seo:strip-db-h1');
    }

    public function down()
    {
        // Chuyển đổi chuẩn hóa SEO <h1> -> <h2> không cần rollback
    }
}
