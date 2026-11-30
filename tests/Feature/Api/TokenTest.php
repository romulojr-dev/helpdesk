<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->freezeSecond();
});

function requestToken(array $overrides = [])
{
    return test()->postJson('/api/v1/tokens', [
        'email' => 'maria@example.com',
        'password' => 'password',
        'device_name' => 'laptop',
        ...$overrides,
    ]);
}

/**
 * A fresh request, as a separate client would make it.
 */
function asBearer(string $token)
{
    auth()->forgetGuards();

    return test()->withToken($token);
}

it('exchanges an email and password for a token that expires in thirty days', function () {
    $user = User::factory()->create(['email' => 'maria@example.com']);

    $response = requestToken()->assertCreated()
        ->assertJsonStructure(['data' => ['token', 'token_type', 'expires_at']])
        ->assertJsonPath('data.token_type', 'Bearer')
        ->assertJsonPath('data.expires_at', now()->addDays(30)->toJSON());

    expect(PersonalAccessToken::query()->sole())->name->toBe('laptop')->tokenable_id->toBe($user->id);

    asBearer($response->json('data.token'))->getJson('/api/v1/tickets')->assertOk();
});

it('stops accepting a token after it expires', function () {
    User::factory()->create(['email' => 'maria@example.com']);
    $token = requestToken()->json('data.token');

    $this->travel(30)->days();
    $this->travel(1)->minutes();

    asBearer($token)->getJson('/api/v1/tickets')->assertUnauthorized();
});

it('gives the same answer for a wrong password and an unknown email', function (array $credentials) {
    User::factory()->create(['email' => 'maria@example.com']);

    requestToken($credentials)->assertUnprocessable()
        ->assertJsonPath('errors.email.0', 'These credentials do not match our records.');

    expect(PersonalAccessToken::query()->count())->toBe(0);
})->with([
    'wrong password' => [['password' => 'nope']],
    'unknown email' => [['email' => 'nobody@example.com']],
]);

it('refuses a token to an account that must not use the API with a password alone', function (string $state, string $message) {
    User::factory()->{$state}()->create(['email' => 'maria@example.com']);

    requestToken()->assertForbidden()->assertJsonPath('message', $message);

    expect(PersonalAccessToken::query()->count())->toBe(0);
})->with([
    'two-factor' => ['withTwoFactor', 'Accounts with two-factor authentication cannot get an API token.'],
    'inactive' => ['inactive', 'Your account is inactive.'],
    'unverified' => ['unverified', 'Verify your email address first.'],
]);

it('says nothing about the account to someone with the wrong password', function () {
    User::factory()->withTwoFactor()->create(['email' => 'maria@example.com']);

    requestToken(['password' => 'nope'])->assertUnprocessable();
});

it('asks for an email, a password and a device name', function () {
    $this->postJson('/api/v1/tokens')->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'password', 'device_name']);
});

it('slows down repeated attempts on one account', function () {
    User::factory()->create(['email' => 'maria@example.com']);

    foreach (range(1, 5) as $attempt) {
        requestToken(['password' => 'nope'])->assertUnprocessable();
    }

    requestToken()->assertTooManyRequests();
    requestToken(['email' => 'MARIA@example.com'])->assertTooManyRequests();
});

it('slows down one client trying many accounts', function () {
    foreach (range(1, 20) as $attempt) {
        requestToken(['email' => "user{$attempt}@example.com"])->assertUnprocessable();
    }

    requestToken(['email' => 'another@example.com'])->assertTooManyRequests();
});
