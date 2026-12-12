@extends('layouts.main')

@section('title', 'Quản lý Tài khoản & Phân quyền | Admin UIT Club')

@section('content')
    @php
        $actor = auth()->user();
        $canManageAccounts = $actor?->hasAdminPermission(\App\Enums\AdminQuyen::ACCOUNTS) ?? false;
        $canManagePermissions = $actor?->hasAdminPermission(\App\Enums\AdminQuyen::PERMISSIONS) ?? false;
    @endphp

    <div class="admin-shell">
        @include('admin._nav')

        <section class="page-intro" style="margin-bottom: 0;">
            <div>
                <div class="eyebrow">ADMIN <span>/</span> TÀI KHOẢN &amp; PHÂN QUYỀN</div>
                <h1>Quản lý tài khoản &amp; Phân quyền Admin</h1>
                <p>Xem danh sách tài khoản, tìm kiếm sinh viên / quản trị viên, khóa hoặc mở khóa tài khoản và phân quyền tài khoản Admin khác.</p>
            </div>
        </section>

        <section class="admin-kpi-grid" aria-label="Thống kê tài khoản">
            <article class="admin-kpi-card">
                <div class="admin-kpi-top"><span>Tổng tài khoản</span><span class="admin-kpi-icon"><i class="bi bi-people"></i></span></div>
                <strong class="admin-kpi-value">{{ $stats['total'] }}</strong>
                <span class="admin-kpi-meta">Toàn bộ tài khoản trên hệ thống</span>
            </article>
            <article class="admin-kpi-card">
                <div class="admin-kpi-top"><span>Sinh viên (USER)</span><span class="admin-kpi-icon"><i class="bi bi-mortarboard"></i></span></div>
                <strong class="admin-kpi-value">{{ $stats['students'] }}</strong>
                <span class="admin-kpi-meta">Tài khoản sinh viên</span>
            </article>
            <article class="admin-kpi-card is-purple">
                <div class="admin-kpi-top"><span>Quản trị viên (ADMIN)</span><span class="admin-kpi-icon"><i class="bi bi-shield-lock"></i></span></div>
                <strong class="admin-kpi-value">{{ $stats['admins'] }}</strong>
                <span class="admin-kpi-meta">Tài khoản có quyền Admin</span>
            </article>
            <article class="admin-kpi-card is-green">
                <div class="admin-kpi-top"><span>Đang hoạt động</span><span class="admin-kpi-icon"><i class="bi bi-check-circle"></i></span></div>
                <strong class="admin-kpi-value">{{ $stats['active'] }}</strong>
                <span class="admin-kpi-meta">Được phép đăng nhập</span>
            </article>
            <article class="admin-kpi-card is-amber">
                <div class="admin-kpi-top"><span>Đã khóa</span><span class="admin-kpi-icon"><i class="bi bi-lock-fill"></i></span></div>
                <strong class="admin-kpi-value">{{ $stats['locked'] }}</strong>
                <span class="admin-kpi-meta">Tạm ngừng truy cập</span>
            </article>
        </section>

        <section class="admin-panel">
            <div class="admin-filter-bar">
                <div class="admin-filter-pills">
                    <a class="admin-pill {{ $filters['role'] === '' && $filters['status'] === '' ? 'is-active' : '' }}" href="{{ route('admin.accounts.index', array_filter(['q' => $filters['search'] ?: null])) }}">
                        Tất cả <b>{{ $stats['total'] }}</b>
                    </a>
                    <a class="admin-pill {{ $filters['role'] === \App\Enums\NguoiDungVaiTro::USER->value ? 'is-active' : '' }}" href="{{ route('admin.accounts.index', array_filter(['role' => \App\Enums\NguoiDungVaiTro::USER->value, 'q' => $filters['search'] ?: null])) }}">
                        Sinh viên <b>{{ $stats['students'] }}</b>
                    </a>
                    <a class="admin-pill {{ $filters['role'] === \App\Enums\NguoiDungVaiTro::ADMIN->value ? 'is-active' : '' }}" href="{{ route('admin.accounts.index', array_filter(['role' => \App\Enums\NguoiDungVaiTro::ADMIN->value, 'q' => $filters['search'] ?: null])) }}">
                        Admin <b>{{ $stats['admins'] }}</b>
                    </a>
                    <a class="admin-pill {{ $filters['status'] === \App\Enums\NguoiDungTrangThai::HOAT_DONG->value ? 'is-active' : '' }}" href="{{ route('admin.accounts.index', array_filter(['status' => \App\Enums\NguoiDungTrangThai::HOAT_DONG->value, 'q' => $filters['search'] ?: null])) }}">
                        Đang hoạt động <b>{{ $stats['active'] }}</b>
                    </a>
                    <a class="admin-pill {{ $filters['status'] === \App\Enums\NguoiDungTrangThai::KHONG_HOAT_DONG->value ? 'is-active' : '' }}" href="{{ route('admin.accounts.index', array_filter(['status' => \App\Enums\NguoiDungTrangThai::KHONG_HOAT_DONG->value, 'q' => $filters['search'] ?: null])) }}">
                        Đã khóa <b>{{ $stats['locked'] }}</b>
                    </a>
                </div>

                <form class="admin-search-row" method="GET" action="{{ route('admin.accounts.index') }}">
                    @if ($filters['role'] !== '')
                        <input type="hidden" name="role" value="{{ $filters['role'] }}">
                    @endif
                    @if ($filters['status'] !== '')
                        <input type="hidden" name="status" value="{{ $filters['status'] }}">
                    @endif
                    <input class="admin-input" type="search" name="q" value="{{ $filters['search'] }}" placeholder="Tìm họ tên, tài khoản, MSSV, email, SĐT...">
                    <button class="admin-btn is-primary" type="submit">Tìm kiếm</button>
                    @if ($filters['search'] !== '' || $filters['role'] !== '' || $filters['status'] !== '')
                        <a class="admin-btn" href="{{ route('admin.accounts.index') }}">Đặt lại</a>
                    @endif
                </form>
            </div>

            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Tài khoản / Họ tên</th>
                            <th>MSSV &amp; Học vấn</th>
                            <th>Vai trò &amp; Phân quyền</th>
                            <th>Hoạt động</th>
                            <th>Trạng thái</th>
                            <th style="text-align: right;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($accounts as $account)
                            @php
                                $isSelf = $actor?->MaNguoiDung === $account->MaNguoiDung;
                                $isActive = $account->TrangThai === \App\Enums\NguoiDungTrangThai::HOAT_DONG;
                                $isAdminRole = $account->VaiTro === \App\Enums\NguoiDungVaiTro::ADMIN;
                                $customPerms = $account->QuyenAdmin;
                            @endphp
                            <tr>
                                <td>
                                    <div class="admin-identity">
                                        <span class="admin-avatar">
                                            @if ($account->URLAnhDaiDien)
                                                <img src="{{ $account->URLAnhDaiDien }}" alt="">
                                            @else
                                                {{ mb_strtoupper(mb_substr($account->HoTen, 0, 1)) }}
                                            @endif
                                        </span>
                                        <div class="admin-identity-meta">
                                            <strong>{{ $account->HoTen }} @if ($isSelf) <span class="admin-badge is-blue">Bạn</span> @endif</strong>
                                            <small>{{ '@' . $account->TenTaiKhoan }} · {{ $account->Email }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <strong>{{ $account->MSSV }}</strong>
                                    <div style="font-size: 10px; color: var(--text-faint);">
                                        {{ $account->Khoa ?: 'Chưa cập nhật khoa' }}
                                        @if ($account->KhoaHoc)
                                            · {{ $account->KhoaHoc }}
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    @if ($isAdminRole)
                                        <span class="admin-badge is-purple"><i class="bi bi-shield-lock-fill"></i> Quản trị viên</span>
                                        <div style="font-size: 10px; color: var(--text-faint); margin-top: 3px;">
                                            @if ($customPerms === null)
                                                Toàn quyền Admin
                                            @else
                                                {{ count($customPerms) }}/{{ count(\App\Enums\AdminQuyen::cases()) }} nhóm quyền
                                            @endif
                                        </div>
                                    @else
                                        <span class="admin-badge is-slate"><i class="bi bi-person"></i> Sinh viên (USER)</span>
                                    @endif
                                </td>
                                <td>
                                    <span>{{ $account->memberships_count }} CLB · {{ $account->registrations_count }} ĐK sự kiện</span>
                                </td>
                                <td>
                                    @if ($isActive)
                                        <span class="admin-badge is-green">● Đang hoạt động</span>
                                    @else
                                        <span class="admin-badge is-red">● Đã khóa</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="admin-actions">
                                        @if (! $isSelf && $canManagePermissions)
                                            <button type="button" class="admin-btn is-primary" data-open-admin-dialog="perm-dialog-{{ $account->MaNguoiDung }}">
                                                Phân quyền Admin
                                            </button>
                                        @endif

                                        @if (! $isSelf && $canManageAccounts)
                                            @if ($isActive)
                                                <form method="POST" action="{{ route('admin.accounts.status', $account->MaNguoiDung) }}" onsubmit="return confirm('Bạn có chắc muốn khóa tài khoản {{ $account->TenTaiKhoan }}? Người dùng này sẽ không thể đăng nhập.');">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="TrangThai" value="{{ \App\Enums\NguoiDungTrangThai::KHONG_HOAT_DONG->value }}">
                                                    <button type="submit" class="admin-btn is-danger">Khóa tài khoản</button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('admin.accounts.status', $account->MaNguoiDung) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="TrangThai" value="{{ \App\Enums\NguoiDungTrangThai::HOAT_DONG->value }}">
                                                    <button type="submit" class="admin-btn is-success">Mở khóa</button>
                                                </form>
                                            @endif
                                        @endif

                                        @if ($isSelf)
                                            <span style="font-size: 10px; color: var(--text-faint);">Tài khoản đang đăng nhập</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>

                            @if (! $isSelf && $canManagePermissions)
                                <dialog class="event-modal club-modal" id="perm-dialog-{{ $account->MaNguoiDung }}" aria-labelledby="perm-title-{{ $account->MaNguoiDung }}">
                                    <section class="event-modal-card">
                                        <header class="event-modal-header">
                                            <span class="event-modal-icon" aria-hidden="true">🛡</span>
                                            <div>
                                                <h2 id="perm-title-{{ $account->MaNguoiDung }}">Phân quyền tài khoản</h2>
                                                <p>{{ $account->HoTen }} ({{ '@' . $account->TenTaiKhoan }}) · MSSV: {{ $account->MSSV }}</p>
                                            </div>
                                            <button type="button" class="event-modal-close" data-close-admin-dialog aria-label="Đóng">×</button>
                                        </header>
                                        <form method="POST" action="{{ route('admin.accounts.permissions', $account->MaNguoiDung) }}" class="event-modal-form" data-permission-form>
                                            @csrf
                                            @method('PATCH')
                                            <div class="event-modal-body" style="padding: 18px; display: grid; gap: 14px;">
                                                <label class="event-field">
                                                    <span>Vai trò hệ thống</span>
                                                    <select class="event-input" name="VaiTro" data-role-select>
                                                        <option value="{{ \App\Enums\NguoiDungVaiTro::USER->value }}" @selected(! $isAdminRole)>Sinh viên (Người dùng thường)</option>
                                                        <option value="{{ \App\Enums\NguoiDungVaiTro::ADMIN->value }}" @selected($isAdminRole)>Quản trị viên (Admin)</option>
                                                    </select>
                                                </label>

                                                <div data-admin-perm-box @if (! $isAdminRole) hidden @endif>
                                                    <label class="event-field" style="margin-bottom: 8px;">
                                                        <span>Phạm vi quyền Admin</span>
                                                        <select class="event-input" name="permission_mode" data-perm-mode-select>
                                                            <option value="full" @selected($customPerms === null)>Toàn quyền Admin (Tất cả chức năng)</option>
                                                            <option value="custom" @selected($customPerms !== null)>Phân quyền theo nhóm chức năng</option>
                                                        </select>
                                                    </label>

                                                    <div class="admin-permission-grid" data-perm-checkbox-list @if ($customPerms === null) hidden @endif>
                                                        @foreach (\App\Enums\AdminQuyen::cases() as $quyen)
                                                            <label class="admin-permission-item">
                                                                <input type="checkbox" name="permissions[]" value="{{ $quyen->value }}" @checked($customPerms === null || in_array($quyen->value, $customPerms, true))>
                                                                <span>{{ $quyen->label() }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                            <footer class="event-modal-footer">
                                                <button type="button" class="secondary-button" data-close-admin-dialog>Hủy bỏ</button>
                                                <button type="submit" class="primary-button">Lưu phân quyền</button>
                                            </footer>
                                        </form>
                                    </section>
                                </dialog>
                            @endif
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="empty-state">
                                        <strong>Không tìm thấy tài khoản phù hợp</strong>
                                        <span>Hãy thử từ khóa hoặc bộ lọc khác.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="panel-bottom">
                <span>Hiển thị {{ $accounts->firstItem() ?? 0 }}–{{ $accounts->lastItem() ?? 0 }} trong {{ $accounts->total() }} tài khoản</span>
                @if ($accounts->hasPages())
                    {{ $accounts->onEachSide(1)->links('pagination::bootstrap-5') }}
                @endif
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            document.querySelectorAll('[data-permission-form]').forEach(function (form) {
                var roleSelect = form.querySelector('[data-role-select]');
                var permBox = form.querySelector('[data-admin-perm-box]');
                var modeSelect = form.querySelector('[data-perm-mode-select]');
                var checkboxList = form.querySelector('[data-perm-checkbox-list]');

                var sync = function () {
                    if (!roleSelect || !permBox) return;
                    var isAdmin = roleSelect.value === 'ADMIN';
                    permBox.hidden = !isAdmin;
                    if (checkboxList && modeSelect) {
                        checkboxList.hidden = !isAdmin || modeSelect.value !== 'custom';
                    }
                };

                if (roleSelect) roleSelect.addEventListener('change', sync);
                if (modeSelect) modeSelect.addEventListener('change', sync);
                sync();
            });
        })();
    </script>
@endpush
