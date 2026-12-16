<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class Ward extends Model
{
	protected $fillable = ['name', 'prefix', 'city_id', 'district_id'];

	public function district()
	{
		return $this->belongsTo('App\Model\District');
	}
}
