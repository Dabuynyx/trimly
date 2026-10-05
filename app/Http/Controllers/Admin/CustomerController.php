<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerStoreRequest;
use App\Http\Requests\CustomerUpdateRequest;
use App\Models\Customer;
use App\Traits\Auditable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    use Auditable;

    public function index(Request $request): View
    {
        $this->authorize('viewAnyCustomer', Customer::class);

        $user = auth()->user();
        $tenantId = $user->tenant_id;

        $tab = $request->query('tab', ($request->query('status') === 'archived' ? 'archived' : 'active'));
        $isArchived = $tab === 'archived';

        $baseActiveQuery = Customer::query()
            ->where('tenant_id', $tenantId);
        $baseArchivedQuery = Customer::onlyTrashed()
            ->where('tenant_id', $tenantId);

        if ($user->role === 'staff' && $user->branch_id) {
            $baseActiveQuery->where(function ($q) use ($user) {
                $q->where('branch_id', $user->branch_id)
                  ->orWhereNull('branch_id');
            });
            $baseArchivedQuery->where(function ($q) use ($user) {
                $q->where('branch_id', $user->branch_id)
                  ->orWhereNull('branch_id');
            });
        }

        $activeCount = $baseActiveQuery->count();
        $archivedCount = $baseArchivedQuery->count();

        $query = Customer::query()
            ->where('tenant_id', $tenantId)
            ->with('branch');

        if ($isArchived) {
            $query->onlyTrashed();
        }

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
                  ->orWhere('email', 'like', '%' . $search . '%')
                  ->orWhere('phone', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('status') && ! $isArchived) {
            $query->where('status', $request->status);
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        $customers = $query->latest($isArchived ? 'deleted_at' : 'created_at')->paginate(20)->withQueryString();

        $branchesQuery = \App\Models\Branch::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true);

        if ($user->role === 'staff' && $user->branch_id) {
            $branchesQuery->where('id', $user->branch_id);
        }

        $branches = $branchesQuery->get();

        return view('customers.index', compact('customers', 'branches', 'activeCount', 'archivedCount', 'isArchived', 'tab'));
    }

    public function create(): View
    {
        $this->authorize('createCustomer', Customer::class);

        $user = auth()->user();
        $branchesQuery = \App\Models\Branch::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('is_active', true);

        if ($user->role === 'staff' && $user->branch_id) {
            $branchesQuery->where('id', $user->branch_id);
        }

        $branches = $branchesQuery->get();

        return view('customers.create', compact('branches'));
    }

    public function store(CustomerStoreRequest $request): RedirectResponse
    {
        $this->authorize('createCustomer', Customer::class);

        $user = auth()->user();
        $branchId = $request->filled('branch_id') ? $request->branch_id : null;
        if ($user->role === 'staff' && $user->branch_id) {
            $branchId = $user->branch_id;
        }

        $customer = Customer::create([
            'tenant_id' => $user->tenant_id,
            'branch_id' => $branchId,
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'notes' => $request->notes,
            'status' => $request->input('status', 'active') ?: 'active',
        ]);

        $this->logAudit('customer_created', $customer, ['name' => $customer->name]);

        return redirect()
            ->route('customers.index')
            ->with('success', 'Customer added successfully.');
    }

    public function edit(Customer $customer): View
    {
        $this->authorize('updateCustomer', $customer);

        $user = auth()->user();
        $branchesQuery = \App\Models\Branch::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('is_active', true);

        if ($user->role === 'staff' && $user->branch_id) {
            $branchesQuery->where('id', $user->branch_id);
        }

        $branches = $branchesQuery->get();

        return view('customers.edit', compact('customer', 'branches'));
    }

    public function update(CustomerUpdateRequest $request, Customer $customer): RedirectResponse
    {
        $this->authorize('updateCustomer', $customer);

        $old = $customer->only(['name', 'email', 'phone', 'notes', 'status', 'branch_id']);

        $data = $request->validated();
        if (array_key_exists('branch_id', $data) && empty($data['branch_id'])) {
            $data['branch_id'] = null;
        }

        $customer->update($data);

        $this->logAudit('customer_updated', $customer, [
            'name' => $customer->name,
            'before' => $old,
            'after' => $customer->only(['name', 'email', 'phone', 'notes', 'status', 'branch_id']),
        ]);

        return redirect()
            ->route('customers.index')
            ->with('success', 'Customer updated successfully.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $this->authorize('deleteCustomer', $customer);

        $customer->update(['status' => 'archived']);
        $customer->delete();

        $this->logAudit('customer_deleted', $customer, ['name' => $customer->name]);

        return redirect()
            ->route('customers.index')
            ->with('success', 'Customer archived successfully.');
    }

    public function restore(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorize('restoreCustomer', $customer);

        $customer->restore();
        $customer->update(['status' => 'active']);

        $this->logAudit('customer_restored', $customer, ['name' => $customer->name]);

        $returnTo = $request->query('return_to');
        if ($returnTo && str_starts_with($returnTo, '/')) {
            return redirect($returnTo)->with('success', 'Customer restored successfully.');
        }

        return redirect()
            ->route('customers.index', ['tab' => 'archived'])
            ->with('success', 'Customer restored successfully.');
    }

    public function forceDestroy(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorize('deleteCustomer', $customer);

        $this->logAudit('customer_force_deleted', $customer, ['name' => $customer->name]);

        $customer->forceDelete();

        $tab = $request->query('tab');
        $returnTo = $request->query('return_to');
        if ($returnTo && str_starts_with($returnTo, '/')) {
            return redirect($returnTo)->with('success', 'Customer deleted permanently.');
        }

        return redirect()
            ->route('customers.index', $tab ? ['tab' => $tab] : [])
            ->with('success', 'Customer deleted permanently.');
    }
}
