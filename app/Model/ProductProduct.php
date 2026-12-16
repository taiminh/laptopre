<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class ProductProduct extends Model
{
    protected $table = 'product_products';
    protected $fillable = ['product_id', 'products_id'];
    public $timestamps = true;

    public function product(){
    	return $this->belongsTo('App\Model\Product', 'product_id');
    }
    public function products(){
    	return $this->belongsTo('App\Model\Product', 'products_id');
    }
}
