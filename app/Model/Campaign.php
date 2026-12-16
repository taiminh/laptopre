<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class Campaign extends Model
{
    protected $table = 'campaigns';

    protected $fillable = [
        'name',
        'slug',
        'type',
        'description',
        'banner_pc',
        'banner_mobile',
        'start_date',
        'end_date',
        'is_active',
        'policy_id',
    ];

    // Ép kiểu dữ liệu (Casts) để Laravel tự động xử lý ngày tháng và boolean
    protected $casts = [
        'start_date' => 'datetime',
        'end_date'   => 'datetime',
        'is_active'  => 'boolean',
    ];

    // Liên kết: 1 Chương trình có nhiều Sản phẩm (Items)
    public function items()
    {
        return $this->hasMany('App\Model\CampaignItem', 'campaign_id');
    }
}