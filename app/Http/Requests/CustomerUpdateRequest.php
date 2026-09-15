<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $customer = $this->route('customer');

        if (! $user || ! $user->tenant_id || ! $customer) {
            return false;
        }

        if ((int) $user->tenant_id !== (int) $customer->tenant_id) {
            return false;
        }

        if (! in_array($user->role, ['manager', 'staff'], true)) {
            return false;
        }

        if ($user->role === 'staff' && $user->branch_id && $customer->branch_id && (int) $user->branch_id !== (int) $customer->branch_id) {
            return false;
        }

        return true;
    }

    public function rules(): array
    {
        $user = $this->user();
        $branchRules = ['nullable', Rule::exists('branches', 'id')->where('tenant_id', $user?->tenant_id)];
        if ($user && $user->role === 'staff' && $user->branch_id) {
            $branchRules[] = Rule::in([null, '', $user->branch_id, (string) $user->branch_id]);
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'string', 'in:active,archived'],
            'branch_id' => $branchRules,
        ];
    }
}
