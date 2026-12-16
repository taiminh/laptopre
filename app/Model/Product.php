<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasTranslations;

class Product extends Model
{
	use HasTranslations;

	protected $translationModel = \App\Model\ProductTranslation::class;
	protected $translationForeignKey = 'product_id';
	protected $translatableFields = ['name', 'slug', 'header', 'keyword', 'description', 'detail', 'promo', 'event', 'config_public_1', 'config_public_2', 'config_public_3', 'config_public_4', 'config_public_5'];
	// protected $primaryKey = null;
	// public $incrementing = false;
	// public $timestamps = false;

	protected $fillable = ['name', 'slug', 'header', 'keyword', 'description', 'detail', 'promo', 'event', 'point_review', 'count_review', 'min_price', 'max_price', 'telephone_id', 'sku', 'masanpham', 'type', 'picture', 'param', 'category_id', 'active', 'status', 'condition', 'is_positioned', 'flash_sale', 'position'];
	public $timestamps = true;

	public function category()
	{
		return $this->belongsToMany('App\Model\Category');
	}

	public function color()
	{
		return $this->hasMany('App\Model\Color');
	}

	public function promotion()
	{
		return $this->belongsToMany('App\Model\Promotion');
	}

	public function gift()
	{
		return $this->belongsToMany('App\Model\Gift');
	}

	public function gifts()
	{
		return $this->hasMany('App\Model\Gift');
	}

	public function parameter()
	{
		return $this->belongsToMany('App\Model\Parameter');
	}

	public function review()
	{
		return $this->hasMany('App\Model\Review');
	}

	/** Đánh giá thật, đã duyệt (không tính đánh giá tự sinh). */
	public function genuineReview()
	{
		return $this->hasMany('App\Model\Review')->where('active', 1)->where('is_auto', 0)->where('parent_id', 0);
	}
	public function product()
	{
		return $this->belongsToMany('App\Model\Product', 'product_products', 'product_id', 'products_id');
	}

	public function products()
	{
		return $this->belongsToMany('App\Model\Product', 'product_products', 'products_id', 'product_id')->withPivot('discount');;
	}

	public function policies()
	{
		return $this->belongsToMany('App\Model\Policy')->wherePivot('type', 1);
	}

	public function policy()
	{
		return $this->belongsToMany('App\Model\Policy')->wherePivot('type', 0);
	}

	public function telephone()
	{
		return $this->belongsTo('App\Model\Telephone', 'telephone_id');
	}
	
	public function flashsale(){
	    return $this->hasMany('App\Model\FlashSale');
	}
}
