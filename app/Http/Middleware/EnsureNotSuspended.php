<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** A suspended account is signed out, and can't sign back in. */
class EnsureNotSuspended
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->suspended_at) {
            $reason = $request->user()->suspension_reason;
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => ($reason ? __('This account is suspended: :reason.', ['reason' => $reason]) : __('This account is suspended for breaking the community rules.')) . ' ' . __('You can appeal from the Help page — your books and notes are kept safe.')])
                ->with('suspended', true);
        }

        return $next($request);
    }
}
