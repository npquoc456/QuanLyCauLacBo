<?php

namespace App\Services;

use App\Enums\CauLacBoTrangThai;
use App\Enums\DonUngTrangThai;
use App\Enums\NguoiDungVaiTro;
use App\Enums\ThanhVienTrangThai;
use App\Models\CauLacBo;
use App\Models\DanhMucCLB;
use App\Models\DonUngTuyen;
use App\Models\NguoiDung;
use App\Models\SuKien;
use App\Models\ThanhVienCLB;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class CauLacBoService
{
    /**
     * [LẤY DANH SÁCH CÂU LẠC BỘ ĐÃ THAM GIA CỦA NGƯỜI DÙNG]
     * - Lọc ra các CLB mà sinh viên đang tham gia (DANG_HOAT_DONG hoặc TAM_NGHI).
     * - Phân loại rõ: CLB đang quản lý (Ban chủ nhiệm) vs CLB đã tham gia (Thành viên / CTV).
     * - Thống kê số lượng thành viên chính thức, cộng tác viên, sự kiện mới nhất của từng CLB.
     * - Hỗ trợ tìm kiếm theo tên CLB, mã CLB hoặc chức vụ.
     *
     * @return array{
     *     joinedClubs: Collection<int, ThanhVienCLB>,
     *     joinedClubCount: int,
     *     managedClubCount: int,
     *     officialCount: int,
     *     collaboratorCount: int,
     *     activeClubCount: int,
     *     otherClubCount: int,
     *     search: string
     * }
     */
    public function getJoinedClubsData(?string $search, ?NguoiDung $user): array
    {
        $memberships = $user === null
            ? collect()
            : ThanhVienCLB::query()
                ->with(['cauLacBo.suKiens'])
                ->where('MaNguoiDung', $user->MaNguoiDung)
                ->whereIn('TrangThai', [
                    ThanhVienTrangThai::DANG_HOAT_DONG->value,
                    ThanhVienTrangThai::TAM_NGHI->value,
                ])
                ->get()
                ->filter(fn (ThanhVienCLB $membership): bool => $membership->cauLacBo !== null)
                ->groupBy('MaCLB')
                ->map(fn (Collection $clubMemberships): ThanhVienCLB => $clubMemberships->first(
                    fn (ThanhVienCLB $membership): bool => $this->isManagementRole($membership->ChucVu),
                ) ?? $clubMemberships->first())
                ->values();

        $managedClubCount = $memberships
            ->filter(fn (ThanhVienCLB $membership): bool => $this->isManagementRole($membership->ChucVu))
            ->count();
        $allJoinedClubs = $memberships
            ->reject(fn (ThanhVienCLB $membership): bool => $this->isManagementRole($membership->ChucVu))
            ->values();
        $activeClubCount = $allJoinedClubs
            ->filter(fn (ThanhVienCLB $membership): bool => $membership->TrangThai === ThanhVienTrangThai::DANG_HOAT_DONG)
            ->count();

        foreach ($allJoinedClubs as $membership) {
            $club = $membership->cauLacBo;
            $clubEvents = $club->suKiens->sortByDesc('ThoiGianBatDau');
            $club->setAttribute('events_count', $clubEvents->count());
            $club->setAttribute('latest_event', $clubEvents->first());
        }

        $joinedClubCount = $allJoinedClubs->count();
        $officialCount = $allJoinedClubs->filter(fn (ThanhVienCLB $membership): bool => ! $this->isCollaboratorRole($membership->ChucVu))->count();
        $collaboratorCount = $allJoinedClubs->filter(fn (ThanhVienCLB $membership): bool => $this->isCollaboratorRole($membership->ChucVu))->count();
        $otherClubCount = $memberships->reject(
            fn (ThanhVienCLB $membership): bool => $this->isManagementRole($membership->ChucVu)
                || $membership->TrangThai === ThanhVienTrangThai::DANG_HOAT_DONG,
        )->count();
        $joinedClubs = $allJoinedClubs;
        $search = trim($search ?? '');

        $search = trim($search ?? '');

        if ($search !== '') {
            $normalizedSearch = Str::lower($search);
            $joinedClubs = $joinedClubs->filter(
                fn (ThanhVienCLB $membership): bool => str_contains(Str::lower($membership->cauLacBo->TenCLB), $normalizedSearch)
                    || str_contains((string) $membership->MaCLB, $search)
                    || str_contains(Str::lower($membership->ChucVu), $normalizedSearch),
            )->values();
        }

        return [
            'joinedClubs' => $joinedClubs,
            'joinedClubCount' => $joinedClubCount,
            'managedClubCount' => $managedClubCount,
            'officialCount' => $officialCount,
            'collaboratorCount' => $collaboratorCount,
            'activeClubCount' => $activeClubCount,
            'otherClubCount' => $otherClubCount,
            'search' => $search,
        ];
    }

    /**
     * [ĐẾM SỐ LƯỢNG CÂU LẠC BỘ ĐÃ THAM GIA]
     * - Chỉ đếm các CLB mà sinh viên tham gia với vai trò thành viên thông thường (không tính các CLB do mình quản lý).
     */
    public function getJoinedClubCount(?NguoiDung $user): int
    {
        if ($user === null) {
            return 0;
        }

        return ThanhVienCLB::query()
            ->where('MaNguoiDung', $user->MaNguoiDung)
            ->whereHas('cauLacBo')
            ->whereIn('TrangThai', [
                ThanhVienTrangThai::DANG_HOAT_DONG->value,
                ThanhVienTrangThai::TAM_NGHI->value,
            ])
            ->get(['MaCLB', 'ChucVu'])
            ->groupBy('MaCLB')
            ->reject(fn (Collection $clubMemberships): bool => $clubMemberships->contains(
                fn (ThanhVienCLB $membership): bool => $this->isManagementRole($membership->ChucVu),
            ))
            ->count();
    }

    /**
     * [ĐỒNG BỘ ỨNG VIÊN ĐƯỢC DUYỆT SANG DANH SÁCH THÀNH VIÊN CHỜ PHÊ DUYỆT]
     * - Quét toàn bộ đơn ứng tuyển có trạng thái 'DA_DUYET' của các đợt tuyển thuộc CLB.
     * - Nếu ứng viên chưa có trong bảng `thanh_vien_c_l_b_s`, tự động thêm mới với trạng thái 'CHO_PHE_DUYET'.
     */
    public function syncPendingMembersFromApprovedApplications(int $clubId): void
    {
        $approvedApplications = DonUngTuyen::query()
            ->with(['viTri'])
            ->where('TrangThai', DonUngTrangThai::DA_DUYET->value)
            ->whereHas('viTri.dotTuyen', fn ($builder) => $builder->where('MaCLB', $clubId))
            ->get();

        foreach ($approvedApplications as $app) {
            if (! $app->MaNguoiUngTuyen) {
                continue;
            }

            $membership = ThanhVienCLB::query()
                ->where('MaCLB', $clubId)
                ->where('MaNguoiDung', $app->MaNguoiUngTuyen)
                ->first();

            if (! $membership) {
                ThanhVienCLB::query()->create([
                    'MaCLB' => $clubId,
                    'MaNguoiDung' => $app->MaNguoiUngTuyen,
                    'ChucVu' => $app->viTri?->TenViTri ?: 'Thành viên',
                    'NgayThamGia' => $app->NgayCapNhat ?? $app->NgayNopDon ?? now(),
                    'TrangThai' => ThanhVienTrangThai::CHO_PHE_DUYET,
                ]);
            }
        }
    }

    /**
     * [LẤY DỮ LIỆU DANH SÁCH THÀNH VIÊN CÂU LẠC BỘ]
     * - Tự động đồng bộ ứng viên vừa được duyệt qua syncPendingMembersFromApprovedApplications().
     * - Thống kê số lượng theo trạng thái: Đang hoạt động, Tạm nghỉ, Chờ phê duyệt, Chờ duyệt rời CLB.
     * - Hỗ trợ tìm kiếm theo Họ tên, MSSV, Email, Tên tài khoản.
     * - Lọc theo Chức vụ/Vai trò và Trạng thái hoạt động.
     * - Sắp xếp ưu tiên: đưa hồ sơ Chờ phê duyệt và Chờ duyệt rời lên trước, phân trang 10 thành viên/trang.
     *
     * @return array{
     *     club: CauLacBo,
     *     members: LengthAwarePaginator<int, ThanhVienCLB>,
     *     totalMembers: int,
     *     activeMembers: int,
     *     pausedMembers: int,
     *     pendingMembers: int,
     *     pendingLeaveMembers: int,
     *     roles: array<string, int>,
     *     search: string,
     *     roleFilter: string,
     *     statusFilter: string
     * }
     */
    public function getClubMembersData(string $clubId, ?string $search, ?string $role, ?string $status): array
    {
        $club = CauLacBo::query()->findOrFail($clubId);
        $this->syncPendingMembersFromApprovedApplications($club->MaCLB);

        $baseQuery = ThanhVienCLB::query()
            ->where('MaCLB', $club->MaCLB)
            ->whereNotNull('MaNguoiDung')
            ->whereHas('nguoiDung')
            ->where('TrangThai', '!=', ThanhVienTrangThai::DA_ROI_CLB->value);

        $totalMembers = (clone $baseQuery)->distinct()->count('MaNguoiDung');
        $activeMembers = (clone $baseQuery)
            ->where('TrangThai', ThanhVienTrangThai::DANG_HOAT_DONG->value)
            ->distinct()
            ->count('MaNguoiDung');
        $pausedMembers = (clone $baseQuery)
            ->where('TrangThai', ThanhVienTrangThai::TAM_NGHI->value)
            ->distinct()
            ->count('MaNguoiDung');
        $pendingMembers = (clone $baseQuery)
            ->where('TrangThai', ThanhVienTrangThai::CHO_PHE_DUYET->value)
            ->distinct()
            ->count('MaNguoiDung');
        $pendingLeaveMembers = (clone $baseQuery)
            ->where('TrangThai', ThanhVienTrangThai::CHO_DUYET_ROI->value)
            ->distinct()
            ->count('MaNguoiDung');
        $roles = (clone $baseQuery)
            ->selectRaw('ChucVu, COUNT(DISTINCT MaNguoiDung) AS members_count')
            ->groupBy('ChucVu')
            ->orderBy('ChucVu')
            ->pluck('members_count', 'ChucVu')
            ->map(static fn ($count): int => (int) $count)
            ->all();

        $search = trim($search ?? '');
        $roleFilter = trim($role ?? '');
        $validStatuses = array_map(
            static fn (ThanhVienTrangThai $memberStatus): string => $memberStatus->value,
            ThanhVienTrangThai::cases(),
        );
        $statusFilter = in_array($status, $validStatuses, true) ? $status : '';

        $query = (clone $baseQuery)->with('nguoiDung');
        if ($search !== '') {
            $query->whereHas('nguoiDung', function ($userQuery) use ($search): void {
                $userQuery->where('HoTen', 'like', "%{$search}%")
                    ->orWhere('MSSV', 'like', "%{$search}%")
                    ->orWhere('Email', 'like', "%{$search}%")
                    ->orWhere('TenTaiKhoan', 'like', "%{$search}%");
            });
        }

        if ($roleFilter !== '' && array_key_exists($roleFilter, $roles)) {
            $query->where('ChucVu', $roleFilter);
        } else {
            $roleFilter = '';
        }

        if ($statusFilter !== '') {
            $query->where('TrangThai', $statusFilter);
        }

        $members = $query
            ->orderByRaw('CASE WHEN TrangThai = ? THEN 0 WHEN TrangThai = ? THEN 1 ELSE 2 END', [
                ThanhVienTrangThai::CHO_PHE_DUYET->value,
                ThanhVienTrangThai::CHO_DUYET_ROI->value,
            ])
            ->orderBy('MaThanhVien')
            ->paginate(10)
            ->withQueryString();

        return [
            'club' => $club,
            'members' => $members,
            'totalMembers' => $totalMembers,
            'activeMembers' => $activeMembers,
            'pausedMembers' => $pausedMembers,
            'pendingMembers' => $pendingMembers,
            'pendingLeaveMembers' => $pendingLeaveMembers,
            'roles' => $roles,
            'search' => $search,
            'roleFilter' => $roleFilter,
            'statusFilter' => $statusFilter,
        ];
    }

    /**
     * [LẤY DỮ LIỆU ĐIỀU HƯỚNG QUẢN LÝ CLB]
     * - Trả về số lượng thành viên, sự kiện, đợt tuyển để hiển thị trên thanh tab/header quản lý CLB.
     *
     * @return array{club: CauLacBo, memberCount: int, eventCount: int, recruitmentCount: int}|null
     */
    public function getManagementNavigationData(?int $clubId): ?array
    {
        if ($clubId === null) {
            return null;
        }

        $club = CauLacBo::query()->find($clubId);
        if ($club === null) {
            return null;
        }

        return [
            'club' => $club,
            'memberCount' => $club->memberships()
                ->whereNotNull('MaNguoiDung')
                ->whereHas('nguoiDung')
                ->where('TrangThai', '!=', ThanhVienTrangThai::DA_ROI_CLB->value)
                ->distinct()
                ->count('MaNguoiDung'),
            'eventCount' => $club->suKiens()->count(),
            'recruitmentCount' => $club->dotTuyenThanhViens()->count(),
        ];
    }

    /**
     * [KIỂM TRA CHỨC VỤ QUẢN LÝ / BAN CHỦ NHIỆM]
     * - Kiểm tra xem tên chức vụ có chứa các từ khóa lãnh đạo như Chủ nhiệm, Chủ tịch, Trưởng CLB, Phó CLB, Trưởng ban, v.v.
     */
    public function isManagementRole(?string $role): bool
    {
        if ($role === null || trim($role) === '') {
            return false;
        }

        $normalizedRole = preg_replace('/[^A-Z0-9]+/', ' ', Str::upper(Str::ascii($role))) ?? '';

        return Str::contains($normalizedRole, [
            'CHU NHIEM',
            'CHU TICH',
            'TRUONG CLB',
            'PHO CLB',
            'TRUONG BAN',
            'PHO BAN',
            'DONG SANG LAP',
            'QUAN LY',
            'MANAGER',
            'PRESIDENT',
            'ADMIN',
        ]);
    }

    /**
     * [KIỂM TRA QUYỀN QUẢN LÝ CÂU LẠC BỘ]
     * - Quản trị viên hệ thống (Admin) có toàn quyền.
     * - Thành viên phải đang hoạt động ('DANG_HOAT_DONG') và có chức vụ thuộc ban chủ nhiệm/quản lý.
     */
    public function canManageClub(?NguoiDung $user, CauLacBo|int|string $club): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->VaiTro === NguoiDungVaiTro::ADMIN) {
            return true;
        }

        $clubId = $club instanceof CauLacBo ? $club->MaCLB : (int) $club;

        return ThanhVienCLB::query()
            ->where('MaCLB', $clubId)
            ->where('MaNguoiDung', $user->MaNguoiDung)
            ->where('TrangThai', ThanhVienTrangThai::DANG_HOAT_DONG->value)
            ->get(['ChucVu'])
            ->contains(fn (ThanhVienCLB $membership): bool => $this->isManagementRole($membership->ChucVu));
    }

    /**
     * [KIỂM TRA CÓ PHẢI CHỦ NHIỆM CAO NHẤT CỦA CÂU LẠC BỘ]
     * - Chỉ người giữ vai trò Chủ nhiệm, Chủ tịch, Trưởng CLB, Sáng lập viên mới là Club Owner (loại trừ Phó chủ nhiệm, Phó ban).
     * - Dùng để cấp đặc quyền tối cao: chỉ Chủ nhiệm mới có quyền xóa thành viên khỏi CLB.
     */
    public function isClubOwner(?NguoiDung $user, CauLacBo|int|string $club): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->VaiTro === NguoiDungVaiTro::ADMIN) {
            return true;
        }

        $clubId = $club instanceof CauLacBo ? $club->MaCLB : (int) $club;

        return ThanhVienCLB::query()
            ->where('MaCLB', $clubId)
            ->where('MaNguoiDung', $user->MaNguoiDung)
            ->where('TrangThai', ThanhVienTrangThai::DANG_HOAT_DONG->value)
            ->get(['ChucVu'])
            ->contains(function (ThanhVienCLB $membership): bool {
                $normalized = preg_replace('/[^A-Z0-9]+/', ' ', Str::upper(Str::ascii($membership->ChucVu ?? ''))) ?? '';

                return Str::contains($normalized, ['CHU NHIEM', 'CHU TICH', 'TRUONG CLB', 'PRESIDENT', 'DONG SANG LAP'])
                    && ! Str::contains($normalized, ['PHO CHU NHIEM', 'PHO CLB', 'PHO CHU TICH', 'PHO BAN']);
            });
    }

    /**
     * [CẬP NHẬT CHỨC VỤ & TRẠNG THÁI THÀNH VIÊN]
     * - Cập nhật chức vụ (Chủ nhiệm, Phó ban, Thành viên, CTV...).
     * - Nếu chuyển sang trạng thái 'DA_ROI_CLB': tự động cập nhật các đơn ứng tuyển trước đây thành 'TU_CHOI'.
     */
    public function updateMemberRole(int $clubId, int $memberId, string $role, ?string $status = null): ThanhVienCLB
    {
        $membership = ThanhVienCLB::query()
            ->where('MaCLB', $clubId)
            ->where('MaThanhVien', $memberId)
            ->firstOrFail();

        $membership->ChucVu = trim($role);

        if ($status !== null && ThanhVienTrangThai::tryFrom($status) !== null) {
            $membership->TrangThai = ThanhVienTrangThai::from($status);

            if ($membership->TrangThai === ThanhVienTrangThai::DA_ROI_CLB && $membership->MaNguoiDung) {
                DonUngTuyen::query()
                    ->where('MaNguoiUngTuyen', $membership->MaNguoiDung)
                    ->whereHas('viTri.dotTuyen', fn ($builder) => $builder->where('MaCLB', $clubId))
                    ->where('TrangThai', DonUngTrangThai::DA_DUYET->value)
                    ->update([
                        'TrangThai' => DonUngTrangThai::TU_CHOI->value,
                        'NgayCapNhat' => now(),
                    ]);
            }
        }

        $membership->save();

        return $membership;
    }

    /**
     * [XÓA THÀNH VIÊN KHỎI CÂU LẠC BỘ]
     * - Chỉ có Chủ nhiệm CLB mới có quyền xóa.
     * - Chặn không cho Chủ nhiệm tự xóa chính mình khỏi CLB.
     * - Cập nhật trạng thái đơn ứng tuyển liên quan về 'TU_CHOI'.
     * - Xóa bản ghi thành viên khỏi bảng `thanh_vien_c_l_b_s`.
     */
    public function destroyMember(int $clubId, int $memberId, NguoiDung $user): void
    {
        if (! $this->isClubOwner($user, $clubId)) {
            abort(403, 'Chỉ có chủ nhiệm câu lạc bộ mới có quyền xóa thành viên.');
        }

        $membership = ThanhVienCLB::query()
            ->where('MaCLB', $clubId)
            ->where('MaThanhVien', $memberId)
            ->firstOrFail();

        if ($membership->MaNguoiDung === $user->MaNguoiDung) {
            abort(400, 'Chủ nhiệm không thể tự xóa chính mình khỏi câu lạc bộ.');
        }

        if ($membership->MaNguoiDung) {
            DonUngTuyen::query()
                ->where('MaNguoiUngTuyen', $membership->MaNguoiDung)
                ->whereHas('viTri.dotTuyen', fn ($builder) => $builder->where('MaCLB', $clubId))
                ->where('TrangThai', DonUngTrangThai::DA_DUYET->value)
                ->update([
                    'TrangThai' => DonUngTrangThai::TU_CHOI->value,
                    'NgayCapNhat' => now(),
                ]);
        }

        $membership->delete();
    }

    /**
     * [GỬI YÊU CẦU XIN RỜI CÂU LẠC BỘ]
     * - Chỉ tài khoản bản thân mới được gửi yêu cầu rời cho chính mình.
     * - Chủ nhiệm muốn rời phải bàn giao/chuyển quyền cho thành viên khác trước.
     * - Đổi trạng thái sang 'CHO_DUYET_ROI' để chờ Ban chủ nhiệm phê duyệt.
     */
    public function requestLeaveClub(int $clubId, int $memberId, NguoiDung $user): ThanhVienCLB
    {
        $membership = ThanhVienCLB::query()
            ->where('MaCLB', $clubId)
            ->where('MaThanhVien', $memberId)
            ->firstOrFail();

        if ($membership->MaNguoiDung !== $user->MaNguoiDung) {
            abort(403, 'Bạn chỉ có thể gửi yêu cầu rời cho tài khoản của chính mình.');
        }

        if ($this->isClubOwner($user, $clubId)) {
            abort(400, 'Bạn là Chủ nhiệm câu lạc bộ. Để rời câu lạc bộ, vui lòng chuyển giao quyền Chủ nhiệm cho thành viên khác trước.');
        }

        $membership->TrangThai = ThanhVienTrangThai::CHO_DUYET_ROI;
        $membership->save();

        return $membership;
    }

    /**
     * [PHÊ DUYỆT YÊU CẦU RỜI CÂU LẠC BỘ]
     * - Chỉ Ban chủ nhiệm / người có quyền quản lý CLB mới có quyền phê duyệt.
     * - Cập nhật các đơn ứng tuyển liên quan về 'TU_CHOI'.
     * - Xóa bản ghi thành viên khỏi CLB.
     */
    public function approveLeaveClub(int $clubId, int $memberId, NguoiDung $user): void
    {
        if (! $this->canManageClub($user, $clubId)) {
            abort(403, 'Bạn không có quyền quản lý câu lạc bộ này.');
        }

        $membership = ThanhVienCLB::query()
            ->where('MaCLB', $clubId)
            ->where('MaThanhVien', $memberId)
            ->firstOrFail();

        if ($membership->MaNguoiDung) {
            DonUngTuyen::query()
                ->where('MaNguoiUngTuyen', $membership->MaNguoiDung)
                ->whereHas('viTri.dotTuyen', fn ($builder) => $builder->where('MaCLB', $clubId))
                ->where('TrangThai', DonUngTrangThai::DA_DUYET->value)
                ->update([
                    'TrangThai' => DonUngTrangThai::TU_CHOI->value,
                    'NgayCapNhat' => now(),
                ]);
        }

        $membership->delete();
    }

    /**
     * [TỪ CHỐI HOẶC HỦY YÊU CẦU RỜI CÂU LẠC BỘ]
     * - Cho phép tài khoản bản thân tự hủy yêu cầu rút rời, hoặc Ban chủ nhiệm từ chối cho rời.
     * - Khôi phục trạng thái thành viên trở lại 'DANG_HOAT_DONG'.
     */
    public function rejectLeaveClub(int $clubId, int $memberId, NguoiDung $user): ThanhVienCLB
    {
        $membership = ThanhVienCLB::query()
            ->where('MaCLB', $clubId)
            ->where('MaThanhVien', $memberId)
            ->firstOrFail();

        $isSelf = $membership->MaNguoiDung === $user->MaNguoiDung;
        $canManage = $this->canManageClub($user, $clubId);

        if (! $isSelf && ! $canManage) {
            abort(403, 'Bạn không có quyền hủy hoặc từ chối yêu cầu rời.');
        }

        $membership->TrangThai = ThanhVienTrangThai::DANG_HOAT_DONG;
        $membership->save();

        return $membership;
    }

    /**
     * [KIỂM TRA CHỨC VỤ CÓ PHẢI CỘNG TÁC VIÊN (CTV)]
     */
    private function isCollaboratorRole(?string $role): bool
    {
        if ($role === null) {
            return false;
        }

        return Str::contains(Str::lower(Str::ascii($role)), ['cong tac vien', 'ctv']);
    }

    /**
     * [LẤY DỮ LIỆU QUẢN LÝ CÂU LẠC BỘ]
     * - Nếu là người dùng thông thường (không phải Admin), chỉ lấy các CLB mà người dùng có quyền quản lý.
     * - Tải danh sách sự kiện và gắn số lượng sự kiện, sự kiện mới nhất cho mỗi CLB.
     * - Hỗ trợ lọc theo trạng thái hoạt động (active), danh mục CLB, và từ khóa tìm kiếm.
     *
     * @return array{
     *     clubs: Collection<int, CauLacBo>,
     *     categories: array<int, int>,
     *     categoryCounts: array<int, int>,
     *     search: string,
     *     filter: string,
     *     stats: array{clubs: int, activeClubs: int, events: int}
     * }
     */
    public function getManagementData(?string $search, ?string $filter, ?string $category, ?NguoiDung $user = null): array
    {
        $query = CauLacBo::query()->with('danhMuc')->orderByDesc('NgayTao')->orderByDesc('MaCLB');

        if ($user !== null && $user->VaiTro !== NguoiDungVaiTro::ADMIN) {
            $managedClubIds = ThanhVienCLB::query()
                ->where('MaNguoiDung', $user->MaNguoiDung)
                ->where('TrangThai', ThanhVienTrangThai::DANG_HOAT_DONG->value)
                ->get(['MaCLB', 'ChucVu'])
                ->filter(fn (ThanhVienCLB $membership): bool => $this->isManagementRole($membership->ChucVu))
                ->pluck('MaCLB')
                ->unique()
                ->all();

            $query->whereIn('MaCLB', $managedClubIds);
        }

        $allClubs = $query->get();
        $clubIds = $allClubs->pluck('MaCLB');
        $eventsByClub = SuKien::query()
            ->whereIn('MaCLB', $clubIds)
            ->orderByDesc('ThoiGianBatDau')
            ->orderByDesc('MaSuKien')
            ->get()
            ->groupBy('MaCLB');

        foreach ($allClubs as $club) {
            $clubEvents = $eventsByClub->get($club->MaCLB, collect());
            $club->setAttribute('events_count', $clubEvents->count());
            $club->setAttribute('latest_event', $clubEvents->first());
            $club->setAttribute('is_active', $this->isActive($club->TrangThai));
        }

        $search = trim($search ?? '');
        $filter = $filter === 'active' ? 'active' : 'all';
        $clubs = $allClubs;

        if ($search !== '') {
            $normalizedSearch = Str::lower($search);
            $clubs = $clubs->filter(fn (CauLacBo $club): bool => str_contains(Str::lower($club->TenCLB), $normalizedSearch)
                || str_contains((string) $club->MaCLB, $search)
                || str_contains(Str::lower((string) $club->MaDanhMucCLB), $normalizedSearch));
        }

        if ($filter === 'active') {
            $clubs = $clubs->where('is_active', true);
        }

        if ($category !== null && ctype_digit($category)) {
            $clubs = $clubs->where('MaDanhMucCLB', (int) $category);
        }

        return [
            'clubs' => $clubs->values(),
            'categories' => $allClubs->pluck('MaDanhMucCLB')->filter()->unique()->sort()->values()->all(),
            'categoryCounts' => $allClubs->countBy('MaDanhMucCLB')->all(),
            'categoryLabels' => DanhMucCLB::query()->pluck('TenDanhMuc', 'MaDanhMucCLB')->all(),
            'search' => $search,
            'filter' => $filter,
            'stats' => [
                'clubs' => $allClubs->count(),
                'activeClubs' => $allClubs->where('is_active', true)->count(),
                'events' => SuKien::query()->whereIn('MaCLB', $clubIds)->count(),
            ],
        ];
    }

    /**
     * [LẤY TẤT CẢ CÂU LẠC BỘ]
     */
    public function getAll(): Collection
    {
        return CauLacBo::query()->orderByDesc('NgayTao')->orderByDesc('MaCLB')->get();
    }

    /**
     * [LẤY CHI TIẾT CÂU LẠC BỘ THEO MÃ ID]
     */
    public function getById(string $maCLB): CauLacBo
    {
        return CauLacBo::findOrFail($maCLB);
    }

    /**
     * [TẠO CÂU LẠC BỘ MỚI]
     * - Upload ảnh Logo ('clubs/logos') và ảnh bìa ('clubs/backgrounds') vào disk public.
     * - Lưu bản ghi CLB vào CSDL.
     * - Tự động tạo bản ghi thành viên cho người tạo với chức vụ 'CHU_NHIEM' và trạng thái 'DANG_HOAT_DONG'.
     * - Tự động xóa các file ảnh đã lưu nếu gặp lỗi Exception.
     */
    public function create(array $data): CauLacBo
    {
        $storedPaths = [];

        try {
            foreach ($this->imageDirectories() as $field => $directory) {
                if (($data[$field] ?? null) instanceof UploadedFile) {
                    $storedPath = $this->storeImage($data[$field], $directory);
                    $storedPaths[] = $storedPath;
                    $data[$field] = Storage::disk('public')->url($storedPath);
                }
            }

            return DB::transaction(function () use ($data): CauLacBo {
                $club = CauLacBo::create($data);
                $user = Auth::guard('web')->user();

                if ($user instanceof NguoiDung) {
                    ThanhVienCLB::query()->create([
                        'MaCLB' => $club->MaCLB,
                        'MaNguoiDung' => $user->MaNguoiDung,
                        'ChucVu' => 'CHU_NHIEM',
                        'NgayThamGia' => now(),
                        'TrangThai' => ThanhVienTrangThai::DANG_HOAT_DONG,
                    ]);
                }

                return $club;
            });
        } catch (Throwable $exception) {
            $this->deleteStoredImages($storedPaths);

            throw $exception;
        }
    }

    /**
     * [CẬP NHẬT THÔNG TIN CÂU LẠC BỘ]
     * - Upload logo hoặc ảnh bìa mới nếu có.
     * - Cập nhật dữ liệu CLB.
     * - Xóa các file ảnh cũ trên disk public sau khi cập nhật thành công.
     */
    public function update(string $maCLB, array $data): CauLacBo
    {
        $cauLacBo = $this->getById($maCLB);
        $storedPaths = [];
        $oldImageUrls = [];

        try {
            foreach ($this->imageDirectories() as $field => $directory) {
                if (($data[$field] ?? null) instanceof UploadedFile) {
                    $oldImageUrls[] = $cauLacBo->{$field};
                    $storedPath = $this->storeImage($data[$field], $directory);
                    $storedPaths[] = $storedPath;
                    $data[$field] = Storage::disk('public')->url($storedPath);
                }
            }

            $cauLacBo->update($data);
        } catch (Throwable $exception) {
            $this->deleteStoredImages($storedPaths);

            throw $exception;
        }

        foreach ($oldImageUrls as $oldImageUrl) {
            $this->deleteManagedImage($oldImageUrl);
        }

        return $cauLacBo;
    }

    /**
     * [XÓA CÂU LẠC BỘ]
     * - Gỡ liên kết sự kiện (set MaCLB = null) để tránh mất dữ liệu sự kiện.
     * - Xóa bản ghi câu lạc bộ trong CSDL.
     */
    public function delete(string $maCLB): bool
    {
        return DB::transaction(function () use ($maCLB): bool {
            $club = $this->getById($maCLB);
            SuKien::query()->where('MaCLB', $club->MaCLB)->update(['MaCLB' => null]);

            return (bool) $club->delete();
        });
    }

    /**
     * [KIỂM TRA TRẠNG THÁI HOẠT ĐỘNG CỦA CLB]
     */
    private function isActive(?CauLacBoTrangThai $status): bool
    {
        return in_array($status, [
            CauLacBoTrangThai::DANG_HOAT_DONG,
            CauLacBoTrangThai::HOAT_DONG,
        ], true);
    }

    /**
     * [CẤU HÌNH THƯ MỤC LƯU ẢNH TRÊN DISK PUBLIC]
     *
     * @return array<string, string>
     */
    private function imageDirectories(): array
    {
        return [
            'URLLogo' => 'clubs/logos',
            'URLAnhNen' => 'clubs/backgrounds',
        ];
    }

    /**
     * [LƯU FILE ẢNH VÀO DISK PUBLIC]
     */
    private function storeImage(UploadedFile $image, string $directory): string
    {
        $path = $image->store($directory, 'public');

        if ($path === false) {
            throw new \RuntimeException('Không thể lưu ảnh câu lạc bộ vào bộ nhớ.');
        }

        return $path;
    }

    /**
     * [XÓA CÁC FILE ẢNH ĐÃ LƯU KHI GẶP LỖI ROLLBACK]
     *
     * @param  array<int, string>  $paths
     */
    private function deleteStoredImages(array $paths): void
    {
        foreach ($paths as $path) {
            if (! Storage::disk('public')->delete($path)) {
                Log::warning('Could not delete an image after a club save failed.', ['path' => $path]);
            }
        }
    }

    /**
     * [XÓA FILE ẢNH CŨ CỦA CLB KHI THAY THẾ BẰNG ẢNH MỚI]
     */
    private function deleteManagedImage(?string $url): void
    {
        if ($url === null) {
            return;
        }

        $parsedPath = parse_url($url, PHP_URL_PATH) ?? $url;
        $path = ltrim((string) preg_replace('#^/storage/#', '', $parsedPath), '/');

        if (! preg_match('#^clubs/(?:logos|backgrounds)/[A-Za-z0-9._-]+$#', $path)) {
            return;
        }

        $publicDisk = Storage::disk('public');
        if ($publicDisk->exists($path) && ! $publicDisk->delete($path)) {
            Log::warning('Could not delete a replaced club image.', ['path' => $path]);
        }
    }
}
