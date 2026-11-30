<?php

use App\Actions\Reports\RequestTicketExport;
use App\Enums\ExportStatus;
use App\Jobs\ExportTickets;
use App\Livewire\Admin\Dashboard;
use App\Models\Category;
use App\Models\Export;
use App\Models\Ticket;
use App\Models\User;
use App\Support\DateRange;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    $this->travelTo('2026-11-30 12:00:00');
    $this->admin = User::factory()->admin()->create();
});

function november(User $admin): Export
{
    return app(RequestTicketExport::class)->handle($admin, DateRange::days('2026-11-01', '2026-11-30'))->refresh();
}

/**
 * The file's rows, without the byte order mark.
 *
 * @return list<array<int, string>>
 */
function rows(Export $export): array
{
    $csv = Storage::disk('local')->get((string) $export->path);

    expect($csv)->toStartWith("\u{FEFF}");

    $stream = fopen('php://temp', 'r+');
    fwrite($stream, substr($csv, 3));
    rewind($stream);

    $rows = [];

    while (($row = fgetcsv($stream, escape: '')) !== false) {
        $rows[] = $row;
    }

    return $rows;
}

it('queues the export instead of building it during the request', function () {
    Queue::fake();

    $export = november($this->admin);

    expect($export->status)->toBe(ExportStatus::Pending)
        ->and($export->user_id)->toBe($this->admin->id)
        ->and($export->from_date->toDateString())->toBe('2026-11-01')
        ->and($export->to_date->toDateString())->toBe('2026-11-30');
    Queue::assertPushed(ExportTickets::class, fn (ExportTickets $job) => $job->export->is($export));
});

it('only lets admins ask for an export', function (string $who) {
    Queue::fake();
    $user = match ($who) {
        'a customer' => User::factory()->create(),
        'an agent' => User::factory()->agent()->create(),
        'an inactive admin' => User::factory()->admin()->inactive()->create(),
    };

    expect(fn () => november($user))->toThrow(AuthorizationException::class);
    expect(Export::query()->count())->toBe(0);
    Queue::assertNothingPushed();
})->with(['a customer', 'an agent', 'an inactive admin']);

it('writes one row for each ticket created or resolved in the range', function () {
    $category = Category::factory()->create(['name' => 'Hardware']);
    $agent = User::factory()->agent()->create(['name' => 'Alex Cruz']);
    $inside = Ticket::factory()->assignedTo($agent)->create([
        'category_id' => $category->id,
        'requester_id' => User::factory()->create(['name' => 'Maria Santos'])->id,
        'subject' => 'Created and resolved inside, with "quotes", commas',
        'status' => 'resolved',
        'created_at' => '2026-11-02 09:00:00',
        'first_responded_at' => '2026-11-02 09:30:00',
        'resolved_at' => '2026-11-02 11:00:00',
    ]);
    $resolvedInside = Ticket::factory()->create(['created_at' => '2026-10-01 09:00:00', 'resolved_at' => '2026-11-01 00:00:00']);
    $createdInside = Ticket::factory()->create(['created_at' => '2026-11-30 23:59:59']);
    Ticket::factory()->create(['created_at' => '2026-10-31 23:59:59']);
    Ticket::factory()->create(['created_at' => '2026-12-01 00:00:00']);

    $export = november($this->admin);
    $rows = rows($export);

    expect($export->status)->toBe(ExportStatus::Ready)
        ->and($export->row_count)->toBe(3)
        ->and($rows[0])->toBe([
            'Number', 'Subject', 'Requester', 'Department', 'Category', 'Priority', 'Status', 'Handled by',
            'Created (UTC)', 'First reply (UTC)', 'Resolved (UTC)',
        ])
        ->and($rows[1])->toBe([
            (string) $inside->id, 'Created and resolved inside, with "quotes", commas', 'Maria Santos',
            $category->department->name, 'Hardware', 'Medium', 'Resolved', 'Alex Cruz',
            '2026-11-02 09:00:00', '2026-11-02 09:30:00', '2026-11-02 11:00:00',
        ])
        ->and(array_column(array_slice($rows, 1), 0))
        ->toBe([(string) $inside->id, (string) $resolvedInside->id, (string) $createdInside->id])
        ->and($rows[3][7])->toBe('')
        ->and($rows[3][10])->toBe('');
});

it('defuses formulas typed into a ticket or a name', function () {
    Ticket::factory()->create([
        'subject' => '=HYPERLINK("https://evil.example","Open")',
        'requester_id' => User::factory()->create(['name' => '@SUM(1+1)'])->id,
    ]);

    $row = rows(november($this->admin))[1];

    expect($row[1])->toStartWith("'=")->and($row[2])->toStartWith("'@");
});

it('writes every ticket when there are more than one chunk of them', function () {
    $requester = User::factory()->create();
    Ticket::factory()->for($requester, 'requester')
        ->for(Category::factory()->create())
        ->count(ExportTickets::CHUNK + 1)
        ->create();

    $export = november($this->admin);

    expect($export->row_count)->toBe(ExportTickets::CHUNK + 1)
        ->and(rows($export))->toHaveCount(ExportTickets::CHUNK + 2);
});

it('writes only the headings for an empty range', function () {
    $export = november($this->admin);

    expect($export->row_count)->toBe(0)->and(rows($export))->toHaveCount(1);
});

it('records a failed export', function () {
    Queue::fake();
    $export = november($this->admin);

    (new ExportTickets($export))->failed(new RuntimeException('disk full'));

    expect($export->refresh()->status)->toBe(ExportStatus::Failed);
});

it('lets the admin who asked download the file', function () {
    $export = november($this->admin);

    $this->actingAs($this->admin)->get(route('exports.download', $export))
        ->assertOk()
        ->assertDownload('tickets-2026-11-01-to-2026-11-30.csv');
});

it('refuses the file to everyone else', function (string $who) {
    $export = november($this->admin);
    $user = match ($who) {
        'another admin' => User::factory()->admin()->create(),
        'an agent' => User::factory()->agent()->create(),
        'a customer' => User::factory()->create(),
    };

    $this->actingAs($user)->get(route('exports.download', $export))->assertForbidden();
})->with(['another admin', 'an agent', 'a customer']);

it('refuses the file to its owner once they lose the admin role', function () {
    $export = november($this->admin);
    $this->admin->forceFill(['role' => 'agent'])->save();

    $this->actingAs($this->admin)->get(route('exports.download', $export))->assertForbidden();
});

it('does not serve an inactive owner', function () {
    $export = november($this->admin);
    $this->admin->forceFill(['is_active' => false])->save();

    $response = $this->actingAs($this->admin)->get(route('exports.download', $export));

    expect($response->isSuccessful())->toBeFalse();
});

it('sends guests to the login page', function () {
    $export = november($this->admin);
    auth()->logout();

    $this->get(route('exports.download', $export))->assertRedirect(route('login'));
});

it('does not serve an export that is not ready', function () {
    Queue::fake();

    $this->actingAs($this->admin)->get(route('exports.download', november($this->admin)))->assertForbidden();
});

it('says the file is gone after the host has discarded it', function () {
    $export = november($this->admin);
    Storage::disk('local')->delete((string) $export->path);

    $this->actingAs($this->admin)->get(route('exports.download', $export))->assertNotFound();

    Livewire::actingAs($this->admin)->test(Dashboard::class)
        ->assertSee('That file is no longer available.')
        ->assertDontSee(route('exports.download', $export));
});

it('exports the range on the dashboard and offers the download', function () {
    Ticket::factory()->create();

    Livewire::actingAs($this->admin)->test(Dashboard::class)
        ->call('export')
        ->assertSee('1 ticket,')
        ->assertSee(route('exports.download', Export::query()->sole()));
});

it('says the file is being prepared and checks back until it is', function () {
    Queue::fake();

    Livewire::actingAs($this->admin)->test(Dashboard::class)
        ->assertDontSeeHtml('wire:poll')
        ->call('export')
        ->assertSee('Preparing the CSV')
        ->assertSeeHtml('wire:poll.3s');
});

it('does not start a second export while one is being prepared', function () {
    Queue::fake();

    Livewire::actingAs($this->admin)->test(Dashboard::class)->call('export')->call('export');

    expect(Export::query()->count())->toBe(1);
});

it('allows another try when an export has been waiting too long', function () {
    Queue::fake();
    $component = Livewire::actingAs($this->admin)->test(Dashboard::class)->call('export');

    $this->travel(11)->minutes();

    $component->call('export')->assertSee('Preparing the CSV');
    expect(Export::query()->count())->toBe(2);
});

it('says when an export failed', function () {
    Queue::fake();
    $component = Livewire::actingAs($this->admin)->test(Dashboard::class)->call('export');
    (new ExportTickets(Export::query()->sole()))->failed(null);

    $component->call('$refresh')->assertSee('The export failed.');
});

it('shows an admin only their own export', function () {
    $export = november(User::factory()->admin()->create());

    Livewire::actingAs($this->admin)->test(Dashboard::class)
        ->assertDontSee(route('exports.download', $export));
});

it('exports nothing for a range it cannot use', function () {
    Livewire::actingAs($this->admin)->test(Dashboard::class)
        ->set('to', '2026-10-01')
        ->call('export');

    expect(Export::query()->count())->toBe(0);
});
