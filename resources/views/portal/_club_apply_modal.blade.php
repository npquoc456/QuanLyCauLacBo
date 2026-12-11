{{-- Modal Form điền thông tin ứng tuyển Câu lạc bộ --}}
@php
    $currentUser = auth()->user();
    $hasClubErrors = old('redirect_to') === 'portal' && $errors->any();
    $oldCampaignId = old('campaign_id');
@endphp

<div
    class="modal fade portal-modal"
    id="clubApplyModal"
    tabindex="-1"
    aria-labelledby="clubApplyModalLabel"
    aria-hidden="true"
    data-reopen="{{ $hasClubErrors ? 'true' : 'false' }}"
    data-old-campaign-id="{{ $oldCampaignId }}"
    data-old-position-id="{{ old('MaViTri') }}"
>
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white">
                <div>
                    <h2 class="modal-title h5 fw-bold mb-0" id="clubApplyModalLabel">
                        <i class="bi bi-person-plus-fill me-2"></i>Đăng ký ứng tuyển Câu lạc bộ
                    </h2>
                    <small class="opacity-75">Điền thông tin ứng tuyển và gửi trực tiếp tới Ban Chủ nhiệm CLB</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>

            <form
                id="clubApplyForm"
                method="POST"
                action="{{ $oldCampaignId ? route('dot-tuyen.apply', $oldCampaignId) : '' }}"
                enctype="multipart/form-data"
            >
                @csrf
                <input type="hidden" name="redirect_to" value="portal">
                <input type="hidden" name="campaign_id" id="modalCampaignId" value="{{ $oldCampaignId }}">

                <div class="modal-body p-4">
                    {{-- Tóm tắt CLB & Đợt tuyển --}}
                    <div class="p-3 rounded-3 bg-light border mb-4">
                        <div class="fw-bold fs-6 text-success mb-1" id="modalClubName">Câu lạc bộ</div>
                        <div class="small text-secondary d-flex flex-wrap gap-3">
                            <span><i class="bi bi-megaphone me-1"></i>Đợt tuyển: <strong class="text-dark" id="modalCampaignName">—</strong></span>
                            <span><i class="bi bi-clock me-1"></i>Hạn nộp: <strong class="text-dark" id="modalCampaignDeadline">—</strong></span>
                        </div>
                    </div>

                    {{-- Thông tin sinh viên ứng tuyển --}}
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="apply_ho_ten" class="form-label fw-semibold">Họ và tên</label>
                            <input type="text" class="form-control bg-light" id="apply_ho_ten" value="{{ $currentUser->HoTen }}" readonly>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="apply_mssv" class="form-label fw-semibold">MSSV</label>
                            <input type="text" class="form-control bg-light" id="apply_mssv" value="{{ $currentUser->MSSV }}" readonly>
                        </div>
                    </div>

                    {{-- Chọn vị trí ứng tuyển --}}
                    <div class="mb-3">
                        <label for="clubApplyPosition" class="form-label fw-semibold">
                            Vị trí / Ban muốn ứng tuyển <span class="text-danger">*</span>
                        </label>
                        <select
                            id="clubApplyPosition"
                            name="MaViTri"
                            class="form-select @error('MaViTri') is-invalid @enderror"
                            required
                        >
                            <option value="">-- Chọn vị trí muốn ứng tuyển --</option>
                        </select>
                        @error('MaViTri')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Lời giới thiệu / Lý do tham gia --}}
                    <div class="mb-3">
                        <label for="apply_noi_dung" class="form-label fw-semibold">Lời giới thiệu / Lý do muốn tham gia</label>
                        <textarea
                            id="apply_noi_dung"
                            name="NoiDung"
                            rows="4"
                            maxlength="500"
                            class="form-control @error('NoiDung') is-invalid @enderror"
                            placeholder="Giới thiệu ngắn gọn về bản thân, kinh nghiệm và lý do bạn muốn gia nhập CLB..."
                        >{{ old('NoiDung') }}</textarea>
                        @error('NoiDung')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Hồ sơ đính kèm --}}
                    <div class="mb-0">
                        <label for="apply_resume" class="form-label fw-semibold">
                            Hồ sơ đính kèm / CV (PDF, DOC, DOCX &middot; tối đa 10 MB)
                        </label>
                        <input
                            type="file"
                            id="apply_resume"
                            name="resume"
                            class="form-control @error('resume') is-invalid @enderror"
                            accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                        >
                        @error('resume')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-success fw-semibold">
                        <i class="bi bi-send-check me-1"></i>Gửi hồ sơ ứng tuyển
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
