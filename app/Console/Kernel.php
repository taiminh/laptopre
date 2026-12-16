<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Log;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        //
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // Heartbeat mỗi phút để xác nhận Crontab (php artisan schedule:run) đang sống trên server
        $schedule->call(function () {
            $logDir = storage_path('logs');
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0755, true);
            }
            $payload = [
                'last_tick_at'  => now()->toDateTimeString(),
                'php_version'   => PHP_VERSION,
                'php_binary'    => PHP_BINARY,
                'sapi'          => PHP_SAPI,
                'app_env'       => config('app.env'),
                'config_cached' => $this->app->configurationIsCached(),
            ];
            @file_put_contents(
                $logDir . DIRECTORY_SEPARATOR . 'cron-heartbeat.json',
                json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
                LOCK_EX
            );
        })->name('cron-heartbeat')->everyMinute();

        // Quét dữ liệu mới/sửa đổi tiếng Việt để đẩy vào hàng đợi dịch đa ngôn ngữ (mỗi 15 phút)
        $this->attachCronLogging(
            $schedule->command('i18n:enqueue-changes')->everyFifteenMinutes()->withoutOverlapping(10),
            'i18n:enqueue-changes',
            'cron-scheduler.log'
        );

        // Chạy worker dịch từng lô 15 bản ghi/lượt (mỗi 2 phút, tránh chồng chéo & bảo vệ rate-limit)
        $this->attachCronLogging(
            $schedule->command('i18n:process-jobs --locale=en --limit=15')->everyTwoMinutes()->withoutOverlapping(10),
            'i18n:process-jobs --locale=en --limit=15',
            'cron-scheduler.log'
        );

        // === Cron Job tự động dọn nhật ký thao tác Admin cũ hơn 14 ngày (03:30 sáng mỗi ngày) ===
        $this->attachCronLogging(
            $schedule->command('admin:prune-logs --days=14')->dailyAt('03:30')->withoutOverlapping(15),
            'admin:prune-logs --days=14',
            'maintenance-cron.log'
        );

        // === Quét dung lượng ảnh cho báo cáo "Kiểm tra SEO & Tốc độ" (04:10 sáng mỗi ngày) ===
        $this->attachCronLogging(
            $schedule->command('site:audit-images')->dailyAt('04:10')->withoutOverlapping(60),
            'site:audit-images',
            'maintenance-cron.log'
        );

        // === Quét SEO on-page & tốc độ 150 trang/đêm theo sitemap (02:30, giờ ít khách) ===
        $this->attachCronLogging(
            $schedule->command('site:audit-pages --limit=150')->dailyAt('02:30')->withoutOverlapping(90),
            'site:audit-pages --limit=150',
            'site-audit-pages.log'
        );

        // === Kiểm tra file XML Google Merchant / TikTok / Product Ratings (05:00) ===
        $this->attachCronLogging(
            $schedule->command('merchant:audit')->dailyAt('05:00')->withoutOverlapping(30),
            'merchant:audit',
            'maintenance-cron.log'
        );

        // === Lưu điểm sức khỏe website vào lịch sử (05:30) ===
        $this->attachCronLogging(
            $schedule->command('site:audit-snapshot')->dailyAt('05:30')->withoutOverlapping(10),
            'site:audit-snapshot',
            'maintenance-cron.log'
        );

        // === Cron Job tự động dọn session DB & tệp session cũ 3 lần/ngày (03:15, 11:15, 19:15) ===
        $this->attachCronLogging(
            $schedule->command('session:prune --clean-files')->cron('15 3,11,19 * * *')->withoutOverlapping(30),
            'session:prune --clean-files',
            'session-prune.log'
        );

        // === Cron Job dọn file-cache hết hạn & cắt gọn log quá lớn 2 lần/ngày (03:25, 15:25) ===
        $this->attachCronLogging(
            $schedule->command('storage:cleanup --cache')->cron('25 3,15 * * *')->withoutOverlapping(30),
            'storage:cleanup --cache',
            'storage-cleanup.log'
        );

        // === Cron Job chủ động reset Zalo OA access_token trước hạn 25h (2 lần/ngày lúc 02:00 & 14:00) ===
        $this->attachCronLogging(
            $schedule->command('zalo:reset-token --if-expiring')->cron('0 2,14 * * *')->withoutOverlapping(10),
            'zalo:reset-token --if-expiring',
            'zalo-cron.log'
        );

        // === Cron Job tự động đồng bộ bộ lọc thông minh parameter_product (0 AI token, tối ưu Big Data) ===
        // 1) Đồng bộ tăng trưởng mỗi 30 phút: chỉ quét SP/cấu hình vừa cập nhật trong 2 giờ gần nhất hoặc SP chưa có bộ lọc
        $this->attachCronLogging(
            $schedule->command('parameter:sync-smart --since-hours=2 --chunk=500 --create-missing-params')->everyThirtyMinutes()->withoutOverlapping(20),
            'parameter:sync-smart --since-hours=2 --chunk=500 --create-missing-params',
            'parameter-sync-cron.log'
        );

        // 2) Tổng rà soát toàn bộ catalog lúc 02:10 sáng mỗi ngày: làm sạch bộ lọc sai, trùng lặp, mồ côi & bù phần thiếu
        $this->attachCronLogging(
            $schedule->command('parameter:sync-smart --chunk=500 --create-missing-params')->dailyAt('02:10')->withoutOverlapping(60),
            'parameter:sync-smart --chunk=500 --create-missing-params',
            'parameter-sync-cron.log'
        );

        // === Cron Job tách thư mục & nén ảnh dưới 200KB (chỉ tự động chạy khi MEDIA_CRON_ENABLED=true trong .env) ===
        $mediaEnabled = config('services.media.cron_enabled');
        if ($mediaEnabled === null) {
            $mediaEnabled = filter_var(env('MEDIA_CRON_ENABLED', false), FILTER_VALIDATE_BOOLEAN);
        }
        $shardEnabled = config('services.media.shard_cron_enabled');
        if ($shardEnabled === null) {
            $shardEnabled = filter_var(env('MEDIA_SHARD_CRON_ENABLED', false), FILTER_VALIDATE_BOOLEAN);
        }
        if ($mediaEnabled) {
            $perFolder = (int) (config('services.media.max_files') ?: env('MEDIA_MAX_FILES_PER_FOLDER', 500));
            $maxKb     = max(150, (int) (config('services.media.max_kb') ?: env('MEDIA_MAX_KB', 250)));

            // 1. Tách thư mục phẳng (tắt mặc định để không làm gãy link tĩnh/cache; ảnh upload mới đã tự chia sẵn)
            if ($shardEnabled) {
                $this->attachCronLogging(
                    $schedule->command("media:shard-folders --per-folder={$perFolder} --limit=300")->cron('2,7,12,17,22,27,32,37,42,47,52,57 * * * *')->withoutOverlapping(15),
                    "media:shard-folders --per-folder={$perFolder} --limit=300",
                    'media-cron.log'
                );
            }

            // 2. Chuyển ảnh sản phẩm nặng (> 100KB) sang WebP giữ nét + tạo thumbnail 700px (ĐÃ HỦY HOÀN TOÀN NÉN ẢNH BANNER TRONG CRON)
            $this->attachCronLogging(
                $schedule->command("media:optimize-images --scope=all --max-kb={$maxKb} --skip-under-kb=100 --limit=100 --source=cron")->everyFiveMinutes()->withoutOverlapping(15),
                "media:optimize-images --scope=all --max-kb={$maxKb} --skip-under-kb=100 --limit=100 --source=cron",
                'media-cron.log'
            );

            // Đã hủy cron nén ảnh tĩnh/banner template (04:20) để giữ nguyên 100% độ nét gốc của toàn bộ banner đầu trang & chiến dịch.
        }

        // === Cập nhật tự động dải IP Trung Quốc APNIC hàng tuần (Chủ nhật 03:40 sáng) ===
        $this->attachCronLogging(
            $schedule->command('antibot:sync-cn-ips')->weeklyOn(0, '03:40')->withoutOverlapping(30),
            'antibot:sync-cn-ips',
            'antibot-sync.log'
        );
    }

    /**
     * Gắn lưu log đồng bộ cho từng sự kiện Cron Job trong Laravel Scheduler.
     *
     * @param  \Illuminate\Console\Scheduling\Event  $event
     * @param  string  $jobName
     * @param  string  $logFile
     * @return \Illuminate\Console\Scheduling\Event
     */
    protected function attachCronLogging($event, $jobName, $logFile = 'cron-scheduler.log')
    {
        return $event
            ->appendOutputTo(storage_path('logs/' . $logFile))
            ->before(function () use ($jobName) {
                Log::channel('cron')->info("[START] {$jobName}");
            })
            ->onSuccess(function () use ($jobName) {
                Log::channel('cron')->info("[DONE] {$jobName}");
            })
            ->onFailure(function () use ($jobName) {
                Log::channel('cron')->error("[FAILED] {$jobName}");
            });
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
