<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalClients = Tenant::count();
        $activeClients = Tenant::where('status', 'active')->count();
        $inactiveClients = Tenant::where('status', 'inactive')->count();

        $totalBranches = \App\Models\Branch::count();
        $totalOwners = User::where('role', 'manager')->count();

        $recentClients = Tenant::query()
            ->latest()
            ->limit(5)
            ->get();

        $recentActivity = \App\Models\AuditLog::query()
            ->latest()
            ->limit(10)
            ->with('user')
            ->get();

        return view('platform.dashboard', compact(
            'totalClients',
            'activeClients',
            'inactiveClients',
            'totalBranches',
            'totalOwners',
            'recentClients',
            'recentActivity'
        ));
    }
}
