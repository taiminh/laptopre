<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Các công cụ khắc phục SEO an toàn (có xem trước, sao lưu dữ liệu cũ, tạo chuyển hướng 301).
 */
class SeoFixService
{
    const SETTINGS_FILE = 'app/seo-settings.json';
    const BACKUP_DIR = 'app/seo-fix-backups';

    /* =========================================================================
     * CÀI ĐẶT SEO (lưu file JSON, không đụng bảng settings)
     * ========================================================================= */
    public static function settings()
    {
        $f = storage_path(self::SETTINGS_FILE);
        $d = is_file($f) ? json_decode((string) file_get_contents($f), true) : [];
        return array_merge(['product_redirect_301' => false, 'apply_redirects' => true], is_array($d) ? $d : []);
    }

    public static function setting($key, $default = null)
    {
        $s = self::settings();
        return array_key_exists($key, $s) ? $s[$key] : $default;
    }

    public static function saveSettings(array $values)
    {
        $s = array_merge(self::settings(), $values);
        @file_put_contents(storage_path(self::SETTINGS_FILE), json_encode($s, JSON_PRETTY_PRINT));
        Cache::forget('seo_redirect_map_v1');
        return $s;
    }

    /** Mã HTTP khi chuyển URL sản phẩm → URL cấu hình (mặc định 302 như cũ, bật 301 trong Admin) */
    public static function productRedirectStatus()
    {
        return self::setting('product_redirect_301', false) ? 301 : 302;
    }

    /* =========================================================================
     * SAO LƯU DỮ LIỆU TRƯỚC KHI SỬA
     * ========================================================================= */
    protected function backup($tool, array $rows)
    {
        if (empty($rows)) return null;
        $dir = storage_path(self::BACKUP_DIR);
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $file = $dir . '/' . date('Ymd-His') . '-' . $tool . '.json';
        @file_put_contents($file, json_encode(['tool' => $tool, 'at' => now()->toDateTimeString(), 'rows' => $rows], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        return basename($file);
    }

    public function backups()
    {
        $dir = storage_path(self::BACKUP_DIR);
        if (!is_dir($dir)) return [];
        $files = glob($dir . '/*.json') ?: [];
        rsort($files);
        return array_map(function ($f) {
            return ['name' => basename($f), 'size' => filesize($f), 'time' => date('d/m/Y H:i', filemtime($f))];
        }, array_slice($files, 0, 30));
    }

    protected function fitText($text, $max)
    {
        $text = trim(preg_replace('/\s+/u', ' ', (string) $text));
        if (mb_strlen($text) <= $max) return $text;
        $cut = mb_substr($text, 0, $max - 1);
        $sp = mb_strrpos($cut, ' ');
        return rtrim(mb_substr($cut, 0, $sp !== false && $sp > $max * 0.6 ? $sp : $max - 1), ' ,.;:-–|') . '…';
    }

    protected function plain($html)
    {
        return trim(preg_replace('/\s+/u', ' ', strip_tags(html_entity_decode(html_entity_decode((string) $html, ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8'))));
    }

    /* =========================================================================
     * 1. TẠO META DESCRIPTION CHO SẢN PHẨM THIẾU / QUÁ NGẮN
     * ========================================================================= */
    public function productDescCandidates($limit = 500)
    {
        $rows = DB::table('products')->where('active', 1)
            ->select('id', 'name', 'type', 'description', 'config_public_1', 'config_public_2', 'config_public_3', 'config_public_4', 'config_public_5')
            ->orderBy('id', 'desc')->get();
        $out = [];
        foreach ($rows as $p) {
            $cur = $this->plain($p->description);
            if (mb_strlen($cur) >= 70) continue;
            $out[] = [
                'id' => $p->id,
                'name' => $p->name,
                'current' => $cur,
                'proposed' => $this->buildProductDesc($p),
                'edit_url' => route('admin.product.edit', $p->id),
            ];
            if (count($out) >= $limit) break;
        }
        return $out;
    }

    public function buildProductDesc($p)
    {
        $name = trim(preg_replace('/\s+/u', ' ', (string) $p->name));
        $specs = [];
        for ($i = 1; $i <= 5; $i++) {
            $v = $this->plain($p->{'config_public_' . $i} ?? '');
            if ($v !== '' && mb_strlen($v) <= 40) $specs[] = $v;
        }
        $isComputer = in_array($p->type, ['laptop', 'may-ban', 'may-tinh-bang'], true);
        if ($specs) {
            $text = $name . ': ' . implode(', ', array_slice($specs, 0, 4)) . '. Chính hãng, giá tốt tại Thanh Hương Technology, bảo hành uy tín, trả góp 0%.';
        } elseif ($isComputer) {
            $text = 'Mua ' . $name . ' chính hãng, giá tốt tại Thanh Hương Technology. Bảo hành uy tín, trả góp 0%, giao nhanh toàn quốc.';
        } else {
            $text = $name . ' chính hãng, giá tốt tại Thanh Hương Technology (LaptopRe.vn). Bảo hành uy tín, giao hàng nhanh, hỗ trợ đổi trả.';
        }
        return $this->fitText($text, 158);
    }

    public function applyProductDesc(array $ids = null)
    {
        $cands = $this->productDescCandidates(5000);
        if ($ids !== null) {
            $set = array_flip(array_map('intval', $ids));
            $cands = array_values(array_filter($cands, function ($c) use ($set) { return isset($set[$c['id']]); }));
        }
        if (!$cands) return ['updated' => 0, 'backup' => null];
        $backup = $this->backup('product-description', array_map(function ($c) {
            return ['id' => $c['id'], 'description' => DB::table('products')->where('id', $c['id'])->value('description')];
        }, $cands));
        foreach ($cands as $c) {
            DB::table('products')->where('id', $c['id'])->update(['description' => $c['proposed'], 'updated_at' => now()]);
        }
        return ['updated' => count($cands), 'backup' => $backup];
    }

    /* =========================================================================
     * 2. TẠO TITLE / DESCRIPTION SEO CHO DANH MỤC THIẾU
     * ========================================================================= */
    protected function categoryPrefix($type, $name)
    {
        $map = ['laptop' => 'Laptop', 'may-ban' => 'Máy tính để bàn', 'man-hinh-may-tinh' => 'Màn hình', 'may-tinh-bang' => 'Máy tính bảng'];
        $p = $map[$type] ?? '';
        if ($p !== '' && mb_stripos($name, $p) === 0) return '';
        return $p !== '' ? $p . ' ' : '';
    }

    public function categoryCandidates($limit = 600)
    {
        $rows = DB::table('categories')->where('active', 1)
            ->where(function ($q) {
                $q->whereNull('title_seo')->orWhere('title_seo', '')
                  ->orWhereNull('description_seo')->orWhere('description_seo', '');
            })
            ->select('id', 'name', 'type', 'slug', 'title_seo', 'description_seo')
            ->orderBy('id', 'desc')->limit($limit)->get();
        $out = [];
        foreach ($rows as $c) {
            $full = trim($this->categoryPrefix($c->type, $c->name) . $c->name);
            $title = trim((string) $c->title_seo) !== '' ? null : $this->buildCategoryTitle($full);
            $desc = trim($this->plain($c->description_seo)) !== '' ? null : $this->fitText('Mua ' . $full . ' chính hãng, giá tốt tại Thanh Hương Technology (LaptopRe.vn): nhiều mẫu mới, bảo hành chính hãng, trả góp 0%, giao hàng toàn quốc.', 158);
            $out[] = [
                'id' => $c->id, 'name' => $c->name, 'slug' => $c->slug, 'type' => $c->type,
                'title' => $title, 'desc' => $desc,
                'edit_url' => route('admin.category.edit', $c->id),
            ];
        }
        return $out;
    }

    protected function buildCategoryTitle($full)
    {
        $t = $full . ' chính hãng, giá tốt | Thanh Hương';
        if (mb_strlen($t) <= 65) return $t;
        $t = $full . ' chính hãng | Thanh Hương';
        if (mb_strlen($t) <= 65) return $t;
        return $this->fitText($full, 65);
    }

    public function applyCategorySeo(array $ids = null)
    {
        $cands = $this->categoryCandidates(5000);
        if ($ids !== null) {
            $set = array_flip(array_map('intval', $ids));
            $cands = array_values(array_filter($cands, function ($c) use ($set) { return isset($set[$c['id']]); }));
        }
        if (!$cands) return ['updated' => 0, 'backup' => null];
        $backup = $this->backup('category-seo', array_map(function ($c) {
            $r = DB::table('categories')->where('id', $c['id'])->select('id', 'title_seo', 'description_seo')->first();
            return (array) $r;
        }, $cands));
        foreach ($cands as $c) {
            $upd = ['updated_at' => now()];
            if ($c['title']) $upd['title_seo'] = $c['title'];
            if ($c['desc']) $upd['description_seo'] = $c['desc'];
            DB::table('categories')->where('id', $c['id'])->update($upd);
        }
        return ['updated' => count($cands), 'backup' => $backup];
    }

    /* =========================================================================
     * 3. CHUẨN HOÁ SLUG SẢN PHẨM (VIẾT HOA / TRÙNG) + TỰ TẠO CHUYỂN HƯỚNG 301
     * ========================================================================= */
    public function slugCandidates()
    {
        // Ưu tiên giữ nguyên slug gốc cho sản phẩm đang hoạt động (active=1) có ID nhỏ nhất;
        // các bản ghi trùng phía sau sẽ được thêm hậu tố -id và chuyển hết về chữ thường.
        $products = DB::table('products')
            ->select('id', 'name', 'slug', 'type', 'active')
            ->orderByDesc('active')
            ->orderBy('id')
            ->get();

        $ownerByCleanSlug = [];
        $usedLower = [];
        foreach ($products as $p) {
            $raw = trim((string) $p->slug);
            if ($raw !== '') {
                $usedLower[mb_strtolower($raw)] = (int) $p->id;
            }
        }

        $out = [];
        foreach ($products as $p) {
            $slug = trim((string) $p->slug);
            $baseClean = Str::slug($slug !== '' ? $slug : (string) $p->name);
            if ($baseClean === '') {
                $baseClean = 'san-pham-' . $p->id;
            }

            $reasons = [];
            if ($slug === '') {
                $reasons[] = 'slug trống';
            } else {
                if (preg_match('/[A-Z]/', $slug)) {
                    $reasons[] = 'chứa chữ HOA → viết thường';
                }
                if (preg_match('/[^a-zA-Z0-9-]/', $slug)) {
                    $reasons[] = 'ký tự không hợp lệ';
                }
            }

            $new = $baseClean;
            if (!isset($ownerByCleanSlug[$baseClean])) {
                $ownerByCleanSlug[$baseClean] = (int) $p->id;
            } elseif ($ownerByCleanSlug[$baseClean] !== (int) $p->id) {
                $reasons[] = 'trùng slug với #' . $ownerByCleanSlug[$baseClean] . ' → thêm -' . $p->id;
                $new = $baseClean . '-' . $p->id;
            }

            // Đảm bảo slug mới chưa bị chiếm bởi bản ghi khác
            while (isset($usedLower[$new]) && $usedLower[$new] !== (int) $p->id) {
                $new .= '-' . $p->id;
            }

            if (empty($reasons) || $new === $slug) {
                continue;
            }

            // Chỉ báo cáo sản phẩm đang bật, hoặc sản phẩm tắt nhưng đang gây trùng slug với sản phẩm bật
            if (!$p->active && strpos(implode(',', $reasons), 'trùng slug') === false) {
                continue;
            }

            $usedLower[$new] = (int) $p->id;
            $out[] = [
                'id'       => (int) $p->id,
                'name'     => $p->name,
                'type'     => $p->type,
                'active'   => (int) $p->active,
                'old'      => $slug,
                'new'      => $new,
                'reason'   => implode(', ', $reasons),
                'edit_url' => route('admin.product.edit', $p->id),
            ];
        }
        return $out;
    }

    public function applySlugs(array $ids = null)
    {
        $cands = $this->slugCandidates();
        if ($ids !== null) {
            $set = array_flip(array_map('intval', $ids));
            $cands = array_values(array_filter($cands, function ($c) use ($set) { return isset($set[$c['id']]); }));
        }
        if (!$cands) return ['updated' => 0, 'redirects' => 0, 'backup' => null];
        $backup = $this->backup('product-slug', array_map(function ($c) {
            return ['id' => $c['id'], 'slug' => $c['old']];
        }, $cands));
        $redirects = 0;
        foreach ($cands as $c) {
            DB::table('products')->where('id', $c['id'])->update(['slug' => $c['new'], 'updated_at' => now()]);
            // Chỉ tạo redirect 301 khi đường dẫn thực sự đổi khác (không phân biệt hoa/thường)
            // VÀ không còn sản phẩm nào đang dùng slug cũ (tránh cướp URL của sản phẩm gốc khi tách trùng -id).
            if ($c['old'] !== '' && mb_strtolower($c['old']) !== mb_strtolower($c['new'])) {
                $stillUsed = DB::table('products')
                    ->whereRaw('BINARY LOWER(slug) = BINARY ?', [mb_strtolower($c['old'], 'UTF-8')])
                    ->exists();
                if (!$stillUsed) {
                    $prefix = in_array($c['type'], ['ram-laptop', 'ram-desktop', 'ssd', 'hang-thanh-ly'], true)
                        ? '/hang-thanh-ly/'
                        : '/' . $c['type'] . '/';
                    $from = $prefix . $c['old'];
                    $to = $prefix . $c['new'];
                    if (!DB::table('redirects')->where('from', $from)->exists()) {
                        DB::table('redirects')->insert(['from' => $from, 'to' => $to, 'created_at' => now(), 'updated_at' => now()]);
                        $redirects++;
                    }
                }
            }
        }
        Cache::forget('seo_redirect_map_v1');
        return ['updated' => count($cands), 'redirects' => $redirects, 'backup' => $backup];
    }

    /**
     * Tạo slug duy nhất, viết thường a-z0-9-, dài <= CONFIG_SLUG_TARGET ký tự cho 1 Config.
     * Nếu trùng với cấu hình/sản phẩm khác hoặc quá dài (> CONFIG_SLUG_MAX), tự gắn -{config_id} (hoặc hậu tố duy nhất).
     */
    public function makeUniqueConfigSlug($rawSlugOrName, $configId = null, $productId = null)
    {
        $clean = Str::slug((string) $rawSlugOrName);
        if ($clean === '') {
            $clean = $configId ? 'cau-hinh-' . $configId : 'cau-hinh';
        }

        $tooLong = strlen($clean) > self::CONFIG_SLUG_MAX;
        $dupConfig = DB::table('configs')
            ->whereRaw('BINARY LOWER(slug) = BINARY ?', [mb_strtolower($clean, 'UTF-8')])
            ->when($configId, function ($q) use ($configId) {
                $q->where('id', '!=', (int) $configId);
            })
            ->exists();

        $dupProduct = DB::table('products')
            ->where('active', 1)
            ->whereRaw('BINARY LOWER(slug) = BINARY ?', [mb_strtolower($clean, 'UTF-8')])
            ->when($productId, function ($q) use ($productId) {
                $q->where('id', '!=', (int) $productId);
            })
            ->exists();

        if (!$tooLong && !$dupConfig && !$dupProduct) {
            return $clean;
        }

        $suffix = $configId ? ('-' . (int) $configId) : ('-' . substr(md5(uniqid('', true)), 0, 6));
        $candidate = $this->cutSlug($clean, self::CONFIG_SLUG_TARGET - strlen($suffix)) . $suffix;

        $guard = 0;
        while ($guard++ < 5) {
            $exists = DB::table('configs')
                ->whereRaw('BINARY LOWER(slug) = BINARY ?', [mb_strtolower($candidate, 'UTF-8')])
                ->when($configId, function ($q) use ($configId) {
                    $q->where('id', '!=', (int) $configId);
                })
                ->exists();
            if (!$exists) {
                return $candidate;
            }
            $extra = $configId ? ('-' . $configId . '-' . $guard) : ('-' . $guard);
            $candidate = $this->cutSlug($clean, self::CONFIG_SLUG_TARGET - strlen($extra)) . $extra;
        }

        return $candidate;
    }

    /**
     * Tự chuẩn hoá slug của 1 model Config ngay sau khi lưu/tạo (kể cả từ sync sheet / copy / crawler).
     */
    public function normalizeSavedConfig($config)
    {
        if (!$config || empty($config->id)) {
            return;
        }
        $productId = DB::table('colors')->where('id', $config->color_id)->value('product_id');
        $oldSlug = (string) ($config->slug ?? '');
        $target = $this->makeUniqueConfigSlug($oldSlug !== '' ? $oldSlug : (string) $config->name, (int) $config->id, $productId ? (int) $productId : null);
        if ($target !== $oldSlug) {
            DB::table('configs')->where('id', $config->id)->update(['slug' => $target]);
            $config->slug = $target;
        }
    }

    /* =========================================================================
     * 3b. URL CẤU HÌNH (configs.slug) — TRÙNG / QUÁ DÀI / SAI KÝ TỰ
     *     URL sản phẩm trên web và sitemap = /{type}/{configs.slug}.
     *     Hậu tố duy nhất: -{config_id} (khuyên dùng) hoặc -{stt} (thứ tự cấu hình trong sản phẩm).
     * ========================================================================= */
    const CONFIG_SLUG_MAX = 100;     // Dài hơn mức này bị coi là URL quá dài (khớp SiteAuditService)
    const CONFIG_SLUG_TARGET = 90;   // Độ dài tối đa của slug mới (đã gồm hậu tố)

    protected function cutSlug($slug, $max)
    {
        if (strlen($slug) <= $max) return $slug;
        $c = substr($slug, 0, $max);
        $p = strrpos($c, '-');
        if ($p !== false && $p > $max * 0.6) $c = substr($c, 0, $p);
        return rtrim($c, '-');
    }

    protected function urlPrefixForType($type)
    {
        return in_array($type, ['ram-laptop', 'ram-desktop', 'ssd', 'hang-thanh-ly'], true) ? '/hang-thanh-ly/' : '/' . $type . '/';
    }

    /**
     * @param string $mode 'id' | 'stt'
     * @return array danh sách cấu hình cần sửa
     */
    public function configSlugCandidates($mode = 'id')
    {
        $mode = $mode === 'stt' ? 'stt' : 'id';
        $rows = DB::table('configs as cf')
            ->join('colors as c', 'c.id', '=', 'cf.color_id')
            ->join('products as p', 'p.id', '=', 'c.product_id')
            ->where('cf.active', 1)->where('p.active', 1)
            ->orderBy('cf.id')
            ->select('cf.id', 'cf.name', 'cf.slug', 'c.product_id', 'p.type', 'p.slug as product_slug')
            ->get();

        // Slug đang được dùng (không phân biệt hoa/thường) -> chủ sở hữu
        $used = [];
        foreach ($rows as $r) {
            $k = mb_strtolower(trim((string) $r->slug));
            if ($k !== '' && !isset($used[$k])) $used[$k] = (int) $r->id;
        }
        // Slug sản phẩm cũng chiếm URL (web tìm theo slug sản phẩm trước)
        $productSlugs = [];
        foreach (DB::table('products')->where('active', 1)->pluck('slug', 'id') as $pid => $ps) {
            $productSlugs[mb_strtolower(trim((string) $ps))] = (int) $pid;
        }

        $owner = [];      // clean slug (đã chuẩn hoá) -> config_id giữ slug
        $stt = [];
        $out = [];
        foreach ($rows as $r) {
            $pid = (int) $r->product_id;
            $stt[$pid] = ($stt[$pid] ?? 0) + 1;
            $old = trim((string) $r->slug);
            $clean = Str::slug($old !== '' ? $old : (string) $r->name);
            if ($clean === '') $clean = 'cau-hinh-' . $r->id;

            $reasons = [];
            if ($old === '') $reasons[] = 'slug trống';
            elseif ($clean !== $old) $reasons[] = preg_match('/[A-Z]/', $old) ? 'chứa chữ HOA' : 'ký tự không hợp lệ';

            $suffix = $mode === 'stt' ? '-' . $stt[$pid] : '-' . $r->id;
            $new = $clean;
            $needSuffix = false;

            if (strlen($clean) > self::CONFIG_SLUG_MAX) {
                $reasons[] = 'URL dài ' . strlen($clean) . ' ký tự (> ' . self::CONFIG_SLUG_MAX . ')';
                $needSuffix = true;
            }
            if (isset($owner[$clean]) && $owner[$clean] !== (int) $r->id) {
                $reasons[] = 'trùng với cấu hình #' . $owner[$clean];
                $needSuffix = true;
            }
            // Trùng với slug của 1 sản phẩm khác
            if (isset($productSlugs[$clean]) && $productSlugs[$clean] !== $pid) {
                $reasons[] = 'trùng slug sản phẩm #' . $productSlugs[$clean];
                $needSuffix = true;
            }

            if ($needSuffix) {
                $new = $this->cutSlug($clean, self::CONFIG_SLUG_TARGET - strlen($suffix)) . $suffix;
            }
            // Bảo đảm duy nhất tuyệt đối
            $guard = 0;
            while ($new !== $old && ((isset($used[$new]) && $used[$new] !== (int) $r->id) || (isset($owner[$new]) && $owner[$new] !== (int) $r->id) || (isset($productSlugs[$new]) && $productSlugs[$new] !== $pid)) && $guard++ < 3) {
                $new = $this->cutSlug($new, self::CONFIG_SLUG_TARGET - strlen('-' . $r->id)) . '-' . $r->id;
            }

            if (!$reasons || $new === $old) {
                $owner[$new] = $owner[$new] ?? (int) $r->id;
                continue;
            }
            $owner[$new] = (int) $r->id;
            $used[$new] = (int) $r->id;
            $out[] = [
                'id'       => (int) $r->id,
                'name'     => (string) $r->name,
                'type'     => (string) $r->type,
                'old'      => $old,
                'new'      => $new,
                'reason'   => implode(', ', $reasons),
                'edit_url' => route('admin.product.edit', $pid),
            ];
        }
        return $out;
    }

    public function applyConfigSlugs(array $ids = null, $mode = 'id')
    {
        $cands = $this->configSlugCandidates($mode);
        if ($ids !== null) {
            $set = array_flip(array_map('intval', $ids));
            $cands = array_values(array_filter($cands, function ($c) use ($set) { return isset($set[$c['id']]); }));
        }
        if (!$cands) return ['updated' => 0, 'redirects' => 0, 'backup' => null];

        $backup = $this->backup('config-slug', array_map(function ($c) {
            return ['id' => $c['id'], 'slug' => $c['old']];
        }, $cands));

        $redirects = 0;
        $fromSeen = [];
        foreach (array_chunk($cands, 200) as $chunk) {
            DB::transaction(function () use ($chunk, &$redirects, &$fromSeen) {
                foreach ($chunk as $c) {
                    DB::table('configs')->where('id', $c['id'])->update(['slug' => $c['new'], 'updated_at' => now()]);
                    if ($c['old'] === '' || isset($fromSeen[mb_strtolower($c['old'])])) continue;
                    $fromSeen[mb_strtolower($c['old'])] = true;
                    // Không tạo redirect nếu còn cấu hình khác đang dùng đúng slug cũ
                    if (DB::table('configs')->whereRaw('BINARY LOWER(slug) = BINARY ?', [mb_strtolower($c['old'], 'UTF-8')])->exists()) continue;
                    $prefix = $this->urlPrefixForType($c['type']);
                    foreach (['', '/en'] as $lang) {
                        $from = $lang . $prefix . $c['old'];
                        $to = $lang . $prefix . $c['new'];
                        if (!DB::table('redirects')->where('from', $from)->exists()) {
                            DB::table('redirects')->insert(['from' => $from, 'to' => $to, 'created_at' => now(), 'updated_at' => now()]);
                            $redirects++;
                        }
                    }
                }
            });
        }
        Cache::forget('seo_redirect_map_v1');
        return ['updated' => count($cands), 'redirects' => $redirects, 'backup' => $backup];
    }

    /* =========================================================================
     * 3c. ĐÁNH GIÁ TỰ SINH (không phải khách thật)
     * ========================================================================= */
    public function autoReviewCount()
    {
        try {
            return (int) DB::table('reviews')->where('is_auto', 1)->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function autoReviewRows($limit = 300)
    {
        return DB::table('reviews as r')
            ->leftJoin('configs as cf', 'cf.id', '=', 'r.config_id')
            ->where('r.is_auto', 1)
            ->orderByDesc('r.id')->limit($limit)
            ->select('r.id', 'r.name', 'r.description', 'r.review', 'r.created_at', 'cf.name as config_name')
            ->get();
    }

    public function applyDeleteAutoReviews(array $ids = null)
    {
        $q = DB::table('reviews')->where('is_auto', 1);
        if ($ids !== null) $q->whereIn('id', array_map('intval', $ids));
        $rows = $q->get();
        if ($rows->isEmpty()) return ['deleted' => 0, 'backup' => null];
        $backup = $this->backup('auto-reviews', $rows->map(function ($r) { return (array) $r; })->all());
        foreach (array_chunk($rows->pluck('id')->all(), 500) as $chunk) {
            DB::table('reviews')->whereIn('id', $chunk)->delete();
        }
        (new ReviewStatsService())->syncAll();
        return ['deleted' => $rows->count(), 'backup' => $backup];
    }

    /* =========================================================================
     * 3d. RÚT GỌN TIÊU ĐỀ SẢN PHẨM (> 65 KÝ TỰ)
     * ========================================================================= */
    protected function displayProductTitle($type, $name)
    {
        $needPrefix = ($type === 'laptop') && stripos(ltrim((string) $name), 'laptop') !== 0;
        return ($needPrefix ? 'Laptop ' : '') . trim((string) $name);
    }

    public function buildShortProductTitle($p)
    {
        $raw = trim(preg_replace('/\s+/u', ' ', (string) $p->name));
        $prefixLen = ($p->type === 'laptop' && stripos(ltrim($raw), 'laptop') !== 0) ? 7 : 0; // "Laptop "
        $maxNameLen = max(25, 65 - $prefixLen);

        $s = preg_replace('/\s*[-–|]\s*(mới\s*100%\s*(chính\s*hãng|nhập\s*khẩu)?|chính\s*hãng|like\s*new|nobox|1yrs?|bh\s*\d+t).*$/iu', '', $raw);
        $s = preg_replace('/\s*\((?:chính\s*hãng|mới\s*100%|like\s*new|nhập\s*khẩu)[^)]*\)/iu', '', (string) $s);
        $s = preg_replace('/\s*\/\s*/u', ' ', trim((string) $s));
        $s = trim(preg_replace('/\s+/u', ' ', (string) $s), " -–|/,");

        if ($s === '') {
            $s = $raw;
        }
        if (mb_strlen($s) > $maxNameLen) {
            $cut = mb_substr($s, 0, $maxNameLen);
            $sp = mb_strrpos($cut, ' ');
            $s = rtrim(mb_substr($cut, 0, ($sp !== false && $sp > $maxNameLen * 0.55) ? $sp : $maxNameLen), ' ,.;:-–|/+');
        }
        return $s !== '' ? $s : mb_substr($raw, 0, $maxNameLen);
    }

    public function productTitleCandidates($limit = 1000)
    {
        $rows = DB::table('products')
            ->where('active', 1)
            ->select('id', 'name', 'slug', 'type')
            ->orderBy('id', 'desc')
            ->get();

        $out = [];
        foreach ($rows as $p) {
            $disp = $this->displayProductTitle($p->type, $p->name);
            $len = mb_strlen($disp);
            if ($len <= 65) {
                continue;
            }
            $proposed = $this->buildShortProductTitle($p);
            if ($proposed === trim((string) $p->name)) {
                continue;
            }
            $out[] = [
                'id'       => (int) $p->id,
                'name'     => (string) $p->name,
                'type'     => (string) $p->type,
                'slug'     => (string) $p->slug,
                'len'      => $len,
                'display'  => $disp,
                'proposed' => $proposed,
                'edit_url' => route('admin.product.edit', $p->id),
            ];
            if (count($out) >= $limit) {
                break;
            }
        }
        return $out;
    }

    public function applyProductTitle(array $ids = null, array $customMap = [])
    {
        $cands = $this->productTitleCandidates(5000);
        if ($ids !== null) {
            $set = array_flip(array_map('intval', $ids));
            $cands = array_values(array_filter($cands, function ($c) use ($set) { return isset($set[$c['id']]); }));
        }
        if (!$cands) return ['updated' => 0, 'backup' => null];

        $backup = $this->backup('product-title', array_map(function ($c) {
            return ['id' => $c['id'], 'name' => $c['name']];
        }, $cands));

        $updated = 0;
        foreach ($cands as $c) {
            $newName = isset($customMap[$c['id']]) ? trim((string) $customMap[$c['id']]) : $c['proposed'];
            $newName = preg_replace('/\s+/u', ' ', $newName);
            if ($newName === '' || $newName === $c['name']) {
                continue;
            }
            DB::table('products')->where('id', $c['id'])->update([
                'name'       => mb_substr($newName, 0, 250),
                'updated_at' => now(),
            ]);
            $updated++;
        }
        return ['updated' => $updated, 'backup' => $backup];
    }

    /* =========================================================================
     * 3e. ĐỔI TÊN PHÂN BIỆT HOẶC TẮT SẢN PHẨM TRÙNG TÊN
     * ========================================================================= */
    public function productDupNameCandidates()
    {
        $rows = DB::table('products')
            ->where('active', 1)
            ->select('id', 'name', 'slug', 'type', 'config_public_1', 'config_public_2')
            ->orderBy('id', 'asc')
            ->get();

        $groups = [];
        $usedLower = [];
        foreach ($rows as $p) {
            $k = mb_strtolower(trim((string) $p->name));
            $usedLower[$k] = true;
            $groups[$k][] = $p;
        }

        $out = [];
        foreach ($groups as $list) {
            if (count($list) < 2) {
                continue;
            }
            $ids = implode(', #', array_map(function ($x) { return $x->id; }, $list));
            foreach ($list as $idx => $p) {
                $baseName = trim((string) $p->name);
                if ($idx === 0) {
                    // Bản ghi đầu tiên vẫn hiện trong danh sách để Admin thấy cặp trùng, nhưng đề xuất giữ nguyên hoặc thêm specs
                    $spec = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($p->config_public_1 ?: $p->config_public_2 ?: ''))));
                    $candName = $baseName;
                    if ($spec !== '' && mb_stripos($baseName, $spec) === false) {
                        $candName = $baseName . ' (' . $spec . ')';
                    }
                } else {
                    $specs = array_filter([
                        trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($p->config_public_1 ?? '')))),
                        trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($p->config_public_2 ?? '')))),
                    ]);
                    $suffix = !empty($specs) ? implode(' ', array_slice($specs, 0, 2)) : ('Bản #' . $p->id);
                    $candName = $baseName . ' (' . $suffix . ')';
                    $candKey = mb_strtolower($candName);
                    if (isset($usedLower[$candKey])) {
                        $candName = $baseName . ' (Mã #' . $p->id . ')';
                    }
                    $usedLower[mb_strtolower($candName)] = true;
                }

                $out[] = [
                    'id'          => (int) $p->id,
                    'name'        => $baseName,
                    'type'        => (string) $p->type,
                    'slug'        => (string) $p->slug,
                    'is_primary'  => ($idx === 0),
                    'group_ids'   => $ids,
                    'proposed'    => $candName,
                    'edit_url'    => route('admin.product.edit', $p->id),
                ];
            }
        }
        return $out;
    }

    public function applyProductDupName(array $ids = null, array $customMap = [])
    {
        $cands = $this->productDupNameCandidates();
        if ($ids !== null) {
            $set = array_flip(array_map('intval', $ids));
            $cands = array_values(array_filter($cands, function ($c) use ($set) { return isset($set[$c['id']]); }));
        } else {
            // Sửa tất cả: chỉ đổi tên các bản ghi trùng phía sau, giữ nguyên sản phẩm gốc đầu tiên
            $cands = array_values(array_filter($cands, function ($c) { return empty($c['is_primary']); }));
        }
        if (!$cands) return ['updated' => 0, 'backup' => null];

        $backup = $this->backup('product-dup-name', array_map(function ($c) {
            return ['id' => $c['id'], 'name' => $c['name']];
        }, $cands));

        $updated = 0;
        foreach ($cands as $c) {
            $newName = isset($customMap[$c['id']]) ? trim((string) $customMap[$c['id']]) : $c['proposed'];
            $newName = preg_replace('/\s+/u', ' ', $newName);
            if ($newName === '' || $newName === $c['name']) {
                continue;
            }
            DB::table('products')->where('id', $c['id'])->update([
                'name'       => mb_substr($newName, 0, 250),
                'updated_at' => now(),
            ]);
            $updated++;
        }
        return ['updated' => $updated, 'backup' => $backup];
    }

    public function deactivateProducts(array $ids)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) return ['updated' => 0, 'backup' => null];

        $rows = DB::table('products')->whereIn('id', $ids)->select('id', 'name', 'active')->get();
        if ($rows->isEmpty()) return ['updated' => 0, 'backup' => null];

        $backup = $this->backup('deactivate-products', $rows->map(function ($r) { return (array) $r; })->all());
        DB::table('products')->whereIn('id', $ids)->update(['active' => 0, 'updated_at' => now()]);
        return ['updated' => $rows->count(), 'backup' => $backup];
    }

    /* =========================================================================
     * 3f. BÀI VIẾT THIẾU HEADER SEO / MÔ TẢ & CHỨA H1 TRONG NỘI DUNG
     * ========================================================================= */
    public function blogMetaCandidates($limit = 500)
    {
        $rows = DB::table('blogs')->where('active', 1)
            ->select('id', 'title', 'slug', 'header', 'description', 'detail')
            ->orderBy('id', 'desc')
            ->get();

        $out = [];
        foreach ($rows as $b) {
            $missHeader = trim((string) $b->header) === '';
            $missDesc   = $this->plain($b->description) === '';
            if (!$missHeader && !$missDesc) {
                continue;
            }
            $plainDetail = $this->plain($b->detail);
            $descText = $missDesc
                ? $this->fitText(trim((string) $b->title) . ($plainDetail !== '' ? ' — ' . $plainDetail : ''), 158)
                : $this->fitText($this->plain($b->description), 158);
            $titleSeo = $this->fitText(trim((string) $b->title), 65);
            $headerHtml = '<title>' . htmlspecialchars($titleSeo, ENT_QUOTES, 'UTF-8') . "</title>\n"
                . '<meta name="description" content="' . htmlspecialchars($descText, ENT_QUOTES, 'UTF-8') . '" />';

            $missLabels = [];
            if ($missHeader) $missLabels[] = 'Header SEO';
            if ($missDesc) $missLabels[] = 'Mô tả';

            $out[] = [
                'id'          => (int) $b->id,
                'title'       => (string) $b->title,
                'miss_labels' => $missLabels,
                'header'      => $missHeader ? $headerHtml : null,
                'description' => $missDesc ? $descText : null,
                'proposed'    => $missDesc ? $descText : $titleSeo,
                'edit_url'    => route('admin.blog.edit', $b->id),
            ];
            if (count($out) >= $limit) {
                break;
            }
        }
        return $out;
    }

    public function applyBlogMeta(array $ids = null)
    {
        $cands = $this->blogMetaCandidates(1000);
        if ($ids !== null) {
            $set = array_flip(array_map('intval', $ids));
            $cands = array_values(array_filter($cands, function ($c) use ($set) { return isset($set[$c['id']]); }));
        }
        if (!$cands) return ['updated' => 0, 'backup' => null];

        $backup = $this->backup('blog-meta', array_map(function ($c) {
            $r = DB::table('blogs')->where('id', $c['id'])->select('id', 'header', 'description')->first();
            return (array) $r;
        }, $cands));

        foreach ($cands as $c) {
            $upd = ['updated_at' => now()];
            if ($c['header'] !== null) $upd['header'] = $c['header'];
            if ($c['description'] !== null) $upd['description'] = $c['description'];
            DB::table('blogs')->where('id', $c['id'])->update($upd);
        }
        return ['updated' => count($cands), 'backup' => $backup];
    }

    public function blogH1Candidates()
    {
        $rows = DB::table('blogs')->where('active', 1)
            ->where('detail', 'like', '%<h1%')
            ->select('id', 'title', 'slug', 'detail')
            ->orderBy('id', 'desc')
            ->get();

        $out = [];
        foreach ($rows as $b) {
            $n = preg_match_all('/<h1\b/i', (string) $b->detail);
            if ($n > 0) {
                $out[] = [
                    'id'       => (int) $b->id,
                    'title'    => (string) $b->title,
                    'count_h1' => (int) $n,
                    'edit_url' => route('admin.blog.edit', $b->id),
                ];
            }
        }
        return $out;
    }

    public function applyBlogH1(array $ids = null)
    {
        $cands = $this->blogH1Candidates();
        if ($ids !== null) {
            $set = array_flip(array_map('intval', $ids));
            $cands = array_values(array_filter($cands, function ($c) use ($set) { return isset($set[$c['id']]); }));
        }
        if (!$cands) return ['updated' => 0, 'backup' => null];

        $backup = $this->backup('blog-h1', array_map(function ($c) {
            $r = DB::table('blogs')->where('id', $c['id'])->select('id', 'detail')->first();
            return (array) $r;
        }, $cands));

        foreach ($cands as $c) {
            $detail = (string) DB::table('blogs')->where('id', $c['id'])->value('detail');
            $fixed = preg_replace('/<(\/?)h1\b([^>]*)>/i', '<$1h2$2>', $detail);
            DB::table('blogs')->where('id', $c['id'])->update(['detail' => $fixed, 'updated_at' => now()]);
        }
        return ['updated' => count($cands), 'backup' => $backup];
    }

    /* =========================================================================
     * 3g. TỰ ĐỘNG ĐIỀN THẺ ALT THEO TÊN TRANG CHO ẢNH TRONG NỘI DUNG DB
     * ========================================================================= */
    public function contentImgAltCandidates($limit = 500)
    {
        $out = [];

        // 1. Mô tả cấu hình sản phẩm (configs.long_param)
        $cfgRows = DB::table('configs as cf')
            ->join('colors as c', 'c.id', '=', 'cf.color_id')
            ->join('products as p', 'p.id', '=', 'c.product_id')
            ->where('cf.active', 1)->where('p.active', 1)
            ->where('cf.long_param', 'like', '%<img%')
            ->select('cf.id', 'cf.name as config_name', 'cf.slug', 'cf.long_param', 'p.name as product_name', 'p.type', 'p.id as product_id')
            ->orderBy('cf.id', 'desc')
            ->get();

        foreach ($cfgRows as $r) {
            $cnt = \App\Support\HtmlImageAltHelper::countMissingAlt($r->long_param);
            if ($cnt <= 0) continue;
            $pageName = trim((string) ($r->product_name ?: $r->config_name));
            $out[] = [
                'uid'       => 'config:' . $r->id,
                'table'     => 'configs',
                'record_id' => (int) $r->id,
                'title'     => 'Sản phẩm: ' . $pageName,
                'page_name' => $pageName,
                'missing'   => $cnt,
                'proposed'  => $pageName,
                'edit_url'  => route('admin.config.edit', $r->id),
                'view_url'  => $this->safeFrontUrl($r->type, $r->slug),
            ];
            if (count($out) >= $limit) return $out;
        }

        // 2. Bài viết tin tức (blogs.detail)
        $blogRows = DB::table('blogs')->where('active', 1)
            ->where('detail', 'like', '%<img%')
            ->select('id', 'title', 'slug', 'detail')
            ->orderBy('id', 'desc')
            ->get();

        foreach ($blogRows as $b) {
            $cnt = \App\Support\HtmlImageAltHelper::countMissingAlt($b->detail);
            if ($cnt <= 0) continue;
            $out[] = [
                'uid'       => 'blog:' . $b->id,
                'table'     => 'blogs',
                'record_id' => (int) $b->id,
                'title'     => 'Bài viết: ' . $b->title,
                'page_name' => (string) $b->title,
                'missing'   => $cnt,
                'proposed'  => (string) $b->title,
                'edit_url'  => route('admin.blog.edit', $b->id),
                'view_url'  => $this->safeBlogUrl($b->slug, $b->id),
            ];
            if (count($out) >= $limit) return $out;
        }

        // 3. Chính sách / FAQ (policies.answer)
        $polRows = DB::table('policies')->where('type', 'active')
            ->where('answer', 'like', '%<img%')
            ->select('id', 'question', 'slug', 'answer')
            ->orderBy('id', 'desc')
            ->get();

        foreach ($polRows as $pol) {
            $cnt = \App\Support\HtmlImageAltHelper::countMissingAlt($pol->answer);
            if ($cnt <= 0) continue;
            $out[] = [
                'uid'       => 'policy:' . $pol->id,
                'table'     => 'policies',
                'record_id' => (int) $pol->id,
                'title'     => 'Chính sách: ' . strip_tags((string) $pol->question),
                'page_name' => strip_tags((string) $pol->question),
                'missing'   => $cnt,
                'proposed'  => strip_tags((string) $pol->question),
                'edit_url'  => route('admin.policy.edit', $pol->id),
                'view_url'  => $pol->slug ? url('/cau-hoi-thuong-gap/' . $pol->slug) : null,
            ];
            if (count($out) >= $limit) return $out;
        }

        return $out;
    }

    public function applyContentImgAlt(array $uids = null, array $customMap = [])
    {
        $cands = $this->contentImgAltCandidates(1500);
        if ($uids !== null) {
            $set = array_flip(array_map('strval', $uids));
            $cands = array_values(array_filter($cands, function ($c) use ($set) { return isset($set[$c['uid']]); }));
        }
        if (!$cands) return ['updated' => 0, 'backup' => null];

        $backupRows = [];
        foreach ($cands as $c) {
            if ($c['table'] === 'configs') {
                $backupRows[] = ['uid' => $c['uid'], 'long_param' => DB::table('configs')->where('id', $c['record_id'])->value('long_param')];
            } elseif ($c['table'] === 'blogs') {
                $backupRows[] = ['uid' => $c['uid'], 'detail' => DB::table('blogs')->where('id', $c['record_id'])->value('detail')];
            } else {
                $backupRows[] = ['uid' => $c['uid'], 'answer' => DB::table('policies')->where('id', $c['record_id'])->value('answer')];
            }
        }
        $backup = $this->backup('content-img-alt', $backupRows);

        $updated = 0;
        foreach ($cands as $c) {
            $title = isset($customMap[$c['uid']]) && trim((string) $customMap[$c['uid']]) !== ''
                ? trim((string) $customMap[$c['uid']])
                : $c['page_name'];

            if ($c['table'] === 'configs') {
                $html = (string) DB::table('configs')->where('id', $c['record_id'])->value('long_param');
                $newHtml = \App\Support\HtmlImageAltHelper::ensureAlt($html, $title);
                if ($newHtml !== $html) {
                    DB::table('configs')->where('id', $c['record_id'])->update(['long_param' => $newHtml, 'updated_at' => now()]);
                    $updated++;
                }
            } elseif ($c['table'] === 'blogs') {
                $html = (string) DB::table('blogs')->where('id', $c['record_id'])->value('detail');
                $newHtml = \App\Support\HtmlImageAltHelper::ensureAlt($html, $title);
                if ($newHtml !== $html) {
                    DB::table('blogs')->where('id', $c['record_id'])->update(['detail' => $newHtml, 'updated_at' => now()]);
                    $updated++;
                }
            } else {
                $html = (string) DB::table('policies')->where('id', $c['record_id'])->value('answer');
                $newHtml = \App\Support\HtmlImageAltHelper::ensureAlt($html, $title);
                if ($newHtml !== $html) {
                    DB::table('policies')->where('id', $c['record_id'])->update(['answer' => $newHtml, 'updated_at' => now()]);
                    $updated++;
                }
            }
        }
        return ['updated' => $updated, 'backup' => $backup];
    }

    /* =========================================================================
     * 3h. KHÔI PHỤC ẢNH ĐẠI DIỆN SẢN PHẨM (TỪ ĐƯỜNG DẪN SHARD/.WEBP HOẶC GALLERY)
     * ========================================================================= */
    public function recoverProductImages(array $ids = null)
    {
        $audit = app(SiteAuditService::class);
        $list = $audit->itemsFor('img.product_avatar_missing');
        if ($ids !== null) {
            $set = array_flip(array_map('intval', $ids));
            $list = array_values(array_filter($list, function ($i) use ($set) { return isset($set[(int) ($i['id'] ?? 0)]); }));
        }

        $updated = 0;
        $backupRows = [];
        foreach ($list as $it) {
            $pid = (int) ($it['id'] ?? 0);
            if ($pid <= 0) continue;
            $prod = DB::table('products')->where('id', $pid)->select('id', 'picture')->first();
            if (!$prod) continue;

            $foundRel = $audit->resolveExistingUpload($prod->picture);
            if (!$foundRel) continue;

            $backupRows[] = ['id' => $pid, 'picture' => $prod->picture];
            DB::table('products')->where('id', $pid)->update(['picture' => $foundRel, 'updated_at' => now()]);
            $updated++;
        }

        $backup = $this->backup('recover-product-images', $backupRows);
        $audit->pruneResolvedMissingImages();
        return ['updated' => $updated, 'backup' => $backup];
    }

    public function useGalleryAvatar(array $ids)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) return ['updated' => 0, 'backup' => null];

        $audit = app(SiteAuditService::class);
        $updated = 0;
        $backupRows = [];
        foreach ($ids as $pid) {
            $gal = $audit->findValidGalleryPictureForProduct($pid);
            if (!$gal) continue;
            $oldPic = DB::table('products')->where('id', $pid)->value('picture');
            $backupRows[] = ['id' => $pid, 'picture' => $oldPic];
            DB::table('products')->where('id', $pid)->update(['picture' => $gal, 'updated_at' => now()]);
            $updated++;
        }

        $backup = $this->backup('use-gallery-avatar', $backupRows);
        $audit->pruneResolvedMissingImages();
        return ['updated' => $updated, 'backup' => $backup];
    }

    protected function safeFrontUrl($type, $slug)
    {
        if (!$slug) return null;
        return url($this->urlPrefixForType($type) . $slug);
    }

    protected function safeBlogUrl($slug, $id)
    {
        try {
            return route('laptop.blog.detail', [$slug, $id]);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /* =========================================================================
     * 4. ROBOTS.TXT
     * ========================================================================= */
    public function robotsCurrent()
    {
        $f = public_path('robots.txt');
        return is_file($f) ? (string) file_get_contents($f) : '';
    }

    public function robotsRecommended()
    {
        $base = rtrim(config('app.url'), '/');
        return "User-agent: *\n"
            . "Allow: /\n"
            . "Disallow: /admin\n"
            . "Disallow: /login\n"
            . "Disallow: /gio-hang\n"
            . "Disallow: /en/gio-hang\n"
            . "Disallow: /cart/\n"
            . "Disallow: /dat-hang-thanh-cong\n"
            . "Disallow: /en/dat-hang-thanh-cong\n"
            . "Disallow: /lich-su-mua-hang\n"
            . "Disallow: /tim-kiem\n"
            . "Disallow: /en/tim-kiem\n"
            . "Disallow: /crawl-compare\n"
            . "Disallow: /crawl-detail\n"
            . "Disallow: /laravel-filemanager\n"
            . "Disallow: /*?sort=\n"
            . "Disallow: /*&sort=\n"
            . "\n"
            . "Sitemap: {$base}/sitemap.xml\n";
    }

    public function saveRobots($content)
    {
        $f = public_path('robots.txt');
        $this->backup('robots', [['content' => $this->robotsCurrent()]]);
        $content = str_replace("\r\n", "\n", (string) $content);
        return @file_put_contents($f, rtrim($content) . "\n") !== false;
    }

    /* =========================================================================
     * 5. CHUYỂN HƯỚNG 301 (áp dụng thực tế ngoài website)
     * ========================================================================= */
    public static function redirectMap()
    {
        return Cache::remember('seo_redirect_map_v1', 600, function () {
            $map = [];
            try {
                foreach (DB::table('redirects')->select('from', 'to')->get() as $r) {
                    $from = self::normalizePath($r->from);
                    if ($from !== '' && trim((string) $r->to) !== '') {
                        $map[$from] = trim((string) $r->to);
                    }
                }
            } catch (\Throwable $e) {
            }
            return $map;
        });
    }

    public static function normalizePath($url)
    {
        $path = (string) parse_url(trim((string) $url), PHP_URL_PATH);
        $path = '/' . trim(rawurldecode($path), '/');
        return mb_strtolower($path);
    }

    public function redirectCount()
    {
        try {
            return (int) DB::table('redirects')->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }
}
