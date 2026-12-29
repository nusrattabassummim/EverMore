<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Auction extends Model
{
    use HasFactory;

    public const STATUS_OPEN = 'open';
    public const STATUS_WON = 'won';
    public const STATUS_NO_BIDS = 'no_bids';
    public const STATUS_CANCELLED = 'cancelled';

    public const MIN_DURATION_MINUTES = 5;
    public const MAX_DURATION_DAYS = 30;

    /**
     * How long the winner has to confirm before the seller may release the item.
     */
    public const CONFIRM_HOURS = 48;

    protected $fillable = [
        'listing_id',
        'original_price',
        'starting_price',
        'min_increment',
        'starts_at',
        'ends_at',
        'closed_at',
        'status',
        'highest_bid_id',
        'order_id',
    ];

    protected $casts = [
        'original_price' => 'decimal:2',
        'starting_price' => 'decimal:2',
        'min_increment' => 'decimal:2',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    /**
     * Complete bid history, newest (and therefore highest) first.
     */
    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class)->orderByDesc('id');
    }

    public function highestBid(): BelongsTo
    {
        return $this->belongsTo(Bid::class, 'highest_bid_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function isWon(): bool
    {
        return $this->status === self::STATUS_WON;
    }

    public function hasStarted(): bool
    {
        return $this->starts_at->lte(now());
    }

    public function hasEnded(): bool
    {
        return $this->ends_at->lte(now());
    }

    /**
     * Bids are accepted from the start time until just before the end time.
     */
    public function isLive(): bool
    {
        return $this->isOpen() && $this->hasStarted() && ! $this->hasEnded();
    }

    public function hasBids(): bool
    {
        return $this->highest_bid_id !== null;
    }

    /**
     * Times and prices are locked once someone has bid.
     */
    public function canBeChanged(): bool
    {
        return $this->isOpen() && ! $this->hasEnded() && ! $this->hasBids();
    }

    public function phaseLabel(): string
    {
        return match (true) {
            $this->status === self::STATUS_WON => 'Ended with a winner',
            $this->status === self::STATUS_NO_BIDS => 'Ended without bids',
            $this->status === self::STATUS_CANCELLED => 'Cancelled',
            $this->hasEnded() => 'Ended',
            $this->hasStarted() => 'Live',
            default => 'Not started',
        };
    }

    public function priceLabel(): string
    {
        return match (true) {
            $this->isWon() => 'Winning bid',
            $this->hasBids() => 'Current bid',
            default => 'Starting bid',
        };
    }

    /**
     * The highest bid, or the starting price while there are no bids.
     */
    public function currentPrice(): string
    {
        return $this->hasBids() ? $this->highestBid->amount : $this->starting_price;
    }

    public function formattedCurrentPrice(): string
    {
        return Money::format($this->currentPrice());
    }

    /**
     * The smallest amount the next bid may be.
     */
    public function minimumBid(): string
    {
        if (! $this->hasBids()) {
            return $this->starting_price;
        }

        return Money::fromPaisa(
            Money::toPaisa($this->highestBid->amount) + Money::toPaisa($this->min_increment)
        );
    }

    /**
     * Whether the winner missed the deadline, so the seller may release the item.
     */
    public function canReleaseWinner(): bool
    {
        return $this->isWon()
            && $this->order !== null
            && $this->order->isPending()
            && $this->order->created_at->copy()->addHours(self::CONFIRM_HOURS)->lte(now());
    }
}
