<?php

namespace App\Http\Requests\Platform;

use App\Services\FeatureCatalog;
use Illuminate\Foundation\Http\FormRequest;

class StoreClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:tenants,slug', new \App\Rules\NotReservedSlug()],
            'domain' => ['nullable', 'string', 'max:255', 'unique:tenants,domain', 'regex:/^(?!:\/\/)([a-zA-Z0-9-_]+\.)+[a-zA-Z]{2,}$/'],
            'manager_name' => ['required', 'string', 'max:255'],
            'manager_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'manager_password' => ['required', 'string', 'min:8', 'confirmed'],
            'branch_name' => ['required', 'string', 'max:255'],
            'branch_address' => ['nullable', 'string', 'max:500'],
            'branch_phone' => ['nullable', 'string', 'max:50'],
            'timezone' => ['required', 'string', 'max:100'],
            'brand_name' => ['nullable', 'string', 'max:255'],
            'primary_color' => ['nullable', 'string', 'max:7'],
            'secondary_color' => ['nullable', 'string', 'max:7'],
            'features' => ['required', 'array'],
            'features.*' => ['string', FeatureCatalog::validationRule()],
        ];
    }
}
