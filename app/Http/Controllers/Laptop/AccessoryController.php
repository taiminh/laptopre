<?php

namespace App\Http\Controllers\Laptop;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Model\Product;
use App\Model\Category;
use App\Model\Parameter;
use App\Model\Review;

class AccessoryController extends Controller
{
	public function index(Request $request)
	{
		$products = Product::where('type', '=', 'phu-kien')->where('active', 1)->paginate(20);
		$charges = Product::where('type', '=', 'phu-kien')->where('flash_sale', 1)->orderBy('id', 'desc')->limit(4)->get();

		return view('laptop.accessory.index', compact('products', 'charges'));
	}

	public function detail($detail)
	{
		
		$accessory = Product::where('slug', 'like', $detail)->where('type', 'phu-kien')->first();


		if (!$accessory) {
			return redirect()->back();
		}
		if ($accessory->slug != $detail) {
			return redirect(route('laptop.accessory.detail', $accessory->slug));
		}

		if ($accessory->color->count() <= 0 || $accessory->color->first()->config->count() <= 0) {
			return redirect()->back();
		}

		$reviews = Review::where('product_id', $accessory->id)->where('parent_id', 0)->limit(5)->get();

		return view('laptop.accessory.detail', compact('accessory', 'reviews'));
	}

	public function category($slug, Request $request)
	{
	    $accessory = Category::where('type', 'phu-kien')->where('slug', $slug)->where('parent_id', 0)->first();
	    if(!$accessory){
	        return redirect()->back();
	    }
	    
	    $accessories = Category::where('type', 'phu-kien')->where('parent_id', 0)->get();
	    
		$products = Product::where('type', '=', 'phu-kien')->where('category_id', $accessory->id)->where('active', 1)->limit(20)->get();

		return view('laptop.accessory.category', compact('products', 'accessories', 'accessory'));
	}
}
