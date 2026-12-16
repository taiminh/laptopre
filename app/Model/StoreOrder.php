<?php
namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class StoreOrder extends Model
{
    protected $table = 'store_orders';

    protected $fillable = [
        'customer_id', 'total_amount', 'discount_amount', 'final_amount', 'coupon_code', 
        'payment_method', 'payment_bill', 'invoice_tax_code', 'invoice_company', 'invoice_address', 
        'installment_provider_id', 'installment_provider_name', 'installment_term', 
        'installment_prepay', 'delivery_type', 'shipping_address', 'pickup_store_name', 
        'note', 'status'
    ];

    protected $casts = [
        'shipping_address' => 'array', 
    ];

    public function items()
    {
        return $this->hasMany('App\Model\StoreOrderItem', 'order_id');
    }

    public function customer()
    {
        return $this->belongsTo('App\Model\StoreCustomer', 'customer_id');
    }

    /**
     * Check whether the customer can self-cancel this order (new/confirmed within 24 hours of placement).
     */
    public function canBeCanceledByCustomer()
    {
        if (!in_array((int) $this->status, [0, 1], true)) {
            return false;
        }
        if (!$this->created_at) {
            return false;
        }
        return $this->created_at->gt(\Carbon\Carbon::now()->subHours(24));
    }

    /**
     * Deadline timestamp (24 hours after placement) for customer self-cancellation.
     */
    public function cancelDeadlineAt()
    {
        return $this->created_at ? $this->created_at->copy()->addHours(24) : null;
    }

    /**
     * Bilingual status metadata aligned with Admin\OrderController::ORDER_STATUSES (0..4).
     */
    public function statusMeta($locale = null)
    {
        $loc = $locale ?: (function_exists('current_locale') ? current_locale() : app()->getLocale());
        $isEn = ($loc === 'en');
        $status = (int) $this->status;

        $map = [
            0 => [
                'code'        => 0,
                'key'         => 'new',
                'label'       => $isEn ? 'Order Placed' : 'Mới đặt',
                'step'        => 1,
                'badge_class' => 'new',
                'tag_class'   => 'th-tag--new',
                'icon'        => 'fa-clock',
            ],
            1 => [
                'code'        => 1,
                'key'         => 'confirmed',
                'label'       => $isEn ? 'Confirmed' : 'Đã xác nhận',
                'step'        => 2,
                'badge_class' => 'confirmed',
                'tag_class'   => 'th-tag--processing',
                'icon'        => 'fa-check-circle',
            ],
            2 => [
                'code'        => 2,
                'key'         => 'shipping',
                'label'       => $isEn ? 'Out for Delivery' : 'Đang giao hàng',
                'step'        => 3,
                'badge_class' => 'processing',
                'tag_class'   => 'th-tag--processing',
                'icon'        => 'fa-shipping-fast',
            ],
            3 => [
                'code'        => 3,
                'key'         => 'completed',
                'label'       => $isEn ? 'Completed' : 'Hoàn thành',
                'step'        => 4,
                'badge_class' => 'completed',
                'tag_class'   => 'th-tag--done',
                'icon'        => 'fa-check-double',
            ],
            4 => [
                'code'        => 4,
                'key'         => 'canceled',
                'label'       => $isEn ? 'Canceled' : 'Đã hủy',
                'step'        => -1,
                'badge_class' => 'canceled',
                'tag_class'   => 'th-tag--cancel',
                'icon'        => 'fa-times-circle',
            ],
        ];

        return $map[$status] ?? $map[4];
    }

    /**
     * Localized delivery method label.
     */
    public function deliveryLabel($locale = null)
    {
        $loc = $locale ?: (function_exists('current_locale') ? current_locale() : app()->getLocale());
        $isEn = ($loc === 'en');

        if ($this->delivery_type === 'giao-hang') {
            return $isEn ? 'Home Delivery' : 'Giao hàng tận nơi';
        }
        return $isEn ? 'Store Pickup' : 'Nhận tại cửa hàng';
    }

    /**
     * Localized payment method label (maps saved Vietnamese DB labels cleanly when viewing in EN).
     */
    public function paymentLabel($locale = null)
    {
        $loc = $locale ?: (function_exists('current_locale') ? current_locale() : app()->getLocale());
        $raw = (string) $this->payment_method;
        if ($loc !== 'en' || $raw === '') {
            return $raw !== '' ? $raw : 'Thanh toán khi nhận hàng (COD)';
        }

        $lower = mb_strtolower($raw, 'UTF-8');
        if (strpos($lower, 'cod') !== false || strpos($lower, 'khi nhận hàng') !== false || strpos($lower, 'khi giao hàng') !== false) {
            return 'Cash on Delivery (COD)';
        }
        if (strpos($lower, 'chuyển khoản') !== false) {
            return 'Bank Transfer';
        }
        if (strpos($lower, 'trả góp') !== false) {
            return 'Installment Payment';
        }
        if (strpos($lower, 'tại cửa hàng') !== false) {
            return 'Pay at Store';
        }
        return $raw;
    }

    /**
     * Resolve human-readable delivery or pickup address string.
     */
    public function resolvedShippingAddress($locale = null)
    {
        static $cityCache = [];
        static $districtCache = [];

        $loc = $locale ?: (function_exists('current_locale') ? current_locale() : app()->getLocale());
        $isEn = ($loc === 'en');

        if ($this->delivery_type !== 'giao-hang') {
            return $this->pickup_store_name ?: ($isEn ? 'Store Pickup — Thanh Huong Showroom' : 'Nhận trực tiếp tại showroom Thanh Hương');
        }

        if (!is_array($this->shipping_address)) {
            return $isEn ? 'Not provided' : 'Đang cập nhật';
        }

        $parts = [];
        $addr = trim((string) ($this->shipping_address['address'] ?? ''));
        if ($addr !== '') {
            $parts[] = $addr;
        }

        $districtId = (int) ($this->shipping_address['district_id'] ?? 0);
        if ($districtId > 0) {
            if (!array_key_exists($districtId, $districtCache)) {
                $d = District::find($districtId);
                $districtCache[$districtId] = $d ? trim(($d->prefix ? $d->prefix . ' ' : '') . $d->name) : '';
            }
            if ($districtCache[$districtId] !== '') {
                $parts[] = $districtCache[$districtId];
            }
        }

        $cityId = (int) ($this->shipping_address['city_id'] ?? 0);
        if ($cityId > 0) {
            if (!array_key_exists($cityId, $cityCache)) {
                $c = City::find($cityId);
                $cityCache[$cityId] = $c ? trim((string) $c->name) : '';
            }
            if ($cityCache[$cityId] !== '') {
                $parts[] = $cityCache[$cityId];
            }
        }

        if (empty($parts)) {
            return $isEn ? 'Address on file' : 'Theo địa chỉ đặt hàng';
        }
        return implode(', ', $parts);
    }
}