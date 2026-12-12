@extends('layouts.main')

@section('title', 'Kiểm duyệt Sự kiện toàn hệ thống | Admin UIT Club')

@section('content')
    <div class="admin-shell">
        @include('admin._nav')

        <section class="page-intro" style="margin-bottom: 0;">
            <div>
                <div class="eyebrow">ADMIN <span>/</span> KIỂM DUYỆT SỰ KIỆN</div>
                <h1>Danh sách Sự kiện toàn hệ thống &amp; Kiểm duyệt</h1>
                <p>Xem toàn bộ sự kiện từ các CLB, kiểm tra chi tiết, duyệt hoặc ẩn / hủy sự kiện vi phạm quy định.</p>
            </div>
        </section>

        <section class="admin-kpi-grid" aria-label="Thống kê sự kiện">
            <article class="admin-kpi-card">
                <div class="admin-kpi-top"><span>Tổng sự kiện</span><span class="admin-kpi-icon"><i class="bi bi-calendar3"></i></span></div>
                <strong class="admin-kpi-value">{{ $stats['total'] }}</strong>
                <span class="admin-kpi-meta">Toàn hệ thống</span>
            </article>
            <article class="admin-kpi-card is-green">
                <div class="admin-kpi-top"><span>Đã duyệt / Hiển thị</span><span class="admin-kpi-icon"><i class="bi bi-check2-circle"></i></span></div>
                <strong class="admin-kpi-value">{{ $stats['approved'] }}</strong>
                <span class="admin-kpi-meta">Đang hiển thị trên Cổng ĐK</span>
            </article>
            <article class="admin-kpi-card is-amber">
                <div class="admin-kpi-top"><span>Chờ kiểm duyệt</span><span class="admin-kpi-icon"><i class="bi bi-hourglass-split"></i></span></div>
                <strong class="admin-kpi-value">{{ $stats['pending'] }}</strong>
                <span class="admin-kpi-meta">Cần Admin xem xét</span>
            </article>
            <article class="admin-kpi-card">
                <div class="admin-kpi-top"><span>Đã ẩn</span><span class="admin-kpi-icon"><i class="bi bi-eye-slash"></i></span></div>
                <strong class="admin-kpi-value">{{ $stats['hidden'] }}</strong>
                <span class="admin-kpi-meta">Tạm ẩn khỏi sinh viên</span>
            </article>
            <article class="admin-kpi-card is-purple">
                <div class="admin-kpi-top"><span>Đã hủy (vi phạm)</span><span class="admin-kpi-icon"><i class="bi bi-x-octagon"></i></span></div>
                <strong class="admin-kpi-value">{{ $stats['cancelled'] }}</strong>
                <span class="admin-kpi-meta">Bị đình chỉ tổ chức</span>
            </article>
        </section>

        <section class="admin-panel">
            <div class="admin-filter-bar">
                <div class="admin-filter-pills">
                    <a class="admin-pill {{ $filters['moderation'] === '' ? 'is-active' : '' }}" href="{{ route('admin.events.index', array_filter(['q' => $filters['search'] ?: null, 'ma_clb' => $filters['club_id'], 'danh_muc' => $filters['category_id']])) }}">
                        Tất cả <b>{{ $stats['total'] }}</b>
                    </a>
                    <a class="admin-pill {{ $filters['moderation'] === \App\Enums\SuKienKiemDuyet::DA_DUYET->value ? 'is-active' : '' }}" href="{{ route('admin.events.index', array_filter(['moderation' => \App\Enums\SuKienKiemDuyet::DA_DUYET->value, 'q' => $filters['search'] ?: null, 'ma_clb' => $filters['club_id'], 'danh_muc' => $filters['category_id']])) }}">
                        Đã duyệt <b>{{ $stats['approved'] }}</b>
                    </a>
                    <a class="admin-pill {{ $filters['moderation'] === \App\Enums\SuKienKiemDuyet::CHO_DUYET->value ? 'is-active' : '' }}" href="{{ route('admin.events.index', array_filter(['moderation' => \App\Enums\SuKienKiemDuyet::CHO_DUYET->value, 'q' => $filters['search'] ?: null, 'ma_clb' => $filters['club_id'], 'danh_muc' => $filters['category_id']])) }}">
                        Chờ kiểm duyệt <b>{{ $stats['pending'] }}</b>
                    </a>
                    <a class="admin-pill {{ $filters['moderation'] === \App\Enums\SuKienKiemDuyet::DA_AN->value ? 'is-active' : '' }}" href="{{ route('admin.events.index', array_filter(['moderation' => \App\Enums\SuKienKiemDuyet::DA_AN->value, 'q' => $filters['search'] ?: null, 'ma_clb' => $filters['club_id'], 'danh_muc' => $filters['category_id']])) }}">
                        Đã ẩn <b>{{ $stats['hidden'] }}</b>
                    </a>
                    <a class="admin-pill {{ $filters['moderation'] === \App\Enums\SuKienKiemDuyet::DA_HUY->value ? 'is-active' : '' }}" href="{{ route('admin.events.index', array_filter(['moderation' => \App\Enums\SuKienKiemDuyet::DA_HUY->value, 'q' => $filters['search'] ?: null, 'ma_clb' => $filters['club_id'], 'danh_muc' => $filters['category_id']])) }}">
                        Đã hủy <b>{{ $stats['cancelled'] }}</b>
                    </a>
                </div>

                <form class="admin-search-row" method="GET" action="{{ route('admin.events.index') }}">
                    @if ($filters['moderation'] !== '')
                        <input type="hidden" name="moderation" value="{{ $filters['moderation'] }}">
                    @endif
                    <select class="admin-select" name="ma_clb" aria-label="Lọc theo CLB">
                        <option value="">Tất cả CLB</option>
                        @foreach ($clubs as $club)
                            <option value="{{ $club->MaCLB }}" @selected((int) $filters['club_id'] === $club->MaCLB)>
                                {{ $club->TenCLB }}
                            </option>
                        @endforeach
                    </select>
                    <select class="admin-select" name="danh_muc" aria-label="Lọc theo loại sự kiện">
                        <option value="">Tất cả loại sự kiện</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->MaDanhMucSuKien }}" @selected((int) $filters['category_id'] === $category->MaDanhMucSuKien)>
                                {{ $category->TenDanhMuc }}
                            </option>
                        @endforeach
                    </select>
                    <input class="admin-input" type="search" name="q" value="{{ $filters['search'] }}" placeholder="Tìm tên sự kiện, địa điểm, CLB...">
                    <button class="admin-btn is-primary" type="submit">Lọc</button>
                    @if ($filters['search'] !== '' || $filters['moderation'] !== '' || $filters['club_id'] !== null || $filters['category_id'] !== null)
                        <a class="admin-btn" href="{{ route('admin.events.index') }}">Đặt lại</a>
                    @endif
                </form>
            </div>

            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Sự kiện &amp; CLB tổ chức</th>
                            <th>Thời gian &amp; Địa điểm</th>
                            <th>Đăng ký / Check-in</th>
                            <th>Kiểm duyệt</th>
                            <th style="text-align: right;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($events as $event)
                            @php
                                $modStatus = $event->TrangThaiKiemDuyet ?? \App\Enums\SuKienKiemDuyet::DA_DUYET;
                                $modBadge = match ($modStatus) {
                                    \App\Enums\SuKienKiemDuyet::DA_DUYET => 'is-green',
                                    \App\Enums\SuKienKiemDuyet::CHO_DUYET => 'is-amber',
                                    \App\Enums\SuKienKiemDuyet::DA_AN => 'is-slate',
                                    \App\Enums\SuKienKiemDuyet::DA_HUY => 'is-red',
                                };
                            @endphp
                            <tr>
                                <td>
                                    <strong>{{ $event->TenSuKien }}</strong>
                                    <div style="display: flex; flex-wrap: wrap; gap: 5px; margin-top: 4px;">
                                        <span class="admin-badge is-blue">{{ $event->cauLacBo?->TenCLB ?? 'Sự kiện chung' }}</span>
                                        <span class="admin-badge is-slate">{{ $event->LoaiSuKien?->label() ?? 'Không rõ' }}</span>
                                        @if ($event->danhMuc || $event->MaDanhMucSuKien)
                                            <span class="admin-badge is-purple">{{ $event->danhMuc?->TenDanhMuc ?? 'Danh mục #'.$event->MaDanhMucSuKien }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <strong>{{ $event->ThoiGianBatDau?->format('H:i d/m/Y') ?? '—' }}</strong>
                                    <div style="font-size: 10px; color: var(--text-faint);">
                                        {{ $event->DiaDiem ?: 'Chưa cập nhật địa điểm' }} · {{ $event->trang_thai->label() }}
                                    </div>
                                </td>
                                <td>
                                    <strong>{{ $event->active_registrations_count }} / {{ $event->SoLuongToiDa > 0 ? $event->SoLuongToiDa : '∞' }} ĐK</strong>
                                    <div style="font-size: 10px; color: var(--text-faint);">
                                        {{ $event->check_ins_count }} lượt check-in
                                    </div>
                                </td>
                                <td>
                                    <span class="admin-badge {{ $modBadge }}">{{ $modStatus->label() }}</span>
                                    @if ($event->LyDoKiemDuyet)
                                        <span class="admin-reason-note">{{ $event->LyDoKiemDuyet }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="admin-actions">
                                        <a class="admin-btn is-primary" href="{{ route('admin.events.show', $event->MaSuKien) }}">Chi tiết</a>

                                        @if ($modStatus !== \App\Enums\SuKienKiemDuyet::DA_DUYET)
                                            <form method="POST" action="{{ route('admin.events.moderate', $event->MaSuKien) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="TrangThaiKiemDuyet" value="{{ \App\Enums\SuKienKiemDuyet::DA_DUYET->value }}">
                                                <button type="submit" class="admin-btn is-success">Duyệt hiển thị</button>
                                            </form>
                                        @endif

                                        <button type="button" class="admin-btn is-warning" data-open-admin-dialog="event-moderate-{{ $event->MaSuKien }}">
                                            Kiểm duyệt / Ẩn-Hủy
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <dialog class="event-modal club-modal" id="event-moderate-{{ $event->MaSuKien }}" aria-labelledby="event-mod-title-{{ $event->MaSuKien }}">
                                <section class="event-modal-card">
                                    <header class="event-modal-header">
                                        <span class="event-modal-icon" aria-hidden="true">⚖</span>
                                        <div>
                                            <h2 id="event-mod-title-{{ $event->MaSuKien }}">Kiểm duyệt sự kiện</h2>
                                            <p>{{ $event->TenSuKien }} (SK-{{ str_pad((string) $event->MaSuKien, 4, '0', STR_PAD_LEFT) }})</p>
                                        </div>
                                        <button type="button" class="event-modal-close" data-close-admin-dialog aria-label="Đóng">×</button>
                                    </header>
                                    <form method="POST" action="{{ route('admin.events.moderate', $event->MaSuKien) }}" class="event-modal-form">
                                        @csrf
                                        @method('PATCH')
                                        <div class="event-modal-body" style="padding: 18px; display: grid; gap: 14px;">
                                            <label class="event-field">
                                                <span>Quyết định kiểm duyệt</span>
                                                <select class="event-input" name="TrangThaiKiemDuyet">
                                                    <option value="{{ \App\Enums\SuKienKiemDuyet::DA_DUYET->value }}" @selected($modStatus === \App\Enums\SuKienKiemDuyet::DA_DUYET)>Duyệt / Hiển thị công khai</option>
                                                    <option value="{{ \App\Enums\SuKienKiemDuyet::CHO_DUYET->value }}" @selected($modStatus === \App\Enums\SuKienKiemDuyet::CHO_DUYET)>Chờ kiểm duyệt (tạm giữ)</option>
                                                    <option value="{{ \App\Enums\SuKienKiemDuyet::DA_AN->value }}" @selected($modStatus === \App\Enums\SuKienKiemDuyet::DA_AN)>Ẩn sự kiện (vi phạm quy định)</option>
                                                    <option value="{{ \App\Enums\SuKienKiemDuyet::DA_HUY->value }}" @selected($modStatus === \App\Enums\SuKienKiemDuyet::DA_HUY)>Hủy sự kiện (vi phạm quy định)</option>
                                                </select>
                                            </label>
                                            <label class="event-field">
                                                <span>Lý do kiểm duyệt / vi phạm</span>
                                                <textarea class="admin-textarea" name="LyDoKiemDuyet" rows="3" placeholder="Nhập lý do ẩn, hủy hoặc ghi chú kiểm duyệt cho CLB...">{{ $event->LyDoKiemDuyet }}</textarea>
                                            </label>
                                        </div>
                                        <footer class="event-modal-footer">
                                            <button type="button" class="secondary-button" data-close-admin-dialog>Hủy bỏ</button>
                                            <button type="submit" class="primary-button">Lưu kiểm duyệt</button>
                                        </footer>
                                    </form>
                                </section>
                            </dialog>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="empty-state">
                                        <strong>Không có sự kiện nào phù hợp</strong>
                                        <span>Thử đổi từ khóa hoặc bộ lọc.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="panel-bottom">
                <span>Hiển thị {{ $events->firstItem() ?? 0 }}–{{ $events->lastItem() ?? 0 }} trong {{ $events->total() }} sự kiện</span>
                @if ($events->hasPages())
                    {{ $events->onEachSide(1)->links('pagination::bootstrap-5') }}
                @endif
            </div>
        </section>
    </div>
@endsection
