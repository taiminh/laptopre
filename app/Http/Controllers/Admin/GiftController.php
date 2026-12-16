<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Model\Gift;
use App\Model\Product;
use App\Model\Color;
use App\Model\Config;
use Auth;

class GiftController extends Controller
{
	public function index()
	{
	    if(!Auth::user() || !Auth::user()->isAdminOrSuper()){
            return redirect(route('admin.index.index'));
        }
		$gifts = Gift::orderBy('id', 'desc')->get();
		return view('admin.gift.index', compact('gifts'));
	}

	public function getAdd()
	{
		return view('admin.gift.add');
	}

	public function postAdd(Request $request)
	{
		$request->validate([
			'name' => 'required',
			'description' => 'required'
		], [
			'name.required' => 'Bạn cần nhập tên quà tặng',
			'description.required' => 'Bạn cần nhập nội dung quà tặng',
		]);

		$product = new Product();
		$product->name = $request->name;
		$product->type = 'phu-kien';
		$product->slug = str_slug($request->name);
		$product->active = 1;

		$file = null;
		if ($request->file('icon')) {
			$imageService = app(\App\Services\ImageUploadService::class);
			$file = $imageService->storeUploaded($request->file('icon'), 'product', [
				'profile' => 'logo',
				'prefix'  => 'gift',
				'max_kb'  => 200,
			]);
			$product->picture = $file;
		}

		$product->save();

		$color = new Color();
		$color->code = '#000';
		$color->product_id = $product->id;
		$color->save();

		$config = new Config();
		$config->name = $product->name;
		$config->price = $request->price;
		$config->price_promotion = $request->price;
		$config->price_online = $request->price;
		$config->color_id = $color->id;
		$config->save();


		$gift = new Gift();
		$gift->name = $request->name;
		$gift->description = $request->description;
		$gift->link = $request->link;
		$gift->price = $request->price;
		$gift->product_id = $product->id;
		$gift->icon = $file;
		$gift->save();


		return redirect(route('admin.gift.index'))->with('success', 'Thêm quà tặng thành công');
	}

	public function getEdit($id)
	{
		$gift = Gift::find($id);
		if (!$gift) {
			return redirect(route('admin.gift.index'))->with('error', 'Không tồn tại quà tặng trên');
		}
		return view('admin.gift.edit', compact('gift'));
	}

	public function postEdit(Request $request, $id)
	{
		$request->validate([
			'name' => 'required',
			'description' => 'required'
		], [
			'name.required' => 'Bạn cần nhập tên quà tặng',
			'description.required' => 'Bạn cần nhập nội dung quà tặng',
		]);

		$gift = Gift::find($id);
		if (!$gift) {
			return redirect(route('admin.gift.index'))->with('error', 'Không tồn tại quà tặng trên');
		}
		$gift->name = $request->name;
		$gift->description = $request->description;
		$gift->link = $request->link;

		$gift->price = $request->price;

		if ($request->file('icon')) {
			$imageService = app(\App\Services\ImageUploadService::class);
			$imageService->deleteIfLocal($gift->icon);

			$gift->icon = $imageService->storeUploaded($request->file('icon'), 'product', [
				'profile' => 'logo',
				'prefix'  => 'gift',
				'max_kb'  => 200,
			]);
		}

		$gift->update();

		return redirect(route('admin.gift.index'))->with('success', 'Sửa quà tặng thành công');
	}

	public function delete($id)
	{
		$gift = Gift::find($id);
		if (!$gift) {
			return redirect(route('admin.gift.index'))->with('error', 'Không tồn tại quà tặng trên');
		}
		if ($gift->icon) {
			$app_path = str_replace("\\", '/', public_path());
			$file = $app_path . '/upload/' . $gift->icon;
			if (file_exists($file)) {
				unlink($file);
			}
		}
		$gift->delete();
		return redirect(route('admin.gift.index'))->with('success', 'Xoá quà tặng thành công');
	}
}
