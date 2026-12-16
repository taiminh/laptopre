<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasTranslations;

class Parameter extends Model
{
	use HasTranslations;

	protected $translationEntityType = 'parameter';
	protected $translatableFields = ['name', 'value'];
	protected $fillable = ['name', 'value', 'type', 'icon', 'parent_id', 'more', 'display', 'position'];
	public $timestamps = true;

	public function child()
	{
		return $this->hasMany('App\Model\Parameter', 'parent_id')->orderBy('position', 'asc');
	}

	public function parent()
	{
		return $this->belongsTo('App\Model\Parameter', 'parent_id');
	}

	public function product()
	{
		return $this->belongsToMany('App\Model\Product');
	}

	public function category()
	{
		return $this->belongsToMany('App\Model\Category');
	}
}
