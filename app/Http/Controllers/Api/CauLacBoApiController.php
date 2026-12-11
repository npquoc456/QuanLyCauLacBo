<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CauLacBoRequest;
use App\Http\Resources\CauLacBoResource;
use App\Services\CauLacBoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CauLacBoApiController extends Controller
{
    public function __construct(private readonly CauLacBoService $cauLacBoService) {}

    /**
     * [API LẤY DANH SÁCH TẤT CẢ CLB]
     */
    public function index(): AnonymousResourceCollection
    {
        return CauLacBoResource::collection($this->cauLacBoService->getAll());
    }

    /**
     * [API XEM CHI TIẾT CLB THEO ID]
     */
    public function show(string $caulacbo): CauLacBoResource
    {
        return new CauLacBoResource($this->cauLacBoService->getById($caulacbo));
    }

    /**
     * [API TẠO CÂU LẠC BỘ MỚI]
     */
    public function store(CauLacBoRequest $request): JsonResponse
    {
        return (new CauLacBoResource($this->cauLacBoService->create($request->validated())))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * [API CẬP NHẬT CÂU LẠC BỘ]
     */
    public function update(CauLacBoRequest $request, string $caulacbo): CauLacBoResource
    {
        return new CauLacBoResource(
            $this->cauLacBoService->update($caulacbo, $request->validated()),
        );
    }

    /**
     * [API XÓA CÂU LẠC BỘ]
     */
    public function destroy(string $caulacbo): JsonResponse
    {
        $this->cauLacBoService->delete($caulacbo);

        return response()->json(['message' => 'Đã xóa câu lạc bộ thành công.']);
    }
}
