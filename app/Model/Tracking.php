<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class Tracking extends Model
{
	protected $fillable = ['tracking_date', 'visitors_count', 'clicked_visitors_count', 'fb_clicks', 'zalo_clicks', 'chat_clicks'];
	public $timestamps = true;
}
