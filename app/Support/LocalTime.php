<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * The database stores UTC. This shows times to users in the marketplace's local time zone.
 */
class LocalTime
{
    public static function zone(): string
    {
        return (string) config('app.display_timezone', 'Asia/Dhaka');
    }

    /**
     * Format a stored time for reading, e.g. "30 Dec 2026, 6:15 PM".
     */
    public static function format(?CarbonInterface $time): string
    {
        return $time === null
            ? ''
            : $time->copy()->setTimezone(self::zone())->format('j M Y, g:i A');
    }
}
