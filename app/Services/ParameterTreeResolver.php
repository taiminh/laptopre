<?php

namespace App\Services;

use App\Model\Category;
use App\Model\Parameter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Chuẩn hóa cây Parameter (cha -> con -> cháu), gộp nhóm OR trong cùng 1 gốc
 * và AND giữa các nhóm gốc khác nhau cho cả Trang chủ, Category & AJAX ListingFilterService.
 */
class ParameterTreeResolver
{
    const SYSTEM_SLUGS = ['flash-sale', 'gioi-han', 'sap-xep-theo', 'sap-xep-thu-tu'];
    const CACHE_KEY = 'param_tree_map_v1';

    /**
     * Trả về bản đồ cây parameter toàn site (cache 30 phút).
     */
    public function tree(): array
    {
        return Cache::remember(self::CACHE_KEY, 1800, function () {
            $rows = DB::table('parameters')
                ->select('id', 'parent_id', 'type', 'slug_name', 'slug_value', 'name', 'value', 'display', 'position')
                ->orderBy('position', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            $nodes = [];
            $childrenOf = [];
            $byTypeSlug = [];
            $byTypeGroupSlug = [];

            foreach ($rows as $r) {
                $id = (int) $r->id;
                $pid = (int) $r->parent_id;
                $type = trim((string) $r->type);
                $sn = strtolower(trim((string) $r->slug_name));
                $sv = strtolower(trim((string) $r->slug_value));

                $nodes[$id] = [
                    'id'         => $id,
                    'parent_id'  => $pid,
                    'type'       => $type,
                    'slug_name'  => $sn,
                    'slug_value' => $sv,
                    'name'       => (string) $r->name,
                    'value'      => (string) $r->value,
                    'display'    => (int) $r->display,
                    'position'   => (int) ($r->position ?? 0),
                ];

                if ($pid > 0) {
                    $childrenOf[$pid][] = $id;
                }

                if ($sv !== '') {
                    $byTypeSlug[$type . '|' . $sv][] = $id;
                    if ($sn !== '') {
                        $byTypeGroupSlug[$type . '|' . $sn . '|' . $sv][] = $id;
                    }
                }
            }

            // Tính root gốc cho mỗi node (chống vòng lặp nếu DB có parent_id lỗi)
            $rootOf = [];
            foreach ($nodes as $id => $node) {
                $cur = $id;
                $visited = [$cur => true];
                while (isset($nodes[$cur]) && $nodes[$cur]['parent_id'] > 0) {
                    $next = $nodes[$cur]['parent_id'];
                    if (!isset($nodes[$next]) || isset($visited[$next])) {
                        break;
                    }
                    $visited[$next] = true;
                    $cur = $next;
                }
                $rootOf[$id] = $cur;
            }

            // Tính danh sách chính nó + mọi hậu duệ (con, cháu, chắt...)
            $descendantsOf = [];
            foreach ($nodes as $id => $node) {
                $desc = [$id];
                $seen = [$id => true];
                $stack = $childrenOf[$id] ?? [];
                while (!empty($stack)) {
                    $cid = array_shift($stack);
                    if (isset($seen[$cid])) {
                        continue;
                    }
                    $seen[$cid] = true;
                    $desc[] = $cid;
                    if (!empty($childrenOf[$cid])) {
                        foreach ($childrenOf[$cid] as $gcid) {
                            if (!isset($seen[$gcid])) {
                                $stack[] = $gcid;
                            }
                        }
                    }
                }
                $descendantsOf[$id] = $desc;
            }

            return [
                'nodes'           => $nodes,
                'childrenOf'      => $childrenOf,
                'rootOf'          => $rootOf,
                'descendantsOf'   => $descendantsOf,
                'byTypeSlug'      => $byTypeSlug,
                'byTypeGroupSlug' => $byTypeGroupSlug,
            ];
        });
    }

    public function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Phân tích toàn bộ parameter section=2 của Category thành:
     * - metadata (flash_sale, limit, order, by)
     * - groups: mảng các nhóm parameter_id được phép (OR trong nhóm, AND giữa các nhóm).
     */
    public function buildCategoryGroupRules(?Category $category, ?string $productType = null): array
    {
        $rules = [
            'flash_sale' => null,
            'limit'      => null,
            'order'      => null,
            'by'         => null,
            'groups'     => [],
        ];

        if (!$category) {
            return $rules;
        }

        $catParams = $category->relationLoaded('parameter')
            ? $category->parameter
            : $category->parameter()->get();

        $tree = $this->tree();
        $checkedIds = [];
        $hasPivotSection = false;

        foreach ($catParams as $pr) {
            if ($category->exists) {
                $sec = isset($pr->pivot->section) ? (int) $pr->pivot->section : 0;
                if ($sec !== 2) {
                    continue;
                }
            }

            $sn = strtolower(trim((string) $pr->slug_name));
            $sv = trim((string) $pr->slug_value);

            if ($sn === 'flash-sale') {
                if (is_numeric($sv) && (int) $sv < 2) {
                    $rules['flash_sale'] = (int) $sv;
                }
                continue;
            }
            if ($sn === 'gioi-han') {
                if (is_numeric($sv) && (int) $sv > 0) {
                    $rules['limit'] = (int) $sv;
                }
                continue;
            }
            if ($sn === 'sap-xep-theo') {
                if ($sv !== '') {
                    $rules['order'] = $sv;
                }
                continue;
            }
            if ($sn === 'sap-xep-thu-tu') {
                if ($sv !== '') {
                    $rules['by'] = $sv;
                }
                continue;
            }

            $pid = (int) $pr->id;
            if ($pid > 0) {
                $checkedIds[$pid] = true;
            }
        }

        if (empty($checkedIds)) {
            return $rules;
        }

        // Gom các ID đã tích theo nhóm gốc (rootOf)
        $byRoot = [];
        foreach ($checkedIds as $pid => $_) {
            $rootId = $tree['rootOf'][$pid] ?? $pid;
            $byRoot[$rootId][$pid] = true;
        }

        foreach ($byRoot as $rootId => $idsMap) {
            $idsInGroup = array_keys($idsMap);

            // Leaf-most checked targets: các node được tích mà KHÔNG có hậu duệ nào dưới nó cũng được tích
            $targets = [];
            foreach ($idsInGroup as $id) {
                $hasCheckedDesc = false;
                foreach ($tree['descendantsOf'][$id] ?? [$id] as $d) {
                    if ($d !== $id && isset($idsMap[$d])) {
                        $hasCheckedDesc = true;
                        break;
                    }
                }
                if (!$hasCheckedDesc) {
                    $targets[] = $id;
                }
            }

            $allowed = [];
            foreach ($targets as $tid) {
                foreach ($tree['descendantsOf'][$tid] ?? [$tid] as $d) {
                    $allowed[$d] = true;
                }
            }

            // Nếu admin tích cả cha LẪN >= 2 con (hoặc tích hết các con trực tiếp),
            // giữ lại cả ID của node cha để sản phẩm chỉ gắn node cha vẫn không bị rớt.
            $targetSet = array_flip($targets);
            foreach ($idsInGroup as $anc) {
                if (isset($targetSet[$anc])) {
                    continue;
                }
                $directChildren = $tree['childrenOf'][$anc] ?? [];
                if (empty($directChildren)) {
                    continue;
                }
                $checkedDirect = 0;
                foreach ($directChildren as $dc) {
                    if (isset($idsMap[$dc])) {
                        $checkedDirect++;
                    }
                }
                if ($checkedDirect >= 2 || $checkedDirect >= count($directChildren)) {
                    $allowed[$anc] = true;
                }
            }

            if (!empty($allowed)) {
                $rules['groups'][] = array_values(array_map('intval', array_keys($allowed)));
            }
        }

        return $rules;
    }

    /**
     * Mở rộng lựa chọn filter của người dùng (groupSlug + valSlug) thành danh sách parameter_id (bao gồm hậu duệ).
     */
    public function expandFilterToParamIds(string $productType, string $groupSlug, string $valSlug): array
    {
        $groupSlug = strtolower(trim($groupSlug));
        $valSlug = strtolower(trim($valSlug));
        if ($valSlug === '') {
            return [];
        }

        $tree = $this->tree();
        $types = ($productType === 'hang-thanh-ly')
            ? ['ram-laptop', 'ram-desktop', 'ssd']
            : [$productType];

        $matched = [];

        // 1. Khớp chính xác theo type + slug_name + slug_value
        if ($groupSlug !== '') {
            foreach ($types as $t) {
                $k = $t . '|' . $groupSlug . '|' . $valSlug;
                if (!empty($tree['byTypeGroupSlug'][$k])) {
                    foreach ($tree['byTypeGroupSlug'][$k] as $id) {
                        $matched[$id] = true;
                    }
                }
            }
        }

        // 2. Trường hợp con có slug_name khác cha (vd pc-dong-bo -> loai-pc, phan-mem -> loai-phan-mem)
        if (empty($matched) && $groupSlug !== '') {
            foreach ($tree['nodes'] as $id => $node) {
                if (!in_array($node['type'], $types, true)) {
                    continue;
                }
                if ($node['slug_name'] !== $groupSlug && $node['slug_value'] !== $groupSlug) {
                    continue;
                }
                foreach ($tree['descendantsOf'][$id] ?? [$id] as $did) {
                    if (isset($tree['nodes'][$did]) && $tree['nodes'][$did]['slug_value'] === $valSlug) {
                        $matched[$did] = true;
                    }
                }
            }
        }

        // 3. Fallback theo type + slug_value
        if (empty($matched)) {
            foreach ($types as $t) {
                $k = $t . '|' . $valSlug;
                if (!empty($tree['byTypeSlug'][$k])) {
                    foreach ($tree['byTypeSlug'][$k] as $id) {
                        $matched[$id] = true;
                    }
                }
            }
        }

        if (empty($matched)) {
            return [];
        }

        $expanded = [];
        foreach (array_keys($matched) as $mid) {
            foreach ($tree['descendantsOf'][$mid] ?? [$mid] as $did) {
                $expanded[$did] = true;
            }
        }

        return array_values(array_map('intval', array_keys($expanded)));
    }

    /**
     * Áp dụng quy tắc cây parameter section=2 vào Eloquent Product query (dùng cho LaptopController, PageController...).
     */
    public function applyCategoryRulesToEloquentQuery($query, ?Category $category, ?string $productType = null): array
    {
        $rules = $this->buildCategoryGroupRules($category, $productType);

        if ($rules['flash_sale'] !== null) {
            $query->where('flash_sale', $rules['flash_sale']);
        }

        foreach ($rules['groups'] as $allowedIds) {
            $query->whereHas('parameter', function ($q) use ($allowedIds) {
                $q->whereIn('parameters.id', $allowedIds);
            });
        }

        return $rules;
    }

    /**
     * Xác định nhóm Parameter con cần hiển thị ngay dưới thẻ danh mục (vd Sạc laptop -> Sạc Asus, Sạc HP...).
     */
    public function resolveActiveParamGroup(string $productType, ?Category $category, $parameters = null): ?Parameter
    {
        if (!$category) {
            return null;
        }

        $tree = $this->tree();
        $isDefault = function_exists('is_default_locale') ? is_default_locale() : true;
        $locale = function_exists('current_locale') ? current_locale() : 'vi';

        $catParams = $category->relationLoaded('parameter')
            ? $category->parameter
            : $category->parameter()->get();

        $checkedIds = [];
        foreach ($catParams as $pr) {
            if ($category->exists) {
                $sec = isset($pr->pivot->section) ? (int) $pr->pivot->section : 0;
                if ($sec !== 2) {
                    continue;
                }
            }
            $sn = strtolower(trim((string) $pr->slug_name));
            if (in_array($sn, self::SYSTEM_SLUGS, true)) {
                continue;
            }
            $checkedIds[(int) $pr->id] = true;
        }

        $loadParamWithChildren = function (int $paramId, ?array $limitChildIds = null) use ($isDefault, $locale) {
            $q = Parameter::with([
                'child' => function ($qc) use ($isDefault, $locale, $limitChildIds) {
                    if (!empty($limitChildIds)) {
                        $qc->whereIn('id', $limitChildIds);
                    }
                    $qc->orderBy('position', 'asc');
                    if (!$isDefault) {
                        $qc->withTranslation($locale);
                    }
                },
            ])->where('id', $paramId);

            if (!$isDefault) {
                $q->withTranslation($locale);
            }

            $param = $q->first();
            if ($param && $param->child && $param->child->count() > 0) {
                return $param;
            }
            return null;
        };

        if (!empty($checkedIds)) {
            $byRoot = [];
            foreach (array_keys($checkedIds) as $pid) {
                $rootId = $tree['rootOf'][$pid] ?? $pid;
                $byRoot[$rootId][$pid] = true;
            }

            foreach ($byRoot as $rootId => $idsMap) {
                $idsInGroup = array_keys($idsMap);
                $targets = [];
                foreach ($idsInGroup as $id) {
                    $hasCheckedDesc = false;
                    foreach ($tree['descendantsOf'][$id] ?? [$id] as $d) {
                        if ($d !== $id && isset($idsMap[$d])) {
                            $hasCheckedDesc = true;
                            break;
                        }
                    }
                    if (!$hasCheckedDesc) {
                        $targets[] = $id;
                    }
                }

                // Trường hợp 1: Chỉ khóa tới 1 node có con bên dưới (vd chỉ tích Sạc laptop #879, hoặc Màn hình laptop #709)
                if (count($targets) === 1) {
                    $tid = $targets[0];
                    if (!empty($tree['childrenOf'][$tid])) {
                        $loaded = $loadParamWithChildren($tid);
                        if ($loaded) {
                            return $loaded;
                        }
                    }
                    continue;
                }

                // Trường hợp 2: Tích cha + nhiều anh em con cùng cha (vd Sạc laptop #879 + 11 hãng sạc)
                if (count($targets) >= 2) {
                    $parentIds = [];
                    foreach ($targets as $tid) {
                        $p = isset($tree['nodes'][$tid]) ? (int) $tree['nodes'][$tid]['parent_id'] : 0;
                        if ($p > 0) {
                            $parentIds[$p] = true;
                        }
                    }
                    $parentCandidates = array_keys($parentIds);
                    if (count($parentCandidates) === 1) {
                        $targetParent = $parentCandidates[0];
                        $limitIds = isset($idsMap[$targetParent]) ? null : $targets;
                        $loaded = $loadParamWithChildren($targetParent, $limitIds);
                        if ($loaded) {
                            return $loaded;
                        }
                    } elseif (!empty($tree['childrenOf'][$rootId])) {
                        $loaded = $loadParamWithChildren($rootId);
                        if ($loaded) {
                            return $loaded;
                        }
                    }
                }
            }

            return null;
        }

        // Fallback theo slug nếu Category chưa gắn parameter nào trong section=2
        if ($parameters) {
            $catSlug = strtolower(trim((string) $category->slug));
            foreach ($parameters as $param) {
                $sv = strtolower(trim((string) $param->slug_value));
                $sn = strtolower(trim((string) $param->slug_name));
                if (($sv !== '' && ($sv === $catSlug || $sv === $productType . '-' . $catSlug)) || $sn === $catSlug) {
                    if ($param->child && $param->child->count() > 0) {
                        return $param;
                    }
                }
            }
        }

        return null;
    }
}
