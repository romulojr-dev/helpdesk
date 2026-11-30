<?php

use App\Actions\Fortify\ResetUserPassword;
use App\Livewire\Settings\DeleteUserForm;
use App\Livewire\Settings\Profile;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Passkeys\Passkey;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(fn () => config(['helpdesk.demo_mode' => true]));

it('signs in as the demo account of each role in one click', function (string $role) {
    $this->seed(DemoSeeder::class);

    $this->post(route('demo.login', $role))->assertRedirect(route('dashboard'));

    expect(auth()->user()?->email)->toBe("{$role}@demo.test");
    $this->followingRedirects()->get(route('dashboard'))->assertOk();
})->with(['customer', 'agent', 'admin']);

it('offers the demo buttons on the home and login pages', function () {
    $this->get(route('home'))->assertSee('demo-login-admin', false);
    $this->get(route('login'))->assertSee('demo-login-customer', false);
});

it('hides and disables demo logins outside demo mode', function () {
    $this->seed(DemoSeeder::class);
    config(['helpdesk.demo_mode' => false]);

    $this->get(route('home'))->assertDontSee('demo-login-admin', false);
    $this->post(route('demo.login', 'admin'))->assertNotFound();
    $this->assertGuest();
});

it('never signs in to an account that is not a demo account', function () {
    User::factory()->admin()->create();

    $this->post(route('demo.login', 'admin'))->assertNotFound();
    $this->assertGuest();
});

it('rejects an unknown role', function () {
    $this->post('/demo-login/superuser')->assertNotFound();
});

it('stops a demo account changing its profile', function () {
    $user = User::factory()->demo()->create(['name' => 'Demo Agent']);

    Livewire::actingAs($user)->test(Profile::class)
        ->set('name', 'Vandal')
        ->call('updateProfileInformation');

    expect($user->refresh()->name)->toBe('Demo Agent');
});

it('stops a demo account changing locked attributes by any route', function (array $changes) {
    $user = User::factory()->demo()->create();
    $this->actingAs($user);

    expect(fn () => $user->forceFill($changes)->save())->toThrow(AuthorizationException::class);
})->with([
    'email' => [['email' => 'new@example.com']],
    'password' => [['password' => 'something-else']],
    'two factor' => [['two_factor_secret' => 'secret']],
]);

it('stops a demo account deleting itself and keeps the visitor signed in', function () {
    $user = User::factory()->demo()->create();

    Livewire::actingAs($user)->test(DeleteUserForm::class)
        ->set('password', 'password')
        ->call('deleteUser')
        ->assertForbidden();

    $this->assertModelExists($user);
    $this->assertAuthenticatedAs($user);
});

it('closes the security page to demo accounts', function () {
    $user = User::factory()->demo()->create();

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertForbidden();
});

it('stops a demo account adding a passkey', function () {
    $user = User::factory()->demo()->create();
    $this->actingAs($user);

    expect(fn () => Passkey::query()->create([
        'user_id' => $user->id,
        'name' => 'Mine',
        'credential_id' => 'abc',
        'credential' => [],
    ]))->toThrow(AuthorizationException::class);
});

it('stops a password reset for a demo account', function () {
    $user = User::factory()->demo()->create();

    expect(fn () => app(ResetUserPassword::class)->reset($user, [
        'password' => 'new-password-123',
        'password_confirmation' => 'new-password-123',
    ]))->toThrow(ValidationException::class);

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

it('verifies new registrations in demo mode because mail is not delivered', function () {
    $this->post(route('register.store'), [
        'name' => 'Visitor',
        'email' => 'visitor@example.com',
        'password' => 'password-123',
        'password_confirmation' => 'password-123',
    ]);

    expect(User::query()->where('email', 'visitor@example.com')->firstOrFail()->hasVerifiedEmail())->toBeTrue();
});
