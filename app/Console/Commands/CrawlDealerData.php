<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use App\Model\Config;
use App\Support\CrawlLaptopFilter;
use Carbon\Carbon;
use DOMDocument;
use DOMXPath;

class CrawlDealerData extends Command
{
    protected $signature = 'crawl:dealers
                            {--mode=new : Che do chay: new (ma moi), refresh (cap nhat link cu), backfill (cao bu dai ly moi cho ma dang ban), all (new + refresh)}
                            {--sku= : Chi cao/kiem tra dung 1 ma san pham cu the}
                            {--dealer= : Chi quet 1 hoac nhieu domain cach nhau boi dau phay (vd: laptop88.vn,phucanh.vn)}
                            {--limit=3 : So luong ma SP (mode=new/backfill) hoac link (mode=refresh) moi luot}
                            {--no-skip : Bo qua circuit breaker (ep quet lai ca domain vua bao loi)}';

    protected $description = 'Cào dữ liệu (Tên, Giá, Tình trạng tồn kho & Chi nhánh còn hàng) từ hệ thống các đại lý laptop';

    private $timezone = 'Asia/Ho_Chi_Minh';

    /**
     * Nhóm đại lý mới dùng cho chế độ --mode=backfill
     */
    private $newDealerDomains = [
        'laptop88.vn',
        'ttcenter.com.vn',
        'laptop365.vn',
        'thinkpro.vn',
        'gearvn.com',
        'hacom.vn',
        'phanquang.com.vn',
    ];

    /**
     * Bản đồ tên cửa hàng An Khang (trích từ JS thực tế của ankhang.vn)
     */
    private $ankhangStoreMap = [
        'K01' => '105 Mễ Trì Thượng, Từ Liêm, HN',
        'K05' => '565 Vũ Tông Phan, Khương Đình, HN',
        'K08' => '105 Mễ Trì Thượng, Từ Liêm, HN',
        'K11' => '565 Vũ Tông Phan, Khương Đình, HN',
    ];

    public function handle()
    {
        $mode = strtolower((string) $this->option('mode'));
        $skuFilter = trim((string) $this->option('sku'));
        $dealerOption = trim((string) $this->option('dealer'));
        $limit = max(1, (int) $this->option('limit'));
        $noSkip = (bool) $this->option('no-skip');

        // 1. Khóa chống chạy chồng tiến trình (an toàn trên shared hosting kể cả khi crontab chạy mỗi phút)
        $lockFile = storage_path('framework/cache/crawl_dealers_' . preg_replace('/[^a-z0-9_]/', '', $mode) . '.lock');
        $lockFp = @fopen($lockFile, 'c+');
        if ($lockFp && !@flock($lockFp, LOCK_EX | LOCK_NB)) {
            $this->warn("⏳ Một tiến trình crawl:dealers (--mode={$mode}) khác đang chạy. Bỏ qua lượt này để tránh chồng chéo.");
            @fclose($lockFp);
            return 0;
        }

        try {
            $allowedDealers = [];
            if ($dealerOption !== '') {
                $allowedDealers = array_values(array_filter(array_map('trim', explode(',', strtolower($dealerOption)))));
            }

            if ($mode === 'refresh') {
                return $this->runRefreshMode($skuFilter, $allowedDealers, $limit, $noSkip);
            }

            if ($mode === 'backfill') {
                return $this->runBackfillMode($skuFilter, $allowedDealers, $limit, $noSkip);
            }

            $code = $this->runNewCrawlMode($skuFilter, $allowedDealers, $limit, $noSkip);

            if ($mode === 'all') {
                $this->runRefreshMode($skuFilter, $allowedDealers, max(5, $limit), $noSkip);
            }

            return $code;
        } finally {
            if ($lockFp) {
                @flock($lockFp, LOCK_UN);
                @fclose($lockFp);
            }
        }
    }

    /**
     * Circuit Breaker: tự tạm nghỉ 45 phút nếu 1 domain lỗi mạng/Cloudflare 2 lần liên tiếp
     * giúp cron không tốn 15-30s chờ timeout vô ích ở mỗi mã SP.
     */
    private function isDomainTemporarilySkipped($domain, $noSkip = false)
    {
        if ($noSkip) {
            return false;
        }
        return (bool) Cache::get('crawl_cb_skip_' . $domain, false);
    }

    private function recordDomainResult($domain, $isSuccess, $reason = '')
    {
        $failKey = 'crawl_cb_fail_' . $domain;
        $skipKey = 'crawl_cb_skip_' . $domain;
        if ($isSuccess) {
            Cache::forget($failKey);
            Cache::forget($skipKey);
            return;
        }
        $fails = ((int) Cache::get($failKey, 0)) + 1;
        Cache::put($failKey, $fails, now()->addMinutes(45));
        if ($fails >= 2) {
            Cache::put($skipKey, $reason ?: 'repeated_error', now()->addMinutes(45));
            $this->warn("      [CB] Tạm nghỉ {$domain} trong 45 phút sau {$fails} lần lỗi/chặn liên tiếp.");
        }
    }

    /**
     * CHẾ ĐỘ 1: Cào sản phẩm mới theo Mã SP (Ưu tiên sản phẩm CÒN TỒN KHO Thanh Hương trước)
     */
    private function runNewCrawlMode($skuFilter, array $allowedDealers, $limit, $noSkip = false)
    {
        $this->info("🚀 Bắt đầu cào dữ liệu đại lý (Chế độ: NEW | Limit: {$limit})...");

        $query = Config::query()
            ->whereNotNull('masanpham')
            ->where('masanpham', '!=', '')
            ->whereRaw('CHAR_LENGTH(TRIM(masanpham)) >= 6');

        if ($skuFilter !== '') {
            $query->where('masanpham', $skuFilter);
        } else {
            $query->where('crawl_status', 0)
                ->whereHas('color.product', function ($q) {
                    $q->where('type', 'laptop')
                      ->whereHas('parameter', function ($subQuery) {
                          $subQuery->where('slug_value', 'laptop-moi');
                      });
                });
        }

        // Ưu tiên mã còn tồn kho Thanh Hương (sl_inventory > 0) lên cào trước
        $configs = $query->orderByRaw('CASE WHEN COALESCE(sl_inventory, 0) > 0 THEN 0 ELSE 1 END ASC')
            ->orderBy('sl_inventory', 'desc')
            ->orderBy('id', 'desc')
            ->lockForUpdate()
            ->take($limit)
            ->get();

        if ($configs->isEmpty()) {
            $this->info("✅ Không còn sản phẩm hợp lệ nào cần cào (Đã cào hết hoặc mã SP dưới 6 ký tự).");
            return 0;
        }

        return $this->crawlConfigsBatch($configs, $allowedDealers, $noSkip, ($skuFilter === '' && empty($allowedDealers)));
    }

    /**
     * CHẾ ĐỘ 3 (BACKFILL): Cào bù các đại lý mới cho những mã đang còn tồn kho TH đã có crawl_status = 1
     */
    private function runBackfillMode($skuFilter, array $allowedDealers, $limit, $noSkip = false)
    {
        $targetDealers = !empty($allowedDealers) ? $allowedDealers : $this->newDealerDomains;
        $this->info("🧩 Chế độ BACKFILL: Cào bù các đại lý [" . implode(', ', $targetDealers) . "] (Limit: {$limit})...");

        $query = Config::query()
            ->whereNotNull('masanpham')
            ->where('masanpham', '!=', '')
            ->whereRaw('CHAR_LENGTH(TRIM(masanpham)) >= 6');

        if ($skuFilter !== '') {
            $query->where('masanpham', $skuFilter);
        } else {
            $query->where('crawl_status', 1)
                ->whereHas('color.product', function ($q) {
                    $q->where('type', 'laptop')
                      ->whereHas('parameter', function ($subQuery) {
                          $subQuery->where('slug_value', 'laptop-moi');
                      });
                })
                ->whereNotExists(function ($sub) use ($targetDealers) {
                    $sub->select(DB::raw(1))
                        ->from('crawl_products')
                        ->whereRaw('crawl_products.config_id = configs.id')
                        ->whereIn('crawl_products.domain', $targetDealers);
                });
        }

        $configs = $query->orderByRaw('CASE WHEN COALESCE(sl_inventory, 0) > 0 THEN 0 ELSE 1 END ASC')
            ->orderBy('sl_inventory', 'desc')
            ->orderBy('id', 'desc')
            ->take($limit)
            ->get();

        if ($configs->isEmpty()) {
            $this->info("✅ Không còn mã nào cần cào bù cho nhóm đại lý mới.");
            return 0;
        }

        return $this->crawlConfigsBatch($configs, $targetDealers, $noSkip, false);
    }

    /**
     * Thực thi cào danh sách Config dùng chung cho NEW và BACKFILL
     */
    private function crawlConfigsBatch($configs, array $allowedDealers, $noSkip, $markCrawlStatusDone)
    {
        $now = Carbon::now($this->timezone);

        foreach ($configs as $config) {
            $this->info("==========================================");
            $this->info("🔍 Đang xử lý Mã SP: {$config->masanpham} (Config ID: {$config->id} | Kho TH: " . ((int) $config->sl_inventory) . ")");

            $masanphamRaw = trim($config->masanpham);
            $masanphamEncoded = urlencode($masanphamRaw);
            $config->load(['color.product.promotion', 'color.product.gift']);
            $thPricing = CrawlLaptopFilter::calculateThanhHuongPrice($config);
            $basePrice = (int) $thPricing['effective'];
            $scrapedItems = [];

            $searchTargets = $this->buildSearchTargets($masanphamEncoded);

            foreach ($searchTargets as $domain => $url) {
                if (!empty($allowedDealers) && !in_array($domain, $allowedDealers, true)) {
                    continue;
                }

                if ($this->isDomainTemporarilySkipped($domain, $noSkip)) {
                    $this->line("   -> [CB-Skip] Bỏ qua tạm thời {$domain} (đang lỗi/chặn bot).");
                    continue;
                }

                $this->line("   -> Đang quét: {$domain}...");

                $res = $this->httpGet($url);

                if ($res['blocked']) {
                    $this->warn("      [!] {$domain} đang bật chống bot/Cloudflare (HTTP {$res['status']}). Bỏ qua.");
                    $this->recordDomainResult($domain, false, 'cf_block_' . $res['status']);
                    $this->writeCrawlErrorLog($masanphamRaw, $domain, "Cloudflare/Bot block HTTP {$res['status']}", $url);
                    continue;
                }

                if (!$res['ok']) {
                    $errMsg = $res['error'] ?: ("HTTP " . $res['status']);
                    $this->error("      [X] Lỗi truy cập: {$errMsg}");
                    $this->recordDomainResult($domain, false, $errMsg);
                    $this->writeCrawlErrorLog($masanphamRaw, $domain, $errMsg, $url);
                    continue;
                }

                $this->recordDomainResult($domain, true);
                $items = $this->parseSearchHtml($domain, $res['body'], $masanphamRaw);

                if (count($items) > 0) {
                    $items = array_slice($items, 0, 2);
                    $this->info("      [V] Tìm thấy " . count($items) . " link khớp mã. Đang kiểm tra giá & chi nhánh...");

                    foreach ($items as &$item) {
                        $detail = $this->fetchAndParseDetail($domain, $item['link'], $masanphamRaw);
                        if (!empty($detail['name'])) {
                            $item['name'] = $detail['name'];
                        }
                        if ($detail['price'] > 0) {
                            $item['price'] = $detail['price'];
                        }
                        $item['note'] = $detail['note'];
                        $this->line("         • Giá: " . ($item['price'] > 0 ? number_format($item['price']) . 'đ' : 'Liên hệ') . " | " . ($item['note'] ?: 'Chưa rõ tồn kho'));
                        usleep(350000);
                    }
                    unset($item);

                    $scrapedItems = array_merge($scrapedItems, $items);
                } else {
                    $this->line("      [-] Không thấy sản phẩm khớp mã {$masanphamRaw}.");
                }

                usleep(rand(450000, 1000000));
            }

            $countUpdated = 0;
            $countInserted = 0;
            $countIgnored = 0;

            foreach ($scrapedItems as $item) {
                $crawledPrice = (int) ($item['price'] ?? 0);
                $cleanLink = $this->normalizeProductLink($item['domain'], $item['link']);

                if ($cleanLink === '') {
                    continue;
                }

                if ($basePrice > 0 && $crawledPrice > 0) {
                    if ($crawledPrice < 5000000) {
                        $this->warn("      [!] Bỏ qua: {$item['domain']} giá quá thấp ({$crawledPrice}đ - dễ là phụ kiện)");
                        $countIgnored++;
                        continue;
                    }
                    $priceDifference = abs($crawledPrice - $basePrice);
                    if ($priceDifference > 15000000) {
                        $this->warn("      [!] Bỏ qua: {$item['domain']} chênh lệch giá quá 15 triệu ({$crawledPrice} vs {$basePrice})");
                        $countIgnored++;
                        continue;
                    }
                }

                $existing = DB::table('crawl_products')->where('link', $cleanLink)->first();

                if ($existing) {
                    $historyJson = $this->buildUpdatedPriceHistory($existing, $crawledPrice, $now);
                    $updateData = [
                        'config_id'    => $config->id,
                        'masanpham'    => $config->masanpham,
                        'name'         => $item['name'],
                        'domain'       => $item['domain'],
                        'crawl_status' => 1,
                        'updated_at'   => $now,
                    ];
                    if ($crawledPrice > 0) {
                        $updateData['price'] = $crawledPrice;
                    }
                    if (!empty($item['note'])) {
                        $updateData['note'] = $item['note'];
                    }
                    if ($historyJson !== null) {
                        $updateData['old_price'] = $historyJson;
                    }

                    DB::table('crawl_products')->where('id', $existing->id)->update($updateData);
                    $countUpdated++;
                } else {
                    $initHistory = $crawledPrice > 0
                        ? json_encode([['price' => $crawledPrice, 'date' => $now->format('Y-m-d H:i:s')]], JSON_UNESCAPED_UNICODE)
                        : null;

                    DB::table('crawl_products')->insert([
                        'config_id'    => $config->id,
                        'masanpham'    => $config->masanpham,
                        'name'         => $item['name'],
                        'price'        => $crawledPrice,
                        'old_price'    => $initHistory,
                        'link'         => $cleanLink,
                        'domain'       => $item['domain'],
                        'note'         => $item['note'] ?? '',
                        'crawl_status' => 1,
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ]);
                    $countInserted++;
                }
            }

            $this->info("✅ Xử lý xong {$masanphamRaw}: Thêm mới {$countInserted} | Cập nhật {$countUpdated} | Bỏ qua: {$countIgnored}");

            if ($markCrawlStatusDone) {
                $config->update(['crawl_status' => 1]);
            }
        }

        $this->info("🎉 Hoàn tất chu trình cào.");
        return 0;
    }

    /**
     * CHẾ ĐỘ 2: Làm mới giá, tình trạng & chi nhánh còn hàng cho các link đã có trong crawl_products
     * Ưu tiên các link thuộc sản phẩm đang CÒN TỒN KHO Thanh Hương trước!
     */
    private function runRefreshMode($skuFilter, array $allowedDealers, $limit, $noSkip = false)
    {
        $now = Carbon::now($this->timezone);
        $today = Carbon::today($this->timezone);

        $this->info("🔄 Bắt đầu làm mới Giá & Chi nhánh còn hàng (Limit: {$limit})...");

        $query = DB::table('crawl_products')
            ->leftJoin('configs', 'crawl_products.config_id', '=', 'configs.id')
            ->select('crawl_products.*', DB::raw('COALESCE(configs.sl_inventory, 0) as th_inventory'))
            ->whereNotNull('crawl_products.link')
            ->where('crawl_products.link', '!=', '');

        if ($skuFilter !== '') {
            $query->where('crawl_products.masanpham', $skuFilter);
        } else {
            $query->whereDate('crawl_products.updated_at', '<', $today);
        }

        if (!empty($allowedDealers)) {
            $query->whereIn('crawl_products.domain', $allowedDealers);
        }

        $items = $query->orderByRaw('CASE WHEN COALESCE(configs.sl_inventory, 0) > 0 THEN 0 ELSE 1 END ASC')
            ->orderBy('crawl_products.updated_at', 'asc')
            ->limit($limit)
            ->get();

        if ($items->isEmpty()) {
            $this->info("✅ Không còn link nào cần làm mới hôm nay.");
            return 0;
        }

        foreach ($items as $item) {
            if ($this->isDomainTemporarilySkipped($item->domain, $noSkip)) {
                $this->line("   -> [CB-Skip] Bỏ qua tạm {$item->domain}");
                continue;
            }
            $this->line("   -> [{$item->domain}] {$item->masanpham} (Kho TH: {$item->th_inventory}) | {$item->link}");
            $detail = $this->fetchAndParseDetail($item->domain, $item->link, $item->masanpham);

            $updateData = ['updated_at' => $now];
            if (!empty($detail['name'])) {
                $updateData['name'] = $detail['name'];
            }
            if ($detail['price'] > 0) {
                $updateData['price'] = $detail['price'];
                $historyJson = $this->buildUpdatedPriceHistory($item, $detail['price'], $now);
                if ($historyJson !== null) {
                    $updateData['old_price'] = $historyJson;
                }
            }
            if (!empty($detail['note'])) {
                $updateData['note'] = $detail['note'];
            }

            DB::table('crawl_products')->where('id', $item->id)->update($updateData);
            $this->info("      [V] Giá: " . ($detail['price'] > 0 ? number_format($detail['price']) . 'đ' : 'Giữ nguyên') . " | " . ($detail['note'] ?: 'Chưa rõ'));

            usleep(rand(450000, 1000000));
        }

        $this->info("🎉 Hoàn tất làm mới!");
        return 0;
    }

    /**
     * Danh sách URL tìm kiếm của toàn bộ đại lý (7 cũ + 7 mới)
     */
    private function buildSearchTargets($masanphamEncoded)
    {
        return [
            // 7 đại lý hiện có
            'mega.com.vn'       => "https://mega.com.vn/search?keyword={$masanphamEncoded}&post_type=product",
            'thegioididong.com' => "https://www.thegioididong.com/tim-kiem?key={$masanphamEncoded}",
            'fptshop.com.vn'    => "https://fptshop.com.vn/tim-kiem?tab=kham-pha&s={$masanphamEncoded}&sort=noi-bat&categories=may-tinh-xach-tay",
            'anphatpc.com.vn'   => "https://www.anphatpc.com.vn/tim?scat_id=&q={$masanphamEncoded}",
            'phucanh.vn'        => "https://www.phucanh.vn/tim?q={$masanphamEncoded}",
            'laptopworld.vn'    => "https://laptopworld.vn/tim?q={$masanphamEncoded}",
            'ankhang.vn'        => "https://www.ankhang.vn/tim?q={$masanphamEncoded}",
            // 7 đại lý mới
            'laptop88.vn'       => "https://laptop88.vn/tim?q={$masanphamEncoded}",
            'ttcenter.com.vn'   => "https://ttcenter.com.vn/san-pham?ten={$masanphamEncoded}",
            'laptop365.vn'      => "https://laptop365.vn/?rewrite=san-pham&page=tim-kiem&keyword={$masanphamEncoded}",
            'thinkpro.vn'       => "https://thinkpro.vn/tim-kiem?q={$masanphamEncoded}",
            'gearvn.com'        => "https://gearvn.com/search?type=product&q={$masanphamEncoded}",
            'hacom.vn'          => "https://hacom.vn/tim?q={$masanphamEncoded}",
            'phanquang.com.vn'  => "https://phanquang.com.vn/?s={$masanphamEncoded}&post_type=product",
        ];
    }

    /**
     * HTTP GET chuẩn hóa: xử lý SSL (fix lỗi cURL 60 của anphatpc.com.vn), nhận diện Cloudflare challenge
     */
    private function httpGet($url, array $extraHeaders = [], $timeout = 15)
    {
        $headers = array_merge([
            'User-Agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
            'Accept'          => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
            'Accept-Language' => 'vi-VN,vi;q=0.9,en-US;q=0.8,en;q=0.7',
        ], $extraHeaders);

        try {
            $response = Http::withoutVerifying()
                ->withHeaders($headers)
                ->timeout($timeout)
                ->get($url);

            $status = $response->status();
            $body = (string) $response->body();

            $isBlocked = ($status === 403 || $status === 503) && (
                stripos($body, 'cf-browser-verification') !== false ||
                stripos($body, 'challenge-platform') !== false ||
                stripos($body, 'Just a moment') !== false ||
                stripos($body, 'Đang kiểm tra kết nối') !== false
            );

            return [
                'ok'      => $response->successful() && !$isBlocked,
                'status'  => $status,
                'body'    => $body,
                'blocked' => $isBlocked,
                'error'   => null,
            ];
        } catch (\Exception $e) {
            return [
                'ok'      => false,
                'status'  => 0,
                'body'    => '',
                'blocked' => false,
                'error'   => $e->getMessage(),
            ];
        }
    }

    /**
     * Ghi log lỗi tương thích hoàn toàn với Laravel 7 (không dùng Log::build của Laravel 8+)
     */
    private function writeCrawlErrorLog($sku, $domain, $errorMsg, $url)
    {
        $line = sprintf(
            "[%s] MÃ SP: [%s] | DOMAIN: [%s] | LỖI: %s | URL: %s\n",
            Carbon::now($this->timezone)->format('Y-m-d H:i:s'),
            $sku,
            $domain,
            $errorMsg,
            $url
        );
        @file_put_contents(storage_path('logs/crawl_error.log'), $line, FILE_APPEND | LOCK_EX);
    }

    /**
     * Chuẩn hóa lịch sử biến động giá JSON (old_price)
     */
    private function buildUpdatedPriceHistory($existing, $newPrice, Carbon $now)
    {
        $history = [];
        if (!empty($existing->old_price)) {
            $decoded = is_string($existing->old_price) ? json_decode($existing->old_price, true) : $existing->old_price;
            if (is_array($decoded)) {
                $history = $decoded;
            }
        }

        if (empty($history) && (int) $existing->price > 0) {
            $history[] = [
                'price' => (int) $existing->price,
                'date'  => Carbon::parse($existing->created_at ?? $existing->updated_at ?? $now)->timezone($this->timezone)->format('Y-m-d H:i:s'),
            ];
        }

        if ($newPrice > 0 && (int) $existing->price !== (int) $newPrice) {
            $history[] = [
                'price' => (int) $newPrice,
                'date'  => $now->format('Y-m-d H:i:s'),
            ];
        }

        return !empty($history) ? json_encode($history, JSON_UNESCAPED_UNICODE) : null;
    }

    /**
     * Giữ lại skuId với ThinkPro vì mỗi cấu hình/SKU nằm ở query ?skuId=...
     */
    private function normalizeProductLink($domain, $link)
    {
        $link = trim((string) $link);
        if ($link === '') {
            return '';
        }
        if ($domain === 'thinkpro.vn' && preg_match('/^([^?]+)\?.*?(skuId=\d+)/i', $link, $m)) {
            return $m[1] . '?' . $m[2];
        }
        return explode('?', $link)[0];
    }

    private function isMatchCode($name, $code)
    {
        if (empty($code)) {
            return false;
        }
        $code = trim(str_ireplace('(Intel)', '', (string) $code));
        $cleanCode = strtolower(preg_replace('/[^a-z0-9]/i', '', $code));
        if (strlen($cleanCode) < 5) {
            return false;
        }
        // Ưu tiên khớp chuẩn ranh giới ký tự trên chuỗi gốc để tránh 123456 khớp nhầm 1234567
        $escapedParts = array_map(function ($p) {
            return preg_quote($p, '/');
        }, preg_split('/[^a-z0-9]+/i', $code, -1, PREG_SPLIT_NO_EMPTY));

        if (!empty($escapedParts)) {
            $pattern = '/(?<![a-z0-9])' . implode('[\s\-_\.\/]*', $escapedParts) . '(?![a-z0-9])/i';
            if (preg_match($pattern, (string) $name)) {
                return true;
            }
        }

        $cleanName = strtolower(preg_replace('/[^a-z0-9]/i', '', (string) $name));
        return strpos($cleanName, $cleanCode) !== false;
    }

    private function loadXPath($html)
    {
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        // Đảm bảo luôn decode UTF-8 chính xác (khắc phục mojibake ở laptopworld.vn)
        $cleanHtml = preg_replace('/<meta[^>]+charset=[^>]+>/i', '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">', (string) $html, 1);
        if (stripos($cleanHtml, 'charset=utf-8') === false) {
            $cleanHtml = '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">' . $cleanHtml;
        }
        @$dom->loadHTML($cleanHtml);
        libxml_clear_errors();
        return new DOMXPath($dom);
    }

    // =========================================================================
    // PHẦN A: BÓC TÁCH TRANG TÌM KIẾM (SEARCH PARSER CHO TẤT CẢ ĐẠI LÝ)
    // =========================================================================
    private function parseSearchHtml($domain, $html, $checkCode)
    {
        $results = [];
        $seenLinks = [];
        $xpath = $this->loadXPath($html);

        $pushItem = function ($name, $price, $link) use (&$results, &$seenLinks, $domain, $checkCode) {
            $name = $this->cleanText($name);
            $link = trim((string) $link);
            if ($name === '' || $link === '') {
                return;
            }
            // Chỉ lấy Laptop Mới có thương hiệu trong slug & loại sạch phụ kiện / máy cũ
            $eval = CrawlLaptopFilter::evaluateNewLaptopUrl($domain, $link);
            if (!$eval['ok'] || !CrawlLaptopFilter::isNewLaptopTitle($name)) {
                return;
            }
            if (!$this->isMatchCode($name, $checkCode) && !$this->isMatchCode($link, $checkCode)) {
                return;
            }
            $norm = $this->normalizeProductLink($domain, $link);
            if (isset($seenLinks[$norm])) {
                return;
            }
            $seenLinks[$norm] = true;
            $results[] = [
                'name'   => $name,
                'price'  => (int) $price,
                'link'   => $norm,
                'domain' => $domain,
                'note'   => '',
            ];
        };

        if ($domain === 'mega.com.vn') {
            $nodes = $xpath->query("//div[contains(@class, 'product-item')]");
            if ($nodes) {
                foreach ($nodes as $node) {
                    $nameNode = $xpath->query(".//div[contains(@class, 'product-title')]//a", $node)->item(0);
                    $priceNode = $xpath->query(".//div[contains(@class, 'box-price')]//ins", $node)->item(0);
                    if (!$priceNode) {
                        $priceNode = $xpath->query(".//div[contains(@class, 'box-price')]", $node)->item(0);
                    }
                    if ($nameNode) {
                        $pushItem(
                            $nameNode->nodeValue,
                            $this->extractPrice($priceNode ? $priceNode->nodeValue : ''),
                            $this->makeAbsoluteUrl('https://mega.com.vn', $nameNode->getAttribute('href'))
                        );
                    }
                }
            }
        } elseif ($domain === 'thegioididong.com') {
            // 1. Legacy HTML fallback (nếu trang SSR trả listsearch/listproduct)
            $nodes = $xpath->query("//ul[contains(@class, 'listsearch') or contains(@class, 'listproduct')]//li[contains(@class, 'item')]");
            if ($nodes && $nodes->length > 0) {
                foreach ($nodes as $node) {
                    $aNode = $xpath->query(".//a[contains(@class, 'main-contain') or contains(@href, '/laptop/')]", $node)->item(0);
                    $nameNode = $xpath->query(".//h3 | .//p[contains(@class, 'product-title')]", $node)->item(0);
                    $priceNode = $xpath->query(".//strong[contains(@class, 'price')]", $node)->item(0);
                    if ($aNode) {
                        $pushItem(
                            $nameNode ? $nameNode->nodeValue : $aNode->nodeValue,
                            $this->extractPrice($priceNode ? $priceNode->nodeValue : ''),
                            $this->makeAbsoluteUrl('https://www.thegioididong.com', $aNode->getAttribute('href'))
                        );
                    }
                }
            }
            // 2. Fallback Next.js SSR links (/laptop/...)
            if (empty($results)) {
                $links = $xpath->query("//a[contains(@href, '/laptop/')]");
                if ($links) {
                    foreach ($links as $a) {
                        $pushItem(
                            $a->nodeValue ?: $a->getAttribute('title'),
                            0,
                            $this->makeAbsoluteUrl('https://www.thegioididong.com', $a->getAttribute('href'))
                        );
                    }
                }
            }
        } elseif ($domain === 'fptshop.com.vn') {
            $nodes = $xpath->query("//div[contains(@class, 'bg-white') and contains(@class, 'group')]");
            if ($nodes) {
                foreach ($nodes as $node) {
                    $aNode = $xpath->query(".//a[contains(@href, '/may-tinh-xach-tay/')]", $node)->item(0);
                    $nameNode = $xpath->query(".//h3", $node)->item(0);
                    $priceNode = $xpath->query(".//p[contains(@class, 'b1-semibold')]", $node)->item(0);
                    if ($aNode && $nameNode) {
                        $pushItem(
                            $nameNode->nodeValue,
                            $this->extractPrice($priceNode ? $priceNode->nodeValue : ''),
                            $this->makeAbsoluteUrl('https://fptshop.com.vn', $aNode->getAttribute('href'))
                        );
                    }
                }
            }
        } elseif ($domain === 'anphatpc.com.vn') {
            $nodes = $xpath->query("//div[contains(@class, 'p-list-container')]//div[contains(@class, 'p-item')]");
            if ($nodes) {
                foreach ($nodes as $node) {
                    $aNode = $xpath->query(".//a[contains(@class, 'p-name')]", $node)->item(0);
                    $priceNode = $xpath->query(".//span[contains(@class, 'p-price')]", $node)->item(0);
                    if ($aNode) {
                        $pushItem(
                            $aNode->nodeValue,
                            $this->extractPrice($priceNode ? $priceNode->nodeValue : ''),
                            $this->makeAbsoluteUrl('https://www.anphatpc.com.vn', $aNode->getAttribute('href'))
                        );
                    }
                }
            }
        } elseif ($domain === 'phucanh.vn') {
            $nodes = $xpath->query("//ul[contains(@class, 'product-list')]//li[contains(@class, 'p-item-group')]");
            if ($nodes) {
                foreach ($nodes as $node) {
                    $nameNode = $xpath->query(".//h3[contains(@class, 'p-name')]", $node)->item(0);
                    $aNode = $nameNode ? $nameNode->parentNode : $xpath->query(".//a[contains(@class, 'p-name')]", $node)->item(0);
                    // Tránh lấy nhầm nhãn "Giá VNPAY" — ưu tiên p-price không chứa VNPAY
                    $priceNode = $xpath->query(".//span[contains(@class, 'p-price2') and not(contains(., 'VNPAY')) and not(contains(@style, 'display: none'))]", $node)->item(0);
                    if (!$priceNode) {
                        $priceNode = $xpath->query(".//span[contains(@class, 'p-price') and not(contains(., 'VNPAY'))]", $node)->item(0);
                    }
                    if ($aNode && $nameNode) {
                        $pushItem(
                            $nameNode->nodeValue,
                            $this->extractPrice($priceNode ? $priceNode->nodeValue : ''),
                            $this->makeAbsoluteUrl('https://www.phucanh.vn', $aNode->getAttribute('href'))
                        );
                    }
                }
            }
        } elseif ($domain === 'laptopworld.vn') {
            $nodes = $xpath->query("//div[contains(@class, 'product-list')]//div[contains(@class, 'p-item')]");
            if ($nodes) {
                foreach ($nodes as $node) {
                    $aNode = $xpath->query(".//a[contains(@class, 'p-name')]", $node)->item(0);
                    $priceNode = $xpath->query(".//span[contains(@class, 'p-price')]//span[@class='price-border']", $node)->item(0);
                    if (!$priceNode) {
                        $priceNode = $xpath->query(".//span[contains(@class, 'p-price')]", $node)->item(0);
                    }
                    if ($aNode) {
                        $pushItem(
                            $aNode->nodeValue,
                            $this->extractPrice($priceNode ? $priceNode->nodeValue : ''),
                            $this->makeAbsoluteUrl('https://laptopworld.vn', $aNode->getAttribute('href'))
                        );
                    }
                }
            }
        } elseif ($domain === 'ankhang.vn') {
            $nodes = $xpath->query("//ul[not(@id='js-history-holder')]//li[contains(@class, 'p-item-2021')]");
            if ($nodes) {
                foreach ($nodes as $node) {
                    $aNode = $xpath->query(".//a[contains(@class, 'p-name')]", $node)->item(0);
                    $priceNode = $xpath->query(".//span[@class='p-price']", $node)->item(0);
                    if ($aNode) {
                        $pushItem(
                            $aNode->nodeValue,
                            $this->extractPrice($priceNode ? $priceNode->nodeValue : ''),
                            $this->makeAbsoluteUrl('https://www.ankhang.vn', $aNode->getAttribute('href'))
                        );
                    }
                }
            }
        } elseif ($domain === 'laptop88.vn') {
            $nodes = $xpath->query("//div[contains(@class, 'product-item')]");
            if ($nodes) {
                foreach ($nodes as $node) {
                    $aNode = $xpath->query(".//div[contains(@class, 'product-title')]//a", $node)->item(0);
                    if (!$aNode) {
                        $aNode = $xpath->query(".//a[@href]", $node)->item(0);
                    }
                    $priceNode = $xpath->query(".//*[contains(@class, 'price-new') or contains(@class, 'p-price') or contains(@class, 'product-price')]//*[not(self::del)]", $node)->item(0);
                    if ($aNode) {
                        $pushItem(
                            $aNode->nodeValue,
                            $this->extractPrice($priceNode ? $priceNode->nodeValue : ''),
                            $this->makeAbsoluteUrl('https://laptop88.vn', $aNode->getAttribute('href'))
                        );
                    }
                }
            }
        } elseif ($domain === 'ttcenter.com.vn') {
            $nodes = $xpath->query("//div[contains(concat(' ', normalize-space(@class), ' '), ' product ')]");
            if ($nodes) {
                foreach ($nodes as $node) {
                    $cardText = $this->cleanText($node->nodeValue);
                    if (strpos($cardText, 'đ') === false) {
                        continue;
                    }
                    $aNode = $xpath->query(".//a[@href][1]", $node)->item(0);
                    if (!$aNode) {
                        continue;
                    }
                    $href = trim($aNode->getAttribute('href'));
                    if ($href === '' || strpos($href, 'javascript:') === 0 || strpos($href, '?') !== false) {
                        continue;
                    }
                    $titleNode = $xpath->query(".//h3 | .//h4 | .//*[contains(@class,'name') or contains(@class,'title')]", $node)->item(0);
                    $name = $titleNode ? $titleNode->nodeValue : $aNode->nodeValue;
                    $pushItem(
                        $name,
                        0,
                        $this->makeAbsoluteUrl('https://ttcenter.com.vn', $href)
                    );
                }
            }
        } elseif ($domain === 'laptop365.vn') {
            $nodes = $xpath->query("//div[contains(@class, 'item')]//a[contains(@href, '.htm')]");
            if ($nodes) {
                foreach ($nodes as $aNode) {
                    $href = trim($aNode->getAttribute('href'));
                    if (preg_match('/^\/?(laptop-[a-z0-9\-]+|lien-he|tin-tuc|san-pham)\.htm$/i', $href)) {
                        continue;
                    }
                    $pushItem(
                        $aNode->nodeValue,
                        0,
                        $this->makeAbsoluteUrl('https://laptop365.vn', $href)
                    );
                }
            }
        } elseif ($domain === 'thinkpro.vn') {
            $nodes = $xpath->query("//a[contains(@href, '/laptop/')]");
            if ($nodes) {
                foreach ($nodes as $aNode) {
                    $href = trim($aNode->getAttribute('href'));
                    $pushItem(
                        $aNode->nodeValue ?: $href,
                        0,
                        $this->makeAbsoluteUrl('https://thinkpro.vn', $href)
                    );
                }
            }
        } elseif ($domain === 'gearvn.com') {
            $nodes = $xpath->query("//a[contains(@href, '/products/')]");
            if ($nodes) {
                foreach ($nodes as $aNode) {
                    $href = trim($aNode->getAttribute('href'));
                    $name = $this->cleanText($aNode->nodeValue ?: $aNode->getAttribute('title'));
                    $pushItem(
                        $name ?: $href,
                        0,
                        $this->makeAbsoluteUrl('https://gearvn.com', $href)
                    );
                }
            }
        } elseif ($domain === 'hacom.vn') {
            // Cấu trúc HuraSoft chuẩn của HACOM (khi IP không bị Cloudflare challenge)
            $nodes = $xpath->query("//div[contains(@class, 'p-component') or contains(@class, 'p-item')]");
            if ($nodes) {
                foreach ($nodes as $node) {
                    $aNode = $xpath->query(".//h3[contains(@class, 'p-name')]//a | .//a[contains(@class, 'p-name')]", $node)->item(0);
                    $priceNode = $xpath->query(".//*[contains(@class, 'p-price')]", $node)->item(0);
                    if ($aNode) {
                        $pushItem(
                            $aNode->nodeValue,
                            $this->extractPrice($priceNode ? $priceNode->nodeValue : ''),
                            $this->makeAbsoluteUrl('https://hacom.vn', $aNode->getAttribute('href'))
                        );
                    }
                }
            }
        } elseif ($domain === 'phanquang.com.vn') {
            $nodes = $xpath->query("//div[contains(@class, 'product')]//a[@href] | //li[contains(@class, 'product')]//a[@href]");
            if ($nodes) {
                foreach ($nodes as $aNode) {
                    $pushItem(
                        $aNode->nodeValue,
                        0,
                        $this->makeAbsoluteUrl('https://phanquang.com.vn', $aNode->getAttribute('href'))
                    );
                }
            }
        }

        return $results;
    }

    // =========================================================================
    // PHẦN B: BÓC TÁCH TRANG CHI TIẾT (GIÁ THỰC TẾ + TỒN KHO + CHI NHÁNH)
    // =========================================================================
    private function fetchAndParseDetail($domain, $url, $checkCode = '')
    {
        $result = ['name' => '', 'price' => 0, 'note' => '', 'in_stock' => null, 'branches' => []];

        $res = $this->httpGet($url);
        if (!$res['ok']) {
            if ($res['blocked']) {
                $result['note'] = 'Web chặn bot (HTTP ' . $res['status'] . ')';
            }
            return $result;
        }

        $html = $res['body'];
        $xpath = $this->loadXPath($html);

        if ($domain === 'mega.com.vn') {
            $nameNode = $xpath->query("//*[contains(@class, 'bk-product-name')] | //h1")->item(0);
            if ($nameNode) {
                $result['name'] = $this->cleanText($nameNode->nodeValue);
            }
            $priceNode = $xpath->query("//*[contains(@class, 'bk-product-price')]")->item(0);
            $priceText = $priceNode ? $this->cleanText($priceNode->nodeValue) : '';
            $result['price'] = $this->extractPrice($priceText);

            $hasBuy = $xpath->query("//*[contains(@class,'buy-now') or contains(@class,'btn-buy') or contains(., 'Mua ngay')]")->length > 0;
            $outText = (stripos($html, 'Hết hàng') !== false && stripos($priceText, 'liên hệ') !== false);

            if ($result['price'] > 0 && stripos($priceText, 'liên hệ') === false && !$outText && $hasBuy) {
                $result['in_stock'] = true;
                $result['branches'] = ['130 Hàm Nghi (Đà Nẵng)'];
            } else {
                $result['in_stock'] = false;
            }
        } elseif ($domain === 'thegioididong.com') {
            // Đọc JSON-LD @type: Product (chuẩn nhất trên Next.js App Router mới của TGDD)
            $ld = $this->extractJsonLdProduct($html);
            if ($ld) {
                $result['name'] = $this->cleanText($ld['name'] ?? '');
                $result['price'] = (int) ($ld['price'] ?? 0);
                if ($ld['availability'] !== null) {
                    $result['in_stock'] = $ld['availability'];
                }
            }
            if ($result['name'] === '') {
                $h1 = $xpath->query("//h1")->item(0);
                if ($h1) {
                    $result['name'] = $this->cleanText($h1->nodeValue);
                }
            }
            if ($result['price'] <= 0) {
                $pNodes = $xpath->query("//p[contains(@class,'box-price-present')] | //div[contains(@class,'box_servicepack')]//b");
                $prices = [];
                if ($pNodes) {
                    foreach ($pNodes as $pn) {
                        $v = $this->extractPrice($pn->nodeValue);
                        if ($v >= 5000000) {
                            $prices[] = $v;
                        }
                    }
                }
                if (!empty($prices)) {
                    $result['price'] = min($prices);
                }
            }
            if ($xpath->query("//strong[contains(@class,'productstatus') and (contains(.,'Hết hàng') or contains(.,'Ngừng kinh doanh'))]")->length > 0) {
                $result['in_stock'] = false;
            }
        } elseif ($domain === 'fptshop.com.vn') {
            $h1 = $xpath->query("//h1")->item(0);
            if ($h1) {
                $result['name'] = $this->cleanText($h1->nodeValue);
            }
            $ld = $this->extractJsonLdProduct($html);
            if ($ld && $ld['price'] > 0) {
                $result['price'] = $ld['price'];
            }
            if ($result['price'] <= 0) {
                $priceNode = $xpath->query("//span[contains(@class, 'text-2xl')]")->item(0);
                if ($priceNode) {
                    $result['price'] = $this->extractPrice($priceNode->nodeValue);
                }
            }
            $hasOutForm = $xpath->query("//div[@id='register-in-advance-form']")->length > 0;
            $hasBuyBtn = $xpath->query("//button[contains(., 'Mua ngay')]")->length > 0;
            if ($hasOutForm) {
                $result['in_stock'] = false;
            } elseif ($hasBuyBtn || ($ld && $ld['availability'] === true)) {
                $result['in_stock'] = true;
            } else {
                $result['in_stock'] = false;
            }
        } elseif ($domain === 'anphatpc.com.vn') {
            $h1 = $xpath->query("//h1[contains(@class, 'pro-name')] | //h1")->item(0);
            if ($h1) {
                $result['name'] = $this->cleanText($h1->nodeValue);
            }
            $priceNode = $xpath->query("//b[contains(@class, 'js-pro-total-price')]")->item(0);
            if ($priceNode) {
                $result['price'] = $this->extractPrice($priceNode->getAttribute('data-price')) ?: $this->extractPrice($priceNode->nodeValue);
            }

            // Bóc tách từng chi nhánh cụ thể từ #js-mien-bac và #js-mien-nam
            $branches = [];
            foreach (['#js-mien-bac' => "//div[@id='js-mien-bac']//a", '#js-mien-nam' => "//div[@id='js-mien-nam']//a"] as $xpq) {
                $nodes = $xpath->query($xpq);
                if ($nodes) {
                    foreach ($nodes as $a) {
                        $bName = $this->cleanBranchName($a->nodeValue);
                        if ($bName !== '') {
                            $branches[] = $bName;
                        }
                    }
                }
            }
            $branches = array_values(array_unique($branches));

            if (!empty($branches)) {
                $result['in_stock'] = true;
                $result['branches'] = $branches;
            } else {
                $outStock = $xpath->query("//div[@id='js-out-stock']")->item(0);
                if ($outStock && strpos((string) $outStock->getAttribute('style'), 'display: none') === false) {
                    $result['in_stock'] = false;
                } else {
                    $result['in_stock'] = false;
                }
            }
        } elseif ($domain === 'phucanh.vn') {
            $h1 = $xpath->query("//h1")->item(0);
            if ($h1) {
                $result['name'] = $this->cleanText($h1->nodeValue);
            }
            $priceNode = $xpath->query("//p[contains(@class, 'sale-price')] | //span[contains(@class, 'detail-product-best-price')]")->item(0);
            if ($priceNode) {
                $result['price'] = $this->extractPrice($priceNode->nodeValue);
            }

            // Gọi API tồn kho showroom thực tế của Phúc Anh: /upload/stockpa.php?function=getFeed&skupro={sku}
            $branches = [];
            if (preg_match('/id=["\']skupro["\'][^>]*data-sku=["\']([^"\']+)["\']|data-sku=["\']([^"\']+)["\'][^>]*id=["\']skupro["\']/i', $html, $sm)) {
                $skuPro = trim($sm[1] ?: $sm[2]);
                if ($skuPro !== '') {
                    $stockRes = $this->httpGet("https://www.phucanh.vn/upload/stockpa.php?function=getFeed&skupro=" . urlencode($skuPro), ['Accept' => 'application/json'], 10);
                    if ($stockRes['ok']) {
                        $stockData = json_decode($stockRes['body'], true);
                        if (is_array($stockData)) {
                            foreach ($stockData as $st) {
                                if (!empty($st['tencuahang'])) {
                                    $bName = $this->cleanBranchName(strip_tags($st['tencuahang']));
                                    if ($bName !== '') {
                                        $branches[] = $bName;
                                    }
                                }
                            }
                        }
                    }
                }
            }
            $branches = array_values(array_unique($branches));

            $isTuVan = $xpath->query("//a[contains(@class, 'tuvanngay')]")->length > 0;
            $hasBuyBtn = $xpath->query("//a[contains(@onclick, 'addProductToCart') or contains(span, 'Mua ngay')]")->length > 0;

            if (!empty($branches)) {
                $result['in_stock'] = true;
                $result['branches'] = $branches;
            } elseif ($isTuVan) {
                $result['in_stock'] = false;
            } elseif ($hasBuyBtn) {
                $result['in_stock'] = true;
            } else {
                $result['in_stock'] = false;
            }
        } elseif ($domain === 'laptopworld.vn') {
            $h1 = $xpath->query("//h1")->item(0);
            if ($h1) {
                $result['name'] = $this->cleanText($h1->nodeValue);
            }
            $prices = [];
            $giaGioVang = $xpath->query("//*[contains(@class, 'price_giovang')]")->item(0);
            if ($giaGioVang) {
                $prices[] = $this->extractPrice($giaGioVang->getAttribute('data-price') ?: $giaGioVang->nodeValue);
            }
            $giaKMNodes = $xpath->query("//div[contains(@class, 'price-khuyemai')]//div[contains(@class, 'content')]//b | //div[contains(@class, 'price-khuyemai')]//b");
            if ($giaKMNodes) {
                foreach ($giaKMNodes as $gn) {
                    $v = $this->extractPrice($gn->getAttribute('data-price') ?: $gn->nodeValue);
                    if ($v >= 5000000) {
                        $prices[] = $v;
                    }
                }
            }
            $validPrices = array_filter($prices, function ($p) {
                return $p >= 5000000;
            });
            if (!empty($validPrices)) {
                $result['price'] = min($validPrices);
            }

            $statusText = '';
            $statusNode = $xpath->query("//span[@class='product-info']/b[contains(@class, 'red')] | //span[@class='product-info']")->item(0);
            if ($statusNode) {
                $statusText = $this->cleanText($statusNode->nodeValue);
            }
            $hasBuyBtn = $xpath->query("//div[@id='button_buy'] | //a[contains(@class,'buy-now')]")->length > 0;

            if (stripos($statusText, 'hết hàng') !== false || stripos($statusText, 'liên hệ') !== false || stripos($statusText, 'ngừng') !== false) {
                $result['in_stock'] = false;
            } elseif (stripos($statusText, 'còn hàng') !== false || $hasBuyBtn) {
                $result['in_stock'] = true;
            } else {
                $result['in_stock'] = false;
            }
        } elseif ($domain === 'ankhang.vn') {
            $h1 = $xpath->query("//h1")->item(0);
            if ($h1) {
                $result['name'] = $this->cleanText($h1->nodeValue);
            }
            $priceNode = $xpath->query("//span[contains(@class, 'pro-price')]")->item(0);
            if ($priceNode) {
                $result['price'] = $this->extractPrice($priceNode->nodeValue);
            }

            // Bắt bản đồ tên kho trực tiếp nếu trang có khai báo store_name_mapping mới
            $storeMap = $this->ankhangStoreMap;
            if (preg_match('/store_name_mapping\s*=\s*\{([^}]+)\}/s', $html, $mm)) {
                if (preg_match_all("/['\"](K\d+)['\"]\s*:\s*['\"]([^'\"]+)['\"]/u", $mm[1], $pairs, PREG_SET_ORDER)) {
                    foreach ($pairs as $pair) {
                        $storeMap[$pair[1]] = $this->cleanBranchName($pair[2]);
                    }
                }
            }

            // Gọi ERP API thực tế của An Khang: /erp/check.php?action=product-store-status&ids={product_id}
            $branches = [];
            if (preg_match('/kiemtratonkhodeail\(\s*[\'"](\d+)[\'"]/', $html, $idMatch)) {
                $pid = $idMatch[1];
                $erpRes = $this->httpGet("https://www.ankhang.vn/erp/check.php?action=product-store-status&ids={$pid}", ['Accept' => 'application/json'], 10);
                if ($erpRes['ok']) {
                    $erpData = json_decode($erpRes['body'], true);
                    $rows = isset($erpData[$pid]) && is_array($erpData[$pid]) ? $erpData[$pid] : (is_array($erpData) ? $erpData : []);
                    foreach ($rows as $st) {
                        if (!is_array($st)) {
                            continue;
                        }
                        $qty = (int) ($st['quantity'] ?? 0);
                        $codeStore = trim((string) ($st['store'] ?? ''));
                        if ($qty > 0 && $codeStore !== '') {
                            $label = isset($storeMap[$codeStore]) ? $storeMap[$codeStore] : $codeStore;
                            $branches[] = $label . " (SL: {$qty})";
                        }
                    }
                }
            }
            $branches = array_values(array_unique($branches));

            $statusNode = $xpath->query("//b[contains(., 'Tình trạng')]/following-sibling::span")->item(0);
            $statusText = $statusNode ? $this->cleanText($statusNode->nodeValue) : '';
            $hasBuyBtn = $xpath->query("//a[contains(@class, 'now_cart')]")->length > 0;

            if (!empty($branches)) {
                $result['in_stock'] = true;
                $result['branches'] = $branches;
            } elseif (stripos($statusText, 'hết hàng') !== false || stripos($statusText, 'liên hệ') !== false) {
                $result['in_stock'] = false;
            } elseif (stripos($statusText, 'có hàng') !== false || stripos($statusText, 'còn hàng') !== false || $hasBuyBtn) {
                $result['in_stock'] = true;
            } else {
                $result['in_stock'] = false;
            }
        } elseif ($domain === 'laptop88.vn') {
            $h1 = $xpath->query("//h1")->item(0);
            if ($h1) {
                $result['name'] = $this->cleanText($h1->nodeValue);
            }
            // Giá thực tế từ RSC JSON (tránh nhầm giá niêm yết gạch ngang)
            if (preg_match('/\\\\"price\\\\"\s*:\s*(\d{7,9})|"price"\s*:\s*(\d{7,9})/', $html, $pm)) {
                $result['price'] = (int) ($pm[1] ?: $pm[2]);
            }
            if ($result['price'] <= 0) {
                $pNode = $xpath->query("//*[contains(@class,'detail-price') or contains(@class,'box-price')]//*[not(self::del)]")->item(0);
                if ($pNode) {
                    $result['price'] = $this->extractPrice($pNode->nodeValue);
                }
            }

            // Bóc tách danh sách cửa hàng còn hàng trực tiếp từ Next.js streamed DOM (data-available="1" + data-erp)
            $branches = [];
            $storeNodes = $xpath->query("//div[@id='js-store-list']//div[@data-available='1']");
            if ($storeNodes) {
                foreach ($storeNodes as $sn) {
                    $bName = $this->cleanBranchName($sn->getAttribute('data-erp'));
                    if ($bName === '') {
                        $addNode = $xpath->query(".//a[contains(@class,'item-add')]", $sn)->item(0);
                        $bName = $addNode ? $this->cleanBranchName($addNode->nodeValue) : '';
                    }
                    if ($bName !== '') {
                        $branches[] = $bName;
                    }
                }
            }
            $branches = array_values(array_unique($branches));

            $rscInStock = null;
            if (preg_match('/\\\\"inStockStatus\\\\"\s*:\s*(true|false)|"inStockStatus"\s*:\s*(true|false)/i', $html, $sm)) {
                $val = strtolower($sm[1] ?: $sm[2]);
                $rscInStock = ($val === 'true');
            }

            if (!empty($branches)) {
                $result['in_stock'] = true;
                $result['branches'] = $branches;
            } elseif ($rscInStock !== null) {
                $result['in_stock'] = $rscInStock;
            } else {
                $result['in_stock'] = (stripos($html, 'Còn hàng') !== false && stripos($html, 'Hết hàng') === false);
            }
        } elseif ($domain === 'ttcenter.com.vn') {
            $h1 = $xpath->query("//h1")->item(0);
            if ($h1) {
                $result['name'] = $this->cleanText($h1->nodeValue);
            }
            // Bắt giá bán chính (tránh giá gạch ngang và giá "Khi thu cũ lên đời máy")
            $priceNodes = $xpath->query("//*[contains(@class,'price-main') or contains(@class,'price-sale') or contains(@class,'box-price') or contains(@class,'price_detail')]//*[not(self::del) and not(self::s)]");
            if ($priceNodes) {
                foreach ($priceNodes as $pn) {
                    $txt = $this->cleanText($pn->nodeValue);
                    if (stripos($txt, 'thu cũ') !== false || stripos($txt, 'trả góp') !== false) {
                        continue;
                    }
                    if (preg_match('/(\d{1,3}(?:\.\d{3}){2})\s*đ/u', $txt, $pm)) {
                        $val = $this->extractPrice($pm[1]);
                        if ($val >= 5000000) {
                            $result['price'] = $val;
                            break;
                        }
                    }
                }
            }
            if ($result['price'] <= 0 && preg_match('/(\d{1,3}(?:\.\d{3}){2})\s*đ/u', strip_tags($html), $pm)) {
                $result['price'] = $this->extractPrice($pm[1]);
            }

            // Trạng thái + Chi nhánh khu vực T&T Center
            if (preg_match('/Trạng thái\s*:?\s*([^<\n]+)/iu', $html, $sm)) {
                $st = $this->cleanText(strip_tags($sm[1]));
                if (stripos($st, 'còn hàng') !== false) {
                    $result['in_stock'] = true;
                } elseif (stripos($st, 'hết hàng') !== false || stripos($st, 'liên hệ') !== false) {
                    $result['in_stock'] = false;
                }
            }
            // Nếu có khung chi nhánh hiển thị (không nằm trong comment HTML)
            $cleanNoComment = preg_replace('/<!--.*?-->/s', '', $html);
            $xpClean = $this->loadXPath($cleanNoComment);
            $storeNodes = $xpClean->query("//div[contains(@class,'list_store_product_detail')]//li//strong");
            if ($storeNodes && $storeNodes->length > 0 && $result['in_stock'] === true) {
                $branches = [];
                foreach ($storeNodes as $sn) {
                    $b = $this->cleanBranchName($sn->nodeValue);
                    if ($b !== '') {
                        $branches[] = $b;
                    }
                }
                $result['branches'] = array_values(array_unique($branches));
            }
            if ($result['in_stock'] === true && empty($result['branches'])) {
                $locNode = $xpath->query("//*[@id='location_store']")->item(0);
                if ($locNode) {
                    $loc = $this->cleanText($locNode->nodeValue);
                    if ($loc !== '') {
                        $result['branches'] = ['Khu vực ' . $loc];
                    }
                }
            }
        } elseif ($domain === 'laptop365.vn') {
            $h1 = $xpath->query("//h1")->item(0);
            if ($h1) {
                $result['name'] = $this->cleanText($h1->nodeValue);
            }
            // Giá bán chính trên trang chi tiết Laptop365 (tránh giá trả trước & giá gạch ngang)
            $pNodes = $xpath->query("//*[contains(@class,'product-price') or contains(@class,'price-main') or contains(@class,'detail-price')]");
            if ($pNodes) {
                foreach ($pNodes as $pn) {
                    $txt = $this->cleanText($pn->nodeValue);
                    if (stripos($txt, 'trả trước') !== false) {
                        continue;
                    }
                    if (preg_match('/(\d{1,3}(?:[,\.]\d{3}){2})\s*đ/u', $txt, $pm)) {
                        $val = $this->extractPrice($pm[1]);
                        if ($val >= 5000000) {
                            $result['price'] = $val;
                            break;
                        }
                    }
                }
            }
            $stockValNode = $xpath->query("//span[contains(@class,'product-stock-value')]")->item(0);
            $stockVal = $stockValNode ? $this->cleanText($stockValNode->nodeValue) : '';
            $hasOut = (stripos($html, 'Hết hàng') !== false && stripos($html, 'Đặt mua') === false && stripos($html, 'Mua ngay') === false);
            $hasBuy = ($xpath->query("//*[contains(.,'Mua ngay') or contains(.,'Đặt hàng') or contains(@class,'btn-buy')]")->length > 0);

            if ($stockVal !== '' && stripos($stockVal, 'hết') === false) {
                $result['in_stock'] = true;
                $result['branches'] = [$stockVal];
            } elseif ($hasOut) {
                $result['in_stock'] = false;
            } elseif ($hasBuy && $result['price'] > 0) {
                $result['in_stock'] = true;
            } else {
                $result['in_stock'] = false;
            }
        } elseif ($domain === 'thinkpro.vn') {
            $ld = $this->extractJsonLdProduct($html);
            if ($ld) {
                $result['name'] = $this->cleanText($ld['name'] ?? '');
                $result['price'] = (int) ($ld['price'] ?? 0);
                if ($ld['availability'] !== null) {
                    $result['in_stock'] = $ld['availability'];
                }
            }
            if ($result['name'] === '') {
                $h1 = $xpath->query("//h1")->item(0);
                if ($h1) {
                    $result['name'] = $this->cleanText($h1->nodeValue);
                }
            }
            // Kiểm tra cảnh báo "Hết hàng" rõ ràng trên DOM (override JSON-LD nếu trang hiển thị Hết hàng)
            if ($xpath->query("//*[contains(@class,'text-error') and contains(.,'Hết hàng')]")->length > 0) {
                $result['in_stock'] = false;
            }
            // Nếu còn hàng, lấy danh sách showroom ThinkPro có trong trang
            if ($result['in_stock'] === true) {
                $branches = [];
                if (stripos($html, '53 Thái Hà') !== false) {
                    $branches[] = '53 Thái Hà, Đống Đa (HN)';
                }
                if (preg_match('/5\s*-\s*7\s*Nguyễn Huy Tưởng/iu', $html)) {
                    $branches[] = '5 - 7 Nguyễn Huy Tưởng, Gia Định (HCM)';
                }
                if (!empty($branches)) {
                    $result['branches'] = $branches;
                }
            }
        } elseif ($domain === 'gearvn.com') {
            $ld = $this->extractJsonLdProduct($html);
            if ($ld) {
                $result['name'] = $this->cleanText($ld['name'] ?? '');
                $result['price'] = (int) ($ld['price'] ?? 0);
                if ($ld['availability'] !== null) {
                    $result['in_stock'] = $ld['availability'];
                }
            }
            if ($result['name'] === '') {
                $h1 = $xpath->query("//h1")->item(0);
                if ($h1) {
                    $result['name'] = $this->cleanText($h1->nodeValue);
                }
            }
            if ($result['in_stock'] === null && preg_match('/\\\\"inStock\\\\"\s*:\s*(true|false)|"inStock"\s*:\s*(true|false)/i', $html, $sm)) {
                $result['in_stock'] = (strtolower($sm[1] ?: $sm[2]) === 'true');
            }
        } elseif ($domain === 'hacom.vn') {
            $h1 = $xpath->query("//h1")->item(0);
            if ($h1) {
                $result['name'] = $this->cleanText($h1->nodeValue);
            }
            $priceNode = $xpath->query("//*[contains(@class,'giaban') or contains(@class,'pro-price') or contains(@class,'js-pro-total-price')]")->item(0);
            if ($priceNode) {
                $result['price'] = $this->extractPrice($priceNode->getAttribute('data-price') ?: $priceNode->nodeValue);
            }
            $branches = [];
            $stNodes = $xpath->query("//*[contains(@class,'showroom-stock') or contains(@id,'showroom')]//a | //*[contains(@class,'store-available')]//li");
            if ($stNodes) {
                foreach ($stNodes as $sn) {
                    $b = $this->cleanBranchName($sn->nodeValue);
                    if ($b !== '') {
                        $branches[] = $b;
                    }
                }
            }
            if (!empty($branches)) {
                $result['in_stock'] = true;
                $result['branches'] = array_values(array_unique($branches));
            } else {
                $result['in_stock'] = ($result['price'] > 0 && stripos($html, 'Hết hàng') === false);
            }
        } elseif ($domain === 'phanquang.com.vn') {
            $h1 = $xpath->query("//h1")->item(0);
            if ($h1) {
                $result['name'] = $this->cleanText($h1->nodeValue);
            }
            $ld = $this->extractJsonLdProduct($html);
            if ($ld) {
                $result['price'] = (int) ($ld['price'] ?? 0);
                $result['in_stock'] = $ld['availability'];
            }
            if ($result['in_stock'] === true) {
                $result['branches'] = ['03 Đặng Thai Mai (Đà Nẵng)'];
            }
        }

        // Chuẩn hóa chuỗi note thống nhất: "Còn hàng | Chi nhánh: ..." hoặc "Hết hàng / Liên hệ"
        if ($result['in_stock'] === true) {
            if (!empty($result['branches'])) {
                $result['note'] = 'Còn hàng | Chi nhánh: ' . implode('; ', array_slice($result['branches'], 0, 8));
            } else {
                $result['note'] = 'Còn hàng';
            }
        } elseif ($result['in_stock'] === false) {
            $result['note'] = 'Hết hàng / Liên hệ';
        } elseif ($result['note'] === '') {
            $result['note'] = $result['price'] > 0 ? 'Liên hệ kiểm tra kho' : 'Hết hàng / Liên hệ';
        }

        return $result;
    }

    /**
     * Bóc tách JSON-LD @type: Product (hỗ trợ cả @graph như ThinkPro và object phẳng như TGDD/GearVN)
     */
    private function extractJsonLdProduct($html)
    {
        if (!preg_match_all('/<script[^>]*type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $matches)) {
            return null;
        }

        foreach ($matches[1] as $rawJson) {
            $decoded = json_decode(trim($rawJson), true);
            if (!is_array($decoded)) {
                continue;
            }
            $candidates = [];
            if (isset($decoded['@graph']) && is_array($decoded['@graph'])) {
                $candidates = $decoded['@graph'];
            } elseif (isset($decoded[0]) && is_array($decoded[0])) {
                $candidates = $decoded;
            } else {
                $candidates = [$decoded];
            }

            foreach ($candidates as $node) {
                if (!is_array($node)) {
                    continue;
                }
                $type = $node['@type'] ?? '';
                $isProduct = (is_string($type) && strcasecmp($type, 'Product') === 0)
                    || (is_array($type) && in_array('Product', $type, true));

                if (!$isProduct) {
                    continue;
                }

                $offers = $node['offers'] ?? null;
                $price = 0;
                $availability = null;

                if (is_array($offers)) {
                    if (isset($offers[0]) && is_array($offers[0])) {
                        $offers = $offers[0];
                    }
                    if (isset($offers['price'])) {
                        $price = $this->extractPrice((string) $offers['price']);
                    } elseif (isset($offers['lowPrice'])) {
                        $price = $this->extractPrice((string) $offers['lowPrice']);
                    }
                    if (!empty($offers['availability'])) {
                        $avail = strtolower((string) $offers['availability']);
                        if (strpos($avail, 'instock') !== false) {
                            $availability = true;
                        } elseif (strpos($avail, 'outofstock') !== false || strpos($avail, 'discontinued') !== false || strpos($avail, 'soldout') !== false) {
                            $availability = false;
                        }
                    }
                }

                return [
                    'name'         => (string) ($node['name'] ?? ''),
                    'sku'          => (string) ($node['sku'] ?? ''),
                    'price'        => $price,
                    'availability' => $availability,
                ];
            }
        }

        return null;
    }

    /**
     * Làm gọn tên chi nhánh (bỏ số điện thoại, icon, khoảng trắng thừa)
     */
    private function cleanBranchName($text)
    {
        $text = $this->cleanText($text);
        if ($text === '') {
            return '';
        }
        // Bỏ phần số hotline sau icon điện thoại 📞 hoặc chữ Hotline/ĐT
        $text = preg_replace('/(📞|☎|Hotline|Điện thoại|ĐT|Zalo).*$/iu', '', $text);
        $text = preg_replace('/^(K\d+\s*:\s*)/i', '', $text);
        $text = trim($text, " -–—:,|•\t\n\r");
        return $this->cleanText($text);
    }

    private function cleanText($text)
    {
        if (empty($text)) {
            return '';
        }
        $text = html_entity_decode((string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[\t\n\r]+/', ' ', $text);
        return trim(preg_replace('/\s+/', ' ', $text));
    }

    private function extractPrice($text)
    {
        if (empty($text)) {
            return 0;
        }
        $digits = preg_replace('/[^\d]/', '', (string) $text);
        return is_numeric($digits) ? (int) $digits : 0;
    }

    private function makeAbsoluteUrl($baseUrl, $relativeUrl)
    {
        if (empty($relativeUrl)) {
            return '';
        }
        if (strpos($relativeUrl, 'http://') === 0 || strpos($relativeUrl, 'https://') === 0) {
            return $relativeUrl;
        }
        return rtrim($baseUrl, '/') . '/' . ltrim($relativeUrl, '/');
    }
}
