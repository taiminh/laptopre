<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OptimizeParameterProductIndexes extends Migration
{
    /**
     * Tối ưu index cho bảng parameter_product và parameters (an toàn với Big Data).
     * Chỉ thêm non-unique composite covering indexes khi chưa có, tránh lỗi trùng dữ liệu cũ.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('parameter_product')) {
            $indexes = collect(DB::select('SHOW INDEX FROM `parameter_product`'));
            $hasProductLeading = $indexes->filter(function ($r) {
                return (int) $r->Seq_in_index === 1 && $r->Column_name === 'product_id';
            })->isNotEmpty();

            $hasProductParamPair = false;
            $byKey = $indexes->groupBy('Key_name');
            foreach ($byKey as $cols) {
                $ordered = $cols->sortBy('Seq_in_index')->pluck('Column_name')->values()->all();
                if (count($ordered) >= 2 && $ordered[0] === 'product_id' && $ordered[1] === 'parameter_id') {
                    $hasProductParamPair = true;
                }
            }

            if (!$hasProductParamPair && Schema::hasColumn('parameter_product', 'product_id') && Schema::hasColumn('parameter_product', 'parameter_id')) {
                DB::statement('ALTER TABLE `parameter_product` ADD INDEX `pp_product_param_idx` (`product_id`, `parameter_id`)');
            } elseif (!$hasProductLeading && Schema::hasColumn('parameter_product', 'product_id')) {
                DB::statement('ALTER TABLE `parameter_product` ADD INDEX `pp_product_id_idx` (`product_id`)');
            }

            $hasParamProductPair = false;
            foreach ($byKey as $cols) {
                $ordered = $cols->sortBy('Seq_in_index')->pluck('Column_name')->values()->all();
                if (count($ordered) >= 2 && $ordered[0] === 'parameter_id' && $ordered[1] === 'product_id') {
                    $hasParamProductPair = true;
                }
            }
            if (!$hasParamProductPair && Schema::hasColumn('parameter_product', 'parameter_id') && Schema::hasColumn('parameter_product', 'product_id')) {
                DB::statement('ALTER TABLE `parameter_product` ADD INDEX `pp_param_product_idx` (`parameter_id`, `product_id`)');
            }
        }

        if (Schema::hasTable('parameters')) {
            $pIdx = collect(DB::select('SHOW INDEX FROM `parameters`'))->pluck('Key_name')->unique()->all();
            if (!in_array('params_type_slug_idx', $pIdx, true)
                && Schema::hasColumn('parameters', 'type')
                && Schema::hasColumn('parameters', 'slug_name')
                && Schema::hasColumn('parameters', 'slug_value')) {
                DB::statement('ALTER TABLE `parameters` ADD INDEX `params_type_slug_idx` (`type`(32), `slug_name`(64), `slug_value`(80))');
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('parameter_product')) {
            $indexes = collect(DB::select('SHOW INDEX FROM `parameter_product`'))->pluck('Key_name')->unique()->all();
            foreach (['pp_product_param_idx', 'pp_product_id_idx', 'pp_param_product_idx'] as $idxName) {
                if (in_array($idxName, $indexes, true)) {
                    DB::statement("ALTER TABLE `parameter_product` DROP INDEX `{$idxName}`");
                }
            }
        }

        if (Schema::hasTable('parameters')) {
            $pIdx = collect(DB::select('SHOW INDEX FROM `parameters`'))->pluck('Key_name')->unique()->all();
            if (in_array('params_type_slug_idx', $pIdx, true)) {
                DB::statement('ALTER TABLE `parameters` DROP INDEX `params_type_slug_idx`');
            }
        }
    }
}
