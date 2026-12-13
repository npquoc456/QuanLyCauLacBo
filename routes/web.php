<?php

use App\Http\Controllers\Admin\AdminAccountController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminClubController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminEventController;
use App\Http\Controllers\AuthPageController;
use App\Http\Controllers\CauLacBoController;
use App\Http\Controllers\DotTuyenController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SuKienController;
use App\Http\Controllers\VerifyOtpPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/dang-nhap', [AuthPageController::class, 'login'])->name('login');
Route::get('/dang-ky', [AuthPageController::class, 'register'])->name('register');
Route::get('/quen-mat-khau', [AuthPageController::class, 'showForgotPassword'])->name('password.request');
Route::get('/dat-lai-mat-khau', [AuthPageController::class, 'showResetPassword'])->name('password.reset');

// Tuyến đường fallback phục vụ tệp storage khi symlink bị lỗi trên môi trường triển khai
Route::get('/storage/{path}', function (string $path) {
    $basePath = realpath(storage_path('app/public'));
    $fullPath = realpath(storage_path('app/public/'.$path));

    if (
        $basePath === false
        || $fullPath === false
        || ! str_starts_with($fullPath, $basePath.DIRECTORY_SEPARATOR)
        || ! is_file($fullPath)
    ) {
        abort(404);
    }

    return response()->file($fullPath, [
        'Cache-Control' => 'public, max-age=86400',
        'Access-Control-Allow-Origin' => '*',
    ]);
})->where('path', '.*')->name('storage.fallback');

Route::middleware('auth')->group(function () {
    Route::get('/cai-dat', [AuthPageController::class, 'settings'])->name('settings');
    Route::put('/cai-dat', [AuthPageController::class, 'updateSettings'])->name('settings.update');
    Route::post('/dang-xuat', [AuthPageController::class, 'logout'])->name('logout');

    Route::get('caulacbo/{caulacbo}/thanh-vien', [CauLacBoController::class, 'members'])
        ->whereNumber('caulacbo')
        ->name('caulacbo.members');

    Route::patch('caulacbo/{caulacbo}/thanh-vien/{thanhVien}', [CauLacBoController::class, 'updateMember'])
        ->whereNumber('caulacbo')
        ->whereNumber('thanhVien')
        ->name('caulacbo.members.update');

    Route::delete('caulacbo/{caulacbo}/thanh-vien/{thanhVien}', [CauLacBoController::class, 'destroyMember'])
        ->whereNumber('caulacbo')
        ->whereNumber('thanhVien')
        ->name('caulacbo.members.destroy');

    Route::post('caulacbo/{caulacbo}/thanh-vien/{thanhVien}/roi', [CauLacBoController::class, 'requestLeave'])
        ->whereNumber('caulacbo')
        ->whereNumber('thanhVien')
        ->name('caulacbo.members.requestLeave');

    Route::post('caulacbo/{caulacbo}/thanh-vien/{thanhVien}/duyet-roi', [CauLacBoController::class, 'approveLeave'])
        ->whereNumber('caulacbo')
        ->whereNumber('thanhVien')
        ->name('caulacbo.members.approveLeave');

    Route::post('caulacbo/{caulacbo}/thanh-vien/{thanhVien}/tu-choi-roi', [CauLacBoController::class, 'rejectLeave'])
        ->whereNumber('caulacbo')
        ->whereNumber('thanhVien')
        ->name('caulacbo.members.rejectLeave');

    Route::get('caulacbo/{caulacbo}/dot-tuyen', [DotTuyenController::class, 'index'])
        ->whereNumber('caulacbo')
        ->name('caulacbo.recruitments.index');
    Route::get('caulacbo/{caulacbo}/dot-tuyen/tao', [DotTuyenController::class, 'create'])
        ->whereNumber('caulacbo')
        ->name('caulacbo.recruitments.create');
    Route::post('caulacbo/{caulacbo}/dot-tuyen', [DotTuyenController::class, 'store'])
        ->whereNumber('caulacbo')
        ->name('caulacbo.recruitments.store');
    Route::get('caulacbo/{caulacbo}/dot-tuyen/{dotTuyen}/sua', [DotTuyenController::class, 'edit'])
        ->whereNumber('caulacbo')
        ->whereNumber('dotTuyen')
        ->name('caulacbo.recruitments.edit');
    Route::put('caulacbo/{caulacbo}/dot-tuyen/{dotTuyen}', [DotTuyenController::class, 'update'])
        ->whereNumber('caulacbo')
        ->whereNumber('dotTuyen')
        ->name('caulacbo.recruitments.update');
    Route::delete('caulacbo/{caulacbo}/dot-tuyen/{dotTuyen}', [DotTuyenController::class, 'destroy'])
        ->whereNumber('caulacbo')
        ->whereNumber('dotTuyen')
        ->name('caulacbo.recruitments.destroy');
    Route::get('caulacbo/{caulacbo}/dot-tuyen/{dotTuyen}/don-ung-tuyen', [DotTuyenController::class, 'applications'])
        ->whereNumber('caulacbo')
        ->whereNumber('dotTuyen')
        ->name('caulacbo.recruitments.applications');
    Route::get('caulacbo/{caulacbo}/don-ung-tuyen/{donUngTuyen}', [DotTuyenController::class, 'application'])
        ->whereNumber('caulacbo')
        ->whereNumber('donUngTuyen')
        ->name('caulacbo.recruitments.application');
    Route::patch('caulacbo/{caulacbo}/don-ung-tuyen/{donUngTuyen}', [DotTuyenController::class, 'review'])
        ->whereNumber('caulacbo')
        ->whereNumber('donUngTuyen')
        ->name('caulacbo.recruitments.review');
    Route::get('caulacbo/{caulacbo}/don-ung-tuyen/{donUngTuyen}/ho-so', [DotTuyenController::class, 'resume'])
        ->whereNumber('caulacbo')
        ->whereNumber('donUngTuyen')
        ->name('caulacbo.recruitments.resume');
    Route::post('dot-tuyen/{dotTuyen}/ung-tuyen', [DotTuyenController::class, 'apply'])
        ->whereNumber('dotTuyen')
        ->name('dot-tuyen.apply');

    Route::get('dot-tuyen/{dotTuyen}', [DotTuyenController::class, 'show'])
        ->whereNumber('dotTuyen')
        ->name('dot-tuyen.show');

    Route::resource('caulacbo', CauLacBoController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->whereNumber('caulacbo');

    Route::post('sukien/bulk', [SuKienController::class, 'bulk'])->name('sukien.bulk');
    Route::get('sukien/{id}/diem-danh', [SuKienController::class, 'attendance'])->whereNumber('id')->name('sukien.attendance');
    Route::get('sukien/{id}/diem-danh/du-lieu', [SuKienController::class, 'attendanceData'])->whereNumber('id')->name('sukien.attendance.data');
    Route::post('sukien/{id}/diem-danh/toggle', [SuKienController::class, 'toggleCheckIn'])->whereNumber('id')->name('sukien.attendance.toggle');
    Route::post('sukien/{id}/diem-danh/tao-lai-qr', [SuKienController::class, 'regenerateQr'])->whereNumber('id')->name('sukien.attendance.regenerate');
    Route::post('sukien/{id}/diem-danh/{maDangKy}/thu-cong', [SuKienController::class, 'manualCheckIn'])->whereNumber(['id', 'maDangKy'])->name('sukien.attendance.manual');
    Route::get('diem-danh/qr/{id}/{token}/thong-tin', [SuKienController::class, 'qrPreview'])->whereNumber('id')->name('sukien.qr.preview');
    Route::post('diem-danh/qr/{id}/{token}/xac-nhan', [SuKienController::class, 'confirmQrCheckIn'])->whereNumber('id')->name('sukien.qr.confirm');
    Route::get('diem-danh/qr/{id}/{token}', [SuKienController::class, 'qrCheckIn'])->whereNumber('id')->name('sukien.qr.checkin');
    Route::get('tu-quet-qr', [SuKienController::class, 'qrScanner'])->name('qr.scanner');
    Route::post('tu-quet-qr/tra-cuu-ma', [SuKienController::class, 'resolveQrCode'])
        ->middleware('throttle:30,1')
        ->name('qr.resolve-code');
    Route::get('sukien/{id}', [SuKienController::class, 'show'])->whereNumber('id')->name('sukien.show');
    Route::resource('sukien', SuKienController::class)->except('show');

    Route::prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/', [AdminDashboardController::class, 'index'])
            ->middleware('admin:dashboard')
            ->name('dashboard');

        Route::get('/tai-khoan', [AdminAccountController::class, 'index'])
            ->middleware('admin:accounts|permissions')
            ->name('accounts.index');
        Route::patch('/tai-khoan/{nguoiDung}/trang-thai', [AdminAccountController::class, 'updateStatus'])
            ->whereNumber('nguoiDung')
            ->middleware('admin:accounts')
            ->name('accounts.status');
        Route::patch('/tai-khoan/{nguoiDung}/phan-quyen', [AdminAccountController::class, 'updatePermissions'])
            ->whereNumber('nguoiDung')
            ->middleware('admin:permissions')
            ->name('accounts.permissions');

        Route::get('/cau-lac-bo', [AdminClubController::class, 'index'])
            ->middleware('admin:clubs')
            ->name('clubs.index');
        Route::patch('/cau-lac-bo/{cauLacBo}/kiem-duyet', [AdminClubController::class, 'moderate'])
            ->whereNumber('cauLacBo')
            ->middleware('admin:clubs')
            ->name('clubs.moderate');

        Route::get('/su-kien', [AdminEventController::class, 'index'])
            ->middleware('admin:events')
            ->name('events.index');
        Route::get('/su-kien/{suKien}', [AdminEventController::class, 'show'])
            ->whereNumber('suKien')
            ->middleware('admin:events')
            ->name('events.show');
        Route::patch('/su-kien/{suKien}/kiem-duyet', [AdminEventController::class, 'moderate'])
            ->whereNumber('suKien')
            ->middleware('admin:events')
            ->name('events.moderate');

        Route::get('/danh-muc', [AdminCategoryController::class, 'index'])
            ->middleware('admin:categories')
            ->name('categories.index');
        Route::post('/danh-muc', [AdminCategoryController::class, 'store'])
            ->middleware('admin:categories')
            ->name('categories.store');
        Route::put('/danh-muc/{type}/{id}', [AdminCategoryController::class, 'update'])
            ->whereIn('type', ['club_types', 'event_types', 'shared'])
            ->whereNumber('id')
            ->middleware('admin:categories')
            ->name('categories.update');
        Route::patch('/danh-muc/{type}/{id}/trang-thai', [AdminCategoryController::class, 'toggle'])
            ->whereIn('type', ['club_types', 'event_types', 'shared'])
            ->whereNumber('id')
            ->middleware('admin:categories')
            ->name('categories.toggle');
        Route::delete('/danh-muc/{type}/{id}', [AdminCategoryController::class, 'destroy'])
            ->whereIn('type', ['club_types', 'event_types', 'shared'])
            ->whereNumber('id')
            ->middleware('admin:categories')
            ->name('categories.destroy');
    });
});

Route::middleware('guest')->group(function () {
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('google.login');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('google.callback');
    Route::get('/auth/google/hoan-tat', [GoogleAuthController::class, 'showComplete'])->name('google.complete');
    Route::post('/auth/google/hoan-tat', [GoogleAuthController::class, 'complete'])->name('google.complete.submit');
});

Route::get('/xac-minh-email', [VerifyOtpPageController::class, 'show'])->name('verify-otp');
