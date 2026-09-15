<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ServiceUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $service = $this->route('service');

        if (! $user || ! $user->tenant_id || ! $service) {
            return false;
        }

        if ((int) $user->tenant_id !== (int) $service->tenant_id) {
            return false;
        }

        return in_array($user->role, ['manager'], true);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:480'],
            'price_cents' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'string', 'in:active,inactive'],
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->where('tenant_id', auth()->user()?->tenant_id)],
        ];
    }
}
