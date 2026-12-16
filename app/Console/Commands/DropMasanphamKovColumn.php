<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DropMasanphamKovColumn extends Command
{
    protected $signature = 'configs:drop-masanpham-kov';

    protected $description = 'Xóa cột masanpham_kov khỏi bảng configs một cách an toàn (idempotent)';

    public function handle()
    {
        if (!Schema::hasTable('configs')) {
            $this->warn('Bảng configs không tồn tại.');
            return 1;
        }

        if (!Schema::hasColumn('configs', 'masanpham_kov')) {
            $this->info('Cột configs.masanpham_kov đã được xóa trước đó.');
            return 0;
        }

        $nonEmpty = DB::table('configs')
            ->whereNotNull('masanpham_kov')
            ->where('masanpham_kov', '<>', '')
            ->count();

        Schema::table('configs', function (Blueprint $table) {
            $table->dropColumn('masanpham_kov');
        });

        $this->info("Đã xóa cột configs.masanpham_kov thành công (trước khi xóa có {$nonEmpty} dòng khác rỗng).");
        return 0;
    }
}
