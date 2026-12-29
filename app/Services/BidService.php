<?php

namespace App\Services;

use App\Exceptions\AuctionException;
use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class BidService
{
    /**
     * Save a bid if every rule passes. The auction row is locked first, so two bids sent
     * at the same moment are checked one after the other against the newest highest bid.
     */
    public function place(User $bidder, Auction $auction, string $amount): Bid
    {
        return DB::transaction(function () use ($bidder, $auction, $amount): Bid {
            $auction = Auction::query()->lockForUpdate()->findOrFail($auction->id);

            if ($auction->listing->user_id === $bidder->id) {
                throw new AuctionException('You cannot bid on your own listing.');
            }

            if (! $auction->isOpen() || $auction->hasEnded()) {
                throw new AuctionException('This auction has ended.');
            }

            if (! $auction->hasStarted()) {
                throw new AuctionException('This auction has not started yet.');
            }

            if ($auction->highestBid?->user_id === $bidder->id) {
                throw new AuctionException('You already have the highest bid.');
            }

            if (Money::toPaisa($amount) < Money::toPaisa($auction->minimumBid())) {
                throw new AuctionException('Your bid must be at least '.Money::format($auction->minimumBid()).'.');
            }

            $bid = Bid::create([
                'auction_id' => $auction->id,
                'user_id' => $bidder->id,
                'amount' => $amount,
            ]);

            $auction->update(['highest_bid_id' => $bid->id]);

            return $bid;
        }, 3);
    }

    /**
     * Everything the live auction panel shows. Used for the first page load and every refresh.
     *
     * @return array<string, mixed>
     */
    public function snapshot(Auction $auction, ?User $viewer): array
    {
        $auction->load(['listing', 'highestBid', 'bids.bidder', 'order']);

        $isSeller = $viewer !== null && $viewer->id === $auction->listing->user_id;
        $isHighest = $viewer !== null && $auction->highestBid?->user_id === $viewer->id;
        $isWinner = $isHighest && $auction->isWon();

        return [
            'phase' => $auction->phaseLabel(),
            'is_open' => $auction->isOpen(),
            'is_live' => $auction->isLive(),
            'price_label' => $auction->priceLabel(),
            'price' => $auction->formattedCurrentPrice(),
            'minimum_bid' => $auction->minimumBid(),
            'minimum_bid_text' => Money::format($auction->minimumBid()),
            'bid_count' => $auction->bids->count(),
            'starts_at' => $auction->starts_at->toIso8601String(),
            'ends_at' => $auction->ends_at->toIso8601String(),
            'server_time' => now()->toIso8601String(),
            'can_bid' => $auction->isLive() && $viewer !== null && ! $isSeller && ! $isHighest,
            'message' => $this->viewerMessage($auction, $viewer, $isHighest),
            'order_url' => $isWinner && $auction->order !== null && ! $auction->order->isCancelled()
                ? route('orders.show', $auction->order)
                : null,
            'history_html' => view('listings.partials.bid-history', ['auction' => $auction])->render(),
        ];
    }

    private function viewerMessage(Auction $auction, ?User $viewer, bool $isHighest): string
    {
        if ($auction->isWon()) {
            return $isHighest
                ? "You won this auction with {$auction->formattedCurrentPrice()}."
                : "This auction has ended. The winning bid was {$auction->formattedCurrentPrice()}.";
        }

        if (! $auction->isOpen() || $auction->hasEnded()) {
            return 'This auction has ended.';
        }

        if (! $auction->hasStarted()) {
            return 'Bidding has not started yet.';
        }

        if ($isHighest) {
            return 'You have the highest bid.';
        }

        $hasBid = $viewer !== null && $auction->bids->contains('user_id', $viewer->id);

        return $hasBid ? 'You have been outbid. Place a higher bid to win.' : '';
    }
}
