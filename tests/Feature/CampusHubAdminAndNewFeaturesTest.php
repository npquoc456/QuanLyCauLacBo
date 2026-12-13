<?php

namespace Tests\Feature;

use App\Enums\AdminQuyen;
use App\Enums\CauLacBoTrangThai;
use App\Enums\DanhMucDungChungNhom;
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
use App\Models\NguoiDung;
use App\Models\SuKien;
use App\Models\ThanhVienCLB;
use App\Services\SuKienService;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CampusHubAdminAndNewFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private NguoiDung $superAdmin;

    private NguoiDung $clubOnlyAdmin;

    private NguoiDung $clubManager;

    private NguoiDung $student;

    private CauLacBo $club;

    private SuKien $event;

    private DanhMucCLB $clubCategory;

    private DanhMucSuKien $eventCategory;

    private DanhMucDungChung $sharedCategory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = $this->createUser('admin.full', 'admin.full@campushub.test', '00001001', NguoiDungVaiTro::ADMIN, null);
        $this->clubOnlyAdmin = $this->createUser(
            'admin.clubs',
            'admin.clubs@campushub.test',
            '00001002',
            NguoiDungVaiTro::ADMIN,
            [AdminQuyen::CLUBS->value],
        );
        $this->clubManager = $this->createUser('manager.new', 'manager.new@campushub.test', '22140001', NguoiDungVaiTro::USER);
        $this->student = $this->createUser('student.new', 'student.new@campushub.test', '22140002', NguoiDungVaiTro::USER);

        $this->clubCategory = DanhMucCLB::query()->create([
            'TenDanhMuc' => 'Học thuật',
            'MoTa' => 'Các CLB chuyên môn',
            'ThuTu' => 1,
            'DangHoatDong' => true,
        ]);

        $this->eventCategory = DanhMucSuKien::query()->create([
            'TenDanhMuc' => 'Workshop',
            'MoTa' => 'Hội thảo kỹ năng',
            'ThuTu' => 1,
            'DangHoatDong' => true,
        ]);

        $this->sharedCategory = DanhMucDungChung::query()->create([
            'NhomDanhMuc' => DanhMucDungChungNhom::KHOA,
            'TenMuc' => 'Khoa Kỹ thuật Phần mềm',
            'MaGiaTri' => 'SE',
            'ThuTu' => 1,
            'DangHoatDong' => true,
        ]);

        $this->club = CauLacBo::query()->create([
            'TenCLB' => 'CLB Khởi nghiệp Đổi mới',
            'MoTa' => 'CLB chờ Admin phê duyệt',
            'TrangThai' => CauLacBoTrangThai::CHO_DUYET,
            'MaDanhMucCLB' => $this->clubCategory->MaDanhMucCLB,
        ]);

        ThanhVienCLB::query()->create([
            'MaCLB' => $this->club->MaCLB,
            'MaNguoiDung' => $this->clubManager->MaNguoiDung,
            'ChucVu' => 'CHU_NHIEM',
            'NgayThamGia' => now()->subMonth(),
            'TrangThai' => ThanhVienTrangThai::DANG_HOAT_DONG,
        ]);

        $this->event = SuKien::query()->create([
            'TenSuKien' => 'Ngày hội Việc làm IT 2026',
            'DiaDiem' => 'Hội trường E',
            'SoLuongToiDa' => 100,
            'ThoiGianMoDangKy' => now()->subDay(),
            'ThoiGianDongDangKy' => now()->addDays(2),
            'ThoiGianBatDau' => now()->addDays(3),
            'ThoiGianKetThuc' => now()->addDays(3)->addHours(4),
            'LoaiSuKien' => SuKienLoai::CONG_KHAI,
            'MaCLB' => $this->club->MaCLB,
            'MaDanhMucSuKien' => $this->eventCategory->MaDanhMucSuKien,
            'TrangThaiKiemDuyet' => SuKienKiemDuyet::DA_DUYET,
            'QRCheckInSecret' => 'secret-token-for-resolve-qr-2026',
            'TrangThaiCheckIn' => true,
        ]);
    }

    /**
     * @param  array<int, string>|null  $quyenAdmin
     */
    private function createUser(
        string $username,
        string $email,
        string $mssv,
        NguoiDungVaiTro $role,
        ?array $quyenAdmin = null,
        NguoiDungTrangThai $status = NguoiDungTrangThai::HOAT_DONG,
    ): NguoiDung {
        return NguoiDung::query()->create([
            'TenTaiKhoan' => $username,
            'MatKhauHash' => Hash::make('Password@123'),
            'MSSV' => $mssv,
            'HoTen' => 'Người dùng '.$username,
            'Email' => $email,
            'NgaySinh' => '2004-04-12',
            'SDT' => '0905556666',
            'Khoa' => 'Công nghệ Thông tin',
            'VaiTro' => $role,
            'QuyenAdmin' => $quyenAdmin,
            'TrangThai' => $status,
        ]);
    }

    public function test_student_and_club_manager_are_forbidden_from_all_admin_mutation_endpoints(): void
    {
        foreach ([$this->student, $this->clubManager] as $nonAdmin) {
            $this->actingAs($nonAdmin, 'web');

            $this->get(route('admin.dashboard'))->assertForbidden();
            $this->get(route('admin.accounts.index'))->assertForbidden();
            $this->patch(route('admin.accounts.status', $this->student->MaNguoiDung), [
                'TrangThai' => NguoiDungTrangThai::KHONG_HOAT_DONG->value,
            ])->assertForbidden();
            $this->patch(route('admin.accounts.permissions', $this->student->MaNguoiDung), [
                'VaiTro' => NguoiDungVaiTro::ADMIN->value,
                'permission_mode' => 'full',
            ])->assertForbidden();
            $this->patch(route('admin.clubs.moderate', $this->club->MaCLB), [
                'TrangThai' => CauLacBoTrangThai::DANG_HOAT_DONG->value,
            ])->assertForbidden();
            $this->get(route('admin.events.show', $this->event->MaSuKien))->assertForbidden();
            $this->patch(route('admin.events.moderate', $this->event->MaSuKien), [
                'TrangThaiKiemDuyet' => SuKienKiemDuyet::DA_AN->value,
            ])->assertForbidden();
            $this->post(route('admin.categories.store'), [
                'category_type' => 'club_types',
                'TenDanhMuc' => 'Hack Category',
            ])->assertForbidden();
            $this->delete(route('admin.categories.destroy', ['club_types', $this->clubCategory->MaDanhMucCLB]))->assertForbidden();
        }
    }

    public function test_restricted_admin_can_only_access_assigned_permission_modules(): void
    {
        $this->actingAs($this->clubOnlyAdmin, 'web');

        // Được cấp quyền clubs -> truy cập & kiểm duyệt CLB thành công
        $this->get(route('admin.clubs.index'))->assertOk();

        // Không được cấp các quyền còn lại -> bị chặn 403
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('admin.accounts.index'))->assertForbidden();
        $this->get(route('admin.events.index'))->assertForbidden();
        $this->get(route('admin.categories.index'))->assertForbidden();
    }

    public function test_locked_user_is_automatically_logged_out_by_ensure_user_is_active_middleware(): void
    {
        $lockedStudent = $this->createUser(
            'locked.user',
            'locked.user@campushub.test',
            '22140099',
            NguoiDungVaiTro::USER,
            null,
            NguoiDungTrangThai::KHONG_HOAT_DONG,
        );

        // Web request bị đăng xuất và chuyển hướng về /dang-nhap
        $this->actingAs($lockedStudent, 'web')
            ->get(route('portal.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest('web');

        // JSON request bị trả về 403
        $this->actingAs($lockedStudent, 'web')
            ->getJson(route('sukien.qr.preview', [$this->event->MaSuKien, $this->event->QRCheckInSecret]))
            ->assertForbidden();
    }

    public function test_new_admin_and_qr_resolve_mutation_routes_are_protected_by_csrf_middleware(): void
    {
        $this->get(route('home'))->assertOk();

        $webMiddlewareGroup = app(Kernel::class)->getMiddlewareGroups()['web'] ?? [];
        $hasCsrfMiddleware = collect($webMiddlewareGroup)->contains(
            fn (string $middleware): bool => in_array($middleware, [PreventRequestForgery::class, ValidateCsrfToken::class], true)
                || is_subclass_of($middleware, PreventRequestForgery::class)
                || is_subclass_of($middleware, ValidateCsrfToken::class)
        );
        $this->assertTrue($hasCsrfMiddleware);

        $newMutationRoutes = [
            'admin.accounts.status',
            'admin.accounts.permissions',
            'admin.clubs.moderate',
            'admin.events.moderate',
            'admin.categories.store',
            'admin.categories.update',
            'admin.categories.toggle',
            'admin.categories.destroy',
            'qr.resolve-code',
        ];

        foreach ($newMutationRoutes as $routeName) {
            $route = Route::getRoutes()->getByName($routeName);
            $this->assertNotNull($route, "Route {$routeName} phải tồn tại.");
            $this->assertContains('web', $route->gatherMiddleware(), "Route {$routeName} phải thuộc nhóm middleware web.");
        }
    }

    public function test_admin_account_and_moderation_validation_and_safety_guards(): void
    {
        $this->actingAs($this->superAdmin, 'web');

        // Tự khóa chính mình -> lỗi validation
        $this->patch(route('admin.accounts.status', $this->superAdmin->MaNguoiDung), [
            'TrangThai' => NguoiDungTrangThai::KHONG_HOAT_DONG->value,
        ])->assertSessionHasErrors('account');

        // Tự thay đổi quyền chính mình -> lỗi validation
        $this->patch(route('admin.accounts.permissions', $this->superAdmin->MaNguoiDung), [
            'VaiTro' => NguoiDungVaiTro::USER->value,
        ])->assertSessionHasErrors('permissions');

        // Gán chế độ custom nhưng không chọn quyền nào -> lỗi validation
        $this->patch(route('admin.accounts.permissions', $this->student->MaNguoiDung), [
            'VaiTro' => NguoiDungVaiTro::ADMIN->value,
            'permission_mode' => 'custom',
            'permissions' => [],
        ])->assertSessionHasErrors('permissions');

        // Sai enum kiểm duyệt CLB & Sự kiện
        $this->patch(route('admin.clubs.moderate', $this->club->MaCLB), [
            'TrangThai' => 'INVALID_CLUB_STATUS',
        ])->assertSessionHasErrors('TrangThai');

        $this->patch(route('admin.events.moderate', $this->event->MaSuKien), [
            'TrangThaiKiemDuyet' => 'INVALID_MODERATION',
        ])->assertSessionHasErrors('TrangThaiKiemDuyet');

        // Sai dữ liệu tạo danh mục
        $this->post(route('admin.categories.store'), [
            'category_type' => 'club_types',
            'TenDanhMuc' => '',
            'ThuTu' => -1,
        ])->assertSessionHasErrors(['TenDanhMuc', 'ThuTu']);

        $this->post(route('admin.categories.store'), [
            'category_type' => 'shared',
            'NhomDanhMuc' => 'INVALID_GROUP',
            'TenMuc' => '',
        ])->assertSessionHasErrors(['NhomDanhMuc', 'TenMuc']);
    }

    public function test_admin_club_and_event_moderation_blocks_hidden_event_from_qr_checkin(): void
    {
        DangKy::query()->create([
            'MaNguoiDung' => $this->student->MaNguoiDung,
            'MaSuKien' => $this->event->MaSuKien,
            'TrangThai' => TrangThaiDangKy::DA_XAC_NHAN,
        ]);

        // Admin duyệt CLB chờ duyệt -> DANG_HOAT_DONG
        $this->actingAs($this->superAdmin, 'web')
            ->patch(route('admin.clubs.moderate', $this->club->MaCLB), [
                'TrangThai' => CauLacBoTrangThai::DANG_HOAT_DONG->value,
                'LyDoTrangThai' => 'Đủ điều kiện hoạt động',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->club->refresh();
        $this->assertSame(CauLacBoTrangThai::DANG_HOAT_DONG, $this->club->TrangThai);
        $this->assertSame($this->superAdmin->MaNguoiDung, $this->club->MaNguoiDuyet);

        // Admin ẩn sự kiện vi phạm -> DA_AN
        $this->patch(route('admin.events.moderate', $this->event->MaSuKien), [
            'TrangThaiKiemDuyet' => SuKienKiemDuyet::DA_AN->value,
            'LyDoKiemDuyet' => 'Nội dung chưa phù hợp quy định nhà trường',
        ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->event->refresh();
        $this->assertSame(SuKienKiemDuyet::DA_AN, $this->event->TrangThaiKiemDuyet);
        $this->assertSame($this->superAdmin->MaNguoiDung, $this->event->MaNguoiKiemDuyet);

        // Sinh viên cố điểm danh QR sự kiện đã bị Admin ẩn -> session_closed
        $this->actingAs($this->student, 'web')
            ->getJson(route('sukien.qr.preview', [$this->event->MaSuKien, $this->event->QRCheckInSecret]))
            ->assertOk()
            ->assertJsonPath('status', 'session_closed');
    }

    public function test_admin_category_crud_toggle_and_safe_delete_nullifies_foreign_keys(): void
    {
        $this->actingAs($this->superAdmin, 'web');

        // Tạo mới danh mục sự kiện
        $this->post(route('admin.categories.store'), [
            'category_type' => 'event_types',
            'TenDanhMuc' => 'Cuộc thi Học thuật',
            'MoTa' => 'Hackathon và CTF',
            'ThuTu' => 5,
            'DangHoatDong' => '1',
        ])->assertRedirect(route('admin.categories.index', ['tab' => 'event_types']));

        $createdEventCat = DanhMucSuKien::query()->where('TenDanhMuc', 'Cuộc thi Học thuật')->firstOrFail();

        // Cập nhật & đổi trạng thái hoạt động
        $this->put(route('admin.categories.update', ['event_types', $createdEventCat->MaDanhMucSuKien]), [
            'category_type' => 'event_types',
            'TenDanhMuc' => 'Cuộc thi Công nghệ',
            'ThuTu' => 2,
            'DangHoatDong' => '1',
        ])->assertRedirect(route('admin.categories.index', ['tab' => 'event_types']));

        $this->patch(route('admin.categories.toggle', ['event_types', $createdEventCat->MaDanhMucSuKien]))
            ->assertRedirect();
        $this->assertFalse($createdEventCat->fresh()->DangHoatDong);

        // Xóa danh mục CLB đang được gán -> MaDanhMucCLB của CLB được reset về null
        $this->delete(route('admin.categories.destroy', ['club_types', $this->clubCategory->MaDanhMucCLB]))
            ->assertRedirect(route('admin.categories.index', ['tab' => 'club_types']));

        $this->assertDatabaseMissing('danh_muc_c_l_b_s', ['MaDanhMucCLB' => $this->clubCategory->MaDanhMucCLB]);
        $this->assertNull($this->club->fresh()->MaDanhMucCLB);
    }

    public function test_qr_resolve_code_supports_full_url_secret_token_backup_code_and_rejects_invalid_input(): void
    {
        // Guest bị chuyển hướng đăng nhập
        $this->post(route('qr.resolve-code'), ['code' => $this->event->QRCheckInSecret])
            ->assertRedirect(route('login'));

        $this->actingAs($this->student, 'web');
        $expectedPreviewUrl = route('sukien.qr.preview', [$this->event->MaSuKien, $this->event->QRCheckInSecret]);

        // 1. Tra cứu bằng đường dẫn QR đầy đủ
        $this->postJson(route('qr.resolve-code'), [
            'code' => 'https://campushub.test/diem-danh/qr/'.$this->event->MaSuKien.'/'.$this->event->QRCheckInSecret,
        ])
            ->assertOk()
            ->assertJsonPath('status', 'found')
            ->assertJsonPath('eventId', $this->event->MaSuKien)
            ->assertJsonPath('previewUrl', $expectedPreviewUrl);

        // 2. Tra cứu bằng chuỗi QRCheckInSecret đầy đủ
        $this->postJson(route('qr.resolve-code'), [
            'code' => $this->event->QRCheckInSecret,
        ])
            ->assertOk()
            ->assertJsonPath('status', 'found')
            ->assertJsonPath('eventId', $this->event->MaSuKien);

        // 3. Tra cứu bằng mã dự phòng 6 ký tự (Backup Check-in Code)
        $backupCode = app(SuKienService::class)->getBackupCheckInCode($this->event);
        $this->assertNotNull($backupCode);

        $this->postJson(route('qr.resolve-code'), [
            'code' => $backupCode,
        ])
            ->assertOk()
            ->assertJsonPath('status', 'found')
            ->assertJsonPath('eventId', $this->event->MaSuKien);

        // 4. Mã không tồn tại / rỗng -> 404 not_found
        $this->postJson(route('qr.resolve-code'), ['code' => 'INVALID-999'])
            ->assertStatus(404)
            ->assertJsonPath('status', 'not_found');
    }

    /**
     * BUG-08: AdminCategoryController::update() dùng tham số route {type} để cập nhật model
     * trong khi StoreCategoryRequest lại validate theo input body `category_type`.
     * Khi {type} = shared nhưng body gửi category_type = club_types, hệ thống vượt qua validation
     * và phát sinh lỗi 500 (Undefined array key "NhomDanhMuc") thay vì trả lỗi validation 302/422.
     */
    public function test_admin_category_update_rejects_mismatched_route_type_and_payload_without_server_error(): void
    {
        $this->actingAs($this->superAdmin, 'web');

        $response = $this->put(route('admin.categories.update', ['shared', $this->sharedCategory->MaDanhMuc]), [
            'category_type' => 'club_types',
            'TenDanhMuc' => 'Dữ liệu lệch loại',
        ]);

        $this->assertNotSame(500, $response->getStatusCode(), 'Cập nhật danh mục lệch loại giữa URL {type} và category_type không được gây lỗi 500.');
        $response->assertSessionHasErrors();
    }
}
