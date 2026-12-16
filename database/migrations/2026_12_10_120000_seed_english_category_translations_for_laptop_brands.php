<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SeedEnglishCategoryTranslationsForLaptopBrands extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('categories') || !Schema::hasTable('category_translations')) {
            return;
        }

        $cats = DB::table('categories')
            ->where('type', 'laptop')
            ->where('active', 1)
            ->orderBy('id')
            ->get(['id', 'name', 'slug', 'title_seo', 'description_seo', 'header_seo', 'header_content', 'content', 'footer_content', 'list_laptop_html']);

        $existing = DB::table('category_translations')
            ->where('locale', 'en')
            ->get()
            ->keyBy('category_id');

        $now = date('Y-m-d H:i:s');

        foreach ($cats as $c) {
            $ex = $existing[$c->id] ?? null;
            if ($ex && !empty($ex->is_locked)) {
                continue;
            }

            $enName = $this->translateCategoryName((string) $c->name, (string) $c->slug);
            $brandInfo = $this->detectBrandAndSeries((string) $c->name, (string) $c->slug);
            $conditionInfo = $this->detectCondition((string) $c->name, (string) $c->slug);

            $enTitleSeo = $enName . ' — Genuine & Great Deals at Thanh Huong Technology';
            $enDescSeo  = "Shop {$enName} ({$conditionInfo['short']}) at Thanh Huong Technology (LaptopRe.Vn). Inspected quality, 12-24 month warranty, 0% installment, and nationwide 4-branch support.";
            $enHeaderContent = $this->buildHeaderSummary($enName, $brandInfo, $conditionInfo);
            $enContent = $this->buildFullArticle($enName, $brandInfo, $conditionInfo, (string) $c->content);
            $enListHtml = $this->translateListHtml((string) ($c->list_laptop_html ?? ''));

            if ($ex) {
                $curName = trim((string) ($ex->name ?? ''));
                $curContentLen = mb_strlen(trim(strip_tags((string) ($ex->content ?? ''))));
                $curHeaderLen = mb_strlen(trim(strip_tags((string) ($ex->header_content ?? ''))));
                $updates = ['updated_at' => $now, 'translated_at' => $now];

                if ($curName === '' || $this->looksVietnamese($curName)) {
                    $updates['name'] = $enName;
                }
                if (trim((string) ($ex->title_seo ?? '')) === '' || $this->looksVietnamese((string) $ex->title_seo)) {
                    $updates['title_seo'] = $enTitleSeo;
                }
                if (trim((string) ($ex->description_seo ?? '')) === '' || $this->looksVietnamese((string) $ex->description_seo)) {
                    $updates['description_seo'] = $enDescSeo;
                }
                if ($curHeaderLen < 30 || $this->looksVietnamese((string) $ex->header_content)) {
                    $updates['header_content'] = $enHeaderContent;
                }
                if ($curContentLen < 80 || $this->looksVietnamese((string) $ex->content)) {
                    $updates['content'] = $enContent;
                }
                if (trim((string) ($ex->list_laptop_html ?? '')) === '' && trim((string) $c->list_laptop_html) !== '') {
                    $updates['list_laptop_html'] = $enListHtml;
                }
                if (count($updates) > 2) {
                    DB::table('category_translations')->where('id', $ex->id)->update($updates);
                }
            } else {
                DB::table('category_translations')->insert([
                    'category_id'      => $c->id,
                    'locale'           => 'en',
                    'name'             => $enName,
                    'slug'             => $c->slug,
                    'title_seo'        => $enTitleSeo,
                    'description_seo'  => $enDescSeo,
                    'header_seo'       => $enName,
                    'header_content'   => $enHeaderContent,
                    'content'          => $enContent,
                    'footer_content'   => null,
                    'title_section_1'  => null,
                    'list_laptop_html' => $enListHtml ?: null,
                    'source_hash'      => md5('seed_en_cat_' . $c->id . '_v1'),
                    'is_locked'        => 0,
                    'needs_review'     => 0,
                    'translated_at'    => $now,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);
            }
        }
    }

    public function down()
    {
        if (!Schema::hasTable('category_translations')) {
            return;
        }
        DB::table('category_translations')
            ->where('locale', 'en')
            ->where('is_locked', 0)
            ->where('source_hash', 'like', 'seed_en_cat_%')
            ->delete();
    }

    private function looksVietnamese(string $str): bool
    {
        return (bool) preg_match('/[àáạảãâầấậẩẫăằắặẳẵèéẹẻẽêềếệểễìíịỉĩòóọỏõôồốộổỗơờớợởỡùúụủũưừứựửữỳýỵỷỹđ]/iu', $str);
    }

    private function translateCategoryName(string $viName, string $slug): string
    {
        $slugMap = [
            'moi'               => 'Brand-New Laptops',
            'cu'                => 'Pre-Owned Laptops',
            'gaming'            => 'Gaming Laptops',
            'workstation'       => 'Mobile Workstations',
            'business'          => 'Business Laptops',
            'home-personal'     => 'Home & Study Laptops',
            '2-in-1'            => '2-in-1 Convertible Laptops',
            'small'             => 'Ultra-Compact Laptops',
            'premium'           => 'Flagship Premium Laptops',
            'dell'              => 'Dell Laptops',
            'asus'              => 'ASUS Laptops',
            'lenovo'            => 'Lenovo Laptops',
            'hp'                => 'HP Laptops',
            'acer'              => 'Acer Laptops',
            'msi'               => 'MSI Laptops',
            'macbook'           => 'Apple MacBook',
            'microsoft-surface' => 'Microsoft Surface',
            'lg-gram'           => 'LG gram Laptops',
            'gigabyte'          => 'GIGABYTE Laptops',
            'razer'             => 'Razer Blade Laptops',
        ];
        if (isset($slugMap[$slug])) {
            return $slugMap[$slug];
        }

        $name = trim($viName);
        if ($name === '') {
            return ucwords(str_replace('-', ' ', $slug));
        }

        $isUsed     = (bool) preg_match('/\b(cũ|likenew)\b/iu', $name) || substr($slug, -3) === '-cu';
        $isOfficial = (bool) preg_match('/chính hãng/iu', $name) || strpos($slug, 'chinh-hang') !== false;
        $isImported = (bool) preg_match('/nhập khẩu/iu', $name) || strpos($slug, 'nhap-khau') !== false;
        $isNew      = (bool) preg_match('/\bmới\b/iu', $name) || strpos($slug, '-moi') !== false;

        // Clean Vietnamese boilerplate modifiers cleanly
        $clean = preg_replace('/\b(máy tính|xách tay|chính hãng|nhập khẩu|giá rẻ|cao cấp|cấu hình khủng|siêu mỏng nhẹ|tại đà nẵng)\b/iu', '', $name);
        $clean = preg_replace('/\b(laptop|mới|cũ)\b/iu', '', $clean);
        $clean = preg_replace('/\s+/', ' ', trim($clean, " \t\n\r\0\x0B-_–—|"));

        if ($clean === '') {
            $clean = ucwords(str_replace(['-cu', '-moi', '-chinh-hang', '-nhap-khau', '-'], [' ', ' ', ' ', ' ', ' '], $slug));
        }

        // Common VI descriptive terms in sub-categories
        $replacements = [
            '/\bđồ họa\b/iu'        => 'Graphics',
            '/\bvăn phòng\b/iu'     => 'Office',
            '/\bdoanh nhân\b/iu'    => 'Business',
            '/\bsinh viên\b/iu'     => 'Student',
            '/\bchơi game\b/iu'     => 'Gaming',
            '/\bnhu cầu\b/iu'       => 'Usage',
            '/\btheo nhu cầu\b/iu'  => 'By Use Case',
            '/\bphổ thông\b/iu'     => 'Everyday',
            '/\bcảm ứng\b/iu'       => 'Touchscreen',
            '/\bdòng\b/iu'          => 'Series',
            '/\bmỏng nhẹ\b/iu'      => 'Thin & Light',
        ];
        $clean = preg_replace(array_keys($replacements), array_values($replacements), $clean);
        $clean = preg_replace('/\s+/', ' ', trim($clean));

        if ($isUsed) {
            return 'Pre-Owned ' . $clean . ' Laptops';
        }
        if ($isOfficial) {
            return 'Official ' . $clean . ' Laptops';
        }
        if ($isImported) {
            return 'Imported ' . $clean . ' Laptops';
        }
        if ($isNew) {
            return 'New ' . $clean . ' Laptops';
        }
        return $clean . ' Laptops';
    }

    private function detectBrandAndSeries(string $name, string $slug): array
    {
        $h = strtolower($slug . ' ' . $name);
        $brand = 'Laptop';
        $brandStrength = 'balanced performance, modern displays, and dependable daily reliability';

        $brands = [
            'asus'     => ['ASUS', 'innovative OLED screens, sleek aluminum ergonomics, and strong Intel/AMD configurations across Zenbook OLED, VivoBook, ExpertBook business fleets, and ROG / TUF gaming powerhouses'],
            'lenovo'   => ['Lenovo', 'legendary ThinkPad durability, crisp keyboards, versatile ThinkBook & IdeaPad productivity laptops, Yoga convertibles, and Legion / LOQ gaming systems'],
            'dell'     => ['Dell', 'rock-solid Latitude corporate reliability, iconic InfinityEdge XPS ultrabooks, ISV-certified Precision mobile workstations, Inspiron/Vostro everyday value, and Alienware performance'],
            'hp'       => ['HP', 'Wolf Security enterprise protection on EliteBook & ProBook, luxury craftsmanship on Spectre & Envy x360, high-powered ZBook workstations, and Omen / Victus gaming rigs'],
            'acer'     => ['Acer', 'high-value Intel & AMD specifications across Swift featherlight ultrabooks, Aspire daily laptops, and high-refresh Nitro & Predator RTX gaming rigs'],
            'msi'      => ['MSI', 'advanced Cooler Boost thermal engineering for esports dominance on Titan, Raider, Vector, Stealth & Katana, plus thin Prestige & Modern business ultrabooks'],
            'macbook'  => ['Apple MacBook', 'custom Apple Silicon M-series efficiency, vibrant Liquid Retina / XDR displays, seamless iPhone/iPad continuity, and full-day silent battery endurance'],
            'surface'  => ['Microsoft Surface', 'precision magnesium craftsmanship, PixelSense multi-touch versatility, detachable 2-in-1 mobility, and next-gen Copilot+ PC intelligence'],
            'lg'       => ['LG gram', 'featherlight magnesium-alloy construction around 1kg, MIL-STD-810H durability, and massive all-day battery capacity for travelers'],
            'gigabyte' => ['GIGABYTE', 'high-TGP GeForce RTX graphics performance, WINDFORCE Infinity cooling, and factory-calibrated gaming/creator panels across AORUS and AERO'],
            'razer'    => ['Razer Blade', 'CNC-milled unibody anodized aluminum craftsmanship paired with flagship GeForce RTX graphics and ultra-fast displays'],
        ];

        foreach ($brands as $key => list($label, $desc)) {
            if (strpos($h, $key) !== false || ($key === 'lenovo' && (strpos($h, 'thinkpad') !== false || strpos($h, 'thinkbook') !== false || strpos($h, 'ideapad') !== false)) || ($key === 'asus' && (strpos($h, 'zenbook') !== false || strpos($h, 'vivobook') !== false || strpos($h, 'tuf') !== false || strpos($h, 'rog') !== false))) {
                $brand = $label;
                $brandStrength = $desc;
                break;
            }
        }

        // Segment detection
        $segment = 'All-Round Productivity & Mobility';
        $segmentDetail = 'Smooth multitasking across office suites, coding, meetings, creative editing, and entertainment with fast PCIe NVMe SSD storage and modern Wi-Fi 6/6E connectivity.';

        if (preg_match('/(gaming|rog|strix|tuf|zephyrus|legion|loq|nitro|predator|alienware|omen|victus|katana|sword|raider|vector|titan|cyborg|stealth|aorus|g-series)/i', $h)) {
            $segment = 'High-FPS Gaming & Real-Time Rendering';
            $segmentDetail = 'Dedicated NVIDIA GeForce RTX graphics with high-wattage TGP, multi-fan heatpipe cooling, MUX Switch support, and smooth 144Hz–240Hz low-latency displays for esports and AAA gaming.';
        } elseif (preg_match('/(workstation|precision|zbook|thinkpad-p|proart|creator|aero)/i', $h)) {
            $segment = 'ISV-Certified Workstation & 3D Engineering';
            $segmentDetail = 'Built for AutoCAD, Revit, SolidWorks, Blender, Premiere Pro, and AI workloads with Workstation-grade GPUs, expandable dual-channel RAM, and 100% sRGB / DCI-P3 color accuracy.';
        } elseif (preg_match('/(thinkpad|latitude|elitebook|probook|expertbook|vostro|thinkbook|business|enterprise|smb)/i', $h)) {
            $segment = 'Enterprise Security & Corporate Mobility';
            $segmentDetail = 'Engineered to pass MIL-STD-810H durability testing with TPM 2.0 hardware encryption, fingerprint / IR Windows Hello login, spill-resistant backlit keyboards, and full VAT invoice support.';
        } elseif (preg_match('/(xps|zenbook|spectre|envy|swift|gram|macbook-air|macbook-pro|omnibook|surface|2-in-1|yoga|flip|premium|small)/i', $h)) {
            $segment = 'Ultra-Thin Flagship Design & Creative Clarity';
            $segmentDetail = 'Premium CNC aluminum or carbon-magnesium craft weighing under 1.3–1.5kg, crisp OLED / Retina / IPS displays, Thunderbolt / USB4 speed, and all-day unplugged battery life.';
        }

        return [
            'brand'         => $brand,
            'brandStrength' => $brandStrength,
            'segment'       => $segment,
            'segmentDetail' => $segmentDetail,
        ];
    }

    private function detectCondition(string $name, string $slug): array
    {
        $h = strtolower($slug . ' ' . $name);
        if (preg_match('/(-cu\b|\bcũ\b|likenew)/iu', $h)) {
            return [
                'short'   => 'Zin 99% Certified Pre-Owned',
                'summary' => 'Carefully selected corporate-lease imports rated 98–99% like-new condition, saving up to 40–70% versus original launch MSRP.',
                'warranty'=> '12-month standard hardware warranty + 15-day flexible 1-to-1 unit exchange policy.',
            ];
        }
        if (strpos($h, 'nhap-khau') !== false || preg_match('/nhập khẩu/iu', $h)) {
            return [
                'short'   => '100% Brand-New US/JP/EU Import',
                'summary' => 'Factory-sealed brand-new units imported from the US, EU, and Japan markets offering higher specs per dollar and rare configurations.',
                'warranty'=> '12-month comprehensive warranty at Thanh Huong service centers + 15-day swap policy for manufacturing defects.',
            ];
        }
        return [
            'short'   => '100% Brand-New Genuine',
            'summary' => 'Sealed authentic units sourced cleanly with transparent origin, official warranty coverage, and full corporate VAT invoicing.',
            'warranty'=> '12–24 month official warranty coverage + optional WinCare 1st-year accidental drop/spill protection voucher.',
        ];
    }

    private function buildHeaderSummary(string $enName, array $brandInfo, array $condInfo): string
    {
        return "<p><strong>{$enName}</strong> ({$condInfo['short']}) at Thanh Huong Technology blends {$brandInfo['brandStrength']}. {$condInfo['summary']}</p>";
    }

    private function buildFullArticle(string $enName, array $brandInfo, array $condInfo, string $rawViContent): string
    {
        $imgsHtml = '';
        if (preg_match_all('/<img\b[^>]*src=["\']([^"\']+)["\'][^>]*>/i', $rawViContent, $im)) {
            $count = 0;
            $seen = [];
            foreach ($im[1] as $src) {
                $cleanSrc = preg_replace('#^https?://(?:www\.)?(?:laptopre\.vn|winshop\.vn)/#i', '/', trim($src));
                if ($cleanSrc === '' || isset($seen[$cleanSrc])) {
                    continue;
                }
                if (strpos($cleanSrc, '/storage/') !== 0 && strpos($cleanSrc, '/upload/') !== 0 && strpos($cleanSrc, '/templates/') !== 0) {
                    continue;
                }
                $seen[$cleanSrc] = true;
                $safeSrc = htmlspecialchars($cleanSrc, ENT_QUOTES, 'UTF-8');
                $safeAlt = htmlspecialchars($enName . ' at Thanh Huong Technology', ENT_QUOTES, 'UTF-8');
                $imgsHtml .= "<p style=\"text-align:center;\"><img loading=\"lazy\" decoding=\"async\" src=\"{$safeSrc}\" alt=\"{$safeAlt}\"></p>\n";
                $count++;
                if ($count >= 2) {
                    break;
                }
            }
        }

        return "<p>Choosing the right <strong>{$enName}</strong> helps maximize daily productivity, creative output, and long-term reliability. Known for {$brandInfo['brandStrength']}, <strong>{$brandInfo['brand']}</strong> remains one of the most trusted laptop choices for professionals, engineers, students, and gamers alike.</p>\n"
            . "<h2>1. Highlights of {$enName}</h2>\n"
            . "<p><strong>Focus: {$brandInfo['segment']}.</strong> {$brandInfo['segmentDetail']}</p>\n"
            . "<ul>\n"
            . "<li><strong>Condition &amp; Quality Assurance:</strong> {$condInfo['summary']}</li>\n"
            . "<li><strong>Multi-Point Hardware Inspection:</strong> Every laptop undergoes strict 20-step verification for battery health, display uniformity, SSD speed, thermal stability, keyboard response, and all I/O ports.</li>\n"
            . "<li><strong>Ready for Modern Workflows:</strong> Supports rapid NVMe storage upgrades, crisp video conferencing, fast Wi-Fi connectivity, and Windows 11 Pro enterprise compatibility.</li>\n"
            . "</ul>\n"
            . $imgsHtml
            . "<h2>2. Exclusive Benefits at Thanh Huong Technology (LaptopRe.Vn)</h2>\n"
            . "<ul>\n"
            . "<li><strong>Reliable Warranty &amp; Easy Exchange:</strong> {$condInfo['warranty']}</li>\n"
            . "<li><strong>0-Minute Priority Pickup &amp; 0% Installment:</strong> Reserve online for sealed technician-assisted inspection at the counter, with fast 15-minute 0% financing approval via credit cards or partner lenders.</li>\n"
            . "<li><strong>Lifetime Free Maintenance:</strong> Complimentary OS/driver setup, internal dust cleaning, and thermal paste replacement for the lifetime of your device.</li>\n"
            . "<li><strong>4 Showrooms Nationwide &amp; Free Shipping:</strong> Experience devices hands-on across Da Nang, Hanoi, and Ho Chi Minh City showrooms, plus free express delivery on laptops and PCs nationwide.</li>\n"
            . "</ul>";
    }

    private function translateListHtml(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }
        $clean = preg_replace('#https?://(?:www\.)?(?:laptopre\.vn|winshop\.vn)(/[^\s"\'<>]*)#i', '$1', $html);
        return (string) $clean;
    }
}
