<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasTranslations;

class BranchMarket extends Model
{
	use HasTranslations;

	protected $translationEntityType = 'branch_market';
	protected $translatableFields = ['name', 'address', 'content', 'activity'];
	protected $fillable = ['name', 'icon', 'image', 'content', 'map', 'address', 'activity', 'telesale'];
}
