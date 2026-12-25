<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Listing extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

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

    public function images(): HasMany
    {
        return $this->hasMany(ListingImage::class)
            ->orderBy('sort_order');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isInactive(): bool
    {
        return $this->status === self::STATUS_INACTIVE;
    }

    public function canToggleStatus(): bool
    {
        return in_array($this->status, [self::STATUS_ACTIVE, self::STATUS_INACTIVE], true);
    }

    public function isFree(): bool
    {
        return (float) $this->price === 0.0;
    }

    public function formattedPrice(): string
    {
        $amount = (float) $this->price;
        $decimals = fmod($amount, 1.0) !== 0.0 ? 2 : 0;

        return '৳ '.number_format($amount, $decimals);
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
        return match ($this->status) {
            self::STATUS_ACTIVE => 'Active',
            self::STATUS_INACTIVE => 'Inactive',
            default => ucfirst(str_replace('_', ' ', (string) $this->status)),
        };
    }
}
