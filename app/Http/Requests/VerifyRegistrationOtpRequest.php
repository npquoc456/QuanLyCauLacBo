<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifyRegistrationOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'Email' => ['required', 'email', 'max:255'],
            'otp'   => ['required', 'string', 'digits:6'],
        ];
    }

    public function messages(): array
    {
        return [
            'Email.required' => 'Vui lòng nhập email đã đăng ký.',
            'Email.email'    => 'Email không hợp lệ.',
            'otp.required'   => 'Vui lòng nhập mã xác minh.',
            'otp.digits'     => 'Mã xác minh phải gồm 6 chữ số.',
        ];
    }
}