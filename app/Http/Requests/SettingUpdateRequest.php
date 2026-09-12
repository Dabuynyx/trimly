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
            'business_name' => ['nullable', 'string', 'max:255'],
            'manager_label' => ['nullable', 'string', 'max:100'],
            'workspace_email' => ['nullable', 'email', 'max:255'],
            'workspace_phone' => ['nullable', 'string', 'max:50'],
            'timezone' => ['nullable', 'string', 'max:100'],
            'default_branch_id' => ['nullable', 'exists:branches,id'],
            'booking_allow_cancellation' => ['nullable', 'in:0,1'],
            'booking_min_cancellation_hours' => ['nullable', 'integer', 'min:0', 'max:720'],
            'booking_allow_rescheduling' => ['nullable', 'in:0,1'],
            'booking_min_rescheduling_hours' => ['nullable', 'integer', 'min:0', 'max:720'],
            'booking_max_future_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'booking_allow_same_day' => ['nullable', 'in:0,1'],
            'booking_lead_time_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'booking_max_upcoming_per_customer' => ['nullable', 'integer', 'min:1', 'max:50'],
            'booking_buffer_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
        ];
    }
}
