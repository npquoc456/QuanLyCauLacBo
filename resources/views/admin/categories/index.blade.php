@extends('layouts.main')

@section('title', 'Quản lý Loại CLB, Loại Sự kiện & Danh mục dùng chung | Admin UIT Club')

@section('content')
    <div class="admin-shell">
        @include('admin._nav')

        <section class="page-intro" style="margin-bottom: 0;">
            <div>
                <div class="eyebrow">ADMIN <span>/</span> DANH MỤC HỆ THỐNG</div>
                <h1>Loại CLB, Loại Sự kiện &amp; Danh mục dùng chung</h1>
                <p>Thiết lập và quản lý các phân loại CLB, phân loại sự kiện và danh mục dữ liệu dùng chung (Khoa, Ngành, Khóa học, Địa điểm, Chức vụ).</p>
            </div>
            <div class="intro-actions">
                <button type="button" class="primary-button" data-open-admin-dialog="category-create-dialog">
                    ＋ Thêm danh mục mới
                </button>
            </div>
        </section>

        <section class="admin-panel">
            <div class="admin-filter-bar">
                <div class="admin-filter-pills">
                    <a class="admin-pill {{ $tab === 'club_types' ? 'is-active' : '' }}" href="{{ route('admin.categories.index', ['tab' => 'club_types']) }}">
                        Loại CLB <b>{{ $clubCategories->count() }}</b>
                    </a>
                    <a class="admin-pill {{ $tab === 'event_types' ? 'is-active' : '' }}" href="{{ route('admin.categories.index', ['tab' => 'event_types']) }}">
                        Loại Sự kiện <b>{{ $eventCategories->count() }}</b>
                    </a>
                    <a class="admin-pill {{ $tab === 'shared' ? 'is-active' : '' }}" href="{{ route('admin.categories.index', ['tab' => 'shared']) }}">
                        Danh mục dùng chung <b>{{ $sharedCategories->count() }}</b>
                    </a>
                </div>

                <form class="admin-search-row" method="GET" action="{{ route('admin.categories.index') }}">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    @if ($tab === 'shared')
                        <select class="admin-select" name="group" aria-label="Lọc theo nhóm danh mục">
                            <option value="">Tất cả nhóm</option>
                            @foreach (\App\Enums\DanhMucDungChungNhom::cases() as $nhom)
                                <option value="{{ $nhom->value }}" @selected($groupFilter === $nhom->value)>{{ $nhom->label() }}</option>
                            @endforeach
                        </select>
                    @endif
                    <input class="admin-input" type="search" name="q" value="{{ $search }}" placeholder="Tìm tên danh mục, mô tả...">
                    <button class="admin-btn is-primary" type="submit">Lọc</button>
                </form>
            </div>

            @if ($tab === 'club_types')
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Mã</th>
                                <th>Tên loại CLB</th>
                                <th>Mô tả</th>
                                <th>Thứ tự</th>
                                <th>CLB đang dùng</th>
                                <th>Trạng thái</th>
                                <th style="text-align: right;">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($clubCategories as $cat)
                                <tr>
                                    <td><span class="admin-badge is-blue">#{{ $cat->MaDanhMucCLB }}</span></td>
                                    <td><strong>{{ $cat->TenDanhMuc }}</strong></td>
                                    <td>{{ $cat->MoTa ?: '—' }}</td>
                                    <td>{{ $cat->ThuTu }}</td>
                                    <td>{{ $cat->cau_lac_bos_count }} CLB</td>
                                    <td>
                                        <span class="admin-badge {{ $cat->DangHoatDong ? 'is-green' : 'is-slate' }}">
                                            {{ $cat->DangHoatDong ? 'Đang dùng' : 'Tạm ẩn' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="admin-actions">
                                            <button type="button" class="admin-btn" data-open-admin-dialog="edit-club-cat-{{ $cat->MaDanhMucCLB }}">Sửa</button>
                                            <form method="POST" action="{{ route('admin.categories.toggle', ['club_types', $cat->MaDanhMucCLB]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="admin-btn">{{ $cat->DangHoatDong ? 'Ẩn' : 'Kích hoạt' }}</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.categories.destroy', ['club_types', $cat->MaDanhMucCLB]) }}" onsubmit="return confirm('Xóa loại CLB này?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="admin-btn is-danger">Xóa</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>

                                <dialog class="event-modal club-modal" id="edit-club-cat-{{ $cat->MaDanhMucCLB }}">
                                    <section class="event-modal-card">
                                        <header class="event-modal-header">
                                            <span class="event-modal-icon" aria-hidden="true">✎</span>
                                            <div>
                                                <h2>Chỉnh sửa loại CLB</h2>
                                                <p>{{ $cat->TenDanhMuc }}</p>
                                            </div>
                                            <button type="button" class="event-modal-close" data-close-admin-dialog aria-label="Đóng">×</button>
                                        </header>
                                        <form method="POST" action="{{ route('admin.categories.update', ['club_types', $cat->MaDanhMucCLB]) }}" class="event-modal-form">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="category_type" value="club_types">
                                            <div class="event-modal-body" style="padding: 18px; display: grid; gap: 12px;">
                                                <label class="event-field">
                                                    <span>Tên loại CLB <b>*</b></span>
                                                    <input class="event-input" type="text" name="TenDanhMuc" value="{{ $cat->TenDanhMuc }}" required maxlength="255">
                                                </label>
                                                <label class="event-field">
                                                    <span>Mô tả</span>
                                                    <textarea class="admin-textarea" name="MoTa" rows="3">{{ $cat->MoTa }}</textarea>
                                                </label>
                                                <label class="event-field">
                                                    <span>Thứ tự hiển thị</span>
                                                    <input class="event-input" type="number" name="ThuTu" value="{{ $cat->ThuTu }}" min="0">
                                                </label>
                                                <label class="admin-permission-item">
                                                    <input type="hidden" name="DangHoatDong" value="0">
                                                    <input type="checkbox" name="DangHoatDong" value="1" @checked($cat->DangHoatDong)>
                                                    <span>Kích hoạt hiển thị</span>
                                                </label>
                                            </div>
                                            <footer class="event-modal-footer">
                                                <button type="button" class="secondary-button" data-close-admin-dialog>Hủy bỏ</button>
                                                <button type="submit" class="primary-button">Lưu thay đổi</button>
                                            </footer>
                                        </form>
                                    </section>
                                </dialog>
                            @empty
                                <tr>
                                    <td colspan="7"><div class="empty-state"><strong>Chưa có loại CLB nào</strong></div></td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @elseif ($tab === 'event_types')
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Mã</th>
                                <th>Tên loại Sự kiện</th>
                                <th>Mô tả</th>
                                <th>Thứ tự</th>
                                <th>Sự kiện đang dùng</th>
                                <th>Trạng thái</th>
                                <th style="text-align: right;">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($eventCategories as $cat)
                                <tr>
                                    <td><span class="admin-badge is-purple">#{{ $cat->MaDanhMucSuKien }}</span></td>
                                    <td><strong>{{ $cat->TenDanhMuc }}</strong></td>
                                    <td>{{ $cat->MoTa ?: '—' }}</td>
                                    <td>{{ $cat->ThuTu }}</td>
                                    <td>{{ $cat->su_kiens_count }} sự kiện</td>
                                    <td>
                                        <span class="admin-badge {{ $cat->DangHoatDong ? 'is-green' : 'is-slate' }}">
                                            {{ $cat->DangHoatDong ? 'Đang dùng' : 'Tạm ẩn' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="admin-actions">
                                            <button type="button" class="admin-btn" data-open-admin-dialog="edit-event-cat-{{ $cat->MaDanhMucSuKien }}">Sửa</button>
                                            <form method="POST" action="{{ route('admin.categories.toggle', ['event_types', $cat->MaDanhMucSuKien]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="admin-btn">{{ $cat->DangHoatDong ? 'Ẩn' : 'Kích hoạt' }}</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.categories.destroy', ['event_types', $cat->MaDanhMucSuKien]) }}" onsubmit="return confirm('Xóa loại sự kiện này?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="admin-btn is-danger">Xóa</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>

                                <dialog class="event-modal club-modal" id="edit-event-cat-{{ $cat->MaDanhMucSuKien }}">
                                    <section class="event-modal-card">
                                        <header class="event-modal-header">
                                            <span class="event-modal-icon" aria-hidden="true">✎</span>
                                            <div>
                                                <h2>Chỉnh sửa loại Sự kiện</h2>
                                                <p>{{ $cat->TenDanhMuc }}</p>
                                            </div>
                                            <button type="button" class="event-modal-close" data-close-admin-dialog aria-label="Đóng">×</button>
                                        </header>
                                        <form method="POST" action="{{ route('admin.categories.update', ['event_types', $cat->MaDanhMucSuKien]) }}" class="event-modal-form">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="category_type" value="event_types">
                                            <div class="event-modal-body" style="padding: 18px; display: grid; gap: 12px;">
                                                <label class="event-field">
                                                    <span>Tên loại Sự kiện <b>*</b></span>
                                                    <input class="event-input" type="text" name="TenDanhMuc" value="{{ $cat->TenDanhMuc }}" required maxlength="255">
                                                </label>
                                                <label class="event-field">
                                                    <span>Mô tả</span>
                                                    <textarea class="admin-textarea" name="MoTa" rows="3">{{ $cat->MoTa }}</textarea>
                                                </label>
                                                <label class="event-field">
                                                    <span>Thứ tự hiển thị</span>
                                                    <input class="event-input" type="number" name="ThuTu" value="{{ $cat->ThuTu }}" min="0">
                                                </label>
                                                <label class="admin-permission-item">
                                                    <input type="hidden" name="DangHoatDong" value="0">
                                                    <input type="checkbox" name="DangHoatDong" value="1" @checked($cat->DangHoatDong)>
                                                    <span>Kích hoạt hiển thị</span>
                                                </label>
                                            </div>
                                            <footer class="event-modal-footer">
                                                <button type="button" class="secondary-button" data-close-admin-dialog>Hủy bỏ</button>
                                                <button type="submit" class="primary-button">Lưu thay đổi</button>
                                            </footer>
                                        </form>
                                    </section>
                                </dialog>
                            @empty
                                <tr>
                                    <td colspan="7"><div class="empty-state"><strong>Chưa có loại sự kiện nào</strong></div></td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Nhóm danh mục</th>
                                <th>Tên mục</th>
                                <th>Mã giá trị</th>
                                <th>Thứ tự</th>
                                <th>Trạng thái</th>
                                <th style="text-align: right;">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($sharedCategories as $item)
                                <tr>
                                    <td><span class="admin-badge is-blue">{{ $item->NhomDanhMuc?->label() ?? 'Khác' }}</span></td>
                                    <td>
                                        <strong>{{ $item->TenMuc }}</strong>
                                        @if ($item->MoTa)
                                            <div style="font-size: 10px; color: var(--text-faint);">{{ $item->MoTa }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $item->MaGiaTri ?: '—' }}</td>
                                    <td>{{ $item->ThuTu }}</td>
                                    <td>
                                        <span class="admin-badge {{ $item->DangHoatDong ? 'is-green' : 'is-slate' }}">
                                            {{ $item->DangHoatDong ? 'Đang dùng' : 'Tạm ẩn' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="admin-actions">
                                            <button type="button" class="admin-btn" data-open-admin-dialog="edit-shared-cat-{{ $item->MaDanhMuc }}">Sửa</button>
                                            <form method="POST" action="{{ route('admin.categories.toggle', ['shared', $item->MaDanhMuc]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="admin-btn">{{ $item->DangHoatDong ? 'Ẩn' : 'Kích hoạt' }}</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.categories.destroy', ['shared', $item->MaDanhMuc]) }}" onsubmit="return confirm('Xóa mục danh mục dùng chung này?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="admin-btn is-danger">Xóa</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>

                                <dialog class="event-modal club-modal" id="edit-shared-cat-{{ $item->MaDanhMuc }}">
                                    <section class="event-modal-card">
                                        <header class="event-modal-header">
                                            <span class="event-modal-icon" aria-hidden="true">✎</span>
                                            <div>
                                                <h2>Chỉnh sửa danh mục dùng chung</h2>
                                                <p>{{ $item->TenMuc }}</p>
                                            </div>
                                            <button type="button" class="event-modal-close" data-close-admin-dialog aria-label="Đóng">×</button>
                                        </header>
                                        <form method="POST" action="{{ route('admin.categories.update', ['shared', $item->MaDanhMuc]) }}" class="event-modal-form">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="category_type" value="shared">
                                            <div class="event-modal-body" style="padding: 18px; display: grid; gap: 12px;">
                                                <label class="event-field">
                                                    <span>Nhóm danh mục <b>*</b></span>
                                                    <select class="event-input" name="NhomDanhMuc" required>
                                                        @foreach (\App\Enums\DanhMucDungChungNhom::cases() as $nhom)
                                                            <option value="{{ $nhom->value }}" @selected($item->NhomDanhMuc === $nhom)>{{ $nhom->label() }}</option>
                                                        @endforeach
                                                    </select>
                                                </label>
                                                <label class="event-field">
                                                    <span>Tên mục <b>*</b></span>
                                                    <input class="event-input" type="text" name="TenMuc" value="{{ $item->TenMuc }}" required maxlength="255">
                                                </label>
                                                <label class="event-field">
                                                    <span>Mã giá trị</span>
                                                    <input class="event-input" type="text" name="MaGiaTri" value="{{ $item->MaGiaTri }}" maxlength="100">
                                                </label>
                                                <label class="event-field">
                                                    <span>Mô tả</span>
                                                    <textarea class="admin-textarea" name="MoTa" rows="2">{{ $item->MoTa }}</textarea>
                                                </label>
                                                <label class="event-field">
                                                    <span>Thứ tự</span>
                                                    <input class="event-input" type="number" name="ThuTu" value="{{ $item->ThuTu }}" min="0">
                                                </label>
                                                <label class="admin-permission-item">
                                                    <input type="hidden" name="DangHoatDong" value="0">
                                                    <input type="checkbox" name="DangHoatDong" value="1" @checked($item->DangHoatDong)>
                                                    <span>Kích hoạt hiển thị</span>
                                                </label>
                                            </div>
                                            <footer class="event-modal-footer">
                                                <button type="button" class="secondary-button" data-close-admin-dialog>Hủy bỏ</button>
                                                <button type="submit" class="primary-button">Lưu thay đổi</button>
                                            </footer>
                                        </form>
                                    </section>
                                </dialog>
                            @empty
                                <tr>
                                    <td colspan="6"><div class="empty-state"><strong>Chưa có mục danh mục dùng chung nào</strong></div></td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    <dialog class="event-modal club-modal" id="category-create-dialog" aria-labelledby="cat-create-title">
        <section class="event-modal-card">
            <header class="event-modal-header">
                <span class="event-modal-icon" aria-hidden="true">＋</span>
                <div>
                    <h2 id="cat-create-title">Thêm danh mục mới</h2>
                    <p>Tạo mới Loại CLB, Loại Sự kiện hoặc Danh mục dùng chung.</p>
                </div>
                <button type="button" class="event-modal-close" data-close-admin-dialog aria-label="Đóng">×</button>
            </header>
            <form method="POST" action="{{ route('admin.categories.store') }}" class="event-modal-form" data-cat-create-form>
                @csrf
                <div class="event-modal-body" style="padding: 18px; display: grid; gap: 12px;">
                    <label class="event-field">
                        <span>Phân loại danh mục <b>*</b></span>
                        <select class="event-input" name="category_type" data-cat-type-select>
                            <option value="club_types" @selected($tab === 'club_types')>Loại Câu lạc bộ</option>
                            <option value="event_types" @selected($tab === 'event_types')>Loại Sự kiện</option>
                            <option value="shared" @selected($tab === 'shared')>Danh mục dùng chung</option>
                        </select>
                    </label>

                    <div class="admin-modal-stack" data-cat-standard-fields @if ($tab === 'shared') hidden @endif>
                        <label class="event-field">
                            <span>Tên loại danh mục <b>*</b></span>
                            <input class="event-input" type="text" name="TenDanhMuc" maxlength="255" placeholder="Ví dụ: Học thuật &amp; Công nghệ">
                        </label>
                    </div>

                    <div class="admin-modal-stack" data-cat-shared-fields @if ($tab !== 'shared') hidden @endif>
                        <label class="event-field">
                            <span>Nhóm danh mục <b>*</b></span>
                            <select class="event-input" name="NhomDanhMuc">
                                @foreach (\App\Enums\DanhMucDungChungNhom::cases() as $nhom)
                                    <option value="{{ $nhom->value }}" @selected($groupFilter === $nhom->value)>{{ $nhom->label() }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="event-field">
                            <span>Tên mục <b>*</b></span>
                            <input class="event-input" type="text" name="TenMuc" maxlength="255" placeholder="Ví dụ: Khoa Hệ thống Thông tin">
                        </label>
                        <label class="event-field">
                            <span>Mã giá trị</span>
                            <input class="event-input" type="text" name="MaGiaTri" maxlength="100" placeholder="Ví dụ: HTTT">
                        </label>
                    </div>

                    <label class="event-field">
                        <span>Mô tả</span>
                        <textarea class="admin-textarea" name="MoTa" rows="2" placeholder="Mô tả ngắn gọn..."></textarea>
                    </label>
                    <label class="event-field">
                        <span>Thứ tự hiển thị</span>
                        <input class="event-input" type="number" name="ThuTu" value="0" min="0">
                    </label>
                    <label class="admin-permission-item">
                        <input type="hidden" name="DangHoatDong" value="0">
                        <input type="checkbox" name="DangHoatDong" value="1" checked>
                        <span>Kích hoạt sử dụng ngay</span>
                    </label>
                </div>
                <footer class="event-modal-footer">
                    <button type="button" class="secondary-button" data-close-admin-dialog>Hủy bỏ</button>
                    <button type="submit" class="primary-button">＋ Lưu danh mục</button>
                </footer>
            </form>
        </section>
    </dialog>
@endsection

@push('scripts')
    <script>
        (function () {
            var form = document.querySelector('[data-cat-create-form]');
            if (!form) return;
            var select = form.querySelector('[data-cat-type-select]');
            var standardBox = form.querySelector('[data-cat-standard-fields]');
            var sharedBox = form.querySelector('[data-cat-shared-fields]');

            var sync = function () {
                var isShared = select.value === 'shared';
                standardBox.hidden = isShared;
                sharedBox.hidden = !isShared;

                standardBox.querySelectorAll('input').forEach(function (el) {
                    el.disabled = isShared;
                    el.required = !isShared;
                });
                sharedBox.querySelectorAll('input[name="TenMuc"], select[name="NhomDanhMuc"]').forEach(function (el) {
                    el.disabled = !isShared;
                    el.required = isShared;
                });
                sharedBox.querySelectorAll('input[name="MaGiaTri"]').forEach(function (el) {
                    el.disabled = !isShared;
                });
            };

            select.addEventListener('change', sync);
            sync();
        })();
    </script>
@endpush
