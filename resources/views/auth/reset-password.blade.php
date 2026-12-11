@extends('layouts.auth')

@section('title', 'Đặt lại mật khẩu')
@section('auth-label', 'ĐẶT LẠI MẬT KHẨU')

@section('auth-content')
    <div class="auth-form-heading">
        <span class="auth-overline">BƯỚC CUỐI ĐỂ KHÔI PHỤC TÀI KHOẢN</span>
        <h2>Đặt lại mật khẩu</h2>
        <p>Nhập mã xác minh đã gửi đến <strong>{{ $email }}</strong>. Sau khi xác minh, bạn sẽ đặt mật khẩu mới.</p>
    </div>

    <div class="auth-alert auth-alert-error" data-auth-message role="alert" hidden></div>

    {{-- Bước 1: xác minh OTP --}}
    <div data-reset-step="verify" @if($verified) hidden @endif>
        <form class="auth-form" data-verify-reset-otp-form
              data-endpoint="{{ url('/api/auth/verify-reset-otp') }}">
            <input type="hidden" name="Email" value="{{ $email }}">

            <label class="auth-field">
                <span>Mã xác minh <b style="color:#ef4444;">*</b></span>
                <span class="auth-input-wrap">
                    <i aria-hidden="true">▣</i>
                    <input name="otp" type="text" inputmode="numeric" pattern="[0-9]{6}"
                           maxlength="6" required autocomplete="one-time-code"
                           placeholder="Nhập 6 chữ số">
                </span>
            </label>

            <button class="auth-submit" type="submit">
                <span data-submit-label>Xác minh OTP</span>
                <span aria-hidden="true">→</span>
            </button>
        </form>

        <p class="auth-switch" style="text-align:center;font-size:14px;color:#4b5563;">
            Không nhận được mã?
            <button type="button" class="auth-link-button"
                    data-resend-reset-otp
                    data-endpoint="{{ url('/api/auth/resend-reset-otp') }}"
                    data-email="{{ $email }}"
                    data-cooldown="60"
                    style="background:none;border:none;padding:0;font:inherit;font-weight:600;color:#1e40af;cursor:pointer;">
                Gửi lại
            </button>
            <span data-resend-status></span>
        </p>
    </div>

    {{-- Bước 2: đặt mật khẩu mới --}}
    <div data-reset-step="password" @unless($verified) hidden @endunless>
        <form class="auth-form" data-reset-password-form
              data-endpoint="{{ url('/api/auth/reset-password') }}">
            <input type="hidden" name="Email" value="{{ $email }}">

            <label class="auth-field">
                <span>Mật khẩu mới <b style="color:#ef4444;">*</b></span>
                <span class="auth-input-wrap">
                    <i aria-hidden="true">▣</i>
                    <input name="password" type="password" autocomplete="new-password"
                           required minlength="8" maxlength="72" placeholder="Tối thiểu 8 ký tự">
                    <button class="auth-password-toggle" type="button" aria-label="Hiện mật khẩu">◉</button>
                </span>
            </label>

            <label class="auth-field">
                <span>Xác nhận mật khẩu mới <b style="color:#ef4444;">*</b></span>
                <span class="auth-input-wrap">
                    <i aria-hidden="true">▣</i>
                    <input name="password_confirmation" type="password" autocomplete="new-password"
                           required minlength="8" maxlength="72" placeholder="Nhập lại mật khẩu mới">
                </span>
            </label>

            <button class="auth-submit" type="submit">
                <span data-submit-label>Đặt lại mật khẩu</span>
                <span aria-hidden="true">→</span>
            </button>
        </form>
    </div>

    <p class="auth-switch">Đã nhớ ra mật khẩu? <a href="{{ route('login') }}">Quay lại đăng nhập</a></p>
@endsection