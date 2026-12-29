<?php

namespace App\Http\Controllers;

use App\Exceptions\AuctionException;
use App\Http\Requests\StoreBidRequest;
use App\Models\Auction;
use App\Services\BidService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BidController extends Controller
{
    public function __construct(private readonly BidService $bidService)
    {
    }

    /**
     * Place a bid on a live auction.
     */
    public function store(StoreBidRequest $request, Auction $auction): RedirectResponse
    {
        try {
            $bid = $this->bidService->place(
                $request->user(),
                $auction,
                (string) $request->validated('amount')
            );
        } catch (AuctionException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('listings.show', $auction->listing_id)
            ->with('success', "Your bid of {$bid->formattedAmount()} is now the highest bid.");
    }

    /**
     * Latest public auction information. The product page asks for this every few seconds.
     */
    public function status(Request $request, Auction $auction): JsonResponse
    {
        return response()->json($this->bidService->snapshot($auction, $request->user()));
    }
}
