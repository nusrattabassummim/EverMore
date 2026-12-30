<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\Listing;
use App\Models\User;
use App\Services\BidService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WatchlistTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_saves_an_item_once_and_removes_it(): void
    {
        $listing = Listing::factory()->create(['title' => 'Blue Kettle']);
        $buyer = User::factory()->create();

        $this->actingAs($buyer)->get(route('listings.show', $listing))->assertSee('Save to watchlist');
        $this->post(route('watchlist.store', $listing))->assertSessionHas('success');
        $this->post(route('watchlist.store', $listing))->assertSessionHas('success');
        $this->assertDatabaseCount('watchlist_items', 1);

        $this->get(route('listings.show', $listing))->assertSee('Remove from watchlist');
        $this->get(route('watchlist.index'))->assertOk()->assertSee('Blue Kettle')->assertSee('Available');

        $this->delete(route('watchlist.destroy', $listing))->assertSessionHas('success');
        $this->get(route('watchlist.index'))->assertSee('Nothing saved yet');
    }

    public function test_watchlist_shows_when_a_saved_item_is_no_longer_available(): void
    {
        $listing = Listing::factory()->create(['title' => 'Oak Table']);
        $buyer = User::factory()->create();
        $buyer->watchlistItems()->create(['listing_id' => $listing->id]);
        $listing->update(['status' => Listing::STATUS_SOLD]);

        $this->actingAs($buyer)->get(route('watchlist.index'))->assertOk()
            ->assertSee('Oak Table')->assertSee('Sold')->assertDontSee(route('listings.show', $listing).'"', false);
    }

    public function test_watchlist_follows_auction_activity(): void
    {
        $listing = Listing::factory()->create(['sale_type' => Listing::SALE_AUCTION, 'price' => 100]);
        $auction = Auction::factory()->create(['listing_id' => $listing->id, 'starting_price' => 100, 'min_increment' => 10]);
        $watcher = User::factory()->create();
        $watcher->watchlistItems()->create(['listing_id' => $listing->id]);

        app(BidService::class)->place(User::factory()->create(), $auction, '750');

        $this->actingAs($watcher)->get(route('watchlist.index'))->assertOk()
            ->assertSee('Current bid')->assertSee('৳ 750')->assertSee('1 bid');
    }

    public function test_watchlists_are_private_and_owners_and_hidden_items_are_refused(): void
    {
        $listing = Listing::factory()->create(['title' => 'Private Pick']);
        $hidden = Listing::factory()->inactive()->create();
        $buyer = User::factory()->create();
        $buyer->watchlistItems()->create(['listing_id' => $listing->id]);

        $this->get(route('watchlist.index'))->assertRedirect(route('login'));
        $this->post(route('watchlist.store', $listing))->assertRedirect(route('login'));

        $this->actingAs($listing->seller)->post(route('watchlist.store', $listing))->assertForbidden();

        $this->actingAs(User::factory()->create())->get(route('watchlist.index'))->assertDontSee('Private Pick');
        $this->post(route('watchlist.store', $hidden))->assertForbidden();
        $this->delete(route('watchlist.destroy', $listing));

        $this->assertDatabaseCount('watchlist_items', 1);
    }
}
