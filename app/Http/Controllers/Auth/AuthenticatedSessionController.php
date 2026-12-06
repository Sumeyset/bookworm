<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Support\SignInAlerts;
use App\Support\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $user = $request->user();

        // Two-step sign-in: the password was right, now ask for the code from the app.
        if (TwoFactor::enabled($user)) {
            Auth::guard('web')->logout();
            $request->session()->regenerate();
            $request->session()->put('two_factor.user', $user->id);
            $request->session()->put('two_factor.remember', $request->boolean('remember'));

            return to_route('two-factor.challenge');
        }

        $request->session()->regenerate();
        SignInAlerts::check($user, $request);

        return redirect(route('home', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
