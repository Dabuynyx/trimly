<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaymentStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'appointment_id' => ['required', 'exists:appointments,id'],
            'amount_cents' => ['required', 'integer', 'min:1'],
            'method' => ['required', 'string', 'in:cash,card,other'],
            'status' => ['required', 'string', 'in:pending,paid,refunded,void'],
            'paid_at' => ['nullable', 'date'],
        ];
    }
}
