<?php

namespace Database\Seeders;

use App\Enums\DanhMucDungChungNhom;
use App\Enums\NguoiDungTrangThai;
use App\Enums\NguoiDungVaiTro;
use App\Models\DanhMucCLB;
use App\Models\DanhMucDungChung;
use App\Models\DanhMucSuKien;
use App\Models\NguoiDung;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminAndCategorySeeder extends Seeder
{
    public function run(): void
    {
        if (! NguoiDung::query()->where('VaiTro', NguoiDungVaiTro::ADMIN->value)->exists()) {
            NguoiDung::query()->firstOrCreate(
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
        }

        $clubCategories = [
            ['TenDanhMuc' => 'Học thuật & Công nghệ', 'MoTa' => 'CLB lập trình, AI, nghiên cứu khoa học, an toàn thông tin.', 'ThuTu' => 1],
            ['TenDanhMuc' => 'Tình nguyện & Cộng đồng', 'MoTa' => 'Đội công tác xã hội, mùa hè xanh, thiện nguyện.', 'ThuTu' => 2],
            ['TenDanhMuc' => 'Văn nghệ & Nghệ thuật', 'MoTa' => 'CLB âm nhạc, nhảy, nhiếp ảnh, truyền thông sáng tạo.', 'ThuTu' => 3],
            ['TenDanhMuc' => 'Thể thao & Sức khỏe', 'MoTa' => 'CLB bóng đá, cầu lông, bóng rổ, chạy bộ, eSports.', 'ThuTu' => 4],
            ['TenDanhMuc' => 'Kỹ năng & Khởi nghiệp', 'MoTa' => 'CLB kỹ năng mềm, MC, tranh biện, khởi nghiệp sinh viên.', 'ThuTu' => 5],
            ['TenDanhMuc' => 'Ngôn ngữ & Giao lưu', 'MoTa' => 'CLB tiếng Anh, tiếng Nhật, giao lưu văn hóa quốc tế.', 'ThuTu' => 6],
        ];

        foreach ($clubCategories as $category) {
            DanhMucCLB::query()->firstOrCreate(
                ['TenDanhMuc' => $category['TenDanhMuc']],
                $category + ['DangHoatDong' => true],
            );
        }

        $eventCategories = [
            ['TenDanhMuc' => 'Hội thảo & Workshop', 'MoTa' => 'Chia sẻ chuyên môn, kỹ năng thực hành từ diễn giả và cựu sinh viên.', 'ThuTu' => 1],
            ['TenDanhMuc' => 'Cuộc thi học thuật', 'MoTa' => 'Hackathon, Olympic, đấu trường học thuật và sáng tạo.', 'ThuTu' => 2],
            ['TenDanhMuc' => 'Sinh hoạt CLB định kỳ', 'MoTa' => 'Họp mặt, đào tạo nội bộ và gắn kết thành viên CLB.', 'ThuTu' => 3],
            ['TenDanhMuc' => 'Hoạt động tình nguyện', 'MoTa' => 'Chiến dịch vì cộng đồng, hiến máu, bảo vệ môi trường.', 'ThuTu' => 4],
            ['TenDanhMuc' => 'Văn nghệ & Thể thao', 'MoTa' => 'Giải đấu thể thao, đêm nhạc, hội diễn sinh viên.', 'ThuTu' => 5],
            ['TenDanhMuc' => 'Tập huấn & Kỹ năng', 'MoTa' => 'Chương trình rèn luyện kỹ năng lãnh đạo, làm việc nhóm.', 'ThuTu' => 6],
        ];

        foreach ($eventCategories as $category) {
            DanhMucSuKien::query()->firstOrCreate(
                ['TenDanhMuc' => $category['TenDanhMuc']],
                $category + ['DangHoatDong' => true],
            );
        }

        $sharedItems = [
            [DanhMucDungChungNhom::KHOA, 'Khoa Hệ thống Thông tin', 'HTTT', 1],
            [DanhMucDungChungNhom::KHOA, 'Khoa Khoa học Máy tính', 'KHMT', 2],
            [DanhMucDungChungNhom::KHOA, 'Khoa Kỹ thuật Phần mềm', 'KTPM', 3],
            [DanhMucDungChungNhom::KHOA, 'Khoa Mạng máy tính & Truyền thông', 'MMT', 4],
            [DanhMucDungChungNhom::KHOA, 'Khoa Kỹ thuật Máy tính', 'KTMT', 5],
            [DanhMucDungChungNhom::KHOA, 'Khoa Khoa học & Kỹ thuật Thông tin', 'KHKTTT', 6],
            [DanhMucDungChungNhom::NGANH, 'Hệ thống Thông tin', 'HTTT', 1],
            [DanhMucDungChungNhom::NGANH, 'Thương mại điện tử', 'TMDT', 2],
            [DanhMucDungChungNhom::NGANH, 'Khoa học máy tính', 'KHMT', 3],
            [DanhMucDungChungNhom::NGANH, 'Kỹ thuật phần mềm', 'KTPM', 4],
            [DanhMucDungChungNhom::NGANH, 'An toàn thông tin', 'ATTT', 5],
            [DanhMucDungChungNhom::NGANH, 'Trí tuệ nhân tạo', 'TTNT', 6],
            [DanhMucDungChungNhom::KHOA_HOC, 'K2022', 'K17', 1],
            [DanhMucDungChungNhom::KHOA_HOC, 'K2023', 'K18', 2],
            [DanhMucDungChungNhom::KHOA_HOC, 'K2024', 'K19', 3],
            [DanhMucDungChungNhom::KHOA_HOC, 'K2025', 'K20', 4],
            [DanhMucDungChungNhom::KHOA_HOC, 'K2026', 'K21', 5],
            [DanhMucDungChungNhom::DIA_DIEM, 'Hội trường E', 'HT-E', 1],
            [DanhMucDungChungNhom::DIA_DIEM, 'Hội trường A', 'HT-A', 2],
            [DanhMucDungChungNhom::DIA_DIEM, 'Sân trường Khu A', 'SAN-A', 3],
            [DanhMucDungChungNhom::DIA_DIEM, 'Phòng họp trực tuyến Google Meet', 'ONLINE', 4],
            [DanhMucDungChungNhom::CHUC_VU_CLB, 'Chủ nhiệm', 'CHU_NHIEM', 1],
            [DanhMucDungChungNhom::CHUC_VU_CLB, 'Phó chủ nhiệm', 'PHO_CHU_NHIEM', 2],
            [DanhMucDungChungNhom::CHUC_VU_CLB, 'Trưởng ban', 'TRUONG_BAN', 3],
            [DanhMucDungChungNhom::CHUC_VU_CLB, 'Thành viên', 'THANH_VIEN', 4],
            [DanhMucDungChungNhom::CHUC_VU_CLB, 'Cộng tác viên', 'CONG_TAC_VIEN', 5],
        ];

        foreach ($sharedItems as [$group, $name, $code, $order]) {
            DanhMucDungChung::query()->firstOrCreate(
                ['NhomDanhMuc' => $group->value, 'TenMuc' => $name],
                [
                    'MaGiaTri' => $code,
                    'ThuTu' => $order,
                    'DangHoatDong' => true,
                ],
            );
        }
    }
}
