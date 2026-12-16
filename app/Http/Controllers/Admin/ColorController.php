<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Model\Config;
use App\Model\ColorPicture;
use App\Model\Color;
use App\Services\ImageUploadService;
use Auth;

class ColorController extends Controller
{
	public function addPicture(Request $request, $id, ImageUploadService $imageService)
	{
		$request->session()->flash('color', true);

		$color = Color::findOrFail($id);
		if ($request->file('picture')) {
			foreach ($request->file('picture') as $key => $picture) {
				$colorPicture = new ColorPicture();
				$filename = $imageService->storeUploaded($picture, 'picture', [
					'profile' => 'slide',
					'prefix'  => 'picture-' . $key,
					'max_kb'  => 200,
				]);
				$colorPicture->url = $filename;
				$colorPicture->color_id = $id;
				$colorPicture->save();
			}
		}
		return redirect('/admin/product/edit/' . $color->product->id . '#color')->with('success', 'Thêm hình ảnh thành công');
	}

	public function updatePositionPicture(Request $request)
	{
		foreach ($request->position as $key => $value) {
			ColorPicture::where('id', $key)->update([
				'position' => $value
			]);
		}
		return redirect()->back()->with('success', 'Cập nhật thứ tự thành công');
	}

	public function deletePicture($id)
	{
		$colorPicture = ColorPicture::find($id);
		if (!$colorPicture) {
			return redirect()->back()->with('error', 'Không tồn tại ảnh có id = ' . $id);
		}
		// if ($colorPicture->url) {
		// 	$app_path = str_replace("\\", '/', public_path());
		// 	$file = $app_path . '/upload/' . $colorPicture->url;
		// 	if (file_exists($file)) {
		// 		unlink($file);
		// 	}
		// }
		$colorPicture->delete();
		return '<div class="alert alert-primary alert-dismissible fade show" role="alert">
                    <strong>Xóa thành công</strong>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
    </div>';
	}

	public function delete($id)
	{
		session()->flash('color', true);
		$color = Color::find($id);
		$id = $color->product->id;
		if (!$color) {
			return redirect()->back('error', 'Không tìm thấy màu sắc có id = ' . $id);
		}
		foreach ($color->config as $config) {
			$config->delete();
		}
		$color->delete();
		return redirect('/admin/product/edit/' . $id . '#color')->with('success', 'Xóa màu sắc thành công');
	}

	public function active(Request $request)
	{
		$id = (int) $request->id;
		$color = $id > 0 ? Color::find($id) : null;
		if (!$color) {
			return response()->json(['success' => false, 'message' => 'Không tìm thấy màu sắc'], 404);
		}
		if ($color->active == 0) {
			$color->active = 1;
		} else {
			$color->active = 0;
		}
		$color->save();
		return 'Thành công';
	}
}
