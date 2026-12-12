<?php

namespace App\Http\Requests\Admin;

use App\Enums\SuKienKiemDuyet;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ModerateEventRequest extends FormRequest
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
            'TrangThaiKiemDuyet' => ['required', Rule::enum(SuKienKiemDuyet::class)],
            'LyDoKiemDuyet' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
