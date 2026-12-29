<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('updateFulfilment', $this->route('order')) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'courier_provider_id' => ['required', Rule::exists('courier_providers', 'id')->where('is_active', true)],
            'provider_reference' => ['nullable', 'string', 'max:100'],
            'pickup_phone' => ['required', UpdateDeliveryDetailsRequest::PHONE_RULE],
            'pickup_address' => ['required', 'string', 'max:500'],
        ];
    }
}
