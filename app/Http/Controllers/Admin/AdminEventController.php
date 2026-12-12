<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SuKienKiemDuyet;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ModerateEventRequest;
use App\Models\NguoiDung;
use App\Models\SuKien;
use App\Services\AdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminEventController extends Controller
{
    public function __construct(private readonly AdminService $adminService) {}

    public function index(Request $request): View
    {
        $clubId = $request->filled('ma_clb') && ctype_digit((string) $request->query('ma_clb'))
            ? (int) $request->query('ma_clb')
            : null;
        $categoryId = $request->filled('danh_muc') && ctype_digit((string) $request->query('danh_muc'))
            ? (int) $request->query('danh_muc')
            : null;

        return view('admin.events.index', $this->adminService->getEventsData(
            $request->query('q'),
            $request->query('moderation'),
            $request->query('time_status'),
            $clubId,
            $categoryId,
        ));
    }

    public function show(int $suKien): View
    {
        return view('admin.events.show', $this->adminService->getEventDetail($suKien));
    }

    public function moderate(ModerateEventRequest $request, SuKien $suKien): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof NguoiDung, 403);

        $validated = $request->validated();
        $newStatus = SuKienKiemDuyet::from($validated['TrangThaiKiemDuyet']);

        $this->adminService->moderateEvent(
            $suKien,
            $actor,
            $newStatus,
            $validated['LyDoKiemDuyet'] ?? null,
        );

        $message = match ($newStatus) {
            SuKienKiemDuyet::DA_DUYET => "Đã duyệt và hiển thị sự kiện {$suKien->TenSuKien}.",
            SuKienKiemDuyet::CHO_DUYET => "Đã chuyển sự kiện {$suKien->TenSuKien} sang trạng thái Chờ kiểm duyệt.",
            SuKienKiemDuyet::DA_AN => "Đã ẩn sự kiện {$suKien->TenSuKien} do vi phạm quy định.",
            SuKienKiemDuyet::DA_HUY => "Đã hủy sự kiện {$suKien->TenSuKien} do vi phạm quy định.",
        };

        return redirect()->back()->with('success', $message);
    }
}
