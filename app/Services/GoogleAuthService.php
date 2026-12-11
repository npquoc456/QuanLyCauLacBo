<?php

namespace App\Services;

use App\Enums\NguoiDungTrangThai;
use App\Enums\NguoiDungVaiTro;
use App\Models\NguoiDung;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class GoogleAuthService
{
    /**
     * Tạo người dùng mới từ thông tin Google + Form hoàn tất.
     *
     * @param  array<string, mixed>  $pending  Thông tin từ session Google
     * @param  array<string, mixed>  $validated  Dữ liệu đã validate từ form
     */
    public function createUser(array $pending, array $validated): NguoiDung
    {
        $username = $this->generateUsername($pending['Email']);

        return NguoiDung::create([
            'TenTaiKhoan' => $username,
            'MatKhauHash' => Hash::make($validated['password']),
            'MSSV' => $validated['MSSV'],
            'HoTen' => $validated['HoTen'],
            'SDT' => $validated['SDT'] ?? null,
            'Email' => $pending['Email'],
            'NgaySinh' => $validated['NgaySinh'],
            'Khoa' => $validated['Khoa'] ?? null,
            'Nganh' => $validated['Nganh'] ?? null,
            'KhoaHoc' => $validated['KhoaHoc'] ?? null,
            'VaiTro' => NguoiDungVaiTro::USER,
            'TrangThai' => NguoiDungTrangThai::HOAT_DONG,
            'URLAnhDaiDien' => $pending['avatar'] ?? null,
        ]);
    }

    private function generateUsername(string $email): string
    {
        $base = preg_replace('/[^A-Za-z0-9_-]/', '', Str::before($email, '@'));
        $base = $base !== '' ? $base : 'user';
        $username = $base;
        $i = 1;
        while (NguoiDung::where('TenTaiKhoan', $username)->exists()) {
            $username = $base.$i++;
        }

        return $username;
    }
}
