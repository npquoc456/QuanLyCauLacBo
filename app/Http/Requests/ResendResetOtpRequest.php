<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResendResetOtpRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return ['Email' => ['required', 'email', 'max:255']];
    }
}