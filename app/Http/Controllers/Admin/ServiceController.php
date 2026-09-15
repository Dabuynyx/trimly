<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceStoreRequest;
use App\Http\Requests\ServiceUpdateRequest;
use App\Models\Service;
use App\Traits\Auditable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceController extends Controller
{
    use Auditable;

    public function index(Request $request): View
    {
        $this->authorize('viewAnyService', Service::class);

        $user = auth()->user();
        $tenantId = $user->tenant_id;

        $query = Service::query()
            ->where('tenant_id', $tenantId)
            ->with('branch');

        if ($user->role === 'staff' && $user->branch_id) {
            $query->where(function ($q) use ($user) {
                $q->where('branch_id', $user->branch_id)
                  ->orWhereNull('branch_id');
            });
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('description', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'archived') {
                $query->onlyTrashed();
            } else {
                $query->where('status', $request->status);
            }
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        $services = $query->latest()->paginate(20)->withQueryString();

        $branchesQuery = \App\Models\Branch::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true);

        if ($user->role === 'staff' && $user->branch_id) {
            $branchesQuery->where('id', $user->branch_id);
        }

        $branches = $branchesQuery->get();

        return view('services.index', compact('services', 'branches'));
    }

    public function create(): View
    {
        $this->authorize('createService', Service::class);

        $branches = \App\Models\Branch::query()
            ->where('tenant_id', auth()->user()->tenant_id)
            ->where('is_active', true)
            ->get();

        return view('services.create', compact('branches'));
    }

    public function store(ServiceStoreRequest $request): RedirectResponse
    {
        $this->authorize('createService', Service::class);

        $branchId = $request->filled('branch_id') ? $request->branch_id : null;

        $service = Service::create([
            'tenant_id' => auth()->user()->tenant_id,
            'branch_id' => $branchId,
            'name' => $request->name,
            'description' => $request->description,
            'duration_minutes' => $request->duration_minutes,
            'price_cents' => $request->price_cents,
            'status' => $request->status ?? \App\Enums\ServiceStatus::Active->value,
        ]);

        $this->logAudit('service_created', $service, ['name' => $service->name]);

        return redirect()
            ->route('services.index')
            ->with('success', 'Service created successfully.');
    }

    public function edit(Service $service): View
    {
        $this->authorize('updateService', $service);

        $branches = \App\Models\Branch::query()
            ->where('tenant_id', auth()->user()->tenant_id)
            ->where('is_active', true)
            ->get();

        return view('services.edit', compact('service', 'branches'));
    }

    public function update(ServiceUpdateRequest $request, Service $service): RedirectResponse
    {
        $this->authorize('updateService', $service);

        $old = $service->only(['name', 'description', 'duration_minutes', 'price_cents', 'status', 'branch_id']);

        $data = $request->validated();
        if (array_key_exists('branch_id', $data) && empty($data['branch_id'])) {
            $data['branch_id'] = null;
        }

        $service->update($data);

        $this->logAudit('service_updated', $service, [
            'name' => $service->name,
            'before' => $old,
            'after' => $service->only(['name', 'description', 'duration_minutes', 'price_cents', 'status', 'branch_id']),
        ]);

        return redirect()
            ->route('services.index')
            ->with('success', 'Service updated successfully.');
    }

    public function destroy(Service $service): RedirectResponse
    {
        $this->authorize('deleteService', $service);

        $this->logAudit('service_deleted', $service, ['name' => $service->name]);

        $service->delete();

        return redirect()
            ->route('services.index')
            ->with('success', 'Service archived successfully.');
    }

    public function toggle(Service $service): RedirectResponse
    {
        $this->authorize('toggleService', $service);

        $currentStatus = $service->status instanceof \App\Enums\ServiceStatus ? $service->status->value : (string) $service->status;
        $newStatus = $currentStatus === 'active' ? \App\Enums\ServiceStatus::Inactive : \App\Enums\ServiceStatus::Active;

        $service->update([
            'status' => $newStatus,
        ]);

        $this->logAudit('service_toggled', $service, [
            'status' => $service->status instanceof \App\Enums\ServiceStatus ? $service->status->value : $service->status,
        ]);

        return back()->with(
            'success',
            $newStatus === \App\Enums\ServiceStatus::Active ? 'Service activated.' : 'Service deactivated.'
        );
    }

    public function restore(Service $service): RedirectResponse
    {
        $this->authorize('restoreService', $service);

        $service->restore();
        $service->update(['status' => \App\Enums\ServiceStatus::Active]);

        $this->logAudit('service_restored', $service, ['name' => $service->name]);

        return redirect()
            ->route('services.index')
            ->with('success', 'Service restored successfully.');
    }
}
