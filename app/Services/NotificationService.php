<?php

namespace App\Services;

use App\Models\Auction;
use App\Models\DeliveryEvent;
use App\Models\Listing;
use App\Models\ListingReport;
use App\Models\ModerationAction;
use App\Models\Order;
use App\Models\Review;
use App\Models\Shipment;
use App\Models\User;
use App\Notifications\MarketplaceNotification;

/**
 * Decides who is told about which order, delivery, feedback and moderation events.
 */
class NotificationService
{
    public function auctionWon(Order $order): void
    {
        $this->buyer($order, 'You won the auction', 'Confirm your order for "'.$order->item_title.'".');
    }

    public function orderStatusChanged(Order $order): void
    {
        $item = '"'.$order->item_title.'"';

        switch ($order->status) {
            case Order::STATUS_CONFIRMED:
                $this->buyer($order, 'Order confirmed', "Add your delivery details for {$item}.");
                $this->seller($order, 'New sale', "A buyer confirmed {$item}.");
                break;
            case Order::STATUS_PREPARING:
                $this->buyer($order, 'Preparing your item', "The seller is preparing {$item}.");
                break;
            case Order::STATUS_READY:
                $this->buyer($order, 'Ready for courier', "{$item} is ready for courier pickup.");
                break;
            case Order::STATUS_HANDED_OVER:
                // With a booked courier, the delivery event sends this news instead.
                if (! $order->shipment()->exists()) {
                    $this->buyer($order, 'Handed to courier', "{$item} was handed over to the courier.");
                }
                break;
            case Order::STATUS_CANCELLED:
                $this->buyer($order, 'Order cancelled', "{$item}: {$order->cancel_reason}");

                // Sellers never saw unconfirmed requests, so they are not told about them.
                if ($order->confirmed_at !== null) {
                    $this->seller($order, 'Sale cancelled', "{$item}: {$order->cancel_reason}");
                }
                break;
        }
    }

    public function deliveryUpdated(Shipment $shipment, DeliveryEvent $event): void
    {
        $order = $shipment->order;
        $title = 'Delivery: '.$event->statusLabel();
        $message = '"'.$order->item_title.'" · '.$shipment->provider_reference;
        $url = route('tracking.show', $order);

        $order->buyer->notify(new MarketplaceNotification($title, $message, $url));
        $order->seller->notify(new MarketplaceNotification($title, $message, $url));
    }

    public function reviewReceived(Order $order, Review $review): void
    {
        $message = "\"{$order->item_title}\": {$review->rating} out of 5.";

        $review->isFromBuyer()
            ? $this->seller($order, 'New feedback from the buyer', $message)
            : $this->buyer($order, 'New feedback from the seller', $message);
    }

    /**
     * Tell the seller what a moderator decided about their listing.
     */
    public function listingModerated(Listing $listing, string $action, ?string $note): void
    {
        [$title, $message] = match ($action) {
            ModerationAction::REMOVE => ['Listing removed by a moderator', "\"{$listing->title}\": {$note}"],
            ModerationAction::RESTORE => ['Listing restored', "\"{$listing->title}\" is yours to publish again."],
            default => ['Warning from a moderator', "\"{$listing->title}\": {$note}"],
        };

        $listing->seller->notify(new MarketplaceNotification($title, $message, route('seller.listings.index')));
    }

    /**
     * Tell the reporter their report was looked at, without sharing the moderator's note.
     */
    public function reportReviewed(ListingReport $report, Listing $listing): void
    {
        $url = $listing->isActive() ? route('listings.show', $listing) : route('catalog.index');

        $report->reporter?->notify(new MarketplaceNotification(
            'Your report was reviewed',
            "A moderator has reviewed your report about \"{$listing->title}\". Thank you.",
            $url
        ));
    }

    public function auctionStopped(Listing $listing, Auction $auction): void
    {
        $message = "\"{$listing->title}\" was removed by a moderator. Your bid no longer counts.";

        User::query()
            ->whereIn('id', $auction->bids()->reorder()->select('user_id'))
            ->get()
            ->each(fn (User $bidder) => $bidder->notify(new MarketplaceNotification('Auction stopped', $message, route('catalog.index'))));
    }

    private function buyer(Order $order, string $title, string $message): void
    {
        $order->buyer->notify(new MarketplaceNotification($title, $message, route('orders.show', $order)));
    }

    private function seller(Order $order, string $title, string $message): void
    {
        $order->seller->notify(new MarketplaceNotification($title, $message, route('sales.show', $order)));
    }
}
