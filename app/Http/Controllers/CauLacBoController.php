<?php

namespace App\Http\Controllers;

use App\Enums\CauLacBoTrangThai;
use App\Enums\NguoiDungVaiTro;
use App\Enums\ThanhVienTrangThai;
use App\Http\Requests\CauLacBoRequest;
use App\Models\NguoiDung;
use App\Services\CauLacBoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CauLacBoController extends Controller
{
    public function __construct(private readonly CauLacBoService $cauLacBoService) {}

    /**
     * [1. DANH SÁCH CÂU LẠC BỘ]
     * Hiển thị danh sách câu lạc bộ trên hệ thống với 2 tab:
     * - Tab 'managed': Các câu lạc bộ do người dùng hiện tại quản trị (hoặc toàn bộ CLB nếu là Admin).
     * - Tab 'joined': Các câu lạc bộ mà người dùng hiện tại đã tham gia với tư cách thành viên.
     * Route: GET /caulacbo (name: caulacbo.index)
     */
    public function index(Request $request): View
    {
        $user = $request->user() instanceof NguoiDung ? $request->user() : null;

        if ($request->query('tab') === 'joined') {
            return view('caulacbo.index', [
                'tab' => 'joined',
                ...$this->cauLacBoService->getJoinedClubsData($request->query('q'), $user),
            ]);
        }

        return view('caulacbo.index', $this->cauLacBoService->getManagementData(
            $request->query('q'),
            $request->query('filter'),
            $request->query('category'),
            $user,
        ) + [
            'tab' => 'managed',
            'joinedClubCount' => $this->cauLacBoService->getJoinedClubCount($user),
        ]);
    }

    /**
     * [2. DANH SÁCH THÀNH VIÊN CỦA CLB]
     * Hiển thị bảng thành viên của CLB gồm:
     * - Thông tin thành viên, MSSV, ban chuyên môn, chức vụ, trạng thái hoạt động.
     * - Tự động đồng bộ các hồ sơ ứng tuyển đã duyệt sang trạng thái Chờ phê duyệt (CHO_PHE_DUYET).
     * - Các nút thao tác: Cấp quyền, Chi tiết (kèm nút tải CV), Rời CLB, Xóa, Phê duyệt / Từ chối ứng viên.
     * Route: GET /caulacbo/{caulacbo}/thanh-vien (name: caulacbo.members)
     */
    public function members(Request $request, string $caulacbo): View
    {
        $user = $request->user() instanceof NguoiDung ? $request->user() : null;
        if ($user !== null && ! $this->cauLacBoService->canManageClub($user, (int) $caulacbo)) {
            abort(403, 'Bạn không có quyền quản lý câu lạc bộ này.');
        }

        return view('caulacbo.members', [
            ...$this->cauLacBoService->getClubMembersData(
                $caulacbo,
                $request->query('q'),
                $request->query('role'),
                $request->query('status'),
            ),
            'managementNavigation' => $this->cauLacBoService->getManagementNavigationData((int) $caulacbo),
            'canManage' => $user === null || $this->cauLacBoService->canManageClub($user, (int) $caulacbo),
            'isOwner' => $user === null || $this->cauLacBoService->isClubOwner($user, (int) $caulacbo),
        ]);
    }

    /**
     * [3. TẠO CÂU LẠC BỘ MỚI]
     * Xử lý lưu thông tin CLB mới, upload logo CLB vào storage và tự động gán người tạo làm Chủ nhiệm.
     * Route: POST /caulacbo (name: caulacbo.store)
     */
    public function store(CauLacBoRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = $request->user() instanceof NguoiDung ? $request->user() : null;

        if ($user !== null && $user->VaiTro !== NguoiDungVaiTro::ADMIN) {
            $data['TrangThai'] = CauLacBoTrangThai::CHO_DUYET->value;
        } else {
            $data['TrangThai'] ??= CauLacBoTrangThai::DANG_HOAT_DONG->value;
            if (
                $user !== null
                && in_array($data['TrangThai'], [CauLacBoTrangThai::DANG_HOAT_DONG->value, CauLacBoTrangThai::HOAT_DONG->value], true)
            ) {
                $data['NgayDuyet'] = now();
                $data['MaNguoiDuyet'] = $user->MaNguoiDung;
            }
        }

        $club = $this->cauLacBoService->create($data);
        $message = $club->TrangThai === CauLacBoTrangThai::CHO_DUYET
            ? 'Đã gửi yêu cầu tạo câu lạc bộ. Vui lòng chờ Quản trị viên phê duyệt.'
            : 'Đã tạo câu lạc bộ.';

        return redirect()
            ->route('caulacbo.index')
            ->withFragment('club-'.$club->MaCLB)
            ->with('success', $message);
    }

    /**
     * [4. CẬP NHẬT THÔNG TIN CÂU LẠC BỘ]
     * Cập nhật thông tin, thay đổi logo CLB, danh mục và trạng thái hoạt động.
     * Route: PUT/PATCH /caulacbo/{caulacbo} (name: caulacbo.update)
     */
    public function update(CauLacBoRequest $request, string $caulacbo): RedirectResponse
    {
        $user = $request->user() instanceof NguoiDung ? $request->user() : null;
        if ($user !== null && ! $this->cauLacBoService->canManageClub($user, (int) $caulacbo)) {
            abort(403, 'Bạn không có quyền quản lý câu lạc bộ này.');
        }

        $data = $request->validated();
        if ($user !== null && $user->VaiTro !== NguoiDungVaiTro::ADMIN) {
            $existingClub = $this->cauLacBoService->getById($caulacbo);
            $restrictedStatuses = [
                CauLacBoTrangThai::CHO_DUYET,
                CauLacBoTrangThai::TU_CHOI,
                CauLacBoTrangThai::BI_KHOA,
                CauLacBoTrangThai::NGUNG_HOAT_DONG,
            ];
            $restrictedValues = array_map(
                static fn (CauLacBoTrangThai $status): string => $status->value,
                $restrictedStatuses,
            );

            if (
                in_array($existingClub->TrangThai, $restrictedStatuses, true)
                || (isset($data['TrangThai']) && in_array($data['TrangThai'], $restrictedValues, true))
            ) {
                unset($data['TrangThai']);
            }
        }

        $this->cauLacBoService->update($caulacbo, $data);

        return redirect()->route('caulacbo.index')->with('success', 'Đã cập nhật câu lạc bộ.');
    }

    /**
     * [5. XÓA CÂU LẠC BỘ]
     * Xóa câu lạc bộ khỏi hệ thống (yêu cầu quyền quản lý CLB).
     * Route: DELETE /caulacbo/{caulacbo} (name: caulacbo.destroy)
     */
    public function destroy(Request $request, string $caulacbo): RedirectResponse
    {
        $user = $request->user() instanceof NguoiDung ? $request->user() : null;
        if ($user !== null && ! $this->cauLacBoService->canManageClub($user, (int) $caulacbo)) {
            abort(403, 'Bạn không có quyền quản lý câu lạc bộ này.');
        }

        $this->cauLacBoService->delete($caulacbo);

        return redirect()->route('caulacbo.index')->with('success', 'Đã xóa câu lạc bộ.');
    }

    /**
     * [6. CẬP NHẬT CHỨC VỤ / PHÊ DUYỆT ỨNG VIÊN PHỎNG VẤN]
     * - Cấp quyền / thay đổi chức vụ thành viên (Chủ nhiệm, Phó chủ nhiệm, Trưởng ban, Thành viên).
     * - Phê duyệt ứng viên sau phỏng vấn: chuyển từ CHO_PHE_DUYET -> DANG_HOAT_DONG.
     * - Từ chối ứng viên: chuyển sang DA_ROI_CLB.
     * Route: PATCH /caulacbo/{caulacbo}/thanh-vien/{thanhVien} (name: caulacbo.members.update)
     */
    public function updateMember(Request $request, string $caulacbo, string $thanhVien): RedirectResponse
    {
        $user = $request->user() instanceof NguoiDung ? $request->user() : null;
        if ($user !== null && ! $this->cauLacBoService->canManageClub($user, (int) $caulacbo)) {
            abort(403, 'Bạn không có quyền quản lý câu lạc bộ này.');
        }

        $validated = $request->validate([
            'ChucVu' => ['required', 'string', 'max:100'],
            'TrangThai' => ['sometimes', 'nullable', 'string', Rule::enum(ThanhVienTrangThai::class)],
        ]);

        $status = $validated['TrangThai'] ?? null;
        $this->cauLacBoService->updateMemberRole(
            (int) $caulacbo,
            (int) $thanhVien,
            $validated['ChucVu'],
            $status,
        );

        $message = match ($status) {
            ThanhVienTrangThai::DANG_HOAT_DONG->value => 'Đã phê duyệt chính thức thành viên vào câu lạc bộ.',
            ThanhVienTrangThai::DA_ROI_CLB->value => 'Đã từ chối tiếp nhận ứng viên vào câu lạc bộ.',
            default => 'Đã cập nhật vai trò và quyền hạn của thành viên.',
        };

        return redirect()
            ->route('caulacbo.members', $caulacbo)
            ->with('success', $message);
    }

    /**
     * [7. XÓA THÀNH VIÊN KHỎI CLB]
     * Chủ nhiệm xóa thành viên chính thức khỏi danh sách CLB.
     * Route: DELETE /caulacbo/{caulacbo}/thanh-vien/{thanhVien} (name: caulacbo.members.destroy)
     */
    public function destroyMember(Request $request, string $caulacbo, string $thanhVien): RedirectResponse
    {
        $user = $request->user() instanceof NguoiDung ? $request->user() : null;
        if ($user === null) {
            abort(401);
        }

        $this->cauLacBoService->destroyMember((int) $caulacbo, (int) $thanhVien, $user);

        return redirect()
            ->route('caulacbo.members', $caulacbo)
            ->with('success', 'Đã xóa thành viên khỏi câu lạc bộ thành công.');
    }

    /**
     * [8. GỬI YÊU CẦU RỜI CÂU LẠC BỘ]
     * Thành viên tự gửi yêu cầu rời CLB. Trạng thái chuyển thành CHO_DUYET_ROI để chờ Chủ nhiệm duyệt.
     * Route: POST /caulacbo/{caulacbo}/thanh-vien/{thanhVien}/roi (name: caulacbo.members.requestLeave)
     */
    public function requestLeave(Request $request, string $caulacbo, string $thanhVien): RedirectResponse
    {
        $user = $request->user() instanceof NguoiDung ? $request->user() : null;
        if ($user === null) {
            abort(401);
        }

        $this->cauLacBoService->requestLeaveClub((int) $caulacbo, (int) $thanhVien, $user);

        return redirect()
            ->route('caulacbo.members', $caulacbo)
            ->with('success', 'Đã gửi yêu cầu rời câu lạc bộ. Vui lòng chờ Chủ quản phê duyệt.');
    }

    /**
     * [9. CHỦ NHIỆM DUYỆT CHO THÀNH VIÊN RỜI CLB]
     * Chủ nhiệm bấm "Duyệt rời" để chấp thuận yêu cầu rời của thành viên (xóa khỏi danh sách thành viên).
     * Route: POST /caulacbo/{caulacbo}/thanh-vien/{thanhVien}/duyet-roi (name: caulacbo.members.approveLeave)
     */
    public function approveLeave(Request $request, string $caulacbo, string $thanhVien): RedirectResponse
    {
        $user = $request->user() instanceof NguoiDung ? $request->user() : null;
        if ($user === null) {
            abort(401);
        }

        $this->cauLacBoService->approveLeaveClub((int) $caulacbo, (int) $thanhVien, $user);

        return redirect()
            ->route('caulacbo.members', $caulacbo)
            ->with('success', 'Đã phê duyệt cho thành viên rời câu lạc bộ.');
    }

    /**
     * [10. TỪ CHỐI YÊU CẦU RỜI / HỦY YÊU CẦU RỜI]
     * - Chủ nhiệm bấm "Giữ lại" để từ chối yêu cầu rời, giữ thành viên ở lại CLB (về lại DANG_HOAT_DONG).
     * - Hoặc chính thành viên bấm "Hủy yêu cầu" để rút lại yêu cầu xin rời của mình.
     * Route: POST /caulacbo/{caulacbo}/thanh-vien/{thanhVien}/tu-choi-roi (name: caulacbo.members.rejectLeave)
     */
    public function rejectLeave(Request $request, string $caulacbo, string $thanhVien): RedirectResponse
    {
        $user = $request->user() instanceof NguoiDung ? $request->user() : null;
        if ($user === null) {
            abort(401);
        }

        $membership = $this->cauLacBoService->rejectLeaveClub((int) $caulacbo, (int) $thanhVien, $user);

        $msg = $membership->MaNguoiDung === $user->MaNguoiDung
            ? 'Đã hủy yêu cầu rời câu lạc bộ.'
            : 'Đã từ chối yêu cầu rời và giữ lại thành viên trong CLB.';

        return redirect()
            ->route('caulacbo.members', $caulacbo)
            ->with('success', $msg);
    }
}
