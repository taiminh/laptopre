<?php

namespace App\Console\Commands;

use App\Services\MerchantFeedAuditService;
use Illuminate\Console\Command;

class MerchantFeedAudit extends Command
{
    protected $signature = 'merchant:audit';

    protected $description = 'Kiểm tra chất lượng các file XML Google Merchant / TikTok Catalog / Product Ratings và lưu báo cáo cho Admin';

    public function handle(MerchantFeedAuditService $svc)
    {
        $r = $svc->run();
        foreach ($r['feeds'] as $f) {
            $this->line(sprintf('  %-28s điểm=%-4s item=%-5d lỗi nặng=%-5d cảnh báo=%d',
                $f['file'], $f['score'] === null ? '—' : $f['score'], $f['items'], $f['items_critical'], $f['items_warning']));
        }
        $this->info('Điểm Merchant tổng: ' . $r['overall'] . '/100 (mất ' . $r['duration'] . 's)');
        return 0;
    }
}
