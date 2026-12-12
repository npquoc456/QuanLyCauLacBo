<?php

namespace App\Http\Controllers;

use App\Enums\NguoiDungTrangThai;
use App\Http\Requests\CompleteGoogleRegisterRequest;
use App\Models\NguoiDung;
use App\Services\GoogleAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    private const SESSION_KEY = 'google_pending_user';

    public function __construct(
        private readonly GoogleAuthService $googleAuthService
    ) {}

    public function redirect()
    {
        if (! $this->hasGoogleConfig()) {
            return redirect()->route('login')
                ->with('error', 'Đăng nhập bằng Google chưa được cấu hình trên máy chủ.');
        }

        return $this->googleDriver()->redirect();
    }

    public function callback(Request $request)
    {
        if (! $this->hasGoogleConfig()) {
            return redirect()->route('login')
                ->with('error', 'Đăng nhập bằng Google chưa được cấu hình trên máy chủ.');
        }

        try {
            $googleUser = $this->googleDriver()->user();
        } catch (\Throwable $e) {
            return redirect()->route('login')
                ->with('error', 'Đăng nhập Google thất bại. Vui lòng thử lại.');
        }

        $email = $googleUser->getEmail();
        if (! $email) {
            return redirect()->route('login')
                ->with('error', 'Không lấy được email từ Google. Vui lòng cấp quyền email.');
        }

        // User đã tồn tại
        $existing = NguoiDung::where('Email', $email)->first();
        if ($existing) {
            if ($existing->TrangThai !== NguoiDungTrangThai::HOAT_DONG) {
                return redirect()->route('login')
                    ->with('error', 'Tài khoản của bạn đã bị khóa.');
            }

            Auth::guard('web')->login($existing, true);

            return redirect()->route('home')
                ->with('status', 'Đăng nhập bằng Google thành công.');
        }

        // Chưa có → lưu session
        $request->session()->put(self::SESSION_KEY, [
            'HoTen' => $googleUser->getName() ?? $googleUser->getNickname() ?? 'Người dùng Google',
            'Email' => $email,
            'avatar' => $googleUser->getAvatar(),
        ]);

        return redirect()->route('google.complete');
    }

    public function showComplete(Request $request)
    {
        $pending = $request->session()->get(self::SESSION_KEY);
        if (! $pending) {
            return redirect()->route('register')
                ->with('error', 'Phiên đăng ký Google đã hết hạn. Vui lòng thử lại.');
        }

        return view('auth.google-complete', ['pending' => $pending]);
    }

    public function complete(CompleteGoogleRegisterRequest $request)
    {
        $pending = $request->session()->get(self::SESSION_KEY);
        if (! $pending) {
            return redirect()->route('register')
                ->with('error', 'Phiên đăng ký Google đã hết hạn. Vui lòng thử lại.');
        }

        // Gọi Service để xử lý tạo user
        $user = $this->googleAuthService->createUser($pending, $request->validated());

        $request->session()->forget(self::SESSION_KEY);
        Auth::guard('web')->login($user, true);

        return redirect()->route('home')
            ->with('status', 'Hoàn tất đăng ký bằng Google. Chào mừng bạn đến UIT Club!');
    }

    private function hasGoogleConfig(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));
    }

    private function googleDriver()
    {
        $driver = Socialite::driver('google');
        $redirectUri = config('services.google.redirect');

        if (! is_string($redirectUri) || trim($redirectUri) === '') {
            $driver->redirectUrl(route('google.callback'));
        }

        return $driver;
    }
}
