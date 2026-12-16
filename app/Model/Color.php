<?php

namespace App\Model;

use App\Services\LanguageService;
use App\Support\ColorTranslator;
use Illuminate\Database\Eloquent\Model;
use App\Traits\HasTranslations;

class Color extends Model
{
	use HasTranslations;

	protected $translationEntityType = 'color';
	protected $translatableFields = ['name'];
	protected $fillable = ['product_id', 'name', 'code', 'active'];
	public $timestamps = true;

	/**
	 * Không cần eager-load entity_translations cho bảng colors vì dịch tự động theo tên màu.
	 */
	public function scopeWithTranslation($query, $locale = null, array $columns = null)
	{
		return $query;
	}

	/**
	 * Tự động dịch tên màu theo từ điển nội bộ (0 truy vấn AI, trùng tên tự ra bản dịch chuẩn).
	 */
	public function tr($field, $locale = null)
	{
		$loc = $locale ?: (app()->getLocale() ?: LanguageService::defaultCode());
		if ($loc === LanguageService::defaultCode()) {
			return $this->getAttribute($field);
		}

		if ($field === 'name') {
			if ($this->relationLoaded('entityTranslations')) {
				$locked = $this->getRelation('entityTranslations')
					->first(function ($item) use ($loc) {
						return $item->locale === $loc && $item->field === 'name' && $item->is_locked;
					});
				if ($locked && $locked->value !== null && $locked->value !== '') {
					return $locked->value;
				}
			}

			return ColorTranslator::translate($this->getAttribute('name'), $loc);
		}

		return $this->getAttribute($field);
	}

	public function product()
	{
		return $this->belongsTo('App\Model\Product');
	}

	public function config()
	{
		return $this->hasMany('App\Model\Config')->orderBy('price_promotion');
	}

	public function active_config()
	{
		return $this->hasMany('App\Model\Config')->where('active', 1)->orderBy('price_promotion');
	}

	public function picture()
	{
		return $this->hasMany('App\Model\ColorPicture');
	}

	// public function config()
	// {
	// 	return $this->belongsToMany('App\Model\Config');
	// }
}
