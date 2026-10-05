<?php

namespace App\Http\Requests;

use App\Models\Appointment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AppointmentUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $appointment = $this->route('appointment');
        if ($appointment) {
            $appointmentModel = $appointment instanceof Appointment ? $appointment : Appointment::find($appointment);
            if ($appointmentModel) {
                return auth()->user()?->can('updateAppointment', $appointmentModel) ?? false;
            }
        }

        return auth()->check();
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
        $appointment = $this->route('appointment');
        $appointmentModel = $appointment instanceof Appointment ? $appointment : ($appointment ? Appointment::find($appointment) : null);

        $dateRules = ['required', 'date'];
        $modelDate = $appointmentModel ? (is_object($appointmentModel->date) ? $appointmentModel->date->format('Y-m-d') : substr((string) $appointmentModel->date, 0, 10)) : null;
        if (! $appointmentModel || $modelDate !== $this->input('date')) {
            $dateRules[] = 'after_or_equal:today';
        }

        return [
            'branch_id' => ['required', Rule::exists('branches', 'id')->where('tenant_id', $tenantId)],
            'customer_id' => ['required', Rule::exists('customers', 'id')->where('tenant_id', $tenantId)],
            'staff_id' => ['required', Rule::exists('users', 'id')->where('tenant_id', $tenantId)],
            'service_id' => ['required', Rule::exists('services', 'id')->where('tenant_id', $tenantId)],
            'date' => $dateRules,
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
            $appointment = $this->route('appointment');
            $appointmentId = $appointment instanceof Appointment ? $appointment->id : (int) $appointment;
            $status = $this->input('status');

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

            if (in_array($status, ['pending', 'confirmed', 'rescheduled', 'checked_in'], true)) {
                $overlap = Appointment::query()
                    ->where('tenant_id', $tenantId)
                    ->where('staff_id', $staffId)
                    ->whereDate('date', $date)
                    ->where(function ($query) use ($startTime, $endTime, $appointmentId) {
                        $query->where(function ($q) use ($startTime, $endTime) {
                            $q->where('start_time', '<', $endTime)
                                ->where('end_time', '>', $startTime);
                        })
                            ->when($appointmentId, function ($q, $id) {
                                $q->where('id', '!=', $id);
                            });
                    })
                    ->whereIn('status', ['pending', 'confirmed', 'rescheduled', 'checked_in'])
                    ->exists();

                if ($overlap) {
                    $validator->errors()->add('start_time', 'This staff member already has an appointment during the selected time slot.');
                }
            }
        });
    }
}
