<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasTranslations;

class Config extends Model
{
	use HasTranslations;

	protected $translationModel = \App\Model\ConfigTranslation::class;
	protected $translationForeignKey = 'config_id';
	protected $translatableFields = ['name', 'slug', 'description', 'status_description', 'short_param', 'long_param', 'beauty_param', 'noibat_param', 'content'];
	protected $fillable = ['name', 'slug', 'price', 'price_promotion', 'price_online', 'gift_image', 'description', 'short_param', 'long_param', 'beauty_param', 'noibat_param', 'masanpham', 'google_sheet', 'content', 'code', 'inventory', 'sl_inventory', 'color_id', 'crawl_status', 'good_price'];
	public $timestamps = true;

	public function color()
	{
		return $this->belongsTo('App\Model\Color');
	}

	public function flashsale()
	{
		return $this->hasOne('App\Model\FlashSale');
	}

	public function order()
	{
		return $this->belongsToMany('App\Model\Order', 'config_orders');
	}

	public function campaignItems()
    {
        return $this->hasMany('App\Model\CampaignItem', 'config_id');
    }

	public function review()
	{
		return $this->hasMany('App\Model\Review');
	}

	/** Đánh giá thật, đã duyệt (không tính đánh giá tự sinh). */
	public function genuineReview()
	{
		return $this->hasMany('App\Model\Review')->where('active', 1)->where('is_auto', 0)->where('parent_id', 0);
	}

	protected static function boot()
	{
		parent::boot();

		static $normalizing = [];
		static::saved(function ($config) use (&$normalizing) {
			if (empty($config->id) || isset($normalizing[$config->id])) {
				return;
			}
			$normalizing[$config->id] = true;
			try {
				(new \App\Services\SeoFixService())->normalizeSavedConfig($config);
			} catch (\Throwable $e) {
				\Log::warning('Config slug auto-normalize failed: ' . $e->getMessage());
			} finally {
				unset($normalizing[$config->id]);
			}
		});
	}
}
