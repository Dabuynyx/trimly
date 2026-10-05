<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\BusinessHour;
use App\Models\Service;
use App\Models\StaffAvailability;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class BookingAvailabilityService
{
    /**
     * Get available booking dates for tenant (e.g. next N days, up to max booking horizon).
     */
    public function getAvailableDates(int $days = 14, ?Tenant $tenant = null, ?string $timezone = null): array
    {
        if ($tenant) {
            $maxFutureDays = (int) $tenant->getSetting('booking_max_future_days', 30);
            $allowSameDay = (bool) $tenant->getSetting('booking_allow_same_day', true);
            $days = min($days, $maxFutureDays);
        } else {
            $allowSameDay = true;
        }

        $validTz = $timezone && in_array($timezone, \DateTimeZone::listIdentifiers(), true) ? $timezone : null;
        $dates = [];
        $today = $validTz ? Carbon::today($validTz) : Carbon::today();
        $startOffset = $allowSameDay ? 0 : 1;

        for ($i = $startOffset; $i < ($days + $startOffset); $i++) {
            $d = $today->copy()->addDays($i);
            $dates[] = [
                'value' => $d->toDateString(),
                'label' => $i === 0 ? 'Today (' . $d->format('M j') . ')' : ($i === 1 ? 'Tomorrow (' . $d->format('M j') . ')' : $d->format('D, M j')),
                'day_name' => $i === 0 ? 'Today' : ($i === 1 ? 'Tomorrow' : $d->format('D')),
                'day_number' => $d->format('j'),
                'month_name' => $d->format('M'),
                'is_today' => $i === 0,
            ];
        }

        return $dates;
    }

    /**
     * Calculate available time slots for a specific date, branch, service, and optional staff member.
     */
    public function getAvailableSlots(Tenant $tenant, Branch $branch, Service $service, ?int $staffId, string $date, ?string $timezone = null): array
    {
        $validTz = $timezone && in_array($timezone, \DateTimeZone::listIdentifiers(), true) ? $timezone : null;
        if (! $validTz) {
            $tenantTz = $tenant->getSetting('timezone');
            if ($tenantTz && in_array($tenantTz, \DateTimeZone::listIdentifiers(), true)) {
                $validTz = $tenantTz;
            }
        }

        $targetDate = $validTz ? Carbon::parse($date, $validTz)->startOfDay() : Carbon::parse($date)->startOfDay();
        $today = $validTz ? Carbon::today($validTz) : Carbon::today();

        if ($targetDate->isBefore($today)) {
            return [];
        }

        // Enforce same-day policy
        $allowSameDay = (bool) $tenant->getSetting('booking_allow_same_day', true);
        if ($targetDate->isSameDay($today) && ! $allowSameDay) {
            return [];
        }

        // Enforce max future days policy
        $maxFutureDays = (int) $tenant->getSetting('booking_max_future_days', 30);
        if ($today->diffInDays($targetDate, false) > $maxFutureDays) {
            return [];
        }

        $dayOfWeekString = strtolower($targetDate->format('l'));
        $dayOfWeekInt = $targetDate->dayOfWeek; // 0 = Sunday, 1 = Monday, etc.

        // 1. Resolve Branch Business Hours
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
            ->orderByRaw('branch_id IS NULL ASC') // specific branch hours first
            ->first();

        if (! $businessHour || $businessHour->is_closed || ! $businessHour->open_time || ! $businessHour->close_time) {
            return [];
        }

        $openTimeStr = is_object($businessHour->open_time) ? $businessHour->open_time->format('H:i') : substr((string) $businessHour->open_time, 0, 5);
        $closeTimeStr = is_object($businessHour->close_time) ? $businessHour->close_time->format('H:i') : substr((string) $businessHour->close_time, 0, 5);

        $branchOpen = Carbon::createFromFormat('H:i', $openTimeStr);
        $branchClose = Carbon::createFromFormat('H:i', $closeTimeStr);
        $duration = (int) max(15, $service->duration_minutes);
        $bufferMinutes = (int) $tenant->getSetting('booking_buffer_minutes', 0);
        $leadTimeSetting = $tenant->getSetting('booking_lead_time_minutes');
        $leadTimeMinutes = $leadTimeSetting !== null ? (int) $leadTimeSetting : 0;

        // 2. Resolve Eligible Staff
        $staffQuery = User::query()
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->whereIn('role', ['staff', 'manager'])
            ->where(function ($q) use ($branch) {
                $q->where('branch_id', $branch->id)
                  ->orWhereNull('branch_id');
            });

        if ($staffId) {
            $staffQuery->where('id', $staffId);
        }

        $staffMembers = $staffQuery->get();

        if ($staffMembers->isEmpty()) {
            return [];
        }

        // 3. Load Staff Availabilities for the target day
        $staffAvailabilities = StaffAvailability::query()
            ->where('tenant_id', $tenant->id)
            ->whereIn('user_id', $staffMembers->pluck('id'))
            ->where(function ($q) use ($dayOfWeekString, $dayOfWeekInt) {
                $q->where('day_of_week', $dayOfWeekString)
                  ->orWhere('day_of_week', (string) $dayOfWeekInt);
            })
            ->get()
            ->keyBy('user_id');

        // 4. Load Existing Bookings for this date
        $bookedAppointments = Appointment::query()
            ->where('tenant_id', $tenant->id)
            ->where('date', $date)
            ->whereIn('status', ['pending', 'confirmed', 'rescheduled', 'checked_in'])
            ->get(['start_time', 'end_time', 'staff_id']);

        // 5. Generate Candidate Slots
        $slots = [];
        $current = $branchOpen->copy();
        $isToday = $targetDate->isSameDay($today);
        $now = $validTz ? Carbon::now($validTz) : Carbon::now();
        $cutoffTime = $leadTimeMinutes > 0 ? $now->copy()->addMinutes($leadTimeMinutes) : $now;

        while ($current->copy()->addMinutes($duration) <= $branchClose) {
            $slotStart = $current->format('H:i');
            $slotEnd = $current->copy()->addMinutes($duration)->format('H:i');

            // Skip past slots or slots violating lead time if target date is today
            if ($isToday) {
                $slotDateTime = $validTz
                    ? Carbon::createFromFormat('Y-m-d H:i', $targetDate->format('Y-m-d') . ' ' . $slotStart, $validTz)
                    : Carbon::createFromFormat('H:i', $slotStart);
                if ($slotDateTime <= $cutoffTime || $slotDateTime <= $now) {
                    $current->addMinutes(30);
                    continue;
                }
            }

            // Check if AT LEAST ONE eligible staff member is available for this slot (considering buffer)
            $availableStaff = $this->findStaffForSlot(
                $staffMembers,
                $staffAvailabilities,
                $bookedAppointments,
                $slotStart,
                $slotEnd,
                $branchOpen->format('H:i'),
                $branchClose->format('H:i'),
                $bufferMinutes
            );

            if ($availableStaff !== null) {
                $slots[] = [
                    'start' => $slotStart,
                    'end' => $slotEnd,
                    'available_staff_id' => $availableStaff->id,
                    'available_staff_name' => $availableStaff->name,
                ];
            }

            $current->addMinutes(30);
        }

        return $slots;
    }

    /**
     * Find a staff member who is free and working during the given slot window.
     */
    public function findStaffForSlot(
        Collection $staffMembers,
        Collection $staffAvailabilities,
        Collection $bookedAppointments,
        string $slotStart,
        string $slotEnd,
        string $defaultOpen,
        string $defaultClose,
        int $bufferMinutes = 0
    ): ?User {
        foreach ($staffMembers as $staff) {
            $availability = $staffAvailabilities->get($staff->id);

            if ($availability) {
                if (! $availability->is_working) {
                    continue;
                }

                $staffStart = $availability->start_time ? (is_object($availability->start_time) ? $availability->start_time->format('H:i') : substr((string) $availability->start_time, 0, 5)) : $defaultOpen;
                $staffEnd = $availability->end_time ? (is_object($availability->end_time) ? $availability->end_time->format('H:i') : substr((string) $availability->end_time, 0, 5)) : $defaultClose;

                if ($slotStart < $staffStart || $slotEnd > $staffEnd) {
                    continue;
                }
            }

            // Check appointment collisions including buffer padding
            $hasConflict = $bookedAppointments->contains(function ($apt) use ($staff, $slotStart, $slotEnd, $bufferMinutes) {
                if ((int) $apt->staff_id !== (int) $staff->id) {
                    return false;
                }

                $aptStart = is_object($apt->start_time) ? $apt->start_time->format('H:i') : substr((string) $apt->start_time, 0, 5);
                $aptEnd = is_object($apt->end_time) ? $apt->end_time->format('H:i') : substr((string) $apt->end_time, 0, 5);

                // If buffer is configured, pad existing appointment end
                if ($bufferMinutes > 0) {
                    $aptEndBuffered = Carbon::createFromFormat('H:i', $aptEnd)->addMinutes($bufferMinutes)->format('H:i');
                } else {
                    $aptEndBuffered = $aptEnd;
                }

                return $aptStart < $slotEnd && $aptEndBuffered > $slotStart;
            });

            if (! $hasConflict) {
                return $staff;
            }
        }

        return null;
    }
}
