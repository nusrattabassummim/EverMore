<?php

namespace App\Http\Requests;

use App\Models\Category;
use App\Models\Listing;
use Illuminate\Foundation\Http\FormRequest;

class CatalogFilterRequest extends FormRequest
{
    /**
     * Public catalog, search, and category browsing are open to everyone.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Keep rules empty so invalid GET query parameters never trigger redirect loops.
     * Instead, safe parsing and user-friendly error messages are handled in resolvedFilters().
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * Safely extract, validate, and normalize all GET filter parameters.
     * If a route category is provided (e.g. /categories/{slug}), it always takes precedence
     * over any conflicting ?category= query parameter.
     *
     * @return array{
     *     filters: array{
     *         q: string,
     *         category: string|null,
     *         brand: string|null,
     *         min_price: string|null,
     *         max_price: string|null,
     *         offer: string|null,
     *         sort: string
     *     },
     *     errors: array<int, string>,
     *     activeCategory: Category|null
     * }
     */
    public function resolvedFilters(?Category $routeCategory = null): array
    {
        $errors = [];

        // 1. Search keyword (q)
        $rawQ = $this->query('q');
        $q = '';
        if (is_array($rawQ)) {
            $errors[] = 'The search query must be text.';
        } elseif (is_string($rawQ)) {
            $q = trim($rawQ);
            if (mb_strlen($q) > 100) {
                $q = mb_substr($q, 0, 100);
                $errors[] = 'Search query was shortened to 100 characters.';
            }
        }

        // 2. Category (slug-based; route category always wins)
        $categorySlug = null;
        $activeCategory = null;

        if ($routeCategory !== null) {
            $activeCategory = $routeCategory;
            $categorySlug = $routeCategory->slug;
        } else {
            $rawCategory = $this->query('category');
            if (is_array($rawCategory)) {
                $errors[] = 'The selected category parameter is invalid.';
            } elseif (is_string($rawCategory) && trim($rawCategory) !== '') {
                $candidate = trim($rawCategory);
                $found = Category::where('slug', $candidate)->first();
                if ($found) {
                    $activeCategory = $found;
                    $categorySlug = $found->slug;
                } else {
                    $errors[] = 'The selected category could not be found.';
                }
            }
        }

        // 3. Brand
        $rawBrand = $this->query('brand');
        $brand = null;
        if (is_array($rawBrand)) {
            $errors[] = 'The selected brand parameter is invalid.';
        } elseif (is_string($rawBrand)) {
            $trimmedBrand = trim($rawBrand);
            if ($trimmedBrand !== '') {
                if (mb_strlen($trimmedBrand) > 100) {
                    $errors[] = 'The brand filter must not exceed 100 characters.';
                } else {
                    $brand = $trimmedBrand;
                }
            }
        }

        // 4. Minimum & Maximum price (preserving 0 as a valid value)
        $minPrice = $this->parsePriceParam('min_price', 'minimum price', $errors);
        $maxPrice = $this->parsePriceParam('max_price', 'maximum price', $errors);

        if ($minPrice !== null && $maxPrice !== null && (float) $maxPrice < (float) $minPrice) {
            $errors[] = 'Maximum price cannot be lower than minimum price.';
            // Clear the conflicting price bounds so the page stays usable and explains why.
            $minPrice = null;
            $maxPrice = null;
        }

        // 5. Sort (strict allowlist with safe fallback to newest)
        $rawSort = $this->query('sort');
        $sort = Listing::SORT_NEWEST;
        if (is_string($rawSort) && array_key_exists($rawSort, Listing::SORT_OPTIONS)) {
            $sort = $rawSort;
        }

        // 6. Free or low-cost items (strict allowlist; anything else means no filter)
        $rawOffer = $this->query('offer');
        $offer = is_string($rawOffer) && array_key_exists($rawOffer, Listing::OFFER_OPTIONS) ? $rawOffer : null;

        return [
            'filters' => [
                'q' => $q,
                'category' => $categorySlug,
                'brand' => $brand,
                'min_price' => $minPrice,
                'max_price' => $maxPrice,
                'offer' => $offer,
                'sort' => $sort,
            ],
            'errors' => $errors,
            'activeCategory' => $activeCategory,
        ];
    }

    /**
     * Parse a single numeric price query parameter without treating "0" as empty.
     *
     * @param  array<int, string>  $errors
     */
    private function parsePriceParam(string $key, string $label, array &$errors): ?string
    {
        $raw = $this->query($key);

        if ($raw === null || $raw === '') {
            return null;
        }

        if (is_array($raw) || ! is_string($raw)) {
            $errors[] = "The {$label} must be a valid number.";

            return null;
        }

        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }

        if (! is_numeric($trimmed)) {
            $errors[] = "The {$label} must be a valid number.";

            return null;
        }

        $value = (float) $trimmed;

        if ($value < 0) {
            $errors[] = "The {$label} cannot be negative.";

            return null;
        }

        if ($value > 9999999999.99) {
            $errors[] = "The {$label} is too large.";

            return null;
        }

        return $trimmed;
    }
}
