<?php

namespace App\Http\Controllers;

use App\Http\Requests\BranchStoreRequest;
use App\Http\Requests\BranchUpdateRequest;
use App\Models\Branch;
use App\Traits\Auditable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BranchController extends Controller
{
    use Auditable;

    public function index(Request $request): View
    {
        $tenantId = auth()->user()->tenant_id;
        $tab = $request->query('tab', 'active');
        $isArchived = $tab === 'archived';

        $activeCount = Branch::query()
            ->where('tenant_id', $tenantId)
            ->count();

        $archivedCount = Branch::onlyTrashed()
            ->where('tenant_id', $tenantId)
            ->count();

        $query = Branch::query()
            ->where('tenant_id', $tenantId);

        if ($isArchived) {
            $query->onlyTrashed();
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('address', 'like', '%' . $search . '%')
                  ->orWhere('phone', 'like', '%' . $search . '%');
            });
        }

        $branches = $query->latest($isArchived ? 'deleted_at' : 'created_at')
            ->paginate(10)
            ->withQueryString();

        return view('branches.index', compact('branches', 'activeCount', 'archivedCount', 'isArchived', 'tab'));
    }

    public function create(): View
    {
        $this->authorize('createBranch', Branch::class);

        return view('branches.create');
    }

    public function store(BranchStoreRequest $request): RedirectResponse
    {
        $user = auth()->user();

        $validated = $request->validated();

        $slug = Str::slug($validated['name']);

        $baseSlug = $slug;
        $counter = 2;

        while (
            Branch::withTrashed()
                ->where('tenant_id', $user->tenant_id)
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $baseSlug . '-' . $counter++;
        }

        $branch = Branch::create([
            'tenant_id' => $user->tenant_id,
            'name' => $validated['name'],
            'slug' => $slug,
            'address' => $validated['address'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'settings' => [],
            'is_active' => true,
        ]);

        $this->logAudit('branch_created', $branch, ['name' => $branch->name]);

        return redirect()
            ->route('branches.index')
            ->with('success', 'Branch created successfully.');
    }

    public function edit(Branch $branch): View
    {
        $this->authorize('updateBranch', $branch);

        return view('branches.edit', compact('branch'));
    }

    public function update(BranchUpdateRequest $request, Branch $branch): RedirectResponse
    {
        $this->authorize('updateBranch', $branch);

        $validated = $request->validated();

        $old = $branch->only(['name', 'address', 'phone']);

        $branch->update([
            'name' => $validated['name'],
            'address' => $validated['address'] ?? null,
            'phone' => $validated['phone'] ?? null,
        ]);

        $this->logAudit('branch_updated', $branch, [
            'name' => $branch->name,
            'before' => $old,
            'after' => $branch->only(['name', 'address', 'phone']),
        ]);

        return redirect()
            ->route('branches.index')
            ->with('success', 'Branch updated successfully.');
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        $this->authorize('deleteBranch', $branch);

        $this->logAudit('branch_deleted', $branch, ['name' => $branch->name]);

        $branch->delete();

        return redirect()
            ->route('branches.index')
            ->with('success', 'Branch deleted successfully.');
    }

    public function restore(Request $request, Branch $branch): RedirectResponse
    {
        $this->authorize('restoreBranch', $branch);

        $branch->restore();
        $branch->update(['is_active' => true]);

        $this->logAudit('branch_restored', $branch, ['name' => $branch->name]);

        $returnTo = $request->query('return_to');
        if ($returnTo && str_starts_with($returnTo, '/')) {
            return redirect($returnTo)->with('success', 'Branch restored successfully.');
        }

        return redirect()
            ->route('branches.index', ['tab' => 'archived'])
            ->with('success', 'Branch restored successfully.');
    }

    public function forceDestroy(Request $request, Branch $branch): RedirectResponse
    {
        $this->authorize('forceDeleteBranch', $branch);

        $this->logAudit('branch_force_deleted', $branch, ['name' => $branch->name]);

        $branch->forceDelete();

        $tab = $request->query('tab');
        $returnTo = $request->query('return_to');
        if ($returnTo && str_starts_with($returnTo, '/')) {
            return redirect($returnTo)->with('success', 'Branch deleted permanently.');
        }

        return redirect()
            ->route('branches.index', $tab ? ['tab' => $tab] : [])
            ->with('success', 'Branch deleted permanently.');
    }

    public function toggle(Branch $branch): RedirectResponse
    {
        $this->authorize('toggleBranch', $branch);

        $branch->update([
            'is_active' => ! $branch->is_active,
        ]);

        $this->logAudit('branch_toggled', $branch, ['is_active' => $branch->is_active]);

        return back()->with(
            'success',
            $branch->is_active ? 'Branch activated.' : 'Branch deactivated.'
        );
    }
}
