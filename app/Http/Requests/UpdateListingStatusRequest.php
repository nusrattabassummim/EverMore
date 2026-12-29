<?php

namespace App\Http\Requests;

use App\Models\Listing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateListingStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('changeStatus', $this->route('listing')) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([
                Listing::STATUS_ACTIVE,
                Listing::STATUS_UNAVAILABLE,
                Listing::STATUS_WITHDRAWN,
                Listing::STATUS_SOLD,
            ])],
        ];
    }
}
