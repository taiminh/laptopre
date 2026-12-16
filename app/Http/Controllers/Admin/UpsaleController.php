<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Model\Upsale;
use App\Model\Config;
use App\Model\Product;
use App\Model\Color;
use App\Model\Parameter;
use App\Model\MetaData;

class UpsaleController extends Controller
{
    /**
     * Khai báo tập trung các nhóm Sản phẩm chính.
     * Sau này muốn thêm nhóm mới (VD: Màn hình, Tablet...) chỉ cần thêm 1 phần tử vào mảng này!
     */
    private function getScopeTree()
    {
        $laptopParam = Parameter::with('child')->find(32);
        $pcParam     = Parameter::with('child')->find(1086);

        $laptopBrands = [];
        if ($laptopParam && $laptopParam->child) {
            foreach ($laptopParam->child as $child) {
                if (!empty($child->slug_value)) {
                    $laptopBrands[$child->slug_value] = $child->value;
                }
            }
        }

        $pcBrands = [];
        if ($pcParam && $pcParam->child) {
            foreach ($pcParam->child as $child) {
                if (!empty($child->slug_value)) {
                    $pcBrands[$child->slug_value] = $child->value;
                }
            }
        }

        return [
            'laptop-moi' => [
                'name'         => 'Laptop mới',
                'product_type' => 'laptop',
                'param_slug'   => 'laptop-moi',
                'brands'       => $laptopBrands,
            ],
            'laptop-cu-re-hon-toi-70' => [
                'name'         => 'Laptop cũ',
                'product_type' => 'laptop',
                'param_slug'   => 'laptop-cu-re-hon-toi-70',
                'brands'       => $laptopBrands,
            ],
            'laptop-moi-nhap-khau' => [
                'name'         => 'Laptop mới nhập khẩu',
                'product_type' => 'laptop',
                'param_slug'   => 'laptop-moi-nhap-khau',
                'brands'       => $laptopBrands,
            ],
            'may-ban' => [
                'name'         => 'Máy bàn (PC)',
                'product_type' => 'may-ban',
                'param_slug'   => null, // Máy bàn lấy trực tiếp theo products.type = 'may-ban'
                'brands'       => $pcBrands,
            ],
        ];
    }

    /**
     * TRANG INDEX 1: Quản lý theo Loại Sản Phẩm Mua Kèm (Màn hình, Chuột, Balo...)
     */
    public function index()
    {
        $scopeTree = $this->getScopeTree();

        $items = Upsale::with(['config.color.product.parameter'])
            ->whereHas('config', function ($qConfig) {
                $qConfig->where('active', 1)
                    ->whereHas('color.product', function ($qProduct) {
                        $qProduct->where('active', 1)
                                 ->where('status', 1);
                    });
            })
            ->get()
            ->sort(function ($a, $b) {
                if (($a->position ?? 0) !== ($b->position ?? 0)) {
                    return ($a->position ?? 0) <=> ($b->position ?? 0);
                }
                $invFlagA = (int) ($a->config->inventory ?? 0);
                $invFlagB = (int) ($b->config->inventory ?? 0);
                if ($invFlagA !== $invFlagB) {
                    return $invFlagB <=> $invFlagA;
                }
                return ((int) ($b->config->sl_inventory ?? 0)) <=> ((int) ($a->config->sl_inventory ?? 0));
            })
            ->values();

        $allScopedConfigIds = [];
        foreach ($items as $item) {
            $rules = is_array($item->scope_rules) ? $item->scope_rules : [];
            foreach ($rules as $pKey => $pData) {
                if (is_array($pData) && !empty($pData['config_ids']) && is_array($pData['config_ids'])) {
                    foreach ($pData['config_ids'] as $cid) {
                        $allScopedConfigIds[] = (int) $cid;
                    }
                }
            }
        }

        $scopedConfigNames = [];
        if (!empty($allScopedConfigIds)) {
            $scopedConfigNames = Config::whereIn('id', array_unique($allScopedConfigIds))
                ->pluck('name', 'id')
                ->toArray();
        }

        $upsaleMetaTexts = MetaData::where('type', 'upsale')
            ->pluck('value', 'key')
            ->toArray();
        $upsaleGlobalEnabled = Upsale::isGlobalEnabled();

        return view('admin.upsale.index', compact('items', 'scopeTree', 'scopedConfigNames', 'upsaleMetaTexts', 'upsaleGlobalEnabled'));
    }

    /**
     * TRANG INDEX 2: Quản lý theo Sản Phẩm Chính (Laptop mới / Laptop cũ / Nhập khẩu / Máy bàn / Từng máy chính cụ thể)
     */
    public function index2()
    {
        $scopeTree = $this->getScopeTree();

        // 1. Lấy tất cả các sản phẩm Upsale còn hàng & đang active
        $items = Upsale::with(['config.color.product.parameter'])
            ->whereHas('config', function ($qConfig) {
                $qConfig->where('active', 1)
                    ->whereHas('color.product', function ($qProduct) {
                        $qProduct->where('active', 1)
                                 ->where('status', 1);
                    });
            })
            ->get()
            ->sort(function ($a, $b) {
                if (($a->position ?? 0) !== ($b->position ?? 0)) {
                    return ($a->position ?? 0) <=> ($b->position ?? 0);
                }
                $invFlagA = (int) ($a->config->inventory ?? 0);
                $invFlagB = (int) ($b->config->inventory ?? 0);
                if ($invFlagA !== $invFlagB) {
                    return $invFlagB <=> $invFlagA;
                }
                return ((int) ($b->config->sl_inventory ?? 0)) <=> ((int) ($a->config->sl_inventory ?? 0));
            })
            ->values();

        // 2. Gom nhóm các sản phẩm Upsale theo Sản phẩm chính
        $mainScopeGroups = [
            'laptop-moi'              => collect(),
            'laptop-cu-re-hon-toi-70' => collect(),
            'laptop-moi-nhap-khau'    => collect(),
            'may-ban'                 => collect(),
            'unassigned'              => collect(),
        ];

        // Map lưu danh sách Upsale theo từng config_id của Sản phẩm chính lẻ
        // Cấu trúc: $configIdMap[$mainConfigId] = ['parent_groups' => [...], 'items' => collect()]
        $configIdMap        = [];
        $allScopedConfigIds = [];

        foreach ($items as $item) {
            $rules = is_array($item->scope_rules) ? $item->scope_rules : [];

            // Tương thích dữ liệu cũ dùng key 'laptop'
            if (isset($rules['laptop']) && !isset($rules['laptop-moi'])) {
                $rules['laptop-moi'] = is_array($rules['laptop']) && !isset($rules['laptop']['brands'])
                    ? ['brands' => $rules['laptop'], 'config_ids' => []]
                    : $rules['laptop'];
            }

            $isAssignedToAny = false;

            // Kiểm tra 3 nhóm Laptop
            foreach (['laptop-moi', 'laptop-cu-re-hon-toi-70', 'laptop-moi-nhap-khau'] as $lKey) {
                if (!empty($rules[$lKey]) && is_array($rules[$lKey])) {
                    $bList = isset($rules[$lKey]['brands']) && is_array($rules[$lKey]['brands'])
                        ? array_filter($rules[$lKey]['brands'])
                        : ( !isset($rules[$lKey]['config_ids']) ? array_filter($rules[$lKey]) : [] );

                    $cList = isset($rules[$lKey]['config_ids']) && is_array($rules[$lKey]['config_ids'])
                        ? array_filter(array_map('intval', $rules[$lKey]['config_ids']))
                        : [];

                    if (count($bList) > 0 || count($cList) > 0) {
                        $mainScopeGroups[$lKey]->push($item);
                        $isAssignedToAny = true;
                    }

                    foreach ($cList as $cid) {
                        $allScopedConfigIds[] = $cid;
                        if (!isset($configIdMap[$cid])) {
                            $configIdMap[$cid] = [
                                'parent_groups' => [],
                                'items'         => collect(),
                            ];
                        }
                        if (!in_array($lKey, $configIdMap[$cid]['parent_groups'], true)) {
                            $configIdMap[$cid]['parent_groups'][] = $lKey;
                        }
                        if (!$configIdMap[$cid]['items']->contains('id', $item->id)) {
                            $configIdMap[$cid]['items']->push($item);
                        }
                    }
                }
            }

            // Kiểm tra nhóm Máy bàn (may-ban) — hỗ trợ cả brands lẫn config_ids lẻ
            if (!empty($rules['may-ban']) && is_array($rules['may-ban'])) {
                $pcBrands = isset($rules['may-ban']['brands']) && is_array($rules['may-ban']['brands'])
                    ? array_filter($rules['may-ban']['brands'])
                    : (!isset($rules['may-ban']['config_ids']) ? array_filter($rules['may-ban']) : []);

                $pcConfigIds = isset($rules['may-ban']['config_ids']) && is_array($rules['may-ban']['config_ids'])
                    ? array_filter(array_map('intval', $rules['may-ban']['config_ids']))
                    : [];

                if (count($pcBrands) > 0 || count($pcConfigIds) > 0) {
                    $mainScopeGroups['may-ban']->push($item);
                    $isAssignedToAny = true;
                }

                foreach ($pcConfigIds as $cid) {
                    $allScopedConfigIds[] = $cid;
                    if (!isset($configIdMap[$cid])) {
                        $configIdMap[$cid] = [
                            'parent_groups' => [],
                            'items'         => collect(),
                        ];
                    }
                    if (!in_array('may-ban', $configIdMap[$cid]['parent_groups'], true)) {
                        $configIdMap[$cid]['parent_groups'][] = 'may-ban';
                    }
                    if (!$configIdMap[$cid]['items']->contains('id', $item->id)) {
                        $configIdMap[$cid]['items']->push($item);
                    }
                }
            }

            // Nếu chưa gán vào bất kỳ nhóm SP chính nào
            if (!$isAssignedToAny) {
                $mainScopeGroups['unassigned']->push($item);
            }
        }

        // 3. Truy vấn thông tin chi tiết các Sản phẩm chính lẻ (Config) để hiển thị thành bảng theo từng máy chính
        $scopedConfigNames = [];
        $mainConfigBlocks  = collect();

        if (!empty($allScopedConfigIds)) {
            $uniqueMainIds = array_unique($allScopedConfigIds);
            $mainConfigs   = Config::with(['color.product.parameter'])
                ->whereIn('id', $uniqueMainIds)
                ->get()
                ->keyBy('id');

            foreach ($uniqueMainIds as $cid) {
                if (isset($mainConfigs[$cid])) {
                    $mCfg = $mainConfigs[$cid];
                    $scopedConfigNames[$cid] = $mCfg->name;
                    $mainConfigBlocks->push([
                        'main_config'   => $mCfg,
                        'parent_groups' => $configIdMap[$cid]['parent_groups'] ?? [],
                        'items'         => $configIdMap[$cid]['items'] ?? collect(),
                    ]);
                }
            }
        }

        $upsaleMetaTexts = MetaData::where('type', 'upsale')
            ->pluck('value', 'key')
            ->toArray();
        $upsaleGlobalEnabled = Upsale::isGlobalEnabled();

        return view('admin.upsale.index2', compact(
            'items',
            'scopeTree',
            'mainScopeGroups',
            'mainConfigBlocks',
            'scopedConfigNames',
            'upsaleMetaTexts',
            'upsaleGlobalEnabled'
        ));
    }

    /**
     * AJAX:
     * - Mặc định: Lọc danh sách Config (Phụ kiện, Màn hình...) để thêm vào bảng Upsale
     * - Khi có scope_mode = 1: Lọc danh sách Config Laptop theo Nhóm cha (Mới/Cũ/Nhập khẩu) và các Hãng KHÔNG tích chọn
     */
    public function ajaxGetConfigs(Request $request)
    {
        if ($request->boolean('scope_mode')) {
            return $this->ajaxGetLaptopScopeConfigs($request);
        }

        $type          = $request->input('type', 'phu-kien');
        $accGroup      = $request->input('acc_group', '');
        $onlyInventory = (int) $request->input('only_inventory', 1);

        if (!array_key_exists($type, Upsale::UPSALE_TYPES)) {
            return response()->json(['results' => []]);
        }

        $existingConfigIds = Upsale::pluck('config_id')->toArray();

        $query = Config::with(['color.product.parameter'])
            ->whereNotIn('id', $existingConfigIds)
            ->where('active', 1);

        if ($onlyInventory === 1) {
            $query->where(function ($q) {
                $q->where('sl_inventory', '>', 0)
                  ->orWhere('inventory', 1);
            });
        }

        $query->whereHas('color.product', function ($qProd) use ($type, $accGroup) {
            $qProd->where('active', 1)
                  ->where('status', 1)
                  ->where('type', $type);

            if ($type === 'thiet-bi-van-phong') {
                $qProd->whereHas('parameter', function ($qParam) {
                    $qParam->where('slug_value', 'may-in');
                });
            }

            if ($type === 'phu-kien' && !empty($accGroup) && array_key_exists($accGroup, Upsale::ACCESSORY_GROUPS)) {
                $groupTitle = preg_replace('/^[0-9.]+\s*/', '', Upsale::ACCESSORY_GROUPS[$accGroup]);
                $qProd->whereHas('parameter', function ($qParam) use ($accGroup, $groupTitle) {
                    $qParam->where('slug_value', $accGroup)
                           ->orWhere('slug_value', 'like', '%' . $accGroup)
                           ->orWhere('value', $groupTitle);
                });
            }
        });

        $configs = $query->orderByDesc('inventory')
                         ->orderByDesc('sl_inventory')
                         ->get();

        $results = [];
        foreach ($configs as $cfg) {
            $product = $cfg->color->product ?? null;
            if (!$product) continue;

            $priceVal = ($cfg->price_promotion > 0) ? $cfg->price_promotion : $cfg->price;
            $results[] = [
                'id'           => $cfg->id,
                'name'         => $cfg->name,
                'color'        => $cfg->color->code ?? 'N/A',
                'price'        => number_format($priceVal, 0, ',', '.') . 'đ',
                'sl_inventory' => (int) $cfg->sl_inventory,
                'inventory'    => (int) $cfg->inventory,
                'text'         => $cfg->name . ' - Màu: ' . ($cfg->color->code ?? 'N/A') . ' - Giá: ' . number_format($priceVal, 0, ',', '.') . 'đ - Kho: ' . (int) $cfg->sl_inventory,
            ];
        }

        return response()->json(['results' => $results]);
    }

    
    /**
     * AJAX lấy danh sách Config lẻ thuộc các hãng KHÔNG được tích chọn
     * (Hoạt động cho cả Laptop mới, Laptop cũ, Laptop nhập khẩu, Máy bàn, và mọi nhóm thêm mới sau này)
     */
    public function ajaxGetLaptopScopeConfigs(Request $request)
    {
        $scopeGroupKey   = $request->input('laptop_group', 'laptop-moi');
        $uncheckedBrands = $request->input('unchecked_brands', []);
        $scopeTree       = $this->getScopeTree();

        if (!isset($scopeTree[$scopeGroupKey]) || empty($uncheckedBrands) || !is_array($uncheckedBrands)) {
            return response()->json(['results' => []]);
        }

        $groupConfig = $scopeTree[$scopeGroupKey];
        $productType = $groupConfig['product_type']; // 'laptop' hoặc 'may-ban'...
        $paramSlug   = $groupConfig['param_slug'];   // 'laptop-moi'... hoặc null

        $configs = Config::with(['color.product.parameter'])
            ->where('active', 1)
            ->whereHas('color.product', function ($qProd) use ($productType, $paramSlug, $uncheckedBrands) {
                $qProd->where('active', 1)
                      ->where('status', 1)
                      ->where('type', $productType);

                // Nếu nhóm có phân loại theo parameter (như 3 nhóm Laptop) thì lọc thêm
                if (!empty($paramSlug)) {
                    $qProd->whereHas('parameter', function ($qCond) use ($paramSlug) {
                        $qCond->where('slug_value', $paramSlug);
                    });
                }

                // Lọc các sản phẩm thuộc những thương hiệu KHÔNG được tích chọn
                $qProd->whereHas('parameter', function ($qBrand) use ($uncheckedBrands) {
                    $qBrand->whereIn('slug_value', $uncheckedBrands);
                });
            })
            ->orderByDesc('inventory')
            ->orderByDesc('sl_inventory')
            ->get();

        $results = [];
        foreach ($configs as $cfg) {
            $product = $cfg->color->product ?? null;
            if (!$product) continue;

            $brandName = $groupConfig['name'];
            $brandSlug = '';
            if ($product->parameter) {
                $bParam = $product->parameter->whereIn('slug_value', $uncheckedBrands)->first();
                if ($bParam) {
                    $brandName = $bParam->value;
                    $brandSlug = $bParam->slug_value;
                }
            }

            $priceVal = ($cfg->price_promotion > 0) ? $cfg->price_promotion : $cfg->price;

            $results[] = [
                'id'           => (int) $cfg->id,
                'name'         => $cfg->name,
                'brand_name'   => $brandName,
                'brand_slug'   => $brandSlug,
                'color'        => $cfg->color->code ?? 'N/A',
                'price'        => number_format($priceVal, 0, ',', '.') . 'đ',
                'sl_inventory' => (int) $cfg->sl_inventory,
                'inventory'    => (int) $cfg->inventory,
                'text'         => '[' . strtoupper($brandName) . '] ' . $cfg->name . ' - Giá: ' . number_format($priceVal, 0, ',', '.') . 'đ - Kho: ' . (int) $cfg->sl_inventory,
            ];
        }

        return response()->json(['results' => $results]);
    }


    /**
     * Thêm sản phẩm vào bảng upsales
     */
    public function addProducts(Request $request)
    {
        $config_ids = $request->config_ids;

        if (!empty($config_ids) && is_array($config_ids)) {
            $cleanIds = array_values(array_unique(array_filter(array_map('intval', $config_ids))));

            if (!empty($cleanIds)) {
                $existingIds = Upsale::whereIn('config_id', $cleanIds)
                    ->pluck('config_id')
                    ->map(function ($id) {
                        return (int) $id;
                    })
                    ->toArray();

                $newIds = array_values(array_diff($cleanIds, $existingIds));

                if (!empty($newIds)) {
                    $configs = Config::with('color.product')
                        ->whereIn('id', $newIds)
                        ->where('active', 1)
                        ->get()
                        ->keyBy('id');

                    $maxPosition = (int) (Upsale::max('position') ?? 0);

                    foreach ($newIds as $config_id) {
                        $config = $configs->get($config_id);
                        if (!$config || !$config->color || !$config->color->product) {
                            continue;
                        }

                        $product = $config->color->product;
                        if ($product->active == 1 && $product->status == 1) {
                            $maxPosition++;
                            $basePrice = ($config->price_promotion > 0) ? $config->price_promotion : $config->price;
                            Upsale::create([
                                'config_id'      => $config_id,
                                'discount_type'  => 'fixed',
                                'discount_value' => 0,
                                'upsale_price'   => $basePrice,
                                'scope_rules'    => [],
                                'countdown_at'   => null,
                                'position'       => $maxPosition,
                                'is_hot'         => 0,
                                'is_active'      => 1,
                            ]);
                        }
                    }
                }
            }
        }

        Upsale::flushUpsaleCache();
        return redirect()->back()->with('success', 'Đã thêm sản phẩm vào danh sách Upsale!');
    }

    /**
     * Cập nhật trực tiếp từng dòng (discount_update, countdown_at, detach_main_config, is_hot, is_active)
     * VÀ lưu Text ưu đãi vào bảng meta_data (khi field === 'upsale_meta_text')
     */
    public function ajaxUpdateItemField(Request $request)
    {
        // 1. NHÁNH LƯU TEXT HIỂN THỊ VÀO BẢNG META_DATA
        if ($request->field === 'upsale_meta_text') {
            $metaKey   = trim((string) $request->meta_key);
            $metaValue = trim((string) $request->value);
            $metaName  = trim((string) ($request->meta_name ?? $metaKey));

            if (empty($metaKey)) {
                return response()->json(['status' => 'error', 'message' => 'Thiếu meta_key!'], 400);
            }

            $meta = MetaData::where('key', $metaKey)->where('type', 'upsale')->first();
            if (!$meta) {
                $meta       = new MetaData();
                $meta->key  = $metaKey;
                $meta->type = 'upsale';
            }
            $meta->name  = $metaName;
            $meta->value = $metaValue;
            $meta->save();

            Upsale::flushUpsaleCache();

            return response()->json([
                'status'  => 'success',
                'message' => 'Đã lưu nội dung tiêu đề ưu đãi!',
                'key'     => $metaKey,
                'value'   => $metaValue,
            ]);
        }

        // 2. NHÁNH CẬP NHẬT TRÊN TỪNG SẢN PHẨM UPSALE
        $item = Upsale::with('config')->find($request->id);
        if (!$item) {
            return response()->json(['status' => 'error', 'message' => 'Không tìm thấy sản phẩm!'], 404);
        }

        $field = $request->field;
        $value = $request->value;

        // 2A. Nhánh hỗ trợ trang index2: Gỡ nhanh 1 SP Upsale khỏi 1 SP Chính lẻ (config_id)
        if ($field === 'detach_main_config') {
            $targetMainCfgId = (int) $value;
            $rules = is_array($item->scope_rules) ? $item->scope_rules : [];

            foreach (array_keys($this->getScopeTree()) as $lKey){
                if (!empty($rules[$lKey]['config_ids']) && is_array($rules[$lKey]['config_ids'])) {
                    $rules[$lKey]['config_ids'] = array_values(array_filter(
                        array_map('intval', $rules[$lKey]['config_ids']),
                        function ($cid) use ($targetMainCfgId) {
                            return $cid !== $targetMainCfgId;
                        }
                    ));
                    if (empty($rules[$lKey]['brands']) && empty($rules[$lKey]['config_ids'])) {
                        unset($rules[$lKey]);
                    }
                }
            }

            $item->scope_rules = $rules;
            $item->save();
            Upsale::flushUpsaleCache();

            return response()->json([
                'status'      => 'success',
                'message'     => 'Đã gỡ sản phẩm mua kèm khỏi máy chính này!',
                'scope_rules' => $rules,
            ]);
        }

        // 2B. Cập nhật Thời gian Countdown cho từng sản phẩm
        if ($field === 'countdown_at') {
            $rawDate = trim((string) $value);
            $isExpired = false;
            $formattedInput = '';

            if (empty($rawDate)) {
                $item->countdown_at = null;
            } else {
                try {
                    $dt = Carbon::parse($rawDate);
                    $item->countdown_at = $dt->format('Y-m-d H:i:s');
                    $formattedInput     = $dt->format('Y-m-d\TH:i');
                    $isExpired          = $dt->isPast();
                } catch (\Exception $e) {
                    return response()->json(['status' => 'error', 'message' => 'Định dạng ngày giờ không hợp lệ!'], 400);
                }
            }

            $item->save();
            Upsale::flushUpsaleCache();

            return response()->json([
                'status'         => 'success',
                'message'        => empty($rawDate) ? 'Đã xóa Countdown (Luôn hiển thị)!' : 'Đã cập nhật thời gian Countdown!',
                'countdown_val'  => $formattedInput,
                'has_countdown'  => !empty($rawDate),
                'is_expired'     => $isExpired,
            ]);
        }

        // 2C. Cập nhật Giảm giá / Giảm %
        if ($field === 'discount_update') {
            $basePrice = ($item->config && $item->config->price_promotion > 0)
                ? (float) $item->config->price_promotion
                : (float) ($item->config->price ?? 0);

            $discountType = in_array($request->discount_type, ['percent', 'fixed'])
                ? $request->discount_type
                : $item->discount_type;

            if ($discountType === 'percent') {
                $cleanVal      = str_replace(',', '.', (string) $value);
                $discountValue = min(max((float) $cleanVal, 0), 100);
                $upsalePrice   = round($basePrice * (100 - $discountValue) / 100);
            } else {
                $cleanDigits   = preg_replace('/\D/', '', (string) $value);
                $discountValue = min(max((float) $cleanDigits, 0), $basePrice);
                $upsalePrice   = max(0, $basePrice - $discountValue);
            }

            $item->discount_type  = $discountType;
            $item->discount_value = $discountValue;
            $item->upsale_price   = $upsalePrice;
        } elseif (in_array($field, ['is_hot', 'is_active'])) {
            $item->$field = (int) $value;
        }

        $item->save();
        Upsale::flushUpsaleCache();

        return response()->json([
            'status'             => 'success',
            'discount_type'      => $item->discount_type,
            'discount_value_fmt' => $item->discount_type === 'percent'
                ? rtrim(rtrim(number_format($item->discount_value, 2, '.', ''), '0'), '.')
                : number_format($item->discount_value, 0, ',', '.'),
            'upsale_price_fmt'   => number_format($item->upsale_price, 0, ',', '.') . 'đ',
        ]);
    }

    /**
     * Áp dụng Hàng loạt theo Checkbox (Giảm giá / Giảm % hoặc Countdown)
     */
    public function ajaxBulkDiscount(Request $request)
    {
        $ids = $request->input('ids', []);
        if (empty($ids) || !is_array($ids)) {
            return response()->json(['success' => false, 'message' => 'Vui lòng tích chọn ít nhất 1 sản phẩm!'], 400);
        }

        // NHÁNH 1: CẬP NHẬT COUNTDOWN HÀNG LOẠT THEO CHECKBOX
        if ($request->input('bulk_mode') === 'countdown') {
            $rawDate        = trim((string) $request->input('countdown_at', ''));
            $dbDate         = null;
            $formattedInput = '';
            $isExpired      = false;

            if (!empty($rawDate)) {
                try {
                    $dt             = Carbon::parse($rawDate);
                    $dbDate         = $dt->format('Y-m-d H:i:s');
                    $formattedInput = $dt->format('Y-m-d\TH:i');
                    $isExpired      = $dt->isPast();
                } catch (\Exception $e) {
                    return response()->json(['success' => false, 'message' => 'Định dạng thời gian không hợp lệ!'], 400);
                }
            }

            DB::beginTransaction();
            try {
                Upsale::whereIn('id', $ids)->update(['countdown_at' => $dbDate]);
                DB::commit();
                Upsale::flushUpsaleCache();

                return response()->json([
                    'success'       => true,
                    'message'       => empty($rawDate)
                        ? 'Đã xóa thời gian Countdown (Luôn hiển thị) cho ' . count($ids) . ' sản phẩm!'
                        : 'Đã áp dụng Countdown cho ' . count($ids) . ' sản phẩm!',
                    'countdown_val' => $formattedInput,
                    'has_countdown' => !empty($rawDate),
                    'is_expired'    => $isExpired,
                    'ids'           => $ids,
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Lỗi: ' . $e->getMessage()], 500);
            }
        }

        // NHÁNH 2: CẬP NHẬT GIẢM GIÁ / GIẢM % HÀNG LOẠT THEO CHECKBOX
        $discountType = $request->input('discount_type');
        $rawValue     = (string) $request->input('discount_value', 0);

        if (!in_array($discountType, ['percent', 'fixed'])) {
            return response()->json(['success' => false, 'message' => 'Kiểu giảm giá không hợp lệ!'], 400);
        }

        if ($discountType === 'percent') {
            $discountValue = min(max((float) str_replace(',', '.', $rawValue), 0), 100);
        } else {
            $discountValue = max((float) preg_replace('/\D/', '', $rawValue), 0);
        }

        $updatedItems = [];

        DB::beginTransaction();
        try {
            $items = Upsale::with('config')->whereIn('id', $ids)->get();

            foreach ($items as $item) {
                $basePrice = ($item->config && $item->config->price_promotion > 0)
                    ? (float) $item->config->price_promotion
                    : (float) ($item->config->price ?? 0);

                if ($discountType === 'percent') {
                    $appliedDiscount = $discountValue;
                    $upsalePrice     = round($basePrice * (100 - $appliedDiscount) / 100);
                } else {
                    $appliedDiscount = min($discountValue, $basePrice);
                    $upsalePrice     = max(0, $basePrice - $appliedDiscount);
                }

                $item->discount_type  = $discountType;
                $item->discount_value = $appliedDiscount;
                $item->upsale_price   = $upsalePrice;
                $item->save();

                $updatedItems[$item->id] = [
                    'discount_type'      => $discountType,
                    'discount_value_fmt' => $discountType === 'percent'
                        ? rtrim(rtrim(number_format($appliedDiscount, 2, '.', ''), '0'), '.')
                        : number_format($appliedDiscount, 0, ',', '.'),
                    'upsale_price_fmt'   => number_format($upsalePrice, 0, ',', '.') . 'đ',
                ];
            }

            DB::commit();
            Upsale::flushUpsaleCache();

            return response()->json([
                'success'       => true,
                'message'       => 'Đã cập nhật mức giảm cho ' . count($updatedItems) . ' sản phẩm!',
                'updated_items' => $updatedItems,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Lỗi: ' . $e->getMessage()], 500);
        }
    }

    
    /**
     * Lưu Phạm vi đồng bộ {brands, config_ids} cho tất cả các nhóm trong $scopeTree
     */
    public function ajaxBulkScope(Request $request)
    {
        $ids      = $request->input('ids', []);
        $rawRules = $request->input('scope_rules', []);

        if (empty($ids)) {
            return response()->json(['success' => false, 'message' => 'Vui lòng tích chọn ít nhất 1 sản phẩm bên dưới!'], 400);
        }

        $cleanRules     = [];
        $allSavedCfgIds = [];
        $validGroupKeys = array_keys($this->getScopeTree());

        if (is_array($rawRules)) {
            foreach ($rawRules as $parentType => $ruleData) {
                if (in_array($parentType, $validGroupKeys, true) && is_array($ruleData)) {
                    $brands = isset($ruleData['brands']) && is_array($ruleData['brands'])
                        ? array_values(array_unique(array_filter($ruleData['brands'])))
                        : ( !isset($ruleData['config_ids']) ? array_values(array_unique(array_filter($ruleData))) : [] );

                    $configIds = isset($ruleData['config_ids']) && is_array($ruleData['config_ids'])
                        ? array_values(array_unique(array_filter(array_map('intval', $ruleData['config_ids']))))
                        : [];

                    if (count($brands) > 0 || count($configIds) > 0) {
                        $cleanRules[$parentType] = [
                            'brands'     => $brands,
                            'config_ids' => $configIds,
                        ];
                        $allSavedCfgIds = array_merge($allSavedCfgIds, $configIds);
                    }
                }
            }
        }

        DB::beginTransaction();
        try {
            $items = Upsale::whereIn('id', $ids)->get();
            foreach ($items as $item) {
                $item->scope_rules = $cleanRules;
                $item->save();
            }
            DB::commit();
            Upsale::flushUpsaleCache();

            $configNames = [];
            if (!empty($allSavedCfgIds)) {
                $configNames = Config::whereIn('id', array_unique($allSavedCfgIds))
                    ->pluck('name', 'id')
                    ->toArray();
            }

            return response()->json([
                'success'      => true,
                'message'      => 'Đã lưu phạm vi áp dụng cho ' . count($items) . ' sản phẩm!',
                'scope_rules'  => $cleanRules,
                'config_names' => $configNames,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Lỗi: ' . $e->getMessage()], 500);
        }
    }

    public function updatePositions(Request $request)
    {
        $ids = $request->input('ids');
        if (empty($ids) || !is_array($ids)) {
            return response()->json(['success' => false, 'message' => 'Dữ liệu không hợp lệ.']);
        }

        try {
            DB::beginTransaction();
            foreach ($ids as $index => $id) {
                Upsale::where('id', $id)->update(['position' => $index + 1]);
            }
            DB::commit();
            Upsale::flushUpsaleCache();
            return response()->json(['success' => true, 'message' => 'Cập nhật vị trí thành công!']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Lỗi: ' . $e->getMessage()]);
        }
    }

    /**
     * Bật / Tắt hiển thị toàn bộ Upsale ngoài Website (lưu MetaData)
     */
    public function ajaxToggleGlobal(Request $request)
    {
        $enabled = $request->has('enabled')
            ? ((int) filter_var($request->input('enabled'), FILTER_VALIDATE_BOOLEAN))
            : (Upsale::isGlobalEnabled() ? 0 : 1);

        $meta = MetaData::where('type', 'upsale')
            ->where('key', Upsale::GLOBAL_ENABLED_KEY)
            ->first();

        if (!$meta) {
            $meta       = new MetaData();
            $meta->type = 'upsale';
            $meta->key  = Upsale::GLOBAL_ENABLED_KEY;
        }
        $meta->name  = 'Bật/Tắt Upsale toàn trang';
        $meta->value = (string) $enabled;
        $meta->save();

        Upsale::flushUpsaleCache();

        return response()->json([
            'success' => true,
            'enabled' => (bool) $enabled,
            'message' => $enabled
                ? 'Đã BẬT hiển thị Upsale toàn trang!'
                : 'Đã ẨN toàn bộ Upsale ngoài Website!',
        ]);
    }

    /**
     * Xóa toàn bộ sản phẩm thuộc 1 danh mục Upsale (cả theo Loại SP mua kèm ở Index1 và Nhóm SP chính ở Index2)
     */
    public function deleteCategory(Request $request)
    {
        $mode     = (string) $request->input('mode', 'upsale_group');
        $groupKey = trim((string) $request->input('group_key', ''));
        $subCat   = trim((string) $request->input('sub_cat', 'all'));

        if ($groupKey === '') {
            return response()->json(['success' => false, 'message' => 'Thiếu khóa danh mục cần xóa!'], 400);
        }

        $items = Upsale::with(['config.color.product.parameter'])->get();
        $matchedIds = [];

        foreach ($items as $item) {
            $cfg     = $item->config ?? null;
            $product = ($cfg && $cfg->color) ? ($cfg->color->product ?? null) : null;

            if ($mode === 'upsale_group') {
                if (!$cfg || (int) $cfg->active !== 1 || !$product || (int) $product->active !== 1 || (int) $product->status !== 1) {
                    continue;
                }
                if (Upsale::resolveGroupKey($product) === $groupKey) {
                    $matchedIds[] = (int) $item->id;
                }
                continue;
            }

            if ($mode === 'main_scope') {
                $rules = is_array($item->scope_rules) ? $item->scope_rules : [];
                if (isset($rules['laptop']) && !isset($rules['laptop-moi'])) {
                    $rules['laptop-moi'] = is_array($rules['laptop']) && !isset($rules['laptop']['brands'])
                        ? ['brands' => $rules['laptop'], 'config_ids' => []]
                        : $rules['laptop'];
                }

                $inScope = false;
                if ($groupKey === 'unassigned') {
                    $hasAny = false;
                    foreach (['laptop-moi', 'laptop-cu-re-hon-toi-70', 'laptop-moi-nhap-khau', 'may-ban'] as $sk) {
                        if (!empty($rules[$sk]) && is_array($rules[$sk])) {
                            $bList = isset($rules[$sk]['brands']) && is_array($rules[$sk]['brands'])
                                ? array_filter($rules[$sk]['brands'])
                                : (!isset($rules[$sk]['config_ids']) ? array_filter($rules[$sk]) : []);
                            $cList = isset($rules[$sk]['config_ids']) && is_array($rules[$sk]['config_ids'])
                                ? array_filter(array_map('intval', $rules[$sk]['config_ids']))
                                : [];
                            if (count($bList) > 0 || count($cList) > 0) {
                                $hasAny = true;
                                break;
                            }
                        }
                    }
                    $inScope = !$hasAny;
                } elseif (!empty($rules[$groupKey]) && is_array($rules[$groupKey])) {
                    $bList = isset($rules[$groupKey]['brands']) && is_array($rules[$groupKey]['brands'])
                        ? array_filter($rules[$groupKey]['brands'])
                        : (!isset($rules[$groupKey]['config_ids']) ? array_filter($rules[$groupKey]) : []);
                    $cList = isset($rules[$groupKey]['config_ids']) && is_array($rules[$groupKey]['config_ids'])
                        ? array_filter(array_map('intval', $rules[$groupKey]['config_ids']))
                        : [];
                    $inScope = (count($bList) > 0 || count($cList) > 0);
                }

                if (!$inScope) {
                    continue;
                }

                if ($subCat !== '' && $subCat !== 'all') {
                    if (!$product || Upsale::resolveGroupKey($product) !== $subCat) {
                        continue;
                    }
                }

                $matchedIds[] = (int) $item->id;
            }
        }

        $matchedIds = array_values(array_unique($matchedIds));
        if (empty($matchedIds)) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy sản phẩm nào trong danh mục này!',
            ], 404);
        }

        DB::beginTransaction();
        try {
            Upsale::whereIn('id', $matchedIds)->delete();
            DB::commit();
            Upsale::flushUpsaleCache();

            return response()->json([
                'success'       => true,
                'deleted_count' => count($matchedIds),
                'deleted_ids'   => $matchedIds,
                'message'       => 'Đã xóa toàn bộ ' . count($matchedIds) . ' sản phẩm thuộc danh mục khỏi Upsale!',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi xóa danh mục: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function deleteItem(Request $request, $id)
    {
        Upsale::destroy($id);
        Upsale::flushUpsaleCache();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Đã xóa sản phẩm khỏi danh sách Upsale!']);
        }
        return redirect()->back()->with('success', 'Đã xóa sản phẩm khỏi danh sách Upsale!');
    }
}