<?php

namespace App\Support;

/**
 * Counts as GoHighLevel shows them on badges: 1216 becomes "1.2K", never the
 * raw number. Values are cut (not rounded) so 1999 reads "1.9K", not "2K".
 */
class CompactNumber
{
    public static function format(int $number): string
    {
        $number = max(0, $number);

        if ($number < 1000) {
            return (string) $number;
        }

        if ($number < 1_000_000) {
            return self::trim(floor($number / 100) / 10).'K';
        }

        return self::trim(floor($number / 100_000) / 10).'M';
    }

    private static function trim(float $value): string
    {
        return rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');
    }
}
