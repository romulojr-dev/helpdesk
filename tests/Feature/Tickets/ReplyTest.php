<?php

use App\Actions\Tickets\ReplyToTicket;
use App\Enums\TicketStatus;
use App\Livewire\Tickets\Show;
use App\Models\Comment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->freezeSecond();
    $this->customer = User::factory()->create();
    $this->agent = User::factory()->agent()->create();
});

it('moves an open ticket to pending on a staff reply and records the first response', function () {
    $ticket = Ticket::factory()->for($this->customer, 'requester')->create();

    app(ReplyToTicket::class)->handle($ticket, $this->agent, 'Looking into it.');

    expect($ticket->refresh()->status)->toBe(TicketStatus::Pending)
        ->and($ticket->first_responded_at?->equalTo(now()))->toBeTrue()
        ->and(Comment::query()->sole()->user_id)->toBe($this->agent->id);
});

it('keeps the first response time on later staff replies', function () {
    $ticket = Ticket::factory()->for($this->customer, 'requester')->create();
    app(ReplyToTicket::class)->handle($ticket, $this->agent, 'First.');
    $first = $ticket->refresh()->first_responded_at;

    $this->travel(2)->hours();
    app(ReplyToTicket::class)->handle($ticket, $this->agent, 'Second.');

    expect($ticket->refresh()->first_responded_at?->equalTo($first))->toBeTrue()
        ->and($ticket->status)->toBe(TicketStatus::Pending);
});

it('leaves a resolved ticket resolved on a staff reply', function () {
    $ticket = Ticket::factory()->for($this->customer, 'requester')->resolved()->create();

    app(ReplyToTicket::class)->handle($ticket, $this->agent, 'One more note.');

    expect($ticket->refresh()->status)->toBe(TicketStatus::Resolved)
        ->and($ticket->resolved_at)->not->toBeNull();
});

it('reopens a ticket on a customer reply', function (string $state) {
    $ticket = Ticket::factory()->for($this->customer, 'requester')->{$state}()->create();
    $firstResponse = $ticket->first_responded_at;

    app(ReplyToTicket::class)->handle($ticket, $this->customer, 'Still broken.');

    expect($ticket->refresh()->status)->toBe(TicketStatus::Open)
        ->and($ticket->resolved_at)->toBeNull()
        ->and($ticket->first_responded_at?->equalTo($firstResponse))->toBeTrue();
})->with(['pending', 'resolved']);

it('does not count a customer reply as a first response', function () {
    $ticket = Ticket::factory()->for($this->customer, 'requester')->create();

    app(ReplyToTicket::class)->handle($ticket, $this->customer, 'Adding detail.');

    expect($ticket->refresh()->status)->toBe(TicketStatus::Open)
        ->and($ticket->first_responded_at)->toBeNull();
});

it('refuses replies on a closed ticket', function (string $author) {
    $ticket = Ticket::factory()->for($this->customer, 'requester')->closed()->create();

    expect(fn () => app(ReplyToTicket::class)->handle($ticket, $this->{$author}, 'Hello?'))
        ->toThrow(AuthorizationException::class);
    expect(Comment::query()->count())->toBe(0);
})->with(['customer', 'agent']);

it('refuses a reply from another customer', function () {
    $ticket = Ticket::factory()->for($this->customer, 'requester')->create();

    expect(fn () => app(ReplyToTicket::class)->handle($ticket, User::factory()->create(), 'Intruding.'))
        ->toThrow(AuthorizationException::class);
});

it('sends a reply from the ticket page and clears the box', function () {
    $ticket = Ticket::factory()->for($this->customer, 'requester')->pending()->create();

    Livewire::actingAs($this->customer)->test(Show::class, ['ticket' => $ticket])
        ->set('body', 'That worked, partly.')
        ->call('reply')
        ->assertHasNoErrors()
        ->assertSet('body', '')
        ->assertSee('That worked, partly.')
        ->assertSee('Waiting for support');
});

it('asks for a message before sending', function () {
    $ticket = Ticket::factory()->for($this->customer, 'requester')->create();

    Livewire::actingAs($this->customer)->test(Show::class, ['ticket' => $ticket])
        ->set('body', '   ')
        ->call('reply')
        ->assertHasErrors(['body' => 'required'])
        ->assertSee('Write a reply before sending.');
});

it('refuses a reply when the ticket was closed while the page was open', function () {
    $ticket = Ticket::factory()->for($this->customer, 'requester')->create();
    $component = Livewire::actingAs($this->customer)->test(Show::class, ['ticket' => $ticket])
        ->set('body', 'Too late.');

    Ticket::query()->whereKey($ticket->id)->update(['status' => TicketStatus::Closed]);

    $component->call('reply')->assertForbidden();
    expect(Comment::query()->count())->toBe(0);
});

it('refuses to open another customer ticket in the component', function () {
    $ticket = Ticket::factory()->create();

    Livewire::actingAs($this->customer)->test(Show::class, ['ticket' => $ticket])->assertForbidden();
});
