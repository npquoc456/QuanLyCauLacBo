<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Models\DanhMucCLB;
use App\Models\DanhMucDungChung;
use App\Models\DanhMucSuKien;
use App\Services\AdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminCategoryController extends Controller
{
    public function __construct(private readonly AdminService $adminService) {}

    public function index(Request $request): View
    {
        return view('admin.categories.index', $this->adminService->getCategoriesData(
            $request->query('tab'),
            $request->query('group'),
            $request->query('q'),
        ));
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $type = $validated['category_type'];
        $active = $request->boolean('DangHoatDong', true);

        if ($type === 'club_types') {
            DanhMucCLB::query()->create([
                'TenDanhMuc' => $validated['TenDanhMuc'],
                'MoTa' => $validated['MoTa'] ?? null,
                'ThuTu' => (int) ($validated['ThuTu'] ?? 0),
                'DangHoatDong' => $active,
            ]);

            return redirect()
                ->route('admin.categories.index', ['tab' => 'club_types'])
                ->with('success', 'Đã thêm loại Câu lạc bộ mới.');
        }

        if ($type === 'event_types') {
            DanhMucSuKien::query()->create([
                'TenDanhMuc' => $validated['TenDanhMuc'],
                'MoTa' => $validated['MoTa'] ?? null,
                'ThuTu' => (int) ($validated['ThuTu'] ?? 0),
                'DangHoatDong' => $active,
            ]);

            return redirect()
                ->route('admin.categories.index', ['tab' => 'event_types'])
                ->with('success', 'Đã thêm loại Sự kiện mới.');
        }

        DanhMucDungChung::query()->create([
            'NhomDanhMuc' => $validated['NhomDanhMuc'],
            'TenMuc' => $validated['TenMuc'],
            'MaGiaTri' => $validated['MaGiaTri'] ?? null,
            'MoTa' => $validated['MoTa'] ?? null,
            'ThuTu' => (int) ($validated['ThuTu'] ?? 0),
            'DangHoatDong' => $active,
        ]);

        return redirect()
            ->route('admin.categories.index', ['tab' => 'shared', 'group' => $validated['NhomDanhMuc']])
            ->with('success', 'Đã thêm mục danh mục dùng chung mới.');
    }

    public function update(StoreCategoryRequest $request, string $type, int $id): RedirectResponse
    {
        $validated = $request->validated();
        $active = $request->boolean('DangHoatDong', true);

        if ($type === 'club_types') {
            $category = DanhMucCLB::query()->findOrFail($id);
            $category->update([
                'TenDanhMuc' => $validated['TenDanhMuc'],
                'MoTa' => $validated['MoTa'] ?? null,
                'ThuTu' => (int) ($validated['ThuTu'] ?? 0),
                'DangHoatDong' => $active,
            ]);

            return redirect()
                ->route('admin.categories.index', ['tab' => 'club_types'])
                ->with('success', 'Đã cập nhật loại Câu lạc bộ.');
        }

        if ($type === 'event_types') {
            $category = DanhMucSuKien::query()->findOrFail($id);
            $category->update([
                'TenDanhMuc' => $validated['TenDanhMuc'],
                'MoTa' => $validated['MoTa'] ?? null,
                'ThuTu' => (int) ($validated['ThuTu'] ?? 0),
                'DangHoatDong' => $active,
            ]);

            return redirect()
                ->route('admin.categories.index', ['tab' => 'event_types'])
                ->with('success', 'Đã cập nhật loại Sự kiện.');
        }

        $shared = DanhMucDungChung::query()->findOrFail($id);
        $shared->update([
            'NhomDanhMuc' => $validated['NhomDanhMuc'],
            'TenMuc' => $validated['TenMuc'],
            'MaGiaTri' => $validated['MaGiaTri'] ?? null,
            'MoTa' => $validated['MoTa'] ?? null,
            'ThuTu' => (int) ($validated['ThuTu'] ?? 0),
            'DangHoatDong' => $active,
        ]);

        return redirect()
            ->route('admin.categories.index', ['tab' => 'shared', 'group' => $validated['NhomDanhMuc']])
            ->with('success', 'Đã cập nhật danh mục dùng chung.');
    }

    public function toggle(string $type, int $id): RedirectResponse
    {
        if ($type === 'club_types') {
            $category = DanhMucCLB::query()->findOrFail($id);
            $category->update(['DangHoatDong' => ! $category->DangHoatDong]);

            return redirect()->back()->with('success', 'Đã cập nhật trạng thái loại Câu lạc bộ.');
        }

        if ($type === 'event_types') {
            $category = DanhMucSuKien::query()->findOrFail($id);
            $category->update(['DangHoatDong' => ! $category->DangHoatDong]);

            return redirect()->back()->with('success', 'Đã cập nhật trạng thái loại Sự kiện.');
        }

        $shared = DanhMucDungChung::query()->findOrFail($id);
        $shared->update(['DangHoatDong' => ! $shared->DangHoatDong]);

        return redirect()->back()->with('success', 'Đã cập nhật trạng thái danh mục dùng chung.');
    }

    public function destroy(string $type, int $id): RedirectResponse
    {
        if ($type === 'club_types') {
            $category = DanhMucCLB::query()->findOrFail($id);
            $this->adminService->deleteClubCategory($category);

            return redirect()
                ->route('admin.categories.index', ['tab' => 'club_types'])
                ->with('success', 'Đã xóa loại Câu lạc bộ.');
        }

        if ($type === 'event_types') {
            $category = DanhMucSuKien::query()->findOrFail($id);
            $this->adminService->deleteEventCategory($category);

            return redirect()
                ->route('admin.categories.index', ['tab' => 'event_types'])
                ->with('success', 'Đã xóa loại Sự kiện.');
        }

        $shared = DanhMucDungChung::query()->findOrFail($id);
        $group = $shared->NhomDanhMuc?->value ?? '';
        $shared->delete();

        return redirect()
            ->route('admin.categories.index', ['tab' => 'shared', 'group' => $group])
            ->with('success', 'Đã xóa mục danh mục dùng chung.');
    }
}
