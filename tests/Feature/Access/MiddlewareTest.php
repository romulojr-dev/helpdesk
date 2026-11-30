<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

beforeEach(function () {
    Route::middleware(['web', 'auth', 'role:admin'])->get('/_test/admin', fn () => 'ok');
    Route::middleware(['web', 'auth', 'role:agent,admin'])->get('/_test/staff', fn () => 'ok');
});

it('restricts admin routes to admins', function (string $factoryState, int $status) {
    $user = User::factory()->{$factoryState}()->create();

    $this->actingAs($user)->get('/_test/admin')->assertStatus($status);
})->with([
    'agent' => ['agent', 403],
    'admin' => ['admin', 200],
]);

it('restricts staff routes to agents and admins', function () {
    $this->actingAs(User::factory()->create())->get('/_test/staff')->assertForbidden();
    $this->actingAs(User::factory()->agent()->create())->get('/_test/staff')->assertOk();
    $this->actingAs(User::factory()->admin()->create())->get('/_test/staff')->assertOk();
});

it('sends guests to the login page', function () {
    $this->get('/_test/admin')->assertRedirect(route('login'));
});

it('logs out a deactivated user on the next request', function () {
    $user = User::factory()->inactive()->create();

    $this->actingAs($user)->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('answers a deactivated user with 403 on JSON requests', function () {
    $this->actingAs(User::factory()->inactive()->create())
        ->getJson(route('dashboard'))
        ->assertForbidden();
});
