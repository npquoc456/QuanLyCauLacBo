@extends('layouts.main')

@section('title', 'Cổng Đăng ký Hoạt động & Sự kiện | UniClub')

@push('styles')
    <link href="{{ asset('css/portal.css') }}?v={{ filemtime(public_path('css/portal.css')) }}" rel="stylesheet">
@endpush

@section('content')
    <div class="portal-shell">
        <section class="page-intro mb-0">
            <div>
                <div class="eyebrow">UNICLUB <span>·</span> CỔNG ĐĂNG KÝ SỰ KIỆN &amp; CLB</div>
                <h1>Cổng Đăng ký Hoạt động &amp; Sự kiện</h1>
                <p>Khám phá các sự kiện, hội thảo chuyên môn và đợt tuyển thành viên CLB đang mở đơn. Đăng ký tham gia nhanh chóng và đồng bộ điểm danh QR.</p>
            </div>
        </section>

        @if (session('success'))
            <div class="portal-alert portal-alert-success" role="alert">
                <i class="bi bi-check-circle-fill"></i>
                <span>{{ session('success') }}</span>
                <button type="button" class="portal-alert-close" onclick="this.closest('.portal-alert').remove()" aria-label="Đóng">&times;</button>
            </div>
        @endif

        @if ($errors->has('portal_error'))
            <div class="portal-alert portal-alert-danger" role="alert">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <span>{{ $errors->first('portal_error') }}</span>
                <button type="button" class="portal-alert-close" onclick="this.closest('.portal-alert').remove()" aria-label="Đóng">&times;</button>
            </div>
        @endif

        {{-- Banner thống kê nền tối khớp Ảnh 1 & UniClub --}}
        <section class="portal-hero-banner" aria-label="Tổng quan cổng đăng ký">
            <div class="portal-hero-top">
                <div>
                    <div class="portal-hero-metrics">
                        <strong>{{ $stats['open_events'] }}</strong>
                        <span>sự kiện mở đăng ký</span>
                        <i>&bull;</i>
                        <strong class="is-accent">{{ $stats['open_recruitments'] }}</strong>
                        <span>CLB tuyển quân</span>
                    </div>
                    <div class="portal-hero-sub">
                        CÔNG KHAI: {{ $stats['public_events'] }}
                        <span class="mx-1">&bull;</span>
                        NỘI BỘ CLB: {{ $stats['internal_events'] }}
                        <span class="mx-1">&bull;</span>
                        ĐỢT TUYỂN ĐANG MỞ: <em>{{ $stats['open_recruitments'] }} CLB</em>
                    </div>
                </div>

                <div class="portal-hero-pills">
                    <span class="portal-status-pill">
                        <i class="is-green"></i>
                        Đang mở nhận đơn: <b>{{ $stats['total_open'] }}</b>
                    </span>
                    <span class="portal-status-pill">
                        <i class="is-amber"></i>
                        Sắp đóng đơn: <b>{{ $stats['closing_soon'] }}</b>
                    </span>
                </div>
            </div>
        </section>

        {{-- PHẦN 1: DANH SÁCH SỰ KIỆN MỞ ĐĂNG KÝ --}}
        <section class="portal-events-panel" id="su-kien-mo-dang-ky">
            <div class="portal-panel-header">
                <div class="portal-panel-title">
                    <h2>Danh sách sự kiện mở đăng ký</h2>
                    <span class="portal-count-badge">{{ $eventCounts['all'] }}</span>
                </div>

                <form method="GET" action="{{ route('portal.index') }}" class="portal-search-form">
                    <input type="hidden" name="event_filter" value="{{ $filters['event_filter'] }}">
                    <input type="hidden" name="club_filter" value="{{ $filters['club_filter'] }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m16 16 4 4"></path></svg>
                    <input
                        type="search"
                        name="q"
                        placeholder="Tìm tên sự kiện, câu lạc bộ, địa điểm..."
                        value="{{ $filters['search'] }}"
                        aria-label="Tìm kiếm sự kiện"
                    >
                    @if ($filters['search'] !== '')
                        <a href="{{ route('portal.index', ['event_filter' => $filters['event_filter'], 'club_filter' => $filters['club_filter']]) }}"
                           class="portal-search-clear"
                           title="Xóa từ khóa">&times;</a>
                    @endif
                    <button type="submit" class="portal-search-submit">Tìm</button>
                </form>
            </div>

            @php
                $eventFilterTabs = [
                    'all' => ['label' => 'Tất cả', 'count' => $eventCounts['all']],
                    'public' => ['label' => 'Công khai', 'count' => $eventCounts['public']],
                    'internal' => ['label' => 'Nội bộ CLB', 'count' => $eventCounts['internal']],
                    'almost_full' => ['label' => 'Sắp hết chỗ', 'count' => $eventCounts['almost_full']],
                ];
                if (auth()->check()) {
                    $eventFilterTabs['registered'] = ['label' => 'Đã đăng ký', 'count' => $eventCounts['registered']];
                }
            @endphp
            <div class="portal-filter-bar">
                @foreach ($eventFilterTabs as $key => $tab)
                    <a
                        href="{{ route('portal.index', array_filter([
                            'q' => $filters['search'] ?: null,
                            'event_filter' => $key === 'all' ? null : $key,
                            'club_filter' => $filters['club_filter'] === 'all' ? null : $filters['club_filter'],
                        ])) }}"
                        class="portal-filter-btn {{ $filters['event_filter'] === $key ? 'is-active' : '' }}"
                    >
                        {{ $tab['label'] }} ({{ $tab['count'] }})
                    </a>
                @endforeach
            </div>

            @if ($events->isEmpty())
                <div class="empty-state">
                    <strong>Hiện chưa có sự kiện nào phù hợp với bộ lọc</strong>
                    <span>Thử xóa từ khóa tìm kiếm hoặc quay lại sau khi CLB mở sự kiện mới.</span>
                </div>
            @else
                <div class="portal-table-wrap">
                    <table class="portal-table">
                        <thead>
                            <tr>
                                <th scope="col">Sự kiện / Đơn vị tổ chức</th>
                                <th scope="col">Thời gian &amp; Địa điểm</th>
                                <th scope="col">Quy mô &amp; Chỗ trống</th>
                                <th scope="col">Phân loại &amp; Hạn ĐK</th>
                                <th scope="col">Trạng thái</th>
                                <th scope="col" class="text-end">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($events as $event)
                                @php
                                    $eventCode = 'SK-' . str_pad((string) $event->MaSuKien, 4, '0', STR_PAD_LEFT);
                                    $clubCode = $event->MaCLB ? 'CLB-' . str_pad((string) $event->MaCLB, 4, '0', STR_PAD_LEFT) : null;
                                    $clubName = $event->cauLacBo?->TenCLB ?? 'UniClub';
                                    $timeDisplay = ($event->ThoiGianBatDau?->format('H:i') ?? '--:--')
                                        . ' - '
                                        . ($event->ThoiGianKetThuc?->format('H:i') ?? '--:--')
                                        . ' · '
                                        . ($event->ThoiGianBatDau?->format('d/m/Y') ?? 'Chưa cập nhật');
                                @endphp
                                <tr>
                                    <td>
                                        <div class="portal-event-cell">
                                            @if ($event->URLAnhNen)
                                                <img
                                                    src="{{ $event->URLAnhNen }}"
                                                    alt="Ảnh sự kiện {{ $event->TenSuKien }}"
                                                    class="portal-event-thumb"
                                                    onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='inline-grid';"
                                                >
                                                <span class="portal-event-icon" style="display: none;" aria-hidden="true">
                                                    <i class="bi bi-calendar-event"></i>
                                                </span>
                                            @else
                                                <span class="portal-event-icon" aria-hidden="true">
                                                    <i class="bi bi-calendar-event"></i>
                                                </span>
                                            @endif
                                            <div class="portal-event-info">
                                                <div class="portal-event-title-row">
                                                    <span class="portal-event-title">{{ $event->TenSuKien }}</span>
                                                    <span class="portal-code-badge">{{ $eventCode }}</span>
                                                </div>
                                                <div class="portal-club-meta">
                                                    <span>{{ $clubName }}</span>
                                                    @if ($clubCode)
                                                        <span class="portal-club-badge">{{ $clubCode }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <td>
                                        <div class="portal-time-cell">
                                            <span class="portal-time-main">
                                                {{ $event->ThoiGianBatDau?->format('H:i') }} – {{ $event->ThoiGianKetThuc?->format('H:i · d/m/Y') }}
                                            </span>
                                            <span class="portal-time-sub">
                                                <i class="bi bi-geo-alt me-1"></i>{{ $event->DiaDiem ?: 'Chưa cập nhật địa điểm' }}
                                            </span>
                                        </div>
                                    </td>

                                    <td>
                                        @if ($event->SoLuongToiDa > 0)
                                            <div class="portal-slot-cell">
                                                <div class="portal-slot-top">
                                                    <span>Đã đăng ký <strong>{{ $event->registered_count }}/{{ $event->SoLuongToiDa }}</strong></span>
                                                    @if ($event->is_full)
                                                        <span class="portal-slot-remain is-full">Hết chỗ</span>
                                                    @elseif ($event->is_almost_full)
                                                        <span class="portal-slot-remain is-warn">Còn {{ $event->remaining_slots }} chỗ</span>
                                                    @else
                                                        <span class="portal-slot-remain is-open">Còn {{ $event->remaining_slots }}</span>
                                                    @endif
                                                </div>
                                                <div class="portal-progress" role="progressbar" aria-valuenow="{{ $event->fill_percent }}" aria-valuemin="0" aria-valuemax="100">
                                                    <span
                                                        class="portal-progress-bar {{ $event->is_full ? 'is-full' : ($event->is_almost_full ? 'is-warn' : '') }}"
                                                        style="width: {{ $event->fill_percent }}%;"
                                                    ></span>
                                                </div>
                                            </div>
                                        @else
                                            <div class="portal-slot-top">
                                                <span>Đã đăng ký <strong>{{ $event->registered_count }}</strong></span>
                                                <span class="portal-slot-remain is-open">Không giới hạn</span>
                                            </div>
                                        @endif
                                    </td>

                                    <td>
                                        <div class="portal-benefit-cell">
                                            @if ($event->LoaiSuKien?->value === 'NOI_BO')
                                                <span class="portal-type-pill is-internal">
                                                    <i class="bi bi-shield-lock"></i>{{ $event->PhanLoaiNoiBo?->label() ?? 'Nội bộ CLB' }}
                                                </span>
                                            @else
                                                <span class="portal-type-pill is-public">
                                                    <i class="bi bi-globe2"></i>Công khai
                                                </span>
                                            @endif
                                            <span class="portal-deadline-text">
                                                Hạn ĐK: {{ $event->ThoiGianDongDangKy?->format('d/m/Y H:i') }}
                                            </span>
                                        </div>
                                    </td>

                                    <td>
                                        @if ($event->is_registered)
                                            <span class="portal-status-tag is-registered"><i></i>ĐÃ ĐĂNG KÝ</span>
                                        @elseif ($event->is_full)
                                            <span class="portal-status-tag is-full"><i></i>HẾT CHỖ</span>
                                        @elseif ($event->is_almost_full)
                                            <span class="portal-status-tag is-warn"><i></i>SẮP HẾT CHỖ</span>
                                        @else
                                            <span class="portal-status-tag is-open"><i></i>ĐANG MỞ ĐƠN</span>
                                        @endif
                                    </td>

                                    <td class="text-end">
                                        <div class="portal-action-group">
                                            @auth
                                                <a href="{{ route('sukien.show', $event->MaSuKien) }}" class="portal-btn-detail">
                                                    Chi tiết
                                                </a>
                                            @endauth

                                            @if ($event->is_registered)
                                                @if ($event->user_registration?->TrangThai?->value !== 'DA_CHECK_IN')
                                                    <form method="POST" action="{{ route('portal.events.cancel', $event->MaSuKien) }}" class="d-inline" onsubmit="return confirm('Bạn có chắc muốn hủy đăng ký sự kiện này?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="portal-btn-cancel">Hủy ĐK</button>
                                                    </form>
                                                @else
                                                    <span class="portal-checked-note">
                                                        <i class="bi bi-qr-code-scan me-1"></i>Đã check-in
                                                    </span>
                                                @endif
                                            @elseif ($event->is_full)
                                                <button type="button" class="portal-btn-disabled" disabled>Đã đủ chỗ</button>
                                            @elseif (auth()->check())
                                                <button
                                                    type="button"
                                                    class="portal-btn-register js-open-event-register"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#eventRegisterModal"
                                                    data-event-id="{{ $event->MaSuKien }}"
                                                    data-event-name="{{ $event->TenSuKien }}"
                                                    data-event-club="{{ $clubName }}"
                                                    data-event-time="{{ $timeDisplay }}"
                                                    data-event-location="{{ $event->DiaDiem ?: 'Chưa cập nhật địa điểm' }}"
                                                    data-event-slots="{{ $event->SoLuongToiDa > 0 ? 'Còn ' . $event->remaining_slots . '/' . $event->SoLuongToiDa . ' chỗ' : 'Không giới hạn số lượng' }}"
                                                    data-action-url="{{ route('portal.events.register', $event->MaSuKien) }}"
                                                >
                                                    Đăng ký ngay
                                                </button>
                                            @else
                                                <a href="{{ route('login') }}" class="portal-btn-register">Đăng ký ngay</a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="portal-table-footer">
                    <span>Hiển thị {{ $events->firstItem() }}–{{ $events->lastItem() }} trong {{ $events->total() }} sự kiện</span>
                    @if ($events->hasPages())
                        <div>{{ $events->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
                    @endif
                </div>
            @endif
        </section>

        {{-- PHẦN 2: CLB ĐANG MỞ ĐƠN ĐĂNG KÝ --}}
        <section class="portal-clubs-section" id="clb-dang-mo-don">
            <div class="portal-clubs-heading">
                <div>
                    <h2><i class="bi bi-people-fill"></i> CLB đang mở đơn đăng ký</h2>
                    <p>Các câu lạc bộ, đội nhóm đang tuyển thành viên &amp; cộng tác viên cho nhiệm kỳ mới.</p>
                </div>
                <a href="{{ route('caulacbo.index') }}" class="portal-clubs-more">Xem tất cả CLB &rarr;</a>
            </div>

            @php
                $clubFilterTabs = [
                    'all' => ['label' => 'Tất cả', 'count' => $clubCounts['all'], 'icon' => 'bi-grid'],
                    'closing_soon' => ['label' => 'Sắp đóng đơn (≤ 3 ngày)', 'count' => $clubCounts['closing_soon'], 'icon' => 'bi-hourglass-split'],
                ];
                if (auth()->check()) {
                    $clubFilterTabs['applied'] = ['label' => 'Đã nộp đơn', 'count' => $clubCounts['applied'], 'icon' => 'bi-check2-square'];
                }
            @endphp
            <div class="portal-club-filters">
                @foreach ($clubFilterTabs as $key => $tab)
                    <a
                        href="{{ route('portal.index', array_filter([
                            'q' => $filters['search'] ?: null,
                            'event_filter' => $filters['event_filter'] === 'all' ? null : $filters['event_filter'],
                            'club_filter' => $key === 'all' ? null : $key,
                        ])) }}#clb-dang-mo-don"
                        class="portal-filter-btn {{ $filters['club_filter'] === $key ? 'is-active' : '' }}"
                    >
                        <i class="bi {{ $tab['icon'] }}"></i> {{ $tab['label'] }} ({{ $tab['count'] }})
                    </a>
                @endforeach
            </div>

            @if ($recruitments->isEmpty())
                <div class="portal-events-panel">
                    <div class="empty-state">
                        <strong>Hiện chưa có câu lạc bộ nào mở đợt tuyển phù hợp</strong>
                        <span>Các đợt tuyển thành viên mới sẽ tự động hiển thị tại đây khi mở đơn.</span>
                    </div>
                </div>
            @else
                <div class="portal-club-grid">
                    @foreach ($recruitments as $recruitment)
                        @php
                            $positionsPayload = $recruitment->viTriTuyens->map(function ($position) use ($recruitment): array {
                                return [
                                    'id' => $position->MaViTri,
                                    'name' => $position->TenViTri,
                                    'department' => $position->ban?->TenBan ?: $recruitment->cauLacBo->TenCLB,
                                    'quota' => (int) $position->SoLuong,
                                    'applied' => in_array($position->MaViTri, $recruitment->applied_position_ids, true),
                                ];
                            })->values();
                            $allApplied = $recruitment->viTriTuyens->isNotEmpty()
                                && count($recruitment->applied_position_ids) >= $recruitment->viTriTuyens->count();
                        @endphp
                        <article class="portal-club-card">
                            <div class="portal-club-cover">
                                @if ($recruitment->URLPoster)
                                    <img
                                        src="{{ asset($recruitment->URLPoster) }}"
                                        alt="Poster {{ $recruitment->TenDotTuyen }}"
                                        class="portal-club-poster"
                                        onerror="this.onerror=null;this.src='{{ asset('image/img.png') }}';"
                                    >
                                @elseif ($recruitment->cauLacBo->URLAnhNen)
                                    <img
                                        src="{{ $recruitment->cauLacBo->URLAnhNen }}"
                                        alt="Ảnh bìa {{ $recruitment->cauLacBo->TenCLB }}"
                                        class="portal-club-poster"
                                        onerror="this.onerror=null;this.src='{{ asset('image/img.png') }}';"
                                    >
                                @elseif ($recruitment->cauLacBo->URLLogo)
                                    <img
                                        src="{{ $recruitment->cauLacBo->URLLogo }}"
                                        alt="Logo {{ $recruitment->cauLacBo->TenCLB }}"
                                        class="portal-club-logo-img"
                                        onerror="this.style.display='none';"
                                    >
                                @else
                                    <span class="portal-club-logo-box" aria-hidden="true">
                                        <i class="bi bi-people-fill"></i>
                                    </span>
                                @endif

                                <span class="portal-cover-pill is-status"><i></i>Đang mở đơn</span>
                                <span class="portal-cover-pill is-days"><i class="bi bi-clock"></i>Còn {{ $recruitment->days_remaining }} ngày</span>
                            </div>

                            <div class="portal-club-body">
                                <div class="portal-club-meta-top">
                                    <span class="portal-club-tag">ĐỢT TUYỂN</span>
                                    <small>Hạn chót: {{ $recruitment->NgayKetThuc->format('d/m/Y') }}</small>
                                </div>

                                <h3>{{ $recruitment->cauLacBo->TenCLB }}</h3>
                                <p class="portal-club-desc">
                                    {{ \Illuminate\Support\Str::limit($recruitment->MoTa ?: ($recruitment->cauLacBo->MoTa ?: $recruitment->TenDotTuyen), 115) }}
                                </p>

                                <div class="portal-club-stats">
                                    <div>
                                        <span>Đã nộp / Chỉ tiêu</span>
                                        <strong>{{ $recruitment->application_count }} / {{ $recruitment->target_count }} hồ sơ</strong>
                                    </div>
                                    <div>
                                        <span>Vị trí tuyển</span>
                                        <strong>{{ $recruitment->viTriTuyens->count() }} vị trí</strong>
                                    </div>
                                </div>

                                <div class="portal-club-footer">
                                    <a href="{{ route('dot-tuyen.show', $recruitment->MaDotTuyen) }}" class="portal-club-detail-link">
                                        Chi tiết đợt tuyển
                                    </a>

                                    @if ($allApplied)
                                        <span class="portal-club-applied-pill">
                                            <i class="bi bi-check-lg"></i>Đã ứng tuyển
                                        </span>
                                    @elseif ($recruitment->viTriTuyens->isEmpty())
                                        <a href="{{ route('dot-tuyen.show', $recruitment->MaDotTuyen) }}" class="portal-club-apply-btn">
                                            Xem thông tin &rarr;
                                        </a>
                                    @elseif (auth()->check())
                                        <button
                                            type="button"
                                            class="portal-club-apply-btn js-open-club-apply"
                                            data-bs-toggle="modal"
                                            data-bs-target="#clubApplyModal"
                                            data-campaign-id="{{ $recruitment->MaDotTuyen }}"
                                            data-campaign-name="{{ $recruitment->TenDotTuyen }}"
                                            data-club-name="{{ $recruitment->cauLacBo->TenCLB }}"
                                            data-deadline="{{ $recruitment->NgayKetThuc->format('d/m/Y H:i') }}"
                                            data-action-url="{{ route('dot-tuyen.apply', $recruitment->MaDotTuyen) }}"
                                            data-positions='@json($positionsPayload)'
                                        >
                                            Đăng ký tham gia &rarr;
                                        </button>
                                    @else
                                        <a href="{{ route('login') }}" class="portal-club-apply-btn">
                                            Đăng ký tham gia &rarr;
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection

@push('modals')
    @auth
        @include('portal._event_register_modal')
        @include('portal._club_apply_modal')
    @endauth
@endpush

@push('scripts')
    <script>
        (function () {
            var eventModalEl = document.getElementById('eventRegisterModal');
            var eventForm = document.getElementById('eventRegisterForm');
            if (eventModalEl && eventForm) {
                document.querySelectorAll('.js-open-event-register').forEach(function (button) {
                    button.addEventListener('click', function () {
                        eventForm.action = button.dataset.actionUrl || '';
                        document.getElementById('modalEventId').value = button.dataset.eventId || '';
                        document.getElementById('modalEventName').textContent = button.dataset.eventName || '';
                        document.getElementById('modalEventClub').textContent = button.dataset.eventClub || '';
                        document.getElementById('modalEventTime').textContent = button.dataset.eventTime || '';
                        document.getElementById('modalEventLocation').textContent = button.dataset.eventLocation || '';
                        document.getElementById('modalEventSlots').textContent = button.dataset.eventSlots || '';
                    });
                });

                if (eventModalEl.dataset.reopen === 'true' && typeof bootstrap !== 'undefined') {
                    var previousEventId = eventModalEl.dataset.oldEventId;
                    if (previousEventId) {
                        var triggerBtn = document.querySelector('.js-open-event-register[data-event-id="' + previousEventId + '"]');
                        if (triggerBtn) {
                            triggerBtn.click();
                        } else {
                            new bootstrap.Modal(eventModalEl).show();
                        }
                    } else {
                        new bootstrap.Modal(eventModalEl).show();
                    }
                }
            }

            var clubModalEl = document.getElementById('clubApplyModal');
            var clubForm = document.getElementById('clubApplyForm');
            var positionSelect = document.getElementById('clubApplyPosition');
            if (clubModalEl && clubForm && positionSelect) {
                var populateClubModal = function (button) {
                    clubForm.action = button.dataset.actionUrl || '';
                    document.getElementById('modalCampaignId').value = button.dataset.campaignId || '';
                    document.getElementById('modalClubName').textContent = button.dataset.clubName || '';
                    document.getElementById('modalCampaignName').textContent = button.dataset.campaignName || '';
                    document.getElementById('modalCampaignDeadline').textContent = button.dataset.deadline || '';

                    positionSelect.innerHTML = '<option value="">-- Chọn vị trí muốn ứng tuyển --</option>';
                    var oldPositionId = clubModalEl.dataset.oldPositionId || '';
                    try {
                        var positions = JSON.parse(button.dataset.positions || '[]');
                        positions.forEach(function (pos) {
                            var opt = document.createElement('option');
                            opt.value = String(pos.id);
                            opt.textContent = pos.name + ' (' + pos.department + ' · ' + pos.quota + ' chỉ tiêu)' + (pos.applied ? ' — Đã nộp' : '');
                            if (pos.applied) {
                                opt.disabled = true;
                            }
                            if (oldPositionId && String(pos.id) === oldPositionId) {
                                opt.selected = true;
                            }
                            positionSelect.appendChild(opt);
                        });
                    } catch (e) {
                        // Giữ option mặc định nếu JSON không hợp lệ
                    }
                };

                document.querySelectorAll('.js-open-club-apply').forEach(function (button) {
                    button.addEventListener('click', function () {
                        populateClubModal(button);
                    });
                });

                if (clubModalEl.dataset.reopen === 'true' && typeof bootstrap !== 'undefined') {
                    var previousCampaignId = clubModalEl.dataset.oldCampaignId;
                    if (previousCampaignId) {
                        var clubBtn = document.querySelector('.js-open-club-apply[data-campaign-id="' + previousCampaignId + '"]');
                        if (clubBtn) {
                            populateClubModal(clubBtn);
                        }
                    }
                    new bootstrap.Modal(clubModalEl).show();
                }
            }
        })();
    </script>
@endpush
