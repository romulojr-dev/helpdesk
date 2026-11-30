<?php

namespace App\Services\Metrics;

use App\Enums\TicketPriority;
use App\Models\Ticket;
use App\Support\DateRange;

/**
 * "Created" counts tickets created in the range. Everything else is over tickets
 * resolved in the range. A ticket met its targets when both its first staff reply
 * and its resolution came within the hours set for its current priority, so a
 * ticket resolved without a reply did not.
 */
final class TicketMetricsService
{
    private const string FIRST_RESPONSE = 'timestampdiff(second, created_at, first_responded_at)';

    private const string RESOLUTION = 'timestampdiff(second, created_at, resolved_at)';

    public function for(DateRange $range): TicketMetrics
    {
        $created = Ticket::query()
            ->where('created_at', '>=', $range->start())
            ->where('created_at', '<', $range->end())
            ->count();

        [$replyTarget, $replyBindings] = $this->targetSeconds('first_response');
        [$resolutionTarget, $resolutionBindings] = $this->targetSeconds('resolution');

        $resolved = Ticket::query()
            ->where('resolved_at', '>=', $range->start())
            ->where('resolved_at', '<', $range->end())
            ->selectRaw('count(*) as resolved')
            ->selectRaw('count(first_responded_at) as answered')
            ->selectRaw('avg('.self::FIRST_RESPONSE.') as first_response')
            ->selectRaw('avg('.self::RESOLUTION.') as resolution')
            ->selectRaw(
                'coalesce(sum('.self::FIRST_RESPONSE." <= {$replyTarget} and ".self::RESOLUTION." <= {$resolutionTarget}), 0) as compliant",
                [...$replyBindings, ...$resolutionBindings],
            )
            ->toBase()
            ->first();

        return new TicketMetrics(
            created: $created,
            resolved: (int) ($resolved->resolved ?? 0),
            answered: (int) ($resolved->answered ?? 0),
            compliant: (int) ($resolved->compliant ?? 0),
            averageFirstResponse: isset($resolved->first_response) ? (float) $resolved->first_response : null,
            averageResolution: isset($resolved->resolution) ? (float) $resolved->resolution : null,
        );
    }

    /**
     * SQL giving each row its target in seconds, from the configured hours.
     *
     * @return array{literal-string, list<int|string>}
     */
    private function targetSeconds(string $target): array
    {
        $cases = '';
        $bindings = [];

        foreach (TicketPriority::cases() as $priority) {
            $cases .= ' when ? then ?';
            array_push($bindings, $priority->value, config()->integer("helpdesk.sla.{$priority->value}.{$target}") * 3600);
        }

        return ["case priority{$cases} end", $bindings];
    }
}
