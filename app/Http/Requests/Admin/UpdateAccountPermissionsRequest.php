<?php

namespace App\Http\Requests\Admin;

use App\Enums\AdminQuyen;
use App\Enums\NguoiDungVaiTro;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccountPermissionsRequest extends FormRequest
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
        return [
            'VaiTro' => ['required', Rule::enum(NguoiDungVaiTro::class)],
            'permission_mode' => ['nullable', 'in:full,custom'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(AdminQuyen::allValues())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'VaiTro.required' => 'Vui lòng chọn vai trò cho tài khoản.',
        ];
    }
}
