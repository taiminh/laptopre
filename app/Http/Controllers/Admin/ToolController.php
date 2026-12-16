<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\Model\Parameter;
use App\Model\ParameterProduct;

class ToolController extends Controller
{
    private function getProductTypesList()
    {
        return [
            'laptop'               => 'Laptop',
            'phu-kien'             => 'Phụ kiện',
            'may-ban'              => 'Máy bàn (PC)',
            'man-hinh-may-tinh'    => 'Màn hình máy tính',
            'may-tinh-bang'        => 'Máy tính bảng',
            'thiet-bi-van-phong'   => 'Thiết bị văn phòng',
            'thiet-bi-mang'        => 'Thiết bị mạng',
            'thiet-bi-luu-tru'     => 'Thiết bị lưu trữ',
            'linh-kien-pc'         => 'Linh kiện PC',
            'linh-kien-laptop'     => 'Linh kiện Laptop',
            'phan-mem'             => 'Phần mềm',
            'dong-ho-thong-minh'   => 'Đồng hồ thông minh',
        ];
    }

    public function index()
    {
        $tools = [
            [
                'title'       => 'Cập nhật giá hàng loạt từ Google Sheet',
                'category'    => 'Quản lý Giá',
                'badge_class' => 'badge-success',
                'icon'        => 'feather icon-dollar-sign',
                'icon_bg'     => '#dcfce7',
                'icon_color'  => '#16a34a',
                'description' => 'Dán link Google Sheet bảng giá, chọn cột khớp Mã SP & Giá KM, xem trước chênh lệch và xác nhận cập nhật an toàn.',
                'url'         => route('admin.tool.price_sheet.index'),
                'target'      => '_self',
                'btn_text'    => 'Mở công cụ',
            ],
            [
                'title'       => 'Gắn Thông Số (Parameter) Hàng Loạt',
                'category'    => 'Danh mục & Bộ lọc',
                'badge_class' => 'badge-primary',
                'icon'        => 'feather icon-sliders',
                'icon_bg'     => '#dbeafe',
                'icon_color'  => '#2563eb',
                'description' => 'Chọn loại danh mục, tích chọn thông số bộ lọc và tự động quét gắn vào sản phẩm theo ID hoặc từ khóa tên cấu hình.',
                'url'         => route('admin.tool.parameter.index'),
                'target'      => '_self',
                'btn_text'    => 'Mở công cụ',
            ],
            [
                'title'       => 'Bảng So Sánh Giá & Lịch Sử Đại Lý',
                'category'    => 'Phân tích Giá',
                'badge_class' => 'badge-warning',
                'icon'        => 'feather icon-trending-up',
                'icon_bg'     => '#fef3c7',
                'icon_color'  => '#d97706',
                'description' => 'Theo dõi biến động giá, tồn kho, biểu đồ lịch sử giá của các đại lý đối thủ và kiểm tra cảnh báo lệch giá.',
                'url'         => url('/crawl-compare'),
                'target'      => '_blank',
                'btn_text'    => 'Xem bảng giá',
            ],
            // -----------------------------------------------------------------
            // KHI CÓ TOOL MỚI, CHỈ CẦN COPY KHỐI MẪU DƯỚI ĐÂY VÀ BỎ COMMENT:
            // -----------------------------------------------------------------
            /*
            [
                'title'       => 'Tên công cụ mới...',
                'category'    => 'Tiện ích SEO',
                'badge_class' => 'badge-info',
                'icon'        => 'feather icon-zap',
                'icon_bg'     => '#e0f2fe',
                'icon_color'  => '#0284c7',
                'description' => 'Mô tả ngắn gọn chức năng để người non-code đọc là hiểu ngay...',
                'url'         => route('admin.tool.ten_route_moi'),
                'target'      => '_self',
                'btn_text'    => 'Mở công cụ',
            ],
            */
        ];

        // Tự động gom danh sách các nhóm Category để tạo nút lọc nhanh trên giao diện
        $categories = array_values(array_unique(array_column($tools, 'category')));

        return view('admin.tool.index', compact('tools', 'categories'));
    }
    /**
     * Giao diện chính Tool gắn Parameter vào Product
     */
    public function indexParameterTool()
    {
        $types = $this->getProductTypesList();
        return view('admin.tool.parameter_product', compact('types'));
    }

    /**
     * AJAX Bước 1: Lấy toàn bộ Parameter theo `type` được chọn
     */
    public function getParametersByType(Request $request)
    {
        $type  = trim((string) $request->input('type'));
        $types = $this->getProductTypesList();

        if (!array_key_exists($type, $types)) {
            return response()->json([
                'success' => false,
                'message' => 'Loại danh mục không hợp lệ!'
            ], 422);
        }

        $parameters = Parameter::where('type', $type)
            ->orderBy('id', 'asc')
            ->get();

        // Gom nhóm theo tên thuộc tính (nếu bảng parameters có cột name / value / slug_name) để dễ nhìn
        $grouped = [];
        foreach ($parameters as $param) {
            $attrs     = $param->getAttributes();
            $groupName = $attrs['name'] ?? ($attrs['title'] ?? ($attrs['slug_name'] ?? 'Danh sách thông số'));
            $labelVal  = $attrs['value'] ?? ($attrs['name_value'] ?? ($attrs['slug_value'] ?? ($attrs['name'] ?? ('ID #' . $param->id))));

            // Trường hợp bảng chỉ dùng 1 cột tên chính thì hiển thị rõ tên + slug
            if ($groupName === $labelVal && !empty($attrs['slug_value'])) {
                $labelVal .= ' (' . $attrs['slug_value'] . ')';
            }

            $grouped[$groupName][] = [
                'id'         => $param->id,
                'label'      => (string) $labelVal,
                'slug_value' => (string) ($attrs['slug_value'] ?? ''),
            ];
        }

        return response()->json([
            'success'    => true,
            'type'       => $type,
            'type_label' => $types[$type],
            'total'      => $parameters->count(),
            'groups'     => $grouped,
        ]);
    }

    /**
     * AJAX Bước 2 -> 3: Truy vấn thử (Preview) danh sách Product tìm thấy qua ID & Config->color->product->id
     */
    public function previewParameterProducts(Request $request)
    {
        $type           = trim((string) $request->input('type'));
        $parameterIds   = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('parameter_ids', [])))));
        $rawProductIds  = trim((string) $request->input('product_ids_text', ''));
        $namePatterns   = (array) $request->input('name_patterns', []);
        $nameLogic      = strtoupper((string) $request->input('name_logic', 'OR')) === 'AND' ? 'AND' : 'OR';
        $combineMode    = strtoupper((string) $request->input('combine_mode', 'OR')) === 'AND' ? 'AND' : 'OR';
        $strictSameType = filter_var($request->input('strict_same_type', true), FILTER_VALIDATE_BOOLEAN);

        if (empty($parameterIds)) {
            return response()->json([
                'success' => false,
                'message' => 'Vui lòng tích chọn ít nhất 1 thông số (Parameter) ở Bước 2!'
            ], 422);
        }

        // Kiểm tra các parameter_id có thật và đúng type không
        $validParameters = Parameter::where('type', $type)
            ->whereIn('id', $parameterIds)
            ->get();

        if ($validParameters->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Các Parameter đã chọn không hợp lệ hoặc không thuộc danh mục "' . $type . '"!'
            ], 422);
        }

        // 1. Tách danh sách ID sản phẩm nhập tay (id1, id2, id3...)
        $inputIds = [];
        if ($rawProductIds !== '') {
            $parts = preg_split('/[\s,;|\r\n]+/', $rawProductIds);
            foreach ($parts as $p) {
                $p = trim($p);
                if ($p !== '' && ctype_digit($p) && (int) $p > 0) {
                    $inputIds[] = (int) $p;
                }
            }
            $inputIds = array_values(array_unique($inputIds));
        }

        // 2. Làm sạch danh sách các điều kiện tên Config (%Dell%, %dell...)
        $cleanPatterns = [];
        foreach ($namePatterns as $pat) {
            $pat = trim((string) $pat);
            if ($pat === '') {
                continue;
            }
            // Hỗ trợ người non-code: Nếu gõ "Dell" không có dấu % -> tự bọc thành "%Dell%".
            // Nếu họ chủ động gõ "%Dell" hoặc "Dell%" hoặc "%Dell%" thì giữ nguyên đúng ý họ!
            if (strpos($pat, '%') === false && strpos($pat, '_') === false) {
                $pat = '%' . $pat . '%';
            }
            $cleanPatterns[] = $pat;
        }

        $hasIdCond   = !empty($inputIds);
        $hasNameCond = !empty($cleanPatterns);

        if (!$hasIdCond && !$hasNameCond) {
            return response()->json([
                'success' => false,
                'message' => 'Vui lòng nhập ít nhất 1 điều kiện tìm sản phẩm (Danh sách ID sản phẩm hoặc Tên cấu hình chứa từ khóa)!'
            ], 422);
        }

        // =====================================================================
        // TRUY VẤN LẤY PRODUCT ID TỪ BẢNG CONFIG -> COLOR -> PRODUCT -> ID
        // =====================================================================
        $idsFromInput   = [];
        $idsFromConfigs = [];
        $matchedConfigSamples = []; // Lưu tên cấu hình khớp để hiện cho người dùng dễ kiểm chứng

        if ($hasIdCond) {
            $prodQuery = Product::whereIn('id', $inputIds);
            if ($strictSameType && $type !== '') {
                $prodQuery->where('type', $type);
            }
            $idsFromInput = $prodQuery->pluck('id')->map(function ($v) {
                return (int) $v;
            })->toArray();
        }

        if ($hasNameCond) {
            $cfgQuery = Config::with('color.product')->where(function ($q) use ($cleanPatterns, $nameLogic) {
                foreach ($cleanPatterns as $idx => $likeStr) {
                    if ($idx === 0 || $nameLogic === 'AND') {
                        $q->where('name', 'LIKE', $likeStr);
                    } else {
                        $q->orWhere('name', 'LIKE', $likeStr);
                    }
                }
            });

            // Duyệt qua config -> color -> product -> id đúng chuẩn quan hệ bạn yêu cầu
            $matchedConfigs = $cfgQuery->get();
            foreach ($matchedConfigs as $cfg) {
                if ($cfg->color && $cfg->color->product) {
                    $prod = $cfg->color->product;

                    // Mặc định chỉ lấy sản phẩm cùng loại danh mục đang chọn (ví dụ đang gắn parameter 'laptop' thì không lấy nhầm 'phu-kien')
                    if ($strictSameType && $type !== '' && isset($prod->type) && $prod->type !== $type) {
                        continue;
                    }

                    $pid = (int) $prod->id;
                    $idsFromConfigs[$pid] = $pid;

                    if (!isset($matchedConfigSamples[$pid])) {
                        $matchedConfigSamples[$pid] = [];
                    }
                    if (count($matchedConfigSamples[$pid]) < 3) {
                        $matchedConfigSamples[$pid][] = $cfg->name;
                    }
                }
            }
            $idsFromConfigs = array_values($idsFromConfigs);
        }

        // Kết hợp kết quả giữa điều kiện (1) ID và điều kiện (2) Tên Config
        if ($hasIdCond && $hasNameCond) {
            if ($combineMode === 'AND') {
                // Đồng thời thỏa mãn cả 2 (Giao nhau)
                $finalProductIds = array_values(array_intersect($idsFromInput, $idsFromConfigs));
            } else {
                // Hoặc thỏa mãn 1 trong 2 (Hợp lại)
                $finalProductIds = array_values(array_unique(array_merge($idsFromInput, $idsFromConfigs)));
            }
        } elseif ($hasIdCond) {
            $finalProductIds = $idsFromInput;
        } else {
            $finalProductIds = $idsFromConfigs;
        }

        sort($finalProductIds);

        // Lấy thông tin chi tiết các Product tìm được để hiển thị bảng Preview
        $productsList = [];
        if (!empty($finalProductIds)) {
            $products = Product::with('color.config')
                ->whereIn('id', $finalProductIds)
                ->orderBy('id', 'desc')
                ->get();

            foreach ($products as $p) {
                $pAttrs = $p->getAttributes();
                $pName  = $pAttrs['name'] ?? ($pAttrs['title'] ?? ('Sản phẩm #' . $p->id));

                // Nếu tìm qua ID mà chưa có sample config thì lấy đại diện 1-2 tên config của sản phẩm đó cho dễ nhìn
                $samples = $matchedConfigSamples[$p->id] ?? [];
                if (empty($samples) && $p->color) {
                    foreach ($p->color as $cl) {
                        if (!empty($cl->config)) {
                            foreach ($cl->config as $cf) {
                                if (count($samples) < 2 && !empty($cf->name)) {
                                    $samples[] = $cf->name;
                                }
                            }
                        }
                    }
                }

                $productsList[] = [
                    'product_id'     => (int) $p->id,
                    'product_name'   => (string) $pName,
                    'product_type'   => (string) ($pAttrs['type'] ?? ''),
                    'config_samples' => $samples,
                ];
            }
        }

        // Kiểm tra xem hiện tại trong bảng parameter_product đã có sẵn bao nhiêu cặp trùng rồi
        $validParamIds = $validParameters->pluck('id')->map(function ($v) {
            return (int) $v;
        })->toArray();

        $existingCount = 0;
        if (!empty($finalProductIds) && !empty($validParamIds)) {
            $existingCount = ParameterProduct::whereIn('parameter_id', $validParamIds)
                ->whereIn('product_id', $finalProductIds)
                ->count();
        }

        $totalPairs  = count($validParamIds) * count($finalProductIds);
        $newToCreate = max(0, $totalPairs - $existingCount);

        // Lưu vào session chờ người dùng bấm "Đồng ý tạo dữ liệu" ở bước cuối
        $confirmToken = 'param_prod_' . md5(uniqid((string) mt_rand(), true));
        session([
            $confirmToken => [
                'type'          => $type,
                'parameter_ids' => $validParamIds,
                'product_ids'   => $finalProductIds, // CHỈ LƯU PRODUCT_ID, TUYỆT ĐỐI KHÔNG LƯU CONFIG_ID
            ]
        ]);

        // Chuẩn bị tên hiển thị của các Parameter đã chọn
        $selectedParamLabels = [];
        foreach ($validParameters as $vp) {
            $a = $vp->getAttributes();
            $g = $a['name'] ?? ($a['slug_name'] ?? '');
            $v = $a['value'] ?? ($a['slug_value'] ?? ('#' . $vp->id));
            $selectedParamLabels[] = ($g && $g !== $v) ? "{$g}: {$v} (#{$vp->id})" : "{$v} (#{$vp->id})";
        }

        return response()->json([
            'success'               => true,
            'confirm_token'         => $confirmToken,
            'selected_params_count' => count($validParamIds),
            'selected_param_labels' => $selectedParamLabels,
            'found_products_count'  => count($productsList),
            'existing_pairs_count'  => $existingCount,
            'new_pairs_to_create'   => $newToCreate,
            'applied_patterns'      => $cleanPatterns,
            'products'              => $productsList,
        ]);
    }

    /**
     * AJAX Bước cuối: Người dùng đã bấm "Đồng ý" -> Tạo bản ghi trong bảng parameter_product qua Model ParameterProduct
     */
    public function executeParameterProducts(Request $request)
    {
        $token   = (string) $request->input('confirm_token');
        $payload = session($token);

        if (!$payload || empty($payload['parameter_ids']) || empty($payload['product_ids'])) {
            return response()->json([
                'success' => false,
                'message' => 'Phiên xác nhận đã hết hạn hoặc danh sách sản phẩm trống. Vui lòng bấm "Kiểm tra số lượng sản phẩm" lại!'
            ], 422);
        }

        $parameterIds = $payload['parameter_ids'];
        $productIds   = $payload['product_ids'];

        try {
            // Lấy sẵn các cặp (parameter_id, product_id) đã tồn tại để không tạo trùng lặp
            $existingRows = ParameterProduct::whereIn('parameter_id', $parameterIds)
                ->whereIn('product_id', $productIds)
                ->get(['parameter_id', 'product_id']);

            $existingMap = [];
            foreach ($existingRows as $er) {
                $existingMap[$er->parameter_id . '_' . $er->product_id] = true;
            }

            $createdCount = 0;
            $skippedCount = 0;

            DB::beginTransaction();

            foreach ($productIds as $pid) {
                $pid = (int) $pid;
                if ($pid <= 0) {
                    continue;
                }

                foreach ($parameterIds as $paramId) {
                    $paramId = (int) $paramId;
                    $pairKey = $paramId . '_' . $pid;

                    if (isset($existingMap[$pairKey])) {
                        $skippedCount++;
                        continue;
                    }

                    // Dùng trực tiếp Model ParameterProduct, CHỈ lưu parameter_id và product_id
                    $record               = new ParameterProduct();
                    $record->parameter_id = $paramId;
                    $record->product_id   = $pid;
                    $record->save();

                    $existingMap[$pairKey] = true;
                    $createdCount++;
                }
            }

            DB::commit();
            session()->forget($token);

            return response()->json([
                'success'        => true,
                'created_count'  => $createdCount,
                'skipped_count'  => $skippedCount,
                'products_count' => count($productIds),
                'params_count'   => count($parameterIds),
                'message'        => "Hoàn tất! Đã tạo mới {$createdCount} liên kết ParameterProduct cho " . count($productIds) . " sản phẩm (Bỏ qua {$skippedCount} liên kết đã có sẵn)."
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi lưu ParameterProduct (đã tự động hoàn tác): ' . $e->getMessage()
            ], 500);
        }
    }
    /**
     * Giao diện chính của Tool cập nhật giá từ Google Sheet
     */
    public function indexUpdatePriceSheet()
    {
        return view('admin.tool.update_price_sheet');
    }

    /**
     * BƯỚC 1: Nhận link Google Sheet -> Trả về tất cả các Tab kèm 8 dòng đầu tiên & gợi ý cột tự động
     */
    public function fetchSheetPreview(Request $request)
    {
        $rawInput = trim((string) $request->input('sheet_url'));
        $sheetId  = $this->extractSpreadsheetId($rawInput);

        if (!$sheetId) {
            return response()->json([
                'success' => false,
                'message' => 'Link Google Sheet không hợp lệ! Vui lòng copy nguyên đường link trên thanh địa chỉ trình duyệt.'
            ], 422);
        }

        try {
            // Lấy danh sách tên các Tab trong file Google Sheet
            $sheetTabs = $this->discoverSheetTabs($sheetId);

            if (empty($sheetTabs)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không đọc được danh sách Tab! Hãy chắc chắn file Google Sheet đã bật chia sẻ "Bất kỳ ai có đường liên kết đều có thể xem" (Anyone with the link).'
                ], 422);
            }

            $tabsPreview = [];

            foreach ($sheetTabs as $tab) {
                $rows = $this->downloadTabRows($sheetId, $tab['title'], $tab['gid'] ?? null);
                if (empty($rows)) {
                    continue;
                }

                // Tìm số cột tối đa trong 15 dòng đầu để dựng danh sách Cột A, B, C...
                $maxCols = 0;
                $sampleSlice = array_slice($rows, 0, 15);
                foreach ($sampleSlice as $r) {
                    if (is_array($r) && count($r) > $maxCols) {
                        $maxCols = count($r);
                    }
                }

                if ($maxCols === 0) {
                    continue;
                }

                // Tự động tìm dòng tiêu đề (dòng đầu tiên có từ 2 ô có chữ trở lên)
                $headerRowIdx = 0;
                foreach ($sampleSlice as $idx => $r) {
                    $nonEmpty = count(array_filter($r, function ($cell) {
                        return trim((string) $cell) !== '';
                    }));
                    if ($nonEmpty >= 2) {
                        $headerRowIdx = $idx;
                        break;
                    }
                }

                $headerRow = $rows[$headerRowIdx] ?? [];
                $columns   = [];
                $guessSkuCol   = -1;
                $guessPriceCol = -1;

                for ($c = 0; $c < $maxCols; $c++) {
                    $colLetter = $this->indexToColumnLetter($c);
                    $colTitle  = trim((string) ($headerRow[$c] ?? ''));
                    $shortTitle = mb_strlen($colTitle) > 40 ? (mb_substr($colTitle, 0, 40) . '...') : $colTitle;

                    $columns[] = [
                        'index'  => $c,
                        'letter' => $colLetter,
                        'label'  => $shortTitle !== '' ? "Cột {$colLetter} — {$shortTitle}" : "Cột {$colLetter} (Trống tiêu đề)",
                        'title'  => $colTitle,
                    ];

                    // Tự động đoán cột Mã SP và cột Giá KM giúp nhân viên đỡ phải tìm
                    $lowerTitle = mb_strtolower($colTitle);
                    if ($guessSkuCol === -1 && (
                        strpos($lowerTitle, 'model name') !== false ||
                        strpos($lowerTitle, 'mã sp') !== false ||
                        strpos($lowerTitle, 'masanpham') !== false ||
                        strpos($lowerTitle, 'mã sản phẩm') !== false ||
                        $lowerTitle === 'sku'
                    )) {
                        $guessSkuCol = $c;
                    }

                    if ($guessPriceCol === -1 && (
                        strpos($lowerTitle, 'eu full vat') !== false ||
                        strpos($lowerTitle, 'giá km') !== false ||
                        strpos($lowerTitle, 'khuyến mãi') !== false ||
                        strpos($lowerTitle, 'giá bán') !== false ||
                        strpos($lowerTitle, 'niêm yết') !== false
                    )) {
                        $guessPriceCol = $c;
                    }
                }

                // Lấy tối đa 8 dòng đầu để hiển thị bảng xem trước
                $previewRows = [];
                foreach (array_slice($rows, 0, 8) as $r) {
                    $padded = [];
                    for ($c = 0; $c < $maxCols; $c++) {
                        $val = trim((string) ($r[$c] ?? ''));
                        $padded[] = mb_strlen($val) > 65 ? (mb_substr($val, 0, 65) . '...') : $val;
                    }
                    $previewRows[] = $padded;
                }

                $tabsPreview[] = [
                    'title'           => $tab['title'],
                    'gid'             => $tab['gid'] ?? null,
                    'total_rows'      => count($rows),
                    'columns'         => $columns,
                    'preview_rows'    => $previewRows,
                    'guess_sku_col'   => $guessSkuCol,
                    'guess_price_col' => $guessPriceCol,
                ];
            }

            if (empty($tabsPreview)) {
                return response()->json([
                    'success' => false,
                    'message' => 'File Google Sheet đang trống hoặc không có dữ liệu hợp lệ.'
                ], 422);
            }

            return response()->json([
                'success'  => true,
                'sheet_id' => $sheetId,
                'tabs'     => $tabsPreview,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi đọc Google Sheet: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * BƯỚC 2: Tính toán & Đối chiếu dữ liệu thật với bảng `configs` (CHƯA UPDATE DB)
     * Trả về danh sách chi tiết để người dùng kiểm tra và bấm "Đồng ý"
     */
    public function previewPriceDiff(Request $request)
    {
        $sheetId      = trim((string) $request->input('sheet_id'));
        $mappings     = $request->input('mappings', []);
        $hasGoodPrice = (int) $request->input('good_price', 0) === 1 ? 1 : 0;

        if (!$sheetId || empty($mappings) || !is_array($mappings)) {
            return response()->json([
                'success' => false,
                'message' => 'Vui lòng tích chọn ít nhất 1 Sheet và chọn đầy đủ cột Mã SP + cột Giá!'
            ], 422);
        }

        try {
            $analysis = $this->analyzeSheetMappings($sheetId, $mappings, $hasGoodPrice, true);

            // Lưu gói dữ liệu đã duyệt vào Session kèm mã token để Bước 3 thực thi chính xác 100% những gì vừa xem
            $confirmToken = 'price_sync_' . md5(uniqid((string) mt_rand(), true));
            session([
                $confirmToken => [
                    'created_at' => time(),
                    'good_price' => $hasGoodPrice,
                    'updates'    => $analysis['ready_to_update'],
                ]
            ]);

            return response()->json([
                'success'       => true,
                'confirm_token' => $confirmToken,
                'good_price'    => $hasGoodPrice,
                'summary'       => $analysis['summary'],
                'sheets_report' => $analysis['sheets_report'],
                'items'         => $analysis['ready_to_update'],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi phân tích dữ liệu: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * BƯỚC 3: Người dùng đã bấm "Đồng ý" -> Ghi chính thức vào bảng `configs`
     */
    public function executePriceUpdate(Request $request)
    {
        $token   = (string) $request->input('confirm_token');
        $payload = session($token);

        if (!$payload || empty($payload['updates'])) {
            return response()->json([
                'success' => false,
                'message' => 'Phiên xác nhận đã hết hạn hoặc không có sản phẩm nào để cập nhật. Vui lòng bấm "Kiểm tra & Xem trước" lại!'
            ], 422);
        }

        $updates   = $payload['updates'];
        $goodPrice = (int) $payload['good_price'];

        try {
            $updatedCount = 0;

            DB::beginTransaction();
            foreach ($updates as $row) {
                $updateData = [
                    'price'           => (int) $row['new_price'],
                    'price_promotion' => (int) $row['new_price_promotion'],
                    'good_price'      => $goodPrice,
                ];

                DB::table('configs')
                    ->where('id', (int) $row['config_id'])
                    ->update($updateData);

                $updatedCount++;
            }
            DB::commit();

            // Xóa token sau khi chạy xong để chống bấm đúp 2 lần
            session()->forget($token);

            return response()->json([
                'success'       => true,
                'updated_count' => $updatedCount,
                'good_price'    => $goodPrice,
                'message'       => "Đã cập nhật giá thành công cho {$updatedCount} cấu hình sản phẩm!"
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Lỗi Database khi cập nhật (đã tự động hoàn tác an toàn): ' . $e->getMessage()
            ], 500);
        }
    }

    // =========================================================================
    // CÁC HÀM XỬ LÝ LÕI (GIỐNG 100% LOGIC /tool-update-price-csv)
    // =========================================================================

    private function analyzeSheetMappings($sheetId, array $mappings, $goodPrice, $isPreview = true)
    {
        $roundStep = 10000; // Làm tròn hàng chục nghìn đồng (xx.xx0.000đ) giống tool cũ
        $skipHeaders = [
            'model name', 'product model name', 'sales model name',
            'mã sp', 'mã sản phẩm', 'masanpham', 'sku', 'part number', 'part no.', 'stt'
        ];

        // Tải sẵn toàn bộ cấu hình có masanpham vào RAM 1 lần duy nhất -> Tốc độ đối chiếu 1.500 dòng dưới 0.2 giây!
        $allConfigs = DB::table('configs')
            ->select('id', 'name', 'masanpham', 'price', 'price_promotion', 'good_price')
            ->whereNotNull('masanpham')
            ->where('masanpham', '!=', '')
            ->get();

        // Xây dựng Map tra cứu theo từng mã lẻ (hỗ trợ trường masanpham ngăn cách bởi dấu ; , |)
        $skuLookupMap = [];
        foreach ($allConfigs as $cfg) {
            $codes = preg_split('/[;,|]+/', (string) $cfg->masanpham);
            foreach ($codes as $c) {
                $cleanKey = mb_strtolower(trim($c));
                if ($cleanKey !== '') {
                    $skuLookupMap[$cleanKey][] = $cfg;
                }
            }
        }

        $readyByConfigId = [];
        $sheetsReport    = [];
        $totalNotFound   = 0;
        $totalFoundMany  = 0;

        foreach ($mappings as $map) {
            $enabled = filter_var($map['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
            if (!$enabled) {
                continue;
            }

            $sheetName = trim((string) ($map['sheet_name'] ?? ''));
            $gid       = $map['gid'] ?? null;
            $skuCol    = isset($map['sku_col']) && $map['sku_col'] !== '' ? (int) $map['sku_col'] : -1;
            $priceCol  = isset($map['price_col']) && $map['price_col'] !== '' ? (int) $map['price_col'] : -1;

            if ($sheetName === '' || $skuCol < 0 || $priceCol < 0) {
                continue;
            }

            $rows = $this->downloadTabRows($sheetId, $sheetName, $gid);
            $minCols = max($skuCol, $priceCol) + 1;

            $notFoundList  = [];
            $foundManyList = [];
            $matchedInTab  = 0;

            // Duyệt từ dòng số 2 (index = 1) giống /tool-update-price-csv
            for ($i = 1; $i < count($rows); $i++) {
                $row = $rows[$i];
                if (!is_array($row) || count($row) < $minCols) {
                    continue;
                }

                $maSanPham = trim((string) ($row[$skuCol] ?? ''));
                $giaText   = trim((string) ($row[$priceCol] ?? ''));

                if ($maSanPham === '' || $giaText === '') {
                    continue;
                }

                if (in_array(mb_strtolower($maSanPham), $skipHeaders, true)) {
                    continue;
                }

                $pricePromotionNew = (int) preg_replace('/[^\d]/', '', $giaText);
                // Bỏ qua dòng tiêu đề phụ hoặc giá <= 0 (hoặc số nhỏ vô lý < 10.000đ)
                if ($pricePromotionNew < 10000) {
                    continue;
                }

                $lookupKey = mb_strtolower($maSanPham);
                $matchedRecords = $skuLookupMap[$lookupKey] ?? [];

                // Fallback tìm chuỗi con nếu mã trong Sheet ngắn hơn mã lưu trong DB (giống LIKE %masanpham% cũ)
                if (count($matchedRecords) === 0 && strlen($maSanPham) >= 5) {
                    foreach ($allConfigs as $cfg) {
                        if (stripos((string) $cfg->masanpham, $maSanPham) !== false) {
                            $matchedRecords[] = $cfg;
                        }
                    }
                }

                // Loại bỏ trùng ID nếu 1 config lặp mã
                $uniqueRecords = [];
                foreach ($matchedRecords as $mr) {
                    $uniqueRecords[$mr->id] = $mr;
                }
                $records = array_values($uniqueRecords);

                if (count($records) === 0) {
                    $notFoundList[] = $maSanPham;
                } elseif (count($records) > 1) {
                    $foundManyList[] = $maSanPham;
                } else {
                    $item         = $records[0];
                    $oldPrice     = (int) ($item->price ?? 0);
                    $oldPromo     = (int) ($item->price_promotion ?? 0);
                    $oldGoodPrice = (int) ($item->good_price ?? 0);

                    $newPrice      = $oldPrice;
                    $priceAutoNote = '';

                    // Logic an toàn: Nếu price < price_promotion mới -> nâng price cao hơn 5% - 10%, làm tròn chục nghìn
                    if ($oldPrice < $pricePromotionNew) {
                        $markupPercent = mt_rand(5, 10);
                        $calcPrice     = $pricePromotionNew * (1 + ($markupPercent / 100));
                        $newPrice      = (int) (round($calcPrice / $roundStep) * $roundStep);
                        $priceAutoNote = "Tự nâng +{$markupPercent}%";
                    }

                    $diffPromo   = $pricePromotionNew - $oldPromo;
                    $isUnchanged = ($oldPromo === $pricePromotionNew && $oldPrice === $newPrice && $oldGoodPrice === $goodPrice);

                    $readyByConfigId[$item->id] = [
                        'config_id'           => $item->id,
                        'sheet_name'          => $sheetName,
                        'sheet_sku'           => $maSanPham,
                        'db_masanpham'        => $item->masanpham,
                        'name'                => $item->name,
                        'old_price'           => $oldPrice,
                        'new_price'           => $newPrice,
                        'price_auto_note'     => $priceAutoNote,
                        'old_price_promotion' => $oldPromo,
                        'new_price_promotion' => $pricePromotionNew,
                        'diff_promotion'      => $diffPromo,
                        'old_good_price'      => $oldGoodPrice,
                        'new_good_price'      => $goodPrice,
                        'is_unchanged'        => $isUnchanged,
                    ];

                    $matchedInTab++;
                }
            }

            $notFoundUnique  = array_values(array_unique($notFoundList));
            $foundManyUnique = array_values(array_unique($foundManyList));
            $totalNotFound  += count($notFoundUnique);
            $totalFoundMany += count($foundManyUnique);

            $sheetsReport[] = [
                'sheet_name' => $sheetName,
                'sku_col'    => $this->indexToColumnLetter($skuCol),
                'price_col'  => $this->indexToColumnLetter($priceCol),
                'matched'    => $matchedInTab,
                'not_found'  => $notFoundUnique,
                'found_many' => $foundManyUnique,
            ];
        }

        $readyList = array_values($readyByConfigId);
        $changedCount   = 0;
        $unchangedCount = 0;
        foreach ($readyList as $r) {
            if ($r['is_unchanged']) {
                $unchangedCount++;
            } else {
                $changedCount++;
            }
        }

        return [
            'ready_to_update' => $readyList,
            'sheets_report'   => $sheetsReport,
            'summary'         => [
                'total_matched'   => count($readyList),
                'changed_count'   => $changedCount,
                'unchanged_count' => $unchangedCount,
                'not_found_count' => $totalNotFound,
                'duplicate_count' => $totalFoundMany,
            ],
        ];
    }

    /**
     * Tách Spreadsheet ID từ mọi kiểu đường link Google Sheets
     */
    private function extractSpreadsheetId($input)
    {
        if (preg_match('/\/spreadsheets\/d\/([a-zA-Z0-9-_]+)/', $input, $matches)) {
            return $matches[1];
        }
        if (preg_match('/^[a-zA-Z0-9-_]{20,60}$/', $input)) {
            return $input;
        }
        return null;
    }

    /**
     * Tự động phát hiện danh sách tất cả các Tab trong Google Sheet:
     * - Ưu tiên 1: Qua Google_Service_Sheets (nếu file được share cho service account hoặc public)
     * - Ưu tiên 2: Quét HTML trang htmlview/edit của file public "Anyone with the link"
     */
    private function discoverSheetTabs($sheetId)
    {
        $tabs = [];

        // Cách 1: Thử qua Google_Client sẵn có trong dự án
        $credPath = storage_path('app/google-credentials.json');
        if (file_exists($credPath) && class_exists('\Google_Client')) {
            try {
                $client = new \Google_Client();
                $client->setScopes([\Google\Service\Sheets::SPREADSHEETS_READONLY]);
                $client->setAuthConfig($credPath);
                $service = new \Google_Service_Sheets($client);
                $spreadsheet = $service->spreadsheets->get($sheetId);

                foreach ($spreadsheet->getSheets() as $s) {
                    $props = $s->getProperties();
                    // Bỏ qua các tab đang bị ẩn trên Google Sheet nếu muốn, hoặc lấy hết
                    if ($props->getHidden()) {
                        continue;
                    }
                    $tabs[] = [
                        'title' => $props->getTitle(),
                        'gid'   => $props->getSheetId(),
                    ];
                }
                if (!empty($tabs)) {
                    return $tabs;
                }
            } catch (\Exception $e) {
                // Nếu khách chưa share quyền cho email Service Account mà chỉ để Public Link -> Chuyển mượt sang Cách 2
            }
        }

        // Cách 2: Đọc danh sách Tab từ giao diện Public htmlview của Google Sheets
        $htmlViewUrl = "https://docs.google.com/spreadsheets/d/{$sheetId}/htmlview";
        $resp = Http::withOptions(['verify' => false])->timeout(30)->get($htmlViewUrl);

        if ($resp->successful()) {
            $body = $resp->body();

            // Bắt cấu trúc items.push({name: "Laptop", pageUrl: "...", gid: "0", ...})
            if (preg_match_all('/items\.push\(\{name:\s*"([^"]+)",.*?gid:\s*"(\d+)"/u', $body, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $m) {
                    $tabs[] = [
                        'title' => html_entity_decode(stripcslashes($m[1]), ENT_QUOTES, 'UTF-8'),
                        'gid'   => $m[2],
                    ];
                }
            }

            // Fallback quét thẻ menu tab trên htmlview nếu Google đổi JS
            if (empty($tabs) && preg_match_all('/id="sheet-button-(\d+)"[^>]*>(.*?)<\/li>/us', $body, $liMatches, PREG_SET_ORDER)) {
                foreach ($liMatches as $lm) {
                    $cleanName = trim(strip_tags($lm[2]));
                    if ($cleanName !== '') {
                        $tabs[] = [
                            'title' => html_entity_decode($cleanName, ENT_QUOTES, 'UTF-8'),
                            'gid'   => $lm[1],
                        ];
                    }
                }
            }
        }

        // Cách 3: Nếu file chỉ có 1 tab duy nhất mà htmlview ẩn thanh tab -> tải thử CSV mặc định
        if (empty($tabs)) {
            $testCsv = Http::withOptions(['verify' => false])
                ->timeout(20)
                ->get("https://docs.google.com/spreadsheets/d/{$sheetId}/export?format=csv");

            if ($testCsv->successful() && stripos($testCsv->body(), '<!DOCTYPE html>') === false) {
                $tabs[] = [
                    'title' => 'Sheet1 (Mặc định)',
                    'gid'   => '0',
                ];
            }
        }

        return $tabs;
    }

    /**
     * Tải toàn bộ dòng của 1 Tab (chống gãy dòng khi ô mô tả có xuống dòng \n)
     */
    private function downloadTabRows($sheetId, $sheetName, $gid = null)
    {
        // Ưu tiên tải qua gid nếu có (chính xác 100% kể cả tên Tab có ký tự đặc biệt), ngược lại dùng tên sheet qua gviz
        if ($gid !== null && $gid !== '') {
            $csvUrl = "https://docs.google.com/spreadsheets/d/{$sheetId}/export?format=csv&gid=" . urlencode((string) $gid);
        } else {
            $csvUrl = "https://docs.google.com/spreadsheets/d/{$sheetId}/gviz/tq?tqx=out:csv&sheet=" . urlencode($sheetName);
        }

        $response = Http::withOptions(['verify' => false])->timeout(60)->get($csvUrl);

        // Nếu export?format=csv bị redirect lỗi, thử lại bằng gviz theo tên tab
        if (!$response->successful() || stripos($response->body(), '<!DOCTYPE html>') !== false) {
            $fallbackUrl = "https://docs.google.com/spreadsheets/d/{$sheetId}/gviz/tq?tqx=out:csv&sheet=" . urlencode($sheetName);
            $response = Http::withOptions(['verify' => false])->timeout(60)->get($fallbackUrl);
        }

        if (!$response->successful() || stripos($response->body(), '<!DOCTYPE html>') !== false) {
            return [];
        }

        $rows   = [];
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $response->body());
        rewind($stream);
        while (($dataRow = fgetcsv($stream)) !== false) {
            $rows[] = $dataRow;
        }
        fclose($stream);

        return $rows;
    }

    /**
     * Đổi chỉ số 0, 1, 2... sang tên cột Excel A, B, C... Z, AA, AB...
     */
    private function indexToColumnLetter($index)
    {
        $letter = '';
        while ($index >= 0) {
            $letter = chr(($index % 26) + 65) . $letter;
            $index  = (int) floor($index / 26) - 1;
        }
        return $letter;
    }
}