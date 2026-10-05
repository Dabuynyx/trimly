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

        $isRoot = $this->user()?->role === 'root';

        $rules = [
            'custom_domain' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9][a-z0-9-]{0,61}[a-z0-9]$/i',
                'unique:tenants,domain,' . $tenantId,
            ],
            'tagline' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'logo_url' => ['nullable', 'string', 'max:500'],
            'favicon_url' => ['nullable', 'string', 'max:500'],
            'hero_image_url' => ['nullable', 'string', 'max:500'],
            'banner_image_url' => ['nullable', 'string', 'max:500'],
            'about_image_url' => ['nullable', 'string', 'max:500'],
            'hero_overlay_opacity' => ['nullable', 'string', 'in:0,20,40,60,80'],
            'hero_height' => ['nullable', 'string', 'in:compact,medium,tall,full'],
            'hero_text_align' => ['nullable', 'string', 'in:left,center,right'],
            'hero_focal_point' => ['nullable', 'string', 'in:center,top,bottom,left,right'],
            'gallery_layout' => ['nullable', 'string', 'in:grid-3,grid-4,compact'],
            'gallery_aspect_ratio' => ['nullable', 'string', 'in:4-3,1-1,16-9'],
            'theme_template' => ['nullable', 'string', 'in:classic,modern,luxury,vintage'],
            'font_family' => ['nullable', 'string', 'in:inter,serif,playfair,poppins,monospace'],
            'button_style' => ['nullable', 'string', 'in:rounded,pill,square'],
            'card_style' => ['nullable', 'string', 'in:subtle,elevated,bordered,flat'],
            'section_spacing' => ['nullable', 'string', 'in:compact,comfortable,spacious'],
            'hero_layout' => ['nullable', 'string', 'in:centered,split,minimal,banner'],
            'about_layout' => ['nullable', 'string', 'in:image-right,image-left,centered,text-only'],
            'services_layout' => ['nullable', 'string', 'in:grid,cards,list,compact'],
            'sections_order' => ['nullable', 'string', 'max:500'],
            'show_services_section' => ['boolean'],
            'show_gallery_section' => ['boolean'],
            'show_team_section' => ['boolean'],
            'show_about_section' => ['boolean'],
            'show_contact_section' => ['boolean'],
            'show_announcement_bar' => ['boolean'],
            'show_promo_block' => ['boolean'],
            'announcement_text' => ['nullable', 'string', 'max:500'],
            'announcement_link' => ['nullable', 'string', 'max:500'],
            'announcement_badge' => ['nullable', 'string', 'max:50'],
            'promo_title' => ['nullable', 'string', 'max:255'],
            'promo_subtitle' => ['nullable', 'string', 'max:500'],
            'promo_badge' => ['nullable', 'string', 'max:50'],
            'promo_cta_text' => ['nullable', 'string', 'max:100'],
            'promo_cta_url' => ['nullable', 'string', 'max:500'],
            'promo_bg_color' => ['nullable', 'string', 'max:7'],
            'primary_color' => ['nullable', 'string', 'max:7'],
            'secondary_color' => ['nullable', 'string', 'max:7'],
            'accent_color' => ['nullable', 'string', 'max:7'],
            'background_color' => ['nullable', 'string', 'max:7'],
            'text_color' => ['nullable', 'string', 'max:7'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'social_facebook' => ['nullable', 'url', 'max:255'],
            'social_instagram' => ['nullable', 'url', 'max:255'],
            'social_twitter' => ['nullable', 'url', 'max:255'],
            'hero_title' => ['nullable', 'string', 'max:255'],
            'hero_subtitle' => ['nullable', 'string', 'max:500'],
            'about_title' => ['nullable', 'string', 'max:255'],
            'about_text' => ['nullable', 'string', 'max:2000'],
            'services_title' => ['nullable', 'string', 'max:255'],
            'services_subtitle' => ['nullable', 'string', 'max:500'],
            'gallery_title' => ['nullable', 'string', 'max:255'],
            'gallery_subtitle' => ['nullable', 'string', 'max:500'],
            'show_booking_button' => ['boolean'],
            'show_reviews' => ['boolean'],
        ];

        if ($isRoot) {
            $rules['brand_name'] = ['nullable', 'string', 'max:255'];
        }

        return $rules;
    }
}
