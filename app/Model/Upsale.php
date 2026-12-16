<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use App\Model\Config;

class Upsale extends Model
{
    protected $table = 'upsales';

    protected $fillable = [
        'config_id',
        'discount_type',
        'discount_value',
        'upsale_price',
        'scope_rules',
        'countdown_at',
        'position',
        'is_hot',
        'is_active',
    ];

    protected $casts = [
        'scope_rules'    => 'array',
        'discount_value' => 'float',
        'upsale_price'   => 'integer',
        'position'       => 'integer',
        'is_hot'         => 'boolean',
        'is_active'      => 'boolean',
    ];

    /**
     * 3 Cấp cha của Laptop theo slug_value trong bảng parameters
     */
    const LAPTOP_CONDITION_GROUPS = [
        'laptop-moi'              => 'Laptop mới',
        'laptop-cu-re-hon-toi-70' => 'Laptop cũ',
        'laptop-moi-nhap-khau'    => 'Laptop mới nhập khẩu',
    ];

    /**
     * 9 Loại sản phẩm (product.type) được phép đưa vào làm sản phẩm mua kèm
     */
    const UPSALE_TYPES = [
        'phu-kien'           => 'Phụ kiện',
        'man-hinh-may-tinh'  => 'Màn hình máy tính',
        'may-tinh-bang'      => 'Máy tính bảng',
        'thiet-bi-van-phong' => 'Thiết bị văn phòng',
        'thiet-bi-mang'      => 'Thiết bị mạng',
        'thiet-bi-luu-tru'   => 'Thiết bị lưu trữ',
        'linh-kien-pc'       => 'Linh kiện PC',
        'linh-kien-laptop'    => 'Linh kiện Laptop',
        'phan-mem'           => 'Phần mềm',
    ];

    /**
     * 17 Phân loại con của Phụ kiện (2.1 -> 2.17)
     */
    const ACCESSORY_GROUPS = [
        'bao-da-op-lung'     => '2.1 Bao da ốp lưng',
        'phu-kien-lenovo'    => '2.2 Phụ kiện Lenovo',
        'phu-kien-noi-bat'   => '2.3 Phụ kiện nổi bật',
        'phu-kien-surface'   => '2.4 Phụ kiện Surface',
        'phu-kien-apple'     => '2.5 Phụ kiện Apple',
        'tv-box'             => '2.6 TV BOX',
        'balo-tui-xach'      => '2.7 Balo - Túi xách',
        'ban-phim'           => '2.8 Bàn phím',
        'chuot'              => '2.9 Chuột',
        'sac-cap'            => '2.10 Sạc cáp',
        'usb-o-cung'         => '2.11 USB - Ổ cứng',
        'muc-in'             => '2.12 Mực in',
        'tai-nghe-loa'       => '2.13 Tai nghe - Loa',
        'mieng-dan-man-hinh' => '2.14 Miếng dán màn hình',
        'the-nho'            => '2.15 Thẻ nhớ',
        'sac-du-phong'       => '2.16 Sạc dự phòng',
        'phu-kien-khac'      => '2.17 Phụ kiện khác',
    ];

    /**
     * Cấu hình các loại sản phẩm chính được hiển thị Deal Upsale ở trang chi tiết
     */
    const TARGET_BRAND_PARAM_MAP = [
        'laptop'  => 'hang-san-xuat',
        'may-ban' => 'thuong-hieu',
    ];

    const GLOBAL_ENABLED_KEY  = 'upsale_global_enabled';
    const MODAL_CACHE_VER_KEY = 'upsale_modal_cache_ver';

    public static function flushUpsaleCache()
    {
        \Cache::forget('active_upsales_with_config');
        \Cache::forget('upsale_global_enabled');
        \Cache::forget('upsale_meta_texts');
        $ver = (int) \Cache::get(self::MODAL_CACHE_VER_KEY, 1);
        \Cache::forever(self::MODAL_CACHE_VER_KEY, $ver + 1);
    }

    public static function isGlobalEnabled()
    {
        return (bool) \Cache::remember('upsale_global_enabled', 3600, function () {
            try {
                $val = MetaData::where('type', 'upsale')
                    ->where('key', self::GLOBAL_ENABLED_KEY)
                    ->value('value');
                return ($val === null || (string) $val !== '0');
            } catch (\Throwable $e) {
                return true;
            }
        });
    }

    protected static function boot()
    {
        parent::boot();

        static::saved(function () {
            self::flushUpsaleCache();
        });

        static::deleted(function () {
            self::flushUpsaleCache();
        });
    }

    public static function getAllTabLabels()
    {
        return array_merge(
            [
                'man-hinh-may-tinh'  => 'Màn Hình',
                'may-tinh-bang'      => 'Máy Tính Bảng',
                'thiet-bi-van-phong' => 'TB Văn Phòng (Máy in)',
                'thiet-bi-mang'      => 'TB Mạng',
                'thiet-bi-luu-tru'   => 'TB Lưu Trữ',
                'linh-kien-pc'       => 'Linh Kiện PC',
                'linh-kien-laptop'    => 'Linh Kiện Laptop',
                'phan-mem'           => 'Phần Mềm',
            ],
            self::ACCESSORY_GROUPS
        );
    }

    public function config()
    {
        return $this->belongsTo(Config::class, 'config_id', 'id');
    }

    public function getOriginPriceAttribute()
    {
        if (!$this->config) {
            return 0;
        }
        return ($this->config->price_promotion > 0)
            ? (float) $this->config->price_promotion
            : (float) $this->config->price;
    }

    public function getCalculatedUpsalePriceAttribute()
    {
        $origin = $this->origin_price;
        $val    = (float) $this->discount_value;

        if ($val <= 0) {
            return ($this->upsale_price > 0) ? (float) $this->upsale_price : $origin;
        }

        if ($this->discount_type === 'percent') {
            $pct = min($val, 100);
            return round($origin * (100 - $pct) / 100);
        }

        return max(0, $origin - $val);
    }

    public static function resolveGroupKey($product)
    {
        if (!$product) {
            return 'phu-kien-khac';
        }

        if ($product->type !== 'phu-kien') {
            return array_key_exists($product->type, self::UPSALE_TYPES)
                ? $product->type
                : 'phu-kien-khac';
        }

        if ($product->parameter) {
            foreach ($product->parameter as $param) {
                $slug = $param->slug_value ?: Str::slug($param->value);
                if (array_key_exists($slug, self::ACCESSORY_GROUPS)) {
                    return $slug;
                }
                foreach (self::ACCESSORY_GROUPS as $groupSlug => $groupName) {
                    if ($slug === $groupSlug || Str::endsWith($slug, $groupSlug) || Str::slug($param->value) === $groupSlug) {
                        return $groupSlug;
                    }
                }
            }
        }

        return 'phu-kien-khac';
    }

    /**
     * Lấy danh sách Upsale cho sản phẩm ngoài trang Chi tiết
     * Hỗ trợ 3 nhóm Laptop (laptop-moi, laptop-cu-re-hon-toi-70, laptop-moi-nhap-khau) kèm config_ids lẻ + Máy bàn
     */
    public static function getUpsalesForProduct($product, $currentConfigId = null)
    {
        if (!self::isGlobalEnabled()) {
            return collect();
        }

        if (!$product || !array_key_exists($product->type, self::TARGET_BRAND_PARAM_MAP)) {
            return collect();
        }

        // Đảm bảo relation parameter luôn được nạp (hỗ trợ gọi từ CartController / InstallmentController / OrderController)
        if (!$product->relationLoaded('parameter')) {
            $product->loadMissing('parameter');
        }

        $productType   = $product->type;
        $brandParamKey = self::TARGET_BRAND_PARAM_MAP[$productType];

        $brandSlug = null;
        $productConditionSlugs = [];

        if ($product->parameter) {
            $brandParam = $product->parameter
                ->where('slug_name', $brandParamKey)
                ->filter(function ($item) {
                    return !empty($item->slug_value);
                })
                ->first();

            $brandSlug = $brandParam ? $brandParam->slug_value : null;

            if ($productType === 'laptop') {
                $condKeys = array_keys(self::LAPTOP_CONDITION_GROUPS);
                $productConditionSlugs = $product->parameter
                    ->whereIn('slug_value', $condKeys)
                    ->pluck('slug_value')
                    ->unique()
                    ->values()
                    ->toArray();
            }
        }

        $allActiveUpsales = \Cache::remember('active_upsales_with_config', 900, function () {
            return self::with(['config.color.product.parameter'])
                ->where('is_active', 1)
                ->whereHas('config', function ($qConfig) {
                    $qConfig->where('active', 1)
                        ->where(function ($qInv) {
                            $qInv->where('sl_inventory', '>', 0)
                                 ->orWhere('inventory', 1);
                        })
                        ->whereHas('color.product', function ($qProd) {
                            $qProd->where('active', 1)
                                  ->where('status', 1);
                        });
                })
                ->get()
                ->sort(function ($a, $b) {
                    if ($a->is_hot !== $b->is_hot) {
                        return $b->is_hot <=> $a->is_hot;
                    }
                    if (($a->position ?? 0) !== ($b->position ?? 0)) {
                        return ($a->position ?? 0) <=> ($b->position ?? 0);
                    }
                    $invA = (int) ($a->config->inventory ?? 0);
                    $invB = (int) ($b->config->inventory ?? 0);
                    if ($invA !== $invB) {
                        return $invB <=> $invA;
                    }
                    return ((int) ($b->config->sl_inventory ?? 0)) <=> ((int) ($a->config->sl_inventory ?? 0));
                })
                ->values();
        });

        return $allActiveUpsales->filter(function ($upsale) use ($productType, $brandSlug, $productConditionSlugs, $currentConfigId) {
            if ($currentConfigId && (int) $upsale->config_id === (int) $currentConfigId) {
                return false;
            }

            // Loại bỏ sản phẩm có hẹn giờ Flash Sale đã hết hạn
            if (!empty($upsale->countdown_at)) {
                try {
                    if (\Carbon\Carbon::parse($upsale->countdown_at)->isPast()) {
                        return false;
                    }
                } catch (\Exception $e) {
                    // Bỏ qua nếu định dạng thời gian không hợp lệ
                }
            }

            $rules = is_array($upsale->scope_rules) ? $upsale->scope_rules : [];

            // Nếu để trống scope_rules hoặc có cờ 'all' -> Áp dụng cho tất cả
            if (empty($rules) || !empty($rules['all'])) {
                return true;
            }

            // 1. XỬ LÝ CHO MÁY BÀN (VÀ CÁC LOẠI SP KHÁC TRONG TARGET_BRAND_PARAM_MAP NGOÀI LAPTOP)
            if ($productType !== 'laptop') {
                if (empty($rules[$productType])) {
                    return false;
                }
                $groupRule = $rules[$productType];

                // 1a. Kiểm tra nếu cấu hình đang xem nằm trong danh sách config_ids lẻ
                if ($currentConfigId && !empty($groupRule['config_ids']) && is_array($groupRule['config_ids'])) {
                    $cfgIds = array_map('intval', $groupRule['config_ids']);
                    if (in_array((int) $currentConfigId, $cfgIds, true)) {
                        return true;
                    }
                }

                // 1b. Kiểm tra theo thương hiệu (Hỗ trợ cả cấu trúc mới {brands, config_ids} và mảng phẳng cũ)
                $brands = isset($groupRule['brands']) && is_array($groupRule['brands'])
                    ? $groupRule['brands']
                    : (is_array($groupRule) && !isset($groupRule['config_ids']) ? $groupRule : []);

                return in_array('all', $brands, true) || ($brandSlug && in_array($brandSlug, $brands, true));
            }

            // 2. XỬ LÝ CHO LAPTOP (3 nhóm: laptop-moi, laptop-cu-re-hon-toi-70, laptop-moi-nhap-khau + config_ids lẻ)
            if ($productType === 'laptop') {
                // 2a. Kiểm tra nếu currentConfigId nằm trong danh sách config_ids lẻ của bất kỳ nhóm Laptop nào
                if ($currentConfigId) {
                    foreach (array_keys(self::LAPTOP_CONDITION_GROUPS) as $condKey) {
                        if (!empty($rules[$condKey]['config_ids']) && is_array($rules[$condKey]['config_ids'])) {
                            $cfgIds = array_map('intval', $rules[$condKey]['config_ids']);
                            if (in_array((int) $currentConfigId, $cfgIds, true)) {
                                return true;
                            }
                        }
                    }
                }

                // 2b. Kiểm tra theo đúng nhóm tình trạng Laptop (Mới / Cũ / Nhập khẩu) -> Thương hiệu
                foreach ($productConditionSlugs as $condSlug) {
                    if (!empty($rules[$condSlug])) {
                        $groupRule = $rules[$condSlug];
                        $brands = isset($groupRule['brands'])
                            ? $groupRule['brands']
                            : (is_array($groupRule) ? $groupRule : []);

                        if (in_array('all', $brands, true) || ($brandSlug && in_array($brandSlug, $brands, true))) {
                            return true;
                        }
                    }
                }

                // 2c. Tương thích ngược với dữ liệu cũ (nếu record cũ lưu key 'laptop' chung)
                if (!empty($rules['laptop']) && is_array($rules['laptop'])) {
                    $legacyBrands = isset($rules['laptop']['brands']) ? $rules['laptop']['brands'] : $rules['laptop'];
                    if (in_array('all', $legacyBrands, true) || ($brandSlug && in_array($brandSlug, $legacyBrands, true))) {
                        return true;
                    }
                }
            }

            return false;
        })->values();
    }

    /**
     * Tìm và xác thực một deal Upsale hợp lệ cho (sản phẩm chính, cấu hình chính, cấu hình mua kèm).
     * Dùng chung làm nguồn sự thật duy nhất (Single Source of Truth) cho CartController, InstallmentController, OrderController.
     */
    public static function findApplicableUpsale($mainProduct, $mainConfigId, $upsaleConfigId)
    {
        if (!$mainProduct || !$upsaleConfigId) {
            return null;
        }

        $upsales = self::getUpsalesForProduct($mainProduct, $mainConfigId);

        return $upsales->first(function ($item) use ($upsaleConfigId) {
            return (int) $item->config_id === (int) $upsaleConfigId;
        });
    }
}