<?php

namespace App\Http\Requests;

use App\Models\ListingBatch;
use Illuminate\Foundation\Http\FormRequest;

class StoreBulkListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Ignore rows the seller left empty.
     */
    protected function prepareForValidation(): void
    {
        $items = $this->input('items');

        if (is_array($items)) {
            $this->merge(['items' => array_filter($items, fn ($row) => is_array($row)
                && (filled($row['title'] ?? null) || filled($row['price'] ?? null) || filled($row['description'] ?? null)))]);
        }
    }

    /**
     * Each row follows the same rules as a single listing (F2 and F3).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $single = (new StoreListingRequest)->rules();

        $rules = [
            'title' => ['required', 'string', 'max:100'],
            'publish' => ['required', 'boolean'],
            'items' => ['required', 'array', 'max:'.ListingBatch::MAX_ITEMS],
            'items.*.photo' => $single['images.*'],
        ];

        foreach (['title', 'description', 'category_id', 'brand', 'price', 'condition', 'functionality', 'defects'] as $field) {
            $rules["items.*.{$field}"] = $single[$field];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'items.*.title' => 'title of item #:position',
            'items.*.description' => 'description of item #:position',
            'items.*.category_id' => 'category of item #:position',
            'items.*.price' => 'price of item #:position',
            'items.*.condition' => 'condition of item #:position',
            'items.*.functionality' => 'functionality of item #:position',
            'items.*.photo' => 'photo of item #:position',
        ];
    }
}
