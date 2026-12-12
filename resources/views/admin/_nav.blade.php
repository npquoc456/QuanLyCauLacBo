@php
    $adminUser = auth()->user();
    $pendingClubsNavCount = \App\Models\CauLacBo::query()
        ->where('TrangThai', \App\Enums\CauLacBoTrangThai::CHO_DUYET->value)
        ->count();
    $pendingEventsNavCount = \App\Models\SuKien::query()
        ->where('TrangThaiKiemDuyet', \App\Enums\SuKienKiemDuyet::CHO_DUYET->value)
        ->count();
@endphp

@push('styles')
    <link href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}" rel="stylesheet">
@endpush

<div class="sync-status"><span></span> KHU VỰC QUẢN TRỊ VIÊN UIT CLUB <i>·</i> {{ $adminUser?->HoTen }}</div>

<nav class="admin-subnav" aria-label="Điều hướng quản trị hệ thống">
    @if ($adminUser?->hasAdminPermission(\App\Enums\AdminQuyen::DASHBOARD))
        <a class="admin-subnav-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}" href="{{ route('admin.dashboard') }}">
            <i class="bi bi-speedometer2"></i>
            <span>Dashboard &amp; Thống kê</span>
        </a>
    @endif

    @if ($adminUser?->hasAdminPermission(\App\Enums\AdminQuyen::ACCOUNTS) || $adminUser?->hasAdminPermission(\App\Enums\AdminQuyen::PERMISSIONS))
        <a class="admin-subnav-link {{ request()->routeIs('admin.accounts.*') ? 'is-active' : '' }}" href="{{ route('admin.accounts.index') }}">
            <i class="bi bi-people-fill"></i>
            <span>Tài khoản &amp; Phân quyền</span>
        </a>
    @endif

    @if ($adminUser?->hasAdminPermission(\App\Enums\AdminQuyen::CLUBS))
        <a class="admin-subnav-link {{ request()->routeIs('admin.clubs.*') ? 'is-active' : '' }}" href="{{ route('admin.clubs.index') }}">
            <i class="bi bi-building-check"></i>
            <span>Quản lý &amp; Duyệt CLB</span>
            @if ($pendingClubsNavCount > 0)
                <span class="admin-subnav-badge">{{ $pendingClubsNavCount }}</span>
            @endif
        </a>
    @endif

    @if ($adminUser?->hasAdminPermission(\App\Enums\AdminQuyen::EVENTS))
        <a class="admin-subnav-link {{ request()->routeIs('admin.events.*') ? 'is-active' : '' }}" href="{{ route('admin.events.index') }}">
            <i class="bi bi-calendar2-check"></i>
            <span>Kiểm duyệt Sự kiện</span>
            @if ($pendingEventsNavCount > 0)
                <span class="admin-subnav-badge">{{ $pendingEventsNavCount }}</span>
            @endif
        </a>
    @endif

    @if ($adminUser?->hasAdminPermission(\App\Enums\AdminQuyen::CATEGORIES))
        <a class="admin-subnav-link {{ request()->routeIs('admin.categories.*') ? 'is-active' : '' }}" href="{{ route('admin.categories.index') }}">
            <i class="bi bi-tags-fill"></i>
            <span>Loại CLB, Sự kiện &amp; Danh mục</span>
        </a>
    @endif
</nav>

@if (session('success'))
    <div class="notice notice-success" role="status">
        <span class="notice-check">✓</span>
        <span>{{ session('success') }}</span>
        <button type="button" class="notice-close" aria-label="Đóng thông báo">&times;</button>
    </div>
@endif

@if ($errors->any())
    <div class="admin-alert-error" role="alert">
        <strong>Không thể thực hiện thao tác:</strong>
        <ul style="margin: 4px 0 0 18px; padding: 0;">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@push('scripts')
    <script>
        (function () {
            document.querySelectorAll('[data-open-admin-dialog]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var dialog = document.getElementById(btn.getAttribute('data-open-admin-dialog'));
                    if (dialog && typeof dialog.showModal === 'function') {
                        dialog.showModal();
                    }
                });
            });

            document.querySelectorAll('[data-close-admin-dialog]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var dialog = btn.closest('dialog');
                    if (dialog && typeof dialog.close === 'function') {
                        dialog.close();
                    }
                });
            });
        })();
    </script>
@endpush
