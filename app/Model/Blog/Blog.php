<?php

namespace App\Model\Blog;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasTranslations;

class Blog extends Model
{
	use HasTranslations;

	protected $translationModel = \App\Model\BlogTranslation::class;
	protected $translationForeignKey = 'blog_id';
	protected $translatableFields = ['title', 'slug', 'header', 'description', 'detail'];
	public function category()
	{
		return $this->belongsTo('App\Model\Blog\CategoryBlog', 'category_id');
	}
}
