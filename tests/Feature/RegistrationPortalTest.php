<?php

namespace Tests\Feature;

use App\Enums\CauLacBoTrangThai;
use App\Enums\DotTuyenTrangThai;
use App\Enums\NguoiDungTrangThai;
use App\Enums\NguoiDungVaiTro;
use App\Enums\SuKienLoai;
use App\Enums\ThanhVienTrangThai;
use App\Enums\TrangThaiDangKy;
use App\Models\CauLacBo;
use App\Models\DangKy;
use App\Models\DotTuyenThanhVien;
use App\Models\NguoiDung;
use App\Models\SuKien;
use App\Models\ThanhVienCLB;
use App\Models\ViTriTuyen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_portal_displays_open_public_events_and_open_club_recruitments(): void
    {
        $club = $this->createClub('CLB Lập trình CodeStorm');

        $openPublicEvent = $this->createEvent($club, [
            'TenSuKien' => 'Workshop Git & Clean Code',
            'LoaiSuKien' => SuKienLoai::CONG_KHAI->value,
            'ThoiGianMoDangKy' => now()->subDay(),
            'ThoiGianDongDangKy' => now()->addDays(2),
        ]);

        $closedEvent = $this->createEvent($club, [
            'TenSuKien' => 'Sự kiện đã đóng đăng ký',
            'LoaiSuKien' => SuKienLoai::CONG_KHAI->value,
            'ThoiGianMoDangKy' => now()->subDays(5),
            'ThoiGianDongDangKy' => now()->subDay(),
        ]);

        $internalEvent = $this->createEvent($club, [
            'TenSuKien' => 'Sinh hoạt nội bộ bí mật',
            'LoaiSuKien' => SuKienLoai::NOI_BO->value,
            'ThoiGianMoDangKy' => now()->subDay(),
            'ThoiGianDongDangKy' => now()->addDays(2),
        ]);

        $openRecruitment = $this->createRecruitment($club, 'Tuyển CTV Học kỳ 1', false);
        $draftRecruitment = $this->createRecruitment($club, 'Đợt tuyển bản nháp', true);

        $response = $this->get(route('portal.index'));

        $response->assertOk();
        $response->assertSee($openPublicEvent->TenSuKien);
        $response->assertSee($club->TenCLB);
        $response->assertDontSee($closedEvent->TenSuKien);
        $response->assertDontSee($internalEvent->TenSuKien);
        $response->assertDontSee($draftRecruitment->TenDotTuyen);
    }

    public function test_student_can_register_for_open_public_event_and_save_registration(): void
    {
        $student = $this->createUser();
        $club = $this->createClub('CLB Trí tuệ nhân tạo');
        $event = $this->createEvent($club, [
            'TenSuKien' => 'Hội thảo Generative AI',
            'LoaiSuKien' => SuKienLoai::CONG_KHAI->value,
            'SoLuongToiDa' => 50,
        ]);

        $response = $this->actingAs($student)
            ->post(route('portal.events.register', $event->MaSuKien), [
                'event_id' => $event->MaSuKien,
                'SDT' => '0987654321',
                'Khoa' => 'Hệ thống Thông tin',
                'Nganh' => 'Thương mại điện tử',
                'KhoaHoc' => 'K2023',
                'DongYNoiQuy' => '1',
            ]);

        $response->assertRedirect(route('portal.index'));
        $response->assertSessionHas('success');

        $registration = DangKy::query()
            ->where('MaNguoiDung', $student->MaNguoiDung)
            ->where('MaSuKien', $event->MaSuKien)
            ->first();

        $this->assertNotNull($registration);
        $this->assertSame(TrangThaiDangKy::DA_XAC_NHAN, $registration->TrangThai);
        $this->assertNull($registration->ThoiGianCheckIn);
        $this->assertNotEmpty($registration->MaQRToken);

        $student->refresh();
        $this->assertSame('0987654321', $student->SDT);
        $this->assertSame('Hệ thống Thông tin', $student->Khoa);
        $this->assertSame('Thương mại điện tử', $student->Nganh);
        $this->assertSame('K2023', $student->KhoaHoc);
    }

    public function test_event_registration_validates_required_form_fields(): void
    {
        $student = $this->createUser();
        $club = $this->createClub('CLB Kỹ năng');
        $event = $this->createEvent($club, [
            'LoaiSuKien' => SuKienLoai::CONG_KHAI->value,
        ]);

        $response = $this->actingAs($student)
            ->from(route('portal.index'))
            ->post(route('portal.events.register', $event->MaSuKien), [
                'event_id' => $event->MaSuKien,
                'SDT' => '',
                'Khoa' => '',
            ]);

        $response->assertRedirect(route('portal.index'));
        $response->assertSessionHasErrors(['SDT', 'Khoa', 'DongYNoiQuy'], null, 'eventRegister');
        $this->assertDatabaseCount('dang_kies', 0);
    }

    public function test_server_blocks_duplicate_full_closed_and_unauthorized_internal_event_registrations(): void
    {
        $student = $this->createUser(['TenTaiKhoan' => 'sv01', 'MSSV' => '23520001', 'Email' => 'sv01@uit.edu.vn']);
        $otherStudent = $this->createUser(['TenTaiKhoan' => 'sv02', 'MSSV' => '23520002', 'Email' => 'sv02@uit.edu.vn']);
        $club = $this->createClub('CLB Bảo mật');

        $payload = [
            'SDT' => '0911223344',
            'Khoa' => 'Khoa học Máy tính',
            'DongYNoiQuy' => '1',
        ];

        // 1. Sự kiện đã đầy (1/1)
        $fullEvent = $this->createEvent($club, [
            'LoaiSuKien' => SuKienLoai::CONG_KHAI->value,
            'SoLuongToiDa' => 1,
        ]);
        DangKy::query()->create([
            'MaNguoiDung' => $otherStudent->MaNguoiDung,
            'MaSuKien' => $fullEvent->MaSuKien,
            'TrangThai' => TrangThaiDangKy::DA_XAC_NHAN,
            'NgayDangKy' => now(),
            'ThoiGianCheckIn' => null,
        ]);

        $this->actingAs($student)
            ->post(route('portal.events.register', $fullEvent->MaSuKien), $payload)
            ->assertSessionHasErrors(['event_id'], null, 'eventRegister');

        // 2. Sự kiện nội bộ nhưng sinh viên không phải thành viên CLB
        $internalEvent = $this->createEvent($club, [
            'LoaiSuKien' => SuKienLoai::NOI_BO->value,
            'SoLuongToiDa' => 30,
        ]);

        $this->actingAs($student)
            ->post(route('portal.events.register', $internalEvent->MaSuKien), $payload)
            ->assertSessionHasErrors(['event_id'], null, 'eventRegister');

        // 3. Sự kiện đã đóng đăng ký
        $closedEvent = $this->createEvent($club, [
            'LoaiSuKien' => SuKienLoai::CONG_KHAI->value,
            'ThoiGianMoDangKy' => now()->subDays(5),
            'ThoiGianDongDangKy' => now()->subHour(),
        ]);

        $this->actingAs($student)
            ->post(route('portal.events.register', $closedEvent->MaSuKien), $payload)
            ->assertSessionHasErrors(['event_id'], null, 'eventRegister');

        // 4. Trùng đăng ký
        $openEvent = $this->createEvent($club, [
            'LoaiSuKien' => SuKienLoai::CONG_KHAI->value,
            'SoLuongToiDa' => 10,
        ]);
        $this->actingAs($student)
            ->post(route('portal.events.register', $openEvent->MaSuKien), $payload)
            ->assertRedirect(route('portal.index'));

        $this->actingAs($student)
            ->post(route('portal.events.register', $openEvent->MaSuKien), $payload)
            ->assertSessionHasErrors(['event_id'], null, 'eventRegister');
    }

    public function test_active_club_member_can_register_for_internal_event_and_cancel_before_checkin(): void
    {
        $student = $this->createUser();
        $club = $this->createClub('CLB Thiết kế');

        ThanhVienCLB::query()->create([
            'MaCLB' => $club->MaCLB,
            'MaNguoiDung' => $student->MaNguoiDung,
            'ChucVu' => 'THÀNH VIÊN',
            'TrangThai' => ThanhVienTrangThai::DANG_HOAT_DONG,
            'NgayThamGia' => now()->subMonth(),
        ]);

        $internalEvent = $this->createEvent($club, [
            'TenSuKien' => 'Training Nội bộ Figma',
            'LoaiSuKien' => SuKienLoai::NOI_BO->value,
            'SoLuongToiDa' => 25,
        ]);

        $this->actingAs($student)
            ->get(route('portal.index'))
            ->assertOk()
            ->assertSee($internalEvent->TenSuKien);

        $this->actingAs($student)
            ->post(route('portal.events.register', $internalEvent->MaSuKien), [
                'SDT' => '0909123456',
                'Khoa' => 'Hệ thống Thông tin',
                'DongYNoiQuy' => '1',
            ])
            ->assertRedirect(route('portal.index'));

        $this->actingAs($student)
            ->delete(route('portal.events.cancel', $internalEvent->MaSuKien))
            ->assertRedirect(route('portal.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('dang_kies', [
            'MaNguoiDung' => $student->MaNguoiDung,
            'MaSuKien' => $internalEvent->MaSuKien,
            'TrangThai' => TrangThaiDangKy::HUY_DANG_KY->value,
        ]);
    }

    public function test_student_can_apply_to_club_recruitment_from_portal_and_return_to_portal(): void
    {
        $student = $this->createUser();
        $club = $this->createClub('CLB Tiếng Anh DebateUni');
        $recruitment = $this->createRecruitment($club, 'Tuyển CTV Gen 8', false);
        $position = ViTriTuyen::query()->create([
            'TenViTri' => 'Cộng tác viên Ban Học thuật',
            'Mota' => 'Hỗ trợ xây dựng chủ đề sinh hoạt tiếng Anh.',
            'SoLuong' => 10,
            'MaDotTuyen' => $recruitment->MaDotTuyen,
        ]);

        $response = $this->actingAs($student)
            ->post(route('dot-tuyen.apply', $recruitment->MaDotTuyen), [
                'redirect_to' => 'portal',
                'campaign_id' => $recruitment->MaDotTuyen,
                'MaViTri' => $position->MaViTri,
                'NoiDung' => 'Em muốn tham gia CLB để rèn luyện kỹ năng thuyết trình tiếng Anh.',
            ]);

        $response->assertRedirect(route('portal.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('don_ung_tuyens', [
            'MaViTri' => $position->MaViTri,
            'MaNguoiUngTuyen' => $student->MaNguoiDung,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createUser(array $overrides = []): NguoiDung
    {
        return NguoiDung::query()->create(array_merge([
            'TenTaiKhoan' => 'sinhvien_test',
            'MatKhauHash' => Hash::make('Password123!'),
            'MSSV' => '23521234',
            'HoTen' => 'Nguyễn Minh Anh',
            'SDT' => '0901234567',
            'Email' => 'minhanh@uit.edu.vn',
            'NgaySinh' => '2005-05-15',
            'Khoa' => 'Hệ thống Thông tin',
            'Nganh' => 'Hệ thống Thông tin',
            'KhoaHoc' => 'K2023',
            'VaiTro' => NguoiDungVaiTro::USER,
            'TrangThai' => NguoiDungTrangThai::HOAT_DONG,
        ], $overrides));
    }

    private function createClub(string $name): CauLacBo
    {
        return CauLacBo::query()->create([
            'TenCLB' => $name,
            'MoTa' => 'Mô tả '.$name,
            'TrangThai' => CauLacBoTrangThai::DANG_HOAT_DONG,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createEvent(CauLacBo $club, array $overrides = []): SuKien
    {
        return SuKien::query()->create(array_merge([
            'TenSuKien' => 'Sự kiện mẫu UniClub',
            'MoTa' => 'Mô tả sự kiện mẫu',
            'DiaDiem' => 'Hội trường E - UIT',
            'SoLuongToiDa' => 40,
            'ThoiGianMoDangKy' => now()->subDay(),
            'ThoiGianDongDangKy' => now()->addDays(3),
            'ThoiGianBatDau' => now()->addDays(4),
            'ThoiGianKetThuc' => now()->addDays(4)->addHours(2),
            'LoaiSuKien' => SuKienLoai::CONG_KHAI->value,
            'MaCLB' => $club->MaCLB,
        ], $overrides));
    }

    private function createRecruitment(CauLacBo $club, string $title, bool $isDraft): DotTuyenThanhVien
    {
        return DotTuyenThanhVien::query()->create([
            'TenDotTuyen' => $title,
            'MoTa' => 'Mô tả '.$title,
            'NgayBatDau' => now()->subDay(),
            'NgayKetThuc' => now()->addDays(5),
            'TrangThai' => DotTuyenTrangThai::DANG_TUYEN,
            'LaBanNhap' => $isDraft,
            'MaCLB' => $club->MaCLB,
        ]);
    }
}
