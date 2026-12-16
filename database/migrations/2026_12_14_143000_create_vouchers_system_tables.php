<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateVouchersSystemTables extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('vouchers')) {
            Schema::create('vouchers', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('code', 64)->unique();
                $table->string('name', 255);
                $table->text('description')->nullable();
                $table->string('discount_type', 20)->default('fixed'); // fixed | percent
                $table->decimal('discount_value', 15, 2)->default(0);
                $table->decimal('max_discount_amount', 15, 2)->nullable();
                $table->decimal('min_order_amount', 15, 2)->default(0);
                $table->string('apply_scope', 20)->default('all'); // all | types
                $table->text('applicable_types')->nullable(); // JSON array of products.type
                $table->string('trigger_type', 30)->default('manual'); // manual | zalo_welcome | campaign
                $table->boolean('is_public')->default(true);
                $table->boolean('require_login')->default(false);
                $table->unsignedInteger('usage_limit')->nullable();
                $table->unsignedInteger('used_count')->default(0);
                $table->unsignedInteger('per_user_limit')->default(1);
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['is_active', 'trigger_type']);
                $table->index(['is_active', 'is_public']);
            });
        }

        if (!Schema::hasTable('user_vouchers')) {
            Schema::create('user_vouchers', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('customer_id');
                $table->unsignedBigInteger('voucher_id');
                $table->string('code', 64);
                $table->string('source', 40)->default('zalo_welcome'); // zalo_welcome | claimed | admin_grant | campaign
                $table->string('status', 20)->default('available'); // available | used | expired
                $table->timestamp('assigned_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('used_at')->nullable();
                $table->unsignedBigInteger('order_id')->nullable();
                $table->timestamps();

                $table->index(['customer_id', 'voucher_id']);
                $table->index(['customer_id', 'status']);
                $table->index('code');
            });
        }

        if (!Schema::hasTable('voucher_usages')) {
            Schema::create('voucher_usages', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('voucher_id');
                $table->unsignedBigInteger('user_voucher_id')->nullable();
                $table->unsignedBigInteger('customer_id')->nullable();
                $table->unsignedBigInteger('order_id')->nullable();
                $table->string('code', 64);
                $table->decimal('discount_amount', 15, 2)->default(0);
                $table->decimal('order_subtotal', 15, 2)->default(0);
                $table->string('phone_number', 30)->nullable();
                $table->timestamp('used_at')->nullable();
                $table->timestamps();

                $table->index('voucher_id');
                $table->index('customer_id');
                $table->index('order_id');
                $table->index('phone_number');
            });
        }

        // Seed 3 mã chuẩn ban đầu (gồm mã mặc định tặng 100K mua Laptop khi đăng nhập Zalo)
        $now = date('Y-m-d H:i:s');
        $seeds = [
            [
                'code'                => 'ZALO100K',
                'name'                => 'Quà chào mừng Zalo — Giảm 100.000đ mua Laptop',
                'description'         => 'Tặng ngay cho khách hàng đăng nhập bằng Zalo. Áp dụng trực tiếp khi mua bất kỳ sản phẩm Laptop nào.',
                'discount_type'       => 'fixed',
                'discount_value'      => 100000,
                'max_discount_amount' => null,
                'min_order_amount'    => 0,
                'apply_scope'         => 'types',
                'applicable_types'    => json_encode(['laptop']),
                'trigger_type'        => 'zalo_welcome',
                'is_public'           => 0,
                'require_login'       => 1,
                'usage_limit'         => null,
                'used_count'          => 0,
                'per_user_limit'      => 1,
                'starts_at'           => $now,
                'expires_at'          => null,
                'is_active'           => 1,
                'created_at'          => $now,
                'updated_at'          => $now,
            ],
            [
                'code'                => 'PCMAN200K',
                'name'                => 'Ưu đãi PC & Màn hình — Giảm 200.000đ',
                'description'         => 'Áp dụng cho đơn hàng có PC Máy bàn hoặc Màn hình máy tính từ 10.000.000đ.',
                'discount_type'       => 'fixed',
                'discount_value'      => 200000,
                'max_discount_amount' => null,
                'min_order_amount'    => 10000000,
                'apply_scope'         => 'types',
                'applicable_types'    => json_encode(['may-ban', 'man-hinh-may-tinh']),
                'trigger_type'        => 'manual',
                'is_public'           => 1,
                'require_login'       => 0,
                'usage_limit'         => 500,
                'used_count'          => 0,
                'per_user_limit'      => 1,
                'starts_at'           => $now,
                'expires_at'          => null,
                'is_active'           => 1,
                'created_at'          => $now,
                'updated_at'          => $now,
            ],
            [
                'code'                => 'THVIP300K',
                'name'                => 'Ưu đãi đơn lớn — Giảm 300.000đ toàn site',
                'description'         => 'Áp dụng cho mọi ngành hàng với đơn hàng từ 25.000.000đ trở lên.',
                'discount_type'       => 'fixed',
                'discount_value'      => 300000,
                'max_discount_amount' => null,
                'min_order_amount'    => 25000000,
                'apply_scope'         => 'all',
                'applicable_types'    => null,
                'trigger_type'        => 'manual',
                'is_public'           => 1,
                'require_login'       => 0,
                'usage_limit'         => 300,
                'used_count'          => 0,
                'per_user_limit'      => 1,
                'starts_at'           => $now,
                'expires_at'          => null,
                'is_active'           => 1,
                'created_at'          => $now,
                'updated_at'          => $now,
            ],
        ];

        foreach ($seeds as $row) {
            if (!DB::table('vouchers')->where('code', $row['code'])->exists()) {
                DB::table('vouchers')->insert($row);
            }
        }
    }

    public function down()
    {
        Schema::dropIfExists('voucher_usages');
        Schema::dropIfExists('user_vouchers');
        Schema::dropIfExists('vouchers');
    }
}
