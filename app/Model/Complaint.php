<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class Complaint extends Model
{
    protected $table = 'complaints';

    protected $fillable = [
        'topic',
        'title',
        'content',
        'fullname',
        'email',
        'phone',
        'status'
    ];
}