<?php

namespace App\Console\Commands;

use App\Services\SmartParameterSyncService;
use Illuminate\Console\Command;

class SyncSmartParameters extends Command
{
    protected $signature = 'parameter:sync-smart
                            {--type=all : Loại sản phẩm (all hoặc laptop, may-ban, man-hinh-may-tinh, linh-kien-pc, linh-kien-laptop, thiet-bi-van-phong, thiet-bi-mang, phu-kien, phan-mem...)}
                            {--product-id= : Chỉ định 1 hoặc nhiều product ID cách nhau bởi dấu phẩy (vd 10929,10930)}
                            {--chunk=500 : Số sản phẩm xử lý mỗi lô (keyset cursor tối ưu cho Big Data)}
                            {--since-hours=0 : Chế độ Cron tăng trưởng: chỉ quét SP/cấu hình cập nhật trong N giờ hoặc chưa có bộ lọc}
                            {--dry-run : Chạy thử thống kê diff (+thêm / -xoá), không ghi DB}
                            {--add-only : Chỉ bổ sung bộ lọc thiếu, không xoá bộ lọc đang chọn sai}
                            {--create-missing-params : Tự động tạo các option con thông minh còn thiếu trong bảng parameters nếu có SP thật khớp}
                            {--no-prune-orphans : Bỏ qua bước dọn bản ghi parameter_product mồ côi}
                            {--active-only : Chỉ quét sản phẩm đang active = 1}
                            {--samples=10 : Số mẫu chi tiết thay đổi (+add / -remove) in ra màn hình}
                            {--no-cache-flush : Không xoá cache bộ lọc sau khi chạy}';

    protected $description = 'Kiểm tra, xoá bỏ dữ liệu sai và tạo/bổ sung bộ lọc thông minh (parameter_product) bằng logic tất định (0 tốn token AI), tối ưu Big Data.';

    public function handle()
    {
        $dryRun = (bool) $this->option('dry-run');
        $prefix = $dryRun ? '[DRY-RUN] ' : '';

        $this->info("{$prefix}Bắt đầu kiểm tra & đồng bộ bộ lọc thông minh (0 AI token)...");

        $service = new SmartParameterSyncService();
        $stats = $service->run([
            'type'                  => (string) ($this->option('type') ?: 'all'),
            'product_ids'           => (string) ($this->option('product-id') ?: ''),
            'chunk'                 => (int) ($this->option('chunk') ?: 500),
            'since_hours'           => (int) ($this->option('since-hours') ?: 0),
            'dry_run'               => $dryRun,
            'add_only'              => (bool) $this->option('add-only'),
            'create_missing_params' => (bool) $this->option('create-missing-params'),
            'prune_orphans'         => !$this->option('no-prune-orphans'),
            'active_only'           => (bool) $this->option('active-only'),
            'samples'               => (int) ($this->option('samples') ?: 10),
            'flush_cache'           => !$this->option('no-cache-flush'),
        ], function ($level, $message) {
            if ($level === 'error') {
                $this->error('✖ ' . $message);
            } elseif ($level === 'warn') {
                $this->warn('! ' . $message);
            } else {
                $this->info('✓ ' . $message);
            }
        });

        $this->line('');
        $this->info('================ BÁO CÁO ĐỒNG BỘ BỘ LỌC (BIG DATA) ================');
        $this->line(sprintf(
            'Chế độ          : %s | Type=%s | Chunk=%d | SinceHours=%d',
            $dryRun ? 'DRY-RUN (chỉ kiểm tra, không ghi DB)' : 'THỰC THI GHI DB',
            $stats['type'],
            $stats['chunk_size'],
            $stats['since_hours']
        ));
        $this->line(sprintf('Sản phẩm đã quét: %d SP (%d SP cần thay đổi)', $stats['products_scanned'], $stats['products_changed']));
        $this->line(sprintf(
            'Parameter_Product: +%d thêm mới | -%d gắn sai đã xoá | -%d trùng lặp | -%d mồ côi',
            $stats['rows_added'],
            $stats['rows_removed'],
            $stats['duplicates_removed'],
            $stats['orphans_removed']
        ));
        if ($stats['params_created'] > 0) {
            $this->line(sprintf('Parameters mới  : +%d option bộ lọc thông minh vừa tạo trong bảng parameters', $stats['params_created']));
        }
        $this->line(sprintf('Thời gian chạy  : %.2f giây', $stats['elapsed_sec']));

        if (!empty($stats['domains_added']) || !empty($stats['domains_removed'])) {
            $this->line('');
            $this->info('Thống kê theo nhóm bộ lọc:');
            $allRoles = array_unique(array_merge(array_keys($stats['domains_added']), array_keys($stats['domains_removed'])));
            sort($allRoles);
            foreach ($allRoles as $role) {
                $a = (int) ($stats['domains_added'][$role] ?? 0);
                $r = (int) ($stats['domains_removed'][$role] ?? 0);
                $this->line(sprintf('  - %-18s : +%d thêm | -%d xoá', $role, $a, $r));
            }
        }

        if (!empty($stats['samples'])) {
            $this->line('');
            $this->info('Mẫu chi tiết sản phẩm thay đổi:');
            foreach ($stats['samples'] as $s) {
                $addText = !empty($s['added']) ? ('+' . implode(', ', $s['added'])) : '+0';
                $rmText = !empty($s['removed']) ? ('-' . implode(', ', $s['removed'])) : '-0';
                $this->line(sprintf(
                    '  #%d [%s] %s => %s | %s',
                    $s['product_id'],
                    $s['type'],
                    $s['product_name'],
                    $addText,
                    $rmText
                ));
            }
        }

        return 0;
    }
}
