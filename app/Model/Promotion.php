<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasTranslations;

class Promotion extends Model
{
    use HasTranslations;

    protected $translationEntityType = 'promotion';
    protected $translatableFields = ['name', 'description', 'text_active'];
    protected $fillable = ['name', 'icon', 'description', 'price', 'link', 'upsale'];
    public $timestamps = true;

    public function product(){
    	return $this->belongsToMany('App\Model\Product');
    }
    
    public function configorder(){
        return $this->hasMany('App\Model\ConfigOrder');
    }
}
