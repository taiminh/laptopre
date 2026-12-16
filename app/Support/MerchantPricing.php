<?php

namespace App\Support;

use App\Model\NoGift;
use App\Model\Promotion;
use Illuminate\Support\Facades\Cache;

/**
 * Logic tính giá đồng nhất giữa trang chi tiết, Schema JSON-LD và Google Merchant XML.
 * - good_price == 0: hiển thị full giá ($config->price_promotion ?: $config->price), không trừ mã giảm giá.
 * - good_price == 1: trừ tối đa 1 mã Promotion mặc định + 1 mã không lấy quà (NoGift) nếu có.
 */
class MerchantPricing
{
    private static $cachedNoGiftAmount = null;
    private static $cachedTargetedPromos = null;

    public static function flushCache(): void
    {
        self::$cachedNoGiftAmount = null;
        self::$cachedTargetedPromos = null;
        try {
            Cache::forget('default_no_gift_amount_v1');
            Cache::forget('merchant_targeted_promos_v1');
            Cache::forget('merchant_targeted_promos_v2');
        } catch (\Throwable $e) {
            // ignore cache driver errors
        }
    }

    public static function defaultNoGiftAmount(): int
    {
        if (self::$cachedNoGiftAmount === null) {
            try {
                self::$cachedNoGiftAmount = (int) Cache::remember('default_no_gift_amount_v1', 3600, function () {
                    $first = NoGift::orderBy('id', 'asc')->first();
                    return $first ? max(0, (int) $first->price) : 0;
                });
            } catch (\Throwable $e) {
                $first = NoGift::orderBy('id', 'asc')->first();
                self::$cachedNoGiftAmount = $first ? max(0, (int) $first->price) : 0;
            }
        }
        return self::$cachedNoGiftAmount;
    }

    /**
     * Load 1 lần các Promotion upsale=0 có gán riêng theo product_arr (tránh N+1 FIND_IN_SET trong feed).
     */
    public static function configTargetedPromotions()
    {
        if (self::$cachedTargetedPromos === null) {
            $loadTargeted = function () {
                return Promotion::where('upsale', 0)
                    ->whereNotNull('product_arr')
                    ->where('product_arr', '!=', '')
                    ->orderBy('id', 'asc')
                    ->get()
                    ->map(function ($p) {
                        $cleanStr = str_replace([';', ' ', "\r", "\n"], [',', '', '', ''], (string) $p->product_arr);
                        $ids = array_filter(array_map('intval', explode(',', $cleanStr)));
                        $p->_config_id_map = array_flip($ids);
                        return $p;
                    });
            };
            try {
                self::$cachedTargetedPromos = Cache::remember('merchant_targeted_promos_v2', 600, $loadTargeted);
            } catch (\Throwable $e) {
                self::$cachedTargetedPromos = $loadTargeted();
            }
        }
        return self::$cachedTargetedPromos;
    }

    /**
     * Tính bảng giá cho 1 config + product:
     * ['base' => int, 'sale' => ?int, 'effective' => int, 'promo_discount' => int, 'gift_discount' => int, 'total_discount' => int]
     */
    public static function calculate($config, $product, $targetedPromos = null, ?int $noGiftAmount = null): array
    {
        $targetedPromos = $targetedPromos !== null ? $targetedPromos : self::configTargetedPromotions();
        $cid = (int) ($config->id ?? 0);
        $matchedTargeted = collect();
        if ($cid > 0) {
            foreach ($targetedPromos as $tp) {
                if (isset($tp->_config_id_map[$cid])) {
                    $matchedTargeted->push($tp);
                }
            }
        }

        $prodPromos   = ($product && isset($product->promotion)) ? $product->promotion : collect();
        $mergedPromos = $matchedTargeted->concat($prodPromos)->unique('id')->values();
        $promoCount   = $mergedPromos->count();

        $basePrice = (int) round(($config->price_promotion ?? 0) > 0 ? $config->price_promotion : ($config->price ?? 0));
        if ($basePrice <= 0) {
            return [
                'base'           => 0,
                'sale'           => null,
                'effective'      => 0,
                'promo_discount' => 0,
                'gift_discount'  => 0,
                'total_discount' => 0,
                'promo_count'    => $promoCount,
            ];
        }

        if ((int) ($config->good_price ?? 1) === 0) {
            return [
                'base'           => $basePrice,
                'sale'           => null,
                'effective'      => $basePrice,
                'promo_discount' => 0,
                'gift_discount'  => 0,
                'total_discount' => 0,
                'promo_count'    => $promoCount,
            ];
        }

        $noGiftAmount = $noGiftAmount !== null ? $noGiftAmount : self::defaultNoGiftAmount();

        $promoDiscount = 0;
        $firstPromo    = $mergedPromos->first();
        if ($firstPromo) {
            $promoDiscount = self::computePromoDiscount($firstPromo, $basePrice);
        }

        $giftDiscount = 0;
        if (
            $product &&
            ($product->type ?? '') === 'laptop' &&
            isset($product->gift) &&
            $product->gift->count() > 0 &&
            $noGiftAmount > 0
        ) {
            $giftDiscount = $noGiftAmount;
        }

        $totalDiscount = max(0, $promoDiscount + $giftDiscount);
        if ($totalDiscount <= 0 || $totalDiscount >= $basePrice) {
            return [
                'base'           => $basePrice,
                'sale'           => null,
                'effective'      => $basePrice,
                'promo_discount' => 0,
                'gift_discount'  => 0,
                'total_discount' => 0,
                'promo_count'    => $promoCount,
            ];
        }

        $salePrice = $basePrice - $totalDiscount;
        return [
            'base'           => $basePrice,
            'sale'           => $salePrice,
            'effective'      => $salePrice,
            'promo_discount' => $promoDiscount,
            'gift_discount'  => $giftDiscount,
            'total_discount' => $totalDiscount,
            'promo_count'    => $promoCount,
        ];
    }

    public static function computePromoDiscount($promo, int $basePrice): int
    {
        $maxDiscount = (int) ($promo->price ?? 0);
        $percent     = (float) ($promo->percent ?? 0);
        if ($percent > 0 && $basePrice > 0) {
            $calc = (int) round($basePrice * ($percent / 100));
            return ($maxDiscount > 0 && $calc > $maxDiscount) ? $maxDiscount : $calc;
        }
        return max(0, $maxDiscount);
    }

    /**
     * Làm sạch mô tả & chèn fallback từ thông số nếu mô tả quá ngắn/trống (dùng trong feed XML).
     */
    public static function cleanFeedDescription($product, $config, string $fallbackTitle): string
    {
        $desc = html_entity_decode(strip_tags((string) ($product->description ?? '')), ENT_QUOTES, 'UTF-8');
        $desc = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string) $desc);
        $desc = trim(preg_replace('/\s+/', ' ', $desc));
        if (mb_strlen($desc) < 50) {
            $specs = array_filter([
                $fallbackTitle,
                $config->short_param ?? null,
                $product->config_public_1 ?? null,
                $product->config_public_2 ?? null,
                $product->config_public_3 ?? null,
                $product->config_public_4 ?? null,
                $product->config_public_5 ?? null,
            ]);
            $specText = trim(html_entity_decode(strip_tags(implode(' - ', $specs)), ENT_QUOTES, 'UTF-8'));
            $desc = $desc !== '' ? ($desc . '. ' . $specText) : $specText;
            if (mb_strlen($desc) < 50) {
                $desc .= ' - Bảo hành chính hãng, hỗ trợ kỹ thuật trọn đời tại Thanh Hương Technology.';
            }
        }
        $desc = str_replace(']]>', ']]&gt;', $desc);
        return \Illuminate\Support\Str::limit($desc, 4900, '...');
    }
}
