<?php

namespace App\Enums;

enum DanhMucDungChungNhom: string
{
    case KHOA = 'KHOA';
    case NGANH = 'NGANH';
    case KHOA_HOC = 'KHOA_HOC';
    case DIA_DIEM = 'DIA_DIEM';
    case CHUC_VU_CLB = 'CHUC_VU_CLB';
    case KHAC = 'KHAC';

    public function label(): string
    {
        return match ($this) {
            self::KHOA => 'Khoa / Đơn vị',
            self::NGANH => 'Ngành đào tạo',
            self::KHOA_HOC => 'Khóa học / Niên khóa',
            self::DIA_DIEM => 'Địa điểm tổ chức',
            self::CHUC_VU_CLB => 'Chức vụ CLB mẫu',
            self::KHAC => 'Danh mục khác',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        $result = [];
        foreach (self::cases() as $case) {
            $result[$case->value] = $case->label();
        }

        return $result;
    }
}
