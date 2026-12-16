<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use App\Support\CrawlLaptopFilter;
use Carbon\Carbon;
use DOMDocument;
use DOMXPath;

class UpdateCrawlData extends Command
{
    protected $signature = 'crawl:update
                            {--test : Chỉ chạy test 1 sản phẩm}
                            {--type= : Chế độ chạy (vd: --type=today để chạy lại toàn bộ link trong ngày hôm nay theo mốc thời gian mới)}
                            {--reset-today : Tạo lại mốc mới cho --type=today để chạy lại thêm 1 vòng nữa trong ngày}
                            {--limit=10 : Số lượng link cập nhật mỗi lượt}
                            {--dealer= : Chỉ cập nhật 1 hoặc nhiều domain cách nhau dấu phẩy (vd: ankhang.vn,phucanh.vn)}
                            {--sku= : Chỉ cập nhật các link thuộc 1 mã SP cụ thể}
                            {--force : Bỏ qua điều kiện thời gian (ép cập nhật lại ngay)}
                            {--no-skip : Bỏ qua Circuit Breaker}';

    protected $description = 'Cập nhật giá, tình trạng tồn kho & chi nhánh còn hàng hàng ngày cho toàn bộ 14 đại lý (Lưu lịch sử JSON GMT+7)';

    private $timezone = 'Asia/Ho_Chi_Minh';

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
        $isTest = (bool) $this->option('test');
        $type = strtolower(trim((string) $this->option('type')));
        $resetToday = (bool) $this->option('reset-today');
        $limit = $isTest ? 1 : max(1, (int) $this->option('limit'));
        $dealerOpt = trim((string) $this->option('dealer'));
        $skuFilter = trim((string) $this->option('sku'));
        $force = (bool) $this->option('force');
        $noSkip = (bool) $this->option('no-skip');

        // Khóa chống chạy chồng tiến trình khi crontab gọi mỗi phút
        $lockFile = storage_path('framework/cache/crawl_update.lock');
        $lockFp = @fopen($lockFile, 'c+');
        if (!$isTest && $lockFp && !@flock($lockFp, LOCK_EX | LOCK_NB)) {
            $this->warn("⏳ Một tiến trình crawl:update khác đang chạy. Bỏ qua lượt này.");
            @fclose($lockFp);
            return 0;
        }

        try {
            $now = Carbon::now($this->timezone);
            $today = Carbon::today($this->timezone);

            // Tự động đối soát SP mới tạo trên web Thanh Hương (tối đa 1 lần / 10 phút) để chuyển từ crawl_new_laptops -> crawl_products
            if (!$isTest && !Cache::has('crawl_new_laptops_reconcile_lock')) {
                Cache::put('crawl_new_laptops_reconcile_lock', 1, now()->addMinutes(10));
                try {
                    $rec = CrawlLaptopFilter::reconcileNewLaptops(null, $now);
                    if ($rec['promoted'] > 0) {
                        $this->info("🔄 Tự động chuyển {$rec['promoted']} SP mới tạo sang bảng crawl_products!");
                    }
                } catch (\Throwable $e) {
                    // Bỏ qua nếu hosting chưa chạy migration crawl_new_laptops
                }
            }

            // Chế độ --type=today: lưu mốc thời gian bắt đầu vòng chạy lại trong ngày (tự động quét hết 1 vòng toàn bộ link rồi dừng, không lặp vô hạn)
            $todayCutoff = null;
            if ($type === 'today') {
                $cutoffKey = 'crawl_update_today_cutoff_' . $now->format('Y-m-d');
                if ($resetToday || !Cache::has($cutoffKey)) {
                    // Lùi 1 giây để đảm bảo các link cập nhật trước thời điểm bấm lệnh đều nhỏ hơn mốc cutoff
                    $todayCutoff = $now->copy()->subSecond()->format('Y-m-d H:i:s');
                    Cache::put($cutoffKey, $todayCutoff, $now->copy()->endOfDay());
                    $this->info("🔁 Khởi tạo vòng chạy lại --type=today mới (Mốc: {$todayCutoff})");
                } else {
                    $todayCutoff = (string) Cache::get($cutoffKey);
                }
            }

            $modeLabel = $type === 'today' ? "TYPE=TODAY (mốc < {$todayCutoff})" : ($force ? 'FORCE' : 'DAILY');
            $this->info("🚀 Bắt đầu Cập nhật Giá, Tồn kho & Chi nhánh (GMT+7 | {$modeLabel} | Limit: {$limit})...");

            $allowedDealers = [];
            if ($dealerOpt !== '') {
                $allowedDealers = array_values(array_filter(array_map('trim', explode(',', strtolower($dealerOpt)))));
            }

            // Ưu tiên cập nhật trước các sản phẩm đang CÒN TỒN KHO Thanh Hương (sl_inventory > 0)
            $query = DB::table('crawl_products')
                ->leftJoin('configs', 'crawl_products.config_id', '=', 'configs.id')
                ->select('crawl_products.*', DB::raw('COALESCE(configs.sl_inventory, 0) as th_inventory'))
                ->whereNotNull('crawl_products.link')
                ->where('crawl_products.link', '!=', '');

            if ($skuFilter !== '') {
                $query->where('crawl_products.masanpham', $skuFilter);
            } elseif ($type === 'today' && $todayCutoff !== null) {
                $query->where(function ($q) use ($todayCutoff) {
                    $q->whereNull('crawl_products.updated_at')
                      ->orWhere('crawl_products.updated_at', '<', $todayCutoff);
                });
            } elseif (!$force) {
                $query->whereDate('crawl_products.updated_at', '<', $today);
            }

            if (!empty($allowedDealers)) {
                $query->whereIn('crawl_products.domain', $allowedDealers);
            }

            if ($type === 'today') {
                $remainingCount = (clone $query)->count();
                $totalAll = DB::table('crawl_products')->whereNotNull('link')->where('link', '!=', '')->count();
                $this->line("📊 Tiến độ --type=today: còn lại {$remainingCount} / {$totalAll} links cần cập nhật lại.");
            }

            $itemsToUpdate = $query
                ->orderByRaw('CASE WHEN COALESCE(configs.sl_inventory, 0) > 0 THEN 0 ELSE 1 END ASC')
                ->orderBy('crawl_products.updated_at', 'asc')
                ->limit($limit)
                ->get();

            if ($itemsToUpdate->isEmpty()) {
                if ($type === 'today') {
                    $this->info("✅ Đã cập nhật lại XONG TOÀN BỘ links cho vòng --type=today (mốc {$todayCutoff})! Dùng thêm --reset-today nếu muốn chạy thêm vòng mới.");
                } else {
                    $this->info("✅ Tất cả " . DB::table('crawl_products')->count() . " links đều đã được cập nhật hôm nay!");
                }
                return 0;
            }

            foreach ($itemsToUpdate as $item) {
                $this->info("--------------------------------------------------");
                $this->info("🔍 Đang quét: [{$item->domain}] - ID: {$item->id} | Mã: {$item->masanpham} (Kho TH: {$item->th_inventory})");
                $this->line("🌐 Link: {$item->link}");

                if ($this->isDomainTemporarilySkipped($item->domain, $noSkip)) {
                    $this->warn("   [CB-Skip] Tạm bỏ qua {$item->domain} (đang lỗi/chặn bot 45 phút).");
                    DB::table('crawl_products')->where('id', $item->id)->update(['updated_at' => $now]);
                    continue;
                }

                $res = $this->httpGet($item->link);

                if ($res['blocked']) {
                    $this->warn("   [!] Web bật chống bot/Cloudflare (HTTP {$res['status']}). Bỏ qua.");
                    $this->recordDomainResult($item->domain, false, 'cf_block_' . $res['status']);
                    DB::table('crawl_products')->where('id', $item->id)->update(['updated_at' => $now]);
                    continue;
                }

                if (!$res['ok']) {
                    $err = $res['error'] ?: ('HTTP ' . $res['status']);
                    $this->error("   [X] Lỗi truy cập ({$err}).");
                    if ($res['status'] === 0 || $res['status'] >= 500 || $res['status'] === 403) {
                        $this->recordDomainResult($item->domain, false, $err);
                    }
                    // Nếu link 404 (đại lý xóa sản phẩm) thì ghi nhận rõ vào note
                    $upd = ['updated_at' => $now];
                    if ($res['status'] === 404) {
                        $upd['note'] = 'Hết hàng / Link 404';
                    }
                    DB::table('crawl_products')->where('id', $item->id)->update($upd);
                    continue;
                }

                $this->recordDomainResult($item->domain, true);
                $parsed = $this->parseProductDetail($item->domain, $res['body']);

                if ($parsed['price'] > 0 || $parsed['name'] !== '' || $parsed['note'] !== '') {
                    $this->line("   [V] Tên: " . ($parsed['name'] ?: 'Giữ nguyên'));
                    $this->line("   [V] Giá cào: " . ($parsed['price'] > 0 ? number_format($parsed['price']) . 'đ' : 'Liên hệ / Giữ nguyên'));
                    $this->line("   [V] Tình trạng: " . ($parsed['note'] ?: 'Không xác định'));

                    // 1. Lịch sử biến động giá JSON (old_price) theo GMT+7
                    $history = [];
                    if (!empty($item->old_price)) {
                        $decoded = json_decode($item->old_price, true);
                        if (is_array($decoded)) {
                            $history = $decoded;
                        }
                    }

                    if (empty($history) && (int) $item->price > 0) {
                        $history[] = [
                            'price' => (int) $item->price,
                            'date'  => Carbon::parse($item->created_at ?? $item->updated_at ?? $now)->timezone($this->timezone)->format('Y-m-d H:i:s'),
                        ];
                    }

                    if ($parsed['price'] > 0 && (int) $item->price !== (int) $parsed['price']) {
                        $history[] = [
                            'price' => (int) $parsed['price'],
                            'date'  => $now->format('Y-m-d H:i:s'),
                        ];
                    }

                    // 2. Cập nhật DB
                    $updateData = ['updated_at' => $now];

                    if (!empty($history)) {
                        $updateData['old_price'] = json_encode($history, JSON_UNESCAPED_UNICODE);
                    }
                    if ($parsed['price'] > 0) {
                        $updateData['price'] = $parsed['price'];
                    }
                    if ($parsed['name'] !== '') {
                        $updateData['name'] = $parsed['name'];
                    }
                    if ($parsed['note'] !== '') {
                        $updateData['note'] = $parsed['note'];
                    }

                    DB::table('crawl_products')->where('id', $item->id)->update($updateData);
                    $this->info("   ✅ Cập nhật thành công!");
                } else {
                    DB::table('crawl_products')->where('id', $item->id)->update(['updated_at' => $now]);
                    $this->error("   [X] Không bóc tách được dữ liệu (Có thể hết hàng xóa link hoặc web đổi giao diện).");
                }

                usleep(rand(450000, 1100000));
            }

            $this->info("🎉 Xong lượt cập nhật!");
            return 0;
        } finally {
            if ($lockFp) {
                @flock($lockFp, LOCK_UN);
                @fclose($lockFp);
            }
        }
    }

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
            $this->warn("   [CB] Tạm nghỉ {$domain} trong 45 phút sau {$fails} lần lỗi/chặn liên tiếp.");
        }
    }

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

    private function loadXPath($html)
    {
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $cleanHtml = preg_replace('/<meta[^>]+charset=[^>]+>/i', '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">', (string) $html, 1);
        if (stripos($cleanHtml, 'charset=utf-8') === false) {
            $cleanHtml = '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">' . $cleanHtml;
        }
        @$dom->loadHTML($cleanHtml);
        libxml_clear_errors();
        return new DOMXPath($dom);
    }

    /**
     * Hàm bóc tách HTML TRONG TRANG CHI TIẾT (Hỗ trợ đầy đủ 14 đại lý: Giá + Tồn kho + Chi nhánh còn hàng)
     */
    private function parseProductDetail($domain, $html)
    {
        $result = ['name' => '', 'price' => 0, 'note' => '', 'in_stock' => null, 'branches' => []];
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
            // TGDD đã chuyển Next.js App Router -> đọc JSON-LD @type: Product (giá + InStock/OutOfStock cực chuẩn)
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

            // Bóc tách từng chi nhánh cụ thể ở Miền Bắc & Miền Nam
            $branches = [];
            foreach (["//div[@id='js-mien-bac']//a", "//div[@id='js-mien-nam']//a"] as $xpq) {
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
                $result['in_stock'] = false;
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

            $statusNode = $xpath->query("//span[@class='product-info']/b[contains(@class, 'red')] | //span[@class='product-info']")->item(0);
            $statusText = $statusNode ? $this->cleanText($statusNode->nodeValue) : '';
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

            // Đọc store_name_mapping mới nhất từ HTML (fallback map mặc định)
            $storeMap = $this->ankhangStoreMap;
            if (preg_match('/store_name_mapping\s*=\s*\{([^}]+)\}/s', $html, $mm)) {
                if (preg_match_all("/['\"](K\d+)['\"]\s*:\s*['\"]([^'\"]+)['\"]/u", $mm[1], $pairs, PREG_SET_ORDER)) {
                    foreach ($pairs as $pair) {
                        $storeMap[$pair[1]] = $this->cleanBranchName($pair[2]);
                    }
                }
            }

            // Gọi ERP API tồn kho từng showroom thực tế của An Khang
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
            if (preg_match('/\\\\"price\\\\"\s*:\s*(\d{7,9})|"price"\s*:\s*(\d{7,9})/', $html, $pm)) {
                $result['price'] = (int) ($pm[1] ?: $pm[2]);
            }
            if ($result['price'] <= 0) {
                $pNode = $xpath->query("//*[contains(@class,'detail-price') or contains(@class,'box-price')]//*[not(self::del)]")->item(0);
                if ($pNode) {
                    $result['price'] = $this->extractPrice($pNode->nodeValue);
                }
            }

            // Đọc chi nhánh còn hàng trực tiếp từ Next.js streamed DOM (data-available="1")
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
                $rscInStock = (strtolower($sm[1] ?: $sm[2]) === 'true');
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

            if (preg_match('/Trạng thái\s*:?\s*([^<\n]+)/iu', $html, $sm)) {
                $st = $this->cleanText(strip_tags($sm[1]));
                if (stripos($st, 'còn hàng') !== false) {
                    $result['in_stock'] = true;
                } elseif (stripos($st, 'hết hàng') !== false || stripos($st, 'liên hệ') !== false) {
                    $result['in_stock'] = false;
                }
            }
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
            if ($xpath->query("//*[contains(@class,'text-error') and contains(.,'Hết hàng')]")->length > 0) {
                $result['in_stock'] = false;
            }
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

        // Chuẩn hóa chuỗi note thống nhất với giao diện crawl.blade.php & crawl_detail.blade.php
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

                $img = $node['image'] ?? '';
                if (is_array($img)) {
                    $img = isset($img['url']) ? $img['url'] : (isset($img[0]) ? (is_array($img[0]) ? ($img[0]['url'] ?? '') : $img[0]) : '');
                }

                return [
                    'name'         => (string) ($node['name'] ?? ''),
                    'sku'          => (string) ($node['sku'] ?? ($node['mpn'] ?? '')),
                    'image'        => is_string($img) ? trim($img) : '',
                    'price'        => $price,
                    'availability' => $availability,
                ];
            }
        }

        return null;
    }

    /**
     * Hàm dùng chung cho CrawlSitemapDealers (--stage=detail):
     * Tải trang chi tiết sản phẩm chưa có trên DB, bóc Giá + Tồn kho chi nhánh + Ảnh + SKU + Thông số nhanh.
     */
    public function fetchDetailWithMetadata($domain, $url)
    {
        $res = $this->httpGet($url, [], 15);
        if (!$res['ok']) {
            return [
                'ok'            => false,
                'status'        => (int) $res['status'],
                'blocked'       => (bool) $res['blocked'],
                'error'         => (string) ($res['error'] ?: ('HTTP ' . $res['status'])),
                'name'          => '',
                'price'         => 0,
                'note'          => $res['blocked'] ? ('Web chặn bot (HTTP ' . $res['status'] . ')') : ('Lỗi tải trang (HTTP ' . $res['status'] . ')'),
                'in_stock'      => null,
                'branches'      => [],
                'image'         => '',
                'sku'           => '',
                'specs_summary' => '',
            ];
        }

        $html = $res['body'];
        $parsed = $this->parseProductDetail($domain, $html);
        $ld = $this->extractJsonLdProduct($html);

        // 1. Lấy ảnh đại diện (JSON-LD -> og:image)
        $image = ($ld && !empty($ld['image'])) ? $ld['image'] : '';
        if ($image === '' && preg_match('/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $im)) {
            $image = trim($im[1]);
        } elseif ($image === '' && preg_match('/<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:image["\']/i', $html, $im)) {
            $image = trim($im[1]);
        }
        if ($image !== '' && strpos($image, '//') === 0) {
            $image = 'https:' . $image;
        }

        // 2. Lấy SKU chuẩn hãng (ưu tiên trích từ tiêu đề/slug trước để không bị dính mã nội bộ ERP như 00933702, NBLN1200, 0220042104231)
        $sku = CrawlLaptopFilter::extractSkuCandidate($url, $parsed['name'] ?? '');
        if ($sku === '' && $ld && !empty($ld['sku'])) {
            $ldSku = strtoupper(trim((string) $ld['sku']));
            $isDealerInternalCode = (bool) preg_match('/^(\d{5,}|NB[A-Z]{2}\d+|LT[A-Z]{2}\d+|LAP\.[A-Z0-9\.]+)$/i', $ldSku);
            if (!$isDealerInternalCode && CrawlLaptopFilter::isPlausibleSkuToken($ldSku)) {
                $sku = $ldSku;
            }
        }
        if ($sku === '' && preg_match('/(?:Mã\s*(?:SP|sản\s*phẩm|hàng)|Part\s*Number|SKU)\s*[:：]\s*([A-Z0-9][A-Z0-9\-\.\/]{4,24})/iu', strip_tags($html), $sm)) {
            $cand = strtoupper(trim($sm[1]));
            $isDealerInternalCode = (bool) preg_match('/^(\d{5,}|NB[A-Z]{2}\d+|LT[A-Z]{2}\d+)$/i', $cand);
            if (!$isDealerInternalCode && CrawlLaptopFilter::isPlausibleSkuToken($cand)) {
                $sku = $cand;
            }
        }

        // 3. Tóm tắt thông số nhanh từ tiêu đề + meta description (0 AI token)
        $metaDesc = '';
        if (preg_match('/<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $dm)) {
            $metaDesc = $this->cleanText($dm[1]);
        }
        $specsSummary = $this->extractQuickSpecsSummary(($parsed['name'] ?? '') . ' ' . $metaDesc);

        return [
            'ok'            => true,
            'status'        => (int) $res['status'],
            'blocked'       => false,
            'error'         => '',
            'name'          => (string) ($parsed['name'] ?? ''),
            'price'         => (int) ($parsed['price'] ?? 0),
            'note'          => (string) ($parsed['note'] ?? ''),
            'in_stock'      => $parsed['in_stock'],
            'branches'      => $parsed['branches'] ?? [],
            'image'         => substr($image, 0, 490),
            'sku'           => substr($sku, 0, 115),
            'specs_summary' => $specsSummary,
        ];
    }

    /**
     * Tóm tắt nhanh CPU / RAM / SSD / VGA / Màn hình từ tên & meta description để admin đánh giá nhanh.
     */
    private function extractQuickSpecsSummary($text)
    {
        $parts = [];
        $t = (string) $text;

        if (preg_match('/((?:Intel\s*)?Core\s*(?:Ultra\s*[579]\s*[0-9]{3}[A-Z]{0,2}|[3579]\s*[0-9]{3}[A-Z]{0,2}|i[3579][-\s]?[0-9]{4,5}[A-Z]{0,2})|Ryzen\s*(?:AI\s*)?[3579]\s*(?:HX\s*)?[0-9]{3,4}[A-Z]{0,2}|Apple\s*M[1-5](?:\s*(?:Pro|Max|Ultra))?|Snapdragon\s*X\s*(?:Elite|Plus)?)/i', $t, $m)) {
            $parts[] = 'CPU: ' . trim(preg_replace('/\s+/', ' ', $m[1]));
        }
        if (preg_match('/\b(8|12|16|24|32|36|48|64|96|128)\s*GB(?:\s*(?:DDR[45]|LPDDR[45]X?))?/i', $t, $m)) {
            $parts[] = 'RAM: ' . strtoupper(preg_replace('/\s+/', '', $m[0]));
        }
        if (preg_match('/\b(256GB|512GB|1TB|2TB|4TB)(?:\s*(?:SSD|NVMe))?/i', $t, $m)) {
            $parts[] = 'SSD: ' . strtoupper(trim($m[1]));
        }
        if (preg_match('/\b(RTX\s*[0-9]{4}(?:\s*Ti)?(?:\s*\d+GB)?|GTX\s*[0-9]{4}|Radeon\s*RX\s*[0-9]{4}[A-Z]?|Intel\s*Arc)/i', $t, $m)) {
            $parts[] = 'VGA: ' . trim(preg_replace('/\s+/', ' ', $m[1]));
        }
        if (preg_match('/\b(13(?:\.[0-6])?|14(?:\.[0-5])?|15(?:\.[36])?|16(?:\.[0-2])?|17(?:\.[03])?|18)\s*(?:inch|")(?:\s*(?:OLED|WUXGA|WQXGA|QHD\+?|2\.8K|2\.5K|3K|4K|FHD\+?|IPS))?(?:\s*\d{2,3}Hz)?/i', $t, $m)) {
            $parts[] = 'Màn: ' . trim(preg_replace('/\s+/', ' ', $m[0]));
        }

        return implode(' | ', $parts);
    }

    private function cleanBranchName($text)
    {
        $text = $this->cleanText($text);
        if ($text === '') {
            return '';
        }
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
}
