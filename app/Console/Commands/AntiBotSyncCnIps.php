<?php

namespace App\Console\Commands;

use App\Support\BotTrafficGuard;
use Illuminate\Console\Command;

class AntiBotSyncCnIps extends Command
{
    protected $signature = 'antibot:sync-cn-ips {--source=https://ftp.apnic.net/stats/apnic/delegated-apnic-latest}';

    protected $description = 'Đồng bộ tệp nhị phân dải IPv4/IPv6 Trung Quốc (CN) mới nhất từ APNIC';

    public function handle()
    {
        $source = (string) $this->option('source');
        $this->info('Đang tải danh sách APNIC từ: ' . $source);

        $raw = null;
        if (preg_match('#^https?://#i', $source)) {
            $ctx = stream_context_create([
                'http' => [
                    'timeout'    => 45,
                    'user_agent' => 'LaptopRe-AntiBot-Sync/1.0',
                ],
                'ssl' => [
                    'verify_peer'      => true,
                    'verify_peer_name' => true,
                ],
            ]);
            $raw = @file_get_contents($source, false, $ctx);
        } elseif (is_file($source)) {
            $raw = @file_get_contents($source);
        }

        if (!is_string($raw) || strlen($raw) < 100000) {
            $this->error('Không tải được dữ liệu APNIC hợp lệ.');
            return 1;
        }

        $v4Out = app_path('Support' . DIRECTORY_SEPARATOR . 'cn_ipv4.bin');
        $v6Out = app_path('Support' . DIRECTORY_SEPARATOR . 'cn_ipv6.bin');
        $stats = BotTrafficGuard::buildCnBinaryFromApnicText($raw, $v4Out, $v6Out);

        $this->info(sprintf(
            'Hoàn tất: IPv4 %d -> %d dải gộp (%d bytes) | IPv6 %d -> %d dải gộp (%d bytes)',
            $stats['v4_raw'],
            $stats['v4_merged'],
            $stats['v4_bytes'],
            $stats['v6_raw'],
            $stats['v6_merged'],
            $stats['v6_bytes']
        ));

        return 0;
    }
}
