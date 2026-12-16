<?php

namespace App\Http\Controllers\Laptop;

use App\Http\Controllers\Controller;
use App\Model\Category;
use Illuminate\Http\Request;
use App\Model\Product;
use App\Model\Review;
use App\Model\Parameter;
use Session;

class MobileController extends Controller
{
	public function index(Request $request)
	{
		$request->session()->forget('filter');
		$fpro_products = Product::where('flash_sale', 1)->where('active', 1)->where('type', 'like', 'dien-thoai')->orderBy('id', 'desc')->limit(4)->offset(0)->get();
		$spro_products = Product::where('flash_sale', 1)->where('active', 1)->where('type', 'like', 'dien-thoai')->orderBy('id', 'desc')->limit(4)->offset(4)->get();

		$all_products = Product::join('colors', 'products.id', '=', 'colors.product_id')
			->join('configs', 'colors.id', '=', 'configs.color_id')
			->select('products.id', 'products.name', 'products.slug', 'products.type', 'products.picture', 'products.active', 'products.flash_sale', 'colors.code', 'colors.id', 'configs.price', 'configs.price_promotion')
			->where('type', 'like', 'dien-thoai')->where('products.active', 1)
			->orderBy('products.id', 'desc')
			->groupBy('products.id')
			->limit(9)
			->get();


		// if ($request->dongmay || $request->nhucau) {
		// 	$slug = [$request->dongmay, $request->nhucau];
		// 	$all_products = Product::join('colors', 'products.id', '=', 'colors.product_id')
		// 		->join('configs', 'colors.id', '=', 'configs.color_id')
		// 		->select('products.id', 'products.name', 'products.slug', 'products.type', 'products.picture', 'products.active', 'products.flash_sale', 'colors.code', 'colors.id', 'configs.price', 'configs.price_promotion')
		// 		->where('type', 'like', 'dien-thoai')->where('products.active', 1)
		// 		->orderBy('products.id', 'desc')
		// 		->groupBy('products.id')
		// 		->limit(9)
		// 		->get();
		// }

		$old_products = Product::where('type', 'like', 'dien-thoai')->where('active', 1)->whereHas('parameter', function ($q) {
			$q->where('slug_value', 'dien-thoai-cu');
		})->where('active', 1)->orderBy('id', 'desc')->limit(4)->get();
		$s_old_products = Product::where('type', 'like', 'dien-thoai')->where('active', 1)->whereHas('parameter', function ($q) {
			$q->where('slug_value', 'dien-thoai-cu');
		})->where('active', 1)->orderBy('id', 'desc')->limit(4)->offset(4)->get();

		$parameters = Parameter::where('type', 'dien-thoai')->where('parent_id', 0)->get();
		return view('laptop.mobile.index', compact('fpro_products', 'spro_products', 'all_products', 'old_products', 's_old_products', 'parameters'));
	}

	public function detail($detail)
	{
		$mobile = Product::where('slug', 'like', $detail)->where('type', 'dien-thoai')->where('active', 1)->first();

		if ($mobile->slug != $detail) {
			return redirect(route('laptop.mobile.detail', $mobile->slug));
		}

		if (!$mobile) {
			return redirect()->back();
		}

		if ($mobile->color->count() <= 0 || $mobile->color->first()->config->count() <= 0) {
			return redirect()->back();
		}

		//mobile đã xem (chỉ lưu thông tin tóm tắt gọn nhẹ)
		\App\Support\ViewedProductSummary::pushToSession($mobile, 'view_product_mobiles', 4);

		$reviews = Review::where('product_id', $mobile->id)->where('parent_id', 0)->limit(5)->get();

		return view('laptop.mobile.detail', compact('mobile', 'reviews'));
	}

	public function category($slug, Request $request)
	{
		$request->session()->forget('filter');
		$category = Category::where('slug', '=', $slug)->where('type', '=', 'mobile')->first();

		$fpro_products = Product::where('flash_sale', 1)->where('active', 1)->where('category_id', '=', $category->id)->orderBy('id', 'desc')->limit(4)->offset(0)->get();
		$spro_products = Product::where('flash_sale', 1)->where('active', 1)->where('category_id', '=', $category->id)->orderBy('id', 'desc')->limit(4)->offset(4)->get();

		$fpro_hot = Product::where('flash_sale', 1)->where('active', 1)->where('category_id', '=', $category->id)->orderBy('id', 'asc')->limit(4)->offset(0)->get();
		$spro_hot = Product::where('flash_sale', 1)->where('active', 1)->where('category_id', '=', $category->id)->orderBy('id', 'asc')->limit(4)->offset(4)->get();

		$parameters = Parameter::where('type', 'dien-thoai')->where('parent_id', 0)->get();

		$all_products = Product::join('colors', 'products.id', '=', 'colors.product_id')
			->join('configs', 'colors.id', '=', 'configs.color_id')
			->select(
				'products.id',
				'products.name',
				'products.slug',
				'products.type',
				'products.picture',
				'products.active',
				'products.flash_sale',
				'colors.code',
				'colors.id',
				'configs.price',
				'configs.price_promotion'
			)
			->whereHas('category', function ($q) use ($slug) {
				$q->where('slug', 'like', '%' . $slug . '%');
			})->where('type', 'like', 'dien-thoai')->where('products.active', 1)
			->orderBy('products.id', 'desc')
			->groupBy('products.id')
			->limit(9)
			->get();

		return view('laptop.mobile.category', compact('fpro_products', 'spro_products', 'fpro_hot', 'spro_hot', 'category', 'parameters', 'all_products'));
	}
}
