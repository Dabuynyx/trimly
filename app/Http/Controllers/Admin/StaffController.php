<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StaffStoreRequest;
use App\Http\Requests\StaffUpdateRequest;
use App\Models\User;
use App\Traits\Auditable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffController extends Controller
{
    use Auditable;

    public function index(Request $request): View
    {
        $user = $request->user();

        $query = User::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('id', '!=', $user->id)
            ->with('branch');

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('email', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        $staff = $query->latest()->paginate(20);

        return view('staff.index', compact('staff'));
    }

    public function create(): View
    {
        $this->authorize('createStaff', User::class);

        $branches = \App\Models\Branch::query()
            ->where('tenant_id', auth()->user()->tenant_id)
            ->where('is_active', true)
            ->get();

        return view('staff.create', compact('branches'));
    }

    public function store(StaffStoreRequest $request): RedirectResponse
    {
        $this->authorize('createStaff', User::class);

        $user = auth()->user();

        $staff = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password,
            'tenant_id' => $user->tenant_id,
            'branch_id' => $request->branch_id,
            'role' => $request->role,
            'is_active' => true,
        ]);

        $this->logAudit('staff_created', $staff, ['name' => $staff->name, 'role' => $staff->role]);

        return redirect()
            ->route('staff.index')
            ->with('success', 'Team member added successfully.');
    }

    public function edit(User $staff): View
    {
        $this->authorize('updateStaff', $staff);

        $branches = \App\Models\Branch::query()
            ->where('tenant_id', auth()->user()->tenant_id)
            ->where('is_active', true)
            ->get();

        return view('staff.edit', compact('staff', 'branches'));
    }

    public function update(StaffUpdateRequest $request, User $staff): RedirectResponse
    {
        $this->authorize('updateStaff', $staff);

        $data = $request->validated();

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $staff->update($data);

        $this->logAudit('staff_updated', $staff, ['name' => $staff->name, 'role' => $staff->role]);

        return redirect()
            ->route('staff.index')
            ->with('success', 'Team member updated successfully.');
    }

    public function destroy(User $staff): RedirectResponse
    {
        $this->authorize('deleteStaff', $staff);

        $this->logAudit('staff_deleted', $staff, ['name' => $staff->name]);

        $staff->delete();

        return redirect()
            ->route('staff.index')
            ->with('success', 'Team member removed successfully.');
    }

    public function toggle(User $staff): RedirectResponse
    {
        $this->authorize('updateStaff', $staff);

        $staff->update([
            'is_active' => ! $staff->is_active,
        ]);

        $this->logAudit('staff_toggled', $staff, ['is_active' => $staff->is_active]);

        return back()->with(
            'success',
            $staff->is_active ? 'Team member activated.' : 'Team member deactivated.'
        );
    }
}
