<?php

namespace Tests\Feature;

use App\Exceptions\AuctionException;
use App\Models\Auction;
use App\Models\Bid;
use App\Models\Order;
use App\Models\User;
use App\Services\BidService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BiddingTest extends TestCase
{
    use RefreshDatabase;

    private function bid(User $user, Auction $auction, string $amount): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($user)
            ->from(route('listings.show', $auction->listing_id))
            ->post(route('bids.store', $auction), ['amount' => $amount]);
    }

    public function test_guests_can_watch_but_must_log_in_to_bid(): void
    {
        $auction = Auction::factory()->create();

        $this->get(route('listings.show', $auction->listing))->assertOk()->assertSee('Log in to bid');
        $this->post(route('bids.store', $auction), ['amount' => '1000'])->assertRedirect(route('login'));
        $this->assertDatabaseCount('bids', 0);
    }

    public function test_buyer_can_place_the_first_bid_at_the_starting_price(): void
    {
        $auction = Auction::factory()->create();
        $buyer = User::factory()->create();

        $this->actingAs($buyer)
            ->get(route('listings.show', $auction->listing))
            ->assertOk()
            ->assertSee('Place bid');

        $this->bid($buyer, $auction, '1000')->assertSessionHas('success');

        $auction->refresh();
        $this->assertTrue($auction->hasBids());
        $this->assertSame('1000.00', $auction->currentPrice());
        $this->assertSame('1100.00', $auction->minimumBid());

        $this->get(route('listings.show', $auction->listing))
            ->assertOk()
            ->assertSee('You have the highest bid.')
            ->assertSee('Bid history (1)');
    }

    public function test_highest_bid_moves_up_and_every_bid_is_kept(): void
    {
        $auction = Auction::factory()->create();
        $first = User::factory()->create();
        $second = User::factory()->create();

        $this->bid($first, $auction, '1000')->assertSessionHas('success');
        $this->bid($second, $auction, '1100')->assertSessionHas('success');
        $this->bid($first, $auction, '1500.75')->assertSessionHas('success');

        $this->assertSame('1500.75', $auction->fresh()->currentPrice());
        $this->assertSame($first->id, $auction->fresh()->highestBid->user_id);
        $this->assertDatabaseCount('bids', 3);

        $this->actingAs($second)
            ->get(route('listings.show', $auction->listing))
            ->assertSee('You have been outbid.');
    }

    public function test_bids_below_the_minimum_are_rejected(): void
    {
        $auction = Auction::factory()->create();

        $this->bid(User::factory()->create(), $auction, '999.99')->assertSessionHas('error');
        $this->bid(User::factory()->create(), $auction, '1000')->assertSessionHas('success');
        $this->bid(User::factory()->create(), $auction, '1000')->assertSessionHas('error');
        $this->bid(User::factory()->create(), $auction, '1099.99')->assertSessionHas('error');

        $this->assertDatabaseCount('bids', 1);
        $this->assertSame('1000.00', $auction->fresh()->currentPrice());
    }

    public function test_badly_formatted_bids_are_rejected(): void
    {
        $auction = Auction::factory()->create();

        foreach (['', 'abc', '-5000', '1500.555', '99999999999'] as $amount) {
            $this->bid(User::factory()->create(), $auction, $amount)->assertSessionHasErrors(['amount']);
        }

        $this->assertDatabaseCount('bids', 0);
    }

    public function test_seller_cannot_bid_on_their_own_listing(): void
    {
        $auction = Auction::factory()->create();

        $this->bid($auction->listing->seller, $auction, '1000')->assertForbidden();

        $this->get(route('listings.show', $auction->listing))->assertOk()->assertDontSee('Place bid');
        $this->assertDatabaseCount('bids', 0);
    }

    public function test_highest_bidder_cannot_raise_their_own_bid(): void
    {
        $auction = Auction::factory()->create();
        $buyer = User::factory()->create();

        $this->bid($buyer, $auction, '1000')->assertSessionHas('success');
        $this->bid($buyer, $auction, '2000')->assertSessionHas('error');

        $this->assertSame('1000.00', $auction->fresh()->currentPrice());
    }

    public function test_bids_are_refused_before_the_start_and_from_the_exact_end_time(): void
    {
        $auction = Auction::factory()->scheduled()->create();

        $this->bid(User::factory()->create(), $auction, '1000')->assertSessionHas('error');

        $this->travelTo($auction->starts_at);
        $this->bid(User::factory()->create(), $auction, '1000')->assertSessionHas('success');

        $this->travelTo($auction->ends_at->copy()->subSecond());
        $this->bid(User::factory()->create(), $auction, '1100')->assertSessionHas('success');

        $this->travelTo($auction->ends_at);
        $this->bid(User::factory()->create(), $auction, '5000')->assertSessionHas('error');

        $this->assertDatabaseCount('bids', 2);
        $this->assertSame('1100.00', Order::firstOrFail()->price);
    }

    public function test_bid_service_itself_refuses_a_bid_at_the_end_time(): void
    {
        $auction = Auction::factory()->create();
        $this->travelTo($auction->ends_at);

        try {
            app(BidService::class)->place(User::factory()->create(), $auction, '1000');
            $refused = false;
        } catch (AuctionException) {
            $refused = true;
        }

        $this->assertTrue($refused);
        $this->assertDatabaseCount('bids', 0);
    }

    public function test_cancelled_auctions_do_not_accept_bids(): void
    {
        $auction = Auction::factory()->create(['status' => Auction::STATUS_CANCELLED]);

        $this->bid(User::factory()->create(), $auction, '1000')->assertSessionHas('error');

        $this->assertDatabaseCount('bids', 0);
    }

    public function test_bid_from_an_old_page_is_checked_against_the_newest_highest_bid(): void
    {
        $auction = Auction::factory()->create();
        $oldCopy = Auction::findOrFail($auction->id);
        $service = app(BidService::class);

        $service->place(User::factory()->create(), $auction, '3000');

        try {
            $service->place(User::factory()->create(), $oldCopy, '1000');
            $refused = false;
        } catch (AuctionException) {
            $refused = true;
        }

        $this->assertTrue($refused);
        $this->assertSame('3000.00', $auction->fresh()->currentPrice());
        $this->assertSame(1, Bid::count());
    }

    public function test_status_endpoint_returns_the_newest_bid_without_private_data(): void
    {
        $auction = Auction::factory()->create();
        $bidder = User::factory()->create(['name' => 'Farhan Kabir', 'email' => 'secret@example.com']);
        app(BidService::class)->place($bidder, $auction, '1250');

        $response = $this->getJson(route('auctions.status', $auction))
            ->assertOk()
            ->assertJson([
                'is_live' => true,
                'price_label' => 'Current bid',
                'price' => '৳ 1,250',
                'minimum_bid' => '1350.00',
                'bid_count' => 1,
                'can_bid' => false,
                'order_url' => null,
            ]);

        $this->assertStringContainsString('F***r', $response->json('history_html'));
        $this->assertStringNotContainsString('Farhan Kabir', $response->json('history_html'));
        $this->assertStringNotContainsString('secret@example.com', $response->json('history_html'));
    }

    public function test_status_endpoint_closes_the_auction_and_links_only_the_winner_to_the_order(): void
    {
        $auction = Auction::factory()->create();
        $winner = User::factory()->create();
        app(BidService::class)->place($winner, $auction, '1000');

        $this->travelTo($auction->ends_at);

        $this->getJson(route('auctions.status', $auction))
            ->assertOk()
            ->assertJson(['is_open' => false, 'order_url' => null]);

        $order = Order::firstOrFail();
        $this->actingAs($winner)
            ->getJson(route('auctions.status', $auction))
            ->assertJson(['is_open' => false, 'order_url' => route('orders.show', $order)]);
    }
}
