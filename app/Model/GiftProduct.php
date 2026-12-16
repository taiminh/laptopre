<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class GiftProduct extends Model
{
    protected $table = 'gift_product';
    protected $fillable = ['gift_id', 'product_id'];
    public $timestamps = true;

    public function product(){
    	return $this->belongsTo('App\Model\Product', 'product_id');
    }

    public function gift(){
    	return $this->belongsTo('App\Model\Gift', 'gift_id');
    }
}
