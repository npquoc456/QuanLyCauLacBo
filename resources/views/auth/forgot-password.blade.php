@extends('layouts.auth')

@section('title', 'Quên mật khẩu')
@section('auth-label', 'QUÊN MẬT KHẨU')

@section('auth-content')
    <div class="auth-form-heading">
        <span class="auth-overline">KHÔI PHỤC QUYỀN TRUY CẬP</span>
        <h2>Quên mật khẩu?</h2>
        <p>Nhập email đã đăng ký. Chúng tôi sẽ gửi mã xác minh 6 chữ số để bạn đặt lại mật khẩu.</p>
    </div>

    @if (session('error'))
        <div class="auth-alert auth-alert-error" role="alert">{{ session('error') }}</div>
    @endif

    <div class="auth-alert auth-alert-error" data-auth-message role="alert" hidden></div>

    <form class="auth-form" data-auth-form
          data-endpoint="{{ url('/api/auth/forgot-password') }}"
          data-form-type="forgot-password">
        <label class="auth-field">
            <span>Email đã đăng ký <b style="color:#ef4444;">*</b></span>
            <span class="auth-input-wrap">
                <i aria-hidden="true">✉</i>
                <input name="Email" type="email" autocomplete="email" required maxlength="255"
                       value="{{ request('email') }}" placeholder="sinhvien@edu.vn">
            </span>
        </label>

        <button class="auth-submit" type="submit">
            <span data-submit-label>Gửi mã xác minh</span>
            <span aria-hidden="true">→</span>
        </button>
    </form>

    <p class="auth-switch">Đã nhớ ra mật khẩu? <a href="{{ route('login') }}">Quay lại đăng nhập</a></p>
@endsection