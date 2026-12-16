<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class TranslationJob extends Model
{
    protected $table = 'translation_jobs';

    protected $fillable = [
        'entity_type',
        'entity_id',
        'locale',
        'tier',
        'priority',
        'source_hash',
        'status',
        'attempts',
        'max_attempts',
        'last_error',
        'tokens_used',
        'locked_at',
        'completed_at',
    ];

    protected $casts = [
        'tier'         => 'integer',
        'priority'     => 'integer',
        'attempts'     => 'integer',
        'max_attempts' => 'integer',
        'tokens_used'  => 'integer',
        'locked_at'    => 'datetime',
        'completed_at' => 'datetime',
    ];
}
