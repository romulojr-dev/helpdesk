<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Whole days in UTC, both ends included.
 */
final readonly class DateRange
{
    private function __construct(
        public CarbonImmutable $from,
        public CarbonImmutable $to,
    ) {}

    /**
     * @param  string  $from  A date such as 2026-11-01.
     * @param  string  $to  The last day included.
     */
    public static function days(string $from, string $to): self
    {
        return new self(
            CarbonImmutable::parse($from, 'UTC')->startOfDay(),
            CarbonImmutable::parse($to, 'UTC')->startOfDay(),
        );
    }

    /**
     * The first moment included.
     */
    public function start(): CarbonImmutable
    {
        return $this->from;
    }

    /**
     * The first moment after the range, for a "less than" comparison.
     */
    public function end(): CarbonImmutable
    {
        return $this->to->addDay();
    }
}
