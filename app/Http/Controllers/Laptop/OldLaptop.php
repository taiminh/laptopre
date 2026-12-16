<?php

namespace App\Http\Controllers\Laptop;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Model\Product;
use App\Model\Category;
use App\Model\Parameter;
use App\Model\Config;
use Session;


class OldLaptop extends Controller
{
	public function index(Request $request)
	{
		$request->session()->forget('filter');
		$fpro_products = Product::where('flash_sale', 1)->where('active', 1)->where('type', 'like', 'laptop-cu')->orderBy('id', 'desc')->limit(4)->offset(0)->get();
		$spro_products = Product::where('flash_sale', 1)->where('active', 1)->where('type', 'like', 'laptop-cu')->orderBy('id', 'desc')->limit(4)->offset(4)->get();

		$all_products = Product::join('colors', 'products.id', '=', 'colors.product_id')
			->join('configs', 'colors.id', '=', 'configs.color_id')
			->select('products.id', 'products.name', 'products.slug', 'products.type', 'products.picture', 'products.active', 'products.flash_sale', 'colors.code', 'colors.id', 'configs.price', 'configs.price_promotion')
			->where('type', 'like', 'laptop-cu')->where('products.active', 1)
			->orderBy('products.id', 'desc')
			->groupBy('products.id')
			->limit(20)
			->get();

		$parameters = Parameter::where('type', 'laptop')->where('parent_id', 0)->get();

		$type = 'laptop-cu';
		return view('laptop.laptop.index', compact('fpro_products', 'spro_products', 'all_products', 'parameters', 'type'));
	}

	public function detail($detail)
	{
		$laptop = Product::where('slug', 'like', '%'.$detail. '%')->where('type', 'laptop')->where('active', 1)->first();

		if($laptop->slug != $detail){
			return redirect(route('laptop.laptop.detail', $laptop->slug));
		}

		if (!$laptop) {
			return redirect()->back();
		}

		if ($laptop->color->count() <= 0 || $laptop->color->first()->config->count() <= 0) {
			return redirect()->back();
		}

		return view('laptop.laptop.detail', compact('laptop'));
	}

	public function category($slug, Request $request)
	{
		$request->session()->forget('filter');
		$category = Category::where('slug', '=', $slug)->where('type', '=', 'cat')->first();

		$fpro_products = Product::where('flash_sale', 1)->where('active', 1)->where('category_id', '=', $category->id)->orderBy('id', 'desc')->limit(4)->offset(0)->get();
		$spro_products = Product::where('flash_sale', 1)->where('active', 1)->where('category_id', '=', $category->id)->orderBy('id', 'desc')->limit(4)->offset(4)->get();

		$fpro_hot = Product::where('flash_sale', 1)->where('active', 1)->where('category_id', '=', $category->id)->orderBy('id', 'asc')->limit(4)->offset(0)->get();
		$spro_hot = Product::where('flash_sale', 1)->where('active', 1)->where('category_id', '=', $category->id)->orderBy('id', 'asc')->limit(4)->offset(4)->get();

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
			})->where('type', 'like', 'laptop-cu')->where('products.active', 1)
			->orderBy('products.id', 'desc')
			->groupBy('products.id')
			->limit(20)
			->get();

		$parameters = Parameter::where('type', 'laptop')->where('parent_id', 0)->get();
		return view('laptop.laptop.category', compact('fpro_products', 'spro_products', 'fpro_hot', 'spro_hot', 'category', 'all_products', 'parameters'));
	}
}
