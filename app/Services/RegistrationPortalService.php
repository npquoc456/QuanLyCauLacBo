<?php

namespace App\Services;

use App\Enums\CauLacBoTrangThai;
use App\Enums\DonUngTrangThai;
use App\Enums\NguoiDungVaiTro;
use App\Enums\SuKienKiemDuyet;
use App\Enums\SuKienLoai;
use App\Enums\SuKienTrangThai;
use App\Enums\ThanhVienTrangThai;
use App\Enums\TrangThaiDangKy;
use App\Models\DangKy;
use App\Models\DotTuyenThanhVien;
use App\Models\NguoiDung;
use App\Models\SuKien;
use App\Models\ThanhVienCLB;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RegistrationPortalService
{
    /**
     * Tổng hợp dữ liệu cho trang Cổng Đăng ký Hoạt động & Sự kiện.
     *
     * @return array{
     *     events: LengthAwarePaginator,
     *     recruitments: EloquentCollection<int, DotTuyenThanhVien>,
     *     stats: array{
     *         open_events: int,
     *         open_recruitments: int,
     *         public_events: int,
     *         internal_events: int,
     *         total_open: int,
     *         closing_soon: int
     *     },
     *     eventCounts: array{
     *         all: int,
     *         public: int,
     *         internal: int,
     *         almost_full: int,
     *         registered: int
     *     },
     *     clubCounts: array{
     *         all: int,
     *         closing_soon: int,
     *         applied: int
     *     },
     *     filters: array{
     *         search: string,
     *         event_filter: string,
     *         club_filter: string
     *     }
     * }
     */
    public function getPortalData(
        ?NguoiDung $user,
        ?string $search = null,
        ?string $eventFilter = null,
        ?string $clubFilter = null,
    ): array {
        $now = now();
        $search = trim($search ?? '');
        $eventFilter = in_array($eventFilter, ['all', 'public', 'internal', 'almost_full', 'registered'], true)
            ? $eventFilter
            : 'all';
        $clubFilter = in_array($clubFilter, ['all', 'closing_soon', 'applied'], true)
            ? $clubFilter
            : 'all';

        // Lấy danh sách mã CLB mà người dùng hiện tại đang là thành viên hoạt động (phục vụ lọc sự kiện nội bộ)
        $activeClubIds = $this->getActiveClubIds($user);

        // Truy vấn gốc cho toàn bộ sự kiện đang mở đăng ký mà người dùng được phép thấy
        $baseOpenEventsQuery = $this->buildVisibleOpenEventsQuery($user, $activeClubIds, $now);

        // Lấy danh sách bản ghi đăng ký hiệu lực của sinh viên hiện tại
        $userRegistrations = $user === null
            ? collect()
            : DangKy::query()
                ->where('MaNguoiDung', $user->MaNguoiDung)
                ->where(function (Builder $query): void {
                    $query->whereNull('TrangThai')
                        ->orWhere('TrangThai', '!=', TrangThaiDangKy::HUY_DANG_KY->value);
                })
                ->get()
                ->keyBy('MaSuKien');

        $registeredEventIds = $userRegistrations->keys()->map(fn ($id): int => (int) $id)->all();

        // Tính thống kê tổng quan cho phần sự kiện mở đăng ký
        $allVisibleOpenEvents = (clone $baseOpenEventsQuery)
            ->withCount([
                'dangKies as active_registrations_count' => function (Builder $query): void {
                    $query->where(function (Builder $sub): void {
                        $sub->whereNull('TrangThai')
                            ->orWhere('TrangThai', '!=', TrangThaiDangKy::HUY_DANG_KY->value);
                    });
                },
            ])
            ->get();

        $openEventsCount = $allVisibleOpenEvents->count();
        $publicEventsCount = $allVisibleOpenEvents
            ->filter(fn (SuKien $event): bool => $event->LoaiSuKien === SuKienLoai::CONG_KHAI)
            ->count();
        $internalEventsCount = $allVisibleOpenEvents
            ->filter(fn (SuKien $event): bool => $event->LoaiSuKien === SuKienLoai::NOI_BO)
            ->count();

        $almostFullEventIds = $allVisibleOpenEvents
            ->filter(fn (SuKien $event): bool => $this->isAlmostFull($event, (int) $event->active_registrations_count))
            ->pluck('MaSuKien')
            ->all();

        $closingSoonEventsCount = $allVisibleOpenEvents
            ->filter(function (SuKien $event) use ($now): bool {
                $closingWithinThreeDays = $event->ThoiGianDongDangKy !== null
                    && $event->ThoiGianDongDangKy->lte($now->copy()->addDays(3));

                return $closingWithinThreeDays || $this->isAlmostFull($event, (int) $event->active_registrations_count);
            })
            ->count();

        $registeredVisibleCount = $allVisibleOpenEvents
            ->filter(fn (SuKien $event): bool => in_array($event->MaSuKien, $registeredEventIds, true))
            ->count();

        // Xây dựng truy vấn danh sách sự kiện có tìm kiếm, lọc và phân trang (5 sự kiện/trang theo Figma)
        $eventsQuery = (clone $baseOpenEventsQuery)
            ->with('cauLacBo')
            ->withCount([
                'dangKies as active_registrations_count' => function (Builder $query): void {
                    $query->where(function (Builder $sub): void {
                        $sub->whereNull('TrangThai')
                            ->orWhere('TrangThai', '!=', TrangThaiDangKy::HUY_DANG_KY->value);
                    });
                },
            ]);

        if ($search !== '') {
            $eventsQuery->where(function (Builder $query) use ($search): void {
                $query->where('TenSuKien', 'like', "%{$search}%")
                    ->orWhere('DiaDiem', 'like', "%{$search}%")
                    ->orWhereHas('cauLacBo', function (Builder $clubQuery) use ($search): void {
                        $clubQuery->where('TenCLB', 'like', "%{$search}%");
                    });

                if (ctype_digit($search)) {
                    $query->orWhere('MaSuKien', (int) $search);
                }
            });
        }

        match ($eventFilter) {
            'public' => $eventsQuery->where('LoaiSuKien', SuKienLoai::CONG_KHAI->value),
            'internal' => $eventsQuery->where('LoaiSuKien', SuKienLoai::NOI_BO->value),
            'almost_full' => $eventsQuery->whereIn('MaSuKien', empty($almostFullEventIds) ? [0] : $almostFullEventIds),
            'registered' => $eventsQuery->whereIn('MaSuKien', empty($registeredEventIds) ? [0] : $registeredEventIds),
            default => null,
        };

        $events = $eventsQuery
            ->orderBy('ThoiGianDongDangKy')
            ->orderBy('ThoiGianBatDau')
            ->paginate(5)
            ->withQueryString();

        // Gắn thuộc tính trạng thái chỗ trống và trạng thái đăng ký cho từng dòng sự kiện
        foreach ($events as $event) {
            $registeredCount = (int) ($event->active_registrations_count ?? 0);
            $maxSlots = (int) $event->SoLuongToiDa;
            $remainingSlots = $maxSlots > 0 ? max(0, $maxSlots - $registeredCount) : null;
            $fillPercent = $maxSlots > 0 ? min(100, (int) round(($registeredCount / $maxSlots) * 100)) : 0;
            $userReg = $userRegistrations->get($event->MaSuKien);

            $event->setAttribute('registered_count', $registeredCount);
            $event->setAttribute('remaining_slots', $remainingSlots);
            $event->setAttribute('fill_percent', $fillPercent);
            $event->setAttribute('is_full', $maxSlots > 0 && $registeredCount >= $maxSlots);
            $event->setAttribute('is_almost_full', $this->isAlmostFull($event, $registeredCount));
            $event->setAttribute('is_registered', $userReg !== null);
            $event->setAttribute('user_registration', $userReg);
        }

        // Lấy danh sách đợt tuyển CLB đang mở
        $allOpenRecruitments = $this->getOpenRecruitments($user, $now);
        $openRecruitmentsCount = $allOpenRecruitments->count();
        $closingSoonRecruitmentsCount = $allOpenRecruitments
            ->filter(fn (DotTuyenThanhVien $campaign): bool => (int) $campaign->days_remaining <= 3)
            ->count();
        $appliedRecruitmentsCount = $allOpenRecruitments
            ->filter(fn (DotTuyenThanhVien $campaign): bool => ! empty($campaign->applied_position_ids))
            ->count();

        $filteredRecruitments = match ($clubFilter) {
            'closing_soon' => $allOpenRecruitments
                ->filter(fn (DotTuyenThanhVien $campaign): bool => (int) $campaign->days_remaining <= 3)
                ->values(),
            'applied' => $allOpenRecruitments
                ->filter(fn (DotTuyenThanhVien $campaign): bool => ! empty($campaign->applied_position_ids))
                ->values(),
            default => $allOpenRecruitments,
        };

        return [
            'events' => $events,
            'recruitments' => $filteredRecruitments,
            'stats' => [
                'open_events' => $openEventsCount,
                'open_recruitments' => $openRecruitmentsCount,
                'public_events' => $publicEventsCount,
                'internal_events' => $internalEventsCount,
                'total_open' => $openEventsCount + $openRecruitmentsCount,
                'closing_soon' => $closingSoonEventsCount + $closingSoonRecruitmentsCount,
            ],
            'eventCounts' => [
                'all' => $openEventsCount,
                'public' => $publicEventsCount,
                'internal' => $internalEventsCount,
                'almost_full' => count($almostFullEventIds),
                'registered' => $registeredVisibleCount,
            ],
            'clubCounts' => [
                'all' => $openRecruitmentsCount,
                'closing_soon' => $closingSoonRecruitmentsCount,
                'applied' => $appliedRecruitmentsCount,
            ],
            'filters' => [
                'search' => $search,
                'event_filter' => $eventFilter,
                'club_filter' => $clubFilter,
            ],
        ];
    }

    /**
     * Xử lý đăng ký tham gia sự kiện cho sinh viên (bọc transaction chống vượt chỉ tiêu).
     *
     * @param  array<string, mixed>  $validated
     */
    public function registerEvent(int $suKienId, NguoiDung $user, array $validated): DangKy
    {
        return DB::transaction(function () use ($suKienId, $user, $validated): DangKy {
            // Khóa dòng sự kiện trong transaction để đảm bảo đếm chỗ trống chính xác khi nhiều người đăng ký cùng lúc
            $event = SuKien::query()
                ->lockForUpdate()
                ->findOrFail($suKienId);

            // 1. Kiểm tra trạng thái kiểm duyệt & thời hạn mở đăng ký của sự kiện
            if ($event->TrangThaiKiemDuyet !== SuKienKiemDuyet::DA_DUYET) {
                throw ValidationException::withMessages([
                    'event_id' => 'Sự kiện này hiện không khả dụng do đang chờ kiểm duyệt, đã bị ẩn hoặc đã hủy.',
                ])->errorBag('eventRegister');
            }

            if ($event->MaCLB !== null) {
                $event->loadMissing('cauLacBo');
                $restrictedClubStatuses = [
                    CauLacBoTrangThai::CHO_DUYET,
                    CauLacBoTrangThai::TU_CHOI,
                    CauLacBoTrangThai::BI_KHOA,
                    CauLacBoTrangThai::NGUNG_HOAT_DONG,
                ];
                if ($event->cauLacBo !== null && in_array($event->cauLacBo->TrangThai, $restrictedClubStatuses, true)) {
                    throw ValidationException::withMessages([
                        'event_id' => 'Câu lạc bộ tổ chức sự kiện này hiện không ở trạng thái hoạt động.',
                    ])->errorBag('eventRegister');
                }
            }

            if ($event->trang_thai !== SuKienTrangThai::DANG_MO_DANG_KY) {
                throw ValidationException::withMessages([
                    'event_id' => 'Sự kiện hiện không trong thời gian mở đăng ký.',
                ])->errorBag('eventRegister');
            }

            // 2. Phân quyền server-side: nếu sự kiện nội bộ thì phải là thành viên hoạt động của CLB hoặc Admin
            if ($event->LoaiSuKien === SuKienLoai::NOI_BO && $user->VaiTro !== NguoiDungVaiTro::ADMIN) {
                $isActiveMember = $event->MaCLB !== null && ThanhVienCLB::query()
                    ->where('MaNguoiDung', $user->MaNguoiDung)
                    ->where('MaCLB', $event->MaCLB)
                    ->where('TrangThai', ThanhVienTrangThai::DANG_HOAT_DONG->value)
                    ->exists();

                if (! $isActiveMember) {
                    throw ValidationException::withMessages([
                        'event_id' => 'Sự kiện này chỉ dành cho thành viên đang hoạt động của câu lạc bộ tổ chức.',
                    ])->errorBag('eventRegister');
                }
            }

            // 3. Kiểm tra sinh viên đã đăng ký sự kiện này trước đó chưa
            $existingRegistration = DangKy::query()
                ->where('MaSuKien', $event->MaSuKien)
                ->where('MaNguoiDung', $user->MaNguoiDung)
                ->latest('MaDangKy')
                ->first();

            if ($existingRegistration !== null && $existingRegistration->TrangThai !== TrangThaiDangKy::HUY_DANG_KY) {
                throw ValidationException::withMessages([
                    'event_id' => 'Bạn đã đăng ký tham gia sự kiện này rồi.',
                ])->errorBag('eventRegister');
            }

            // 4. Kiểm tra sức chứa tối đa của sự kiện
            if ($event->SoLuongToiDa > 0) {
                $activeCount = DangKy::query()
                    ->where('MaSuKien', $event->MaSuKien)
                    ->where(function (Builder $query): void {
                        $query->whereNull('TrangThai')
                            ->orWhere('TrangThai', '!=', TrangThaiDangKy::HUY_DANG_KY->value);
                    })
                    ->count();

                if ($activeCount >= $event->SoLuongToiDa) {
                    throw ValidationException::withMessages([
                        'event_id' => 'Rất tiếc, sự kiện đã đủ số lượng người đăng ký tối đa.',
                    ])->errorBag('eventRegister');
                }
            }

            // 5. Đồng bộ thông tin liên hệ mới nhất của sinh viên vào hồ sơ nguoi_dungs (không cần đổi schema DB)
            $userUpdates = array_filter([
                'SDT' => isset($validated['SDT']) ? trim((string) $validated['SDT']) : null,
                'Khoa' => isset($validated['Khoa']) ? trim((string) $validated['Khoa']) : null,
                'Nganh' => isset($validated['Nganh']) ? trim((string) $validated['Nganh']) : null,
                'KhoaHoc' => isset($validated['KhoaHoc']) ? trim((string) $validated['KhoaHoc']) : null,
            ], fn (?string $value): bool => $value !== null && $value !== '');

            if ($userUpdates !== []) {
                $user->update($userUpdates);
            }

            // 6. Tạo mới hoặc kích hoạt lại lượt đăng ký với MaQRToken duy nhất phục vụ điểm danh QR
            if ($existingRegistration !== null && $existingRegistration->TrangThai === TrangThaiDangKy::HUY_DANG_KY) {
                $existingRegistration->update([
                    'TrangThai' => TrangThaiDangKy::DA_XAC_NHAN,
                    'NgayDangKy' => now(),
                    'ThoiGianCheckIn' => null,
                    'PhuongThucCheckIn' => null,
                    'MaQRToken' => (string) Str::uuid(),
                ]);

                return $existingRegistration->fresh();
            }

            return DangKy::query()->create([
                'MaNguoiDung' => $user->MaNguoiDung,
                'MaSuKien' => $event->MaSuKien,
                'TrangThai' => TrangThaiDangKy::DA_XAC_NHAN,
                'NgayDangKy' => now(),
                'ThoiGianCheckIn' => null,
                'MaQRToken' => (string) Str::uuid(),
            ]);
        });
    }

    /**
     * Hủy đăng ký sự kiện trước khi đóng đơn (chỉ cho hủy khi chưa check-in).
     */
    public function cancelEventRegistration(int $suKienId, NguoiDung $user): void
    {
        $event = SuKien::query()->findOrFail($suKienId);

        if ($event->ThoiGianDongDangKy !== null && now()->gte($event->ThoiGianDongDangKy)) {
            throw ValidationException::withMessages([
                'portal_error' => 'Đã quá thời hạn đóng đăng ký, bạn không thể hủy đăng ký sự kiện này.',
            ]);
        }

        $registration = DangKy::query()
            ->where('MaSuKien', $event->MaSuKien)
            ->where('MaNguoiDung', $user->MaNguoiDung)
            ->where(function (Builder $query): void {
                $query->whereNull('TrangThai')
                    ->orWhere('TrangThai', '!=', TrangThaiDangKy::HUY_DANG_KY->value);
            })
            ->latest('MaDangKy')
            ->first();

        if ($registration === null) {
            throw ValidationException::withMessages([
                'portal_error' => 'Không tìm thấy lượt đăng ký hợp lệ của bạn cho sự kiện này.',
            ]);
        }

        if ($registration->TrangThai === TrangThaiDangKy::DA_CHECK_IN) {
            throw ValidationException::withMessages([
                'portal_error' => 'Bạn đã điểm danh sự kiện này nên không thể hủy đăng ký.',
            ]);
        }

        $registration->update([
            'TrangThai' => TrangThaiDangKy::HUY_DANG_KY,
        ]);
    }

    /**
     * Xây dựng truy vấn các sự kiện đang mở đăng ký mà người dùng được phép xem.
     *
     * @param  array<int, int>  $activeClubIds
     */
    private function buildVisibleOpenEventsQuery(?NguoiDung $user, array $activeClubIds, Carbon $now): Builder
    {
        $restrictedClubStatuses = [
            CauLacBoTrangThai::CHO_DUYET->value,
            CauLacBoTrangThai::TU_CHOI->value,
            CauLacBoTrangThai::BI_KHOA->value,
            CauLacBoTrangThai::NGUNG_HOAT_DONG->value,
        ];

        $query = SuKien::query()
            ->where('TrangThaiKiemDuyet', SuKienKiemDuyet::DA_DUYET->value)
            ->where(function (Builder $clubScope) use ($restrictedClubStatuses): void {
                $clubScope->whereNull('MaCLB')
                    ->orWhereHas('cauLacBo', function (Builder $clubQuery) use ($restrictedClubStatuses): void {
                        $clubQuery->whereNull('TrangThai')
                            ->orWhereNotIn('TrangThai', $restrictedClubStatuses);
                    });
            })
            ->where('ThoiGianMoDangKy', '<=', $now)
            ->where('ThoiGianDongDangKy', '>', $now);

        if ($user !== null && $user->VaiTro === NguoiDungVaiTro::ADMIN) {
            return $query;
        }

        return $query->where(function (Builder $visibilityQuery) use ($activeClubIds): void {
            $visibilityQuery->where('LoaiSuKien', SuKienLoai::CONG_KHAI->value);

            if ($activeClubIds !== []) {
                $visibilityQuery->orWhere(function (Builder $internalQuery) use ($activeClubIds): void {
                    $internalQuery->where('LoaiSuKien', SuKienLoai::NOI_BO->value)
                        ->whereIn('MaCLB', $activeClubIds);
                });
            }
        });
    }

    /**
     * Lấy danh sách đợt tuyển CLB đang mở kèm thống kê hồ sơ và các vị trí tuyển.
     *
     * @return EloquentCollection<int, DotTuyenThanhVien>
     */
    private function getOpenRecruitments(?NguoiDung $user, Carbon $now): EloquentCollection
    {
        $restrictedClubStatuses = [
            CauLacBoTrangThai::CHO_DUYET->value,
            CauLacBoTrangThai::TU_CHOI->value,
            CauLacBoTrangThai::BI_KHOA->value,
            CauLacBoTrangThai::NGUNG_HOAT_DONG->value,
        ];

        $recruitments = DotTuyenThanhVien::query()
            ->with(['cauLacBo', 'viTriTuyens.ban'])
            ->where('LaBanNhap', false)
            ->where('NgayBatDau', '<=', $now)
            ->where('NgayKetThuc', '>', $now)
            ->whereHas('cauLacBo', function (Builder $clubQuery) use ($restrictedClubStatuses): void {
                $clubQuery->whereNull('TrangThai')
                    ->orWhereNotIn('TrangThai', $restrictedClubStatuses);
            })
            ->orderBy('NgayKetThuc')
            ->get();

        if ($recruitments->isEmpty()) {
            return $recruitments;
        }

        $campaignIds = $recruitments->pluck('MaDotTuyen');

        // Đếm số hồ sơ hợp lệ (không tính đơn đã hủy / từ chối) theo từng đợt tuyển
        $applicationCounts = DB::table('don_ung_tuyens')
            ->join('vi_tri_tuyens', 'don_ung_tuyens.MaViTri', '=', 'vi_tri_tuyens.MaViTri')
            ->whereIn('vi_tri_tuyens.MaDotTuyen', $campaignIds)
            ->where(function ($query): void {
                $query->whereNull('don_ung_tuyens.TrangThai')
                    ->orWhereNotIn('don_ung_tuyens.TrangThai', [
                        DonUngTrangThai::DA_HUY->value,
                        DonUngTrangThai::TU_CHOI->value,
                    ]);
            })
            ->groupBy('vi_tri_tuyens.MaDotTuyen')
            ->selectRaw('vi_tri_tuyens.MaDotTuyen, COUNT(*) AS application_count')
            ->pluck('application_count', 'MaDotTuyen');

        $targetCounts = DB::table('vi_tri_tuyens')
            ->whereIn('MaDotTuyen', $campaignIds)
            ->groupBy('MaDotTuyen')
            ->selectRaw('MaDotTuyen, SUM(SoLuong) AS target_count')
            ->pluck('target_count', 'MaDotTuyen');

        // Lấy danh sách MaViTri mà người dùng hiện tại đã nộp đơn
        $appliedByCampaign = [];
        if ($user !== null) {
            $appliedRows = DB::table('don_ung_tuyens')
                ->join('vi_tri_tuyens', 'don_ung_tuyens.MaViTri', '=', 'vi_tri_tuyens.MaViTri')
                ->whereIn('vi_tri_tuyens.MaDotTuyen', $campaignIds)
                ->where('don_ung_tuyens.MaNguoiUngTuyen', $user->MaNguoiDung)
                ->where(function ($query): void {
                    $query->whereNull('don_ung_tuyens.TrangThai')
                        ->orWhere('don_ung_tuyens.TrangThai', '!=', DonUngTrangThai::DA_HUY->value);
                })
                ->select(['vi_tri_tuyens.MaDotTuyen', 'vi_tri_tuyens.MaViTri'])
                ->get();

            foreach ($appliedRows as $row) {
                $appliedByCampaign[(int) $row->MaDotTuyen][] = (int) $row->MaViTri;
            }
        }

        foreach ($recruitments as $recruitment) {
            $daysRemaining = max(1, (int) ceil($now->diffInHours($recruitment->NgayKetThuc) / 24));
            $recruitment->setAttribute('application_count', (int) ($applicationCounts[$recruitment->MaDotTuyen] ?? 0));
            $recruitment->setAttribute('target_count', (int) ($targetCounts[$recruitment->MaDotTuyen] ?? 0));
            $recruitment->setAttribute('days_remaining', $daysRemaining);
            $recruitment->setAttribute('applied_position_ids', $appliedByCampaign[$recruitment->MaDotTuyen] ?? []);
        }

        return $recruitments;
    }

    /**
     * Lấy danh sách mã CLB mà người dùng hiện tại đang là thành viên hoạt động.
     *
     * @return array<int, int>
     */
    private function getActiveClubIds(?NguoiDung $user): array
    {
        if ($user === null) {
            return [];
        }

        return ThanhVienCLB::query()
            ->where('MaNguoiDung', $user->MaNguoiDung)
            ->where('TrangThai', ThanhVienTrangThai::DANG_HOAT_DONG->value)
            ->pluck('MaCLB')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Xác định sự kiện có đang ở trạng thái "Sắp hết chỗ" hay không (còn > 0 và <= 20% hoặc <= 5 chỗ).
     */
    private function isAlmostFull(SuKien $event, int $registeredCount): bool
    {
        $maxSlots = (int) $event->SoLuongToiDa;
        if ($maxSlots <= 0) {
            return false;
        }

        $remaining = $maxSlots - $registeredCount;
        if ($remaining <= 0) {
            return false;
        }

        return $remaining <= 5 || ($remaining / $maxSlots) <= 0.2;
    }
}
