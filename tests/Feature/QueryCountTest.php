<?php

use App\Models\Comment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/**
 * Queries run while a page is requested.
 */
function queriesFor(string $url): int
{
    DB::flushQueryLog();
    DB::enableQueryLog();

    test()->get($url)->assertOk();

    DB::disableQueryLog();

    return count(DB::getQueryLog());
}

/**
 * Tickets that each have their own requester, assignee, category and reply, so
 * a relation loaded row by row shows up in the count.
 */
function conversations(int $count, User $requester): void
{
    foreach (range(1, $count) as $number) {
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->assignedTo($agent)->for($requester, 'requester')->create();
        Comment::factory()->for($ticket)->create(['user_id' => $agent->id]);
        // And one from somebody else, for the staff listings.
        Ticket::factory()->assignedTo($agent)->create();
    }
}

it('asks the database the same number of questions however long the list is', function (string $role, Closure $url, int $limit) {
    $customer = User::factory()->create();
    $viewer = match ($role) {
        'customer' => $customer,
        'agent' => User::factory()->agent()->create(),
        'admin' => User::factory()->admin()->create(),
    };
    $role === 'api' ? null : $this->actingAs($viewer);

    conversations(2, $customer);
    $few = queriesFor($url());

    conversations(8, $customer);
    $many = queriesFor($url());

    expect($many)->toBe($few)->toBeLessThanOrEqual($limit);
})->with([
    'inbox' => ['agent', fn () => route('inbox'), 10],
    'inbox, searched' => ['agent', fn () => route('inbox', ['view' => 'all', 'search' => 'a']), 10],
    'customer ticket list' => ['customer', fn () => route('tickets.index'), 7],
    'dashboard' => ['admin', fn () => route('dashboard'), 4],
]);

it('loads a conversation with a fixed number of queries', function () {
    $ticket = Ticket::factory()->assignedTo(User::factory()->agent()->create())->create();
    $this->actingAs(User::factory()->agent()->create());
    $reply = fn () => Comment::factory()->for($ticket)->create(['user_id' => User::factory()->agent()->create()->id]);

    $reply();
    $few = queriesFor(route('tickets.show', $ticket));

    foreach (range(1, 8) as $number) {
        $reply();
    }

    expect(queriesFor(route('tickets.show', $ticket)))->toBe($few)->toBeLessThanOrEqual(9);
});

it('lists tickets over the API with a fixed number of queries', function () {
    $customer = User::factory()->create();
    Sanctum::actingAs(User::factory()->agent()->create());

    conversations(2, $customer);
    $few = queriesFor('/api/v1/tickets');

    conversations(8, $customer);

    expect(queriesFor('/api/v1/tickets'))->toBe($few)->toBeLessThanOrEqual(6);
});
