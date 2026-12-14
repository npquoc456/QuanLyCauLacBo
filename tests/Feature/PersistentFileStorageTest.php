<?php

namespace Tests\Feature;

use App\Enums\CauLacBoTrangThai;
use App\Enums\NguoiDungTrangThai;
use App\Enums\NguoiDungVaiTro;
use App\Enums\ThanhVienTrangThai;
use App\Models\CauLacBo;
use App\Models\DonUngTuyen;
use App\Models\DotTuyenThanhVien;
use App\Models\NguoiDung;
use App\Models\StoredFile;
use App\Models\SuKien;
use App\Models\ThanhVienCLB;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PersistentFileStorageTest extends TestCase
{
    use RefreshDatabase;

    private const TINY_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    public function test_club_event_and_recruitment_images_survive_ephemeral_public_disk_wipe(): void
    {
        Storage::fake('public');

        $manager = $this->createUser('club_mgr', 'mgr@uit.edu.vn', '24520001');
        $pngBinary = base64_decode(self::TINY_PNG_BASE64, true);
        $this->assertIsString($pngBinary);

        $this->actingAs($manager)
            ->post(route('caulacbo.store'), [
                'TenCLB' => 'CLB Persistent Media',
                'URLLogo' => UploadedFile::fake()->createWithContent('club-logo.png', $pngBinary),
                'URLAnhNen' => UploadedFile::fake()->createWithContent('club-cover.png', $pngBinary),
            ])
            ->assertRedirect();

        $club = CauLacBo::query()->where('TenCLB', 'CLB Persistent Media')->firstOrFail();
        $logoPath = ltrim(substr((string) parse_url((string) $club->URLLogo, PHP_URL_PATH), strlen('/storage/')), '/');
        $coverPath = ltrim(substr((string) parse_url((string) $club->URLAnhNen, PHP_URL_PATH), strlen('/storage/')), '/');

        $this->post(route('caulacbo.recruitments.store', $club->MaCLB), [
            'TenDotTuyen' => 'Đợt tuyển Persistent',
            'MoTa' => 'Mô tả đợt tuyển thử nghiệm lưu trữ bền vững.',
            'poster' => UploadedFile::fake()->createWithContent('poster.png', $pngBinary),
            'DiaDiemPhongVan' => 'Phòng E201',
            'NgayBatDau' => '2026-12-13T08:00',
            'NgayKetThuc' => '2026-12-30T23:59',
            'NgayPhongVan' => '2027-01-03T09:00',
            'NgayCongBoKetQua' => '2027-01-06T18:00',
            'action' => 'publish',
            'positions' => [
                ['TenViTri' => 'Thành viên', 'SoLuong' => 10, 'Mota' => 'Hỗ trợ CLB'],
            ],
        ])->assertRedirect();

        $campaign = DotTuyenThanhVien::query()->where('MaCLB', $club->MaCLB)->firstOrFail();
        $posterPath = ltrim(substr((string) parse_url((string) $campaign->URLPoster, PHP_URL_PATH), strlen('/storage/')), '/');

        $this->post(route('sukien.store'), [
            'TenSuKien' => 'Sự kiện Persistent',
            'MoTa' => 'Sự kiện kiểm tra phục hồi ảnh từ DB.',
            'URLAnhNen' => UploadedFile::fake()->createWithContent('event.png', $pngBinary),
            'MaCLB' => $club->MaCLB,
            'LoaiSuKien' => 'CONG_KHAI',
            'SoLuongToiDa' => 100,
            'DiaDiem' => 'Hội trường E',
            'ThoiGianMoDangKy' => '2026-12-13',
            'ThoiGianMoDangKy_time' => '08:00',
            'ThoiGianDongDangKy' => '2026-12-28',
            'ThoiGianDongDangKy_time' => '23:59',
            'ThoiGianBatDau' => '2026-12-30',
            'ThoiGianBatDau_time' => '08:30',
            'ThoiGianKetThuc' => '2026-12-30',
            'ThoiGianKetThuc_time' => '11:30',
        ])->assertRedirect();

        $event = SuKien::query()->where('TenSuKien', 'Sự kiện Persistent')->firstOrFail();
        $eventBgPath = ltrim(substr((string) parse_url((string) $event->URLAnhNen, PHP_URL_PATH), strlen('/storage/')), '/');

        foreach ([$logoPath, $coverPath, $posterPath, $eventBgPath] as $relativePath) {
            $this->assertDatabaseHas('stored_files', ['disk' => 'public', 'path' => $relativePath]);
            // Simulate Render container sleep wiping local container disk while TiDB keeps stored_files.
            Storage::disk('public')->delete($relativePath);
            Storage::disk('public')->assertMissing($relativePath);

            $response = $this->get('/storage/'.$relativePath);
            $response->assertOk();
            $this->assertSame($pngBinary, $response->getContent());
            $this->assertTrue(str_starts_with((string) $response->headers->get('Content-Type'), 'image/'));
            Storage::disk('public')->assertExists($relativePath);
        }
    }

    public function test_replacing_club_logo_deletes_old_database_mirror_record(): void
    {
        Storage::fake('public');

        $manager = $this->createUser('club_mgr2', 'mgr2@uit.edu.vn', '24520002');
        $pngBinary = base64_decode(self::TINY_PNG_BASE64, true);
        $this->assertIsString($pngBinary);

        $this->actingAs($manager)
            ->post(route('caulacbo.store'), [
                'TenCLB' => 'CLB Replace Logo',
                'URLLogo' => UploadedFile::fake()->createWithContent('first.png', $pngBinary),
            ])
            ->assertRedirect();

        $club = CauLacBo::query()->where('TenCLB', 'CLB Replace Logo')->firstOrFail();
        $firstLogoPath = ltrim(substr((string) parse_url((string) $club->URLLogo, PHP_URL_PATH), strlen('/storage/')), '/');

        // Wipe local disk beforehand to verify DB mirror cleanup still removes orphaned DB rows.
        Storage::disk('public')->delete($firstLogoPath);

        $this->put(route('caulacbo.update', $club->MaCLB), [
            'TenCLB' => $club->TenCLB,
            'URLLogo' => UploadedFile::fake()->createWithContent('second.png', $pngBinary),
        ])->assertRedirect();

        $club->refresh();
        $secondLogoPath = ltrim(substr((string) parse_url((string) $club->URLLogo, PHP_URL_PATH), strlen('/storage/')), '/');

        $this->assertNotSame($firstLogoPath, $secondLogoPath);
        $this->assertDatabaseMissing('stored_files', ['disk' => 'public', 'path' => $firstLogoPath]);
        $this->assertDatabaseHas('stored_files', ['disk' => 'public', 'path' => $secondLogoPath]);
    }

    public function test_public_storage_route_blocks_path_traversal_and_restores_private_resumes(): void
    {
        Storage::fake('local');

        $this->get('/storage/../.env')->assertNotFound();
        $this->get('/storage/clubs/logos/../../.env')->assertNotFound();
        $this->assertSame(0, StoredFile::query()->count());

        $manager = $this->createUser('res_mgr', 'resmgr@uit.edu.vn', '24520003');
        $applicant = $this->createUser('res_app', 'resapp@uit.edu.vn', '24520004');
        $club = CauLacBo::query()->create([
            'TenCLB' => 'CLB Resume Persist',
            'TrangThai' => CauLacBoTrangThai::DANG_HOAT_DONG,
        ]);
        ThanhVienCLB::query()->create([
            'MaCLB' => $club->MaCLB,
            'MaNguoiDung' => $manager->MaNguoiDung,
            'ChucVu' => 'CHU_NHIEM',
            'NgayThamGia' => now(),
            'TrangThai' => ThanhVienTrangThai::DANG_HOAT_DONG,
        ]);

        $campaign = $club->dotTuyenThanhViens()->create([
            'TenDotTuyen' => 'Đợt tuyển CV',
            'DiaDiemPhongVan' => 'Tòa A',
            'NgayBatDau' => now()->subDay(),
            'NgayKetThuc' => now()->addWeek(),
            'NgayPhongVan' => now()->addWeeks(2),
            'NgayCongBoKetQua' => now()->addWeeks(3),
            'LaBanNhap' => false,
            'TrangThai' => 'DANG_TUYEN',
        ]);
        $position = $campaign->viTriTuyens()->create([
            'TenViTri' => 'Cộng tác viên',
            'Mota' => 'Hỗ trợ',
            'SoLuong' => 5,
        ]);

        $pdfBytes = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n";
        $this->actingAs($applicant)
            ->post(route('dot-tuyen.apply', $campaign->MaDotTuyen), [
                'MaViTri' => $position->MaViTri,
                'NoiDung' => 'Xin ứng tuyển',
                'resume' => UploadedFile::fake()->createWithContent('cv.pdf', $pdfBytes),
            ])
            ->assertRedirect();

        $application = DonUngTuyen::query()->firstOrFail();
        $this->assertDatabaseHas('stored_files', ['disk' => 'local', 'path' => $application->URLHoSo]);

        // Wipe local private disk, then ensure manager download restores it seamlessly.
        Storage::disk('local')->delete($application->URLHoSo);
        Storage::disk('local')->assertMissing($application->URLHoSo);

        $this->actingAs($manager)
            ->get(route('caulacbo.recruitments.resume', [$club->MaCLB, $application->MaDon]))
            ->assertOk();

        Storage::disk('local')->assertExists($application->URLHoSo);
    }

    private function createUser(string $username, string $email, string $mssv): NguoiDung
    {
        return NguoiDung::query()->create([
            'TenTaiKhoan' => $username,
            'MatKhauHash' => bcrypt('Password@123'),
            'HoTen' => $username,
            'Email' => $email,
            'MSSV' => $mssv,
            'NgaySinh' => '2004-05-18',
            'VaiTro' => NguoiDungVaiTro::USER,
            'TrangThai' => NguoiDungTrangThai::HOAT_DONG,
        ]);
    }
}
