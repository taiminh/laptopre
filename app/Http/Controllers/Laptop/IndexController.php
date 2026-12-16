<?php

namespace App\Http\Controllers\Laptop;

use App\Http\Controllers\Controller;
use App\Model\Blog\Blog;
use App\Model\BranchMarket;
use Illuminate\Http\Request;
use App\Model\Category;
use App\Model\Parameter;
use App\Model\ParameterProduct;
use App\Model\Product;
use App\Model\Policy;
use App\Model\Color;
use App\Model\Config;
use App\Model\ColorConfig;
use App\Model\Banner;
use App\Model\Url;
use App\Model\Campaign;
use App\Model\B2bContact;
use App\Model\Review;
use App\Exports\LaptopreExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Image;
use Http;
use Str;
use Illuminate\Support\Facades\Mail;
use PhpOffice\PhpSpreadsheet\IOFactory;

class IndexController extends Controller
{
    /**
     * Trang chủ - Đã tối ưu Eager Loading để tăng tốc độ load
     */
    
    /**
     * Mảng cấu hình trung tâm cho TikTok Catalog (Laptop mới chính hãng).
     * Khi hợp tác thêm hãng mới, chỉ cần thêm key slug hãng và danh sách dòng máy vào mảng này.
     * Lưu ý thứ tự trong 'series': Đặt dòng máy chi tiết/dòng máy con lên trên, nhóm chung xuống dưới.
     */
    private function getTiktokLaptopBrands()
    {
        return [
            'lenovo' => [
                'name' => 'Lenovo',
                'series' => [
                    // Nhánh ThinkPad
                    'thinkpad-x1-carbon-series'         => ['family' => 'ThinkPad', 'detail' => 'ThinkPad X1 Carbon Series'],
                    'thinkpad-t-series'                 => ['family' => 'ThinkPad', 'detail' => 'ThinkPad T Series'],
                    'thinkpad-p-series'                 => ['family' => 'ThinkPad', 'detail' => 'ThinkPad P Series'],
                    'thinkpad-x1-nano'                  => ['family' => 'ThinkPad', 'detail' => 'ThinkPad X1 Nano'],
                    'lenovo-thinkpad-e-series'          => ['family' => 'ThinkPad', 'detail' => 'ThinkPad E Series'],
                    'thinkpad-x-series'                 => ['family' => 'ThinkPad', 'detail' => 'ThinkPad X Series'],
                    'lenovo-thinkpad-l-series'          => ['family' => 'ThinkPad', 'detail' => 'ThinkPad L Series'],
                    'lenovo-thinkpad-x1-extreme-series' => ['family' => 'ThinkPad', 'detail' => 'ThinkPad X1 Extreme Series'],
                    'lenovo-thinkpad-x1-extreme-seri'   => ['family' => 'ThinkPad', 'detail' => 'ThinkPad X1 Extreme Series'],
                    'thinkpad-x1-yoga-series'           => ['family' => 'ThinkPad', 'detail' => 'ThinkPad X1 Yoga Series'],
                    // Các dòng Lenovo độc lập
                    'lenovo-legion'                     => ['family' => 'Legion', 'detail' => 'Lenovo Legion'],
                    'lenovo-loq'                        => ['family' => 'LOQ', 'detail' => 'Lenovo LOQ'],
                    'lenovo-ideapad'                    => ['family' => 'IdeaPad', 'detail' => 'Lenovo IdeaPad'],
                    'lenovo-thinkbook'                  => ['family' => 'ThinkBook', 'detail' => 'Lenovo ThinkBook'],
                    'lenovo-yoga'                       => ['family' => 'Yoga', 'detail' => 'Lenovo Yoga'],
                    'lenovo-v-series'                   => ['family' => 'V Series', 'detail' => 'Lenovo V Series'],
                    // Nhóm chung đặt cuối để ưu tiên dòng máy cụ thể nếu tích kép
                    'lenovo-consumer'                   => ['family' => 'Consumer', 'detail' => 'Lenovo Consumer'],
                    'lenovo-smb'                        => ['family' => 'SMB', 'detail' => 'Lenovo SMB'],
                ],
            ],

            'dell' => [
                'name' => 'Dell',
                'series' => [
                    'dell-xps'                    => ['family' => 'XPS', 'detail' => 'Dell XPS'],
                    'dell-precision'              => ['family' => 'Precision', 'detail' => 'Dell Precision'],
                    'dell-alienware'              => ['family' => 'Alienware', 'detail' => 'Dell Alienware'],
                    'dell-latitude'               => ['family' => 'Latitude', 'detail' => 'Dell Latitude'],
                    'dell-vostro'                 => ['family' => 'Vostro', 'detail' => 'Dell Vostro'],
                    'dell-inspiron'               => ['family' => 'Inspiron', 'detail' => 'Dell Inspiron'],
                    'g-series-gaming'             => ['family' => 'G Series', 'detail' => 'Dell G Series Gaming'],
                    // Thế hệ Dell Pro mới
                    'dell-pro-max-laptops'        => ['family' => 'Dell Pro', 'detail' => 'Dell Pro Max Laptops'],
                    'dell-pro-essential-laptops'  => ['family' => 'Dell Pro', 'detail' => 'Dell Pro Essential Laptops'],
                    'dell-pro-laptops'            => ['family' => 'Dell Pro', 'detail' => 'Dell Pro Laptops'],
                    // Nhóm chung đặt cuối
                    'dell-laptops'                => ['family' => 'Dell Laptops', 'detail' => 'Dell Laptops'],
                ],
            ],

            'asus' => [
                'name' => 'ASUS',
                'series' => [
                    // Nhánh ROG
                    'rog-strix-g-series'  => ['family' => 'ROG', 'detail' => 'ASUS ROG Strix G Series'],
                    'asus-strix-scar'     => ['family' => 'ROG', 'detail' => 'ASUS ROG Strix Scar'],
                    'asus-zephyrus'       => ['family' => 'ROG', 'detail' => 'ASUS ROG Zephyrus'],
                    'asus-rog-flow'       => ['family' => 'ROG', 'detail' => 'ASUS ROG Flow'],
                    // Nhánh TUF Gaming
                    'tuf-gaming-series'   => ['family' => 'TUF Gaming', 'detail' => 'ASUS TUF Gaming Series'],
                    // Nhánh Zenbook & VivoBook
                    'zenbook-flip-series' => ['family' => 'Zenbook', 'detail' => 'ASUS Zenbook Flip Series'],
                    'zenbook-series'      => ['family' => 'Zenbook', 'detail' => 'ASUS Zenbook Series'],
                    'vivobook-series'     => ['family' => 'VivoBook', 'detail' => 'ASUS VivoBook Series'],
                    // Nhánh Doanh nghiệp & Đồ họa
                    'asus-expertbook'     => ['family' => 'ExpertBook', 'detail' => 'ASUS ExpertBook'],
                    'asuspro-series'      => ['family' => 'ASUSPRO', 'detail' => 'ASUSPRO Series'],
                    'asus-proart'         => ['family' => 'ProArt', 'detail' => 'ASUS ProArt'],
                    // Nhóm nhu cầu chung đặt cuối
                    'asus-gaming'         => ['family' => 'ASUS Gaming', 'detail' => 'ASUS Gaming'],
                    'asus-business'       => ['family' => 'ASUS Business', 'detail' => 'ASUS Business'],
                    'asus-cao-cap'        => ['family' => 'ASUS Cao Cấp', 'detail' => 'ASUS Cao Cấp'],
                    'asus-van-phong'      => ['family' => 'ASUS Văn Phòng', 'detail' => 'ASUS Văn Phòng'],
                ],
            ],

            'hp' => [
                'name' => 'HP',
                'series' => [
                    // Ưu tiên dong-may-con lên đầu để bắt đúng Victus và ZBook
                    'hp-victus'            => ['family' => 'Victus', 'detail' => 'HP Victus'],
                    'hp-zbook-workstation' => ['family' => 'ZBook', 'detail' => 'HP ZBook Workstation'],
                    'hp-zbook-workstatio'  => ['family' => 'ZBook', 'detail' => 'HP ZBook Workstation'],
                    // Các dòng máy chính
                    'hp-omen'              => ['family' => 'OMEN', 'detail' => 'HP OMEN'],
                    'hp-omnibook'          => ['family' => 'OmniBook', 'detail' => 'HP OmniBook'],
                    'hp-spectre'           => ['family' => 'Spectre', 'detail' => 'HP Spectre'],
                    'hp-envy'              => ['family' => 'Envy', 'detail' => 'HP Envy'],
                    'hp-elitebook'         => ['family' => 'EliteBook', 'detail' => 'HP EliteBook'],
                    'hp-probook'           => ['family' => 'ProBook', 'detail' => 'HP ProBook'],
                    'hp-gaming-pavilion'   => ['family' => 'Pavilion', 'detail' => 'HP Gaming Pavilion'],
                    'hp-pavilion'          => ['family' => 'Pavilion', 'detail' => 'HP Pavilion'],
                    // Nhóm phổ thông đặt cuối
                    'hp-notebook'          => ['family' => 'HP Notebook', 'detail' => 'HP Notebook'],
                ],
            ],

            'msi' => [
                'name' => 'MSI',
                'series' => [
                    // Gaming cao cấp & tầm trung (gom họ tương ứng giữa tên mới và mã cũ)
                    'msi-titan'                  => ['family' => 'Titan', 'detail' => 'MSI Titan'],
                    'msi-gt-series'              => ['family' => 'Titan', 'detail' => 'MSI GT Series'],
                    'msi-raider'                 => ['family' => 'Raider', 'detail' => 'MSI Raider'],
                    'msi-ge-series'              => ['family' => 'Raider', 'detail' => 'MSI GE Series'],
                    'msi-gaming-stealth'         => ['family' => 'Stealth', 'detail' => 'MSI Gaming Stealth'],
                    'msi-gs-series'              => ['family' => 'Stealth', 'detail' => 'MSI GS Series'],
                    'msi-vector-series'          => ['family' => 'Vector', 'detail' => 'MSI Vector Series'],
                    'msi-gp-series'              => ['family' => 'Vector', 'detail' => 'MSI GP Series'],
                    'msi-crosshair-pulse-series' => ['family' => 'Crosshair / Pulse', 'detail' => 'MSI Crosshair / Pulse Series'],
                    'msi-katana'                 => ['family' => 'Katana', 'detail' => 'MSI Katana'],
                    'msi-sword'                  => ['family' => 'Sword', 'detail' => 'MSI Sword'],
                    'msi-cyborg-series'          => ['family' => 'Cyborg', 'detail' => 'MSI Cyborg Series'],
                    'msi-thin-series'            => ['family' => 'Thin', 'detail' => 'MSI Thin Series'],
                    'msi-gf-series'              => ['family' => 'Thin', 'detail' => 'MSI GF Series'],
                    'msi-gl-series'              => ['family' => 'GL Series', 'detail' => 'MSI GL Series'],
                    'msi-gv-series'              => ['family' => 'GV Series', 'detail' => 'MSI GV Series'],
                    // Gaming AMD Edition
                    'msi-alpha-series'           => ['family' => 'Alpha', 'detail' => 'MSI Alpha Series'],
                    'msi-bravo-series'           => ['family' => 'Bravo', 'detail' => 'MSI Bravo Series'],
                    'msi-delta'                  => ['family' => 'Delta', 'detail' => 'MSI Delta'],
                    // Văn phòng, Doanh nhân & Đồ họa
                    'msi-modern-series'          => ['family' => 'Modern', 'detail' => 'MSI Modern Series'],
                    'msi-prestige-series'        => ['family' => 'Prestige', 'detail' => 'MSI Prestige Series'],
                    'msi-summit-series'          => ['family' => 'Summit', 'detail' => 'MSI Summit Series'],
                    'msi-venture-series'         => ['family' => 'Venture', 'detail' => 'MSI Venture Series'],
                    'msi-creator-series'         => ['family' => 'Creator', 'detail' => 'MSI Creator Series'],
                    'msi-ws-series'              => ['family' => 'WS Series', 'detail' => 'MSI WS Series'],
                ],
            ],

            'gigabyte' => [
                'name' => 'Gigabyte',
                'series' => [
                    'gigabyte-aorus'    => ['family' => 'AORUS', 'detail' => 'Gigabyte AORUS'],
                    'gigabyte-aero'     => ['family' => 'AERO', 'detail' => 'Gigabyte AERO'],
                    'gigabyte-eagle'    => ['family' => 'EAGLE', 'detail' => 'Gigabyte EAGLE'],
                    'gigabyte-a16'      => ['family' => 'A16', 'detail' => 'Gigabyte A16'],
                    'gigabyte-g-series' => ['family' => 'G-Series', 'detail' => 'Gigabyte G-Series'],
                ],
            ],

            /*
             * MẪU KHI THÊM HÃNG HỢP TÁC MỚI SAU NÀY:
             * 'acer' => [
             *     'name' => 'Acer',
             *     'series' => [
             *         'acer-nitro'  => ['family' => 'Nitro', 'detail' => 'Acer Nitro'],
             *         'acer-aspire' => ['family' => 'Aspire', 'detail' => 'Acer Aspire'],
             *     ],
             * ],
             */
        ];
    }


    private function homeProductColumns(): array
    {
        return [
            'products.id', 'products.name', 'products.slug', 'products.type', 'products.picture', 'products.resize_picture',
            'products.active', 'products.status', 'products.condition', 'products.event', 'products.promo',
            'products.flash_sale', 'products.point_review', 'products.count_review', 'products.min_price',
            'products.config_public_1', 'products.config_public_2',
            'products.config_public_3', 'products.config_public_4', 'products.config_public_5',
        ];
    }

    private function homeWithRelations(): array
    {
        $isDefault = function_exists('is_default_locale') ? is_default_locale() : true;
        $relations = [
            'color' => function ($q) {
                $q->select('id', 'product_id', 'code', 'name', 'active')
                  ->with(['config' => function ($qc) {
                      $qc->select('id', 'color_id', 'name', 'slug', 'masanpham', 'price', 'price_promotion', 'price_hssv', 'active', 'sl_inventory', 'gift_image', 'good_price');
                  }]);
            },
            'gift' => function ($q) use ($isDefault) {
                if (!$isDefault) {
                    $q->withTranslation();
                }
            },
            'promotion' => function ($q) use ($isDefault) {
                if (!$isDefault) {
                    $q->withTranslation();
                }
            },
        ];
        if (!$isDefault) {
            $loc = current_locale();
            $relations['translations'] = function ($q) use ($loc) {
                $q->where('locale', $loc);
            };
        }
        return $relations;
    }

    public function index()
    {
        $locale = function_exists('current_locale') ? current_locale() : 'vi';

        $data = Cache::remember('home_page_sections_v8_' . $locale, 300, function () use ($locale) {
            $side_categories = collect();

            // Eager Loading gọn nhẹ: tránh tải cột description/long_param HTML & quan hệ parameter thừa gây tràn bộ nhớ
            $withRelations = $this->homeWithRelations();
            $prodCols = $this->homeProductColumns();

            // Cụm query lấy MAX sl_inventory & % giảm giá cao nhất để join vào cho hàm index
            $qtyExpr = '(SELECT MAX(COALESCE(configs.sl_inventory, 0)) FROM configs JOIN colors ON configs.color_id = colors.id WHERE colors.product_id = products.id AND configs.active = 1)';
            $qtySubquery = $qtyExpr . ' as max_qty';
            $discountPctSubquery = '(SELECT MAX(CASE WHEN configs.price > 0 AND configs.price_promotion > 0 AND configs.price > configs.price_promotion THEN ROUND((configs.price - configs.price_promotion) * 100 / configs.price, 2) ELSE 0 END) FROM configs JOIN colors ON configs.color_id = colors.id WHERE colors.product_id = products.id AND configs.active = 1) as max_discount_pct';

            $pro_prices = Product::with($withRelations)
                ->select($prodCols)->selectRaw($qtySubquery)->selectRaw($discountPctSubquery)
                ->whereHas('parameter', function ($q) {
                    $q->where('slug_value', 'like', 'laptop-moi');
                })
                ->where('active', 1)
                ->where('status', 1)
                ->where('type', 'laptop')
                ->orderBy('max_discount_pct', 'desc')
                ->orderBy('max_qty', 'desc')
                ->limit(48)->get();

            $laptop_news = Product::with($withRelations)
                ->select($prodCols)->selectRaw($qtySubquery)->selectRaw($discountPctSubquery)
                ->whereHas('parameter', function ($q) {
                    $q->where('slug_value', 'like', 'laptop-moi');
                })->where('type', 'laptop')->where('active', 1)
                ->orderBy('max_qty', 'desc')
                ->orderBy('max_discount_pct', 'desc')
                ->orderByRaw('status = 0, status')
                ->orderBy('condition', 'desc')
                ->limit(60)->get();

            $inStockLaptopNews = Product::with($withRelations)
                ->select($prodCols)->selectRaw($qtySubquery)->selectRaw($discountPctSubquery)
                ->whereHas('parameter', function ($q) {
                    $q->where('slug_value', 'like', 'laptop-moi');
                })
                ->where('type', 'laptop')->where('active', 1)
                ->whereRaw($qtyExpr . ' > 0')
                ->orderBy('max_discount_pct', 'desc')
                ->orderBy('max_qty', 'desc')
                ->limit(48)->get();

            $laptop_olds = collect();
            $laptop_imports = collect();

            $listQuestion = Policy::withTranslation()->where('type', 'active')->where('home', 1)
                ->select('id', 'question', 'question_en', 'slug', 'slug_en', 'summary', 'summary_en', 'font_awesome', 'home', 'logo', 'icon', 'position', 'type', 'is_en', 'link')
                ->orderBy('position', 'desc')->get();

            $existingPolicyIds = $listQuestion->pluck('id')->all();
            $extraSlugs = [
                'chinh-sach-doi-tra-bao-hanh-ap-dung-laptop-moi-100-chinh-hang',
                'chinh-sach-giao-hang',
            ];
            $extraHomePolicies = Policy::withTranslation()->where('type', 'active')
                ->whereIn('slug', $extraSlugs)
                ->when(!empty($existingPolicyIds), function ($q) use ($existingPolicyIds) {
                    $q->whereNotIn('id', $existingPolicyIds);
                })
                ->select('id', 'question', 'question_en', 'slug', 'slug_en', 'summary', 'summary_en', 'font_awesome', 'home', 'logo', 'icon', 'position', 'type', 'is_en', 'link')
                ->get()
                ->sortBy(function ($item) use ($extraSlugs) {
                    $idx = array_search($item->slug, $extraSlugs, true);
                    return $idx === false ? 99 : $idx;
                })
                ->values();

            $b2sPolicy = Policy::withTranslation()->where('type', 'active')
                ->where('slug', 'dac-quyen-tro-gia-danh-rieng-cho-hoc-sinh-sinh-vien-nganh-giao-duc')
                ->select('id', 'question', 'question_en', 'slug', 'slug_en')
                ->first();

            // Danh mục theo ngành hàng - 12 sản phẩm (2 hàng x 6 cột chuẩn TGDĐ Desktop)
            $maybans = Product::with($withRelations)
                ->select($prodCols)->selectRaw($qtySubquery)->selectRaw($discountPctSubquery)
                ->where('type', 'may-ban')->where('active', 1)
                ->orderBy('max_qty', 'desc')
                ->orderBy('max_discount_pct', 'desc')
                ->orderByRaw('status = 0, status')->orderBy('condition', 'desc')->limit(40)->get();

            $highDiscMaybans = Product::with($withRelations)
                ->select($prodCols)->selectRaw($qtySubquery)->selectRaw($discountPctSubquery)
                ->where('type', 'may-ban')->where('active', 1)->where('status', 1)
                ->orderBy('max_discount_pct', 'desc')
                ->orderBy('max_qty', 'desc')
                ->limit(24)->get();

            $manhinhs = Product::with($withRelations)
                ->select($prodCols)->selectRaw($qtySubquery)->selectRaw($discountPctSubquery)
                ->where('type', 'man-hinh-may-tinh')->where('active', 1)
                ->orderBy('max_qty', 'desc')
                ->orderBy('max_discount_pct', 'desc')
                ->orderByRaw('status = 0, status')->orderBy('condition', 'desc')->limit(24)->get();

            $highDiscManhinhs = Product::with($withRelations)
                ->select($prodCols)->selectRaw($qtySubquery)->selectRaw($discountPctSubquery)
                ->where('type', 'man-hinh-may-tinh')->where('active', 1)->where('status', 1)
                ->orderBy('max_discount_pct', 'desc')
                ->orderBy('max_qty', 'desc')
                ->limit(24)->get();

            $phukiens = Product::with($withRelations)
                ->select($prodCols)->selectRaw($qtySubquery)
                ->where('type', 'phu-kien')->where('active', 1)
                ->orderBy('max_qty', 'desc')
                ->orderByRaw('status = 0, status')->orderBy('condition', 'desc')->limit(24)->get();

            $apcs = collect();

            $adevices = Product::with($withRelations)
                ->select($prodCols)->selectRaw($qtySubquery)
                ->where('type', 'thiet-bi-van-phong')->where('active', 1)
                ->orderBy('max_qty', 'desc')
                ->orderByRaw('status = 0, status')->orderBy('condition', 'desc')->limit(24)->get();

            $anetworks = collect();
            $alaptops = collect();
            $mobiles = collect();
            $request_categories = collect();

            // Blog section (không tải cột content bài viết)
            $blogCols = ['id', 'title', 'slug', 'picture', 'active', 'created_at', 'category_id'];
            $newPostExp = Blog::withTranslation()->where('active', 1)->where('category_id', 2)
                ->select($blogCols)
                ->orderBy('id', 'desc')->first();

            $newPostExpHot = $newPostExp ? Blog::withTranslation()->where('active', 1)->where('category_id', 2)
                ->select($blogCols)
                ->where('id', '!=', $newPostExp->id)
                ->orderBy('id', 'desc')->limit(7)->get() : collect();

            $newPost = Blog::withTranslation()->where('active', 1)->select($blogCols)->orderBy('id', 'desc')->first();

            $listPostHot = $newPost ? Blog::withTranslation()->where('active', 1)
                ->select($blogCols)
                ->where('id', '!=', $newPost->id)
                ->orderBy('id', 'desc')->limit(3)->get() : collect();

            $banner = Banner::first();
            $lbanner = Banner::orderBy('id', 'desc')->first();
            $bts = null;
            $header = \App\Model\MetaData::where('key', 'like', 'trang-chu')->first();
            $first_slide = \App\Model\Setting::where('key', 'like', 'first_%')->get();
            $second_slide = collect();
            $header_banner = collect();
            $body_banner = collect();
            $home_laptop_brands_new = collect();
            $home_laptop_brands_old = collect();
            $home_price_ranges = collect();
            $a_pc_types = collect();
            $featured_categories = [];
            $homeDealsCfg = \App\Support\HomeDealsStore::allRaw();
            $allPickedIds = \App\Support\HomeDealsStore::collectAllPickedIds($homeDealsCfg);
            $pickedById = collect();
            if (!empty($allPickedIds)) {
                $pickedById = Product::with($withRelations)
                    ->select($prodCols)->selectRaw($qtySubquery)
                    ->whereIn('id', $allPickedIds)
                    ->where('active', 1)
                    ->get()
                    ->keyBy('id');
            }

            // Chống trùng lặp sản phẩm giữa các tab Deal Stage & tính mức giảm thực tế chuẩn MerchantPricing
            $dealStageUsedIds = [];

            $calcRealDiscountMeta = function ($product) {
                $firstColor = $product->color ? ($product->color->where('active', 1)->first() ?? $product->color->first()) : null;
                $activeCfg  = ($firstColor && $firstColor->config) ? ($firstColor->config->where('active', 1)->first() ?? $firstColor->config->first()) : null;
                if (!$activeCfg) {
                    return ['pct' => 0.0, 'amt' => 0.0, 'qty' => (int) ($product->max_qty ?? 0), 'valid' => false];
                }
                $price    = (float) ($activeCfg->price ?? 0);
                $proPrice = (float) ($activeCfg->price_promotion ?? 0);
                if ($proPrice <= 0 && $price > 0) {
                    $proPrice = $price;
                }
                if ($price < $proPrice) {
                    $price = $proPrice;
                }
                $mp       = \App\Support\MerchantPricing::calculate($activeCfg, $product);
                $mpDisc   = (float) ($mp['total_discount'] ?? 0);
                $final    = ($mpDisc > 0 && $proPrice > $mpDisc) ? max(0, $proPrice - $mpDisc) : $proPrice;
                $amt      = max(0.0, $price - $final);
                $pct      = ($price > 0 && $amt > 0) ? round(($amt / $price) * 100, 2) : 0.0;
                return [
                    'pct'   => $pct,
                    'amt'   => $amt,
                    'qty'   => (int) ($product->max_qty ?? 0),
                    'valid' => ($proPrice > 0 && $pct <= 75),
                ];
            };

            $sortByHighestDiscount = function ($collection) use ($calcRealDiscountMeta) {
                if (!$collection) {
                    return collect();
                }
                $scored = [];
                foreach ($collection as $item) {
                    $meta = $calcRealDiscountMeta($item);
                    if (!$meta['valid']) {
                        continue;
                    }
                    $scored[] = ['item' => $item, 'meta' => $meta];
                }
                usort($scored, function ($a, $b) {
                    if ($b['meta']['pct'] != $a['meta']['pct']) {
                        return ($b['meta']['pct'] > $a['meta']['pct']) ? 1 : -1;
                    }
                    if ($b['meta']['amt'] != $a['meta']['amt']) {
                        return ($b['meta']['amt'] > $a['meta']['amt']) ? 1 : -1;
                    }
                    $aStock = $a['meta']['qty'] > 0 ? 1 : 0;
                    $bStock = $b['meta']['qty'] > 0 ? 1 : 0;
                    if ($bStock !== $aStock) {
                        return $bStock - $aStock;
                    }
                    return $b['meta']['qty'] - $a['meta']['qty'];
                });
                $out = [];
                foreach ($scored as $row) {
                    $out[] = $row['item'];
                }
                return collect($out);
            };

            $roundRobinMerge = function (array $pools) {
                $lists = [];
                foreach ($pools as $p) {
                    if ($p && $p->count() > 0) {
                        $lists[] = $p->values()->all();
                    }
                }
                $merged = [];
                $seen   = [];
                $idx    = 0;
                while (true) {
                    $addedAny = false;
                    foreach ($lists as $arr) {
                        if (isset($arr[$idx])) {
                            $cand = $arr[$idx];
                            $cid  = (int) ($cand->id ?? 0);
                            if ($cid > 0 && !isset($seen[$cid])) {
                                $seen[$cid] = true;
                                $merged[]   = $cand;
                            }
                            $addedAny = true;
                        }
                    }
                    if (!$addedAny) {
                        break;
                    }
                    $idx++;
                }
                return collect($merged);
            };

            $resolvePickedAndFill = function ($pickedIds, $fallbackPool, $autoFill = true, $limit = 12, &$globalUsed = null) use ($pickedById) {
                $list = [];
                $used = [];
                foreach ((array) $pickedIds as $pid) {
                    $pid = (int) $pid;
                    if ($pid > 0 && isset($pickedById[$pid]) && !isset($used[$pid])) {
                        $used[$pid] = true;
                        if (is_array($globalUsed)) {
                            $globalUsed[$pid] = true;
                        }
                        $list[] = $pickedById[$pid];
                        if (count($list) >= $limit) {
                            break;
                        }
                    }
                }
                if ($autoFill && count($list) < $limit && $fallbackPool) {
                    // Lượt 1: ưu tiên SP chưa xuất hiện ở tab trước
                    foreach ($fallbackPool as $item) {
                        $iid = (int) ($item->id ?? 0);
                        $isGloballyUsed = is_array($globalUsed) && isset($globalUsed[$iid]);
                        if ($iid > 0 && !isset($used[$iid]) && !$isGloballyUsed) {
                            $used[$iid] = true;
                            if (is_array($globalUsed)) {
                                $globalUsed[$iid] = true;
                            }
                            $list[] = $item;
                            if (count($list) >= $limit) {
                                break;
                            }
                        }
                    }
                    // Lượt 2: nếu danh mục ít SP và chưa đủ $limit thì bù thêm SP thuộc pool đó (không trùng trong chính tab này)
                    if (count($list) < $limit) {
                        foreach ($fallbackPool as $item) {
                            $iid = (int) ($item->id ?? 0);
                            if ($iid > 0 && !isset($used[$iid])) {
                                $used[$iid] = true;
                                $list[] = $item;
                                if (count($list) >= $limit) {
                                    break;
                                }
                            }
                        }
                    }
                }
                return collect($list);
            };

            // 1) Tab Flash Sale: SP giảm giá cao nhất gồm đều cả 3 nhóm Laptop mới + PC Máy bàn + Màn hình (KHÔNG Laptop cũ)
            $flashLaptopPool  = $sortByHighestDiscount($pro_prices);
            $flashPcPool      = $sortByHighestDiscount($highDiscMaybans);
            $flashMonitorPool = $sortByHighestDiscount($highDiscManhinhs);
            $flashSalePool    = $roundRobinMerge([
                $flashLaptopPool,
                $flashPcPool,
                $flashMonitorPool,
            ]);

            // 2) Tab Chỉ có tại Thanh Hương 50%: Laptop mới mức giảm cao nhất & SP trong kho còn hàng (max_qty > 0)
            $inStockMaybans      = $maybans->filter(function ($p) { return (int) ($p->max_qty ?? 0) > 0; })->values();
            $inStockManhinhs     = $manhinhs->filter(function ($p) { return (int) ($p->max_qty ?? 0) > 0; })->values();
            $inStockOffice       = $adevices->filter(function ($p) { return (int) ($p->max_qty ?? 0) > 0; })->values();
            $inStockLaptopSorted = $sortByHighestDiscount($inStockLaptopNews);
            $onlyThanhHuongPool  = $inStockLaptopSorted->concat(
                $sortByHighestDiscount($inStockMaybans->concat($inStockManhinhs))
            );

            // 3) Tab Rẻ hơn mỗi ngày (Online Only): CHỈ tồn kho (max_qty > 0) — Laptop mới, PC, Màn hình, TB văn phòng & Máy in
            // Dùng phần Laptop còn hàng kế tiếp (sau 12 máy top của tab Chỉ có tại Thanh Hương) để tab này lên đều cả 4 nhóm!
            $inStockLaptopForOnline = $inStockLaptopSorted->slice(12)->concat($inStockLaptopSorted->take(12))->values();
            $onlineOnlyPool = $roundRobinMerge([
                $inStockLaptopForOnline,
                $sortByHighestDiscount($inStockMaybans),
                $sortByHighestDiscount($inStockManhinhs),
                $sortByHighestDiscount($inStockOffice),
            ]);

            $autoPools = [
                'flash-sale'       => $flashSalePool,
                'only-thanh-huong' => $onlyThanhHuongPool,
                'online-only'      => $onlineOnlyPool,
                'laptop-moi'       => $laptop_news,
                'may-ban'          => $maybans,
                'man-hinh'         => $manhinhs,
                'phu-kien'         => $phukiens,
            ];

            $isEnHome = ($locale === 'en');
            $dsCfg = $homeDealsCfg['deal_stage'];
            $perTabLimit = (int) ($dsCfg['per_tab_limit'] ?? 12);
            $promo_tabs = [];
            foreach ($dsCfg['tabs'] as $dTab) {
                $tKey = $dTab['key'];
                $pool = $autoPools[$tKey] ?? $pro_prices;
                $tabItems = $resolvePickedAndFill(
                    $dTab['product_ids'] ?? [],
                    $pool,
                    !array_key_exists('auto_fill', $dTab) || !empty($dTab['auto_fill']),
                    $perTabLimit,
                    $dealStageUsedIds
                );
                $promo_tabs[] = [
                    'key'   => $tKey,
                    'label' => $isEnHome ? ($dTab['label_en'] ?: $dTab['label_vi']) : $dTab['label_vi'],
                    'badge' => ($tKey === 'flash-sale') ? ($isEnHome ? 'Hot Deals' : 'Giá sốc') : '',
                    'url'   => locale_url($dTab['url'] ?? '/khuyen-mai'),
                    'items' => $tabItems,
                ];
            }

            $csCfg = $homeDealsCfg['campaign_strip'];
            $csG1Ids = array_values(array_unique(array_map('intval', $csCfg['group1_ids'] ?? [])));
            $csG2Ids = array_values(array_unique(array_map('intval', $csCfg['group2_ids'] ?? [])));
            $csG1Set = array_flip($csG1Ids);
            $csG2Set = array_flip($csG2Ids);

            if (!empty($csG1Ids) || !empty($csG2Ids)) {
                $pickByGroup = function (array $ids, $groupKey, $limit) use ($pickedById) {
                    $inStock = [];
                    $other = [];
                    foreach ($ids as $pid) {
                        if (!isset($pickedById[$pid])) {
                            continue;
                        }
                        $p = clone $pickedById[$pid];
                        $p->xmas_group = $groupKey;
                        if ((int) ($p->status ?? 0) === 1) {
                            $inStock[] = $p;
                        } else {
                            $other[] = $p;
                        }
                    }
                    return array_slice(array_merge($inStock, $other), 0, $limit);
                };
                $g1List = $pickByGroup($csG1Ids, 'g1', 12);
                $g2List = $pickByGroup($csG2Ids, 'g2', 12);
                // Xen kẽ 2 nhóm để tab "Tất cả Deal Giáng Sinh" đa dạng cả 2 mức giảm ngay màn hình đầu
                $csItems = collect();
                $maxLen = max(count($g1List), count($g2List));
                for ($xi = 0; $xi < $maxLen; $xi++) {
                    if (isset($g1List[$xi])) {
                        $csItems->push($g1List[$xi]);
                    }
                    if (isset($g2List[$xi])) {
                        $csItems->push($g2List[$xi]);
                    }
                }
            } else {
                $csItems = $resolvePickedAndFill(
                    $csCfg['product_ids'] ?? [],
                    $laptop_imports->count() >= 4 ? $laptop_imports : $laptop_news,
                    true,
                    12,
                    $dealStageUsedIds
                );
            }

            $dsHeaderBanner = $dsCfg['header_banner'];
            if ($isEnHome && ($dsHeaderBanner === '' || $dsHeaderBanner === '/templates/laptopre/assets/images/banners/deal-stage-header.jpg')) {
                $dsHeaderBanner = '/templates/laptopre/assets/images/banners/deal-stage-header-en.jpg';
            } elseif ($dsHeaderBanner === '') {
                $dsHeaderBanner = '/templates/laptopre/assets/images/banners/deal-stage-header.jpg';
            }
            $csPosterImg = $csCfg['poster_image'];
            if ($isEnHome && $csPosterImg === '/templates/laptopre/assets/images/banners/poster-laptop-week.jpg') {
                $csPosterImg = '/templates/laptopre/assets/images/banners/poster-laptop-week-en.jpg';
            }

            $home_deals = [
                'deal_stage' => [
                    'active'        => !empty($dsCfg['active']),
                    'header_banner' => $dsHeaderBanner,
                    'title'         => $isEnHome ? $dsCfg['title_en'] : $dsCfg['title_vi'],
                    'subtitle'      => $isEnHome ? $dsCfg['subtitle_en'] : $dsCfg['subtitle_vi'],
                ],
                'duo_banners' => [
                    'active' => !empty($homeDealsCfg['duo_banners']['active']),
                    'items'  => array_values(array_map(function ($it) use ($isEnHome) {
                        $it['image'] = \App\Support\ResponsiveImageHelper::resolveLocaleAsset($it['image'] ?? '', $isEnHome);
                        return $it;
                    }, array_filter($homeDealsCfg['duo_banners']['items'], function ($it) {
                        return !empty($it['active']);
                    }))),
                ],
                'online_spotlight' => [
                    'active'  => !empty($homeDealsCfg['online_spotlight']['active']),
                    'heading' => $isEnHome ? $homeDealsCfg['online_spotlight']['heading_en'] : $homeDealsCfg['online_spotlight']['heading_vi'],
                    'items'   => array_values(array_map(function ($it) use ($isEnHome) {
                        $it['image'] = \App\Support\ResponsiveImageHelper::resolveLocaleAsset($it['image'] ?? '', $isEnHome);
                        return $it;
                    }, $homeDealsCfg['online_spotlight']['items'] ?? [])),
                ],
                'campaign_strip' => [
                    'active'       => !empty($csCfg['active']),
                    'theme'        => $csCfg['theme'] ?? 'christmas-2026',
                    'eyebrow'      => $isEnHome ? ($csCfg['eyebrow_en'] ?? 'CHRISTMAS SALE · DEC 20 – 27, 2026') : ($csCfg['eyebrow_vi'] ?? 'SALE GIÁNG SINH · 20/12 – 27/12/2026'),
                    'heading'      => $isEnHome ? $csCfg['heading_en'] : $csCfg['heading_vi'],
                    'poster_image' => $csPosterImg,
                    'poster_url'   => locale_url($csCfg['poster_url']),
                    'more_url'     => locale_url($csCfg['more_url']),
                    'g1_count'     => count($csG1Ids),
                    'g2_count'     => count($csG2Ids),
                    'items'        => $csItems,
                ],
            ];

            // Master Cold-Start SQL cho khối "Gợi ý cho bạn" (18 SP = 3 hàng x 6 cột Desktop, 6x3 Tablet, 9x2 Mobile)
            $recBundle = \App\Support\HomeRecommendationEngine::fetchProducts([], 18, $locale);
            $recommended_products = $recBundle['products'];
            $recommended_meta     = $recBundle['meta'];

            $industry_tabs = [];

            $pro_prices     = $pro_prices->take(12);
            $laptop_news    = $laptop_news->take(12);
            $laptop_imports = $laptop_imports->take(12);
            $laptop_olds    = $laptop_olds->take(12);
            $maybans        = $maybans->take(12);
            $manhinhs       = $manhinhs->take(12);
            $phukiens       = $phukiens->take(12);
            $adevices       = $adevices->take(12);

            return compact(
                'listQuestion', 'extraHomePolicies', 'b2sPolicy', 'side_categories', 'pro_prices', 'laptop_news', 'laptop_imports', 'laptop_olds',
                'maybans', 'apcs', 'manhinhs', 'phukiens', 'adevices', 'anetworks', 'alaptops', 'mobiles',
                'request_categories', 'featured_categories', 'promo_tabs', 'home_deals', 'industry_tabs', 'recommended_products', 'recommended_meta', 'newPostExp', 'newPostExpHot', 'newPost', 'listPostHot',
                'banner', 'lbanner', 'bts', 'header', 'first_slide', 'second_slide', 'header_banner', 'body_banner',
                'home_laptop_brands_new', 'home_laptop_brands_old', 'home_price_ranges', 'a_pc_types'
            );
        });

        // Tính bộ đếm ngược & khung giờ Flash Sale theo thời gian thực GMT+7 (ngoài cache 600s)
        $data['flash_sale_schedule'] = \App\Support\FlashSaleSchedule::currentState($locale === 'en');

        return view('laptop.index.index', $data);
    }

    /**
     * Dựng đúng 10 Danh mục nổi bật (KHÔNG hãng):
     * Laptop gồm: Laptop mới, Laptop mới nhập khẩu, Laptop cũ; 7 ô còn lại là các ngành hàng chính.
     */
    private function buildHomeFeaturedCategories(
        $locale,
        $brandsNew,
        $laptopNews,
        $laptopOlds,
        $maybans,
        $manhinhs,
        $phukiens,
        $apcs,
        $alaptops,
        $adevices,
        $anetworks,
        $requestCategories
    ) {
        $isEn = ($locale === 'en');

        $resolveProdThumb = function ($prod) {
            if (!$prod) {
                return null;
            }
            $raw = ltrim((string) ($prod->resize_picture ?: $prod->picture), '/');
            if ($raw === '') {
                return null;
            }
            if (strpos($raw, 'upload/') === 0) {
                $raw = substr($raw, 7);
            }
            if (strpos($raw, 'resize/') === 0) {
                $raw = substr($raw, 7);
            }
            $resizeAbs = public_path('upload/resize/' . $raw);
            $origAbs = public_path('upload/' . $raw);
            if (is_file($resizeAbs) && (@filesize($resizeAbs) >= 20480 || !is_file($origAbs) || @filesize($origAbs) <= @filesize($resizeAbs))) {
                return '/upload/resize/' . $raw;
            }
            if (is_file($origAbs)) {
                return '/upload/' . $raw;
            }
            return null;
        };

        $findCategoryOrProductThumb = function ($type, $collection, $fallbackImg) use ($resolveProdThumb) {
            if ($collection && $collection->count() > 0) {
                foreach ($collection as $item) {
                    $t = $resolveProdThumb($item);
                    if ($t !== null) {
                        return $t;
                    }
                }
            }
            $dbProd = Product::where('type', $type)
                ->where('active', 1)
                ->orderByRaw('(CASE WHEN resize_picture IS NOT NULL AND resize_picture != "" THEN 0 ELSE 1 END)')
                ->orderBy('condition', 'desc')
                ->orderBy('id', 'desc')
                ->first(['id', 'name', 'picture', 'resize_picture']);
            $t = $resolveProdThumb($dbProd);
            return $t !== null ? $t : $fallbackImg;
        };

        // Ảnh đại diện thật cho Laptop mới nhập khẩu
        $importLaptopProd = Product::where('type', 'laptop')
            ->where('active', 1)
            ->whereHas('parameter', function ($q) {
                $q->where('slug_value', 'laptop-moi-nhap-khau');
            })
            ->orderBy('condition', 'desc')
            ->orderBy('id', 'desc')
            ->first(['id', 'name', 'picture', 'resize_picture']);
        $importLaptopThumb = $resolveProdThumb($importLaptopProd) ?: '/templates/laptopre/assets/images/nav/nav-laptop-moi.webp';

        $sidebarImgBySlug = [];
        foreach ($requestCategories as $rc) {
            if (!empty($rc->image) && is_file(public_path('upload/' . ltrim($rc->image, '/')))) {
                $sidebarImgBySlug[ltrim((string) $rc->slug, '/')] = '/upload/' . ltrim($rc->image, '/');
            }
        }

        $catalog10 = [
            ['url' => '/laptop-moi',           'vi' => 'Laptop mới',           'en' => 'New Laptops',        'img' => $findCategoryOrProductThumb('laptop', $laptopNews, '/templates/laptopre/assets/images/nav/nav-laptop-moi.webp')],
            ['url' => '/laptop-moi-nhap-khau', 'vi' => 'Laptop mới nhập khẩu', 'en' => 'Imported Laptops',   'img' => $importLaptopThumb],
            ['url' => '/laptop-cu',            'vi' => 'Laptop cũ',            'en' => 'Used Laptops',       'img' => $findCategoryOrProductThumb('laptop', $laptopOlds, '/templates/laptopre/assets/images/nav/nav-laptop-moi.webp')],
            ['url' => '/may-ban',              'vi' => 'PC - Máy bàn',         'en' => 'Desktop PCs',        'img' => $findCategoryOrProductThumb('may-ban', $maybans, '/templates/laptopre/assets/images/nav/nav-pc-may-ban.webp')],
            ['url' => '/man-hinh-may-tinh',    'vi' => 'Màn hình',             'en' => 'Monitors',           'img' => $findCategoryOrProductThumb('man-hinh-may-tinh', $manhinhs, '/templates/laptopre/assets/images/nav/nav-man-hinh.webp')],
            ['url' => '/phu-kien',             'vi' => 'Phụ kiện',             'en' => 'Accessories',        'img' => $findCategoryOrProductThumb('phu-kien', $phukiens, '/templates/laptopre/assets/images/nav/nav-phu-kien.webp')],
            ['url' => '/linh-kien-pc',         'vi' => 'Linh kiện PC',         'en' => 'PC Parts',           'img' => $findCategoryOrProductThumb('linh-kien-pc', $apcs, '/templates/laptopre/assets/images/Icon/linhkienpc/VGA.webp')],
            ['url' => '/linh-kien-laptop',     'vi' => 'Linh kiện Laptop',     'en' => 'Laptop Parts',       'img' => $findCategoryOrProductThumb('linh-kien-laptop', $alaptops, '/templates/laptopre/assets/images/Icon/linhkienlaptop/pin-laptop-UPS.webp')],
            ['url' => '/thiet-bi-van-phong',   'vi' => 'Thiết bị văn phòng',   'en' => 'Office & Printers',  'img' => $findCategoryOrProductThumb('thiet-bi-van-phong', $adevices, '/templates/laptopre/assets/images/nav/nav-may-in.webp')],
            ['url' => '/thiet-bi-mang',        'vi' => 'Thiết bị mạng',        'en' => 'Networking',         'img' => $findCategoryOrProductThumb('thiet-bi-mang', $anetworks, '/templates/laptopre/assets/images/wifi.webp')],
        ];

        $items = [];
        foreach ($catalog10 as $catDef) {
            $slugKey = ltrim($catDef['url'], '/');
            $img = $catDef['img'];
            if (strpos($img, '/templates/') === 0 && isset($sidebarImgBySlug[$slugKey])) {
                $img = $sidebarImgBySlug[$slugKey];
            }
            $items[] = [
                'title' => $isEn ? $catDef['en'] : $catDef['vi'],
                'url'   => locale_url($catDef['url']),
                'image' => $img,
            ];
        }

        return $items;
    }

    public function getPolicy(Request $request, $id = null)
    {
        $policyId = (int) ($id ?: $request->route('id') ?: $request->input('id', 0));
        if ($policyId <= 0) {
            return response()->json(['', '', ''], 404);
        }

        $locale = function_exists('current_locale') ? current_locale() : (app()->getLocale() ?: 'vi');
        $payload = Cache::remember('home_policy_modal_' . $policyId . '_' . $locale, 3600, function () use ($policyId, $locale) {
            $policy = Policy::withTranslation($locale)->find($policyId);
            if (!$policy) {
                return null;
            }

            $title = $policy->tr('question', $locale);
            if ($locale === 'en' && !empty($policy->question_en) && $title === $policy->question) {
                $title = $policy->question_en;
            }
            $title = strip_tags(trim((string) $title));

            $answer = $policy->tr('answer', $locale);
            if ($locale === 'en' && !empty($policy->answer_en) && $answer === $policy->answer) {
                $answer = $policy->answer_en;
            }

            $slug = $policy->tr('slug', $locale) ?: $policy->slug;
            if ($locale === 'en' && !empty($policy->slug_en) && $slug === $policy->slug) {
                $slug = $policy->slug_en;
            }
            $detailUrl = $slug ? (function_exists('locale_url') ? locale_url('/cau-hoi-thuong-gap/' . $slug) : '/cau-hoi-thuong-gap/' . $slug) : '';

            $answer = \App\Support\AppleProseNormalizer::render($answer, $title);

            return [$title, '<div class="anw-body th-apple-prose">' . (string) $answer . '</div>', $detailUrl];
        });

        if ($payload === null) {
            return response()->json(['', '', ''], 404);
        }

        return response()->json($payload);
    }
    
    public function getPolicyBySlug(Request $request){
        $policy = Policy::withTranslation()->where('slug', 'like', $request->slug)->firstOrFail();
        $title = strip_tags(trim((string) $policy->tr('question')));
        $answer = \App\Support\AppleProseNormalizer::render($policy->tr('answer'), $title);
        $return = '<div class="anw-body th-apple-prose">' . $answer . '</div>';
        return $return;
    }

    public function search(Request $request)
    {
        $request->validate(['title' => 'required'], ['title.required' => 'Bạn cần nhập từ khóa']);
        $keyword = trim($request->title);
        if (!$keyword) return redirect()->back();

        $perPage = 20; // ĐỒNG BỘ SỐ LƯỢNG 20 SP/TRANG VỚI PAGINATE (4x5 Desktop, 10x2 Mobile)

        // Subquery để orderBy sl_inventory cho hàm Search
        $qtySubquery = '(SELECT MAX(COALESCE(configs.sl_inventory, 0)) FROM configs JOIN colors ON configs.color_id = colors.id WHERE colors.product_id = products.id AND configs.active = 1) as max_qty';

        // 1. Khởi tạo Query chuẩn (gọn nhẹ, không tải HTML description/detail gây tràn RAM)
        $prodCols = $this->homeProductColumns();
        $withRelations = $this->homeWithRelations();

        $query = Product::with($withRelations)
                        ->select($prodCols)->selectRaw($qtySubquery)
                        ->where('active', 1);

        // Đồng bộ thứ tự ưu tiên: Tồn Kho > Còn hàng > Nổi bật > ID
        $query->orderBy('max_qty', 'desc');
        $query->orderByRaw('products.status = 1 DESC');
        $query->orderBy('condition', 'desc'); 
        $query->orderBy('products.id', 'desc');

        // 2. Tìm kiếm chính xác cụm từ
        $query->where(function ($q) use ($keyword) {
            $q->where('products.name', 'like', '%' . $keyword . '%')
            ->orWhereHas('color.config', function ($q_config) use ($keyword) {
                $q_config->where('name', 'like', '%' . $keyword . '%')->orWhere('masanpham', 'like', '%' . $keyword . '%');
            });
        });

        // Chỉ lấy sản phẩm có ít nhất 1 cấu hình active > 0đ để số lượng render luôn khớp 100% với count_products & AJAX
        $query->whereHas('color', function ($qColor) {
            $qColor->where('active', 1)->whereHas('config', function ($qCfg) {
                $qCfg->where('active', 1)->where('price', '>', 0);
            });
        });

        $countQuery = clone $query;
        $countQuery->orders = null;
        $countQuery->getQuery()->columns = ['products.id'];
        $count_products = $countQuery->count();

        $products = $query->limit($perPage)->get();

        \App\Support\SearchTelemetry::recordSearch($keyword, $count_products);

        // 3. Gợi ý nếu không thấy kết quả
        $suggested_products = collect();
        if ($products->isEmpty()) {
            $suggested_products = Product::with($withRelations)
                ->select($prodCols)->selectRaw($qtySubquery)
                ->whereHas('parameter', function ($q) { $q->where('slug_value', 'like', 'laptop-moi'); })
                ->where('active', 1)
                ->where('products.status', '!=', 0)
                ->orderBy('max_qty', 'desc')
                ->orderByRaw('products.status = 1 DESC')
                ->limit($perPage)->get();
        }

        return view('laptop.index.search', compact('products', 'keyword', 'count_products', 'suggested_products'));
    }

    public function location() {
        $branchs = BranchMarket::all();
        return view('laptop.index.location', compact('branchs'));
    }
    
    private function merchantConfigColumns(): array
    {
        return ['id', 'color_id', 'name', 'slug', 'masanpham', 'price', 'price_promotion', 'good_price', 'short_param', 'active'];
    }

    private function merchantWithRelations(): array
    {
        return [
            'color' => function ($q) {
                $q->select('id', 'product_id', 'name', 'code', 'active')
                  ->with([
                      'picture' => function ($qp) {
                          $qp->select('id', 'color_id', 'url', 'position');
                      },
                      'product' => function ($qprod) {
                          $qprod->select(
                              'id', 'name', 'type', 'slug', 'masanpham', 'status', 'active',
                              'picture', 'condition', 'keyword',
                              'config_public_1', 'config_public_2', 'config_public_3', 'config_public_4', 'config_public_5',
                              DB::raw('LEFT(products.description, 20000) as description')
                          )->with(['parameter', 'promotion', 'gift']);
                      },
                  ]);
            },
        ];
    }

    private function renderChunkedXmlFeed($idQuery, string $orderDir, string $view, array $sharedData, string $contentType, int $chunkSize = 150)
    {
        $ids = $idQuery->pluck('configs.id')->all();

        $xml = view($view, array_merge($sharedData, [
            'configs'     => collect(),
            'wrapSection' => 'start',
        ]))->render();

        $relations = $this->merchantWithRelations();
        $cols      = $this->merchantConfigColumns();

        // Nếu đang bật APP_DEBUG=true (Staging/Local), Ignition CompilerEngine giữ lại toàn bộ $data từng chunk vào RAM
        $bladeEngine = app('view.engine.resolver')->resolve('blade');
        $resetIgnitionCache = ($bladeEngine instanceof \Facade\Ignition\Views\Engines\CompilerEngine)
            ? \Closure::bind(function () {
                $this->lastCompiledData = [];
            }, $bladeEngine, \Facade\Ignition\Views\Engines\CompilerEngine::class)
            : null;

        foreach (array_chunk($ids, $chunkSize) as $chunkIds) {
            $configs = Config::with($relations)
                ->select($cols)
                ->whereIn('id', $chunkIds)
                ->orderBy('id', $orderDir)
                ->get();

            $xml .= view($view, array_merge($sharedData, [
                'configs'     => $configs,
                'wrapSection' => 'items',
            ]))->render();

            if ($resetIgnitionCache) {
                $resetIgnitionCache();
            }
            unset($configs);
            gc_collect_cycles();
        }

        $xml .= view($view, array_merge($sharedData, [
            'configs'     => collect(),
            'wrapSection' => 'end',
        ]))->render();

        return response($xml, 200)->header('Content-Type', $contentType);
    }

    public function merchant() {
        $targetedPromos = \App\Support\MerchantPricing::configTargetedPromotions();
        $noGiftAmount   = \App\Support\MerchantPricing::defaultNoGiftAmount();

        $idQuery = Config::whereHas('color.product', function ($query) {
                $query->where('active', 1)
                    ->where('type', 'like', '%laptop%')
                    ->where('status', '!=', 0);
            })
            ->where(function ($q) {
                $q->whereHas('color.product.parameter', function ($subQuery) {
                    $subQuery->where('slug_name', 'laptop')
                            ->where('slug_value', 'laptop-moi-chinh-hang');
                });
            })
            ->where('active', 1)
            ->orderBy('id', 'asc')
            ->limit(1000);

        return $this->renderChunkedXmlFeed(
            $idQuery,
            'asc',
            'laptop.index.merchant',
            compact('targetedPromos', 'noGiftAmount'),
            'text/xml; charset=utf-8'
        );
    }
    
    public function merchantB() {
        $targetedPromos = \App\Support\MerchantPricing::configTargetedPromotions();
        $noGiftAmount   = \App\Support\MerchantPricing::defaultNoGiftAmount();

        $idQuery = Config::whereHas('color.product', function ($query) {
                $query->where('active', 1)
                    ->where('type', 'like', '%laptop%')
                    ->where('status', '!=', 0);
            })
            ->where(function ($q) {
                $q->whereHas('color.product.parameter', function ($subQuery) {
                    $subQuery->where('slug_name', 'laptop')
                            ->where('slug_value', 'laptop-moi-chinh-hang');
                });
            })
            ->where('active', 1)
            ->orderBy('id', 'asc')
            ->skip(1000)
            ->take(PHP_INT_MAX);

        return $this->renderChunkedXmlFeed(
            $idQuery,
            'asc',
            'laptop.index.merchant',
            compact('targetedPromos', 'noGiftAmount'),
            'text/xml; charset=utf-8'
        );
    }

    public function merchantCu() {
        $targetedPromos = \App\Support\MerchantPricing::configTargetedPromotions();
        $noGiftAmount   = \App\Support\MerchantPricing::defaultNoGiftAmount();

        $configs = Config::with($this->merchantWithRelations())
        ->select($this->merchantConfigColumns())
        ->whereHas('color.product', function ($query) {
            $query->where('active', 1)
                    ->where('type', 'like', '%laptop%')
                    ->where('status', '!=', 0);
        })
        ->whereHas('color.product.parameter', function ($query) {
            $query->where('slug_value', 'like', '%laptop-cu%');
        })->where('active', 1)
        ->orderBy('id', 'asc')
        ->get();

        return response()
            ->view('laptop.index.merchantCu', compact('configs', 'targetedPromos', 'noGiftAmount'))
            ->header('Content-Type', 'text/xml; charset=utf-8');
    }

    public function merchantNk() {
        $targetedPromos = \App\Support\MerchantPricing::configTargetedPromotions();
        $noGiftAmount   = \App\Support\MerchantPricing::defaultNoGiftAmount();

        $configs = Config::with($this->merchantWithRelations())
        ->select($this->merchantConfigColumns())
        ->whereHas('color.product', function ($query) {
            $query->where('active', 1)
                  ->where('type', 'like', '%laptop%')
                  ->where('status', '!=', 0);
        })
        ->whereDoesntHave('color.product.parameter', function ($query) {
            $query->where('slug_value', 'laptop-moi-chinh-hang')->orWhere('slug_value', 'like', '%laptop-cu%');
        })
        ->where('active', 1)
        ->where('name', 'not like', '%Mới 100% chính hãng%')
        ->orderBy('id', 'asc')
        ->get();

        return response()
            ->view('laptop.index.merchantNk', compact('configs', 'targetedPromos', 'noGiftAmount'))
            ->header('Content-Type', 'text/xml; charset=utf-8');
    }

    public function merchantPC() {
        $targetedPromos = \App\Support\MerchantPricing::configTargetedPromotions();
        $noGiftAmount   = \App\Support\MerchantPricing::defaultNoGiftAmount();

        $configs = Config::with($this->merchantWithRelations())
            ->select($this->merchantConfigColumns())
            ->whereHas('color.product', function ($query) {
                $query->where('active', 1)
                    ->where('type', 'like', '%may-ban%')
                    ->where('status', '!=', 0);
            })->where('active', 1)
            ->orderBy('id', 'asc')
            ->get();

        return response()
            ->view('laptop.index.merchantPC', compact('configs', 'targetedPromos', 'noGiftAmount'))
            ->header('Content-Type', 'text/xml; charset=utf-8');
    }

    public function merchantAll() {
        $targetedPromos = \App\Support\MerchantPricing::configTargetedPromotions();
        $noGiftAmount   = \App\Support\MerchantPricing::defaultNoGiftAmount();

        $configs = Config::with($this->merchantWithRelations())
        ->select($this->merchantConfigColumns())
        ->whereHas('color.product', function ($query) {
            $query->where('active', 1)
                ->where('name', 'not like', '%Tặng%')
                ->where('type', 'not like', '%may-ban%')
                ->where('type', 'not like', '%laptop%')
                ->where('status', '!=', 0);
        })
        ->where('name', 'not like', '%Tặng%')
        ->where('active', 1)
        ->orderBy('id', 'asc')
        ->get();

        return response()
            ->view('laptop.index.merchantAll', compact('configs', 'targetedPromos', 'noGiftAmount'))
            ->header('Content-Type', 'text/xml; charset=utf-8');
    }

    public function reviewMerchant()
    {
        $reviews = Review::select(['id', 'name', 'description', 'created_at', 'review', 'email', 'phone', 'config_id', 'picture', 'parent_id', 'active', 'is_auto'])
            ->with(['config' => function ($qc) {
                $qc->select(['id', 'color_id', 'slug', 'masanpham', 'active'])
                   ->with(['color' => function ($qcolor) {
                       $qcolor->select(['id', 'product_id'])
                              ->with(['product' => function ($qp) {
                                  $qp->select(['id', 'name', 'type', 'masanpham', 'active'])
                                     ->with(['parameter']);
                              }]);
                   }]);
            }])
            ->where('parent_id', 0)
            ->where('active', 1)
            ->where('is_auto', 0)
            ->whereNotNull('config_id')
            ->where('config_id', '>', 0)
            ->where(function ($q) {
                $q->where('picture', '!=', 'review/no-image.png')
                  ->orWhereNotNull('phone')
                  ->orWhereNotNull('email');
            })
            ->orderBy('id', 'desc')
            ->get();

        return response()->view('laptop.index.review_merchant', compact('reviews'))
                         ->header('Content-Type', 'text/xml; charset=utf-8');
    }

    public function merchantTiktokLaptop()
    {
        $tiktokBrands   = $this->getTiktokLaptopBrands();
        $brandSlugs     = array_keys($tiktokBrands);
        $targetedPromos = \App\Support\MerchantPricing::configTargetedPromotions();
        $noGiftAmount   = \App\Support\MerchantPricing::defaultNoGiftAmount();
        $usedIds        = new \ArrayObject();

        $idQuery = Config::whereHas('color.product', function ($query) {
                $query->where('active', 1)
                    ->where('type', 'like', '%laptop%');
            })
            ->whereHas('color.product.parameter', function ($subQuery) {
                $subQuery->where('slug_name', 'laptop')
                    ->where('slug_value', 'laptop-moi-chinh-hang');
            })
            ->whereHas('color.product.parameter', function ($subQuery) use ($brandSlugs) {
                $subQuery->where('slug_name', 'hang-san-xuat')
                    ->whereIn('slug_value', $brandSlugs);
            })
            ->where('active', 1)
            ->where('price', '>', 0)
            ->orderBy('id', 'desc')
            ->limit(5000);

        return $this->renderChunkedXmlFeed(
            $idQuery,
            'desc',
            'laptop.index.merchant-tiktok-laptop',
            compact('tiktokBrands', 'targetedPromos', 'noGiftAmount', 'usedIds'),
            'application/xml; charset=UTF-8'
        );
    }

    public function about(Request $request)
    {
        $brands = Category::where('parent_id', 7)->orderBy('ordinarily', 'asc')->get();
        return view('laptop.index.about', compact('brands'));
    }

    public function about_en(Request $request)
    {
        $brands = Category::where('parent_id', 7)->orderBy('ordinarily', 'asc')->get();
        return view('laptop.index.about_en', compact('brands'));
    }

    public function sendB2BEmail(Request $request)
    {
        $isEn = $request->input('locale') === 'en' || app()->getLocale() === 'en';
        // 1. VALIDATE DỮ LIỆU ĐẦU VÀO ĐỂ BẢO VỆ DATABASE
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'txtCustomerName'   => 'required|string|max:255',
            'txtCustomerMobile' => 'required|string|max:20',
            'txtCustomerEmail'  => 'nullable|email|max:255',
            'txtCompanyName'    => 'nullable|string|max:255',
            'txtMasothue'       => 'nullable|string|max:50',
            'note'              => 'nullable|string|max:2000',
            'txtNote'           => 'nullable|string|max:2000',
        ], [
            'txtCustomerName.required'   => $isEn ? 'Please enter your Full Name.' : 'Vui lòng nhập Họ và Tên.',
            'txtCustomerMobile.required' => $isEn ? 'Please enter your Phone Number.' : 'Vui lòng nhập Số điện thoại.',
            'txtCustomerEmail.email'     => $isEn ? 'Invalid Email format.' : 'Định dạng Email không hợp lệ.',
            'txtCustomerEmail.max'       => $isEn ? 'Email is too long (max 255 characters).' : 'Email quá dài (tối đa 255 ký tự).',
            'txtCustomerName.max'        => $isEn ? 'Name is too long (max 255 characters).' : 'Họ tên quá dài (tối đa 255 ký tự).'
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()]);
        }

        $noteVal = \App\Support\BranchCatalog::appendNote($request, (string) $request->input('note', $request->input('txtNote', '')));

        $hasConfig = false;
        $productName = '';
        $productUrl = '';
        $configPrice = '';
        
        // Mảng chứa chi tiết các sản phẩm khách đã chọn
        $requestedProducts = []; 

        // TRƯỜNG HỢP 1: Gửi 1 sản phẩm từ trang Chi tiết sản phẩm
        if (!empty($request->config_id)) {
            $config = Config::with('color.product')->find($request->config_id);
            if ($config) {
                $hasConfig = true;
                $configPrice = number_format($config->price_promotion, 0, ',', '.') . ' VNĐ';
                if ($config->color && $config->color->product) {
                    $product = $config->color->product;
                    $productName = $config->name;
                    $productUrl = url('/' . $product->type . '/' . $config->slug);
                    
                    $requestedProducts[] = [
                        'id'    => $config->id,
                        'name'  => $config->name,
                        'qty'   => 1,
                        'price' => $configPrice,
                        'url'   => $productUrl
                    ];
                }
            }
        }

        // TRƯỜNG HỢP 2: Gửi nhiều sản phẩm từ Form B2B
        if (!empty($request->products) && is_array($request->products)) {
            $hasConfig = true;
            foreach ($request->products as $item) {
                $config = Config::with('color.product')->find($item['id'] ?? 0);
                if ($config) {
                    $price = $config->price_promotion > 0 ? number_format($config->price_promotion, 0, ',', '.') . ' VNĐ' : 'Liên hệ';
                    $url = ($config->color && $config->color->product) ? url('/' . $config->color->product->type . '/' . $config->slug) : '';
                    
                    $requestedProducts[] = [
                        'id'    => $config->id,
                        'name'  => $config->name,
                        'qty'   => $item['qty'] ?? 1,
                        'price' => $price,
                        'url'   => $url
                    ];
                }
            }
        }

        $data = [
            'gender'       => $request->txtGender ?? 'Anh/Chị',
            'name'         => $request->txtCustomerName,
            'phone'        => $request->txtCustomerMobile,
            'company'      => $request->txtCompanyName ?? 'Không cung cấp',
            'masothue'     => $request->txtMasothue ?? 'Không cung cấp',
            'email'        => $request->txtCustomerEmail ?? 'Không cung cấp',
            'note'         => $noteVal,
            
            'hasConfig'    => $hasConfig,
            'config_id'    => $request->config_id,
            'product_name' => $productName,
            'product_url'  => $productUrl,
            'config_price' => $configPrice,
            
            'requested_products' => $requestedProducts,
            'time'         => date('d-m-Y H:i:s')
        ];

        try {
            $loggedCustomer = \App\Model\StoreCustomer::currentFromSession(true);

            // LƯU VÀO DATABASE
            B2bContact::create([
                'customer_id'   => $loggedCustomer ? $loggedCustomer->id : 0,
                'gender'        => $data['gender'],
                'name'          => $data['name'],
                'phone'         => $data['phone'],
                'company'       => $request->txtCompanyName,
                'masothue'      => $request->txtMasothue,
                'email'         => $request->txtCustomerEmail,
                'note'          => $noteVal ?: null,
                'products_json' => json_encode($requestedProducts, JSON_UNESCAPED_UNICODE), 
                'status'        => 'new', 
            ]);

            if ($loggedCustomer) {
                $loggedCustomer->syncMissingProfileFields([
                    'name'         => $data['name'],
                    'phone_number' => $data['phone'],
                    'email'        => $request->txtCustomerEmail,
                    'company'      => $request->txtCompanyName,
                    'masothue'     => $request->txtMasothue,
                    'gender'       => $data['gender'],
                ]);
            }

            try {
                // 1. GỬI MAIL CHO ADMIN (Sales)
                Mail::send('laptop.mails.b2b_contact', $data, function ($message) use ($data) {
                    $message->to('taiembkdn@gmail.com', 'Sales Thanh Hương')
                            ->subject('[B2B] Yêu cầu báo giá từ: ' . $data['name'] . ' - ' . $data['phone']);
                });

                Mail::send('laptop.mails.b2b_contact', $data, function ($message) use ($data) {
                    $message->to('sale.thanhhuong@laptopre.vn', 'Sales Thanh Hương')
                            ->subject('[B2B] Yêu cầu báo giá từ: ' . $data['name'] . ' - ' . $data['phone']);
                });

                // 2. GỬI MAIL XÁC NHẬN CHO KHÁCH HÀNG (Nếu họ có nhập Email)
                if (!empty($request->txtCustomerEmail)) {
                    $customerEmail = $request->txtCustomerEmail;
                    Mail::send('laptop.mails.b2b_contact', $data, function ($message) use ($data, $customerEmail) {
                        // Cùng dùng chung 1 view Mail nhưng đổi tiêu đề cho thân thiện với khách hàng
                        $message->to($customerEmail, $data['name'])
                                ->subject('[Thanh Hương Technology] Xác nhận yêu cầu báo giá của bạn');
                    });
                }
            } catch (\Throwable $mailEx) {
                \Log::warning('B2B mail send warning (contact still saved in DB): ' . $mailEx->getMessage());
            }

            return response()->json([
                'success' => true,
                'message' => $isEn
                    ? 'Quote request submitted successfully! Our B2B specialist will contact you shortly.'
                    : 'Gửi yêu cầu thành công! Chuyên viên sẽ liên hệ với bạn trong ít phút.'
            ]);
        } catch (\Throwable $e) {
            \Log::error("Lỗi gửi B2B: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $isEn ? 'A system error occurred, please try again later!' : 'Có lỗi hệ thống xảy ra, vui lòng thử lại sau!'
            ]);
        }
    }

    public function softwarepage(Request $request)
    {
        // Xử lý khi có dữ liệu POST gửi lên từ Form AJAX
        if ($request->isMethod('post')) {
            $data = [
                'name'           => $request->name,
                'phone'          => $request->phone,
                'email'          => $request->email,
                'customer_group' => $request->customer_group,
                'software_need'  => $request->software_need,
                'note'           => \App\Support\BranchCatalog::appendNote($request, (string) $request->note),
            ];

            try {
                // 1. GỬI MAIL CHO ADMIN (taiembkdn)
                Mail::send('laptop.mails.software_contact', $data, function ($message) use ($data) {
                    $message->to('taiembkdn@gmail.com', 'Sales Thanh Hương')
                            ->subject('[Phần Mềm] Yêu cầu tư vấn từ: ' . $data['name'] . ' - ' . $data['phone']);
                });

                // 2. GỬI MAIL CHO SALE (sale.thanhhuong)
                Mail::send('laptop.mails.software_contact', $data, function ($message) use ($data) {
                    $message->to('sale.thanhhuong@laptopre.vn', 'Sales Thanh Hương')
                            ->subject('[Phần Mềm] Yêu cầu tư vấn từ: ' . $data['name'] . ' - ' . $data['phone']);
                });

                return response()->json(['status' => 'success', 'msg' => 'Gửi yêu cầu tư vấn thành công! Chúng tôi sẽ liên hệ lại sớm nhất.']);
            } catch (\Exception $e) {
                return response()->json(['status' => 'error', 'msg' => 'Có lỗi xảy ra: ' . $e->getMessage()]);
            }
        }

        // Xử lý hiển thị View khi là GET
        return view('laptop.index.softwarepage');
    }

    public function exportBaoGiaExcel(Request $request)
    {
        $info = $request->input('info', []);
        $productsInput = $request->input('products', []);

        // Validate tối thiểu
        if (empty($info['name']) || empty($info['phone'])) {
            return response()->json([
                'success' => false,
                'message' => 'Vui lòng nhập Họ tên và Số điện thoại trước khi tải file báo giá.',
            ], 422);
        }

        // Chuẩn hoá info
        $info = [
            'gender'      => $info['gender']      ?? 'Anh/Chị',
            'name'        => $info['name']        ?? '',
            'phone'       => $info['phone']       ?? '',
            'company'     => $info['company']     ?? '',
            'masothue'    => $info['masothue']    ?? '',
            'email'       => $info['email']       ?? '',
            'note'        => $info['note']        ?? '',
        ];

        // Lấy thông tin chi tiết từ DB cho từng sản phẩm (để có giá lẻ + mã SP)
        $products = [];
        if (is_array($productsInput)) {
            foreach ($productsInput as $item) {
                $id = (int) ($item['id'] ?? 0);
                $qty = max(1, (int) ($item['qty'] ?? 1));
                if ($id <= 0) continue;

                $config = Config::with('color.product')->find($id);
                if (!$config) continue;

                $price = (int) ($config->price_promotion ?: $config->price ?: 0);
                $products[] = [
                    'id'    => $config->id,
                    'name'  => $config->name,
                    'sku'   => $config->masanpham,
                    'qty'   => $qty,
                    'price' => $price,
                ];
            }
        }

        try {
            $exporter = new \App\Services\BaoGiaExporter();
            $fileName = 'BaoGia_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $info['name']) . '_' . date('Ymd_His') . '.xlsx';
            $tmpPath = storage_path('app/tmp_' . $fileName);

            if (!is_dir(dirname($tmpPath))) {
                mkdir(dirname($tmpPath), 0755, true);
            }

            $exporter->export($tmpPath, $info, $products);

            return response()->download($tmpPath, $fileName, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            \Log::error("Lỗi export B2B Excel: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Không thể xuất file Excel. Vui lòng thử lại sau.',
            ], 500);
        }
    }

    public function b2bSearch(Request $request)
    {
        $keyword = trim((string) $request->input('keyword', ''));
        $type = trim((string) $request->input('type', '')); // laptop, may-ban, man-hinh-may-tinh, may-in
        $limit = min(50, max(5, (int) $request->input('limit', 30)));

        $query = DB::table('configs')
            ->join('colors', 'colors.id', '=', 'configs.color_id')
            ->join('products', 'products.id', '=', 'colors.product_id')
            ->select(
                'configs.id as config_id',
                'products.id as product_id',
                'configs.name',
                'configs.masanpham',
                'configs.price_promotion',
                'configs.price',
                'products.picture as product_picture'
            )
            ->where('configs.active', 1)
            ->where('products.active', 1)
            ->where('products.status', 1);

        if ($type !== '') {
            $query->where('products.type', $type);
        }

        if ($keyword !== '' && mb_strlen($keyword) >= 2) {
            $query->where(function ($q) use ($keyword) {
                $q->where('configs.name', 'like', '%' . $keyword . '%')
                  ->orWhere('configs.masanpham', 'like', '%' . $keyword . '%')
                  ->orWhere('products.name', 'like', '%' . $keyword . '%');
            });
        }

        $configs = $query->orderBy('configs.sl_inventory', 'desc')
                         ->orderBy('configs.inventory', 'desc')
                         ->limit($limit)
                         ->get();

        $isEn = $request->input('locale') === 'en' || (function_exists('current_locale') && current_locale() === 'en');
        $contactLabel = $isEn ? 'Contact' : 'Liên hệ';

        $data = $configs->map(function ($row) use ($contactLabel) {
            $image = !empty($row->product_picture) ? '/upload/' . ltrim($row->product_picture, '/') : '';

            return [
                'id'         => (int) $row->config_id,
                'config_id'  => (int) $row->config_id,
                'product_id' => (int) $row->product_id,
                'name'       => $row->name,
                'sku'        => $row->masanpham,
                'image'      => $image,
                'price'      => $row->price_promotion > 0 ? number_format($row->price_promotion, 0, ',', '.') . 'đ' : $contactLabel,
            ];
        });

        return response()->json(['data' => $data]);
    }


    public function search_laptop_paginate(Request $request)
    {
        $perPage = 20;
        $page = (int) $request->get('page', 1);
        
        $keyword = $request->get('name') ?? $request->get('keyword'); 

        // 1. CÁC SUBQUERY TÍNH TOÁN TỒN KHO TỪ BẢNG CONFIGS
        $invSubquery = '(SELECT MAX(configs.inventory) FROM configs JOIN colors ON configs.color_id = colors.id WHERE colors.product_id = products.id AND configs.active = 1) as max_inv';
        $qtySubquery = '(SELECT MAX(configs.sl_inventory) FROM configs JOIN colors ON configs.color_id = colors.id WHERE colors.product_id = products.id AND configs.active = 1) as max_qty';

        // 2. KHỞI TẠO QUERY GỐC (không tải cột HTML description/detail)
        $query = Product::with($this->homeWithRelations())
                        ->select($this->homeProductColumns())
                        ->selectRaw($invSubquery)
                        ->selectRaw($qtySubquery)
                        ->where('products.active', 1)
                        // FIX LỖI: Ép buộc sản phẩm được lấy ra BẮT BUỘC phải có Cấu hình/Màu sắc đang active & giá > 0đ
                        ->whereHas('color', function($qColor) {
                            $qColor->where('active', 1)->whereHas('config', function($qCfg) {
                                $qCfg->where('active', 1)->where('price', '>', 0);
                            });
                        });

        // Ưu tiên Sắp xếp: Tồn kho có sẵn -> Số lượng nhiều -> Trạng thái hiển thị web
        // Đặt ở đây để Đè lên các sắp xếp giá/bán chạy phía sau (Hết hàng luôn bị đẩy xuống cuối)
        $query->orderBy('max_inv', 'desc')
              ->orderBy('max_qty', 'desc')
              ->orderByRaw('products.status = 1 DESC');

        // 3. ĐIỀU KIỆN TÌM KIẾM TỪ KHÓA
        if (!empty($keyword)) {
            $query->where(function ($q) use ($keyword) {
                $q->where('products.name', 'like', '%' . $keyword . '%')
                ->orWhereHas('color.config', function ($q_config) use ($keyword) {
                    $q_config->where('name', 'like', '%' . $keyword . '%')
                             ->orWhere('masanpham', 'like', '%' . $keyword . '%');
                });
            });
        }

        // 4. XỬ LÝ BỘ LỌC ĐỘNG TỪ NGƯỜI DÙNG CLICK CHỌN
        $filters = $request->except(['page', 'name', 'keyword']);
        $hasSort = false; // Biến cờ để check xem có bị lọc đổi thứ tự không

        foreach ($filters as $key => $value) {
            if (empty($value)) continue;

            if ($key == 'sap-xep-theo') {
                $hasSort = true;
                switch ($value) {
                    case 'ban-chay':
                        $query->orderBy('flash_sale', 'desc');
                        break;
                    case 'flash_sale': 
                    case 'giam-gia':
                        $query->orderByRaw('(
                            SELECT IF(configs.price_promotion > 0, configs.price - configs.price_promotion, 0)
                            FROM configs
                            INNER JOIN colors ON colors.id = configs.color_id
                            WHERE colors.product_id = products.id
                            AND configs.active = 1
                            ORDER BY colors.id ASC, configs.id ASC
                            LIMIT 1
                        ) DESC');
                        break;
                    case 'moi':
                        $query->orderBy('products.created_at', 'desc');
                        break;
                    case 'noi-bat':
                        $query->orderBy('products.condition', 'desc');
                        break;
                }
            }
            elseif ($key == 'sap-xep-gia') {
                $hasSort = true;
                $direction = ($value == 'gia-thap') ? 'ASC' : 'DESC';
                $query->orderByRaw('COALESCE((
                    SELECT IF(configs.price_promotion > 0, configs.price_promotion, configs.price)
                    FROM configs
                    INNER JOIN colors ON colors.id = configs.color_id
                    WHERE colors.product_id = products.id
                    AND configs.active = 1
                    ORDER BY colors.id ASC, configs.id ASC
                    LIMIT 1
                ), 9999999999) ' . $direction);
            }
            elseif ($key == 'flash-sale') {
                $query->where('products.flash_sale', $value);
            }
            else {
                $query->whereHas('parameter', function ($q) use ($key, $value) {
                    $q->where('slug_name', $key)
                    ->where('slug_value', $value);
                });
            }
        }

        if (!$hasSort) {
            $query->orderBy('products.condition', 'desc');
        }

        $query->orderBy('products.id', 'desc');

        // 5. Đếm an toàn & Phân trang
        $countQuery = clone $query;
        $countQuery->orders = null;
        $countQuery->getQuery()->columns = ['products.id'];
        $totalProducts = $countQuery->count();

        $products = $query->skip(($page - 1) * $perPage)
                        ->take($perPage)
                        ->get();

        // 6. GẮN DỮ LIỆU ĐỘNG CHỐNG LỖI HIỂN THỊ (POLYFILL) & RENDER THẺ ĐẦY ĐỦ
        $html = '';
        foreach ($products as $product) {
            $mainColor = $product->color->where('active', 1)->first() ?? $product->color->first();
            $mainConfig = $mainColor ? ($mainColor->config->where('active', 1)->first() ?? $mainColor->config->first()) : null;
            if (!$mainConfig) {
                continue;
            }

            $price = $mainConfig->price ?? 0;
            // Nếu không có giá KM (null hoặc 0), tự động đẩy giá gốc lên làm giá bán
            $price_promotion = !empty($mainConfig->price_promotion) ? $mainConfig->price_promotion : $price;

            $product->calc_price = $price;
            $product->calc_price_promotion = $price_promotion;
            $product->calc_price_hssv = $mainConfig->price_hssv ?? 0;
            $product->color_id = $mainColor->id ?? null;
            $product->code = $mainColor->code ?? null;

            $html .= view('layout.product-card', [
                'product'      => $product,
                'cardColor'    => $mainColor,
                'activeConfig' => $mainConfig,
                'cardImage'    => $product->resize_picture ?: $product->picture,
                'giftImage'    => $mainConfig->gift_image ?? null,
                'showInStock'  => true,
            ])->render();
        }

        $loadedCount = ($page - 1) * $perPage + $products->count();
        $remaining = $totalProducts - $loadedCount;

        return response()->json([
            'html'      => $html,
            'remaining' => max(0, $remaining),
            'next_page' => $page + 1,
            'total'     => $totalProducts
        ]);
    }
    
    public function sale1(){
        $withRelations = ['color.config', 'gift', 'promotion', 'parameter'];
        $sale_products = Product::with($withRelations)
            ->whereHas('parameter', function ($q) {
                $q->where('slug_value', 'like', 'laptop-moi');
            })
            ->where('type', 'laptop')->where('active', 1)->where('status', 1)
            ->orderByRaw('status = 0, status')
            ->orderBy('id', 'asc')
            ->limit(100)->get();
        $new_products = Product::with($withRelations)
            ->whereHas('parameter', function ($q) {
                $q->where('slug_value', 'like', 'laptop-moi');
            })->where('type', 'laptop')->where('active', 1)->where('status', 1)
            ->orderByRaw('status = 0, status')
            ->orderBy('id', 'asc')
            ->limit(200)->get();
        $pc_products = Product::with($withRelations)
            ->where('type', 'may-ban')->where('active', 1)->where('status', 1)
            ->orderByRaw('status = 0, status')
            ->orderBy('id', 'asc')
            ->limit(50)->get();
        $device_products = Product::with($withRelations)
            ->where('type', 'thiet-bi-van-phong')->where('active', 1)->where('status', 1)
            ->orderByRaw('status = 0, status')
            ->orderBy('id', 'asc')
            ->limit(50)->get();
        $old_products = Product::with($withRelations)
            ->whereHas('parameter', function ($q) {
                $q->where('slug_value', 'like', 'laptop-cu-re-hon-toi-70');
            })
            ->where('type', 'laptop')->where('active', 1)->where('status', 1)
            ->orderByRaw('status = 0, status')
            ->orderBy('id', 'asc')
            ->limit(100)->get();
        $accessory_products = Product::with($withRelations)
            ->where('type', 'phu-kien')->where('active', 1)->where('status', 1)
            ->orderByRaw('status = 0, status')
            ->orderBy('id', 'asc')
            ->limit(50)->get();
        $brand_laptop = Category::where('parent_id', 7)->whereNotIn('slug', ['lg', 'samsung'])->orderBy('ordinarily', 'asc')->orderBy('id', 'asc')->get();
        return view('laptop.index.sale1', compact('sale_products', 'new_products', 'pc_products', 'device_products', 'accessory_products', 'brand_laptop', 'old_products'));
    }

    public function showUploadForm()
    {
        return view('laptop.index.upload'); // Trỏ tới file blade chứa form
    }

    public function processUpdate(Request $request)
    {
        // Validate file
        $request->validate([
            'excel_file' => 'required|mimes:xlsx,xls'
        ]);

        try {
            $file = $request->file('excel_file');
            $spreadsheet = IOFactory::load($file->getPathname());
            
            // Danh sách các sheet cần đọc
            $targetSheets = ['Desktop', 'AIO'];

            // Dùng Transaction: Thành công update hết, lỗi thì Rollback
            $updatedItems = DB::transaction(function () use ($spreadsheet, $targetSheets) {
                $items = [];
                
                // Lặp qua từng sheet đã chỉ định
                foreach ($targetSheets as $sheetName) {
                    $worksheet = $spreadsheet->getSheetByName($sheetName);
                    
                    // Nếu file Excel không có sheet này thì bỏ qua
                    if (!$worksheet) continue;

                    $rows = $worksheet->toArray();

                    foreach ($rows as $index => $row) {
                        // Bỏ qua dòng tiêu đề đầu tiên
                        if ($index == 0) continue; 

                        // Xác định các cột: Cột C = 2, Cột H = 7, Cột K = 10
                        $maSanPham  = isset($row[2]) ? trim($row[2]) : null;
                        $rawPrice   = isset($row[7]) ? trim($row[7]) : null;
                        $rawPromo   = isset($row[10]) ? trim($row[10]) : null;

                        // Nếu không có mã sản phẩm thì bỏ qua dòng đó
                        if (empty($maSanPham)) continue;

                        // LÀM SẠCH GIÁ: Loại bỏ các ký tự không phải là số (dấu chấm, phẩy, chữ đ...)
                        $price      = $rawPrice != '' ? preg_replace('/[^0-9]/', '', $rawPrice) : null;
                        $pricePromo = $rawPromo != '' ? preg_replace('/[^0-9]/', '', $rawPromo) : null;

                        // Ép kiểu về int
                        $price      = $price ? (int)$price : 0;
                        $pricePromo = $pricePromo ? (int)$pricePromo : 0;

                        // Kiểm tra sản phẩm có trong DB
                        $config = DB::table('configs')->where('masanpham', $maSanPham)->first();
                        
                        if ($config) {
                            // Cập nhật DB
                            DB::table('configs')
                                ->where('masanpham', $maSanPham)
                                ->update([
                                    'price'           => $price,
                                    'price_promotion' => $pricePromo,
                                    // 'updated_at'   => now(),
                                ]);

                            // Lưu vào mảng để hiển thị ra View
                            $items[] = [
                                'sheet_name'          => $sheetName, // Thêm để biết SP đến từ Sheet nào
                                'masanpham'           => $maSanPham,
                                'name'                => $config->name,
                                'old_price'           => $config->price,
                                'new_price'           => $price,
                                'old_price_promotion' => $config->price_promotion,
                                'new_price_promotion' => $pricePromo,
                            ];
                        }
                    }
                }
                
                return $items; 
            });

            return view('laptop.index.upload_result', compact('updatedItems'));

        } catch (\Exception $e) {
            return back()->with('error', 'Có lỗi xảy ra, toàn bộ dữ liệu đã được Rollback. Chi tiết: ' . $e->getMessage());
        }
    }

    public function log(Request $request)
    {
        $type = $request->input('type'); 
        $isFirstClick = $request->input('is_first_click') == 1; // True hoặc False
        
        $today = now()->toDateString(); 

        // Kiểm tra xem hôm nay đã có dòng dữ liệu nào chưa
        $tracking = DB::table('trackings')->where('tracking_date', $today)->first();

        if (!$tracking) {
            DB::table('trackings')->insert([
                'tracking_date' => $today,
                'visitors_count' => 0,
                'clicked_visitors_count' => 0,
                'total_clicks' => 0,
                'fb_clicks' => 0,
                'chat_clicks' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Update nếu là khách mới truy cập
        if ($type === 'visit') {
            DB::table('trackings')->where('tracking_date', $today)->increment('visitors_count');
        } 
        // Update nếu là Click
        else {
            // Tăng TỔNG SỐ LƯỢT CLICK (Luôn luôn tăng)
            DB::table('trackings')->where('tracking_date', $today)->increment('total_clicks');

            // Phân loại nút nào được bấm
            if ($type === 'fb_clicks') {
                DB::table('trackings')->where('tracking_date', $today)->increment('fb_clicks');
            } elseif ($type === 'chat_clicks') {
                DB::table('trackings')->where('tracking_date', $today)->increment('chat_clicks');
            }

            // Tăng SỐ NGƯỜI CLICK (Chỉ tăng nếu JS báo đây là cú click ĐẦU TIÊN của ông khách này)
            if ($isFirstClick) {
                DB::table('trackings')->where('tracking_date', $today)->increment('clicked_visitors_count');
            }
        }

        return response()->json(['success' => true]);
    }

    public function saveUrls(Request $request)
    {
        $links = $request->input('urls', []);
        
        if (empty($links)) {
            return response()->json(['status' => 'error', 'message' => 'Không có link nào được gửi lên'], 400);
        }

        $countInsert = 0;

        foreach ($links as $link) {
            // Dùng firstOrCreate để bỏ qua nếu link đã tồn tại
            $urlRecord = Url::firstOrCreate(
                ['link' => $link],
                [
                    'type' => 'phan-mem',
                    'active' => 0
                ]
            );

            // Nếu đây là bản ghi mới được tạo (không phải lấy từ DB ra)
            if ($urlRecord->wasRecentlyCreated) {
                $countInsert++;
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => "Đã nhận " . count($links) . " links. Lưu mới thành công: $countInsert links."
        ]);
    }

    /**
     * Danh sách đại lý dùng chung cho crawlCompare & crawlDetail
     */
    private function getCrawlDealerDomains()
    {
        return [
            'mega.com.vn'       => 'Mega',
            'thegioididong.com' => 'TGDD',
            'fptshop.com.vn'    => 'FPT Shop',
            'anphatpc.com.vn'   => 'An Phát',
            'phucanh.vn'        => 'Phúc Anh',
            'laptopworld.vn'    => 'LaptopWorld',
            'ankhang.vn'        => 'An Khang',
            'laptop88.vn'       => 'Laptop88',
            'ttcenter.com.vn'   => 'T&T Center',
            'laptop365.vn'      => 'Laptop365',
            'thinkpro.vn'       => 'ThinkPro',
            'gearvn.com'        => 'GearVN',
            'hacom.vn'          => 'HACOM',
            'phanquang.com.vn'  => 'Phan Quang',
        ];
    }

    /**
     * Bảng màu biểu đồ cho từng đại lý
     */
    private function getCrawlDealerColors()
    {
        return [
            'mega.com.vn'       => '#8b5cf6',
            'thegioididong.com' => '#eab308',
            'fptshop.com.vn'    => '#ef4444',
            'anphatpc.com.vn'   => '#2563eb',
            'phucanh.vn'        => '#10b981',
            'laptopworld.vn'    => '#f97316',
            'ankhang.vn'        => '#06b6d4',
            'laptop88.vn'       => '#ec4899',
            'ttcenter.com.vn'   => '#14b8a6',
            'laptop365.vn'      => '#6366f1',
            'thinkpro.vn'       => '#0ea5e9',
            'gearvn.com'        => '#dc2626',
            'hacom.vn'          => '#b91c1c',
            'phanquang.com.vn'  => '#84cc16',
        ];
    }

    /**
     * Chuẩn hóa HTML hiển thị tình trạng tồn kho + chi nhánh còn hàng từ cột `note`
     */
    private function renderCrawlStockNoteHtml($note, $isUnder10m = false, $expandBranches = false)
    {
        $raw = trim((string) $note);
        if ($raw === '') {
            return '';
        }

        $lower = mb_strtolower($raw, 'UTF-8');
        $isOut = (strpos($lower, 'hết hàng') !== false || strpos($lower, 'ngừng kinh doanh') !== false || strpos($lower, 'đăng ký tư vấn') !== false || strpos($lower, 'chặn bot') !== false || $lower === 'liên hệ');
        $isIn = !$isOut && (strpos($lower, 'còn hàng') !== false || strpos($lower, 'sẵn hàng') !== false || strpos($lower, 'có hàng') !== false);

        $branches = [];
        if (preg_match('/Chi nhánh\s*:\s*(.+)$/iu', $raw, $m)) {
            $branches = array_values(array_filter(array_map('trim', preg_split('/\s*[;|]\s*/', $m[1]))));
        } elseif (preg_match('/Sẵn hàng tại\s*:\s*(.+)$/iu', $raw, $m)) {
            $branches = array_values(array_filter(array_map('trim', explode(',', $m[1]))));
        }

        if ($isIn) {
            $badgeStyle = $isUnder10m
                ? 'background: rgba(255,255,255,0.2); color: #fff;'
                : 'background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0;';
            $badgeLabel = '<i class="fa-solid fa-circle-check me-1"></i>Còn hàng';
        } elseif ($isOut) {
            $badgeStyle = $isUnder10m
                ? 'background: rgba(0,0,0,0.25); color: #ffe4e6;'
                : 'background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca;';
            $badgeLabel = '<i class="fa-solid fa-circle-xmark me-1"></i>' . htmlspecialchars(mb_substr(explode('|', $raw)[0], 0, 32), ENT_QUOTES);
        } else {
            $badgeStyle = $isUnder10m
                ? 'background: rgba(255,255,255,0.18); color: #fff;'
                : 'background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;';
            $badgeLabel = htmlspecialchars(mb_substr($raw, 0, 42), ENT_QUOTES);
        }

        $html = '<div class="mt-1">';
        $html .= '<span class="stock-status-badge" style="font-size: 11px; font-weight: 600; padding: 2px 7px; border-radius: 999px; display: inline-flex; align-items: center; ' . $badgeStyle . '">' . $badgeLabel . '</span>';

        if (!empty($branches)) {
            $branchCount = count($branches);
            $fullListTitle = htmlspecialchars(implode("\n• ", $branches), ENT_QUOTES);
            if ($expandBranches) {
                $html .= '<div class="mt-2 text-start branch-list-box" style="font-size: 11.5px; background: ' . ($isUnder10m ? 'rgba(255,255,255,0.12)' : '#f0fdf4') . '; border: 1px solid ' . ($isUnder10m ? 'rgba(255,255,255,0.25)' : '#bbf7d0') . '; border-radius: 6px; padding: 6px 8px;">';
                $html .= '<div style="font-weight: 700; color: ' . ($isUnder10m ? '#fff' : '#166534') . '; margin-bottom: 3px;"><i class="fa-solid fa-location-dot me-1"></i>Chi nhánh còn hàng (' . $branchCount . '):</div>';
                foreach ($branches as $b) {
                    $html .= '<div style="color: ' . ($isUnder10m ? '#f8fafc' : '#334155') . '; line-height: 1.45;">• ' . htmlspecialchars($b, ENT_QUOTES) . '</div>';
                }
                $html .= '</div>';
            } else {
                $preview = array_slice($branches, 0, 2);
                $moreCount = $branchCount - count($preview);
                $textColor = $isUnder10m ? '#f8fafc' : '#166534';
                $boxBg = $isUnder10m ? 'rgba(255,255,255,0.12)' : '#f0fdf4';
                $boxBd = $isUnder10m ? 'rgba(255,255,255,0.25)' : '#bbf7d0';

                $html .= '<div class="mt-1 text-start branch-compact-box" title="Chi nhánh còn hàng:&#10;• ' . $fullListTitle . '" style="font-size: 10.5px; line-height: 1.35; background: ' . $boxBg . '; border: 1px solid ' . $boxBd . '; color: ' . $textColor . '; border-radius: 6px; padding: 4px 6px;">';
                foreach ($preview as $b) {
                    $html .= '<div class="text-truncate" style="max-width: 155px;"><i class="fa-solid fa-location-dot me-1" style="font-size: 9.5px;"></i>' . htmlspecialchars($b, ENT_QUOTES) . '</div>';
                }
                if ($moreCount > 0) {
                    $extraHtml = '';
                    foreach (array_slice($branches, 2) as $eb) {
                        $extraHtml .= '<div class="text-truncate" style="max-width: 155px;"><i class="fa-solid fa-location-dot me-1" style="font-size: 9.5px;"></i>' . htmlspecialchars($eb, ENT_QUOTES) . '</div>';
                    }
                    $html .= '<div class="branch-extra-list" style="display:none;">' . $extraHtml . '</div>';
                    $html .= '<button type="button" class="btn-branch-toggle mt-1" data-more="' . $moreCount . '" style="border:0; background:transparent; padding:0; font-size:10.5px; font-weight:700; color:' . ($isUnder10m ? '#fef08a' : '#15803d') . '; cursor:pointer;">+' . $moreCount . ' chi nhánh khác</button>';
                }
                $html .= '</div>';
            }
        }

        $html .= '</div>';
        return $html;
    }

    /**
     * Phân tích trạng thái tồn kho & danh sách chi nhánh từ cột note
     */
    private function parseCrawlNoteMeta($note)
    {
        $raw = trim((string) $note);
        if ($raw === '') {
            return ['status' => 'unknown', 'in_stock' => false, 'out_of_stock' => false, 'branches' => [], 'raw' => ''];
        }
        $lower = mb_strtolower($raw, 'UTF-8');
        $isOut = (strpos($lower, 'hết hàng') !== false || strpos($lower, 'ngừng kinh doanh') !== false || strpos($lower, 'đăng ký tư vấn') !== false || strpos($lower, 'chặn bot') !== false || $lower === 'liên hệ');
        $isIn = !$isOut && (strpos($lower, 'còn hàng') !== false || strpos($lower, 'sẵn hàng') !== false || strpos($lower, 'có hàng') !== false);

        $branches = [];
        if (preg_match('/Chi nhánh\s*:\s*(.+)$/iu', $raw, $m)) {
            $branches = array_values(array_filter(array_map('trim', preg_split('/\s*[;|]\s*/', $m[1]))));
        } elseif (preg_match('/Sẵn hàng tại\s*:\s*(.+)$/iu', $raw, $m)) {
            $branches = array_values(array_filter(array_map('trim', explode(',', $m[1]))));
        }

        return [
            'status'       => $isIn ? 'in_stock' : ($isOut ? 'out_of_stock' : 'unknown'),
            'in_stock'     => $isIn,
            'out_of_stock' => $isOut,
            'branches'     => $branches,
            'raw'          => $raw,
        ];
    }

    /**
     * Thống kê sức khỏe 14 đại lý từ bảng crawl_products (phục vụ panel Sức khỏe đại lý)
     */
    private function getCrawlDealerHealth(array $domains)
    {
        $rows = DB::table('crawl_products')
            ->select(
                'domain',
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(CASE WHEN price > 0 THEN 1 ELSE 0 END) as has_price'),
                DB::raw("SUM(CASE WHEN LOWER(COALESCE(note, '')) LIKE '%còn hàng%' OR LOWER(COALESCE(note, '')) LIKE '%sẵn hàng%' OR LOWER(COALESCE(note, '')) LIKE '%có hàng%' THEN 1 ELSE 0 END) as in_stock"),
                DB::raw("SUM(CASE WHEN COALESCE(note, '') LIKE '%Chi nhánh:%' OR COALESCE(note, '') LIKE '%Sẵn hàng tại:%' THEN 1 ELSE 0 END) as has_branches"),
                DB::raw('MAX(updated_at) as last_updated')
            )
            ->groupBy('domain')
            ->get()
            ->keyBy('domain');

        $health = [];
        foreach ($domains as $domainKey => $label) {
            $r = $rows->get($domainKey);
            $health[$domainKey] = [
                'domain'       => $domainKey,
                'label'        => $label,
                'total'        => $r ? (int) $r->total : 0,
                'has_price'    => $r ? (int) $r->has_price : 0,
                'in_stock'     => $r ? (int) $r->in_stock : 0,
                'has_branches' => $r ? (int) $r->has_branches : 0,
                'last_updated' => $r && !empty($r->last_updated) ? $r->last_updated : null,
            ];
        }
        return $health;
    }

    /**
     * Render các dòng <tr> bảng so sánh giá (dùng chung cho cả lần load đầu và AJAX)
     */
    private function renderCrawlCompareRowsHtml(array $grouped, array $domains)
    {
        $html = '';
        foreach ($grouped as $msp => $data) {
            $thPrice = (int) ($data['thanhhuong']['price'] ?? 0);
            $thUrl   = $data['thanhhuong']['url'] ?? '#';

            $allValidPrices = [];
            if ($thPrice > 0) {
                $allValidPrices[] = $thPrice;
            }

            $bestInStock = null;
            $bestAny = null;
            $inStockDealerCount = 0;
            $totalDealerCount = 0;
            $rowRegions = [];

            foreach ($domains as $domainKey => $domainName) {
                if (empty($data[$domainKey])) {
                    continue;
                }
                $totalDealerCount++;
                $domainHasInStock = false;

                foreach ($data[$domainKey] as $item) {
                    $meta = $this->parseCrawlNoteMeta($item->note ?? '');
                    if ($meta['in_stock']) {
                        $domainHasInStock = true;
                    }
                    $noteLower = mb_strtolower((string) ($item->note ?? ''), 'UTF-8');
                    if (strpos($noteLower, 'đà nẵng') !== false || strpos($noteLower, 'hàm nghi') !== false || strpos($noteLower, 'núi thành') !== false) {
                        $rowRegions['dn'] = true;
                    }
                    if (strpos($noteLower, 'hà nội') !== false || strpos($noteLower, ' hn') !== false || strpos($noteLower, '(hn)') !== false || strpos($noteLower, 'miền bắc') !== false || strpos($noteLower, 'thái hà') !== false || strpos($noteLower, 'xã đàn') !== false || strpos($noteLower, 'hồ tùng mậu') !== false) {
                        $rowRegions['hn'] = true;
                    }
                    if (strpos($noteLower, 'hcm') !== false || strpos($noteLower, 'hồ chí minh') !== false || strpos($noteLower, 'miền nam') !== false || strpos($noteLower, 'gia định') !== false) {
                        $rowRegions['hcm'] = true;
                    }

                    $p = (int) ($item->price ?? 0);
                    if ($p >= 10000000) {
                        $allValidPrices[] = $p;
                        if ($bestAny === null || $p < $bestAny['price']) {
                            $bestAny = [
                                'price'    => $p,
                                'domain'   => $domainName,
                                'link'     => $item->link,
                                'in_stock' => $meta['in_stock'],
                                'branches' => $meta['branches'],
                            ];
                        }
                        if ($meta['in_stock'] && ($bestInStock === null || $p < $bestInStock['price'])) {
                            $bestInStock = [
                                'price'    => $p,
                                'domain'   => $domainName,
                                'link'     => $item->link,
                                'in_stock' => true,
                                'branches' => $meta['branches'],
                            ];
                        }
                    }
                }

                if ($domainHasInStock) {
                    $inStockDealerCount++;
                }
            }

            $minPrice = !empty($allValidPrices) ? min($allValidPrices) : 0;
            $maxPrice = !empty($allValidPrices) ? max($allValidPrices) : 0;

            $refBest = $bestInStock ?: $bestAny;
            $isLosingInStock = ($thPrice > 0 && $bestInStock !== null && $bestInStock['price'] < $thPrice);
            $isLosingAny = ($thPrice > 0 && $bestAny !== null && $bestAny['price'] < $thPrice);
            $isWinningInStock = ($thPrice > 0 && $bestInStock !== null && $thPrice <= $bestInStock['price']);
            $isWinningAny = ($thPrice > 0 && $bestAny !== null && $thPrice <= $bestAny['price']);

            $detailUrl = route('admin.crawl.detail', ['msp' => $msp]);
            $regionsAttr = implode(',', array_keys($rowRegions));

            $html .= '<tr data-msp="' . htmlspecialchars($msp, ENT_QUOTES) . '"'
                . ' data-th-inv="' . ((int) ($data['sl_inventory'] ?? 0)) . '"'
                . ' data-losing-instock="' . ($isLosingInStock ? '1' : '0') . '"'
                . ' data-losing-any="' . ($isLosingAny ? '1' : '0') . '"'
                . ' data-winning-instock="' . ($isWinningInStock ? '1' : '0') . '"'
                . ' data-winning-any="' . ($isWinningAny ? '1' : '0') . '"'
                . ' data-instock-dealers="' . $inStockDealerCount . '"'
                . ' data-regions="' . $regionsAttr . '">';

            // Cột 1 (Sticky): Mã SP + Tồn kho TH + Tên cấu hình + Nút Biểu đồ
            $html .= '<td class="sticky-col col-product">';
            $html .= '<div class="d-flex justify-content-between align-items-center gap-2 mb-1">';
            $html .= '<span class="badge bg-primary msp-code px-2 py-1" title="Bấm để sao chép mã SP" style="cursor:pointer; font-size: 12.5px;">' . htmlspecialchars($msp, ENT_QUOTES) . '</span>';
            if (!empty($data['sl_inventory']) && $data['sl_inventory'] > 0) {
                $html .= '<span class="badge rounded-pill" style="background:#dcfce7; color:#15803d; border:1px solid #bbf7d0; font-weight:700;">Kho TH: ' . (int) $data['sl_inventory'] . '</span>';
            } else {
                $html .= '<span class="badge rounded-pill" style="background:#f1f5f9; color:#64748b; border:1px solid #e2e8f0; font-weight:600;">Kho TH: 0</span>';
            }
            $html .= '</div>';
            $html .= '<div class="prod-title-clamp" title="' . htmlspecialchars($data['name'], ENT_QUOTES) . '">' . htmlspecialchars(\Illuminate\Support\Str::limit($data['name'], 85), ENT_QUOTES) . '</div>';
            $html .= '<div class="d-flex align-items-center justify-content-between mt-2">';
            $html .= '<a href="' . $detailUrl . '" target="_blank" class="btn-chart-detail"><i class="fa-solid fa-chart-line"></i> Biểu đồ & chi nhánh</a>';
            $html .= '<span class="text-muted" style="font-size:11px; font-weight:600;">' . $inStockDealerCount . '/' . $totalDealerCount . ' nhà còn</span>';
            $html .= '</div>';
            $html .= '</td>';

            // Cột 2 (Sticky): Giá Thanh Hương (giá thực tế sau khi trừ mã giảm giá & không lấy quà theo chuẩn good_price)
            $thBasePrice = (int) ($data['thanhhuong']['base_price'] ?? $thPrice);
            $thDiscount  = (int) ($data['thanhhuong']['discount'] ?? 0);
            $html .= '<td class="sticky-col-2 text-center align-middle col-th">';
            if ($thPrice > 0) {
                $thColor = 'text-dark fw-bold';
                if ($isWinningInStock || ($bestInStock === null && $isWinningAny)) {
                    $thColor = 'text-success fw-bold';
                } elseif ($isLosingInStock) {
                    $thColor = 'text-danger fw-bold';
                }
                $html .= '<a href="' . htmlspecialchars($thUrl, ENT_QUOTES) . '" target="_blank" class="price-tag th-main-price ' . $thColor . '" title="Giá Thanh Hương sau mã giảm giá">' . number_format($thPrice, 0, ',', '.') . 'đ</a>';
                if ($thDiscount > 0 && $thBasePrice > $thPrice) {
                    $html .= '<div class="text-muted mono-num" style="font-size:10.5px; margin-top:1px;" title="Giá gốc chưa trừ mã: ' . number_format($thBasePrice, 0, ',', '.') . 'đ | Giảm mã/quà: -' . number_format($thDiscount, 0, ',', '.') . 'đ"><s>' . number_format($thBasePrice, 0, ',', '.') . 'đ</s> <span class="text-primary fw-semibold">(-' . $this->formatShortVnd($thDiscount) . ')</span></div>';
                }
                if ($isLosingInStock) {
                    $gap = $thPrice - $bestInStock['price'];
                    $html .= '<div class="th-status-chip is-alert"><i class="fa-solid fa-arrow-trend-down me-1"></i>Cao hơn ' . $this->formatShortVnd($gap) . '</div>';
                } elseif ($isWinningInStock) {
                    $html .= '<div class="th-status-chip is-best"><i class="fa-solid fa-crown me-1"></i>Tốt nhất còn hàng</div>';
                } elseif ($bestInStock === null && $totalDealerCount > 0) {
                    $html .= '<div class="th-status-chip is-neutral">Đối thủ đang hết hàng</div>';
                }
            } else {
                $html .= '<span class="text-muted">-</span>';
            }
            $html .= '</td>';

            // Cột 3 (Sticky): Tốt nhất thị trường (Chỉ tính đại lý còn hàng, fallback nếu tất cả hết)
            $html .= '<td class="sticky-col-3 text-center align-middle col-market-best">';
            if ($refBest !== null) {
                $isRefIn = !empty($refBest['in_stock']);
                $delta = $thPrice > 0 ? ($refBest['price'] - $thPrice) : 0;
                $html .= '<div class="mb-dealer-name">' . htmlspecialchars($refBest['domain'], ENT_QUOTES) . '</div>';
                $html .= '<a href="' . htmlspecialchars($refBest['link'], ENT_QUOTES) . '" target="_blank" class="price-tag ' . ($isRefIn ? ($delta < 0 ? 'text-danger' : 'text-success') : 'text-secondary') . '">' . number_format($refBest['price'], 0, ',', '.') . 'đ</a>';
                if ($thPrice > 0) {
                    if ($delta < 0) {
                        $html .= '<div class="diff-pill ' . ($isRefIn ? 'diff-cheaper' : 'diff-outstock') . '"><i class="fa-solid fa-arrow-down"></i> -' . $this->formatShortVnd(abs($delta)) . '</div>';
                    } elseif ($delta > 0) {
                        $html .= '<div class="diff-pill diff-expensive"><i class="fa-solid fa-arrow-up"></i> +' . $this->formatShortVnd($delta) . '</div>';
                    } else {
                        $html .= '<div class="diff-pill diff-equal">= Giá TH</div>';
                    }
                }
                if ($isRefIn) {
                    $bCnt = count($refBest['branches']);
                    $html .= '<div class="mt-1"><span class="mini-stock-ok"><i class="fa-solid fa-circle-check me-1"></i>' . ($bCnt > 0 ? ('Còn tại ' . $bCnt . ' CN') : 'Còn hàng') . '</span></div>';
                } else {
                    $html .= '<div class="mt-1"><span class="mini-stock-out"><i class="fa-solid fa-circle-xmark me-1"></i>Tất cả hết hàng</span></div>';
                }
            } else {
                $html .= '<span class="text-muted small">Chưa có giá</span>';
            }
            $html .= '</td>';

            // Các cột đại lý chi tiết (có data-domain để ẩn/hiện cột tức thì)
            foreach ($domains as $domainKey => $domainName) {
                if (!empty($data[$domainKey])) {
                    $html .= '<td class="text-center align-top dealer-col" data-domain="' . htmlspecialchars($domainKey, ENT_QUOTES) . '">';
                    foreach ($data[$domainKey] as $index => $item) {
                        $meta = $this->parseCrawlNoteMeta($item->note ?? '');
                        $borderBottom = ($index < count($data[$domainKey]) - 1) ? 'border-bottom: 1px dashed #cbd5e1; padding-bottom: 8px; margin-bottom: 8px;' : '';
                        $isUnder10m = ($item->price > 0 && $item->price < 10000000);
                        $cellClass = 'dealer-item-box' . ($meta['out_of_stock'] ? ' is-out-of-stock' : ($meta['in_stock'] ? ' is-in-stock' : ''));
                        $wrapperStyle = $borderBottom;
                        if ($isUnder10m) {
                            $wrapperStyle .= ' background-color: #dc3545; color: #fff; padding: 8px; border-radius: 8px;';
                        }

                        $html .= '<div class="' . $cellClass . '" style="' . $wrapperStyle . '">';

                        if ($item->price > 0) {
                            $p = (int) $item->price;
                            $colorClass = 'text-dark fw-semibold';
                            if ($minPrice > 0 && $maxPrice > 0 && $minPrice != $maxPrice) {
                                if ($p == $minPrice && !$meta['out_of_stock']) {
                                    $colorClass = 'text-success fw-bold';
                                } elseif ($p == $maxPrice) {
                                    $colorClass = 'text-danger fw-bold';
                                }
                            }
                            if ($isUnder10m) {
                                $colorClass = 'text-white fw-bold';
                            }

                            $html .= '<a href="' . htmlspecialchars($item->link, ENT_QUOTES) . '" target="_blank" class="price-tag ' . $colorClass . ' d-block" title="' . htmlspecialchars($item->name, ENT_QUOTES) . '">' . number_format($p, 0, ',', '.') . 'đ</a>';

                            if ($thPrice > 0 && $p >= 10000000) {
                                $diff = $p - $thPrice;
                                $fmt = $this->formatShortVnd(abs($diff));
                                if ($diff < 0) {
                                    $pillCls = $meta['out_of_stock'] ? 'diff-outstock' : 'diff-cheaper';
                                    $html .= '<div class="diff-pill ' . $pillCls . '" title="' . ($meta['out_of_stock'] ? 'Rẻ hơn nhưng đang hết hàng' : 'Rẻ hơn Thanh Hương ' . number_format(abs($diff), 0, ',', '.') . 'đ') . '"><i class="fa-solid fa-arrow-down"></i> -' . $fmt . '</div>';
                                } elseif ($diff > 0) {
                                    $html .= '<div class="diff-pill diff-expensive" title="Cao hơn Thanh Hương ' . number_format($diff, 0, ',', '.') . 'đ"><i class="fa-solid fa-arrow-up"></i> +' . $fmt . '</div>';
                                } else {
                                    $html .= '<div class="diff-pill diff-equal">= Giá TH</div>';
                                }
                            }
                        } else {
                            $html .= '<a href="' . htmlspecialchars($item->link, ENT_QUOTES) . '" target="_blank" class="price-tag ' . ($isUnder10m ? 'text-white' : 'text-secondary') . ' d-block" title="' . htmlspecialchars($item->name, ENT_QUOTES) . '">Liên hệ</a>';
                        }

                        if (!empty($item->note)) {
                            $html .= $this->renderCrawlStockNoteHtml($item->note, $isUnder10m, false);
                        }

                        if (!empty($item->old_price)) {
                            $history = is_string($item->old_price) ? json_decode($item->old_price, true) : $item->old_price;
                            if (is_array($history) && count($history) > 0) {
                                if (!(count($history) == 1 && (int) ($history[0]['price'] ?? 0) === (int) $item->price)) {
                                    $html .= '<div class="mt-2 pt-1 text-start history-raw-box" style="border-top: 1px dashed rgba(0,0,0,0.08);">';
                                    $html .= '<div style="font-size: 10.5px; color: ' . ($isUnder10m ? '#fff' : '#64748b') . '; font-weight: 700; margin-bottom: 2px;">Lịch sử giá:</div>';
                                    foreach (array_reverse($history) as $h) {
                                        if (empty($h['date']) || !isset($h['price'])) {
                                            continue;
                                        }
                                        $hDate = date('d/m/y', strtotime($h['date']));
                                        $hPrice = number_format((int) $h['price'], 0, ',', '.') . 'đ';
                                        $textColor = $isUnder10m ? 'rgba(255,255,255,0.85)' : '#64748b';
                                        $html .= '<div style="font-size: 11px; color: ' . $textColor . '; line-height: 1.4;"><i class="fa-solid fa-clock-rotate-left" style="font-size: 9px; margin-right: 3px;"></i>' . $hDate . ': <del>' . $hPrice . '</del></div>';
                                    }
                                    $html .= '</div>';
                                }
                            }
                        }

                        if (!empty($item->updated_at)) {
                            $html .= '<div class="crawl-updated-at">' . date('d/m H:i', strtotime($item->updated_at)) . '</div>';
                        }

                        $html .= '</div>';
                    }
                    $html .= '</td>';
                } else {
                    $html .= '<td class="text-muted text-center align-middle dealer-col is-empty-cell" data-domain="' . htmlspecialchars($domainKey, ENT_QUOTES) . '">-</td>';
                }
            }

            $html .= '</tr>';
        }

        if ($html === '') {
            $colspan = count($domains) + 3;
            $html = '<tr><td colspan="' . $colspan . '" class="text-center text-muted py-5"><i class="fa-solid fa-folder-open fs-1 mb-3 d-block opacity-50"></i><h5>Không tìm thấy sản phẩm nào khớp điều kiện lọc!</h5></td></tr>';
        }

        return $html;
    }

    private function formatShortVnd($val)
    {
        $val = (float) $val;
        if ($val >= 1000000) {
            $tr = $val / 1000000;
            return str_replace('.', ',', number_format($tr, fmod($val, 1000000) == 0 ? 0 : 1, '.', '')) . 'tr';
        }
        if ($val >= 1000) {
            return round($val / 1000) . 'k';
        }
        return number_format($val, 0, ',', '.') . 'đ';
    }

    public function crawlCompare(Request $request)
    {
        $keyword = trim((string) $request->get('keyword', ''));
        $thStock = trim((string) $request->get('th_stock', 'all'));
        $region  = trim((string) $request->get('region', 'all'));
        $dealerFilter = trim((string) $request->get('dealer', 'all'));

        $domains = $this->getCrawlDealerDomains();

        $query = \App\Model\Config::with(['color.product.promotion', 'color.product.gift'])
            ->whereNotNull('masanpham')
            ->where('masanpham', '!=', '')
            ->whereExists(function ($q) use ($dealerFilter, $region, $domains) {
                $q->select(DB::raw(1))
                  ->from('crawl_products')
                  ->whereRaw('crawl_products.config_id = configs.id');

                if ($dealerFilter !== '' && $dealerFilter !== 'all' && array_key_exists($dealerFilter, $domains)) {
                    $q->where('crawl_products.domain', $dealerFilter);
                }

                if ($region === 'dn') {
                    $q->where(function ($rq) {
                        $rq->where('crawl_products.note', 'LIKE', '%Đà Nẵng%')
                           ->orWhere('crawl_products.note', 'LIKE', '%Hàm Nghi%')
                           ->orWhere('crawl_products.note', 'LIKE', '%Núi Thành%');
                    });
                } elseif ($region === 'hn') {
                    $q->where(function ($rq) {
                        $rq->where('crawl_products.note', 'LIKE', '%Hà Nội%')
                           ->orWhere('crawl_products.note', 'LIKE', '% HN%')
                           ->orWhere('crawl_products.note', 'LIKE', '%(HN)%')
                           ->orWhere('crawl_products.note', 'LIKE', '%Miền Bắc%')
                           ->orWhere('crawl_products.note', 'LIKE', '%Thái Hà%')
                           ->orWhere('crawl_products.note', 'LIKE', '%Xã Đàn%')
                           ->orWhere('crawl_products.note', 'LIKE', '%Hồ Tùng Mậu%');
                    });
                } elseif ($region === 'hcm') {
                    $q->where(function ($rq) {
                        $rq->where('crawl_products.note', 'LIKE', '%HCM%')
                           ->orWhere('crawl_products.note', 'LIKE', '%Hồ Chí Minh%')
                           ->orWhere('crawl_products.note', 'LIKE', '%Miền Nam%')
                           ->orWhere('crawl_products.note', 'LIKE', '%Gia Định%');
                    });
                }
            });

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('masanpham', 'LIKE', "%{$keyword}%")
                  ->orWhere('name', 'LIKE', "%{$keyword}%");
            });
        }

        if ($thStock === 'in_stock') {
            $query->where('sl_inventory', '>', 0);
        }

        $query->orderBy('sl_inventory', 'desc')->orderBy('id', 'desc');

        $paginator = $query->paginate(20)->appends($request->only(['keyword', 'th_stock', 'region', 'dealer']));
        $configsList = $paginator->items();
        $masanphamList = $paginator->pluck('masanpham')->toArray();

        $crawlData = !empty($masanphamList)
            ? \App\Model\CrawlProduct::whereIn('masanpham', $masanphamList)->get()
            : collect();

        $grouped = [];
        foreach ($configsList as $config) {
            $msp = $config->masanpham;
            $productObj = ($config->color && $config->color->product) ? $config->color->product : null;
            $thPricing = \App\Support\CrawlLaptopFilter::calculateThanhHuongPrice($config, $productObj);
            $thPrice = $thPricing['effective'];
            $thUrl = '#';
            if ($productObj) {
                $thUrl = route('laptop.laptop.detail', [
                    'detail' => $config->slug,
                    'type' => $productObj->type
                ]);
            }

            $grouped[$msp] = [
                'masanpham'    => $msp,
                'name'         => $config->name,
                'sl_inventory' => $config->sl_inventory,
                'thanhhuong'   => [
                    'price'      => $thPrice,
                    'base_price' => $thPricing['base'],
                    'discount'   => $thPricing['total_discount'],
                    'url'        => $thUrl
                ]
            ];

            foreach ($domains as $domainKey => $domainName) {
                $grouped[$msp][$domainKey] = [];
            }
        }

        // ==========================================
        // GỘP MẢNG & QUÉT CẢNH BÁO
        // ==========================================
        $warningsList = [];
        $duplicateCheck = [];

        foreach ($crawlData as $item) {
            if (isset($grouped[$item->masanpham]) && array_key_exists($item->domain, $domains)) {
                $grouped[$item->masanpham][$item->domain][] = $item;

                $errors = [];
                $cPrice = $item->price;
                $msp = $item->masanpham;
                $basePrice = $grouped[$msp]['thanhhuong']['price'];

                if ($cPrice > 0 && $cPrice < 10000000) {
                    $errors[] = "Giá < 10 triệu (Dễ cào nhầm phụ kiện)";
                }
                if ($basePrice > 0 && $cPrice > 0 && abs($cPrice - $basePrice) >= 15000000) {
                    $errors[] = "Lệch giá >= 15tr";
                }
                $cleanCode = strtolower(preg_replace('/[^a-z0-9]/i', '', str_ireplace('(Intel)', '', $msp)));
                $cleanName = strtolower(preg_replace('/[^a-z0-9]/i', '', $item->name));
                if ($cleanCode !== '' && strpos($cleanName, $cleanCode) === false) {
                    $errors[] = "Tên không chứa mã SP";
                }

                $dupKey = $msp . '_' . $item->domain;
                if (!isset($duplicateCheck[$dupKey])) {
                    $duplicateCheck[$dupKey] = 1;
                } else {
                    $errors[] = "Trùng lặp đại lý";
                }

                if (!empty($errors)) {
                    $warningsList[] = [
                        'id'        => $item->id,
                        'masanpham' => $msp,
                        'domain'    => $domains[$item->domain] ?? $item->domain,
                        'name'      => $item->name,
                        'price'     => $cPrice,
                        'errors'    => implode(' | ', $errors)
                    ];
                }
            }
        }

        $warningsHtml = '';
        if (count($warningsList) > 0) {
            $warningsHtml .= '<div class="alert alert-danger border-danger shadow-sm mb-3" style="background-color: #fffafb; border-radius: 10px;">';
            $warningsHtml .= '<h6 class="fw-bold mb-3 text-danger"><i class="fas fa-exclamation-triangle me-2"></i>Cảnh báo dữ liệu (trang hiện tại):</h6>';
            $warningsHtml .= '<div class="table-responsive"><table class="table table-sm table-bordered bg-white mb-0 align-middle">';
            $warningsHtml .= '<thead class="table-danger text-center"><tr><th>Mã SP</th><th>Đại lý</th><th>Tên sản phẩm lỗi</th><th>Giá cào</th><th>Chi tiết lỗi</th><th>Xóa</th></tr></thead><tbody>';
            foreach ($warningsList as $w) {
                $priceFmt = number_format($w['price'], 0, ',', '.') . 'đ';
                $nameSafe = htmlspecialchars($w['name'], ENT_QUOTES);
                $warningsHtml .= "<tr>";
                $warningsHtml .= "<td class='text-center'><span class='badge bg-dark'>{$w['masanpham']}</span></td>";
                $warningsHtml .= "<td class='text-center fw-medium'>{$w['domain']}</td>";
                $warningsHtml .= "<td style='white-space: normal; max-width: 350px;'><small>{$w['name']}</small></td>";
                $warningsHtml .= "<td class='text-center'><strong class='text-danger'>{$priceFmt}</strong></td>";
                $warningsHtml .= "<td><span class='text-danger small fw-bold'>{$w['errors']}</span></td>";
                $warningsHtml .= "<td class='text-center'><button class='btn btn-sm btn-outline-danger' onclick=\"deleteCrawlItem({$w['id']}, '{$nameSafe}', '{$priceFmt}')\"><i class='fas fa-trash-alt'></i></button></td>";
                $warningsHtml .= "</tr>";
            }
            $warningsHtml .= '</tbody></table></div></div>';
        }

        $rowsHtml = $this->renderCrawlCompareRowsHtml($grouped, $domains);

        if ($request->ajax()) {
            return response()->json([
                'html'       => $rowsHtml,
                'warnings'   => $warningsHtml,
                'pagination' => (string) $paginator->links(),
                'total'      => $paginator->total(),
            ]);
        }

        $dealerHealth = $this->getCrawlDealerHealth($domains);

        return view('laptop.laptop.crawl', compact('grouped', 'domains', 'paginator', 'warningsHtml', 'rowsHtml', 'dealerHealth'));
    }

    public function crawlDetail(Request $request)
    {
        $msp = $request->get('detail_msp') ?: ($request->get('msp') ?: $request->get('masanpham'));
        if (!$msp) {
            return redirect()->route('admin.crawl.compare');
        }

        // 1. Truy vấn Config giống hệt crawlCompare (eager load promotion & gift để tính đúng giá sau mã giảm giá)
        $config = \App\Model\Config::with(['color.product.promotion', 'color.product.gift'])
            ->whereNotNull('masanpham')
            ->where('masanpham', '!=', '')
            ->where('masanpham', $msp)
            ->whereExists(function ($q) {
                $q->select(DB::raw(1))
                  ->from('crawl_products')
                  ->whereRaw('crawl_products.config_id = configs.id');
            })
            ->orderBy('sl_inventory', 'desc')
            ->orderBy('id', 'desc')
            ->first();

        if (!$config) {
            return redirect()->route('admin.crawl.compare');
        }

        // 2. Lấy dữ liệu CrawlProduct theo masanpham giống hệt crawlCompare
        $crawlData = \App\Model\CrawlProduct::where('masanpham', $msp)->get();

        $domains = $this->getCrawlDealerDomains();
        $domainColors = $this->getCrawlDealerColors();

        // 3. Khởi tạo cấu trúc $data y hệt $grouped[$msp] trong crawlCompare (dùng giá Thanh Hương đã trừ mã giảm giá)
        $productObj = ($config->color && $config->color->product) ? $config->color->product : null;
        $thPricing = \App\Support\CrawlLaptopFilter::calculateThanhHuongPrice($config, $productObj);
        $thPrice = $thPricing['effective'];
        $thUrl = '#';
        if ($productObj) {
            $thUrl = route('laptop.laptop.detail', [
                'detail' => $config->slug,
                'type'   => $productObj->type
            ]);
        }

        $data = [
            'masanpham'    => $msp,
            'name'         => $config->name,
            'sl_inventory' => $config->sl_inventory,
            'thanhhuong'   => [
                'price'      => $thPrice,
                'base_price' => $thPricing['base'],
                'discount'   => $thPricing['total_discount'],
                'url'        => $thUrl
            ]
        ];

        foreach ($domains as $domainKey => $domainName) {
            $data[$domainKey] = [];
        }

        // 4. Gộp mảng & Quét cảnh báo y hệt crawlCompare
        $warningsList = [];
        $duplicateCheck = [];

        foreach ($crawlData as $item) {
            if (array_key_exists($item->domain, $domains)) {
                $data[$item->domain][] = $item;

                $errors = [];
                $cPrice = $item->price;
                $basePrice = $data['thanhhuong']['price'];

                if ($cPrice > 0 && $cPrice < 10000000) {
                    $errors[] = "Giá < 10 triệu (Dễ cào nhầm phụ kiện)";
                }
                if ($basePrice > 0 && $cPrice > 0 && abs($cPrice - $basePrice) >= 15000000) {
                    $errors[] = "Lệch giá >= 15tr";
                }
                $cleanCode = strtolower(preg_replace('/[^a-z0-9]/i', '', str_ireplace('(Intel)', '', $msp)));
                $cleanName = strtolower(preg_replace('/[^a-z0-9]/i', '', $item->name));
                if ($cleanCode !== '' && strpos($cleanName, $cleanCode) === false) {
                    $errors[] = "Tên không chứa mã SP";
                }

                $dupKey = $msp . '_' . $item->domain;
                if (!isset($duplicateCheck[$dupKey])) {
                    $duplicateCheck[$dupKey] = 1;
                } else {
                    $errors[] = "Trùng lặp đại lý";
                }

                if (!empty($errors)) {
                    $warningsList[] = [
                        'id'        => $item->id,
                        'masanpham' => $msp,
                        'domain'    => $domains[$item->domain] ?? $item->domain,
                        'name'      => $item->name,
                        'price'     => $cPrice,
                        'errors'    => implode(' | ', $errors)
                    ];
                }
            }
        }

        $warningsHtml = '';
        if (count($warningsList) > 0) {
            $warningsHtml .= '<div class="alert alert-danger border-danger shadow-sm mb-4" style="background-color: #fffafb; border-radius: 8px;">';
            $warningsHtml .= '<h6 class="fw-bold mb-3 text-danger"><i class="fas fa-exclamation-triangle me-2"></i> CẢNH BÁO DỮ LIỆU CỦA MÃ ' . htmlspecialchars($msp, ENT_QUOTES) . ':</h6>';
            $warningsHtml .= '<div class="table-responsive"><table class="table table-sm table-bordered bg-white mb-0 align-middle">';
            $warningsHtml .= '<thead class="table-danger text-center"><tr><th>Mã SP</th><th>Đại lý</th><th>Tên sản phẩm lỗi</th><th>Giá cào</th><th>Chi tiết lỗi</th></tr></thead><tbody>';
            foreach ($warningsList as $w) {
                $priceFmt = number_format($w['price'], 0, ',', '.') . 'đ';
                $warningsHtml .= "<tr>";
                $warningsHtml .= "<td class='text-center'><span class='badge bg-dark'>{$w['masanpham']}</span></td>";
                $warningsHtml .= "<td class='text-center fw-medium'>{$w['domain']}</td>";
                $warningsHtml .= "<td style='white-space: normal; max-width: 350px;'><small>{$w['name']}</small></td>";
                $warningsHtml .= "<td class='text-center'><strong class='text-danger'>{$priceFmt}</strong></td>";
                $warningsHtml .= "<td><span class='text-danger small fw-bold'>{$w['errors']}</span></td>";
                $warningsHtml .= "</tr>";
            }
            $warningsHtml .= '</tbody></table></div></div>';
        }

        // 5. Tính minPrice, maxPrice giống hệt crawlCompare
        $prices = [];
        if ($data['thanhhuong']['price'] > 0) {
            $prices[] = $data['thanhhuong']['price'];
        }
        foreach ($domains as $domainKey => $domainName) {
            foreach ($data[$domainKey] as $item) {
                if ($item->price > 0) {
                    $prices[] = $item->price;
                }
            }
        }
        $minPrice = !empty($prices) ? min($prices) : 0;
        $maxPrice = !empty($prices) ? max($prices) : 0;

        // 6. Tách dữ liệu old_price chuẩn bị cho Biểu đồ Line
        $allDatesMap = [];
        $rawLines = [];

        foreach ($domains as $domainKey => $domainName) {
            $domainItems = $data[$domainKey];
            $countInDomain = count($domainItems);

            foreach ($domainItems as $index => $item) {
                $pointsByDate = [];

                if (!empty($item->old_price)) {
                    $history = is_string($item->old_price) ? json_decode($item->old_price, true) : $item->old_price;
                    if (is_array($history) && count($history) > 0) {
                        foreach ($history as $h) {
                            if (!empty($h['date']) && isset($h['price']) && $h['price'] > 0) {
                                $ts = strtotime($h['date']);
                                if ($ts !== false) {
                                    $ymd = date('Y-m-d', $ts);
                                    $pointsByDate[$ymd] = (float) $h['price'];
                                    $allDatesMap[$ymd] = true;
                                }
                            }
                        }
                    }
                }

                // Nếu đại lý có giá hiện tại > 0 nhưng trong old_price chưa có mốc nào
                if (empty($pointsByDate) && $item->price > 0) {
                    $ymd = !empty($item->updated_at) ? date('Y-m-d', strtotime($item->updated_at)) : date('Y-m-d');
                    $pointsByDate[$ymd] = (float) $item->price;
                    $allDatesMap[$ymd] = true;
                }

                if (!empty($pointsByDate)) {
                    ksort($pointsByDate);
                    $lineName = $countInDomain > 1 ? ($domainName . ' #' . ($index + 1)) : $domainName;
                    $rawLines[] = [
                        'name'         => $lineName,
                        'color'        => $domainColors[$domainKey] ?? '#64748b',
                        'points'       => $pointsByDate,
                        'is_under_10m' => ($item->price > 0 && $item->price < 10000000)
                    ];
                }
            }
        }

        $sortedDates = array_keys($allDatesMap);
        sort($sortedDates);

        $chartLabels = [];
        foreach ($sortedDates as $d) {
            $chartLabels[] = date('d/m/y', strtotime($d));
        }

        // Trường hợp tất cả đại lý chỉ mới cào đúng 1 ngày duy nhất -> Thêm điểm "Hiện tại" để vẽ thành đường ngang
        $singleDateMode = false;
        if (count($sortedDates) === 1) {
            $singleDateMode = true;
            $chartLabels[] = 'Hiện tại';
        }

        $chartSeries = [];

        // Đường giá chuẩn của Thanh Hương
        if ($thPrice > 0 && count($chartLabels) > 0) {
            $thData = [];
            foreach ($chartLabels as $lbl) {
                $thData[] = (float) $thPrice;
            }
            $chartSeries[] = [
                'name'  => 'Thanh Hương',
                'data'  => $thData,
                'color' => '#f59e0b',
                'is_th' => true
            ];
        }

        // Đường giá của các đại lý
        foreach ($rawLines as $line) {
            // Không vẽ các link cào nhầm phụ kiện (< 10tr) lên biểu đồ để tránh làm lệch trục giá
            if ($line['is_under_10m']) {
                continue;
            }

            $seriesData = [];
            $lastKnownPrice = null;

            foreach ($sortedDates as $d) {
                if (isset($line['points'][$d])) {
                    $lastKnownPrice = $line['points'][$d];
                }
                // Trước ngày cào đầu tiên của đại lý đó sẽ là null; từ ngày cào đầu tiên sẽ giữ mức giá đó cho đến khi có ngày thay đổi mới
                $seriesData[] = $lastKnownPrice;
            }

            if ($singleDateMode) {
                $seriesData[] = $lastKnownPrice;
            }

            $chartSeries[] = [
                'name'  => $line['name'],
                'data'  => $seriesData,
                'color' => $line['color'],
                'is_th' => false
            ];
        }

        return view('laptop.laptop.crawl_detail', compact(
            'data',
            'domains',
            'warningsHtml',
            'minPrice',
            'maxPrice',
            'chartLabels',
            'chartSeries'
        ));
    }

    // HÀM XÓA CRAWL ITEM QUA AJAX
    public function deleteCrawlItem(Request $request)
    {
        $id = (int) $request->input('id');
        if ($id <= 0) {
            return response()->json(['success' => false, 'message' => 'ID không hợp lệ'], 422);
        }
        $deleted = \App\Model\CrawlProduct::where('id', $id)->delete();
        return response()->json(['success' => (bool) $deleted, 'deleted' => $deleted]);
    }

    // QUẢN LÝ RIÊNG: LAPTOP MỚI CỦA ĐỐI THỦ CHƯA CÓ TRÊN CSDL THANH HƯƠNG (TỪ SITEMAP.XML)
    public function crawlNewLaptops(Request $request)
    {
        $domains = $this->getCrawlDealerDomains();
        $domainColors = $this->getCrawlDealerColors();

        if (!\Illuminate\Support\Facades\Schema::hasTable('crawl_new_laptops')) {
            return view('laptop.laptop.crawl_new', [
                'tableReady'   => false,
                'domains'      => $domains,
                'domainColors' => $domainColors,
                'items'        => collect([]),
                'stats'        => ['crawled' => 0, 'pending' => 0, 'promoted' => 0, 'ignored' => 0, 'in_stock' => 0],
                'brandCounts'  => [],
                'domainCounts' => [],
                'filters'      => ['status' => 'crawled', 'brand' => '', 'domain' => '', 'q' => '', 'stock' => 'all', 'sort' => 'newest'],
            ]);
        }

        $status = strtolower(trim((string) $request->input('status', 'crawled')));
        if (!in_array($status, ['crawled', 'pending', 'promoted', 'ignored', 'all'], true)) {
            $status = 'crawled';
        }
        $brand = strtolower(trim((string) $request->input('brand', '')));
        $domain = strtolower(trim((string) $request->input('domain', '')));
        $q = trim((string) $request->input('q', ''));
        $stock = strtolower(trim((string) $request->input('stock', 'all')));
        $sort = strtolower(trim((string) $request->input('sort', 'newest')));

        // Thống kê tổng quan 4 trạng thái + Còn hàng / Hết hàng
        $hasInStockCol = \Illuminate\Support\Facades\Schema::hasColumn('crawl_new_laptops', 'in_stock');
        $rawStats = DB::table('crawl_new_laptops')
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        if ($hasInStockCol) {
            $inStockCount = DB::table('crawl_new_laptops')
                ->where('status', 'crawled')
                ->where(function ($q) {
                    $q->where('in_stock', 1)->orWhere('note', 'LIKE', '%Còn hàng%');
                })->count();
            $outStockCount = DB::table('crawl_new_laptops')
                ->where('status', 'crawled')
                ->where('in_stock', 0)
                ->count();
        } else {
            $inStockCount = DB::table('crawl_new_laptops')
                ->where('status', 'crawled')
                ->where('note', 'LIKE', '%Còn hàng%')
                ->count();
            $outStockCount = DB::table('crawl_new_laptops')
                ->where('status', 'crawled')
                ->where(function ($q) {
                    $q->where('note', 'LIKE', '%Hết hàng%')->orWhere('note', 'LIKE', '%Liên hệ%');
                })->count();
        }

        $stats = [
            'crawled'   => (int) ($rawStats['crawled'] ?? 0),
            'pending'   => (int) ($rawStats['pending'] ?? 0),
            'promoted'  => (int) ($rawStats['promoted'] ?? 0),
            'ignored'   => (int) ($rawStats['ignored'] ?? 0),
            'in_stock'  => (int) $inStockCount,
            'out_stock' => (int) $outStockCount,
        ];

        // Thống kê theo hãng & đại lý trên tập hiện tại (hoặc crawled + pending)
        $countScope = $status === 'all' ? ['crawled', 'pending', 'promoted', 'ignored'] : [$status];
        $brandCounts = DB::table('crawl_new_laptops')
            ->select('brand', DB::raw('COUNT(*) as total'))
            ->whereIn('status', $countScope)
            ->whereNotNull('brand')
            ->where('brand', '!=', '')
            ->groupBy('brand')
            ->orderBy('total', 'desc')
            ->pluck('total', 'brand')
            ->toArray();

        $domainCounts = DB::table('crawl_new_laptops')
            ->select('domain', DB::raw('COUNT(*) as total'))
            ->whereIn('status', $countScope)
            ->groupBy('domain')
            ->orderBy('total', 'desc')
            ->pluck('total', 'domain')
            ->toArray();

        $query = DB::table('crawl_new_laptops');
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        if ($brand !== '') {
            $query->where('brand', $brand);
        }
        if ($domain !== '') {
            $query->where('domain', $domain);
        }
        if ($stock === 'in_stock') {
            if ($hasInStockCol) {
                $query->where(function ($q) {
                    $q->where('in_stock', 1)->orWhere('note', 'LIKE', '%Còn hàng%');
                });
            } else {
                $query->where('note', 'LIKE', '%Còn hàng%');
            }
        } elseif ($stock === 'out_stock') {
            if ($hasInStockCol) {
                $query->where('in_stock', 0);
            } else {
                $query->where(function ($q) {
                    $q->where('note', 'LIKE', '%Hết hàng%')->orWhere('note', 'LIKE', '%Liên hệ%');
                });
            }
        }
        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'LIKE', "%{$q}%")
                    ->orWhere('detected_sku', 'LIKE', "%{$q}%")
                    ->orWhere('slug', 'LIKE', "%{$q}%")
                    ->orWhere('matched_masanpham', 'LIKE', "%{$q}%");
            });
        }

        // LUÔN ƯU TIÊN ĐƯA SẢN PHẨM CÒN HÀNG LÊN TRÊN CÙNG, HẾT HÀNG XUỐNG DƯỚI
        $stockOrderSql = $hasInStockCol
            ? "CASE WHEN in_stock = 1 OR note LIKE '%Còn hàng%' THEN 0 WHEN in_stock = 0 OR note LIKE '%Hết hàng%' THEN 2 ELSE 1 END ASC"
            : "CASE WHEN note LIKE '%Còn hàng%' THEN 0 WHEN note LIKE '%Hết hàng%' THEN 2 ELSE 1 END ASC";

        if ($sort === 'price_asc') {
            $query->orderByRaw($stockOrderSql)
                ->orderByRaw('CASE WHEN price > 0 THEN 0 ELSE 1 END ASC')
                ->orderBy('price', 'asc');
        } elseif ($sort === 'price_desc') {
            $query->orderByRaw($stockOrderSql)
                ->orderBy('price', 'desc');
        } elseif ($sort === 'promoted_recent') {
            $query->orderBy('promoted_at', 'desc')->orderBy('id', 'desc');
        } else {
            // Mặc định: Còn hàng lên đầu -> Có giá thực -> Mới nhất (lastmod / id)
            $query->orderByRaw($stockOrderSql)
                ->orderByRaw('CASE WHEN price > 0 THEN 0 ELSE 1 END ASC')
                ->orderByRaw('CASE WHEN lastmod IS NOT NULL THEN 0 ELSE 1 END ASC')
                ->orderBy('lastmod', 'desc')
                ->orderBy('id', 'desc');
        }

        $items = $query->paginate(40)->appends($request->query());

        return view('laptop.laptop.crawl_new', [
            'tableReady'   => true,
            'domains'      => $domains,
            'domainColors' => $domainColors,
            'items'        => $items,
            'stats'        => $stats,
            'brandCounts'  => $brandCounts,
            'domainCounts' => $domainCounts,
            'filters'      => compact('status', 'brand', 'domain', 'q', 'stock', 'sort'),
        ]);
    }

    // AJAX THAO TÁC TRÊN BẢNG LAPTOP MỚI CHƯA CÓ TRÊN DB: ĐỐI SOÁT TỰ ĐỘNG / GHÉP MÃ / ẨN / KHÔI PHỤC / XÓA
    public function crawlNewLaptopAction(Request $request)
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('crawl_new_laptops')) {
            return response()->json(['success' => false, 'message' => 'Chưa chạy migration tạo bảng crawl_new_laptops'], 422);
        }

        $action = strtolower(trim((string) $request->input('action', '')));
        $now = \Carbon\Carbon::now('Asia/Ho_Chi_Minh');

        if ($action === 'reconcile') {
            $res = \App\Support\CrawlLaptopFilter::reconcileNewLaptops(null, $now);
            return response()->json([
                'success'  => true,
                'checked'  => $res['checked'],
                'promoted' => $res['promoted'],
                'message'  => $res['promoted'] > 0
                    ? "Đã tự động chuyển {$res['promoted']} sản phẩm vừa tạo sang bảng So sánh giá (crawl_products)!"
                    : "Đã đối soát {$res['checked']} dòng — chưa có mã sản phẩm mới nào trùng khớp thêm.",
            ]);
        }

        $id = (int) $request->input('id');
        if ($id <= 0) {
            return response()->json(['success' => false, 'message' => 'ID không hợp lệ'], 422);
        }

        $row = DB::table('crawl_new_laptops')->where('id', $id)->first();
        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy bản ghi'], 404);
        }

        if ($action === 'ignore') {
            DB::table('crawl_new_laptops')->where('id', $id)->update([
                'status'     => 'ignored',
                'updated_at' => $now,
            ]);
            return response()->json(['success' => true, 'message' => 'Đã chuyển sản phẩm sang mục Đã ẩn']);
        }

        if ($action === 'restore') {
            $nextStatus = !empty($row->crawled_at) ? 'crawled' : 'pending';
            DB::table('crawl_new_laptops')->where('id', $id)->update([
                'status'     => $nextStatus,
                'updated_at' => $now,
            ]);
            return response()->json(['success' => true, 'message' => 'Đã khôi phục sản phẩm']);
        }

        if ($action === 'delete') {
            DB::table('crawl_new_laptops')->where('id', $id)->delete();
            return response()->json(['success' => true, 'message' => 'Đã xóa vĩnh viễn bản ghi']);
        }

        if ($action === 'promote_manual') {
            $msp = trim((string) $request->input('masanpham', ''));
            if ($msp === '') {
                return response()->json(['success' => false, 'message' => 'Vui lòng nhập Mã SP (masanpham) đã tạo trên web Thanh Hương'], 422);
            }
            $cfg = \App\Model\Config::where('masanpham', $msp)->orderBy('id', 'desc')->first();
            if (!$cfg) {
                return response()->json(['success' => false, 'message' => "Không tìm thấy Mã SP [{$msp}] trong bảng configs. Hãy tạo SP trên Admin trước."], 404);
            }

            $entry = [
                'id'           => (int) $cfg->id,
                'masanpham'    => (string) $cfg->masanpham,
                'base_price'   => $cfg->price_promotion > 0 ? (int) $cfg->price_promotion : (int) $cfg->price,
                'sl_inventory' => (int) ($cfg->sl_inventory ?? 0),
            ];

            \App\Support\CrawlLaptopFilter::upsertIntoCrawlProducts(
                $entry,
                (string) $row->domain,
                (string) $row->link,
                (string) ($row->name ?: \App\Support\CrawlLaptopFilter::humanizeSlug($row->link)),
                (int) ($row->price ?? 0),
                (string) ($row->note ?? ''),
                $now
            );

            DB::table('crawl_new_laptops')->where('id', $id)->update([
                'status'            => 'promoted',
                'matched_config_id' => $cfg->id,
                'matched_masanpham' => $cfg->masanpham,
                'promoted_at'       => $now,
                'updated_at'        => $now,
            ]);

            return response()->json([
                'success' => true,
                'message' => "Đã ghép mã [{$cfg->masanpham}] và chuyển sang bảng So sánh giá (crawl_products)!",
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Hành động không hợp lệ'], 422);
    }
}