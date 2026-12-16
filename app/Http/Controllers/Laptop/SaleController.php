<?php

namespace App\Http\Controllers\Laptop;

use App\Http\Controllers\Controller;
use App\Model\Blog\Blog;
use App\Model\BranchMarket;
use Illuminate\Http\Request;
use App\Model\Category;
use App\Model\Parameter;
use App\Model\ParameterProduct;
use App\Model\Product;
use App\Model\Policy;
use App\Model\Color;
use App\Model\Config;
use App\Model\ColorConfig;
use App\Model\Banner;
use App\Model\Campaign;
use App\Model\CampaignItem;
use App\Exports\LaptopreExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Image;
use Http;
use Str;
use Illuminate\Support\Facades\Mail;

class SaleController extends Controller
{
    public function index()
    {
        $locale = function_exists('current_locale') ? current_locale() : 'vi';
        $isEn = ($locale === 'en');
        $isDefault = ($locale === 'vi');

        $bundle = Cache::remember('flash_sale_page_v4_' . $locale, 300, function () use ($isDefault) {
            $relations = [
                'color' => function ($q) {
                    $q->where('active', 1)
                        ->select('id', 'product_id', 'code', 'name', 'active')
                        ->with(['config' => function ($qc) {
                            $qc->where('active', 1)
                                ->where('price', '>', 0)
                                ->select('id', 'color_id', 'name', 'slug', 'masanpham', 'price', 'price_promotion', 'price_hssv', 'active', 'sl_inventory', 'gift_image', 'good_price');
                        }]);
                },
                'gift' => function ($q) use ($isDefault) {
                    if (!$isDefault && method_exists($q->getModel(), 'scopeWithTranslation')) {
                        $q->withTranslation();
                    }
                },
                'promotion' => function ($q) use ($isDefault) {
                    if (!$isDefault && method_exists($q->getModel(), 'scopeWithTranslation')) {
                        $q->withTranslation();
                    }
                },
            ];

            $cardCols = [
                'products.id', 'products.name', 'products.slug', 'products.type',
                'products.picture', 'products.resize_picture', 'products.active',
                'products.flash_sale', 'products.condition', 'products.event',
                'products.promo', 'products.status', 'products.point_review',
                'products.count_review', 'products.min_price',
                'products.config_public_1', 'products.config_public_2',
                'products.config_public_3', 'products.config_public_4',
                'products.config_public_5',
            ];

            // Helper: lấy danh sách sản phẩm theo nhóm, sắp xếp ưu tiên tồn kho + % giảm cao nhất
            $fetchTopDeals = function (array $types, $limit, $newLaptopOnly = false) use ($relations, $cardCols, $isDefault) {
                $q = Product::with($relations)
                    ->select($cardCols)
                    ->selectRaw('(SELECT MAX(COALESCE(cf.sl_inventory, 0)) FROM configs cf INNER JOIN colors cl ON cl.id = cf.color_id WHERE cl.product_id = products.id AND cl.active = 1 AND cf.active = 1) AS max_qty')
                    ->selectRaw('(SELECT MAX(CASE WHEN cf.price > 0 AND cf.price_promotion > 0 AND cf.price > cf.price_promotion THEN ROUND((cf.price - cf.price_promotion) * 100.0 / cf.price) ELSE 0 END) FROM configs cf INNER JOIN colors cl ON cl.id = cf.color_id WHERE cl.product_id = products.id AND cl.active = 1 AND cf.active = 1) AS disc_pct')
                    ->where('products.active', 1)
                    ->whereIn('products.type', $types)
                    ->whereHas('color', function ($cq) {
                        $cq->where('active', 1)->whereHas('config', function ($cfq) {
                            $cfq->where('active', 1)->where('price', '>', 0);
                        });
                    });

                if ($newLaptopOnly) {
                    $q->whereHas('parameter', function ($pq) {
                        $pq->where('slug_name', 'laptop')
                            ->whereIn('slug_value', ['laptop-moi', 'laptop-moi-chinh-hang', 'laptop-moi-nhap-khau']);
                    })->whereDoesntHave('parameter', function ($pq) {
                        $pq->where('slug_name', 'laptop')->where('slug_value', 'laptop-cu-re-hon-toi-70');
                    });
                }

                if (!$isDefault && method_exists(Product::class, 'scopeWithTranslation')) {
                    $q->withTranslation();
                }

                return $q->orderByRaw('CAST(products.status AS UNSIGNED) = 1 DESC')
                    ->orderByRaw('max_qty > 0 DESC')
                    ->orderBy('disc_pct', 'desc')
                    ->orderBy('products.flash_sale', 'desc')
                    ->orderBy('max_qty', 'desc')
                    ->orderBy('products.updated_at', 'desc')
                    ->limit($limit)
                    ->get();
            };

            // 1. Laptop Mới Sale Hot (30 máy = 2 lượt x 15 SP chuẩn lưới 5 cột, gắn brand_slug để lọc mượt theo hãng)
            $laptopSaleItems = $fetchTopDeals(['laptop'], 30, true);
            $lapIds = $laptopSaleItems->pluck('id')->all();
            $lapBrandMap = !empty($lapIds)
                ? DB::table('parameter_product')
                    ->join('parameters', 'parameters.id', '=', 'parameter_product.parameter_id')
                    ->whereIn('parameter_product.product_id', $lapIds)
                    ->where('parameters.slug_name', 'hang-san-xuat')
                    ->pluck('parameters.slug_value', 'parameter_product.product_id')
                    ->all()
                : [];
            $presentBrandSlugs = [];
            foreach ($laptopSaleItems as $lp) {
                $bs = strtolower(trim((string) ($lapBrandMap[$lp->id] ?? 'other')));
                $lp->fs_brand_slug = $bs;
                if ($bs !== '' && $bs !== 'other') {
                    $presentBrandSlugs[$bs] = ($presentBrandSlugs[$bs] ?? 0) + 1;
                }
            }

            // 2. PC & Màn hình Giá Hời (10 PC + 10 Màn hình xen kẽ)
            $pcDeals  = $fetchTopDeals(['may-ban'], 10, false);
            $monDeals = $fetchTopDeals(['man-hinh-may-tinh'], 10, false);
            $pcMonitorItems = collect();
            $maxPm = max($pcDeals->count(), $monDeals->count());
            for ($i = 0; $i < $maxPm; $i++) {
                if (isset($monDeals[$i])) {
                    $monDeals[$i]->fs_sub_type = 'man-hinh-may-tinh';
                    $pcMonitorItems->push($monDeals[$i]);
                }
                if (isset($pcDeals[$i])) {
                    $pcDeals[$i]->fs_sub_type = 'may-ban';
                    $pcMonitorItems->push($pcDeals[$i]);
                }
            }

            // 3. Phụ kiện & Linh kiện Giá Sốc (30 SP = 2 lượt x 15 SP chuẩn lưới 5 cột)
            $accDeals   = $fetchTopDeals(['phu-kien'], 12, false);
            $partsDeals = $fetchTopDeals(['linh-kien-pc', 'linh-kien-laptop'], 10, false);
            $offDeals   = $fetchTopDeals(['thiet-bi-van-phong'], 8, false);
            $accessoryItems = collect();
            $maxAc = max($accDeals->count(), $partsDeals->count(), $offDeals->count());
            for ($i = 0; $i < $maxAc; $i++) {
                if (isset($accDeals[$i])) {
                    $accDeals[$i]->fs_sub_type = 'phu-kien';
                    $accessoryItems->push($accDeals[$i]);
                }
                if (isset($partsDeals[$i])) {
                    $partsDeals[$i]->fs_sub_type = 'linh-kien';
                    $accessoryItems->push($partsDeals[$i]);
                }
                if (isset($offDeals[$i])) {
                    $offDeals[$i]->fs_sub_type = 'van-phong';
                    $accessoryItems->push($offDeals[$i]);
                }
            }

            // 4. Flash Sale Giờ Vàng (10 deal sốc nhất xen kẽ Laptop Mới, PC, Màn hình)
            $goldenHourDeals = collect();
            $usedGold = [];
            $goldPools = [$laptopSaleItems->take(8), $monDeals->take(5), $pcDeals->take(5)];
            for ($gi = 0; $gi < 6 && $goldenHourDeals->count() < 10; $gi++) {
                foreach ($goldPools as $gp) {
                    if ($goldenHourDeals->count() >= 10) break;
                    $cand = $gp->get($gi);
                    if ($cand && !isset($usedGold[$cand->id])) {
                        $usedGold[$cand->id] = true;
                        $goldenHourDeals->push($cand);
                    }
                }
            }

            // 5. Deal Giáng Sinh 2026 từ HomeDealsStore (lọc đủ 2 nhóm 1.000.000₫ & 5% max 500K)
            $hdCfg = \App\Support\HomeDealsStore::allRaw();
            $csCfg = $hdCfg['campaign_strip'] ?? [];
            $g1Ids = array_values(array_unique(array_map('intval', $csCfg['group1_ids'] ?? [])));
            $g2Ids = array_values(array_unique(array_map('intval', $csCfg['group2_ids'] ?? [])));
            $allXmasIds = array_values(array_unique(array_merge($g1Ids, $g2Ids)));
            $xmasDeals = collect();
            if (!empty($allXmasIds)) {
                $xq = Product::with($relations)->select($cardCols)->where('active', 1)->whereIn('id', $allXmasIds);
                if (!$isDefault && method_exists(Product::class, 'scopeWithTranslation')) {
                    $xq->withTranslation();
                }
                $xById = $xq->get()->keyBy('id');
                $g1List = [];
                foreach ($g1Ids as $pid) {
                    if (isset($xById[$pid]) && (int) ($xById[$pid]->status ?? 0) === 1) {
                        $p = clone $xById[$pid];
                        $p->xmas_group = 'g1';
                        $g1List[] = $p;
                    }
                }
                $g2List = [];
                foreach ($g2Ids as $pid) {
                    if (isset($xById[$pid]) && (int) ($xById[$pid]->status ?? 0) === 1) {
                        $p = clone $xById[$pid];
                        $p->xmas_group = 'g2';
                        $g2List[] = $p;
                    }
                }
                $maxX = max(count($g1List), count($g2List));
                for ($xi = 0; $xi < $maxX; $xi++) {
                    if (isset($g1List[$xi])) $xmasDeals->push($g1List[$xi]);
                    if (isset($g2List[$xi])) $xmasDeals->push($g2List[$xi]);
                }
            }

            // 6. Danh sách thương hiệu laptop (có logo rõ nét) & chiến dịch đang mở
            $brands = Category::where('parent_id', 7)
                ->whereNotIn('slug', ['lg', 'samsung'])
                ->orderBy('ordinarily', 'asc')
                ->get();

            $campaigns = Campaign::where('is_active', 1)->orderBy('id', 'desc')->limit(6)->get();
            $xmasPolicy = Policy::where('slug', 'dai-tiec-sale-giang-sinh-san-deal-hot-tiet-kiem-den-1000000d')->first();

            return compact(
                'goldenHourDeals',
                'laptopSaleItems',
                'presentBrandSlugs',
                'pcMonitorItems',
                'accessoryItems',
                'xmasDeals',
                'xmasPolicy',
                'brands',
                'campaigns'
            );
        });

        $bundle['flashSaleSchedule'] = \App\Support\FlashSaleSchedule::currentState($isEn);
        $bundle['isEn'] = $isEn;

        return view('laptop.sale.index', $bundle);
    }

    public function backtoschool(Request $request)
    {
        $campaign = Campaign::where('slug', 'back-to-school')->firstOrFail();
        $campId = (int) $campaign->id;

        // Subqueries...
        $activeConfigIds = CampaignItem::where('campaign_id', $campId)->where('is_active', 1)->pluck('config_id')->toArray();
        $withRelations = ['color.config', 'gift', 'promotion', 'parameter'];
        $invSubquery = '(SELECT MAX(configs.inventory) FROM configs JOIN colors ON configs.color_id = colors.id WHERE colors.product_id = products.id AND configs.active = 1) as max_inv';
        $qtySubquery = '(SELECT MAX(configs.sl_inventory) FROM configs JOIN colors ON configs.color_id = colors.id WHERE colors.product_id = products.id AND configs.active = 1) as max_qty';
        $positionSubquery = "(SELECT MIN(ci.position) FROM campaign_items ci 
            INNER JOIN configs c ON c.id = ci.config_id 
            INNER JOIN colors col ON col.id = c.color_id 
            WHERE col.product_id = products.id 
            AND ci.campaign_id = {$campId} 
            AND ci.is_active = 1) as campaign_position";

        $baseQuery = Product::with($withRelations)
            ->select('products.*')
            ->selectRaw($invSubquery)
            ->selectRaw($qtySubquery)
            ->selectRaw($positionSubquery)
            ->whereHas('color.config', function ($q) {
                $q->where('active', 1);
            })
            ->where('products.active', 1)
            ->where('products.status', 1)
            ->orderByRaw('campaign_position IS NULL, campaign_position ASC')
            ->orderBy('max_qty', 'desc')
            ->orderByRaw('products.status = 0, products.status ASC')
            ->orderBy('products.id', 'asc'); 

        // =========================================================
        // 1. AJAX ENDPOINT: XỬ LÝ TẢI NGẦM TỪNG DANH MỤC
        // =========================================================
        if ($request->has('ajax_section')) {
            $section = $request->get('ajax_section');
            $items = collect();

            if ($section == 'vanphong') {
                $items = (clone $baseQuery)->where('type', 'laptop')
                    ->whereHas('parameter', function ($q) { $q->where('slug_value', 'like', '%van-phong%'); })
                    ->whereHas('parameter', function ($q) { $q->where('slug_value', 'like', '%laptop-moi%'); })
                    ->limit(300)->get();
            } elseif ($section == 'gaming') {
                $items = (clone $baseQuery)->where('type', 'laptop')
                    ->whereHas('parameter', function ($q) { $q->where('slug_value', 'like', '%gaming%'); })
                    ->whereHas('parameter', function ($q) { $q->where('slug_value', 'like', '%laptop-moi%'); })
                    ->limit(300)->get();
            } elseif ($section == 'ai') {
                $items = (clone $baseQuery)->where('type', 'laptop')
                    ->whereHas('parameter', function ($q) {
                        $q->where(function ($sub) {
                            $sub->where('slug_value', 'like', '%laptop-ai%')
                                ->orWhere('slug_value', 'like', '%intel-core-ultra%')
                                ->orWhere('slug_value', 'like', '%amd-ryzen-ai%');
                        });
                    })
                    ->whereHas('parameter', function ($q) { $q->where('slug_value', 'like', '%laptop-moi%'); })
                    ->limit(300)->get();
            } elseif ($section == 'workstation') {
                $items = (clone $baseQuery)->where('type', 'laptop')
                    ->whereHas('parameter', function ($q) { $q->where('slug_value', 'like', '%workstation%'); })
                    ->whereHas('parameter', function ($q) { $q->where('slug_value', 'like', '%laptop-moi%'); })
                    ->limit(300)->get();
            } elseif ($section == 'cu') {
                $items = (clone $baseQuery)->where('type', 'laptop')
                    ->whereHas('parameter', function ($q) { $q->where('slug_value', 'like', 'laptop-cu%'); })
                    ->limit(300)->get();
            } elseif ($section == 'dongbo') {
                $items = (clone $baseQuery)->where('type', 'may-ban')
                    ->whereHas('parameter', function ($q) { $q->where('slug_value', 'like', '%dong-bo%'); })
                    ->limit(300)->get();
            } elseif ($section == 'laprap') {
                $items = (clone $baseQuery)->where('type', 'may-ban')
                    ->whereHas('parameter', function ($q) { $q->where('slug_value', 'like', '%lap-rap%'); })
                    ->limit(300)->get();
            } elseif ($section == 'screen') {
                $items = (clone $baseQuery)->where('type', 'man-hinh-may-tinh')->limit(100)->get();
            } elseif ($section == 'phanmem') {
                $items = (clone $baseQuery)->where('type', 'phan-mem')->limit(100)->get();
            }

            // Render mã HTML của các thẻ (Card)
            $html = '';
            foreach ($items as $item) {
                if ($item->color->count() > 0 && $item->color->first()->config->where('active', 1)->count() > 0) {
                    // Truyền biến vào view partial
                    $brandParam = $item->parameter->where('slug_name', 'hang-san-xuat')->first();
                    $brandSlug = $brandParam ? \Illuminate\Support\Str::slug($brandParam->slug_value) : '';
                    $html .= view('laptop.sale.b2s-card', compact('item', 'brandSlug'))->render();
                }
            }
            return response()->json(['html' => $html, 'count' => $items->count()]);
        }

        // =========================================================
        // 2. LOAD TRANG CHÍNH: CHỈ TRẢ VỀ KHUNG GIAO DIỆN (Trống SP)
        // =========================================================
        $brand_laptop = Category::where('parent_id', 7)
            ->whereNotIn('slug', ['lg', 'samsung'])
            ->orderBy('ordinarily', 'asc')
            ->get();

        return view('laptop.sale.backtoschool', compact('campaign', 'brand_laptop'));
    }

    public function muahe()
    {
        $campaign = Campaign::where('slug', 'sale-he-ruc-ro')->firstOrFail();

        $activeConfigIds = CampaignItem::where('campaign_id', $campaign->id)
            ->where('is_active', 1)
            ->pluck('config_id')
            ->toArray();

        $withRelations = ['color.config', 'gift', 'promotion', 'parameter'];

        $invSubquery = '(SELECT MAX(configs.inventory) FROM configs JOIN colors ON configs.color_id = colors.id WHERE colors.product_id = products.id AND configs.active = 1) as max_inv';
        $qtySubquery = '(SELECT MAX(configs.sl_inventory) FROM configs JOIN colors ON configs.color_id = colors.id WHERE colors.product_id = products.id AND configs.active = 1) as max_qty';

        $baseQuery = Product::with($withRelations)
            ->select('products.*')
            ->selectRaw($invSubquery)
            ->selectRaw($qtySubquery)
            ->whereHas('color.config', function ($q) use ($activeConfigIds) {
                $q->where('active', 1)
                  ->where(function ($sub) use ($activeConfigIds) {
                      $sub->where('inventory', 1)
                          ->orWhereIn('id', $activeConfigIds);
                  });
            })
            ->where('products.active', 1)
            ->where('products.status', 1)
            ->orderBy('max_inv', 'desc')
            ->orderBy('max_qty', 'desc')
            ->orderByRaw('products.status = 0, products.status')
            ->orderBy('products.id', 'asc');

        $new_products = (clone $baseQuery)
            ->where('type', 'laptop')
            ->whereHas('parameter', function ($q) {
                $q->where('slug_value', 'like', 'laptop-moi');
            })
            ->limit(200)->get();

        $laprap_products = (clone $baseQuery)
            ->where('type', 'may-ban')
            ->whereHas('parameter', function ($q) {
                $q->where('slug_value', 'like', 'pc-lap-rap');
            })
            ->limit(50)->get();

        $dongbo_products = (clone $baseQuery)
            ->where('type', 'may-ban')
            ->whereHas('parameter', function ($q) {
                $q->where('slug_value', 'like', 'pc-dong-bo');
            })
            ->limit(50)->get();

        $phanmem_products = (clone $baseQuery)
            ->where('type', 'phan-mem')
            ->limit(50)->get();

        $manhinh_products = (clone $baseQuery)
            ->where('type', 'man-hinh-may-tinh')
            ->limit(50)->get();

        $device_products = (clone $baseQuery)
            ->where('type', 'thiet-bi-van-phong')
            ->limit(50)->get();

        $brand_laptop = Category::where('parent_id', 7)
            ->whereNotIn('slug', ['lg', 'samsung'])
            ->orderBy('ordinarily', 'asc')
            ->get();

        return view('laptop.sale.muahe', compact(
            'campaign',
            'new_products',
            'laprap_products',
            'dongbo_products',
            'phanmem_products',
            'manhinh_products',
            'device_products',
            'brand_laptop'
        ));
    }

    public function buildpc()
    {
        $campaign = Campaign::where('slug', 'dai-tiec-build-pc')->firstOrFail();

        $withRelations = ['color.config', 'gift', 'promotion', 'parameter'];

        $invSubquery = '(SELECT MAX(configs.inventory) FROM configs JOIN colors ON configs.color_id = colors.id WHERE colors.product_id = products.id AND configs.active = 1) as max_inv';
        $qtySubquery = '(SELECT MAX(configs.sl_inventory) FROM configs JOIN colors ON configs.color_id = colors.id WHERE colors.product_id = products.id AND configs.active = 1) as max_qty';

        // =========================================================
        // QUERY GỐC CHO BUILD PC:
        // Đã gỡ bỏ điều kiện ép buộc tồn kho = 1 hoặc bảng campaign.
        // Mọi PC Lắp Ráp đều sẽ xuất hiện theo khoảng giá, cái nào có hàng sẽ trồi lên trên.
        // =========================================================
        $baseLaprapQuery = Product::with($withRelations)
            ->select('products.*')
            ->selectRaw($invSubquery)
            ->selectRaw($qtySubquery)
            ->where('products.type', 'may-ban')
            ->whereHas('parameter', function ($q) {
                $q->where('slug_value', 'like', 'pc-lap-rap');
            })
            ->where('products.active', 1)
            ->where('products.status', 1)
            ->orderBy('max_inv', 'desc')
            ->orderBy('max_qty', 'desc')
            ->orderByRaw('products.status = 0, products.status')
            ->orderBy('products.id', 'asc');

        // Mốc 1: Dưới 20 triệu
        $laprap_tier1 = (clone $baseLaprapQuery)
            ->whereHas('color.config', function ($q) {
                $q->where('active', 1)
                  ->where('price_promotion', '<=', 30000000);
            })
            ->limit(50)->get();

        // Mốc 2: Từ 20 triệu đến 60 triệu
        $laprap_tier2 = (clone $baseLaprapQuery)
            ->whereHas('color.config', function ($q) {
                $q->where('active', 1)
                  ->where('price_promotion', '>', 30000000)
                  ->where('price_promotion', '<=', 60000000);
            })
            ->limit(50)->get();

        // Mốc 3: Trên 60 triệu
        $laprap_tier3 = (clone $baseLaprapQuery)
            ->whereHas('color.config', function ($q) {
                $q->where('active', 1)
                  ->where('price_promotion', '>', 60000000);
            })
            ->limit(50)->get();

        return view('laptop.sale.buildpc', compact(
            'campaign',
            'laprap_tier1',
            'laprap_tier2',
            'laprap_tier3'
        ));
    }

    public function trungthu()
    {
        $campaign = Campaign::where('slug', 'trung-thu')->firstOrFail();

        $activeConfigIds = CampaignItem::where('campaign_id', $campaign->id)
            ->where('is_active', 1)
            ->pluck('config_id')
            ->toArray();

        $hotConfigIds = CampaignItem::where('campaign_id', $campaign->id)
            ->where('is_active', 1)
            ->where('is_hot', 1)
            ->pluck('config_id')
            ->toArray();

        $withRelations = ['color.config', 'gift', 'promotion', 'parameter'];

        $invSubquery = '(SELECT MAX(configs.inventory) FROM configs JOIN colors ON configs.color_id = colors.id WHERE colors.product_id = products.id AND configs.active = 1) as max_inv';
        $qtySubquery = '(SELECT MAX(configs.sl_inventory) FROM configs JOIN colors ON configs.color_id = colors.id WHERE colors.product_id = products.id AND configs.active = 1) as max_qty';

        $baseQuery = Product::with($withRelations)
            ->select('products.*')
            ->selectRaw($invSubquery)
            ->selectRaw($qtySubquery)
            ->whereHas('color.config', function ($q) use ($activeConfigIds) {
                $q->where('active', 1)
                  ->where(function ($sub) use ($activeConfigIds) {
                      $sub->where('inventory', 1)
                          ->orWhereIn('id', $activeConfigIds);
                  });
            })
            ->where('products.active', 1)
            ->where('products.status', 1)
            ->orderBy('max_inv', 'desc')
            ->orderBy('max_qty', 'desc')
            ->orderByRaw('products.status = 0, products.status')
            ->orderBy('products.id', 'asc');

        $new_products = (clone $baseQuery)
            ->where('type', 'laptop')
            ->whereHas('parameter', function ($q) {
                $q->where('slug_value', 'like', 'laptop-moi');
            })
            ->limit(200)->get();

        $laprap_products = (clone $baseQuery)
            ->where('type', 'may-ban')
            ->whereHas('parameter', function ($q) {
                $q->where('slug_value', 'like', 'pc-lap-rap');
            })
            ->limit(50)->get();

        $dongbo_products = (clone $baseQuery)
            ->where('type', 'may-ban')
            ->whereHas('parameter', function ($q) {
                $q->where('slug_value', 'like', 'pc-dong-bo');
            })
            ->limit(50)->get();

        $phanmem_products = (clone $baseQuery)
            ->where('type', 'phan-mem')
            ->limit(50)->get();

        $manhinh_products = (clone $baseQuery)
            ->where('type', 'man-hinh-may-tinh')
            ->limit(50)->get();

        $device_products = (clone $baseQuery)
            ->where('type', 'thiet-bi-van-phong')
            ->limit(50)->get();

        $brand_laptop = Category::where('parent_id', 7)
            ->whereNotIn('slug', ['lg', 'samsung'])
            ->orderBy('ordinarily', 'asc')
            ->get();

        $flashsale_end = $campaign->end_date ?? date('Y-m-d 22:00:00', strtotime('2026-09-17'));

        $golden_hours = [
            [ 'time' => '18:00 - 19:00', 'discount' => 'Giảm 15%', 'color' => 'start' ],
            [ 'time' => '19:00 - 20:00', 'discount' => 'Giảm 20%', 'color' => 'peak' ],
            [ 'time' => '20:00 - 21:00', 'discount' => 'Giảm 25%', 'color' => 'peak' ],
            [ 'time' => '21:00 - 22:00', 'discount' => 'Giảm 30%', 'color' => 'max' ],
        ];

        return view('laptop.sale.trungthu', compact(
            'campaign',
            'new_products',
            'laprap_products',
            'dongbo_products',
            'phanmem_products',
            'manhinh_products',
            'device_products',
            'brand_laptop',
            'flashsale_end',
            'golden_hours'
        ));
    }
}