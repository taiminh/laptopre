<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;
use App\Traits\NormalizesAppleProse;

class BlogTranslation extends Model
{
    use NormalizesAppleProse;

    protected $table = 'blog_translations';

    protected $fillable = [
        'blog_id',
        'locale',
        'title',
        'slug',
        'header',
        'description',
        'detail',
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

    public function blog()
    {
        return $this->belongsTo('App\Model\Blog\Blog', 'blog_id');
    }
}
