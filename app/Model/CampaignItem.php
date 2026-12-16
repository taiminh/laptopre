<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class CampaignItem extends Model
{
    protected $table = 'campaign_items';

    protected $fillable = [
        'campaign_id',
        'config_id',
        'promotion_price',
        'is_active',
        'is_hot',
        'position'
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function campaign()
    {
        return $this->belongsTo('App\Model\Campaign', 'campaign_id');
    }

    public function config()
    {
        return $this->belongsTo('App\Model\Config', 'config_id');
    }
}