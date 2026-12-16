<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f4f6f8;
            margin: 0;
            padding: 20px 0;
        }

        .email-container {
            max-width: 650px;
            margin: 0 auto;
            border: 1px solid #ddd;
            border-radius: 8px;
            overflow: hidden;
            background-color: #ffffff;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }

        .email-header {
            background-color: #0159a0;
            color: #fff;
            padding: 20px;
            text-align: center;
        }

        .email-header h2 {
            margin: 0;
            font-size: 20px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .email-body {
            padding: 25px 20px;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .info-table th,
        .info-table td {
            padding: 12px 15px;
            border: 1px solid #eee;
            text-align: left;
            vertical-align: top;
            font-size: 14px;
        }

        .info-table th {
            background-color: #f8fafc;
            width: 35%;
            color: #555;
        }

        /* --- CSS CHO BẢNG NHIỀU SẢN PHẨM --- */
        .product-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
        }
        .product-table th, 
        .product-table td {
            border: 1px solid #ddd;
            padding: 10px;
            font-size: 13px;
        }
        .product-table th {
            background-color: #e6f2fb;
            color: #0159a0;
            text-align: center;
            font-weight: bold;
        }
        .text-center {
            text-align: center !important;
        }
        .text-right {
            text-align: right !important;
        }
        .price-text {
            color: #d70018;
            font-weight: bold;
        }

        .email-footer {
            text-align: center;
            padding: 15px;
            font-size: 12px;
            color: #888;
            background-color: #f1f5f9;
            border-top: 1px solid #e2e8f0;
        }

        .highlight-note {
            background-color: #fffbeb;
            font-style: italic;
            color: #b45309;
        }
    </style>
</head>

<body>
    <div class="email-container">
        <div class="email-header" style="{{ !empty($is_update) ? 'background-color: #d97706;' : '' }}">
            <h2>
                @if(!empty($is_update))
                    Cập nhật thông tin báo giá Doanh nghiệp (B2B) #{{ $contact_id ?? '' }}
                @else
                    Yêu cầu báo giá Doanh nghiệp (B2B)
                @endif
            </h2>
        </div>
        <div class="email-body">
            <p>Chào đội ngũ Sales,</p>
            @if(!empty($is_update))
                <p style="background: #fffbeb; border-left: 4px solid #d97706; padding: 10px 12px; color: #92400e; border-radius: 4px;">
                    <strong>[CẬP NHẬT THÔNG TIN]</strong> Khách hàng vừa chỉnh sửa lại yêu cầu báo giá <strong>#{{ $contact_id ?? '' }}</strong> lúc <strong>{{ $time }}</strong>. Thông tin mới nhất như sau:
                </p>
            @else
                <p>Hệ thống vừa nhận được yêu cầu báo giá mới lúc <strong>{{ $time }}</strong>. Thông tin chi tiết khách hàng như sau:</p>
            @endif

            <table class="info-table">
                <tr>
                    <th>Khách hàng:</th>
                    <td><strong>{{ $gender }} {{ $name }}</strong></td>
                </tr>
                <tr>
                    <th>Số điện thoại:</th>
                    <td><strong style="color: #d70018; font-size: 16px;">{{ $phone }}</strong></td>
                </tr>
                <tr>
                    <th>Tên công ty/Đại lý:</th>
                    <td>{{ $company }}</td>
                </tr>
                @if(isset($masothue) && trim((string) $masothue) !== '' && $masothue !== 'Không cung cấp')
                <tr>
                    <th>Mã số thuế:</th>
                    <td>{{ $masothue }}</td>
                </tr>
                @endif
                <tr>
                    <th>Email liên hệ:</th>
                    <td>{{ $email }}</td>
                </tr>

                @if(isset($note) && trim($note) != '')
                <tr>
                    <th>Ghi chú từ khách:</th>
                    <td class="highlight-note">{{ nl2br(e($note)) }}</td>
                </tr>
                @endif
            </table>

            {{-- KIỂM TRA: NẾU CÓ MẢNG NHIỀU SẢN PHẨM (TỪ FORM B2B MỚI) --}}
            @if(isset($requested_products) && count($requested_products) > 0)
                <h3 style="color: #0159a0; font-size: 16px; margin-bottom: 10px; border-bottom: 2px solid #e6f2fb; padding-bottom: 5px;">
                    DANH SÁCH SẢN PHẨM CẦN BÁO GIÁ:
                </h3>
                <table class="product-table">
                    <thead>
                        <tr>
                            <th width="5%">STT</th>
                            <th width="55%">Tên Sản Phẩm</th>
                            <th width="15%">Mã (ID)</th>
                            <th width="10%">SL</th>
                            <th width="15%">Giá tham khảo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($requested_products as $index => $item)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td>
                                @if(isset($item['url']) && $item['url'] != '')
                                    <a href="{{ $item['url'] }}" target="_blank" style="color: #0159a0; text-decoration: none; font-weight: bold;">
                                        {{ $item['name'] }}
                                    </a>
                                @else
                                    <strong style="color: #0159a0;">{{ $item['name'] }}</strong>
                                @endif
                            </td>
                            <td class="text-center">#{{ $item['id'] }}</td>
                            <td class="text-center" style="font-weight: bold;">{{ $item['qty'] }}</td>
                            <td class="text-right price-text">{{ $item['price'] }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>

            {{-- KIỂM TRA: NẾU CHỈ CÓ 1 SẢN PHẨM (TỪ GIAO DIỆN CŨ) --}}
            @elseif(isset($hasConfig) && $hasConfig)
                <h3 style="color: #0159a0; font-size: 16px; margin-bottom: 10px; border-bottom: 2px solid #e6f2fb; padding-bottom: 5px;">
                    SẢN PHẨM QUAN TÂM:
                </h3>
                <table class="info-table">
                    <tr>
                        <td style="padding: 15px;">
                            @if(isset($product_url) && $product_url != '')
                                <a href="{{ $product_url }}" target="_blank" style="color: #0159a0; font-size: 15px; font-weight: bold; text-decoration: underline;">
                                    {{ $product_name }}
                                </a>
                            @else
                                <strong style="color: #0159a0; font-size: 15px;">{{ $product_name }}</strong>
                            @endif
                            <br><span style="font-size: 13px; color: #777;">(Mã ID cấu hình: #{{ $config_id }})</span>

                            @if(isset($config_price) && $config_price != '')
                                <br><span style="font-size: 14px; color: #d70018; font-weight: bold; margin-top: 5px; display: inline-block;">
                                    Mức giá web: {{ $config_price }}
                                </span>
                            @endif
                        </td>
                    </tr>
                </table>
            @else
                <p style="color: #888; font-style: italic;">* Khách hàng gửi yêu cầu tư vấn chung, chưa chọn sản phẩm cụ thể.</p>
            @endif

            <p style="margin-top: 25px; font-size: 14px;">Vui lòng liên hệ với khách hàng sớm nhất có thể để không bỏ lỡ dự án!</p>
        </div>
        
        <div class="email-footer">
            Email này được tự động gửi từ Hệ thống giải pháp doanh nghiệp B2B của LaptopRe.vn
        </div>
    </div>
</body>

</html>