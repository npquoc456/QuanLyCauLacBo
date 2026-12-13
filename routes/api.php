<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\CauLacBoApiController;
use App\Http\Controllers\Api\PasswordResetApiController;
use App\Http\Controllers\Api\SuKienApiController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->prefix('auth')->name('api.auth.')->group(function () {
    Route::post('/register', [AuthApiController::class, 'register'])->name('register');
    Route::post('/verify-registration', [AuthApiController::class, 'verifyRegistration'])->name('verify-registration');
    Route::post('/resend-otp', [AuthApiController::class, 'resendOtp'])->name('resend-otp');

    Route::post('/forgot-password', [PasswordResetApiController::class, 'sendOtp'])->name('forgot-password');
    Route::post('/verify-reset-otp', [PasswordResetApiController::class, 'verifyOtp'])->name('verify-reset-otp');
    Route::post('/resend-reset-otp', [PasswordResetApiController::class, 'resendOtp'])->name('resend-reset-otp');
    Route::post('/reset-password', [PasswordResetApiController::class, 'reset'])->name('reset-password');

    Route::post('/login', [AuthApiController::class, 'login'])->name('login');
    Route::get('/me', [AuthApiController::class, 'me'])->name('me');
    Route::post('/logout', [AuthApiController::class, 'logout'])->name('logout');
});

Route::middleware('web')->group(function (): void {
    Route::apiResource('caulacbo', CauLacBoApiController::class)
        ->only(['index', 'show'])
        ->names('api.caulacbo');
    Route::apiResource('sukien', SuKienApiController::class)
        ->only(['index', 'show'])
        ->names('api.sukien');

    Route::middleware('auth')->group(function (): void {
        Route::apiResource('caulacbo', CauLacBoApiController::class)
            ->only(['store', 'update', 'destroy'])
            ->names('api.caulacbo');
        Route::apiResource('sukien', SuKienApiController::class)
            ->only(['store', 'update', 'destroy'])
            ->names('api.sukien');
    });
});
