@extends('layouts.main')

@section('title', 'Quản lý & Duyệt CLB | Admin UIT Club')

@section('content')
    <div class="admin-shell">
        @include('admin._nav')

        <section class="page-intro" style="margin-bottom: 0;">
            <div>
                <div class="eyebrow">ADMIN <span>/</span> CÂU LẠC BỘ</div>
                <h1>Xem danh sách, Duyệt &amp; Khóa Câu lạc bộ</h1>
                <p>Theo dõi toàn bộ câu lạc bộ trong hệ thống, duyệt CLB mới thành lập và khóa hoặc ngừng hoạt động CLB vi phạm quy định.</p>
            </div>
        </section>

        <section class="admin-kpi-grid" aria-label="Thống kê câu lạc bộ">
            <article class="admin-kpi-card">
                <div class="admin-kpi-top"><span>Tổng số CLB</span><span class="admin-kpi-icon"><i class="bi bi-building"></i></span></div>
                <strong class="admin-kpi-value">{{ $stats['total'] }}</strong>
                <span class="admin-kpi-meta">Toàn bộ CLB đã đăng ký</span>
            </article>
            <article class="admin-kpi-card is-amber">
                <div class="admin-kpi-top"><span>Chờ duyệt</span><span class="admin-kpi-icon"><i class="bi bi-hourglass-split"></i></span></div>
                <strong class="admin-kpi-value">{{ $stats['pending'] }}</strong>
                <span class="admin-kpi-meta">Đợi Admin phê duyệt</span>
            </article>
            <article class="admin-kpi-card is-green">
                <div class="admin-kpi-top"><span>Đang hoạt động</span><span class="admin-kpi-icon"><i class="bi bi-check2-circle"></i></span></div>
                <strong class="admin-kpi-value">{{ $stats['active'] }}</strong>
                <span class="admin-kpi-meta">Tạm dừng: {{ $stats['paused'] }}</span>
            </article>
            <article class="admin-kpi-card">
                <div class="admin-kpi-top"><span>Bị khóa</span><span class="admin-kpi-icon"><i class="bi bi-lock-fill"></i></span></div>
                <strong class="admin-kpi-value">{{ $stats['locked'] }}</strong>
                <span class="admin-kpi-meta">Đang bị Admin khóa</span>
            </article>
            <article class="admin-kpi-card is-purple">
                <div class="admin-kpi-top"><span>Ngừng hoạt động</span><span class="admin-kpi-icon"><i class="bi bi-slash-circle"></i></span></div>
                <strong class="admin-kpi-value">{{ $stats['stopped'] }}</strong>
                <span class="admin-kpi-meta">Từ chối: {{ $stats['rejected'] }}</span>
            </article>
        </section>

        <section class="admin-panel">
            <div class="admin-filter-bar">
                <div class="admin-filter-pills">
                    <a class="admin-pill {{ $filters['status'] === '' ? 'is-active' : '' }}" href="{{ route('admin.clubs.index', array_filter(['q' => $filters['search'] ?: null, 'category' => $filters['category']])) }}">
                        Tất cả <b>{{ $stats['total'] }}</b>
                    </a>
                    <a class="admin-pill {{ $filters['status'] === \App\Enums\CauLacBoTrangThai::CHO_DUYET->value ? 'is-active' : '' }}" href="{{ route('admin.clubs.index', array_filter(['status' => \App\Enums\CauLacBoTrangThai::CHO_DUYET->value, 'q' => $filters['search'] ?: null, 'category' => $filters['category']])) }}">
                        Chờ duyệt <b>{{ $stats['pending'] }}</b>
                    </a>
                    <a class="admin-pill {{ $filters['status'] === \App\Enums\CauLacBoTrangThai::DANG_HOAT_DONG->value ? 'is-active' : '' }}" href="{{ route('admin.clubs.index', array_filter(['status' => \App\Enums\CauLacBoTrangThai::DANG_HOAT_DONG->value, 'q' => $filters['search'] ?: null, 'category' => $filters['category']])) }}">
                        Đang hoạt động <b>{{ $stats['active'] }}</b>
                    </a>
                    <a class="admin-pill {{ $filters['status'] === \App\Enums\CauLacBoTrangThai::BI_KHOA->value ? 'is-active' : '' }}" href="{{ route('admin.clubs.index', array_filter(['status' => \App\Enums\CauLacBoTrangThai::BI_KHOA->value, 'q' => $filters['search'] ?: null, 'category' => $filters['category']])) }}">
                        Bị khóa <b>{{ $stats['locked'] }}</b>
                    </a>
                    <a class="admin-pill {{ $filters['status'] === \App\Enums\CauLacBoTrangThai::NGUNG_HOAT_DONG->value ? 'is-active' : '' }}" href="{{ route('admin.clubs.index', array_filter(['status' => \App\Enums\CauLacBoTrangThai::NGUNG_HOAT_DONG->value, 'q' => $filters['search'] ?: null, 'category' => $filters['category']])) }}">
                        Ngừng hoạt động <b>{{ $stats['stopped'] }}</b>
                    </a>
                </div>

                <form class="admin-search-row" method="GET" action="{{ route('admin.clubs.index') }}">
                    @if ($filters['status'] !== '')
                        <input type="hidden" name="status" value="{{ $filters['status'] }}">
                    @endif
                    <select class="admin-select" name="category" aria-label="Lọc theo loại CLB">
                        <option value="">Tất cả loại CLB</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->MaDanhMucCLB }}" @selected((int) $filters['category'] === $category->MaDanhMucCLB)>
                                {{ $category->TenDanhMuc }}
                            </option>
                        @endforeach
                    </select>
                    <input class="admin-input" type="search" name="q" value="{{ $filters['search'] }}" placeholder="Tìm tên CLB, mã, email...">
                    <button class="admin-btn is-primary" type="submit">Lọc</button>
                    @if ($filters['search'] !== '' || $filters['status'] !== '' || $filters['category'] !== null)
                        <a class="admin-btn" href="{{ route('admin.clubs.index') }}">Đặt lại</a>
                    @endif
                </form>
            </div>

            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Câu lạc bộ</th>
                            <th>Loại CLB &amp; Liên hệ</th>
                            <th>Quy mô</th>
                            <th>Trạng thái</th>
                            <th style="text-align: right;">Kiểm duyệt &amp; Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($clubs as $club)
                            @php
                                $status = $club->TrangThai ?? \App\Enums\CauLacBoTrangThai::DANG_HOAT_DONG;
                                $badgeClass = match ($status) {
                                    \App\Enums\CauLacBoTrangThai::DANG_HOAT_DONG, \App\Enums\CauLacBoTrangThai::HOAT_DONG => 'is-green',
                                    \App\Enums\CauLacBoTrangThai::CHO_DUYET, \App\Enums\CauLacBoTrangThai::SAP_DIEN_RA => 'is-amber',
                                    \App\Enums\CauLacBoTrangThai::TAM_DUNG => 'is-slate',
                                    \App\Enums\CauLacBoTrangThai::BI_KHOA, \App\Enums\CauLacBoTrangThai::NGUNG_HOAT_DONG, \App\Enums\CauLacBoTrangThai::TU_CHOI => 'is-red',
                                };
                                $isRestricted = in_array($status, [
                                    \App\Enums\CauLacBoTrangThai::CHO_DUYET,
                                    \App\Enums\CauLacBoTrangThai::TU_CHOI,
                                    \App\Enums\CauLacBoTrangThai::BI_KHOA,
                                    \App\Enums\CauLacBoTrangThai::NGUNG_HOAT_DONG,
                                ], true);
                                $clubService = app(\App\Services\CauLacBoService::class);
                                $managers = $club->memberships
                                    ->filter(fn ($m): bool => $clubService->isManagementRole($m->ChucVu) && $m->nguoiDung !== null)
                                    ->take(2);
                            @endphp
                            <tr>
                                <td>
                                    <div class="admin-identity">
                                        <span class="admin-avatar">
                                            @if ($club->URLLogo)
                                                <img src="{{ $club->URLLogo }}" alt="">
                                            @else
                                                {{ mb_strtoupper(mb_substr($club->TenCLB, 0, 1)) }}
                                            @endif
                                        </span>
                                        <div class="admin-identity-meta">
                                            <strong>{{ $club->TenCLB }}</strong>
                                            <small>CLB-{{ str_pad((string) $club->MaCLB, 4, '0', STR_PAD_LEFT) }} · Tạo: {{ $club->NgayTao?->format('d/m/Y') ?? '—' }}</small>
                                            @if ($managers->isNotEmpty())
                                                <small>Quản lý: {{ $managers->map(fn ($m) => $m->nguoiDung->HoTen)->join(', ') }}</small>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <strong>{{ $club->danhMuc?->TenDanhMuc ?? ($club->MaDanhMucCLB ? 'Danh mục #'.$club->MaDanhMucCLB : 'Chưa phân loại') }}</strong>
                                    <div style="font-size: 10px; color: var(--text-faint);">
                                        {{ $club->Email ?: 'Chưa có email' }} · {{ $club->SDT ?: 'Chưa có SĐT' }}
                                    </div>
                                </td>
                                <td>
                                    <span>{{ $club->active_members_count }} thành viên</span>
                                    <div style="font-size: 10px; color: var(--text-faint);">
                                        {{ $club->su_kiens_count }} sự kiện · {{ $club->dot_tuyen_thanh_viens_count }} đợt tuyển
                                    </div>
                                </td>
                                <td>
                                    <span class="admin-badge {{ $badgeClass }}">{{ $status->label() }}</span>
                                    @if ($club->LyDoTrangThai)
                                        <span class="admin-reason-note">Lý do: {{ $club->LyDoTrangThai }}</span>
                                    @endif
                                    @if ($club->nguoiDuyet)
                                        <span class="admin-reason-note">Bởi {{ $club->nguoiDuyet->HoTen }} ({{ $club->NgayDuyet?->format('d/m/Y H:i') }})</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="admin-actions">
                                        @if (in_array($status, [\App\Enums\CauLacBoTrangThai::CHO_DUYET, \App\Enums\CauLacBoTrangThai::TU_CHOI], true))
                                            <form method="POST" action="{{ route('admin.clubs.moderate', $club->MaCLB) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="TrangThai" value="{{ \App\Enums\CauLacBoTrangThai::DANG_HOAT_DONG->value }}">
                                                <button type="submit" class="admin-btn is-success">Duyệt CLB</button>
                                            </form>
                                        @elseif ($isRestricted)
                                            <form method="POST" action="{{ route('admin.clubs.moderate', $club->MaCLB) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="TrangThai" value="{{ \App\Enums\CauLacBoTrangThai::DANG_HOAT_DONG->value }}">
                                                <button type="submit" class="admin-btn is-success">Mở khóa / Kích hoạt</button>
                                            </form>
                                        @endif

                                        <button type="button" class="admin-btn is-warning" data-open-admin-dialog="club-moderate-{{ $club->MaCLB }}">
                                            Điều chỉnh / Khóa
                                        </button>

                                        <a class="admin-btn" href="{{ route('caulacbo.members', $club->MaCLB) }}">Thành viên</a>
                                        <a class="admin-btn" href="{{ route('admin.events.index', ['ma_clb' => $club->MaCLB]) }}">Sự kiện</a>
                                    </div>
                                </td>
                            </tr>

                            <dialog class="event-modal club-modal" id="club-moderate-{{ $club->MaCLB }}" aria-labelledby="club-mod-title-{{ $club->MaCLB }}">
                                <section class="event-modal-card">
                                    <header class="event-modal-header">
                                        <span class="event-modal-icon" aria-hidden="true">🏛</span>
                                        <div>
                                            <h2 id="club-mod-title-{{ $club->MaCLB }}">Kiểm duyệt &amp; Trạng thái CLB</h2>
                                            <p>{{ $club->TenCLB }} (CLB-{{ str_pad((string) $club->MaCLB, 4, '0', STR_PAD_LEFT) }})</p>
                                        </div>
                                        <button type="button" class="event-modal-close" data-close-admin-dialog aria-label="Đóng">×</button>
                                    </header>
                                    <form method="POST" action="{{ route('admin.clubs.moderate', $club->MaCLB) }}" class="event-modal-form">
                                        @csrf
                                        @method('PATCH')
                                        <div class="event-modal-body" style="padding: 18px; display: grid; gap: 14px;">
                                            <label class="event-field">
                                                <span>Trạng thái hoạt động</span>
                                                <select class="event-input" name="TrangThai">
                                                    <option value="{{ \App\Enums\CauLacBoTrangThai::DANG_HOAT_DONG->value }}" @selected($status === \App\Enums\CauLacBoTrangThai::DANG_HOAT_DONG)>Duyệt / Đang hoạt động</option>
                                                    <option value="{{ \App\Enums\CauLacBoTrangThai::CHO_DUYET->value }}" @selected($status === \App\Enums\CauLacBoTrangThai::CHO_DUYET)>Chờ duyệt</option>
                                                    <option value="{{ \App\Enums\CauLacBoTrangThai::TAM_DUNG->value }}" @selected($status === \App\Enums\CauLacBoTrangThai::TAM_DUNG)>Tạm dừng</option>
                                                    <option value="{{ \App\Enums\CauLacBoTrangThai::BI_KHOA->value }}" @selected($status === \App\Enums\CauLacBoTrangThai::BI_KHOA)>Khóa CLB</option>
                                                    <option value="{{ \App\Enums\CauLacBoTrangThai::NGUNG_HOAT_DONG->value }}" @selected($status === \App\Enums\CauLacBoTrangThai::NGUNG_HOAT_DONG)>Ngừng hoạt động CLB</option>
                                                    <option value="{{ \App\Enums\CauLacBoTrangThai::TU_CHOI->value }}" @selected($status === \App\Enums\CauLacBoTrangThai::TU_CHOI)>Từ chối phê duyệt</option>
                                                </select>
                                            </label>

                                            <label class="event-field">
                                                <span>Ghi chú / Lý do (tùy chọn)</span>
                                                <textarea class="admin-textarea" name="LyDoTrangThai" rows="3" placeholder="Nhập lý do khóa, ngừng hoạt động hoặc ghi chú phê duyệt...">{{ $club->LyDoTrangThai }}</textarea>
                                            </label>
                                        </div>
                                        <footer class="event-modal-footer">
                                            <button type="button" class="secondary-button" data-close-admin-dialog>Hủy bỏ</button>
                                            <button type="submit" class="primary-button">Cập nhật trạng thái</button>
                                        </footer>
                                    </form>
                                </section>
                            </dialog>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="empty-state">
                                        <strong>Không có câu lạc bộ nào phù hợp</strong>
                                        <span>Thử thay đổi bộ lọc hoặc từ khóa tìm kiếm.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="panel-bottom">
                <span>Hiển thị {{ $clubs->firstItem() ?? 0 }}–{{ $clubs->lastItem() ?? 0 }} trong {{ $clubs->total() }} câu lạc bộ</span>
                @if ($clubs->hasPages())
                    {{ $clubs->onEachSide(1)->links('pagination::bootstrap-5') }}
                @endif
            </div>
        </section>
    </div>
@endsection
