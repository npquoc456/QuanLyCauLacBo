<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminService;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __construct(private readonly AdminService $adminService) {}

    public function index(): View
    {
        return view('admin.dashboard', $this->adminService->getDashboardData());
    }
}
