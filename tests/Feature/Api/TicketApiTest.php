<?php

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\StaffReplied;
use App\Notifications\TicketCreated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->freezeSecond();
    $this->customer = User::factory()->create(['name' => 'Maria Santos']);
    $this->agent = User::factory()->agent()->create(['name' => 'Alex Cruz']);
    $this->ticket = Ticket::factory()->for($this->customer, 'requester')->create(['subject' => 'Broken laptop']);
});

dataset('endpoints', [
    'list' => ['getJson', '/api/v1/tickets'],
    'create' => ['postJson', '/api/v1/tickets'],
    'show' => ['getJson', '/api/v1/tickets/{ticket}'],
    'update' => ['patchJson', '/api/v1/tickets/{ticket}'],
    'comment' => ['postJson', '/api/v1/tickets/{ticket}/comments'],
]);

function endpoint(string $path): string
{
    return str_replace('{ticket}', (string) test()->ticket->id, $path);
}

it('asks for a token on every endpoint', function (string $method, string $path) {
    $this->{$method}(endpoint($path))->assertUnauthorized();
})->with('endpoints');

it('shuts out an inactive account on every endpoint', function (string $method, string $path) {
    Sanctum::actingAs(User::factory()->agent()->inactive()->create());

    $this->{$method}(endpoint($path))->assertForbidden();
})->with('endpoints');

it('shuts out an unverified account on every endpoint', function (string $method, string $path) {
    Sanctum::actingAs(User::factory()->unverified()->create());

    $this->{$method}(endpoint($path))->assertForbidden();
})->with('endpoints');

it('answers with JSON even when the client does not ask for it', function () {
    $this->get('/api/v1/tickets')->assertUnauthorized()->assertHeader('content-type', 'application/json');
});

// Listing

it('lists a customer their own tickets only', function () {
    Ticket::factory()->create(['subject' => 'Someone else']);
    Sanctum::actingAs($this->customer);

    $this->getJson('/api/v1/tickets')->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.subject', 'Broken laptop');
});

it('lists staff every ticket, newest first', function (string $role) {
    Ticket::factory()->create(['subject' => 'Newer', 'created_at' => now()->addMinute()]);
    Sanctum::actingAs(User::factory()->{$role}()->create());

    $this->getJson('/api/v1/tickets')->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.subject', 'Newer');
})->with(['agent', 'admin']);

it('describes a ticket without exposing email addresses', function () {
    $this->ticket->forceFill(['assignee_id' => $this->agent->id])->save();
    Sanctum::actingAs($this->customer);

    $response = $this->getJson('/api/v1/tickets')->assertOk();

    expect($response->json('data.0'))->toBe([
        'id' => $this->ticket->id,
        'subject' => 'Broken laptop',
        'description' => $this->ticket->description,
        'status' => 'open',
        'priority' => 'medium',
        'department' => $this->ticket->category->department->name,
        'category' => ['id' => $this->ticket->category_id, 'name' => $this->ticket->category->name],
        'requester' => ['id' => $this->customer->id, 'name' => 'Maria Santos'],
        'assignee' => ['id' => $this->agent->id, 'name' => 'Alex Cruz'],
        'first_responded_at' => null,
        'resolved_at' => null,
        'created_at' => now()->toJSON(),
        'updated_at' => now()->toJSON(),
    ]);
    expect($response->getContent())->not->toContain($this->customer->email);
});

it('pages the list', function () {
    Ticket::factory()->for($this->customer, 'requester')->count(20)->create();
    Sanctum::actingAs($this->customer);

    $this->getJson('/api/v1/tickets')->assertJsonCount(20, 'data')->assertJsonPath('meta.total', 21);
    $this->getJson('/api/v1/tickets?page=2')->assertJsonCount(1, 'data');

    $next = $this->getJson('/api/v1/tickets?per_page=5')->assertJsonCount(5, 'data')->json('links.next');

    expect($next)->toContain('per_page=5')->toContain('page=2');
});

it('filters the list by status and priority', function () {
    Ticket::factory()->pending()->create(['subject' => 'Waiting', 'priority' => TicketPriority::High]);
    Sanctum::actingAs($this->agent);

    $this->getJson('/api/v1/tickets?status=pending')->assertJsonCount(1, 'data')->assertJsonPath('data.0.subject', 'Waiting');
    $this->getJson('/api/v1/tickets?priority=medium')->assertJsonCount(1, 'data')->assertJsonPath('data.0.subject', 'Broken laptop');
});

it('rejects list parameters it does not understand', function (string $query, string $field) {
    Sanctum::actingAs($this->agent);

    $this->getJson("/api/v1/tickets?{$query}")->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    ['status=lost', 'status'],
    ['priority=extreme', 'priority'],
    ['per_page=101', 'per_page'],
    ['per_page=0', 'per_page'],
]);

// One ticket

it('shows a ticket with its conversation to its owner and to staff', function (string $who) {
    Comment::factory()->for($this->ticket)->create(['body' => 'Second', 'user_id' => $this->customer->id, 'created_at' => now()->addHour()]);
    Comment::factory()->for($this->ticket)->create(['body' => 'First', 'user_id' => $this->agent->id]);
    Sanctum::actingAs($who === 'owner' ? $this->customer : $this->agent);

    $this->getJson(endpoint('/api/v1/tickets/{ticket}'))->assertOk()
        ->assertJsonPath('data.subject', 'Broken laptop')
        ->assertJsonPath('data.comments.0.body', 'First')
        ->assertJsonPath('data.comments.0.author', ['id' => $this->agent->id, 'name' => 'Alex Cruz'])
        ->assertJsonPath('data.comments.0.from_support', true)
        ->assertJsonPath('data.comments.1.from_support', false);
})->with(['owner', 'staff']);

it('keeps a ticket from another customer', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson(endpoint('/api/v1/tickets/{ticket}'))->assertForbidden();
});

it('answers 404 for a ticket that does not exist', function () {
    Sanctum::actingAs($this->agent);

    $this->getJson('/api/v1/tickets/999999')->assertNotFound();
    $this->getJson('/api/v1/tickets/abc')->assertNotFound();
});

// Creating

it('lets a customer open a ticket', function () {
    Notification::fake();
    $category = Category::factory()->create();
    Sanctum::actingAs($this->customer);

    $response = $this->postJson('/api/v1/tickets', [
        'subject' => 'Printer prints blank pages',
        'category_id' => $category->id,
        'description' => 'Every page comes out white.',
        // Not the customer's to choose.
        'status' => 'closed',
        'priority' => 'urgent',
        'requester_id' => $this->agent->id,
        'assignee_id' => null,
    ])->assertCreated()
        ->assertJsonPath('data.status', 'open')
        ->assertJsonPath('data.priority', 'medium')
        ->assertJsonPath('data.requester.id', $this->customer->id)
        ->assertJsonPath('data.assignee.id', $this->agent->id);

    expect(Ticket::query()->find($response->json('data.id'))?->category_id)->toBe($category->id);
    Notification::assertSentTo($this->customer, TicketCreated::class);
});

it('keeps staff from opening tickets', function (string $role) {
    Sanctum::actingAs(User::factory()->{$role}()->create());

    $this->postJson('/api/v1/tickets', [])->assertForbidden();
})->with(['agent', 'admin']);

it('validates a new ticket', function () {
    Sanctum::actingAs($this->customer);

    $this->postJson('/api/v1/tickets', ['subject' => str_repeat('a', 256), 'category_id' => 999999, 'description' => '   '])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['subject', 'category_id', 'description']);

    expect(Ticket::query()->count())->toBe(1);
});

// Changing

it('lets staff change status, priority and assignee', function (string $role) {
    Sanctum::actingAs(User::factory()->{$role}()->create());

    $this->patchJson(endpoint('/api/v1/tickets/{ticket}'), [
        'status' => 'resolved', 'priority' => 'urgent', 'assignee_id' => $this->agent->id,
    ])->assertOk()
        ->assertJsonPath('data.status', 'resolved')
        ->assertJsonPath('data.priority', 'urgent')
        ->assertJsonPath('data.assignee.name', 'Alex Cruz')
        ->assertJsonPath('data.resolved_at', now()->toJSON());
})->with(['agent', 'admin']);

it('changes only what was sent', function () {
    $this->ticket->forceFill(['assignee_id' => $this->agent->id])->save();
    Sanctum::actingAs($this->agent);

    $this->patchJson(endpoint('/api/v1/tickets/{ticket}'), ['priority' => 'low'])->assertOk();

    expect($this->ticket->refresh())->assignee_id->toBe($this->agent->id)->status->toBe(TicketStatus::Open);

    $this->patchJson(endpoint('/api/v1/tickets/{ticket}'), ['assignee_id' => null])->assertOk()->assertJsonPath('data.assignee', null);
});

it('does not let a customer change a ticket, even their own', function (string $who) {
    Sanctum::actingAs($who === 'owner' ? $this->customer : User::factory()->create());

    $this->patchJson(endpoint('/api/v1/tickets/{ticket}'), ['status' => 'closed'])->assertForbidden();

    expect($this->ticket->refresh()->status)->toBe(TicketStatus::Open);
})->with(['owner', 'other']);

it('validates a change', function (array $payload, string $field) {
    Sanctum::actingAs($this->agent);

    $this->patchJson(endpoint('/api/v1/tickets/{ticket}'), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'unknown status' => [['status' => 'lost'], 'status'],
    'empty status' => [['status' => null], 'status'],
    'unknown priority' => [['priority' => 'extreme'], 'priority'],
    'not a number' => [['assignee_id' => 'me'], 'assignee_id'],
    'nothing to change' => [[], 'status'],
]);

it('refuses to assign a ticket to someone who is not an active agent', function () {
    Sanctum::actingAs($this->agent);

    $this->patchJson(endpoint('/api/v1/tickets/{ticket}'), ['assignee_id' => $this->customer->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('assignee_id');
});

// Replying

it('adds a reply and moves the status as the web app does', function () {
    Notification::fake();
    Sanctum::actingAs($this->agent);

    $this->postJson(endpoint('/api/v1/tickets/{ticket}/comments'), ['body' => 'Looking into it.'])
        ->assertCreated()
        ->assertJsonPath('data.body', 'Looking into it.')
        ->assertJsonPath('data.author.name', 'Alex Cruz')
        ->assertJsonPath('data.from_support', true);

    expect($this->ticket->refresh()->status)->toBe(TicketStatus::Pending);
    Notification::assertSentTo($this->customer, StaffReplied::class);

    Sanctum::actingAs($this->customer);
    $this->postJson(endpoint('/api/v1/tickets/{ticket}/comments'), ['body' => 'Thanks.'])->assertCreated();

    expect($this->ticket->refresh()->status)->toBe(TicketStatus::Open);
});

it('refuses a reply from another customer', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson(endpoint('/api/v1/tickets/{ticket}/comments'), ['body' => 'Intruding.'])->assertForbidden();

    expect(Comment::query()->count())->toBe(0);
});

it('refuses replies on a closed ticket', function (string $who) {
    $this->ticket->forceFill(['status' => TicketStatus::Closed])->save();
    Sanctum::actingAs($who === 'owner' ? $this->customer : $this->agent);

    $this->postJson(endpoint('/api/v1/tickets/{ticket}/comments'), ['body' => 'Hello?'])->assertForbidden();
})->with(['owner', 'staff']);

it('validates a reply', function (string $body) {
    Sanctum::actingAs($this->customer);

    $this->postJson(endpoint('/api/v1/tickets/{ticket}/comments'), ['body' => $body])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('body');
})->with(['empty' => ['  '], 'too long' => [str_repeat('a', 5001)]]);

// Limits

it('allows sixty requests a minute for each user', function () {
    Sanctum::actingAs($this->customer);

    foreach (range(1, 60) as $request) {
        $this->getJson('/api/v1/tickets')->assertOk();
    }

    $this->getJson('/api/v1/tickets')->assertTooManyRequests();

    Sanctum::actingAs($this->agent);
    $this->getJson('/api/v1/tickets')->assertOk();
});
