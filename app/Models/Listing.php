<?php

namespace App\Models;

use App\Observers\ListingObserver;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[ObservedBy(ListingObserver::class)]
class Listing extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_RESERVED = 'reserved';
    public const STATUS_SOLD = 'sold';

    public const STATUS_UNAVAILABLE = 'unavailable';
    public const STATUS_WITHDRAWN = 'withdrawn';

    /**
     * Hidden by a moderator. The seller cannot change or publish it.
     */
    public const STATUS_REMOVED = 'removed';

    public const STATUS_LABELS = [
        self::STATUS_ACTIVE => 'Active',
        self::STATUS_INACTIVE => 'Inactive',
        self::STATUS_UNAVAILABLE => 'Temporarily unavailable',
        self::STATUS_WITHDRAWN => 'Withdrawn',
        self::STATUS_RESERVED => 'Reserved',
        self::STATUS_SOLD => 'Sold',
        self::STATUS_REMOVED => 'Removed by moderator',
    ];

    /**
     * Status changes a seller may make by hand. Reserved is set only by orders and auctions.
     */
    public const SELLER_TRANSITIONS = [
        self::STATUS_ACTIVE => [self::STATUS_UNAVAILABLE, self::STATUS_WITHDRAWN, self::STATUS_SOLD],
        self::STATUS_INACTIVE => [self::STATUS_UNAVAILABLE, self::STATUS_WITHDRAWN, self::STATUS_SOLD],
        self::STATUS_UNAVAILABLE => [self::STATUS_ACTIVE, self::STATUS_WITHDRAWN, self::STATUS_SOLD],
        self::STATUS_WITHDRAWN => [self::STATUS_ACTIVE],
    ];

    public const SALE_FIXED = 'fixed';
    public const SALE_AUCTION = 'auction';

    /**
     * A fixed-price item up to this many Taka counts as low-cost.
     */
    public const LOW_COST_MAX = 200;

    public const OFFER_FREE = 'free';
    public const OFFER_LOW_COST = 'low_cost';

    public const OFFER_OPTIONS = [
        self::OFFER_FREE => 'Free items',
        self::OFFER_LOW_COST => 'Low-cost items (up to ৳ '.self::LOW_COST_MAX.')',
    ];

    public const SORT_NEWEST = 'newest';
    public const SORT_LOWEST_PRICE = 'lowest_price';

    public const SORT_OPTIONS = [
        self::SORT_NEWEST => 'Newest First',
        self::SORT_LOWEST_PRICE => 'Lowest Price First',
    ];

    public const MAX_IMAGES = 6;
    public const MAX_IMAGE_SIZE_KB = 4096;
    public const ALLOWED_IMAGE_MIMES = ['jpeg', 'jpg', 'png', 'webp'];

    public const CONDITIONS = [
        'like_new' => 'Like New',
        'good' => 'Good',
        'fair' => 'Fair',
        'poor' => 'Poor',
    ];

    public const CONDITION_DESCRIPTIONS = [
        'like_new' => 'Used briefly with virtually no visible signs of wear.',
        'good' => 'Lightly used with minor cosmetic wear, works as expected.',
        'fair' => 'Noticeable wear from regular use, priced accordingly.',
        'poor' => 'Heavy wear or cosmetic damage; best for repair or budget use.',
    ];

    public const FUNCTIONALITY_OPTIONS = [
        'fully_functional' => 'Fully Functional',
        'partially_functional' => 'Partially Functional',
        'not_functional' => 'Not Functional',
    ];

    public const FUNCTIONALITY_DESCRIPTIONS = [
        'fully_functional' => 'All core features and functions work properly.',
        'partially_functional' => 'Works overall, but some features have issues or limitations.',
        'not_functional' => 'Does not currently work; suitable for parts or repair.',
    ];

    protected $fillable = [
        'category_id',
        'title',
        'description',
        'brand',
        'price',
        'condition',
        'visible_wear',
        'defects',
        'maintenance_history',
        'functionality',
        'status',
        'sale_type',
    ];

    protected $casts = [
        'price' => 'decimal:2',
    ];

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ListingBatch::class, 'listing_batch_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ListingImage::class)
            ->orderBy('sort_order');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function auctions(): HasMany
    {
        return $this->hasMany(Auction::class);
    }

    /**
     * Only one auction can be open at a time, so the newest one is always the current one.
     */
    public function latestAuction(): HasOne
    {
        return $this->hasOne(Auction::class)->latestOfMany();
    }

    public function isAuction(): bool
    {
        return $this->sale_type === self::SALE_AUCTION;
    }

    public function hasOpenAuction(): bool
    {
        return $this->isAuction() && $this->latestAuction?->isOpen() === true;
    }

    /**
     * A seller can start an auction for any listing that is not sold, reserved or already in one.
     */
    public function canStartAuction(): bool
    {
        return ($this->isActive() || $this->isInactive()) && ! $this->hasOpenAuction();
    }

    /**
     * After an unsuccessful auction the item goes back to the seller, hidden and fixed-price.
     * The asking price from before the auction is restored, so the low starting bid never
     * becomes a buy-now price by accident.
     */
    public function returnToSeller(?string $askingPrice): void
    {
        $this->update([
            'status' => self::STATUS_INACTIVE,
            'sale_type' => self::SALE_FIXED,
            'price' => $askingPrice ?? $this->price,
        ]);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isInactive(): bool
    {
        return $this->status === self::STATUS_INACTIVE;
    }

    public function isReserved(): bool
    {
        return $this->status === self::STATUS_RESERVED;
    }

    public function isSold(): bool
    {
        return $this->status === self::STATUS_SOLD;
    }

    public function isRemoved(): bool
    {
        return $this->status === self::STATUS_REMOVED;
    }

    /**
     * The seller may only change a listing (including its price) while it is not reserved,
     * sold, removed by a moderator or in an open auction.
     */
    public function isEditable(): bool
    {
        return ! $this->isReserved() && ! $this->isSold() && ! $this->isRemoved() && ! $this->hasOpenAuction();
    }

    /**
     * Whether a buyer can request this item at its asking price. Auction items are sold by bidding.
     */
    public function isAvailableToBuy(): bool
    {
        return $this->isActive() && ! $this->isAuction();
    }

    public function canToggleStatus(): bool
    {
        return in_array($this->status, [self::STATUS_ACTIVE, self::STATUS_INACTIVE], true)
            && ! $this->hasOpenAuction();
    }

    public function isFree(): bool
    {
        return (float) $this->price === 0.0;
    }

    /**
     * Auctions are never low-cost, because their final price is not known yet.
     */
    public function isLowCost(): bool
    {
        return ! $this->isFree() && ! $this->isAuction() && (float) $this->price <= self::LOW_COST_MAX;
    }

    public function formattedPrice(): string
    {
        return $this->isAuction() && $this->latestAuction !== null
            ? $this->latestAuction->formattedCurrentPrice()
            : Money::format($this->price);
    }

    /**
     * Short text explaining what the displayed price means.
     */
    public function priceLabel(): string
    {
        return $this->isAuction() && $this->latestAuction !== null
            ? $this->latestAuction->priceLabel()
            : 'Asking price';
    }

    public function conditionLabel(): string
    {
        return self::CONDITIONS[$this->condition] ?? ucfirst(str_replace('_', ' ', (string) $this->condition));
    }

    public function functionalityLabel(): string
    {
        return self::FUNCTIONALITY_OPTIONS[$this->functionality] ?? ucfirst(str_replace('_', ' ', (string) $this->functionality));
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function statusChanges(): HasMany
    {
        return $this->hasMany(ListingStatusChange::class)->orderByDesc('id');
    }

    /**
     * Statuses the seller can choose right now. An open auction locks the listing.
     *
     * @return array<int, string>
     */
    public function sellerStatusChoices(): array
    {
        return $this->hasOpenAuction() ? [] : (self::SELLER_TRANSITIONS[$this->status] ?? []);
    }

    /**
     * Scope a query to only include active listings.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('status'), self::STATUS_ACTIVE);
    }

    /**
     * Scope a query to search title, description, and brand safely.
     * Escapes LIKE wildcard characters and groups OR conditions inside a nested WHERE clause.
     */
    public function scopeSearch(Builder $query, ?string $keyword): Builder
    {
        if ($keyword === null) {
            return $query;
        }

        $term = trim($keyword);

        if ($term === '') {
            return $query;
        }

        // '!' as the escape character works on both MariaDB and SQLite; a backslash does not.
        $escaped = strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']);
        $pattern = '%'.$escaped.'%';

        return $query->where(function (Builder $subQuery) use ($pattern): void {
            $subQuery->whereRaw("title like ? escape '!'", [$pattern])
                ->orWhereRaw("description like ? escape '!'", [$pattern])
                ->orWhereRaw("brand like ? escape '!'", [$pattern]);
        });
    }

    /**
     * Scope a query to apply catalog filters (category slug, brand, min/max price, free or low-cost).
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $categorySlug = $filters['category'] ?? null;
        if (is_string($categorySlug) && $categorySlug !== '') {
            $query->whereHas('category', function (Builder $categoryQuery) use ($categorySlug): void {
                $categoryQuery->where('slug', $categorySlug);
            });
        }

        $brand = $filters['brand'] ?? null;
        if (is_string($brand) && $brand !== '') {
            $query->where('brand', $brand);
        }

        $minPrice = $filters['min_price'] ?? null;
        if ($minPrice !== null && $minPrice !== '') {
            $query->where('price', '>=', (float) $minPrice);
        }

        $maxPrice = $filters['max_price'] ?? null;
        if ($maxPrice !== null && $maxPrice !== '') {
            $query->where('price', '<=', (float) $maxPrice);
        }

        $offer = $filters['offer'] ?? null;
        if ($offer === self::OFFER_FREE) {
            $query->where('sale_type', self::SALE_FIXED)->where('price', 0);
        } elseif ($offer === self::OFFER_LOW_COST) {
            $query->where('sale_type', self::SALE_FIXED)
                ->where('price', '>', 0)
                ->where('price', '<=', self::LOW_COST_MAX);
        }

        return $query;
    }

    /**
     * Scope a query to apply allowlisted, deterministic sorting with an ID tie-breaker.
     */
    public function scopeApplySort(Builder $query, ?string $sort): Builder
    {
        return match ($sort) {
            self::SORT_LOWEST_PRICE => $query->orderBy('price', 'asc')->orderByDesc('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };
    }
}
