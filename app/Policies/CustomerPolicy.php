<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->tenant_id !== null && in_array($user->role, ['manager', 'staff'], true);
    }

    public function view(User $user, Customer $customer): bool
    {
        return (int) $user->tenant_id === (int) $customer->tenant_id && in_array($user->role, ['manager', 'staff'], true);
    }

    public function create(User $user): bool
    {
        return $user->tenant_id !== null && in_array($user->role, ['manager', 'staff'], true);
    }

    public function update(User $user, Customer $customer): bool
    {
        if ((int) $user->tenant_id !== (int) $customer->tenant_id || ! in_array($user->role, ['manager', 'staff'], true)) {
            return false;
        }

        if ($user->role === 'staff' && $user->branch_id && $customer->branch_id && (int) $user->branch_id !== (int) $customer->branch_id) {
            return false;
        }

        return true;
    }

    public function delete(User $user, Customer $customer): bool
    {
        return (int) $user->tenant_id === (int) $customer->tenant_id && in_array($user->role, ['manager'], true);
    }

    public function restore(User $user, Customer $customer): bool
    {
        return (int) $user->tenant_id === (int) $customer->tenant_id && in_array($user->role, ['manager'], true);
    }
}
