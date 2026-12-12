<?php

namespace App\Http\Controllers\Admin;

use App\Enums\NguoiDungTrangThai;
use App\Enums\NguoiDungVaiTro;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAccountPermissionsRequest;
use App\Models\NguoiDung;
use App\Services\AdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminAccountController extends Controller
{
    public function __construct(private readonly AdminService $adminService) {}

    public function index(Request $request): View
    {
        return view('admin.accounts.index', $this->adminService->getAccountsData(
            $request->query('q'),
            $request->query('role'),
            $request->query('status'),
        ));
    }

    public function updateStatus(Request $request, NguoiDung $nguoiDung): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof NguoiDung, 403);

        $validated = $request->validate([
            'TrangThai' => ['required', Rule::enum(NguoiDungTrangThai::class)],
        ]);

        $newStatus = NguoiDungTrangThai::from($validated['TrangThai']);
        $this->adminService->updateAccountStatus($nguoiDung, $actor, $newStatus);

        $message = $newStatus === NguoiDungTrangThai::KHONG_HOAT_DONG
            ? "Đã khóa tài khoản {$nguoiDung->HoTen} ({$nguoiDung->TenTaiKhoan})."
            : "Đã mở khóa tài khoản {$nguoiDung->HoTen} ({$nguoiDung->TenTaiKhoan}).";

        return redirect()->back()->with('success', $message);
    }

    public function updatePermissions(UpdateAccountPermissionsRequest $request, NguoiDung $nguoiDung): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof NguoiDung, 403);

        $validated = $request->validated();
        $newRole = NguoiDungVaiTro::from($validated['VaiTro']);
        $mode = (string) ($validated['permission_mode'] ?? 'full');
        $permissions = $validated['permissions'] ?? [];

        $this->adminService->updateAccountPermissions(
            $nguoiDung,
            $actor,
            $newRole,
            $permissions,
            $mode,
        );

        $message = $newRole === NguoiDungVaiTro::ADMIN
            ? "Đã cập nhật phân quyền Admin cho tài khoản {$nguoiDung->HoTen}."
            : "Đã chuyển tài khoản {$nguoiDung->HoTen} về vai trò Sinh viên (Người dùng).";

        return redirect()->back()->with('success', $message);
    }
}
