<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\User;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductPricingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(Listing $listing, string $price): array
    {
        return [
            'title' => $listing->title,
            'description' => $listing->description,
            'category_id' => $listing->category_id,
            'price' => $price,
            'condition' => $listing->condition,
            'functionality' => $listing->functionality,
        ];
    }

    public function test_same_asking_price_is_shown_on_every_page(): void
    {
        $seller = User::factory()->create();
        $listing = Listing::factory()->for($seller, 'seller')->create(['price' => '18500.50']);

        foreach (['home', 'catalog.index', 'search.index'] as $routeName) {
            $this->get(route($routeName))
                ->assertOk()
                ->assertSee('Asking price')
                ->assertSee('৳ 18,500.50');
        }

        $this->get(route('listings.show', $listing))
            ->assertOk()
            ->assertSee('Asking price')
            ->assertSee('৳ 18,500.50');

        $this->actingAs($seller)
            ->get(route('seller.listings.index'))
            ->assertOk()
            ->assertSee('৳ 18,500.50');
    }

    public function test_price_change_by_the_seller_is_shown_to_buyers(): void
    {
        $seller = User::factory()->create();
        $listing = Listing::factory()->for($seller, 'seller')->create(['price' => '1000.00']);

        $this->actingAs($seller)
            ->put(route('seller.listings.update', $listing), $this->payload($listing, '1250'))
            ->assertSessionHasNoErrors();

        $this->get(route('listings.show', $listing))
            ->assertSee('৳ 1,250')
            ->assertDontSee('৳ 1,000');
    }

    public function test_price_cannot_be_changed_after_the_item_is_reserved_or_sold(): void
    {
        $seller = User::factory()->create();

        foreach ([Listing::STATUS_RESERVED, Listing::STATUS_SOLD] as $status) {
            $listing = Listing::factory()->for($seller, 'seller')->create([
                'price' => '1000.00',
                'status' => $status,
            ]);

            $this->actingAs($seller)
                ->put(route('seller.listings.update', $listing), $this->payload($listing, '5'))
                ->assertForbidden();

            $this->assertSame('1000.00', $listing->fresh()->price);
        }
    }

    public function test_seller_page_counts_reserved_and_sold_items(): void
    {
        $seller = User::factory()->create();
        Listing::factory()->for($seller, 'seller')->create(['status' => Listing::STATUS_SOLD]);
        Listing::factory()->for($seller, 'seller')->create(['status' => Listing::STATUS_RESERVED]);

        $this->actingAs($seller)
            ->get(route('seller.listings.index'))
            ->assertOk()
            ->assertViewHas('soldCount', 2);
    }

    public function test_money_helper_formats_and_compares_exactly(): void
    {
        $this->assertSame('৳ 1,500', Money::format('1500.00'));
        $this->assertSame('৳ 0.10', Money::format('0.10'));
        $this->assertSame(30, Money::toPaisa('0.10') + Money::toPaisa('0.20'));
        $this->assertSame('0.30', Money::fromPaisa(30));
        $this->assertTrue(Money::same('100', '100.00'));
        $this->assertFalse(Money::same('100.00', '100.01'));
    }
}
