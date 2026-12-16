<?php

namespace App\Http\Controllers\Laptop;

use App\Http\Controllers\Controller;
use App\Model\BranchMarket;
use App\Model\City;
use App\Model\Config;
use App\Model\District;
use Illuminate\Http\Request;
use App\Model\Product;
use App\Model\Promotion;
use App\Model\NoGift;
use App\Model\StoreCustomer;
use App\Model\Upsale;
use Gloudemans\Shoppingcart\Facades\Cart;

class CartController extends Controller
{

	// show gio hang ss
	public function show()
	{
		$listCity = City::orderBy('name')->get();
		$promotions = Promotion::all();
		$currentCustomer = StoreCustomer::currentFromSession();

		$selectedCityId = (int) old('city_id', 0);
		$selectedDistrictId = (int) old('district_id', 0);
		$prefillDistricts = collect();

		if ($selectedCityId > 0) {
			$prefillDistricts = District::where('city_id', $selectedCityId)->orderBy('name')->get();
		} elseif ($currentCustomer) {
			$matched = StoreCustomer::matchCityAndDistrict($currentCustomer->city, $currentCustomer->district);
			$selectedCityId = (int) ($matched['city_id'] ?? 0);
			$selectedDistrictId = (int) ($matched['district_id'] ?? 0);
			$prefillDistricts = $matched['districts'] ?? collect();
		}

		$voucherSvc = app(\App\Services\VoucherService::class);
		$isEnCart = function_exists('current_locale') && current_locale() === 'en';
		if ($currentCustomer) {
			$voucherSvc->grantZaloWelcomeVouchers($currentCustomer);
		}
		$voucherData = $voucherSvc->getCheckoutSuggestions(Cart::content(), $currentCustomer, $isEnCart);

		$appliedVoucherCode = (string) session()->get('voucher_code', '');
		$appliedVoucherDiscount = 0;
		if ($appliedVoucherCode !== '' && Cart::count() > 0) {
			$recheck = $voucherSvc->validateCodeForCart($appliedVoucherCode, Cart::content(), $currentCustomer, $isEnCart);
			if ($recheck['ok']) {
				$appliedVoucherDiscount = (int) $recheck['discount_amount'];
				session()->put('voucher_discount', $appliedVoucherDiscount);
			} else {
				$appliedVoucherCode = '';
				session()->forget(['voucher_code', 'voucher_discount']);
			}
		}

		return view('laptop.cart.index', compact(
			'listCity',
			'promotions',
			'currentCustomer',
			'selectedCityId',
			'selectedDistrictId',
			'prefillDistricts',
			'voucherData',
			'appliedVoucherCode',
			'appliedVoucherDiscount'
		));
	}

	public function checkVoucher(Request $request)
	{
		$code = strtoupper(trim((string) $request->input('code', '')));
		$isEn = (function_exists('current_locale') && current_locale() === 'en') || $request->input('locale') === 'en';

		if (Cart::count() === 0) {
			session()->forget(['voucher_code', 'voucher_discount']);
			return response()->json([
				'success'  => false,
				'discount' => 0,
				'message'  => $isEn ? 'Your cart is empty.' : 'Giỏ hàng của bạn đang trống.',
			]);
		}

		$currentCustomer = StoreCustomer::currentFromSession();
		$voucherSvc = app(\App\Services\VoucherService::class);
		$result = $voucherSvc->validateCodeForCart($code, Cart::content(), $currentCustomer, $isEn, $request->input('phone'));

		if ($result['ok']) {
			session()->put('voucher_code', strtoupper(trim($result['voucher']->code)));
			session()->put('voucher_discount', (int) $result['discount_amount']);
			return response()->json([
				'success'  => true,
				'code'     => strtoupper(trim($result['voucher']->code)),
				'discount' => (int) $result['discount_amount'],
				'message'  => $isEn
					? ('Applied ' . $result['voucher']->code . ': -' . number_format($result['discount_amount'], 0, ',', '.') . '₫')
					: ('Đã áp dụng mã ' . $result['voucher']->code . ': giảm ngay ' . number_format($result['discount_amount'], 0, ',', '.') . '₫!'),
			]);
		}

		session()->forget(['voucher_code', 'voucher_discount']);
		return response()->json([
			'success'       => false,
			'discount'      => 0,
			'require_login' => !empty($result['evaluation']['require_login']),
			'message'       => $result['message'] ?: ($isEn ? 'Voucher cannot be applied to this order.' : 'Mã giảm giá không đủ điều kiện áp dụng.'),
		]);
	}

	public function removeVoucher()
	{
		session()->forget(['voucher_code', 'voucher_discount']);
		return response()->json(['success' => true, 'discount' => 0]);
	}

	public function buyNow(Request $request)
	{
		$mainId = (int) $request->main_config_id;
		$rawComboIds = $request->combo_ids ?? [];
		if (!is_array($rawComboIds)) {
			$rawComboIds = [$rawComboIds];
		}
		$comboIds = array_values(array_unique(array_filter(array_map('intval', $rawComboIds), function ($id) use ($mainId) {
			return $id > 0 && $id !== $mainId;
		})));

		$promoId = (int) ($request->promotion_id ?? 0);
		$noGiftId = $request->no_gift_value;

		// ==========================================
		// B2S HSSV - Lấy thông tin từ request
		// ==========================================
		$b2sSbd = $request->input('b2s_sbd', '');
		$b2sDiem = $request->input('b2s_diem', '');

		$allIds = array_merge([$mainId], $comboIds);
		$configs = Config::with(['color.product.parameter', 'color.product.promotion', 'color.product.products'])
			->whereIn('id', $allIds)
			->get()
			->keyBy('id');

		// ==========================================
		// 1. XỬ LÝ MÁY CHÍNH VÀ CÁC ƯU ĐÃI TRỪ TIỀN
		// ==========================================
		$mainConfig = $configs->get($mainId);
		if (!$mainConfig || !$mainConfig->color || !$mainConfig->color->product) {
			return response()->json([
				'success' => false,
				'message' => 'Không tìm thấy cấu hình sản phẩm chính.'
			], 404);
		}

		$mainProduct = $mainConfig->color->product;

		// Giá bán đang niêm yết (ưu tiên giá khuyến mãi -> giá gốc cấu hình -> min_price)
		$basePrice = (int) ($mainConfig->price_promotion ?: ($mainConfig->price ?: $mainProduct->min_price));
		$discountAmount = 0; // Tổng tiền được trừ thêm
		$noGiftData = null;

		if ((int) ($mainConfig->good_price ?? 1) !== 0) {
			if ($noGiftId > 0 && $mainProduct->type === 'laptop') {
				$noGiftData = NoGift::find($noGiftId);
				if ($noGiftData && $noGiftData->price > 0) {
					$discountAmount += (int) $noGiftData->price;
				}
			}

			// B. Kiểm tra Khuyến mãi (cả từ pivot product_promotion và Promotion gán theo product_arr)
			if ($promoId > 0) {
				$appliedPromo = $mainProduct->promotion ? $mainProduct->promotion->where('id', $promoId)->first() : null;
				if (!$appliedPromo) {
					$appliedPromo = Promotion::where('upsale', 0)
						->where('id', $promoId)
						->whereRaw('FIND_IN_SET(?, product_arr)', [$mainConfig->id])
						->first();
				}
				if ($appliedPromo) {
					$discountAmount += \App\Support\MerchantPricing::computePromoDiscount($appliedPromo, $basePrice);
				}
			}
		}

		// C. Chốt giá cuối cùng đưa vào Giỏ
		$finalPrice = max(0, $basePrice - $discountAmount);

		Cart::add([
			'id'      => $mainProduct->id,
			'name'    => $mainProduct->name,
			'qty'     => 1,
			'price'   => $finalPrice,
			'options' => [
				'price_origin'    => (int) ($mainConfig->price ?: $basePrice),
				'price_base'      => $basePrice,
				'discount_amount' => $discountAmount,
				'image'           => $mainProduct->picture,
				'config'          => $mainConfig->id,
				'color'           => $mainConfig->color,
				'slug'            => $mainConfig->slug ?: $mainProduct->slug,
				'product_type'    => $mainProduct->type,
				'promotion_id'    => $promoId,
				'no_gift_value'   => $noGiftId,
				'no_gift_title'   => $noGiftData ? $noGiftData->title : null,
				'is_combo'        => false,
				// B2S HSSV
				'b2s_sbd'         => $b2sSbd,
				'b2s_diem'        => $b2sDiem
			]
		]);

		// ==========================================
		// 2. XỬ LÝ HÀNG MUA KÈM (UPSALE MỚI + FALLBACK PIVOT CŨ)
		// ==========================================
		$applicableUpsales = !empty($comboIds)
			? Upsale::getUpsalesForProduct($mainProduct, $mainConfig->id)->keyBy('config_id')
			: collect();

		foreach ($comboIds as $cId) {
			$comboConfig = $configs->get($cId);
			if (!$comboConfig || !$comboConfig->color || !$comboConfig->color->product) {
				continue;
			}

			$cProduct = $comboConfig->color->product;
			$matchedUpsale = $applicableUpsales->get($cId);

			if ($matchedUpsale) {
				// Ưu tiên tính giá & mức giảm trực tiếp từ bảng upsales (Server-side Source of Truth)
				$cBasePrice      = (int) $matchedUpsale->origin_price;
				$cFinalPrice     = (int) $matchedUpsale->calculated_upsale_price;
				$cDiscountAmount = max(0, $cBasePrice - $cFinalPrice);
				$cOriginPrice    = max((int) ($comboConfig->price ?: 0), $cBasePrice);
			} else {
				// Tương thích ngược với bảng pivot mua kèm cũ (nếu có)
				$cBasePrice = (int) ($comboConfig->price_promotion ?: ($comboConfig->price ?: $cProduct->min_price));
				$cDiscountAmount = 0;
				$relatedProd = $mainProduct->products ? $mainProduct->products->where('id', $cProduct->id)->first() : null;
				if ($relatedProd && $relatedProd->pivot && $relatedProd->pivot->discount) {
					$cDiscountAmount = (int) $relatedProd->pivot->discount;
				}
				$cFinalPrice  = max(0, $cBasePrice - $cDiscountAmount);
				$cOriginPrice = max((int) ($comboConfig->price ?: 0), $cBasePrice);
			}

			$displayComboName = trim($comboConfig->name ?: $cProduct->name);

			Cart::add([
				'id'      => $cProduct->id,
				'name'    => $displayComboName . ' (Mua kèm)',
				'qty'     => 1,
				'price'   => $cFinalPrice,
				'options' => [
					'price_origin'    => $cOriginPrice,
					'price_base'      => $cBasePrice,
					'discount_amount' => $cDiscountAmount,
					'image'           => $cProduct->picture,
					'config'          => $comboConfig->id,
					'color'           => $comboConfig->color,
					'slug'            => $comboConfig->slug ?: $cProduct->slug,
					'product_type'    => $cProduct->type,
					'upsale_id'       => $matchedUpsale ? $matchedUpsale->id : null,
					'is_combo'        => true
				]
			]);
		}

		$redirectUrl = function_exists('locale_url')
			? locale_url(route('laptop.cart.index', [], false))
			: route('laptop.cart.index');

		return response()->json([
			'success'      => true,
			'total_items'  => Cart::count(),
			'redirect_url' => $redirectUrl
		]);
	}

	// Cập nhật giỏ hàng ss
	public function update(Request $request)
	{
		$rowId = $request->rowId;
		$qty = (int) $request->qty;

		// 1. Trường hợp số lượng = 0 thì Xóa
		if ($qty <= 0) {
			Cart::remove($rowId);
			return response()->json(['success' => true]);
		}

		$cart = Cart::content();
		$itemToUpdate = $cart->get($rowId);

		if (!$itemToUpdate) {
			return response()->json(['success' => false, 'message' => 'Sản phẩm không tồn tại trong giỏ hàng.']);
		}

		// ===============================================
		// LOGIC CHECK RÀNG BUỘC SỐ LƯỢNG MÁY CHÍNH VÀ COMBO
		// ===============================================
		
		// Nếu Item đang cập nhật là COMBO
		if (isset($itemToUpdate->options['is_combo']) && $itemToUpdate->options['is_combo'] == true) {
			
			$parentQty = 0;
			$lastMainQty = 0;
			
			// Duyệt giỏ hàng từ trên xuống để tìm Máy Chính của Combo này
			foreach ($cart as $id => $item) {
				if (!isset($item->options['is_combo']) || $item->options['is_combo'] == false) {
					$lastMainQty = $item->qty; // Ghi nhớ số lượng của Máy chính gần nhất
				}
				if ($id === $rowId) {
					$parentQty = $lastMainQty; // Đã tìm thấy Máy chính của thằng Combo này
					break;
				}
			}

			// CHECK: Combo không được nhiều hơn Máy chính
			if ($qty > $parentQty) {
				return response()->json([
					'success' => false,
					'message' => 'Lỗi: Số lượng sản phẩm mua kèm ưu đãi không được vượt quá số lượng Máy chính (' . $parentQty . ' máy).'
				], 400); 
			}

			// Đủ điều kiện -> Cập nhật
			Cart::update($rowId, $qty);
			return response()->json(['success' => true]);

		} 
		// Nếu Item đang cập nhật là MÁY CHÍNH
		else {
			// Cập nhật Máy chính trước
			Cart::update($rowId, $qty);

			// Quét tiếp phần còn lại của giỏ hàng để TỰ ĐỘNG ÉP SỐ LƯỢNG COMBO giảm theo
			$isCurrentMain = false;
			foreach ($cart as $id => $item) {
				if ($id === $rowId) {
					$isCurrentMain = true; // Bắt đầu đánh dấu từ vị trí máy chính này
					continue;
				}
				if ($isCurrentMain) {
					if (isset($item->options['is_combo']) && $item->options['is_combo'] == true) {
						// Nếu Combo đang nhiều hơn số lượng máy chính mới -> Ép nó giảm xuống bằng
						if ($item->qty > $qty) {
							Cart::update($id, $qty); 
						}
					} else {
						// Đụng trúng Máy chính tiếp theo -> Dừng lại (Vì đã hết scope của Máy chính hiện tại)
						break;
					}
				}
			}

			return response()->json(['success' => true]);
		}
	}

	function remove($rowId)
	{
		$cart = Cart::content();
		$target = $cart->get($rowId);

		if ($target) {
			$isMain = empty($target->options['is_combo']);
			$comboRowIdsToRemove = [];

			// Nếu xóa máy chính, tự động gỡ các sản phẩm mua kèm ưu đãi thuộc máy chính đó
			if ($isMain) {
				$foundMain = false;
				foreach ($cart as $id => $item) {
					if ($id === $rowId) {
						$foundMain = true;
						continue;
					}
					if ($foundMain) {
						if (!empty($item->options['is_combo'])) {
							$comboRowIdsToRemove[] = $id;
						} else {
							break;
						}
					}
				}
			}

			Cart::remove($rowId);
			foreach ($comboRowIdsToRemove as $cRowId) {
				Cart::remove($cRowId);
			}
		}

		$redirectUrl = function_exists('locale_url')
			? locale_url(route('laptop.cart.index', [], false))
			: route('laptop.cart.index');

		return redirect()->to($redirectUrl);
	}
}