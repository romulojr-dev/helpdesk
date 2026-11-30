<?php

use App\Actions\Tickets\CreateTicket;
use App\Actions\Tickets\ReplyToTicket;
use App\Actions\Tickets\UpdateTicket;
use App\Enums\TicketPriority;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\RequesterReplied;
use App\Notifications\StaffReplied;
use App\Notifications\TicketAssigned;
use App\Notifications\TicketCreated;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->customer = User::factory()->create();
    $this->agent = User::factory()->agent()->create();
});

function submit(User $customer): Ticket
{
    return app(CreateTicket::class)->handle($customer, [
        'subject' => 'Printer prints blank pages',
        'category_id' => Category::factory()->create()->id,
        'description' => 'Every page comes out white.',
    ]);
}

it('confirms a new ticket to the customer and tells the assigned agent', function () {
    Notification::fake();

    $ticket = submit($this->customer);

    Notification::assertSentTo($this->customer, TicketCreated::class, fn (TicketCreated $n) => $n->ticket->is($ticket));
    Notification::assertSentTo($this->agent, TicketAssigned::class);
    Notification::assertCount(2);
});

it('only confirms to the customer when no agent can take the ticket', function () {
    Notification::fake();
    $this->agent->forceFill(['is_active' => false])->save();

    submit($this->customer);

    Notification::assertSentTo($this->customer, TicketCreated::class);
    Notification::assertCount(1);
});

it('tells the customer about a staff reply', function (string $role) {
    Notification::fake();
    $ticket = Ticket::factory()->for($this->customer, 'requester')->assignedTo($this->agent)->create();
    $author = $role === 'agent' ? $this->agent : User::factory()->admin()->create();

    app(ReplyToTicket::class)->handle($ticket, $author, 'Looking into it.');

    Notification::assertSentTo($this->customer, StaffReplied::class);
    Notification::assertCount(1);
})->with(['agent', 'admin']);

it('tells the assigned agent about a customer reply', function () {
    Notification::fake();
    $ticket = Ticket::factory()->for($this->customer, 'requester')->assignedTo($this->agent)->create();

    app(ReplyToTicket::class)->handle($ticket, $this->customer, 'Still broken.');

    Notification::assertSentTo($this->agent, RequesterReplied::class);
    Notification::assertCount(1);
});

it('has nobody to tell about a reply on an unattended ticket', function (bool $assignedToInactive) {
    Notification::fake();
    $factory = Ticket::factory()->for($this->customer, 'requester');
    $ticket = $assignedToInactive
        ? $factory->assignedTo(User::factory()->agent()->inactive()->create())->create()
        : $factory->create();

    app(ReplyToTicket::class)->handle($ticket, $this->customer, 'Anyone there?');

    Notification::assertNothingSent();
})->with([true, false]);

it('sends nothing for a refused reply', function () {
    Notification::fake();
    $ticket = Ticket::factory()->for($this->customer, 'requester')->assignedTo($this->agent)->closed()->create();

    expect(fn () => app(ReplyToTicket::class)->handle($ticket, $this->customer, 'Hello?'))
        ->toThrow(AuthorizationException::class);

    Notification::assertNothingSent();
});

it('tells an agent who is given a ticket by a colleague', function () {
    Notification::fake();
    $colleague = User::factory()->agent()->create();
    $ticket = Ticket::factory()->assignedTo($this->agent)->create();

    app(UpdateTicket::class)->handle($ticket, $this->agent, ['assignee_id' => $colleague->id]);

    Notification::assertSentTo($colleague, TicketAssigned::class);
    Notification::assertCount(1);
});

it('sends nothing for changes that give nobody new work', function (Closure $changes) {
    Notification::fake();
    $ticket = Ticket::factory()->assignedTo(User::factory()->agent()->create())->create();

    app(UpdateTicket::class)->handle($ticket, $this->agent, $changes($ticket, $this->agent));

    Notification::assertNothingSent();
})->with([
    'taking it yourself' => [fn (Ticket $ticket, User $actor) => ['assignee_id' => $actor->id]],
    'unassigning' => [fn () => ['assignee_id' => null]],
    'keeping the assignee' => [fn (Ticket $ticket) => ['assignee_id' => $ticket->assignee_id]],
    'changing the priority' => [fn () => ['priority' => TicketPriority::Urgent]],
]);

it('queues every notification', function () {
    Queue::fake();

    submit($this->customer);

    Queue::assertPushed(SendQueuedNotifications::class, 2);

    foreach ([TicketCreated::class, StaffReplied::class, RequesterReplied::class, TicketAssigned::class] as $notification) {
        expect(is_subclass_of($notification, ShouldQueue::class))->toBeTrue();
    }
});

it('names the ticket and links to it', function (string $notification, string $line) {
    $ticket = Ticket::factory()->create(['subject' => 'Printer prints blank pages']);

    $mail = (new $notification($ticket))->toMail($this->customer);

    expect($mail->subject)->toBe("Ticket #{$ticket->id}: Printer prints blank pages")
        ->and($mail->actionUrl)->toBe(route('tickets.show', $ticket))
        ->and((string) $mail->render())->toContain($line);
})->with([
    [TicketCreated::class, 'We received your ticket.'],
    [StaffReplied::class, 'Support replied to your ticket.'],
    [RequesterReplied::class, 'The customer replied to a ticket assigned to you.'],
    [TicketAssigned::class, 'A ticket was assigned to you.'],
]);

// Mail bodies are Markdown, so text typed by a visitor must not become a link in someone's inbox.
it('keeps visitor text out of the message body', function () {
    $ticket = Ticket::factory()->create(['subject' => '[Reset your password](https://evil.example)']);

    $html = (string) (new TicketCreated($ticket))->toMail($this->customer)->render();

    expect($html)->not->toContain('href="https://evil.example"');
});
