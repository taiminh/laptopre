<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Model\Promotion;
use Auth;

class PromotionController extends Controller
{
    public function index(){
        if(!Auth::user() || !Auth::user()->isAdminOrSuper()){
            return redirect(route('admin.index.index'));
        }
    	$promotions = Promotion::orderBy('id', 'desc')->where('upsale', 0)->get();
    	$upsales = Promotion::orderBy('id', 'desc')->where('upsale', 1)->get();
    	return view('admin.promotion.index', compact('promotions', 'upsales'));
    }

    public function getAdd(){
    	return view('admin.promotion.add');
    }

    public function postAdd(Request $request){
    	$request->validate([
            'name' => 'required',
            'description' => 'required'
        ], [
            'name.required' => 'Bạn cần nhập tên khuyến mãi',
            'description.required' => 'Bạn cần nhập nội dung khuyến mãi',
        ]);

        $promotion = new Promotion();
        $promotion->name = $request->name;
        $promotion->description = \App\Support\AppleProseNormalizer::normalize($request->description, (string) $request->name);
        $promotion->link = $request->link;
        $promotion->product_arr = $request->product_arr;
        $promotion->upsale = $request->upsale;

        if($request->file('icon')){
            $promotion->icon = app(\App\Services\ImageUploadService::class)->storeUploaded($request->file('icon'), 'icon', [
                'profile' => 'logo',
                'prefix'  => 'icon',
                'max_kb'  => 200,
            ]);
        }
        $promotion->save();
        \App\Support\MerchantPricing::flushCache();
        return redirect(route('admin.promotion.index'))->with('success', 'Thêm khuyến mãi thành công');
    }

    public function getEdit($id){
    	$promotion = Promotion::find($id);
    	if(!$promotion){
    		return redirect(route('admin.promotion.index'))->with('error', 'Không tồn tại khuyến mãi trên');
    	}
    	return view('admin.promotion.edit', compact('promotion'));
    }

    public function postEdit(Request $request, $id){
    	$request->validate([
            'name' => 'required',
            'description' => 'required'
        ], [
            'name.required' => 'Bạn cần nhập tên khuyến mãi',
            'description.required' => 'Bạn cần nhập nội dung khuyến mãi',
        ]);

        $promotion = Promotion::find($id);
    	if(!$promotion){
    		return redirect(route('admin.promotion.index'))->with('error', 'Không tồn tại khuyến mãi trên');
    	}
        $promotion->name = $request->name;
        $promotion->description = \App\Support\AppleProseNormalizer::normalize($request->description, (string) $request->name);
        $promotion->link = $request->link;
        $promotion->product_arr = $request->product_arr;
        $promotion->upsale = $request->upsale;

        if($request->file('icon')){
            $imageService = app(\App\Services\ImageUploadService::class);
            $imageService->deleteIfLocal($promotion->icon);
            $promotion->icon = $imageService->storeUploaded($request->file('icon'), 'icon', [
                'profile' => 'logo',
                'prefix'  => 'icon',
                'max_kb'  => 200,
            ]);
        }
        $promotion->update();
        \App\Support\MerchantPricing::flushCache();
        return redirect(route('admin.promotion.index'))->with('success', 'Sửa khuyến mãi thành công');
    }

    public function delete($id){
    	$promotion = Promotion::find($id);
    	if(!$promotion){
    		return redirect(route('admin.promotion.index'))->with('error', 'Không tồn tại khuyến mãi trên');
    	}
    	if($promotion->icon){
	        $app_path = str_replace("\\", '/', public_path());
	        $file = $app_path.'/upload/'.$promotion->icon;
	        if (file_exists($file)){
	            unlink($file);
	        }
	    }
	    $promotion->delete();
        \App\Support\MerchantPricing::flushCache();
    	return redirect(route('admin.promotion.index'))->with('success', 'Xoá khuyến mãi thành công');
    }
}
