<?php

namespace App\Services;

use App\Model\Config;
use App\Model\StoreCustomer;
use App\Model\UserVoucher;
use App\Model\Voucher;
use App\Model\VoucherUsage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class VoucherService
{
    public static function tablesReady()
    {
        static $ready = null;
        if ($ready === null) {
            try {
                $ready = Schema::hasTable('vouchers') && Schema::hasTable('user_vouchers');
            } catch (\Throwable $e) {
                $ready = false;
            }
        }
        return $ready;
    }

    /**
     * Tự động cấp tặng các mã Zalo Welcome (VD: ZALO100K giảm 100K mua Laptop) khi khách đăng nhập Zalo.
     * Chạy idempotent: mỗi khách chỉ được cấp 1 lần / chương trình.
     *
     * @return array Danh sách các UserVoucher vừa được cấp mới
     */
    public function grantZaloWelcomeVouchers(StoreCustomer $customer)
    {
        if (!self::tablesReady()) {
            return [];
        }

        $welcomeVouchers = Voucher::where('is_active', 1)
            ->where('trigger_type', 'zalo_welcome')
            ->get();

        $newlyGranted = [];
        foreach ($welcomeVouchers as $voucher) {
            if (!$voucher->isCurrentlyValidTime() || $voucher->isExhausted()) {
                continue;
            }

            $exists = UserVoucher::where('customer_id', $customer->id)
                ->where('voucher_id', $voucher->id)
                ->exists();

            if ($exists) {
                continue;
            }

            $uv = UserVoucher::create([
                'customer_id' => $customer->id,
                'voucher_id'  => $voucher->id,
                'code'        => strtoupper(trim($voucher->code)),
                'source'      => 'zalo_welcome',
                'status'      => 'available',
                'assigned_at' => now(),
                'expires_at'  => $voucher->expires_at,
            ]);
            $uv->setRelation('voucher', $voucher);
            $newlyGranted[] = $uv;
        }

        return $newlyGranted;
    }

    /**
     * Đếm số voucher khả dụng cho header badge (nếu chưa đăng nhập: đếm chương trình Zalo Welcome đang mở để hiển thị chấm đỏ thu hút).
     */
    public function countHeaderBadge(?StoreCustomer $customer = null)
    {
        if (!self::tablesReady()) {
            return 0;
        }

        if (!$customer) {
            return Voucher::where('is_active', 1)
                ->where('trigger_type', 'zalo_welcome')
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
                })
                ->count();
        }

        return UserVoucher::where('customer_id', $customer->id)
            ->where('status', 'available')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
            })
            ->whereHas('voucher', function ($q) {
                $q->where('is_active', 1)
                    ->where(function ($q2) {
                        $q2->whereNull('expires_at')->orWhere('expires_at', '>=', now());
                    });
            })
            ->count();
    }

    /**
     * Lấy toàn bộ ví voucher của khách hàng (chia trạng thái còn dùng được / đã dùng / hết hạn) + các mã công khai khác.
     */
    public function getCustomerWallet(StoreCustomer $customer)
    {
        if (!self::tablesReady()) {
            return [
                'available' => collect(),
                'used'      => collect(),
                'expired'   => collect(),
                'public'    => collect(),
            ];
        }

        $walletRows = UserVoucher::with(['voucher', 'order'])
            ->where('customer_id', $customer->id)
            ->orderBy('id', 'desc')
            ->get();

        $available = collect();
        $used      = collect();
        $expired   = collect();
        $ownedIds  = [];

        foreach ($walletRows as $row) {
            $ownedIds[$row->voucher_id] = true;
            if ($row->status === 'used') {
                $used->push($row);
            } elseif ($row->isUsable()) {
                $available->push($row);
            } else {
                $expired->push($row);
            }
        }

        $publicVouchers = Voucher::where('is_active', 1)
            ->where('is_public', 1)
            ->whereNotIn('id', array_keys($ownedIds))
            ->orderBy('discount_value', 'desc')
            ->get()
            ->filter(function ($v) {
                return $v->isCurrentlyValidTime() && !$v->isExhausted();
            })
            ->values();

        return [
            'available' => $available,
            'used'      => $used,
            'expired'   => $expired,
            'public'    => $publicVouchers,
        ];
    }

    /**
     * Khách hàng tự lưu mã công khai vào ví của mình.
     */
    public function claimPublicVoucher(StoreCustomer $customer, Voucher $voucher)
    {
        if (!self::tablesReady() || !$voucher->is_active || !$voucher->is_public || !$voucher->isCurrentlyValidTime() || $voucher->isExhausted()) {
            return null;
        }

        $existing = UserVoucher::where('customer_id', $customer->id)
            ->where('voucher_id', $voucher->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        return UserVoucher::create([
            'customer_id' => $customer->id,
            'voucher_id'  => $voucher->id,
            'code'        => strtoupper(trim($voucher->code)),
            'source'      => 'claimed',
            'status'      => 'available',
            'assigned_at' => now(),
            'expires_at'  => $voucher->expires_at,
        ]);
    }

    /**
     * Tóm tắt giỏ hàng theo tổng tiền & từng ngành hàng (products.type).
     */
    public function summarizeCart($cartContent)
    {
        $total = 0.0;
        $byType = [];
        $configIdsNeedLookup = [];
        $rows = [];

        foreach ($cartContent as $item) {
            $qty = max(1, (int) $item->qty);
            $unitPrice = max(0.0, (float) $item->price);
            $lineTotal = $unitPrice * $qty;
            $type = trim((string) ($item->options['product_type'] ?? ''));
            $configId = (int) ($item->options['config'] ?? 0);
            if ($type === '' && $configId > 0) {
                $configIdsNeedLookup[] = $configId;
            }
            $rows[] = [
                'line_total' => $lineTotal,
                'type'       => $type,
                'config_id'  => $configId,
            ];
            $total += $lineTotal;
        }

        $resolvedTypes = [];
        if (!empty($configIdsNeedLookup)) {
            $configs = Config::with('color.product')->whereIn('id', array_unique($configIdsNeedLookup))->get();
            foreach ($configs as $cfg) {
                if ($cfg->color && $cfg->color->product) {
                    $resolvedTypes[$cfg->id] = (string) $cfg->color->product->type;
                }
            }
        }

        foreach ($rows as $r) {
            $t = $r['type'] !== '' ? $r['type'] : ($resolvedTypes[$r['config_id']] ?? 'other');
            if (!isset($byType[$t])) {
                $byType[$t] = 0.0;
            }
            $byType[$t] += $r['line_total'];
        }

        return [
            'total' => $total,
            'types' => $byType,
        ];
    }

    /**
     * Đánh giá 1 Voucher đối với giỏ hàng hiện tại.
     * Trả về đủ trạng thái eligible, discount_amount, shortfall và lý do chi tiết (tiếng Việt / Anh).
     */
    public function evaluateVoucher(Voucher $voucher, array $cartSummary, ?StoreCustomer $customer = null, $isEn = false, $phoneNumber = null)
    {
        $total = max(0.0, (float) ($cartSummary['total'] ?? 0));
        $byType = (array) ($cartSummary['types'] ?? []);
        $currency = '₫';

        $base = [
            'voucher_id'      => $voucher->id,
            'code'            => strtoupper(trim($voucher->code)),
            'name'            => $voucher->name,
            'description'     => (string) ($voucher->description ?? ''),
            'discount_type'   => $voucher->discount_type,
            'discount_value'  => (float) $voucher->discount_value,
            'discount_badge'  => $voucher->discountBadgeText($isEn),
            'min_order'       => (float) $voucher->min_order_amount,
            'apply_scope'     => $voucher->apply_scope,
            'scope_text'      => $voucher->scopeLabelsText($isEn),
            'trigger_type'    => $voucher->trigger_type,
            'expires_at'      => $voucher->expires_at ? $voucher->expires_at->format('d/m/Y') : null,
            'eligible'        => false,
            'require_login'   => false,
            'discount_amount' => 0,
            'shortfall'       => 0,
            'reason_code'     => '',
            'reason'          => '',
            'is_wallet'       => false,
        ];

        if (!$voucher->is_active) {
            $base['reason_code'] = 'inactive';
            $base['reason'] = $isEn ? 'This voucher is currently inactive.' : 'Mã giảm giá hiện đã tạm dừng.';
            return $base;
        }

        if ($voucher->starts_at && now()->lt($voucher->starts_at)) {
            $base['reason_code'] = 'not_started';
            $base['reason'] = $isEn
                ? ('Valid from ' . $voucher->starts_at->format('d/m/Y H:i'))
                : ('Mã có hiệu lực từ ' . $voucher->starts_at->format('d/m/Y H:i'));
            return $base;
        }

        if ($voucher->expires_at && now()->gt($voucher->expires_at)) {
            $base['reason_code'] = 'expired';
            $base['reason'] = $isEn ? 'This voucher has expired.' : 'Mã giảm giá đã hết hạn sử dụng.';
            return $base;
        }

        if ($voucher->isExhausted()) {
            $base['reason_code'] = 'exhausted';
            $base['reason'] = $isEn ? 'This voucher has reached its redemption limit.' : 'Mã giảm giá đã hết lượt sử dụng.';
            return $base;
        }

        if ((!$customer) && ($voucher->require_login || !$voucher->is_public || $voucher->trigger_type === 'zalo_welcome')) {
            $base['require_login'] = true;
            $base['reason_code'] = 'require_login';
            $base['reason'] = $isEn
                ? 'Exclusive for Thanh Huong members — please sign in via Zalo to unlock and apply vouchers.'
                : 'Voucher chỉ dành riêng cho thành viên Thanh Hương — vui lòng đăng nhập Zalo để nhận và sử dụng.';
            return $base;
        }

        // Kiểm tra quyền sở hữu đối với mã riêng / mã Zalo Welcome
        $userVoucher = null;
        if ($customer) {
            $userVoucher = UserVoucher::where('customer_id', $customer->id)
                ->where('voucher_id', $voucher->id)
                ->orderByRaw("status = 'available' DESC")
                ->first();
            if ($userVoucher) {
                $base['is_wallet'] = true;
            }
        }

        if (!$voucher->is_public && !$userVoucher) {
            $base['reason_code'] = 'not_owned';
            $base['reason'] = $voucher->trigger_type === 'zalo_welcome'
                ? ($isEn ? 'Exclusive for Zalo sign-in members.' : 'Mã ưu đãi dành riêng cho khách hàng đăng nhập Zalo.')
                : ($isEn ? 'This voucher is not in your account wallet.' : 'Mã giảm giá này không thuộc tài khoản của bạn.');
            return $base;
        }

        // Kiểm tra giới hạn lượt dùng / khách hàng
        if ($voucher->per_user_limit > 0) {
            $usedByCustomer = 0;
            if ($customer) {
                $usedByCustomer = VoucherUsage::where('voucher_id', $voucher->id)
                    ->where('customer_id', $customer->id)
                    ->count();
            }
            if ($usedByCustomer === 0 && !empty($phoneNumber)) {
                $normPhone = StoreCustomer::normalizePhone((string) $phoneNumber);
                if ($normPhone !== '') {
                    $usedByCustomer = VoucherUsage::where('voucher_id', $voucher->id)
                        ->where('phone_number', $normPhone)
                        ->count();
                }
            }
            if ($usedByCustomer >= $voucher->per_user_limit || ($userVoucher && $userVoucher->status === 'used' && $voucher->per_user_limit === 1)) {
                $base['reason_code'] = 'limit_reached';
                $base['reason'] = $isEn ? 'You have already used this voucher.' : 'Bạn đã sử dụng hết lượt của mã giảm giá này.';
                return $base;
            }
        }

        // Kiểm tra điều kiện ngành hàng
        $compareAmount = $total;
        if ($voucher->apply_scope === 'types' && !empty($voucher->applicable_types)) {
            $allowedTypes = (array) $voucher->applicable_types;
            $eligibleSubtotal = 0.0;
            foreach ($allowedTypes as $t) {
                if (isset($byType[$t])) {
                    $eligibleSubtotal += (float) $byType[$t];
                }
            }

            if ($eligibleSubtotal <= 0) {
                $scopeStr = $voucher->scopeLabelsText($isEn);
                $base['reason_code'] = 'wrong_category';
                $base['reason'] = $isEn
                    ? ("Valid only for {$scopeStr} products.")
                    : ("Mã giảm giá chỉ áp dụng cho ngành hàng {$scopeStr}.");
                return $base;
            }
            $compareAmount = $eligibleSubtotal;
        }

        // Kiểm tra giá trị đơn hàng tối thiểu
        $minOrder = max(0.0, (float) $voucher->min_order_amount);
        if ($minOrder > 0 && $compareAmount < $minOrder) {
            $shortfall = (int) ceil($minOrder - $compareAmount);
            $fmtShortfall = number_format($shortfall, 0, ',', '.') . $currency;
            $base['shortfall'] = $shortfall;
            $base['reason_code'] = 'min_order';
            if ($voucher->apply_scope === 'types' && !empty($voucher->applicable_types)) {
                $scopeStr = $voucher->scopeLabelsText($isEn);
                $base['reason'] = $isEn
                    ? ("Add {$fmtShortfall} more in {$scopeStr} to use this voucher.")
                    : ("Cần mua thêm {$fmtShortfall} sản phẩm {$scopeStr} để sử dụng mã giảm giá.");
            } else {
                $base['reason'] = $isEn
                    ? ("Add {$fmtShortfall} more to your order to use this voucher.")
                    : ("Cần mua thêm {$fmtShortfall} để sử dụng mã giảm giá.");
            }
            return $base;
        }

        // Tính số tiền giảm thực tế
        if ($voucher->discount_type === 'percent') {
            $discount = round($compareAmount * ((float) $voucher->discount_value / 100));
            if ($voucher->max_discount_amount !== null && (float) $voucher->max_discount_amount > 0) {
                $discount = min($discount, (float) $voucher->max_discount_amount);
            }
        } else {
            $discount = (float) $voucher->discount_value;
        }

        $discount = (int) round(min($discount, $compareAmount, $total));
        if ($discount <= 0) {
            $base['reason_code'] = 'zero_discount';
            $base['reason'] = $isEn ? 'Order total is too low to apply this voucher.' : 'Giá trị đơn hàng chưa đủ để áp dụng mã.';
            return $base;
        }

        $base['eligible'] = true;
        $base['discount_amount'] = $discount;
        $base['reason_code'] = 'ok';
        $base['reason'] = $isEn
            ? ('Eligible · Save ' . number_format($discount, 0, ',', '.') . $currency)
            : ('Đủ điều kiện · Giảm ngay ' . number_format($discount, 0, ',', '.') . $currency);

        return $base;
    }

    /**
     * Lấy danh sách mã giảm giá đề xuất cho trang Thanh toán (cả mã đủ điều kiện & chưa đủ điều kiện ở trạng thái deactive kèm mô tả).
     */
    public function getCheckoutSuggestions($cartContent, ?StoreCustomer $customer = null, $isEn = false)
    {
        if (!self::tablesReady()) {
            return [
                'vouchers'         => [],
                'zalo_welcome_cta' => null,
            ];
        }

        // Nếu chưa đăng nhập thành viên Thanh Hương: KHÔNG hiển thị bất kỳ danh sách/mã voucher nào,
        // chỉ trả thông tin mời đăng nhập nhận Voucher 100.000₫ (tuyệt đối không lộ mã code ra ngoài).
        if (!$customer) {
            $zaloWelcomeCta = null;
            $zw = Voucher::where('is_active', 1)
                ->where('trigger_type', 'zalo_welcome')
                ->orderBy('discount_value', 'desc')
                ->first();
            if ($zw && $zw->isCurrentlyValidTime() && !$zw->isExhausted()) {
                $zaloWelcomeCta = [
                    'discount_badge' => $zw->discountBadgeText($isEn),
                    'scope_text'     => $zw->scopeLabelsText($isEn),
                ];
            }
            return [
                'vouchers'         => [],
                'zalo_welcome_cta' => $zaloWelcomeCta,
            ];
        }

        // Đã là thành viên Thanh Hương: đảm bảo đã được cấp quà chào mừng 100K (idempotent)
        $this->grantZaloWelcomeVouchers($customer);

        $cartSummary = $this->summarizeCart($cartContent);
        $candidates = [];

        // 1. Mã trong ví thành viên (ưu tiên hiển thị trước)
        $wallet = UserVoucher::with('voucher')
            ->where('customer_id', $customer->id)
            ->where('status', 'available')
            ->orderBy('id', 'desc')
            ->get();

        foreach ($wallet as $uv) {
            if ($uv->voucher && $uv->voucher->is_active && $uv->voucher->isCurrentlyValidTime() && !$uv->voucher->isExhausted()) {
                $candidates[$uv->voucher->id] = $uv->voucher;
            }
        }

        // 2. Các mã ưu đãi thành viên đang hoạt động khác
        $publics = Voucher::where('is_active', 1)
            ->where('is_public', 1)
            ->orderBy('discount_value', 'desc')
            ->get();

        foreach ($publics as $pv) {
            if ($pv->isCurrentlyValidTime() && !$pv->isExhausted() && !isset($candidates[$pv->id])) {
                $candidates[$pv->id] = $pv;
            }
        }

        $zaloWelcomeCta = null;

        $evaluated = [];
        foreach ($candidates as $voucher) {
            $ev = $this->evaluateVoucher($voucher, $cartSummary, $customer, $isEn);
            // Bỏ qua các mã đã dùng hết lượt cá nhân trong gợi ý để danh sách gọn gàng
            if ($ev['reason_code'] === 'limit_reached') {
                continue;
            }
            $evaluated[] = $ev;
        }

        // Sắp xếp: Mã đủ điều kiện lên trước (giảm nhiều nhất trên cùng), mã chưa đủ điều kiện ở dưới
        usort($evaluated, function ($a, $b) {
            if ($a['eligible'] !== $b['eligible']) {
                return $a['eligible'] ? -1 : 1;
            }
            if ($a['is_wallet'] !== $b['is_wallet']) {
                return $a['is_wallet'] ? -1 : 1;
            }
            if ($b['discount_amount'] !== $a['discount_amount']) {
                return $b['discount_amount'] - $a['discount_amount'];
            }
            return ($b['discount_value'] > $a['discount_value']) ? 1 : -1;
        });

        return [
            'vouchers'         => $evaluated,
            'zalo_welcome_cta' => $zaloWelcomeCta,
        ];
    }

    /**
     * Kiểm tra mã nhập tay hoặc chọn từ đề xuất tại Checkout / đặt hàng.
     */
    public function validateCodeForCart($code, $cartContent, ?StoreCustomer $customer = null, $isEn = false, $phoneNumber = null)
    {
        $cleanCode = strtoupper(trim((string) $code));
        if ($cleanCode === '') {
            return [
                'ok'              => false,
                'message'         => $isEn ? 'Please enter a voucher code.' : 'Vui lòng nhập mã giảm giá.',
                'discount_amount' => 0,
                'voucher'         => null,
            ];
        }

        if (!self::tablesReady()) {
            return [
                'ok'              => false,
                'message'         => $isEn ? 'Voucher system is not ready.' : 'Hệ thống mã giảm giá chưa sẵn sàng.',
                'discount_amount' => 0,
                'voucher'         => null,
            ];
        }

        if (!$customer) {
            return [
                'ok'              => false,
                'message'         => $isEn
                    ? 'Vouchers are exclusive to Thanh Huong members. Please sign in via Zalo to unlock your 100K voucher!'
                    : 'Voucher ưu đãi chỉ dành riêng cho thành viên Thanh Hương. Vui lòng đăng nhập 1 chạm bằng Zalo để nhận và sử dụng!',
                'discount_amount' => 0,
                'voucher'         => null,
            ];
        }

        $voucher = Voucher::whereRaw('UPPER(code) = ?', [$cleanCode])->first();
        if (!$voucher) {
            return [
                'ok'              => false,
                'message'         => $isEn ? 'Invalid or non-existent voucher code.' : 'Mã giảm giá không tồn tại hoặc không chính xác.',
                'discount_amount' => 0,
                'voucher'         => null,
            ];
        }

        $cartSummary = $this->summarizeCart($cartContent);
        $eval = $this->evaluateVoucher($voucher, $cartSummary, $customer, $isEn, $phoneNumber);

        return [
            'ok'              => (bool) $eval['eligible'],
            'message'         => $eval['reason'],
            'discount_amount' => (int) $eval['discount_amount'],
            'voucher'         => $voucher,
            'evaluation'      => $eval,
        ];
    }

    /**
     * Ghi nhận đã sử dụng voucher sau khi tạo đơn hàng thành công (chạy bên trong DB transaction).
     */
    public function recordUsage(Voucher $voucher, $discountAmount, $orderSubtotal, $orderId, ?StoreCustomer $customer = null, $phoneNumber = null)
    {
        if (!self::tablesReady()) {
            return;
        }

        $userVoucherId = null;
        if ($customer) {
            $uv = UserVoucher::where('customer_id', $customer->id)
                ->where('voucher_id', $voucher->id)
                ->where('status', 'available')
                ->first();
            if ($uv) {
                $uv->status   = 'used';
                $uv->used_at  = now();
                $uv->order_id = $orderId;
                $uv->save();
                $userVoucherId = $uv->id;
            }
        }

        VoucherUsage::create([
            'voucher_id'      => $voucher->id,
            'user_voucher_id' => $userVoucherId,
            'customer_id'     => $customer ? $customer->id : null,
            'order_id'        => $orderId,
            'code'            => strtoupper(trim($voucher->code)),
            'discount_amount' => max(0, (float) $discountAmount),
            'order_subtotal'  => max(0, (float) $orderSubtotal),
            'phone_number'    => $phoneNumber ? StoreCustomer::normalizePhone((string) $phoneNumber) : null,
            'used_at'         => now(),
        ]);

        DB::table('vouchers')->where('id', $voucher->id)->increment('used_count', 1);
    }
}
