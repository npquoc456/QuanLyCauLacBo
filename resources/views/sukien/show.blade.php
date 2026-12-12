@extends('layouts.main')

@section('title', $suKien->TenSuKien . ' | UIT Club')

@section('content')
    <section class="event-create-page event-readonly-page">
        <a class="detail-back" href="{{ route('sukien.index', $suKien->MaCLB ? ['ma_clb' => $suKien->MaCLB] : []) }}">← Quay lại danh sách sự kiện</a>
        <h1>Chi tiết sự kiện</h1>
        <p class="event-create-subtitle">Thông tin đầy đủ của sự kiện #{{ $suKien->MaSuKien }}.</p>

        @if ($suKien->TrangThaiKiemDuyet && $suKien->TrangThaiKiemDuyet !== \App\Enums\SuKienKiemDuyet::DA_DUYET)
            <div class="notice" role="status" style="border-color: #fecaca; background: #fef2f2; color: #991b1b;">
                <span class="notice-check" style="background: #dc2626;">!</span>
                <span>
                    Trạng thái kiểm duyệt: <strong>{{ $suKien->TrangThaiKiemDuyet->label() }}</strong>
                    @if ($suKien->LyDoKiemDuyet)
                        — Lý do: {{ $suKien->LyDoKiemDuyet }}
                    @endif
                </span>
            </div>
        @endif

        <div class="event-form-card">
            @include('sukien._form_fields', ['readonly' => true])
            <div class="event-form-actions">
                <a class="secondary-button" href="{{ route('sukien.index', $suKien->MaCLB ? ['ma_clb' => $suKien->MaCLB] : []) }}">Đóng</a>
                <a class="secondary-button" href="{{ route('sukien.attendance', $suKien->MaSuKien) }}">Điểm danh &amp; QR</a>
                <a class="primary-button" href="{{ route('sukien.edit', $suKien->MaSuKien) }}">Chỉnh sửa</a>
            </div>
        </div>
    </section>
@endsection
