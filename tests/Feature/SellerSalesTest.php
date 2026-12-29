<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SellerSalesTest extends TestCase
{
    use RefreshDatabase;

    private function confirmedOrder(array $listingAttributes = []): Order
    {
        $listing = Listing::factory()->create($listingAttributes);
        $service = app(OrderService::class);

        return $service->confirm($service->requestPurchase(User::factory()->create(), $listing));
    }

    public function test_guests_cannot_see_sales(): void
    {
        $order = $this->confirmedOrder();

        $this->get(route('sales.index'))->assertRedirect(route('login'));
        $this->get(route('sales.show', $order))->assertRedirect(route('login'));
        $this->patch(route('sales.update-status', $order))->assertRedirect(route('login'));
    }

    public function test_seller_sees_only_their_own_confirmed_sales(): void
    {
        $mine = $this->confirmedOrder(['title' => 'My Sold Bicycle', 'price' => '7500.00']);
        $this->confirmedOrder(['title' => 'Other Seller Item']);

        $pendingListing = Listing::factory()->for($mine->seller, 'seller')->create(['title' => 'Only Requested Lamp']);
        $pending = app(OrderService::class)->requestPurchase(User::factory()->create(), $pendingListing);

        $this->actingAs($mine->seller)
            ->get(route('sales.index'))
            ->assertOk()
            ->assertSee('My Sold Bicycle')
            ->assertSee('৳ 7,500')
            ->assertSee($mine->buyer->name)
            ->assertDontSee('Other Seller Item')
            ->assertDontSee('Only Requested Lamp')
            ->assertViewHas('toPrepareCount', 1);

        $this->get(route('sales.show', $mine))
            ->assertOk()
            ->assertSee($mine->buyer->email)
            ->assertSee('Start preparing');

        // Buyer details stay private until the buyer confirms.
        $this->get(route('sales.show', $pending))->assertForbidden();
    }

    public function test_seller_moves_an_order_through_every_step_and_the_buyer_sees_it(): void
    {
        $order = $this->confirmedOrder();

        $steps = [
            Order::STATUS_PREPARING => 'Preparing',
            Order::STATUS_READY => 'Ready for courier',
            Order::STATUS_HANDED_OVER => 'Handed over to courier',
        ];

        foreach ($steps as $status => $label) {
            $this->actingAs($order->seller)
                ->patch(route('sales.update-status', $order), ['status' => $status])
                ->assertRedirect(route('sales.show', $order))
                ->assertSessionHas('success');

            $this->assertSame($status, $order->fresh()->status);
            $this->assertSame(Listing::STATUS_SOLD, $order->listing->fresh()->status);

            $this->actingAs($order->buyer)
                ->get(route('orders.index'))
                ->assertOk()
                ->assertSee($label);
        }

        $order->refresh();
        $this->assertNotNull($order->preparing_at);
        $this->assertNotNull($order->ready_at);
        $this->assertNotNull($order->handed_over_at);
        $this->assertNull($order->nextFulfilmentStatus());
    }

    public function test_steps_cannot_be_skipped_repeated_or_invented(): void
    {
        $order = $this->confirmedOrder();
        $url = route('sales.update-status', $order);

        $this->actingAs($order->seller);

        $this->patch($url, ['status' => Order::STATUS_HANDED_OVER])->assertSessionHas('error');
        $this->patch($url, ['status' => 'delivered'])->assertSessionHasErrors(['status']);
        $this->patch($url, ['status' => Order::STATUS_CANCELLED])->assertSessionHasErrors(['status']);
        $this->patch($url, [])->assertSessionHasErrors(['status']);
        $this->assertSame(Order::STATUS_CONFIRMED, $order->fresh()->status);

        $this->patch($url, ['status' => Order::STATUS_PREPARING])->assertSessionHas('success');
        $this->patch($url, ['status' => Order::STATUS_PREPARING])->assertSessionHas('error');
        $this->assertSame(Order::STATUS_PREPARING, $order->fresh()->status);
    }

    public function test_other_sellers_and_the_buyer_cannot_update_the_order(): void
    {
        $order = $this->confirmedOrder();
        $otherSeller = $this->confirmedOrder()->seller;

        foreach ([$otherSeller, $order->buyer] as $user) {
            $this->actingAs($user)->get(route('sales.show', $order))->assertForbidden();
            $this->actingAs($user)
                ->patch(route('sales.update-status', $order), ['status' => Order::STATUS_PREPARING])
                ->assertForbidden();
        }

        $this->assertSame(Order::STATUS_CONFIRMED, $order->fresh()->status);
    }

    public function test_seller_can_cancel_a_confirmed_sale_only_before_preparing(): void
    {
        $order = $this->confirmedOrder();
        $url = route('sales.cancel', $order);

        $this->actingAs($order->buyer)->patch($url)->assertForbidden();
        $this->actingAs(User::factory()->create())->patch($url)->assertForbidden();

        $this->actingAs($order->seller)->get(route('sales.show', $order))->assertSee('Cancel sale');
        $this->patch($url)->assertSessionHas('success');
        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
        $this->assertSame('Cancelled by the seller.', $order->fresh()->cancel_reason);
        $this->assertSame(Listing::STATUS_ACTIVE, $order->listing->fresh()->status);

        $started = $this->confirmedOrder();
        app(OrderService::class)->advanceFulfilment($started, Order::STATUS_PREPARING);
        $this->actingAs($started->seller)->patch(route('sales.cancel', $started))->assertSessionHas('error');
        $this->assertSame(Order::STATUS_PREPARING, $started->fresh()->status);
    }

    public function test_cancelled_sale_cannot_be_fulfilled_and_is_not_counted_in_the_total(): void
    {
        $order = $this->confirmedOrder(['price' => '900.00']);
        app(OrderService::class)->cancel($order);

        $this->actingAs($order->seller)
            ->patch(route('sales.update-status', $order), ['status' => Order::STATUS_PREPARING])
            ->assertSessionHas('error');

        $this->get(route('sales.index'))
            ->assertOk()
            ->assertSee('Cancelled')
            ->assertViewHas('salesTotal', 0);

        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
    }
}
