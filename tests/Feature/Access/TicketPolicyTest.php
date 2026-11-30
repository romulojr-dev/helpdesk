<?php

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);

/**
 * @return array{owner: User, stranger: User, agent: User, admin: User}
 */
function cast_of_users(): array
{
    return [
        'owner' => User::factory()->create(),
        'stranger' => User::factory()->create(),
        'agent' => User::factory()->agent()->create(),
        'admin' => User::factory()->admin()->create(),
    ];
}

it('applies the roles table to each ticket ability', function (string $ability, array $allowed) {
    $users = cast_of_users();
    $ticket = Ticket::factory()->for($users['owner'], 'requester')->create();

    foreach ($users as $name => $user) {
        expect(Gate::forUser($user)->allows($ability, $ticket))
            ->toBe(in_array($name, $allowed, true), "{$name} / {$ability}");
    }
})->with([
    'view' => ['view', ['owner', 'agent', 'admin']],
    'reply' => ['reply', ['owner', 'agent', 'admin']],
    'update' => ['update', ['agent', 'admin']],
]);

it('lets only customers create tickets', function () {
    $users = cast_of_users();

    foreach ($users as $name => $user) {
        expect(Gate::forUser($user)->allows('create', Ticket::class))
            ->toBe(in_array($name, ['owner', 'stranger'], true), $name);
    }
});

it('accepts no replies on a closed ticket', function () {
    $users = cast_of_users();
    $ticket = Ticket::factory()->for($users['owner'], 'requester')->closed()->create();

    foreach ($users as $user) {
        expect(Gate::forUser($user)->allows('reply', $ticket))->toBeFalse();
    }
});

it('denies everything to inactive users', function () {
    $agent = User::factory()->agent()->inactive()->create();
    $ticket = Ticket::factory()->create();

    foreach (['view', 'reply', 'update'] as $ability) {
        expect(Gate::forUser($agent)->allows($ability, $ticket))->toBeFalse();
    }

    expect(Gate::forUser($agent)->allows('viewAny', Ticket::class))->toBeFalse();
});
