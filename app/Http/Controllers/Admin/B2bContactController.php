<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Model\B2bContact;
use Illuminate\Http\Request;
use Auth;

class B2bContactController extends Controller
{
    /**
     * Quy ước trạng thái B2B (dùng cột status VARCHAR hiện có của bảng b2b_contacts)
     */
    public const STATUSES = [
        'new'       => ['label' => 'Chưa liên hệ', 'color' => 'danger',  'icon' => 'fa-envelope'],
        'contacted' => ['label' => 'Đã liên hệ',   'color' => 'success', 'icon' => 'fa-phone'],
    ];

    /* =====================================================================
       DANH SÁCH LIÊN HỆ B2B
       ===================================================================== */
    public function index(Request $request)
    {
        if (!Auth::user() || (!Auth::user()->isAdminOrSuper() && (int) Auth::user()->role !== 1)) {
            return redirect()->route('admin.index.index')->with('error', 'Bạn không có quyền truy cập');
        }

        $query = B2bContact::query();

        // Tìm kiếm
        if ($request->filled('keyword')) {
            $kw = $request->keyword;
            $query->where(function ($q) use ($kw) {
                $q->where('name', 'like', "%{$kw}%")
                  ->orWhere('phone', 'like', "%{$kw}%")
                  ->orWhere('email', 'like', "%{$kw}%")
                  ->orWhere('company', 'like', "%{$kw}%")
                  ->orWhere('masothue', 'like', "%{$kw}%");
            });
        }

        // Lọc theo trạng thái
        if ($request->filled('status') && in_array($request->status, ['new', 'contacted'])) {
            $query->where('status', $request->status);
        }

        // Lọc theo thời gian
        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        $contacts = $query->orderBy('id', 'desc')->paginate(20);

        // Thống kê nhanh
        $stats = [
            'total'     => B2bContact::count(),
            'new'       => B2bContact::where('status', 'new')->count(),
            'contacted' => B2bContact::where('status', 'contacted')->count(),
        ];

        return view('admin.b2b_contact.index', [
            'contacts' => $contacts,
            'statuses' => self::STATUSES,
            'stats'    => $stats,
            'filters'  => $request->only(['keyword', 'status', 'from_date', 'to_date']),
        ]);
    }

    /* =====================================================================
       XEM CHI TIẾT 1 LIÊN HỆ
       ===================================================================== */
    public function show($id)
    {
        if (!Auth::user() || (!Auth::user()->isAdminOrSuper() && (int) Auth::user()->role !== 1)) {
            return redirect()->route('admin.index.index')->with('error', 'Bạn không có quyền truy cập');
        }

        $contact = B2bContact::find($id);
        if (!$contact) {
            return redirect()->route('admin.b2b_contact.index')->with('error', 'Không tìm thấy liên hệ');
        }

        return view('admin.b2b_contact.show', [
            'contact'  => $contact,
            'statuses' => self::STATUSES,
        ]);
    }

    /* =====================================================================
       XÓA
       ===================================================================== */
    public function destroy($id)
    {
        if (!Auth::user() || !Auth::user()->isAdminOrSuper()) {
            return redirect()->route('admin.index.index')->with('error', 'Bạn không có quyền truy cập');
        }

        $contact = B2bContact::find($id);
        if (!$contact) {
            return redirect()->route('admin.b2b_contact.index')->with('error', 'Không tìm thấy liên hệ');
        }

        $contact->delete();
        \App\Services\AdminBadgeService::clearCache();
        return redirect()->route('admin.b2b_contact.index')->with('msg', 'Đã xóa liên hệ');
    }

    /* =====================================================================
       AJAX: TOGGLE TRẠNG THÁI new <-> contacted
       Body: { id: int }
       ===================================================================== */
    public function toggleStatus(Request $request)
    {
        if (!Auth::user() || (!Auth::user()->isAdminOrSuper() && (int) Auth::user()->role !== 1)) {
            return response()->json(['success' => false, 'message' => 'Không có quyền'], 403);
        }

        $request->validate(['id' => 'required|integer']);

        $contact = B2bContact::find($request->id);
        if (!$contact) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy liên hệ']);
        }

        // Toggle: new -> contacted, contacted -> new
        $contact->status = ($contact->status === 'contacted') ? 'new' : 'contacted';
        $contact->save();
        \App\Services\AdminBadgeService::clearCache();

        $info = self::STATUSES[$contact->status];

        return response()->json([
            'success' => true,
            'message' => 'Đã cập nhật: ' . $info['label'],
            'status'  => $contact->status,
            'label'   => $info['label'],
            'color'   => $info['color'],
            'icon'    => $info['icon'],
        ]);
    }

    /* =====================================================================
       AJAX: SET TRẠNG THÁI CỤ THỂ (new / contacted)
       Body: { id: int, status: 'new'|'contacted' }
       ===================================================================== */
    public function setStatus(Request $request)
    {
        if (!Auth::user() || (!Auth::user()->isAdminOrSuper() && (int) Auth::user()->role !== 1)) {
            return response()->json(['success' => false, 'message' => 'Không có quyền'], 403);
        }

        $request->validate([
            'id'     => 'required|integer',
            'status' => 'required|in:new,contacted',
        ]);

        $contact = B2bContact::find($request->id);
        if (!$contact) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy liên hệ']);
        }

        $contact->status = $request->status;
        $contact->save();
        \App\Services\AdminBadgeService::clearCache();

        $info = self::STATUSES[$contact->status];

        return response()->json([
            'success' => true,
            'message' => 'Đã cập nhật: ' . $info['label'],
            'status'  => $contact->status,
            'label'   => $info['label'],
            'color'   => $info['color'],
        ]);
    }
}
