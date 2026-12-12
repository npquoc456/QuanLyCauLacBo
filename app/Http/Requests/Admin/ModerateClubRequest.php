<?php

namespace App\Http\Requests\Admin;

use App\Enums\CauLacBoTrangThai;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ModerateClubRequest extends FormRequest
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
            'TrangThai' => ['required', Rule::enum(CauLacBoTrangThai::class)],
            'LyDoTrangThai' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
