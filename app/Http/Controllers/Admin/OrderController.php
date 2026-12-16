<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Model\StoreOrder;
use Carbon\Carbon;
use Auth;

class OrderController extends Controller
{
    /**
     * Quy ước trạng thái đơn hàng
     */
    public const ORDER_STATUSES = [
        0 => ['label' => 'Mới đặt',         'color' => 'primary', 'icon' => 'fa-asterisk'],
        1 => ['label' => 'Đã xác nhận',     'color' => 'info',    'icon' => 'fa-check'],
        2 => ['label' => 'Đang giao',       'color' => 'warning', 'icon' => 'fa-truck'],
        3 => ['label' => 'Hoàn thành',      'color' => 'success', 'icon' => 'fa-check-circle'],
        4 => ['label' => 'Đã hủy',          'color' => 'danger',  'icon' => 'fa-times-circle'],
    ];

    public function index(Request $request)
    {
	    if(Auth::user()->role == 2){
            return redirect(route('admin.index.index'));
        }
        $query = StoreOrder::with('customer')->orderBy('id', 'desc');

        // Thống kê nhanh[cite: 8]
        $stats = [
            'total'     => StoreOrder::count(),
            'new'       => StoreOrder::where('status', 0)->count(),
            'completed' => StoreOrder::where('status', 3)->count(),
        ];

        // Lọc theo từ khóa (Mã đơn, Tên KH, SĐT)
        if ($request->filled('keyword')) {
            $kw = $request->keyword;
            $query->where(function ($q) use ($kw) {
                $q->where('id', $kw)
                  ->orWhereHas('customer', function ($qCus) use ($kw) {
                      $qCus->where('name', 'like', "%{$kw}%")
                           ->orWhere('phone_number', 'like', "%{$kw}%");
                  });
            });
        }

        // Lọc theo trạng thái
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Lọc theo ngày đặt
        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        $orders = $query->paginate(20);

        return view('admin.order.index', [
            'orders'   => $orders,
            'stats'    => $stats,
            'filters'  => $request->all(),
            'statuses' => self::ORDER_STATUSES,
        ]);
    }

    public function show($id)
    {
        $order = StoreOrder::with(['customer', 'items'])->findOrFail($id);

        return view('admin.order.show', [
            'order'    => $order,
            'statuses' => self::ORDER_STATUSES,
        ]);
    }

    public function setStatus(Request $request)
    {
        $request->validate([
            'id'     => 'required|integer',
            'status' => 'required|integer|in:0,1,2,3,4',
        ]);

        $order = StoreOrder::find($request->id);
        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy đơn hàng']);
        }

        $order->status = $request->status;
        $order->save();
        \App\Services\AdminBadgeService::clearCache();

        $st = self::ORDER_STATUSES[$request->status];

        return response()->json([
            'success' => true,
            'message' => 'Đã chuyển trạng thái sang: ' . $st['label'],
            'color'   => $st['color'],
            'icon'    => $st['icon'],
            'label'   => $st['label']
        ]);
    }

    public function destroy($id)
    {
        $order = StoreOrder::findOrFail($id);
        
        try {
            $order->delete(); // Sẽ tự động xóa store_order_items do có ON DELETE CASCADE[cite: 8]
            \App\Services\AdminBadgeService::clearCache();
            return redirect()->route('admin.order.index')->with('success', 'Đã xóa đơn hàng thành công!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Không thể xóa đơn hàng này!');
        }
    }
}