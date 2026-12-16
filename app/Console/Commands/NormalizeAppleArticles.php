<?php

namespace App\Console\Commands;

use App\Support\AppleDbProseSynchronizer;
use Illuminate\Console\Command;

class NormalizeAppleArticles extends Command
{
    protected $signature = 'apple:normalize-articles
                            {--dry-run : Chỉ kiểm tra thống kê bản ghi cần chuẩn hoá, không ghi DB}
                            {--only=all : Chỉ chạy một bảng/nhóm (policies,blogs,categories,products,configs,promotions,branch_markets)}
                            {--chunk=100 : Số bản ghi mỗi lô khi quét DB}';

    protected $description = 'Chuẩn hoá toàn bộ bài viết HTML trong DB (sản phẩm, chính sách, tin tức, danh mục...) về 1 chuẩn Apple HIG (0 tốn token AI)';

    public function handle()
    {
        $dryRun = (bool) $this->option('dry-run');
        $only = (string) ($this->option('only') ?: 'all');
        $chunk = (int) ($this->option('chunk') ?: 100);

        $sync = new AppleDbProseSynchronizer();
        $stats = $sync->run([
            'dry_run' => $dryRun,
            'only'    => $only,
            'chunk'   => $chunk,
        ], function ($level, $msg) {
            if ($level === 'error') {
                $this->error($msg);
            } else {
                $this->info('✓ ' . $msg);
            }
        });

        $prefix = $dryRun ? '[DRY-RUN] ' : '';
        $this->line('');
        $this->info(sprintf(
            '%sHoàn tất chuẩn hoá Apple HIG: quét %d bản ghi, %s %d bản ghi | source_hash đồng bộ: %d.',
            $prefix,
            $stats['total_scanned'],
            $dryRun ? 'phát hiện cần sửa' : 'đã cập nhật',
            $stats['total_changed'],
            $stats['hashes_synced']
        ));

        return 0;
    }
}
