<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class ZaloToken extends Model
{
    protected $table = 'zalo_tokens';

    protected $fillable = [
        'token_key',
        'access_token',
        'refresh_token',
        'expires_at',
        'refresh_expires_at',
        'last_refreshed_at',
        'last_error',
    ];

    protected $hidden = [
        'access_token',
        'refresh_token',
    ];

    protected $casts = [
        'expires_at'         => 'datetime',
        'refresh_expires_at' => 'datetime',
        'last_refreshed_at'  => 'datetime',
    ];
}
