<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\BusinessHour;
use App\Models\Customer;
use App\Models\StaffAvailability;
use App\Models\Tenant;
use App\Models\User;
use App\Services\BookingAvailabilityService;
use App\Services\NotificationService;
use App\Services\ReservedSlugService;
use App\Traits\Auditable;
use Carbon\Carbon;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class CustomerPortalController extends Controller
{
    use Auditable;

    public function resolveTenant(string $slug): Tenant
    {
        if (ReservedSlugService::isReserved($slug)) {
            abort(404);
        }

        $tenant = Tenant::query()
            ->where(function ($q) use ($slug) {
                $q->where('slug', $slug)
                  ->orWhere('domain', $slug);
            })
            ->where('status', 'active')
            ->where('is_active', true)
            ->firstOrFail();

        $tenant->load('websiteSettings');

        return $tenant;
    }

    public function showLogin(Request $request, string $slug): View|RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);

        if (Auth::check()) {
            $user = Auth::user();
            if ($user->role === 'customer' && (int) $user->tenant_id === (int) $tenant->id) {
                return redirect()->route('customer.dashboard', $tenant->slug);
            }
        }

        return view('portal.login', compact('tenant'));
    }

    public function login(Request $request, string $slug): RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()
            ->where('tenant_id', $tenant->id)
            ->where('email', $credentials['email'])
            ->where('role', 'customer')
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            $this->logAudit('customer_login_failed', null, [
                'tenant_id' => $tenant->id,
                'email' => $credentials['email'],
                'reason' => 'Invalid customer credentials',
            ], 'authentication');

            return back()
                ->withErrors(['email' => 'The provided credentials do not match our records for this barbershop.'])
                ->onlyInput('email');
        }

        if (! $user->is_active) {
            return back()
                ->withErrors(['email' => 'Your customer account is currently deactivated. Please contact the shop.'])
                ->onlyInput('email');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        $this->logAudit('customer_logged_in', null, [
            'tenant_id' => $tenant->id,
            'customer_user_id' => $user->id,
        ], 'authentication');

        return redirect()->intended(route('customer.dashboard', $tenant->slug));
    }

    public function showRegister(Request $request, string $slug): View|RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);

        if (Auth::check()) {
            $user = Auth::user();
            if ($user->role === 'customer' && (int) $user->tenant_id === (int) $tenant->id) {
                return redirect()->route('customer.dashboard', $tenant->slug);
            }
        }

        return view('portal.register', compact('tenant'));
    }

    public function register(Request $request, string $slug): RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        // Ensure email is unique per tenant for customers
        $existingUser = User::query()
            ->where('tenant_id', $tenant->id)
            ->where('email', $validated['email'])
            ->first();

        if ($existingUser) {
            return back()
                ->withErrors(['email' => 'An account with this email already exists for this barbershop. Please sign in instead.'])
                ->withInput();
        }

        $user = DB::transaction(function () use ($tenant, $validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'tenant_id' => $tenant->id,
                'role' => 'customer',
                'is_active' => true,
            ]);

            // Link to existing customer record if phone or email matches, or create new
            $customer = Customer::query()
                ->where('tenant_id', $tenant->id)
                ->where(function ($q) use ($validated) {
                    $q->where('phone', $validated['phone'])
                      ->orWhere('email', $validated['email']);
                })
                ->first();

            if ($customer) {
                $customer->update([
                    'user_id' => $user->id,
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'],
                ]);
            } else {
                Customer::create([
                    'tenant_id' => $tenant->id,
                    'user_id' => $user->id,
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'],
                    'status' => 'active',
                ]);
            }

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        $this->logAudit('customer_registered', $user, [
            'tenant_id' => $tenant->id,
            'name' => $user->name,
            'email' => $user->email,
        ], 'client_management');

        return redirect()->route('customer.dashboard', $tenant->slug)
            ->with('success', 'Welcome! Your customer account has been created.');
    }

    public function logout(Request $request, string $slug): RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);

        if (Auth::check()) {
            $this->logAudit('customer_logged_out', null, ['tenant_id' => $tenant->id], 'authentication');
            Auth::logout();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('customer.login', $tenant->slug)
            ->with('success', 'You have been signed out.');
    }

    public function dashboard(Request $request, string $slug): View
    {
        $tenant = $this->resolveTenant($slug);
        $user = $request->user();

        $customer = $user->customer;
        if (! $customer) {
            $customer = Customer::firstOrCreate(
                ['tenant_id' => $tenant->id, 'email' => $user->email],
                ['user_id' => $user->id, 'name' => $user->name, 'status' => 'active']
            );
        }

        $today = Carbon::today()->toDateString();
        $currentTime = Carbon::now()->format('H:i');

        $upcomingAppointments = Appointment::query()
            ->where('tenant_id', $tenant->id)
            ->where('customer_id', $customer->id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->where(function ($q) use ($today, $currentTime) {
                $q->where('date', '>', $today)
                  ->orWhere(function ($q2) use ($today, $currentTime) {
                      $q2->where('date', '=', $today)
                         ->where('end_time', '>=', $currentTime);
                  });
            })
            ->with(['service', 'branch', 'staff'])
            ->orderBy('date')
            ->orderBy('start_time')
            ->get();

        $pastAppointments = Appointment::query()
            ->where('tenant_id', $tenant->id)
            ->where('customer_id', $customer->id)
            ->where(function ($q) use ($today, $currentTime) {
                $q->where('date', '<', $today)
                  ->orWhere(function ($q2) use ($today, $currentTime) {
                      $q2->where('date', '=', $today)
                         ->where('end_time', '<', $currentTime);
                  })
                  ->orWhereIn('status', ['completed', 'cancelled', 'no_show']);
            })
            ->with(['service', 'branch', 'staff'])
            ->orderByDesc('date')
            ->orderByDesc('start_time')
            ->paginate(10);

        return view('portal.dashboard', compact('tenant', 'user', 'customer', 'upcomingAppointments', 'pastAppointments'));
    }

    public function showAppointment(Request $request, string $slug, string $reference): View
    {
        $tenant = $this->resolveTenant($slug);
        $user = $request->user();
        $customer = $user->customer;

        $appointment = Appointment::query()
            ->where('tenant_id', $tenant->id)
            ->where('customer_id', $customer?->id)
            ->where('booking_reference', $reference)
            ->with(['service', 'branch', 'staff'])
            ->firstOrFail();

        return view('portal.appointment-show', compact('tenant', 'appointment'));
    }

    public function cancelAppointment(Request $request, string $slug, string $reference): RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);
        $user = $request->user();
        $customer = $user->customer;

        $appointment = Appointment::query()
            ->where('tenant_id', $tenant->id)
            ->where('customer_id', $customer?->id)
            ->where('booking_reference', $reference)
            ->firstOrFail();

        if (! $appointment->isCancellable()) {
            return back()->with('error', 'This appointment cannot be cancelled because it is in the past or has already concluded.');
        }

        $appointment->update([
            'status' => 'cancelled',
            'notes' => trim(($appointment->notes ? $appointment->notes . "\n" : '') . 'Cancelled by customer on ' . now()->toDateTimeString()),
        ]);

        $this->logAudit('customer_cancelled_appointment', $appointment, [
            'tenant_id' => $tenant->id,
            'booking_reference' => $appointment->booking_reference,
        ], 'appointment_management');

        try {
            if (class_exists(NotificationService::class) && method_exists(NotificationService::class, 'notifyTenant')) {
                NotificationService::notifyTenant(
                    $tenant->id,
                    'Appointment Cancelled',
                    "Appointment {$appointment->booking_reference} for {$user->name} has been cancelled.",
                    'appointment',
                    route('appointments.index')
                );
            }
        } catch (\Throwable $e) {
            // Notification failure does not block action
        }

        return redirect()->route('customer.appointments.show', [$tenant->slug, $appointment->booking_reference])
            ->with('success', 'Your appointment has been cancelled successfully.');
    }

    public function showReschedule(Request $request, string $slug, string $reference, BookingAvailabilityService $availabilityService): View
    {
        $tenant = $this->resolveTenant($slug);
        $user = $request->user();
        $customer = $user->customer;

        $appointment = Appointment::query()
            ->where('tenant_id', $tenant->id)
            ->where('customer_id', $customer?->id)
            ->where('booking_reference', $reference)
            ->with(['service', 'branch', 'staff'])
            ->firstOrFail();

        if (! $appointment->isReschedulable()) {
            return redirect()->route('customer.appointments.show', [$tenant->slug, $reference])
                ->with('error', 'This appointment cannot be rescheduled.');
        }

        $dates = $availabilityService->getAvailableDates(14);
        $selectedDate = $request->get('date', $dates[0]['value'] ?? Carbon::today()->toDateString());
        $availableSlots = $availabilityService->getAvailableSlots(
            $tenant,
            $appointment->branch,
            $appointment->service,
            $appointment->staff_id,
            $selectedDate
        );

        return view('portal.reschedule', compact('tenant', 'appointment', 'dates', 'selectedDate', 'availableSlots'));
    }

    public function reschedule(Request $request, string $slug, string $reference, BookingAvailabilityService $availabilityService): RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);
        $user = $request->user();
        $customer = $user->customer;

        $appointment = Appointment::query()
            ->where('tenant_id', $tenant->id)
            ->where('customer_id', $customer?->id)
            ->where('booking_reference', $reference)
            ->with(['service', 'branch', 'staff'])
            ->firstOrFail();

        if (! $appointment->isReschedulable()) {
            return redirect()->route('customer.appointments.show', [$tenant->slug, $reference])
                ->with('error', 'This appointment cannot be rescheduled.');
        }

        $validated = $request->validate([
            'date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
        ]);

        $newDate = $validated['date'];
        $newStart = $validated['start_time'];
        $duration = (int) $appointment->service->duration_minutes;
        $newEnd = Carbon::createFromFormat('H:i', $newStart)->addMinutes($duration)->format('H:i');

        // Prevent rescheduling into the past
        if ($newDate === Carbon::today()->toDateString() && $newStart <= Carbon::now()->format('H:i')) {
            return back()->with('error', 'Selected time has already passed. Please select a future time.');
        }

        $targetDate = Carbon::parse($newDate);
        $dayOfWeekString = strtolower($targetDate->format('l'));
        $dayOfWeekInt = $targetDate->dayOfWeek;

        // Verify Branch Business Hours
        $businessHour = BusinessHour::query()
            ->where('tenant_id', $tenant->id)
            ->where(function ($q) use ($appointment) {
                $q->where('branch_id', $appointment->branch_id)
                  ->orWhereNull('branch_id');
            })
            ->where(function ($q) use ($dayOfWeekString, $dayOfWeekInt) {
                $q->where('day_of_week', $dayOfWeekString)
                  ->orWhere('day_of_week', (string) $dayOfWeekInt);
            })
            ->orderByRaw('branch_id IS NULL ASC')
            ->first();

        if (! $businessHour || $businessHour->is_closed) {
            return back()->with('error', 'The branch is closed on the selected day.');
        }

        $branchOpen = substr(is_object($businessHour->open_time) ? $businessHour->open_time->format('H:i') : (string) $businessHour->open_time, 0, 5);
        $branchClose = substr(is_object($businessHour->close_time) ? $businessHour->close_time->format('H:i') : (string) $businessHour->close_time, 0, 5);

        if ($newStart < $branchOpen || $newEnd > $branchClose) {
            return back()->with('error', 'The selected time slot is outside the branch business hours.');
        }

        // Verify Staff Schedule
        $staffAvail = StaffAvailability::query()
            ->where('tenant_id', $tenant->id)
            ->where('user_id', $appointment->staff_id)
            ->where(function ($q) use ($dayOfWeekString, $dayOfWeekInt) {
                $q->where('day_of_week', $dayOfWeekString)
                  ->orWhere('day_of_week', (string) $dayOfWeekInt);
            })
            ->first();

        if ($staffAvail) {
            if (! $staffAvail->is_working) {
                return back()->with('error', 'The assigned staff member is not working on this day.');
            }
            $sStart = $staffAvail->start_time ? substr(is_object($staffAvail->start_time) ? $staffAvail->start_time->format('H:i') : (string) $staffAvail->start_time, 0, 5) : $branchOpen;
            $sEnd = $staffAvail->end_time ? substr(is_object($staffAvail->end_time) ? $staffAvail->end_time->format('H:i') : (string) $staffAvail->end_time, 0, 5) : $branchClose;
            if ($newStart < $sStart || $newEnd > $sEnd) {
                return back()->with('error', 'The selected time slot is outside the staff member\'s working hours.');
            }
        }

        try {
            $lockKey = "booking_lock:{$tenant->id}:{$appointment->staff_id}:{$newDate}";
            Cache::lock($lockKey, 10)->block(5, function () use ($tenant, $appointment, $newDate, $newStart, $newEnd) {
                DB::transaction(function () use ($tenant, $appointment, $newDate, $newStart, $newEnd) {
                    // Ensure the assigned staff is free
                    $conflict = Appointment::query()
                        ->where('tenant_id', $tenant->id)
                        ->where('staff_id', $appointment->staff_id)
                        ->where('date', $newDate)
                        ->where('id', '!=', $appointment->id)
                        ->whereIn('status', ['pending', 'confirmed'])
                        ->where(function ($q) use ($newStart, $newEnd) {
                            $q->where('start_time', '<', $newEnd)
                              ->where('end_time', '>', $newStart);
                        })
                        ->lockForUpdate()
                        ->exists();

                    if ($conflict) {
                        throw new \RuntimeException('The selected time slot is no longer available. Please select another slot.');
                    }

                    $oldDate = $appointment->date;
                    $oldTime = $appointment->start_time;

                    $appointment->update([
                        'date' => $newDate,
                        'start_time' => $newStart,
                        'end_time' => $newEnd,
                        'status' => 'pending',
                    ]);

                    $this->logAudit('customer_rescheduled_appointment', $appointment, [
                        'tenant_id' => $tenant->id,
                        'booking_reference' => $appointment->booking_reference,
                        'from' => ['date' => $oldDate, 'start_time' => $oldTime],
                        'to' => ['date' => $newDate, 'start_time' => $newStart],
                    ], 'appointment_management');
                });
            });
        } catch (LockTimeoutException $e) {
            return back()->with('error', 'This time slot is currently being processed. Please try again in a moment.');
        } catch (QueryException $e) {
            return back()->with('error', 'The selected time slot is no longer available. Please select another slot.');
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('customer.appointments.show', [$tenant->slug, $appointment->booking_reference])
            ->with('success', 'Your appointment has been rescheduled successfully.');
    }

    public function profile(Request $request, string $slug): View
    {
        $tenant = $this->resolveTenant($slug);
        $user = $request->user();
        $customer = $user->customer;

        return view('portal.profile', compact('tenant', 'user', 'customer'));
    }

    public function updateProfile(Request $request, string $slug): RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);
        $user = $request->user();
        $customer = $user->customer;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'current_password' => ['nullable', 'required_with:new_password', 'current_password'],
            'new_password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $user->name = $validated['name'];
        if (! empty($validated['new_password'])) {
            $user->password = Hash::make($validated['new_password']);
        }
        $user->save();

        if ($customer) {
            $customer->update([
                'name' => $validated['name'],
                'phone' => $validated['phone'],
            ]);
        }

        $this->logAudit('customer_profile_updated', $user, [
            'tenant_id' => $tenant->id,
        ], 'client_management');

        return back()->with('success', 'Profile updated successfully.');
    }
}
