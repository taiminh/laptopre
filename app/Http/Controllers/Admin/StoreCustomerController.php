<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Model\StoreCustomer;
use App\Model\StoreOrder;
use App\Model\StoreOrderItem;
use Illuminate\Http\Request;
use Auth;
use Illuminate\Support\Facades\DB;

class StoreCustomerController extends Controller
{
    /**
     * Quy ước trạng thái đơn hàng (chuẩn hóa cho cả admin và frontend)
     */
    public const ORDER_STATUSES = [
        0 => ['label' => 'Mới đặt',         'color' => 'primary', 'icon' => 'fa-cart-plus'],
        1 => ['label' => 'Đã xác nhận',     'color' => 'info',    'icon' => 'fa-check'],
        2 => ['label' => 'Đang giao',       'color' => 'warning', 'icon' => 'fa-truck'],
        3 => ['label' => 'Hoàn thành',      'color' => 'success', 'icon' => 'fa-check-circle'],
        4 => ['label' => 'Đã hủy',          'color' => 'danger',  'icon' => 'fa-times-circle'],
    ];

    /* =====================================================================
       DANH SÁCH KHÁCH HÀNG
       ===================================================================== */
    public function index(Request $request)
    {
        if (!Auth::user() || (!Auth::user()->isAdminOrSuper() && (int) Auth::user()->role !== 1)) {
            return redirect()->route('admin.index.index')->with('error', 'Bạn không có quyền truy cập');
        }

        // Tương thích L7: Sử dụng DB::raw() lồng trong withCount để giả lập withSum()
        $query = StoreCustomer::withCount([
            'orders', // Đếm số đơn hàng
            'orders as orders_sum_final_amount' => function ($query) {
                // Lấy tổng cột final_amount của tất cả các đơn hàng
                $query->select(DB::raw('sum(final_amount)'));
            }
        ]);

        // Tìm kiếm
        if ($request->filled('keyword')) {
            $kw = $request->keyword;
            $query->where(function ($q) use ($kw) {
                $q->where('name', 'like', "%{$kw}%")
                  ->orWhere('phone_number', 'like', "%{$kw}%")
                  ->orWhere('email', 'like', "%{$kw}%")
                  ->orWhere('company', 'like', "%{$kw}%")
                  ->orWhere('masothue', 'like', "%{$kw}%");
            });
        }

        // Lọc theo provider
        if ($request->filled('provider')) {
            $query->where('last_login_provider', $request->provider);
        }

        $customers = $query->orderBy('id', 'desc')->paginate(20);

        return view('admin.store_customer.index', [
            'customers' => $customers,
            'statuses'  => self::ORDER_STATUSES,
        ]);
    }

    /* =====================================================================
       XEM CHI TIẾT 1 KHÁCH HÀNG + LỊCH SỬ ĐƠN HÀNG
       ===================================================================== */
    public function show($id)
    {
        if (!Auth::user() || (!Auth::user()->isAdminOrSuper() && (int) Auth::user()->role !== 1)) {
            return redirect()->route('admin.index.index')->with('error', 'Bạn không có quyền truy cập');
        }

        $customer = StoreCustomer::with(['orders' => function ($q) {
            $q->with('items')->orderBy('created_at', 'desc');
        }])->find($id);

        if (!$customer) {
            return redirect()->route('admin.store_customer.index')->with('error', 'Không tìm thấy khách hàng');
        }

        return view('admin.store_customer.show', [
            'customer' => $customer,
            'statuses' => self::ORDER_STATUSES,
        ]);
    }

    /* =====================================================================
       XÓA KHÁCH HÀNG (chỉ xóa khi chưa có đơn, hoặc xóa cả đơn)
       ===================================================================== */
    public function destroy($id)
    {
        if (!Auth::user() || !Auth::user()->isAdminOrSuper()) {
            return redirect()->route('admin.index.index')->with('error', 'Bạn không có quyền truy cập');
        }

        $customer = StoreCustomer::find($id);
        if (!$customer) {
            return redirect()->route('admin.store_customer.index')->with('error', 'Không tìm thấy khách hàng');
        }

        try {
            $customer->delete();
            return redirect()->route('admin.store_customer.index')->with('msg', 'Đã xóa khách hàng');
        } catch (\Exception $e) {
            return redirect()->route('admin.store_customer.index')->with('error', 'Không thể xóa khách hàng (đang có đơn hàng liên kết)');
        }
    }

    /* =====================================================================
       AJAX: ĐỔI TRẠNG THÁI ĐƠN HÀNG (gọi từ trang table/index)
       ===================================================================== */
    public function updateOrderStatus(Request $request)
    {
        if (!Auth::user() || (!Auth::user()->isAdminOrSuper() && (int) Auth::user()->role !== 1)) {
            return response()->json(['success' => false, 'message' => 'Không có quyền'], 403);
        }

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

        $info = self::ORDER_STATUSES[$request->status];

        return response()->json([
            'success' => true,
            'message' => 'Đã cập nhật sang: ' . $info['label'],
            'status'  => $request->status,
            'label'   => $info['label'],
            'color'   => $info['color'],
            'icon'    => $info['icon'],
        ]);
    }

    /* =====================================================================
       AJAX: XEM NHANH 1 ĐƠN HÀNG (popup)
       ===================================================================== */
    public function orderDetail($id)
    {
        if (!Auth::user() || (!Auth::user()->isAdminOrSuper() && (int) Auth::user()->role !== 1)) {
            return response()->json(['success' => false, 'message' => 'Không có quyền'], 403);
        }

        $order = StoreOrder::with(['items', 'customer'])->find($id);
        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy đơn hàng']);
        }

        $status = self::ORDER_STATUSES[$order->status] ?? null;

        $items = $order->items->map(function ($it) {
            return [
                'name'     => $it->product_name,
                'qty'      => $it->qty,
                'price'    => $it->price,
                'is_combo' => $it->is_combo,
                'subtotal' => $it->price * $it->qty,
            ];
        });

        return response()->json([
            'success'        => true,
            'order'          => [
                'id'              => $order->id,
                'customer_name'   => $order->customer->name ?? '—',
                'customer_phone'  => $order->customer->phone_number ?? '—',
                'total_amount'    => $order->total_amount,
                'discount_amount' => $order->discount_amount,
                'final_amount'    => $order->final_amount,
                'payment_method'  => $order->payment_method,
                'delivery_type'   => $order->delivery_type,
                'pickup_store'    => $order->pickup_store_name,
                'shipping'        => $order->shipping_address,
                'note'            => $order->note,
                'created_at'      => $order->created_at->format('d/m/Y H:i'),
                'status'          => $order->status,
                'status_label'    => $status['label'] ?? '—',
                'status_color'    => $status['color'] ?? 'secondary',
            ],
            'items' => $items,
        ]);
    }
}