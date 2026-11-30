<?php

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('links a ticket to its requester, assignee, category and comments', function () {
    $requester = User::factory()->create();
    $agent = User::factory()->agent()->create();
    $category = Category::factory()->create();

    $ticket = Ticket::factory()->for($requester, 'requester')->for($category)->assignedTo($agent)->create();
    $comment = Comment::factory()->for($ticket)->for($agent, 'author')->create();

    expect($ticket->requester->is($requester))->toBeTrue()
        ->and($ticket->assignee?->is($agent))->toBeTrue()
        ->and($ticket->category->is($category))->toBeTrue()
        ->and($ticket->category->department->categories->pluck('id'))->toContain($category->id)
        ->and($category->tickets->pluck('id'))->toContain($ticket->id)
        ->and($ticket->comments->pluck('id'))->toContain($comment->id)
        ->and($comment->ticket->is($ticket))->toBeTrue()
        ->and($comment->author->is($agent))->toBeTrue()
        ->and($requester->requestedTickets)->toHaveCount(1)
        ->and($agent->assignedTickets)->toHaveCount(1);
});

it('casts status, priority and role to enums', function () {
    $ticket = Ticket::factory()->create()->refresh();

    expect($ticket->status)->toBe(TicketStatus::Open)
        ->and($ticket->priority)->toBe(TicketPriority::Medium)
        ->and($ticket->requester->role)->toBe(UserRole::Customer);
});

it('does not allow role or flags to be mass assigned', function () {
    $user = new User(['name' => 'Eve', 'role' => 'admin', 'is_demo' => true, 'is_active' => false]);

    expect($user->role)->toBe(UserRole::Customer)
        ->and($user->is_demo)->toBeFalse()
        ->and($user->is_active)->toBeTrue();
});

it('scopes unresolved tickets', function () {
    $open = Ticket::factory()->create();
    $pending = Ticket::factory()->pending()->create();
    Ticket::factory()->resolved()->create();
    Ticket::factory()->closed()->create();

    expect(Ticket::query()->unresolved()->pluck('id')->all())->toEqualCanonicalizing([$open->id, $pending->id]);
});

it('limits visible tickets to the requester unless the user is staff', function () {
    $customer = User::factory()->create();
    $own = Ticket::factory()->for($customer, 'requester')->create();
    $other = Ticket::factory()->create();

    expect(Ticket::query()->visibleTo($customer)->pluck('id')->all())->toBe([$own->id])
        ->and(Ticket::query()->visibleTo(User::factory()->agent()->create())->pluck('id')->all())
        ->toEqualCanonicalizing([$own->id, $other->id]);
});

it('scopes active agents', function () {
    $agent = User::factory()->agent()->create();
    User::factory()->agent()->inactive()->create();
    User::factory()->admin()->create();
    User::factory()->create();

    expect(User::query()->activeAgents()->pluck('id')->all())->toBe([$agent->id]);
});
