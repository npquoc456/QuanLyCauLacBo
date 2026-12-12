<?php

namespace App\Models;

use App\Enums\DanhMucDungChungNhom;
use Illuminate\Database\Eloquent\Model;

class DanhMucDungChung extends Model
{
    protected $table = 'danh_muc_dung_chungs';

    protected $primaryKey = 'MaDanhMuc';

    protected $fillable = [
        'NhomDanhMuc',
        'TenMuc',
        'MaGiaTri',
        'MoTa',
        'ThuTu',
        'DangHoatDong',
    ];

    protected function casts(): array
    {
        return [
            'NhomDanhMuc' => DanhMucDungChungNhom::class,
            'ThuTu' => 'integer',
            'DangHoatDong' => 'boolean',
        ];
    }
}
