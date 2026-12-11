@extends('layouts.auth')

@section('title', 'Xác minh email')
@section('auth-label', 'XÁC MINH EMAIL')

@section('auth-content')
    <div class="auth-form-heading">
        <span class="auth-overline">BƯỚC CUỐI ĐỂ HOÀN TẤT ĐĂNG KÝ</span>
        <h2>Nhập mã xác minh</h2>
        <p>Chúng tôi đã gửi mã 6 chữ số đến <strong>{{ $email }}</strong>. Vui lòng kiểm tra hộp thư (kể cả mục Spam).</p>
    </div>

    @if (session('error'))
        <div class="auth-alert auth-alert-error" role="alert">{{ session('error') }}</div>
    @endif

    <div class="auth-alert auth-alert-error" data-auth-message role="alert" hidden></div>

    <form class="auth-form" data-otp-form
          data-verify-endpoint="{{ url('/api/auth/verify-registration') }}"
          data-resend-endpoint="{{ url('/api/auth/resend-otp') }}">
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
            <span data-submit-label>Xác minh và tạo tài khoản</span>
            <span aria-hidden="true">→</span>
        </button>
    </form>

    <p class="auth-switch" style="text-align: center; font-size: 14px; color: #4b5563;">
        Không nhận được mã?
        <button type="button"
                class="auth-link-button"
                data-resend-otp
                data-cooldown="60"
                style="background: none; border: none; padding: 0; font: inherit; font-weight: 600; color: #1e40af; cursor: pointer;">
            Gửi lại
        </button>
        <span data-resend-status></span>
    </p>
@endsection