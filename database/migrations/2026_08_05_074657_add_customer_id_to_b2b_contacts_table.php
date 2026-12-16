<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCustomerIdToB2bContactsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('b2b_contacts')) {
            return;
        }

        if (!Schema::hasColumn('b2b_contacts', 'customer_id')) {
            Schema::table('b2b_contacts', function (Blueprint $table) {
                $table->unsignedBigInteger('customer_id')->nullable()->after('id')->index();
            });
            try {
                Schema::table('b2b_contacts', function (Blueprint $table) {
                    $table->foreign('customer_id')->references('id')->on('store_customers')->onDelete('cascade');
                });
            } catch (\Throwable $e) {
                // Bỏ qua nếu bảng store_customers đang ở MyISAM trên hosting cũ
            }
        }
    }

    public function down()
    {
    }
}
