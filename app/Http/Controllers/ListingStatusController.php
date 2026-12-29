<?php

namespace App\Http\Controllers;

use App\Exceptions\ListingStatusException;
use App\Http\Requests\UpdateListingStatusRequest;
use App\Models\Listing;
use App\Services\ListingStatusService;
use Illuminate\Http\RedirectResponse;

class ListingStatusController extends Controller
{
    public function __construct(private readonly ListingStatusService $statusService)
    {
    }

    public function update(UpdateListingStatusRequest $request, Listing $listing): RedirectResponse
    {
        try {
            $this->statusService->change($listing, $request->validated('status'));
        } catch (ListingStatusException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "\"{$listing->title}\" is now: {$listing->refresh()->statusLabel()}.");
    }
}
