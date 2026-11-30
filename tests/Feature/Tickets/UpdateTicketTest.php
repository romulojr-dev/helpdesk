<?php

use App\Actions\Tickets\UpdateTicket;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Livewire\Tickets\Show;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->freezeSecond();
    $this->agent = User::factory()->agent()->create(['name' => 'Alex Cruz']);
});

function change(Ticket $ticket, User $actor, array $changes): Ticket
{
    app(UpdateTicket::class)->handle($ticket, $actor, $changes);

    return $ticket->refresh();
}

it('records the resolved time when a ticket is resolved or closed', function (TicketStatus $status) {
    $ticket = change(Ticket::factory()->create(), $this->agent, ['status' => $status]);

    expect($ticket->status)->toBe($status)
        ->and($ticket->resolved_at?->equalTo(now()))->toBeTrue()
        ->and($ticket->first_responded_at)->toBeNull();
})->with([TicketStatus::Resolved, TicketStatus::Closed]);

it('keeps the resolved time when a resolved ticket is closed', function () {
    $ticket = Ticket::factory()->resolved()->create();
    $resolvedAt = $ticket->resolved_at;
    $this->travel(2)->days();

    $ticket = change($ticket, $this->agent, ['status' => TicketStatus::Closed]);

    expect($ticket->resolved_at?->equalTo($resolvedAt))->toBeTrue();
});

it('clears the resolved time when a ticket is reopened', function (string $from, TicketStatus $to) {
    $ticket = change(Ticket::factory()->{$from}()->create(), $this->agent, ['status' => $to]);

    expect($ticket->status)->toBe($to)->and($ticket->resolved_at)->toBeNull();
})->with(['resolved', 'closed'])->with([TicketStatus::Open, TicketStatus::Pending]);

it('changes the priority without touching the status', function () {
    $ticket = change(Ticket::factory()->pending()->create(), $this->agent, ['priority' => TicketPriority::Urgent]);

    expect($ticket->priority)->toBe(TicketPriority::Urgent)->and($ticket->status)->toBe(TicketStatus::Pending);
});

it('assigns and unassigns a ticket', function () {
    $ticket = change(Ticket::factory()->create(), $this->agent, ['assignee_id' => $this->agent->id]);
    expect($ticket->assignee_id)->toBe($this->agent->id);

    $ticket = change($ticket, $this->agent, ['assignee_id' => null]);
    expect($ticket->assignee_id)->toBeNull();
});

it('lets an admin change a ticket', function () {
    $ticket = change(Ticket::factory()->create(), User::factory()->admin()->create(), ['priority' => TicketPriority::High]);

    expect($ticket->priority)->toBe(TicketPriority::High);
});

it('only assigns to an active agent', function (Closure $assignee) {
    $ticket = Ticket::factory()->create();

    expect(fn () => change($ticket, $this->agent, ['assignee_id' => $assignee()]))
        ->toThrow(ValidationException::class);
    expect($ticket->refresh()->assignee_id)->toBeNull();
})->with([
    'a customer' => [fn () => User::factory()->create()->id],
    'an admin' => [fn () => User::factory()->admin()->create()->id],
    'an inactive agent' => [fn () => User::factory()->agent()->inactive()->create()->id],
    'nobody known' => [fn () => 999999],
]);

it('keeps an assignee who has since become inactive', function () {
    $gone = User::factory()->agent()->inactive()->create();
    $ticket = Ticket::factory()->assignedTo($gone)->create();

    $ticket = change($ticket, $this->agent, ['assignee_id' => $gone->id, 'priority' => TicketPriority::Low]);

    expect($ticket->assignee_id)->toBe($gone->id)->and($ticket->priority)->toBe(TicketPriority::Low);
});

it('refuses changes from anyone but active staff', function (string $who) {
    $ticket = Ticket::factory()->create();
    $actor = match ($who) {
        'the requester' => $ticket->requester,
        'another customer' => User::factory()->create(),
        'an inactive agent' => User::factory()->agent()->inactive()->create(),
    };

    expect(fn () => change($ticket, $actor, ['status' => TicketStatus::Closed]))
        ->toThrow(AuthorizationException::class);
    expect($ticket->refresh()->status)->toBe(TicketStatus::Open);
})->with(['the requester', 'another customer', 'an inactive agent']);

it('saves each control on the ticket page as it changes', function () {
    $ticket = Ticket::factory()->create();

    Livewire::actingAs($this->agent)->test(Show::class, ['ticket' => $ticket])
        ->assertSet('status', 'open')
        ->assertSet('priority', 'medium')
        ->assertSet('assigneeId', '')
        ->set('status', 'resolved')
        ->set('priority', 'urgent')
        ->set('assigneeId', (string) $this->agent->id)
        ->assertHasNoErrors()
        ->assertDispatched('toast-show');

    expect($ticket->refresh())
        ->status->toBe(TicketStatus::Resolved)
        ->priority->toBe(TicketPriority::Urgent)
        ->assignee_id->toBe($this->agent->id);
});

it('unassigns from the ticket page', function () {
    $ticket = Ticket::factory()->assignedTo($this->agent)->create();

    Livewire::actingAs($this->agent)->test(Show::class, ['ticket' => $ticket])
        ->assertSet('assigneeId', (string) $this->agent->id)
        ->set('assigneeId', '');

    expect($ticket->refresh()->assignee_id)->toBeNull();
});

it('shows the new status in the control after a staff reply', function () {
    Livewire::actingAs($this->agent)->test(Show::class, ['ticket' => Ticket::factory()->create()])
        ->set('body', 'Looking into it.')
        ->call('reply')
        ->assertSet('status', 'pending');
});

it('does not undo a change made elsewhere when saving one control', function () {
    $ticket = Ticket::factory()->create();
    $component = Livewire::actingAs($this->agent)->test(Show::class, ['ticket' => $ticket]);

    Ticket::query()->whereKey($ticket->id)->update(['status' => TicketStatus::Pending]);

    $component->set('priority', 'high')->assertSet('status', 'pending');

    expect($ticket->refresh())->status->toBe(TicketStatus::Pending)->priority->toBe(TicketPriority::High);
});

it('explains a value the controls do not allow', function (string $property, string $value, string $message) {
    $ticket = Ticket::factory()->create();

    Livewire::actingAs($this->agent)->test(Show::class, ['ticket' => $ticket])
        ->set($property, $value)
        ->assertHasErrors($property)
        ->assertSee($message);

    expect($ticket->refresh())
        ->status->toBe(TicketStatus::Open)
        ->priority->toBe(TicketPriority::Medium)
        ->assignee_id->toBeNull();
})->with([
    ['status', 'lost', 'Choose a status.'],
    ['priority', 'extreme', 'Choose a priority.'],
    ['assigneeId', '999999', 'Choose an active agent.'],
]);

it('offers staff the controls with active agents only', function () {
    User::factory()->agent()->create(['name' => 'Sam Lee']);
    User::factory()->agent()->inactive()->create(['name' => 'Gone Agent']);
    User::factory()->admin()->create(['name' => 'Ada Admin']);

    Livewire::actingAs($this->agent)->test(Show::class, ['ticket' => Ticket::factory()->create()])
        ->assertSeeHtml('wire:model.live="status"')
        ->assertSeeHtml('wire:model.live="priority"')
        ->assertSeeHtml('wire:model.live="assigneeId"')
        ->assertSee('Unassigned')
        ->assertSee('Sam Lee')
        ->assertDontSee('Gone Agent')
        ->assertDontSee('Ada Admin');
});

it('names an inactive assignee in the control', function () {
    $gone = User::factory()->agent()->inactive()->create(['name' => 'Gone Agent']);

    Livewire::actingAs($this->agent)->test(Show::class, ['ticket' => Ticket::factory()->assignedTo($gone)->create()])
        ->assertSee('Gone Agent (unavailable)');
});

it('shows customers no controls', function () {
    $ticket = Ticket::factory()->create();

    Livewire::actingAs($ticket->requester)->test(Show::class, ['ticket' => $ticket])
        ->assertDontSeeHtml('wire:model.live="status"')
        ->assertDontSeeHtml('wire:model.live="priority"')
        ->assertDontSeeHtml('wire:model.live="assigneeId"');
});

it('refuses a customer who sends a control value anyway', function (string $property, string $value) {
    $ticket = Ticket::factory()->create();

    Livewire::actingAs($ticket->requester)->test(Show::class, ['ticket' => $ticket])
        ->set($property, $value)
        ->assertForbidden();

    expect($ticket->refresh())
        ->status->toBe(TicketStatus::Open)
        ->priority->toBe(TicketPriority::Medium)
        ->assignee_id->toBeNull();
})->with([
    ['status', 'closed'],
    ['priority', 'urgent'],
    ['assigneeId', '1'],
]);
