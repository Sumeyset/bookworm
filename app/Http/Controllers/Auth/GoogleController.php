<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\SignInAlerts;
use App\Support\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

/** "Continue with Google": sign in, or make an account, with a Google account. */
class GoogleController extends Controller
{
    public static function enabled(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function redirect(): RedirectResponse
    {
        abort_unless(self::enabled(), 404);

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless(self::enabled(), 404);

        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            report($e);

            return to_route('login')->withErrors(['email' => __('Google sign-in didn’t work. Please try again.')]);
        }

        $email = Str::lower((string) $google->getEmail());
        // Only trust an email address Google has checked.
        if ($email === '' || ! ($google->user['email_verified'] ?? $google->user['verified_email'] ?? false)) {
            return to_route('login')->withErrors(['email' => __('Your Google account needs a confirmed email address.')]);
        }

        $user = User::where('google_id', $google->getId())->first();
        $created = false;
        if (! $user) {
            $user = User::where('email', $email)->first();
            if ($user) {
                // Same email as an existing account: link Google to it.
                $user->forceFill(['google_id' => $google->getId(), 'email_verified_at' => $user->email_verified_at ?? now()])->save();
            } else {
                $user = User::create([
                    'name' => Str::limit(trim((string) ($google->getName() ?: Str::before($email, '@'))), 255, ''),
                    'username' => $this->freeUsername($email, (string) $google->getNickname()),
                    'email' => $email,
                    // A random password nobody knows: they can set their own with "Forgot your password?".
                    'password' => Hash::make(Str::random(64)),
                ]);
                $user->forceFill(['google_id' => $google->getId(), 'email_verified_at' => now()])->save();
                $created = true;
            }
        }

        // Two-step sign-in still applies.
        if (TwoFactor::enabled($user)) {
            $request->session()->regenerate();
            $request->session()->put('two_factor.user', $user->id);
            $request->session()->put('two_factor.remember', true);

            return to_route('two-factor.challenge');
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();
        if (! $created) {
            SignInAlerts::check($user, $request);
        }

        return redirect(route('home', absolute: false));
    }

    /** A username from the email (e.g. "aysel.m@…" → "aysel_m"), with a number added if it's taken. */
    private function freeUsername(string $email, string $nickname): string
    {
        $base = Str::of($nickname ?: Str::before($email, '@'))->ascii()->lower()->replaceMatches('/[^a-z0-9_-]+/', '_')->trim('_-')->limit(24, '')->value();
        $base = strlen($base) >= 3 ? $base : 'reader';
        $name = $base;
        for ($i = 2; User::where('username', $name)->exists(); $i++) {
            $name = $base . $i;
        }

        return $name;
    }
}
