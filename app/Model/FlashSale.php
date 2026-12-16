<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class FlashSale extends Model
{
    public function product(){
        return $this->belongsTo('App\Model\Product');
    }
    public function config(){
        return $this->belongsTo('App\Model\Config');
    }
}
