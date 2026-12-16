<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class PolicyProduct extends Model
{
	protected $table = 'policy_product';

	protected $fillable = ['id', 'policy_id', 'product_id', 'type'];
	public $timestamps = true;
}
