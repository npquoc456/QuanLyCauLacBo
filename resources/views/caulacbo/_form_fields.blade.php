@php
    $club = $club ?? null;
    $isAdminUser = auth()->user()?->isAdmin() ?? false;
    $clubCategories = \App\Models\DanhMucCLB::query()
        ->where('DangHoatDong', true)
        ->orderBy('ThuTu')
        ->orderBy('MaDanhMucCLB')
        ->get();
    $currentClubStatus = $club?->TrangThai;
    $isRestrictedStatus = in_array($currentClubStatus, [
        \App\Enums\CauLacBoTrangThai::CHO_DUYET,
        \App\Enums\CauLacBoTrangThai::TU_CHOI,
        \App\Enums\CauLacBoTrangThai::BI_KHOA,
        \App\Enums\CauLacBoTrangThai::NGUNG_HOAT_DONG,
    ], true);
@endphp
<div class="club-form-grid">
    <label class="event-field event-field-full">
        <span>Tên câu lạc bộ <b>*</b></span>
        <input class="event-input" type="text" name="TenCLB" value="{{ old('TenCLB', $club?->TenCLB) }}" maxlength="255" required>
    </label>
    <label class="event-field event-field-full">
        <span>Mô tả</span>
        <textarea class="event-input event-textarea" name="MoTa" rows="3" placeholder="Giới thiệu ngắn về câu lạc bộ...">{{ old('MoTa', $club?->MoTa) }}</textarea>
    </label>
    <label class="event-field">
        <span>Email liên hệ</span>
        <input class="event-input" type="email" name="Email" value="{{ old('Email', $club?->Email) }}" maxlength="255" placeholder="clb@example.com">
    </label>
    <label class="event-field">
        <span>Số điện thoại</span>
        <input class="event-input" type="tel" name="SDT" value="{{ old('SDT', $club?->SDT) }}" maxlength="30" placeholder="090 000 0000">
    </label>
    <label class="event-field">
        <span>Trạng thái</span>
        @if ($isAdminUser)
            <select class="event-input" name="TrangThai">
                @foreach (\App\Enums\CauLacBoTrangThai::cases() as $status)
                    <option value="{{ $status->value }}" @selected(old('TrangThai', $club?->TrangThai?->value ?? 'DANG_HOAT_DONG') === $status->value)>
                        {{ $status->label() }}
                    </option>
                @endforeach
            </select>
        @elseif ($club === null)
            <input type="hidden" name="TrangThai" value="{{ \App\Enums\CauLacBoTrangThai::CHO_DUYET->value }}">
            <output class="event-input">Chờ duyệt (Admin sẽ phê duyệt)</output>
        @elseif ($isRestrictedStatus)
            <output class="event-input">{{ $currentClubStatus?->label() }}</output>
        @else
            <select class="event-input" name="TrangThai">
                @foreach ([
                    \App\Enums\CauLacBoTrangThai::DANG_HOAT_DONG,
                    \App\Enums\CauLacBoTrangThai::SAP_DIEN_RA,
                    \App\Enums\CauLacBoTrangThai::TAM_DUNG,
                ] as $status)
                    <option value="{{ $status->value }}" @selected(old('TrangThai', $club?->TrangThai?->value ?? 'DANG_HOAT_DONG') === $status->value)>
                        {{ $status->label() }}
                    </option>
                @endforeach
            </select>
        @endif
    </label>
    <label class="event-field">
        <span>Loại / Danh mục CLB</span>
        @if ($clubCategories->isNotEmpty())
            <select class="event-input" name="MaDanhMucCLB">
                <option value="">-- Chọn loại CLB --</option>
                @foreach ($clubCategories as $category)
                    <option value="{{ $category->MaDanhMucCLB }}" @selected((string) old('MaDanhMucCLB', $club?->MaDanhMucCLB) === (string) $category->MaDanhMucCLB)>
                        {{ $category->TenDanhMuc }}
                    </option>
                @endforeach
                @if ($club?->MaDanhMucCLB && ! $clubCategories->contains('MaDanhMucCLB', $club->MaDanhMucCLB))
                    <option value="{{ $club->MaDanhMucCLB }}" selected>Danh mục #{{ $club->MaDanhMucCLB }}</option>
                @endif
            </select>
        @else
            <input class="event-input" type="number" name="MaDanhMucCLB" value="{{ old('MaDanhMucCLB', $club?->MaDanhMucCLB) }}" min="1" placeholder="Nhập mã danh mục">
        @endif
    </label>
    <div class="event-field event-field-full">
        <label for="club-logo-{{ $club?->MaCLB ?? 'new' }}"><span>Logo câu lạc bộ</span></label>
        <div class="club-image-upload">
            <input class="club-image-file-input event-background-input" id="club-logo-{{ $club?->MaCLB ?? 'new' }}" type="file" name="URLLogo" accept="image/*" aria-describedby="club-logo-help-{{ $club?->MaCLB ?? 'new' }} club-logo-name-{{ $club?->MaCLB ?? 'new' }}">
            <label class="club-image-upload-button" for="club-logo-{{ $club?->MaCLB ?? 'new' }}">↑ Chọn logo từ thiết bị</label>
            <span class="club-image-file-name" id="club-logo-name-{{ $club?->MaCLB ?? 'new' }}" data-upload-filename>Chưa chọn tệp</span>
        </div>
        <small class="event-background-help" id="club-logo-help-{{ $club?->MaCLB ?? 'new' }}">Chọn logo từ thiết bị (tối đa 5 MB). Để trống khi sửa nếu muốn giữ ảnh hiện tại.</small>
        <img class="event-background-preview club-image-preview club-logo-preview" data-background-preview src="{{ $club?->URLLogo }}" alt="Logo hiện tại của câu lạc bộ" @if(! $club?->URLLogo) hidden @endif>
    </div>
    <div class="event-field event-field-full">
        <label for="club-cover-{{ $club?->MaCLB ?? 'new' }}"><span>Ảnh nền câu lạc bộ</span></label>
        <div class="club-image-upload">
            <input class="club-image-file-input event-background-input" id="club-cover-{{ $club?->MaCLB ?? 'new' }}" type="file" name="URLAnhNen" accept="image/*" aria-describedby="club-cover-help-{{ $club?->MaCLB ?? 'new' }} club-cover-name-{{ $club?->MaCLB ?? 'new' }}">
            <label class="club-image-upload-button" for="club-cover-{{ $club?->MaCLB ?? 'new' }}">↑ Chọn ảnh nền từ thiết bị</label>
            <span class="club-image-file-name" id="club-cover-name-{{ $club?->MaCLB ?? 'new' }}" data-upload-filename>Chưa chọn tệp</span>
        </div>
        <small class="event-background-help" id="club-cover-help-{{ $club?->MaCLB ?? 'new' }}">Chọn ảnh nền từ thiết bị (tối đa 5 MB). Để trống khi sửa nếu muốn giữ ảnh hiện tại.</small>
        <img class="event-background-preview club-image-preview club-cover-preview" data-background-preview src="{{ $club?->URLAnhNen }}" alt="Ảnh nền hiện tại của câu lạc bộ" @if(! $club?->URLAnhNen) hidden @endif>
    </div>
</div>
