<?php

use App\Support\HomeDealsStore;
use App\Support\ProductOverlayResolver;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SeedChristmas2026ProductPromoOverlays extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('product_promo_overlays')) {
            Schema::create('product_promo_overlays', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('name', 191);
                $table->string('frame_image', 255)->nullable();
                $table->string('badge_image', 255)->nullable();
                $table->text('product_codes');
                $table->string('privilege_title', 255)->nullable();
                $table->string('privilege_title_en', 255)->nullable();
                $table->text('privilege_content')->nullable();
                $table->text('privilege_content_en')->nullable();
                $table->string('privilege_note', 255)->nullable();
                $table->string('privilege_note_en', 255)->nullable();
                $table->string('register_url', 255)->nullable();
                $table->string('detail_url', 255)->nullable();
                $table->integer('priority')->default(0);
                $table->boolean('is_active')->default(true);
                $table->dateTime('start_at')->nullable();
                $table->dateTime('end_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['is_active', 'priority', 'id'], 'idx_ppo_active_priority');
            });
        }

        // 1. Danh sách slug chuẩn từ chương trình Giáng Sinh Rộn Ràng – Deal Ngon Ngập Tràn (20/12 – 27/12/2026)
        $g1Slugs = [
            'asus-expertbook-p3-16-p3605cva-pl0042w-90nx08c1-m001k0',
            'asus-rog-strix-g16-g614ph-s5101w',
            'asus-rog-strix-g16-g614pm-rv233w',
            'asus-expertbook-p5-p5405csa-nz0016ws',
            'asus-expertbook-p1-p1403cva-c5h16-63ws',
            'dell-latitude-7420-2-in-1',
            'dell-precision-7560',
            'dell-latitude-e7490',
            'dell-latitude-5410',
            'dell-precision-7540',
            'dell-latitude-5420',
            'lenovo-thinkpad-e16-gen-3-21sr002hva-intel',
            'lenovo-thinkpad-e16-gen-3-21sr002kva-intel',
            'lenovo-thinkpad-t14s-gen-1',
            'lenovo-thinkpad-x9-14-gen-1-21qa006jvn',
            'laptop-lenovo-thinkbook-16-g9-irl-21us008yvn',
            'lenovo-v14-g5-irl-83hd005jvn',
            'macbook-air-13-2017-mqd32',
            'macbook-pro-13-2017',
            'macbook-pro-15-retina-mid-2012',
            'macbook-pro-retina-early-2015',
            'surface-laptop-4-amd-ryzen-5-4680u-8gb-ssd-128gb-amd-radeon-graphics-135-3k-touch-platinum-moi-1002368',
            'microsoft-surface-pro-7-plus-like-new',
            'hp-omnibook-x-flip-14-fm0088tu-bz7q2pa',
            'hp-omnibook-7-14-fr0027tu-c1mn1pa',
            'msi-modern-14-b11mou-460vn',
        ];

        $g2Slugs = [
            'laptop-asus-vivobook-s16-m3607ha-sh186w',
            'asus-rog-strix-g16-g614ph-rv176w',
            'asus-rog-strix-g16-g614pm-ts147w',
            'asus-rog-strix-g16-g614pp-ts112w',
            'asus-rog-strix-g16-g614ph-ts118w',
            'asus-zenbook-14-oled-ux3405ca-st1713w',
            'laptop-asus-expertbook-p3-g1-p3606ccap-u516w',
            'asus-expertbook-p3-g1-p3406ccap-u516s8w',
            'laptop-asus-expertbook-p1-p1503cvay-716d4-50w',
            'laptop-asus-expertbook-p1-p1503cvay-508d4256-50w',
            'laptop-asus-expertbook-p1-p1503cvay-516d4-63ws',
            'laptop-asus-expertbook-p1-p1503cvay-716d4-63ws',
            'asus-vivobook-go-14-e1404fa-eb012w',
            'asus-vivobook-15-x1504ma-bq1335w',
            'asus-vivobook-15-x1504ma-bq1336w',
            'dell-precision-7730',
            'dell-precision-5560-like-new',
            'dell-16-dc16251-moi-100',
            'dell-latitude-5520-like-new',
            'laptop-dell-14-dc14250-dc4c5375w1',
            'dell-precision-7530',
            'moi-100-dell-pro-15-essential-pv15250-core-3-100u-ram-8gb-ssd-512gb',
            'dell-latitude-7440-2023-like-new',
            'dell-latitude-5530-i5-1235u',
            'lenovo-thinkpad-e14-gen-7-21t9001yva',
            'lenovo-thinkpad-t14-gen-2-like-new',
            'lenovo-v15-g5-irl-83hf00bsva',
            'lenovo-thinkpad-t14-gen-1',
            'lenovo-thinkpad-e16-gen-3-21tf002lva-intel',
            'lenovo-thinkpad-t14s-gen-6-21qx00leva-intel',
            'lenovo-v15-g5-irl-83hf00byvn',
            'lenovo-thinkpad-e14-gen-7-21sx00bjva',
            'lenovo-thinkpad-e14-gen-7-21sx00bkva',
            'lenovo-thinkpad-e16-gen-3-21tf002uvn-intel',
            'laptop-lenovo-thinkbook-16-g9-irl-21us008xva',
            'lenovo-thinkpad-t14-gen-6-21qg004eva-intel',
            'lenovo-thinkpad-e16-gen-3-21tf002sva-intel',
            'lenovo-thinkpad-t14-gen-6-21qc0000va-intel',
            'lenovo-thinkpad-x1-yoga-gen-7-like-new',
            'lenovo-thinkpad-x13-gen-6-21rk00amva',
            'laptop-lenovo-thinkpad-e14-gen-8-21y8002avn',
            'lenovo-ideapad-slim-5-14agp11-83s1006rvn',
            'lenovo-loq-15irh11e-83y9003wvn',
            'laptop-lenovo-ideapad-slim-3-16iph11-83us0040vn',
            'hp-omnibook-5-ai-16-af1048tu-bz7q9pa',
            'hp-omnibook-x-flip-14-fk0082au-bz7n8pa',
            'hp-omnibook-7-14-fr0033tu-c1mn2pa',
            'hp-omnibook-7-14-fs0043tu-c1mn3pa',
            'hp-elitebook-8-g1i-14-d85znat',
            'hp-omnibook-5-16-ag1069au-bz7t1pa',
            'hp-omnibook-7-aero-13-bg1085au-bz7u6pa',
            'laptop-hp-240r-g9-c40lfat',
            'hp-victus-15-fa2731tx-b85lnpa',
            'hp-omnibook-7-14-fs0032tu-c1nt8pa',
            'hp-omnibook-5-14-hm0040au-d72cvpa',
            'hp-omnibook-5-14-hm0039au-d72cwpa',
            'hp-victus-15-fa2751tx-dw5a2pa',
            'laptop-msi-cyborg-15-a13uc-2088vn',
            'gigabyte-gaming-a16-cmhi2vn893sh',
            'gigabyte-aero-x16-1vh93vnc94ah',
            'macbook-neo-13-a18-pro-mhfa4saa-like-new',
            'samsung-galaxy-book5-360-15-inch-2025',
        ];

        $g1ModelCodes = [
            'P3605CVA-PL0042W', 'G614PH-S5101W', 'G614PM-RV233W', 'P5405CSA-NZ0016W',
            'P1403CVA-C5H16-63WS', '21SR002HVA', '21SR002KVA', 'DW21SR002KVA',
            '21QA006JVN', '21US008YVN', '83HD005JVN', 'BZ7Q2PA', 'C1MN1PA', 'B11MOU-460VN',
        ];

        $g2ModelCodes = [
            'M3607HA-SH186W', 'G614PH-RV176W', 'G614PM-TS147W', 'G614PP-TS112W',
            'G614PH-TS118W', 'UX3405CA-ST1713W', 'P3606CCAP-U516W', 'P3406CCAP-U516S8W',
            'P1503CVAY-716D4-50W', 'P1503CVAY-508D4256-50W', 'P1503CVA-508D4256-50W',
            'P1503CVAY-516D4-63WS', 'P1503CVAY-716D4-63WS', 'E1404FA-EB012W',
            'X1504MA-BQ1335W', 'X1504MA-BQ1336W', 'DC4C5375W1', '21T9001YVA',
            '83HF00BSVA', '21SR002LVA', '21QX00LEVA', '83HF00BYVN', '21SX00BJVA',
            '21SX00BKVA', '21SR002UVN', '21US008XVA', '21QG004EVA', '21SR002SVN',
            '21QC0000VA', '21RK00AMVA', '21Y8002AVN', '83S1006RVN', '83Y9003WVN',
            '83US0040VN', 'BZ7Q9PA', 'BZ7N8PA', 'C1MN2PA', 'C1MN3PA', 'D85ZNAT',
            'BZ7T1PA', 'BZ7U6PA', 'C40LFAT', 'B85LNPA', 'C1NT8PA', 'D72CVPA',
            'D72CWPA', 'DW5A2PA', 'A13UC-2088VN', 'CMHI2VN893SH',
        ];

        $campDef = HomeDealsStore::defaults()['campaign_strip'];
        $g1Codes = $this->resolveOverlayCodes($campDef['group1_ids'] ?? [], $g1Slugs, $g1ModelCodes);
        $g2Codes = array_values(array_diff(
            $this->resolveOverlayCodes($campDef['group2_ids'] ?? [], $g2Slugs, $g2ModelCodes),
            $g1Codes
        ));

        $now = date('Y-m-d H:i:s');
        $xmasFrame = '/templates/laptopre/assets/images/xmas/frame.png';
        $xmasBadge = '/templates/laptopre/assets/images/xmas/badge.png';

        $rows = [
            [
                'name'                 => 'SALE GIÁNG SINH 2026 — Giảm trực tiếp 1.000.000₫',
                'frame_image'          => $xmasFrame,
                'badge_image'          => $xmasBadge,
                'product_codes'        => implode("\n", $g1Codes),
                'privilege_title'      => 'ĐẶC QUYỀN SALE GIÁNG SINH — GIẢM TRỰC TIẾP 1.000.000₫:',
                'privilege_title_en'   => 'CHRISTMAS SALE PRIVILEGE — DIRECT 1,000,000 VND OFF:',
                'privilege_content'    => "Giảm trực tiếp 1.000.000₫ trên giá bán sản phẩm thuộc danh sách đặc biệt.\nTặng bộ quà Laptop: Balo chống sốc + Chuột không dây + Bàn di chuột.\nHưởng đồng thời đặc quyền Thu cũ đổi mới & Mua kèm nâng cấp RAM/SSD/Màn hình giá ưu đãi.",
                'privilege_content_en' => "Direct 1,000,000 VND discount on eligible Christmas campaign models.\nComplimentary gift bundle: Shockproof backpack + Wireless mouse + Mousepad.\nStackable with Trade-In & discounted RAM/SSD/Monitor add-on upgrades.",
                'privilege_note'       => 'Chương trình Giáng Sinh Rộn Ràng (đến hết 27/12/2026)',
                'privilege_note_en'    => 'Merry Christmas Mega Sale (valid through Dec 27, 2026)',
                'register_url'         => null,
                'detail_url'           => '/cau-hoi-thuong-gap/dai-tiec-sale-giang-sinh-san-deal-hot-tiet-kiem-den-1000000d',
                'priority'             => 18,
                'is_active'            => 1,
                'start_at'             => '2026-12-14 00:00:00',
                'end_at'               => '2026-12-27 23:59:59',
                'updated_at'           => $now,
            ],
            [
                'name'                 => 'SALE GIÁNG SINH 2026 — Giảm 5% (Tối đa 500.000₫)',
                'frame_image'          => $xmasFrame,
                'badge_image'          => $xmasBadge,
                'product_codes'        => implode("\n", $g2Codes),
                'privilege_title'      => 'ĐẶC QUYỀN SALE GIÁNG SINH — GIẢM 5% (TỐI ĐA 500.000₫):',
                'privilege_title_en'   => 'CHRISTMAS SALE PRIVILEGE — 5% OFF (UP TO 500,000 VND):',
                'privilege_content'    => "Giảm ngay 5% (tối đa 500.000₫) cho Laptop thuộc danh sách ưu đãi Giáng Sinh.\nTặng bộ quà Laptop: Balo chống sốc + Chuột không dây + Bàn di chuột.\nHưởng đồng thời đặc quyền Thu cũ đổi mới & Mua kèm nâng cấp RAM/SSD/Màn hình giá ưu đãi.",
                'privilege_content_en' => "Instant 5% discount (up to 500,000 VND) on eligible Christmas laptops.\nComplimentary gift bundle: Shockproof backpack + Wireless mouse + Mousepad.\nStackable with Trade-In & discounted RAM/SSD/Monitor add-on upgrades.",
                'privilege_note'       => 'Chương trình Giáng Sinh Rộn Ràng (đến hết 27/12/2026)',
                'privilege_note_en'    => 'Merry Christmas Mega Sale (valid through Dec 27, 2026)',
                'register_url'         => null,
                'detail_url'           => '/cau-hoi-thuong-gap/dai-tiec-sale-giang-sinh-san-deal-hot-tiet-kiem-den-1000000d',
                'priority'             => 16,
                'is_active'            => 1,
                'start_at'             => '2026-12-14 00:00:00',
                'end_at'               => '2026-12-27 23:59:59',
                'updated_at'           => $now,
            ],
        ];

        foreach ($rows as $row) {
            $existing = DB::table('product_promo_overlays')->where('name', $row['name'])->first();
            if ($existing) {
                DB::table('product_promo_overlays')->where('id', $existing->id)->update($row);
            } else {
                $row['created_at'] = $now;
                DB::table('product_promo_overlays')->insert($row);
            }
        }

        ProductOverlayResolver::flushCache();
    }

    public function down()
    {
        if (Schema::hasTable('product_promo_overlays')) {
            DB::table('product_promo_overlays')
                ->whereIn('name', [
                    'SALE GIÁNG SINH 2026 — Giảm trực tiếp 1.000.000₫',
                    'SALE GIÁNG SINH 2026 — Giảm 5% (Tối đa 500.000₫)',
                ])
                ->delete();
            ProductOverlayResolver::flushCache();
        }
    }

    /**
     * Tổng hợp mã SKU & slug chính xác trên DB hiện tại (loại bỏ mã quá ngắn < 6 ký tự hoặc chuỗi rác).
     *
     * @param  array  $productIds
     * @param  array  $slugs
     * @param  array  $modelCodes
     * @return array
     */
    protected function resolveOverlayCodes(array $productIds, array $slugs, array $modelCodes)
    {
        $blockedGeneric = ['LAPTOP', 'MACBOOK', 'LENOVO', 'SURFACE-LAPTOP-4'];
        $codes = [];

        foreach (array_merge($modelCodes, $slugs) as $item) {
            $clean = strtoupper(trim((string) $item));
            if (strlen($clean) >= 6 && strpos($clean, 'HTTP') === false && !in_array($clean, $blockedGeneric, true)) {
                $codes[$clean] = $clean;
            }
        }

        try {
            if (Schema::hasTable('configs') && Schema::hasTable('colors') && Schema::hasTable('products')) {
                $dbRows = DB::table('configs')
                    ->join('colors', 'colors.id', '=', 'configs.color_id')
                    ->join('products', 'products.id', '=', 'colors.product_id')
                    ->where(function ($q) use ($productIds, $slugs) {
                        if (!empty($productIds)) {
                            $q->whereIn('products.id', $productIds);
                        }
                        if (!empty($slugs)) {
                            $q->orWhereIn('products.slug', $slugs)
                              ->orWhereIn('configs.slug', $slugs);
                        }
                    })
                    ->select('products.slug as pslug', 'configs.masanpham')
                    ->get();

                foreach ($dbRows as $r) {
                    foreach (preg_split('/[\r\n,;]+/', (string) $r->masanpham) as $rawSku) {
                        $sku = strtoupper(trim((string) $rawSku));
                        if (strlen($sku) >= 6 && strpos($sku, 'HTTP') === false && !in_array($sku, $blockedGeneric, true)) {
                            $codes[$sku] = $sku;
                        }
                    }
                    $ps = strtoupper(trim((string) $r->pslug));
                    if (strlen($ps) >= 6 && strpos($ps, 'HTTP') === false && !in_array($ps, $blockedGeneric, true)) {
                        $codes[$ps] = $ps;
                    }
                }
            }
        } catch (\Throwable $e) {
            // Giữ danh sách modelCodes + slugs mặc định nếu bảng chưa sẵn sàng
        }

        return array_values($codes);
    }
}
