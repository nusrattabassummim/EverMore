<?php

namespace App\Http\Requests;

use App\Models\Listing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreListingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand' => ['nullable', 'string', 'max:100'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'condition' => ['required', 'string', Rule::in(array_keys(Listing::CONDITIONS))],
            'functionality' => ['required', 'string', Rule::in(array_keys(Listing::FUNCTIONALITY_OPTIONS))],
            'visible_wear' => ['nullable', 'string', 'max:2000'],
            'defects' => ['nullable', 'string', 'max:2000'],
            'maintenance_history' => ['nullable', 'string', 'max:2000'],
            'images' => ['nullable', 'array', 'max:'.Listing::MAX_IMAGES],
            'images.*' => ['image', 'mimes:'.implode(',', Listing::ALLOWED_IMAGE_MIMES), 'max:'.Listing::MAX_IMAGE_SIZE_KB],
        ];
    }

    /**
     * Custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.required' => 'Please select a category.',
            'category_id.exists' => 'The selected category is invalid.',
            'price.min' => 'The asking price cannot be negative. Enter 0 for a free listing.',
            'price.decimal' => 'The asking price may have at most 2 decimal places.',
            'condition.in' => 'Please select a valid product condition.',
            'functionality.in' => 'Please select a valid functionality status.',
            'images.max' => 'You can upload up to '.Listing::MAX_IMAGES.' images per listing.',
            'images.*.image' => 'Each uploaded file must be a valid image.',
            'images.*.mimes' => 'Images must be in JPEG, JPG, PNG, or WebP format.',
            'images.*.max' => 'Each image must not be larger than 4 MB.',
        ];
    }
}
