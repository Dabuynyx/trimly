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
     * Get available booking dates for tenant (e.g. next 14 days).
     */
    public function getAvailableDates(int $days = 14): array
    {
        $dates = [];
        $today = Carbon::today();

        for ($i = 0; $i < $days; $i++) {
            $d = $today->copy()->addDays($i);
            $dates[] = [
                'value' => $d->toDateString(),
                'label' => $i === 0 ? 'Today (' . $d->format('M j') . ')' : ($i === 1 ? 'Tomorrow (' . $d->format('M j') . ')' : $d->format('D, M j')),
                'is_today' => $i === 0,
            ];
        }

        return $dates;
    }

    /**
     * Calculate available time slots for a specific date, branch, service, and optional staff member.
     */
    public function getAvailableSlots(Tenant $tenant, Branch $branch, Service $service, ?int $staffId, string $date): array
    {
        $targetDate = Carbon::parse($date)->startOfDay();
        $today = Carbon::today();

        if ($targetDate->isBefore($today)) {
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
            ->whereIn('status', ['pending', 'confirmed'])
            ->get(['start_time', 'end_time', 'staff_id']);

        // 5. Generate Candidate Slots
        $slots = [];
        $current = $branchOpen->copy();
        $isToday = $targetDate->isSameDay($today);
        $currentTimeStr = Carbon::now()->format('H:i');

        while ($current->copy()->addMinutes($duration) <= $branchClose) {
            $slotStart = $current->format('H:i');
            $slotEnd = $current->copy()->addMinutes($duration)->format('H:i');

            // Skip past slots if target date is today
            if ($isToday && $slotStart <= $currentTimeStr) {
                $current->addMinutes(30);
                continue;
            }

            // Check if AT LEAST ONE eligible staff member is available for this slot
            $availableStaff = $this->findStaffForSlot(
                $staffMembers,
                $staffAvailabilities,
                $bookedAppointments,
                $slotStart,
                $slotEnd,
                $branchOpen->format('H:i'),
                $branchClose->format('H:i')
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
        string $defaultClose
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

            // Check appointment collisions
            $hasConflict = $bookedAppointments->contains(function ($apt) use ($staff, $slotStart, $slotEnd) {
                if ((int) $apt->staff_id !== (int) $staff->id) {
                    return false;
                }

                $aptStart = is_object($apt->start_time) ? $apt->start_time->format('H:i') : substr((string) $apt->start_time, 0, 5);
                $aptEnd = is_object($apt->end_time) ? $apt->end_time->format('H:i') : substr((string) $apt->end_time, 0, 5);

                return $aptStart < $slotEnd && $aptEnd > $slotStart;
            });

            if (! $hasConflict) {
                return $staff;
            }
        }

        return null;
    }
}
