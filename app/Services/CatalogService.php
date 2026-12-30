<?php

namespace App\Services;

use App\Http\Requests\CatalogFilterRequest;
use App\Models\Category;
use App\Models\Listing;

class CatalogService
{
    public const PER_PAGE = 12;

    /**
     * Build the shared view data for marketplace, search, catalog, and category pages.
     *
     * @return array<string, mixed>
     */
    public function browse(CatalogFilterRequest $request, ?Category $routeCategory = null): array
    {
        $resolved = $request->resolvedFilters($routeCategory);
        $filters = $resolved['filters'];
        $filterErrors = $resolved['errors'];
        $activeCategory = $resolved['activeCategory'];

        $listings = Listing::query()
            ->active()
            ->with(['category', 'seller', 'images', 'latestAuction.highestBid'])
            ->search($filters['q'])
            ->filter($filters)
            ->applySort($filters['sort'])
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $categories = Category::query()
            ->orderBy('name')
            ->get();

        $brands = Listing::query()
            ->active()
            ->whereNotNull('brand')
            ->where('brand', '!=', '')
            ->distinct()
            ->orderBy('brand')
            ->pluck('brand');

        $hasActiveFilters = $filters['q'] !== ''
            || $filters['category'] !== null
            || $filters['brand'] !== null
            || $filters['min_price'] !== null
            || $filters['max_price'] !== null
            || $filters['offer'] !== null
            || $filters['sort'] !== Listing::SORT_NEWEST;

        return [
            'listings' => $listings,
            'categories' => $categories,
            'brands' => $brands,
            'filters' => $filters,
            'filterErrors' => $filterErrors,
            'activeCategory' => $activeCategory,
            'sortOptions' => Listing::SORT_OPTIONS,
            'offerOptions' => Listing::OFFER_OPTIONS,
            'hasActiveFilters' => $hasActiveFilters,
            'isCategoryRoute' => $routeCategory !== null,
        ];
    }
}
