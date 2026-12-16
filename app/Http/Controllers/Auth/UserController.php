<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Model\B2bContact;
use App\Model\StoreCustomer;
use App\Model\StoreOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private function resolveLocale(Request $request = null): string
    {
        if ($request) {
            $inputLoc = (string) $request->input('locale', '');
            if (in_array($inputLoc, ['vi', 'en'], true)) {
                return $inputLoc;
            }
        }
        $appLoc = app()->getLocale();
        if (in_array($appLoc, ['vi', 'en'], true) && (!$request || !$request->is('api/*'))) {
            return $appLoc;
        }
        return session('app_locale') === 'en' ? 'en' : 'vi';
    }

    private function t(string $vi, string $en, Request $request = null): string
    {
        return $this->resolveLocale($request) === 'en' ? $en : $vi;
    }

    private function accountUrl(string $path = '/tai-khoan'): string
    {
        return function_exists('locale_url') ? locale_url($path) : url($path);
    }

    /**
     * Middleware-style guard: ép phải đăng nhập
     */
    private function guard()
    {
        if (!session()->has('current_customer_id')) {
            return redirect($this->accountUrl('/lich-su-mua-hang'))
                ->with('error', $this->t(
                    'Vui lòng đăng nhập để truy cập trang tài khoản.',
                    'Please sign in to access your account.'
                ));
        }
        return null;
    }

    /**
     * Lấy customer hiện tại (hoặc null + chuyển hướng)
     */
    private function currentCustomer()
    {
        if ($redirect = $this->guard()) {
            return [$redirect, null];
        }
        $customer = StoreCustomer::find(session('current_customer_id'));
        if (!$customer) {
            session()->forget([
                'current_customer_id',
                'current_customer_name',
                'current_customer_phone',
                'current_customer_avatar',
            ]);
            return [redirect($this->accountUrl('/lich-su-mua-hang')), null];
        }
        return [null, $customer];
    }

    /**
     * GET /tai-khoan
     */
    public function index()
    {
        [$redirect, $customer] = $this->currentCustomer();
        if ($redirect) {
            return $redirect;
        }

        $orders = $customer->orders()
            ->with(['items.product', 'items.config.color.product'])
            ->get();

        $stats = $customer->orderStats($orders);
        $latestOrders = $orders->take(5);
        $b2bContacts = Schema::hasTable('b2b_contacts')
            ? $customer->b2bContactsQuery()->get()
            : collect();

        return view('auth.user.index', [
            'customer'          => $customer,
            'stats'             => $stats,
            'latestOrders'      => $latestOrders,
            'latestB2bContacts' => $b2bContacts->take(3),
            'b2bCount'          => $b2bContacts->count(),
            'active'            => 'dashboard',
        ]);
    }

    /**
     * GET /tai-khoan/thay-doi-thong-tin
     */
    public function edit()
    {
        [$redirect, $customer] = $this->currentCustomer();
        if ($redirect) {
            return $redirect;
        }

        return view('auth.user.edit', [
            'customer'    => $customer,
            'stats'       => $customer->orderStats(),
            'hasPassword' => !empty($customer->password),
            'active'      => 'edit',
        ]);
    }

    /**
     * POST /tai-khoan/cap-nhat-thong-tin
     */
    public function updateInfo(Request $request)
    {
        [$redirect, $customer] = $this->currentCustomer();
        if ($redirect) {
            return $redirect;
        }

        $validated = $request->validate([
            'name'         => 'required|string|max:255',
            'phone_number' => 'nullable|string|max:20',
            'email'        => ['nullable', 'email', 'max:255', Rule::unique('store_customers', 'email')->ignore($customer->id)],
            'gender'       => 'nullable|in:0,1',
            'company'      => 'nullable|string|max:255',
            'masothue'     => 'nullable|string|max:50',
            'position'     => 'nullable|string|max:100',
            'address'      => 'nullable|string|max:255',
            'city'         => 'nullable|string|max:100',
            'district'     => 'nullable|string|max:100',
            'ward'         => 'nullable|string|max:100',
        ], [
            'name.required' => $this->t('Vui lòng nhập Họ và tên.', 'Please enter your full name.', $request),
            'name.max'      => $this->t('Họ tên không được vượt quá 255 ký tự.', 'Full name must not exceed 255 characters.', $request),
            'email.email'   => $this->t('Email chưa đúng định dạng.', 'Please enter a valid email address.', $request),
            'email.unique'  => $this->t('Email này đã được sử dụng bởi tài khoản khác.', 'This email is already in use by another account.', $request),
        ]);

        // Nếu tài khoản Zalo chưa liên kết SĐT thật -> cho phép bổ sung và tự động gộp đơn hàng cũ cùng SĐT
        $rawPhoneInput = trim((string) ($validated['phone_number'] ?? ''));
        unset($validated['phone_number']);

        if (!$customer->hasRealPhone() && $rawPhoneInput !== '') {
            $normPhone = StoreCustomer::normalizePhone($rawPhoneInput);
            if (strlen($normPhone) < 9 || strlen($normPhone) > 15) {
                return redirect($this->accountUrl('/tai-khoan/thay-doi-thong-tin'))
                    ->withErrors(['phone_number' => $this->t('Số điện thoại không hợp lệ (9-15 chữ số).', 'Invalid phone number (9-15 digits).', $request)])
                    ->withInput();
            }

            $existingPhoneOwner = StoreCustomer::findByPhoneFlexible($normPhone);
            if ($existingPhoneOwner && (int) $existingPhoneOwner->id !== (int) $customer->id) {
                if (!empty($existingPhoneOwner->zalo_id) || !empty($existingPhoneOwner->google_id) || !empty($existingPhoneOwner->password)) {
                    return redirect($this->accountUrl('/tai-khoan/thay-doi-thong-tin'))
                        ->withErrors(['phone_number' => $this->t('Số điện thoại này đã được liên kết với tài khoản khác.', 'This phone number is already linked to another account.', $request)])
                        ->withInput();
                }

                DB::transaction(function () use ($customer, $existingPhoneOwner, $normPhone) {
                    StoreOrder::where('customer_id', $existingPhoneOwner->id)->update(['customer_id' => $customer->id]);
                    if (Schema::hasTable('b2b_contacts')) {
                        B2bContact::where('customer_id', $existingPhoneOwner->id)->update(['customer_id' => $customer->id]);
                    }
                    if (empty($customer->email) && !empty($existingPhoneOwner->email)) {
                        $customer->email = $existingPhoneOwner->email;
                    }
                    $existingPhoneOwner->delete();
                    $customer->phone_number = $normPhone;
                });
            } else {
                $customer->phone_number = $normPhone;
            }
        }

        $customer->fill(StoreCustomer::filterExistingColumns($validated));
        $customer->save();

        session()->put('current_customer_name', $customer->display_name);
        if ($customer->hasRealPhone()) {
            session()->put('current_customer_phone', $customer->phone_number);
        }

        return redirect($this->accountUrl('/tai-khoan/thay-doi-thong-tin'))
            ->with('success', $this->t(
                'Cập nhật thông tin tài khoản thành công!',
                'Account profile updated successfully!',
                $request
            ));
    }

    /**
     * POST /tai-khoan/doi-mat-khau
     */
    public function changePassword(Request $request)
    {
        [$redirect, $customer] = $this->currentCustomer();
        if ($redirect) {
            return $redirect;
        }

        $hasPassword = !empty($customer->password);
        $rules = [
            'current_password' => $hasPassword ? 'required|string' : 'nullable|string',
            'new_password'     => 'required|string|min:6|max:255|confirmed',
        ];
        $messages = [
            'current_password.required' => $this->t('Vui lòng nhập mật khẩu hiện tại.', 'Please enter your current password.', $request),
            'new_password.required'     => $this->t('Vui lòng nhập mật khẩu mới.', 'Please enter a new password.', $request),
            'new_password.min'          => $this->t('Mật khẩu mới phải có ít nhất 6 ký tự.', 'New password must be at least 6 characters.', $request),
            'new_password.confirmed'    => $this->t('Xác nhận mật khẩu mới không khớp.', 'Password confirmation does not match.', $request),
        ];

        $validated = $request->validate($rules, $messages);

        if ($hasPassword && !Hash::check((string) ($validated['current_password'] ?? ''), $customer->password)) {
            return redirect($this->accountUrl('/tai-khoan/thay-doi-thong-tin') . '#password-section')
                ->withErrors(['current_password' => $this->t('Mật khẩu hiện tại không chính xác.', 'Current password is incorrect.', $request)])
                ->withInput();
        }

        $customer->password = $validated['new_password'];
        $customer->save();

        return redirect($this->accountUrl('/tai-khoan/thay-doi-thong-tin') . '#password-section')
            ->with('success_password', $this->t(
                $hasPassword ? 'Đổi mật khẩu thành công!' : 'Đã thiết lập mật khẩu đăng nhập thành công!',
                $hasPassword ? 'Password updated successfully!' : 'Password set successfully! You can now sign in with your phone and password.',
                $request
            ));
    }

    /**
     * GET /tai-khoan/don-hang
     */
    public function orders()
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }
        return redirect($this->accountUrl('/tai-khoan/lich-su-mua-hang'));
    }

    /**
     * GET /lich-su-mua-hang & /tai-khoan/lich-su-mua-hang
     */
    public function getPhone()
    {
        $orders = collect();
        $customer = null;
        $stats = null;

        if (session()->has('current_customer_id')) {
            $customer = StoreCustomer::find(session('current_customer_id'));
            if ($customer) {
                $orders = StoreOrder::with(['items.product', 'items.config.color.product', 'customer'])
                    ->where('customer_id', $customer->id)
                    ->orderBy('created_at', 'desc')
                    ->get();
                $stats = $customer->orderStats($orders);
            } else {
                session()->forget([
                    'current_customer_id',
                    'current_customer_name',
                    'current_customer_phone',
                    'current_customer_avatar',
                ]);
            }
        }

        return view('auth.user.getPhone', [
            'orders'   => $orders,
            'customer' => $customer,
            'stats'    => $stats,
            'active'   => 'orders',
        ]);
    }

    /**
     * GET /tai-khoan/chi-tiet-don-hang/{id}
     */
    public function detail($id)
    {
        if (!session()->has('current_customer_id')) {
            return redirect($this->accountUrl('/lich-su-mua-hang'))->with(
                'error',
                $this->t('Vui lòng đăng nhập để xem chi tiết đơn hàng.', 'Please sign in to view order details.')
            );
        }

        $customerId = session('current_customer_id');
        $order = StoreOrder::with(['items.product', 'items.config.color.product', 'customer'])
            ->where('id', $id)
            ->where('customer_id', $customerId)
            ->first();

        if (!$order) {
            return redirect($this->accountUrl('/tai-khoan/lich-su-mua-hang'))->with(
                'error',
                $this->t(
                    'Không tìm thấy đơn hàng hoặc bạn không có quyền xem đơn hàng này.',
                    'Order not found or you do not have permission to view it.'
                )
            );
        }

        $customer = $order->customer ?: StoreCustomer::find($customerId);

        return view('auth.user.detail', [
            'order'    => $order,
            'customer' => $customer,
            'stats'    => $customer ? $customer->orderStats() : null,
            'active'   => 'orders',
        ]);
    }

    /**
     * POST /tai-khoan/huy-don-hang/{id}
     * Cho phép khách tự hủy đơn hàng ở trạng thái mới đặt/đã xác nhận trong vòng 24 giờ kể từ lúc đặt.
     */
    public function cancelOrder(Request $request, $id)
    {
        $isAjax = $request->expectsJson() || $request->ajax();
        $loc = $this->resolveLocale($request);

        $fail = function ($viMsg, $enMsg, $statusCode = 422) use ($isAjax, $request) {
            $msg = $this->t($viMsg, $enMsg, $request);
            if ($isAjax) {
                return response()->json(['success' => false, 'message' => $msg], $statusCode);
            }
            return redirect()->back()->with('error', $msg);
        };

        list($redirect, $customer) = $this->currentCustomer();
        if ($redirect || !$customer) {
            $msg = $this->t('Vui lòng đăng nhập để hủy đơn hàng.', 'Please sign in to cancel your order.', $request);
            if ($isAjax) {
                return response()->json(['success' => false, 'message' => $msg], 401);
            }
            return $redirect ?: redirect($this->accountUrl('/lich-su-mua-hang'))->with('error', $msg);
        }

        $order = StoreOrder::where('id', (int) $id)
            ->where('customer_id', $customer->id)
            ->first();

        if (!$order) {
            return $fail(
                'Không tìm thấy đơn hàng hoặc bạn không có quyền hủy đơn hàng này.',
                'Order not found or you do not have permission to cancel it.',
                404
            );
        }

        if ((int) $order->status === 4) {
            return $fail(
                'Đơn hàng #' . $order->id . ' đã được hủy trước đó.',
                'Order #' . $order->id . ' has already been canceled.',
                422
            );
        }

        if (!in_array((int) $order->status, [0, 1], true)) {
            return $fail(
                'Đơn hàng đang giao hoặc đã hoàn thành nên không thể tự hủy. Vui lòng liên hệ hotline 096 993 6777.',
                'Orders already out for delivery or completed cannot be self-canceled. Please call hotline 096 993 6777.',
                422
            );
        }

        if (!$order->canBeCanceledByCustomer()) {
            return $fail(
                'Đơn hàng đã quá thời hạn tự hủy 24 giờ. Vui lòng liên hệ hotline 096 993 6777 để được hỗ trợ.',
                'This order is past the 24-hour self-cancellation window. Please contact hotline 096 993 6777 for assistance.',
                422
            );
        }

        $reason = trim(strip_tags((string) $request->input('cancel_reason', '')));
        if ($reason !== '') {
            $reason = mb_substr($reason, 0, 255, 'UTF-8');
        }

        $stamp = \Carbon\Carbon::now()->format('d/m/Y H:i');
        $cancelNote = $loc === 'en'
            ? '[Customer canceled on ' . $stamp . ']'
            : '[Khách tự hủy lúc ' . $stamp . ']';
        if ($reason !== '') {
            $cancelNote .= ': ' . $reason;
        }

        $existingNote = trim((string) $order->note);
        $order->note = $existingNote !== '' ? ($existingNote . "\n" . $cancelNote) : $cancelNote;
        $order->status = 4;
        $order->save();

        $successMsg = $this->t(
            'Đã hủy đơn hàng #' . $order->id . ' thành công.',
            'Order #' . $order->id . ' has been canceled successfully.',
            $request
        );

        if ($isAjax) {
            return response()->json([
                'success'     => true,
                'message'     => $successMsg,
                'status'      => 4,
                'status_meta' => $order->statusMeta($loc),
            ]);
        }

        return redirect()->back()->with('success', $successMsg);
    }

    /**
     * POST /api/track-order-quick
     * Tra cứu nhanh 1 đơn hàng cho khách vãng lai theo (Mã đơn #ID + SĐT), trả về dữ liệu đã che PII.
     */
    public function trackQuick(Request $request)
    {
        $rawOrderId = preg_replace('/[^0-9]/', '', (string) $request->input('order_id', ''));
        $rawPhone = preg_replace('/[^0-9+]/', '', (string) $request->input('phone', ''));
        $orderId = (int) $rawOrderId;

        if ($orderId <= 0 || strlen(preg_replace('/[^0-9]/', '', $rawPhone)) < 9) {
            return response()->json([
                'success' => false,
                'message' => $this->t(
                    'Vui lòng nhập đúng Mã đơn hàng và Số điện thoại đặt hàng.',
                    'Please enter a valid Order ID and phone number.',
                    $request
                ),
            ]);
        }

        $throttleKey = 'track_quick_fail_' . sha1($request->ip() . '|' . $orderId);
        $fails = (int) Cache::get($throttleKey, 0);
        if ($fails >= 10) {
            return response()->json([
                'success' => false,
                'message' => $this->t(
                    'Bạn đã tra cứu sai quá nhiều lần. Vui lòng thử lại sau 5 phút hoặc đăng nhập nhanh bằng Zalo.',
                    'Too many failed lookup attempts. Please wait 5 minutes or sign in with Zalo.',
                    $request
                ),
            ]);
        }

        $order = StoreOrder::with(['items.product', 'items.config.color.product', 'customer'])->find($orderId);
        $phoneVariants = StoreCustomer::phoneVariants($rawPhone);

        $customerPhoneNorm = ($order && $order->customer && strpos((string) $order->customer->phone_number, 'ZALO_') !== 0)
            ? StoreCustomer::normalizePhone((string) $order->customer->phone_number)
            : '';

        if (!$order || $customerPhoneNorm === '' || !in_array($customerPhoneNorm, $phoneVariants, true)) {
            Cache::put($throttleKey, $fails + 1, now()->addMinutes(5));
            return response()->json([
                'success' => false,
                'message' => $this->t(
                    'Không tìm thấy đơn hàng khớp với Mã đơn và Số điện thoại bạn đã nhập.',
                    'No order matched that Order ID and phone number.',
                    $request
                ),
            ]);
        }

        Cache::forget($throttleKey);
        $loc = $this->resolveLocale($request);
        $meta = $order->statusMeta($loc);
        $currencySuffix = $loc === 'en' ? ' VND' : '₫';

        $fmtMoney = function ($val) use ($currencySuffix) {
            return number_format((float) $val, 0, ',', '.') . $currencySuffix;
        };

        $itemsPayload = [];
        foreach ($order->items as $item) {
            $product = $item->resolvedProduct();
            $img = $product && $product->picture ? '/upload/' . ltrim($product->picture, '/') : '/templates/laptopre/assets/images/logo-thanh-huong-xanh-new.webp';
            $slug = $product ? $product->slug : '';
            $type = $product && $product->type ? $product->type : 'laptop';
            $itemUrl = $slug ? (function_exists('locale_url') ? locale_url('/' . $type . '/' . $slug, $loc) : url($type . '/' . $slug)) : null;

            $lineTotal = ((float) $item->price) * max(1, (int) $item->qty);

            $itemsPayload[] = [
                'product_name'  => $item->product_name,
                'qty'           => (int) $item->qty,
                'unit_price'    => $fmtMoney($item->price),
                'line_total'    => $fmtMoney($lineTotal),
                'is_combo'      => (bool) $item->is_combo,
                'image_url'     => $img,
                'product_url'   => $itemUrl,
            ];
        }

        // Che bớt thông tin cá nhân để bảo mật khi chưa đăng nhập OTP
        $rawName = trim((string) ($order->customer->display_name ?? ''));
        $maskedName = $this->maskName($rawName);
        $maskedPhone = $this->maskPhone($customerPhoneNorm);

        if ($order->delivery_type === 'giao-hang') {
            $fullAddr = $order->resolvedShippingAddress($loc);
            $parts = array_map('trim', explode(',', $fullAddr));
            $maskedAddress = count($parts) >= 2
                ? '***, ' . implode(', ', array_slice($parts, 1))
                : $this->t('Theo địa chỉ nhận hàng', 'Delivery address on file', $request);
        } else {
            $maskedAddress = $order->pickup_store_name ?: $this->t('Nhận tại cửa hàng Thanh Hương', 'Store Pickup — Thanh Huong', $request);
        }

        return response()->json([
            'success' => true,
            'order'   => [
                'id'              => $order->id,
                'created_at_fmt'  => $order->created_at ? $order->created_at->format('H:i - d/m/Y') : '',
                'status'          => (int) $order->status,
                'status_meta'     => $meta,
                'delivery_label'  => $order->deliveryLabel($loc),
                'payment_label'   => $order->paymentLabel($loc),
                'masked_name'     => $maskedName,
                'masked_phone'    => $maskedPhone,
                'masked_address'  => $maskedAddress,
                'coupon_code'     => $order->coupon_code,
                'total_fmt'       => $fmtMoney($order->total_amount),
                'discount_fmt'    => $fmtMoney($order->discount_amount),
                'final_fmt'       => $fmtMoney($order->final_amount),
                'items'           => $itemsPayload,
            ],
        ]);
    }

    private function maskPhone(string $phone): string
    {
        $len = strlen($phone);
        if ($len <= 6) {
            return str_repeat('*', max(0, $len - 2)) . substr($phone, -2);
        }
        return substr($phone, 0, 3) . str_repeat('*', $len - 6) . substr($phone, -3);
    }

    private function maskName(string $name): string
    {
        if ($name === '') {
            return '***';
        }
        $words = preg_split('/\s+/u', trim($name));
        if (!$words || count($words) === 1) {
            return mb_substr($name, 0, 2, 'UTF-8') . '***';
        }
        $masked = [];
        foreach ($words as $idx => $w) {
            if ($idx === 0 || $idx === count($words) - 1) {
                $len = mb_strlen($w, 'UTF-8');
                $masked[] = $len > 2 ? mb_substr($w, 0, 2, 'UTF-8') . str_repeat('*', $len - 2) : $w;
            } else {
                $masked[] = str_repeat('*', mb_strlen($w, 'UTF-8'));
            }
        }
        return implode(' ', $masked);
    }

    /**
     * GET /tai-khoan/lien-he-b2b
     * Lịch sử yêu cầu báo giá / liên hệ doanh nghiệp (B2B) của khách hàng.
     */
    public function b2bContacts()
    {
        [$redirect, $customer] = $this->currentCustomer();
        if ($redirect) {
            return $redirect;
        }

        $contacts = Schema::hasTable('b2b_contacts')
            ? $customer->b2bContactsQuery()->get()
            : collect();

        return view('auth.user.b2b_contacts', [
            'customer' => $customer,
            'stats'    => $customer->orderStats(),
            'contacts' => $contacts,
            'b2bCount' => $contacts->count(),
            'active'   => 'b2b',
        ]);
    }

    /**
     * POST /tai-khoan/lien-he-b2b/{id}/cap-nhat
     * Cho phép khách hàng chỉnh sửa yêu cầu B2B trong vòng 24 giờ kể từ lúc gửi và gửi lại email cập nhật.
     */
    public function updateB2bContact(Request $request, $id)
    {
        [$redirect, $customer] = $this->currentCustomer();
        if ($redirect || !$customer) {
            return $redirect ?: redirect($this->accountUrl('/lich-su-mua-hang'));
        }

        $variants = $customer->hasRealPhone() ? StoreCustomer::phoneVariants((string) $customer->phone_number) : [];
        $contact = B2bContact::where('id', (int) $id)
            ->where(function ($q) use ($customer, $variants) {
                $q->where('customer_id', (int) $customer->id);
                if (!empty($variants)) {
                    $q->orWhere(function ($sub) use ($variants) {
                        $sub->whereNull('customer_id')
                            ->whereIn('phone', $variants);
                    });
                }
            })
            ->first();

        if (!$contact) {
            return redirect($this->accountUrl('/tai-khoan/lien-he-b2b'))
                ->with('error', $this->t(
                    'Không tìm thấy yêu cầu báo giá hoặc bạn không có quyền chỉnh sửa yêu cầu này.',
                    'Quote request not found or you do not have permission to edit it.',
                    $request
                ));
        }

        if (!$contact->canBeEditedByCustomer()) {
            return redirect($this->accountUrl('/tai-khoan/lien-he-b2b'))
                ->with('error', $this->t(
                    'Yêu cầu #' . $contact->id . ' đã quá thời hạn 24 giờ kể từ lúc gửi nên không thể tự chỉnh sửa. Vui lòng liên hệ hotline 096 993 6777 hoặc gửi yêu cầu mới.',
                    'Quote request #' . $contact->id . ' is past the 24-hour edit window. Please contact hotline 096 993 6777 or submit a new request.',
                    $request
                ));
        }

        $validator = Validator::make($request->all(), [
            'gender'       => 'nullable|in:Anh,Chị,Anh/Chị',
            'name'         => 'required|string|max:255',
            'phone'        => 'required|string|max:20',
            'company'      => 'nullable|string|max:255',
            'masothue'     => 'nullable|string|max:50',
            'email'        => 'nullable|email|max:255',
            'note'         => 'nullable|string|max:2000',
            'product_qtys' => 'nullable|array',
        ], [
            'name.required'  => $this->t('Vui lòng nhập Họ và tên.', 'Please enter your Full Name.', $request),
            'phone.required' => $this->t('Vui lòng nhập Số điện thoại.', 'Please enter your Phone Number.', $request),
            'email.email'    => $this->t('Email không đúng định dạng.', 'Please enter a valid Email address.', $request),
        ]);

        if ($validator->fails()) {
            return redirect($this->accountUrl('/tai-khoan/lien-he-b2b'))
                ->withErrors($validator)
                ->withInput()
                ->with('edit_b2b_id', (int) $contact->id);
        }

        $cleanName = trim((string) $request->input('name'));
        $cleanPhone = preg_replace('/[^0-9+]/', '', (string) $request->input('phone', ''));
        $cleanGender = trim((string) $request->input('gender', 'Anh/Chị')) ?: 'Anh/Chị';
        $cleanCompany = trim((string) $request->input('company', ''));
        $cleanTax = trim((string) $request->input('masothue', ''));
        $cleanEmail = trim((string) $request->input('email', ''));
        $cleanNote = trim((string) $request->input('note', ''));

        $existingProducts = $contact->parsed_products;
        $qtyInputs = $request->input('product_qtys', []);
        if (!empty($existingProducts) && is_array($qtyInputs)) {
            $updatedProducts = [];
            foreach ($existingProducts as $idx => $prod) {
                $qtyVal = isset($qtyInputs[$idx]) ? (int) $qtyInputs[$idx] : (int) ($prod['qty'] ?? 1);
                if ($qtyVal < 1) {
                    $qtyVal = 1;
                }
                $prod['qty'] = $qtyVal;
                $updatedProducts[] = $prod;
            }
            $existingProducts = $updatedProducts;
        }

        $contact->customer_id = (int) $customer->id;
        $contact->gender = $cleanGender;
        $contact->name = $cleanName;
        $contact->phone = $cleanPhone !== '' ? $cleanPhone : (string) $contact->phone;
        $contact->company = $cleanCompany !== '' ? $cleanCompany : null;
        $contact->masothue = $cleanTax !== '' ? $cleanTax : null;
        $contact->email = $cleanEmail !== '' ? $cleanEmail : null;
        $contact->note = $cleanNote !== '' ? $cleanNote : null;
        if (!empty($existingProducts)) {
            $contact->products_json = json_encode($existingProducts, JSON_UNESCAPED_UNICODE);
        }
        $contact->save();

        // Đồng bộ lại các trường còn thiếu vào hồ sơ cá nhân nếu chưa có
        $customer->syncMissingProfileFields([
            'name'         => $contact->name,
            'phone_number' => $contact->phone,
            'email'        => $contact->email,
            'company'      => $contact->company,
            'masothue'     => $contact->masothue,
            'gender'       => $contact->gender,
        ]);

        // Gửi lại email thông báo cập nhật thông tin B2B
        $mailData = [
            'is_update'          => true,
            'contact_id'         => $contact->id,
            'gender'             => $contact->gender ?: 'Anh/Chị',
            'name'               => $contact->name,
            'phone'              => $contact->phone,
            'company'            => $contact->company ?: 'Không cung cấp',
            'masothue'           => $contact->masothue ?: 'Không cung cấp',
            'email'              => $contact->email ?: 'Không cung cấp',
            'note'               => $contact->note ?: '',
            'hasConfig'          => count($existingProducts) > 0,
            'config_id'          => count($existingProducts) === 1 ? ($existingProducts[0]['id'] ?? '') : '',
            'product_name'       => count($existingProducts) === 1 ? ($existingProducts[0]['name'] ?? '') : '',
            'product_url'        => count($existingProducts) === 1 ? ($existingProducts[0]['url'] ?? '') : '',
            'config_price'       => count($existingProducts) === 1 ? ($existingProducts[0]['price'] ?? '') : '',
            'requested_products' => $existingProducts,
            'time'               => date('d-m-Y H:i:s'),
        ];

        try {
            $salesSubject = '[B2B - CẬP NHẬT THÔNG TIN #' . $contact->id . '] Yêu cầu báo giá từ: ' . $mailData['name'] . ' - ' . $mailData['phone'];

            Mail::send('laptop.mails.b2b_contact', $mailData, function ($message) use ($salesSubject) {
                $message->to('taiembkdn@gmail.com', 'Sales Thanh Hương')
                        ->subject($salesSubject);
            });

            Mail::send('laptop.mails.b2b_contact', $mailData, function ($message) use ($salesSubject) {
                $message->to('sale.thanhhuong@laptopre.vn', 'Sales Thanh Hương')
                        ->subject($salesSubject);
            });

            if (!empty($contact->email)) {
                $custEmail = $contact->email;
                $custName = $contact->name;
                $custSubject = '[Thanh Hương Technology] Xác nhận cập nhật thông tin yêu cầu báo giá #' . $contact->id;
                Mail::send('laptop.mails.b2b_contact', $mailData, function ($message) use ($custEmail, $custName, $custSubject) {
                    $message->to($custEmail, $custName)
                            ->subject($custSubject);
                });
            }
        } catch (\Throwable $mailEx) {
            \Log::warning('B2B update mail warning (DB updated #' . $contact->id . '): ' . $mailEx->getMessage());
        }

        return redirect($this->accountUrl('/tai-khoan/lien-he-b2b'))
            ->with('success', $this->t(
                'Đã cập nhật thông tin yêu cầu báo giá #' . $contact->id . ' và gửi email thông báo cập nhật thành công!',
                'Quote request #' . $contact->id . ' updated and confirmation email sent successfully!',
                $request
            ));
    }

    /**
     * GET /tai-khoan/voucher — Kho Voucher của khách hàng
     */
    public function vouchers()
    {
        [$redirect, $customer] = $this->currentCustomer();
        if ($redirect) {
            return $redirect;
        }

        $voucherSvc = app(\App\Services\VoucherService::class);
        // Mọi thành viên Thanh Hương đã đăng nhập đều được cấp quà chào mừng 100K mua Laptop (idempotent)
        $voucherSvc->grantZaloWelcomeVouchers($customer);

        $wallet = $voucherSvc->getCustomerWallet($customer);

        return view('auth.user.vouchers', [
            'customer'     => $customer,
            'stats'        => $customer->orderStats(),
            'wallet'       => $wallet,
            'voucherCount' => $wallet['available']->count(),
            'active'       => 'vouchers',
        ]);
    }

    /**
     * POST /tai-khoan/voucher/claim — Lưu mã công khai vào ví
     */
    public function claimVoucher(Request $request)
    {
        $customer = StoreCustomer::currentFromSession();
        if (!$customer) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $this->t('Vui lòng đăng nhập để lưu mã.', 'Please sign in to save vouchers.', $request)], 401);
            }
            return redirect($this->accountUrl('/lich-su-mua-hang'));
        }

        $voucherId = (int) $request->input('voucher_id', 0);
        $voucher = \App\Model\Voucher::find($voucherId);
        if (!$voucher) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $this->t('Mã giảm giá không tồn tại.', 'Voucher not found.', $request)], 404);
            }
            return redirect()->back()->with('error', $this->t('Mã giảm giá không tồn tại.', 'Voucher not found.', $request));
        }

        $claimed = app(\App\Services\VoucherService::class)->claimPublicVoucher($customer, $voucher);
        if (!$claimed) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $this->t('Không thể lưu mã giảm giá này lúc này.', 'Unable to claim this voucher right now.', $request)]);
            }
            return redirect()->back()->with('error', $this->t('Không thể lưu mã giảm giá này lúc này.', 'Unable to claim this voucher right now.', $request));
        }

        $msg = $this->t('Đã lưu mã ' . $voucher->code . ' vào Kho Voucher của bạn!', 'Saved voucher ' . $voucher->code . ' to your wallet!', $request);
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $msg, 'code' => $voucher->code]);
        }
        return redirect($this->accountUrl('/tai-khoan/voucher'))->with('success', $msg);
    }

    /**
     * GET /api/my-vouchers — API JSON cho Modal Ví Voucher trên Header
     */
    public function apiMyVouchers(Request $request)
    {
        $isEn = $this->resolveLocale($request) === 'en';
        $customer = StoreCustomer::currentFromSession();
        if (!$customer) {
            return response()->json(['logged_in' => false, 'available' => [], 'public' => []]);
        }

        $voucherSvc = app(\App\Services\VoucherService::class);
        $voucherSvc->grantZaloWelcomeVouchers($customer);

        $wallet = $voucherSvc->getCustomerWallet($customer);

        $available = [];
        foreach ($wallet['available'] as $uv) {
            if (!$uv->voucher) continue;
            $v = $uv->voucher;
            $available[] = [
                'id'             => $v->id,
                'code'           => strtoupper($uv->code),
                'name'           => $v->name,
                'description'    => (string) ($v->description ?? ''),
                'discount_badge' => $v->discountBadgeText($isEn),
                'scope_text'     => $v->scopeLabelsText($isEn),
                'min_order'      => (float) $v->min_order_amount,
                'expires_at'     => $uv->expires_at ? $uv->expires_at->format('d/m/Y') : ($v->expires_at ? $v->expires_at->format('d/m/Y') : null),
                'source'         => $uv->source,
            ];
        }

        $publics = [];
        foreach ($wallet['public'] as $v) {
            $publics[] = [
                'id'             => $v->id,
                'code'           => strtoupper($v->code),
                'name'           => $v->name,
                'description'    => (string) ($v->description ?? ''),
                'discount_badge' => $v->discountBadgeText($isEn),
                'scope_text'     => $v->scopeLabelsText($isEn),
                'min_order'      => (float) $v->min_order_amount,
                'expires_at'     => $v->expires_at ? $v->expires_at->format('d/m/Y') : null,
            ];
        }

        return response()->json([
            'logged_in' => true,
            'available' => $available,
            'public'    => $publics,
        ]);
    }
}
