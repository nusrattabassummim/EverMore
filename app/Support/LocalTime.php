<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * The database stores UTC. This shows times to users in the marketplace's local time zone.
 */
class LocalTime
{
    /**
     * The format used by the browser's date and time picker.
     */
    public const INPUT_FORMAT = 'Y-m-d\TH:i';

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

    /**
     * Turn a stored time into a value for the date and time picker.
     */
    public static function toInput(?CarbonInterface $time): string
    {
        return $time === null
            ? ''
            : $time->copy()->setTimezone(self::zone())->format(self::INPUT_FORMAT);
    }

    /**
     * Turn a picked local time into UTC for the database.
     */
    public static function fromInput(string $value): Carbon
    {
        return Carbon::createFromFormat(self::INPUT_FORMAT, $value, self::zone())
            ->startOfMinute()
            ->utc();
    }
}
