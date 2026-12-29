<?php

namespace App\Http\Requests;

use App\Models\Auction;
use Illuminate\Foundation\Http\FormRequest;

class StoreBidRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $auction = $this->route('auction');

        return $this->user() !== null
            && $auction instanceof Auction
            && $this->user()->can('bid', $auction);
    }

    /**
     * Check the format here. BidService checks the amount against the newest highest bid.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:1', 'max:9999999999.99', 'decimal:0,2'],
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
            'amount.required' => 'Please enter your bid.',
            'amount.numeric' => 'Your bid must be a number.',
            'amount.decimal' => 'Your bid may have at most 2 decimal places.',
        ];
    }
}
