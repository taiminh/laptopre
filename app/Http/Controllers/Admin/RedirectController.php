<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Model\Redirect;
use Illuminate\Support\Facades\Cache;

class RedirectController extends Controller
{
	/**
	 * Display a listing of the resource.
	 *
	 * @return \Illuminate\Http\Response
	 */
	public function index()
	{
		$redirects = Redirect::orderBy('id', 'desc')->get();
		return view('admin.redirect.index', compact('redirects'));
	}

	/**
	 * Show the form for creating a new resource.
	 *
	 * @return \Illuminate\Http\Response
	 */
	public function create()
	{
		return view('admin.redirect.add');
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
			'from' => 'required',
			'to' => 'required'
		], [
			'question.required' => 'Bạn cần nhập đường dẫn đến',
			'answer.required' => 'Bạn cần nhập đường dẫn đi',
		]);


		Redirect::create([
			'from' => $request->from,
			'to' => $request->to,
		]);

		Cache::forget('seo_redirect_map_v1');
		return redirect(route('admin.redirect.index'))->with('status', 'Thêm thành công');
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
		$redirect = Redirect::find($id);
		return view('admin.redirect.edit', compact('redirect'));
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
		$Redirect = Redirect::find($id);

		$request->validate([
			'from' => 'required',
			'to' => 'required'
		], [
			'question.required' => 'Bạn cần nhập đường dẫn đến',
			'answer.required' => 'Bạn cần nhập đường dẫn đi',
		]);


		Redirect::where('id', $id)->update([
			'from' => $request->from,
			'to' =>	$request->to,
		]);

		Cache::forget('seo_redirect_map_v1');
		return redirect(route('admin.redirect.index'))->with('success', 'Cập nhật thành công');
	}

	/**
	 * Remove the specified resource from storage.
	 *
	 * @param  int  $id
	 * @return \Illuminate\Http\Response
	 */
	public function destroy($id)
	{
		$redirect = Redirect::find($id);
		$redirect->delete();

		Cache::forget('seo_redirect_map_v1');
		return redirect(route('admin.redirect.index'))->with('success', 'Xóa câu hỏi thành công');
	}
	
	
	public function delete($id){
		$redirect = Redirect::find($id);
		$redirect->delete();

		Cache::forget('seo_redirect_map_v1');
		return redirect(route('admin.redirect.index'))->with('success', 'Xóa câu hỏi thành công');
	}
}
