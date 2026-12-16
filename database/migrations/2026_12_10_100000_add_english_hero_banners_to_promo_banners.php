<?php

use App\Support\PromoBannerResolver;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddEnglishHeroBannersToPromoBanners extends Migration
{
    /**
     * Gắn hình ảnh banner Hero bản Tiếng Anh (-en.jpg) tương ứng cho 4 slide Trang chủ.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('promo_banners')) {
            return;
        }

        $map = [
            '/upload/promo-banners/1/hero-laptop-cu-gia-re.jpg'    => '/upload/promo-banners/1/hero-laptop-cu-gia-re-en.jpg',
            '/upload/promo-banners/1/hero-dong-hanh-rui-ro-3tr.jpg' => '/upload/promo-banners/1/hero-dong-hanh-rui-ro-3tr-en.jpg',
            '/upload/promo-banners/1/hero-thu-cu-doi-moi-15.jpg'   => '/upload/promo-banners/1/hero-thu-cu-doi-moi-15-en.jpg',
            '/upload/promo-banners/1/hero-9-ly-do-doanh-nghiep.jpg' => '/upload/promo-banners/1/hero-9-ly-do-doanh-nghiep-en.jpg',
        ];

        foreach ($map as $desk => $enDesk) {
            DB::table('promo_banners')
                ->where('slot_key', 'hero_main')
                ->where('image_desktop', $desk)
                ->update([
                    'image_en'   => $enDesk,
                    'updated_at' => now(),
                ]);
        }

        PromoBannerResolver::flushCache();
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

        DB::table('promo_banners')
            ->where('slot_key', 'hero_main')
            ->update(['image_en' => null]);

        PromoBannerResolver::flushCache();
    }
}
