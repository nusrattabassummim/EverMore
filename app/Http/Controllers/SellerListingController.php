<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreListingRequest;
use App\Http\Requests\UpdateListingRequest;
use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class SellerListingController extends Controller
{
    /**
     * Display the authenticated seller's own listings.
     */
    public function index(Request $request): View
    {
        $listings = $request->user()
            ->listings()
            ->with(['category', 'images', 'latestAuction.highestBid'])
            ->latest()
            ->paginate(10);

        $totalCount = $request->user()->listings()->count();
        $activeCount = $request->user()->listings()->where('status', Listing::STATUS_ACTIVE)->count();
        $inactiveCount = $request->user()->listings()->whereIn('status', [Listing::STATUS_INACTIVE, Listing::STATUS_UNAVAILABLE, Listing::STATUS_WITHDRAWN, Listing::STATUS_REMOVED])->count();
        $soldCount = $request->user()->listings()->whereIn('status', [Listing::STATUS_RESERVED, Listing::STATUS_SOLD])->count();

        return view('seller.listings.index', [
            'listings' => $listings,
            'totalCount' => $totalCount,
            'activeCount' => $activeCount,
            'inactiveCount' => $inactiveCount,
            'soldCount' => $soldCount,
        ]);
    }

    /**
     * Show the form for creating a new listing.
     */
    public function create(): View
    {
        Gate::authorize('create', Listing::class);

        $categories = Category::orderBy('name')->get();

        return view('seller.listings.create', [
            'categories' => $categories,
            'conditions' => Listing::CONDITIONS,
            'conditionDescriptions' => Listing::CONDITION_DESCRIPTIONS,
            'functionalityOptions' => Listing::FUNCTIONALITY_OPTIONS,
            'functionalityDescriptions' => Listing::FUNCTIONALITY_DESCRIPTIONS,
        ]);
    }

    /**
     * Store a newly created listing and its images.
     */
    public function store(StoreListingRequest $request): RedirectResponse
    {
        Gate::authorize('create', Listing::class);

        $storedPaths = [];

        try {
            $listing = DB::transaction(function () use ($request, &$storedPaths): Listing {
                $data = $request->safe()->except(['images']);
                $data['status'] = Listing::STATUS_ACTIVE;

                /** @var Listing $listing */
                $listing = $request->user()->listings()->create($data);

                $this->storeImages($listing, $request->file('images', []), $storedPaths, 0);

                return $listing;
            });
        } catch (Throwable $e) {
            $this->cleanupFiles($storedPaths);

            Log::error('Failed to create listing.', [
                'user_id' => $request->user()->id,
                'error' => $e->getMessage(),
            ]);

            return back()
                ->withInput()
                ->with('error', 'We could not create your listing right now. Please try again.');
        }

        return redirect()
            ->route('seller.listings.index')
            ->with('success', "Listing \"{$listing->title}\" has been published successfully.");
    }

    /**
     * Show the form for editing an existing listing.
     */
    public function edit(Listing $listing): View
    {
        Gate::authorize('update', $listing);

        $listing->load(['category', 'images']);
        $categories = Category::orderBy('name')->get();

        return view('seller.listings.edit', [
            'listing' => $listing,
            'categories' => $categories,
            'conditions' => Listing::CONDITIONS,
            'conditionDescriptions' => Listing::CONDITION_DESCRIPTIONS,
            'functionalityOptions' => Listing::FUNCTIONALITY_OPTIONS,
            'functionalityDescriptions' => Listing::FUNCTIONALITY_DESCRIPTIONS,
        ]);
    }

    /**
     * Update an existing listing and store any newly uploaded images.
     */
    public function update(UpdateListingRequest $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('update', $listing);

        $storedPaths = [];

        try {
            DB::transaction(function () use ($request, $listing, &$storedPaths): void {
                // Lock the row and check again, in case the item was reserved a moment ago.
                $listing = Listing::query()->lockForUpdate()->findOrFail($listing->id);
                Gate::authorize('update', $listing);

                $data = $request->safe()->except(['images']);
                $listing->update($data);

                $maxSort = $listing->images()->max('sort_order');
                $startOrder = $maxSort === null ? 0 : ((int) $maxSort + 1);

                $this->storeImages($listing, $request->file('images', []), $storedPaths, $startOrder);
            });
        } catch (Throwable $e) {
            $this->cleanupFiles($storedPaths);

            Log::error('Failed to update listing.', [
                'listing_id' => $listing->id,
                'user_id' => $request->user()->id,
                'error' => $e->getMessage(),
            ]);

            return back()
                ->withInput()
                ->with('error', 'We could not update your listing right now. Please try again.');
        }

        return redirect()
            ->route('seller.listings.edit', $listing)
            ->with('success', 'Your listing has been updated successfully.');
    }

    /**
     * Toggle a listing strictly between active and inactive.
     */
    public function toggleStatus(Listing $listing): RedirectResponse
    {
        if ($listing->user_id !== request()->user()?->id) {
            Gate::authorize('toggleStatus', $listing);
        }

        if (! $listing->canToggleStatus()) {
            return back()->with('error', 'This listing status cannot be changed here.');
        }

        Gate::authorize('toggleStatus', $listing);

        // Lock the row and check again, so a purchase made a moment ago is never overwritten.
        $newStatus = DB::transaction(function () use ($listing): ?string {
            $locked = Listing::query()->lockForUpdate()->findOrFail($listing->id);

            if (! $locked->canToggleStatus()) {
                return null;
            }

            $status = $locked->isActive()
                ? Listing::STATUS_INACTIVE
                : Listing::STATUS_ACTIVE;

            $locked->update(['status' => $status]);

            return $status;
        });

        if ($newStatus === null) {
            return back()->with('error', 'This listing status cannot be changed here.');
        }

        $message = $newStatus === Listing::STATUS_ACTIVE
            ? "Listing \"{$listing->title}\" is now active."
            : "Listing \"{$listing->title}\" has been deactivated.";

        return back()->with('success', $message);
    }

    /**
     * Remove a single image belonging to the seller's listing.
     */
    public function destroyImage(Listing $listing, ListingImage $image): RedirectResponse
    {
        Gate::authorize('deleteImage', $listing);

        if ($image->listing_id !== $listing->id) {
            abort(404);
        }

        $disk = Storage::disk('public');

        if ($disk->exists($image->image_path)) {
            $deletedFromDisk = $disk->delete($image->image_path);

            if (! $deletedFromDisk) {
                Log::error('Failed to delete listing image from public disk.', [
                    'listing_id' => $listing->id,
                    'image_id' => $image->id,
                    'path' => $image->image_path,
                ]);

                return back()->with('error', 'The image file could not be removed from storage. Please try again.');
            }
        }

        try {
            $image->delete();
        } catch (Throwable $e) {
            Log::error('Failed to delete listing image database record.', [
                'listing_id' => $listing->id,
                'image_id' => $image->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'The image record could not be removed. Please try again.');
        }

        return back()->with('success', 'Image removed successfully.');
    }

    /**
     * Store uploaded images on the public disk and create ListingImage records.
     *
     * @param  array<int, UploadedFile>  $images
     * @param  array<int, string>  $storedPaths
     */
    private function storeImages(Listing $listing, array $images, array &$storedPaths, int $startOrder): void
    {
        $disk = Storage::disk('public');

        foreach (array_values($images) as $index => $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $path = $file->store("listings/{$listing->id}", 'public');

            if (! is_string($path) || $path === '' || ! $disk->exists($path)) {
                throw new RuntimeException('Image could not be saved to public storage.');
            }

            $storedPaths[] = $path;

            $listing->images()->create([
                'image_path' => $path,
                'sort_order' => $startOrder + $index,
            ]);
        }
    }

    /**
     * Clean up newly stored files if a database operation fails.
     *
     * @param  array<int, string>  $paths
     */
    private function cleanupFiles(array $paths): void
    {
        if ($paths === []) {
            return;
        }

        $disk = Storage::disk('public');

        foreach ($paths as $path) {
            if ($disk->exists($path)) {
                $disk->delete($path);
            }
        }
    }
}
