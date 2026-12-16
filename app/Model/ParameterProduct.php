<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class ParameterProduct extends Model
{
    protected $table = 'parameter_product';
    protected $fillable = ['parameter_id', 'product_id'];
    public $timestamps = true;

    public function product(){
    	return $this->belongsTo('App\Model\Product', 'product_id');
    }

    public function parameter(){
    	return $this->belongsTo('App\Model\Parameter', 'parameter_id');
    }
}
