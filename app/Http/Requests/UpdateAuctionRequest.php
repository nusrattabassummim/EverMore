<?php

namespace App\Http\Requests;

use App\Models\Auction;
use App\Support\LocalTime;
use Illuminate\Support\Carbon;

class UpdateAuctionRequest extends StoreAuctionRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $auction = $this->route('auction');

        return $this->user() !== null
            && $auction instanceof Auction
            && $this->user()->can('manage', $auction);
    }

    /**
     * Keep the saved start time unless the seller picked a different one before the start.
     */
    protected function startsAt(): Carbon
    {
        return $this->startWasChosen()
            ? parent::startsAt()
            : $this->route('auction')->starts_at;
    }

    protected function startWasChosen(): bool
    {
        $auction = $this->route('auction');

        return ! $auction->hasStarted()
            && $this->filled('starts_at')
            && $this->input('starts_at') !== LocalTime::toInput($auction->starts_at);
    }
}
