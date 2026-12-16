<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;
use App\Traits\NormalizesAppleProse;

class ProductTranslation extends Model
{
    use NormalizesAppleProse;

    protected $table = 'product_translations';

    protected $fillable = [
        'product_id',
        'locale',
        'name',
        'slug',
        'header',
        'keyword',
        'description',
        'detail',
        'promo',
        'event',
        'p_title1',
        'p_description1',
        'p_title2',
        'p_description2',
        'p_title3',
        'p_description3',
        'p_title4',
        'p_description4',
        'config_public_1',
        'config_public_2',
        'config_public_3',
        'config_public_4',
        'config_public_5',
        'source_hash',
        'is_locked',
        'needs_review',
        'translated_at',
    ];

    protected $casts = [
        'is_locked'     => 'boolean',
        'needs_review'  => 'boolean',
        'translated_at' => 'datetime',
    ];

    public function product()
    {
        return $this->belongsTo('App\Model\Product', 'product_id');
    }
}
