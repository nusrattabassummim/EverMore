<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Listing>
 */
class ListingFactory extends Factory
{
    protected $model = Listing::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'brand' => fake()->optional()->company(),
            'price' => fake()->randomFloat(2, 100, 50000),
            'condition' => fake()->randomElement(array_keys(Listing::CONDITIONS)),
            'visible_wear' => fake()->optional()->sentence(),
            'defects' => fake()->optional()->sentence(),
            'maintenance_history' => fake()->optional()->sentence(),
            'functionality' => fake()->randomElement(array_keys(Listing::FUNCTIONALITY_OPTIONS)),
            'status' => Listing::STATUS_ACTIVE,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Listing::STATUS_INACTIVE,
        ]);
    }

    public function free(): static
    {
        return $this->state(fn (array $attributes) => [
            'price' => 0,
        ]);
    }
}
