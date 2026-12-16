<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * SmartParameterSyncService
 *
 * Hệ thống kiểm tra, sửa sai và bổ sung bộ lọc thông minh (parameter_product)
 * hoàn toàn bằng logic tất định (0 dùng AI token), tối ưu cho cơ sở dữ liệu lớn (Big Data):
 * - Nạp cây bảng `parameters` 1 lần vào RAM, tự động phân nhóm theo vai trò ngữ nghĩa.
 * - Quét sản phẩm bằng Keyset Cursor (`WHERE id > $lastId ORDER BY id ASC LIMIT $chunk`),
 *   hỗ trợ chế độ Cron tăng trưởng (`--since-hours`) chỉ quét sản phẩm mới/cập nhật/chưa có bộ lọc.
 * - Tắt QueryLog, không hydrate Eloquent Model nặng, gom batch DELETE/INSERT per-chunk.
 * - Chỉ xoá parameter_product sai trong các miền dữ liệu trích xuất đủ độ tin cậy,
 *   bảo toàn các tag thủ công/chiến dịch ngoài phạm vi quy tắc và các node hệ thống.
 */
class SmartParameterSyncService
{
    const BRAND_ALIASES = [
        'dell'      => ['dell', 'alienware', 'latitude', 'precision', 'inspiron', 'vostro', 'xps'],
        'lenovo'    => ['lenovo', 'thinkpad', 'thinkbook', 'ideapad', 'legion', 'loq', 'yoga'],
        'asus'      => ['asus', 'vivobook', 'zenbook', 'expertbook', 'proart', 'rog', 'tuf'],
        'hp'        => ['hp', 'hewlett', 'elitebook', 'probook', 'pavilion', 'envy', 'spectre', 'victus', 'omen', 'zbook', 'omnibook'],
        'acer'      => ['acer', 'aspire', 'nitro', 'predator', 'swift', 'travelmate'],
        'msi'       => ['msi', 'katana', 'cyborg', 'sword', 'stealth', 'raider', 'titan', 'prestige', 'modern', 'summit', 'thin gf', 'thin 15', 'thin a15'],
        'apple'     => ['apple', 'macbook', 'imac', 'mac mini', 'mac studio', 'mac pro', 'ipad'],
        'gigabyte'  => ['gigabyte', 'aorus', 'aero'],
        'microsoft' => ['microsoft', 'surface'],
        'lg'        => ['lg', 'gram', 'ultragear'],
        'samsung'   => ['samsung', 'galaxy book', 'odyssey'],
        'razer'     => ['razer', 'blade'],
        'huawei'    => ['huawei', 'matebook'],
        'xiaomi'    => ['xiaomi', 'redmibook'],
        'vaio'      => ['vaio'],
        'dynabook'  => ['dynabook', 'toshiba', 'tecra', 'portege'],
        'viewsonic' => ['viewsonic'],
        'aoc'       => ['aoc'],
        'hkc'       => ['hkc'],
        'benq'      => ['benq', 'zowie'],
        'philips'   => ['philips'],
        'canon'     => ['canon'],
        'epson'     => ['epson'],
        'brother'   => ['brother'],
        'tplink'    => ['tp-link', 'tplink', 'mercusys', 'tapo', 'omada'],
        'draytek'   => ['draytek'],
        'mikrotik'  => ['mikrotik'],
        'tenda'     => ['tenda'],
        'totolink'  => ['totolink'],
        'logitech'  => ['logitech'],
        'dareu'     => ['dareu', 'dare-u'],
        'akko'      => ['akko'],
        'corsair'   => ['corsair'],
        'kingston'  => ['kingston', 'fury', 'hyperx'],
        'wd'        => ['western digital', 'wd black', 'wd blue', 'wd green', 'wd red', 'sandisk'],
        'seagate'   => ['seagate'],
        'crucial'   => ['crucial'],
        'gskill'    => ['g.skill', 'gskill', 'trident', 'ripjaws'],
        'intel'     => ['intel', 'nuc'],
        'amd'       => ['amd'],
        'nvidia'    => ['nvidia'],
        'asrock'    => ['asrock'],
        'colorful'  => ['colorful'],
        'zotac'     => ['zotac'],
        'galax'     => ['galax'],
        'cooler-master' => ['cooler master'],
        'deepcool'  => ['deepcool'],
        'xigmatek'  => ['xigmatek'],
        'antec'     => ['antec'],
    ];

    const SYSTEM_SLUGS = [
        'flash-sale', 'gioi-han', 'sap-xep-theo', 'sap-xep-thu-tu', 'sap-xep-gia',
        'khuyen-mai', 'uu-dai', 'qua-tang', 'tra-gop-uu-dai', 'hot', 'ban-chay',
    ];

    /**
     * Đồng bộ bộ lọc thông minh cho toàn bộ hoặc tập sản phẩm.
     *
     * @param array         $options
     * @param callable|null $logger function(string $level, string $msg)
     * @return array
     */
    public function run(array $options = [], $logger = null)
    {
        $startedAt = microtime(true);
        DB::connection()->disableQueryLog();

        $typeOpt             = strtolower(trim((string) ($options['type'] ?? 'all')));
        $productIdsOpt       = $this->parseIdList($options['product_ids'] ?? []);
        $chunkSize           = max(50, min(2000, (int) ($options['chunk'] ?? 500)));
        $sinceHours          = max(0, (int) ($options['since_hours'] ?? 0));
        $dryRun              = !empty($options['dry_run']);
        $addOnly             = !empty($options['add_only']);
        $createMissingParams = !empty($options['create_missing_params']);
        $pruneOrphans        = !array_key_exists('prune_orphans', $options) || !empty($options['prune_orphans']);
        $activeOnly          = !empty($options['active_only']);
        $maxSamples          = max(0, (int) ($options['samples'] ?? 10));
        $flushCache          = !array_key_exists('flush_cache', $options) || !empty($options['flush_cache']);

        $stats = [
            'dry_run'            => $dryRun,
            'add_only'           => $addOnly,
            'type'               => $typeOpt,
            'since_hours'        => $sinceHours,
            'chunk_size'         => $chunkSize,
            'products_scanned'   => 0,
            'products_changed'   => 0,
            'rows_added'         => 0,
            'rows_removed'       => 0,
            'duplicates_removed' => 0,
            'orphans_removed'    => 0,
            'params_created'     => 0,
            'domains_added'      => [],
            'domains_removed'    => [],
            'samples'            => [],
            'elapsed_sec'        => 0.0,
        ];

        $hasPpId = Schema::hasTable('parameter_product') && Schema::hasColumn('parameter_product', 'id');
        $hasPpCreatedAt = Schema::hasTable('parameter_product') && Schema::hasColumn('parameter_product', 'created_at');
        $hasPpUpdatedAt = Schema::hasTable('parameter_product') && Schema::hasColumn('parameter_product', 'updated_at');

        // Bước 1: Tự động tạo các option con thông minh còn thiếu trong bảng parameters (nếu bật --create-missing-params)
        if ($createMissingParams) {
            $createdParams = $this->ensureMissingSmartParameters($typeOpt, $dryRun, $logger);
            $stats['params_created'] = $createdParams;
        }

        // Bước 2: Nạp bản đồ cây Parameter 1 lần duy nhất
        $catalog = $this->loadParameterCatalog();
        if (empty($catalog['nodes'])) {
            $this->emitLog($logger, 'warn', 'Bảng parameters đang trống, dừng xử lý.');
            return $stats;
        }

        // Bước 3: Dọn rác orphan trên parameter_product (không tồn tại product_id hoặc parameter_id)
        if ($pruneOrphans && empty($productIdsOpt) && $typeOpt === 'all' && $sinceHours === 0) {
            $stats['orphans_removed'] = $this->pruneOrphanRows($hasPpId, $dryRun, $chunkSize, $logger);
        }

        // Bước 4: Quét sản phẩm theo Keyset Cursor (O(1) RAM cho Big Data)
        $lastId = 0;
        $cutoffTime = $sinceHours > 0 ? date('Y-m-d H:i:s', time() - ($sinceHours * 3600)) : null;

        while (true) {
            $products = $this->withReconnect(function () use (
                $lastId,
                $chunkSize,
                $typeOpt,
                $productIdsOpt,
                $cutoffTime,
                $activeOnly
            ) {
                $q = DB::table('products as p')
                    ->select([
                        'p.id', 'p.name', 'p.slug', 'p.type', 'p.category_id',
                        'p.active', 'p.status', 'p.condition', 'p.flash_sale',
                        'p.min_price', 'p.max_price', 'p.detail', 'p.description',
                        'p.config_public_1', 'p.config_public_2', 'p.config_public_3',
                        'p.config_public_4', 'p.config_public_5',
                    ])
                    ->where('p.id', '>', $lastId)
                    ->orderBy('p.id', 'asc')
                    ->limit($chunkSize);

                if ($activeOnly) {
                    $q->where('p.active', 1);
                }

                if ($typeOpt !== '' && $typeOpt !== 'all') {
                    if ($typeOpt === 'hang-thanh-ly') {
                        $q->whereIn('p.type', ['ram-laptop', 'ram-desktop', 'ssd']);
                    } else {
                        $q->where('p.type', $typeOpt);
                    }
                }

                if (!empty($productIdsOpt)) {
                    $q->whereIn('p.id', $productIdsOpt);
                }

                if ($cutoffTime !== null && empty($productIdsOpt)) {
                    $q->where(function ($sub) use ($cutoffTime) {
                        $sub->where('p.updated_at', '>=', $cutoffTime)
                            ->orWhereExists(function ($cfgSub) use ($cutoffTime) {
                                $cfgSub->select(DB::raw(1))
                                    ->from('colors as cl')
                                    ->join('configs as cf', 'cf.color_id', '=', 'cl.id')
                                    ->whereColumn('cl.product_id', 'p.id')
                                    ->where(function ($tsQ) use ($cutoffTime) {
                                        $tsQ->where('cf.updated_at', '>=', $cutoffTime)
                                            ->orWhere('cl.updated_at', '>=', $cutoffTime);
                                    });
                            })
                            ->orWhereNotExists(function ($ppSub) {
                                $ppSub->select(DB::raw(1))
                                    ->from('parameter_product as pp')
                                    ->whereColumn('pp.product_id', 'p.id');
                            });
                    });
                }

                return $q->get();
            });

            if ($products->isEmpty()) {
                break;
            }

            $chunkIds = [];
            foreach ($products as $prod) {
                $chunkIds[] = (int) $prod->id;
                $lastId = (int) $prod->id;
            }

            // Nạp dữ liệu phụ trợ của cả chunk bằng 3 truy vấn phẳng
            $catsByProd = $this->fetchChunkCategories($chunkIds);
            $configsByProd = $this->fetchChunkConfigs($chunkIds);
            $existingPp = $this->fetchChunkParameterProduct($chunkIds, $hasPpId);

            $chunkDeleteRowIds = [];
            $chunkDeletePairs = [];
            $chunkInsertRows = [];
            $nowStr = date('Y-m-d H:i:s');

            foreach ($products as $prod) {
                $pid = (int) $prod->id;
                $stats['products_scanned']++;

                $cats = $catsByProd[$pid] ?? [];
                $configs = $configsByProd[$pid] ?? [];
                $currentRows = $existingPp[$pid] ?? [];

                $diff = $this->computeProductDiff(
                    $prod,
                    $cats,
                    $configs,
                    $currentRows,
                    $catalog,
                    $addOnly
                );

                if (empty($diff['add_ids']) && empty($diff['remove_ids']) && empty($diff['duplicate_row_ids'])) {
                    continue;
                }

                $stats['products_changed']++;

                foreach ($diff['add_ids'] as $addParamId) {
                    $row = [
                        'parameter_id' => (int) $addParamId,
                        'product_id'   => $pid,
                    ];
                    if ($hasPpCreatedAt) {
                        $row['created_at'] = $nowStr;
                    }
                    if ($hasPpUpdatedAt) {
                        $row['updated_at'] = $nowStr;
                    }
                    $chunkInsertRows[] = $row;
                    $stats['rows_added']++;

                    $role = $catalog['nodes'][$addParamId]['role'] ?? 'other';
                    $stats['domains_added'][$role] = ($stats['domains_added'][$role] ?? 0) + 1;
                }

                foreach ($diff['remove_rows'] as $rmRow) {
                    $stats['rows_removed']++;
                    $role = $catalog['nodes'][$rmRow['parameter_id']]['role'] ?? 'wrong_type_or_orphan';
                    $stats['domains_removed'][$role] = ($stats['domains_removed'][$role] ?? 0) + 1;

                    if ($hasPpId && !empty($rmRow['row_id'])) {
                        $chunkDeleteRowIds[] = (int) $rmRow['row_id'];
                    } else {
                        $chunkDeletePairs[] = ['product_id' => $pid, 'parameter_id' => (int) $rmRow['parameter_id']];
                    }
                }

                foreach ($diff['duplicate_row_ids'] as $dupRowId) {
                    $stats['duplicates_removed']++;
                    if ($hasPpId && $dupRowId > 0) {
                        $chunkDeleteRowIds[] = (int) $dupRowId;
                    }
                }

                if ($maxSamples > 0 && count($stats['samples']) < $maxSamples) {
                    $stats['samples'][] = $this->formatSampleDiff($prod, $diff, $catalog);
                }
            }

            // Thực thi ghi hàng loạt cho cả chunk trong transaction ngắn
            if (!$dryRun && (!empty($chunkDeleteRowIds) || !empty($chunkDeletePairs) || !empty($chunkInsertRows))) {
                $this->applyChunkMutations(
                    $chunkDeleteRowIds,
                    $chunkDeletePairs,
                    $chunkInsertRows
                );
            }

            if ($stats['products_scanned'] % 2000 === 0) {
                $this->emitLog($logger, 'info', sprintf(
                    'Đã quét %d SP | Sửa: %d SP (+%d / -%d dòng)...',
                    $stats['products_scanned'],
                    $stats['products_changed'],
                    $stats['rows_added'],
                    $stats['rows_removed']
                ));
                gc_collect_cycles();
            }
        }

        if (!$dryRun && $flushCache && ($stats['rows_added'] > 0 || $stats['rows_removed'] > 0 || $stats['duplicates_removed'] > 0 || $stats['orphans_removed'] > 0 || $stats['params_created'] > 0)) {
            $this->flushAllFilterCaches();
        }

        $stats['elapsed_sec'] = round(microtime(true) - $startedAt, 2);
        return $stats;
    }

    /**
     * Nạp và phân loại toàn bộ bảng parameters thành cây + các nhóm vai trò theo từng product.type.
     */
    protected function loadParameterCatalog()
    {
        $rows = DB::table('parameters')
            ->select(['id', 'parent_id', 'type', 'slug_name', 'slug_value', 'name', 'value', 'display', 'position'])
            ->orderBy('position', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $nodes = [];
        $childrenOf = [];
        foreach ($rows as $r) {
            $id = (int) $r->id;
            $pid = (int) $r->parent_id;
            $nodes[$id] = [
                'id'           => $id,
                'parent_id'    => $pid,
                'type'         => trim((string) $r->type),
                'slug_name'    => strtolower(trim((string) $r->slug_name)),
                'slug_value'   => strtolower(trim((string) $r->slug_value)),
                'name'         => trim((string) $r->name),
                'value'        => trim((string) $r->value),
                'value_ascii'  => $this->asciiLower((string) $r->value),
                'name_ascii'   => $this->asciiLower((string) $r->name),
                'display'      => (int) ($r->display ?? 1),
                'position'     => (int) ($r->position ?? 0),
                'role'         => 'unknown_manual',
                'is_container' => false,
                'brand_parent' => '',
                'price_bounds' => null,
            ];
            if ($pid > 0) {
                $childrenOf[$pid][] = $id;
            }
        }

        // Tính root gốc
        $rootOf = [];
        foreach ($nodes as $id => $node) {
            $cur = $id;
            $seen = [$cur => true];
            while (isset($nodes[$cur]) && $nodes[$cur]['parent_id'] > 0) {
                $next = $nodes[$cur]['parent_id'];
                if (!isset($nodes[$next]) || isset($seen[$next])) {
                    break;
                }
                $seen[$next] = true;
                $cur = $next;
            }
            $rootOf[$id] = $cur;
        }

        // Phân loại vai trò ngữ nghĩa cho từng node
        $byTypeRole = [];
        foreach ($nodes as $id => &$node) {
            $rootId = $rootOf[$id] ?? $id;
            $rootNode = $nodes[$rootId] ?? $node;
            $role = $this->classifyNodeRole($node, $rootNode, $nodes);
            $node['role'] = $role;

            $hasChildren = !empty($childrenOf[$id]);
            $isAttrHeader = ($node['parent_id'] === 0)
                && $hasChildren
                && (
                    $node['slug_value'] === ''
                    || in_array($role, ['system_skip', 'price', 'needs', 'cpu', 'ram', 'storage', 'gpu', 'screen_size', 'resolution', 'refresh_rate', 'panel', 'special_feature', 'series', 'segment', 'brand'], true)
                );
            $node['is_container'] = $isAttrHeader && $hasChildren;

            if ($node['parent_id'] > 0 && isset($nodes[$node['parent_id']])) {
                $parent = $nodes[$node['parent_id']];
                if ($parent['role'] === 'brand') {
                    $node['brand_parent'] = $this->detectCanonicalBrand($parent['slug_value'] . ' ' . $parent['value_ascii']);
                } elseif (!empty($rootNode) && $rootNode['role'] === 'brand') {
                    // Node cháu (cấp 3) nằm dưới 1 thương hiệu, vd Dell > Dell XPS > Dell XPS 13 9380
                    $brandCandidate = $this->detectCanonicalBrand($parent['brand_parent'] !== '' ? $parent['brand_parent'] : ($parent['slug_value'] . ' ' . $parent['value_ascii']));
                    if ($brandCandidate !== '') {
                        $node['brand_parent'] = $brandCandidate;
                    }
                }
            }

            if ($role === 'price' && !$node['is_container']) {
                $node['price_bounds'] = $this->parsePriceBracket($node['slug_value'], $node['value_ascii']);
            }

            if (!$node['is_container'] && $role !== 'system_skip') {
                $byTypeRole[$node['type']][$role][] = $id;
            }
        }
        unset($node);

        return [
            'nodes'      => $nodes,
            'childrenOf' => $childrenOf,
            'rootOf'     => $rootOf,
            'byTypeRole' => $byTypeRole,
        ];
    }

    /**
     * Xác định vai trò (domain) của 1 dòng trong bảng `parameters`.
     */
    protected function classifyNodeRole(array $node, array $rootNode, array $nodes)
    {
        $sn = $node['slug_name'];
        $sv = $node['slug_value'];
        $rn = $rootNode['slug_name'];

        if (in_array($sn, self::SYSTEM_SLUGS, true) || in_array($rn, self::SYSTEM_SLUGS, true)) {
            return 'system_skip';
        }
        if (preg_match('/^(khuyen-mai|uu-dai|qua-tang|tra-gop|flash|sap-xep|gioi-han)/', $sn)) {
            return 'system_skip';
        }

        // Các node con đặt sai slug_name nhưng nằm trực tiếp dưới ROOT chuẩn
        if (in_array($rn, ['nhu-cau', 'nhu-cau-su-dung', 'muc-dich-su-dung', 'doi-tuong'], true)) {
            return 'needs';
        }
        if (in_array($rn, ['hang-san-xuat', 'thuong-hieu', 'nha-san-xuat', 'hang', 'brand'], true)) {
            // Con trực tiếp của container Hãng sản xuất là Brand (vd #297 dong-may:razer), còn cháu/chắt là Series dòng máy
            if ($node['parent_id'] === $rootNode['id'] || $node['parent_id'] === 0) {
                return 'brand';
            }
            return 'series';
        }
        if (in_array($rn, ['dong-may', 'dong-laptop'], true) && $node['parent_id'] !== 0) {
            return 'segment';
        }
        if (in_array($rn, ['dong-may', 'dong-laptop'], true) && $node['parent_id'] === 0 && $sv === '') {
            return 'segment';
        }

        // Ưu tiên phân loại theo slug_name riêng hoặc root slug_name
        $targets = [$sn, $rn];
        foreach ($targets as $idx => $g) {
            if ($g === '') {
                continue;
            }
            if (in_array($g, ['dong-may', 'dong-may-con', 'series', 'dong-san-pham', 'dong-laptop'], true)) {
                return 'series';
            }
            if (in_array($g, ['hang-san-xuat', 'thuong-hieu', 'nha-san-xuat', 'hang', 'brand'], true)) {
                if ($idx === 1 && $node['parent_id'] > 0 && isset($nodes[$node['parent_id']]) && $nodes[$node['parent_id']]['parent_id'] > 0) {
                    return 'series';
                }
                return 'brand';
            }
            if (in_array($g, ['muc-gia', 'khoang-gia', 'tam-gia', 'gia'], true)) {
                return 'price';
            }
            if (in_array($g, ['nhu-cau', 'nhu-cau-su-dung', 'muc-dich-su-dung', 'doi-tuong'], true)) {
                return 'needs';
            }
            if (in_array($g, ['laptop', 'tinh-trang', 'tinh-trang-may', 'loai-laptop'], true) || strpos($sv, 'laptop-moi') !== false || strpos($sv, 'laptop-cu') !== false) {
                return 'condition';
            }
            if (in_array($g, ['cpu', 'bo-vi-xu-ly', 'vi-xu-ly', 'bo-xu-ly', 'chip'], true)) {
                return 'cpu';
            }
            if (in_array($g, ['ram', 'bo-nho-ram', 'bo-nho-trong', 'dung-luong-ram', 'loai-ram'], true)) {
                return 'ram';
            }
            if (in_array($g, ['o-cung', 'dung-luong-o-cung', 'ssd', 'hdd', 'o-luu-tru', 'dung-luong'], true)) {
                return 'storage';
            }
            if (in_array($g, ['card-do-hoa', 'vga', 'card-man-hinh', 'gpu', 'do-hoa'], true)) {
                return 'gpu';
            }
            if (in_array($g, ['tan-so-quet', 'hz'], true)) {
                return 'refresh_rate';
            }
            if (in_array($g, ['do-phan-giai', 'phan-giai'], true)) {
                return 'resolution';
            }
            if (in_array($g, ['tam-nen', 'cong-nghe-man-hinh', 'loai-man-hinh'], true)) {
                return 'panel';
            }
            if (in_array($g, ['man-hinh', 'kich-thuoc-man-hinh', 'kich-thuoc'], true)) {
                return 'screen_size';
            }
            if (in_array($g, ['tinh-nang-dac-biet', 'tinh-nang', 'dac-diem', 'tien-ich', 'thiet-ke'], true)) {
                return 'special_feature';
            }
            if (in_array($g, ['sac-laptop', 'pin-laptop', 'man-hinh-laptop', 'ban-phim-laptop', 'loai-pc', 'kieu-pc', 'loai-may-in', 'loai-phu-kien', 'loai-linh-kien', 'loai-thiet-bi', 'loai-phan-mem', 'danh-muc'], true)) {
                return 'device_subtype';
            }
        }

        // Nhận diện thêm theo slug_value nếu slug_name đặc biệt ở sản phẩm linh kiện/máy bàn/màn hình
        if (preg_match('/^(duoi|tu|tren)-\d+.*?(trieu|tr|nghin|k)/', $sv)) {
            return 'price';
        }
        if (in_array($sv, ['sinh-vien', 'hoc-sinh', 'content-writer', 'laptop-ai', 'may-ao', 'van-phong', 'do-hoa-thiet-ke', 'doanh-nghiep', 'laptop-choi-game', 'laptop-gaming'], true)) {
            return 'needs';
        }

        // Node linh kiện / thiết bị con (Sạc Dell, Pin HP, Máy in Laser...)
        if (in_array($node['type'], ['may-ban', 'man-hinh-may-tinh', 'linh-kien-laptop', 'linh-kien-pc', 'thiet-bi-van-phong', 'thiet-bi-mang', 'thiet-bi-luu-tru', 'phu-kien', 'phan-mem', 'may-tinh-bang', 'dong-ho-thong-minh'], true)) {
            if (preg_match('/^(sac|pin|man-hinh|ban-phim|vo|quat|cap|ram|ssd|vga|main|nguon|case|may-in|switch|router|wifi|usb|tai-nghe|chuot|balo|pc)-/', $sv)) {
                return 'device_subtype';
            }
        }

        return 'unknown_manual';
    }

    /**
     * Tính toán Diff (+thêm / -xoá) cho 1 sản phẩm.
     */
    protected function computeProductDiff($product, array $categories, array $configs, array $currentRows, array $catalog, $addOnly = false)
    {
        $nodes = $catalog['nodes'];
        $prodType = trim((string) $product->type);
        $validTypes = $this->getCompatibleParamTypes($prodType);

        // Phân tích đặc tả phần cứng + giá + thương hiệu + nhu cầu cho sản phẩm
        $profile = $this->extractProductProfile($product, $categories, $configs);

        // Tính tập ID mong muốn và các domain ĐỦ ĐỘ TIN CẬY để kiểm định
        $desiredMap = [];       // [paramId => true]
        $evaluatedRoles = [];   // [role => true] - chỉ các role này mới xoá giá trị sai nếu conflict

        // 1. Luôn kiểm định Mức giá, Thương hiệu (nếu có dữ liệu), Tình trạng
        foreach ($validTypes as $pType) {
            $rolesInType = $catalog['byTypeRole'][$pType] ?? [];

            // A. Hãng sản xuất
            if (!empty($rolesInType['brand']) && $profile['brand'] !== '') {
                $evaluatedRoles['brand'] = true;
                foreach ($rolesInType['brand'] as $paramId) {
                    if ($this->matchesBrandNode($nodes[$paramId], $profile)) {
                        $desiredMap[$paramId] = true;
                    }
                }
            }

            // B. Dòng máy (Series)
            if (!empty($rolesInType['series']) && $profile['brand'] !== '') {
                // Chỉ đánh giá series nếu tên SP chứa ít nhất 1 dòng máy rõ ràng hoặc gắn nhầm hãng khác
                $matchedSeriesIds = [];
                foreach ($rolesInType['series'] as $paramId) {
                    $pNode = $nodes[$paramId];
                    if ($pNode['brand_parent'] !== '' && $pNode['brand_parent'] !== $profile['brand']) {
                        continue;
                    }
                    if ($this->matchesSeriesNode($pNode, $profile)) {
                        $matchedSeriesIds[] = $paramId;
                    }
                }
                if (!empty($matchedSeriesIds)) {
                    $evaluatedRoles['series'] = true;
                    foreach ($matchedSeriesIds as $mid) {
                        $desiredMap[$mid] = true;
                    }
                } else {
                    // Nếu đang gắn series của HÃNG KHÁC (vd SP là Lenovo nhưng dính dòng Precision của Dell) -> vẫn xoá dòng sai!
                    foreach ($currentRows as $cr) {
                        $pid = (int) $cr['parameter_id'];
                        if (isset($nodes[$pid]) && $nodes[$pid]['role'] === 'series') {
                            $bp = $nodes[$pid]['brand_parent'];
                            if ($bp !== '' && $bp !== $profile['brand']) {
                                $evaluatedRoles['series'] = true;
                            }
                        }
                    }
                }
            }

            // B2. Phân khúc dòng máy tổng quát (ROOT #78 dong-may: Gaming, Business, Workstation, Small, Premium, 2-in-1...)
            if (!empty($rolesInType['segment']) && in_array($prodType, ['laptop', 'laptop-cu'], true)) {
                $matchedSegs = [];
                foreach ($rolesInType['segment'] as $paramId) {
                    if ($this->matchesSegmentNode($nodes[$paramId], $profile)) {
                        $matchedSegs[] = $paramId;
                    }
                }
                if (!empty($matchedSegs) || !empty($profile['series_tokens']) || $profile['has_gpu_info'] || $profile['max_screen_inch'] > 0) {
                    $evaluatedRoles['segment'] = true;
                    foreach ($matchedSegs as $sid) {
                        $desiredMap[$sid] = true;
                    }
                }
            }

            // C. Tình trạng (Laptop mới / Chính hãng / Nhập khẩu / Cũ)
            if (!empty($rolesInType['condition']) && ($prodType === 'laptop' || $prodType === 'laptop-cu')) {
                $existingCondIds = [];
                foreach ($currentRows as $cr) {
                    $cpid = (int) $cr['parameter_id'];
                    if (isset($nodes[$cpid]) && $nodes[$cpid]['role'] === 'condition') {
                        $existingCondIds[$cpid] = true;
                    }
                }
                // Nếu tên + active config không nói rõ cũ/mới, giữ tín hiệu lịch sử đã chọn (tránh ép bừa thành laptop mới)
                $condProfile = $profile;
                if (!$condProfile['is_used'] && !$condProfile['is_new_explicit'] && isset($existingCondIds[133])) {
                    $condProfile['is_used'] = true;
                    $condProfile['is_new'] = false;
                }
                $condMatches = [];
                foreach ($rolesInType['condition'] as $paramId) {
                    if ($this->matchesConditionNode($nodes[$paramId], $condProfile, $existingCondIds)) {
                        $condMatches[] = $paramId;
                    }
                }
                if (!empty($condMatches)) {
                    $evaluatedRoles['condition'] = true;
                    foreach ($condMatches as $cid) {
                        $desiredMap[$cid] = true;
                    }
                }
            }

            // D. Khoảng giá (Mức giá)
            if (!empty($rolesInType['price']) && !empty($profile['prices'])) {
                $evaluatedRoles['price'] = true;
                foreach ($rolesInType['price'] as $paramId) {
                    $bounds = $nodes[$paramId]['price_bounds'];
                    if ($bounds === null) {
                        continue;
                    }
                    foreach ($profile['prices'] as $priceVal) {
                        if ($priceVal >= $bounds['min'] && $priceVal <= $bounds['max']) {
                            $desiredMap[$paramId] = true;
                            break;
                        }
                    }
                }
            }

            // E. CPU
            if (!empty($rolesInType['cpu']) && !empty($profile['cpus'])) {
                $evaluatedRoles['cpu'] = true;
                foreach ($rolesInType['cpu'] as $paramId) {
                    if ($this->matchesCpuNode($nodes[$paramId], $profile)) {
                        $desiredMap[$paramId] = true;
                    }
                }
            }

            // F. RAM
            if (!empty($rolesInType['ram']) && (!empty($profile['ram_gbs']) || !empty($profile['ram_types']))) {
                $evaluatedRoles['ram'] = true;
                foreach ($rolesInType['ram'] as $paramId) {
                    if ($this->matchesRamNode($nodes[$paramId], $profile)) {
                        $desiredMap[$paramId] = true;
                    }
                }
            }

            // G. Ổ cứng (SSD / HDD / eMMC / Lưu trữ)
            if (!empty($rolesInType['storage']) && (!empty($profile['ssd_gbs']) || !empty($profile['hdd_gbs']) || !empty($profile['emmc_gbs']))) {
                $evaluatedRoles['storage'] = true;
                foreach ($rolesInType['storage'] as $paramId) {
                    if ($this->matchesStorageNode($nodes[$paramId], $profile)) {
                        $desiredMap[$paramId] = true;
                    }
                }
            }

            // H. Card đồ họa (GPU)
            if (!empty($rolesInType['gpu']) && $profile['has_gpu_info']) {
                $evaluatedRoles['gpu'] = true;
                foreach ($rolesInType['gpu'] as $paramId) {
                    if ($this->matchesGpuNode($nodes[$paramId], $profile)) {
                        $desiredMap[$paramId] = true;
                    }
                }
            }

            // I. Kích thước màn hình
            if (!empty($rolesInType['screen_size']) && !empty($profile['screen_inches'])) {
                $evaluatedRoles['screen_size'] = true;
                foreach ($rolesInType['screen_size'] as $paramId) {
                    if ($this->matchesScreenSizeNode($nodes[$paramId], $profile)) {
                        $desiredMap[$paramId] = true;
                    }
                }
            }

            // J. Độ phân giải
            if (!empty($rolesInType['resolution']) && !empty($profile['resolutions'])) {
                $evaluatedRoles['resolution'] = true;
                foreach ($rolesInType['resolution'] as $paramId) {
                    if ($this->matchesResolutionNode($nodes[$paramId], $profile)) {
                        $desiredMap[$paramId] = true;
                    }
                }
            }

            // K. Tần số quét
            if (!empty($rolesInType['refresh_rate']) && !empty($profile['refresh_hz'])) {
                $evaluatedRoles['refresh_rate'] = true;
                foreach ($rolesInType['refresh_rate'] as $paramId) {
                    if ($this->matchesRefreshRateNode($nodes[$paramId], $profile)) {
                        $desiredMap[$paramId] = true;
                    }
                }
            }

            // L. Tấm nền màn hình
            if (!empty($rolesInType['panel']) && !empty($profile['panels'])) {
                $evaluatedRoles['panel'] = true;
                foreach ($rolesInType['panel'] as $paramId) {
                    if ($this->matchesPanelNode($nodes[$paramId], $profile)) {
                        $desiredMap[$paramId] = true;
                    }
                }
            }

            // M. Tính năng đặc biệt (Touchscreen, 2-in-1, Backlit, Fingerprint, Mỏng nhẹ, AI, IPS, Win10, Intel Gen...)
            if (!empty($rolesInType['special_feature'])) {
                $matchedFeat = [];
                foreach ($rolesInType['special_feature'] as $paramId) {
                    if ($this->matchesFeatureNode($nodes[$paramId], $profile)) {
                        $matchedFeat[] = $paramId;
                    }
                }
                foreach ($matchedFeat as $fid) {
                    $desiredMap[$fid] = true;
                }
                if ($profile['has_rich_specs'] && !empty($profile['cpus'])) {
                    $evaluatedRoles['special_feature'] = true;
                }
            }

            // N. Nhu cầu sử dụng (Sinh viên, Content writer, Laptop AI, Máy ảo, Văn phòng, Đồ họa - kỹ thuật, Doanh nghiệp, Gaming...)
            if (!empty($rolesInType['needs']) && $this->canEvaluateNeedsConfidently($prodType, $profile)) {
                $evaluatedRoles['needs'] = true;
                foreach ($rolesInType['needs'] as $paramId) {
                    if ($this->matchesNeedNode($nodes[$paramId], $profile)) {
                        $desiredMap[$paramId] = true;
                    }
                }
            }

            // O. Loại thiết bị / Linh kiện / PC / Phần mềm / Thiết bị văn phòng / Mạng (chủ yếu bổ sung thiếu an toàn)
            if (!empty($rolesInType['device_subtype'])) {
                foreach ($rolesInType['device_subtype'] as $paramId) {
                    if ($this->matchesDeviceSubtypeNode($nodes[$paramId], $profile)) {
                        $desiredMap[$paramId] = true;
                    }
                }
            }
        }

        // Lọc lại hiện trạng để tìm dòng trùng lặp, dòng sai/lỗi type, và dòng thiếu
        $existingParamIds = [];
        $removeRows = [];
        $duplicateRowIds = [];

        foreach ($currentRows as $row) {
            $paramId = (int) $row['parameter_id'];
            $rowId = (int) ($row['id'] ?? 0);

            // Xử lý bản ghi trùng lặp (product_id, parameter_id)
            if (isset($existingParamIds[$paramId])) {
                $duplicateRowIds[] = $rowId;
                continue;
            }
            $existingParamIds[$paramId] = true;

            // Node không tồn tại hoặc sai product.type hoặc là container node rỗng
            if (!isset($nodes[$paramId])) {
                if (!$addOnly) {
                    $removeRows[] = ['row_id' => $rowId, 'parameter_id' => $paramId];
                }
                continue;
            }

            $node = $nodes[$paramId];
            if (!in_array($node['type'], $validTypes, true)) {
                if (!$addOnly) {
                    $removeRows[] = ['row_id' => $rowId, 'parameter_id' => $paramId];
                }
                continue;
            }

            if ($node['role'] === 'system_skip' || $node['role'] === 'unknown_manual') {
                continue;
            }

            // Với tính năng tùy chọn / phụ kiện phần cứng nhỏ (Optane/Windows 10/Vân tay/Face ID) nếu bài viết không nhắc tới thì chỉ thêm chứ không tự xoá nhầm
            if (!$addOnly && $node['role'] === 'special_feature' && !isset($desiredMap[$paramId])) {
                $fSlug = $node['slug_value'];
                if (in_array($fSlug, ['ho-tro-cong-nghe-optane', 'windows-10-ban-quyen', 'fedora-linux', 'mo-khoa-van-tay', 'nhan-dien-khuon-mat'], true)) {
                    // Chỉ xóa nếu rõ ràng mâu thuẫn hệ điều hành/nền tảng (Apple không có Optane / Win10 bản quyền / XPS không chạy Fedora...)
                    if ($fSlug === 'ho-tro-cong-nghe-optane' && $profile['brand'] === 'apple') {
                        $removeRows[] = ['row_id' => $rowId, 'parameter_id' => $paramId];
                    }
                    continue;
                }
            }

            // Nếu node thuộc domain ĐÃ ĐƯỢC KIỂM ĐỊNH ĐỦ TIN CẬY mà lại KHÔNG nằm trong $desiredMap -> đang chọn SAI -> loại bỏ!
            if (!$addOnly && isset($evaluatedRoles[$node['role']]) && !isset($desiredMap[$paramId])) {
                $removeRows[] = ['row_id' => $rowId, 'parameter_id' => $paramId];
            }
        }

        $addIds = [];
        foreach (array_keys($desiredMap) as $targetId) {
            if (!isset($existingParamIds[$targetId])) {
                $addIds[] = (int) $targetId;
            }
        }

        sort($addIds);
        return [
            'add_ids'           => $addIds,
            'remove_rows'       => $removeRows,
            'remove_ids'        => array_column($removeRows, 'parameter_id'),
            'duplicate_row_ids' => $duplicateRowIds,
        ];
    }

    /**
     * Phân tích toàn bộ dữ liệu phần cứng, tên SP, cấu hình, danh mục và giá của sản phẩm.
     */
    protected function extractProductProfile($product, array $categories, array $configs)
    {
        $prodType = trim((string) $product->type);
        $titleRaw = trim((string) ($product->name ?? ''));
        $titleAscii = $this->asciiLower($titleRaw);
        $slugLower = strtolower(trim((string) ($product->slug ?? '')));

        $catNames = [];
        $catSlugs = [];
        foreach ($categories as $cat) {
            $catNames[] = $this->asciiLower((string) ($cat['name'] ?? ''));
            $catSlugs[] = strtolower(trim((string) ($cat['slug'] ?? '')));
        }
        $catText = implode(' ', $catNames) . ' ' . implode(' ', $catSlugs);

        // Phân tách Active configs (fallback toàn bộ configs nếu SP chưa active config nào)
        $activeConfigs = [];
        $hasRealActiveConfig = false;
        foreach ($configs as $cf) {
            if ((int) $cf['color_active'] === 1 && (int) $cf['config_active'] === 1) {
                $activeConfigs[] = $cf;
                $hasRealActiveConfig = true;
            }
        }
        if (empty($activeConfigs)) {
            $activeConfigs = $configs;
        }

        // 1. Thu thập giá hiệu dụng (ưu tiên giá KM > 0)
        $prices = [];
        $hasPriceHssv = false;
        foreach ($activeConfigs as $cf) {
            $p = (float) ($cf['price'] ?? 0);
            $pp = (float) ($cf['price_promotion'] ?? 0);
            $eff = ($pp > 0) ? $pp : $p;
            if ($eff > 0) {
                $prices[] = $eff;
            }
            if ((float) ($cf['price_hssv'] ?? 0) > 0) {
                $hasPriceHssv = true;
            }
        }
        if (empty($prices)) {
            if ((float) ($product->min_price ?? 0) > 0) {
                $prices[] = (float) $product->min_price;
            }
            if ((float) ($product->max_price ?? 0) > 0) {
                $prices[] = (float) $product->max_price;
            }
        }

        // 2. Gom text sạch từ Tên SP, Tên Config đang bán, và Bảng thông số HTML
        $publicSpecs = array_filter([
            (string) ($product->config_public_1 ?? ''),
            (string) ($product->config_public_2 ?? ''),
            (string) ($product->config_public_3 ?? ''),
            (string) ($product->config_public_4 ?? ''),
            (string) ($product->config_public_5 ?? ''),
        ]);
        $publicText = $this->asciiLower(strip_tags(implode(' | ', $publicSpecs)));

        $configNames = [];
        $specBlocks = [
            'cpu'     => [],
            'ram'     => [],
            'storage' => [],
            'gpu'     => [],
            'screen'  => [],
            'weight'  => [],
            'battery' => [],
            'ai'      => [],
            'other'   => [],
        ];

        $hasRichSpecs = false;
        foreach ($activeConfigs as $cf) {
            $cfName = trim((string) ($cf['name'] ?? ''));
            if ($cfName !== '') {
                $configNames[] = $this->asciiLower($cfName);
            }
            foreach (['noibat_param', 'short_param', 'beauty_param', 'long_param'] as $htmlCol) {
                $rawHtml = (string) ($cf[$htmlCol] ?? '');
                if ($rawHtml === '') {
                    continue;
                }
                $hasRichSpecs = true;
                $rows = $this->extractSpecPairs($rawHtml);
                foreach ($rows as $rowPair) {
                    $bucket = $this->classifySpecLabelBucket($rowPair['label']);
                    $specBlocks[$bucket][] = $rowPair['val'];
                }
            }
        }

        $detailAscii = !empty($product->detail)
            ? $this->stripUpgradeDisclaimers($this->asciiLower(strip_tags(html_entity_decode((string) $product->detail, ENT_QUOTES, 'UTF-8'))))
            : '';

        // Dữ liệu detail của sản phẩm cũng thường chứa bảng spec khi configs trống
        if (!$hasRichSpecs && !empty($product->detail)) {
            $rows = $this->extractSpecPairs((string) $product->detail);
            if (!empty($rows)) {
                $hasRichSpecs = true;
                foreach ($rows as $rowPair) {
                    $bucket = $this->classifySpecLabelBucket($rowPair['label']);
                    $specBlocks[$bucket][] = $rowPair['val'];
                }
            }
        }

        $configNamesText = implode(' | ', $configNames);
        // Nếu sản phẩm có các config đang bật bán (active=1), ưu tiên tuyệt đối cấu hình đang bán thay vì config_public tóm tắt cả SKU cũ đã tắt
        $structuredSpecText = ($hasRealActiveConfig && $configNamesText !== '')
            ? trim($titleAscii . ' | ' . $configNamesText)
            : trim($titleAscii . ' | ' . $configNamesText . ' | ' . $publicText);

        // 3. Thương hiệu (ưu tiên tuyệt đối Title -> Category -> Config names; tránh lấy nhầm linh kiện bên trong)
        $brand = $this->detectCanonicalBrand($titleAscii);
        if ($brand === '' && $prodType !== 'may-ban') {
            $brand = $this->detectCanonicalBrand($catText);
        }
        if ($brand === '' && $prodType !== 'may-ban') {
            $brand = $this->detectCanonicalBrand($configNamesText);
        }

        // 4. Tình trạng Mới / Chính hãng / Nhập khẩu / Cũ (cho Laptop — bắt chính xác "Mới 99%", "98%", "Like new")
        $titleSlugCat = trim($titleAscii . ' ' . $configNamesText . ' ' . $catText . ' ' . str_replace('-', ' ', $slugLower));
        $hasUsedPct = (bool) preg_match('/\b(?:moi\s*9[0-9]|cu\s*9[0-9]|9[0-9])\s*%/', $titleSlugCat);
        $hasUsedWord = (bool) preg_match('/\b(laptop cu|da qua su dung|like\s*-?\s*new|likenew|refurbished|hang cu|secondhand|hang trung bay|qua su dung)\b/', $titleSlugCat)
            || strpos($catText, 'laptop-cu') !== false;
        $hasNewPct = (bool) preg_match('/\b(?:moi|new)\s*100\s*%/', $titleSlugCat);
        $isOfficial = (bool) preg_match('/\bchinh hang\b/', $titleSlugCat);
        $isImported = (bool) preg_match('/\bnhap khau\b/', $titleSlugCat);
        $hasExplicitNew = $hasNewPct || (bool) preg_match('/\b(fullbox|full box|nguyen seal|laptop moi|chinh hang|nhap khau)\b/', $titleSlugCat);

        if ($hasNewPct && !$hasUsedWord) {
            $isUsed = false;
            $isNew = true;
        } elseif ($hasUsedPct || $hasUsedWord) {
            $isUsed = true;
            $isNew = false;
        } else {
            $isUsed = false;
            $isNew = ($prodType === 'laptop' || $hasExplicitNew);
        }

        // 5. Dòng sản phẩm (Series) — chỉ trích xuất từ tên SP, slug, tên config & danh mục (KHÔNG lấy bài mô tả tránh dính SP liên quan)
        $seriesText = trim($titleAscii . ' | ' . str_replace('-', ' ', $slugLower) . ' | ' . $configNamesText . ' | ' . $catText);
        $seriesTokens = $this->detectSeriesTokens($seriesText, $brand);

        // 6. GPU (trích xuất theo từng active config + spec GPU, tránh mất onboard khi có SKU rời song song)
        $gpuSource = $structuredSpecText . ' | ' . implode(' | ', $specBlocks['gpu']);
        if (strpos($gpuSource, 'rtx') === false && strpos($gpuSource, 'gtx') === false && strpos($gpuSource, 'graphics') === false && $publicText !== '') {
            $gpuSource .= ' | ' . $publicText;
        }
        $gpuInfo = $this->parseGpuCapabilities($gpuSource, $seriesTokens, $activeConfigs);

        // 7. CPU + AI NPU capability
        $cpuSource = $structuredSpecText . ' | ' . implode(' | ', $specBlocks['cpu']) . ' | ' . implode(' | ', $specBlocks['ai']);
        $cpuInfo = $this->parseCpuCapabilities($cpuSource, $brand);
        if (empty($cpuInfo['tokens']) && $publicText !== '') {
            $cpuInfo = $this->parseCpuCapabilities($cpuSource . ' | ' . $publicText, $brand);
        }

        // 8. RAM (loại bỏ VRAM GPU và đoạn "nâng cấp tối đa / up to X GB" trước khi bắt số GB!)
        $ramSourceRaw = $structuredSpecText . ' | ' . implode(' | ', array_map([$this, 'stripUpgradeDisclaimers'], $specBlocks['ram']));
        $ramInfo = $this->parseRamCapabilities($ramSourceRaw);
        if (empty($ramInfo['gbs']) && $publicText !== '') {
            $ramInfo = $this->parseRamCapabilities($ramSourceRaw . ' | ' . $publicText);
        }

        // 9. SSD / HDD / eMMC Storage (bỏ qua "tối đa / max / support", tách riêng ssd/hdd/emmc)
        $storageSourceRaw = $structuredSpecText . ' | ' . implode(' | ', array_map([$this, 'stripUpgradeDisclaimers'], $specBlocks['storage']));
        $storageInfo = $this->parseStorageCapabilities($storageSourceRaw, $prodType);
        if (empty($storageInfo['all_gbs']) && $publicText !== '') {
            $storageInfo = $this->parseStorageCapabilities($storageSourceRaw . ' | ' . $publicText, $prodType);
        }

        // 10. Màn hình (Kích thước, Độ phân giải, Tần số quét, Tấm nền)
        $screenSource = $structuredSpecText . ' | ' . implode(' | ', $specBlocks['screen']);
        if ($publicText !== '') {
            $screenSource .= ' | ' . $publicText;
        }
        $screenInfo = $this->parseScreenCapabilities($screenSource . ' | ' . $detailAscii, $prodType);

        // 11. Trọng lượng (kg) & Tính năng đặc biệt (gộp thêm detail đã lọc disclaimer để không mất vân tay / IPS / Windows / cảm ứng)
        $weightSource = $structuredSpecText . ' | ' . implode(' | ', $specBlocks['weight']) . ' | ' . implode(' | ', $specBlocks['other']) . ' | ' . $detailAscii;
        $weightKg = $this->parseWeightKg($weightSource);
        $featureSource = $structuredSpecText . ' | ' . $publicText . ' | ' . implode(' | ', $specBlocks['screen']) . ' | ' . implode(' | ', $specBlocks['other']) . ' | ' . $detailAscii;
        $features = $this->parseSpecialFeatures($featureSource, $weightKg, $cpuInfo, $gpuInfo, $screenInfo);

        // AI NPU detection (không dùng heuristic mơ hồ; chỉ xét phần cứng NPU thật hoặc Tensor Cores RTX)
        $hasExplicitAiSpecs = (bool) preg_match('/\b(copilot\s*\+|ai pc|intel ai boost|npu|tops|neural engine)\b/', $cpuSource);
        $hasNpuHardware = $cpuInfo['has_npu'] || $hasExplicitAiSpecs;

        return [
            'id'                => (int) $product->id,
            'type'              => $prodType,
            'title_ascii'       => $titleAscii,
            'slug_text'         => str_replace('-', ' ', $slugLower),
            'cat_text'          => $catText,
            'config_text'       => $configNamesText,
            'spec_text'         => $structuredSpecText,
            'brand'             => $brand,
            'series_tokens'     => $seriesTokens,
            'is_new'            => $isNew,
            'is_new_explicit'   => $hasExplicitNew,
            'is_used'           => $isUsed,
            'is_official'       => $isOfficial,
            'is_imported'       => $isImported,
            'prices'            => $prices,
            'min_eff_price'     => !empty($prices) ? min($prices) : 0.0,
            'max_eff_price'     => !empty($prices) ? max($prices) : 0.0,
            'has_price_hssv'    => $hasPriceHssv,
            'cpus'              => $cpuInfo['tokens'],
            'cpu_tier'          => $cpuInfo['tier'],
            'has_npu_hardware'  => $hasNpuHardware,
            'ram_gbs'           => $ramInfo['gbs'],
            'ram_types'         => $ramInfo['types'],
            'max_ram_gb'        => !empty($ramInfo['gbs']) ? max($ramInfo['gbs']) : 0,
            'ssd_gbs'           => $storageInfo['ssd_gbs'],
            'hdd_gbs'           => $storageInfo['hdd_gbs'],
            'emmc_gbs'          => $storageInfo['emmc_gbs'],
            'storage_all_gbs'   => $storageInfo['all_gbs'],
            'max_ssd_gb'        => !empty($storageInfo['all_gbs']) ? max($storageInfo['all_gbs']) : 0,
            'has_nvme'          => $storageInfo['nvme'],
            'gpus'              => $gpuInfo['tokens'],
            'has_gpu_info'      => $gpuInfo['has_info'],
            'has_discrete_gpu'  => $gpuInfo['discrete'],
            'has_onboard_gpu'   => $gpuInfo['onboard'],
            'has_rtx_ai'        => $gpuInfo['rtx_ai'],
            'is_gaming_gpu'     => $gpuInfo['gaming'],
            'is_workstation_gpu'=> $gpuInfo['workstation'],
            'screen_inches'     => $screenInfo['inches'],
            'max_screen_inch'   => !empty($screenInfo['inches']) ? max($screenInfo['inches']) : 0.0,
            'resolutions'       => $screenInfo['resolutions'],
            'refresh_hz'        => $screenInfo['hz'],
            'max_refresh_hz'    => !empty($screenInfo['hz']) ? max($screenInfo['hz']) : 0,
            'panels'            => $screenInfo['panels'],
            'weight_kg'         => $weightKg,
            'features'          => $features,
            'has_rich_specs'    => $hasRichSpecs || (strpos($titleRaw, '/') !== false) || !empty($activeConfigs),
        ];
    }

    /**
     * Tách bảng thông số HTML (noibat_param / short_param / beauty_param / long_param / detail) thành mảng cặp label/value.
     */
    protected function extractSpecPairs($html)
    {
        $pairs = [];
        // 1. Trích xuất cấu trúc div.spec-block hoặc div.spec-row
        if (preg_match_all('/class=["\'][^"\']*spec-label[^"\']*["\'][^>]*>(.*?)<\/(?:span|div|label)>(?:\s|<[^>]+>)*?class=["\'][^"\']*spec-value[^"\']*["\'][^>]*>(.*?)<\/div>/is', $html, $m, PREG_SET_ORDER)) {
            foreach ($m as $hit) {
                $label = $this->asciiLower(strip_tags(html_entity_decode($hit[1], ENT_QUOTES, 'UTF-8')));
                $val = $this->asciiLower(strip_tags(html_entity_decode($hit[2], ENT_QUOTES, 'UTF-8')));
                if ($val !== '') {
                    $pairs[] = ['label' => $label, 'val' => $val];
                }
            }
        }
        // 2. Trích xuất bảng <tr><td>Label</td><td>Value</td></tr>
        if (preg_match_all('/<tr[^>]*>\s*<(?:td|th)[^>]*>(.*?)<\/(?:td|th)>\s*<(?:td|th)[^>]*>(.*?)<\/(?:td|th)>/is', $html, $trM, PREG_SET_ORDER)) {
            foreach ($trM as $hit) {
                $label = $this->asciiLower(strip_tags(html_entity_decode($hit[1], ENT_QUOTES, 'UTF-8')));
                $val = $this->asciiLower(strip_tags(html_entity_decode($hit[2], ENT_QUOTES, 'UTF-8')));
                if ($val !== '' && strlen($label) <= 60) {
                    $pairs[] = ['label' => $label, 'val' => $val];
                }
            }
        }
        // 3. Fallback tách theo dòng text "Label: Value"
        if (empty($pairs)) {
            $plain = preg_replace('/<\/(?:p|div|li|tr|br|h\d)>/i', "\n", $html);
            $plain = html_entity_decode(strip_tags((string) $plain), ENT_QUOTES, 'UTF-8');
            $lines = preg_split('/\r?\n/', $plain);
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || strpos($line, ':') === false) {
                    continue;
                }
                list($k, $v) = explode(':', $line, 2);
                $label = $this->asciiLower($k);
                $val = $this->asciiLower($v);
                if ($val !== '' && strlen($label) <= 50) {
                    $pairs[] = ['label' => $label, 'val' => $val];
                }
            }
        }
        return $pairs;
    }

    protected function classifySpecLabelBucket($label)
    {
        // Tuyệt đối bỏ qua dòng thông số giới hạn nâng cấp tối đa / khe mở rộng (vd "Hỗ trợ RAM tối đa: 32 GB")
        if (preg_match('/\b(toi da|max|nang cap|mo rong|khe cam|cong luu tru|expand)\b/', $label)) {
            return 'ignore';
        }
        if (preg_match('/\b(cpu|vi xu ly|bo xu ly|chipset|processor)\b/', $label)) {
            return 'cpu';
        }
        if (preg_match('/\b(ram|bo nho|memory)\b/', $label) && strpos($label, 'luu tru') === false && strpos($label, 'o cung') === false) {
            return 'ram';
        }
        if (preg_match('/\b(o cung|luu tru|storage|ssd|hdd|hard drive)\b/', $label)) {
            return 'storage';
        }
        if (preg_match('/\b(card|vga|do hoa|gpu|graphics)\b/', $label)) {
            return 'gpu';
        }
        if (preg_match('/\b(man hinh|display|screen|do phan giai|tan so quet|tam nen)\b/', $label)) {
            return 'screen';
        }
        if (preg_match('/\b(trong luong|can nang|weight|kich thuoc|dimension)\b/', $label)) {
            return 'weight';
        }
        if (preg_match('/\b(ai|npu|tops)\b/', $label)) {
            return 'ai';
        }
        if (preg_match('/\b(pin|battery)\b/', $label)) {
            return 'battery';
        }
        return 'other';
    }

    /**
     * Loại bỏ phần ghi chú "hỗ trợ nâng cấp tối đa X GB / up to X TB / lên đến X GB" trên dòng thông số
     * để không gắn nhầm dung lượng nâng cấp tối đa thành cấu hình thực tế của máy.
     */
    protected function stripUpgradeDisclaimers($text)
    {
        $clean = preg_replace('/\((?:[^)]*(?:nang cap|toi da|len den|up to|max|ho tro|expandable|so-dimm|khe)[^)]*)\)/i', ' ', (string) $text);
        $clean = preg_replace('/(?:nang cap toi da|ho tro toi da|ho tro ram toi da|len den|max support|expandable up to|up to)\s*[^,;|\/\r\n]+/i', ' ', (string) $clean);
        return trim((string) $clean);
    }

    protected function detectCanonicalBrand($text)
    {
        $t = trim((string) $text);
        if ($t === '') {
            return '';
        }
        // Kiểm tra theo tên hãng rõ ràng trước
        foreach (self::BRAND_ALIASES as $canonical => $keywords) {
            foreach ($keywords as $kw) {
                if ($kw === 'hp') {
                    if (preg_match('/(?<![0-9w])(?:\b|_)hp(?:\b|_)/', $t)) {
                        return 'hp';
                    }
                } elseif ($kw === 'lg') {
                    if (preg_match('/\blg\b/', $t)) {
                        return 'lg';
                    }
                } elseif (preg_match('/\b' . preg_quote($kw, '/') . '\b/', $t)) {
                    return $canonical;
                }
            }
        }
        return '';
    }

    protected function detectSeriesTokens($text, $brand)
    {
        $seriesDefs = [
            'dell'      => ['latitude', 'precision', 'inspiron', 'vostro', 'xps', 'alienware', 'g15', 'g16', 'pro max', 'optiplex'],
            'lenovo'    => ['thinkpad', 'thinkbook', 'ideapad', 'legion', 'loq', 'yoga', 'v14', 'v15', 'thinkcentre', 'thinkstation'],
            'hp'        => ['elitebook', 'probook', 'zbook', 'pavilion', 'envy', 'spectre', 'victus', 'omen', 'omnibook', 'prodesk', 'elitedesk'],
            'asus'      => ['zenbook', 'vivobook', 'expertbook', 'proart', 'rog', 'tuf', 'chromebook'],
            'acer'      => ['aspire', 'nitro', 'predator', 'swift', 'travelmate', 'spin', 'extensa'],
            'msi'       => ['katana', 'cyborg', 'sword', 'stealth', 'raider', 'titan', 'vector', 'prestige', 'modern', 'summit', 'thin', 'pulse', 'crosshair'],
            'apple'     => ['macbook air', 'macbook pro', 'mac mini', 'mac studio', 'imac', 'ipad pro', 'ipad air'],
            'gigabyte'  => ['aorus', 'aero', 'g5', 'g6', 'a16'],
            'microsoft' => ['surface pro', 'surface laptop', 'surface book', 'surface go', 'surface studio'],
            'lg'        => ['gram', 'ultragear'],
        ];

        $found = [];
        $scopes = ($brand !== '' && isset($seriesDefs[$brand])) ? [$seriesDefs[$brand]] : array_values($seriesDefs);
        foreach ($scopes as $list) {
            foreach ($list as $kw) {
                if (preg_match('/\b' . preg_quote($kw, '/') . '\b/', $text)) {
                    $found[] = str_replace(' ', '-', $kw);
                }
            }
        }
        return array_values(array_unique($found));
    }

    protected function parseCpuCapabilities($text, $brand)
    {
        $tokens = [];
        $tier = 0; // 1=entry, 2=mid(i3/r3), 3=mainstream(i5/r5/core5/m1+), 4=high(i7/r7/ultra5/ultra7), 5=flagship(i9/r9/ultra9/xeon/max)
        $hasNpu = false;

        // 1. Intel Core Ultra (Series 1 & 2 -> đều có Intel AI Boost NPU)
        if (preg_match_all('/\bcore(?:\s*(?:tm))?\s*ultra\s*([579])(?:\s*[- ]\s*(\d{3}[a-z]*))?/', $text, $m, PREG_SET_ORDER)) {
            $tokens[] = 'intel-core-ultra';
            $tokens[] = 'core-ultra';
            $hasNpu = true;
            foreach ($m as $hit) {
                $num = (int) $hit[1];
                $tokens[] = 'core-ultra-' . $num;
                $tier = max($tier, $num >= 9 ? 5 : 4);
            }
        }

        // 2. Intel Core i3/i5/i7/i9
        if (preg_match_all('/\b(?:core(?:\s*(?:tm))?\s*)?(i[3579])(?:\s*[- ]\s*(\d{4,5}[a-z0-9]*))?\b/', $text, $m, PREG_SET_ORDER)) {
            foreach ($m as $hit) {
                $t = strtolower($hit[1]);
                $tokens[] = 'core-' . $t;
                $tokens[] = 'intel-core-' . $t;
                $tokens[] = $t;
                $gen = !empty($hit[2]) ? (int) substr($hit[2], 0, strlen($hit[2]) >= 5 && is_numeric(substr($hit[2], 0, 2)) ? 2 : 1) : 0;
                $mapTier = ['i3' => 2, 'i5' => 3, 'i7' => 4, 'i9' => 5];
                $tier = max($tier, $mapTier[$t] ?? 2);
                if ($gen >= 10) {
                    $tokens[] = 'intel-gen-' . $gen;
                }
            }
        }

        // 3. Intel Core 3 / 5 / 7 (non-Ultra Series 1/2, vd "Core 5 210H", "Core 7 150U")
        if (preg_match_all('/\bcore(?:\s*(?:tm))?\s*(3|5|7|9)\s*[- ]?\s*(?:1\d{2}|2\d{2})[a-z]{1,2}\b/', $text, $m, PREG_SET_ORDER)) {
            foreach ($m as $hit) {
                $num = (int) $hit[1];
                $tokens[] = 'core-' . $num;
                $tokens[] = 'intel-core-' . $num;
                $tier = max($tier, $num >= 7 ? 4 : ($num >= 5 ? 3 : 2));
            }
        }

        // 4. AMD Ryzen AI (XDNA NPU)
        if (preg_match_all('/\bryzen(?:\s*(?:tm))?\s*ai\s*(?:max\+?\s*)?([3579])\b/', $text, $m, PREG_SET_ORDER)) {
            $tokens[] = 'amd-ryzen-ai';
            $tokens[] = 'ryzen-ai';
            $hasNpu = true;
            foreach ($m as $hit) {
                $num = (int) $hit[1];
                $tokens[] = 'ryzen-ai-' . $num;
                $tokens[] = 'ryzen-' . $num;
                $tier = max($tier, $num >= 9 ? 5 : ($num >= 7 ? 4 : 3));
            }
        }

        // 5. AMD Ryzen 3/5/7/9
        if (preg_match_all('/\bryzen(?:\s*(?:tm))?\s*([3579])(?:\s*[- ]\s*(\d{4}[a-z]*))?\b/', $text, $m, PREG_SET_ORDER)) {
            foreach ($m as $hit) {
                $num = (int) $hit[1];
                $tokens[] = 'ryzen-' . $num;
                $tokens[] = 'amd-ryzen-' . $num;
                $model = $hit[2] ?? '';
                if ($model !== '' && preg_match('/^(?:7840|7940|8645|8840|8845|8945)/', $model)) {
                    $hasNpu = true;
                }
                $mapTier = [3 => 2, 5 => 3, 7 => 4, 9 => 5];
                $tier = max($tier, $mapTier[$num] ?? 2);
            }
        }

        // 6. Apple Silicon (M1..M5) - loại trừ M.2 SSD
        $isAppleCtx = ($brand === 'apple' || strpos($text, 'macbook') !== false || strpos($text, 'apple') !== false || strpos($text, 'imac') !== false || strpos($text, 'neural engine') !== false);
        if ($isAppleCtx && preg_match_all('/(?<!\.)\b(?:apple\s*)?(m[1-5])(?:\s+(pro|max|ultra))?\b(?!\s*x)/', $text, $m, PREG_SET_ORDER)) {
            $hasNpu = true;
            $tokens[] = 'apple-m';
            foreach ($m as $hit) {
                $mSeries = strtolower($hit[1]);
                $suffix = isset($hit[2]) ? strtolower($hit[2]) : '';
                $tokens[] = 'apple-' . $mSeries;
                $tokens[] = $mSeries;
                if ($suffix !== '') {
                    $tokens[] = $mSeries . '-' . $suffix;
                    $tier = max($tier, ($suffix === 'max' || $suffix === 'ultra') ? 5 : 4);
                } else {
                    $tier = max($tier, 3);
                }
            }
        }

        // 7. Snapdragon X / Intel Xeon / Celeron / Pentium / N-series
        if (preg_match('/\bsnapdragon\s*x\b/', $text)) {
            $tokens[] = 'snapdragon-x';
            $hasNpu = true;
            $tier = max($tier, 3);
        }
        if (preg_match('/\bxeon\b/', $text)) {
            $tokens[] = 'xeon';
            $tokens[] = 'intel-xeon';
            $tier = max($tier, 5);
        }
        if (preg_match('/\b(celeron|pentium|athlon|n100|n200|n305|n4020|n4500|n5100)\b/', $text, $m)) {
            $tokens[] = 'celeron-pentium';
            $tokens[] = strtolower($m[1]);
            $tier = max($tier, 1);
        }

        return [
            'tokens'  => array_values(array_unique($tokens)),
            'tier'    => $tier,
            'has_npu' => $hasNpu,
        ];
    }

    protected function parseRamCapabilities($text)
    {
        // Xoá hoàn toàn thông số VRAM GPU (RTX 4060 8GB, GTX 1650 4GB, GDDR6 6GB...) để tránh bắt nhầm thành RAM
        $cleaned = preg_replace('/\b(?:rtx|gtx|rx|quadro|geforce|radeon|arc|gpu|vga|card\s+do\s+hoa)[^|\/\r\n,;]{0,45}?\b\d+\s*gb\b/i', ' ', (string) $text);
        $cleaned = preg_replace('/\b\d+\s*gb\s*(?:gddr\d*|vram)\b/i', ' ', (string) $cleaned);
        // Xoá dung lượng SSD/HDD ngay sau số (vd "512GB SSD", "256GB NVMe")
        $cleaned = preg_replace('/\b\d+\s*gb\s*(?:ssd|nvme|pcie|hdd|emmc|ufs)\b/i', ' ', (string) $cleaned);
        $cleaned = preg_replace('/\b(?:ssd|nvme|pcie|hdd)\s*[:\-]?\s*\d+\s*(?:gb|tb)\b/i', ' ', (string) $cleaned);

        $gbs = [];
        // 1. Nhãn tường minh: "RAM 16GB", "16GB DDR5", "16GB RAM", "16GB LPDDR5X"
        if (preg_match_all('/(?:\bram\s*[:\-]?\s*(\d{1,3})\s*gb\b|\b(4|6|8|12|16|20|24|32|36|48|64|96|128)\s*gb\b(?=\s*(?:lp?ddr\d*x?|ram|sdram|unified|\+|\/|\||$|,|;)))/i', (string) $cleaned, $m, PREG_SET_ORDER)) {
            foreach ($m as $hit) {
                $val = (int) (!empty($hit[1]) ? $hit[1] : $hit[2]);
                if (in_array($val, [4, 6, 8, 12, 16, 20, 24, 32, 36, 48, 64, 96, 128], true)) {
                    $gbs[] = $val;
                }
            }
        }

        // 2. Trường hợp tên sản phẩm ngắn "16GB/ 512GB" (đoạn trước là RAM nhỏ <= 128GB)
        if (preg_match_all('/\/\s*(4|8|12|16|24|32|48|64|128)\s*gb\s*(?:\/|$)/i', (string) $cleaned, $m2)) {
            foreach ($m2[1] as $val) {
                $gbs[] = (int) $val;
            }
        }

        $types = [];
        foreach (['lpddr5x', 'lpddr5', 'lpddr4x', 'lpddr4', 'ddr5', 'ddr4', 'ddr3'] as $rt) {
            if (preg_match('/\b' . $rt . '\b/i', (string) $text)) {
                $types[] = $rt;
            }
        }

        $gbs = array_values(array_unique($gbs));
        sort($gbs);
        return ['gbs' => $gbs, 'types' => array_values(array_unique($types))];
    }

    protected function parseStorageCapabilities($text, $prodType)
    {
        $ssdGbs = [];
        $hddGbs = [];
        $emmcGbs = [];
        $validGb = [64, 120, 128, 240, 250, 256, 480, 500, 512, 1000, 1024, 2000, 2048, 3072, 4000, 4096, 6144, 8000, 8192];

        // Bỏ qua thông số RAM để tránh nhầm 64GB RAM thành 64GB SSD
        $cleaned = preg_replace('/\b(?:ram|lp?ddr\d*x?)\s*[:\-]?\s*\d+\s*gb\b/i', ' ', (string) $text);
        $cleaned = preg_replace('/\b\d+\s*gb\s*(?:ram|lp?ddr\d*x?)\b/i', ' ', (string) $cleaned);

        // Phân loại từng cụm số + đơn vị TB/GB theo loại ổ gần nhất (HDD / eMMC / SSD)
        if (preg_match_all('/\b(\d{1,4})\s*(tb|gb)\b/i', (string) $cleaned, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            foreach ($matches as $hit) {
                $rawNum = (int) $hit[1][0];
                $unit = strtolower($hit[2][0]);
                $offset = (int) $hit[0][1];
                $mb = ($unit === 'tb') ? $rawNum * 1024 : $rawNum;

                if ($unit === 'gb' && !in_array($rawNum, $validGb, true)) {
                    continue;
                }
                if ($unit === 'tb' && !in_array($rawNum, [1, 2, 3, 4, 6, 8], true)) {
                    continue;
                }
                if ($mb === 1000) $mb = 1024;
                if ($mb === 2000) $mb = 2048;
                if ($mb === 4000) $mb = 4096;
                if ($mb === 8000) $mb = 8192;

                $before = substr((string) $cleaned, max(0, $offset - 24), min(24, $offset));
                $after = substr((string) $cleaned, $offset + strlen($hit[0][0]), 24);
                $ctx = $before . ' ' . $after;

                // Loại trừ VRAM GPU nếu bị sót
                if (preg_match('/\b(rtx|gtx|gddr\d*|vram|vga)\b/i', $before)) {
                    continue;
                }

                if (preg_match('/\bhdd\b/i', $ctx) && !preg_match('/\b(ssd|nvme|pcie)\b/i', $after)) {
                    $hddGbs[] = $mb;
                } elseif (preg_match('/\b(emmc|ufs)\b/i', $ctx)) {
                    $emmcGbs[] = $mb;
                } elseif ($unit === 'tb' || preg_match('/\b(ssd|nvme|pcie|o cung|storage)\b/i', $ctx) || preg_match('/^\s*(?:\/|\||\+|$|,)/', $after)) {
                    // Tránh nhận nhầm RAM 64GB/128GB không nhãn
                    if ($mb < 120 && !preg_match('/\b(ssd|nvme|hdd|emmc|o cung)\b/i', $ctx)) {
                        continue;
                    }
                    $ssdGbs[] = $mb;
                }
            }
        }

        // Cho sản phẩm chuyên ổ cứng SSD / USB
        if (empty($ssdGbs) && in_array($prodType, ['ssd', 'thiet-bi-luu-tru'], true)) {
            if (preg_match_all('/\b(120|128|240|250|256|480|500|512)\s*gb\b/i', (string) $cleaned, $sM)) {
                foreach ($sM[1] as $val) {
                    $num = (int) $val;
                    if ($num >= 480) $num = 512;
                    elseif ($num >= 240) $num = 256;
                    else $num = 128;
                    $ssdGbs[] = $num;
                }
            }
        }

        $ssdGbs = array_values(array_unique($ssdGbs));
        $hddGbs = array_values(array_unique($hddGbs));
        $emmcGbs = array_values(array_unique($emmcGbs));
        $allGbs = array_values(array_unique(array_merge($ssdGbs, $hddGbs, $emmcGbs)));
        sort($ssdGbs);
        sort($hddGbs);
        sort($emmcGbs);
        sort($allGbs);

        return [
            'ssd_gbs'  => $ssdGbs,
            'hdd_gbs'  => $hddGbs,
            'emmc_gbs' => $emmcGbs,
            'all_gbs'  => $allGbs,
            'nvme'     => (strpos((string) $text, 'nvme') !== false || strpos((string) $text, 'pcie') !== false),
        ];
    }

    protected function parseGpuCapabilities($text, array $seriesTokens, array $activeConfigs = [])
    {
        $tokens = [];
        $hasDiscrete = false;
        $hasOnboard = false;
        $hasRtxAi = false;
        $isGaming = false;
        $isWorkstation = false;
        $hasInfo = false;

        // 1. NVIDIA GeForce RTX (2050..5090)
        if (preg_match_all('/\b(?:geforce\s*)?(rtx)\s*([2345]\d{3})(?:\s*(ti|super))?\b/', $text, $m, PREG_SET_ORDER)) {
            $hasInfo = true;
            $hasDiscrete = true;
            $hasRtxAi = true;
            $isGaming = true;
            $tokens[] = 'card-roi';
            $tokens[] = 'nvidia-rtx';
            $tokens[] = 'nvidia';
            foreach ($m as $hit) {
                $slug = 'rtx-' . $hit[2] . (!empty($hit[3]) ? '-' . strtolower($hit[3]) : '');
                $tokens[] = $slug;
                $tokens[] = 'rtx-' . $hit[2];
            }
        }

        // 2. NVIDIA RTX Ada / A-Series / Quadro (Workstation)
        if (preg_match_all('/\b(?:quadro\s*[pt]?\d{3,4}|rtx\s*a[1-5]?0{2,3}|rtx\s*(?:500|1000|2000|3000|4000|5000)\s*ada|t(?:500|550|600|1000|1200|2000))\b/', $text, $m)) {
            $hasInfo = true;
            $hasDiscrete = true;
            $hasRtxAi = true;
            $isWorkstation = true;
            $tokens[] = 'card-roi';
            $tokens[] = 'quadro';
            $tokens[] = 'workstation-gpu';
            foreach ($m[0] as $raw) {
                $tokens[] = preg_replace('/\s+/', '-', strtolower(trim($raw)));
            }
        }

        // 3. NVIDIA GTX / NVIDIA GeForce MX / 1650Ti
        if (preg_match_all('/\b(?:geforce\s*)?(gtx)\s*(\d{3,4})(?:\s*(ti|super))?\b|\bnvidia\s*(1650\s*ti|1650|1050)\b/', $text, $m, PREG_SET_ORDER)) {
            $hasInfo = true;
            $hasDiscrete = true;
            $isGaming = true;
            $tokens[] = 'card-roi';
            $tokens[] = 'nvidia-gtx';
            $tokens[] = 'nvidia';
            foreach ($m as $hit) {
                if (!empty($hit[2])) {
                    $tokens[] = 'gtx-' . $hit[2];
                } elseif (!empty($hit[4])) {
                    $tokens[] = 'gtx-' . preg_replace('/\s+/', '', strtolower($hit[4]));
                }
            }
        }

        // 4. AMD Radeon RX rời
        if (preg_match_all('/\bradeon\s*rx\s*(\d{3,4}[a-z]*)\b/', $text, $m, PREG_SET_ORDER)) {
            $hasInfo = true;
            $hasDiscrete = true;
            $isGaming = true;
            $tokens[] = 'card-roi';
            $tokens[] = 'amd-radeon-rx';
            foreach ($m as $hit) {
                $tokens[] = 'rx-' . strtolower($hit[1]);
            }
        }

        // 5. Đồ họa tích hợp: bật nếu SP không có card rời, HOẶC có ít nhất 1 SKU active bán riêng bản card onboard
        $hasOnboardSku = false;
        foreach ($activeConfigs as $cf) {
            $cName = $this->asciiLower((string) ($cf['name'] ?? ''));
            if ($cName === '') {
                continue;
            }
            $skuHasDiscrete = (bool) preg_match('/\b(rtx|gtx|quadro|radeon\s*rx|nvidia)\b/', $cName);
            $skuHasIntegrated = (bool) preg_match('/\b(intel\s*(?:iris|uhd|hd|arc)|radeon\s*graphics|vega\s*\d*|onboard)\b/', $cName);
            if ($skuHasIntegrated && !$skuHasDiscrete) {
                $hasOnboardSku = true;
                break;
            }
        }

        if (!$hasDiscrete || $hasOnboardSku) {
            if (preg_match('/\bintel\s*arc\b/', $text)) {
                $hasInfo = true;
                $hasOnboard = true;
                $tokens[] = 'intel-arc';
                $tokens[] = 'card-onboard';
                $tokens[] = 'card-tich-hop';
            }
            if (preg_match('/\b(?:intel\s*(?:iris(?:\s*(?:xe|plus))?|uhd|hd)?\s*(?:\d{3}|graphics)|amd\s*radeon\s*(?:graphics|\d{3}m)|vega\s*\d*|apple\s*(?:gpu|\d+-core\s*gpu)|onboard|tich hop)\b/', $text)) {
                $hasInfo = true;
                $hasOnboard = true;
                $tokens[] = 'card-onboard';
                $tokens[] = 'card-tich-hop';
                if (strpos($text, 'iris xe') !== false) {
                    $tokens[] = 'iris-xe';
                }
            }
        }

        return [
            'tokens'      => array_values(array_unique($tokens)),
            'has_info'    => $hasInfo,
            'discrete'    => $hasDiscrete,
            'onboard'     => $hasOnboard,
            'rtx_ai'      => $hasRtxAi,
            'gaming'      => $isGaming,
            'workstation' => $isWorkstation,
        ];
    }

    protected function parseScreenCapabilities($text, $prodType)
    {
        // Xoá HDMI/USB-C "xuất hình 4K/8K" để tránh nhầm độ phân giải xuất ngoài thành màn hình tích hợp của laptop
        $cleaned = preg_replace('/(?:hdmi|displayport|type-c|usb-c|xuat hinh|ho tro xuat)[^|\/\r\n,;]{0,50}?\b[48]k\b/i', ' ', (string) $text);

        $inches = [];
        $inchRange = ($prodType === 'man-hinh-may-tinh')
            ? [17.0, 49.0]
            : [10.0, 18.5];

        if (preg_match_all('/\b(\d{2}(?:\.\d)?)\s*(?:"|inch|in\b|\'\')/i', (string) $cleaned, $m)) {
            foreach ($m[1] as $raw) {
                $val = (float) $raw;
                if ($val >= $inchRange[0] && $val <= $inchRange[1]) {
                    $inches[] = $val;
                }
            }
        }

        $resolutions = [];
        $resMap = [
            '4k'      => '/\b(?:4k|uhd|3840\s*x\s*2160|3840\s*x\s*2400)\b/i',
            '3k'      => '/\b(?:3k|2880\s*x\s*1800|3072\s*x\s*1920|3200\s*x\s*2000)\b/i',
            '2.8k'    => '/\b(?:2\.8k|2880\s*x\s*1800)\b/i',
            '2.5k'    => '/\b(?:2\.5k|wqxga|qhd\+|2560\s*x\s*1600)\b/i',
            '2k'      => '/\b(?:2k|qhd|wqhd|2560\s*x\s*1440|2560\s*x\s*1600|wqxga)\b/i',
            'wuxga'   => '/\b(?:wuxga|1920\s*x\s*1200|fhd\+)\b/i',
            'full-hd' => '/\b(?:full\s*hd|fhd|wuxga|1920\s*x\s*1080|1920\s*x\s*1200)\b/i',
            'hd'      => '/(?<!full\s)(?<!q)(?<!u)\b(?:hd|1366\s*x\s*768)\b/i',
        ];
        foreach ($resMap as $resKey => $regex) {
            if (preg_match($regex, (string) $cleaned)) {
                $resolutions[] = $resKey;
            }
        }
        // Không gắn 'hd' chung với máy đã là Full HD/2K/4K
        if (count($resolutions) > 1 && in_array('hd', $resolutions, true)) {
            $resolutions = array_values(array_diff($resolutions, ['hd']));
        }

        $hz = [];
        if (preg_match_all('/\b(60|75|90|100|120|144|165|180|240|300|360)\s*hz\b/i', (string) $cleaned, $hzM)) {
            foreach ($hzM[1] as $val) {
                $hz[] = (int) $val;
            }
        }

        $panels = [];
        foreach (['oled', 'amoled', 'mini-led', 'ips', 'va', 'tn', 'retina', 'liquid retina'] as $pKey) {
            if (preg_match('/\b' . preg_quote($pKey, '/') . '\b/i', (string) $cleaned)) {
                $panels[] = str_replace(' ', '-', $pKey);
            }
        }

        return [
            'inches'      => array_values(array_unique($inches)),
            'resolutions' => array_values(array_unique($resolutions)),
            'hz'          => array_values(array_unique($hz)),
            'panels'      => array_values(array_unique($panels)),
        ];
    }

    protected function parseWeightKg($text)
    {
        if (preg_match('/\b(\d+(?:[.,]\d+)?)\s*kg\b/i', (string) $text, $m)) {
            $kg = (float) str_replace(',', '.', $m[1]);
            if ($kg >= 0.4 && $kg <= 10.0) {
                return $kg;
            }
        }
        return null;
    }

    protected function parseSpecialFeatures($text, $weightKg, array $cpuInfo, array $gpuInfo, array $screenInfo = [])
    {
        $feats = [];
        $t = preg_replace('/\b(?:touchpad|touch\s*id|touch\s*bar|one\s*touch)\b/i', ' ', (string) $text);

        if (preg_match('/\b(cam ung|man hinh cam ung|touchscreen|touch screen|multi-touch|touch)\b/i', $t)) {
            $feats['cam-ung'] = true;
        }
        if (preg_match('/\b(x360|xoay gap|gap 360|360 do|2-in-1|2 in 1|convertible|flip)\b/i', $t)) {
            $feats['xoay-gap-360'] = true;
            $feats['2-in-1'] = true;
        }
        if ($weightKg !== null && $weightKg <= 1.45) {
            $feats['mong-nhe'] = true;
        } elseif (preg_match('/\b(sieu mong nhe|mong nhe|ultrabook)\b/i', $t)) {
            $feats['mong-nhe'] = true;
        }
        if (preg_match('/\b(den ban phim|den nen ban phim|backlit|led phim|rgb keyboard)\b/i', $t)) {
            $feats['den-ban-phim'] = true;
        }
        if (preg_match('/\b(van tay|fingerprint|bao mat van tay)\b/i', $t)) {
            $feats['van-tay'] = true;
        }
        if (preg_match('/\b(ir camera|face id|nhan dien khuon mat|windows hello)\b/i', $t)) {
            $feats['nhan-dien-khuon-mat'] = true;
        }
        if (preg_match('/\bintel\s*evo\b/i', $t)) {
            $feats['intel-evo'] = true;
        }
        if (preg_match('/\b(vo kim loai|vo nhom|nhom nguyen khoi|aluminum|magnesium)\b/i', $t)) {
            $feats['vo-kim-loai'] = true;
        }
        if (!empty($screenInfo['panels']) && in_array('ips', $screenInfo['panels'], true)) {
            $feats['ips'] = true;
        } elseif (preg_match('/\bips\b/i', $t)) {
            $feats['ips'] = true;
        }
        if (!empty($screenInfo['panels']) && in_array('oled', $screenInfo['panels'], true)) {
            $feats['oled'] = true;
        }
        if (preg_match('/\b(windows\s*10|win\s*10|win10)\b/i', $t)) {
            $feats['windows-10'] = true;
        }
        if (preg_match('/\bfedora\b/i', $t)) {
            $feats['fedora'] = true;
        }
        if (preg_match('/\boptane\b/i', $t)) {
            $feats['optane'] = true;
        }
        if ($cpuInfo['has_npu'] || $gpuInfo['rtx_ai']) {
            $feats['ai'] = true;
        }

        return $feats;
    }

    /**
     * Chỉ đánh giá xoá/thay nhóm `nhu-cau` khi có tối thiểu dữ liệu định danh hoặc cấu hình sản phẩm.
     */
    protected function canEvaluateNeedsConfidently($prodType, array $profile)
    {
        if (!in_array($prodType, ['laptop', 'laptop-cu', 'may-ban'], true)) {
            return false;
        }
        return $profile['cpu_tier'] > 0
            || $profile['max_ram_gb'] > 0
            || $profile['has_gpu_info']
            || !empty($profile['series_tokens'])
            || $profile['brand'] !== '';
    }

    /**
     * Đánh giá một option `Nhu cầu` dựa trên quy tắc tổ hợp phần cứng + dòng máy + giá + trọng lượng (0 AI tokens).
     */
    protected function matchesNeedNode(array $node, array $profile)
    {
        $sv = $node['slug_value'];
        $va = $node['value_ascii'];

        $price = $profile['min_eff_price'];
        $ram = $profile['max_ram_gb'];
        $ssd = $profile['max_ssd_gb'];
        $tier = $profile['cpu_tier'];
        $weight = $profile['weight_kg'];
        $screen = $profile['max_screen_inch'];
        $seriesStr = ' ' . implode(' ', $profile['series_tokens']) . ' ';
        $titleAndSeries = $profile['title_ascii'] . $seriesStr;

        $isGamingLine = (bool) preg_match('/\b(rog|tuf|legion|loq|nitro|predator|victus|omen|katana|sword|cyborg|stealth|raider|titan|vector|aorus|g5|g6|a16|alienware|gaming)\b/', $titleAndSeries);
        $isHeavyGaming = $isGamingLine && ($screen >= 15.6 || ($weight !== null && $weight >= 2.2));
        $isBusinessLine = (bool) preg_match('/\b(thinkpad|thinkbook|latitude|vostro|probook|elitebook|zbook|precision|expertbook|zenbook|xps|prestige|summit|modern|swift|travelmate|macbook|surface|gram|dynabook|tecra|thinkcentre|optiplex|prodesk|elitedesk)\b/', $titleAndSeries);
        $isCreatorLine = (bool) preg_match('/\b(precision|zbook|thinkpad-p|proart|aero|prestige|creator|macbook-pro|xps|studiobook|ultragear)\b/', $titleAndSeries);
        $isBudgetStudentLine = (bool) preg_match('/\b(vivobook|ideapad|inspiron|vostro|aspire|modern|pavilion|thinkbook|nitro|loq|victus|tuf|macbook-air|thin|cyborg)\b/', $titleAndSeries);

        // 1. Laptop AI
        if (strpos($sv, 'laptop-ai') !== false || preg_match('/\b(laptop ai|pc ai)\b/', $va)) {
            return $profile['has_npu_hardware'] || $profile['has_rtx_ai'];
        }

        // 2. Laptop Gaming / Chơi game (chỉ cho dòng chassis Gaming hoặc có từ khóa Gaming/RTX mạnh trên PC; loại trừ Ultrabook Creator như XPS/Zenbook/Macbook)
        $isUltraCreator = (bool) preg_match('/\b(xps|zenbook|spectre|envy|precision|zbook|thinkpad|proart|prestige|modern|summit|macbook|surface|gram)\b/', $titleAndSeries);
        if (strpos($sv, 'gaming') !== false || strpos($sv, 'choi-game') !== false || strpos($va, 'gaming') !== false || strpos($va, 'choi game') !== false) {
            if ($profile['type'] === 'may-ban') {
                return $profile['is_gaming_gpu'] || strpos($titleAndSeries, 'gaming') !== false;
            }
            return $isGamingLine || ($profile['is_gaming_gpu'] && !$isUltraCreator && strpos($sv . ' ' . $profile['title_ascii'] . ' ' . $profile['cat_text'], 'gaming') !== false);
        }

        // 3. Máy ảo (VMware, Docker, Emulator)
        if (strpos($sv, 'may-ao') !== false || strpos($va, 'may ao') !== false) {
            if ($ram > 0 && $ram < 16) {
                return false;
            }
            if ($tier > 0 && $tier < 3) {
                return false;
            }
            if ($ram >= 24) {
                return true;
            }
            return ($ram >= 16 && ($ssd === 0 || $ssd >= 512) && $tier >= 3);
        }

        // 4. Đồ họa - kỹ thuật / Thiết kế / Biên tập video
        if (strpos($sv, 'do-hoa') !== false || strpos($sv, 'thiet-ke') !== false || strpos($sv, 'bien-tap-video') !== false || strpos($va, 'do hoa') !== false || strpos($va, 'ky thuat') !== false) {
            if ($ram > 0 && $ram < 16 && !$profile['has_discrete_gpu'] && !$isCreatorLine) {
                return false;
            }
            return $profile['has_discrete_gpu']
                || $isCreatorLine
                || ($ram >= 16 && ($tier >= 4 || in_array('intel-arc', $profile['gpus'], true) || in_array('oled', $profile['panels'], true) || in_array('2k', $profile['resolutions'], true) || in_array('3k', $profile['resolutions'], true) || in_array('4k', $profile['resolutions'], true)))
                || ($profile['brand'] === 'apple' && $ram >= 16);
        }

        // 5. Doanh nghiệp / Doanh nhân / Startup Business
        if (strpos($sv, 'doanh-nghiep') !== false || strpos($sv, 'doanh-nhan') !== false || strpos($sv, 'startup') !== false || strpos($va, 'doanh nghiep') !== false || strpos($va, 'doanh nhan') !== false) {
            if ($isGamingLine && !$isBusinessLine) {
                return false;
            }
            return $isBusinessLine
                || !empty($profile['features']['van-tay'])
                || !empty($profile['features']['nhan-dien-khuon-mat'])
                || strpos($profile['cat_text'], 'doanh-nghiep') !== false
                || ($tier >= 3 && $ram >= 16 && !$profile['is_gaming_gpu']);
        }

        // 6. Content writer (gõ phím sướng, mỏng nhẹ/gọn gàng, màn đẹp, đa nhiệm >=8GB, không phải gaming cục mịch)
        if (strpos($sv, 'content-writer') !== false || strpos($va, 'content') !== false) {
            if ($isGamingLine || ($weight !== null && $weight >= 2.2) || $screen >= 17.0) {
                return false;
            }
            if ($ram > 0 && $ram < 8) {
                return false;
            }
            if ($price > 48000000 && !$isBusinessLine) {
                return false;
            }
            return ($tier >= 2 || $tier === 0) && ($ram >= 8 || $ram === 0) && ($ssd >= 256 || $ssd === 0);
        }

        // 7. Văn phòng
        if (strpos($sv, 'van-phong') !== false || strpos($va, 'van phong') !== false) {
            if ($isHeavyGaming || $screen >= 17.0) {
                return false;
            }
            if ($profile['type'] === 'may-ban') {
                return !$profile['is_gaming_gpu'] || strpos($titleAndSeries, 'van phong') !== false;
            }
            if ($price > 45000000 && !$isBusinessLine) {
                return false;
            }
            return !$isGamingLine || (!empty($profile['features']['mong-nhe']) && ($weight === null || $weight <= 1.9));
        }

        // 8. Sinh viên / Học sinh - Sinh viên
        if (strpos($sv, 'sinh-vien') !== false || strpos($sv, 'hoc-sinh') !== false || strpos($va, 'sinh vien') !== false || strpos($va, 'hoc sinh') !== false) {
            if ($tier >= 5 && $price > 36000000 && !$profile['has_price_hssv']) {
                return false;
            }
            if (strpos($sv, 'hoc-sinh') !== false && strpos($sv, 'sinh-vien') === false) {
                // Mục riêng Học sinh: máy gọn nhẹ giá dễ tiếp cận
                return ($price === 0.0 || $price <= 22000000) && !$isHeavyGaming;
            }
            if ($price > 35000000 && !$profile['has_price_hssv']) {
                return false;
            }
            return ($ram === 0 || $ram >= 8) && ($isBudgetStudentLine || $price === 0.0 || $price <= 32000000 || $profile['has_price_hssv']);
        }

        // 9. Lập trình viên
        if (strpos($sv, 'lap-trinh') !== false || strpos($va, 'lap trinh') !== false) {
            return ($ram >= 16 || ($ram === 0 && $tier >= 3)) && $tier >= 3 && ($ssd === 0 || $ssd >= 256);
        }

        // 10. Kế toán / Bán hàng
        if (strpos($sv, 'ke-toan') !== false || strpos($va, 'ke toan') !== false) {
            return !$isGamingLine && ($screen === 0.0 || $screen >= 15.0) && ($price === 0.0 || $price <= 28000000);
        }
        if (strpos($sv, 'ban-hang') !== false || strpos($va, 'ban hang') !== false) {
            return !$isGamingLine && ($price === 0.0 || $price <= 24000000);
        }

        // 11. Điện - Điện tử - Tự động / Quản trị mạng / Live stream
        if (strpos($sv, 'nha-quan-tri-mang') !== false || strpos($sv, 'dien-dien-tu-dong') !== false) {
            return ($ram >= 16 || $tier >= 3) && !$isHeavyGaming;
        }
        if (strpos($sv, 'live-stream') !== false) {
            return $profile['has_discrete_gpu'] || ($ram >= 16 && $tier >= 4);
        }

        return false;
    }

    protected function matchesBrandNode(array $node, array $profile)
    {
        if ($profile['brand'] === '') {
            return false;
        }
        $nodeBrand = $this->detectCanonicalBrand($node['slug_value'] . ' ' . $node['value_ascii']);
        return $nodeBrand !== '' && $nodeBrand === $profile['brand'];
    }

    protected function matchesSeriesNode(array $node, array $profile)
    {
        $sv = $node['slug_value'];
        $va = str_replace(['cacbon', 'mobie'], ['carbon', 'mobile'], $node['value_ascii']);
        if ($sv === '' && $va === '') {
            return false;
        }

        $haystack = trim($profile['title_ascii'] . ' ' . ($profile['slug_text'] ?? '') . ' ' . $profile['config_text']);
        $seriesTokens = $profile['series_tokens'];

        // 1. Nhóm dòng phân loại theo hãng (Consumer / SMB / Văn phòng / Gaming / Cao cấp / HP Notebook...)
        if (preg_match('/^(dell|lenovo|hp|asus|acer|msi)-(consumer|smb|gaming|business|van-phong|cao-cap|notebook)$/', $sv)) {
            $isGamingSeries = !empty(array_intersect($seriesTokens, ['rog', 'tuf', 'legion', 'loq', 'nitro', 'predator', 'alienware', 'g15', 'g16', 'victus', 'omen', 'katana', 'cyborg', 'sword', 'stealth', 'raider', 'titan', 'vector', 'pulse', 'crosshair']));
            $isBizSeries = !empty(array_intersect($seriesTokens, ['latitude', 'precision', 'vostro', 'pro-max', 'thinkpad', 'thinkbook', 'v14', 'v15', 'elitebook', 'probook', 'zbook', 'expertbook', 'travelmate', 'prestige', 'summit', 'modern', 'tecra', 'portege']));
            $isPremSeries = !empty(array_intersect($seriesTokens, ['xps', 'zenbook', 'proart', 'spectre', 'envy', 'omnibook', 'x1', 'yoga', 'gram', 'macbook-pro']));

            if (strpos($sv, '-smb') !== false || strpos($sv, '-business') !== false) {
                return $isBizSeries || strpos($profile['cat_text'], 'doanh-nghiep') !== false;
            }
            if (strpos($sv, '-consumer') !== false || strpos($sv, '-notebook') !== false) {
                return !$isBizSeries || !empty(array_intersect($seriesTokens, ['inspiron', 'xps', 'alienware', 'ideapad', 'yoga', 'legion', 'loq', 'pavilion', 'envy', 'spectre', 'victus', 'omen', 'vivobook', 'zenbook', 'rog', 'tuf', 'aspire', 'nitro', 'predator', 'swift', 'spin', 'katana', 'cyborg', 'thin', 'sword']));
            }
            if (strpos($sv, '-gaming') !== false) {
                return $isGamingSeries || $profile['is_gaming_gpu'];
            }
            if (strpos($sv, '-van-phong') !== false) {
                return !empty(array_intersect($seriesTokens, ['vivobook', 'zenbook', 'expertbook']));
            }
            if (strpos($sv, '-cao-cap') !== false) {
                return $isPremSeries || $profile['min_eff_price'] >= 25000000;
            }
            return false;
        }

        // 2. Nhóm Apple M1 / M2 / M3 (tránh match Macbook 2017!)
        if (preg_match('/^(macbook(?:-air|-pro)?)-(m[1-5])$/', $sv, $mMac)) {
            $chip = $mMac[2];
            if (!in_array($chip, $profile['cpus'], true)) {
                return false;
            }
            if (strpos($mMac[1], 'air') !== false) {
                return in_array('macbook-air', $seriesTokens, true);
            }
            if (strpos($mMac[1], 'pro') !== false) {
                return in_array('macbook-pro', $seriesTokens, true);
            }
            return $profile['brand'] === 'apple';
        }

        // 3. Nhóm Macbook khoảng năm ("Macbook Pro 2010 - 2017", "Macbook Air 13 2010 - 2017")
        if (preg_match('/^(macbook-(?:air|pro))(?:-\d{2})?-(\d{4})-(\d{4})$/', $sv, $mYearRng)) {
            $line = $mYearRng[1];
            if (!in_array($line, $seriesTokens, true)) {
                return false;
            }
            if (preg_match('/\b(20\d{2})\b/', $haystack, $yHit)) {
                $yr = (int) $yHit[1];
                return $yr >= (int) $mYearRng[2] && $yr <= (int) $mYearRng[3];
            }
            return false;
        }

        // 4. Nhóm đầu số Dell Latitude / Precision / Inspiron 3000/5000/7000/9000 Series
        if (preg_match('/^dell-(latitude|precision|inspiron)-([3579])000-series$/', $sv, $mDellSer)) {
            $fam = $mDellSer[1];
            $digit = $mDellSer[2];
            return in_array($fam, $seriesTokens, true) && (bool) preg_match('/\b' . $digit . '\d{3}\b/', $profile['title_ascii']);
        }

        // 4b. Nhóm dòng chữ cái + series ("ThinkPad T Series", "ThinkPad E Series", "MSI GF Series", "Lenovo V Series", "Gigabyte G-Series")
        if (preg_match('/^(?:lenovo-)?thinkpad-([txpel])-series$/', $sv, $mTp)) {
            return strpos($haystack, 'thinkpad') !== false && (bool) preg_match('/\b' . $mTp[1] . '\d{1,3}[a-z]?\b/', $haystack);
        }
        if ($sv === 'lenovo-v-series') {
            return (bool) preg_match('/\bv\d{2}\b/', $profile['title_ascii']);
        }
        if ($sv === 'gigabyte-g-series') {
            return (bool) preg_match('/\bg[567]\b/', $profile['title_ascii']);
        }
        if ($sv === 'g-series-gaming') {
            return in_array('dell', [$profile['brand']], true) && (bool) preg_match('/\bg(?:1[56]|[357])\b/', $profile['title_ascii']);
        }
        if (preg_match('/^msi-(ge|gs|gp|gl|gf|gt|gv|ws)-series$/', $sv, $mMsi)) {
            return (bool) preg_match('/\b' . $mMsi[1] . '\s*\d{2,3}\b/', $haystack);
        }

        if ($sv === 'dell-laptops') {
            return (bool) preg_match('/\bdell\s+(?:1[3456]\s+(?:plus|2-in-1|dc|db)|laptops)\b/', $profile['title_ascii']);
        }
        if ($sv === 'dell-pro-laptops') {
            return (bool) preg_match('/\bdell\s+pro\s+(?:1[3456]|plus|premium)\b/', $profile['title_ascii']);
        }
        if ($sv === 'dell-pro-max-laptops') {
            return (bool) preg_match('/\bdell\s+pro\s+max\b/', $profile['title_ascii']);
        }
        if ($sv === 'dell-pro-essential-laptops') {
            return (bool) preg_match('/\bdell\s+pro\s+essential\b/', $profile['title_ascii']);
        }

        // 5. So khớp từng từ đặc trưng của dòng máy (KHÔNG cho "xps" khớp bừa "dell-xps-13-9380"!)
        $normSlug = str_replace(['cacbon', 'mobie', '-mobile-workstation', '-workstation', '-series', '-laptops', '-gaming'], ['carbon', 'mobile', '', '', '', '', ''], $sv);
        $brandPrefixes = ['apple-', 'dell-', 'lenovo-', 'hp-', 'asus-', 'acer-', 'msi-', 'gigabyte-', 'samsung-', 'microsoft-', 'lg-'];
        foreach ($brandPrefixes as $bp) {
            if (strpos($normSlug, $bp) === 0 && strlen($normSlug) > strlen($bp)) {
                $normSlug = substr($normSlug, strlen($bp));
                break;
            }
        }
        $tokens = array_values(array_filter(explode('-', $normSlug), function ($tk) {
            return $tk !== '' && $tk !== 'series';
        }));
        if (empty($tokens)) {
            return false;
        }
        // Bắt buộc MỌI token định danh con (model, năm, chip, inch...) phải xuất hiện nguyên từ trong tiêu đề / slug / config
        foreach ($tokens as $tk) {
            // Cho phép model chữ+số như "t480" khớp "t480s", "t14" khớp "t14s"
            if (preg_match('/^[a-z]\d{2,3}$/', $tk)) {
                if (!preg_match('/\b' . preg_quote($tk, '/') . '[a-z]?\b/', $haystack)) {
                    return false;
                }
            } elseif (!preg_match('/\b' . preg_quote($tk, '/') . '\b/', $haystack)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Phân khúc laptop tổng quát (ROOT #78 dong-may: Gaming, Workstation, Business, Small, Premium, 2-in-1, Home & Personal, Đồ họa).
     */
    protected function matchesSegmentNode(array $node, array $profile)
    {
        $sv = $node['slug_value'];
        $ser = ' ' . implode(' ', $profile['series_tokens']) . ' ';
        $title = $profile['title_ascii'];

        $isGaming = (bool) preg_match('/\b(rog|tuf|legion|loq|nitro|predator|alienware|victus|omen|katana|cyborg|sword|stealth|raider|titan|vector|aorus|g15|g16|g5|g6|gaming)\b/', $title . $ser);
        $isWorkstation = $profile['is_workstation_gpu'] || (bool) preg_match('/\b(precision|zbook|thinkpad\s*p\d+|studio|proart|workstation|ws\d*)\b/', $title . $ser);
        $isBusiness = (bool) preg_match('/\b(thinkpad|thinkbook|latitude|vostro|elitebook|probook|expertbook|travelmate|tecra|portege|dynabook|asuspro|prestige|summit|modern|v14|v15|dell\s*pro)\b/', $title . $ser);
        $isPremium = (bool) preg_match('/\b(xps|spectre|envy|zenbook|omnibook|x1\s*(?:carbon|nano|yoga|extreme)|surface|gram|macbook\s*pro|aero|aorus)\b/', $title . $ser) || $profile['min_eff_price'] >= 28000000;
        $is2in1 = !empty($profile['features']['xoay-gap-360']) || (bool) preg_match('/\b(2-in-1|2 in 1|x360|flip|yoga|spin|surface pro|surface book|convertible)\b/', $title . $ser);
        $isSmall = ($profile['max_screen_inch'] > 0 && $profile['max_screen_inch'] <= 14.2) || ($profile['weight_kg'] !== null && $profile['weight_kg'] <= 1.45) || !empty($profile['features']['mong-nhe']);
        $isCreator = $isWorkstation || $profile['has_discrete_gpu'] || (bool) preg_match('/\b(proart|creator|aero|xps|macbook-pro|zbook|precision)\b/', $title . $ser);

        if ($sv === 'gaming') return $isGaming;
        if ($sv === 'workstation') return $isWorkstation;
        if ($sv === 'business') return $isBusiness;
        if ($sv === 'premium') return $isPremium;
        if ($sv === 'laptop-2-in-1') return $is2in1;
        if ($sv === 'small') return $isSmall && !$isGaming;
        if ($sv === 'home-personal') return !$isWorkstation && !$isGaming;
        if (strpos($sv, 'laptop-do-hoa') !== false) return $isCreator && ($profile['max_ram_gb'] === 0 || $profile['max_ram_gb'] >= 16);

        return false;
    }

    protected function matchesConditionNode(array $node, array $profile, array $existingCondIds = [])
    {
        $sv = $node['slug_value'];
        $va = $node['value_ascii'];

        if (strpos($sv, 'laptop-cu') !== false || preg_match('/\b(laptop cu|cu re hon)\b/', $va)) {
            return $profile['is_used'];
        }
        if ($sv === 'laptop-moi-chinh-hang' || strpos($va, 'chinh hang') !== false) {
            if (!$profile['is_new'] || $profile['is_used']) {
                return false;
            }
            if ($profile['is_official']) {
                return true;
            }
            if ($profile['is_imported']) {
                return false;
            }
            // Không ghi rõ chính hãng/nhập khẩu: giữ nếu đang chọn, hoặc mặc định chính hãng nếu chưa có nhãn con nào
            return isset($existingCondIds[$node['id']]) || empty($existingCondIds);
        }
        if ($sv === 'laptop-moi-nhap-khau' || strpos($va, 'nhap khau') !== false) {
            if (!$profile['is_new'] || $profile['is_used']) {
                return false;
            }
            if ($profile['is_imported']) {
                return true;
            }
            if ($profile['is_official']) {
                return false;
            }
            return isset($existingCondIds[$node['id']]);
        }
        if ($sv === 'laptop-moi' || $sv === 'moi') {
            return $profile['is_new'] && !$profile['is_used'];
        }
        return false;
    }

    protected function matchesCpuNode(array $node, array $profile)
    {
        $sv = $node['slug_value'];
        $va = $node['value_ascii'];
        $tokens = $profile['cpus'];

        // Khớp chính xác theo thế hệ / tier CPU
        foreach ($tokens as $tok) {
            if ($sv === $tok || $sv === 'intel-' . $tok || $sv === 'amd-' . $tok) {
                return true;
            }
        }

        if (preg_match('/core[\s-]*ultra[\s-]*(5|7|9)/', $sv . ' ' . $va, $m)) {
            return in_array('core-ultra-' . $m[1], $tokens, true);
        }
        if (preg_match('/core[\s-]*ultra/', $sv . ' ' . $va)) {
            return in_array('core-ultra', $tokens, true);
        }
        if (preg_match('/\bcore[\s-]*(i[3579])\b/', $sv . ' ' . $va, $m)) {
            return in_array('core-' . strtolower($m[1]), $tokens, true);
        }
        if (preg_match('/\bcore[\s-]*(3|5|7|9)\b/', $sv . ' ' . $va, $m) && strpos($va, 'ultra') === false && strpos($sv, 'ultra') === false) {
            return in_array('core-' . $m[1], $tokens, true);
        }
        if (preg_match('/ryzen[\s-]*ai[\s-]*(3|5|7|9)/', $sv . ' ' . $va, $m)) {
            return in_array('ryzen-ai-' . $m[1], $tokens, true);
        }
        if (preg_match('/ryzen[\s-]*ai/', $sv . ' ' . $va)) {
            return in_array('ryzen-ai', $tokens, true);
        }
        if (preg_match('/ryzen[\s-]*(3|5|7|9)/', $sv . ' ' . $va, $m)) {
            return in_array('ryzen-' . $m[1], $tokens, true);
        }
        if (preg_match('/\bapple[\s-]*(m[1-5])\b|\b(m[1-5])\b/', $sv . ' ' . $va, $m)) {
            $mTok = !empty($m[1]) ? $m[1] : $m[2];
            return in_array($mTok, $tokens, true);
        }
        if (strpos($sv . ' ' . $va, 'xeon') !== false) {
            return in_array('xeon', $tokens, true);
        }
        if (preg_match('/celeron|pentium/', $sv . ' ' . $va)) {
            return in_array('celeron-pentium', $tokens, true);
        }
        return false;
    }

    protected function matchesRamNode(array $node, array $profile)
    {
        $sv = $node['slug_value'];
        $va = $node['value_ascii'];

        if (preg_match('/\b(4|6|8|12|16|20|24|32|36|48|64|96|128)\s*-?\s*gb\b/', $sv . ' ' . $va, $m)) {
            $targetGb = (int) $m[1];
            if (strpos($va, 'tro len') !== false || strpos($sv, 'tro-len') !== false || strpos($va, '>=') !== false) {
                return $profile['max_ram_gb'] >= $targetGb;
            }
            if (strpos($va, 'duoi') !== false || strpos($sv, 'duoi-') !== false) {
                return $profile['max_ram_gb'] > 0 && $profile['max_ram_gb'] <= $targetGb;
            }
            return in_array($targetGb, $profile['ram_gbs'], true);
        }

        foreach ($profile['ram_types'] as $rt) {
            if (strpos($sv, $rt) !== false || strpos($va, $rt) !== false) {
                return true;
            }
        }
        return false;
    }

    protected function matchesStorageNode(array $node, array $profile)
    {
        $sv = $node['slug_value'];
        $va = $node['value_ascii'];

        $pool = $profile['ssd_gbs'];
        if (strpos($sv, 'hdd') === 0 || strpos($va, 'hdd') === 0) {
            $pool = $profile['hdd_gbs'];
        } elseif (strpos($sv, 'emmc') === 0 || strpos($va, 'emmc') === 0) {
            $pool = $profile['emmc_gbs'];
        }

        if (preg_match('/\b([12468])\s*-?\s*tb\b/', $sv . ' ' . $va, $m)) {
            $targetGb = ((int) $m[1]) * 1024;
            if (strpos($va, 'tro len') !== false || strpos($sv, 'tro-len') !== false) {
                return $profile['max_ssd_gb'] >= $targetGb;
            }
            return in_array($targetGb, $pool, true);
        }
        if (preg_match('/\b(64|120|128|240|256|500|512)\s*-?\s*gb\b/', $sv . ' ' . $va, $m)) {
            $targetGb = (int) $m[1];
            if (strpos($va, 'tro len') !== false || strpos($sv, 'tro-len') !== false) {
                return $profile['max_ssd_gb'] >= $targetGb;
            }
            return in_array($targetGb, $pool, true);
        }
        if (strpos($sv, 'nvme') !== false) {
            return $profile['has_nvme'];
        }
        return false;
    }

    protected function matchesGpuNode(array $node, array $profile)
    {
        $sv = $node['slug_value'];
        $va = $node['value_ascii'];
        $gpus = $profile['gpus'];

        if (strpos($sv, 'onboard') !== false || strpos($sv, 'tich-hop') !== false || strpos($va, 'tich hop') !== false || strpos($va, 'onboard') !== false) {
            return !empty($profile['has_onboard_gpu']);
        }
        if (strpos($sv, 'card-roi') !== false || $sv === 'vga-roi' || strpos($va, 'card roi') !== false) {
            return $profile['has_discrete_gpu'];
        }
        if (preg_match('/(rtx|gtx)[\s-]*([2345]?\d{3})/', $sv . ' ' . $va, $m)) {
            return in_array(strtolower($m[1]) . '-' . $m[2], $gpus, true);
        }
        if (strpos($sv, 'intel-arc') !== false || strpos($va, 'intel arc') !== false) {
            return in_array('intel-arc', $gpus, true);
        }
        if (strpos($sv, 'iris-xe') !== false || strpos($va, 'iris xe') !== false) {
            return in_array('iris-xe', $gpus, true);
        }
        if (strpos($sv, 'quadro') !== false || strpos($va, 'quadro') !== false) {
            return in_array('quadro', $gpus, true);
        }
        if (strpos($sv, 'nvidia') !== false && strpos($sv, 'rtx') === false && strpos($sv, 'gtx') === false) {
            return in_array('nvidia', $gpus, true);
        }
        if (strpos($sv, 'rtx') !== false) {
            return in_array('nvidia-rtx', $gpus, true);
        }
        if (strpos($sv, 'gtx') !== false) {
            return in_array('nvidia-gtx', $gpus, true);
        }
        if (strpos($sv, 'radeon') !== false || strpos($sv, 'amd') !== false) {
            return in_array('amd-radeon-rx', $gpus, true);
        }
        return false;
    }

    protected function matchesScreenSizeNode(array $node, array $profile)
    {
        $sv = $node['slug_value'];
        $va = $node['value_ascii'];

        // Nhánh đặc biệt của DB: "116-inches" cho 11.6 inch
        if ($sv === '116-inches' || strpos($va, '11.6') !== false) {
            foreach ($profile['screen_inches'] as $in) {
                if ($in >= 11.4 && $in <= 11.9) {
                    return true;
                }
            }
            return false;
        }

        // Khoảng inch (vd "13 - 14 inch", "tren-17-inches", "duoi-14-inch")
        if (preg_match('/(\d{2}(?:\.\d)?)\s*[-–]\s*(\d{2}(?:\.\d)?)\s*inch/', $va, $m)) {
            $min = (float) $m[1];
            $max = (float) $m[2];
            foreach ($profile['screen_inches'] as $in) {
                if ($in >= $min - 0.15 && $in <= $max + 0.15) {
                    return true;
                }
            }
            return false;
        }
        if (preg_match('/(?:tren|tu)\s*[- ]*(\d{2}(?:\.\d)?)\s*[- ]*inch/', $sv . ' ' . $va, $m) && (strpos($sv, 'tro-len') !== false || strpos($sv, 'tren') !== false)) {
            $min = (float) $m[1];
            foreach ($profile['screen_inches'] as $in) {
                if ($in >= $min - 0.1) {
                    return true;
                }
            }
            return false;
        }
        if (preg_match('/duoi[\s-]*(\d{2}(?:\.\d)?)\s*[- ]*inch/', $sv . ' ' . $va, $m)) {
            $max = (float) $m[1];
            foreach ($profile['screen_inches'] as $in) {
                if ($in < $max) {
                    return true;
                }
            }
            return false;
        }
        if (preg_match('/(\d{2}(?:[.,]\d)?)/', $va, $m)) {
            $target = (float) str_replace(',', '.', $m[1]);
            $isIntTarget = abs($target - floor($target)) < 0.01;
            foreach ($profile['screen_inches'] as $in) {
                if ($isIntTarget) {
                    // Phân loại theo nhóm đầu số nguyên: 13.3/13.4 -> 13-inches, 15.6 -> 15-inches, 16.0/16.1 -> 16-inches
                    if (floor($in + 0.05) == (int) $target) {
                        return true;
                    }
                } elseif (abs($in - $target) <= 0.15) {
                    return true;
                }
            }
        }
        return false;
    }

    protected function matchesResolutionNode(array $node, array $profile)
    {
        $sv = $node['slug_value'];
        $va = $node['value_ascii'];
        foreach ($profile['resolutions'] as $res) {
            if ($sv === $res || strpos($sv, $res) !== false || strpos($va, str_replace('-', ' ', $res)) !== false) {
                return true;
            }
        }
        return false;
    }

    protected function matchesRefreshRateNode(array $node, array $profile)
    {
        if (preg_match('/(\d{2,3})\s*hz/', $node['slug_value'] . ' ' . $node['value_ascii'], $m)) {
            $target = (int) $m[1];
            if (strpos($node['slug_value'], 'tro-len') !== false || strpos($node['value_ascii'], 'tro len') !== false) {
                return $profile['max_refresh_hz'] >= $target;
            }
            return in_array($target, $profile['refresh_hz'], true);
        }
        return false;
    }

    protected function matchesPanelNode(array $node, array $profile)
    {
        foreach ($profile['panels'] as $panel) {
            if (strpos($node['slug_value'], $panel) !== false || strpos($node['value_ascii'], str_replace('-', ' ', $panel)) !== false) {
                return true;
            }
        }
        return false;
    }

    protected function matchesFeatureNode(array $node, array $profile)
    {
        $sv = $node['slug_value'];
        $va = $node['value_ascii'];
        $feats = $profile['features'];
        $cpus = $profile['cpus'];

        if ((strpos($sv, 'cam-ung') !== false || strpos($va, 'cam ung') !== false) && !empty($feats['cam-ung'])) {
            return true;
        }
        if ((strpos($sv, '360') !== false || strpos($sv, '2-in-1') !== false || strpos($va, 'xoay gap') !== false) && !empty($feats['xoay-gap-360'])) {
            return true;
        }
        if ((strpos($sv, 'mong-nhe') !== false || strpos($va, 'mong nhe') !== false) && !empty($feats['mong-nhe'])) {
            return true;
        }
        if ((strpos($sv, 'den-ban-phim') !== false || strpos($va, 'den ban phim') !== false || strpos($sv, 'backlit') !== false) && !empty($feats['den-ban-phim'])) {
            return true;
        }
        if ((strpos($sv, 'van-tay') !== false || strpos($va, 'van tay') !== false) && !empty($feats['van-tay'])) {
            return true;
        }
        if ((strpos($sv, 'khuon-mat') !== false || strpos($sv, 'face') !== false) && !empty($feats['nhan-dien-khuon-mat'])) {
            return true;
        }
        if (strpos($sv, 'evo') !== false && !empty($feats['intel-evo'])) {
            return true;
        }
        if ((strpos($sv, 'kim-loai') !== false || strpos($va, 'kim loai') !== false) && !empty($feats['vo-kim-loai'])) {
            return true;
        }
        if (strpos($sv, 'tam-nen-ips') !== false && !empty($feats['ips'])) {
            return true;
        }
        if (strpos($sv, 'man-hinh-oled') !== false && !empty($feats['oled'])) {
            return true;
        }
        if (strpos($sv, 'windows-10') !== false && !empty($feats['windows-10'])) {
            return true;
        }
        if (strpos($sv, 'fedora') !== false && !empty($feats['fedora'])) {
            return true;
        }
        if (strpos($sv, 'optane') !== false && !empty($feats['optane'])) {
            return true;
        }
        if (preg_match('/cpu-intel-(1[0-4])th/', $sv, $mGen)) {
            $gen = (int) $mGen[1];
            return in_array('intel-gen-' . $gen, $cpus, true);
        }
        if ($sv === 'cpu-intel-core-ultra' && in_array('core-ultra', $cpus, true)) {
            return true;
        }
        if ($sv === 'cpu-apple-m4' && in_array('m4', $cpus, true)) {
            return true;
        }
        if (($sv === 'ai' || strpos($sv, 'laptop-ai') !== false || strpos($va, 'tri tue nhan tao') !== false) && !empty($feats['ai'])) {
            return true;
        }
        return false;
    }

    /**
     * Khớp an toàn cho các loại danh mục ngoài Laptop (Sạc, Pin, Màn hình, PC đồng bộ, Máy in, WiFi, Linh kiện, Phụ kiện...).
     */
    protected function matchesDeviceSubtypeNode(array $node, array $profile)
    {
        $sv = $node['slug_value'];
        $va = $node['value_ascii'];
        $haystack = $profile['title_ascii'] . ' ' . $profile['cat_text'];

        if ($sv === '' || strlen($va) < 2) {
            return false;
        }

        // Khớp tên danh mục hoặc tên giá trị rõ ràng trong tiêu đề hoặc category của sản phẩm
        if (preg_match('/\b' . preg_quote($va, '/') . '\b/', $haystack)) {
            return true;
        }

        // Riêng cho Linh kiện Laptop (Sạc Asus, Sạc Dell, Pin HP, Màn hình Lenovo...): tách tiền tố + hãng
        if ($profile['type'] === 'linh-kien-laptop' && $profile['brand'] !== '') {
            if (preg_match('/^(sac|pin|man-hinh|ban-phim)-(?:laptop-)?(.+)$/', $sv, $m)) {
                $prefix = $m[1];
                $suffixBrand = $this->detectCanonicalBrand($m[2]);
                $prefixRegex = [
                    'sac'      => '/\b(sac|adapter)\b/',
                    'pin'      => '/\b(pin|battery)\b/',
                    'man-hinh' => '/\bman hinh\b/',
                    'ban-phim' => '/\bban phim\b/',
                ];
                if ($suffixBrand !== '' && $suffixBrand === $profile['brand'] && isset($prefixRegex[$prefix]) && preg_match($prefixRegex[$prefix], $haystack)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Phân tích khoảng giá từ slug/label (vd duoi-10-trieu, tu-10-15-trieu, 15-20-trieu, tren-30-trieu, tu-500-1-trieu).
     */
    protected function parsePriceBracket($slug, $labelAscii)
    {
        $mul = function ($unit) {
            return ($unit === 'trieu' || $unit === 'tr') ? 1000000.0 : 1000.0;
        };

        $text = $slug !== '' ? $slug : str_replace(' ', '-', $labelAscii);
        if (preg_match('/^duoi-(\d+(?:-\d+)?)-?(trieu|tr|nghin|k)(?:$|-)/', $text, $m)) {
            $num = (float) str_replace('-', '.', $m[1]);
            return ['min' => 0.0, 'max' => $num * $mul($m[2]) - 1];
        }
        if (preg_match('/^(?:tu-)?(\d+)(k|nghin|tr|trieu)?-(?:den-)?(\d+)-?(trieu|tr|nghin|k)(?:$|-)/', $text, $m)) {
            $minNum = (float) $m[1];
            $minUnit = !empty($m[2]) ? $m[2] : '';
            $maxNum = (float) $m[3];
            $maxUnit = $m[4];

            if ($minUnit === '') {
                $minUnit = (($maxUnit === 'trieu' || $maxUnit === 'tr') && $minNum > $maxNum) ? 'nghin' : $maxUnit;
            }
            return [
                'min' => $minNum * $mul($minUnit),
                'max' => $maxNum * $mul($maxUnit),
            ];
        }
        if (preg_match('/^tren-(\d+(?:-\d+)?)-?(trieu|tr|nghin|k)(?:$|-)/', $text, $m)) {
            $num = (float) str_replace('-', '.', $m[1]);
            return ['min' => $num * $mul($m[2]) + 1, 'max' => 9999999999.0];
        }
        return null;
    }

    /**
     * Bổ sung các tùy chọn thông minh còn thiếu dưới các nhóm cha đã tồn tại trong `parameters`
     * (chỉ tạo option nếu thật sự có sản phẩm khớp trên DB, giữ cây filter tinh gọn).
     */
    protected function ensureMissingSmartParameters($typeOpt, $dryRun, $logger)
    {
        $created = 0;
        $targetTypes = ($typeOpt !== '' && $typeOpt !== 'all') ? [$typeOpt] : ['laptop', 'may-ban'];
        $hasSlugName = Schema::hasColumn('parameters', 'slug_name');
        $hasSlugValue = Schema::hasColumn('parameters', 'slug_value');

        if (!$hasSlugName || !$hasSlugValue) {
            return 0;
        }

        // Các option hiện đại nên có dưới nhóm cha tương ứng nếu chưa từng tồn tại
        $recommendedCatalog = [
            'laptop' => [
                'nhu-cau' => [
                    ['slug' => 'sinh-vien',        'value' => 'Sinh viên',          'check' => 'needs'],
                    ['slug' => 'content-writer',   'value' => 'Content writer',     'check' => 'needs'],
                    ['slug' => 'laptop-ai',        'value' => 'Laptop AI',          'check' => 'needs'],
                    ['slug' => 'may-ao',           'value' => 'Máy ảo',             'check' => 'needs'],
                    ['slug' => 'van-phong',        'value' => 'Văn phòng',          'check' => 'needs'],
                    ['slug' => 'do-hoa-thiet-ke',  'value' => 'Đồ họa - kỹ thuật',  'check' => 'needs'],
                    ['slug' => 'doanh-nghiep',     'value' => 'Doanh nghiệp',       'check' => 'needs'],
                    ['slug' => 'laptop-choi-game', 'value' => 'Laptop Gaming',      'check' => 'needs'],
                ],
                'cpu' => [
                    ['slug' => 'intel-core-ultra', 'value' => 'Intel Core Ultra', 'token' => 'intel-core-ultra'],
                    ['slug' => 'core-5',           'value' => 'Intel Core 5',     'token' => 'core-5'],
                    ['slug' => 'core-7',           'value' => 'Intel Core 7',     'token' => 'core-7'],
                    ['slug' => 'amd-ryzen-ai',     'value' => 'AMD Ryzen AI',     'token' => 'amd-ryzen-ai'],
                ],
                'ram' => [
                    ['slug' => '24gb', 'value' => '24GB', 'gb' => 24],
                    ['slug' => '48gb', 'value' => '48GB', 'gb' => 48],
                ],
                'card-do-hoa' => [
                    ['slug' => 'intel-arc', 'value' => 'Intel Arc Graphics', 'gpu' => 'intel-arc'],
                    ['slug' => 'rtx-4050',  'value' => 'RTX 4050',           'gpu' => 'rtx-4050'],
                    ['slug' => 'rtx-4060',  'value' => 'RTX 4060',           'gpu' => 'rtx-4060'],
                    ['slug' => 'rtx-4070',  'value' => 'RTX 4070',           'gpu' => 'rtx-4070'],
                    ['slug' => 'rtx-5050',  'value' => 'RTX 5050',           'gpu' => 'rtx-5050'],
                    ['slug' => 'rtx-5060',  'value' => 'RTX 5060',           'gpu' => 'rtx-5060'],
                ],
            ],
        ];

        $nowStr = date('Y-m-d H:i:s');
        $hasTimestamps = Schema::hasColumn('parameters', 'created_at');

        foreach ($targetTypes as $t) {
            if (empty($recommendedCatalog[$t])) {
                continue;
            }
            $roots = DB::table('parameters')
                ->where('type', $t)
                ->where('parent_id', 0)
                ->get(['id', 'name', 'slug_name']);

            $rootBySlug = [];
            foreach ($roots as $r) {
                $rootBySlug[strtolower(trim((string) $r->slug_name))] = $r;
            }

            $existingSlugs = DB::table('parameters')
                ->where('type', $t)
                ->pluck('slug_value')
                ->map(function ($s) {
                    return strtolower(trim((string) $s));
                })
                ->all();
            $existingSet = array_flip(array_filter($existingSlugs));

            // Lấy nhanh mẫu text sản phẩm active để kiểm tra option có ít nhất 1 SP thật trên DB mới tạo
            $prodTextPool = null;
            foreach ($recommendedCatalog[$t] as $groupSlug => $candidates) {
                if (!isset($rootBySlug[$groupSlug])) {
                    continue;
                }
                $parentRow = $rootBySlug[$groupSlug];
                $maxPos = (int) DB::table('parameters')->where('parent_id', $parentRow->id)->max('position');

                foreach ($candidates as $cand) {
                    $cSlug = $cand['slug'];
                    // Tránh trùng hoặc tương đồng (vd laptop-gaming vs laptop-choi-game)
                    if (isset($existingSet[$cSlug])) {
                        continue;
                    }
                    if ($cSlug === 'laptop-choi-game' && isset($existingSet['laptop-gaming'])) {
                        continue;
                    }
                    if ($cSlug === 'do-hoa-thiet-ke' && isset($existingSet['do-hoa-ky-thuat'])) {
                        continue;
                    }

                    // Kiểm tra trước trên pool xem thật sự có sản phẩm khớp hay không (không tạo option rỗng)
                    if (isset($cand['token']) || isset($cand['gb']) || isset($cand['gpu'])) {
                        if ($prodTextPool === null) {
                            $prodTextPool = $this->loadQuickProductSpecSampleText($t);
                        }
                        if (!$this->specPoolContainsCandidate($prodTextPool, $cand)) {
                            continue;
                        }
                    }

                    $maxPos++;
                    if (!$dryRun) {
                        $ins = [
                            'parent_id'  => (int) $parentRow->id,
                            'type'       => $t,
                            'name'       => (string) $parentRow->name,
                            'slug_name'  => (string) $parentRow->slug_name,
                            'value'      => (string) $cand['value'],
                            'slug_value' => $cSlug,
                            'display'    => 1,
                            'position'   => $maxPos,
                        ];
                        if ($hasTimestamps) {
                            $ins['created_at'] = $nowStr;
                            $ins['updated_at'] = $nowStr;
                        }
                        DB::table('parameters')->insert($ins);
                    }
                    $existingSet[$cSlug] = true;
                    $created++;
                    $this->emitLog($logger, 'info', sprintf(
                        '%sTạo option bộ lọc thiếu [%s/%s]: "%s" (%s)',
                        $dryRun ? '[DRY-RUN] ' : '',
                        $t,
                        $groupSlug,
                        $cand['value'],
                        $cSlug
                    ));
                }
            }
        }

        return $created;
    }

    protected function loadQuickProductSpecSampleText($type)
    {
        $rows = DB::table('products as p')
            ->leftJoin('colors as cl', 'cl.product_id', '=', 'p.id')
            ->leftJoin('configs as cf', 'cf.color_id', '=', 'cl.id')
            ->where('p.type', $type)
            ->where('p.active', 1)
            ->limit(2500)
            ->get(['p.name as pname', 'cf.name as cname']);

        $buf = [];
        foreach ($rows as $r) {
            $buf[] = $this->asciiLower(($r->pname ?? '') . ' ' . ($r->cname ?? ''));
        }
        return implode("\n", $buf);
    }

    protected function specPoolContainsCandidate($poolText, array $cand)
    {
        if (isset($cand['token'])) {
            $kw = str_replace(['intel-', 'amd-', '-'], ['', '', ' '], $cand['token']);
            return strpos($poolText, $kw) !== false;
        }
        if (isset($cand['gb'])) {
            return (bool) preg_match('/\b' . (int) $cand['gb'] . '\s*gb\b/', $poolText);
        }
        if (isset($cand['gpu'])) {
            $kw = str_replace('-', ' ', $cand['gpu']);
            return strpos($poolText, $kw) !== false;
        }
        return true;
    }

    /**
     * Xoá hàng loạt parameter_product mồ côi theo từng lô nhỏ để tránh lock bảng trên Big Data.
     */
    protected function pruneOrphanRows($hasPpId, $dryRun, $chunkSize, $logger)
    {
        $removed = 0;

        if ($dryRun) {
            $cntProd = DB::table('parameter_product as pp')
                ->whereNotExists(function ($q) {
                    $q->select(DB::raw(1))->from('products as p')->whereColumn('p.id', 'pp.product_id');
                })->count();
            $cntParam = DB::table('parameter_product as pp')
                ->whereNotExists(function ($q) {
                    $q->select(DB::raw(1))->from('parameters as pr')->whereColumn('pr.id', 'pp.parameter_id');
                })->count();
            return (int) ($cntProd + $cntParam);
        }

        if ($hasPpId) {
            while (true) {
                $ids = DB::table('parameter_product as pp')
                    ->where(function ($q) {
                        $q->whereNotExists(function ($s) {
                            $s->select(DB::raw(1))->from('products as p')->whereColumn('p.id', 'pp.product_id');
                        })->orWhereNotExists(function ($s) {
                            $s->select(DB::raw(1))->from('parameters as pr')->whereColumn('pr.id', 'pp.parameter_id');
                        });
                    })
                    ->limit($chunkSize)
                    ->pluck('pp.id')
                    ->all();
                if (empty($ids)) {
                    break;
                }
                $deleted = DB::table('parameter_product')->whereIn('id', $ids)->delete();
                $removed += (int) $deleted;
            }
        } else {
            $removed += (int) DB::table('parameter_product as pp')
                ->whereNotExists(function ($s) {
                    $s->select(DB::raw(1))->from('products as p')->whereColumn('p.id', 'pp.product_id');
                })->delete();
            $removed += (int) DB::table('parameter_product as pp')
                ->whereNotExists(function ($s) {
                    $s->select(DB::raw(1))->from('parameters as pr')->whereColumn('pr.id', 'pp.parameter_id');
                })->delete();
        }

        if ($removed > 0) {
            $this->emitLog($logger, 'info', "Đã dọn {$removed} bản ghi parameter_product mồ côi.");
        }
        return $removed;
    }

    protected function fetchChunkCategories(array $productIds)
    {
        if (empty($productIds) || !Schema::hasTable('category_product')) {
            return [];
        }
        $rows = DB::table('category_product as cp')
            ->join('categories as c', 'c.id', '=', 'cp.category_id')
            ->whereIn('cp.product_id', $productIds)
            ->select(['cp.product_id', 'c.id', 'c.name', 'c.slug', 'c.type'])
            ->get();

        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r->product_id][] = [
                'id'   => (int) $r->id,
                'name' => (string) $r->name,
                'slug' => (string) $r->slug,
                'type' => (string) $r->type,
            ];
        }
        return $out;
    }

    protected function fetchChunkConfigs(array $productIds)
    {
        if (empty($productIds)) {
            return [];
        }
        $rows = DB::table('colors as cl')
            ->join('configs as cf', 'cf.color_id', '=', 'cl.id')
            ->whereIn('cl.product_id', $productIds)
            ->select([
                'cl.product_id',
                'cl.active as color_active',
                'cf.active as config_active',
                'cf.name',
                'cf.price',
                'cf.price_promotion',
                'cf.price_hssv',
                'cf.sl_inventory',
                'cf.short_param',
                'cf.long_param',
                'cf.beauty_param',
                'cf.noibat_param',
            ])
            ->get();

        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r->product_id][] = (array) $r;
        }
        return $out;
    }

    protected function fetchChunkParameterProduct(array $productIds, $hasPpId)
    {
        if (empty($productIds)) {
            return [];
        }
        $cols = $hasPpId ? ['id', 'product_id', 'parameter_id'] : ['product_id', 'parameter_id'];
        $q = DB::table('parameter_product')->whereIn('product_id', $productIds)->select($cols);
        if ($hasPpId) {
            $q->orderBy('id', 'asc');
        }
        $rows = $q->get();

        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r->product_id][] = [
                'id'           => $hasPpId ? (int) $r->id : 0,
                'parameter_id' => (int) $r->parameter_id,
            ];
        }
        return $out;
    }

    protected function applyChunkMutations(array $deleteRowIds, array $deletePairs, array $insertRows)
    {
        $this->withReconnect(function () use ($deleteRowIds, $deletePairs, $insertRows) {
            DB::beginTransaction();
            try {
                if (!empty($deleteRowIds)) {
                    foreach (array_chunk(array_values(array_unique($deleteRowIds)), 500) as $idBatch) {
                        DB::table('parameter_product')->whereIn('id', $idBatch)->delete();
                    }
                }
                if (!empty($deletePairs)) {
                    foreach ($deletePairs as $pair) {
                        DB::table('parameter_product')
                            ->where('product_id', $pair['product_id'])
                            ->where('parameter_id', $pair['parameter_id'])
                            ->delete();
                    }
                }
                if (!empty($insertRows)) {
                    foreach (array_chunk($insertRows, 500) as $insBatch) {
                        DB::table('parameter_product')->insertOrIgnore($insBatch);
                    }
                }
                DB::commit();
            } catch (\Throwable $e) {
                DB::rollBack();
                throw $e;
            }
        });
    }

    protected function getCompatibleParamTypes($productType)
    {
        if ($productType === 'laptop-cu') {
            return ['laptop', 'laptop-cu'];
        }
        if ($productType === 'may-ban') {
            return ['may-ban', 'may-ban-app'];
        }
        if ($productType === 'hang-thanh-ly' || in_array($productType, ['ram-laptop', 'ram-desktop', 'ssd'], true)) {
            return [$productType, 'hang-thanh-ly', 'linh-kien-pc', 'linh-kien-laptop', 'phu-kien'];
        }
        return [$productType];
    }

    protected function flushAllFilterCaches()
    {
        try {
            ListingFilterService::flushCatalogCache();
        } catch (\Throwable $e) {
            // Không chặn quy trình chính nếu cache helper không phản hồi
        }
        $keys = [
            'param_laptop_tree_vi',
            'param_laptop_tree_en',
            'count_laptop_moi_v1',
            'count_all_laptop_search_v1',
            'home_page_sections_v4_vi',
            'home_page_sections_v4_en',
            'mob_drawer_panes_v3_vi',
            'mob_drawer_panes_v3_en',
            'mobile_cat_sample_thumbs_v1',
        ];
        foreach ($keys as $k) {
            Cache::forget($k);
        }
    }

    protected function formatSampleDiff($product, array $diff, array $catalog)
    {
        $fmt = function (array $ids) use ($catalog) {
            $labels = [];
            foreach ($ids as $id) {
                if (isset($catalog['nodes'][$id])) {
                    $n = $catalog['nodes'][$id];
                    $labels[] = ($n['slug_name'] ? $n['slug_name'] . ':' : '') . ($n['slug_value'] ?: $n['value']) . '#' . $id;
                } else {
                    $labels[] = 'orphan#' . $id;
                }
            }
            return $labels;
        };

        return [
            'product_id'   => (int) $product->id,
            'product_name' => Str::limit(trim((string) $product->name), 65, '...'),
            'type'         => (string) $product->type,
            'added'        => $fmt($diff['add_ids']),
            'removed'      => $fmt($diff['remove_ids']),
            'dups_removed' => count($diff['duplicate_row_ids']),
        ];
    }

    protected function parseIdList($raw)
    {
        if (is_array($raw)) {
            $arr = $raw;
        } else {
            $arr = preg_split('/[\s,;]+/', (string) $raw);
        }
        $ids = [];
        foreach ($arr as $v) {
            $num = (int) trim((string) $v);
            if ($num > 0) {
                $ids[$num] = $num;
            }
        }
        return array_values($ids);
    }

    /**
     * Bỏ dấu tiếng Việt siêu nhanh cho Big Data loop (nhanh hơn Str::ascii nhiều lần khi chạy hàng trăm nghìn dòng).
     */
    protected function asciiLower($str)
    {
        static $viMap = [
            'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
            'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
            'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
            'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
            'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
            'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y','đ'=>'d',
            'À'=>'a','Á'=>'a','Ạ'=>'a','Ả'=>'a','Ã'=>'a','Â'=>'a','Ầ'=>'a','Ấ'=>'a','Ậ'=>'a','Ẩ'=>'a','Ẫ'=>'a','Ă'=>'a','Ằ'=>'a','Ắ'=>'a','Ặ'=>'a','Ẳ'=>'a','Ẵ'=>'a',
            'È'=>'e','É'=>'e','Ẹ'=>'e','Ẻ'=>'e','Ẽ'=>'e','Ê'=>'e','Ề'=>'e','Ế'=>'e','Ệ'=>'e','Ể'=>'e','Ễ'=>'e',
            'Ì'=>'i','Í'=>'i','Ị'=>'i','Ỉ'=>'i','Ĩ'=>'i',
            'Ò'=>'o','Ó'=>'o','Ọ'=>'o','Ỏ'=>'o','Õ'=>'o','Ô'=>'o','Ồ'=>'o','Ố'=>'o','Ộ'=>'o','Ổ'=>'o','Ỗ'=>'o','Ơ'=>'o','Ờ'=>'o','Ớ'=>'o','Ợ'=>'o','Ở'=>'o','Ỡ'=>'o',
            'Ù'=>'u','Ú'=>'u','Ụ'=>'u','Ủ'=>'u','Ũ'=>'u','Ư'=>'u','Ừ'=>'u','Ứ'=>'u','Ự'=>'u','Ử'=>'u','Ữ'=>'u',
            'Ỳ'=>'y','Ý'=>'y','Ỵ'=>'y','Ỷ'=>'y','Ỹ'=>'y','Đ'=>'d',
            '™'=>' ','®'=>' ','©'=>' ',
        ];
        $s = strtr((string) $str, $viMap);
        $s = strtolower($s);
        $s = preg_replace('/\s+/', ' ', $s);
        return trim((string) $s);
    }

    protected function withReconnect(callable $fn)
    {
        try {
            return $fn();
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            if (stripos($msg, 'gone away') !== false || stripos($msg, 'lost connection') !== false || stripos($msg, 'deadlock') !== false) {
                DB::reconnect();
                return $fn();
            }
            throw $e;
        }
    }

    protected function emitLog($logger, $level, $msg)
    {
        if (is_callable($logger)) {
            $logger($level, $msg);
        }
    }
}
