<?php

use App\Enums\TicketStatus;
use App\Models\Comment;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\PerformanceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function seedPerformanceData(int $tickets = 1500): void
{
    app(PerformanceSeeder::class)->setContainer(app())->__invoke(['tickets' => $tickets]);
}

it('makes the number of tickets asked for, with conversations', function () {
    seedPerformanceData();

    // The demo data underneath adds its own tickets.
    expect(Ticket::query()->count())->toBeGreaterThanOrEqual(1500)->toBeLessThan(1600)
        ->and(Comment::query()->count())->toBeGreaterThan(1500)
        ->and(User::query()->where('email', 'agent@demo.test')->exists())->toBeTrue()
        ->and(Ticket::query()->whereRelation('requester', 'email', 'customer@demo.test')->count())->toBeGreaterThan(20);
});

it('keeps every ticket consistent with its status', function () {
    seedPerformanceData();

    $finished = [TicketStatus::Resolved, TicketStatus::Closed];

    expect(Ticket::query()->whereIn('status', $finished)->whereNull('resolved_at')->count())->toBe(0)
        ->and(Ticket::query()->whereNotIn('status', $finished)->whereNotNull('resolved_at')->count())->toBe(0)
        ->and(Ticket::query()->where('status', TicketStatus::Pending)->whereNull('first_responded_at')->count())->toBe(0)
        ->and(Ticket::query()->whereColumn('first_responded_at', '<', 'created_at')->count())->toBe(0)
        ->and(Ticket::query()->whereColumn('resolved_at', '<', 'first_responded_at')->count())->toBe(0)
        ->and(Ticket::query()->where('created_at', '>', now())->orWhere('resolved_at', '>', now())->orWhere('updated_at', '>', now())->count())->toBe(0)
        ->and(Comment::query()->where('created_at', '>', now())->count())->toBe(0)
        ->and(Ticket::query()->whereNull('assignee_id')->count())->toBeGreaterThan(0);

    foreach (TicketStatus::cases() as $status) {
        expect(Ticket::query()->where('status', $status)->count())->toBeGreaterThan(0);
    }
});

it('can be run again without adding more', function () {
    seedPerformanceData(300);
    $count = Ticket::query()->count();

    seedPerformanceData(300);

    expect(Ticket::query()->count())->toBe($count);
});

it('refuses to run in production', function () {
    app()->detectEnvironment(fn () => 'production');

    expect(fn () => seedPerformanceData(10))->toThrow(RuntimeException::class);
    expect(Ticket::query()->count())->toBe(0);
});
