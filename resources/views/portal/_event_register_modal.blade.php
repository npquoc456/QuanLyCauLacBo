{{-- Modal Form điền & xác nhận thông tin đăng ký sự kiện --}}
@php
    $currentUser = auth()->user();
    $hasEventErrors = $errors->eventRegister->any();
    $oldEventId = old('event_id');
@endphp

<div
    class="modal fade portal-modal"
    id="eventRegisterModal"
    tabindex="-1"
    aria-labelledby="eventRegisterModalLabel"
    aria-hidden="true"
    data-reopen="{{ $hasEventErrors ? 'true' : 'false' }}"
    data-old-event-id="{{ $oldEventId }}"
>
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <div>
                    <h2 class="modal-title h5 fw-bold mb-0" id="eventRegisterModalLabel">
                        <i class="bi bi-calendar2-plus me-2"></i>Đăng ký tham gia sự kiện
                    </h2>
                    <small class="opacity-75">Kiểm tra thông tin sinh viên và xác nhận đăng ký</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>

            <form
                id="eventRegisterForm"
                method="POST"
                action="{{ $oldEventId ? route('portal.events.register', $oldEventId) : '' }}"
            >
                @csrf
                <input type="hidden" name="event_id" id="modalEventId" value="{{ $oldEventId }}">

                <div class="modal-body p-4">
                    {{-- Tóm tắt sự kiện đang đăng ký --}}
                    <div class="p-3 rounded-3 bg-light border mb-4">
                        <div class="fw-bold fs-6 text-primary mb-1" id="modalEventName">Sự kiện</div>
                        <div class="row g-2 small text-secondary">
                            <div class="col-12 col-sm-6">
                                <i class="bi bi-people me-1"></i>Đơn vị: <strong class="text-dark" id="modalEventClub">—</strong>
                            </div>
                            <div class="col-12 col-sm-6">
                                <i class="bi bi-person-check me-1"></i>Chỗ trống: <strong class="text-success" id="modalEventSlots">—</strong>
                            </div>
                            <div class="col-12 col-sm-6">
                                <i class="bi bi-clock me-1"></i>Thời gian: <span id="modalEventTime">—</span>
                            </div>
                            <div class="col-12 col-sm-6">
                                <i class="bi bi-geo-alt me-1"></i>Địa điểm: <span id="modalEventLocation">—</span>
                            </div>
                        </div>
                    </div>

                    @if ($errors->eventRegister->has('event_id'))
                        <div class="alert alert-danger d-flex align-items-center gap-2 py-2" role="alert">
                            <i class="bi bi-exclamation-circle-fill"></i>
                            <span>{{ $errors->eventRegister->first('event_id') }}</span>
                        </div>
                    @endif

                    {{-- Thông tin định danh sinh viên (từ tài khoản đang đăng nhập) --}}
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="reg_ho_ten" class="form-label fw-semibold">Họ và tên</label>
                            <input type="text" class="form-control bg-light" id="reg_ho_ten" value="{{ $currentUser->HoTen }}" readonly>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="reg_mssv" class="form-label fw-semibold">Mã số sinh viên (MSSV)</label>
                            <input type="text" class="form-control bg-light" id="reg_mssv" value="{{ $currentUser->MSSV }}" readonly>
                        </div>
                        <div class="col-12">
                            <label for="reg_email" class="form-label fw-semibold">Email sinh viên</label>
                            <input type="email" class="form-control bg-light" id="reg_email" value="{{ $currentUser->Email }}" readonly>
                        </div>
                    </div>

                    {{-- Thông tin liên hệ & học tập (cho phép điền / cập nhật trực tiếp) --}}
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="reg_sdt" class="form-label fw-semibold">
                                Số điện thoại liên hệ <span class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                class="form-control @error('SDT', 'eventRegister') is-invalid @enderror"
                                id="reg_sdt"
                                name="SDT"
                                placeholder="Ví dụ: 0912345678"
                                value="{{ old('SDT', $currentUser->SDT) }}"
                                required
                            >
                            @error('SDT', 'eventRegister')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="reg_khoa" class="form-label fw-semibold">
                                Khoa <span class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                class="form-control @error('Khoa', 'eventRegister') is-invalid @enderror"
                                id="reg_khoa"
                                name="Khoa"
                                placeholder="Ví dụ: Hệ thống Thông tin"
                                value="{{ old('Khoa', $currentUser->Khoa) }}"
                                required
                            >
                            @error('Khoa', 'eventRegister')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="reg_nganh" class="form-label fw-semibold">Ngành học</label>
                            <input
                                type="text"
                                class="form-control @error('Nganh', 'eventRegister') is-invalid @enderror"
                                id="reg_nganh"
                                name="Nganh"
                                placeholder="Ví dụ: Thương mại điện tử"
                                value="{{ old('Nganh', $currentUser->Nganh) }}"
                            >
                            @error('Nganh', 'eventRegister')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="reg_khoa_hoc" class="form-label fw-semibold">Khóa học</label>
                            <input
                                type="text"
                                class="form-control @error('KhoaHoc', 'eventRegister') is-invalid @enderror"
                                id="reg_khoa_hoc"
                                name="KhoaHoc"
                                placeholder="Ví dụ: K2023"
                                value="{{ old('KhoaHoc', $currentUser->KhoaHoc) }}"
                            >
                            @error('KhoaHoc', 'eventRegister')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="form-check">
                        <input
                            class="form-check-input @error('DongYNoiQuy', 'eventRegister') is-invalid @enderror"
                            type="checkbox"
                            value="1"
                            id="reg_dong_y"
                            name="DongYNoiQuy"
                            @checked(old('DongYNoiQuy'))
                        >
                        <label class="form-check-label small" for="reg_dong_y">
                            Tôi xác nhận thông tin trên là chính xác và cam kết tham gia sự kiện đúng giờ.
                        </label>
                        @error('DongYNoiQuy', 'eventRegister')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-primary fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i>Xác nhận đăng ký
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
