<?php

namespace App\Http\Middleware;

use App\Enums\NguoiDungTrangThai;
use App\Models\NguoiDung;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next, ?string $permission = null): Response
    {
        $user = $request->user();

        if (! $user instanceof NguoiDung) {
            return redirect()->route('login');
        }

        if ($user->TrangThai !== NguoiDungTrangThai::HOAT_DONG) {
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

        if (! $user->isAdmin()) {
            abort(403, 'Chỉ tài khoản Quản trị viên (Admin) mới có quyền truy cập khu vực này.');
        }

        if ($permission !== null) {
            $allowedPermissions = explode('|', $permission);
            $hasAny = false;

            foreach ($allowedPermissions as $perm) {
                if ($user->hasAdminPermission(trim($perm))) {
                    $hasAny = true;
                    break;
                }
            }

            if (! $hasAny) {
                abort(403, 'Tài khoản Admin của bạn chưa được phân quyền thực hiện chức năng này.');
            }
        }

        return $next($request);
    }
}
