<?php

namespace App\Model;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class PromoBanner extends Model
{
    protected $table = 'promo_banners';

    protected $fillable = [
        'title',
        'alt_text',
        'alt_text_en',
        'badge_text',
        'badge_text_en',
        'image_desktop',
        'image_mobile',
        'image_en',
        'image_en_mobile',
        'link_url',
        'link_url_en',
        'slot_key',
        'target_scopes',
        'category_slugs',
        'priority',
        'sort_order',
        'layout_mode',
        'open_new_tab',
        'allow_close',
        'is_active',
        'starts_at',
        'ends_at',
        'created_by',
    ];

    protected $casts = [
        'priority'     => 'integer',
        'sort_order'   => 'integer',
        'open_new_tab' => 'boolean',
        'allow_close'  => 'boolean',
        'is_active'    => 'boolean',
        'starts_at'    => 'datetime',
        'ends_at'      => 'datetime',
    ];

    /**
     * Decode JSON target scopes safely.
     *
     * @return array
     */
    public function getScopesAttribute()
    {
        $raw = (string) ($this->attributes['target_scopes'] ?? '[]');
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map('trim', $decoded))));
    }

    /**
     * Parse optional comma/newline separated category slugs.
     *
     * @return array
     */
    public function getParsedSlugsAttribute()
    {
        $raw = trim((string) ($this->attributes['category_slugs'] ?? ''));
        if ($raw === '') {
            return [];
        }

        $parts = preg_split('/[\s,;]+/', $raw);
        $slugs = [];
        foreach ((array) $parts as $item) {
            $slug = strtolower(trim((string) $item, "/ \t\n\r\0\x0B"));
            if ($slug !== '') {
                $slugs[] = $slug;
            }
        }

        return array_values(array_unique($slugs));
    }

    /**
     * Normalize stored relative image path into browser src.
     *
     * @param  string|null  $path
     * @return string
     */
    public static function normalizeMediaUrl($path)
    {
        $p = str_replace('\\', '/', trim((string) $path));
        if ($p === '') {
            return '';
        }
        if (preg_match('#^https?://(?:www\.)?(?:laptopre\.vn|winshop\.vn)(/.*)?$#i', $p, $m)) {
            $p = !empty($m[1]) ? $m[1] : '/';
        }
        if (preg_match('#^(https?:)?//#i', $p) || strpos($p, 'data:') === 0) {
            return $p;
        }
        if (strpos($p, '/') === 0) {
            return $p;
        }
        if (strpos($p, 'upload/') === 0 || strpos($p, 'templates/') === 0 || strpos($p, 'storage/') === 0) {
            return '/' . $p;
        }

        return '/upload/' . ltrim($p, '/');
    }

    /**
     * Resolve localized desktop banner URL.
     *
     * @param  string|null  $locale
     * @return string
     */
    public function resolveDesktopImage($locale = null)
    {
        $loc = $locale ?: (function_exists('current_locale') ? current_locale() : app()->getLocale());
        if ($loc === 'en') {
            if (trim((string) $this->image_en) !== '') {
                return self::normalizeMediaUrl($this->image_en);
            }
            $desk = self::normalizeMediaUrl($this->image_desktop);
            if ($desk !== '' && preg_match('#^(/[^\?]+?)(\.[a-z0-9]{2,5})$#i', $desk, $m)) {
                $candidate = $m[1] . '-en' . $m[2];
                if (!preg_match('#-en\.[a-z0-9]{2,5}$#i', $desk) && is_file(public_path(ltrim($candidate, '/')))) {
                    return $candidate;
                }
            }
            return $desk;
        }

        return self::normalizeMediaUrl($this->image_desktop);
    }

    /**
     * Resolve localized mobile banner URL (nullable -> fallback to desktop on render).
     *
     * @param  string|null  $locale
     * @return string
     */
    public function resolveMobileImage($locale = null)
    {
        $loc = $locale ?: (function_exists('current_locale') ? current_locale() : app()->getLocale());
        if ($loc === 'en') {
            if (trim((string) $this->image_en_mobile) !== '') {
                return self::normalizeMediaUrl($this->image_en_mobile);
            }
            $deskEn = $this->resolveDesktopImage('en');
            $deskVi = self::normalizeMediaUrl($this->image_desktop);
            if ($deskEn !== '' && $deskEn !== $deskVi) {
                return $deskEn;
            }
            if (trim((string) $this->image_mobile) !== '') {
                return self::normalizeMediaUrl($this->image_mobile);
            }
        }

        return self::normalizeMediaUrl($this->image_mobile);
    }

    /**
     * Resolve localized destination link.
     *
     * @param  string|null  $locale
     * @return string
     */
    public function resolveLink($locale = null)
    {
        $loc = $locale ?: (function_exists('current_locale') ? current_locale() : app()->getLocale());
        $link = '';

        if ($loc === 'en' && trim((string) $this->link_url_en) !== '') {
            $link = trim((string) $this->link_url_en);
        } else {
            $link = trim((string) $this->link_url);
        }

        if ($link === '' || $link === '#') {
            return '';
        }

        if (strpos($link, 'javascript:') === 0) {
            return $link;
        }

        if (function_exists('locale_url')) {
            $resolved = (string) locale_url($link, $loc);
            // Luôn ưu tiên đường dẫn tương đối (/...) cho link nội bộ thay vì gắn cứng domain (laptopre.vn / winshop.vn / localhost)
            $parsed = @parse_url($resolved);
            if (is_array($parsed) && !empty($parsed['host'])) {
                $hostOnly = strtolower((string) $parsed['host']);
                $reqHost = '';
                try {
                    $reqHost = strtolower((string) request()->getHost());
                } catch (\Throwable $e) {
                }
                $knownHosts = ['laptopre.vn', 'www.laptopre.vn', 'winshop.vn', 'www.winshop.vn', 'localhost', '127.0.0.1'];
                if (
                    $hostOnly === $reqHost
                    || in_array($hostOnly, $knownHosts, true)
                    || (function_exists('is_same_site_host') && is_same_site_host($hostOnly))
                ) {
                    $relPath = !empty($parsed['path']) ? $parsed['path'] : '/';
                    if (strpos($relPath, '/') !== 0) {
                        $relPath = '/' . $relPath;
                    }
                    $queryStr = isset($parsed['query']) && $parsed['query'] !== '' ? '?' . $parsed['query'] : '';
                    $fragStr = isset($parsed['fragment']) && $parsed['fragment'] !== '' ? '#' . $parsed['fragment'] : '';
                    return $relPath . $queryStr . $fragStr;
                }
            }
            return $resolved;
        }

        return $link;
    }

    /**
     * Resolve localized alt attribute.
     *
     * @param  string|null  $locale
     * @return string
     */
    public function resolveAlt($locale = null)
    {
        $loc = $locale ?: (function_exists('current_locale') ? current_locale() : app()->getLocale());
        if ($loc === 'en' && trim((string) $this->alt_text_en) !== '') {
            return trim((string) $this->alt_text_en);
        }
        if (trim((string) $this->alt_text) !== '') {
            return trim((string) $this->alt_text);
        }

        return trim((string) $this->title) ?: 'Thanh Hương Technology';
    }

    /**
     * Resolve localized badge text.
     *
     * @param  string|null  $locale
     * @return string
     */
    public function resolveBadge($locale = null)
    {
        $loc = $locale ?: (function_exists('current_locale') ? current_locale() : app()->getLocale());
        if ($loc === 'en' && trim((string) $this->badge_text_en) !== '') {
            return trim((string) $this->badge_text_en);
        }

        return trim((string) $this->badge_text);
    }

    /**
     * Check whether schedule window allows display right now.
     *
     * @param  \Carbon\Carbon|null  $now
     * @return bool
     */
    public function isWithinSchedule($now = null)
    {
        $ts = $now ?: Carbon::now();
        if ($this->starts_at && $ts->lt($this->starts_at)) {
            return false;
        }
        if ($this->ends_at && $ts->gt($this->ends_at)) {
            return false;
        }

        return true;
    }
}
