<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AuthLoginRequest;
use App\Http\Requests\AuthRegisterRequest;
use App\Http\Requests\ResendRegistrationOtpRequest;
use App\Http\Requests\VerifyRegistrationOtpRequest;
use App\Http\Resources\NguoiDungResource;
use App\Services\AuthService;
use App\Services\RegistrationOtpService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthApiController extends Controller
{
    public function __construct(private readonly AuthService $authService) {}

    /**
     * [API ĐĂNG KÝ TÀI KHOẢN]
     * - Bước 1: Tiếp nhận thông tin đăng ký sinh viên qua AuthRegisterRequest và gửi OTP qua email.
     */
    public function register(AuthRegisterRequest $request, RegistrationOtpService $otpService): JsonResponse
    {
        $otpService->sendOtp($request->validated());

        return response()->json([
            'message' => 'Mã xác minh đã được gửi đến email của bạn. Vui lòng kiểm tra hộp thư.',
            'requires_verification' => true,
            'email' => $request->validated('Email'),
        ]);
    }

    /**
     * [API XÁC MINH OTP VÀ TẠO TÀI KHOẢN]
     */
    public function verifyRegistration(
        VerifyRegistrationOtpRequest $request,
        RegistrationOtpService $otpService,
    ): JsonResponse {
        $payload = $otpService->verify($request->validated('Email'), $request->validated('otp'));
        $user = $this->authService->registerFromVerifiedPayload($payload);

        return response()->json([
            'message' => 'Xác minh email thành công. Tài khoản đã được tạo, bạn có thể đăng nhập.',
            'user' => new NguoiDungResource($user),
            'redirect' => route('login', ['registered' => 1]),
        ], 201);
    }

    /**
     * [API GỬI LẠI MÃ OTP ĐĂNG KÝ]
     */
    public function resendOtp(ResendRegistrationOtpRequest $request, RegistrationOtpService $otpService): JsonResponse
    {
        $sent = $otpService->resend($request->validated('Email'));

        if (! $sent) {
            return response()->json([
                'message' => 'Phiên đăng ký đã hết hạn. Vui lòng đăng ký lại từ đầu.',
            ], 422);
        }

        return response()->json(['message' => 'Mã xác minh mới đã được gửi.']);
    }

    /**
     * [API ĐĂNG NHẬP HỆ THỐNG]
     * - Tiếp nhận tài khoản (Email, MSSV, Username) và mật khẩu.
     * - Gọi AuthService::login() xác thực.
     * - Tạo lại Session ID ($request->session()->regenerate()) chống Session Fixation.
     * - Trả về dữ liệu JSON kèm đường dẫn chuyển hướng về trang chủ.
     */
    public function login(AuthLoginRequest $request): JsonResponse
    {
        try {
            $user = $this->authService->login(
                $request->string('identifier')->toString(),
                $request->string('password')->toString(),
                $request->boolean('remember'),
                $request->ip(),
            );
        } catch (AuthenticationException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }

        $request->session()->regenerate();

        $defaultRedirect = $user->isAdmin() ? $user->defaultAdminRoute() : route('home');

        return response()->json([
            'message' => 'Đăng nhập thành công.',
            'user' => new NguoiDungResource($user),
            'redirect' => redirect()->intended($defaultRedirect)->getTargetUrl(),
        ]);
    }

    /**
     * [API LẤY THÔNG TIN NGƯỜI DÙNG ĐANG ĐĂNG NHẬP]
     */
    public function me(): JsonResponse
    {
        $user = Auth::guard('web')->user();

        abort_if($user === null, 401, 'Bạn chưa đăng nhập.');

        return response()->json(['user' => new NguoiDungResource($user)]);
    }

    /**
     * [API ĐĂNG XUẤT]
     */
    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Đã đăng xuất.']);
    }
}
