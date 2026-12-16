<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class CategoryPolicy extends Model
{
	protected $table = 'category_policies';
	protected $fillable = ['name', 'slug', 'icon', 'position', 'link'];
	public $timestamps = true;

	public function policy()
	{
		return $this->hasMany('App\Model\Policy', 'category_id');
	}
	public function policies()
	{
		return $this->hasMany('App\Model\Policy', 'category_id')->where('type', 'active')->where('parent_id', 0)->orderBy('position', 'asc');
	}
}
