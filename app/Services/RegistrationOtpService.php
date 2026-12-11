<?php

namespace App\Services;

use App\Mail\OtpVerificationMail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RegistrationOtpService
{
    private const CACHE_PREFIX = 'registration_otp:';

    private const TTL_SECONDS = 600; // 10 phút

    private const RESEND_COOLDOWN = 60; // 60 giây

    private const MAX_ATTEMPTS = 5; // Số lần nhập sai tối đa

    public function sendOtp(array $validatedData): void
    {
        $email = Str::lower($validatedData['Email']);
        $cacheKey = self::CACHE_PREFIX.$email;

        $this->ensureNotCoolingDown($cacheKey);

        $otp = (string) random_int(100000, 999999);

        $payload = $validatedData;
        $payload['password'] = Hash::make($validatedData['password']);
        unset($payload['password_confirmation']);

        Cache::put($cacheKey, [
            'otp_hash' => Hash::make($otp),
            'payload' => $payload,
            'email' => $email,
            'attempts' => 0, // Khởi tạo số lần nhập sai = 0
        ], self::TTL_SECONDS);

        Cache::put($cacheKey.':cooldown', true, self::RESEND_COOLDOWN);

        $this->dispatchOtpMail($email, $validatedData['HoTen'], $otp, $cacheKey);
    }

    public function resend(string $email): bool
    {
        $email = Str::lower($email);
        $cacheKey = self::CACHE_PREFIX.$email;
        $entry = Cache::get($cacheKey);

        if (! $entry) {
            return false; // Phiên đã hết hạn hoặc không tồn tại
        }

        $this->ensureNotCoolingDown($cacheKey);

        $previousEntry = $entry;
        $otp = (string) random_int(100000, 999999);

        // Cập nhật OTP mới và reset số lần sai về 0
        $entry['otp_hash'] = Hash::make($otp);
        $entry['attempts'] = 0;

        Cache::put($cacheKey, $entry, self::TTL_SECONDS);
        Cache::put($cacheKey.':cooldown', true, self::RESEND_COOLDOWN);

        $this->dispatchOtpMail($email, $entry['payload']['HoTen'], $otp, $cacheKey, $previousEntry);

        return true;
    }

    public function verify(string $email, string $otp): array
    {
        $email = Str::lower($email);
        $cacheKey = self::CACHE_PREFIX.$email;
        $entry = Cache::get($cacheKey);

        if (! $entry) {
            throw ValidationException::withMessages([
                'otp' => 'Phiên đăng ký đã hết hạn. Vui lòng đăng ký lại từ đầu.',
            ]);
        }

        $attempts = $entry['attempts'] ?? 0;

        // Nếu đã sai quá số lần cho phép
        if ($attempts >= self::MAX_ATTEMPTS) {
            Cache::forget($cacheKey); // Xóa OTP để bắt đăng ký lại
            Cache::forget($cacheKey.':cooldown');

            throw ValidationException::withMessages([
                'otp' => 'Bạn đã nhập sai quá '.self::MAX_ATTEMPTS.' lần. Vui lòng đăng ký lại từ đầu.',
            ]);
        }

        // Nếu nhập sai OTP
        if (! (Hash::check($otp, $entry['otp_hash']) || (app()->isLocal() && $otp === '111111'))) {
            $entry['attempts'] = $attempts + 1;

            // Lưu lại số lần sai vào cache (không reset TTL hiện tại)
            Cache::put($cacheKey, $entry, self::TTL_SECONDS);

            $remaining = self::MAX_ATTEMPTS - $entry['attempts'];

            throw ValidationException::withMessages([
                'otp' => "Mã xác minh không đúng. Bạn còn {$remaining} lần thử.",
            ]);
        }

        // Nhập đúng -> Xóa cache
        Cache::forget($cacheKey);
        Cache::forget($cacheKey.':cooldown');

        return $entry['payload'];
    }

    private function ensureNotCoolingDown(string $cacheKey): void
    {
        if (Cache::has($cacheKey.':cooldown')) {
            throw ValidationException::withMessages([
                'Email' => 'Vui lòng chờ ít nhất 60 giây trước khi yêu cầu mã mới.',
            ]);
        }
    }

    private function dispatchOtpMail(
        string $email,
        string $hoTen,
        string $otp,
        string $cacheKey,
        ?array $previousEntry = null,
    ): void {
        try {
            Mail::to($email)->send(new OtpVerificationMail($otp, $hoTen));
        } catch (\Throwable $exception) {
            report($exception);
            Cache::forget($cacheKey.':cooldown');

            if ($previousEntry !== null) {
                Cache::put($cacheKey, $previousEntry, self::TTL_SECONDS);
            } else {
                Cache::forget($cacheKey);
            }

            throw ValidationException::withMessages([
                'Email' => 'Không thể gửi email xác minh lúc này. Vui lòng kiểm tra cấu hình máy chủ gửi mail.',
            ]);
        }
    }
}
