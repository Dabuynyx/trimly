<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentStoreRequest;
use App\Models\Payment;
use App\Traits\Auditable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    use Auditable;

    public function index(Request $request): View
    {
        $tenantId = auth()->user()->tenant_id;

        $query = Payment::query()
            ->where('tenant_id', $tenantId)
            ->with(['appointment.customer', 'appointment.service', 'recorder']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('method')) {
            $query->where('method', $request->method);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('paid_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('paid_at', '<=', $request->date_to);
        }

        $payments = $query->latest()->paginate(20);

        return view('payments.index', compact('payments'));
    }

    public function create(): View
    {
        $this->authorize('createPayment', Payment::class);

        $tenantId = auth()->user()->tenant_id;

        $appointments = \App\Models\Appointment::query()
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['pending', 'confirmed', 'completed'])
            ->with(['customer', 'service'])
            ->get();

        return view('payments.create', compact('appointments'));
    }

    public function store(PaymentStoreRequest $request): RedirectResponse
    {
        $this->authorize('createPayment', Payment::class);

        $payment = Payment::create([
            'tenant_id' => auth()->user()->tenant_id,
            'appointment_id' => $request->appointment_id,
            'amount_cents' => $request->amount_cents,
            'method' => $request->method,
            'status' => $request->status,
            'paid_at' => $request->paid_at ?? now(),
            'recorded_by' => auth()->id(),
        ]);

        $this->logAudit('payment_created', $payment, ['amount_cents' => $payment->amount_cents, 'status' => $payment->status]);

        if ($payment->appointment && $payment->status === 'paid') {
            $appointment = $payment->appointment;
            $statusVal = is_object($appointment->status) ? $appointment->status->value : (string) $appointment->status;
            if ($statusVal === 'completed' && ! $appointment->trashed()) {
                $appointment->delete();
                $this->logAudit('appointment_archived', $appointment, [
                    'action' => 'archive',
                    'trigger' => 'payment_paid_completed',
                ]);
            }
        }

        return redirect()
            ->route('payments.index')
            ->with('success', 'Payment recorded successfully.');
    }
}
