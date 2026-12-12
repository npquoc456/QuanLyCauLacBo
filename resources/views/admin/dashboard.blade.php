@extends('layouts.main')

@section('title', 'Dashboard Quản trị viên | UIT Club')

@section('content')
    <div class="admin-shell">
        @include('admin._nav')

        <section class="admin-hero">
            <div>
                <div class="admin-hero-eyebrow"><i></i> BẢNG ĐIỀU KHIỂN QUẢN TRỊ TOÀN HỆ THỐNG</div>
                <h1>Thống kê &amp; Điều hành UIT Club</h1>
                <p>Theo dõi tổng số sinh viên, câu lạc bộ, sự kiện, lượt đăng ký, lượt check-in và kiểm duyệt hoạt động toàn trường.</p>
            </div>
            <div class="admin-hero-actions">
                @if (auth()->user()?->hasAdminPermission(\App\Enums\AdminQuyen::CLUBS))
                    <a class="admin-hero-btn" href="{{ route('admin.clubs.index', ['status' => \App\Enums\CauLacBoTrangThai::CHO_DUYET->value]) }}">
                        <i class="bi bi-check2-circle"></i> CLB chờ duyệt ({{ $stats['pending_clubs'] }})
                    </a>
                @endif
                @if (auth()->user()?->hasAdminPermission(\App\Enums\AdminQuyen::EVENTS))
                    <a class="admin-hero-btn" href="{{ route('admin.events.index') }}">
                        <i class="bi bi-shield-check"></i> Kiểm duyệt sự kiện
                    </a>
                @endif
            </div>
        </section>

        {{-- 5 KPI chính theo yêu cầu Dashboard Admin --}}
        <section class="admin-kpi-grid" aria-label="Thống kê tổng quan hệ thống">
            <article class="admin-kpi-card">
                <div class="admin-kpi-top">
                    <span>Tổng số sinh viên</span>
                    <span class="admin-kpi-icon"><i class="bi bi-mortarboard-fill"></i></span>
                </div>
                <strong class="admin-kpi-value">{{ number_format($stats['students']) }}</strong>
                <div class="admin-kpi-meta">
                    <span>Hoạt động: {{ $stats['active_students'] }}</span>
                    <span>· Bị khóa: {{ $stats['locked_students'] }}</span>
                    <span>· Admin: {{ $stats['admins'] }}</span>
                </div>
            </article>

            <article class="admin-kpi-card is-amber">
                <div class="admin-kpi-top">
                    <span>Tổng số CLB</span>
                    <span class="admin-kpi-icon"><i class="bi bi-people-fill"></i></span>
                </div>
                <strong class="admin-kpi-value">{{ number_format($stats['clubs']) }}</strong>
                <div class="admin-kpi-meta">
                    <span>Hoạt động: {{ $stats['active_clubs'] }}</span>
                    <span>· Chờ duyệt: {{ $stats['pending_clubs'] }}</span>
                    <span>· Khóa/Ngừng: {{ $stats['locked_clubs'] }}</span>
                </div>
            </article>

            <article class="admin-kpi-card is-purple">
                <div class="admin-kpi-top">
                    <span>Tổng số sự kiện</span>
                    <span class="admin-kpi-icon"><i class="bi bi-calendar-event-fill"></i></span>
                </div>
                <strong class="admin-kpi-value">{{ number_format($stats['events']) }}</strong>
                <div class="admin-kpi-meta">
                    <span>Công khai: {{ $stats['public_events'] }}</span>
                    <span>· Nội bộ: {{ $stats['internal_events'] }}</span>
                    <span>· Ẩn/Hủy: {{ $stats['violating_events'] }}</span>
                </div>
            </article>

            <article class="admin-kpi-card">
                <div class="admin-kpi-top">
                    <span>Lượt đăng ký</span>
                    <span class="admin-kpi-icon"><i class="bi bi-journal-check"></i></span>
                </div>
                <strong class="admin-kpi-value">{{ number_format($stats['registrations']) }}</strong>
                <div class="admin-kpi-meta">
                    <span>Đăng ký hợp lệ</span>
                    <span>· Đã hủy: {{ number_format($stats['cancelled_registrations']) }}</span>
                </div>
            </article>

            <article class="admin-kpi-card is-green">
                <div class="admin-kpi-top">
                    <span>Lượt check-in</span>
                    <span class="admin-kpi-icon"><i class="bi bi-qr-code-scan"></i></span>
                </div>
                <strong class="admin-kpi-value">{{ number_format($stats['check_ins']) }}</strong>
                <div class="admin-kpi-meta">
                    <span>Tỷ lệ: {{ $stats['check_in_rate'] }}%</span>
                    <span>· QR: {{ $stats['qr_check_ins'] }}</span>
                    <span>· Thủ công: {{ $stats['manual_check_ins'] }}</span>
                </div>
            </article>
        </section>

        <section class="admin-dashboard-grid">
            <article class="admin-panel">
                <div class="admin-panel-head">
                    <div>
                        <h2>Phân bổ trạng thái CLB &amp; Kiểm duyệt Sự kiện</h2>
                        <small>Theo dõi nhanh sức khỏe vận hành trên toàn hệ thống</small>
                    </div>
                    <a class="admin-link-more" href="{{ route('admin.categories.index') }}">Danh mục: {{ $stats['club_categories'] + $stats['event_categories'] + $stats['shared_categories'] }} mục →</a>
                </div>
                <div class="admin-stat-bars">
                    @php
                        $clubTotal = max(1, $stats['clubs']);
                        $eventTotal = max(1, $stats['events']);
                        $regTotal = max(1, $stats['registrations']);
                    @endphp
                    <div class="admin-bar-row">
                        <div class="admin-bar-labels">
                            <span>CLB đang hoạt động</span>
                            <span>{{ $stats['active_clubs'] }} / {{ $stats['clubs'] }}</span>
                        </div>
                        <div class="admin-bar-track"><span class="admin-bar-fill is-green" style="width: {{ round($stats['active_clubs'] / $clubTotal * 100) }}%"></span></div>
                    </div>
                    <div class="admin-bar-row">
                        <div class="admin-bar-labels">
                            <span>CLB chờ phê duyệt</span>
                            <span>{{ $stats['pending_clubs'] }} / {{ $stats['clubs'] }}</span>
                        </div>
                        <div class="admin-bar-track"><span class="admin-bar-fill is-amber" style="width: {{ round($stats['pending_clubs'] / $clubTotal * 100) }}%"></span></div>
                    </div>
                    <div class="admin-bar-row">
                        <div class="admin-bar-labels">
                            <span>Sự kiện đã duyệt / hiển thị</span>
                            <span>{{ $stats['approved_events'] }} / {{ $stats['events'] }}</span>
                        </div>
                        <div class="admin-bar-track"><span class="admin-bar-fill" style="width: {{ round($stats['approved_events'] / $eventTotal * 100) }}%"></span></div>
                    </div>
                    <div class="admin-bar-row">
                        <div class="admin-bar-labels">
                            <span>Sự kiện ẩn / hủy vi phạm</span>
                            <span>{{ $stats['violating_events'] }} / {{ $stats['events'] }}</span>
                        </div>
                        <div class="admin-bar-track"><span class="admin-bar-fill is-red" style="width: {{ round($stats['violating_events'] / $eventTotal * 100) }}%"></span></div>
                    </div>
                    <div class="admin-bar-row">
                        <div class="admin-bar-labels">
                            <span>Tỷ lệ sinh viên check-in / tổng lượt đăng ký</span>
                            <span>{{ $stats['check_ins'] }} / {{ $stats['registrations'] }} ({{ $stats['check_in_rate'] }}%)</span>
                        </div>
                        <div class="admin-bar-track"><span class="admin-bar-fill is-green" style="width: {{ min(100, round($stats['check_ins'] / $regTotal * 100)) }}%"></span></div>
                    </div>
                </div>
            </article>

            <article class="admin-panel">
                <div class="admin-panel-head">
                    <div>
                        <h2>CLB chờ phê duyệt</h2>
                        <small>Các CLB mới đăng ký cần Admin xét duyệt trước khi hoạt động</small>
                    </div>
                    <a class="admin-link-more" href="{{ route('admin.clubs.index') }}">Quản lý CLB →</a>
                </div>
                @if ($pendingClubs->isEmpty())
                    <div class="empty-state" style="padding: 20px;">
                        <strong>Không có CLB nào đang chờ duyệt</strong>
                        <span>Tất cả câu lạc bộ mới đều đã được xử lý.</span>
                    </div>
                @else
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Câu lạc bộ</th>
                                    <th>Ngày tạo</th>
                                    <th style="text-align: right;">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($pendingClubs as $club)
                                    <tr>
                                        <td>
                                            <strong>{{ $club->TenCLB }}</strong>
                                            <div style="font-size: 10px; color: var(--text-faint);">
                                                {{ $club->danhMuc?->TenDanhMuc ?? ($club->MaDanhMucCLB ? 'Danh mục #'.$club->MaDanhMucCLB : 'Chưa phân loại') }}
                                            </div>
                                        </td>
                                        <td>{{ $club->NgayTao?->format('d/m/Y') ?? '—' }}</td>
                                        <td style="text-align: right;">
                                            <form method="POST" action="{{ route('admin.clubs.moderate', $club->MaCLB) }}" style="display: inline-flex;">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="TrangThai" value="{{ \App\Enums\CauLacBoTrangThai::DANG_HOAT_DONG->value }}">
                                                <button type="submit" class="admin-btn is-success">Duyệt CLB</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </article>
        </section>

        <section class="admin-dashboard-grid">
            <article class="admin-panel">
                <div class="admin-panel-head">
                    <div>
                        <h2>Sự kiện toàn hệ thống gần đây</h2>
                        <small>Theo dõi lượt đăng ký, check-in và kiểm duyệt nhanh</small>
                    </div>
                    <a class="admin-link-more" href="{{ route('admin.events.index') }}">Xem toàn bộ sự kiện →</a>
                </div>
                @if ($recentEvents->isEmpty())
                    <div class="empty-state" style="padding: 20px;">
                        <strong>Chưa có sự kiện nào trên hệ thống</strong>
                    </div>
                @else
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Sự kiện</th>
                                    <th>ĐK / Check-in</th>
                                    <th>Kiểm duyệt</th>
                                    <th style="text-align: right;">Chi tiết</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recentEvents as $event)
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
                                            <div style="font-size: 10px; color: var(--text-faint);">{{ $event->cauLacBo?->TenCLB ?? 'Sự kiện chung' }}</div>
                                        </td>
                                        <td>{{ $event->active_registrations_count }} ĐK · {{ $event->check_ins_count }} check-in</td>
                                        <td><span class="admin-badge {{ $modBadge }}">{{ $modStatus->label() }}</span></td>
                                        <td style="text-align: right;">
                                            <a class="admin-btn" href="{{ route('admin.events.show', $event->MaSuKien) }}">Xem</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </article>

            <article class="admin-panel">
                <div class="admin-panel-head">
                    <div>
                        <h2>Lượt check-in mới nhất</h2>
                        <small>Ghi nhận điểm danh QR và thủ công trên toàn hệ thống</small>
                    </div>
                    <a class="admin-link-more" href="{{ route('admin.accounts.index') }}">Danh sách tài khoản →</a>
                </div>
                @if ($recentCheckIns->isEmpty())
                    <div class="empty-state" style="padding: 20px;">
                        <strong>Chưa có lượt check-in nào</strong>
                    </div>
                @else
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Sinh viên</th>
                                    <th>Sự kiện</th>
                                    <th>Thời gian</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recentCheckIns as $checkIn)
                                    <tr>
                                        <td>
                                            <strong>{{ $checkIn->nguoiDung?->HoTen ?? 'Không rõ' }}</strong>
                                            <div style="font-size: 10px; color: var(--text-faint);">{{ $checkIn->nguoiDung?->MSSV ?? '—' }}</div>
                                        </td>
                                        <td>{{ $checkIn->suKien?->TenSuKien ?? '—' }}</td>
                                        <td>{{ $checkIn->ThoiGianCheckIn?->format('H:i d/m/Y') ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </article>
        </section>
    </div>
@endsection
