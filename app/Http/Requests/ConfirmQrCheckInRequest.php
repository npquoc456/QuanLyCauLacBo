<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmQrCheckInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'HoTen' => ['required', 'string', 'max:255'],
            'MSSV' => ['required', 'string', 'max:20'],
            'Email' => ['required', 'email', 'max:255'],
            'SDT' => ['nullable', 'string', 'max:30'],
            'Khoa' => ['nullable', 'string', 'max:255'],
            'Nganh' => ['nullable', 'string', 'max:255'],
            'KhoaHoc' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'HoTen.required' => 'Vui lòng nhập họ và tên để xác nhận.',
            'MSSV.required' => 'Vui lòng nhập MSSV để xác nhận.',
            'Email.required' => 'Vui lòng nhập email để xác nhận.',
            'Email.email' => 'Email xác nhận không đúng định dạng.',
        ];
    }
}

