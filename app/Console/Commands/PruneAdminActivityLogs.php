<?php

namespace App\Console\Commands;

use App\Services\AdminAuditService;
use Illuminate\Console\Command;

class PruneAdminActivityLogs extends Command
{
    protected $signature = 'admin:prune-logs {--days=14 : Số ngày lưu trữ nhật ký thao tác Admin}';

    protected $description = 'Tự động xóa nhật ký đăng nhập & thao tác Admin cũ hơn N ngày (mặc định 14 ngày) để tối ưu dung lượng CSDL';

    public function handle()
    {
        $days = max(1, (int) $this->option('days'));
        $deleted = AdminAuditService::pruneOldLogs($days);

        $this->info("Đã xóa {$deleted} dòng nhật ký Admin cũ hơn {$days} ngày.");
        return 0;
    }
}
