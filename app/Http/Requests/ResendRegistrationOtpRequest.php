<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResendRegistrationOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'Email' => ['required', 'email', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'Email.required' => 'Vui lòng nhập email đã đăng ký.',
            'Email.email'    => 'Email không hợp lệ.',
        ];
    }
}