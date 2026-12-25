<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SellerListingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Build a real 1x1 fake image file without requiring PHP's GD extension.
     */
    private function fakeImage(string $filename): UploadedFile
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        // Minimal valid 1x1 binary payloads for jpeg, png, and webp
        $content = match ($extension) {
            'png' => base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='),
            'webp' => base64_decode('UklGRh4AAABXRUJQVlA4TBEAAAAvAAAAAAfQ//73v/+BiOh/AAA='),
            default => base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA='),
        };

        $mime = match ($extension) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };

        return UploadedFile::fake()->createWithContent($filename, $content)->mimeType($mime);
    }

    private function validPayload(Category $category, array $overrides = []): array
    {
        return array_merge([
            'title' => 'Samsung Galaxy A52 128GB',
            'description' => 'Well-maintained phone with original box and charger.',
            'category_id' => $category->id,
            'brand' => 'Samsung',
            'price' => '18500.00',
            'condition' => 'good',
            'functionality' => 'fully_functional',
            'visible_wear' => 'Light scratches on the back.',
            'defects' => 'None',
            'maintenance_history' => 'Battery replaced in January 2026.',
        ], $overrides);
    }

    public function test_guests_are_redirected_from_seller_listing_routes(): void
    {
        $listing = Listing::factory()->create();
        $image = ListingImage::factory()->for($listing)->create();

        $this->get(route('seller.listings.index'))->assertRedirect(route('login'));
        $this->get(route('seller.listings.create'))->assertRedirect(route('login'));
        $this->post(route('seller.listings.store'), [])->assertRedirect(route('login'));
        $this->get(route('seller.listings.edit', $listing))->assertRedirect(route('login'));
        $this->put(route('seller.listings.update', $listing), [])->assertRedirect(route('login'));
        $this->patch(route('seller.listings.toggle-status', $listing))->assertRedirect(route('login'));
        $this->delete(route('seller.listings.images.destroy', [$listing, $image]))->assertRedirect(route('login'));
    }

    public function test_seller_can_view_empty_inventory_state(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('seller.listings.index'));

        $response->assertOk();
        $response->assertSee('No listings yet');
    }

    public function test_seller_only_sees_their_own_listings_on_inventory_page(): void
    {
        $seller = User::factory()->create();
        $otherSeller = User::factory()->create();

        $ownActive = Listing::factory()->for($seller, 'seller')->create(['title' => 'My Active Phone']);
        $ownInactive = Listing::factory()->for($seller, 'seller')->inactive()->create(['title' => 'My Inactive Desk']);
        $otherListing = Listing::factory()->for($otherSeller, 'seller')->create(['title' => 'Other User Laptop']);

        $response = $this->actingAs($seller)->get(route('seller.listings.index'));

        $response->assertOk();
        $response->assertSee($ownActive->title);
        $response->assertSee($ownInactive->title);
        $response->assertDontSee($otherListing->title);
    }

    public function test_seller_can_create_listing_with_multiple_images_and_disclosure_fields(): void
    {
        Storage::fake('public');

        $seller = User::factory()->create();
        $otherUser = User::factory()->create();
        $category = Category::factory()->create();

        $images = [
            $this->fakeImage('front.jpg'),
            $this->fakeImage('back.png'),
            $this->fakeImage('side.webp'),
        ];

        $payload = $this->validPayload($category, [
            'user_id' => $otherUser->id, // Attempt to spoof ownership
            'status' => 'inactive', // Attempt to force status on create
            'images' => $images,
        ]);

        $response = $this->actingAs($seller)->post(route('seller.listings.store'), $payload);

        $response->assertRedirect(route('seller.listings.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseCount('listings', 1);
        $listing = Listing::firstOrFail();

        $this->assertSame($seller->id, $listing->user_id);
        $this->assertSame(Listing::STATUS_ACTIVE, $listing->status);
        $this->assertSame('good', $listing->condition);
        $this->assertSame('fully_functional', $listing->functionality);
        $this->assertSame('Light scratches on the back.', $listing->visible_wear);
        $this->assertSame('None', $listing->defects);
        $this->assertSame('Battery replaced in January 2026.', $listing->maintenance_history);

        $this->assertCount(3, $listing->images);
        foreach ($listing->images as $index => $image) {
            $this->assertSame($index, $image->sort_order);
            Storage::disk('public')->assertExists($image->image_path);
        }
    }

    public function test_zero_priced_listing_is_accepted_and_displayed_as_free(): void
    {
        $seller = User::factory()->create();
        $category = Category::factory()->create();

        $response = $this->actingAs($seller)->post(
            route('seller.listings.store'),
            $this->validPayload($category, ['price' => '0'])
        );

        $response->assertRedirect(route('seller.listings.index'));

        $listing = Listing::firstOrFail();
        $this->assertSame('0.00', $listing->price);
        $this->assertTrue($listing->isFree());
        $this->assertSame('৳ 0', $listing->formattedPrice());

        $this->get(route('listings.show', $listing))
            ->assertOk()
            ->assertSee('৳ 0')
            ->assertSee('Free');
    }

    public function test_listing_validation_rejects_invalid_inputs(): void
    {
        Storage::fake('public');

        $seller = User::factory()->create();
        $category = Category::factory()->create();

        // Missing required fields + invalid values
        $response = $this->actingAs($seller)->post(route('seller.listings.store'), [
            'title' => '',
            'description' => '',
            'category_id' => 99999,
            'price' => '-10',
            'condition' => 'brand_new_invalid',
            'functionality' => 'broken_invalid',
            'images' => [UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')],
        ]);

        $response->assertSessionHasErrors([
            'title',
            'description',
            'category_id',
            'price',
            'condition',
            'functionality',
            'images.0',
        ]);

        // More than 2 decimal places rejected
        $this->actingAs($seller)
            ->post(route('seller.listings.store'), $this->validPayload($category, ['price' => '150.123']))
            ->assertSessionHasErrors(['price']);

        // More than 6 images rejected
        $tooManyImages = array_map(
            fn ($i) => $this->fakeImage("img{$i}.jpg"),
            range(1, 7)
        );
        $this->actingAs($seller)
            ->post(route('seller.listings.store'), $this->validPayload($category, ['images' => $tooManyImages]))
            ->assertSessionHasErrors(['images']);
    }

    public function test_seller_can_update_listing_and_condition_disclosure(): void
    {
        Storage::fake('public');

        $seller = User::factory()->create();
        $newCategory = Category::factory()->create();
        $listing = Listing::factory()->for($seller, 'seller')->create([
            'condition' => 'good',
            'functionality' => 'fully_functional',
        ]);

        $response = $this->actingAs($seller)->put(
            route('seller.listings.update', $listing),
            $this->validPayload($newCategory, [
                'title' => 'Updated Laptop Title',
                'price' => '42500.50',
                'condition' => 'fair',
                'functionality' => 'partially_functional',
                'visible_wear' => 'Worn palm rest.',
                'defects' => 'Webcam does not work.',
                'maintenance_history' => 'Cleaned fan and replaced thermal paste.',
                'images' => [$this->fakeImage('new-photo.jpg')],
            ])
        );

        $response->assertRedirect(route('seller.listings.edit', $listing));
        $response->assertSessionHas('success');

        $listing->refresh();
        $this->assertSame('Updated Laptop Title', $listing->title);
        $this->assertSame($newCategory->id, $listing->category_id);
        $this->assertSame('42500.50', $listing->price);
        $this->assertSame('fair', $listing->condition);
        $this->assertSame('partially_functional', $listing->functionality);
        $this->assertSame('Worn palm rest.', $listing->visible_wear);
        $this->assertSame('Webcam does not work.', $listing->defects);
        $this->assertSame('Cleaned fan and replaced thermal paste.', $listing->maintenance_history);
        $this->assertCount(1, $listing->images);
        Storage::disk('public')->assertExists($listing->images->first()->image_path);
    }

    public function test_update_prevents_exceeding_maximum_total_images(): void
    {
        Storage::fake('public');

        $seller = User::factory()->create();
        $listing = Listing::factory()->for($seller, 'seller')->create();
        ListingImage::factory()->count(5)->for($listing)->create();

        $response = $this->actingAs($seller)->put(
            route('seller.listings.update', $listing),
            $this->validPayload($listing->category, [
                'images' => [
                    $this->fakeImage('extra1.jpg'),
                    $this->fakeImage('extra2.jpg'),
                ],
            ])
        );

        $response->assertSessionHasErrors(['images']);
        $this->assertCount(5, $listing->fresh()->images);
    }

    public function test_other_users_cannot_modify_or_delete_images_on_someone_elses_listing(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $listing = Listing::factory()->for($owner, 'seller')->create();
        $image = ListingImage::factory()->for($listing)->create();

        $this->actingAs($otherUser)->get(route('seller.listings.edit', $listing))->assertForbidden();
        $this->actingAs($otherUser)->put(route('seller.listings.update', $listing), $this->validPayload($listing->category))->assertForbidden();
        $this->actingAs($otherUser)->patch(route('seller.listings.toggle-status', $listing))->assertForbidden();
        $this->actingAs($otherUser)->delete(route('seller.listings.images.destroy', [$listing, $image]))->assertForbidden();
    }

    public function test_seller_can_deactivate_and_reactivate_listing_without_deleting_it(): void
    {
        $seller = User::factory()->create();
        $listing = Listing::factory()->for($seller, 'seller')->create([
            'status' => Listing::STATUS_ACTIVE,
        ]);

        // Deactivate
        $this->actingAs($seller)
            ->patch(route('seller.listings.toggle-status', $listing))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('listings', [
            'id' => $listing->id,
            'status' => Listing::STATUS_INACTIVE,
        ]);

        // Reactivate
        $this->actingAs($seller)
            ->patch(route('seller.listings.toggle-status', $listing))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('listings', [
            'id' => $listing->id,
            'status' => Listing::STATUS_ACTIVE,
        ]);
    }

    public function test_cannot_toggle_listing_with_future_status_like_sold_or_reserved(): void
    {
        $seller = User::factory()->create();

        foreach (['sold', 'reserved'] as $futureStatus) {
            $listing = Listing::factory()->for($seller, 'seller')->create([
                'status' => $futureStatus,
            ]);

            $this->actingAs($seller)
                ->patch(route('seller.listings.toggle-status', $listing))
                ->assertSessionHas('error');

            $this->assertSame($futureStatus, $listing->fresh()->status);
        }
    }

    public function test_seller_can_remove_single_image_and_cross_listing_deletion_is_blocked(): void
    {
        Storage::fake('public');

        $seller = User::factory()->create();
        $listingA = Listing::factory()->for($seller, 'seller')->create();
        $listingB = Listing::factory()->for($seller, 'seller')->create();

        $pathA = $this->fakeImage('a.jpg')->store("listings/{$listingA->id}", 'public');
        $imageA = $listingA->images()->create(['image_path' => $pathA, 'sort_order' => 0]);

        $pathB = $this->fakeImage('b.jpg')->store("listings/{$listingB->id}", 'public');
        $imageB = $listingB->images()->create(['image_path' => $pathB, 'sort_order' => 0]);

        // Attempt to delete listingB's image via listingA's route
        $this->actingAs($seller)
            ->delete(route('seller.listings.images.destroy', [$listingA, $imageB]))
            ->assertNotFound();

        $this->assertDatabaseHas('listing_images', ['id' => $imageB->id]);
        Storage::disk('public')->assertExists($pathB);

        // Delete listingA's own image legitimately
        $this->actingAs($seller)
            ->delete(route('seller.listings.images.destroy', [$listingA, $imageA]))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('listing_images', ['id' => $imageA->id]);
        Storage::disk('public')->assertMissing($pathA);
    }

    public function test_product_detail_page_displays_all_condition_and_functionality_disclosures(): void
    {
        $listing = Listing::factory()->create([
            'price' => 1500,
            'condition' => 'like_new',
            'functionality' => 'partially_functional',
            'visible_wear' => 'Tiny scuff near bottom edge.',
            'defects' => 'USB port works only one side.',
            'maintenance_history' => 'Screen protector replaced last month.',
            'status' => Listing::STATUS_ACTIVE,
        ]);

        // Public guest can view active listing
        $response = $this->get(route('listings.show', $listing));

        $response->assertOk();
        $response->assertSee($listing->title);
        $response->assertSee('৳ 1,500');
        $response->assertSee('Like New');
        $response->assertSee('Partially Functional');
        $response->assertSee('Tiny scuff near bottom edge.');
        $response->assertSee('USB port works only one side.');
        $response->assertSee('Screen protector replaced last month.');
    }

    public function test_inactive_listing_is_only_visible_to_its_owner(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $listing = Listing::factory()->for($owner, 'seller')->inactive()->create();

        $this->get(route('listings.show', $listing))->assertForbidden();
        $this->actingAs($otherUser)->get(route('listings.show', $listing))->assertForbidden();
        $this->actingAs($owner)->get(route('listings.show', $listing))->assertOk();
    }
}
