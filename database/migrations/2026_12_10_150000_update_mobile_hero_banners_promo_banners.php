<?php

use App\Support\PromoBannerResolver;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UpdateMobileHeroBannersPromoBanners extends Migration
{
    /**
     * Gắn bộ Hero Banner chuyên biệt cho Mobile (1080x540, tỉ lệ 2:1) cho cả VI & EN.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('promo_banners')) {
            return;
        }

        $map = [
            '/upload/promo-banners/1/hero-laptop-cu-gia-re.jpg' => [
                'vi' => '/upload/promo-banners/1/hero-laptop-cu-gia-re-mob.jpg',
                'en' => '/upload/promo-banners/1/hero-laptop-cu-gia-re-mob-en.jpg',
            ],
            '/upload/promo-banners/1/hero-dong-hanh-rui-ro-3tr.jpg' => [
                'vi' => '/upload/promo-banners/1/hero-dong-hanh-rui-ro-3tr-mob.jpg',
                'en' => '/upload/promo-banners/1/hero-dong-hanh-rui-ro-3tr-mob-en.jpg',
            ],
            '/upload/promo-banners/1/hero-thu-cu-doi-moi-15.jpg' => [
                'vi' => '/upload/promo-banners/1/hero-thu-cu-doi-moi-15-mob.jpg',
                'en' => '/upload/promo-banners/1/hero-thu-cu-doi-moi-15-mob-en.jpg',
            ],
            '/upload/promo-banners/1/hero-9-ly-do-doanh-nghiep.jpg' => [
                'vi' => '/upload/promo-banners/1/hero-9-ly-do-doanh-nghiep-mob.jpg',
                'en' => '/upload/promo-banners/1/hero-9-ly-do-doanh-nghiep-mob-en.jpg',
            ],
        ];

        $hasEnMobileCol = Schema::hasColumn('promo_banners', 'image_en_mobile');

        foreach ($map as $desk => $mob) {
            $payload = [
                'image_mobile' => $mob['vi'],
                'updated_at'   => now(),
            ];
            if ($hasEnMobileCol) {
                $payload['image_en_mobile'] = $mob['en'];
            }

            DB::table('promo_banners')
                ->where('slot_key', 'hero_main')
                ->where('image_desktop', $desk)
                ->update($payload);
        }

        PromoBannerResolver::flushCache();
        Cache::forget('home_page_sections_v8_vi');
        Cache::forget('home_page_sections_v8_en');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (!Schema::hasTable('promo_banners')) {
            return;
        }

        $deskBack = [
            '/upload/promo-banners/1/hero-laptop-cu-gia-re.jpg',
            '/upload/promo-banners/1/hero-dong-hanh-rui-ro-3tr.jpg',
            '/upload/promo-banners/1/hero-thu-cu-doi-moi-15.jpg',
            '/upload/promo-banners/1/hero-9-ly-do-doanh-nghiep.jpg',
        ];

        $hasEnMobileCol = Schema::hasColumn('promo_banners', 'image_en_mobile');

        foreach ($deskBack as $desk) {
            $payload = ['image_mobile' => null, 'updated_at' => now()];
            if ($hasEnMobileCol) {
                $payload['image_en_mobile'] = null;
            }
            DB::table('promo_banners')
                ->where('slot_key', 'hero_main')
                ->where('image_desktop', $desk)
                ->update($payload);
        }

        PromoBannerResolver::flushCache();
        Cache::forget('home_page_sections_v8_vi');
        Cache::forget('home_page_sections_v8_en');
    }
}
