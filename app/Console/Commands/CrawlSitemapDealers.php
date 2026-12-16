<?php

namespace App\Console\Commands;

use App\Support\CrawlLaptopFilter;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class CrawlSitemapDealers extends Command
{
    protected $signature = 'crawl:sitemap
                            {--stage=sitemap : Giai đoạn chạy: auto (tự chạy tuần tự Sitemap -> Cập nhật giá SP đã có -> Cào chi tiết SP chưa có), sitemap, detail, reconcile, cleanup (dọn sạch dòng không phải Laptop Mới), all}
                            {--dealer= : Chỉ quét 1 hoặc nhiều domain cách nhau dấu phẩy (vd: anphatpc.com.vn,phucanh.vn)}
                            {--limit=25 : Số lượng SP chưa có cào chi tiết mỗi lượt (dùng cho --stage=detail hoặc all)}
                            {--months=18 : Chỉ đưa vào bảng quản lý SP mới các link có lastmod trong X tháng gần đây (0 = không giới hạn)}
                            {--max-new=500 : Giới hạn tối đa số SP mới lưu thêm mỗi đại lý trong 1 lượt quét sitemap (0 = không giới hạn)}
                            {--tgdd-months=12 : Số sitemap con gần nhất cần quét ở Thegioididong}
                            {--hacom-files=6 : Số file sitemap-product mới nhất cần quét ở HACOM}
                            {--refresh-stock : Cập nhật lại tình trạng còn hàng / hết hàng & giá cho các SP đã cào quá 24h (dùng kèm --stage=detail)}
                            {--no-skip : Bỏ qua Circuit Breaker}';

    protected $description = 'Bước 1 & 2 quy trình Sitemap: Đánh thẳng sitemap.xml 14 đại lý lọc Laptop Mới -> Khớp DB đẩy vào crawl_products, SP chưa có đẩy vào crawl_new_laptops -> Cào chi tiết & tự động chuyển bảng khi đã tạo SP';

    private $timezone = 'Asia/Ho_Chi_Minh';

    /**
     * Cấu hình nguồn Sitemap sản phẩm đã xác thực thực tế của 14 đại lý
     */
    private function getDealerSitemapConfigs()
    {
        return [
            'mega.com.vn'       => ['type' => 'urlset', 'url' => 'https://mega.com.vn/sitemap/product-sitemap.xml?v=google'],
            'fptshop.com.vn'    => ['type' => 'urlset', 'url' => 'https://fptshop.com.vn/products/sitemap-may-tinh-xach-tay.xml'],
            'thegioididong.com' => ['type' => 'tgdd_index', 'url' => 'https://www.thegioididong.com/newsitemap/sitemap-product'],
            'anphatpc.com.vn'   => ['type' => 'urlset', 'url' => 'https://www.anphatpc.com.vn/sitemap_product.xml'],
            'phucanh.vn'        => ['type' => 'urlset', 'url' => 'https://www.phucanh.vn/sitemap_product.xml'],
            'laptopworld.vn'    => ['type' => 'urlset', 'url' => 'https://laptopworld.vn/sitemap_product.xml'],
            'ankhang.vn'        => ['type' => 'urlset', 'url' => 'https://www.ankhang.vn/sitemap_product.xml'],
            'laptop88.vn'       => ['type' => 'urlset', 'url' => 'https://laptop88.vn/sitemap_product.xml'],
            'ttcenter.com.vn'   => ['type' => 'ttcenter_catalog', 'url' => 'https://ttcenter.com.vn/laptop-moi'],
            'laptop365.vn'      => ['type' => 'urlset', 'url' => 'https://laptop365.vn/sitemap.xml'],
            'thinkpro.vn'       => ['type' => 'urlset', 'url' => 'https://thinkpro.vn/__sitemap__/product.xml'],
            'gearvn.com'        => ['type' => 'urlset', 'url' => 'https://gearvn.com/sitemap-products.xml'],
            'hacom.vn'          => ['type' => 'hacom_index', 'url' => 'https://hacom.vn/sitemap.xml'],
            'phanquang.com.vn'  => ['type' => 'urlset', 'url' => 'https://phanquang.com.vn/sitemap.xml'],
        ];
    }

    public function handle()
    {
        DB::disableQueryLog();

        $stage = strtolower(trim((string) $this->option('stage')));
        if (!in_array($stage, ['auto', 'sitemap', 'detail', 'reconcile', 'cleanup', 'all'], true)) {
            $this->error("❌ --stage không hợp lệ. Chỉ chấp nhận: auto, sitemap, detail, reconcile, cleanup, all.");
            return 1;
        }

        if (!Schema::hasTable('crawl_new_laptops')) {
            $this->error("❌ Chưa có bảng crawl_new_laptops trong CSDL. Hãy chạy: php artisan migrate --path=database/migrations/2026_12_12_150000_create_crawl_new_laptops_table.php");
            return 1;
        }

        // Khóa chống chạy chồng tiến trình theo từng giai đoạn
        $lockFile = storage_path('framework/cache/crawl_sitemap_' . $stage . '.lock');
        $lockFp = @fopen($lockFile, 'c+');
        if ($lockFp && !@flock($lockFp, LOCK_EX | LOCK_NB)) {
            $this->warn("⏳ Một tiến trình crawl:sitemap (--stage={$stage}) khác đang chạy. Bỏ qua lượt này.");
            @fclose($lockFp);
            return 0;
        }

        try {
            $dealerOpt = trim((string) $this->option('dealer'));
            $allowedDealers = $dealerOpt !== ''
                ? array_values(array_filter(array_map('trim', explode(',', strtolower($dealerOpt)))))
                : [];
            $limit = max(1, (int) $this->option('limit'));
            $months = max(0, (int) $this->option('months'));
            $maxNew = max(0, (int) $this->option('max-new'));
            $tgddMonths = max(1, (int) $this->option('tgdd-months'));
            $hacomFiles = max(1, (int) $this->option('hacom-files'));
            $refreshStock = (bool) $this->option('refresh-stock');
            $noSkip = (bool) $this->option('no-skip');

            if ($stage === 'reconcile') {
                return $this->runReconcileStage();
            }

            if ($stage === 'cleanup') {
                return $this->runCleanupStage();
            }

            if ($stage === 'auto') {
                return $this->runAutoPipelineStage($allowedDealers, $limit, $months, $maxNew, $tgddMonths, $hacomFiles, $noSkip);
            }

            if ($stage === 'sitemap' || $stage === 'all') {
                $this->runSitemapStage($allowedDealers, $months, $maxNew, $tgddMonths, $hacomFiles, $noSkip);
            }

            if ($stage === 'detail' || $stage === 'all') {
                $this->runDetailStage($allowedDealers, $limit, $noSkip, $refreshStock);
            }

            return 0;
        } finally {
            if ($lockFp) {
                @flock($lockFp, LOCK_UN);
                @fclose($lockFp);
            }
        }
    }

    /**
     * GIAI ĐOẠN AUTO (DÙNG CHO 1-2 DÒNG CRON SERVER):
     * Tự động chạy tuần tự theo đúng thứ tự mỗi ngày:
     *   Bước 1: Nếu hôm nay chưa quét sitemap.xml lần nào -> Quét sitemap.xml 14 nhà trước
     *   Bước 2: Nếu còn link trong crawl_products chưa cập nhật hôm nay -> Gọi crawl:update --limit=X
     *   Bước 3: Khi Bước 2 đã xong 100% hôm nay -> Tự chuyển sang cào chi tiết Laptop Mới chưa có (crawl_new_laptops)
     */
    private function runAutoPipelineStage(array $allowedDealers, $limit, $months, $maxNew, $tgddMonths, $hacomFiles, $noSkip)
    {
        $now = Carbon::now($this->timezone);
        $today = Carbon::today($this->timezone);
        $sitemapDoneKey = 'crawl_sitemap_auto_done_' . $now->format('Y-m-d');

        // 1. Nếu hôm nay chưa quét sitemap lần nào -> chạy Bước 1 trước
        if (!Cache::has($sitemapDoneKey)) {
            $this->info("🤖 [AUTO - BƯỚC 1/3] Hôm nay chưa quét sitemap.xml -> Bắt đầu quét 14 đại lý...");
            $this->runSitemapStage($allowedDealers, $months, $maxNew, $tgddMonths, $hacomFiles, $noSkip);
            return 0;
        }

        // Lọc các domain đang trong Circuit Breaker để không đếm nhầm là còn việc
        $skippedDomains = [];
        if (!$noSkip) {
            foreach (array_keys($this->getDealerSitemapConfigs()) as $d) {
                if (Cache::get('crawl_cb_skip_' . $d)) {
                    $skippedDomains[] = $d;
                }
            }
        }

        // 2. Ưu tiên Bước 2: cập nhật giá & tồn kho chi nhánh cho toàn bộ SP đã có trong crawl_products
        $updateQuery = DB::table('crawl_products')
            ->whereNotNull('link')
            ->where('link', '!=', '')
            ->where(function ($q) use ($today) {
                $q->whereNull('updated_at')
                  ->orWhereDate('updated_at', '<', $today);
            });
        if (!empty($allowedDealers)) {
            $updateQuery->whereIn('domain', $allowedDealers);
        } elseif (!empty($skippedDomains)) {
            $updateQuery->whereNotIn('domain', $skippedDomains);
        }

        $remainingUpdate = $updateQuery->count();
        $pendingQuery = DB::table('crawl_new_laptops')->where('status', 'pending');
        if (!empty($allowedDealers)) {
            $pendingQuery->whereIn('domain', $allowedDealers);
        } elseif (!empty($skippedDomains)) {
            $pendingQuery->whereNotIn('domain', $skippedDomains);
        }
        $remainingDetail = $pendingQuery->count();

        // 2. Chạy song song theo tỷ lệ thông minh:
        //    - Nếu còn cả SP đã có lẫn SP mới chưa có: ưu tiên cập nhật giá SP đã có (~75% quota) + cào chi tiết SP mới (~25% quota, tối thiểu 3-5 SP/lượt)
        //      để trang /crawl-new-laptops luôn có dữ liệu mới đều mỗi ngày, KHÔNG bị đói sau 10.000+ link crawl_products!
        if ($remainingUpdate > 0) {
            $detailSlice = ($remainingDetail > 0) ? max(3, (int) floor($limit / 3)) : 0;
            $updateSlice = ($detailSlice > 0) ? max(3, $limit - $detailSlice) : $limit;

            $this->info("🤖 [AUTO - BƯỚC 2/3] Còn {$remainingUpdate} link SP đã có cần cập nhật hôm nay -> Gọi crawl:update --limit={$updateSlice}...");
            $args = ['--limit' => $updateSlice];
            if (!empty($allowedDealers)) {
                $args['--dealer'] = implode(',', $allowedDealers);
            }
            if ($noSkip) {
                $args['--no-skip'] = true;
            }
            $this->call('crawl:update', $args);

            if ($detailSlice > 0) {
                $this->info("🤖 [AUTO - SONG SONG BƯỚC 3/3] Cào thêm {$detailSlice} Laptop Mới chưa có (còn {$remainingDetail} pending)...");
                $this->runDetailStage($allowedDealers, $detailSlice, $noSkip, false);
            }
            return 0;
        }

        // 3. Khi Bước 2 đã xong 100% hôm nay -> Dồn toàn lực sang Bước 3: cào chi tiết SP chưa có trên DB
        if ($remainingDetail > 0) {
            $this->info("🤖 [AUTO - BƯỚC 3/3] Đã xong cập nhật giá SP đã có hôm nay. Còn {$remainingDetail} Laptop Mới chưa có -> Cào chi tiết...");
            $this->runDetailStage($allowedDealers, $limit, $noSkip, false);
            return 0;
        }

        // 4. Đã xong sạch cả 3 bước -> Chỉ đối soát nhẹ mỗi 10 phút xem có SP mới tạo trên Admin không
        if (!Cache::has('crawl_new_laptops_reconcile_lock')) {
            Cache::put('crawl_new_laptops_reconcile_lock', 1, now()->addMinutes(10));
            $rec = CrawlLaptopFilter::reconcileNewLaptops(null, $now);
            if ($rec['promoted'] > 0) {
                $this->info("🔄 Tự động chuyển {$rec['promoted']} SP vừa tạo sang crawl_products!");
                return 0;
            }
        }

        $this->info("✅ [AUTO] Đã hoàn tất 100% cả 3 bước hôm nay (Sitemap + Cập nhật giá SP đã có + Cào chi tiết SP chưa có)!");
        return 0;
    }

    /**
     * GIAI ĐOẠN CLEANUP:
     * Quét lại toàn bộ bảng crawl_new_laptops theo bộ regex Laptop Mới chặt nhất hiện tại
     * -> Xóa sạch các dòng không phải Laptop Mới (tivi, camera, router, bài blog, trang danh mục, máy cũ/newref...).
     */
    private function runCleanupStage()
    {
        $this->info("🧹 Đang rà soát & dọn sạch các dòng không phải Laptop Mới trong bảng crawl_new_laptops...");
        $checked = 0;
        $deletedIds = [];
        $reasonStats = [];

        DB::table('crawl_new_laptops')
            ->whereIn('status', ['pending', 'crawled', 'ignored'])
            ->orderBy('id', 'asc')
            ->chunkById(500, function ($rows) use (&$checked, &$deletedIds, &$reasonStats) {
                foreach ($rows as $row) {
                    $checked++;
                    $eval = CrawlLaptopFilter::evaluateNewLaptopUrl((string) $row->domain, (string) $row->link);
                    $reason = '';
                    if (!$eval['ok']) {
                        $reason = $eval['reason'];
                    } elseif (!CrawlLaptopFilter::isNewLaptopTitle((string) $row->name)) {
                        $reason = 'non_laptop_title';
                    } elseif (CrawlLaptopFilter::isLegacyDiscontinued((string) $row->slug, null, 0)) {
                        $reason = 'legacy_discontinued';
                    }

                    if ($reason !== '') {
                        $deletedIds[] = (int) $row->id;
                        $reasonStats[$reason] = ($reasonStats[$reason] ?? 0) + 1;
                    }
                }
            });

        if (!empty($deletedIds)) {
            foreach (array_chunk($deletedIds, 500) as $chunk) {
                DB::table('crawl_new_laptops')->whereIn('id', $chunk)->delete();
            }
        }

        $this->info("✅ Đã kiểm tra {$checked} dòng | Đã xóa sạch " . count($deletedIds) . " dòng không phải Laptop Mới.");
        foreach ($reasonStats as $r => $cnt) {
            $this->line("   • {$r}: {$cnt} dòng");
        }
        return 0;
    }

    /**
     * GIAI ĐOẠN RECONCILE:
     * Tự động đối soát toàn bộ sản phẩm ở bảng crawl_new_laptops -> dòng nào nay đã có mã SP trong configs
     * sẽ tự động chuyển sang bảng crawl_products.
     */
    private function runReconcileStage()
    {
        $now = Carbon::now($this->timezone);
        $this->info("🔄 Đang đối soát crawl_new_laptops với toàn bộ mã SP trong configs...");
        $res = CrawlLaptopFilter::reconcileNewLaptops(null, $now);
        $this->info("✅ Hoàn tất đối soát: đã kiểm tra {$res['checked']} dòng | Tự động chuyển sang crawl_products: {$res['promoted']} sản phẩm.");
        return 0;
    }

    /**
     * GIAI ĐOẠN 1 (SITEMAP):
     * Đánh thẳng vào sitemap.xml của từng đại lý -> lọc đúng Laptop Mới có thương hiệu trong slug:
     *  - Khớp configs.masanpham -> Lưu thẳng vào crawl_products (chờ crawl:update cào giá & chi nhánh)
     *  - Chưa có trong configs  -> Lưu vào crawl_new_laptops (status='pending', chờ stage=detail cào chi tiết)
     */
    private function runSitemapStage(array $allowedDealers, $months, $maxNew, $tgddMonths, $hacomFiles, $noSkip)
    {
        $now = Carbon::now($this->timezone);
        $this->info("🚀 [BƯỚC 1 - SITEMAP] Đang nạp chỉ mục mã Laptop Thanh Hương vào RAM...");

        $configIndex = CrawlLaptopFilter::loadExistingConfigIndex(false);
        $this->info("   • Đã nạp {$configIndex['total']} cấu hình Laptop từ bảng configs.");

        // Tự động chuyển các SP mới được Thanh Hương tạo trước khi quét sitemap
        $rec = CrawlLaptopFilter::reconcileNewLaptops($configIndex, $now);
        if ($rec['promoted'] > 0) {
            $this->info("   • 🔄 Đã tự động chuyển {$rec['promoted']} SP vừa tạo từ crawl_new_laptops -> crawl_products.");
        }

        // Nạp tập link đã tồn tại để tránh query lặp từng URL
        $existingCrawlLinks = [];
        DB::table('crawl_products')->select('link')->orderBy('id')->chunk(2000, function ($rows) use (&$existingCrawlLinks) {
            foreach ($rows as $r) {
                $existingCrawlLinks[md5(trim((string) $r->link))] = true;
            }
        });

        $existingNewHashes = [];
        DB::table('crawl_new_laptops')->select('link_hash', 'status')->orderBy('id')->chunk(2000, function ($rows) use (&$existingNewHashes) {
            foreach ($rows as $r) {
                $existingNewHashes[$r->link_hash] = $r->status;
            }
        });

        $this->line("   • Đang có " . count($existingCrawlLinks) . " link ở crawl_products & " . count($existingNewHashes) . " link ở crawl_new_laptops.");

        $dealerConfigs = $this->getDealerSitemapConfigs();
        $grandMatchedNew = 0;
        $grandQueuedNew = 0;

        foreach ($dealerConfigs as $domain => $cfg) {
            if (!empty($allowedDealers) && !in_array($domain, $allowedDealers, true)) {
                continue;
            }

            if (!$noSkip && Cache::get('crawl_sitemap_cb_' . $domain)) {
                $this->warn("   -> [Skip] Bỏ qua tạm {$domain} do vừa lỗi kết nối sitemap.");
                continue;
            }

            $this->info("--------------------------------------------------");
            $this->info("🌐 Quét Sitemap: {$domain}");

            $entries = $this->fetchDealerSitemapEntries($domain, $cfg, $tgddMonths, $hacomFiles);
            if ($entries === null) {
                Cache::put('crawl_sitemap_cb_' . $domain, 1, now()->addMinutes(30));
                $this->error("   [X] Không tải được sitemap của {$domain}. Tạm nghỉ 30 phút.");
                continue;
            }

            $totalUrls = count($entries);
            $laptopUrlsCount = 0;
            $matchedExisting = 0;
            $matchedInserted = 0;
            $queuedNew = 0;
            $skippedLegacy = 0;
            $insertBatch = [];

            foreach ($entries as $entry) {
                $loc = $entry['loc'];
                $lastmod = $entry['lastmod'];

                $eval = CrawlLaptopFilter::evaluateNewLaptopUrl($domain, $loc);
                if (!$eval['ok']) {
                    continue;
                }
                $laptopUrlsCount++;

                $cleanLink = CrawlLaptopFilter::normalizeLink($domain, $loc);
                if ($cleanLink === '') {
                    continue;
                }
                $linkHash = md5($cleanLink);
                $slug = $eval['slug'];
                $brand = $eval['brand'];
                $detectedSku = CrawlLaptopFilter::extractSkuCandidate($slug, '', $brand);

                // 1A. Thử khớp với CSDL Thanh Hương (configs)
                $matchedCfg = CrawlLaptopFilter::matchConfig($slug, '', $detectedSku, $brand, $configIndex);

                if ($matchedCfg) {
                    $matchedExisting++;
                    if (!isset($existingCrawlLinks[$linkHash])) {
                        $act = CrawlLaptopFilter::upsertIntoCrawlProducts(
                            $matchedCfg,
                            $domain,
                            $cleanLink,
                            CrawlLaptopFilter::humanizeSlug($slug),
                            0,
                            'Mới phát hiện từ sitemap (chờ cập nhật giá)',
                            $now
                        );
                        if ($act === 'inserted') {
                            $matchedInserted++;
                            $grandMatchedNew++;
                        }
                        $existingCrawlLinks[$linkHash] = true;
                    }

                    // Nếu trước đó link này nằm trong crawl_new_laptops thì tự đánh dấu đã chuyển bảng
                    if (isset($existingNewHashes[$linkHash]) && in_array($existingNewHashes[$linkHash], ['pending', 'crawled'], true)) {
                        DB::table('crawl_new_laptops')->where('link_hash', $linkHash)->update([
                            'status'            => 'promoted',
                            'matched_config_id' => $matchedCfg['id'],
                            'matched_masanpham' => $matchedCfg['masanpham'],
                            'promoted_at'       => $now,
                            'updated_at'        => $now,
                        ]);
                        $existingNewHashes[$linkHash] = 'promoted';
                    }
                    continue;
                }

                // 1B. Chưa có trên DB Thanh Hương -> Đưa vào bảng quản lý riêng crawl_new_laptops
                if (isset($existingCrawlLinks[$linkHash]) || isset($existingNewHashes[$linkHash])) {
                    continue;
                }

                // Bỏ qua các model đời quá cũ/ngừng bán khi đưa vào danh sách đề xuất tạo mới
                if (CrawlLaptopFilter::isLegacyDiscontinued($slug, $lastmod, $months)) {
                    $skippedLegacy++;
                    continue;
                }

                if ($maxNew > 0 && $queuedNew >= $maxNew) {
                    continue;
                }

                $insertBatch[] = [
                    'domain'       => $domain,
                    'link'         => substr($cleanLink, 0, 495),
                    'link_hash'    => $linkHash,
                    'slug'         => substr($slug, 0, 295),
                    'brand'        => $brand,
                    'detected_sku' => $detectedSku !== '' ? substr($detectedSku, 0, 115) : null,
                    'name'         => substr(CrawlLaptopFilter::humanizeSlug($slug), 0, 490),
                    'price'        => 0,
                    'lastmod'      => $lastmod,
                    'status'       => 'pending',
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ];
                $existingNewHashes[$linkHash] = 'pending';
                $queuedNew++;
                $grandQueuedNew++;

                if (count($insertBatch) >= 200) {
                    DB::table('crawl_new_laptops')->insertOrIgnore($insertBatch);
                    $insertBatch = [];
                }
            }

            if (!empty($insertBatch)) {
                DB::table('crawl_new_laptops')->insertOrIgnore($insertBatch);
            }

            $this->info("   [V] Tổng URL: {$totalUrls} | Laptop Mới hợp lệ: {$laptopUrlsCount} | Khớp DB TH: {$matchedExisting} (+{$matchedInserted} link mới vào crawl_products) | SP mới chưa có trên DB: +{$queuedNew} (lọc bỏ đời cũ: {$skippedLegacy})");
        }

        $this->info("==================================================");
        $this->info("🎉 HOÀN TẤT BƯỚC 1 (SITEMAP): +{$grandMatchedNew} link khớp DB vào crawl_products | +{$grandQueuedNew} Laptop Mới chưa có vào crawl_new_laptops.");

        // Đánh dấu hôm nay đã hoàn thành quét sitemap (chỉ đánh dấu khi quét toàn bộ đại lý, không lọc --dealer lẻ)
        if (empty($allowedDealers)) {
            Cache::put('crawl_sitemap_auto_done_' . $now->format('Y-m-d'), $now->format('Y-m-d H:i:s'), $now->copy()->endOfDay());
        }
    }

    /**
     * GIAI ĐOẠN 2 (DETAIL CHO SP CHƯA CÓ TRÊN DB):
     * Cào chi tiết (Tên chuẩn, SKU chính hãng, Giá, Tồn kho chi nhánh, Ảnh, Thông số nhanh)
     * cho các dòng status='pending' trong crawl_new_laptops.
     * - Nếu trang chi tiết là máy cũ / phụ kiện / 404 / giá < 5tr -> status='ignored'
     * - Nếu SKU bóc từ trang chi tiết hóa ra ĐÃ CÓ trong configs -> Tự động chuyển sang crawl_products (status='promoted')!
     */
    private function runDetailStage(array $allowedDealers, $limit, $noSkip, $refreshStock = false)
    {
        $now = Carbon::now($this->timezone);
        $hasInStockCol = Schema::hasColumn('crawl_new_laptops', 'in_stock');
        $modeLabel = $refreshStock ? 'LÀM MỚI TỒN KHO & GIÁ SP CHƯA CÓ' : 'CHI TIẾT SP CHƯA CÓ';
        $this->info("🔍 [BƯỚC 2 - {$modeLabel}] Bắt đầu xử lý tối đa {$limit} Laptop Mới trong crawl_new_laptops...");

        $configIndex = CrawlLaptopFilter::loadExistingConfigIndex(false);
        $detailHelper = new UpdateCrawlData();

        $query = DB::table('crawl_new_laptops');
        if ($refreshStock) {
            $query->where('status', 'crawled')
                ->where(function ($q) use ($now) {
                    $q->whereNull('crawled_at')
                      ->orWhere('crawled_at', '<', $now->copy()->subHours(24));
                });
        } else {
            $query->where('status', 'pending');
        }

        if (!empty($allowedDealers)) {
            $query->whereIn('domain', $allowedDealers);
        }

        // Bỏ qua các domain đang trong circuit breaker ở bước detail (vd hacom bị Cloudflare)
        if (!$noSkip) {
            $allDomains = array_keys($this->getDealerSitemapConfigs());
            $skippedDomains = [];
            foreach ($allDomains as $d) {
                if (Cache::get('crawl_cb_skip_' . $d)) {
                    $skippedDomains[] = $d;
                }
            }
            if (!empty($skippedDomains)) {
                $query->whereNotIn('domain', $skippedDomains);
            }
        }

        // Ưu tiên link ở ĐẦU sitemap (id nhỏ hơn trong cùng ngày lastmod = sản phẩm 2025-2026 mới nhất, tránh cào đồ cổ cuối sitemap trước)
        $rows = $query
            ->orderByRaw('CASE WHEN lastmod IS NOT NULL THEN 0 ELSE 1 END ASC')
            ->orderByRaw('DATE(lastmod) DESC')
            ->orderBy('id', 'asc')
            ->limit($limit)
            ->get();

        if ($rows->isEmpty()) {
            $this->info("✅ Không còn dòng pending nào trong crawl_new_laptops cần cào chi tiết.");
            return;
        }

        $totalPending = DB::table('crawl_new_laptops')->where('status', 'pending')->count();
        $this->line("📊 Đang còn {$totalPending} sản phẩm pending trong crawl_new_laptops.");

        $crawledCount = 0;
        $promotedCount = 0;
        $ignoredCount = 0;

        foreach ($rows as $row) {
            if (!$noSkip && Cache::get('crawl_cb_skip_' . $row->domain)) {
                $this->line("   -> [CB-Skip] Bỏ qua tạm {$row->domain}");
                continue;
            }

            $this->line("   -> [{$row->domain}] #{$row->id} | {$row->link}");
            $meta = $detailHelper->fetchDetailWithMetadata($row->domain, $row->link);

            if ($meta['blocked']) {
                $fails = ((int) Cache::get('crawl_cb_fail_' . $row->domain, 0)) + 1;
                Cache::put('crawl_cb_fail_' . $row->domain, $fails, now()->addMinutes(45));
                if ($fails >= 2) {
                    Cache::put('crawl_cb_skip_' . $row->domain, 'cf_block_' . $meta['status'], now()->addMinutes(45));
                    $this->warn("      [CB] Tạm nghỉ {$row->domain} 45 phút do chống bot (HTTP {$meta['status']}).");
                }
                continue;
            }

            if (!$meta['ok']) {
                // Nếu 404/410 -> sản phẩm đã xóa, đánh dấu ignored luôn để không lặp
                if (in_array($meta['status'], [404, 410], true)) {
                    DB::table('crawl_new_laptops')->where('id', $row->id)->update([
                        'status'     => 'ignored',
                        'note'       => 'Link đã xóa (HTTP ' . $meta['status'] . ')',
                        'crawled_at' => $now,
                        'updated_at' => $now,
                    ]);
                    $ignoredCount++;
                    $this->warn("      [Ignored] HTTP {$meta['status']}");
                } else {
                    $this->error("      [X] {$meta['error']}");
                }
                continue;
            }

            Cache::forget('crawl_cb_fail_' . $row->domain);
            Cache::forget('crawl_cb_skip_' . $row->domain);

            $name = $meta['name'] !== '' ? $meta['name'] : (string) $row->name;
            $price = (int) $meta['price'];
            $sku = $meta['sku'] !== '' ? $meta['sku'] : (string) $row->detected_sku;
            $brand = (string) ($row->brand ?: CrawlLaptopFilter::detectBrand($name . ' ' . $row->slug));

            // Xác định chính xác cờ tồn kho: 1 = Còn hàng, 0 = Hết hàng / Liên hệ, -1 = Chưa rõ
            if ($meta['in_stock'] === true || stripos((string) $meta['note'], 'Còn hàng') !== false) {
                $inStockFlag = 1;
            } elseif ($meta['in_stock'] === false || stripos((string) $meta['note'], 'Hết hàng') !== false || ($price <= 0 && stripos((string) $meta['note'], 'Liên hệ') !== false)) {
                $inStockFlag = 0;
            } else {
                $inStockFlag = -1;
            }

            // Lọc lại sau khi có tên & giá thật: loại máy cũ / phụ kiện / giá < 5 triệu
            if (!CrawlLaptopFilter::isNewLaptopTitle($name)) {
                DB::table('crawl_new_laptops')->where('id', $row->id)->update([
                    'name'       => substr($name, 0, 490),
                    'status'     => 'ignored',
                    'note'       => 'Tự loại: Không phải Laptop Mới (máy cũ/phụ kiện)',
                    'crawled_at' => $now,
                    'updated_at' => $now,
                ]);
                $ignoredCount++;
                $this->warn("      [Ignored] Không phải Laptop Mới: {$name}");
                continue;
            }

            if ($price > 0 && $price < 5000000) {
                DB::table('crawl_new_laptops')->where('id', $row->id)->update([
                    'name'       => substr($name, 0, 490),
                    'price'      => $price,
                    'status'     => 'ignored',
                    'note'       => 'Tự loại: Giá dưới 5 triệu (' . number_format($price) . 'đ)',
                    'crawled_at' => $now,
                    'updated_at' => $now,
                ]);
                $ignoredCount++;
                $this->warn("      [Ignored] Giá < 5tr ({$price}đ)");
                continue;
            }

            // Kiểm tra lại với CSDL Thanh Hương bằng TÊN THẬT + SKU THẬT vừa bóc được
            $matchedCfg = CrawlLaptopFilter::matchConfig((string) $row->slug, $name, $sku, $brand, $configIndex);
            if ($matchedCfg) {
                CrawlLaptopFilter::upsertIntoCrawlProducts(
                    $matchedCfg,
                    (string) $row->domain,
                    (string) $row->link,
                    $name,
                    $price,
                    (string) $meta['note'],
                    $now
                );

                $promoteUpdate = [
                    'brand'             => $brand ?: null,
                    'detected_sku'      => $sku !== '' ? substr($sku, 0, 115) : null,
                    'name'              => substr($name, 0, 490),
                    'price'             => $price,
                    'image'             => $meta['image'] ?: null,
                    'specs_summary'     => $meta['specs_summary'] ?: null,
                    'note'              => $meta['note'] ?: null,
                    'status'            => 'promoted',
                    'matched_config_id' => $matchedCfg['id'],
                    'matched_masanpham' => $matchedCfg['masanpham'],
                    'crawled_at'        => $now,
                    'promoted_at'       => $now,
                    'updated_at'        => $now,
                ];
                if ($hasInStockCol) {
                    $promoteUpdate['in_stock'] = $inStockFlag;
                }
                DB::table('crawl_new_laptops')->where('id', $row->id)->update($promoteUpdate);
                $promotedCount++;
                $this->info("      [=> PROMOTED] Khớp mã TH [{$matchedCfg['masanpham']}] -> Đã tự động chuyển sang crawl_products!");
                usleep(rand(350000, 650000));
                continue;
            }

            // Chưa có trên DB Thanh Hương -> Lưu chi tiết đầy đủ (gồm tình trạng Còn hàng / Hết hàng) để admin duyệt tạo sản phẩm
            $detailUpdate = [
                'brand'         => $brand ?: null,
                'detected_sku'  => $sku !== '' ? substr($sku, 0, 115) : null,
                'name'          => substr($name, 0, 490),
                'price'         => $price,
                'image'         => $meta['image'] ?: null,
                'specs_summary' => $meta['specs_summary'] ?: null,
                'note'          => $meta['note'] ?: null,
                'status'        => 'crawled',
                'crawled_at'    => $now,
                'updated_at'    => $now,
            ];
            if ($hasInStockCol) {
                $detailUpdate['in_stock'] = $inStockFlag;
            }
            DB::table('crawl_new_laptops')->where('id', $row->id)->update($detailUpdate);
            $crawledCount++;
            $priceStr = $price > 0 ? number_format($price) . 'đ' : 'Liên hệ';
            $stockBadge = $inStockFlag === 1 ? 'CÒN HÀNG' : ($inStockFlag === 0 ? 'HẾT HÀNG' : 'CHƯA RÕ');
            $this->info("      [V][{$stockBadge}] {$name} | SKU: " . ($sku ?: '-') . " | {$priceStr} | {$meta['note']}");

            usleep(rand(350000, 750000));
        }

        $this->info("🎉 Hoàn tất lượt cào chi tiết: Đã cào {$crawledCount} | Tự chuyển bảng {$promotedCount} | Tự loại {$ignoredCount}.");
    }

    /**
     * Tải và bóc danh sách ['loc' => ..., 'lastmod' => ...] từ sitemap của đại lý
     *
     * @return array|null
     */
    private function fetchDealerSitemapEntries($domain, array $cfg, $tgddMonths, $hacomFiles)
    {
        $type = $cfg['type'];
        $url = $cfg['url'];

        if ($type === 'urlset') {
            $xml = $this->downloadXml($url);
            if ($xml === null) {
                return null;
            }
            // Nếu bản thân URL trả về là sitemapindex thì tự bung các sitemap product con
            if (stripos($xml, '<sitemapindex') !== false) {
                $children = $this->parseSitemapIndexLocs($xml);
                $entries = [];
                foreach ($children as $childUrl) {
                    if (stripos($childUrl, 'product') === false && stripos($childUrl, 'laptop') === false && stripos($childUrl, 'san-pham') === false) {
                        continue;
                    }
                    $cXml = $this->downloadXml($childUrl);
                    if ($cXml !== null) {
                        $entries = array_merge($entries, $this->parseUrlsetXml($cXml));
                    }
                }
                return $entries;
            }
            return $this->parseUrlsetXml($xml);
        }

        if ($type === 'tgdd_index') {
            $xml = $this->downloadXml($url);
            if ($xml === null) {
                return null;
            }
            $children = $this->parseSitemapIndexLocs($xml);
            // TGDD chia theo tháng: sitemap-product-YYYY-M?page=N -> lấy N sitemap con cuối cùng (mới nhất)
            $recentChildren = array_slice($children, -max(1, $tgddMonths * 3));
            $entries = [];
            foreach (array_reverse($recentChildren) as $childUrl) {
                $cXml = $this->downloadXml($childUrl, 15);
                if ($cXml !== null) {
                    foreach ($this->parseUrlsetXml($cXml) as $e) {
                        // Lọc nhanh chỉ lấy /laptop/ ngay khi đọc child để tiết kiệm RAM
                        if (stripos((string) parse_url($e['loc'], PHP_URL_PATH), '/laptop/') === 0) {
                            $entries[] = $e;
                        }
                    }
                }
                usleep(120000);
            }
            return $entries;
        }

        if ($type === 'ttcenter_catalog') {
            // Sitemap.xml của T&T Center bị đóng băng từ 04/2024 (chỉ 500 link cũ),
            // trong khi trang danh mục /laptop-moi & /macbook-moi trả full ~460+ Laptop Mới 2025-2026 chỉ trong 2 request!
            $catalogPages = [
                'https://ttcenter.com.vn/laptop-moi',
                'https://ttcenter.com.vn/macbook-moi',
            ];
            $seen = [];
            $entries = [];
            $todayStr = Carbon::now($this->timezone)->format('Y-m-d H:i:s');
            $anyOk = false;

            foreach ($catalogPages as $catUrl) {
                try {
                    $res = Http::withoutVerifying()
                        ->withHeaders([
                            'User-Agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
                            'Accept'          => 'text/html,application/xhtml+xml,*/*;q=0.8',
                            'Accept-Language' => 'vi-VN,vi;q=0.9',
                        ])
                        ->timeout(25)
                        ->get($catUrl);

                    if (!$res->successful()) {
                        continue;
                    }
                    $anyOk = true;
                    $html = (string) $res->body();

                    if (preg_match_all('/href=["\'](https?:\/\/ttcenter\.com\.vn\/[^"\'?#]+|\/[^"\'?#]+)["\']/i', $html, $hm)) {
                        foreach ($hm[1] as $rawHref) {
                            $full = (strpos($rawHref, '/') === 0)
                                ? 'https://ttcenter.com.vn' . $rawHref
                                : $rawHref;
                            $full = rtrim($full, '/');
                            if (isset($seen[$full])) {
                                continue;
                            }
                            $seen[$full] = true;
                            $entries[] = ['loc' => $full, 'lastmod' => $todayStr];
                        }
                    }
                } catch (\Exception $e) {
                    continue;
                }
            }

            // Bổ sung thêm sitemap.xml (giữ nguyên lastmod cũ 2024 để chỉ khớp mã đã có trên DB TH, không đưa đời cũ vào crawl_new_laptops)
            $xml = $this->downloadXml('https://ttcenter.com.vn/sitemap.xml', 15);
            if ($xml !== null) {
                $anyOk = true;
                foreach ($this->parseUrlsetXml($xml) as $e) {
                    $u = rtrim($e['loc'], '/');
                    if (!isset($seen[$u])) {
                        $seen[$u] = true;
                        $entries[] = $e;
                    }
                }
            }

            return $anyOk ? $entries : null;
        }

        if ($type === 'hacom_index') {
            $xml = $this->downloadXml($url);
            if ($xml === null) {
                return null;
            }
            $children = array_values(array_filter($this->parseSitemapIndexLocs($xml), function ($u) {
                return (bool) preg_match('/sitemap-product-\d+\.xml$/i', $u);
            }));
            // Sắp xếp số lớn (mới nhất) lên trước
            usort($children, function ($a, $b) {
                preg_match('/(\d+)\.xml$/', $a, $ma);
                preg_match('/(\d+)\.xml$/', $b, $mb);
                return ((int) ($mb[1] ?? 0)) <=> ((int) ($ma[1] ?? 0));
            });
            $picked = array_slice($children, 0, $hacomFiles);
            $entries = [];
            foreach ($picked as $childUrl) {
                $cXml = $this->downloadXml($childUrl, 15);
                if ($cXml !== null) {
                    $entries = array_merge($entries, $this->parseUrlsetXml($cXml));
                }
                usleep(120000);
            }
            return $entries;
        }

        return null;
    }

    private function downloadXml($url, $timeout = 25)
    {
        try {
            $res = Http::withoutVerifying()
                ->withHeaders([
                    'User-Agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
                    'Accept'          => 'application/xml,text/xml,*/*;q=0.8',
                    'Accept-Encoding' => 'gzip, deflate',
                ])
                ->timeout($timeout)
                ->get($url);

            if (!$res->successful()) {
                return null;
            }
            $body = (string) $res->body();
            if ($body === '' || (stripos($body, '<urlset') === false && stripos($body, '<sitemapindex') === false)) {
                return null;
            }
            return $body;
        } catch (\Exception $e) {
            return null;
        }
    }

    private function parseSitemapIndexLocs($xml)
    {
        $locs = [];
        if (preg_match_all('/<loc>\s*(?:<!\[CDATA\[)?(.*?)(?:\]\]>)?\s*<\/loc>/is', $xml, $m)) {
            foreach ($m[1] as $raw) {
                $u = trim(html_entity_decode($raw, ENT_QUOTES | ENT_XML1, 'UTF-8'));
                if ($u !== '') {
                    $locs[] = $u;
                }
            }
        }
        return array_values(array_unique($locs));
    }

    /**
     * Bóc từng block <url> bằng regex gọn nhẹ (nhanh và ăn ít RAM hơn SimpleXML/DOM trên file XML 5MB)
     */
    private function parseUrlsetXml($xml)
    {
        $entries = [];
        if (preg_match_all('/<url\b[^>]*>(.*?)<\/url>/is', $xml, $blocks)) {
            foreach ($blocks[1] as $block) {
                if (!preg_match('/<loc>\s*(?:<!\[CDATA\[)?(.*?)(?:\]\]>)?\s*<\/loc>/is', $block, $lm)) {
                    continue;
                }
                $loc = trim(html_entity_decode($lm[1], ENT_QUOTES | ENT_XML1, 'UTF-8'));
                if ($loc === '') {
                    continue;
                }
                $lastmod = null;
                if (preg_match('/<lastmod>\s*(.*?)\s*<\/lastmod>/is', $block, $dm)) {
                    $ts = strtotime(trim($dm[1]));
                    if ($ts) {
                        $lastmod = date('Y-m-d H:i:s', $ts);
                    }
                }
                $entries[] = ['loc' => $loc, 'lastmod' => $lastmod];
            }
        }
        return $entries;
    }
}
