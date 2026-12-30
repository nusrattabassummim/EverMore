<?php

namespace Tests\Feature;

use App\Models\CourierProvider;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private function completedOrder(): Order
    {
        return Order::factory()->create([
            'status' => Order::STATUS_HANDED_OVER, 'confirmed_at' => now(), 'handed_over_at' => now(),
        ]);
    }

    public function test_buyer_and_seller_review_each_other_once(): void
    {
        $order = $this->completedOrder();

        $this->actingAs($order->buyer)->get(route('orders.show', $order))->assertSee('Send feedback');
        $this->post(route('reviews.store', $order), ['rating' => 4, 'comment' => 'Careful packing'])->assertSessionHas('success');
        $this->post(route('reviews.store', $order), ['rating' => 1])->assertSessionHas('error');
        $this->get(route('orders.show', $order))->assertSee('Careful packing')->assertDontSee('Send feedback');

        $this->assertSame('New feedback from the buyer', $order->seller->notifications()->first()->data['title']);

        $this->actingAs($order->seller)->get(route('sales.show', $order))->assertSee('Careful packing')->assertSee('Send feedback');
        $this->post(route('reviews.store', $order), ['rating' => 5])->assertSessionHas('success');

        $this->assertDatabaseCount('reviews', 2);
        $this->assertDatabaseHas('reviews', ['reviewer_id' => $order->buyer_id, 'reviewee_id' => $order->seller_id, 'rating' => 4]);
        $this->assertDatabaseHas('reviews', ['reviewer_id' => $order->seller_id, 'reviewee_id' => $order->buyer_id, 'rating' => 5]);
    }

    public function test_reviews_need_a_completed_order_and_a_participant(): void
    {
        $order = $this->completedOrder();
        $this->post(route('reviews.store', $order), ['rating' => 5])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->post(route('reviews.store', $order), ['rating' => 5])->assertForbidden();

        foreach ([Order::STATUS_PENDING, Order::STATUS_READY, Order::STATUS_CANCELLED] as $status) {
            $order->update(['status' => $status]);
            $this->actingAs($order->buyer)->post(route('reviews.store', $order), ['rating' => 5])->assertForbidden();
        }

        $order->update(['status' => Order::STATUS_HANDED_OVER]);
        $shipment = Shipment::create([
            'order_id' => $order->id, 'courier_provider_id' => CourierProvider::value('id'), 'provider_reference' => 'R1',
            'status' => Shipment::STATUS_IN_TRANSIT, 'pickup_phone' => '01712345678', 'pickup_address' => 'Mirpur',
        ]);
        $this->post(route('reviews.store', $order), ['rating' => 5])->assertForbidden();

        $shipment->update(['status' => Shipment::STATUS_DELIVERED]);
        $this->post(route('reviews.store', $order), ['rating' => 5])->assertSessionHas('success');
    }

    public function test_rating_must_be_one_to_five(): void
    {
        $order = $this->completedOrder();
        $this->actingAs($order->buyer);

        foreach ([null, 0, 6, 'great', 4.5] as $rating) {
            $this->post(route('reviews.store', $order), ['rating' => $rating])->assertSessionHasErrors('rating');
        }

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_seller_rating_uses_only_buyer_reviews_and_hides_the_reviewer_name(): void
    {
        $order = $this->completedOrder();
        $order->buyer->update(['name' => 'Salma Khatun']);
        $second = Order::factory()->create([
            'buyer_id' => $order->seller_id, 'status' => Order::STATUS_HANDED_OVER, 'confirmed_at' => now(), 'handed_over_at' => now(),
        ]);

        $this->actingAs($order->buyer)->post(route('reviews.store', $order), ['rating' => 4, 'comment' => 'Nice seller']);
        // Here the same person is the buyer, so this must not change their seller rating.
        $this->actingAs($second->seller)->post(route('reviews.store', $second), ['rating' => 1]);

        $this->assertSame('4.0', $order->seller->sellerRating());
        $this->assertNull($order->buyer->sellerRating());

        auth()->logout();
        $this->get(route('sellers.show', $order->seller))->assertOk()->assertSee('★ 4.0');
        $this->get(route('reviews.index', $order->seller))->assertOk()
            ->assertSee('Nice seller')->assertSee('S***n')->assertDontSee('Salma Khatun');
    }
}
