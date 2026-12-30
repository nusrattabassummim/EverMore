<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A permanent record of what a moderator decided and why.
 */
class ModerationAction extends Model
{
    public const DISMISS = 'dismiss';
    public const WARN = 'warn';
    public const REMOVE = 'remove';
    public const RESTORE = 'restore';

    /**
     * Decisions a moderator can make about a report.
     */
    public const DECISIONS = [
        self::DISMISS => 'Dismiss: nothing is wrong',
        self::WARN => 'Warn the seller',
        self::REMOVE => 'Remove the listing',
    ];

    public const LABELS = [
        self::DISMISS => 'Report dismissed',
        self::WARN => 'Seller warned',
        self::REMOVE => 'Listing removed',
        self::RESTORE => 'Listing restored',
    ];

    protected $fillable = ['listing_id', 'listing_report_id', 'moderator_id', 'action', 'note'];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderator_id');
    }

    public function label(): string
    {
        return self::LABELS[$this->action] ?? $this->action;
    }
}
