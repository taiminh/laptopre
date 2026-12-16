<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Model\Category;
use App\Model\CategoryPicture;
use App\Model\Parameter;
use App\Model\CategoryParameter;
use App\Model\ParameterProduct;
use Auth;

class CategoryController extends Controller
{
	public function index()
	{
	    if(!Auth::user() || !Auth::user()->isAdminOrSuper()){
            return redirect(route('admin.index.index'));
        }
		$catWith = ['parent', 'child.parent', 'child.child.parent', 'child.child.child.parent', 'child.child.child.child.parent'];
		$h_categories = Category::with($catWith)->where('parent_id', 0)->where('type', 'like', '%header%')->orderBy('id', 'desc')->get();
		$page_categories = Category::with($catWith)->where('parent_id', 0)->where('type', '0')->orderBy('id', 'desc')->get();
		$s_categories = Category::with($catWith)->where('parent_id', 0)->where('type', 'like', '%sidebar%')->orderBy('id', 'asc')->get();
		$c_categories = Category::with($catWith)->where('parent_id', 0)->where('type', 'like', 'cat')->orderBy('id', 'desc')->get();
		$accessory = Category::with($catWith)->where('parent_id', 0)->where('type', 'phu-kien')->orderBy('id', 'desc')->get();
		return view('admin.category.index', compact('h_categories', 'page_categories', 's_categories', 'c_categories', 'accessory'));
	}

	public function getAdd()
	{
		return redirect()->route('admin.category.index');
	}

	public function showCategory(Request $request)
	{
		$type = $request->type;
		$option = '';
		if($type == 'phu-kien'){
		    return '';
		}
		if ($type == 'cat') {
			$option = '
			<div class="form-row">
				<div class="form-group col-md-12 fill">
						<label class="font-weight-bold" for="inputEmail4">Ảnh đại diện
								danh mục</label>
						<input type="file" class="form-control" name="image_cate"
								placeholder="Chọn hình ảnh">
				</div>
		</div>
			<div class="form-row">
				<div class="form-group col-md-12 fill">
						<label class="font-weight-bold" for="inputEmail4">Ảnh quảng
								cáo</label>
						<input type="file" class="form-control" name="image_logo"
								placeholder="Chọn hình ảnh">
				</div>
		</div>';
		}
		$categories = Category::with('child.child.child.child')->where('type', 'like', '%' . $type . '%')->where('parent_id', 0)->orderBy('id', 'desc')->get();
		$option .= '<label>Danh mục cha</label>
                    <select id="inputState" class="form-control js-example-basic-multiple" name="parent_id">
                        <option value="0">Không</option>';

		foreach ($categories as $cat) {
			$option .= '<option value="' . $cat->id . '">' . $cat->name . '</option>';
			if ($cat->child->count()) {
				foreach ($cat->child as $children) {
					$option .= '<option value="' . $children->id . '">' . '-' . $children->name . '</option>';
					if ($children->child->count()) {
						foreach ($children->child as $childs) {
							$option .= '<option value="' . $childs->id . '">' . '--' . $childs->name . '</option>';
							if ($childs->child->count()) {
								foreach ($childs->child as $child) {
									$option .= '<option value="' . $child->id . '">' . '---' . $child->name . '</option>';
									if ($child->child->count()) {
										foreach ($child->child as $chil) {
											$option .= '<option value="' . $chil->id . '">' . '----' . $chil->name . '</option>';
										}
									}
								}
							}
						}
					}
				}
			}
		}
		$option .= '</select>
                    <small class="form-text text-muted">Chỉ định một chuyên mục Cha
                        để tạo thứ bậc. Ví dụ, bạn tạo chuyên mục Laptop thì có
                        thể làm cha của chuyên mục Dell và Asus
                        quốc tế.
                    </small>';

		return $option;
	}

	public function postAdd(Request $request)
	{
		$request->validate([
			'name' => 'required',

		], [
			'name.required' => 'Bạn cần nhập tên danh mục',
			'slug.unique' => 'Đường dẫn danh mục bị trùng lặp',
		]);
		$category = new Category();

		if (!$category) {
			return redirect(route('admin.category.index'))->with('error', 'Không tồn tại danh mục trên');
		}
		$category->name = $request->name;

		$category->slug = $request->slug;
		if ($request->slug == null) {
			$category->slug = str_slug($request->name);
		}
		if ($request->is_hot) {
			$category->is_hot = 1;
		}

		$imageService = app(\App\Services\ImageUploadService::class);
		if ($request->file('image')) {
			$icon = $request->file('image');
			$category->image = $imageService->storeUploaded($icon, 'category', [
				'profile' => 'banner',
				'prefix'  => 'banner',
				'max_kb'  => 250,
			]);
		}

		if ($request->file('image_logo')) {
			$icon = $request->file('image_logo');
			$logoProfile = ((int) $request->parent_id === 7) ? 'logo' : 'banner';
			$category->image_logo = $imageService->storeUploaded($icon, 'category', [
				'profile' => $logoProfile,
				'prefix'  => 'logo',
				'max_kb'  => 250,
			]);
		}

		if ($request->file('image_cate')) {
			$icon = $request->file('image_cate');
			$category->image_cate = $imageService->storeUploaded($icon, 'category', [
				'profile' => 'photo',
				'prefix'  => 'image',
				'max_kb'  => 250,
			]);
		}
		$parent_id = 0;
		if($request->parent_id){
		    $parent_id = $request->parent_id;
		}

		$category->parent_id = $parent_id;
		$category->type = $request->type;
		$category->icon = $request->icon;

		$category->save();
		return redirect(route('admin.category.index'))->with('success', 'Thêm danh mục thành công');
	}

	public function getEdit($id)
	{
		$category = Category::find($id);
		$parameters = Parameter::orderBy('id', 'desc')->where('parent_id', 0)->get();
		return view('admin.category.edit', compact('category', 'parameters'));
	}

	public function editSEO(Request $request, $id)
	{
		$category = Category::find($id);

		if (!$category) {
			return redirect(route('admin.category.index'))->with('error', 'Không tồn tại danh mục trên');
		}

		$category->title_seo = $request->title_seo;
		$category->description_seo = $request->description_seo;
		$category->header_seo = $request->header_seo;
		$category->update();

		return redirect()->back()->with('success', 'Cập nhật thành công');
	}

	public function postEdit(Request $request, $id)
	{
		$request->validate([
			'name' => 'required',
		], [
			'name.required' => 'Bạn cần nhập tên danh mục',
		]);
		$category = Category::find($id);

		if (!$category) {
			return redirect(route('admin.category.index'))->with('error', 'Không tồn tại danh mục trên');
		}
		$category->name = $request->name;
		if ($request->slug) {
			$category->slug = $request->slug;
		}
		$catTitle = (string) $request->name;
		$category->header_content = \App\Support\AppleProseNormalizer::normalize($request->header_content, $catTitle);
		$category->content = \App\Support\AppleProseNormalizer::normalize($request->content, $catTitle);
		$category->footer_content = \App\Support\AppleProseNormalizer::normalize($request->footer_content, $catTitle);
		$category->header_active = 0;
		$category->footer_active = 0;
		$category->is_hot = 0;

		if ($request->header_active) {
			$category->header_active = 1;
		}
		if ($request->footer_active) {
			$category->footer_active = 1;
		}
		if ($request->is_hot) {
			$category->is_hot = 1;
		}

		// hinh banner dau
		$imageService = app(\App\Services\ImageUploadService::class);
		if ($request->file('image')) {
			$icon = $request->file('image');
			$category->image = $imageService->storeUploaded($icon, 'category', [
				'profile' => 'banner',
				'prefix'  => 'banner',
				'max_kb'  => 250,
			]);
		}
		$category->link_image = $request->link_image;


		if ($request->file('image_logo')) {
			$icon = $request->file('image_logo');
			$logoProfile = ((int) $category->parent_id === 7) ? 'logo' : 'banner';
			$category->image_logo = $imageService->storeUploaded($icon, 'category', [
				'profile' => $logoProfile,
				'prefix'  => 'logo',
				'max_kb'  => 250,
			]);
		}
		$category->link_image_logo = $request->link_image_logo;

		if ($request->file('image_cate')) {
			$icon = $request->file('image_cate');
			$category->image_cate = $imageService->storeUploaded($icon, 'category', [
				'profile' => 'photo',
				'prefix'  => 'image',
				'max_kb'  => 250,
			]);
		}

		if ($request->file('picture')) {
		    foreach($request->file('picture') as $key => $picture){
		        $newPic = new CategoryPicture();
    			$filename = $imageService->storeUploaded($picture, 'category', [
    				'profile' => 'banner',
    				'prefix'  => 'image-' . $key,
    				'max_kb'  => 250,
    			]);
    			$newPic->url = $filename;
    			$newPic->category_id = $id;
		        if($key == 0){
					$newPic->link = $request->link_image;
				}
    			$newPic->save();
		    }
		}
		if($category->picture->where('keyword', 'slide')->count() > 0){
			$mobileFiles = (array) $request->file('picture_mobile', []);
			foreach($category->picture->where('keyword', 'slide') as $pic){
				$picId = $pic->id; // Lấy ID của ảnh làm chìa khóa
				$dirty = false;
				if(isset($request->link_slide[$picId]) || isset($request->position[$picId])){
					$pic->link = $request->link_slide[$picId] ?? $pic->link;
					$pic->position = $request->position[$picId] ?? $pic->position;
					$dirty = true;
				}
				if (isset($mobileFiles[$picId]) && $mobileFiles[$picId] && $mobileFiles[$picId]->isValid()) {
					if (!empty($pic->url_mobile)) {
						$imageService->deleteIfLocal($pic->url_mobile);
					}
					$pic->url_mobile = $imageService->storeUploaded($mobileFiles[$picId], 'category', [
						'profile' => 'banner',
						'prefix'  => 'mobile-' . $picId,
						'max_kb'  => 250,
					]);
					$dirty = true;
				}
				if ($dirty) {
					$pic->update();
				}
			}
		}

		$category->icon = $request->icon;

		$category->title_section_1 = $request->title_section_1;
		$category->list_laptop_html = $request->list_laptop_html;

		$category->update();
		\App\Services\ListingFilterService::flushCatalogCache($category->type ?: null);
		return redirect()->back()->with('success', 'Cập nhật thành công');
	}

	public function delete($id)
	{
		$category = Category::find($id);

		if (!$category) {
			return redirect(route('admin.category.index'))->with('error', 'Không tồn tại danh mục trên');
		}

		$categoryType = $category->type ?: null;
		$category->delete();
		\App\Services\ListingFilterService::flushCatalogCache($categoryType);

		return redirect()->route('admin.category.index')->with('success', 'Xóa danh mục thành công');
	}


	public function slideProduct(Request $request, $id)
	{
		$paras = CategoryParameter::where('category_id', $id)->where('section', 1)->get();
		foreach ($paras as $para) {
			$para->delete();
		}

		$array = $request->all();
		unset($array['_token']);
		foreach ($array as $value) {
			if (!is_array($value)) {
				$parameter = new CategoryParameter();
				$parameter->parameter_id = $value;
				$parameter->category_id = $id;
				$parameter->section = 1;
				$parameter->save();
			} else {
				foreach ($value as $valu) {
					$parameter = new CategoryParameter();
					$parameter->parameter_id = $valu;
					$parameter->category_id = $id;
					$parameter->section = 1;
					$parameter->save();
				}
			}
		}
		$cat = Category::find($id);
		\App\Services\ListingFilterService::flushCatalogCache($cat ? $cat->type : null);
		return redirect()->back()->with('success', 'Cập nhật thành công');
	}

	public function listProduct(Request $request, $id)
	{
		$paras = CategoryParameter::where('category_id', $id)->where('section', 2)->get();

		foreach ($paras as $para) {
			$para->delete();
		}
		$array = $request->all();
		unset($array['_token']);
		foreach ($array as $value) {
			if (!is_array($value)) {
				$parameter = new CategoryParameter();
				$parameter->parameter_id = $value;
				$parameter->category_id = $id;
				$parameter->section = 2;
				$parameter->save();
			} else {
				foreach ($value as $valu) {
					$parameter = new CategoryParameter();
					$parameter->parameter_id = $valu;
					$parameter->category_id = $id;
					$parameter->section = 2;
					$parameter->save();
				}
			}
		}
		$cat = Category::find($id);
		\App\Services\ListingFilterService::flushCatalogCache($cat ? $cat->type : null);
		return redirect()->back()->with('success', 'Cập nhật thành công');
	}

	public function page()
	{
		$page_laptops = Category::where('parent_id', 0)->where('type', 'laptop')->where('page', 1)->orderBy('id', 'desc')->get();
		$page_accessories = Category::where('parent_id', 0)->where('type', 'phu-kien')->orderBy('id', 'desc')->get();
		$page_pcs = Category::where('parent_id', 0)->where('type', 'may-ban')->where('page', 1)->orderBy('id', 'desc')->get();
		$page_srs = Category::where('parent_id', 0)->where('type', 'man-hinh-may-tinh')->where('page', 1)->orderBy('id', 'desc')->get();
		$page_tablets = Category::where('parent_id', 0)->where('type', 'may-tinh-bang')->where('page', 1)->orderBy('id', 'desc')->get();
		$page_devices = Category::where('parent_id', 0)->where('type', 'thiet-bi-van-phong')->where('page', 1)->orderBy('id', 'desc')->get();
		$page_networks = Category::where('parent_id', 0)->where('type', 'thiet-bi-mang')->where('page', 1)->orderBy('id', 'desc')->get();
		$page_storages = Category::where('parent_id', 0)->where('type', 'thiet-bi-luu-tru')->where('page', 1)->orderBy('id', 'desc')->get();
		$page_lpcs = Category::where('parent_id', 0)->where('type', 'linh-kien-pc')->where('page', 1)->orderBy('id', 'desc')->get();
		$page_llaptops = Category::where('parent_id', 0)->where('type', 'linh-kien-laptop')->where('page', 1)->orderBy('id', 'desc')->get();
		$page_softs = Category::where('parent_id', 0)->where('type', 'phan-mem')->where('page', 1)->orderBy('id', 'desc')->get();
		$page_indexs = Category::where('parent_id', 0)->where('type', 'trang-chu')->where('page', 1)->orderBy('id', 'desc')->get();
		return view('admin.category.page', compact('page_laptops', 'page_accessories', 'page_pcs', 'page_srs', 'page_tablets', 'page_devices', 'page_storages', 'page_networks', 'page_llaptops', 'page_lpcs', 'page_indexs', 'page_softs'));
	}

	public function postAddPage(Request $request)
	{
		$request->validate(
			[
				'name' => 'required',
			],
			[
				'name.required' => 'Bạn cần nhập tên danh mục',
			]
		);
		$category = new Category();

		if (!$category) {
			return redirect(route('admin.category.index'))->with('error', 'Không tồn tại danh mục trên');
		}
		$category->name = $request->name;

		$category->slug = $request->slug;
		if ($request->slug == null) {
			$category->slug = str_slug($request->name);
		}

		$category->parent_id = 0;
		$category->icon = $request->icon;
		$category->type = $request->type;
		$category->page = 1;
		$category->save();
		return redirect()->back()->with('success', 'Thêm trang thành công');
	}
	
	public function deletePicture($id){
	    $picture = CategoryPicture::find($id);
	    if(!$picture){
	        return redirect()->back()->with('error', 'Không tìm thấy ảnh');
	    }
		$app_path = str_replace("\\", '/', public_path());
		$file = $app_path . '/upload/' . $picture->url;
		if (file_exists($file)) {
			unlink($file);
		}
		if (!empty($picture->url_mobile)) {
			$mobFile = $app_path . '/upload/' . $picture->url_mobile;
			if (file_exists($mobFile)) {
				@unlink($mobFile);
			}
		}
	    $picture->delete();
	    return redirect()->back()->with('success', 'Xóa ảnh thành công');
	}

	public function deletePictureMobile($id){
	    $picture = CategoryPicture::find($id);
	    if(!$picture){
	        return redirect()->back()->with('error', 'Không tìm thấy ảnh');
	    }
		if (!empty($picture->url_mobile)) {
			$app_path = str_replace("\\", '/', public_path());
			$mobFile = $app_path . '/upload/' . $picture->url_mobile;
			if (file_exists($mobFile)) {
				@unlink($mobFile);
			}
			$picture->url_mobile = null;
			$picture->save();
		}
	    return redirect()->back()->with('success', 'Đã xóa ảnh Mobile (hiển thị lại ảnh Desktop trên điện thoại)');
	}
}
