<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasTranslations;

class Policy extends Model
{
	use HasTranslations;

	protected $translationEntityType = 'policy';
	protected $translatableFields = ['question', 'slug', 'summary', 'answer'];
	protected $fillable = ['question', 'answer', 'slug', 'icon', 'image_mobile', 'mobile_images_map', 'type', 'summary', 'font_awesome', 'home', 'logo', 'category_id', 'parent_id'];
	protected $casts = [
		'mobile_images_map' => 'array',
	];
	public $timestamps = true;

	public function getMobileImagesMapArray()
	{
		$raw = $this->mobile_images_map;
		if (is_array($raw)) {
			return $raw;
		}
		if (is_string($raw) && trim($raw) !== '') {
			$decoded = json_decode($raw, true);
			return is_array($decoded) ? $decoded : [];
		}
		return [];
	}

	public function products()
	{
		return $this->belongsToMany('App\Model\Product');
	}

	public function category()
	{
		return $this->belongsTo('App\Model\CategoryPolicy', 'category_id');
	}

	public function child()
	{
		return $this->hasMany('App\Model\Policy', 'parent_id')->where('type', 'active')->orderBy('position', 'asc');
	}
}
