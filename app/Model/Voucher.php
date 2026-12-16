<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    protected $table = 'vouchers';

    protected $fillable = [
        'code',
        'name',
        'description',
        'discount_type',
        'discount_value',
        'max_discount_amount',
        'min_order_amount',
        'apply_scope',
        'applicable_types',
        'trigger_type',
        'is_public',
        'require_login',
        'usage_limit',
        'used_count',
        'per_user_limit',
        'starts_at',
        'expires_at',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'discount_value'      => 'float',
        'max_discount_amount' => 'float',
        'min_order_amount'    => 'float',
        'applicable_types'    => 'array',
        'is_public'           => 'boolean',
        'require_login'       => 'boolean',
        'is_active'           => 'boolean',
        'usage_limit'         => 'integer',
        'used_count'          => 'integer',
        'per_user_limit'      => 'integer',
        'starts_at'           => 'datetime',
        'expires_at'          => 'datetime',
    ];

    public static function productTypeLabels($isEn = false)
    {
        if ($isEn) {
            return [
                'laptop'             => 'Laptops',
                'may-ban'            => 'Desktop PCs',
                'man-hinh-may-tinh'  => 'Monitors',
                'phu-kien'           => 'Accessories',
                'linh-kien-pc'       => 'PC Components',
                'linh-kien-laptop'   => 'Laptop Parts',
                'thiet-bi-van-phong' => 'Office & Printers',
                'thiet-bi-mang'      => 'Networking',
                'may-tinh-bang'      => 'Tablets',
                'phan-mem'           => 'Software',
                'dien-thoai'         => 'Phones',
            ];
        }

        return [
            'laptop'             => 'Laptop',
            'may-ban'            => 'PC - Máy bàn',
            'man-hinh-may-tinh'  => 'Màn hình máy tính',
            'phu-kien'           => 'Phụ kiện',
            'linh-kien-pc'       => 'Linh kiện PC',
            'linh-kien-laptop'   => 'Linh kiện Laptop',
            'thiet-bi-van-phong' => 'Thiết bị văn phòng & Máy in',
            'thiet-bi-mang'      => 'Thiết bị mạng',
            'may-tinh-bang'      => 'Máy tính bảng',
            'phan-mem'           => 'Phần mềm',
            'dien-thoai'         => 'Điện thoại',
        ];
    }

    public static function triggerTypeLabels()
    {
        return [
            'manual'       => 'Nhập mã / Lưu công khai',
            'zalo_welcome' => 'Tự động tặng khi đăng nhập Zalo',
            'campaign'     => 'Chiến dịch / Cấp phát riêng',
        ];
    }

    public function userVouchers()
    {
        return $this->hasMany(UserVoucher::class, 'voucher_id');
    }

    public function usages()
    {
        return $this->hasMany(VoucherUsage::class, 'voucher_id');
    }

    public function scopeLabelsText($isEn = false)
    {
        if ($this->apply_scope === 'all' || empty($this->applicable_types)) {
            return $isEn ? 'All categories' : 'Tất cả ngành hàng';
        }
        $map = self::productTypeLabels($isEn);
        $names = [];
        foreach ((array) $this->applicable_types as $t) {
            $names[] = isset($map[$t]) ? $map[$t] : $t;
        }
        return implode(', ', $names);
    }

    public function discountBadgeText($isEn = false)
    {
        if ($this->discount_type === 'percent') {
            $val = rtrim(rtrim(number_format((float) $this->discount_value, 1, '.', ''), '0'), '.');
            return ($isEn ? 'OFF ' : 'Giảm ') . $val . '%';
        }
        $amt = (int) round((float) $this->discount_value);
        if ($amt >= 1000 && $amt % 1000 === 0) {
            $k = (int) ($amt / 1000);
            if ($k >= 1000 && $k % 1000 === 0) {
                return ($isEn ? 'OFF ' : 'Giảm ') . ($k / 1000) . ($isEn ? 'M' : ' Triệu');
            }
            return ($isEn ? 'OFF ' : 'Giảm ') . $k . 'K';
        }
        return ($isEn ? 'OFF ' : 'Giảm ') . number_format($amt, 0, ',', '.') . '₫';
    }

    public function isCurrentlyValidTime()
    {
        $now = now();
        if ($this->starts_at && $now->lt($this->starts_at)) {
            return false;
        }
        if ($this->expires_at && $now->gt($this->expires_at)) {
            return false;
        }
        return true;
    }

    public function isExhausted()
    {
        return $this->usage_limit !== null && $this->usage_limit > 0 && $this->used_count >= $this->usage_limit;
    }
}
