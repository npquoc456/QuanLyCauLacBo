<?php

namespace App\Enums;

enum AdminQuyen: string
{
    case DASHBOARD = 'dashboard';
    case ACCOUNTS = 'accounts';
    case PERMISSIONS = 'permissions';
    case CLUBS = 'clubs';
    case EVENTS = 'events';
    case CATEGORIES = 'categories';

    public function label(): string
    {
        return match ($this) {
            self::DASHBOARD => 'Xem Dashboard thống kê hệ thống',
            self::ACCOUNTS => 'Quản lý tài khoản (xem, tìm kiếm, khóa/mở khóa)',
            self::PERMISSIONS => 'Phân quyền tài khoản Admin khác',
            self::CLUBS => 'Quản lý CLB (xem, duyệt, khóa/ngừng hoạt động)',
            self::EVENTS => 'Kiểm duyệt sự kiện (xem, duyệt, ẩn/hủy vi phạm)',
            self::CATEGORIES => 'Quản lý loại CLB, loại sự kiện & danh mục dùng chung',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function allValues(): array
    {
        return array_map(
            static fn (self $case): string => $case->value,
            self::cases(),
        );
    }
}
