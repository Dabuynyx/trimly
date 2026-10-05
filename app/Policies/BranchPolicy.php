<?php

namespace App\Policies;

use App\Models\Branch;
use App\Models\User;

class BranchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->tenant_id !== null;
    }

    public function view(User $user, Branch $branch): bool
    {
        return (int) $user->tenant_id === (int) $branch->tenant_id;
    }

    public function create(User $user): bool
    {
        return $user->tenant_id !== null && in_array($user->role, ['manager'], true);
    }

    public function update(User $user, Branch $branch): bool
    {
        return (int) $user->tenant_id === (int) $branch->tenant_id && in_array($user->role, ['manager'], true);
    }

    public function delete(User $user, Branch $branch): bool
    {
        return (int) $user->tenant_id === (int) $branch->tenant_id && in_array($user->role, ['manager'], true);
    }

    public function restore(User $user, Branch $branch): bool
    {
        return (int) $user->tenant_id === (int) $branch->tenant_id && in_array($user->role, ['manager'], true);
    }

    public function forceDelete(User $user, Branch $branch): bool
    {
        return (int) $user->tenant_id === (int) $branch->tenant_id && in_array($user->role, ['manager'], true);
    }

    public function toggle(User $user, Branch $branch): bool
    {
        return (int) $user->tenant_id === (int) $branch->tenant_id && in_array($user->role, ['manager'], true);
    }
}
