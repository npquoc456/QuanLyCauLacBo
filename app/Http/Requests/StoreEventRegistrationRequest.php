<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreEventRegistrationRequest extends FormRequest
{
    /**
     * Đặt tên error bag riêng để không xung đột lỗi với form ứng tuyển CLB trên cùng trang.
     */
    protected $errorBag = 'eventRegister';

    /**
     * Chỉ người dùng đã đăng nhập mới được gửi yêu cầu đăng ký sự kiện.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Quy tắc kiểm tra dữ liệu form đăng ký sự kiện.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'event_id' => ['nullable', 'integer', 'min:1'],
            'SDT' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'Khoa' => ['required', 'string', 'max:255'],
            'Nganh' => ['nullable', 'string', 'max:255'],
            'KhoaHoc' => ['nullable', 'string', 'max:50'],
            'DongYNoiQuy' => ['accepted'],
        ];
    }

    /**
     * Thông báo lỗi tiếng Việt hiển thị trên form Bootstrap 5.3.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'SDT.required' => 'Vui lòng nhập số điện thoại liên hệ.',
            'SDT.max' => 'Số điện thoại không được vượt quá 30 ký tự.',
            'SDT.regex' => 'Số điện thoại chỉ gồm chữ số (8–20 ký tự) và các ký tự +, -, khoảng trắng.',
            'Khoa.required' => 'Vui lòng nhập tên Khoa của bạn.',
            'Khoa.max' => 'Tên Khoa không được vượt quá 255 ký tự.',
            'Nganh.max' => 'Tên Ngành không được vượt quá 255 ký tự.',
            'KhoaHoc.max' => 'Khóa học không được vượt quá 50 ký tự.',
            'DongYNoiQuy.accepted' => 'Bạn cần xác nhận thông tin chính xác và cam kết tham gia sự kiện.',
        ];
    }
}
