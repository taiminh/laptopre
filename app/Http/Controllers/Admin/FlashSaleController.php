<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Model\FlashSale;
use App\Model\Setting;
use App\Model\Product;
use App\Model\Config;

class FlashSaleController extends Controller
{
    public function index(){
        $laptops = Product::where('flash_sale', 1)->where('type', 'laptop')->withCount('flashsale')->orderBy('flashsale_count', 'desc')->orderBy('condition', 'desc')->get();
        $maybans = Product::where('flash_sale', 1)->where('type', 'may-ban')->withCount('flashsale')->orderBy('flashsale_count', 'desc')->orderBy('condition', 'desc')->get();
        $thietbivanphongs = Product::where('flash_sale', 1)->where('type', 'thiet-bi-van-phong')->withCount('flashsale')->orderBy('flashsale_count', 'desc')->orderBy('condition', 'desc')->get();
        $phukiens = Product::where('flash_sale', 1)->where('type', 'phu-kien')->withCount('flashsale')->orderBy('flashsale_count', 'desc')->orderBy('condition', 'desc')->get();
        return view('admin.flashsale.index', compact('laptops', 'maybans', 'thietbivanphongs', 'phukiens'));
    }
    
    public function addFlashSale($id){
        $product = Product::findOrFail($id);
        return view('admin.flashsale.addFlashSale', compact('product'));
    }
    
    public function getFlashSale(Request $request){
        $id = $request->id;
        $sale_config_id = $request->sale_config_id;
        $flashsale = Product::findOrFail($id);
        $option = '<input type="number" class="form-control d-none" id="inputEmail2" placeholder="Nhập id" name="product_id" value="'.$id.'">
        <label class="font-weight-bold" for="exampleFormControlTextarea1"> Thêm flashsale (Giá cũ:'.$flashsale->min_price.'):</label>
        <select class="form-control" name="config_id">';
        $arr_id = explode(' ', $sale_config_id);
        
        $i = 0;
        foreach ($flashsale->color as $color){
            foreach ($color->config as $config){
                if (!in_array($config->id, $arr_id)) {
                    $option .= '<option value="'.$config->id.'">'. $config->name. ' - '. $color->code . '</option>';
                    $i++;
                }
            }
        }
        if(!$i){
            $option .= '<option value="">Hết cấu hình</option>';
        }
        $option .= '</select>';
        return $option;
    }
    
    public function postFlashSale(Request $request){
        $fsale = new FlashSale();
        $fsale->config_id = $request->config_id;
        $fsale->product_id = $request->product_id;
        $fsale->qty = $request->qty;
        $fsale->pro_price = $request->pro_price;
        if($request->price){
            $fsale->price = $request->price;
        }else{
            $config = Config::find($request->config_id);
            if(!$config){
                return redirect()->back()->with('error', 'Hết cấu hình hoặc cấu hình không tồn tại');
            }
            $fsale->price = $config->price;
        }
        $fsale->type = $request->type;
        $fsale->date_end = strtotime($request->date_end);
        $fsale->active = 1;
        $fsale->save();
        
        return redirect()->route('admin.flashsale.index')->with('success', 'Thêm thành công');
    }
    
    public function getFlashSaleEdit(Request $request){
        $flashsale = FlashSale::findOrFail($request->id);
        if(!$flashsale){
            return redirect()->back()->with('error', 'Hết cấu hình hoặc cấu hình không tồn tại');
        }
        $option_config = '<form action="'. route('admin.flashsale.postFlashSaleEdit', $flashsale->id) .'" method="post" id="add-flash-sale">'
            .csrf_field().
          '<div class="modal-body row">
            <div class="form-group col-md-6 fill">
                <label class="font-weight-bold" for="exampleFormControlTextarea1"> Tên cấu hình:</label>
                <select class="form-control" name="config_id" disabled>
                    <option value="'.$flashsale->config->id.'">'. $flashsale->config->name.'</option>
                </select>
            </div>
          ';
        
        $option_config .= '';

        
        if($flashsale->type == 0){
            $option_type = '<option value="0" selected>Flash Sale</option>
                <option value="1">Mua online</option>';
        }else{
            $option_type = '<option value="0">Flash Sale</option>
                <option value="1" selected>Mua online</option>';
        }
        
        $form = $option_config.'<div class="form-group col-md-6 fill">
                <label class="font-weight-bold" for="inputEmail4">Ngày kết thúc</label>
                <input type="date" class="form-control" id="inputEmail4" placeholder="Nhập ngày kết thúc" name="date_end" value="'. date('Y-m-d', $flashsale->date_end) .'" required>
              </div>
              <div class="form-group col-md-6 fill">
                <label class="font-weight-bold" for="inputEmail3">Số lượng (*):</label>
                <input type="number" class="form-control" id="inputEmail3" placeholder="Nhập số lượng" name="qty" value="'. $flashsale->qty .'" required>
              </div>
              <div class="form-group col-md-6 fill">
                <label class="font-weight-bold" for="inputEmail2">Giá khuyến mãi(Giá cũ:'.$flashsale->min_price.') (*):</label>
                <input type="number" class="form-control" id="inputEmail2" placeholder="Nhập giá khuyến mãi" name="pro_price" value="'. $flashsale->pro_price .'" required>
              </div>
              <div class="form-group col-md-6 fill">
                <label class="font-weight-bold" for="inputEmail2">Loại khuyến mãi (*):</label>
                <select class="form-control" name="type">'.
                    $option_type
                .'</select>
              </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-primary">Sửa</button>
          </div>
        </form>';
          return $form;
    }
    
    public function postFlashSaleEdit(Request $request, $id){
        $fsale = FlashSale::findOrFail($id);
        if(!$fsale){
            return redirect()->back()->with('error', 'Hết cấu hình hoặc cấu hình không tồn tại');
        }
        $fsale->qty = $request->qty;
        $fsale->pro_price = $request->pro_price;
        $fsale->price = $request->price;
        $fsale->type = $request->type;
        $fsale->date_end = strtotime($request->date_end);
        $fsale->update();
        return redirect()->route('admin.flashsale.index')->with('success', 'Sửa thành công');
    }
    
    public function update(Request $request, $id){
        
    }
    
    public function deleteFlashSale($id){
        $sale = FlashSale::findOrFail($id);
        $sale->delete();
        return redirect()->back()->with('success', 'Xoá thành công');
    }
    
    public function deleteProduct($id){
        $product = Product::findOrFail($id);
        $product->flash_sale = 0;
        $product->update();
        $sales = FlashSale::where('product_id', $id)->get();
        foreach($sales as $sale){
            $sale->delete();
        }
        
        return redirect()->back()->with('success', 'Xoá thành công');
    }
	
	public function active(Request $request)
	{
		$id = $request->id;
		$flashsale = FlashSale::find($id);
		if (!$flashsale) {
			return redirect()->back()->with('error', 'Không tồn tại sản phẩm trên');
		}
		if ($flashsale->type == 0) {
			$flashsale->type = 1;
			$return = '<a href="javascript:void(0)" onclick="return getActive(' . $flashsale->id . ')" class="text-success">Mua online</a>';
		} else {
			$flashsale->type = 0;
			$return = '<a href="javascript:void(0)" onclick="return getActive(' . $flashsale->id . ')" class="text-success">Flash sale</a>';
		}
		$flashsale->update();
		return $return;
	}
	
	public function addSlide(Request $request){
	    if($request->file('picture')){
	        $imageService = app(\App\Services\ImageUploadService::class);
	        $setting = Setting::where('key', 'like', 'flashsale_banner')->first();
	        if ($setting && $setting->value) {
	            $imageService->deleteIfLocal($setting->value);
	        }
	        $value = $imageService->storeUploaded($request->file('picture'), 'flashsale', [
	            'profile'            => 'banner',
	            'prefix'             => 'flashsale',
	            'max_kb'             => 200,
	            'with_upload_prefix' => true,
	        ]);
	        if(!$setting){
	            $setting = new Setting();
    	        $setting->key = 'flashsale_banner';
    	        $setting->value = $value;
    	        $setting->parent_id = 91;
    	        $setting->save();
	        } else {
	            $setting->value = $value;
	            $setting->update();
	        }
        }else{
            return redirect()->back()->with('msg', 'Bạn chưa tải ảnh lên');
        }
    	return redirect()->back()->with('success', 'Tải lên thành công');
	}
	
	public function addPicture(Request $request){
	    $imageService = app(\App\Services\ImageUploadService::class);
	    foreach($request->all() as $key => $req){
            if($key != '_token'){
                $setting = Setting::where('key', 'like', $key)->first();
                if($key == 'flashsale_faq' || str_contains($key, 'link')){
                    if(!$setting){
                        $setting = new Setting();
                        $setting->parent_id = 58;
                        $setting->key = $key;
                        $setting->value = $req;
                        $setting->save();
                    }else{
                        $setting->value = $req;
                        $setting->update();
                    }
                }elseif($request->hasFile($key)){
                    if($setting && $setting->value){
                        $imageService->deleteIfLocal($setting->value);
                    }
        			$value = $imageService->storeUploaded($request->file($key), 'flashsale', [
        			    'profile'            => 'banner',
        			    'prefix'             => 'flashsale-' . $key,
        			    'max_kb'             => 200,
        			    'with_upload_prefix' => true,
        			]);
                    if(!$setting){
                        $setting = new Setting();
                        $setting->parent_id = 58;
                        $setting->key = $key;
                        $setting->value = $value;
                        $setting->save();
                    }else{
                        $setting->value = $value;
                        $setting->update();
                    }
                }
            }
        }
    	return redirect()->back()->with('success', 'Tải lên thành công');
	}
	
	public function deletePicture($id){
	    $setting = Setting::findOrFail($id);
	    
        if(@getimagesize('https://laptopre.vn'.$setting->value)){
        	$app_path = str_replace("\\", '/', public_path());
	        $file = $app_path.$setting->value;
	        if (file_exists($file)){
	            unlink($file);
	        }
	    }
	    $setting->value = "";
    	$setting->update();
    	return redirect()->back()->with('success', 'Xoá thành công');
	}
    
    public function getPrice(Request $request)
	{
		$id = $request->id;
		$type = $request->type;
		$price = $request->price;
		$config = FlashSale::find($id);
		if ($type == 'price') {
			$config->price = $price;
		} elseif ($type == 'pro_price') {
			$config->pro_price = $price;
		} 
		$config->update();
		return $price / 1000000 . ' triệu';
	}
    
    public function getQty(Request $request)
	{
		$id = $request->id;
		$qty = $request->qty;
		$config = FlashSale::find($id);
		$config->qty = $qty;
		$config->update();
		return true;
	}
    
    public function getDateEnd(Request $request)
	{
		$id = $request->id;
		$date = $request->date;
		$config = FlashSale::find($id);
		$config->date_end = strtotime($date);
		$config->update();
		return true;
	}
}
