<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class UserVoucher extends Model
{
    protected $table = 'user_vouchers';

    protected $fillable = [
        'customer_id',
        'voucher_id',
        'code',
        'source',
        'status',
        'assigned_at',
        'expires_at',
        'used_at',
        'order_id',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'expires_at'  => 'datetime',
        'used_at'     => 'datetime',
    ];

    public function voucher()
    {
        return $this->belongsTo(Voucher::class, 'voucher_id');
    }

    public function customer()
    {
        return $this->belongsTo(StoreCustomer::class, 'customer_id');
    }

    public function order()
    {
        return $this->belongsTo(StoreOrder::class, 'order_id');
    }

    public function isUsable()
    {
        if ($this->status !== 'available') {
            return false;
        }
        if ($this->expires_at && now()->gt($this->expires_at)) {
            return false;
        }
        if (!$this->voucher || !$this->voucher->is_active || !$this->voucher->isCurrentlyValidTime() || $this->voucher->isExhausted()) {
            return false;
        }
        return true;
    }
}
