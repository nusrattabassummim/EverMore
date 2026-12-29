<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketplaceTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // F1: Multi-Category Secondhand Marketplace
    // -------------------------------------------------------------------------

    public function test_homepage_renders_cleanly_when_database_is_empty(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('Good things deserve a second life.');
        $response->assertSee('No products listed yet');
    }

    public function test_guests_and_authenticated_users_can_browse_active_listings_and_categories(): void
    {
        $categories = Category::factory()->count(10)->create();
        $active = Listing::factory()->for($categories->first())->create([
            'title' => 'Active Vintage Camera',
            'brand' => 'Canon',
            'price' => 12500,
        ]);
        $inactive = Listing::factory()->for($categories->first())->inactive()->create([
            'title' => 'Hidden Inactive Camera',
        ]);
        $sold = Listing::factory()->for($categories->first())->create([
            'title' => 'Sold Camera Item',
            'status' => 'sold',
        ]);
        $reserved = Listing::factory()->for($categories->first())->create([
            'title' => 'Reserved Camera Item',
            'status' => 'reserved',
        ]);

        // Guest view
        $guestResponse = $this->get(route('home'));
        $guestResponse->assertOk();
        foreach ($categories as $category) {
            $guestResponse->assertSee($category->name);
        }
        $guestResponse->assertSee($active->title);
        $guestResponse->assertSee('Canon');
        $guestResponse->assertSee('৳ 12,500');
        $guestResponse->assertDontSee($inactive->title);
        $guestResponse->assertDontSee($sold->title);
        $guestResponse->assertDontSee($reserved->title);

        // Authenticated view
        $user = User::factory()->create();
        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee($active->title)
            ->assertDontSee($inactive->title);
    }

    public function test_category_browsing_shows_only_active_items_in_that_category(): void
    {
        $electronics = Category::factory()->create(['name' => 'Electronics', 'slug' => 'electronics']);
        $books = Category::factory()->create(['name' => 'Books', 'slug' => 'books']);

        $phone = Listing::factory()->for($electronics)->create(['title' => 'Redmi Note 12']);
        $inactivePhone = Listing::factory()->for($electronics)->inactive()->create(['title' => 'Inactive Phone']);
        $book = Listing::factory()->for($books)->create(['title' => 'Clean Code Book']);

        $response = $this->get(route('categories.show', $electronics->slug));

        $response->assertOk();
        $response->assertSee($phone->title);
        $response->assertDontSee($inactivePhone->title);
        $response->assertDontSee($book->title);
    }

    public function test_marketplace_paginates_twelve_listings_per_page(): void
    {
        Listing::factory()->count(15)->create();

        $page1 = $this->get(route('home'));
        $page1->assertOk();
        $this->assertCount(12, $page1->viewData('listings'));

        $page2 = $this->get(route('home', ['page' => 2]));
        $page2->assertOk();
        $this->assertCount(3, $page2->viewData('listings'));
    }

    // -------------------------------------------------------------------------
    // F4: Product Search and Discovery
    // -------------------------------------------------------------------------

    public function test_search_matches_title_description_and_brand_and_excludes_non_active_listings(): void
    {
        $byTitle = Listing::factory()->create([
            'title' => 'GalaxyTab Pro Tablet',
            'description' => 'Smooth screen.',
            'brand' => 'OtherBrand',
        ]);
        $byDescription = Listing::factory()->create([
            'title' => 'Study Monitor',
            'description' => 'Compatible with GalaxyTab stylus.',
            'brand' => 'Dell',
        ]);
        $byBrand = Listing::factory()->create([
            'title' => 'Bluetooth Earbuds',
            'description' => 'Great battery life.',
            'brand' => 'GalaxyTab',
        ]);
        $inactiveMatch = Listing::factory()->inactive()->create([
            'title' => 'GalaxyTab Inactive',
        ]);
        $soldMatch = Listing::factory()->create([
            'title' => 'GalaxyTab Sold',
            'status' => 'sold',
        ]);
        $reservedMatch = Listing::factory()->create([
            'title' => 'GalaxyTab Reserved',
            'status' => 'reserved',
        ]);
        $unrelated = Listing::factory()->create([
            'title' => 'Wooden Study Chair',
            'description' => 'Solid oak.',
            'brand' => 'Hatil',
        ]);

        $response = $this->get(route('search.index', ['q' => '  GalaxyTab  ']));

        $response->assertOk();
        $response->assertSee($byTitle->title);
        $response->assertSee($byDescription->title);
        $response->assertSee($byBrand->title);
        $response->assertDontSee($inactiveMatch->title);
        $response->assertDontSee($soldMatch->title);
        $response->assertDontSee($reservedMatch->title);
        $response->assertDontSee($unrelated->title);
        $response->assertSee('3');
    }

    public function test_empty_search_shows_active_listings_and_no_match_shows_empty_state(): void
    {
        $listing = Listing::factory()->create(['title' => 'Walton Ceiling Fan']);

        $this->get(route('search.index', ['q' => '   ']))
            ->assertOk()
            ->assertSee($listing->title);

        $this->get(route('search.index', ['q' => 'nonexistent-xyz-999']))
            ->assertOk()
            ->assertSee('No matching products found')
            ->assertDontSee($listing->title);
    }

    public function test_sql_like_wildcards_in_search_do_not_broaden_results(): void
    {
        $literal = Listing::factory()->create(['title' => '100% Cotton Shirt']);
        $other = Listing::factory()->create(['title' => 'Wooden Table']);

        $response = $this->get(route('search.index', ['q' => '100%']));

        $response->assertOk();
        $response->assertSee($literal->title);
        $response->assertDontSee($other->title);
    }

    public function test_search_treats_special_characters_literally_and_uses_portable_sql(): void
    {
        $match = Listing::factory()->create(['title' => 'Wow! A_B C\\D Lamp']);
        $other = Listing::factory()->create(['title' => 'Wow AXB CD Lamp']);

        foreach (['Wow!', 'A_B', 'C\\D'] as $keyword) {
            $this->assertSame([$match->id], Listing::query()->search($keyword)->pluck('id')->all());
        }

        // MariaDB reads a backslash before a quote as an escaped quote, which broke every search.
        $this->assertStringNotContainsString('\\', Listing::query()->search('lamp')->toSql());
        $this->assertSame(2, Listing::query()->search('lamp')->count());
    }

    // -------------------------------------------------------------------------
    // F5: Advanced Catalog Filtering and Sorting
    // -------------------------------------------------------------------------

    public function test_filters_work_independently_and_together_with_search(): void
    {
        $phones = Category::factory()->create(['slug' => 'phones', 'name' => 'Phones']);
        $laptops = Category::factory()->create(['slug' => 'laptops', 'name' => 'Laptops']);

        $match = Listing::factory()->for($phones)->create([
            'title' => 'iPhone 13 Mini',
            'brand' => 'Apple',
            'price' => 45000,
        ]);
        $wrongPrice = Listing::factory()->for($phones)->create([
            'title' => 'iPhone 15 Pro Max',
            'brand' => 'Apple',
            'price' => 115000,
        ]);
        $wrongBrand = Listing::factory()->for($phones)->create([
            'title' => 'Galaxy S22',
            'brand' => 'Samsung',
            'price' => 42000,
        ]);
        $wrongCategory = Listing::factory()->for($laptops)->create([
            'title' => 'MacBook Air M1',
            'brand' => 'Apple',
            'price' => 75000,
        ]);
        $inactive = Listing::factory()->for($phones)->inactive()->create([
            'title' => 'iPhone 13 Inactive',
            'brand' => 'Apple',
            'price' => 45000,
        ]);

        // Category filter
        $this->get(route('catalog.index', ['category' => 'phones']))
            ->assertOk()
            ->assertSee($match->title)
            ->assertDontSee($wrongCategory->title)
            ->assertDontSee($inactive->title);

        // Brand filter
        $this->get(route('catalog.index', ['brand' => 'Apple']))
            ->assertOk()
            ->assertSee($match->title)
            ->assertDontSee($wrongBrand->title)
            ->assertDontSee($inactive->title);

        // Min & Max price filter
        $this->get(route('catalog.index', ['min_price' => 40000, 'max_price' => 50000]))
            ->assertOk()
            ->assertSee($match->title)
            ->assertSee($wrongBrand->title)
            ->assertDontSee($wrongPrice->title)
            ->assertDontSee($wrongCategory->title);

        // Combined search + category + brand + price range
        $this->get(route('catalog.index', [
            'q' => 'iPhone',
            'category' => 'phones',
            'brand' => 'Apple',
            'min_price' => 40000,
            'max_price' => 50000,
        ]))
            ->assertOk()
            ->assertSee($match->title)
            ->assertDontSee($wrongPrice->title)
            ->assertDontSee($wrongBrand->title)
            ->assertDontSee($wrongCategory->title)
            ->assertDontSee($inactive->title);
    }

    public function test_zero_price_filter_includes_free_listings_accurately(): void
    {
        $freeItem = Listing::factory()->free()->create(['title' => 'Free Study Notes']);
        $paidItem = Listing::factory()->create(['title' => 'Paid Desk Lamp', 'price' => 800]);

        // max_price = 0 should return only free items
        $this->get(route('catalog.index', ['min_price' => '0', 'max_price' => '0']))
            ->assertOk()
            ->assertSee($freeItem->title)
            ->assertDontSee($paidItem->title);
    }

    public function test_route_category_takes_precedence_over_conflicting_query_category(): void
    {
        $electronics = Category::factory()->create(['slug' => 'electronics', 'name' => 'Electronics']);
        $books = Category::factory()->create(['slug' => 'books', 'name' => 'Books']);

        $tv = Listing::factory()->for($electronics)->create(['title' => 'Smart TV 43']);
        $novel = Listing::factory()->for($books)->create(['title' => 'Classic Novel']);

        $response = $this->get(route('categories.show', [
            'category' => $electronics->slug,
        ]).'?category='.$books->slug);

        $response->assertOk();
        $response->assertSee($tv->title);
        $response->assertDontSee($novel->title);
    }

    public function test_invalid_query_parameters_and_price_ranges_do_not_error_or_redirect_loop(): void
    {
        Listing::factory()->create(['title' => 'Sample Item']);

        // Array inputs must not trigger 500 errors
        $this->get('/catalog?q[]=test&brand[]=foo&category[]=bar&sort[]=bad&min_price[]=1&max_price[]=2')
            ->assertOk();

        // Invalid price range (max < min) must return 200 with helpful warning, not a redirect loop
        $this->get(route('catalog.index', ['min_price' => 5000, 'max_price' => 1000]))
            ->assertOk()
            ->assertSee('Maximum price cannot be lower than minimum price.');

        // Unknown category slug returns 200 with message
        $this->get(route('catalog.index', ['category' => 'does-not-exist']))
            ->assertOk()
            ->assertSee('The selected category could not be found.');
    }

    public function test_sorting_supports_newest_lowest_price_id_tie_breaker_and_safe_fallback(): void
    {
        $cheapOlder = Listing::factory()->create([
            'title' => 'Cheap Item',
            'price' => 500,
            'created_at' => now()->subDays(3),
        ]);
        $samePriceFirst = Listing::factory()->create([
            'title' => 'Mid Item A',
            'price' => 1000,
            'created_at' => now()->subDay(),
        ]);
        $samePriceSecond = Listing::factory()->create([
            'title' => 'Mid Item B',
            'price' => 1000,
            'created_at' => now()->subDay(),
        ]);
        $expensiveNewest = Listing::factory()->create([
            'title' => 'Expensive Newest',
            'price' => 5000,
            'created_at' => now(),
        ]);

        // Default / newest sort
        $newest = $this->get(route('catalog.index', ['sort' => 'newest']));
        $newestIds = collect($newest->viewData('listings')->items())->pluck('id')->all();
        $this->assertSame(
            [$expensiveNewest->id, $samePriceSecond->id, $samePriceFirst->id, $cheapOlder->id],
            $newestIds
        );

        // Lowest price sort with ID DESC tie-breaker
        $lowest = $this->get(route('catalog.index', ['sort' => 'lowest_price']));
        $lowestIds = collect($lowest->viewData('listings')->items())->pluck('id')->all();
        $this->assertSame(
            [$cheapOlder->id, $samePriceSecond->id, $samePriceFirst->id, $expensiveNewest->id],
            $lowestIds
        );

        // Invalid sort safely falls back to newest
        $fallback = $this->get(route('catalog.index', ['sort' => 'DROP TABLE listings']));
        $fallback->assertOk();
        $fallbackIds = collect($fallback->viewData('listings')->items())->pluck('id')->all();
        $this->assertSame($newestIds, $fallbackIds);
    }

    public function test_pagination_links_preserve_search_filters_and_sorting(): void
    {
        $category = Category::factory()->create(['slug' => 'electronics']);
        Listing::factory()->count(15)->for($category)->create([
            'title' => 'Sony Headphones',
            'brand' => 'Sony',
            'price' => 2500,
        ]);

        $response = $this->get(route('catalog.index', [
            'q' => 'Sony',
            'category' => 'electronics',
            'brand' => 'Sony',
            'min_price' => 1000,
            'max_price' => 5000,
            'sort' => 'lowest_price',
        ]));

        $response->assertOk();
        $nextPageUrl = $response->viewData('listings')->nextPageUrl();

        $this->assertNotNull($nextPageUrl);
        $this->assertStringContainsString('q=Sony', $nextPageUrl);
        $this->assertStringContainsString('category=electronics', $nextPageUrl);
        $this->assertStringContainsString('brand=Sony', $nextPageUrl);
        $this->assertStringContainsString('min_price=1000', $nextPageUrl);
        $this->assertStringContainsString('max_price=5000', $nextPageUrl);
        $this->assertStringContainsString('sort=lowest_price', $nextPageUrl);
    }
}
