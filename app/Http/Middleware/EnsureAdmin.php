<?php

namespace App\Http\Middleware;

use App\Support\TwoFactor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->is_admin, 403);
        if (config('auth.admin_requires_two_factor') && ! TwoFactor::enabled($request->user())) {
            return redirect()->to(route('profile.edit') . '#two-factor')
                ->with('status', 'two-factor-required');
        }

        return $next($request);
    }
}
