<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FreeListingTest extends TestCase
{
    use RefreshDatabase;

    public function test_free_and_low_cost_filters_show_only_matching_fixed_price_items(): void
    {
        Listing::factory()->free()->create(['title' => 'Gift Book']);
        Listing::factory()->create(['title' => 'Cheap Mug', 'price' => Listing::LOW_COST_MAX]);
        Listing::factory()->create(['title' => 'Costly Phone', 'price' => Listing::LOW_COST_MAX + 0.01]);
        $auctioned = Listing::factory()->create(['title' => 'Auctioned Lamp', 'price' => 50, 'sale_type' => Listing::SALE_AUCTION]);
        Auction::factory()->create(['listing_id' => $auctioned->id]);

        $this->get(route('catalog.index', ['offer' => 'free']))->assertOk()
            ->assertSee('Gift Book')->assertDontSee('Cheap Mug')->assertDontSee('Costly Phone')->assertDontSee('Auctioned Lamp');

        $this->get(route('catalog.index', ['offer' => 'low_cost']))->assertOk()
            ->assertSee('Cheap Mug')->assertDontSee('Gift Book')->assertDontSee('Costly Phone')->assertDontSee('Auctioned Lamp');

        $this->get(route('catalog.index', ['offer' => 'nonsense']))->assertOk()->assertSee('Costly Phone');
        $this->get('/catalog?offer[]=free')->assertOk()->assertSee('Costly Phone');
    }

    public function test_offer_filter_works_with_search_and_stays_in_page_links(): void
    {
        Listing::factory()->count(13)->free()->create(['title' => 'Free Novel']);
        Listing::factory()->free()->create(['title' => 'Free Chair', 'description' => 'Wood', 'brand' => null]);

        $this->get(route('search.index', ['q' => 'Novel', 'offer' => 'free']))->assertOk()
            ->assertSee('Free Novel')->assertDontSee('Free Chair')->assertSee('offer=free&amp;page=2', false);
    }

    public function test_seller_gives_an_item_away_and_a_buyer_gets_it_for_nothing(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();

        $this->actingAs($seller)->get(route('seller.listings.create'))->assertOk()->assertSee('Give this item away for free');
        $this->post(route('seller.listings.store'), [
            'title' => 'Old Textbook', 'description' => 'Still readable.', 'category_id' => Category::factory()->create()->id,
            'price' => '0', 'condition' => 'good', 'functionality' => 'fully_functional',
        ])->assertSessionHasNoErrors();

        $listing = Listing::firstWhere('title', 'Old Textbook');
        $this->assertTrue($listing->isFree());

        $this->actingAs($buyer)->get(route('listings.show', $listing))->assertOk()->assertSee('Free');
        $this->post(route('orders.store', $listing));
        $order = Order::firstWhere('listing_id', $listing->id);
        $this->patch(route('orders.confirm', $order))->assertSessionHas('success');

        $this->assertSame('0.00', $order->fresh()->price);
        $this->assertSame(Listing::STATUS_RESERVED, $listing->fresh()->status);
    }

    public function test_low_cost_badge_is_shown_only_for_cheap_fixed_price_items(): void
    {
        $cheap = Listing::factory()->create(['price' => 150]);
        $normal = Listing::factory()->create(['price' => 5000]);

        $this->get(route('listings.show', $cheap))->assertSee('Low cost');
        $this->get(route('listings.show', $normal))->assertDontSee('Low cost');
    }
}
