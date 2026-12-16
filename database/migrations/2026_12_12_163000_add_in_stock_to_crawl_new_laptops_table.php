<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddInStockToCrawlNewLaptopsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('crawl_new_laptops')) {
            return;
        }

        if (!Schema::hasColumn('crawl_new_laptops', 'in_stock')) {
            Schema::table('crawl_new_laptops', function (Blueprint $table) {
                $table->tinyInteger('in_stock')->default(-1)->after('price')->index(); // 1=Còn hàng, 0=Hết hàng, -1=Chưa rõ/Chưa cào
                $table->index(['status', 'in_stock', 'lastmod'], 'idx_cnl_status_stock_lastmod');
            });

            // Đồng bộ ngược trạng thái in_stock cho toàn bộ dòng đã cào trước đó dựa vào cột note
            DB::table('crawl_new_laptops')
                ->where('note', 'LIKE', '%Còn hàng%')
                ->update(['in_stock' => 1]);

            DB::table('crawl_new_laptops')
                ->where('in_stock', -1)
                ->where(function ($q) {
                    $q->where('note', 'LIKE', '%Hết hàng%')
                      ->orWhere('note', 'LIKE', '%Liên hệ%');
                })
                ->update(['in_stock' => 0]);
        }
    }

    public function down()
    {
        if (Schema::hasTable('crawl_new_laptops') && Schema::hasColumn('crawl_new_laptops', 'in_stock')) {
            Schema::table('crawl_new_laptops', function (Blueprint $table) {
                $table->dropIndex('idx_cnl_status_stock_lastmod');
                $table->dropColumn('in_stock');
            });
        }
    }
}
