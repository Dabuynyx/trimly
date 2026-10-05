<?php

namespace App\Http\Requests;

use App\Models\Appointment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AppointmentStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('price') && ! $this->has('price_cents')) {
            $price = $this->input('price');
            $this->merge([
                'price_cents' => ($price !== null && $price !== '') ? (int) round((float) $price * 100) : null,
            ]);
        } elseif ($this->has('price') && $this->input('price') !== null && $this->input('price') !== '') {
            $this->merge([
                'price_cents' => (int) round((float) $this->input('price') * 100),
            ]);
        }
    }

    public function rules(): array
    {
        $tenantId = auth()->user()?->tenant_id;

        return [
            'branch_id' => ['required', Rule::exists('branches', 'id')->where('tenant_id', $tenantId)],
            'customer_id' => [
                'required',
                Rule::exists('customers', 'id')
                    ->where('tenant_id', $tenantId)
                    ->whereNull('deleted_at')
                    ->where('status', 'active'),
            ],
            'staff_id' => ['required', Rule::exists('users', 'id')->where('tenant_id', $tenantId)],
            'service_id' => [
                'required',
                Rule::exists('services', 'id')
                    ->where('tenant_id', $tenantId)
                    ->whereNull('deleted_at')
                    ->where('status', 'active'),
            ],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'status' => ['required', 'string', 'in:pending,confirmed,rescheduled,checked_in,completed,cancelled,no_show'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'price_cents' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $tenantId = auth()->user()->tenant_id;
            $staffId = (int) $this->input('staff_id');
            $date = $this->input('date');
            $startTime = $this->input('start_time');
            $endTime = $this->input('end_time');

            $start = Carbon::createFromFormat('H:i', $startTime);
            $end = Carbon::createFromFormat('H:i', $endTime);
            $durationMinutes = $start->diffInMinutes($end);

            if ($durationMinutes > 480) {
                $validator->errors()->add('end_time', 'Appointment duration cannot exceed 8 hours (480 minutes).');
            }

            $staffBelongsToTenant = User::query()
                ->where('id', $staffId)
                ->where('tenant_id', $tenantId)
                ->exists();

            if (! $staffBelongsToTenant) {
                $validator->errors()->add('staff_id', 'The selected staff member does not belong to your workspace.');
            }

            $overlap = Appointment::query()
                ->where('tenant_id', $tenantId)
                ->where('staff_id', $staffId)
                ->whereDate('date', $date)
                ->where(function ($query) use ($startTime, $endTime) {
                    $query->where(function ($q) use ($startTime, $endTime) {
                        $q->where('start_time', '<', $endTime)
                            ->where('end_time', '>', $startTime);
                    });
                })
                ->whereIn('status', ['pending', 'confirmed', 'rescheduled', 'checked_in'])
                ->exists();

            if ($overlap) {
                $validator->errors()->add('start_time', 'This staff member already has an appointment during the selected time slot.');
            }
        });
    }
}
