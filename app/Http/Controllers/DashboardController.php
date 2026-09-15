<?php

namespace App\Http\Controllers;

use App\Services\TenantDashboardService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected TenantDashboardService $dashboardService
    ) {}

    public function index(): View
    {
        $data = $this->dashboardService->getDashboardData(auth()->user());

        return view('dashboard.index', $data);
    }
}
