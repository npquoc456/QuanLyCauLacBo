<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CauLacBoTrangThai;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ModerateClubRequest;
use App\Models\CauLacBo;
use App\Models\NguoiDung;
use App\Services\AdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminClubController extends Controller
{
    public function __construct(private readonly AdminService $adminService) {}

    public function index(Request $request): View
    {
        $categoryId = $request->filled('category') && ctype_digit((string) $request->query('category'))
            ? (int) $request->query('category')
            : null;

        return view('admin.clubs.index', $this->adminService->getClubsData(
            $request->query('q'),
            $request->query('status'),
            $categoryId,
        ));
    }

    public function moderate(ModerateClubRequest $request, CauLacBo $cauLacBo): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof NguoiDung, 403);

        $validated = $request->validated();
        $newStatus = CauLacBoTrangThai::from($validated['TrangThai']);
        $this->adminService->moderateClub(
            $cauLacBo,
            $actor,
            $newStatus,
            $validated['LyDoTrangThai'] ?? null,
        );

        $message = match ($newStatus) {
            CauLacBoTrangThai::DANG_HOAT_DONG => "Đã duyệt / kích hoạt hoạt động cho CLB {$cauLacBo->TenCLB}.",
            CauLacBoTrangThai::BI_KHOA => "Đã khóa CLB {$cauLacBo->TenCLB}.",
            CauLacBoTrangThai::NGUNG_HOAT_DONG => "Đã chuyển CLB {$cauLacBo->TenCLB} sang trạng thái Ngừng hoạt động.",
            CauLacBoTrangThai::TU_CHOI => "Đã từ chối phê duyệt CLB {$cauLacBo->TenCLB}.",
            default => "Đã cập nhật trạng thái CLB {$cauLacBo->TenCLB} thành {$newStatus->label()}.",
        };

        return redirect()->back()->with('success', $message);
    }
}
