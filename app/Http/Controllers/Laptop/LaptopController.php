<?php

namespace App\Http\Controllers\Laptop;

use App\Http\Controllers\Controller;
use App\Model\BranchMarket;
use Illuminate\Http\Request;
use App\Model\Product;
use App\Model\Category;
use App\Model\Parameter;
use App\Model\Config;
use App\Model\Color;
use App\Model\Promotion;
use App\Model\Review;
use App\Model\Policy;
use App\Model\NoGift;
use App\Model\Upsale;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Cache; // Bổ sung Cache để tăng tốc
use Illuminate\Support\Facades\DB;

class LaptopController extends Controller
{
    public function sale(){
        return view('client.sale.index');
    }

    /**
     * Danh sách cột tối thiểu để dựng thẻ sản phẩm (tránh tải HTML description/long_param).
     */
    private function cardProductColumns(): array
    {
        return [
            'products.id', 'products.name', 'products.slug', 'products.type', 'products.picture',
            'products.resize_picture', 'products.active', 'products.flash_sale', 'products.condition',
            'products.event', 'products.promo', 'products.status', 'products.point_review',
            'products.count_review', 'products.min_price',
            'products.config_public_1', 'products.config_public_2', 'products.config_public_3',
            'products.config_public_4', 'products.config_public_5',
        ];
    }

    /**
     * Eager load cho danh sách laptop (color, config, gift, promotion, parameter + i18n).
     */
    private function cardWithRelations(bool $activeColorConfigOnly = true): array
    {
        $isDefault = function_exists('is_default_locale') ? is_default_locale() : true;
        $relations = [
            'color' => function ($q) use ($activeColorConfigOnly) {
                if ($activeColorConfigOnly) {
                    $q->where('active', 1);
                }
                $q->select('id', 'product_id', 'code', 'name', 'active')
                    ->with(['config' => function ($qc) use ($activeColorConfigOnly) {
                        if ($activeColorConfigOnly) {
                            $qc->where('active', 1);
                        }
                        $qc->select('id', 'color_id', 'name', 'slug', 'masanpham', 'price', 'price_promotion', 'price_hssv', 'active', 'sl_inventory', 'gift_image', 'good_price');
                    }]);
            },
            'gift' => function ($q) use ($isDefault) {
                if (!$isDefault) {
                    $q->withTranslation();
                }
            },
            'promotion' => function ($q) use ($isDefault) {
                if (!$isDefault) {
                    $q->withTranslation();
                }
            },
            'parameter' => function ($q) use ($isDefault) {
                $q->select('parameters.id', 'parameters.slug_name', 'parameters.slug_value', 'parameters.value', 'parameters.name');
                if (!$isDefault) {
                    $q->withTranslation();
                }
            },
        ];

        if (!$isDefault) {
            $loc = current_locale();
            $relations['translations'] = function ($q) use ($loc) {
                $q->where('locale', $loc);
            };
        }

        return $relations;
    }

    /**
     * Cache toàn bộ cây Parameter laptop (kèm child + bản dịch) theo locale.
     */
    private function cachedLaptopParameters()
    {
        $locale = function_exists('current_locale') ? current_locale() : 'vi';
        $isDefault = function_exists('is_default_locale') ? is_default_locale() : true;

        return Cache::remember('param_laptop_tree_' . $locale, 86400, function () use ($isDefault, $locale) {
            $q = Parameter::with(['child' => function ($qc) use ($isDefault, $locale) {
                $qc->orderBy('position', 'asc');
                if (!$isDefault) {
                    $qc->withTranslation($locale);
                }
            }])->where('type', 'laptop')->where('parent_id', 0);

            if (!$isDefault) {
                $q->withTranslation($locale);
            }

            return $q->get();
        });
    }
    
    public function index(Request $request)
    {
        $type_laptop = 'laptop-moi'; 
        $content_type = 'laptop_moi';

        $qtySubquery = '(SELECT MAX(COALESCE(configs.sl_inventory, 0)) FROM configs JOIN colors ON configs.color_id = colors.id WHERE colors.product_id = products.id AND configs.active = 1) as max_qty';

        // View laptop/laptop/index không dùng $fpro_products — giữ biến collection rỗng để tương thích
        $fpro_products = collect();

        $baseQuery = Product::with($this->cardWithRelations(true))
            ->select($this->cardProductColumns())
            ->selectRaw($qtySubquery)
            ->where('products.type', 'laptop')
            ->where('products.status', '!=', 0)
            ->where('products.active', 1)
            ->whereHas('color', function ($qColor) {
                $qColor->where('active', 1)->whereHas('config', function ($qCfg) {
                    $qCfg->where('active', 1)->where('price', '>', 0);
                });
            })
            ->whereHas('parameter', function ($q) use ($type_laptop) {
                $q->where('slug_value', 'like', '%'.$type_laptop.'%');
            });

        // Cache đếm tổng không kèm correlated subquery max_qty để giảm tải SQL (khớp 100% với AjaxController@new_laptop_paginate)
        $count_products = Cache::remember('count_laptop_moi_v2', 300, function () use ($type_laptop) {
            return Product::where('products.type', 'laptop')
                ->where('products.status', '!=', 0)
                ->where('products.active', 1)
                ->whereHas('color', function ($qColor) {
                    $qColor->where('active', 1)->whereHas('config', function ($qCfg) {
                        $qCfg->where('active', 1)->where('price', '>', 0);
                    });
                })
                ->whereHas('parameter', function ($q) use ($type_laptop) {
                    $q->where('slug_value', 'like', '%'.$type_laptop.'%');
                })
                ->count('products.id');
        });

        $limit = 20;
        $all_products = $baseQuery
            ->orderBy('max_qty', 'desc')
            ->orderByRaw('products.status = 0, products.status')
            ->orderBy('products.condition', 'desc')
            ->orderBy('products.id', 'desc')
            ->limit($limit)
            ->get();

        foreach ($all_products as $product) {
            $mainColor = $product->color->first();
            $mainConfig = $mainColor ? $mainColor->config->first() : null;
            $product->price = $mainConfig->price ?? 0;
            $product->price_promotion = $mainConfig->price_promotion ?? 0;
            $product->color_id = $mainColor->id ?? null;
            $product->code = $mainColor->code ?? null;
        }
            
        $category = Category::with('parameter', 'picture')->withTranslation()->where('slug', 'like', 'moi')->first();
        $parameters = $this->cachedLaptopParameters();

        \App\Support\SearchTelemetry::recordCategoryView($category, 'laptop-moi', true);

        return view('laptop.laptop.index', compact('fpro_products', 'all_products', 'parameters', 'count_products', 'category', 'type_laptop', 'content_type', 'limit'));
    }
    

    public function category($slug, Request $request)
    {
        $locale = function_exists('current_locale') ? current_locale() : 'vi';
        $isDefault = function_exists('is_default_locale') ? is_default_locale() : true;

        $category = Category::with([
                'parameter' => function ($q) use ($isDefault, $locale) {
                    if (!$isDefault) {
                        $q->withTranslation($locale);
                    }
                },
                'picture',
            ])
            ->withTranslation()
            ->where('slug', '=', $slug)
            ->where('type', '=', 'laptop')
            ->first();
        if (!$category) abort(404);

        \App\Support\SearchTelemetry::recordCategoryView($category, $slug, false);

        // Subquery lấy số lượng tồn kho (sl_inventory)
        $qtySubquery = '(SELECT MAX(COALESCE(configs.sl_inventory, 0)) FROM configs JOIN colors ON configs.color_id = colors.id WHERE colors.product_id = products.id AND configs.active = 1) as max_qty';

        // 2. BASE QUERY: EAGER LOADING + SELECT CỘT GỌN NHẸ + FULL I18N (khớp điều kiện active config > 0đ với AJAX)
        $query = Product::with($this->cardWithRelations(true))
            ->select($this->cardProductColumns())
            ->selectRaw($qtySubquery)
            ->where('type', 'like', '%laptop%')
            ->where('products.status', '!=', 0)
            ->where('active', 1)
            ->whereHas('color', function ($qColor) {
                $qColor->where('active', 1)->whereHas('config', function ($qCfg) {
                    $qCfg->where('active', 1)->where('price', '>', 0);
                });
            });

        // 3. XỬ LÝ LỌC TỪ CATEGORY (theo cây Parameter OR trong nhóm / AND giữa các nhóm)
        $rules = app(\App\Services\ParameterTreeResolver::class)
            ->applyCategoryRulesToEloquentQuery($query, $category, 'laptop');
        // Chuẩn hóa 20 sản phẩm/trang cho lưới 5 cột Desktop (4x5 = 20, 5x4 = 20, 10x2 = 20 Mobile), đồng bộ 100% với AJAX paginate
        $limit = 20;
        $order = $rules['order'] ?: '';
        $by = $rules['by'] ?: 'desc';
        
        $page = (int) $request->get('page', 1);
        
        // 4. ĐẾM SỐ LƯỢNG (Giờ query đã nhẹ, dùng count() trực tiếp cực kỳ chuẩn và nhanh)
        // Vì có selectRaw ở baseQuery nên khi count() có thể báo lỗi syntax tùy version Laravel
        // Clone query và bỏ selectRaw đi để count cho an toàn
        $countQuery = clone $query;
        $countQuery->orders = null; // Xóa order by để count nhanh hơn
        $countQuery->getQuery()->columns = ['products.id']; // Chỉ đếm ID
        $count_products = $countQuery->count();

        // 5. SẮP XẾP VÀ LẤY DỮ LIỆU
        // Nếu Category không set order tĩnh từ parameter, thì áp dụng luật sắp xếp ưu tiên mặc định
        if (empty($order)) {
            $query->orderBy('max_qty', 'desc')
                  ->orderByRaw('products.status = 0, products.status')
                  ->orderBy('products.condition', 'desc');
        } else {
            // Nếu có order thì ưu tiên Tồn kho -> Còn hàng -> Order theo cấu hình
            $query->orderBy('max_qty', 'desc')
                  ->orderByRaw('products.status = 0, products.status')
                  ->orderBy($order, $by);
        }

        $all_products = $query->limit($limit)
            ->offset(($page - 1) * $limit)
            ->get();

        // 6. GẮN DỮ LIỆU GIẢ LẬP (POLYFILL) ĐỂ FILE VIEW KHÔNG BỊ LỖI
        // Do ta đã bỏ Join, nên phải tự tạo các thuộc tính price, code để file blade đọc được
        foreach ($all_products as $product) {
            $mainColor = $product->color->first();
            $mainConfig = $mainColor ? $mainColor->config->first() : null;

            $product->price = $mainConfig->price ?? 0;
            $product->price_promotion = $mainConfig->price_promotion ?? 0;
            $product->color_id = $mainColor->id ?? null;
            $product->code = $mainColor->code ?? null;
        }

        // 7. CACHE CÁC DỮ LIỆU TĨNH (đã kèm child + translations theo locale)
        $parameters = $this->cachedLaptopParameters();
        $type = 'laptop';
        $branch_markets = Cache::remember('all_branch_markets_' . $locale, 86400, function () use ($isDefault, $locale) {
            $q = BranchMarket::query();
            if (!$isDefault) {
                $q->withTranslation($locale);
            }
            return $q->get();
        });
        $brands = Cache::remember('laptop_brands_v2_' . $locale, 3600, function () use ($isDefault, $locale) {
            $q = Category::where('parent_id', 7)
                ->whereNotIn('slug', ['lg', 'samsung'])
                ->orderBy('ordinarily', 'asc')
                ->orderBy('id', 'asc');
            if (!$isDefault) {
                $q->withTranslation($locale);
            }
            return $q->get();
        });

        // 8. TỰ ĐỘNG THÊM LAZYLOAD & CHUẨN HÓA LINK ĐA NGÔN NGỮ CHO SERIES CHIPS TỪ DATABASE
        $rawListHtml = (!$isDefault && method_exists($category, 'tr'))
            ? ($category->tr('list_laptop_html') ?: $category->list_laptop_html)
            : $category->list_laptop_html;
        if ($rawListHtml) {
            $rawListHtml = preg_replace('/<img(?!.*?loading="lazy")/i', '<img loading="lazy"', $rawListHtml);
            $rawListHtml = preg_replace('#https?://(?:www\.)?(?:laptopre\.vn|winshop\.vn)/(storage|upload|templates)/#i', '/$1/', $rawListHtml);
            $rawListHtml = preg_replace_callback('/href=(["\'])([^"\']+)\1/i', function ($m) use ($isDefault) {
                $q = $m[1];
                $u = trim($m[2]);
                if (preg_match('#^https?://(?:www\.)?(?:laptopre\.vn|winshop\.vn)(/.*)?$#i', $u, $um)) {
                    $u = !empty($um[1]) ? $um[1] : '/';
                } elseif (strpos($u, '../') === 0) {
                    $u = '/' . ltrim(preg_replace('#^(?:\.\./)+#', '', $u), '/');
                }
                if (!$isDefault && strpos($u, '/') === 0 && function_exists('locale_url')) {
                    $u = locale_url($u);
                }
                return 'href=' . $q . htmlspecialchars($u, ENT_QUOTES, 'UTF-8') . $q;
            }, $rawListHtml);
            $category->list_laptop_html = $rawListHtml;
        }

        return view('laptop.laptop.category', compact('branch_markets', 'category', 'all_products', 'parameters', 'limit', 'count_products', 'type', 'brands'));
    }
    
    public function detail($type, $detail, Request $request)
    {
        // 1. Eager Loading toàn bộ quan hệ cho trang chi tiết (Triệt tiêu N+1 Query)
        $relations = [
            'color' => function ($q) {
                $q->where('active', 1)->with([
                    'config' => function ($qc) {
                        $qc->where('active', 1)->withTranslation();
                    }
                ]);
            },
            'parameter' => function ($q) { $q->withTranslation(); },
            'promotion' => function ($q) { $q->withTranslation(); },
            'gift'      => function ($q) { $q->withTranslation(); },
            'flashsale'
        ];

        // TỐI ƯU: Bỏ dấu % ở đầu $type để MySQL sử dụng được Index trên cột products.type
        $laptop = Product::withTranslation()->with($relations)
            ->where('slug', $detail)
            ->where('type', 'like', $type . '%')
            ->where('active', 1)
            ->first();

        $config = null;

        if ($laptop) {
            $mainColor = $laptop->color->first();
            $config = $mainColor ? $mainColor->config->first() : null;
            if (!$config) abort(404);
            if($detail != $config->slug){
                return redirect()->to(locale_url(route('laptop.laptop.detail', ['type' => $type, 'detail' => $config->slug], false)), \App\Services\SeoFixService::productRedirectStatus());
            }
        } else {
            $config = Config::withTranslation()->with(['color.product' => function ($q) use ($relations) {
                $q->withTranslation()->with($relations);
            }])->where('slug', $detail)->where('active', 1)->first();

            if ($config && $config->color && $config->color->product && (int) $config->color->product->active === 1) {
                $laptop = $config->color->product;
            } else {
                abort(404);
            }
        }

        // ====================================================================
        // KHỐI 2: TÌM MÁY TƯƠNG TỰ (ĐÃ BỌC CACHE 30 PHÚT GIẢM TẢI JOIN LỚN)
        // ====================================================================
        $currentPrice = (float) (($config->price_promotion ?? 0) > 0 ? $config->price_promotion : ($config->price ?? 0));
        $range = max(1000000, (int) round($currentPrice * 0.2));
        $targetSameCount = 6;
        $locale = function_exists('current_locale') ? current_locale() : 'vi';

        // Lấy hãng theo đúng loại máy (Laptop ID 32 / Máy bàn ID 1086)
        $brandParamName = Upsale::TARGET_BRAND_PARAM_MAP[$laptop->type] ?? 'hang-san-xuat';
        $parameter = $laptop->parameter
            ->where('slug_name', $brandParamName)
            ->filter(function ($p) {
                return !empty($p->slug_value);
            })
            ->first();

        $sameLaptops = Cache::remember("similar_products_v2_{$laptop->id}_{$currentPrice}_{$locale}", 1800, function () use ($laptop, $currentPrice, $range, $parameter, $targetSameCount) {
            $effPriceSql = 'IF(configs.price_promotion > 0, configs.price_promotion, configs.price)';
            $baseQuery = Product::with($this->cardWithRelations(true))
                ->join('colors', 'colors.product_id', '=', 'products.id')
                ->join('configs', 'colors.id', '=', 'configs.color_id')
                ->select($this->cardProductColumns())
                ->selectRaw('MIN(ABS(' . $effPriceSql . ' - ' . ((float) $currentPrice) . ')) as price_diff')
                ->where('products.type', $laptop->type)
                ->where('products.active', 1)
                ->where('products.status', 1)
                ->where('colors.active', 1)
                ->where('configs.active', 1)
                ->where('products.id', '<>', $laptop->id)
                ->where('configs.price', '>', 0)
                ->groupBy('products.id')
                ->orderBy('price_diff', 'asc');

            // Lần 1: Cùng tầm giá + Cùng thương hiệu
            $minBand = max(1, $currentPrice - $range);
            $maxBand = $currentPrice + $range;
            $list = (clone $baseQuery)
                ->whereRaw($effPriceSql . ' BETWEEN ? AND ?', [$minBand, $maxBand])
                ->when($parameter, function ($q) use ($parameter) {
                    return $q->whereHas('parameter', function ($query) use ($parameter) {
                        $query->where('slug_value', $parameter->slug_value);
                    });
                })
                ->limit($targetSameCount)
                ->get();

            // Lần 2: Cùng tầm giá (Khác thương hiệu) nếu chưa đủ 6 sản phẩm
            if ($list->count() < $targetSameCount) {
                $excludeIds = $list->pluck('id')->push($laptop->id)->toArray();
                $moreLaptops = (clone $baseQuery)
                    ->whereNotIn('products.id', $excludeIds)
                    ->whereRaw($effPriceSql . ' BETWEEN ? AND ?', [$minBand, $maxBand])
                    ->limit($targetSameCount - $list->count())
                    ->get();
                $list = $list->merge($moreLaptops);
            }

            // Lần 3: Mở rộng theo mức giá gần nhất cùng ngành hàng để luôn đủ 6 sản phẩm đồng bộ lưới Desktop/Mobile
            if ($list->count() < $targetSameCount) {
                $excludeIds = $list->pluck('id')->push($laptop->id)->toArray();
                $fallbackLaptops = (clone $baseQuery)
                    ->whereNotIn('products.id', $excludeIds)
                    ->limit($targetSameCount - $list->count())
                    ->get();
                $list = $list->merge($fallbackLaptops);
            }

            return $list;
        });

        // ====================================================================
        // KHỐI 3: SẢN PHẨM ĐÃ XEM & ĐÁNH GIÁ
        // ====================================================================
        \App\Support\ViewedProductSummary::pushToSession($laptop, 'view_products', 4, $config);
        \App\Support\SearchTelemetry::recordProductView($laptop);

        $productConfigIds = DB::table('configs')
            ->join('colors', 'colors.id', '=', 'configs.color_id')
            ->where('colors.product_id', $laptop->id)
            ->pluck('configs.id')
            ->all();

        $reviews = Review::where(function ($q) use ($laptop, $productConfigIds) {
                $q->where('product_id', $laptop->id);
                if (!empty($productConfigIds)) {
                    $q->orWhereIn('config_id', $productConfigIds);
                }
            })
            ->where('parent_id', 0)
            ->where('active', 1)
            ->where('is_auto', 0)
            ->orderBy('id', 'desc')
            ->get();

        // Cache bảng NoGift 24h theo locale vì dữ liệu này ít thay đổi
        $noGiftLocale = function_exists('current_locale') ? current_locale() : 'vi';
        $no_gifts = Cache::remember('no_gifts_all_' . $noGiftLocale, 86400, function () use ($noGiftLocale) {
            return NoGift::withTranslation($noGiftLocale)->get();
        });

        $upsales = Upsale::getUpsalesForProduct($laptop, $config->id);

        // Gom nhóm theo danh mục (Chuột, Balo, Màn hình, Máy in...) để ngoài View dễ chia Tab hiển thị
        $upsaleGroups = $upsales->groupBy(function ($item) {
            $prod = $item->config->color->product ?? null;
            return Upsale::resolveGroupKey($prod);
        });
        $upsaleTabLabels = Upsale::getAllTabLabels();
        $configId = $config->id;
        $morePromotions = Promotion::withTranslation()->where('upsale', 1)
            ->where(function ($query) use ($configId) {
                $query->whereRaw("FIND_IN_SET(?, product_arr)", [$configId])
                    ->orWhere('product_arr', '=', '')
                    ->orWhereNull('product_arr'); // Dự phòng trường hợp cột trong DB để trống (NULL)
            })
            ->get();
        
        $upsaleMetaTexts = \Cache::remember('upsale_meta_texts', 86400, function () {
            return \App\Model\MetaData::where('type', 'upsale')->pluck('value', 'key')->toArray();
        });

        if ($type == 'phan-mem') {
            return view('laptop.phanmem.detail', compact(
                'laptop', 'sameLaptops', 'reviews', 'config', 'no_gifts', 'upsales', 'upsaleGroups', 'upsaleTabLabels', 'morePromotions', 'upsaleMetaTexts'
            ));
        } else {
            return view('laptop.laptop.detail', compact(
                'laptop', 'sameLaptops', 'reviews', 'config', 'no_gifts', 'upsales', 'upsaleGroups', 'upsaleTabLabels', 'morePromotions', 'upsaleMetaTexts'
            ));
        }
    }
    
    public function detail_thanhly($detail, Request $request)
    {
        // TỐI ƯU 3: Eager Loading TOÀN BỘ quan hệ cho trang chi tiết (Triệt tiêu N+1 Query)
        $relations = [
            'color' => function($q) { $q->where('active', 1)->with(['config' => function($qc) { $qc->where('active', 1); }]); },
            'parameter' => function ($q) { $q->withTranslation(); },
            'promotion' => function ($q) { $q->withTranslation(); },
            'gift'      => function ($q) { $q->withTranslation(); },
            'flashsale'
        ];

        $laptop = Product::with($relations)
            ->where('slug', $detail)
            ->whereIn('type', ['ram-laptop', 'ram-desktop', 'ssd'])
            ->where('active', 1)
            ->first();

        $config = null;

        if ($laptop) {
            $mainColor = $laptop->color->first();
            $config = $mainColor ? $mainColor->config->first() : null;
            if (!$config) abort(404);
        } 
        else {
            $config = Config::with(['color.product' => function($q) use ($relations) {
                $q->with($relations);
            }])->where('slug', $detail)->where('active', 1)->first();

            if ($config && $config->color && $config->color->product) {
                $laptop = $config->color->product;
            } else {
                abort(404);
            }
        }

        

        // ====================================================================
        // KHỐI 2: TÌM MÁY TƯƠNG TỰ (ĐÃ BỌC CACHE VÀ GỠ BỎ IN_RANDOM_ORDER)
        // ====================================================================
        $currentPrice = $config->price_promotion ?? $config->price; 
        
        $parameter = $laptop->parameter->where('parent_id', 32)->first();
        $range = 1000000; 

        $targetSameCount = 6;
        $baseQuery = Product::with($this->cardWithRelations(true))
            ->join('colors', 'colors.product_id', '=', 'products.id')
            ->join('configs', 'colors.id', '=', 'configs.color_id')
            ->select($this->cardProductColumns())
            ->whereIn('products.type', ['ram-laptop', 'ram-desktop', 'ssd'])
            ->where('products.active', 1) 
            ->where('products.status', 1) 
            ->where('products.id', '<>', $laptop->id)
            ->where('configs.price', '>', 0)
            ->where('configs.price_promotion', '>', 0)
            ->groupBy('products.id');

        // Lần 1: Cùng giá + Cùng loại
        $sameLaptops = (clone $baseQuery)
            ->whereBetween('configs.price_promotion', [$currentPrice - $range, $currentPrice + $range])
            ->when($parameter, function ($q) use ($parameter) {
                return $q->whereHas('parameter', function ($query) use ($parameter) {
                    $query->where('slug_value', 'like', '%' . $parameter->slug_value . '%');
                });
            })->limit($targetSameCount)->get();

        // Lần 2: Cùng giá (Khác loại)
        if ($sameLaptops->count() < $targetSameCount) {
            $excludeIds = $sameLaptops->pluck('id')->push($laptop->id)->toArray();
            $moreLaptops = (clone $baseQuery)->whereNotIn('products.id', $excludeIds)
                ->whereBetween('configs.price_promotion', [$currentPrice - $range, $currentPrice + $range])
                ->limit($targetSameCount - $sameLaptops->count())->get();
            $sameLaptops = $sameLaptops->merge($moreLaptops);
        }

        if ($sameLaptops->count() < $targetSameCount) {
            $excludeIds = $sameLaptops->pluck('id')->push($laptop->id)->toArray();
            $fallbackLaptops = (clone $baseQuery)->whereNotIn('products.id', $excludeIds)
                ->limit($targetSameCount - $sameLaptops->count())->get();
            $sameLaptops = $sameLaptops->merge($fallbackLaptops);
        }

        // ====================================================================
        // KHỐI 3: LƯU SẢN PHẨM ĐÃ XEM GỌN NHẸ TRONG SESSION
        // ====================================================================
        \App\Support\ViewedProductSummary::pushToSession($laptop, 'view_products', 4, $config);
        \App\Support\SearchTelemetry::recordProductView($laptop);

        $productConfigIds = DB::table('configs')
            ->join('colors', 'colors.id', '=', 'configs.color_id')
            ->where('colors.product_id', $laptop->id)
            ->pluck('configs.id')
            ->all();

        $reviews = Review::where(function ($q) use ($laptop, $productConfigIds) {
                $q->where('product_id', $laptop->id);
                if (!empty($productConfigIds)) {
                    $q->orWhereIn('config_id', $productConfigIds);
                }
            })
            ->where('parent_id', 0)
            ->where('active', 1)
            ->where('is_auto', 0)
            ->orderBy('id', 'desc')
            ->get();
        
        $no_gifts = NoGift::all();

        return view('laptop.laptop.detail_thanhly', compact('laptop', 'sameLaptops', 'reviews', 'config', 'no_gifts'));
    }

    public function review(Request $request, $id)
    {
        $product = Product::find($id);
        if (!$product) {
            $msg = 'Không tìm thấy sản phẩm để đánh giá.';
            return $request->expectsJson() || $request->ajax()
                ? response()->json(['success' => false, 'message' => $msg], 404)
                : redirect()->back()->with('error-review', $msg);
        }

        // Chống spam: tối đa 3 đánh giá / 10 phút theo IP
        $rateKey = 'review_rate:' . $request->ip();
        $attempts = (int) \Cache::get($rateKey, 0);
        if ($attempts >= 3) {
            $msg = 'Bạn đã gửi quá nhiều đánh giá trong thời gian ngắn. Vui lòng thử lại sau vài phút.';
            return $request->expectsJson() || $request->ajax()
                ? response()->json(['success' => false, 'message' => $msg], 429)
                : redirect()->back()->with('error-review', $msg);
        }

        // 1. Validate cơ bản
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'name'        => 'required|string|min:2|max:100',
            'phone'       => ['required', 'string', 'regex:/^(0|\+84)[\s.]?((3[2-9])|(5[689])|(7[06-9])|(8[1-689])|(9[0-46-9]))(\d)[\s.]?(\d{3})[\s.]?(\d{3})$/'],
            'email'       => 'nullable|email|max:100',
            'rating'      => 'required|integer|min:1|max:5',
            'description' => 'required|string|min:5|max:1500',
            'config_id'   => 'nullable|integer',
            'picture'     => 'nullable|array|max:4',
            'picture.*'   => 'file|mimes:jpeg,jpg,png,webp,mp4,mov,webm|max:15360',
        ], [
            'name.required'        => 'Vui lòng nhập họ tên của bạn.',
            'name.min'             => 'Họ tên phải có ít nhất 2 ký tự.',
            'phone.required'       => 'Vui lòng nhập số điện thoại.',
            'phone.regex'          => 'Số điện thoại không đúng định dạng Việt Nam.',
            'email.email'          => 'Địa chỉ email không hợp lệ.',
            'rating.required'      => 'Vui lòng chọn số sao đánh giá (1 - 5 sao).',
            'rating.min'           => 'Vui lòng chọn từ 1 đến 5 sao.',
            'rating.max'           => 'Vui lòng chọn từ 1 đến 5 sao.',
            'description.required' => 'Vui lòng nhập nội dung nhận xét.',
            'description.min'      => 'Nội dung nhận xét cần ít nhất 5 ký tự.',
            'description.max'      => 'Nội dung nhận xét tối đa 1.500 ký tự.',
            'picture.max'          => 'Chỉ được tải lên tối đa 4 tệp (3 ảnh + 1 video).',
            'picture.*.mimes'      => 'Chỉ hỗ trợ ảnh (JPG, PNG, WEBP) và video (MP4, MOV, WEBM).',
            'picture.*.max'        => 'Dung lượng mỗi tệp không được vượt quá 15MB.',
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first(),
                    'errors'  => $validator->errors(),
                ], 422);
            }
            return redirect()->back()->withErrors($validator)->withInput();
        }

        // 2. Validate chi tiết số lượng & dung lượng riêng cho Ảnh (<= 3 ảnh, <= 3MB/ảnh) và Video (<= 1 video, <= 15MB)
        $imageFiles = [];
        $videoFiles = [];
        $totalBytes = 0;

        if ($request->hasFile('picture')) {
            foreach ($request->file('picture') as $file) {
                if (!$file || !$file->isValid()) {
                    continue;
                }
                $mime = strtolower((string) $file->getMimeType());
                $size = (int) $file->getSize();
                $totalBytes += $size;

                if (strpos($mime, 'image/') === 0) {
                    if ($size > 3 * 1024 * 1024) {
                        $msg = 'Mỗi hình ảnh không được vượt quá 3MB.';
                        return $request->expectsJson() || $request->ajax()
                            ? response()->json(['success' => false, 'message' => $msg], 422)
                            : redirect()->back()->with('error-review', $msg);
                    }
                    $imageFiles[] = $file;
                } elseif (strpos($mime, 'video/') === 0) {
                    if ($size > 15 * 1024 * 1024) {
                        $msg = 'Dung lượng video không được vượt quá 15MB.';
                        return $request->expectsJson() || $request->ajax()
                            ? response()->json(['success' => false, 'message' => $msg], 422)
                            : redirect()->back()->with('error-review', $msg);
                    }
                    $videoFiles[] = $file;
                } else {
                    $msg = 'Định dạng tệp đính kèm không được hỗ trợ.';
                    return $request->expectsJson() || $request->ajax()
                        ? response()->json(['success' => false, 'message' => $msg], 422)
                        : redirect()->back()->with('error-review', $msg);
                }
            }

            if (count($imageFiles) > 3) {
                $msg = 'Bạn chỉ được tải lên tối đa 3 hình ảnh.';
                return $request->expectsJson() || $request->ajax()
                    ? response()->json(['success' => false, 'message' => $msg], 422)
                    : redirect()->back()->with('error-review', $msg);
            }
            if (count($videoFiles) > 1) {
                $msg = 'Bạn chỉ được tải lên tối đa 1 video.';
                return $request->expectsJson() || $request->ajax()
                    ? response()->json(['success' => false, 'message' => $msg], 422)
                    : redirect()->back()->with('error-review', $msg);
            }
            if ($totalBytes > 20 * 1024 * 1024) {
                $msg = 'Tổng dung lượng ảnh và video đính kèm không được vượt quá 20MB.';
                return $request->expectsJson() || $request->ajax()
                    ? response()->json(['success' => false, 'message' => $msg], 422)
                    : redirect()->back()->with('error-review', $msg);
            }
        }

        // 3. Lưu tệp an toàn (ảnh nén < 200KB qua ImageUploadService, video lưu vào public/upload/review)
        $uploadedFiles = [];
        $imageService = app(\App\Services\ImageUploadService::class);
        foreach ($imageFiles as $imgFile) {
            try {
                $uploadedFiles[] = $imageService->storeUploaded($imgFile, 'review', [
                    'prefix'    => 'review',
                    'profile'   => 'slide',
                    'max_width' => 1280,
                ]);
            } catch (\Throwable $e) {
                $ext = strtolower($imgFile->guessExtension() ?: 'jpg');
                $filename = 'review-' . time() . '-' . uniqid() . '.' . $ext;
                $uploadedFiles[] = $imgFile->storeAs('review', $filename, ['disk' => 'upload']);
            }
        }

        foreach ($videoFiles as $vidFile) {
            $ext = strtolower($vidFile->guessExtension() ?: $vidFile->getClientOriginalExtension() ?: 'mp4');
            if (!in_array($ext, ['mp4', 'mov', 'webm'], true)) {
                $ext = 'mp4';
            }
            $filename = 'review-vid-' . time() . '-' . uniqid() . '.' . $ext;
            $uploadedFiles[] = $vidFile->storeAs('review', $filename, ['disk' => 'upload']);
        }

        // 4. Lưu đánh giá với trạng thái active = 0 (Bắt buộc chờ Admin duyệt mới hiển thị)
        $review = new Review();
        $review->name = trim(strip_tags($request->name));
        $review->phone = preg_replace('/[^0-9+]/', '', (string) $request->phone);
        $review->email = $request->email ? trim($request->email) : null;
        $review->description = trim(strip_tags($request->description));
        $review->review = (int) $request->rating;
        $review->active = 0;
        $review->parent_id = 0;
        $review->is_shop = 0;
        $review->product_id = $product->id;
        $review->config_id = $request->filled('config_id') ? (int) $request->config_id : null;
        $review->picture = !empty($uploadedFiles)
            ? json_encode($uploadedFiles, JSON_UNESCAPED_SLASHES)
            : 'review/no-image.png';
        $review->save();

        \Cache::put($rateKey, $attempts + 1, now()->addMinutes(10));

        $successMsg = current_locale() === 'en'
            ? 'Thank you for your review! It has been submitted and will appear after admin approval.'
            : 'Cảm ơn bạn đã đánh giá! Nhận xét của bạn đã được ghi nhận và sẽ hiển thị sau khi quản trị viên xét duyệt.';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
                'data'    => [
                    'id'     => $review->id,
                    'active' => 0,
                ],
            ]);
        }

        return redirect()->back()->with('success-review', $successMsg);
    }

    public function search(Request $request)
    {
        $paramUrlCount = $request->all();

        $category = Category::with('parameter', 'picture')->withTranslation()->where('slug', 'like', 'moi')->first();
        // 1. DÙNG ELOQUENT GỌN NHẸ (SELECT CỘT THẺ SẢN PHẨM + FLAT WHERE EXISTS)
        $baseQuery = Product::with($this->cardWithRelations(true))
            ->select($this->cardProductColumns())
            ->where('products.type', 'laptop')
            ->where('products.active', 1)
            ->whereExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('colors')
                    ->join('configs', 'configs.color_id', '=', 'colors.id')
                    ->whereColumn('colors.product_id', 'products.id')
                    ->where('colors.active', 1)
                    ->where('configs.active', 1)
                    ->where('configs.price', '>', 0);
            });

        $all_products_query = clone $baseQuery;
        $order = '';

        // 2. LỌC THÔNG SỐ KỸ THUẬT (Loại trừ các biến rác trên URL)
        $hasFilterParam = false;
        foreach ($paramUrlCount as $key => $value) {
            if (empty($value)) continue;

            if ($value == 'gia-cao') { $order = 'DESC'; } 
            elseif ($value == 'gia-thap') { $order = 'ASC'; } 
            else {
                // Chỉ filter nếu key KHÔNG PHẢI là page, type, keyword...
                if (!in_array($key, ['page', 'type', 'keyword', 'name', 'title'])) {
                    $hasFilterParam = true;
                    $all_products_query->whereHas('parameter', function ($q) use ($value) {
                        if (!in_array($value, ['tat-ca', 'gia-cao', 'gia-thap', 'zalo', 30])) {
                            $q->where('slug_value', 'like', '%' . $value . '%');
                        }
                    });
                }
            }
        }

        // Cache count tổng mặc định 5 phút nếu không truyền filter params
        if (!$hasFilterParam) {
            $count_products = Cache::remember('count_all_laptop_search_v1', 300, function () use ($baseQuery) {
                return (clone $baseQuery)->count();
            });
        } else {
            $count_products = (clone $all_products_query)->count();
        }

        // =================================================================================
        // 3. SẮP XẾP CHUẨN: ƯU TIÊN 1 LÀ TRẠNG THÁI (CÒN HÀNG LÊN TRÊN, HẾT HÀNG XUỐNG DƯỚI)
        // =================================================================================
        $all_products_query->orderByRaw('products.status = 1 DESC'); 

        if ($order) {
            // Khắc phục lỗi Giá Ảo 9 tỷ khi sắp xếp
            $fallbackPrice = ($order == 'ASC') ? 9999999999 : 0;
            $all_products_query->orderByRaw('COALESCE((
                SELECT IF(configs.price_promotion > 0, configs.price_promotion, configs.price)
                FROM configs
                INNER JOIN colors ON colors.id = configs.color_id
                WHERE colors.product_id = products.id
                AND configs.active = 1
                AND colors.active = 1
                ORDER BY colors.id ASC, configs.id ASC
                LIMIT 1
            ), '.$fallbackPrice.') ' . $order);
        } else {
            $all_products_query->orderBy('products.condition', 'desc');
        }
        
        // Chốt chống nhảy sản phẩm
        $all_products_query->orderBy('products.id', 'desc');

        $limit = 20;
        $all_products = (clone $all_products_query)->limit($limit)->get();

        // =================================================================================
        // 4. LOGIC ĐỀ XUẤT THÔNG MINH KHI TÌM KHÔNG THẤY
        // =================================================================================
        $suggest_products = collect(); 

        if ($count_products == 0) {
            $suggestParams = $paramUrlCount;
            $removalTiers = [
                ['tinh-nang-dac-biet', 'o-cung', 'card-do-hoa', 'ram', 'cpu', 'man-hinh'], 
                ['dong-may', 'hang-san-xuat', 'laptop-khuyen-mai', 'tra-gop-uu-dai'],
                ['nhu-cau'],
                ['muc-gia'] 
            ];

            foreach ($removalTiers as $tier) {
                foreach ($tier as $filter) unset($suggestParams[$filter]);

                $suggestQuery = clone $baseQuery;
                foreach ($suggestParams as $sKey => $sValue) {
                    if (empty($sValue)) continue;
                    if (!in_array($sKey, ['page', 'type', 'keyword', 'name', 'title']) && !in_array($sValue, ['tat-ca', 'gia-cao', 'gia-thap', 'zalo', 30])) {
                        $suggestQuery->whereHas('parameter', function ($q) use ($sValue) {
                            $q->where('slug_value', 'like', '%' . $sValue . '%');
                        });
                    }
                }

                if ($suggest_products->isNotEmpty()) {
                    $suggestQuery->whereNotIn('products.id', $suggest_products->pluck('id'));
                }

                $needed = 4 - $suggest_products->count();
                
                // Đồng bộ xếp Còn hàng lên trên cho danh sách gợi ý
                $moreProducts = $suggestQuery->orderByRaw('products.status = 1 DESC')
                                             ->orderBy('products.condition', 'desc')
                                             ->limit($needed)->get();
                                             
                $suggest_products = $suggest_products->merge($moreProducts);

                if ($suggest_products->count() >= 3) break;
            }
            
            if ($suggest_products->count() < 3) {
                $suggest_products = (clone $baseQuery)->orderByRaw('products.status = 1 DESC')
                                                      ->orderBy('products.condition', 'desc')
                                                      ->limit(4)->get();
            }
        }

        $pro_products = clone $all_products_query; 
        $parameters = $this->cachedLaptopParameters();

        return view('laptop.laptop.search-all-laptop', compact('paramUrlCount', 'all_products', 'parameters', 'count_products', 'pro_products', 'suggest_products', 'category', 'limit'));
    }
}