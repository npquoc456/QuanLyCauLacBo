<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Mã xác minh UIT Club</title>
</head>
<body style="font-family: Arial, sans-serif; background:#f5f7fb; padding:24px; color:#1f2937;">
    <div style="max-width:520px; margin:0 auto; background:#ffffff; border-radius:12px; padding:32px; box-shadow:0 2px 8px rgba(15,23,42,.06);">
        <h2 style="margin:0 0 16px; color:#1d4ed8;">UIT Club</h2>
        <p>Xin chào <strong>{{ $hoTen }}</strong>,</p>
        <p>Cảm ơn bạn đã đăng ký tài khoản UIT Club. Vui lòng sử dụng mã dưới đây để hoàn tất xác minh email:</p>
        <div style="text-align:center; margin:24px 0;">
            <span style="display:inline-block; font-size:32px; letter-spacing:8px; font-weight:700; color:#1d4ed8; background:#eef2ff; padding:12px 24px; border-radius:8px;">{{ $otp }}</span>
        </div>
        <p>Mã có hiệu lực trong <strong>{{ $expiresInMinutes }} phút</strong>. Nếu bạn không yêu cầu đăng ký, hãy bỏ qua email này.</p>
        <p style="margin-top:32px; font-size:12px; color:#6b7280;">Email tự động, vui lòng không trả lời.</p>
    </div>
</body>
</html>