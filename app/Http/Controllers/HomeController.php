<?php

namespace App\Http\Controllers;

use App\Models\NguoiDung;
use App\Services\HomeDashboardService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * [TRANG CHỦ HỆ THỐNG - UNICLUB HOME DASHBOARD]
     * - Lấy thông tin người dùng đang đăng nhập (nếu có).
     * - Gọi HomeDashboardService::getDashboardData() tổng hợp toàn bộ số liệu thống kê:
     *   + Tổng quan hoạt động, số CLB, số thành viên, sự kiện sắp diễn ra.
     *   + Danh sách các đợt tuyển quân đang mở đơn nhận hồ sơ.
     *   + Lịch hoạt động và các CLB nổi bật.
     * - Trả về view 'home'.
     */
    public function __invoke(HomeDashboardService $homeDashboardService): View
    {
        $user = Auth::guard('web')->user();

        return view('home', $homeDashboardService->getDashboardData(
            $user instanceof NguoiDung ? $user : null,
        ));
    }
}
