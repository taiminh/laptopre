<?php

namespace App\Http\Controllers\Laptop;

use App\Http\Controllers\Controller;
use App\Model\BranchMarket;
use App\Model\City;
use App\Model\Config;
use App\Model\ConfigOrder;
use App\Model\District;
use App\Model\Order;
use App\Model\Product;
use App\Model\Upsale;
use App\Model\Ward;
use App\Model\StoreCustomer;
use App\Model\StoreOrder;
use App\Model\StoreOrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Mail\OrderSuccessMail;
use Illuminate\Support\Facades\Mail;

class InstallmentController extends Controller
{
	public function index($slug, $idConfig)
	{
		$config = Config::find($idConfig);
		if($config && $config->color && $config->color->count()){
		    $product = $config->color->product;
		}else{
		   return redirect()->route('laptop.laptop.index'); 
		}
		
        
		$listCity = City::orderBy('name')->get();

		$list_branch_market = BranchMarket::all();

		return view('laptop.cart.tragop', compact('product', 'config', 'listCity', 'list_branch_market'));
	}

	public function add(Request $request, $idConfig)
	{
		$request->validate([
			'name'           => 'required|string|max:255',
			'phone_number'   => 'required|string|max:20',
			'email'          => 'nullable|email|max:255',
			'prepay_percent' => 'nullable|numeric|min:0|max:100',
			'month'          => 'nullable|integer|min:1|max:36',
		]);

		DB::beginTransaction();

		try {
			$config = Config::with('color.product')->findOrFail($idConfig);
			$product = $config->color->product;

			$originalPrice = $config->price_promotion ?? $config->price;
			$basePrice = $originalPrice;
			$promoDetailStr = null;

			// Trừ đổi quà
			if ($request->no_gift_value == '300000') {
				$basePrice -= 300000;
			}

			// Trừ khuyến mãi
			if ($request->promotion_id > 0 && $product->promotion) {
				$selectedPromo = $product->promotion->where('id', $request->promotion_id)->first();
				if ($selectedPromo) {
					$promoAmt = $selectedPromo->price ?? 0; 
					$basePrice -= $promoAmt;
					$promoDetailStr = $selectedPromo->name;
				}
			}
			$basePrice = max(0, $basePrice);

			$totalBefore = $basePrice;
			$comboDiscountTotal = 0;
			$resolvedCombos = [];
			if ($request->has('combo_id') && is_array($request->combo_id)) {
				$comboIds = array_values(array_unique(array_filter(array_map('intval', $request->combo_id), function ($id) use ($config) {
					return $id > 0 && $id !== (int) $config->id;
				})));

				if (!empty($comboIds)) {
					$applicableUpsales = Upsale::getUpsalesForProduct($product, $config->id)->keyBy('config_id');
					$comboConfigs = Config::with('color.product')->whereIn('id', $comboIds)->get()->keyBy('id');

					foreach ($comboIds as $cId) {
						$cCfg = $comboConfigs->get($cId);
						if ($cCfg && $cCfg->color && $cCfg->color->product) {
							$cProd = $cCfg->color->product;
							$matchedUpsale = $applicableUpsales->get($cId);
							$cBasePrice = $matchedUpsale
								? (int) $matchedUpsale->origin_price
								: (int) ($cCfg->price_promotion ?: ($cCfg->price ?: $cProd->min_price));
							$cFinalPrice = $matchedUpsale
								? (int) $matchedUpsale->calculated_upsale_price
								: $cBasePrice;
							$cDisc = max(0, $cBasePrice - $cFinalPrice);

							$totalBefore += $cBasePrice;
							$comboDiscountTotal += $cDisc;
							$resolvedCombos[] = [
								'product_id' => $cProd->id,
								'config_id'  => $cCfg->id,
								'name'       => trim($cCfg->name ?: $cProd->name) . ' (Mua kèm)',
								'price'      => $cFinalPrice,
								'discount'   => $cDisc,
							];
						} else {
							// Tương thích ngược nếu combo_id truyền vào là Product.id cũ
							$legacyProd = Product::find($cId);
							if ($legacyProd) {
								$cPrice = (int) ($legacyProd->price_promotion ?? $legacyProd->price ?? $legacyProd->min_price ?? 0);
								$totalBefore += $cPrice;
								$resolvedCombos[] = [
									'product_id' => $legacyProd->id,
									'config_id'  => null,
									'name'       => $legacyProd->name . ' (Mua kèm)',
									'price'      => $cPrice,
									'discount'   => 0,
								];
							}
						}
					}
				}
			}
			$finalAmount = max(0, $totalBefore - $comboDiscountTotal);

			$prepayPercent = max(0, min(100, (float) ($request->prepay_percent ?? 30))); // Mặc định 30%
			$prepayAmount = ($basePrice * $prepayPercent) / 100;

			// Không tự ý ghi đè thông tin tài khoản khách hàng khác khi chưa xác thực OTP
			$cleanPhone = preg_replace('/[^0-9]/', '', (string) $request->phone_number);
			$customer = StoreCustomer::where('phone_number', $cleanPhone)->first();
			if (!$customer) {
				$customer = StoreCustomer::create([
					'phone_number' => $cleanPhone,
					'name'         => $request->name,
					'email'        => $request->email,
					'gender'       => $request->gender == 'Anh' ? 1 : 0,
				]);
			} elseif ((int) session('current_customer_id') === (int) $customer->id) {
				$customer->update([
					'name'   => $request->name ?: $customer->name,
					'email'  => $request->email ?: $customer->email,
					'gender' => $request->gender == 'Anh' ? 1 : 0,
				]);
			}

			// ==========================================
			// 5. ĐỊA CHỈ & HÌNH THỨC NHẬN (STORE_ORDERS)
			// ==========================================
			$shippingAddress = null;
			$pickupStoreName = null;

			if ($request->delivery_type == 'giao-hang') {
				// Chuẩn JSON theo DB
				$shippingAddress = json_encode([
					'city_id' => $request->city_id,
					'district_id' => $request->district_id,
					'address' => $request->address
				], JSON_UNESCAPED_UNICODE);
			} else {
				$market = BranchMarket::find($request->branch_id);
				$pickupStoreName = $market ? $market->name : 'Nhận tại cửa hàng';
			}

			$order = StoreOrder::create([
				'customer_id' => $customer->id,
				'total_amount' => $totalBefore,
				'discount_amount' => $comboDiscountTotal, 
				'final_amount' => $finalAmount, // Trả góp chốt cứng giá này
				'payment_method' => $request->payment ?? 'Mua Trả góp',
				
				// Data Trả góp
				'installment_provider_name' => $request->finance_provider ?? 'Công ty Tài chính', 
				'installment_term' => $request->month,
				'installment_prepay' => $prepayAmount,
				
				'delivery_type' => $request->delivery_type,
				'shipping_address' => $shippingAddress,
				'pickup_store_name' => $pickupStoreName,
				'note' => \App\Support\BranchCatalog::appendNote($request, $request->note),
				
				// Hóa đơn VAT
				'invoice_tax_code' => $request->tax_code,
				'invoice_company'  => $request->company_name,
				'invoice_address'  => $request->company_address,
				
				'status' => 0
			]);

			// ==========================================
			// 6. LƯU ITEMS VÀO ĐƠN (STORE_ORDER_ITEMS)
			// ==========================================
			// Xử lý Quà tặng
			$giftType = null;
			$giftDetail = null;

			if ($request->no_gift_value) {
				if ($request->no_gift_value == '300000') {
					$giftType = 'cash';
					$giftDetail = ['desc' => 'Giảm trực tiếp 300.000đ', 'value' => 300000];
				} elseif ($request->no_gift_value == 'phu_kien') {
					$giftType = 'voucher';
					$giftDetail = ['desc' => 'Voucher giảm 20% mua phụ kiện'];
				} elseif ($request->no_gift_value == 'ram_ssd') {
					$giftType = 'voucher';
					$giftDetail = ['desc' => 'Giảm 50% chi phí nâng cấp RAM/SSD'];
				}
			} else {
				if ($product->gift && $product->gift->count() > 0) {
					$giftType = 'physical';
					$gifts = [];
					foreach($product->gift as $g) { $gifts[] = $g->name; }
					$giftDetail = $gifts;
				}
			}

			// A. Lưu Máy Chính
			$mainItem = StoreOrderItem::create([
				'order_id' => $order->id,
				'product_id' => $product->id,
				'config_id' => $config->id,
				'product_name' => $product->name . ' (' . $config->name . ')',
				'qty' => 1,
				'price' => $basePrice,
				'is_combo' => 0,
				'promotion_detail' => $promoDetailStr,
				'gift_type' => $giftType,
				'gift_detail' => $giftDetail ? json_encode($giftDetail, JSON_UNESCAPED_UNICODE) : null,
			]);

			// B. Lưu Phụ Kiện / Sản phẩm mua kèm (Nếu có)
			foreach ($resolvedCombos as $combo) {
				StoreOrderItem::create([
					'order_id' => $order->id,
					'product_id' => $combo['product_id'],
					'config_id' => $combo['config_id'],
					'product_name' => $combo['name'],
					'qty' => 1,
					'price' => $combo['price'],
					'is_combo' => 1,
					'parent_product_id' => $mainItem->id, // Nối với ID máy chính
					'promotion_detail' => $combo['discount'] > 0
						? 'Ưu đãi mua kèm (Giảm ' . number_format($combo['discount'], 0, ',', '.') . 'đ)'
						: 'Giá mua kèm ưu đãi',
				]);
			}

			DB::commit();

			// KHÔNG tự động đăng nhập (Auto Login) vào session khách hàng khi chưa xác thực OTP
			// để ngăn chặn lỗ hổng chiếm quyền tài khoản qua số điện thoại người khác.

			// ==========================================
			// 8. ĐẨY DATA RA TRANG THÀNH CÔNG VÀ GỬI MAIL
			// ==========================================
			$list_items = StoreOrderItem::where('order_id', $order->id)->get();
			session()->put('success_order_data', [
				'order' => $order,
				'customer' => $customer,
				'items' => $list_items,
				'total_price' => number_format($order->final_amount, 0, ',', '.')
			]);

			// Gửi mail trong Try-Catch để lỡ server mail lag cũng không bị chết luồng
			try {
				if ($customer->email) {
					$mailData = [
						'name' => $customer->name,
						'phone_number' => $customer->phone_number,
						'type' => 'Trả góp ' . $request->month . ' tháng qua ' . ($request->finance_provider ?? 'Công ty tài chính'),
					];
					Mail::to($customer->email)->send(new OrderSuccessMail($mailData));
				}
			} catch (\Exception $e) {
				\Log::error('Lỗi gửi mail: ' . $e->getMessage());
			}

			return redirect()->route('laptop.cart.order-success');

		} catch (\Exception $e) {
			DB::rollBack();
			\Log::error('Lỗi tạo đơn trả góp: ' . $e->getMessage() . ' Dòng: ' . $e->getLine());
			return redirect()->back()->with('error', 'Có lỗi xảy ra trong quá trình đặt hàng. Vui lòng thử lại!');
		}
	}

	public function getDistrict(Request $request)
	{
		$list_district = District::where('city_id', '=', $request->idCity)->get();

		$result = '<option value="0">Chọn quận/ huyện</option>';

		foreach ($list_district as $district) {
			$result .= '<option value="' . $district->id . '">' . $district->name . '</option>';
		};
		return $result;
	}

	public function getWard(Request $request)
	{
		$list_ward = Ward::where('district_id', '=', $request->idDistrict)->get();
	    if($list_ward->count() == 0){
	        return false;
	    }
		$result = '<option value="">Chọn phường/ xã</option>';
		foreach ($list_ward as $ward) {
			$result .= '<option value="' . $ward->id . '">' . $ward->name . '</option>';
		};
		return $result;
	}

	public function installmentPercentage(Request $request)
	{
		// month
		$installmentPrice = '';
		$installmentPercentage = '';

		switch ($request->month) {
			case 4:
				$installmentPrice = ($request->price * 101) / 100;
				$installmentPercentage =  $installmentPrice - $request->price;
				break;
			case 6:
				$installmentPrice = ($request->price * 102) / 100;
				$installmentPercentage =  $installmentPrice - $request->price; // chenh lech
				break;
			case 9:
				$installmentPrice = ($request->price * 103) / 100;
				$installmentPercentage =  $installmentPrice - $request->price;
				break;
			case 12:
				$installmentPrice = ($request->price * 104) / 100;
				$installmentPercentage =  $installmentPrice - $request->price;
				break;
		}

		$feeRemaining = $request->percentagePrepay * $installmentPrice / 100;
		$payEachMonth = ($installmentPrice - $feeRemaining) / ($request->month);

		$result = [number_format($installmentPrice, 0, ',', '.'), number_format($installmentPercentage, 0, ',', '.'), number_format($feeRemaining, 0, ',', '.'), number_format($payEachMonth, 0, ',', '.')];
		return $result;
	}
}
