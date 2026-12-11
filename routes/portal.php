<?php

use App\Http\Controllers\RegistrationPortalController;
use Illuminate\Support\Facades\Route;

// Trang Cổng Đăng ký Hoạt động & Sự kiện (xem công khai danh sách đang mở)
Route::get('/cong-dang-ky', [RegistrationPortalController::class, 'index'])
    ->name('portal.index');

// Các thao tác gửi form đăng ký / hủy đăng ký bắt buộc đăng nhập
Route::middleware('auth')->group(function (): void {
    Route::post('/cong-dang-ky/su-kien/{suKien}/dang-ky', [RegistrationPortalController::class, 'registerEvent'])
        ->whereNumber('suKien')
        ->name('portal.events.register');

    Route::delete('/cong-dang-ky/su-kien/{suKien}/huy-dang-ky', [RegistrationPortalController::class, 'cancelEvent'])
        ->whereNumber('suKien')
        ->name('portal.events.cancel');
});
