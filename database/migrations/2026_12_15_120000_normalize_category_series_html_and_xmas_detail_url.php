<?php

use App\Support\HomeDealsStore;
use App\Support\ProductOverlayResolver;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class NormalizeCategorySeriesHtmlAndXmasDetailUrl extends Migration
{
    public function up()
    {
        // 1. Chuẩn hóa đồng bộ HTML các dòng máy (list_laptop_html) trên toàn bộ bảng categories & category_translations
        if (Schema::hasTable('categories') && Schema::hasColumn('categories', 'list_laptop_html')) {
            $rows = DB::table('categories')
                ->whereNotNull('list_laptop_html')
                ->where('list_laptop_html', '!=', '')
                ->select('id', 'slug', 'type', 'list_laptop_html')
                ->get();

            foreach ($rows as $row) {
                $clean = $this->normalizeSeriesHtml((string) $row->list_laptop_html, (string) $row->slug);
                if ($clean !== (string) $row->list_laptop_html) {
                    DB::table('categories')
                        ->where('id', $row->id)
                        ->update(['list_laptop_html' => $clean !== '' ? $clean : null]);
                }
            }
        }

        if (Schema::hasTable('category_translations') && Schema::hasColumn('category_translations', 'list_laptop_html')) {
            $catSlugs = Schema::hasTable('categories')
                ? DB::table('categories')->pluck('slug', 'id')->toArray()
                : [];

            $trRows = DB::table('category_translations')
                ->whereNotNull('list_laptop_html')
                ->where('list_laptop_html', '!=', '')
                ->select('id', 'category_id', 'locale', 'list_laptop_html')
                ->get();

            foreach ($trRows as $tr) {
                $slug = isset($catSlugs[$tr->category_id]) ? (string) $catSlugs[$tr->category_id] : '';
                $clean = $this->normalizeSeriesHtml((string) $tr->list_laptop_html, $slug);
                if ($clean !== (string) $tr->list_laptop_html) {
                    DB::table('category_translations')
                        ->where('id', $tr->id)
                        ->update(['list_laptop_html' => $clean !== '' ? $clean : null]);
                }
            }
        }

        // 2. Cập nhật link bài viết chi tiết chính thức cho chương trình Sale Giáng Sinh 2026
        $xmasDetailUrl = '/cau-hoi-thuong-gap/dai-tiec-sale-giang-sinh-san-deal-hot-tiet-kiem-den-1000000d';
        if (Schema::hasTable('product_promo_overlays')) {
            DB::table('product_promo_overlays')
                ->where(function ($q) {
                    $q->where('name', 'like', '%GIÁNG SINH%')
                      ->orWhere('name', 'like', '%Giáng Sinh%')
                      ->orWhere('frame_image', 'like', '%/xmas/%')
                      ->orWhere('badge_image', 'like', '%/xmas/%');
                })
                ->update([
                    'detail_url' => $xmasDetailUrl,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
        }

        // 3. Cập nhật link chuyển từ khối Giáng Sinh Trang chủ sang /khuyen-mai#fs-xmas-deals (nếu đã lưu trong settings)
        if (Schema::hasTable('settings')) {
            $hdRow = DB::table('settings')->where('key', HomeDealsStore::SETTING_KEY)->first();
            if ($hdRow && !empty($hdRow->value)) {
                $cfg = json_decode((string) $hdRow->value, true);
                if (is_array($cfg) && !empty($cfg['campaign_strip']) && is_array($cfg['campaign_strip'])) {
                    $changed = false;
                    foreach (['poster_url', 'more_url'] as $uKey) {
                        $cur = trim((string) ($cfg['campaign_strip'][$uKey] ?? ''));
                        if ($cur === '' || $cur === '/khuyen-mai') {
                            $cfg['campaign_strip'][$uKey] = '/khuyen-mai#fs-xmas-deals';
                            $changed = true;
                        }
                    }
                    if ($changed) {
                        DB::table('settings')
                            ->where('id', $hdRow->id)
                            ->update([
                                'value' => json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                            ]);
                    }
                }
            }
        }

        if (class_exists(ProductOverlayResolver::class)) {
            ProductOverlayResolver::flushCache();
        }
        if (class_exists(HomeDealsStore::class)) {
            HomeDealsStore::clearHomeCache();
        }
        Cache::flush();
    }

    public function down()
    {
        // Giữ nguyên dữ liệu HTML đã được làm sạch chuẩn hóa
    }

    /**
     * Làm sạch & đồng bộ cấu trúc HTML các dòng máy thành danh sách phẳng <a class="item" href="...">...</a>
     * Không bọc trùng nhiều <div class="chon-laptop-theo-nhu-cau">, không <br>, không gắn cứng tên miền laptopre.vn.
     */
    protected function normalizeSeriesHtml($rawHtml, $categorySlug = '')
    {
        $html = trim((string) $rawHtml);
        if ($html === '') {
            return '';
        }

        // Bỏ toàn bộ HTML comment (<!-- ... -->)
        $html = preg_replace('/<!--[\s\S]*?-->/', '', $html);
        if (trim(strip_tags($html, '<a>')) === '') {
            return '';
        }

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="__root__">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $links = $dom->getElementsByTagName('a');
        if ($links->length === 0) {
            return '';
        }

        $items = [];
        $seen = [];

        foreach ($links as $a) {
            // Lấy nhãn text sạch sẽ (loại bỏ &nbsp; \xC2\xA0 thừa, khoảng trắng kép)
            $label = html_entity_decode($a->textContent, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $label = str_replace("\xC2\xA0", ' ', $label);
            $label = trim((string) preg_replace('/\s+/u', ' ', $label));
            if ($label === '') {
                continue;
            }

            // Chuẩn hóa lỗi chính tả phổ biến trong dữ liệu cũ
            $label = preg_replace('/^Del\s+Inspiron\b/iu', 'Dell Inspiron', $label);
            $label = preg_replace('/\bMSI\s+Prestige\s+Serie\b/iu', 'MSI Prestige Series', $label);

            $href = $this->cleanRelativePath($a->getAttribute('href'));
            if ($href === '' || $href === '#') {
                continue;
            }

            // Vá các link dòng máy bị gán nhầm URL trong dữ liệu cũ
            $lowerLabel = mb_strtolower($label, 'UTF-8');
            if ($categorySlug === 'acer-smb' && $href === '/laptop-acer') {
                if (strpos($lowerLabel, 'travelmate') !== false) {
                    $href = '/laptop-acer-travelmate';
                } elseif (strpos($lowerLabel, 'extensa') !== false) {
                    $href = '/laptop-acer-extensa';
                }
            } elseif ($categorySlug === 'lenovo-smb' && $href === '/laptop-lenovo-legion' && strpos($lowerLabel, 'thinkpad l') !== false) {
                $href = '/laptop-lenovo-thinkpad-l-series-moi';
            } elseif ($categorySlug === 'samsung-cu' && $href === '/laptop-laptop-samsung-galaxy-book-360') {
                $href = '/laptop-samsung-galaxy-book-360-cu';
            } elseif (in_array($categorySlug, ['macbook-moi-chinh-hang', 'macbook-moi-nhap-khau'], true)) {
                if ($href === '/laptop-macbook-m1-cu' && strpos($lowerLabel, 'cũ') === false) {
                    $href = '/laptop-macbook-m1';
                } elseif ($href === '/laptop-macbook-m2-cu' && strpos($lowerLabel, 'm3') !== false) {
                    $href = '/laptop-macbook-m3';
                } elseif ($href === '/laptop-macbook-m2-cu' && strpos($lowerLabel, 'm2') !== false) {
                    $href = '/laptop-macbook-m2';
                }
            } elseif ($categorySlug === 'macbook-cu' && $href === '/laptop-macbook-m2-cu' && strpos($lowerLabel, 'm3') !== false) {
                // Giữ link hợp lệ nếu chưa có category macbook-m3-cu riêng, hoặc dùng filter
                $href = '/laptop-macbook-cu';
            }

            $dedupKey = strtolower($href) . '|' . $lowerLabel;
            if (isset($seen[$dedupKey])) {
                continue;
            }
            $seen[$dedupKey] = true;

            $imgHtml = '';
            $imgs = $a->getElementsByTagName('img');
            if ($imgs->length > 0) {
                $src = $this->cleanRelativePath($imgs->item(0)->getAttribute('src'));
                if ($src !== '') {
                    $imgHtml = '<img class="thumb" src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '" alt="' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '" />';
                }
            }

            $items[] = '<a class="item" href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '">' . $imgHtml . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</a>';
        }

        return implode(' ', $items);
    }

    /**
     * Chuẩn hóa mọi URL/src nội bộ về đường dẫn tương đối bắt đầu bằng '/' (GEMINI.md Mục 6).
     */
    protected function cleanRelativePath($raw)
    {
        $p = trim((string) $raw);
        if ($p === '') {
            return '';
        }

        // Bỏ gắn cứng tên miền nội bộ
        $p = preg_replace('#^https?://(?:www\.)?(?:laptopre\.vn|winshop\.vn)#i', '', $p);

        // Sửa lỗi protocol-relative nhầm sang thư mục nội bộ (//storage/..., //templates/..., //upload/...)
        if (preg_match('#^//(storage|templates|upload)/#i', $p)) {
            $p = '/' . ltrim($p, '/');
        }

        // Nếu là URL ngoài thật sự thì giữ nguyên
        if (preg_match('#^https?://#i', $p)) {
            return $p;
        }

        // Loại bỏ toàn bộ chuỗi ../../../ đầu đường dẫn
        $p = preg_replace('#^(?:\.\./|\./)+#', '', $p);
        $p = '/' . ltrim($p, '/');
        $p = preg_replace('#/{2,}#', '/', $p);

        return $p;
    }
}
