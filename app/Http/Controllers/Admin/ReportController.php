<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $tenantId = auth()->user()->tenant_id;

        $dateFrom = $request->filled('date_from') ? $request->date_from : now()->startOfMonth()->toDateString();
        $dateTo = $request->filled('date_to') ? $request->date_to : now()->endOfMonth()->toDateString();

        $branchCount = \App\Models\Branch::where('tenant_id', $tenantId)->count();
        $customerCount = \App\Models\Customer::where('tenant_id', $tenantId)->count();
        $staffCount = \App\Models\User::where('tenant_id', $tenantId)->where('id', '!=', auth()->id())->count();
        $appointmentCount = \App\Models\Appointment::where('tenant_id', $tenantId)
            ->whereBetween('date', [$dateFrom, $dateTo])
            ->count();
        $revenue = \App\Models\Payment::where('tenant_id', $tenantId)
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])
            ->sum('amount_cents');

        $branchPerformance = \App\Models\Branch::query()
            ->where('tenant_id', $tenantId)
            ->withCount(['appointments as appointment_count' => function ($q) use ($dateFrom, $dateTo) {
                $q->whereBetween('date', [$dateFrom, $dateTo]);
            }])
            ->withSum(['payments as revenue' => function ($q) use ($dateFrom, $dateTo) {
                $q->where('payments.status', 'paid')
                  ->whereBetween('payments.paid_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59']);
            }], 'amount_cents')
            ->get();

        $staffPerformance = \App\Models\User::query()
            ->where('tenant_id', $tenantId)
            ->where('role', '!=', 'manager')
            ->withCount(['appointments as appointment_count' => function ($q) use ($dateFrom, $dateTo) {
                $q->whereBetween('date', [$dateFrom, $dateTo]);
            }])
            ->get();

        return view('reports.index', compact(
            'branchCount',
            'customerCount',
            'staffCount',
            'appointmentCount',
            'revenue',
            'branchPerformance',
            'staffPerformance',
            'dateFrom',
            'dateTo'
        ));
    }
}
