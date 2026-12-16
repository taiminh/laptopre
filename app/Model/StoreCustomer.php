<?php
namespace App\Model;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class StoreCustomer extends Model
{
    protected $table = 'store_customers';

    protected $fillable = [
        // Cơ bản
        'name', 'phone_number', 'email', 'gender', 'zalo_id',
        // B2B
        'company', 'masothue', 'position',
        'address', 'city', 'district', 'ward',
        // OAuth & tiện ích
        'google_id', 'facebook_id', 'avatar_url',
        'zalo_access_token', 'zalo_refresh_token', 'zalo_token_expires_at',
        'last_login_provider', 'last_login_at',
        'password',
    ];

    protected $hidden = [
        'password',
        'zalo_access_token',
        'zalo_refresh_token',
    ];

    protected $casts = [
        'last_login_at'         => 'datetime',
        'zalo_token_expires_at' => 'datetime',
        'gender'                => 'integer',
    ];

    /* ===================== RELATIONS ===================== */

    public function orders()
    {
        return $this->hasMany('App\Model\StoreOrder', 'customer_id')
                    ->orderBy('created_at', 'desc');
    }

    /* ===================== HELPERS ===================== */

    /**
     * Chuẩn hóa SĐT Việt Nam về dạng 0xxxxxxxxx để khớp đồng nhất
     */
    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone);
        if (strpos($digits, '84') === 0 && strlen($digits) >= 11) {
            return '0' . substr($digits, 2);
        }
        return $digits;
    }

    /**
     * Sinh các biến thể SĐT (0xxx, 84xxx, gốc) để tìm chính xác bản ghi cũ & mới
     */
    public static function phoneVariants(string $phone): array
    {
        $raw = preg_replace('/[^0-9]/', '', $phone);
        $local = self::normalizePhone($phone);
        $intl = (strpos($local, '0') === 0) ? ('84' . substr($local, 1)) : $local;

        return array_values(array_unique(array_filter([$local, $intl, $raw])));
    }

    /**
     * Tìm khách hàng theo SĐT (hỗ trợ cả đầu 0 và 84)
     */
    public static function findByPhoneFlexible(string $phone)
    {
        $variants = self::phoneVariants($phone);
        if (empty($variants)) {
            return null;
        }
        return self::whereIn('phone_number', $variants)->first();
    }

    /**
     * Trả về tên hiển thị (fallback sang SĐT nếu rỗng)
     */
    public function getDisplayNameAttribute()
    {
        $isEn = function_exists('current_locale') && current_locale() === 'en';
        $prefix = $isEn ? 'Customer #' : 'Khách hàng ';
        return $this->name ?: ($prefix . substr((string) $this->phone_number, -4));
    }

    /**
     * Trả về URL ảnh đại diện (có fallback FontAwesome nếu null)
     */
    public function getAvatarAttribute()
    {
        return $this->avatar_url ?: '';
    }

    /**
     * Lưu mật khẩu đã hash, đồng thời tự động bỏ qua nếu rỗng
     */
    public function setPasswordAttribute($value)
    {
        if (!empty($value)) {
            $this->attributes['password'] = Hash::make($value);
        }
    }

    /**
     * Tìm theo SĐT hoặc tạo mới nhanh
     */
    public static function findOrCreateByPhone(string $phone, array $extra = [])
    {
        $normalized = self::normalizePhone($phone);
        $existing = self::findByPhoneFlexible($phone);
        if ($existing) {
            return $existing;
        }
        return self::create(array_merge([
            'phone_number' => $normalized !== '' ? $normalized : $phone,
            'name'         => 'Khách hàng ' . substr($normalized !== '' ? $normalized : $phone, -4),
        ], $extra));
    }

    public function hasRealPhone()
    {
        $phone = trim((string) $this->phone_number);
        return $phone !== '' && strpos($phone, 'ZALO_') !== 0;
    }

    /**
     * Lọc dữ liệu theo các cột thực tế có trong bảng store_customers
     * (tránh lỗi SQL nếu database server chưa chạy kịp migration mới).
     */
    public static function filterExistingColumns(array $data, bool $refreshCache = false)
    {
        static $columns = null;
        if ($refreshCache) {
            $columns = null;
        }
        if ($columns === null) {
            try {
                $columns = array_flip(Schema::getColumnListing('store_customers'));
            } catch (\Throwable $e) {
                $columns = [];
            }
        }
        if (empty($columns)) {
            return $data;
        }
        return array_intersect_key($data, $columns);
    }

    /**
     * Đếm tổng đơn hàng (khớp quy ước 0..4 của Admin\OrderController)
     */
    public function orderStats($preloadedOrders = null)
    {
        $orders = $preloadedOrders !== null ? $preloadedOrders : $this->orders()->get();
        return [
            'total'       => $orders->count(),
            'new'         => $orders->where('status', 0)->count(),
            'confirmed'   => $orders->where('status', 1)->count(),
            'shipping'    => $orders->where('status', 2)->count(),
            'processing'  => $orders->whereIn('status', [0, 1, 2])->count(),
            'completed'   => $orders->where('status', 3)->count(),
            'canceled'    => $orders->where('status', 4)->count(),
            'total_spent' => $orders->where('status', '!=', 4)->sum('final_amount'),
        ];
    }

    /**
     * Lấy khách hàng đang đăng nhập từ session (cache trong 1 request để tránh query lặp).
     */
    public static function currentFromSession(bool $fresh = false)
    {
        static $cachedId = null;
        static $cachedCustomer = null;

        $sessionId = (int) session('current_customer_id', 0);
        if ($sessionId <= 0) {
            $cachedId = null;
            $cachedCustomer = null;
            return null;
        }

        if ($fresh || $cachedId !== $sessionId) {
            $cachedId = $sessionId;
            $cachedCustomer = self::find($sessionId);
        }

        return $cachedCustomer;
    }

    /**
     * Query lịch sử liên hệ B2B thuộc khách hàng này (theo customer_id hoặc khớp SĐT cũ chưa gắn customer_id).
     */
    public function b2bContactsQuery()
    {
        $customerId = (int) $this->id;
        $variants = $this->hasRealPhone() ? self::phoneVariants((string) $this->phone_number) : [];

        return B2bContact::where(function ($q) use ($customerId, $variants) {
            $q->where('customer_id', $customerId);
            if (!empty($variants)) {
                $q->orWhere(function ($sub) use ($variants) {
                    $sub->whereNull('customer_id')
                        ->whereIn('phone', $variants);
                });
            }
        })->orderBy('created_at', 'desc')->orderBy('id', 'desc');
    }

    /**
     * Tổng số yêu cầu B2B của khách hàng.
     */
    public function b2bContactsCount(): int
    {
        try {
            if (!Schema::hasTable('b2b_contacts')) {
                return 0;
            }
            return (int) $this->b2bContactsQuery()->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Chuỗi địa chỉ đầy đủ từ hồ sơ.
     */
    public function fullAddressString(): string
    {
        return collect([$this->address, $this->ward, $this->district, $this->city])
            ->filter(function ($v) {
                return trim((string) $v) !== '';
            })
            ->implode(', ');
    }

    /**
     * Điền bổ sung các trường còn thiếu vào hồ sơ khách hàng từ Checkout hoặc form B2B
     * (chỉ điền vào trường rỗng / SĐT tạm / tên mặc định, không ghi đè dữ liệu khách đã chủ động lưu).
     */
    public function syncMissingProfileFields(array $incoming): bool
    {
        $dirty = false;

        // 1. Họ tên (chỉ cập nhật nếu rỗng hoặc đang là tên sinh tự động mặc định)
        $newName = trim((string) ($incoming['name'] ?? ''));
        $curName = trim((string) $this->name);
        $isPlaceholderName = $curName === ''
            || strpos($curName, 'Khách hàng ') === 0
            || strpos($curName, 'Customer #') === 0
            || $curName === 'Người dùng Zalo'
            || $curName === 'Zalo User';
        if ($newName !== '' && $isPlaceholderName) {
            $this->name = mb_substr($newName, 0, 255, 'UTF-8');
            $dirty = true;
        }

        // 2. Email (chỉ điền nếu hồ sơ chưa có & chưa bị tài khoản khác dùng)
        $newEmail = trim((string) ($incoming['email'] ?? ''));
        if (empty($this->email) && $newEmail !== '' && filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            $emailExists = self::where('email', $newEmail)->where('id', '!=', (int) $this->id)->exists();
            if (!$emailExists) {
                $this->email = mb_substr($newEmail, 0, 255, 'UTF-8');
                $dirty = true;
            }
        }

        // 3. Giới tính (chỉ điền nếu hồ sơ chưa thiết lập)
        if ($this->gender === null && array_key_exists('gender', $incoming) && $incoming['gender'] !== null && $incoming['gender'] !== '') {
            $gRaw = $incoming['gender'];
            if ($gRaw === 1 || $gRaw === '1' || $gRaw === 'Anh') {
                $this->gender = 1;
                $dirty = true;
            } elseif ($gRaw === 0 || $gRaw === '0' || $gRaw === 'Chị') {
                $this->gender = 0;
                $dirty = true;
            }
        }

        // 4. Các trường text khác (chỉ điền khi trường hiện tại đang rỗng)
        foreach (['address' => 255, 'city' => 100, 'district' => 100, 'ward' => 100, 'company' => 255, 'masothue' => 50, 'position' => 100] as $field => $maxLen) {
            $val = trim((string) ($incoming[$field] ?? ''));
            if (empty($this->{$field}) && $val !== '') {
                $this->{$field} = mb_substr($val, 0, $maxLen, 'UTF-8');
                $dirty = true;
            }
        }

        // 5. Số điện thoại thật (nếu tài khoản OAuth chưa gắn SĐT)
        $rawPhone = trim((string) ($incoming['phone_number'] ?? ''));
        if (!$this->hasRealPhone() && $rawPhone !== '') {
            $normPhone = self::normalizePhone($rawPhone);
            if (strlen($normPhone) >= 9 && strlen($normPhone) <= 15) {
                $owner = self::findByPhoneFlexible($normPhone);
                if (!$owner || (int) $owner->id === (int) $this->id) {
                    $this->phone_number = $normPhone;
                    $dirty = true;
                } elseif (empty($owner->zalo_id) && empty($owner->google_id) && empty($owner->password)) {
                    $customerId = (int) $this->id;
                    $guestId = (int) $owner->id;
                    DB::transaction(function () use ($customerId, $guestId, $owner) {
                        StoreOrder::where('customer_id', $guestId)->update(['customer_id' => $customerId]);
                        if (Schema::hasTable('b2b_contacts')) {
                            B2bContact::where('customer_id', $guestId)->update(['customer_id' => $customerId]);
                        }
                        if (empty($this->email) && !empty($owner->email)) {
                            $this->email = $owner->email;
                        }
                        $owner->delete();
                    });
                    $this->phone_number = $normPhone;
                    $dirty = true;
                }
            }
        }

        if ($dirty) {
            $safeAttrs = self::filterExistingColumns($this->getDirty());
            if (!empty($safeAttrs)) {
                $this->forceFill($safeAttrs);
                $this->save();
            }
        }

        if ((int) session('current_customer_id', 0) === (int) $this->id) {
            session()->put('current_customer_name', $this->display_name);
            if ($this->hasRealPhone()) {
                session()->put('current_customer_phone', $this->phone_number);
            }
        }

        return $dirty;
    }

    /**
     * Khớp tên Tỉnh/Thành & Quận/Huyện dạng text trong hồ sơ về ID của bảng cities & districts để prefill form giỏ hàng.
     */
    public static function matchCityAndDistrict(?string $cityName, ?string $districtName): array
    {
        $selectedCityId = 0;
        $selectedDistrictId = 0;
        $districts = collect();

        $normalizeAdminName = function (?string $raw): string {
            $s = Str::ascii(mb_strtolower(trim((string) $raw), 'UTF-8'));
            $s = preg_replace('/^(thanh pho|tinh|tp\.?|quan|huyen|thi xa|thi tran|tx\.?)\s+/i', '', $s);
            $s = preg_replace('/[^a-z0-9]/', '', (string) $s);
            return (string) $s;
        };

        $targetCity = $normalizeAdminName($cityName);
        if ($targetCity !== '') {
            $cities = City::orderBy('name')->get();
            foreach ($cities as $c) {
                $cand = $normalizeAdminName($c->name);
                if ($cand === $targetCity || ($cand !== '' && (strpos($cand, $targetCity) !== false || strpos($targetCity, $cand) !== false))) {
                    $selectedCityId = (int) $c->id;
                    break;
                }
            }
        }

        if ($selectedCityId > 0) {
            $districts = District::where('city_id', $selectedCityId)->orderBy('name')->get();
            $targetDist = $normalizeAdminName($districtName);
            if ($targetDist !== '') {
                foreach ($districts as $d) {
                    $candDist = $normalizeAdminName($d->name);
                    if ($candDist === $targetDist || ($candDist !== '' && (strpos($candDist, $targetDist) !== false || strpos($targetDist, $candDist) !== false))) {
                        $selectedDistrictId = (int) $d->id;
                        break;
                    }
                }
            }
        }

        return [
            'city_id'     => $selectedCityId,
            'district_id' => $selectedDistrictId,
            'districts'   => $districts,
        ];
    }
}