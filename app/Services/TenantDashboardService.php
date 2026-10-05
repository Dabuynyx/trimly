<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\User;
use Carbon\Carbon;
use DateTimeZone;
use Illuminate\Support\Collection;

class TenantDashboardService
{
    /**
     * Retrieve all overview dashboard metrics and schedule data for the given user.
     *
     * @return array<string, mixed>
     */
    public function getDashboardData(User $user): array
    {
        $tenant = $user->tenant ?? ($user->tenant_id ? \App\Models\Tenant::find($user->tenant_id) : null);
        $tenantId = $user->tenant_id;

        $timezone = $tenant ? (string) $tenant->getSetting('timezone', 'UTC') : 'UTC';
        if (! in_array($timezone, DateTimeZone::listIdentifiers(), true)) {
            $timezone = 'UTC';
        }

        $now = Carbon::now($timezone);
        $today = $now->toDateString();
        $startOfMonth = $now->copy()->startOfMonth();
        $endOfMonth = $now->copy()->endOfMonth();

        $featureKeys = ['branches', 'staff', 'customers', 'appointments', 'payments', 'services', 'reports'];
        $features = [];
        foreach ($featureKeys as $feature) {
            $features[$feature] = $user->hasFeature($feature);
        }

        $branchCount = null;
        if ($features['branches'] && $tenantId) {
            $branchCount = Branch::query()
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->count();
        }

        $userCount = null;
        if ($features['staff'] && $tenantId) {
            $userCount = User::query()
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->whereIn('role', ['manager', 'staff'])
                ->count();
        }

        $customerCount = null;
        if ($features['customers'] && $tenantId) {
            $customerCount = Customer::query()
                ->where('tenant_id', $tenantId)
                ->where('status', 'active')
                ->count();
        }

        $monthRevenue = null;
        $hasRecordedPayments = false;

        if ($features['payments'] && $tenantId) {
            $paymentBaseQuery = Payment::query()
                ->where('tenant_id', $tenantId)
                ->where('status', 'paid');

            if ($user->role === 'staff' && $user->branch_id) {
                $paymentBaseQuery->whereHas('appointment', function ($q) use ($user) {
                    $q->where('branch_id', $user->branch_id);
                });
            }

            $hasRecordedPayments = (clone $paymentBaseQuery)->exists();

            if ($hasRecordedPayments) {
                $monthRevenue = (int) (clone $paymentBaseQuery)
                    ->whereBetween('paid_at', [$startOfMonth, $endOfMonth])
                    ->sum('amount_cents');
            }
        }

        /** @var Collection<int, Appointment> $todayAppointments */
        $todayAppointments = collect();

        if ($features['appointments'] && $tenantId) {
            $appointmentQuery = Appointment::query()
                ->where('tenant_id', $tenantId)
                ->whereDate('date', $today)
                ->with(['customer', 'staff', 'service', 'branch', 'payment']);

            if ($user->role === 'staff' && $user->branch_id) {
                $appointmentQuery->where('branch_id', $user->branch_id);
            }

            $todayAppointments = $appointmentQuery
                ->orderBy('start_time')
                ->orderBy('id')
                ->get();
        }

        return [
            'user' => $user,
            'tenant' => $tenant,
            'timezone' => $timezone,
            'today' => $today,
            'dateFormatted' => $now->format('D, M j, Y'),
            'features' => $features,
            'branchCount' => $branchCount,
            'userCount' => $userCount,
            'customerCount' => $customerCount,
            'monthRevenue' => $monthRevenue,
            'hasRecordedPayments' => $hasRecordedPayments,
            'todayAppointments' => $todayAppointments,
        ];
    }
}
