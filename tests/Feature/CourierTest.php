<?php

namespace Tests\Feature;

use App\Models\CourierProvider;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourierTest extends TestCase
{
    use RefreshDatabase;

    private function order(array $attributes = []): Order
    {
        return Order::factory()->create(['status' => Order::STATUS_READY, 'confirmed_at' => now()] + $attributes);
    }

    private function payload(string $code, ?string $reference = null): array
    {
        return [
            'courier_provider_id' => CourierProvider::where('code', $code)->value('id'),
            'provider_reference' => $reference,
            'pickup_phone' => '01712345678',
            'pickup_address' => 'Mirpur, Dhaka',
        ];
    }

    private array $delivery = ['delivery_name' => 'Rahim', 'delivery_phone' => '01812345678', 'delivery_address' => 'Uttara, Dhaka'];

    public function test_buyer_adds_details_then_seller_books_once(): void
    {
        $order = $this->order();

        $this->actingAs($order->seller)->post(route('shipments.store', $order), $this->payload('demo'))
            ->assertSessionHas('error');
        $this->actingAs($order->buyer)->patch(route('orders.delivery-details', $order), $this->delivery)
            ->assertSessionHas('success');
        $this->actingAs($order->seller)->get(route('shipments.create', $order))->assertOk()->assertSee('Uttara');
        $this->post(route('shipments.store', $order), $this->payload('demo'))->assertSessionHas('success');
        $this->post(route('shipments.store', $order), $this->payload('demo'))->assertSessionHas('error');

        $this->assertStringStartsWith('DEMO-', $order->fresh()->shipment->provider_reference);
        $this->get(route('sales.show', $order))->assertSee('Pickup requested');
        $this->actingAs($order->buyer)->get(route('orders.show', $order))->assertSee('Pickup requested');
    }

    public function test_manual_courier_needs_a_reference_and_outsiders_are_blocked(): void
    {
        $order = $this->order($this->delivery);

        $this->actingAs($order->seller)->post(route('shipments.store', $order), $this->payload('manual'))
            ->assertSessionHas('error');
        $this->actingAs($order->buyer)->post(route('shipments.store', $order), $this->payload('demo'))->assertForbidden();
        $this->actingAs(User::factory()->create())
            ->patch(route('orders.delivery-details', $order), $this->delivery)->assertForbidden();

        $this->assertDatabaseCount('shipments', 0);
    }
}
