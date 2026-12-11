@extends('layouts.main')

@section('title', 'Kết quả điểm danh QR | ' . $event->TenSuKien)

@section('content')
<div class="container py-5" style="max-width: 640px;">
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-4 p-md-5 text-center">
            @php
                $badgeMap = [
                    'success' => ['bg' => 'bg-success-subtle text-success', 'icon' => '✓', 'title' => 'Điểm danh thành công!'],
                    'already_checked_in' => ['bg' => 'bg-info-subtle text-info', 'icon' => 'ℹ', 'title' => 'Đã điểm danh trước đó'],
                    'not_registered' => ['bg' => 'bg-warning-subtle text-warning', 'icon' => '!', 'title' => 'Chưa có trong danh sách đăng ký'],
                    'session_closed' => ['bg' => 'bg-secondary-subtle text-secondary', 'icon' => '⏸', 'title' => 'Phiên điểm danh đang đóng'],
                    'invalid_token' => ['bg' => 'bg-danger-subtle text-danger', 'icon' => '✕', 'title' => 'Mã QR không hợp lệ'],
                ];
                $meta = $badgeMap[$status] ?? $badgeMap['invalid_token'];
            @endphp

            <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3 {{ $meta['bg'] }}"
                 style="width: 68px; height: 68px; font-size: 28px; font-weight: 800;">
                {{ $meta['icon'] }}
            </div>

            <h1 class="h4 fw-bold mb-2">{{ $meta['title'] }}</h1>
            <p class="text-muted mb-4">{{ $message }}</p>

            <div class="bg-light rounded-3 p-3 text-start mb-4 small">
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Sự kiện</span>
                    <strong class="text-end">{{ $event->TenSuKien }}</strong>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Địa điểm</span>
                    <span>{{ $event->DiaDiem ?: 'Chưa cập nhật' }}</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Người điểm danh</span>
                    <span>{{ auth()->user()->HoTen }} ({{ auth()->user()->MSSV ?: auth()->user()->TenTaiKhoan }})</span>
                </div>
                @isset($dangKy)
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Thời gian ghi nhận</span>
                        <strong>{{ $dangKy->ThoiGianCheckIn?->format('H:i:s d/m/Y') ?? '—' }}</strong>
                    </div>
                @endisset
            </div>

            <div class="d-flex justify-content-center gap-2 flex-wrap">
                <a href="{{ route('home') }}" class="btn btn-primary btn-sm px-3">Về trang chủ</a>
                <a href="{{ route('qr.scanner') }}" class="btn btn-outline-secondary btn-sm px-3">Quét mã khác</a>
            </div>
        </div>
    </div>
</div>
@endsection
