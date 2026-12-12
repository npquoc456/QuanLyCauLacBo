<!DOCTYPE html>
<html lang="vi">
<head><meta charset="UTF-8"><title>Đặt lại mật khẩu</title></head>
<body style="font-family:'Segoe UI',Tahoma,sans-serif;background:#f3f4f6;padding:24px;">
    <div style="max-width:560px;margin:0 auto;background:#fff;padding:32px;border-radius:12px;">
        <h2 style="color:#1e40af;margin-top:0;">Yêu cầu đặt lại mật khẩu</h2>
        <p>Xin chào <strong>{{ $hoTen }}</strong>,</p>
        <p>Chúng tôi nhận được yêu cầu đặt lại mật khẩu cho tài khoản UIT Club của bạn. Nhập mã xác minh sau để tiếp tục:</p>
        <div style="font-size:32px;font-weight:700;letter-spacing:8px;color:#1e40af;text-align:center;padding:16px;background:#eff6ff;border-radius:8px;margin:24px 0;">{{ $otp }}</div>
        <p>Mã có hiệu lực <strong>10 phút</strong>. Nếu bạn không yêu cầu, hãy bỏ qua email này và kiểm tra bảo mật tài khoản.</p>
        <p style="color:#6b7280;font-size:14px;">Trân trọng,<br>Đội ngũ UIT Club</p>
    </div>
</body>
</html>