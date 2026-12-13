<?php

namespace App\Http\Requests\Admin;

use App\Enums\DanhMucDungChungNhom;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $routeType = $this->route('type');
        $isRouteBound = is_string($routeType) && $routeType !== '';

        $type = $isRouteBound
            ? $routeType
            : (string) $this->input('category_type', 'club_types');

        $categoryTypeRules = $isRouteBound
            ? ['sometimes', 'required', Rule::in([$routeType])]
            : ['required', 'in:club_types,event_types,shared'];

        if ($type === 'shared') {
            return [
                'category_type' => $categoryTypeRules,
                'NhomDanhMuc' => ['required', Rule::enum(DanhMucDungChungNhom::class)],
                'TenMuc' => ['required', 'string', 'max:255'],
                'MaGiaTri' => ['nullable', 'string', 'max:100'],
                'MoTa' => ['nullable', 'string', 'max:1000'],
                'ThuTu' => ['nullable', 'integer', 'min:0', 'max:9999'],
                'DangHoatDong' => ['nullable', 'boolean'],
            ];
        }

        return [
            'category_type' => $categoryTypeRules,
            'TenDanhMuc' => ['required', 'string', 'max:255'],
            'MoTa' => ['nullable', 'string', 'max:1000'],
            'ThuTu' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'DangHoatDong' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_type.in' => 'Loại danh mục gửi lên không khớp với đường dẫn cập nhật.',
            'TenDanhMuc.required' => 'Tên loại danh mục không được để trống.',
            'TenMuc.required' => 'Tên mục danh mục không được để trống.',
            'NhomDanhMuc.required' => 'Vui lòng chọn nhóm danh mục.',
        ];
    }
}
