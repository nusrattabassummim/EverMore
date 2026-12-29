<?php

namespace App\Http\Requests;

use App\Models\Auction;
use App\Models\Listing;
use App\Support\LocalTime;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class StoreAuctionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $listing = $this->route('listing');

        return $this->user() !== null
            && $listing instanceof Listing
            && $this->user()->can('startAuction', $listing);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'starting_price' => ['required', 'numeric', 'min:1', 'max:9999999999.99', 'decimal:0,2'],
            'min_increment' => ['required', 'numeric', 'min:1', 'max:9999999999.99', 'decimal:0,2'],
            'starts_at' => ['nullable', 'date_format:'.LocalTime::INPUT_FORMAT],
            'ends_at' => ['required', 'date_format:'.LocalTime::INPUT_FORMAT],
        ];
    }

    /**
     * Check that the start and end times make sense together.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->has('starts_at') || $validator->errors()->has('ends_at')) {
                return;
            }

            $startsAt = $this->startsAt();
            $endsAt = LocalTime::fromInput((string) $this->input('ends_at'));

            if ($this->startWasChosen() && $startsAt->lt(now()->startOfMinute())) {
                $validator->errors()->add('starts_at', 'The start time cannot be in the past. Leave it empty to start now.');
            }

            // Count from now when the auction is already running.
            $earliestEnd = ($startsAt->lt(now()) ? now()->startOfMinute() : $startsAt->copy())
                ->addMinutes(Auction::MIN_DURATION_MINUTES);

            if ($endsAt->lt($earliestEnd)) {
                $validator->errors()->add('ends_at', 'The auction must run for at least '.Auction::MIN_DURATION_MINUTES.' minutes.');
            }

            if ($endsAt->gt($startsAt->copy()->addDays(Auction::MAX_DURATION_DAYS))) {
                $validator->errors()->add('ends_at', 'The auction cannot run for more than '.Auction::MAX_DURATION_DAYS.' days.');
            }
        });
    }

    /**
     * Validated data with the times converted to UTC.
     *
     * @return array<string, mixed>
     */
    public function auctionData(): array
    {
        return [
            'starting_price' => $this->validated('starting_price'),
            'min_increment' => $this->validated('min_increment'),
            'starts_at' => $this->startsAt(),
            'ends_at' => LocalTime::fromInput($this->validated('ends_at')),
        ];
    }

    /**
     * An empty start time means "start now".
     */
    protected function startsAt(): Carbon
    {
        return $this->startWasChosen()
            ? LocalTime::fromInput((string) $this->input('starts_at'))
            : now();
    }

    protected function startWasChosen(): bool
    {
        return $this->filled('starts_at');
    }

    /**
     * Custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'starting_price.min' => 'The starting bid must be at least ৳ 1.',
            'min_increment.min' => 'The minimum increase must be at least ৳ 1.',
            'starts_at.date_format' => 'Please choose a valid start date and time.',
            'ends_at.required' => 'Please choose when the auction ends.',
            'ends_at.date_format' => 'Please choose a valid end date and time.',
        ];
    }
}
