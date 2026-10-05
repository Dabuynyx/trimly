<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Service;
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

        $branchId = $request->filled('branch_id') ? (int) $request->branch_id : null;
        $staffId = $request->filled('staff_id') ? (int) $request->staff_id : null;
        $serviceId = $request->filled('service_id') ? (int) $request->service_id : null;
        $status = $request->filled('status') ? (string) $request->status : null;

        // Filter dropdown options
        $branches = Branch::query()
            ->where('tenant_id', $tenantId)
            ->orderBy('name')
            ->get();

        $staffMembers = User::query()
            ->where('tenant_id', $tenantId)
            ->where('role', '!=', 'customer')
            ->orderBy('name')
            ->get();

        $services = Service::query()
            ->where('tenant_id', $tenantId)
            ->orderBy('name')
            ->get();

        $appointmentStatuses = AppointmentStatus::cases();

        // 1. Base Filtered Appointments Query
        $appointmentQuery = Appointment::query()
            ->where('tenant_id', $tenantId)
            ->whereBetween('date', [$dateFrom, $dateTo])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($staffId, fn ($q) => $q->where('staff_id', $staffId))
            ->when($serviceId, fn ($q) => $q->where('service_id', $serviceId))
            ->when($status, fn ($q) => $q->where('status', $status));

        $appointmentCount = (clone $appointmentQuery)->count();

        // 2. Base Filtered Payments Query
        $paymentQuery = Payment::query()
            ->where('payments.tenant_id', $tenantId)
            ->where('payments.status', 'paid')
            ->whereBetween('payments.paid_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])
            ->whereHas('appointment', function ($q) use ($branchId, $staffId, $serviceId, $status) {
                if ($branchId) {
                    $q->where('branch_id', $branchId);
                }
                if ($staffId) {
                    $q->where('staff_id', $staffId);
                }
                if ($serviceId) {
                    $q->where('service_id', $serviceId);
                }
                if ($status) {
                    $q->where('status', $status);
                }
            });

        $revenue = (int) (clone $paymentQuery)->sum('amount_cents');
        $bookedRevenue = (int) (clone $appointmentQuery)->sum('price_cents');
        $avgAppointmentRevenue = $appointmentCount > 0 ? (int) round($revenue / $appointmentCount) : 0;

        // Financial state breakdown (Paid, Pending, Refunded, Void)
        $paymentStatusSummary = Payment::query()
            ->where('payments.tenant_id', $tenantId)
            ->whereHas('appointment', function ($q) use ($dateFrom, $dateTo, $branchId, $staffId, $serviceId, $status) {
                $q->whereBetween('date', [$dateFrom, $dateTo]);
                if ($branchId) $q->where('branch_id', $branchId);
                if ($staffId) $q->where('staff_id', $staffId);
                if ($serviceId) $q->where('service_id', $serviceId);
                if ($status) $q->where('status', $status);
            })
            ->selectRaw('status, sum(amount_cents) as total_amount')
            ->groupBy('status')
            ->pluck('total_amount', 'status');

        $pendingPaymentAmount = (int) ($paymentStatusSummary['pending'] ?? 0);
        $refundedPaymentAmount = (int) ($paymentStatusSummary['refunded'] ?? 0);

        // Top Summary Stats
        $customerCount = (clone $appointmentQuery)->distinct('customer_id')->count('customer_id');
        $staffCount = (clone $appointmentQuery)->distinct('staff_id')->count('staff_id');
        $branchCount = (clone $appointmentQuery)->distinct('branch_id')->count('branch_id');

        // Prior period calculation for trend comparison
        $diffInDays = \Carbon\Carbon::parse($dateFrom)->diffInDays(\Carbon\Carbon::parse($dateTo)) + 1;
        $prevDateTo = \Carbon\Carbon::parse($dateFrom)->subDay()->toDateString();
        $prevDateFrom = \Carbon\Carbon::parse($prevDateTo)->subDays($diffInDays - 1)->toDateString();

        $prevAppointmentQuery = Appointment::query()
            ->where('tenant_id', $tenantId)
            ->whereBetween('date', [$prevDateFrom, $prevDateTo])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($staffId, fn ($q) => $q->where('staff_id', $staffId))
            ->when($serviceId, fn ($q) => $q->where('service_id', $serviceId))
            ->when($status, fn ($q) => $q->where('status', $status));

        $prevAppointmentCount = (clone $prevAppointmentQuery)->count();
        $prevCustomerCount = (clone $prevAppointmentQuery)->distinct('customer_id')->count('customer_id');
        $prevStaffCount = (clone $prevAppointmentQuery)->distinct('staff_id')->count('staff_id');

        $prevPaymentQuery = Payment::query()
            ->where('payments.tenant_id', $tenantId)
            ->where('payments.status', 'paid')
            ->whereBetween('payments.paid_at', [$prevDateFrom . ' 00:00:00', $prevDateTo . ' 23:59:59'])
            ->whereHas('appointment', function ($q) use ($branchId, $staffId, $serviceId, $status) {
                if ($branchId) $q->where('branch_id', $branchId);
                if ($staffId) $q->where('staff_id', $staffId);
                if ($serviceId) $q->where('service_id', $serviceId);
                if ($status) $q->where('status', $status);
            });
        $prevRevenue = (int) (clone $prevPaymentQuery)->sum('amount_cents');

        $calcTrend = function (int $current, int $previous): ?array {
            if ($previous === 0) {
                return $current > 0 ? ['direction' => 'up', 'percentage' => 100] : null;
            }
            $pct = round((($current - $previous) / $previous) * 100);
            return [
                'direction' => $pct >= 0 ? 'up' : 'down',
                'percentage' => abs($pct),
            ];
        };

        $appointmentTrend = $calcTrend($appointmentCount, $prevAppointmentCount);
        $revenueTrend = $calcTrend($revenue, $prevRevenue);
        $customerTrend = $calcTrend($customerCount, $prevCustomerCount);
        $staffTrend = $calcTrend($staffCount, $prevStaffCount);

        // Daily / timeline revenue trend aggregation for the period
        $periodStart = \Carbon\Carbon::parse($dateFrom);
        $periodEnd = \Carbon\Carbon::parse($dateTo);
        $dailyPayments = Payment::query()
            ->where('payments.tenant_id', $tenantId)
            ->where('payments.status', 'paid')
            ->whereBetween('payments.paid_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])
            ->whereHas('appointment', function ($q) use ($branchId, $staffId, $serviceId, $status) {
                if ($branchId) $q->where('branch_id', $branchId);
                if ($staffId) $q->where('staff_id', $staffId);
                if ($serviceId) $q->where('service_id', $serviceId);
                if ($status) $q->where('status', $status);
            })
            ->selectRaw('DATE(payments.paid_at) as pay_date, sum(amount_cents) as daily_revenue')
            ->groupBy('pay_date')
            ->pluck('daily_revenue', 'pay_date');

        $revenueTimeline = [];
        $curr = $periodStart->copy();
        // If range is within 60 days, show daily; otherwise sample up to 30 intervals
        $stepDays = $diffInDays > 60 ? (int) ceil($diffInDays / 30) : 1;
        while ($curr->lte($periodEnd)) {
            $dStr = $curr->toDateString();
            $label = $curr->format($diffInDays > 31 ? 'M j' : 'M j');
            if ($stepDays === 1) {
                $amount = (int) ($dailyPayments[$dStr] ?? 0);
                $curr->addDay();
            } else {
                $intervalEnd = $curr->copy()->addDays($stepDays - 1);
                if ($intervalEnd->gt($periodEnd)) {
                    $intervalEnd = $periodEnd->copy();
                }
                $amount = 0;
                $scanner = $curr->copy();
                while ($scanner->lte($intervalEnd)) {
                    $amount += (int) ($dailyPayments[$scanner->toDateString()] ?? 0);
                    $scanner->addDay();
                }
                $curr->addDays($stepDays);
            }
            $revenueTimeline[] = [
                'date' => $dStr,
                'label' => $label,
                'amount_cents' => $amount,
            ];
        }

        // 3. Appointments Section Data: Status Breakdown & Recent Appointments
        $statusDistributionRaw = (clone $appointmentQuery)
            ->selectRaw('status, count(*) as count, sum(price_cents) as total_price')
            ->groupBy('status')
            ->get();

        $statusDistribution = [];
        foreach ($statusDistributionRaw as $item) {
            $key = is_object($item->status) ? $item->status->value : (string) $item->status;
            $cnt = (int) $item->count;
            $statusDistribution[$key] = [
                'count' => $cnt,
                'total_price' => (int) ($item->total_price ?? 0),
                'percentage' => $appointmentCount > 0 ? round(($cnt / $appointmentCount) * 100, 1) : 0,
            ];
        }

        $recentAppointments = (clone $appointmentQuery)
            ->with(['customer', 'staff', 'service', 'branch'])
            ->orderByDesc('date')
            ->orderByDesc('start_time')
            ->limit(10)
            ->get();

        // 4. Revenue Section Data: Payment Methods & Branch Revenue
        $paymentMethods = (clone $paymentQuery)
            ->selectRaw('method, count(*) as count, sum(amount_cents) as total_amount')
            ->groupBy('method')
            ->orderByDesc('total_amount')
            ->get()
            ->map(function ($pm) use ($revenue) {
                $total = (int) $pm->total_amount;
                $pm->percentage = $revenue > 0 ? round(($total / $revenue) * 100, 1) : 0;
                return $pm;
            });

        $branchRevenueMap = Payment::query()
            ->where('payments.tenant_id', $tenantId)
            ->where('payments.status', 'paid')
            ->whereBetween('payments.paid_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])
            ->join('appointments', 'payments.appointment_id', '=', 'appointments.id')
            ->whereNull('appointments.deleted_at')
            ->whereNull('payments.deleted_at')
            ->when($branchId, fn ($q) => $q->where('appointments.branch_id', $branchId))
            ->when($staffId, fn ($q) => $q->where('appointments.staff_id', $staffId))
            ->when($serviceId, fn ($q) => $q->where('appointments.service_id', $serviceId))
            ->when($status, fn ($q) => $q->where('appointments.status', $status))
            ->groupBy('appointments.branch_id')
            ->selectRaw('appointments.branch_id, sum(payments.amount_cents) as total_revenue')
            ->pluck('total_revenue', 'branch_id');

        $branchPerformance = Branch::query()
            ->where('tenant_id', $tenantId)
            ->when($branchId, fn ($q) => $q->where('id', $branchId))
            ->withCount(['appointments as appointment_count' => function ($q) use ($dateFrom, $dateTo, $staffId, $serviceId, $status) {
                $q->whereBetween('date', [$dateFrom, $dateTo]);
                if ($staffId) {
                    $q->where('staff_id', $staffId);
                }
                if ($serviceId) {
                    $q->where('service_id', $serviceId);
                }
                if ($status) {
                    $q->where('status', $status);
                }
            }])
            ->orderByDesc('appointment_count')
            ->get()
            ->map(function ($branch) use ($branchRevenueMap) {
                $branch->revenue = (int) ($branchRevenueMap[$branch->id] ?? 0);
                return $branch;
            });

        // 5. Services Section Data
        $serviceRevenueMap = Payment::query()
            ->where('payments.tenant_id', $tenantId)
            ->where('payments.status', 'paid')
            ->whereBetween('payments.paid_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])
            ->join('appointments', 'payments.appointment_id', '=', 'appointments.id')
            ->whereNull('appointments.deleted_at')
            ->whereNull('payments.deleted_at')
            ->when($branchId, fn ($q) => $q->where('appointments.branch_id', $branchId))
            ->when($staffId, fn ($q) => $q->where('appointments.staff_id', $staffId))
            ->when($serviceId, fn ($q) => $q->where('appointments.service_id', $serviceId))
            ->when($status, fn ($q) => $q->where('appointments.status', $status))
            ->groupBy('appointments.service_id')
            ->selectRaw('appointments.service_id, sum(payments.amount_cents) as total_revenue')
            ->pluck('total_revenue', 'service_id');

        $servicesReport = Service::query()
            ->where('tenant_id', $tenantId)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($serviceId, fn ($q) => $q->where('id', $serviceId))
            ->withCount(['appointments as appointment_count' => function ($q) use ($dateFrom, $dateTo, $branchId, $staffId, $status) {
                $q->whereBetween('date', [$dateFrom, $dateTo]);
                if ($branchId) {
                    $q->where('branch_id', $branchId);
                }
                if ($staffId) {
                    $q->where('staff_id', $staffId);
                }
                if ($status) {
                    $q->where('status', $status);
                }
            }])
            ->orderByDesc('appointment_count')
            ->get()
            ->map(function ($service) use ($serviceRevenueMap, $appointmentCount) {
                $service->revenue = (int) ($serviceRevenueMap[$service->id] ?? 0);
                $service->booking_share = $appointmentCount > 0 ? round(($service->appointment_count / $appointmentCount) * 100, 1) : 0;
                return $service;
            });

        // 6. Staff Section Data
        $staffRevenueMap = Payment::query()
            ->where('payments.tenant_id', $tenantId)
            ->where('payments.status', 'paid')
            ->whereBetween('payments.paid_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])
            ->join('appointments', 'payments.appointment_id', '=', 'appointments.id')
            ->whereNull('appointments.deleted_at')
            ->whereNull('payments.deleted_at')
            ->when($branchId, fn ($q) => $q->where('appointments.branch_id', $branchId))
            ->when($staffId, fn ($q) => $q->where('appointments.staff_id', $staffId))
            ->when($serviceId, fn ($q) => $q->where('appointments.service_id', $serviceId))
            ->when($status, fn ($q) => $q->where('appointments.status', $status))
            ->groupBy('appointments.staff_id')
            ->selectRaw('appointments.staff_id, sum(payments.amount_cents) as total_revenue')
            ->pluck('total_revenue', 'staff_id');

        $staffReport = User::query()
            ->where('tenant_id', $tenantId)
            ->where('role', '!=', 'customer')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($staffId, fn ($q) => $q->where('id', $staffId))
            ->with(['branch'])
            ->withCount(['appointments as appointment_count' => function ($q) use ($dateFrom, $dateTo, $branchId, $serviceId, $status) {
                $q->whereBetween('date', [$dateFrom, $dateTo]);
                if ($branchId) {
                    $q->where('branch_id', $branchId);
                }
                if ($serviceId) {
                    $q->where('service_id', $serviceId);
                }
                if ($status) {
                    $q->where('status', $status);
                }
            }])
            ->withCount(['appointments as completed_count' => function ($q) use ($dateFrom, $dateTo, $branchId, $serviceId) {
                $q->whereBetween('date', [$dateFrom, $dateTo])
                    ->where('status', 'completed');
                if ($branchId) {
                    $q->where('branch_id', $branchId);
                }
                if ($serviceId) {
                    $q->where('service_id', $serviceId);
                }
            }])
            ->orderByDesc('appointment_count')
            ->get()
            ->map(function ($staffMember) use ($staffRevenueMap) {
                $staffMember->revenue = (int) ($staffRevenueMap[$staffMember->id] ?? 0);
                $staffMember->completion_rate = $staffMember->appointment_count > 0
                    ? round(($staffMember->completed_count / $staffMember->appointment_count) * 100, 1)
                    : 0;
                return $staffMember;
            });

        // 7. Customers Section Data
        $topCustomerAggregates = (clone $appointmentQuery)
            ->selectRaw('customer_id, count(*) as appointment_count, max(date) as last_appointment_date')
            ->groupBy('customer_id')
            ->orderByDesc('appointment_count')
            ->limit(10)
            ->get();

        $customerIds = $topCustomerAggregates->pluck('customer_id')->filter()->all();
        $customersById = Customer::withTrashed()
            ->whereIn('id', $customerIds)
            ->get()
            ->keyBy('id');

        $customerSpendMap = Payment::query()
            ->where('payments.tenant_id', $tenantId)
            ->where('payments.status', 'paid')
            ->whereBetween('payments.paid_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])
            ->join('appointments', 'payments.appointment_id', '=', 'appointments.id')
            ->whereNull('appointments.deleted_at')
            ->whereNull('payments.deleted_at')
            ->when($branchId, fn ($q) => $q->where('appointments.branch_id', $branchId))
            ->when($staffId, fn ($q) => $q->where('appointments.staff_id', $staffId))
            ->when($serviceId, fn ($q) => $q->where('appointments.service_id', $serviceId))
            ->when($status, fn ($q) => $q->where('appointments.status', $status))
            ->whereIn('appointments.customer_id', $customerIds)
            ->groupBy('appointments.customer_id')
            ->selectRaw('appointments.customer_id, sum(payments.amount_cents) as total_spent')
            ->pluck('total_spent', 'customer_id');

        $customersReport = $topCustomerAggregates->map(function ($agg) use ($customersById, $customerSpendMap) {
            $customer = $customersById->get($agg->customer_id);
            return (object) [
                'id' => $agg->customer_id,
                'name' => $customer?->name ?? 'Unknown Customer',
                'email' => $customer?->email,
                'phone' => $customer?->phone,
                'appointment_count' => (int) $agg->appointment_count,
                'total_spent' => (int) ($customerSpendMap[$agg->customer_id] ?? 0),
                'last_appointment_date' => $agg->last_appointment_date,
            ];
        });

        $hasFilters = $request->filled('branch_id')
            || $request->filled('staff_id')
            || $request->filled('service_id')
            || $request->filled('status')
            || ($request->filled('date_from') && $request->date_from !== now()->startOfMonth()->toDateString())
            || ($request->filled('date_to') && $request->date_to !== now()->endOfMonth()->toDateString());

        return view('reports.index', compact(
            'dateFrom',
            'dateTo',
            'branchId',
            'staffId',
            'serviceId',
            'status',
            'branches',
            'staffMembers',
            'services',
            'appointmentStatuses',
            'appointmentCount',
            'revenue',
            'bookedRevenue',
            'avgAppointmentRevenue',
            'customerCount',
            'staffCount',
            'branchCount',
            'statusDistribution',
            'recentAppointments',
            'paymentMethods',
            'branchPerformance',
            'servicesReport',
            'staffReport',
            'customersReport',
            'hasFilters',
            'appointmentTrend',
            'revenueTrend',
            'customerTrend',
            'staffTrend',
            'revenueTimeline',
            'pendingPaymentAmount',
            'refundedPaymentAmount'
        ));
    }
}

