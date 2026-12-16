<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Phân tích SEO on-page cho từng URL.
 * - extractFromHtml(): đọc HTML (dùng cho cron CLI)
 * - evaluate(): chấm điểm + sinh danh sách lỗi từ bộ chỉ số (dùng chung cho CLI & trình duyệt Admin)
 * - fixFor(): phương án khắc phục cụ thể theo loại trang
 */
class PageSeoAnalyzer
{
    const PENALTY = ['critical' => 20, 'warning' => 8, 'info' => 3];

    /* =========================================================================
     * 1. TRÍCH XUẤT CHỈ SỐ TỪ HTML
     * ========================================================================= */
    public function extractFromHtml($html)
    {
        $m = [
            'title' => '', 'title_count' => 0, 'desc' => '', 'desc_count' => 0,
            'canonical' => '', 'canonical_count' => 0, 'robots' => '',
            'h1_count' => 0, 'h1_text' => '', 'img_count' => 0, 'img_no_alt' => 0, 'img_no_lazy' => 0,
            'sync_head_js' => 0, 'css_links' => 0, 'inline_css_bytes' => 0,
            'og_image' => '', 'hreflang_count' => 0, 'jsonld_count' => 0, 'links_count' => 0, 'text_len' => 0,
        ];
        if (trim((string) $html) === '') {
            return $m;
        }

        $prev = libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOWARNING | LIBXML_NOERROR | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $xp = new \DOMXPath($dom);

        $titles = $xp->query('//title');
        $m['title_count'] = $titles->length;
        $m['title'] = $titles->length ? trim($titles->item(0)->textContent) : '';

        $descs = $xp->query('//meta[translate(@name,"DESCRIPTION","description")="description"]');
        $m['desc_count'] = $descs->length;
        $m['desc'] = $descs->length ? trim($descs->item(0)->getAttribute('content')) : '';

        $cans = $xp->query('//link[@rel="canonical"]');
        $m['canonical_count'] = $cans->length;
        $m['canonical'] = $cans->length ? trim($cans->item(0)->getAttribute('href')) : '';

        $rb = $xp->query('//meta[@name="robots"]');
        $m['robots'] = $rb->length ? (string) $rb->item(0)->getAttribute('content') : '';

        $h1 = $xp->query('//h1');
        $m['h1_count'] = $h1->length;
        $m['h1_text'] = $h1->length ? mb_substr(trim(preg_replace('/\s+/u', ' ', $h1->item(0)->textContent)), 0, 200) : '';

        $idx = 0;
        foreach ($xp->query('//img') as $img) {
            $src = trim((string) $img->getAttribute('src'));
            if ($src === '' && !$img->hasAttribute('data-src')) continue;
            $m['img_count']++;
            if (!$img->hasAttribute('alt')) $m['img_no_alt']++;
            $lazy = $img->getAttribute('loading') === 'lazy' || $img->hasAttribute('data-src') || stripos((string) $img->getAttribute('class'), 'lazy') !== false || $img->hasAttribute('fetchpriority');
            if (!$lazy && $idx > 4) $m['img_no_lazy']++;
            $idx++;
        }

        foreach ($xp->query('//head//script[@src]') as $s) {
            $src = (string) $s->getAttribute('src');
            if (stripos($src, 'jquery') !== false) continue;
            if (!$s->hasAttribute('defer') && !$s->hasAttribute('async')) $m['sync_head_js']++;
        }
        $m['css_links'] = $xp->query('//link[@rel="stylesheet"]')->length;
        foreach ($xp->query('//style') as $st) {
            $m['inline_css_bytes'] += strlen($st->textContent);
        }
        $og = $xp->query('//meta[@property="og:image"]');
        $m['og_image'] = $og->length ? trim($og->item(0)->getAttribute('content')) : '';
        $m['hreflang_count'] = $xp->query('//link[@rel="alternate"][@hreflang]')->length;
        $m['jsonld_count'] = $xp->query('//script[@type="application/ld+json"]')->length;
        $m['links_count'] = $xp->query('//a[@href]')->length;

        $body = $xp->query('//body');
        if ($body->length) {
            $clone = $body->item(0)->cloneNode(true);
            foreach (['script', 'style', 'noscript'] as $tag) {
                $nodes = [];
                foreach ($clone->getElementsByTagName($tag) as $n) $nodes[] = $n;
                foreach ($nodes as $n) $n->parentNode->removeChild($n);
            }
            $m['text_len'] = mb_strlen(trim(preg_replace('/\s+/u', ' ', $clone->textContent)));
        }

        return $m;
    }

    /* =========================================================================
     * 2. CHẤM ĐIỂM & SINH LỖI
     * ========================================================================= */
    public function evaluate(array $m, $pageType = 'other')
    {
        $issues = [];
        $add = function ($code, $severity, $detail) use (&$issues) {
            $issues[] = ['code' => $code, 'severity' => $severity, 'detail' => $detail];
        };

        $status = (int) ($m['status'] ?? 200);
        $ttfb = (float) ($m['ttfb'] ?? 0);
        $kb = (int) round(((int) ($m['bytes'] ?? 0)) / 1024);

        if ($status === 0 || $status >= 400) {
            $add('http_error', 'critical', $status === 0
                ? 'Không tải được trang' . (!empty($m['error']) ? ': ' . mb_substr((string) $m['error'], 0, 160) : '')
                : 'Trang trả về mã lỗi HTTP ' . $status);
            $res = $this->finalize($issues);
            $res['score'] = 0;
            return $res;
        }
        if (!empty($m['redirected'])) {
            $add('redirect', 'warning', 'URL bị chuyển hướng tới: ' . mb_substr((string) ($m['final_url'] ?? ''), 0, 200));
        }
        if ($ttfb > 3) $add('slow_ttfb', 'critical', 'Máy chủ phản hồi rất chậm: ' . number_format($ttfb, 2) . 's');
        elseif ($ttfb > 1.5) $add('slow_ttfb', 'warning', 'Máy chủ phản hồi chậm: ' . number_format($ttfb, 2) . 's');

        if ($kb > 500) $add('heavy_html', 'critical', 'HTML nặng ' . $kb . ' KB (nên < 150 KB)');
        elseif ($kb > 150) $add('heavy_html', 'warning', 'HTML nặng ' . $kb . ' KB (nên < 150 KB)');

        $title = trim((string) ($m['title'] ?? ''));
        $tl = mb_strlen($title);
        if ($tl === 0) $add('title_missing', 'critical', 'Thiếu thẻ <title>');
        elseif ($tl > 65) $add('title_long', 'warning', 'Title ' . $tl . ' ký tự: "' . mb_substr($title, 0, 90) . ($tl > 90 ? '…' : '') . '"');
        elseif ($tl < 15) $add('title_short', 'info', 'Title quá ngắn (' . $tl . ' ký tự): "' . $title . '"');
        if ((int) ($m['title_count'] ?? 0) > 1) $add('title_multiple', 'warning', 'Có ' . $m['title_count'] . ' thẻ <title>');

        $desc = trim((string) ($m['desc'] ?? ''));
        $dl = mb_strlen($desc);
        if ($dl === 0) $add('desc_missing', 'critical', 'Thiếu meta description');
        if ((int) ($m['desc_count'] ?? 0) > 1) $add('desc_multiple', 'warning', 'Có ' . $m['desc_count'] . ' thẻ meta description');

        if (trim((string) ($m['canonical'] ?? '')) === '') {
            $add('canonical_missing', 'warning', 'Thiếu thẻ canonical');
        }
        if (preg_match('/noindex/i', (string) ($m['robots'] ?? ''))) {
            $add('noindex', 'critical', 'Trang đang đặt noindex: "' . $m['robots'] . '"');
        }

        $h1 = (int) ($m['h1_count'] ?? 0);
        if ($h1 === 0) $add('h1_missing', 'critical', 'Không có thẻ H1');
        elseif ($h1 > 1) $add('h1_multiple', 'warning', 'Có ' . $h1 . ' thẻ H1 (nên chỉ 1)');

        $imgs = (int) ($m['img_count'] ?? 0);
        if ((int) ($m['img_no_alt'] ?? 0) > 0) $add('img_no_alt', 'warning', $m['img_no_alt'] . '/' . $imgs . ' ảnh thiếu alt');
        if ($imgs > 180) $add('too_many_images', 'warning', 'Trang tải một lúc ' . $imgs . ' ảnh — cần phân trang');

        if ((int) ($m['sync_head_js'] ?? 0) > 0) $add('sync_js', 'warning', $m['sync_head_js'] . ' script trong <head> chặn hiển thị');

        $og = trim((string) ($m['og_image'] ?? ''));
        if ($og !== '' && !preg_match('#^https?://#i', $og)) {
            $add('og_relative', 'warning', 'og:image không phải URL tuyệt đối: ' . mb_substr($og, 0, 120));
        }

        if ($pageType === 'product' && (int) ($m['jsonld_count'] ?? 0) === 0) {
            $add('jsonld_missing', 'warning', 'Thiếu dữ liệu có cấu trúc Schema Product JSON-LD');
        }

        $text = (int) ($m['text_len'] ?? 0);
        if ($text > 0 && in_array($pageType, ['blog', 'policy'], true) && $text < 1200) {
            $add('thin_content', 'warning', 'Nội dung chữ chỉ ' . $text . ' ký tự');
        }

        return $this->finalize($issues);
    }

    protected function finalize(array $issues)
    {
        $score = 100;
        $critical = 0;
        foreach ($issues as $i) {
            $score -= self::PENALTY[$i['severity']] ?? 3;
            if ($i['severity'] === 'critical') $critical++;
        }
        usort($issues, function ($a, $b) {
            $o = ['critical' => 0, 'warning' => 1, 'info' => 2];
            return $o[$a['severity']] <=> $o[$b['severity']];
        });
        return ['score' => max(0, $score), 'critical' => $critical, 'issues' => $issues];
    }

    /* =========================================================================
     * 3. PHÂN LOẠI TRANG & ĐỐI TƯỢNG TRONG ADMIN
     * ========================================================================= */
    public function classify($url)
    {
        $path = '/' . trim((string) parse_url($url, PHP_URL_PATH), '/');
        $path = preg_replace('#^/en(?=/|$)#', '', $path) ?: '/';
        $res = ['page_type' => 'category', 'entity_type' => null, 'entity_id' => null];

        if ($path === '/' || $path === '') {
            $res['page_type'] = 'home';
            return $res;
        }
        if (preg_match('#^/tin-tuc/.+-(\d+)$#', $path, $mm)) {
            return ['page_type' => 'blog', 'entity_type' => 'blog', 'entity_id' => (int) $mm[1]];
        }
        if (preg_match('#^/cau-hoi-thuong-gap/([^/]+)#', $path, $mm)) {
            $id = DB::table('policies')->where('slug', $mm[1])->orWhere('slug_en', $mm[1])->value('id');
            return ['page_type' => 'policy', 'entity_type' => $id ? 'policy' : null, 'entity_id' => $id];
        }
        $types = 'laptop|phu-kien|may-ban|man-hinh-may-tinh|may-tinh-bang|thiet-bi-van-phong|thiet-bi-mang|thiet-bi-luu-tru|linh-kien-pc|linh-kien-laptop|phan-mem|dong-ho-thong-minh|hang-thanh-ly';
        if (preg_match('#^/(' . $types . ')/([^/]+)$#', $path, $mm)) {
            $slug = $mm[2];
            $cid = DB::table('configs')->where('slug', $slug)->value('id');
            if ($cid) return ['page_type' => 'product', 'entity_type' => 'config', 'entity_id' => (int) $cid];
            $pid = DB::table('products')->where('slug', $slug)->value('id');
            return ['page_type' => 'product', 'entity_type' => $pid ? 'product' : null, 'entity_id' => $pid];
        }
        if (in_array($path, ['/tin-tuc', '/cau-hoi-thuong-gap', '/lien-he', '/cac-diem-ban-hang', '/ban-hang-doanh-nghiep', '/gio-hang'], true)) {
            $res['page_type'] = 'static';
            return $res;
        }
        $seg = ltrim($path, '/');
        $cat = DB::table('categories')->where('slug', $seg)->value('id');
        if (!$cat && preg_match('#^(laptop|may-ban|phu-kien|man-hinh-may-tinh|may-tinh-bang|thiet-bi-van-phong|thiet-bi-mang|thiet-bi-luu-tru|linh-kien-pc|linh-kien-laptop|phan-mem|dong-ho-thong-minh)-(.+)$#', $seg, $mm)) {
            $cat = DB::table('categories')->where('slug', $mm[2])->value('id');
        }
        if ($cat) {
            $res['entity_type'] = 'category';
            $res['entity_id'] = (int) $cat;
        }
        return $res;
    }

    public function editUrl($entityType, $entityId)
    {
        if (!$entityType || !$entityId) return null;
        try {
            switch ($entityType) {
                case 'config':   return route('admin.config.edit', $entityId);
                case 'product':  return route('admin.product.edit', $entityId);
                case 'blog':     return route('admin.blog.edit', $entityId);
                case 'category': return route('admin.category.edit', $entityId);
                case 'policy':   return route('admin.policy.edit', $entityId);
            }
        } catch (\Throwable $e) {
        }
        return null;
    }

    /* =========================================================================
     * 4. LƯU KẾT QUẢ 1 TRANG
     * ========================================================================= */
    public function storeResult($url, $label, array $metrics, $source = 'cron')
    {
        $cls = $this->classify($url);
        $metrics['url'] = $url;
        $eval = $this->evaluate($metrics, $cls['page_type']);

        $row = [
            'url'            => mb_substr($url, 0, 700),
            'page_type'      => $cls['page_type'],
            'entity_type'    => $cls['entity_type'],
            'entity_id'      => $cls['entity_id'],
            'label'          => mb_substr((string) ($label ?: ($metrics['title'] ?? $url)), 0, 255),
            'status_code'    => (int) ($metrics['status'] ?? 0),
            'ttfb_ms'        => (int) round(((float) ($metrics['ttfb'] ?? 0)) * 1000),
            'html_kb'        => (int) round(((int) ($metrics['bytes'] ?? 0)) / 1024),
            'title'          => mb_substr((string) ($metrics['title'] ?? ''), 0, 300),
            'title_len'      => mb_strlen((string) ($metrics['title'] ?? '')),
            'desc_len'       => mb_strlen((string) ($metrics['desc'] ?? '')),
            'h1_count'       => (int) ($metrics['h1_count'] ?? 0),
            'img_count'      => (int) ($metrics['img_count'] ?? 0),
            'img_no_alt'     => (int) ($metrics['img_no_alt'] ?? 0),
            'score'          => $eval['score'],
            'critical_count' => $eval['critical'],
            'issues'         => json_encode($eval['issues'], JSON_UNESCAPED_UNICODE),
            'source'         => $source,
            'checked_at'     => now(),
        ];

        DB::table('site_audit_pages')->updateOrInsert(['url_hash' => self::keyFor($url)], $row);
        return array_merge($row, ['issues' => $eval['issues']]);
    }

    /**
     * Khoá định danh URL không phụ thuộc tên miền (local 127.0.0.1 hay laptopre.vn đều chung 1 dòng)
     */
    public static function keyFor($url)
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        $query = (string) parse_url($url, PHP_URL_QUERY);
        $path = '/' . trim($path, '/');
        return sha1($path . ($query !== '' ? '?' . $query : ''));
    }

    /* =========================================================================
     * 5. DANH MỤC PHƯƠNG ÁN KHẮC PHỤC THEO TỪNG LỖI & LOẠI TRANG
     * ========================================================================= */
    public function catalog()
    {
        return [
            'http_error' => ['label' => 'Trang lỗi (4xx/5xx)', 'fix' => [
                '*' => 'Kiểm tra sản phẩm/bài viết còn hoạt động không. Nếu đã xoá: thêm chuyển hướng 301 sang trang thay thế ở mục "Chuyển hướng 301" và gỡ khỏi sitemap.',
            ]],
            'redirect' => ['label' => 'URL bị chuyển hướng', 'fix' => [
                'product' => 'URL sản phẩm đang 302 sang URL cấu hình. Đổi redirect thành 301 trong LaptopController@detail và cho sitemap/link nội bộ dùng thẳng URL cấu hình.',
                '*' => 'Cập nhật sitemap & liên kết nội bộ trỏ thẳng URL đích, tránh chuỗi chuyển hướng.',
            ]],
            'slow_ttfb' => ['label' => 'Máy chủ phản hồi chậm', 'fix' => [
                'category' => 'Trang danh mục đang tải toàn bộ sản phẩm bằng ->get(). Chuyển sang paginate(24) + AJAX "Xem thêm", cache kết quả truy vấn 10–30 phút, bật OPcache.',
                'home' => 'Cache các khối trang chủ (slide, sản phẩm nổi bật, flash sale) bằng Cache::remember 10 phút, giảm số sản phẩm render, bật OPcache.',
                'product' => 'Eager-load quan hệ (with), cache khối "sản phẩm tương tự", giảm truy vấn N+1 trong trang chi tiết.',
                '*' => 'Bật OPcache, config:cache/route:cache, cache truy vấn nặng.',
            ]],
            'heavy_html' => ['label' => 'HTML quá nặng', 'fix' => [
                'category' => 'Phân trang danh mục (24–36 sản phẩm/trang), các sản phẩm còn lại tải bằng AJAX khi cuộn.',
                'home' => 'Giảm số sản phẩm mỗi khối (8–12), tách CSS inline ra file, tải khối dưới màn hình bằng AJAX.',
                '*' => 'Tách CSS/JS inline ra file riêng, bỏ khối HTML ẩn không dùng.',
            ]],
            'title_missing' => ['label' => 'Thiếu title', 'fix' => ['*' => 'Bổ sung @section title / thẻ <title> trong template trang này.']],
            'title_long' => ['label' => 'Title quá dài', 'fix' => [
                'product' => 'Mở "Sửa cấu hình" → rút gọn tên cấu hình: Tên máy + model + CPU/RAM/SSD chính; bỏ "1yrs", "Mới 100% chính hãng", màu sắc.',
                'category' => 'Mở "Sửa danh mục" → nhập Title SEO 50–65 ký tự.',
                'blog' => 'Mở "Sửa bài viết" → rút gọn tiêu đề hoặc nhập Header SEO ngắn hơn.',
                '*' => 'Rút gọn tiêu đề trang dưới 65 ký tự, từ khoá chính ở đầu.',
            ]],
            'title_short' => ['label' => 'Title quá ngắn', 'fix' => ['*' => 'Viết title mô tả rõ nội dung trang (30–65 ký tự), có từ khoá + thương hiệu.']],
            'title_multiple' => ['label' => 'Trùng thẻ title', 'fix' => ['*' => 'Template đang in 2 thẻ <title> (layout + section). Xoá thẻ thừa trong view.']],
            'desc_missing' => ['label' => 'Thiếu meta description', 'fix' => [
                'product' => 'Dùng công cụ "Tạo mô tả SEO tự động" (tab Công cụ khắc phục) hoặc nhập "Mô tả SEO" trong Sửa sản phẩm.',
                'category' => 'Dùng công cụ "Tạo Title/Description danh mục" hoặc nhập Description SEO trong Sửa danh mục.',
                '*' => 'Bổ sung meta description 120–160 ký tự.',
            ]],
            'desc_long' => ['label' => 'Description quá dài', 'fix' => ['*' => 'Rút gọn còn 120–160 ký tự (trang chi tiết laptop đã tự cắt; các trang khác cần sửa nội dung).']],
            'desc_short' => ['label' => 'Description quá ngắn', 'fix' => ['*' => 'Viết lại 120–160 ký tự: tên + điểm nổi bật + ưu đãi/bảo hành.']],
            'desc_multiple' => ['label' => 'Trùng meta description', 'fix' => ['*' => 'Template in 2 thẻ meta description. Xoá thẻ mặc định ở layout khi trang đã có section riêng.']],
            'canonical_missing' => ['label' => 'Thiếu canonical', 'fix' => ['*' => 'Thêm <link rel="canonical" href="{{ url()->current() }}"> trong section header của view.']],
            'canonical_other' => ['label' => 'Canonical trỏ URL khác', 'fix' => ['*' => 'Đảm bảo canonical trùng URL chuẩn của trang (không kèm tham số lọc, đúng VI/EN).']],
            'noindex' => ['label' => 'Đang noindex', 'fix' => ['*' => 'Gỡ meta robots noindex nếu trang cần lên Google.']],
            'h1_missing' => ['label' => 'Thiếu H1', 'fix' => ['*' => 'Đặt tên sản phẩm / tên danh mục / tiêu đề bài trong thẻ <h1> (chỉ 1 thẻ).']],
            'h1_multiple' => ['label' => 'Nhiều H1', 'fix' => [
                'blog' => 'Đổi các H1 trong nội dung bài thành H2/H3 (Sửa bài viết → CKEditor).',
                '*' => 'Đổi các H1 phụ trong template (logo, khối phụ, popup) thành H2/div.',
            ]],
            'img_no_alt' => ['label' => 'Ảnh thiếu alt', 'fix' => ['*' => 'Đề xuất tự thêm alt theo tên trang (tên sản phẩm / tiêu đề bài viết). Hệ thống đã tự chèn alt khi hiển thị và có nút "Điền thẻ alt theo tên trang" để lưu vĩnh viễn vào DB trong Kiểm tra SEO.']],
            'img_no_lazy' => ['label' => 'Ảnh chưa lazy-load', 'fix' => ['*' => 'Thêm loading="lazy" decoding="async" cho ảnh dưới màn hình đầu.']],
            'too_many_images' => ['label' => 'Quá nhiều ảnh', 'fix' => ['*' => 'Phân trang hoặc tải dần sản phẩm; mỗi trang tối đa 24–36 sản phẩm.']],
            'sync_js' => ['label' => 'Script chặn hiển thị', 'fix' => ['*' => 'Thêm defer cho các script trong <head> hoặc dời xuống cuối <body>.']],
            'many_css' => ['label' => 'Quá nhiều file CSS', 'fix' => ['*' => 'Gộp CSS dùng chung thành 1–2 file, bỏ file legacy trùng lặp.']],
            'inline_css' => ['label' => 'CSS inline lớn', 'fix' => ['*' => 'Tách <style> trong view ra file .css trong public/templates/laptopre/assets/css để trình duyệt cache.']],
            'og_missing' => ['label' => 'Thiếu og:image', 'fix' => ['*' => 'Thêm <meta property="og:image" content="{{ url(\'/upload/...\') }}"> với ảnh 1200×630.']],
            'og_relative' => ['label' => 'og:image tương đối', 'fix' => ['*' => 'Bọc đường dẫn bằng url(): content="{{ url(\'/upload/\' . $picture) }}".']],
            'hreflang_missing' => ['label' => 'Thiếu hreflang', 'fix' => ['*' => 'Thêm thẻ alternate hreflang vi / en / x-default.']],
            'jsonld_missing' => ['label' => 'Thiếu Schema', 'fix' => [
                'product' => 'Thêm Schema Product (name, image, sku, brand, offers.price, availability, aggregateRating) để hiện giá & sao trên Google.',
                '*' => 'Thêm Schema phù hợp: Organization/BreadcrumbList (danh mục), Article (bài viết).',
            ]],
            'too_many_links' => ['label' => 'Quá nhiều liên kết', 'fix' => ['*' => 'Giảm mega-menu/footer lặp lại, phân trang danh sách.']],
            'thin_content' => ['label' => 'Nội dung mỏng', 'fix' => ['*' => 'Bổ sung nội dung > 300 từ, hình ảnh có alt, liên kết nội bộ tới danh mục/sản phẩm liên quan.']],
        ];
    }

    public function fixFor($code, $pageType)
    {
        $cat = $this->catalog();
        if (!isset($cat[$code])) return '';
        $fix = $cat[$code]['fix'];
        return $fix[$pageType] ?? ($fix['*'] ?? '');
    }

    public function labelFor($code)
    {
        $cat = $this->catalog();
        return $cat[$code]['label'] ?? $code;
    }
}
