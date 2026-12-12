<?php

namespace App\Enums;

enum SuKienKiemDuyet: string
{
    case DA_DUYET = 'DA_DUYET';
    case CHO_DUYET = 'CHO_DUYET';
    case DA_AN = 'DA_AN';
    case DA_HUY = 'DA_HUY';

    public function label(): string
    {
        return match ($this) {
            self::DA_DUYET => 'Đã duyệt / Hiển thị',
            self::CHO_DUYET => 'Chờ kiểm duyệt',
            self::DA_AN => 'Đã ẩn',
            self::DA_HUY => 'Đã hủy (vi phạm)',
        };
    }

    public function isVisibleToStudents(): bool
    {
        return $this === self::DA_DUYET;
    }

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::DA_DUYET->value => 'Đã duyệt / Hiển thị',
            self::CHO_DUYET->value => 'Chờ kiểm duyệt',
            self::DA_AN->value => 'Đã ẩn',
            self::DA_HUY->value => 'Đã hủy (vi phạm)',
        ];
    }
}
