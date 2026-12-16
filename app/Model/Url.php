<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class Url extends Model
{
    protected $table = 'urls';
    
    protected $fillable = [
        'link', 
        'active'
    ];
}