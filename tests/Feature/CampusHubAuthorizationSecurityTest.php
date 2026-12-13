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
use App\Models\CauLacBo;
use App\Models\DangKy;
use App\Models\DonUngTuyen;
use App\Models\DotTuyenThanhVien;
use App\Models\NguoiDung;
use App\Models\SuKien;
use App\Models\ThanhVienCLB;
use App\Models\ViTriTuyen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CampusHubAuthorizationSecurityTest extends TestCase
{
    use RefreshDatabase;

    private NguoiDung $admin;

    private NguoiDung $clubManager;

    private NguoiDung $otherClubManager;

    private NguoiDung $student;

    private CauLacBo $club;

    private CauLacBo $otherClub;

    private SuKien $clubEvent;

    private SuKien $generalEvent;

    private DotTuyenThanhVien $campaign;

    private DonUngTuyen $application;

    private ThanhVienCLB $memberRecord;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->createUser('admin.sec', 'admin.sec@campushub.test', '00000001', NguoiDungVaiTro::ADMIN);
        $this->clubManager = $this->createUser('manager.sec', 'manager.sec@campushub.test', '22110001', NguoiDungVaiTro::USER);
        $this->otherClubManager = $this->createUser('manager2.sec', 'manager2.sec@campushub.test', '22110002', NguoiDungVaiTro::USER);
        $this->student = $this->createUser('student.sec', 'student.sec@campushub.test', '22110003', NguoiDungVaiTro::USER);

        $this->club = CauLacBo::create([
            'TenCLB' => 'CLB An toàn Thông tin',
            'MoTa' => 'CLB thử nghiệm phân quyền',
            'TrangThai' => CauLacBoTrangThai::DANG_HOAT_DONG,
            'MaDanhMucCLB' => 1,
        ]);

        $this->otherClub = CauLacBo::create([
            'TenCLB' => 'CLB Truyền thông',
            'MoTa' => 'CLB khác để kiểm thử chéo',
            'TrangThai' => CauLacBoTrangThai::DANG_HOAT_DONG,
            'MaDanhMucCLB' => 2,
        ]);

        ThanhVienCLB::create([
            'MaCLB' => $this->club->MaCLB,
            'MaNguoiDung' => $this->clubManager->MaNguoiDung,
            'ChucVu' => 'CHU_NHIEM',
            'NgayThamGia' => now()->subMonths(3),
            'TrangThai' => ThanhVienTrangThai::DANG_HOAT_DONG,
        ]);

        ThanhVienCLB::create([
            'MaCLB' => $this->otherClub->MaCLB,
            'MaNguoiDung' => $this->otherClubManager->MaNguoiDung,
            'ChucVu' => 'CHU_NHIEM',
            'NgayThamGia' => now()->subMonths(3),
            'TrangThai' => ThanhVienTrangThai::DANG_HOAT_DONG,
        ]);

        $this->memberRecord = ThanhVienCLB::create([
            'MaCLB' => $this->club->MaCLB,
            'MaNguoiDung' => $this->student->MaNguoiDung,
            'ChucVu' => 'THANH_VIEN',
            'NgayThamGia' => now()->subDays(10),
            'TrangThai' => ThanhVienTrangThai::DANG_HOAT_DONG,
        ]);

        $this->clubEvent = SuKien::create([
            'TenSuKien' => 'Workshop Bảo mật Web',
            'MoTa' => 'Sự kiện thuộc CLB',
            'DiaDiem' => 'Hội trường A',
            'SoLuongToiDa' => 100,
            'ThoiGianMoDangKy' => now()->subDay(),
            'ThoiGianDongDangKy' => now()->addDays(2),
            'ThoiGianBatDau' => now()->addDays(3),
            'ThoiGianKetThuc' => now()->addDays(3)->addHours(3),
            'LoaiSuKien' => SuKienLoai::CONG_KHAI,
            'MaCLB' => $this->club->MaCLB,
            'QRCheckInSecret' => 'test-secret-token-club-event',
            'TrangThaiCheckIn' => true,
        ]);

        $this->generalEvent = SuKien::create([
            'TenSuKien' => 'Ngày hội Sinh viên Toàn trường',
            'MoTa' => 'Sự kiện chung không thuộc CLB cụ thể',
            'DiaDiem' => 'Sân trung tâm',
            'SoLuongToiDa' => 500,
            'ThoiGianMoDangKy' => now()->subDay(),
            'ThoiGianDongDangKy' => now()->addDays(2),
            'ThoiGianBatDau' => now()->addDays(3),
            'ThoiGianKetThuc' => now()->addDays(3)->addHours(4),
            'LoaiSuKien' => SuKienLoai::CONG_KHAI,
            'MaCLB' => null,
            'QRCheckInSecret' => 'test-secret-token-general-event',
            'TrangThaiCheckIn' => true,
        ]);

        $this->campaign = DotTuyenThanhVien::create([
            'TenDotTuyen' => 'Đợt tuyển Học kỳ 1',
            'MoTa' => 'Tuyển thành viên mới',
            'DiaDiemPhongVan' => 'Phòng B201',
            'NgayBatDau' => now()->subDay(),
            'NgayKetThuc' => now()->addDays(7),
            'NgayPhongVan' => now()->addDays(9),
            'NgayCongBoKetQua' => now()->addDays(12),
            'LaBanNhap' => false,
            'TrangThai' => DotTuyenTrangThai::DANG_TUYEN,
            'MaCLB' => $this->club->MaCLB,
        ]);

        $position = ViTriTuyen::create([
            'MaDotTuyen' => $this->campaign->MaDotTuyen,
            'TenViTri' => 'Cộng tác viên Kỹ thuật',
            'Mota' => 'Hỗ trợ kỹ thuật',
            'SoLuong' => 5,
        ]);

        $this->application = DonUngTuyen::create([
            'MaViTri' => $position->MaViTri,
            'MaNguoiUngTuyen' => $this->student->MaNguoiDung,
            'NoiDung' => 'Em muốn tham gia CLB',
            'TrangThai' => DonUngTrangThai::CHO_XY_LY,
            'NgayNopDon' => now(),
            'NgayCapNhat' => now(),
        ]);
    }

    private function createUser(string $username, string $email, string $mssv, NguoiDungVaiTro $role): NguoiDung
    {
        return NguoiDung::create([
            'TenTaiKhoan' => $username,
            'MatKhauHash' => Hash::make('Password@123'),
            'MSSV' => $mssv,
            'HoTen' => 'User '.$username,
            'Email' => $email,
            'NgaySinh' => '2004-05-15',
            'SDT' => '0901234567',
            'Khoa' => 'Công nghệ Thông tin',
            'VaiTro' => $role,
            'TrangThai' => NguoiDungTrangThai::HOAT_DONG,
        ]);
    }

    public function test_guests_are_redirected_to_login_on_protected_web_routes(): void
    {
        $this->get(route('settings'))->assertRedirect(route('login'));
        $this->get(route('caulacbo.index'))->assertRedirect(route('login'));
        $this->get(route('caulacbo.members', $this->club->MaCLB))->assertRedirect(route('login'));
        $this->get(route('caulacbo.recruitments.index', $this->club->MaCLB))->assertRedirect(route('login'));
        $this->get(route('sukien.index'))->assertRedirect(route('login'));
        $this->get(route('sukien.attendance', $this->clubEvent->MaSuKien))->assertRedirect(route('login'));
        $this->get(route('qr.scanner'))->assertRedirect(route('login'));
        $this->post(route('portal.events.register', $this->clubEvent->MaSuKien), [])->assertRedirect(route('login'));
        $this->post(route('dot-tuyen.apply', $this->campaign->MaDotTuyen), [])->assertRedirect(route('login'));

        // BUG-05: Chặn truy cập leo thang thư mục (Path Traversal) trên route /storage/{path}
        $this->get('/storage/..%2F..%2F.env')->assertNotFound();
        $this->get('/storage/../../composer.json')->assertNotFound();
    }

    public function test_student_is_forbidden_from_club_manager_routes(): void
    {
        $this->actingAs($this->student, 'web');

        // Quản lý CLB & thành viên
        $this->get(route('caulacbo.members', $this->club->MaCLB))->assertForbidden();
        $this->put(route('caulacbo.update', $this->club->MaCLB), ['TenCLB' => 'Hacked Club'])->assertForbidden();
        $this->delete(route('caulacbo.destroy', $this->club->MaCLB))->assertForbidden();
        $this->patch(route('caulacbo.members.update', [$this->club->MaCLB, $this->memberRecord->MaThanhVien]), [
            'ChucVu' => 'CHU_NHIEM',
        ])->assertForbidden();
        $this->delete(route('caulacbo.members.destroy', [$this->club->MaCLB, $this->memberRecord->MaThanhVien]))->assertForbidden();

        // Quản lý đợt tuyển & duyệt đơn
        $this->get(route('caulacbo.recruitments.index', $this->club->MaCLB))->assertForbidden();
        $this->get(route('caulacbo.recruitments.create', $this->club->MaCLB))->assertForbidden();
        $this->get(route('caulacbo.recruitments.applications', [$this->club->MaCLB, $this->campaign->MaDotTuyen]))->assertForbidden();
        $this->patch(route('caulacbo.recruitments.review', [$this->club->MaCLB, $this->application->MaDon]), [
            'TrangThai' => DonUngTrangThai::DA_DUYET->value,
        ])->assertForbidden();

        // Quản lý sự kiện CLB & điểm danh QR
        $this->get(route('sukien.index', ['ma_clb' => $this->club->MaCLB]))->assertForbidden();
        $this->get(route('sukien.create', ['ma_clb' => $this->club->MaCLB]))->assertForbidden();
        $this->get(route('sukien.edit', $this->clubEvent->MaSuKien))->assertForbidden();
        $this->delete(route('sukien.destroy', $this->clubEvent->MaSuKien))->assertForbidden();
        $this->get(route('sukien.attendance', $this->clubEvent->MaSuKien))->assertForbidden();
        $this->getJson(route('sukien.attendance.data', $this->clubEvent->MaSuKien))->assertForbidden();
        $this->post(route('sukien.attendance.toggle', $this->clubEvent->MaSuKien))->assertForbidden();
        $this->post(route('sukien.attendance.regenerate', $this->clubEvent->MaSuKien))->assertForbidden();

        $reg = DangKy::create([
            'MaNguoiDung' => $this->student->MaNguoiDung,
            'MaSuKien' => $this->clubEvent->MaSuKien,
            'TrangThai' => TrangThaiDangKy::DA_XAC_NHAN,
        ]);
        $this->post(route('sukien.attendance.manual', [$this->clubEvent->MaSuKien, $reg->MaDangKy]))->assertForbidden();
    }

    public function test_club_manager_cannot_manage_another_clubs_resources(): void
    {
        $this->actingAs($this->otherClubManager, 'web');

        $this->get(route('caulacbo.members', $this->club->MaCLB))->assertForbidden();
        $this->put(route('caulacbo.update', $this->club->MaCLB), ['TenCLB' => 'Hijacked'])->assertForbidden();
        $this->get(route('caulacbo.recruitments.index', $this->club->MaCLB))->assertForbidden();
        $this->get(route('sukien.attendance', $this->clubEvent->MaSuKien))->assertForbidden();
        $this->delete(route('sukien.destroy', $this->clubEvent->MaSuKien))->assertForbidden();
    }

    public function test_admin_can_access_any_club_management_and_attendance_pages(): void
    {
        $this->actingAs($this->admin, 'web');

        $this->get(route('caulacbo.members', $this->club->MaCLB))->assertOk();
        $this->get(route('caulacbo.recruitments.index', $this->club->MaCLB))->assertOk();
        $this->get(route('sukien.index', ['ma_clb' => $this->club->MaCLB]))->assertOk();
        $this->get(route('sukien.attendance', $this->clubEvent->MaSuKien))->assertOk();
    }

    /**
     * BUG-03: SuKienController::bulk() không kiểm tra quyền quản lý CLB hoặc Admin.
     * Sinh viên thường có thể gọi POST /sukien/bulk để xóa hàng loạt sự kiện của bất kỳ CLB nào.
     */
    public function test_student_cannot_bulk_delete_club_events(): void
    {
        $this->actingAs($this->student, 'web');

        $response = $this->post(route('sukien.bulk'), [
            'event_ids' => [$this->clubEvent->MaSuKien],
            'action' => 'delete',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseHas('su_kiens', ['MaSuKien' => $this->clubEvent->MaSuKien]);
    }

    /**
     * BUG-04: SuKienController chỉ kiểm tra canManageClub khi MaCLB !== null.
     * Sinh viên thường có thể xóa hoặc chỉnh sửa sự kiện chung (MaCLB = null) và tạo sự kiện mới không gắn MaCLB.
     */
    public function test_student_cannot_delete_general_event_without_club(): void
    {
        $this->actingAs($this->student, 'web');

        $response = $this->delete(route('sukien.destroy', $this->generalEvent->MaSuKien));

        $response->assertForbidden();
        $this->assertDatabaseHas('su_kiens', ['MaSuKien' => $this->generalEvent->MaSuKien]);
    }

    /**
     * BUG-01: routes/api.php mở công khai toàn bộ apiResource('caulacbo') không có middleware auth hay phân quyền.
     * Khách chưa đăng nhập hoặc sinh viên thường có thể tạo/xóa CLB qua REST API.
     */
    public function test_unauthenticated_guest_cannot_delete_club_via_api(): void
    {
        $response = $this->deleteJson('/api/caulacbo/'.$this->club->MaCLB);

        $this->assertContains($response->getStatusCode(), [401, 403], 'API xóa CLB phải chặn khách chưa đăng nhập (401/403).');
        $this->assertDatabaseHas('cau_lac_bos', ['MaCLB' => $this->club->MaCLB]);
    }

    /**
     * BUG-02: routes/api.php mở công khai toàn bộ apiResource('sukien') không có middleware auth hay phân quyền.
     * Khách chưa đăng nhập hoặc sinh viên thường có thể tạo/xóa sự kiện qua REST API.
     */
    public function test_unauthenticated_guest_cannot_delete_event_via_api(): void
    {
        $response = $this->deleteJson('/api/sukien/'.$this->clubEvent->MaSuKien);

        $this->assertContains($response->getStatusCode(), [401, 403], 'API xóa sự kiện phải chặn khách chưa đăng nhập (401/403).');
        $this->assertDatabaseHas('su_kiens', ['MaSuKien' => $this->clubEvent->MaSuKien]);
    }
}
