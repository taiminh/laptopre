<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Model\Parameter;
use Auth;

class ParameterController extends Controller
{
	public function index()
	{
	    if(!Auth::user() || !Auth::user()->isAdminOrSuper()){
            return redirect(route('admin.index.index'));
        }
		$withTree = ['parent', 'child.parent', 'child.child.parent'];
		$l_parameters = Parameter::with($withTree)->orderBy('id', 'desc')->where('parent_id', 0)->where('type', 'like', 'laptop')->get();
		$p_parameters = Parameter::with($withTree)->orderBy('id', 'desc')->where('parent_id', 0)->where('type', 'like', 'may-ban')->get();
		$sr_parameters = Parameter::with($withTree)->orderBy('id', 'desc')->where('parent_id', 0)->where('type', 'like', 'man-hinh-may-tinh')->get();
		$t_parameters = Parameter::with($withTree)->orderBy('id', 'desc')->where('parent_id', 0)->where('type', 'like', 'may-tinh-bang')->get();
		$a_parameters = Parameter::with($withTree)->orderBy('id', 'desc')->where('parent_id', 0)->where('type', 'like', 'phu-kien')->get();
		$v_parameters = Parameter::with($withTree)->orderBy('id', 'desc')->where('parent_id', 0)->where('type', 'like', 'thiet-bi-van-phong')->get();
		$n_parameters = Parameter::with($withTree)->orderBy('id', 'desc')->where('parent_id', 0)->where('type', 'like', 'thiet-bi-mang')->get();
		$s_parameters = Parameter::with($withTree)->orderBy('id', 'desc')->where('parent_id', 0)->where('type', 'like', 'thiet-bi-luu-tru')->get();
		$ll_parameters = Parameter::with($withTree)->orderBy('id', 'desc')->where('parent_id', 0)->where('type', 'like', 'linh-kien-laptop')->get();
		$lp_parameters = Parameter::with($withTree)->orderBy('id', 'desc')->where('parent_id', 0)->where('type', 'like', 'linh-kien-pc')->get();
		$s_parameters = Parameter::with($withTree)->orderBy('id', 'desc')->where('parent_id', 0)->where('type', 'like', 'phan-mem')->get();
		$m_parameters = Parameter::with($withTree)->orderBy('id', 'desc')->where('parent_id', 0)->where('type', 'like', 'dien-thoai')->get();
		$sw_parameters = Parameter::with($withTree)->orderBy('id', 'desc')->where('parent_id', 0)->where('type', 'like', 'dong-ho-thong-minh')->get();
		return view('admin.parameter.index', compact('l_parameters', 'p_parameters', 'sr_parameters', 't_parameters', 'a_parameters', 'v_parameters', 'n_parameters', 's_parameters', 'll_parameters', 'lp_parameters', 's_parameters', 'm_parameters', 'sw_parameters'));
	}

	public function showParameter(Request $request)
	{
		$type = $request->type;
		$categories = Parameter::where('parent_id', 0)->where('type', 'like', '%' . $type . '%')->orderBy('id', 'desc')->get();
		$option = '<label>Danh mục cha</label>
                    <select id="inputState" class="form-control" name="parent_id">
                        <option value="0">Không</option>';

		foreach ($categories as $cat) {
			$option .= '<option value="' . $cat->id . '">' . $cat->name . '</option>';
		}
		$option .= '</select>
                    <small class="form-text text-muted">Chỉ định một chuyên mục Cha
                        để tạo thứ bậc. Ví dụ, bạn tạo chuyên mục Laptop thì có
                        thể làm cha của chuyên mục Dell và Asus
                        quốc tế.
                    </small>';
		return $option;
	}

	public function getAdd()
	{
		return view('admin.parameter.add');
	}

	public function postAdd(Request $request)
	{
		$request->validate([
			'name' => 'required',
		], [
			'name.required' => 'Bạn cần nhập tên thông số',
		]);
		$position = 1;
		if($request->position){
		    $position = $request->position;
		}

		$parameter = new Parameter();
		$parameter->name = $request->name;
		$parameter->slug_name = str_slug($request->name);
		$parameter->value = $request->value;
		$parameter->slug_value = str_slug($request->value);
		$parameter->icon = $request->icon;

		$parameter->type = $request->type;
		$parameter->parent_id = $request->parent_id;
		$parameter->more = $request->more;
		$parameter->display = $request->display;
		$parameter->position = $position;
		$parameter->save();
		return redirect(route('admin.parameter.index'))->with('success', 'Thêm thông số thành công');
	}

	public function getEdit($id)
	{
		$parameter = Parameter::find($id);
		if (!$parameter) {
			return redirect(route('admin.parameter.index'))->with('error', 'Không tồn tại thông số trên');
		}
		return view('admin.parameter.edit', compact('parameter'));
	}

	public function postEdit(Request $request, $id)
	{
		$request->validate([
			'name' => 'required',
		], [
			'name.required' => 'Bạn cần nhập tên thông số',
		]);

		$parameter = Parameter::find($id);
		if (!$parameter) {
			return redirect(route('admin.parameter.index'))->with('error', 'Không tồn tại thông số trên');
		}
		$parameter->name = $request->name;
		$parameter->slug_name = str_slug($request->name);
		$parameter->value = $request->value;
		$parameter->slug_value = str_slug($request->value);
		$parameter->icon = $request->icon;

		$parameter->type = $request->type;
		$parameter->parent_id = $request->parent_id;
		$parameter->position = $request->position;
		$parameter->update();
		return redirect(route('admin.parameter.index'))->with('success', 'Sửa thông số thành công');
	}

	public function delete($id)
	{
		$parameter = Parameter::find($id);
		if (!$parameter) {
			return redirect(route('admin.parameter.index'))->with('error', 'Không tồn tại thông số trên');
		}
		$parameter->delete();
		if ($parameter->icon) {
			$app_path = str_replace("\\", '/', public_path());
			$file = $app_path . '/upload/' . $parameter->icon;
			if (file_exists($file)) {
				unlink($file);
			}
		}
		return redirect(route('admin.parameter.index'))->with('success', 'Xoá thông số thành công');
	}

	public function position(Request $request)
	{
		$ids = (string) $request->id;
		$position = (int) $request->position;
		$id = explode('-', $ids);
		if (count($id) < 2 || !is_numeric($id[1])) {
			return response()->json(['success' => false, 'message' => 'Thiếu hoặc sai tham số id'], 422);
		}

		$parameter = Parameter::findOrFail((int) $id[1]);
		$parameter->position = $position;
		$parameter->update();
		return $parameter;
	}
}
