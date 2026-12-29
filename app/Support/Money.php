<?php

namespace App\Support;

/**
 * Small helper so every page prints and compares prices in exactly the same way.
 */
class Money
{
    /**
     * Format an amount in Bangladeshi Taka, e.g. "৳ 1,500" or "৳ 1,500.50".
     */
    public static function format(string|int|float|null $amount): string
    {
        $paisa = self::toPaisa($amount);
        $decimals = $paisa % 100 !== 0 ? 2 : 0;

        return '৳ '.number_format($paisa / 100, $decimals);
    }

    /**
     * Convert an amount to whole paisa. Integers avoid decimal rounding mistakes.
     */
    public static function toPaisa(string|int|float|null $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    /**
     * Convert whole paisa back to a two-decimal string for the database.
     */
    public static function fromPaisa(int $paisa): string
    {
        return number_format($paisa / 100, 2, '.', '');
    }

    /**
     * Check whether two amounts are exactly the same price.
     */
    public static function same(string|int|float|null $first, string|int|float|null $second): bool
    {
        return self::toPaisa($first) === self::toPaisa($second);
    }
}
