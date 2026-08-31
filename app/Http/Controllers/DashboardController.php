<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $tenant = $user->tenant;
        $tenantId = $user->tenant_id;

        $timezone = $user->tenant->settings['timezone'] ?? 'UTC';
        $today = Carbon::today($timezone)->toDateString();

        $features = [
            'branches' => true,
            'staff' => true,
            'customers' => true,
            'appointments' => true,
            'payments' => true,
        ];

        foreach ($features as $feature => $default) {
            $features[$feature] = $user->hasFeature($feature);
        }

        $branchCount = $features['branches']
            ? Branch::query()->where('tenant_id', $tenantId)->where('is_active', true)->count()
            : null;

        $userCount = $features['staff']
            ? User::query()->where('tenant_id', $tenantId)->where('is_active', true)->count()
            : null;

        $customerCount = $features['customers']
            ? Customer::query()->where('tenant_id', $tenantId)->where('status', 'active')->count()
            : null;

        $todayAppointments = $features['appointments']
            ? Appointment::query()
                ->where('tenant_id', $tenantId)
                ->where('date', $today)
                ->with(['customer', 'staff', 'service'])
                ->orderBy('start_time')
                ->get()
            : collect();

        $monthRevenue = $features['payments']
            ? Payment::query()
                ->where('tenant_id', $tenantId)
                ->where('status', 'paid')
                ->whereBetween('paid_at', [Carbon::now($timezone)->startOfMonth(), Carbon::now($timezone)])
                ->sum('amount_cents')
            : 0;

        return view('dashboard.index', compact(
            'branchCount',
            'userCount',
            'customerCount',
            'todayAppointments',
            'monthRevenue',
            'features',
            'timezone',
            'user',
            'tenant'
        ));
    }
}
