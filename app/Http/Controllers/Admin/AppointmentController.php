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
        $tab = $request->query('tab', 'active');
        $isArchived = $tab === 'archived';

        $activeCount = Appointment::query()
            ->where('tenant_id', $tenantId)
            ->count();

        $archivedCount = Appointment::onlyTrashed()
            ->where('tenant_id', $tenantId)
            ->count();

        $query = Appointment::query()
            ->where('tenant_id', $tenantId)
            ->with(['customer', 'staff', 'service', 'branch', 'payment']);

        if ($isArchived) {
            $query->onlyTrashed();
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->whereHas('customer', function ($cq) use ($search) {
                    $cq->where('name', 'like', '%' . $search . '%')
                       ->orWhere('email', 'like', '%' . $search . '%')
                       ->orWhere('phone', 'like', '%' . $search . '%');
                })->orWhereHas('service', function ($sq) use ($search) {
                    $sq->where('name', 'like', '%' . $search . '%');
                });
            });
        }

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

        $appointments = $query->latest($isArchived ? 'deleted_at' : 'created_at')
            ->paginate(20)
            ->withQueryString();

        $branches = Branch::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->get();

        $staffMembers = User::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->get();

        return view('appointments.index', compact('appointments', 'isArchived', 'activeCount', 'archivedCount', 'tab', 'branches', 'staffMembers'));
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
            ->where(function ($q) use ($appointment) {
                $q->where('is_active', true)
                  ->orWhere('id', $appointment->branch_id);
            })
            ->get();

        $customers = Customer::withTrashed()
            ->where('tenant_id', $tenantId)
            ->where(function ($q) use ($appointment) {
                $q->where('status', 'active')
                  ->orWhere('id', $appointment->customer_id);
            })
            ->get();

        $staff = User::query()
            ->where('tenant_id', $tenantId)
            ->where(function ($q) use ($appointment) {
                $q->where('is_active', true)
                  ->orWhere('id', $appointment->staff_id);
            })
            ->get();

        $services = Service::withTrashed()
            ->where('tenant_id', $tenantId)
            ->where(function ($q) use ($appointment) {
                $q->where('status', 'active')
                  ->orWhere('id', $appointment->service_id);
            })
            ->get();

        return view('appointments.edit', compact('appointment', 'branches', 'customers', 'staff', 'services'));
    }

    public function update(AppointmentUpdateRequest $request, Appointment $appointment): RedirectResponse
    {
        $this->authorize('updateAppointment', $appointment);

        $old = $appointment->only(['status', 'date', 'start_time', 'end_time', 'price_cents', 'notes', 'branch_id', 'customer_id', 'staff_id', 'service_id']);

        $appointment->update($request->validated());

        $this->logAudit('appointment_updated', $appointment, [
            'status' => $appointment->status,
            'before' => $old,
            'after' => $appointment->only(['status', 'date', 'start_time', 'end_time', 'price_cents', 'notes', 'branch_id', 'customer_id', 'staff_id', 'service_id']),
        ]);

        $statusVal = is_object($appointment->status) ? $appointment->status->value : (string) $appointment->status;
        $appointment->load('payment');
        $isPaid = $appointment->payment && ($appointment->payment->status === \App\Enums\PaymentStatus::Paid || (string) $appointment->payment->status === 'paid');

        if ($statusVal === 'completed' && $isPaid) {
            $this->performArchive($appointment);

            return redirect()
                ->route('appointments.index', ['tab' => 'archived'])
                ->with('success', 'Appointment marked as Done & Paid — automatically archived from active schedule.');
        }

        return redirect()
            ->route('appointments.index')
            ->with('success', 'Appointment updated successfully.');
    }

    public function updateStatus(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->authorize('updateAppointment', $appointment);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:pending,confirmed,rescheduled,checked_in,completed,cancelled,no_show'],
            'record_payment' => ['nullable', 'boolean'],
            'payment_method' => ['nullable', 'string', 'in:cash,card,other'],
        ]);

        $oldStatus = is_object($appointment->status) ? $appointment->status->value : $appointment->status;
        $newStatus = $validated['status'];

        $appointment->update([
            'status' => $newStatus,
        ]);

        $this->logAudit('appointment_status_updated', $appointment, [
            'from' => $oldStatus,
            'to' => $newStatus,
        ]);

        // If requested to mark as paid or record payment
        if (! empty($validated['record_payment']) && ! $appointment->payment) {
            $amountCents = $appointment->price_cents ?? ($appointment->service?->price_cents ?? 0);
            if ($amountCents > 0) {
                $payment = \App\Models\Payment::create([
                    'tenant_id' => auth()->user()->tenant_id,
                    'appointment_id' => $appointment->id,
                    'amount_cents' => $amountCents,
                    'method' => $validated['payment_method'] ?? 'cash',
                    'status' => 'paid',
                    'paid_at' => now(),
                    'recorded_by' => auth()->id(),
                ]);

                $this->logAudit('payment_created', $payment, [
                    'amount_cents' => $amountCents,
                    'status' => 'paid',
                    'auto_recorded' => true,
                ]);

                $appointment->load('payment');
            }
        }

        $isPaid = $appointment->payment && ($appointment->payment->status === \App\Enums\PaymentStatus::Paid || (string) $appointment->payment->status === 'paid');

        // If both conditions are met: Done/Completed AND Paid, auto-archive to keep overview & active list clear
        if ($newStatus === 'completed' && $isPaid) {
            $this->performArchive($appointment);

            return back()->with('success', 'Appointment marked as Done & Paid — automatically archived from active schedule.');
        }

        $statusLabel = match ($newStatus) {
            'confirmed' => 'Confirmed',
            'rescheduled' => 'Rescheduled',
            'checked_in' => 'Checked In',
            'completed' => 'Done',
            'cancelled' => 'Cancelled',
            'no_show' => 'No-Show',
            default => 'Pending',
        };

        return back()->with('success', "Appointment status updated to {$statusLabel}.");
    }

    public function destroy(Appointment $appointment): RedirectResponse
    {
        return $this->performArchive($appointment);
    }

    public function archive(Appointment $appointment): RedirectResponse
    {
        return $this->performArchive($appointment);
    }

    public function forceDestroy(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->authorize('deleteAppointment', $appointment);

        $this->logAudit('appointment_force_deleted', $appointment, [
            'action' => 'force_delete',
        ]);

        $appointment->forceDelete();

        $tab = $request->query('tab');
        $returnTo = $request->query('return_to');
        if ($returnTo && str_starts_with($returnTo, '/')) {
            return redirect($returnTo)->with('success', 'Appointment deleted permanently.');
        }

        return redirect()
            ->route('appointments.index', $tab ? ['tab' => $tab] : [])
            ->with('success', 'Appointment deleted permanently.');
    }

    protected function performArchive(Appointment $appointment): RedirectResponse
    {
        $this->authorize('deleteAppointment', $appointment);

        $statusVal = is_object($appointment->status) ? $appointment->status->value : $appointment->status;
        $dateStr = is_object($appointment->date) ? $appointment->date->format('Y-m-d') : (string) $appointment->date;

        $this->logAudit('appointment_archived', $appointment, [
            'action' => 'archive',
            'status' => $statusVal,
            'date' => $dateStr,
        ]);

        $appointment->delete();

        return redirect()
            ->route('appointments.index')
            ->with('success', 'Appointment archived successfully.');
    }

    public function restore(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->authorize('restoreAppointment', $appointment);

        $tenantId = auth()->user()->tenant_id;

        if ((int) $appointment->tenant_id !== (int) $tenantId) {
            abort(403, 'Unauthorized action.');
        }

        $returnTo = $request->query('return_to');
        $errorRedirect = ($returnTo && str_starts_with($returnTo, '/'))
            ? redirect($returnTo)
            : redirect()->route('appointments.index', ['tab' => 'archived']);

        $branch = Branch::where('tenant_id', $tenantId)->find($appointment->branch_id);
        if (! $branch || ! $branch->is_active) {
            return $errorRedirect
                ->with('error', 'Cannot restore appointment: The assigned branch no longer exists or is inactive.');
        }

        $customer = Customer::where('tenant_id', $tenantId)->find($appointment->customer_id);
        $customerStatus = $customer ? (is_object($customer->status) ? $customer->status->value : (string) $customer->status) : null;
        if (! $customer || $customerStatus !== 'active') {
            return $errorRedirect
                ->with('error', 'Cannot restore appointment: The customer no longer exists or is inactive.');
        }

        $staff = User::where('tenant_id', $tenantId)->find($appointment->staff_id);
        if (! $staff || ! $staff->is_active) {
            return $errorRedirect
                ->with('error', 'Cannot restore appointment: The assigned staff member is no longer active.');
        }

        $service = Service::where('tenant_id', $tenantId)->find($appointment->service_id);
        $serviceStatus = $service ? (is_object($service->status) ? $service->status->value : (string) $service->status) : null;
        if (! $service || $serviceStatus !== 'active') {
            return $errorRedirect
                ->with('error', 'Cannot restore appointment: The assigned service no longer exists or is inactive.');
        }

        $statusVal = is_object($appointment->status) ? $appointment->status->value : (string) $appointment->status;
        $dateStr = is_object($appointment->date) ? $appointment->date->format('Y-m-d') : substr((string) $appointment->date, 0, 10);
        $startTime = is_object($appointment->start_time) ? $appointment->start_time->format('H:i') : substr((string) $appointment->start_time, 0, 5);
        $endTime = is_object($appointment->end_time) ? $appointment->end_time->format('H:i') : substr((string) $appointment->end_time, 0, 5);

        if (in_array($statusVal, ['pending', 'confirmed', 'rescheduled', 'checked_in'], true)) {
            $conflict = Appointment::query()
                ->where('tenant_id', $tenantId)
                ->where('staff_id', $appointment->staff_id)
                ->whereDate('date', $dateStr)
                ->where('id', '!=', $appointment->id)
                ->whereIn('status', ['pending', 'confirmed', 'rescheduled', 'checked_in'])
                ->where(function ($q) use ($startTime, $endTime) {
                    $q->where('start_time', '<', $endTime)
                      ->where('end_time', '>', $startTime);
                })
                ->exists();

            if ($conflict) {
                return $errorRedirect
                    ->with('error', "Cannot restore appointment: A scheduling conflict exists with another active appointment for {$staff->name} at this time.");
            }
        }

        $appointment->restore();

        $this->logAudit('appointment_restored', $appointment, [
            'action' => 'restore',
            'status' => $statusVal,
            'date' => $dateStr,
        ]);

        if ($returnTo && str_starts_with($returnTo, '/')) {
            return redirect($returnTo)->with('success', 'Appointment restored successfully.');
        }

        return redirect()
            ->route('appointments.index')
            ->with('success', 'Appointment restored successfully.');
    }
}
