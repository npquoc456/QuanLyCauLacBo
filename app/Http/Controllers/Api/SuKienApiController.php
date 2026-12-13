<?php

namespace App\Http\Controllers\Api;

use App\Enums\NguoiDungVaiTro;
use App\Http\Controllers\Controller;
use App\Http\Requests\SuKienRequest;
use App\Http\Resources\SuKienResource;
use App\Models\NguoiDung;
use App\Services\CauLacBoService;
use App\Services\SuKienService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SuKienApiController extends Controller
{
    public function __construct(
        protected SuKienService $suKienService,
        private readonly CauLacBoService $cauLacBoService,
    ) {}

    /**
     * [API LẤY DANH SÁCH TẤT CẢ SỰ KIỆN]
     * GET /api/sukien
     */
    public function index(): AnonymousResourceCollection
    {
        $suKiens = $this->suKienService->getAll();

        return SuKienResource::collection($suKiens);
    }

    /**
     * [API XEM CHI TIẾT SỰ KIỆN THEO ID]
     * GET /api/sukien/{id}
     */
    public function show(string $id): SuKienResource
    {
        $suKien = $this->suKienService->getById($id);

        return new SuKienResource($suKien);
    }

    /**
     * [API TẠO SỰ KIỆN MỚI]
     * POST /api/sukien
     */
    public function store(SuKienRequest $request): JsonResponse
    {
        $user = $this->authenticatedUser($request);
        $clubId = $request->integer('MaCLB') ?: null;
        $this->authorizeEventManagement($user, $clubId);

        $suKien = $this->suKienService->create($request->validated());

        return (new SuKienResource($suKien))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * [API CẬP NHẬT SỰ KIỆN THEO ID]
     * PUT /api/sukien/{id}
     */
    public function update(SuKienRequest $request, string $id): SuKienResource
    {
        $user = $this->authenticatedUser($request);
        $existingEvent = $this->suKienService->getById($id);
        $this->authorizeEventManagement($user, $existingEvent->MaCLB);

        if ($request->exists('MaCLB')) {
            $newClubId = $request->integer('MaCLB') ?: null;
            if ($newClubId !== $existingEvent->MaCLB) {
                $this->authorizeEventManagement($user, $newClubId);
            }
        }

        $suKien = $this->suKienService->update($id, $request->validated());

        return new SuKienResource($suKien);
    }

    /**
     * [API XÓA SỰ KIỆN THEO ID]
     * DELETE /api/sukien/{id}
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $user = $this->authenticatedUser($request);
        $existingEvent = $this->suKienService->getById($id);
        $this->authorizeEventManagement($user, $existingEvent->MaCLB);

        $this->suKienService->delete($id);

        return response()->json([
            'message' => 'Đã xóa sự kiện thành công!',
        ], 200);
    }

    private function authenticatedUser(Request $request): NguoiDung
    {
        $user = $request->user();
        if (! $user instanceof NguoiDung) {
            abort(401, 'Bạn chưa đăng nhập.');
        }

        return $user;
    }

    private function authorizeEventManagement(NguoiDung $user, ?int $clubId): void
    {
        if ($clubId === null) {
            if ($user->VaiTro !== NguoiDungVaiTro::ADMIN) {
                abort(403, 'Chỉ Quản trị viên mới có quyền thao tác trên sự kiện chung.');
            }

            return;
        }

        if (! $this->cauLacBoService->canManageClub($user, $clubId)) {
            abort(403, 'Bạn không có quyền quản lý sự kiện của câu lạc bộ này.');
        }
    }
}
