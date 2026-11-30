<?php

use App\Livewire\Tickets\Index;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('shows a customer only their own tickets', function () {
    $customer = User::factory()->create();
    Ticket::factory()->for($customer, 'requester')->create(['subject' => 'My broken laptop']);
    Ticket::factory()->create(['subject' => 'Someone else entirely']);

    $this->actingAs($customer)->get(route('tickets.index'))
        ->assertOk()
        ->assertSee('My broken laptop')
        ->assertDontSee('Someone else entirely');
});

it('lists tickets waiting for the customer first, then support, then finished, newest first', function () {
    $customer = User::factory()->create();
    $tickets = fn () => Ticket::factory()->for($customer, 'requester');
    $at = fn (string $subject, int $daysAgo): array => ['subject' => $subject, 'created_at' => now()->subDays($daysAgo)];

    $tickets()->closed()->create($at('Closed one', 1));
    $tickets()->create($at('Open old', 5));
    $tickets()->create($at('Open new', 2));
    $tickets()->pending()->create($at('Needs my reply', 9));
    $tickets()->resolved()->create($at('Resolved older', 3));

    $this->actingAs($customer)->get(route('tickets.index'))
        ->assertSeeInOrder(['Needs my reply', 'Open new', 'Open old', 'Closed one', 'Resolved older']);
});

it('uses plain status wording for customers', function () {
    $customer = User::factory()->create();
    Ticket::factory()->for($customer, 'requester')->pending()->create();
    Ticket::factory()->for($customer, 'requester')->create();

    $this->actingAs($customer)->get(route('tickets.index'))
        ->assertSee('Waiting for you')
        ->assertSee('Waiting for support');
});

it('explains the three stops when there are no tickets', function () {
    $this->actingAs(User::factory()->create())->get(route('tickets.index'))
        ->assertSee('No tickets yet')
        ->assertSeeInOrder(['Sent', 'Answered', 'Resolved'])
        ->assertSee(route('tickets.create'));
});

it('paginates long lists', function () {
    $customer = User::factory()->create();
    Ticket::factory()->for($customer, 'requester')->count(Index::PER_PAGE + 1)->create();

    Livewire::actingAs($customer)->test(Index::class)
        ->assertViewHas('tickets', fn ($tickets) => $tickets->count() === Index::PER_PAGE && $tickets->hasMorePages())
        ->call('nextPage')
        ->assertViewHas('tickets', fn ($tickets) => $tickets->count() === 1);
});

it('keeps staff off the customer list', function (string $role) {
    $user = User::factory()->{$role}()->create();

    $this->actingAs($user)->get(route('tickets.index'))->assertForbidden();
    Livewire::actingAs($user)->test(Index::class)->assertForbidden();
})->with(['agent', 'admin']);

it('sends guests to the login page', function () {
    $this->get(route('tickets.index'))->assertRedirect(route('login'));
});
