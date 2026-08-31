<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->tenant_id !== null && in_array($user->role, ['manager'], true);
    }

    public function view(User $user, Payment $payment): bool
    {
        return (int) $user->tenant_id === (int) $payment->tenant_id;
    }

    public function create(User $user): bool
    {
        return $user->tenant_id !== null && in_array($user->role, ['manager', 'staff'], true);
    }

    public function update(User $user, Payment $payment): bool
    {
        return (int) $user->tenant_id === (int) $payment->tenant_id && in_array($user->role, ['manager'], true);
    }

    public function delete(User $user, Payment $payment): bool
    {
        return (int) $user->tenant_id === (int) $payment->tenant_id && in_array($user->role, ['manager'], true);
    }
}
