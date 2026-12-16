<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Model\Telephone;
use Auth;

class TelephoneController extends Controller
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
        $telephones = Telephone::orderBy('id', 'desc')->get();
        return view('admin.telephone.index', compact('telephones'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('admin.telephone.add');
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
            'phone' => 'required',
        ]);
        $phone = new Telephone();
        $phone->phone = $request->phone;
        $phone->name = $request->name;
        $phone->zalo = $request->zalo;
        $phone->facebook = $request->facebook;
        $phone->save();
        return redirect(route('admin.telephone.index'))->with('msg', 'Thêm thành công');
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $telephone = Telephone::find($id);
        return view('admin.telephone.edit', compact('telephone'));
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
        $request->validate([
            'phone' => 'required',
        ]);
        $phone = Telephone::find($id);
        $phone->phone = $request->phone;
        $phone->name = $request->name;
        $phone->zalo = $request->zalo;
        $phone->facebook = $request->facebook;
        $phone->update();
        return redirect(route('admin.telephone.index'))->with('msg', 'Sửa thành công');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function delete($id){
        $phone = Telephone::find($id);
        $phone->delete();
        return redirect(route('admin.telephone.index'))->with('msg', 'Xoá thành công');
    }
    public function destroy($id)
    {
        //
    }
}
