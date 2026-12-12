<?php

namespace App\Services;

use App\Enums\AdminQuyen;
use App\Enums\CauLacBoTrangThai;
use App\Enums\DanhMucDungChungNhom;
use App\Enums\NguoiDungTrangThai;
use App\Enums\NguoiDungVaiTro;
use App\Enums\SuKienKiemDuyet;
use App\Enums\SuKienLoai;
use App\Enums\SuKienTrangThai;
use App\Enums\ThanhVienTrangThai;
use App\Enums\TrangThaiDangKy;
use App\Models\CauLacBo;
use App\Models\DangKy;
use App\Models\DanhMucCLB;
use App\Models\DanhMucDungChung;
use App\Models\DanhMucSuKien;
use App\Models\NguoiDung;
use App\Models\SuKien;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class AdminService
{
    /**
     * @return array<string, mixed>
     */
    public function getDashboardData(): array
    {
        $studentsCount = NguoiDung::query()
            ->where('VaiTro', NguoiDungVaiTro::USER->value)
            ->count();
        $activeStudentsCount = NguoiDung::query()
            ->where('VaiTro', NguoiDungVaiTro::USER->value)
            ->where('TrangThai', NguoiDungTrangThai::HOAT_DONG->value)
            ->count();
        $lockedStudentsCount = NguoiDung::query()
            ->where('VaiTro', NguoiDungVaiTro::USER->value)
            ->where('TrangThai', NguoiDungTrangThai::KHONG_HOAT_DONG->value)
            ->count();
        $adminsCount = NguoiDung::query()
            ->where('VaiTro', NguoiDungVaiTro::ADMIN->value)
            ->count();

        $clubsCount = CauLacBo::query()->count();
        $activeClubsCount = CauLacBo::query()
            ->whereIn('TrangThai', [
                CauLacBoTrangThai::DANG_HOAT_DONG->value,
                CauLacBoTrangThai::HOAT_DONG->value,
            ])
            ->count();
        $pendingClubsCount = CauLacBo::query()
            ->where('TrangThai', CauLacBoTrangThai::CHO_DUYET->value)
            ->count();
        $lockedClubsCount = CauLacBo::query()
            ->whereIn('TrangThai', [
                CauLacBoTrangThai::BI_KHOA->value,
                CauLacBoTrangThai::NGUNG_HOAT_DONG->value,
            ])
            ->count();

        $eventsCount = SuKien::query()->count();
        $approvedEventsCount = SuKien::query()
            ->where('TrangThaiKiemDuyet', SuKienKiemDuyet::DA_DUYET->value)
            ->count();
        $pendingEventsCount = SuKien::query()
            ->where('TrangThaiKiemDuyet', SuKienKiemDuyet::CHO_DUYET->value)
            ->count();
        $violatingEventsCount = SuKien::query()
            ->whereIn('TrangThaiKiemDuyet', [
                SuKienKiemDuyet::DA_AN->value,
                SuKienKiemDuyet::DA_HUY->value,
            ])
            ->count();
        $publicEventsCount = SuKien::query()
            ->where('LoaiSuKien', SuKienLoai::CONG_KHAI->value)
            ->count();
        $internalEventsCount = SuKien::query()
            ->where('LoaiSuKien', SuKienLoai::NOI_BO->value)
            ->count();

        $registrationsCount = DangKy::query()
            ->where(function (Builder $query): void {
                $query->whereNull('TrangThai')
                    ->orWhere('TrangThai', '!=', TrangThaiDangKy::HUY_DANG_KY->value);
            })
            ->count();
        $cancelledRegistrationsCount = DangKy::query()
            ->where('TrangThai', TrangThaiDangKy::HUY_DANG_KY->value)
            ->count();
        $checkInsCount = DangKy::query()
            ->where('TrangThai', TrangThaiDangKy::DA_CHECK_IN->value)
            ->count();
        $qrCheckInsCount = DangKy::query()
            ->where('TrangThai', TrangThaiDangKy::DA_CHECK_IN->value)
            ->where('PhuongThucCheckIn', 'QR_SELF')
            ->count();
        $manualCheckInsCount = DangKy::query()
            ->where('TrangThai', TrangThaiDangKy::DA_CHECK_IN->value)
            ->where('PhuongThucCheckIn', 'MANUAL')
            ->count();
        $checkInRate = $registrationsCount > 0
            ? round(($checkInsCount / $registrationsCount) * 100, 1)
            : 0.0;

        $pendingClubs = CauLacBo::query()
            ->with(['danhMuc', 'memberships.nguoiDung'])
            ->where('TrangThai', CauLacBoTrangThai::CHO_DUYET->value)
            ->orderByDesc('NgayTao')
            ->orderByDesc('MaCLB')
            ->limit(5)
            ->get();

        $recentEvents = SuKien::query()
            ->with(['cauLacBo', 'danhMuc'])
            ->withCount([
                'dangKies as active_registrations_count' => function (Builder $query): void {
                    $query->where(function (Builder $sub): void {
                        $sub->whereNull('TrangThai')
                            ->orWhere('TrangThai', '!=', TrangThaiDangKy::HUY_DANG_KY->value);
                    });
                },
                'dangKies as check_ins_count' => function (Builder $query): void {
                    $query->where('TrangThai', TrangThaiDangKy::DA_CHECK_IN->value);
                },
            ])
            ->orderByRaw('CASE WHEN TrangThaiKiemDuyet = ? THEN 0 ELSE 1 END', [SuKienKiemDuyet::CHO_DUYET->value])
            ->latest('created_at')
            ->latest('MaSuKien')
            ->limit(6)
            ->get();

        $topClubs = CauLacBo::query()
            ->with('danhMuc')
            ->withCount([
                'memberships as active_members_count' => function (Builder $query): void {
                    $query->where('TrangThai', ThanhVienTrangThai::DANG_HOAT_DONG->value);
                },
                'suKiens',
            ])
            ->orderByDesc('su_kiens_count')
            ->orderByDesc('active_members_count')
            ->limit(5)
            ->get();

        $recentCheckIns = DangKy::query()
            ->with(['nguoiDung', 'suKien.cauLacBo'])
            ->where('TrangThai', TrangThaiDangKy::DA_CHECK_IN->value)
            ->latest('ThoiGianCheckIn')
            ->limit(5)
            ->get();

        return [
            'stats' => [
                'students' => $studentsCount,
                'active_students' => $activeStudentsCount,
                'locked_students' => $lockedStudentsCount,
                'admins' => $adminsCount,
                'total_accounts' => $studentsCount + $adminsCount,
                'clubs' => $clubsCount,
                'active_clubs' => $activeClubsCount,
                'pending_clubs' => $pendingClubsCount,
                'locked_clubs' => $lockedClubsCount,
                'events' => $eventsCount,
                'approved_events' => $approvedEventsCount,
                'pending_events' => $pendingEventsCount,
                'violating_events' => $violatingEventsCount,
                'public_events' => $publicEventsCount,
                'internal_events' => $internalEventsCount,
                'registrations' => $registrationsCount,
                'cancelled_registrations' => $cancelledRegistrationsCount,
                'check_ins' => $checkInsCount,
                'qr_check_ins' => $qrCheckInsCount,
                'manual_check_ins' => $manualCheckInsCount,
                'check_in_rate' => $checkInRate,
                'club_categories' => DanhMucCLB::query()->count(),
                'event_categories' => DanhMucSuKien::query()->count(),
                'shared_categories' => DanhMucDungChung::query()->count(),
            ],
            'pendingClubs' => $pendingClubs,
            'recentEvents' => $recentEvents,
            'topClubs' => $topClubs,
            'recentCheckIns' => $recentCheckIns,
        ];
    }

    /**
     * @return array{
     *     accounts: LengthAwarePaginator<int, NguoiDung>,
     *     stats: array{total: int, students: int, admins: int, active: int, locked: int},
     *     filters: array{search: string, role: string, status: string}
     * }
     */
    public function getAccountsData(?string $search, ?string $roleFilter, ?string $statusFilter): array
    {
        $search = trim($search ?? '');
        $role = NguoiDungVaiTro::tryFrom((string) $roleFilter)?->value ?? '';
        $status = NguoiDungTrangThai::tryFrom((string) $statusFilter)?->value ?? '';

        $query = NguoiDung::query()
            ->withCount(['memberships', 'registrations'])
            ->orderByRaw('CASE WHEN VaiTro = ? THEN 0 ELSE 1 END', [NguoiDungVaiTro::ADMIN->value])
            ->orderByDesc('MaNguoiDung');

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('HoTen', 'like', "%{$search}%")
                    ->orWhere('TenTaiKhoan', 'like', "%{$search}%")
                    ->orWhere('Email', 'like', "%{$search}%")
                    ->orWhere('MSSV', 'like', "%{$search}%")
                    ->orWhere('SDT', 'like', "%{$search}%");

                if (ctype_digit($search)) {
                    $builder->orWhere('MaNguoiDung', (int) $search);
                }
            });
        }

        if ($role !== '') {
            $query->where('VaiTro', $role);
        }

        if ($status !== '') {
            $query->where('TrangThai', $status);
        }

        return [
            'accounts' => $query->paginate(12)->withQueryString(),
            'stats' => [
                'total' => NguoiDung::query()->count(),
                'students' => NguoiDung::query()->where('VaiTro', NguoiDungVaiTro::USER->value)->count(),
                'admins' => NguoiDung::query()->where('VaiTro', NguoiDungVaiTro::ADMIN->value)->count(),
                'active' => NguoiDung::query()->where('TrangThai', NguoiDungTrangThai::HOAT_DONG->value)->count(),
                'locked' => NguoiDung::query()->where('TrangThai', NguoiDungTrangThai::KHONG_HOAT_DONG->value)->count(),
            ],
            'filters' => [
                'search' => $search,
                'role' => $role,
                'status' => $status,
            ],
        ];
    }

    public function updateAccountStatus(
        NguoiDung $target,
        NguoiDung $actor,
        NguoiDungTrangThai $newStatus,
    ): NguoiDung {
        if ($target->MaNguoiDung === $actor->MaNguoiDung && $newStatus !== NguoiDungTrangThai::HOAT_DONG) {
            throw ValidationException::withMessages([
                'account' => 'Bạn không thể tự khóa tài khoản của chính mình.',
            ]);
        }

        if (
            $target->isAdmin()
            && $newStatus === NguoiDungTrangThai::KHONG_HOAT_DONG
            && ! $this->hasAnotherActiveAdmin($target->MaNguoiDung)
        ) {
            throw ValidationException::withMessages([
                'account' => 'Không thể khóa tài khoản Quản trị viên đang hoạt động cuối cùng của hệ thống.',
            ]);
        }

        $target->TrangThai = $newStatus;
        $target->save();

        if ($newStatus === NguoiDungTrangThai::KHONG_HOAT_DONG && Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $target->MaNguoiDung)->delete();
        }

        return $target;
    }

    /**
     * @param  array<int, string>|null  $permissions
     */
    public function updateAccountPermissions(
        NguoiDung $target,
        NguoiDung $actor,
        NguoiDungVaiTro $newRole,
        ?array $permissions = null,
        string $permissionMode = 'full',
    ): NguoiDung {
        if ($target->MaNguoiDung === $actor->MaNguoiDung) {
            throw ValidationException::withMessages([
                'permissions' => 'Bạn không thể tự thay đổi vai trò hoặc phân quyền của chính mình.',
            ]);
        }

        if (
            $target->isAdmin()
            && $newRole !== NguoiDungVaiTro::ADMIN
            && $target->isActive()
            && ! $this->hasAnotherActiveAdmin($target->MaNguoiDung)
        ) {
            throw ValidationException::withMessages([
                'permissions' => 'Không thể hạ quyền tài khoản Quản trị viên đang hoạt động cuối cùng.',
            ]);
        }

        if ($newRole === NguoiDungVaiTro::USER) {
            $target->VaiTro = NguoiDungVaiTro::USER;
            $target->QuyenAdmin = null;
            $target->save();

            return $target;
        }

        $validValues = AdminQuyen::allValues();
        $selectedPermissions = array_values(array_intersect($validValues, $permissions ?? []));

        if ($permissionMode === 'custom') {
            if ($selectedPermissions === []) {
                throw ValidationException::withMessages([
                    'permissions' => 'Vui lòng chọn ít nhất một quyền quản trị hoặc chọn Toàn quyền Admin.',
                ]);
            }

            $storedPermissions = count($selectedPermissions) === count($validValues)
                ? null
                : $selectedPermissions;
        } else {
            $storedPermissions = null;
        }

        $target->VaiTro = NguoiDungVaiTro::ADMIN;
        $target->QuyenAdmin = $storedPermissions;
        $target->save();

        return $target;
    }

    /**
     * @return array<string, mixed>
     */
    public function getClubsData(?string $search, ?string $statusFilter, ?int $categoryId): array
    {
        $search = trim($search ?? '');
        $status = CauLacBoTrangThai::tryFrom((string) $statusFilter)?->value ?? '';

        $query = CauLacBo::query()
            ->with([
                'danhMuc',
                'nguoiDuyet',
                'memberships' => function ($memberQuery): void {
                    $memberQuery->with('nguoiDung')
                        ->where('TrangThai', ThanhVienTrangThai::DANG_HOAT_DONG->value);
                },
            ])
            ->withCount([
                'memberships as active_members_count' => function (Builder $builder): void {
                    $builder->where('TrangThai', ThanhVienTrangThai::DANG_HOAT_DONG->value);
                },
                'suKiens',
                'dotTuyenThanhViens',
            ])
            ->orderByRaw('CASE WHEN TrangThai = ? THEN 0 ELSE 1 END', [CauLacBoTrangThai::CHO_DUYET->value])
            ->orderByDesc('NgayTao')
            ->orderByDesc('MaCLB');

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('TenCLB', 'like', "%{$search}%")
                    ->orWhere('Email', 'like', "%{$search}%")
                    ->orWhere('SDT', 'like', "%{$search}%");

                if (ctype_digit($search)) {
                    $builder->orWhere('MaCLB', (int) $search);
                }
            });
        }

        if ($status !== '') {
            if ($status === CauLacBoTrangThai::DANG_HOAT_DONG->value) {
                $query->whereIn('TrangThai', [
                    CauLacBoTrangThai::DANG_HOAT_DONG->value,
                    CauLacBoTrangThai::HOAT_DONG->value,
                ]);
            } else {
                $query->where('TrangThai', $status);
            }
        }

        if ($categoryId !== null) {
            $query->where('MaDanhMucCLB', $categoryId);
        }

        return [
            'clubs' => $query->paginate(10)->withQueryString(),
            'categories' => DanhMucCLB::query()->orderBy('ThuTu')->orderBy('MaDanhMucCLB')->get(),
            'stats' => [
                'total' => CauLacBo::query()->count(),
                'pending' => CauLacBo::query()->where('TrangThai', CauLacBoTrangThai::CHO_DUYET->value)->count(),
                'active' => CauLacBo::query()->whereIn('TrangThai', [
                    CauLacBoTrangThai::DANG_HOAT_DONG->value,
                    CauLacBoTrangThai::HOAT_DONG->value,
                ])->count(),
                'paused' => CauLacBo::query()->where('TrangThai', CauLacBoTrangThai::TAM_DUNG->value)->count(),
                'locked' => CauLacBo::query()->where('TrangThai', CauLacBoTrangThai::BI_KHOA->value)->count(),
                'stopped' => CauLacBo::query()->where('TrangThai', CauLacBoTrangThai::NGUNG_HOAT_DONG->value)->count(),
                'rejected' => CauLacBo::query()->where('TrangThai', CauLacBoTrangThai::TU_CHOI->value)->count(),
            ],
            'filters' => [
                'search' => $search,
                'status' => $status,
                'category' => $categoryId,
            ],
        ];
    }

    public function moderateClub(
        CauLacBo $club,
        NguoiDung $actor,
        CauLacBoTrangThai $newStatus,
        ?string $reason = null,
    ): CauLacBo {
        $normalizedReason = filled($reason) ? trim((string) $reason) : null;

        $club->TrangThai = $newStatus;
        $club->LyDoTrangThai = $newStatus === CauLacBoTrangThai::DANG_HOAT_DONG && $normalizedReason === null
            ? null
            : $normalizedReason;
        $club->NgayDuyet = now();
        $club->MaNguoiDuyet = $actor->MaNguoiDung;
        $club->save();

        return $club;
    }

    /**
     * @return array<string, mixed>
     */
    public function getEventsData(
        ?string $search,
        ?string $moderationFilter,
        ?string $timeStatusFilter,
        ?int $clubId,
        ?int $categoryId,
    ): array {
        $search = trim($search ?? '');
        $moderation = SuKienKiemDuyet::tryFrom((string) $moderationFilter)?->value ?? '';
        $timeStatus = SuKienTrangThai::tryFrom((string) $timeStatusFilter);

        $query = SuKien::query()
            ->with(['cauLacBo', 'danhMuc', 'nguoiKiemDuyet'])
            ->withCount([
                'dangKies as active_registrations_count' => function (Builder $builder): void {
                    $builder->where(function (Builder $sub): void {
                        $sub->whereNull('TrangThai')
                            ->orWhere('TrangThai', '!=', TrangThaiDangKy::HUY_DANG_KY->value);
                    });
                },
                'dangKies as check_ins_count' => function (Builder $builder): void {
                    $builder->where('TrangThai', TrangThaiDangKy::DA_CHECK_IN->value);
                },
            ])
            ->orderByRaw('CASE WHEN TrangThaiKiemDuyet = ? THEN 0 ELSE 1 END', [SuKienKiemDuyet::CHO_DUYET->value])
            ->latest('created_at')
            ->latest('MaSuKien');

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('TenSuKien', 'like', "%{$search}%")
                    ->orWhere('DiaDiem', 'like', "%{$search}%")
                    ->orWhereHas('cauLacBo', fn (Builder $clubQuery) => $clubQuery->where('TenCLB', 'like', "%{$search}%"));

                if (ctype_digit($search)) {
                    $builder->orWhere('MaSuKien', (int) $search);
                }
            });
        }

        if ($moderation !== '') {
            $query->where('TrangThaiKiemDuyet', $moderation);
        }

        if ($timeStatus !== null) {
            $this->applyEventTimeStatusFilter($query, $timeStatus, now());
        }

        if ($clubId !== null) {
            $query->where('MaCLB', $clubId);
        }

        if ($categoryId !== null) {
            $query->where('MaDanhMucSuKien', $categoryId);
        }

        return [
            'events' => $query->paginate(10)->withQueryString(),
            'clubs' => CauLacBo::query()->orderBy('TenCLB')->get(['MaCLB', 'TenCLB']),
            'categories' => DanhMucSuKien::query()->orderBy('ThuTu')->orderBy('MaDanhMucSuKien')->get(),
            'stats' => [
                'total' => SuKien::query()->count(),
                'approved' => SuKien::query()->where('TrangThaiKiemDuyet', SuKienKiemDuyet::DA_DUYET->value)->count(),
                'pending' => SuKien::query()->where('TrangThaiKiemDuyet', SuKienKiemDuyet::CHO_DUYET->value)->count(),
                'hidden' => SuKien::query()->where('TrangThaiKiemDuyet', SuKienKiemDuyet::DA_AN->value)->count(),
                'cancelled' => SuKien::query()->where('TrangThaiKiemDuyet', SuKienKiemDuyet::DA_HUY->value)->count(),
            ],
            'filters' => [
                'search' => $search,
                'moderation' => $moderation,
                'time_status' => $timeStatus?->value ?? '',
                'club_id' => $clubId,
                'category_id' => $categoryId,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getEventDetail(int $maSuKien): array
    {
        $event = SuKien::query()
            ->with([
                'cauLacBo.danhMuc',
                'danhMuc',
                'nguoiKiemDuyet',
                'dangKies' => fn ($query) => $query->with('nguoiDung')->latest('NgayDangKy'),
            ])
            ->findOrFail($maSuKien);

        $activeRegistrations = $event->dangKies
            ->filter(fn (DangKy $dk): bool => $dk->TrangThai !== TrangThaiDangKy::HUY_DANG_KY)
            ->values();
        $checkedInRegistrations = $activeRegistrations
            ->filter(fn (DangKy $dk): bool => $dk->TrangThai === TrangThaiDangKy::DA_CHECK_IN)
            ->values();

        return [
            'event' => $event,
            'activeRegistrations' => $activeRegistrations,
            'checkedInCount' => $checkedInRegistrations->count(),
            'cancelledCount' => $event->dangKies->where('TrangThai', TrangThaiDangKy::HUY_DANG_KY)->count(),
        ];
    }

    public function moderateEvent(
        SuKien $event,
        NguoiDung $actor,
        SuKienKiemDuyet $newStatus,
        ?string $reason = null,
    ): SuKien {
        $normalizedReason = filled($reason) ? trim((string) $reason) : null;

        $event->TrangThaiKiemDuyet = $newStatus;
        $event->LyDoKiemDuyet = $newStatus === SuKienKiemDuyet::DA_DUYET && $normalizedReason === null
            ? null
            : $normalizedReason;
        $event->MaNguoiKiemDuyet = $actor->MaNguoiDung;
        $event->NgayKiemDuyet = now();
        $event->save();

        return $event;
    }

    /**
     * @return array{
     *     tab: string,
     *     groupFilter: string,
     *     search: string,
     *     clubCategories: Collection<int, DanhMucCLB>,
     *     eventCategories: Collection<int, DanhMucSuKien>,
     *     sharedCategories: Collection<int, DanhMucDungChung>
     * }
     */
    public function getCategoriesData(?string $tab, ?string $groupFilter, ?string $search): array
    {
        $tab = in_array($tab, ['club_types', 'event_types', 'shared'], true) ? $tab : 'club_types';
        $group = DanhMucDungChungNhom::tryFrom((string) $groupFilter)?->value ?? '';
        $search = trim($search ?? '');

        $clubCategories = DanhMucCLB::query()
            ->withCount('cauLacBos')
            ->when($search !== '' && $tab === 'club_types', function (Builder $builder) use ($search): void {
                $builder->where('TenDanhMuc', 'like', "%{$search}%")
                    ->orWhere('MoTa', 'like', "%{$search}%");
            })
            ->orderBy('ThuTu')
            ->orderBy('MaDanhMucCLB')
            ->get();

        $eventCategories = DanhMucSuKien::query()
            ->withCount('suKiens')
            ->when($search !== '' && $tab === 'event_types', function (Builder $builder) use ($search): void {
                $builder->where('TenDanhMuc', 'like', "%{$search}%")
                    ->orWhere('MoTa', 'like', "%{$search}%");
            })
            ->orderBy('ThuTu')
            ->orderBy('MaDanhMucSuKien')
            ->get();

        $sharedCategories = DanhMucDungChung::query()
            ->when($group !== '', fn (Builder $builder) => $builder->where('NhomDanhMuc', $group))
            ->when($search !== '' && $tab === 'shared', function (Builder $builder) use ($search): void {
                $builder->where('TenMuc', 'like', "%{$search}%")
                    ->orWhere('MaGiaTri', 'like', "%{$search}%")
                    ->orWhere('MoTa', 'like', "%{$search}%");
            })
            ->orderBy('NhomDanhMuc')
            ->orderBy('ThuTu')
            ->orderBy('MaDanhMuc')
            ->get();

        return [
            'tab' => $tab,
            'groupFilter' => $group,
            'search' => $search,
            'clubCategories' => $clubCategories,
            'eventCategories' => $eventCategories,
            'sharedCategories' => $sharedCategories,
        ];
    }

    public function deleteClubCategory(DanhMucCLB $category): void
    {
        DB::transaction(function () use ($category): void {
            CauLacBo::query()
                ->where('MaDanhMucCLB', $category->MaDanhMucCLB)
                ->update(['MaDanhMucCLB' => null]);
            $category->delete();
        });
    }

    public function deleteEventCategory(DanhMucSuKien $category): void
    {
        DB::transaction(function () use ($category): void {
            SuKien::query()
                ->where('MaDanhMucSuKien', $category->MaDanhMucSuKien)
                ->update(['MaDanhMucSuKien' => null]);
            $category->delete();
        });
    }

    private function hasAnotherActiveAdmin(int $excludedUserId): bool
    {
        return NguoiDung::query()
            ->where('VaiTro', NguoiDungVaiTro::ADMIN->value)
            ->where('TrangThai', NguoiDungTrangThai::HOAT_DONG->value)
            ->where('MaNguoiDung', '!=', $excludedUserId)
            ->exists();
    }

    private function applyEventTimeStatusFilter(Builder $query, SuKienTrangThai $status, Carbon $now): void
    {
        match ($status) {
            SuKienTrangThai::CHUA_MO_DANG_KY => $query->where('ThoiGianMoDangKy', '>', $now),
            SuKienTrangThai::DANG_MO_DANG_KY => $query
                ->where('ThoiGianMoDangKy', '<=', $now)
                ->where('ThoiGianDongDangKy', '>', $now),
            SuKienTrangThai::DA_DONG_DANG_KY => $query->where(function (Builder $builder) use ($now): void {
                $builder->where(function (Builder $sub) use ($now): void {
                    $sub->where('ThoiGianDongDangKy', '<=', $now)
                        ->where('ThoiGianBatDau', '>', $now);
                })->orWhere('ThoiGianKetThuc', '<=', $now);
            }),
            SuKienTrangThai::SAP_DIEN_RA => $query
                ->where('ThoiGianBatDau', '<=', $now)
                ->where('ThoiGianKetThuc', '>', $now),
        };
    }
}
