<?php

use App\Services\UiTranslationCompiler;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SeedNogiftAndDetailPrivilegeTranslations extends Migration
{
    public function up()
    {
        $now = now();

        // 1. Dịch bảng no_gifts sang EN (0 token AI) và tính đúng source_hash
        if (Schema::hasTable('no_gifts') && Schema::hasTable('entity_translations')) {
            $noGifts = DB::table('no_gifts')->get();
            foreach ($noGifts as $row) {
                $rawTitle = trim((string) ($row->title ?? ''));
                $rawDesc = trim((string) ($row->description ?? ''));

                $payload = [
                    'title'       => $rawTitle,
                    'description' => $rawDesc,
                ];
                $json = json_encode($payload, JSON_UNESCAPED_UNICODE | (defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0));
                $sourceHash = hash('sha256', $json !== false ? $json : serialize($payload));

                if ((int) $row->id === 1 || stripos($rawTitle, '250.000') !== false) {
                    $enTitle = 'Instant 250,000 VND Discount (No Gift)';
                    $enDesc = '250,000 VND off (already deducted from product price)';
                } else {
                    $enTitle = $this->translateNoGiftText($rawTitle, false);
                    $enDesc = $this->translateNoGiftText($rawDesc, true);
                }

                $fields = [
                    'title'       => $enTitle,
                    'description' => $enDesc,
                ];

                foreach ($fields as $field => $val) {
                    if ($val === '') {
                        continue;
                    }
                    $existing = DB::table('entity_translations')
                        ->where('entity_type', 'no_gift')
                        ->where('entity_id', $row->id)
                        ->where('locale', 'en')
                        ->where('field', $field)
                        ->first();

                    if ($existing) {
                        DB::table('entity_translations')
                            ->where('id', $existing->id)
                            ->update([
                                'value'         => $val,
                                'source_hash'   => $sourceHash,
                                'is_locked'     => 1,
                                'needs_review'  => 0,
                                'translated_at' => $now,
                                'updated_at'    => $now,
                            ]);
                    } else {
                        DB::table('entity_translations')->insert([
                            'entity_type'   => 'no_gift',
                            'entity_id'     => $row->id,
                            'locale'        => 'en',
                            'field'         => $field,
                            'value'         => $val,
                            'source_hash'   => $sourceHash,
                            'is_locked'     => 1,
                            'needs_review'  => 0,
                            'translated_at' => $now,
                            'created_at'    => $now,
                            'updated_at'    => $now,
                        ]);
                    }
                }
            }

            if (Schema::hasTable('translation_jobs')) {
                DB::table('translation_jobs')
                    ->where('entity_type', 'no_gift')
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

            try {
                Cache::forget('no_gifts_all');
                Cache::forget('no_gifts_all_vi');
                Cache::forget('no_gifts_all_en');
            } catch (\Throwable $e) {
            }
        }

        // 2. Đồng bộ câu chữ khối 3 đặc quyền (từ ảnh cat.jpg) + chính sách vận chuyển + đánh giá vào ui_translations
        if (Schema::hasTable('ui_translations')) {
            $uiItems = [
                ['product', 'privileges_title',         'Đặc quyền khi mua hàng tại Thanh Hương Technology', 'Exclusive Privileges at Thanh Huong Technology'],
                ['product', 'priv_risk_title',          'San sẻ rủi ro tới', 'Risk sharing up to'],
                ['product', 'priv_risk_amount',         '3 TRIỆU', '3M VND'],
                ['product', 'priv_risk_desc',           'Trợ giá 50% chi phí sửa chữa khi gặp sự cố rơi vỡ, vô nước.', '50% repair cost subsidy for accidental drops or liquid damage.'],
                ['product', 'priv_warranty_title',      'Bảo hành đổi mới tới', 'Replacement warranty up to'],
                ['product', 'priv_warranty_years',      '3 NĂM', '3 YEARS'],
                ['product', 'priv_warranty_desc',       'Đặc quyền "Hư gì đổi nấy" trong 12 tháng đầu.', '1-for-1 replacement privilege during the first 12 months.'],
                ['product', 'priv_ship_title',          'Giao hàng hỏa tốc', 'Express delivery'],
                ['product', 'priv_ship_free',           '0Đ', 'FREE'],
                ['product', 'priv_ship_desc',           'Miễn phí ship cho Laptop, PC & đơn > 20 triệu. Đơn khác tính phí ship COD theo đơn vị vận chuyển (chuyển phát nhanh).', 'Free shipping for Laptops, PCs & orders over 20M VND. Other orders: COD fee per express carrier.'],
                ['product', 'trust_shipping_title',     'Giao hàng toàn quốc', 'Nationwide Shipping'],
                ['product', 'trust_shipping_desc',      'Free ship Laptop, PC & đơn > 20 triệu; đơn khác phí COD theo ĐVVC', 'Free for Laptop, PC & orders > 20M VND; COD fee per courier otherwise'],
                ['product', 'write_first_review_btn',   'Viết đánh giá đầu tiên', 'Write the first review'],
                ['product', 'write_first_review_short', 'Chưa có đánh giá · Viết đánh giá', 'No reviews yet · Write a review'],
                ['cart',    'order_confirm_note',       'Nhân viên bán hàng sẽ liên hệ lại để xác nhận đơn hàng trước khi gửi hàng.', 'Our sales staff will contact you to confirm your order before shipping.'],
                ['cart',    'shipping_fee_label',       'Phí vận chuyển', 'Shipping Fee'],
                ['cart',    'shipping_fee_free',        'Miễn phí (Laptop, PC / đơn > 20 triệu)', 'Free (Laptop, PC / order > 20M VND)'],
                ['cart',    'shipping_fee_cod_carrier', 'Theo đơn vị vận chuyển (CPN)', 'Per express courier (COD)'],
                ['cart',    'shipping_policy_note',     'Miễn phí vận chuyển cho Laptop, PC và các đơn hàng có giá trị trên 20.000.000đ. Các đơn hàng còn lại, phí ship COD sẽ tùy thuộc vào đơn vị vận chuyển (chuyển phát nhanh).', 'Free shipping for Laptops, PCs, and orders over 20,000,000 VND. For other orders, COD shipping fee depends on the express shipping carrier.'],
                ['common',  'free_shipping',            'Miễn phí vận chuyển (Laptop, PC & đơn > 20 triệu)', 'Free shipping (Laptop, PC & orders > 20M VND)'],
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

    private function translateNoGiftText($text, $isDesc)
    {
        $text = trim((string) $text);
        if ($text === '') {
            return '';
        }

        if (preg_match('/([\d\.]+)/', $text, $m)) {
            $amt = str_replace('.', ',', $m[1]);
            return $isDesc
                ? "Discount {$amt} VND (already deducted from product price)"
                : "Instant {$amt} VND Discount (No Gift)";
        }

        return $isDesc
            ? 'Direct discount (already deducted from product price)'
            : 'Direct discount (No Gift)';
    }
}
