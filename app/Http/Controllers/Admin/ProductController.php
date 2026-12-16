<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Model\Product;
use App\Model\Category;
use App\Model\Color;
use App\Model\ColorPicture;
use App\Model\Config;
use App\Model\ColorProduct;
use App\Model\Promotion;
use App\Model\PromotionProduct;
use App\Model\Gift;
use App\Model\GiftProduct;
use App\Model\CategoryProduct;
use App\Model\Review;
use App\Model\Parameter;
use App\Model\ProductProduct;
use App\Model\ParameterProduct;
use App\Model\Policy;
use App\Model\PolicyProduct;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ExportProduct;
use Intervention\Image\ImageManagerStatic as Image;
use Illuminate\Support\Facades\DB;
use Auth;

class ProductController extends Controller
{
    /**
     * Subquery tổng hợp tồn kho (sl_inventory) theo từng sản phẩm
     */
    protected function inventorySubquery()
    {
        return DB::table('colors')
            ->join('configs', 'configs.color_id', '=', 'colors.id')
            ->select(
                'colors.product_id',
                DB::raw('MAX(COALESCE(configs.sl_inventory, 0)) as max_qty'),
                DB::raw('SUM(CASE WHEN configs.active = 1 AND configs.sl_inventory > 0 THEN configs.sl_inventory ELSE 0 END) as sum_qty')
            )
            ->groupBy('colors.product_id');
    }

    /**
     * Query chung cho tất cả danh mục sản phẩm trong Admin:
     * - Ưu tiên vùng sản phẩm mới chưa xếp vị trí (is_positioned = 0) lên đầu
     * - Sắp xếp theo vị trí (condition DESC, id DESC) — đồng bộ kéo thả & tồn kho cao
     * - Giữ đầy đủ bộ lọc hiện có + thêm lọc tồn kho & số dòng/trang
     */
    protected function queryProductsByType(Request $request, $types, callable $extraScope = null)
    {
        $types = is_array($types) ? $types : [$types];
        $invSub = $this->inventorySubquery();

        $baseQuery = Product::query()
            ->leftJoinSub($invSub, 'inv', function ($join) {
                $join->on('inv.product_id', '=', 'products.id');
            })
            ->leftJoin('product_translations as pt_en', function ($join) {
                $join->on('pt_en.product_id', '=', 'products.id')
                     ->where('pt_en.locale', '=', 'en');
            })
            ->whereIn('products.type', $types);

        if ($extraScope) {
            $extraScope($baseQuery);
        }

        // Thống kê nhanh cho thanh tóm tắt (không bị ảnh hưởng bởi filter trang hiện tại)
        $statsRow = (clone $baseQuery)->selectRaw("
            COUNT(*) as total_count,
            SUM(CASE WHEN products.is_positioned = 0 THEN 1 ELSE 0 END) as unplaced_count,
            SUM(CASE WHEN COALESCE(inv.max_qty, 0) > 0 THEN 1 ELSE 0 END) as stocked_count,
            SUM(CASE WHEN COALESCE(inv.max_qty, 0) <= 0 THEN 1 ELSE 0 END) as out_of_stock_count,
            SUM(CASE WHEN (pt_en.name IS NOT NULL AND TRIM(pt_en.name) != '') OR (pt_en.detail IS NOT NULL AND TRIM(pt_en.detail) != '') THEN 1 ELSE 0 END) as en_count
        ")->first();

        $query = (clone $baseQuery)
            ->with(['color.config'])
            ->select(
                'products.*',
                DB::raw('COALESCE(inv.max_qty, 0) as max_qty'),
                DB::raw('COALESCE(inv.sum_qty, 0) as sum_qty'),
                DB::raw('pt_en.name as en_name'),
                DB::raw("CASE WHEN (pt_en.name IS NOT NULL AND TRIM(pt_en.name) != '') OR (pt_en.detail IS NOT NULL AND TRIM(pt_en.detail) != '') THEN 1 ELSE 0 END as has_en")
            );

        if ($request->filled('active') && $request->active !== '') {
            $query->where('products.active', $request->active);
        }
        if ($request->filled('status') && $request->status !== '') {
            $query->where('products.status', $request->status);
        }
        if ($request->filled('name')) {
            $keyword = trim((string) $request->name);
            $looksLikeSkuCode = ($keyword !== '' && strpos($keyword, ' ') === false && strlen($keyword) >= 4
                && preg_match('/[A-Za-z]/', $keyword) && preg_match('/\d/', $keyword));

            $exactApplied = false;
            if ($looksLikeSkuCode) {
                $escapedRegex = preg_replace('/([\\\\^$.|?*+()\\[\\]{}])/', '\\\\$1', $keyword);
                $boundaryPattern = '(^|[^A-Za-z0-9])' . $escapedRegex . '([^A-Za-z0-9]|$)';
                $lowerKeyword = mb_strtolower($keyword, 'UTF-8');

                $exactScope = function ($q) use ($lowerKeyword, $boundaryPattern) {
                    $q->where('products.name', 'REGEXP', $boundaryPattern)
                      ->orWhereHas('color.config', function ($q_config) use ($lowerKeyword, $boundaryPattern) {
                          $q_config->whereRaw('LOWER(TRIM(COALESCE(masanpham, ""))) = ?', [$lowerKeyword])
                                   ->orWhere('masanpham', 'REGEXP', $boundaryPattern)
                                   ->orWhere('name', 'REGEXP', $boundaryPattern);
                      });
                };

                if ((clone $query)->where($exactScope)->exists()) {
                    $query->where($exactScope);
                    $exactApplied = true;
                }
            }

            if (!$exactApplied) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('products.name', 'like', '%' . $keyword . '%')
                      ->orWhereHas('color.config', function ($q_config) use ($keyword) {
                          $q_config->where('name', 'like', '%' . $keyword . '%')
                                   ->orWhere('masanpham', 'like', '%' . $keyword . '%');
                      });
                });
            }
        }
        if ($request->filled('slug_value')) {
            $slugValue = $request->slug_value;
            $query->whereHas('parameter', function ($q) use ($slugValue) {
                $q->where('slug_value', 'like', '%' . $slugValue . '%');
            });
        }
        if ($request->filled('box')) {
            $box = $request->box;
            $query->whereHas('parameter', function ($q) use ($box) {
                $q->where('slug_value', 'like', '%' . $box . '%');
            });
        }
        if ($request->stock_filter === 'in_stock') {
            $query->whereRaw('COALESCE(inv.max_qty, 0) > 0');
        } elseif ($request->stock_filter === 'out_of_stock') {
            $query->whereRaw('COALESCE(inv.max_qty, 0) <= 0');
        } elseif ($request->stock_filter === 'unplaced') {
            $query->where('products.is_positioned', 0);
        }
        if ($request->en_filter === 'has_en') {
            $query->whereRaw("((pt_en.name IS NOT NULL AND TRIM(pt_en.name) != '') OR (pt_en.detail IS NOT NULL AND TRIM(pt_en.detail) != ''))");
        } elseif ($request->en_filter === 'missing_en') {
            $query->whereRaw("((pt_en.name IS NULL OR TRIM(pt_en.name) = '') AND (pt_en.detail IS NULL OR TRIM(pt_en.detail) = ''))");
        }

        $perPage = (int) $request->input('per_page', 20);
        if (!in_array($perPage, [20, 50, 100], true)) {
            $perPage = 20;
        }

        $items = $query
            ->orderBy('products.is_positioned', 'asc')
            ->orderBy('products.condition', 'desc')
            ->orderBy('products.id', 'desc')
            ->paginate($perPage);

        return [
            'items' => $items,
            'stats' => [
                'total' => (int) ($statsRow->total_count ?? 0),
                'unplaced' => (int) ($statsRow->unplaced_count ?? 0),
                'stocked' => (int) ($statsRow->stocked_count ?? 0),
                'out_of_stock' => (int) ($statsRow->out_of_stock_count ?? 0),
                'en_count' => (int) ($statsRow->en_count ?? 0),
            ],
        ];
    }

    public function laptop(Request $request)
    {
        $brands = Auth::user()->brand->where('type', 0);
        $type_product = 'laptop';

        if (!Auth::user()->isAdminOrSuper() && Auth::user()->brand->count() == 0) {
            $laptops = collect();
            $stats = ['total' => 0, 'unplaced' => 0, 'stocked' => 0, 'out_of_stock' => 0];
            return view('admin.product.laptop', compact('laptops', 'type_product', 'stats'));
        }

        $result = $this->queryProductsByType($request, ['laptop'], function ($q) use ($brands) {
            if (!Auth::user()->isAdminOrSuper() && Auth::user()->role == 2 && Auth::user()->brand->count()) {
                $q->where(function ($sub) use ($brands) {
                    $first = true;
                    foreach ($brands as $brand) {
                        if ($first) {
                            $sub->where('products.name', 'like', '%' . $brand->name . '%');
                            $first = false;
                        } else {
                            $sub->orWhere('products.name', 'like', '%' . $brand->name . '%');
                        }
                    }
                });
            }
        });

        $laptops = $result['items'];
        $stats = $result['stats'];
        return view('admin.product.laptop', compact('laptops', 'type_product', 'stats'));
    }

    public function accessory(Request $request)
    {
        if (!Auth::user()->isAdminOrSuper() && !Auth::user()->brand->where('slug', 'accessory')->first()) {
            return redirect()->route('admin.product.laptop');
        }
        $result = $this->queryProductsByType($request, ['phu-kien']);
        $accessories = $result['items'];
        $stats = $result['stats'];
        return view('admin.product.accessory', compact('accessories', 'stats'));
    }

    public function pc(Request $request)
    {
        if (!Auth::user()->isAdminOrSuper() && !Auth::user()->brand->where('slug', 'pc')->first()) {
            return redirect()->route('admin.product.laptop');
        }
        $result = $this->queryProductsByType($request, ['may-ban']);
        $pcs = $result['items'];
        $stats = $result['stats'];
        return view('admin.product.pc', compact('pcs', 'stats'));
    }

    public function screen(Request $request)
    {
        $result = $this->queryProductsByType($request, ['man-hinh-may-tinh']);
        $screens = $result['items'];
        $stats = $result['stats'];
        return view('admin.product.screen', compact('screens', 'stats'));
    }

    public function tablet(Request $request)
    {
        if (!Auth::user()->isAdminOrSuper() && !Auth::user()->brand->where('slug', 'tablet')->first()) {
            return redirect()->route('admin.product.laptop');
        }
        $result = $this->queryProductsByType($request, ['may-tinh-bang']);
        $tablets = $result['items'];
        $stats = $result['stats'];
        return view('admin.product.tablet', compact('tablets', 'stats'));
    }

    public function device(Request $request)
    {
        if (!Auth::user()->isAdminOrSuper() && !Auth::user()->brand->where('slug', 'device')->first()) {
            return redirect()->route('admin.product.laptop');
        }
        $result = $this->queryProductsByType($request, ['thiet-bi-van-phong']);
        $devices = $result['items'];
        $stats = $result['stats'];
        return view('admin.product.device', compact('devices', 'stats'));
    }

    public function network(Request $request)
    {
        if (!Auth::user()->isAdminOrSuper() && !Auth::user()->brand->where('slug', 'network')->first()) {
            return redirect()->route('admin.product.laptop');
        }
        $result = $this->queryProductsByType($request, ['thiet-bi-mang']);
        $networks = $result['items'];
        $stats = $result['stats'];
        return view('admin.product.network', compact('networks', 'stats'));
    }

    public function storage(Request $request)
    {
        $result = $this->queryProductsByType($request, ['thiet-bi-luu-tru']);
        $storages = $result['items'];
        $stats = $result['stats'];
        return view('admin.product.storage', compact('storages', 'stats'));
    }

    public function a_pc(Request $request)
    {
        if (!Auth::user()->isAdminOrSuper() && !Auth::user()->brand->where('slug', 'a_pc')->first()) {
            return redirect()->route('admin.product.laptop');
        }
        $result = $this->queryProductsByType($request, ['linh-kien-pc']);
        $apcs = $result['items'];
        $stats = $result['stats'];
        return view('admin.product.a-pc', compact('apcs', 'stats'));
    }

    public function a_laptop(Request $request)
    {
        if (!Auth::user()->isAdminOrSuper() && !Auth::user()->brand->where('slug', 'a_laptop')->first()) {
            return redirect()->route('admin.product.laptop');
        }
        $result = $this->queryProductsByType($request, ['linh-kien-laptop']);
        $alaptops = $result['items'];
        $stats = $result['stats'];
        return view('admin.product.a-laptop', compact('alaptops', 'stats'));
    }

    public function phanmem(Request $request)
    {
        $result = $this->queryProductsByType($request, ['phan-mem']);
        $phanmems = $result['items'];
        $stats = $result['stats'];
        return view('admin.product.phanmem', compact('phanmems', 'stats'));
    }

    public function dongho(Request $request)
    {
        $result = $this->queryProductsByType($request, ['dong-ho-thong-minh']);
        $donghos = $result['items'];
        $stats = $result['stats'];
        return view('admin.product.dongho', compact('donghos', 'stats'));
    }

    public function mobile(Request $request)
    {
        $result = $this->queryProductsByType($request, ['dien-thoai']);
        $mobiles = $result['items'];
        $stats = $result['stats'];
        return view('admin.product.mobile', compact('mobiles', 'stats'));
    }

    public function ramlaptop(Request $request)
    {
        $result = $this->queryProductsByType($request, ['ram-laptop', 'ram-desktop', 'ssd', 'hang-thanh-ly']);
        $ramlaptops = $result['items'];
        $stats = $result['stats'];
        return view('admin.product.ramlaptop', compact('ramlaptops', 'stats'));
    }

	public function getAdd()
	{
		$categories = Category::orderBy('id', 'desc')->get();
		return view('admin.product.add', compact('categories'));
	}

	public function postAdd(Request $request)
	{
		$request->validate([
			'name' => 'required',
		], [
			'name.required' => 'Bạn cần nhập tên sản phẩm',
		]);
        
		$product = new Product();
		$product->name = $request->name;
		$product->slug = str_slug($request->name);
		$product->type = $request->type;
		$product->category_id = $request->category_id;
		$product->condition = ((int) Product::where('type', $request->type)->max('condition')) + 10;
		$product->is_positioned = 0;

		$product->save();
		if ($product->type == 'man-hinh-may-tinh') {
			$route = route('admin.product.screen');
		} elseif ($product->type == 'laptop') {
			$route = route('admin.product.laptop');
		} elseif ($product->type == 'may-ban') {
			$route = route('admin.product.pc');
		} elseif ($product->type == 'may-tinh-bang') {
			$route = route('admin.product.tablet');
		} elseif ($product->type == 'thiet-bi-mang') {
			$route = route('admin.product.network');
		} elseif ($product->type == 'thiet-bi-luu-tru') {
			$route = route('admin.product.storage');
		} elseif ($product->type == 'phu-kien') {
			$route = route('admin.product.accessory');
		} elseif ($product->type == 'linh-kien-laptop') {
			$route = route('admin.product.a-laptop');
		} elseif ($product->type == 'thiet-bi-van-phong') {
			$route = route('admin.product.device');
		} elseif ($product->type == 'phan-mem') {
			$route = route('admin.product.phanmem');
		} elseif ($product->type == 'dong-ho-thong-minh') {
			$route = route('admin.product.dongho');
		} elseif ($product->type == 'dien-thoai') {
			$route = route('admin.product.mobile');
		} elseif (in_array($product->type, ['ram-laptop', 'ram-desktop', 'ssd', 'hang-thanh-ly'])) {
			$route = route('admin.product.ramlaptop');
		} else {
			$route = route('admin.product.a-pc');
		}
		return redirect($route)->with('msg', 'Thêm sản phẩm thành công. Sản phẩm mới đang ở khu vực Chưa xếp vị trí trên cùng để bạn kéo thả hoặc xếp mặc định.');
	}

	public function getEdit($id)
	{
	    if(!Auth::user()->isAdminOrSuper()){
	        if(Auth::user()->role == 1 || Auth::user()->active != 1){
	            return redirect(route('admin.product.laptop'))->with('error', 'Bạn không có quyền truy cập');
	        }
	    }
		$product = Product::find($id);
		if (!$product) {
			return redirect()->back()->with('error', 'Không tồn tại sản phẩm trên');
		}
		$categories = Category::orderBy('id', 'desc')->get();
		$parameters = Parameter::orderBy('id', 'desc')->where('parent_id', 0)->where('type', 'like', '%'.$product->type.'%')->get();
		$promotions = Promotion::whereNotIn('id', PromotionProduct::select('promotion_id')->where('product_id', $id))->get();
		$gifts = Gift::whereNotIn('id', GiftProduct::select('gift_id')->where('product_id', $id))->get();
		$all_products = Product::whereNotIn('id', ProductProduct::select('products_id')->where('products_id', $id))->get();
		$questions = Policy::all();
		return view('admin.product.edit', compact('categories', 'product', 'promotions', 'gifts', 'parameters', 'all_products', 'questions'));
	}

	public function getEditAccessory($id)
	{
		$product = Product::find($id);
		if (!$product) {
			return redirect()->back()->with('error', 'Không tồn tại sản phẩm trên');
		}
		$categories = Category::orderBy('id', 'desc')->get();
		$promotions = Promotion::whereNotIn('id', PromotionProduct::select('promotion_id')->where('product_id', $id))->get();
		$gifts = Gift::whereNotIn('id', GiftProduct::select('gift_id')->where('product_id', $id))->get();
		return view('admin.product.edit-accessory', compact('categories', 'product', 'promotions', 'gifts'));
	}

	public function postEdit(Request $request, $id)
	{
		$request->session()->flash('edit', true);
		$product = Product::find($id);
		if (!$product) {
			return redirect()->back()->with('error', 'Không tồn tại sản phẩm có id = ' . $id);
		}
		$product->detail = \App\Support\AppleProseNormalizer::normalize($request->detail, (string) $product->name);
		$product->param = $request->param;
		$product->flash_sale = $request->flash_sale;
		$product->telephone_id = $request->telephone_id;
		$product->category_id = $request->category_id;
		$product->config_public_1 = $request->config_public_1;
		$product->config_public_2 = $request->config_public_2;
		$product->config_public_3 = $request->config_public_3;
		$product->config_public_4 = $request->config_public_4;
		$product->config_public_5 = $request->config_public_5;
		$product->promo = $request->promo;
		$product->event = $request->event;
		$cats = CategoryProduct::where('product_id', $id)->get();
		foreach ($cats as $item) {
			$item->delete();
		}
		if ($request->category) {
			foreach ($request->category as $cat) {
				$category = new CategoryProduct();
				$category->product_id = $id;
				$category->category_id = $cat;
				$category->save();
			}
		}
		if ($request->file('picture')) {
			$imageService = app(\App\Services\ImageUploadService::class);
			if ($product->picture) {
				$imageService->deleteIfLocal($product->picture, true);
			}

			$icon = $request->file('picture');
			$filename = $imageService->storeUploaded($icon, 'picture', [
				'profile' => 'avatar',
				'prefix'  => 'picture',
				'max_kb'  => 250,
			]);
			$product->picture = $filename;
			$product->resize_picture = $filename;
			$imageService->createProductThumbnail($filename, 700, 110);
		}

		$product->update();
		
		return redirect('/admin/product/edit/' . $id . '#edit')->with('success', 'Sửa sản phẩm thành công');
		
	}

	public function postSeoEdit(Request $request, $id)
	{
		$request->session()->flash('seoEdit', true);
		$request->validate([
			'name' => 'required',
			'slug' => 'unique:products,slug,' . $id,
		], [
			'name.required' => 'Bạn cần nhập tên sản phẩm',
			'slug.unique' => 'Đường dẫn đã trùng với 1 sản phẩm khác',
		]);

		$product = Product::find($id);
		if (!$product) {
			return redirect()->back()->with('error', 'Không tồn tại sản phẩm có id = ' . $id);
		}
		$product->name = $request->name;
		$product->slug = $request->slug;
		if (!$request->slug) {
			$product->slug = str_slug($request->name);
		}
		$product->header = $request->header;
		$product->keyword = $request->keyword;
		$product->point_review = $request->point_review;
		$product->count_review = $request->count_review;
		$product->min_price = $request->min_price;
		$product->max_price = $request->max_price;
		$product->description = $request->description;

		$product->update();

		return redirect('/admin/product/edit/' . $id . '#seoEdit')->with('success', 'Sửa sản phẩm thành công');
	}

	/**
	 * Lưu nội dung Tiếng Anh (EN) trực tiếp từ trang Sửa sản phẩm
	 */
	public function postEnEdit(Request $request, $id)
	{
		$request->session()->flash('enEdit', true);
		$product = Product::find($id);
		if (!$product) {
			return redirect()->back()->with('error', 'Không tồn tại sản phẩm có id = ' . $id);
		}

		$enName = trim((string) $request->input('en_name', ''));
		$enSlug = trim((string) $request->input('en_slug', ''));
		if ($enSlug === '' && $enName !== '') {
			$enSlug = \Illuminate\Support\Str::slug($enName);
		}

		$trans = \App\Model\ProductTranslation::firstOrNew([
			'product_id' => $product->id,
			'locale'     => 'en',
		]);
		$trans->name            = $enName ?: null;
		$trans->slug            = $enSlug ?: null;
		$trans->header          = $request->input('en_header');
		$trans->keyword         = $request->input('en_keyword');
		$trans->description     = $request->input('en_description');
		$trans->promo           = $request->input('en_promo');
		$trans->event           = $request->input('en_event');
		$trans->config_public_1 = $request->input('en_config_public_1');
		$trans->config_public_2 = $request->input('en_config_public_2');
		$trans->config_public_3 = $request->input('en_config_public_3');
		$trans->config_public_4 = $request->input('en_config_public_4');
		$trans->config_public_5 = $request->input('en_config_public_5');
		$trans->detail          = $request->input('en_detail');
		$trans->is_locked       = $request->has('en_is_locked') ? 1 : 0;
		$trans->needs_review    = 0;
		$trans->translated_at   = now();
		$trans->save();

		return redirect('/admin/product/edit/' . $id . '#enEdit')->with('success', 'Đã lưu nội dung Tiếng Anh (EN) cho sản phẩm!');
	}

	/**
	 * Dịch tự động sản phẩm sang Tiếng Anh bằng AI ngay trên trang Sửa sản phẩm
	 */
	public function translateEn(Request $request, $id)
	{
		$product = Product::find($id);
		if (!$product) {
			return response()->json(['success' => false, 'message' => 'Không tìm thấy sản phẩm'], 404);
		}

		$ai = app(\App\Services\AiTranslationService::class);
		$shortMap = [];
		foreach (['name', 'header', 'keyword', 'description', 'promo', 'event', 'config_public_1', 'config_public_2', 'config_public_3', 'config_public_4', 'config_public_5'] as $field) {
			$val = trim((string) $product->$field);
			if ($val !== '') {
				$shortMap[$field] = $val;
			}
		}

		$translatedData = [];
		if (!empty($shortMap)) {
			$res = $ai->translateJsonMap($shortMap, 'en', 'Laptop / IT product listing');
			if (!$res['success']) {
				return response()->json(['success' => false, 'message' => 'Lỗi dịch AI: ' . ($res['error'] ?? 'Unknown')], 500);
			}
			$translatedData = $res['data'] ?? [];
		}

		if (trim((string) $product->detail) !== '') {
			$htmlRes = $ai->translateHtml($product->detail, 'en', $product->name);
			if (!$htmlRes['success']) {
				return response()->json(['success' => false, 'message' => 'Lỗi dịch bài viết AI: ' . ($htmlRes['error'] ?? 'Unknown')], 500);
			}
			$translatedData['detail'] = $htmlRes['html'] ?? '';
		}

		$enName = trim((string) ($translatedData['name'] ?? $product->name));
		$enSlug = \Illuminate\Support\Str::slug($enName ?: $product->name);

		$trans = \App\Model\ProductTranslation::firstOrNew([
			'product_id' => $product->id,
			'locale'     => 'en',
		]);
		$trans->name            = $enName;
		$trans->slug            = $enSlug;
		$trans->header          = $translatedData['header'] ?? $trans->header;
		$trans->keyword         = $translatedData['keyword'] ?? $trans->keyword;
		$trans->description     = $translatedData['description'] ?? $trans->description;
		$trans->promo           = $translatedData['promo'] ?? $trans->promo;
		$trans->event           = $translatedData['event'] ?? $trans->event;
		$trans->config_public_1 = $translatedData['config_public_1'] ?? $trans->config_public_1;
		$trans->config_public_2 = $translatedData['config_public_2'] ?? $trans->config_public_2;
		$trans->config_public_3 = $translatedData['config_public_3'] ?? $trans->config_public_3;
		$trans->config_public_4 = $translatedData['config_public_4'] ?? $trans->config_public_4;
		$trans->config_public_5 = $translatedData['config_public_5'] ?? $trans->config_public_5;
		if (isset($translatedData['detail'])) {
			$trans->detail = \App\Support\AppleProseNormalizer::normalize($translatedData['detail'], $enName);
		}
		$trans->needs_review  = 0;
		$trans->translated_at = now();
		$trans->save();

		return response()->json([
			'success' => true,
			'message' => 'Đã dịch AI & lưu bản Tiếng Anh (EN) thành công!',
			'data'    => $trans->toArray(),
		]);
	}

	public function addColor(Request $request, $id)
	{
		$request->session()->flash('color', true);
		$code = $request->code;
		$color = Color::where('code', 'like', '%' . $code . '%')->where('product_id', $id)->first();
		if ($color) {
			return redirect()->back()->with('error', 'Màu này đã tồn tại');
		}

		$color = new Color();
		$color->code = $code;
		$color->name = $request->name;
		$color->product_id = $id;
		$color->save();
		return redirect('/admin/product/edit/' . $id . '#color')->with('success', 'Thêm màu thành công');
	}

	public function addPromotion(Request $request, $id)
	{
		$request->session()->flash('gift', true);
		$request->validate([
			'promotion' => 'required',
		], [
			'promotion.required' => 'Bạn cần chọn khuyến mãi',
		]);

		foreach ($request->promotion as $promotion) {
			$promotions = new PromotionProduct();
			$promotions->product_id = $id;
			$promotions->promotion_id = $promotion;
			$promotions->save();
		}
		return redirect('/admin/product/edit/' . $id . '#review')->with('success', 'Thêm khuyến mãi thành công');
	}
	public function deletePromotion(Request $request)
	{
		$id = $request->id;
		$pid = $request->pid;
		$promotion = PromotionProduct::where('promotion_id', $id)->where('product_id', $pid)->first();
		if (!$promotion) {
			return 'Không tồn tại khuyến mãi trên';
		}
		$promotion->delete();
		return 'Xóa khuyến mãi thành công';
	}
	public function deleteGift(Request $request)
	{
		$id = $request->id;
		$pid = $request->pid;
		$gift = GiftProduct::where('gift_id', $id)->where('product_id', $pid)->first();
		if (!$gift) {
			return 'Không tồn tại quà tặng trên';
		}
		$gift->delete();
		return 'Xóa quà tặng thành công';
	}

	public function addGift(Request $request, $id)
	{
		$request->session()->flash('gift', true);
		$request->validate([
			'gift' => 'required',
		], [
			'gift.required' => 'Bạn cần chọn khuyến mãi',
		]);
		foreach ($request->gift as $gift) {
			$gifts = new GiftProduct();
			$gifts->product_id = $id;
			$gifts->gift_id = $gift;
			$gifts->save();
		}
		return redirect('/admin/product/edit/' . $id . '#gift')->with('success', 'Thêm quà tặng thành công');
	}

	public function addReview(Request $request, $id)
	{
		$request->session()->flash('review', true);
		$request->validate([
			'name' => 'required',
		], [
			'name.required' => 'Bạn cần nhập tên',
		]);
		$review = new Review();
		$review->name = $request->name;
		$review->description = $request->description;
		$review->review = $request->rating;
		$review->parent_id = 0;
		$review->product_id = $id;

		if ($request->file('picture')) {
			$imageService = app(\App\Services\ImageUploadService::class);
			$icon = $request->file('picture');
			$filename = $imageService->storeUploaded($icon, 'review', [
				'profile' => 'photo',
				'prefix'  => 'review',
				'max_kb'  => 200,
			]);
			$review->picture = $filename;
		}

		$review->save();
		return redirect('/admin/product/edit/' . $id . '#review')->with('success', 'Thêm đánh giá thành công');
	}

	public function getEditReview(Request $request, $id)
	{

		$review = Review::find($id);
		if (!$review) {
			return redirect()->back()->with('error', 'Không tồn tại đánh giá trên');
		}
		$route = route('admin.product.editReview', $id);
		$radio = "";
		for ($i = 1; $i <= 5; $i++) {
			if ($i == $review->review) {
				$radio .= '<input type="radio" name="rating" checked value="' . $i . '"><i></i>';
			} else {
				$radio .= '<input type="radio" name="rating" value="' . $i . '"><i></i>';
			}
		}

		$form = '<form action="' . $route . '" method="post" enctype="multipart/form-data">'
			. csrf_field() .
			'<div class="row">
                        <div class="form-group col-md-6 fill">
                            <label for="inputEmail4">Tên người đánh giá</label>
                            <input type="text" class="form-control" id="inputEmail4" placeholder="Nhập tên người đánh giá" name="name" value="' . $review->name . '">
                        </div>
                        <div class="form-group col-md-6 fill">
                            <label for="inputEmail4">Đánh
                                giá</label>
                            <div class="danhgia-star">
                                <span class="star-rating star-5">'
			. $radio .
			'</span>
                            </div>
                        </div>
                        <div class="form-group col-md-12 fill">
                            <label for="editor1">Nội dung đánh giá</label>
                            <textarea class="form-control" id="editor1" rows="3" name="description" placeholder="Nhập nội dung đánh giá">' . $review->description . '</textarea>
                        </div>

                        <div class="form-group col-md-12">
                            <label for="exampleFormControlTextarea1">Chọn ảnh đính kèm</label>
                            <div class="custom-file form-group">
                                <input type="file" class="custom-file-input" id="inputGroupFile04" name="picture">
                                <label class="custom-file-label" for="inputGroupFile04">Chọn file</label>
                            </div>
                        </div>
                        <div class="form-group col-md-12 text-center">
                            <button type="submit" class="btn btn-primary">Đăng</button>
                        </div>
                    </div>

                </form>';

		return $form;
	}

	public function postEditReview(Request $request, $id)
	{
		$request->session()->flash('review', true);

		$review = Review::find($id);
		if (!$review) {
			return redirect()->back()->with('error', 'Không tồn tại đánh giá trên');
		}

		$review->name = $request->name;
		$review->description = $request->description;
		$review->review = $request->rating;

		if ($request->file('picture')) {
			$imageService = app(\App\Services\ImageUploadService::class);
			$imageService->deleteIfLocal($review->picture);

			$icon = $request->file('picture');
			$filename = $imageService->storeUploaded($icon, 'review', [
				'profile' => 'photo',
				'prefix'  => 'review',
				'max_kb'  => 200,
			]);
			$review->picture = $filename;
		}

		$review->update();
		return redirect('/admin/product/edit/' . $id . '#review')->with('success', 'Sửa đánh giá thành công');
	}

	public function addParameter(Request $request, $id)
	{
		$request->session()->flash('parameter', true);
		$paras = ParameterProduct::where('product_id', $id)->get();
		foreach ($paras as $para) {
			$para->delete();
		}

		$array = $request->all();
		unset($array['_token']);
		foreach ($array as $value) {
			if (!is_array($value)) {
				$parameter = new ParameterProduct();
				$parameter->parameter_id = $value;
				$parameter->product_id = $id;
				$parameter->save();
			} else {
				foreach ($value as $valu) {
					$parameter = new ParameterProduct();
					$parameter->parameter_id = $valu;
					$parameter->product_id = $id;
					$parameter->save();
				}
			}
		}
		return redirect('/admin/product/edit/' . $id . '#param')->with('success', 'Đăng thông số kỹ thuật thành công');
	}

	public function addCombo(Request $request, $id)
	{
		$request->session()->flash('combo', true);

		$request->validate([
			'combo' => 'required',
		], [
			'combo.required' => 'Bạn cần chọn sản phẩm',
		]);

		foreach ($request->combo as $combo) {
			$productss = new ProductProduct();
			$productss->products_id = $id;
			$productss->product_id = $combo;
			$productss->save();
		}
		return redirect('/admin/product/edit/' . $id . '#param')->with('success', 'Đăng combo thành công');
	}

	public function deleteCombo(Request $request, $id)
	{
		$pid = $request->pid;
		$request->session()->flash('combo', true);
		$combo = ProductProduct::where('product_id', $id)->where('products_id', $pid)->first();
		if (!$combo) {
			return redirect()->back()->with('error', 'Không tìm được combo trên');
		}

		$combo->delete();
		return redirect('/admin/product/edit/' . $id . '#combo')->with('success', 'Xóa combo thành công');
	}

	public function addQuestion(Request $request, $id)
	{
		$request->session()->flash('review', true);

		$request->validate(
			[
				'question' => 'required',
			],
			[
				'question.required' => 'Bạn cần chọn câu hỏi',
			]
		);

		foreach ($request->question as $question) {
			$policyProduct = new PolicyProduct();
			$policyProduct->product_id = $id;
			$policyProduct->policy_id = $question;
			$policyProduct->type = 1;
			$policyProduct->save();
		}
		return redirect('/admin/product/edit/' . $id . '#review')->with('success', 'Đăng câu hỏi thành công');
	}

	public function addBotQuestion(Request $request, $id)
	{
		$request->session()->flash('question', true);

		$request->validate(
			[
				'question' => 'required',
			],
			[
				'question.required' => 'Bạn cần chọn câu hỏi',
			]
		);

		foreach ($request->question as $question) {
			$policyProduct = new PolicyProduct();
			$policyProduct->product_id = $id;
			$policyProduct->policy_id = $question;
			$policyProduct->type = 0;
			$policyProduct->save();
		}
		return redirect('/admin/product/edit/' . $id . '#question')->with('success', 'Đăng câu hỏi thành công');
	}

	public function editQuestion(Request $request, $id)
	{
		$request->session()->flash('question', true);

		$product = Product::find($id);
		$prodName = (string) $product->name;
		$product->p_title1 = $request->p_title1;
		$product->p_description1 = \App\Support\AppleProseNormalizer::normalize($request->p_description1, $prodName);
		$product->p_title2 = $request->p_title2;
		$product->p_description2 = \App\Support\AppleProseNormalizer::normalize($request->p_description2, $prodName);
		$product->p_title3 = $request->p_title3;
		$product->p_description3 = \App\Support\AppleProseNormalizer::normalize($request->p_description3, $prodName);
		$product->p_title4 = $request->p_title4;
		$product->p_description4 = \App\Support\AppleProseNormalizer::normalize($request->p_description4, $prodName);
		$product->update();
		return redirect('/admin/product/edit/' . $id . '#param')->with('success', 'Đăng câu hỏi thành công');
	}

	public function deleteQuestion(Request $request, $id)
	{
		$policyId = $request->pid;
		$request->session()->flash('question', true);
		$question = PolicyProduct::where('product_id', $id)->where('policy_id', $policyId)->first();
		if (!$question) {
			return redirect()->back()->with('error', 'Không tìm được câu hỏi trên');
		}

		$question->delete();
		return redirect('/admin/product/edit/' . $id . '#question')->with('success', 'Xóa combo thành công');
	}


	public function delete($id)
	{
	    if(!Auth::user()->isAdminOrSuper()){
	        return redirect(route('admin.product.laptop'))->with('error', 'Bạn không có quyền truy cập');
	    }
		$product = Product::find($id);
		if (!$product) {
			return redirect()->back()->with('error', 'Không tồn tại sản phẩm trên');
		}

        $colors = Color::where('product_id', $id)->get();
		foreach($colors as $color){

        	$configs = Config::where('color_id', $color->id)->get();
        	foreach($configs as $config){
        		$config->delete();
        	}

        	$pictures = ColorPicture::where('color_id', $color->id)->get();
        	foreach($pictures as $pic){
        		$pic->delete();
        	}
        	$color->delete();
        }

        $parameters = ParameterProduct::where('product_id', $id)->get();
        foreach($parameters as $param){
        	$param->delete();
        }

        $policies = PolicyProduct::where('product_id', $id)->get();
        foreach($policies as $policy){
        	$policy->delete();
        }

        $promotions = PromotionProduct::where('product_id', $id)->get();
        foreach($promotions as $promotion){
        	$promotion->delete();
        }

        $gifts = GiftProduct::where('product_id', $id)->get();
        foreach($gifts as $gift){
        	$gift->delete();
        }

        $pproducts = ProductProduct::where('products_id', $id)->get();
        foreach($pproducts as $pproduct){
        	$pproduct->delete();
        }

        $reviews = Review::where('product_id', $id)->get();
        foreach($reviews as $review){
        	$review->delete();
        }

		$product->delete();
		return redirect()->back()->with('success', 'Xóa sản phẩm thành công');
	}

	public function active(Request $request)
	{
		$id = $request->id;
		$product = Product::find($id);
		if (!$product) {
			return redirect()->back()->with('error', 'Không tồn tại sản phẩm trên');
		}
		if ($product->active == 0) {
			$product->active = 1;
			$return = '<a href="javascript:void(0)" onclick="return getActive(' . $product->id . ')" class="text-success">Kích hoạt</a>';
		} else {
			$product->active = 0;
			$return = '<a href="javascript:void(0)" onclick="return getActive(' . $product->id . ')" class="text-danger">Tạm dừng</a>';
		}
		$product->update();
		return $return;
	}

	public function sale(Request $request)
	{
		$id = $request->id;
		$product = Product::find($id);
		if (!$product) {
			return redirect()->back()->with('error', 'Không tồn tại sản phẩm trên');
		}
		if ($product->flash_sale == 0) {
			$product->flash_sale = 1;
			$return = '<a href="javascript:void(0)" onclick="return getSale(' . $product->id . ')" class="text-success">Có</a>';
		} else {
			$product->flash_sale = 0;
			$return = '<a href="javascript:void(0)" onclick="return getSale(' . $product->id . ')" class="text-danger">Không</a>';
		}
		$product->update();
		return $return;
	}

	public function status(Request $request)
	{
		$id = $request->id;
		$status = $request->status;
		$product = Product::find($id);

		if (!$product) {
			return redirect()->back()->with('error', 'Không tồn tại sản phẩm trên');
		}
		$product->status = $status;

		$product->update();
		return 'Thành công';
	}

	public function showBrand(Request $request)
	{
		$value = $request->value;
		if ($value == 'dien-thoai') {
			$brands = Category::where('parent_id', 102)->get();
		} elseif ($value == 'phu-kien') {
			$result = '';
			return $result;
		} else {
			$brands = Category::where('parent_id', 35)->get();
		}

		$result = '<label for="inputEmail5">Thương hiệu(*):</label>
                    <select class="js-example-basic-multiple"
                        style="width:100%" name="category_id" id="category_id">
                            <option selected value="">Chọn thương hiệu</option>';
		foreach ($brands as $brand) {
			$result .= '<option value="' . $brand->id . '">' . $brand->name . '</option>';
		}
		$result .= '</select></div>
<script>
$(document).ready(function () {
    $(".js-example-basic-multiple").select2();
});
</script>
        ';

		return $result;
	}

	public function getPrice(Request $request)
    {
        $id = $request->id;
        $type = $request->type;
        // Biến value được gửi lên qua AJAX bằng key "price"
        $value = $request->price;

        $config = Config::find($id);
        if (!$config) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $isPriceField = in_array($type, ['price', 'price_promotion', 'price_online'], true);
        if ($isPriceField) {
            $digits = preg_replace('/[^\d]/', '', (string) $value);
            $cleanPrice = ($digits === '' || $digits === null) ? 0 : (int) $digits;
            $config->$type = $cleanPrice;
        } elseif ($type == 'masanpham') {
            $config->masanpham = trim((string) $value);
        }

        $config->update();

        if (!$isPriceField) {
            return 'Đã cập nhật mã';
        }

        // Hiển thị đầy đủ theo định dạng 31.000.000 đ để tránh nhập thiếu/thừa số 0
        return number_format($cleanPrice, 0, ',', '.') . ' đ';
    }

	public function position(Request $request)
	{
		$ids = (string) $request->id;
		$position = (int) $request->position;
		$id = explode('-', $ids);
		if (count($id) < 2 || !is_numeric($id[1])) {
			return response()->json(['success' => false, 'message' => 'Thiếu hoặc sai tham số id'], 422);
		}

		$product = Product::find((int) $id[1]);
		if (!$product) {
			return response()->json(['success' => false], 404);
		}
		$product->condition = max(2, $position);
		$product->is_positioned = 1;
		$product->update();
		return true;
	}

	/**
	 * Kéo thả sắp xếp lại vị trí sản phẩm (hỗ trợ cả SP đã xếp & SP mới chưa xếp)
	 */
	public function reorder(Request $request)
	{
		$orderedIds = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('ordered_ids', [])))));
		$movedId = (int) $request->input('moved_id', 0);
		$types = array_values(array_filter((array) $request->input('types', [])));

		if (empty($orderedIds)) {
			return response()->json(['success' => false, 'message' => 'Danh sách vị trí không hợp lệ'], 422);
		}

		$rows = Product::whereIn('id', $orderedIds)->get()->keyBy('id');
		if ($rows->isEmpty()) {
			return response()->json(['success' => false, 'message' => 'Không tìm thấy sản phẩm'], 404);
		}

		$movedProduct = $movedId && $rows->has($movedId) ? $rows->get($movedId) : null;
		if (empty($types) && $movedProduct) {
			$types = [$movedProduct->type];
		} elseif (empty($types)) {
			$types = $rows->pluck('type')->unique()->values()->all();
		}

		$result = DB::transaction(function () use ($orderedIds, $rows, $movedId, $movedProduct, $types) {
			// Trường hợp 1: Kéo một sản phẩm CHƯA xếp vị trí (is_positioned = 0) vào danh sách
			if ($movedProduct && (int) $movedProduct->is_positioned === 0) {
				$movedIdx = array_search($movedId, $orderedIds, true);
				$above = null;
				$below = null;

				for ($i = $movedIdx - 1; $i >= 0; $i--) {
					$cand = $rows->get($orderedIds[$i]);
					if ($cand && (int) $cand->is_positioned === 1) {
						$above = $cand;
						break;
					}
				}
				for ($i = $movedIdx + 1; $i < count($orderedIds); $i++) {
					$cand = $rows->get($orderedIds[$i]);
					if ($cand && (int) $cand->is_positioned === 1) {
						$below = $cand;
						break;
					}
				}

				if ($above && $below) {
					$upper = (int) $above->condition;
					$lower = (int) $below->condition;
					if ($upper - $lower >= 2) {
						$target = (int) floor(($upper + $lower) / 2);
					} else {
						DB::table('products')
							->whereIn('type', $types)
							->where('is_positioned', 1)
							->where('condition', '>=', $upper)
							->update(['condition' => DB::raw('`condition` + 10')]);
						$target = max(2, $lower + 5);
					}
				} elseif (!$above && $below) {
					$lower = (int) $below->condition;
					$higherInDb = DB::table('products')
						->whereIn('type', $types)
						->where('is_positioned', 1)
						->where('condition', '>', $lower)
						->min('condition');
					if ($higherInDb === null) {
						$target = max(10, $lower + 10);
					} elseif ((int) $higherInDb - $lower >= 2) {
						$target = (int) floor(((int) $higherInDb + $lower) / 2);
					} else {
						DB::table('products')
							->whereIn('type', $types)
							->where('is_positioned', 1)
							->where('condition', '>=', (int) $higherInDb)
							->update(['condition' => DB::raw('`condition` + 10')]);
						$target = max(2, $lower + 5);
					}
				} elseif ($above && !$below) {
					$upper = (int) $above->condition;
					$lowerInDb = DB::table('products')
						->whereIn('type', $types)
						->where('is_positioned', 1)
						->where('condition', '<', $upper)
						->max('condition');
					if ($lowerInDb === null) {
						if ($upper - 10 >= 2) {
							$target = $upper - 10;
						} else {
							DB::table('products')
								->whereIn('type', $types)
								->where('is_positioned', 1)
								->update(['condition' => DB::raw('`condition` + 20')]);
							$target = max(2, $upper + 10);
						}
					} elseif ($upper - (int) $lowerInDb >= 2) {
						$target = (int) floor(($upper + (int) $lowerInDb) / 2);
					} else {
						DB::table('products')
							->whereIn('type', $types)
							->where('is_positioned', 1)
							->where('condition', '>=', $upper)
							->update(['condition' => DB::raw('`condition` + 10')]);
						$target = max(2, (int) $lowerInDb + 5);
					}
				} else {
					$target = 100;
				}

				$target = max(2, $target);
				DB::table('products')->where('id', $movedId)->update([
					'condition' => $target,
					'is_positioned' => 1,
				]);

				return [
					'moved_was_unplaced' => true,
					'moved_condition' => $target,
				];
			}

			// Trường hợp 2: Đổi thứ tự giữa các sản phẩm ĐÃ xếp vị trí
			$positionedOrderedIds = [];
			$slots = [];
			foreach ($orderedIds as $pid) {
				$row = $rows->get($pid);
				if ($row && (int) $row->is_positioned === 1) {
					$positionedOrderedIds[] = $pid;
					$slots[] = (int) $row->condition;
				}
			}

			if (count($positionedOrderedIds) > 0) {
				rsort($slots, SORT_NUMERIC);
				// Đảm bảo các slot giảm dần nghiêm ngặt và >= 2
				$needsSpacing = false;
				for ($i = 0; $i < count($slots); $i++) {
					if ($slots[$i] < 2 || ($i > 0 && $slots[$i] >= $slots[$i - 1])) {
						$needsSpacing = true;
						break;
					}
				}
				if ($needsSpacing) {
					$minSlot = max(2, min($slots));
					$maxSlot = max($slots);
					$neededSpan = count($slots) * 10;
					DB::table('products')
						->whereIn('type', $types)
						->where('is_positioned', 1)
						->where('condition', '>', $maxSlot)
						->update(['condition' => DB::raw('`condition` + ' . ($neededSpan + 20))]);
					$slots = [];
					$start = $minSlot + $neededSpan;
					for ($i = 0; $i < count($positionedOrderedIds); $i++) {
						$slots[] = $start - ($i * 10);
					}
				}

				foreach ($positionedOrderedIds as $idx => $pid) {
					DB::table('products')->where('id', $pid)->update([
						'condition' => $slots[$idx],
						'is_positioned' => 1,
					]);
				}
			}

			return [
				'moved_was_unplaced' => false,
				'moved_condition' => $movedId ? (int) DB::table('products')->where('id', $movedId)->value('condition') : null,
			];
		});

		$unplacedRemaining = (int) DB::table('products')
			->whereIn('type', $types)
			->where('is_positioned', 0)
			->count();

		return response()->json([
			'success' => true,
			'moved_id' => $movedId,
			'moved_was_unplaced' => $result['moved_was_unplaced'],
			'condition' => $result['moved_condition'],
			'unplaced_remaining' => $unplacedRemaining,
			'message' => $result['moved_was_unplaced']
				? 'Đã xếp vị trí mới cho sản phẩm bằng thao tác kéo thả!'
				: 'Đã cập nhật thứ tự hiển thị thành công!',
		]);
	}

	/**
	 * Xếp vị trí mặc định: ngay SAU các SP có sl_inventory > 0 và TRƯỚC các SP sl_inventory = 0 (condition > 1)
	 * Hỗ trợ xếp 1 sản phẩm (id) hoặc xếp hàng loạt tất cả SP chưa xếp (all_unplaced = 1)
	 */
	public function smartPlace(Request $request)
	{
		$allUnplaced = (bool) $request->input('all_unplaced', false);
		$types = array_values(array_filter((array) $request->input('types', [])));
		$singleId = (int) $request->input('id', 0);

		if ($allUnplaced) {
			if (empty($types)) {
				return response()->json(['success' => false, 'message' => 'Thiếu danh mục sản phẩm'], 422);
			}
			$targets = Product::whereIn('type', $types)
				->where('is_positioned', 0)
				->orderBy('id', 'desc')
				->get();
		} else {
			$product = Product::find($singleId);
			if (!$product) {
				return response()->json(['success' => false, 'message' => 'Không tìm thấy sản phẩm'], 404);
			}
			if (empty($types)) {
				$types = [$product->type];
			}
			$targets = collect([$product]);
		}

		if ($targets->isEmpty()) {
			return response()->json([
				'success' => true,
				'placed_count' => 0,
				'unplaced_remaining' => 0,
				'message' => 'Không có sản phẩm mới nào cần xếp vị trí.',
			]);
		}

		$targetIds = $targets->pluck('id')->all();
		$count = count($targetIds);
		$invSub = $this->inventorySubquery();

		$placed = DB::transaction(function () use ($types, $targetIds, $count, $invSub) {
			// Tìm mốc thấp nhất trong nhóm SP ĐÃ xếp có sl_inventory > 0
			$minStocked = DB::table('products')
				->leftJoinSub($invSub, 'inv', function ($join) {
					$join->on('inv.product_id', '=', 'products.id');
				})
				->whereIn('products.type', $types)
				->where('products.is_positioned', 1)
				->whereNotIn('products.id', $targetIds)
				->whereRaw('COALESCE(inv.max_qty, 0) > 0')
				->min('products.condition');

			$assigned = [];

			if ($minStocked === null) {
				// Danh mục chưa có SP nào tồn kho > 0 => đặt ngay trên nhóm tồn kho = 0
				$maxZero = DB::table('products')
					->whereIn('type', $types)
					->where('is_positioned', 1)
					->whereNotIn('id', $targetIds)
					->max('condition');
				$base = max(10, ((int) $maxZero) + 10);
				foreach ($targetIds as $idx => $pid) {
					$cond = $base + (($count - 1 - $idx) * 10);
					DB::table('products')->where('id', $pid)->update([
						'condition' => $cond,
						'is_positioned' => 1,
					]);
					$assigned[$pid] = $cond;
				}
			} else {
				$minStocked = (int) $minStocked;
				// Tìm mốc cao nhất nằm ngay dưới nhóm có tồn kho (chính là đầu nhóm sl_inventory = 0)
				$maxBelow = DB::table('products')
					->whereIn('type', $types)
					->where('is_positioned', 1)
					->whereNotIn('id', $targetIds)
					->where('condition', '<', $minStocked)
					->max('condition');

				if ($maxBelow === null) {
					// Toàn bộ SP hiện có đều còn tồn kho => xếp ngay dưới SP tồn kho cuối cùng (và luôn > 1)
					$neededMin = $minStocked - ($count * 10);
					if ($neededMin < 2) {
						$bump = ($count + 2) * 10;
						DB::table('products')
							->whereIn('type', $types)
							->where('is_positioned', 1)
							->whereNotIn('id', $targetIds)
							->update(['condition' => DB::raw('`condition` + ' . $bump)]);
						$minStocked += $bump;
					}
					foreach ($targetIds as $idx => $pid) {
						$cond = max(2, $minStocked - (($idx + 1) * 10));
						DB::table('products')->where('id', $pid)->update([
							'condition' => $cond,
							'is_positioned' => 1,
						]);
						$assigned[$pid] = $cond;
					}
				} else {
					$maxBelow = (int) $maxBelow;
					$gap = $minStocked - $maxBelow;
					if ($gap <= $count || $maxBelow < 2) {
						// Mở rộng khoảng trống giữa nhóm tồn kho > 0 và nhóm tồn kho = 0
						$bump = ($count + 2) * 10;
						DB::table('products')
							->whereIn('type', $types)
							->where('is_positioned', 1)
							->whereNotIn('id', $targetIds)
							->where('condition', '>=', $minStocked)
							->update(['condition' => DB::raw('`condition` + ' . $bump)]);
						if ($maxBelow < 2) {
							$maxBelow = 2;
						}
						foreach ($targetIds as $idx => $pid) {
							$cond = $maxBelow + (($count - $idx) * 10);
							DB::table('products')->where('id', $pid)->update([
								'condition' => $cond,
								'is_positioned' => 1,
							]);
							$assigned[$pid] = $cond;
						}
					} else {
						// Chèn đều vào giữa (maxBelow, minStocked)
						$step = max(1, (int) floor($gap / ($count + 1)));
						foreach ($targetIds as $idx => $pid) {
							$cond = $minStocked - (($idx + 1) * $step);
							if ($cond <= $maxBelow) {
								$cond = $maxBelow + ($count - $idx);
							}
							$cond = max(2, $cond);
							DB::table('products')->where('id', $pid)->update([
								'condition' => $cond,
								'is_positioned' => 1,
							]);
							$assigned[$pid] = $cond;
						}
					}
				}
			}

			return $assigned;
		});

		$firstCond = reset($placed);
		$rank = (int) DB::table('products')
			->whereIn('type', $types)
			->where('is_positioned', 1)
			->where('condition', '>', $firstCond)
			->count() + 1;

		$unplacedRemaining = (int) DB::table('products')
			->whereIn('type', $types)
			->where('is_positioned', 0)
			->count();

		return response()->json([
			'success' => true,
			'placed_count' => $count,
			'rank' => $rank,
			'condition' => $firstCond,
			'unplaced_remaining' => $unplacedRemaining,
			'message' => $count > 1
				? "Đã xếp mặc định {$count} sản phẩm mới vào vị trí từ #{$rank} (ngay sau SP còn tồn kho, trước SP hết tồn kho)."
				: "Đã xếp mặc định sản phẩm vào vị trí #{$rank} (ngay sau SP còn tồn kho, trước SP hết tồn kho).",
		]);
	}

	/**
	 * Đưa nhanh 1 sản phẩm lên đầu danh sách (Top #1)
	 */
	public function placeTop(Request $request)
	{
		$id = (int) $request->input('id', 0);
		$product = Product::find($id);
		if (!$product) {
			return response()->json(['success' => false, 'message' => 'Không tìm thấy sản phẩm'], 404);
		}
		$types = array_values(array_filter((array) $request->input('types', [])));
		if (empty($types)) {
			$types = [$product->type];
		}

		$maxCond = (int) DB::table('products')
			->whereIn('type', $types)
			->where('is_positioned', 1)
			->where('id', '!=', $product->id)
			->max('condition');

		$newCond = max(10, $maxCond + 10);
		DB::table('products')->where('id', $product->id)->update([
			'condition' => $newCond,
			'is_positioned' => 1,
		]);

		$unplacedRemaining = (int) DB::table('products')
			->whereIn('type', $types)
			->where('is_positioned', 0)
			->count();

		return response()->json([
			'success' => true,
			'rank' => 1,
			'condition' => $newCond,
			'unplaced_remaining' => $unplacedRemaining,
			'message' => 'Đã đưa sản phẩm lên vị trí #1 đầu danh sách!',
		]);
	}

	/**
	 * Chuẩn hóa lại số vị trí theo bội số 10 (tùy chọn giữ thứ tự hiện tại hoặc ưu tiên tồn kho cao)
	 */
	public function normalizePositions(Request $request)
	{
		$types = array_values(array_filter((array) $request->input('types', [])));
		$mode = $request->input('mode', 'stock_priority');

		if (empty($types)) {
			return response()->json(['success' => false, 'message' => 'Thiếu danh mục sản phẩm'], 422);
		}

		$invSub = $this->inventorySubquery();

		$updated = DB::transaction(function () use ($types, $mode, $invSub) {
			$q = DB::table('products')
				->leftJoinSub($invSub, 'inv', function ($join) {
					$join->on('inv.product_id', '=', 'products.id');
				})
				->whereIn('products.type', $types)
				->where('products.is_positioned', 1)
				->select('products.id');

			if ($mode === 'stock_priority') {
				$q->orderByRaw('CASE WHEN COALESCE(inv.max_qty, 0) > 0 THEN 1 ELSE 0 END DESC')
				  ->orderByRaw('COALESCE(inv.max_qty, 0) DESC')
				  ->orderBy('products.condition', 'desc')
				  ->orderBy('products.id', 'desc');
			} else {
				$q->orderBy('products.condition', 'desc')
				  ->orderBy('products.id', 'desc');
			}

			$ids = $q->pluck('products.id')->all();
			$total = count($ids);
			if ($total === 0) {
				return 0;
			}

			$cases = [];
			foreach ($ids as $idx => $pid) {
				$pos = ($total - $idx) * 10;
				$cases[] = "WHEN {$pid} THEN {$pos}";
			}
			foreach (array_chunk($ids, 500, true) as $chunk) {
				$chunkIds = array_values($chunk);
				$chunkCases = [];
				foreach ($chunk as $idx => $pid) {
					$pos = ($total - $idx) * 10;
					$chunkCases[] = "WHEN {$pid} THEN {$pos}";
				}
				DB::statement(
					'UPDATE products SET `condition` = CASE id ' . implode(' ', $chunkCases) . ' END WHERE id IN (' . implode(',', $chunkIds) . ')'
				);
			}

			return $total;
		});

		return response()->json([
			'success' => true,
			'updated' => $updated,
			'message' => $mode === 'stock_priority'
				? "Đã sắp xếp & chuẩn hóa vị trí cho {$updated} sản phẩm theo ưu tiên tồn kho cao!"
				: "Đã làm đẹp chỉ số vị trí cho {$updated} sản phẩm!",
		]);
	}


	public function activeConfig(Request $request)
	{
		$id = $request->id;
		$config = Config::find($id);
		if (!$config) {
			return redirect()->back()->with('error', 'Không tồn tại cấu hình trên');
		}
		if ($config->active == 0) {
			$config->active = 1;
			$return = '<a href="javascript:void(0)" id="config-'.$config->id.'" onclick="return getActiveConfig(' . $config->id . ')" class="text-success"><img src="/templates/admin/dist/assets/images/active.png" />Hoạt động</a>';
		} else {
			$config->active = 0;
			$return = '<a href="javascript:void(0)" id="config-'.$config->id.'" onclick="return getActiveConfig(' . $config->id . ')" class="text-danger"><img src="/templates/admin/dist/assets/images/deactive.png" />Tạm dừng</a>';
		}
		$config->update();
		return $return;
	}
	
	public function export(){
	   // return view('admin.product.export');
	}
	
	public function postExport($arr = []){
	    return Excel::download(new ExportProduct($arr), 'products.xlsx');
	}
	
	public function duplicate($id){
	    $product = Product::findOrFail($id);
	    $new = $product->replicate()->fill([
	            'picture'   => "",
			    'active'    => 0,
                'masanpham' => null,
			]);
        $new->is_positioned = 0;
        $new->condition = ((int) Product::where('type', $product->type)->max('condition')) + 10;
        $new->save();

        $colors = Color::where('product_id', $id)->get();
        foreach($colors as $color){
        	$new_color = $color->replicate()->fill([
			    'product_id' => $new->id,
			]);
        	$new_color->product_id = $new->id;
        	$new_color->save();
        	$configs = Config::where('color_id', $color->id)->get();
        	foreach($configs as $config){
        		$new_config = $config->replicate()->fill([
			    'color_id'  => $new_color->id,
                'masanpham' => null,
			]);
        		$new_config->save();
        	}

    //     	$pictures = ColorPicture::where('color_id', $color->id)->get();
    //     	foreach($pictures as $pic){
    //     		$new_pic = $pic->replicate()->fill([
				//     'color_id' => $new_color->id,
				//     'url' => '',
				// ]);
    //     		$new_pic->save();
    //     	}
        }

        $parameters = ParameterProduct::where('product_id', $id)->get();
        foreach($parameters as $param){
        	$new_param = $param->replicate()->replicate()->fill([
			    'product_id' => $new->id,
			]);
        	$new_param->save();
        }

        $policies = PolicyProduct::where('product_id', $id)->get();
        foreach($policies as $policy){
        	$new_poli = $policy->replicate()->replicate()->fill([
			    'product_id' => $new->id,
			]);
        	$new_poli->save();
        }

        $promotions = PromotionProduct::where('product_id', $id)->get();
        foreach($promotions as $promotion){
        	$new_promo = $promotion->replicate()->replicate()->fill([
			    'product_id' => $new->id,
			]);
        	$new_promo->save();
        }

        $gifts = GiftProduct::where('product_id', $id)->get();
        foreach($gifts as $gift){
        	$new_gift = $gift->replicate()->replicate()->fill([
			    'product_id' => $new->id,
			]);
        	$new_gift->save();
        }

        $pproducts = ProductProduct::where('products_id', $id)->get();
        foreach($pproducts as $pproduct){
        	$new_pproduct = $pproduct->replicate()->replicate()->fill([
			    'products_id' => $new->id,
			]);
        	$new_pproduct->save();
        }

        $reviews = Review::where('product_id', $id)->get();
        foreach($reviews as $review){
        	$new_review = $review->replicate()->replicate()->fill([
			    'product_id' => $new->id,
			]);
        	$new_review->save();
        }
        
        return redirect()->back()->with('success', 'Copy thành công (review, sản phẩm mua kèm, quà tặng, ưu đãi, màu sắc, ảnh màu sắc, cấu hình, bộ lọc)');
	}
}
