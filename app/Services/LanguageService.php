<?php

namespace App\Services;

use App\Model\Language;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class LanguageService
{
    public const CACHE_KEY_ALL = 'i18n:languages:all';
    public const CACHE_TTL = 86400; // 24 hours

    /**
     * Lấy toàn bộ ngôn ngữ từ Cache (an toàn kể cả khi bảng chưa tồn tại).
     */
    public static function all()
    {
        return Cache::remember(self::CACHE_KEY_ALL, self::CACHE_TTL, function () {
            try {
                if (!Schema::hasTable('languages')) {
                    return self::fallbackLanguages();
                }
                $rows = Language::orderBy('sort_order', 'asc')->orderBy('id', 'asc')->get();
                if ($rows->isEmpty()) {
                    return self::fallbackLanguages();
                }
                return $rows;
            } catch (\Throwable $e) {
                return self::fallbackLanguages();
            }
        });
    }

    public static function active()
    {
        return self::all()->filter(function ($lang) {
            return (bool) $lang->is_active;
        })->values();
    }

    public static function activeCodes()
    {
        return self::active()->pluck('code')->toArray();
    }

    public static function nonDefaultActiveCodes()
    {
        $default = self::defaultCode();
        return self::active()->pluck('code')->filter(function ($code) use ($default) {
            return $code !== $default;
        })->values()->toArray();
    }

    public static function defaultCode()
    {
        $default = self::all()->first(function ($lang) {
            return (bool) $lang->is_default;
        });

        return $default ? $default->code : 'vi';
    }

    public static function isSupported($code)
    {
        return in_array((string) $code, self::activeCodes(), true);
    }

    public static function clearCache()
    {
        Cache::forget(self::CACHE_KEY_ALL);
    }

    private static function fallbackLanguages()
    {
        return collect([
            (object) [
                'code'           => 'vi',
                'name'           => 'Vietnamese',
                'native_name'    => 'Tiếng Việt',
                'hreflang'       => 'vi-VN',
                'flag_icon'      => 'vn',
                'is_default'     => true,
                'is_active'      => true,
                'auto_translate' => false,
                'sort_order'     => 1,
            ],
            (object) [
                'code'           => 'en',
                'name'           => 'English',
                'native_name'    => 'English',
                'hreflang'       => 'en',
                'flag_icon'      => 'gb',
                'is_default'     => false,
                'is_active'      => true,
                'auto_translate' => true,
                'sort_order'     => 2,
            ],
        ]);
    }
}
