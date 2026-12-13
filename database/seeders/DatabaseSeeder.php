<?php

namespace Database\Seeders;

use App\Enums\CauLacBoTrangThai;
use App\Enums\DonUngTrangThai;
use App\Enums\DotTuyenTrangThai;
use App\Enums\NguoiDungTrangThai;
use App\Enums\NguoiDungVaiTro;
use App\Enums\SuKienKiemDuyet;
use App\Enums\SuKienLoai;
use App\Enums\SuKienPhanLoaiNoiBo;
use App\Enums\ThanhVienTrangThai;
use App\Enums\TrangThaiDangKy;
use App\Models\Ban;
use App\Models\CauLacBo;
use App\Models\DangKy;
use App\Models\DanhMucCLB;
use App\Models\DanhMucSuKien;
use App\Models\DonUngTuyen;
use App\Models\DotTuyenThanhVien;
use App\Models\NguoiDung;
use App\Models\SuKien;
use App\Models\ThanhVienCLB;
use App\Models\ViTriTuyen;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Khởi tạo dữ liệu mẫu chuẩn cho hệ thống CampusHub (3 vai trò Admin, Club Manager, Student + CLB, Sự kiện, Đợt tuyển).
     */
    public function run(): void
    {
        $this->call(AdminAndCategorySeeder::class);

        $admin = NguoiDung::query()->firstOrCreate(
            ['TenTaiKhoan' => 'admin'],
            [
                'MatKhauHash' => Hash::make('Admin@123456'),
                'MSSV' => 'ADMIN001',
                'HoTen' => 'Quản trị viên Hệ thống',
                'Email' => 'admin@uniclub.edu.vn',
                'SDT' => '0900000001',
                'NgaySinh' => '1998-01-01',
                'Khoa' => 'Phòng Công tác Sinh viên',
                'Nganh' => 'Quản trị Hệ thống',
                'KhoaHoc' => 'STAFF',
                'VaiTro' => NguoiDungVaiTro::ADMIN,
                'QuyenAdmin' => null,
                'TrangThai' => NguoiDungTrangThai::HOAT_DONG,
            ],
        );

        $clubManager = NguoiDung::query()->firstOrCreate(
            ['TenTaiKhoan' => 'chunhiem_clb'],
            [
                'MatKhauHash' => Hash::make('Manager@123456'),
                'MSSV' => '22520001',
                'HoTen' => 'Nguyễn Hoàng Quản Lý',
                'Email' => 'manager@uniclub.edu.vn',
                'SDT' => '0901112233',
                'NgaySinh' => '2004-03-15',
                'Khoa' => 'Khoa Kỹ thuật Phần mềm',
                'Nganh' => 'Kỹ thuật phần mềm',
                'KhoaHoc' => 'K2022',
                'VaiTro' => NguoiDungVaiTro::USER,
                'QuyenAdmin' => null,
                'TrangThai' => NguoiDungTrangThai::HOAT_DONG,
            ],
        );

        $student = NguoiDung::query()->firstOrCreate(
            ['TenTaiKhoan' => 'sinhvien_demo'],
            [
                'MatKhauHash' => Hash::make('Student@123456'),
                'MSSV' => '23520001',
                'HoTen' => 'Trần Minh Sinh Viên',
                'Email' => 'student@uniclub.edu.vn',
                'SDT' => '0904445566',
                'NgaySinh' => '2005-07-20',
                'Khoa' => 'Khoa Hệ thống Thông tin',
                'Nganh' => 'Hệ thống Thông tin',
                'KhoaHoc' => 'K2023',
                'VaiTro' => NguoiDungVaiTro::USER,
                'QuyenAdmin' => null,
                'TrangThai' => NguoiDungTrangThai::HOAT_DONG,
            ],
        );

        $techClubCatId = DanhMucCLB::query()
            ->where('TenDanhMuc', 'Học thuật & Công nghệ')
            ->value('MaDanhMucCLB');
        $workshopCatId = DanhMucSuKien::query()
            ->where('TenDanhMuc', 'Hội thảo & Workshop')
            ->value('MaDanhMucSuKien');

        $activeClub = CauLacBo::query()->firstOrCreate(
            ['TenCLB' => 'Câu lạc bộ Kỹ thuật Phần mềm CampusHub'],
            [
                'MoTa' => 'Cộng đồng sinh viên đam mê phát triển phần mềm, Web, AI và kiểm thử tự động.',
                'Email' => 'seclub@uniclub.edu.vn',
                'SDT' => '0908889999',
                'TrangThai' => CauLacBoTrangThai::DANG_HOAT_DONG,
                'MaDanhMucCLB' => $techClubCatId,
                'MaNguoiDuyet' => $admin->MaNguoiDung,
                'NgayDuyet' => now(),
            ],
        );

        CauLacBo::query()->firstOrCreate(
            ['TenCLB' => 'Câu lạc bộ An toàn Thông tin'],
            [
                'MoTa' => 'CLB nghiên cứu bảo mật hệ thống, CTF và kiểm thử xâm nhập.',
                'Email' => 'secclub@uniclub.edu.vn',
                'SDT' => '0907778888',
                'TrangThai' => CauLacBoTrangThai::CHO_DUYET,
                'MaDanhMucCLB' => $techClubCatId,
            ],
        );

        ThanhVienCLB::query()->firstOrCreate(
            [
                'MaCLB' => $activeClub->MaCLB,
                'MaNguoiDung' => $clubManager->MaNguoiDung,
            ],
            [
                'ChucVu' => 'CHU_NHIEM',
                'NgayThamGia' => now()->subMonths(6),
                'TrangThai' => ThanhVienTrangThai::DANG_HOAT_DONG,
            ],
        );

        $techDept = Ban::query()->firstOrCreate(
            [
                'MaCLB' => $activeClub->MaCLB,
                'TenBan' => 'Ban Chuyên môn',
            ],
            [
                'MoTa' => 'Phụ trách xây dựng nội dung học thuật, workshop và dự án phần mềm.',
            ],
        );

        $mediaDept = Ban::query()->firstOrCreate(
            [
                'MaCLB' => $activeClub->MaCLB,
                'TenBan' => 'Ban Truyền thông & Sự kiện',
            ],
            [
                'MoTa' => 'Phụ trách truyền thông, thiết kế ấn phẩm và tổ chức sự kiện CLB.',
            ],
        );

        $publicEvent = SuKien::query()->firstOrCreate(
            [
                'MaCLB' => $activeClub->MaCLB,
                'TenSuKien' => 'Workshop Laravel 11 & Bảo mật Ứng dụng Web',
            ],
            [
                'MoTa' => 'Buổi chia sẻ thực chiến kiến trúc Laravel, kiểm thử tự động PHPUnit và phòng chống lỗ hổng OWASP.',
                'DiaDiem' => 'Hội trường E',
                'SoLuongToiDa' => 120,
                'ThoiGianMoDangKy' => now()->subDays(2),
                'ThoiGianDongDangKy' => now()->addDays(5),
                'ThoiGianBatDau' => now()->addDays(6),
                'ThoiGianKetThuc' => now()->addDays(6)->addHours(3),
                'LoaiSuKien' => SuKienLoai::CONG_KHAI,
                'MaDanhMucSuKien' => $workshopCatId,
                'TrangThaiKiemDuyet' => SuKienKiemDuyet::DA_DUYET,
                'MaNguoiKiemDuyet' => $admin->MaNguoiDung,
                'NgayKiemDuyet' => now(),
                'QRCheckInSecret' => Str::random(40),
                'TrangThaiCheckIn' => true,
            ],
        );

        SuKien::query()->firstOrCreate(
            [
                'MaCLB' => $activeClub->MaCLB,
                'TenSuKien' => 'Sinh hoạt Nội bộ: Code Review & Clean Architecture',
            ],
            [
                'MoTa' => 'Buổi sinh hoạt chuyên môn định kỳ dành riêng cho thành viên CLB.',
                'DiaDiem' => 'Phòng B304',
                'SoLuongToiDa' => 40,
                'ThoiGianMoDangKy' => now()->subDay(),
                'ThoiGianDongDangKy' => now()->addDays(4),
                'ThoiGianBatDau' => now()->addDays(5),
                'ThoiGianKetThuc' => now()->addDays(5)->addHours(2),
                'LoaiSuKien' => SuKienLoai::NOI_BO,
                'PhanLoaiNoiBo' => SuKienPhanLoaiNoiBo::SINH_HOAT_DINH_KY,
                'MaDanhMucSuKien' => $workshopCatId,
                'TrangThaiKiemDuyet' => SuKienKiemDuyet::DA_DUYET,
                'MaNguoiKiemDuyet' => $admin->MaNguoiDung,
                'NgayKiemDuyet' => now(),
                'QRCheckInSecret' => Str::random(40),
                'TrangThaiCheckIn' => false,
            ],
        );

        DangKy::query()->firstOrCreate(
            [
                'MaNguoiDung' => $student->MaNguoiDung,
                'MaSuKien' => $publicEvent->MaSuKien,
            ],
            [
                'TrangThai' => TrangThaiDangKy::DA_XAC_NHAN,
                'NgayDangKy' => now()->subHour(),
                'MaQRToken' => (string) Str::uuid(),
            ],
        );

        $campaign = DotTuyenThanhVien::query()->firstOrCreate(
            [
                'MaCLB' => $activeClub->MaCLB,
                'TenDotTuyen' => 'Đợt tuyển Thành viên & Cộng tác viên Gen 2026',
            ],
            [
                'MoTa' => 'Tìm kiếm sinh viên yêu thích công nghệ, truyền thông và tổ chức sự kiện đồng hành cùng CLB.',
                'DoiTuong' => 'Toàn bộ sinh viên đang theo học tại trường',
                'DiaDiemPhongVan' => 'Phòng B202',
                'NgayBatDau' => now()->subDays(3),
                'NgayKetThuc' => now()->addDays(14),
                'NgayPhongVan' => now()->addDays(16),
                'NgayCongBoKetQua' => now()->addDays(20),
                'LaBanNhap' => false,
                'TrangThai' => DotTuyenTrangThai::DANG_TUYEN,
            ],
        );

        $devPosition = ViTriTuyen::query()->firstOrCreate(
            [
                'MaDotTuyen' => $campaign->MaDotTuyen,
                'TenViTri' => 'Thành viên Phát triển Phần mềm',
            ],
            [
                'Mota' => 'Tham gia xây dựng các dự án Web/App và hỗ trợ chuyên môn workshop.',
                'SoLuong' => 10,
                'MaBan' => $techDept->MaBan,
            ],
        );

        ViTriTuyen::query()->firstOrCreate(
            [
                'MaDotTuyen' => $campaign->MaDotTuyen,
                'TenViTri' => 'Cộng tác viên Truyền thông & Thiết kế',
            ],
            [
                'Mota' => 'Sáng tạo nội dung fanpage, chụp ảnh và truyền thông sự kiện.',
                'SoLuong' => 6,
                'MaBan' => $mediaDept->MaBan,
            ],
        );

        DonUngTuyen::query()->firstOrCreate(
            [
                'MaViTri' => $devPosition->MaViTri,
                'MaNguoiUngTuyen' => $student->MaNguoiDung,
            ],
            [
                'NoiDung' => 'Em mong muốn học hỏi quy trình phát triển phần mềm thực tế và đóng góp cho CLB.',
                'TrangThai' => DonUngTrangThai::CHO_XY_LY,
                'NgayNopDon' => now()->subMinutes(30),
                'NgayCapNhat' => now()->subMinutes(30),
            ],
        );
    }
}
