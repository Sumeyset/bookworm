<?php

use App\Http\Middleware\EnsureEmailVerifiedWhenRequired;
use App\Http\Middleware\EnsureNotSuspended;
use App\Http\Middleware\KeepBrandName;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Support\Alerts;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Session\Middleware\AuthenticateSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Suspended accounts are signed out on their next page.
        $middleware->web(append: [EnsureNotSuspended::class, AuthenticateSession::class, EnsureEmailVerifiedWhenRequired::class, SetLocale::class]);
        $middleware->append([SecurityHeaders::class, KeepBrandName::class]);
        // Trusted proxies come from config/trustedproxy.php (TRUSTED_PROXIES in .env).
        // Stripe signs its webhooks instead of sending a CSRF token.
        $middleware->validateCsrfTokens(except: ['stripe/webhook', 'paddle/webhook']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Email/webhook the people running Bookworm when the site errors (grouped, see App\Support\Alerts).
        $exceptions->reportable(fn (Throwable $e) => Alerts::exception($e));
    })->create();
