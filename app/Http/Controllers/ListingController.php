<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Order;
use App\Services\BidService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ListingController extends Controller
{
    public function __construct(private readonly BidService $bidService)
    {
    }

    /**
     * Display a minimal product detail page.
     * Active listings are public; other listings are only visible to their owner and buyer.
     */
    public function show(Request $request, Listing $listing): View
    {
        Gate::authorize('view', $listing);

        $listing->load(['category', 'seller', 'images']);

        $auction = $listing->isAuction() ? $listing->latestAuction : null;

        // The viewer's own current order for this item, if there is one.
        $viewerOrder = $request->user()
            ?->purchases()
            ->where('listing_id', $listing->id)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->latest('id')
            ->first();

        return view('listings.show', [
            'listing' => $listing,
            'viewerOrder' => $viewerOrder,
            'sellerRating' => $listing->seller->sellerRating(),
            'isSaved' => $request->user()?->watchlistItems()->where('listing_id', $listing->id)->exists() ?? false,
            'auction' => $auction,
            'auctionState' => $auction ? $this->bidService->snapshot($auction, $request->user()) : null,
        ]);
    }
}
