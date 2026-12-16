<?php

use App\Support\AppleDbProseSynchronizer;
use Illuminate\Database\Migrations\Migration;

class NormalizeDbArticlesToAppleHig extends Migration
{
    /**
     * Tắt giao dịch lớn duy nhất để tránh khóa bảng / MySQL 2006 Gone Away khi chuẩn hoá hàng nghìn bản ghi.
     *
     * @var bool
     */
    public $withinTransaction = false;

    /**
     * Chuẩn hoá toàn bộ bài viết HTML trong cơ sở dữ liệu theo chuẩn Apple HIG thống nhất.
     * Idempotent, theo từng lô nhỏ (chunk=100), 0 tốn token AI, tự đồng bộ source_hash.
     *
     * @return void
     */
    public function up()
    {
        $sync = new AppleDbProseSynchronizer();
        $sync->run([
            'dry_run' => false,
            'only'    => 'all',
            'chunk'   => 100,
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Chuẩn hoá HTML an toàn 1 chiều; giữ nguyên nội dung đã dọn sạch style rác.
    }
}
