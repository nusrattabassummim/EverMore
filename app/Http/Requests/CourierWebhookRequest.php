<?php

namespace App\Http\Requests;

use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourierWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        $secret = (string) config('courier.webhook_secret');

        return $secret !== '' && hash_equals($secret, (string) $this->header('X-Courier-Token'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reference' => ['required', 'string', 'max:100'],
            'status' => ['required', Rule::in(array_keys(Shipment::STATUSES))],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
