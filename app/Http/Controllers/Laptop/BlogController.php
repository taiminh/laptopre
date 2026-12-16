<?php

namespace App\Http\Controllers\Laptop;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Model\Blog\Blog;
use App\Model\Blog\CategoryBlog;
use Validator;
use Mail;

class BlogController extends Controller
{
	public function index()
	{
		$categoryRel = function ($q) {
			$q->withTranslation();
		};

		$newPost = Blog::withTranslation()->with(['category' => $categoryRel])->where('active', '=', 1)
			->select('id', 'title', 'slug', 'header', 'picture', 'count', 'active', 'created_at', 'category_id')
			->orderBy('id', 'desc')
			->first();

		$listPostHot = Blog::withTranslation()->where('active', '=', 1)
			->whereNotIn('id', [$newPost ? $newPost->id : 0])
			->select('id', 'title', 'slug', 'header', 'picture', 'count', 'active', 'created_at', 'category_id')
			->orderBy('id', 'desc')
			->limit(3)
			->get();

		$listPostView = Blog::withTranslation()->where('active', '=', 1)
			->select('id', 'title', 'slug', 'header', 'count', 'active', 'picture', 'created_at')
			->orderBy('count', 'desc')
			->limit(5)
			->get();


		$listPost = Blog::withTranslation()->with(['category' => $categoryRel])->where('active', '=', 1)
			->select('id', 'title', 'slug', 'header', 'count', 'active', 'picture', 'created_at', 'category_id')
			->orderBy('count', 'desc')
			->offset(10)
			->paginate(10);

		$listPostPromotion = Blog::withTranslation()->where('active', '=', 1)
			->where('category_id', '=', 1)
			->select('id', 'title', 'slug', 'header', 'active', 'picture', 'category_id', 'picture')
			->orderBy('count', 'desc')
			->offset(1)
			->limit(4)
			->get();

		return view('laptop.blog.index', compact('newPost', 'listPostHot', 'listPostView', 'listPost', 'listPostPromotion'));
	}
	public function category($slug)
	{
        $category = CategoryBlog::withTranslation()->where('slug', $slug)->first();
        if(!$category){
            abort(404);
        }
		$categoryRel = function ($q) {
			$q->withTranslation();
		};

		$newPost = Blog::withTranslation()->with(['category' => $categoryRel])->where('active', '=', 1)->where('category_id', $category->id)
			->select('id', 'title', 'slug', 'header', 'picture', 'count', 'active', 'created_at', 'category_id')
			->orderBy('id', 'desc')
			->first();

		$listPostHot = Blog::withTranslation()->where('active', '=', 1)->where('category_id', $category->id)
			->whereNotIn('id', [$newPost ? $newPost->id : 0])
			->select('id', 'title', 'slug', 'header', 'picture', 'count', 'active', 'created_at', 'category_id')
			->orderBy('id', 'desc')
			->limit(3)
			->get();

		$listPostView = Blog::withTranslation()->where('active', '=', 1)->where('category_id', $category->id)
			->select('id', 'title', 'slug', 'header', 'count', 'active', 'picture', 'created_at')
			->orderBy('count', 'desc')
			->limit(5)
			->get();


		$listPost = Blog::withTranslation()->with(['category' => $categoryRel])->where('active', '=', 1)->where('category_id', $category->id)
			->select('id', 'title', 'slug', 'header', 'count', 'active', 'picture', 'created_at', 'category_id')
			->orderBy('count', 'desc')
			->offset(10)
			->paginate(10);

		$listPostPromotion = Blog::withTranslation()->where('active', '=', 1)->where('category_id', $category->id)
			->where('category_id', '=', 1)
			->select('id', 'title', 'slug', 'header', 'active', 'picture', 'category_id', 'picture')
			->orderBy('count', 'desc')
			->offset(1)
			->limit(4)
			->get();

		return view('laptop.blog.index', compact('category', 'newPost', 'listPostHot', 'listPostView', 'listPost', 'listPostPromotion'));
	}

	public function detail($slug, $id)
	{
		$post = Blog::withTranslation()->with(['category' => function ($q) {
			$q->withTranslation();
		}])->where('id', '=', $id)->where('active', 1)->first();
		if(!$post){
		    abort(404);
		}
		$listPostNew = Blog::withTranslation()->where('active', '=', 1)
			->select('id', 'title', 'slug', 'header', 'picture', 'count', 'active', 'created_at')
			->where('id', '!=', $post->id)
			->orderBy('id', 'desc')
			->limit(6)
			->get();
		if($post->type == 'html'){
			return view('laptop.blog.detail-html', compact('post'));
		}
		return view('laptop.blog.detail', compact('post', 'listPostNew'));
	}

	public function sendMail(Request $request)
	{
		// 1. Kiểm tra bắt buộc nhập tất cả các trường
		$validator = Validator::make($request->all(), [
			'fullname' => 'required|string|max:255',
			'phone'    => 'required|string|max:20',
			'fblink'   => 'required|string|max:255',
			'cv'       => 'required|file|mimes:pdf,doc,docx|max:5120', // Tối đa 5MB
		], [
			'required' => 'Trường :attribute là bắt buộc.',
			'mimes'    => 'Định dạng CV chỉ cho phép pdf, doc, docx.',
			'max'      => 'Dung lượng file CV không được vượt quá 5MB.'
		]);

		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'message' => $validator->errors()->first()
			]);
		}

		$data = $request->only(['fullname', 'phone', 'fblink']);
		$selBranch = \App\Support\BranchCatalog::resolveFromRequest($request);
		$branchLine = $selBranch
			? "<p><strong>Chi nhánh khách chọn:</strong> " . e($selBranch['note_label']) . "</p>"
			: '';
		$cvFile = $request->file('cv');

		try {
			// 2. Sử dụng Mail facade để gửi email (Tương thích Laravel 7.x)
			Mail::send([], [], function ($message) use ($data, $cvFile, $branchLine) {
				
				// Thiết kế nội dung Email HTML
				$emailBody = "
					<h2 style='color: #0284c7;'>Có ứng viên mới ứng tuyển vị trí Nhân viên Tư Vấn</h2>
					<p><strong>Họ và tên:</strong> {$data['fullname']}</p>
					<p><strong>Số điện thoại/Zalo:</strong> {$data['phone']}</p>
					<p><strong>Link Facebook cá nhân:</strong> <a href='{$data['fblink']}'>{$data['fblink']}</a></p>
					{$branchLine}
					<p><em>Tệp CV được đính kèm bên dưới email này.</em></p>
				";

				$message->to('hrm.thanhhuong@laptopre.vn')
						->subject('[Tuyển Dụng] Ứng viên mới - ' . $data['fullname'])
						->setBody($emailBody, 'text/html'); // Sử dụng setBody để truyền HTML

				// Đính kèm File CV
				if ($cvFile) {
					$message->attach($cvFile->getRealPath(), [
						'as'   => $cvFile->getClientOriginalName(),
						'mime' => $cvFile->getClientMimeType(),
					]);
				}
			});

			// 3. Phản hồi về cho AJAX Javascript
			return response()->json([
				'success' => true, 
				'message' => 'Gửi email thành công'
			]);

		} catch (\Exception $e) {
			return response()->json([
				'success' => false, 
				'message' => 'Lỗi hệ thống mail: ' . $e->getMessage()
			]);
    	}
	}
}
