<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\ResendResetOtpRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Requests\VerifyResetOtpRequest;
use App\Services\PasswordResetService;
use Illuminate\Http\JsonResponse;

class PasswordResetApiController extends Controller
{
    public function __construct(private readonly PasswordResetService $passwordResetService) {}

    public function sendOtp(ForgotPasswordRequest $request): JsonResponse
    {
        $this->passwordResetService->sendOtp($request->validated('Email'));

        return response()->json([
            'message' => 'Nếu email tồn tại trong hệ thống, mã xác minh đã được gửi. Vui lòng kiểm tra hộp thư (kể cả Spam).',
            'email' => $request->validated('Email'),
        ]);
    }

    public function resendOtp(ResendResetOtpRequest $request): JsonResponse
    {
        $sent = $this->passwordResetService->resend($request->validated('Email'));

        if (! $sent) {
            return response()->json([
                'message' => 'Phiên đặt lại mật khẩu đã hết hạn. Vui lòng quay lại trang Quên mật khẩu để bắt đầu lại.',
                'code' => 'otp_session_expired',
            ], 422);
        }

        return response()->json(['message' => 'Mã xác minh mới đã được gửi.']);
    }

    public function verifyOtp(VerifyResetOtpRequest $request): JsonResponse
    {
        $this->passwordResetService->verifyOtp(
            $request->validated('Email'),
            $request->validated('otp'),
        );

        return response()->json([
            'message' => 'Xác minh OTP thành công. Vui lòng nhập mật khẩu mới.',
            'verified' => true,
        ]);
    }

    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $user = $this->passwordResetService->resetPassword(
            $request->validated('Email'),
            $request->validated('password'),
        );

        if ($user === null) {
            return response()->json([
                'message' => 'Không tìm thấy tài khoản. Vui lòng thử lại từ đầu.',
            ], 422);
        }

        return response()->json([
            'message' => 'Đặt lại mật khẩu thành công. Bạn có thể đăng nhập bằng mật khẩu mới.',
            'redirect' => route('login', ['reset' => 1]),
        ]);
    }
}
