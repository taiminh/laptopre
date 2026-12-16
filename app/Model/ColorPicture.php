<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class ColorPicture extends Model
{
	protected $table = 'color_pictures';
	protected $fillable = ['url', 'position', 'description', 'color_id'];
	public $timestamps = true;

	public function color()
	{
		return $this->belongsTo('App\Model\Color', 'color_id');
	}
}
