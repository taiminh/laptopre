<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đặt hàng thành công</title>
</head>
<body style="margin:0;padding:0;background-color:#f2f2f2;font-family:Arial,Helvetica,sans-serif;">
    <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%" bgcolor="#dcf0f8"
        style="margin:0;padding:20px 0;background-color:#f2f2f2;width:100%!important;font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#444;line-height:18px">
        <tbody>
            <tr>
                <td align="center" valign="top">
                    <table border="0" cellpadding="0" cellspacing="0" width="600" style="background:#fff;border-radius:8px;overflow:hidden;">
                        <tbody>
                            <tr>
                                <td align="center">
                                    <a href="https://laptopre.vn" target="_blank" style="display:block;">
                                        <img alt="Laptopre" src="http://laptopre.vn/templates/laptopre/assets/images/maillaptoprenew1.png"
                                            style="border:none;display:block;height:auto;width: 100%;">
                                    </a>
                                </td>
                            </tr>

                            <tr>
                                <td align="left" style="padding:20px">
                                    <h1 style="font-size:16px;font-weight:bold;color:#444;margin:0 0 10px 0;">
                                        Chúc mừng bạn {{ $customer->name }} đã đặt hàng thành công!
                                    </h1>
                                    <p style="margin:5px 0;font-size:14px;color:#444;line-height:20px;">
                                        Chúng tôi đã nhận được đơn hàng của quý khách. Nhân viên sẽ liên hệ sớm nhất qua số điện thoại 
                                        <strong style="color:#d70018;">{{ $customer->phone_number }}</strong> để xác nhận và giao hàng.
                                    </p>

                                    <h3 style="font-size:14px;font-weight:bold;color:#02acea;text-transform:uppercase;margin:25px 0 10px 0;border-bottom:1px solid #ddd;padding-bottom:5px;">
                                        Thông tin đơn hàng #{{ $order->id }}
                                    </h3>

                                    <table cellspacing="0" cellpadding="0" border="0" width="100%" style="margin-bottom:20px;">
                                        <tbody>
                                            <tr>
                                                <td valign="top" style="padding:5px 0; font-size:13px;">
                                                    <strong>Người nhận:</strong> {{ $customer->name }}<br>
                                                    <strong>Điện thoại:</strong> {{ $customer->phone_number }}<br>
                                                    <strong>Email:</strong> {{ $customer->email ?? 'N/A' }}<br>
                                                    <strong>Hình thức:</strong> {{ $order->delivery_type == 'giao-hang' ? 'Giao hàng tận nơi' : 'Nhận tại cửa hàng' }}<br>
                                                    <strong>Địa chỉ:</strong> 
                                                    @if($order->delivery_type == 'giao-hang')
                                                        {{-- Vì shipping_address lưu dạng mảng/json nên ta lấy trường address --}}
                                                        {{ $order->shipping_address['address'] ?? '' }}
                                                    @else
                                                        {{ $order->pickup_store_name }}
                                                    @endif
                                                    <br>
                                                    <strong>Thanh toán:</strong> {{ $order->payment_method }}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>

                                    <h2 style="margin:10px 0;border-bottom:1px solid #ddd;padding-bottom:5px;font-size:14px;color:#02acea;text-transform:uppercase;">
                                        Chi tiết sản phẩm
                                    </h2>
                                    <table cellspacing="0" cellpadding="0" border="0" width="100%" style="background:#f9f9f9; border: 1px solid #eee;">
                                        <thead>
                                            <tr bgcolor="#02acea">
                                                <th align="left" style="padding:8px;color:#fff;font-size:12px;">SẢN PHẨM</th>
                                                <th align="center" style="padding:8px;color:#fff;font-size:12px;">SL</th>
                                                <th align="right" style="padding:8px;color:#fff;font-size:12px;">ĐƠN GIÁ</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($items as $item)
                                            <tr>
                                                <td style="padding:10px;border-bottom:1px solid #eee;font-size:13px;">
                                                    <strong>{{ $item->product_name }}</strong>
                                                    @if($item->promotion_detail)
                                                        <div style="font-size:11px;color:#28a745;margin-top:2px;">🎁 {{ $item->promotion_detail }}</div>
                                                    @endif
                                                    {{-- Hiển thị quà tặng từ logic NoGift database mới --}}
                                                    @if($item->gift_type == 'cash' || $item->gift_type == 'voucher')
                                                        @if(isset($item->gift_detail['desc']))
                                                            <div style="font-size:11px;color:#d70018;margin-top:2px;">💎 {{ $item->gift_detail['desc'] }}</div>
                                                        @endif
                                                    @endif
                                                </td>
                                                <td align="center" style="padding:10px;border-bottom:1px solid #eee;font-size:13px;">{{ $item->qty }}</td>
                                                <td align="right" style="padding:10px;border-bottom:1px solid #eee;font-size:13px;font-weight:bold;">
                                                    {{ number_format($item->price, 0, ',', '.') }}₫
                                                </td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                        <tfoot style="font-size:13px;">
                                            <tr>
                                                <td colspan="2" align="right" style="padding:10px 10px 5px 0;">Tạm tính:</td>
                                                <td align="right" style="padding:10px 10px 5px 0;">{{ number_format($order->total_amount, 0, ',', '.') }}₫</td>
                                            </tr>
                                            <tr>
                                                <td colspan="2" align="right" style="padding:5px 10px 5px 0;color:#d70018;">Giảm giá:</td>
                                                <td align="right" style="padding:5px 10px 5px 0;color:#d70018;">-{{ number_format($order->discount_amount, 0, ',', '.') }}₫</td>
                                            </tr>
                                            <tr bgcolor="#eee">
                                                <td colspan="2" align="right" style="padding:10px;font-weight:bold;font-size:14px;">THÀNH TIỀN:</td>
                                                <td align="right" style="padding:10px;font-weight:bold;font-size:16px;color:#d70018;">{{ $total_price }}₫</td>
                                            </tr>
                                        </tfoot>
                                    </table>

                                    <div style="margin-top:25px; border-top:1px solid #ddd; padding-top:15px; text-align:center;">
                                        <p style="font-size:12px;font-weight:bold;margin:0;color:#444;">Laptopre.vn cảm ơn quý khách!</p>
                                        <p style="font-size:12px;margin:5px 0 0 0;">
                                            Hotline hỗ trợ: <strong style="color:#00a3dd;"><a href="tel:0949121368">0949 12 1368</a></strong>
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
            <tr>
                <td align="center">
                    <p style="font-family:Arial,Helvetica,sans-serif;font-size:11px;color:#4b8da5;padding:15px 0;margin:0;">
                        Quý khách nhận được email này vì đã thực hiện đặt hàng tại hệ thống laptopre.vn
                    </p>
                </td>
            </tr>
        </tbody>
    </table>
</body>
</html>