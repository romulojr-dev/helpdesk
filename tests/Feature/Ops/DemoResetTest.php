<?php

use App\Models\Comment;
use App\Models\Export;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    config(['helpdesk.demo_mode' => true]);
    $this->seed(DemoSeeder::class);
    $this->seeded = [Ticket::query()->count(), Comment::query()->count()];
});

/**
 * What visitors leave behind: their own account and ticket, edits to seeded
 * tickets, and an export.
 */
function visitorsHaveBeen(): Ticket
{
    Ticket::query()->oldest('id')->firstOrFail()->forceFill(['subject' => 'Rewritten by a visitor'])->save();

    $ticket = Ticket::factory()->create(['subject' => 'A visitor was here']);
    Comment::factory()->for($ticket)->create();

    Storage::disk('local')->put('exports/old.csv', 'data');
    $export = new Export;
    $export->forceFill([
        'user_id' => User::query()->where('email', 'admin@demo.test')->value('id'),
        'from_date' => '2026-11-01', 'to_date' => '2026-11-30', 'status' => 'ready', 'path' => 'exports/old.csv',
    ])->save();

    return $ticket;
}

it('puts the demo tickets back as they were seeded', function () {
    $visitors = visitorsHaveBeen();

    $this->artisan('demo:reset', ['--force' => true])->assertSuccessful();

    expect([Ticket::query()->count(), Comment::query()->count()])->toBe($this->seeded)
        ->and(Ticket::query()->whereKey($visitors->id)->exists())->toBeFalse()
        ->and(Ticket::query()->where('subject', 'Rewritten by a visitor')->exists())->toBeFalse();
});

it('removes exports and their files', function () {
    visitorsHaveBeen();

    $this->artisan('demo:reset', ['--force' => true])->assertSuccessful();

    expect(Export::query()->count())->toBe(0);
    Storage::disk('local')->assertMissing('exports/old.csv');
});

it('keeps every account', function () {
    $ticket = visitorsHaveBeen();
    $users = User::query()->orderBy('id')->pluck('id')->all();

    $this->artisan('demo:reset', ['--force' => true])->assertSuccessful();

    expect(User::query()->orderBy('id')->pluck('id')->all())->toBe($users)
        ->and(User::query()->whereKey($ticket->requester_id)->exists())->toBeTrue();
});

it('refuses to run unless demo mode is on, even when forced', function () {
    visitorsHaveBeen();
    config(['helpdesk.demo_mode' => false]);

    $this->artisan('demo:reset', ['--force' => true])
        ->expectsOutputToContain('Demo mode is off')
        ->assertFailed();

    expect(Ticket::query()->where('subject', 'A visitor was here')->exists())->toBeTrue()
        ->and(Export::query()->count())->toBe(1);
});

it('asks before deleting anything', function () {
    visitorsHaveBeen();

    $this->artisan('demo:reset')
        ->expectsConfirmation('Delete every ticket and export, and seed the demo data again?', 'no')
        ->assertFailed();

    expect(Ticket::query()->where('subject', 'A visitor was here')->exists())->toBeTrue();
});

// The host sleeps when idle, so a reset cannot be tied to a time of day.
it('waits a day between resets when asked only for stale data', function () {
    $this->freezeSecond();
    $this->artisan('demo:reset', ['--force' => true, '--if-stale' => true])->assertSuccessful();

    visitorsHaveBeen();
    $this->travel(23)->hours();
    $this->artisan('demo:reset', ['--force' => true, '--if-stale' => true])->assertSuccessful();

    expect(Ticket::query()->where('subject', 'A visitor was here')->exists())->toBeTrue();

    $this->travel(1)->hours();
    $this->artisan('demo:reset', ['--force' => true, '--if-stale' => true])->assertSuccessful();

    expect(Ticket::query()->where('subject', 'A visitor was here')->exists())->toBeFalse();
});

it('resets stale data when no reset has been recorded', function () {
    visitorsHaveBeen();

    $this->artisan('demo:reset', ['--force' => true, '--if-stale' => true])->assertSuccessful();

    expect(Ticket::query()->where('subject', 'A visitor was here')->exists())->toBeFalse();
});

it('is checked on a schedule only in demo mode', function () {
    $this->artisan('schedule:list')->assertSuccessful();

    $event = collect(app(Schedule::class)->events())
        ->first(fn (Event $event) => str_contains((string) $event->command, 'demo:reset'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('*/15 * * * *')
        ->and($event->command)->toContain('--if-stale')->toContain('--force')
        ->and($event->filtersPass(app()))->toBeTrue();

    config(['helpdesk.demo_mode' => false]);

    expect($event->filtersPass(app()))->toBeFalse();
});
