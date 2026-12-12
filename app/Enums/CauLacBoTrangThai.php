<?php

namespace App\Enums;

enum CauLacBoTrangThai: string
{
    case CHO_DUYET = 'CHO_DUYET';             // Chờ duyệt
    case DANG_HOAT_DONG = 'DANG_HOAT_DONG';   // Đang hoạt động
    case HOAT_DONG = 'HOAT_DONG';             // Đang hoạt động
    case SAP_DIEN_RA = 'SAP_DIEN_RA';         // Sắp diễn ra
    case TAM_DUNG = 'TAM_DUNG';               // Tạm dừng
    case BI_KHOA = 'BI_KHOA';                 // Bị khóa
    case NGUNG_HOAT_DONG = 'NGUNG_HOAT_DONG'; // Ngừng hoạt động
    case TU_CHOI = 'TU_CHOI';                 // Từ chối

    public function label(): string
    {
        return match ($this) {
            self::CHO_DUYET => 'Chờ duyệt',
            self::DANG_HOAT_DONG, self::HOAT_DONG => 'Đang hoạt động',
            self::SAP_DIEN_RA => 'Sắp diễn ra',
            self::TAM_DUNG => 'Tạm dừng',
            self::BI_KHOA => 'Bị khóa',
            self::NGUNG_HOAT_DONG => 'Ngừng hoạt động',
            self::TU_CHOI => 'Từ chối',
        };
    }

    public function isOperating(): bool
    {
        return in_array($this, [
            self::DANG_HOAT_DONG,
            self::HOAT_DONG,
            self::SAP_DIEN_RA,
        ], true);
    }

    public static function labels(): array
    {
        return [
            self::CHO_DUYET->value => 'Chờ duyệt',
            self::DANG_HOAT_DONG->value => 'Đang hoạt động',
            self::HOAT_DONG->value => 'Đang hoạt động',
            self::SAP_DIEN_RA->value => 'Sắp diễn ra',
            self::TAM_DUNG->value => 'Tạm dừng',
            self::BI_KHOA->value => 'Bị khóa',
            self::NGUNG_HOAT_DONG->value => 'Ngừng hoạt động',
            self::TU_CHOI->value => 'Từ chối',
        ];
    }
}
