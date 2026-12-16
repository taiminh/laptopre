<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddIsAutoToReviewsAndSyncReviewStats extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('reviews', 'is_auto')) {
            Schema::table('reviews', function (Blueprint $table) {
                $table->unsignedTinyInteger('is_auto')->default(0)->after('is_shop')->index();
            });
        }

        // Đánh giá do hệ thống tự sinh: không SĐT, không email, ảnh mặc định, không gắn product_id, không phải phản hồi shop.
        DB::table('reviews')
            ->whereNull('phone')->whereNull('email')
            ->where('picture', 'review/no-image.png')
            ->where('product_id', 0)
            ->where('is_shop', 0)
            ->where('parent_id', 0)
            ->update(['is_auto' => 1]);

        // Cột point_review/count_review trước đây chứa số ngẫu nhiên -> thay bằng số liệu thật.
        (new \App\Services\ReviewStatsService())->syncAll();
    }

    public function down()
    {
        if (Schema::hasColumn('reviews', 'is_auto')) {
            Schema::table('reviews', function (Blueprint $table) {
                $table->dropColumn('is_auto');
            });
        }
    }
}