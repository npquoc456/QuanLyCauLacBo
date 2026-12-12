@extends('layouts.main')

@section('title', 'Tự Quét QR Điểm danh | UIT Club')
@section('hideDefaultFooter', 'true')

@push('styles')
    <link href="{{ asset('css/portal.css') }}?v={{ filemtime(public_path('css/portal.css')) }}" rel="stylesheet">
@endpush

@php
    $currentUser = auth()->user();
    $historyItems = $attendanceHistory->map(function ($dk) {
        $ev = $dk->suKien;
        $clubName = $ev?->cauLacBo?->TenCLB ?? 'Sự kiện chung';
        $clubCode = $ev?->MaCLB ? 'CLB-' . str_pad((string) $ev->MaCLB, 4, '0', STR_PAD_LEFT) : null;
        $initials = collect(preg_split('/\s+/', trim((string) ($ev?->TenSuKien ?? 'SK'))) ?: ['SK'])
            ->filter()
            ->take(2)
            ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('') ?: 'SK';

        return [
            'id' => $dk->MaDangKy,
            'initials' => $initials,
            'tenSuKien' => $ev?->TenSuKien ?? 'Sự kiện #' . $dk->MaSuKien,
            'clb' => $clubName,
            'clubCode' => $clubCode,
            'diaDiem' => $ev?->DiaDiem ?: 'Chưa cập nhật',
            'loaiSuKien' => $ev?->LoaiSuKien?->label() ?? 'Sự kiện',
            'checkInTime' => $dk->ThoiGianCheckIn?->format('H:i:s') ?? '—',
            'checkInDate' => $dk->ThoiGianCheckIn?->format('d/m/Y') ?? '—',
            'thoiGianCheckIn' => $dk->ThoiGianCheckIn?->format('H:i:s d/m/Y') ?? '—',
            'phuongThuc' => $dk->PhuongThucCheckIn === 'MANUAL' ? 'Thủ công' : 'Tự quét QR',
            'methodCode' => $dk->PhuongThucCheckIn ?? 'QR_SELF',
            'eventUrl' => $ev ? route('sukien.show', $ev->MaSuKien) : null,
        ];
    })->values();
@endphp

@section('content')
    <div class="qr-shell">
        {{-- Banner thống kê & sự kiện đang mở điểm danh (khớp Ảnh 2 & UniClub) --}}
        <section class="qr-hero-banner" aria-label="Tổng quan điểm danh QR">
            <div class="portal-hero-top">
                <div>
                    <div class="portal-hero-metrics">
                        <strong id="qr-stat-checkedin">{{ $scannerStats['checkedInCount'] }}</strong>
                        <span>sự kiện đã điểm danh</span>
                        <i>&bull;</i>
                        <strong class="is-accent" id="qr-stat-qrself">{{ $scannerStats['qrSelfCount'] }}</strong>
                        <span>lượt tự quét QR</span>
                    </div>
                    <div class="portal-hero-sub">
                        TỰ QUÉT QR: <span id="qr-sub-qrself">{{ $scannerStats['qrSelfCount'] }}</span>
                        <span class="mx-1">&bull;</span>
                        THỦ CÔNG: <span id="qr-sub-manual">{{ $scannerStats['manualCount'] }}</span>
                        <span class="mx-1">&bull;</span>
                        TỶ LỆ CHECK-IN: <em id="qr-sub-rate">{{ $scannerStats['attendanceRate'] }}%</em>
                    </div>
                </div>

                <div class="portal-hero-pills">
                    <span class="portal-status-pill">
                        <i class="is-cyan"></i>
                        <span id="qr-camera-pill">Camera quét HD</span>
                    </span>
                    <span class="portal-status-pill">
                        <i class="is-green"></i>
                        Sự kiện đang mở check-in: <b>{{ $scannerStats['openSessionsCount'] }}</b>
                    </span>
                </div>
            </div>

            @if ($featuredOpenEvent)
                <div class="qr-live-strip">
                    <div class="qr-live-left">
                        <span class="qr-live-icon" aria-hidden="true">
                            <i class="bi bi-qr-code-scan"></i>
                        </span>
                        <div class="qr-live-copy">
                            <div class="qr-live-title">
                                <strong>Sự kiện đang mở check-in: {{ $featuredOpenEvent->TenSuKien }}</strong>
                                <span class="qr-live-badge">TRỰC TIẾP</span>
                            </div>
                            <small>
                                {{ $featuredOpenEvent->ThoiGianBatDau?->format('H:i') ?? '--:--' }} – {{ $featuredOpenEvent->ThoiGianKetThuc?->format('H:i · d/m/Y') ?? 'Hôm nay' }}
                                &bull; {{ $featuredOpenEvent->DiaDiem ?: 'Tại địa điểm tổ chức' }}
                                &bull; {{ $featuredOpenEvent->cauLacBo?->TenCLB ?? 'UIT Club' }}
                            </small>
                        </div>
                    </div>
                    <button type="button" class="qr-live-cta" id="btn-focus-scanner">
                        <i class="bi bi-qr-code"></i> Quét ngay cho sự kiện này
                    </button>
                </div>
            @else
                <div class="qr-live-strip">
                    <div class="qr-live-left">
                        <span class="qr-live-icon" aria-hidden="true">
                            <i class="bi bi-calendar-check"></i>
                        </span>
                        <div class="qr-live-copy">
                            <div class="qr-live-title">
                                <strong>Hiện chưa có phiên check-in QR nào đang mở</strong>
                            </div>
                            <small>Bạn vẫn có thể quét mã QR, tải ảnh QR hoặc nhập mã dự phòng ngay khi Ban tổ chức mở phiên điểm danh.</small>
                        </div>
                    </div>
                    <a href="{{ route('portal.index') }}" class="qr-live-cta">
                        <i class="bi bi-pencil-square"></i> Xem Cổng Đăng ký
                    </a>
                </div>
            @endif
        </section>

        {{-- Khối 2 cột: Khung Quét Camera & Nhập Token / OTP --}}
        <section class="qr-workspace-grid" id="qr-workspace">
            {{-- CỘT TRÁI: KHUNG QUÉT CAMERA --}}
            <article class="qr-card">
                <header class="qr-card-header">
                    <div class="qr-card-heading">
                        <span class="qr-card-icon" aria-hidden="true">
                            <i class="bi bi-camera-video"></i>
                        </span>
                        <div>
                            <h2>Khung Quét Camera Trực Quan</h2>
                            <p>Giữ khung quét nằm trọn trong vùng mã QR</p>
                        </div>
                    </div>
                    <span class="qr-hd-badge" id="qr-stream-badge">60 FPS HD</span>
                </header>

                <div class="qr-viewport" id="qr-viewport">
                    <div id="qr-reader" class="qr-reader-mount"></div>
                    <div id="qr-file-reader" hidden></div>

                    <div class="qr-reticle-overlay" aria-hidden="true">
                        <span class="qr-corner qr-corner-tl"></span>
                        <span class="qr-corner qr-corner-tr"></span>
                        <span class="qr-corner qr-corner-bl"></span>
                        <span class="qr-corner qr-corner-br"></span>
                        <div class="qr-scan-beam"></div>
                    </div>

                    <div class="qr-idle-guide">
                        <span class="qr-center-icon" aria-hidden="true">
                            <i class="bi bi-qr-code-scan"></i>
                        </span>
                        <span class="qr-aim-pill">Đặt mã QR vào giữa vùng ngắm</span>
                    </div>

                    <div id="qr-scanner-status" class="qr-viewport-status">Đang khởi tạo camera...</div>
                </div>

                <div class="qr-camera-actions">
                    <button type="button" class="qr-tool-btn" id="btn-switch-camera">
                        <i class="bi bi-arrow-repeat"></i>
                        <span>Đổi camera</span>
                    </button>
                    <button type="button" class="qr-tool-btn" id="btn-toggle-flash">
                        <i class="bi bi-lightning-charge-fill"></i>
                        <span>Bật đèn flash</span>
                    </button>
                    <button type="button" class="qr-tool-btn" id="btn-upload-qr">
                        <i class="bi bi-image"></i>
                        <span>Tải ảnh QR</span>
                    </button>
                    <input type="file" id="qr-file-input" accept="image/*" hidden>
                </div>
            </article>

            {{-- CỘT PHẢI: NHẬP MÃ TOKEN / OTP 6 KÝ TỰ HOẶC LINK QR --}}
            <article class="qr-card">
                <header class="qr-card-header">
                    <div class="qr-card-heading">
                        <span class="qr-card-icon" aria-hidden="true">
                            <i class="bi bi-key"></i>
                        </span>
                        <div>
                            <h2>Không quét được mã QR? Nhập mã Token / OTP sự kiện</h2>
                            <p>Lấy mã dự phòng 6 ký tự (dạng XX-XXXX) hiển thị dưới mã QR của Ban tổ chức sự kiện</p>
                        </div>
                    </div>
                </header>

                <form id="otp-qr-form" class="qr-otp-form" autocomplete="off">
                    <div>
                        <div class="qr-otp-boxes" role="group" aria-label="Nhập mã sự kiện 6 ký tự">
                            <input type="text" class="qr-otp-char" maxlength="12" inputmode="text" aria-label="Ký tự thứ 1" data-otp-index="0" placeholder="•">
                            <input type="text" class="qr-otp-char" maxlength="2" inputmode="text" aria-label="Ký tự thứ 2" data-otp-index="1" placeholder="•">
                            <span class="qr-otp-dash" aria-hidden="true">-</span>
                            <input type="text" class="qr-otp-char" maxlength="2" inputmode="text" aria-label="Ký tự thứ 3" data-otp-index="2" placeholder="•">
                            <input type="text" class="qr-otp-char" maxlength="2" inputmode="text" aria-label="Ký tự thứ 4" data-otp-index="3" placeholder="•">
                            <input type="text" class="qr-otp-char" maxlength="2" inputmode="text" aria-label="Ký tự thứ 5" data-otp-index="4" placeholder="•">
                            <input type="text" class="qr-otp-char" maxlength="2" inputmode="text" aria-label="Ký tự thứ 6" data-otp-index="5" placeholder="•">
                        </div>

                        <div id="qr-inline-feedback" class="qr-inline-feedback mt-2" hidden></div>

                        <div class="mt-3">
                            <button type="submit" class="qr-confirm-btn" id="btn-submit-otp">
                                <i class="bi bi-person-check"></i>
                                <span>Xác nhận điểm danh</span>
                            </button>
                        </div>

                        <div class="qr-url-fallback-wrap mt-2">
                            <button type="button" class="qr-url-toggle" id="btn-toggle-url-fallback" aria-expanded="false">
                                Hoặc dán đường dẫn từ mã QR &#9662;
                            </button>
                            <div class="qr-url-box" id="manual-qr-box" hidden>
                                <input
                                    type="url"
                                    id="manual-qr-url"
                                    placeholder="{{ url('/diem-danh/qr/1/...') }}"
                                    aria-label="Đường dẫn từ mã QR"
                                >
                                <button type="button" id="btn-submit-url">Kiểm tra</button>
                            </div>
                        </div>
                    </div>

                    <div class="qr-student-note">
                        <i class="bi bi-shield-check" aria-hidden="true"></i>
                        <span>
                            Mỗi mã token chỉ áp dụng cho phiên check-in hiện tại và liên kết với tài khoản sinh viên:
                            <strong>{{ $currentUser?->HoTen ?? 'Sinh viên' }} ({{ $currentUser?->MSSV ?: ($currentUser?->TenTaiKhoan ?? '—') }})</strong>.
                        </span>
                    </div>
                </form>
            </article>
        </section>

        {{-- LỊCH SỬ ĐIỂM DANH SỰ KIỆN --}}
        <section class="qr-history-panel" aria-label="Lịch sử điểm danh sự kiện">
            <div class="qr-history-header">
                <div class="qr-history-left">
                    <div class="portal-panel-title">
                        <h2>Lịch sử điểm danh sự kiện</h2>
                        <span class="portal-count-badge" id="qr-history-badge">{{ $historyItems->count() }}</span>
                    </div>
                    <div class="qr-history-pills" role="tablist" aria-label="Lọc theo phương thức điểm danh">
                        <button type="button" class="portal-filter-btn is-active" data-history-filter="all">
                            Tất cả (<span id="count-history-all">{{ $historyItems->count() }}</span>)
                        </button>
                        <button type="button" class="portal-filter-btn" data-history-filter="QR_SELF">
                            Tự quét QR (<span id="count-history-qr">{{ $scannerStats['qrSelfCount'] }}</span>)
                        </button>
                        <button type="button" class="portal-filter-btn" data-history-filter="MANUAL">
                            Thủ công (<span id="count-history-manual">{{ $scannerStats['manualCount'] }}</span>)
                        </button>
                    </div>
                </div>

                <div class="portal-search-form">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m16 16 4 4"></path></svg>
                    <input type="search" id="qr-history-search" placeholder="Tìm kiếm sự kiện, CLB, phương thức..." aria-label="Tìm kiếm lịch sử điểm danh">
                </div>
            </div>

            <div id="qr-history-empty" class="empty-state" @if ($historyItems->isNotEmpty()) hidden @endif>
                <strong>Chưa có lượt điểm danh nào</strong>
                <span>Các sự kiện bạn đã điểm danh thành công sẽ tự động hiển thị tại đây.</span>
            </div>

            <div id="qr-history-table-wrap" class="portal-table-wrap" @if ($historyItems->isEmpty()) hidden @endif>
                <table class="portal-table">
                    <thead>
                        <tr>
                            <th scope="col">Sự kiện &amp; Câu lạc bộ</th>
                            <th scope="col">Thời gian check-in</th>
                            <th scope="col">Phương thức</th>
                            <th scope="col">Địa điểm / Loại</th>
                            <th scope="col">Trạng thái</th>
                            <th scope="col" class="text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody id="qr-history-tbody"></tbody>
                </table>
            </div>

            <div class="portal-table-footer" id="qr-history-footer">
                <span id="qr-history-range">Hiển thị 0–0 trong 0 lượt điểm danh</span>
                <nav aria-label="Phân trang lịch sử">
                    <ul class="pagination" id="qr-history-pagination"></ul>
                </nav>
            </div>
        </section>

        {{-- Footer đồng bộ trang Chủ & Ảnh 2 --}}
        <footer class="home-journey">
            <div>
                <h2>Bắt đầu hành trình phát triển<br> bản thân với UIT Club</h2>
                <p>Kết nối câu lạc bộ, tham gia sự kiện và ghi nhận điểm danh nhanh chóng trên hệ thống.</p>
            </div>
            <div class="home-journey-mark"><span>UIT Club OS</span><strong>♡</strong><small>2026 Ready</small></div>
            <div class="home-journey-links">
                <nav>
                    <a href="{{ route('home') }}">Trang chủ</a>
                    <a href="{{ route('caulacbo.index') }}">Câu lạc bộ</a>
                    <a href="{{ route('portal.index') }}">Cổng Đăng ký</a>
                </nav>
                <strong>UIT CLUB CENTER</strong>
                <small>© 2026 UIT Club</small>
            </div>
        </footer>
    </div>
@endsection

@push('modals')
    {{-- Modal xác nhận thông tin cá nhân & kết quả điểm danh 2 bước --}}
    <div class="modal fade portal-modal" id="qrConfirmModal" tabindex="-1" aria-labelledby="qrConfirmModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content shadow">
                <div class="modal-header text-white" style="background: var(--navy-bg);">
                    <div>
                        <h2 class="modal-title mb-0" id="qrConfirmModalLabel">
                            <i class="bi bi-qr-code-scan me-2"></i>Xác nhận điểm danh sự kiện
                        </h2>
                        <small class="opacity-75">Kiểm tra thông tin cá nhân khớp với hồ sơ đăng ký trước khi ghi nhận có mặt</small>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>

                <div class="modal-body">
                    {{-- Trạng thái loading --}}
                    <div id="qr-modal-loading" class="text-center py-4" hidden>
                        <div class="spinner-border text-primary spinner-border-sm mb-2" role="status"></div>
                        <div class="text-secondary fw-semibold">Đang kiểm tra thông tin mã QR...</div>
                    </div>

                    {{-- Trạng thái Form xác nhận 2 bước (ready) --}}
                    <div id="qr-modal-form-view" hidden>
                        <div class="p-3 rounded-3 bg-light border mb-3">
                            <div class="fw-bold text-primary mb-1" id="qr-confirm-event-name" style="font-size: 12px;">Tên sự kiện</div>
                            <div class="row g-2 text-secondary" style="font-size: 9px;">
                                <div class="col-12 col-sm-6">
                                    <i class="bi bi-people me-1"></i>Đơn vị: <strong class="text-dark" id="qr-confirm-event-club">—</strong>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <i class="bi bi-tag me-1"></i>Hình thức: <strong class="text-dark" id="qr-confirm-event-type">—</strong>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <i class="bi bi-clock me-1"></i>Thời gian: <span id="qr-confirm-event-time">—</span>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <i class="bi bi-geo-alt me-1"></i>Địa điểm: <span id="qr-confirm-event-location">—</span>
                                </div>
                            </div>
                        </div>

                        <form id="qr-confirm-form">
                            <div class="row g-2">
                                <div class="col-12 col-md-6">
                                    <label for="qr_input_hoten" class="form-label">Họ và tên <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="qr_input_hoten" name="HoTen" required>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="qr_input_mssv" class="form-label">Mã số sinh viên (MSSV) <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="qr_input_mssv" name="MSSV" required>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="qr_input_email" class="form-label">Email sinh viên <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" id="qr_input_email" name="Email" required>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="qr_input_sdt" class="form-label">Số điện thoại</label>
                                    <input type="text" class="form-control" id="qr_input_sdt" name="SDT">
                                </div>
                                <div class="col-12 col-md-4">
                                    <label for="qr_input_khoa" class="form-label">Khoa</label>
                                    <input type="text" class="form-control" id="qr_input_khoa" name="Khoa">
                                </div>
                                <div class="col-12 col-md-4">
                                    <label for="qr_input_nganh" class="form-label">Ngành</label>
                                    <input type="text" class="form-control" id="qr_input_nganh" name="Nganh">
                                </div>
                                <div class="col-12 col-md-4">
                                    <label for="qr_input_khoahoc" class="form-label">Khóa học</label>
                                    <input type="text" class="form-control" id="qr_input_khoahoc" name="KhoaHoc">
                                </div>
                            </div>
                        </form>
                    </div>

                    {{-- Trạng thái Kết quả (success / already_checked_in / not_registered / session_closed / invalid_token) --}}
                    <div id="qr-modal-result-view" class="text-center py-2" hidden>
                        <div id="qr-result-icon" class="d-inline-flex align-items-center justify-content-center rounded-circle mb-2" style="width: 54px; height: 54px; font-size: 22px; font-weight: 800;"></div>
                        <h3 id="qr-result-title" class="fw-bold mb-1" style="font-size: 14px;">Kết quả điểm danh</h3>
                        <p id="qr-result-message" class="text-secondary mb-3" style="font-size: 10px;"></p>

                        <div class="p-3 rounded-3 bg-light border text-start" style="font-size: 9.5px;">
                            <div class="d-flex justify-content-between py-1 border-bottom">
                                <span class="text-secondary">Sự kiện</span>
                                <strong class="text-dark text-end" id="qr-result-event">—</strong>
                            </div>
                            <div class="d-flex justify-content-between py-1 border-bottom">
                                <span class="text-secondary">Địa điểm</span>
                                <span class="text-dark" id="qr-result-location">—</span>
                            </div>
                            <div class="d-flex justify-content-between py-1">
                                <span class="text-secondary">Thời gian ghi nhận</span>
                                <strong class="text-dark" id="qr-result-time">—</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button type="button" class="btn btn-primary" id="qr-modal-submit-btn" hidden>
                        <i class="bi bi-check2-circle me-1"></i>Xác nhận điểm danh
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal xem biên nhận điểm danh --}}
    <div class="modal fade portal-modal" id="qrReceiptModal" tabindex="-1" aria-labelledby="qrReceiptModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content shadow">
                <div class="modal-header text-white" style="background: var(--navy-bg);">
                    <div>
                        <h2 class="modal-title mb-0" id="qrReceiptModalLabel">
                            <i class="bi bi-receipt me-2"></i>Biên nhận điểm danh sự kiện
                        </h2>
                        <small class="opacity-75">Thông tin ghi nhận có mặt hợp lệ trên UIT Club</small>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <div class="modal-body">
                    <div class="p-3 rounded-3 bg-light border" style="font-size: 9.5px;">
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-secondary">Sự kiện</span>
                            <strong class="text-dark text-end" id="receipt-event">—</strong>
                        </div>
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-secondary">Đơn vị tổ chức</span>
                            <span class="text-dark text-end" id="receipt-club">—</span>
                        </div>
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-secondary">Địa điểm</span>
                            <span class="text-dark text-end" id="receipt-location">—</span>
                        </div>
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-secondary">Thời gian check-in</span>
                            <strong class="text-dark" id="receipt-time">—</strong>
                        </div>
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-secondary">Phương thức</span>
                            <span class="text-dark" id="receipt-method">—</span>
                        </div>
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-secondary">Sinh viên</span>
                            <strong class="text-dark text-end">{{ $currentUser?->HoTen ?? '—' }} ({{ $currentUser?->MSSV ?: ($currentUser?->TenTaiKhoan ?? '—') }})</strong>
                        </div>
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-secondary">Trạng thái</span>
                            <span class="badge text-bg-success">Hợp lệ</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="#" id="receipt-event-link" class="btn btn-outline-secondary" hidden>Xem sự kiện</a>
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Đóng</button>
                </div>
            </div>
        </div>
    </div>
@endpush

@push('scripts')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = @json(csrf_token());
    const resolveCodeUrl = @json(route('qr.resolve-code'));
    const initialHistory = @json($historyItems);
    const initialStats = @json($scannerStats);

    const viewportEl = document.getElementById('qr-viewport');
    const statusEl = document.getElementById('qr-scanner-status');
    const cameraPillEl = document.getElementById('qr-camera-pill');
    const streamBadgeEl = document.getElementById('qr-stream-badge');

    const switchCameraBtn = document.getElementById('btn-switch-camera');
    const flashBtn = document.getElementById('btn-toggle-flash');
    const uploadBtn = document.getElementById('btn-upload-qr');
    const fileInput = document.getElementById('qr-file-input');
    const focusScannerBtn = document.getElementById('btn-focus-scanner');

    const otpInputs = [...document.querySelectorAll('.qr-otp-char')];
    const otpForm = document.getElementById('otp-qr-form');
    const otpSubmitBtn = document.getElementById('btn-submit-otp');
    const inlineFeedbackEl = document.getElementById('qr-inline-feedback');
    const toggleUrlBtn = document.getElementById('btn-toggle-url-fallback');
    const manualUrlBox = document.getElementById('manual-qr-box');
    const manualUrlInput = document.getElementById('manual-qr-url');
    const submitUrlBtn = document.getElementById('btn-submit-url');

    const confirmModalEl = document.getElementById('qrConfirmModal');
    const confirmModal = (confirmModalEl && typeof bootstrap !== 'undefined') ? new bootstrap.Modal(confirmModalEl) : null;

    if (confirmModalEl) {
        confirmModalEl.addEventListener('hidden.bs.modal', function () {
            if (isCameraRunning) {
                setScannerStatus('Đang hướng camera về phía mã QR trên màn hình chiếu / bàn check-in', true);
            } else {
                setScannerStatus('Sẵn sàng quét — chọn "Tải ảnh QR" hoặc nhập mã 6 ký tự bên cạnh.', false);
            }
        });
    }
    const modalLoadingEl = document.getElementById('qr-modal-loading');
    const modalFormViewEl = document.getElementById('qr-modal-form-view');
    const modalResultViewEl = document.getElementById('qr-modal-result-view');
    const modalSubmitBtn = document.getElementById('qr-modal-submit-btn');
    const confirmFormEl = document.getElementById('qr-confirm-form');

    const receiptModalEl = document.getElementById('qrReceiptModal');
    const receiptModal = (receiptModalEl && typeof bootstrap !== 'undefined') ? new bootstrap.Modal(receiptModalEl) : null;

    let cameras = [];
    let currentCameraIdx = 0;
    let html5QrCode = null;
    let isCameraRunning = false;
    let torchEnabled = false;
    let isBusyProcessingScan = false;
    let activeConfirmUrl = null;
    let activeEventSnapshot = null;

    let historyState = Array.isArray(initialHistory) ? [...initialHistory] : [];
    let activeHistoryFilter = 'all';
    let historySearchTerm = '';
    let historyPage = 1;
    const HISTORY_PER_PAGE = 5;

    function setInlineFeedback(message, type) {
        if (!inlineFeedbackEl) return;
        if (!message) {
            inlineFeedbackEl.hidden = true;
            inlineFeedbackEl.textContent = '';
            inlineFeedbackEl.className = 'qr-inline-feedback mt-2';
            return;
        }
        inlineFeedbackEl.hidden = false;
        inlineFeedbackEl.textContent = message;
        inlineFeedbackEl.className = 'qr-inline-feedback mt-2 ' + (type === 'success' ? 'is-success' : 'is-error');
    }

    function setScannerStatus(text, streaming = false) {
        if (statusEl) statusEl.textContent = text;
        if (viewportEl) viewportEl.classList.toggle('is-streaming', streaming);
    }

    function parseQrTarget(rawText) {
        const text = String(rawText || '').trim();
        if (!text) return null;

        try {
            const url = new URL(text, window.location.origin);
            const match = url.pathname.match(/^\/diem-danh\/qr\/(\d+)\/([^/?#]+)\/?$/);
            if (match) {
                const isSameOrLocal =
                    url.origin === window.location.origin ||
                    (['localhost', '127.0.0.1'].includes(url.hostname) &&
                        ['localhost', '127.0.0.1'].includes(window.location.hostname));
                if (isSameOrLocal) {
                    const eventId = match[1];
                    const token = match[2];
                    return {
                        eventId,
                        token,
                        previewUrl: `${window.location.origin}/diem-danh/qr/${eventId}/${token}/thong-tin`,
                    };
                }
            }
        } catch (e) {
            // Không phải URL hợp lệ
        }
        return null;
    }

    async function openQrPreview(previewUrl) {
        if (!confirmModal || isBusyProcessingScan) return;
        isBusyProcessingScan = true;
        activeConfirmUrl = null;
        activeEventSnapshot = null;

        modalLoadingEl.hidden = false;
        modalFormViewEl.hidden = true;
        modalResultViewEl.hidden = true;
        modalSubmitBtn.hidden = true;
        confirmModal.show();

        try {
            const res = await fetch(previewUrl, {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin',
            });

            if (res.status === 401 || res.status === 403) {
                const payload = await res.json().catch(() => ({}));
                showResultInModal('invalid_token', payload.message || 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.', null, null);
                return;
            }

            if (!res.ok) {
                showResultInModal('invalid_token', 'Không tìm thấy sự kiện hoặc mã QR không hợp lệ.', null, null);
                return;
            }

            const data = await res.json();
            activeEventSnapshot = data.event || null;

            if (data.status === 'ready') {
                activeConfirmUrl = data.confirmUrl;
                document.getElementById('qr-confirm-event-name').textContent = data.event?.tenSuKien || 'Sự kiện';
                document.getElementById('qr-confirm-event-club').textContent = data.event?.clb || 'UIT Club';
                document.getElementById('qr-confirm-event-type').textContent = data.event?.loaiSuKien || 'Sự kiện';
                document.getElementById('qr-confirm-event-time').textContent =
                    (data.event?.thoiGianBatDau || '—') + ' – ' + (data.event?.thoiGianKetThuc || '—');
                document.getElementById('qr-confirm-event-location').textContent = data.event?.diaDiem || 'Chưa cập nhật';

                document.getElementById('qr_input_hoten').value = data.user?.HoTen || '';
                document.getElementById('qr_input_mssv').value = data.user?.MSSV || '';
                document.getElementById('qr_input_email').value = data.user?.Email || '';
                document.getElementById('qr_input_sdt').value = data.user?.SDT || '';
                document.getElementById('qr_input_khoa').value = data.user?.Khoa || '';
                document.getElementById('qr_input_nganh').value = data.user?.Nganh || '';
                document.getElementById('qr_input_khoahoc').value = data.user?.KhoaHoc || '';

                modalLoadingEl.hidden = true;
                modalFormViewEl.hidden = false;
                modalSubmitBtn.hidden = false;
                modalSubmitBtn.disabled = false;
            } else {
                showResultInModal(data.status, data.message, data.event, data.checkedInAt);
            }
        } catch (err) {
            showResultInModal('invalid_token', 'Không thể kết nối tới máy chủ để kiểm tra mã QR.', null, null);
        } finally {
            isBusyProcessingScan = false;
        }
    }

    function showResultInModal(status, message, eventObj, checkedInAt) {
        const metaMap = {
            success: { cls: 'bg-success-subtle text-success', icon: '✓', title: 'Điểm danh thành công!' },
            already_checked_in: { cls: 'bg-info-subtle text-info', icon: 'ℹ', title: 'Đã điểm danh trước đó' },
            not_registered: { cls: 'bg-warning-subtle text-warning', icon: '!', title: 'Không thuộc danh sách đăng ký' },
            session_closed: { cls: 'bg-secondary-subtle text-secondary', icon: '⏸', title: 'Phiên điểm danh đang đóng' },
            invalid_token: { cls: 'bg-danger-subtle text-danger', icon: '✕', title: 'Mã QR không hợp lệ' },
        };
        const meta = metaMap[status] || metaMap.invalid_token;

        const iconEl = document.getElementById('qr-result-icon');
        iconEl.className = 'd-inline-flex align-items-center justify-content-center rounded-circle mb-2 ' + meta.cls;
        iconEl.textContent = meta.icon;
        document.getElementById('qr-result-title').textContent = meta.title;
        document.getElementById('qr-result-message').textContent = message || '';
        document.getElementById('qr-result-event').textContent = eventObj?.tenSuKien || '—';
        document.getElementById('qr-result-location').textContent = eventObj?.diaDiem || '—';
        document.getElementById('qr-result-time').textContent = checkedInAt || '—';

        modalLoadingEl.hidden = true;
        modalFormViewEl.hidden = true;
        modalSubmitBtn.hidden = true;
        modalResultViewEl.hidden = false;
    }

    if (modalSubmitBtn && confirmFormEl) {
        modalSubmitBtn.addEventListener('click', async function () {
            if (!activeConfirmUrl) return;
            if (!confirmFormEl.reportValidity()) return;

            modalSubmitBtn.disabled = true;
            const formData = new FormData(confirmFormEl);
            const payload = Object.fromEntries(formData.entries());

            try {
                const res = await fetch(activeConfirmUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify(payload),
                });

                const data = await res.json().catch(() => ({}));
                if (res.status === 422 && data.errors) {
                    const firstError = Object.values(data.errors).flat()[0];
                    alert(firstError || 'Vui lòng kiểm tra lại thông tin xác nhận.');
                    modalSubmitBtn.disabled = false;
                    return;
                }

                showResultInModal(data.status || 'invalid_token', data.message || 'Không thể xác nhận điểm danh.', activeEventSnapshot, data.checkedInAt);

                if (data.status === 'success' && data.historyItem) {
                    prependHistoryItem(data.historyItem);
                    setInlineFeedback('Điểm danh thành công sự kiện: ' + data.historyItem.tenSuKien, 'success');
                }
            } catch (err) {
                showResultInModal('invalid_token', 'Lỗi kết nối khi gửi xác nhận điểm danh.', activeEventSnapshot, null);
            }
        });
    }

    async function handleDecodedQrText(rawText) {
        const target = parseQrTarget(rawText);
        if (target) {
            setInlineFeedback('', '');
            await openQrPreview(target.previewUrl);
            return true;
        }

        // Nếu không phải URL đầy đủ, thử phân giải qua backend (mã 6 ký tự hoặc secret token)
        const resolved = await resolveViaBackend(rawText);
        if (resolved) {
            await openQrPreview(resolved);
            return true;
        }
        return false;
    }

    async function resolveViaBackend(rawCode) {
        const trimmed = String(rawCode || '').trim();
        if (!trimmed) return null;

        try {
            const res = await fetch(resolveCodeUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
                body: JSON.stringify({ code: trimmed }),
            });

            const data = await res.json().catch(() => ({}));
            if (res.ok && data.previewUrl) {
                return data.previewUrl;
            }
            setInlineFeedback(data.message || 'Mã không hợp lệ.', 'error');
            return null;
        } catch (err) {
            setInlineFeedback('Không thể kiểm tra mã lúc này. Vui lòng thử lại.', 'error');
            return null;
        }
    }

    // ------------------------------------------------------------------
    // Camera & Quét ảnh QR (tách riêng file decoder + fallback quiet-zone)
    // ------------------------------------------------------------------
    async function startCameraById(cameraConfig) {
        if (!html5QrCode) return;
        if (isCameraRunning) {
            await html5QrCode.stop().catch(() => {});
            isCameraRunning = false;
        }
        torchEnabled = false;
        if (flashBtn) flashBtn.classList.remove('is-active');

        await html5QrCode.start(
            cameraConfig,
            { fps: 12, qrbox: { width: 220, height: 220 } },
            function (decodedText) {
                if (!isBusyProcessingScan && !(confirmModalEl && confirmModalEl.classList.contains('show'))) {
                    handleDecodedQrText(decodedText);
                }
            }
        );
        isCameraRunning = true;
        setScannerStatus('Đang hướng camera về phía mã QR trên màn hình chiếu / bàn check-in', true);
        if (cameraPillEl) cameraPillEl.textContent = 'Camera đang hoạt động';
        if (streamBadgeEl) streamBadgeEl.textContent = 'LIVE CAMERA';
    }

    if (typeof Html5Qrcode !== 'undefined') {
        html5QrCode = new Html5Qrcode('qr-reader');
        Html5Qrcode.getCameras().then(function (devices) {
            cameras = Array.isArray(devices) ? devices : [];
            if (!cameras.length) {
                setScannerStatus('Không tìm thấy camera. Bạn có thể dùng "Tải ảnh QR" hoặc nhập mã 6 ký tự bên cạnh.', false);
                if (cameraPillEl) cameraPillEl.textContent = 'Chế độ ảnh / OTP';
                return;
            }

            const backIdx = cameras.findIndex((d) => /back|rear|environment/i.test(d.label || ''));
            currentCameraIdx = backIdx >= 0 ? backIdx : 0;

            startCameraById(cameras[currentCameraIdx].id).catch(function () {
                setScannerStatus('Chưa được cấp quyền camera. Hãy chọn "Tải ảnh QR" hoặc nhập mã 6 ký tự bên cạnh.', false);
                if (cameraPillEl) cameraPillEl.textContent = 'Chế độ ảnh / OTP';
            });
        }).catch(function () {
            setScannerStatus('Không tìm thấy camera trên thiết bị. Hãy chọn "Tải ảnh QR" hoặc nhập mã 6 ký tự.', false);
            if (cameraPillEl) cameraPillEl.textContent = 'Chế độ ảnh / OTP';
        });
    } else {
        setScannerStatus('Không tải được thư viện camera. Vui lòng nhập mã 6 ký tự hoặc dán link QR.', false);
    }

    if (switchCameraBtn) {
        switchCameraBtn.addEventListener('click', async function () {
            if (cameras.length < 2) {
                setScannerStatus('Thiết bị chỉ có 1 camera hoặc chưa cấp quyền camera.', isCameraRunning);
                return;
            }
            currentCameraIdx = (currentCameraIdx + 1) % cameras.length;
            try {
                await startCameraById(cameras[currentCameraIdx].id);
            } catch (e) {
                setScannerStatus('Không thể chuyển đổi sang camera khác.', isCameraRunning);
            }
        });
    }

    if (flashBtn) {
        flashBtn.addEventListener('click', async function () {
            const videoEl = document.querySelector('#qr-reader video');
            const stream = videoEl && videoEl.srcObject;
            const track = stream && stream.getVideoTracks ? stream.getVideoTracks()[0] : null;
            const capabilities = track && track.getCapabilities ? track.getCapabilities() : {};

            if (!track || !capabilities.torch) {
                setScannerStatus('Camera hiện tại không hỗ trợ bật đèn flash.', isCameraRunning);
                return;
            }

            try {
                torchEnabled = !torchEnabled;
                await track.applyConstraints({ advanced: [{ torch: torchEnabled }] });
                flashBtn.classList.toggle('is-active', torchEnabled);
            } catch (e) {
                torchEnabled = false;
                setScannerStatus('Không thể bật đèn flash trên thiết bị này.', isCameraRunning);
            }
        });
    }

    async function createQuietZoneFile(file) {
        return new Promise((resolve) => {
            const img = new Image();
            const objectUrl = URL.createObjectURL(file);
            img.onload = function () {
                const targetInner = Math.max(img.naturalWidth || 320, 360);
                const pad = 48;
                const canvas = document.createElement('canvas');
                canvas.width = targetInner + pad * 2;
                canvas.height = targetInner + pad * 2;
                const ctx = canvas.getContext('2d');
                if (!ctx) {
                    URL.revokeObjectURL(objectUrl);
                    resolve(null);
                    return;
                }
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.imageSmoothingEnabled = false;
                ctx.drawImage(img, pad, pad, targetInner, targetInner);
                URL.revokeObjectURL(objectUrl);

                canvas.toBlob(function (blob) {
                    if (!blob) {
                        resolve(null);
                        return;
                    }
                    resolve({
                        file: new File([blob], 'qr-padded.png', { type: 'image/png' }),
                        canvas,
                    });
                }, 'image/png');
            };
            img.onerror = function () {
                URL.revokeObjectURL(objectUrl);
                resolve(null);
            };
            img.src = objectUrl;
        });
    }

    async function decodeQrImageFile(file) {
        if (typeof Html5Qrcode === 'undefined') {
            return null;
        }
        const fileReader = new Html5Qrcode('qr-file-reader', false);

        try {
            return await fileReader.scanFile(file, false);
        } catch (err) {
            // Nếu ảnh QR bị cắt sát viền (thiếu quiet zone trắng), tự thêm viền trắng rồi quét lại
            const padded = await createQuietZoneFile(file);
            if (!padded) return null;

            try {
                return await fileReader.scanFile(padded.file, false);
            } catch (err2) {
                if ('BarcodeDetector' in window) {
                    try {
                        const detector = new window.BarcodeDetector({ formats: ['qr_code'] });
                        const codes = await detector.detect(padded.canvas);
                        if (codes && codes.length && codes[0].rawValue) {
                            return codes[0].rawValue;
                        }
                    } catch (e3) {
                        // Không phát hiện được
                    }
                }
                return null;
            }
        } finally {
            try {
                fileReader.clear();
            } catch (e) {
                // ignore
            }
        }
    }

    if (uploadBtn && fileInput) {
        uploadBtn.addEventListener('click', () => fileInput.click());
        fileInput.addEventListener('change', async function () {
            const file = fileInput.files && fileInput.files[0];
            if (!file) return;

            setScannerStatus('Đang phân tích mã QR từ ảnh đã tải lên...', isCameraRunning);
            setInlineFeedback('', '');

            const decodedText = await decodeQrImageFile(file);
            fileInput.value = '';

            if (!decodedText) {
                setScannerStatus('Không nhận diện được mã QR trong ảnh. Hãy thử ảnh rõ nét hơn hoặc nhập mã 6 ký tự.', isCameraRunning);
                setInlineFeedback('Không đọc được mã QR từ ảnh vừa chọn. Vui lòng thử lại hoặc nhập mã 6 ký tự.', 'error');
                return;
            }

            setScannerStatus('Đã đọc mã QR thành công! Đang kiểm tra sự kiện...', isCameraRunning);
            const handled = await handleDecodedQrText(decodedText);
            if (!handled) {
                setScannerStatus('Mã QR trong ảnh không thuộc hệ thống điểm danh UIT Club.', isCameraRunning);
            }
        });
    }

    if (focusScannerBtn) {
        focusScannerBtn.addEventListener('click', function () {
            document.getElementById('qr-workspace')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            otpInputs[0]?.focus();
        });
    }

    // ------------------------------------------------------------------
    // Khối nhập mã Token / OTP 6 ký tự & Link QR dự phòng
    // ------------------------------------------------------------------
    function fillOtpFromString(raw) {
        const cleaned = String(raw || '').toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 6);
        otpInputs.forEach((input, idx) => {
            input.value = cleaned[idx] || '';
        });
        const focusIdx = Math.min(cleaned.length, otpInputs.length - 1);
        otpInputs[focusIdx]?.focus();
    }

    otpInputs.forEach((input, idx) => {
        input.addEventListener('input', async function () {
            const val = input.value.trim();
            if (val.includes('/diem-danh/qr/') || val.startsWith('http')) {
                input.value = '';
                if (manualUrlBox) manualUrlBox.hidden = false;
                if (manualUrlInput) manualUrlInput.value = val;
                await handleDecodedQrText(val);
                return;
            }

            const cleaned = val.toUpperCase().replace(/[^A-Z0-9]/g, '');
            if (cleaned.length > 1) {
                if (idx === 0) {
                    fillOtpFromString(cleaned);
                } else {
                    const lastChar = cleaned.slice(-1);
                    input.value = lastChar;
                    if (idx < otpInputs.length - 1) {
                        otpInputs[idx + 1].focus();
                    }
                }
                setInlineFeedback('', '');
                return;
            }

            input.value = cleaned;
            setInlineFeedback('', '');
            if (cleaned && idx < otpInputs.length - 1) {
                otpInputs[idx + 1].focus();
            }
        });

        input.addEventListener('keydown', function (e) {
            if (e.key === 'Backspace' && !input.value && idx > 0) {
                otpInputs[idx - 1].value = '';
                otpInputs[idx - 1].focus();
            } else if (e.key === 'ArrowLeft' && idx > 0) {
                otpInputs[idx - 1].focus();
            } else if (e.key === 'ArrowRight' && idx < otpInputs.length - 1) {
                otpInputs[idx + 1].focus();
            }
        });

        input.addEventListener('paste', async function (e) {
            const pasted = (e.clipboardData || window.clipboardData)?.getData('text') || '';
            if (!pasted) return;
            e.preventDefault();

            if (pasted.includes('/diem-danh/qr/') || pasted.trim().startsWith('http')) {
                if (manualUrlBox) manualUrlBox.hidden = false;
                if (manualUrlInput) manualUrlInput.value = pasted.trim();
                await handleDecodedQrText(pasted.trim());
                return;
            }

            fillOtpFromString(pasted);
        });
    });

    if (otpForm) {
        otpForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            const code = otpInputs.map((el) => el.value.trim()).join('');
            if (code.length !== 6) {
                setInlineFeedback('Vui lòng nhập đủ 6 ký tự mã Token / OTP từ màn hình điểm danh.', 'error');
                const firstEmpty = otpInputs.find((el) => !el.value.trim()) || otpInputs[0];
                firstEmpty?.focus();
                return;
            }

            setInlineFeedback('', '');
            otpSubmitBtn.disabled = true;
            const previewUrl = await resolveViaBackend(code);
            otpSubmitBtn.disabled = false;

            if (previewUrl) {
                await openQrPreview(previewUrl);
            }
        });
    }

    if (toggleUrlBtn && manualUrlBox) {
        toggleUrlBtn.addEventListener('click', function () {
            const nextHidden = !manualUrlBox.hidden;
            manualUrlBox.hidden = nextHidden;
            toggleUrlBtn.setAttribute('aria-expanded', String(!nextHidden));
            if (!nextHidden) manualUrlInput?.focus();
        });
    }

    if (submitUrlBtn && manualUrlInput) {
        const submitManualUrl = async () => {
            const raw = manualUrlInput.value.trim();
            if (!raw) {
                setInlineFeedback('Vui lòng dán đường dẫn QR điểm danh.', 'error');
                return;
            }
            const handled = await handleDecodedQrText(raw);
            if (!handled) {
                setInlineFeedback('Đường dẫn QR không thuộc hệ thống điểm danh của UIT Club.', 'error');
            }
        };
        submitUrlBtn.addEventListener('click', submitManualUrl);
        manualUrlInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                submitManualUrl();
            }
        });
    }

    // ------------------------------------------------------------------
    // Lịch sử điểm danh sự kiện (Lọc, Tìm kiếm, Phân trang, Xem biên nhận)
    // ------------------------------------------------------------------
    function prependHistoryItem(item) {
        historyState = [item, ...historyState.filter((row) => String(row.id) !== String(item.id))];
        updateCounters();
        historyPage = 1;
        renderHistory();
    }

    function updateCounters() {
        const total = historyState.length;
        const qrCount = historyState.filter((r) => r.methodCode !== 'MANUAL').length;
        const manualCount = historyState.filter((r) => r.methodCode === 'MANUAL').length;
        const totalReg = Math.max(Number(initialStats.totalRegisteredCount || 0), total);
        const rate = totalReg > 0 ? Math.min(100, Math.round((total / totalReg) * 100)) : 0;

        document.getElementById('qr-stat-checkedin').textContent = String(total);
        document.getElementById('qr-stat-qrself').textContent = String(qrCount);
        document.getElementById('qr-sub-qrself').textContent = String(qrCount);
        document.getElementById('qr-sub-manual').textContent = String(manualCount);
        document.getElementById('qr-sub-rate').textContent = rate + '%';

        document.getElementById('qr-history-badge').textContent = String(total);
        document.getElementById('count-history-all').textContent = String(total);
        document.getElementById('count-history-qr').textContent = String(qrCount);
        document.getElementById('count-history-manual').textContent = String(manualCount);
    }

    function renderHistory() {
        const tbody = document.getElementById('qr-history-tbody');
        const emptyBox = document.getElementById('qr-history-empty');
        const tableWrap = document.getElementById('qr-history-table-wrap');
        const rangeEl = document.getElementById('qr-history-range');
        const paginationEl = document.getElementById('qr-history-pagination');
        if (!tbody || !emptyBox || !tableWrap) return;

        const keyword = historySearchTerm.trim().toLowerCase();
        const filtered = historyState.filter((item) => {
            if (activeHistoryFilter === 'QR_SELF' && item.methodCode === 'MANUAL') return false;
            if (activeHistoryFilter === 'MANUAL' && item.methodCode !== 'MANUAL') return false;
            if (!keyword) return true;
            const hay = `${item.tenSuKien} ${item.clb} ${item.diaDiem} ${item.phuongThuc}`.toLowerCase();
            return hay.includes(keyword);
        });

        if (!filtered.length) {
            emptyBox.hidden = false;
            tableWrap.hidden = true;
            tbody.replaceChildren();
            if (rangeEl) rangeEl.textContent = 'Hiển thị 0–0 trong 0 lượt điểm danh';
            if (paginationEl) paginationEl.replaceChildren();
            return;
        }

        emptyBox.hidden = true;
        tableWrap.hidden = false;

        const totalPages = Math.max(1, Math.ceil(filtered.length / HISTORY_PER_PAGE));
        if (historyPage > totalPages) historyPage = totalPages;
        const startIdx = (historyPage - 1) * HISTORY_PER_PAGE;
        const slice = filtered.slice(startIdx, startIdx + HISTORY_PER_PAGE);

        const rows = slice.map((item) => {
            const tr = document.createElement('tr');

            const tdEvent = document.createElement('td');
            const eventCell = document.createElement('div');
            eventCell.className = 'portal-event-cell';

            const avatar = document.createElement('span');
            avatar.className = 'qr-history-avatar';
            avatar.textContent = item.initials || 'SK';

            const info = document.createElement('div');
            info.className = 'portal-event-info';
            const title = document.createElement('span');
            title.className = 'portal-event-title';
            title.textContent = item.tenSuKien;
            const clubMeta = document.createElement('span');
            clubMeta.className = 'portal-club-meta';
            clubMeta.textContent = item.clubCode ? `${item.clb} (${item.clubCode})` : item.clb;
            info.append(title, clubMeta);
            eventCell.append(avatar, info);
            tdEvent.appendChild(eventCell);

            const tdTime = document.createElement('td');
            const timeWrap = document.createElement('div');
            timeWrap.className = 'portal-time-cell';
            const timeMain = document.createElement('span');
            timeMain.className = 'portal-time-main';
            timeMain.textContent = item.checkInTime || '—';
            const timeSub = document.createElement('span');
            timeSub.className = 'portal-time-sub';
            timeSub.textContent = item.checkInDate || '';
            timeWrap.append(timeMain, timeSub);
            tdTime.appendChild(timeWrap);

            const tdMethod = document.createElement('td');
            const methodPill = document.createElement('span');
            methodPill.className = 'qr-method-pill ' + (item.methodCode === 'MANUAL' ? 'is-manual' : 'is-qr');
            methodPill.innerHTML = item.methodCode === 'MANUAL'
                ? '<i class="bi bi-pencil-square"></i> Thủ công'
                : '<i class="bi bi-qr-code-scan"></i> Tự quét QR';
            tdMethod.appendChild(methodPill);

            const tdLocation = document.createElement('td');
            const locWrap = document.createElement('div');
            locWrap.className = 'portal-time-cell';
            const locMain = document.createElement('span');
            locMain.className = 'portal-time-main';
            locMain.textContent = item.diaDiem || 'Chưa cập nhật';
            const locSub = document.createElement('span');
            locSub.className = 'portal-time-sub';
            locSub.textContent = item.loaiSuKien || 'Sự kiện';
            locWrap.append(locMain, locSub);
            tdLocation.appendChild(locWrap);

            const tdStatus = document.createElement('td');
            const statusTag = document.createElement('span');
            statusTag.className = 'portal-status-tag is-registered';
            statusTag.innerHTML = '<i></i>Hợp lệ';
            tdStatus.appendChild(statusTag);

            const tdAction = document.createElement('td');
            tdAction.className = 'text-end';
            const receiptBtn = document.createElement('button');
            receiptBtn.type = 'button';
            receiptBtn.className = 'qr-receipt-btn';
            receiptBtn.textContent = 'Xem biên nhận';
            receiptBtn.addEventListener('click', () => openReceiptModal(item));
            tdAction.appendChild(receiptBtn);

            tr.append(tdEvent, tdTime, tdMethod, tdLocation, tdStatus, tdAction);
            return tr;
        });

        tbody.replaceChildren(...rows);

        if (rangeEl) {
            rangeEl.textContent = `Hiển thị ${startIdx + 1}–${startIdx + slice.length} trong ${filtered.length} lượt điểm danh`;
        }

        if (paginationEl) {
            paginationEl.replaceChildren();
            if (totalPages > 1) {
                for (let p = 1; p <= totalPages; p++) {
                    const li = document.createElement('li');
                    li.className = 'page-item' + (p === historyPage ? ' active' : '');
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'page-link';
                    btn.textContent = String(p);
                    btn.addEventListener('click', () => {
                        historyPage = p;
                        renderHistory();
                    });
                    li.appendChild(btn);
                    paginationEl.appendChild(li);
                }
            }
        }
    }

    function openReceiptModal(item) {
        if (!receiptModal) return;
        document.getElementById('receipt-event').textContent = item.tenSuKien || '—';
        document.getElementById('receipt-club').textContent = item.clb || '—';
        document.getElementById('receipt-location').textContent = item.diaDiem || '—';
        document.getElementById('receipt-time').textContent = item.thoiGianCheckIn || '—';
        document.getElementById('receipt-method').textContent = item.phuongThuc || '—';

        const linkEl = document.getElementById('receipt-event-link');
        if (linkEl) {
            if (item.eventUrl) {
                linkEl.href = item.eventUrl;
                linkEl.hidden = false;
            } else {
                linkEl.hidden = true;
            }
        }
        receiptModal.show();
    }

    document.querySelectorAll('[data-history-filter]').forEach((btn) => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('[data-history-filter]').forEach((b) => b.classList.remove('is-active'));
            btn.classList.add('is-active');
            activeHistoryFilter = btn.dataset.historyFilter || 'all';
            historyPage = 1;
            renderHistory();
        });
    });

    const historySearchEl = document.getElementById('qr-history-search');
    if (historySearchEl) {
        historySearchEl.addEventListener('input', function () {
            historySearchTerm = historySearchEl.value;
            historyPage = 1;
            renderHistory();
        });
    }

    renderHistory();
});
</script>
@endpush
