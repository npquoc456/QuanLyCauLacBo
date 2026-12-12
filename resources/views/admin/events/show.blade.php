@extends('layouts.main')

@section('title', 'Chi tiết & Kiểm duyệt: ' . $event->TenSuKien . ' | Admin UIT Club')

@section('content')
    @php
        $modStatus = $event->TrangThaiKiemDuyet ?? \App\Enums\SuKienKiemDuyet::DA_DUYET;
        $modBadge = match ($modStatus) {
            \App\Enums\SuKienKiemDuyet::DA_DUYET => 'is-green',
            \App\Enums\SuKienKiemDuyet::CHO_DUYET => 'is-amber',
            \App\Enums\SuKienKiemDuyet::DA_AN => 'is-slate',
            \App\Enums\SuKienKiemDuyet::DA_HUY => 'is-red',
        };
    @endphp

    <div class="admin-shell">
        @include('admin._nav')

        <section class="page-intro" style="margin-bottom: 0;">
            <div>
                <a class="detail-back" href="{{ route('admin.events.index') }}">← Quay lại danh sách sự kiện toàn hệ thống</a>
                <h1>{{ $event->TenSuKien }}</h1>
                <p>Mã sự kiện SK-{{ str_pad((string) $event->MaSuKien, 4, '0', STR_PAD_LEFT) }} · Tổ chức bởi {{ $event->cauLacBo?->TenCLB ?? 'Sự kiện chung hệ thống' }}</p>
            </div>
            <div class="intro-actions">
                <span class="admin-badge {{ $modBadge }}">{{ $modStatus->label() }}</span>
                <a class="secondary-button" href="{{ route('sukien.attendance', $event->MaSuKien) }}">Xem điểm danh &amp; QR</a>
            </div>
        </section>

        <section class="admin-detail-grid">
            <article class="admin-panel" style="display: grid; gap: 14px;">
                @if ($event->URLAnhNen)
                    <img src="{{ $event->URLAnhNen }}" alt="Ảnh nền {{ $event->TenSuKien }}" style="width: 100%; max-height: 260px; object-fit: cover; border-radius: 10px; border: 1px solid var(--line);">
                @endif

                <div class="admin-kv-grid">
                    <div class="admin-kv-item">
                        <span>Đơn vị tổ chức</span>
                        <strong>{{ $event->cauLacBo?->TenCLB ?? 'Sự kiện chung' }}</strong>
                    </div>
                    <div class="admin-kv-item">
                        <span>Loại &amp; Phân loại sự kiện</span>
                        <strong>{{ $event->LoaiSuKien?->label() ?? '—' }} · {{ $event->danhMuc?->TenDanhMuc ?? ($event->MaDanhMucSuKien ? 'Danh mục #'.$event->MaDanhMucSuKien : 'Chưa chọn danh mục') }}</strong>
                    </div>
                    <div class="admin-kv-item">
                        <span>Thời gian đăng ký</span>
                        <strong>{{ $event->ThoiGianMoDangKy?->format('H:i d/m/Y') }} → {{ $event->ThoiGianDongDangKy?->format('H:i d/m/Y') }}</strong>
                    </div>
                    <div class="admin-kv-item">
                        <span>Thời gian diễn ra</span>
                        <strong>{{ $event->ThoiGianBatDau?->format('H:i d/m/Y') }} → {{ $event->ThoiGianKetThuc?->format('H:i d/m/Y') }}</strong>
                    </div>
                    <div class="admin-kv-item">
                        <span>Địa điểm tổ chức</span>
                        <strong>{{ $event->DiaDiem ?: 'Chưa cập nhật địa điểm' }}</strong>
                    </div>
                    <div class="admin-kv-item">
                        <span>Thống kê tham gia</span>
                        <strong>{{ $activeRegistrations->count() }} / {{ $event->SoLuongToiDa > 0 ? $event->SoLuongToiDa : '∞' }} ĐK · {{ $checkedInCount }} check-in (Hủy: {{ $cancelledCount }})</strong>
                    </div>
                </div>

                <div class="admin-kv-item">
                    <span>Mô tả nội dung sự kiện</span>
                    <div style="font-size: 12px; color: var(--text); white-space: pre-line; margin-top: 4px;">{{ $event->MoTa ?: 'Chưa có mô tả chi tiết.' }}</div>
                </div>
            </article>

            <aside class="admin-panel" style="display: grid; gap: 14px; align-content: start;">
                <div class="admin-panel-head" style="margin-bottom: 0;">
                    <div>
                        <h2>Kiểm duyệt sự kiện</h2>
                        <small>Duyệt, ẩn hoặc hủy sự kiện vi phạm quy định</small>
                    </div>
                </div>

                @if ($event->nguoiKiemDuyet)
                    <div class="admin-kv-item">
                        <span>Cập nhật kiểm duyệt gần nhất</span>
                        <strong>{{ $event->nguoiKiemDuyet->HoTen }}</strong>
                        <div style="font-size: 10px; color: var(--text-faint); margin-top: 2px;">{{ $event->NgayKiemDuyet?->format('H:i d/m/Y') }}</div>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.events.moderate', $event->MaSuKien) }}" style="display: grid; gap: 12px;">
                    @csrf
                    @method('PATCH')
                    <label class="event-field">
                        <span>Trạng thái kiểm duyệt</span>
                        <select class="event-input" name="TrangThaiKiemDuyet">
                            <option value="{{ \App\Enums\SuKienKiemDuyet::DA_DUYET->value }}" @selected($modStatus === \App\Enums\SuKienKiemDuyet::DA_DUYET)>Đã duyệt / Hiển thị</option>
                            <option value="{{ \App\Enums\SuKienKiemDuyet::CHO_DUYET->value }}" @selected($modStatus === \App\Enums\SuKienKiemDuyet::CHO_DUYET)>Chờ kiểm duyệt</option>
                            <option value="{{ \App\Enums\SuKienKiemDuyet::DA_AN->value }}" @selected($modStatus === \App\Enums\SuKienKiemDuyet::DA_AN)>Ẩn sự kiện vi phạm</option>
                            <option value="{{ \App\Enums\SuKienKiemDuyet::DA_HUY->value }}" @selected($modStatus === \App\Enums\SuKienKiemDuyet::DA_HUY)>Hủy sự kiện vi phạm</option>
                        </select>
                    </label>

                    <label class="event-field">
                        <span>Lý do / Ghi chú kiểm duyệt</span>
                        <textarea class="admin-textarea" name="LyDoKiemDuyet" rows="4" placeholder="Ghi rõ lý do ẩn hoặc hủy nếu sự kiện vi phạm quy định...">{{ $event->LyDoKiemDuyet }}</textarea>
                    </label>

                    <button type="submit" class="primary-button">Cập nhật trạng thái kiểm duyệt</button>
                </form>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; padding-top: 8px; border-top: 1px solid var(--line);">
                    <form method="POST" action="{{ route('admin.events.moderate', $event->MaSuKien) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="TrangThaiKiemDuyet" value="{{ \App\Enums\SuKienKiemDuyet::DA_AN->value }}">
                        <input type="hidden" name="LyDoKiemDuyet" value="{{ $event->LyDoKiemDuyet ?: 'Tạm ẩn để rà soát nội dung vi phạm quy định.' }}">
                        <button type="submit" class="admin-btn is-warning" style="width: 100%;">Ẩn sự kiện</button>
                    </form>
                    <form method="POST" action="{{ route('admin.events.moderate', $event->MaSuKien) }}" onsubmit="return confirm('Xác nhận hủy sự kiện vi phạm quy định này?');">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="TrangThaiKiemDuyet" value="{{ \App\Enums\SuKienKiemDuyet::DA_HUY->value }}">
                        <input type="hidden" name="LyDoKiemDuyet" value="{{ $event->LyDoKiemDuyet ?: 'Sự kiện bị hủy do vi phạm quy định hệ thống.' }}">
                        <button type="submit" class="admin-btn is-danger" style="width: 100%;">Hủy sự kiện</button>
                    </form>
                </div>
            </aside>
        </section>

        <section class="admin-panel">
            <div class="admin-panel-head">
                <div>
                    <h2>Danh sách sinh viên đăng ký &amp; check-in</h2>
                    <small>Tổng {{ $activeRegistrations->count() }} lượt đăng ký hợp lệ</small>
                </div>
            </div>
            @if ($activeRegistrations->isEmpty())
                <div class="empty-state" style="padding: 20px;">
                    <strong>Chưa có sinh viên nào đăng ký sự kiện này</strong>
                </div>
            @else
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Sinh viên</th>
                                <th>MSSV</th>
                                <th>Email</th>
                                <th>Ngày đăng ký</th>
                                <th>Trạng thái</th>
                                <th>Check-in</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($activeRegistrations as $reg)
                                <tr>
                                    <td><strong>{{ $reg->nguoiDung?->HoTen ?? 'Không rõ' }}</strong></td>
                                    <td>{{ $reg->nguoiDung?->MSSV ?? '—' }}</td>
                                    <td>{{ $reg->nguoiDung?->Email ?? '—' }}</td>
                                    <td>{{ $reg->NgayDangKy?->format('H:i d/m/Y') ?? '—' }}</td>
                                    <td>
                                        <span class="admin-badge {{ $reg->TrangThai === \App\Enums\TrangThaiDangKy::DA_CHECK_IN ? 'is-green' : 'is-blue' }}">
                                            {{ $reg->TrangThai?->label() ?? 'Đã đăng ký' }}
                                        </span>
                                    </td>
                                    <td>{{ $reg->ThoiGianCheckIn?->format('H:i d/m/Y') ?? 'Chưa check-in' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
