<?php

use App\Model\Blog\CategoryBlog;
use App\Services\UiTranslationCompiler;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SeedBlogCategoriesAndMissingUiTranslations extends Migration
{
    public function up()
    {
        $now = now();

        // 1. Dịch thủ công toàn bộ category_blogs sang EN (0 token AI) và tính đúng source_hash
        if (Schema::hasTable('category_blogs') && Schema::hasTable('entity_translations')) {
            $categories = DB::table('category_blogs')->get();
            foreach ($categories as $row) {
                $rawName = trim((string) ($row->name ?? ''));
                $rawDesc = trim((string) ($row->description ?? ''));
                if ($rawName === '') {
                    continue;
                }

                $payload = [
                    'name'        => (string) ($row->name ?? ''),
                    'description' => (string) ($row->description ?? ''),
                ];
                $json = json_encode($payload, JSON_UNESCAPED_UNICODE | (defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0));
                $sourceHash = hash('sha256', $json !== false ? $json : serialize($payload));

                $enName = CategoryBlog::manualEnglishName($rawName);
                if ($enName === '') {
                    continue;
                }

                $existing = DB::table('entity_translations')
                    ->where('entity_type', 'category_blog')
                    ->where('entity_id', $row->id)
                    ->where('locale', 'en')
                    ->where('field', 'name')
                    ->first();

                if ($existing) {
                    DB::table('entity_translations')
                        ->where('id', $existing->id)
                        ->update([
                            'value'         => $enName,
                            'source_hash'   => $sourceHash,
                            'is_locked'     => 1,
                            'needs_review'  => 0,
                            'translated_at' => $now,
                            'updated_at'    => $now,
                        ]);
                } else {
                    DB::table('entity_translations')->insert([
                        'entity_type'   => 'category_blog',
                        'entity_id'     => $row->id,
                        'locale'        => 'en',
                        'field'         => 'name',
                        'value'         => $enName,
                        'source_hash'   => $sourceHash,
                        'is_locked'     => 1,
                        'needs_review'  => 0,
                        'translated_at' => $now,
                        'created_at'    => $now,
                        'updated_at'    => $now,
                    ]);
                }
            }

            if (Schema::hasTable('translation_jobs')) {
                DB::table('translation_jobs')
                    ->where('entity_type', 'category_blog')
                    ->where('locale', 'en')
                    ->whereIn('status', ['pending', 'processing', 'failed'])
                    ->update([
                        'status'       => 'done',
                        'last_error'   => null,
                        'locked_at'    => null,
                        'completed_at' => $now,
                        'updated_at'   => $now,
                    ]);
            }
        }

        // 2. Đồng bộ 35 UI keys còn thiếu sang ui_translations (VI + EN) và compile lang files
        if (Schema::hasTable('ui_translations')) {
            $uiItems = [
                ['account', 'b2b_history_nav',          'Liên hệ Doanh nghiệp (B2B)', 'B2B Corporate Inquiries'],
                ['account', 'account_portal_meta_desc', 'Quản lý hồ sơ thành viên, thông tin doanh nghiệp và theo dõi đơn hàng tại Thanh Hương Technology.', 'Manage your member profile, corporate details, and track orders at Thanh Huong Technology.'],
                ['account', 'edit_profile_meta_desc',   'Cập nhật thông tin cá nhân, số điện thoại nhận hàng và thông tin xuất hóa đơn VAT tại Thanh Hương Technology.', 'Update your personal profile, delivery phone number, and VAT invoice details at Thanh Huong Technology.'],
                ['cart',    'discount',                 'Giảm giá', 'Discount'],
                ['cart',    'checkout_meta_desc',       'Giỏ hàng và thanh toán đơn hàng trực tuyến tại Thanh Hương Technology - LaptopRe.Vn.', 'Shopping cart and online checkout at Thanh Huong Technology - LaptopRe.Vn.'],
                ['cart',    'order_history_meta_desc',  'Tra cứu lịch sử đơn hàng và bảo hành điện tử theo tài khoản hoặc số điện thoại tại Thanh Hương Technology.', 'Track your order history and e-warranty by account or phone number at Thanh Huong Technology.'],
                ['cart',    'order_success_meta_desc',  'Thông tin xác nhận đơn hàng đã đặt tại Thanh Hương Technology - LaptopRe.Vn.', 'Order confirmation details at Thanh Huong Technology - LaptopRe.Vn.'],
                ['common',  'policy',                   'Chính sách', 'Policy'],
                ['header',  'b2b',                      'Bán hàng doanh nghiệp', 'Corporate Sales (B2B)'],
                ['header',  'featured',                 'Nổi bật', 'Featured'],
                ['header',  'hot_programs',             'Chương trình & Tiện ích', 'Programs & Services'],
                ['header',  'office_devices',           'Thiết bị văn phòng', 'Office Equipment'],
                ['header',  'support_account',          'Khách hàng & Hỗ trợ', 'Account & Support'],
                ['home',    'b2b_alt',                  'Bán hàng doanh nghiệp', 'Corporate Sales (B2B)'],
                ['home',    'b2b_modal_title',          'Chính sách Bán hàng Doanh nghiệp (B2B) - Thanh Hương Technology', 'Corporate Sales Policy (B2B) - Thanh Huong Technology'],
                ['home',    'b2s_alt',                  'Back to school', 'Back to School'],
                ['home',    'b2s_modal_title',          'Ưu đãi Back to School & Trợ giá Học sinh - Sinh viên', 'Back to School Deals & Student Subsidies'],
                ['home',    'flash_sale_tag',           'Ưu đãi online', 'Online Deal'],
                ['home',    'go_to_b2b',                'Đi tới trang Bán hàng Doanh nghiệp', 'Go to Corporate Sales (B2B)'],
                ['home',    'go_to_b2s',                'Xem chương trình Back to School', 'View Back to School Program'],
                ['home',    'policy_tile_shipping',     'FREE SHIP COD TOÀN QUỐC', 'NATIONWIDE SHIPPING & COD'],
                ['home',    'policy_tile_warranty',     'BẢO HÀNH CHÍNH HÃNG', 'OFFICIAL WARRANTY'],
                ['error',   '404_title',                'Không tìm thấy trang', 'Page Not Found'],
                ['error',   '404_heading',              'Rất tiếc, không tìm thấy trang bạn yêu cầu!', 'Sorry, the page you requested could not be found!'],
                ['error',   '404_sub',                  'Liên kết có thể đã bị thay đổi, nhập sai hoặc sản phẩm tạm ngừng kinh doanh. Bạn có thể tìm nhanh sản phẩm bên dưới hoặc chọn danh mục phổ biến.', 'The link may have moved, been typed incorrectly, or the product is no longer available. Search below or browse popular categories.'],
                ['error',   '404_desc',                 'Đường dẫn không tồn tại hoặc sản phẩm đã ngừng kinh doanh. Mời bạn tìm kiếm sản phẩm khác tại Thanh Hương Technology.', 'Page not found or product unavailable. Explore other products at Thanh Huong Technology.'],
                ['error',   'back_home',                'Quay lại trang chủ', 'Back to Home'],
                ['error',   'suggested_products',       'Sản phẩm nổi bật gợi ý cho bạn', 'Featured Products for You'],
                ['nav',     'laptop',                   'Laptop', 'Laptops'],
                ['nav',     'used_laptop',              'Laptop Cũ', 'Used Laptops'],
                ['nav',     'pc_desktop',               'Máy bàn PC', 'Desktop PCs'],
                ['nav',     'monitor',                  'Màn hình', 'Monitors'],
                ['nav',     'accessories',              'Phụ kiện', 'Accessories'],
                ['nav',     'software',                 'Phần mềm', 'Software'],
                ['nav',     'news',                     'Tin công nghệ', 'Tech News'],
            ];

            foreach ($uiItems as $item) {
                $group = $item[0];
                $key = $item[1];
                $pairs = ['vi' => $item[2], 'en' => $item[3]];

                foreach ($pairs as $locale => $val) {
                    $existingUi = DB::table('ui_translations')
                        ->where('group', $group)
                        ->where('key', $key)
                        ->where('locale', $locale)
                        ->first();

                    if ($existingUi) {
                        DB::table('ui_translations')
                            ->where('id', $existingUi->id)
                            ->update([
                                'value'           => $val,
                                'is_ai_generated' => 0,
                                'is_locked'       => 1,
                                'updated_at'      => $now,
                            ]);
                    } else {
                        DB::table('ui_translations')->insert([
                            'group'           => $group,
                            'key'             => $key,
                            'locale'          => $locale,
                            'value'           => $val,
                            'is_ai_generated' => 0,
                            'is_locked'       => 1,
                            'created_at'      => $now,
                            'updated_at'      => $now,
                        ]);
                    }
                }
            }

            try {
                if (class_exists(UiTranslationCompiler::class)) {
                    app(UiTranslationCompiler::class)->compile();
                }
            } catch (\Throwable $e) {
            }
        }
    }

    public function down()
    {
        // Giữ nguyên dữ liệu dịch để tránh mất bản dịch đang chạy trên production.
    }
}
