<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DanhMucCLB extends Model
{
    protected $table = 'danh_muc_c_l_b_s';

    protected $primaryKey = 'MaDanhMucCLB';

    protected $fillable = [
        'TenDanhMuc',
        'MoTa',
        'ThuTu',
        'DangHoatDong',
    ];

    protected function casts(): array
    {
        return [
            'ThuTu' => 'integer',
            'DangHoatDong' => 'boolean',
        ];
    }

    public function cauLacBos(): HasMany
    {
        return $this->hasMany(CauLacBo::class, 'MaDanhMucCLB', 'MaDanhMucCLB');
    }
}
