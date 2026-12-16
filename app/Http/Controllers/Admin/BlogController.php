<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Model\Blog\Blog;
use App\Model\Blog\CategoryBlog;
use App\Model\BlogTranslation;
use App\Services\AiTranslationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        $query = Blog::query()
            ->with('category')
            ->leftJoin('blog_translations as bt_en', function ($join) {
                $join->on('bt_en.blog_id', '=', 'blogs.id')
                     ->where('bt_en.locale', '=', 'en');
            })
            ->select(
                'blogs.*',
                DB::raw('bt_en.title as en_title'),
                DB::raw('bt_en.translated_at as en_translated_at'),
                DB::raw("CASE WHEN (bt_en.title IS NOT NULL AND TRIM(bt_en.title) != '') OR (bt_en.detail IS NOT NULL AND TRIM(bt_en.detail) != '') THEN 1 ELSE 0 END as has_en")
            );

        if ($request->filled('en_filter')) {
            if ($request->en_filter === 'has_en') {
                $query->whereRaw("((bt_en.title IS NOT NULL AND TRIM(bt_en.title) != '') OR (bt_en.detail IS NOT NULL AND TRIM(bt_en.detail) != ''))");
            } elseif ($request->en_filter === 'missing_en') {
                $query->whereRaw("((bt_en.title IS NULL OR TRIM(bt_en.title) = '') AND (bt_en.detail IS NULL OR TRIM(bt_en.detail) = ''))");
            }
        }

        $blogs = $query->orderBy('blogs.id', 'desc')->get();
        $totalBlogs = Blog::count();
        $enBlogCount = BlogTranslation::where('locale', 'en')
            ->where(function ($q) {
                $q->whereRaw("TRIM(COALESCE(title, '')) != ''")
                  ->orWhereRaw("TRIM(COALESCE(detail, '')) != ''");
            })->count();

        return view('admin.blog.index', compact('blogs', 'totalBlogs', 'enBlogCount'));
    }

    public function getAdd()
    {
        $categories = CategoryBlog::orderBy('id', 'desc')->get();
        return view('admin.blog.add', compact('categories'));
    }

    public function postAdd(Request $request)
    {
        $request->validate([
            'title' => 'required',
        ], [
            'title.required' => 'Bạn cần nhập tiêu đề bài viết',
        ]);

        $blog = new Blog();
        $blog->title = $request->title;
        $blog->slug = str_slug($request->title);
        $blog->header = $request->header;
        $blog->description = $request->description;
        $blog->detail = $request->detail;
        $blog->count = $request->count;
        $blog->category_id = $request->category_id;

        if ($request->file('picture')) {
            $imageService = app(\App\Services\ImageUploadService::class);
            $blog->picture = $imageService->storeUploaded($request->file('picture'), 'blog', [
                'profile' => 'photo',
                'prefix'  => 'blog',
                'max_kb'  => 200,
            ]);
        }

        $blog->save();
        $this->saveEnglishTranslation($blog, $request);

        return redirect(route('admin.blog.index'))->with('msg', 'Thêm bài viết thành công');
    }

    public function getEdit($id)
    {
        $categories = CategoryBlog::orderBy('id', 'desc')->get();
        $blog = Blog::findOrFail($id);
        $enTrans = BlogTranslation::where('blog_id', $blog->id)->where('locale', 'en')->first();
        return view('admin.blog.edit', compact('blog', 'categories', 'enTrans'));
    }

    public function postEdit(Request $request, $id)
    {
        $request->validate([
            'title' => 'required',
        ], [
            'title.required' => 'Bạn cần nhập tiêu đề bài viết',
        ]);

        $blog = Blog::findOrFail($id);
        $blog->title = $request->title;
        $blog->slug = str_slug($request->title);
        $blog->header = $request->header;
        $blog->description = $request->description;
        $blog->detail = $request->detail;
        $blog->count = $request->count;
        $blog->category_id = $request->category_id;

        if ($request->file('picture')) {
            $imageService = app(\App\Services\ImageUploadService::class);
            $imageService->deleteIfLocal($blog->picture);

            $blog->picture = $imageService->storeUploaded($request->file('picture'), 'blog', [
                'profile' => 'photo',
                'prefix'  => 'blog',
                'max_kb'  => 200,
            ]);
        }

        $blog->update();
        $this->saveEnglishTranslation($blog, $request);

        return redirect(route('admin.blog.edit', $blog->id))->with('msg', 'Cập nhật bài viết (VI & EN) thành công');
    }

    protected function saveEnglishTranslation(Blog $blog, Request $request)
    {
        $enTitle = trim((string) $request->input('title_en', ''));
        $enSlug = trim((string) $request->input('slug_en', ''));
        $enHeader = $request->input('header_en');
        $enDesc = $request->input('description_en');
        $enDetail = $request->input('detail_en');

        $hasAnyEn = $enTitle !== '' || trim((string) $enHeader) !== '' || trim((string) $enDesc) !== '' || trim((string) $enDetail) !== '';
        $existing = BlogTranslation::where('blog_id', $blog->id)->where('locale', 'en')->first();

        if (!$hasAnyEn && !$existing) {
            return;
        }

        if ($enSlug === '' && $enTitle !== '') {
            $enSlug = Str::slug($enTitle);
        }

        $trans = $existing ?: new BlogTranslation(['blog_id' => $blog->id, 'locale' => 'en']);
        $trans->title         = $enTitle ?: null;
        $trans->slug          = $enSlug ?: null;
        $trans->header        = $enHeader;
        $trans->description   = $enDesc;
        $trans->detail        = $enDetail;
        $trans->is_locked     = $request->has('is_locked_en') ? 1 : 0;
        $trans->needs_review  = 0;
        $trans->translated_at = now();
        $trans->save();
    }

    /**
     * Dịch tự động bài viết tin tức sang Tiếng Anh bằng AI
     */
    public function translateAi(Request $request, $id)
    {
        $blog = Blog::findOrFail($id);
        $ai = app(AiTranslationService::class);

        $viTitle = trim((string) $request->input('title', $blog->title));
        $viHeader = trim((string) $request->input('header', $blog->header));
        $viDesc = trim((string) $request->input('description', $blog->description));
        $viDetail = trim((string) $request->input('detail', $blog->detail));

        if ($viTitle === '' && $viDetail === '') {
            return response()->json(['success' => false, 'message' => 'Bài viết Tiếng Việt đang trống!'], 422);
        }

        $shortMap = [];
        if ($viTitle !== '') $shortMap['title'] = $viTitle;
        if ($viHeader !== '') $shortMap['header'] = $viHeader;
        if ($viDesc !== '') $shortMap['description'] = $viDesc;

        $translated = [];
        if (!empty($shortMap)) {
            $res = $ai->translateJsonMap($shortMap, 'en', 'Tech news & laptop blog article');
            if (!$res['success']) {
                return response()->json(['success' => false, 'message' => 'Lỗi dịch AI: ' . ($res['error'] ?? 'Unknown')], 500);
            }
            $translated = $res['data'] ?? [];
        }

        if ($viDetail !== '') {
            $htmlRes = $ai->translateHtml($viDetail, 'en', $viTitle);
            if (!$htmlRes['success']) {
                return response()->json(['success' => false, 'message' => 'Lỗi dịch nội dung HTML AI: ' . ($htmlRes['error'] ?? 'Unknown')], 500);
            }
            $translated['detail'] = $htmlRes['html'] ?? '';
        }

        $enTitle = trim((string) ($translated['title'] ?? $viTitle));
        $enSlug = Str::slug($enTitle ?: $viTitle);

        $trans = BlogTranslation::firstOrNew(['blog_id' => $blog->id, 'locale' => 'en']);
        $trans->title         = $enTitle;
        $trans->slug          = $enSlug;
        $trans->header        = $translated['header'] ?? $trans->header;
        $trans->description   = $translated['description'] ?? $trans->description;
        if (isset($translated['detail'])) {
            $trans->detail = $translated['detail'];
        }
        $trans->needs_review  = 0;
        $trans->translated_at = now();
        $trans->save();

        return response()->json([
            'success' => true,
            'message' => 'Đã dịch AI & lưu bài viết Tiếng Anh (EN) thành công!',
            'data'    => $trans->toArray(),
        ]);
    }

    public function delete($id)
    {
        if (!Auth::user() || !Auth::user()->isAdminOrSuper()) {
            return redirect(route('admin.blog.index'))->with('error', 'Chỉ quản trị cấp cao (Admin) mới được phép xoá bài viết.');
        }

        $blog = Blog::find($id);
        if (!$blog) {
            return redirect(route('admin.blog.index'))->with('error', 'Không tìm thấy bài viết.');
        }

        if ($blog->picture) {
            app(\App\Services\ImageUploadService::class)->deleteIfLocal($blog->picture);
        }

        BlogTranslation::where('blog_id', $blog->id)->delete();
        $blog->delete();

        return redirect(route('admin.blog.index'))->with('msg', 'Xoá bài viết thành công');
    }

    public function active(Request $request)
    {
        $id = $request->id;
        $blog = Blog::find($id);
        if (!$blog) {
            return redirect()->back()->with('error', 'Không tìm thấy tin tức trên');
        }
        if ($blog->active) {
            $blog->active = 0;
            $blog->update();
            return '<a href="javascript:void(0)" onclick="return getActive(' . $blog->id . ')"><img src="/templates/admin/dist/assets/images/deactive.png" /></a>';
        } else {
            $blog->active = 1;
            $blog->update();
            return '<a href="javascript:void(0)" onclick="return getActive(' . $blog->id . ')"><img src="/templates/admin/dist/assets/images/active.png" /></a>';
        }
    }
}
