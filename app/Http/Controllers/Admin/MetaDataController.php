<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Model\MetaData;
use Auth;

class MetaDataController extends Controller
{
	/**
	 * Display a listing of the resource.
	 *
	 * @return \Illuminate\Http\Response
	 */
	public function index()
	{
	    if(Auth::user()->role != 0){
            return redirect(route('admin.index.index'));
        }
		$metadatas = MetaData::orderBy('id', 'desc')->get();
		return view('admin.metadata.index', compact('metadatas'));
	}

	/**
	 * Show the form for creating a new resource.
	 *
	 * @return \Illuminate\Http\Response
	 */
	public function create()
	{
		return view('admin.metadata.add');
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
			'value' => 'required',
		], [
			'key.required' => 'Bạn cần nhập giá trị',
			'value.required' => 'Bạn cần nhập nội dung',
		]);

		$metadata = new MetaData();
		$metadata->key = $request->key;
		$metadata->value = $request->value;
		$metadata->type = $request->type;
		$metadata->save();
		
		return redirect(route('admin.metadata.index'))->with('status', 'Thêm giá trị thành công');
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
		$metadata = MetaData::find($id);
		return view('admin.metadata.edit', compact('metadata'));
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
		$metadata = MetaData::find($id);

		$request->validate([
			'key' => 'required',
			'value' => 'required',
		], [
			'key.required' => 'Bạn cần nhập giá trị',
			'value.required' => 'Bạn cần nhập nội dung',
		]);

        $metadata->key = $request->key;
		$metadata->value = $request->value;
		$metadata->type = $request->type;
		$metadata->update();
        

		return redirect(route('admin.metadata.index'))->with('success', 'Cập nhật giá trị thành công');
	}

	/**
	 * Remove the specified resource from storage.
	 *
	 * @param  int  $id
	 * @return \Illuminate\Http\Response
	 */
	public function destroy($id)
	{
		$metadata = MetaData::find($id);
		$metadata->delete();

		return redirect(route('admin.metadata.index'))->with('success', 'Xóa giá trị thành công');
	}
}
