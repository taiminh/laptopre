<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class ConfigOrder extends Model
{
	protected $fillable = ['order_id', 'config_id', 'qty', 'promotion_id'];
	public $timestamps = true;

    public function config(){
    	return $this->belongsTo('App\Model\Config', 'config_id');
    }

    public function order(){
    	return $this->belongsTo('App\Model\Order', 'order_id');
    }
    
    public function promotion(){
        return $this->belongsTo('App\Model\Promotion', 'promotion_id');
    }
}
