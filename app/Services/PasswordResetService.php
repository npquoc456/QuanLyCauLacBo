<?php

namespace App\Services;

use App\Mail\PasswordResetOtpMail;
use App\Models\NguoiDung;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PasswordResetService
{
    private const CACHE_PREFIX = 'password_reset:';

    private const TTL_SECONDS = 600;          // OTP sống 10 phút

    private const VERIFIED_TTL = 300;          // Sau khi verify, có 5 phút để đổi pass

    private const RESEND_COOLDOWN = 60;

    private const MAX_ATTEMPTS = 5;

    public function sendOtp(string $email): bool
    {
        $email = Str::lower($email);
        $cacheKey = self::CACHE_PREFIX.$email;

        $this->ensureNotCoolingDown($cacheKey);

        // Set cooldown luôn (kể cả email không tồn tại) để tránh enumeration
        Cache::put($cacheKey.':cooldown', true, self::RESEND_COOLDOWN);
        Cache::forget($cacheKey.':verified');

        $user = NguoiDung::query()->where('Email', $email)->first();
        if ($user === null) {
            return false;
        }

        $otp = (string) random_int(100000, 999999);

        Cache::put($cacheKey, [
            'otp_hash' => Hash::make($otp),
            'email' => $email,
            'attempts' => 0,
        ], self::TTL_SECONDS);

        $this->dispatchResetMail($email, $user->HoTen, $otp, $cacheKey);

        return true;
    }

    public function resend(string $email): bool
    {
        $email = Str::lower($email);
        $cacheKey = self::CACHE_PREFIX.$email;
        $entry = Cache::get($cacheKey);

        if (! $entry) {
            return false;
        }

        $this->ensureNotCoolingDown($cacheKey);

        $user = NguoiDung::query()->where('Email', $email)->first();
        if ($user === null) {
            return false;
        }

        $previousEntry = $entry;
        $otp = (string) random_int(100000, 999999);

        $entry['otp_hash'] = Hash::make($otp);
        $entry['attempts'] = 0;

        Cache::put($cacheKey, $entry, self::TTL_SECONDS);
        Cache::put($cacheKey.':cooldown', true, self::RESEND_COOLDOWN);

        $this->dispatchResetMail($email, $user->HoTen, $otp, $cacheKey, $previousEntry);

        return true;
    }

    /**
     * Bước 1: xác minh OTP. Nếu đúng → đánh dấu verified trong cache.
     *
     * @throws ValidationException
     */
    public function verifyOtp(string $email, string $otp): void
    {
        $email = Str::lower($email);
        $cacheKey = self::CACHE_PREFIX.$email;
        $entry = Cache::get($cacheKey);

        if (! $entry) {
            throw ValidationException::withMessages([
                'otp' => 'Phiên đặt lại mật khẩu đã hết hạn. Vui lòng quay lại trang Quên mật khẩu.',
            ]);
        }

        $attempts = $entry['attempts'] ?? 0;

        if ($attempts >= self::MAX_ATTEMPTS) {
            $this->clear($email);
            throw ValidationException::withMessages([
                'otp' => 'Bạn đã nhập sai quá '.self::MAX_ATTEMPTS.' lần. Vui lòng quay lại trang Quên mật khẩu.',
            ]);
        }

        if (! Hash::check($otp, $entry['otp_hash'])) {
            $entry['attempts'] = $attempts + 1;
            Cache::put($cacheKey, $entry, self::TTL_SECONDS);

            $remaining = self::MAX_ATTEMPTS - $entry['attempts'];
            throw ValidationException::withMessages([
                'otp' => "Mã xác minh không đúng. Bạn còn {$remaining} lần thử.",
            ]);
        }

        // OTP đúng → xoá OTP, đánh dấu verified
        Cache::forget($cacheKey);
        Cache::forget($cacheKey.':cooldown');
        Cache::put($cacheKey.':verified', true, self::VERIFIED_TTL);
    }

    /**
     * Bước 2: đổi mật khẩu. Yêu cầu đã verify OTP trước đó.
     */
    public function resetPassword(string $email, string $newPassword): ?NguoiDung
    {
        $email = Str::lower($email);
        $verifiedKey = self::CACHE_PREFIX.$email.':verified';

        if (! Cache::has($verifiedKey)) {
            throw ValidationException::withMessages([
                'Email' => 'Phiên xác minh đã hết hạn. Vui lòng xác minh OTP lại.',
            ]);
        }

        $user = NguoiDung::query()->where('Email', $email)->first();
        if ($user === null) {
            return null;
        }

        $user->MatKhauHash = Hash::make($newPassword);
        $user->save();

        Cache::forget($verifiedKey);

        return $user;
    }

    public function isVerified(string $email): bool
    {
        return Cache::has(self::CACHE_PREFIX.Str::lower($email).':verified');
    }

    private function clear(string $email): void
    {
        $cacheKey = self::CACHE_PREFIX.Str::lower($email);
        Cache::forget($cacheKey);
        Cache::forget($cacheKey.':cooldown');
        Cache::forget($cacheKey.':verified');
    }

    private function ensureNotCoolingDown(string $cacheKey): void
    {
        if (Cache::has($cacheKey.':cooldown')) {
            throw ValidationException::withMessages([
                'Email' => 'Vui lòng chờ ít nhất 60 giây trước khi yêu cầu mã mới.',
            ]);
        }
    }

    private function dispatchResetMail(
        string $email,
        string $hoTen,
        string $otp,
        string $cacheKey,
        ?array $previousEntry = null,
    ): void {
        try {
            Mail::to($email)->send(new PasswordResetOtpMail($otp, $hoTen));
        } catch (\Throwable $exception) {
            report($exception);
            Cache::forget($cacheKey.':cooldown');

            if ($previousEntry !== null) {
                Cache::put($cacheKey, $previousEntry, self::TTL_SECONDS);
            } else {
                Cache::forget($cacheKey);
            }

            throw ValidationException::withMessages([
                'Email' => 'Không thể gửi email đặt lại mật khẩu lúc này. Vui lòng kiểm tra cấu hình máy chủ gửi mail.',
            ]);
        }
    }
}
