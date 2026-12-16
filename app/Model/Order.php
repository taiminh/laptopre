<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
	protected $fillable = ['gender', 'name', 'phone_number', 'note', 'city_id', 'district_id', 'ward_id', 'country', 'city', 'district', 'zipcode', 'address', 'branch_market_id', 'config_id', 'email', 'type', 'month', 'promotion_id', 'payment'];

	public function city()
	{
		return $this->belongsTo('App\Model\City');
	}

	public function config()
	{
		return $this->belongsToMany('App\Model\Config', 'config_orders')->withPivot(['promotion_id', 'updated_at']);
	}
}
