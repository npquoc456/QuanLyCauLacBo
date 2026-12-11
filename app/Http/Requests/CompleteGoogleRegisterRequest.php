<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompleteGoogleRegisterRequest extends FormRequest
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
            'HoTen'    => ['required', 'string', 'max:255'],
            'MSSV'     => [
                'required', 'string', 'max:20',
                Rule::unique('nguoi_dungs', 'MSSV'),
            ],
            'NgaySinh' => ['required', 'date', 'before:today'],
            'SDT'      => ['nullable', 'string', 'max:30'],
            'Khoa'     => ['nullable', 'string', 'max:255'],
            'Nganh'    => ['nullable', 'string', 'max:255'],
            'KhoaHoc'  => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'HoTen.required'     => 'Vui lòng nhập họ và tên.',
            'MSSV.unique'        => 'Mã số sinh viên này đã tồn tại.',
            'MSSV.required'      => 'Vui lòng nhập MSSV.',
            'NgaySinh.required'  => 'Vui lòng nhập ngày sinh.',
            'NgaySinh.before'    => 'Ngày sinh phải trước hôm nay.',
            'password.min'       => 'Mật khẩu phải có ít nhất 8 ký tự.',
            'password.confirmed' => 'Mật khẩu xác nhận chưa khớp.',
        ];
    }
}