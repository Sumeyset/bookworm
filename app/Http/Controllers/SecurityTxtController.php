<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/** /.well-known/security.txt — how to report a security problem (RFC 9116). */
class SecurityTxtController extends Controller
{
    public function __invoke(): Response
    {
        $text = implode("\n", [
            'Contact: mailto:' . config('mail.from.address'),
            'Contact: ' . route('help.show', ['topic' => 'other']),
            'Expires: ' . now()->addYear()->startOfMonth()->toIso8601String(),
            'Preferred-Languages: en, az, tr, ru',
            'Policy: ' . url('/terms'),
        ]) . "\n";

        return response($text, 200, ['Content-Type' => 'text/plain; charset=utf-8', 'Cache-Control' => 'public, max-age=86400']);
    }
}
