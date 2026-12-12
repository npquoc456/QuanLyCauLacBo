<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // Nạp riêng route phân hệ Cổng Đăng ký để tránh xung đột với routes/web.php
            Route::middleware('web')
                ->group(base_path('routes/portal.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Thêm dòng này để báo Laravel tin tưởng HTTPS từ máy chủ Render
        $middleware->trustProxies(at: '*');
        $middleware->appendToGroup('web', EnsureUserIsActive::class);
        $middleware->alias([
            'admin' => EnsureAdmin::class,
        ]);
        $middleware->redirectTo(
            guests: '/dang-nhap',
            users: '/'
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
