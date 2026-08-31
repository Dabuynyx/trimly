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
        $tenantId = auth()->user()->tenant_id;

        $query = Customer::query()
            ->where('tenant_id', $tenantId)
            ->with('branch');

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('email', 'like', '%' . $request->search . '%')
                  ->orWhere('phone', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        $customers = $query->latest()->paginate(20);

        return view('customers.index', compact('customers'));
    }

    public function create(): View
    {
        $this->authorize('createCustomer', Customer::class);

        $branches = \App\Models\Branch::query()
            ->where('tenant_id', auth()->user()->tenant_id)
            ->where('is_active', true)
            ->get();

        return view('customers.create', compact('branches'));
    }

    public function store(CustomerStoreRequest $request): RedirectResponse
    {
        $this->authorize('createCustomer', Customer::class);

        $customer = Customer::create([
            'tenant_id' => auth()->user()->tenant_id,
            'branch_id' => $request->branch_id,
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'notes' => $request->notes,
            'status' => $request->status,
        ]);

        $this->logAudit('customer_created', $customer, ['name' => $customer->name]);

        return redirect()
            ->route('customers.index')
            ->with('success', 'Customer added successfully.');
    }

    public function edit(Customer $customer): View
    {
        $this->authorize('updateCustomer', $customer);

        $branches = \App\Models\Branch::query()
            ->where('tenant_id', auth()->user()->tenant_id)
            ->where('is_active', true)
            ->get();

        return view('customers.edit', compact('customer', 'branches'));
    }

    public function update(CustomerUpdateRequest $request, Customer $customer): RedirectResponse
    {
        $this->authorize('updateCustomer', $customer);

        $customer->update($request->validated());

        $this->logAudit('customer_updated', $customer, ['name' => $customer->name]);

        return redirect()
            ->route('customers.index')
            ->with('success', 'Customer updated successfully.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $this->authorize('deleteCustomer', $customer);

        $this->logAudit('customer_deleted', $customer, ['name' => $customer->name]);

        $customer->delete();

        return redirect()
            ->route('customers.index')
            ->with('success', 'Customer archived successfully.');
    }
}
