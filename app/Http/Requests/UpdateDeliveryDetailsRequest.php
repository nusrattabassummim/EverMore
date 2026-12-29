<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDeliveryDetailsRequest extends FormRequest
{
    public const PHONE_RULE = 'regex:/^(\+?88)?01[3-9]\d{8}$/';

    public function authorize(): bool
    {
        return $this->user()?->can('view', $this->route('order')) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'delivery_name' => ['required', 'string', 'max:100'],
            'delivery_phone' => ['required', self::PHONE_RULE],
            'delivery_address' => ['required', 'string', 'max:500'],
        ];
    }
}
