<?php

use App\Livewire\Admin\Dashboard;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-11-30 12:00:00');
    $this->admin = User::factory()->admin()->create();
});

it('shows the dashboard to an admin', function () {
    $this->actingAs($this->admin)->get(route('dashboard'))
        ->assertOk()
        ->assertSeeLivewire(Dashboard::class)
        ->assertSeeInOrder([
            'Tickets created', 'Tickets resolved', 'Average first reply',
            'Average resolution', 'Met both targets',
        ]);
});

it('keeps everyone else out of the figures', function (string $role) {
    $user = $role === 'customer' ? User::factory()->create() : User::factory()->agent()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect();
    Livewire::actingAs($user)->test(Dashboard::class)->assertForbidden();
})->with(['customer', 'agent']);

it('stops working for an admin deactivated while it is open', function () {
    $component = Livewire::actingAs($this->admin)->test(Dashboard::class);

    $this->admin->forceFill(['is_active' => false])->save();

    $component->call('preset', '7')->assertForbidden();
});

it('starts with the last thirty days', function () {
    Livewire::actingAs($this->admin)->test(Dashboard::class)
        ->assertSet('from', '2026-11-01')
        ->assertSet('to', '2026-11-30')
        ->assertSee('UTC');
});

it('offers ready-made ranges', function (string $preset, string $from) {
    Livewire::actingAs($this->admin)->test(Dashboard::class)
        ->set('from', '2020-01-01')
        ->call('preset', $preset)
        ->assertSet('from', $from)
        ->assertSet('to', '2026-11-30');
})->with([
    ['7', '2026-11-24'],
    ['30', '2026-11-01'],
    ['month', '2026-11-01'],
]);

it('reads the range from the address', function () {
    Livewire::withQueryParams(['from' => '2026-10-01', 'to' => '2026-10-15'])
        ->actingAs($this->admin)->test(Dashboard::class)
        ->assertSet('from', '2026-10-01')
        ->assertSet('to', '2026-10-15');
});

it('shows the figures for the range with the tickets behind them', function () {
    $at = now()->subDays(2);
    Ticket::factory()->create([
        'status' => 'resolved', 'created_at' => $at,
        'first_responded_at' => $at->addMinutes(135), 'resolved_at' => $at->addHours(28),
    ]);
    Ticket::factory()->create([
        'status' => 'resolved', 'created_at' => $at,
        'first_responded_at' => $at->addMinutes(135), 'resolved_at' => $at->addHours(28),
    ]);
    Ticket::factory()->create([
        'status' => 'resolved', 'created_at' => $at,
        'first_responded_at' => null, 'resolved_at' => $at->addHours(28),
    ]);
    Ticket::factory()->create(['created_at' => $at]);

    Livewire::actingAs($this->admin)->test(Dashboard::class)
        ->assertViewHas('metrics', fn ($metrics) => $metrics->created === 4 && $metrics->resolved === 3)
        ->assertSee('2h 15m')
        ->assertSee('1d 4h')
        ->assertSee('66.6%')
        ->assertSee('2 of 3 resolved tickets')
        ->assertSee('Over 2 answered tickets');
});

it('says so when nothing was resolved in the range', function () {
    Livewire::actingAs($this->admin)->test(Dashboard::class)
        ->assertViewHas('metrics', fn ($metrics) => $metrics->compliance() === null)
        ->assertSee('No tickets resolved')
        ->assertDontSee('0 of 0 resolved tickets');
});

it('explains a range it cannot use and shows no figures', function (string $from, string $to, string $field) {
    Livewire::actingAs($this->admin)->test(Dashboard::class)
        ->set('from', $from)
        ->set('to', $to)
        ->assertHasErrors($field)
        ->assertViewHas('metrics', null)
        ->assertDontSee('Tickets created');
})->with([
    'ends before it starts' => ['2026-11-20', '2026-11-10', 'to'],
    'no start' => ['', '2026-11-10', 'from'],
    'not a date' => ['yesterday', '2026-11-10', 'from'],
    'absurd year' => ['2026-11-01', '9999-12-31', 'to'],
]);

it('recovers once the range makes sense again', function () {
    Livewire::actingAs($this->admin)->test(Dashboard::class)
        ->set('to', '2026-10-01')
        ->assertHasErrors('to')
        ->set('to', '2026-11-30')
        ->assertHasNoErrors()
        ->assertSee('Tickets created');
});

it('labels demo data as demo data', function () {
    Livewire::actingAs($this->admin)->test(Dashboard::class)->assertDontSee('Demo data');

    config(['helpdesk.demo_mode' => true]);

    Livewire::actingAs($this->admin)->test(Dashboard::class)->assertSee('Demo data');
});
