<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Model\Blog\CategoryBlog;
use Auth;

class CategoryBlogController extends Controller
{
    public function index(){
        if(!Auth::user() || !Auth::user()->isAdminOrSuper()){
            return redirect(route('admin.index.index'));
        }
    	$categoryblogs = CategoryBlog::orderBy('id', 'desc')->get();
    	return view('admin.categoryblog.index', compact('categoryblogs'));
    }
    public function getAdd(){
    	return view('admin.categoryblog.add');
    }
    public function postAdd(Request $request){
    	$request->validate([
    		'name' => 'required',
    	]);

    	$category = new CategoryBlog();
    	$category->name = $request->name;
    	$category->slug = str_slug($request->name);
    	$category->description = $request->description;
    	if($request->file('banner')){
            $imageService = app(\App\Services\ImageUploadService::class);
            $category->banner = $imageService->storeUploaded($request->file('banner'), 'banner', [
                'profile' => 'banner',
                'prefix'  => 'banner',
                'max_kb'  => 200,
            ]);
        }

    	$category->save();
    	return redirect(route('admin.categoryblog.index'))->with('msg', 'Thêm thành công');
    }
    public function getEdit($id){
    	$categoryblog = CategoryBlog::find($id);
    	return view('admin.categoryblog.edit', compact('categoryblog'));
    }
    public function postEdit(Request $request,$id){
    	$request->validate([
    		'name' => 'required',
    	]);
    	$categoryblog = CategoryBlog::find($id);
    	$categoryblog->name = $request->name;
    	$categoryblog->slug = str_slug($request->name);
    	$categoryblog->description = $request->description;

    	if($request->file('banner')){
            $imageService = app(\App\Services\ImageUploadService::class);
            $imageService->deleteIfLocal($categoryblog->banner);

            $categoryblog->banner = $imageService->storeUploaded($request->file('banner'), 'banner', [
                'profile' => 'banner',
                'prefix'  => 'banner',
                'max_kb'  => 200,
            ]);
        }

    	$categoryblog->update();
    	return redirect(route('admin.categoryblog.index'))->with('msg', 'Sửa thành công');
    }
    public function delete($id){
    	$categoryblog = CategoryBlog::find($id);

        if($categoryblog && $categoryblog->banner){
            app(\App\Services\ImageUploadService::class)->deleteIfLocal($categoryblog->banner);
        }

    	$categoryblog->delete();
    	return redirect(route('admin.categoryblog.index'))->with('msg', 'Xoá thành công');
    }
}
