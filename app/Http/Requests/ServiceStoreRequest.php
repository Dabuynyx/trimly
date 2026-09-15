<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ServiceStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        // Only managers/admins can create services
        $role = $user->role ?? null;
        return in_array($role, ['manager', 'admin', 'tenant_admin', 'owner', 'superadmin'], true);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:480'],
            'price_cents' => ['required', 'integer', 'min:0'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->where('tenant_id', auth()->user()?->tenant_id)],
        ];
    }
}
