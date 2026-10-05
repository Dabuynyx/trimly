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
use App\Models\WaitlistEntry;
use App\Services\BookingAvailabilityService;
use App\Services\NotificationService;
use App\Services\ReservedSlugService;
use App\Traits\Auditable;
use Carbon\Carbon;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PublicBookingController extends Controller
{
    use Auditable;

    public function __construct(
        protected BookingAvailabilityService $availabilityService
    ) {}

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

        if (! $tenant->hasFeature('online_booking')) {
            abort(404, 'Online booking is not enabled for this barbershop.');
        }

        $tenant->load('websiteSettings');

        return $tenant;
    }

    /**
     * Step 1: Select Service
     */
    public function index(Request $request, string $slug): View|RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);

        $branches = Branch::query()
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->get();

        // Handle pre-selected service_id from query (e.g. from storefront "Book Now" or portal "Rebook")
        if ($request->filled('service_id')) {
            $preselectedService = Service::query()
                ->where('tenant_id', $tenant->id)
                ->where('id', $request->query('service_id'))
                ->where('status', 'active')
                ->first();

            if ($preselectedService) {
                $request->session()->put('booking.service_id', $preselectedService->id);

                if ($request->filled('branch_id')) {
                    $branchExists = $branches->firstWhere('id', (int) $request->query('branch_id'));
                    if ($branchExists) {
                        $request->session()->put('booking.branch_id', $branchExists->id);
                    }
                } elseif ($preselectedService->branch_id) {
                    $request->session()->put('booking.branch_id', $preselectedService->branch_id);
                } elseif ($branches->count() === 1) {
                    $request->session()->put('booking.branch_id', $branches->first()->id);
                }

                if ($request->filled('staff_id')) {
                    $staffUser = User::query()
                        ->where('tenant_id', $tenant->id)
                        ->where('id', $request->query('staff_id'))
                        ->where('is_active', true)
                        ->first();
                    if ($staffUser) {
                        $request->session()->put('booking.staff_id', $staffUser->id);
                    }
                }

                if ($request->boolean('direct')) {
                    if ($request->session()->has('booking.branch_id') && $request->session()->has('booking.staff_id')) {
                        return redirect()->route('booking.datetime', $slug);
                    }

                    return redirect()->route('booking.select-staff', $slug);
                }
            }
        }

        $selectedBranchId = $request->get('branch_id', $request->session()->get('booking.branch_id'));

        $servicesQuery = Service::query()
            ->where('tenant_id', $tenant->id)
            ->where('status', 'active')
            ->with('branch');

        if ($selectedBranchId) {
            $servicesQuery->where(function ($q) use ($selectedBranchId) {
                $q->where('branch_id', $selectedBranchId)
                  ->orWhereNull('branch_id');
            });
        }

        $services = $servicesQuery->get();

        return view('booking.index', compact('tenant', 'services', 'branches', 'selectedBranchId'));
    }

    /**
     * Store Selected Service
     */
    public function storeService(Request $request, string $slug): RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);

        $validated = $request->validate([
            'service_id' => ['required', 'integer'],
            'branch_id' => ['nullable', 'integer'],
        ]);

        $service = Service::query()
            ->where('tenant_id', $tenant->id)
            ->where('id', $validated['service_id'])
            ->where('status', 'active')
            ->firstOrFail();

        $request->session()->put('booking.service_id', $service->id);

        if (! empty($validated['branch_id'])) {
            $branch = Branch::query()
                ->where('tenant_id', $tenant->id)
                ->where('id', $validated['branch_id'])
                ->where('is_active', true)
                ->first();
            if ($branch) {
                $request->session()->put('booking.branch_id', $branch->id);
            }
        } elseif ($service->branch_id) {
            $request->session()->put('booking.branch_id', $service->branch_id);
        }

        return redirect()->route('booking.select-staff', $slug);
    }

    /**
     * Step 2: Select Staff & Branch
     */
    public function selectStaff(Request $request, string $slug): View|RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);

        $serviceId = $request->session()->get('booking.service_id');
        if (! $serviceId) {
            return redirect()->route('booking.index', $slug);
        }

        $service = Service::query()
            ->where('tenant_id', $tenant->id)
            ->where('id', $serviceId)
            ->where('status', 'active')
            ->firstOrFail();

        $branches = Branch::query()
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->get();

        $branchId = $request->session()->get('booking.branch_id', $branches->first()?->id);

        // Filter staff by active status and optional branch assignment
        $staff = User::query()
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->whereIn('role', ['staff', 'manager'])
            ->when($branchId, function ($q, $bId) {
                $q->where(function ($sub) use ($bId) {
                    $sub->where('branch_id', $bId)
                        ->orWhereNull('branch_id');
                });
            })
            ->get();

        return view('booking.staff', compact('tenant', 'service', 'branches', 'branchId', 'staff'));
    }

    /**
     * Store Selected Staff & Branch
     */
    public function storeStaff(Request $request, string $slug): RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);

        $validated = $request->validate([
            'branch_id' => ['required', 'integer'],
            'staff_id' => ['nullable', 'integer'],
        ]);

        $branch = Branch::query()
            ->where('tenant_id', $tenant->id)
            ->where('id', $validated['branch_id'])
            ->where('is_active', true)
            ->firstOrFail();

        if (! empty($validated['staff_id'])) {
            User::query()
                ->where('tenant_id', $tenant->id)
                ->where('id', $validated['staff_id'])
                ->where('is_active', true)
                ->firstOrFail();
        }

        $request->session()->put('booking.branch_id', $branch->id);
        $request->session()->put('booking.staff_id', $validated['staff_id'] ?? null);

        return redirect()->route('booking.datetime', $slug);
    }

    /**
     * Step 3: Select Date & Time
     */
    public function selectDateTime(Request $request, string $slug): View|RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);

        $serviceId = $request->session()->get('booking.service_id');
        $branchId = $request->session()->get('booking.branch_id');
        $staffId = $request->session()->get('booking.staff_id');

        if (! $serviceId || ! $branchId) {
            return redirect()->route('booking.index', $slug);
        }

        $service = Service::query()
            ->where('tenant_id', $tenant->id)
            ->where('id', $serviceId)
            ->where('status', 'active')
            ->firstOrFail();

        $branch = Branch::query()
            ->where('tenant_id', $tenant->id)
            ->where('id', $branchId)
            ->where('is_active', true)
            ->firstOrFail();

        $timezone = $request->query('tz')
            ?: $request->query('timezone')
            ?: $request->cookie('client_timezone')
            ?: $tenant->getSetting('timezone', config('app.timezone', 'UTC'));

        if (! in_array($timezone, \DateTimeZone::listIdentifiers(), true)) {
            $timezone = $tenant->getSetting('timezone', config('app.timezone', 'UTC'));
        }
        if (! in_array($timezone, \DateTimeZone::listIdentifiers(), true)) {
            $timezone = 'UTC';
        }

        $dates = $this->availabilityService->getAvailableDates(14, $tenant, $timezone);
        $selectedDate = $request->get('date', $dates[0]['value'] ?? Carbon::today($timezone)->toDateString());

        // Validate selected date is within allowed range and not in past
        if (Carbon::parse($selectedDate, $timezone)->startOfDay()->isBefore(Carbon::today($timezone))) {
            $selectedDate = $dates[0]['value'] ?? Carbon::today($timezone)->toDateString();
        }

        $availableSlots = $this->availabilityService->getAvailableSlots(
            $tenant,
            $branch,
            $service,
            $staffId,
            $selectedDate,
            $timezone
        );

        $selectedStaff = $staffId ? User::find($staffId) : null;

        return view('booking.datetime', compact('tenant', 'service', 'branch', 'selectedStaff', 'selectedDate', 'dates', 'availableSlots', 'timezone'));
    }

    /**
     * Store Selected Date & Time
     */
    public function storeDateTime(Request $request, string $slug): RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);

        $timezone = $request->input('timezone')
            ?: $request->query('tz')
            ?: $request->query('timezone')
            ?: $request->cookie('client_timezone')
            ?: $tenant->getSetting('timezone', config('app.timezone', 'UTC'));

        if (! in_array($timezone, \DateTimeZone::listIdentifiers(), true)) {
            $timezone = $tenant->getSetting('timezone', config('app.timezone', 'UTC'));
        }
        if (! in_array($timezone, \DateTimeZone::listIdentifiers(), true)) {
            $timezone = 'UTC';
        }

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        // Prevent booking a date in the past
        if (Carbon::parse($validated['date'], $timezone)->startOfDay()->isBefore(Carbon::today($timezone))) {
            return back()->withErrors(['date' => 'The selected date cannot be in the past.']);
        }

        // Prevent booking a time in the past for today
        if ($validated['date'] === Carbon::today($timezone)->toDateString()) {
            if ($validated['start_time'] <= Carbon::now($timezone)->format('H:i')) {
                return back()->withErrors(['start_time' => 'The selected time has already passed. Please select an upcoming time slot.']);
            }
        }

        $request->session()->put('booking.date', $validated['date']);
        $request->session()->put('booking.start_time', $validated['start_time']);
        $request->session()->put('booking.end_time', $validated['end_time']);
        $request->session()->put('booking.timezone', $timezone);

        return redirect()->route('booking.details', $slug);
    }

    /**
     * Step 4: Customer Details & Confirmation Review
     */
    public function details(Request $request, string $slug): View|RedirectResponse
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

        $service = Service::query()
            ->where('tenant_id', $tenant->id)
            ->where('id', $serviceId)
            ->where('status', 'active')
            ->firstOrFail();

        $branch = Branch::query()
            ->where('tenant_id', $tenant->id)
            ->where('id', $branchId)
            ->where('is_active', true)
            ->firstOrFail();

        $staff = $staffId ? User::find($staffId) : null;

        // If customer is already authenticated, pass their info
        $currentUser = Auth::user();
        $prefillCustomer = null;
        if ($currentUser && $currentUser->role === 'customer' && (int) $currentUser->tenant_id === (int) $tenant->id) {
            $prefillCustomer = $currentUser->customer;
        }

        return view('booking.details', compact('tenant', 'service', 'branch', 'staff', 'date', 'startTime', 'endTime', 'currentUser', 'prefillCustomer'));
    }

    /**
     * Final Submission: Confirm & Create Appointment
     */
    public function storeDetails(Request $request, string $slug): RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => [
                'nullable',
                Rule::requiredIf($request->boolean('create_account')),
                'email',
                'max:255',
            ],
            'customer_phone' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'create_account' => ['nullable', 'boolean'],
            'password' => [
                Rule::excludeIf(! $request->boolean('create_account')),
                'required',
                'string',
                'min:8',
            ],
        ]);

        $serviceId = $request->session()->get('booking.service_id');
        $branchId = $request->session()->get('booking.branch_id');
        $staffId = $request->session()->get('booking.staff_id');
        $date = $request->session()->get('booking.date');
        $startTime = $request->session()->get('booking.start_time');
        $endTime = $request->session()->get('booking.end_time');

        if (! $serviceId || ! $branchId || ! $date || ! $startTime || ! $endTime) {
            return redirect()->route('booking.index', $slug)->with('error', 'Booking session expired. Please start over.');
        }

        $service = Service::query()
            ->where('tenant_id', $tenant->id)
            ->where('id', $serviceId)
            ->where('status', 'active')
            ->firstOrFail();

        $branch = Branch::query()
            ->where('tenant_id', $tenant->id)
            ->where('id', $branchId)
            ->where('is_active', true)
            ->firstOrFail();

        $bookingTz = $request->session()->get('booking.timezone')
            ?: $tenant->getSetting('timezone', 'Asia/Amman');
        if (! in_array($bookingTz, \DateTimeZone::listIdentifiers(), true)) {
            $bookingTz = 'Asia/Amman';
        }

        $targetDate = Carbon::parse($date, $bookingTz)->startOfDay();
        $today = Carbon::today($bookingTz);

        // 1. Enforce same-day policy
        $allowSameDay = (bool) $tenant->getSetting('booking_allow_same_day', true);
        if ($targetDate->isSameDay($today) && ! $allowSameDay) {
            return redirect()->route('booking.datetime', $slug)
                ->withErrors(['start_time' => 'Same-day bookings are not allowed for this barbershop. Please choose a future date.']);
        }

        // 2. Enforce max future days policy
        $maxFutureDays = (int) $tenant->getSetting('booking_max_future_days', 30);
        if ($today->diffInDays($targetDate, false) > $maxFutureDays) {
            return redirect()->route('booking.datetime', $slug)
                ->withErrors(['start_time' => "Appointments cannot be booked more than {$maxFutureDays} days in advance."]);
        }

        // 3. Prevent booking past time or violating lead time
        $leadTimeMinutes = (int) $tenant->getSetting('booking_lead_time_minutes', 30);
        if ($date === $today->toDateString()) {
            $slotDateTime = Carbon::createFromFormat('Y-m-d H:i', "{$date} {$startTime}", $bookingTz);
            $cutoffTime = Carbon::now($bookingTz)->addMinutes($leadTimeMinutes);
            if ($slotDateTime <= $cutoffTime || $slotDateTime <= Carbon::now($bookingTz)) {
                return redirect()->route('booking.datetime', $slug)
                    ->withErrors(['start_time' => "Appointments must be booked at least {$leadTimeMinutes} minutes in advance."]);
            }
        }

        // 4. Enforce max upcoming bookings limit per customer
        $maxUpcoming = (int) $tenant->getSetting('booking_max_upcoming_per_customer', 5);
        $customerPhone = ! empty($validated['customer_phone']) ? trim($validated['customer_phone']) : null;
        $customerEmail = ! empty($validated['customer_email']) ? trim($validated['customer_email']) : null;
        $existingCustomer = null;

        if ($customerPhone || $customerEmail) {
            $existingCustomer = Customer::query()
                ->where('tenant_id', $tenant->id)
                ->where(function ($q) use ($customerPhone, $customerEmail) {
                    if ($customerPhone && $customerEmail) {
                        $q->where('phone', $customerPhone)->orWhere('email', $customerEmail);
                    } elseif ($customerPhone) {
                        $q->where('phone', $customerPhone);
                    } elseif ($customerEmail) {
                        $q->where('email', $customerEmail);
                    }
                })
                ->first();
        }

        if ($existingCustomer) {
            $upcomingCount = Appointment::query()
                ->where('tenant_id', $tenant->id)
                ->where('customer_id', $existingCustomer->id)
                ->whereIn('status', ['pending', 'confirmed'])
                ->where('date', '>=', $today->toDateString())
                ->count();

            if ($upcomingCount >= $maxUpcoming) {
                $errorField = $customerPhone ? 'customer_phone' : ($customerEmail ? 'customer_email' : 'customer_name');
                return redirect()->route('booking.details', $slug)
                    ->withErrors([$errorField => "You have reached the limit of {$maxUpcoming} active upcoming appointments. Please manage your existing appointments."]);
            }
        }

        $dayOfWeekString = strtolower($targetDate->format('l'));
        $dayOfWeekInt = $targetDate->dayOfWeek;

        // Verify Branch Business Hours
        $businessHour = BusinessHour::query()
            ->where('tenant_id', $tenant->id)
            ->where(function ($q) use ($branch) {
                $q->where('branch_id', $branch->id)
                  ->orWhereNull('branch_id');
            })
            ->where(function ($q) use ($dayOfWeekString, $dayOfWeekInt) {
                $q->where('day_of_week', $dayOfWeekString)
                  ->orWhere('day_of_week', (string) $dayOfWeekInt);
            })
            ->orderByRaw('branch_id IS NULL ASC')
            ->first();

        if (! $businessHour || $businessHour->is_closed) {
            return redirect()->route('booking.datetime', $slug)
                ->withErrors(['start_time' => 'The branch is closed on the selected day. Please select another date.']);
        }

        $branchOpen = substr(is_object($businessHour->open_time) ? $businessHour->open_time->format('H:i') : (string) $businessHour->open_time, 0, 5);
        $branchClose = substr(is_object($businessHour->close_time) ? $businessHour->close_time->format('H:i') : (string) $businessHour->close_time, 0, 5);

        if ($startTime < $branchOpen || $endTime > $branchClose) {
            return redirect()->route('booking.datetime', $slug)
                ->withErrors(['start_time' => 'The selected time slot is outside the branch business hours.']);
        }

        $bufferMinutes = (int) $tenant->getSetting('booking_buffer_minutes', 0);

        $lockKey = $staffId
            ? "booking_lock:{$tenant->id}:{$staffId}:{$date}"
            : "booking_lock:{$tenant->id}:pool:{$date}";

        try {
            $appointment = Cache::lock($lockKey, 10)->block(5, function () use ($tenant, $branch, $service, $staffId, $date, $startTime, $endTime, $validated, $request, $dayOfWeekString, $dayOfWeekInt, $branchOpen, $branchClose) {
                return DB::transaction(function () use ($tenant, $branch, $service, $staffId, $date, $startTime, $endTime, $validated, $request, $dayOfWeekString, $dayOfWeekInt, $branchOpen, $branchClose) {
                    // 1. Resolve or allocate staff member
                    $assignedStaffId = $staffId;

                    if (! $assignedStaffId) {
                        // Automatically find an available staff member who is free and scheduled to work
                        $staffQuery = User::query()
                            ->where('tenant_id', $tenant->id)
                            ->where('is_active', true)
                            ->whereIn('role', ['staff', 'manager'])
                            ->where(function ($q) use ($branch) {
                                $q->where('branch_id', $branch->id)
                                  ->orWhereNull('branch_id');
                            });

                        $availableStaff = null;
                        foreach ($staffQuery->get() as $candidate) {
                            $candidateAvail = StaffAvailability::query()
                                ->where('tenant_id', $tenant->id)
                                ->where('user_id', $candidate->id)
                                ->where(function ($q) use ($dayOfWeekString, $dayOfWeekInt) {
                                    $q->where('day_of_week', $dayOfWeekString)
                                      ->orWhere('day_of_week', (string) $dayOfWeekInt);
                                })
                                ->first();

                            if ($candidateAvail) {
                                if (! $candidateAvail->is_working) {
                                    continue;
                                }
                                $cStart = $candidateAvail->start_time ? substr(is_object($candidateAvail->start_time) ? $candidateAvail->start_time->format('H:i') : (string) $candidateAvail->start_time, 0, 5) : $branchOpen;
                                $cEnd = $candidateAvail->end_time ? substr(is_object($candidateAvail->end_time) ? $candidateAvail->end_time->format('H:i') : (string) $candidateAvail->end_time, 0, 5) : $branchClose;
                                if ($startTime < $cStart || $endTime > $cEnd) {
                                    continue;
                                }
                            }

                            $conflict = Appointment::query()
                                ->where('tenant_id', $tenant->id)
                                ->where('staff_id', $candidate->id)
                                ->where('date', $date)
                                ->whereIn('status', ['pending', 'confirmed'])
                                ->where(function ($q) use ($startTime, $endTime) {
                                    $q->where('start_time', '<', $endTime)
                                      ->where('end_time', '>', $startTime);
                                })
                                ->lockForUpdate()
                                ->exists();

                            if (! $conflict) {
                                $availableStaff = $candidate;
                                break;
                            }
                        }

                        if (! $availableStaff) {
                            throw new \RuntimeException('No staff members are available for this slot. Please select another time.');
                        }

                        $assignedStaffId = $availableStaff->id;
                    } else {
                        // Check staff schedule for selected staff
                        $staffAvail = StaffAvailability::query()
                            ->where('tenant_id', $tenant->id)
                            ->where('user_id', $assignedStaffId)
                            ->where(function ($q) use ($dayOfWeekString, $dayOfWeekInt) {
                                $q->where('day_of_week', $dayOfWeekString)
                                  ->orWhere('day_of_week', (string) $dayOfWeekInt);
                            })
                            ->first();

                        if ($staffAvail) {
                            if (! $staffAvail->is_working) {
                                throw new \RuntimeException('The selected staff member is not scheduled to work on this day.');
                            }
                            $sStart = $staffAvail->start_time ? substr(is_object($staffAvail->start_time) ? $staffAvail->start_time->format('H:i') : (string) $staffAvail->start_time, 0, 5) : $branchOpen;
                            $sEnd = $staffAvail->end_time ? substr(is_object($staffAvail->end_time) ? $staffAvail->end_time->format('H:i') : (string) $staffAvail->end_time, 0, 5) : $branchClose;
                            if ($startTime < $sStart || $endTime > $sEnd) {
                                throw new \RuntimeException('The selected time slot is outside this staff member\'s working hours.');
                            }
                        }

                        // Check conflicts for selected staff with concurrency lock
                        $conflict = Appointment::query()
                            ->where('tenant_id', $tenant->id)
                            ->where('staff_id', $assignedStaffId)
                            ->where('date', $date)
                            ->whereIn('status', ['pending', 'confirmed'])
                            ->where(function ($q) use ($startTime, $endTime) {
                                $q->where('start_time', '<', $endTime)
                                  ->where('end_time', '>', $startTime);
                            })
                            ->lockForUpdate()
                            ->exists();

                        if ($conflict) {
                            throw new \RuntimeException('This time slot was just booked by another customer. Please select another available time.');
                        }
                    }

                    // 2. Customer record handling
                    $currentUser = Auth::user();
                    $customerUserId = null;

                    if ($currentUser && $currentUser->role === 'customer' && (int) $currentUser->tenant_id === (int) $tenant->id) {
                        $customerUserId = $currentUser->id;
                    } elseif (! empty($validated['create_account']) && ! empty($validated['customer_email']) && ! empty($validated['password'])) {
                        // Create customer account if email doesn't already exist for this tenant
                        $existing = User::where('tenant_id', $tenant->id)->where('email', $validated['customer_email'])->first();
                        if (! $existing) {
                            $newUser = User::create([
                                'tenant_id' => $tenant->id,
                                'name' => $validated['customer_name'],
                                'email' => $validated['customer_email'],
                                'password' => Hash::make($validated['password']),
                                'role' => 'customer',
                                'is_active' => true,
                            ]);
                            $customerUserId = $newUser->id;
                            Auth::login($newUser);
                        }
                    }

                    $customerPhone = ! empty($validated['customer_phone']) ? trim($validated['customer_phone']) : null;
                    $customerEmail = ! empty($validated['customer_email']) ? trim($validated['customer_email']) : null;

                    $customer = null;
                    if ($customerUserId) {
                        $customer = Customer::query()
                            ->where('tenant_id', $tenant->id)
                            ->where('user_id', $customerUserId)
                            ->first();
                    }

                    if (! $customer && ($customerPhone || $customerEmail)) {
                        $customer = Customer::query()
                            ->where('tenant_id', $tenant->id)
                            ->where(function ($q) use ($customerPhone, $customerEmail) {
                                if ($customerPhone && $customerEmail) {
                                    $q->where('phone', $customerPhone)->orWhere('email', $customerEmail);
                                } elseif ($customerPhone) {
                                    $q->where('phone', $customerPhone);
                                } elseif ($customerEmail) {
                                    $q->where('email', $customerEmail);
                                }
                            })
                            ->first();
                    }

                    if ($customer) {
                        $customer->update([
                            'branch_id' => $branch->id,
                            'name' => $validated['customer_name'],
                            'email' => $customerEmail ?? $customer->email,
                            'phone' => $customerPhone ?? $customer->phone,
                            'user_id' => $customerUserId ?? $customer->user_id,
                            'status' => 'active',
                        ]);
                    } else {
                        $customer = Customer::create([
                            'tenant_id' => $tenant->id,
                            'branch_id' => $branch->id,
                            'user_id' => $customerUserId,
                            'name' => $validated['customer_name'],
                            'email' => $customerEmail,
                            'phone' => $customerPhone,
                            'status' => 'active',
                        ]);
                    }

                    // 3. Create Appointment
                    $appointment = Appointment::create([
                        'tenant_id' => $tenant->id,
                        'branch_id' => $branch->id,
                        'customer_id' => $customer->id,
                        'staff_id' => $assignedStaffId,
                        'service_id' => $service->id,
                        'date' => $date,
                        'start_time' => $startTime,
                        'end_time' => $endTime,
                        'status' => 'pending',
                        'price_cents' => $service->price_cents,
                        'notes' => $validated['notes'] ?? null,
                        'created_by' => $customerUserId,
                    ]);

                    return $appointment;
                });
            });
        } catch (LockTimeoutException $e) {
            return redirect()->route('booking.datetime', $slug)
                ->withErrors(['start_time' => 'This time slot is currently being processed by another customer. Please try again in a moment.']);
        } catch (QueryException $e) {
            return redirect()->route('booking.datetime', $slug)
                ->withErrors(['start_time' => 'This time slot was just booked by another customer. Please select another available time.']);
        } catch (\RuntimeException $e) {
            return redirect()->route('booking.datetime', $slug)
                ->withErrors(['start_time' => $e->getMessage()]);
        }

        $this->logAudit('appointment_booked_online', $appointment, [
            'tenant_id' => $tenant->id,
            'booking_reference' => $appointment->booking_reference,
            'customer_name' => $validated['customer_name'],
        ], 'appointment_management');

        // Send platform/tenant notification safely
        try {
            if (class_exists(NotificationService::class) && method_exists(NotificationService::class, 'notifyTenant')) {
                NotificationService::notifyTenant(
                    $tenant->id,
                    'New Booking Received',
                    "New booking {$appointment->booking_reference} for {$service->name} on " . Carbon::parse($appointment->date)->format('M j, Y') . " at {$appointment->start_time}.",
                    'appointment',
                    \App\Services\TenantDomainService::workspaceUrl('/workspace/appointments', $request)
                );
            }
        } catch (\Throwable $e) {
            // Notification failures do not disrupt the customer booking
        }

        // Store secure token in session to allow immediate confirmation view
        $request->session()->put('booking.last_confirmed_ref', $appointment->booking_reference);
        $request->session()->put('booking.last_confirmed_token', $appointment->token);

        // Clear wizard session data
        $request->session()->forget(['booking.service_id', 'booking.branch_id', 'booking.staff_id', 'booking.date', 'booking.start_time', 'booking.end_time']);

        return redirect()->route('booking.confirmation', [
            'tenant' => $slug,
            'appointment' => $appointment->booking_reference,
            'token' => $appointment->token,
        ]);
    }

    /**
     * Confirmation Page (IDOR-safe using booking reference and token/session)
     */
    public function confirmation(Request $request, string $slug, string $appointment): View
    {
        $tenant = $this->resolveTenant($slug);

        $apt = Appointment::query()
            ->where('tenant_id', $tenant->id)
            ->where(function ($q) use ($appointment) {
                $q->where('booking_reference', $appointment);
                if (is_numeric($appointment)) {
                    $q->orWhere('id', (int) $appointment);
                }
            })
            ->with(['customer', 'service', 'staff', 'branch'])
            ->firstOrFail();

        // IDOR Protection: verify token or active session or ownership
        $token = $request->query('token');
        $sessionToken = $request->session()->get('booking.last_confirmed_token');
        $currentUser = Auth::user();

        $isAuthorized = false;
        if (! empty($token) && hash_equals((string) $apt->token, (string) $token)) {
            $isAuthorized = true;
        } elseif ($sessionToken && hash_equals((string) $apt->token, (string) $sessionToken)) {
            $isAuthorized = true;
        } elseif ($currentUser && (int) $currentUser->tenant_id === (int) $tenant->id) {
            if ($currentUser->role === 'customer' && (int) $apt->customer_id === (int) $currentUser->customer?->id) {
                $isAuthorized = true;
            } elseif (in_array($currentUser->role, ['manager', 'staff'], true)) {
                $isAuthorized = true;
            }
        }

        if (! $isAuthorized) {
            abort(403, 'Unauthorized booking reference access. Please use your confirmation link or look up your booking with your phone number.');
        }

        return view('booking.confirmation', [
            'tenant' => $tenant,
            'appointment' => $apt,
            'token' => $apt->token,
        ]);
    }

    /**
     * Guest Appointment Lookup Page
     */
    public function lookup(Request $request, string $slug): View
    {
        $tenant = $this->resolveTenant($slug);

        return view('booking.lookup', compact('tenant'));
    }

    /**
     * Process Guest Appointment Lookup
     */
    public function findAppointment(Request $request, string $slug): RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);

        $validated = $request->validate([
            'booking_reference' => ['required', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:50'],
        ]);

        $reference = trim($validated['booking_reference']);
        $phone = ! empty($validated['phone']) ? trim($validated['phone']) : null;

        $query = Appointment::query()
            ->where('tenant_id', $tenant->id)
            ->where('booking_reference', $reference);

        if ($phone !== null && $phone !== '') {
            $query->whereHas('customer', function ($q) use ($phone) {
                $q->where('phone', $phone)
                  ->orWhere('email', $phone);
            });
        }

        $appointment = $query->first();

        if (! $appointment) {
            return back()
                ->withErrors(['booking_reference' => 'No appointment found matching that booking reference.'])
                ->withInput();
        }

        return redirect()->route('booking.manage', [
            'tenant' => $slug,
            'reference' => $appointment->booking_reference,
            'token' => $appointment->token,
        ]);
    }

    /**
     * Guest Manage Appointment View
     */
    public function manage(Request $request, string $slug, string $reference): View
    {
        $tenant = $this->resolveTenant($slug);

        $appointment = Appointment::query()
            ->where('tenant_id', $tenant->id)
            ->where('booking_reference', $reference)
            ->with(['customer', 'service', 'staff', 'branch'])
            ->firstOrFail();

        $token = $request->query('token', $request->session()->get('booking.manage_' . $reference));
        if (! $token || ! hash_equals((string) $appointment->token, (string) $token)) {
            abort(403, 'Unauthorized management access. Please check your link or look up your appointment.');
        }

        $request->session()->put('booking.manage_' . $reference, $token);

        return view('booking.manage', compact('tenant', 'appointment', 'token'));
    }

    /**
     * Guest Cancel Appointment
     */
    public function cancelGuestAppointment(Request $request, string $slug, string $reference): RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);

        $appointment = Appointment::query()
            ->where('tenant_id', $tenant->id)
            ->where('booking_reference', $reference)
            ->firstOrFail();

        $token = $request->input('token', $request->session()->get('booking.manage_' . $reference));
        if (! $token || ! hash_equals((string) $appointment->token, (string) $token)) {
            abort(403, 'Unauthorized cancellation access.');
        }

        if (! $appointment->isCancellable($cancellationReason)) {
            return back()->with('error', $cancellationReason ?: 'This appointment cannot be cancelled.');
        }

        $appointment->update([
            'status' => 'cancelled',
            'notes' => trim(($appointment->notes ? $appointment->notes . "\n" : '') . 'Cancelled by guest on ' . now()->toDateTimeString()),
        ]);

        $this->logAudit('guest_cancelled_appointment', $appointment, [
            'tenant_id' => $tenant->id,
            'booking_reference' => $appointment->booking_reference,
        ], 'appointment_management');

        try {
            NotificationService::notifyTenant(
                $tenant->id,
                'Appointment Cancelled by Customer',
                "Appointment {$appointment->booking_reference} has been cancelled by the customer.",
                'appointment',
                \App\Services\TenantDomainService::workspaceUrl('/workspace/appointments', $request)
            );
        } catch (\Throwable $e) {
            // Safe notification ignore
        }

        return redirect()->route('booking.manage', ['tenant' => $slug, 'reference' => $reference, 'token' => $token])
            ->with('success', 'Your appointment has been cancelled successfully.');
    }

    /**
     * Guest Reschedule View
     */
    public function showGuestReschedule(Request $request, string $slug, string $reference): View|RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);

        $appointment = Appointment::query()
            ->where('tenant_id', $tenant->id)
            ->where('booking_reference', $reference)
            ->with(['service', 'branch', 'staff'])
            ->firstOrFail();

        $token = $request->query('token', $request->session()->get('booking.manage_' . $reference));
        if (! $token || ! hash_equals((string) $appointment->token, (string) $token)) {
            abort(403, 'Unauthorized rescheduling access.');
        }

        if (! $appointment->isReschedulable($rescheduleReason)) {
            return redirect()->route('booking.manage', ['tenant' => $slug, 'reference' => $reference, 'token' => $token])
                ->with('error', $rescheduleReason ?: 'This appointment cannot be rescheduled.');
        }

        $dates = $this->availabilityService->getAvailableDates(14, $tenant);
        $selectedDate = $request->get('date', $dates[0]['value'] ?? Carbon::today()->toDateString());
        $availableSlots = $this->availabilityService->getAvailableSlots(
            $tenant,
            $appointment->branch,
            $appointment->service,
            $appointment->staff_id,
            $selectedDate
        );

        return view('booking.reschedule', compact('tenant', 'appointment', 'token', 'dates', 'selectedDate', 'availableSlots'));
    }

    /**
     * Submit Guest Reschedule
     */
    public function guestReschedule(Request $request, string $slug, string $reference): RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);

        $appointment = Appointment::query()
            ->where('tenant_id', $tenant->id)
            ->where('booking_reference', $reference)
            ->with(['service', 'branch', 'staff'])
            ->firstOrFail();

        $token = $request->input('token', $request->session()->get('booking.manage_' . $reference));
        if (! $token || ! hash_equals((string) $appointment->token, (string) $token)) {
            abort(403, 'Unauthorized rescheduling access.');
        }

        if (! $appointment->isReschedulable($rescheduleReason)) {
            return redirect()->route('booking.manage', ['tenant' => $slug, 'reference' => $reference, 'token' => $token])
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

        if ($newDate === Carbon::today($tenantTz)->toDateString() && $newStart <= Carbon::now($tenantTz)->format('H:i')) {
            return back()->with('error', 'Selected time has already passed. Please choose a future time slot.');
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
                        throw new \RuntimeException('The selected slot is no longer available. Please select another slot.');
                    }

                    $oldDate = $appointment->date;
                    $oldTime = $appointment->start_time;

                    $appointment->update([
                        'date' => $newDate,
                        'start_time' => $newStart,
                        'end_time' => $newEnd,
                        'status' => 'pending',
                    ]);

                    $this->logAudit('guest_rescheduled_appointment', $appointment, [
                        'tenant_id' => $tenant->id,
                        'booking_reference' => $appointment->booking_reference,
                        'from' => ['date' => $oldDate, 'start_time' => $oldTime],
                        'to' => ['date' => $newDate, 'start_time' => $newStart],
                    ], 'appointment_management');
                });
            });
        } catch (LockTimeoutException $e) {
            return back()->with('error', 'This time slot is currently being processed by another customer. Please try again in a moment.');
        } catch (QueryException $e) {
            return back()->with('error', 'The selected slot is no longer available. Please select another slot.');
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('booking.manage', ['tenant' => $slug, 'reference' => $reference, 'token' => $token])
            ->with('success', 'Your appointment has been rescheduled successfully.');
    }

    /**
     * Generate iCalendar (.ics) format file for customer calendar import (IDOR protected)
     */
    public function downloadCalendar(Request $request, string $slug, string $reference): Response
    {
        $tenant = $this->resolveTenant($slug);

        $appointment = Appointment::query()
            ->where('tenant_id', $tenant->id)
            ->where('booking_reference', $reference)
            ->with(['service', 'branch', 'staff'])
            ->firstOrFail();

        $token = $request->query('token', $request->session()->get('booking.manage_' . $reference));
        $sessionToken = $request->session()->get('booking.last_confirmed_token');
        $currentUser = Auth::user();

        $isAuthorized = false;
        if (! empty($token) && hash_equals((string) $appointment->token, (string) $token)) {
            $isAuthorized = true;
        } elseif ($sessionToken && hash_equals((string) $appointment->token, (string) $sessionToken)) {
            $isAuthorized = true;
        } elseif ($currentUser && (int) $currentUser->tenant_id === (int) $tenant->id) {
            if ($currentUser->role === 'customer' && (int) $appointment->customer_id === (int) $currentUser->customer?->id) {
                $isAuthorized = true;
            } elseif (in_array($currentUser->role, ['manager', 'staff'], true)) {
                $isAuthorized = true;
            }
        }

        if (! $isAuthorized) {
            abort(403, 'Unauthorized calendar download access.');
        }

        $dateFormatted = Carbon::parse($appointment->date)->format('Ymd');
        $startFormatted = str_replace(':', '', substr(is_object($appointment->start_time) ? $appointment->start_time->format('H:i:s') : (string) $appointment->start_time, 0, 5)) . '00';
        $endFormatted = str_replace(':', '', substr(is_object($appointment->end_time) ? $appointment->end_time->format('H:i:s') : (string) $appointment->end_time, 0, 5)) . '00';

        $dtStart = "{$dateFormatted}T{$startFormatted}";
        $dtEnd = "{$dateFormatted}T{$endFormatted}";
        $summary = "{$appointment->service->name} at {$tenant->name}";
        $description = "Barbershop: {$tenant->name}\\nService: {$appointment->service->name}\\nStaff: " . ($appointment->staff?->name ?? 'Staff') . "\\nReference: {$appointment->booking_reference}";
        $location = $appointment->branch ? ($appointment->branch->name . ', ' . ($appointment->branch->address ?? '')) : $tenant->name;

        $ics = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Trimly//Booking System//EN\r\nBEGIN:VEVENT\r\nUID:{$appointment->booking_reference}@trimly.app\r\nDTSTAMP:" . gmdate('Ymd\THis\Z') . "\r\nDTSTART:{$dtStart}\r\nDTEND:{$dtEnd}\r\nSUMMARY:{$summary}\r\nDESCRIPTION:{$description}\r\nLOCATION:{$location}\r\nSTATUS:CONFIRMED\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="appointment-' . $appointment->booking_reference . '.ics"',
        ]);
    }

    /**
     * Customer / Guest Join Waitlist
     */
    public function joinWaitlist(Request $request, string $slug): RedirectResponse
    {
        $tenant = $this->resolveTenant($slug);

        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'staff_id' => ['nullable', 'integer', 'exists:users,id'],
            'preferred_date' => ['required', 'date', 'after_or_equal:today'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:50'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $branch = Branch::query()
            ->where('tenant_id', $tenant->id)
            ->where('id', $validated['branch_id'])
            ->where('is_active', true)
            ->firstOrFail();

        $service = Service::query()
            ->where('tenant_id', $tenant->id)
            ->where('id', $validated['service_id'])
            ->where('status', 'active')
            ->firstOrFail();

        $currentUser = Auth::user();
        $customerUserId = null;
        if ($currentUser && $currentUser->role === 'customer' && (int) $currentUser->tenant_id === (int) $tenant->id) {
            $customerUserId = $currentUser->id;
        }

        $customer = Customer::query()
            ->where('tenant_id', $tenant->id)
            ->where(function ($q) use ($validated) {
                $q->where('phone', $validated['customer_phone']);
                if (! empty($validated['customer_email'])) {
                    $q->orWhere('email', $validated['customer_email']);
                }
            })
            ->first();

        if (! $customer) {
            $customer = Customer::create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'user_id' => $customerUserId,
                'name' => $validated['customer_name'],
                'phone' => $validated['customer_phone'],
                'email' => $validated['customer_email'] ?? null,
                'status' => 'active',
            ]);
        }

        $existing = WaitlistEntry::query()
            ->where('tenant_id', $tenant->id)
            ->where('customer_id', $customer->id)
            ->where('service_id', $service->id)
            ->where('preferred_date', $validated['preferred_date'])
            ->first();

        if ($existing) {
            if ($existing->status === 'cancelled') {
                $existing->update([
                    'status' => 'pending',
                    'notes' => $validated['notes'] ?? null,
                ]);
            } else {
                return back()->with('error', 'You are already on the waitlist for this service and date.');
            }
        } else {
            WaitlistEntry::create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'customer_id' => $customer->id,
                'service_id' => $service->id,
                'staff_id' => $validated['staff_id'] ?? null,
                'preferred_date' => $validated['preferred_date'],
                'status' => 'pending',
                'notes' => $validated['notes'] ?? null,
            ]);
        }

        $this->logAudit('customer_joined_waitlist', null, [
            'tenant_id' => $tenant->id,
            'customer_name' => $customer->name,
            'preferred_date' => $validated['preferred_date'],
        ], 'appointment_management');

        try {
            NotificationService::notifyTenant(
                $tenant->id,
                'New Customer on Waitlist',
                "Customer {$customer->name} joined waitlist for {$service->name} on {$validated['preferred_date']}.",
                'appointment',
                \App\Services\TenantDomainService::workspaceUrl('/workspace/appointments', $request)
            );
        } catch (\Throwable $e) {
            // Notifications failure does not block user
        }

        return back()->with('success', "You have been added to the waitlist for " . Carbon::parse($validated['preferred_date'])->format('M j, Y') . ". We'll contact you if an opening becomes available!");
    }
}
