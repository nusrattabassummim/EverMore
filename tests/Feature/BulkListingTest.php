<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BulkListingTest extends TestCase
{
    use RefreshDatabase;

    private function row(array $override = []): array
    {
        return $override + [
            'title' => 'Chair', 'price' => '500', 'description' => 'Wooden chair',
            'category_id' => Category::factory()->create()->id, 'condition' => 'good', 'functionality' => 'fully_functional',
        ];
    }

    public function test_seller_saves_drafts_then_publishes_them_and_blank_rows_are_ignored(): void
    {
        Storage::fake('public');
        $seller = User::factory()->create();
        $this->actingAs($seller)->get(route('bulk.create'))->assertOk();

        $this->post(route('bulk.store'), [
            'title' => 'Moving', 'publish' => '0',
            'items' => [
                $this->row(['photo' => UploadedFile::fake()->image('a.jpg')]),
                ['title' => '', 'price' => '', 'description' => ''],
                $this->row(['title' => 'Table']),
            ],
        ])->assertSessionHasNoErrors();

        $batch = ListingBatch::sole();
        $this->assertSame(2, $batch->listings()->where('status', Listing::STATUS_INACTIVE)->count());
        $this->assertDatabaseCount('listing_images', 1);
        $this->get(route('bulk.show', $batch))->assertSee('Table');

        $this->patch(route('bulk.visibility', $batch), ['publish' => '1']);
        $this->assertSame(2, $batch->listings()->where('status', Listing::STATUS_ACTIVE)->count());

        $this->actingAs(User::factory()->create())->get(route('bulk.show', $batch))->assertForbidden();
    }

    public function test_one_bad_row_saves_nothing(): void
    {
        $this->actingAs(User::factory()->create())->post(route('bulk.store'), [
            'title' => 'Moving', 'publish' => '1',
            'items' => [$this->row(), $this->row(['price' => '-1'])],
        ])->assertSessionHasErrors('items.1.price');

        $this->assertDatabaseCount('listings', 0);
        $this->assertDatabaseCount('listing_batches', 0);
    }
}
