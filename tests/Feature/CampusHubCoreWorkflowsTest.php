<?php

namespace Tests\Feature;

use App\Enums\CauLacBoTrangThai;
use App\Enums\DonUngTrangThai;
use App\Enums\DotTuyenTrangThai;
use App\Enums\NguoiDungTrangThai;
use App\Enums\NguoiDungVaiTro;
use App\Enums\SuKienLoai;
use App\Enums\ThanhVienTrangThai;
use App\Enums\TrangThaiDangKy;
use App\Mail\OtpVerificationMail;
use App\Mail\PasswordResetOtpMail;
use App\Models\CauLacBo;
use App\Models\DangKy;
use App\Models\DonUngTuyen;
use App\Models\DotTuyenThanhVien;
use App\Models\NguoiDung;
use App\Models\SuKien;
use App\Models\ThanhVienCLB;
use App\Models\ViTriTuyen;
use App\Notifications\RecruitmentApplicationReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CampusHubCoreWorkflowsTest extends TestCase
{
    use RefreshDatabase;

    private NguoiDung $admin;

    private NguoiDung $manager;

    private NguoiDung $student;

    private NguoiDung $otherStudent;

    private CauLacBo $club;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->createUser('admin.flow', 'admin.flow@campushub.test', '00000099', NguoiDungVaiTro::ADMIN);
        $this->manager = $this->createUser('manager.flow', 'manager.flow@campushub.test', '22130001', NguoiDungVaiTro::USER);
        $this->student = $this->createUser('student.flow', 'student.flow@campushub.test', '22130002', NguoiDungVaiTro::USER);
        $this->otherStudent = $this->createUser('student2.flow', 'student2.flow@campushub.test', '22130003', NguoiDungVaiTro::USER);

        $this->club = CauLacBo::create([
            'TenCLB' => 'CLB Lập trình CampusHub',
            'MoTa' => 'CLB học thuật công nghệ',
            'TrangThai' => CauLacBoTrangThai::DANG_HOAT_DONG,
            'MaDanhMucCLB' => 1,
        ]);

        ThanhVienCLB::create([
            'MaCLB' => $this->club->MaCLB,
            'MaNguoiDung' => $this->manager->MaNguoiDung,
            'ChucVu' => 'CHU_NHIEM',
            'NgayThamGia' => now()->subMonths(4),
            'TrangThai' => ThanhVienTrangThai::DANG_HOAT_DONG,
        ]);
    }

    private function createUser(string $username, string $email, string $mssv, NguoiDungVaiTro $role): NguoiDung
    {
        return NguoiDung::create([
            'TenTaiKhoan' => $username,
            'MatKhauHash' => Hash::make('Password@123'),
            'MSSV' => $mssv,
            'HoTen' => 'Họ Tên '.$username,
            'Email' => $email,
            'NgaySinh' => '2004-05-15',
            'SDT' => '0909888777',
            'Khoa' => 'Công nghệ Thông tin',
            'VaiTro' => $role,
            'TrangThai' => NguoiDungTrangThai::HOAT_DONG,
        ]);
    }

    public function test_two_step_otp_registration_and_login_workflow(): void
    {
        Mail::fake();
        $capturedOtp = null;

        // Bước 1: Gửi đăng ký -> nhận OTP qua email, chưa tạo bản ghi nguoi_dungs
        $this->postJson('/api/auth/register', [
            'TenTaiKhoan' => 'newstudent_otp',
            'HoTen' => 'Lê Minh Khôi',
            'Email' => 'newstudent.otp@campushub.test',
            'MSSV' => '22139999',
            'NgaySinh' => '2004-06-15',
            'password' => 'Secret@123',
            'password_confirmation' => 'Secret@123',
        ])
            ->assertOk()
            ->assertJsonPath('requires_verification', true);

        $this->assertDatabaseMissing('nguoi_dungs', ['Email' => 'newstudent.otp@campushub.test']);

        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) use (&$capturedOtp): bool {
            $capturedOtp = $mail->otp;

            return $mail->hasTo('newstudent.otp@campushub.test');
        });

        $this->assertNotNull($capturedOtp);

        // OTP sai -> bị chặn 422
        $this->postJson('/api/auth/verify-registration', [
            'Email' => 'newstudent.otp@campushub.test',
            'otp' => '000000',
        ])->assertStatus(422);

        // Bước 2: OTP đúng -> tạo tài khoản 201 và đăng nhập thành công
        $this->postJson('/api/auth/verify-registration', [
            'Email' => 'newstudent.otp@campushub.test',
            'otp' => $capturedOtp,
        ])
            ->assertCreated()
            ->assertJsonPath('user.Email', 'newstudent.otp@campushub.test');

        $this->assertDatabaseHas('nguoi_dungs', [
            'Email' => 'newstudent.otp@campushub.test',
            'VaiTro' => NguoiDungVaiTro::USER->value,
        ]);

        $this->postJson('/api/auth/login', [
            'identifier' => 'newstudent.otp@campushub.test',
            'password' => 'Secret@123',
        ])
            ->assertOk()
            ->assertJsonPath('user.TenTaiKhoan', 'newstudent_otp');
    }

    public function test_forgot_password_otp_and_reset_password_workflow(): void
    {
        Mail::fake();
        $resetOtp = null;

        $this->postJson('/api/auth/forgot-password', [
            'Email' => $this->student->Email,
        ])->assertOk();

        Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use (&$resetOtp): bool {
            $resetOtp = $mail->otp;

            return $mail->hasTo($this->student->Email);
        });

        $this->assertNotNull($resetOtp);

        $this->postJson('/api/auth/verify-reset-otp', [
            'Email' => $this->student->Email,
            'otp' => $resetOtp,
        ])
            ->assertOk()
            ->assertJsonPath('verified', true);

        $this->postJson('/api/auth/reset-password', [
            'Email' => $this->student->Email,
            'password' => 'NewPass@456',
            'password_confirmation' => 'NewPass@456',
        ])->assertOk();

        $this->postJson('/api/auth/login', [
            'identifier' => $this->student->Email,
            'password' => 'NewPass@456',
        ])->assertOk();
    }

    public function test_public_and_internal_event_registration_capacity_and_cancellation_workflow(): void
    {
        $publicEvent = SuKien::create([
            'TenSuKien' => 'Talkshow AI 2026',
            'DiaDiem' => 'Hội trường Lớn',
            'SoLuongToiDa' => 1,
            'ThoiGianMoDangKy' => now()->subHour(),
            'ThoiGianDongDangKy' => now()->addDays(2),
            'ThoiGianBatDau' => now()->addDays(3),
            'ThoiGianKetThuc' => now()->addDays(3)->addHours(2),
            'LoaiSuKien' => SuKienLoai::CONG_KHAI,
            'MaCLB' => $this->club->MaCLB,
        ]);

        $internalEvent = SuKien::create([
            'TenSuKien' => 'Sinh hoạt Nội bộ CLB',
            'DiaDiem' => 'Phòng B305',
            'SoLuongToiDa' => 20,
            'ThoiGianMoDangKy' => now()->subHour(),
            'ThoiGianDongDangKy' => now()->addDays(2),
            'ThoiGianBatDau' => now()->addDays(3),
            'ThoiGianKetThuc' => now()->addDays(3)->addHours(2),
            'LoaiSuKien' => SuKienLoai::NOI_BO,
            'MaCLB' => $this->club->MaCLB,
        ]);

        // Sinh viên 1 đăng ký sự kiện công khai thành công
        $this->actingAs($this->student, 'web')
            ->post(route('portal.events.register', $publicEvent->MaSuKien), [
                'SDT' => '0912345678',
                'Khoa' => 'Kỹ thuật Phần mềm',
                'DongYNoiQuy' => '1',
            ])
            ->assertRedirect(route('portal.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('dang_kies', [
            'MaNguoiDung' => $this->student->MaNguoiDung,
            'MaSuKien' => $publicEvent->MaSuKien,
            'TrangThai' => TrangThaiDangKy::DA_XAC_NHAN->value,
        ]);

        // Đăng ký trùng bị chặn
        $this->post(route('portal.events.register', $publicEvent->MaSuKien), [
            'SDT' => '0912345678',
            'Khoa' => 'Kỹ thuật Phần mềm',
            'DongYNoiQuy' => '1',
        ])->assertSessionHasErrors('event_id', null, 'eventRegister');

        // Sinh viên 2 không thể đăng ký vì sự kiện đã đầy (SoLuongToiDa = 1)
        $this->actingAs($this->otherStudent, 'web')
            ->post(route('portal.events.register', $publicEvent->MaSuKien), [
                'SDT' => '0987654321',
                'Khoa' => 'Hệ thống Thông tin',
                'DongYNoiQuy' => '1',
            ])->assertSessionHasErrors('event_id', null, 'eventRegister');

        // Sinh viên chưa phải thành viên CLB không thể đăng ký sự kiện nội bộ
        $this->post(route('portal.events.register', $internalEvent->MaSuKien), [
            'SDT' => '0987654321',
            'Khoa' => 'Hệ thống Thông tin',
            'DongYNoiQuy' => '1',
        ])->assertSessionHasErrors('event_id', null, 'eventRegister');

        // Sinh viên 1 hủy đăng ký thành công trước hạn
        $this->actingAs($this->student, 'web')
            ->delete(route('portal.events.cancel', $publicEvent->MaSuKien))
            ->assertRedirect(route('portal.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('dang_kies', [
            'MaNguoiDung' => $this->student->MaNguoiDung,
            'MaSuKien' => $publicEvent->MaSuKien,
            'TrangThai' => TrangThaiDangKy::HUY_DANG_KY->value,
        ]);
    }

    public function test_self_checkin_qr_and_manual_attendance_workflow(): void
    {
        $event = SuKien::create([
            'TenSuKien' => 'Hackathon CampusHub',
            'DiaDiem' => 'Nhà đa năng',
            'SoLuongToiDa' => 100,
            'ThoiGianMoDangKy' => now()->subDays(2),
            'ThoiGianDongDangKy' => now()->subHour(),
            'ThoiGianBatDau' => now()->subMinutes(10),
            'ThoiGianKetThuc' => now()->addHours(4),
            'LoaiSuKien' => SuKienLoai::CONG_KHAI,
            'MaCLB' => $this->club->MaCLB,
            'TrangThaiCheckIn' => false,
        ]);

        $reg1 = DangKy::create([
            'MaNguoiDung' => $this->student->MaNguoiDung,
            'MaSuKien' => $event->MaSuKien,
            'TrangThai' => TrangThaiDangKy::DA_XAC_NHAN,
        ]);

        $reg2 = DangKy::create([
            'MaNguoiDung' => $this->otherStudent->MaNguoiDung,
            'MaSuKien' => $event->MaSuKien,
            'TrangThai' => TrangThaiDangKy::DA_XAC_NHAN,
        ]);

        // Quản lý CLB mở phiên điểm danh QR
        $this->actingAs($this->manager, 'web')
            ->post(route('sukien.attendance.toggle', $event->MaSuKien))
            ->assertRedirect(route('sukien.attendance', $event->MaSuKien));

        $event->refresh();
        $this->assertTrue($event->TrangThaiCheckIn);
        $this->assertNotEmpty($event->QRCheckInSecret);
        $token = $event->QRCheckInSecret;

        // Sinh viên 1 quét QR xem trước -> status ready
        $this->actingAs($this->student, 'web')
            ->getJson(route('sukien.qr.preview', [$event->MaSuKien, $token]))
            ->assertOk()
            ->assertJsonPath('status', 'ready');

        // Gửi sai MSSV khi xác nhận -> not_registered
        $this->postJson(route('sukien.qr.confirm', [$event->MaSuKien, $token]), [
            'HoTen' => $this->student->HoTen,
            'MSSV' => '99999999',
            'Email' => $this->student->Email,
        ])
            ->assertOk()
            ->assertJsonPath('status', 'not_registered');

        // Gửi đúng thông tin -> điểm danh thành công (QR_SELF)
        $this->postJson(route('sukien.qr.confirm', [$event->MaSuKien, $token]), [
            'HoTen' => $this->student->HoTen,
            'MSSV' => $this->student->MSSV,
            'Email' => $this->student->Email,
            'SDT' => $this->student->SDT,
        ])
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $reg1->refresh();
        $this->assertSame(TrangThaiDangKy::DA_CHECK_IN, $reg1->TrangThai);
        $this->assertSame('QR_SELF', $reg1->PhuongThucCheckIn);

        // Quét lại lần 2 -> already_checked_in
        $this->postJson(route('sukien.qr.confirm', [$event->MaSuKien, $token]), [
            'HoTen' => $this->student->HoTen,
            'MSSV' => $this->student->MSSV,
            'Email' => $this->student->Email,
        ])
            ->assertOk()
            ->assertJsonPath('status', 'already_checked_in');

        // Quản lý CLB tạo lại mã QR -> mã cũ bị vô hiệu (invalid_token)
        $this->actingAs($this->manager, 'web')
            ->post(route('sukien.attendance.regenerate', $event->MaSuKien))
            ->assertRedirect(route('sukien.attendance', $event->MaSuKien));

        $this->actingAs($this->otherStudent, 'web')
            ->getJson(route('sukien.qr.preview', [$event->MaSuKien, $token]))
            ->assertOk()
            ->assertJsonPath('status', 'invalid_token');

        // Quản lý CLB điểm danh thủ công cho Sinh viên 2 -> MANUAL
        $this->actingAs($this->manager, 'web')
            ->post(route('sukien.attendance.manual', [$event->MaSuKien, $reg2->MaDangKy]))
            ->assertRedirect(route('sukien.attendance', $event->MaSuKien));

        $reg2->refresh();
        $this->assertSame(TrangThaiDangKy::DA_CHECK_IN, $reg2->TrangThai);
        $this->assertSame('MANUAL', $reg2->PhuongThucCheckIn);
    }

    public function test_club_recruitment_application_and_manager_review_workflow(): void
    {
        Storage::fake('local');
        Notification::fake();

        $campaign = DotTuyenThanhVien::create([
            'TenDotTuyen' => 'Tuyển Thành viên Gen 5',
            'MoTa' => 'Đợt tuyển chính thức',
            'DiaDiemPhongVan' => 'Phòng A102',
            'NgayBatDau' => now()->subDay(),
            'NgayKetThuc' => now()->addDays(10),
            'NgayPhongVan' => now()->addDays(12),
            'NgayCongBoKetQua' => now()->addDays(15),
            'LaBanNhap' => false,
            'TrangThai' => DotTuyenTrangThai::DANG_TUYEN,
            'MaCLB' => $this->club->MaCLB,
        ]);

        $position = ViTriTuyen::create([
            'MaDotTuyen' => $campaign->MaDotTuyen,
            'TenViTri' => 'Thành viên Ban Chuyên môn',
            'Mota' => 'Nghiên cứu và tổ chức workshop',
            'SoLuong' => 10,
        ]);

        // Sinh viên nộp đơn kèm CV PDF
        $resume = UploadedFile::fake()->create('cv-student.pdf', 120, 'application/pdf');
        $this->actingAs($this->student, 'web')
            ->post(route('dot-tuyen.apply', $campaign->MaDotTuyen), [
                'MaViTri' => $position->MaViTri,
                'NoiDung' => 'Em yêu thích lập trình và muốn đóng góp cho CLB.',
                'resume' => $resume,
            ])
            ->assertRedirect(route('dot-tuyen.show', $campaign->MaDotTuyen))
            ->assertSessionHas('success');

        $application = DonUngTuyen::query()
            ->where('MaNguoiUngTuyen', $this->student->MaNguoiDung)
            ->where('MaViTri', $position->MaViTri)
            ->firstOrFail();

        $this->assertSame(DonUngTrangThai::CHO_XY_LY, $application->TrangThai);
        Notification::assertSentTo($this->manager, RecruitmentApplicationReceived::class);

        // Nộp đơn trùng cho cùng vị trí -> bị chặn
        $this->post(route('dot-tuyen.apply', $campaign->MaDotTuyen), [
            'MaViTri' => $position->MaViTri,
            'NoiDung' => 'Nộp lại lần 2',
        ])->assertSessionHasErrors('MaViTri');

        // Quản lý CLB duyệt đơn -> cập nhật DA_DUYET và đồng bộ sang thanh_vien_c_l_b_s (CHO_DUYET)
        $this->actingAs($this->manager, 'web')
            ->patch(route('caulacbo.recruitments.review', [$this->club->MaCLB, $application->MaDon]), [
                'TrangThai' => DonUngTrangThai::DA_DUYET->value,
                'GhiChu' => 'Hồ sơ rất tốt, hẹn phỏng vấn.',
            ])
            ->assertRedirect(route('caulacbo.recruitments.application', [$this->club->MaCLB, $application->MaDon]))
            ->assertSessionHas('success');

        $application->refresh();
        $this->assertSame(DonUngTrangThai::DA_DUYET, $application->TrangThai);
        $this->assertSame($this->manager->MaNguoiDung, $application->MaNguoiXetDuyet);

        // Mở trang danh sách thành viên để đồng bộ & xác nhận chính thức
        $this->get(route('caulacbo.members', $this->club->MaCLB))->assertOk();
        $this->assertDatabaseHas('thanh_vien_c_l_b_s', [
            'MaCLB' => $this->club->MaCLB,
            'MaNguoiDung' => $this->student->MaNguoiDung,
            'TrangThai' => ThanhVienTrangThai::CHO_PHE_DUYET->value,
        ]);
    }
}
