<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class City extends Model
{
	protected $fillable = ['name', 'code'];
	public function district()
	{
		return $this->hasMany('App\Model\District');
	}
}
