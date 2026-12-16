<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class Telephone extends Model
{
	protected $fillable = ['phone', 'name', 'zalo', 'facebook'];
	public $timestamps = true;
	
	public function product(){
	    return $this->hasMany('App\Model\Product');
	}
}
