<?php

namespace App\Console\Commands;

use App\Support\PolicyStyleAuditService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class AuditPolicyStyles extends Command
{
    protected $signature = 'apple:audit-policy-styles
                            {--apply : Áp dụng ghi DB (bỏ trống sẽ chạy DRY-RUN để xuất danh sách kiểm tra trước)}
                            {--keep-ids= : Danh sách ID bắt buộc giữ nguyên <style> (vd 12,34)}
                            {--remove-ids= : Danh sách ID bắt buộc xóa <style> (vd 56,78)}
                            {--only-id= : Chỉ kiểm tra một hoặc vài ID cụ thể}
                            {--report=storage/app/policy-style-audit-report.md : Đường dẫn lưu file báo cáo danh sách đầy đủ}';

    protected $description = 'Rà soát <style> xung đột CSS và lỗi double ul/li trên bảng policies (giữ nguyên các bài bố cục đa cột PC, chỉ xóa <style> ở bài thô 1 cột) và xuất 2 danh sách đầy đủ.';

    public function handle()
    {
        $apply = (bool) $this->option('apply');
        $reportOpt = (string) ($this->option('report') ?: 'storage/app/policy-style-audit-report.md');
        $reportPath = (strpos($reportOpt, '/') === 0 || preg_match('/^[A-Za-z]:\\\\/', $reportOpt))
            ? $reportOpt
            : base_path($reportOpt);

        $prefix = $apply ? '[APPLY] ' : '[DRY-RUN] ';
        $this->info("{$prefix}Đang kiểm tra toàn bộ <style> và danh sách ul/li trong bảng policies...");

        $service = new PolicyStyleAuditService();
        $res = $service->run([
            'apply'       => $apply,
            'keep_ids'    => (string) ($this->option('keep-ids') ?: ''),
            'remove_ids'  => (string) ($this->option('remove-ids') ?: ''),
            'only_ids'    => (string) ($this->option('only-id') ?: ''),
            'report_path' => $reportPath,
        ], function ($level, $msg) {
            if ($level === 'error') {
                $this->error('✖ ' . $msg);
            } else {
                $this->info('✓ ' . $msg);
            }
        });

        if (!empty($res['error'])) {
            $this->error($res['error']);
            return 1;
        }

        $this->line('');
        $this->info('=== DANH SÁCH 1: BÀI POLICY ĐƯỢC UPDATE XÓA <style> (BÀI THÔ 1 CỘT / CONFLICT) ===');
        if (empty($res['removed_style'])) {
            $this->line('  (Không có bài nào)');
        } else {
            $rows1 = [];
            foreach ($res['removed_style'] as $r) {
                $rows1[] = [
                    $r['id'],
                    $r['status'],
                    Str::limit($r['slug'], 34, '...'),
                    Str::limit($r['title'], 40, '...'),
                    implode(', ', $r['updated_cols']) ?: '-',
                    Str::limit(implode('; ', $r['conflicts']), 55, '...'),
                ];
            }
            $this->table(['ID', 'Status', 'Slug', 'Tiêu đề', 'Cột xử lý', 'Lỗi / Lý do'], $rows1);
        }

        $this->line('');
        $this->info('=== DANH SÁCH 2: BÀI POLICY KHÔNG CẦN UPDATE / GIỮ NGUYÊN <style> (CHIA CỘT PC) ===');
        if (empty($res['kept_style'])) {
            $this->line('  (Không có bài nào)');
        } else {
            $rows2 = [];
            foreach ($res['kept_style'] as $k) {
                $rows2[] = [
                    $k['id'],
                    $k['status'],
                    Str::limit($k['slug'], 34, '...'),
                    Str::limit($k['title'], 40, '...'),
                    Str::limit(implode('; ', $k['keep_reasons']), 55, '...'),
                    !empty($k['updated_cols']) ? ('Clean list: ' . implode(', ', $k['updated_cols'])) : 'Giữ 100%',
                ];
            }
            $this->table(['ID', 'Status', 'Slug', 'Tiêu đề', 'Lý do giữ nguyên', 'Ghi chú'], $rows2);
        }

        $cleanFixed = array_values(array_filter($res['clean_nostyle'], function ($c) {
            return !empty($c['updated_cols']);
        }));
        $this->line('');
        $this->info(sprintf(
            '=== DANH SÁCH 3: BÀI KHÔNG CÓ <style> (TỔNG %d BÀI | %d BÀI ĐƯỢC DỌN DOUBLE UL/LI/HTML) ===',
            count($res['clean_nostyle']),
            count($cleanFixed)
        ));
        if (!empty($cleanFixed)) {
            $rows3 = [];
            foreach ($cleanFixed as $cf) {
                $rows3[] = [
                    $cf['id'],
                    $cf['status'],
                    Str::limit($cf['slug'], 36, '...'),
                    Str::limit($cf['title'], 44, '...'),
                    implode(', ', $cf['updated_cols']),
                ];
            }
            $this->table(['ID', 'Status', 'Slug', 'Tiêu đề', 'Đã chuẩn hóa ul/li'], $rows3);
        }

        $this->line('');
        $this->info(sprintf(
            '%sHoàn tất! Đã lưu báo cáo đầy đủ tại: %s (và file .json cùng thư mục).',
            $prefix,
            $res['report_path']
        ));
        if (!$apply) {
            $this->warn('Đây mới là bản chạy thử DRY-RUN. Để thực thi ghi DB, chạy: php artisan apple:audit-policy-styles --apply');
        }

        return 0;
    }
}
