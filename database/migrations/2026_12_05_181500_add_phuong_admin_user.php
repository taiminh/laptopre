<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AddPhuongAdminUser extends Migration
{
    public function up()
    {
        $now = now();
        $exists = DB::table('users')->where('email', 'phuong')->first();

        if (!$exists) {
            DB::table('users')->insert([
                'name'       => 'Phương',
                'email'      => 'phuong',
                'password'   => Hash::make('admin'),
                'role'       => 3,
                'active'     => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            DB::table('users')
                ->where('id', $exists->id)
                ->update([
                    'name'       => 'Phương',
                    'role'       => 3,
                    'active'     => 1,
                    'updated_at' => $now,
                ]);
        }
    }

    public function down()
    {
        // Giữ nguyên dữ liệu tài khoản để tránh mất quyền vận hành khi rollback
    }
}
