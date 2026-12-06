<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/** Browser-side protections on every page. */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // A fresh random nonce per response: only <script> tags carrying it (ours) may run inline.
        Vite::useCspNonce();
        $response = $next($request);
        $headers = $response->headers;

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), geolocation=(self), payment=(self "https://buy.paddle.com" "https://sandbox-buy.paddle.com"), usb=(), microphone=(self)');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
        $headers->set('Content-Security-Policy', $this->policy($request));
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        $headers->remove('X-Powered-By');

        return $response;
    }

    /**
     * Content Security Policy: scripts, styles, frames and connections may only come from Bookworm itself
     * (and Paddle's checkout). An injected script can't load code from, or send data to, another site.
     * Inline scripts run only with this response's nonce; inline event handlers (onclick=…) never run
     * (page behaviours use data attributes, see resources/js/page-actions.js). 'unsafe-eval' stays
     * because Alpine evaluates its x-* attributes; 'unsafe-inline' stays for styles (style="" attributes),
     * which can't run code.
     */
    private function policy(Request $request): string
    {
        $paddle = 'https://*.paddle.com';
        $dev = '';
        if (Vite::isRunningHot()) {
            // `npm run dev`: allow the Vite dev server (any local port, and Codespaces' forwarded address).
            $hot = rtrim((string) @file_get_contents(public_path('hot')));
            // A policy can't name an IPv6 address like http://[::1]:5173 (Vite on Windows often uses one),
            // so the browser would block every style and script. Allow the local dev server by name instead.
            $local = 'http://localhost:* http://127.0.0.1:* ws://localhost:* ws://127.0.0.1:*';
            $dev = str_contains($hot, '[')
                ? ' ' . $local
                : ' ' . $hot . ' ' . preg_replace('#^http#', 'ws', $hot) . (preg_match('#^https?://(localhost|127\.0\.0\.1)[:/]#', $hot) ? ' ' . $local : '');
        }

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-" . Vite::cspNonce() . "' 'unsafe-eval' {$paddle}{$dev}",
            "script-src-attr 'none'",
            "style-src 'self' 'unsafe-inline' {$paddle}{$dev}",
            "img-src 'self' data: blob: https:{$dev}",
            "font-src 'self' data:{$dev}",
            "media-src 'self' blob:",
            "connect-src 'self' {$paddle}{$dev}",
            "frame-src 'self' blob: {$paddle}",
            "worker-src 'self' blob:",
            "manifest-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self' https://checkout.stripe.com https://billing.stripe.com",
            "frame-ancestors 'self'",
        ]) . ($request->isSecure() ? '; upgrade-insecure-requests' : '');
    }
}
