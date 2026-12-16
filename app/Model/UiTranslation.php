<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class UiTranslation extends Model
{
    protected $table = 'ui_translations';

    protected $fillable = [
        'group',
        'key',
        'locale',
        'value',
        'is_ai_generated',
        'is_locked',
        'updated_by',
    ];

    protected $casts = [
        'is_ai_generated' => 'boolean',
        'is_locked'       => 'boolean',
    ];
}
