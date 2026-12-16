<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class District extends Model
{
	protected $fillable = ['name', 'prefix', 'city_id'];

	public function city()
	{
		return $this->belongsTo('App\Model\City');
	}

	public function ward()
	{
		return $this->hasMany('App\Model\Ward');
	}
}
