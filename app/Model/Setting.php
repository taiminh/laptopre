<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'value_mobile', 'value_en'];

    public function child()
    {
        return $this->hasMany('App\Model\Setting', 'parent_id')->orderBy('id');
    }

    /**
     * Tự động trả về ảnh / link Tiếng Anh (value_en) ngoài giao diện khi đang ở locale EN.
     * - Không áp dụng trong trang Admin (/admin/*) để Admin luôn quản lý độc lập VI & EN.
     * - Không áp dụng cho các key logo (logo giữ nguyên 1 bản dùng chung).
     * - Nếu chưa upload bản EN thì tự động fallback về bản VI.
     */
    public function getValueAttribute($val)
    {
        if (!app()->runningInConsole() && !request()->is('admin*') && app()->getLocale() === 'en') {
            $keyLower = strtolower((string) ($this->attributes['key'] ?? ''));
            if (strpos($keyLower, 'logo') === false) {
                $enVal = trim((string) ($this->attributes['value_en'] ?? ''));
                if ($enVal !== '') {
                    return $enVal;
                }
            }
        }

        return $val;
    }

    public function rawViValue()
    {
        return $this->attributes['value'] ?? null;
    }

    public function rawEnValue()
    {
        return $this->attributes['value_en'] ?? null;
    }

    public function rawMobileValue()
    {
        return $this->attributes['value_mobile'] ?? null;
    }

    /**
     * Trả về ảnh Mobile nếu đã upload, ngược lại tự fallback về ảnh Desktop.
     */
    public function mobileOrDesktopValue()
    {
        $mob = trim((string) ($this->attributes['value_mobile'] ?? ''));
        if ($mob !== '') {
            return $mob;
        }
        return $this->value;
    }
}
