<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Model\Property;
use Auth;

class PropertyController extends Controller
{
    public function index(){
        if(!Auth::user() || !Auth::user()->isAdminOrSuper()){
            return redirect(route('admin.index.index'));
        }
    	$properties = Property::orderBy('id', 'desc')->where('parent_id', 0)->paginate(10);
    	return view('admin.property.index', compact('properties'));
    }

    public function getAdd(){
    	return view('admin.property.add');
    }

    public function postAdd(Request $request){
    	$request->validate([
    		'name' => 'required',
    		'value' => 'required',
    		'type' => 'required',
    		'isMain' => 'required',
    	]);
    	$property = new Property();
    	$property->name = $request->name;
    	$property->value = $request->value;
    	$property->type = $request->type;
    	$property->isMain = 0;
    	if($request->isMain){
    		$property->isMain = 1;
    	}
    	$property->icon = $request->icon;
    	$property->ordinarily = $request->ordinarily;
    	$property->url = $request->url;
    	$property->parent_id = $request->parent_id;
    	$property->save();
    	return redirect()->route('admin.property.index')->with('success', 'Thêm thành công');
    }

    public function getEdit(Request $request){
    	$id = $request->id;

    	$properties = Property::orderBy('id', 'desc')->where('parent_id', 0)->get();
    	$property = Property::find($id);
    	if(!$property){
    		return redirect()->back('error', 'Không tìm thấy thuộc tính có id = '.$id);
    	}

    	// get parent option.
    	$optionparent = '';
    	foreach ($properties as $pro) {
    		if($pro->id == $property->parent_id){
    			$optionparent .= '<option value="'.$pro->id.'" selected>'.$pro->name.'</option>';
    		}else{
    			$optionparent .= '<option value="'.$pro->id.'">'.$pro->name.'</option>';
    		}
    	}

    	// get type option
    	$optiontype = '<option value="Máy tính" selected>Máy tính</option>
                   <option value="Điện thoại">Điện thoại</option>';
    	if($property->type == 'Điện thoại'){
    		$optiontype = '<option value="Máy tính">Máy tính</option>
                   	  <option value="Điện thoại" selected>Điện thoại</option>';
    	}

    	// get checked active
    	$checked = 0;
    	if($property->isMain){
    		$checked = 'checked';
    	}

    	$route = route("admin.property.edit", $id);
    	$form = '<form action="'.$route.'" method="post">'
            .csrf_field().
            '<div class="p-5 grid grid-cols-12 gap-4 row-gap-3">
                <div class="col-span-12 sm:col-span-6">
                    <label>Tên thuộc tính</label>
                    <input type="text" name="name" value="'.$property->name.'" class="input w-full border mt-2 flex-1" placeholder="Nhập tên thuộc tính">
                </div>
                <div class="col-span-12 sm:col-span-6">
                    <label>Giá trị</label>
                    <input type="text" name="value" value="'.$property->value.'" class="input w-full border mt-2 flex-1" placeholder="Nhập giá trị">
                </div>
                <div class="col-span-12 sm:col-span-6">
                    <label>Loại máy</label>
                    <select class="input w-full border mt-2 flex-1" name="type">'
                    	.$optiontype.
                    '</select>
                </div>
                <div class="col-span-12 sm:col-span-6">
                    <label style="display: block">Quan trọng</label>
                    <div class="mt-2">
                        <input class="input show-code input--switch border" name="isMain" type="checkbox" '.$checked.'>
                    </div>
                </div>
                <div class="col-span-12 sm:col-span-6">
                    <label>Icon xem tại: </label>
                    <input type="text" name="icon" value="'.$property->icon.'" class="input w-full border mt-2 flex-1" placeholder="Nhập icon">
                </div>
                <div class="col-span-12 sm:col-span-6">
                    <label>Vị trí</label>
                    <input type="number" name="ordinarily" value="'.$property->ordinarily.'" class="input w-full border mt-2 flex-1" placeholder="Nhập vị trí">
                </div>
                <div class="col-span-12 sm:col-span-6">
                    <label>Thuộc tính cha</label>
                    <select class="input w-full border mt-2 flex-1" name="parent_id">
                        <option value="0">Không</option>'
                        .$optionparent.
                    '</select>
                </div>
                <div class="col-span-12 sm:col-span-6">
                    <label>Link dẫn</label>
                    <input type="text" name="url" value="'.$property->url.'" class="input w-full border mt-2 flex-1" placeholder="Nhập link">
                </div>
            </div>
            <div class="px-5 py-3 text-right border-t border-gray-200 dark:border-dark-5">
                <button type="button" data-dismiss="modal" class="button w-20 border text-gray-700 dark:border-dark-5 dark:text-gray-300 mr-1">Hủy</button>
                <button type="submit" class="button w-20 bg-theme-1 text-white">Thêm</button>
            </div>
        </form>';
        return $form;
    }

    public function postEdit(Request $request, $id){
    	$request->validate([
    		'name' => 'required',
    		'value' => 'required',
    		'type' => 'required',
    		'isMain' => 'required',
    	]);

    	$property = Property::find($id);
    	if(!$property){
    		return redirect()->back('error', 'Không tìm thấy thuộc tính có id = '.$id);
    	}
    	$property->name = $request->name;
    	$property->value = $request->value;
    	$property->type = $request->type;
    	$property->isMain = 0;
    	if($request->isMain){
    		$property->isMain = 1;
    	}
    	$property->icon = $request->icon;
    	$property->ordinarily = $request->ordinarily;
    	$property->url = $request->url;
    	$property->parent_id = $request->parent_id;
    	$property->update();
    	return redirect()->route('admin.property.index')->with('success', 'Sửa thành công');
    }

    public function delete($id){
    	$property = Property::find($id);
    	if(!$property){
    		return redirect()->back('error', 'Không tìm thấy thuộc tính có id = '.$id);
    	}
    	$property->delete();
    	return redirect()->route('admin.property.index')->with('success', 'Xóa thành công');
    }
}
