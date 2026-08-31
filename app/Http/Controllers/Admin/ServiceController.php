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
        $tenantId = auth()->user()->tenant_id;

        $query = Service::query()
            ->where('tenant_id', $tenantId)
            ->with('branch');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $services = $query->latest()->paginate(20);

        return view('services.index', compact('services'));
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

        $service = Service::create([
            'tenant_id' => auth()->user()->tenant_id,
            'branch_id' => $request->branch_id,
            'name' => $request->name,
            'description' => $request->description,
            'duration_minutes' => $request->duration_minutes,
            'price_cents' => $request->price_cents,
            'status' => $request->status,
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

        $service->update($request->validated());

        $this->logAudit('service_updated', $service, ['name' => $service->name]);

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

        $service->update([
            'status' => $service->status === 'active' ? 'inactive' : 'active',
        ]);

        $this->logAudit('service_toggled', $service, ['status' => $service->status]);

        return back()->with(
            'success',
            $service->status === 'active' ? 'Service activated.' : 'Service deactivated.'
        );
    }
}
