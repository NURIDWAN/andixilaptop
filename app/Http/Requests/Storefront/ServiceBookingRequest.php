<?php

namespace App\Http\Requests\Storefront;

use Illuminate\Foundation\Http\FormRequest;

class ServiceBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'customer_email' => ['nullable', 'email', 'max:150'],
            'device_brand_model' => ['required', 'string', 'max:180'],
            'service_method' => ['required', 'string', 'in:workshop,pickup,home_service'],
            'issue_description' => ['required', 'string', 'max:2000'],
            'scheduled_at' => ['nullable', 'date'],
        ];
    }
}
