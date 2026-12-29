<?php

namespace Database\Factories;

use App\Models\Listing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    /**
     * Define the model's default state: a pending request for a new listing.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'listing_id' => Listing::factory(),
            'buyer_id' => User::factory(),
            'seller_id' => fn (array $attributes) => Listing::findOrFail($attributes['listing_id'])->user_id,
            'item_title' => fn (array $attributes) => Listing::findOrFail($attributes['listing_id'])->title,
            'price' => fn (array $attributes) => Listing::findOrFail($attributes['listing_id'])->price,
            'status' => Order::STATUS_PENDING,
        ];
    }
}
