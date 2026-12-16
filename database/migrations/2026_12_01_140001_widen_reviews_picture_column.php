<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WidenReviewsPictureColumn extends Migration
{
    public function up()
    {
        if (Schema::hasTable('reviews') && Schema::hasColumn('reviews', 'picture')) {
            DB::statement("ALTER TABLE `reviews` MODIFY `picture` TEXT NULL");
        }
    }

    public function down()
    {
        if (Schema::hasTable('reviews') && Schema::hasColumn('reviews', 'picture')) {
            DB::statement("ALTER TABLE `reviews` MODIFY `picture` CHAR(150) NULL DEFAULT 'review/no-image.png'");
        }
    }
}
