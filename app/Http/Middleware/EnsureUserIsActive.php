<?php

namespace App\Http\Middleware;

use App\Enums\NguoiDungTrangThai;
use App\Models\NguoiDung;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        if ($user instanceof NguoiDung && $user->TrangThai !== NguoiDungTrangThai::HOAT_DONG) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Tài khoản của bạn đã bị khóa hoặc ngừng hoạt động.',
                ], 403);
            }

            return redirect()
                ->route('login')
                ->with('error', 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ Quản trị viên.');
        }

        return $next($request);
    }
}
