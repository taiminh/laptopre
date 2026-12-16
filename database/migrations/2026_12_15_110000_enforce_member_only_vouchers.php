<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EnforceMemberOnlyVouchers extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('vouchers')) {
            return;
        }

        // Toàn bộ voucher hiện có (bao gồm ZALO100K) chỉ dành riêng cho thành viên Thanh Hương đã đăng nhập
        DB::table('vouchers')->update([
            'require_login' => 1,
            'updated_at'    => now(),
        ]);

        DB::table('vouchers')
            ->where('trigger_type', 'zalo_welcome')
            ->update([
                'is_public'     => 0,
                'require_login' => 1,
                'updated_at'    => now(),
            ]);
    }

    public function down()
    {
        // Giữ nguyên trạng thái bảo mật thành viên
    }
}
