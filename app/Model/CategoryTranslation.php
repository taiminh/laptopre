<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;
use App\Traits\NormalizesAppleProse;

class CategoryTranslation extends Model
{
    use NormalizesAppleProse;

    protected $table = 'category_translations';

    protected $fillable = [
        'category_id',
        'locale',
        'name',
        'slug',
        'title_seo',
        'description_seo',
        'header_seo',
        'header_content',
        'content',
        'footer_content',
        'title_section_1',
        'list_laptop_html',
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

    public function category()
    {
        return $this->belongsTo('App\Model\Category', 'category_id');
    }
}
