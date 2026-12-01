<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The time label of a row in the conversation list, as GoHighLevel shows it:
 * "12:49 AM" for today, "Aug 14" for earlier this year, "Aug 14, 2025" for
 * earlier years. This is the server-side fallback in the app time zone; the
 * browser re-renders it in the user's own time zone (public/js/inbox-time.js).
 */
class ConversationTime
{
    public static function label(?CarbonInterface $at, ?CarbonInterface $now = null): string
    {
        if ($at === null) {
            return '';
        }

        $zone = (string) config('app.timezone');
        $time = CarbonImmutable::instance($at)->setTimezone($zone);
        $today = CarbonImmutable::instance($now ?? now())->setTimezone($zone);

        if ($time->isSameDay($today)) {
            return $time->format('g:i A');
        }

        return $time->year === $today->year ? $time->format('M j') : $time->format('M j, Y');
    }
}
