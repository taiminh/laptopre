<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class CategoryProduct extends Model
{
	protected $table = 'category_product';
    protected $fillable = ['product_id', 'category_id'];
    public $timestamps = true;

    public function product(){
    	return $this->belongsTo('App\Model\Product');
    }

    public function category(){
    	return $this->belongsTo('App\Model\Category');
    }
}
