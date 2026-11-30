<?php

use App\Actions\Tickets\CreateTicket;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Assignment\LeastBusyAssigner;
use App\Services\Assignment\RoundRobinAssigner;
use App\Services\Assignment\TicketAssigner;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function pickedBy(string $assigner): ?int
{
    return app($assigner)->pick(Ticket::factory()->make())?->id;
}

function assignInOrder(User ...$agents): void
{
    foreach ($agents as $agent) {
        Ticket::factory()->assignedTo($agent)->create();
    }
}

function newTicket(): Ticket
{
    return app(CreateTicket::class)->handle(User::factory()->create(), [
        'subject' => 'Printer prints blank pages',
        'category_id' => Category::factory()->create()->id,
        'description' => 'Every page comes out white.',
    ])->refresh();
}

describe('least busy', function () {
    it('picks the active agent with the fewest unresolved tickets', function () {
        [$busy, $free] = User::factory()->agent()->count(2)->create();
        Ticket::factory()->assignedTo($busy)->count(2)->create();
        Ticket::factory()->assignedTo($free)->pending()->create();

        expect(pickedBy(LeastBusyAssigner::class))->toBe($free->id);
    });

    it('does not count resolved or closed tickets as work', function () {
        [$finisher, $other] = User::factory()->agent()->count(2)->create();
        Ticket::factory()->assignedTo($finisher)->resolved()->count(2)->create();
        Ticket::factory()->assignedTo($finisher)->closed()->create();
        Ticket::factory()->assignedTo($other)->create();

        expect(pickedBy(LeastBusyAssigner::class))->toBe($finisher->id);
    });

    it('breaks a tie with the longest serving agent', function () {
        [$first] = User::factory()->agent()->count(3)->create();

        expect(pickedBy(LeastBusyAssigner::class))->toBe($first->id);
    });
});

describe('round robin', function () {
    it('starts with the first agent', function () {
        [$first] = User::factory()->agent()->count(3)->create();

        expect(pickedBy(RoundRobinAssigner::class))->toBe($first->id);
    });

    it('moves to the agent after the one who got the latest ticket', function () {
        [$first, $second, $third] = User::factory()->agent()->count(3)->create();
        assignInOrder($third, $first);

        expect(pickedBy(RoundRobinAssigner::class))->toBe($second->id);
    });

    it('wraps round to the first agent', function () {
        [$first, , $third] = User::factory()->agent()->count(3)->create();
        assignInOrder($first, $third);

        expect(pickedBy(RoundRobinAssigner::class))->toBe($first->id);
    });

    it('ignores unassigned tickets when finding its place', function () {
        [$first, $second] = User::factory()->agent()->count(2)->create();
        assignInOrder($first);
        Ticket::factory()->create();

        expect(pickedBy(RoundRobinAssigner::class))->toBe($second->id);
    });

    it('skips an inactive agent', function () {
        $first = User::factory()->agent()->create();
        User::factory()->agent()->inactive()->create();
        $third = User::factory()->agent()->create();
        assignInOrder($first);

        expect(pickedBy(RoundRobinAssigner::class))->toBe($third->id);
    });
});

it('only picks active agents', function (string $assigner) {
    User::factory()->create();
    User::factory()->admin()->create();
    User::factory()->agent()->inactive()->create();

    expect(pickedBy($assigner))->toBeNull();

    $agent = User::factory()->agent()->create();

    expect(pickedBy($assigner))->toBe($agent->id);
})->with([LeastBusyAssigner::class, RoundRobinAssigner::class]);

it('binds the assigner named in the config', function (string $name, string $class) {
    config(['helpdesk.assigner' => $name]);

    expect(app(TicketAssigner::class))->toBeInstanceOf($class);
})->with([
    ['least_busy', LeastBusyAssigner::class],
    ['round_robin', RoundRobinAssigner::class],
]);

it('uses the least busy assigner unless told otherwise', function () {
    expect(app(TicketAssigner::class))->toBeInstanceOf(LeastBusyAssigner::class);
});

it('refuses an assigner name it does not know', function () {
    config(['helpdesk.assigner' => 'random']);

    app(TicketAssigner::class);
})->throws(InvalidArgumentException::class, 'Unknown ticket assigner [random].');

it('assigns a new ticket', function () {
    $agent = User::factory()->agent()->create();

    expect(newTicket()->assignee_id)->toBe($agent->id);
});

it('leaves a new ticket unassigned when no agent is available', function () {
    expect(newTicket()->assignee_id)->toBeNull();
});
