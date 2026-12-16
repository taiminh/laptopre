<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class CrawlNewLaptop extends Model
{
    protected $table = 'crawl_new_laptops';

    protected $fillable = [
        'domain',
        'link',
        'link_hash',
        'slug',
        'brand',
        'detected_sku',
        'name',
        'price',
        'in_stock',
        'image',
        'specs_summary',
        'note',
        'lastmod',
        'status',
        'matched_config_id',
        'matched_masanpham',
        'crawled_at',
        'promoted_at',
    ];

    protected $casts = [
        'price' => 'integer',
    ];

    public function matchedConfig()
    {
        return $this->belongsTo('App\Model\Config', 'matched_config_id');
    }
}
