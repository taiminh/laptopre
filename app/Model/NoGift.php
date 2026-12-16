<?php

namespace App\Model;

use App\Traits\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class NoGift extends Model
{
    use HasTranslations;

    protected $table = 'no_gifts';
    protected $translationEntityType = 'no_gift';
    protected $translatableFields = ['title', 'description'];
    protected $fillable = ['title', 'description', 'type', 'price', 'coupou'];
}
