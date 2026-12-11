<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventRegistrationRequest;
use App\Models\NguoiDung;
use App\Services\RegistrationPortalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegistrationPortalController extends Controller
{
    public function __construct(
        private readonly RegistrationPortalService $portalService,
    ) {}

    /**
     * Hiển thị trang Cổng Đăng ký Hoạt động & Sự kiện (sự kiện mở ĐK + CLB đang tuyển).
     */
    public function index(Request $request): View
    {
        $user = $request->user() instanceof NguoiDung ? $request->user() : null;

        return view('portal.index', $this->portalService->getPortalData(
            $user,
            $request->query('q'),
            $request->query('event_filter'),
            $request->query('club_filter'),
        ));
    }

    /**
     * Lưu thông tin đăng ký tham gia sự kiện của sinh viên.
     */
    public function registerEvent(StoreEventRegistrationRequest $request, string $suKien): RedirectResponse
    {
        $user = $this->authenticatedUser($request);

        $this->portalService->registerEvent(
            (int) $suKien,
            $user,
            $request->validated(),
        );

        return redirect()
            ->route('portal.index')
            ->with('success', 'Đăng ký tham gia sự kiện thành công! Thông tin của bạn đã được lưu vào hệ thống.');
    }

    /**
     * Hủy đăng ký sự kiện khi còn trong thời hạn và chưa điểm danh.
     */
    public function cancelEvent(Request $request, string $suKien): RedirectResponse
    {
        $user = $this->authenticatedUser($request);

        $this->portalService->cancelEventRegistration(
            (int) $suKien,
            $user,
        );

        return redirect()
            ->route('portal.index')
            ->with('success', 'Đã hủy đăng ký sự kiện thành công.');
    }

    private function authenticatedUser(Request $request): NguoiDung
    {
        $user = $request->user();
        abort_unless($user instanceof NguoiDung, 403);

        return $user;
    }
}
