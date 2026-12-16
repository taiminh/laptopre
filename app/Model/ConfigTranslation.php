<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;
use App\Traits\NormalizesAppleProse;

class ConfigTranslation extends Model
{
    use NormalizesAppleProse;

    protected $table = 'config_translations';

    protected $fillable = [
        'config_id',
        'locale',
        'name',
        'slug',
        'description',
        'status_description',
        'short_param',
        'long_param',
        'beauty_param',
        'noibat_param',
        'content',
        'source_hash',
        'heavy_source_hash',
        'is_locked',
        'needs_review',
        'translated_at',
    ];

    protected $casts = [
        'is_locked'     => 'boolean',
        'needs_review'  => 'boolean',
        'translated_at' => 'datetime',
    ];

    public function config()
    {
        return $this->belongsTo('App\Model\Config', 'config_id');
    }
}
