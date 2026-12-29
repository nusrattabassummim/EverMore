<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_and_seller_are_told_and_messages_are_private(): void
    {
        $listing = Listing::factory()->create();
        $buyer = User::factory()->create();
        $orders = app(OrderService::class);
        $order = $orders->requestPurchase($buyer, $listing);

        $this->assertSame(0, $listing->seller->notifications()->count());

        $orders->confirm($order);

        $this->assertSame(1, $buyer->notifications()->count());
        $this->assertSame(1, $listing->seller->notifications()->count());

        $id = $buyer->notifications()->first()->id;
        $this->actingAs(User::factory()->create())->patch(route('notifications.open', $id))->assertNotFound();
        $this->actingAs($buyer)->get(route('notifications.index'))->assertSee('Order confirmed');
        $this->patch(route('notifications.open', $id))->assertRedirect(route('orders.show', $order));

        $this->assertSame(0, $buyer->unreadNotifications()->count());
    }

    public function test_cancelling_a_confirmed_order_tells_the_seller(): void
    {
        $listing = Listing::factory()->create();
        $orders = app(OrderService::class);
        $order = $orders->confirm($orders->requestPurchase(User::factory()->create(), $listing));

        $orders->cancel($order);

        $this->assertSame('Sale cancelled', $listing->seller->notifications()->get()->pluck('data.title')->sort()->last());
    }
}
