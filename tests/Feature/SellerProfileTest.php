<?php

namespace Tests\Feature;

use App\Models\CourierProvider;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SellerProfileTest extends TestCase
{
    use RefreshDatabase;

    private function handedOver(User $seller, string $title): Order
    {
        $listing = Listing::factory()->create(['user_id' => $seller->id, 'title' => $title, 'status' => Listing::STATUS_SOLD]);

        return Order::factory()->create([
            'listing_id' => $listing->id, 'status' => Order::STATUS_HANDED_OVER,
            'confirmed_at' => now(), 'handed_over_at' => now(),
        ]);
    }

    public function test_guests_see_active_listings_and_completed_sales_but_no_private_details(): void
    {
        $seller = User::factory()->create(['name' => 'Karim Uddin', 'email' => 'private-seller@example.com']);
        Listing::factory()->create(['user_id' => $seller->id, 'title' => 'Active Fan']);
        Listing::factory()->inactive()->create(['user_id' => $seller->id, 'title' => 'Hidden Draft']);
        Listing::factory()->create(['title' => 'Someone Else Item']);
        $order = $this->handedOver($seller, 'Sold Bicycle');

        $this->get(route('sellers.show', $seller))->assertOk()
            ->assertSee('Karim Uddin')->assertSee('Active Fan')->assertSee('Sold Bicycle')
            ->assertDontSee('Hidden Draft')->assertDontSee('Someone Else Item')
            ->assertDontSee('private-seller@example.com')->assertDontSee($order->buyer->name);
    }

    public function test_only_finished_transactions_count_as_completed_sales(): void
    {
        $seller = User::factory()->create();
        $this->handedOver($seller, 'Without courier');
        $delivered = $this->handedOver($seller, 'Delivered parcel');
        $moving = $this->handedOver($seller, 'Moving parcel');
        Order::factory()->create(['listing_id' => Listing::factory()->create(['user_id' => $seller->id])->id]);

        foreach ([[$delivered, Shipment::STATUS_DELIVERED], [$moving, Shipment::STATUS_IN_TRANSIT]] as [$order, $status]) {
            Shipment::create([
                'order_id' => $order->id, 'courier_provider_id' => CourierProvider::value('id'), 'provider_reference' => "R{$order->id}",
                'status' => $status, 'pickup_phone' => '01712345678', 'pickup_address' => 'Mirpur',
            ]);
        }

        $this->assertEqualsCanonicalizing(
            ['Without courier', 'Delivered parcel'],
            $seller->sales()->completed()->pluck('item_title')->all()
        );
        $this->assertTrue($delivered->fresh()->isCompleted());
        $this->assertFalse($moving->fresh()->isCompleted());
        $this->get(route('sellers.show', $seller))->assertSee('Delivered parcel')->assertDontSee('Moving parcel');
    }

    public function test_seller_edits_only_their_own_profile_and_text_is_escaped(): void
    {
        $seller = User::factory()->create();

        $this->get(route('sellers.edit'))->assertRedirect(route('login'));
        $this->actingAs($seller)->get(route('sellers.edit'))->assertOk();
        $this->put(route('sellers.update'), ['location' => 'Uttara', 'bio' => '<script>alert(1)</script>'])
            ->assertRedirect(route('sellers.show', $seller));
        $this->put(route('sellers.update'), ['location' => 'Banani', 'bio' => '<script>alert(2)</script>']);

        $this->assertDatabaseCount('seller_profiles', 1);
        $this->get(route('sellers.show', $seller))->assertSee('Banani')->assertDontSee('<script>alert(2)', false);
        $this->put(route('sellers.update'), ['bio' => str_repeat('a', 1001)])->assertSessionHasErrors('bio');
    }

    public function test_product_page_links_to_the_seller(): void
    {
        $listing = Listing::factory()->create();

        $this->get(route('listings.show', $listing))->assertSee(route('sellers.show', $listing->seller), false);
    }
}
