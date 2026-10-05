<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessHour;
use App\Models\Branch;
use App\Traits\Auditable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BusinessHourController extends Controller
{
    use Auditable;

    public function index(): View
    {
        $tenantId = auth()->user()->tenant_id;

        $branches = Branch::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->get();

        $selectedBranchId = request('branch_id', $branches->first()?->id);

        $hours = BusinessHour::query()
            ->where('tenant_id', $tenantId)
            ->when($selectedBranchId, fn ($q, $branchId) => $q->where('branch_id', $branchId))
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
            ->get()
            ->keyBy('day_of_week');

        $days = [
            'monday' => 'Monday',
            'tuesday' => 'Tuesday',
            'wednesday' => 'Wednesday',
            'thursday' => 'Thursday',
            'friday' => 'Friday',
            'saturday' => 'Saturday',
            'sunday' => 'Sunday',
        ];

        return view('settings.business-hours', compact('branches', 'selectedBranchId', 'hours', 'days'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['nullable', 'exists:branches,id'],
            'hours' => ['required', 'array'],
            'hours.*.day_of_week' => ['required', 'string', 'in:monday,tuesday,wednesday,thursday,friday,saturday,sunday'],
            'hours.*.is_closed' => ['required', 'boolean'],
            'hours.*.open_time' => ['nullable', 'date_format:H:i'],
            'hours.*.close_time' => ['nullable', 'date_format:H:i', 'after:open_time'],
        ]);

        $tenantId = auth()->user()->tenant_id;
        $branchId = $validated['branch_id'] ?? null;

        foreach ($validated['hours'] as $hour) {
            BusinessHour::updateOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'day_of_week' => $hour['day_of_week'],
                ],
                [
                    'is_closed' => (bool) $hour['is_closed'],
                    'open_time' => !empty($hour['open_time']) ? $hour['open_time'] : null,
                    'close_time' => !empty($hour['close_time']) ? $hour['close_time'] : null,
                ]
            );
        }

        $this->logAudit('business_hours_updated', null, ['branch_id' => $branchId, 'days' => array_column($validated['hours'], 'day_of_week')], 'settings_and_configuration');

        $redirectUrl = $request->input('_redirect');
        if (! $redirectUrl) {
            if (request()->is('workspace/*')) {
                $redirectUrl = url('/workspace/settings/business-hours');
            } else {
                $redirectUrl = route('settings.business-hours.index');
            }
        }

        return redirect($redirectUrl)
            ->with('success', 'Business hours saved successfully.');
    }
}
