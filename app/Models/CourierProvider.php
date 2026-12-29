<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CourierProvider extends Model
{
    public const GATEWAY_MANUAL = 'manual';
    public const GATEWAY_SIMULATED = 'simulated';

    protected $fillable = ['name', 'code', 'gateway', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isManual(): bool
    {
        return $this->gateway === self::GATEWAY_MANUAL;
    }
}
