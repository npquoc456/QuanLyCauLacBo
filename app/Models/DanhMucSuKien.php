<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DanhMucSuKien extends Model
{
    protected $table = 'danh_muc_su_kiens';

    protected $primaryKey = 'MaDanhMucSuKien';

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

    public function suKiens(): HasMany
    {
        return $this->hasMany(SuKien::class, 'MaDanhMucSuKien', 'MaDanhMucSuKien');
    }
}
