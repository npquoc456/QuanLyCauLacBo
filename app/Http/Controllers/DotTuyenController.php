<?php

namespace App\Http\Controllers;

use App\Enums\DonUngTrangThai;
use App\Http\Requests\ApplyDotTuyenRequest;
use App\Http\Requests\DotTuyenThanhVienRequest;
use App\Http\Requests\ReviewDonUngTuyenRequest;
use App\Models\DotTuyenThanhVien;
use App\Models\NguoiDung;
use App\Services\CauLacBoService;
use App\Services\DotTuyenService;
use App\Services\PersistentFileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DotTuyenController extends Controller
{
    public function __construct(
        private readonly DotTuyenService $dotTuyenService,
        private readonly CauLacBoService $cauLacBoService,
        private readonly PersistentFileService $persistentFiles,
    ) {}

    /**
     * [1. DANH SÁCH ĐỢT TUYỂN CỦA CLB]
     * Hiển thị trang quản lý danh sách các đợt tuyển thành viên của một câu lạc bộ cụ thể.
     * Route: GET /caulacbo/{caulacbo}/dot-tuyen (name: caulacbo.recruitments.index)
     */
    public function index(Request $request, string $caulacbo): View
    {
        $user = $this->authenticatedUser($request);

        return view('dot-tuyen.index', [
            ...$this->dotTuyenService->getManagementData(
                (int) $caulacbo,
                $user,
                $request->query('q'),
                $request->query('status'),
            ),
            'managementNavigation' => $this->cauLacBoService->getManagementNavigationData((int) $caulacbo),
        ]);
    }

    /**
     * [2. GIAO DIỆN TẠO ĐỢT TUYỂN MỚI]
     * Hiển thị form cho Ban quản lý nhập thông tin, chọn thời gian và thêm các vị trí cần tuyển.
     * Route: GET /caulacbo/{caulacbo}/dot-tuyen/tao-moi (name: caulacbo.recruitments.create)
     */
    public function create(Request $request, string $caulacbo): View
    {
        $user = $this->authenticatedUser($request);

        return view('dot-tuyen.create', [
            ...$this->dotTuyenService->getCreateData((int) $caulacbo, $user),
            'managementNavigation' => $this->cauLacBoService->getManagementNavigationData((int) $caulacbo),
        ]);
    }

    /**
     * [3. GIAO DIỆN CHỈNH SỬA ĐỢT TUYỂN]
     * Hiển thị form chỉnh sửa thông tin đợt tuyển thành viên đã tạo.
     * Route: GET /caulacbo/{caulacbo}/dot-tuyen/{dotTuyen}/chinh-sua (name: caulacbo.recruitments.edit)
     */
    public function edit(Request $request, string $caulacbo, string $dotTuyen): View
    {
        $user = $this->authenticatedUser($request);

        return view('dot-tuyen.create', [
            ...$this->dotTuyenService->getEditData((int) $caulacbo, (int) $dotTuyen, $user),
            'editing' => true,
            'managementNavigation' => $this->cauLacBoService->getManagementNavigationData((int) $caulacbo),
        ]);
    }

    /**
     * [4. LƯU ĐỢT TUYỂN MỚI VÀO CƠ SỞ DỮ LIỆU]
     * Nhận dữ liệu từ form tạo đợt tuyển, upload file ảnh poster (nếu có),
     * và lưu các vị trí tuyển tương ứng. Có hỗ trợ lưu bản nháp (draft).
     * Route: POST /caulacbo/{caulacbo}/dot-tuyen (name: caulacbo.recruitments.store)
     */
    public function store(DotTuyenThanhVienRequest $request, string $caulacbo): RedirectResponse
    {
        $user = $this->authenticatedUser($request);
        $this->dotTuyenService->create(
            (int) $caulacbo,
            $user,
            $request->validated(),
            $request->file('poster'),
            $request->validated('action') === 'draft',
        );

        return redirect()
            ->route('caulacbo.recruitments.index', $caulacbo)
            ->with('success', $request->validated('action') === 'draft'
                ? 'Đã lưu bản nháp. Bản nháp chưa hiển thị trên trang chủ.'
                : 'Đã tạo đợt tuyển. Tin tuyển thành viên đã được đăng trên trang chủ.');
    }

    /**
     * [5. CẬP NHẬT THÔNG TIN ĐỢT TUYỂN]
     * Xử lý cập nhật thông tin đợt tuyển, thay thế poster ảnh mới (nếu có).
     * Route: PUT/PATCH /caulacbo/{caulacbo}/dot-tuyen/{dotTuyen} (name: caulacbo.recruitments.update)
     */
    public function update(DotTuyenThanhVienRequest $request, string $caulacbo, string $dotTuyen): RedirectResponse
    {
        $user = $this->authenticatedUser($request);
        $this->dotTuyenService->update(
            (int) $caulacbo,
            (int) $dotTuyen,
            $user,
            $request->validated(),
            $request->file('poster'),
            $request->validated('action') === 'draft',
        );

        return redirect()
            ->route('caulacbo.recruitments.index', $caulacbo)
            ->with('success', $request->validated('action') === 'draft'
                ? 'Đã lưu thay đổi dưới dạng bản nháp.'
                : 'Đã cập nhật đợt tuyển.');
    }

    /**
     * [6. XÓA ĐỢT TUYỂN THÀNH VIÊN]
     * Xóa một đợt tuyển. Hệ thống sẽ kiểm tra ràng buộc: nếu đã có sinh viên nộp hồ sơ thì không được xóa.
     * Route: DELETE /caulacbo/{caulacbo}/dot-tuyen/{dotTuyen} (name: caulacbo.recruitments.destroy)
     */
    public function destroy(Request $request, string $caulacbo, string $dotTuyen): RedirectResponse
    {
        $this->dotTuyenService->delete(
            (int) $caulacbo,
            (int) $dotTuyen,
            $this->authenticatedUser($request),
        );

        return redirect()
            ->route('caulacbo.recruitments.index', $caulacbo)
            ->with('success', 'Đã xóa đợt tuyển.');
    }

    /**
     * [7. XEM CHI TIẾT ĐỢT TUYỂN CÔNG KHAI - DÀNH CHO ỨNG VIÊN]
     * Hiển thị thông tin đợt tuyển và danh sách các vị trí tuyển cho sinh viên xem và nộp hồ sơ.
     * Route: GET /dot-tuyen/{dotTuyen} (name: dot-tuyen.show)
     */
    public function show(Request $request, string $dotTuyen): View
    {
        $user = $request->user() instanceof NguoiDung ? $request->user() : null;

        return view('dot-tuyen.show', [
            'campaign' => $this->dotTuyenService->getPublicCampaign((int) $dotTuyen, $user),
        ]);
    }

    /**
     * =========================================================================
     * [8. TẢI FILE HỒ SƠ LÊN - ỨNG VIÊN NỘP ĐƠN ỨNG TUYỂN KÈM FILE CV]
     * =========================================================================
     * Chức năng: Nhận đơn ứng tuyển từ sinh viên nộp trên trang chi tiết đợt tuyển.
     * - Request: ApplyDotTuyenRequest (kiểm tra file resume: định dạng PDF, DOC, DOCX; max 10MB).
     * - File upload: $request->file('resume') -> gửi sang DotTuyenService::apply()
     * - Service sẽ lưu file vào thư mục bảo mật `storage/app/recruitment-resumes/` trên disk `local`.
     * - Lưu đường dẫn file vào cột `URLHoSo` của bảng `don_ung_tuyens`.
     * - Gửi thông báo đến Ban quản lý CLB.
     * Route: POST /dot-tuyen/{dotTuyen}/ung-tuyen (name: dot-tuyen.apply)
     */
    public function apply(ApplyDotTuyenRequest $request, string $dotTuyen): RedirectResponse
    {
        $user = $this->authenticatedUser($request);
        $campaign = DotTuyenThanhVien::query()->findOrFail($dotTuyen);
        $this->dotTuyenService->apply(
            $campaign,
            $user,
            (int) $request->validated('MaViTri'),
            $request->validated('NoiDung'),
            $request->file('resume'), // <-- File CV ứng viên gửi lên
        );

        $redirectRoute = $request->input('redirect_to') === 'portal'
            ? route('portal.index')
            : route('dot-tuyen.show', $dotTuyen);

        return redirect($redirectRoute)
            ->with('success', 'Ứng tuyển thành công. Câu lạc bộ sẽ liên hệ với bạn khi hồ sơ được xem.');
    }

    /**
     * [9. DANH SÁCH HỒ SƠ ỨNG TUYỂN - DÀNH CHO BAN QUẢN LÝ]
     * Hiển thị toàn bộ danh sách các đơn ứng tuyển của một đợt tuyển kèm bộ lọc trạng thái.
     * Route: GET /caulacbo/{caulacbo}/dot-tuyen/{dotTuyen}/ho-so (name: caulacbo.recruitments.applications)
     */
    public function applications(Request $request, string $caulacbo, string $dotTuyen): View
    {
        $user = $this->authenticatedUser($request);

        return view('dot-tuyen.applications', [
            ...$this->dotTuyenService->getApplicationsData(
                (int) $caulacbo,
                (int) $dotTuyen,
                $user,
                $request->query('status'),
            ),
            'managementNavigation' => $this->cauLacBoService->getManagementNavigationData((int) $caulacbo),
        ]);
    }

    /**
     * [10. XEM CHI TIẾT 1 HỒ SƠ ỨNG TUYỂN CỤ THỂ]
     * Hiển thị đầy đủ thông tin ứng viên, vị trí ứng tuyển, lời giới thiệu và nút tải file CV.
     * Route: GET /caulacbo/{caulacbo}/don-ung-tuyen/{donUngTuyen} (name: caulacbo.recruitments.application)
     */
    public function application(Request $request, string $caulacbo, string $donUngTuyen): View
    {
        $user = $this->authenticatedUser($request);
        $application = $this->dotTuyenService->getApplicationForManager(
            (int) $caulacbo,
            (int) $donUngTuyen,
            $user,
        );

        return view('dot-tuyen.application', [
            'club' => $this->dotTuyenService->managedClub((int) $caulacbo, $user),
            'application' => $application,
            'managementNavigation' => $this->cauLacBoService->getManagementNavigationData((int) $caulacbo),
        ]);
    }

    /**
     * [11. XÉT DUYỆT HỒ SƠ ỨNG TUYỂN]
     * Ban quản lý cập nhật kết quả duyệt (DANG_XET_DUYET, DA_DUYET, TU_CHOI) kèm ghi chú.
     * Nếu duyệt chính thức, hồ sơ sẽ được chuyển sang danh sách thành viên ở trạng thái Chờ phê duyệt.
     * Route: PATCH /caulacbo/{caulacbo}/don-ung-tuyen/{donUngTuyen} (name: caulacbo.recruitments.review)
     */
    public function review(ReviewDonUngTuyenRequest $request, string $caulacbo, string $donUngTuyen): RedirectResponse
    {
        $user = $this->authenticatedUser($request);
        $this->dotTuyenService->updateApplicationStatus(
            (int) $caulacbo,
            (int) $donUngTuyen,
            $user,
            DonUngTrangThai::from($request->validated('TrangThai')),
            $request->validated('GhiChu'),
        );

        return redirect()
            ->route('caulacbo.recruitments.application', [$caulacbo, $donUngTuyen])
            ->with('success', 'Đã cập nhật trạng thái hồ sơ ứng tuyển.');
    }

    /**
     * =========================================================================
     * [12. TẢI FILE HỒ SƠ VỀ / XEM FILE CV ĐÍNH KÈM CỦA ỨNG VIÊN]
     * =========================================================================
     * Chức năng: Cho phép Ban quản lý CLB tải hoặc mở xem file CV/hồ sơ của ứng viên.
     * - Kiểm tra người đang đăng nhập có quyền quản lý CLB sở hữu đợt tuyển này hay không.
     * - Lấy đường dẫn file từ cột `URLHoSo` trong bảng `don_ung_tuyens`.
     * - Kiểm tra file có tồn tại trong ổ đĩa cục bộ (disk `local`) không qua Storage::disk('local')->exists().
     * - Trả về luồng tải file StreamedResponse (download) với tên file chuẩn về máy người dùng.
     * Route: GET /caulacbo/{caulacbo}/don-ung-tuyen/{donUngTuyen}/ho-so (name: caulacbo.recruitments.resume)
     */
    public function resume(Request $request, string $caulacbo, string $donUngTuyen): StreamedResponse
    {
        $application = $this->dotTuyenService->getResumeForManager(
            (int) $caulacbo,
            (int) $donUngTuyen,
            $this->authenticatedUser($request),
        );
        abort_if(
            ! $application->URLHoSo
            || ! $this->persistentFiles->ensureAvailableOnDisk($application->URLHoSo, 'local'),
            404,
        );

        $extension = pathinfo($application->URLHoSo, PATHINFO_EXTENSION);

        return Storage::disk('local')->download($application->URLHoSo, $extension ? 'ho-so.'.$extension : 'ho-so');
    }

    /**
     * [HÀM TIỆN ÍCH] Lấy thông tin người dùng đang đăng nhập và kiểm tra hợp lệ
     */
    private function authenticatedUser(Request $request): NguoiDung
    {
        $user = $request->user();
        abort_unless($user instanceof NguoiDung, 403);

        return $user;
    }
}
