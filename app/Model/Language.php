<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class Language extends Model
{
    protected $table = 'languages';

    protected $fillable = [
        'code',
        'name',
        'native_name',
        'hreflang',
        'flag_icon',
        'is_default',
        'is_active',
        'auto_translate',
        'sort_order',
    ];

    protected $casts = [
        'is_default'     => 'boolean',
        'is_active'      => 'boolean',
        'auto_translate' => 'boolean',
        'sort_order'     => 'integer',
    ];
}
