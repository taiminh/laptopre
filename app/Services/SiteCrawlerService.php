<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Thu thập danh sách URL từ sitemap của chính website & quét định kỳ từng trang.
 */
class SiteCrawlerService
{
    const URL_CACHE_FILE = 'app/site-audit-urls.json';
    const URL_CACHE_TTL = 21600; // 6 giờ

    protected $analyzer;

    public function __construct(PageSeoAnalyzer $analyzer)
    {
        $this->analyzer = $analyzer;
    }

    /**
     * Các trang quan trọng luôn được ưu tiên quét
     */
    public function keyPaths()
    {
        return [
            '/' => 'Trang chủ',
            '/laptop-moi' => 'Laptop mới',
            '/laptop-cu' => 'Laptop cũ',
            '/may-ban' => 'Máy bàn (PC)',
            '/phu-kien' => 'Phụ kiện',
            '/man-hinh-may-tinh' => 'Màn hình',
            '/tin-tuc' => 'Tin tức',
            '/cau-hoi-thuong-gap' => 'Chính sách & FAQ',
            '/en' => 'Trang chủ (EN)',
        ];
    }

    /**
     * Toàn bộ URL (path) từ sitemap.xml của website, cache 6 giờ.
     * @return array [['path' => '/laptop/abc', 'label' => '...', 'group' => 'product'], ...]
     */
    public function allPaths($refresh = false)
    {
        $file = storage_path(self::URL_CACHE_FILE);
        if (!$refresh && is_file($file) && (time() - filemtime($file)) < self::URL_CACHE_TTL) {
            $data = json_decode((string) file_get_contents($file), true);
            if (is_array($data) && !empty($data)) return $data;
        }

        @set_time_limit(300);
        $list = [];
        foreach ($this->keyPaths() as $p => $label) {
            $list[$p] = ['path' => $p, 'label' => $label, 'group' => 'key'];
        }

        $ctrl = app(\App\Http\Controllers\Laptop\SitemapController::class);
        foreach (['page' => 'page', 'category' => 'category', 'product' => 'product', 'product2' => 'product', 'blog' => 'blog', 'policy' => 'policy'] as $method => $group) {
            try {
                $resp = $ctrl->$method();
                $xml = method_exists($resp, 'getContent') ? (string) $resp->getContent() : (string) $resp;
                if (preg_match_all('#<loc>\s*(.*?)\s*</loc>#is', $xml, $mm)) {
                    foreach ($mm[1] as $loc) {
                        $loc = html_entity_decode(trim(str_replace(['<![CDATA[', ']]>'], '', $loc)), ENT_QUOTES, 'UTF-8');
                        $path = '/' . trim((string) parse_url($loc, PHP_URL_PATH), '/');
                        $q = (string) parse_url($loc, PHP_URL_QUERY);
                        if ($q !== '') $path .= '?' . $q;
                        if (!isset($list[$path])) {
                            $list[$path] = ['path' => $path, 'label' => null, 'group' => $group];
                        }
                    }
                }
            } catch (\Throwable $e) {
                // Bỏ qua sitemap lỗi, vẫn tiếp tục các sitemap khác
            }
        }

        $data = array_values($list);
        @file_put_contents($file, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return $data;
    }

    /**
     * Lấy lô URL tiếp theo cần quét: trang quan trọng → trang chưa quét → trang quét lâu nhất
     */
    public function nextBatch($limit = 30, $group = null)
    {
        $all = $this->allPaths();
        if ($group) {
            $all = array_values(array_filter($all, function ($r) use ($group) {
                return $r['group'] === $group || ($group === 'key' && $r['group'] === 'key');
            }));
        }

        $checked = DB::table('site_audit_pages')->pluck('checked_at', 'url_hash')->all();
        $rows = [];
        foreach ($all as $r) {
            $h = PageSeoAnalyzer::keyFor($r['path']);
            $r['checked_at'] = $checked[$h] ?? null;
            $r['prio'] = $r['group'] === 'key' ? 0 : ($r['checked_at'] ? 2 : 1);
            $rows[] = $r;
        }
        usort($rows, function ($a, $b) {
            if ($a['prio'] !== $b['prio']) return $a['prio'] <=> $b['prio'];
            return strcmp((string) $a['checked_at'], (string) $b['checked_at']);
        });

        // Trang quan trọng đã quét trong 12 giờ qua thì bỏ qua để nhường lượt
        $rows = array_values(array_filter($rows, function ($r) {
            return !($r['group'] === 'key' && $r['checked_at'] && strtotime($r['checked_at']) > time() - 43200);
        }));

        return array_slice($rows, 0, max(1, (int) $limit));
    }

    /**
     * Quét từ CLI / cron (dùng HTTP thật). $base để đổi tên miền khi chạy local (vd http://127.0.0.1:8000)
     */
    public function crawl($limit = 100, $base = null, callable $progress = null)
    {
        $base = rtrim($base ?: config('app.url'), '/');
        $batch = $this->nextBatch($limit);
        $done = [];

        foreach ($batch as $r) {
            $url = $base . $r['path'];
            $metrics = $this->fetchMetrics($url);
            $saved = $this->analyzer->storeResult($url, $r['label'], $metrics, 'cron');
            $done[] = $saved;
            if ($progress) $progress($r['path'], $saved);
        }
        return $done;
    }

    public function fetchMetrics($url)
    {
        $stats = ['ttfb' => 0.0];
        $t0 = microtime(true);
        try {
            $client = new \GuzzleHttp\Client([
                'verify' => false,
                'timeout' => 60,
                'http_errors' => false,
                'allow_redirects' => ['max' => 5, 'track_redirects' => true],
                'headers' => ['User-Agent' => 'LaptopRe-SiteAudit/1.0 (+admin seo checker)'],
            ]);
            $resp = $client->get($url, [
                'on_stats' => function (\GuzzleHttp\TransferStats $s) use (&$stats) {
                    $h = $s->getHandlerStats();
                    $stats['ttfb'] = isset($h['starttransfer_time']) ? (float) $h['starttransfer_time'] : (float) $s->getTransferTime();
                },
            ]);

            $html = (string) $resp->getBody();
            $metrics = $this->analyzer->extractFromHtml($html);
            $history = $resp->getHeaderLine('X-Guzzle-Redirect-History');
            $metrics['status'] = $resp->getStatusCode();
            $metrics['ttfb'] = $stats['ttfb'] ?: (microtime(true) - $t0);
            $metrics['bytes'] = strlen($html);
            $metrics['redirected'] = $history !== '';
            $finals = $history !== '' ? array_map('trim', explode(',', $history)) : [];
            $metrics['final_url'] = $finals ? end($finals) : $url;
            return $metrics;
        } catch (\Throwable $e) {
            return ['status' => 0, 'ttfb' => microtime(true) - $t0, 'bytes' => 0, 'error' => $e->getMessage()];
        }
    }

    /**
     * Thống kê tổng hợp cho trang Admin
     */
    public function stats()
    {
        $row = DB::table('site_audit_pages')->selectRaw("
            COUNT(*) as total,
            AVG(score) as avg_score,
            SUM(CASE WHEN score < 50 THEN 1 ELSE 0 END) as bad,
            SUM(CASE WHEN score >= 50 AND score < 80 THEN 1 ELSE 0 END) as mid,
            SUM(CASE WHEN score >= 80 THEN 1 ELSE 0 END) as good,
            SUM(CASE WHEN critical_count > 0 THEN 1 ELSE 0 END) as with_critical,
            AVG(ttfb_ms) as avg_ttfb,
            AVG(html_kb) as avg_kb,
            MAX(checked_at) as last_checked
        ")->first();

        $totalUrls = count($this->allPaths());

        return [
            'total'         => (int) ($row->total ?? 0),
            'sitemap_total' => $totalUrls,
            'avg_score'     => (int) round($row->avg_score ?? 0),
            'bad'           => (int) ($row->bad ?? 0),
            'mid'           => (int) ($row->mid ?? 0),
            'good'          => (int) ($row->good ?? 0),
            'with_critical' => (int) ($row->with_critical ?? 0),
            'avg_ttfb'      => (int) round($row->avg_ttfb ?? 0),
            'avg_kb'        => (int) round($row->avg_kb ?? 0),
            'last_checked'  => $row->last_checked ?? null,
        ];
    }

    /**
     * Thống kê theo từng mã lỗi trên toàn bộ trang đã quét
     */
    public function issueBreakdown()
    {
        $counts = [];
        DB::table('site_audit_pages')->select('issues', 'page_type')->orderBy('id')->chunk(1000, function ($rows) use (&$counts) {
            foreach ($rows as $r) {
                foreach ((array) json_decode((string) $r->issues, true) as $i) {
                    $c = $i['code'] ?? 'unknown';
                    if (!isset($counts[$c])) $counts[$c] = ['code' => $c, 'severity' => $i['severity'] ?? 'info', 'pages' => 0, 'types' => []];
                    $counts[$c]['pages']++;
                    $counts[$c]['types'][$r->page_type] = ($counts[$c]['types'][$r->page_type] ?? 0) + 1;
                }
            }
        });
        $order = ['critical' => 0, 'warning' => 1, 'info' => 2];
        usort($counts, function ($a, $b) use ($order) {
            if ($order[$a['severity']] !== $order[$b['severity']]) return $order[$a['severity']] <=> $order[$b['severity']];
            return $b['pages'] <=> $a['pages'];
        });
        return $counts;
    }
}
