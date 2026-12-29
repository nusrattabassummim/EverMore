<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuyerOrderTest extends TestCase
{
    use RefreshDatabase;

    private function requestItem(User $buyer, Listing $listing): Order
    {
        $this->actingAs($buyer)->post(route('orders.store', $listing));

        return Order::query()->where('buyer_id', $buyer->id)->latest('id')->firstOrFail();
    }

    public function test_guests_must_log_in_to_buy_or_see_orders(): void
    {
        $listing = Listing::factory()->create();

        $this->get(route('listings.show', $listing))->assertOk()->assertSee('Log in to buy');
        $this->post(route('orders.store', $listing))->assertRedirect(route('login'));
        $this->get(route('orders.index'))->assertRedirect(route('login'));
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_buyer_can_request_review_and_confirm_an_item_at_the_same_price(): void
    {
        $buyer = User::factory()->create();
        $listing = Listing::factory()->create(['title' => 'Walton Fridge', 'price' => '18500.50']);

        $this->actingAs($buyer)
            ->get(route('listings.show', $listing))
            ->assertSee('৳ 18,500.50')
            ->assertSee('Request to buy');

        $order = $this->requestItem($buyer, $listing);

        $this->assertSame(Order::STATUS_PENDING, $order->status);
        $this->assertSame($listing->user_id, $order->seller_id);
        $this->assertSame(Listing::STATUS_ACTIVE, $listing->fresh()->status);

        $this->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Review Your Order')
            ->assertSee('৳ 18,500.50');

        $this->patch(route('orders.confirm', $order))
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertSame(Order::STATUS_CONFIRMED, $order->status);
        $this->assertSame('18500.50', $order->price);
        $this->assertNotNull($order->confirmed_at);
        $this->assertSame(Listing::STATUS_RESERVED, $listing->fresh()->status);

        $this->get(route('orders.show', $order))
            ->assertSee('Agreed price')
            ->assertSee('৳ 18,500.50')
            ->assertSee('Confirmed');
    }

    public function test_price_sent_by_the_browser_is_ignored(): void
    {
        $buyer = User::factory()->create();
        $listing = Listing::factory()->create(['price' => '5000.00']);

        $this->actingAs($buyer)->post(route('orders.store', $listing), [
            'price' => '1',
            'seller_id' => $buyer->id,
            'status' => Order::STATUS_HANDED_OVER,
        ]);

        $order = Order::firstOrFail();
        $this->assertSame('5000.00', $order->price);
        $this->assertSame($listing->user_id, $order->seller_id);
        $this->assertSame(Order::STATUS_PENDING, $order->status);
    }

    public function test_confirming_stops_when_the_asking_price_changed(): void
    {
        $buyer = User::factory()->create();
        $listing = Listing::factory()->create(['price' => '1000.00']);
        $order = $this->requestItem($buyer, $listing);

        $listing->update(['price' => '1200.00']);

        $this->patch(route('orders.confirm', $order))->assertSessionHas('error');

        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
        $this->assertSame(Listing::STATUS_ACTIVE, $listing->fresh()->status);

        $newOrder = $this->requestItem($buyer, $listing);
        $this->assertSame('1200.00', $newOrder->price);
        $this->patch(route('orders.confirm', $newOrder))->assertSessionHas('success');
        $this->assertSame(Order::STATUS_CONFIRMED, $newOrder->fresh()->status);
    }

    public function test_seller_cannot_buy_their_own_listing(): void
    {
        $seller = User::factory()->create();
        $listing = Listing::factory()->for($seller, 'seller')->create();

        $this->actingAs($seller)
            ->get(route('listings.show', $listing))
            ->assertDontSee('Request to buy');

        $this->post(route('orders.store', $listing))
            ->assertRedirect(route('listings.show', $listing))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_unavailable_items_cannot_be_requested(): void
    {
        $buyer = User::factory()->create();

        foreach ([Listing::STATUS_INACTIVE, Listing::STATUS_RESERVED, Listing::STATUS_SOLD] as $status) {
            $listing = Listing::factory()->create(['status' => $status]);

            $this->actingAs($buyer)
                ->post(route('orders.store', $listing))
                ->assertRedirect(route('orders.index'))
                ->assertSessionHas('error');
        }

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_requesting_twice_does_not_create_a_duplicate_order(): void
    {
        $buyer = User::factory()->create();
        $listing = Listing::factory()->create();

        $first = $this->requestItem($buyer, $listing);
        $second = $this->requestItem($buyer, $listing);

        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_only_one_of_two_buyers_can_confirm_the_same_item(): void
    {
        $listing = Listing::factory()->create();
        $firstBuyer = User::factory()->create();
        $secondBuyer = User::factory()->create();

        $firstOrder = $this->requestItem($firstBuyer, $listing);
        $secondOrder = $this->requestItem($secondBuyer, $listing);

        $this->actingAs($secondBuyer)
            ->patch(route('orders.confirm', $secondOrder))
            ->assertSessionHas('success');

        $this->actingAs($firstBuyer)
            ->patch(route('orders.confirm', $firstOrder))
            ->assertSessionHas('error');

        $this->assertSame(Order::STATUS_CONFIRMED, $secondOrder->fresh()->status);
        $this->assertSame(Order::STATUS_CANCELLED, $firstOrder->fresh()->status);
        $this->assertSame('Another buyer confirmed this item first.', $firstOrder->fresh()->cancel_reason);
    }

    public function test_database_refuses_two_live_orders_for_one_listing(): void
    {
        $listing = Listing::factory()->create();
        Order::factory()->create(['listing_id' => $listing->id, 'active_listing_id' => $listing->id]);

        try {
            Order::factory()->create(['listing_id' => $listing->id, 'active_listing_id' => $listing->id]);
            $refused = false;
        } catch (UniqueConstraintViolationException) {
            $refused = true;
        }

        $this->assertTrue($refused);
    }

    public function test_cancelling_a_confirmed_order_makes_the_item_available_again(): void
    {
        $buyer = User::factory()->create();
        $listing = Listing::factory()->create();
        $order = $this->requestItem($buyer, $listing);
        $this->patch(route('orders.confirm', $order));

        $this->patch(route('orders.cancel', $order))->assertSessionHas('success');

        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
        $this->assertNull($order->fresh()->active_listing_id);
        $this->assertSame(Listing::STATUS_ACTIVE, $listing->fresh()->status);

        $otherBuyer = User::factory()->create();
        $newOrder = $this->requestItem($otherBuyer, $listing);
        $this->patch(route('orders.confirm', $newOrder))->assertSessionHas('success');
    }

    public function test_order_cannot_be_cancelled_after_the_seller_starts_preparing(): void
    {
        $order = Order::factory()->create(['status' => Order::STATUS_PREPARING]);

        $this->actingAs($order->buyer)
            ->patch(route('orders.cancel', $order))
            ->assertSessionHas('error');

        $this->assertSame(Order::STATUS_PREPARING, $order->fresh()->status);
    }

    public function test_buyers_only_see_and_control_their_own_orders(): void
    {
        $order = Order::factory()->create(['item_title' => 'Private Camera Order']);
        $stranger = User::factory()->create();

        $this->actingAs($order->buyer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Private Camera Order');

        $this->actingAs($stranger)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertDontSee('Private Camera Order');

        $this->get(route('orders.show', $order))->assertForbidden();
        $this->patch(route('orders.confirm', $order))->assertForbidden();
        $this->patch(route('orders.cancel', $order))->assertForbidden();
        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);
    }

    public function test_buyer_can_open_the_product_page_after_buying_but_strangers_cannot(): void
    {
        $buyer = User::factory()->create();
        $listing = Listing::factory()->create();
        $order = $this->requestItem($buyer, $listing);
        $this->patch(route('orders.confirm', $order));

        $this->get(route('listings.show', $listing))
            ->assertOk()
            ->assertSee('View your order');

        $this->actingAs(User::factory()->create())
            ->get(route('listings.show', $listing))
            ->assertForbidden();
    }

    public function test_account_with_orders_or_listings_cannot_be_deleted(): void
    {
        $order = Order::factory()->create();

        foreach ([$order->buyer, $order->seller] as $user) {
            $this->actingAs($user)
                ->from('/profile')
                ->delete('/profile', ['password' => 'password'])
                ->assertSessionHasErrorsIn('userDeletion', 'password')
                ->assertRedirect('/profile');

            $this->assertNotNull($user->fresh());
        }
    }
}
