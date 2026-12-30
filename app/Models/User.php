<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_moderator' => 'boolean',
        ];
    }
    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    /**
     * Orders this user made as a buyer.
     */
    public function purchases(): HasMany
    {
        return $this->hasMany(Order::class, 'buyer_id');
    }

    /**
     * Confirmed sales of this user as a seller. Unconfirmed requests are not sales yet.
     */
    public function sales(): HasMany
    {
        return $this->hasMany(Order::class, 'seller_id')->whereNotNull('confirmed_at');
    }

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class);
    }

    /**
     * Listings this user saved to look at again.
     */
    public function watchlistItems(): HasMany
    {
        return $this->hasMany(WatchlistItem::class);
    }

    /**
     * Not mass assignable: only the moderator:add command can grant this role.
     */
    public function isModerator(): bool
    {
        return $this->is_moderator === true;
    }

    public function sellerProfile(): HasOne
    {
        return $this->hasOne(SellerProfile::class);
    }

    public function reviewsReceived(): HasMany
    {
        return $this->hasMany(Review::class, 'reviewee_id');
    }

    /**
     * Average buyer rating of this seller, or null while nobody has reviewed them.
     */
    public function sellerRating(): ?string
    {
        $average = $this->reviewsReceived()->aboutSeller()->avg('rating');

        return $average === null ? null : number_format((float) $average, 1);
    }

    /**
     * Name shown in public bid history, e.g. "Nusrat Mim" becomes "N***m".
     */
    public function maskedName(): string
    {
        $name = trim($this->name);

        return mb_substr($name, 0, 1).'***'.mb_substr($name, -1);
    }

    /**
     * Accounts with marketplace records must stay, because other users' orders depend on them.
     */
    public function hasMarketplaceRecords(): bool
    {
        return $this->listings()->exists()
            || $this->purchases()->exists()
            || $this->bids()->exists();
    }
}
