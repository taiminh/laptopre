<div style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <h2 style="color: #0052cc; border-bottom: 2px solid #0052cc; padding-bottom: 10px;">Yêu Cầu Tư Vấn Phần Mềm Bản Quyền</h2>
    <p>Hệ thống vừa nhận được một yêu cầu tư vấn mới từ trang Landing Page Phần Mềm. Chi tiết như sau:</p>
    
    <table style="width: 100%; border-collapse: collapse; margin-top: 15px;">
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; width: 30%;"><strong>Họ tên / Doanh nghiệp:</strong></td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $name }}</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd;"><strong>Số điện thoại:</strong></td>
            <td style="padding: 8px; border: 1px solid #ddd;"><strong>{{ $phone }}</strong></td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd;"><strong>Email:</strong></td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $email ?? 'Không cung cấp' }}</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd;"><strong>Nhóm khách hàng:</strong></td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $customer_group }}</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd;"><strong>Phần mềm quan tâm:</strong></td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $software_need }}</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd;"><strong>Ghi chú nhu cầu:</strong></td>
            <td style="padding: 8px; border: 1px solid #ddd;">{!! nl2br(e($note)) !!}</td>
        </tr>
    </table>
    
    <p style="margin-top: 20px; font-size: 13px; color: #666;">Email này được gửi tự động từ hệ thống Laptopre.vn</p>
</div>