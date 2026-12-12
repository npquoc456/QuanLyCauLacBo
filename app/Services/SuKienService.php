<?php

namespace App\Services;

use App\Enums\NguoiDungVaiTro;
use App\Enums\SuKienKiemDuyet;
use App\Enums\SuKienLoai;
use App\Enums\SuKienTrangThai;
use App\Enums\ThanhVienTrangThai;
use App\Enums\TrangThaiDangKy;
use App\Models\DangKy;
use App\Models\NguoiDung;
use App\Models\SuKien;
use App\Models\ThanhVienCLB;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class SuKienService
{
    /**
     * [LẤY TẤT CẢ SỰ KIỆN]
     * - Trả về toàn bộ danh sách sự kiện sắp xếp theo ngày tạo mới nhất.
     */
    public function getAll(): Collection
    {
        return SuKien::query()->latest('created_at')->latest('MaSuKien')->get();
    }

    /**
     * [LẤY DỮ LIỆU DANH SÁCH SỰ KIỆN]
     * - Lọc theo mã CLB ($clubId) nếu có chỉ định.
     * - Lọc theo trạng thái sự kiện: Chưa mở đăng ký, Đang mở đăng ký, Đã đóng đăng ký, Đang/sắp diễn ra.
     * - Lọc theo sự kiện đánh dấu quan trọng (starredOnly).
     * - Tìm kiếm theo tên sự kiện, địa điểm hoặc mã sự kiện ($search).
     * - Thống kê số lượng sự kiện theo từng trạng thái.
     * - Phân trang 10 sự kiện/trang.
     *
     * @return array{
     *     suKiens: LengthAwarePaginator,
     *     filter: ?string,
     *     starredOnly: bool,
     *     search: string,
     *     counts: array{all: int, starred: int, statuses: array<string, int>},
     *     statuses: array<int, string>
     * }
     */
    public function getIndexData(?string $statusFilter, ?string $search, bool $starredOnly = false, ?int $clubId = null): array
    {
        $search = trim($search ?? '');
        $scopeQuery = SuKien::query();

        if ($clubId !== null) {
            $scopeQuery->where('MaCLB', $clubId);
        }

        $statuses = array_map(
            static fn (SuKienTrangThai $status): string => $status->value,
            SuKienTrangThai::cases(),
        );
        $selectedStatus = $statusFilter === null ? null : SuKienTrangThai::tryFrom($statusFilter);
        $statusFilter = $selectedStatus?->value;
        $now = now();

        $query = (clone $scopeQuery)->with(['cauLacBo', 'danhMuc'])->latest('created_at')->latest('MaSuKien');

        if ($starredOnly) {
            $query->where('DaDanhDau', true);
        } elseif ($selectedStatus !== null) {
            $this->applyStatusFilter($query, $selectedStatus, $now);
        }

        if ($search !== '') {
            $query->where(function ($query) use ($search): void {
                $query->where('TenSuKien', 'like', "%{$search}%")
                    ->orWhere('DiaDiem', 'like', "%{$search}%");

                if (ctype_digit($search)) {
                    $query->orWhere('MaSuKien', (int) $search);
                }
            });
        }

        $statusCounts = [];

        foreach (SuKienTrangThai::cases() as $status) {
            $statusQuery = clone $scopeQuery;
            $this->applyStatusFilter($statusQuery, $status, $now);
            $statusCounts[$status->value] = $statusQuery->count();
        }

        return [
            'suKiens' => $query->paginate(10)->withQueryString(),
            'filter' => $statusFilter,
            'starredOnly' => $starredOnly,
            'search' => $search,
            'counts' => [
                'all' => (clone $scopeQuery)->count(),
                'starred' => (clone $scopeQuery)->where('DaDanhDau', true)->count(),
                'statuses' => $statusCounts,
            ],
            'statuses' => $statuses,
        ];
    }

    /**
     * [LỌC SỰ KIỆN THEO MỐC THỜI GIAN THỰC TẾ]
     * - CHUA_MO_DANG_KY: Thời gian mở đăng ký > hiện tại.
     * - DANG_MO_DANG_KY: Đang trong thời gian mở đăng ký (MoDangKy <= now < DongDangKy).
     * - DA_DONG_DANG_KY: Đã hết hạn đăng ký hoặc sự kiện đã kết thúc.
     * - SAP_DIEN_RA: Đang diễn ra sự kiện (BatDau <= now < KetThuc).
     */
    private function applyStatusFilter(Builder $query, SuKienTrangThai $status, Carbon $now): void
    {
        match ($status) {
            SuKienTrangThai::CHUA_MO_DANG_KY => $query->where('ThoiGianMoDangKy', '>', $now),
            SuKienTrangThai::DANG_MO_DANG_KY => $query
                ->where('ThoiGianMoDangKy', '<=', $now)
                ->where('ThoiGianDongDangKy', '>', $now),
            SuKienTrangThai::DA_DONG_DANG_KY => $query->where(function (Builder $query) use ($now): void {
                $query->where(function (Builder $query) use ($now): void {
                    $query->where('ThoiGianDongDangKy', '<=', $now)
                        ->where('ThoiGianBatDau', '>', $now);
                })->orWhere('ThoiGianKetThuc', '<=', $now);
            }),
            SuKienTrangThai::SAP_DIEN_RA => $query
                ->where('ThoiGianBatDau', '<=', $now)
                ->where('ThoiGianKetThuc', '>', $now),
        };
    }

    /**
     * [LẤY DỮ LIỆU CHỈNH SỬA SỰ KIỆN]
     *
     * @return array{suKien: SuKien}
     */
    public function getEditData(string $maSuKien): array
    {
        return ['suKien' => $this->getById($maSuKien)];
    }

    /**
     * [LẤY CHI TIẾT SỰ KIỆN THEO ID]
     * - Tự động ném lỗi 404 ModelNotFoundException nếu không tìm thấy.
     */
    public function getById(string $maSuKien): SuKien
    {
        return SuKien::findOrFail($maSuKien);
    }

    /**
     * [TẠO SỰ KIỆN MỚI]
     * - Xử lý loại sự kiện: nếu là sự kiện công khai thì xóa phân loại nội bộ.
     * - Upload file ảnh nền vào disk public ('events/backgrounds').
     * - Lưu sự kiện vào CSDL.
     * - Tự động xóa file ảnh nền nếu xảy ra lỗi ngoại lệ.
     */
    public function create(array $data): SuKien
    {
        $loaiSuKien = $data['LoaiSuKien'] ?? SuKienLoai::NOI_BO->value;
        $data['LoaiSuKien'] = $loaiSuKien;

        if ($loaiSuKien === SuKienLoai::CONG_KHAI->value) {
            $data['PhanLoaiNoiBo'] = null;
        }

        $image = $data['URLAnhNen'] ?? null;
        $storedPath = $image instanceof UploadedFile ? $this->storeBackgroundImage($image) : null;

        if ($storedPath !== null) {
            $data['URLAnhNen'] = Storage::disk('public')->url($storedPath);
        }

        try {
            return SuKien::create($data);
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk('public')->delete($storedPath);
            }

            throw $exception;
        }
    }

    /**
     * [CẬP NHẬT THÔNG TIN SỰ KIỆN]
     * - Cập nhật thông tin chi tiết của sự kiện.
     * - Upload ảnh nền mới nếu có tải lên.
     * - Sau khi cập nhật thành công, xóa ảnh nền cũ trên disk public.
     * - Tự động xóa ảnh mới nếu cập nhật thất bại.
     */
    public function update(string $maSuKien, array $data): SuKien
    {
        $suKien = $this->getById($maSuKien);
        $loaiSuKien = $data['LoaiSuKien'] ?? $suKien->LoaiSuKien?->value;

        if ($loaiSuKien === SuKienLoai::CONG_KHAI->value) {
            $data['PhanLoaiNoiBo'] = null;
        }

        $image = $data['URLAnhNen'] ?? null;
        $oldImageUrl = $suKien->URLAnhNen;
        $storedPath = $image instanceof UploadedFile ? $this->storeBackgroundImage($image) : null;

        if ($storedPath !== null) {
            $data['URLAnhNen'] = Storage::disk('public')->url($storedPath);
        } elseif (! is_string($image)) {
            unset($data['URLAnhNen']);
        }

        try {
            $suKien->update($data);
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk('public')->delete($storedPath);
            }

            throw $exception;
        }

        if ($storedPath !== null) {
            $this->deleteStoredBackgroundImage($oldImageUrl);
        }

        return $suKien;
    }

    /**
     * [LƯU FILE ẢNH NỀN SỰ KIỆN]
     * - Lưu file ảnh vào thư mục 'events/backgrounds' trên disk public.
     */
    private function storeBackgroundImage(UploadedFile $image): string
    {
        $path = $image->store('events/backgrounds', 'public');

        if ($path === false) {
            throw new \RuntimeException('Không thể lưu ảnh nền sự kiện vào bộ nhớ.');
        }

        return $path;
    }

    /**
     * [XÓA ẢNH NỀN CŨ CỦA SỰ KIỆN]
     * - Xóa file ảnh cũ trên disk public khi người dùng cập nhật ảnh nền mới.
     */
    private function deleteStoredBackgroundImage(?string $url): void
    {
        if ($url === null) {
            return;
        }

        $parsedPath = parse_url($url, PHP_URL_PATH) ?? $url;
        $path = ltrim(preg_replace('#^/storage/#', '', $parsedPath), '/');

        if (! str_starts_with($path, 'events/backgrounds/')) {
            return;
        }

        $publicDisk = Storage::disk('public');
        if ($path !== '' && $publicDisk->exists($path) && ! $publicDisk->delete($path)) {
            Log::warning('Could not delete replaced event background image.', ['path' => $path]);
        }
    }

    /**
     * [XÓA SỰ KIỆN THEO ID]
     */
    public function delete(string $maSuKien): bool
    {
        return $this->getById($maSuKien)->delete();
    }

    /**
     * [XÓA SỰ KIỆN & LẤY MÃ CLB LIÊN KẾT]
     * - Xóa sự kiện và trả về MaCLB để controller chuyển hướng về đúng trang của CLB.
     */
    public function deleteAndGetClubId(string $maSuKien): ?int
    {
        $suKien = $this->getById($maSuKien);
        $maCLB = $suKien->MaCLB;
        $suKien->delete();

        return $maCLB;
    }

    /**
     * [ĐÁNH DẤU / BỎ ĐÁNH DẤU SAO QUAN TRỌNG HÀNG LOẠT]
     *
     * @param  array<int, int>  $ids
     */
    public function setMarked(array $ids, bool $marked): int
    {
        return SuKien::whereIn('MaSuKien', $ids)->update(['DaDanhDau' => $marked]);
    }

    /**
     * [XÓA HÀNG LOẠT NHIỀU SỰ KIỆN]
     *
     * @param  array<int, int>  $ids
     */
    public function deleteMany(array $ids): int
    {
        return SuKien::whereIn('MaSuKien', $ids)->delete();
    }

    /**
     * [THỰC HIỆN THAO TÁC HÀNG LOẠT TRÊN DANH SÁCH SỰ KIỆN]
     * - 'delete': Xóa tất cả các sự kiện có trong danh sách $ids.
     * - 'mark': Đánh dấu quan trọng cho các sự kiện được chọn.
     * - Khác: Bỏ đánh dấu các sự kiện được chọn.
     *
     * @param  array<int, int>  $ids
     */
    public function performBulkAction(array $ids, string $action): string
    {
        if ($action === 'delete') {
            $this->deleteMany($ids);

            return 'Đã xóa các sự kiện được chọn.';
        }

        $marked = $action === 'mark';
        $this->setMarked($ids, $marked);

        return $marked
            ? 'Đã đánh dấu các sự kiện được chọn.'
            : 'Đã bỏ đánh dấu các sự kiện được chọn.';
    }

    /**
     * Đảm bảo sự kiện luôn có mã token QR hợp lệ.
     */
    public function ensureQrSecret(SuKien $event): SuKien
    {
        if (empty($event->QRCheckInSecret)) {
            $event->QRCheckInSecret = Str::random(32);
            $event->save();
        }

        return $event;
    }

    /**
     * Tạo mã dự phòng 6 ký tự (không gây nhầm lẫn 0/O, 1/I/L) gắn liền với QRCheckInSecret hiện tại.
     */
    public function getBackupCheckInCode(SuKien $event): ?string
    {
        if (empty($event->QRCheckInSecret)) {
            return null;
        }

        $alphabet = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
        $alphabetLen = strlen($alphabet);
        $digest = hash_hmac(
            'sha256',
            $event->MaSuKien.'|'.$event->QRCheckInSecret,
            (string) config('app.key'),
            true,
        );

        $code = '';
        for ($i = 0; $i < 6; $i++) {
            $code .= $alphabet[ord($digest[$i]) % $alphabetLen];
        }

        return $code;
    }

    public function formatBackupCode(?string $code): ?string
    {
        if ($code === null || strlen($code) !== 6) {
            return $code;
        }

        return substr($code, 0, 2).'-'.substr($code, 2, 4);
    }

    /**
     * Lấy toàn bộ dữ liệu thống kê, mã QR và danh sách điểm danh của sự kiện.
     *
     * @return array{
     *     suKien: SuKien,
     *     qrUrl: string,
     *     backupCode: ?string,
     *     stats: array{checkedIn: int, qrSelf: int, manual: int, totalRegistered: int},
     *     checkedInList: Collection<int, DangKy>,
     *     pendingList: Collection<int, DangKy>
     * }
     */
    public function getAttendanceData(string $maSuKien): array
    {
        $event = $this->ensureQrSecret($this->getById($maSuKien));

        $registrations = DangKy::with('nguoiDung')
            ->where('MaSuKien', $event->MaSuKien)
            ->where(function (Builder $query): void {
                $query->whereNull('TrangThai')
                    ->orWhere('TrangThai', '!=', TrangThaiDangKy::HUY_DANG_KY->value);
            })
            ->get();

        $checkedInList = $registrations
            ->filter(fn (DangKy $dk): bool => $dk->TrangThai === TrangThaiDangKy::DA_CHECK_IN)
            ->sortByDesc('ThoiGianCheckIn')
            ->values();

        $pendingList = $registrations
            ->filter(fn (DangKy $dk): bool => $dk->TrangThai !== TrangThaiDangKy::DA_CHECK_IN)
            ->values();

        $qrSelfCount = $checkedInList
            ->filter(fn (DangKy $dk): bool => $dk->PhuongThucCheckIn === 'QR_SELF')
            ->count();

        $manualCount = $checkedInList
            ->filter(fn (DangKy $dk): bool => $dk->PhuongThucCheckIn === 'MANUAL')
            ->count();

        return [
            'suKien' => $event,
            'qrUrl' => route('sukien.qr.checkin', [
                'id' => $event->MaSuKien,
                'token' => $event->QRCheckInSecret,
            ]),
            'backupCode' => $this->formatBackupCode($this->getBackupCheckInCode($event)),
            'stats' => [
                'checkedIn' => $checkedInList->count(),
                'qrSelf' => $qrSelfCount,
                'manual' => $manualCount,
                'totalRegistered' => $registrations->count(),
            ],
            'checkedInList' => $checkedInList,
            'pendingList' => $pendingList,
        ];
    }

    /**
     * Bật hoặc tắt trạng thái mở điểm danh của sự kiện.
     */
    public function toggleCheckIn(string $maSuKien): SuKien
    {
        $event = $this->ensureQrSecret($this->getById($maSuKien));
        $event->TrangThaiCheckIn = ! $event->TrangThaiCheckIn;
        $event->save();

        return $event;
    }

    /**
     * Tạo mới token QR để vô hiệu hóa mã QR cũ.
     */
    public function regenerateQrToken(string $maSuKien): SuKien
    {
        $event = $this->getById($maSuKien);
        $event->QRCheckInSecret = Str::random(32);
        $event->save();

        return $event;
    }

    /**
     * Lấy lịch sử điểm danh sự kiện của người dùng.
     *
     * @return Collection<int, DangKy>
     */
    public function getUserAttendanceHistory(NguoiDung $user): Collection
    {
        return DangKy::query()
            ->with(['suKien.cauLacBo'])
            ->where('MaNguoiDung', $user->MaNguoiDung)
            ->where('TrangThai', TrangThaiDangKy::DA_CHECK_IN->value)
            ->latest('ThoiGianCheckIn')
            ->latest('MaDangKy')
            ->get();
    }

    /**
     * Tổng hợp dữ liệu cho màn hình Tự Quét QR Điểm danh của sinh viên.
     *
     * @return array{
     *     attendanceHistory: Collection<int, DangKy>,
     *     scannerStats: array{
     *         checkedInCount: int,
     *         qrSelfCount: int,
     *         manualCount: int,
     *         totalRegisteredCount: int,
     *         attendanceRate: int,
     *         openSessionsCount: int
     *     },
     *     featuredOpenEvent: ?SuKien
     * }
     */
    public function getQrScannerData(?NguoiDung $user): array
    {
        $attendanceHistory = $user instanceof NguoiDung
            ? $this->getUserAttendanceHistory($user)
            : collect();

        $checkedInCount = $attendanceHistory->count();
        $qrSelfCount = $attendanceHistory
            ->filter(fn (DangKy $dk): bool => $dk->PhuongThucCheckIn !== 'MANUAL')
            ->count();
        $manualCount = $attendanceHistory
            ->filter(fn (DangKy $dk): bool => $dk->PhuongThucCheckIn === 'MANUAL')
            ->count();

        $totalRegisteredCount = $user instanceof NguoiDung
            ? DangKy::query()
                ->where('MaNguoiDung', $user->MaNguoiDung)
                ->where(function (Builder $query): void {
                    $query->whereNull('TrangThai')
                        ->orWhere('TrangThai', '!=', TrangThaiDangKy::HUY_DANG_KY->value);
                })
                ->count()
            : 0;

        $attendanceRate = $totalRegisteredCount > 0
            ? min(100, (int) round(($checkedInCount / $totalRegisteredCount) * 100))
            : 0;

        $openEventsQuery = SuKien::query()
            ->with('cauLacBo')
            ->where('TrangThaiCheckIn', true)
            ->where('TrangThaiKiemDuyet', SuKienKiemDuyet::DA_DUYET->value);

        if (! ($user instanceof NguoiDung && $user->VaiTro === NguoiDungVaiTro::ADMIN)) {
            $activeClubIds = $user instanceof NguoiDung
                ? ThanhVienCLB::query()
                    ->where('MaNguoiDung', $user->MaNguoiDung)
                    ->where('TrangThai', ThanhVienTrangThai::DANG_HOAT_DONG->value)
                    ->pluck('MaCLB')
                    ->map(fn ($id): int => (int) $id)
                    ->unique()
                    ->values()
                    ->all()
                : [];

            $openEventsQuery->where(function (Builder $query) use ($activeClubIds): void {
                $query->where('LoaiSuKien', SuKienLoai::CONG_KHAI->value);

                if ($activeClubIds !== []) {
                    $query->orWhere(function (Builder $sub) use ($activeClubIds): void {
                        $sub->where('LoaiSuKien', SuKienLoai::NOI_BO->value)
                            ->whereIn('MaCLB', $activeClubIds);
                    });
                }
            });
        }

        $openEvents = $openEventsQuery
            ->orderByDesc('updated_at')
            ->orderBy('ThoiGianBatDau')
            ->get();

        $featuredOpenEvent = null;
        if ($user instanceof NguoiDung && $openEvents->isNotEmpty()) {
            $pendingEventIds = DangKy::query()
                ->where('MaNguoiDung', $user->MaNguoiDung)
                ->whereIn('MaSuKien', $openEvents->pluck('MaSuKien'))
                ->where(function (Builder $query): void {
                    $query->whereNull('TrangThai')
                        ->orWhereNotIn('TrangThai', [
                            TrangThaiDangKy::HUY_DANG_KY->value,
                            TrangThaiDangKy::DA_CHECK_IN->value,
                        ]);
                })
                ->pluck('MaSuKien')
                ->all();

            $featuredOpenEvent = $openEvents->first(
                fn (SuKien $event): bool => in_array($event->MaSuKien, $pendingEventIds, true),
            );
        }

        $featuredOpenEvent ??= $openEvents->first();

        return [
            'attendanceHistory' => $attendanceHistory,
            'scannerStats' => [
                'checkedInCount' => $checkedInCount,
                'qrSelfCount' => $qrSelfCount,
                'manualCount' => $manualCount,
                'totalRegisteredCount' => $totalRegisteredCount,
                'attendanceRate' => $attendanceRate,
                'openSessionsCount' => $openEvents->count(),
            ],
            'featuredOpenEvent' => $featuredOpenEvent,
        ];
    }

    /**
     * Phân giải mã 6 ký tự, token bí mật hoặc đường dẫn QR thành URL xem trước xác nhận.
     *
     * @return ?array{eventId: int, token: string, previewUrl: string}
     */
    public function resolveQrInput(string $rawInput): ?array
    {
        $trimmed = trim($rawInput);
        if ($trimmed === '') {
            return null;
        }

        // 1. Hỗ trợ URL đầy đủ hoặc đường dẫn tương đối /diem-danh/qr/{id}/{token}
        if (preg_match('#/diem-danh/qr/(\d+)/([^/?\#\s]+)#', $trimmed, $matches) === 1) {
            $eventId = (int) $matches[1];
            $token = urldecode($matches[2]);
            $event = SuKien::query()->find($eventId);

            if ($event !== null) {
                return [
                    'eventId' => $event->MaSuKien,
                    'token' => $token,
                    'previewUrl' => route('sukien.qr.preview', [$event->MaSuKien, $token]),
                ];
            }

            return null;
        }

        // 2. Hỗ trợ nhập trực tiếp chuỗi QRCheckInSecret đầy đủ
        if (strlen($trimmed) >= 16) {
            $eventBySecret = SuKien::query()
                ->where('QRCheckInSecret', $trimmed)
                ->first();

            if ($eventBySecret !== null) {
                return [
                    'eventId' => $eventBySecret->MaSuKien,
                    'token' => (string) $eventBySecret->QRCheckInSecret,
                    'previewUrl' => route('sukien.qr.preview', [$eventBySecret->MaSuKien, $eventBySecret->QRCheckInSecret]),
                ];
            }
        }

        // 3. Hỗ trợ mã Token/OTP dự phòng 6 ký tự (loại bỏ dấu gạch ngang & khoảng trắng)
        $normalizedCode = preg_replace('/[^A-Z0-9]/', '', Str::upper($trimmed)) ?? '';
        if (strlen($normalizedCode) === 6) {
            $candidates = SuKien::query()
                ->whereNotNull('QRCheckInSecret')
                ->where('QRCheckInSecret', '!=', '')
                ->orderByDesc('TrangThaiCheckIn')
                ->orderByDesc('MaSuKien')
                ->get();

            foreach ($candidates as $candidate) {
                $expectedCode = $this->getBackupCheckInCode($candidate);
                if ($expectedCode !== null && hash_equals($expectedCode, $normalizedCode)) {
                    return [
                        'eventId' => $candidate->MaSuKien,
                        'token' => (string) $candidate->QRCheckInSecret,
                        'previewUrl' => route('sukien.qr.preview', [$candidate->MaSuKien, $candidate->QRCheckInSecret]),
                    ];
                }
            }
        }

        return null;
    }

    /**
     * Kiểm tra mã QR và lấy thông tin sự kiện cùng thông tin cá nhân để hiển thị form xác nhận.
     *
     * @return array{
     *     status: string,
     *     message: string,
     *     event: SuKien,
     *     user: NguoiDung,
     *     token: string,
     *     dangKy?: DangKy
     * }
     */
    public function getQrConfirmationData(string $maSuKien, string $token, NguoiDung $user): array
    {
        $event = SuKien::with('cauLacBo')->findOrFail($maSuKien);

        if (empty($event->QRCheckInSecret) || ! hash_equals((string) $event->QRCheckInSecret, $token)) {
            return [
                'status' => 'invalid_token',
                'message' => 'Mã QR không hợp lệ hoặc đã được làm mới. Vui lòng quét lại mã QR hiện tại trên màn hình.',
                'event' => $event,
                'user' => $user,
                'token' => $token,
            ];
        }

        if ($event->TrangThaiKiemDuyet !== SuKienKiemDuyet::DA_DUYET) {
            return [
                'status' => 'session_closed',
                'message' => 'Sự kiện này hiện đang chờ kiểm duyệt, đã bị ẩn hoặc đã hủy bởi Quản trị viên.',
                'event' => $event,
                'user' => $user,
                'token' => $token,
            ];
        }

        if (! $event->TrangThaiCheckIn) {
            return [
                'status' => 'session_closed',
                'message' => 'Phiên điểm danh cho sự kiện này hiện đang đóng. Vui lòng liên hệ Ban tổ chức.',
                'event' => $event,
                'user' => $user,
                'token' => $token,
            ];
        }

        $existingCheckedIn = DangKy::where('MaSuKien', $event->MaSuKien)
            ->where('MaNguoiDung', $user->MaNguoiDung)
            ->where('TrangThai', TrangThaiDangKy::DA_CHECK_IN->value)
            ->first();

        if ($existingCheckedIn) {
            $checkedAt = $existingCheckedIn->ThoiGianCheckIn?->format('H:i d/m/Y') ?? 'trước đó';

            return [
                'status' => 'already_checked_in',
                'message' => "Bạn đã điểm danh sự kiện này vào lúc {$checkedAt}.",
                'event' => $event,
                'user' => $user,
                'token' => $token,
                'dangKy' => $existingCheckedIn,
            ];
        }

        return [
            'status' => 'ready',
            'message' => 'Vui lòng kiểm tra thông tin cá nhân và sự kiện trước khi xác nhận điểm danh.',
            'event' => $event,
            'user' => $user,
            'token' => $token,
        ];
    }

    /**
     * Xử lý lượt tự quét QR điểm danh của người tham gia.
     *
     * @param  array<string, mixed>  $submittedInfo
     * @return array{
     *     status: string,
     *     message: string,
     *     event: SuKien,
     *     dangKy?: DangKy
     * }
     */
    public function processQrCheckIn(string $maSuKien, string $token, NguoiDung $user, array $submittedInfo = []): array
    {
        $event = SuKien::with('cauLacBo')->findOrFail($maSuKien);

        if (empty($event->QRCheckInSecret) || ! hash_equals((string) $event->QRCheckInSecret, $token)) {
            return [
                'status' => 'invalid_token',
                'message' => 'Mã QR không hợp lệ hoặc đã được làm mới. Vui lòng quét lại mã QR hiện tại trên màn hình.',
                'event' => $event,
            ];
        }

        if ($event->TrangThaiKiemDuyet !== SuKienKiemDuyet::DA_DUYET) {
            return [
                'status' => 'session_closed',
                'message' => 'Sự kiện này hiện đang chờ kiểm duyệt, đã bị ẩn hoặc đã hủy bởi Quản trị viên.',
                'event' => $event,
            ];
        }

        if (! $event->TrangThaiCheckIn) {
            return [
                'status' => 'session_closed',
                'message' => 'Phiên điểm danh cho sự kiện này hiện đang đóng. Vui lòng liên hệ Ban tổ chức.',
                'event' => $event,
            ];
        }

        $dangKy = DangKy::with('nguoiDung')
            ->where('MaSuKien', $event->MaSuKien)
            ->where('MaNguoiDung', $user->MaNguoiDung)
            ->where(function (Builder $query): void {
                $query->whereNull('TrangThai')
                    ->orWhere('TrangThai', '!=', TrangThaiDangKy::HUY_DANG_KY->value);
            })
            ->first();

        if (! $dangKy) {
            return [
                'status' => 'not_registered',
                'message' => 'Bạn chưa có tên trong danh sách đăng ký của sự kiện này, hệ thống đã bỏ qua lượt điểm danh.',
                'event' => $event,
            ];
        }

        $registeredUser = $dangKy->nguoiDung ?? $user;
        if ($submittedInfo !== [] && ! $this->matchesRegisteredPersonalInfo($registeredUser, $submittedInfo)) {
            return [
                'status' => 'not_registered',
                'message' => 'Thông tin cá nhân không khớp với danh sách đã đăng ký sự kiện (không đăng ký hợp lệ), hệ thống đã bỏ qua lượt điểm danh.',
                'event' => $event,
            ];
        }

        if ($dangKy->TrangThai === TrangThaiDangKy::DA_CHECK_IN) {
            $checkedAt = $dangKy->ThoiGianCheckIn?->format('H:i d/m/Y') ?? 'trước đó';

            return [
                'status' => 'already_checked_in',
                'message' => "Bạn đã điểm danh sự kiện này vào lúc {$checkedAt}.",
                'event' => $event,
                'dangKy' => $dangKy,
            ];
        }

        $dangKy->update([
            'TrangThai' => TrangThaiDangKy::DA_CHECK_IN,
            'ThoiGianCheckIn' => now(),
            'MaQRToken' => $token,
            'PhuongThucCheckIn' => 'QR_SELF',
        ]);

        return [
            'status' => 'success',
            'message' => "Điểm danh thành công! Chào mừng {$user->HoTen} đã có mặt tại sự kiện.",
            'event' => $event,
            'dangKy' => $dangKy->refresh(),
        ];
    }

    /**
     * Điểm danh thủ công dự phòng cho người đã đăng ký (không áp dụng cho lượt đã hủy đăng ký).
     */
    public function manualCheckIn(string $maSuKien, int $maDangKy): DangKy
    {
        $dangKy = DangKy::where('MaSuKien', (int) $maSuKien)
            ->where('MaDangKy', $maDangKy)
            ->where(function (Builder $query): void {
                $query->whereNull('TrangThai')
                    ->orWhere('TrangThai', '!=', TrangThaiDangKy::HUY_DANG_KY->value);
            })
            ->firstOrFail();

        if ($dangKy->TrangThai !== TrangThaiDangKy::DA_CHECK_IN) {
            $dangKy->update([
                'TrangThai' => TrangThaiDangKy::DA_CHECK_IN,
                'ThoiGianCheckIn' => now(),
                'PhuongThucCheckIn' => 'MANUAL',
            ]);
        }

        return $dangKy->refresh();
    }

    /**
     * Đối chiếu thông tin cá nhân trên form xác nhận với hồ sơ người dùng đã đăng ký.
     *
     * @param  array<string, mixed>  $submittedInfo
     */
    private function matchesRegisteredPersonalInfo(NguoiDung $registeredUser, array $submittedInfo): bool
    {
        $normalize = static fn (?string $value): string => Str::lower(preg_replace('/\s+/', ' ', trim((string) $value)) ?? '');

        $requiredPairs = [
            [$registeredUser->HoTen, $submittedInfo['HoTen'] ?? null],
            [$registeredUser->MSSV, $submittedInfo['MSSV'] ?? null],
            [$registeredUser->Email, $submittedInfo['Email'] ?? null],
        ];

        foreach ($requiredPairs as [$expected, $actual]) {
            if ($normalize($expected) !== $normalize(is_string($actual) ? $actual : '')) {
                return false;
            }
        }

        if (! empty($registeredUser->SDT) && ! empty($submittedInfo['SDT'])) {
            $expectedPhone = preg_replace('/\s+/', '', (string) $registeredUser->SDT);
            $actualPhone = preg_replace('/\s+/', '', (string) $submittedInfo['SDT']);

            if ($expectedPhone !== $actualPhone) {
                return false;
            }
        }

        return true;
    }
}
