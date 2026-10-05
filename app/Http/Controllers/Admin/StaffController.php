<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StaffStoreRequest;
use App\Http\Requests\StaffUpdateRequest;
use App\Models\User;
use App\Traits\Auditable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;

class StaffController extends Controller
{
    use Auditable;

    public function index(Request $request): View
    {
        $user = $request->user();
        $tenantId = $user->tenant_id;

        $tab = $request->query('tab', 'active');
        $isArchived = $tab === 'archived';

        $activeCount = User::query()
            ->where('tenant_id', $tenantId)
            ->where('id', '!=', $user->id)
            ->whereIn('role', ['staff', 'manager'])
            ->count();

        $archivedCount = User::onlyTrashed()
            ->where('tenant_id', $tenantId)
            ->where('id', '!=', $user->id)
            ->whereIn('role', ['staff', 'manager'])
            ->count();

        $query = User::query()
            ->where('tenant_id', $tenantId)
            ->where('id', '!=', $user->id)
            ->whereIn('role', ['staff', 'manager'])
            ->with('branch');

        if ($isArchived) {
            $query->onlyTrashed();
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('email', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        $staff = $query->latest($isArchived ? 'deleted_at' : 'created_at')->paginate(20)->withQueryString();

        $branches = \App\Models\Branch::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->get();

        return view('staff.index', compact('staff', 'branches', 'activeCount', 'archivedCount', 'isArchived', 'tab'));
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
            'vault_secret' => Crypt::encryptString($request->password),
            'credential_type' => 'vault_managed',
            'password_changed_at' => now(),
            'tenant_id' => $user->tenant_id,
            'branch_id' => $request->branch_id,
            'role' => $request->role,
            'is_active' => true,
        ]);

        $this->handleAvatarUpload($request, $staff);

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
        } else {
            $data['vault_secret'] = Crypt::encryptString($data['password']);
            $data['credential_type'] = 'vault_managed';
            $data['password_changed_at'] = now();
        }

        unset($data['avatar'], $data['avatar_cropped'], $data['remove_avatar']);

        $old = $staff->only(['name', 'email', 'role', 'branch_id', 'is_active']);

        $staff->update($data);

        $this->handleAvatarUpload($request, $staff);

        $this->logAudit('staff_updated', $staff, [
            'name' => $staff->name,
            'role' => $staff->role,
            'before' => $old,
            'after' => $staff->only(['name', 'email', 'role', 'branch_id', 'is_active']),
        ]);

        return redirect()
            ->route('staff.index')
            ->with('success', 'Team member updated successfully.');
    }

    /**
     * Process avatar upload, cropped avatar, or removal for a staff member.
     */
    protected function handleAvatarUpload(Request $request, User $staff): void
    {
        // 1. Explicit removal
        if ($request->boolean('remove_avatar')) {
            if ($staff->avatar_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($staff->avatar_path)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($staff->avatar_path);
            }
            $staff->update(['avatar_path' => null]);
            return;
        }

        // 2. Cropped avatar (Data URL / Base64 from canvas crop)
        $croppedData = $request->input('avatar_cropped');
        if (! empty($croppedData) && str_starts_with($croppedData, 'data:image/')) {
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

                    $filename = 'avatars/staff_' . $staff->id . '_' . time() . '_' . \Illuminate\Support\Str::random(8) . '.' . $ext;

                    if ($staff->avatar_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($staff->avatar_path)) {
                        \Illuminate\Support\Facades\Storage::disk('public')->delete($staff->avatar_path);
                    }

                    \Illuminate\Support\Facades\Storage::disk('public')->put($filename, $rawImage);
                    $staff->update(['avatar_path' => $filename]);
                    return;
                }
            }
        }

        // 3. Regular file upload
        if ($request->hasFile('avatar')) {
            if ($staff->avatar_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($staff->avatar_path)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($staff->avatar_path);
            }

            $path = $request->file('avatar')->store('avatars', 'public');
            $staff->update(['avatar_path' => $path]);
        }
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

    public function restore(Request $request, User $staff): RedirectResponse
    {
        $this->authorize('restoreStaff', $staff);

        $staff->restore();

        $this->logAudit('staff_restored', $staff, ['name' => $staff->name]);

        $returnTo = $request->query('return_to');
        if ($returnTo && str_starts_with($returnTo, '/')) {
            return redirect($returnTo)->with('success', 'Team member restored successfully.');
        }

        return redirect()
            ->route('staff.index', ['tab' => 'archived'])
            ->with('success', 'Team member restored successfully.');
    }

    public function forceDestroy(Request $request, User $staff): RedirectResponse
    {
        $this->authorize('deleteStaff', $staff);

        $this->logAudit('staff_force_deleted', $staff, ['name' => $staff->name]);

        $staff->forceDelete();

        $tab = $request->query('tab');
        $returnTo = $request->query('return_to');
        if ($returnTo && str_starts_with($returnTo, '/')) {
            return redirect($returnTo)->with('success', 'Team member deleted permanently.');
        }

        return redirect()
            ->route('staff.index', $tab ? ['tab' => $tab] : [])
            ->with('success', 'Team member deleted permanently.');
    }
}
