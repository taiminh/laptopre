<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PolishEnPoliciesAndCategories extends Migration
{
    public function up()
    {
        $now = now();

        // 1. Sửa lỗi Policy trùng slug_en (#88 vs #104) và link sai trên sidebar EN (#5, #16)
        if (Schema::hasTable('policies')) {
            $p88 = DB::table('policies')->where('id', 88)->first();
            if ($p88) {
                $newSlug88 = 'peace-of-mind-experience-used-laptop';
                if (Schema::hasColumn('policies', 'slug_en') && $p88->slug_en !== $newSlug88) {
                    DB::table('policies')->where('id', 88)->update([
                        'slug_en'    => $newSlug88,
                        'updated_at' => $now,
                    ]);
                }
                $this->upsertEntityTranslation('policy', 88, 'en', 'slug', $newSlug88, $now);
            }
        }

        if (Schema::hasTable('category_policies')) {
            $catLinkFixes = [
                16 => '/en/lien-he',
                5  => '/en/cau-hoi-thuong-gap',
            ];
            foreach ($catLinkFixes as $catId => $newLink) {
                $cp = DB::table('category_policies')->where('id', $catId)->first();
                if (!$cp) {
                    continue;
                }
                if (Schema::hasColumn('category_policies', 'link_en') && $cp->link_en !== $newLink) {
                    DB::table('category_policies')->where('id', $catId)->update([
                        'link_en'    => $newLink,
                        'updated_at' => $now,
                    ]);
                }
                $this->upsertEntityTranslation('category_policy', $catId, 'en', 'link', $newLink, $now);
            }
        }

        // 2. Bổ sung & chuẩn hóa 5 key UI trong ui_translations
        if (Schema::hasTable('ui_translations')) {
            $uiEntries = [
                ['home', 'seo_h1', 'vi', 'Thanh Hương Technology - Laptop, PC, Màn Hình & Phụ Kiện Chính Hãng Giá Tốt'],
                ['home', 'seo_h1', 'en', 'Thanh Huong Technology - Authentic Laptops, PCs, Monitors & Accessories'],
                ['product', 'all_laptops_heading', 'vi', 'Laptop Chính Hãng & Nhập Khẩu Giá Tốt'],
                ['product', 'all_laptops_heading', 'en', 'Authentic & Imported Laptops at Best Prices'],
                ['cart', 'installment_h1', 'vi', 'Đăng ký trả góp sản phẩm'],
                ['cart', 'installment_h1', 'en', 'Product Installment Application'],
                ['cart', 'bank_note_cod', 'en', '(200,000 VND deposit)'],
                ['product', 'hssv_up_to', 'en', 'Student Discount Up To 550,000 VND'],
            ];

            foreach ($uiEntries as list($group, $key, $locale, $value)) {
                $exists = DB::table('ui_translations')
                    ->where('group', $group)
                    ->where('key', $key)
                    ->where('locale', $locale)
                    ->first();

                if ($exists) {
                    DB::table('ui_translations')
                        ->where('id', $exists->id)
                        ->update([
                            'value'      => $value,
                            'updated_at' => $now,
                        ]);
                } else {
                    DB::table('ui_translations')->insert([
                        'group'           => $group,
                        'key'             => $key,
                        'locale'          => $locale,
                        'value'           => $value,
                        'is_ai_generated' => 0,
                        'is_locked'       => 0,
                        'created_at'      => $now,
                        'updated_at'      => $now,
                    ]);
                }
            }
        }

        // 3. Sửa toàn bộ 46 dòng category_translations (locale='en') bị dịch dở/còn tiếng Việt
        if (Schema::hasTable('category_translations') && Schema::hasTable('categories')) {
            $fixedByCategoryId = [
                914  => 'Wi-Fi Receivers',
                916  => 'Internal Wi-Fi Cards',
                935  => 'Server Racks',
                937  => 'Rack Power Strips (PDU)',
                939  => 'Bulk Network Cable Boxes',
                940  => 'Pre-Terminated Network Cables',
                941  => 'Fiber Optic Cables',
                942  => 'Network Installation Accessories',
                943  => 'Network Crimping Tools',
                944  => 'Network Connectors',
                945  => 'Modular Jacks & Keystone',
                946  => 'Punch Down Tools',
                947  => 'Network Cable Testers',
                948  => 'Other Networking Equipment',
                959  => 'Single-Sided Laser Printers',
                960  => 'Duplex Laser Printers',
                963  => 'Wi-Fi Laser Printers',
                965  => 'Large Format Printers',
                977  => 'Portable Receipt Printers',
                980  => 'Label Printers & Barcode Scanners',
                981  => 'Label & Barcode Printers',
                982  => 'Barcode Scanners',
                983  => 'Plastic Card Printers',
                991  => 'Fax Machines',
                992  => 'Monochrome Photocopiers',
                993  => 'Color Photocopiers',
                994  => 'High-Speed Photocopiers',
                996  => 'Genuine Inkjet Cartridges',
                997  => 'Genuine Laser Toner Cartridges',
                998  => 'Compatible Laser Toner Cartridges',
                999  => 'Label Printer Accessories',
                1000 => 'Other Printer Supplies',
                1069 => 'Laptop Batteries & UPS',
                1078 => 'UPS Uninterruptible Power Supplies',
                1228 => 'Other Office Equipment',
                1229 => 'Projectors',
                1230 => 'Paper Shredders',
                1231 => 'Money Counters',
                1232 => 'UPS Power Backup',
                1233 => 'Other Equipment',
                1564 => 'BRANDS',
                1570 => 'Screen Size',
                1571 => 'Monitors Under 20 Inch',
                1575 => 'Monitors Over 31.5 Inch',
                1576 => 'Display Panel Type',
                1613 => 'Monitor Accessories',
            ];

            foreach ($fixedByCategoryId as $catId => $enName) {
                $cat = DB::table('categories')->where('id', $catId)->first();
                if (!$cat) {
                    continue;
                }
                $this->upsertCategoryTranslation($catId, $enName, Str::slug($enName), true, $now);
            }

            // 4. Bổ sung bản dịch EN cho các danh mục chính (chỉ thêm khi chưa có bản dịch EN)
            $mainCategorySlugMap = [
                'moi'                      => 'Brand New Laptops',
                'laptop-moi'               => 'Brand New Laptops',
                'laptop-cu'                => 'Pre-Owned Laptops',
                'cu'                       => 'Pre-Owned Laptops',
                'may-ban'                  => 'Desktop PCs',
                'phu-kien'                 => 'Accessories',
                'man-hinh-may-tinh'        => 'Computer Monitors',
                'may-tinh-bang'            => 'Tablets',
                'thiet-bi-van-phong'       => 'Office Equipment',
                'thiet-bi-mang'            => 'Networking Equipment',
                'thiet-bi-luu-tru'         => 'Storage Devices',
                'linh-kien-pc'             => 'PC Components',
                'linh-kien-laptop'         => 'Laptop Components',
                'phan-mem'                 => 'Licensed Software',
                'dong-ho-thong-minh'       => 'Smartwatches',
                'hang-thanh-ly'            => 'Clearance RAM & SSD',
                'hoc-sinh-sinh-vien'       => 'Software for Students',
                'doanh-nghiep'             => 'Enterprise Software',
                'thuong-hieu'              => 'Brands',
                'laptop-moi-theo-dong-may' => 'New Laptops by Series',
                'laptop-moi-theo-nhu-cau'  => 'New Laptops by Purpose',
                'gaming-cu'                => 'Pre-Owned Gaming Laptops',
                'ban-quyen-antivirus'      => 'Antivirus Licenses',
                'ban-quyen-office'         => 'Microsoft Office Licenses',
                'ban-quyen-windows'        => 'Windows OS Licenses',
                'ban-quyen-adobe'          => 'Adobe Software Licenses',
                'ban-quyen-khac'           => 'Other Licensed Software',
            ];

            $mainCategories = DB::table('categories')
                ->whereIn('slug', array_keys($mainCategorySlugMap))
                ->get(['id', 'slug']);

            foreach ($mainCategories as $cat) {
                if (!isset($mainCategorySlugMap[$cat->slug])) {
                    continue;
                }
                $enName = $mainCategorySlugMap[$cat->slug];
                $this->upsertCategoryTranslation($cat->id, $enName, Str::slug($enName), false, $now);
            }
        }
    }

    public function down()
    {
        // Migration chuẩn hóa dữ liệu EN, không cần rollback.
    }

    private function upsertEntityTranslation($entityType, $entityId, $locale, $field, $value, $now)
    {
        if (!Schema::hasTable('entity_translations')) {
            return;
        }
        $existing = DB::table('entity_translations')
            ->where('entity_type', $entityType)
            ->where('entity_id', $entityId)
            ->where('locale', $locale)
            ->where('field', $field)
            ->first();

        if ($existing) {
            DB::table('entity_translations')
                ->where('id', $existing->id)
                ->update([
                    'value'         => $value,
                    'translated_at' => $now,
                    'updated_at'    => $now,
                ]);
        } else {
            DB::table('entity_translations')->insert([
                'entity_type'   => $entityType,
                'entity_id'     => $entityId,
                'locale'        => $locale,
                'field'         => $field,
                'value'         => $value,
                'is_locked'     => 0,
                'needs_review'  => 0,
                'translated_at' => $now,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }
    }

    private function upsertCategoryTranslation($categoryId, $enName, $enSlug, $overwriteIfExists, $now)
    {
        $existing = DB::table('category_translations')
            ->where('category_id', $categoryId)
            ->where('locale', 'en')
            ->first();

        if ($existing) {
            if ($overwriteIfExists || trim((string) $existing->name) === '') {
                DB::table('category_translations')
                    ->where('id', $existing->id)
                    ->update([
                        'name'          => $enName,
                        'slug'          => $enSlug,
                        'translated_at' => $now,
                        'updated_at'    => $now,
                    ]);
            }
            return;
        }

        DB::table('category_translations')->insert([
            'category_id'   => $categoryId,
            'locale'        => 'en',
            'name'          => $enName,
            'slug'          => $enSlug,
            'is_locked'     => 0,
            'needs_review'  => 0,
            'translated_at' => $now,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
    }
}
