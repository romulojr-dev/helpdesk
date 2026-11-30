<?php

namespace App\Services\Metrics;

/**
 * Support figures for one date range. Averages are in seconds and are null when
 * there is nothing to average.
 */
final readonly class TicketMetrics
{
    public function __construct(
        public int $created,
        public int $resolved,
        /** Resolved tickets that had a staff reply. */
        public int $answered,
        /** Resolved tickets that met both targets of their priority. */
        public int $compliant,
        public ?float $averageFirstResponse,
        public ?float $averageResolution,
    ) {}

    /**
     * The share of resolved tickets that met both targets, as a percentage.
     */
    public function compliance(): ?float
    {
        // Cut off, not rounded, so a near miss never reads as 100%.
        return $this->resolved === 0 ? null : floor($this->compliant * 1000 / $this->resolved) / 10;
    }
}
