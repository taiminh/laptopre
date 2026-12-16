<?php

namespace App\Console\Commands;

use App\Services\SiteAuditService;
use Illuminate\Console\Command;

class SiteAuditSnapshot extends Command
{
    protected $signature = 'site:audit-snapshot {--source=cron}';

    protected $description = 'Lưu điểm sức khỏe website (SEO, ảnh, tốc độ, kỹ thuật, Merchant, từng trang) vào lịch sử để theo dõi xu hướng';

    public function handle(SiteAuditService $audit)
    {
        $id = $audit->snapshot((string) $this->option('source'));
        $this->info('Đã lưu snapshot #' . $id);
        return 0;
    }
}
