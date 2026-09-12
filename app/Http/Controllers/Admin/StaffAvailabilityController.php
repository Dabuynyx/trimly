<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StaffAvailability;
use App\Models\User;
use App\Traits\Auditable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffAvailabilityController extends Controller
{
    use Auditable;

    public function index(Request $request, User $staff): View
    {
        $this->authorize('viewStaff', $staff);

        $tenantId = auth()->user()->tenant_id;

        $availability = StaffAvailability::query()
            ->where('tenant_id', $tenantId)
            ->where('user_id', $staff->id)
            ->orderByRaw("
                CASE day_of_week
                    WHEN 'monday' THEN 1
                    WHEN 'tuesday' THEN 2
                    WHEN 'wednesday' THEN 3
                    WHEN 'thursday' THEN 4
                    WHEN 'friday' THEN 5
                    WHEN 'saturday' THEN 6
                    WHEN 'sunday' THEN 7
                END
            ")
            ->get();

        $days = [
            'monday' => 'Monday',
            'tuesday' => 'Tuesday',
            'wednesday' => 'Wednesday',
            'thursday' => 'Thursday',
            'friday' => 'Friday',
            'saturday' => 'Saturday',
            'sunday' => 'Sunday',
        ];

        $branches = \App\Models\Branch::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->get();

        return view('availability.index', compact('staff', 'availability', 'days', 'branches'));
    }

    public function store(Request $request, User $staff): RedirectResponse
    {
        $this->authorize('updateStaff', $staff);

        $tenantId = auth()->user()->tenant_id;

        abort_unless((int) $staff->tenant_id === (int) $tenantId, 403, 'Unauthorized staff member access.');

        $validated = $request->validate([
            'day_of_week' => ['required', 'string', 'in:monday,tuesday,wednesday,thursday,friday,saturday,sunday'],
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->where('tenant_id', $tenantId)],
            'is_working' => ['required', 'boolean'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
        ]);

        $availability = StaffAvailability::updateOrCreate(
            [
                'tenant_id' => $tenantId,
                'user_id' => $staff->id,
                'branch_id' => $validated['branch_id'] ?? null,
                'day_of_week' => $validated['day_of_week'],
            ],
            [
                'is_working' => $validated['is_working'],
                'start_time' => $validated['is_working'] ? $validated['start_time'] : null,
                'end_time' => $validated['is_working'] ? $validated['end_time'] : null,
            ]
        );

        $this->logAudit('staff_availability_updated', $availability, ['staff_id' => $staff->id, 'day_of_week' => $validated['day_of_week']], 'user_management');

        return redirect()
            ->route('staff.availability.index', $staff)
            ->with('success', 'Availability updated successfully.');
    }

    public function destroy(Request $request, User $staff, StaffAvailability $availability): RedirectResponse
    {
        $this->authorize('updateStaff', $staff);

        $tenantId = auth()->user()->tenant_id;

        abort_if(
            (int) $availability->tenant_id !== (int) $tenantId ||
            (int) $availability->user_id !== (int) $staff->id ||
            (int) $staff->tenant_id !== (int) $tenantId,
            403,
            'Unauthorized availability record access.'
        );

        $this->logAudit('staff_availability_deleted', $availability, ['staff_id' => $staff->id, 'day_of_week' => $availability->day_of_week], 'user_management');

        $availability->delete();

        return redirect()
            ->route('staff.availability.index', $staff)
            ->with('success', 'Availability slot removed.');
    }
}