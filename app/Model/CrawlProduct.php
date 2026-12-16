<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class CrawlProduct extends Model
{
    protected $table = 'crawl_products';

    protected $fillable = [
        'config_id',
        'masanpham',
        'name',
        'old_price',
        'price',
        'link',
        'domain',
        'note',
        'crawl_status'
    ];
}