<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Model\Review;
use Auth;

class ReviewController extends Controller
{
    public function index()
    {
        if (!Auth::user() || !Auth::user()->isAdminOrSuper()) {
            return redirect(route('admin.index.index'));
        }
        $reviews = Review::with(['product', 'config'])
            ->where('active', 0)
            ->orderBy('id', 'desc')
            ->get();
        return view('admin.review.index', compact('reviews'));
    }

    public function active()
    {
        if (!Auth::user() || !Auth::user()->isAdminOrSuper()) {
            return redirect(route('admin.index.index'));
        }
        $reviews = Review::with(['product', 'config'])
            ->where('active', 1)
            ->orderBy('id', 'desc')
            ->get();
        return view('admin.review.active', compact('reviews'));
    }

    public function accept($id)
    {
        if (!Auth::user() || !Auth::user()->isAdminOrSuper()) {
            return redirect(route('admin.index.index'));
        }
        $review = Review::find($id);
        if (!$review) {
            return redirect(route('admin.review.index'))->with('error', 'Không tồn tại bình luận trên');
        }
        if ($review->active) {
            return redirect(route('admin.review.index'))->with('error', 'Bình luận đã được duyệt');
        }
        $review->active = 1;
        $review->save();
        \App\Services\AdminBadgeService::clearCache();
        return redirect()->route('admin.review.index')->with('success', 'Duyệt bình luận thành công');
    }

    public function delete($id)
    {
        if (!Auth::user() || !Auth::user()->isAdminOrSuper()) {
            return redirect(route('admin.index.index'));
        }
        $review = Review::find($id);
        if (!$review) {
            return redirect()->back()->with('error', 'Không tồn tại bình luận trên');
        }

        // Xóa an toàn toàn bộ ảnh & video đính kèm của bình luận (hỗ trợ cả JSON nhiều file và file đơn cũ)
        $uploadRoot = str_replace('\\', '/', public_path('upload'));
        foreach ($review->media_list as $media) {
            $filePath = $uploadRoot . '/' . ltrim($media['path'], '/');
            if (is_file($filePath) && strpos(basename($filePath), 'no-image') === false) {
                @unlink($filePath);
            }
        }

        $wasActive = (int) $review->active === 1;
        $review->delete();
        \App\Services\AdminBadgeService::clearCache();

        return redirect()
            ->route($wasActive ? 'admin.review.active' : 'admin.review.index')
            ->with('success', 'Xoá bình luận thành công');
    }
}
