<?php

namespace App\Http\Controllers\Laptop;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Model\Config;
use App\Model\Color;
use App\Model\Product;
use App\Model\Parameter;
use Illuminate\Support\Facades\Cache;
use DB;

class AjaxController extends Controller
{
    public function new_laptop_paginate(Request $request)
    {
        $perPage = 20;
        $page = max(1, (int) $request->get('page', 1));
        $parentIds = $request->input('parent_ids', []);

        $isDefault = function_exists('is_default_locale') ? is_default_locale() : true;
        $locale = function_exists('current_locale') ? current_locale() : 'vi';

        $cardColumns = [
            'products.id', 'products.name', 'products.slug', 'products.type', 'products.picture',
            'products.resize_picture', 'products.active', 'products.flash_sale', 'products.condition',
            'products.event', 'products.promo', 'products.status', 'products.point_review',
            'products.count_review', 'products.min_price',
            'products.config_public_1', 'products.config_public_2', 'products.config_public_3',
            'products.config_public_4', 'products.config_public_5',
        ];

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
            $relations['translations'] = function ($q) use ($locale) {
                $q->where('locale', $locale);
            };
        }

        $qtySubquery = '(SELECT MAX(COALESCE(configs.sl_inventory, 0)) FROM configs JOIN colors ON configs.color_id = colors.id WHERE colors.product_id = products.id AND configs.active = 1) as max_qty';

        // 1. KHỞI TẠO QUERY & EAGER LOADING GỌN NHẸ
        $query = Product::with($relations)
            ->select($cardColumns)
            ->selectRaw($qtySubquery)
            ->where('products.status', '!=', 0)
            ->where('products.active', 1);

        if ($request->get('type')) {
            $query->where('products.type', $request->get('type'));
        }

        if (is_array($parentIds)) {
            foreach ($parentIds as $slugName => $parentId) {
                $childSlugValue = $request->input($slugName);

                if ($childSlugValue) {
                    $query->where(function ($q) use ($parentId, $childSlugValue) {
                        $q->whereHas('parameter', function ($subQ) use ($parentId) {
                            $subQ->where('parameters.id', $parentId);
                        });
                        $q->whereHas('parameter', function ($subQ) use ($childSlugValue) {
                            $subQ->where('parameters.slug_value', $childSlugValue);
                        });
                    });
                }
            }
        }

        // CHẶN SẢN PHẨM GIÁ 0Đ
        $query->whereHas('color', function ($q_color) {
            $q_color->where('active', 1)->whereHas('config', function ($q_config) {
                $q_config->where('active', 1)->where('price', '>', 0);
            });
        });

        // 2. TÁCH RIÊNG CÁC THAM SỐ SẮP XẾP VÀ BỘ LỌC
        $sapXepGia = $request->get('sap-xep-gia');
        $sapXepTheo = $request->get('sap-xep-theo');
        $filters = $request->except(['page', 'type', 'sap-xep-gia', 'sap-xep-theo', 'parent_ids']);

        // 3. CHẠY VÒNG LẶP CHO CÁC BỘ LỌC
        foreach ($filters as $key => $value) {
            if (empty($value) || is_array($value)) {
                continue;
            }

            if ($key == 'flash-sale') {
                $query->where('flash_sale', $value);
            } else {
                $query->whereHas('parameter', function ($q) use ($key, $value) {
                    $q->where('slug_name', $key)->where('slug_value', $value);
                });
            }
        }

        // 4. ĐẾM AN TOÀN TRƯỚC KHI ORDER BY SUBQUERY
        $countQuery = clone $query;
        $countQuery->orders = null;
        $countQuery->getQuery()->columns = ['products.id'];
        $totalProducts = $countQuery->count();

        // 5. LUẬT BẤT BIẾN: ƯU TIÊN "CÒN HÀNG" & TỒN KHO NẰM TRÊN CÙNG
        if (empty($sapXepGia) && empty($sapXepTheo)) {
            $query->orderBy('max_qty', 'desc')
                ->orderByRaw('products.status = 0, products.status')
                ->orderBy('products.condition', 'desc');
        } else {
            $query->orderByRaw('products.status = 1 DESC');

            if (!empty($sapXepGia)) {
                $direction = ($sapXepGia == 'gia-thap') ? 'ASC' : 'DESC';
                $fallbackPrice = ($sapXepGia == 'gia-thap') ? 9999999999 : 0;

                $query->orderByRaw('COALESCE((
                    SELECT IF(configs.price_promotion > 0, configs.price_promotion, configs.price)
                    FROM configs
                    INNER JOIN colors ON colors.id = configs.color_id
                    WHERE colors.product_id = products.id
                    AND configs.active = 1
                    AND colors.active = 1
                    ORDER BY colors.id ASC, configs.id ASC
                    LIMIT 1
                ), ' . $fallbackPrice . ') ' . $direction);
            }

            if (!empty($sapXepTheo)) {
                switch ($sapXepTheo) {
                    case 'ban-chay':
                        $query->orderBy('flash_sale', 'desc');
                        break;
                    case 'flash_sale':
                    case 'giam-gia':
                        $query->orderByRaw('(
                            SELECT IF(configs.price_promotion > 0, configs.price - configs.price_promotion, 0)
                            FROM configs
                            INNER JOIN colors ON colors.id = configs.color_id
                            WHERE colors.product_id = products.id
                            AND configs.active = 1
                            AND colors.active = 1
                            ORDER BY colors.id ASC, configs.id ASC
                            LIMIT 1
                        ) DESC');
                        break;
                    case 'moi':
                        $query->orderBy('created_at', 'desc');
                        break;
                    case 'noi-bat':
                        $query->orderBy('condition', 'desc');
                        break;
                }
            }
        }

        $query->orderBy('products.id', 'desc');

        // 6. PHÂN TRANG
        $products = $query->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        // 7. POLYFILL GẮN DỮ LIỆU ĐỘNG & RENDER ĐẦY ĐỦ THẺ (KÈM TAG GIẢM GIÁ + LOCALE)
        $html = '';
        foreach ($products as $product) {
            $mainColor = $product->color->where('active', 1)->first() ?? $product->color->first();
            $mainConfig = $mainColor ? ($mainColor->config->where('active', 1)->first() ?? $mainColor->config->first()) : null;
            if (!$mainConfig) {
                continue;
            }

            $price = $mainConfig->price ?? 0;
            $price_promotion = !empty($mainConfig->price_promotion) ? $mainConfig->price_promotion : $price;

            $product->calc_price = $price;
            $product->calc_price_promotion = $price_promotion;
            $product->calc_price_hssv = $mainConfig->price_hssv ?? 0;
            $product->color_id = $mainColor->id ?? null;
            $product->code = $mainColor->code ?? null;

            $html .= view('layout.product-card', [
                'product'      => $product,
                'cardColor'    => $mainColor,
                'activeConfig' => $mainConfig,
                'giftImage'    => $mainConfig->gift_image ?? null,
                'showInStock'  => true,
            ])->render();
        }

        $loadedCount = ($page - 1) * $perPage + $products->count();
        $remaining = $totalProducts - $loadedCount;

        return response()->json([
            'html'      => $html,
            'remaining' => max(0, $remaining),
            'next_page' => $page + 1,
            'total'     => $totalProducts,
        ]);
    }

    public function removeViewedHistory(Request $request)
    {
        // Nếu request có gửi ID -> Xóa 1 cái
        if ($request->has('id')) {
            $idToRemove = (int) $request->id;

            // Chuẩn hóa danh sách và loại bỏ phần tử có ID tương ứng
            $viewedProducts = \App\Support\ViewedProductSummary::normalizeList(
                session()->get('view_products', []),
                4
            );
            unset($viewedProducts[$idToRemove]);
            session()->put('view_products', $viewedProducts);
        } 
        // Nếu không có ID (truyền chữ 'all') -> Xóa tất cả
        else {
            session()->forget('view_products');
        }

        return response()->json(['success' => true]);
    }

    /**
     * Lazy-load HTML các tab danh mục trong mobile drawer để giảm ~120KB HTML & ~120+ ảnh khỏi SSR.
     */
    public function mobileDrawerPanes(Request $request)
    {
        $locale = function_exists('current_locale') ? current_locale() : 'vi';
        $html = Cache::remember('mob_drawer_panes_v5_' . $locale, 3600, function () use ($locale) {
            $hotlineData = [
                'phone'      => '0949121368',
                'display'    => '0949 121 368',
                'conversion' => "gtag_report_conversion('tel:0949121368', 'AW-1005301592/pZevCL_G7oAaENjert8D')",
            ];
            $shared = view()->getShared();
            $extra = [];
            if (empty($shared['header_category']) || (is_object($shared['header_category']) && $shared['header_category']->isEmpty())) {
                $q = \App\Model\Category::where('type', 'like', 'sidebar')->where('parent_id', 0)->orderBy('ordinarily', 'asc');
                if ($locale !== 'vi' && method_exists(\App\Model\Category::class, 'scopeWithTranslation')) {
                    $q->withTranslation($locale)->with(['child.child']);
                } else {
                    $q->with(['child.child']);
                }
                $extra['header_category'] = $q->get();
                $extra['all_brands'] = \App\Model\Category::where('parent_id', 7)->whereNotIn('slug', ['lg'])->orderBy('ordinarily', 'asc')->get();
            }
            return view('templates.laptop._mob_drawer_panes', array_merge(compact('hotlineData'), $extra))->render();
        });

        return response($html, 200, [
            'Content-Type'  => 'text/html; charset=UTF-8',
            'Cache-Control' => 'public, max-age=1800',
        ]);
    }

    /**
     * Lazy-load nội dung chi tiết 1 chính sách / đặc quyền trong trang chi tiết sản phẩm.
     */
    public function detailPolicy(Request $request)
    {
        $locale = function_exists('current_locale') ? current_locale() : 'vi';
        $isEn = ($locale === 'en');
        $policyId = (int) $request->input('policy_id', 0);
        $productId = (int) $request->input('product_id', 0);
        $slot = (int) $request->input('slot', 0);

        if ($policyId > 0) {
            $data = Cache::remember('detail_policy_row_' . $policyId . '_' . $locale, 3600, function () use ($policyId, $isEn) {
                $item = \App\Model\Policy::find($policyId);
                if (!$item) {
                    return null;
                }
                $title = ($isEn && !empty($item->question_en)) ? $item->question_en : $item->question;
                $content = ($isEn && !empty($item->answer_en)) ? $item->answer_en : $item->answer;
                $content = \App\Support\ResponsiveImageHelper::applyPolicyMobileImages(
                    (string) $content,
                    method_exists($item, 'getMobileImagesMapArray') ? $item->getMobileImagesMapArray() : []
                );
                $cleanTitle = strip_tags((string) $title);
                $rendered = \App\Support\AppleProseNormalizer::render((string) $content, $cleanTitle);
                return [
                    'ok'      => true,
                    'title'   => $cleanTitle,
                    'content' => '<div class="th-apple-prose">' . $rendered . '</div>',
                ];
            });
            return response()->json($data ?: ['ok' => false, 'title' => '', 'content' => ''], $data ? 200 : 404);
        }

        if ($productId > 0 && $slot >= 1 && $slot <= 6) {
            $prod = Product::select('id', 'p_title' . $slot, 'p_description' . $slot)->find($productId);
            if ($prod) {
                $title = method_exists($prod, 'tr') ? (string) $prod->tr('p_title' . $slot) : (string) ($prod->{'p_title' . $slot} ?? '');
                $content = method_exists($prod, 'tr') ? (string) $prod->tr('p_description' . $slot) : (string) ($prod->{'p_description' . $slot} ?? '');
                if ($title !== '' || $content !== '') {
                    $cleanTitle = strip_tags($title);
                    $rendered = \App\Support\AppleProseNormalizer::render($content, $cleanTitle);
                    return response()->json([
                        'ok'      => true,
                        'title'   => $cleanTitle,
                        'content' => '<div class="th-apple-prose">' . $rendered . '</div>',
                    ]);
                }
            }
        }

        return response()->json(['ok' => false, 'title' => '', 'content' => ''], 404);
    }

    /**
     * Lazy-load nội dung Modal "Hệ sinh thái bảo vệ toàn diện" để giảm ~29KB HTML SSR mỗi trang chi tiết.
     */
    public function detailEcosystem(Request $request)
    {
        $locale = function_exists('current_locale') ? current_locale() : 'vi';
        $w = preg_replace('/[^a-z0-9\-]/', '', strtolower((string) $request->input('w', 'default')));
        if ($w === '') {
            $w = 'default';
        }

        $linkMap = [
            'laptop-moi'              => '/cau-hoi-thuong-gap/chinh-sach-doi-tra-bao-hanh-ap-dung-laptop-moi-100-chinh-hang',
            'laptop-moi-chinh-hang'   => '/cau-hoi-thuong-gap/chinh-sach-doi-tra-bao-hanh-ap-dung-laptop-moi-100-chinh-hang',
            'laptop-moi-nhap-khau'    => '/cau-hoi-thuong-gap/laptop-moi-nhap-khau',
            'laptop-cu-re-hon-toi-70' => '/cau-hoi-thuong-gap/Cac-goi-bao-hanh-va-chinh-sach-bao-hanh-laptop-cu',
            'default'                 => '/cau-hoi-thuong-gap/huong-dan-va-tra-cuu-bao-hanh',
        ];
        $warrantyLink = $linkMap[$w] ?? $linkMap['default'];
        $cacheKey = 'detail_eco_modal_v1_' . $locale . '_' . $w;

        $html = Cache::remember($cacheKey, 3600, function () use ($warrantyLink) {
            return view('laptop.laptop._ecosystem_modal_body', compact('warrantyLink'))->render();
        });

        return response($html, 200, [
            'Content-Type'  => 'text/html; charset=UTF-8',
            'Cache-Control' => 'public, max-age=1800',
        ]);
    }

    /**
     * Lazy-load danh sách sản phẩm mua kèm (Modal #zComboModal) để giảm ~80-130KB HTML SSR trang chi tiết.
     */
    public function upsaleModal($configId, Request $request)
    {
        if (!\App\Model\Upsale::isGlobalEnabled()) {
            return response('', 404);
        }

        $configId = (int) $configId;
        if ($configId <= 0) {
            abort(404);
        }

        $locale = function_exists('current_locale') ? current_locale() : 'vi';
        $ver = (int) Cache::get(\App\Model\Upsale::MODAL_CACHE_VER_KEY, 1);
        $cacheKey = 'detail_upsale_modal_v2_' . $ver . '_' . $configId . '_' . $locale;

        $html = Cache::remember($cacheKey, 300, function () use ($configId) {
            $config = Config::with(['color.product.parameter'])->find($configId);
            if (!$config || !$config->color || !$config->color->product) {
                return '';
            }
            $laptop = $config->color->product;
            $upsales = \App\Model\Upsale::getUpsalesForProduct($laptop, $config->id);
            $upsaleGroups = $upsales->groupBy(function ($item) {
                $prod = $item->config->color->product ?? null;
                return \App\Model\Upsale::resolveGroupKey($prod);
            });
            $upsaleTabLabels = \App\Model\Upsale::getAllTabLabels();

            return view('laptop.laptop._upsale_modal_body', compact('upsaleGroups', 'upsaleTabLabels'))->render();
        });

        if ($html === '') {
            return response('', 404);
        }

        return response($html, 200, [
            'Content-Type'  => 'text/html; charset=UTF-8',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }

    /**
     * Gợi ý tìm kiếm nhanh khi khách gõ từ khóa trên Header PC / Mobile.
     */
    public function searchSuggest(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['items' => []]);
        }

        $locale = function_exists('current_locale') ? current_locale() : 'vi';
        $norm = preg_replace('/\s+/', ' ', mb_strtolower($q));
        $cacheKey = 'ajax_search_suggest_v2_' . $locale . '_' . md5($norm);

        $items = Cache::remember($cacheKey, 180, function () use ($q) {
            $rows = Product::with(['color' => function ($cq) {
                    $cq->where('active', 1)->select('id', 'product_id', 'active')
                        ->with([
                            'config' => function ($cfq) {
                                $cfq->where('active', 1)->where('price', '>', 0)
                                    ->select('id', 'color_id', 'slug', 'price', 'price_promotion', 'sl_inventory');
                            },
                            'picture' => function ($pq) {
                                $pq->select('id', 'color_id', 'url');
                            },
                        ]);
                }])
                ->select('id', 'name', 'slug', 'type', 'picture', 'resize_picture', 'status')
                ->where('active', 1)
                ->where('status', 1)
                ->where('name', 'like', '%' . $q . '%')
                ->orderBy('condition', 'desc')
                ->limit(6)
                ->get();

            $result = [];
            foreach ($rows as $prod) {
                $firstColor = $prod->color ? $prod->color->first() : null;
                $cfg = ($firstColor && $firstColor->config) ? $firstColor->config->first() : null;
                if (!$cfg) {
                    continue;
                }
                $price = (float) ($cfg->price ?? 0);
                $proPrice = (float) ($cfg->price_promotion ?: $price);
                if ($price < $proPrice) {
                    $price = $proPrice;
                }
                $discountPct = ($price > 0 && $price > $proPrice) ? (int) round((($price - $proPrice) / $price) * 100) : 0;
                $img = \App\Support\SearchTelemetry::resolveProductThumb($prod);

                $targetSlug = !empty($cfg->slug) ? $cfg->slug : $prod->slug;
                $prodType = $prod->type ?: 'laptop';
                $url = locale_url(route('laptop.laptop.detail', [$prodType, $targetSlug], false));

                $result[] = [
                    'name'         => method_exists($prod, 'tr') ? $prod->tr('name') : $prod->name,
                    'url'          => $url,
                    'img'          => $img,
                    'price'        => $price,
                    'pro_price'    => $proPrice,
                    'discount_pct' => $discountPct,
                ];
            }
            return $result;
        });

        return response()->json(['items' => $items]);
    }

    /**
     * API Master Recommendation Engine cho khối "Gợi ý cho bạn" trên Trang chủ.
     * Đọc tín hiệu hành vi (brand, khoảng giá, nhu cầu/business, tình trạng, lịch sử xem) và trả HTML cards chuẩn.
     */
    public function homeRecommendations(Request $request)
    {
        $locale = function_exists('current_locale') ? current_locale() : 'vi';
        $rawCtx = [
            'brands'       => array_filter(explode(',', (string) $request->input('brands', ''))),
            'brand_counts' => (string) $request->input('brand_counts', ''),
            'needs'        => array_filter(explode(',', (string) $request->input('needs', ''))),
            'need_counts'  => (string) $request->input('need_counts', ''),
            'price_slug'   => (string) $request->input('price_slug', ''),
            'price_counts' => (string) $request->input('price_counts', ''),
            'price_min'    => (int) $request->input('price_min', 0),
            'price_max'    => (int) $request->input('price_max', 0),
            'target_price' => (int) $request->input('target_price', 0),
            'sale_views'   => (int) $request->input('sale_views', 0),
            'other_cats'   => (string) $request->input('other_cats', ''),
            'pc_price'     => (int) $request->input('pc_price', 0),
            'mon_price'    => (int) $request->input('mon_price', 0),
            'acc_kw'       => (string) $request->input('acc_kw', ''),
            'cpu_tier'     => (string) $request->input('cpu_tier', ''),
            'ram_gb'       => (int) $request->input('ram_gb', 0),
            'ssd_gb'       => (int) $request->input('ssd_gb', 0),
            'has_dgpu'     => $request->has('has_dgpu') ? $request->input('has_dgpu') : '',
            'viewed_ids'   => array_filter(explode(',', (string) $request->input('viewed_ids', ''))),
        ];

        $limit = max(6, min(24, (int) $request->input('limit', 18)));
        $res = \App\Support\HomeRecommendationEngine::fetchProducts($rawCtx, $limit, $locale);
        $products = $res['products'];
        $meta = $res['meta'];

        $html = '';
        foreach ($products as $prod) {
            $firstColor = optional($prod->color)->first();
            $activeCfg = $firstColor ? ($firstColor->config->where('active', 1)->first() ?? $firstColor->config->first()) : null;
            $countConfig = $firstColor ? $firstColor->config->where('active', 1)->count() : 0;
            if (!$activeCfg) {
                continue;
            }
            $html .= view('layout.product-card', [
                'product'      => $prod,
                'cardColor'    => $firstColor,
                'activeConfig' => $activeCfg,
                'countConfig'  => $countConfig,
                'tgddCompact'  => true,
            ])->render();
        }

        return response()->json([
            'ok'              => true,
            'count'           => $products->count(),
            'scenario'        => $meta['scenario'] ?? 'cold_start',
            'is_personalized' => !empty($meta['context']['is_personalized']),
            'badge'           => $meta['badge'] ?? '',
            'subtitle'        => $meta['subtitle'] ?? '',
            'cta_url'         => locale_url('/laptop-moi'),
            'html'            => $html,
        ]);
    }
}
