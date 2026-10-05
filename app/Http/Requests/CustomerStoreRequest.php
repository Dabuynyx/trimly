<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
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
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('customers', 'email')->where(fn ($q) => $q->where('tenant_id', $user?->tenant_id)->whereNull('deleted_at')),
            ],
            'phone' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('customers', 'phone')->where(fn ($q) => $q->where('tenant_id', $user?->tenant_id)->whereNull('deleted_at')),
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', 'string', 'in:active,archived'],
            'branch_id' => $branchRules,
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'This email is already registered.',
            'phone.unique' => 'This phone number is already registered.',
        ];
    }
}
