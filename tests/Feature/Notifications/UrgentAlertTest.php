<?php

use App\Actions\Tickets\UpdateTicket;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Jobs\SendUrgentTicketAlert;
use App\Livewire\Tickets\Show;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;

uses(RefreshDatabase::class);

const DISCORD_URL = 'https://discord.com/api/webhooks/123/secret-token';
const SLACK_URL = 'https://hooks.slack.com/services/T000/B000/secret-token';

beforeEach(function () {
    config(['helpdesk.alerts.webhook_url' => DISCORD_URL]);
    Http::preventStrayRequests();
    $this->agent = User::factory()->agent()->create(['name' => 'Alex Cruz']);
});

function raise(Ticket $ticket, User $actor, TicketPriority $priority = TicketPriority::Urgent): void
{
    app(UpdateTicket::class)->handle($ticket, $actor, ['priority' => $priority]);
}

it('queues an alert when staff make a ticket urgent', function (string $role) {
    Queue::fake();
    $ticket = Ticket::factory()->create();

    raise($ticket, User::factory()->{$role}()->create());

    Queue::assertPushed(SendUrgentTicketAlert::class, fn (SendUrgentTicketAlert $job) => $job->ticket->is($ticket));
})->with(['agent', 'admin']);

it('queues an alert from the ticket page', function () {
    Queue::fake();

    Livewire::actingAs($this->agent)->test(Show::class, ['ticket' => Ticket::factory()->create()])
        ->set('priority', 'urgent');

    Queue::assertPushed(SendUrgentTicketAlert::class, 1);
});

it('queues an alert from the API', function () {
    Queue::fake();
    Sanctum::actingAs($this->agent);

    $this->patchJson(route('api.v1.tickets.update', Ticket::factory()->create()), ['priority' => 'urgent'])->assertOk();

    Queue::assertPushed(SendUrgentTicketAlert::class, 1);
});

it('queues nothing when a customer tries to make a ticket urgent', function () {
    Queue::fake();
    $ticket = Ticket::factory()->create();
    Sanctum::actingAs($ticket->requester);

    $this->patchJson(route('api.v1.tickets.update', $ticket), ['priority' => 'urgent'])->assertForbidden();
    Livewire::actingAs($ticket->requester)->test(Show::class, ['ticket' => $ticket])
        ->set('priority', 'urgent')
        ->assertForbidden();

    Queue::assertNothingPushed();
});

it('queues nothing while no webhook is set', function (?string $url) {
    Queue::fake();
    config(['helpdesk.alerts.webhook_url' => $url]);

    raise(Ticket::factory()->create(), $this->agent);

    Queue::assertNotPushed(SendUrgentTicketAlert::class);
})->with([null, '']);

it('queues nothing for another priority', function () {
    Queue::fake();

    raise(Ticket::factory()->create(), $this->agent, TicketPriority::High);

    Queue::assertNotPushed(SendUrgentTicketAlert::class);
});

it('queues nothing when the ticket was urgent already', function () {
    Queue::fake();

    raise(Ticket::factory()->create(['priority' => TicketPriority::Urgent]), $this->agent);

    Queue::assertNotPushed(SendUrgentTicketAlert::class);
});

it('queues nothing for a finished ticket', function (string $state) {
    Queue::fake();

    raise(Ticket::factory()->{$state}()->create(), $this->agent);

    Queue::assertNotPushed(SendUrgentTicketAlert::class);
})->with(['resolved', 'closed']);

it('queues nothing when the same change also resolves the ticket', function () {
    Queue::fake();

    app(UpdateTicket::class)->handle(Ticket::factory()->create(), $this->agent, [
        'status' => TicketStatus::Resolved,
        'priority' => TicketPriority::Urgent,
    ]);

    Queue::assertNotPushed(SendUrgentTicketAlert::class);
});

it('alerts once an hour for each ticket', function () {
    Queue::fake();
    [$first, $second] = Ticket::factory()->count(2)->create();
    $toggle = function (Ticket $ticket): void {
        raise($ticket, $this->agent, TicketPriority::Low);
        raise($ticket, $this->agent);
    };

    $toggle($first);
    $toggle($first);
    $toggle($second);
    Queue::assertPushed(SendUrgentTicketAlert::class, 2);

    $this->travel(61)->minutes();
    $toggle($first);
    Queue::assertPushed(SendUrgentTicketAlert::class, 3);
});

it('posts the ticket to Discord without letting its text mention or link', function () {
    Http::fake(['discord.com/*' => Http::response(status: 204)]);
    $ticket = Ticket::factory()->assignedTo($this->agent)->create([
        'subject' => "@everyone [reset](https://evil.test)\nnow",
        'priority' => TicketPriority::Urgent,
    ]);

    SendUrgentTicketAlert::dispatchSync($ticket);

    Http::assertSent(function (Request $request) use ($ticket) {
        $content = $request['content'];

        return $request->url() === DISCORD_URL
            && $request['allowed_mentions'] === ['parse' => []]
            && str_contains($content, "Urgent ticket #{$ticket->id}: @everyone \\[reset\\]\\(https://evil.test\\) now\n")
            && str_contains($content, "{$ticket->category->department->name} / {$ticket->category->name}")
            && str_contains($content, 'Alex Cruz')
            && str_ends_with($content, route('tickets.show', $ticket));
    });
});

it('posts to Slack with its control characters escaped', function () {
    config(['helpdesk.alerts.webhook_url' => SLACK_URL]);
    Http::fake(['hooks.slack.com/*' => Http::response('ok')]);
    $ticket = Ticket::factory()->create(['subject' => '<!channel> a & b']);

    SendUrgentTicketAlert::dispatchSync($ticket);

    Http::assertSent(fn (Request $request) => $request->url() === SLACK_URL
        && str_contains($request['text'], '&lt;!channel&gt; a &amp; b')
        && str_contains($request['text'], 'Unassigned')
        && ! isset($request['content']));
});

it('sends nothing if the webhook was removed before the job ran', function () {
    config(['helpdesk.alerts.webhook_url' => null]);
    Http::fake();

    SendUrgentTicketAlert::dispatchSync(Ticket::factory()->create());

    Http::assertNothingSent();
});

it('fails without repeating the secret address', function (Closure $answer, string $message) {
    Http::fake(['discord.com/*' => $answer()]);

    try {
        (new SendUrgentTicketAlert(Ticket::factory()->create()))->handle();
        $this->fail('The job should have failed.');
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toBe($message)
            ->and($exception->getPrevious())->toBeNull()
            ->and((string) $exception)->not->toContain('secret-token');
    }
})->with([
    'an error answer' => [fn () => fn () => Http::response('no', 500), 'The alert webhook answered 500.'],
    'no connection' => [fn () => Http::failedConnection('Timed out for '.DISCORD_URL), 'Could not reach the alert webhook.'],
]);

it('keeps outgoing request addresses out of Sentry', function () {
    expect(config('sentry.breadcrumbs.http_client_requests'))->toBeFalse()
        ->and(config('sentry.tracing.http_client_requests'))->toBeFalse();
});
