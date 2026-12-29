<?php

namespace App\Http\Controllers;

use App\Exceptions\AuctionException;
use App\Exceptions\OrderException;
use App\Http\Requests\StoreAuctionRequest;
use App\Http\Requests\UpdateAuctionRequest;
use App\Models\Auction;
use App\Models\Listing;
use App\Services\AuctionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AuctionController extends Controller
{
    public function __construct(private readonly AuctionService $auctionService)
    {
    }

    /**
     * Show the form for selling a listing by auction.
     */
    public function create(Listing $listing): View
    {
        Gate::authorize('startAuction', $listing);

        return view('auctions.create', [
            'listing' => $listing,
        ]);
    }

    public function store(StoreAuctionRequest $request, Listing $listing): RedirectResponse
    {
        try {
            $auction = $this->auctionService->create($listing, $request->auctionData());
        } catch (AuctionException $e) {
            return redirect()->route('seller.listings.index')->with('error', $e->getMessage());
        }

        return redirect()
            ->route('auctions.show', $auction)
            ->with('success', 'Your auction has been created.');
    }

    /**
     * Seller's page for one auction: settings, bid history and result.
     */
    public function show(Auction $auction): View
    {
        Gate::authorize('manage', $auction);

        $auction->load(['listing', 'highestBid.bidder', 'bids.bidder', 'order']);

        return view('auctions.show', [
            'auction' => $auction,
            'listing' => $auction->listing,
        ]);
    }

    public function update(UpdateAuctionRequest $request, Auction $auction): RedirectResponse
    {
        return $this->run(
            $auction,
            fn () => $this->auctionService->update($auction, $request->auctionData()),
            'Auction updated successfully.'
        );
    }

    public function cancel(Auction $auction): RedirectResponse
    {
        Gate::authorize('manage', $auction);

        return $this->run(
            $auction,
            fn () => $this->auctionService->cancel($auction),
            'Auction cancelled. The listing is now inactive, so you can edit or relist it.'
        );
    }

    /**
     * Release the item when the winner did not confirm in time.
     */
    public function releaseWinner(Auction $auction): RedirectResponse
    {
        Gate::authorize('manage', $auction);

        return $this->run(
            $auction,
            fn () => $this->auctionService->releaseWinner($auction),
            'The winner\'s order was cancelled. The listing is now inactive, so you can edit or relist it.'
        );
    }

    /**
     * Run an auction action and turn a broken rule into a message for the seller.
     */
    private function run(Auction $auction, callable $action, string $success): RedirectResponse
    {
        $redirect = redirect()->route('auctions.show', $auction);

        try {
            $action();
        } catch (AuctionException|OrderException $e) {
            return $redirect->with('error', $e->getMessage());
        }

        return $redirect->with('success', $success);
    }
}
