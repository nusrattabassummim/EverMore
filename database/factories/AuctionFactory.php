<?php

namespace Database\Factories;

use App\Models\Auction;
use App\Models\Listing;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Auction>
 */
class AuctionFactory extends Factory
{
    protected $model = Auction::class;

    /**
     * Define the model's default state: a live auction that ends in one day.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'listing_id' => Listing::factory()->state([
                'price' => '1000.00',
                'sale_type' => Listing::SALE_AUCTION,
            ]),
            'starting_price' => '1000.00',
            'min_increment' => '100.00',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDay(),
            'status' => Auction::STATUS_OPEN,
        ];
    }

    public function scheduled(): static
    {
        return $this->state(fn (array $attributes) => [
            'starts_at' => now()->addHour(),
        ]);
    }

    /**
     * The end time has passed but the auction has not been closed yet.
     */
    public function ended(): static
    {
        return $this->state(fn (array $attributes) => [
            'starts_at' => now()->subDay(),
            'ends_at' => now()->subMinute(),
        ]);
    }
}
