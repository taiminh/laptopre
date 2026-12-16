<?php

namespace App\Http\Controllers\Laptop;

use App\Model\ConfigOrder;
use App\Http\Controllers\Controller;
use App\Model\City;
use App\Model\Config;
use App\Model\District;
use App\Model\Order;
use App\Model\StoreCustomer;
use App\Model\StoreOrder;
use App\Model\StoreOrderItem;
use App\Model\BranchMarket;
use App\Model\NoGift;
use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use App\Http\Requests\InstallmentRequest;
use App\Mail\OrderSuccessMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use DB;

class OrderController extends Controller
{

	// them nhieu sp gio hang
	public function addListProduct(Request $request) 
	{
		if (Cart::count() == 0) {
			return redirect()->back()->with('error', 'Giỏ hàng của bạn đang trống!');
		}

		$request->validate([
			'name'         => 'required|string|max:255',
			'phone_number' => 'required|string|max:20',
			'email'        => 'nullable|email|max:255',
			'payment_bill' => 'nullable|file|mimes:jpeg,jpg,png,webp,pdf|max:5120',
		], [
			'name.required'         => 'Vui lòng nhập họ và tên.',
			'phone_number.required' => 'Vui lòng nhập số điện thoại.',
			'email.email'           => 'Email không đúng định dạng.',
			'payment_bill.mimes'    => 'Ảnh/chứng từ chuyển khoản chỉ chấp nhận định dạng JPG, PNG, WEBP hoặc PDF.',
			'payment_bill.max'      => 'Dung lượng file chứng từ không được vượt quá 5MB.',
		]);

		$totalBefore = 0;
		$totalDiscount = 0;

		foreach (Cart::content() as $item) {
			$basePrice = max(0, (float) ($item->options['price_base'] ?? $item->price));
			$itemDiscount = max(0, (float) ($item->options['discount_amount'] ?? 0));
			$qty = max(1, (int) $item->qty);
			$totalBefore += ($basePrice * $qty);
			$totalDiscount += min($itemDiscount, $basePrice) * $qty;
		}

		// Xác thực Voucher hoàn toàn trên Server (không tin số tiền lưu tạm phía client)
		$rawCouponCode = strtoupper(trim((string) (session()->get('voucher_code') ?: $request->input('voucher_code', ''))));
		$couponCode = null;
		$voucherDiscount = 0;
		$verifiedVoucher = null;
		if ($rawCouponCode !== '') {
			$loggedCustForVoucher = StoreCustomer::currentFromSession();
			$vCheck = app(\App\Services\VoucherService::class)->validateCodeForCart(
				$rawCouponCode,
				Cart::content(),
				$loggedCustForVoucher,
				false,
				$request->phone_number
			);
			if ($vCheck['ok'] && !empty($vCheck['voucher'])) {
				$verifiedVoucher = $vCheck['voucher'];
				$couponCode = strtoupper(trim($verifiedVoucher->code));
				$voucherDiscount = (int) $vCheck['discount_amount'];
			}
		}

		$totalDiscount += $voucherDiscount;

		// ==========================================
		// XỬ LÝ GIẢM GIÁ HSSV (Back to School) - TÍNH TOÁN HOÀN TOÀN TRÊN SERVER
		// Không tin tưởng giá trị b2s_discount / b2s_diem do client gửi lên
		// ==========================================
		$b2sSbd = preg_replace('/[^0-9]/', '', (string) $request->input('b2s_sbd', ''));
		$b2sResult = $this->calculateServerB2sDiscount($b2sSbd);
		$b2sDiscount = $b2sResult['discount'];
		$verifiedDiem = $b2sResult['score'];

		if ($b2sDiscount > 0) {
			$totalDiscount += $b2sDiscount;
			// Lưu vào note để admin biết
			if ($b2sResult['is_fixed']) {
				$hssvNote = "HSSV (Trợ giá): Giảm: " . number_format($b2sDiscount, 0, ',', '.') . "đ";
			} else {
				$diemText = $verifiedDiem !== null ? number_format($verifiedDiem, 2) : '';
				$hssvNote = "HSSV: SBD {$b2sSbd} | Điểm TB: {$diemText} | Giảm: " . number_format($b2sDiscount, 0, ',', '.') . "đ";
			}
			$request->merge(['note' => ($request->note ? $request->note . "\n" : '') . $hssvNote]);
		}
		// ==========================================

		$totalDiscount = min($totalDiscount, $totalBefore);
		$finalTotal = max(0, $totalBefore - $totalDiscount);

		DB::beginTransaction();

		try {
			// 1. ĐỊA CHỈ GIAO HÀNG / SIÊU THỊ
			$shippingAddress = null;
			$pickupStoreName = null;
			$cityName = null;
			$districtName = null;

			if ($request->delivery_type == 'giao-hang') {
				$cityObj = !empty($request->city_id) ? City::find((int) $request->city_id) : null;
				$districtObj = !empty($request->district_id) ? District::find((int) $request->district_id) : null;
				$cityName = $cityObj ? $cityObj->name : null;
				$districtName = $districtObj ? $districtObj->name : null;
				$shippingAddress = [
					'city_id'     => $request->city_id,
					'district_id' => $request->district_id,
					'address'     => $request->address,
				];
			} else {
				$market = BranchMarket::find($request->branch_id);
				$pickupStoreName = $market ? $market->name : 'Nhận tại cửa hàng';
			}

			$profilePatch = [
				'name'         => $request->name,
				'phone_number' => $request->phone_number,
				'email'        => $request->email,
				'address'      => $request->delivery_type == 'giao-hang' ? $request->address : null,
				'city'         => $cityName,
				'district'     => $districtName,
				'company'      => $request->company_name ?? null,
				'masothue'     => $request->tax_code ?? null,
			];

			// 2. XỬ LÝ KHÁCH HÀNG AN TOÀN & ĐỒNG BỘ THÔNG TIN CÒN THIẾU VÀO HỒ SƠ CÁ NHÂN
			$cleanPhone = StoreCustomer::normalizePhone((string) $request->phone_number);
			$loggedCustomer = StoreCustomer::currentFromSession(true);

			if ($loggedCustomer) {
				$customer = $loggedCustomer;
				$customer->syncMissingProfileFields($profilePatch);
			} else {
				$customer = StoreCustomer::findByPhoneFlexible($cleanPhone);
				if (!$customer) {
					$createPayload = StoreCustomer::filterExistingColumns([
						'phone_number' => $cleanPhone,
						'name'         => $request->name,
						'email'        => $request->email ?: null,
						'address'      => $request->delivery_type == 'giao-hang' ? ($request->address ?: null) : null,
						'city'         => $cityName,
						'district'     => $districtName,
						'company'      => $request->company_name ?: null,
						'masothue'     => $request->tax_code ?: null,
					]);
					$customer = StoreCustomer::create($createPayload);
				} elseif (empty($customer->zalo_id) && empty($customer->google_id) && empty($customer->password)) {
					$customer->syncMissingProfileFields($profilePatch);
				}
			}

			$filename = '';
			if ($request->hasFile('payment_bill')) {
				$file = $request->file('payment_bill');
				$allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
				$ext = strtolower((string) $file->extension());
				if (!in_array($ext, $allowedExts, true)) {
					$ext = 'jpg';
				}
				$customName = 'payment_bill-' . time() . '-' . Str::random(12) . '.' . $ext;
				$filename = $file->storeAs('payment_bill', $customName, ['disk' => 'upload']);
			}
			$order = StoreOrder::create([
				'customer_id' => $customer->id,
				'total_amount' => $totalBefore,
				'discount_amount' => $totalDiscount,
				'final_amount' => $finalTotal,
				'coupon_code' => $couponCode,
				'payment_method' => $request->payment,
				'payment_bill' => $filename,
				'delivery_type' => $request->delivery_type,
				'shipping_address' => $shippingAddress,
				'pickup_store_name' => $pickupStoreName,
				'note' => \App\Support\BranchCatalog::appendNote($request, $request->note),
				'invoice_tax_code' => $request->tax_code ?? null,
				'invoice_company'  => $request->company_name ?? null,
				'invoice_address'  => $request->company_address ?? null,
				'installment_provider_name' => strpos($request->payment, 'Trả góp') !== false ? 'Đối tác trả góp' : null,
				'status' => 0 
			]);

			// 4. LƯU STORE_ORDER_ITEMS
			$lastMainProductId = null; 

			foreach (Cart::content() as $item) {
				$isCombo = isset($item->options['is_combo']) && $item->options['is_combo'] == true;
				$configId = $item->options['config'] ?? null;
				
				$config = Config::find($configId);
				$productId = $config ? $config->color->product_id : null;

				// Xử lý Promotion
				$promoDetailStr = null;
				$promoId = $item->options['promotion_id'] ?? 0;
				if ($promoId > 0 && !$isCombo) {
					$promo = \App\Model\Promotion::find($promoId);
					if ($promo) { $promoDetailStr = $promo->name; }
				} elseif ($isCombo) {
					$comboDiscountAmt = (int) ($item->options['discount_amount'] ?? 0);
					$promoDetailStr = $comboDiscountAmt > 0
						? 'Ưu đãi mua kèm (Giảm ' . number_format($comboDiscountAmt, 0, ',', '.') . 'đ)'
						: 'Sản phẩm mua kèm ưu đãi';
				}

				// Xử lý Gift theo logic NoGift Database mới
				$giftType = null;
				$giftDetail = null;
				$noGiftId = $item->options['no_gift_value'] ?? null;

				if ($noGiftId && !$isCombo) {
					$noGiftData = NoGift::find($noGiftId);
					if ($noGiftData) {
						$giftType = ($noGiftData->type == 'cash') ? 'cash' : 'voucher';
						$giftDetail = [
							'desc' => $noGiftData->title, 
							'value' => $noGiftData->price,
							'no_gift_id' => $noGiftId
						];
					}
				} else if (!$isCombo) {
					$mainProd = ($config && $config->color) ? $config->color->product : null;
					if ($mainProd && $mainProd->gift && $mainProd->gift->count() > 0) {
						$giftType = 'physical';
						$gifts = [];
						foreach($mainProd->gift as $g) { $gifts[] = $g->name; }
						$giftDetail = $gifts;
					}
				}

				$orderItem = StoreOrderItem::create([
					'order_id' => $order->id,
					'product_id' => $productId,
					'config_id' => $configId,
					'product_name' => $item->name,
					'qty' => $item->qty,
					'price' => $item->price, 
					'is_combo' => $isCombo ? 1 : 0,
					'parent_product_id' => $isCombo ? $lastMainProductId : null,
					'promotion_detail' => $promoDetailStr,
					'gift_type' => $giftType,
					'gift_detail' => $giftDetail,
				]);

				if (!$isCombo) { $lastMainProductId = $orderItem->id; }
			}

			// Ghi nhận lượt dùng Voucher nếu đơn hàng có áp dụng mã hợp lệ
			if ($verifiedVoucher && $voucherDiscount > 0) {
				app(\App\Services\VoucherService::class)->recordUsage(
					$verifiedVoucher,
					$voucherDiscount,
					max(0, $totalBefore - ($totalDiscount - $voucherDiscount)),
					$order->id,
					$customer,
					$request->phone_number
				);
			}

			DB::commit();
			
			// Gửi Email sau khi Commit để đảm bảo dữ liệu đã chắc chắn nằm trong DB
			$orderDataForMail = [
				'order' => $order,
				'customer' => $customer,
				'items' => \App\Model\StoreOrderItem::where('order_id', $order->id)->get(),
				'total_price' => number_format($order->final_amount, 0, ',', '.')
			];

			if($customer->email){
				Mail::to($customer->email)->send(new OrderSuccessMail($orderDataForMail));
			}
			Mail::to('minhphuong.nguyenthi92@gmail.com')->send(new OrderSuccessMail($orderDataForMail));
			Mail::to('taiembkdn@gmail.com')->send(new OrderSuccessMail($orderDataForMail));

			// Dọn dẹp Cart & Session
			Cart::destroy();
			session()->forget(['voucher_code', 'voucher_discount']);
			
			// Lưu dữ liệu vào flash session để trang success hiển thị
			session()->put('success_order_data', $orderDataForMail);

			return redirect()->route('laptop.cart.order-success');

		} catch (\Exception $e) {
			DB::rollBack();
			\Log::error('Lỗi tạo đơn hàng: ' . $e->getMessage());
			return redirect()->back()->with('error', 'Có lỗi xảy ra. Vui lòng thử lại!');
		}
	}

	// return view success
	public function success()
	{
		return view('laptop.cart.order-success');
	}

	public function history($phone)
	{
		$orders = Order::where('phone_number', $phone)->get();
		if(!$orders->count()){
		        return redirect()->back();
		}
		return view('laptop.cart.history', compact('orders', 'phone'));
	}

	/**
	 * Tính toán mức giảm giá HSSV / Back-to-School trên server từ dữ liệu giỏ hàng + DB + bảng điểm CSV.
	 */
	private function calculateServerB2sDiscount($b2sSbd)
	{
		$totalB2sDiscount = 0;
		$hasFixed = false;
		$verifiedScore = null;
		$scoreLookedUp = false;

		foreach (Cart::content() as $item) {
			$isCombo = isset($item->options['is_combo']) && $item->options['is_combo'] == true;
			if ($isCombo) {
				continue;
			}

			$promoId = (string) ($item->options['promotion_id'] ?? '');
			if (strpos($promoId, 'hssv') === false) {
				continue;
			}

			$qty = max(1, (int) $item->qty);
			$unitPrice = max(0, (float) ($item->options['price_base'] ?? $item->price));
			if ($unitPrice <= 0) {
				continue;
			}

			$configId = $item->options['config'] ?? null;
			$config = $configId ? Config::with('color.product.parameter')->find($configId) : null;
			$product = ($config && $config->color) ? $config->color->product : null;

			// Trường hợp 1: Trợ giá cố định theo dòng sản phẩm/CPU/khoảng giá
			if (strpos($promoId, 'hssv_fixed_') !== false) {
				$fixedAmt = $this->calculateFixedHssvDiscount($config, $product, $unitPrice);
				if ($fixedAmt > 0) {
					$totalB2sDiscount += min($fixedAmt, $unitPrice) * $qty;
					$hasFixed = true;
				}
			} elseif (strpos($promoId, 'hssv_') !== false) {
				// Trường hợp 2: Đổi điểm thi THPT theo SBD thực tế trong diem-thi.csv
				if (!$scoreLookedUp) {
					$scoreLookedUp = true;
					$sbdToCheck = $b2sSbd !== '' ? $b2sSbd : preg_replace('/[^0-9]/', '', (string) ($item->options['b2s_sbd'] ?? ''));
					if ($sbdToCheck !== '') {
						$verifiedScore = $this->lookupB2sScoreFromCsv($sbdToCheck);
					}
				}

				if ($verifiedScore !== null) {
					$tier = $this->getB2sScoreTier($verifiedScore);
					$unitDiscount = round(min($unitPrice * $tier['percent'] / 100, $tier['cap']));
					$totalB2sDiscount += min($unitDiscount, $unitPrice) * $qty;
				}
			}
		}

		return [
			'discount' => (int) round($totalB2sDiscount),
			'score'    => $verifiedScore,
			'is_fixed' => $hasFixed,
		];
	}

	private function calculateFixedHssvDiscount($config, $product, $priceCheck)
	{
		if (!$product) {
			return 0;
		}

		$allSlugs = $product->parameter ? $product->parameter->pluck('slug_value')->toArray() : [];
		$isOldLaptop = in_array('laptop-cu-re-hon-toi-70', $allSlugs, true);
		$isNewLaptop = in_array('laptop-moi', $allSlugs, true)
			|| in_array('laptop-moi-chinh-hang', $allSlugs, true)
			|| in_array('laptop-moi-nhap-khau', $allSlugs, true);

		if ($product->type === 'laptop') {
			if ($isOldLaptop) {
				return (int) round(min($priceCheck * 0.05, 500000));
			}
			if ($isNewLaptop) {
				if (count(array_intersect(['intel-core-i9', 'intel-xeon', 'intel-xeon-series', 'intel-core-ultra', 'amd-ryzen-ai', 'amd-ryzen-9'], $allSlugs))) {
					return 600000;
				}
				if (count(array_intersect(['intel-core-i7', 'amd-ryzen-7'], $allSlugs))) {
					return 500000;
				}
				if (count(array_intersect(['intel-core-i5', 'inter-core-i5', 'amd-ryzen-5'], $allSlugs))) {
					return 400000;
				}
				if (count(array_intersect(['intel-core-i3', 'amd-ryzen-3', 'inter-core', 'snapdragon', 'intel-celeron', 'intel-xeon-series', 'intel pentium', 'intel-core'], $allSlugs))) {
					return 300000;
				}
			}
		} elseif ($product->type === 'may-ban') {
			if ($priceCheck >= 25000000) {
				return 900000;
			}
			if ($priceCheck >= 15000000) {
				return 700000;
			}
			if ($priceCheck >= 10000000) {
				return 500000;
			}
			return 300000;
		}

		return 0;
	}

	private function getB2sScoreTier($diemTB)
	{
		if ($diemTB < 5) {
			return ['percent' => 3, 'cap' => 500000];
		}
		if ($diemTB < 6) {
			return ['percent' => 4, 'cap' => 600000];
		}
		if ($diemTB < 7) {
			return ['percent' => 5, 'cap' => 700000];
		}
		if ($diemTB < 8) {
			return ['percent' => 5.5, 'cap' => 800000];
		}
		if ($diemTB < 9) {
			return ['percent' => 6, 'cap' => 900000];
		}
		return ['percent' => 7, 'cap' => 1000000];
	}

	private function lookupB2sScoreFromCsv($sbdInput)
	{
		$cleanSbd = preg_replace('/\D/', '', (string) $sbdInput);
		if ($cleanSbd === '') {
			return null;
		}
		$paddedSbd = str_pad($cleanSbd, 8, '0', STR_PAD_LEFT);

		$csvPath = public_path('templates/laptopre/assets/diem-thi.csv');
		if (!is_file($csvPath) || !is_readable($csvPath)) {
			return null;
		}

		$handle = @fopen($csvPath, 'r');
		if (!$handle) {
			return null;
		}

		$subjects = ['Toán', 'Văn', 'Lý', 'Hóa', 'Sinh', 'Sử', 'Địa', 'GD Kinh tế - Pháp luật', 'Tin học', 'Công nghệ', 'Ngoại ngữ'];
		$header = fgetcsv($handle);
		if (!is_array($header)) {
			fclose($handle);
			return null;
		}

		// Xóa BOM nếu có ở cột đầu
		$header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
		$header = array_map('trim', $header);

		$sbdIdx = array_search('SBD', $header, true);
		if ($sbdIdx === false) {
			$sbdIdx = array_search('SOBAODANH', $header, true);
		}
		if ($sbdIdx === false) {
			fclose($handle);
			return null;
		}

		$subjectIndices = [];
		foreach ($subjects as $sub) {
			$idx = array_search($sub, $header, true);
			if ($idx !== false) {
				$subjectIndices[] = $idx;
			}
		}

		$foundScore = null;
		while (($row = fgetcsv($handle)) !== false) {
			if (!isset($row[$sbdIdx])) {
				continue;
			}
			$rowSbd = preg_replace('/\D/', '', (string) $row[$sbdIdx]);
			if ($rowSbd === $cleanSbd || $rowSbd === $paddedSbd) {
				$sum = 0.0;
				$count = 0;
				foreach ($subjectIndices as $idx) {
					if (isset($row[$idx]) && is_numeric(trim((string) $row[$idx]))) {
						$sum += (float) trim((string) $row[$idx]);
						$count++;
					}
				}
				if ($count > 0) {
					$foundScore = $sum / $count;
				}
				break;
			}
		}

		fclose($handle);
		return $foundScore;
	}
}
