<?php

use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('seeds one demo account per role', function () {
    config(['helpdesk.demo_mode' => true]);

    $this->seed(DatabaseSeeder::class);

    expect(User::query()->where('is_demo', true)->get()->pluck('role')->all())
        ->toEqualCanonicalizing(UserRole::cases());
});

it('can be run twice without duplicating data', function () {
    config(['helpdesk.demo_mode' => true]);

    $this->seed(DatabaseSeeder::class);
    $counts = [User::count(), Category::count(), Ticket::count(), Comment::count()];
    $this->seed(DatabaseSeeder::class);

    expect([User::count(), Category::count(), Ticket::count(), Comment::count()])->toBe($counts);
});

it('seeds history that is consistent and in the past', function () {
    config(['helpdesk.demo_mode' => true]);

    $this->seed(DatabaseSeeder::class);

    Ticket::query()->get()->each(function (Ticket $ticket) {
        expect($ticket->created_at->isPast())->toBeTrue()
            ->and($ticket->updated_at->isFuture())->toBeFalse();

        if ($ticket->resolved_at !== null) {
            expect($ticket->resolved_at->gte($ticket->first_responded_at))->toBeTrue();
        }
    });
});

it('seeds the demo customer with one reply still due and one running late', function () {
    config(['helpdesk.demo_mode' => true]);

    $this->seed(DatabaseSeeder::class);

    $waiting = User::query()->where('email', 'customer@demo.test')->sole()
        ->requestedTickets()->get()
        ->filter(fn (Ticket $ticket): bool => $ticket->isAwaitingFirstReply());

    expect($waiting->filter(fn (Ticket $ticket): bool => $ticket->firstReplyIsLate()))->not->toBeEmpty()
        ->and($waiting->reject(fn (Ticket $ticket): bool => $ticket->firstReplyIsLate()))->not->toBeEmpty();
});

it('does not invite a reply on a closed demo ticket', function () {
    config(['helpdesk.demo_mode' => true]);

    $this->seed(DatabaseSeeder::class);

    $closed = Ticket::query()->where('status', TicketStatus::Closed)->pluck('id');

    expect(Comment::query()->whereIn('ticket_id', $closed)->where('body', 'like', '%Reply here%')->count())->toBe(0);
});

it('seeds only the catalog outside demo mode', function () {
    config(['helpdesk.demo_mode' => false]);

    $this->seed(DatabaseSeeder::class);

    expect(Category::count())->toBeGreaterThan(0)
        ->and(User::count())->toBe(0)
        ->and(Ticket::count())->toBe(0);
});
