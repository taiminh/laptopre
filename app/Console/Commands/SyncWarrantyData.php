<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Model\Url;
use App\Model\WarrantyBrand;
use App\Model\WarrantyCenter;

class SyncWarrantyData extends Command
{
    /**
     * Tên command chạy: php artisan warranty:sync
     */
    protected $signature = 'warranty:sync';
    protected $description = 'Đồng bộ dữ liệu trung tâm bảo hành từ các URL trong bảng urls';

    /**
     * Mảng các hãng - key là slug trên URL thegioididong, value là tên hiển thị
     * (khớp với cột type trong bảng urls)
     */
    private $brands = [
        'lenovo'    => 'Lenovo',
        'asus'      => 'ASUS',
        'hp-compaq' => 'HP',
        'msi'       => 'MSI',
        'dell'      => 'Dell',
        'acer'      => 'Acer',
        'apple'     => 'Apple',
        'microsoft' => 'Microsoft',
        'lg'        => 'LG',
        'samsung'   => 'Samsung',
    ];

    public function handle()
    {
        $start = now();

        $count = 0;
        foreach ($this->brands as $slug => $name) {
            try {
                $this->syncBrand($slug, $name);
                $count++;
            } catch (\Exception $e) {
                Log::error("Sync {$name} that bai: " . $e->getMessage());
                $this->error("X {$name}: " . $e->getMessage());
            }
        }

        $this->info("\n=== Hoan tat {$count}/" . count($this->brands) . " hang trong " . $start->diffInSeconds(now()) . "s ===");
        return 0;
    }

    private function syncBrand($slug, $name)
    {
        $this->line("\n-> Dang xu ly: {$name}");

        // 1) Lay URL tu model Url where type = ten hang
        $urlRecord = Url::where('type', $name)->first();
        if (!$urlRecord) {
            $this->warn("  Bo qua {$name}: chua co link trong bang urls");
            return;
        }

        $sourceUrl = $urlRecord->link;
        $this->line("  URL: {$sourceUrl}");

        // 2) Goi HTTP lay HTML
        $html = $this->fetchHtml($sourceUrl);
        if ($html === null) {
            $this->warn("  Khong tai duoc HTML");
            return;
        }

        // 3) Lay logo_url & policy_url
        $logoUrl   = $this->extractLogoUrl($html, $slug);
        $policyUrl = $this->extractPolicyUrl($html, $sourceUrl);

        // 4) Parse bang tblWarrCenter
        $rows = $this->parseWarrantyTable($html);
        if (empty($rows)) {
            $this->warn("  Khong tim thay bang tblWarrCenter");
            return;
        }
        $this->line("  Tim thay " . count($rows) . " trung tam");

        // 5) Tao/cap nhat warranty_brand
        $brand = WarrantyBrand::updateOrCreate(
            ['slug' => $slug],
            [
                'name'           => $name,
                'logo_url'       => $logoUrl,
                'policy_url'     => $policyUrl,
                'source_url'     => $sourceUrl,
                'last_synced_at' => now(),
            ]
        );

        // 6) Sync cac trung tam
        $stats = $this->syncCenters($brand, $rows);
        $this->info("  V {$name}: +{$stats['created']} moi, ~{$stats['updated']} cap nhat, -{$stats['deleted']} xoa");
    }

    private function fetchHtml($url)
    {
        try {
            $response = Http::timeout(60)
                ->withHeaders([
                    'User-Agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36',
                    'Accept'          => 'text/html,application/xhtml+xml',
                    'Accept-Language' => 'vi-VN,vi;q=0.9',
                ])
                ->get($url);

            return $response->successful() ? $response->body() : null;
        } catch (\Exception $e) {
            Log::error('Fetch HTML failed: ' . $e->getMessage());
            return null;
        }
    }

    private function extractLogoUrl($html, $slug)
    {
        if (preg_match(
            '/<a[^>]*href\s*=\s*["\']\/bao-hanh\/' . preg_quote($slug, '/') . '["\'][^>]*>.*?<img[^>]*src\s*=\s*["\']([^"\']+)["\']/is',
            $html, $m
        )) {
            return $this->absoluteUrl($m[1], 'https://www.thegioididong.com');
        }

        if (preg_match('/<meta[^>]*property\s*=\s*["\']og:image["\'][^>]*content\s*=\s*["\']([^"\']+)["\']/i', $html, $m)) {
            return $m[1];
        }

        return null;
    }

    private function extractPolicyUrl($html, $sourceUrl)
    {
        if (preg_match('/<a[^>]*href\s*=\s*["\']([^"\']*chinh-sach[^"\']*)["\']/i', $html, $m)) {
            return $this->absoluteUrl($m[1], $sourceUrl);
        }
        if (preg_match('/(https?:\/\/[^\/]+)?(\/bao-hanh\/[a-z0-9\-]+)/i', $sourceUrl, $m)) {
            return rtrim($m[1] ?? 'https://www.thegioididong.com', '/') . $m[2];
        }
        return $sourceUrl;
    }

    /**
     * Parse bang tblWarrCenter bang regex - khong can DomCrawler
     */
    private function parseWarrantyTable($html)
    {
        $rows = [];

        if (!preg_match(
            '/<table[^>]*class\s*=\s*["\'][^"\']*tblWarrCenter[^"\']*["\'][^>]*>(.*?)<\/table>/is',
            $html, $tableMatch
        )) {
            return [];
        }

        $tableHtml = $tableMatch[1];
        preg_match_all('/<tr[^>]*>(.*?)<\/tr>/is', $tableHtml, $trMatches);

        foreach ($trMatches[1] as $tr) {
            if (stripos($tr, '<th') !== false) continue;

            preg_match_all('/<td[^>]*>(.*?)<\/td>/is', $tr, $tdMatches);
            if (count($tdMatches[1]) < 4) continue;

            $address  = $this->cleanCell($tdMatches[1][1]);
            $products = $this->cleanCell($tdMatches[1][2]);
            $phoneFax = $this->cleanCell($tdMatches[1][3]);

            if ($address === '' && $products === '') continue;

            $rows[] = [
                'address'   => $address,
                'products'  => $products,
                'phone_fax' => $phoneFax,
                'hash'      => md5($address . '|' . $products . '|' . $phoneFax),
            ];
        }

        return $rows;
    }

    private function cleanCell($html)
    {
        $html = preg_replace('/<br\s*\/?>/i', "\n", $html);
        $text = strip_tags($html);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[ \t]+/u', ' ', $text);
        $text = preg_replace('/\s*\n\s*/u', "\n", $text);
        return trim($text);
    }

    private function syncCenters($brand, $rows)
    {
        $incomingHashes = [];
        $created = 0;
        $updated = 0;

        foreach ($rows as $row) {
            $incomingHashes[] = $row['hash'];

            list($phone, $fax) = $this->splitPhoneFax($row['phone_fax']);
            $city = $this->extractCity($row['address']);

            $center = WarrantyCenter::where('source_hash', $row['hash'])->first();

            if ($center) {
                $changed = $center->address  !== $row['address']
                    || $center->phone     !== $phone
                    || $center->fax       !== $fax
                    || $center->products  !== $row['products']
                    || $center->city      !== $city;

                if ($changed) {
                    $center->update([
                        'address'  => $row['address'],
                        'products' => $row['products'],
                        'phone'    => $phone,
                        'fax'      => $fax,
                        'city'     => $city,
                    ]);
                    $updated++;
                }
                continue;
            }

            $center = WarrantyCenter::where('warranty_brand_id', $brand->id)
                ->where('address', $row['address'])
                ->first();

            if ($center) {
                $center->update([
                    'products'    => $row['products'],
                    'phone'       => $phone,
                    'fax'         => $fax,
                    'city'        => $city,
                    'source_hash' => $row['hash'],
                ]);
                $updated++;
                continue;
            }

            WarrantyCenter::create([
                'warranty_brand_id' => $brand->id,
                'city'              => $city,
                'address'           => $row['address'],
                'products'          => $row['products'],
                'phone'             => $phone,
                'fax'               => $fax,
                'source_hash'       => $row['hash'],
            ]);
            $created++;
        }

        $deleted = WarrantyCenter::where('warranty_brand_id', $brand->id)
            ->whereNotIn('source_hash', $incomingHashes)
            ->delete();

        return compact('created', 'updated', 'deleted');
    }

    private function splitPhoneFax($text)
    {
        $parts = preg_split('/[\n\r]+/', $text);
        return [
            trim($parts[0] ?? ''),
            trim($parts[1] ?? ''),
        ];
    }

    private function extractCity($address)
    {
        $cities = [
            'Hà Nội', 'TP. HCM', 'TP.HCM', 'TP HCM', 'Hồ Chí Minh', 'HCM',
            'Đà Nẵng', 'Hải Phòng', 'Cần Thơ',
            'An Giang', 'Bắc Giang', 'Bắc Kạn', 'Bạc Liêu', 'Bắc Ninh',
            'Bến Tre', 'Bình Dương', 'Bình Định', 'Bình Phước', 'Bình Thuận',
            'Cà Mau', 'Cao Bằng', 'Đắk Lắk', 'Đắk Nông', 'Điện Biên', 'Đồng Nai',
            'Đồng Tháp', 'Gia Lai', 'Hà Giang', 'Hà Nam', 'Hà Tĩnh', 'Hải Dương',
            'Hậu Giang', 'Hòa Bình', 'Hưng Yên', 'Khánh Hòa', 'Kiên Giang',
            'Kon Tum', 'Lai Châu', 'Lâm Đồng', 'Lạng Sơn', 'Lào Cai', 'Long An',
            'Nam Định', 'Nghệ An', 'Ninh Bình', 'Ninh Thuận', 'Phú Thọ', 'Phú Yên',
            'Quảng Bình', 'Quảng Nam', 'Quảng Ngãi', 'Quảng Ninh', 'Quảng Trị',
            'Sóc Trăng', 'Sơn La', 'Tây Ninh', 'Thái Bình', 'Thái Nguyên', 'Thanh Hóa',
            'Thừa Thiên Huế', 'Tiền Giang', 'Trà Vinh', 'Tuyên Quang', 'Vĩnh Long',
            'Vĩnh Phúc', 'Yên Bái',
        ];

        foreach ($cities as $city) {
            if (mb_stripos($address, $city) !== false) {
                return $city;
            }
        }
        return null;
    }

    private function absoluteUrl($url, $base)
    {
        if (preg_match('/^https?:\/\//i', $url)) return $url;
        if (strpos($url, '//') === 0) return 'https:' . $url;
        $baseParts = parse_url($base);
        $origin = $baseParts['scheme'] . '://' . $baseParts['host'];
        return $origin . '/' . ltrim($url, '/');
    }
}