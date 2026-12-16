<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class VoucherUsage extends Model
{
    protected $table = 'voucher_usages';

    protected $fillable = [
        'voucher_id',
        'user_voucher_id',
        'customer_id',
        'order_id',
        'code',
        'discount_amount',
        'order_subtotal',
        'phone_number',
        'used_at',
    ];

    protected $casts = [
        'discount_amount' => 'float',
        'order_subtotal'  => 'float',
        'used_at'         => 'datetime',
    ];

    public function voucher()
    {
        return $this->belongsTo(Voucher::class, 'voucher_id');
    }

    public function customer()
    {
        return $this->belongsTo(StoreCustomer::class, 'customer_id');
    }
}
