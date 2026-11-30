<?php

use App\Livewire\Settings\Security;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->user->createToken('laptop');
    $this->user->createToken('phone');

    $this->other = User::factory()->create();
    $this->other->createToken('theirs');
});

it('revokes every token when the password is changed in settings', function () {
    Livewire::actingAs($this->user)->test(Security::class)
        ->set('current_password', 'password')
        ->set('password', 'a-new-password')
        ->set('password_confirmation', 'a-new-password')
        ->call('updatePassword')
        ->assertHasNoErrors();

    expect($this->user->tokens()->count())->toBe(0)
        ->and($this->other->tokens()->count())->toBe(1);
});

it('keeps the tokens when the change is refused', function () {
    Livewire::actingAs($this->user)->test(Security::class)
        ->set('current_password', 'wrong')
        ->set('password', 'a-new-password')
        ->set('password_confirmation', 'a-new-password')
        ->call('updatePassword')
        ->assertHasErrors('current_password');

    expect($this->user->tokens()->count())->toBe(2);
});

it('revokes every token when a forgotten password is reset', function () {
    Notification::fake();
    $this->post(route('password.request'), ['email' => $this->user->email]);

    Notification::assertSentTo($this->user, ResetPassword::class, function (ResetPassword $notification) {
        $this->post(route('password.update'), [
            'token' => $notification->token,
            'email' => $this->user->email,
            'password' => 'a-new-password',
            'password_confirmation' => 'a-new-password',
        ])->assertSessionHasNoErrors();

        return true;
    });

    expect($this->user->tokens()->count())->toBe(0)
        ->and($this->other->tokens()->count())->toBe(1);
});

// Signing in can store the same password with a newer hash. That is not a change.
it('keeps the tokens when signing in only rehashes the password', function () {
    $before = $this->user->password;
    Hash::driver('bcrypt')->setRounds(5);

    $this->post(route('login.store'), ['email' => $this->user->email, 'password' => 'password'])
        ->assertSessionHasNoErrors();

    $this->assertAuthenticatedAs($this->user);
    expect($this->user->fresh()?->password)->not->toBe($before)
        ->and($this->user->tokens()->count())->toBe(2);
});
