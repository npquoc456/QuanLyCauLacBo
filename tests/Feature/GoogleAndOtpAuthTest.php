<?php

namespace Tests\Feature;

use App\Enums\NguoiDungTrangThai;
use App\Enums\NguoiDungVaiTro;
use App\Models\NguoiDung;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class GoogleAndOtpAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_redirect_and_callback_handle_missing_credentials_cleanly(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
        ]);

        $this->get(route('google.login'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Đăng nhập bằng Google chưa được cấu hình trên máy chủ.');

        $this->get(route('google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Đăng nhập bằng Google chưa được cấu hình trên máy chủ.');
    }

    public function test_google_redirect_falls_back_to_callback_route_when_redirect_uri_is_empty(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => null,
        ]);

        $response = $this->get(route('google.login'));

        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');
        $this->assertStringContainsString('accounts.google.com/o/oauth2/auth', $location);
        $this->assertStringContainsString(urlencode(route('google.callback')), $location);
    }

    public function test_registration_and_password_reset_return_validation_error_when_mailer_fails(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('Missing BREVO_API_KEY'));

        $this->postJson('/api/auth/register', [
            'TenTaiKhoan' => 'testsv01',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
            'HoTen' => 'Nguyễn Văn Test',
            'MSSV' => '22529999',
            'Email' => 'testsv01@example.com',
            'NgaySinh' => '2004-01-15',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['Email']);

        NguoiDung::query()->create([
            'TenTaiKhoan' => 'existing01',
            'MatKhauHash' => Hash::make('StrongPass123'),
            'HoTen' => 'Người Dùng',
            'MSSV' => '22528888',
            'Email' => 'existing01@example.com',
            'NgaySinh' => '2004-01-15',
            'VaiTro' => NguoiDungVaiTro::USER,
            'TrangThai' => NguoiDungTrangThai::HOAT_DONG,
        ]);

        $this->postJson('/api/auth/forgot-password', [
            'Email' => 'existing01@example.com',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['Email']);
    }
}
