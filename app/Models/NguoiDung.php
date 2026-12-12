<?php

namespace App\Models;

use App\Enums\AdminQuyen;
use App\Enums\NguoiDungTrangThai;
use App\Enums\NguoiDungVaiTro;
use App\Traits\NormalizesStorageUrls;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class NguoiDung extends Authenticatable
{
    use NormalizesStorageUrls, Notifiable;

    protected $table = 'nguoi_dungs';

    protected $primaryKey = 'MaNguoiDung';

    public $timestamps = false;

    protected $fillable = [
        'TenTaiKhoan',
        'MatKhauHash',
        'MSSV',
        'HoTen',
        'SDT',
        'Email',
        'NgaySinh',
        'URLAnhDaiDien',
        'Khoa',
        'Nganh',
        'KhoaHoc',
        'VaiTro',
        'QuyenAdmin',
        'TrangThai',
    ];

    protected $hidden = ['MatKhauHash'];

    protected function casts(): array
    {
        return [
            'NgaySinh' => 'date',
            'VaiTro' => NguoiDungVaiTro::class,
            'QuyenAdmin' => 'array',
            'TrangThai' => NguoiDungTrangThai::class,
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'MatKhauHash';
    }

    public function getAuthPassword(): string
    {
        return $this->MatKhauHash;
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(ThanhVienCLB::class, 'MaNguoiDung', 'MaNguoiDung');
    }

    public function clubs(): BelongsToMany
    {
        return $this->belongsToMany(
            CauLacBo::class,
            'thanh_vien_c_l_b_s',
            'MaNguoiDung',
            'MaCLB',
            'MaNguoiDung',
            'MaCLB',
        )->withPivot(['MaThanhVien', 'ChucVu', 'NgayThamGia', 'TrangThai'])->withTimestamps();
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(DangKy::class, 'MaNguoiDung', 'MaNguoiDung');
    }

    public function isAdmin(): bool
    {
        return $this->VaiTro === NguoiDungVaiTro::ADMIN;
    }

    public function isActive(): bool
    {
        return $this->TrangThai === NguoiDungTrangThai::HOAT_DONG;
    }

    public function hasAdminPermission(AdminQuyen|string $permission): bool
    {
        if (! $this->isAdmin()) {
            return false;
        }

        if ($this->QuyenAdmin === null) {
            return true;
        }

        $permissionKey = $permission instanceof AdminQuyen ? $permission->value : $permission;

        return in_array($permissionKey, $this->QuyenAdmin, true);
    }

    public function defaultAdminRoute(): string
    {
        $map = [
            AdminQuyen::DASHBOARD->value => 'admin.dashboard',
            AdminQuyen::ACCOUNTS->value => 'admin.accounts.index',
            AdminQuyen::PERMISSIONS->value => 'admin.accounts.index',
            AdminQuyen::CLUBS->value => 'admin.clubs.index',
            AdminQuyen::EVENTS->value => 'admin.events.index',
            AdminQuyen::CATEGORIES->value => 'admin.categories.index',
        ];

        foreach ($map as $permission => $routeName) {
            if ($this->hasAdminPermission($permission)) {
                return route($routeName);
            }
        }

        return route('home');
    }

    public function getURLAnhDaiDienAttribute(?string $value): ?string
    {
        return self::normalizeStorageUrl($value);
    }

    public function setURLAnhDaiDienAttribute(?string $value): void
    {
        $this->attributes['URLAnhDaiDien'] = self::normalizeStorageUrl($value);
    }
}
