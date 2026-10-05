<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\BranchController;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use App\Models\User;
use App\Traits\Auditable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class RecycleBinController extends Controller
{
    use Auditable;

    public function index(Request $request): View
    {
        $user = $request->user();
        if ($user->role !== 'manager') {
            abort(403, 'Only workspace managers can access the central Recycle Bin.');
        }

        $tenantId = $user->tenant_id;
        $tab = $request->query('tab', 'all');
        $search = trim($request->query('search', ''));

        // Counts
        $appointmentCount = Appointment::onlyTrashed()->where('tenant_id', $tenantId)->count();
        $customerCount = Customer::onlyTrashed()->where('tenant_id', $tenantId)->count();
        $serviceCount = Service::onlyTrashed()->where('tenant_id', $tenantId)->count();
        $staffCount = User::onlyTrashed()->where('tenant_id', $tenantId)->whereIn('role', ['staff', 'manager'])->count();
        $branchCount = Branch::onlyTrashed()->where('tenant_id', $tenantId)->count();
        $allCount = $appointmentCount + $customerCount + $serviceCount + $staffCount + $branchCount;

        $counts = [
            'all' => $allCount,
            'appointments' => $appointmentCount,
            'customers' => $customerCount,
            'services' => $serviceCount,
            'staff' => $staffCount,
            'branches' => $branchCount,
        ];

        // Specific Tab queries with standard pagination
        if ($tab === 'appointments') {
            $query = Appointment::onlyTrashed()
                ->where('tenant_id', $tenantId)
                ->with(['customer', 'staff', 'service', 'branch']);

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('booking_reference', 'like', "%{$search}%")
                      ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%"))
                      ->orWhereHas('service', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
                });
            }

            $items = $query->latest('deleted_at')->paginate(20)->withQueryString();

            return view('recycle-bin.index', compact('tab', 'counts', 'items', 'search'));
        }

        if ($tab === 'customers') {
            $query = Customer::onlyTrashed()
                ->where('tenant_id', $tenantId)
                ->with('branch');

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%");
                });
            }

            $items = $query->latest('deleted_at')->paginate(20)->withQueryString();

            return view('recycle-bin.index', compact('tab', 'counts', 'items', 'search'));
        }

        if ($tab === 'services') {
            $query = Service::onlyTrashed()
                ->where('tenant_id', $tenantId)
                ->with('branch');

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
                });
            }

            $items = $query->latest('deleted_at')->paginate(20)->withQueryString();

            return view('recycle-bin.index', compact('tab', 'counts', 'items', 'search'));
        }

        if ($tab === 'staff') {
            $query = User::onlyTrashed()
                ->where('tenant_id', $tenantId)
                ->whereIn('role', ['staff', 'manager'])
                ->with('branch');

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            }

            $items = $query->latest('deleted_at')->paginate(20)->withQueryString();

            return view('recycle-bin.index', compact('tab', 'counts', 'items', 'search'));
        }

        if ($tab === 'branches') {
            $query = Branch::onlyTrashed()
                ->where('tenant_id', $tenantId);

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('address', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%");
                });
            }

            $items = $query->latest('deleted_at')->paginate(20)->withQueryString();

            return view('recycle-bin.index', compact('tab', 'counts', 'items', 'search'));
        }

        // 'all' Tab: Aggregated unified collection
        $aggregated = collect();

        // 1. Appointments
        $apptsQuery = Appointment::onlyTrashed()
            ->where('tenant_id', $tenantId)
            ->with(['customer', 'staff', 'service', 'branch']);
        if ($search !== '') {
            $apptsQuery->where(function ($q) use ($search) {
                $q->where('booking_reference', 'like', "%{$search}%")
                  ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('service', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }
        foreach ($apptsQuery->get() as $appt) {
            $customerName = $appt->customer?->name ?? 'Unknown Customer';
            $serviceName = $appt->service?->name ?? 'Service';
            $aggregated->push((object) [
                'type' => 'appointments',
                'type_label' => 'Appointment',
                'type_icon' => '◷',
                'id' => $appt->id,
                'title' => "{$customerName} — {$serviceName}",
                'subtitle' => 'Ref: ' . ($appt->booking_reference ?? ('#' . $appt->id)) . ' (' . ($appt->date ? (is_object($appt->date) ? $appt->date->format('M j, Y') : (string)$appt->date) : 'No date') . ')',
                'deleted_at' => $appt->deleted_at,
                'raw_model' => $appt,
            ]);
        }

        // 2. Customers
        $customersQuery = Customer::onlyTrashed()
            ->where('tenant_id', $tenantId)
            ->with('branch');
        if ($search !== '') {
            $customersQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }
        foreach ($customersQuery->get() as $customer) {
            $aggregated->push((object) [
                'type' => 'customers',
                'type_label' => 'Customer',
                'type_icon' => '♙',
                'id' => $customer->id,
                'title' => $customer->name,
                'subtitle' => $customer->email ?: ($customer->phone ?: 'No contact details'),
                'deleted_at' => $customer->deleted_at,
                'raw_model' => $customer,
            ]);
        }

        // 3. Services
        $servicesQuery = Service::onlyTrashed()
            ->where('tenant_id', $tenantId)
            ->with('branch');
        if ($search !== '') {
            $servicesQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }
        foreach ($servicesQuery->get() as $service) {
            $price = $service->price_cents ? '$' . number_format($service->price_cents / 100, 2) : 'Free';
            $aggregated->push((object) [
                'type' => 'services',
                'type_label' => 'Service',
                'type_icon' => '✂',
                'id' => $service->id,
                'title' => $service->name,
                'subtitle' => "{$price} · {$service->duration_minutes} mins",
                'deleted_at' => $service->deleted_at,
                'raw_model' => $service,
            ]);
        }

        // 4. Staff
        $staffQuery = User::onlyTrashed()
            ->where('tenant_id', $tenantId)
            ->whereIn('role', ['staff', 'manager'])
            ->with('branch');
        if ($search !== '') {
            $staffQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }
        foreach ($staffQuery->get() as $staffMember) {
            $aggregated->push((object) [
                'type' => 'staff',
                'type_label' => 'Staff',
                'type_icon' => '▣',
                'id' => $staffMember->id,
                'title' => $staffMember->name,
                'subtitle' => $staffMember->email . ' (' . ucfirst($staffMember->role) . ')',
                'deleted_at' => $staffMember->deleted_at,
                'raw_model' => $staffMember,
            ]);
        }

        // 5. Branches
        $branchesQuery = Branch::onlyTrashed()
            ->where('tenant_id', $tenantId);
        if ($search !== '') {
            $branchesQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }
        foreach ($branchesQuery->get() as $branch) {
            $aggregated->push((object) [
                'type' => 'branches',
                'type_label' => 'Branch',
                'type_icon' => '▤',
                'id' => $branch->id,
                'title' => $branch->name,
                'subtitle' => $branch->address ?: ($branch->phone ?: '/' . $branch->slug),
                'deleted_at' => $branch->deleted_at,
                'raw_model' => $branch,
            ]);
        }

        // Sort latest deleted_at first
        $sorted = $aggregated->sortByDesc('deleted_at')->values();

        // Paginate manually
        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 20;
        $pageItems = $sorted->slice(($page - 1) * $perPage, $perPage)->values();

        $items = new LengthAwarePaginator(
            $pageItems,
            $sorted->count(),
            $perPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath(), 'query' => $request->query()]
        );

        return view('recycle-bin.index', compact('tab', 'counts', 'items', 'search'));
    }

    public function restore(Request $request, string $type, int $id): RedirectResponse
    {
        $user = $request->user();
        if ($user->role !== 'manager') {
            abort(403);
        }

        $tenantId = $user->tenant_id;
        $returnTo = $request->input('return_to', route('workspace.recycle-bin.index', ['tab' => $request->input('tab', 'all')]));

        return match ($type) {
            'appointments' => $this->restoreAppointment($request, $tenantId, $id, $returnTo),
            'customers' => $this->restoreCustomer($request, $tenantId, $id, $returnTo),
            'services' => $this->restoreService($request, $tenantId, $id, $returnTo),
            'staff' => $this->restoreStaff($request, $tenantId, $id, $returnTo),
            'branches' => $this->restoreBranch($request, $tenantId, $id, $returnTo),
            default => redirect($returnTo)->with('error', 'Invalid item type.'),
        };
    }

    public function forceDestroy(Request $request, string $type, int $id): RedirectResponse
    {
        $user = $request->user();
        if ($user->role !== 'manager') {
            abort(403);
        }

        $tenantId = $user->tenant_id;
        $returnTo = $request->input('return_to', route('workspace.recycle-bin.index', ['tab' => $request->input('tab', 'all')]));

        return match ($type) {
            'appointments' => $this->forceDestroyAppointment($request, $tenantId, $id, $returnTo),
            'customers' => $this->forceDestroyCustomer($request, $tenantId, $id, $returnTo),
            'services' => $this->forceDestroyService($request, $tenantId, $id, $returnTo),
            'staff' => $this->forceDestroyStaff($request, $tenantId, $id, $returnTo),
            'branches' => $this->forceDestroyBranch($request, $tenantId, $id, $returnTo),
            default => redirect($returnTo)->with('error', 'Invalid item type.'),
        };
    }

    public function emptyBin(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->role !== 'manager') {
            abort(403);
        }

        $tenantId = $user->tenant_id;
        $tab = $request->input('tab', 'all');

        $deletedCount = 0;

        if ($tab === 'all' || $tab === 'appointments') {
            $appts = Appointment::onlyTrashed()->where('tenant_id', $tenantId)->get();
            foreach ($appts as $appt) {
                $appt->forceDelete();
                $deletedCount++;
            }
        }

        if ($tab === 'all' || $tab === 'customers') {
            $customers = Customer::onlyTrashed()->where('tenant_id', $tenantId)->get();
            foreach ($customers as $c) {
                $c->forceDelete();
                $deletedCount++;
            }
        }

        if ($tab === 'all' || $tab === 'services') {
            $services = Service::onlyTrashed()->where('tenant_id', $tenantId)->get();
            foreach ($services as $s) {
                $s->forceDelete();
                $deletedCount++;
            }
        }

        if ($tab === 'all' || $tab === 'staff') {
            $staff = User::onlyTrashed()->where('tenant_id', $tenantId)->whereIn('role', ['staff', 'manager'])->get();
            foreach ($staff as $u) {
                $u->forceDelete();
                $deletedCount++;
            }
        }

        if ($tab === 'all' || $tab === 'branches') {
            $branches = Branch::onlyTrashed()->where('tenant_id', $tenantId)->get();
            foreach ($branches as $b) {
                $b->forceDelete();
                $deletedCount++;
            }
        }

        $this->logAudit('recycle_bin_emptied', null, [
            'scope' => $tab,
            'items_deleted' => $deletedCount,
        ]);

        return redirect()
            ->route('workspace.recycle-bin.index', ['tab' => $tab])
            ->with('success', "Recycle Bin cleared ({$deletedCount} items permanently deleted).");
    }

    protected function restoreAppointment(Request $request, int $tenantId, int $id, string $returnTo): RedirectResponse
    {
        $appointment = Appointment::onlyTrashed()->where('tenant_id', $tenantId)->find($id);
        if (! $appointment) {
            return redirect($returnTo)->with('error', 'Appointment not found in Recycle Bin.');
        }

        // Delegate to AppointmentController's validated restore method
        return app(AppointmentController::class)->restore(
            $request->merge(['return_to' => $returnTo]),
            $appointment
        );
    }

    protected function forceDestroyAppointment(Request $request, int $tenantId, int $id, string $returnTo): RedirectResponse
    {
        $appointment = Appointment::onlyTrashed()->where('tenant_id', $tenantId)->find($id);
        if (! $appointment) {
            return redirect($returnTo)->with('error', 'Appointment not found in Recycle Bin.');
        }

        return app(AppointmentController::class)->forceDestroy(
            $request->merge(['return_to' => $returnTo]),
            $appointment
        );
    }

    protected function restoreCustomer(Request $request, int $tenantId, int $id, string $returnTo): RedirectResponse
    {
        $customer = Customer::onlyTrashed()->where('tenant_id', $tenantId)->find($id);
        if (! $customer) {
            return redirect($returnTo)->with('error', 'Customer not found in Recycle Bin.');
        }

        return app(CustomerController::class)->restore(
            $request->merge(['return_to' => $returnTo]),
            $customer
        );
    }

    protected function forceDestroyCustomer(Request $request, int $tenantId, int $id, string $returnTo): RedirectResponse
    {
        $customer = Customer::onlyTrashed()->where('tenant_id', $tenantId)->find($id);
        if (! $customer) {
            return redirect($returnTo)->with('error', 'Customer not found in Recycle Bin.');
        }

        return app(CustomerController::class)->forceDestroy(
            $request->merge(['return_to' => $returnTo]),
            $customer
        );
    }

    protected function restoreService(Request $request, int $tenantId, int $id, string $returnTo): RedirectResponse
    {
        $service = Service::onlyTrashed()->where('tenant_id', $tenantId)->find($id);
        if (! $service) {
            return redirect($returnTo)->with('error', 'Service not found in Recycle Bin.');
        }

        return app(ServiceController::class)->restore(
            $request->merge(['return_to' => $returnTo]),
            $service
        );
    }

    protected function forceDestroyService(Request $request, int $tenantId, int $id, string $returnTo): RedirectResponse
    {
        $service = Service::onlyTrashed()->where('tenant_id', $tenantId)->find($id);
        if (! $service) {
            return redirect($returnTo)->with('error', 'Service not found in Recycle Bin.');
        }

        return app(ServiceController::class)->forceDestroy(
            $request->merge(['return_to' => $returnTo]),
            $service
        );
    }

    protected function restoreStaff(Request $request, int $tenantId, int $id, string $returnTo): RedirectResponse
    {
        $staff = User::onlyTrashed()->where('tenant_id', $tenantId)->whereIn('role', ['staff', 'manager'])->find($id);
        if (! $staff) {
            return redirect($returnTo)->with('error', 'Team member not found in Recycle Bin.');
        }

        return app(StaffController::class)->restore(
            $request->merge(['return_to' => $returnTo]),
            $staff
        );
    }

    protected function forceDestroyStaff(Request $request, int $tenantId, int $id, string $returnTo): RedirectResponse
    {
        $staff = User::onlyTrashed()->where('tenant_id', $tenantId)->whereIn('role', ['staff', 'manager'])->find($id);
        if (! $staff) {
            return redirect($returnTo)->with('error', 'Team member not found in Recycle Bin.');
        }

        return app(StaffController::class)->forceDestroy(
            $request->merge(['return_to' => $returnTo]),
            $staff
        );
    }

    protected function restoreBranch(Request $request, int $tenantId, int $id, string $returnTo): RedirectResponse
    {
        $branch = Branch::onlyTrashed()->where('tenant_id', $tenantId)->find($id);
        if (! $branch) {
            return redirect($returnTo)->with('error', 'Branch not found in Recycle Bin.');
        }

        return app(BranchController::class)->restore(
            $request->merge(['return_to' => $returnTo]),
            $branch
        );
    }

    protected function forceDestroyBranch(Request $request, int $tenantId, int $id, string $returnTo): RedirectResponse
    {
        $branch = Branch::onlyTrashed()->where('tenant_id', $tenantId)->find($id);
        if (! $branch) {
            return redirect($returnTo)->with('error', 'Branch not found in Recycle Bin.');
        }

        return app(BranchController::class)->forceDestroy(
            $request->merge(['return_to' => $returnTo]),
            $branch
        );
    }
}
