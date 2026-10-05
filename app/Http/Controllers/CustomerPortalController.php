<?php

namespace App\Http\Controllers;

use App\Mail\CustomerPasswordResetMail;
use App\Models\Appointment;
use App\Models\BusinessHour;
use App\Models\Customer;
use App\Models\StaffAvailability;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WaitlistEntry;
use App\Services\BookingAvailabilityService;
use App\Services\NotificationService;
use App\Services\ReservedSlugService;
use App\Traits\Auditable;
use Carbon\Carbon;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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

        $domainTenant = \App\Services\TenantDomainService::resolveTenantFromHost(request());
        if ($domainTenant && (int) $domainTenant->id !== (int) $tenant->id) {
            abort(404);
        }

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

        $intended = session()->pull('url.intended');
        if ($intended) {
            $intendedPath = parse_url($intended, PHP_URL_PATH) ?? '';
            if (str_starts_with($intendedPath, "/portal/{$tenant->slug}")) {
                return redirect()->to($intended);
            }
        }

        return redirect()->route('customer.dashboard', $tenant->slug);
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

        $validated['email'] = strtolower(trim($validated['email']));
        $validated['phone'] = trim($validated['phone']);

        // Check if user account with this email already exists
        $existingUser = User::query()
            ->where('email', $validated['email'])
            ->first();

        if ($existingUser) {
            return back()
                ->withErrors(['email' => 'This email is already registered.'])
                ->withInput();
        }

        // Check if phone number is already registered to a user account
        $existingCustomerUser = Customer::query()
            ->where('tenant_id', $tenant->id)
            ->where('phone', $validated['phone'])
            ->whereNotNull('user_id')
            ->first();

        if ($existingCustomerUser) {
            return back()
                ->withErrors(['phone' => 'This phone number is already registered.'])
                ->withInput();
        }

        try {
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
                        'status' => 'active',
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
        } catch (\Illuminate\Database\QueryException $e) {
            return back()
                ->withErrors(['email' => 'An account with this email already exists. Please sign in instead.'])
                ->withInput();
        }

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

        $waitlistEntries = WaitlistEntry::query()
            ->where('tenant_id', $tenant->id)
            ->where('customer_id', $customer->id)
            ->whereIn('status', ['pending', 'notified'])
            ->with(['service', 'branch', 'staff'])
            ->orderBy('preferred_date')
            ->get();

        return view('portal.dashboard', compact('tenant', 'user', 'customer', 'upcomingAppointments', 'pastAppointments', 'waitlistEntries'));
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

        if (! $appointment->isCancellable($cancellationReason)) {
            return back()->with('error', $cancellationReason ?: 'This appointment cannot be cancelled.');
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
                    \App\Services\TenantDomainService::workspaceUrl('/workspace/appointments', $request)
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

        if (! $appointment->isReschedulable($rescheduleReason)) {
            return redirect()->route('customer.appointments.show', [$tenant->slug, $reference])
                ->with('error', $rescheduleReason ?: 'This appointment cannot be rescheduled.');
        }

        $dates = $availabilityService->getAvailableDates(14, $tenant);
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

        if (! $appointment->isReschedulable($rescheduleReason)) {
            return redirect()->route('customer.appointments.show', [$tenant->slug, $reference])
                ->with('error', $rescheduleReason ?: 'This appointment cannot be rescheduled.');
        }

        $validated = $request->validate([
            'date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
        ]);

        $newDate = $validated['date'];
        $newStart = $validated['start_time'];
        $duration = (int) $appointment->service->duration_minutes;
        $newEnd = Carbon::createFromFormat('H:i', $newStart)->addMinutes($duration)->format('H:i');

        $tenantTz = $tenant->getSetting('timezone', 'Asia/Amman');
        if (! in_array($tenantTz, \DateTimeZone::listIdentifiers(), true)) {
            $tenantTz = 'Asia/Amman';
        }

        // Prevent rescheduling into the past
        if ($newDate === Carbon::today($tenantTz)->toDateString() && $newStart <= Carbon::now($tenantTz)->format('H:i')) {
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
            'email' => [
                'nullable',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
                Rule::unique('customers', 'email')
                    ->where(fn ($q) => $q->where('tenant_id', $tenant->id)->whereNull('deleted_at'))
                    ->ignore($customer?->id),
            ],
            'phone' => [
                'required',
                'string',
                'max:50',
                Rule::unique('customers', 'phone')
                    ->where(fn ($q) => $q->where('tenant_id', $tenant->id)->whereNull('deleted_at'))
                    ->ignore($customer?->id),
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'avatar_cropped' => ['nullable', 'string'],
            'remove_avatar' => ['nullable', 'boolean'],
            'current_password' => ['nullable', 'required_with:new_password', 'current_password'],
            'new_password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], [
            'email.unique' => 'This email is already registered.',
            'phone.unique' => 'This phone number is already registered.',
        ]);

        $user->name = $validated['name'];
        if (! empty($validated['email'])) {
            $user->email = strtolower(trim($validated['email']));
        }
        if (! empty($validated['new_password'])) {
            $user->password = Hash::make($validated['new_password']);
        }

        // Handle Customer Avatar Upload / Cropped / Removal
        if ($request->boolean('remove_avatar')) {
            if ($user->avatar_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($user->avatar_path)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($user->avatar_path);
            }
            $user->avatar_path = null;
        } elseif ($request->filled('avatar_cropped') && str_starts_with($request->input('avatar_cropped'), 'data:image/')) {
            $croppedData = $request->input('avatar_cropped');
            $parts = explode(',', $croppedData, 2);
            if (count($parts) === 2) {
                $rawImage = base64_decode($parts[1]);
                if ($rawImage !== false) {
                    $ext = 'jpg';
                    if (str_contains($parts[0], 'image/png')) {
                        $ext = 'png';
                    } elseif (str_contains($parts[0], 'image/webp')) {
                        $ext = 'webp';
                    }

                    $filename = 'avatars/customer_' . $user->id . '_' . time() . '_' . \Illuminate\Support\Str::random(8) . '.' . $ext;

                    if ($user->avatar_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($user->avatar_path)) {
                        \Illuminate\Support\Facades\Storage::disk('public')->delete($user->avatar_path);
                    }

                    \Illuminate\Support\Facades\Storage::disk('public')->put($filename, $rawImage);
                    $user->avatar_path = $filename;
                }
            }
        } elseif ($request->hasFile('avatar')) {
            if ($user->avatar_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($user->avatar_path)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($user->avatar_path);
            }
            $user->avatar_path = $request->file('avatar')->store('avatars', 'public');
        }

        $user->save();

        if ($customer) {
            $customerData = [
                'name' => $validated['name'],
                'phone' => trim($validated['phone']),
                'notes' => array_key_exists('notes', $validated) ? (filled($validated['notes']) ? trim($validated['notes']) : null) : $customer->notes,
            ];
            if (! empty($validated['email'])) {
                $customerData['email'] = strtolower(trim($validated['email']));
            }
            $customer->update($customerData);
        }

        $this->logAudit('customer_profile_updated', $user, [
            'tenant_id' => $tenant->id,
            'email' => $user->email,
        ], 'client_management');

        return back()->with('success', 'Profile updated successfully.');
    }

    /**
     * Cancel Waitlist Entry
     */
    public function cancelWaitlist(Request $request, string $slug, int $id): RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);
        $user = $request->user();
        $customer = $user->customer;

        $entry = WaitlistEntry::query()
            ->where('tenant_id', $tenant->id)
            ->where('customer_id', $customer?->id)
            ->where('id', $id)
            ->firstOrFail();

        $entry->update(['status' => 'cancelled']);

        $this->logAudit('customer_cancelled_waitlist', null, [
            'tenant_id' => $tenant->id,
            'waitlist_id' => $entry->id,
        ], 'appointment_management');

        return back()->with('success', 'Waitlist entry cancelled successfully.');
    }

    /**
     * GDPR Data Export (JSON format)
     */
    public function exportData(Request $request, string $slug): JsonResponse
    {
        $tenant = $this->resolveTenant($slug);
        $user = $request->user();
        $customer = $user->customer;

        $appointments = Appointment::query()
            ->where('tenant_id', $tenant->id)
            ->where('customer_id', $customer?->id)
            ->with(['service:id,name,duration_minutes,price_cents', 'branch:id,name', 'staff:id,name'])
            ->get();

        $waitlists = WaitlistEntry::query()
            ->where('tenant_id', $tenant->id)
            ->where('customer_id', $customer?->id)
            ->with(['service:id,name', 'branch:id,name'])
            ->get();

        $export = [
            'exported_at' => now()->toIso8601String(),
            'tenant' => [
                'name' => $tenant->name,
                'slug' => $tenant->slug,
            ],
            'account' => [
                'name' => $user->name,
                'email' => $user->email,
                'created_at' => $user->created_at?->toIso8601String(),
            ],
            'profile' => [
                'phone' => $customer?->phone,
                'notes' => $customer?->notes,
                'status' => is_object($customer?->status) ? $customer->status->value : (string) $customer?->status,
            ],
            'appointments' => $appointments->map(function ($apt) {
                return [
                    'booking_reference' => $apt->booking_reference,
                    'date' => $apt->date,
                    'start_time' => is_object($apt->start_time) ? $apt->start_time->format('H:i') : substr($apt->start_time, 0, 5),
                    'end_time' => is_object($apt->end_time) ? $apt->end_time->format('H:i') : substr($apt->end_time, 0, 5),
                    'status' => is_object($apt->status) ? $apt->status->value : (string) $apt->status,
                    'service' => $apt->service?->name,
                    'price' => '$' . number_format($apt->price_cents / 100, 2),
                    'branch' => $apt->branch?->name,
                    'staff' => $apt->staff?->name,
                    'notes' => $apt->notes,
                    'created_at' => $apt->created_at?->toIso8601String(),
                ];
            }),
            'waitlists' => $waitlists->map(function ($w) {
                return [
                    'preferred_date' => $w->preferred_date?->toDateString(),
                    'service' => $w->service?->name,
                    'branch' => $w->branch?->name,
                    'status' => $w->status,
                    'created_at' => $w->created_at?->toIso8601String(),
                ];
            }),
        ];

        $this->logAudit('customer_data_exported', $user, [
            'tenant_id' => $tenant->id,
        ], 'security');

        return response()->json($export, 200, [
            'Content-Disposition' => 'attachment; filename="data-export-' . $tenant->slug . '-' . date('Y-m-d') . '.json"',
        ]);
    }

    /**
     * Customer Account Deletion / Anonymization
     */
    public function deleteAccount(Request $request, string $slug): RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);
        $user = $request->user();
        $customer = $user->customer;

        $validated = $request->validate([
            'confirm_password' => ['required', 'string'],
        ]);

        if (! Hash::check($validated['confirm_password'], $user->password)) {
            return back()->withErrors(['confirm_password' => 'The password you entered is incorrect.']);
        }

        // Cancel any active upcoming appointments
        $today = Carbon::today()->toDateString();
        $upcomingApts = Appointment::query()
            ->where('tenant_id', $tenant->id)
            ->where('customer_id', $customer?->id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->where('date', '>=', $today)
            ->get();

        foreach ($upcomingApts as $apt) {
            $apt->update([
                'status' => 'cancelled',
                'notes' => trim(($apt->notes ? $apt->notes . "\n" : '') . 'Cancelled due to customer account deletion on ' . now()->toDateTimeString()),
            ]);
        }

        // Cancel active waitlist entries
        WaitlistEntry::query()
            ->where('tenant_id', $tenant->id)
            ->where('customer_id', $customer?->id)
            ->where('status', 'pending')
            ->update(['status' => 'cancelled']);

        $userEmail = $user->email;
        $userName = $user->name;

        // Anonymize customer record to preserve business revenue & appointment records
        if ($customer) {
            $customer->update([
                'name' => 'Deleted Customer',
                'email' => 'deleted_' . $customer->id . '@anonymized.trimly.local',
                'phone' => '+0000000000',
                'notes' => null,
                'status' => 'archived',
                'user_id' => null,
            ]);
        }

        // Anonymize user record
        $user->update([
            'name' => 'Deleted User',
            'email' => 'deleted_' . $user->id . '_' . Str::random(8) . '@anonymized.trimly.local',
            'password' => Hash::make(Str::random(32)),
            'is_active' => false,
        ]);

        $this->logAudit('customer_account_deleted', null, [
            'tenant_id' => $tenant->id,
            'original_email' => $userEmail,
        ], 'security');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('customer.login', $tenant->slug)
            ->with('success', 'Your account and personal information have been successfully removed.');
    }

    /**
     * Show Forgot Password View
     */
    public function showForgotPassword(Request $request, string $slug): View
    {
        $tenant = $this->resolveTenant($slug);
        return view('portal.forgot-password', compact('tenant'));
    }

    /**
     * Send Password Reset Link / Token (Timing & enumeration safe)
     */
    public function sendResetLink(Request $request, string $slug): RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);

        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        // In non-local environments, require a real configured mail transport
        if (! app()->environment('local', 'testing') && ! $this->hasConfiguredMailTransport()) {
            Log::error('Password reset requested in non-local environment [' . app()->environment() . '], but real delivering mail transport is not configured.');

            return back()->withErrors([
                'email' => 'Password reset delivery is currently unavailable because email transport is not configured. Please contact the salon directly.',
            ]);
        }

        $user = User::query()
            ->where('tenant_id', $tenant->id)
            ->where('email', $validated['email'])
            ->where('role', 'customer')
            ->first();

        if ($user && $user->is_active) {
            $plainToken = Str::random(64);

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                [
                    'token' => Hash::make($plainToken),
                    'created_at' => now(),
                ]
            );

            // Audit the password reset request (never include token or reset URL)
            $this->logAudit('customer_password_reset_requested', $user, [
                'tenant_id' => $tenant->id,
                'email' => $user->email,
            ], 'authentication');

            $defaultMailer = config('mail.default');
            $mailerConfig = config("mail.mailers.{$defaultMailer}", []);
            $transport = $mailerConfig['transport'] ?? $defaultMailer;

            if (app()->environment('local') && ($defaultMailer === 'log' || $transport === 'log')) {
                // In local development with log mailer, log a safe notification only.
                // Never log the token or full reset URL to application logs.
                Log::info("Password reset email generated for customer: {$user->email}");
            } else {
                try {
                    $resetUrl = route('customer.password.reset', [
                        'tenant' => $tenant->slug,
                        'token' => $plainToken,
                        'email' => $user->email,
                    ]);

                    Mail::to($user->email)->send(new CustomerPasswordResetMail($user, $tenant, $resetUrl));
                } catch (\Throwable $e) {
                    Log::error("Failed to deliver password reset email to customer {$user->email}: " . $e->getMessage());

                    return back()->withErrors([
                        'email' => 'Unable to deliver password reset instructions at this time. Please try again later or contact the salon.',
                    ]);
                }
            }
        }

        // Anti-enumeration: Return exact same message regardless of email existence
        return back()->with('status', 'If an account exists for this email address, password reset instructions have been sent.');
    }

    /**
     * Check if a real, delivering mail transport is configured for the application.
     */
    protected function hasConfiguredMailTransport(): bool
    {
        $defaultMailer = config('mail.default');
        if (empty($defaultMailer)) {
            return false;
        }

        if (in_array($defaultMailer, ['log', 'array', 'null'], true)) {
            return false;
        }

        $mailerConfig = config("mail.mailers.{$defaultMailer}", []);
        $transport = $mailerConfig['transport'] ?? $defaultMailer;

        if (in_array($transport, ['log', 'array', 'null'], true)) {
            return false;
        }

        if ($transport === 'smtp') {
            $host = $mailerConfig['host'] ?? null;
            if (empty($host) || $host === 'null') {
                return false;
            }
        }

        return true;
    }

    /**
     * Show Reset Password View
     */
    public function showResetPassword(Request $request, string $slug): View|RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);
        $token = $request->query('token');
        $email = $request->query('email');

        if (! $token || ! $email) {
            return redirect()->route('customer.password.request', $tenant->slug)
                ->withErrors(['email' => 'Invalid or missing password reset token.']);
        }

        return view('portal.reset-password', compact('tenant', 'token', 'email'));
    }

    /**
     * Process Password Reset Submission
     */
    public function resetPassword(Request $request, string $slug): RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);

        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $record = DB::table('password_reset_tokens')
            ->where('email', $validated['email'])
            ->first();

        if (! $record || ! Hash::check($validated['token'], $record->token)) {
            return back()->withErrors(['email' => 'This password reset token is invalid or has expired.'])
                ->onlyInput('email');
        }

        // Check token expiration (e.g. 60 minutes)
        if (Carbon::parse($record->created_at)->addMinutes(60)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();
            return back()->withErrors(['email' => 'This password reset token has expired. Please request a new one.'])
                ->onlyInput('email');
        }

        $user = User::query()
            ->where('tenant_id', $tenant->id)
            ->where('email', $validated['email'])
            ->where('role', 'customer')
            ->first();

        if (! $user) {
            return back()->withErrors(['email' => 'Unable to find an account matching this email.'])
                ->onlyInput('email');
        }

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();

        $this->logAudit('customer_password_reset_completed', $user, [
            'tenant_id' => $tenant->id,
            'email' => $user->email,
        ], 'authentication');

        return redirect()->route('customer.login', $tenant->slug)
            ->with('success', 'Your password has been successfully reset. You may now sign in.');
    }
}
