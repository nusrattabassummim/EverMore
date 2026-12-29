<?php

namespace Tests\Feature;

use App\Models\CourierProvider;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use RefreshDatabase;

    private function shipment(string $code = 'manual'): Shipment
    {
        $order = Order::factory()->create([
            'status' => Order::STATUS_READY, 'confirmed_at' => now(),
            'delivery_name' => 'R', 'delivery_phone' => '01812345678', 'delivery_address' => 'Uttara',
        ]);

        return app(ShipmentService::class)->request($order, CourierProvider::where('code', $code)->first(), [
            'provider_reference' => 'REF1', 'pickup_phone' => '01712345678', 'pickup_address' => 'Mirpur',
        ]);
    }

    public function test_demo_courier_moves_parcel_to_delivered_and_hands_over_order(): void
    {
        $shipment = $this->shipment('demo');
        $order = $shipment->order;
        $this->actingAs($order->buyer);

        foreach (range(1, 4) as $step) {
            $this->post(route('tracking.refresh', $order))->assertSessionHas('success');
        }

        $this->assertSame(Shipment::STATUS_DELIVERED, $shipment->fresh()->status);
        $this->assertSame(Order::STATUS_HANDED_OVER, $order->fresh()->status);
        $this->assertCount(5, $shipment->events()->get());
        $this->get(route('tracking.show', $order))->assertOk()->assertSee('Delivered');
    }

    public function test_seller_handover_button_updates_tracking_and_only_buyer_confirms_delivery(): void
    {
        $shipment = $this->shipment();
        $order = $shipment->order;

        $this->actingAs($order->seller)
            ->patch(route('sales.update-status', $order), ['status' => Order::STATUS_HANDED_OVER]);
        $this->assertSame(Shipment::STATUS_PICKED_UP, $shipment->fresh()->status);

        $this->post(route('tracking.update', $order), ['status' => Shipment::STATUS_DELIVERED])->assertSessionHas('error');
        $this->post(route('tracking.update', $order), ['status' => Shipment::STATUS_IN_TRANSIT])->assertSessionHas('success');
        $this->post(route('tracking.received', $order))->assertForbidden();
        $this->actingAs($order->buyer)->post(route('tracking.received', $order))->assertSessionHas('success');
        $this->actingAs(User::factory()->create())->get(route('tracking.show', $order))->assertForbidden();

        $this->assertSame(Shipment::STATUS_DELIVERED, $shipment->fresh()->status);
    }

    public function test_webhook_needs_the_token_and_rejects_backward_moves(): void
    {
        config(['courier.webhook_secret' => 's3cret']);
        $shipment = $this->shipment();
        $url = route('courier.webhook', 'manual');
        $send = fn (string $status, string $token = 's3cret') => $this->postJson(
            $url, ['reference' => 'REF1', 'status' => $status], ['X-Courier-Token' => $token]
        );

        $send('picked_up', 'wrong')->assertForbidden();
        $send('picked_up')->assertOk();
        $send('picked_up')->assertOk();
        $send('requested')->assertStatus(422);

        $this->assertCount(2, $shipment->events()->get());
    }
}
