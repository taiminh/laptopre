<?php

namespace App\Console\Commands;

use App\Services\SiteAuditService;
use Illuminate\Console\Command;

class SiteAuditImages extends Command
{
    protected $signature = 'site:audit-images';

    protected $description = 'Quét dung lượng toàn bộ ảnh (upload, sản phẩm, gallery, banner, tin tức, danh mục) và lưu báo cáo cho trang Admin "Kiểm tra SEO & Tốc độ"';

    public function handle(SiteAuditService $audit)
    {
        $report = $audit->runImageScan();
        $t = $report['totals'];
        $this->info(sprintf(
            'Đã quét %d ảnh (%.1f MB) trong %ss — >200KB: %d, >500KB: %d, >1MB: %d',
            $t['files'], $t['bytes'] / 1048576, $report['duration'], $t['over200'], $t['over500'], $t['over1m']
        ));
        return 0;
    }
}
