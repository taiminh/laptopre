<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class PromotionProduct extends Model
{
    protected $table = 'product_promotion';
    protected $fillable = ['promotion_id', 'product_id'];
    public $timestamps = true;

    public function product(){
    	return $this->belongsTo('App\Model\Product', 'product_id');
    }

    public function promotion(){
    	return $this->belongsTo('App\Model\Promotion', 'promotion_id');
    }
}
