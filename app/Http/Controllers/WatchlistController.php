<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WatchlistController extends Controller
{
    /**
     * Saved items with their current availability, price and auction activity.
     */
    public function index(Request $request): View
    {
        $items = $request->user()
            ->watchlistItems()
            ->with([
                'listing.images',
                'listing.category',
                'listing.latestAuction' => fn ($query) => $query->with('highestBid')->withCount('bids'),
            ])
            ->latest('id')
            ->paginate(10);

        return view('watchlist.index', ['items' => $items]);
    }

    public function store(Request $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('watch', $listing);

        // Saving twice keeps the first record.
        $request->user()->watchlistItems()->createOrFirst(['listing_id' => $listing->id]);

        return back()->with('success', 'Saved to your watchlist.');
    }

    /**
     * Only the user's own record is searched, so nobody can change another watchlist.
     */
    public function destroy(Request $request, Listing $listing): RedirectResponse
    {
        $request->user()->watchlistItems()->where('listing_id', $listing->id)->delete();

        return back()->with('success', 'Removed from your watchlist.');
    }
}
