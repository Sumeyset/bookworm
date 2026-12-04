<?php

use App\Models\User;
use App\Support\TwoFactor;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

function currentCode(string $secret): string
{
    return TwoFactor::code($secret, intdiv(time(), 30));
}

test('readers can turn on two-step sign-in, and then signing in needs the code', function () {
    $user = User::factory()->create(['password' => Hash::make('password')]);

    $this->actingAs($user)->post(route('two-factor.enable'), ['current_password' => 'wrong'])->assertSessionHasErrorsIn('twoFactor', 'current_password');
    $this->actingAs($user)->post(route('two-factor.enable'), ['current_password' => 'password'])->assertRedirect();
    $secret = $user->fresh()->two_factor_secret;
    expect($secret)->toHaveLength(32)->and($user->fresh()->getRawOriginal('two_factor_secret'))->not->toBe($secret); // stored encrypted

    $this->actingAs($user)->get(route('profile.edit'))->assertSee('data-qr="otpauth://totp/', false);
    $this->actingAs($user)->post(route('two-factor.confirm'), ['code' => '000000'])->assertSessionHasErrorsIn('twoFactor', 'code');
    $this->actingAs($user)->post(route('two-factor.confirm'), ['code' => currentCode($secret)])->assertSessionHas('recoveryCodes');
    expect(TwoFactor::enabled($user->fresh()))->toBeTrue();
    $recovery = $user->fresh()->two_factor_recovery_codes;

    // Signing in: password alone isn't enough.
    $this->post('/logout');
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('two-factor.challenge'));
    $this->assertGuest();
    $this->post(route('two-factor.verify'), ['code' => '123456'])->assertSessionHasErrors('code');
    $this->assertGuest();
    $this->post(route('two-factor.verify'), ['code' => currentCode($secret)])->assertRedirect();
    $this->assertAuthenticatedAs($user);

    // A recovery code works once.
    $this->post('/logout');
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->post(route('two-factor.verify'), ['recovery_code' => $recovery[0]])->assertRedirect();
    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->two_factor_recovery_codes)->toHaveCount(7);
});

test('admins must turn on two-step sign-in before opening admin pages (when required)', function () {
    config(['auth.admin_requires_two_factor' => true]);
    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAs($admin)->get(route('admin.index'))->assertRedirect(route('profile.edit') . '#two-factor');

    $admin->forceFill(['two_factor_secret' => TwoFactor::newSecret(), 'two_factor_confirmed_at' => now()])->save();
    $this->actingAs($admin->fresh())->get(route('admin.index'))->assertOk();
});

test('a sign-in from a new device sends an alert; the first ever sign-in does not', function () {
    Mail::fake();
    $user = User::factory()->create(['password' => Hash::make('password')]);

    $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0) Chrome/120.0 Safari/537.36')->post('/login', ['email' => $user->email, 'password' => 'password']);
    expect($user->notifications()->where('data->kind', 'security')->count())->toBe(0);
    $this->post('/logout');

    $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Safari/604.1')->post('/login', ['email' => $user->email, 'password' => 'password']);
    $alert = $user->notifications()->where('data->kind', 'security')->first();
    expect($alert)->not->toBeNull()->and($alert->data['message'])->toContain('Safari on iPhone');
    $this->post('/logout');

    // Same device again: no new alert.
    $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_1 like Mac OS X) Safari/604.1')->post('/login', ['email' => $user->email, 'password' => 'password']);
    expect($user->notifications()->where('data->kind', 'security')->count())->toBe(1);
});

test('admin actions are logged and shown on the dashboard', function () {
    Mail::fake();
    $admin = User::factory()->create(['is_admin' => true]);
    $reader = User::factory()->create(['username' => 'spammy']);
    $this->actingAs($admin)->post(route('admin.users.suspend', $reader), ['reason' => 'Posting adverts in clubs']);

    $this->actingAs($admin)->get(route('admin.index'))->assertSee('Admin activity')->assertSee('suspend @spammy')->assertSee('Posting adverts in clubs');
});
