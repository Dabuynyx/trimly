<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class WebsiteSettingUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('custom_domain')) {
            $domain = $this->input('custom_domain');
            if (is_string($domain)) {
                // Strip protocol, trailing slashes, and lowercase
                $domain = preg_replace('#^https?://#i', '', trim($domain));
                $domain = rtrim($domain, '/');
                $domain = strtolower($domain);
                $this->merge(['custom_domain' => $domain ?: null]);
            }
        }
    }

    public function rules(): array
    {
        $tenantId = $this->user()?->tenant_id;

        return [
            'custom_domain' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9][a-z0-9-]{0,61}[a-z0-9]$/i',
                'unique:tenants,domain,' . $tenantId,
            ],
            'brand_name' => ['nullable', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'logo_url' => ['nullable', 'url', 'max:255'],
            'favicon_url' => ['nullable', 'url', 'max:255'],
            'primary_color' => ['nullable', 'string', 'max:7'],
            'secondary_color' => ['nullable', 'string', 'max:7'],
            'accent_color' => ['nullable', 'string', 'max:7'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'social_facebook' => ['nullable', 'url', 'max:255'],
            'social_instagram' => ['nullable', 'url', 'max:255'],
            'social_twitter' => ['nullable', 'url', 'max:255'],
            'hero_title' => ['nullable', 'string', 'max:255'],
            'hero_subtitle' => ['nullable', 'string', 'max:500'],
            'about_text' => ['nullable', 'string', 'max:2000'],
            'show_booking_button' => ['boolean'],
        ];
    }
}
