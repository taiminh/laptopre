<?php

namespace App\Support;

use App\Model\Category;
use App\Model\Parameter;
use App\Services\ListingFilterService;
use App\Services\ParameterTreeResolver;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CategoryVisibility
{
    const CACHE_PREFIX = 'cat_vis_counts_v1';
    const CACHE_TTL = 1800;

    protected static $urlCountMemo = [];
    protected static $laptopBaseIds = null;
    protected static $laptopSearchIds = null;
    protected static $prodParamIds = null;
    protected static $allParamsByType = [];
    protected static $catalogCatMap = null;
    protected static $laptopCatMap = null;

    const CATALOG_TYPES = [
        'may-ban', 'man-hinh-may-tinh', 'phu-kien', 'linh-kien-pc',
        'linh-kien-laptop', 'thiet-bi-luu-tru', 'may-tinh-bang',
        'thiet-bi-van-phong', 'thiet-bi-mang', 'phan-mem',
        'dong-ho-thong-minh', 'hang-thanh-ly',
    ];

    /**
     * Xoá cache thống kê hiển thị danh mục khi cập nhật sản phẩm hoặc menu.
     */
    public static function flushCache(): void
    {
        self::$urlCountMemo = [];
        self::$laptopBaseIds = null;
        self::$laptopSearchIds = null;
        self::$prodParamIds = null;
        self::$allParamsByType = [];
        self::$catalogCatMap = null;
        self::$laptopCatMap = null;

        foreach (['vi', 'en'] as $loc) {
            Cache::forget('i18n:' . $loc . ':header_menus_v4');
            Cache::forget('i18n:' . $loc . ':header_menus_v3');
            Cache::forget('mob_drawer_panes_v3_' . $loc);
            Cache::forget('mob_drawer_panes_v4_' . $loc);
        }
        foreach (self::CATALOG_TYPES as $t) {
            Cache::forget(self::CACHE_PREFIX . ':brands:' . $t);
        }
        Cache::forget(self::CACHE_PREFIX . ':menu_counts');
    }

    /**
     * Lọc toàn bộ cây danh mục 3 cấp cho Menu PC & Mobile:
     * - Ẩn mọi danh mục con có 0 sản phẩm.
     * - Ẩn mọi nhóm cấp 2 không còn mục con khả dụng (hoặc bản thân 0 sản phẩm khi không có con).
     * - Gán lại slug nhóm cấp 2 về slug danh mục cha cấp 1 nếu slug nhóm là đường dẫn giả/404.
     * - Ẩn luôn danh mục gốc cấp 1 nếu cả trang gốc lẫn các nhóm đều không có sản phẩm.
     */
    public static function filterHeaderCategories($categories)
    {
        if (!$categories || $categories->isEmpty()) {
            return collect();
        }

        $visibleTop = collect();
        foreach ($categories as $top) {
            $topClone = clone $top;
            $topFallbackSlug = ltrim((string) $top->slug, '/');
            $filteredGroups = collect();

            $groups = $top->child ? $top->child : collect();
            foreach ($groups as $grp) {
                $grpClone = clone $grp;
                $origLeaves = $grp->child ? $grp->child : collect();

                if ($origLeaves->isNotEmpty()) {
                    $visibleLeaves = $origLeaves->filter(function ($leaf) {
                        return self::countForUrlOrSlug((string) $leaf->slug) > 0;
                    })->values();

                    if ($visibleLeaves->isEmpty()) {
                        continue;
                    }
                    $grpClone->setRelation('child', $visibleLeaves);

                    // Đảm bảo link heading "Xem tất cả >" của nhóm không dẫn sang trang 404
                    if (!self::isValidMenuGroupRoute((string) $grpClone->slug)) {
                        $grpClone->slug = $topFallbackSlug;
                    }
                    $filteredGroups->push($grpClone);
                } else {
                    if (self::countForUrlOrSlug((string) $grp->slug) <= 0) {
                        continue;
                    }
                    $grpClone->setRelation('child', collect());
                    $filteredGroups->push($grpClone);
                }
            }

            $topCount = self::countForUrlOrSlug((string) $top->slug);
            if ($topCount <= 0 && $filteredGroups->isEmpty()) {
                continue;
            }

            $topClone->setRelation('child', $filteredGroups);
            $visibleTop->push($topClone);
        }

        return $visibleTop->values();
    }

    /**
     * Lọc danh sách nút danh mục con ($brands) trên các trang danh mục (vd: DANH MỤC LINH KIỆN),
     * ẩn hoàn toàn những mục hiện đang có 0 sản phẩm.
     */
    public static function filterPageBrands(string $type, $brands)
    {
        if (!$brands || (is_object($brands) && method_exists($brands, 'isEmpty') && $brands->isEmpty())) {
            return collect();
        }

        $items = $brands instanceof Collection ? $brands : collect($brands);
        $visibleMap = Cache::remember(self::CACHE_PREFIX . ':brands:' . $type, self::CACHE_TTL, function () use ($type, $items) {
            $map = [];
            foreach ($items as $brand) {
                $rawSlug = '';
                if (!empty($brand->slug_value)) {
                    $rawSlug = (string) $brand->slug_value;
                } elseif (!empty($brand->slug)) {
                    $rawSlug = (string) $brand->slug;
                } elseif (!empty($brand->slug_name)) {
                    $rawSlug = (string) $brand->slug_name;
                }
                if ($rawSlug === '') {
                    continue;
                }
                $prefix = isset($brand->type) && $brand->type !== '' ? (string) $brand->type : $type;
                if ($prefix === 'man-hinh-may-tinh' && strpos($rawSlug, 'man-hinh-') === 0) {
                    $rawSlug = substr($rawSlug, strlen('man-hinh-'));
                }
                $expectedPath = ($prefix !== '' && strpos($rawSlug, $prefix . '-') !== 0)
                    ? ($prefix . '-' . $rawSlug)
                    : $rawSlug;
                $cnt = self::countForUrlOrSlug($expectedPath);
                $map[$expectedPath] = $cnt > 0;
            }
            return $map;
        });

        return $items->filter(function ($brand) use ($type, $visibleMap) {
            $rawSlug = (string) ($brand->slug_value ?? $brand->slug ?? $brand->slug_name ?? '');
            if ($rawSlug === '') {
                return true;
            }
            $prefix = isset($brand->type) && $brand->type !== '' ? (string) $brand->type : $type;
            if ($prefix === 'man-hinh-may-tinh' && strpos($rawSlug, 'man-hinh-') === 0) {
                $rawSlug = substr($rawSlug, strlen('man-hinh-'));
            }
            $expectedPath = ($prefix !== '' && strpos($rawSlug, $prefix . '-') !== 0)
                ? ($prefix . '-' . $rawSlug)
                : $rawSlug;

            if (array_key_exists($expectedPath, $visibleMap)) {
                return (bool) $visibleMap[$expectedPath];
            }
            return self::countForUrlOrSlug($expectedPath) > 0;
        })->values();
    }

    /**
     * Lọc mảng lối tắt / link tĩnh (Mobile shortcuts, featured tiles, utility tiles...)
     * để loại bỏ link trỏ tới trang danh mục có 0 sản phẩm.
     */
    public static function filterLinkItems(array $items, string $urlKey = 'url'): array
    {
        $filtered = [];
        foreach ($items as $it) {
            $u = trim((string) ($it[$urlKey] ?? ''));
            if ($u === '' || self::countForUrlOrSlug($u) > 0) {
                $filtered[] = $it;
            }
        }
        return $filtered;
    }

    /**
     * Kiểm tra một URL/slug danh mục có sản phẩm active hiển thị hay không.
     */
    public static function hasProductsForUrl(string $rawUrl): bool
    {
        return self::countForUrlOrSlug($rawUrl) > 0;
    }

    /**
     * Chuẩn hoá URL hoặc slug đầu vào (hỗ trợ cả URL tuyệt đối và prefix /en/, /vi/).
     */
    protected static function normalizeSlugOrUrl(string $raw): string
    {
        $s = trim($raw);
        if ($s === '') {
            return '';
        }
        if (preg_match('~^(?:https?:)?//~i', $s)) {
            $parsed = @parse_url($s);
            if (is_array($parsed)) {
                $s = (string) ($parsed['path'] ?? '');
                if (!empty($parsed['query'])) {
                    $s .= '?' . $parsed['query'];
                }
            }
        }
        $s = ltrim($s, '/');
        $s = preg_replace('~^(?:en|vi)(?=/|$)~i', '', $s);
        $s = ltrim((string) $s, '/');
        return $s;
    }

    /**
     * Đếm số sản phẩm khớp thực tế với 1 URL/slug danh mục.
     */
    public static function countForUrlOrSlug(string $rawSlug): int
    {
        $clean = self::normalizeSlugOrUrl((string) $rawSlug);
        if ($clean === '') {
            return 0;
        }
        if (isset(self::$urlCountMemo[$clean])) {
            return self::$urlCountMemo[$clean];
        }

        // Các trang nội dung / chiến dịch / tin tức / tìm kiếm luôn hợp lệ
        if (preg_match('~^(?:khuyen-mai|tin-tuc|cau-hoi-thuong-gap|ban-hang-doanh-nghiep|dai-tiec-build-pc|build-pc|gio-hang|lich-su-mua-hang|tai-khoan|tim-kiem|back-to-school)(?:[/?#]|$)~i', $clean)) {
            return self::$urlCountMemo[$clean] = 999;
        }

        $parts = explode('?', $clean, 2);
        $path = rtrim(strtolower($parts[0]), '/');
        $queryStr = $parts[1] ?? '';
        $filters = [];
        if ($queryStr !== '') {
            parse_str($queryStr, $filters);
        }

        // 1. Nhóm Laptop (laptop, laptop-moi, laptop-{sub})
        if ($path === 'laptop-moi' || $path === 'laptop' || strpos($path, 'laptop-') === 0) {
            return self::$urlCountMemo[$clean] = self::countLaptopPath($path, $filters);
        }

        // 2. Các ngành hàng khác (đếm nhanh qua chỉ mục ListingFilterService::countCatalog, 0 hydration/SQL thừa)
        $lfs = app(ListingFilterService::class);

        foreach (self::CATALOG_TYPES as $t) {
            if ($path === $t) {
                return self::$urlCountMemo[$clean] = $lfs->countCatalog($t, $filters, null);
            }
            if (strpos($path, $t . '-') === 0) {
                $sub = substr($path, strlen($t . '-'));
                $cat = self::resolveCatalogCategory($t, $sub);
                if (!$cat) {
                    return self::$urlCountMemo[$clean] = 0;
                }
                return self::$urlCountMemo[$clean] = $lfs->countCatalog($t, $filters, $cat);
            }
        }

        return self::$urlCountMemo[$clean] = 0;
    }

    /**
     * Kiểm tra slug nhóm cấp 2 trên menu có phải route thật không (tránh nút "Xem tất cả >" bị 404).
     */
    public static function isValidMenuGroupRoute(string $rawSlug): bool
    {
        $clean = self::normalizeSlugOrUrl((string) $rawSlug);
        if ($clean === '') {
            return false;
        }
        $path = rtrim(strtolower(explode('?', $clean, 2)[0]), '/');
        if (in_array($path, self::CATALOG_TYPES, true) || in_array($path, ['laptop-moi', 'laptop', 'khuyen-mai', 'tin-tuc', 'cau-hoi-thuong-gap', 'ban-hang-doanh-nghiep'], true)) {
            return true;
        }
        if (strpos($path, 'laptop-') === 0) {
            $sub = substr($path, strlen('laptop-'));
            self::warmLaptopCatMap();
            return isset(self::$laptopCatMap[$sub]);
        }
        foreach (self::CATALOG_TYPES as $t) {
            if (strpos($path, $t . '-') === 0) {
                $sub = substr($path, strlen($t . '-'));
                return self::resolveCatalogCategory($t, $sub) !== null;
            }
        }
        return false;
    }

    protected static function countLaptopPath(string $path, array $filters): int
    {
        self::warmLaptopMaps();

        $isSearch = ($path === 'laptop');
        $candidateIds = $isSearch ? self::$laptopSearchIds : self::$laptopBaseIds;

        $category = null;
        if ($path === 'laptop-moi') {
            self::warmLaptopCatMap();
            $category = self::$laptopCatMap['moi'] ?? null;
        } elseif (strpos($path, 'laptop-') === 0) {
            $sub = substr($path, strlen('laptop-'));
            self::warmLaptopCatMap();
            $category = self::$laptopCatMap[$sub] ?? null;
            if (!$category) {
                return 0;
            }
        }

        if ($category) {
            $rules = app(ParameterTreeResolver::class)->buildCategoryGroupRules($category, 'laptop');
            $groups = $rules['groups'] ?? [];
            $fsFlag = $rules['flash_sale'] ?? null;

            if (!empty($groups) || $fsFlag !== null) {
                $filtered = [];
                foreach ($candidateIds as $pid => $meta) {
                    if ($fsFlag !== null && $meta['fs'] !== $fsFlag) {
                        continue;
                    }
                    $okAllGroups = true;
                    foreach ($groups as $g) {
                        $pidsNeeded = isset($g['param_ids']) && is_array($g['param_ids'])
                            ? $g['param_ids']
                            : (is_array($g) ? $g : []);
                        if (empty($pidsNeeded)) {
                            continue;
                        }
                        $hitGroup = false;
                        foreach ($pidsNeeded as $needId) {
                            if (isset($meta['pids'][(int) $needId])) {
                                $hitGroup = true;
                                break;
                            }
                        }
                        if (!$hitGroup) {
                            $okAllGroups = false;
                            break;
                        }
                    }
                    if ($okAllGroups) {
                        $filtered[$pid] = $meta;
                    }
                }
                $candidateIds = $filtered;
            }
        }

        if (!empty($filters)) {
            $ignoredKeys = ['page', 'sort', 'type', 'keyword', 'name', 'title'];
            $ignoredVals = ['tat-ca', 'gia-cao', 'gia-thap', 'zalo', '30'];
            foreach ($filters as $k => $v) {
                if (!$v || in_array((string) $k, $ignoredKeys, true) || in_array((string) $v, $ignoredVals, true)) {
                    continue;
                }
                $needle = strtolower(trim((string) $v));
                $matched = [];
                foreach ($candidateIds as $pid => $meta) {
                    foreach ($meta['slug_list'] as $sv) {
                        if (strpos($sv, $needle) !== false) {
                            $matched[$pid] = $meta;
                            break;
                        }
                    }
                }
                $candidateIds = $matched;
                if (empty($candidateIds)) {
                    break;
                }
            }
        }

        return count($candidateIds);
    }

    protected static function warmLaptopMaps(): void
    {
        if (self::$laptopBaseIds !== null) {
            return;
        }

        $baseRows = DB::table('products')
            ->where('active', 1)
            ->where('type', 'like', '%laptop%')
            ->select('id', 'type', 'flash_sale')
            ->get();

        $validPriceRows = DB::table('products as p')
            ->where('p.active', 1)
            ->where('p.type', 'laptop')
            ->whereExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('colors')
                    ->join('configs', 'configs.color_id', '=', 'colors.id')
                    ->whereColumn('colors.product_id', 'p.id')
                    ->where('colors.active', 1)
                    ->where('configs.active', 1)
                    ->where('configs.price', '>', 0);
            })
            ->pluck('p.id')
            ->flip()
            ->all();

        $allIds = $baseRows->pluck('id')->all();
        $paramMap = [];
        if (!empty($allIds)) {
            $ppRows = DB::table('parameter_product as pp')
                ->join('parameters as pr', 'pr.id', '=', 'pp.parameter_id')
                ->whereIn('pp.product_id', $allIds)
                ->select('pp.product_id', 'pp.parameter_id', 'pr.slug_value')
                ->get();
            foreach ($ppRows as $r) {
                $pid = (int) $r->product_id;
                if (!isset($paramMap[$pid])) {
                    $paramMap[$pid] = ['pids' => [], 'slugs' => [], 'slug_list' => []];
                }
                $paramMap[$pid]['pids'][(int) $r->parameter_id] = true;
                $sv = strtolower(trim((string) $r->slug_value));
                if ($sv !== '') {
                    $paramMap[$pid]['slugs'][$sv] = true;
                    $paramMap[$pid]['slug_list'][$sv] = $sv;
                }
            }
        }

        $baseOut = [];
        $searchOut = [];
        foreach ($baseRows as $row) {
            $pid = (int) $row->id;
            $pm = $paramMap[$pid] ?? ['pids' => [], 'slugs' => [], 'slug_list' => []];
            $meta = [
                'fs'        => (int) $row->flash_sale,
                'pids'      => $pm['pids'],
                'slugs'     => $pm['slugs'],
                'slug_list' => array_values($pm['slug_list']),
            ];
            $baseOut[$pid] = $meta;
            if ($row->type === 'laptop' && isset($validPriceRows[$pid])) {
                $searchOut[$pid] = $meta;
            }
        }

        self::$laptopBaseIds = $baseOut;
        self::$laptopSearchIds = $searchOut;
    }

    protected static function warmLaptopCatMap(): void
    {
        if (self::$laptopCatMap !== null) {
            return;
        }
        $rows = Category::with('parameter')->where('type', 'laptop')->get();
        $map = [];
        foreach ($rows as $row) {
            $slug = strtolower(trim((string) $row->slug));
            if ($slug !== '' && !isset($map[$slug])) {
                $map[$slug] = $row;
            }
        }
        self::$laptopCatMap = $map;
    }

    protected static function warmCatalogMaps(): void
    {
        if (self::$catalogCatMap !== null) {
            return;
        }
        $cats = Category::with('parameter')->whereIn('type', self::CATALOG_TYPES)->get();
        $cMap = [];
        foreach ($cats as $cat) {
            $t = trim((string) $cat->type);
            $s = strtolower(trim((string) $cat->slug));
            if ($t !== '' && $s !== '' && !isset($cMap[$t][$s])) {
                $cMap[$t][$s] = $cat;
            }
        }
        self::$catalogCatMap = $cMap;

        $rootParams = Parameter::with(['child' => function ($qc) {
                $qc->orderBy('position', 'asc');
            }])
            ->whereIn('type', self::CATALOG_TYPES)
            ->where('parent_id', 0)
            ->get();
        foreach (self::CATALOG_TYPES as $t) {
            if (!isset(self::$allParamsByType[$t])) {
                self::$allParamsByType[$t] = collect();
            }
        }
        $ramTypes = ['ram-laptop', 'ram-desktop', 'ssd'];
        foreach ($rootParams as $rp) {
            $rt = trim((string) $rp->type);
            if (isset(self::$allParamsByType[$rt])) {
                self::$allParamsByType[$rt]->push($rp);
            }
        }
        if (self::$allParamsByType['hang-thanh-ly']->isEmpty()) {
            self::$allParamsByType['hang-thanh-ly'] = Parameter::with('child')
                ->whereIn('type', $ramTypes)
                ->where('parent_id', 0)
                ->get();
        }
    }

    protected static function resolveCatalogCategory(string $type, string $sub): ?Category
    {
        self::warmCatalogMaps();
        $subLow = strtolower(trim($sub));
        if (isset(self::$catalogCatMap[$type][$subLow])) {
            return self::$catalogCatMap[$type][$subLow];
        }

        $params = self::getParamsForType($type);
        $param = null;
        foreach ($params as $p) {
            $sn = strtolower(trim((string) $p->slug_name));
            if (in_array($sn, ParameterTreeResolver::SYSTEM_SLUGS, true)) {
                continue;
            }
            $sv = strtolower(trim((string) $p->slug_value));
            if ($sv === $subLow || $sn === $subLow || $sv === ($type . '-' . $subLow)) {
                $param = $p;
                break;
            }
        }

        if (!$param) {
            return null;
        }

        $virtual = new Category();
        $virtual->id = 0;
        $virtual->slug = $sub;
        $virtual->type = $type;
        $param->setRelation('pivot', (object) ['section' => 2]);
        $virtual->setRelation('parameter', collect([$param]));

        return $virtual;
    }

    protected static function getParamsForType(string $type)
    {
        if (isset(self::$allParamsByType[$type])) {
            return self::$allParamsByType[$type];
        }
        $pt = ($type === 'hang-thanh-ly') ? ['ram-laptop', 'ram-desktop', 'ssd'] : $type;
        return self::$allParamsByType[$type] = Parameter::with('child')
            ->whereIn('type', (array) $pt)
            ->where('parent_id', 0)
            ->get();
    }
}
