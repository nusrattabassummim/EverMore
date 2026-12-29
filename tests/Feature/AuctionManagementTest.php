<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\Bid;
use App\Models\Listing;
use App\Models\Order;
use App\Models\User;
use App\Services\AuctionService;
use App\Services\OrderService;
use App\Support\LocalTime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuctionManagementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'starting_price' => '500',
            'min_increment' => '50',
            'starts_at' => LocalTime::toInput(now()->addHour()),
            'ends_at' => LocalTime::toInput(now()->addDay()),
        ], $overrides);
    }

    private function addHighestBid(Auction $auction, string $amount, ?User $bidder = null): Bid
    {
        $bid = Bid::factory()->create([
            'auction_id' => $auction->id,
            'user_id' => $bidder?->id ?? User::factory()->create()->id,
            'amount' => $amount,
        ]);
        $auction->update(['highest_bid_id' => $bid->id]);

        return $bid;
    }

    public function test_seller_can_create_an_auction_and_times_are_saved_in_utc(): void
    {
        $listing = Listing::factory()->create(['price' => '900.00']);

        $this->travelTo('2027-01-05 06:00:00');

        $this->actingAs($listing->seller)
            ->get(route('auctions.create', $listing))
            ->assertOk()
            ->assertSee('Sell by Auction');

        $this->post(route('auctions.store', $listing), $this->payload([
            'starts_at' => '2027-01-05T18:00',
            'ends_at' => '2027-01-06T18:00',
        ]))->assertSessionHasNoErrors()->assertSessionHas('success');

        $auction = Auction::firstOrFail();
        // 6 PM in Bangladesh is 12 PM in UTC.
        $this->assertSame('2027-01-05 12:00:00', $auction->starts_at->toDateTimeString());
        $this->assertSame('2027-01-06 12:00:00', $auction->ends_at->toDateTimeString());
        $this->assertSame('500.00', $auction->starting_price);

        $listing->refresh();
        $this->assertTrue($listing->isAuction());
        $this->assertSame('500.00', $listing->price);

        $this->get(route('auctions.show', $auction))
            ->assertOk()
            ->assertSee('Not started')
            ->assertSee('5 Jan 2027, 6:00 PM');
    }

    public function test_empty_start_time_starts_the_auction_now(): void
    {
        $listing = Listing::factory()->create();

        $this->actingAs($listing->seller)
            ->post(route('auctions.store', $listing), $this->payload(['starts_at' => '']))
            ->assertSessionHasNoErrors();

        $this->assertTrue(Auction::firstOrFail()->isLive());
    }

    public function test_invalid_auction_settings_are_rejected(): void
    {
        $listing = Listing::factory()->create();
        $url = route('auctions.store', $listing);
        $this->actingAs($listing->seller);

        $this->post($url, [])->assertSessionHasErrors(['starting_price', 'min_increment', 'ends_at']);
        $this->post($url, $this->payload(['starting_price' => '0']))->assertSessionHasErrors(['starting_price']);
        $this->post($url, $this->payload(['min_increment' => '-5']))->assertSessionHasErrors(['min_increment']);
        $this->post($url, $this->payload(['starts_at' => LocalTime::toInput(now()->subDay())]))->assertSessionHasErrors(['starts_at']);
        $this->post($url, $this->payload(['ends_at' => LocalTime::toInput(now()->addMinutes(30))]))->assertSessionHasErrors(['ends_at']);
        $this->post($url, $this->payload(['ends_at' => LocalTime::toInput(now()->addDays(40))]))->assertSessionHasErrors(['ends_at']);
        $this->post($url, $this->payload(['ends_at' => 'tomorrow']))->assertSessionHasErrors(['ends_at']);

        $this->assertDatabaseCount('auctions', 0);
        $this->assertFalse($listing->fresh()->isAuction());
    }

    public function test_only_the_owner_can_create_or_manage_an_auction(): void
    {
        $auction = Auction::factory()->create();
        $fixedListing = Listing::factory()->create();

        $this->get(route('auctions.create', $fixedListing))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create());
        $this->get(route('auctions.create', $fixedListing))->assertForbidden();
        $this->post(route('auctions.store', $fixedListing), $this->payload())->assertForbidden();
        $this->get(route('auctions.show', $auction))->assertForbidden();
        $this->put(route('auctions.update', $auction), $this->payload())->assertForbidden();
        $this->patch(route('auctions.cancel', $auction))->assertForbidden();
        $this->patch(route('auctions.release-winner', $auction))->assertForbidden();
    }

    public function test_reserved_sold_or_already_auctioned_listings_cannot_start_an_auction(): void
    {
        $seller = User::factory()->create();

        foreach ([Listing::STATUS_RESERVED, Listing::STATUS_SOLD] as $status) {
            $listing = Listing::factory()->for($seller, 'seller')->create(['status' => $status]);
            $this->actingAs($seller)->post(route('auctions.store', $listing), $this->payload())->assertForbidden();
        }

        $auction = Auction::factory()->create();
        $this->actingAs($auction->listing->seller)
            ->post(route('auctions.store', $auction->listing), $this->payload())
            ->assertForbidden();

        $this->assertDatabaseCount('auctions', 1);
    }

    public function test_auction_items_cannot_be_bought_edited_or_deactivated(): void
    {
        $auction = Auction::factory()->create();
        $listing = $auction->listing;

        $this->actingAs(User::factory()->create())
            ->get(route('listings.show', $listing))
            ->assertOk()
            ->assertSee('Starting bid')
            ->assertDontSee('Request to buy');
        $this->post(route('orders.store', $listing))->assertSessionHas('error');

        $this->actingAs($listing->seller);
        $this->get(route('seller.listings.edit', $listing))->assertForbidden();
        $this->patch(route('seller.listings.toggle-status', $listing))->assertSessionHas('error');
        $this->get(route('seller.listings.index'))->assertOk()->assertSee('Manage auction');

        $this->assertSame(Listing::STATUS_ACTIVE, $listing->fresh()->status);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_starting_an_auction_cancels_open_purchase_requests(): void
    {
        $listing = Listing::factory()->create();
        $order = app(OrderService::class)->requestPurchase(User::factory()->create(), $listing);

        $this->actingAs($listing->seller)->post(route('auctions.store', $listing), $this->payload());

        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);

        $this->actingAs($order->buyer)
            ->patch(route('orders.confirm', $order))
            ->assertSessionHas('error');
        $this->assertSame(Listing::STATUS_ACTIVE, $listing->fresh()->status);
    }

    public function test_seller_can_change_settings_before_the_first_bid_but_not_after(): void
    {
        $auction = Auction::factory()->scheduled()->create();
        $this->actingAs($auction->listing->seller);

        $this->put(route('auctions.update', $auction), $this->payload(['starting_price' => '750']))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');
        $this->assertSame('750.00', $auction->fresh()->starting_price);
        $this->assertSame('750.00', $auction->listing->fresh()->price);

        $this->addHighestBid($auction->fresh(), '750.00');

        $this->put(route('auctions.update', $auction), $this->payload(['starting_price' => '5000']))
            ->assertSessionHas('error');
        $this->patch(route('auctions.cancel', $auction))->assertSessionHas('error');
        $this->assertSame('750.00', $auction->fresh()->starting_price);
        $this->assertTrue($auction->fresh()->isOpen());
    }

    public function test_editing_a_running_auction_keeps_its_start_time(): void
    {
        $auction = Auction::factory()->create();
        $start = $auction->starts_at->toDateTimeString();

        $this->actingAs($auction->listing->seller)
            ->put(route('auctions.update', $auction), $this->payload())
            ->assertSessionHasNoErrors();

        $this->assertSame($start, $auction->fresh()->starts_at->toDateTimeString());
    }

    public function test_seller_can_cancel_an_auction_without_bids_and_relist(): void
    {
        $auction = Auction::factory()->create();
        $listing = $auction->listing;
        $this->actingAs($listing->seller);

        $this->patch(route('auctions.cancel', $auction))->assertSessionHas('success');

        $this->assertSame(Auction::STATUS_CANCELLED, $auction->fresh()->status);
        $this->assertSame(Listing::STATUS_INACTIVE, $listing->fresh()->status);
        $this->assertFalse($listing->fresh()->isAuction());

        $this->post(route('auctions.store', $listing), $this->payload())->assertSessionHas('success');
        $this->assertSame(2, $listing->auctions()->count());
        $this->assertTrue($listing->fresh()->hasOpenAuction());
    }

    public function test_original_asking_price_returns_after_an_unsuccessful_auction(): void
    {
        foreach (['cancelled', 'no bids', 'winner cancels'] as $case) {
            $listing = Listing::factory()->create(['price' => '5000.00']);
            $this->actingAs($listing->seller)->post(route('auctions.store', $listing), $this->payload(['starts_at' => '']));
            $auction = $listing->auctions()->firstOrFail();
            $this->assertSame('500.00', $listing->fresh()->price);

            if ($case === 'cancelled') {
                app(AuctionService::class)->cancel($auction);
            } else {
                if ($case === 'winner cancels') {
                    $this->addHighestBid($auction, '700.00');
                }
                $auction->update(['ends_at' => now()->subMinute()]);
                app(AuctionService::class)->close($auction);
                if ($case === 'winner cancels') {
                    app(OrderService::class)->cancel($auction->fresh()->order);
                }
            }

            $this->assertSame('5000.00', $listing->fresh()->price, $case);
            $this->assertSame(Listing::STATUS_INACTIVE, $listing->fresh()->status, $case);
        }
    }

    public function test_highest_bidder_wins_and_can_confirm_the_order_at_the_winning_price(): void
    {
        $auction = Auction::factory()->create();
        $winner = User::factory()->create();
        $this->addHighestBid($auction, '1000.00');
        $this->addHighestBid($auction, '1350.50', $winner);

        $this->travelTo($auction->ends_at);
        $this->artisan('auctions:close')->assertSuccessful();

        $auction->refresh();
        $order = Order::firstOrFail();
        $this->assertSame(Auction::STATUS_WON, $auction->status);
        $this->assertSame($order->id, $auction->order_id);
        $this->assertSame($winner->id, $order->buyer_id);
        $this->assertSame('1350.50', $order->price);
        $this->assertSame(Order::STATUS_PENDING, $order->status);
        $this->assertSame(Listing::STATUS_RESERVED, $auction->listing->fresh()->status);

        $this->actingAs($winner)
            ->get(route('listings.show', $auction->listing))
            ->assertOk()
            ->assertSee('You won this auction')
            ->assertSee('Review and confirm');
        $this->get(route('orders.show', $order))->assertOk()->assertSee('৳ 1,350.50');
        $this->patch(route('orders.confirm', $order))->assertSessionHas('success');

        $this->assertSame(Order::STATUS_CONFIRMED, $order->fresh()->status);

        $this->actingAs($auction->listing->seller)
            ->get(route('auctions.show', $auction))
            ->assertOk()
            ->assertSee('Open the sale');
    }

    public function test_auction_without_bids_returns_the_item_to_the_seller(): void
    {
        $auction = Auction::factory()->ended()->create();

        app(AuctionService::class)->close($auction);

        $this->assertSame(Auction::STATUS_NO_BIDS, $auction->fresh()->status);
        $this->assertSame(Listing::STATUS_INACTIVE, $auction->listing->fresh()->status);
        $this->assertFalse($auction->listing->fresh()->isAuction());
        $this->assertDatabaseCount('orders', 0);

        $this->actingAs($auction->listing->seller)
            ->get(route('auctions.show', $auction))
            ->assertOk()
            ->assertSee('Ended without bids');
    }

    public function test_ended_auctions_close_when_any_page_opens_and_only_once(): void
    {
        $auction = Auction::factory()->ended()->create();
        $this->addHighestBid($auction, '1200.00');

        $this->get(route('home'))->assertOk()->assertDontSee($auction->listing->title);
        $this->get(route('home'))->assertOk();
        app(AuctionService::class)->close($auction);

        $this->assertSame(Auction::STATUS_WON, $auction->fresh()->status);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_running_auction_is_not_closed_early(): void
    {
        $auction = Auction::factory()->create();
        $this->addHighestBid($auction, '1200.00');

        app(AuctionService::class)->close($auction);

        $this->assertTrue($auction->fresh()->isOpen());
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_seller_can_release_the_item_only_after_the_confirmation_deadline(): void
    {
        $auction = Auction::factory()->ended()->create();
        $this->addHighestBid($auction, '1200.00');
        app(AuctionService::class)->close($auction);
        $url = route('auctions.release-winner', $auction);

        $this->actingAs($auction->listing->seller)->patch($url)->assertSessionHas('error');
        $this->assertSame(Order::STATUS_PENDING, Order::firstOrFail()->status);

        $this->travelTo(now()->addHours(Auction::CONFIRM_HOURS)->addMinute());

        $this->get(route('auctions.show', $auction))->assertOk()->assertSee('Release the item');
        $this->patch($url)->assertSessionHas('success');
        $this->assertSame(Order::STATUS_CANCELLED, Order::firstOrFail()->status);
        $this->assertSame(Listing::STATUS_INACTIVE, $auction->listing->fresh()->status);
        $this->assertTrue($auction->listing->fresh()->canStartAuction());
    }

    public function test_seller_cannot_release_the_item_after_the_winner_confirmed(): void
    {
        $auction = Auction::factory()->ended()->create();
        $this->addHighestBid($auction, '1200.00');
        app(AuctionService::class)->close($auction);
        app(OrderService::class)->confirm(Order::firstOrFail());

        $this->travelTo(now()->addDays(5));

        $this->actingAs($auction->listing->seller)
            ->patch(route('auctions.release-winner', $auction))
            ->assertSessionHas('error');
        $this->assertSame(Order::STATUS_CONFIRMED, Order::firstOrFail()->status);
    }

    public function test_winner_who_cancels_returns_the_item_to_the_seller_as_hidden(): void
    {
        $auction = Auction::factory()->ended()->create();
        $bid = $this->addHighestBid($auction, '1200.00');
        app(AuctionService::class)->close($auction);

        $this->actingAs($bid->bidder)
            ->patch(route('orders.cancel', Order::firstOrFail()))
            ->assertSessionHas('success');

        $listing = $auction->listing->fresh();
        $this->assertSame(Listing::STATUS_INACTIVE, $listing->status);
        $this->assertSame(Listing::SALE_FIXED, $listing->sale_type);
    }

    public function test_bid_history_shows_every_bid_with_masked_names(): void
    {
        $auction = Auction::factory()->create();
        $bidder = User::factory()->create(['name' => 'Nusrat Mim', 'email' => 'private@example.com']);
        $this->addHighestBid($auction, '1000.00', $bidder);
        $this->addHighestBid($auction, '1150.00');

        $this->get(route('listings.show', $auction->listing))
            ->assertOk()
            ->assertSee('Current bid')
            ->assertSee('Bid history (2)')
            ->assertSeeInOrder(['৳ 1,150', '৳ 1,000'])
            ->assertSee('N***m')
            ->assertDontSee('Nusrat Mim')
            ->assertDontSee('private@example.com');

        $this->get(route('home'))->assertOk()->assertSee('Current bid')->assertSee('৳ 1,150');
    }
}
