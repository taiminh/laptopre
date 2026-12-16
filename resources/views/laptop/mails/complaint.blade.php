<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Liên hệ / Khiếu nại mới</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; background-color: #f4f8fc; padding: 20px;">
    <div style="max-width: 600px; margin: 0 auto; background: #fff; padding: 20px; border-radius: 8px; border-top: 4px solid #0159a0; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
        <h2 style="color: #0159a0; margin-top: 0; text-transform: uppercase;">Thông báo Liên hệ / Khiếu nại mới</h2>
        <p>Hệ thống vừa nhận được một yêu cầu liên hệ từ website. Dưới đây là thông tin chi tiết:</p>
        
        <table border="1" cellpadding="12" cellspacing="0" style="border-collapse: collapse; width: 100%; margin-top: 15px; border: 1px solid #eee;">
            <tr>
                <th style="width: 30%; text-align: left; background: #f8f9fa; color: #555;">Họ và tên:</th>
                <td style="font-weight: bold; color: #d70018;">{{ $mailData['fullname'] }}</td>
            </tr>
            <tr>
                <th style="text-align: left; background: #f8f9fa; color: #555;">Số điện thoại:</th>
                <td><a href="tel:{{ $mailData['phone'] }}" style="color: #0159a0; text-decoration: none; font-weight: bold;">{{ $mailData['phone'] }}</a></td>
            </tr>
            <tr>
                <th style="text-align: left; background: #f8f9fa; color: #555;">Email:</th>
                <td>{{ $mailData['email'] ?? 'Khách không cung cấp' }}</td>
            </tr>
            <tr>
                <th style="text-align: left; background: #f8f9fa; color: #555;">Chủ đề:</th>
                <td><span style="background: #fffdf0; border: 1px solid #fde68a; padding: 3px 8px; border-radius: 4px; color: #b45309; font-weight: bold; font-size: 13px;">{{ $mailData['topic'] }}</span></td>
            </tr>
            <tr>
                <th style="text-align: left; background: #f8f9fa; color: #555;">Tiêu đề:</th>
                <td style="font-weight: bold;">{{ $mailData['title'] }}</td>
            </tr>
            <tr>
                <th style="text-align: left; background: #f8f9fa; color: #555;">Nội dung:</th>
                <td style="line-height: 1.5;">{!! nl2br(e($mailData['content'])) !!}</td>
            </tr>
        </table>
        
        <p style="margin-top: 25px; font-size: 13px; color: #888;">
            Vui lòng kiểm tra hệ thống Admin hoặc liên hệ với khách hàng để xử lý yêu cầu này.<br>
            <em>* Email này được gửi tự động từ hệ thống Thanh Hương Technology.</em>
        </p>
    </div>
</body>
</html>