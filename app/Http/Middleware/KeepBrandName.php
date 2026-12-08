<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * "Bookworm" is a name, so it is never translated, including by the browser's own
 * "Translate this page" (which would turn it into "Kitabqurdu", "Kitap kurdu", "Книжный червь"…).
 * Every "Bookworm" in a page's visible text is wrapped in <span translate="no">.
 */
class KeepBrandName
{
    /** Elements whose content is not plain page text, so it is left exactly as it is. */
    private const RAW = ['script', 'style', 'textarea', 'title', 'option', 'template'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return $response;
        }
        $html = $response->getContent();
        if (! is_string($html) || ! str_contains($html, 'Bookworm')) {
            return $response;
        }

        // setContent() would forget the view behind the response; keep it for anything that inspects it later.
        $original = $response->original ?? null;
        $response->setContent(self::protect($html));
        if ($original !== null) {
            $response->original = $original;
        }

        return $response;
    }

    public static function protect(string $html): string
    {
        // Tags and comments are kept as they are; only the text between them changes.
        $parts = preg_split('/(<!--.*?-->|<[^>]*>)/s', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return $html;
        }

        $raw = null; // the element we're inside whose text must stay untouched
        foreach ($parts as $i => $part) {
            if ($part === '') {
                continue;
            }
            if ($part[0] === '<') {
                if ($raw !== null) {
                    if (preg_match('#^</' . $raw . '\b#i', $part)) {
                        $raw = null;
                    }
                } elseif (preg_match('#^<(' . implode('|', self::RAW) . ')\b#i', $part, $m) && ! str_ends_with($part, '/>')) {
                    $raw = strtolower($m[1]);
                }

                continue;
            }
            if ($raw === null && str_contains($part, 'Bookworm')) {
                $parts[$i] = preg_replace('/\bBookworm\b/', '<span translate="no" class="notranslate">Bookworm</span>', $part);
            }
        }

        return implode('', $parts);
    }
}
