<?php

namespace App\Support;

final class Duration
{
    /**
     * A length of time in its two largest units: "35m", "2h 15m", "1d 4h".
     */
    public static function human(float $seconds): string
    {
        if ($seconds < 60) {
            return 'under 1m';
        }

        $minutes = (int) round($seconds / 60);
        $days = intdiv($minutes, 1440);
        $hours = intdiv($minutes % 1440, 60);

        $parts = $days > 0
            ? [$days.'d', $hours > 0 ? $hours.'h' : null]
            : [$hours > 0 ? $hours.'h' : null, $minutes % 60 > 0 ? ($minutes % 60).'m' : null];

        return implode(' ', array_filter($parts));
    }
}
