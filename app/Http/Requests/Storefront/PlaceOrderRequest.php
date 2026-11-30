<?php

namespace App\Http\Requests\Storefront;

use Illuminate\Foundation\Http\FormRequest;

class PlaceOrderRequest extends FormRequest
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
            'fulfillment_type' => ['required', 'in:delivery,pickup'],
            'payment_method' => ['required', 'in:gateway,manual'],
            'guest_name' => ['required', 'string', 'max:120'],
            'guest_email' => ['required', 'email', 'max:150'],
            'guest_phone' => ['required', 'string', 'max:30'],
            'address' => ['required_if:fulfillment_type,delivery', 'nullable', 'array'],
            'address.recipient_name' => ['required_if:fulfillment_type,delivery', 'nullable', 'string', 'max:120'],
            'address.phone' => ['required_if:fulfillment_type,delivery', 'nullable', 'string', 'max:30'],
            'address.province_name' => ['nullable', 'string', 'max:100'],
            'address.city_name' => ['nullable', 'string', 'max:100'],
            'address.district_name' => ['nullable', 'string', 'max:100'],
            'address.postal_code' => ['nullable', 'string', 'max:15'],
            'address.rajaongkir_destination_id' => ['required_if:fulfillment_type,delivery', 'nullable', 'string', 'max:50'],
            'address.address_line' => ['required_if:fulfillment_type,delivery', 'nullable', 'string', 'max:500'],
            'courier' => ['required_if:fulfillment_type,delivery', 'nullable', 'string', 'max:40'],
            'service' => ['required_if:fulfillment_type,delivery', 'nullable', 'string', 'max:80'],
            'use_extra_packing' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
            'payment_proof' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'sender_name' => ['nullable', 'string', 'max:120'],
        ];
    }
}
