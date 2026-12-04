<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\SignInAlerts;
use App\Support\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Two-step sign-in: turn it on/off in Settings, and the code step after the password. */
class TwoFactorController extends Controller
{
    /* ---------------- settings ---------------- */

    public function enable(Request $request): RedirectResponse
    {
        $request->validateWithBag('twoFactor', ['current_password' => ['required', 'current_password']]);
        $request->user()->forceFill(['two_factor_secret' => TwoFactor::newSecret(), 'two_factor_confirmed_at' => null, 'two_factor_recovery_codes' => null])->save();

        return to_route('profile.edit')->withFragment('two-factor')->with('status', 'two-factor-setup');
    }

    public function confirm(Request $request): RedirectResponse
    {
        $request->validateWithBag('twoFactor', ['code' => ['required', 'string', 'max:10']]);
        $user = $request->user();
        if (! $user->two_factor_secret || ! TwoFactor::verify($user->two_factor_secret, $request->input('code'))) {
            throw ValidationException::withMessages(['code' => __('That code didn’t match. Check the time on your phone and try the newest code.')])->errorBag('twoFactor');
        }
        $codes = TwoFactor::recoveryCodes();
        $user->forceFill(['two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => $codes])->save();

        return to_route('profile.edit')->withFragment('two-factor')->with('status', 'two-factor-on')->with('recoveryCodes', $codes);
    }

    public function recoveryCodes(Request $request): RedirectResponse
    {
        $request->validateWithBag('twoFactor', ['current_password' => ['required', 'current_password']]);
        abort_unless(TwoFactor::enabled($request->user()), 404);
        $codes = TwoFactor::recoveryCodes();
        $request->user()->forceFill(['two_factor_recovery_codes' => $codes])->save();

        return to_route('profile.edit')->withFragment('two-factor')->with('recoveryCodes', $codes);
    }

    public function disable(Request $request): RedirectResponse
    {
        $request->validateWithBag('twoFactor', ['current_password' => ['required', 'current_password']]);
        $request->user()->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();

        return to_route('profile.edit')->withFragment('two-factor')->with('status', 'two-factor-off');
    }

    /* ---------------- sign-in step ---------------- */

    public function challenge(Request $request): View|RedirectResponse
    {
        return $request->session()->has('two_factor.user') ? view('auth.two-factor') : to_route('login');
    }

    public function verify(Request $request): RedirectResponse
    {
        $id = $request->session()->get('two_factor.user');
        $user = $id ? User::find($id) : null;
        if (! $user) {
            return to_route('login');
        }
        $key = 'two-factor:' . $user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['code' => __('Too many tries. Please wait a minute and try again.')]);
        }
        $request->validate(['code' => ['nullable', 'string', 'max:20'], 'recovery_code' => ['nullable', 'string', 'max:20']]);
        $ok = filled($request->input('recovery_code'))
            ? TwoFactor::useRecoveryCode($user, (string) $request->input('recovery_code'))
            : TwoFactor::verify((string) $user->two_factor_secret, (string) $request->input('code'));
        if (! $ok) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['code' => __('That code didn’t work. Try the newest code from your app, or a recovery code.')]);
        }
        RateLimiter::clear($key);
        $remember = (bool) $request->session()->pull('two_factor.remember', false);
        $request->session()->forget('two_factor.user');
        Auth::login($user, $remember);
        $request->session()->regenerate();
        SignInAlerts::check($user, $request);

        return redirect()->intended(route('home', absolute: false));
    }
}
