<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListingReport extends Model
{
    public const STATUS_OPEN = 'open';
    public const STATUS_RESOLVED = 'resolved';
    public const STATUS_DISMISSED = 'dismissed';

    public const REASON_OTHER = 'other';

    public const REASONS = [
        'misleading' => 'Misleading description or photos',
        'pricing' => 'Incorrect or misleading price',
        'suspicious' => 'Suspicious activity or possible scam',
        'prohibited' => 'Item should not be sold here',
        self::REASON_OTHER => 'Something else',
    ];

    protected $fillable = ['listing_id', 'reporter_id', 'reason', 'details', 'status'];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function reasonLabel(): string
    {
        return self::REASONS[$this->reason] ?? $this->reason;
    }
}
