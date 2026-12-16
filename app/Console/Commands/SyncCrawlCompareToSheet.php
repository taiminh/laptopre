<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Model\Config;
use App\Model\CrawlProduct;
use App\Support\CrawlLaptopFilter;
use Google_Client;
use Google_Service_Sheets;
use Google_Service_Sheets_ValueRange;
use Google_Service_Sheets_ClearValuesRequest;
use Google_Service_Sheets_BatchUpdateSpreadsheetRequest;
use Carbon\Carbon;

class SyncCrawlCompareToSheet extends Command
{
    protected $signature = 'sheet:sync-crawl 
                            {--base-url=https://laptopre.vn : Domain gốc để tạo link xem Biểu đồ trên web}';

    protected $description = 'Đồng bộ /crawl-compare (14 đại lý) về Sheet: Cột A-D Merge, E-R (14 Đại lý: Giá số ở trên + Link RichText & Full lịch sử ở dưới), S-U ngoài cùng (Phân tích giá, Biểu đồ, Giờ).';

    public function handle()
    {
        DB::disableQueryLog();

        $spreadsheetId = '1hL7RdPjRLmXl4giveb5rMeXtH_yoAe9Dz0QmxkgwXBQ';
        $baseUrl       = $this->resolveBaseUrl($this->option('base-url'));

        $domains = [
            'mega.com.vn'       => 'Mega',
            'thegioididong.com' => 'TGDD',
            'fptshop.com.vn'    => 'FPT Shop',
            'anphatpc.com.vn'   => 'An Phát',
            'phucanh.vn'        => 'Phúc Anh',
            'laptopworld.vn'    => 'LaptopWorld',
            'ankhang.vn'        => 'An Khang',
            'laptop88.vn'       => 'Laptop88',
            'ttcenter.com.vn'   => 'T&T Center',
            'laptop365.vn'      => 'Laptop365',
            'thinkpro.vn'       => 'ThinkPro',
            'gearvn.com'        => 'GearVN',
            'hacom.vn'          => 'HACOM',
            'phanquang.com.vn'  => 'Phan Quang',
        ];
        $domainKeys     = array_keys($domains);
        $dealerCount    = count($domains);
        $dealerStartCol = 4;                         // Cột E (index 4)
        $dealerEndCol   = $dealerStartCol + $dealerCount; // 18 (exclusive -> cột R là 17)
        $chartColIdx    = $dealerEndCol + 1;         // Cột T (index 19)
        $totalCols      = $dealerEndCol + 3;         // 21 cột (A -> U)

        $this->info('🚀 Đang truy vấn dữ liệu chuẩn crawl-compare (Sắp xếp tồn kho giảm dần)...');

        try {
            // =========================================================
            // 1. LẤY DANH SÁCH CONFIGS SẮP XẾP THEO TỒN KHO GIẢM DẦN
            // =========================================================
            $configs = Config::with(['color.product.promotion', 'color.product.gift'])
                ->whereNotNull('masanpham')
                ->where('masanpham', '!=', '')
                ->whereExists(function ($q) {
                    $q->select(DB::raw(1))
                      ->from('crawl_products')
                      ->whereRaw('crawl_products.config_id = configs.id');
                })
                ->orderBy('sl_inventory', 'desc')
                ->orderBy('id', 'desc')
                ->get();

            if ($configs->isEmpty()) {
                $this->warn('⚠️ Không tìm thấy sản phẩm nào khớp với bảng crawl_products.');
                return 0;
            }

            $grouped   = [];
            $configIds = [];

            foreach ($configs as $config) {
                $msp = trim($config->masanpham);
                if ($msp === '' || isset($grouped[$msp])) {
                    continue;
                }

                $configIds[] = $config->id;
                $prodObj     = ($config->color && $config->color->product) ? $config->color->product : null;
                $thPricing   = CrawlLaptopFilter::calculateThanhHuongPrice($config, $prodObj);
                $thPrice     = (float) $thPricing['effective'];

                $grouped[$msp] = [
                    'config_id'    => $config->id,
                    'masanpham'    => $msp,
                    'name'         => (string) $config->name,
                    'sl_inventory' => (int) ($config->sl_inventory ?? 0),
                    'th_price'     => $thPrice,
                    'has_warning'  => false,
                ];

                foreach ($domains as $dKey => $dName) {
                    $grouped[$msp][$dKey]           = [];
                    $grouped[$msp]['warn_' . $dKey] = false;
                }
            }

            // =========================================================
            // 2. FETCH CRAWL_PRODUCTS THEO CHUNK
            // =========================================================
            $mspList       = array_keys($grouped);
            $crawlItemsMap = [];

            foreach (array_chunk($mspList, 400) as $mspChunk) {
                $rows = CrawlProduct::whereIn('masanpham', $mspChunk)->get();
                foreach ($rows as $r) {
                    $crawlItemsMap[$r->id] = $r;
                }
            }

            $idToMsp = [];
            foreach ($grouped as $mspKey => $gItem) {
                $idToMsp[$gItem['config_id']] = $mspKey;
            }
            foreach (array_chunk($configIds, 400) as $idChunk) {
                $rows = CrawlProduct::whereIn('config_id', $idChunk)->get();
                foreach ($rows as $r) {
                    if (!isset($crawlItemsMap[$r->id])) {
                        $crawlItemsMap[$r->id] = $r;
                    }
                }
            }

            // =========================================================
            // 3. GỘP ĐẠI LÝ & ĐÁNH DẤU CẢNH BÁO TÔ HỒNG NHẠT
            // =========================================================
            $warningsRows   = [];
            $duplicateCheck = [];

            foreach ($crawlItemsMap as $item) {
                $msp = trim($item->masanpham);
                if (!isset($grouped[$msp]) && isset($idToMsp[$item->config_id])) {
                    $msp = $idToMsp[$item->config_id];
                }

                if (!isset($grouped[$msp]) || !array_key_exists($item->domain, $domains)) {
                    continue;
                }

                $grouped[$msp][$item->domain][] = $item;

                $errors    = [];
                $cPrice    = (float) $item->price;
                $basePrice = (float) $grouped[$msp]['th_price'];

                if ($cPrice > 0 && $cPrice < 10000000) {
                    $errors[] = 'Giá < 10 triệu (Dễ cào nhầm phụ kiện)';
                }
                if ($basePrice > 0 && $cPrice > 0 && abs($cPrice - $basePrice) >= 15000000) {
                    $errors[] = 'Lệch giá >= 15tr';
                }

                $cleanCode = strtolower(preg_replace('/[^a-z0-9]/i', '', str_ireplace('(Intel)', '', $msp)));
                $cleanName = strtolower(preg_replace('/[^a-z0-9]/i', '', (string) $item->name));
                if ($cleanCode !== '' && strpos($cleanName, $cleanCode) === false) {
                    $errors[] = 'Tên không chứa mã SP';
                }

                $dupKey = $msp . '_' . $item->domain;
                if (!isset($duplicateCheck[$dupKey])) {
                    $duplicateCheck[$dupKey] = 1;
                } else {
                    $errors[] = 'Trùng lặp đại lý';
                }

                if (!empty($errors)) {
                    $grouped[$msp]['has_warning']           = true;
                    $grouped[$msp]['warn_' . $item->domain] = true;

                    $warningsRows[] = [
                        $item->id,
                        "'" . $msp,
                        (int) $grouped[$msp]['sl_inventory'],
                        $domains[$item->domain] ?? $item->domain,
                        (string) $item->name,
                        $cPrice > 0 ? $cPrice : 'Liên hệ',
                        $basePrice > 0 ? $basePrice : '-',
                        implode(' | ', $errors),
                        (string) $item->link,
                    ];
                }
            }

            // =========================================================
            // 4. TẠO DỮ LIỆU 2 DÒNG / 1 SẢN PHẨM TRÊN TAB SoSanhGia
            // =========================================================
            $nowStr     = Carbon::now('Asia/Ho_Chi_Minh')->format('d/m/Y H:i');
            $sheetRows  = [];
            $inStockCnt = 0;
            $losingCnt  = 0;
            $winningCnt = 0;

            // Header động 21 cột (A -> U): A-D cố định, E-R là 14 đại lý, S-U ngoài cùng
            $sheetRows[] = array_merge(
                ['Mã SP', 'Tồn kho', 'Tên cấu hình', 'Thanh Hương'],
                array_values($domains),
                ['Phân tích giá', 'Biểu đồ Web', 'Cập nhật lúc']
            );

            $warningCellCoords    = [];
            $richLinkRequests     = []; // Danh sách gắn link trực tiếp cấp API (Không bao giờ lỗi #ERROR!)
            $currentSheetRowIndex = 1;  // Dòng 0 là Header, dữ liệu bắt đầu từ index 1 (tức dòng 2 trên Sheet)

            foreach ($grouped as $msp => $data) {
                $thPrice = (float) $data['th_price'];
                $inv     = (int) $data['sl_inventory'];
                if ($inv > 0) {
                    $inStockCnt++;
                }

                $minCompPrice        = null;
                $minCompName         = '';
                $minAnyCompPrice     = null;
                $minAnyCompName      = '';

                $topDealerCells    = [];
                $bottomDealerCells = [];

                foreach ($domainKeys as $dIdx => $dKey) {
                    $dName  = $domains[$dKey];
                    $items  = $data[$dKey];
                    $colIdx = $dealerStartCol + $dIdx; // E=4 .. R=17

                    if ($data['warn_' . $dKey]) {
                        $warningCellCoords[] = [
                            'startRow' => $currentSheetRowIndex,
                            'endRow'   => $currentSheetRowIndex + 2,
                            'startCol' => $colIdx,
                            'endCol'   => $colIdx + 1,
                        ];
                    }

                    if (empty($items)) {
                        $topDealerCells[]    = '';
                        $bottomDealerCells[] = '';
                        continue;
                    }

                    foreach ($items as $it) {
                        $cp = (float) $it->price;
                        if ($cp >= 10000000) {
                            $isOutStock = stripos((string) ($it->note ?? ''), 'Hết hàng') !== false;
                            if (!$isOutStock) {
                                if ($minCompPrice === null || $cp < $minCompPrice) {
                                    $minCompPrice = $cp;
                                    $minCompName  = $dName;
                                }
                            }
                            if ($minAnyCompPrice === null || $cp < $minAnyCompPrice) {
                                $minAnyCompPrice = $cp;
                                $minAnyCompName  = $dName;
                            }
                        }
                    }

                    // Tạo ô trên (giá số) + ô dưới (text lịch sử + cấu hình Rich Link không dùng công thức)
                    $dealerBuilt         = $this->buildSplitDealerCellWithRichLink($items);
                    $topDealerCells[]    = $dealerBuilt['top'];
                    $bottomDealerCells[] = $dealerBuilt['bottom_raw'];

                    if (!empty($dealerBuilt['runs'])) {
                        $richLinkRequests[] = [
                            'row'  => $currentSheetRowIndex + 1, // Dòng dưới
                            'col'  => $colIdx,
                            'text' => $dealerBuilt['bottom_clean'],
                            'runs' => $dealerBuilt['runs'],
                        ];
                    }
                }

                // Tô hồng nhạt ô Mã SP (Cột A) nếu có cảnh báo ở bất kỳ đại lý nào
                if ($data['has_warning']) {
                    $warningCellCoords[] = [
                        'startRow' => $currentSheetRowIndex,
                        'endRow'   => $currentSheetRowIndex + 2,
                        'startCol' => 0,
                        'endCol'   => 1,
                    ];
                }

                // Cột Phân tích giá (ngoài cùng sau 14 đại lý): ưu tiên so với ĐT đang còn hàng
                $statusText = 'Chưa có giá ĐT';
                $comparePrice = $minCompPrice !== null ? $minCompPrice : $minAnyCompPrice;
                $compareName  = $minCompPrice !== null ? $minCompName : ($minAnyCompName !== '' ? $minAnyCompName . ' (Hết hàng)' : '');

                if ($thPrice > 0 && $comparePrice !== null) {
                    $diffBest = $comparePrice - $thPrice;
                    if ($diffBest < 0) {
                        $losingCnt++;
                        $statusText = '🔻 ' . $compareName . ' rẻ hơn (-' . $this->formatShortMoney(abs($diffBest)) . ')';
                    } elseif ($diffBest > 0) {
                        $winningCnt++;
                        $statusText = '👑 TH Rẻ nhất (+' . $this->formatShortMoney($diffBest) . ')';
                    } else {
                        $winningCnt++;
                        $statusText = '⚖️ Bằng giá ' . $compareName;
                    }
                }

                // Cột Biểu đồ Web (Index = $chartColIdx) gắn Rich Link trực tiếp
                $detailUrl  = $baseUrl . '/crawl-detail?msp=' . rawurlencode($msp);
                $chartLabel = '📈 Biểu đồ';
                $richLinkRequests[] = [
                    'row'  => $currentSheetRowIndex,
                    'col'  => $chartColIdx,
                    'text' => $chartLabel,
                    'runs' => [[
                        'startIndex' => 0,
                        'format'     => [
                            'link'            => ['uri' => $detailUrl],
                            'foregroundColor' => ['red' => 0.145, 'green' => 0.388, 'blue' => 0.922],
                            'bold'            => true,
                            'underline'       => true,
                        ],
                    ]],
                ];

                // DÒNG TRÊN CỦA SẢN PHẨM
                $rowTop = array_merge([
                    "'" . $msp,                   // A (0): Mã SP
                    $inv,                         // B (1): Tồn kho
                    $data['name'],                // C (2): Tên cấu hình
                    $thPrice > 0 ? $thPrice : '', // D (3): Giá Thanh Hương (số thực)
                ], $topDealerCells, [             // E -> K (4..10): Giá hiện tại 7 đại lý
                    $statusText,                  // L (11): Phân tích giá (ngoài cùng)
                    $chartLabel,                  // M (12): Biểu đồ Web
                    "'" . $nowStr,                // N (13): Cập nhật lúc
                ]);

                // DÒNG DƯỚI CỦA SẢN PHẨM (A->D và L->N để trống cho lệnh Merge 2 ô; E->K chứa Link + Full lịch sử)
                $rowBottom = array_merge([
                    '', '', '', '',
                ], $bottomDealerCells, [
                    '', '', '',
                ]);

                $sheetRows[] = $rowTop;
                $sheetRows[] = $rowBottom;

                $currentSheetRowIndex += 2;
            }

            $totalProducts  = count($grouped);
            $totalSheetRows = count($sheetRows);

            // =========================================================
            // 5. ĐẨY LÊN GOOGLE SHEETS, MERGE Ô, GẮN RICH LINK & TÔ HỒNG
            // =========================================================
            $this->info("⏳ Đang đồng bộ {$totalProducts} sản phẩm ({$totalSheetRows} dòng) lên Google Sheets...");

            $client = new Google_Client();
            $client->setApplicationName('Sync Laptopre Crawl Compare To Sheet');
            $client->setScopes([\Google\Service\Sheets::SPREADSHEETS]);
            $client->setAuthConfig(storage_path('app/google-credentials.json'));

            $service     = new Google_Service_Sheets($client);
            $sheetMap    = $this->ensureTabsExist($service, $spreadsheetId, ['SoSanhGia', 'CanhBaoLoi', 'LichSuSync']);
            $mainSheetId = $sheetMap['SoSanhGia'];
            $warnSheetId = $sheetMap['CanhBaoLoi'];

            // Mở rộng số dòng & cột lưới trước khi ghi (đủ 21 cột A->U)
            $this->ensureSheetGridSize($service, $spreadsheetId, $mainSheetId, $totalSheetRows, $totalCols);

            // Hủy toàn bộ Merge cũ & Reset màu nền cũ trên SoSanhGia (21 cột đã bao trọn cả 14 cột cũ A->N lẫn 21 cột mới A->U)
            $this->resetSheetMergesAndBackgrounds($service, $spreadsheetId, $mainSheetId, $totalSheetRows, $totalCols);

            // Clear & Ghi dữ liệu theo từng đợt 500 dòng (dùng đúng cột cuối theo $totalCols để không bao giờ vượt grid columnCount)
            $lastColLetter = $this->colIndexToLetter($totalCols - 1);
            $service->spreadsheets_values->clear($spreadsheetId, 'SoSanhGia!A1:' . $lastColLetter, new Google_Service_Sheets_ClearValuesRequest());
            $this->writeRowsInChunks($service, $spreadsheetId, 'SoSanhGia', $sheetRows, 500);

            // Ghi Tab CanhBaoLoi
            $warningSheetData = array_merge([[
                'ID Crawl', 'Mã SP', 'Tồn kho', 'Đại lý', 'Tên sản phẩm cào về', 'Giá cào', 'Giá Thanh Hương', 'Chi tiết lỗi', 'Link đối thủ'
            ]], $warningsRows);
            $this->ensureSheetGridSize($service, $spreadsheetId, $warnSheetId, count($warningSheetData), 9);
            $service->spreadsheets_values->clear($spreadsheetId, 'CanhBaoLoi!A1:Z', new Google_Service_Sheets_ClearValuesRequest());
            $this->writeRowsInChunks($service, $spreadsheetId, 'CanhBaoLoi', $warningSheetData, 500);

            // Định dạng chuẩn, Merge cột A-D & 3 cột cuối S-U, Tô hồng cảnh báo & Gắn Rich Text Hyperlink
            $this->info("🎨 Đang gộp ô (A-D, S-U cho {$dealerCount} đại lý), gắn Rich Hyperlink chuẩn không lỗi cú pháp và tô hồng cảnh báo...");
            $this->applyDataLayoutAndMerges(
                $service,
                $spreadsheetId,
                $mainSheetId,
                $totalProducts,
                $totalSheetRows,
                $dealerCount,
                $warningCellCoords,
                $richLinkRequests
            );
            $this->applyWarningSheetFormatting($service, $spreadsheetId, $warnSheetId, count($warningSheetData), 9);

            // Ghi Log
            $logSummary = "Đồng bộ {$totalProducts} SP / {$dealerCount} đại lý ({$totalSheetRows} dòng) | Còn kho: {$inStockCnt} | TH tốt nhất: {$winningCnt} | ĐT rẻ hơn: {$losingCnt} | Ô cảnh báo: " . count($warningsRows);
            $logBody = new Google_Service_Sheets_ValueRange([
                'values' => [[
                    Carbon::now('Asia/Ho_Chi_Minh')->format('d/m/Y H:i:s'),
                    $logSummary,
                    "Cron: sheet:sync-crawl ({$dealerCount} đại lý | RichLink chuẩn + Phân tích giá cột S)",
                ]]
            ]);
            $service->spreadsheets_values->append($spreadsheetId, 'LichSuSync!A:C', $logBody, [
                'valueInputOption' => 'USER_ENTERED',
            ]);

            $this->info('🎉 HOÀN TẤT! ' . $logSummary);

        } catch (\Exception $e) {
            $this->error('❌ Lỗi đồng bộ Crawl -> Sheet: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }

    /**
     * Xây dựng nội dung 2 tầng cho từng đại lý + cấu hình Rich Text Link (textFormatRuns)
     * Chỉ gắn link màu xanh vào đúng chữ "🔗 Xem sản phẩm", phần lịch sử bên dưới giữ nguyên chữ xám dễ nhìn!
     */
    private function buildSplitDealerCellWithRichLink(array $items)
    {
        // Trường hợp 1 bản ghi chuẩn
        if (count($items) === 1) {
            $item   = $items[0];
            $cPrice = (float) $item->price;
            $topVal = $cPrice > 0 ? $cPrice : 'Liên hệ';

            $linkText = '🔗 Xem sản phẩm';
            $firstLine = $linkText;
            if (!empty($item->note)) {
                $firstLine .= ' [' . trim($item->note) . ']';
            }

            $lines = [$firstLine];
            foreach ($this->extractFullHistoryLines($item->old_price, $cPrice) as $hl) {
                $lines[] = $hl;
            }

            $cleanText = implode("\n", $lines);
            $runs      = [];
            $validUrl  = $this->sanitizeHttpUrl($item->link);

            if ($validUrl !== null) {
                $linkCharLen = $this->utf16Length($linkText);
                $totalLen    = $this->utf16Length($cleanText);

                // Đoạn 1: Gắn link xanh vào đúng cụm "🔗 Xem sản phẩm"
                $runs[] = [
                    'startIndex' => 0,
                    'format'     => [
                        'link'            => ['uri' => $validUrl],
                        'foregroundColor' => ['red' => 0.145, 'green' => 0.388, 'blue' => 0.922],
                        'bold'            => true,
                        'underline'       => true,
                    ],
                ];

                // Đoạn 2: Từ sau chữ "🔗 Xem sản phẩm" (Note kho + Full lịch sử giá) không gạch chân, màu xám dễ đọc
                if ($totalLen > $linkCharLen) {
                    $runs[] = [
                        'startIndex' => $linkCharLen,
                        'format'     => [
                            'foregroundColor' => ['red' => 0.28, 'green' => 0.33, 'blue' => 0.41],
                            'bold'            => false,
                            'underline'       => false,
                        ],
                    ];
                }
            }

            return [
                'top'          => $topVal,
                'bottom_raw'   => "'" . $cleanText,
                'bottom_clean' => $cleanText,
                'runs'         => $runs,
            ];
        }

        // Trường hợp đại lý trùng nhiều link trên 1 mã SP: gắn Rich Link riêng cho từng dòng #1, #2...
        $chosenPrice = 0;
        $fullText    = '';
        $runs        = [];

        foreach ($items as $idx => $item) {
            if ($idx > 0) {
                $sep = "\n──────────\n";
                $runs[] = [
                    'startIndex' => $this->utf16Length($fullText),
                    'format'     => [
                        'foregroundColor' => ['red' => 0.60, 'green' => 0.65, 'blue' => 0.72],
                        'bold'            => false,
                        'underline'       => false,
                    ],
                ];
                $fullText .= $sep;
            }

            $cp = (float) $item->price;
            if ($chosenPrice == 0 && $cp > 0) {
                $chosenPrice = $cp;
            }

            $linkPart = '🔗 Xem SP #' . ($idx + 1);
            $pStr     = $cp > 0 ? (' (' . number_format($cp, 0, ',', '.') . ' đ)') : ' (Liên hệ)';
            $notePart = !empty($item->note) ? (' [' . trim($item->note) . ']') : '';

            $startPos = $this->utf16Length($fullText);
            $validUrl = $this->sanitizeHttpUrl($item->link);

            $fullText .= $linkPart;
            $afterLinkPos = $this->utf16Length($fullText);

            if ($validUrl !== null) {
                $runs[] = [
                    'startIndex' => $startPos,
                    'format'     => [
                        'link'            => ['uri' => $validUrl],
                        'foregroundColor' => ['red' => 0.145, 'green' => 0.388, 'blue' => 0.922],
                        'bold'            => true,
                        'underline'       => true,
                    ],
                ];
            }

            $restLines = [$pStr . $notePart];
            foreach ($this->extractFullHistoryLines($item->old_price, $cp) as $hl) {
                $restLines[] = $hl;
            }
            $restStr = implode("\n", $restLines);

            if ($restStr !== '') {
                $runs[] = [
                    'startIndex' => $afterLinkPos,
                    'format'     => [
                        'foregroundColor' => ['red' => 0.28, 'green' => 0.33, 'blue' => 0.41],
                        'bold'            => false,
                        'underline'       => false,
                    ],
                ];
                $fullText .= $restStr;
            }
        }

        return [
            'top'          => $chosenPrice > 0 ? $chosenPrice : 'Liên hệ',
            'bottom_raw'   => "'" . $fullText,
            'bottom_clean' => $fullText,
            'runs'         => $runs,
        ];
    }

    /**
     * Tính độ dài chuỗi theo chuẩn UTF-16 code units của Google Sheets API (xử lý chuẩn cả icon Emoji 🔗, 📈)
     */
    private function utf16Length($str)
    {
        $utf16 = mb_convert_encoding((string) $str, 'UTF-16BE', 'UTF-8');
        return (int) (strlen($utf16) / 2);
    }

    private function sanitizeHttpUrl($url)
    {
        $url = trim((string) $url);
        if ($url === '' || $url === '#') {
            return null;
        }
        if (stripos($url, 'http://') !== 0 && stripos($url, 'https://') !== 0) {
            return null;
        }
        return str_replace(' ', '%20', $url);
    }

    /**
     * Xuất FULL 100% các mốc lịch sử giá trong JSON old_price
     */
    private function extractFullHistoryLines($rawOldPrice, $currentPrice)
    {
        $lines = [];
        if (empty($rawOldPrice)) {
            return $lines;
        }

        $history = is_string($rawOldPrice) ? json_decode($rawOldPrice, true) : $rawOldPrice;
        if (!is_array($history) || count($history) === 0) {
            return $lines;
        }

        $firstPrice = isset($history[0]['price']) ? (float) $history[0]['price'] : 0;
        if (count($history) === 1 && $firstPrice == $currentPrice) {
            return $lines;
        }

        $historyReversed = array_reverse($history);
        foreach ($historyReversed as $h) {
            if (empty($h['date']) || !isset($h['price'])) {
                continue;
            }
            $ts     = strtotime($h['date']);
            $hDate  = $ts ? date('d/m/y', $ts) : $h['date'];
            $hPrice = number_format((float) $h['price'], 0, ',', '.') . ' đ';
            $lines[] = $hDate . ': ' . $hPrice;
        }

        return $lines;
    }

    private function colIndexToLetter($index)
    {
        $letter = '';
        $num = (int) $index;
        while ($num >= 0) {
            $letter = chr(($num % 26) + 65) . $letter;
            $num = (int) floor($num / 26) - 1;
        }
        return $letter;
    }

    private function formatShortMoney($val)
    {
        if ($val >= 1000000) {
            $tr        = $val / 1000000;
            $formatted = ($val % 1000000 === 0) ? number_format($tr, 0) : number_format($tr, 1, ',', '');
            return $formatted . 'tr';
        }
        if ($val >= 1000) {
            return round($val / 1000) . 'k';
        }
        return number_format($val, 0, ',', '.') . 'đ';
    }

    private function resolveBaseUrl($optionUrl)
    {
        $url = trim((string) $optionUrl);
        if ($url === '' || strpos($url, 'localhost') !== false || strpos($url, '127.0.0.1') !== false) {
            return 'https://laptopre.vn';
        }
        return rtrim($url, '/');
    }

    private function ensureSheetGridSize($service, $spreadsheetId, $sheetId, $requiredRows, $requiredCols = 16)
    {
        $spreadsheet = $service->spreadsheets->get($spreadsheetId);

        foreach ($spreadsheet->getSheets() as $sheet) {
            $props = $sheet->getProperties();
            if ($props->getSheetId() == $sheetId) {
                $gridProps   = $props->getGridProperties();
                $currentRows = $gridProps->getRowCount();
                $currentCols = $gridProps->getColumnCount();

                $newRows = $currentRows < $requiredRows ? ($requiredRows + 300) : $currentRows;
                $newCols = $currentCols < $requiredCols ? $requiredCols : $currentCols;

                if ($newRows > $currentRows || $newCols > $currentCols) {
                    $batchReq = new Google_Service_Sheets_BatchUpdateSpreadsheetRequest([
                        'requests' => [[
                            'updateSheetProperties' => [
                                'properties' => [
                                    'sheetId'        => $sheetId,
                                    'gridProperties' => [
                                        'rowCount'    => $newRows,
                                        'columnCount' => $newCols,
                                    ],
                                ],
                                'fields' => 'gridProperties.rowCount,gridProperties.columnCount',
                            ],
                        ]],
                    ]);
                    $service->spreadsheets->batchUpdate($spreadsheetId, $batchReq);
                }
                break;
            }
        }
    }

    private function resetSheetMergesAndBackgrounds($service, $spreadsheetId, $sheetId, $totalRows, $totalCols)
    {
        $requests = [
            [
                'clearBasicFilter' => ['sheetId' => $sheetId],
            ],
            [
                'unmergeCells' => [
                    'range' => [
                        'sheetId'          => $sheetId,
                        'startRowIndex'    => 1,
                        'endRowIndex'      => max(2, $totalRows + 200),
                        'startColumnIndex' => 0,
                        'endColumnIndex'   => $totalCols,
                    ],
                ],
            ],
            [
                'repeatCell' => [
                    'range' => [
                        'sheetId'          => $sheetId,
                        'startRowIndex'    => 1,
                        'endRowIndex'      => max(2, $totalRows + 200),
                        'startColumnIndex' => 0,
                        'endColumnIndex'   => $totalCols,
                    ],
                    'cell' => [
                        'userEnteredFormat' => [
                            'backgroundColor' => ['red' => 1.0, 'green' => 1.0, 'blue' => 1.0],
                        ],
                    ],
                    'fields' => 'userEnteredFormat.backgroundColor',
                ],
            ],
        ];

        $batchReq = new Google_Service_Sheets_BatchUpdateSpreadsheetRequest(['requests' => $requests]);
        $service->spreadsheets->batchUpdate($spreadsheetId, $batchReq);
    }

    private function writeRowsInChunks($service, $spreadsheetId, $sheetName, array $allRows, $chunkSize = 500)
    {
        if (empty($allRows)) {
            return;
        }

        $startRow = 1;
        foreach (array_chunk($allRows, $chunkSize) as $chunk) {
            $range = $sheetName . '!A' . $startRow;
            $body  = new Google_Service_Sheets_ValueRange(['values' => $chunk]);
            $service->spreadsheets_values->update($spreadsheetId, $range, $body, [
                'valueInputOption' => 'USER_ENTERED',
            ]);
            $startRow += count($chunk);
        }
    }

    /**
     * Format chuẩn Dữ liệu động theo số lượng đại lý ($dealerCount = 14 -> 21 cột A->U):
     * - Cố định 4 cột đầu A->D (Mã SP, Tồn kho, Tên cấu hình, Thanh Hương)
     * - Cột E->R (14 Đại lý): Dòng trên giá chuẩn số "2x.000.000 đ", dòng dưới gắn Rich Link + Full lịch sử
     * - 3 cột ngoài cùng S->U (Phân tích giá, Biểu đồ Web, Cập nhật lúc): Merge 2 dòng
     */
    private function applyDataLayoutAndMerges(
        $service,
        $spreadsheetId,
        $sheetId,
        $totalProducts,
        $totalRows,
        $dealerCount,
        array $warningCellCoords,
        array $richLinkRequests
    ) {
        $dealerStartCol = 4;
        $dealerEndCol   = $dealerStartCol + $dealerCount; // 18
        $totalCols      = $dealerEndCol + 3;              // 21
        // A:Mã(115), B:Kho(75), C:Tên(250), D:TH(130), E->R:14 Đại lý(175x14), S:Phân tích(195), T:Biểu đồ(105), U:Giờ(130)
        $colWidths = array_merge([115, 75, 250, 130], array_fill(0, $dealerCount, 175), [195, 105, 130]);

        $requests = [
            // 1. Freeze dòng Header (1) và 4 cột đầu A->D (Mã SP -> Thanh Hương)
            [
                'updateSheetProperties' => [
                    'properties' => [
                        'sheetId' => $sheetId,
                        'gridProperties' => [
                            'frozenRowCount'    => 1,
                            'frozenColumnCount' => 4,
                        ],
                    ],
                    'fields' => 'gridProperties.frozenRowCount,gridProperties.frozenColumnCount',
                ],
            ],
            // 2. Format Header (#0F172A, chữ trắng)
            [
                'repeatCell' => [
                    'range' => [
                        'sheetId'          => $sheetId,
                        'startRowIndex'    => 0,
                        'endRowIndex'      => 1,
                        'startColumnIndex' => 0,
                        'endColumnIndex'   => $totalCols,
                    ],
                    'cell' => [
                        'userEnteredFormat' => [
                            'backgroundColor'     => ['red' => 0.06, 'green' => 0.09, 'blue' => 0.16],
                            'horizontalAlignment' => 'CENTER',
                            'verticalAlignment'   => 'MIDDLE',
                            'textFormat'          => [
                                'foregroundColor' => ['red' => 1.0, 'green' => 1.0, 'blue' => 1.0],
                                'bold'            => true,
                                'fontSize'        => 10,
                            ],
                        ],
                    ],
                    'fields' => 'userEnteredFormat(backgroundColor,textFormat,horizontalAlignment,verticalAlignment)',
                ],
            ],
            // 3. Header cột D (Thanh Hương) màu cam vàng nổi bật
            [
                'repeatCell' => [
                    'range' => [
                        'sheetId'          => $sheetId,
                        'startRowIndex'    => 0,
                        'endRowIndex'      => 1,
                        'startColumnIndex' => 3,
                        'endColumnIndex'   => 4,
                    ],
                    'cell' => [
                        'userEnteredFormat' => [
                            'backgroundColor' => ['red' => 0.85, 'green' => 0.47, 'blue' => 0.02],
                        ],
                    ],
                    'fields' => 'userEnteredFormat.backgroundColor',
                ],
            ],
            // 4. Toàn bộ dữ liệu: Tự xuống dòng (WRAP), chữ cỡ 10
            [
                'repeatCell' => [
                    'range' => [
                        'sheetId'          => $sheetId,
                        'startRowIndex'    => 1,
                        'endRowIndex'      => $totalRows,
                        'startColumnIndex' => 0,
                        'endColumnIndex'   => $totalCols,
                    ],
                    'cell' => [
                        'userEnteredFormat' => [
                            'wrapStrategy'      => 'WRAP',
                            'verticalAlignment' => 'TOP',
                            'textFormat'        => ['fontSize' => 10],
                        ],
                    ],
                    'fields' => 'userEnteredFormat(wrapStrategy,verticalAlignment,textFormat.fontSize)',
                ],
            ],
            // 5. Cột A->D: Căn giữa theo chiều dọc (MIDDLE)
            [
                'repeatCell' => [
                    'range' => [
                        'sheetId'          => $sheetId,
                        'startRowIndex'    => 1,
                        'endRowIndex'      => $totalRows,
                        'startColumnIndex' => 0,
                        'endColumnIndex'   => 4,
                    ],
                    'cell' => [
                        'userEnteredFormat' => [
                            'verticalAlignment' => 'MIDDLE',
                        ],
                    ],
                    'fields' => 'userEnteredFormat.verticalAlignment',
                ],
            ],
            // 6. Cột B (Tồn kho): Căn giữa, in đậm, định dạng số nguyên
            [
                'repeatCell' => [
                    'range' => [
                        'sheetId'          => $sheetId,
                        'startRowIndex'    => 1,
                        'endRowIndex'      => $totalRows,
                        'startColumnIndex' => 1,
                        'endColumnIndex'   => 2,
                    ],
                    'cell' => [
                        'userEnteredFormat' => [
                            'horizontalAlignment' => 'CENTER',
                            'textFormat'          => ['bold' => true],
                            'numberFormat'        => ['type' => 'NUMBER', 'pattern' => '#,##0'],
                        ],
                    ],
                    'fields' => 'userEnteredFormat(horizontalAlignment,textFormat.bold,numberFormat)',
                ],
            ],
            // 7. Cột D (Thanh Hương): Nền vàng kem (#FFFBEB), chuẩn số "2x.000.000 đ"
            [
                'repeatCell' => [
                    'range' => [
                        'sheetId'          => $sheetId,
                        'startRowIndex'    => 1,
                        'endRowIndex'      => $totalRows,
                        'startColumnIndex' => 3,
                        'endColumnIndex'   => 4,
                    ],
                    'cell' => [
                        'userEnteredFormat' => [
                            'backgroundColor'     => ['red' => 1.0, 'green' => 0.984, 'blue' => 0.922],
                            'horizontalAlignment' => 'RIGHT',
                            'textFormat'          => ['bold' => true, 'fontSize' => 10],
                            'numberFormat'        => ['type' => 'NUMBER', 'pattern' => '#,##0 "đ"'],
                        ],
                    ],
                    'fields' => 'userEnteredFormat(backgroundColor,horizontalAlignment,textFormat,numberFormat)',
                ],
            ],
            // 8. Các cột Đại lý E->R (Index 4->$dealerEndCol): Định dạng số chuẩn "#,##0 \"đ\""
            [
                'repeatCell' => [
                    'range' => [
                        'sheetId'          => $sheetId,
                        'startRowIndex'    => 1,
                        'endRowIndex'      => $totalRows,
                        'startColumnIndex' => $dealerStartCol,
                        'endColumnIndex'   => $dealerEndCol,
                    ],
                    'cell' => [
                        'userEnteredFormat' => [
                            'numberFormat' => ['type' => 'NUMBER', 'pattern' => '#,##0 "đ"'],
                        ],
                    ],
                    'fields' => 'userEnteredFormat.numberFormat',
                ],
            ],
            // 9. Ba cột ngoài cùng S, T, U (Phân tích giá, Biểu đồ Web, Cập nhật lúc): Căn giữa dọc
            [
                'repeatCell' => [
                    'range' => [
                        'sheetId'          => $sheetId,
                        'startRowIndex'    => 1,
                        'endRowIndex'      => $totalRows,
                        'startColumnIndex' => $dealerEndCol,
                        'endColumnIndex'   => $totalCols,
                    ],
                    'cell' => [
                        'userEnteredFormat' => [
                            'verticalAlignment' => 'MIDDLE',
                        ],
                    ],
                    'fields' => 'userEnteredFormat.verticalAlignment',
                ],
            ],
            // Căn giữa ngang riêng cho Biểu đồ Web (T) & Cập nhật lúc (U)
            [
                'repeatCell' => [
                    'range' => [
                        'sheetId'          => $sheetId,
                        'startRowIndex'    => 1,
                        'endRowIndex'      => $totalRows,
                        'startColumnIndex' => $dealerEndCol + 1,
                        'endColumnIndex'   => $totalCols,
                    ],
                    'cell' => [
                        'userEnteredFormat' => [
                            'horizontalAlignment' => 'CENTER',
                        ],
                    ],
                    'fields' => 'userEnteredFormat.horizontalAlignment',
                ],
            ],
            // 10. Kẻ đường đứt phân tách giữa Giá hiện tại & Lịch sử
            [
                'updateBorders' => [
                    'range' => [
                        'sheetId'          => $sheetId,
                        'startRowIndex'    => 1,
                        'endRowIndex'      => $totalRows,
                        'startColumnIndex' => 0,
                        'endColumnIndex'   => $totalCols,
                    ],
                    'innerHorizontal' => [
                        'style' => 'DASHED',
                        'color' => ['red' => 0.85, 'green' => 0.88, 'blue' => 0.92],
                    ],
                    'innerVertical' => [
                        'style' => 'SOLID',
                        'color' => ['red' => 0.88, 'green' => 0.90, 'blue' => 0.94],
                    ],
                ],
            ],
        ];

        foreach ($colWidths as $cIdx => $wPx) {
            $requests[] = [
                'updateDimensionProperties' => [
                    'range' => [
                        'sheetId'    => $sheetId,
                        'dimension'  => 'COLUMNS',
                        'startIndex' => $cIdx,
                        'endIndex'   => $cIdx + 1,
                    ],
                    'properties' => ['pixelSize' => $wPx],
                    'fields'     => 'pixelSize',
                ],
            ];
        }

        $this->executeBatchRequestsInChunks($service, $spreadsheetId, $requests, 400);

        // =========================================================
        // BƯỚC TIẾP: TÔ HỒNG NHẠT + MERGE CẶP 2 DÒNG (A-D & L-N) + GẮN RICH LINK CHUẨN
        // =========================================================
        $pairRequests = [];

        // 1. Tô nền hồng nhạt (#FFE4E6) cho các ô cảnh báo
        $pinkColor = ['red' => 1.0, 'green' => 0.894, 'blue' => 0.902];
        foreach ($warningCellCoords as $coord) {
            $pairRequests[] = [
                'repeatCell' => [
                    'range' => [
                        'sheetId'          => $sheetId,
                        'startRowIndex'    => $coord['startRow'],
                        'endRowIndex'      => $coord['endRow'],
                        'startColumnIndex' => $coord['startCol'],
                        'endColumnIndex'   => $coord['endCol'],
                    ],
                    'cell' => [
                        'userEnteredFormat' => [
                            'backgroundColor' => $pinkColor,
                        ],
                    ],
                    'fields' => 'userEnteredFormat.backgroundColor',
                ],
            ];
        }

        // 2. Định dạng từng cặp 2 dòng (Merge A->D và L->N)
        for ($i = 0; $i < $totalProducts; $i++) {
            $rStart = 1 + ($i * 2);
            $rEnd   = $rStart + 2;

            // Merge dọc 2 ô cho cột A -> D (0..3)
            $pairRequests[] = [
                'mergeCells' => [
                    'range' => [
                        'sheetId'          => $sheetId,
                        'startRowIndex'    => $rStart,
                        'endRowIndex'      => $rEnd,
                        'startColumnIndex' => 0,
                        'endColumnIndex'   => 4,
                    ],
                    'mergeType' => 'MERGE_COLUMNS',
                ],
            ];

            // Merge dọc 2 ô cho 3 cột ngoài cùng S -> U (Phân tích giá, Biểu đồ Web, Cập nhật lúc)
            $pairRequests[] = [
                'mergeCells' => [
                    'range' => [
                        'sheetId'          => $sheetId,
                        'startRowIndex'    => $rStart,
                        'endRowIndex'      => $rEnd,
                        'startColumnIndex' => $dealerEndCol,
                        'endColumnIndex'   => $totalCols,
                    ],
                    'mergeType' => 'MERGE_COLUMNS',
                ],
            ];

            // Dòng trên (Giá hiện tại E->R): In đậm, căn phải chuẩn số tiền
            $pairRequests[] = [
                'repeatCell' => [
                    'range' => [
                        'sheetId'          => $sheetId,
                        'startRowIndex'    => $rStart,
                        'endRowIndex'      => $rStart + 1,
                        'startColumnIndex' => $dealerStartCol,
                        'endColumnIndex'   => $dealerEndCol,
                    ],
                    'cell' => [
                        'userEnteredFormat' => [
                            'horizontalAlignment' => 'RIGHT',
                            'verticalAlignment'   => 'MIDDLE',
                            'textFormat'          => ['bold' => true, 'fontSize' => 10],
                        ],
                    ],
                    'fields' => 'userEnteredFormat(horizontalAlignment,verticalAlignment,textFormat)',
                ],
            ];

            // Dòng dưới (Link SP + Full lịch sử E->R): Cỡ chữ 9, căn trái
            $pairRequests[] = [
                'repeatCell' => [
                    'range' => [
                        'sheetId'          => $sheetId,
                        'startRowIndex'    => $rStart + 1,
                        'endRowIndex'      => $rEnd,
                        'startColumnIndex' => $dealerStartCol,
                        'endColumnIndex'   => $dealerEndCol,
                    ],
                    'cell' => [
                        'userEnteredFormat' => [
                            'horizontalAlignment' => 'LEFT',
                            'verticalAlignment'   => 'TOP',
                            'textFormat'          => [
                                'bold'            => false,
                                'fontSize'        => 9,
                                'foregroundColor' => ['red' => 0.28, 'green' => 0.33, 'blue' => 0.41],
                            ],
                        ],
                    ],
                    'fields' => 'userEnteredFormat(horizontalAlignment,verticalAlignment,textFormat)',
                ],
            ];

            // Đường viền liền ngăn cách dưới đáy mỗi sản phẩm
            $pairRequests[] = [
                'updateBorders' => [
                    'range' => [
                        'sheetId'          => $sheetId,
                        'startRowIndex'    => $rStart,
                        'endRowIndex'      => $rEnd,
                        'startColumnIndex' => 0,
                        'endColumnIndex'   => $totalCols,
                    ],
                    'bottom' => [
                        'style' => 'SOLID',
                        'color' => ['red' => 0.60, 'green' => 0.65, 'blue' => 0.72],
                    ],
                ],
            ];
        }

        // 3. Gắn Rich Text Hyperlink trực tiếp (Không dùng công thức =HYPERLINK nên miễn nhiễm 100% lỗi #ERROR!)
        foreach ($richLinkRequests as $rl) {
            $pairRequests[] = [
                'updateCells' => [
                    'range' => [
                        'sheetId'          => $sheetId,
                        'startRowIndex'    => $rl['row'],
                        'endRowIndex'      => $rl['row'] + 1,
                        'startColumnIndex' => $rl['col'],
                        'endColumnIndex'   => $rl['col'] + 1,
                    ],
                    'rows' => [[
                        'values' => [[
                            'userEnteredValue' => ['stringValue' => $rl['text']],
                            'textFormatRuns'   => $rl['runs'],
                        ]],
                    ]],
                    'fields' => 'userEnteredValue,textFormatRuns',
                ],
            ];
        }

        $this->executeBatchRequestsInChunks($service, $spreadsheetId, $pairRequests, 450);
    }

    private function executeBatchRequestsInChunks($service, $spreadsheetId, array $requests, $chunkSize = 450)
    {
        if (empty($requests)) {
            return;
        }
        foreach (array_chunk($requests, $chunkSize) as $reqChunk) {
            $batchReq = new Google_Service_Sheets_BatchUpdateSpreadsheetRequest(['requests' => $reqChunk]);
            $service->spreadsheets->batchUpdate($spreadsheetId, $batchReq);
        }
    }

    private function ensureTabsExist($service, $spreadsheetId, array $requiredTabs)
    {
        $spreadsheet = $service->spreadsheets->get($spreadsheetId);
        $existing    = [];
        foreach ($spreadsheet->getSheets() as $s) {
            $props = $s->getProperties();
            $existing[$props->getTitle()] = $props->getSheetId();
        }

        $requests = [];
        if (!isset($existing['SoSanhGia'])) {
            foreach (['Trang tính1', 'Sheet1'] as $defaultName) {
                if (isset($existing[$defaultName])) {
                    $requests[] = [
                        'updateSheetProperties' => [
                            'properties' => [
                                'sheetId' => $existing[$defaultName],
                                'title'   => 'SoSanhGia',
                            ],
                            'fields' => 'title',
                        ],
                    ];
                    $existing['SoSanhGia'] = $existing[$defaultName];
                    unset($existing[$defaultName]);
                    break;
                }
            }
        }

        foreach ($requiredTabs as $tabName) {
            if (!isset($existing[$tabName])) {
                $requests[] = [
                    'addSheet' => [
                        'properties' => ['title' => $tabName],
                    ],
                ];
            }
        }

        if (!empty($requests)) {
            $batchReq = new Google_Service_Sheets_BatchUpdateSpreadsheetRequest(['requests' => $requests]);
            $service->spreadsheets->batchUpdate($spreadsheetId, $batchReq);

            $spreadsheet = $service->spreadsheets->get($spreadsheetId);
            $existing    = [];
            foreach ($spreadsheet->getSheets() as $s) {
                $props = $s->getProperties();
                $existing[$props->getTitle()] = $props->getSheetId();
            }
        }

        $logCheck = $service->spreadsheets_values->get($spreadsheetId, 'LichSuSync!A1:C1');
        if (empty($logCheck->getValues())) {
            $logHeader = new Google_Service_Sheets_ValueRange([
                'values' => [['Thời gian đồng bộ', 'Kết quả chi tiết', 'Tiến trình']]
            ]);
            $service->spreadsheets_values->update($spreadsheetId, 'LichSuSync!A1:C1', $logHeader, [
                'valueInputOption' => 'USER_ENTERED',
            ]);
        }

        return $existing;
    }

    private function applyWarningSheetFormatting($service, $spreadsheetId, $sheetId, $totalRows, $totalCols)
    {
        $requests = [
            [
                'updateSheetProperties' => [
                    'properties' => [
                        'sheetId'        => $sheetId,
                        'gridProperties' => ['frozenRowCount' => 1],
                    ],
                    'fields' => 'gridProperties.frozenRowCount',
                ],
            ],
            [
                'repeatCell' => [
                    'range' => [
                        'sheetId'          => $sheetId,
                        'startRowIndex'    => 0,
                        'endRowIndex'      => 1,
                        'startColumnIndex' => 0,
                        'endColumnIndex'   => $totalCols,
                    ],
                    'cell' => [
                        'userEnteredFormat' => [
                            'backgroundColor'     => ['red' => 0.86, 'green' => 0.21, 'blue' => 0.27],
                            'horizontalAlignment' => 'CENTER',
                            'textFormat'          => [
                                'foregroundColor' => ['red' => 1.0, 'green' => 1.0, 'blue' => 1.0],
                                'bold'            => true,
                            ],
                        ],
                    ],
                    'fields' => 'userEnteredFormat(backgroundColor,textFormat,horizontalAlignment)',
                ],
            ],
            [
                'repeatCell' => [
                    'range' => [
                        'sheetId'          => $sheetId,
                        'startRowIndex'    => 1,
                        'endRowIndex'      => max(2, $totalRows),
                        'startColumnIndex' => 5,
                        'endColumnIndex'   => 7,
                    ],
                    'cell' => [
                        'userEnteredFormat' => [
                            'numberFormat' => ['type' => 'NUMBER', 'pattern' => '#,##0 "đ"'],
                        ],
                    ],
                    'fields' => 'userEnteredFormat.numberFormat',
                ],
            ],
            [
                'clearBasicFilter' => ['sheetId' => $sheetId],
            ],
            [
                'setBasicFilter' => [
                    'filter' => [
                        'range' => [
                            'sheetId'          => $sheetId,
                            'startRowIndex'    => 0,
                            'endRowIndex'      => $totalRows,
                            'startColumnIndex' => 0,
                            'endColumnIndex'   => $totalCols,
                        ],
                    ],
                ],
            ],
        ];

        $batchReq = new Google_Service_Sheets_BatchUpdateSpreadsheetRequest(['requests' => $requests]);
        $service->spreadsheets->batchUpdate($spreadsheetId, $batchReq);
    }
}