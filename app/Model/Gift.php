<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasTranslations;

class Gift extends Model
{
	use HasTranslations;

	protected $translationEntityType = 'gift';
	protected $translatableFields = ['name', 'description'];
	protected $fillable = ['name', 'icon', 'description', 'link', 'product_id', 'price'];
	public $timestamps = true;

	// Many to many
	public function product()
	{
		return $this->belongsToMany('App\Model\Product');
	}

	// One to one
	public function products()
	{
		return $this->belongsTo('App\Model\Product', 'product_id');
	}
}
