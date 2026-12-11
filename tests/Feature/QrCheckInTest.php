<?php

namespace Tests\Feature;

use App\Enums\NguoiDungTrangThai;
use App\Enums\NguoiDungVaiTro;
use App\Enums\SuKienLoai;
use App\Enums\TrangThaiDangKy;
use App\Models\CauLacBo;
use App\Models\DangKy;
use App\Models\NguoiDung;
use App\Models\SuKien;
use App\Models\ThanhVienCLB;
use App\Services\SuKienService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class QrCheckInTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $username, string $mssv, string $email): NguoiDung
    {
        return NguoiDung::create([
            'TenTaiKhoan' => $username,
            'MatKhauHash' => Hash::make('password123'),
            'MSSV' => $mssv,
            'HoTen' => 'Sinh viên '.$mssv,
            'Email' => $email,
            'NgaySinh' => '2004-01-01',
            'VaiTro' => NguoiDungVaiTro::USER,
            'TrangThai' => NguoiDungTrangThai::HOAT_DONG,
        ]);
    }

    /**
     * @return array{manager: NguoiDung, club: CauLacBo, event: SuKien}
     */
    private function createManagedEvent(): array
    {
        $manager = $this->createUser('manager_'.uniqid(), '2252'.random_int(1000, 9999), uniqid().'@uit.edu.vn');

        $club = CauLacBo::create([
            'TenCLB' => 'CLB Công nghệ Test',
            'TrangThai' => 'DANG_HOAT_DONG',
            'NgayTao' => now(),
        ]);

        ThanhVienCLB::create([
            'MaCLB' => $club->MaCLB,
            'MaNguoiDung' => $manager->MaNguoiDung,
            'ChucVu' => 'CHU_NHIEM',
            'NgayThamGia' => now(),
            'TrangThai' => 'DANG_HOAT_DONG',
        ]);

        $event = SuKien::create([
            'TenSuKien' => 'Hội thảo AI & Ứng dụng',
            'DiaDiem' => 'Hội trường E',
            'SoLuongToiDa' => 50,
            'ThoiGianMoDangKy' => now()->subDay(),
            'ThoiGianDongDangKy' => now()->addDay(),
            'ThoiGianBatDau' => now(),
            'ThoiGianKetThuc' => now()->addHours(3),
            'LoaiSuKien' => SuKienLoai::CONG_KHAI->value,
            'MaCLB' => $club->MaCLB,
        ]);

        return [
            'manager' => $manager,
            'club' => $club,
            'event' => $event,
        ];
    }

    public function test_manager_can_open_attendance_and_qr_checkin_verifies_registration(): void
    {
        ['manager' => $manager, 'event' => $event] = $this->createManagedEvent();
        $registered = $this->createUser('sv_reg', '22520002', 'reg@uit.edu.vn');
        $unregistered = $this->createUser('sv_unreg', '22520003', 'unreg@uit.edu.vn');

        DangKy::create([
            'MaNguoiDung' => $registered->MaNguoiDung,
            'MaSuKien' => $event->MaSuKien,
            'TrangThai' => TrangThaiDangKy::DA_XAC_NHAN,
            'NgayDangKy' => now(),
        ]);

        $this->actingAs($manager)
            ->get(route('sukien.attendance', $event->MaSuKien))
            ->assertOk()
            ->assertSee('Hội thảo AI & Ứng dụng');

        $event->refresh();
        $this->assertNotEmpty($event->QRCheckInSecret);
        $this->assertFalse($event->TrangThaiCheckIn);

        $qrUrl = route('sukien.qr.checkin', [$event->MaSuKien, $event->QRCheckInSecret]);

        $this->actingAs($registered)
            ->get($qrUrl)
            ->assertOk()
            ->assertSee('Phiên điểm danh đang đóng');

        $this->actingAs($manager)
            ->post(route('sukien.attendance.toggle', $event->MaSuKien))
            ->assertRedirect(route('sukien.attendance', $event->MaSuKien));

        $this->actingAs($unregistered)
            ->get($qrUrl)
            ->assertOk()
            ->assertSee('Chưa có trong danh sách đăng ký');

        $this->assertDatabaseMissing('dang_kies', [
            'MaNguoiDung' => $unregistered->MaNguoiDung,
            'MaSuKien' => $event->MaSuKien,
        ]);

        $this->actingAs($registered)
            ->get($qrUrl)
            ->assertOk()
            ->assertSee('Điểm danh thành công!');

        $this->assertDatabaseHas('dang_kies', [
            'MaNguoiDung' => $registered->MaNguoiDung,
            'MaSuKien' => $event->MaSuKien,
            'TrangThai' => TrangThaiDangKy::DA_CHECK_IN->value,
            'PhuongThucCheckIn' => 'QR_SELF',
        ]);

        $this->actingAs($registered)
            ->get($qrUrl)
            ->assertOk()
            ->assertSee('Đã điểm danh trước đó');

        $this->actingAs($manager)
            ->getJson(route('sukien.attendance.data', $event->MaSuKien))
            ->assertOk()
            ->assertJsonPath('stats.checkedIn', 1)
            ->assertJsonPath('stats.qrSelf', 1)
            ->assertJsonPath('checkedInList.0.mssv', '22520002');
    }

    public function test_two_step_qr_preview_and_confirm_verifies_personal_info_and_updates_history(): void
    {
        ['manager' => $manager, 'event' => $event] = $this->createManagedEvent();
        $registered = $this->createUser('sv_2step', '22520010', 'twostep@uit.edu.vn');
        $unregistered = $this->createUser('sv_2step_unreg', '22520011', 'twostep_unreg@uit.edu.vn');

        DangKy::create([
            'MaNguoiDung' => $registered->MaNguoiDung,
            'MaSuKien' => $event->MaSuKien,
            'TrangThai' => TrangThaiDangKy::DA_XAC_NHAN,
            'NgayDangKy' => now(),
        ]);

        $this->actingAs($manager)->get(route('sukien.attendance', $event->MaSuKien))->assertOk();
        $this->actingAs($manager)->post(route('sukien.attendance.toggle', $event->MaSuKien));
        $event->refresh();

        $previewUrl = route('sukien.qr.preview', [$event->MaSuKien, $event->QRCheckInSecret]);
        $confirmUrl = route('sukien.qr.confirm', [$event->MaSuKien, $event->QRCheckInSecret]);

        // Bước 1: Lấy thông tin sự kiện & cá nhân (chưa ghi nhận điểm danh)
        $this->actingAs($registered)
            ->getJson($previewUrl)
            ->assertOk()
            ->assertJsonPath('status', 'ready')
            ->assertJsonPath('event.tenSuKien', 'Hội thảo AI & Ứng dụng')
            ->assertJsonPath('user.MSSV', '22520010');

        // Thiếu thông tin bắt buộc -> 422
        $this->actingAs($registered)
            ->postJson($confirmUrl, [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['HoTen', 'MSSV', 'Email']);

        // Chưa đăng ký -> bỏ qua
        $this->actingAs($unregistered)
            ->postJson($confirmUrl, [
                'HoTen' => $unregistered->HoTen,
                'MSSV' => $unregistered->MSSV,
                'Email' => $unregistered->Email,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'not_registered');

        // Đã đăng ký nhưng sai MSSV -> bỏ qua, giữ nguyên DA_XAC_NHAN
        $this->actingAs($registered)
            ->postJson($confirmUrl, [
                'HoTen' => $registered->HoTen,
                'MSSV' => '99999999',
                'Email' => $registered->Email,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'not_registered');

        $this->assertDatabaseHas('dang_kies', [
            'MaNguoiDung' => $registered->MaNguoiDung,
            'MaSuKien' => $event->MaSuKien,
            'TrangThai' => TrangThaiDangKy::DA_XAC_NHAN->value,
        ]);

        // Đúng thông tin cá nhân -> ghi nhận DA_CHECK_IN
        $this->actingAs($registered)
            ->postJson($confirmUrl, [
                'HoTen' => $registered->HoTen,
                'MSSV' => $registered->MSSV,
                'Email' => $registered->Email,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('historyItem.tenSuKien', 'Hội thảo AI & Ứng dụng');

        $this->assertDatabaseHas('dang_kies', [
            'MaNguoiDung' => $registered->MaNguoiDung,
            'MaSuKien' => $event->MaSuKien,
            'TrangThai' => TrangThaiDangKy::DA_CHECK_IN->value,
            'PhuongThucCheckIn' => 'QR_SELF',
        ]);

        // Trang quét QR nhận biến attendanceHistory có sự kiện vừa check-in
        $this->actingAs($registered)
            ->get(route('qr.scanner'))
            ->assertOk()
            ->assertViewHas('attendanceHistory', function ($history) use ($event): bool {
                return $history->contains(fn ($item): bool => $item->MaSuKien === $event->MaSuKien);
            });
    }

    public function test_regenerate_qr_invalidates_old_token_and_manual_checkin_rejects_cancelled(): void
    {
        ['manager' => $manager, 'event' => $event] = $this->createManagedEvent();
        $outsider = $this->createUser('outsider', '22520020', 'outsider@uit.edu.vn');
        $cancelled = $this->createUser('cancelled', '22520021', 'cancelled@uit.edu.vn');

        $cancelledReg = DangKy::create([
            'MaNguoiDung' => $cancelled->MaNguoiDung,
            'MaSuKien' => $event->MaSuKien,
            'TrangThai' => TrangThaiDangKy::HUY_DANG_KY,
            'NgayDangKy' => now(),
        ]);

        $this->actingAs($manager)->get(route('sukien.attendance', $event->MaSuKien))->assertOk();
        $this->actingAs($manager)->post(route('sukien.attendance.toggle', $event->MaSuKien));
        $event->refresh();
        $oldToken = $event->QRCheckInSecret;

        // Tạo lại QR -> token cũ bị vô hiệu
        $this->actingAs($manager)
            ->post(route('sukien.attendance.regenerate', $event->MaSuKien))
            ->assertRedirect(route('sukien.attendance', $event->MaSuKien));

        $event->refresh();
        $this->assertNotSame($oldToken, $event->QRCheckInSecret);

        $this->actingAs($outsider)
            ->getJson(route('sukien.qr.preview', [$event->MaSuKien, $oldToken]))
            ->assertOk()
            ->assertJsonPath('status', 'invalid_token');

        // Sinh viên thường không có quyền quản lý điểm danh
        $this->actingAs($outsider)
            ->get(route('sukien.attendance', $event->MaSuKien))
            ->assertForbidden();

        $this->actingAs($outsider)
            ->post(route('sukien.attendance.toggle', $event->MaSuKien))
            ->assertForbidden();

        // Điểm danh thủ công không được phép áp dụng cho đăng ký đã hủy
        $this->actingAs($manager)
            ->post(route('sukien.attendance.manual', [$event->MaSuKien, $cancelledReg->MaDangKy]))
            ->assertNotFound();
    }

    public function test_guest_scanning_qr_is_redirected_to_login(): void
    {
        $event = SuKien::create([
            'TenSuKien' => 'Workshop Laravel',
            'SoLuongToiDa' => 30,
            'ThoiGianMoDangKy' => now()->subDay(),
            'ThoiGianDongDangKy' => now()->addDay(),
            'ThoiGianBatDau' => now(),
            'ThoiGianKetThuc' => now()->addHours(2),
            'LoaiSuKien' => SuKienLoai::CONG_KHAI->value,
            'QRCheckInSecret' => 'test-secret-token',
            'TrangThaiCheckIn' => true,
        ]);

        $this->get(route('sukien.qr.checkin', [$event->MaSuKien, 'test-secret-token']))
            ->assertRedirect(route('login'));
    }

    public function test_backup_code_and_qr_url_resolve_via_scanner_and_invalidate_on_regenerate(): void
    {
        ['manager' => $manager, 'event' => $event] = $this->createManagedEvent();
        $student = $this->createUser('sv_otp', '22520030', 'otp@uit.edu.vn');

        DangKy::create([
            'MaNguoiDung' => $student->MaNguoiDung,
            'MaSuKien' => $event->MaSuKien,
            'TrangThai' => TrangThaiDangKy::DA_XAC_NHAN,
            'NgayDangKy' => now(),
        ]);

        $this->actingAs($manager)->get(route('sukien.attendance', $event->MaSuKien))->assertOk();
        $this->actingAs($manager)->post(route('sukien.attendance.toggle', $event->MaSuKien));
        $event->refresh();

        $service = app(SuKienService::class);
        $rawBackupCode = $service->getBackupCheckInCode($event);
        $formattedCode = $service->formatBackupCode($rawBackupCode);
        $this->assertNotNull($rawBackupCode);
        $this->assertSame(6, strlen($rawBackupCode));

        $this->actingAs($manager)
            ->get(route('sukien.attendance', $event->MaSuKien))
            ->assertOk()
            ->assertSee((string) $formattedCode);

        $this->actingAs($manager)
            ->getJson(route('sukien.attendance.data', $event->MaSuKien))
            ->assertOk()
            ->assertJsonPath('backupCode', $formattedCode);

        $this->actingAs($student)
            ->get(route('qr.scanner'))
            ->assertOk()
            ->assertSee('Khung Quét Camera Trực Quan')
            ->assertSee('Lịch sử điểm danh sự kiện')
            ->assertViewHas('scannerStats', function (array $stats): bool {
                return $stats['openSessionsCount'] === 1;
            })
            ->assertViewHas('featuredOpenEvent', function (?SuKien $featured) use ($event): bool {
                return $featured !== null && $featured->MaSuKien === $event->MaSuKien;
            });

        // Giải mã qua OTP 6 ký tự (có dấu gạch ngang hoặc chữ thường)
        $this->actingAs($student)
            ->postJson(route('qr.resolve-code'), ['code' => strtolower((string) $formattedCode)])
            ->assertOk()
            ->assertJsonPath('status', 'found')
            ->assertJsonPath('previewUrl', route('sukien.qr.preview', [$event->MaSuKien, $event->QRCheckInSecret]));

        // Giải mã qua URL từ host khác (localhost vs 127.0.0.1)
        $this->actingAs($student)
            ->postJson(route('qr.resolve-code'), [
                'code' => 'http://127.0.0.1:8000/diem-danh/qr/'.$event->MaSuKien.'/'.$event->QRCheckInSecret,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'found');

        // Mã sai -> 404
        $this->actingAs($student)
            ->postJson(route('qr.resolve-code'), ['code' => 'ZZZZZZ'])
            ->assertNotFound()
            ->assertJsonPath('status', 'not_found');

        // Tạo lại QR -> mã dự phòng cũ không còn hiệu lực
        $this->actingAs($manager)
            ->post(route('sukien.attendance.regenerate', $event->MaSuKien))
            ->assertRedirect(route('sukien.attendance', $event->MaSuKien));

        $event->refresh();
        $newCode = $service->getBackupCheckInCode($event);
        $this->assertNotSame($rawBackupCode, $newCode);

        $this->actingAs($student)
            ->postJson(route('qr.resolve-code'), ['code' => $rawBackupCode])
            ->assertNotFound();

        $this->actingAs($student)
            ->postJson(route('qr.resolve-code'), ['code' => $newCode])
            ->assertOk()
            ->assertJsonPath('status', 'found');
    }
}
