@extends('layouts.main')

@section('title', 'Điểm danh & QR | ' . $suKien->TenSuKien)

@section('content')
    <section class="attendance-page">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-2" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show mb-2" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
            </div>
        @endif

        <div class="attendance-heading">
            <div>
                <div class="eyebrow">UIT CLUB <span>/</span> QUẢN LÝ SỰ KIỆN <span>/</span> ĐIỂM DANH</div>
                <h1>Điểm danh &amp; Trình chiếu QR</h1>
                <p>Bảng điều khiển điểm danh cho sự kiện. Người tham gia quét mã QR sẽ tự động đối chiếu với danh sách đăng ký.</p>
            </div>
            <div class="attendance-heading-actions">
                <span class="attendance-status {{ $suKien->TrangThaiCheckIn ? 'is-open' : 'is-closed' }}" id="attendance-session-badge">
                    <i></i>{{ $suKien->TrangThaiCheckIn ? 'Đang mở điểm danh' : 'Đang đóng điểm danh' }}
                </span>
                <form method="POST" action="{{ route('sukien.attendance.toggle', $suKien->MaSuKien) }}" class="d-inline">
                    @csrf
                    <button class="secondary-button" type="submit">
                        {{ $suKien->TrangThaiCheckIn ? 'Đóng điểm danh' : 'Mở điểm danh' }}
                    </button>
                </form>
                <button class="secondary-button" type="button" data-fullscreen-toggle>⛶ Trình chiếu toàn màn hình</button>
                <a class="secondary-button" href="{{ route('sukien.show', $suKien->MaSuKien) }}">Chi tiết sự kiện</a>
            </div>
        </div>

        <article class="attendance-event-banner">
            <span class="attendance-event-icon" aria-hidden="true">⌁</span>
            <div class="attendance-event-copy">
                <span>{{ $suKien->DiaDiem ?: 'Chưa cập nhật địa điểm' }}</span>
                <h2>{{ $suKien->TenSuKien }}</h2>
            </div>
            <div class="attendance-event-state">
                <strong>{{ str_replace('_', ' ', $suKien->TrangThai->value) }}</strong>
                <span>Sức chứa tối đa: {{ number_format($suKien->SoLuongToiDa) }}</span>
            </div>
        </article>

        <section class="attendance-main-grid" aria-label="Mã QR điểm danh">
            <div class="attendance-qr-card">
                <div class="attendance-qr-placeholder p-3 bg-white" style="width: 190px; height: 190px; flex-basis: 190px; justify-items: center;">
                    <div id="event-qr-code" class="bg-white p-1" aria-label="Mã QR điểm danh sự kiện"></div>
                    <span class="attendance-qr-corner attendance-qr-corner-top-left"></span>
                    <span class="attendance-qr-corner attendance-qr-corner-top-right"></span>
                    <span class="attendance-qr-corner attendance-qr-corner-bottom-left"></span>
                </div>
                <div>
                    <span class="attendance-section-kicker">ĐIỂM DANH SỰ KIỆN</span>
                    <h2>{{ $suKien->TrangThaiCheckIn ? 'Mã QR đang hoạt động' : 'Mã QR đã tạo (Chưa mở phiên)' }}</h2>
                    <p>
                        @if ($suKien->TrangThaiCheckIn)
                            Sinh viên quét mã QR này để tự động điểm danh. Hệ thống chỉ ghi nhận những tài khoản có trong danh sách đăng ký sự kiện.
                        @else
                            Mã QR đã sẵn sàng. Nhấn <strong>Mở điểm danh</strong> để bắt đầu tiếp nhận lượt quét QR từ người tham gia.
                        @endif
                    </p>
                    @if (! empty($backupCode))
                        <div class="d-inline-flex align-items-center gap-2 px-2 py-1 mb-2 rounded border" style="background: var(--surface-soft); font-size: 10px;">
                            <span class="text-muted">Mã dự phòng:</span>
                            <strong id="attendance-backup-code" style="letter-spacing: 1px; color: var(--blue);">{{ $backupCode }}</strong>
                        </div>
                    @endif
                    <div class="d-flex flex-wrap gap-2">
                        <button class="secondary-button" type="button" id="btn-copy-qr-url" data-url="{{ $qrUrl }}">
                            Sao chép link QR
                        </button>
                        <button class="secondary-button" type="button" id="btn-download-qr-png">
                            Tải ảnh QR
                        </button>
                        <form method="POST" action="{{ route('sukien.attendance.regenerate', $suKien->MaSuKien) }}" class="d-inline"
                              onsubmit="return confirm('Tạo lại mã QR mới sẽ làm mã QR cũ hết hiệu lực. Bạn chắc chắn chứ?');">
                            @csrf
                            <button class="secondary-button" type="submit">Tạo lại mã QR</button>
                        </form>
                    </div>
                </div>
            </div>
            <aside class="attendance-session-card">
                <span class="attendance-section-kicker">THÔNG TIN SỰ KIỆN</span>
                <h2>{{ $suKien->TenSuKien }}</h2>
                <dl>
                    <div><dt>Thời gian bắt đầu</dt><dd>{{ $suKien->ThoiGianBatDau?->format('d/m/Y H:i') ?: 'Chưa cập nhật' }}</dd></div>
                    <div><dt>Thời gian kết thúc</dt><dd>{{ $suKien->ThoiGianKetThuc?->format('d/m/Y H:i') ?: 'Chưa cập nhật' }}</dd></div>
                    <div><dt>Đã đăng ký</dt><dd id="session-total-registered">{{ number_format($stats['totalRegistered']) }} người</dd></div>
                    <div><dt>Trạng thái phiên QR</dt><dd>{{ $suKien->TrangThaiCheckIn ? 'ĐANG MỞ' : 'ĐANG ĐÓNG' }}</dd></div>
                </dl>
            </aside>
        </section>

        <section class="attendance-stats" aria-label="Tổng quan lượt điểm danh">
            <article class="attendance-stat-card">
                <span>ĐÃ CHECK-IN</span>
                <strong id="stat-checked-in">{{ $stats['checkedIn'] }}</strong>
                <small>Tổng số người đã điểm danh</small>
            </article>
            <article class="attendance-stat-card">
                <span>TỰ QUÉT QR</span>
                <strong id="stat-qr-self">{{ $stats['qrSelf'] }}</strong>
                <small>Điểm danh qua mã QR</small>
            </article>
            <article class="attendance-stat-card">
                <span>ĐIỂM DANH THỦ CÔNG</span>
                <strong id="stat-manual">{{ $stats['manual'] }}</strong>
                <small>Ban tổ chức xác nhận tay</small>
            </article>
            <article class="attendance-stat-card">
                <span>SỨC CHỨA</span>
                <strong>{{ number_format($suKien->SoLuongToiDa) }}</strong>
                <small>Đã đăng ký: <span id="stat-registered">{{ $stats['totalRegistered'] }}</span></small>
            </article>
        </section>

        <section class="attendance-roster">
            <div class="attendance-roster-heading">
                <div>
                    <h2>Danh sách đã điểm danh</h2>
                    <p>Danh sách tự động đồng bộ mỗi 4 giây khi người tham gia quét mã QR thành công.</p>
                </div>
                <div class="d-flex gap-2">
                    <button class="secondary-button" type="button" id="btn-refresh-roster">Làm mới</button>
                    <a class="secondary-button" href="{{ route('sukien.show', $suKien->MaSuKien) }}">← Quay lại chi tiết</a>
                </div>
            </div>

            <div id="checked-in-empty" class="attendance-empty" @if ($checkedInList->isNotEmpty()) hidden @endif>
                <span class="attendance-empty-icon" aria-hidden="true">✓</span>
                <strong>Chưa có lượt điểm danh</strong>
                <span>Hiện chưa có dữ liệu check-in được lưu cho sự kiện này.</span>
            </div>

            <div id="checked-in-table-wrap" class="table-responsive px-3 pb-3" @if ($checkedInList->isEmpty()) hidden @endif>
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Họ và tên</th>
                            <th>MSSV</th>
                            <th>Email</th>
                            <th>Phương thức</th>
                            <th>Thời gian check-in</th>
                        </tr>
                    </thead>
                    <tbody id="checked-in-tbody">
                        @foreach ($checkedInList as $index => $dk)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td class="fw-semibold">{{ $dk->nguoiDung?->HoTen ?? 'Không rõ' }}</td>
                                <td>{{ $dk->nguoiDung?->MSSV ?? '—' }}</td>
                                <td class="text-muted">{{ $dk->nguoiDung?->Email ?? '—' }}</td>
                                <td>
                                    @if ($dk->PhuongThucCheckIn === 'MANUAL')
                                        <span class="badge bg-secondary">Thủ công</span>
                                    @else
                                        <span class="badge bg-success">Tự quét QR</span>
                                    @endif
                                </td>
                                <td>{{ $dk->ThoiGianCheckIn?->format('H:i:s d/m/Y') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        @if ($pendingList->isNotEmpty())
            <section class="attendance-roster">
                <div class="attendance-roster-heading">
                    <div>
                        <h2>Danh sách đã đăng ký (Chưa điểm danh)</h2>
                        <p>Dùng nút "Xác nhận có mặt" để điểm danh thủ công dự phòng nếu sinh viên gặp sự cố thiết bị.</p>
                    </div>
                </div>
                <div class="table-responsive px-3 pb-3">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Họ và tên</th>
                                <th>MSSV</th>
                                <th>Email</th>
                                <th class="text-end">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody id="pending-tbody">
                            @foreach ($pendingList as $index => $dk)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td class="fw-semibold">{{ $dk->nguoiDung?->HoTen ?? 'Không rõ' }}</td>
                                    <td>{{ $dk->nguoiDung?->MSSV ?? '—' }}</td>
                                    <td class="text-muted">{{ $dk->nguoiDung?->Email ?? '—' }}</td>
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('sukien.attendance.manual', [$suKien->MaSuKien, $dk->MaDangKy]) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-success">Xác nhận có mặt</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </section>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const qrContainer = document.getElementById('event-qr-code');
    const qrUrl = @json($qrUrl);
    const dataUrl = @json(route('sukien.attendance.data', $suKien->MaSuKien));
    const csrfToken = @json(csrf_token());
    let isOpen = @json((bool) $suKien->TrangThaiCheckIn);

    if (qrContainer && typeof QRCode !== 'undefined') {
        new QRCode(qrContainer, {
            text: qrUrl,
            width: 148,
            height: 148,
            colorDark: '#0f172a',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.M
        });
    }

    const downloadBtn = document.getElementById('btn-download-qr-png');
    if (downloadBtn && qrContainer) {
        downloadBtn.addEventListener('click', function () {
            const sourceCanvas = qrContainer.querySelector('canvas');
            const sourceImg = qrContainer.querySelector('img');
            const exportCanvas = document.createElement('canvas');
            const size = 360;
            const pad = 40;
            exportCanvas.width = size;
            exportCanvas.height = size;
            const ctx = exportCanvas.getContext('2d');
            if (!ctx) return;

            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, size, size);
            ctx.imageSmoothingEnabled = false;

            if (sourceCanvas) {
                ctx.drawImage(sourceCanvas, pad, pad, size - pad * 2, size - pad * 2);
            } else if (sourceImg && sourceImg.complete) {
                ctx.drawImage(sourceImg, pad, pad, size - pad * 2, size - pad * 2);
            } else {
                return;
            }

            const link = document.createElement('a');
            link.href = exportCanvas.toDataURL('image/png');
            link.download = 'qr-su-kien-{{ $suKien->MaSuKien }}.png';
            link.click();
        });
    }

    const copyBtn = document.getElementById('btn-copy-qr-url');
    if (copyBtn) {
        copyBtn.addEventListener('click', async function () {
            try {
                await navigator.clipboard.writeText(copyBtn.dataset.url);
                const original = copyBtn.textContent;
                copyBtn.textContent = 'Đã sao chép!';
                setTimeout(() => { copyBtn.textContent = original; }, 2000);
            } catch (e) {
                prompt('Sao chép đường dẫn điểm danh:', copyBtn.dataset.url);
            }
        });
    }

    function renderCheckedInRows(list) {
        const emptyBox = document.getElementById('checked-in-empty');
        const tableWrap = document.getElementById('checked-in-table-wrap');
        const tbody = document.getElementById('checked-in-tbody');
        if (!tbody || !emptyBox || !tableWrap) return;

        if (!list.length) {
            emptyBox.hidden = false;
            tableWrap.hidden = true;
            tbody.replaceChildren();
            return;
        }

        emptyBox.hidden = true;
        tableWrap.hidden = false;

        const rows = list.map((item, idx) => {
            const tr = document.createElement('tr');

            const tdIdx = document.createElement('td');
            tdIdx.textContent = String(idx + 1);

            const tdName = document.createElement('td');
            tdName.className = 'fw-semibold';
            tdName.textContent = item.name;

            const tdMssv = document.createElement('td');
            tdMssv.textContent = item.mssv;

            const tdEmail = document.createElement('td');
            tdEmail.className = 'text-muted';
            tdEmail.textContent = item.email;

            const tdMethod = document.createElement('td');
            const badge = document.createElement('span');
            badge.className = item.methodCode === 'MANUAL' ? 'badge bg-secondary' : 'badge bg-success';
            badge.textContent = item.method;
            tdMethod.appendChild(badge);

            const tdTime = document.createElement('td');
            tdTime.textContent = item.checkedInAt;

            tr.append(tdIdx, tdName, tdMssv, tdEmail, tdMethod, tdTime);
            return tr;
        });

        tbody.replaceChildren(...rows);
    }

    function renderPendingRows(list) {
        const tbody = document.getElementById('pending-tbody');
        if (!tbody) return;

        const rows = list.map((item, idx) => {
            const tr = document.createElement('tr');

            const tdIdx = document.createElement('td');
            tdIdx.textContent = String(idx + 1);

            const tdName = document.createElement('td');
            tdName.className = 'fw-semibold';
            tdName.textContent = item.name;

            const tdMssv = document.createElement('td');
            tdMssv.textContent = item.mssv;

            const tdEmail = document.createElement('td');
            tdEmail.className = 'text-muted';
            tdEmail.textContent = item.email;

            const tdAction = document.createElement('td');
            tdAction.className = 'text-end';

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = item.manualUrl;
            form.className = 'd-inline';

            const tokenInput = document.createElement('input');
            tokenInput.type = 'hidden';
            tokenInput.name = '_token';
            tokenInput.value = csrfToken;

            const btn = document.createElement('button');
            btn.type = 'submit';
            btn.className = 'btn btn-sm btn-outline-success';
            btn.textContent = 'Xác nhận có mặt';

            form.append(tokenInput, btn);
            tdAction.appendChild(form);
            tr.append(tdIdx, tdName, tdMssv, tdEmail, tdAction);
            return tr;
        });

        tbody.replaceChildren(...rows);
    }

    async function refreshAttendance() {
        try {
            const res = await fetch(dataUrl, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const payload = await res.json();

            isOpen = payload.isOpen;
            document.getElementById('stat-checked-in').textContent = payload.stats.checkedIn;
            document.getElementById('stat-qr-self').textContent = payload.stats.qrSelf;
            document.getElementById('stat-manual').textContent = payload.stats.manual;
            document.getElementById('stat-registered').textContent = payload.stats.totalRegistered;
            document.getElementById('session-total-registered').textContent = payload.stats.totalRegistered + ' người';

            renderCheckedInRows(payload.checkedInList);
            renderPendingRows(payload.pendingList);
        } catch (err) {
            console.error('Lỗi tải dữ liệu điểm danh:', err);
        }
    }

    const refreshBtn = document.getElementById('btn-refresh-roster');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', refreshAttendance);
    }

    setInterval(function () {
        if (isOpen) {
            refreshAttendance();
        }
    }, 4000);
});
</script>
@endpush
