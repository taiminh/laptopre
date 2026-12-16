<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;
use App\Traits\NormalizesAppleProse;

class EntityTranslation extends Model
{
    use NormalizesAppleProse;

    protected $table = 'entity_translations';

    protected $fillable = [
        'entity_type',
        'entity_id',
        'locale',
        'field',
        'value',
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
}
