<?php

namespace App\Model;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class ProductPromoOverlay extends Model
{
    protected $table = 'product_promo_overlays';

    protected $fillable = [
        'name',
        'frame_image',
        'badge_image',
        'product_codes',
        'privilege_title',
        'privilege_title_en',
        'privilege_content',
        'privilege_content_en',
        'privilege_note',
        'privilege_note_en',
        'register_url',
        'detail_url',
        'priority',
        'is_active',
        'start_at',
        'end_at',
        'created_by',
    ];

    protected $casts = [
        'priority'  => 'integer',
        'is_active' => 'boolean',
        'start_at'  => 'datetime',
        'end_at'    => 'datetime',
    ];

    /**
     * Tách chuỗi mã sản phẩm thành mảng SKU in hoa, loại trùng.
     *
     * @param  string|null  $raw
     * @return array
     */
    public static function parseCodeList($raw)
    {
        $parts = preg_split('/[\r\n,;]+/', (string) $raw);
        $codes = [];
        foreach ($parts as $part) {
            $clean = strtoupper(trim((string) $part));
            if ($clean !== '') {
                $codes[$clean] = $clean;
            }
        }

        return array_values($codes);
    }

    /**
     * Chuẩn hóa đường dẫn ảnh tương đối (bắt đầu bằng /).
     *
     * @param  string|null  $path
     * @return string
     */
    public static function normalizeAssetPath($path)
    {
        $p = trim(str_replace('\\', '/', (string) $path));
        if ($p === '') {
            return '';
        }
        // Bỏ tên miền nội bộ nếu admin lỡ dán full URL laptopre.vn
        $p = preg_replace('#^https?://(www\.)?(laptopre\.vn|winshop\.vn)#i', '', $p);
        if (preg_match('#^https?://#i', $p)) {
            return $p;
        }
        if (strpos($p, '/') !== 0) {
            $p = '/' . ltrim($p, '/');
        }

        return $p;
    }

    /**
     * @return array
     */
    public function parsedCodes()
    {
        return self::parseCodeList($this->product_codes);
    }

    /**
     * @return string
     */
    public function normalizedFrameUrl()
    {
        return self::normalizeAssetPath($this->frame_image);
    }

    /**
     * @return string
     */
    public function normalizedBadgeUrl()
    {
        return self::normalizeAssetPath($this->badge_image);
    }

    /**
     * @return bool
     */
    public function hasPrivilegeBox()
    {
        return trim((string) $this->privilege_title) !== ''
            || trim((string) $this->privilege_content) !== '';
    }

    /**
     * @param  bool  $isEn
     * @return string
     */
    public function resolvedPrivilegeTitle($isEn = false)
    {
        if ($isEn && trim((string) $this->privilege_title_en) !== '') {
            return trim((string) $this->privilege_title_en);
        }

        return trim((string) $this->privilege_title);
    }

    /**
     * @param  bool  $isEn
     * @return array
     */
    public function resolvedPrivilegeLines($isEn = false)
    {
        $raw = ($isEn && trim((string) $this->privilege_content_en) !== '')
            ? (string) $this->privilege_content_en
            : (string) $this->privilege_content;

        $lines = preg_split('/\r\n|\r|\n/', $raw);
        $out = [];
        foreach ($lines as $line) {
            $line = trim((string) $line);
            if ($line !== '') {
                $out[] = $line;
            }
        }

        return $out;
    }

    /**
     * @param  bool  $isEn
     * @return string
     */
    public function resolvedPrivilegeNote($isEn = false)
    {
        if ($isEn && trim((string) $this->privilege_note_en) !== '') {
            return trim((string) $this->privilege_note_en);
        }

        return trim((string) $this->privilege_note);
    }

    /**
     * Nhận diện chương trình thuộc chủ đề Sale Giáng Sinh / Noel để áp dụng giao diện Đỏ - Vàng lễ hội đồng bộ Trang chủ.
     *
     * @return bool
     */
    public function isChristmasTheme()
    {
        $haystack = mb_strtolower(
            implode(' ', [
                (string) $this->name,
                (string) $this->privilege_title,
                (string) $this->frame_image,
                (string) $this->badge_image,
            ]),
            'UTF-8'
        );

        foreach (['giáng sinh', 'giang sinh', 'christmas', 'noel', '/xmas/'] as $kw) {
            if (mb_strpos($haystack, $kw, 0, 'UTF-8') !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return string
     */
    public function resolvedDetailUrl()
    {
        $url = trim((string) $this->detail_url);
        if ($url === '') {
            return '';
        }
        $url = preg_replace('#^https?://(www\.)?(laptopre\.vn|winshop\.vn)#i', '', $url);
        if (preg_match('#^https?://#i', $url)) {
            return $url;
        }
        if (strpos($url, '/') !== 0) {
            $url = '/' . ltrim($url, '/');
        }

        return function_exists('locale_url') ? locale_url($url) : $url;
    }

    /**
     * @param  Carbon|null  $now
     * @return bool
     */
    public function isCurrentlyRunning($now = null)
    {
        if (!$this->is_active) {
            return false;
        }
        $now = $now ?: Carbon::now('Asia/Ho_Chi_Minh');
        if ($this->start_at && $now->lt($this->start_at)) {
            return false;
        }
        if ($this->end_at && $now->gt($this->end_at)) {
            return false;
        }

        return true;
    }

    /**
     * @return array ['key' => string, 'label' => string, 'pill' => string]
     */
    public function statusMeta()
    {
        if (!$this->is_active) {
            return ['key' => 'inactive', 'label' => 'Đang tắt', 'pill' => 'is-gray'];
        }
        $now = Carbon::now('Asia/Ho_Chi_Minh');
        if ($this->start_at && $now->lt($this->start_at)) {
            return ['key' => 'scheduled', 'label' => 'Chưa bắt đầu', 'pill' => 'is-warn'];
        }
        if ($this->end_at && $now->gt($this->end_at)) {
            return ['key' => 'expired', 'label' => 'Đã hết hạn', 'pill' => 'is-danger'];
        }

        return ['key' => 'running', 'label' => 'Đang hiển thị', 'pill' => 'is-success'];
    }
}
