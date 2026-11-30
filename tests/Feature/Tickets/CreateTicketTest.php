<?php

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Livewire\Tickets\Create;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('creates a ticket for the signed-in customer and opens it', function () {
    $customer = User::factory()->create();
    $category = Category::factory()->create();

    $component = Livewire::actingAs($customer)->test(Create::class)
        ->set('subject', 'Printer prints blank pages')
        ->set('categoryId', (string) $category->id)
        ->set('description', 'Every page comes out white.')
        ->call('save')
        ->assertHasNoErrors();

    $ticket = Ticket::query()->sole();

    expect($ticket->requester_id)->toBe($customer->id)
        ->and($ticket->category_id)->toBe($category->id)
        ->and($ticket->status)->toBe(TicketStatus::Open)
        ->and($ticket->priority)->toBe(TicketPriority::Medium);

    $component->assertRedirect(route('tickets.show', $ticket));
    expect(session('ticket-created'))->toBeTrue();
});

it('names the problem beside each field', function () {
    Livewire::actingAs(User::factory()->create())->test(Create::class)
        ->call('save')
        ->assertHasErrors(['subject' => 'required', 'categoryId' => 'required', 'description' => 'required'])
        ->assertSee('Add a short subject.')
        ->assertSee('Choose a category.')
        ->assertSee('Describe the problem.');

    expect(Ticket::query()->count())->toBe(0);
});

it('rejects values that are too long or not a real category', function () {
    Livewire::actingAs(User::factory()->create())->test(Create::class)
        ->set('subject', str_repeat('a', 256))
        ->set('categoryId', '999999')
        ->set('description', str_repeat('a', 5001))
        ->call('save')
        ->assertHasErrors(['subject' => 'max', 'categoryId' => 'exists', 'description' => 'max']);
});

it('groups the categories by department', function () {
    $category = Category::factory()->create();

    $this->actingAs(User::factory()->create())->get(route('tickets.create'))
        ->assertOk()
        ->assertSee('<optgroup label="'.e($category->department->name).'">', false)
        ->assertSee($category->name);
});

it('keeps staff from creating tickets', function (string $role) {
    $user = User::factory()->{$role}()->create();

    $this->actingAs($user)->get(route('tickets.create'))->assertForbidden();
    Livewire::actingAs($user)->test(Create::class)->assertForbidden();
})->with(['agent', 'admin']);

it('checks the permission again when saving', function () {
    $customer = User::factory()->create();
    $component = Livewire::actingAs($customer)->test(Create::class)
        ->set('subject', 'A subject')
        ->set('categoryId', (string) Category::factory()->create()->id)
        ->set('description', 'A description');

    $customer->forceFill(['is_active' => false])->save();

    $component->call('save')->assertForbidden();
    expect(Ticket::query()->count())->toBe(0);
});

it('sends guests to the login page', function () {
    $this->get(route('tickets.create'))->assertRedirect(route('login'));
});
