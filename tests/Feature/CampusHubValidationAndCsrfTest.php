<?php

namespace Tests\Feature;

use App\Enums\CauLacBoTrangThai;
use App\Enums\DotTuyenTrangThai;
use App\Enums\NguoiDungTrangThai;
use App\Enums\NguoiDungVaiTro;
use App\Enums\SuKienLoai;
use App\Enums\ThanhVienTrangThai;
use App\Models\CauLacBo;
use App\Models\DotTuyenThanhVien;
use App\Models\NguoiDung;
use App\Models\SuKien;
use App\Models\ThanhVienCLB;
use App\Models\ViTriTuyen;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CampusHubValidationAndCsrfTest extends TestCase
{
    use RefreshDatabase;

    private NguoiDung $manager;

    private NguoiDung $student;

    private CauLacBo $club;

    private SuKien $openEvent;

    private DotTuyenThanhVien $campaign;

    private ViTriTuyen $position;

    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = NguoiDung::create([
            'TenTaiKhoan' => 'manager.val',
            'MatKhauHash' => Hash::make('Password@123'),
            'MSSV' => '22120001',
            'HoTen' => 'Nguyễn Quản Lý',
            'Email' => 'manager.val@campushub.test',
            'NgaySinh' => '2003-08-20',
            'SDT' => '0901112222',
            'Khoa' => 'CNTT',
            'VaiTro' => NguoiDungVaiTro::USER,
            'TrangThai' => NguoiDungTrangThai::HOAT_DONG,
        ]);

        $this->student = NguoiDung::create([
            'TenTaiKhoan' => 'student.val',
            'MatKhauHash' => Hash::make('Password@123'),
            'MSSV' => '22120002',
            'HoTen' => 'Trần Sinh Viên',
            'Email' => 'student.val@campushub.test',
            'NgaySinh' => '2004-09-10',
            'SDT' => '0903334444',
            'Khoa' => 'CNTT',
            'VaiTro' => NguoiDungVaiTro::USER,
            'TrangThai' => NguoiDungTrangThai::HOAT_DONG,
        ]);

        $this->club = CauLacBo::create([
            'TenCLB' => 'CLB Kiểm thử Phần mềm',
            'TrangThai' => CauLacBoTrangThai::DANG_HOAT_DONG,
            'MaDanhMucCLB' => 1,
        ]);

        ThanhVienCLB::create([
            'MaCLB' => $this->club->MaCLB,
            'MaNguoiDung' => $this->manager->MaNguoiDung,
            'ChucVu' => 'CHU_NHIEM',
            'NgayThamGia' => now()->subMonth(),
            'TrangThai' => ThanhVienTrangThai::DANG_HOAT_DONG,
        ]);

        $this->openEvent = SuKien::create([
            'TenSuKien' => 'Seminar Kiểm thử Tự động',
            'DiaDiem' => 'Phòng C302',
            'SoLuongToiDa' => 50,
            'ThoiGianMoDangKy' => now()->subHour(),
            'ThoiGianDongDangKy' => now()->addDays(2),
            'ThoiGianBatDau' => now()->addDays(3),
            'ThoiGianKetThuc' => now()->addDays(3)->addHours(2),
            'LoaiSuKien' => SuKienLoai::CONG_KHAI,
            'MaCLB' => $this->club->MaCLB,
            'QRCheckInSecret' => 'valid-qr-token-val',
            'TrangThaiCheckIn' => true,
        ]);

        $this->campaign = DotTuyenThanhVien::create([
            'TenDotTuyen' => 'Tuyển CTV Mùa Thu',
            'DiaDiemPhongVan' => 'Phòng B101',
            'NgayBatDau' => now()->subDay(),
            'NgayKetThuc' => now()->addDays(5),
            'NgayPhongVan' => now()->addDays(7),
            'NgayCongBoKetQua' => now()->addDays(10),
            'LaBanNhap' => false,
            'TrangThai' => DotTuyenTrangThai::DANG_TUYEN,
            'MaCLB' => $this->club->MaCLB,
        ]);

        $this->position = ViTriTuyen::create([
            'MaDotTuyen' => $this->campaign->MaDotTuyen,
            'TenViTri' => 'QA Tester',
            'Mota' => 'Kiểm thử phần mềm',
            'SoLuong' => 3,
        ]);
    }

    public function test_web_mutation_routes_have_csrf_protection_middleware_attached(): void
    {
        $protectedRouteNames = [
            'portal.events.register',
            'portal.events.cancel',
            'caulacbo.store',
            'sukien.store',
            'sukien.qr.confirm',
            'dot-tuyen.apply',
        ];

        // Khởi chạy 1 request nhẹ để Kernel nạp đầy đủ nhóm middleware web của Laravel 11
        $this->get(route('home'))->assertOk();

        $webMiddlewareGroup = app(Kernel::class)->getMiddlewareGroups()['web'] ?? [];
        $hasCsrfMiddleware = collect($webMiddlewareGroup)->contains(
            fn (string $middleware): bool => in_array($middleware, [PreventRequestForgery::class, ValidateCsrfToken::class], true)
                || is_subclass_of($middleware, PreventRequestForgery::class)
                || is_subclass_of($middleware, ValidateCsrfToken::class)
        );
        $this->assertTrue(
            $hasCsrfMiddleware,
            'Nhóm middleware web phải chứa middleware chống CSRF (PreventRequestForgery / ValidateCsrfToken).'
        );

        foreach ($protectedRouteNames as $routeName) {
            $route = Route::getRoutes()->getByName($routeName);
            $this->assertNotNull($route, "Route {$routeName} phải tồn tại.");
            $this->assertContains('web', $route->gatherMiddleware(), "Route {$routeName} phải nằm trong nhóm middleware web (bảo vệ CSRF).");
        }
    }

    public function test_event_registration_rejects_missing_and_malformed_fields(): void
    {
        $this->actingAs($this->student, 'web');

        $this->post(route('portal.events.register', $this->openEvent->MaSuKien), [
            'SDT' => 'abc-invalid',
            'Khoa' => '',
            'DongYNoiQuy' => '0',
        ])
            ->assertRedirect()
            ->assertSessionHasErrors(['SDT', 'Khoa', 'DongYNoiQuy'], null, 'eventRegister');
    }

    public function test_event_creation_validates_required_fields_capacity_and_time_order(): void
    {
        $this->actingAs($this->manager, 'web');

        $this->post(route('sukien.store'), [
            'TenSuKien' => '',
            'SoLuongToiDa' => 0,
            'ThoiGianMoDangKy' => now()->addDays(5)->format('Y-m-d H:i:s'),
            'ThoiGianDongDangKy' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'ThoiGianBatDau' => now()->addDays(1)->format('Y-m-d H:i:s'),
            'ThoiGianKetThuc' => now()->format('Y-m-d H:i:s'),
            'MaCLB' => $this->club->MaCLB,
        ])
            ->assertRedirect()
            ->assertSessionHasErrors([
                'TenSuKien',
                'SoLuongToiDa',
                'ThoiGianDongDangKy',
                'ThoiGianBatDau',
                'ThoiGianKetThuc',
            ]);
    }

    public function test_recruitment_application_validates_position_motivation_length_and_resume_mime(): void
    {
        $this->actingAs($this->student, 'web');

        $invalidFile = UploadedFile::fake()->create('malware.txt', 10, 'text/plain');

        $this->post(route('dot-tuyen.apply', $this->campaign->MaDotTuyen), [
            'MaViTri' => '',
            'NoiDung' => str_repeat('A', 501),
            'resume' => $invalidFile,
        ])
            ->assertRedirect()
            ->assertSessionHasErrors(['MaViTri', 'NoiDung', 'resume']);
    }

    public function test_qr_checkin_confirmation_validates_required_identity_fields(): void
    {
        $this->actingAs($this->student, 'web');

        $this->postJson(route('sukien.qr.confirm', [$this->openEvent->MaSuKien, 'valid-qr-token-val']), [
            'HoTen' => '',
            'MSSV' => '',
            'Email' => 'khong-phai-email',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['HoTen', 'MSSV', 'Email']);
    }

    public function test_auth_registration_api_validates_required_duplicate_and_password_rules(): void
    {
        $this->postJson('/api/auth/register', [
            'TenTaiKhoan' => 'student.val',
            'HoTen' => '',
            'Email' => 'student.val@campushub.test',
            'MSSV' => '22120002',
            'password' => '123',
            'password_confirmation' => '456',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['TenTaiKhoan', 'HoTen', 'Email', 'MSSV', 'password']);
    }

    public function test_club_creation_validates_name_email_and_status_enum(): void
    {
        $this->actingAs($this->manager, 'web');

        $this->post(route('caulacbo.store'), [
            'TenCLB' => '',
            'Email' => 'invalid-email',
            'TrangThai' => 'TRANG_THAI_KHONG_HOP_LE',
        ])
            ->assertRedirect()
            ->assertSessionHasErrors(['TenCLB', 'Email', 'TrangThai']);
    }
}
