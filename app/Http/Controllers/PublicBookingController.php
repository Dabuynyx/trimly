<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\BusinessHour;
use App\Models\Customer;
use App\Models\Service;
use App\Models\StaffAvailability;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Str;

class PublicBookingController extends Controller
{
    public function resolveTenant(string $slug): Tenant
    {
        $tenant = Tenant::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        if (! $tenant->hasFeature('online_booking')) {
            abort(404);
        }

        return $tenant;
    }

    public function index(Request $request, string $slug): View
    {
        $tenant = $this->resolveTenant($slug);

        $services = Service::query()
            ->where('tenant_id', $tenant->id)
            ->where('status', 'active')
            ->with('branch')
            ->get();

        return view('booking.index', compact('tenant', 'services'));
    }

    public function storeService(Request $request, string $slug): RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);

        $validated = $request->validate([
            'service_id' => ['required', 'exists:services,id'],
        ]);

        $service = Service::where('tenant_id', $tenant->id)
            ->where('id', $validated['service_id'])
            ->firstOrFail();

        $request->session()->put('booking.service_id', $service->id);

        return redirect()->route('booking.select-staff', $slug);
    }

    public function selectStaff(Request $request, string $slug): View
    {
        $tenant = $this->resolveTenant($slug);

        $serviceId = $request->session()->get('booking.service_id');
        if (! $serviceId) {
            return redirect()->route('booking.index', $slug);
        }

        $service = Service::where('tenant_id', $tenant->id)
            ->where('id', $serviceId)
            ->firstOrFail();

        $branchId = $request->session()->get('booking.branch_id');

        $branches = Branch::query()
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->get();

        if ($branchId) {
            $branches = $branches->filter(fn ($b) => (string) $b->id === (string) $branchId)->values();
        }

        $staff = User::query()
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->where('role', '!=', 'manager')
            ->get();

        return view('booking.staff', compact('tenant', 'service', 'branches', 'branchId', 'staff'));
    }

    public function storeStaff(Request $request, string $slug): RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);

        $validated = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'staff_id' => ['nullable', 'exists:users,id'],
        ]);

        $request->session()->put('booking.branch_id', $validated['branch_id']);
        $request->session()->put('booking.staff_id', $validated['staff_id']);

        return redirect()->route('booking.datetime', $slug);
    }

    public function selectDateTime(Request $request, string $slug): View
    {
        $tenant = $this->resolveTenant($slug);

        $serviceId = $request->session()->get('booking.service_id');
        $branchId = $request->session()->get('booking.branch_id');
        $staffId = $request->session()->get('booking.staff_id');

        if (! $serviceId || ! $branchId) {
            return redirect()->route('booking.index', $slug);
        }

        $service = Service::where('tenant_id', $tenant->id)->where('id', $serviceId)->firstOrFail();
        $branch = Branch::where('tenant_id', $tenant->id)->where('id', $branchId)->firstOrFail();

        $date = $request->get('date', Carbon::today()->addDay()->toDateString());

        $dayOfWeek = strtolower(Carbon::parse($date)->format('l'));

        $businessHour = BusinessHour::query()
            ->where('tenant_id', $tenant->id)
            ->where('branch_id', $branchId)
            ->where('day_of_week', $dayOfWeek)
            ->first();

        $staffList = $staffId ? User::whereIn('id', [$staffId])->get() : User::where('tenant_id', $tenant->id)->where('is_active', true)->where('role', '!=', 'manager')->get();

        $availableSlots = [];
        if ($businessHour && ! $businessHour->is_closed && $businessHour->open_time && $businessHour->close_time) {
            $open = Carbon::createFromFormat('H:i', $businessHour->open_time->format('H:i'));
            $close = Carbon::createFromFormat('H:i', $businessHour->close_time->format('H:i'));
            $duration = (int) $service->duration_minutes;

            $current = $open->copy();
            while ($current->copy()->addMinutes($duration) <= $close) {
                $slotStart = $current->format('H:i');
                $slotEnd = $current->copy()->addMinutes($duration)->format('H:i');
                $availableSlots[] = ['start' => $slotStart, 'end' => $slotEnd];
                $current->addMinutes(30);
            }
        }

        $bookedSlots = Appointment::query()
            ->where('tenant_id', $tenant->id)
            ->where('branch_id', $branchId)
            ->where('date', $date)
            ->whereIn('status', ['pending', 'confirmed'])
            ->get(['start_time', 'end_time', 'staff_id']);

        $availableSlots = collect($availableSlots)->filter(function ($slot) use ($bookedSlots, $staffList) {
            foreach ($staffList as $staff) {
                $conflict = $bookedSlots->first(function ($booking) use ($staff, $slot) {
                    return (int) $booking->staff_id === (int) $staff->id
                        && $booking->start_time < $slot['end']
                        && $booking->end_time > $slot['start'];
                });

                if (! $conflict) {
                    return true;
                }
            }

            return false;
        })->values()->all();

        $dates = [];
        for ($i = 1; $i <= 14; $i++) {
            $d = Carbon::today()->addDays($i);
            $dates[] = ['value' => $d->toDateString(), 'label' => $d->format('D, M j')];
        }

        return view('booking.datetime', compact('tenant', 'service', 'branch', 'date', 'dates', 'availableSlots'));
    }

    public function storeDateTime(Request $request, string $slug): RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);

        $validated = $request->validate([
            'date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        $request->session()->put('booking.date', $validated['date']);
        $request->session()->put('booking.start_time', $validated['start_time']);
        $request->session()->put('booking.end_time', $validated['end_time']);

        return redirect()->route('booking.details', $slug);
    }

    public function details(Request $request, string $slug): View
    {
        $tenant = $this->resolveTenant($slug);

        $serviceId = $request->session()->get('booking.service_id');
        $branchId = $request->session()->get('booking.branch_id');
        $staffId = $request->session()->get('booking.staff_id');
        $date = $request->session()->get('booking.date');
        $startTime = $request->session()->get('booking.start_time');
        $endTime = $request->session()->get('booking.end_time');

        if (! $serviceId || ! $branchId || ! $date || ! $startTime || ! $endTime) {
            return redirect()->route('booking.index', $slug);
        }

        $service = Service::where('tenant_id', $tenant->id)->where('id', $serviceId)->firstOrFail();
        $branch = Branch::where('tenant_id', $tenant->id)->where('id', $branchId)->firstOrFail();
        $staff = $staffId ? User::where('id', $staffId)->first() : null;

        return view('booking.details', compact('tenant', 'service', 'branch', 'staff', 'date', 'startTime', 'endTime'));
    }

    public function storeDetails(Request $request, string $slug): RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $serviceId = $request->session()->get('booking.service_id');
        $branchId = $request->session()->get('booking.branch_id');
        $staffId = $request->session()->get('booking.staff_id');
        $date = $request->session()->get('booking.date');
        $startTime = $request->session()->get('booking.start_time');
        $endTime = $request->session()->get('booking.end_time');

        if (! $serviceId || ! $branchId || ! $date || ! $startTime || ! $endTime) {
            return redirect()->route('booking.index', $slug);
        }

        $customer = Customer::updateOrCreate(
            [
                'tenant_id' => $tenant->id,
                'phone' => $validated['customer_phone'],
            ],
            [
                'branch_id' => $branchId,
                'name' => $validated['customer_name'],
                'email' => $validated['customer_email'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'status' => 'active',
            ]
        );

        $appointment = Appointment::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branchId,
            'customer_id' => $customer->id,
            'staff_id' => $staffId,
            'service_id' => $serviceId,
            'date' => $date,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'status' => 'pending',
            'notes' => $validated['notes'] ?? null,
            'created_by' => null,
        ]);

        $request->session()->forget('booking');

        return redirect()->route('booking.confirmation', [$slug, $appointment->id]);
    }

    public function confirmation(string $slug, Appointment $appointment): View
    {
        $tenant = $this->resolveTenant($slug);

        if ((int) $appointment->tenant_id !== (int) $tenant->id) {
            abort(404);
        }

        $appointment->load('customer', 'service', 'staff', 'branch');

        return view('booking.confirmation', compact('tenant', 'appointment'));
    }
}
