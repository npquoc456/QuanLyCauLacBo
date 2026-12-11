<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuKienRequest;
use App\Http\Resources\SuKienResource;
use App\Services\SuKienService;
use Illuminate\Http\JsonResponse;

class SuKienApiController extends Controller
{
    protected SuKienService $suKienService;

    public function __construct(SuKienService $suKienService)
    {
        $this->suKienService = $suKienService;
    }

    /**
     * [API LẤY DANH SÁCH TẤT CẢ SỰ KIỆN]
     * GET /api/sukien
     */
    public function index()
    {
        $suKiens = $this->suKienService->getAll();

        return SuKienResource::collection($suKiens);
    }

    /**
     * [API XEM CHI TIẾT SỰ KIỆN THEO ID]
     * GET /api/sukien/{id}
     */
    public function show(string $id)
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
        $suKien = $this->suKienService->create($request->validated());

        return (new SuKienResource($suKien))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * [API CẬP NHẬT SỰ KIỆN THEO ID]
     * PUT /api/sukien/{id}
     */
    public function update(SuKienRequest $request, string $id)
    {
        $suKien = $this->suKienService->update($id, $request->validated());

        return new SuKienResource($suKien);
    }

    /**
     * [API XÓA SỰ KIỆN THEO ID]
     * DELETE /api/sukien/{id}
     */
    public function destroy(string $id): JsonResponse
    {
        $this->suKienService->delete($id);

        return response()->json([
            'message' => 'Đã xóa sự kiện thành công!',
        ], 200);
    }
}
