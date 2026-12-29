<?php

namespace App\Services;

use App\Exceptions\OrderException;
use App\Models\Listing;
use App\Models\Order;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * All rules for buying an item live here, so every page follows the same rules.
 * Rows are always locked in the same order (listing first, then order) to avoid deadlocks.
 */
class OrderService
{
    /**
     * Step 1: the buyer asks to buy the item. The price always comes from the database.
     */
    public function requestPurchase(User $buyer, Listing $listing): Order
    {
        return DB::transaction(function () use ($buyer, $listing): Order {
            $listing = Listing::query()->lockForUpdate()->findOrFail($listing->id);

            if ($listing->user_id === $buyer->id) {
                throw new OrderException('You cannot buy your own listing.');
            }

            if (! $listing->isAvailableToBuy()) {
                throw new OrderException('This item is no longer available.');
            }

            $existing = Order::query()
                ->where('listing_id', $listing->id)
                ->where('buyer_id', $buyer->id)
                ->where('status', Order::STATUS_PENDING)
                ->first();

            if ($existing !== null) {
                if (Money::same($existing->price, $listing->price)) {
                    return $existing;
                }

                $this->markCancelled($existing, 'The asking price changed.');
            }

            return Order::create([
                'listing_id' => $listing->id,
                'buyer_id' => $buyer->id,
                'seller_id' => $listing->user_id,
                'item_title' => $listing->title,
                'price' => $listing->price,
                'status' => Order::STATUS_PENDING,
            ]);
        }, 3);
    }

    /**
     * Step 2: the buyer confirms. Only one buyer can win, because the listing row is locked.
     */
    public function confirm(Order $order): Order
    {
        try {
            $problem = DB::transaction(function () use ($order): ?string {
                [$listing, $order] = $this->lockListingAndOrder($order);

                if (! $order->isPending()) {
                    return 'This order can no longer be confirmed.';
                }

                // An auction winner already owns the reservation at the winning price.
                $isAuctionWin = $order->isAuctionOrder() && $order->active_listing_id === $listing->id;

                if (! $isAuctionWin && ! $listing->isAvailableToBuy()) {
                    return 'This item is no longer available.';
                }

                if (! $isAuctionWin && ! Money::same($order->price, $listing->price)) {
                    $this->markCancelled($order, 'The asking price changed.');

                    return "The asking price changed from {$order->formattedPrice()} to {$listing->formattedPrice()}. Please request the item again if you still want it.";
                }

                $order->update([
                    'status' => Order::STATUS_CONFIRMED,
                    'confirmed_at' => now(),
                    'active_listing_id' => $listing->id,
                ]);

                $listing->update(['status' => Listing::STATUS_RESERVED]);

                $this->cancelPendingRequests($listing, 'Another buyer confirmed this item first.');

                return null;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            $problem = 'This item has already been sold to another buyer.';
        }

        if ($problem !== null) {
            throw new OrderException($problem);
        }

        return $order->refresh();
    }

    /**
     * The buyer or seller cancels before preparation starts. The item becomes available again.
     */
    public function cancel(Order $order, string $reason = 'Cancelled by the buyer.'): Order
    {
        DB::transaction(function () use ($order, $reason): void {
            [$listing, $order] = $this->lockListingAndOrder($order);

            if (! $order->canBeCancelled()) {
                throw new OrderException('This order can no longer be cancelled.');
            }

            $this->cancelAndRelease($listing, $order, $reason);
        }, 3);

        return $order->refresh();
    }

    /**
     * Cancel an order only if the buyer has still not confirmed it.
     */
    public function cancelUnconfirmed(Order $order, string $reason): void
    {
        DB::transaction(function () use ($order, $reason): void {
            [$listing, $order] = $this->lockListingAndOrder($order);

            if (! $order->isPending()) {
                throw new OrderException('The buyer has already answered this order.');
            }

            $this->cancelAndRelease($listing, $order, $reason);
        }, 3);
    }

    /**
     * The seller moves the order to its next step. Steps cannot be skipped or reversed.
     */
    public function advanceFulfilment(Order $order, string $newStatus): Order
    {
        DB::transaction(function () use ($order, $newStatus): void {
            [$listing, $order] = $this->lockListingAndOrder($order);

            if ($order->nextFulfilmentStatus() !== $newStatus) {
                throw new OrderException('This order cannot be moved to that status.');
            }

            $order->update([
                'status' => $newStatus,
                Order::PROGRESS[$newStatus] => now(),
            ]);

            // The buyer can no longer cancel from this point, so the item is now sold.
            if ($newStatus === Order::STATUS_PREPARING) {
                $listing->update(['status' => Listing::STATUS_SOLD]);
            }
        }, 3);

        return $order->refresh();
    }

    /**
     * Cancel every open purchase request for a listing. Call this only while the listing is locked.
     */
    public function cancelPendingRequests(Listing $listing, string $reason): void
    {
        Order::query()
            ->where('listing_id', $listing->id)
            ->where('status', Order::STATUS_PENDING)
            ->get()
            ->each(fn (Order $order) => $this->markCancelled($order, $reason));
    }

    /**
     * @return array{0: Listing, 1: Order}
     */
    private function lockListingAndOrder(Order $order): array
    {
        $listing = Listing::query()->lockForUpdate()->findOrFail($order->listing_id);
        $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

        return [$listing, $lockedOrder];
    }

    /**
     * Cancel an order and, if it was holding the item, make the item available again.
     */
    private function cancelAndRelease(Listing $listing, Order $order, string $reason): void
    {
        $heldTheItem = $order->active_listing_id !== null;

        $this->markCancelled($order, $reason);

        if (! $heldTheItem) {
            return;
        }

        if ($order->isAuctionOrder()) {
            $listing->returnToSeller($order->auction->original_price);
        } else {
            $listing->update(['status' => Listing::STATUS_ACTIVE]);
        }
    }

    private function markCancelled(Order $order, string $reason): void
    {
        $order->update([
            'status' => Order::STATUS_CANCELLED,
            'cancel_reason' => $reason,
            'cancelled_at' => now(),
            'active_listing_id' => null,
        ]);
    }
}
