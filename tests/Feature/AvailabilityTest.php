<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_seller_change_hides_item_cancels_requests_and_records_history(): void
    {
        $listing = Listing::factory()->create();
        $order = Order::factory()->create(['listing_id' => $listing->id]);

        $this->actingAs($listing->seller)
            ->patch(route('seller.listings.status', $listing), ['status' => Listing::STATUS_UNAVAILABLE])
            ->assertSessionHas('success');

        $this->assertSame(Listing::STATUS_UNAVAILABLE, $listing->fresh()->status);
        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
        $this->assertDatabaseHas('listing_status_changes', ['listing_id' => $listing->id, 'to_status' => 'unavailable']);
        $this->actingAs(User::factory()->create())->get(route('listings.show', $listing))->assertForbidden();
    }

    public function test_reserved_item_is_locked_and_only_the_owner_can_change_status(): void
    {
        $listing = Listing::factory()->create();
        $orders = app(OrderService::class);
        $orders->confirm($orders->requestPurchase(User::factory()->create(), $listing));

        $this->actingAs($listing->seller)
            ->patch(route('seller.listings.status', $listing), ['status' => Listing::STATUS_WITHDRAWN])
            ->assertSessionHas('error');
        $this->actingAs(User::factory()->create())
            ->patch(route('seller.listings.status', $listing), ['status' => Listing::STATUS_WITHDRAWN])
            ->assertForbidden();

        $this->assertSame(Listing::STATUS_RESERVED, $listing->fresh()->status);
    }

    public function test_sold_elsewhere_is_final(): void
    {
        $listing = Listing::factory()->create();
        $this->actingAs($listing->seller)->patch(route('seller.listings.status', $listing), ['status' => 'sold']);
        $this->patch(route('seller.listings.status', $listing), ['status' => 'active'])->assertSessionHas('error');

        $this->assertSame(Listing::STATUS_SOLD, $listing->fresh()->status);
    }
}
