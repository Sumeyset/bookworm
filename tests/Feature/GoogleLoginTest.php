<?php

use App\Models\User;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;

beforeEach(function () {
    config(['services.google' => ['client_id' => 'gid', 'client_secret' => 'gsecret', 'redirect' => 'http://localhost/auth/google/callback']]);
});

function googleReturns(array $fields): void
{
    $user = (new GoogleUser)->setRaw($fields['raw'] ?? ['email_verified' => true])->map([
        'id' => $fields['id'] ?? 'g-123', 'name' => $fields['name'] ?? 'Aysel Məmmədova', 'email' => $fields['email'] ?? 'aysel@example.com', 'nickname' => null,
    ]);
    Socialite::shouldReceive('driver->user')->andReturn($user);
}

test('the Google button shows only once Google keys are set', function () {
    $this->get(route('login'))->assertSee('Continue with Google');
    config(['services.google.client_id' => null]);
    $this->get(route('login'))->assertDontSee('Continue with Google');
    $this->get(route('auth.google'))->assertNotFound();
});

test('a new Google reader gets an account, verified, with a free username', function () {
    User::factory()->create(['username' => 'aysel']);
    googleReturns([]);

    $this->get(route('auth.google.callback'))->assertRedirect(route('home', absolute: false));
    $user = User::where('email', 'aysel@example.com')->firstOrFail();
    expect($user->google_id)->toBe('g-123')
        ->and($user->username)->toBe('aysel2')
        ->and($user->hasVerifiedEmail())->toBeTrue();
    $this->assertAuthenticatedAs($user);
});

test('Google links to an existing account with the same email', function () {
    $me = User::factory()->create(['email' => 'aysel@example.com']);
    googleReturns([]);

    $this->get(route('auth.google.callback'));
    expect($me->fresh()->google_id)->toBe('g-123')->and(User::count())->toBe(1);
    $this->assertAuthenticatedAs($me);
});

test('an unconfirmed Google email is refused', function () {
    googleReturns(['raw' => ['email_verified' => false]]);

    $this->get(route('auth.google.callback'))->assertRedirect(route('login'))->assertSessionHasErrors('email');
    $this->assertGuest();
});
