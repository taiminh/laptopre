<?php

namespace App\Http\Controllers\Laptop;

use App\Http\Controllers\Controller;
use App\Services\ListingFilterService;
use App\Services\ParameterTreeResolver;
use Illuminate\Http\Request;
use App\Model\Product;
use App\Model\Category;
use App\Model\Parameter;
use App\Model\BranchMarket;
use Cache;

class PageController extends Controller
{
    /**
     * Đếm tổng số sản phẩm bằng subquery SQL nhẹ thay vì hydrate toàn bộ model bằng ->get()->count().
     */
    protected function countProductsQuery($query): int
    {
        $sub = (clone $query)->select('products.id');
        $base = $sub->getQuery();
        $base->orders = null;
        $base->limit = null;
        $base->offset = null;

        return (int) \Illuminate\Support\Facades\DB::table(\Illuminate\Support\Facades\DB::raw('(' . $base->toSql() . ') as sub_count'))
            ->mergeBindings($base)
            ->count();
    }

    /**
     * Eager load toàn bộ quan hệ cần thiết cho thẻ sản phẩm & JSON filter trên trang danh sách,
     * tránh N+1 query (color/config/parameter/gift/promotion + translations khi xem EN).
     */
    protected function listingRelations(): array
    {
        $isDefault = function_exists('is_default_locale') ? is_default_locale() : true;
        $relations = [
            'color' => function ($q) {
                $q->select('id', 'product_id', 'code', 'name', 'active')
                    ->with(['config' => function ($qc) {
                        $qc->select('id', 'color_id', 'name', 'slug', 'price', 'price_promotion', 'price_hssv', 'active', 'sl_inventory', 'gift_image', 'good_price');
                    }]);
            },
            'parameter' => function ($q) use ($isDefault) {
                $q->select('parameters.id', 'parameters.slug_name', 'parameters.slug_value', 'parameters.value', 'parameters.name');
                if (!$isDefault) {
                    $q->withTranslation();
                }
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
     * Cache bộ lọc Parameter (kèm child + translations) theo type/locale để tránh query lặp.
     */
    protected function cachedParameters($types)
    {
        $locale = function_exists('current_locale') ? current_locale() : 'vi';
        $isDefault = function_exists('is_default_locale') ? is_default_locale() : true;
        $key = 'page_params_' . md5(json_encode([$types, $locale]));

        return Cache::remember($key, 3600, function () use ($types, $isDefault, $locale) {
            $q = Parameter::with([
                'child' => function ($qc) use ($isDefault, $locale) {
                    $qc->orderBy('position', 'asc');
                    if (!$isDefault) {
                        $qc->withTranslation($locale);
                    }
                },
            ])->where('parent_id', 0);

            if (is_array($types)) {
                $q->whereIn('type', $types);
            } else {
                $q->where('type', $types);
            }

            if (!$isDefault) {
                $q->withTranslation($locale);
            }

            return $q->get();
        });
    }

    /**
     * Cache danh sách chi nhánh theo locale.
     */
    protected function cachedBranches()
    {
        $locale = function_exists('current_locale') ? current_locale() : 'vi';
        $isDefault = function_exists('is_default_locale') ? is_default_locale() : true;

        return Cache::remember('branch_markets_' . $locale, 3600, function () use ($isDefault, $locale) {
            $q = BranchMarket::query();
            if (!$isDefault) {
                $q->withTranslation($locale);
            }
            return $q->get();
        });
    }

    /**
     * Tìm Category theo slug; nếu chưa tạo Category riêng trong DB thì tự tạo virtual Category từ Parameter cấp cha
     * để mọi mục lớn (vd Màn hình laptop, Thiết bị văn phòng khác, Bộ nhận sóng wifi...) không bao giờ bị 404.
     */
    protected function resolveCategoryOrParameter(string $type, string $slug): ?Category
    {
        $slug = trim((string) $slug);
        if ($slug === '') {
            return null;
        }

        $category = Category::with('parameter', 'picture')
            ->withTranslation()
            ->where('type', $type)
            ->where('slug', $slug)
            ->first();

        if ($category) {
            return $category;
        }

        $param = Parameter::with(['child' => function ($qc) {
                $qc->orderBy('position', 'asc');
            }])
            ->withTranslation()
            ->where('type', $type)
            ->where('parent_id', 0)
            ->whereNotIn('slug_name', ParameterTreeResolver::SYSTEM_SLUGS)
            ->where(function ($q) use ($slug, $type) {
                $q->where('slug_value', $slug)
                    ->orWhere('slug_name', $slug)
                    ->orWhere('slug_value', $type . '-' . $slug);
            })
            ->first();

        if (!$param) {
            return null;
        }

        $label = method_exists($param, 'tr') ? ($param->tr('value') ?: $param->tr('name')) : '';
        if ($label === '') {
            $label = $param->value ?: ($param->name ?: $slug);
        }

        $virtual = new Category();
        $virtual->id = 0;
        $virtual->name = $label;
        $virtual->slug = $slug;
        $virtual->type = $type;
        $virtual->title_seo = $label . ' - Thanh Hương Technology';
        $virtual->description_seo = $label . ' chính hãng giá tốt tại Thanh Hương Technology - LaptopRe.Vn.';
        $virtual->setRelation('picture', collect());
        $param->setRelation('pivot', (object) ['section' => 2]);
        $virtual->setRelation('parameter', collect([$param]));

        return $virtual;
    }

    /**
     * Lấy đầy đủ các nhóm Parameter cấp cha (parent_id = 0) để hiển thị thẻ danh mục con ở phần đầu trang.
     */
    protected function topLevelGroupParameters(string $type, array $excludeIds = [])
    {
        $locale = function_exists('current_locale') ? current_locale() : 'vi';
        $isDefault = function_exists('is_default_locale') ? is_default_locale() : true;

        $q = Parameter::query()
            ->where('type', $type)
            ->where('parent_id', 0)
            ->whereNotIn('slug_name', ParameterTreeResolver::SYSTEM_SLUGS)
            ->orderBy('position', 'asc')
            ->orderBy('id', 'asc');

        if (!empty($excludeIds)) {
            $q->whereNotIn('id', $excludeIds);
        }
        if (!$isDefault) {
            $q->withTranslation($locale);
        }

        $res = $q->get();
        return class_exists(\App\Support\CategoryVisibility::class)
            ? \App\Support\CategoryVisibility::filterPageBrands($type, $res)
            : $res;
    }

	public function categoryTablet($slug, Request $request)
	{
        if(!$slug){
            return redirect('/may-tinh-bang');
        }
		$category = $this->resolveCategoryOrParameter('may-tinh-bang', $slug);
		if (!$category) {
			abort(404);
		}

		$parameters = $this->cachedParameters('may-tinh-bang');
		$filters = $request->except(['page', 'sort', 'category_slug']);
		$sort = (string) $request->get('sort', 'noi-bat');
		$page = max(1, (int) $request->get('page', 1));
		$limit = 20;

		$res = app(ListingFilterService::class)->queryCatalog('may-tinh-bang', $filters, $sort, $page, $limit, $category, $parameters);
		$all_products = $res['products'];
		$count_products = $res['total'];
		$remaining_products = $res['remaining'];
		$optionCounts = $res['optionCounts'];

		$branch_markets = $this->cachedBranches();
		$type = 'may-tinh-bang';
 		$new_slug = $slug;
		$brands = $this->topLevelGroupParameters('may-tinh-bang');
 		return view('laptop.laptop.categoryAll', compact('branch_markets', 'category', 'all_products', 'parameters', 'limit', 'type', 'new_slug','count_products', 'remaining_products', 'optionCounts', 'brands'));
	}
	public function categoryAccesory($slug, Request $request)
	{
        if(!$slug){
            return redirect('/phu-kien');
        }
		$category = Category::with('parameter', 'picture')->withTranslation()->where('type', 'phu-kien')->where('slug', $slug)->where('parent_id', 0)->first();
		if (!$category) {
			abort(404);
		}

		$parameters = $this->cachedParameters('phu-kien');
		$filters = $request->except(['page', 'sort', 'category_slug']);
		$sort = (string) $request->get('sort', 'noi-bat');
		$page = max(1, (int) $request->get('page', 1));
		$limit = 20;

		$res = app(\App\Services\ListingFilterService::class)->queryCatalog('phu-kien', $filters, $sort, $page, $limit, $category, $parameters);
		$all_products = $res['products'];
		$count_products = $res['total'];
		$remaining_products = $res['remaining'];
		$optionCounts = $res['optionCounts'];

		$branch_markets = $this->cachedBranches();
		$type = 'phu-kien';
 		$new_slug = $slug; 		
		$brands = \App\Support\CategoryVisibility::filterPageBrands('phu-kien', Parameter::withTranslation()->where('type', 'phu-kien')->where('display', 1)->where('parent_id', 753)->orderBy('position', 'asc')->get());
 		return view('laptop.accessory.category', compact('branch_markets', 'category', 'all_products', 'parameters', 'limit', 'type', 'new_slug','count_products', 'remaining_products', 'optionCounts', 'brands'));
	}
    
    // Hàm dành cho Danh mục máy bàn (phân trang + lọc gọn nhẹ qua ListingFilterService)
    public function categoryPC($slug, Request $request)
    {
        if (empty($slug) || $slug === '-') {
            return redirect()->route('laptop.page.searchPC');
        }
        $category = $this->resolveCategoryOrParameter('may-ban', $slug);
        if (!$category) {
            abort(404);
        }

        $child_parameter_id = 0;
        foreach ($category->parameter as $parameter) {
            if (($parameter->pivot->section ?? 2) == 2 && !in_array($parameter->slug_name, ParameterTreeResolver::SYSTEM_SLUGS, true)) {
                $child_parameter_id = $parameter->id;
            }
        }
        $child_parameter = $child_parameter_id ? Parameter::find($child_parameter_id) : null;

        $parameters = Cache::remember('pc_parameters', 3600, function () {
            return Parameter::with('child')->where('type', 'may-ban')->where('parent_id', 0)->get();
        });
        $brands = \App\Support\CategoryVisibility::filterPageBrands('may-ban', Parameter::where('type', 'may-ban')->where('display', 1)->whereNotIn('id', [465, 473, 479, 490, 990, 1086, 1078, 1129])->where('parent_id', 0)->orderBy('position', 'asc')->get());

        $activeParamGroup = app(ParameterTreeResolver::class)->resolveActiveParamGroup('may-ban', $category, $parameters);

        $filters = $request->except(['page', 'sort', 'category_slug']);
        $sort = (string) $request->get('sort', 'noi-bat');
        $page = max(1, (int) $request->get('page', 1));

        $res = app(ListingFilterService::class)->queryPC($filters, $sort, $page, 20, $category, $parameters, $activeParamGroup);
        $all_products = $res['products'];
        $count_products = $res['total'];
        $remaining_products = $res['remaining'];
        $optionCounts = $res['optionCounts'];

        $branch_markets = $this->cachedBranches();
        $type = 'may-ban';
        $new_slug = $slug;

        return view('laptop.mayban.category', compact(
            'branch_markets', 'category', 'all_products', 'parameters', 'type', 'new_slug',
            'count_products', 'remaining_products', 'optionCounts', 'brands', 'child_parameter', 'activeParamGroup'
        ));
    }

    public function searchPC(Request $request)
    {
        $parameters = Cache::remember('pc_parameters', 3600, function () {
            return Parameter::with('child')->where('type', 'may-ban')->where('parent_id', 0)->get();
        });
        $category = Cache::remember('pc_category_home', 3600, function () {
            return Category::with('picture')->where('type', 'trang-chu')->where('page', 1)->where('slug', 'may-ban')->first();
        });
        $brands = \App\Support\CategoryVisibility::filterPageBrands('may-ban', Parameter::withTranslation()->where('type', 'may-ban')->where('display', 1)->whereNotIn('id', [465, 473, 479, 490, 990, 1086, 1078, 1129])->where('parent_id', 0)->orderBy('position', 'asc')->get());

        $filters = $request->except(['page', 'sort', 'category_slug']);
        $sort = (string) $request->get('sort', 'noi-bat');
        $page = max(1, (int) $request->get('page', 1));

        $res = app(\App\Services\ListingFilterService::class)->queryPC($filters, $sort, $page, 20, null, $parameters);
        $all_products = $res['products'];
        $count_products = $res['total'];
        $remaining_products = $res['remaining'];
        $optionCounts = $res['optionCounts'];

        return view('laptop.mayban.index', compact(
            'all_products', 'parameters', 'category', 'count_products', 'remaining_products', 'optionCounts', 'brands'
        ));
    }

    public function pcFilterAjax(Request $request)
    {
        $request->merge(['type' => 'may-ban']);
        return $this->listingFilterAjax($request);
    }

    /**
     * Endpoint AJAX thống nhất (lọc + sắp xếp + phân trang 20 sản phẩm/lượt) cho mọi trang danh mục ngoài laptop.
     */
    public function listingFilterAjax(Request $request)
    {
        $allowedTypes = [
            'may-ban', 'man-hinh-may-tinh', 'phu-kien', 'linh-kien-pc',
            'linh-kien-laptop', 'thiet-bi-luu-tru', 'may-tinh-bang',
            'thiet-bi-van-phong', 'thiet-bi-mang', 'phan-mem',
            'dong-ho-thong-minh', 'hang-thanh-ly',
        ];
        $type = (string) $request->get('type', 'may-ban');
        if (!in_array($type, $allowedTypes, true)) {
            return response()->json(['html' => '', 'total' => 0, 'remaining' => 0, 'page' => 1, 'counts' => []], 400);
        }

        $catSlug = trim((string) $request->get('category_slug', ''));
        $category = $catSlug !== ''
            ? $this->resolveCategoryOrParameter($type, $catSlug)
            : null;

        $paramType = $type === 'hang-thanh-ly' ? ['ram-laptop', 'ram-desktop', 'ssd'] : $type;
        $parameters = ($type === 'may-ban')
            ? Cache::remember('pc_parameters', 3600, function () {
                return Parameter::with('child')->where('type', 'may-ban')->where('parent_id', 0)->get();
            })
            : $this->cachedParameters($paramType);

        $activeParamGroup = $category
            ? app(ParameterTreeResolver::class)->resolveActiveParamGroup($type, $category, $parameters)
            : null;

        $filters = is_array($request->get('filters')) ? $request->get('filters') : [];
        $sort = (string) $request->get('sort', 'noi-bat');
        $page = max(1, (int) $request->get('page', 1));

        $res = app(ListingFilterService::class)->queryCatalog($type, $filters, $sort, $page, 20, $category, $parameters, $activeParamGroup);

        $html = '';
        foreach ($res['products'] as $product) {
            $html .= view('laptop.mayban._card', compact('product'))->render();
        }

        return response()->json([
            'html'      => $html,
            'total'     => $res['total'],
            'remaining' => $res['remaining'],
            'page'      => $res['page'],
            'counts'    => $res['optionCounts'],
        ]);
    }

    public function categoryScreen($slug, Request $request)
    {
        if(!$slug){
            return redirect('/man-hinh-may-tinh');
        }
        $category = $this->resolveCategoryOrParameter('man-hinh-may-tinh', $slug);
        if (!$category) {
            abort(404);
        }

        $parameters = $this->cachedParameters('man-hinh-may-tinh');
        $activeParamGroup = app(ParameterTreeResolver::class)->resolveActiveParamGroup('man-hinh-may-tinh', $category, $parameters);
        $filters = $request->except(['page', 'sort', 'category_slug']);
        $sort = (string) $request->get('sort', 'noi-bat');
        $page = max(1, (int) $request->get('page', 1));

        $res = app(ListingFilterService::class)->queryCatalog('man-hinh-may-tinh', $filters, $sort, $page, 20, $category, $parameters, $activeParamGroup);
        $all_products = $res['products'];
        $count_products = $res['total'];
        $remaining_products = $res['remaining'];
        $optionCounts = $res['optionCounts'];

        $branch_markets = $this->cachedBranches();
        $type = 'man-hinh-may-tinh';
        $new_slug = $slug;
        $brands = \App\Support\CategoryVisibility::filterPageBrands('man-hinh-may-tinh', Parameter::withTranslation()->where('type', 'man-hinh-may-tinh')->where('parent_id', 641)->orderBy('position', 'asc')->get());

        return view('laptop.manhinh.category', compact(
            'branch_markets', 'category', 'all_products', 'parameters', 'type', 'new_slug',
            'count_products', 'remaining_products', 'optionCounts', 'brands', 'activeParamGroup'
        ));
    }

    public function searchScreen(Request $request)
    {
        $parameters = $this->cachedParameters('man-hinh-may-tinh');
        $category = Category::with('picture')->withTranslation()->where('type', 'trang-chu')->where('page', 1)->where('slug', 'man-hinh-may-tinh')->first();

        $filters = $request->except(['page', 'sort', 'category_slug']);
        $sort = (string) $request->get('sort', 'noi-bat');
        $page = max(1, (int) $request->get('page', 1));

        $res = app(\App\Services\ListingFilterService::class)->queryCatalog('man-hinh-may-tinh', $filters, $sort, $page, 20, null, $parameters);
        $all_products = $res['products'];
        $count_products = $res['total'];
        $remaining_products = $res['remaining'];
        $optionCounts = $res['optionCounts'];

        $brands = \App\Support\CategoryVisibility::filterPageBrands('man-hinh-may-tinh', Parameter::withTranslation()->where('type', 'man-hinh-may-tinh')->where('parent_id', 641)->orderBy('position', 'asc')->get());

        return view('laptop.manhinh.index', compact(
            'all_products', 'parameters', 'category', 'count_products', 'remaining_products', 'optionCounts', 'brands'
        ));
    }

	public function categoryDevice($slug, Request $request)
	{
        if(!$slug){
            return redirect('/thiet-bi-van-phong');
        }
		$category = $this->resolveCategoryOrParameter('thiet-bi-van-phong', $slug);
		if (!$category) {
			abort(404);
		}

		$parameters = $this->cachedParameters('thiet-bi-van-phong');
		$activeParamGroup = app(ParameterTreeResolver::class)->resolveActiveParamGroup('thiet-bi-van-phong', $category, $parameters);
		$filters = $request->except(['page', 'sort', 'category_slug']);
		$sort = (string) $request->get('sort', 'noi-bat');
		$page = max(1, (int) $request->get('page', 1));
		$limit = 20;

		$res = app(ListingFilterService::class)->queryCatalog('thiet-bi-van-phong', $filters, $sort, $page, $limit, $category, $parameters, $activeParamGroup);
		$all_products = $res['products'];
		$count_products = $res['total'];
		$remaining_products = $res['remaining'];
		$optionCounts = $res['optionCounts'];

		$branch_markets = $this->cachedBranches();
		$type = 'thiet-bi-van-phong';
 		$new_slug = $slug;
		$brands = $this->topLevelGroupParameters('thiet-bi-van-phong', [1011, 1017]);

 		return view('laptop.thietbivanphong.category', compact(
            'branch_markets', 'category', 'all_products', 'parameters', 'limit', 'type', 'new_slug',
            'count_products', 'remaining_products', 'optionCounts', 'brands', 'activeParamGroup'
        ));
	}
    
	public function categoryNetwork($slug, Request $request)
	{
        if(!$slug){
            return redirect('/thiet-bi-mang');
        }
		$category = $this->resolveCategoryOrParameter('thiet-bi-mang', $slug);
		if (!$category) {
			abort(404);
		}

		$parameters = $this->cachedParameters('thiet-bi-mang');
		$activeParamGroup = app(ParameterTreeResolver::class)->resolveActiveParamGroup('thiet-bi-mang', $category, $parameters);
		$filters = $request->except(['page', 'sort', 'category_slug']);
		$sort = (string) $request->get('sort', 'noi-bat');
		$page = max(1, (int) $request->get('page', 1));
		$limit = 20;

		$res = app(ListingFilterService::class)->queryCatalog('thiet-bi-mang', $filters, $sort, $page, $limit, $category, $parameters, $activeParamGroup);
		$all_products = $res['products'];
		$count_products = $res['total'];
		$remaining_products = $res['remaining'];
		$optionCounts = $res['optionCounts'];

		$branch_markets = $this->cachedBranches();
		$type = 'thiet-bi-mang';
 		$new_slug = $slug;
		$brands = $this->topLevelGroupParameters('thiet-bi-mang');

 		return view('laptop.thietbimang.category', compact(
            'branch_markets', 'category', 'all_products', 'parameters', 'limit', 'type', 'new_slug',
            'count_products', 'remaining_products', 'optionCounts', 'brands', 'activeParamGroup'
        ));
	}
	public function categoryStorage($slug, Request $request)
	{
        if(!$slug){
            return redirect('/thiet-bi-luu-tru');
        }
		$category = $this->resolveCategoryOrParameter('thiet-bi-luu-tru', $slug);
		if (!$category) {
			abort(404);
		}

		$parameters = $this->cachedParameters('thiet-bi-luu-tru');
		$activeParamGroup = app(ParameterTreeResolver::class)->resolveActiveParamGroup('thiet-bi-luu-tru', $category, $parameters);
		$filters = $request->except(['page', 'sort', 'category_slug']);
		$sort = (string) $request->get('sort', 'noi-bat');
		$page = max(1, (int) $request->get('page', 1));
		$limit = 20;

		$res = app(ListingFilterService::class)->queryCatalog('thiet-bi-luu-tru', $filters, $sort, $page, $limit, $category, $parameters, $activeParamGroup);
		$all_products = $res['products'];
		$count_products = $res['total'];
		$remaining_products = $res['remaining'];
		$optionCounts = $res['optionCounts'];

		$branch_markets = $this->cachedBranches();
		$type = 'thiet-bi-luu-tru';
 		$new_slug = $slug;
		$brands = $this->topLevelGroupParameters('thiet-bi-luu-tru');
		
 		return view('laptop.thietbiluutru.category', compact(
            'branch_markets', 'category', 'all_products', 'parameters', 'limit', 'type', 'new_slug',
            'count_products', 'remaining_products', 'optionCounts', 'brands', 'activeParamGroup'
        ));
	}
	public function categoryALaptop($slug, Request $request)
	{
        if(!$slug){
            return redirect('/linh-kien-laptop');
        }
		$category = $this->resolveCategoryOrParameter('linh-kien-laptop', $slug);
		if (!$category) {
			abort(404);
		}

		$parameters = $this->cachedParameters('linh-kien-laptop');
		$activeParamGroup = app(ParameterTreeResolver::class)->resolveActiveParamGroup('linh-kien-laptop', $category, $parameters);
		$filters = $request->except(['page', 'sort', 'category_slug']);
		$sort = (string) $request->get('sort', 'noi-bat');
		$page = max(1, (int) $request->get('page', 1));
		$limit = 20;

		$res = app(ListingFilterService::class)->queryCatalog('linh-kien-laptop', $filters, $sort, $page, $limit, $category, $parameters, $activeParamGroup);
		$all_products = $res['products'];
		$count_products = $res['total'];
		$remaining_products = $res['remaining'];
		$optionCounts = $res['optionCounts'];

		$branch_markets = $this->cachedBranches();
		$type = 'linh-kien-laptop';
 		$new_slug = $slug;
		$brands = $this->topLevelGroupParameters('linh-kien-laptop');

 		return view('laptop.linhkienlaptop.category', compact(
            'branch_markets', 'category', 'all_products', 'parameters', 'limit', 'type', 'new_slug',
            'count_products', 'remaining_products', 'optionCounts', 'brands', 'activeParamGroup'
        ));
	}
	public function categoryAPC($slug, Request $request)
	{
		$category = $this->resolveCategoryOrParameter('linh-kien-pc', $slug);
		if (!$category) {
			abort(404);
		}

		$parameters = $this->cachedParameters('linh-kien-pc');
		$activeParamGroup = app(ParameterTreeResolver::class)->resolveActiveParamGroup('linh-kien-pc', $category, $parameters);
		$filters = $request->except(['page', 'sort', 'category_slug']);
		$sort = (string) $request->get('sort', 'noi-bat');
		$page = max(1, (int) $request->get('page', 1));
		$limit = 20;

		$res = app(ListingFilterService::class)->queryCatalog('linh-kien-pc', $filters, $sort, $page, $limit, $category, $parameters, $activeParamGroup);
		$all_products = $res['products'];
		$count_products = $res['total'];
		$remaining_products = $res['remaining'];
		$optionCounts = $res['optionCounts'];

		$branch_markets = $this->cachedBranches();
		$type = 'linh-kien-pc';
 		$new_slug = $slug;
		$brands = $this->topLevelGroupParameters('linh-kien-pc', [843]);
 		return view('laptop.linhkienpc.category', compact(
            'branch_markets', 'category', 'all_products', 'parameters', 'limit', 'type', 'new_slug',
            'count_products', 'remaining_products', 'optionCounts', 'brands', 'activeParamGroup'
        ));
	}

	public function searchAccesory(Request $request){
		$paramUrlCount = $request->all();
		$parameters = $this->cachedParameters('phu-kien');
        $category = Category::with('picture')->withTranslation()->where('type', 'trang-chu')->where('page', 1)->where('slug', 'phu-kien')->first();

		$filters = $request->except(['page', 'sort', 'category_slug']);
		$sort = (string) $request->get('sort', 'noi-bat');
		$page = max(1, (int) $request->get('page', 1));

		$res = app(\App\Services\ListingFilterService::class)->queryCatalog('phu-kien', $filters, $sort, $page, 20, null, $parameters);
		$all_products = $res['products'];
		$count_products = $res['total'];
		$remaining_products = $res['remaining'];
		$optionCounts = $res['optionCounts'];

		$brands = \App\Support\CategoryVisibility::filterPageBrands('phu-kien', Parameter::withTranslation()->where('type', 'phu-kien')->where('display', 1)->where('parent_id', 753)->orderBy('position', 'asc')->get());

		return view('laptop.accessory.index', compact(
			'paramUrlCount', 'all_products', 'parameters', 'count_products', 'remaining_products', 'optionCounts', 'brands', 'category'
		));
	}

	public function searchTablet(Request $request){
		$paramUrlCount = $request->all();
		$parameters = $this->cachedParameters('may-tinh-bang');
		$category = Category::with('picture')->withTranslation()->where('type', 'trang-chu')->where('page', 1)->where('slug', 'may-tinh-bang')->first();

		$filters = $request->except(['page', 'sort', 'category_slug']);
		$sort = (string) $request->get('sort', 'noi-bat');
		$page = max(1, (int) $request->get('page', 1));

		$res = app(ListingFilterService::class)->queryCatalog('may-tinh-bang', $filters, $sort, $page, 20, null, $parameters);
		$all_products = $res['products'];
		$count_products = $res['total'];
		$remaining_products = $res['remaining'];
		$optionCounts = $res['optionCounts'];
		$brands = $this->topLevelGroupParameters('may-tinh-bang');

		return view('laptop.page.searchAll', compact(
			'paramUrlCount', 'all_products', 'parameters', 'category', 'count_products', 'remaining_products', 'optionCounts', 'brands'
		));
	}

	public function searchDevice(Request $request){
		$paramUrlCount = $request->all();
		$parameters = $this->cachedParameters('thiet-bi-van-phong');
		$category = Category::with('picture')->withTranslation()->where('type', 'trang-chu')->where('page', 1)->where('slug', 'thiet-bi-van-phong')->first();

		$filters = $request->except(['page', 'sort', 'category_slug']);
		$sort = (string) $request->get('sort', 'noi-bat');
		$page = max(1, (int) $request->get('page', 1));

		$res = app(ListingFilterService::class)->queryCatalog('thiet-bi-van-phong', $filters, $sort, $page, 20, null, $parameters);
		$all_products = $res['products'];
		$count_products = $res['total'];
		$remaining_products = $res['remaining'];
		$optionCounts = $res['optionCounts'];

		$brands = $this->topLevelGroupParameters('thiet-bi-van-phong', [1011, 1017]);
		return view('laptop.thietbivanphong.index', compact(
			'paramUrlCount', 'all_products', 'parameters', 'category', 'count_products', 'remaining_products', 'optionCounts', 'brands'
		));
	}

	public function searchNetwork(Request $request){
		$paramUrlCount = $request->all();
		$parameters = $this->cachedParameters('thiet-bi-mang');
		$category = Category::with('picture')->withTranslation()->where('type', 'trang-chu')->where('page', 1)->where('slug', 'thiet-bi-mang')->first();

		$filters = $request->except(['page', 'sort', 'category_slug']);
		$sort = (string) $request->get('sort', 'noi-bat');
		$page = max(1, (int) $request->get('page', 1));

		$res = app(ListingFilterService::class)->queryCatalog('thiet-bi-mang', $filters, $sort, $page, 20, null, $parameters);
		$all_products = $res['products'];
		$count_products = $res['total'];
		$remaining_products = $res['remaining'];
		$optionCounts = $res['optionCounts'];

		$brands = $this->topLevelGroupParameters('thiet-bi-mang');
		return view('laptop.thietbimang.index', compact(
			'paramUrlCount', 'all_products', 'parameters', 'category', 'count_products', 'remaining_products', 'optionCounts', 'brands'
		));
	}

	public function searchStorage(Request $request){
		$paramUrlCount = $request->all();
		$parameters = $this->cachedParameters('thiet-bi-luu-tru');
		$category = Category::with('picture')->withTranslation()->where('type', 'trang-chu')->where('page', 1)->where('slug', 'thiet-bi-luu-tru')->first();

		$filters = $request->except(['page', 'sort', 'category_slug']);
		$sort = (string) $request->get('sort', 'noi-bat');
		$page = max(1, (int) $request->get('page', 1));

		$res = app(ListingFilterService::class)->queryCatalog('thiet-bi-luu-tru', $filters, $sort, $page, 20, null, $parameters);
		$all_products = $res['products'];
		$count_products = $res['total'];
		$remaining_products = $res['remaining'];
		$optionCounts = $res['optionCounts'];
		$brands = $this->topLevelGroupParameters('thiet-bi-luu-tru');

		return view('laptop.thietbiluutru.index', compact(
			'paramUrlCount', 'all_products', 'parameters', 'category', 'count_products', 'remaining_products', 'optionCounts', 'brands'
		));
	}

	public function searchAPC(Request $request){
		$paramUrlCount = $request->all();
		$parameters = $this->cachedParameters('linh-kien-pc');
		$category = Category::with('picture')->withTranslation()->where('type', 'trang-chu')->where('page', 1)->where('slug', 'linh-kien-pc')->first();

		$filters = $request->except(['page', 'sort', 'category_slug']);
		$sort = (string) $request->get('sort', 'noi-bat');
		$page = max(1, (int) $request->get('page', 1));

		$res = app(ListingFilterService::class)->queryCatalog('linh-kien-pc', $filters, $sort, $page, 20, null, $parameters);
		$all_products = $res['products'];
		$count_products = $res['total'];
		$remaining_products = $res['remaining'];
		$optionCounts = $res['optionCounts'];

		$brands = $this->topLevelGroupParameters('linh-kien-pc', [843]);
		return view('laptop.linhkienpc.index', compact(
			'paramUrlCount', 'all_products', 'parameters', 'category', 'count_products', 'remaining_products', 'optionCounts', 'brands'
		));
	}

	public function searchALaptop(Request $request){
		$paramUrlCount = $request->all();
		$parameters = $this->cachedParameters('linh-kien-laptop');
		$category = Category::with('picture')->withTranslation()->where('type', 'trang-chu')->where('page', 1)->where('slug', 'linh-kien-laptop')->first();

		$filters = $request->except(['page', 'sort', 'category_slug']);
		$sort = (string) $request->get('sort', 'noi-bat');
		$page = max(1, (int) $request->get('page', 1));

		$res = app(ListingFilterService::class)->queryCatalog('linh-kien-laptop', $filters, $sort, $page, 20, null, $parameters);
		$all_products = $res['products'];
		$count_products = $res['total'];
		$remaining_products = $res['remaining'];
		$optionCounts = $res['optionCounts'];

		$brands = $this->topLevelGroupParameters('linh-kien-laptop');

		return view('laptop.linhkienlaptop.index', compact(
			'paramUrlCount', 'all_products', 'parameters', 'category', 'count_products', 'remaining_products', 'optionCounts', 'brands'
		));
	}

	public function categorySoft($slug, Request $request)
	{
        if(!$slug){
            return redirect('/phan-mem');
        }
		$category = Category::with('parameter', 'picture')->withTranslation()->where('slug', 'like', $slug)->where('type', 'like', 'phan-mem')->first();
		if (!$category) {
			abort(404);
		}

		$parameters = $this->cachedParameters('phan-mem');
		$filters = $request->except(['page', 'sort', 'category_slug']);
		$sort = (string) $request->get('sort', 'noi-bat');
		$page = max(1, (int) $request->get('page', 1));
		$limit = 20;

		$res = app(\App\Services\ListingFilterService::class)->queryCatalog('phan-mem', $filters, $sort, $page, $limit, $category, $parameters);
		$all_products = $res['products'];
		$count_products = $res['total'];
		$remaining_products = $res['remaining'];
		$optionCounts = $res['optionCounts'];

		$branch_markets = $this->cachedBranches();
		$type = 'phan-mem';
 		$new_slug = $slug;
		$brands = \App\Support\CategoryVisibility::filterPageBrands('phan-mem', Category::withTranslation()->where('type', 'phan-mem')->where('page', 1)->get());

 		return view('laptop.phanmem.category', compact('branch_markets', 'category', 'all_products', 'parameters', 'limit', 'type', 'new_slug','count_products', 'remaining_products', 'optionCounts', 'brands'));
	}

	public function hssv(Request $request)
	{
		$currentPath = request()->path();

		// 3. Kiểm tra đường dẫn chính xác và set biến $slug tương ứng
		if ($currentPath === 'phan-mem-hoc-sinh-sinh-vien') {
			$slug = 'hoc-sinh-sinh-vien';
		} elseif ($currentPath === 'phan-mem-doanh-nghiep') {
			$slug = 'doanh-nghiep';
		}else{
			return redirect('/phan-mem');
		}
		$category = Category::with('parameter', 'picture')->withTranslation()->where('slug', 'like', $slug)->where('type', 'like', 'phan-mem')->first();
		if (!$category) {
			return redirect('/phan-mem');
		}

		$all_products = Product::with($this->listingRelations())
			->join('colors', 'products.id', '=', 'colors.product_id')
			->join('configs', 'colors.id', '=', 'configs.color_id')
			->select(
			'colors.product_id as id', 'products.name', 'products.slug', 'products.type', 'products.picture', 'products.active', 'products.flash_sale', 'products.condition', 'colors.code', 'colors.id as color_id', 'configs.price', 'configs.price_promotion', 'config_public_1', 'config_public_2', 'config_public_3', 'config_public_4', 'config_public_5', 'condition', 'event', 'point_review', 'count_review', 'promo', 'status'
			)
			// ->whereHas('category', function ($q) use ($slug) {
			// 	$q->where('slug', 'like', '%' . $slug . '%');
			// })
			->where('type', 'like', 'phan-mem')->where('products.active', 1)
            ->where('configs.active', 1)
			->groupBy('products.id');
        $limit = 20;
		foreach ($category->parameter as $key => $parameter) {
			if ($parameter->pivot->section == 2) {
				//Flash sale
				if ($parameter->slug_name == 'flash-sale') {
					if ($parameter->slug_value < 2) {
						$all_products = $all_products->where('flash_sale', $parameter->slug_value);
					}
				} elseif ($parameter->slug_name == 'sap-xep-theo') {
					$order = $parameter->slug_value;
				} elseif ($parameter->slug_name == 'sap-xep-thu-tu') {
					$by = $parameter->slug_value;
				} elseif ($parameter->slug_name == 'gioi-han') {
					$limit = $parameter->slug_value;
				} else {
					$all_products = $all_products->whereHas('parameter', function ($q) use ($parameter) {

						$q->where('slug_value', 'like', '%' . $parameter->slug_value . '%');
					});
				}
			}
		}
		$page = 1;
		if ($request->has('page')) {
			$page = $request->get('page');
		}
		$count_products = $this->countProductsQuery($all_products);
		$all_products = $all_products->orderByRaw('status = 0, status')->orderBy('condition', 'desc')->get();

		$parameters = $this->cachedParameters('phan-mem');

		$branch_markets = $this->cachedBranches();
		$type = 'phan-mem';
 		$new_slug = $slug;
		$brands = \App\Support\CategoryVisibility::filterPageBrands('phan-mem', Category::withTranslation()->where('type', 'phan-mem')->where('page', 1)->get());

 		return view('laptop.phanmem.hssv', compact('branch_markets', 'category', 'all_products', 'parameters', 'limit', 'type', 'new_slug','count_products', 'brands'));
	}

	public function searchSoft(Request $request){
		$paramUrlCount = $request->all();
		$parameters = $this->cachedParameters('phan-mem');
		$category = Category::with('picture')->withTranslation()->where('type', 'trang-chu')->where('page', 1)->where('slug', 'phan-mem')->first();

		$filters = $request->except(['page', 'sort', 'category_slug']);
		$sort = (string) $request->get('sort', 'noi-bat');
		$page = max(1, (int) $request->get('page', 1));

		$res = app(\App\Services\ListingFilterService::class)->queryCatalog('phan-mem', $filters, $sort, $page, 20, null, $parameters);
		$all_products = $res['products'];
		$count_products = $res['total'];
		$remaining_products = $res['remaining'];
		$optionCounts = $res['optionCounts'];

		$brands = \App\Support\CategoryVisibility::filterPageBrands('phan-mem', Category::withTranslation()->where('type', 'phan-mem')->where('page', 1)->get());

		return view('laptop.phanmem.index', compact(
			'paramUrlCount', 'all_products', 'parameters', 'category', 'count_products', 'remaining_products', 'optionCounts', 'brands'
		));
	}

	public function categorySmartWatch($slug, Request $request)
	{
        if(!$slug){
            return redirect('/dong-ho-thong-minh');
        }
		$category = Category::with('parameter', 'picture')->withTranslation()->where('slug', 'like', $slug)->where('type', 'like', 'dong-ho-thong-minh')->first();
		if (!$category) {
			abort(404);
		}

		$parameters = $this->cachedParameters('dong-ho-thong-minh');
		$filters = $request->except(['page', 'sort', 'category_slug']);
		$sort = (string) $request->get('sort', 'noi-bat');
		$page = max(1, (int) $request->get('page', 1));
		$limit = 20;

		$res = app(\App\Services\ListingFilterService::class)->queryCatalog('dong-ho-thong-minh', $filters, $sort, $page, $limit, $category, $parameters);
		$all_products = $res['products'];
		$count_products = $res['total'];
		$remaining_products = $res['remaining'];
		$optionCounts = $res['optionCounts'];

		$branch_markets = $this->cachedBranches();
		$type = 'dong-ho-thong-minh';
 		$new_slug = $slug;
		$brands = \App\Support\CategoryVisibility::filterPageBrands('dong-ho-thong-minh', Category::withTranslation()->where('type', 'dong-ho-thong-minh')->where('page', 1)->get());

 		return view('laptop.dongho.category', compact('branch_markets', 'category', 'all_products', 'parameters', 'limit', 'type', 'new_slug','count_products', 'remaining_products', 'optionCounts', 'brands'));
	}

	public function searchSmartWatch(Request $request){
		$paramUrlCount = $request->all();
		$parameters = $this->cachedParameters('dong-ho-thong-minh');
		$category = Category::with('picture')->withTranslation()->where('type', 'trang-chu')->where('page', 1)->where('slug', 'dong-ho-thong-minh')->first();

		$filters = $request->except(['page', 'sort', 'category_slug']);
		$sort = (string) $request->get('sort', 'noi-bat');
		$page = max(1, (int) $request->get('page', 1));

		$res = app(\App\Services\ListingFilterService::class)->queryCatalog('dong-ho-thong-minh', $filters, $sort, $page, 20, null, $parameters);
		$all_products = $res['products'];
		$count_products = $res['total'];
		$remaining_products = $res['remaining'];
		$optionCounts = $res['optionCounts'];

		$brands = \App\Support\CategoryVisibility::filterPageBrands('dong-ho-thong-minh', Category::withTranslation()->where('type', 'dong-ho-thong-minh')->where('page', 1)->get());

		return view('laptop.dongho.index', compact(
			'paramUrlCount', 'all_products', 'parameters', 'category', 'count_products', 'remaining_products', 'optionCounts', 'brands'
		));
	}
	

	public function categoryThanhLy($slug, Request $request)
	{
        if(!$slug){
            return redirect('/hang-thanh-ly');
        }
		$category = Category::with('parameter', 'picture')->withTranslation()->where('slug', 'like', $slug)->where('type', 'like', 'hang-thanh-ly')->first();
		if (!$category) {
			abort(404);
		}

		$all_products = Product::with($this->listingRelations())
			->join('colors', 'products.id', '=', 'colors.product_id')
			->join('configs', 'colors.id', '=', 'configs.color_id')
			->select(
			'colors.product_id as id', 'products.name', 'products.slug', 'products.type', 'products.picture', 'products.active', 'products.flash_sale', 'products.condition', 'colors.code', 'colors.id as color_id', 'configs.price', 'configs.price_promotion', 'config_public_1', 'config_public_2', 'config_public_3', 'config_public_4', 'config_public_5', 'condition', 'event', 'point_review', 'count_review', 'promo', 'status'
			)
			// ->whereHas('category', function ($q) use ($slug) {
			// 	$q->where('slug', 'like', '%' . $slug . '%');
			// })
			->whereIn('type', ['ram-laptop', 'ram-desktop', 'ssd'])->where('products.active', 1)
            ->where('configs.active', 1)
			->groupBy('products.id');
        $limit = 20;
		foreach ($category->parameter as $key => $parameter) {
			if ($parameter->pivot->section == 2) {
				//Flash sale
				if ($parameter->slug_name == 'flash-sale') {
					if ($parameter->slug_value < 2) {
						$all_products = $all_products->where('flash_sale', $parameter->slug_value);
					}
				} elseif ($parameter->slug_name == 'sap-xep-theo') {
					$order = $parameter->slug_value;
				} elseif ($parameter->slug_name == 'sap-xep-thu-tu') {
					$by = $parameter->slug_value;
				} elseif ($parameter->slug_name == 'gioi-han') {
					$limit = $parameter->slug_value;
				} else {
					$all_products = $all_products->whereHas('parameter', function ($q) use ($parameter) {

						$q->where('slug_value', 'like', '%' . $parameter->slug_value . '%');
					});
				}
			}
		}
		$page = 1;
		if ($request->has('page')) {
			$page = $request->get('page');
		}
		$count_products = $this->countProductsQuery($all_products);
		$all_products = $all_products->orderByRaw('status = 0, status')->orderBy('condition', 'desc')->limit($limit)->offset(($page - 1) * $limit)->get();

		$parameters = $this->cachedParameters('dong-ho-thong-minh');

		$branch_markets = $this->cachedBranches();
		$type = 'dong-ho-thong-minh';
 		$new_slug = $slug;
		$brands = \App\Support\CategoryVisibility::filterPageBrands('dong-ho-thong-minh', Category::withTranslation()->where('type', 'dong-ho-thong-minh')->where('page', 1)->get());

 		return view('laptop.thanhly.category', compact('branch_markets', 'category', 'all_products', 'parameters', 'limit', 'type', 'new_slug','count_products', 'brands'));
	}

	public function searchThanhLy(Request $request){
		$paramUrlCount = $request->all();
		$parameters = $this->cachedParameters(['ram-laptop', 'ram-desktop', 'ssd']);
		$category = Category::with('picture')->withTranslation()->where('type', 'trang-chu')->where('page', 1)->where('slug', 'hang-thanh-ly')->first();

		$filters = $request->except(['page', 'sort', 'category_slug']);
		$sort = (string) $request->get('sort', 'noi-bat');
		$page = max(1, (int) $request->get('page', 1));

		$res = app(\App\Services\ListingFilterService::class)->queryCatalog('hang-thanh-ly', $filters, $sort, $page, 20, null, $parameters);
		$all_products = $res['products'];
		$count_products = $res['total'];
		$remaining_products = $res['remaining'];
		$optionCounts = $res['optionCounts'];

		$brands = \App\Support\CategoryVisibility::filterPageBrands('hang-thanh-ly', Category::withTranslation()->whereIn('type', ['ram-laptop', 'ram-desktop', 'ssd'])->where('page', 1)->get());
		return view('laptop.thanhly.index', compact(
			'paramUrlCount', 'all_products', 'parameters', 'category', 'count_products', 'remaining_products', 'optionCounts', 'brands'
		));
	}
}
