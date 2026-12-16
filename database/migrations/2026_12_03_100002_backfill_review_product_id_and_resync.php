<?php

use App\Services\ReviewStatsService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class BackfillReviewProductIdAndResync extends Migration
{
    public function up()
    {
        // Đồng bộ product_id cho các đánh giá thật trước đây chỉ gắn config_id (product_id = 0)
        DB::statement("
            UPDATE reviews r
            INNER JOIN configs cf ON cf.id = r.config_id
            INNER JOIN colors c ON c.id = cf.color_id
            SET r.product_id = c.product_id
            WHERE (r.product_id = 0 OR r.product_id IS NULL)
              AND r.config_id > 0
              AND r.is_auto = 0
        ");

        (new ReviewStatsService())->syncAll();
    }

    public function down()
    {
        // No destructive rollback needed
    }
}