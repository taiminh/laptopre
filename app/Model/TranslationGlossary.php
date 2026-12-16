<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class TranslationGlossary extends Model
{
    protected $table = 'translation_glossaries';

    protected $fillable = [
        'source_term',
        'locale',
        'target_term',
        'do_not_translate',
        'is_active',
    ];

    protected $casts = [
        'do_not_translate' => 'boolean',
        'is_active'        => 'boolean',
    ];
}
