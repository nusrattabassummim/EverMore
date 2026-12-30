<?php

namespace App\Http\Requests;

use App\Models\ListingReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreListingReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('report', $this->route('listing')) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', Rule::in(array_keys(ListingReport::REASONS))],
            'details' => ['nullable', 'required_if:reason,'.ListingReport::REASON_OTHER, 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['details.required_if' => 'Please explain what is wrong.'];
    }
}
