<?php

namespace App\Services;

use App\Model\Category;
use App\Model\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bộ lọc & phân trang gọn nhẹ cho mọi trang danh sách sản phẩm
 * (Máy bàn, Linh kiện Laptop/PC, Màn hình, Thiết bị văn phòng/mạng/lưu trữ, Phụ kiện, Phần mềm...).
 */
class ListingFilterService
{
    const PER_PAGE = 20;

    const ALL_TYPES = [
        'may-ban', 'man-hinh-may-tinh', 'phu-kien', 'linh-kien-pc',
        'linh-kien-laptop', 'thiet-bi-luu-tru', 'may-tinh-bang',
        'thiet-bi-van-phong', 'thiet-bi-mang', 'phan-mem',
        'dong-ho-thong-minh', 'hang-thanh-ly',
    ];

    const STANDARD_PRICE_SLUGS = [
        'duoi-500-nghin', 'tu-500-1-trieu', 'tu-1-3-trieu', 'tu-3-5-trieu', 'tu-5-10-trieu', 'tren-10-trieu',
        'duoi-500k', 'tu-500k-1tr', 'tu-1-2-trieu', 'tu-2-5-trieu', 'tren-5-trieu',
    ];

    /**
     * Xóa cache chỉ mục & cây parameter sau khi cập nhật danh mục hoặc sản phẩm trong Admin.
     */
    public static function flushCatalogCache(?string $productType = null): void
    {
        $types = $productType ? [$productType] : self::ALL_TYPES;
        foreach ($types as $t) {
            Cache::forget("listing_index_v2_{$t}");
            Cache::forget("listing_index_v3_{$t}");
            Cache::forget("listing_index_v4_{$t}");
            foreach (['vi', 'en'] as $loc) {
                Cache::forget('page_params_' . md5(json_encode([$t, $loc])));
            }
        }
        foreach (['vi', 'en'] as $loc) {
            Cache::forget('page_params_' . md5(json_encode([['ram-laptop', 'ram-desktop', 'ssd'], $loc])));
        }
        Cache::forget('pc_parameters');
        Cache::forget('pc_category_home');
        app(ParameterTreeResolver::class)->flushCache();
        if (class_exists(\App\Support\CategoryVisibility::class)) {
            \App\Support\CategoryVisibility::flushCache();
        }
    }

    /**
     * Trả về chỉ mục gọn nhẹ (id, giá, giảm giá, trạng thái, ngày tạo, tập parameter_id & slug_value)
     * cho 1 loại sản phẩm, cache 30 phút.
     */
    public function catalogIndex($productType = 'may-ban')
    {
        return Cache::remember("listing_index_v4_{$productType}", 1800, function () use ($productType) {
            $pq = DB::table('products')->where('active', 1);
            if ($productType === 'hang-thanh-ly') {
                $pq->whereIn('type', ['ram-laptop', 'ram-desktop', 'ssd']);
            } else {
                $pq->where('type', $productType);
            }
            $hasCatIdCol = Schema::hasColumn('products', 'category_id');
            $cols = ['id', 'type', 'condition', 'status', 'flash_sale', 'created_at'];
            if ($hasCatIdCol) {
                $cols[] = 'category_id';
            }
            $products = $pq
                ->select($cols)
                ->get()
                ->keyBy('id');

            if ($products->isEmpty()) {
                return [];
            }

            $ids = $products->keys()->all();

            // Cấu hình active đầu tiên cho mỗi sản phẩm (đầy đủ id & good_price để tính MerchantPricing)
            $configs = DB::table('configs as cf')
                ->join('colors as c', 'c.id', '=', 'cf.color_id')
                ->whereIn('c.product_id', $ids)
                ->where('c.active', 1)
                ->where('cf.active', 1)
                ->orderBy('c.id', 'asc')
                ->orderBy('cf.id', 'asc')
                ->select('c.product_id', 'cf.id', 'cf.price', 'cf.price_promotion', 'cf.good_price')
                ->get();

            $firstCfgByProd = [];
            foreach ($configs as $cf) {
                if (!isset($firstCfgByProd[$cf->product_id])) {
                    $firstCfgByProd[$cf->product_id] = $cf;
                }
            }

            $targetedPromos = \App\Support\MerchantPricing::configTargetedPromotions();
            $noGiftAmount   = \App\Support\MerchantPricing::defaultNoGiftAmount();
            $promoGiftProds = Product::whereIn('id', $ids)
                ->select('id', 'type')
                ->with(['promotion', 'gift'])
                ->get()
                ->keyBy('id');

            $priceByProd = [];
            foreach ($firstCfgByProd as $pid => $cf) {
                $prodModel = $promoGiftProds->get($pid);
                if ($prodModel) {
                    $mp = \App\Support\MerchantPricing::calculate($cf, $prodModel, $targetedPromos, $noGiftAmount);
                    $origP = max((float) ($cf->price ?? 0), (float) ($mp['base'] ?? 0));
                    $effP  = ($mp['effective'] ?? 0) > 0 ? (float) $mp['effective'] : $origP;
                } else {
                    $origP = (float) ($cf->price ?? 0);
                    $effP  = (float) ($cf->price_promotion ?: $origP);
                }
                $priceByProd[$pid] = [
                    'p'  => $origP,
                    'pp' => $effP,
                ];
            }

            // Danh sách parameter_id & slug_value từ parameter_product (giữ cả node cha không có slug_value)
            $paramRows = DB::table('parameter_product as pp')
                ->join('parameters as pr', 'pr.id', '=', 'pp.parameter_id')
                ->whereIn('pp.product_id', $ids)
                ->select('pp.product_id', 'pp.parameter_id', 'pr.slug_value')
                ->get();

            $pidsByProd = [];
            $slugsByProd = [];
            foreach ($paramRows as $pr) {
                $pidsByProd[$pr->product_id][] = (int) $pr->parameter_id;
                $sv = strtolower(trim((string) $pr->slug_value));
                if ($sv !== '') {
                    $slugsByProd[$pr->product_id][] = $sv;
                }
            }

            $out = [];
            foreach ($products as $pid => $p) {
                if (!isset($priceByProd[$pid])) {
                    continue;
                }
                $price = $priceByProd[$pid]['p'];
                $proPrice = $priceByProd[$pid]['pp'];
                $pids = array_values(array_unique($pidsByProd[$pid] ?? []));
                $slugs = array_values(array_unique($slugsByProd[$pid] ?? []));
                $out[] = [
                    'id'     => (int) $pid,
                    'cat_id' => $hasCatIdCol ? (int) ($p->category_id ?? 0) : 0,
                    'p'      => $price,
                    'pp'     => $proPrice,
                    'disc'   => ($price > 0 && $proPrice > 0) ? max(0, $price - $proPrice) : 0,
                    'cond'   => (int) $p->condition,
                    'status' => (int) $p->status,
                    'fs'     => (int) $p->flash_sale,
                    'ts'     => $p->created_at ? strtotime((string) $p->created_at) : 0,
                    'pids'   => $pids,
                    'slugs'  => $slugs,
                ];
            }

            return $out;
        });
    }

    /**
     * Áp dụng lọc + sắp xếp + phân trang + đếm số lượng theo từng bộ lọc cho /may-ban và /may-ban-{slug}.
     */
    public function queryPC(array $filters, string $sort = 'noi-bat', int $page = 1, int $perPage = self::PER_PAGE, ?Category $category = null, $parameters = null, $activeParamGroup = null): array
    {
        return $this->queryCatalog('may-ban', $filters, $sort, $page, $perPage, $category, $parameters, $activeParamGroup);
    }

    /**
     * Tổng quát hóa bộ lọc + sắp xếp + phân trang SSR(20) + đếm option cho mọi loại trang danh sách sản phẩm.
     */
    public function queryCatalog(string $productType, array $filters, string $sort = 'noi-bat', int $page = 1, int $perPage = self::PER_PAGE, ?Category $category = null, $parameters = null, $activeParamGroup = null): array
    {
        $all = $this->catalogIndex($productType);
        $resolver = app(ParameterTreeResolver::class);

        // 1. Lọc nền theo cấu hình cây parameter section=2 của danh mục
        $rules = $resolver->buildCategoryGroupRules($category, $productType);
        $catFlashSale = $rules['flash_sale'];
        $catParamGroups = $rules['groups'];

        $filterByCatId = ($category && $productType === 'phu-kien' && (int) ($category->id ?? 0) > 0)
            ? (int) $category->id
            : 0;

        $baseRows = [];
        foreach ($all as $item) {
            if ($filterByCatId > 0) {
                $catMatched = ((int) ($item['cat_id'] ?? 0) === $filterByCatId);
                if (!empty($catParamGroups)) {
                    if (!$catMatched && !$this->matchesParamGroups($item, $catParamGroups)) {
                        continue;
                    }
                } elseif (!$catMatched) {
                    continue;
                }
            } elseif (!empty($catParamGroups) && !$this->matchesParamGroups($item, $catParamGroups)) {
                continue;
            }

            if ($catFlashSale !== null && $item['fs'] !== $catFlashSale) {
                continue;
            }
            $baseRows[] = $item;
        }

        // Memoize mở rộng filter người dùng để đếm optionCounts nhanh O(1)
        $expandedCache = [];

        // 2. Lọc theo lựa chọn hiện tại của người dùng
        $matched = [];
        foreach ($baseRows as $item) {
            if ($this->matchesUserFilters($item, $filters, $productType, $resolver, $expandedCache)) {
                $matched[] = $item;
            }
        }

        // 3. Sắp xếp: luôn ưu tiên Còn hàng -> Sắp về -> Vui lòng gọi -> Tạm hết -> Hết hàng
        usort($matched, function ($a, $b) use ($sort) {
            $wa = $this->statusWeight($a['status']);
            $wb = $this->statusWeight($b['status']);
            if ($wa !== $wb) {
                return $wb <=> $wa;
            }
            switch ($sort) {
                case 'ban-chay':
                    if ($b['fs'] !== $a['fs']) return $b['fs'] <=> $a['fs'];
                    return $b['cond'] <=> $a['cond'];
                case 'giam-gia':
                    if ($b['disc'] !== $a['disc']) return $b['disc'] <=> $a['disc'];
                    return $b['cond'] <=> $a['cond'];
                case 'moi':
                    return $b['ts'] <=> $a['ts'];
                case 'gia-thap':
                    return $a['pp'] <=> $b['pp'];
                case 'gia-cao':
                    return $b['pp'] <=> $a['pp'];
                case 'noi-bat':
                default:
                    return $b['cond'] <=> $a['cond'];
            }
        });

        $total = count($matched);
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;
        $slice = array_slice($matched, $offset, $perPage);
        $pageIds = array_column($slice, 'id');

        // 4. Hydrate CHỈ đúng các sản phẩm của trang hiện tại (mặc định 20 bản ghi)
        $products = collect();
        if (!empty($pageIds)) {
            $isDefault = function_exists('is_default_locale') ? is_default_locale() : true;
            $locale = function_exists('current_locale') ? current_locale() : 'vi';
            $withRels = [
                'color' => function ($q) {
                    $q->where('active', 1)
                        ->select('id', 'product_id', 'code', 'name', 'active')
                        ->with(['config' => function ($qc) {
                            $qc->where('active', 1)
                                ->select('id', 'color_id', 'name', 'slug', 'price', 'price_promotion', 'price_hssv', 'active', 'sl_inventory', 'gift_image', 'good_price');
                        }]);
                },
                'gift' => function ($q) use ($isDefault, $locale) {
                    if (!$isDefault) {
                        $q->withTranslation($locale);
                    }
                },
                'promotion' => function ($q) use ($isDefault, $locale) {
                    if (!$isDefault) {
                        $q->withTranslation($locale);
                    }
                },
            ];
            if (!$isDefault) {
                $withRels['translations'] = function ($q) use ($locale) {
                    $q->where('locale', $locale);
                };
            }
            $loaded = Product::with($withRels)
                ->select([
                    'id', 'name', 'slug', 'type', 'picture', 'resize_picture',
                    'active', 'flash_sale', 'condition', 'event', 'promo', 'status',
                    'point_review', 'count_review', 'min_price',
                    'config_public_1', 'config_public_2', 'config_public_3',
                    'config_public_4', 'config_public_5',
                ])
                ->whereIn('id', $pageIds)
                ->get()
                ->keyBy('id');

            $ordered = [];
            foreach ($pageIds as $pid) {
                if ($loaded->has($pid)) {
                    $ordered[] = $loaded->get($pid);
                }
            }
            $products = collect($ordered);
        }

        // 5. Tính nhanh số sản phẩm (N) cho từng option bộ lọc + nhóm con đang mở + khoảng giá
        $optionCounts = [];
        $countGroups = [];
        if ($parameters) {
            foreach ($parameters as $param) {
                $sn = strtolower(trim((string) $param->slug_name));
                if (in_array($sn, ParameterTreeResolver::SYSTEM_SLUGS, true)) {
                    continue;
                }
                if (!$param->child || $param->child->count() === 0) {
                    continue;
                }
                $countGroups[(string) $param->slug_name] = $param->child;
            }
        }
        if ($activeParamGroup && $activeParamGroup->child && $activeParamGroup->child->count() > 0) {
            $countGroups[(string) $activeParamGroup->slug_name] = $activeParamGroup->child;
        }

        foreach ($countGroups as $group => $children) {
            foreach ($children as $child) {
                $val = strtolower(trim((string) $child->slug_value));
                if ($val === '' || $val === 'tat-ca') {
                    continue;
                }
                $test = $filters;
                $test[$group] = $val;
                $cnt = 0;
                foreach ($baseRows as $item) {
                    if ($this->matchesUserFilters($item, $test, $productType, $resolver, $expandedCache)) {
                        $cnt++;
                    }
                }
                $optionCounts[$group . '|' . $val] = $cnt;
            }
        }

        // Luôn bổ sung bộ đếm khoảng giá tiêu chuẩn nếu bộ lọc DB không có muc-gia riêng
        if (!isset($countGroups['muc-gia'])) {
            foreach (self::STANDARD_PRICE_SLUGS as $pSlug) {
                $test = $filters;
                $test['muc-gia'] = $pSlug;
                $cnt = 0;
                foreach ($baseRows as $item) {
                    if ($this->matchesUserFilters($item, $test, $productType, $resolver, $expandedCache)) {
                        $cnt++;
                    }
                }
                $optionCounts['muc-gia|' . $pSlug] = $cnt;
            }
        }

        return [
            'products'     => $products,
            'total'        => $total,
            'remaining'    => max(0, $total - ($offset + $products->count())),
            'page'         => $page,
            'optionCounts' => $optionCounts,
        ];
    }

    /**
     * Đếm nhanh số sản phẩm khớp danh mục/bộ lọc chỉ từ chỉ mục in-memory (không hydrate Product hay tính optionCounts).
     */
    public function countCatalog(string $productType, array $filters = [], ?Category $category = null): int
    {
        $baseRows = $this->catalogIndex($productType);
        if (empty($baseRows)) {
            return 0;
        }

        $cleanFilters = [];
        foreach ($filters as $k => $v) {
            if ($v === '' || $v === null || in_array((string) $k, ['page', 'sort', 'limit', 'by', 'order', 'view'], true)) {
                continue;
            }
            $cleanFilters[$k] = $v;
        }

        $resolver = app(ParameterTreeResolver::class);
        $catRules = $category
            ? $resolver->buildCategoryGroupRules($category, $productType)
            : ['flash_sale' => null, 'groups' => []];

        $flashSaleLock = $catRules['flash_sale'] ?? null;
        $catGroups = $catRules['groups'] ?? [];

        if ($flashSaleLock === null && empty($catGroups) && empty($cleanFilters)) {
            return count($baseRows);
        }

        $expandedCache = [];
        $count = 0;
        foreach ($baseRows as $item) {
            if ($flashSaleLock !== null && (int) ($item['fs'] ?? 0) !== (int) $flashSaleLock) {
                continue;
            }
            if (!empty($catGroups) && !$this->matchesParamGroups($item, $catGroups)) {
                continue;
            }
            if (!empty($cleanFilters) && !$this->matchesUserFilters($item, $cleanFilters, $productType, $resolver, $expandedCache)) {
                continue;
            }
            $count++;
        }

        return $count;
    }

    private function statusWeight(int $st): int
    {
        switch ($st) {
            case 1: return 5;
            case 2: return 4;
            case 3: return 3;
            case 4: return 2;
            case 0: return 1;
            default: return 0;
        }
    }

    /**
     * Khớp theo nhóm parameter_id: OR trong cùng 1 nhóm gốc, AND giữa các nhóm gốc khác nhau.
     */
    private function matchesParamGroups(array $item, array $groups): bool
    {
        if (empty($item['pids'])) {
            return false;
        }
        $pidMap = array_flip($item['pids']);
        foreach ($groups as $allowedIds) {
            $hit = false;
            foreach ($allowedIds as $pid) {
                if (isset($pidMap[$pid])) {
                    $hit = true;
                    break;
                }
            }
            if (!$hit) {
                return false;
            }
        }
        return true;
    }

    private function matchesUserFilters(array $item, array $filters, string $productType, ParameterTreeResolver $resolver, array &$expandedCache): bool
    {
        $pidMap = null;
        foreach ($filters as $key => $rawVal) {
            $val = strtolower(trim((string) $rawVal));
            if ($val === '' || $val === 'tat-ca') {
                continue;
            }
            if ($key === 'muc-gia') {
                $price = $item['pp'];
                if ($this->matchesPriceRangeSlug($price, $val, $matchedRange)) {
                    if (!$matchedRange) {
                        return false;
                    }
                    continue;
                }
            }

            $cacheKey = $productType . '|' . $key . '|' . $val;
            if (!array_key_exists($cacheKey, $expandedCache)) {
                $expandedCache[$cacheKey] = $resolver->expandFilterToParamIds($productType, (string) $key, $val);
            }
            $expandedIds = $expandedCache[$cacheKey];

            if (!empty($expandedIds)) {
                if ($pidMap === null) {
                    $pidMap = !empty($item['pids']) ? array_flip($item['pids']) : [];
                }
                $hit = false;
                foreach ($expandedIds as $eid) {
                    if (isset($pidMap[$eid])) {
                        $hit = true;
                        break;
                    }
                }
                if (!$hit) {
                    return false;
                }
                continue;
            }

            // Fallback theo slug_value nếu không tìm thấy node trong cây parameter
            $hit = false;
            foreach ($item['slugs'] as $s) {
                if ($s === $val || strpos($s, $val) !== false) {
                    $hit = true;
                    break;
                }
            }
            if (!$hit) {
                return false;
            }
        }
        return true;
    }

    /**
     * Phân tích linh hoạt mọi mẫu slug khoảng giá (duoi-500k, duoi-500-nghin, tu-500-1-trieu, tu-500k-1tr, tu-1-den-3-trieu, tren-10-trieu).
     */
    private function matchesPriceRangeSlug(float $price, string $val, &$passed): bool
    {
        $unitMul = function ($unit) {
            return ($unit === 'trieu' || $unit === 'tr') ? 1000000 : 1000;
        };

        if (preg_match('/^duoi-(\d+)-?(trieu|tr|nghin|k)(?:$|-)/', $val, $m)) {
            $passed = $price < ((int) $m[1] * $unitMul($m[2]));
            return true;
        }
        if (preg_match('/^tu-(\d+)(k|nghin|tr|trieu)?-(?:den-)?(\d+)-?(trieu|tr|nghin|k)(?:$|-)/', $val, $m)) {
            $minNum = (int) $m[1];
            $minUnitRaw = $m[2] ?? '';
            $maxNum = (int) $m[3];
            $maxUnitRaw = $m[4];

            if ($minUnitRaw === '') {
                // Xử lý tu-500-1-trieu -> 500 nghìn đến 1 triệu (thay vì 500 triệu - 1 triệu)
                $minUnitRaw = (($maxUnitRaw === 'trieu' || $maxUnitRaw === 'tr') && $minNum > $maxNum)
                    ? 'nghin'
                    : $maxUnitRaw;
            }

            $minVal = $minNum * $unitMul($minUnitRaw);
            $maxVal = $maxNum * $unitMul($maxUnitRaw);
            $passed = ($price >= $minVal && $price <= $maxVal);
            return true;
        }
        if (preg_match('/^tren-(\d+)-?(trieu|tr|nghin|k)(?:$|-)/', $val, $m)) {
            $passed = $price > ((int) $m[1] * $unitMul($m[2]));
            return true;
        }

        $passed = true;
        return false;
    }
}
