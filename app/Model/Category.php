<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasTranslations;

class Category extends Model
{
	use HasTranslations;

	protected $translationModel = \App\Model\CategoryTranslation::class;
	protected $translationForeignKey = 'category_id';
	protected $translatableFields = ['name', 'slug', 'title_seo', 'description_seo', 'header_seo', 'header_content', 'content', 'footer_content', 'title_section_1', 'list_laptop_html'];
	protected $fillable = ['name', 'title_seo', 'description_seo', 'header_seo', 'slug', 'type', 'header_content', 'content', 'header_active', 'footer_content', 'footer_active', 'icon', 'image', 'image_cate', 'image_logo', 'image_ads', 'is_hot', 'parent_id', 'ordinarily', 'active'];
	public $timestamps = true;

	public function product()
	{
		return $this->belongsToMany('App\Model\Product');
	}

	public function child()
	{
		return $this->hasMany('App\Model\Category', 'parent_id');
	}

	public function parent()
	{
		return $this->belongsTo('App\Model\Category', 'parent_id');
	}

	public function parameter()
	{
		return $this->belongsToMany('App\Model\Parameter')->withPivot('section');
	}
	
	public function picture(){
	    return $this->hasMany('App\Model\CategoryPicture')->orderBy('position', 'asc')->orderBy('id', 'desc');
	}
}
