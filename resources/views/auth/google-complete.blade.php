@extends('layouts.auth')

@section('title', 'Hoàn tất đăng ký')
@section('auth-label', 'HOÀN TẤT THÔNG TIN')

@section('auth-content')
    <div class="auth-form-heading">
        <span class="auth-overline">BƯỚC CUỐI ĐỂ THAM GIA UIT CLUB</span>
        <h2>Bổ sung thông tin sinh viên</h2>
        <p>Tài khoản Google <strong>{{ $pending['Email'] }}</strong> đã được xác thực. Vui lòng hoàn tất các thông tin còn thiếu.</p>
    </div>

    @if ($errors->any())
        <div class="auth-alert auth-alert-error" role="alert">
            <ul style="margin:0;padding-left:18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form class="auth-form" method="POST" action="{{ route('google.complete.submit') }}">
        @csrf

        {{-- Sử dụng grid 2 cột cho các trường nhập liệu --}}
        <div class="auth-form-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
            
            <label class="auth-field">
                <span>Họ và tên <b style="color: #ef4444;">*</b></span>
                <span class="auth-input-wrap">
                    <i aria-hidden="true">♙</i>
                    <input name="HoTen" type="text" required maxlength="255" value="{{ old('HoTen', $pending['HoTen']) }}">
                </span>
            </label>

            <label class="auth-field">
                <span>Email (từ Google)</span>
                <span class="auth-input-wrap">
                    <i aria-hidden="true">✉</i>
                    <input type="email" value="{{ $pending['Email'] }}" readonly style="opacity: 0.7; background-color: #f3f4f6;">
                </span>
            </label>

            <label class="auth-field">
                <span>Mã số sinh viên (MSSV) <b style="color: #ef4444;">*</b></span>
                <span class="auth-input-wrap">
                    <i aria-hidden="true">▦</i>
                    <input name="MSSV" type="text" required maxlength="20" value="{{ old('MSSV') }}" placeholder="VD: 21084201">
                </span>
            </label>

            <label class="auth-field">
                <span>Ngày sinh <b style="color: #ef4444;">*</b></span>
                <span class="auth-input-wrap">
                    <i aria-hidden="true">▦</i>
                    <input name="NgaySinh" type="date" required max="{{ now()->subDay()->toDateString() }}" value="{{ old('NgaySinh') }}">
                </span>
            </label>

            <label class="auth-field">
                <span>Số điện thoại / Zalo</span>
                <span class="auth-input-wrap">
                    <i aria-hidden="true">⌕</i>
                    <input name="SDT" type="tel" maxlength="30" value="{{ old('SDT') }}" placeholder="0912 345 678">
                </span>
            </label>

            <label class="auth-field">
                <span>Khoa / Viện đào tạo</span>
                <span class="auth-input-wrap">
                    <i aria-hidden="true">▤</i>
                    <input name="Khoa" type="text" maxlength="255" value="{{ old('Khoa') }}" placeholder="Khoa hoặc viện">
                </span>
            </label>

            <label class="auth-field">
                <span>Ngành đào tạo</span>
                <span class="auth-input-wrap">
                    <i aria-hidden="true">▤</i>
                    <input name="Nganh" type="text" maxlength="255" value="{{ old('Nganh') }}" placeholder="Ngành học">
                </span>
            </label>

            <label class="auth-field">
                <span>Khóa học</span>
                <span class="auth-input-wrap">
                    <i aria-hidden="true">▦</i>
                    <input name="KhoaHoc" type="text" maxlength="50" value="{{ old('KhoaHoc') }}" placeholder="Ví dụ: K2022">
                </span>
            </label>

            <label class="auth-field">
                <span>Mật khẩu <b style="color: #ef4444;">*</b></span>
                <span class="auth-input-wrap">
                    <i aria-hidden="true">▣</i>
                    <input name="password" type="password" required minlength="8" maxlength="72" placeholder="Tối thiểu 8 ký tự">
                    <button class="auth-password-toggle" type="button" aria-label="Hiện mật khẩu">◉</button>
                </span>
            </label>

            <label class="auth-field">
                <span>Xác nhận mật khẩu <b style="color: #ef4444;">*</b></span>
                <span class="auth-input-wrap">
                    <i aria-hidden="true">▣</i>
                    <input name="password_confirmation" type="password" required minlength="8" maxlength="72" placeholder="Nhập lại mật khẩu">
                </span>
            </label>
        </div>

        {{-- Khối thông báo quyền lợi --}}
        <div class="auth-role-note" style="margin-top: 20px;">
            <span>●</span> Tài khoản mới có vai trò Sinh viên. Chức vụ quản lý CLB được phân công theo tư cách thành viên CLB.
        </div>

        {{-- Checkbox điều khoản --}}
        <label class="auth-terms"><input type="checkbox" name="terms" required> Tôi đồng ý với Quy chế hoạt động và cam kết thông tin sinh viên chính xác.</label>

        {{-- Nút submit --}}
        <button class="auth-submit" type="submit">
            <span>Hoàn tất đăng ký</span><span aria-hidden="true">→</span>
        </button>
    </form>
@endsection