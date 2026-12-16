<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddIsPositionedToProductsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('products')) {
            return;
        }

        $wasAdded = false;
        if (!Schema::hasColumn('products', 'is_positioned')) {
            Schema::table('products', function (Blueprint $table) {
                $table->tinyInteger('is_positioned')->default(1)->after('condition');
            });
            $wasAdded = true;
        }

        $existingIndexes = collect(DB::select('SHOW INDEX FROM `products`'))
            ->pluck('Key_name')
            ->unique()
            ->all();
        if (!in_array('products_positioned_condition_idx', $existingIndexes, true)) {
            Schema::table('products', function (Blueprint $table) {
                $table->index(['is_positioned', 'condition'], 'products_positioned_condition_idx');
            });
        }

        // Chỉ chuẩn hóa vị trí lần đầu tiên khi cột is_positioned mới được thêm vào (không ghi đè nếu đã chạy trước đó)
        if (!$wasAdded) {
            return;
        }

        $types = DB::table('products')->select('type')->distinct()->pluck('type');
        foreach ($types as $type) {
            $query = DB::table('products')
                ->select('products.id')
                ->selectRaw('(SELECT MAX(COALESCE(c.sl_inventory, 0)) FROM configs c JOIN colors col ON col.id = c.color_id WHERE col.product_id = products.id AND c.active = 1) as max_qty');

            if ($type === null) {
                $query->whereNull('products.type');
            } else {
                $query->where('products.type', $type);
            }

            $rows = $query
                ->orderByRaw('CASE WHEN COALESCE(max_qty, 0) > 0 THEN 1 ELSE 0 END DESC')
                ->orderByDesc('max_qty')
                ->orderByDesc('products.condition')
                ->orderByDesc('products.id')
                ->get();

            $count = $rows->count();
            if ($count === 0) {
                continue;
            }

            $chunks = $rows->chunk(200);
            $rank = $count;
            foreach ($chunks as $chunk) {
                $cases = [];
                $ids = [];
                foreach ($chunk as $r) {
                    $newCond = $rank * 10;
                    $cases[] = 'WHEN ' . (int) $r->id . ' THEN ' . (int) $newCond;
                    $ids[] = (int) $r->id;
                    $rank--;
                }
                $sql = 'UPDATE `products` SET `condition` = CASE `id` ' . implode(' ', $cases) . ' END, `is_positioned` = 1 WHERE `id` IN (' . implode(',', $ids) . ')';
                DB::statement($sql);
            }
        }
    }

    public function down()
    {
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'is_positioned')) {
            $existingIndexes = collect(DB::select('SHOW INDEX FROM `products`'))->pluck('Key_name')->unique()->all();
            Schema::table('products', function (Blueprint $table) use ($existingIndexes) {
                if (in_array('products_positioned_condition_idx', $existingIndexes, true)) {
                    $table->dropIndex('products_positioned_condition_idx');
                }
                $table->dropColumn('is_positioned');
            });
        }
    }
}
