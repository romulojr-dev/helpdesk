<?php

namespace App\Jobs;

use App\Models\Ticket;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Posts an urgent ticket to a Discord or Slack incoming webhook.
 *
 * The webhook address is a secret: anyone holding it can post to the channel.
 * It is read when the job runs, so it is never stored with the job, and it is
 * left out of the errors this job throws.
 */
class SendUrgentTicketAlert implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> Seconds, long enough to outlast a rate limit. */
    public array $backoff = [30, 120];

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Ticket $ticket) {}

    public function handle(): void
    {
        $url = config('helpdesk.alerts.webhook_url');

        if (! is_string($url) || $url === '') {
            return;
        }

        try {
            $response = Http::timeout(10)->post($url, parse_url($url, PHP_URL_HOST) === 'hooks.slack.com'
                ? $this->slackMessage()
                : $this->discordMessage());
        } catch (ConnectionException) {
            // Not chained: the original message repeats the address.
            throw new RuntimeException('Could not reach the alert webhook.');
        }

        if (! $response->successful()) {
            throw new RuntimeException("The alert webhook answered {$response->status()}.");
        }
    }

    /**
     * Visitors write the subject, so its mentions and formatting are switched off.
     *
     * @return array{content: string, allowed_mentions: array{parse: list<string>}}
     */
    private function discordMessage(): array
    {
        return [
            'content' => $this->text(fn (string $value): string => (string) preg_replace('/[\\\\`*_~|>#\[\]()]/', '\\\\$0', $value)),
            'allowed_mentions' => ['parse' => []],
        ];
    }

    /**
     * Slack reads mentions and links only between angle brackets.
     *
     * @return array{text: string}
     */
    private function slackMessage(): array
    {
        return [
            'text' => $this->text(fn (string $value): string => str_replace(['&', '<', '>'], ['&amp;', '&lt;', '&gt;'], $value)),
        ];
    }

    /**
     * @param  callable(string): string  $escape
     */
    private function text(callable $escape): string
    {
        $ticket = $this->ticket->loadMissing(['assignee', 'category.department']);

        return implode("\n", [
            "Urgent ticket #{$ticket->id}: ".$escape(Str::squish($ticket->subject)),
            $escape("{$ticket->category->department->name} / {$ticket->category->name}"),
            $escape($ticket->assignee->name ?? __('Unassigned')),
            route('tickets.show', $ticket),
        ]);
    }
}
