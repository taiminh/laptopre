<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Model\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Auth;

class SettingController extends Controller
{
	/**
	 * Display a listing of the resource.
	 *
	 * @return \Illuminate\Http\Response
	 */
	public function index()
	{
	   // $setting = Setting::where('id', '>', 58)->get();
	   // foreach($setting as $se){
	   //     $se->key = str_replace('banner', 'slide', $se->key);
	   //     $se->update();
	   // }
	    if(Auth::user()->role != 0){
            return redirect(route('admin.index.index'));
        }
		$settings = Setting::where('parent_id', 0)->orderBy('id', 'desc')->get();
		return view('admin.setting.index', compact('settings'));
	}

	/**
	 * Show the form for creating a new resource.
	 *
	 * @return \Illuminate\Http\Response
	 */
	public function create()
	{
	    $parent_settings = Setting::where('parent_id', 0)->get();
		return view('admin.setting.add', compact('parent_settings'));
	}

	/**
	 * Store a newly created resource in storage.
	 *
	 * @param  \Illuminate\Http\Request  $request
	 * @return \Illuminate\Http\Response
	 */
	public function store(Request $request)
	{
		$request->validate([
			'key' => 'required',
		], [
			'key.required' => 'Bạn cần nhập từ khoá',
		]);
		
		$parent_key = '';
        if($request->parent_id){
            $parent_key = Setting::findOrFail($request->parent_id)->key;
        }
        
        $value = $request->value;
        if($request->file('value')){
            $value = app(\App\Services\ImageUploadService::class)->storeUploaded($request->file('value'), 'setting', [
                'profile'            => 'banner',
                'prefix'             => 'setting',
                'max_kb'             => 200,
                'with_upload_prefix' => true,
            ]);
        }
        
		$setting = new Setting();
		$setting->key = $request->key;
		$setting->value = $value;
		$setting->parent_id = $request->parent_id;
		$setting->save();

		return redirect(route('admin.setting.index'))->with('status', 'Thêm giá trị thành công');
	}

	/**
	 * Display the specified resource.
	 *
	 * @param  int  $id
	 * @return \Illuminate\Http\Response
	 */
	public function show($id)
	{
		//
	}

	/**
	 * Show the form for editing the specified resource.
	 *
	 * @param  int  $id
	 * @return \Illuminate\Http\Response
	 */
	public function edit($id)
	{
	    $parent_settings = Setting::where('parent_id', 0)->get();
		$setting = Setting::find($id);
		return view('admin.setting.edit', compact('setting', 'parent_settings'));
	}

	/**
	 * Update the specified resource in storage.
	 *
	 * @param  \Illuminate\Http\Request  $request
	 * @param  int  $id
	 * @return \Illuminate\Http\Response
	 */
	public function update(Request $request, $id)
	{
		$setting = Setting::find($id);
		
		$value = $request->value;
		
		
        if($request->file('value')){
	        $imageService = app(\App\Services\ImageUploadService::class);
	        $imageService->deleteIfLocal($setting->value);
            $value = $imageService->storeUploaded($request->file('value'), 'setting', [
                'profile'            => 'banner',
                'prefix'             => 'setting',
                'max_kb'             => 200,
                'with_upload_prefix' => true,
            ]);
        }
        
		$setting->key = $request->key;
		$setting->value = $value;
		$setting->update();

		return redirect(route('admin.setting.index'))->with('success', 'Cập nhật giá trị thành công');
	}

	/**
	 * Remove the specified resource from storage.
	 *
	 * @param  int  $id
	 * @return \Illuminate\Http\Response
	 */
	public function destroy($id)
	{
		$setting = Setting::find($id);
// 		$setting->delete();

		return redirect(route('admin.setting.index'))->with('success', 'Xóa giá trị thành công');
	}

	public function delete($id){
	    $setting = Setting::find($id);
	    $setting->delete();
	    return redirect(route('admin.setting.index'))->with('success', 'Xóa giá trị thành công');
	}
}
