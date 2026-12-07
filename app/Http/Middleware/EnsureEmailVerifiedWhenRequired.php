<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * With REQUIRE_EMAIL_VERIFICATION=true, new readers confirm their email before using Bookworm
 * (stops fake sign-ups). Off by default, so nothing breaks before email sending is set up.
 */
class EnsureEmailVerifiedWhenRequired
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (config('auth.require_email_verification') && $user && ! $user->hasVerifiedEmail()
            && ! $request->routeIs('verification.*', 'logout', 'privacy', 'terms', 'help.*')) {
            return $request->expectsJson()
                ? response()->json(['message' => __('Please confirm your email address first.')], 403)
                : redirect()->route('verification.notice');
        }

        return $next($request);
    }
}
