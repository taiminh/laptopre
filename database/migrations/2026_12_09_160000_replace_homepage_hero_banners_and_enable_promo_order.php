<?php

use App\Support\PromoBannerResolver;
use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReplaceHomepageHeroBannersAndEnablePromoOrder extends Migration
{
    /**
     * Xoá banner hero cũ (first_slide* trong settings + file cũ),
     * đồng thời nạp 4 banner trang chủ gốc (<200KB, giữ nguyên chất lượng) vào promo_banners.
     *
     * @return void
     */
    public function up()
    {
        $protectedPaths = [
            '/upload/promo-banners/1/hero-laptop-cu-gia-re.jpg',
            '/upload/promo-banners/1/hero-dong-hanh-rui-ro-3tr.jpg',
            '/upload/promo-banners/1/hero-thu-cu-doi-moi-15.jpg',
            '/upload/promo-banners/1/hero-9-ly-do-doanh-nghiep.jpg',
        ];

        $deleteLocalAsset = function ($rawPath) use ($protectedPaths) {
            $p = trim(str_replace('\\', '/', (string) $rawPath));
            if ($p === '' || preg_match('#^(https?:)?//#i', $p) || strpos($p, 'data:') === 0) {
                return;
            }
            if (strpos($p, '/') !== 0) {
                $p = '/' . $p;
            }
            if (in_array($p, $protectedPaths, true)) {
                return;
            }
            if (strpos($p, '/upload/') !== 0) {
                return;
            }
            $abs = public_path(ltrim($p, '/'));
            if (is_file($abs)) {
                @unlink($abs);
            }
        };

        // 1. Dọn các banner hero cũ lưu trong settings (first_slide* / first_link*)
        if (Schema::hasTable('settings')) {
            $oldSettings = DB::table('settings')
                ->where(function ($q) {
                    $q->where('key', 'like', 'first_slide%')
                      ->orWhere('key', 'like', 'first_link%');
                })
                ->get();

            foreach ($oldSettings as $row) {
                $deleteLocalAsset($row->value ?? '');
                $deleteLocalAsset($row->value_mobile ?? '');
                $deleteLocalAsset($row->value_en ?? '');
            }

            if ($oldSettings->isNotEmpty()) {
                DB::table('settings')
                    ->whereIn('id', $oldSettings->pluck('id')->all())
                    ->delete();
            }
        }

        // Dọn file tàn dư *first_slide* cũ trong public/upload/flashsale/ (không đụng tới promo-banners/1/)
        $flashGlobPatterns = [
            public_path('upload/flashsale/*first_slide*'),
            public_path('upload/flashsale/*/*first_slide*'),
        ];
        foreach ($flashGlobPatterns as $pattern) {
            foreach (glob($pattern) ?: [] as $staleFile) {
                if (is_file($staleFile)) {
                    @unlink($staleFile);
                }
            }
        }

        // 2. Nạp 4 banner mới vào bảng promo_banners để foreach ngoài trang chủ & kéo-thả trong Admin
        if (!Schema::hasTable('promo_banners')) {
            return;
        }

        $existingHero = DB::table('promo_banners')
            ->where('slot_key', 'hero_main')
            ->get();

        foreach ($existingHero as $eh) {
            $deleteLocalAsset($eh->image_desktop ?? '');
            $deleteLocalAsset($eh->image_mobile ?? '');
            $deleteLocalAsset($eh->image_en ?? '');
            $deleteLocalAsset($eh->image_en_mobile ?? '');
        }

        if ($existingHero->isNotEmpty()) {
            DB::table('promo_banners')
                ->whereIn('id', $existingHero->pluck('id')->all())
                ->delete();
        }

        $now = Carbon::now();
        $rows = [
            [
                'title'           => 'Laptop Cũ Hiệu Quả & Tiết Kiệm - Giảm đến 3.000.000đ',
                'alt_text'        => 'Laptop Cũ Hiệu Quả & Tiết Kiệm - Bảo hành lên đến 24 tháng tại Thanh Hương Technology',
                'alt_text_en'     => 'Quality Pre-Owned Laptops - Up to 3,000,000 VND Off & 24-Month Warranty',
                'badge_text'      => null,
                'badge_text_en'   => null,
                'image_desktop'   => '/upload/promo-banners/1/hero-laptop-cu-gia-re.jpg',
                'image_mobile'    => null,
                'image_en'        => null,
                'image_en_mobile' => null,
                'link_url'        => '/laptop-cu',
                'link_url_en'     => null,
                'slot_key'        => 'hero_main',
                'target_scopes'   => json_encode(['home'], JSON_UNESCAPED_UNICODE),
                'category_slugs'  => null,
                'priority'        => 100,
                'sort_order'      => 1,
                'layout_mode'     => 'slider',
                'open_new_tab'    => 0,
                'allow_close'     => 0,
                'is_active'       => 1,
                'starts_at'       => null,
                'ends_at'         => null,
                'created_by'      => null,
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
            [
                'title'           => 'Đồng Hành Rủi Ro - Tặng Voucher 3.000.000đ',
                'alt_text'        => 'Đồng hành rủi ro - Tặng Voucher 3.000.000 VNĐ thay thế linh kiện tại Laptopre.vn',
                'alt_text_en'     => 'Risk Companion Program - 3,000,000 VND Component Replacement Voucher',
                'badge_text'      => null,
                'badge_text_en'   => null,
                'image_desktop'   => '/upload/promo-banners/1/hero-dong-hanh-rui-ro-3tr.jpg',
                'image_mobile'    => null,
                'image_en'        => null,
                'image_en_mobile' => null,
                'link_url'        => '/cau-hoi-thuong-gap/dac-quyen-chia-se-rui-ro-bao-ve-thiet-bi-khoi-su-co-roi-vo-vao-nuoc-chay-no',
                'link_url_en'     => null,
                'slot_key'        => 'hero_main',
                'target_scopes'   => json_encode(['home'], JSON_UNESCAPED_UNICODE),
                'category_slugs'  => null,
                'priority'        => 100,
                'sort_order'      => 2,
                'layout_mode'     => 'slider',
                'open_new_tab'    => 0,
                'allow_close'     => 0,
                'is_active'       => 1,
                'starts_at'       => null,
                'ends_at'         => null,
                'created_by'      => null,
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
            [
                'title'           => 'Thu Cũ Đổi Mới - Trợ Giá Ngay 15% & Trả Góp 0%',
                'alt_text'        => 'Thu cũ đổi mới Laptop trợ giá ngay 15% - Trả góp 0% tại Thanh Hương Technology',
                'alt_text_en'     => 'Laptop Trade-In Program - 15% Bonus Subsidy & 0% Installment',
                'badge_text'      => null,
                'badge_text_en'   => null,
                'image_desktop'   => '/upload/promo-banners/1/hero-thu-cu-doi-moi-15.jpg',
                'image_mobile'    => null,
                'image_en'        => null,
                'image_en_mobile' => null,
                'link_url'        => '/cau-hoi-thuong-gap/doi-cu-lay-moi',
                'link_url_en'     => null,
                'slot_key'        => 'hero_main',
                'target_scopes'   => json_encode(['home'], JSON_UNESCAPED_UNICODE),
                'category_slugs'  => null,
                'priority'        => 100,
                'sort_order'      => 3,
                'layout_mode'     => 'slider',
                'open_new_tab'    => 0,
                'allow_close'     => 0,
                'is_active'       => 1,
                'starts_at'       => null,
                'ends_at'         => null,
                'created_by'      => null,
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
            [
                'title'           => '9 Lý Do Doanh Nghiệp Chọn Thanh Hương Technology',
                'alt_text'        => '9 lý do doanh nghiệp chọn Thanh Hương Technology - Giải pháp thiết bị công nghệ B2B',
                'alt_text_en'     => '9 Reasons Enterprises Choose Thanh Huong Technology',
                'badge_text'      => null,
                'badge_text_en'   => null,
                'image_desktop'   => '/upload/promo-banners/1/hero-9-ly-do-doanh-nghiep.jpg',
                'image_mobile'    => null,
                'image_en'        => null,
                'image_en_mobile' => null,
                'link_url'        => '/ban-hang-doanh-nghiep',
                'link_url_en'     => null,
                'slot_key'        => 'hero_main',
                'target_scopes'   => json_encode(['home'], JSON_UNESCAPED_UNICODE),
                'category_slugs'  => null,
                'priority'        => 100,
                'sort_order'      => 4,
                'layout_mode'     => 'slider',
                'open_new_tab'    => 0,
                'allow_close'     => 0,
                'is_active'       => 1,
                'starts_at'       => null,
                'ends_at'         => null,
                'created_by'      => null,
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
        ];

        DB::table('promo_banners')->insert($rows);

        try {
            if (class_exists(PromoBannerResolver::class)) {
                PromoBannerResolver::flushCache();
            } else {
                Cache::forget('promo_banners_active_v1');
            }
        } catch (\Throwable $e) {
            Cache::forget('promo_banners_active_v1');
        }
    }

    /**
     * Rollback seeded hero banners (files kept safely on disk).
     *
     * @return void
     */
    public function down()
    {
        if (!Schema::hasTable('promo_banners')) {
            return;
        }

        DB::table('promo_banners')
            ->where('slot_key', 'hero_main')
            ->whereIn('image_desktop', [
                '/upload/promo-banners/1/hero-laptop-cu-gia-re.jpg',
                '/upload/promo-banners/1/hero-dong-hanh-rui-ro-3tr.jpg',
                '/upload/promo-banners/1/hero-thu-cu-doi-moi-15.jpg',
                '/upload/promo-banners/1/hero-9-ly-do-doanh-nghiep.jpg',
            ])
            ->delete();

        Cache::forget('promo_banners_active_v1');
    }
}
