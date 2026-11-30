<?php

use App\Models\Comment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->freezeSecond();
    $this->customer = User::factory()->create();
});

function ticketOf(User $customer, array $attributes = [], ?string $state = null): Ticket
{
    $factory = Ticket::factory()->for($customer, 'requester');

    return ($state === null ? $factory : $factory->{$state}())->create($attributes);
}

it('shows the requester the conversation in order', function () {
    $ticket = ticketOf($this->customer, ['description' => 'It broke on Monday.']);
    $agent = User::factory()->agent()->create(['name' => 'Alex Cruz']);
    Comment::factory()->for($ticket)->for($agent, 'author')->create(['body' => 'Second message', 'created_at' => now()]);
    Comment::factory()->for($ticket)->for($this->customer, 'author')->create(['body' => 'First message', 'created_at' => now()->subHour()]);

    $this->actingAs($this->customer)->get(route('tickets.show', $ticket))
        ->assertOk()
        ->assertSeeInOrder(['It broke on Monday.', 'First message', 'Alex Cruz', 'Second message']);
});

it('refuses another customer', function () {
    $ticket = ticketOf(User::factory()->create(), ['subject' => 'Private matter']);

    $this->actingAs($this->customer)->get(route('tickets.show', $ticket))
        ->assertForbidden()
        ->assertDontSee('Private matter');
});

it('shows staff the stored status words', function (string $role) {
    $ticket = ticketOf($this->customer, state: 'pending');

    $this->actingAs(User::factory()->{$role}()->create())->get(route('tickets.show', $ticket))
        ->assertOk()
        ->assertSee('Pending')
        ->assertDontSee('Waiting for you');
})->with(['agent', 'admin']);

it('says when to expect the first reply', function () {
    $ticket = ticketOf($this->customer, ['priority' => 'urgent', 'created_at' => now()->subMinutes(30)]);

    $this->actingAs($this->customer)->get(route('tickets.show', $ticket))
        ->assertSee('First reply expected by')
        ->assertSee($ticket->created_at->addHour()->toIso8601String(), false)
        ->assertDontSee('running late');
});

it('admits when the first reply is late', function () {
    $ticket = ticketOf($this->customer, ['priority' => 'urgent', 'created_at' => now()->subHours(2)]);

    $this->actingAs($this->customer)->get(route('tickets.show', $ticket))
        ->assertSee('First reply was due')
        ->assertSee('running late');
});

it('drops the reply target once staff have replied', function () {
    $ticket = ticketOf($this->customer, ['created_at' => now()->subWeek()], 'pending');

    $this->actingAs($this->customer)->get(route('tickets.show', $ticket))
        ->assertDontSee('First reply expected by')
        ->assertDontSee('First reply was due');
});

it('names the handler, or the support team when nobody is assigned', function () {
    $unassigned = ticketOf($this->customer);
    $assigned = ticketOf($this->customer, ['assignee_id' => User::factory()->agent()->create(['name' => 'Sam Lee'])->id]);

    $this->actingAs($this->customer)->get(route('tickets.show', $unassigned))->assertSee('Support team');
    $this->actingAs($this->customer)->get(route('tickets.show', $assigned))->assertSee('Sam Lee');
});

it('offers no reply box on a closed ticket', function () {
    $ticket = ticketOf($this->customer, state: 'closed');

    $this->actingAs($this->customer)->get(route('tickets.show', $ticket))
        ->assertSee('This ticket is closed')
        ->assertSee(route('tickets.create'))
        ->assertDontSee('wire:submit="reply"', false);
});

it('says that replying reopens a resolved ticket', function () {
    $ticket = ticketOf($this->customer, state: 'resolved');

    $this->actingAs($this->customer)->get(route('tickets.show', $ticket))
        ->assertSee('Replying reopens this ticket.')
        ->assertSee('wire:submit="reply"', false);
});

it('confirms a ticket that was just sent', function () {
    $ticket = ticketOf($this->customer);

    $this->actingAs($this->customer)->withSession(['ticket-created' => true])
        ->get(route('tickets.show', $ticket))
        ->assertSee('Ticket sent.');
});

it('answers 404 for a ticket that does not exist', function () {
    $this->actingAs($this->customer)->get('/tickets/999999')->assertNotFound();
});
