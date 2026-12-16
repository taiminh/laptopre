<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class CategoryParameter extends Model
{
	protected $table = 'category_parameter';
	protected $fillable = ['parameter_id', 'category_id', 'section'];
	public $timestamps = true;

	public function category()
	{
		return $this->belongsTo('App\Model\Category', 'category_id');
	}

	public function parameter()
	{
		return $this->belongsTo('App\Model\Parameter', 'parameter_id');
	}
}
