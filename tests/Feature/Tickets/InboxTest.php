<?php

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Livewire\Tickets\Inbox;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->freezeSecond();
    $this->agent = User::factory()->agent()->create(['name' => 'Alex Cruz']);
});

/**
 * @param  array<string, mixed>  $query
 */
function inbox(User $user, array $query = []): Testable
{
    return Livewire::withQueryParams($query)->actingAs($user)->test(Inbox::class);
}

/**
 * The listed subjects, in order.
 */
function lists(Testable $component, string ...$subjects): void
{
    expect(collect($component->viewData('tickets')->items())->pluck('subject')->all())->toBe($subjects);
}

function ticket(string $subject, array $attributes = []): Ticket
{
    return Ticket::factory()->create(['subject' => $subject, ...$attributes]);
}

it('opens for agents and admins', function (string $role) {
    $this->actingAs(User::factory()->{$role}()->create())->get(route('inbox'))
        ->assertOk()
        ->assertSeeLivewire(Inbox::class);
})->with(['agent', 'admin']);

it('refuses customers', function () {
    $customer = User::factory()->create();

    $this->actingAs($customer)->get(route('inbox'))->assertForbidden();
    inbox($customer)->assertForbidden();
});

it('sends guests to the login page', function () {
    $this->get(route('inbox'))->assertRedirect(route('login'));
});

it('stops working for an agent deactivated while it is open', function (Closure $action) {
    $ticket = ticket('Still open');
    $component = inbox($this->agent);

    $this->agent->forceFill(['is_active' => false])->save();

    $action($component, $ticket)->assertForbidden();
    expect($ticket->refresh()->status)->toBe(TicketStatus::Open);
})->with([
    'changing a status' => [fn (Testable $c, Ticket $t) => $c->set("statuses.{$t->id}", 'closed')],
    'switching view' => [fn (Testable $c) => $c->call('showTab', 'all')],
    'clearing filters' => [fn (Testable $c) => $c->call('clearFilters')],
    'polling' => [fn (Testable $c) => $c->call('checkForNewTickets')],
]);

it('starts with every unresolved ticket', function () {
    ticket('Open one');
    Ticket::factory()->pending()->create(['subject' => 'Pending one']);
    Ticket::factory()->resolved()->create(['subject' => 'Resolved one']);
    Ticket::factory()->closed()->create(['subject' => 'Closed one']);

    lists(inbox($this->agent), 'Open one', 'Pending one');
});

it('switches between the views', function () {
    ticket('Mine', ['assignee_id' => $this->agent->id, 'created_at' => now()->subHours(4)]);
    Ticket::factory()->resolved()->assignedTo($this->agent)->create(['subject' => 'Mine, done', 'created_at' => now()->subHours(3)]);
    ticket('Theirs', ['assignee_id' => User::factory()->agent()->create()->id, 'created_at' => now()->subHours(2)]);
    ticket('Nobody', ['created_at' => now()->subHour()]);

    $component = inbox($this->agent);

    lists($component->call('showTab', 'mine'), 'Mine');
    lists($component->call('showTab', 'unassigned'), 'Nobody');
    lists($component->call('showTab', 'all'), 'Mine', 'Theirs', 'Nobody', 'Mine, done');
    lists($component->call('showTab', 'unresolved'), 'Mine', 'Theirs', 'Nobody');
});

it('filters by status, priority, department and handler', function () {
    $category = Category::factory()->create();
    $other = User::factory()->agent()->create();
    ticket('Plain');
    ticket('Urgent', ['priority' => TicketPriority::Urgent]);
    ticket('Elsewhere', ['category_id' => $category->id]);
    ticket('Handled', ['assignee_id' => $other->id]);
    Ticket::factory()->pending()->create(['subject' => 'Waiting']);

    lists(inbox($this->agent)->set('priority', 'urgent'), 'Urgent');
    lists(inbox($this->agent)->set('department', (string) $category->department_id), 'Elsewhere');
    lists(inbox($this->agent)->set('assignee', (string) $other->id), 'Handled');
    lists(inbox($this->agent)->set('status', 'pending'), 'Waiting');
});

it('shows finished tickets when a finished status is chosen from the unresolved view', function () {
    ticket('Open one');
    Ticket::factory()->closed()->create(['subject' => 'Closed one']);

    $component = inbox($this->agent)->set('status', 'closed')->assertSet('tab', 'all');

    lists($component, 'Closed one');
});

it('keeps the view of my tickets when filtering it to a finished status', function () {
    Ticket::factory()->resolved()->assignedTo($this->agent)->create(['subject' => 'Mine, done']);
    Ticket::factory()->resolved()->create(['subject' => 'Not mine']);

    $component = inbox($this->agent)->call('showTab', 'mine')->set('status', 'resolved')->assertSet('tab', 'mine');

    lists($component, 'Mine, done');
});

it('does not combine a handler with the mine and unassigned views', function () {
    $other = User::factory()->agent()->create();

    inbox($this->agent)->set('assignee', (string) $other->id)
        ->call('showTab', 'mine')->assertSet('assignee', '')
        ->set('assignee', (string) $other->id)->assertSet('tab', 'unresolved');
});

it('searches the subject, the requester and the ticket number', function () {
    $maria = User::factory()->create(['name' => 'Maria Santos']);
    $printer = ticket('Printer jammed');
    ticket('Door stuck', ['requester_id' => $maria->id]);

    lists(inbox($this->agent)->set('search', 'printer'), 'Printer jammed');
    lists(inbox($this->agent)->set('search', 'santos'), 'Door stuck');
    lists(inbox($this->agent)->set('search', "#{$printer->id}"), 'Printer jammed');
    lists(inbox($this->agent)->set('search', "  {$printer->id}  "), 'Printer jammed');
});

it('treats wildcard characters in a search as plain text', function () {
    ticket('Discount of 100% missing');
    ticket('Printer jammed');

    lists(inbox($this->agent)->set('search', '%'), 'Discount of 100% missing');
    lists(inbox($this->agent)->set('search', '_'));
});

it('puts the tickets that need a reply first', function () {
    Ticket::factory()->closed()->create(['subject' => 'Closed', 'priority' => TicketPriority::Urgent]);
    Ticket::factory()->pending()->create(['subject' => 'Pending urgent', 'priority' => TicketPriority::Urgent]);
    ticket('Open low', ['priority' => TicketPriority::Low, 'created_at' => now()->subDays(9)]);
    ticket('Open high newer', ['priority' => TicketPriority::High, 'created_at' => now()->subDay()]);
    ticket('Open high older', ['priority' => TicketPriority::High, 'created_at' => now()->subDays(2)]);

    lists(
        inbox($this->agent)->call('showTab', 'all'),
        'Open high older', 'Open high newer', 'Open low', 'Pending urgent', 'Closed',
    );
});

it('sorts the other ways on request', function (string $sort, array $expected) {
    ticket('A', ['priority' => TicketPriority::Low, 'created_at' => now()->subDays(3), 'updated_at' => now()->subDay()]);
    ticket('B', ['priority' => TicketPriority::Urgent, 'created_at' => now()->subDays(2), 'updated_at' => now()->subDays(2)]);
    ticket('C', ['priority' => TicketPriority::Medium, 'created_at' => now()->subDay(), 'updated_at' => now()->subHour()]);

    lists(inbox($this->agent)->set('sort', $sort), ...$expected);
})->with([
    ['newest', ['C', 'B', 'A']],
    ['oldest', ['A', 'B', 'C']],
    ['priority', ['B', 'C', 'A']],
    ['updated', ['C', 'A', 'B']],
]);

it('reads the filters from the address', function () {
    ticket('Low one', ['priority' => TicketPriority::Low]);
    Ticket::factory()->resolved()->create(['subject' => 'Done low', 'priority' => TicketPriority::Low]);
    ticket('Medium one');

    $component = inbox($this->agent, ['view' => 'all', 'priority' => 'low', 'sort' => 'oldest']);

    $component->assertSet('tab', 'all')->assertSet('priority', 'low')->assertSet('sort', 'oldest');
    lists($component, 'Low one', 'Done low');
});

it('ignores filter values it does not know', function () {
    ticket('Open one');

    $component = inbox($this->agent, [
        'view' => 'everything', 'status' => 'lost', 'priority' => 'extreme',
        'department' => 'x', 'assignee' => '-1', 'sort' => 'random',
    ])->assertOk();

    lists($component, 'Open one');
});

it('shows twenty tickets a page and returns to the first when filtering', function () {
    Ticket::factory()->count(Inbox::PER_PAGE + 1)->create();

    inbox($this->agent)
        ->assertViewHas('tickets', fn ($tickets) => $tickets->count() === Inbox::PER_PAGE)
        ->call('nextPage')
        ->assertViewHas('tickets', fn ($tickets) => $tickets->count() === 1)
        ->set('priority', 'medium')
        ->assertViewHas('tickets', fn ($tickets) => $tickets->currentPage() === 1);
});

it('falls back to the last page when the one asked for has gone', function () {
    ticket('Only one');

    lists(inbox($this->agent, ['page' => '4']), 'Only one');
});

it('changes a status from the list and keeps the row until the filters change', function () {
    $ticket = ticket('Printer jammed');

    $component = inbox($this->agent)
        ->assertSet("statuses.{$ticket->id}", 'open')
        ->set("statuses.{$ticket->id}", 'resolved')
        ->assertHasNoErrors()
        ->assertDispatched('toast-show');

    expect($ticket->refresh()->status)->toBe(TicketStatus::Resolved)
        ->and($ticket->resolved_at)->not->toBeNull();
    lists($component, 'Printer jammed');

    lists($component->set('priority', 'medium'));
});

it('refuses a status that does not exist', function () {
    $ticket = ticket('Printer jammed');

    inbox($this->agent)->set("statuses.{$ticket->id}", 'lost')->assertHasErrors("statuses.{$ticket->id}");

    expect($ticket->refresh()->status)->toBe(TicketStatus::Open);
});

it('says when the first reply is due, overdue, or when the ticket last moved', function () {
    ticket('Late', ['priority' => TicketPriority::Urgent, 'created_at' => now()->subHours(4)]);
    ticket('Due', ['priority' => TicketPriority::Medium, 'created_at' => now()->subHours(6)]);
    Ticket::factory()->pending()->create(['subject' => 'Answered', 'updated_at' => now()->subDays(2)]);

    inbox($this->agent)
        ->assertSee('Overdue by 3h')
        ->assertSee('Reply due in 2h')
        ->assertSee('Updated 2d ago');
});

it('says nothing is waiting when every ticket is finished', function () {
    Ticket::factory()->closed()->create();

    inbox($this->agent)->assertSee('Nothing waiting')->assertDontSee('No tickets match');
});

it('offers to clear filters that match nothing', function () {
    ticket('Open one');

    $component = inbox($this->agent)->set('search', 'zebra')->set('priority', 'low')
        ->assertSee('No tickets match')
        ->call('clearFilters')
        ->assertSet('search', '')
        ->assertSet('priority', '');

    lists($component, 'Open one');
});

it('announces tickets that arrive while it is open', function () {
    ticket('Already here');
    $component = inbox($this->agent)->call('checkForNewTickets')->assertNotDispatched('toast-show');

    ticket('Just arrived');

    $component->call('checkForNewTickets')
        ->assertDispatched('toast-show', fn (string $event, array $params) => $params['slots']['text'] === '1 new ticket.')
        ->assertSee('Just arrived');
});

it('refreshes itself and explains its keyboard shortcuts', function () {
    inbox($this->agent)
        ->assertSeeHtml('wire:poll.30s="checkForNewTickets"')
        ->assertSee('Keyboard shortcuts')
        ->assertSee('Use single-key shortcuts');
});

it('shows staff the links their role can use', function () {
    $this->actingAs($this->agent)->get(route('inbox'))
        ->assertSee(route('inbox'))
        ->assertDontSee('href="'.route('dashboard').'"', false);

    $this->actingAs(User::factory()->admin()->create())->get(route('inbox'))
        ->assertSee('href="'.route('inbox').'"', false)
        ->assertSee('href="'.route('dashboard').'"', false);
});

it('leads staff back to the inbox from a ticket', function () {
    $this->actingAs($this->agent)->get(route('tickets.show', ticket('Open one')))
        ->assertSee('href="'.route('inbox').'"', false);
});
