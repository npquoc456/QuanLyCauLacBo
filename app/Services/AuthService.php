<?php

namespace App\Services;

use App\Enums\NguoiDungTrangThai;
use App\Enums\NguoiDungVaiTro;
use App\Models\NguoiDung;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthService
{
    /**
     * [ĐĂNG KÝ TÀI KHOẢN SINH VIÊN MỚI]
     * - Băm bảo mật mật khẩu bằng thuật toán Bcrypt (Hash::make).
     * - Gán vai trò mặc định USER (Sinh viên) và trạng thái HOAT_DONG.
     * - Lưu bản ghi người dùng mới vào bảng `nguoi_dungs`.
     *
     * @param  array<string, mixed>  $data
     */
    public function register(array $data): NguoiDung
    {
        return NguoiDung::query()->create([
            'TenTaiKhoan' => $data['TenTaiKhoan'],
            'MatKhauHash' => Hash::make($data['password']),
            'MSSV' => $data['MSSV'],
            'HoTen' => $data['HoTen'],
            'SDT' => $data['SDT'] ?? null,
            'Email' => $data['Email'],
            'NgaySinh' => $data['NgaySinh'],
            'Khoa' => $data['Khoa'] ?? null,
            'Nganh' => $data['Nganh'] ?? null,
            'KhoaHoc' => $data['KhoaHoc'] ?? null,
            'VaiTro' => NguoiDungVaiTro::USER,
            'TrangThai' => NguoiDungTrangThai::HOAT_DONG,
        ]);
    }

    /**
     * [HOÀN TẤT ĐĂNG KÝ TỪ PAYLOAD ĐÃ XÁC MINH OTP]
     *
     * @param  array<string, mixed>  $payload
     */
    public function registerFromVerifiedPayload(array $payload): NguoiDung
    {
        return DB::transaction(function () use ($payload): NguoiDung {
            return NguoiDung::query()->create([
                'TenTaiKhoan' => $payload['TenTaiKhoan'],
                'MatKhauHash' => $payload['password'],
                'MSSV' => $payload['MSSV'],
                'HoTen' => $payload['HoTen'],
                'SDT' => $payload['SDT'] ?? null,
                'Email' => $payload['Email'],
                'NgaySinh' => $payload['NgaySinh'],
                'Khoa' => $payload['Khoa'] ?? null,
                'Nganh' => $payload['Nganh'] ?? null,
                'KhoaHoc' => $payload['KhoaHoc'] ?? null,
                'VaiTro' => NguoiDungVaiTro::USER,
                'TrangThai' => NguoiDungTrangThai::HOAT_DONG,
            ]);
        });
    }

    /**
     * [XÁC THỰC ĐĂNG NHẬP NGƯỜI DÙNG]
     * - Giới hạn số lần thử (RateLimiter) tối đa 5 lần thử sai / 60 giây để chống tấn công Brute-force.
     * - Cho phép đăng nhập linh hoạt bằng: Tên tài khoản, Email, hoặc MSSV.
     * - Kiểm tra mật khẩu (Hash::check) và trạng thái tài khoản (phải đang hoạt động HOAT_DONG).
     * - Ghi nhận phiên đăng nhập Auth::guard('web')->login() kèm tùy chọn ghi nhớ (Remember Me).
     */
    public function login(string $identifier, string $password, bool $remember, ?string $ipAddress): NguoiDung
    {
        $throttleKey = 'auth-login:'.hash('sha256', mb_strtolower($identifier).'|'.($ipAddress ?? 'unknown'));

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'identifier' => 'Bạn đã thử đăng nhập quá nhiều lần. Vui lòng chờ một phút rồi thử lại.',
            ]);
        }

        $user = NguoiDung::query()
            ->where(function ($query) use ($identifier): void {
                $query->where('TenTaiKhoan', $identifier)
                    ->orWhere('Email', $identifier)
                    ->orWhere('MSSV', $identifier);
            })
            ->first();

        if (
            $user === null
            || $user->TrangThai !== NguoiDungTrangThai::HOAT_DONG
            || ! Hash::check($password, $user->MatKhauHash)
        ) {
            RateLimiter::hit($throttleKey, 60);
            throw new AuthenticationException('Thông tin đăng nhập không chính xác hoặc tài khoản đã bị khóa.');
        }

        RateLimiter::clear($throttleKey);
        Auth::guard('web')->login($user, $remember);

        return $user;
    }

    /**
     * [ĐĂNG XUẤT HỆ THỐNG]
     * - Đăng xuất guard 'web' và xóa thông tin phiên đăng nhập.
     */
    public function logout(): void
    {
        Auth::guard('web')->logout();
    }
}
