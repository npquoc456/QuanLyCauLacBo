<?php

namespace Tests\Feature;

use App\Enums\AdminQuyen;
use App\Enums\CauLacBoTrangThai;
use App\Enums\DanhMucDungChungNhom;
use App\Enums\DotTuyenTrangThai;
use App\Enums\NguoiDungTrangThai;
use App\Enums\NguoiDungVaiTro;
use App\Enums\SuKienKiemDuyet;
use App\Enums\SuKienLoai;
use App\Enums\ThanhVienTrangThai;
use App\Enums\TrangThaiDangKy;
use App\Models\CauLacBo;
use App\Models\DangKy;
use App\Models\DanhMucCLB;
use App\Models\DanhMucDungChung;
use App\Models\DanhMucSuKien;
use App\Models\DotTuyenThanhVien;
use App\Models\NguoiDung;
use App\Models\SuKien;
use App\Models\ThanhVienCLB;
use Database\Seeders\AdminAndCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(array $overrides = []): NguoiDung
    {
        $suffix = uniqid();

        return NguoiDung::query()->create(array_merge([
            'TenTaiKhoan' => 'user_'.$suffix,
            'MatKhauHash' => Hash::make('StrongPass123'),
            'MSSV' => 'SV'.substr(str_replace('.', '', $suffix), -8),
            'HoTen' => 'Sinh viên '.$suffix,
            'SDT' => '0901234567',
            'Email' => $suffix.'@uit.edu.vn',
            'NgaySinh' => '2004-05-18',
            'Khoa' => 'Hệ thống Thông tin',
            'Nganh' => 'Hệ thống Thông tin',
            'KhoaHoc' => 'K2023',
            'VaiTro' => NguoiDungVaiTro::USER,
            'TrangThai' => NguoiDungTrangThai::HOAT_DONG,
        ], $overrides));
    }

    private function createAdmin(array $overrides = []): NguoiDung
    {
        return $this->createUser(array_merge([
            'HoTen' => 'Quản trị viên Test',
            'VaiTro' => NguoiDungVaiTro::ADMIN,
            'QuyenAdmin' => null,
        ], $overrides));
    }

    public function test_guests_and_students_cannot_access_admin_routes_and_students_keep_existing_permissions(): void
    {
        $student = $this->createUser(['HoTen' => 'Nguyễn Văn Sinh Viên']);
        $club = CauLacBo::query()->create([
            'TenCLB' => 'CLB Sinh Viên',
            'TrangThai' => CauLacBoTrangThai::DANG_HOAT_DONG,
        ]);
        ThanhVienCLB::query()->create([
            'MaCLB' => $club->MaCLB,
            'MaNguoiDung' => $student->MaNguoiDung,
            'ChucVu' => 'CHU_NHIEM',
            'NgayThamGia' => now(),
            'TrangThai' => ThanhVienTrangThai::DANG_HOAT_DONG,
        ]);

        // Guest redirected to login
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.accounts.index'))->assertRedirect(route('login'));
        $this->get(route('admin.clubs.index'))->assertRedirect(route('login'));
        $this->get(route('admin.events.index'))->assertRedirect(route('login'));
        $this->get(route('admin.categories.index'))->assertRedirect(route('login'));

        // Student receives 403 on all admin pages & does not see Admin nav link
        $this->actingAs($student)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('Quản trị hệ thống');

        $this->actingAs($student)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($student)->get(route('admin.accounts.index'))->assertForbidden();
        $this->actingAs($student)->get(route('admin.clubs.index'))->assertForbidden();
        $this->actingAs($student)->get(route('admin.events.index'))->assertForbidden();
        $this->actingAs($student)->get(route('admin.categories.index'))->assertForbidden();

        // Student retains all existing capabilities
        $this->actingAs($student)->get(route('caulacbo.index'))->assertOk()->assertSee('CLB Sinh Viên');
        $this->actingAs($student)->get(route('caulacbo.members', $club->MaCLB))->assertOk();
        $this->actingAs($student)->get(route('sukien.index', ['ma_clb' => $club->MaCLB]))->assertOk();
        $this->actingAs($student)->get(route('portal.index'))->assertOk();
        $this->actingAs($student)->get(route('qr.scanner'))->assertOk();
    }

    public function test_admin_dashboard_displays_accurate_statistics(): void
    {
        $admin = $this->createAdmin();
        $student1 = $this->createUser(['HoTen' => 'Sinh viên Một']);
        $student2 = $this->createUser(['HoTen' => 'Sinh viên Hai']);
        $lockedStudent = $this->createUser(['TrangThai' => NguoiDungTrangThai::KHONG_HOAT_DONG]);

        $club1 = CauLacBo::query()->create(['TenCLB' => 'CLB Đang Hoạt Động', 'TrangThai' => CauLacBoTrangThai::DANG_HOAT_DONG]);
        $club2 = CauLacBo::query()->create(['TenCLB' => 'CLB Chờ Duyệt', 'TrangThai' => CauLacBoTrangThai::CHO_DUYET]);

        $event1 = SuKien::query()->create([
            'TenSuKien' => 'Sự kiện Công Khai 1',
            'SoLuongToiDa' => 50,
            'ThoiGianMoDangKy' => now()->subDay(),
            'ThoiGianDongDangKy' => now()->addDay(),
            'ThoiGianBatDau' => now()->addDays(2),
            'ThoiGianKetThuc' => now()->addDays(2)->addHours(2),
            'LoaiSuKien' => SuKienLoai::CONG_KHAI,
            'MaCLB' => $club1->MaCLB,
        ]);
        $event2 = SuKien::query()->create([
            'TenSuKien' => 'Sự kiện Nội Bộ 2',
            'SoLuongToiDa' => 30,
            'ThoiGianMoDangKy' => now()->subDay(),
            'ThoiGianDongDangKy' => now()->addDay(),
            'ThoiGianBatDau' => now()->addDays(3),
            'ThoiGianKetThuc' => now()->addDays(3)->addHours(2),
            'LoaiSuKien' => SuKienLoai::NOI_BO,
            'MaCLB' => $club1->MaCLB,
            'TrangThaiKiemDuyet' => SuKienKiemDuyet::DA_AN,
        ]);

        // 2 valid registrations (1 checked-in, 1 confirmed) + 1 cancelled
        DangKy::query()->create([
            'MaNguoiDung' => $student1->MaNguoiDung,
            'MaSuKien' => $event1->MaSuKien,
            'TrangThai' => TrangThaiDangKy::DA_CHECK_IN,
            'ThoiGianCheckIn' => now(),
            'PhuongThucCheckIn' => 'QR_SELF',
        ]);
        DangKy::query()->create([
            'MaNguoiDung' => $student2->MaNguoiDung,
            'MaSuKien' => $event1->MaSuKien,
            'TrangThai' => TrangThaiDangKy::DA_XAC_NHAN,
        ]);
        DangKy::query()->create([
            'MaNguoiDung' => $lockedStudent->MaNguoiDung,
            'MaSuKien' => $event2->MaSuKien,
            'TrangThai' => TrangThaiDangKy::HUY_DANG_KY,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Thống kê &amp; Điều hành UIT Club', false)
            ->assertViewHas('stats', function (array $stats): bool {
                return $stats['students'] === 3
                    && $stats['admins'] === 1
                    && $stats['clubs'] === 2
                    && $stats['pending_clubs'] === 1
                    && $stats['events'] === 2
                    && $stats['registrations'] === 2
                    && $stats['check_ins'] === 1
                    && $stats['check_in_rate'] === 50.0;
            });
    }

    public function test_admin_can_list_search_lock_unlock_accounts_and_assign_admin_permissions(): void
    {
        $admin = $this->createAdmin(['TenTaiKhoan' => 'superadmin', 'HoTen' => 'Super Admin']);
        $student = $this->createUser([
            'TenTaiKhoan' => 'nguyenvana',
            'HoTen' => 'Nguyễn Văn A',
            'MSSV' => '23529999',
            'Email' => 'vana@uit.edu.vn',
        ]);
        $otherStudent = $this->createUser([
            'TenTaiKhoan' => 'tranvanb',
            'HoTen' => 'Trần Văn B',
            'MSSV' => '23528888',
            'Email' => 'vanb@uit.edu.vn',
        ]);

        // List & search
        $this->actingAs($admin)
            ->get(route('admin.accounts.index', ['q' => '23529999']))
            ->assertOk()
            ->assertSee('Nguyễn Văn A')
            ->assertDontSee('Trần Văn B');

        // Lock student account
        $this->actingAs($admin)
            ->patch(route('admin.accounts.status', $student->MaNguoiDung), [
                'TrangThai' => NguoiDungTrangThai::KHONG_HOAT_DONG->value,
            ])
            ->assertRedirect();

        $this->assertSame(NguoiDungTrangThai::KHONG_HOAT_DONG, $student->fresh()->TrangThai);

        // Locked student cannot log in and active session is invalidated
        $this->postJson('/api/auth/login', [
            'identifier' => 'nguyenvana',
            'password' => 'StrongPass123',
        ])->assertUnprocessable();

        $this->actingAs($student->fresh())
            ->get(route('portal.index'))
            ->assertRedirect(route('login'));

        // Unlock student account
        $this->actingAs($admin)
            ->patch(route('admin.accounts.status', $student->MaNguoiDung), [
                'TrangThai' => NguoiDungTrangThai::HOAT_DONG->value,
            ])
            ->assertRedirect();

        $this->assertSame(NguoiDungTrangThai::HOAT_DONG, $student->fresh()->TrangThai);

        // Cannot lock self
        $this->actingAs($admin)
            ->from(route('admin.accounts.index'))
            ->patch(route('admin.accounts.status', $admin->MaNguoiDung), [
                'TrangThai' => NguoiDungTrangThai::KHONG_HOAT_DONG->value,
            ])
            ->assertRedirect(route('admin.accounts.index'))
            ->assertSessionHasErrors('account');

        // Assign Admin role with scoped permissions to another user
        $this->actingAs($admin)
            ->patch(route('admin.accounts.permissions', $otherStudent->MaNguoiDung), [
                'VaiTro' => NguoiDungVaiTro::ADMIN->value,
                'permission_mode' => 'custom',
                'permissions' => [
                    AdminQuyen::CLUBS->value,
                    AdminQuyen::EVENTS->value,
                ],
            ])
            ->assertRedirect();

        $otherStudent->refresh();
        $this->assertTrue($otherStudent->isAdmin());
        $this->assertSame([AdminQuyen::CLUBS->value, AdminQuyen::EVENTS->value], $otherStudent->QuyenAdmin);

        // Scoped admin can access allowed modules (clubs, events) and gets 403 on disallowed modules
        $this->actingAs($otherStudent)->get(route('admin.clubs.index'))->assertOk();
        $this->actingAs($otherStudent)->get(route('admin.events.index'))->assertOk();
        $this->actingAs($otherStudent)->get(route('admin.accounts.index'))->assertForbidden();
        $this->actingAs($otherStudent)->get(route('admin.categories.index'))->assertForbidden();

        // Demote other admin back to student
        $this->actingAs($admin)
            ->patch(route('admin.accounts.permissions', $otherStudent->MaNguoiDung), [
                'VaiTro' => NguoiDungVaiTro::USER->value,
            ])
            ->assertRedirect();

        $otherStudent->refresh();
        $this->assertFalse($otherStudent->isAdmin());
        $this->assertNull($otherStudent->QuyenAdmin);

        // Cannot change own role/permissions
        $this->actingAs($admin)
            ->from(route('admin.accounts.index'))
            ->patch(route('admin.accounts.permissions', $admin->MaNguoiDung), [
                'VaiTro' => NguoiDungVaiTro::USER->value,
            ])
            ->assertRedirect(route('admin.accounts.index'))
            ->assertSessionHasErrors('permissions');
    }

    public function test_admin_can_list_approve_lock_and_deactivate_clubs(): void
    {
        $admin = $this->createAdmin();
        $student = $this->createUser();

        // Student creates a new club -> goes to CHO_DUYET
        $this->actingAs($student)
            ->post(route('caulacbo.store'), [
                'TenCLB' => 'CLB Khởi Nghiệp Trẻ',
                'MoTa' => 'CLB chờ Admin phê duyệt',
                'TrangThai' => CauLacBoTrangThai::DANG_HOAT_DONG->value,
            ])
            ->assertRedirect();

        $club = CauLacBo::query()->where('TenCLB', 'CLB Khởi Nghiệp Trẻ')->firstOrFail();
        $this->assertSame(CauLacBoTrangThai::CHO_DUYET, $club->TrangThai);

        // Student cannot self-approve via update
        $this->actingAs($student)
            ->put(route('caulacbo.update', $club->MaCLB), [
                'TenCLB' => 'CLB Khởi Nghiệp Trẻ',
                'TrangThai' => CauLacBoTrangThai::DANG_HOAT_DONG->value,
            ])
            ->assertRedirect(route('caulacbo.index'));

        $this->assertSame(CauLacBoTrangThai::CHO_DUYET, $club->fresh()->TrangThai);

        // Recruitment of pending club is NOT visible on portal/home
        $recruitment = DotTuyenThanhVien::query()->create([
            'TenDotTuyen' => 'Đợt tuyển CLB chưa duyệt',
            'MoTa' => 'Mô tả tuyển thành viên CLB Khởi Nghiệp',
            'NgayBatDau' => now()->subDay(),
            'NgayKetThuc' => now()->addDays(5),
            'LaBanNhap' => false,
            'TrangThai' => DotTuyenTrangThai::DANG_TUYEN,
            'MaCLB' => $club->MaCLB,
        ]);

        $this->get(route('portal.index'))->assertOk()->assertDontSee('Mô tả tuyển thành viên CLB Khởi Nghiệp');
        $this->get(route('dot-tuyen.show', $recruitment->MaDotTuyen))->assertNotFound();

        // Admin views club list and approves the club
        $this->actingAs($admin)
            ->get(route('admin.clubs.index', ['status' => CauLacBoTrangThai::CHO_DUYET->value]))
            ->assertOk()
            ->assertSee('CLB Khởi Nghiệp Trẻ');

        $this->actingAs($admin)
            ->patch(route('admin.clubs.moderate', $club->MaCLB), [
                'TrangThai' => CauLacBoTrangThai::DANG_HOAT_DONG->value,
            ])
            ->assertRedirect();

        $club->refresh();
        $this->assertSame(CauLacBoTrangThai::DANG_HOAT_DONG, $club->TrangThai);
        $this->assertSame($admin->MaNguoiDung, $club->MaNguoiDuyet);
        $this->get(route('portal.index'))->assertOk()->assertSee('Mô tả tuyển thành viên CLB Khởi Nghiệp');

        // Admin locks the club
        $this->actingAs($admin)
            ->patch(route('admin.clubs.moderate', $club->MaCLB), [
                'TrangThai' => CauLacBoTrangThai::BI_KHOA->value,
                'LyDoTrangThai' => 'Vi phạm nội quy hoạt động',
            ])
            ->assertRedirect();

        $this->assertSame(CauLacBoTrangThai::BI_KHOA, $club->fresh()->TrangThai);
        $this->assertSame('Vi phạm nội quy hoạt động', $club->fresh()->LyDoTrangThai);
        $this->get(route('portal.index'))->assertOk()->assertDontSee('Mô tả tuyển thành viên CLB Khởi Nghiệp');

        // Admin deactivates (ngừng hoạt động) the club
        $this->actingAs($admin)
            ->patch(route('admin.clubs.moderate', $club->MaCLB), [
                'TrangThai' => CauLacBoTrangThai::NGUNG_HOAT_DONG->value,
                'LyDoTrangThai' => 'CLB ngừng hoạt động theo đề nghị',
            ])
            ->assertRedirect();

        $this->assertSame(CauLacBoTrangThai::NGUNG_HOAT_DONG, $club->fresh()->TrangThai);
    }

    public function test_admin_can_inspect_moderate_hide_and_cancel_violating_events(): void
    {
        $admin = $this->createAdmin();
        $student = $this->createUser();
        $club = CauLacBo::query()->create([
            'TenCLB' => 'CLB Sự Kiện',
            'TrangThai' => CauLacBoTrangThai::DANG_HOAT_DONG,
        ]);

        $event = SuKien::query()->create([
            'TenSuKien' => 'Sự kiện cần kiểm duyệt',
            'MoTa' => 'Nội dung chi tiết sự kiện',
            'DiaDiem' => 'Hội trường E',
            'SoLuongToiDa' => 100,
            'ThoiGianMoDangKy' => now()->subDay(),
            'ThoiGianDongDangKy' => now()->addDays(2),
            'ThoiGianBatDau' => now()->addDays(3),
            'ThoiGianKetThuc' => now()->addDays(3)->addHours(2),
            'LoaiSuKien' => SuKienLoai::CONG_KHAI,
            'MaCLB' => $club->MaCLB,
            'QRCheckInSecret' => 'secret-event-token',
            'TrangThaiCheckIn' => true,
        ]);

        // Visible on portal initially
        $this->get(route('portal.index'))->assertOk()->assertSee('Sự kiện cần kiểm duyệt');

        // Admin lists and views detail
        $this->actingAs($admin)
            ->get(route('admin.events.index', ['q' => 'cần kiểm duyệt']))
            ->assertOk()
            ->assertSee('Sự kiện cần kiểm duyệt');

        $this->actingAs($admin)
            ->get(route('admin.events.show', $event->MaSuKien))
            ->assertOk()
            ->assertSee('Nội dung chi tiết sự kiện')
            ->assertSee('Kiểm duyệt sự kiện');

        // Admin hides violating event -> hidden from portal, registration & QR check-in blocked
        $this->actingAs($admin)
            ->from(route('admin.events.index'))
            ->patch(route('admin.events.moderate', $event->MaSuKien), [
                'TrangThaiKiemDuyet' => SuKienKiemDuyet::DA_AN->value,
                'LyDoKiemDuyet' => 'Nội dung quảng cáo không phù hợp',
            ])
            ->assertRedirect(route('admin.events.index'));

        $event->refresh();
        $this->assertSame(SuKienKiemDuyet::DA_AN, $event->TrangThaiKiemDuyet);
        $this->assertSame($admin->MaNguoiDung, $event->MaNguoiKiemDuyet);

        // Consume flash on admin page, then check student portal no longer lists the hidden event
        $this->actingAs($admin)->get(route('admin.events.index'))->assertOk();
        $this->actingAs($student)
            ->get(route('portal.index'))
            ->assertOk()
            ->assertViewHas('events', fn ($events): bool => $events->isEmpty())
            ->assertDontSee('Sự kiện cần kiểm duyệt');

        $this->actingAs($student)
            ->post(route('portal.events.register', $event->MaSuKien), [
                'SDT' => '0901234567',
                'Khoa' => 'HTTT',
                'DongYNoiQuy' => '1',
            ])
            ->assertSessionHasErrors('event_id', null, 'eventRegister');

        $this->actingAs($student)
            ->getJson(route('sukien.qr.preview', [$event->MaSuKien, 'secret-event-token']))
            ->assertOk()
            ->assertJsonPath('status', 'session_closed');

        // Admin cancels violating event
        $this->actingAs($admin)
            ->patch(route('admin.events.moderate', $event->MaSuKien), [
                'TrangThaiKiemDuyet' => SuKienKiemDuyet::DA_HUY->value,
                'LyDoKiemDuyet' => 'Vi phạm nghiêm trọng quy định trường',
            ])
            ->assertRedirect();

        $this->assertSame(SuKienKiemDuyet::DA_HUY, $event->fresh()->TrangThaiKiemDuyet);

        // Admin restores/approves event -> becomes visible again
        $this->actingAs($admin)
            ->patch(route('admin.events.moderate', $event->MaSuKien), [
                'TrangThaiKiemDuyet' => SuKienKiemDuyet::DA_DUYET->value,
            ])
            ->assertRedirect();

        $this->assertSame(SuKienKiemDuyet::DA_DUYET, $event->fresh()->TrangThaiKiemDuyet);
        $this->get(route('portal.index'))->assertOk()->assertSee('Sự kiện cần kiểm duyệt');
    }

    public function test_admin_can_manage_club_types_event_types_and_shared_categories(): void
    {
        $admin = $this->createAdmin();

        // 1. Create Club Type
        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'category_type' => 'club_types',
                'TenDanhMuc' => 'Công nghệ & AI',
                'MoTa' => 'Nhóm CLB công nghệ',
                'ThuTu' => 1,
                'DangHoatDong' => '1',
            ])
            ->assertRedirect(route('admin.categories.index', ['tab' => 'club_types']));

        $clubCat = DanhMucCLB::query()->where('TenDanhMuc', 'Công nghệ & AI')->firstOrFail();

        // 2. Create Event Type
        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'category_type' => 'event_types',
                'TenDanhMuc' => 'Hackathon',
                'MoTa' => 'Cuộc thi lập trình',
                'ThuTu' => 2,
                'DangHoatDong' => '1',
            ])
            ->assertRedirect(route('admin.categories.index', ['tab' => 'event_types']));

        $eventCat = DanhMucSuKien::query()->where('TenDanhMuc', 'Hackathon')->firstOrFail();

        // 3. Create Shared Category
        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'category_type' => 'shared',
                'NhomDanhMuc' => DanhMucDungChungNhom::KHOA->value,
                'TenMuc' => 'Khoa Kỹ thuật Phần mềm',
                'MaGiaTri' => 'KTPM',
                'ThuTu' => 1,
                'DangHoatDong' => '1',
            ])
            ->assertRedirect(route('admin.categories.index', ['tab' => 'shared', 'group' => DanhMucDungChungNhom::KHOA->value]));

        $shared = DanhMucDungChung::query()->where('TenMuc', 'Khoa Kỹ thuật Phần mềm')->firstOrFail();

        // Update & Toggle
        $this->actingAs($admin)
            ->put(route('admin.categories.update', ['club_types', $clubCat->MaDanhMucCLB]), [
                'category_type' => 'club_types',
                'TenDanhMuc' => 'Công nghệ & Sáng tạo',
                'ThuTu' => 3,
                'DangHoatDong' => '1',
            ])
            ->assertRedirect();

        $this->assertSame('Công nghệ & Sáng tạo', $clubCat->fresh()->TenDanhMuc);

        $this->actingAs($admin)
            ->patch(route('admin.categories.toggle', ['event_types', $eventCat->MaDanhMucSuKien]))
            ->assertRedirect();
        $this->assertFalse($eventCat->fresh()->DangHoatDong);

        // Verify club referencing category gets nullified on category deletion
        $club = CauLacBo::query()->create([
            'TenCLB' => 'CLB Gắn Danh Mục',
            'TrangThai' => CauLacBoTrangThai::DANG_HOAT_DONG,
            'MaDanhMucCLB' => $clubCat->MaDanhMucCLB,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', ['club_types', $clubCat->MaDanhMucCLB]))
            ->assertRedirect();

        $this->assertDatabaseMissing('danh_muc_c_l_b_s', ['MaDanhMucCLB' => $clubCat->MaDanhMucCLB]);
        $this->assertNull($club->fresh()->MaDanhMucCLB);

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', ['shared', $shared->MaDanhMuc]))
            ->assertRedirect();
        $this->assertDatabaseMissing('danh_muc_dung_chungs', ['MaDanhMuc' => $shared->MaDanhMuc]);
    }

    public function test_seeded_categories_render_across_admin_tabs_and_student_forms(): void
    {
        $this->seed(AdminAndCategorySeeder::class);

        $admin = NguoiDung::query()->where('VaiTro', NguoiDungVaiTro::ADMIN->value)->firstOrFail();

        $this->actingAs($admin)->get(route('admin.categories.index', ['tab' => 'club_types']))->assertOk()->assertSee('Học thuật &amp; Công nghệ', false);
        $this->actingAs($admin)->get(route('admin.categories.index', ['tab' => 'event_types']))->assertOk()->assertSee('Hội thảo &amp; Workshop', false);
        $this->actingAs($admin)->get(route('admin.categories.index', ['tab' => 'shared']))->assertOk()->assertSee('Khoa Hệ thống Thông tin');

        $this->actingAs($admin)->get(route('caulacbo.index'))->assertOk()->assertSee('Học thuật &amp; Công nghệ', false);
        $this->actingAs($admin)->get(route('sukien.create'))->assertOk()->assertSee('Hội thảo &amp; Workshop', false)->assertSee('shared-locations-list', false);
        $this->actingAs($admin)->get(route('settings'))->assertOk()->assertSee('shared-khoa-list', false);
    }
}
