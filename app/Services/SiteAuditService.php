<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Bộ kiểm tra sức khỏe website: SEO nội dung, hình ảnh, tốc độ & kỹ thuật.
 * Mỗi check trả về: key, group, label, severity, base (tổng đối tượng), count (số lỗi), guide, và danh sách chi tiết.
 */
class SiteAuditService
{
    const IMAGE_REPORT_FILE = 'app/site-audit-images.json';
    const SPEED_REPORT_FILE = 'app/site-audit-speed.json';

    const TITLE_MAX = 65;
    const DESC_MIN = 70;
    const DESC_MAX = 170;
    const IMAGE_MAX_KB = 200;
    const BANNER_MAX_KB = 250;

    protected $productCache = null;
    protected $prunedImageReport = false;

    /* =========================================================================
     * 1. ĐỊNH NGHĨA CÁC CHECK
     * ========================================================================= */

    public function definitions()
    {
        return [
            // ---------------- SEO NỘI DUNG ----------------
            'seo.product_title_long' => [
                'group' => 'seo', 'severity' => 'warning',
                'label' => 'Tiêu đề sản phẩm quá dài (> ' . self::TITLE_MAX . ' ký tự)',
                'guide' => 'Google chỉ hiển thị ~60–65 ký tự. Rút gọn tên sản phẩm, đưa model/cấu hình chính lên đầu, bỏ ký tự thừa như "/".',
            ],
            'seo.product_dup_name' => [
                'group' => 'seo', 'severity' => 'warning',
                'label' => 'Sản phẩm trùng tên (trùng tiêu đề trang)',
                'guide' => 'Tiêu đề trùng làm Google khó phân biệt trang. Thêm mã model / cấu hình để mỗi sản phẩm có tên duy nhất, hoặc tắt sản phẩm trùng.',
            ],
            'seo.product_missing_desc' => [
                'group' => 'seo', 'severity' => 'critical',
                'label' => 'Sản phẩm thiếu Meta Description',
                'guide' => 'Vào Sửa sản phẩm → mục "SEO & Tên" → nhập "Mô tả SEO" 120–160 ký tự, chứa tên sản phẩm & lợi ích chính.',
            ],
            'seo.product_desc_length' => [
                'group' => 'seo', 'severity' => 'info',
                'label' => 'Meta Description sản phẩm quá ngắn (< ' . self::DESC_MIN . ') hoặc quá dài (> ' . self::DESC_MAX . ')',
                'guide' => 'Độ dài lý tưởng 120–160 ký tự. Trang chi tiết laptop đã tự cắt meta còn ~160 ký tự khi hiển thị; mô tả quá ngắn dùng công cụ "Tạo mô tả SEO tự động".',
            ],
            'seo.product_bad_slug' => [
                'group' => 'seo', 'severity' => 'critical',
                'label' => 'Đường dẫn (slug) sản phẩm bị trùng hoặc chứa ký tự không hợp lệ',
                'guide' => 'Slug chỉ nên gồm a-z, 0-9 và dấu "-" (không viết HOA). Slug trùng khiến 2 sản phẩm tranh 1 URL. Sửa ở mục "SEO & Tên".',
            ],
            'seo.config_long_url' => [
                'group' => 'seo', 'severity' => 'warning',
                'label' => 'URL cấu hình quá dài (slug > 100 ký tự)',
                'guide' => 'Trang chi tiết thực tế là URL của cấu hình. URL nên < 75–100 ký tự: bỏ phần "1yrs-moi-100-chinh-hang", màu sắc, ký tự lặp; giữ tên + model + CPU/RAM chính.',
            ],
            'seo.category_missing_title' => [
                'group' => 'seo', 'severity' => 'warning',
                'label' => 'Danh mục / trang lọc thiếu Title SEO',
                'guide' => 'Vào Quản lý danh mục → Sửa → nhập "Title SEO" (50–65 ký tự) cho các trang danh mục đang hoạt động.',
            ],
            'seo.category_missing_desc' => [
                'group' => 'seo', 'severity' => 'warning',
                'label' => 'Danh mục / trang lọc thiếu Meta Description',
                'guide' => 'Nhập "Description SEO" 120–160 ký tự cho danh mục đang hoạt động.',
            ],
            'seo.category_thin_content' => [
                'group' => 'seo', 'severity' => 'info',
                'label' => 'Danh mục thiếu nội dung mô tả (thin content < 300 ký tự)',
                'guide' => 'Thêm đoạn nội dung giới thiệu/tư vấn chọn mua (có thể dùng lệnh AutoGenerateCategoryContent) để trang danh mục có giá trị SEO.',
            ],
            'seo.blog_missing_meta' => [
                'group' => 'seo', 'severity' => 'warning',
                'label' => 'Bài viết tin tức thiếu Header SEO hoặc Mô tả',
                'guide' => 'Vào Quản lý tin tức → Sửa → bổ sung Header SEO và Mô tả ngắn.',
            ],
            'seo.blog_h1_in_content' => [
                'group' => 'seo', 'severity' => 'warning',
                'label' => 'Bài viết có thẻ H1 trong nội dung (trùng H1 với tiêu đề trang)',
                'guide' => 'Mỗi trang chỉ nên có 1 thẻ H1 (tiêu đề bài). Đổi các H1 trong nội dung thành H2/H3.',
            ],
            'seo.blog_thin' => [
                'group' => 'seo', 'severity' => 'info',
                'label' => 'Bài viết quá ngắn (< 1.500 ký tự HTML)',
                'guide' => 'Bài viết quá ngắn ít giá trị SEO. Bổ sung nội dung chi tiết, hình ảnh có alt và liên kết nội bộ.',
            ],
            'seo.content_img_no_alt' => [
                'group' => 'seo', 'severity' => 'warning',
                'label' => 'Ảnh trong nội dung (SP / Bài viết / Chính sách) thiếu thẻ alt',
                'guide' => 'Đề xuất tự thêm alt theo tên trang (tên sản phẩm / tiêu đề bài viết / chính sách). Bấm "Điền alt theo tên trang" để cập nhật tự động vào DB.',
            ],

            // ---------------- HÌNH ẢNH (cần quét file) ----------------
            'img.product_avatar_missing' => [
                'group' => 'image', 'severity' => 'critical', 'scan' => true,
                'label' => 'Ảnh đại diện sản phẩm bị mất file (lỗi 404 ảnh)',
                'guide' => 'Ảnh khai báo trong DB nhưng không còn file trên server → hiển thị ảnh vỡ. Upload lại ảnh đại diện ở trang Sửa sản phẩm. (Trên máy local có thể do chưa đồng bộ thư mục upload.)',
            ],
            'img.product_avatar_heavy' => [
                'group' => 'image', 'severity' => 'warning', 'scan' => true,
                'label' => 'Ảnh đại diện sản phẩm nặng > ' . self::IMAGE_MAX_KB . 'KB',
                'guide' => 'Ảnh đại diện hiển thị ở mọi trang danh sách. Nén về JPG/WebP < 200KB (upload lại, hệ thống tự nén), hoặc chạy lệnh media:optimize-images --scope=avatars.',
            ],
            'img.gallery_heavy' => [
                'group' => 'image', 'severity' => 'warning', 'scan' => true,
                'label' => 'Ảnh slide/gallery sản phẩm nặng > ' . self::IMAGE_MAX_KB . 'KB',
                'guide' => 'Ảnh gallery chiếm phần lớn dung lượng tải trang chi tiết. Chạy media:optimize-images --scope=slides (chuyển WebP < 200KB) hoặc bật MEDIA_CRON_ENABLED.',
            ],
            'img.blog_heavy' => [
                'group' => 'image', 'severity' => 'warning', 'scan' => true,
                'label' => 'Ảnh đại diện bài viết nặng > ' . self::IMAGE_MAX_KB . 'KB',
                'guide' => 'Upload lại ảnh bài viết (hệ thống tự nén < 200KB) hoặc chạy media:optimize-images --scope=others.',
            ],
            'img.banner_heavy' => [
                'group' => 'image', 'severity' => 'critical', 'scan' => true,
                'label' => 'Banner / Slide nặng > ' . self::BANNER_MAX_KB . 'KB (ảnh hưởng LCP trang chủ)',
                'guide' => 'Banner đầu trang là phần tử LCP. Xuất ảnh JPG/WebP chất lượng 75–80%, đúng kích thước khung (805×310, 292×181, 628×125) rồi upload lại ở Quản lý Banner.',
            ],
            'img.category_heavy' => [
                'group' => 'image', 'severity' => 'info', 'scan' => true,
                'label' => 'Ảnh danh mục (icon/banner/logo) nặng > ' . self::IMAGE_MAX_KB . 'KB',
                'guide' => 'Nén lại ảnh banner/icon danh mục và upload lại trong Quản lý danh mục.',
            ],
            'img.largest_files' => [
                'group' => 'image', 'severity' => 'info', 'scan' => true,
                'label' => 'File ảnh lớn nhất trong thư mục upload (> 500KB)',
                'guide' => 'Danh sách file nặng nhất trên ổ đĩa. Nhiều file có thể là ảnh cũ không còn dùng — nén hoặc dọn để giảm dung lượng backup.',
            ],

            // ---------------- TỐC ĐỘ & GIAO DIỆN (quét template) ----------------
            'speed.img_no_alt' => [
                'group' => 'speed', 'severity' => 'warning',
                'label' => 'Thẻ <img> thiếu thuộc tính alt trong giao diện',
                'guide' => 'Ảnh thiếu alt mất điểm SEO hình ảnh & Accessibility. Thêm alt="{{ tên sản phẩm }}" hoặc alt mô tả.',
            ],
            'speed.img_no_lazy' => [
                'group' => 'speed', 'severity' => 'info',
                'label' => 'Thẻ <img> chưa lazy-load (loading="lazy")',
                'guide' => 'Ảnh dưới màn hình đầu nên có loading="lazy" decoding="async" để giảm tải ban đầu. Giữ ảnh LCP (banner đầu) ở chế độ tải ngay.',
            ],
            'speed.multi_h1' => [
                'group' => 'speed', 'severity' => 'warning',
                'label' => 'Template có nhiều thẻ H1',
                'guide' => 'Mỗi trang chỉ nên có đúng 1 H1. Đổi các H1 phụ (logo, khối phụ) thành H2 hoặc div.',
            ],
            'speed.sync_scripts' => [
                'group' => 'speed', 'severity' => 'warning',
                'label' => 'Script chặn hiển thị (<script src> không có defer/async)',
                'guide' => 'Thêm defer cho script không cần chạy ngay, hoặc dời xuống cuối trang để giảm thời gian hiển thị (FCP/LCP).',
            ],
            'speed.big_inline_style' => [
                'group' => 'speed', 'severity' => 'info',
                'label' => 'CSS inline quá lớn trong template (> 15KB)',
                'guide' => 'CSS inline lớn làm HTML nặng và không được cache. Tách ra file .css riêng trong public/templates/laptopre/assets/css.',
            ],
            'speed.og_image_relative' => [
                'group' => 'speed', 'severity' => 'warning',
                'label' => 'Thẻ og:image dùng đường dẫn tương đối',
                'guide' => 'Facebook/Zalo yêu cầu og:image là URL tuyệt đối. Dùng {{ url(\'/upload/\' . $picture) }} thay vì "/upload/...".',
            ],
            'speed.heavy_assets' => [
                'group' => 'speed', 'severity' => 'info',
                'label' => 'File CSS/JS nặng > 60KB',
                'guide' => 'Minify CSS/JS, gỡ CSS trùng lặp (legacy/ và legacy1/ đang trùng nhau), chỉ nạp file cần cho từng trang.',
            ],

            // ---------------- KỸ THUẬT / SERVER ----------------
            'tech.checks' => [
                'group' => 'tech', 'severity' => 'critical',
                'label' => 'Cấu hình kỹ thuật & server',
                'guide' => 'Các mục cấu hình ảnh hưởng trực tiếp đến tốc độ và khả năng index của Google.',
            ],
        ];
    }

    /* =========================================================================
     * 2. TỔNG HỢP BÁO CÁO
     * ========================================================================= */

    public function summary()
    {
        $defs = $this->definitions();
        $imageReport = $this->loadImageReport();
        $templateReport = $this->templateReport();
        $tech = $this->technicalChecks();

        $checks = [];
        foreach ($defs as $key => $def) {
            $row = array_merge($def, ['key' => $key, 'count' => 0, 'base' => 0, 'pending' => false]);

            if (strpos($key, 'seo.') === 0) {
                list($row['count'], $row['base']) = $this->countSeo($key);
            } elseif (strpos($key, 'img.') === 0) {
                if (!$imageReport) {
                    $row['pending'] = true;
                } else {
                    $row['count'] = (int) ($imageReport['checks'][$key]['count'] ?? 0);
                    $row['base'] = (int) ($imageReport['checks'][$key]['base'] ?? 0);
                }
            } elseif (strpos($key, 'speed.') === 0) {
                $row['count'] = (int) ($templateReport[$key]['count'] ?? 0);
                $row['base'] = (int) ($templateReport[$key]['base'] ?? 0);
            } elseif ($key === 'tech.checks') {
                $row['count'] = count(array_filter($tech, function ($t) { return $t['status'] !== 'pass'; }));
                $row['base'] = count($tech);
            }
            $checks[$key] = $row;
        }

        $groups = [];
        foreach (['seo', 'image', 'speed', 'tech'] as $g) {
            $groupChecks = array_filter($checks, function ($c) use ($g) { return $c['group'] === $g; });
            if ($g === 'tech') {
                $groups[$g] = $this->scoreTech($tech);
            } else {
                $groups[$g] = $this->scoreGroup($groupChecks);
            }
        }
        $overall = (int) round(($groups['seo'] * 0.35) + ($groups['image'] * 0.25) + ($groups['speed'] * 0.2) + ($groups['tech'] * 0.2));

        return [
            'checks'       => $checks,
            'groups'       => $groups,
            'overall'      => $overall,
            'tech'         => $tech,
            'image_report' => $imageReport,
            'speed_report' => $this->loadSpeedReport(),
        ];
    }

    protected function scoreGroup(array $checks)
    {
        // Trung bình có trọng số tỉ lệ "đạt" của từng check (lỗi nhỏ vẫn bị trừ tối thiểu 10%)
        $weights = ['critical' => 3, 'warning' => 2, 'info' => 1];
        $sumW = 0; $sumScore = 0;
        foreach ($checks as $c) {
            if (!empty($c['pending'])) {
                continue;
            }
            $w = $weights[$c['severity']] ?? 1;
            $ratio = 0;
            if ($c['count'] > 0) {
                $ratio = $c['base'] > 0 ? min(1, $c['count'] / $c['base']) : 1;
                $ratio = max(0.1, $ratio);
            }
            $sumW += $w;
            $sumScore += $w * (1 - $ratio);
        }
        return $sumW > 0 ? (int) round(100 * $sumScore / $sumW) : 100;
    }

    protected function scoreTech(array $tech)
    {
        $weights = ['critical' => 3, 'warning' => 2, 'info' => 1];
        $sumW = 0; $sumScore = 0;
        foreach ($tech as $t) {
            $w = $weights[$t['severity']] ?? 1;
            $sumW += $w;
            $sumScore += $w * ($t['status'] === 'pass' ? 1 : ($t['status'] === 'warn' ? 0.5 : 0));
        }
        return $sumW > 0 ? (int) round(100 * $sumScore / $sumW) : 100;
    }

    /* =========================================================================
     * 3. SEO NỘI DUNG (truy vấn DB trực tiếp – nhanh)
     * ========================================================================= */

    protected function activeProducts()
    {
        if ($this->productCache === null) {
            $this->productCache = DB::table('products')
                ->where('active', 1)
                ->select('id', 'name', 'slug', 'type', 'description', 'picture', 'updated_at')
                ->orderBy('id', 'desc')
                ->get();
        }
        return $this->productCache;
    }

    protected function cleanText($html)
    {
        $t = html_entity_decode(html_entity_decode((string) $html, ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8');
        $t = strip_tags($t);
        return trim(preg_replace('/\s+/u', ' ', $t));
    }

    protected function productTitle($p)
    {
        // Đồng bộ với template chi tiết: chỉ thêm "Laptop " khi tên chưa bắt đầu bằng "Laptop"
        $needPrefix = $p->type === 'laptop' && stripos(ltrim((string) $p->name), 'laptop') !== 0;
        return ($needPrefix ? 'Laptop ' : '') . $p->name;
    }

    /**
     * Trả về danh sách bản ghi lỗi cho check SEO (mảng item chuẩn hoá).
     */
    public function seoItems($key)
    {
        $items = [];
        switch ($key) {
            case 'seo.product_title_long':
                foreach (app(SeoFixService::class)->productTitleCandidates(2000) as $c) {
                    $front = $this->productFront((object) ['type' => $c['type'], 'slug' => $c['slug']]);
                    $items[] = [
                        'id'       => $c['id'],
                        'title'    => $c['name'],
                        'meta'     => 'Hiện tại ' . $c['len'] . ' ký tự ("' . $c['display'] . '") → Đề xuất rút gọn: "' . $c['proposed'] . '"',
                        'proposed' => $c['proposed'],
                        'editable' => true,
                        'fix_type' => 'product_title',
                        'fix_id'   => $c['id'],
                        'edit_url' => $c['edit_url'],
                        'view_url' => $front,
                    ];
                }
                break;

            case 'seo.product_title_dup_prefix':
                foreach ($this->activeProducts() as $p) {
                    if ($p->type === 'laptop' && preg_match('/^\s*laptop\s/iu', (string) $p->name)) {
                        $items[] = $this->productItem($p, 'Tiêu đề hiển thị: "Laptop ' . $p->name . '"');
                    }
                }
                break;

            case 'seo.product_dup_name':
                foreach (app(SeoFixService::class)->productDupNameCandidates() as $c) {
                    $front = $this->productFront((object) ['type' => $c['type'], 'slug' => $c['slug']]);
                    $it = [
                        'id'       => $c['id'],
                        'title'    => $c['name'] . ($c['is_primary'] ? ' (Gốc)' : ' (Trùng)'),
                        'meta'     => 'Trùng tên nhóm #' . $c['group_ids'] . ' → Đề xuất: "' . $c['proposed'] . '"',
                        'proposed' => $c['proposed'],
                        'editable' => true,
                        'fix_type' => 'product_dup_name',
                        'fix_id'   => $c['id'],
                        'edit_url' => $c['edit_url'],
                        'view_url' => $front,
                    ];
                    if (empty($c['is_primary'])) {
                        $it['alt_action'] = [
                            'type'  => 'deactivate_product',
                            'id'    => $c['id'],
                            'label' => 'Tắt SP trùng',
                        ];
                    }
                    $items[] = $it;
                }
                break;

            case 'seo.product_missing_desc':
                foreach ($this->activeProducts() as $p) {
                    if ($this->cleanText($p->description) === '') {
                        $it = $this->productItem($p, 'Chưa có Meta Description');
                        $it['fix_type'] = 'product_desc';
                        $it['fix_id'] = (int) $p->id;
                        $items[] = $it;
                    }
                }
                break;

            case 'seo.product_desc_length':
                foreach ($this->activeProducts() as $p) {
                    $d = $this->cleanText($p->description);
                    $len = mb_strlen($d);
                    if ($len > 0 && ($len < self::DESC_MIN || $len > self::DESC_MAX)) {
                        $items[] = $this->productItem($p, "Mô tả {$len} ký tự: " . mb_substr($d, 0, 110) . ($len > 110 ? '…' : ''));
                    }
                }
                break;

            case 'seo.product_bad_slug':
                foreach (app(SeoFixService::class)->slugCandidates() as $c) {
                    $front = in_array($c['type'], ['ram-laptop', 'ram-desktop', 'ssd', 'hang-thanh-ly'], true)
                        ? url('/hang-thanh-ly/' . $c['old'])
                        : url('/' . $c['type'] . '/' . $c['old']);
                    $items[] = [
                        'id'       => $c['id'],
                        'title'    => $c['name'] . ($c['active'] ? '' : ' (Đang tắt)'),
                        'meta'     => 'Hiện tại: "' . $c['old'] . '"  →  Đề xuất: "' . $c['new'] . '" (' . $c['reason'] . ')',
                        'proposed' => $c['new'],
                        'fix_type' => 'slugs',
                        'fix_id'   => $c['id'],
                        'edit_url' => $c['edit_url'],
                        'view_url' => $front,
                    ];
                }
                break;

            case 'seo.config_long_url':
                $cands = app(SeoFixService::class)->configSlugCandidates('id');
                $seenIds = [];
                foreach ($cands as $c) {
                    if (strlen((string) $c['old']) <= 100 && strpos($c['reason'], 'URL dài') === false) {
                        continue;
                    }
                    $seenIds[(int) $c['id']] = true;
                    $items[] = [
                        'id'       => $c['id'],
                        'title'    => $c['name'],
                        'meta'     => 'URL ' . mb_strlen($c['old']) . ' ký tự: /' . $c['type'] . '/' . $c['old'] . ' → Đề xuất: /' . $c['type'] . '/' . $c['new'],
                        'proposed' => $c['new'],
                        'fix_type' => 'config_slugs',
                        'fix_id'   => $c['id'],
                        'edit_url' => $c['edit_url'],
                        'view_url' => url('/' . $c['type'] . '/' . $c['old']),
                    ];
                }
                if (empty($items)) {
                    $rows = DB::table('configs')
                        ->join('colors', 'colors.id', '=', 'configs.color_id')
                        ->join('products', 'products.id', '=', 'colors.product_id')
                        ->where('configs.active', 1)
                        ->where('products.active', 1)
                        ->whereRaw('CHAR_LENGTH(configs.slug) > 100')
                        ->select('configs.id', 'configs.name', 'configs.slug', 'products.type')
                        ->orderByRaw('CHAR_LENGTH(configs.slug) DESC')
                        ->get();
                    foreach ($rows as $r) {
                        $items[] = [
                            'id'       => $r->id,
                            'title'    => $r->name,
                            'meta'     => 'URL ' . mb_strlen($r->slug) . ' ký tự: /' . $r->type . '/' . $r->slug,
                            'edit_url' => route('admin.config.edit', $r->id),
                            'view_url' => url('/' . $r->type . '/' . $r->slug),
                        ];
                    }
                }
                break;

            case 'seo.category_missing_title':
            case 'seo.category_missing_desc':
            case 'seo.category_thin_content':
                $col = $key === 'seo.category_missing_title' ? 'title_seo' : ($key === 'seo.category_missing_desc' ? 'description_seo' : 'content');
                $q = DB::table('categories')->where('active', 1)->select('id', 'name', 'slug', 'type', 'title_seo', 'description_seo', 'content');
                foreach ($q->orderBy('id', 'desc')->get() as $c) {
                    $val = $this->cleanText($c->$col);
                    $bad = $col === 'content' ? mb_strlen($val) < 300 : $val === '';
                    if ($bad) {
                        $it = [
                            'id'       => $c->id,
                            'title'    => $c->name,
                            'meta'     => ($c->type ? '[' . $c->type . '] ' : '') . '/' . $c->slug . ($col === 'content' ? ' — nội dung ' . mb_strlen($val) . ' ký tự' : ''),
                            'edit_url' => route('admin.category.edit', $c->id),
                            'view_url' => null,
                        ];
                        if ($col !== 'content') {
                            $it['fix_type'] = 'category_seo';
                            $it['fix_id'] = (int) $c->id;
                        }
                        $items[] = $it;
                    }
                }
                break;

            case 'seo.blog_missing_meta':
                foreach (app(SeoFixService::class)->blogMetaCandidates(500) as $c) {
                    $items[] = [
                        'id'       => $c['id'],
                        'title'    => $c['title'],
                        'meta'     => 'Thiếu: ' . implode(', ', $c['miss_labels']) . ' → Đề xuất: "' . $c['proposed'] . '"',
                        'proposed' => $c['proposed'],
                        'fix_type' => 'blog_meta',
                        'fix_id'   => $c['id'],
                        'edit_url' => $c['edit_url'],
                        'view_url' => null,
                    ];
                }
                break;

            case 'seo.blog_h1_in_content':
                foreach (app(SeoFixService::class)->blogH1Candidates() as $c) {
                    $items[] = [
                        'id'       => $c['id'],
                        'title'    => $c['title'],
                        'meta'     => 'Có ' . $c['count_h1'] . ' thẻ H1 trong nội dung → Đề xuất chuyển sang H2',
                        'fix_type' => 'blog_h1',
                        'fix_id'   => $c['id'],
                        'edit_url' => $c['edit_url'],
                        'view_url' => null,
                    ];
                }
                break;

            case 'seo.blog_thin':
                $blogs = DB::table('blogs')->where('active', 1)->select('id', 'title', 'slug', 'header', 'description', 'detail')->orderBy('id', 'desc')->get();
                foreach ($blogs as $b) {
                    $len = mb_strlen((string) $b->detail);
                    if ($len < 1500) {
                        $items[] = [
                            'id'       => $b->id,
                            'title'    => $b->title,
                            'meta'     => "Nội dung {$len} ký tự HTML",
                            'edit_url' => route('admin.blog.edit', $b->id),
                            'view_url' => $this->safeRoute('laptop.blog.detail', [$b->slug, $b->id]),
                        ];
                    }
                }
                break;

            case 'seo.content_img_no_alt':
                foreach (app(SeoFixService::class)->contentImgAltCandidates(500) as $c) {
                    $items[] = [
                        'id'       => $c['record_id'],
                        'title'    => $c['title'],
                        'meta'     => $c['missing'] . ' ảnh thiếu alt → Đề xuất alt theo tên trang: "' . $c['proposed'] . '"',
                        'proposed' => $c['proposed'],
                        'editable' => true,
                        'fix_type' => 'content_img_alt',
                        'fix_id'   => $c['uid'],
                        'edit_url' => $c['edit_url'],
                        'view_url' => $c['view_url'],
                    ];
                }
                break;
        }
        return $items;
    }

    protected function countSeo($key)
    {
        $items = $this->seoItems($key);
        if ($key === 'seo.config_long_url') {
            $base = (int) DB::table('configs')
                ->join('colors', 'colors.id', '=', 'configs.color_id')
                ->join('products', 'products.id', '=', 'colors.product_id')
                ->where('configs.active', 1)->where('products.active', 1)->count();
        } elseif (strpos($key, 'seo.product') === 0) {
            $base = $this->activeProducts()->count();
        } elseif (strpos($key, 'seo.category') === 0) {
            $base = (int) DB::table('categories')->where('active', 1)->count();
        } elseif ($key === 'seo.content_img_no_alt') {
            $base = (int) DB::table('configs')->where('active', 1)->count()
                + (int) DB::table('blogs')->where('active', 1)->count()
                + (int) DB::table('policies')->where('type', 'active')->count();
        } else {
            $base = (int) DB::table('blogs')->where('active', 1)->count();
        }
        return [count($items), $base];
    }

    protected function productItem($p, $meta)
    {
        $front = in_array($p->type, ['ram-laptop', 'ram-desktop', 'ssd', 'hang-thanh-ly'])
            ? url('/hang-thanh-ly/' . $p->slug)
            : url('/' . $p->type . '/' . $p->slug);

        return [
            'id'       => $p->id,
            'title'    => $p->name,
            'meta'     => $meta,
            'edit_url' => route('admin.product.edit', $p->id),
            'view_url' => $front,
        ];
    }

    protected function safeRoute($name, $params)
    {
        try {
            return route($name, $params);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /* =========================================================================
     * 4. HÌNH ẢNH (quét file – nặng, lưu kết quả ra file JSON)
     * ========================================================================= */

    public function loadImageReport()
    {
        $path = storage_path(self::IMAGE_REPORT_FILE);
        if (!file_exists($path)) {
            return null;
        }
        $data = json_decode((string) file_get_contents($path), true);
        if (!is_array($data)) {
            return null;
        }
        if (!$this->prunedImageReport) {
            $this->prunedImageReport = true;
            $data = $this->pruneResolvedMissingImages($data);
        }
        return $data;
    }

    protected $shardBucketsCache = [];

    protected function shardBucketsFor($searchDir)
    {
        if (isset($this->shardBucketsCache[$searchDir])) {
            return $this->shardBucketsCache[$searchDir];
        }
        $buckets = [];
        if (is_dir($searchDir)) {
            for ($i = 1; $i <= 30; $i++) {
                if (is_dir($searchDir . '/' . $i)) {
                    $buckets[] = (string) $i;
                }
            }
        }
        return $this->shardBucketsCache[$searchDir] = $buckets;
    }

    /**
     * Tìm file ảnh thực tế tồn tại trong public/upload/ tương ứng đường dẫn khai báo trong DB
     * (hỗ trợ .webp sau nén ảnh, tên file thiếu dấu chấm, thư mục shard {1..N}, và thư mục resize/).
     */
    public function resolveExistingUpload($rel)
    {
        $clean = preg_replace('#^/?upload/#', '', ltrim(str_replace('\\', '/', (string) $rel), '/'));
        if ($clean === '' || preg_match('#^https?://#i', $clean)) {
            return null;
        }
        $root = str_replace('\\', '/', public_path('upload'));
        if (is_file($root . '/' . $clean)) {
            return $clean;
        }

        // Hỗ trợ tên file thiếu dấu chấm trước đuôi ảnh (vd image-01690606085jpg)
        $variants = [$clean];
        if (preg_match('/^(.+?)(jpe?g|png|webp|gif)$/i', $clean, $dm) && substr($dm[1], -1) !== '.') {
            $variants[] = $dm[1] . '.' . $dm[2];
        }

        $exts = ['webp', 'jpg', 'jpeg', 'png', 'gif'];
        foreach ($variants as $v) {
            $dir = dirname($v);
            $base = basename($v);
            $stem = preg_replace('/\.[^.]+$/', '', $base);
            $dirPrefix = ($dir !== '.' && $dir !== '') ? ($dir . '/') : '';

            if (is_file($root . '/' . $v)) {
                return $v;
            }
            foreach ($exts as $ext) {
                $cand = $dirPrefix . $stem . '.' . $ext;
                if (is_file($root . '/' . $cand)) {
                    return $cand;
                }
            }

            // Kiểm tra trong các thư mục con sharding ({dir}/{1..30}/...) — dùng cache, không glob toàn thư mục lớn
            $searchDir = $root . ($dirPrefix !== '' ? '/' . rtrim($dirPrefix, '/') : '');
            foreach ($this->shardBucketsFor($searchDir) as $sdBase) {
                $sd = $searchDir . '/' . $sdBase;
                if (is_file($sd . '/' . $base)) {
                    return $dirPrefix . $sdBase . '/' . $base;
                }
                foreach ($exts as $ext) {
                    if (is_file($sd . '/' . $stem . '.' . $ext)) {
                        return $dirPrefix . $sdBase . '/' . $stem . '.' . $ext;
                    }
                }
            }

            if (strpos($v, 'resize/') !== 0) {
                if (is_file($root . '/resize/' . $v)) {
                    return 'resize/' . $v;
                }
                foreach ($exts as $ext) {
                    if (is_file($root . '/resize/' . $dirPrefix . $stem . '.' . $ext)) {
                        return 'resize/' . $dirPrefix . $stem . '.' . $ext;
                    }
                }
            }
        }

        return null;
    }

    public function findValidGalleryPictureForProduct($productId)
    {
        $urls = DB::table('color_pictures')
            ->join('colors', 'colors.id', '=', 'color_pictures.color_id')
            ->where('colors.product_id', (int) $productId)
            ->orderBy('color_pictures.id', 'asc')
            ->pluck('color_pictures.url');

        foreach ($urls as $u) {
            if ($found = $this->resolveExistingUpload($u)) {
                return $found;
            }
        }
        return null;
    }

    /**
     * Đối chiếu trực tiếp DB + ổ đĩa để loại bỏ ngay các ảnh đã khôi phục/tồn tại khỏi danh sách mất file.
     */
    public function pruneResolvedMissingImages(array $report = null, $saveFile = true)
    {
        $path = storage_path(self::IMAGE_REPORT_FILE);
        if ($report === null) {
            if (!file_exists($path)) {
                return null;
            }
            $report = json_decode((string) file_get_contents($path), true);
            if (!is_array($report)) {
                return null;
            }
        }

        $missingList = $report['lists']['img.product_avatar_missing'] ?? null;
        if (!is_array($missingList) || empty($missingList)) {
            return $report;
        }

        $ids = array_values(array_unique(array_filter(array_map(function ($it) {
            return (int) ($it['id'] ?? 0);
        }, $missingList))));

        $prodRows = collect();
        $galleryByProd = [];
        foreach (array_chunk($ids, 500) as $chunk) {
            foreach (DB::table('products')->whereIn('id', $chunk)->select('id', 'name', 'slug', 'type', 'picture', 'active')->get() as $pr) {
                $prodRows->put((int) $pr->id, $pr);
            }
            foreach (DB::table('color_pictures')
                ->join('colors', 'colors.id', '=', 'color_pictures.color_id')
                ->whereIn('colors.product_id', $chunk)
                ->orderBy('color_pictures.id', 'asc')
                ->select('colors.product_id', 'color_pictures.url')
                ->get() as $gr) {
                $galleryByProd[(int) $gr->product_id][] = $gr->url;
            }
        }

        $kept = [];
        $dirty = false;
        foreach ($missingList as $it) {
            $pid = (int) ($it['id'] ?? 0);
            $prod = $prodRows->get($pid);
            if (!$prod || (int) $prod->active !== 1 || trim((string) $prod->picture) === '') {
                $dirty = true;
                continue;
            }

            $abs = $this->uploadPath($prod->picture);
            if ($abs && is_file($abs)) {
                // File gốc hiện có mặt trên server → xóa ngay khỏi danh sách lỗi!
                $dirty = true;
                continue;
            }

            $foundRel = $this->resolveExistingUpload($prod->picture);
            if ($foundRel !== null) {
                $newMeta = 'Tìm thấy file trên server (/upload/' . $foundRel . ') — bấm "Sửa ngay" để đồng bộ DB (cũ: /upload/' . ltrim((string) $prod->picture, '/') . ')';
                if (($it['fix_type'] ?? '') !== 'recover_product_image' || ($it['proposed'] ?? '') !== $foundRel || ($it['meta'] ?? '') !== $newMeta) {
                    $dirty = true;
                }
                $it['image']    = '/upload/' . $foundRel;
                $it['proposed'] = $foundRel;
                $it['fix_type'] = 'recover_product_image';
                $it['fix_id']   = $pid;
                $it['meta']     = $newMeta;
            } else {
                $galRel = null;
                foreach ($galleryByProd[$pid] ?? [] as $gu) {
                    if ($gFound = $this->resolveExistingUpload($gu)) {
                        $galRel = $gFound;
                        break;
                    }
                }
                if ($galRel !== null) {
                    if (empty($it['alt_action'])) $dirty = true;
                    $it['image']      = '/upload/' . $galRel;
                    $it['alt_action'] = [
                        'type'  => 'use_gallery_avatar',
                        'id'    => $pid,
                        'label' => 'Lấy ảnh gallery',
                    ];
                }
            }
            $kept[] = $it;
        }

        if ($dirty || count($kept) !== count($missingList)) {
            $report['lists']['img.product_avatar_missing'] = $kept;
            $report['checks']['img.product_avatar_missing']['count'] = count($kept);
            if ($saveFile) {
                @file_put_contents($path, json_encode($report, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                AdminBadgeService::clearCache();
            }
        }

        return $report;
    }

    protected function uploadPath($rel)
    {
        $rel = (string) $rel;
        if ($rel === '' || preg_match('#^https?://#i', $rel)) {
            return null;
        }
        $rel = preg_replace('#^/?upload/#', '', ltrim($rel, '/'));
        return public_path('upload/' . $rel);
    }

    /**
     * Quét toàn bộ ảnh & đối chiếu DB. Có thể mất 20–60 giây với ~50.000 ảnh.
     */
    public function runImageScan()
    {
        @set_time_limit(900);
        @ini_set('memory_limit', '1024M');
        $started = microtime(true);
        $maxBytes = self::IMAGE_MAX_KB * 1024;
        $bannerMax = self::BANNER_MAX_KB * 1024;

        $checks = [];
        $lists = [];

        // 4.1 Ảnh đại diện sản phẩm
        $missing = []; $heavyAvatar = []; $avatarBase = 0;
        $products = DB::table('products')->where('active', 1)->whereNotNull('picture')->where('picture', '!=', '')
            ->select('id', 'name', 'slug', 'type', 'picture')->get();
        foreach ($products as $p) {
            $path = $this->uploadPath($p->picture);
            if (!$path) continue;
            $avatarBase++;
            if (!is_file($path)) {
                $item = $this->imgItem($p->id, $p->name, $p->picture, 0, route('admin.product.edit', $p->id), $this->productFront($p));
                $foundRel = $this->resolveExistingUpload($p->picture);
                if ($foundRel !== null) {
                    $item['image']    = '/upload/' . $foundRel;
                    $item['proposed'] = $foundRel;
                    $item['fix_type'] = 'recover_product_image';
                    $item['fix_id']   = (int) $p->id;
                    $item['meta']     = 'Tìm thấy file trên server (/upload/' . $foundRel . ') — bấm "Sửa ngay" để đồng bộ DB (cũ: /upload/' . ltrim((string) $p->picture, '/') . ')';
                } elseif ($galRel = $this->findValidGalleryPictureForProduct($p->id)) {
                    $item['image']      = '/upload/' . $galRel;
                    $item['alt_action'] = [
                        'type'  => 'use_gallery_avatar',
                        'id'    => (int) $p->id,
                        'label' => 'Lấy ảnh gallery',
                    ];
                }
                $missing[] = $item;
                continue;
            }
            $size = (int) @filesize($path);
            if ($size > $maxBytes) {
                $heavyAvatar[] = $this->imgItem($p->id, $p->name, $p->picture, $size, route('admin.product.edit', $p->id), $this->productFront($p));
            }
        }
        $checks['img.product_avatar_missing'] = ['count' => count($missing), 'base' => $avatarBase];
        $checks['img.product_avatar_heavy'] = ['count' => count($heavyAvatar), 'base' => $avatarBase];
        $lists['img.product_avatar_missing'] = $missing;
        $lists['img.product_avatar_heavy'] = $this->sortBySize($heavyAvatar);

        // 4.2 Ảnh gallery (color_pictures) của sản phẩm đang hoạt động
        $heavyGallery = []; $galleryBase = 0;
        DB::table('color_pictures')
            ->join('colors', 'colors.id', '=', 'color_pictures.color_id')
            ->join('products', 'products.id', '=', 'colors.product_id')
            ->where('products.active', 1)
            ->select('color_pictures.id', 'color_pictures.url', 'products.id as product_id', 'products.name')
            ->orderBy('color_pictures.id')
            ->chunk(3000, function ($rows) use (&$heavyGallery, &$galleryBase, $maxBytes) {
                foreach ($rows as $r) {
                    $path = $this->uploadPath($r->url);
                    if (!$path || !is_file($path)) continue;
                    $galleryBase++;
                    $size = (int) @filesize($path);
                    if ($size > $maxBytes) {
                        $heavyGallery[] = $this->imgItem($r->product_id, $r->name . ' (ảnh #' . $r->id . ')', $r->url, $size, route('admin.product.edit', $r->product_id) . '#color', null);
                    }
                }
            });
        $checks['img.gallery_heavy'] = ['count' => count($heavyGallery), 'base' => $galleryBase];
        $lists['img.gallery_heavy'] = array_slice($this->sortBySize($heavyGallery), 0, 3000);

        // 4.3 Ảnh bài viết
        $heavyBlog = []; $blogBase = 0;
        foreach (DB::table('blogs')->where('active', 1)->whereNotNull('picture')->select('id', 'title', 'picture')->get() as $b) {
            $path = $this->uploadPath($b->picture);
            if (!$path || !is_file($path)) continue;
            $blogBase++;
            $size = (int) @filesize($path);
            if ($size > $maxBytes) {
                $heavyBlog[] = $this->imgItem($b->id, $b->title, $b->picture, $size, route('admin.blog.edit', $b->id), null);
            }
        }
        $checks['img.blog_heavy'] = ['count' => count($heavyBlog), 'base' => $blogBase];
        $lists['img.blog_heavy'] = $this->sortBySize($heavyBlog);

        // 4.4 Banner / Slide (settings, bỏ qua logo)
        $heavyBanner = []; $bannerBase = 0;
        $settings = DB::table('settings')
            ->where(function ($q) {
                $q->where('key', 'like', '%banner%')->orWhere('key', 'like', '%slide%');
            })
            ->where('key', 'not like', '%link%')
            ->where('key', 'not like', '%logo%')
            ->select('id', 'key', 'value', 'value_en')->get();
        foreach ($settings as $s) {
            foreach (['value' => 'VI', 'value_en' => 'EN'] as $col => $lang) {
                $path = $this->uploadPath($s->$col ?? '');
                if (!$path || !is_file($path)) continue;
                $bannerBase++;
                $size = (int) @filesize($path);
                if ($size > $bannerMax) {
                    $heavyBanner[] = $this->imgItem($s->id, $s->key . ' (' . $lang . ')', $s->$col, $size, route('admin.banner.index'), null);
                }
            }
        }
        $checks['img.banner_heavy'] = ['count' => count($heavyBanner), 'base' => $bannerBase];
        $lists['img.banner_heavy'] = $this->sortBySize($heavyBanner);

        // 4.5 Ảnh danh mục
        $heavyCat = []; $catBase = 0;
        foreach (DB::table('categories')->where('active', 1)->select('id', 'name', 'icon', 'image', 'image_cate', 'image_logo', 'image_ads')->get() as $c) {
            foreach (['icon', 'image', 'image_cate', 'image_logo', 'image_ads'] as $col) {
                $path = $this->uploadPath($c->$col ?? '');
                if (!$path || !is_file($path)) continue;
                $catBase++;
                $size = (int) @filesize($path);
                if ($size > $maxBytes) {
                    $heavyCat[] = $this->imgItem($c->id, $c->name . ' [' . $col . ']', $c->$col, $size, route('admin.category.edit', $c->id), null);
                }
            }
        }
        $checks['img.category_heavy'] = ['count' => count($heavyCat), 'base' => $catBase];
        $lists['img.category_heavy'] = $this->sortBySize($heavyCat);

        // 4.6 Thống kê toàn bộ thư mục upload + file lớn nhất
        $folders = []; $total = ['files' => 0, 'bytes' => 0, 'over200' => 0, 'over500' => 0, 'over1m' => 0, 'jpg' => 0, 'png' => 0, 'webp' => 0, 'other' => 0];
        $largest = [];
        $root = public_path('upload');
        if (is_dir($root)) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if (!$f->isFile()) continue;
                $ext = strtolower($f->getExtension());
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'])) continue;
                $size = (int) $f->getSize();
                $rel = ltrim(str_replace('\\', '/', substr($f->getPathname(), strlen($root))), '/');
                $top = strpos($rel, '/') !== false ? explode('/', $rel)[0] : '(gốc)';
                if (!isset($folders[$top])) $folders[$top] = ['files' => 0, 'bytes' => 0, 'over200' => 0];
                $folders[$top]['files']++;
                $folders[$top]['bytes'] += $size;
                $total['files']++;
                $total['bytes'] += $size;
                if ($size > $maxBytes) { $total['over200']++; $folders[$top]['over200']++; }
                if ($size > 512000) $total['over500']++;
                if ($size > 1048576) $total['over1m']++;
                if (in_array($ext, ['jpg', 'jpeg'])) $total['jpg']++;
                elseif ($ext === 'png') $total['png']++;
                elseif ($ext === 'webp') $total['webp']++;
                else $total['other']++;
                if ($size > 512000) {
                    $largest[] = ['size' => $size, 'path' => '/upload/' . $rel];
                }
            }
        }
        uasort($folders, function ($a, $b) { return $b['bytes'] <=> $a['bytes']; });
        usort($largest, function ($a, $b) { return $b['size'] <=> $a['size']; });
        $largestItems = [];
        foreach (array_slice($largest, 0, 500) as $i => $l) {
            $largestItems[] = $this->imgItem($i + 1, basename($l['path']), $l['path'], $l['size'], null, url($l['path']));
        }
        $checks['img.largest_files'] = ['count' => count($largest), 'base' => $total['files']];
        $lists['img.largest_files'] = $largestItems;

        $report = [
            'scanned_at' => now()->toDateTimeString(),
            'duration'   => round(microtime(true) - $started, 1),
            'totals'     => $total,
            'folders'    => $folders,
            'checks'     => $checks,
            'lists'      => $lists,
        ];

        $path = storage_path(self::IMAGE_REPORT_FILE);
        @file_put_contents($path, json_encode($report, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $report;
    }

    protected function imgItem($id, $title, $path, $size, $editUrl, $viewUrl)
    {
        $src = (string) $path;
        if ($src !== '' && !preg_match('#^https?://#i', $src) && strpos($src, '/upload/') !== 0) {
            $src = '/upload/' . ltrim($src, '/');
        }
        return [
            'id'       => $id,
            'title'    => $title,
            'meta'     => ($size > 0 ? number_format($size / 1024, 0, ',', '.') . ' KB — ' : 'Không tìm thấy file — ') . $src,
            'size'     => $size,
            'image'    => $src,
            'edit_url' => $editUrl,
            'view_url' => $viewUrl ?: ($size > 0 ? url($src) : null),
        ];
    }

    protected function productFront($p)
    {
        return in_array($p->type, ['ram-laptop', 'ram-desktop', 'ssd', 'hang-thanh-ly'])
            ? url('/hang-thanh-ly/' . $p->slug)
            : url('/' . $p->type . '/' . $p->slug);
    }

    protected function sortBySize(array $items)
    {
        usort($items, function ($a, $b) { return $b['size'] <=> $a['size']; });
        return $items;
    }

    /* =========================================================================
     * 5. TEMPLATE / TỐC ĐỘ (quét blade frontend – nhanh)
     * ========================================================================= */

    public function templateReport()
    {
        static $cache = null;
        if ($cache !== null) return $cache;

        // Các file giao diện cũ không còn được route/controller nào gọi
        $unused = [
            'laptop/cart/detail.blade.php',
            'laptop/cart/getPhone.blade.php',
            'laptop/index/import_asus_form.blade.php',
            'laptop/index/import_asus_result.blade.php',
            'laptop/index/lucky.blade.php',
            'laptop/index/sale.blade.php',
            'laptop/index/taiembkdn.blade.php',
            'laptop/laptop/accesory.blade.php',
            'laptop/laptop/crawl.blade.php',
            'laptop/laptop/crawl_detail.blade.php',
            'laptop/laptop/new_detail.blade.php',
            'laptop/laptop/olddetail.blade.php',
            'laptop/thanhly/detail.blade.php',
            'thanh-toan.blade.php',
            'welcome.blade.php',
        ];
        $unusedSet = array_flip($unused);

        $base = resource_path('views');
        $files = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            $p = str_replace('\\', '/', $f->getPathname());
            if (substr($p, -10) !== '.blade.php') continue;
            if (preg_match('#/(admin|auth|errors|emails|mails|vendor)/#', $p)) continue;
            $rel = str_replace(str_replace('\\', '/', $base) . '/', '', $p);
            if (isset($unusedSet[$rel])) continue;
            $files[] = [$p, $rel];
        }

        $res = [
            'speed.img_no_alt'        => ['count' => 0, 'base' => 0, 'items' => []],
            'speed.img_no_lazy'       => ['count' => 0, 'base' => 0, 'items' => []],
            'speed.multi_h1'          => ['count' => 0, 'base' => count($files), 'items' => []],
            'speed.sync_scripts'      => ['count' => 0, 'base' => 0, 'items' => []],
            'speed.big_inline_style'  => ['count' => 0, 'base' => count($files), 'items' => []],
            'speed.og_image_relative' => ['count' => 0, 'base' => 0, 'items' => []],
            'speed.heavy_assets'      => ['count' => 0, 'base' => 0, 'items' => []],
        ];

        $referencedAssets = [];

        foreach ($files as $pair) {
            list($p, $rel) = $pair;
            $raw = (string) file_get_contents($p);

            // Ghi nhận CSS/JS thực tế được nạp từ các view đang dùng
            if (preg_match_all("#min_asset\\(\\s*['\"]([^'\"]+)['\"]\\s*\\)#", $raw, $ma)) {
                foreach ($ma[1] as $ar) $referencedAssets[$ar] = 'min';
            }
            if (preg_match_all("#/templates/laptopre/assets/((?:css|js)/[A-Za-z0-9_\\-/.]+\\.(?:css|js))#i", $raw, $ra)) {
                foreach ($ra[1] as $ar) {
                    if (!isset($referencedAssets[$ar])) $referencedAssets[$ar] = 'raw';
                }
            }

            // Bỏ comment Blade/HTML và khối <script> nội tuyến để không bắt nhầm chuỗi JS (vd: alt="$1", <h1> trong comment)
            $clean = preg_replace('/\{\{--[\s\S]*?--\}\}/', '', $raw);
            $clean = preg_replace('/<!--[\s\S]*?-->/', '', $clean);
            $cleanNoJs = preg_replace('/<script\b[^>]*>[\s\S]*?<\/script>/i', '', $clean);
            $cleanNoPhp = preg_replace('/<\?php[\s\S]*?\?>|@php[\s\S]*?@endphp/i', '', $cleanNoJs);

            $noAlt = [];
            $noLazy = 0;
            foreach (\App\Support\BladeHtmlScanner::tags($cleanNoPhp, 'img') as $t) {
                $tag = $t['tag'];
                if (\App\Support\BladeHtmlScanner::isJsString($tag)) continue;
                // Bỏ qua thẻ <img> rỗng dùng cho modal phóng to ảnh JS
                if (!\App\Support\BladeHtmlScanner::hasAttr($tag, 'src') && !\App\Support\BladeHtmlScanner::hasAttr($tag, 'data-src')) {
                    continue;
                }
                $res['speed.img_no_alt']['base']++;
                $res['speed.img_no_lazy']['base']++;
                if (!\App\Support\BladeHtmlScanner::hasAttr($tag, 'alt')) {
                    $noAlt[] = $t['line'];
                }
                $isLcp = (bool) preg_match('/fetchpriority|decoding\s*=\s*["\']sync/i', $tag)
                    || (stripos($tag, 'logo') !== false && strpos($rel, 'templates/laptop/header') === 0)
                    || ($t['line'] <= 200 && preg_match('/banner|slide|hero|carousel/i', $tag))
                    || preg_match('/bk-product-image|xzoom5\b/i', $tag);
                if (!$isLcp && !preg_match('/loading\s*=|lazyload|data-src/i', $tag)) {
                    $noLazy++;
                }
            }
            if ($noAlt) {
                $res['speed.img_no_alt']['count'] += count($noAlt);
                $res['speed.img_no_alt']['items'][] = $this->fileItem($rel, count($noAlt) . ' ảnh thiếu alt — dòng ' . implode(', ', array_slice($noAlt, 0, 12)) . (count($noAlt) > 12 ? '…' : ''), count($noAlt));
            }
            if ($noLazy) {
                $res['speed.img_no_lazy']['count'] += $noLazy;
                $res['speed.img_no_lazy']['items'][] = $this->fileItem($rel, $noLazy . ' ảnh chưa lazy-load', $noLazy);
            }

            $h1Tags = \App\Support\BladeHtmlScanner::tags($cleanNoPhp, 'h1');
            $h1 = count($h1Tags);
            if ($h1 > 1) {
                $res['speed.multi_h1']['count']++;
                $res['speed.multi_h1']['items'][] = $this->fileItem($rel, $h1 . ' thẻ H1 trong template', $h1);
            }

            // Chỉ kiểm tra script chặn hiển thị nằm trong <head> hoặc @section('header')
            $headBlocks = [];
            if (preg_match('/<head\b[^>]*>([\s\S]*?)<\/head>/i', $clean, $hm)) {
                $headBlocks[] = $hm[1];
            }
            if (preg_match_all('/@section\(\s*[\'"]header[\'"]\s*\)([\s\S]*?)(?:@stop|@endsection)/i', $clean, $sm)) {
                foreach ($sm[1] as $sb) $headBlocks[] = $sb;
            }
            $sync = 0;
            foreach ($headBlocks as $hb) {
                foreach (\App\Support\BladeHtmlScanner::tags($hb, 'script') as $st) {
                    $tag = $st['tag'];
                    if (!\App\Support\BladeHtmlScanner::hasAttr($tag, 'src')) continue;
                    if (stripos($tag, 'jquery') !== false) continue; // jQuery nền tảng cho inline script
                    $res['speed.sync_scripts']['base']++;
                    if (!preg_match('/\b(defer|async)\b/i', $tag) && stripos($tag, 'application/ld+json') === false) {
                        $sync++;
                    }
                }
            }
            if ($sync) {
                $res['speed.sync_scripts']['count'] += $sync;
                $res['speed.sync_scripts']['items'][] = $this->fileItem($rel, $sync . ' script trong <head> chặn hiển thị', $sync);
            }

            preg_match_all('/<style\b[^>]*>([\s\S]*?)<\/style>/i', $clean, $st);
            $len = array_sum(array_map('strlen', $st[1]));
            if ($len > 15360) {
                $res['speed.big_inline_style']['count']++;
                $res['speed.big_inline_style']['items'][] = $this->fileItem($rel, round($len / 1024, 1) . ' KB CSS inline', $len);
            }

            preg_match_all('/property\s*=\s*["\']og:image["\'][^>]*content\s*=\s*["\']([^"\']*)["\']/i', $clean, $og);
            foreach ($og[1] as $val) {
                $res['speed.og_image_relative']['base']++;
                $v = trim($val);
                if ($v !== '' && strpos($v, 'http') !== 0 && strpos($v, '{{ url(') !== 0 && strpos($v, '{{url(') !== 0 && strpos($v, '{{ asset(') !== 0 && strpos($v, '{{asset(') !== 0) {
                    $res['speed.og_image_relative']['count']++;
                    $res['speed.og_image_relative']['items'][] = $this->fileItem($rel, 'og:image = ' . mb_substr($v, 0, 90), 1);
                }
            }
        }

        // Chỉ kiểm tra các file CSS/JS thực tế đang được giao diện sử dụng (tính theo bản đã nén nếu dùng min_asset)
        foreach ($referencedAssets as $ar => $mode) {
            $srcPath = public_path('templates/laptopre/assets/' . $ar);
            if (!is_file($srcPath)) continue;
            $res['speed.heavy_assets']['base']++;

            $servedPath = $srcPath;
            $isMin = strpos($ar, '.min.') !== false;
            if ($mode === 'min' && function_exists('min_asset')) {
                $minUrl = min_asset($ar);
                $minCandidate = public_path(ltrim((string) parse_url($minUrl, PHP_URL_PATH), '/'));
                if (is_file($minCandidate)) {
                    $servedPath = $minCandidate;
                    $isMin = true;
                }
            }

            $size = (int) filesize($servedPath);
            $gzSize = function_exists('gzencode') ? strlen(gzencode((string) file_get_contents($servedPath), 6)) : $size;
            // Đánh dấu lỗi nếu file chưa minify > 60KB, hoặc đã minify nhưng bản nén Gzip > 35KB
            if ((!$isMin && $size > 61440) || ($isMin && $gzSize > 35840)) {
                $rel = 'public/templates/laptopre/assets/' . $ar;
                $res['speed.heavy_assets']['count']++;
                $res['speed.heavy_assets']['items'][] = $this->fileItem(
                    $rel,
                    round($size / 1024, 1) . ' KB (Gzip ' . round($gzSize / 1024, 1) . ' KB — ' . ($isMin ? 'đã minify' : 'chưa minify') . ')',
                    $size
                );
            }
        }

        foreach ($res as $k => &$r) {
            usort($r['items'], function ($a, $b) { return $b['size'] <=> $a['size']; });
        }
        unset($r);

        return $cache = $res;
    }

    protected function fileItem($rel, $meta, $weight)
    {
        return [
            'id'       => null,
            'title'    => $rel,
            'meta'     => $meta,
            'size'     => $weight,
            'edit_url' => null,
            'view_url' => null,
        ];
    }

    /* =========================================================================
     * 6. KỸ THUẬT / SERVER
     * ========================================================================= */

    public function technicalChecks()
    {
        $checks = [];
        $host = '';
        try {
            $host = request() ? (string) request()->getHost() : '';
        } catch (\Throwable $e) {
        }
        $isLocalHost = in_array($host, ['', '127.0.0.1', 'localhost'], true) || PHP_SAPI === 'cli' && DIRECTORY_SEPARATOR === '\\';
        $isProd = app()->environment('production') && !$isLocalHost;
        $add = function ($label, $status, $severity, $detail, $fix = '') use (&$checks) {
            $checks[] = compact('label', 'status', 'severity', 'detail', 'fix');
        };

        // Debug mode
        $debug = (bool) config('app.debug');
        $add('Chế độ Debug (APP_DEBUG)',
            !$debug ? 'pass' : ($isProd ? 'fail' : 'pass'), 'critical',
            !$debug ? 'Đang tắt.' : ($isProd ? 'Đang BẬT trên server thật — lộ lỗi & làm chậm trang.' : 'Đang chạy máy local (nhớ đặt APP_DEBUG=false trên server thật).'),
            'Đặt APP_DEBUG=false trong .env trên server thật.');

        // Config / route cache
        $cfgCached = app()->configurationIsCached();
        $rtCached = app()->routesAreCached();
        $add('Cache cấu hình (config:cache)', $cfgCached || !$isProd ? 'pass' : 'warn', 'warning',
            $cfgCached ? 'Đã cache.' : ($isProd ? 'Chưa chạy config:cache trên server.' : 'Môi trường local (trên server chạy php artisan config:cache).'),
            'Chạy php artisan config:cache sau mỗi lần deploy.');
        $add('Cache route (route:cache)', $rtCached || !$isProd ? 'pass' : 'warn', 'warning',
            $rtCached ? 'Đã cache.' : ($isProd ? 'Chưa chạy route:cache trên server.' : 'Đã sẵn sàng (trên server chạy php artisan route:cache).'),
            'Chạy php artisan route:cache sau mỗi lần deploy.');

        // OPcache
        $opcache = function_exists('opcache_get_status') && (bool) ini_get('opcache.enable');
        $add('PHP OPcache', $opcache || !$isProd ? 'pass' : 'fail', 'warning',
            $opcache ? 'Đang bật.' : ($isProd ? 'Chưa bật OPcache trên server.' : 'Môi trường local CLI (trên cPanel bật opcache).'),
            'Bật opcache.enable=1 trong php.ini (cPanel → Select PHP Version → Extensions).');

        // robots.txt
        $robotsPath = public_path('robots.txt');
        $robots = is_file($robotsPath) ? (string) file_get_contents($robotsPath) : '';
        $add('robots.txt khai báo Sitemap', stripos($robots, 'sitemap:') !== false ? 'pass' : 'fail', 'warning',
            stripos($robots, 'sitemap:') !== false ? 'Đã khai báo.' : 'robots.txt chưa có dòng "Sitemap:" dù website có /sitemap.xml.',
            'Thêm dòng: Sitemap: ' . url('/sitemap.xml'));
        $add('robots.txt chặn trang quản trị & trang lọc trùng', (stripos($robots, '/admin') !== false) ? 'pass' : 'warn', 'info',
            stripos($robots, '/admin') !== false ? 'Đã chặn /admin.' : 'Chưa chặn /admin, /tai-khoan, /gio-hang, /tim-kiem — Google có thể tốn crawl budget.',
            'Thêm: Disallow: /admin, Disallow: /tai-khoan, Disallow: /gio-hang, Disallow: /tim-kiem');

        // Sitemap route
        $hasSitemap = \Route::has('laptop.sitemap.index');
        $add('Sitemap XML', $hasSitemap ? 'pass' : 'fail', 'critical',
            $hasSitemap ? 'Có /sitemap.xml (sản phẩm, danh mục, tin tức, chính sách).' : 'Không tìm thấy route sitemap.',
            'Gửi ' . url('/sitemap.xml') . ' lên Google Search Console.');

        // favicon
        $fav = public_path('favicon.ico');
        $favSize = is_file($fav) ? filesize($fav) : 0;
        $add('favicon.ico', $favSize > 0 ? 'pass' : 'fail', 'info',
            $favSize > 0 ? 'Hợp lệ (' . round($favSize / 1024, 1) . ' KB).' : 'File public/favicon.ico rỗng (0 byte) → trình duyệt & Google báo lỗi icon.',
            'Thay bằng favicon thật (32×32 hoặc 48×48).');

        // index.htm placeholder
        $placeholder = public_path('index.htm');
        $hasPlaceholder = is_file($placeholder) && stripos((string) file_get_contents($placeholder), 'OnePanel') !== false;
        $add('File index.htm mặc định của hosting', $hasPlaceholder ? 'fail' : 'pass', 'critical',
            $hasPlaceholder ? 'public/index.htm (trang "OnePanel") vẫn tồn tại. Nếu Apache ưu tiên index.htm trước index.php, trang chủ có thể hiển thị trang trắng của hosting.' : 'Không có.',
            'Xoá hoặc đổi tên public/index.htm (sau khi kiểm tra DirectoryIndex của hosting).');

        // .htaccess caching / vary
        $rootHt = base_path('.htaccess');
        $ht = is_file($rootHt) ? (string) file_get_contents($rootHt) : '';
        $add('Nén Gzip (mod_deflate)', stripos($ht, 'mod_deflate') !== false ? 'pass' : 'fail', 'warning',
            stripos($ht, 'mod_deflate') !== false ? 'Đã bật nén HTML/CSS/JS.' : 'Chưa bật nén.', 'Bật DEFLATE/Brotli cho text/html, css, js.');
        $varyUa = stripos($ht, 'Vary User-Agent') !== false;
        $add('Header "Vary: User-Agent"', $varyUa ? 'warn' : 'pass', 'warning',
            $varyUa ? '.htaccess đang thêm "Vary: User-Agent" → CDN/trình duyệt phải cache riêng cho từng trình duyệt, gần như vô hiệu hoá cache.' : 'Không dùng.',
            'Đổi thành: Header append Vary Accept-Encoding');
        $fontCache = stripos($ht, 'font/woff2') !== false || stripos($ht, 'application/font-woff2') !== false;
        $add('Cache trình duyệt cho font (woff2)', $fontCache ? 'pass' : 'warn', 'info',
            $fontCache ? 'Đã cấu hình.' : 'mod_expires chưa có rule cho font woff/woff2 → font tải lại mỗi lần.',
            'Thêm: ExpiresByType font/woff2 "access plus 1 year"');

        // Chuyển hướng sản phẩm -> cấu hình đang dùng 302 (tạm thời)
        $lcPath = app_path('Http/Controllers/Laptop/LaptopController.php');
        $lc = is_file($lcPath) ? (string) file_get_contents($lcPath) : '';
        $has302 = (bool) preg_match("/redirect\(\)->to\(locale_url\(route\('laptop\.laptop\.detail'[^;]*\)\)\);/", $lc);
        if (strpos($lc, 'productRedirectStatus()') !== false) {
            $has302 = SeoFixService::productRedirectStatus() !== 301;
        }
        $add('Chuyển hướng Sản phẩm → Cấu hình', $has302 ? 'warn' : 'pass', 'warning',
            $has302 ? 'URL sản phẩm (/laptop/ten-san-pham) chuyển sang URL cấu hình bằng mã 302 (tạm thời) → Google không dồn sức mạnh SEO về URL đích, dễ index lẫn 2 URL.' : 'Đang dùng 301 (vĩnh viễn).',
            'Bật "Chuyển hướng 301 cho URL sản phẩm" trong tab Công cụ khắc phục.');

        // HTTPS redirect
        $add('Chuyển hướng HTTPS', stripos($ht, 'HTTPS') !== false ? 'pass' : 'fail', 'critical',
            stripos($ht, 'HTTPS') !== false ? 'Đã ép HTTPS 301.' : 'Chưa ép HTTPS.', 'Thêm RewriteRule chuyển http → https.');

        return $checks;
    }

    /* =========================================================================
     * 7. ĐO TỐC ĐỘ TRANG (đo từ trình duyệt admin, lưu kết quả)
     * ========================================================================= */

    public function speedTestUrls()
    {
        $urls = [
            ['label' => 'Trang chủ', 'url' => url('/')],
            ['label' => 'Laptop mới', 'url' => url('/laptop-moi')],
            ['label' => 'Máy bàn (PC)', 'url' => url('/may-ban')],
            ['label' => 'Phụ kiện', 'url' => url('/phu-kien')],
            ['label' => 'Màn hình', 'url' => url('/man-hinh-may-tinh')],
            ['label' => 'Tin tức', 'url' => url('/tin-tuc')],
            ['label' => 'Chính sách & FAQ', 'url' => url('/cau-hoi-thuong-gap')],
            ['label' => 'Trang chủ (EN)', 'url' => url('/en')],
        ];

        $topLaptop = DB::table('products')->where('active', 1)->where('type', 'laptop')->orderBy('condition', 'desc')->select('slug', 'name')->first();
        if ($topLaptop) {
            $urls[] = ['label' => 'Chi tiết Laptop: ' . mb_substr($topLaptop->name, 0, 40), 'url' => url('/laptop/' . $topLaptop->slug)];
        }
        $topPc = DB::table('products')->where('active', 1)->where('type', 'may-ban')->orderBy('condition', 'desc')->select('slug', 'name')->first();
        if ($topPc) {
            $urls[] = ['label' => 'Chi tiết PC: ' . mb_substr($topPc->name, 0, 40), 'url' => url('/may-ban/' . $topPc->slug)];
        }
        $blog = DB::table('blogs')->where('active', 1)->orderBy('id', 'desc')->select('id', 'slug', 'title')->first();
        if ($blog) {
            $u = $this->safeRoute('laptop.blog.detail', [$blog->slug, $blog->id]);
            if ($u) $urls[] = ['label' => 'Bài viết: ' . mb_substr($blog->title, 0, 40), 'url' => $u];
        }
        return $urls;
    }

    public function loadSpeedReport()
    {
        $path = storage_path(self::SPEED_REPORT_FILE);
        if (!file_exists($path)) return null;
        $data = json_decode((string) file_get_contents($path), true);
        return is_array($data) ? $data : null;
    }

    public function saveSpeedReport(array $results, $userName)
    {
        $clean = [];
        foreach (array_slice($results, 0, 40) as $r) {
            $clean[] = [
                'label'  => mb_substr((string) ($r['label'] ?? ''), 0, 120),
                'url'    => mb_substr((string) ($r['url'] ?? ''), 0, 500),
                'status' => (int) ($r['status'] ?? 0),
                'ttfb'   => (float) ($r['ttfb'] ?? 0),
                'total'  => (float) ($r['total'] ?? 0),
                'bytes'  => (int) ($r['bytes'] ?? 0),
                'score'  => (int) ($r['score'] ?? 0),
                'issues' => array_slice(array_map(function ($i) { return mb_substr((string) $i, 0, 220); }, (array) ($r['issues'] ?? [])), 0, 25),
                'stats'  => array_map('intval', array_slice((array) ($r['stats'] ?? []), 0, 20)),
            ];
        }
        $data = ['tested_at' => now()->toDateTimeString(), 'tested_by' => $userName, 'results' => $clean];
        @file_put_contents(storage_path(self::SPEED_REPORT_FILE), json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return $data;
    }

    /* =========================================================================
     * 9. LỊCH SỬ KIỂM TRA ĐỊNH KỲ (snapshot)
     * ========================================================================= */
    public function snapshot($source = 'cron')
    {
        $sum = $this->summary();
        $merchant = app(MerchantFeedAuditService::class)->load();
        $pagesAvg = DB::table('site_audit_pages')->avg('score');

        $counts = [];
        foreach ($sum['checks'] as $k => $c) {
            if (empty($c['pending'])) $counts[$k] = (int) $c['count'];
        }
        if ($merchant) {
            foreach ($merchant['feeds'] as $fk => $f) {
                $counts['merchant.' . $fk] = (int) ($f['items_critical'] ?? 0);
            }
        }
        $counts['pages.bad'] = (int) DB::table('site_audit_pages')->where('score', '<', 50)->count();

        $id = DB::table('site_audit_snapshots')->insertGetId([
            'overall'    => $sum['overall'],
            'seo'        => $sum['groups']['seo'],
            'image'      => $sum['groups']['image'],
            'speed'      => $sum['groups']['speed'],
            'tech'       => $sum['groups']['tech'],
            'merchant'   => $merchant ? (int) $merchant['overall'] : null,
            'pages'      => $pagesAvg !== null ? (int) round($pagesAvg) : null,
            'counts'     => json_encode($counts),
            'source'     => $source,
            'created_at' => now(),
        ]);

        DB::table('site_audit_snapshots')->where('created_at', '<', now()->subDays(180))->delete();
        return $id;
    }

    public function history($limit = 30)
    {
        return DB::table('site_audit_snapshots')->orderBy('id', 'desc')->limit($limit)->get()->reverse()->values();
    }

    /**
     * So sánh số lỗi giữa 2 lần kiểm tra gần nhất
     */
    public function deltas()
    {
        $rows = DB::table('site_audit_snapshots')->orderBy('id', 'desc')->limit(2)->get();
        if ($rows->count() < 2) return [];
        $new = json_decode((string) $rows[0]->counts, true) ?: [];
        $old = json_decode((string) $rows[1]->counts, true) ?: [];
        $d = [];
        foreach ($new as $k => $v) {
            if (isset($old[$k]) && $old[$k] !== $v) $d[$k] = $v - $old[$k];
        }
        return $d;
    }

    /* =========================================================================
     * 8. DANH SÁCH CHI TIẾT CHO 1 CHECK
     * ========================================================================= */

    public function itemsFor($key)
    {
        if (strpos($key, 'seo.') === 0) {
            return $this->seoItems($key);
        }
        if (strpos($key, 'img.') === 0) {
            $report = $this->loadImageReport();
            return $report['lists'][$key] ?? [];
        }
        if (strpos($key, 'speed.') === 0) {
            $tpl = $this->templateReport();
            return $tpl[$key]['items'] ?? [];
        }
        if ($key === 'tech.checks') {
            return array_map(function ($t, $i) {
                return [
                    'id' => $i + 1,
                    'title' => $t['label'],
                    'meta' => strtoupper($t['status']) . ' — ' . $t['detail'] . ($t['fix'] ? ' | Khắc phục: ' . $t['fix'] : ''),
                    'edit_url' => null,
                    'view_url' => null,
                ];
            }, $this->technicalChecks(), array_keys($this->technicalChecks()));
        }
        return [];
    }
}
