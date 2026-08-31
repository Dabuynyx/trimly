<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AppointmentStoreRequest;
use App\Http\Requests\AppointmentUpdateRequest;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use App\Models\User;
use App\Traits\Auditable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    use Auditable;

    public function index(Request $request): View
    {
        $tenantId = auth()->user()->tenant_id;

        $query = Appointment::query()
            ->where('tenant_id', $tenantId)
            ->with(['customer', 'staff', 'service', 'branch']);

        if ($request->filled('date')) {
            $query->where('date', $request->date);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->filled('staff_id')) {
            $query->where('staff_id', $request->staff_id);
        }

        $appointments = $query->latest()->paginate(20);

        return view('appointments.index', compact('appointments'));
    }

    public function create(): View
    {
        $this->authorize('createAppointment', Appointment::class);

        $tenantId = auth()->user()->tenant_id;

        $branches = Branch::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->get();

        $customers = Customer::query()
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->get();

        $staff = User::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->get();

        $services = Service::query()
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->get();

        return view('appointments.create', compact('branches', 'customers', 'staff', 'services'));
    }

    public function store(AppointmentStoreRequest $request): RedirectResponse
    {
        $this->authorize('createAppointment', Appointment::class);

        $appointment = Appointment::create([
            'tenant_id' => auth()->user()->tenant_id,
            'branch_id' => $request->branch_id,
            'customer_id' => $request->customer_id,
            'staff_id' => $request->staff_id,
            'service_id' => $request->service_id,
            'date' => $request->date,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'status' => $request->status,
            'price_cents' => $request->price_cents,
            'notes' => $request->notes,
            'created_by' => auth()->id(),
        ]);

        $this->logAudit('appointment_created', $appointment, [
            'date' => $appointment->date,
            'status' => $appointment->status,
        ]);

        return redirect()
            ->route('appointments.index')
            ->with('success', 'Appointment created successfully.');
    }

    public function edit(Appointment $appointment): View
    {
        $this->authorize('updateAppointment', $appointment);

        $tenantId = auth()->user()->tenant_id;

        $branches = Branch::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->get();

        $customers = Customer::query()
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->get();

        $staff = User::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->get();

        $services = Service::query()
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->get();

        return view('appointments.edit', compact('appointment', 'branches', 'customers', 'staff', 'services'));
    }

    public function update(AppointmentUpdateRequest $request, Appointment $appointment): RedirectResponse
    {
        $this->authorize('updateAppointment', $appointment);

        $appointment->update($request->validated());

        $this->logAudit('appointment_updated', $appointment, ['status' => $appointment->status]);

        return redirect()
            ->route('appointments.index')
            ->with('success', 'Appointment updated successfully.');
    }

    public function destroy(Appointment $appointment): RedirectResponse
    {
        $this->authorize('deleteAppointment', $appointment);

        $this->logAudit('appointment_deleted', $appointment, ['status' => $appointment->status]);

        $appointment->delete();

        return redirect()
            ->route('appointments.index')
            ->with('success', 'Appointment cancelled successfully.');
    }
}
