<?php

namespace App\Http\Controllers;

use App\Enums\DotTuyenTrangThai;
use App\Http\Requests\ProfileUpdateRequest;
use App\Models\CauLacBo;
use App\Models\DotTuyenThanhVien;
use App\Models\NguoiDung;
use App\Models\SuKien;
use App\Services\AuthService;
use App\Services\PasswordResetService;
use App\Services\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthPageController extends Controller
{
    /**
     * [HIỂN THỊ TRANG ĐĂNG NHẬP]
     * - Nếu đã đăng nhập: chuyển hướng về trang chủ 'home'.
     * - Chưa đăng nhập: trả về view 'auth.login' kèm dữ liệu sự kiện / đợt tuyển nổi bật bên banner.
     */
    public function login(): View|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect()->route('home');
        }

        return view('auth.login', $this->getAuthPromoData());
    }

    /**
     * [HIỂN THỊ TRANG ĐĂNG KÝ TÀI KHOẢN]
     * - Nếu đã đăng nhập: chuyển hướng về trang chủ 'home'.
     * - Chưa đăng nhập: trả về view 'auth.register' kèm dữ liệu thống kê bên banner.
     */
    public function register(): View|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect()->route('home');
        }

        return view('auth.register', $this->getAuthPromoData());
    }

    /**
     * [HIỂN THỊ TRANG CÀI ĐẶT THÔNG TIN CÁ NHÂN]
     * - Yêu cầu đăng nhập (nếu chưa đăng nhập chuyển hướng về trang login).
     * - Trả về view 'auth.settings' với thông tin người dùng hiện tại.
     */
    public function settings(): View|RedirectResponse
    {
        if (! Auth::guard('web')->check()) {
            return redirect()->route('login');
        }

        return view('auth.settings', ['user' => Auth::guard('web')->user()]);
    }

    /**
     * [CẬP NHẬT THÔNG TIN CÁ NHÂN & ẢNH ĐẠI DIỆN]
     * - Xác thực dữ liệu qua ProfileUpdateRequest (họ tên, số điện thoại, mật khẩu mới, file ảnh đại diện).
     * - Gọi ProfileService::update() để cập nhật thông tin và upload ảnh đại diện vào thư mục public.
     * - Chuyển hướng lại trang settings kèm thông báo thành công.
     */
    public function updateSettings(ProfileUpdateRequest $request, ProfileService $profileService): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof NguoiDung, 403);

        $profileService->update($user, $request->validated());

        return redirect()->route('settings')->with('status', 'Thông tin cá nhân đã được cập nhật.');
    }

    /**
     * [ĐĂNG XUẤT HỆ THỐNG]
     * - Gọi AuthService::logout() hủy phiên đăng nhập.
     * - Invalidate session và làm mới mã token bảo mật CSRF.
     * - Chuyển hướng về trang chủ.
     */
    public function logout(Request $request, AuthService $authService): RedirectResponse
    {
        $authService->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Bạn đã đăng xuất.');
    }

    /**
     * [LẤY DỮ LIỆU SỰ KIỆN / ĐỢT TUYỂN QUẢNG BÁ CHO TRANG AUTH]
     * - Tìm sự kiện đang diễn ra hoặc sắp diễn ra để hiển thị trên banner.
     * - Nếu không có sự kiện thì tìm đợt tuyển thành viên mới nhất đang mở.
     * - Đếm tổng số CLB, số người dùng và số sự kiện trên toàn hệ thống.
     *
     * @return array{featuredEvent: ?SuKien, featuredRecruitment: ?DotTuyenThanhVien, platformStats: array{clubs: int, users: int, events: int}}
     */
    public function getAuthPromoData(): array
    {
        $now = now();

        // 1. Tìm sự kiện đang diễn ra hoặc sắp diễn ra
        $activeEvent = SuKien::query()
            ->with('cauLacBo')
            ->where('ThoiGianBatDau', '<=', $now)
            ->where('ThoiGianKetThuc', '>=', $now)
            ->orderBy('ThoiGianKetThuc', 'asc')
            ->first();

        if (! $activeEvent) {
            $activeEvent = SuKien::query()
                ->with('cauLacBo')
                ->where('ThoiGianBatDau', '>', $now)
                ->orderBy('ThoiGianBatDau', 'asc')
                ->first();
        }

        if (! $activeEvent) {
            $activeEvent = SuKien::query()
                ->with('cauLacBo')
                ->latest('ThoiGianBatDau')
                ->first();
        }

        // 2. Nếu không có sự kiện, tìm đợt tuyển thành viên đang mở tuyển (hoặc mới nhất)
        $activeRecruitment = null;
        if (! $activeEvent) {
            $activeRecruitment = DotTuyenThanhVien::query()
                ->with('cauLacBo')
                ->where('TrangThai', DotTuyenTrangThai::DANG_TUYEN)
                ->latest('NgayBatDau')
                ->first()
                ?? DotTuyenThanhVien::query()
                    ->with('cauLacBo')
                    ->where('LaBanNhap', false)
                    ->latest('NgayBatDau')
                    ->first();
        }

        return [
            'featuredEvent' => $activeEvent,
            'featuredRecruitment' => $activeRecruitment,
            'platformStats' => [
                'clubs' => CauLacBo::query()->count(),
                'users' => NguoiDung::query()->count(),
                'events' => SuKien::query()->count(),
            ],
        ];
    }

    public function showForgotPassword(): View|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect()->route('home');
        }

        return view('auth.forgot-password', $this->getAuthPromoData());
    }

    public function showResetPassword(Request $request): View|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect()->route('home');
        }

        $email = (string) $request->query('email', '');
        abort_if($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL), 404);

        return view('auth.reset-password', [
            'email' => $email,
            'verified' => app(PasswordResetService::class)->isVerified($email),
        ] + $this->getAuthPromoData());
    }
}
