<?php

namespace App\Support;

use App\Model\Category;
use App\Model\Product;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Đo lường & tổng hợp gợi ý tìm kiếm 7 ngày gần nhất:
 * - Từ khóa tìm kiếm + trang danh mục Laptop mới được xem/tìm nhiều nhất (chỉ lấy Laptop mới & DUY NHẤT trang /laptop-cu).
 * - Top 4 mẫu Laptop còn hàng (status = 1) được xem nhiều nhất trong 7 ngày gần nhất (+ fallback máy giảm giá sâu còn hàng).
 */
class SearchTelemetry
{
    const TABLE = 'search_activity_logs';

    /** @var array */
    public static $laptopNewParamSlugs = [
        'laptop-moi',
        'laptop-moi-chinh-hang',
        'laptop-moi-nhap-khau',
    ];

    /** @var string */
    public static $laptopUsedParamSlug = 'laptop-cu-re-hon-toi-70';

    /** @var bool|null */
    private static $tableReady = null;

    /**
     * Bảo đảm bảng log tồn tại kể cả khi chưa kịp chạy artisan migrate thủ công.
     */
    public static function ensureTable()
    {
        if (self::$tableReady !== null) {
            return self::$tableReady;
        }
        try {
            if (!Schema::hasTable(self::TABLE)) {
                Schema::create(self::TABLE, function (Blueprint $table) {
                    $table->bigIncrements('id');
                    $table->string('event_type', 24);
                    $table->string('term', 160);
                    $table->string('label', 160)->nullable();
                    $table->string('url', 255)->nullable();
                    $table->unsignedBigInteger('target_id')->nullable();
                    $table->string('category_slug', 120)->nullable();
                    $table->timestamp('created_at')->nullable();

                    $table->index(['event_type', 'created_at'], 'idx_sal_type_date');
                    $table->index(['target_id', 'event_type', 'created_at'], 'idx_sal_target_type_date');
                });
            }
            self::$tableReady = true;
        } catch (\Throwable $e) {
            self::$tableReady = false;
        }
        return self::$tableReady;
    }

    /**
     * Bỏ qua crawler / request rỗng khi ghi log hành vi.
     */
    private static function isBotOrEmpty($text = null)
    {
        if (app()->runningInConsole()) {
            return true;
        }
        $ua = strtolower((string) request()->userAgent());
        if ($ua !== '' && preg_match('/bot|crawl|spider|slurp|bingpreview|headless|curl|wget/i', $ua)) {
            return true;
        }
        if ($text !== null && mb_strlen(trim((string) $text)) < 2) {
            return true;
        }
        return false;
    }

    /**
     * Ghi nhận 1 lượt tìm kiếm hợp lệ trên thanh search (chỉ lưu từ khóa có kết quả).
     */
    public static function recordSearch($keyword, $resultCount = 0)
    {
        $clean = trim(preg_replace('/\s+/', ' ', (string) $keyword));
        if ((int) $resultCount <= 0 || self::isBotOrEmpty($clean) || mb_strlen($clean) > 120) {
            return;
        }
        if (!self::ensureTable()) {
            return;
        }
        try {
            $norm = mb_strtolower($clean);
            DB::table(self::TABLE)->insert([
                'event_type'    => 'search',
                'term'          => mb_substr($norm, 0, 160),
                'label'         => mb_substr($clean, 0, 160),
                'url'           => '/tim-kiem?title=' . rawurlencode($clean),
                'target_id'     => null,
                'category_slug' => null,
                'created_at'    => Carbon::now(),
            ]);
        } catch (\Throwable $e) {
        }
    }

    /**
     * Ghi nhận lượt xem trang danh mục Laptop:
     * - Cho phép danh mục Laptop mới (laptop-moi & các danh mục con/hãng/nhu cầu laptop mới).
     * - Với Laptop cũ: CHỈ duy nhất trang /laptop-cu ($slug === 'cu' hoặc 'laptop-cu').
     */
    public static function recordCategoryView($category, $slug, $isLaptopMoiRoot = false)
    {
        if (self::isBotOrEmpty()) {
            return;
        }
        $cleanSlug = trim(strtolower((string) $slug), '/');
        if ($cleanSlug === '') {
            return;
        }

        // Trường hợp duy nhất của Laptop cũ: trang /laptop-cu
        $isCanonicalUsed = ($cleanSlug === 'cu' || $cleanSlug === 'laptop-cu');
        if (!$isLaptopMoiRoot && !$isCanonicalUsed) {
            // Bỏ qua các trang danh mục phụ chứa từ khóa cũ (vd surface-laptop-cu, gaming-cu...)
            if (preg_match('/(^|-)cu(-|$)/i', $cleanSlug)) {
                return;
            }
            if ($category && $category->relationLoaded('parameter')) {
                $usesOldParam = $category->parameter->contains(function ($p) {
                    return trim((string) ($p->slug_value ?? '')) === self::$laptopUsedParamSlug;
                });
                if ($usesOldParam) {
                    return;
                }
            }
        }

        if (!self::ensureTable()) {
            return;
        }

        try {
            if ($isCanonicalUsed) {
                $term = 'laptop-cu';
                $label = 'Laptop cũ';
                $url = '/laptop-cu';
                $targetId = $category ? (int) $category->id : null;
            } elseif ($isLaptopMoiRoot) {
                $term = 'laptop-moi';
                $label = 'Laptop mới';
                $url = '/laptop-moi';
                $targetId = $category ? (int) $category->id : null;
            } else {
                $term = 'laptop-' . preg_replace('/^laptop-/', '', $cleanSlug);
                $url = '/' . $term;
                $rawName = $category ? trim((string) ($category->name ?? '')) : '';
                if ($rawName === '') {
                    $rawName = ucwords(str_replace('-', ' ', $term));
                }
                if (stripos($rawName, 'laptop') === false) {
                    $rawName = 'Laptop ' . $rawName;
                }
                $label = $rawName;
                $targetId = $category ? (int) $category->id : null;
            }

            DB::table(self::TABLE)->insert([
                'event_type'    => 'category_view',
                'term'          => mb_substr($term, 0, 160),
                'label'         => mb_substr($label, 0, 160),
                'url'           => mb_substr($url, 0, 255),
                'target_id'     => $targetId,
                'category_slug' => $term,
                'created_at'    => Carbon::now(),
            ]);
        } catch (\Throwable $e) {
        }
    }

    /**
     * Ghi nhận lượt xem chi tiết Laptop: chỉ ghi nhận Laptop đang còn hàng (status = 1)
     * thuộc danh mục Laptop mới hoặc Laptop cũ (/laptop-cu).
     */
    public static function recordProductView($product)
    {
        if (self::isBotOrEmpty() || !$product || ($product->type ?? '') !== 'laptop') {
            return;
        }
        if ((int) ($product->active ?? 0) !== 1 || (int) ($product->status ?? 0) !== 1) {
            return;
        }

        $eligibleSlugs = array_merge(self::$laptopNewParamSlugs, [self::$laptopUsedParamSlug]);
        $isEligible = false;
        if ($product->relationLoaded('parameter')) {
            $isEligible = $product->parameter->contains(function ($p) use ($eligibleSlugs) {
                return in_array(trim((string) ($p->slug_value ?? '')), $eligibleSlugs, true);
            });
        } else {
            $isEligible = DB::table('parameter_product as pp')
                ->join('parameters as par', 'par.id', '=', 'pp.parameter_id')
                ->where('pp.product_id', (int) $product->id)
                ->whereIn('par.slug_value', $eligibleSlugs)
                ->exists();
        }

        if (!$isEligible || !self::ensureTable()) {
            return;
        }

        try {
            DB::table(self::TABLE)->insert([
                'event_type'    => 'product_view',
                'term'          => mb_substr((string) $product->slug, 0, 160),
                'label'         => mb_substr((string) $product->name, 0, 160),
                'url'           => null,
                'target_id'     => (int) $product->id,
                'category_slug' => null,
                'created_at'    => Carbon::now(),
            ]);
        } catch (\Throwable $e) {
        }
    }

    /**
     * Lấy ảnh đại diện thực tế riêng biệt cho từng sản phẩm (đồng nhất chuẩn product-card.blade.php).
     * Luôn trả đường dẫn /upload/... khi DB có đường dẫn ảnh hợp lệ để môi trường test winshop.vn
     * tự rewrite sang laptopre.vn mà không bị rơi về chung 1 ảnh default-laptop.jpg.
     */
    public static function resolveProductThumb($product)
    {
        $raw = ltrim(trim((string) ($product->resize_picture ?: ($product->picture ?? ''))), '/');
        if ($raw === '' && $product && $product->relationLoaded('color')) {
            $firstColor = $product->color->first();
            if ($firstColor && $firstColor->relationLoaded('picture') && $firstColor->picture->count() > 0) {
                $firstPic = $firstColor->picture->first();
                $raw = ltrim(trim((string) ($firstPic->url ?? '')), '/');
            }
        }

        if (strpos($raw, 'upload/') === 0) {
            $raw = substr($raw, 7);
        }
        if (strpos($raw, 'resize/') === 0) {
            $raw = substr($raw, 7);
        }

        if ($raw !== '') {
            static $resizeValidCache = [];
            if (!isset($resizeValidCache[$raw])) {
                $resizeAbs = public_path('upload/resize/' . $raw);
                $origAbs = public_path('upload/' . $raw);
                $resizeValidCache[$raw] = is_file($resizeAbs)
                    && (@filesize($resizeAbs) >= 12288 || !is_file($origAbs) || @filesize($origAbs) <= @filesize($resizeAbs));
            }
            return $resizeValidCache[$raw] ? ('/upload/resize/' . $raw) : ('/upload/' . $raw);
        }

        return (($product->type ?? '') === 'may-ban')
            ? '/templates/laptopre/assets/images/default-pc.jpg'
            : '/templates/laptopre/assets/images/default-laptop.jpg';
    }

    /**
     * Tổng hợp gợi ý 7 ngày gần nhất cho thanh Search Header:
     * - Từ khóa & danh mục Laptop tìm/xem nhiều (chỉ danh mục Laptop mới + trang duy nhất /laptop-cu).
     * - 4 mẫu Laptop còn hàng (status = 1) xem nhiều & ưu đãi tốt trong 7 ngày.
     */
    public static function buildHeaderSuggest($locale = 'vi')
    {
        $isEn = ($locale === 'en');
        $since = Carbon::now()->subDays(7);

        // 1. Từ khóa tìm nhiều & danh mục Laptop được quan tâm 7 ngày gần nhất
        $hotKeywords = [];
        $seenLabels = [];
        $addKw = function ($label, $url) use (&$hotKeywords, &$seenLabels) {
            $cleanLabel = trim((string) $label);
            if ($cleanLabel === '') {
                return;
            }
            $norm = mb_strtolower($cleanLabel);
            if (isset($seenLabels[$norm])) {
                return;
            }
            $seenLabels[$norm] = true;
            $hotKeywords[] = [
                'label' => $cleanLabel,
                'url'   => $url,
            ];
        };

        if (self::ensureTable()) {
            try {
                // Lấy cả category_view (danh mục laptop mới + /laptop-cu) lẫn search trong 7 ngày
                $catRows = DB::table(self::TABLE)
                    ->select('term', 'label', 'url', DB::raw('COUNT(*) as hits'))
                    ->where('event_type', 'category_view')
                    ->where('created_at', '>=', $since)
                    ->groupBy('term', 'label', 'url')
                    ->orderBy('hits', 'desc')
                    ->limit(8)
                    ->get();

                $searchRows = DB::table(self::TABLE)
                    ->select('term', 'label', 'url', DB::raw('COUNT(*) as hits'))
                    ->where('event_type', 'search')
                    ->where('created_at', '>=', $since)
                    ->groupBy('term', 'label', 'url')
                    ->orderBy('hits', 'desc')
                    ->limit(8)
                    ->get();

                $merged = [];
                foreach ($catRows as $cr) {
                    $merged[] = [
                        'label' => $cr->label ?: $cr->term,
                        'url'   => $cr->url ?: ('/' . ltrim((string) $cr->term, '/')),
                        'score' => (int) $cr->hits * 2,
                    ];
                }
                foreach ($searchRows as $sr) {
                    $merged[] = [
                        'label' => $sr->label ?: $sr->term,
                        'url'   => $sr->url ?: ('/tim-kiem?title=' . rawurlencode((string) ($sr->label ?: $sr->term))),
                        'score' => (int) $sr->hits * 2,
                    ];
                }
                usort($merged, function ($a, $b) {
                    return $b['score'] <=> $a['score'];
                });
                foreach ($merged as $m) {
                    $addKw($m['label'], $m['url']);
                    if (count($hotKeywords) >= 6) {
                        break;
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        // Fallback bổ sung danh mục Laptop mới còn hàng + duy nhất /laptop-cu khi dữ liệu 7 ngày chưa đủ 6 mục
        if (count($hotKeywords) < 6) {
            $curatedPool = $isEn ? [
                ['label' => 'New Laptops', 'url' => '/laptop-moi', 'slug' => null],
                ['label' => 'Imported Laptops', 'url' => '/laptop-moi-nhap-khau', 'slug' => 'moi-nhap-khau'],
                ['label' => 'Gaming Laptops', 'url' => '/laptop-gaming', 'slug' => 'gaming'],
                ['label' => 'Laptop Dell', 'url' => '/laptop-dell', 'slug' => 'dell'],
                ['label' => 'Lenovo ThinkPad', 'url' => '/laptop-lenovo', 'slug' => 'lenovo'],
                ['label' => 'Used Laptops', 'url' => '/laptop-cu', 'slug' => 'cu'],
            ] : [
                ['label' => 'Laptop mới', 'url' => '/laptop-moi', 'slug' => null],
                ['label' => 'Laptop mới nhập khẩu', 'url' => '/laptop-moi-nhap-khau', 'slug' => 'moi-nhap-khau'],
                ['label' => 'Laptop Gaming', 'url' => '/laptop-gaming', 'slug' => 'gaming'],
                ['label' => 'Laptop Dell', 'url' => '/laptop-dell', 'slug' => 'dell'],
                ['label' => 'Lenovo ThinkPad', 'url' => '/laptop-lenovo', 'slug' => 'lenovo'],
                ['label' => 'Laptop cũ', 'url' => '/laptop-cu', 'slug' => 'cu'],
            ];

            $existingCats = Category::withTranslation()
                ->where('type', 'laptop')
                ->whereIn('slug', ['moi-nhap-khau', 'gaming', 'dell', 'lenovo', 'asus', 'hp', 'cu'])
                ->get()
                ->keyBy('slug');

            foreach ($curatedPool as $cp) {
                if (count($hotKeywords) >= 6) {
                    break;
                }
                if ($cp['slug'] !== null && !$existingCats->has($cp['slug'])) {
                    continue;
                }
                $addKw($cp['label'], $cp['url']);
            }
        }
        $hotKeywords = array_slice($hotKeywords, 0, 6);

        // 2. Lấy lượt xem 7 ngày gần nhất theo từng ID sản phẩm
        $viewsMap = [];
        if (self::ensureTable()) {
            try {
                $viewRows = DB::table(self::TABLE)
                    ->select('target_id', DB::raw('COUNT(*) as views_7d'))
                    ->where('event_type', 'product_view')
                    ->whereNotNull('target_id')
                    ->where('created_at', '>=', $since)
                    ->groupBy('target_id')
                    ->orderBy('views_7d', 'desc')
                    ->limit(40)
                    ->get();
                foreach ($viewRows as $vr) {
                    $viewsMap[(int) $vr->target_id] = (int) $vr->views_7d;
                }
            } catch (\Throwable $e) {
            }
        }

        // 3. Chỉ truy vấn Laptop đang còn hàng (status = 1, active = 1) thuộc Laptop mới hoặc Laptop cũ (/laptop-cu)
        $eligibleParams = array_merge(self::$laptopNewParamSlugs, [self::$laptopUsedParamSlug]);
        $topViewedIds = array_keys($viewsMap);

        $baseQuery = Product::with(['color' => function ($cq) {
                $cq->where('active', 1)->select('id', 'product_id', 'active')
                    ->with([
                        'config' => function ($cfq) {
                            $cfq->where('active', 1)
                                ->where('price', '>', 0)
                                ->select('id', 'color_id', 'slug', 'price', 'price_promotion', 'sl_inventory');
                        },
                        'picture' => function ($pq) {
                            $pq->select('id', 'color_id', 'url');
                        },
                    ]);
            }])
            ->select('id', 'name', 'slug', 'type', 'picture', 'resize_picture', 'flash_sale', 'status', 'condition')
            ->where('active', 1)
            ->where('type', 'laptop')
            ->where('status', 1)
            ->whereHas('parameter', function ($pq) use ($eligibleParams) {
                $pq->whereIn('slug_value', $eligibleParams);
            })
            ->whereHas('color', function ($q) {
                $q->where('active', 1)->whereHas('config', function ($qc) {
                    $qc->where('active', 1)->where('price', '>', 0);
                });
            });

        $candidateProducts = collect();
        if (!empty($topViewedIds)) {
            $candidateProducts = (clone $baseQuery)
                ->whereIn('id', $topViewedIds)
                ->get();
        }
        if ($candidateProducts->count() < 12) {
            $excludeIds = $candidateProducts->pluck('id')->all();
            $fallbackProducts = (clone $baseQuery)
                ->when(!empty($excludeIds), function ($q) use ($excludeIds) {
                    $q->whereNotIn('id', $excludeIds);
                })
                ->orderBy('flash_sale', 'desc')
                ->orderBy('condition', 'desc')
                ->orderBy('id', 'desc')
                ->limit(16)
                ->get();
            $candidateProducts = $candidateProducts->merge($fallbackProducts);
        }

        $dealCards = [];
        foreach ($candidateProducts as $dp) {
            $fc = $dp->color ? $dp->color->first() : null;
            $cfg = ($fc && $fc->config) ? $fc->config->first() : null;
            if (!$cfg) {
                continue;
            }
            $orig = (float) $cfg->price;
            $sale = (float) ($cfg->price_promotion ?: $orig);
            if ($orig < $sale) {
                $orig = $sale;
            }
            if ($orig <= 0) {
                continue;
            }
            $pct = ($orig > $sale && $sale > 0) ? (int) round((($orig - $sale) / $orig) * 100) : 0;
            $saving = max(0.0, $orig - $sale);
            $tSlug = !empty($cfg->slug) ? $cfg->slug : $dp->slug;
            $url = locale_url(route('laptop.laptop.detail', [$dp->type ?: 'laptop', $tSlug], false));

            $dealCards[] = [
                'id'           => (int) $dp->id,
                'name'         => method_exists($dp, 'tr') ? $dp->tr('name') : $dp->name,
                'url'          => $url,
                'img'          => self::resolveProductThumb($dp),
                'price'        => $orig,
                'pro_price'    => $sale,
                'discount_pct' => $pct,
                'saving'       => $saving,
                'views_7d'     => (int) ($viewsMap[(int) $dp->id] ?? 0),
                'inv'          => (int) ($cfg->sl_inventory ?? 0),
            ];
        }

        usort($dealCards, function ($a, $b) {
            // Ưu tiên 1: Lượt xem 7 ngày cao nhất
            $vCmp = $b['views_7d'] <=> $a['views_7d'];
            if ($vCmp !== 0) {
                return $vCmp;
            }
            // Ưu tiên 2: Đang giảm sâu + còn nhiều tồn kho
            $pCmp = ($b['discount_pct'] > 0 ? 1 : 0) <=> ($a['discount_pct'] > 0 ? 1 : 0);
            if ($pCmp !== 0) {
                return $pCmp;
            }
            $iCmp = $b['inv'] <=> $a['inv'];
            if ($iCmp !== 0) {
                return $iCmp;
            }
            return ($b['discount_pct'] <=> $a['discount_pct']) ?: ($b['saving'] <=> $a['saving']);
        });

        $dealCards = array_slice($dealCards, 0, 4);

        return [
            'placeholders' => $isEn ? [
                'Dell Latitude business laptops from 6M...',
                'Lenovo ThinkPad X1 / T14 ultra-durable...',
                'RTX Gaming laptops & workstation deals...',
                'New imported laptops - 12-month warranty...',
                'Office Desktop PCs & 27-inch monitors...',
            ] : [
                'Laptop Dell Latitude bền bỉ giá từ 6 triệu...',
                'ThinkPad X1 Carbon / T14 chuẩn doanh nhân...',
                'Laptop Gaming RTX chiến game, đồ họa mượt...',
                'Laptop mới nhập khẩu bảo hành 12 tháng...',
                'PC Văn phòng & Màn hình 27 inch giá tốt...',
            ],
            'hot_keywords' => $hotKeywords,
            'deals'        => $dealCards,
        ];
    }
}
