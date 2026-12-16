<?php

namespace App\Console\Commands;

use App\Services\SiteCrawlerService;
use Illuminate\Console\Command;

class SiteAuditPages extends Command
{
    protected $signature = 'site:audit-pages
                            {--limit=150 : Số trang quét trong 1 lượt (ưu tiên trang quan trọng, trang chưa quét, trang quét lâu nhất)}
                            {--base= : Tên miền dùng để quét (mặc định APP_URL; khi chạy local dùng http://127.0.0.1:8000)}
                            {--refresh : Tải lại danh sách URL từ sitemap}';

    protected $description = 'Quét định kỳ SEO on-page & tốc độ từng trang trong sitemap, lưu điểm và phương án khắc phục cho trang Admin';

    public function handle(SiteCrawlerService $crawler)
    {
        if ($this->option('refresh')) {
            $crawler->allPaths(true);
        }
        $limit = max(1, (int) $this->option('limit'));
        $base = $this->option('base') ?: null;
        $this->info('Bắt đầu quét ' . $limit . ' trang' . ($base ? ' qua ' . $base : '') . '...');

        $bad = 0;
        $done = $crawler->crawl($limit, $base, function ($path, $row) use (&$bad) {
            if ($row['score'] < 50) $bad++;
            $this->line(sprintf('  [%3d] %-6s %5dms %5dKB  %s', $row['score'], $row['status_code'], $row['ttfb_ms'], $row['html_kb'], $path));
        });

        $this->info('Đã quét ' . count($done) . ' trang — ' . $bad . ' trang dưới 50 điểm.');
        return 0;
    }
}
