<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateProductPromoOverlaysTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('product_promo_overlays')) {
            Schema::create('product_promo_overlays', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('name', 191);
                $table->string('frame_image', 255)->nullable();
                $table->string('badge_image', 255)->nullable();
                $table->text('product_codes');
                $table->string('privilege_title', 255)->nullable();
                $table->string('privilege_title_en', 255)->nullable();
                $table->text('privilege_content')->nullable();
                $table->text('privilege_content_en')->nullable();
                $table->string('privilege_note', 255)->nullable();
                $table->string('privilege_note_en', 255)->nullable();
                $table->string('register_url', 255)->nullable();
                $table->string('detail_url', 255)->nullable();
                $table->integer('priority')->default(0);
                $table->boolean('is_active')->default(true);
                $table->dateTime('start_at')->nullable();
                $table->dateTime('end_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['is_active', 'priority', 'id'], 'idx_ppo_active_priority');
            });
        }

        // Seed 3 nhóm mã khuyến mãi GIGABYTE AI (10/12/2026 - 10/01/2027) nếu chưa có
        $now = date('Y-m-d H:i:s');
        $seeds = [
            [
                'name'                 => 'GIGABYTE AI — Quà tặng trị giá 1.400.000₫',
                'frame_image'          => '/templates/laptopre/assets/images/gigabyte/frame.png',
                'badge_image'          => '/templates/laptopre/assets/images/gigabyte/badge.png',
                'product_codes'        => "4WHN3VNC93AH\n6XJM4VNE64SH",
                'privilege_title'      => 'ĐẶC QUYỀN GIGABYTE — QUÀ TẶNG TRỊ GIÁ 1.400.000₫:',
                'privilege_title_en'   => 'GIGABYTE EXCLUSIVE — FREE GIFTS WORTH 1,400,000 VND:',
                'privilege_content'    => "Voucher Got It 1.000.000₫.\nĐế tản nhiệt laptop.",
                'privilege_content_en' => "1,000,000 VND Got It Voucher.\nLaptop cooling pad.",
                'privilege_note'       => 'Áp dụng từ 10/12/2026 – 10/01/2027',
                'privilege_note_en'    => 'Valid 10/12/2026 – 10/01/2027',
                'register_url'         => 'https://gigabyte.vnpromotion.com/xmas',
                'detail_url'           => '/tin-tuc/mua-laptop-gigabyte-nhan-qua-den-1400000d-301',
                'priority'             => 30,
                'is_active'            => 1,
                'start_at'             => '2026-12-10 00:00:00',
                'end_at'               => '2027-01-10 23:59:59',
                'created_at'           => $now,
                'updated_at'           => $now,
            ],
            [
                'name'                 => 'GIGABYTE AI — Quà tặng trị giá 900.000₫',
                'frame_image'          => '/templates/laptopre/assets/images/gigabyte/frame.png',
                'badge_image'          => '/templates/laptopre/assets/images/gigabyte/badge.png',
                'product_codes'        => "3THK3VN893SH\n3THK3VN894SH\n3VHK3VN893SH\nEVHS3VN893SH\n1VH93MY894AH\n1VH93VNC64AH\n1VH93VNC94AH\n1VH93VNC94DH",
                'privilege_title'      => 'ĐẶC QUYỀN GIGABYTE — QUÀ TẶNG TRỊ GIÁ 900.000₫:',
                'privilege_title_en'   => 'GIGABYTE EXCLUSIVE — FREE GIFTS WORTH 900,000 VND:',
                'privilege_content'    => "Voucher Got It 500.000₫.\nĐế tản nhiệt laptop.",
                'privilege_content_en' => "500,000 VND Got It Voucher.\nLaptop cooling pad.",
                'privilege_note'       => 'Áp dụng từ 10/12/2026 – 10/01/2027',
                'privilege_note_en'    => 'Valid 10/12/2026 – 10/01/2027',
                'register_url'         => 'https://gigabyte.vnpromotion.com/xmas',
                'detail_url'           => '/tin-tuc/mua-laptop-gigabyte-nhan-qua-den-1400000d-301',
                'priority'             => 20,
                'is_active'            => 1,
                'start_at'             => '2026-12-10 00:00:00',
                'end_at'               => '2027-01-10 23:59:59',
                'created_at'           => $now,
                'updated_at'           => $now,
            ],
            [
                'name'                 => 'GIGABYTE AI — Quà tặng trị giá 450.000₫',
                'frame_image'          => '/templates/laptopre/assets/images/gigabyte/frame.png',
                'badge_image'          => '/templates/laptopre/assets/images/gigabyte/badge.png',
                'product_codes'        => "9LJR2VNF83SH\n9LJR2VNF93SH\n9MJR2VNF93SH",
                'privilege_title'      => 'ĐẶC QUYỀN GIGABYTE — QUÀ TẶNG TRỊ GIÁ 450.000₫:',
                'privilege_title_en'   => 'GIGABYTE EXCLUSIVE — FREE GIFTS WORTH 450,000 VND:',
                'privilege_content'    => "Bộ vệ sinh laptop.\nAri Figure.",
                'privilege_content_en' => "Laptop cleaning kit.\nAri Figure.",
                'privilege_note'       => 'Áp dụng từ 10/12/2026 – 10/01/2027',
                'privilege_note_en'    => 'Valid 10/12/2026 – 10/01/2027',
                'register_url'         => 'https://gigabyte.vnpromotion.com/xmas',
                'detail_url'           => '/tin-tuc/mua-laptop-gigabyte-nhan-qua-den-1400000d-301',
                'priority'             => 10,
                'is_active'            => 1,
                'start_at'             => '2026-12-10 00:00:00',
                'end_at'               => '2027-01-10 23:59:59',
                'created_at'           => $now,
                'updated_at'           => $now,
            ],
        ];

        foreach ($seeds as $row) {
            $exists = DB::table('product_promo_overlays')->where('name', $row['name'])->exists();
            if (!$exists) {
                DB::table('product_promo_overlays')->insert($row);
            }
        }
    }

    public function down()
    {
        Schema::dropIfExists('product_promo_overlays');
    }
}
