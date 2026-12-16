<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Model\BranchMarket;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Auth;

class BranchController extends Controller
{
	/**
	 * Display a listing of the resource.
	 *
	 * @return \Illuminate\Http\Response
	 */
	public function index()
	{
	    if(!Auth::user() || !Auth::user()->isAdminOrSuper()){
            return redirect(route('admin.index.index'));
        }
		$branchMarkets = BranchMarket::orderBy('id', 'desc')->get();
		return view('admin.branch.index', compact('branchMarkets'));
	}

	/**
	 * Show the form for creating a new resource.
	 *
	 * @return \Illuminate\Http\Response
	 */
	public function create()
	{
		return view('admin.branch.add');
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
			'name' => 'required',
			'content' => 'required',
			'map' => 'required',
			'address' => 'required',
			'activity' => 'required',
			'telesale' => 'required',
			'image' => 'required',
		], [
			'name.required' => 'Bạn cần nhập tên chi nhánh',
			'content.required' => 'Bạn cần nhập nội dung mô tả chi nhánh',
			'map.required' => 'Bạn cần nhập bản đồ chi nhánh',
			'address.required' => 'Bạn cần nhập địa chỉ chi nhánh',
			'activity.required' => 'Bạn cần nhập giờ hoạt động chi nhánh',
			'telesale.required' => 'Bạn cần nhập số điện thoại chi nhánh',
			'image.required' => 'Bạn cần nhập hình đại diện chi nhánh',
		]);

		if ($request->hasFile('image')) {
			$imageService = app(\App\Services\ImageUploadService::class);
			$request->image = $imageService->storeUploaded($request->file('image'), 'picture', [
				'profile' => 'photo',
				'prefix'  => 'branch',
				'max_kb'  => 200,
			]);
		}

		BranchMarket::create([
			'name' => $request->name,
			'icon' => $request->icon,
			'content' => $request->content,
			'map' => $request->map,
			'address' => $request->address,
			'activity' => $request->activity,
			'telesale' => $request->telesale,
			'image' => $request->image
		]);

		return redirect(route('admin.branch.index'))->with('status', 'Thêm chi nhánh thành công');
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
		$branch = BranchMarket::find($id);
		return view('admin.branch.edit', compact('branch'));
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
		$branchMarket = BranchMarket::find($id);

		$request->validate([
			'name' => 'required',
			'content' => 'required',
			'map' => 'required',
			'address' => 'required',
			'activity' => 'required',
			'telesale' => 'required',
		], [
			'name.required' => 'Bạn cần nhập tên chi nhánh',
			'content.required' => 'Bạn cần nhập nội dung mô tả chi nhánh',
			'map.required' => 'Bạn cần nhập bản đồ chi nhánh',
			'address.required' => 'Bạn cần nhập địa chỉ chi nhánh',
			'activity.required' => 'Bạn cần nhập giờ hoạt động chi nhánh',
			'telesale.required' => 'Bạn cần nhập số điện thoại chi nhánh',
		]);

		if ($request->file('image')) {
			$imageService = app(\App\Services\ImageUploadService::class);
			$imageService->deleteIfLocal($branchMarket->image);

			$request->image = $imageService->storeUploaded($request->file('image'), 'picture', [
				'profile' => 'photo',
				'prefix'  => 'branch',
				'max_kb'  => 200,
			]);
		} else {
			$request->image = $branchMarket->image;
		}

		BranchMarket::where('id', $id)->update([
			'name' => $request->name,
			'icon' => $request->icon,
			'content' => $request->content,
			'map' => $request->map,
			'address' => $request->address,
			'activity' => $request->activity,
			'telesale' => $request->telesale,
			'image' => $request->image
		]);

		return redirect(route('admin.branch.index'))->with('success', 'Cập nhật chi nhánh thành công');
	}

	/**
	 * Remove the specified resource from storage.
	 *
	 * @param  int  $id
	 * @return \Illuminate\Http\Response
	 */
	public function destroy($id)
	{
		$branchMarket = BranchMarket::find($id);
		$branchMarket->delete();

		return redirect(route('admin.branch.index'))->with('success', 'Xóa chi nhánh thành công');
	}
}
