<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\ListingBatch;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class BulkListingService
{
    /**
     * Create every item or none, so the seller never has to guess what was saved.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public function create(User $seller, string $title, array $items, bool $publish): ListingBatch
    {
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($seller, $title, $items, $publish, &$storedPaths): ListingBatch {
                $batch = ListingBatch::create(['user_id' => $seller->id, 'title' => $title]);

                foreach ($items as $item) {
                    $listing = $seller->listings()->make(Arr::except($item, ['photo']) + [
                        'status' => $publish ? Listing::STATUS_ACTIVE : Listing::STATUS_INACTIVE,
                    ]);
                    $listing->listing_batch_id = $batch->id;
                    $listing->save();

                    if (isset($item['photo'])) {
                        $path = $item['photo']->store("listings/{$listing->id}", 'public');

                        if (! $path) {
                            throw new RuntimeException('Image could not be saved.');
                        }

                        $storedPaths[] = $path;
                        $listing->images()->create(['image_path' => $path, 'sort_order' => 0]);
                    }
                }

                return $batch;
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($storedPaths);

            throw $e;
        }
    }

    /**
     * Publish or hide the whole batch. Reserved, sold, withdrawn and auction items are left alone.
     */
    public function setVisibility(ListingBatch $batch, bool $publish): int
    {
        return DB::transaction(function () use ($batch, $publish): int {
            $listings = $batch->listings()
                ->where('status', $publish ? Listing::STATUS_INACTIVE : Listing::STATUS_ACTIVE)
                ->where('sale_type', Listing::SALE_FIXED)
                ->lockForUpdate()
                ->get();

            $listings->each->update(['status' => $publish ? Listing::STATUS_ACTIVE : Listing::STATUS_INACTIVE]);

            return $listings->count();
        }, 3);
    }
}
