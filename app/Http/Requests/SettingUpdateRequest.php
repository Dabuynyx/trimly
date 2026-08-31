<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SettingUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'workspace_name' => ['nullable', 'string', 'max:255'],
            'workspace_email' => ['nullable', 'email', 'max:255'],
            'workspace_phone' => ['nullable', 'string', 'max:50'],
            'timezone' => ['nullable', 'string', 'max:100'],
            'default_branch_id' => ['nullable', 'exists:branches,id'],
        ];
    }
}
