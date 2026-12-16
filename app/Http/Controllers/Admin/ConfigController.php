<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Model\Color;
use App\Model\Config;
use Auth;

class ConfigController extends Controller
{
    public function getAdd($id){
        $color = Color::find($id);
        if(!$color){
            return redirect()->back();
        }
    	return view('admin.config.add', compact('color'));
    }
    public function postAdd(Request $request, $id){
    	$request->session()->flash('color', true);
		$request->validate([
			'name' => 'required',
			'price' => 'required',
			'color' => 'required',
		], [
			'name.required' => 'Bạn cần nhập tên cấu hình',
			'price.required' => 'Bạn cần nhập giá cấu hình',
			'color.required' => 'Bạn cần chọn màu sản phẩm',
		]);
        $seoFix = new \App\Services\SeoFixService();
        $lastConfig = null;
        foreach($request->color as $color){
            $config = new Config();
            $config->name = $request->name;
            $config->slug = \Illuminate\Support\Str::slug($request->name) ?: 'cau-hinh';
            $config->price = $request->price;
            $config->price_promotion = $request->price_promotion;
            $config->price_online = $request->price_online;
            $config->masanpham = $request->masanpham;
            $config->color_id = $color;
    		$config->description = $request->description;
    		$config->beauty_param = $request->beauty_param;
    		$config->noibat_param = $request->noibat_param;
            $config->save();
            $seoFix->normalizeSavedConfig($config);
            $lastConfig = $config;
        }

        $productId = $lastConfig && $lastConfig->color ? $lastConfig->color->product->id : $id;

        return redirect('/admin/product/edit/'.$productId.'#color')->with('success', 'Thêm cấu hình thành công');
    }

    public function getEdit($id){
    	$config = Config::find($id);

		if (!$config) {
			return redirect()->back()->with('error', 'Không tồn tại cấu hình trên');
		}

    	return view('admin.config.edit', compact('config'));
    }	

    public function postEdit(Request $request, $id)
	{
		$request->session()->flash('color', true);
		$request->validate([
			'name' => 'required',
			'price' => 'required',
		], [
			'name.required' => 'Bạn cần nhập tên cấu hình',
			'price.required' => 'Bạn cần nhập giá cấu hình',
		]);

		$config = Config::find($id);
		if (!$config) {
			return redirect()->back()->with('error', 'Không tồn tại cấu hình trên');
		}

		$oldSlug = (string) $config->slug;
		$productId = $config->color ? $config->color->product_id : null;
		$config->name = $request->name;
		$config->slug = (new \App\Services\SeoFixService())->makeUniqueConfigSlug($request->name, (int) $config->id, $productId ? (int) $productId : null);
		$config->price = $request->price;
		$config->price_promotion = $request->price_promotion;
		$config->price_online = $request->price_online;
		$config->masanpham = $request->masanpham;
		$config->description = $request->description;
		$config->beauty_param = $request->beauty_param;
		$config->noibat_param = $request->noibat_param;
		$config->update();

		if ($oldSlug !== '' && $oldSlug !== $config->slug && $config->color && $config->color->product) {
			$type = $config->color->product->type;
			$prefix = in_array($type, ['ram-laptop', 'ram-desktop', 'ssd', 'hang-thanh-ly'], true) ? '/hang-thanh-ly/' : '/' . $type . '/';
			if (!\DB::table('configs')->where('id', '!=', $config->id)->where('slug', $oldSlug)->exists()) {
				foreach (['', '/en'] as $lang) {
					$from = $lang . $prefix . $oldSlug;
					$to = $lang . $prefix . $config->slug;
					if (!\DB::table('redirects')->where('from', $from)->exists()) {
						\DB::table('redirects')->insert(['from' => $from, 'to' => $to, 'created_at' => now(), 'updated_at' => now()]);
					}
				}
				\Cache::forget('seo_redirect_map_v1');
			}
		}

		return redirect('/admin/product/edit/' . $config->color->product->id . '#color')->with('success', 'Sửa cấu hình thành công');
	}

	public function delete($id){
		session()->flash('color', true);
    	$config = Config::find($id);
    	if(!$config){
    		return redirect()->back()->with('error', 'Không tồn tại cấu hình trên');
    	}
        $id = $config->color->product->id;
    	$config->delete();
    	return redirect('/admin/product/edit/'.$id.'#color')->with('success', 'Xóa cấu hình thành công');
	}

	public function duplicate($id){
    	$config = Config::find($id);

        $configs = new Config();
        $configs->name = $config->name . ' - Copy';
        $configs->slug = \Illuminate\Support\Str::slug($configs->name) ?: 'cau-hinh';
        $configs->price = $config->price;
        $configs->price_promotion = $config->price_promotion;
        $configs->price_online = $config->price_online;
        $configs->masanpham = $config->masanpham;
        $configs->color_id = $config->color_id;
		$configs->description = $config->description;
		$configs->beauty_param = $config->beauty_param;
		$configs->noibat_param = $config->noibat_param;
        $configs->save();
        (new \App\Services\SeoFixService())->normalizeSavedConfig($configs);

		session()->flash('color', true);

    	return redirect('/admin/product/edit/'.$config->color->product->id.'#color')->with('success', 'Nhân bản cấu hình thành công');
	}

}
